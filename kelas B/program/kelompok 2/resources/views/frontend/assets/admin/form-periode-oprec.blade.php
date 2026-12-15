@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Periode Open Recruitment | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="manage-recruitment" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1 id="periode-form-title">Buat Periode</h1><p>Beranda › Dashboard › Kelola Open Recruitment › Form Periode</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2 id="periode-form-heading">Buat Periode</h2>
</div>
<p id="periode-form-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="periode-form"
    data-list-url="{{ route('dashboard.admin.recruitment') }}"
    data-form-url="{{ route('dashboard.admin.recruitment-form') }}">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="period-name">Nama Periode</label>
            <input class="staf-form-control" type="text" id="period-name" name="nama_periode" maxlength="120" placeholder="Masukkan nama periode" required>
            <p class="staf-note periode-field-error" data-error-for="nama_periode" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="period-status">Status</label>
            <select class="staf-form-control" id="period-status" name="status">
                <option value="DRAFT">Draft</option>
                <option value="DIBUKA">Dibuka</option>
                <option value="DITUTUP">Ditutup</option>
            </select>
            <p class="staf-note periode-field-error" data-error-for="status" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="period-open-date">Tanggal Buka</label>
            <input class="staf-form-control" type="datetime-local" id="period-open-date" name="tanggal_buka" required>
            <p class="staf-note periode-field-error" data-error-for="tanggal_buka" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="period-close-date">Tanggal Tutup</label>
            <input class="staf-form-control" type="datetime-local" id="period-close-date" name="tanggal_tutup" required>
            <p class="staf-note periode-field-error" data-error-for="tanggal_tutup" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="period-requirements">Persyaratan</label>
            <textarea class="staf-form-control admin-textarea" id="period-requirements" name="persyaratan" rows="3" maxlength="5000" placeholder="Masukkan persyaratan (opsional)"></textarea>
            <p class="staf-note periode-field-error" data-error-for="persyaratan" hidden></p>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.admin.recruitment') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="periode-submit">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/recruitment-admin.js" defer></script>
@endsection
