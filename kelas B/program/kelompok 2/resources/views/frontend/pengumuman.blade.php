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

        <div class="announcement-filter" id="announcement-filter">
            <button class="announcement-filter-btn active" type="button" data-filter="all">
                Semua
            </button>
        </div>


        <!-- LIST PENGUMUMAN -->

        <div class="announcement-list" id="announcement-list-public">
            <p>Memuat pengumuman...</p>
        </div>


    </section>


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<script src="/frontend/assets/js/pengumuman.js" defer></script>
@endsection
