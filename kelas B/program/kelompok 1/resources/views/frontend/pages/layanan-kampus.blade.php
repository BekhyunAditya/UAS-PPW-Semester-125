@extends('frontend.layouts.public')

@section('title', 'MATRA - Layanan Kampus')
@section('html-lang', 'in')

@push('head-scripts-after-styles')
<script src="https://kit.fontawesome.com/1c7d7a4d73.js"></script>
@endpush

@section('content')
<main>
    <div class="wadah">
        @include('frontend.components.breadcrumb', [
            'links' => [['label' => 'Beranda', 'url' => 'index.html']],
            'current' => 'Layanan Kampus',
        ])
        <h1 class="page-title">Pusat Informasi Layanan Kampus</h1>
        <p class="page-description">Pusat informasi lokasi, jam pelayanan, dan persyaratan. Pilih layanan untuk mempelajari ketentuannya.</p>
    </div>

    <div class="service-list">
        @foreach ([
            [
                'href' => 'layananAkademik.html',
                'image' => 'layanan-akademik.webp',
                'imageClass' => 'layanan-gambar-kiri',
                'category' => 'Akademik',
                'title' => 'Layanan Akademik',
                'description' => 'Informasi administrasi dan bantuan akademik untuk mahasiswa.',
                'location' => 'Sekretariat Rumpun Matematika',
            ],
            [
                'href' => 'layananFasilitas.html',
                'image' => 'informasi-laboratorium.webp',
                'imageClass' => 'layanan-gambar-tengah',
                'category' => 'Fasilitas',
                'title' => 'Informasi Laboratorium',
                'description' => 'Petunjuk akses dan penggunaan fasilitas laboratorium.',
                'location' => 'Gedung laboratorium FMIPA',
            ],
            [
                'href' => 'layananPeminjaman.html',
                'image' => 'bantuan-peminjaman-ruangan.webp',
                'imageClass' => 'layanan-gambar-kanan',
                'category' => 'Peminjaman',
                'title' => 'Bantuan Peminjaman Ruang',
                'description' => 'Bantuan mengajukan ruangan dan menangani bentrokan jadwal.',
                'location' => 'Pengelola fasilitas akademik',
            ],
        ] as $service)
            @include('frontend.components.service-card', $service)
        @endforeach
    </div>
</main>
@endsection
