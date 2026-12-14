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
<div class="staf-toolbar">
    <div class="staf-filters">
        <a class="staf-chip active" href="#">Semua</a><a class="staf-chip" href="#">Humas</a>
        <a class="staf-chip" href="#">Akademik</a><a class="staf-chip" href="#">Kewirausahaan</a>
        <a class="staf-chip" href="#">Media Kreatif</a>
    </div>
    <input class="staf-search" type="search" placeholder="Cari..." aria-label="Cari anggota">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Nama</th><th>NIM</th><th>Jabatan</th><th>Divisi</th></tr></thead>
<tbody>
<tr><td>Rafli Pratama</td><td>1313624001</td><td>Ketua BEMP</td><td>Humas</td></tr>
<tr><td>Salsabila Putri</td><td>1313624012</td><td>Wakil Ketua</td><td>Akademik</td></tr>
<tr><td>Dimas Aditama</td><td>1313624023</td><td>Sekretaris</td><td>Kewirausahaan</td></tr>
<tr><td>Nayla Febriani</td><td>1313624034</td><td>Bendahara</td><td>Media Kreatif</td></tr>
<tr><td>Naufal Hakim</td><td>1313624045</td><td>Staf</td><td>Humas</td></tr>
</tbody></table></div>

</section>
</main>
</div>
@endsection
