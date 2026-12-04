@extends('admin.main')

@section('title', 'Laporan Stok Opname')

@section('styles')
    <style>
        .report-page {
            display: grid;
            gap: 22px;
        }

        .report-heading {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
        }

        .report-heading h2,
        .report-panel h3 {
            margin: 0;
            color: #1c2d52;
        }

        .report-heading p,
        .report-muted {
            margin: 6px 0 0;
            color: #667085;
        }

        .report-card,
        .report-panel {
            padding: 20px;
            border: 1px solid #dfe5ef;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 3px 12px #0000000a;
        }

        .report-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px;
        }

        .report-field {
            display: grid;
            gap: 6px;
        }

        .report-field label {
            color: #475467;
            font-size: .9rem;
            font-weight: 700;
        }

        .report-field input {
            min-height: 42px;
            padding: 8px 10px;
            border: 1px solid #cbd3e3;
            border-radius: 7px;
            color: #263044;
            font: inherit;
        }

        .report-button {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            padding: 9px 14px;
            border: 1px solid #22396f;
            border-radius: 7px;
            background: #22396f;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
            text-decoration: none;
        }

        .report-button--secondary {
            border-color: #cbd3e3;
            background: #fff;
            color: #263044;
        }

        .report-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .report-card__label {
            color: #667085;
            font-size: .9rem;
            font-weight: 700;
        }

        .report-card__value {
            display: block;
            margin-top: 8px;
            color: #22396f;
            font-size: clamp(1.6rem, 4vw, 2rem);
            font-weight: 800;
        }

        .report-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .report-panel {
            min-width: 0;
        }

        .report-panel__header {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 16px;
        }

        .report-table-wrap {
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .report-table th,
        .report-table td {
            padding: 11px 10px;
            border-bottom: 1px solid #edf0f5;
            vertical-align: top;
        }

        .report-table th {
            color: #475467;
            font-size: .82rem;
            white-space: nowrap;
        }

        .report-table td {
            color: #263044;
        }

        .report-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 999px;
            background: #fff2e5;
            color: #a14b00;
            font-size: .82rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .report-empty {
            padding: 18px 10px;
            color: #667085;
            text-align: center;
        }

        .report-pagination {
            margin-top: 16px;
        }

        .report-pagination nav > div:first-child {
            display: none;
        }

        .report-pagination nav > div:last-child {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
        }

        .report-pagination a,
        .report-pagination span {
            display: inline-block;
            padding: 6px 10px;
            border: 1px solid #dfe5ef;
            border-radius: 6px;
            color: #22396f;
            text-decoration: none;
        }

        @media (max-width: 760px) {
            .report-summary,
            .report-grid {
                grid-template-columns: 1fr;
            }

            .report-card,
            .report-panel {
                padding: 16px;
            }

            .report-filter {
                align-items: stretch;
            }

            .report-field,
            .report-field input,
            .report-filter .report-button {
                width: 100%;
            }
        }
    </style>
@endsection

@section('content')
    <div class="report-page">
        <header class="report-heading">
            <div>
                <h2>Laporan Stok Opname</h2>
                <p>Ringkasan barang keluar dan kondisi stok berdasarkan periode.</p>
            </div>
            <a
                class="report-button"
                href="https://forms.gle/qHqymc5tJbRMScFx6"
                target="_blank"
                rel="noopener noreferrer"
            >
                Isi Kuesioner
            </a>
        </header>

        <section class="report-card" aria-label="Filter periode laporan">
            <form class="report-filter" method="GET" action="{{ route('admin.laporan') }}">
                <div class="report-field">
                    <label for="tanggal_mulai">Tanggal mulai</label>
                    <input
                        id="tanggal_mulai"
                        name="tanggal_mulai"
                        type="date"
                        value="{{ $tanggalMulai }}"
                        required
                    >
                </div>
                <div class="report-field">
                    <label for="tanggal_akhir">Tanggal akhir</label>
                    <input
                        id="tanggal_akhir"
                        name="tanggal_akhir"
                        type="date"
                        value="{{ $tanggalAkhir }}"
                        required
                    >
                </div>
                <button class="report-button" type="submit">Tampilkan laporan</button>
                <a class="report-button report-button--secondary" href="{{ route('admin.laporan') }}">Bulan ini</a>
            </form>
            @if ($errors->any())
                <p class="report-muted" role="alert">{{ $errors->first() }}</p>
            @endif
        </section>

        <section class="report-summary" aria-label="Ringkasan barang keluar">
            <article class="report-card">
                <span class="report-card__label">Transaksi barang keluar</span>
                <strong class="report-card__value">{{ number_format((int) $ringkasan->jumlah_transaksi, 0, ',', '.') }}</strong>
                <p class="report-muted">Jumlah transaksi pada periode terpilih</p>
            </article>
            <article class="report-card">
                <span class="report-card__label">Total barang keluar</span>
                <strong class="report-card__value">{{ number_format((int) $ringkasan->total_barang_keluar, 0, ',', '.') }}</strong>
                <p class="report-muted">Akumulasi kuantitas barang keluar</p>
            </article>
            <article class="report-card">
                <span class="report-card__label">Jenis barang keluar</span>
                <strong class="report-card__value">{{ number_format((int) $ringkasan->jenis_barang_keluar, 0, ',', '.') }}</strong>
                <p class="report-muted">Barang unik yang tercatat keluar</p>
            </article>
        </section>

        <div class="report-grid">
            <section class="report-panel" aria-labelledby="barang-teratas-title">
                <div class="report-panel__header">
                    <h3 id="barang-teratas-title">Barang paling sering keluar</h3>
                    <span class="report-muted">Top 5 berdasarkan jumlah transaksi</span>
                </div>
                <div class="report-table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Transaksi</th>
                                <th>Total keluar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barangTeratas as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->barang->nama_barang }}</strong><br>
                                        <span class="report-muted">{{ $item->barang->kode_barang }}</span>
                                    </td>
                                    <td>{{ number_format((int) $item->jumlah_transaksi, 0, ',', '.') }} kali</td>
                                    <td>{{ number_format((int) $item->total_qty, 0, ',', '.') }} {{ $item->barang->satuan }}</td>
                                </tr>
                            @empty
                                <tr><td class="report-empty" colspan="3">Belum ada transaksi pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="report-panel" aria-labelledby="stok-menipis-title">
                <div class="report-panel__header">
                    <h3 id="stok-menipis-title">Stok menipis atau habis</h3>
                    <span class="report-muted">Stok sama dengan atau di bawah batas minimum</span>
                </div>
                <div class="report-table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Stok</th>
                                <th>Minimum</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stokMenipis as $barang)
                                <tr>
                                    <td>
                                        <strong>{{ $barang->nama_barang }}</strong><br>
                                        <span class="report-muted">{{ $barang->kode_barang }}</span>
                                    </td>
                                    <td>{{ $barang->stok }} {{ $barang->satuan }}</td>
                                    <td>{{ $barang->stok_minimum }} {{ $barang->satuan }}</td>
                                    <td><span class="report-badge">{{ $barang->stok <= 0 ? 'Habis' : 'Menipis' }}</span></td>
                                </tr>
                            @empty
                                <tr><td class="report-empty" colspan="4">Tidak ada barang di bawah stok minimum.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="report-panel" aria-labelledby="riwayat-title">
            <div class="report-panel__header">
                <div>
                    <h3 id="riwayat-title">Riwayat barang keluar</h3>
                    <p class="report-muted">Periode {{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d M Y') }} sampai {{ \Illuminate\Support\Carbon::parse($tanggalAkhir)->format('d M Y') }}</p>
                </div>
            </div>
            <div class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Barang</th>
                            <th>Jumlah keluar</th>
                            <th>Diinput oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayatTransaksi as $transaksi)
                            <tr>
                                <td>{{ $transaksi->created_at->format('d M Y, H:i') }}</td>
                                <td>
                                    <strong>{{ $transaksi->barang->nama_barang }}</strong><br>
                                    <span class="report-muted">{{ $transaksi->barang->kode_barang }}</span>
                                </td>
                                <td>{{ number_format($transaksi->qty, 0, ',', '.') }} {{ $transaksi->barang->satuan }}</td>
                                <td>
                                    {{ $transaksi->user->name }}<br>
                                    <span class="report-muted">{{ '@'.$transaksi->user->username }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="report-empty" colspan="4">Belum ada riwayat barang keluar pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($riwayatTransaksi->hasPages())
                <div class="report-pagination">{{ $riwayatTransaksi->links() }}</div>
            @endif
        </section>
    </div>
@endsection
