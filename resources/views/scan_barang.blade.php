@extends('admin.main')

@section('title', 'Scan Barang Keluar')

@section('styles')
    <link rel="stylesheet" href="{{ asset('scan-barang.css') }}">
@endsection

@section('content')
    <section
        class="scanner-card"
        id="barang-keluar-scanner"
        data-withdrawal-url="{{ route('barang.keluar.store') }}"
        data-csrf-token="{{ csrf_token() }}"
        aria-labelledby="scanner-title"
    >
        <header class="scanner-card__header">
            <span class="scanner-card__eyebrow">Barang Keluar</span>
            <h2 id="scanner-title">Scan Barang</h2>
            <p>Scan QR Code barang, lalu masukkan jumlah yang akan diambil.</p>
        </header>

        <div class="scanner-frame">
            <div id="barang-keluar-reader" aria-label="Kamera scanner QR"></div>
        </div>

        <p id="barang-keluar-status" class="scanner-status" role="status" aria-live="polite">
            Menyiapkan kamera...
        </p>

        <button id="barang-keluar-retry" class="scanner-button" type="button" hidden>
            Coba Aktifkan Kamera Kembali
        </button>

        <div class="scanner-upload">
            <label for="barang-keluar-file">Atau pilih gambar QR dari perangkat</label>
            <input
                type="file"
                id="barang-keluar-file"
                accept="image/*"
                capture="environment"
                aria-label="Unggah gambar QR Code"
            >
            <button id="barang-keluar-file-scan" class="scanner-button scanner-button--secondary" type="button">
                Scan dari Gambar
            </button>
        </div>

        <p id="barang-keluar-result" class="scanner-result" aria-live="polite" hidden></p>
    </section>
@endsection

@section('scripts')
    @vite('resources/js/app.js')
@endsection
