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
    <!-- ================= BANNER PENGUMUMAN ================= -->

    <section class="page-banner">

        <h1 id="announcement-detail-title">Pengumuman</h1>

        <div class="breadcrumb">

            <a href="/">Beranda</a>
            &nbsp; › &nbsp;
            <a href="/pengumuman">Pengumuman</a>
            &nbsp; › &nbsp;
            <span id="announcement-detail-breadcrumb">Detail</span>

        </div>

    </section>


    <!-- ================= DETAIL PENGUMUMAN ================= -->

    <section class="announcement-page">

        <div id="announcement-detail-notfound" hidden>
            <h2>Pengumuman tidak ditemukan</h2>
            <p>Pengumuman yang Anda cari tidak tersedia atau sudah tidak diterbitkan.</p>
            <a href="/pengumuman" class="announcement-read-more">← Kembali ke Pengumuman</a>
        </div>

        <article id="announcement-detail-article" hidden>

            <img id="announcement-detail-image" class="announcement-detail-image" alt="" hidden>

            <div class="announcement-meta">
                <span id="announcement-detail-category" class="announcement-category"></span>
                <span id="announcement-detail-date" class="announcement-date"></span>
            </div>

            <div id="announcement-detail-body" class="announcement-detail-body"></div>

            <a href="/pengumuman" class="announcement-read-more">← Kembali ke Pengumuman</a>

        </article>

        <p id="announcement-detail-loading">Memuat pengumuman...</p>

    </section>
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<script src="/frontend/assets/js/pengumuman.js" defer></script>
@endsection
