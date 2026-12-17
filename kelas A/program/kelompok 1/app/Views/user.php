<?php $userPath = '/pengguna/' . (int) $user['id']; ?>
<section class="work-section" aria-labelledby="user-title">
    <a class="text-link back-link" href="<?= e(url('/pengguna')) ?>"><?= ui_icon('back') ?>Manajemen pengguna</a>
    <div class="page-heading"><div><h1 id="user-title"><?= e($user['nama']) ?></h1><p>Akun #<?= (int) $user['id'] ?> · <?= e(label_role($user['peran'])) ?></p></div><?= status_badge($user['aktif'] ? 'AKTIF' : 'NONAKTIF') ?></div>
    <?php if (isset($resetHandoff)): ?>
        <section class="panel padded-panel" aria-labelledby="handoff-title"><h2 id="handoff-title">Serahkan tautan kepada pemilik terverifikasi</h2><p>Tautan ini ditampilkan pada respons ini saja, berlaku satu kali selama 30 menit. Tidak ada email yang dikirim. Seluruh sesi lama telah diakhiri.</p><div class="field"><label for="reset-link">Tautan pemulihan</label><input id="reset-link" readonly value="<?= e(url('/reset-password') . '?token=' . $resetHandoff['token']) ?>"></div><p>Berlaku sampai <?= e(wib($resetHandoff['expires_at'])) ?> WIB. Gunakan saluran pribadi yang aman dan verifikasi penerima sebelum menyerahkan tautan.</p></section>
    <?php endif; ?>
    <div class="detail-grid detail-grid--equal">
        <section class="panel padded-panel" aria-labelledby="edit-title"><h2 id="edit-title">Informasi dan akses akun</h2><p>Perubahan peran atau status mengakhiri sesi akun. Admin Master aktif terakhir selalu dilindungi.</p>
            <form class="form-stack" action="<?= e(url($userPath . '/ubah')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="field"><label for="nama">Nama lengkap</label><input id="nama" name="nama" maxlength="100" required value="<?= e($old['nama'] ?? $user['nama']) ?>"<?= field_state($errors, 'nama') ?>><?= field_error($errors, 'nama') ?></div>
                <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" maxlength="160" required value="<?= e($old['email'] ?? $user['email']) ?>"<?= field_state($errors, 'email') ?>><?= field_error($errors, 'email') ?></div>
                <div class="field"><label for="peran">Peran</label><select id="peran" name="peran" required<?= field_state($errors, 'peran') ?>><?php foreach (['MAHASISWA','DOSEN','ADMIN_MASTER'] as $role): ?><option value="<?= e($role) ?>"<?= ($old['peran'] ?? $user['peran']) === $role ? ' selected' : '' ?>><?= e(label_role($role)) ?></option><?php endforeach; ?></select><?= field_error($errors, 'peran') ?></div>
                <div class="field"><label for="nim">NIM (khusus mahasiswa)</label><input id="nim" name="nim" inputmode="numeric" pattern="[0-9]{5,32}" maxlength="32" value="<?= e($old['nim'] ?? $user['nim'] ?? '') ?>"<?= field_state($errors, 'nim', '', 'nim-help') ?>><small id="nim-help">Koreksi hanya setelah verifikasi identitas akademik. Dosen dan admin menggunakan nilai kosong.</small><?= field_error($errors, 'nim') ?></div>
                <div class="field"><label for="aktif">Status akun</label><select id="aktif" name="aktif" required<?= field_state($errors, 'aktif') ?>><option value="1"<?= (string) ($old['aktif'] ?? $user['aktif']) === '1' ? ' selected' : '' ?>>Aktif</option><option value="0"<?= (string) ($old['aktif'] ?? $user['aktif']) === '0' ? ' selected' : '' ?>>Nonaktif</option></select><?= field_error($errors, 'aktif') ?></div>
                <button class="button button--primary" type="submit">Simpan akun</button>
            </form>
        </section>
        <section class="panel padded-panel" aria-labelledby="reset-title"><h2 id="reset-title">Pemulihan kata sandi</h2><p>Verifikasi identitas pemilik melalui prosedur administrasi sebelum menerbitkan tautan. Tautan lama akan dibatalkan dan sesi akun diakhiri.</p>
            <form class="form-stack" action="<?= e(url($userPath . '/reset')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="field"><label for="verified_owner"><input type="checkbox" id="verified_owner" name="verified_owner" value="1" required<?= field_state($errors, 'verified_owner') ?>> Saya telah memverifikasi identitas pemilik dan akan menyerahkan tautan melalui saluran pribadi.</label><?= field_error($errors, 'verified_owner') ?></div>
                <button class="button" type="submit">Buat tautan pemulihan</button>
            </form>
        </section>
    </div>
</section>
