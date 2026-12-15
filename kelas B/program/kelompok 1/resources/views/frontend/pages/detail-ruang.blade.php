@extends('frontend.layouts.public')

@section('title', 'MATRA - Detail Ruangan')

@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
<script src="{{ asset('assets/js/ui.js') }}" defer></script>
<script src="{{ asset('assets/js/pickers.js') }}" defer></script>
<script src="{{ asset('assets/js/rooms.js') }}" defer></script>
@endpush

@section('content')
<main class="wadah isi-detail" id="detailRuang"></main>
@endsection
