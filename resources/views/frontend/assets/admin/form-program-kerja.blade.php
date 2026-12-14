@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Program Kerja | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-programs" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Program Kerja</h1><p>Beranda › Dashboard › Kelola Program Kerja › <span id="proker-form-jejak">Tambah Program</span></p></section>
<section class="staf-page-content">
@if (auth()->user()?->role === 'ADMIN' && auth()->user()->status === 'AKTIF')
<div class="staf-section-heading">
    <h2 id="proker-form-judul">Tambah Program Kerja</h2>
</div>
<div class="staf-profile-form">
<form id="program-kerja-form" method="post" enctype="multipart/form-data" data-list-url="{{ route('dashboard.admin.programs') }}">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="program-nama">Judul Program</label>
            <input class="staf-form-control" type="text" id="program-nama" name="judul" maxlength="180" aria-describedby="proker-error-judul" required>
            <p id="proker-error-judul" data-error-for="judul" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="program-kategori">Kategori</label>
            <select class="staf-form-control" id="program-kategori" name="kategori" aria-describedby="proker-error-kategori" required>
                <option value="" selected disabled>Pilih kategori</option>
                <option value="AKADEMIK">Akademik</option>
                <option value="SOSIAL">Sosial</option>
                <option value="KREATIF">Kreatif</option>
            </select>
            <p id="proker-error-kategori" data-error-for="kategori" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="program-status">Status</label>
            <select class="staf-form-control" id="program-status" name="status" aria-describedby="proker-error-status" required>
                <option value="DRAFT">Draft</option>
                <option value="AKTIF">Aktif</option>
                <option value="ARSIP">Arsip</option>
            </select>
            <p id="proker-error-status" data-error-for="status" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="program-tanggal">Tanggal Pelaksanaan</label>
            <input class="staf-form-control" type="date" id="program-tanggal" name="tanggal_pelaksanaan" aria-describedby="proker-error-tanggal">
            <p id="proker-error-tanggal" data-error-for="tanggal_pelaksanaan" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="program-foto">Gambar</label>
            <input class="staf-form-control" type="file" id="program-foto" name="gambar" accept="image/jpeg,image/png" aria-describedby="proker-gambar-petunjuk proker-error-gambar">
            <p id="proker-gambar-petunjuk">JPG atau PNG, maksimal 2 MB.</p>
            <p id="proker-error-gambar" data-error-for="gambar" hidden></p>
            <img id="proker-gambar-saat-ini" class="admin-foto" alt="Gambar program saat ini" hidden>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="program-ringkasan">Ringkasan</label>
            <input class="staf-form-control" type="text" id="program-ringkasan" name="ringkasan" maxlength="255" aria-describedby="proker-error-ringkasan">
            <p id="proker-error-ringkasan" data-error-for="ringkasan" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="program-deskripsi">Deskripsi</label>
            <textarea class="staf-form-control admin-textarea" id="program-deskripsi" name="deskripsi" aria-describedby="proker-error-deskripsi" required></textarea>
            <p id="proker-error-deskripsi" data-error-for="deskripsi" hidden></p>
        </div>
    </div>
    <p id="proker-form-pesan" role="status"></p>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.admin.programs') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" disabled>Simpan</button>
    </div>
</form>
</div>
@else
    <p>Pengelolaan program kerja hanya tersedia untuk admin aktif.</p>
@endif
</section>
</main>
</div>
@endsection

@section('scripts')
    <script src="/frontend/assets/js/proker-form.js" defer></script>
@endsection
