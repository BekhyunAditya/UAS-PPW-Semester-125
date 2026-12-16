<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor RT - Buat Laporan</title>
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
                <a href="index.php?page=lap-saya-warga" class="menu-btn">Laporan Saya</a>
                <a href="index.php?page=lap-buat-warga" class="menu-btn active">Buat Laporan</a>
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
                    <a href="index.php?page=lap-saya-warga" class="back">Kembali ke laporan saya</a>
                    <h1>Buat laporan</h1>
                    <p class="sub">Laporkan masalah yang Anda temukan di lingkungan RT.</p>

                    <?php require __DIR__ . "/messages.php"; ?><form class="form-card" method="post" enctype="multipart/form-data"><?= csrfField() ?>
                        <h3>Informasi kejadian</h3>

                        <div class="form-grid">
                            <div class="field">
                                <label for="kategori">Kategori masalah <span style="color: #dc2626;">*</span></label>
                                <select id="kategori" name="id_kategori" required>
<option value="">Pilih kategori masalah</option>
<?php foreach ($kategori as $item): ?>
<option value="<?= (int) $item['id_kategori'] ?>" <?= (string) ($old['id_kategori'] ?? '') === (string) $item['id_kategori'] ? 'selected' : '' ?>><?= e($item['nama_kategori']) ?></option>
<?php endforeach; ?></select>
                            </div>

                            <div class="field">
                                <label for="tanggal">Tanggal kejadian <span style="color: #dc2626;">*</span></label>
                                <input type="date" id="tanggal" name="tanggal_kejadian" max="<?= date('Y-m-d') ?>" value="<?= e($old['tanggal_kejadian'] ?? '') ?>" required>
                                <small class="hint">Pilih tanggal saat masalah terjadi.</small>
                            </div>

                            <div class="field">
                                <label for="judul">Judul laporan <span style="color: #dc2626;">*</span></label>
                                <textarea id="judul" name="judul" maxlength="150" rows="2" placeholder="Tulis judul laporan" required><?= e($old['judul'] ?? '') ?></textarea>
                            </div>

                            <div class="field">
                                <label for="lokasi">Lokasi kejadian <span style="color: #dc2626;">*</span></label>
                                <textarea id="lokasi" name="lokasi" maxlength="255" rows="2" placeholder="Tulis lokasi kejadian" required><?= e($old['lokasi'] ?? '') ?></textarea>
                            </div>

                            <div class="field">
                                <label for="keterangan">Keterangan masalah <span style="color: #dc2626;">*</span></label>
                                <textarea id="keterangan" name="keterangan" maxlength="10000" class="tall" placeholder="Jelaskan masalah yang Anda temukan" required><?= e($old['keterangan'] ?? '') ?></textarea>
                            </div>

                            <div class="field">
                                <label>Foto pendukung <span class="opsional">Opsional</span></label>
                                <label class="upload" for="foto">
                                    <b>Tambah foto</b>
                                    <span>Pilih file JPG atau PNG, maksimal 5 MB per foto.</span>
                                    <small>Maksimal 3 foto</small>
                                    <input type="file" id="foto" name="foto[]" accept=".jpg,.jpeg,.png" multiple>
                                </label>
                            </div>
                        </div>

                        <div class="form-bottom">
                            <label class="cek">
                                <input type="checkbox" name="konfirmasi" value="1" required>
                                Saya sudah memeriksa tanggal, lokasi, dan isi laporan.
                            </label>
                            <button type="submit" class="btn-kirim">Kirim laporan</button>
                        </div>
                    </form>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>