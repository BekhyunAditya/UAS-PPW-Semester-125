<?php
require_once dirname(__DIR__) . '/components/presentation.php';
$role = $actor['peran'] ?? '';
$workspace = isset($actor) && !in_array($title ?? '', ['Beranda', 'Masuk'], true);
$navigation = match ($role) {
    'MAHASISWA' => ['/dashboard' => ['grid', 'Ringkasan Mahasiswa'], '/mentoring-hub' => ['people', 'Konsultasi dan Tutoring'], '/katalog-modul' => ['book', 'Katalog Modul'], '/pengajuan' => ['list', 'Pengajuan Saya'], '/sesi' => ['calendar', 'Jadwal Sesi Saya']],
    'MENTOR' => ['/dashboard' => ['grid', 'Ringkasan Mentor'], '/sesi' => ['calendar', 'Sesi yang Ditugaskan'], '/katalog-modul' => ['book', 'Katalog Modul']],
    'ADMIN_OPERASIONAL' => ['/dashboard' => ['grid', 'Ringkasan Operasional'], '/pengajuan' => ['list', 'Daftar Pengajuan'], '/sesi' => ['calendar', 'Jadwal dan Verifikasi Sesi'], '/modul' => ['box', 'Kelola Modul dan Stok']],
    'ADMIN_KEUANGAN' => ['/dashboard' => ['grid', 'Ringkasan Keuangan'], '/honor' => ['wallet', 'Honor dan Bukti Bayar']],
    default => [],
};
?>
<!doctype html>
<html lang="id" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="description" content="Pengajuan pendampingan belajar dan modul cetak untuk mahasiswa Ilmu Komputer UNJ.">
    <meta name="theme-color" content="#123d35">
    <title><?= e($title ?? 'Academic Care') ?> · Academic Care</title>
    <link rel="stylesheet" href="<?= e(url('/css/academic-care.css')) ?>">
    <script src="<?= e(url('/js/academic-care.js')) ?>" defer></script>
</head>
<body class="<?= $workspace ? 'workspace-body' : 'public-body' ?>">
<a class="skip-link" href="#konten">Lewati ke konten</a>
<?php if ($workspace): ?>
<div class="workspace">
    <aside class="rail">
        <a class="brand" href="<?= e(url('/dashboard')) ?>"><span class="brand-mark"><?= ui_icon('logo') ?></span><span>Academic Care</span></a>
        <button class="button rail-toggle" type="button" data-menu-toggle aria-controls="workspace-menu" aria-expanded="false"><?= ui_icon('menu') ?> Menu</button>
        <div class="rail-menu" id="workspace-menu" data-menu>
            <p class="rail-caption"><?= e(label_role($role)) ?></p>
            <nav class="rail-links" aria-label="Ruang kerja">
                <?php foreach ($navigation as $path => [$icon, $label]): ?>
                    <a href="<?= e(url($path)) ?>"<?= ui_active($path, true) ?>><?= ui_icon($icon) ?><?= e($label) ?></a>
                <?php endforeach; ?>
                <a href="<?= e(url('/bantuan')) ?>"<?= ui_active('/bantuan') ?>><?= ui_icon('help') ?>Bantuan</a>
            </nav>
            <div class="rail-bottom">
                <a href="<?= e(url('/beranda')) ?>">Lihat beranda</a>
                <form action="<?= e(url('/keluar')) ?>" method="post"><?= csrf_field() ?><button class="button button--text" type="submit"><?= ui_icon('logout') ?> Keluar</button></form>
            </div>
        </div>
    </aside>
    <div class="workspace-main">
        <header class="workspace-top"><span>Ruang kerja</span><div class="account"><span class="initial" aria-hidden="true"><?= e(mb_substr($actor['nama'], 0, 1)) ?></span><span><?= e($actor['nama']) ?></span></div></header>
        <main class="workspace-content" id="konten">
            <?php require dirname(__DIR__) . '/components/notice.php'; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<?php else: ?>
    <header class="site-header">
        <div class="site-nav wrap">
            <a class="brand" href="<?= e(url('/beranda')) ?>"><span class="brand-mark"><?= ui_icon('logo') ?></span><span>Academic Care</span></a>
            <nav aria-label="Navigasi utama">
                <a href="<?= e(url('/beranda')) ?>"<?= ui_active('/beranda') ?>>Beranda</a>
                <a href="<?= e(url('/mentoring-hub')) ?>"<?= ui_active('/mentoring-hub') ?>>Mentoring Hub</a>
                <a href="<?= e(url('/katalog-modul')) ?>"<?= ui_active('/katalog-modul') ?>>Katalog modul</a>
                <a href="<?= e(url('/bantuan')) ?>"<?= ui_active('/bantuan') ?>>Bantuan</a>
            </nav>
            <a class="button button--primary" href="<?= e(url($actor ? '/dashboard' : '/masuk')) ?>"><?= $actor ? 'Buka ruang kerja' : 'Masuk' ?><?= ui_icon('arrow') ?></a>
        </div>
    </header>
    <main id="konten">
        <?php if (!empty($flash) || !empty($errors)): ?><div class="wrap public-notice"><?php require dirname(__DIR__) . '/components/notice.php'; ?></div><?php endif; ?>
        <?= $content ?>
    </main>
    <footer class="site-footer"><div class="wrap footer-row"><div><span class="brand"><span class="brand-mark"><?= ui_icon('logo') ?></span>Academic Care</span><p>Proyek UAS Kelompok 1 · Ilmu Komputer UNJ</p></div><nav aria-label="Tautan layanan"><a href="<?= e(url('/mentoring-hub')) ?>">Mentoring Hub</a><a href="<?= e(url('/katalog-modul')) ?>">Katalog modul</a></nav></div></footer>
<?php endif; ?>
<dialog id="confirm-action" class="confirmation" aria-labelledby="confirmation-title">
    <h2 id="confirmation-title">Konfirmasi tindakan</h2>
    <p data-confirm-message></p>
    <form method="dialog" class="actions"><button class="button button--secondary" value="cancel" autofocus>Kembali</button><button class="button button--primary" value="confirm">Konfirmasi</button></form>
</dialog>
</body>
</html>
