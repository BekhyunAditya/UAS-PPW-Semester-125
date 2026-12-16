<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor RT - Beranda Pengurus</title>
    <link rel="icon" type="image/x-icon" href="xlogoweb.png">
    <link rel="stylesheet" href="home.css">
    <link rel="stylesheet" href="backend.css">
</head>

<body>
    <table>
        <tr>
            <th class="brand">
                <img src="xlogoweb.png" alt="Logo"> Lapor RT
            </th>
            <th class="menu">
                <a href="index.php?page=lap-daftar-pengurus" class="menu-btn">Daftar Laporan</a>
                <a href="index.php?page=home-pengurus" class="menu-btn active">Beranda</a>
                <a href="index.php?page=profil-pengurus" class="menu-btn">Profil Saya</a>
                <a href="index.php?page=tentang-pengurus" class="menu-btn">Tentang</a>
            </th>
            <th class="nav">
                <form class="logout-form" method="post" action="index.php?page=logout"><?= csrfField() ?><button class="btn-nav" type="submit">Logout</button></form>
            </th>
        </tr>

        <tr>
            <td colspan="3">
                <div class="main">
                    <div class="main-text">
                        <h1>Selamat Datang,<br><?= e($user['nama_lengkap']) ?>!</h1>
                        <p>Semoga hari Anda menyenangkan. Mari bersama jaga lingkungan sekitar kita.</p>
                        <a href="index.php?page=lap-daftar-pengurus" class="btn-main">Daftar Laporan</a>
                    </div>
                    <img class="main-img" src="xilustrasi.png" alt="Ilustrasi">
                </div>
            </td>
        </tr>
    </table>
</body>
</html>