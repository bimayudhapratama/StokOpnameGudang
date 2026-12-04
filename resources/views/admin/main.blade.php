<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Stok Opname')</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            box-sizing: border-box;
        }

        #navigasi{
            display: flex;
            justify-content: center;
            align-items: center;
            list-style: none;
            padding: 0;
            margin: 0;
            gap: 16px;
        }

        li a {
            text-decoration: none;
            color: #fff;
            font-weight: bold;
            padding: 8px 16px;
            display: inline-block;
        }

        #navigasi li form {
            margin: 0;
        }

        .logout-button {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border: 0;
            background: transparent;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: bold;
            line-height: inherit;
        }

        .logout-button:focus-visible {
            outline: 2px solid #fff;
            outline-offset: 2px;
        }

        .gambarbh{
            background: #fff;
            border-radius: 50%;
        }

        .logout-icon {
            display: block;
            width: 35px;
            height: 35px;
            object-fit: contain;
            padding: 3px;
            border-radius: 50%;
            /* background: #fff; */
            filter: invert(14%) sepia(96%) saturate(6028%) hue-rotate(356deg) brightness(90%) contrast(120%);
        }

        .logout-text {
            display: none;
        }

        a{
            text-align: center;
        }

        body {
            margin: 0;
            background: #f4f6fa;
            color: #263044;
            font-family: Arial, sans-serif;
        }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 24px;
            background: #22396F;
            color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
        }

        .site-header h1 {
            max-width: 1100px;
            font-size: 1.55rem;
            margin: 0;
        }

        .navigation-toggle {
            display: none;
        }

        .page-content {
            width: min(1100px, calc(100% - 32px));
            margin: 32px auto;
        }

        @media (max-width: 600px) {
            .site-header {
                padding: 12px 16px;
            }

            .site-header h1 {
                font-size: 1.25rem;
            }

            .navigation-toggle {
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 5px;
                width: 44px;
                height: 44px;
                padding: 10px;
                border: 1px solid rgba(255, 255, 255, 0.7);
                border-radius: 6px;
                background: transparent;
                cursor: pointer;
            }

            .navigation-toggle span {
                display: block;
                width: 100%;
                height: 2px;
                border-radius: 2px;
                background: #fff;
            }

            .navigation-toggle:focus-visible {
                outline: 2px solid #fff;
                outline-offset: 3px;
            }

            #navigasi {
                display: none;
                position: absolute;
                top: 100%;
                right: 0;
                left: 0;
                flex-direction: column;
                align-items: stretch;
                gap: 0;
                padding: 8px 16px 16px;
                background: #22396F;
                z-index: 10;
            }

            #navigasi.is-open {
                display: flex;
            }

            #navigasi li a {
                display: block;
                padding: 12px 16px;
                text-align: left;
            }

            .logout-button {
                justify-content: flex-start;
                width: 100%;
                padding: 12px 16px;
            }

            .logout-icon {
                display: none;
            }

            .logout-text {
                display: inline;
            }

            .page-content {
                margin-top: 20px;
            }
        }
    </style>

    @yield('styles')
</head>
<body>
    <header class="site-header">
        <h1 title="Dashboard" onclick="window.location.href='{{ route('dashboard') }}'" style="cursor: pointer;">Stok Opname</h1>
        <button
            class="navigation-toggle"
            type="button"
            aria-label="Buka navigasi"
            aria-expanded="false"
            aria-controls="navigasi"
        >
            <span></span>
            <span></span>
            <span></span>
        </button>
        <ul id="navigasi">
            @if (auth()->user()?->role?->nama_role === 'Admin')
                <li><a href="{{ route('barang.keluar.scan') }}" style="color: #fff;">Scan Barang Keluar</a></li>
                <li><a href="{{ route('admin.tambahbarang') }}" style="color: #fff;">Tambah Barang</a></li>
                <li><a href="{{ route('admin.buatakun') }}" style="color: #fff;">Buat Akun</a></li>
                <li><a href="{{ route('barang.index') }}" style="color: #fff;">Daftar Barang</a></li>
                <li><a href="{{ route('opname.index') }}" style="color: #fff;">Opname Stok</a></li>
                <li><a href="{{ route('barang.export') }}" style="color: #fff;">Export Data</a></li>
                <li><a href="{{ route('admin.laporan') }}" style="color: #fff;">Laporan</a></li>
                @elseif (auth()->user()?->role?->nama_role === 'Karyawan')
                <li><a href="{{ route('barang.index') }}" style="color: #fff;">Daftar Barang</a></li>
                <li><a href="{{ route('barang.keluar.scan') }}" style="color: #fff;">Scan Barang Keluar</a></li>
            @endif
            <li>
                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button class="logout-button" type="submit" aria-label="Keluar">
                        <div class="gambarbh">
                            <img class="logout-icon" src="{{ asset('poto/logout.png') }}" alt="">
                        </div>
                        <span class="logout-text">Keluar</span>
                    </button>
                </form>
            </li>
        </ul>
    </header>

    <main class="page-content">
        @yield('content')
    </main>

    @yield('scripts')
    <script>
        const navigationToggle = document.querySelector('.navigation-toggle');
        const navigation = document.getElementById('navigasi');

        const closeNavigation = () => {
            navigation.classList.remove('is-open');
            navigationToggle.setAttribute('aria-expanded', 'false');
            navigationToggle.setAttribute('aria-label', 'Buka navigasi');
        };

        navigationToggle.addEventListener('click', () => {
            const isOpen = navigation.classList.toggle('is-open');
            navigationToggle.setAttribute('aria-expanded', String(isOpen));
            navigationToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
        });

        navigation.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', closeNavigation);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeNavigation();
            }
        });

        window.matchMedia('(min-width: 601px)').addEventListener('change', closeNavigation);
    </script>
</body>
</html>