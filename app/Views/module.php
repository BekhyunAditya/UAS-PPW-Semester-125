<?php
$moduleId = (int) $module['id'];
$modulePath = '/modul/' . $moduleId;
$movements = $module['mutasi'] ?? [];
$mayDelete = $module['can_delete'] ?? ((int) $module['stok_fisik'] === 0 && empty($movements));
?>
<section class="work-section" aria-labelledby="module-title">
    <a class="text-link back-link" href="<?= e(url('/modul')) ?>"><?= ui_icon('back') ?>Modul dan stok</a>
    <div class="page-heading"><div><h1 id="module-title"><?= e($module['judul']) ?></h1><p>Kode modul <?= e($module['kode']) ?></p></div><?= status_badge($module['aktif'] ? 'AKTIF' : 'NONAKTIF') ?></div>
    <dl class="balances" aria-label="Saldo persediaan"><div><dt>Stok fisik</dt><dd><?= (int) $module['stok_fisik'] ?> <small>unit</small></dd></div><div><dt>Stok terreservasi</dt><dd><?= (int) $module['stok_terreservasi'] ?> <small>unit</small></dd></div><div><dt>Stok tersedia</dt><dd><?= (int) $module['stok_tersedia'] ?> <small>unit</small></dd></div></dl>
    <div class="detail-grid detail-grid--equal">
        <section class="panel padded-panel" aria-labelledby="edit-module-title">
            <h2 id="edit-module-title">Data modul</h2>
            <form class="form-stack" action="<?= e(url($modulePath . '/ubah')) ?>" method="post">
                <?= csrf_field() ?>
                <?php $fieldPrefix = 'ubah'; $editModule = $module; require __DIR__ . '/components/module-fields.php'; ?>
                <button class="button button--primary" type="submit">Simpan perubahan</button>
            </form>
            <?php if ($mayDelete): ?><form class="action-form" action="<?= e(url($modulePath . '/hapus')) ?>" method="post" data-confirm="Hapus judul modul ini? Tindakan ini tidak dapat dibatalkan."><?= csrf_field() ?><button class="button button--danger" type="submit">Hapus modul</button></form><?php endif; ?>
        </section>
        <section class="panel padded-panel" aria-labelledby="stock-title">
            <h2 id="stock-title">Stok masuk</h2><p>Catat jumlah unit fisik yang diterima.</p>
            <a class="text-link help-link" href="<?= e(url('/bantuan#modul')) ?>"><?= ui_icon('help') ?>Panduan PDF dan stok modul</a>
            <form class="form-stack" action="<?= e(url($modulePath . '/stok')) ?>" method="post">
                <?= csrf_field() ?><input type="hidden" name="ref_masuk" value="<?= e($stockRef) ?>"><?= field_error($errors, 'ref_masuk') ?>
                <div class="field"><label for="jumlah">Jumlah unit</label><input type="number" id="jumlah" name="jumlah" min="1" max="4294967295" required value="<?= e((string) ($old['jumlah'] ?? '')) ?>"<?= field_state($errors, 'jumlah') ?>><?= field_error($errors, 'jumlah') ?></div>
                <button class="button button--primary" type="submit">Catat stok masuk<?= ui_icon('add') ?></button>
            </form>
        </section>
    </div>
    <?php if (($actor['peran'] ?? '') === 'ADMIN_OPERASIONAL'): ?>
        <?php
        $pdfAttachment = $modulePdf ?? null;
        $pdfFieldId = 'module-pdf';
        $pdfHeading = 'PDF modul';
        $pdfDownload = 'Unduh PDF modul';
        $pdfEmpty = 'PDF untuk modul ini belum tersedia di katalog.';
        $pdfPath = $modulePath . '/pdf';
        require __DIR__ . '/components/pdf-upload.php';
        ?>
    <?php endif; ?>
    <section class="panel list-panel" aria-labelledby="movements-title">
        <div class="panel-heading"><h2 id="movements-title">Riwayat mutasi stok</h2></div>
        <?php if (empty($movements)): ?><div class="empty-state"><?= ui_icon('box') ?><h3>Belum ada mutasi stok</h3><p>Perubahan persediaan akan tercatat di sini.</p></div><?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Riwayat mutasi stok"><table><thead><tr><th scope="col">Jenis mutasi</th><th scope="col">Jumlah</th><th scope="col">Fisik</th><th scope="col">Terreservasi</th><th scope="col">Petugas</th><th scope="col">Waktu (WIB)</th></tr></thead><tbody>
                <?php foreach ($movements as $movement): ?>
                    <?php [$physical, $reserved] = match ($movement['jenis']) { 'MASUK' => [1, 0], 'RESERVASI' => [0, 1], 'LEPAS' => [0, -1], 'SERAH' => [-1, -1], default => [0, 0] }; $units = (int) $movement['jumlah']; ?>
                    <tr><td><strong><?= e(label_status($movement['jenis'])) ?></strong><?php if ($movement['reservasi_id'] ?? null): ?><small>Pengajuan #<?= (int) $movement['reservasi_id'] ?></small><?php endif; ?></td><td><?= $units ?> unit</td><td><?= e(sprintf('%+d', $physical * $units)) ?></td><td><?= e(sprintf('%+d', $reserved * $units)) ?></td><td><?= e($movement['petugas_nama'] ?? '—') ?></td><td><?= e(wib($movement['terjadi_pada'])) ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
</section>
