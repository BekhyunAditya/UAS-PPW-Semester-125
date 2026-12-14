@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Rapat | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-meetings" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Rapat</h1><p>Beranda › Dashboard › Kelola Rapat</p></section>
<section class="staf-page-content">

<div class="staf-section-heading">
    <h2>Kelola Rapat</h2>
    <a class="staf-primary-btn" href="#">+ Buat Rapat</a>
</div>
<div class="staf-toolbar">
    <div class="staf-filters">
        <a class="staf-chip active" href="#">Mendatang</a>
        <a class="staf-chip" href="#">Selesai</a>
    </div>
    <input class="staf-search" type="search" placeholder="Cari..." aria-label="Cari rapat">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Agenda</th><th>Tanggal &amp; Jam</th><th>Tempat</th><th>Aksi (Edit/Hapus)</th></tr></thead>
<tbody>
<tr><td>Rapat Evaluasi Proker</td><td>15 Jun · 14.00</td><td>Ruang 301</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td>Rapat Persiapan Bakti Sosial</td><td>10 Jun · 13.00</td><td>Gedung Dewi Sartika</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td>Rapat Pleno</td><td>5 Jun · 15.30</td><td>Online (Zoom)</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td>Rapat Divisi Humas</td><td>1 Jun · 10.00</td><td>Ruang 305</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td>Rapat Danus</td><td>28 Mei · 16.00</td><td>Ruang 301</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
</tbody></table></div>

</section>
</main>
</div>
@endsection
