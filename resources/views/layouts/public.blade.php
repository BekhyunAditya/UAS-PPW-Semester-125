<!DOCTYPE html>
<html lang="@yield('html-lang', 'id')">
<head>
    <link rel="icon" href="/frontend/assets/logo-bemp.png">
    @yield('head')
</head>
<body @yield('body-attributes')>
    @yield('header')
    @yield('content')
    @yield('footer')
    @yield('scripts')
</body>
</html>
