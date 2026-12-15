<!DOCTYPE html>
<html lang="@yield('html-lang', 'id')">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MATRA')</title>
    @include('partials.favicon')
    @stack('meta')
    @stack('head-scripts')
    <script src="{{ asset('assets/js/index.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @stack('head-scripts-after-styles')
</head>
@if (trim($__env->yieldContent('body-class')) !== '')
<body class="@yield('body-class')">
@else
<body>
@endif
    @include('frontend.components.topbar')
    @include('frontend.components.header')

    @yield('content')

    @include('frontend.components.footer')
</body>
</html>
