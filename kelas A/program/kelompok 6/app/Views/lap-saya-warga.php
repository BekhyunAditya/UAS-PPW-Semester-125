<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor RT - Laporan Saya</title>
    <link rel="icon" type="image/x-icon" href="xlogoweb.png">
    <link rel="stylesheet" href="lap.css">
    <link rel="stylesheet" href="backend.css">
</head>
<body>
    <table>
        <tr>
            <th class="brand">
                <img src="xlogoweb.png" alt="Logo"> Lapor RT
            </th>
            <th class="menu">
                <a href="index.php?page=lap-saya-warga" class="menu-btn active">Laporan Saya</a>
                <a href="index.php?page=lap-buat-warga" class="menu-btn">Buat Laporan</a>
                <a href="index.php?page=home-warga" class="menu-btn">Beranda</a>
                <a href="index.php?page=profil-warga" class="menu-btn">Profil Saya</a>
                <a href="index.php?page=tentang-warga" class="menu-btn">Tentang</a>
            </th>
            <th class="nav">
                <form class="logout-form" method="post" action="index.php?page=logout"><?= csrfField() ?><button class="btn-nav" type="submit">Logout</button></form>
            </th>
        </tr>


        <tr>
            <td colspan="3">
                <div class="wrap">
                    <h1>Laporan saya</h1>
                    <p class="sub">Pantau laporan dan tanggapan pengurus RT.</p>

                    <?php require __DIR__ . "/messages.php"; ?>
<div class="layout"><div class="history"><h3>Riwayat laporan</h3>
<?php foreach ($daftar as $item): ?>
<a class="item <?= $laporan && (int) $laporan['id_laporan'] === (int) $item['id_laporan'] ? 'active' : '' ?>" href="index.php?page=lap-saya-warga&amp;id=<?= (int) $item['id_laporan'] ?>"><strong><?= e($item['judul']) ?></strong><span><?= e($item['nama_kategori']) ?> · <?= e($item['status']) ?></span></a>
<?php endforeach; ?></div>
<?php if ($laporan): ?>
<div class="detail"><h3>Detail laporan</h3><h2><?= e($laporan['judul']) ?></h2>
<div class="info-row"><div><small>Tanggal kejadian</small><b><?= e($laporan['tanggal_kejadian']) ?></b></div><div><small>Tanggal dikirim</small><b><?= e($laporan['tanggal_dibuat']) ?></b></div></div>
<div class="info"><small>Kategori</small><p><?= e($laporan['nama_kategori']) ?></p></div>
<div class="info"><small>Lokasi</small><p><?= e($laporan['lokasi']) ?></p></div>
<div class="info"><small>Keterangan</small><p><?= nl2br(e($laporan['keterangan'])) ?></p></div>
<?php require __DIR__ . '/foto.php'; ?>
<?php require __DIR__ . '/status.php'; ?>
<form method="post" action="index.php?page=lap-saya-warga&amp;id=<?= (int) $laporan['id_laporan'] ?>" onsubmit="return confirm('Hapus laporan ini?');" style="margin-top:18px;">
<?= csrfField() ?><input type="hidden" name="aksi" value="hapus">
<button type="submit" class="btn-hapus">Hapus Laporan</button>
</form>
</div>
<?php else: ?><div class="detail kosong"><p class="kosong-teks">Belum ada laporan</p></div><?php endif; ?>
</div></div></td></tr></table></body></html>
