<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Lapor RT - Daftar Laporan</title>
    <link rel="icon" type="image/x-icon" href="xlogoweb.png">
    <link rel="stylesheet" href="lap.css">
    <link rel="stylesheet" href="backend.css">
</head>
<body>
    <table class="page">
        <tr>
            <th class="brand">
                <img src="xlogoweb.png" alt="Logo"> Lapor RT
            </th>
            <th class="menu">
                <a href="index.php?page=lap-daftar-pengurus" class="menu-btn active">Daftar Laporan</a>
                <a href="index.php?page=home-pengurus" class="menu-btn">Beranda</a>
                <a href="index.php?page=profil-pengurus" class="menu-btn">Profil Saya</a>
                <a href="index.php?page=tentang-pengurus" class="menu-btn">Tentang</a>
            </th>
            <th class="nav">
                <form class="logout-form" method="post" action="index.php?page=logout"><?= csrfField() ?><button class="btn-nav" type="submit">Logout</button></form>
            </th>
        </tr>

        <tr>
            <td class="isi" colspan="3">
                <div class="wrap">
                    <h1>Daftar laporan warga</h1>
                    <p class="sub">Periksa laporan masuk dan perbarui penanganannya.</p>

                    <div class="list-box">
                        <table class="list">
                            <tr>
                                <th class="c-lap">Laporan</th>
                                <th class="c-pel">Pelapor</th>
                                <th class="c-tgl">Tanggal masuk</th>
                                <th class="c-sts">Status</th>
                                <th class="c-aksi">Aksi</th>
                            </tr>

                            <?php foreach ($daftar as $item): ?>
<tr>
<td><strong><?= e($item['judul']) ?></strong><span>LPR-<?= (int) $item['id_laporan'] ?> · <?= e($item['nama_kategori']) ?></span></td>
<td><strong><?= e($item['nama_lengkap']) ?></strong><span><?= e($item['no_telepon']) ?></span></td>
<td class="tgl"><?= e($item['tanggal_dibuat']) ?></td>
<td><span class="badge <?= e(statusClass($item['status'])) ?>"><?= e($item['status']) ?></span></td>
<td><a class="lihat" href="index.php?page=lap-detail-pengurus&amp;id=<?= (int) $item['id_laporan'] ?>">Lihat detail</a></td>
</tr>
<?php endforeach; ?>
<?php if (!$daftar): ?><tr><td class="kosong" colspan="5">Belum ada laporan</td></tr><?php endif; ?>
</table>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>