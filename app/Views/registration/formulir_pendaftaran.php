<?php

// Cek apakah session sudah berjalan, kalau belum maka session dimulai.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil URL utama aplikasi dan URL untuk mengakses file aset.
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Ambil data user yang sedang login dari session.
$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;

// Ambil role user untuk menentukan menu yang akan ditampilkan.
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';

// Ambil data nama, email, dan nomor telepon user dari session.
$namaUserSession = ($user && !empty($user['nama'])) ? $user['nama'] : '';
$emailUserSession = ($user && !empty($user['email'])) ? $user['email'] : '';
$hpUserSession = ($user && !empty($user['no_telepon']))
    ? $user['no_telepon']
    : (($user && !empty($user['hp'])) ? $user['hp'] : '');

// Ambil NIM atau NIP user, dengan alternatif menggunakan field nim.
$nimUserSession = ($user && !empty($user['nim_nip']))
    ? $user['nim_nip']
    : (($user && !empty($user['nim'])) ? $user['nim'] : '');

// Ambil ID seminar dari URL atau dari data POST.
$idParam = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id_seminar']) ? (int) $_POST['id_seminar'] : 0);

// Cek apakah data seminar sudah tersedia dan berbentuk array.
if (!isset($seminar) || !is_array($seminar)) {

    // Kalau model seminar tersedia dan ID seminar valid, ambil data berdasarkan ID.
    if (isset($seminarModel) && is_object($seminarModel) && $idParam > 0 && method_exists($seminarModel, 'getById')) {
        $seminar = $seminarModel->getById($idParam);
    } else {

        // Kalau data tidak tersedia, gunakan array kosong.
        $seminar = array();
    }
}

// Ambil detail seminar yang akan ditampilkan pada formulir.
$idSem = isset($seminar['id_seminar']) ? (int) $seminar['id_seminar'] : $idParam;
$namaSem = !empty($seminar['nama_seminar']) ? $seminar['nama_seminar'] : 'Seminar Inovasi Digital dalam Pelayanan Publik';
$tglSem = !empty($seminar['tanggal']) ? $seminar['tanggal'] : '25 November 2026';
$waktuSem = !empty($seminar['waktu']) ? $seminar['waktu'] : '08.00 - 12.00 WIB';
$lokasiSem = !empty($seminar['lokasi']) ? $seminar['lokasi'] : 'Aula Latief GDS Kampus A UNJ';

// Ambil pesan error yang dikirim dari proses sebelumnya.
$error = isset($error) ? $error : '';

