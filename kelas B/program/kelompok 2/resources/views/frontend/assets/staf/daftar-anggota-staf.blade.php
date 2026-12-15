@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Anggota | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="members" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Daftar Anggota</h1><p>Beranda › Dashboard › Daftar Anggota</p></section>
<section class="staf-page-content">

<div class="staf-section-heading"><h2>Daftar Anggota</h2></div>
<p id="member-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-toolbar">
    <div class="staf-filters">
        <a class="staf-chip active" href="#" data-status="">Semua</a>
        <a class="staf-chip" href="#" data-status="AKTIF">Aktif</a>
        <a class="staf-chip" href="#" data-status="NONAKTIF">Nonaktif</a>
    </div>
    <input class="staf-search" id="member-search" type="search" placeholder="Cari nama, NIM, jabatan, atau divisi..." aria-label="Cari anggota">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Nama</th><th>NIM</th><th>Jabatan</th><th>Divisi</th><th>Status</th></tr></thead>
<tbody id="member-list"><tr><td colspan="5">Memuat anggota...</td></tr></tbody></table></div>

</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/anggota-management.js" defer></script>
@endsection
