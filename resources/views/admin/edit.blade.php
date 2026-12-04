@extends('admin.main')

@section('title', 'Edit Barang')

@section('styles')
    <link rel="stylesheet" href="{{ asset('tambahbarang.css') }}">
@endsection

@section('content')
    <section class="form-card">
        <h2>Edit Barang</h2>

        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif

        @if (session('error'))
            <p role="status">{{ session('error') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert">
                <p>Data belum dapat diubah:</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('barang.update', $barang->id_barang) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="kode_barang">Kode Barang</label>
                <input type="text" id="kode_barang" name="kode_barang" value="{{ old('kode_barang', $barang->kode_barang) }}" maxlength="50" readonly>
            </div>

            <div class="field">
                <label for="nama_barang">Nama Barang</label>
                <input type="text" id="nama_barang" name="nama_barang" value="{{ old('nama_barang', $barang->nama_barang) }}" maxlength="150" required>
            </div>

            <div class="field">
                <label for="jenis_mesin">Jenis Mesin</label>
                <input type="text" id="jenis_mesin" name="jenis_mesin" value="{{ old('jenis_mesin', $barang->jenis_mesin) }}" maxlength="100">
            </div>

            <h3>Asal dan Pengiriman</h3>

            <div class="field">
                <label for="jenis_asal">Jenis Asal</label>
                <select id="jenis_asal" name="jenis_asal">
                    <option value="">Pilih jenis asal</option>
                    <option value="impor" @selected(old('jenis_asal', $barang->jenis_asal) === 'impor')>Impor</option>
                    <option value="lokal" @selected(old('jenis_asal', $barang->jenis_asal) === 'lokal')>Lokal</option>
                    <option value="ekspor" @selected(old('jenis_asal', $barang->jenis_asal) === 'ekspor')>Ekspor</option>
                </select>
            </div>

            <div class="field">
                <label for="asal_negara">Negara Asal</label>
                <input type="text" id="asal_negara" name="asal_negara" value="{{ old('asal_negara', $barang->asal_negara) }}" maxlength="100" placeholder="Contoh: China, Taiwan">
            </div>

            <div class="field">
                <label for="sumber_lokal">Sumber Lokal / Supplier</label>
                <input type="text" id="sumber_lokal" name="sumber_lokal" value="{{ old('sumber_lokal', $barang->sumber_lokal) }}" maxlength="150" placeholder="Contoh: Kelontong, marketplace, supplier lokal">
            </div>

            <div class="field">
                <label for="tanggal_pesan">Tanggal Pesan</label>
                <input type="date" id="tanggal_pesan" name="tanggal_pesan" value="{{ old('tanggal_pesan', $barang->tanggal_pesan?->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label for="tanggal_dikirim">Tanggal Dikirim dari Negara Asal / Supplier</label>
                <input type="date" id="tanggal_dikirim" name="tanggal_dikirim" value="{{ old('tanggal_dikirim', $barang->tanggal_dikirim?->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label for="tanggal_keluar_indonesia">Tanggal Keluar Indonesia</label>
                <input type="date" id="tanggal_keluar_indonesia" name="tanggal_keluar_indonesia" value="{{ old('tanggal_keluar_indonesia', $barang->tanggal_keluar_indonesia?->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label for="tanggal_sampai_indonesia">Tanggal Sampai di Indonesia</label>
                <input type="date" id="tanggal_sampai_indonesia" name="tanggal_sampai_indonesia" value="{{ old('tanggal_sampai_indonesia', $barang->tanggal_sampai_indonesia?->format('Y-m-d')) }}">
            </div>

            <h3>Biaya dan Harga</h3>

            <div class="field">
                <label for="biaya_terima">Biaya Terima</label>
                <input type="number" id="biaya_terima" name="biaya_terima" value="{{ old('biaya_terima', $barang->biaya_terima) }}" min="0" step="0.01">
            </div>

            <div class="field">
                <label for="harga_beli">Harga Beli</label>
                <input type="number" id="harga_beli" name="harga_beli" value="{{ old('harga_beli', $barang->harga_beli) }}" min="0" step="0.01">
            </div>

            <div class="field">
                <label for="harga_jual">Harga Jual</label>
                <input type="number" id="harga_jual" name="harga_jual" value="{{ old('harga_jual', $barang->harga_jual) }}" min="0" step="0.01">
            </div>

            <div class="field">
                <label for="lokasi_rak">Lokasi Rak</label>
                <input type="text" id="lokasi_rak" name="lokasi_rak" value="{{ old('lokasi_rak', $barang->lokasi_rak) }}" maxlength="100">
            </div>

            <div class="field">
                <label for="stok">Stok</label>
                <input type="number" id="stok" name="stok" value="{{ old('stok', $barang->stok) }}" min="0" step="1" required>
            </div>


            <div class="field">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="4">{{ old('deskripsi', $barang->deskripsi) }}</textarea>
            </div>

            <div class="form-card__actions">
                <button type="submit">Simpan Barang</button>
                <a href="{{ route('dashboard') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
