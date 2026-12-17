<?php if (empty($applicationRows)): ?>
    <div class="empty-state"><?= ui_icon('list') ?><h3>Belum ada pengajuan</h3><p><?= empty($status) && empty($search) ? 'Pengajuan akan muncul setelah layanan diajukan.' : 'Coba kata kunci atau status lain.' ?></p></div>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar pengajuan">
        <table><thead><tr><th scope="col">Pengajuan</th><?php if ($showApplicant): ?><th scope="col">Mahasiswa</th><?php endif; ?><th scope="col">Status</th><th scope="col">Diajukan</th><th scope="col">Aksi</th></tr></thead><tbody>
        <?php foreach ($applicationRows as $row): ?>
            <tr><td><strong><?= e($row['topik']) ?></strong><small>#<?= (int) $row['id'] ?> · <?= e(label_service($row['jenis_layanan'])) ?></small></td><?php if ($showApplicant): ?><td><?= e($row['mahasiswa_nama'] ?? '—') ?></td><?php endif; ?><td><?= status_badge($row['status']) ?></td><td><?= e(wib($row['dibuat_pada'] ?? null)) ?></td><td><a class="text-link" href="<?= e(url('/pengajuan/' . (int) $row['id'])) ?>" aria-label="Detail pengajuan <?= (int) $row['id'] ?>">Lihat detail<?= ui_icon('arrow') ?></a></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
<?php endif; ?>
