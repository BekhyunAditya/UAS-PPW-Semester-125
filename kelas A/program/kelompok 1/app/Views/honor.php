<?php
$honorId = (int) $honor['id'];
$honorPath = '/honor/' . $honorId;
$canPay = $honor['status'] === 'BELUM_DIBAYAR' && $actor['peran'] === 'ADMIN_MASTER';
?>
<section class="work-section" aria-labelledby="honor-title">
    <a class="text-link back-link" href="<?= e(url('/honor')) ?>"><?= ui_icon('back') ?>Daftar honor</a>
    <div class="page-heading"><div><h1 id="honor-title">Honor <?= e($honor['mentor_nama']) ?></h1><p>Honor #<?= $honorId ?> · Sesi #<?= (int) $honor['sesi_id'] ?></p></div><?= status_badge($honor['status']) ?></div>
    <div class="detail-grid">
        <section class="panel padded-panel" aria-labelledby="honor-details"><h2 id="honor-details">Rincian sesi dan tarif</h2>
            <dl class="key-values">
                <div><dt>Topik</dt><dd><?= e($honor['topik']) ?></dd></div>
                <div><dt>Jenis layanan</dt><dd><?= e(label_service($honor['jenis_layanan'])) ?></dd></div>
                <div><dt>Jadwal sesi</dt><dd><?= e(wib($honor['jadwal_mulai'] ?? null)) ?></dd></div>
                <div><dt>Durasi aktual</dt><dd><?= (int) $honor['durasi_aktual_menit'] ?> menit</dd></div>
                <div><dt>Tarif per jam</dt><dd><?= e(rupiah((int) $honor['tarif_snapshot'])) ?></dd></div>
                <div><dt>Faktor kesulitan</dt><dd><?= e(number_format((float) $honor['faktor_snapshot'], 2, ',', '.')) ?></dd></div>
                <div><dt>Honor tercatat</dt><dd><?= e(wib($honor['dibuat_pada'] ?? null)) ?></dd></div>
            </dl>
        </section>
        <section class="panel padded-panel" aria-labelledby="disbursement-title"><h2 id="disbursement-title">Catatan pembayaran internal</h2><p class="payout-amount"><?= e(rupiah((int) $honor['nominal_rupiah'])) ?></p><p>Pencatatan administratif, tanpa transfer uang melalui aplikasi.</p>
            <?php if (!$canPay): ?>
                <dl class="key-values"><div><dt>Tanggal pembayaran</dt><dd><?= e(wib($honor['dicairkan_pada'] ?? null)) ?></dd></div><div><dt>Petugas</dt><dd><?= e($honor['dicairkan_oleh_nama'] ?? '—') ?></dd></div><div><dt>Catatan</dt><dd><?= e($honor['catatan_pembayaran'] ?? '—') ?></dd></div></dl>
            <?php endif; ?>
            <?php if ($hasProof): ?>
                <div class="actions">
                    <a class="text-link" href="<?= e(url($honorPath . '/bukti?lihat=1')) ?>">Lihat bukti pembayaran</a>
                    <a class="text-link" href="<?= e(url($honorPath . '/bukti')) ?>">Unduh bukti transaksi</a>
                </div>
            <?php endif; ?>
            <?php if ($actor['peran'] === 'ADMIN_MASTER'): ?>
                <form class="form-stack" action="<?= e(url($honorPath . ($canPay ? '/cairkan' : '/bukti'))) ?>" method="post" enctype="multipart/form-data"<?= $canPay ? ' data-confirm="Catat honor ini sudah dibayar? Tindakan ini tidak dapat diulang."' : '' ?>>
                    <?= csrf_field() ?>
                    <?php if ($canPay): ?>
                        <div class="field"><label for="catatan_pembayaran">Catatan pembayaran (opsional)</label><textarea name="catatan_pembayaran" id="catatan_pembayaran" maxlength="500"<?= field_state($errors, 'catatan_pembayaran') ?>><?= e($old['catatan_pembayaran'] ?? '') ?></textarea><?= field_error($errors, 'catatan_pembayaran') ?></div>
                    <?php endif; ?>
                    <div class="field">
                        <label for="bukti_transaksi"><?= $hasProof ? 'Ganti bukti transaksi' : 'Bukti transaksi' ?><?= $canPay ? ' (opsional)' : '' ?></label>
                        <input type="file" id="bukti_transaksi" name="bukti_transaksi" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"<?= $canPay ? '' : ' required' ?><?= field_state($errors, 'bukti_transaksi', 'bukti_transaksi', 'bukti-format') ?>>
                        <small id="bukti-format">PDF, JPG, atau PNG maksimal 5 MB.</small>
                        <?= field_error($errors, 'bukti_transaksi') ?>
                    </div>
                    <button type="submit" class="button button--primary"><?= $canPay ? 'Tandai sudah dibayar' : 'Simpan bukti transaksi' ?><?= ui_icon('check') ?></button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</section>
