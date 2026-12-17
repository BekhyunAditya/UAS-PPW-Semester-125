<?php
$actionLabels = [
    'BUAT' => 'Pengajuan dibuat', 'TOLAK' => 'Pengajuan ditolak', 'JADWALKAN' => 'Sesi dijadwalkan',
    'RESERVASI' => 'Modul direservasi', 'SERAHKAN' => 'Modul diserahkan', 'BATALKAN' => 'Layanan dibatalkan',
    'CATAT_TERLAKSANA' => 'Pelaksanaan dicatat', 'TUTUP_SESI' => 'Sesi ditutup',
];
?>
<?php if (empty($history)): ?><p class="muted">Riwayat layanan belum tersedia.</p><?php else: ?>
    <ol class="timeline">
        <?php foreach ($history as $event): ?>
            <li>
                <strong><?= e($actionLabels[$event['aksi']] ?? label_status($event['aksi'])) ?></strong>
                <small><?= e(wib($event['terjadi_pada'] ?? null)) ?><?php if (!empty($event['aktor_nama'])): ?> · <?= e($event['aktor_nama']) ?><?php endif; ?></small>
                <div class="timeline-status"><?= status_badge($event['status_pengajuan_akhir']) ?><?php if (!empty($event['status_sesi_akhir'])): ?><span>Sesi <?= e(strtolower(label_status($event['status_sesi_akhir']))) ?></span><?php endif; ?></div>
                <?php if (!empty($event['alasan'])): ?><p class="preserve-lines"><?= e($event['alasan']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
