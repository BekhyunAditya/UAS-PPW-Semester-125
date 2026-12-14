@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Struktur | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="organization-structure" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Struktur</h1><p>Beranda › Dashboard › Kelola Struktur</p></section>
<section class="staf-page-content">

<div class="staf-section-heading">
    <h2>Kelola Struktur Organisasi</h2>
    <a class="staf-primary-btn" href="{{ route('dashboard.secretary.structure-form') }}">+ Tambah Jabatan</a>
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Foto</th><th>Nama</th><th>Jabatan</th><th>Aksi (Edit/Hapus)</th></tr></thead>
<tbody>
<tr><td><span class="sekretaris-foto"></span></td><td>Rafli Pratama</td><td>Ketua BEMP</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="sekretaris-foto"></span></td><td>Salsabila Putri</td><td>Wakil Ketua</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="sekretaris-foto"></span></td><td>Dimas Aditama</td><td>Sekretaris</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="sekretaris-foto"></span></td><td>Nayla Febriani</td><td>Bendahara</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
<tr><td><span class="sekretaris-foto"></span></td><td>Naufal Hakim</td><td>Staf</td><td><div class="sekretaris-actions"><a class="staf-outline-btn" href="#">Edit</a><a class="staf-outline-btn" href="#">Hapus</a></div></td></tr>
</tbody></table></div>
</section>
</main>
</div>
@endsection
