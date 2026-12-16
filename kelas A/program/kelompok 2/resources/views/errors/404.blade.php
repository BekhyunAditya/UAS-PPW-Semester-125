<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Florea - Rangkai Buket Impianmu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

    @vite([
        'resources/css/global.css',
        'resources/css/404.css',
        'resources/js/global.js'
    ])
</head>
<body>
    @auth
        @include('navbarafter')
    @else
        @include('navbarbefore')
    @endauth

    <main>
        <div class="error404-content">
            <div class="error404-visual">
                <span class="error404-digit">4</span>
                <img src='{{ asset ("images/Flower-Icon.svg")}}' class='error404-flower'>
                <span class="error404-digit">4</span>
            </div>

            <h1 class="error404-title">Halaman tidak ditemukan</h1>
            <p class="error404-desc">
                Alamat yang kamu buka tidak ada atau sudah dipindahkan.<br>
                Kembali ke beranda atau lihat katalog buket.
            </p>

            <div class="error404-actions">
                <a href="{{ url('/beranda') }}" class="btn-404-primary">Kembali ke Beranda</a>
                <a href="{{ url('/catalogue') }}" class="btn-404-secondary">Lihat Katalog</a>
            </div>
        </div>
    </main>

    @include('footer')
</body>
</html>