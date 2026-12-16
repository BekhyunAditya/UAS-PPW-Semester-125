<?php if (empty($honorRows)): ?>
    <div class="empty-state"><?= ui_icon('wallet') ?><h3>Belum ada honor<?= empty($status) ? '' : ' untuk status ini' ?></h3><p>Honor muncul setelah Admin Operasional menutup sesi.</p></div>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar honor mentor">
        <table><thead><tr><th scope="col">Mentor dan sesi</th><th scope="col">Nominal</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
        <?php foreach ($honorRows as $row): ?>
            <tr><td><strong><?= e($row['mentor_nama']) ?></strong><small>Sesi #<?= (int) $row['sesi_id'] ?> · <?= e($row['topik']) ?></small></td><td class="amount"><?= e(rupiah($row['nominal_rupiah'])) ?></td><td><?= status_badge($row['status']) ?></td><td><a class="text-link" href="<?= e(url('/honor/' . (int) $row['id'])) ?>" aria-label="Detail honor <?= (int) $row['id'] ?>">Lihat detail<?= ui_icon('arrow') ?></a></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
<?php endif; ?>
