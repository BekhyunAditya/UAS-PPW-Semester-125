<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KuyFokus - Atur Tugas Kuliah, Jadwal Otomatis & Fokus Pomodoro</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="lp-body">

    <header class="lp-nav" id="lpNav">
        <div class="lp-container lp-nav-inner">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('logo.png') }}" alt="Logo KuyFokus" class="brand-logo">
                <span>KuyFokus</span>
            </a>

            <nav class="lp-nav-links">
                <a href="#fitur">Fitur</a>
                <a href="#perbandingan">Keunggulan</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="#tim">Tim Kami</a>
            </nav>

            <div class="lp-nav-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Daftar Gratis</a>
                @endauth
            </div>
        </div>
    </header>

    <section class="lp-hero">
        <div class="lp-hero-glow lp-glow-1" aria-hidden="true"></div>
        <div class="lp-hero-glow lp-glow-2" aria-hidden="true"></div>

        <div class="lp-container">

            <div class="lp-hero-center">
                <span class="lp-kicker anim-masuk delay-1">
                    <span class="lp-kicker-dot"></span>
                    Perencana Belajar Mahasiswa
                </span>

                <h1 class="lp-hero-title anim-masuk delay-2">
                    Selesaikan tugas kuliah <span class="lp-mark">lebih tenang</span> dengan jadwal yang tersusun otomatis.
                </h1>

                <p class="lp-hero-desc anim-masuk delay-3">
                    Masukkan daftar tugas dan waktu luang mingguanmu. KuyFokus akan menghitung prioritas, membagi slot belajar, dan menemanimu fokus dengan Pomodoro.
                </p>

                <div class="lp-hero-cta anim-masuk delay-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-dark btn-lg">Buka Dashboard &rarr;</a>
                        <a href="{{ route('tasks.page') }}" class="btn btn-secondary btn-lg">Kelola Tugas</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-dark btn-lg">Mulai Atur Jadwal &rarr;</a>
                        <a href="{{ route('login') }}" class="btn btn-secondary btn-lg">Masuk ke Akun</a>
                    @endauth
                </div>

                <div class="lp-hero-badges anim-masuk delay-4">
                    <span class="lp-mini-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        100% Gratis untuk Mahasiswa
                    </span>
                    <span class="lp-mini-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Penjadwalan Otomatis
                    </span>
                    <span class="lp-mini-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Timer Pomodoro Interaktif
                    </span>
                </div>
            </div>

            <div class="lp-bento">

                <div class="bento-card anim-masuk delay-5">
                    <div class="bento-head">
                        <div class="bento-label">Waktu Luang Mingguan</div>
                        <span class="bento-pill">7 jam/minggu</span>
                    </div>
                    <div class="slot-list">
                        <div class="slot-row">
                            <div>
                                <span class="slot-day">Senin</span>
                                <span class="slot-sub">2 blok belajar</span>
                            </div>
                            <span class="slot-time">15:00 – 17:00</span>
                        </div>
                        <div class="slot-row">
                            <div>
                                <span class="slot-day">Selasa</span>
                                <span class="slot-sub">2 blok belajar</span>
                            </div>
                            <span class="slot-time">19:00 – 21:00</span>
                        </div>
                        <div class="slot-row">
                            <div>
                                <span class="slot-day">Sabtu</span>
                                <span class="slot-sub">3 blok belajar</span>
                            </div>
                            <span class="slot-time">09:00 – 12:00</span>
                        </div>
                    </div>
                </div>

                <div class="bento-card bento-dark anim-masuk delay-6">
                    <div class="bento-head bento-head-center">
                        <div class="bento-label">Sesi Pomodoro</div>
                        <div class="demo-mode-tabs">
                            <button type="button" class="demo-tab active" id="tabFokus" onclick="pilihModeDemo('fokus')">Fokus</button>
                            <button type="button" class="demo-tab" id="tabIstirahat" onclick="pilihModeDemo('istirahat')">Istirahat</button>
                        </div>
                    </div>

                    <div class="demo-ring-wrap">
                        <svg class="demo-ring" viewBox="0 0 140 140" aria-hidden="true">
                            <circle class="demo-ring-bg" cx="70" cy="70" r="60"></circle>
                            <circle class="demo-ring-progress" id="demoRingProgress" cx="70" cy="70" r="60"></circle>
                        </svg>
                        <div class="demo-ring-center">
                            <div class="demo-clock" id="demoClock">25:00</div>
                            <div class="demo-status" id="demoStatus">Siap fokus</div>
                        </div>
                    </div>

                    <div class="demo-task-name">Laporan Basis Data &middot; 1 blok fokus</div>

                    <div class="demo-actions">
                        <button type="button" class="btn-demo-timer" id="btnDemoTimer" onclick="toggleDemoTimer()">
                            Coba Mulai
                        </button>
                        <button type="button" class="btn-demo-reset" onclick="resetDemoTimer()" title="Reset timer" aria-label="Reset timer">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path>
                                <path d="M3 3v5h5"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="bento-card anim-masuk delay-7">
                    <div class="bento-head">
                        <div class="bento-label">Status Tugas Aktif</div>
                        <span class="bento-pill bento-pill-green">On Track</span>
                    </div>

                    <div class="bento-task-list">
                        <div class="bento-task">
                            <div class="bento-task-head">
                                <span>Laporan Basis Data</span>
                                <span class="task-tag tag-red">Mendesak</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill fill-red" style="width: 85%;"></div>
                            </div>
                        </div>

                        <div class="bento-task">
                            <div class="bento-task-head">
                                <span>Pemrograman Web</span>
                                <span class="task-tag tag-brown">Terjadwal</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill fill-indigo" style="width: 55%;"></div>
                            </div>
                        </div>

                        <div class="bento-task">
                            <div class="bento-task-head">
                                <span>Analisis Sistem</span>
                                <span class="task-tag tag-green">Selesai</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill fill-green" style="width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <section class="lp-section" id="fitur">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal">
                <span class="lp-section-kicker">Fitur Unggulan</span>
                <h2>Semua yang Kamu Butuhkan untuk Tetap Fokus</h2>
                <p>Dirancang khusus agar jadwal kuliah, tugas menumpuk, dan waktu istirahatmu tetap seimbang.</p>
            </div>

            <div class="lp-feature-grid">
                <div class="lp-feature-card lp-reveal" style="--reveal-delay: 0.05s;">
                    <div class="stat-icon icon-indigo">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                    </div>
                    <h3>Prioritas Tugas Otomatis</h3>
                    <p>Sistem menghitung tingkat urgensi dan memberi peringatan jika ada tugas yang berisiko terlambat.</p>
                </div>

                <div class="lp-feature-card lp-reveal" style="--reveal-delay: 0.12s;">
                    <div class="stat-icon icon-green">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 3"></path>
                        </svg>
                    </div>
                    <h3>Atur Waktu Luang</h3>
                    <p>Tentukan jam luang mingguan dan pengecualian tanggal sibuk agar jadwal selalu realistis.</p>
                </div>

                <div class="lp-feature-card lp-reveal" style="--reveal-delay: 0.19s;">
                    <div class="stat-icon icon-violet">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                            <path d="M16 2v4M8 2v4M3 10h18"></path>
                        </svg>
                    </div>
                    <h3>Penjadwalan Otomatis</h3>
                    <p>Tugas Sprint dan Flexible otomatis ditempatkan ke slot waktu kosong terbaik sebelum deadline.</p>
                </div>

                <div class="lp-feature-card lp-reveal" style="--reveal-delay: 0.26s;">
                    <div class="stat-icon icon-red">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="6 4 20 12 6 20 6 4"></polygon>
                        </svg>
                    </div>
                    <h3>Sesi Fokus Pomodoro</h3>
                    <p>Pilih metode Pomodoro yang direkomendasikan dan pantau durasi fokus harianmu secara otomatis.</p>
                </div>
            </div>

            <div class="lp-compare-wrap lp-reveal" id="perbandingan">
                <div class="lp-compare-card lp-compare-before">
                    <div class="lp-compare-badge badge-muted">Tanpa KuyFokus</div>
                    <h3>Tugas menumpuk, bingung mulai dari mana</h3>
                    <ul class="lp-compare-list">
                        <li>
                            <span class="cmp-icon cmp-x">&times;</span>
                            <span>Sering menunda sampai H-1 deadline baru panik begadang</span>
                        </li>
                        <li>
                            <span class="cmp-icon cmp-x">&times;</span>
                            <span>Jadwal belajar bentrok dengan kelas, organisasi, atau istirahat</span>
                        </li>
                        <li>
                            <span class="cmp-icon cmp-x">&times;</span>
                            <span>Mudah terdistraksi dan tidak tahu progres nyata tiap tugas</span>
                        </li>
                    </ul>
                </div>

                <div class="lp-compare-card lp-compare-after">
                    <div class="lp-compare-badge badge-warm">Dengan KuyFokus</div>
                    <h3>Setiap tugas punya slot waktu yang jelas</h3>
                    <ul class="lp-compare-list">
                        <li>
                            <span class="cmp-icon cmp-check">&#10003;</span>
                            <span>Urutan prioritas otomatis berdasarkan deadline & sisa waktu</span>
                        </li>
                        <li>
                            <span class="cmp-icon cmp-check">&#10003;</span>
                            <span>Slot belajar menyesuaikan jam luang mingguanmu secara realistis</span>
                        </li>
                        <li>
                            <span class="cmp-icon cmp-check">&#10003;</span>
                            <span>Fokus lebih konsisten dengan sesi Pomodoro & progres real-time</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <div class="lp-wave" aria-hidden="true">
        <img src="{{ asset('svg/wave-top.svg') }}" alt="" class="lp-wave-img">
    </div>

    <section class="lp-section lp-section-alt" id="cara-kerja">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal">
                <span class="lp-section-kicker">Alur Singkat</span>
                <h2>Cara Kerja KuyFokus</h2>
                <p>Cukup 3 langkah sederhana untuk mengubah tugas menumpuk jadi jadwal yang terarah.</p>
            </div>

            <div class="lp-steps-grid">
                <div class="lp-step-card lp-reveal" style="--reveal-delay: 0.05s;">
                    <span class="lp-step-watermark" aria-hidden="true">01</span>
                    <div class="lp-step-num">01</div>
                    <h3>Catat Tugas & Deadline</h3>
                    <p>Masukkan judul tugas, mata kuliah, estimasi durasi, dan jenis pengerjaan (Sprint atau Flexible).</p>
                </div>

                <div class="lp-step-card lp-reveal" style="--reveal-delay: 0.14s;">
                    <span class="lp-step-watermark" aria-hidden="true">02</span>
                    <div class="lp-step-num">02</div>
                    <h3>Atur Waktu Luangmu</h3>
                    <p>Tentukan hari dan jam kosong tiap minggu. KuyFokus langsung menyusun jadwal belajar otomatis untukmu.</p>
                </div>

                <div class="lp-step-card lp-reveal" style="--reveal-delay: 0.23s;">
                    <span class="lp-step-watermark" aria-hidden="true">03</span>
                    <div class="lp-step-num">03</div>
                    <h3>Mulai Fokus Pomodoro</h3>
                    <p>Jalankan sesi fokus sesuai jadwal dan lihat sisa waktu pengerjaan tugas berkurang otomatis.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="lp-wave" aria-hidden="true">
        <img src="{{ asset('svg/wave-bottom.svg') }}" alt="" class="lp-wave-img">
    </div>

    <section class="lp-section" id="tim">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal">
                <span class="lp-section-kicker">Di Balik Layar</span>
                <h2>Tim Pengembang KuyFokus</h2>
                <p>Dibangun bersama untuk membantu mahasiswa mengatur waktu dan menyelesaikan tugas tepat waktu.</p>
            </div>

            <div class="lp-team-grid">
                <div class="lp-team-card lp-reveal" style="--reveal-delay: 0.04s;">
                    <div class="testimonial-avatar">DY</div>
                    <div>
                        <div class="lp-team-name">Hidayatullah</div>
                        <div class="lp-team-nim">1313625001</div>
                    </div>
                </div>

                <div class="lp-team-card lp-reveal" style="--reveal-delay: 0.09s;">
                    <div class="testimonial-avatar">RY</div>
                    <div>
                        <div class="lp-team-name">Reynaldo Yusellino</div>
                        <div class="lp-team-nim">1313625004</div>
                    </div>
                </div>

                <div class="lp-team-card lp-reveal" style="--reveal-delay: 0.14s;">
                    <div class="testimonial-avatar">JM</div>
                    <div>
                        <div class="lp-team-name">Justin Melvino</div>
                        <div class="lp-team-nim">1313625030</div>
                    </div>
                </div>

                <div class="lp-team-card lp-reveal" style="--reveal-delay: 0.19s;">
                    <div class="testimonial-avatar">NR</div>
                    <div>
                        <div class="lp-team-name">Nabil Ramadhan Pradhita</div>
                        <div class="lp-team-nim">1313625032</div>
                    </div>
                </div>

                <div class="lp-team-card lp-reveal" style="--reveal-delay: 0.24s;">
                    <div class="testimonial-avatar">JC</div>
                    <div>
                        <div class="lp-team-name">John Calvin Nehemia Tambunan</div>
                        <div class="lp-team-nim">1313625033</div>
                    </div>
                </div>

                <div class="lp-team-card lp-reveal" style="--reveal-delay: 0.29s;">
                    <div class="testimonial-avatar">FF</div>
                    <div>
                        <div class="lp-team-name">Fathi Fawwaz Amanullah</div>
                        <div class="lp-team-nim">1313625036</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="lp-section lp-section-cta">
        <div class="lp-container">
            <div class="lp-cta-box lp-reveal">
                <div class="lp-cta-orb lp-cta-orb-1" aria-hidden="true"></div>
                <div class="lp-cta-orb lp-cta-orb-2" aria-hidden="true"></div>
                <div class="lp-cta-content">
                    <span class="lp-cta-pill">Gratis Selamanya &middot; Tanpa Ribet</span>
                    <h2>Siap Mulai Lebih Fokus Hari Ini?</h2>
                    <p>Buat akun gratis dalam hitungan detik dan atur semua tugas kuliahmu tanpa stres.</p>
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-white btn-lg">Buka Dashboard &rarr;</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-white btn-lg">Daftar Gratis Sekarang &rarr;</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <footer class="lp-footer">
        <div class="lp-container lp-footer-inner">
            <a href="{{ route('home') }}" class="brand lp-footer-brand">
                <img src="{{ asset('logo.png') }}" alt="Logo KuyFokus" class="brand-logo">
                <span>KuyFokus</span>
            </a>

            <div class="lp-footer-links">
                <a href="#fitur">Fitur</a>
                <a href="#perbandingan">Keunggulan</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="#tim">Tim Kami</a>
            </div>

            <div class="lp-footer-copy">
                &copy; {{ date('Y') }} KuyFokus. Dibuat untuk membantu produktivitas mahasiswa.
            </div>
        </div>
    </footer>

    <script>
        let modeDemo = 'fokus';
        let totalDetik = 25 * 60;
        let sisaDetik = totalDetik;
        let timerJalan = null;
        const kelilingRing = 2 * Math.PI * 60;

        function perbaruiTampilanTimer() {
            const jam = document.getElementById('demoClock');
            const ring = document.getElementById('demoRingProgress');
            const m = String(Math.floor(sisaDetik / 60)).padStart(2, '0');
            const d = String(sisaDetik % 60).padStart(2, '0');
            jam.textContent = m + ':' + d;

            if (ring) {
                const progres = totalDetik > 0 ? (totalDetik - sisaDetik) / totalDetik : 0;
                ring.style.strokeDasharray = kelilingRing;
                ring.style.strokeDashoffset = kelilingRing * (1 - progres);
            }
        }

        function pilihModeDemo(mode) {
            if (timerJalan) {
                clearInterval(timerJalan);
                timerJalan = null;
            }
            modeDemo = mode;
            totalDetik = mode === 'istirahat' ? 5 * 60 : 25 * 60;
            sisaDetik = totalDetik;

            document.getElementById('tabFokus').classList.toggle('active', mode === 'fokus');
            document.getElementById('tabIstirahat').classList.toggle('active', mode === 'istirahat');
            document.getElementById('btnDemoTimer').textContent = 'Coba Mulai';
            document.getElementById('demoStatus').textContent = mode === 'istirahat' ? 'Waktu rehat' : 'Siap fokus';
            perbaruiTampilanTimer();
        }

        function resetDemoTimer() {
            pilihModeDemo(modeDemo);
        }

        function toggleDemoTimer() {
            const tombol = document.getElementById('btnDemoTimer');
            const status = document.getElementById('demoStatus');

            if (timerJalan) {
                clearInterval(timerJalan);
                timerJalan = null;
                tombol.textContent = 'Lanjutkan';
                status.textContent = 'Dijeda';
                return;
            }

            if (sisaDetik <= 0) {
                sisaDetik = totalDetik;
            }

            tombol.textContent = 'Jeda';
            status.textContent = modeDemo === 'istirahat' ? 'Sedang istirahat' : 'Sedang fokus...';

            timerJalan = setInterval(function () {
                if (sisaDetik <= 0) {
                    clearInterval(timerJalan);
                    timerJalan = null;
                    tombol.textContent = 'Mulai Lagi';
                    status.textContent = 'Sesi selesai!';
                    return;
                }
                sisaDetik--;
                perbaruiTampilanTimer();
            }, 1000);
        }

        perbaruiTampilanTimer();

        // Efek bayangan navbar saat halaman di-scroll
        const lpNav = document.getElementById('lpNav');
        window.addEventListener('scroll', function () {
            if (lpNav) {
                lpNav.classList.toggle('scrolled', window.scrollY > 12);
            }
        }, { passive: true });

        // Animasi muncul halus saat section masuk ke layar
        (function () {
            const elemen = document.querySelectorAll('.lp-reveal');
            if (!('IntersectionObserver' in window)) {
                elemen.forEach(function (el) { el.classList.add('is-visible'); });
                return;
            }

            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

            elemen.forEach(function (el) { observer.observe(el); });
        })();
    </script>

</body>
</html>
