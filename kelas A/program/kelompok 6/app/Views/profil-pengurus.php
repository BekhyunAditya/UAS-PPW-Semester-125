<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8">
    <title>Lapor RT - Profil Saya</title>
    <link rel="icon" type="image/x-icon" href="xlogoweb.png">
    <link rel="stylesheet" href="profil.css">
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
                <a href="index.php?page=home-pengurus" class="menu-btn">Beranda</a>
                <a href="index.php?page=profil-pengurus" class="menu-btn active">Profil Saya</a>
                <a href="index.php?page=tentang-pengurus" class="menu-btn">Tentang</a>
            </th>
            <th class="nav">
                <form class="logout-form" method="post" action="index.php?page=logout"><?= csrfField() ?><button class="btn-nav" type="submit">Logout</button></form>
            </th>
        </tr>

        <tr>
            <td colspan="3">
                <div class="wrap">
                    <h1>Profil Saya</h1>
                    <p class="sub">Kelola informasi pribadi dan akun Anda sebagai pengurus RT 006.</p>

                    <div class="layout">

                        <div class="akun">
                            <small class="tag">AKUN PENGURUS</small>
                            <h2><?= e($user['nama_lengkap']) ?></h2>
                            <p class="rt">Pengurus RT 006</p>

                            <div class="akun-info">
                                <small>Wilayah</small>
                                <b>RT 006</b>
                            </div>
                            <div class="akun-info">
                                <small>Jabatan</small>
                                <b>Pengurus RT</b>
                            </div>
                            <div class="akun-info">
                                <small>Username</small>
                                <b><?= e($user['username']) ?></b>
                            </div>

                            <div class="akses">
                                <b>Akses pengurus</b>
                                <p>Periksa laporan warga dan perbarui penangannya melalui Daftar Laporan.</p>
                            </div>
                        </div>

                        <form class="form-card profil" method="post"><?= csrfField() ?><?php require __DIR__ . "/messages.php"; ?>
                            <h3>Informasi pribadi</h3>
                            <p class="note">Pastikan nama dan kontak Anda selalu diperbarui.</p>

                            <div class="form-grid">
                                <div class="field">
                                    <label for="nama">Nama lengkap<a style="color: red;"> *</a></label>
                                    <input type="text" id="nama" name="nama_lengkap" maxlength="100" value="<?= e($old['nama_lengkap'] ?? '') ?>" placeholder="Masukkan nama lengkap Anda" required>
                                </div>
                                <div class="field">
                                    <label for="username">Username<a style="color: red;"> *</a></label>
                                    <input type="text" id="username" name="username" maxlength="50" value="<?= e($old['username'] ?? '') ?>" placeholder="Masukkan username Anda" required>
                                </div>
                                <div class="field">
                                    <label for="email">Email<a style="color: red;"> *</a></label>
                                    <input type="email" id="email" name="email" maxlength="100" value="<?= e($old['email'] ?? '') ?>" placeholder="Masukkan email Anda" required>
                                </div>
                                <div class="field">
                                    <label for="telp">No. telepon<a style="color: red;"> *</a></label>
                                    <input type="tel" id="telp" name="no_telepon" maxlength="15" value="<?= e($old['no_telepon'] ?? '') ?>" placeholder="Masukkan nomor telepon Anda" required>
                                </div>
                            </div>

                            <div class="form-bottom">
                                <span class="note">Perubahan berlaku untuk akun Anda.</span>
                                <button type="submit" class="btn-kirim">Simpan perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>