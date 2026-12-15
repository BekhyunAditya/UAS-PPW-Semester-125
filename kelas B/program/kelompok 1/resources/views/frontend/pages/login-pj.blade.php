@extends('frontend.layouts.public')

@section('title', 'MATRA - Login PJ')
@section('body-class', 'auth-page')

@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
@endpush

@section('content')
    @include('frontend.components.login-form', [
        'role' => 'PJ',
        'inputPrefix' => 'pj',
    ])
@endsection
