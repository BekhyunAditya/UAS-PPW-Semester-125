<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KuyFokus - Atur Tugas Kuliah, Jadwal Otomatis & Fokus Pomodoro</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <!-- Font modern dari Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS utama aplikasi -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="lp-body">

    <!-- ==================== NAVBAR ATAS ==================== -->
    <header class="lp-nav">
        <div class="lp-container lp-nav-inner">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('logo.png') }}" alt="Logo KuyFokus" class="brand-logo">
                <span>KuyFokus</span>
            </a>

            <nav class="lp-nav-links">
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="#tim">Tim Kami</a>
            </nav>

            <div class="lp-nav-actions">
                <a href="{{ route('login') }}" class="btn btn-secondary">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary">Daftar Gratis</a>
            </div>
        </div>
    </header>

    <!-- ==================== HERO SECTION ==================== -->
    <section class="lp-hero">
        <div class="lp-container">

            <!-- Judul Editorial & Tombol Utama -->
            <div class="lp-hero-center">
                <span class="lp-kicker anim-masuk delay-1">Perencana Belajar Mahasiswa</span>

                <h1 class="lp-hero-title anim-masuk delay-2">
                    Selesaikan tugas kuliah <span class="lp-mark">lebih tenang</span> dengan jadwal yang tersusun otomatis.
                </h1>

                <p class="lp-hero-desc anim-masuk delay-3">
                    Masukkan daftar tugas dan waktu luang mingguanmu. KuyFokus akan menghitung prioritas, membagi slot belajar, dan menemanimu fokus dengan Pomodoro.
                </p>

                <div class="lp-hero-cta anim-masuk delay-4">
                    <a href="{{ route('register') }}" class="btn btn-dark">Mulai Atur Jadwal &rarr;</a>
                    <a href="{{ route('login') }}" class="btn btn-secondary">Masuk ke Akun</a>
                </div>
            </div>

            <!-- Bento 3 Kartu: Waktu Luang, Mini Timer Interaktif, Progres Tugas -->
            <div class="lp-bento">

                <!-- Kartu 1: Slot Waktu Luang -->
                <div class="bento-card anim-masuk delay-5">
                    <div class="bento-label">Waktu Luang Mingguan</div>
                    <div class="slot-list">
                        <div class="slot-row">
                            <span class="slot-day">Senin</span>
                            <span class="slot-time">15:00 – 17:00</span>
                        </div>
                        <div class="slot-row">
                            <span class="slot-day">Selasa</span>
                            <span class="slot-time">19:00 – 21:00</span>
                        </div>
                        <div class="slot-row">
                            <span class="slot-day">Sabtu</span>
                            <span class="slot-time">09:00 – 12:00</span>
                        </div>
                    </div>
                </div>

                <!-- Kartu 2: Demo Timer Pomodoro Interaktif -->
                <div class="bento-card bento-dark anim-masuk delay-6">
                    <div class="bento-label">Sesi Pomodoro</div>
                    <div class="demo-clock" id="demoClock">25:00</div>
                    <div class="demo-task-name">Laporan Basis Data &middot; 1 blok fokus</div>
                    <button type="button" class="btn-demo-timer" id="btnDemoTimer" onclick="toggleDemoTimer()">
                        Coba Mulai
                    </button>
                </div>

                <!-- Kartu 3: Status & Beban Tugas -->
                <div class="bento-card anim-masuk delay-7">
                    <div class="bento-label">Status Tugas Aktif</div>

                    <div class="bento-task">
                        <div class="bento-task-head">
                            <span>Laporan Basis Data</span>
                            <span style="color: #ef4444;">Mendesak</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill fill-red" style="width: 85%;"></div>
                        </div>
                    </div>

                    <div class="bento-task">
                        <div class="bento-task-head">
                            <span>Pemrograman Web</span>
                            <span style="color: var(--primary);">Terjadwal</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill fill-indigo" style="width: 55%;"></div>
                        </div>
                    </div>

                    <div class="bento-task">
                        <div class="bento-task-head">
                            <span>Analisis Sistem</span>
                            <span style="color: #10b981;">Selesai</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill fill-green" style="width: 100%;"></div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ==================== 4 FITUR UTAMA ==================== -->
    <section class="lp-section" id="fitur">
        <div class="lp-container">
            <div class="lp-section-head anim-masuk delay-1">
                <h2>Semua yang Kamu Butuhkan untuk Tetap Fokus</h2>
                <p>Dirancang khusus agar jadwal kuliah, tugas menumpuk, dan waktu istirahatmu tetap seimbang.</p>
            </div>

            <div class="lp-feature-grid">
                <div class="lp-feature-card anim-masuk delay-2">
                    <div class="stat-icon icon-indigo">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                    </div>
                    <h3>Prioritas Tugas Otomatis</h3>
                    <p>Sistem menghitung tingkat urgensi dan memberi peringatan jika ada tugas yang berisiko terlambat.</p>
                </div>

                <div class="lp-feature-card anim-masuk delay-3">
                    <div class="stat-icon icon-green">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 3"></path>
                        </svg>
                    </div>
                    <h3>Atur Waktu Luang</h3>
                    <p>Tentukan jam luang mingguan dan pengecualian tanggal sibuk agar jadwal selalu realistis.</p>
                </div>

                <div class="lp-feature-card anim-masuk delay-4">
                    <div class="stat-icon icon-violet">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                            <path d="M16 2v4M8 2v4M3 10h18"></path>
                        </svg>
                    </div>
                    <h3>Penjadwalan Otomatis</h3>
                    <p>Tugas Sprint dan Flexible otomatis ditempatkan ke slot waktu kosong terbaik sebelum deadline.</p>
                </div>

                <div class="lp-feature-card anim-masuk delay-5">
                    <div class="stat-icon icon-red">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="6 4 20 12 6 20 6 4"></polygon>
                        </svg>
                    </div>
                    <h3>Sesi Fokus Pomodoro</h3>
                    <p>Pilih metode Pomodoro yang direkomendasikan dan pantau durasi fokus harianmu secara otomatis.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== CARA KERJA (3 LANGKAH) ==================== -->
    <section class="lp-section lp-section-alt" id="cara-kerja">
        <div class="lp-container">
            <div class="lp-section-head">
                <h2>Cara Kerja KuyFokus</h2>
                <p>Cukup 3 langkah sederhana untuk mengubah tugas menumpuk jadi jadwal yang terarah.</p>
            </div>

            <div class="lp-steps-grid">
                <div class="lp-step-card">
                    <div class="lp-step-num">01</div>
                    <h3>Catat Tugas & Deadline</h3>
                    <p>Masukkan judul tugas, mata kuliah, estimasi durasi, dan jenis pengerjaan (Sprint atau Flexible).</p>
                </div>

                <div class="lp-step-card">
                    <div class="lp-step-num">02</div>
                    <h3>Atur Waktu Luangmu</h3>
                    <p>Tentukan hari dan jam kosong tiap minggu. KuyFokus langsung menyusun jadwal belajar otomatis untukmu.</p>
                </div>

                <div class="lp-step-card">
                    <div class="lp-step-num">03</div>
                    <h3>Mulai Fokus Pomodoro</h3>
                    <p>Jalankan sesi fokus sesuai jadwal dan lihat sisa waktu pengerjaan tugas berkurang otomatis.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== TIM PENGEMBANG ==================== -->
    <section class="lp-section" id="tim">
        <div class="lp-container">
            <div class="lp-section-head">
                <h2>Tim Pengembang KuyFokus</h2>
                <p>Dibangun bersama untuk membantu mahasiswa mengatur waktu dan menyelesaikan tugas tepat waktu.</p>
            </div>

            <div class="lp-team-grid">
                <div class="lp-team-card">
                    <div class="testimonial-avatar">DY</div>
                    <div>
                        <div class="lp-team-name">Hidayatullah</div>
                        <div class="lp-team-nim">1313625001</div>
                    </div>
                </div>

                <div class="lp-team-card">
                    <div class="testimonial-avatar">RY</div>
                    <div>
                        <div class="lp-team-name">Reynaldo Yusellino</div>
                        <div class="lp-team-nim">1313625004</div>
                    </div>
                </div>

                <div class="lp-team-card">
                    <div class="testimonial-avatar">JM</div>
                    <div>
                        <div class="lp-team-name">Justin Melvino</div>
                        <div class="lp-team-nim">1313625030</div>
                    </div>
                </div>

                <div class="lp-team-card">
                    <div class="testimonial-avatar">NR</div>
                    <div>
                        <div class="lp-team-name">Nabil Ramadhan Pradhita</div>
                        <div class="lp-team-nim">1313625032</div>
                    </div>
                </div>

                <div class="lp-team-card">
                    <div class="testimonial-avatar">JC</div>
                    <div>
                        <div class="lp-team-name">John Calvin Nehemia Tambunan</div>
                        <div class="lp-team-nim">1313625033</div>
                    </div>
                </div>

                <div class="lp-team-card">
                    <div class="testimonial-avatar">FF</div>
                    <div>
                        <div class="lp-team-name">Fathi Fawwaz Amanullah</div>
                        <div class="lp-team-nim">1313625036</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== CTA BAWAH ==================== -->
    <section class="lp-section" style="padding-top: 10px;">
        <div class="lp-container">
            <div class="lp-cta-box">
                <h2>Siap Mulai Lebih Fokus Hari Ini?</h2>
                <p>Buat akun gratis dalam hitungan detik dan atur semua tugas kuliahmu tanpa stres.</p>
                <a href="{{ route('register') }}" class="btn btn-white">Daftar Gratis Sekarang</a>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="lp-footer">
        <div class="lp-container">
            &copy; {{ date('Y') }} KuyFokus. Dibuat untuk membantu produktivitas mahasiswa.
        </div>
    </footer>

    <!-- JS sederhana untuk tombol coba timer di hero -->
    <script>
        let sisaDetik = 25 * 60;
        let timerJalan = null;

        function toggleDemoTimer() {
            const tombol = document.getElementById('btnDemoTimer');
            const jam = document.getElementById('demoClock');

            if (timerJalan) {
                clearInterval(timerJalan);
                timerJalan = null;
                tombol.textContent = 'Lanjutkan';
                return;
            }

            tombol.textContent = 'Jeda';
            timerJalan = setInterval(function () {
                if (sisaDetik <= 0) {
                    clearInterval(timerJalan);
                    timerJalan = null;
                    tombol.textContent = 'Selesai';
                    return;
                }
                sisaDetik--;
                const m = String(Math.floor(sisaDetik / 60)).padStart(2, '0');
                const d = String(sisaDetik % 60).padStart(2, '0');
                jam.textContent = m + ':' + d;
            }, 1000);
        }
    </script>

</body>
</html>
