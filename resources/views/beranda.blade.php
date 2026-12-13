<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MainYuk! – Sewa Lapangan &amp; Cari Kawan Main</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Plus+Jakarta+Sans:wght@800&family=Poppins:wght@400;500;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @include('component.loading')

    <div class="site-card site-card--full-chrome">
        @include('partials.navbar', ['activeMenu' => 'beranda'])

        <section class="hero">
            <div class="hero-text">
                <h1> Temukan Lapanganmu,<span class="beda">Mainkan Gayamu !</span></h1>
                <p>Platform all-in-one untuk sewa lapangan, cari lawan sparring, atau cari kawan main bareng. Olahraga
                    makin mudah dan menyenangkan!</p>
            </div>
            <img class="hero-img" src="{{ asset('images/img-2.jpg') }}" alt="">
            <div class="hero-btn">
                <a href="{{ route('pilih-lapangan') }}" class="btn-book">Book Now</a>
                <a href="{{ route('pesanan') }}" class="btn-pesanan">Lihat pesanan saya &gt;</a>
            </div>
        </section>

        <main id="lapangan">
            <h2 class="section-title">Pilih Jenis Olahraga</h2>

            <section class="sport">
                <div class="photos">
                    <img src="{{ asset('images/futsal-1.jpeg') }}" alt="Lapangan FUTSAL">
                    <img src="{{ asset('images/futsal-2.jpeg') }}" alt="Lapangan FUTSAL">
                </div>
                <h2 class="sport-title">FUTSAL</h2>
                <p class="sport-desc">Temukan berbagai pilihan lapangan futsal berkualitas di cabang kami. Pilih lokasi
                    terdekat dan ajak teman-temanmu untuk bermain bersama. Yuk, temukan lapangan futsal favoritmu
                    sekarang!</p>
                <a href="{{ route('pilih-lapangan', ['jenis' => 'futsal']) }}" class="btn-find">Cari Lokasi <span
                        class="arrow"></span></a>
                <div class="stats">
                    <div><strong>2</strong><span>Cabang</span></div>
                    <div><strong>2</strong><span>Lapangan</span></div>
                    <div><strong>Rp 150rb</strong><span>Mulai / Jam</span></div>
                </div>
            </section>

            <section class="sport">
                <div class="photos">
                    <img src="{{ asset('images/padel-1.jpeg') }}" alt="Lapangan PADEL">
                    <img src="{{ asset('images/padel-2.jpeg') }}" alt="Lapangan PADEL">
                </div>
                <h2 class="sport-title">PADEL</h2>
                <p class="sport-desc">Nikmati pengalaman bermain padel dengan pilihan lapangan berkualitas di cabang
                    kami. Ajak teman atau pasangan bermain dan rasakan serunya olahraga padel bersama!</p>
                <a href="{{ route('pilih-lapangan', ['jenis' => 'padel']) }}" class="btn-find">Cari Lokasi <span
                        class="arrow"></span></a>
                <div class="stats">
                    <div><strong>2</strong><span>Cabang</span></div>
                    <div><strong>2</strong><span>Lapangan</span></div>
                    <div><strong>Rp 200rb</strong><span>Mulai / Jam</span></div>
                </div>
            </section>

            <section class="sport">
                <div class="photos">
                    <img src="{{ asset('images/badmin-1.jpeg') }}" alt="Lapangan Badminton">
                    <img src="{{ asset('images/badmin-2.jpeg') }}" alt="Lapangan Badminton">
                </div>
                <h2 class="sport-title">Badminton</h2>
                <p class="sport-desc">Saatnya adu ketangkasan di lapangan badminton! Pilih lapangan favoritmu, atur
                    jadwal bermain, dan habiskan waktu seru bersama teman-teman.</p>
                <a href="{{ route('pilih-lapangan', ['jenis' => 'badminton']) }}" class="btn-find">Cari Lokasi <span
                        class="arrow"></span></a>
                <div class="stats">
                    <div><strong>2</strong><span>Cabang</span></div>
                    <div><strong>2</strong><span>Lapangan</span></div>
                    <div><strong>Rp 50rb</strong><span>Mulai / Jam</span></div>
                </div>
            </section>

            <section class="sport">
                <div class="photos">
                    <img src="{{ asset('images/minsoc-1.jpeg') }}" alt="Lapangan Mini Soccer">
                    <img src="{{ asset('images/minsoc-2.jpeg') }}" alt="Lapangan Mini Soccer">
                </div>
                <h2 class="sport-title">Mini Soccer</h2>
                <p class="sport-desc">Kumpulkan tim terbaikmu dan rasakan serunya bermain mini soccer! Tersedia pilihan
                    lapangan dengan lokasi strategis untuk pertandingan yang lebih menyenangkan.</p>
                <a href="{{ route('pilih-lapangan', ['jenis' => 'minisoccer']) }}" class="btn-find">Cari Lokasi <span
                        class="arrow"></span></a>
                <div class="stats">
                    <div><strong>2</strong><span>Cabang</span></div>
                    <div><strong>2</strong><span>Lapangan</span></div>
                    <div><strong>Rp 300rb</strong><span>Mulai / Jam</span></div>
                </div>
            </section>
        </main>

    </div>

    <footer class="footer">
        <img src="{{ asset('images/logo-2.jpeg') }}" alt="Maskot MainYuk!">
        <p>Main lebih seru bersama MainYuk!</p>
    </footer>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const loader = document.getElementById("page-loader");

        if (!loader) return;

        window.addEventListener("load", function () {
            setTimeout(function () {
                loader.classList.add("hide");
            }, 2000);
        });
    });
    </script>

</body>

</html>