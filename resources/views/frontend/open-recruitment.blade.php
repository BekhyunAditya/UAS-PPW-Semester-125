@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Recruitment - BEMP Ilmu Komputer</title>
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')

@endsection

@section('header')
<x-frontend.public-header active-page="recruitment" login-href="/login" />
@endsection

@section('content')
<!-- HEADER -->



    <!-- HERO OPEN RECRUITMENT -->
    <main class="recruitment-page">

        <section class="recruitment-hero">
            <div class="recruitment-hero-container">

                <div class="recruitment-hero-content">
                    <span class="recruitment-status" id="recruitmentStatus">
                        <span class="status-dot"></span>
                        Memeriksa pendaftaran...
                    </span>

                    <h1>
                        Open Recruitment Kabinet
                        <span>BEMP 2026</span>
                    </h1>

                    <p>
                        Bergabunglah untuk menjadi bagian dari perjalanan
                        BEMP selanjutnya!
                    </p>

                    <div class="recruitment-period">
                        <span>Periode Pendaftaran</span>
                        <strong id="recruitmentPeriod">Memuat periode...</strong>
                    </div>

                    <a
                        id="recruitmentApplyButton"
                        href="/open-recruitment/formulir"
                        class="btn-recruitment-apply"
                        aria-disabled="true"
                        tabindex="-1"
                    >
                        Daftar Sekarang
                        <span>→</span>
                    </a>
                </div>

                <div class="recruitment-hero-image">
                    <img
                        src="/frontend/assets/open-recruitment.jpg"
                        alt="Ilustrasi Open Recruitment BEMP"
                    >
                </div>

            </div>
        </section>


        <!-- PERSYARATAN DAN ALUR PENDAFTARAN -->
        <section class="recruitment-info">
            <div class="recruitment-info-container">

                <div class="recruitment-info-card">
                    <h2>Persyaratan Umum</h2>

                    <ul class="recruitment-requirements" id="recruitmentRequirements">
                        <li>
                            <span class="requirement-check">✓</span>
                            Mahasiswa aktif Program Studi Ilmu Komputer
                        </li>
                        <li>
                            <span class="requirement-check">✓</span>
                            Memiliki komitmen dan semangat berorganisasi
                        </li>
                        <li>
                            <span class="requirement-check">✓</span>
                            Bersedia mengikuti seluruh tahapan seleksi
                        </li>
                        <li>
                            <span class="requirement-check">✓</span>
                            Mengunggah dokumen pendukung (CV dan KRS)
                        </li>
                    </ul>
                </div>


                <div class="recruitment-info-card">
                    <h2>Alur Pendaftaran</h2>

                    <ol class="recruitment-steps">
                        <li>
                            <span class="step-number">1</span>
                            Isi formulir pendaftaran
                        </li>
                        <li>
                            <span class="step-number">2</span>
                            Seleksi berkas
                        </li>
                        <li>
                            <span class="step-number">3</span>
                            Wawancara
                        </li>
                        <li>
                            <span class="step-number">4</span>
                            Pengumuman hasil di halaman Pengumuman
                        </li>
                    </ol>
                </div>

            </div>
        </section>


        <!-- INFORMASI DIVISI -->
        <section class="recruitment-divisions" id="informasi-divisi">
            <div class="recruitment-divisions-container">

                <div class="recruitment-section-heading">
                    <h2>Informasi Divisi</h2>
                    <p>
                        Kenali bidang dan tanggung jawab setiap divisi
                        sebelum menentukan pilihanmu.
                    </p>
                </div>

                <div class="recruitment-division-grid" id="recruitmentDivisionGrid">

                    <div class="recruitment-division-card">
                        <h3>Humas</h3>
                        <p>
                            Menjalin relasi dengan pihak internal dan eksternal.
                        </p>
                        <a href="/open-recruitment/formulir">
                            Lihat Detail →
                        </a>
                    </div>

                    <div class="recruitment-division-card">
                        <h3>Akademik</h3>
                        <p>
                            Mengelola kegiatan peningkatan akademik mahasiswa.
                        </p>
                        <a href="/open-recruitment/formulir">
                            Lihat Detail →
                        </a>
                    </div>

                    <div class="recruitment-division-card">
                        <h3>Kewirausahaan</h3>
                        <p>
                            Mengelola Danus dan kegiatan usaha organisasi.
                        </p>
                        <a href="/open-recruitment/formulir">
                            Lihat Detail →
                        </a>
                    </div>

                    <div class="recruitment-division-card">
                        <h3>Media Kreatif</h3>
                        <p>
                            Mengelola desain, dokumentasi, dan media sosial.
                        </p>
                        <a href="/open-recruitment/formulir">
                            Lihat Detail →
                        </a>
                    </div>

                </div>
            </div>
        </section>

    </main>


    <!-- FOOTER -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<script src="/frontend/assets/js/recruitment.js" defer></script>
@endsection
