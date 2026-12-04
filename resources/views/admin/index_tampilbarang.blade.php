@extends('admin.main')

@section('title', 'Daftar Barang')

@section('styles')
    <style>
        .barang-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px;
        }

        #caribarang {
            /* display: block; */
            /* width: 100%; */
            max-width: 400px;
            /* margin: 0 auto 20px; */
            padding: 8px 12px;
            border: 1px solid #cbd3e3;
            border-radius: 7px;
            font-size: 1rem;
        }

        .barang-card {
            padding: 16px;
            border: 1px solid #d7ddea;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 3px 12px #00000012;
        }

        .barang-card h3 {
            margin-top: 0;
        }

        #caribarang {
            /* display: block; */
            width: 70%;
            max-width: 400px;
            /* margin: 0 auto 20px; */
            padding: 8px 12px;
            border: 1px solid #cbd3e3;
            border-radius: 7px;
            font-size: 1rem;
        }

        .barang-qr {
            display: block;
            width: 140px;
            height: 140px;
            margin: 0 auto 16px;
            object-fit: contain;
        }

        .action-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 20px 0;
        }

        .action-toolbar__buttons,
        .barang-card__actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid transparent;
            border-radius: 7px;
            background: #22396F;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            transition: background-color 150ms ease, border-color 150ms ease, transform 150ms ease;
        }

        .btn:hover {
            background: #1a2d59;
        }

        .btn:active {
            transform: translateY(1px);
        }

        .btn:focus-visible {
            outline: 3px solid #aabbe5;
            outline-offset: 2px;
        }

        .btn--secondary {
            border-color: #cbd3e3;
            background: #fff;
            color: #263044;
        }

        .btn--secondary:hover {
            border-color: #9aa8c9;
            background: #e9edf7;
        }

        .btn--danger {
            background: #b42318;
        }

        .btn--danger:hover {
            background: #912018;
        }

        .btn--move .icon img {
            filter: brightness(0) invert(1);
        }

        .btn .icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            font-size: 1.1rem;
        }

        .barang-card__actions {
            margin-top: 16px;
        }

        @media (max-width: 600px) {
            .action-toolbar {
                align-items: stretch;
                justify-content: center;
            }

            .action-toolbar > .btn {
                width: 100%;
            }

            .action-toolbar__buttons {
                width: 100%;
                flex-wrap: nowrap;
                justify-content: center;
            }

            .action-toolbar__buttons .btn {
                flex: 1 1 0;
                min-width: 0;
            }

            .btn--icon-label .label {
                position: absolute;
                z-index: 2;
                bottom: calc(100% + 8px);
                left: 50%;
                padding: 6px 9px;
                border-radius: 5px;
                background: #263044;
                color: #fff;
                font-size: 0.8rem;
                font-weight: 500;
                white-space: nowrap;
                opacity: 0;
                pointer-events: none;
                transform: translate(-50%, 4px);
                transition: opacity 150ms ease, transform 150ms ease, visibility 150ms ease;
                visibility: hidden;
            }

            .btn--icon-label:hover .label,
            .btn--icon-label:focus-visible .label {
                opacity: 1;
                transform: translate(-50%, 0);
                visibility: visible;
            }
        }
    </style>
@endsection
@section('content')
    @php
        $isAdmin = auth()->user()?->role?->nama_role === 'Admin';
        $isKaryawan = auth()->user()?->role?->nama_role === 'Karyawan';
    @endphp

    <h2>Daftar Barang</h2>
    {{-- <label for="caribarang">Cari barang</label> --}}
    <input
        type="search"
        name="caribarang"
        id="caribarang"
        placeholder="Cari nama atau kode barang..."
        oninput="filterBarang()"
    >

    @if ($isAdmin)
        <form id="form-pindah-barang" action="{{ route('barang.move') }}" method="POST">
            @csrf
            <input type="hidden" name="lokasi_rak" id="lokasi-rak-baru">

            <div class="action-toolbar" aria-label="Aksi barang">
                <a
                    class="btn btn--secondary"
                    href="{{ route('barang.downloadAllQr') }}"
                    title="Download QR Code semua barang"
                >
                    Download Semua QR
                </a>

                <div class="action-toolbar__buttons">
                    <button
                        class="btn btn--move btn--icon-label"
                        type="button"
                        onclick="pindahkanBarang()"
                        title="Pindah Rak"
                        aria-label="Pindah barang terpilih"
                    >
                        <span class="icon" aria-hidden="true"><img src="{{ asset("poto/people.png") }}" alt="" srcset=""></span>
                        <span class="label">Pindah</span>
                    </button>
                    <button
                        class="btn btn--secondary btn--icon-label"
                        type="submit"
                        formaction="{{ route('barang.downloadSelectedQr') }}"
                        formmethod="POST"
                        title="Download QR Code untuk barang yang dipilih"
                        aria-label="Download QR barang terpilih"
                    >
                        <span class="icon" aria-hidden="true"><img src="{{ asset("poto/down-to-line.png") }}" alt="" srcset=""></span>
                        <span class="label">Download Terpilih</span>
                    </button>
                    <button
                        class="btn btn--danger btn--icon-label"
                        type="submit"
                        name="_method"
                        value="DELETE"
                        formaction="{{ route('barang.destroy') }}"
                        formmethod="POST"
                        title="Hapus barang yang dipilih"
                        aria-label="Hapus barang yang dipilih"
                        onclick="return hapusBarangTerpilih(event)"
                    >
                        <span class="icon" aria-hidden="true">🗑️</span>
                        <span class="label">Hapus Terpilih</span>
                    </button>
                </div>
            </div>
    @endif

    <div
        class="barang-grid"
        id="barang-grid"
        @if ($isAdmin || $isKaryawan)
            data-withdrawal-url="{{ route('barang.keluar.store') }}"
            data-csrf-token="{{ csrf_token() }}"
        @endif
    >
        @forelse ($barangs as $item)
            <article class="barang-card">
                @if ($isAdmin)
                    <label for="barang-{{ $item->kode_barang }}">
                        <input
                            type="checkbox"
                            name="selected_barang[]"
                            id="barang-{{ $item->kode_barang }}"
                            value="{{ $item->kode_barang }}"
                        >
                        Pilih barang
                    </label>
                @endif

                @if ($item->qr_path)
                    @if ($isAdmin)
                        <a href="{{ route('barang.downloadQr', ['barang' => $item->kode_barang]) }}">
                            <img
                                class="barang-qr"
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->qr_path) }}"
                                alt="QR Code {{ $item->kode_barang }}"
                            >
                        </a>
                    @endif
                    @if (! $isAdmin)
                        <img
                            class="barang-qr"
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->qr_path) }}"
                            alt="QR Code {{ $item->kode_barang }}"
                        >
                    @endif
                @else
                    <p>QR Code belum tersedia.</p>
                @endif

                <h3>{{ $item->nama_barang }}</h3>
                <p>Kode Barang: {{ $item->kode_barang }}</p>
                <p class="barang-card__stock">Stok: {{ $item->stok }} {{ $item->satuan }}</p>
                <p>Lokasi Rak: {{ $item->lokasi_rak ?? '-' }}</p>
                @if ($isAdmin || $isKaryawan)
                    <div class="barang-card__actions">
                        @if ($isAdmin)
                            <a class="btn" href="{{ route('barang.detail', $item->kode_barang) }}">
                                Detail
                            </a>
                            <a class="btn btn--secondary" href="{{ route('barang.edit', $item->id_barang) }}">
                                Edit
                            </a>
                            <button
                                class="btn btn--danger btn--icon-label"
                                type="submit"
                                name="_method"
                                value="DELETE"
                                formaction="{{ route('barang.destroy') }}"
                                formmethod="POST"
                                title="Hapus barang ini"
                                aria-label="Hapus barang ini"
                                onclick="return hapusBarangIndividu(event, this)"
                            >
                                <span class="icon" aria-hidden="true">🗑️</span>
                                <span class="label">Hapus</span>
                            </button>
                            <button
                                class="btn"
                                type="button"
                                data-take-barang
                                data-kode-barang="{{ $item->kode_barang }}"
                                data-nama-barang="{{ $item->nama_barang }}"
                                data-stock="{{ $item->stok }}"
                                @disabled($item->stok <= 0)
                            >
                                Ambil Barang
                            </button>
                        @elseif ($isKaryawan)
                            <button
                                class="btn"
                                type="button"
                                data-take-barang
                                data-kode-barang="{{ $item->kode_barang }}"
                                data-nama-barang="{{ $item->nama_barang }}"
                                data-stock="{{ $item->stok }}"
                                @disabled($item->stok <= 0)
                            >
                                Ambil Barang
                            </button>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <p>Belum ada barang yang terdaftar.</p>
        @endforelse
    </div>

    @if ($isAdmin)
        </form>
    @endif

    <p id="barang-tidak-ditemukan" hidden>Barang tidak ditemukan.</p>
