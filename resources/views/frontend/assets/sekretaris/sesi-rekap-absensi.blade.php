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
<section class="staf-page-heading"><h1>Sesi & Rekap Absensi</h1><p>Beranda › Dashboard › Sesi &amp; Rekap Absensi</p></section>
<section class="staf-page-content">

<div class="staf-section-heading">
    <h2>Sesi &amp; Rekap Absensi</h2>
    <a class="staf-primary-btn" href="{{ route('dashboard.secretary.attendance-form') }}">+ Buka Sesi Absensi</a>
</div>
<div class="staf-toolbar">
    <div class="staf-filters">
        <a class="staf-chip active" href="#">Sesi Aktif</a>
        <a class="staf-chip" href="#">Rekap</a>
    </div>
    <input class="staf-search" type="search" placeholder="Cari..." aria-label="Cari rapat">
</div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Rapat</th><th>Hadir</th><th>Izin</th><th>Alpa</th></tr></thead>
<tbody>
<tr><td>Rapat Evaluasi Proker</td><td>30</td><td>4</td><td>2</td></tr>
<tr><td>Rapat Pleno</td><td>28</td><td>5</td><td>3</td></tr>
<tr><td>Rapat Danus</td><td>33</td><td>2</td><td>1</td></tr>
<tr><td>Rapat Humas</td><td>31</td><td>3</td><td>2</td></tr>
<tr><td>Rapat Pleno</td><td>29</td><td>4</td><td>3</td></tr>
</tbody></table></div>
</section>
</main>
</div>
@endsection
