@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Open Recruitment &amp; Pendaftar | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css.css">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP Ilmu Komputer" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="manage-recruitment" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Open Recruitment &amp; Pendaftar</h1><p>Beranda › Dashboard › Kelola Open Recruitment &amp; Pendaftar</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Open Recruitment</h2>
    <a class="staf-primary-btn" href="#">Atur Periode &amp; Divisi</a>
</div>
<div class="staf-summary-grid">
    <div class="staf-summary-card"><p>Total Pendaftar</p><h2>48</h2></div>
    <div class="staf-summary-card"><p>Lolos Berkas</p><h2>31</h2></div>
    <div class="staf-summary-card"><p>Wawancara</p><h2>12</h2></div>
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Nama</th><th>NIM</th><th>Divisi 1</th><th>Divisi 2</th><th>Status</th><th>Detail</th></tr></thead>
<tbody>
<tr><td>Rafli Pratama</td><td>1313624001</td><td>Humas</td><td>Media Kreatif</td><td><span class="staf-status green">Diterima</span></td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Salsabila Putri</td><td>1313624012</td><td>Akademik</td><td>-</td><td><span class="staf-status yellow">Menunggu</span></td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Dimas Aditama</td><td>1313624023</td><td>Media Kreatif</td><td>Humas</td><td><span class="staf-status green">Selesai</span></td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Nayla Febriani</td><td>1313624034</td><td>Kewirausahaan</td><td>-</td><td><span class="staf-status red">Ditolak</span></td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
<tr><td>Naufal Hakim</td><td>1313624045</td><td>Akademik</td><td>Kewirausahaan</td><td><span class="staf-status yellow">Proses</span></td><td><a class="staf-outline-btn" href="#">Lihat</a></td></tr>
</tbody></table></div>
</section>
</main>
</div>
@endsection
