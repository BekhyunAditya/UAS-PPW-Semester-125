<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'MATRA')</title>
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    @stack('head-scripts')
    <script src="{{ asset('assets/js/index.js') }}" defer></script>
</head>
<body class="auth-page">
    @yield('content')
</body>
</html>
