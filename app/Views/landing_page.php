<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = 'index.php';

$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIPENA - Sistem Informasi Pendaftaran Seminar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/landing.css?v=1">
  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/navbar.css?v=1">
</head>
<body>
  <!-- Navbar -->
  <header class="navbar">
    <div class="logo">
      <a href="<?= $baseUrl ?>?page=landing_page">
        <img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=landing_page" class="active">Beranda</a>
      <a href="<?= $baseUrl ?>?page=login">Seminar</a>
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <div class="auth-buttons">
      <a href="<?= $baseUrl ?>?page=login" class="btn-masuk">Masuk</a>
      <a href="<?= $baseUrl ?>?page=register" class="btn-daftar">Daftar</a>
    </div>
  </header>

  <!-- Hero -->
  <section class="hero">
    <div class="hero-content">
      <h1>SIPENA</h1>
      <h2>Sistem Informasi<br>Pendaftaran Seminar</h2>
      <p>Temukan, daftar, dan ikuti berbagai<br>seminar menarik dengan mudah<br>dan cepat.</p>
      <a href="<?= $baseUrl ?>?page=seminars" class="btn-seminar">
        Lihat Seminar <span>&#8594;</span>
      </a>
    </div>

    <div class="hero-image">
      <img src="/seminar-information-website/SIPENA/public/assets/hero-sipena.png" alt="Ilustrasi SIPENA">
    </div>
  </section>

  <!-- Features -->
  <section class="features">
    <div class="feature-item">
      <img src="/seminar-information-website/SIPENA/public/assets/icon-calendar.png" alt="Kalender Seminar">
      <p>Informasi Seminar<br>Lengkap &amp; Terbaru</p>
    </div>

    <div class="feature-item">
      <img src="/seminar-information-website/SIPENA/public/assets/data_peserta.png" alt="Pendaftaran Online">
      <p>Pendaftaran Online<br>yang Mudah</p>
    </div>

    <div class="feature-item">
      <img src="/seminar-information-website/SIPENA/public/assets/icon-check-circle.png" alt="Status Pendaftaran">
      <p>Pantau Status<br>Pendaftaran</p>
    </div>
  </section>
</body>
</html>