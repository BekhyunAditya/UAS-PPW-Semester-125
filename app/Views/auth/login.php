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
<div class="auth auth--login">

    <!-- Panel ilustrasi (atas di handphone, kiri di desktop) -->
    <aside class="auth__panel">
        <a class="logo" href="<?= url('/') ?>">SantapIn</a>
        <div class="illus illus--foto illus--register">
            <img class="illus__img" src="<?= asset('images/logo.png') ?>" alt="Logo SantapIn">
        </div>
        <p class="auth__slogan">Lapar? Pesan dulu, antre nanti.</p>
    </aside>

    <!-- Formulir -->
    <main class="auth__main">
        <div class="auth__inner">
            <h1 class="auth__title">Masuk</h1>
            <p class="auth__lead">Masuk untuk melihat menu dan memesan makanan kantin.</p>

            <?php if (!empty($sukses)): ?>
            <p class="alert alert--ok"><?= e($sukses) ?></p>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
            <p class="alert alert--err"><?= e($error) ?></p>
            <?php endif; ?>

            <form class="card form" action="<?= url('/login') ?>" method="post" novalidate>
                <div class="field">
                    <label for="identitas">NIM atau E-mail Kampus</label>
                    <input type="text" id="identitas" name="identitas" value="<?= e($old ?? '') ?>" placeholder="Contoh : 1313xxxxxx"
                           autocomplete="username" required>
                </div>

                <div class="field">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan kata sandi"
                           autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn--indigo btn--lg">Masuk</button>
            </form>

            <p class="auth__switch">
                Belum punya akun?
                <a class="btn btn--cream btn--xs" href="<?= url('/register') ?>">Daftar</a>
            </p>
        </div>
    </main>
</div>

</body>
</html>