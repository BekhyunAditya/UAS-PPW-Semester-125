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
<div class="staf-section-heading">
    <h2>Kelola Program Kerja</h2>
    <a class="staf-primary-btn" href="{{ route('dashboard.admin.program-form') }}">+ Tambah Program</a>
</div>
<div class="staf-toolbar">
    <div class="staf-filters">
        <a class="staf-chip active" href="#">Semua</a>
        <a class="staf-chip" href="#">Akademik</a>
        <a class="staf-chip" href="#">Sosial</a>
        <a class="staf-chip" href="#">Kreatif</a>
    </div>
    <input class="staf-search" type="search" placeholder="Cari..." aria-label="Cari">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Foto</th><th>Nama Program</th><th>Kategori</th><th>Tanggal</th><th>Aksi (Edit/Hapus)</th></tr></thead>
<tbody>
<tr><td><span class="admin-foto"></span></td><td>Program Studi Akademik</td><td>Open Recruitment</td><td>15 Jun 2026</td><td><div class="admin-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="admin-foto"></span></td><td>Program Sosial</td><td>Rapat</td><td>10 Jun 2026</td><td><div class="admin-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="admin-foto"></span></td><td>Program Kreatif</td><td>Kegiatan</td><td>5 Jun 2026</td><td><div class="admin-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="admin-foto"></span></td><td>Pelatihan Teknologi</td><td>Akademik</td><td>1 Jun 2026</td><td><div class="admin-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="admin-foto"></span></td><td>Kunjungan Industri</td><td>Sosial</td><td>28 Mei 2026</td><td><div class="admin-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
</tbody></table></div>
</section>
</main>
</div>
@endsection
