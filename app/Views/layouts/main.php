<?php
require_once dirname(__DIR__) . '/components/presentation.php';
$role = $actor['peran'] ?? '';
$workspace = isset($actor) && !in_array($title ?? '', ['Beranda', 'Masuk', 'Daftar', 'Reset Password'], true);
$navigation = [
 '/dashboard'=>['grid','Dashboard'],
] + match($role) {
 'MAHASISWA'=>['/mentoring-hub'=>['people','Mentoring Hub'],'/pengajuan'=>['list','Pengajuan saya'],'/sesi'=>['calendar','Sesi saya'],'/katalog-modul'=>['book','Katalog modul']],
 'DOSEN'=>['/sesi'=>['calendar','Sesi pendampingan'],'/modul'=>['box','Manajemen modul'],'/kategori-akademik'=>['book','Semester dan mata kuliah'],'/kelola-faq'=>['list','Manajemen FAQ'],'/bantuan'=>['people','Bantuan akademik'],'/honor'=>['wallet','Honor pribadi']],
 'ADMIN_MASTER'=>['/pengguna'=>['people','Manajemen pengguna'],'/pengajuan'=>['list','Manajemen pengajuan'],'/sesi'=>['calendar','Manajemen sesi'],'/modul'=>['box','Modul dan stok'],'/kategori-akademik'=>['book','Semester dan mata kuliah'],'/kelola-faq'=>['list','Manajemen FAQ'],'/bantuan'=>['people','User Support'],'/honor'=>['wallet','Rekap honor'],'/audit-log'=>['list','Audit log']],
 default=>[],
};
if ($role) $navigation += ['/faq'=>['list','FAQ'],'/pusat-bantuan'=>['people','Pusat bantuan'],'/profil'=>['people','Profil']];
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
    <link rel="icon" type="image/svg+xml" href="<?= e(url('/assets/favicon.svg')) ?>">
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
                <a href="<?= e(url('/faq')) ?>"<?= ui_active('/faq') ?>>FAQ</a>
                <a href="<?= e(url('/pusat-bantuan')) ?>"<?= ui_active('/pusat-bantuan') ?>>Pusat bantuan</a>
            </nav>
            <div class="actions nav-actions"><?php if (!$actor): ?><a class="text-link" href="<?= e(url('/daftar')) ?>">Daftar</a><?php endif; ?>
            <a class="button button--primary" href="<?= e(url($actor ? '/dashboard' : '/masuk')) ?>"><?= $actor ? 'Buka ruang kerja' : 'Masuk' ?><?= ui_icon('arrow') ?></a></div>
        </div>
    </header>
    <main id="konten">
        <?php if (!empty($flash) || !empty($errors)): ?><div class="wrap public-notice"><?php require dirname(__DIR__) . '/components/notice.php'; ?></div><?php endif; ?>
        <?= $content ?>
    </main>
    <footer class="site-footer"><div class="wrap footer-row"><div><span class="brand"><span class="brand-mark"><?= ui_icon('logo') ?></span>Academic Care</span><p>Proyek UAS Kelompok 1 · Ilmu Komputer UNJ</p></div><nav aria-label="Tautan layanan"><a href="<?= e(url('/mentoring-hub')) ?>">Mentoring Hub</a><a href="<?= e(url('/katalog-modul')) ?>">Katalog modul</a><a href="<?= e(url('/faq')) ?>">FAQ</a><a href="<?= e(url('/pusat-bantuan')) ?>">Pusat bantuan</a></nav></div></footer>
<?php endif; ?>
<dialog id="confirm-action" class="confirmation" aria-labelledby="confirmation-title">
    <h2 id="confirmation-title">Konfirmasi tindakan</h2>
    <p data-confirm-message></p>
    <form method="dialog" class="actions"><button class="button button--secondary" value="cancel" autofocus>Kembali</button><button class="button button--primary" value="confirm">Konfirmasi</button></form>
</dialog>
</body>
</html>