@endsection

@section('scripts')
    <script>
        const barangGrid = document.getElementById('barang-grid');

        if (barangGrid?.dataset.withdrawalUrl) {
            barangGrid.querySelectorAll('[data-take-barang]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const stokTersedia = Number(button.dataset.stock);
                    const hasilInput = await Swal.fire({
                        title: 'Ambil Barang',
                        text: `${button.dataset.namaBarang} (${button.dataset.kodeBarang}). Masukkan jumlah yang akan diambil.`,
                        input: 'number',
                        inputAttributes: {
                            min: 1,
                            max: stokTersedia,
                            step: 1,
                            inputmode: 'numeric',
                        },
                        showCancelButton: true,
                        confirmButtonText: 'Ambil',
                        cancelButtonText: 'Batal',
                        showLoaderOnConfirm: true,
                        allowOutsideClick: () => !Swal.isLoading(),
                        inputValidator: (value) => {
                            if (!/^[1-9]\d*$/.test(value ?? '')) {
                                return 'Jumlah yang diambil harus berupa bilangan bulat lebih dari nol.';
                            }

                            if (Number(value) > stokTersedia) {
                                return `Jumlah yang diambil melebihi stok tersedia (${stokTersedia}).`;
                            }
                        },
                        preConfirm: async (qty) => {
                            try {
                                const response = await fetch(barangGrid.dataset.withdrawalUrl, {
                                    method: 'POST',
                                    headers: {
                                        Accept: 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': barangGrid.dataset.csrfToken,
                                    },
                                    body: JSON.stringify({
                                        kode_barang: button.dataset.kodeBarang,
                                        qty,
                                    }),
                                });
                                const payload = await response.json();

                                if (!response.ok) {
                                    const message = payload.errors
                                        ? Object.values(payload.errors).flat().join(' ')
                                        : payload.message;

                                    throw new Error(message || 'Barang keluar gagal disimpan.');
                                }

                                return payload;
                            } catch (error) {
                                Swal.showValidationMessage(error.message);

                                return false;
                            }
                        },
                    });

                    if (!hasilInput.isConfirmed) {
                        return;
                    }

                    const { barang } = hasilInput.value;
                    button.dataset.stock = barang.stok;
                    button.closest('.barang-card').querySelector('.barang-card__stock').textContent =
                        `Stok: ${barang.stok} ${barang.satuan}`;
                    button.disabled = Number(barang.stok) <= 0;

                    await Swal.fire({
                        icon: 'success',
                        title: 'Barang berhasil diambil',
                        text: `${barang.kode_barang}: ${barang.qty} ${barang.satuan}. Sisa stok: ${barang.stok} ${barang.satuan}.`,
                        confirmButtonText: 'OK',
                    });
                });
            });
        }

        const tombolHapusDikonfirmasi = new WeakSet();

        async function hapusBarangIndividu(event, button) {
            if (tombolHapusDikonfirmasi.has(button)) {
                tombolHapusDikonfirmasi.delete(button);
                return true;
            }

            event.preventDefault();

            const card = button.closest('.barang-card');
            const checkboxBarangIni = card.querySelector('input[name="selected_barang[]"]');
            const namaBarang = card.querySelector('h3').textContent.trim();
            const hasilKonfirmasi = await Swal.fire({
                title: 'Hapus barang?',
                text: `Apakah Anda yakin ingin menghapus ${namaBarang}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#b42318',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
            });

            if (!hasilKonfirmasi.isConfirmed) {
                return false;
            }

            document.querySelectorAll('input[name="selected_barang[]"]').forEach((checkbox) => {
                checkbox.checked = checkbox === checkboxBarangIni;
            });

            tombolHapusDikonfirmasi.add(button);
            button.form.requestSubmit(button);
        }

        async function hapusBarangTerpilih(event) {
            const button = event.currentTarget;

            if (tombolHapusDikonfirmasi.has(button)) {
                tombolHapusDikonfirmasi.delete(button);
                return true;
            }

            event.preventDefault();

            const form = document.getElementById('form-pindah-barang');
            const barangTerpilih = form.querySelectorAll('input[name="selected_barang[]"]:checked');

            if (barangTerpilih.length === 0) {
                await Swal.fire({
                    title: 'Belum ada barang dipilih',
                    text: 'Pilih minimal satu barang yang akan dihapus.',
                    icon: 'warning',
                    confirmButtonText: 'Mengerti',
                });

                return false;
            }

            const hasilKonfirmasi = await Swal.fire({
                title: 'Hapus barang terpilih?',
                text: `Anda akan menghapus ${barangTerpilih.length} barang. Tindakan ini tidak dapat dibatalkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#b42318',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
            });

            if (!hasilKonfirmasi.isConfirmed) {
                return false;
            }

            tombolHapusDikonfirmasi.add(button);
            form.requestSubmit(button);
        }

        async function pindahkanBarang() {
            const form = document.getElementById('form-pindah-barang');
            const barangTerpilih = form.querySelectorAll('input[name="selected_barang[]"]:checked');

            if (barangTerpilih.length === 0) {
                await Swal.fire({
                    title: 'Belum ada barang dipilih',
                    text: 'Pilih minimal satu barang yang akan dipindahkan.',
                    icon: 'warning',
                    confirmButtonText: 'Mengerti',
                });

                return;
            }

            const hasilInput = await Swal.fire({
                title: 'Masukkan lokasi rak baru',
                input: 'text',
                inputPlaceholder: 'Contoh: Rak A1',
                inputAttributes: {
                    autocapitalize: 'characters',
                    maxlength: 100,
                },
                showCancelButton: true,
                confirmButtonText: 'Pindahkan',
                cancelButtonText: 'Batal',
                inputValidator: (value) => {
                    if (!value.trim()) {
                        return 'Lokasi rak wajib diisi.';
                    }
                },
            });

            if (!hasilInput.isConfirmed) {
                return;
            }

            document.getElementById('lokasi-rak-baru').value = hasilInput.value.trim().toUpperCase();
            form.submit();
        }

        function filterBarang() {
            const kataKunci = document.getElementById('caribarang').value
                .trim()
                .toLocaleLowerCase('id');
            const cards = document.querySelectorAll('.barang-card');
            let jumlahCocok = 0;

            cards.forEach((card) => {
                const cocok = card.textContent.toLocaleLowerCase('id').includes(kataKunci);

                card.hidden = !cocok;

                if (cocok) {
                    jumlahCocok += 1;
                }
            });

            document.getElementById('barang-tidak-ditemukan').hidden = jumlahCocok > 0;
        }
    </script>
    @if (session('success'))
        <script>
            Swal.fire({
                title: 'Berhasil',
                text: @js(session('success')),
                icon: 'success',
                confirmButtonText: 'OK',
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            Swal.fire({
                title: 'Tidak berhasil',
                text: @js(session('error')),
                icon: 'error',
                confirmButtonText: 'OK',
            });
        </script>
    @endif
    @if ($errors->any())
        <script>
            Swal.fire({
                title: 'Periksa kembali',
                text: @js(implode("\n", $errors->all())),
                icon: 'error',
                confirmButtonText: 'OK',
            });
        </script>
    @endif
@endsection