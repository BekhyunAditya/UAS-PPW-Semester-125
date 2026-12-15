@extends('frontend.layouts.public')

@section('title', 'MATRA - Layanan Fasilitas')
@section('html-lang', 'in')

@section('content')
    @include('frontend.components.service-detail', [
        'title' => 'Layanan Fasilitas',
        'description' => 'Periksa jam layanan dan persyaratan penggunaan fasilitas untuk keperluan Anda.',
        'image' => 'informasi-laboratorium.webp',
        'imageClass' => 'kiri-fasilitas-gambar',
        'fields' => [
            ['class' => 'isi-kanan-akademik-atas', 'label' => 'Lokasi', 'value' => 'Gedung laboratorium FMIPA'],
            ['class' => 'isi-kanan-akademik-tengah', 'label' => 'Jam Pelayanan', 'value' => 'Mengikuti jadwal pengelola'],
            ['class' => 'isi-kanan-akademik-bawah', 'label' => 'Kontak publik', 'value' => 'Hubungi pengelola laboratorium'],
        ],
        'requirements' => [
            'Periksa jadwal dan aturan fasilitas',
            'Koordinasi melalui pengelola',
        ],
    ])
@endsection
