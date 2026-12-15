@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Rapat | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-meetings" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Kelola Rapat</h1><p>Beranda › Dashboard › Kelola Rapat</p></section>
<section class="staf-page-content">

<div class="staf-section-heading">
    <h2>Kelola Rapat</h2>
    <a class="staf-primary-btn" href="{{ route('dashboard.secretary.meeting-form') }}">+ Buat Rapat</a>
</div>
<p id="rapat-list-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-toolbar">
    <div class="staf-filters">
        <button class="staf-chip active" type="button" data-status-filter="">Semua</button>
        <button class="staf-chip" type="button" data-status-filter="TERJADWAL">Terjadwal</button>
        <button class="staf-chip" type="button" data-status-filter="BERLANGSUNG">Berlangsung</button>
        <button class="staf-chip" type="button" data-status-filter="SELESAI">Selesai</button>
        <button class="staf-chip" type="button" data-status-filter="DIBATALKAN">Dibatalkan</button>
    </div>
    <input class="staf-search" id="rapat-month" type="month" aria-label="Pilih bulan rapat">
    <input class="staf-search" id="rapat-search" type="search" placeholder="Cari agenda atau tempat..." aria-label="Cari rapat">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Agenda</th><th>Tanggal &amp; Jam</th><th>Tempat</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody id="rapat-list" data-form-url="{{ route('dashboard.secretary.meeting-form') }}" data-session-url="{{ route('dashboard.secretary.attendance-form') }}" data-recap-url="{{ route('dashboard.secretary.attendance') }}"><tr><td colspan="5">Memuat rapat...</td></tr></tbody></table></div>

</section>
</main>
</div>

<dialog id="close-session-dialog" class="account-dialog">
    <form id="close-session-form" class="account-form">
        <h2>Tutup Sesi Absensi</h2>
        <p id="close-session-text"></p>
        <p id="close-session-message" class="account-message" role="status" aria-live="polite" hidden></p>
        <div class="account-form-actions">
            <button class="staf-outline-btn" type="button" data-close-dialog>Batal</button>
            <button class="staf-primary-btn" type="submit" id="close-session-submit">Ya, Tutup Sesi</button>
        </div>
    </form>
</dialog>
@endsection

@section('scripts')
<script src="/frontend/assets/js/rapat-management.js" defer></script>
@endsection
