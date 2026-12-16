<section class="auth-section wrap" aria-labelledby="register-title">
    <div class="auth-layout">
        <div class="auth-brand-panel"><span class="auth-mark" aria-hidden="true"><?= ui_icon('logo') ?></span><div><strong>Mulai belajar.</strong><p>Pendampingan akademik dan modul pembelajaran gratis untuk mahasiswa.</p></div></div>
        <div class="auth-form-panel">
            <a class="text-link back-link" href="<?= e(url('/beranda')) ?>"><?= ui_icon('back') ?>Beranda</a>
            <h1 id="register-title">Daftar mahasiswa</h1><p class="lead">Buat akun untuk mengajukan pendampingan dan mengakses bantuan.</p>
            <form class="form-stack" action="<?= e(url('/daftar')) ?>" method="post" data-password-confirm="password_confirmation">
                <?= csrf_field() ?>
                <div class="field"><label for="nama">Nama lengkap</label><input id="nama" name="nama" value="<?= e($old['nama'] ?? '') ?>" maxlength="100" autocomplete="name" required<?= field_state($errors, 'nama') ?>><?= field_error($errors, 'nama') ?></div>
                <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="160" autocomplete="email" required<?= field_state($errors, 'email') ?>><?= field_error($errors, 'email') ?></div>
                <div class="field"><label for="nim">Nomor Induk Mahasiswa (NIM)</label><input id="nim" name="nim" value="<?= e($old['nim'] ?? '') ?>" inputmode="numeric" pattern="[0-9]{5,32}" minlength="5" maxlength="32" required<?= field_state($errors, 'nim', '', 'nim-help') ?>><small id="nim-help">Gunakan 5–32 digit angka. Angka nol di awal tetap disimpan.</small><?= field_error($errors, 'nim') ?></div>
                <div class="field"><label for="password">Kata sandi</label><input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required<?= field_state($errors, 'password', '', 'password-help') ?>><button class="button button--text" type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Tampilkan kata sandi</button><?= field_error($errors, 'password') ?></div>
                <div class="field"><label for="password_confirmation">Konfirmasi kata sandi</label><input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required<?= field_state($errors, 'password_confirmation') ?>><button class="button button--text" type="button" data-toggle-password="password_confirmation" aria-controls="password_confirmation" aria-pressed="false">Tampilkan konfirmasi</button><?= field_error($errors, 'password_confirmation') ?></div>
                <ul id="password-help" data-password-requirements="password" aria-live="polite"><li data-password-rule="length">Minimal 8 karakter, maksimal 72 byte.</li><li data-password-rule="confirmation">Konfirmasi harus sama dengan kata sandi.</li></ul>
                <button class="button button--primary" type="submit">Buat akun mahasiswa<?= ui_icon('arrow') ?></button>
            </form>
            <p>Sudah punya akun? <a class="text-link" href="<?= e(url('/masuk')) ?>">Masuk</a></p>
        </div>
    </div>
</section>
