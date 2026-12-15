@extends('frontend.layouts.public')

@section('title', 'MATRA - Layanan Peminjaman')
@section('html-lang', 'in')

@section('content')
    @include('frontend.components.service-detail', [
        'title' => 'Layanan Peminjaman',
        'description' => 'Periksa jam layanan dan persyaratan peminjaman ruang untuk keperluan Anda.',
        'image' => 'bantuan-peminjaman-ruangan.webp',
        'imageClass' => 'kiri-peminjaman-gambar',
        'fields' => [
            ['class' => 'isi-kanan-peminjaman-atas', 'label' => 'Lokasi', 'value' => 'Pengelola fasilitas akademik'],
            ['class' => 'isi-kanan-peminjaman-tengah', 'label' => 'Jam Pelayanan', 'value' => 'Mengikuti jam layanan pengelola'],
            ['class' => 'isi-kanan-peminjaman-bawah', 'label' => 'Kontak publik', 'value' => 'Hubungi admin MATRA melalui kanal resmi kampus '],
        ],
        'requirements' => [
            'Informasi kelas dan PJ',
            'Tanggal, jam, dan ruangan yang dibutuhkan',
        ],
    ])
@endsection
