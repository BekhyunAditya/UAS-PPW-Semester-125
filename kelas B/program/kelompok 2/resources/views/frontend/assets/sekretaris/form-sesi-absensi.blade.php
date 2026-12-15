@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buka Sesi Absensi | BEMP Ilmu Komputer</title>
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
<section class="staf-page-heading"><h1>Sesi &amp; Rekap Absensi</h1><p>Beranda › Dashboard › Sesi &amp; Rekap Absensi › Buka Sesi</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2>Buka Sesi Absensi</h2>
</div>
<p id="sesi-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="sesi-form">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="sesi-month">Bulan Rapat</label>
            <input class="staf-form-control" type="month" id="sesi-month" name="bulan">
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="sesi-rapat">Rapat</label>
            <select class="staf-form-control" id="sesi-rapat" name="rapat" required>
                <option value="" selected disabled>Pilih rapat terjadwal</option>
            </select>
        </div>
    </div>
    <p class="staf-note">Kode absensi dibuat otomatis dan hanya ditampilkan sekali setelah sesi dibuka. Bagikan kode tersebut kepada anggota yang hadir.</p>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.secretary.attendance') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="sesi-submit">Buka Sesi</button>
    </div>
</form>
</div>
</section>
</main>
</div>

<div class="absensi-code-modal" id="sesi-code-modal" aria-hidden="true">
    <div class="absensi-code-modal-content" role="dialog" aria-modal="true" aria-labelledby="sesi-code-title">
        <h2 id="sesi-code-title">Kode Absensi</h2>
        <p>Bagikan kode ini kepada anggota. Kode tidak dapat dilihat kembali setelah modal ditutup.</p>
        <span class="absensi-code-value" id="sesi-code-value"></span>
        <p id="sesi-code-message" class="account-message" role="status" aria-live="polite" hidden></p>
        <div class="admin-form-actions">
            <button class="staf-outline-btn" type="button" id="sesi-code-copy">Salin Kode</button>
            <button class="staf-primary-btn" type="button" id="sesi-code-close">Tutup</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/absensi-management.js" defer></script>
@endsection
