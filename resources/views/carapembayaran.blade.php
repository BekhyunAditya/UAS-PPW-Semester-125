<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Cara Pembayaran</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/carapembayaran.css',
        'resources/js/global.js'
    ])
</head>

<body data-logged-in="{{ auth()->check() ? 'true' : 'false' }}">
    @auth
        @include('navbarafter')
    @else
        @include('navbarbefore')
    @endauth

    <main>
        <div class="container">
            <!-- Judul Halaman -->
            <nav class="breadcrumb">
                <a href="{{ url('/beranda') }}">Beranda</a>
                <span>/</span>
                <span class="breadcrumb-current">Cara pembayaran</span>
            </nav>

            <h1 class="page-header">Cara pembayaran</h1>
            <p class="page-subtitle">Bayar pesananmu dalam beberapa langkah. Pesanan baru dibuat setelah pembayaran berhasil.</p>

            <!-- Grid 2 Kolom: Daftar Isi + Isi Bantuan -->
            <div class="terms-layout">
                <aside class="toc-card">
                    <h2 class="toc-title">DAFTAR ISI</h2>
                    <ol class="toc-list">
                        <li><a href="#bagian-1" class="toc-link active"><span class="toc-num">1</span><span>Langkah pembayaran</span></a></li>
                        <li><a href="#bagian-2" class="toc-link"><span class="toc-num">2</span><span>Metode pembayaran</span></a></li>
                        <li><a href="#bagian-3" class="toc-link"><span class="toc-num">3</span><span>Konfirmasi pembayaran</span></a></li>
                        <li><a href="#bagian-4" class="toc-link"><span class="toc-num">4</span><span>Pembayaran gagal</span></a></li>
                        <li><a href="#bagian-5" class="toc-link"><span class="toc-num">5</span><span>Bantuan</span></a></li>
                    </ol>
                </aside>

                <article class="terms-content">
                    <!-- 1 -->
                    <section id="bagian-1" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">1</span>
                            <h2>Langkah pembayaran</h2>
                        </div>

                        <ol class="step-list">
                            <li class="step-item">
                                <span class="step-num">1</span>
                                <div class="step-body">
                                    <h3>Cek pesananmu</h3>
                                    <p>Di halaman keranjang, periksa buket, kartu ucapan, data penerima, serta jadwal antar atau ambil.</p>
                                </div>
                            </li>
                            <li class="step-item">
                                <span class="step-num">2</span>
                                <div class="step-body">
                                    <h3>Klik "Lanjut ke Pembayaran"</h3>
                                    <p>Total yang harus dibayar tampil di ringkasan pesanan, sudah termasuk ongkos kirim.</p>
                                </div>
                            </li>
                            <li class="step-item">
                                <span class="step-num">3</span>
                                <div class="step-body">
                                    <h3>Pilih metode pembayaran</h3>
                                    <p>Pilih salah satu metode yang tersedia di halaman pembayaran, lalu ikuti petunjuknya.</p>
                                </div>
                            </li>
                            <li class="step-item">
                                <span class="step-num">4</span>
                                <div class="step-body">
                                    <h3>Selesaikan pembayaran</h3>
                                    <p>Bayar sesuai nominal yang tertera sebelum batas waktu berakhir.</p>
                                </div>
                            </li>
                            <li class="step-item">
                                <span class="step-num">5</span>
                                <div class="step-body">
                                    <h3>Pantau status pesanan</h3>
                                    <p>Setelah pembayaran berhasil, pesanan dibuat dan statusnya bisa dilihat di halaman riwayat pesanan.</p>
                                </div>
                            </li>
                        </ol>
                    </section>

                    <!-- 2 -->
                    <section id="bagian-2" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">2</span>
                            <h2>Metode pembayaran</h2>
                        </div>
                        <p class="section-intro">Di halaman pembayaran, pilih salah satu metode di bawah ini.</p>

                        <div class="method-group">
                            <div class="method-label">
                                <span class="material-symbols-outlined">account_balance_wallet</span>
                                <span>E-Wallet</span>
                            </div>
                            <div class="method-grid">
                                <span class="method-pill">GoPay</span>
                                <span class="method-pill">OVO</span>
                                <span class="method-pill">DANA</span>
                                <span class="method-pill">ShopeePay</span>
                            </div>
                        </div>

                        <div class="method-group">
                            <div class="method-label">
                                <span class="material-symbols-outlined">credit_card</span>
                                <span>Virtual Account</span>
                            </div>
                            <div class="method-grid">
                                <span class="method-pill">BCA</span>
                                <span class="method-pill">BRI</span>
                                <span class="method-pill">Mandiri</span>
                                <span class="method-pill">BNI</span>
                            </div>
                        </div>

                        <div class="method-group">
                            <div class="method-label">
                                <span class="material-symbols-outlined">payments</span>
                                <span>Metode lainnya</span>
                            </div>
                            <div class="method-grid">
                                <span class="method-pill">Kartu kredit</span>
                            </div>
                        </div>
                    </section>

                    <!-- 3 -->
                    <section id="bagian-3" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">3</span>
                            <h2>Konfirmasi pembayaran</h2>
                        </div>
                        <p class="section-intro">Pembayaran dikonfirmasi otomatis. Setelah berhasil, kamu melihat halaman pembayaran berhasil dan status pesanan berubah.</p>
                        <ul class="terms-list">
                            <li>Pembayaran lewat e-wallet dan kartu kredit biasanya terkonfirmasi dalam hitungan menit.</li>
                            <li>Virtual Account terkonfirmasi setelah bank menerima pembayaran. Waktunya bisa sedikit lebih lama, tergantung bank.</li>
                            <li>Simpan bukti pembayaran sampai status pesanan berubah.</li>
                        </ul>
                    </section>

                    <!-- 4 -->
                    <section id="bagian-4" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">4</span>
                            <h2>Pembayaran gagal</h2>
                        </div>
                        <p class="section-intro">Kalau pembayaran gagal atau saldo terpotong tapi status belum berubah, coba langkah berikut:</p>
                        <ul class="terms-list">
                            <li>Tunggu beberapa menit lalu muat ulang halaman pesanan.</li>
                            <li>Pastikan nominal yang dibayar sama persis dengan total pesanan.</li>
                            <li>Kalau masih bermasalah, hubungi kami dan sertakan bukti pembayaran.</li>
                        </ul>
                    </section>

                    <!-- 5 -->
                    <section id="bagian-5" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">5</span>
                            <h2>Bantuan</h2>
                        </div>
                        <p class="section-intro">Butuh bantuan soal pembayaran? Hubungi kami.</p>
                        <ul class="terms-list">
                            <li>WhatsApp: 0812-0000-0001</li>
                            <li>Email: florea@tokobunga.com</li>
                            <li>Jam layanan: 08.00 - 17.00 WIB</li>
                        </ul>
                    </section>
                </article>
            </div>
        </div>
    </main>

    @include('footer')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sections = Array.from(document.querySelectorAll('.terms-section'));
            const tocLinks = Array.from(document.querySelectorAll('.toc-link'));

            function setActiveToc(id) {
                tocLinks.forEach((link) => {
                    link.classList.toggle('active', link.getAttribute('href') === `#${id}`);
                });
            }

            tocLinks.forEach((link) => {
                link.addEventListener('click', () => {
                    const targetId = link.getAttribute('href').replace('#', '');
                    setActiveToc(targetId);
                });
            });

            function handleScroll() {
                if (!sections.length) return;

                let currentId = sections[0].id;
                const triggerLine = Math.min(260, Math.round(window.innerHeight * 0.45));

                sections.forEach((sec) => {
                    const rect = sec.getBoundingClientRect();
                    if (rect.top <= triggerLine) {
                        currentId = sec.id;
                    }
                });

                const docHeight = Math.max(
                    document.body.scrollHeight,
                    document.documentElement.scrollHeight
                );
                const nearBottom = window.innerHeight + window.scrollY >= docHeight - 120;

                if (nearBottom) {
                    currentId = sections[sections.length - 1].id;
                }

                setActiveToc(currentId);
            }

            window.addEventListener('scroll', handleScroll, { passive: true });
            window.addEventListener('resize', handleScroll, { passive: true });
            handleScroll();
        });
    </script>
</body>

</html>
