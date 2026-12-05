<?php
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

$isEdit = isset($seminar) && is_array($seminar) && !empty($seminar);
$idSem = $isEdit && isset($seminar['id_seminar']) ? (int) $seminar['id_seminar'] : 0;

$error = isset($error) ? $error : '';
$oldNama = isset($_POST['nama_seminar']) ? $_POST['nama_seminar'] : ($isEdit && !empty($seminar['nama_seminar']) ? $seminar['nama_seminar'] : '');
$oldPenyelenggara = isset($_POST['penyelenggara']) ? $_POST['penyelenggara'] : ($isEdit && !empty($seminar['penyelenggara']) ? $seminar['penyelenggara'] : '');
$oldKuota = isset($_POST['kuota']) ? $_POST['kuota'] : ($isEdit && isset($seminar['kuota']) ? $seminar['kuota'] : '');
$oldTanggal = isset($_POST['tanggal']) ? $_POST['tanggal'] : ($isEdit && !empty($seminar['tanggal']) ? $seminar['tanggal'] : '');
$oldWaktu = isset($_POST['waktu']) ? $_POST['waktu'] : ($isEdit && !empty($seminar['waktu']) ? $seminar['waktu'] : '');
$oldLokasi = isset($_POST['lokasi']) ? $_POST['lokasi'] : ($isEdit && !empty($seminar['lokasi']) ? $seminar['lokasi'] : '');
$oldDeskripsi = isset($_POST['deskripsi']) ? $_POST['deskripsi'] : ($isEdit && !empty($seminar['deskripsi']) ? $seminar['deskripsi'] : '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIPENA - <?= $isEdit ? 'Edit Seminar' : 'Tambah Seminar' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
  <link href="https://fonts.cdnfonts.com/css/open-sauce-one" rel="stylesheet">
  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/tambah_seminar.css">
</head>
<body>
  <div class="app">
    <aside class="sidebar" id="sidebar">
      <div class="brand" id="brandToggle" title="Klik logo untuk menutup sidebar">
        <img src="/seminar-information-website/SIPENA/public/assets/logo_sipena.png" alt="Logo SIPENA">
      </div>

      <nav class="navigation" aria-label="Navigasi utama">
        <a class="nav-link" href="index.php?page=dashboard">
          <img src="/seminar-information-website/SIPENA/public/assets/dashboard.png" alt="">
          <span>Dashboard</span>
        </a>
        <a class="nav-link active" href="index.php?page=kelola_seminar" aria-current="page">
          <img src="/seminar-information-website/SIPENA/public/assets/kelola_seminar.png" alt="">
          <span>Kelola Seminar</span>
        </a>
        <a class="nav-link" href="index.php?page=kelola_pendaftaran">
          <img src="/seminar-information-website/SIPENA/public/assets/data_peserta.png" alt="">
          <span>Data Peserta</span>
        </a>
        <a class="nav-link" href="index.php?page=kelola_pendaftaran">
          <img src="/seminar-information-website/SIPENA/public/assets/pendaftaran.png" alt="">
          <span>Pendaftaran</span>
        </a>
        <a class="nav-link" href="index.php?page=profile">
          <img src="/seminar-information-website/SIPENA/public/assets/settings.png" alt="">
          <span>Pengaturan</span>
        </a>
      </nav>

      <a class="nav-link logout" href="index.php?page=logout">
        <img src="/seminar-information-website/SIPENA/public/assets/keluar.png" alt="">
        <span>Keluar</span>
      </a>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <div class="topbar-left">
          <button class="menu-button" id="menuButton" type="button"
                  aria-label="Buka atau tutup navigasi" aria-expanded="true">
            <img src="/seminar-information-website/SIPENA/public/assets/menu.png" alt="">
          </button>
          <img class="top-logo" src="/seminar-information-website/SIPENA/public/assets/logo_sipena.png" alt="SIPENA">
        </div>
        <a href="index.php?page=profile" class="profile-button" style="text-decoration:none;">
          <img src="/seminar-information-website/SIPENA/public/assets/profile.png" alt="">
          <span><?= htmlspecialchars($namaPanitia) ?></span>
          <span class="chevron"></span>
        </a>
      </header>

      <section class="content">
        <div class="page-heading">
          <h1><?= $isEdit ? 'Edit Seminar' : 'Tambah Seminar' ?></h1>
          <p>Isi detail kegiatan yang akan ditampilkan kepada peserta.</p>
        </div>

        <?php if ($error !== ''): ?>
          <div style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 14px;">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <form class="seminar-form" action="index.php" method="POST">
          <input type="hidden" name="action" value="<?= $isEdit ? 'update_seminar' : 'store_seminar' ?>">
          <?php if ($isEdit): ?>
            <input type="hidden" name="id_seminar" value="<?= $idSem ?>">
          <?php endif; ?>

          <div class="field full">
            <label for="nama">Nama Kegiatan</label>
            <input id="nama" name="nama_seminar" type="text" placeholder="Masukkan judul seminar" value="<?= htmlspecialchars($oldNama) ?>" required>
          </div>

          <div class="field">
            <label for="penyelenggara">Penyelenggara</label>
            <input id="penyelenggara" name="penyelenggara" type="text" placeholder="Nama fakultas / organisasi" value="<?= htmlspecialchars($oldPenyelenggara) ?>" required>
          </div>
          <div class="field">
            <label for="kuota">Kuota Peserta</label>
            <input id="kuota" name="kuota" type="number" min="1" placeholder="Contoh: 100" value="<?= htmlspecialchars((string) $oldKuota) ?>" required>
          </div>

          <div class="field">
            <label for="tanggal">Tanggal</label>
            <input id="tanggal" name="tanggal" type="text" placeholder="Pilih tanggal pelaksanaan"
                   value="<?= htmlspecialchars($oldTanggal) ?>"
                   onfocus="this.type='date'" onblur="if(!this.value)this.type='text'" required>
          </div>
          <div class="field">
            <label for="waktu">Waktu</label>
            <input id="waktu" name="waktu" type="text" placeholder="Contoh: 09.00 - 12.00 WIB" value="<?= htmlspecialchars($oldWaktu) ?>" required>
          </div>

          <div class="field full">
            <label for="lokasi">Lokasi</label>
            <input id="lokasi" name="lokasi" type="text" placeholder="Masukkan lokasi seminar" value="<?= htmlspecialchars($oldLokasi) ?>" required>
          </div>

          <div class="field full">
            <label for="deskripsi">Deskripsi Seminar</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Tuliskan deskripsi singkat seminar" required><?= htmlspecialchars($oldDeskripsi) ?></textarea>
          </div>

          <div class="form-actions full">
            <a class="button button-cancel" href="index.php?page=kelola_seminar" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Batal</a>
            <button class="button button-primary" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Seminar' ?></button>
          </div>
        </form>
      </section>
    </main>
  </div>

  <script>
    const menuButton = document.getElementById('menuButton');
    const sidebar = document.getElementById('sidebar');

    if (window.innerWidth <= 760) {
      sidebar.classList.add('collapsed');
      menuButton.setAttribute('aria-expanded', 'false');
    }

    function toggleSidebar() {
      sidebar.classList.toggle('collapsed');
      const isOpen = !sidebar.classList.contains('collapsed');
      menuButton.setAttribute('aria-expanded', isOpen);
    }

    menuButton.addEventListener('click', toggleSidebar);

    // Klik logo saat sidebar terbuka untuk menutup sidebar.
    document.getElementById('brandToggle').addEventListener('click', function () {
      if (!sidebar.classList.contains('collapsed')) {
        toggleSidebar();
      }
    });
  </script>
</body>
</html>