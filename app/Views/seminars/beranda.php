<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = 'index.php';

$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : 'Pengunjung';
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$idUser = ($user && !empty($user['id_user'])) ? (int) $user['id_user'] : 0;

$allSeminars = (isset($seminarModel) && is_object($seminarModel)) ? $seminarModel->getAll() : array();
$myRegs = ($idUser > 0 && isset($registrationModel) && is_object($registrationModel))
    ? $registrationModel->getByPeserta($idUser)
    : array();

$jumlahSeminarTersedia = 0;
$seminarTerbaru = null;

foreach ($allSeminars as $sem) {
    $statusSem = isset($sem['status']) ? $sem['status'] : '';
    if ($statusSem === 'Aktif' || $statusSem === 'Tersedia') {
        $jumlahSeminarTersedia++;
        if ($seminarTerbaru === null) {
            $seminarTerbaru = $sem;
        }
    }
}
if ($seminarTerbaru === null && !empty($allSeminars)) {
    $seminarTerbaru = $allSeminars[0];
}

$jumlahDiikuti = 0;
$jumlahMenunggu = 0;
$jumlahSelesai = 0;
$seminarMendatang = null;
$hariIni = date('Y-m-d');

foreach ($myRegs as $reg) {
    $statusReg = isset($reg['status_pendaftaran']) ? $reg['status_pendaftaran'] : '';
    $tglSem = isset($reg['tanggal']) ? $reg['tanggal'] : '';

    if ($statusReg !== 'Ditolak') {
        $jumlahDiikuti++;
    }
    if ($statusReg === 'Menunggu') {
        $jumlahMenunggu++;
    }
    if ($statusReg === 'Terverifikasi' && $tglSem !== '' && $tglSem < $hariIni) {
        $jumlahSelesai++;
    }
    if ($seminarMendatang === null && $statusReg !== 'Ditolak' && ($tglSem === '' || $tglSem >= $hariIni)) {
        $seminarMendatang = $reg;
    }
}

$posterMendatang = ($seminarMendatang && !empty($seminarMendatang['poster']))
    ? '/seminar-information-website/SIPENA/public/assets/' . ltrim($seminarMendatang['poster'], '/')
    : '/seminar-information-website/SIPENA/public/assets/seminar1.png';

$posterTerbaru = ($seminarTerbaru && !empty($seminarTerbaru['poster']))
    ? '/seminar-information-website/SIPENA/public/assets/' . ltrim($seminarTerbaru['poster'], '/')
    : '/seminar-information-website/SIPENA/public/assets/seminar2.png';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beranda - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/beranda.css">
</head>
<body>
  <!--Navbar-->
  <header class="navbar">
    <div class="logo">
      <a href="index.php?page=beranda">
      <img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
     </a>
    </div>
    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=beranda" class="active">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <!--Account-->
    <div class="account-menu">
      <input type="checkbox" id="account-toggle" class="account-checkbox">
      <label for="account-toggle" class="account-trigger">
        <img src="/seminar-information-website/SIPENA/public/assets/account-icon.png" alt="Akun" class="account-avatar">
        <img src="/seminar-information-website/SIPENA/public/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
      </label>

      <div class="account-dropdown">
        <?php if ($user): ?>
          <a href="<?= $baseUrl ?>?page=profile">Profil Saya (<?= htmlspecialchars($namaUser) ?>)</a>
          <a href="<?= $baseUrl ?>?page=logout" class="logout-link">Keluar</a>
        <?php else: ?>
          <a href="<?= $baseUrl ?>?page=login">Masuk</a>
          <a href="<?= $baseUrl ?>?page=register">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!--Hero-->
  <section class="hero-banner">
    <img src="/seminar-information-website/SIPENA/public/assets/beranda-bg.png" alt="" class="hero-bg-img" aria-hidden="true">

    <div class="container hero-grid">
      <div class="hero-text">
        <h1>Halo, <?= htmlspecialchars($namaUser) ?>!<br>Selamat datang kembali di SIPENA.</h1>
        <p>temukan seminar menarik, daftar dengan mudah, dan pantau status pendaftaranmu di sini.</p>
        <a href="<?= $baseUrl ?>?page=seminars" class="btn-lihat-seminar">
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
            <strong><?= (int) $jumlahSeminarTersedia ?></strong>
            <span>Seminar Tersedia</span>
          </div>
        </div>

        <div class="stat-card">
          <img src="/seminar-information-website/SIPENA/public/assets/data_peserta.png" alt="Seminar Diikuti" class="stat-icon">
          <div class="stat-info">
            <strong><?= (int) $jumlahDiikuti ?></strong>
            <span>Seminar Diikuti</span>
          </div>
        </div>

        <div class="stat-card">
          <img src="/seminar-information-website/SIPENA/public/assets/icon-hourglass.png" alt="Menunggu Konfirmasi" class="stat-icon">
          <div class="stat-info">
            <strong><?= (int) $jumlahMenunggu ?></strong>
            <span>Menunggu Konfirmasi</span>
          </div>
        </div>

        <div class="stat-card">
          <img src="/seminar-information-website/SIPENA/public/assets/icon-check-circle.png" alt="Seminar Selesai" class="stat-icon">
          <div class="stat-info">
            <strong><?= (int) $jumlahSelesai ?></strong>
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
            <a href="<?= $baseUrl ?>?page=status_saya" class="see-all-link">
              <span>Lihat Semua</span>
              <img src="/seminar-information-website/SIPENA/public/assets/arrow-right-blue.png" alt="Panah" class="small-arrow">
            </a>
          </div>

          <?php if ($seminarMendatang): ?>
            <div class="seminar-card">
              <img src="<?= htmlspecialchars($posterMendatang) ?>" alt="<?= htmlspecialchars($seminarMendatang['nama_seminar']) ?>" class="seminar-thumb">

              <div class="seminar-body">
                <div class="seminar-top">
                  <h3><?= htmlspecialchars($seminarMendatang['nama_seminar']) ?></h3>
                  <span class="badge badge-terdaftar"><?= htmlspecialchars($seminarMendatang['status_pendaftaran']) ?></span>
                </div>

                <div class="seminar-meta">
                  <div class="meta-row">
                    <img src="/seminar-information-website/SIPENA/public/assets/icon-calendar.png" alt="Tanggal" class="meta-icon">
                    <span><?= htmlspecialchars($seminarMendatang['tanggal']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="/seminar-information-website/SIPENA/public/assets/icon-location.png" alt="Lokasi" class="meta-icon">
                    <span><?= htmlspecialchars($seminarMendatang['lokasi']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="/seminar-information-website/SIPENA/public/assets/icon-clock.png" alt="Waktu" class="meta-icon">
                    <span><?= htmlspecialchars($seminarMendatang['waktu']) ?></span>
                  </div>
                </div>

                <div class="seminar-action">
                  <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= (int) $seminarMendatang['id_seminar'] ?>" class="btn-detail">
                    <span>Detail</span>
                    <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="Panah" class="btn-arrow-sm">
                  </a>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="seminar-card">
              <div class="seminar-body">
                <h3>Belum ada seminar yang akan datang</h3>
                <p>Silakan pilih seminar yang tersedia di halaman daftar seminar.</p>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <!--Seminar Terbaru-->
        <div class="panel-box">
          <div class="panel-header">
            <div class="panel-title">
              <img src="/seminar-information-website/SIPENA/public/assets/icon-sparkles.png" alt="Seminar Terbaru" class="panel-icon">
              <h2>Seminar Terbaru</h2>
            </div>
            <a href="<?= $baseUrl ?>?page=seminars" class="see-all-link">
              <span>Lihat Semua</span>
              <img src="/seminar-information-website/SIPENA/public/assets/arrow-right-blue.png" alt="Panah" class="small-arrow">
            </a>
          </div>

          <?php if ($seminarTerbaru): ?>
            <div class="seminar-card">
              <img src="<?= htmlspecialchars($posterTerbaru) ?>" alt="<?= htmlspecialchars($seminarTerbaru['nama_seminar']) ?>" class="seminar-thumb">

              <div class="seminar-body">
                <div class="seminar-top">
                  <h3><?= htmlspecialchars($seminarTerbaru['nama_seminar']) ?></h3>
                  <span class="badge badge-tersedia"><?= htmlspecialchars($seminarTerbaru['status']) ?></span>
                </div>

                <div class="seminar-meta">
                  <div class="meta-row">
                    <img src="/seminar-information-website/SIPENA/public/assets/icon-calendar.png" alt="Tanggal" class="meta-icon">
                    <span><?= htmlspecialchars($seminarTerbaru['tanggal']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="/seminar-information-website/SIPENA/public/assets/icon-location.png" alt="Lokasi" class="meta-icon">
                    <span><?= htmlspecialchars($seminarTerbaru['lokasi']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="/seminar-information-website/SIPENA/public/assets/icon-clock.png" alt="Waktu" class="meta-icon">
                    <span><?= htmlspecialchars($seminarTerbaru['waktu']) ?></span>
                  </div>
                </div>

                <div class="seminar-action">
                  <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= (int) $seminarTerbaru['id_seminar'] ?>" class="btn-detail">
                    <span>Detail</span>
                    <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="Panah" class="btn-arrow-sm">
                  </a>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="seminar-card">
              <div class="seminar-body">
                <h3>Belum ada seminar tersedia</h3>
                <p>Data seminar akan tampil di sini setelah ditambahkan.</p>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </main>
</body>
</html>