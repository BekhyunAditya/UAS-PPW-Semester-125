<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Panel') | MainYuk!</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <style>
    .alert-box {
        padding: 10px 14px;
        border-radius: 10px;
        margin-bottom: 14px;
        font-size: 12px;
        font-weight: 500
    }

    .alert-ok {
        background: #c9f0d6;
        color: #17743a
    }

    .alert-bad {
        background: #f9c8ce;
        color: #c0283a
    }

    .fl select,
    .fl input[type="date"] {
        border: 0;
        outline: 0;
        font: inherit;
        font-size: 11px;
        background: none;
        color: var(--navy);
        cursor: pointer
    }

    .inline-form {
        display: inline
    }

    .btn-s {
        cursor: pointer
    }

    .btn-danger-s {
        border-color: #f2b6bd;
        color: #c0283a
    }

    .btn-ok-s {
        border-color: #9be0b3;
        color: #17743a
    }
    </style>
</head>

<body>
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <defs>
            <symbol id="i-home" viewBox="0 0 24 24">
                <path d="M3 11l9-8 9 8" />
                <path d="M5 10v10h5v-6h4v6h5V10" />
            </symbol>
            <symbol id="i-cal" viewBox="0 0 24 24">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path d="M3 10h18M8 3v4M16 3v4M8 14h2M12 14h2M16 14h2M8 18h2M12 18h2" />
            </symbol>
            <symbol id="i-pin" viewBox="0 0 24 24">
                <path d="M12 22s7-6.5 7-12a7 7 0 10-14 0c0 5.5 7 12 7 12z" />
                <circle cx="12" cy="10" r="2.5" />
            </symbol>
            <symbol id="i-back" viewBox="0 0 24 24">
                <path d="M9 14L4 9l5-5" />
                <path d="M4 9h11a5 5 0 010 10h-3" />
            </symbol>
            <symbol id="i-user" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <circle cx="12" cy="10" r="3.2" />
                <path d="M5.8 18.5c1.5-2.5 3.5-3.5 6.2-3.5s4.7 1 6.2 3.5" />
            </symbol>
            <symbol id="i-out" viewBox="0 0 24 24">
                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4" />
                <path d="M16 17l5-5-5-5M21 12H9" />
            </symbol>
            <symbol id="i-search" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3" />
            </symbol>
            <symbol id="i-bell" viewBox="0 0 24 24">
                <path d="M6 8a6 6 0 0112 0c0 7 3 8 3 8H3s3-1 3-8" />
                <path d="M10.3 21a1.9 1.9 0 003.4 0" />
            </symbol>
            <symbol id="i-chev" viewBox="0 0 24 24">
                <path d="M6 9l6 6 6-6" />
            </symbol>
            <symbol id="i-users" viewBox="0 0 24 24">
                <circle cx="9" cy="8" r="4" />
                <path d="M1.5 21c0-4 3-6.5 7.5-6.5s7.5 2.5 7.5 6.5" />
                <path d="M16 4.2a4 4 0 010 7.6M19 15c2.5.8 3.5 3 3.5 6" />
            </symbol>
            <symbol id="i-court" viewBox="0 0 24 24">
                <rect x="2" y="5" width="20" height="14" rx="1.5" />
                <path d="M12 5v14" />
                <circle cx="12" cy="12" r="2.5" />
                <path d="M2 9.5h3.5v5H2M22 9.5h-3.5v5H22" />
            </symbol>
            <symbol id="i-coin" viewBox="0 0 24 24">
                <circle cx="12" cy="13" r="8" />
                <path
                    d="M12 8v10M14.5 10.5c-.5-1-1.5-1.3-2.5-1.3-1.5 0-2.5.8-2.5 2s1 1.7 2.5 2 2.5.8 2.5 2-1 2-2.5 2c-1.1 0-2.1-.4-2.5-1.4" />
                <path d="M8 3h8" />
            </symbol>
            <symbol id="i-check" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M7.5 12.5l3 3 6-6.5" />
            </symbol>
            <symbol id="i-clock" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 6v6l4 2" />
            </symbol>
            <symbol id="i-x" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M8.5 8.5l7 7M15.5 8.5l-7 7" />
            </symbol>
            <symbol id="i-ball" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8l3.5 2.5-1.3 4h-4.4l-1.3-4z" />
                <path d="M12 8V2.5M15.5 10.5L21 9M14.2 14.5l3.3 4.5M9.8 14.5L6.5 19M8.5 10.5L3 9" />
            </symbol>
            <symbol id="i-racket" viewBox="0 0 24 24">
                <ellipse cx="9.5" cy="9.5" rx="6" ry="7.5" transform="rotate(-45 9.5 9.5)" />
                <path d="M14 14l6.5 6.5M6 6l7 7M9 4l7 7M4 9l7 7" />
            </symbol>
            <symbol id="i-shuttle" viewBox="0 0 24 24">
                <path d="M14 10L6.5 3 3 6.5 10 14" />
                <path d="M7 7l3.5 3.5M5 9l3.5 3.5" />
                <circle cx="16.5" cy="16.5" r="4.5" />
                <path d="M13.5 19.5L21 22" />
            </symbol>
            <symbol id="i-wrench" viewBox="0 0 24 24">
                <path d="M14.7 6.3a4 4 0 005 5l-1 1a4 4 0 01-5-5z" />
                <path d="M13.5 10.5L4 20a1.5 1.5 0 002 2l9.5-9.5" />
                <path d="M14.5 5.5l3-3 3 3-3 3" />
            </symbol>
            <symbol id="i-plus" viewBox="0 0 24 24">
                <path d="M12 5v14M5 12h14" />
            </symbol>
            <symbol id="i-refresh" viewBox="0 0 24 24">
                <path d="M21 12a9 9 0 11-3-6.7L21 8" />
                <path d="M21 3v5h-5" />
            </symbol>
            <symbol id="i-l" viewBox="0 0 24 24">
                <path d="M15 6l-6 6 6 6" />
            </symbol>
            <symbol id="i-r" viewBox="0 0 24 24">
                <path d="M9 6l6 6-6 6" />
            </symbol>
            <symbol id="i-trophy" viewBox="0 0 24 24">
                <path d="M8 4h8v6a4 4 0 01-8 0z" />
                <path d="M8 6H4v1a4 4 0 004 4M16 6h4v1a4 4 0 01-4 4M12 14v4M8 21h8M9.5 18h5" />
            </symbol>
            <symbol id="i-bars" viewBox="0 0 24 24">
                <path d="M6 21V11M12 21V4M18 21v-8" />
            </symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24">
                <path d="M5 12h14M13 6l6 6-6 6" />
            </symbol>
        </defs>
    </svg>

    <section class="page" style="display:flex;">
        <aside class="sidebar">
            <div class="brand">
                <div class="logo"><img src="{{ asset('images/admin/logomainyuk.jpeg') }}" alt="Logo MainYuk!"></div>
                <h2>MainYuk!</h2>
                <small>Admin Panel</small>
            </div>

            <nav class="menu">
                <a href="{{ route('admin.dashboard') }}" class="{{ ($active ?? '') === 'dashboard' ? 'active' : '' }}">
                    <svg class="i">
                        <use href="#i-home" />
                    </svg><span>Dashboard</span>
                </a>
                <a href="{{ route('admin.booking') }}" class="{{ ($active ?? '') === 'booking' ? 'active' : '' }}">
                    <svg class="i">
                        <use href="#i-cal" />
                    </svg><span>Kelola Booking</span>
                </a>
                <a href="{{ route('admin.lapangan') }}" class="{{ ($active ?? '') === 'lapangan' ? 'active' : '' }}">
                    <svg class="i">
                        <use href="#i-pin" />
                    </svg><span>Kelola Lapangan</span>
                </a>
                <a href="{{ route('admin.pengguna') }}" class="{{ ($active ?? '') === 'pengguna' ? 'active' : '' }}">
                    <svg class="i">
                        <use href="#i-users" />
                    </svg><span>Data Pengguna</span>
                </a>
                <a href="{{ route('home') }}" class="small">
                    <svg class="i">
                        <use href="#i-back" />
                    </svg><span>Kembali ke Web Utama</span>
                </a>
            </nav>

            <div class="side-bottom">
                <div class="row">
                    <svg class="i">
                        <use href="#i-user" />
                    </svg>
                    <span>{{ session('admin.nama_admin', 'Administrator') }}</span>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="row"
                        style="width:100%;background:none;border:0;color:inherit;cursor:pointer;font:inherit;text-align:left;">
                        <svg class="i">
                            <use href="#i-out" />
                        </svg><span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <main class="main">
            <div class="topbar">
                <form class="search" method="GET" action="{{ $searchAction ?? route('admin.booking') }}">
                    <svg class="i">
                        <use href="#i-search" />
                    </svg>
                    <input type="text" name="q" value="{{ request('q') }}"
                        placeholder="{{ $searchPlaceholder ?? 'Cari di sini...' }}">
                </form>
                <span class="sp"></span>
                <a href="{{ route('admin.booking', ['status' => 'Menunggu']) }}" class="bell"
                    title="Booking Menunggu Konfirmasi">
                    <svg class="i">
                        <use href="#i-bell" />
                    </svg>
                </a>
                <div class="admin">
                    <span class="avatar">{{ strtoupper(substr(session('admin.nama_admin', 'A'), 0, 1)) }}</span>
                    {{ session('admin.nama_admin', 'Admin') }}
                </div>
            </div>

            @if(session('sukses'))
            <div class="alert-box alert-ok">{{ session('sukses') }}</div>
            @endif
            @if(session('gagal'))
            <div class="alert-box alert-bad">{{ session('gagal') }}</div>
            @endif

            @yield('content')
        </main>
    </section>
</body>

</html>