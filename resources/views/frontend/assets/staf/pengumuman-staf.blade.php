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
<div class="staf-toolbar">
    <div class="staf-filters">
        <a class="staf-chip active" href="#">Semua</a>
        <a class="staf-chip" href="#">Rapat</a>
        <a class="staf-chip" href="#">Kegiatan</a>
    </div>
    <input class="staf-search" type="search" placeholder="Cari..." aria-label="Cari pengumuman">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Judul</th><th>Kategori</th><th>Tanggal</th><th>Detail</th></tr></thead>
<tbody>
<tr><td>Pembukaan Open Recruitment Kabinet BEMP 2026</td><td>Open Recruitment</td><td>15 Jun 2026</td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Jadwal Rapat Pengurus Periode 2026</td><td>Rapat</td><td>10 Jun 2026</td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Pengumuman Kegiatan Bakti Sosial BEMP</td><td>Kegiatan</td><td>5 Jun 2026</td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Hasil Seleksi Berkas Open Recruitment Tahap 1</td><td>Akademik</td><td>1 Jun 2026</td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Info Workshop Penulisan Ilmiah</td><td>Sosial</td><td>28 Mei 2026</td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
</tbody></table></div>

</section>
</main>
</div>
@endsection
