@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | BEMP Ilmu Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css?v=2">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP" />
@endsection

@section('content')
<div class="staf-layout">
<x-frontend.dashboard-sidebar active="profile" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Profil Saya</h1><p>Beranda › Dashboard › Profil Saya</p></section>
<section class="staf-page-content">

<p id="profil-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-grid">
    <div class="staf-profile-card">
        <div class="staf-profile-avatar"></div>
        <strong id="profil-card-name">Memuat...</strong>
        <span id="profil-card-jabatan">-</span>
    </div>
    <div class="staf-profile-form">
        <form id="profil-form">
            <div class="staf-form-group">
                <label for="profil-nama">Nama</label>
                <input class="staf-form-control" id="profil-nama" name="name" type="text" maxlength="255" placeholder="Masukkan nama lengkap" required>
                <p class="staf-note profil-field-error" data-error-for="name" hidden></p>
            </div>
            <div class="staf-form-group"><label for="profil-nim">NIM</label><input class="staf-form-control" id="profil-nim" type="text" readonly></div>
            <div class="staf-form-group">
                <label for="profil-email">Email</label>
                <input class="staf-form-control" id="profil-email" name="email" type="email" maxlength="255" placeholder="Masukkan email" required>
                <p class="staf-note profil-field-error" data-error-for="email" hidden></p>
            </div>
            <div class="staf-form-group">
                <label for="profil-wa">No. WhatsApp</label>
                <input class="staf-form-control" id="profil-wa" name="no_whatsapp" type="text" maxlength="20" placeholder="Masukkan nomor WhatsApp">
                <p class="staf-note profil-field-error" data-error-for="no_whatsapp" hidden></p>
            </div>
            <div class="staf-form-group">
                <label for="profil-angkatan">Angkatan</label>
                <input class="staf-form-control" id="profil-angkatan" name="angkatan" type="number" min="1990" max="2100" placeholder="Contoh: 2024">
                <p class="staf-note profil-field-error" data-error-for="angkatan" hidden></p>
            </div>
            <div class="staf-form-group"><label for="profil-jabatan">Jabatan</label><input class="staf-form-control" id="profil-jabatan" type="text" readonly></div>
            <div class="staf-form-group"><label for="profil-divisi">Divisi</label><input class="staf-form-control" id="profil-divisi" type="text" readonly></div>
            <div class="staf-profile-actions">
                <a class="staf-outline-btn" href="{{ route('password.change') }}">Ubah Password</a>
                <button class="staf-primary-btn" type="submit" id="profil-submit">Simpan Profil</button>
            </div>
            <p class="staf-note">NIM, jabatan, dan divisi diatur oleh admin/sekretaris. Hubungi pengurus bila perlu perubahan.</p>
        </form>
    </div>
</div>

</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/profil-staf.js" defer></script>
@endsection
