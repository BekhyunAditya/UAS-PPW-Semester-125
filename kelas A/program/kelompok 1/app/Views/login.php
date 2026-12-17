<section class="auth-section wrap" aria-labelledby="login-title">
    <div class="auth-layout">
        <div class="auth-brand-panel">
            <span class="auth-mark" aria-hidden="true"><?= ui_icon('logo') ?></span>
            <div><strong>Academic Care.</strong><p>Ruang kerja pendampingan belajar<br>Ilmu Komputer UNJ.</p></div>
        </div>
        <div class="auth-form-panel">
            <a href="<?= e(url('/beranda')) ?>" class="text-link back-link"><?= ui_icon('back') ?>Beranda</a>
            <h1 id="login-title">Masuk</h1>
            <p class="lead">Masukkan alamat email dan kata sandi akun Anda.</p>
            <form class="form-stack" action="<?= e(url('/masuk')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="username" maxlength="160" required<?= field_state($errors, 'email') ?>><?= field_error($errors, 'email') ?></div>
                <div class="field"><label for="password">Kata sandi</label><input type="password" id="password" name="password" autocomplete="current-password" required<?= field_state($errors, 'password') ?>><button type="button" class="button button--text" data-toggle-password="password" aria-controls="password" aria-pressed="false">Tampilkan kata sandi</button><?= field_error($errors, 'password') ?></div>
                <button class="button button--primary" type="submit">Masuk<?= ui_icon('arrow') ?></button>
            </form><p class="auth-help">Belum punya akun? <a href="<?= e(url('/daftar')) ?>">Daftar mahasiswa</a></p><p class="auth-help"><a href="<?= e(url('/pusat-bantuan')) ?>">Tidak bisa masuk atau lupa kata sandi?</a></p>
        </div>
    </div>
</section>
