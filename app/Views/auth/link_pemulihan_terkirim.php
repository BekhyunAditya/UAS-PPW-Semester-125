<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = 'index.php';
$assetUrl = '/seminar-information-website/SIPENA/public';

$recoveryEmail = isset($recoveryEmail)
    ? $recoveryEmail
    : (isset($_SESSION['recovery_email']) ? $_SESSION['recovery_email'] : '');

$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Link Pemulihan Terkirim - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/pemulihan_akun.css">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/navbar.css">
</head>
<body>
  <!-- Navbar -->
  <header class="navbar">
    <div class="logo">
      <a href="<?= $baseUrl ?>?page=landing_page">
        <img src="<?= $assetUrl ?>/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=landing_page" class="active">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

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
      <section class="login">
        <h1>Link Pemulihan Terkirim</h1>

        <h2 class="subjudul-login">
          Cek email kamu untuk memulihkan akun<?php if ($recoveryEmail !== ''): ?><br><strong><?= htmlspecialchars($recoveryEmail) ?></strong><?php endif; ?>
        </h2>

        <a href="<?= $baseUrl ?>?page=login" class="tombol-masuk" style="text-decoration: none;">
          <span>Kembali ke Login</span>
          <img src="<?= $assetUrl ?>/assets/logo-panah-kanan.png" alt="Panah">
        </a>

        <div class="kembali">
          <a href="<?= $baseUrl ?>?page=pemulihan_akun">Kirim Ulang</a>
        </div>
      </section>
    </div>
  </main>
</body>
</html>