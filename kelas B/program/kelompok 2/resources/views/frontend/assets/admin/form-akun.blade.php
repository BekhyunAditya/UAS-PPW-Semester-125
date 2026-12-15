@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Akun | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-accounts" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1 id="akun-form-title">Buat Akun</h1><p>Beranda › Dashboard › Kelola Akun Pengguna › Form Akun</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2 id="akun-form-heading">Buat Akun</h2>
</div>
<p id="akun-form-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="akun-form"
    data-list-url="{{ route('dashboard.admin.accounts') }}"
    data-form-url="{{ route('dashboard.admin.account-form') }}">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="akun-nama">Nama Lengkap</label>
            <input class="staf-form-control" type="text" id="akun-nama" name="name" maxlength="255" placeholder="Masukkan nama lengkap" required>
            <p class="staf-note akun-field-error" data-error-for="name" hidden></p>
        </div>
        <div class="staf-form-group" id="akun-nim-group">
            <label for="akun-nim">NIM</label>
            <input class="staf-form-control" type="text" id="akun-nim" name="nim" maxlength="20" placeholder="Masukkan NIM" required>
            <p class="staf-note akun-field-error" data-error-for="nim" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="akun-email">Email</label>
            <input class="staf-form-control" type="email" id="akun-email" name="email" maxlength="255" placeholder="Masukkan email" required>
            <p class="staf-note akun-field-error" data-error-for="email" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="akun-role">Role</label>
            <select class="staf-form-control" id="akun-role" name="role" required>
                <option value="" selected disabled>Pilih role</option>
                <option value="STAFF">Staf</option>
                <option value="SEKRETARIS">Sekretaris</option>
                <option value="BENDAHARA">Bendahara</option>
                <option value="ADMIN">Admin</option>
            </select>
            <p class="staf-note akun-field-error" data-error-for="role" hidden></p>
        </div>
        <div class="staf-form-group" id="akun-status-group" hidden>
            <label for="akun-status">Status</label>
            <select class="staf-form-control" id="akun-status" name="status">
                <option value="AKTIF">Aktif</option>
                <option value="NONAKTIF">Nonaktif</option>
            </select>
            <p class="staf-note akun-field-error" data-error-for="status" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="akun-jabatan">Jabatan</label>
            <input class="staf-form-control" type="text" id="akun-jabatan" name="jabatan" maxlength="100" placeholder="Masukkan jabatan (opsional)">
            <p class="staf-note akun-field-error" data-error-for="jabatan" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="akun-divisi">Divisi</label>
            <select class="staf-form-control" id="akun-divisi" name="id_divisi">
                <option value="">Tanpa divisi</option>
            </select>
            <p class="staf-note akun-field-error" data-error-for="id_divisi" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="akun-wa">No. WhatsApp</label>
            <input class="staf-form-control" type="text" id="akun-wa" name="no_whatsapp" maxlength="20" placeholder="Masukkan nomor WhatsApp (opsional)">
            <p class="staf-note akun-field-error" data-error-for="no_whatsapp" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="akun-angkatan">Angkatan</label>
            <input class="staf-form-control" type="number" id="akun-angkatan" name="angkatan" min="1990" max="2100" placeholder="Contoh: 2024">
            <p class="staf-note akun-field-error" data-error-for="angkatan" hidden></p>
        </div>
        <div class="staf-form-group" id="akun-password-group">
            <label for="akun-password">Password</label>
            <input class="staf-form-control" type="password" id="akun-password" name="password" minlength="8" autocomplete="new-password" placeholder="Masukkan password" required>
            <p class="staf-note akun-field-error" data-error-for="password" hidden></p>
        </div>
        <div class="staf-form-group" id="akun-password-confirmation-group">
            <label for="akun-konfirmasi">Konfirmasi Password</label>
            <input class="staf-form-control" type="password" id="akun-konfirmasi" name="password_confirmation" minlength="8" autocomplete="new-password" placeholder="Ulangi password" required>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.admin.accounts') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="akun-submit">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/account-management.js" defer></script>
@endsection
