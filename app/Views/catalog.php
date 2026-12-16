<?php
$role = $actor['peran'] ?? '';
$canApply = $role === 'MAHASISWA';
$canDownload = in_array($role, ['MAHASISWA', 'MENTOR', 'ADMIN_OPERASIONAL'], true);
?>
<section class="<?= $actor ? 'work-section' : 'public-section wrap' ?>" aria-labelledby="catalog-title">
    <div class="page-heading"><div><h1 id="catalog-title">Katalog modul</h1><p>Lihat judul aktif dan jumlah modul yang tersedia sebelum mengajukan paket.</p></div></div>
    <?php if (empty($modules)): ?>
        <div class="empty-state"><?= ui_icon('book') ?><h2>Belum ada modul aktif</h2><p>Katalog akan diperbarui saat Admin Operasional menambahkan modul.</p></div>
    <?php else: ?>
        <div class="catalog-grid">
        <?php foreach ($modules as $catalogModule): ?>
            <?php $catalogModuleId = (int) $catalogModule['id']; ?>
            <article class="panel catalog-item">
                <div class="book-plate"><span><?= e($catalogModule['kode']) ?></span><?= ui_icon('book') ?></div>
                <div class="catalog-text">
                    <div><h2><?= e($catalogModule['judul']) ?></h2><p><?= e((string) $catalogModule['stok_tersedia']) ?> unit tersedia</p></div>
                    <div class="catalog-actions">
                        <?php if ($catalogModule['stok_tersedia'] > 0 && (!$actor || $canApply)): ?><a class="text-link" href="<?= e(url($canApply ? '/pengajuan/buat?jenis=PAKET_MODUL&modul_id=' . $catalogModuleId : '/masuk')) ?>">Ajukan paket<?= ui_icon('arrow') ?></a><?php endif; ?>
                        <?php if ($canDownload && in_array($catalogModuleId, $modulePdfIds ?? [], true)): ?>
                            <a class="text-link" href="<?= e(url('/modul/' . $catalogModuleId . '/pdf')) ?>" aria-label="Unduh PDF <?= e($catalogModule['judul']) ?>"><?= ui_icon('download') ?>Unduh PDF</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
