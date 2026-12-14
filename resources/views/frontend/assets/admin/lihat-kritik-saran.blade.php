@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Kritik &amp; Saran | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.csstyle.css?v=2">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="feedback" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Lihat Kritik &amp; Saran</h1><p>Beranda › Dashboard › Lihat Kritik &amp; Saran</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Kritik &amp; Saran</h2>
</div>
<div class="staf-toolbar">
    <div class="staf-filters">
        <a class="staf-chip active" href="#">Semua</a>
        <a class="staf-chip" href="#">Kritik</a>
        <a class="staf-chip" href="#">Saran</a>
    </div>
    <input class="staf-search" type="search" placeholder="Cari..." aria-label="Cari">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Tanggal</th><th>Kategori</th><th>Nama</th><th>Pesan</th><th>Aksi</th></tr></thead>
<tbody>
<tr><td>15 Jun 2026</td><td>Open Recruitment</td><td>Rafli Pratama</td><td>Mohon jadwal rapat dipublikasikan lebih awal</td><td><a class="staf-outline-btn" href="#">Edit</a></td></tr>
<tr><td>10 Jun 2026</td><td>Rapat</td><td>Salsabila Putri</td><td>Danus perlu menu baru</td><td><a class="staf-outline-btn" href="#">Edit</a></td></tr>
<tr><td>5 Jun 2026</td><td>Kegiatan</td><td>Dimas Aditama</td><td>Kegiatan bagus, lanjutkan</td><td><a class="staf-outline-btn" href="#">Edit</a></td></tr>
<tr><td>1 Jun 2026</td><td>Akademik</td><td>Nayla Febriani</td><td>Tambah workshop coding</td><td><a class="staf-outline-btn" href="#">Edit</a></td></tr>
<tr><td>28 Mei 2026</td><td>Sosial</td><td>Naufal Hakim</td><td>Info kas dibuat transparan</td><td><a class="staf-outline-btn" href="#">Edit</a></td></tr>
</tbody></table></div>
</section>
</main>
</div>
@endsection
