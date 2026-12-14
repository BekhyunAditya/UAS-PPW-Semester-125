@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengumuman | BEMP Ilmu Komputer</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- CSS Utama -->
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')

@endsection

@section('header')
<x-frontend.public-header active-page="announcements" login-href="/login" />
@endsection

@section('content')
<!-- ================= HEADER ================= -->




    <!-- ================= BANNER PENGUMUMAN ================= -->

    <section class="page-banner">

        <h1>Pengumuman</h1>

        <div class="breadcrumb">

            <a href="/">Beranda</a>
            &nbsp; › &nbsp;
            Pengumuman

        </div>

    </section>


    <!-- ================= DAFTAR PENGUMUMAN ================= -->

    <section class="announcement-page">


        <!-- FILTER KATEGORI -->

        <div class="announcement-filter">

            <button class="announcement-filter-btn active"
                data-filter="all">
                Semua
            </button>

            <button class="announcement-filter-btn"
                data-filter="open-recruitment">
                Open Recruitment
            </button>

            <button class="announcement-filter-btn"
                data-filter="rapat">
                Rapat
            </button>

            <button class="announcement-filter-btn"
                data-filter="kegiatan">
                Kegiatan
            </button>

        </div>


        <!-- LIST PENGUMUMAN -->

        <div class="announcement-list">


            <!-- PENGUMUMAN 1 -->

            <article class="announcement-item"
                data-category="open-recruitment">

                <div class="announcement-item-image">

                    <img src="/frontend/assets/pengumuman-open-recruitment.jpg"
                        alt="Pembukaan Open Recruitment Kabinet BEMP 2026">

                </div>

                <div class="announcement-item-content">

                    <div class="announcement-meta">

                        <span class="announcement-category recruitment-tag">
                            Open Recruitment
                        </span>

                        <span class="announcement-date">
                            15 Jun 2026
                        </span>

                    </div>

                    <h3>
                        Pembukaan Open Recruitment Kabinet BEMP 2026
                    </h3>

                    <p>
                        Ringkasan singkat pengumuman ditampilkan di sini
                        agar pengunjung mendapat gambaran sebelum
                        membuka detail.
                    </p>

                    <a href="/pengumuman"
                        class="announcement-read-more">
                        Baca Selengkapnya →
                    </a>

                </div>

            </article>


            <!-- PENGUMUMAN 2 -->

            <article class="announcement-item"
                data-category="rapat">

                <div class="announcement-item-image">

                    <img src="/frontend/assets/pengumuman-rapat.jpg"
                        alt="Jadwal Rapat Pengurus Periode 2026">

                </div>

                <div class="announcement-item-content">

                    <div class="announcement-meta">

                        <span class="announcement-category meeting-tag">
                            Rapat
                        </span>

                        <span class="announcement-date">
                            10 Jun 2026
                        </span>

                    </div>

                    <h3>
                        Jadwal Rapat Pengurus Periode 2026
                    </h3>

                    <p>
                        Ringkasan singkat pengumuman ditampilkan di sini
                        agar pengunjung mendapat gambaran sebelum
                        membuka detail.
                    </p>

                    <a href="/pengumuman"
                        class="announcement-read-more">
                        Baca Selengkapnya →
                    </a>

                </div>

            </article>


            <!-- PENGUMUMAN 3 -->

            <article class="announcement-item"
                data-category="kegiatan">

                <div class="announcement-item-image">

                    <img src="/frontend/assets/pengumuman-bakti-sosial.jpg"
                        alt="Pengumuman Kegiatan Bakti Sosial BEMP">

                </div>

                <div class="announcement-item-content">

                    <div class="announcement-meta">

                        <span class="announcement-category activity-tag">
                            Kegiatan
                        </span>

                        <span class="announcement-date">
                            5 Jun 2026
                        </span>

                    </div>

                    <h3>
                        Pengumuman Kegiatan Bakti Sosial BEMP
                    </h3>

                    <p>
                        Ringkasan singkat pengumuman ditampilkan di sini
                        agar pengunjung mendapat gambaran sebelum
                        membuka detail.
                    </p>

                    <a href="/pengumuman"
                        class="announcement-read-more">
                        Baca Selengkapnya →
                    </a>

                </div>

            </article>


            <!-- PENGUMUMAN 4 -->

            <article class="announcement-item"
                data-category="open-recruitment">

                <div class="announcement-item-image">

                    <img src="/frontend/assets/pengumuman-hasil-seleksi.jpg"
                        alt="Hasil Seleksi Berkas Open Recruitment Tahap 1">

                </div>

                <div class="announcement-item-content">

                    <div class="announcement-meta">

                        <span class="announcement-category recruitment-tag">
                            Open Recruitment
                        </span>

                        <span class="announcement-date">
                            1 Jun 2026
                        </span>

                    </div>

                    <h3>
                        Hasil Seleksi Berkas Open Recruitment Tahap 1
                    </h3>

                    <p>
                        Ringkasan singkat pengumuman ditampilkan di sini
                        agar pengunjung mendapat gambaran sebelum
                        membuka detail.
                    </p>

                    <a href="/pengumuman"
                        class="announcement-read-more">
                        Baca Selengkapnya →
                    </a>

                </div>

            </article>


        </div>

    </section>


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<!-- ================= JAVASCRIPT FILTER ================= -->

    <script>

        const filterButtons = document.querySelectorAll(
            ".announcement-filter-btn"
        );

        const announcementItems = document.querySelectorAll(
            ".announcement-item"
        );

        filterButtons.forEach(button => {

            button.addEventListener("click", function () {

                // Hapus status aktif dari semua tombol
                filterButtons.forEach(btn => {
                    btn.classList.remove("active");
                });

                // Aktifkan tombol yang dipilih
                this.classList.add("active");

                // Ambil kategori yang dipilih
                const selectedCategory =
                    this.getAttribute("data-filter");

                // Tampilkan pengumuman sesuai kategori
                announcementItems.forEach(item => {

                    const itemCategory =
                        item.getAttribute("data-category");

                    if (
                        selectedCategory === "all" ||
                        selectedCategory === itemCategory
                    ) {

                        item.style.display = "flex";

                    } else {

                        item.style.display = "none";

                    }

                });

            });

        });

    </script>
@endsection
