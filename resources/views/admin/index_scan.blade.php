@extends('admin.main')

@section('title', 'Opname Stok')

@section('styles')
    <style>
        .opname-page {
            display: grid;
            gap: 24px;
        }

        .opname-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
        }

        .opname-heading h2 {
            margin: 0;
            color: #172b4d;
            font-size: clamp(1.6rem, 3vw, 2rem);
            letter-spacing: -0.035em;
        }

        .opname-heading p {
            margin: 8px 0 0;
            color: #667085;
            line-height: 1.6;
        }

        .opname-heading .opname-eyebrow {
            margin: 0 0 6px;
            color: #3659a8;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .opname-create-form,
        .opname-inline-form {
            margin: 0;
        }

        .opname-button,
        .opname-link {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 14px;
            border: 1px solid transparent;
            border-radius: 9px;
            font: inherit;
            font-size: 0.875rem;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease, transform 140ms ease;
        }

        .opname-button:hover,
        .opname-link:hover {
            transform: translateY(-1px);
        }

        .opname-button:focus-visible,
        .opname-link:focus-visible {
            outline: 3px solid #9db8f5;
            outline-offset: 2px;
        }

        .opname-button--primary {
            background: #294f9b;
            color: #fff;
            box-shadow: 0 4px 10px rgba(41, 79, 155, 0.18);
        }

        .opname-button--primary:hover {
            background: #203f7e;
        }

        .opname-button--neutral,
        .opname-link {
            border-color: #d7deea;
            background: #fff;
            color: #34425c;
        }

        .opname-button--neutral:hover,
        .opname-link:hover {
            border-color: #aab9d4;
            background: #f7f9fc;
        }

        .opname-button--danger {
            border-color: #f2c8c8;
            background: #fff;
            color: #b42318;
        }

        .opname-button--danger:hover {
            border-color: #e7a4a4;
            background: #fff5f5;
        }

        .opname-alert {
            padding: 14px 16px;
            border: 1px solid;
            border-radius: 10px;
            line-height: 1.5;
        }

        .opname-alert--success {
            border-color: #b7e4c7;
            background: #effaf3;
            color: #17663a;
        }

        .opname-alert--error {
            border-color: #f0c2c2;
            background: #fff4f3;
            color: #a12622;
        }

        .opname-table-card {
            overflow: hidden;
            border: 1px solid #e3e8f0;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(27, 44, 75, 0.06);
        }

        .opname-table-scroll {
            overflow-x: auto;
        }

        .opname-table {
            width: 100%;
            min-width: 760px;
            border-collapse: collapse;
            text-align: left;
        }

        .opname-table th {
            padding: 14px 18px;
            background: #f7f9fc;
            color: #667085;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.07em;
            text-transform: uppercase;
        }

        .opname-table td {
            padding: 16px 18px;
            border-top: 1px solid #edf0f5;
            color: #344054;
            font-size: 0.9rem;
            vertical-align: middle;
        }

        .opname-table tbody tr:hover {
            background: #fbfcfe;
        }

        .opname-table .opname-id {
            color: #98a2b3;
            font-variant-numeric: tabular-nums;
        }

        .opname-code {
            color: #172b4d;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .opname-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .opname-status--berjalan {
            background: #fff4d6;
            color: #8a5700;
        }

        .opname-status--selesai {
            background: #e7f6ec;
            color: #17663a;
        }

        .opname-status--batal {
            background: #f0f1f3;
            color: #596273;
        }

        .opname-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .opname-empty {
            padding: 42px 18px !important;
            color: #667085 !important;
            text-align: center;
        }

        @media (max-width: 640px) {
            .opname-page {
                gap: 18px;
            }

            .opname-heading {
                align-items: stretch;
                flex-direction: column;
            }

            .opname-create-form,
            .opname-create-form .opname-button {
                width: 100%;
            }

            .opname-table th,
            .opname-table td {
                padding-right: 14px;
                padding-left: 14px;
            }
        }
    </style>
@endsection

@section('content')
    <section class="opname-page" aria-labelledby="opname-title">
        <header class="opname-heading">
            <div>
                <p class="opname-eyebrow">Persediaan</p>
                <h2 id="opname-title">Opname Stok</h2>
                <p>Kelola sesi pemeriksaan dan pencatatan stok barang.</p>
            </div>

            <form class="opname-create-form" action="{{ route('opname.store') }}" method="POST">
                @csrf
                <button class="opname-button opname-button--primary" type="submit">Buat Opname Baru</button>
            </form>
        </header>

        @if (session('success'))
            <p class="opname-alert opname-alert--success" role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->has('opname'))
            <p class="opname-alert opname-alert--error" role="alert">{{ $errors->first('opname') }}</p>
        @endif

        <div class="opname-table-card">
            <div class="opname-table-scroll">
                <table class="opname-table">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Kode Opname</th>
                            <th scope="col">Tanggal Opname</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($opnames as $opname)
                            <tr>
                                <td class="opname-id">{{ $opname->id }}</td>
                                <td class="opname-code">{{ $opname->kode_opname }}</td>
                                <td>{{ $opname->tanggal_opname->format('Y-m-d') }}</td>
                                <td>
                                    <span class="opname-status opname-status--{{ $opname->status }}">
                                        {{ ucfirst($opname->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="opname-actions">
                                        <a class="opname-link" href="{{ route('opname.show', $opname) }}">Detail</a>
                                        @if ($opname->status === 'berjalan')
                                            <a class="opname-link" href="{{ route('opname.scan', $opname) }}">Mulai scan</a>
                                            <form class="opname-inline-form" action="{{ route('opname.finish', $opname) }}" method="POST" onsubmit="return confirm('Selesaikan opname dan nolkan stok barang yang belum discan?')">
                                                @csrf
                                                <button class="opname-button opname-button--neutral" type="submit">Selesai</button>
                                            </form>
                                        @elseif ($opname->status === 'selesai')
                                            <form
                                                class="opname-inline-form"
                                                data-hapus-opname
                                                data-kode-opname="{{ $opname->kode_opname }}"
                                                action="{{ route('opname.destroy', $opname) }}"
                                                method="POST"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button class="opname-button opname-button--danger" type="submit">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="opname-empty" colspan="5">Belum ada sesi opname.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        const formOpnameSedangDikonfirmasi = new WeakSet();
        const formOpnameSudahDikonfirmasi = new WeakSet();

        document.querySelectorAll('form[data-hapus-opname]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                if (formOpnameSudahDikonfirmasi.has(form)) {
                    formOpnameSudahDikonfirmasi.delete(form);
                    return;
                }

                event.preventDefault();

                if (formOpnameSedangDikonfirmasi.has(form)) {
                    return;
                }

                formOpnameSedangDikonfirmasi.add(form);
                const hasilKonfirmasi = await Swal.fire({
                    title: 'Hapus opname selesai?',
                    text: `Sesi ${form.dataset.kodeOpname} akan dihapus. Stok barang saat ini tidak akan diubah.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#b42318',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                });
                formOpnameSedangDikonfirmasi.delete(form);

                if (hasilKonfirmasi.isConfirmed) {
                    formOpnameSudahDikonfirmasi.add(form);
                    form.requestSubmit();
                }
            });
        });
    </script>
@endsection
