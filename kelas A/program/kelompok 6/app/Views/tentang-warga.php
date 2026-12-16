<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Lapor RT - Tentang</title>
    <link rel="icon" type="image/x-icon" href="xlogoweb.png">
    <link rel="stylesheet" href="tentang.css">
    <link rel="stylesheet" href="backend.css">
</head>
<body>
    <table class="page">
        <!-- BARIS 1: NAVBAR -->
        <tr>
            <th class="brand">
                <img src="xlogoweb.png" alt="Logo"> Lapor RT
            </th>
            <th class="menu">
                <a href="index.php?page=lap-saya-warga" class="menu-btn">Laporan Saya</a>
                <a href="index.php?page=lap-buat-warga" class="menu-btn">Buat Laporan</a>
                <a href="index.php?page=home-warga" class="menu-btn">Beranda</a>
                <a href="index.php?page=profil-warga" class="menu-btn">Profil Saya</a>
                <a href="index.php?page=tentang-warga" class="menu-btn active">Tentang</a>
            </th>
            <th class="nav">
                <form class="logout-form" method="post" action="index.php?page=logout"><?= csrfField() ?><button class="btn-nav" type="submit">Logout</button></form>
            </th>
        </tr>

        <!-- BARIS 2: ISI -->
        <tr>
            <td colspan="3">
                <div class="wrap">
                    <h1>Tentang Lapor RT</h1>
                    <p class="sub">Kenali layanan pelaporan lingkungan untuk warga dan pengurus RT 006.</p>

                    <!-- KARTU UTAMA -->
                    <div class="kartu">
                        <small class="tag">LINGKUNGAN KITA, TANGGUNG JAWAB BERSAMA</small>
                        <h2>Sampaikan masalah. Pantau penanganannya.</h2>
                        <p>Lapor RT membantu warga menyampaikan masalah di lingkungan kepada pengurus RT. Informasi kejadian, lokasi, dan foto pendukung menjadi dasar bagi pengurus untuk memeriksa laporan dan memperbarui perkembangannya.</p>
                    </div>

                    <!-- ALUR -->
                    <h3 class="judul-alur">Bagaimana alur pelaporannya?</h3>
                    <div class="alur">
                        <div class="kartu langkah">
                            <b class="no">01</b>
                            <h4>Warga membuat laporan</h4>
                            <p>Isi kategori, tanggal, lokasi, dan keterangan kejadian. Tambahkan foto pendukung bila diperlukan.</p>
                        </div>
                        <div class="kartu langkah">
                            <b class="no">02</b>
                            <h4>Pengurus menindaklanjuti</h4>
                            <p>Pengurus memeriksa laporan masuk dan memperbarui status sesuai tahap penanganannya.</p>
                        </div>
                        <div class="kartu langkah">
                            <b class="no">03</b>
                            <h4>Warga memantau perkembangan</h4>
                            <p>Lihat status dan perkembangan penanganan melalui menu Laporan Saya.</p>
                        </div>
                    </div>

                    <!-- UNTUK WARGA -->
                    <div class="kartu untuk">
                        <h3>Untuk warga</h3>
                        <p>Sampaikan laporan dengan jelas dan sesuai kejadian. Lengkapi lokasi agar pengurus lebih mudah menindaklanjutinya.</p>
                        <a href="index.php?page=lap-buat-warga" class="link">Buat Laporan</a>
                        <span class="link">-</span>
                        <a href="index.php?page=lap-saya-warga" class="link">Laporan Saya</a>
                    </div>

                    <!-- CATATAN -->
                    <div class="catatan">
                        Sertakan informasi yang relevan dan hindari membagikan data pribadi yang tidak diperlukan dalam laporan.
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>