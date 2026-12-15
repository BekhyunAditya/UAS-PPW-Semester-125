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
<div class="auth auth--register">

    <aside class="auth__panel">
        <a class="logo" href="<?= url('/') ?>">SantapIn</a>
        <div class="illus illus--foto illus--register">
            <img class="illus__img" src="<?= asset('images/logo.png') ?>" alt="Logo SantapIn">
        </div>
        <p class="auth__slogan">Lapar? Pesan dulu, antre nanti.</p>
    </aside>

    <main class="auth__main">
        <div class="auth__inner">

            <div class="topbar">
                <a class="topbar__back" href="<?= url('/') ?>" aria-label="Kembali">&#8592;</a>
                <h1 class="topbar__title">Daftar akun</h1>
            </div>

            <h1 class="auth__title only-desktop">Daftar akun</h1>

            <p class="auth__lead">Buat akun mahasiswa untuk mulai memesan.</p>

            <form class="card form" action="<?= url('/register') ?>" method="post" novalidate>
                <div class="field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="<?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= e($old['nama'] ?? '') ?>" placeholder="Nama sesuai KTM"
                           autocomplete="name" required>
                    <?php if (isset($errors['nama'])): ?><p class="field__error"><?= e($errors['nama']) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="nim">NIM</label>
                    <input type="text" id="nim" name="nim" class="<?= isset($errors['nim']) ? 'is-invalid' : '' ?>" value="<?= e($old['nim'] ?? '') ?>" placeholder="Nomor induk Mahasiswa"
                           inputmode="numeric" required>
                    <?php if (isset($errors['nim'])): ?><p class="field__error"><?= e($errors['nim']) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="email">Email kampus</label>
                    <input type="email" id="email" name="email" class="<?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($old['email'] ?? '') ?>" placeholder="nim_nama@mhs.unj.ac.id"
                           autocomplete="email" required>
                    <?php if (isset($errors['email'])): ?><p class="field__error"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="password">Kata sandi</label>
                        <input type="password" id="password" name="password" class="<?= isset($errors['password']) ? 'is-invalid' : '' ?>" placeholder="Minimal 8 karakter"
                               minlength="8" autocomplete="new-password" required>
                    <?php if (isset($errors['password'])): ?><p class="field__error"><?= e($errors['password']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="password_confirm">Konfirmasi kata sandi</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="<?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" placeholder="Ulangi kata sandi"
                               autocomplete="new-password" required>
                    <?php if (isset($errors['password_confirm'])): ?><p class="field__error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary btn--lg">Daftar</button>
            </form>

            <p class="auth__switch">
                Sudah punya akun?
                <a class="btn btn--cream btn--xs" href="<?= url('/login') ?>">Masuk</a>
            </p>
        </div>
    </main>
</div>
</body>
</html>