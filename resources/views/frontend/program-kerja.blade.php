@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Program Kerja | BEMP Ilmu Komputer</title>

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
<x-frontend.public-header active-page="programs" login-href="/login" />
@endsection

@section('content')
<!-- ================= HEADER ================= -->




    <!-- ================= BANNER PROGRAM KERJA ================= -->

    <section class="page-banner">

        <h1>Program Kerja</h1>

        <div class="breadcrumb">

            <a href="/">Beranda</a>
            &nbsp; › &nbsp;
            Program Kerja

        </div>

    </section>


    <!-- ================= PROGRAM KERJA ================= -->

    <section class="work-section">


        <!-- FILTER KATEGORI -->

        <div class="work-filter">

            <button class="filter-btn active" data-filter="all">
                Semua
            </button>

            <button class="filter-btn" data-filter="akademik">
                Akademik
            </button>

            <button class="filter-btn" data-filter="sosial">
                Sosial
            </button>

            <button class="filter-btn" data-filter="kreatif">
                Kreatif
            </button>

        </div>


        <!-- DAFTAR CARD PROGRAM -->

        <div class="work-container">


            <!-- PROGRAM 1 -->

            <div class="work-card" data-category="akademik">

                <div class="work-image">

                    <img src="/frontend/assets/program-akademik.jpg"
                        alt="Program Studi Akademik">

                </div>

                <div class="work-info">

                    <h3>Program Studi Akademik</h3>

                    <p>
                        Meningkatkan kualitas akademik mahasiswa
                        lewat seminar dan workshop.
                    </p>

                    <a href="/program-kerja">
                        Lihat Detail →
                    </a>

                </div>

            </div>


            <!-- PROGRAM 2 -->

            <div class="work-card" data-category="sosial">

                <div class="work-image">

                    <img src="/frontend/assets/program-sosial.jpg"
                        alt="Program Sosial">

                </div>

                <div class="work-info">

                    <h3>Program Sosial</h3>

                    <p>
                        Berbagi untuk masyarakat melalui kegiatan
                        bakti sosial.
                    </p>

                    <a href="/program-kerja">
                        Lihat Detail →
                    </a>

                </div>

            </div>


            <!-- PROGRAM 3 -->

            <div class="work-card" data-category="kreatif">

                <div class="work-image">

                    <img src="/frontend/assets/program-kreatif.jpg"
                        alt="Program Kreatif">

                </div>

                <div class="work-info">

                    <h3>Program Kreatif</h3>

                    <p>
                        Mengembangkan kreativitas dan minat
                        bakat mahasiswa.
                    </p>

                    <a href="/program-kerja">
                        Lihat Detail →
                    </a>

                </div>

            </div>


            <!-- PROGRAM 4 -->

            <div class="work-card" data-category="akademik">

                <div class="work-image">

                    <img src="/frontend/assets/pelatihan-teknologi.jpg"
                        alt="Pelatihan Teknologi">

                </div>

                <div class="work-info">

                    <h3>Pelatihan Teknologi</h3>

                    <p>
                        Pelatihan keterampilan teknologi
                        untuk mahasiswa Ilkom.
                    </p>

                    <a href="/program-kerja">
                        Lihat Detail →
                    </a>

                </div>

            </div>


            <!-- PROGRAM 5 -->

            <div class="work-card" data-category="akademik">

                <div class="work-image">

                    <img src="/frontend/assets/kunjungan-industri.jpg"
                        alt="Kunjungan Industri">

                </div>

                <div class="work-info">

                    <h3>Kunjungan Industri</h3>

                    <p>
                        Mengenal dunia kerja lewat kunjungan
                        ke perusahaan teknologi.
                    </p>

                    <a href="/program-kerja">
                        Lihat Detail →
                    </a>

                </div>

            </div>


            <!-- PROGRAM 6 -->

            <div class="work-card" data-category="kreatif">

                <div class="work-image">

                    <img src="/frontend/assets/lomba-kompetisi.jpg"
                        alt="Lomba Kompetisi">

                </div>

                <div class="work-info">

                    <h3>Lomba Kompetisi</h3>

                    <p>
                        Wadah mengikuti dan menyelenggarakan
                        kompetisi.
                    </p>

                    <a href="/program-kerja">
                        Lihat Detail →
                    </a>

                </div>

            </div>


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

        const filterButtons = document.querySelectorAll(".filter-btn");

        const workCards = document.querySelectorAll(".work-card");

        filterButtons.forEach(button => {

            button.addEventListener("click", function () {

                // Menghapus class active dari semua tombol
                filterButtons.forEach(btn => {
                    btn.classList.remove("active");
                });

                // Menambahkan class active pada tombol yang dipilih
                this.classList.add("active");

                const selectedCategory = this.getAttribute("data-filter");

                workCards.forEach(card => {

                    const cardCategory = card.getAttribute("data-category");

                    if (
                        selectedCategory === "all" ||
                        selectedCategory === cardCategory
                    ) {

                        card.style.display = "block";

                    } else {

                        card.style.display = "none";

                    }

                });

            });

        });

    </script>
@endsection
