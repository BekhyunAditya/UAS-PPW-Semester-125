@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/frontend/">
    <title>Beranda | BEMP Ilmu Komputer</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Utama -->
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')

@endsection

@section('header')
<x-frontend.public-header active-page="home" login-href="/login" />
@endsection

@section('content')
<!-- ================= HEADER ================= -->



    <!-- ================= HERO SECTION ================= -->
    <section class="hero">

        <div class="hero-content">

            <span class="hero-label">
                BEMP Ilkom • Bergerak Bersama
            </span>

            <h1>
                Bersama Membangun,<br>
                Bergerak untuk<br>
                Berdampak
            </h1>

            <p>
                Menjadi wadah aspirasi mahasiswa Program Studi Ilmu Komputer
                yang berkarya, berkolaborasi, dan memberi dampak positif
                bagi kampus.
            </p>

            <div class="hero-buttons">
                <a href="/tentang" class="btn-primary">
                    Kenali BEMP
                </a>

                <a href="/program-kerja" class="btn-outline">
                    Lihat Program Kerja
                </a>
            </div>

        </div>

        <div class="hero-image">
            <img src="/frontend/assets/pengurus.jpg" alt="Foto Pengurus BEMP">
        </div>

    </section>


    <!-- ================= PROGRAM UNGGULAN ================= -->
    <section class="section program-section">

        <div class="section-heading">
            <h2>Program Unggulan</h2>

            <a href="/program-kerja" class="see-all">
                Lihat Semua →
            </a>
        </div>

        <div class="program-container">

            <!-- Program Akademik -->
            <div class="program-card">

                <div class="program-image">
                    <img src="/frontend/assets/program-akademik.jpg"
                         alt="Program Studi Akademik">
                </div>

                <div class="program-info">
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


            <!-- Program Sosial -->
            <div class="program-card">

                <div class="program-image">
                    <img src="/frontend/assets/program-sosial.jpg"
                         alt="Program Sosial">
                </div>

                <div class="program-info">
                    <h3>Program Sosial</h3>

                    <p>
                        Berbagi untuk masyarakat melalui
                        kegiatan bakti sosial.
                    </p>

                    <a href="/program-kerja">
                        Lihat Detail →
                    </a>
                </div>

            </div>


            <!-- Program Kreatif -->
            <div class="program-card">

                <div class="program-image">
                    <img src="/frontend/assets/program-kreatif.jpg"
                         alt="Program Kreatif">
                </div>

                <div class="program-info">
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

        </div>

    </section>


    <!-- ================= PENGUMUMAN TERBARU ================= -->
    <section class="announcement-section">

        <div class="section-heading">
            <h2>Pengumuman Terbaru</h2>

            <a href="/pengumuman" class="see-all">
                Lihat Semua →
            </a>
        </div>

        <div class="announcement-container">

            <!-- Pengumuman 1 -->
            <div class="announcement-card">

                <div class="announcement-image">
                    <img src="/frontend/assets/pengumuman-1.jpg"
                         alt="Open Recruitment">
                </div>

                <div class="announcement-info">
                    <span class="announcement-date">15 Jun 2026</span>

                    <h3>
                        Pembukaan Open Recruitment Kabinet BEMP 2026
                    </h3>
                </div>

                <a href="/pengumuman" class="announcement-link">
                    Baca Selengkapnya →
                </a>

            </div>


            <!-- Pengumuman 2 -->
            <div class="announcement-card">

                <div class="announcement-image">
                    <img src="/frontend/assets/pengumuman-2.jpg"
                         alt="Jadwal Rapat">
                </div>

                <div class="announcement-info">
                    <span class="announcement-date">10 Jun 2026</span>

                    <h3>
                        Jadwal Rapat Pengurus Periode 2026
                    </h3>
                </div>

                <a href="/pengumuman" class="announcement-link">
                    Baca Selengkapnya →
                </a>

            </div>


            <!-- Pengumuman 3 -->
            <div class="announcement-card">

                <div class="announcement-image">
                    <img src="/frontend/assets/pengumuman-3.jpg"
                         alt="Kegiatan Bakti Sosial">
                </div>

                <div class="announcement-info">
                    <span class="announcement-date">5 Jun 2026</span>

                    <h3>
                        Pengumuman Kegiatan Bakti Sosial BEMP
                    </h3>
                </div>

                <a href="/pengumuman" class="announcement-link">
                    Baca Selengkapnya →
                </a>

            </div>

        </div>

    </section>


    <!-- ================= OPEN RECRUITMENT ================= -->
    <section class="recruitment-section">

        <div class="recruitment-content">

            <div>
                <h2>Ingin bergabung dengan BEMP?</h2>
                <p>Daftar Open Recruitment sekarang juga!</p>
            </div>

            <a href="/open-recruitment" class="btn-yellow">
                Lihat Open Recruitment →
            </a>

        </div>

    </section>


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection
