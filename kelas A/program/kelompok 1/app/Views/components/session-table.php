<?php if (empty($sessionRows)): ?>
    <div class="empty-state"><?= ui_icon('calendar') ?><h3>Belum ada sesi</h3><p>Sesi muncul setelah Admin Master mengonfirmasi jadwal.</p></div>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar sesi">
        <table><thead><tr><th scope="col">Sesi</th><th scope="col">Jadwal (WIB)</th><th scope="col"><?= $sessionPerson === 'mahasiswa_nama' ? 'Mahasiswa' : 'Mentor' ?></th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
        <?php foreach ($sessionRows as $row): ?>
            <tr><td><strong><?= e($row['topik']) ?></strong><small>#<?= (int) $row['id'] ?> · <?= e(label_service($row['jenis_layanan'])) ?></small></td><td><?= e(wib($row['jadwal_mulai'])) ?></td><td><?= e($row[$sessionPerson] ?? '—') ?></td><td><?= status_badge($row['status']) ?></td><td><a class="text-link" href="<?= e(url('/sesi/' . (int) $row['id'])) ?>" aria-label="Detail sesi <?= (int) $row['id'] ?>">Lihat detail<?= ui_icon('arrow') ?></a></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
<?php endif; ?>
