<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Lapor RT - Detail Laporan</title>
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
            <td colspan="3">
                <div class="wrap">
                    <a href="index.php?page=lap-daftar-pengurus" class="back">Kembali ke daftar laporan</a>

                    <div class="judul-detail">
                        <small>Detail Laporan</small>
                        <h1><?= e($laporan['judul']) ?></h1>
                    </div>

                    <?php require __DIR__ . "/messages.php"; ?><div class="layout">

                        <div class="kartu">
                            <h3>Informasi laporan</h3>

                            <div class="baris">
                                <div>
                                    <small>Pelapor</small>
                                    <b><?= e($laporan['nama_lengkap']) ?></b>
                                </div>
                                <div>
                                    <small>Tanggal kejadian</small>
                                    <b><?= e($laporan['tanggal_kejadian']) ?></b>
                                </div>
                            </div>

                            <div class="kv">
                                <small>Kategori</small>
                                <b><?= e($laporan['nama_kategori']) ?></b>
                            </div>

                            <div class="kv">
                                <small>Lokasi kejadian</small>
                                <p><?= e($laporan['lokasi']) ?></p>
                            </div>

                            <div class="kv">
                                <small>Keterangan</small>
                                <p><?= nl2br(e($laporan['keterangan'])) ?></p>
                            </div>

                            <div class="kv">
                                <small>Gambar</small>
                                <?php require __DIR__ . '/foto.php'; ?>
                            </div>
                        </div>

                        <?php require __DIR__ . '/status-form.php'; ?>

                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>