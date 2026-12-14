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
<div class="staf-profile-form">
<form id="sesi-absensi-form">
    <div class="admin-form-grid">
        <div class="staf-form-group admin-form-full">
            <label for="sesi-rapat">Rapat</label>
            <select class="staf-form-control" id="sesi-rapat" name="rapat">
                <option value="" selected disabled>Pilih rapat</option>
            </select>
        </div>
        <div class="staf-form-group">
            <label for="sesi-tanggal">Tanggal</label>
            <input class="staf-form-control" type="date" id="sesi-tanggal" name="tanggal">
        </div>
        <div class="staf-form-group">
            <label for="sesi-jam-buka">Jam Buka</label>
            <input class="staf-form-control" type="time" id="sesi-jam-buka" name="jam_buka">
        </div>
        <div class="staf-form-group">
            <label for="sesi-jam-tutup">Jam Tutup</label>
            <input class="staf-form-control" type="time" id="sesi-jam-tutup" name="jam_tutup">
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.secretary.attendance') }}">Batal</a>
        <button class="staf-primary-btn" type="button">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection
