@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Struktur | BEMP Ilmu Komputer</title>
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
<section class="staf-page-heading"><h1 id="struktur-form-title">Tambah Jabatan</h1><p>Beranda › Dashboard › Kelola Struktur › Form Struktur</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2 id="struktur-form-heading">Tambah Jabatan</h2>
</div>
<p id="struktur-form-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="struktur-form"
    data-list-url="{{ route('dashboard.secretary.structure') }}"
    data-form-url="{{ route('dashboard.secretary.structure-form') }}"
    enctype="multipart/form-data">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="struktur-nama">Nama</label>
            <input class="staf-form-control" type="text" id="struktur-nama" name="nama" maxlength="255" placeholder="Masukkan nama" required>
            <p class="staf-note struktur-field-error" data-error-for="nama" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="struktur-jabatan">Jabatan</label>
            <select class="staf-form-control" id="struktur-jabatan" name="jabatan" required>
                <option value="" selected disabled>Pilih jabatan</option>
                <option value="Ketua BEMP">Ketua BEMP</option>
                <option value="Wakil Ketua">Wakil Ketua</option>
                <option value="Sekretaris">Sekretaris</option>
                <option value="Bendahara">Bendahara</option>
                <option value="Ketua Divisi">Ketua Divisi</option>
                <option value="Staf">Staf</option>
            </select>
            <p class="staf-note struktur-field-error" data-error-for="jabatan" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="struktur-urutan">Urutan</label>
            <input class="staf-form-control" type="number" id="struktur-urutan" name="urutan" min="0" max="9999" placeholder="0">
            <p class="staf-note struktur-field-error" data-error-for="urutan" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="struktur-foto">Foto</label>
            <input class="staf-form-control" type="file" id="struktur-foto" name="foto" accept="image/jpeg,image/png,image/webp">
            <img id="struktur-image-preview" alt="Foto struktur saat ini" hidden style="margin-top:8px;max-width:160px;border-radius:8px;">
            <p class="staf-note struktur-field-error" data-error-for="foto" hidden></p>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.secretary.structure') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="struktur-submit">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/struktur-management.js" defer></script>
@endsection
