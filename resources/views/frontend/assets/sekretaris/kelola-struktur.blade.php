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
<p id="struktur-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Foto</th><th>Nama</th><th>Jabatan</th><th>Urutan</th><th>Aksi</th></tr></thead>
<tbody id="struktur-list" data-form-url="{{ route('dashboard.secretary.structure-form') }}"><tr><td colspan="5">Memuat struktur...</td></tr></tbody></table></div>
</section>
</main>
</div>

<dialog id="struktur-delete-dialog" class="account-dialog">
    <form id="struktur-delete-form" class="account-form">
        <h2>Hapus Jabatan</h2>
        <p id="struktur-delete-text"></p>
        <p id="struktur-delete-message" class="account-message" role="status" aria-live="polite" hidden></p>
        <div class="account-form-actions">
            <button class="staf-outline-btn" type="button" data-close-dialog>Batal</button>
            <button class="staf-primary-btn" type="submit" id="struktur-delete-submit">Ya, Hapus</button>
        </div>
    </form>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/struktur-management.js" defer></script>
@endsection
