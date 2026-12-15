@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Program Kerja | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="manage-programs" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Program Kerja</h1><p>Beranda › Dashboard › Kelola Program Kerja</p></section>
<section class="staf-page-content">
@if (auth()->user()?->role === 'ADMIN' && auth()->user()->status === 'AKTIF')
<div class="staf-section-heading">
    <h2>Kelola Program Kerja</h2>
    <a class="staf-primary-btn" href="{{ route('dashboard.admin.program-form') }}">+ Tambah Program</a>
</div>
<div class="staf-toolbar">
    <div id="proker-admin-kategori" class="staf-filters" aria-label="Filter kategori">
        <button type="button" class="staf-chip active" data-kategori="" aria-pressed="true">Semua</button>
        <button type="button" class="staf-chip" data-kategori="AKADEMIK" aria-pressed="false">Akademik</button>
        <button type="button" class="staf-chip" data-kategori="SOSIAL" aria-pressed="false">Sosial</button>
        <button type="button" class="staf-chip" data-kategori="KREATIF" aria-pressed="false">Kreatif</button>
    </div>
    <input id="proker-admin-cari" class="staf-search" type="search" placeholder="Cari judul program..." aria-label="Cari judul program">
</div>
<p id="proker-admin-pesan" role="status">Memuat program kerja...</p>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Foto</th><th>Judul</th><th>Kategori</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody id="proker-admin-baris" data-form-url="{{ route('dashboard.admin.program-form') }}"></tbody>
</table>
</div>
@else
    <p>Pengelolaan program kerja hanya tersedia untuk admin aktif.</p>
@endif
</section>
</main>
</div>
@endsection

@section('scripts')
    <script src="/frontend/assets/js/proker-admin.js" defer></script>
@endsection
