@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Program Kerja | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-programs" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Program Kerja</h1><p>Beranda › Dashboard › Kelola Program Kerja › Tambah Program</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Tambah Program Kerja</h2>
</div>
<div class="staf-profile-form">
<form id="program-kerja-form">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="program-nama">Nama Program</label>
            <input class="staf-form-control" type="text" id="program-nama" name="nama" maxlength="160" placeholder="Masukkan nama program">
        </div>
        <div class="staf-form-group">
            <label for="program-kategori">Kategori</label>
            <select class="staf-form-control" id="program-kategori" name="kategori">
                <option value="" selected disabled>Pilih kategori</option>
                <option value="AKADEMIK">Akademik</option>
                <option value="SOSIAL">Sosial</option>
                <option value="KREATIF">Kreatif</option>
            </select>
        </div>
        <div class="staf-form-group">
            <label for="program-tanggal">Tanggal</label>
            <input class="staf-form-control" type="date" id="program-tanggal" name="tanggal">
        </div>
        <div class="staf-form-group">
            <label for="program-foto">Foto</label>
            <input class="staf-form-control" type="file" id="program-foto" name="foto" accept="image/*">
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="program-deskripsi">Deskripsi</label>
            <textarea class="staf-form-control admin-textarea" id="program-deskripsi" name="deskripsi" placeholder="Masukkan deskripsi program"></textarea>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.admin.programs') }}">Batal</a>
        <button class="staf-primary-btn" type="button">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection
