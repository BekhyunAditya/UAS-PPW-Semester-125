@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Profil BEMP | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-profile" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Profil BEMP</h1><p>Beranda › Dashboard › Kelola Profil BEMP</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Kelola Profil BEMP</h2>
</div>
<p id="profil-bemp-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="profil-bemp-form" enctype="multipart/form-data">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="profil-nama">Nama Organisasi</label>
            <input class="staf-form-control" type="text" id="profil-nama" name="nama_organisasi" maxlength="150" placeholder="Masukkan nama organisasi" required>
            <p class="staf-note">Tampil di heading &amp; copyright footer situs dan dashboard.</p>
            <p class="staf-note profil-field-error" data-error-for="nama_organisasi" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="profil-email">Email</label>
            <input class="staf-form-control" type="email" id="profil-email" name="email" maxlength="191" placeholder="Masukkan email organisasi">
            <p class="staf-note profil-field-error" data-error-for="email" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="profil-alamat">Alamat</label>
            <input class="staf-form-control" type="text" id="profil-alamat" name="alamat" maxlength="255" placeholder="Masukkan alamat sekretariat">
            <p class="staf-note profil-field-error" data-error-for="alamat" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="profil-gambar">Gambar</label>
            <input class="staf-form-control" type="file" id="profil-gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
            <img id="profil-bemp-image-preview" alt="Gambar profil BEMP saat ini" hidden style="margin-top:8px;max-width:220px;border-radius:8px;">
            <p class="staf-note profil-field-error" data-error-for="gambar" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="profil-instagram">Instagram</label>
            <input class="staf-form-control" type="text" id="profil-instagram" name="instagram" maxlength="255" placeholder="URL Instagram">
            <p class="staf-note profil-field-error" data-error-for="instagram" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="profil-tiktok">TikTok</label>
            <input class="staf-form-control" type="text" id="profil-tiktok" name="tiktok" maxlength="255" placeholder="URL TikTok">
            <p class="staf-note profil-field-error" data-error-for="tiktok" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="profil-youtube">YouTube</label>
            <input class="staf-form-control" type="text" id="profil-youtube" name="youtube" maxlength="255" placeholder="URL YouTube">
            <p class="staf-note profil-field-error" data-error-for="youtube" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="profil-deskripsi">Deskripsi</label>
            <textarea class="staf-form-control admin-textarea" id="profil-deskripsi" name="deskripsi" placeholder="Masukkan deskripsi organisasi" required></textarea>
            <p class="staf-note profil-field-error" data-error-for="deskripsi" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="profil-visi">Visi</label>
            <textarea class="staf-form-control admin-textarea" id="profil-visi" name="visi" placeholder="Masukkan visi"></textarea>
            <p class="staf-note profil-field-error" data-error-for="visi" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="profil-misi">Misi</label>
            <textarea class="staf-form-control admin-textarea" id="profil-misi" name="misi" placeholder="Masukkan misi (satu baris per poin)"></textarea>
            <p class="staf-note profil-field-error" data-error-for="misi" hidden></p>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.staf.index') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="profil-bemp-submit">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/profil-bemp-management.js" defer></script>
@endsection
