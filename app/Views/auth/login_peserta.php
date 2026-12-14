<?php

// Cek apakah session sudah berjalan, kalau belum maka session dimulai.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil URL utama aplikasi dan URL untuk mengakses file aset.
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Ambil pesan error dan success yang tersimpan di session.
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';

// Hapus pesan dari session supaya tidak muncul lagi saat halaman dibuka ulang.
unset($_SESSION['error'], $_SESSION['success']);

// Ambil data user yang sedang login dari session.
$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;

// Ambil role user untuk menentukan menu yang akan ditampilkan.
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';

// Ambil kembali email dan jenis akun yang sebelumnya dipilih user.
$oldEmail = $_SESSION['old_email'] ?? '';
$oldRole = $_SESSION['old_role'] ?? 'peserta';

// Hapus data sementara setelah diambil.
unset($_SESSION['old_email'], $_SESSION['old_role']);
?>
<!DOCTYPE html>
<html lang="id">
<head>

  <!-- PENGATURAN HALAMAN DAN CSS -->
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
      <!-- Bagian kanan berisi form login user -->
      <section class="login">
        <h1>Login ke SIPENA</h1>
        <h2 class="subjudul-login">Pilih jenis akun dan masuk ke sistem</h2>

        <!-- Menampilkan pesan berhasil jika tersedia -->
        <?php if ($success !== ''): ?>
          <div class="alert-success">
            <?= htmlspecialchars($success) ?>
          </div>
        <?php endif; ?>

        <!-- Menampilkan pesan error jika login gagal -->
        <?php if ($error !== ''): ?>
          <div class="alert-error">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <!-- Form login dikirim menggunakan metode POST -->
        <form action="<?= $baseUrl ?>" method="POST">
          <input type="hidden" name="action" value="login">

          <!-- Pilihan jenis akun yang akan digunakan untuk login -->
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

          <!-- Input email user -->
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

          <!-- Input password user -->
          <div class="input-box">
            <img src="<?= $assetUrl ?>/assets/logo-gembok.jpeg" alt="Ikon Gembok">
            <input
              type="password"
              name="password"
              placeholder="Masukkan password"
              required
            >
          </div>

          <!-- Link menuju halaman pemulihan akun -->
          <a href="<?= $baseUrl ?>?page=pemulihan_akun" class="lupa-password">Lupa Password?</a>

          <!-- Tombol untuk mengirim data login -->
          <button type="submit" class="tombol-masuk">
            <span>Masuk</span>
            <img src="<?= $assetUrl ?>/assets/logo-panah-kanan.png" alt="Panah">
          </button>
        </form>

        <!-- Pemisah antara login dan pendaftaran akun -->
        <div class="atau">
          <span></span>
          <p>atau</p>
          <span></span>
        </div>

        <!-- Link menuju halaman pendaftaran akun baru -->
        <a href="<?= $baseUrl ?>?page=register" class="daftar-akun">
          <img src="<?= $assetUrl ?>/assets/logo-daftarakun.png" alt="Ikon Daftar Akun">
          <span>Daftar Akun Baru</span>
        </a>

        <!-- Link untuk kembali ke halaman utama -->
        <div class="kembali">
          <a href="<?= $baseUrl ?>?page=landing_page">
            <img src="<?= $assetUrl ?>/assets/logo-panah.png" alt="Logo panah">
            <span>Kembali ke Beranda</span>
          </a>
        </div>
      </section>
    </div>
  </main>

  <!-- JAVASCRIPT PILIHAN JENIS AKUN -->
  <script>
    // Ambil semua elemen pilihan jenis akun.
    const pilihanAkun = document.querySelectorAll('.opsi-akun');

    // Tambahkan event click pada setiap pilihan akun.
    pilihanAkun.forEach(opsi => {
      opsi.addEventListener('click', function () {
        // Hapus class aktif dari semua pilihan akun.
        pilihanAkun.forEach(item => {
          item.classList.remove('aktif');
        });

        // Tambahkan class aktif pada pilihan yang diklik.
        this.classList.add('aktif');

        // Pastikan radio button pada pilihan tersebut tercentang.
        this.querySelector('input').checked = true;
      });
    });
  </script>
</body>
</html>