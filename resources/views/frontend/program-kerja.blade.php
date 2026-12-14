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

            <button type="button" class="filter-btn active" data-filter="all" aria-pressed="true">
                Semua
            </button>

            <button type="button" class="filter-btn" data-filter="akademik" aria-pressed="false">
                Akademik
            </button>

            <button type="button" class="filter-btn" data-filter="sosial" aria-pressed="false">
                Sosial
            </button>

            <button type="button" class="filter-btn" data-filter="kreatif" aria-pressed="false">
                Kreatif
            </button>

        </div>


        <p id="proker-pesan" role="status">Memuat program kerja...</p>
        <div id="proker-daftar" class="work-container"></div>
        <template id="proker-kartu">
            <article class="work-card">
                <div class="work-image"><img alt="" loading="lazy"></div>
                <div class="work-info">
                    <h3></h3>
                    <p></p>
                </div>
            </article>
        </template>

    </section>


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
    <script src="/frontend/assets/js/session-auth.js" data-public defer></script>
    <script src="/frontend/assets/js/proker-publik.js" defer></script>
@endsection
