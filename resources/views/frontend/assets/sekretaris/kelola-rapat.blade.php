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
    <input class="staf-search" id="rapat-month" type="month" aria-label="Pilih bulan rapat">
    <input class="staf-search" id="rapat-search" type="search" placeholder="Cari agenda atau tempat..." aria-label="Cari rapat">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Agenda</th><th>Tanggal &amp; Jam</th><th>Tempat</th><th>Aksi (Edit/Hapus)</th></tr></thead>
<tbody id="rapat-list" data-form-url="{{ route('dashboard.secretary.meeting-form') }}"><tr><td colspan="4">Memuat rapat...</td></tr></tbody></table></div>

</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/rapat-management.js" defer></script>
@endsection
