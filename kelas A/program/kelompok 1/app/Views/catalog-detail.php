<?php $canApply=($actor['peran']??'')==='MAHASISWA'; ?>
<section class="<?= $actor?'work-section':'public-section wrap' ?>" aria-labelledby="catalog-detail-title">
    <nav aria-label="Breadcrumb"><a class="text-link" href="<?= e(url('/katalog-modul')) ?>">Katalog modul</a> / <a class="text-link" href="<?= e(url('/katalog-modul?semester_id='.(int)$module['semester_id'])) ?>"><?= e($module['semester_nama']) ?></a> / <a class="text-link" href="<?= e(url('/katalog-modul?semester_id='.(int)$module['semester_id'].'&mata_kuliah_id='.(int)$module['mata_kuliah_id'])) ?>"><?= e($module['mata_kuliah_nama']) ?></a></nav>
    <div class="page-heading"><div><p class="eyebrow"><?= e($module['kode']) ?></p><h1 id="catalog-detail-title"><?= e($module['judul']) ?></h1><p>Modul cetak untuk pendampingan belajar. Gratis untuk mahasiswa.</p></div><?= status_badge('AKTIF') ?></div>
    <div class="detail-grid detail-grid--equal"><section class="panel padded-panel"><h2>Materi pembelajaran</h2><p><?= nl2br(e($module['deskripsi']??'Deskripsi materi akan diperbarui oleh pengelola.')) ?></p><dl class="detail-list"><div><dt>Semester</dt><dd><?= e($module['semester_nama']) ?></dd></div><div><dt>Mata kuliah</dt><dd><?= e($module['mata_kuliah_nama']) ?></dd></div><div><dt>Ditambahkan</dt><dd><?= e(wib($module['dibuat_pada'])) ?></dd></div></dl>
        <?php if ($hasPdf): ?>
            <?php $pdfPath = '/katalog-modul/' . (int) $module['id'] . '/pdf'; ?>
            <div class="actions">
                <a class="button button--secondary" href="<?= e(url($pdfPath . '?lihat=1')) ?>">Lihat PDF modul</a>
                <a class="text-link" href="<?= e(url($pdfPath)) ?>">Unduh PDF modul</a>
            </div>
        <?php endif; ?>
    </section>
    <section class="panel padded-panel"><h2>Ketersediaan modul</h2><p><strong><?= (int)$module['stok_tersedia'] ?> unit</strong> tersedia untuk diajukan.</p><p>Permintaan mengikuti persetujuan pengelola dan reservasi persediaan. Tidak ada checkout atau pembayaran mahasiswa.</p><?php if((int)$module['stok_tersedia']>0 && (!$actor||$canApply)): ?><a class="button button--primary" href="<?= e(url($canApply?'/pengajuan/buat?jenis=PAKET_MODUL&modul_id='.(int)$module['id']:'/masuk')) ?>"><?= $canApply?'Ajukan modul':'Masuk untuk mengajukan' ?><?= ui_icon('arrow') ?></a><?php elseif((int)$module['stok_tersedia']===0): ?><p>Stok belum tersedia. Hubungi pengelola melalui <a class="text-link" href="<?= e(url('/pusat-bantuan')) ?>">Pusat Bantuan</a>.</p><?php endif; ?></section></div>
</section>
