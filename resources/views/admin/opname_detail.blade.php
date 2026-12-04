@extends('admin.main')

@section('title', 'Detail Opname')

@section('styles')
    <style>
        .opname-detail-page {
            display: grid;
            gap: 24px;
        }

        .opname-detail-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
        }

        .opname-detail-heading h2 {
            margin: 0;
            color: #172b4d;
            font-size: clamp(1.55rem, 3vw, 2rem);
            letter-spacing: -0.035em;
        }

        .opname-detail-heading p {
            margin: 8px 0 0;
            color: #667085;
            line-height: 1.6;
        }

        .opname-detail-eyebrow {
            margin: 0 0 6px !important;
            color: #3659a8 !important;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .opname-detail-actions,
        .opname-detail-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .opname-detail-button {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            padding: 9px 14px;
            border: 1px solid #d7deea;
            border-radius: 9px;
            background: #fff;
            color: #34425c;
            font: inherit;
            font-size: 0.875rem;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease, transform 140ms ease;
        }

        .opname-detail-button:hover {
            transform: translateY(-1px);
            border-color: #aab9d4;
            background: #f7f9fc;
        }

        .opname-detail-button:focus-visible {
            outline: 3px solid #9db8f5;
            outline-offset: 2px;
        }

        .opname-detail-button--primary {
            border-color: #294f9b;
            background: #294f9b;
            color: #fff;
            box-shadow: 0 4px 10px rgba(41, 79, 155, 0.18);
        }

        .opname-detail-button--primary:hover {
            border-color: #203f7e;
            background: #203f7e;
        }

        .opname-detail-alert {
            padding: 14px 16px;
            border: 1px solid;
            border-radius: 10px;
            line-height: 1.5;
        }

        .opname-detail-alert--success {
            border-color: #b7e4c7;
            background: #effaf3;
            color: #17663a;
        }

        .opname-detail-alert--error {
            border-color: #f0c2c2;
            background: #fff4f3;
            color: #a12622;
        }

        .opname-detail-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .opname-detail-summary-card {
            display: grid;
            gap: 8px;
            min-width: 0;
            padding: 18px 20px;
            border: 1px solid #e3e8f0;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 5px 16px rgba(27, 44, 75, 0.04);
        }

        .opname-detail-summary-label {
            color: #667085;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .opname-detail-summary-value {
            color: #172b4d;
            font-size: 1.05rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .opname-detail-status {
            display: inline-flex;
            width: fit-content;
            align-items: center;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .opname-detail-status--berjalan {
            background: #fff4d6;
            color: #8a5700;
        }

        .opname-detail-status--selesai {
            background: #e7f6ec;
            color: #17663a;
        }

        .opname-detail-status--batal {
            background: #f0f1f3;
            color: #596273;
        }

        .opname-detail-table-card {
            overflow: hidden;
            border: 1px solid #e3e8f0;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(27, 44, 75, 0.06);
        }

        .opname-detail-table-header {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            padding: 20px 20px 16px;
        }

        .opname-detail-table-header h3 {
            margin: 0;
            color: #172b4d;
            font-size: 1rem;
        }

        .opname-detail-table-header p {
            margin: 0;
            color: #667085;
            font-size: 0.85rem;
        }

        .opname-detail-table-header .opname-detail-button {
            flex-shrink: 0;
        }

        .opname-detail-table-scroll {
            overflow-x: auto;
        }

        .opname-detail-table {
            width: 100%;
            min-width: 880px;
            border-collapse: collapse;
            text-align: left;
        }

        .opname-detail-table th {
            padding: 13px 16px;
            background: #f7f9fc;
            color: #667085;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .opname-detail-table td {
            padding: 15px 16px;
            border-top: 1px solid #edf0f5;
            color: #344054;
            font-size: 0.875rem;
            vertical-align: middle;
        }

        .opname-detail-table tbody tr:hover {
            background: #fbfcfe;
        }

        .opname-detail-product-code {
            color: #172b4d;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .opname-detail-number {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .opname-detail-difference {
            font-weight: 700;
        }

        .opname-detail-difference--positive {
            color: #17663a !important;
        }

        .opname-detail-difference--negative {
            color: #b42318 !important;
        }

        .opname-detail-source {
            display: inline-flex;
            padding: 5px 9px;
            border-radius: 999px;
            background: #eef2fa;
            color: #405780;
            font-size: 0.75rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .opname-detail-date {
            color: #667085 !important;
            font-size: 0.8rem !important;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .opname-detail-empty {
            padding: 40px 18px !important;
            color: #667085 !important;
            text-align: center;
        }

        @media (max-width: 720px) {
            .opname-detail-heading {
                align-items: stretch;
                flex-direction: column;
            }

            .opname-detail-summary {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .opname-detail-summary-card {
                padding: 15px 17px;
            }
        }

        @media (max-width: 480px) {
            .opname-detail-page {
                gap: 18px;
            }

            .opname-detail-actions,
            .opname-detail-actions > *,
            .opname-detail-form {
                width: 100%;
            }

            .opname-detail-button {
                width: 100%;
            }

            .opname-detail-table-header {
                align-items: flex-start;
                flex-direction: column;
                padding: 17px 16px 14px;
            }
        }
    </style>
@endsection

@section('content')
    <section class="opname-detail-page" aria-labelledby="opname-detail-title">
        <header class="opname-detail-heading">
            <div>
                <p class="opname-detail-eyebrow">Persediaan / Detail sesi</p>
                <h2 id="opname-detail-title">Detail Opname {{ $opname->kode_opname }}</h2>
                <p>Rincian hasil pencatatan barang pada sesi opname ini.</p>
            </div>

            <div class="opname-detail-actions">
                @if ($opname->status === 'berjalan')
                    <a class="opname-detail-button opname-detail-button--primary" href="{{ route('opname.scan', $opname) }}">
                        Mulai / lanjutkan scan
                    </a>
                    <form
                        class="opname-detail-form"
                        action="{{ route('opname.finish', $opname) }}"
                        method="POST"
                        onsubmit="return confirm('Selesaikan opname dan nolkan stok barang yang belum discan?')"
                    >
                        @csrf
                        <button class="opname-detail-button" type="submit">Selesaikan opname</button>
                    </form>
                @endif
                <a class="opname-detail-button" href="{{ route('opname.index') }}">Kembali ke daftar opname</a>
            </div>
        </header>

        @if (session('success'))
            <p class="opname-detail-alert opname-detail-alert--success" role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->has('opname'))
            <p class="opname-detail-alert opname-detail-alert--error" role="alert">{{ $errors->first('opname') }}</p>
        @endif

        <div class="opname-detail-summary" aria-label="Ringkasan opname">
            <div class="opname-detail-summary-card">
                <span class="opname-detail-summary-label">Tanggal opname</span>
                <span class="opname-detail-summary-value">{{ $opname->tanggal_opname->format('Y-m-d') }}</span>
            </div>
            <div class="opname-detail-summary-card">
                <span class="opname-detail-summary-label">Status sesi</span>
                <span class="opname-detail-status opname-detail-status--{{ $opname->status }}">
                    {{ ucfirst($opname->status) }}
                </span>
            </div>
            <div class="opname-detail-summary-card">
                <span class="opname-detail-summary-label">Barang tercatat</span>
                <span class="opname-detail-summary-value">{{ $opname->details->count() }} barang</span>
            </div>
        </div>

        <section class="opname-detail-table-card" aria-labelledby="opname-detail-items-title">
            <header class="opname-detail-table-header">
                <div>
                    <h3 id="opname-detail-items-title">Rincian barang</h3>
                    <p>{{ $opname->details->count() }} barang dalam sesi ini</p>
                </div>
                <a class="opname-detail-button opname-detail-button--primary" href="{{ route('opname.export', $opname) }}">
                    Download Excel
                </a>
            </header>
            <div class="opname-detail-table-scroll">
                <table class="opname-detail-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode Barang</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Stok Sistem</th>
                            <th scope="col">Qty Aktual</th>
                            <th scope="col">Selisih</th>
                            <th scope="col">Sumber</th>
                            <th scope="col">Dihitung Pada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($opname->details as $detail)
                            <tr>
                                <td class="opname-detail-product-code">{{ $detail->kode_barang }}</td>
                                <td>{{ $detail->barang?->nama_barang ?? '-' }}</td>
                                <td class="opname-detail-number">{{ $detail->stok_sistem }}</td>
                                <td class="opname-detail-number">{{ $detail->qty_aktual }}</td>
                                <td class="opname-detail-number opname-detail-difference {{ $detail->selisih > 0 ? 'opname-detail-difference--positive' : ($detail->selisih < 0 ? 'opname-detail-difference--negative' : '') }}">
                                    {{ $detail->selisih > 0 ? '+' : '' }}{{ $detail->selisih }}
                                </td>
                                <td>
                                    <span class="opname-detail-source">
                                        {{ $detail->sumber === 'otomatis_nol' ? 'Otomatis nol' : 'Scan' }}
                                    </span>
                                </td>
                                <td class="opname-detail-date">{{ $detail->dihitung_pada->format('Y-m-d H:i:s') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="opname-detail-empty" colspan="7">Belum ada barang yang dicatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection
