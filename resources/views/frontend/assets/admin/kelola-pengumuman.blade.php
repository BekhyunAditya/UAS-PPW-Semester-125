@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengumuman | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css?v=2">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="manage-announcements" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Pengumuman</h1><p>Beranda › Dashboard › Kelola Pengumuman</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Kelola Pengumuman</h2>
    <a class="staf-primary-btn" href="{{ route('dashboard.admin.announcement-form') }}">+ Buat Pengumuman</a>
</div>
<p id="pengumuman-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-toolbar">
    <div class="staf-filters">
        <button class="staf-chip active" type="button" data-status-filter="">Semua</button>
        <button class="staf-chip" type="button" data-status-filter="DRAFT">Draft</button>
        <button class="staf-chip" type="button" data-status-filter="AKTIF">Aktif</button>
        <button class="staf-chip" type="button" data-status-filter="ARSIP">Arsip</button>
    </div>
    <input class="staf-search" id="pengumuman-search" type="search" placeholder="Cari judul atau kategori..." aria-label="Cari pengumuman">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
<tbody id="pengumuman-list" data-form-url="{{ route('dashboard.admin.announcement-form') }}"><tr><td colspan="5">Memuat pengumuman...</td></tr></tbody></table></div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/pengumuman-management.js" defer></script>
@endsection
