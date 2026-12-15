<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800&family=Titan+One&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<?php

?>
<div class="cover">

    <header class="cover__header">
        <a class="logo" href="<?= url('/') ?>">SantapIn</a>
        <nav class="cover__auth" aria-label="Masuk atau daftar">
            <a class="btn btn--cream btn--sm" href="<?= url('/login') ?>">Masuk</a>
            <a class="btn btn--primary btn--sm" href="<?= url('/register') ?>">Daftar akun</a>
        </nav>
    </header>

    <main class="cover__main">

        <section class="cover__visual" aria-hidden="false">
            <span class="chip cover__chip-mobile">Kantin kampus berbasis web</span>
            <div class="illus illus--foto">
                <img class="illus__img" src="<?= asset('images/logo.png') ?>" alt="Logo SantapIn">
                <span class="sticker">Tanpa antre!</span>
            </div>
        </section>

        <section class="cover__text">
            <span class="chip cover__chip-desktop">Sistem pemesanan makanan kantin kampus berbasis web</span>

            <h1 class="cover__title">SantapIn</h1>
            <p class="cover__slogan">Lapar? Pesan dulu, antre nanti.</p>

            <p class="cover__desc">
                Lihat menu dan harga makanan kantin dari mana saja, pesan dari handphone,
                lalu ambil makananmu tanpa antre untuk memesan.
            </p>

            <ol class="steps" aria-label="Cara memesan">
                <?php foreach ($langkah as $no => $nama): ?>
                    <li class="steps__item">
                        <span class="steps__num"><?= (int) $no ?></span>
                        <span class="steps__label"><?= e($nama) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>

            <div class="cover__cta">
                <a class="btn btn--primary btn--lg cover__btn-login" href="<?= url('/login') ?>">Masuk</a>
                <a class="btn btn--cream btn--lg cover__btn-register" href="<?= url('/register') ?>">Daftar akun</a>
            </div>
        </section>
    </main>

</div>

<script src="<?= asset('js/cover.js') ?>" defer></script>
</body>
</html>