// Kalau belum ada error, cek apakah ada pesan error yang tersimpan di session.
if ($error === '' && !empty($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Isi data formulir menggunakan input sebelumnya atau data user yang sedang login.
$oldNama = isset($_POST['nama']) ? $_POST['nama'] : $namaUserSession;
$oldNim = isset($_POST['nim']) ? $_POST['nim'] : $nimUserSession;
$oldEmail = isset($_POST['email']) ? $_POST['email'] : $emailUserSession;
$oldTelepon = isset($_POST['telepon']) ? $_POST['telepon'] : $hpUserSession;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  
  <!-- PENGATURAN HALAMAN DAN CSS -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formulir Pendaftaran - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/formulir_pendaftaran.css">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/navbar.css">
</head>
<body>
  <!-- Navbar -->
  <header class="navbar">
    <div class="logo">
      <a href="<?= $baseUrl ?>?page=beranda">
        <img src="<?= $assetUrl ?>/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <!-- Menu navigasi utama -->
    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=beranda">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars" class="active">Seminar</a>

      <!-- Menampilkan menu sesuai role user -->
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <!-- Menampilkan menu akun jika user sudah login -->
    <?php if ($user): ?>
      <div class="account-menu">
        <input type="checkbox" id="account-toggle" class="account-checkbox">

        <!-- Tombol untuk membuka dropdown akun -->
        <label for="account-toggle" class="account-trigger">
          <img src="<?= $assetUrl ?>/assets/account-icon.png" alt="Akun" class="account-avatar">
          <img src="<?= $assetUrl ?>/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
        </label>

        <!-- Isi dropdown akun -->
        <div class="account-dropdown">
          <a href="<?= $baseUrl ?>?page=profile">Profil Saya<?= $namaUserSession !== '' ? ' (' . htmlspecialchars($namaUserSession) . ')' : '' ?></a>
          <a href="<?= $baseUrl ?>?page=logout" class="logout-link">Keluar</a>
        </div>
      </div>
    <?php else: ?>

      <!-- Menampilkan tombol masuk dan daftar jika belum login -->
      <div class="auth-buttons">
        <a href="<?= $baseUrl ?>?page=login" class="btn-masuk">Masuk</a>
        <a href="<?= $baseUrl ?>?page=register" class="btn-daftar">Daftar</a>
      </div>
    <?php endif; ?>
  </header>

  <!-- Main Content -->
  <main class="main-wrapper">
    <div class="container">

      <!-- Breadcrumb -->
      <!-- Menampilkan posisi halaman agar user tahu sedang berada di bagian mana -->
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= $baseUrl ?>?page=beranda">Beranda</a>
        <span>/</span>
        <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>
        <span>/</span>
        <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= $idSem ?>">Detail</a>
        <span>/</span>
        <a href="<?= $baseUrl ?>?page=formulir_pendaftaran&id=<?= $idSem ?>" class="current">Formulir Pendaftaran</a>
      </nav>

      <h1>Formulir Pendaftaran</h1>

      <!-- Menampilkan pesan error jika proses pendaftaran mengalami kendala -->
      <?php if ($error !== ''): ?>
        <div class="alert-error">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <!-- Form dikirim menggunakan metode POST untuk diproses oleh sistem -->
      <form action="<?= $baseUrl ?>" method="POST" class="konten-pendaftaran">
        <input type="hidden" name="action" value="register_seminar">
        <input type="hidden" name="id_seminar" value="<?= $idSem ?>">

        <!-- Formulir Kiri -->
        <!-- Bagian ini digunakan untuk mengisi data peserta seminar -->
        <section class="formulir">
          <h2>Data Peserta</h2>

          <!-- Input nama lengkap peserta -->
          <div class="input-form">
            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($oldNama) ?>" required>
          </div>

          <!-- Input NIM atau NIP peserta -->
          <div class="input-form">
            <label for="nim">NIM / NIP</label>
            <input type="text" id="nim" name="nim" placeholder="Masukkan NIM atau NIP" value="<?= htmlspecialchars($oldNim) ?>" required>
          </div>

          <!-- Input email aktif peserta -->
          <div class="input-form">
            <label for="email">Email Aktif</label>
            <input type="email" id="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($oldEmail) ?>" required>
          </div>

          <!-- Input nomor telepon peserta -->
          <div class="input-form">
            <label for="telepon">Nomor Telepon</label>
            <input type="tel" id="telepon" name="telepon" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($oldTelepon) ?>" required>
          </div>

          <!-- Menampilkan nama seminar yang sedang dipilih -->
          <div class="input-form">
            <label for="seminar">Seminar yang dipilih</label>
            <input type="text" id="seminar" name="seminar" value="<?= htmlspecialchars($namaSem) ?>" readonly>
          </div>
        </section>

        <!-- Bagian ini menampilkan detail seminar dan tombol konfirmasi -->
        <aside class="bagian-kanan">
          <section class="ringkasan">
            <h2>Ringkasan Pendaftaran</h2>

            <!-- Menampilkan nama seminar -->
            <p class="nama-seminar">
              <?= htmlspecialchars($namaSem) ?>
            </p>

            <!-- Menampilkan tanggal, waktu, dan lokasi seminar -->
            <div class="detail-seminar">
              <div class="detail-row">
                <img src="<?= $assetUrl ?>/assets/icon-calendar.png" alt="Tanggal">
                <span><?= htmlspecialchars($tglSem) ?></span>
              </div>
              <div class="detail-row">
                <img src="<?= $assetUrl ?>/assets/icon-clock.png" alt="Waktu">
                <span><?= htmlspecialchars($waktuSem) ?></span>
              </div>
              <div class="detail-row">
                <img src="<?= $assetUrl ?>/assets/icon-location.png" alt="Lokasi">
                <span><?= htmlspecialchars($lokasiSem) ?></span>
              </div>
            </div>
          </section>

          <!-- Tombol untuk mengirim dan mengonfirmasi pendaftaran seminar -->
          <button type="submit" class="tombol-konfirmasi">
            Konfirmasi Pendaftaran
          </button>
        </aside>
      </form>
    </div>
  </main>
</body>
</html>