<?php
$applicationId = (int) $application['id'];
$isOps = $actor['peran'] === 'ADMIN_OPERASIONAL';
$isStudent = $actor['peran'] === 'MAHASISWA';
$linkedSession = $application['sesi'] ?? null;
$linkedModule = $application['modul'] ?? null;
$isNew = $application['status'] === 'DIAJUKAN';
$isPackage = $application['jenis_layanan'] === 'PAKET_MODUL';
$mayCancel = (bool) ($application['can_cancel'] ?? false);
$canOperate = $isOps && ($isNew || $application['status'] === 'TERESERVASI');
$updatePath = '/pengajuan/' . $applicationId . '/status';
$lastAction = $old['aksi'] ?? '';
$previousReject = $lastAction === 'TOLAK';
$previousCancel = $lastAction === 'BATALKAN';
$previousSchedule = $lastAction === 'JADWALKAN';
?>
<section class="work-section" aria-labelledby="application-title">
    <a class="text-link back-link" href="<?= e(url($actor['peran'] === 'MENTOR' ? '/sesi' : '/pengajuan')) ?>"><?= ui_icon('back') ?><?= $isStudent ? 'Pengajuan saya' : ($isOps ? 'Daftar pengajuan' : 'Sesi saya') ?></a>
    <div class="page-heading"><div><h1 id="application-title"><?= e($application['topik']) ?></h1><p>Pengajuan #<?= $applicationId ?> · <?= e(label_service($application['jenis_layanan'])) ?></p></div><?= status_badge($application['status']) ?></div>
    <div class="detail-grid">
        <div class="detail-main">
            <section class="panel padded-panel" aria-labelledby="details-title">
                <h2 id="details-title">Detail pengajuan</h2>
                <dl class="key-values">
                    <div><dt>Mahasiswa</dt><dd><?= e($application['mahasiswa_nama'] ?? $actor['nama']) ?></dd></div>
                    <div><dt>Waktu pengajuan</dt><dd><?= e(wib($application['dibuat_pada'] ?? null)) ?></dd></div>
                    <?php if ($linkedSession): ?><div><dt>Mentor</dt><dd><?= e($linkedSession['mentor_nama'] ?? '—') ?></dd></div><div><dt>Jadwal</dt><dd><?= e(wib($linkedSession['jadwal_mulai'])) ?></dd></div><div><dt>Status sesi</dt><dd><?= status_badge($linkedSession['status']) ?></dd></div><?php endif; ?>
                    <?php if ($linkedModule): ?><div><dt>Modul cetak</dt><dd><?= e($linkedModule['judul']) ?></dd></div><div><dt>Jumlah diminta</dt><dd><?= (int) $linkedModule['jumlah_modul'] ?> unit</dd></div><div><dt>Status reservasi</dt><dd><?= status_badge($linkedModule['status_reservasi'] ?? null) ?></dd></div><?php endif; ?>
                </dl>
                <?php if (!empty($application['catatan'])): ?><h3>Catatan mahasiswa</h3><p class="preserve-lines"><?= e($application['catatan']) ?></p><?php endif; ?>
                <?php if ($linkedSession): ?><a class="text-link" href="<?= e(url('/sesi/' . (int) $linkedSession['id'])) ?>">Lihat detail sesi<?= ui_icon('arrow') ?></a><?php endif; ?>
            </section>
            <?php if ($canOperate || $mayCancel): ?>
                <section class="panel padded-panel" aria-labelledby="application-actions-title">
                    <h2 id="application-actions-title">Tindakan pengajuan</h2>
                    <?php if ($isOps && $isNew && !$isPackage): ?>
                        <form class="form-stack action-form" action="<?= e(url($updatePath)) ?>" method="post">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="JADWALKAN">
                            <h3>Jadwalkan sesi</h3>
                            <a class="text-link help-link" href="<?= e(url('/bantuan#penjadwalan')) ?>"><?= ui_icon('help') ?>Panduan penjadwalan</a>
                            <div class="field"><label for="mentor_id">Mentor aktif</label><select id="mentor_id" name="mentor_id" required<?= field_state($errors, 'mentor_id') ?>><option value="">Pilih mentor</option><?php foreach ($mentors as $mentor): ?><option value="<?= (int) $mentor['id'] ?>"<?= (string) ($old['mentor_id'] ?? '') === (string) $mentor['id'] ? ' selected' : '' ?>><?= e($mentor['nama']) ?></option><?php endforeach; ?></select><?= field_error($errors, 'mentor_id') ?></div>
                            <div class="fields-row">
                                <div class="field"><label for="jadwal_mulai">Jadwal mulai (WIB)</label><input type="datetime-local" id="jadwal_mulai" name="jadwal_mulai" value="<?= e($old['jadwal_mulai'] ?? '') ?>" required<?= field_state($errors, 'jadwal_mulai') ?>><?= field_error($errors, 'jadwal_mulai') ?></div>
                                <div class="field"><label for="durasi_rencana_menit">Durasi (menit)</label><input type="number" id="durasi_rencana_menit" name="durasi_rencana_menit" min="1" max="240" value="<?= e((string) ($old['durasi_rencana_menit'] ?? '60')) ?>" required<?= field_state($errors, 'durasi_rencana_menit') ?>><?= field_error($errors, 'durasi_rencana_menit') ?></div>
                            </div>
                            <button class="button button--primary" type="submit">Jadwalkan sesi<?= ui_icon('calendar') ?></button>
                        </form>
                    <?php elseif ($isOps && $isNew && $isPackage): ?>
                        <form class="form-stack action-form" action="<?= e(url($updatePath)) ?>" method="post" data-confirm="Reservasi seluruh <?= (int) ($linkedModule['jumlah_modul'] ?? 0) ?> unit untuk pengajuan ini?">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="RESERVASI"><h3>Reservasi modul</h3><p>Saldo tersedia diperiksa saat reservasi disimpan.</p><button class="button button--primary" type="submit">Reservasi modul<?= ui_icon('box') ?></button>
                        </form>
                    <?php elseif ($isOps && $application['status'] === 'TERESERVASI'): ?>
                        <form class="form-stack action-form" action="<?= e(url($updatePath)) ?>" method="post" data-confirm="Catat penyerahan seluruh unit yang direservasi? Saldo fisik akan berkurang.">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="SERAHKAN"><h3>Penyerahan modul</h3>
                            <label class="check-field"><input type="checkbox" name="konfirmasi_serah" id="konfirmasi_serah" value="1" required<?= field_state($errors, 'konfirmasi_serah') ?>> Seluruh modul telah diserahkan kepada mahasiswa.</label><?= field_error($errors, 'konfirmasi_serah') ?>
                            <button class="button button--primary" type="submit">Konfirmasi penyerahan<?= ui_icon('check') ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($isOps && $isNew): ?>
                        <details class="action-disclosure"<?= $previousReject ? ' open' : '' ?>><summary>Tolak pengajuan</summary><form class="form-stack action-form" action="<?= e(url($updatePath)) ?>" method="post" data-confirm="Tolak pengajuan ini dengan alasan yang Anda isi?">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="TOLAK">
                            <div class="field"><label for="alasan_tolak">Alasan penolakan</label><textarea id="alasan_tolak" name="alasan" maxlength="250" rows="3" required<?= field_state($previousReject ? $errors : [], 'alasan', 'alasan_tolak') ?>><?= e($previousReject ? ($old['alasan'] ?? '') : '') ?></textarea><?= field_error($previousReject ? $errors : [], 'alasan', 'alasan_tolak') ?></div>
                            <button class="button button--danger" type="submit">Tolak pengajuan</button>
                        </form></details>
                    <?php endif; ?>
                    <?php if ($mayCancel): ?>
                        <details class="action-disclosure"<?= $previousCancel ? ' open' : '' ?>><summary>Batalkan pengajuan</summary><form class="form-stack action-form" action="<?= e(url($updatePath)) ?>" method="post" data-confirm="Batalkan pengajuan ini dengan alasan yang Anda isi?">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="BATALKAN">
                            <div class="field"><label for="alasan_batal">Alasan pembatalan</label><textarea id="alasan_batal" name="alasan" maxlength="250" rows="3" required<?= field_state($previousCancel ? $errors : [], 'alasan', 'alasan_batal') ?>><?= e($previousCancel ? ($old['alasan'] ?? '') : '') ?></textarea><?= field_error($previousCancel ? $errors : [], 'alasan', 'alasan_batal') ?></div>
                            <button class="button button--danger" type="submit">Batalkan pengajuan</button>
                        </form></details>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
        <section class="panel padded-panel history-panel" aria-labelledby="history-title"><h2 id="history-title">Riwayat layanan</h2><?php $history = $application['riwayat'] ?? []; require __DIR__ . '/components/timeline.php'; ?><a class="text-link help-link" href="<?= e(url('/bantuan#pengajuan')) ?>"><?= ui_icon('help') ?>Arti status pengajuan</a></section>
    </div>
</section>
