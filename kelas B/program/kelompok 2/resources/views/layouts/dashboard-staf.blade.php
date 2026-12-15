<!DOCTYPE html>
<html lang="@yield('html-lang', 'id')">
<head>
    <link rel="icon" href="/frontend/assets/logo-bemp.png">
    @yield('head')
</head>
<body @yield('body-attributes')>
    @yield('header')
    <x-frontend.dashboard-navbar />
    @yield('content')
    <x-frontend.dashboard-footer />
    <script src="/frontend/assets/js/session-auth.js" defer></script>
    @yield('scripts')
</body>
</html>
