@extends('admin.main')

@section('title', 'Scan Barang')

@section('styles')
    <style>
        .scanner-card {
            width: min(100%, 680px);
            margin: 0 auto;
            padding: 24px;
            border: 1px solid #d7ddea;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 3px 12px #00000012;
        }

        .scanner-card h2 {
            margin-top: 0;
        }

        #reader {
            width: 100%;
            overflow: hidden;
            border: 0 !important;
            border-radius: 8px;
        }

        #reader video {
            object-fit: cover;
        }

        .scanner-status,
        .scanner-result {
            min-height: 24px;
            margin: 16px 0;
        }

        .scanner-status[data-state="error"] {
            color: #b42318;
        }

        .scanner-status[data-state="success"] {
            color: #22396F;
        }

        .scanner-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .menampilkanfile {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 16px;
        }

        .menampilkanfile input {
            min-width: 0;
            flex: 1 1 220px;
        }

        .menampilkanfile input[type="file"] {
            min-height: 44px;
            padding: 5px;
            border: 1px solid #cbd3e3;
            border-radius: 7px;
            background: #f7f8fc;
            color: #263044;
            font: inherit;
        }

        .menampilkanfile input[type="file"]::file-selector-button {
            min-height: 32px;
            margin-right: 10px;
            padding: 6px 12px;
            border: 0;
            border-radius: 5px;
            background: #e7ecf7;
            color: #263044;
            cursor: pointer;
            font: inherit;
            font-weight: 600;
        }

        .menampilkanfile input[type="file"]::file-selector-button:hover {
            background: #d5def2;
        }

        .menampilkanfile input[type="file"]:focus-visible {
            outline: 3px solid #aabbe5;
            outline-offset: 2px;
        }

        .scanner-button {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border: 0;
            border-radius: 7px;
            background: #22396F;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: 600;
        }

        .scanner-button:hover {
            background: #1a2d59;
        }

        .scanner-button[hidden] {
            display: none;
        }

        .scanner-button:disabled {
            cursor: wait;
            opacity: 0.65;
        }

        .scanner-button:focus-visible {
            outline: 3px solid #aabbe5;
            outline-offset: 2px;
        }

        .scanner-result[hidden] {
            display: none;
        }

        @media (max-width: 600px) {
            .scanner-card {
                padding: 18px 14px;
            }

            #reader video {
                max-width: 100%;
                max-height: 52vh;
            }

            .scanner-button {
                width: 100%;
            }

            .menampilkanfile input {
                flex-basis: 100%;
            }
        }
    </style>
@endsection

@section('content')
    <section
        class="scanner-card"
        id="stock-opname-scanner"
        data-opname-url="{{ isset($opname) ? route('opname.details.store', $opname) : route('barang.scan.opname') }}"
        data-lookup-url="{{ route('barang.scan.lookup', ['barang' => '__kode_barang__']) }}"
        data-opname-mode="{{ isset($opname) ? 'session' : 'legacy' }}"
        data-csrf-token="{{ csrf_token() }}"
        aria-labelledby="scanner-title"
    >
        <h2 id="scanner-title">
            Scan QR Code untuk Stok Opname
            @isset($opname)
                {{ $opname->kode_opname }}
            @endisset
        </h2>
        <p>Arahkan kamera belakang ke QR Code barang. Setelah terbaca, masukkan jumlah fisik barang.</p>
        @isset($opname)
            <p>Barang yang belum discan akan dicatat sebagai nol saat sesi diselesaikan.</p>
            <a href="{{ route('opname.show', $opname) }}">Kembali ke detail opname</a>
        @endisset

        <div id="reader" aria-label="Kamera scanner QR"></div>

        <p id="scanner-status" class="scanner-status" role="status" aria-live="polite">
            Menyiapkan kamera...
        </p>

        <div class="scanner-controls">
            <button id="scanner-retry" class="scanner-button" type="button" hidden>Coba Aktifkan Kamera Kembali</button>
        </div>

        <div class="menampilkanfile">
            <input type="file" id="file-input" accept="image/*" capture="environment" aria-label="Unggah gambar QR Code">
            <button id="file-scan-button" class="scanner-button" type="button">Scan dari Gambar</button>
        </div>

        <div id="scanner-result" class="scanner-result" aria-live="polite" hidden></div>
    </section>
@endsection

@section('scripts')
    @vite('resources/js/app.js')
@endsection