<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangKeluar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date'],
        ]);

        $tanggalAkhir = isset($filters['tanggal_akhir'])
            ? CarbonImmutable::parse($filters['tanggal_akhir'])->startOfDay()
            : CarbonImmutable::today();
        $tanggalMulai = isset($filters['tanggal_mulai'])
            ? CarbonImmutable::parse($filters['tanggal_mulai'])->startOfDay()
            : $tanggalAkhir->startOfMonth();

        if ($tanggalMulai->greaterThan($tanggalAkhir)) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Tanggal mulai tidak boleh melewati tanggal akhir.',
            ]);
        }

        $transaksiPeriode = BarangKeluar::query()
            ->whereBetween('created_at', [
                $tanggalMulai,
                $tanggalAkhir->endOfDay(),
            ]);

        $ringkasan = (clone $transaksiPeriode)
            ->selectRaw('COUNT(*) as jumlah_transaksi')
            ->selectRaw('COALESCE(SUM(qty), 0) as total_barang_keluar')
            ->selectRaw('COUNT(DISTINCT id_barang) as jenis_barang_keluar')
            ->first();

        $barangTeratas = (clone $transaksiPeriode)
            ->select('id_barang')
            ->selectRaw('COUNT(*) as jumlah_transaksi')
            ->selectRaw('SUM(qty) as total_qty')
            ->with('barang:id_barang,kode_barang,nama_barang,satuan')
            ->groupBy('id_barang')
            ->orderByDesc('jumlah_transaksi')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $stokMenipis = Barang::query()
            ->where('aktif', true)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')
            ->limit(8)
            ->get(['id_barang', 'kode_barang', 'nama_barang', 'stok', 'stok_minimum', 'satuan']);

        $riwayatTransaksi = (clone $transaksiPeriode)
            ->with([
                'barang:id_barang,kode_barang,nama_barang,satuan',
                'user:id,username,name',
            ])
            ->latest('created_at')
            ->latest('id_barang_keluar')
            ->paginate(10)
            ->withQueryString();

        return view('admin.laporan', [
            'tanggalMulai' => $tanggalMulai->toDateString(),
            'tanggalAkhir' => $tanggalAkhir->toDateString(),
            'ringkasan' => $ringkasan,
            'barangTeratas' => $barangTeratas,
            'stokMenipis' => $stokMenipis,
            'riwayatTransaksi' => $riwayatTransaksi,
        ]);
    }
}
