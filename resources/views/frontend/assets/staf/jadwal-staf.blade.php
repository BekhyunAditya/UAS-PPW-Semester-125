@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal & Riwayat Rapat | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="meetings" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Jadwal &amp; Riwayat Rapat</h1><p>Beranda › Dashboard › Jadwal &amp; Riwayat Rapat</p></section>
<section class="staf-page-content">

<div class="staf-section-heading"><h2>Jadwal &amp; Riwayat Rapat</h2></div>
<p id="jadwal-message" class="account-message" role="status" aria-live="polite" hidden></p>

<form id="absensi-form" class="absensi-inline-form">
    <div class="staf-form-group">
        <label for="absensi-kode">Kode Absensi Rapat</label>
        <input class="staf-form-control" type="text" id="absensi-kode" name="kode_absensi" maxlength="6" placeholder="ABC123" autocomplete="off" required>
    </div>
    <button class="staf-primary-btn" type="submit" id="absensi-submit">Isi Absensi</button>
</form>

<div class="staf-toolbar">
    <div class="staf-filters">
        <button class="staf-chip active" type="button" data-jadwal-filter="mendatang">Mendatang</button>
        <button class="staf-chip" type="button" data-jadwal-filter="riwayat">Riwayat</button>
        <button class="staf-chip" type="button" data-jadwal-filter="semua">Semua</button>
    </div>
    <input class="staf-search" id="jadwal-month" type="month" aria-label="Pilih bulan rapat">
    <input class="staf-search" id="jadwal-search" type="search" placeholder="Cari agenda atau tempat..." aria-label="Cari rapat">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Agenda</th><th>Tanggal</th><th>Tempat</th><th>Status</th></tr></thead>
<tbody id="jadwal-list"><tr><td colspan="4">Memuat rapat...</td></tr></tbody></table></div>

</section>
</main>
</div>

<dialog id="absensi-result-dialog" class="account-dialog">
    <div class="account-form">
        <h2 id="absensi-result-title">Absensi Berhasil</h2>
        <p id="absensi-result-text"></p>
        <div class="account-form-actions">
            <button class="staf-primary-btn" type="button" id="absensi-result-close">Mengerti</button>
        </div>
    </div>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/absensi-management.js" defer></script>
@endsection
