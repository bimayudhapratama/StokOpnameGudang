@extends('admin.main')

@section('title', 'Detail Produk')

@section('styles')
    <style>
        .product-detail {
            padding: 24px;
            border: 1px solid #d7ddea;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 3px 12px #00000012;
        }

        .product-detail__header,
        .product-detail__actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .product-detail__header h2 {
            margin: 0;
        }

        .product-detail__group {
            margin-top: 24px;
        }

        .product-detail__group h3 {
            padding-bottom: 8px;
            border-bottom: 1px solid #d7ddea;
        }

        .product-detail__grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin: 0;
        }

        .product-detail__item {
            min-width: 0;
        }

        .product-detail__item dt {
            margin-bottom: 5px;
            color: #596579;
            font-size: 0.9rem;
        }

        .product-detail__item dd {
            margin: 0;
            overflow-wrap: anywhere;
            font-weight: 600;
            white-space: pre-wrap;
        }

        .product-detail__qr {
            display: block;
            width: 180px;
            height: 180px;
            margin-top: 12px;
            object-fit: contain;
        }

        .product-detail__actions {
            justify-content: flex-start;
            margin-top: 24px;
        }

        .product-detail__button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid #cbd3e3;
            border-radius: 7px;
            background: #fff;
            color: #263044;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
        }

        .product-detail__button--primary {
            border-color: transparent;
            background: #22396f;
            color: #fff;
        }
    </style>
@endsection

@section('content')
    <section class="product-detail">
        <div class="product-detail__header">
            <h2>Detail Produk</h2>
            <span>{{ $barang->aktif ? 'Aktif' : 'Tidak aktif' }}</span>
        </div>

        <section class="product-detail__group" aria-labelledby="identitas-produk">
            <h3 id="identitas-produk">Identitas Produk</h3>
            <dl class="product-detail__grid">
                <div class="product-detail__item">
                    <dt>Kode Barang</dt>
                    <dd>{{ $barang->kode_barang }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Nama Barang</dt>
                    <dd>{{ $barang->nama_barang }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Kategori</dt>
                    <dd>{{ $barang->kategori ?? '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Jenis Mesin</dt>
                    <dd>{{ $barang->jenis_mesin ?? '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Deskripsi</dt>
                    <dd>{{ $barang->deskripsi ?? '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="product-detail__group" aria-labelledby="stok-lokasi">
            <h3 id="stok-lokasi">Stok dan Lokasi</h3>
            <dl class="product-detail__grid">
                <div class="product-detail__item">
                    <dt>Stok Saat Ini</dt>
                    <dd>{{ $barang->stok }} {{ $barang->satuan }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Stok Minimum</dt>
                    <dd>{{ $barang->stok_minimum }} {{ $barang->satuan }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Satuan</dt>
                    <dd>{{ $barang->satuan }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Lokasi Rak</dt>
                    <dd>{{ $barang->lokasi_rak ?? '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="product-detail__group" aria-labelledby="asal-pengiriman">
            <h3 id="asal-pengiriman">Asal dan Pengiriman</h3>
            <dl class="product-detail__grid">
                <div class="product-detail__item">
                    <dt>Jenis Asal</dt>
                    <dd>{{ $barang->jenis_asal ? ucfirst($barang->jenis_asal) : '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Negara Asal</dt>
                    <dd>{{ $barang->asal_negara ?? '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Sumber Lokal / Supplier</dt>
                    <dd>{{ $barang->sumber_lokal ?? '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Tanggal Pesan</dt>
                    <dd>{{ $barang->tanggal_pesan?->format('d-m-Y') ?? '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Tanggal Dikirim</dt>
                    <dd>{{ $barang->tanggal_dikirim?->format('d-m-Y') ?? '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Tanggal Keluar Indonesia</dt>
                    <dd>{{ $barang->tanggal_keluar_indonesia?->format('d-m-Y') ?? '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Tanggal Sampai di Indonesia</dt>
                    <dd>{{ $barang->tanggal_sampai_indonesia?->format('d-m-Y') ?? '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="product-detail__group" aria-labelledby="biaya-harga">
            <h3 id="biaya-harga">Biaya dan Harga</h3>
            <dl class="product-detail__grid">
                <div class="product-detail__item">
                    <dt>Biaya Terima</dt>
                    <dd>{{ $barang->biaya_terima !== null ? 'Rp '.number_format((float) $barang->biaya_terima, 2, ',', '.') : '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Harga Beli</dt>
                    <dd>{{ $barang->harga_beli !== null ? 'Rp '.number_format((float) $barang->harga_beli, 2, ',', '.') : '-' }}</dd>
                </div>
                <div class="product-detail__item">
                    <dt>Harga Jual</dt>
                    <dd>{{ $barang->harga_jual !== null ? 'Rp '.number_format((float) $barang->harga_jual, 2, ',', '.') : '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="product-detail__group" aria-labelledby="qr-produk">
            <h3 id="qr-produk">QR Code</h3>
            @if ($barang->qr_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($barang->qr_path))
                <img
                    class="product-detail__qr"
                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($barang->qr_path) }}"
                    alt="QR Code {{ $barang->kode_barang }}"
                >
                <a class="product-detail__button" href="{{ route('barang.downloadQr', $barang->kode_barang) }}">
                    Unduh QR Code
                </a>
            @else
                <p>QR Code belum tersedia.</p>
            @endif
        </section>

        <dl class="product-detail__grid product-detail__group">
            <div class="product-detail__item">
                <dt>Dibuat Pada</dt>
                <dd>{{ $barang->created_at?->format('d-m-Y H:i') ?? '-' }}</dd>
            </div>
            <div class="product-detail__item">
                <dt>Diperbarui Pada</dt>
                <dd>{{ $barang->updated_at?->format('d-m-Y H:i') ?? '-' }}</dd>
            </div>
        </dl>

        <div class="product-detail__actions">
            <a class="product-detail__button" href="{{ route('barang.index') }}">Kembali ke Daftar Barang</a>
            <a class="product-detail__button product-detail__button--primary" href="{{ route('barang.edit', $barang->id_barang) }}">
                Edit Produk
            </a>
        </div>
    </section>
@endsection
