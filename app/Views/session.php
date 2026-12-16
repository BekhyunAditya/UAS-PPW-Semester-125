<?php
$sessionId = (int) $session['id'];
$isOps = $actor['peran'] === 'ADMIN_OPERASIONAL';
$mayRecord = $actor['peran'] === 'MENTOR' && ($session['can_catat'] ?? false);
$mayClose = $isOps && $session['status'] === 'TERLAKSANA';
$sessionPath = '/sesi/' . $sessionId . '/status';
?>
<section class="work-section" aria-labelledby="session-title">
    <a class="text-link back-link" href="<?= e(url('/sesi')) ?>"><?= ui_icon('back') ?><?= $isOps ? 'Daftar sesi' : 'Sesi saya' ?></a>
    <div class="page-heading"><div><h1 id="session-title"><?= e($session['topik']) ?></h1><p>Sesi #<?= $sessionId ?> · <?= e(label_service($session['jenis_layanan'])) ?></p></div><?= status_badge($session['status']) ?></div>
    <div class="detail-grid">
        <section class="panel padded-panel" aria-labelledby="session-data-title">
            <h2 id="session-data-title">Detail sesi</h2>
            <dl class="key-values">
                <div><dt>Jadwal mulai</dt><dd><?= e(wib($session['jadwal_mulai'])) ?></dd></div>
                <div><dt>Durasi rencana</dt><dd><?= (int) $session['durasi_rencana_menit'] ?> menit</dd></div>
                <div><dt>Mentor</dt><dd><?= e($session['mentor_nama'] ?? '—') ?></dd></div>
                <div><dt>Mahasiswa</dt><dd><?= e($session['mahasiswa_nama'] ?? '—') ?></dd></div>
                <?php if ($session['durasi_aktual_menit'] ?? null): ?><div><dt>Durasi aktual</dt><dd><?= (int) $session['durasi_aktual_menit'] ?> menit</dd></div><?php endif; ?>
                <?php if ($session['ditutup_pada'] ?? null): ?><div><dt>Waktu tutup</dt><dd><?= e(wib($session['ditutup_pada'])) ?></dd></div><?php endif; ?>
            </dl>
            <?php if (!empty($session['catatan_sesi'])): ?><h3>Catatan pelaksanaan</h3><p class="preserve-lines"><?= e($session['catatan_sesi']) ?></p><?php endif; ?>
            <a class="text-link" href="<?= e(url('/pengajuan/' . (int) $session['pengajuan_id'])) ?>">Lihat pengajuan dan riwayat<?= ui_icon('arrow') ?></a>
        </section>
        <?php if ($mayRecord || $mayClose): ?>
            <section class="panel padded-panel" aria-labelledby="record-title">
                <?php if ($mayRecord): ?>
                    <h2 id="record-title">Pencatatan sesi</h2>
                    <form class="form-stack" action="<?= e(url($sessionPath)) ?>" method="post">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="CATAT_TERLAKSANA">
                        <div class="field"><label for="durasi_aktual_menit">Durasi aktual (menit)</label><input id="durasi_aktual_menit" name="durasi_aktual_menit" type="number" min="1" max="240" required value="<?= e((string) ($old['durasi_aktual_menit'] ?? '')) ?>"<?= field_state($errors, 'durasi_aktual_menit') ?>><?= field_error($errors, 'durasi_aktual_menit') ?></div>
                        <div class="field"><label for="catatan_sesi">Catatan hasil sesi</label><textarea id="catatan_sesi" name="catatan_sesi" rows="4" maxlength="1000" required<?= field_state($errors, 'catatan_sesi') ?>><?= e($old['catatan_sesi'] ?? '') ?></textarea><?= field_error($errors, 'catatan_sesi') ?></div>
                        <button class="button button--primary" type="submit">Catat terlaksana<?= ui_icon('check') ?></button>
                    </form>
                <?php else: ?>
                    <h2 id="record-title">Penutupan sesi</h2><p>Periksa durasi dan catatan pelaksanaan sebelum menutup sesi. Honor dihitung saat sesi ditutup.</p>
                    <form class="form-stack" action="<?= e(url($sessionPath)) ?>" method="post" data-confirm="Tutup sesi dan buat satu catatan honor mentor?">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="TUTUP_SESI">
                        <div class="field"><label for="faktor_kesulitan">Faktor kesulitan</label><select id="faktor_kesulitan" name="faktor_kesulitan" required<?= field_state($errors, 'faktor_kesulitan') ?>><option value="">Pilih faktor</option><option value="1.00"<?= ($old['faktor_kesulitan'] ?? '') === '1.00' ? ' selected' : '' ?>>Reguler (1,00)</option><option value="1.25"<?= ($old['faktor_kesulitan'] ?? '') === '1.25' ? ' selected' : '' ?>>Lanjutan (1,25)</option></select><?= field_error($errors, 'faktor_kesulitan') ?></div>
                        <button class="button button--primary" type="submit">Tutup sesi<?= ui_icon('check') ?></button>
                    </form>
                <?php endif; ?>
                <a class="text-link help-link" href="<?= e(url('/bantuan#catat-sesi')) ?>"><?= ui_icon('help') ?><?= $mayRecord ? 'Panduan pencatatan sesi' : 'Panduan verifikasi sesi' ?></a>
            </section>
        <?php elseif ($actor['peran'] === 'MENTOR' && $session['status'] === 'TERJADWAL'): ?>
            <aside class="panel padded-panel"><h2>Pencatatan sesi</h2><p>Form pencatatan tersedia setelah waktu mulai yang tertera pada jadwal.</p><a class="text-link help-link" href="<?= e(url('/bantuan#catat-sesi')) ?>"><?= ui_icon('help') ?>Panduan pencatatan sesi</a></aside>
        <?php endif; ?>
    </div>
</section>
