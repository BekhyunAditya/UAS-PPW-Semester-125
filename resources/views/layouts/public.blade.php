<!DOCTYPE html>
<html lang="@yield('html-lang', 'id')">
<head>
    @yield('head')
</head>
<body @yield('body-attributes')>
    @yield('header')
    @yield('content')
    @yield('footer')
    @yield('scripts')
</body>
</html>
