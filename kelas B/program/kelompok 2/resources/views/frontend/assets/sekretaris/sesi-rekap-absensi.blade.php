@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesi &amp; Rekap Absensi | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="attendance" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Sesi &amp; Rekap Absensi</h1><p>Beranda › Dashboard › Sesi &amp; Rekap Absensi</p></section>
<section class="staf-page-content">

<p id="absensi-message" class="account-message" role="status" aria-live="polite" hidden></p>
<p id="absensi-empty" class="staf-note">Pilih rapat dari halaman <a href="{{ route('dashboard.secretary.meetings') }}">Kelola Rapat</a> untuk melihat rekapnya.</p>

<section class="absensi-detail-section" id="absensi-detail" hidden>
    <div class="staf-section-heading">
        <h2 id="absensi-detail-title">Detail Rekap</h2>
    </div>
    <p class="staf-note" id="absensi-summary"></p>

    <div class="staf-table-wrap">
    <table class="staf-table">
    <thead><tr><th>Anggota</th><th>Status</th><th>Waktu Absen</th><th>Keterangan</th><th>Ubah Manual</th></tr></thead>
    <tbody id="absensi-rows"><tr><td colspan="5">Belum memilih rapat.</td></tr></tbody></table></div>

    <div class="staf-section-heading">
        <h2>Belum Mengisi</h2>
    </div>
    <div class="staf-table-wrap">
    <table class="staf-table">
    <thead><tr><th>Anggota</th><th>Tandai Manual</th></tr></thead>
    <tbody id="absensi-belum-rows"><tr><td colspan="2">Belum memilih rapat.</td></tr></tbody></table></div>
</section>

</section>
</main>
</div>

<dialog id="absensi-manual-dialog" class="account-dialog">
    <form id="absensi-manual-form" class="account-form">
        <h2>Konfirmasi Tandai Manual</h2>
        <dl class="applicant-detail-list">
            <dt>Anggota</dt><dd data-field="nama"></dd>
            <dt>Status</dt><dd data-field="status"></dd>
            <dt>Keterangan</dt><dd data-field="keterangan"></dd>
        </dl>
        <p id="absensi-manual-message" class="account-message" role="status" aria-live="polite" hidden></p>
        <div class="account-form-actions">
            <button class="staf-outline-btn" type="button" data-close-dialog>Batal</button>
            <button class="staf-primary-btn" type="submit" id="absensi-manual-submit">Ya, Tandai</button>
        </div>
    </form>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/absensi-management.js" defer></script>
@endsection
