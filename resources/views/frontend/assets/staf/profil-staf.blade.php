@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | BEMP Ilmu Komputer</title>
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
<x-frontend.dashboard-sidebar active="profile" />
<main class="staf-workspace">
<section class="staf-page-heading"><h1>Profil Saya</h1><p>Beranda › Dashboard › Profil Saya</p></section>
<section class="staf-page-content">

<div class="staf-profile-toolbar"><a class="staf-primary-btn" href="#">Edit Profil</a></div>
<div class="staf-profile-grid">
    <div class="staf-profile-card">
        <div class="staf-profile-avatar"></div>
        <strong>Naufal Hakim</strong>
        <span>Staf BEMP</span>
    </div>
    <div class="staf-profile-form">
        <form>
            <div class="staf-form-group"><label for="nama">Nama</label><input class="staf-form-control" id="nama" type="text" value="Naufal Hakim"></div>
            <div class="staf-form-group"><label for="nim">NIM</label><input class="staf-form-control" id="nim" type="text" value="1313624045" readonly></div>
            <div class="staf-form-group"><label for="email">Email / WhatsApp</label><input class="staf-form-control" id="email" type="text" value="naufal@mhs.unj.ac.id"></div>
            <div class="staf-profile-actions"><a class="staf-outline-btn" href="#">Ubah Password</a></div>
            <p class="staf-note">Informasi profil dapat diperbarui melalui fitur Edit Profil setelah dihubungkan dengan sistem.</p>
        </form>
    </div>
</div>

</section>
</main>
</div>
@endsection
