<section class="auth-section wrap" aria-labelledby="reset-title">
    <div class="auth-layout">
        <div class="auth-brand-panel"><span class="auth-mark" aria-hidden="true"><?= ui_icon('logo') ?></span><div><strong>Akses<br>kembali.</strong><p>Pulihkan akun menggunakan tautan pribadi dari Admin Master.</p></div></div>
        <div class="auth-form-panel"><h1 id="reset-title">Atur ulang kata sandi</h1>
            <?php if (!preg_match('/^[a-f0-9]{64}$/D', $resetToken)): ?><p class="lead">Gunakan tautan pemulihan yang diberikan Admin Master setelah identitas Anda diverifikasi.</p><p>Tautan hanya berlaku sekali selama 30 menit. Tidak ada pengiriman email otomatis.</p><a class="button button--primary" href="<?= e(url('/pusat-bantuan')) ?>">Pusat bantuan<?= ui_icon('arrow') ?></a>
            <?php else: ?><p class="lead">Pilih kata sandi baru untuk akun Anda. Tautan yang telah dipakai tidak dapat digunakan kembali.</p><?= field_error($errors, 'token') ?>
                <form class="form-stack" action="<?= e(url('/reset-password')) ?>" method="post" data-password-confirm="password_confirmation">
                    <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($resetToken) ?>">
                    <div class="field"><label for="password">Kata sandi baru</label><input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required<?= field_state($errors, 'password', '', 'password-help') ?>><button class="button button--text" type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Tampilkan kata sandi baru</button><small id="password-help">Minimal 8 karakter, maksimal 72 byte.</small><?= field_error($errors, 'password') ?></div>
                    <div class="field"><label for="password_confirmation">Konfirmasi kata sandi baru</label><input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required<?= field_state($errors, 'password_confirmation') ?>><button class="button button--text" type="button" data-toggle-password="password_confirmation" aria-controls="password_confirmation" aria-pressed="false">Tampilkan konfirmasi</button><?= field_error($errors, 'password_confirmation') ?></div>
                    <button class="button button--primary" type="submit">Simpan kata sandi baru<?= ui_icon('check') ?></button>
                </form>
            <?php endif; ?>
            <p><a class="text-link" href="<?= e(url('/masuk')) ?>">Kembali ke halaman masuk</a></p>
        </div>
    </div>
</section>
