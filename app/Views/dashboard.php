<?php
$dashboardRole = $actor['peran'];
$applications = $applications ?? [];
$sessions = $sessions ?? [];
$modules = $modules ?? [];
$honors = $honors ?? [];
$countStatus = static fn(array $rows, string $wanted): int => count(array_filter($rows, static fn(array $row): bool => $row['status'] === $wanted));
[$heading, $summary, $primaryPath, $primaryText, $metrics] = match ($dashboardRole) {
    'MAHASISWA' => ['Ruang belajar Anda', 'Ajukan layanan dan ikuti perkembangan bantuan belajar Anda.', '/pengajuan/buat', 'Ajukan layanan', [[count($applications), 'Pengajuan saya', '/pengajuan', 'list'], [$countStatus($sessions, 'TERJADWAL'), 'Sesi terjadwal', '/sesi', 'calendar'], [$countStatus($applications, 'SELESAI'), 'Layanan selesai', '/pengajuan?status=SELESAI', 'check']]],
    'MENTOR' => ['Ruang kerja mentor', 'Tinjau jadwal dan catat hasil sesi yang telah dimulai.', '/sesi', 'Lihat sesi saya', [[$countStatus($sessions, 'TERJADWAL'), 'Sesi terjadwal', '/sesi', 'calendar'], [$countStatus($sessions, 'TERLAKSANA'), 'Sesi tercatat', '/sesi', 'list'], [$countStatus($sessions, 'SELESAI'), 'Sesi selesai', '/sesi', 'check']]],
    'ADMIN_OPERASIONAL' => ['Ruang kerja operasional', 'Tinjau pengajuan, verifikasi sesi, dan kelola modul cetak.', '/pengajuan', 'Tinjau pengajuan', [[$countStatus($applications, 'DIAJUKAN'), 'Pengajuan baru', '/pengajuan?status=DIAJUKAN', 'list'], [$countStatus($sessions, 'TERLAKSANA'), 'Sesi untuk ditutup', '/sesi', 'calendar'], [count($modules), 'Judul modul', '/modul', 'box']]],
    default => ['Ruang kerja keuangan', 'Tinjau perhitungan honor dan catat pencairan simulasi.', '/honor', 'Lihat daftar honor', [[$countStatus($honors, 'BELUM_DICAIRKAN'), 'Belum dicairkan', '/honor?status=BELUM_DICAIRKAN', 'wallet'], [$countStatus($honors, 'DICAIRKAN'), 'Sudah dicairkan', '/honor?status=DICAIRKAN', 'check']]],
};
?>
<section class="dashboard-hero" aria-labelledby="workspace-heading">
    <div><h1 id="workspace-heading"><?= e($heading) ?></h1><p><?= e($summary) ?></p></div>
    <a class="button button--light" href="<?= e(url($primaryPath)) ?>"><?= e($primaryText) ?><?= ui_icon('arrow') ?></a>
</section>
<div class="metric-row" aria-label="Ringkasan layanan">
    <?php foreach ($metrics as [$count, $label, $href, $symbol]): ?><a class="metric" href="<?= e(url($href)) ?>"><span class="metric-icon"><?= ui_icon($symbol) ?></span><span><strong><?= e((string) $count) ?></strong><small><?= e($label) ?></small></span><?= ui_icon('arrow', 'metric-arrow') ?></a><?php endforeach; ?>
</div>
<section class="panel list-panel">
    <?php if (in_array($dashboardRole, ['MAHASISWA', 'ADMIN_OPERASIONAL'], true)): ?>
        <div class="panel-heading"><h2>Pengajuan terbaru</h2><a class="text-link" href="<?= e(url('/pengajuan')) ?>">Lihat semua<?= ui_icon('arrow') ?></a></div>
        <?php $applicationRows = array_slice($applications, 0, 5); $showApplicant = $dashboardRole === 'ADMIN_OPERASIONAL'; require __DIR__ . '/components/application-table.php'; ?>
    <?php elseif ($dashboardRole === 'MENTOR'): ?>
        <div class="panel-heading"><h2>Agenda sesi</h2><a class="text-link" href="<?= e(url('/sesi')) ?>">Lihat semua<?= ui_icon('arrow') ?></a></div>
        <?php $sessionRows = array_slice($sessions, 0, 5); $sessionPerson = 'mahasiswa_nama'; require __DIR__ . '/components/session-table.php'; ?>
    <?php else: ?>
        <div class="panel-heading"><h2>Honor terbaru</h2><a class="text-link" href="<?= e(url('/honor')) ?>">Lihat semua<?= ui_icon('arrow') ?></a></div>
        <?php $honorRows = array_slice($honors, 0, 5); require __DIR__ . '/components/honor-table.php'; ?>
    <?php endif; ?>
</section>
