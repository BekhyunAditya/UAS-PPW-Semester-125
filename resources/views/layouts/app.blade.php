<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KuyFokus')</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <!-- Font modern dari Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS utama aplikasi -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <!-- Tempat CSS tambahan khusus halaman tertentu -->
    @stack('styles')
</head>
<body>
    <div class="app-layout">

        <!-- Overlay gelap saat sidebar dibuka di layar HP -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="tutupSidebar()"></div>

        <!-- ==================== SIDEBAR NAVIGASI ==================== -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="{{ route('dashboard') }}" class="brand">
                    <img src="{{ asset('logo.png') }}" alt="Logo KuyFokus" class="brand-logo">
                    <span>KuyFokus</span>
                </a>
                <button type="button" class="sidebar-close" onclick="tutupSidebar()" aria-label="Tutup menu">
                    &times;
                </button>
            </div>

            <nav class="sidebar-nav">
                <span class="nav-label">Menu Utama</span>

                <a href="{{ route('dashboard') }}"
                   class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('tasks.page') }}"
                   class="nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span>Daftar Tugas</span>
                </a>

                <a href="{{ route('availability.page') }}"
                   class="nav-link {{ request()->routeIs('availability.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 7v5l3 3"></path>
                    </svg>
                    <span>Waktu Luang</span>
                </a>

                <a href="{{ route('schedule.page') }}"
                   class="nav-link {{ request()->routeIs('schedule.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                        <path d="M16 2v4M8 2v4M3 10h18"></path>
                    </svg>
                    <span>Jadwal Otomatis</span>
                </a>

                <a href="{{ route('focus-sessions.page') }}"
                   class="nav-link {{ request()->routeIs('focus-sessions.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="6 4 20 12 6 20 6 4"></polygon>
                    </svg>
                    <span>Sesi Pomodoro</span>
                </a>
            </nav>

            <!-- Info pengguna yang sedang login + tombol logout -->
            @auth
                <div class="sidebar-footer">
                    <div class="user-info">
                        <div class="user-name">{{ auth()->user()->name }}</div>
                        <div class="user-email">{{ auth()->user()->email }}</div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-logout">Keluar</button>
                    </form>
                </div>
            @endauth
        </aside>

        <!-- ==================== AREA UTAMA ==================== -->
        <div class="main-wrapper">

            <!-- Navbar Atas -->
            <header class="navbar">
                <div class="navbar-left">
                    <button type="button" class="menu-toggle" onclick="bukaSidebar()" aria-label="Buka menu">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
                </div>

                <div class="navbar-right">
                    <span class="navbar-date">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
            </header>

            <!-- Konten Utama Halaman -->
            <main class="main-content">

                <!-- Area Notifikasi Sukses & Error -->
                <div class="notification-area" id="notificationArea">
                    @if (session('success'))
                        <div class="alert alert-success" role="alert">
                            <span>{{ session('success') }}</span>
                            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-error" role="alert">
                            <span>{{ session('error') }}</span>
                            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-error" role="alert">
                            <div>
                                <strong>Terjadi kesalahan pada input:</strong>
                                <ul class="alert-list">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
                        </div>
                    @endif
                </div>

                <!-- Isi konten dari halaman anak (@section('content')) -->
                @yield('content')

            </main>
        </div>
    </div>

    <!-- Mini Timer Pomodoro Mengambang (tetap tampil saat pindah halaman) -->
    <a href="{{ route('focus-sessions.page') }}" class="pomodoro-float" id="pomodoroFloat" title="Buka halaman Sesi Pomodoro">
        <span class="pomodoro-dot" id="pomodoroFloatDot"></span>
        <div>
            <div class="pomodoro-float-label" id="pomodoroFloatLabel">Fokus</div>
            <div class="pomodoro-float-time" id="pomodoroFloatTime">25:00</div>
        </div>
    </a>

    <!-- JavaScript sederhana untuk sidebar responsif, notifikasi, & mini timer global -->
    <script>
        function bukaSidebar() {
            document.getElementById('sidebar').classList.add('open');
            document.getElementById('sidebarOverlay').classList.add('show');
        }

        function tutupSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('show');
        }

        // Helper untuk menampilkan notifikasi dari JavaScript (AJAX / fetch)
        function tampilkanNotifikasi(pesan, tipe = 'success') {
            const area = document.getElementById('notificationArea');
            const alertBox = document.createElement('div');
            alertBox.className = 'alert ' + (tipe === 'error' ? 'alert-error' : 'alert-success');
            alertBox.setAttribute('role', 'alert');

            const teks = document.createElement('span');
            teks.textContent = pesan;

            const tombolTutup = document.createElement('button');
            tombolTutup.type = 'button';
            tombolTutup.className = 'alert-close';
            tombolTutup.innerHTML = '&times;';
            tombolTutup.onclick = function () {
                alertBox.remove();
            };

            alertBox.appendChild(teks);
            alertBox.appendChild(tombolTutup);
            area.appendChild(alertBox);

            // Hilangkan notifikasi otomatis setelah 5 detik
            hilangkanOtomatis(alertBox);
        }

        function hilangkanOtomatis(elemenAlert) {
            setTimeout(function () {
                if (!elemenAlert || !elemenAlert.parentElement) return;
                elemenAlert.classList.add('fade-out');
                setTimeout(function () {
                    elemenAlert.remove();
                }, 300);
            }, 5000);
        }

        // Hilangkan otomatis notifikasi dari server (login berhasil, error, dll.) setelah 5 detik
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.notification-area .alert').forEach(hilangkanOtomatis);
        });

        // Mini Timer Global: baca status timer dari localStorage agar tetap terlihat saat pindah halaman
        (function jalankanMiniTimerGlobal() {
            const judulAsli = document.title;
            const sedangDiHalamanTimer = window.location.pathname.includes('/focus-sessions');

            function perbaruiMiniTimer() {
                const wadah = document.getElementById('pomodoroFloat');
                const simpanan = localStorage.getItem('kuyfokus_pomodoro');

                if (!simpanan) {
                    wadah.classList.remove('show');
                    document.title = judulAsli;
                    return;
                }

                const data = JSON.parse(simpanan);
                let sisa = data.sisaDetik || 0;

                if (data.berjalan && data.selesaiPada) {
                    sisa = Math.max(0, Math.round((data.selesaiPada - Date.now()) / 1000));
                }

                const menit = String(Math.floor(sisa / 60)).padStart(2, '0');
                const detik = String(sisa % 60).padStart(2, '0');
                const teksJam = `${menit}:${detik}`;

                // Tampilkan waktu di tab browser saat sedang berjalan
                document.title = data.berjalan ? `(${teksJam}) ${judulAsli}` : judulAsli;

                // Di halaman timer sendiri tidak perlu tampilkan pill mengambang (sudah ada timer besar)
                if (sedangDiHalamanTimer) {
                    wadah.classList.remove('show');
                    return;
                }

                const labelMode = data.mode === 'istirahat' ? 'Istirahat' : 'Fokus';
                document.getElementById('pomodoroFloatLabel').textContent =
                    data.judul ? `${labelMode} · ${data.judul}` : labelMode;
                document.getElementById('pomodoroFloatTime').textContent = teksJam;
                document.getElementById('pomodoroFloatDot').classList.toggle('paused', !data.berjalan);
                wadah.classList.add('show');
            }

            perbaruiMiniTimer();
            setInterval(perbaruiMiniTimer, 1000);
        })();
    </script>

    <!-- Tempat JS tambahan khusus halaman tertentu -->
    @stack('scripts')
</body>
</html>
