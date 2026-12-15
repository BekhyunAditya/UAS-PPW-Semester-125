@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Kritik &amp; Saran | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="feedback" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Lihat Kritik &amp; Saran</h1><p>Beranda › Dashboard › Lihat Kritik &amp; Saran</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Kritik &amp; Saran</h2>
</div>
<div id="aduan-panel">
<p id="aduan-admin-info" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-toolbar">
    <div class="staf-filters" id="aduan-kategori">
        <button class="staf-chip active" type="button" data-kategori="" aria-pressed="true">Semua</button>
        <button class="staf-chip" type="button" data-kategori="KRITIK" aria-pressed="false">Kritik</button>
        <button class="staf-chip" type="button" data-kategori="SARAN" aria-pressed="false">Saran</button>
        <button class="staf-chip" type="button" data-kategori="MASUKAN" aria-pressed="false">Masukan</button>
        <button class="staf-chip" type="button" data-kategori="LAINNYA" aria-pressed="false">Lainnya</button>
    </div>
    <label class="account-filter">
        <span>Status</span>
        <select id="aduan-status-filter">
            <option value="">Semua status</option>
            <option value="masuk">Masuk</option>
            <option value="diproses">Diproses</option>
            <option value="selesai">Selesai</option>
        </select>
    </label>
    <input class="staf-search" id="aduan-search" type="search" placeholder="Cari nama atau pesan..." aria-label="Cari aduan">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Tanggal</th><th>Kategori</th><th>Nama</th><th>Pesan</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody id="aduan-rows"><tr><td colspan="6">Memuat aduan...</td></tr></tbody></table></div>
</div>
</section>
</main>
</div>

<dialog id="aduan-editor" class="account-dialog">
    <form id="aduan-editor-form" class="account-form">
        <h2>Tanggapi Aduan</h2>
        <dl class="applicant-detail-list">
            <dt>Pengirim</dt><dd data-field="nama"></dd>
            <dt>Kategori</dt><dd data-field="kategori"></dd>
            <dt>Pesan</dt><dd data-field="pesan"></dd>
        </dl>
        <label>Status
            <select name="status" required>
                <option value="masuk">Masuk</option>
                <option value="diproses">Diproses</option>
                <option value="selesai">Selesai</option>
            </select>
        </label>
        <label>Tanggapan
            <textarea name="tanggapan" rows="4" maxlength="65535" placeholder="Tulis tanggapan (opsional)"></textarea>
        </label>
        <p id="aduan-editor-info" class="account-message" role="status" aria-live="polite" hidden></p>
        <div class="account-form-actions">
            <button class="staf-outline-btn" type="button" id="aduan-editor-cancel">Batal</button>
            <button class="staf-primary-btn" type="submit">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="aduan-admin-result-dialog" class="account-dialog">
    <div class="account-form">
        <h2 id="aduan-admin-result-title">Aduan Berhasil Diperbarui</h2>
        <p id="aduan-admin-result-text">Aduan berhasil diperbarui.</p>
        <div class="account-form-actions">
            <button class="staf-primary-btn" type="button" id="aduan-admin-result-close">Mengerti</button>
        </div>
    </div>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/aduan-admin.js" defer></script>
@endsection
