<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Pengiriman dan Ambil di Toko</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/bantuan-pengiriman.css',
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

            <h1 class="page-header">Pengiriman dan ambil di toko</h1>
            <p class="page-subtitle">Buket bisa kami antar ke alamat penerima atau kamu ambil sendiri di toko. Pilih yang paling nyaman saat mengisi detail pesanan.</p>

            <!-- Grid 2 Kolom: Daftar Isi + Isi Bantuan -->
            <div class="terms-layout">
                <aside class="toc-card">
                    <h2 class="toc-title">DAFTAR ISI</h2>
                    <ol class="toc-list">
                        <li><a href="#bagian-1" class="toc-link active"><span class="toc-num">1</span><span>Antar atau ambil</span></a></li>
                        <li><a href="#bagian-2" class="toc-link"><span class="toc-num">2</span><span>Pengiriman</span></a></li>
                        <li><a href="#bagian-3" class="toc-link"><span class="toc-num">3</span><span>Ambil di toko</span></a></li>
                        <li><a href="#bagian-4" class="toc-link"><span class="toc-num">4</span><span>Saat buket diterima</span></a></li>
                        <li><a href="#bagian-5" class="toc-link"><span class="toc-num">5</span><span>Terlambat atau bermasalah</span></a></li>
                        <li><a href="#bagian-6" class="toc-link"><span class="toc-num">6</span><span>Bantuan</span></a></li>
                    </ol>
                </aside>

                <article class="terms-content">
                    <!-- 1 -->
                    <section id="bagian-1" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">1</span>
                            <h2>Antar atau ambil</h2>
                        </div>
                        <p class="section-intro">Ada dua cara menerima buket. Pilih salah satu di halaman keranjang saat mengisi detail pemesanan.</p>

                        <div class="option-grid">
                            <div class="option-card">
                                <span class="material-symbols-outlined option-card-icon">local_shipping</span>
                                <h3>Diantar</h3>
                                <p>Kurir mengantar buket ke alamat penerima pada tanggal dan jam yang kamu pilih. Ada ongkos kirim.</p>
                            </div>
                            <div class="option-card">
                                <span class="material-symbols-outlined option-card-icon">storefront</span>
                                <h3>Ambil di toko</h3>
                                <p>Ambil sendiri buketnya di toko Florea. Tidak ada ongkos kirim.</p>
                            </div>
                        </div>
                    </section>

                    <!-- 2 -->
                    <section id="bagian-2" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">2</span>
                            <h2>Pengiriman</h2>
                        </div>
                        <p class="section-intro">Pengiriman tersedia untuk area Jabodetabek dengan tarif flat Rp20.000 per pesanan.</p>

                        <div class="schedule-table">
                            <div class="schedule-row schedule-head">
                                <span>JAM ANTAR</span>
                                <span>KETERANGAN</span>
                            </div>
                            <div class="schedule-row">
                                <span>09.00 - 11.00</span>
                                <span>Pagi</span>
                            </div>
                            <div class="schedule-row">
                                <span>11.00 - 13.00</span>
                                <span>Siang</span>
                            </div>
                            <div class="schedule-row">
                                <span>13.00 - 15.00</span>
                                <span>Sore awal</span>
                            </div>
                            <div class="schedule-row">
                                <span>15.00 - 17.00</span>
                                <span>Sore</span>
                            </div>
                        </div>

                        <ul class="terms-list">
                            <li>Ongkos kirim dihitung dari alamat tujuan dan tampil di ringkasan pesanan.</li>
                            <li>Pesanan untuk hari yang sama harus dibayar sebelum batas jam pesanan hari yang sama.</li>
                            <li>Alamat bisa dipilih dari Daftar Alamat di profil atau diisi manual saat memesan.</li>
                            <li>Tulis catatan untuk kurir bila ada patokan alamat atau titip di satpam.</li>
                        </ul>
                    </section>

                    <!-- 3 -->
                    <section id="bagian-3" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">3</span>
                            <h2>Ambil di toko</h2>
                        </div>
                        <ul class="terms-list">
                            <li>Alamat: Jl. Melati No.1, Jakarta</li>
                            <li>Jam buka: 08.00 - 17.00 WIB, setiap hari.</li>
                            <li>Pilih tanggal dan jam ambil saat mengisi detail pemesanan. Jam ambil harus dalam jam buka toko.</li>
                            <li>Tunjukkan nomor pesanan ke kasir saat mengambil buket.</li>
                        </ul>
                        <div class="info-callout">
                            <span class="material-symbols-outlined">info</span>
                            <span>Buket yang tidak diambil sampai 1 hari setelah jam ambil yang dipilih tidak bisa dikembalikan dananya.</span>
                        </div>
                    </section>

                    <!-- 4 -->
                    <section id="bagian-4" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">4</span>
                            <h2>Saat buket diterima</h2>
                        </div>
                        <p class="section-intro">Kurir menghubungi penerima sebelum buket tiba.</p>
                        <ul class="terms-list">
                            <li>Pastikan nomor HP penerima aktif supaya kurir bisa menghubungi.</li>
                            <li>Kalau penerima tidak ada di tempat, kurir menunggu sebentar lalu menghubungi pemesan.</li>
                            <li>Periksa kondisi buket saat diterima. Laporkan kerusakan atau ketidaksesuaian pesanan beserta foto buket dalam batas waktu yang ditentukan melalui kontak yang tertera pada poin 6 (Kontak dan Bantuan)</li>
                        </ul>
                    </section>

                    <!-- 5 -->
                    <section id="bagian-5" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">5</span>
                            <h2>Terlambat atau bermasalah</h2>
                        </div>
                        <p class="section-intro">Kalau buket belum tiba pada jam yang dipilih atau kondisinya tidak sesuai, segera hubungi kami lewat WhatsApp dengan menyertakan nomor pesanan. Kami bantu cek posisi kurir dan cari solusinya.</p>
                    </section>

                    <!-- 6 -->
                    <section id="bagian-6" class="terms-section">
                        <div class="section-heading">
                            <span class="section-num">6</span>
                            <h2>Bantuan</h2>
                        </div>
                        <p class="section-intro">Masih ada yang ingin ditanyakan soal pengiriman atau pengambilan?</p>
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
