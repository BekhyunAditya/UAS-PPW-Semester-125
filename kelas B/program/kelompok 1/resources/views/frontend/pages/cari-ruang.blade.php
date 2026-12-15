@extends('frontend.layouts.public')

@section('title', 'MATRA - Cari Ruang & Lab')

@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
<script src="{{ asset('assets/js/ui.js') }}" defer></script>
<script src="{{ asset('assets/js/pickers.js') }}" defer></script>
<script src="{{ asset('assets/js/rooms.js') }}" defer></script>
@endpush

@section('content')
<main class="wadah">
       @include('frontend.components.breadcrumb', ['links' => [['label' => 'Beranda', 'url' => 'index.html']], 'current' => 'Cari Ruang & Lab'])

       <h1 class="page-title">Cari ruang atau lab untuk kelas Anda</h1>
       <p class="page-description">Periksa jadwal, ketersediaan, dan fasilitas ruangan.</p>
       <div id="publicSearch"></div>
    </main>
@endsection
