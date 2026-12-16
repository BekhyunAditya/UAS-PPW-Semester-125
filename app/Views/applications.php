<?php $ownList = $actor['peran'] === 'MAHASISWA'; ?>
<section class="work-section" aria-labelledby="application-list-title">
    <div class="page-heading"><div><h1 id="application-list-title"><?= $ownList ? 'Pengajuan saya' : 'Daftar pengajuan' ?></h1><p><?= $ownList ? 'Pantau status layanan, jadwal dosen, dan reservasi modul Anda.' : 'Tinjau permintaan dan pilih tindakan sesuai status pengajuan.' ?></p></div><?php if ($ownList): ?><a class="button button--primary" href="<?= e(url('/pengajuan/buat')) ?>"><?= ui_icon('add') ?> Ajukan layanan</a><?php endif; ?></div>
    <div class="panel list-panel">
        <form class="filter-row" action="<?= e(url('/pengajuan')) ?>" method="get" role="search" aria-label="Saring pengajuan">
            <div class="field"><label for="search">Cari pengajuan</label><input id="search" type="search" name="q" value="<?= e($search ?? '') ?>" maxlength="120" placeholder="Cari topik atau nomor"></div>
            <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">Semua status</option><?php foreach (['DIAJUKAN','TERJADWAL','TERESERVASI','SELESAI','DITOLAK','DIBATALKAN'] as $filterStatus): ?><option value="<?= e($filterStatus) ?>"<?= ($status ?? '') === $filterStatus ? ' selected' : '' ?>><?= e(label_status($filterStatus)) ?></option><?php endforeach; ?></select></div>
            <button type="submit" class="button button--secondary">Saring</button>
            <?php if (!empty($search) || !empty($status)): ?><a class="button button--text" href="<?= e(url('/pengajuan')) ?>">Hapus saringan</a><?php endif; ?>
        </form>
        <?php $applicationRows = $applications; $showApplicant = !$ownList; require __DIR__ . '/components/application-table.php'; ?>
    </div>
</section>
