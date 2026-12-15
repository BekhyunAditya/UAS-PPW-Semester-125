@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Open Recruitment &amp; Pendaftar | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-recruitment" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Open Recruitment &amp; Pendaftar</h1><p>Beranda › Dashboard › Kelola Open Recruitment &amp; Pendaftar</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Open Recruitment</h2>
</div>
<p id="applicant-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-section-heading">
    <h2>Periode Open Recruitment</h2>
    <a class="staf-primary-btn" href="{{ route('dashboard.admin.recruitment-form') }}">+ Buat Periode</a>
</div>
<div class="staf-table-wrap period-table-wrap">
<table class="staf-table">
<thead><tr><th>Periode</th><th>Tanggal Buka</th><th>Tanggal Tutup</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody id="period-list" data-form-url="{{ route('dashboard.admin.recruitment-form') }}"><tr><td colspan="5">Memuat periode...</td></tr></tbody></table></div>
<div class="staf-section-heading">
    <h2>Ringkasan Pendaftar</h2>
</div>
<div class="staf-summary-grid">
    <div class="staf-summary-card"><p>Total Pendaftar</p><h2 id="applicant-summary-total">0</h2></div>
    <div class="staf-summary-card"><p>Lolos Berkas</p><h2 id="applicant-summary-seleksi">0</h2></div>
    <div class="staf-summary-card"><p>Wawancara</p><h2 id="applicant-summary-wawancara">0</h2></div>
</div>
<div class="staf-toolbar">
    <label class="account-filter">
        <span>Filter status</span>
        <select id="applicant-status-filter">
            <option value="">Semua status</option>
            <option value="MENDAFTAR">Mendaftar</option>
            <option value="SELEKSI_BERKAS">Seleksi Berkas</option>
            <option value="WAWANCARA">Wawancara</option>
            <option value="LOLOS">Lolos</option>
            <option value="DITOLAK">Ditolak</option>
        </select>
    </label>
    <label class="account-filter">
        <span>Filter periode</span>
        <select id="applicant-period-filter">
            <option value="">Semua periode</option>
        </select>
    </label>
    <label class="account-filter">
        <span>Filter divisi</span>
        <select id="applicant-division-filter">
            <option value="">Semua divisi</option>
        </select>
    </label>
    <input class="staf-search" id="applicant-search" type="search" placeholder="Cari nama atau NIM..." aria-label="Cari pendaftar">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Nama</th><th>NIM</th><th>Divisi 1</th><th>Divisi 2</th><th>Status</th><th>Detail</th></tr></thead>
<tbody id="applicant-list"><tr><td colspan="6">Memuat pendaftar...</td></tr></tbody></table></div>
</section>
</main>
</div>

<dialog id="applicant-detail-dialog" class="account-dialog">
    <form id="applicant-detail-form" class="account-form">
        <h2 id="applicant-detail-title">Detail Pendaftar</h2>
        <dl class="applicant-detail-list">
            <dt>NIM</dt><dd data-field="nim"></dd>
            <dt>Email</dt><dd data-field="email"></dd>
            <dt>WhatsApp</dt><dd data-field="no_whatsapp"></dd>
            <dt>Angkatan</dt><dd data-field="angkatan"></dd>
            <dt>Divisi 1</dt><dd data-field="divisi_1"></dd>
            <dt>Divisi 2</dt><dd data-field="divisi_2"></dd>
            <dt>Alasan</dt><dd data-field="alasan"></dd>
            <dt>CV</dt><dd data-field="berkas_cv"></dd>
            <dt>KRS</dt><dd data-field="berkas_krs"></dd>
            <dt>Akun Staf</dt><dd data-field="akun"></dd>
        </dl>
        <label>Status
            <select name="status" required>
                <option value="MENDAFTAR">Mendaftar</option>
                <option value="SELEKSI_BERKAS">Seleksi Berkas</option>
                <option value="WAWANCARA">Wawancara</option>
                <option value="LOLOS">Lolos</option>
                <option value="DITOLAK">Ditolak</option>
            </select>
        </label>
        <label>Divisi diterima
            <select name="id_divisi_diterima">
                <option value="">Belum ditentukan</option>
            </select>
        </label>
        <label>Catatan seleksi
            <textarea name="catatan_seleksi" rows="3" maxlength="2000"></textarea>
        </label>
        <div id="applicant-account-action" hidden>
            <button class="staf-primary-btn" type="button" id="create-staff-account-button">Buat Akun Staf</button>
        </div>
        <div class="account-form-actions">
            <button class="staf-outline-btn" type="button" data-close-dialog>Batal</button>
            <button class="staf-primary-btn" type="submit">Simpan perubahan</button>
        </div>
    </form>
</dialog>

<dialog id="staff-account-success-dialog" class="account-dialog">
    <div class="account-form">
        <h2>Akun Staf Berhasil Dibuat</h2>
        <p id="staff-account-success-text"></p>
        <div class="account-form-actions">
            <button class="staf-primary-btn" type="button" id="staff-account-success-close">Mengerti</button>
        </div>
    </div>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/recruitment-admin.js" defer></script>
@endsection
