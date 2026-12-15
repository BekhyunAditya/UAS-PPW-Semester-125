@extends('frontend.layouts.public')

@section('title', 'MATRA - Layanan Akademik')
@section('html-lang', 'in')

@section('content')
    @include('frontend.components.service-detail', [
        'title' => 'Layanan Akademik',
        'description' => 'Informasi administrasi dan bantuan akademik untuk mahasiswa.',
        'image' => 'layanan-akademik.webp',
        'imageClass' => 'kiri-akademik-gambar',
        'fields' => [
            ['class' => 'isi-kanan-akademik-atas', 'label' => 'Lokasi', 'value' => 'Sekretariat Rumpun Matematika'],
            ['class' => 'isi-kanan-akademik-tengah', 'label' => 'Jam Pelayanan', 'value' => 'Ikuti pengumuman resmi pengelola'],
            ['class' => 'isi-kanan-akademik-bawah', 'label' => 'Kontak publik', 'value' => 'Kontak resmi belum dipublikasikan'],
        ],
        'requirements' => [
            'Identitas Mahasiswa',
            'Keperluan akademik yang jelas',
        ],
    ])
@endsection
