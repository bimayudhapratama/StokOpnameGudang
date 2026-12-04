<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangKeluarController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\OpnameController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/login', [AuthController::class, 'create'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.store');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/laporan', [LaporanController::class, 'index'])
        ->name('admin.laporan');

    Route::get('/buatakun', [UserController::class, 'create'])
        ->name('admin.buatakun');

    Route::post('/buatakun', [UserController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('admin.buatakun.store');

    Route::get('/buatakun/{user}/edit', [UserController::class, 'edit'])
        ->name('admin.buatakun.edit');

    Route::put('/buatakun/{user}', [UserController::class, 'update'])
        ->name('admin.buatakun.update');

    Route::delete('/buatakun/{user}', [UserController::class, 'destroy'])
        ->name('admin.buatakun.destroy');

    Route::get('/opname', [OpnameController::class, 'index'])
        ->name('opname.index');

    Route::post('/opname', [OpnameController::class, 'store'])
        ->name('opname.store');

    Route::delete('/opname/{opname}', [OpnameController::class, 'destroy'])
        ->name('opname.destroy');

    Route::get('/opname/{opname}/export', [OpnameController::class, 'export'])
        ->name('opname.export');

    Route::get('/opname/{opname}', [OpnameController::class, 'show'])
        ->name('opname.show');

    Route::get('/opname/{opname}/scan', [OpnameController::class, 'scan'])
        ->name('opname.scan');

    Route::post('/opname/{opname}/detail', [OpnameController::class, 'storeDetail'])
        ->middleware('throttle:60,1')
        ->name('opname.details.store');

    Route::post('/opname/{opname}/selesai', [OpnameController::class, 'finish'])
        ->name('opname.finish');

    Route::get('/barang/scan', [BarangController::class, 'scan'])
        ->name('barang.scan');

    Route::post('/barang/scan/opname', [BarangController::class, 'storeStockOpname'])
        ->name('barang.scan.opname');

    Route::get('/barang/scan/lookup/{barang:kode_barang}', [BarangController::class, 'lookup'])
        ->middleware('throttle:60,1')
        ->name('barang.scan.lookup');

    Route::get('/barang/export', [BarangController::class, 'exportForm'])
        ->name('barang.export');

    Route::post('/barang/export', [BarangController::class, 'export'])
        ->name('barang.export.download');

    Route::get('/barang/export/stok-opname-terbaru', [BarangController::class, 'exportLatestStockOpname'])
        ->name('barang.export.stok-opname-terbaru');

});

Route::middleware(['auth', 'admin-or-karyawan'])->group(function (): void {
    Route::get('/scan-barang', [BarangKeluarController::class, 'create'])
        ->name('barang.keluar.scan');

    Route::post('/scan-barang', [BarangKeluarController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('barang.keluar.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [BarangController::class, 'index'])
        ->name('dashboard');

    Route::middleware('admin')->group(function (): void {
        Route::get('/tambahbarang', [BarangController::class, 'create'])
            ->name('admin.tambahbarang');

        Route::get('/barang/create', [BarangController::class, 'create'])
            ->name('barang.create');

        Route::post('/barang', [BarangController::class, 'store'])
            ->name('barang.store');

        Route::post('/barang/pindah', [BarangController::class, 'move'])
            ->name('barang.move');

        Route::delete('/barang', [BarangController::class, 'destroy'])
            ->name('barang.destroy');

        Route::post('/barang/download-terpilih-qr', [BarangController::class, 'downloadSelectedQr'])
            ->name('barang.downloadSelectedQr');

        Route::get('/barang/edit/{barang}', [BarangController::class, 'edit'])
            ->name('barang.edit');

        Route::get('/barang/{barang:kode_barang}/detail', [BarangController::class, 'detail'])
            ->name('barang.detail');

        Route::put('/barang/{barang}', [BarangController::class, 'update'])
            ->name('barang.update');

        Route::get('/barang/download-semua-qr', [BarangController::class, 'downloadAllQr'])
            ->name('barang.downloadAllQr');

        Route::get('/barang/{barang:kode_barang}/download-qr', [BarangController::class, 'downloadQr'])
            ->name('barang.downloadQr');
    });

    Route::get('/barang', [BarangController::class, 'index'])
        ->name('barang.index');

    Route::get('/barang/{barang:kode_barang}', [BarangController::class, 'show'])
        ->name('barang.show');
});
