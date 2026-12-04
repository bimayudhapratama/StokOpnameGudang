<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Barang</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fa;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px #00000012;
        }

        .qr {
            width: 240px;
            max-width: 100%;
            display: block;
            margin: 20px auto;
        }

        .button {
            display: inline-block;
            padding: 11px 16px;
            margin: 5px;
            border-radius: 6px;
            background: #22396F;
            color: white;
            text-decoration: none;
        }

        .label {
            color: #555;
            margin-bottom: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Detail Barang</h1>

    @if (session('success'))
        <p style="color: #22396F;">
            {{ session('success') }}
        </p>
    @endif

    <p class="label">Kode Barang</p>
    <h3>{{ $barang->kode_barang }}</h3>

    <p class="label">Nama Barang</p>
    <h3>{{ $barang->nama_barang }}</h3>

    <p class="label">Kategori</p>
    <p>{{ $barang->kategori ?? '-' }}</p>

    <p class="label">Jenis Mesin</p>
    <p>{{ $barang->jenis_mesin ?? '-' }}</p>

    <p class="label">Lokasi Rak</p>
    <p>{{ $barang->lokasi_rak ?? '-' }}</p>

    <p class="label">Stok Saat Ini</p>
    <p>{{ $barang->stok }} {{ $barang->satuan }}</p>

    <hr>

    <h2>QR Code Barang</h2>

    @if ($barang->qr_path && Storage::disk('public')->exists($barang->qr_path))
        <a href="{{ asset('storage/' . $barang->qr_path) }}"
           target="_blank"
           title="Klik untuk membuka gambar QR Code">
            <img
                class="qr"
                src="{{ asset('storage/' . $barang->qr_path) }}"
                alt="QR Code {{ $barang->kode_barang }}"
            >
        </a>

        <p style="text-align: center;">
            Klik gambar QR untuk membuka gambar ukuran penuh.
        </p>

        <div style="text-align: center;">
            <a class="button"
               href="{{ route('barang.downloadQr', ['barang' => $barang->kode_barang]) }}">
                Unduh QR Code
            </a>
        </div>
    @else
        <p>QR Code belum tersedia.</p>
    @endif
</div>
</body>
</html>
