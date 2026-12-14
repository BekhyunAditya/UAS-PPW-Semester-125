@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kalender | BEMP Ilmu Komputer</title>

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
<x-frontend.public-header active-page="calendar" login-href="/login" />
@endsection

@section('content')
<!-- ================= HEADER ================= -->




    <!-- ================= HALAMAN KALENDER ================= -->

    <section class="calendar-dashboard">


        <!-- SAPAAN PENGGUNA -->

        <div class="calendar-welcome">

            <div class="calendar-breadcrumb">

                <a href="/">Beranda</a>
                &nbsp; › &nbsp;
                Kalender

            </div>

            <h1>
                Selamat Datang,
                <span id="userName">Naufal</span>
            </h1>

            <p>
                Pantau kegiatan dan perkembangan organisasi
                dalam satu tempat.
            </p>

        </div>


        <!-- KEGIATAN HARI INI -->

        <div class="calendar-content">

            <div class="calendar-section-title">

                <h2>Berikut Kegiatan Hari Ini</h2>

                <p>
                    Informasi kegiatan dan perkembangan BEMP Ilmu Komputer.
                </p>

            </div>


            <!-- KARTU INFORMASI -->

            <div class="calendar-stat-container">


                <!-- KARTU RAPAT MENDATANG -->

                <div class="calendar-stat-card">

                    <div class="calendar-stat-icon meeting-icon">
                        <span>📅</span>
                    </div>

                    <div class="calendar-stat-info">

                        <h3>2</h3>

                        <p>Rapat Mendatang</p>

                        <a href="#detail-rapat">
                            Lihat Detail →
                        </a>

                    </div>

                </div>


                <!-- KARTU SALDO KAS -->

                <div class="calendar-stat-card">

                    <div class="calendar-stat-icon money-icon">
                        <span>💰</span>
                    </div>

                    <div class="calendar-stat-info">

                        <h3>26.000.000</h3>

                        <p>Saldo Kas</p>

                        <a href="#detail-kas">
                            Lihat Detail →
                        </a>

                    </div>

                </div>


                <!-- KARTU TOTAL ANGGOTA -->

                <div class="calendar-stat-card">

                    <div class="calendar-stat-icon member-icon">
                        <span>👥</span>
                    </div>

                    <div class="calendar-stat-info">

                        <h3>36</h3>

                        <p>Total Anggota</p>

                        <a href="#detail-anggota">
                            Lihat Detail →
                        </a>

                    </div>

                </div>


            </div>

        </div>


        <!-- DETAIL RAPAT -->

        <div class="calendar-detail" id="detail-rapat">

            <div class="calendar-detail-heading">

                <h2>Rapat Mendatang</h2>

                <span class="calendar-detail-badge">
                    2 Rapat
                </span>

            </div>

            <div class="calendar-detail-item">

                <div class="calendar-date-box">
                    <strong>02</strong>
                    <span>Des</span>
                </div>

                <div class="calendar-event-info">

                    <h3>Rapat Koordinasi Pengurus</h3>

                    <p>Koordinasi kegiatan dan evaluasi program kerja BEMP.</p>

                </div>

            </div>


            <div class="calendar-detail-item">

                <div class="calendar-date-box">
                    <strong>05</strong>
                    <span>Des</span>
                </div>

                <div class="calendar-event-info">

                    <h3>Rapat Evaluasi Divisi</h3>

                    <p>Evaluasi perkembangan program kerja masing-masing divisi.</p>

                </div>

            </div>

        </div>


        <!-- DETAIL KAS -->

        <div class="calendar-detail" id="detail-kas">

            <div class="calendar-detail-heading">

                <h2>Informasi Saldo Kas</h2>

            </div>

            <div class="calendar-cash-info">

                <span>Total Saldo Kas</span>

                <h3>Rp26.000.000</h3>

                <p>Data saldo kas.</p>

            </div>

        </div>


        <!-- DETAIL ANGGOTA -->

        <div class="calendar-detail" id="detail-anggota">

            <div class="calendar-detail-heading">

                <h2>Informasi Anggota</h2>

            </div>

            <div class="calendar-member-info">

                <h3>36 Anggota</h3>

                <p>
                    Total anggota BEMP Ilmu Komputer.
                </p>

            </div>

        </div>


    </section>


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection
