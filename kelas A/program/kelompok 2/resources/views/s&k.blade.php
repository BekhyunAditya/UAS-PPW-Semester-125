<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Syarat & Ketentuan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/s&k.css',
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
            <h1 class="page-header">Syarat dan ketentuan</h1>
        
            <!-- Grid 2 Kolom: Daftar Isi + Isi Pasal -->
            <div class="terms-layout">
                <aside class="toc-card">
                    <h2 class="toc-title">DAFTAR ISI</h2>
                    <ol class="toc-list">
                        <li><a href="#bagian-1" class="toc-link active"><span class="toc-num">1</span><span>Pemesanan dan pembayaran</span></a></li>
                        <li><a href="#bagian-2" class="toc-link"><span class="toc-num">2</span><span>Pengiriman dan ambil di toko</span></a></li>
                        <li><a href="#bagian-3" class="toc-link"><span class="toc-num">3</span><span>Pembatalan dan perubahan</span></a></li>
                        <li><a href="#bagian-4" class="toc-link"><span class="toc-num">4</span><span>Kondisi bunga</span></a></li>
                        <li><a href="#bagian-5" class="toc-link"><span class="toc-num">5</span><span>Kartu ucapan</span></a></li>
                        <li><a href="#bagian-6" class="toc-link"><span class="toc-num">6</span><span>Kontak dan bantuan</span></a></li>
                    </ol>
                </aside>

                <article class="terms-content">
                    <!-- 1 -->
                    <section id="bagian-1" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">1</span>
                            <h2>Pemesanan dan pembayaran</h2>
                        </div>
                        
                        <p class="section-intro">Untuk memesan, kamu perlu masuk atau mendaftar akun terlebih dahulu. Pesanan baru dibuat dan diproses setelah pembayaran berhasil.</p>
                        <ul class="terms-list">
                            <li>Harga yang tampil di ringkasan pesanan sudah termasuk semua buket dan kartu ucapan yang kamu pilih.</li>
                            <li>Pembayaran dilakukan lewat metode yang tersedia di halaman pembayaran.</li> 
                        </ul>
                    </section>

                    <!-- 2 -->
                    <section id="bagian-2" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">2</span>
                            <h2>Pengiriman dan ambil di toko</h2>
                        </div>
                        <p class="section-intro">Kamu bisa memilih buat diantar ke alamat penerima atau diambil sendiri di alamat toko.</p>
                        <ul class="terms-list">
                            <li>Tanggal dan jam antar atau ambil dipilih saat mengisi detail pemesanan, dan harus dalam jam buka.</li>
                            <li>Pastikan alamat dan nomor HP penerima benar. Kami tidak bertanggung jawab atas keterlambatan karena data yang keliru.</li>
                            <li>Ongkos kirim dihitung dari alamat tujuan. Pengambilan di toko tidak dikenakan ongkos kirim.</li>
                            <li>Kalau penerima tidak ada di tempat, kurir akan menghubungi nomor penerima lebih dulu.</li>
                        </ul>
                    </section>

                    <!-- 3 -->
                    <section id="bagian-3" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">3</span>
                            <h2>Pembatalan dan perubahan</h2>
                        </div>
                        <p class="section-intro">Buket dibuat segar setelah pembayaran, jadi perubahan dan pembatalan dibatasi.</p>
                        <ul class="terms-list">
                            <li>Perubahan alamat, tanggal pengiriman, atau isi kartu ucapan dapat diajukan sebelum buket mulai dirangkai dengan menghubungi kontak yang tertera pada poin 6 (Kontak dan Bantuan).</li>
                            <li>Setelah status pesanan masuk tahap merangkai, pesanan tidak bisa dibatalkan.</li>
                            <li>Kalau toko yang membatalkan, dana dikembalikan penuh lewat metode pembayaran yang sama.</li>
                        </ul>
                        <div class="info-callout">
                            <span class="material-symbols-outlined">info</span>
                            <span>Status merangkai bisa kamu lihat di halaman progres pesanan.</span>
                        </div>
                    </section>

                    <!-- 4 -->
                    <section id="bagian-4" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">4</span>
                            <h2>Kondisi bunga</h2>
                        </div>
                        <p class="section-intro">Bunga adalah produk alami, jadi bentuk dan warnanya bisa sedikit berbeda dari foto.</p>
                        <ul class="terms-list">
                            <li>Kalau ada bunga yang stoknya habis, kami mengganti dengan bunga sejenis yang warna dan nuansanya serupa.</li>
                            <li>Laporkan kerusakan atau ketidaksesuaian pesanan beserta foto buket dalam batas waktu yang ditentukan melalui kontak yang tertera pada poin 6 (Kontak dan Bantuan).</li>
                            <li>Perawatan: letakkan di tempat sejuk dan ganti air setiap hari supaya bunga lebih awet.</li>
                        </ul>
                    </section>

                    <!-- 5 -->
                    <section id="bagian-5" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">5</span>
                            <h2>Kartu ucapan</h2>
                        </div>
                        <p class="section-intro">Kartu ucapan bersifat opsional dan dikenakan biaya per kartu.</p>
                        <ul class="terms-list">
                            <li>Pesan di kartu maksimal 200 karakter.</li>
                            <li>Kalau satu buket dipesan lebih dari satu, tiap buket bisa diberi kartu yang berbeda.</li>
                            <li>Isi kartu dicetak sesuai yang kamu tulis. Mohon periksa ejaan sebelum menyimpan kartu.</li>
                            <li>Kami berhak menolak pesan yang berisi ujaran kebencian atau melanggar hukum.</li>
                        </ul>
                    </section>

                    <!-- 6 -->
                    <section id="bagian-6" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">6</span>
                            <h2>Kontak dan bantuan</h2>
                        </div>
                        <p class="section-intro">Ada yang belum jelas? Hubungi kami lewat kontak berikut.</p>
                        <ul class="terms-list">
                            <li>WhatsApp: +62 812-0000-0001</li>
                            <li>Email: florea@tokobunga.com</li>
                            <li>Jam layanan: Jam buka toko (08.00 - 17.00 WIB)</li>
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