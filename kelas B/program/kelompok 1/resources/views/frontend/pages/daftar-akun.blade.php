@extends('frontend.layouts.public')

@section('title', 'MATRA - Informasi Akun PJ')

@section('content')
<main>
    <div class="wadah">
       @include('frontend.components.breadcrumb', ['links' => [['label' => 'Beranda', 'url' => 'index.html'], ['label' => 'Login PJ', 'url' => 'loginPJ.html']], 'current' => 'Daftar Akun PJ'])
    </div>
    
    <section class="wadah account-info">
        <h1 class="page-title">Akun PJ ditetapkan oleh Admin</h1>
        <p>Hubungi Admin untuk pembuatan akun dan penugasan mata kuliah. Admin menentukan periode tugas PJ agar kewenangan sesuai jadwal yang menjadi tanggung jawabnya.</p>
        <p>Jika akun sudah tersedia, masuk menggunakan email dan password yang diberikan Admin.</p>
        <a class="dash-tombol-utama" href="loginPJ.html">Masuk dengan akun PJ</a>
    </section>
    </main>
@endsection
