@extends('frontend.layouts.public')

@section('title', 'MATRA - Lupa password')
@section('body-class', 'auth-page')

@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
<script src="{{ asset('assets/js/ui.js') }}" defer></script>
<script src="{{ asset('assets/js/password.js') }}" defer></script>
@endpush

@section('content')
<main>
    <div class="wadah">
        @include('frontend.components.breadcrumb', [
            'links' => [['label' => 'Beranda', 'url' => 'index.html']],
            'current' => 'Lupa Password',
        ])
    </div>

    <div class="container">
        <div class="content">
            <div class="contact-info">
                <p class="info-title" data-forgot-greeting>Pemulihan akun MATRA</p>
                <div class="gambar-info" aria-label="Ilustrasi mahasiswa MATRA">
                    <img class="tokoh-utama-info" src="{{ asset('assets/images/main.webp') }}" alt="#">
                </div>
            </div>

            <div class="card-login auth-forgot-card">
                @include('frontend.components.password-form', ['mode' => 'forgot', 'embedded' => true])
            </div>
        </div>
    </div>
</main>
@endsection
