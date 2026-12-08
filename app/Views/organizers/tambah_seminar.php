<?php
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

$baseUrl = '/seminar-information-website/SIPENA/index.php';
$assetUrl = '/seminar-information-website/SIPENA/public';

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
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SIPENA - <?= $isEdit ? 'Edit Seminar' : 'Tambah Seminar' ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Bevan&family=Mulish:wght@400;600;700&display=swap"
    rel="stylesheet"
  />

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/dashboard_panitia.css" />
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/tambah_seminar.css" />
</head>
<body class="collapsed">

  <!-- ================= SIDEBAR ================= -->
  <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-header">
      <a href="<?= $baseUrl ?>?page=beranda" aria-label="Beranda SIPENA">
        <img src="<?= $assetUrl ?>/assets/logo.png" alt="Logo SIPENA" class="logo logo-sidebar" />
      </a>
      <button type="button" class="btn-close" id="btnClose" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="menu">
      <a href="<?= $baseUrl ?>?page=dashboard" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/dashboard.png" alt="" aria-hidden="true" />
        <span>Dashboard</span>
      </a>

      <a href="<?= $baseUrl ?>?page=kelola_seminar" class="menu-item active">
        <img src="<?= $assetUrl ?>/assets/kelolaSeminar.png" alt="" aria-hidden="true" />
        <span>Kelola Seminar</span>
      </a>

      <a href="<?= $baseUrl ?>?page=data_peserta" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/dataPeserta.png" alt="" aria-hidden="true" />
        <span>Data Peserta</span>
      </a>

      <a href="<?= $baseUrl ?>?page=kelola_pendaftaran" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/logoDaftar.png" alt="" aria-hidden="true" />
        <span>Pendaftaran</span>
      </a>

      <a href="<?= $baseUrl ?>?page=profile" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/setting.png" alt="" aria-hidden="true" />
        <span>Pengaturan</span>
      </a>
    </nav>

    <a href="<?= $baseUrl ?>?page=logout" class="menu-item menu-exit">
      <img src="<?= $assetUrl ?>/assets/exit.png" alt="" aria-hidden="true" />
      <span>Keluar</span>
    </a>
  </aside>

  <!-- ================= KONTEN UTAMA ================= -->
  <div class="main" id="main">

    <!-- TOPBAR -->
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="btn-burger" id="btnBurger" aria-label="Buka menu" aria-expanded="false">
          <span></span><span></span><span></span>
        </button>
        <a href="<?= $baseUrl ?>?page=beranda" aria-label="Beranda SIPENA">
          <img src="<?= $assetUrl ?>/assets/logo.png" alt="Logo SIPENA" class="logo logo-topbar" />
        </a>
      </div>

      <!-- PROFIL + DROPDOWN -->
      <div class="profile" id="profile">
        <button type="button" class="profile-btn" id="profileBtn" aria-haspopup="true" aria-expanded="false">
          <img src="<?= $assetUrl ?>/assets/profile-icon.jpeg" alt="" class="profile-icon" />
          <span class="profile-name"><?= htmlspecialchars($namaPanitia) ?></span>
          <img src="<?= $assetUrl ?>/assets/dropDown.png" alt="" class="chevron" />
        </button>

        <ul class="dropdown" id="dropdown">
          <li><a href="<?= $baseUrl ?>?page=profile">Profil Panitia (<?= htmlspecialchars($namaPanitia) ?>)</a></li>
          <li><a href="<?= $baseUrl ?>?page=kelola_seminar">Kelola Seminar</a></li>
          <li><a href="<?= $baseUrl ?>?page=data_peserta">Data Peserta</a></li>
          <li><a href="<?= $baseUrl ?>?page=kelola_pendaftaran">Kelola Pendaftaran</a></li>
          <li class="divider"></li>
          <li><a href="<?= $baseUrl ?>?page=logout" class="danger">Keluar</a></li>
        </ul>
      </div>
    </header>

    <!-- ISI HALAMAN -->
    <main class="content">
      <section class="page-header">
        <h1><?= $isEdit ? 'Edit Seminar' : 'Tambah Seminar' ?></h1>
        <p class="subtitle">Isi detail kegiatan yang akan ditampilkan kepada peserta.</p>
      </section>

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
    </main>
  </div>

  <script>
    const body = document.body;
    const btnBurger = document.getElementById('btnBurger');
    const btnClose = document.getElementById('btnClose');

    function setSidebarState(isOpen) {
      body.classList.toggle('collapsed', !isOpen);
      btnBurger.setAttribute('aria-expanded', isOpen);
    }

    btnBurger.addEventListener('click', (e) => {
      e.stopPropagation();
      setSidebarState(body.classList.contains('collapsed'));
    });

    btnClose.addEventListener('click', () => setSidebarState(false));

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !body.classList.contains('collapsed')) {
        setSidebarState(false);
      }
    });

    const profile = document.getElementById('profile');
    const profileBtn = document.getElementById('profileBtn');

    profileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = profile.classList.toggle('open');
      profileBtn.setAttribute('aria-expanded', open);
    });

    document.addEventListener('click', (e) => {
      if (!profile.contains(e.target)) {
        profile.classList.remove('open');
        profileBtn.setAttribute('aria-expanded', 'false');
      }
    });
  </script>
</body>
</html>
