@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pengumuman | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-announcements" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Pengumuman</h1><p>Beranda › Dashboard › Kelola Pengumuman</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Buat Pengumuman</h2>
</div>
<div class="staf-profile-form">
<div class="admin-form-grid">
    <div class="staf-form-group"><label>Judul</label><input class="staf-form-control" type="text" placeholder="Masukkan judul"></div>
    <div class="staf-form-group"><label>Kategori</label><input class="staf-form-control" type="text" placeholder="Masukkan kategori"></div>
    <div class="staf-form-group"><label>Tanggal</label><input class="staf-form-control" type="text" placeholder="Masukkan tanggal"></div>
    <div class="staf-form-group"><label>Foto</label><input class="staf-form-control" type="text" placeholder="Masukkan foto"></div>
    <div class="staf-form-group admin-form-full"><label>Isi pengumuman</label><textarea class="staf-form-control admin-textarea" placeholder="Masukkan isi pengumuman"></textarea></div>
</div>
<div class="admin-form-actions"><a class="staf-outline-btn" href="/dashboard/admin/pengumuman">Batal</a><a class="staf-primary-btn" href="#">Simpan</a></div>
</div>
</section>
</main>
</div>
@endsection
