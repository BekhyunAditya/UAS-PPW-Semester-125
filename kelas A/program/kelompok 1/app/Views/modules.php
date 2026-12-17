<section class="work-section" aria-labelledby="modules-title">
    <div class="page-heading"><div><h1 id="modules-title">Modul dan stok</h1><p><?= ($actor['peran']??'')==='DOSEN'?'Kelola materi dan stok modul yang Anda buat.':'Kelola seluruh materi dan saldo persediaan.' ?></p><a class="text-link" href="<?= e(url('/kategori-akademik')) ?>">Semester dan mata kuliah<?= ui_icon('arrow') ?></a></div><a class="button button--primary" href="#tambah-modul"><?= ui_icon('add') ?>Tambah modul</a></div>
    <div class="panel list-panel">
        <?php if (empty($modules)): ?><div class="empty-state"><?= ui_icon('box') ?><h2>Belum ada modul</h2><p>Tambah judul modul untuk mulai mencatat persediaan.</p></div><?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar modul dan saldo">
                <table><thead><tr><th scope="col">Modul</th><th scope="col">Fisik</th><th scope="col">Terreservasi</th><th scope="col">Tersedia</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
                    <?php foreach ($modules as $row): ?><tr><td><strong><?= e($row['judul']) ?></strong><small><?= e($row['kode'].' · '.$row['semester_nama'].' / '.$row['mata_kuliah_nama']) ?></small></td><td><?= (int) $row['stok_fisik'] ?></td><td><?= (int) $row['stok_terreservasi'] ?></td><td class="amount"><?= (int) $row['stok_tersedia'] ?></td><td><?= status_badge($row['aktif'] ? 'AKTIF' : 'NONAKTIF') ?></td><td><a class="text-link" href="<?= e(url('/modul/' . (int) $row['id'])) ?>" aria-label="Detail modul <?= e($row['kode']) ?>">Lihat detail<?= ui_icon('arrow') ?></a></td></tr><?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endif; ?>
    </div>
    <section class="panel padded-panel form-panel" id="tambah-modul" aria-labelledby="add-module-title">
        <h2 id="add-module-title">Modul baru</h2><p>Saldo awal nol. Tambahkan unit melalui pencatatan stok masuk.</p>
        <form class="form-stack" action="<?= e(url('/modul')) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <?php $fieldPrefix = 'baru'; $editModule = []; require __DIR__ . '/components/module-fields.php'; ?>
            <button class="button button--primary" type="submit">Simpan modul<?= ui_icon('check') ?></button>
        </form>
    </section>
</section>
