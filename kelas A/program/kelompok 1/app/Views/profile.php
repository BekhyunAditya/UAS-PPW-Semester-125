<section class="work-section" aria-labelledby="profile-title">
    <div class="page-heading"><div><h1 id="profile-title">Profil saya</h1><p>Kelola informasi kontak dan keamanan akun Anda.</p></div><a class="button" href="<?= e(url('/pusat-bantuan')) ?>">Pusat bantuan<?= ui_icon('arrow') ?></a></div>
    <div class="detail-grid detail-grid--equal">
        <section class="panel padded-panel" aria-labelledby="identity-title">
            <h2 id="identity-title">Informasi akun</h2><p><?= e(label_role($profile['peran'])) ?></p>
            <form class="form-stack" action="<?= e(url('/profil')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="field"><label for="nama">Nama lengkap</label><input id="nama" name="nama" maxlength="100" autocomplete="name" required value="<?= e($old['nama'] ?? $profile['nama']) ?>"<?= field_state($errors, 'nama') ?>><?= field_error($errors, 'nama') ?></div>
                <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" maxlength="160" autocomplete="email" required value="<?= e($old['email'] ?? $profile['email']) ?>"<?= field_state($errors, 'email') ?>><?= field_error($errors, 'email') ?></div>
                <?php if ($profile['peran'] === 'MAHASISWA'): ?><div class="field"><label for="profile-nim">NIM</label><input id="profile-nim" readonly value="<?= e($profile['nim'] ?? 'Belum tercatat') ?>" aria-describedby="profile-nim-help"><small id="profile-nim-help">Perubahan identitas akademik memerlukan verifikasi Admin Master melalui Pusat Bantuan.</small></div><?php endif; ?>
                <button class="button button--primary" type="submit">Simpan profil</button>
            </form>
        </section>
        <section class="panel padded-panel" aria-labelledby="password-title">
            <h2 id="password-title">Ubah kata sandi</h2><p>Semua sesi lama akan diakhiri setelah kata sandi diperbarui.</p>
            <form class="form-stack" action="<?= e(url('/profil/password')) ?>" method="post" data-password-confirm="password_confirmation">
                <?= csrf_field() ?>
                <div class="field"><label for="old_password">Kata sandi lama</label><input type="password" id="old_password" name="old_password" maxlength="72" autocomplete="current-password" required<?= field_state($errors, 'old_password') ?>><button class="button button--text" type="button" data-toggle-password="old_password" aria-controls="old_password" aria-pressed="false">Tampilkan kata sandi lama</button><?= field_error($errors, 'old_password') ?></div>
                <div class="field"><label for="password">Kata sandi baru</label><input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required<?= field_state($errors, 'password', '', 'password-help') ?>><button class="button button--text" type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false">Tampilkan kata sandi baru</button><small id="password-help">Minimal 8 karakter, maksimal 72 byte.</small><?= field_error($errors, 'password') ?></div>
                <div class="field"><label for="password_confirmation">Konfirmasi kata sandi baru</label><input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required<?= field_state($errors, 'password_confirmation') ?>><button class="button button--text" type="button" data-toggle-password="password_confirmation" aria-controls="password_confirmation" aria-pressed="false">Tampilkan konfirmasi</button><?= field_error($errors, 'password_confirmation') ?></div>
                <button class="button button--primary" type="submit">Perbarui kata sandi</button>
            </form>
        </section>
    </div>
</section>
