@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Anggota | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-members" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Anggota</h1><p>Beranda › Dashboard › Kelola Anggota › Tambah Anggota</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Tambah Anggota</h2>
</div>
<div class="staf-profile-form">
<form id="anggota-form">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="anggota-nama">Nama Lengkap</label>
            <input class="staf-form-control" type="text" id="anggota-nama" name="nama" maxlength="255" placeholder="Masukkan nama lengkap">
        </div>
        <div class="staf-form-group">
            <label for="anggota-nim">NIM</label>
            <input class="staf-form-control" type="text" id="anggota-nim" name="nim" maxlength="20" placeholder="Masukkan NIM">
        </div>
        <div class="staf-form-group">
            <label for="anggota-jabatan">Jabatan</label>
            <select class="staf-form-control" id="anggota-jabatan" name="jabatan">
                <option value="" selected disabled>Pilih jabatan</option>
                <option value="Ketua BEMP">Ketua BEMP</option>
                <option value="Wakil Ketua">Wakil Ketua</option>
                <option value="Sekretaris">Sekretaris</option>
                <option value="Bendahara">Bendahara</option>
                <option value="Staf">Staf</option>
            </select>
        </div>
        <div class="staf-form-group">
            <label for="anggota-status">Status</label>
            <select class="staf-form-control" id="anggota-status" name="status">
                <option value="" selected disabled>Pilih status</option>
                <option value="AKTIF">Aktif</option>
                <option value="NONAKTIF">Nonaktif</option>
            </select>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.secretary.members') }}">Batal</a>
        <button class="staf-primary-btn" type="button">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection
