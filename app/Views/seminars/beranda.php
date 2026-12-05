<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beranda - SIPENA</title>
  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/beranda.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
  <!--Navbar-->
    <header class="navbar">
        <div class="logo">
            <img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
        </div>
        <nav class="nav-menu">
            <a href="/seminar-information-website/SIPENA/app/Views/seminars/beranda.php" class="active">Beranda</a>
            <a href="/seminar-information-website/SIPENA/app/Views/seminars/daftar_seminar.php">Seminar</a>
            <a href="url">Status Saya</a>
        </nav>

        <!--Account-->
        <div class="account-menu">
            <input type="checkbox" id="account-toggle" class="account-checkbox">
            <label for="account-toggle" class="account-trigger">
                <img src="/seminar-information-website/SIPENA/public/assets/account-icon.png" alt="Akun" class="account-avatar">
                <img src="/seminar-information-website/SIPENA/public/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
            </label>

            <div class="account-dropdown">
                <a href="profile.php">Profil Saya</a>
                <a href="/seminar-information-website/SIPENA/app/Views/seminars/keluar.php" class="logout-link">Keluar</a>
            </div>
        </div>
    </header>

  <!--Hero-->
  <section class="hero-banner">
    <img src="/seminar-information-website/SIPENA/public/assets/beranda-bg.png" alt="" class="hero-bg-img" aria-hidden="true">

    <div class="container hero-grid">
      <div class="hero-text">
        <h1>Halo, Anggun!<br>Selamat datang kembali di SIPENA.</h1>
        <p>temukan seminar menarik, daftar dengan mudah, dan pantau status pendaftaranmu di sini.</p>
        <a href="/seminar-information-website/SIPENA/app/Views/seminars/daftar_seminar.php" class="btn-lihat-seminar">
          <span>Lihat Seminar</span>
          <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="Panah" class="btn-arrow">
        </a>
      </div>

      <div class="hero-illustration">
        <img src="/seminar-information-website/SIPENA/public/assets/hero-sipena.png" alt="Ilustrasi SIPENA">
      </div>
    </div>
  </section>

 <!--Main Content-->
  <main class="main-content">
    <!--Background Image-->
    <img src="/seminar-information-website/SIPENA/public/assets/main-bg.png" alt="" class="main-bg-img" aria-hidden="true">

    <div class="container">
      <!--Stats-->
      <section class="stats-grid">
        <div class="stat-card">
          <img src="/seminar-information-website/SIPENA/public/assets/icon-calendar.png" alt="Seminar Tersedia" class="stat-icon">
          <div class="stat-info">
            <strong>12</strong>
            <span>Seminar Tersedia</span>
          </div>
        </div>

        <div class="stat-card">
          <img src="/seminar-information-website/SIPENA/public/assets/data_peserta.png" alt="Seminar Diikuti" class="stat-icon">
          <div class="stat-info">
            <strong>3</strong>
            <span>Seminar Diikuti</span>
          </div>
        </div>

        <div class="stat-card">
          <img src="/seminar-information-website/SIPENA/public/assets/icon-hourglass.png" alt="Menunggu Konfirmasi" class="stat-icon">
          <div class="stat-info">
            <strong>1</strong>
            <span>Menunggu Konfirmasi</span>
          </div>
        </div>

        <div class="stat-card">
          <img src="/seminar-information-website/SIPENA/public/assets/icon-check-circle.png" alt="Seminar Selesai" class="stat-icon">
          <div class="stat-info">
            <strong>2</strong>
            <span>Seminar Selesai</span>
          </div>
        </div>
      </section>

      <!--Panels-->
      <section class="panels-grid">
        <!--Seminar Saya yang Akan Datang-->
        <div class="panel-box">
          <div class="panel-header">
            <div class="panel-title">
              <img src="/seminar-information-website/SIPENA/public/assets/icon-presentation.png" alt="Seminar Saya" class="panel-icon">
              <h2>Seminar Saya yang Akan Datang</h2>
            </div>
            <a href="/seminar-information-website/SIPENA/app/Views/seminars/daftar_seminar.php" class="see-all-link">
              <span>Lihat Semua</span>
              <img src="/seminar-information-website/SIPENA/public/assets/arrow-right-blue.png" alt="Panah" class="small-arrow">
            </a>
          </div>

          <div class="seminar-card">
            <img src="/seminar-information-website/SIPENA/public/assets/seminar1.png" alt="Seminar Inovasi Digital dalam Pelayanan Publik" class="seminar-thumb">

            <div class="seminar-body">
              <div class="seminar-top">
                <h3>Seminar Inovasi Digital dalam Pelayanan Publik</h3>
                <span class="badge badge-terdaftar">Terdaftar</span>
              </div>

              <div class="seminar-meta">
                <div class="meta-row">
                  <img src="/seminar-information-website/SIPENA/public/assets/icon-calendar.png" alt="Tanggal" class="meta-icon">
                  <span>Sel, 25 Nov 2026</span>
                </div>
                <div class="meta-row">
                  <img src="/seminar-information-website/SIPENA/public/assets/icon-location.png" alt="Lokasi" class="meta-icon">
                  <span>Aula Kampus A UNJ</span>
                </div>
                <div class="meta-row">
                  <img src="/seminar-information-website/SIPENA/public/assets/icon-clock.png" alt="Waktu" class="meta-icon">
                  <span>08.00 - 12.00 WIB</span>
                </div>
              </div>

              <div class="seminar-action">
                <a href="detail-seminar.php" class="btn-detail">
                  <span>Detail</span>
                  <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="Panah" class="btn-arrow-sm">
                </a>
              </div>
            </div>
          </div>
        </div>

        <!--Seminar Terbaru-->
        <div class="panel-box">
          <div class="panel-header">
            <div class="panel-title">
              <img src="/seminar-information-website/SIPENA/public/assets/icon-sparkles.png" alt="Seminar Terbaru" class="panel-icon">
              <h2>Seminar Terbaru</h2>
            </div>
            <a href="/seminar-information-website/SIPENA/app/Views/seminars/daftar_seminar.php" class="see-all-link">
              <span>Lihat Semua</span>
              <img src="/seminar-information-website/SIPENA/public/assets/arrow-right-blue.png" alt="Panah" class="small-arrow">
            </a>
          </div>

          <div class="seminar-card">
            <img src="/seminar-information-website/SIPENA/public/assets/seminar2.png" alt="Seminar Lingkungan dan Pembangunan Berkelanjutan" class="seminar-thumb">

            <div class="seminar-body">
              <div class="seminar-top">
                <h3>Seminar Lingkungan dan Pembangunan Berkelanjutan</h3>
                <span class="badge badge-tersedia">Tersedia</span>
              </div>

              <div class="seminar-meta">
                <div class="meta-row">
                  <img src="/seminar-information-website/SIPENA/public/assets/icon-calendar.png" alt="Tanggal" class="meta-icon">
                  <span>Rab, 1 Des 2026</span>
                </div>
                <div class="meta-row">
                  <img src="/seminar-information-website/SIPENA/public/assets/icon-location.png" alt="Lokasi" class="meta-icon">
                  <span>Aula Latief GDS</span>
                </div>
                <div class="meta-row">
                  <img src="/seminar-information-website/SIPENA/public/assets/icon-clock.png" alt="Waktu" class="meta-icon">
                  <span>13.00 - 14.00 WIB</span>
                </div>
              </div>

              <div class="seminar-action">
                <a href="detail-seminar.php" class="btn-detail">
                  <span>Detail</span>
                  <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="Panah" class="btn-arrow-sm">
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
</body>
</html>