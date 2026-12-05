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
  <script>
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
  </script>
</body>
<body>

  <!-- 1. NAVBAR -->
  <header class="navbar">
    <img src="assets/logo.png" alt="Logo SIPENA" class="logo">

    <nav class="menu">
      <a href="#">Beranda</a>
      <a href="#">Seminar</a>
      <a href="#">Status Saya</a>
    </nav>

    <div class="auth-buttons">
      <a href="#" class="btn-masuk">Masuk</a>
      <a href="#" class="btn-daftar">Daftar</a>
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
      <img src="assets/ikon.png" alt="Ilustrasi laptop dan kalender" class="ilustrasi">
    </section>

    <!-- Sisi kanan -->
    <section class="login-card">
      <h2>Login<br>Penyelenggara</h2>

      <form>
        <div class="input-group">
          <img src="assets/email.png" alt="" class="ikon ikon-email">
          <input type="email" placeholder="Masukkan email">
        </div>

        <div class="input-group">
          <img src="assets/password.png" alt="" class="ikon ikon-password">
          <input type="password" placeholder="Masukkan password"id="password">
          <button type="button" class="mata" id="tombol-mata" aria-label="Tampilkan password">
            <img src="assets/lihat.png" alt="">
          </button>
        </div>

        <a href="#" class="lupa-password">Lupa Password?</a>

        <button type="submit" class="btn-submit">Masuk →</button>
      </form>

      <div class="pemisah"><span>atau</span></div>

      <a href="#" class="btn-akun-baru">
        <img src="assets/daftar.png" alt="">
        Daftar Akun Baru
      </a>

      <a href="#" class="kembali">← Kembali ke Beranda</a>
    </section>

  </main>

</body>
</html>