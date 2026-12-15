@extends('frontend.layouts.public')

@section('title', 'MATRA - Jadwal Ruangan Publik')
@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
<script src="{{ asset('assets/js/ui.js') }}" defer></script>
<script src="{{ asset('assets/js/pickers.js') }}" defer></script>
<script src="{{ asset('assets/js/rooms.js') }}" defer></script>
@endpush

@section('content')
<main class="wadah public-calendar">
        @include('frontend.components.breadcrumb', ['links' => [['label' => 'Beranda', 'url' => 'index.html']], 'current' => 'Jadwal Ruangan'])
        <h1 class="page-title">Jadwal Ruangan</h1>
        <p class="page-description">Lihat jadwal tujuh hari dan status terkini tanpa login. Semua waktu menggunakan WIB.</p>
        <div id="publicCalendar"></div>
    </main>
@endsection
