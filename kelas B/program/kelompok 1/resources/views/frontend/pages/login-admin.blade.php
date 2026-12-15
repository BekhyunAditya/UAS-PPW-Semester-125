@extends('frontend.layouts.public')

@section('title', 'MATRA - Login Admin')
@section('body-class', 'auth-page')

@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
@endpush

@section('content')
    @include('frontend.components.login-form', [
        'role' => 'Admin',
        'inputPrefix' => 'admin',
    ])
@endsection
