@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="finance" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Laporan Keuangan</h1><p>Beranda › Dashboard › Laporan Keuangan</p></section>
<section class="staf-page-content">

<div class="staf-money-grid">
    <div class="staf-money-card"><p>Pemasukan</p><h3>Rp 31.500.000</h3></div>
    <div class="staf-money-card"><p>Pengeluaran</p><h3>Rp 5.500.000</h3></div>
    <div class="staf-money-card"><p>Saldo Kas</p><h3>Rp 26.000.000</h3></div>
</div>
<div class="staf-section-heading"><h2>Riwayat Kas</h2></div>
<div class="staf-table-wrap">
<table class="staf-table">
<thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Nominal</th></tr></thead>
<tbody>
<tr><td>15 Jun 2026</td><td>Open Recruitment</td><td>Penjualan Danus</td><td>Rp 450.000</td></tr>
<tr><td>10 Jun 2026</td><td>Rapat</td><td>Kas bulanan</td><td>Rp 1.200.000</td></tr>
<tr><td>5 Jun 2026</td><td>Kegiatan</td><td>Konsumsi rapat</td><td>Rp 275.000</td></tr>
<tr><td>1 Jun 2026</td><td>Akademik</td><td>Sponsor</td><td>Rp 800.000</td></tr>
<tr><td>28 Mei 2026</td><td>Sosial</td><td>Cetak banner</td><td>Rp 150.000</td></tr>
</tbody></table></div>

</section>
</main>
</div>

<script src="/frontend/assets/js/kas-management.js" defer></script>
@endsection
