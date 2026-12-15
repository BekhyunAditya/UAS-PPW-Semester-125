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
<p id="anggota-form-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="anggota-form" data-list-url="{{ route('dashboard.secretary.members') }}">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="anggota-nama">Nama Lengkap</label>
            <input class="staf-form-control" type="text" id="anggota-nama" name="name" maxlength="255" placeholder="Masukkan nama lengkap" required>
            <p class="staf-note anggota-field-error" data-error-for="name" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="anggota-nim">NIM</label>
            <input class="staf-form-control" type="text" id="anggota-nim" name="nim" maxlength="20" placeholder="Masukkan NIM" required>
            <p class="staf-note anggota-field-error" data-error-for="nim" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="anggota-email">Email</label>
            <input class="staf-form-control" type="email" id="anggota-email" name="email" maxlength="255" placeholder="Masukkan email" required>
            <p class="staf-note anggota-field-error" data-error-for="email" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="anggota-wa">No. WhatsApp</label>
            <input class="staf-form-control" type="text" id="anggota-wa" name="no_whatsapp" maxlength="20" placeholder="Masukkan nomor WhatsApp" required>
            <p class="staf-note anggota-field-error" data-error-for="no_whatsapp" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="anggota-angkatan">Angkatan</label>
            <input class="staf-form-control" type="number" id="anggota-angkatan" name="angkatan" min="1990" max="2100" placeholder="Contoh: 2024" required>
            <p class="staf-note anggota-field-error" data-error-for="angkatan" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="anggota-divisi">Divisi</label>
            <select class="staf-form-control" id="anggota-divisi" name="id_divisi" required>
                <option value="" selected disabled>Pilih divisi</option>
            </select>
            <p class="staf-note anggota-field-error" data-error-for="id_divisi" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="anggota-jabatan">Jabatan</label>
            <select class="staf-form-control" id="anggota-jabatan" name="jabatan">
                <option value="" selected>Pilih jabatan (opsional)</option>
                <option value="Ketua BEMP">Ketua BEMP</option>
                <option value="Wakil Ketua">Wakil Ketua</option>
                <option value="Sekretaris">Sekretaris</option>
                <option value="Bendahara">Bendahara</option>
                <option value="Ketua Divisi">Ketua Divisi</option>
                <option value="Staf">Staf</option>
            </select>
            <p class="staf-note anggota-field-error" data-error-for="jabatan" hidden></p>
        </div>
    </div>
    <p class="staf-note">Password awal bersifat seragam dan wajib diganti anggota saat login pertama — sama seperti akun staf dari open recruitment.</p>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.secretary.members') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="anggota-submit">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/anggota-management.js" defer></script>
@endsection
