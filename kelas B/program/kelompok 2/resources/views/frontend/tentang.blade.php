@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tentang BEMP | BEMP Ilmu Komputer</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- CSS Utama -->
    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')

@endsection

@section('header')
<x-frontend.public-header active-page="about" login-href="/login" />
@endsection

@section('content')
@php
    $profilBemp = null;

    try {
        $profilBemp = \App\Models\ProfilBemp::query()->first();
    } catch (\Throwable) {
        $profilBemp = null;
    }

    $tentangGambarUrl = '/frontend/assets/gedung-kampus.jpg';

    if ($profilBemp?->gambar) {
        $tentangGambarUrl = str_starts_with($profilBemp->gambar, 'http://') || str_starts_with($profilBemp->gambar, 'https://')
            ? $profilBemp->gambar
            : \Illuminate\Support\Facades\Storage::disk('public')->url($profilBemp->gambar);
    }

    $strukturItems = collect();

    try {
        $strukturItems = \App\Models\Struktur::query()->get()
            ->filter(fn ($item) => in_array($item->jabatan, \App\Enums\JabatanStruktur::publik(), true))
            ->sortBy(fn ($item) => [$item->jabatan->hierarki(), $item->urutan, $item->nama])
            ->values();
    } catch (\Throwable) {
        $strukturItems = collect();
    }
@endphp
<!-- ================= HEADER ================= -->




    <!-- ================= BANNER TENTANG BEMP ================= -->

    <section class="page-banner">

        <h1>Tentang BEMP</h1>

        <div class="breadcrumb">
            <a href="/">Beranda</a>
            &nbsp; › &nbsp;
            Tentang BEMP
        </div>

    </section>


    <!-- ================= MENGENAL BEMP ================= -->

    <section class="about-section">

        <div class="about-container">

            <!-- FOTO GEDUNG -->

            <div class="about-image">

                <img id="tentang-image" src="{{ $tentangGambarUrl }}"
                    alt="Foto Gedung dan Kampus Universitas Negeri Jakarta">

            </div>


            <!-- DESKRIPSI BEMP -->

            <div class="about-content">

                <h2>Mengenal BEMP</h2>

                <p id="tentang-deskripsi">{{ $profilBemp?->deskripsi ?: 'BEMP adalah Badan Eksekutif Mahasiswa Program Studi Ilmu Komputer UNJ yang berperan sebagai pengurus kemahasiswaan, penghubung antara mahasiswa dan pihak kampus, serta wadah untuk menyalurkan aspirasi dan kontribusi nyata di lingkungan kampus.' }}</p>

            </div>

        </div>

    </section>


    <!-- ================= VISI DAN MISI ================= -->

    <section class="vision-mission-section">

        <div class="vision-mission-container">


            <!-- VISI -->

            <div class="vision-card">

                <div class="vision-title">

                    <span class="vision-icon">V</span>

                    <h3>Visi</h3>

                </div>

                <p id="tentang-visi">{{ $profilBemp?->visi ?: 'Menjadi organisasi mahasiswa yang progresif dan berdampak positif bagi kampus.' }}</p>

            </div>


            <!-- MISI -->

            <div class="mission-card">

                <div class="mission-title">

                    <span class="mission-icon">M</span>

                    <h3>Misi</h3>

                </div>

                <p id="tentang-misi" style="white-space: pre-wrap;">{{ $profilBemp?->misi ?: 'Mengembangkan potensi mahasiswa, membangun kolaborasi, dan menyalurkan aspirasi untuk kampus.' }}</p>

            </div>

        </div>

    </section>


    <!-- ================= STRUKTUR ORGANISASI ================= -->

    <section class="organization-section">

        <div class="organization-heading">

            <h2>Struktur Organisasi</h2>

        </div>


        <div class="organization-container">

            @forelse ($strukturItems as $item)
                <div class="organization-card">

                    <div class="organization-photo">
                        @if ($item->foto)
                            <img src="{{ str_starts_with($item->foto, 'http://') || str_starts_with($item->foto, 'https://') ? $item->foto : \Illuminate\Support\Facades\Storage::disk('public')->url($item->foto) }}"
                                alt="{{ $item->nama }}">
                        @else
                            <span style="display:flex;height:100%;align-items:center;justify-content:center;font-size:42px;font-weight:700;color:#006b68;">{{ collect(explode(' ', trim($item->nama)))->take(2)->map(fn ($word) => strtoupper(substr($word, 0, 1)))->implode('') }}</span>
                        @endif
                    </div>

                    <h3>{{ $item->nama }}</h3>

                    <p>{{ $item->jabatan?->value ?? $item->jabatan }}</p>

                </div>
            @empty
                <p>Struktur organisasi belum tersedia.</p>
            @endforelse

        </div>

    </section>


    <!-- ================= FOOTER ================= -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection
