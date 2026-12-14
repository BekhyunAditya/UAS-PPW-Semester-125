@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Jabatan | BEMP Ilmu Komputer</title>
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
<section class="staf-page-heading"><h1>Kelola Struktur</h1><p>Beranda › Dashboard › Kelola Struktur › Tambah Jabatan</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Tambah Jabatan</h2>
</div>
<div class="staf-profile-form">
<form id="struktur-form">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="struktur-nama">Nama</label>
            <input class="staf-form-control" type="text" id="struktur-nama" name="nama" maxlength="255" placeholder="Masukkan nama">
        </div>
        <div class="staf-form-group">
            <label for="struktur-jabatan">Jabatan</label>
            <select class="staf-form-control" id="struktur-jabatan" name="jabatan">
                <option value="" selected disabled>Pilih jabatan</option>
                <option value="Ketua BEMP">Ketua BEMP</option>
                <option value="Wakil Ketua">Wakil Ketua</option>
                <option value="Sekretaris">Sekretaris</option>
                <option value="Bendahara">Bendahara</option>
                <option value="Staf">Staf</option>
            </select>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="struktur-foto">Foto</label>
            <input class="staf-form-control" type="file" id="struktur-foto" name="foto" accept="image/*">
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.secretary.structure') }}">Batal</a>
        <button class="staf-primary-btn" type="button">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection
