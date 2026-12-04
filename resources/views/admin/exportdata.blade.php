@extends('admin.main')

@section('title', 'Export Data Barang')

@section('styles')
    <style>
        .export-page {
            display: grid;
            gap: 20px;
        }

        .export-card {
            padding: 22px;
            border: 1px solid #d7ddea;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 3px 12px #00000012;
        }

        .export-card h2,
        .export-card h3 {
            margin-top: 0;
        }

        .export-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
        }

        .export-field {
            display: grid;
            gap: 6px;
        }

        .export-field label,
        .export-option {
            font-weight: 600;
        }

        .export-field input,
        .export-field select {
            width: 100%;
            min-height: 42px;
            padding: 9px 11px;
            border: 1px solid #cbd3e3;
            border-radius: 7px;
            background: #fff;
            color: #263044;
            font: inherit;
        }

        .export-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 10px;
        }

        .export-option {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 11px;
            border: 1px solid #d7ddea;
            border-radius: 8px;
            cursor: pointer;
        }

        .export-option input,
        .export-selection input {
            width: 18px;
            height: 18px;
            margin: 1px 0 0;
            accent-color: #22396F;
            flex: 0 0 auto;
        }

        .export-selection {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 14px;
        }

        .export-selection label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .export-table-wrap {
            overflow-x: auto;
            border: 1px solid #d7ddea;
            border-radius: 8px;
        }

        .export-table {
            width: 100%;
            min-width: 700px;
            border-collapse: collapse;
        }

        .export-table th,
        .export-table td {
            padding: 11px 12px;
            border-bottom: 1px solid #e5e9f2;
            text-align: left;
        }

        .export-table th {
            background: #f4f6fa;
            white-space: nowrap;
        }

        .export-table tr:last-child td {
            border-bottom: 0;
        }

        .export-button,
        .export-secondary-button {
            min-height: 42px;
            padding: 10px 16px;
            border: 0;
            border-radius: 7px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .export-button {
            background: #22396F;
            color: #fff;
        }

        .export-secondary-button {
            background: #e9edf7;
            color: #263044;
        }

        .export-help {
            margin: 6px 0 0;
            color: #515a70;
            font-size: 0.92rem;
        }

        .export-errors {
            padding: 14px 18px;
            border: 1px solid #e8b6b6;
            border-radius: 8px;
            background: #fff1f1;
            color: #8c2020;
        }

        .export-actions {
            display: flex;
            justify-content: flex-end;
        }

        .latest-opname-actions {
            margin-top: 14px;
        }

        @media (max-width: 600px) {
            .export-card {
                padding: 16px;
            }

            .export-actions,
            .export-button,
            .export-secondary-button {
                width: 100%;
            }

            .export-selection {
                align-items: stretch;
                flex-direction: column;
                gap: 12px;
            }

            .export-selection h2 {
                margin-bottom: 0;
            }

            .export-selection label {
                align-items: flex-start;
            }

            .export-table-wrap {
                overflow: visible;
                border: 0;
            }

            .export-table,
            .export-table tbody {
                display: block;
                width: 100%;
                min-width: 0;
            }

            .export-table thead {
                display: none;
            }

            .export-table tbody tr {
                display: grid;
                gap: 0;
                margin-bottom: 12px;
                overflow: hidden;
                border: 1px solid #d7ddea;
                border-radius: 8px;
                background: #fff;
            }

            .export-table tbody td {
                display: grid;
                grid-template-columns: 7rem minmax(0, 1fr);
                align-items: start;
                gap: 10px;
                padding: 10px 12px;
                border-bottom: 1px solid #e5e9f2;
                overflow-wrap: anywhere;
            }

            .export-table tbody td::before {
                content: attr(data-label);
                color: #475467;
                font-weight: 600;
            }

            .export-table tbody td:last-child {
                border-bottom: 0;
            }

            .export-table tbody td[colspan] {
                display: block;
            }

            .export-table tbody td[colspan]::before {
                content: none;
            }
        }
    </style>
@endsection

@section('content')
    <div class="export-page">
        <header>
            <h1>Export Data Barang</h1>
            <p>Pilih format, kolom, filter, pengurutan, dan barang yang ingin dimasukkan ke file.</p>
        </header>

        @if ($errors->any())
            <div class="export-errors" role="alert">
                <strong>Periksa kembali pilihan export:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('barang.export.download') }}" method="POST" class="export-page">
            @csrf

            <section class="export-card" aria-labelledby="export-format-title">
                <h2 id="export-format-title">Format file</h2>
                <div class="export-options">
                    <label class="export-option">
                        <input type="radio" name="format" value="xlsx" @checked(old('format', 'xlsx') === 'xlsx')>
                        <span>Excel (.xlsx)</span>
                    </label>
                    <label class="export-option">
                        <input type="radio" name="format" value="csv" @checked(old('format') === 'csv')>
                        <span>CSV (.csv)</span>
                    </label>
                </div>
            </section>

            <section class="export-card" aria-labelledby="export-qr-title">
                <h2 id="export-qr-title">QR Code</h2>
                <div class="export-options">
                    <label class="export-option">
                        <input type="radio" name="include_qr" value="no" @checked(old('include_qr', 'no') === 'no')>
                        <span>Tanpa QR Code</span>
                    </label>
                    <label class="export-option">
                        <input type="radio" name="include_qr" value="yes" @checked(old('include_qr') === 'yes')>
                        <span>Sertakan QR Code</span>
                    </label>
                </div>
                <p class="export-help">
                    Excel menyisipkan QR sebagai gambar di kolom tersendiri. CSV menyertakan tautan QR karena format CSV tidak mendukung gambar.
                </p>
            </section>

            <section class="export-card" aria-labelledby="export-filter-title">
                <h2 id="export-filter-title">Filter dan urutan data</h2>
                <div class="export-fields">
                    <div class="export-field">
                        <label for="search">Cari kode atau nama barang</label>
                        <input
                            id="search"
                            name="search"
                            type="search"
                            value="{{ old('search') }}"
                            maxlength="100"
                            placeholder="Contoh: bearing"
                        >
                    </div>

                    <div class="export-field">
                        <label for="category">Kategori</label>
                        <select id="category" name="category">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>
                                    {{ $category }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="export-field">
                        <label for="status">Status barang</label>
                        <select id="status" name="status">
                            <option value="all" @selected(old('status', 'all') === 'all')>Semua status</option>
                            <option value="active" @selected(old('status') === 'active')>Aktif</option>
                            <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif</option>
                        </select>
                    </div>

                    <div class="export-field">
                        <label for="sort_by">Urutkan berdasarkan</label>
                        <select id="sort_by" name="sort_by">
                            @foreach ($sortColumns as $column => $label)
                                <option value="{{ $column }}" @selected(old('sort_by', 'kode_barang') === $column)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="export-field">
                        <label for="sort_dir">Arah urutan</label>
                        <select id="sort_dir" name="sort_dir">
                            <option value="asc" @selected(old('sort_dir', 'asc') === 'asc')>A - Z / terkecil ke terbesar</option>
                            <option value="desc" @selected(old('sort_dir') === 'desc')>Z - A / terbesar ke terkecil</option>
                        </select>
                    </div>
                </div>
                <p class="export-help">Filter diterapkan sebelum data dimasukkan ke file.</p>
            </section>

            <section class="export-card" aria-labelledby="export-columns-title">
                <div class="export-selection">
                    <h2 id="export-columns-title">Kolom yang diekspor</h2>
                    <button class="export-secondary-button" type="button" data-select-columns>
                        Pilih semua kolom
                    </button>
                </div>
                @php($selectedColumns = is_array(old('columns')) ? old('columns') : array_keys($exportColumns))
                <div class="export-options">
                    @foreach ($exportColumns as $column => $label)
                        <label class="export-option">
                            <input
                                type="checkbox"
                                name="columns[]"
                                value="{{ $column }}"
                                @checked(in_array($column, $selectedColumns, true))
                            >
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="export-card" aria-labelledby="export-rows-title">
                <h2 id="export-rows-title">Data barang</h2>
                <div class="export-selection">
                    <label>
                        <input type="radio" name="data_scope" value="all" @checked(old('data_scope', 'all') === 'all')>
                        <span>Semua barang</span>
                    </label>
                    <label>
                        <input type="radio" name="data_scope" value="selected" @checked(old('data_scope') === 'selected')>
                        <span>Hanya barang yang dipilih</span>
                    </label>
                    <button class="export-secondary-button" type="button" data-select-rows>
                        Pilih semua barang di tabel
                    </button>
                </div>
                <p class="export-help">Pilih mode "Hanya barang yang dipilih" untuk mengaktifkan kotak centang di tabel.</p>

                @php($selectedRows = is_array(old('selected_barang')) ? old('selected_barang') : [])
                <div class="export-table-wrap">
                    <table class="export-table">
                        <thead>
                            <tr>
                                <th scope="col">Pilih</th>
                                <th scope="col">Kode Barang</th>
                                <th scope="col">Nama Barang</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Stok</th>
                                <th scope="col">Status</th>
                                <th scope="col">QR Code</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barangs as $barang)
                                <tr>
                                    <td data-label="Pilih">
                                        <input
                                            class="export-row-checkbox"
                                            type="checkbox"
                                            name="selected_barang[]"
                                            value="{{ $barang->kode_barang }}"
                                            @checked(in_array($barang->kode_barang, $selectedRows, true))
                                            @disabled(old('data_scope', 'all') !== 'selected')
                                            aria-label="Pilih {{ $barang->nama_barang }}"
                                        >
                                    </td>
                                    <td data-label="Kode Barang">{{ $barang->kode_barang }}</td>
                                    <td data-label="Nama Barang">{{ $barang->nama_barang }}</td>
                                    <td data-label="Kategori">{{ $barang->kategori ?: '-' }}</td>
                                    <td data-label="Stok">{{ $barang->stok }} {{ $barang->satuan }}</td>
                                    <td data-label="Status">{{ $barang->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                                    <td data-label="QR Code">
                                        @if ($barang->qr_path)
                                            <a href="{{ route('barang.downloadQr', ['barang' => $barang->kode_barang]) }}">
                                                Unduh QR
                                            </a>
                                        @else
                                            Tidak tersedia
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">Belum ada data barang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="export-actions">
                <button class="export-button" type="submit">Unduh Data Barang</button>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    <script>
        const exportForm = document.querySelector('form.export-page');
        const rowModeInputs = exportForm.querySelectorAll('input[name="data_scope"]');
        const rowCheckboxes = exportForm.querySelectorAll('.export-row-checkbox');
        const selectRowsButton = exportForm.querySelector('[data-select-rows]');
        const selectColumnsButton = exportForm.querySelector('[data-select-columns]');

        const updateRowSelection = () => {
            const selectedMode = exportForm.querySelector('input[name="data_scope"]:checked')?.value === 'selected';

            rowCheckboxes.forEach((checkbox) => {
                checkbox.disabled = !selectedMode;
            });
            selectRowsButton.disabled = !selectedMode;
        };

        rowModeInputs.forEach((input) => {
            input.addEventListener('change', updateRowSelection);
        });

        selectRowsButton.addEventListener('click', () => {
            const shouldCheck = [...rowCheckboxes].some((checkbox) => !checkbox.checked);

            rowCheckboxes.forEach((checkbox) => {
                checkbox.checked = shouldCheck;
            });
        });

        selectColumnsButton.addEventListener('click', () => {
            const columnCheckboxes = exportForm.querySelectorAll('input[name="columns[]"]');
            const shouldCheck = [...columnCheckboxes].some((checkbox) => !checkbox.checked);

            columnCheckboxes.forEach((checkbox) => {
                checkbox.checked = shouldCheck;
            });
            selectColumnsButton.textContent = shouldCheck ? 'Hapus semua pilihan kolom' : 'Pilih semua kolom';
        });

        updateRowSelection();
    </script>
@endsection
