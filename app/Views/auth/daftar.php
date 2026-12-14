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

// Ambil pesan error yang dikirim dari proses sebelumnya.
$error = isset($error) ? $error : '';

// Kalau belum ada error, cek apakah ada pesan error yang tersimpan di session.
if ($error === '' && !empty($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Ambil kembali data yang sebelumnya diisi user supaya tidak perlu mengisi ulang kalau terjadi error.
$oldNama = isset($_POST['nama']) ? $_POST['nama'] : '';
$oldEmail = isset($_POST['email']) ? $_POST['email'] : '';
$oldHp = isset($_POST['no_telepon']) ? $_POST['no_telepon'] : (isset($_POST['hp']) ? $_POST['hp'] : '');
$oldInstansi = isset($_POST['instansi']) ? $_POST['instansi'] : '';
$oldRole = isset($_POST['role']) ? $_POST['role'] : (isset($_POST['jenis_akun']) ? $_POST['jenis_akun'] : 'peserta');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  
  <!-- PENGATURAN HALAMAN DAN CSS -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/daftar.css">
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

      <!-- Menampilkan menu sesuai role user -->
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <!-- Tombol masuk dan daftar -->
    <div class="auth-buttons">
      <a href="<?= $baseUrl ?>?page=login" class="btn-masuk">Masuk</a>
      <a href="<?= $baseUrl ?>?page=register" class="btn-daftar active">Daftar</a>
    </div>
  </header>

  <!-- Main Content -->
  <main class="main-wrapper">
    <div class="container content-grid">

      <!-- Left -->
      <!-- Bagian kiri berisi informasi dan ilustrasi SIPENA -->
      <section class="left-info">
        <h1>SIPENA</h1>
        <h2>Sistem Informasi<br>Pendaftaran Seminar</h2>
        <div class="yellow-line"></div>
        <p>Daftar seminar dengan mudah, pantau<br>status pendaftaran, dan dapatkan<br>informasi terbaru seputar seminar.</p>
        <div class="illustration-box">
          <img src="<?= $assetUrl ?>/assets/hero-sipena.png" alt="Ilustrasi SIPENA">
        </div>
      </section>

      <!-- Right -->
      <!-- Bagian kanan berisi form pendaftaran akun -->
      <section class="form-card">
        <div class="card-header">
          <img src="<?= $assetUrl ?>/assets/pendaftaran.png" alt="Icon Daftar" class="header-icon">
          <h2>Daftar Akun</h2>
        </div>

        <!-- Menampilkan pesan error kalau proses pendaftaran gagal -->
        <?php if ($error !== ''): ?>
          <div class="alert-error">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <!-- Form dikirim menggunakan metode POST untuk diproses oleh sistem -->
        <form action="<?= $baseUrl ?>" method="POST">
          <input type="hidden" name="action" value="register">

          <div class="form-grid">
            <!-- Nama Lengkap -->
            <div class="form-group">
              <label for="nama">Nama Lengkap</label>
              <div class="input-wrapper">
                <img src="<?= $assetUrl ?>/assets/user.png" alt="Icon User" class="input-icon">
                <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($oldNama) ?>" required>
              </div>
            </div>

            <!-- Email -->
            <div class="form-group">
              <label for="email">Email</label>
              <div class="input-wrapper">
                <img src="<?= $assetUrl ?>/assets/mail.png" alt="Icon Email" class="input-icon">
                <input type="email" id="email" name="email" placeholder="Masukkan email aktif" value="<?= htmlspecialchars($oldEmail) ?>" required>
              </div>
            </div>

            <!-- No HP -->
            <div class="form-group">
              <label for="hp">Nomor Telepon</label>
              <div class="input-wrapper">
                <img src="<?= $assetUrl ?>/assets/phone.png" alt="Icon Telepon" class="input-icon">
                <input type="tel" id="hp" name="no_telepon" placeholder="Contoh: 081234567890" value="<?= htmlspecialchars($oldHp) ?>" required>
              </div>
            </div>

            <!-- Instansi -->
            <div class="form-group">
              <label for="instansi">Instansi</label>
              <div class="input-wrapper">
                <img src="<?= $assetUrl ?>/assets/instansi.png" alt="Icon Instansi" class="input-icon">
                <input type="text" id="instansi" name="instansi" placeholder="Masukkan nama instansi" value="<?= htmlspecialchars($oldInstansi) ?>" required>
              </div>
            </div>

            <!-- Password -->
            <div class="form-group">
              <label for="password">Password</label>
              <div class="input-wrapper">
                <img src="<?= $assetUrl ?>/assets/lock.png" alt="Icon Lock" class="input-icon">
                <input type="password" id="password" name="password" placeholder="Buat password (min. 8 karakter)" required>
              </div>
            </div>

            <!-- Konfirmasi Password -->
            <div class="form-group">
              <label for="confirm_password">Konfirmasi Password</label>
              <div class="input-wrapper">
                <img src="<?= $assetUrl ?>/assets/lock.png" alt="Icon Lock" class="input-icon">
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
              </div>
            </div>
          </div>

          <!-- Jenis Akun -->
          <div class="account-type-section">
            <label class="section-label">Jenis Akun</label>
            <div class="role-grid">
              <!-- Peserta -->
              <label class="role-card">
                <input type="radio" name="role" value="peserta" <?= $oldRole === 'peserta' ? 'checked' : '' ?>>
                <img src="<?= $assetUrl ?>/assets/peserta.png" alt="Icon Peserta" class="role-icon">
                <span class="role-info">
                  <strong>Peserta</strong>
                  <span>Mendaftar dan mengikuti seminar.</span>
                </span>
              </label>

              <!-- Penyelenggara -->
              <label class="role-card">
                <input type="radio" name="role" value="penyelenggara" <?= $oldRole === 'penyelenggara' ? 'checked' : '' ?>>
                <img src="<?= $assetUrl ?>/assets/penyelenggara.png" alt="Icon Penyelenggara" class="role-icon">
                <span class="role-info">
                  <strong>Penyelenggara Seminar</strong>
                  <span>Mengelola seminar dan data peserta.</span>
                </span>
              </label>
            </div>
          </div>

          <!-- S&K -->
          <!-- User harus menyetujui syarat dan ketentuan sebelum mendaftar -->
          <div class="terms-group">
            <input type="checkbox" id="terms" name="terms" required>
            <label for="terms">
              Saya menyetujui <a href="#">Syarat dan Ketentuan</a> serta <a href="#">Kebijakan Privasi <span class="inline-brand">SIPENA</span></a>
            </label>
          </div>

          <!-- Submit -->
          <!-- Tombol untuk mengirim data pendaftaran -->
          <button type="submit" class="btn-submit">
            <img src="<?= $assetUrl ?>/assets/user-white.png" alt="Daftar" class="btn-icon">
            Daftar Akun
          </button>

          <!-- Footer -->
          <!-- Link untuk user yang sudah punya akun -->
          <p class="login-prompt">
            Sudah punya akun? <a href="<?= $baseUrl ?>?page=login">Masuk di sini</a>
          </p>
        </form>
      </section>
    </div>
  </main>
</body>
</html>