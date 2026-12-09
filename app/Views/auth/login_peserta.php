<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = 'index.php';
$assetUrl = '/seminar-information-website/SIPENA/public';

// Mengambil pesan dari session
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';

unset($_SESSION['error'], $_SESSION['success']);

$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';

$oldEmail = $_SESSION['old_email'] ?? '';
$oldRole = $_SESSION['old_role'] ?? 'peserta';

unset($_SESSION['old_email'], $_SESSION['old_role']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/login_peserta.css">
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
        <h1>Login ke SIPENA</h1>
        <h2 class="subjudul-login">Pilih jenis akun dan masuk ke sistem</h2>

        <?php if ($success !== ''): ?>
          <div class="alert-success">
            <?= htmlspecialchars($success) ?>
          </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
          <div class="alert-error">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <form action="<?= $baseUrl ?>" method="POST">
          <input type="hidden" name="action" value="login">

          <div class="pilihan-akun">
            <label class="opsi-akun <?= $oldRole === 'peserta' ? 'aktif' : '' ?>">
              <input
                type="radio"
                name="role"
                value="peserta"
                <?= $oldRole === 'peserta' ? 'checked' : '' ?>
                required
              >
              <img src="<?= $assetUrl ?>/assets/logo-peserta.png" alt="Logo Peserta">
              <span>Peserta</span>
            </label>

            <label class="opsi-akun <?= $oldRole === 'penyelenggara' ? 'aktif' : '' ?>">
              <input
                type="radio"
                name="role"
                value="penyelenggara"
                <?= $oldRole === 'penyelenggara' ? 'checked' : '' ?>
              >
              <img src="<?= $assetUrl ?>/assets/logo-penyelenggara.png" alt="Logo Penyelenggara">
              <span>Penyelenggara</span>
            </label>
          </div>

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

          <div class="input-box">
            <img src="<?= $assetUrl ?>/assets/logo-gembok.jpeg" alt="Ikon Gembok">
            <input
              type="password"
              name="password"
              placeholder="Masukkan password"
              required
            >
          </div>

          <a href="<?= $baseUrl ?>?page=pemulihan_akun" class="lupa-password">Lupa Password?</a>

          <button type="submit" class="tombol-masuk">
            <span>Masuk</span>
            <img src="<?= $assetUrl ?>/assets/logo-panah-kanan.png" alt="Panah">
          </button>
        </form>

        <div class="atau">
          <span></span>
          <p>atau</p>
          <span></span>
        </div>

        <a href="<?= $baseUrl ?>?page=register" class="daftar-akun">
          <img src="<?= $assetUrl ?>/assets/logo-daftarakun.png" alt="Ikon Daftar Akun">
          <span>Daftar Akun Baru</span>
        </a>

        <div class="kembali">
          <a href="<?= $baseUrl ?>?page=landing_page">
            <img src="<?= $assetUrl ?>/assets/logo-panah.png" alt="Logo panah">
            <span>Kembali ke Beranda</span>
          </a>
        </div>
      </section>
    </div>
  </main>

  <script>
    const pilihanAkun = document.querySelectorAll('.opsi-akun');

    pilihanAkun.forEach(opsi => {
      opsi.addEventListener('click', function () {
        pilihanAkun.forEach(item => {
          item.classList.remove('aktif');
        });
        this.classList.add('aktif');
        this.querySelector('input').checked = true;
      });
    });
  </script>
</body>
</html>