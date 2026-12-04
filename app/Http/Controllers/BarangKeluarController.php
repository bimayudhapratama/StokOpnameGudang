<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangKeluarController extends Controller
{
    public function create(): View
    {
        return view('scan_barang');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', 'alpha_dash:ascii'],
            'qty' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ]);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $barangKeluar = DB::transaction(function () use ($validated, $user): BarangKeluar {
            $barang = Barang::query()
                ->where('kode_barang', $validated['kode_barang'])
                ->lockForUpdate()
                ->first();

            if ($barang === null) {
                throw ValidationException::withMessages([
                    'kode_barang' => 'Kode barang tidak ditemukan.',
                ]);
            }

            if ($barang->stok <= 0) {
                throw ValidationException::withMessages([
                    'stok_kosong' => 'Barang tidak ada atau stok sudah kosong.',
                ]);
            }

            if ($validated['qty'] > $barang->stok) {
                throw ValidationException::withMessages([
                    'qty' => 'Jumlah yang diambil melebihi stok tersedia ('.$barang->stok.' '.$barang->satuan.').',
                ]);
            }

            $barang->stok -= $validated['qty'];
            $barang->save();

            return $barang->barangKeluar()->create([
                'id_user' => $user->getKey(),
                'qty' => $validated['qty'],
            ])->load('barang');
        });

        $barang = $barangKeluar->barang;

        return response()->json([
            'message' => 'Barang berhasil diambil.',
            'barang' => [
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'qty' => $barangKeluar->qty,
                'stok' => $barang->stok,
                'satuan' => $barang->satuan,
            ],
            'username' => $user->username,
            'penginput' => [
                'id' => $user->getKey(),
                'username' => $user->username,
                'name' => $user->name,
            ],
        ]);
    }
}
