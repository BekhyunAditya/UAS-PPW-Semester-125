@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Akun | BEMP Ilmu Komputer</title>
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
<section class="staf-page-heading"><h1>Kelola Akun Pengguna</h1><p>Beranda › Dashboard › Kelola Akun Pengguna › Buat Akun</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Buat Akun</h2>
</div>
<div class="staf-profile-form">
<form id="akun-form">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="akun-nama">Nama Lengkap</label>
            <input class="staf-form-control" type="text" id="akun-nama" name="nama" maxlength="255" placeholder="Masukkan nama lengkap">
        </div>
        <div class="staf-form-group">
            <label for="akun-username">Username</label>
            <input class="staf-form-control" type="text" id="akun-username" name="username" maxlength="255" placeholder="Masukkan username">
        </div>
        <div class="staf-form-group">
            <label for="akun-role">Role</label>
            <select class="staf-form-control" id="akun-role" name="role">
                <option value="" selected disabled>Pilih role</option>
                <option value="SEKRETARIS">Sekretaris</option>
                <option value="BENDAHARA">Bendahara</option>
                <option value="ADMIN">Admin</option>
                <option value="STAFF">Staf</option>
            </select>
        </div>
        <div class="staf-form-group">
            <label for="akun-status">Status</label>
            <select class="staf-form-control" id="akun-status" name="status">
                <option value="" selected disabled>Pilih status</option>
                <option value="AKTIF">Aktif</option>
                <option value="NONAKTIF">Nonaktif</option>
            </select>
        </div>
        <div class="staf-form-group">
            <label for="akun-password">Password</label>
            <input class="staf-form-control" type="password" id="akun-password" name="password" minlength="8" autocomplete="new-password" placeholder="Masukkan password">
        </div>
        <div class="staf-form-group">
            <label for="akun-konfirmasi">Konfirmasi Password</label>
            <input class="staf-form-control" type="password" id="akun-konfirmasi" name="konfirmasi" minlength="8" autocomplete="new-password" placeholder="Ulangi password">
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.admin.accounts') }}">Batal</a>
        <button class="staf-primary-btn" type="button">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection
