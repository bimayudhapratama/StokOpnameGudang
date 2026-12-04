<?php

namespace App\Http\Controllers;

use App\Exports\OpnameDetailExport;
use App\Models\Barang;
use App\Models\Opname;
use App\Models\OpnameDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OpnameController extends Controller
{
    public function index(): View
    {
        return view('admin.index_scan', [
            'opnames' => Opname::query()->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $opname = $this->createOpname($user);

        return redirect()
            ->route('opname.index')
            ->with('success', 'Opname '.$opname->kode_opname.' berhasil dibuat.');
    }

    public function scan(Opname $opname): View
    {
        abort_unless($opname->status === 'berjalan', 404);

        return view('admin.scan', compact('opname'));
    }

    public function show(Opname $opname): View
    {
        $opname->load(['details' => function (HasMany $query): void {
            $query->with('barang')->orderBy('kode_barang');
        }]);

        return view('admin.opname_detail', compact('opname'));
    }

    public function export(Opname $opname): BinaryFileResponse
    {
        return Excel::download(
            new OpnameDetailExport($opname->id),
            'opname-'.$opname->kode_opname.'.xlsx',
        );
    }

    public function storeDetail(Request $request, Opname $opname): JsonResponse
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50'],
            'qty_aktual' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $detail = DB::transaction(function () use ($opname, $validated, $user): OpnameDetail {
            $lockedOpname = Opname::query()
                ->whereKey($opname->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOpname->status !== 'berjalan') {
                throw ValidationException::withMessages([
                    'opname' => 'Sesi opname ini sudah tidak berjalan.',
                ]);
            }

            $barang = Barang::query()
                ->where('kode_barang', $validated['kode_barang'])
                ->lockForUpdate()
                ->first();

            if ($barang === null || ! $barang->aktif) {
                throw ValidationException::withMessages([
                    'kode_barang' => 'Barang tidak ditemukan atau sudah nonaktif.',
                ]);
            }

            $detail = OpnameDetail::query()
                ->where('opname_id', $lockedOpname->getKey())
                ->where('kode_barang', $barang->kode_barang)
                ->lockForUpdate()
                ->first();
            $stokSistem = $detail?->stok_sistem ?? (int) $barang->stok;
            $qtyAktual = (int) $validated['qty_aktual'];

            if ($detail === null) {
                $detail = new OpnameDetail([
                    'opname_id' => $lockedOpname->getKey(),
                    'kode_barang' => $barang->kode_barang,
                    'stok_sistem' => $stokSistem,
                ]);
            }

            $detail->fill([
                'qty_aktual' => $qtyAktual,
                'selisih' => $qtyAktual - $stokSistem,
                'sumber' => 'scan',
                'dihitung_pada' => now(),
                'dihitung_oleh' => $user->getKey(),
            ]);
            $detail->save();

            $barang->stok = $qtyAktual;
            $barang->save();

            return $detail->load('barang');
        }, 3);

        return response()->json([
            'message' => 'Hasil scan berhasil disimpan.',
            'barang' => [
                'kode_barang' => $detail->kode_barang,
                'nama_barang' => $detail->barang->nama_barang,
                'stok' => $detail->qty_aktual,
                'satuan' => $detail->barang->satuan,
                'stok_sistem' => $detail->stok_sistem,
                'qty_aktual' => $detail->qty_aktual,
                'selisih' => $detail->selisih,
            ],
        ]);
    }

    public function finish(Opname $opname): RedirectResponse
    {
        DB::transaction(function () use ($opname): void {
            $lockedOpname = Opname::query()
                ->whereKey($opname->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOpname->status !== 'berjalan') {
                throw ValidationException::withMessages([
                    'opname' => 'Sesi opname ini sudah tidak berjalan.',
                ]);
            }
            $barangs = Barang::query()
                ->orderBy('id_barang')
                ->lockForUpdate()
                ->get(['kode_barang', 'stok']);

            DB::table('stok_barang_sebelumnya')->upsert(
                $barangs->map(fn (Barang $barang): array => [
                    'opname_id' => $lockedOpname->getKey(),
                    'kode_barang' => $barang->kode_barang,
                    'stok' => $barang->stok,
                ])->all(),
                ['opname_id', 'kode_barang'],
                ['stok'],
            );

            $barangBelumDiscanned = Barang::query()
                ->where('aktif', true)
                ->whereNotIn('kode_barang', OpnameDetail::query()
                    ->select('kode_barang')
                    ->where('opname_id', $lockedOpname->getKey()))
                ->orderBy('id_barang')
                ->lockForUpdate()
                ->get(['kode_barang', 'stok']);
            $selesaiPada = now();

            if ($barangBelumDiscanned->isNotEmpty()) {
                OpnameDetail::query()->insert(
                    $barangBelumDiscanned->map(fn (Barang $barang): array => [
                        'opname_id' => $lockedOpname->getKey(),
                        'kode_barang' => $barang->kode_barang,
                        'stok_sistem' => (int) $barang->stok,
                        'qty_aktual' => 0,
                        'selisih' => 0 - (int) $barang->stok,
                        'sumber' => 'otomatis_nol',
                        'dihitung_pada' => $selesaiPada,
                        'dihitung_oleh' => null,
                    ])->all(),
                );

                Barang::query()
                    ->whereIn('kode_barang', $barangBelumDiscanned->pluck('kode_barang'))
                    ->update(['stok' => 0]);
            }

            $lockedOpname->update([
                'status' => 'selesai',
                'selesai_pada' => $selesaiPada,
            ]);
        }, 3);

        return redirect()
            ->route('opname.show', $opname)
            ->with('success', 'Sesi opname berhasil diselesaikan.');
    }

    public function destroy(Opname $opname): RedirectResponse
    {
        DB::transaction(function () use ($opname): void {
            $lockedOpname = Opname::query()
                ->whereKey($opname->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOpname->status !== 'selesai') {
                throw ValidationException::withMessages([
                    'opname' => 'Hanya opname yang sudah selesai yang dapat dihapus.',
                ]);
            }

            $lockedOpname->details()->delete();
            $lockedOpname->stokSebelumnya()->delete();
            $lockedOpname->delete();
        }, 3);

        return redirect()
            ->route('opname.index')
            ->with('success', 'Sesi opname '.$opname->kode_opname.' berhasil dihapus. Stok barang saat ini tidak berubah.');
    }

    private function createOpname(User $user): Opname
    {
        $now = now();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($user, $now): Opname {
                    $prefix = 'OPN-'.$now->format('Ymd').'-';
                    $kodeTerakhir = Opname::query()
                        ->whereDate('tanggal_opname', $now->toDateString())
                        ->where('kode_opname', 'like', $prefix.'%')
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->value('kode_opname');
                    $urutanTerakhir = $kodeTerakhir === null
                        ? 0
                        : (int) substr($kodeTerakhir, strlen($prefix));

                    return Opname::query()->create([
                        'kode_opname' => $prefix.str_pad((string) ($urutanTerakhir + 1), 3, '0', STR_PAD_LEFT),
                        'tanggal_opname' => $now->toDateString(),
                        'dibuat_oleh' => $user->getKey(),
                    ]);
                }, 3);
            } catch (QueryException $exception) {
                $isKodeDuplicate = str_contains($exception->getMessage(), 'opname_kode_opname_unique')
                    || str_contains($exception->getMessage(), 'opname.kode_opname');

                if (! $isKodeDuplicate || $attempt === 2) {
                    throw $exception;
                }
            }
        }

        throw new \LogicException('Gagal membuat kode opname.');
    }
}
