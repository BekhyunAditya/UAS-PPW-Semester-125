@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pengumuman | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-announcements" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1 id="pengumuman-form-title">Buat Pengumuman</h1><p>Beranda › Dashboard › Kelola Pengumuman › Form Pengumuman</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2 id="pengumuman-form-heading">Buat Pengumuman</h2>
</div>
<p id="pengumuman-form-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="pengumuman-form"
    data-list-url="{{ route('dashboard.admin.announcements') }}"
    data-form-url="{{ route('dashboard.admin.announcement-form') }}"
    enctype="multipart/form-data">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="pengumuman-judul">Judul</label>
            <input class="staf-form-control" type="text" id="pengumuman-judul" name="judul" maxlength="180" placeholder="Masukkan judul pengumuman" required>
            <p class="staf-note pengumuman-field-error" data-error-for="judul" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="pengumuman-kategori">Kategori</label>
            <select class="staf-form-control" id="pengumuman-kategori" name="kategori" required>
                <option value="" selected disabled>Pilih kategori</option>
                @foreach (\App\Enums\KategoriPengumuman::cases() as $kategoriOption)
                    <option value="{{ $kategoriOption->value }}">{{ $kategoriOption->label() }}</option>
                @endforeach
            </select>
            <p class="staf-note pengumuman-field-error" data-error-for="kategori" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="pengumuman-tanggal">Tanggal Publikasi</label>
            <input class="staf-form-control" type="datetime-local" id="pengumuman-tanggal" name="tanggal_publikasi">
            <p class="staf-note pengumuman-field-error" data-error-for="tanggal_publikasi" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="pengumuman-status">Status</label>
            <select class="staf-form-control" id="pengumuman-status" name="status">
                <option value="DRAFT">Draft</option>
                <option value="AKTIF">Aktif</option>
                <option value="ARSIP">Arsip</option>
            </select>
            <p class="staf-note pengumuman-field-error" data-error-for="status" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="pengumuman-visibilitas">Visibilitas</label>
            <select class="staf-form-control" id="pengumuman-visibilitas" name="visibilitas">
                <option value="INTERNAL">Internal (khusus anggota)</option>
                <option value="PUBLIK">Publik</option>
            </select>
            <p class="staf-note pengumuman-field-error" data-error-for="visibilitas" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="pengumuman-foto">Gambar</label>
            <input class="staf-form-control" type="file" id="pengumuman-foto" name="gambar" accept="image/jpeg,image/png,image/webp">
            <img id="pengumuman-image-preview" alt="Gambar pengumuman saat ini" hidden style="margin-top:8px;max-width:220px;border-radius:8px;">
            <p class="staf-note pengumuman-field-error" data-error-for="gambar" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="pengumuman-isi">Isi pengumuman</label>
            <textarea class="staf-form-control admin-textarea" id="pengumuman-isi" name="isi" placeholder="Masukkan isi pengumuman" required></textarea>
            <p class="staf-note pengumuman-field-error" data-error-for="isi" hidden></p>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.admin.announcements') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="pengumuman-submit">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/pengumuman-management.js" defer></script>
@endsection
