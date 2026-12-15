<?php

// Cek apakah session sudah berjalan, kalau belum maka session dimulai.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil URL utama aplikasi dan URL untuk mengakses file aset.
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Ambil pesan error yang dikirim dari proses sebelumnya.
$error = isset($error) ? $error : '';

// Kalau belum ada error, cek apakah ada pesan error yang tersimpan di session.
if ($error === '' && !empty($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Ambil email dari session atau dari input form sebelumnya.
$oldEmail = isset($_SESSION['recovery_email'])
    ? $_SESSION['recovery_email']
    : (isset($_POST['email']) ? trim($_POST['email']) : '');

// Ambil data user yang sedang login dari session.
$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;

// Ambil role user untuk menentukan menu yang akan ditampilkan.
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>

  <!-- PENGATURAN HALAMAN DAN CSS -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Password - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/pemulihan_akun.css">
</head>
<body>
  <!-- Navbar -->
  <header class="navbar">
    <div class="logo">
      <a href="<?= $baseUrl ?>?page=landing_page">
        <img src="<?= $assetUrl ?>/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <!-- Menu navigasi utama -->
    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=landing_page" class="active">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>

      <!-- Menampilkan menu sesuai role user -->
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <!-- Menampilkan tombol sesuai status login user -->
    <div class="auth-buttons">
      <?php if ($user): ?>
        <a href="<?= $baseUrl ?>?page=logout" class="btn-daftar">Keluar</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=login" class="btn-masuk">Masuk</a>
        <a href="<?= $baseUrl ?>?page=register" class="btn-daftar">Daftar</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Main Content -->
  <main class="main-wrapper">
    <div class="container content-grid">

      <!-- Left -->
      <!-- Bagian kiri berisi informasi dan ilustrasi SIPENA -->
      <section class="informasi">
        <h1>SIPENA</h1>
        <h2>Sistem Informasi Pendaftaran Seminar</h2>
        <div class="garis"></div>
        <p>Daftar seminar dengan mudah, pantau<br>status pendaftaran, dan dapatkan<br>informasi terbaru seputar seminar.</p>
        <div class="illustration-box">
          <img src="<?= $assetUrl ?>/assets/hero-sipena.png" alt="Ilustrasi SIPENA">
        </div>
      </section>

      <!-- Right -->
      <!-- Bagian kanan berisi form untuk meminta link pemulihan password -->
      <section class="login">
        <h1>Lupa Password</h1>
        <h2 class="subjudul-login">Masukkan email akun untuk menerima link pemulihan</h2>

        <!-- Menampilkan pesan error jika proses pemulihan mengalami kendala -->
        <?php if ($error !== ''): ?>
          <div class="alert-error">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <!-- Form dikirim menggunakan metode POST untuk diproses oleh sistem -->
        <form action="<?= $baseUrl ?>" method="POST">
          <input type="hidden" name="action" value="send_recovery">

          <!-- Input email yang akan digunakan untuk pemulihan akun -->
          <div class="input-box">
            <img src="<?= $assetUrl ?>/assets/logo-email.png" alt="Ikon Email">
            <input
              type="email"
              name="email"
              placeholder="Masukkan email"
              value="<?= htmlspecialchars($oldEmail) ?>"
              required
            >
          </div>

          <!-- Tombol untuk mengirim permintaan link pemulihan -->
          <button type="submit" class="tombol-masuk">
            <span>Kirim link pemulihan</span>
            <img src="<?= $assetUrl ?>/assets/logo-panah-kanan.png" alt="Panah">
          </button>
        </form>

        <!-- Link untuk kembali ke halaman login -->
        <div class="kembali">
          <a href="<?= $baseUrl ?>?page=login">
            <img src="<?= $assetUrl ?>/assets/logo-panah.png" alt="Logo panah">
            <span>Kembali ke Login</span>
          </a>
        </div>
      </section>
    </div>
  </main>
</body>
</html>