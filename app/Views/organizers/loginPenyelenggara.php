<?php
$error = isset($error) ? $error : '';
$oldEmail = isset($_POST['email']) ? $_POST['email'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Penyelenggara - SIPENA</title>
  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/loginPenyelenggara.css">
  <!-- Bevan (Google Fonts) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <!-- Open Sauce Sans (Fontsource CDN) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.2.5/400.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.2.5/600.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.2.5/700.css">
</head>
<body>

  <!-- 1. NAVBAR -->
  <header class="navbar">
    <a href="index.php?page=beranda" class="logo-link" aria-label="Kembali ke Beranda">
      <img src="/seminar-information-website/SIPENA/public/assets/logo.png" alt="Logo SIPENA" class="logo">
    </a>

    <nav class="menu" id="navbar-menu">
      <a href="index.php?page=beranda">Beranda</a>
      <a href="index.php?page=seminars">Seminar</a>
      <a href="index.php?page=status_saya">Status Saya</a>
    </nav>

    <div class="auth-buttons">
      <a href="index.php?page=login" class="btn-masuk">Masuk</a>
      <a href="index.php?page=register" class="btn-daftar">Daftar</a>
    </div>
  </header>

  <!-- 2. ISI HALAMAN -->
  <main class="content">

    <!-- Sisi kiri -->
    <section class="intro">
      <h1>SIPENA</h1>
      <p class="subtitle">Sistem Informasi Pendaftaran Seminar</p>
      <div class="garis-kuning"></div>
      <p class="deskripsi">
        Daftar seminar dengan mudah, pantau status pendaftaran,
        dan dapatkan informasi terbaru seputar seminar.
      </p>
      <img src="/seminar-information-website/SIPENA/public/assets/ikon.png" alt="Ilustrasi laptop dan kalender" class="ilustrasi">
    </section>

    <!-- Sisi kanan -->
    <section class="login-card">
      <h2>Login<br>Penyelenggara</h2>

      <?php if ($error !== ''): ?>
        <div style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 8px; margin-bottom: 12px; font-size: 14px;">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form action="index.php" method="POST">
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="role" value="penyelenggara">

        <div class="input-group">
          <img src="/seminar-information-website/SIPENA/public/assets/email.png" alt="" class="ikon ikon-email">
          <input type="email" name="email" placeholder="Masukkan email" value="<?= htmlspecialchars($oldEmail) ?>" required>
        </div>

        <div class="input-group">
          <img src="/seminar-information-website/SIPENA/public/assets/password.png" alt="" class="ikon ikon-password">
          <input type="password" name="password" placeholder="Masukkan password" id="password" required>
          <button type="button" class="mata" id="tombol-mata" aria-label="Tampilkan password">
            <img src="/seminar-information-website/SIPENA/public/assets/lihat.png" alt="">
          </button>
        </div>

        <a href="#" class="lupa-password">Lupa Password?</a>

        <button type="submit" class="btn-submit">Masuk →</button>
      </form>

      <div class="pemisah"><span>atau</span></div>

      <a href="index.php?page=register" class="btn-akun-baru">
        <img src="/seminar-information-website/SIPENA/public/assets/daftar.png" alt="">
        Daftar Akun Baru
      </a>

      <a href="index.php?page=beranda" class="kembali">← Kembali ke Beranda</a>
    </section>

  </main>

  <script>
    // Toggle lihat/sembunyikan password
    const inputPassword = document.getElementById("password");
    const tombolMata = document.getElementById("tombol-mata");

    tombolMata.addEventListener("click", function () {
      if (inputPassword.type === "password") {
        inputPassword.type = "text";
        tombolMata.setAttribute("aria-label", "Sembunyikan password");
      } else {
        inputPassword.type = "password";
        tombolMata.setAttribute("aria-label", "Tampilkan password");
      }
    });

    // Otomatis memberi garis kuning (.active) sesuai URL halaman yang sedang dibuka
    const currentHref = window.location.search || "";
    const navLinks = document.querySelectorAll("#navbar-menu a");

    navLinks.forEach((link) => {
      const href = link.getAttribute("href");
      if (currentHref && href.includes(currentHref)) {
        link.classList.add("active");
      }
    });
  </script>
</body>
</html>