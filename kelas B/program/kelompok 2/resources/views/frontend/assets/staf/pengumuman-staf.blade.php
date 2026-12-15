@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengumuman | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css?v=2">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="announcements" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Pengumuman</h1><p>Beranda › Dashboard › Pengumuman</p></section>
<section class="staf-page-content">

<div class="staf-section-heading"><h2>Pengumuman</h2></div>
<p id="pengumuman-staf-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-toolbar">
    <input class="staf-search" id="pengumuman-staf-search" type="search" placeholder="Cari judul atau kategori..." aria-label="Cari pengumuman">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Judul</th><th>Kategori</th><th>Tanggal</th><th>Detail</th></tr></thead>
<tbody id="pengumuman-staf-list"><tr><td colspan="4">Memuat pengumuman...</td></tr></tbody></table></div>

</section>
</main>
</div>

<dialog id="pengumuman-detail-dialog" class="account-dialog">
    <form id="pengumuman-detail-form" class="account-form" method="dialog">
        <h2 id="pengumuman-detail-title">Detail Pengumuman</h2>
        <img data-field="gambar" alt="Gambar pengumuman" hidden style="max-width:100%;border-radius:8px;">
        <dl class="applicant-detail-list">
            <dt>Kategori</dt><dd data-field="kategori"></dd>
            <dt>Tanggal</dt><dd data-field="tanggal"></dd>
            <dt>Penulis</dt><dd data-field="penulis"></dd>
            <dt>Isi</dt><dd data-field="isi"></dd>
        </dl>
        <div class="account-form-actions">
            <button class="staf-outline-btn" type="button" data-close-dialog>Tutup</button>
        </div>
    </form>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/pengumuman-management.js" defer></script>
@endsection
