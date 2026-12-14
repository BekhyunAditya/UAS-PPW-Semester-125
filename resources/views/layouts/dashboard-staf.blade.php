<!DOCTYPE html>
<html lang="@yield('html-lang', 'id')">
<head>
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
