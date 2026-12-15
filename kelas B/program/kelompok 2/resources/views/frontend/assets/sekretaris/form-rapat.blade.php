@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Rapat | BEMP Ilmu Komputer</title>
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
<section class="staf-page-heading"><h1 id="rapat-form-title">Buat Rapat</h1><p>Beranda › Dashboard › Kelola Rapat › Form Rapat</p></section>
<section class="staf-page-content">
<div class="staf-section-heading">
    <h2 id="rapat-form-heading">Buat Rapat</h2>
</div>
<p id="rapat-form-message" class="account-message" role="status" aria-live="polite" hidden></p>
<div class="staf-profile-form">
<form id="rapat-form"
    data-list-url="{{ route('dashboard.secretary.meetings') }}"
    data-form-url="{{ route('dashboard.secretary.meeting-form') }}">
    <div class="admin-form-grid">
        <div class="staf-form-group">
            <label for="rapat-agenda">Agenda</label>
            <input class="staf-form-control" type="text" id="rapat-agenda" name="agenda" maxlength="160" placeholder="Masukkan agenda rapat" required>
            <p class="staf-note rapat-field-error" data-error-for="agenda" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="rapat-lokasi">Tempat</label>
            <input class="staf-form-control" type="text" id="rapat-lokasi" name="lokasi" maxlength="160" placeholder="Masukkan tempat" required>
            <p class="staf-note rapat-field-error" data-error-for="lokasi" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="rapat-tanggal">Tanggal</label>
            <input class="staf-form-control" type="date" id="rapat-tanggal" name="tanggal" min="{{ now()->toDateString() }}" required>
            <p class="staf-note rapat-field-error" data-error-for="mulai" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="rapat-divisi">Divisi (opsional)</label>
            <select class="staf-form-control" id="rapat-divisi" name="id_divisi">
                <option value="">Tanpa divisi</option>
            </select>
            <p class="staf-note rapat-field-error" data-error-for="id_divisi" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="rapat-jam-mulai">Jam Mulai (WIB)</label>
            <input class="staf-form-control" type="time" id="rapat-jam-mulai" name="jam_mulai" required>
            <p class="staf-note rapat-field-error" data-error-for="jam_mulai" hidden></p>
        </div>
        <div class="staf-form-group">
            <label for="rapat-jam-selesai">Jam Selesai (WIB)</label>
            <input class="staf-form-control" type="time" id="rapat-jam-selesai" name="jam_selesai" required>
            <p class="staf-note rapat-field-error" data-error-for="selesai" hidden></p>
        </div>
        <div class="staf-form-group admin-form-full">
            <label for="rapat-deskripsi">Catatan</label>
            <textarea class="staf-form-control admin-textarea" id="rapat-deskripsi" name="deskripsi" placeholder="Masukkan catatan (opsional)"></textarea>
            <p class="staf-note rapat-field-error" data-error-for="deskripsi" hidden></p>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="staf-outline-btn" href="{{ route('dashboard.secretary.meetings') }}">Batal</a>
        <button class="staf-primary-btn" type="submit" id="rapat-submit">Simpan</button>
    </div>
</form>
</div>
</section>
</main>
</div>
@endsection

@section('scripts')
<script src="/frontend/assets/js/rapat-management.js" defer></script>
@endsection
