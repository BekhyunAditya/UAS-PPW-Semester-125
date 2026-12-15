@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun Pengguna | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css">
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
<section class="staf-page-heading"><h1>Kelola Akun Pengguna</h1><p>Beranda › Dashboard › Kelola Akun Pengguna</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Akun Pengguna</h2>
    <div class="admin-actions">
        <a class="staf-primary-btn" href="{{ route('dashboard.admin.account-form') }}">+ Buat Akun</a>
    </div>
</div>
<p id="account-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-toolbar">
    <label class="account-filter">
        <span>Filter role</span>
        <select id="account-role-filter">
            <option value="">Semua role</option>
            <option value="STAFF">Staf</option>
            <option value="SEKRETARIS">Sekretaris</option>
            <option value="BENDAHARA">Bendahara</option>
            <option value="ADMIN">Admin</option>
        </select>
    </label>
    <label class="account-filter">
        <span>Filter status</span>
        <select id="account-status-filter">
            <option value="">Semua status</option>
            <option value="AKTIF">Aktif</option>
            <option value="NONAKTIF">Nonaktif</option>
        </select>
    </label>
    <input class="staf-search" id="account-search" type="search" placeholder="Cari nama atau NIM..." aria-label="Cari akun">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>NIM</th><th>Nama</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody id="account-list" data-form-url="{{ route('dashboard.admin.account-form') }}"><tr><td colspan="5">Memuat akun...</td></tr></tbody></table></div>
</section>
</main>
</div>

<dialog id="account-status-dialog" class="account-dialog">
    <form id="account-status-form" class="account-form">
        <h2 id="account-status-title">Konfirmasi Status Akun</h2>
        <p id="account-status-text"></p>
        <p id="account-status-message" class="account-message" role="status" aria-live="polite" hidden></p>
        <div class="account-form-actions">
            <button class="staf-outline-btn" type="button" data-close-dialog>Batal</button>
            <button class="staf-primary-btn" type="submit" id="account-status-submit">Ya, Nonaktifkan</button>
        </div>
    </form>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/account-management.js" defer></script>
@endsection
