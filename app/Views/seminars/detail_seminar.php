<?php
// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Mengambil data user yang sedang login
$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : '';

$idParam = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil data seminar berdasarkan ID
if (!isset($seminar) || !is_array($seminar)) {
    if (isset($seminarModel) && is_object($seminarModel) && $idParam > 0 && method_exists($seminarModel, 'getById')) {
        $seminar = $seminarModel->getById($idParam);
    } else {
        $seminar = array();
    }
}

// Mengambil detail informasi seminar
$idSem = isset($seminar['id_seminar']) ? (int) $seminar['id_seminar'] : $idParam;
$namaSem = !empty($seminar['nama_seminar']) ? $seminar['nama_seminar'] : 'Seminar Inovasi Digital dalam Pelayanan Publik';
$penyelenggaraSem = !empty($seminar['penyelenggara'])
    ? $seminar['penyelenggara']
    : (!empty($seminar['nama_penyelenggara']) ? $seminar['nama_penyelenggara'] : 'Penyelenggara Seminar SIPENA');
$deskripsiSem = !empty($seminar['deskripsi'])
    ? $seminar['deskripsi']
    : 'Seminar ini membahas perkembangan teknologi, inovasi digital, dan penerapannya dalam dunia pendidikan serta industri.';
$tglSem = !empty($seminar['tanggal']) ? $seminar['tanggal'] : '-';
$waktuSem = !empty($seminar['waktu']) ? $seminar['waktu'] : '-';
$lokasiSem = !empty($seminar['lokasi']) ? $seminar['lokasi'] : '-';

// Menentukan gambar poster seminar
$posterSem = $assetUrl . '/assets/banner-seminar.png';
if (!empty($seminar['poster'])) {
    $posterVal = $seminar['poster'];
    if (strpos($posterVal, '/') === 0 || strpos($posterVal, 'http') === 0) {
        $posterSem = $posterVal;
    } else {
        $posterSem = $assetUrl . '/assets/' . ltrim($posterVal, '/');
    }
}

// Menggunakan poster khusus berdasarkan nama seminar
if (trim($namaSem) === 'Seminar Inovasi Digital dalam Pelayanan Publik') {
    $posterSem = $assetUrl . '/assets/seminar1.png';

} elseif (trim($namaSem) === 'Seminar Lingkungan dan Pembangunan Berkelanjutan') {
    $posterSem = $assetUrl . '/assets/seminar2.png';
}

// Menghitung jumlah kuota dan peserta yang sudah terdaftar
$kuotaTotal = isset($seminar['kuota']) ? (int) $seminar['kuota'] : 0;
$terdaftar = isset($seminar['jumlah_pendaftar'])
    ? (int) $seminar['jumlah_pendaftar']
    : (isset($seminar['terdaftar']) ? (int) $seminar['terdaftar'] : 0);

// Menghitung sisa kuota seminar
if (isset($seminar['sisa_kuota'])) {
    $sisaKuota = max(0, (int) $seminar['sisa_kuota']);
} elseif ($kuotaTotal > 0) {
    $sisaKuota = max(0, $kuotaTotal - $terdaftar);
} else {
    $sisaKuota = null;
}

// Menentukan teks informasi kuota yang ditampilkan
if ($sisaKuota !== null && $kuotaTotal > 0) {
    $teksKuota = $sisaKuota . ' dari ' . $kuotaTotal . ' tersisa';
} elseif ($kuotaTotal > 0) {
    $teksKuota = $kuotaTotal . ' peserta';
} else {
    $teksKuota = 'Tersedia';
}

// Mengecek apakah kuota seminar sudah habis
$kuotaHabis = ($sisaKuota !== null && $sisaKuota <= 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($namaSem) ?> - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/detail-seminar.css">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/navbar.css">
</head>
<body>
  <!-- Navbar -->
  <header class="navbar">
    <div class="logo">
      <a href="<?= $baseUrl ?>?page=beranda">
        <img src="<?= $assetUrl ?>/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=beranda">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars" class="active">Seminar</a>
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <?php if ($user): ?>
      <div class="account-menu">
        <input type="checkbox" id="account-toggle" class="account-checkbox">
        <label for="account-toggle" class="account-trigger">
          <img src="<?= $assetUrl ?>/assets/account-icon.png" alt="Akun" class="account-avatar">
          <img src="<?= $assetUrl ?>/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
        </label>

        <div class="account-dropdown">
          <a href="<?= $baseUrl ?>?page=profile">Profil Saya<?= $namaUser !== '' ? ' (' . htmlspecialchars($namaUser) . ')' : '' ?></a>
          <a href="<?= $baseUrl ?>?page=logout" class="logout-link">Keluar</a>
        </div>
      </div>
    <?php else: ?>
      <div class="auth-buttons">
        <a href="<?= $baseUrl ?>?page=login" class="btn-masuk">Masuk</a>
        <a href="<?= $baseUrl ?>?page=register" class="btn-daftar">Daftar</a>
      </div>
    <?php endif; ?>
  </header>

  <!-- Main Content -->
  <main class="main-wrapper">
    <img src="<?= $assetUrl ?>/assets/bg-pattern.png" alt="" class="bg-image" aria-hidden="true">

    <div class="container">
      <!-- Breadcrumb -->
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= $baseUrl ?>?page=beranda">Beranda</a>
        <span>/</span>
        <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>
        <span>/</span>
        <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= $idSem ?>" class="current">Detail</a>
      </nav>

      <!-- Content Grid -->
      <div class="detail-grid">
        <!-- Left Column -->
        <section class="left-col">
          <div class="banner-box">
            <img src="<?= htmlspecialchars($posterSem) ?>" alt="<?= htmlspecialchars($namaSem) ?>" class="banner-img">
          </div>

          <div class="seminar-heading">
            <h1><?= htmlspecialchars($namaSem) ?></h1>
            <p class="organizer">Diselenggarakan oleh <?= htmlspecialchars($penyelenggaraSem) ?></p>
          </div>

          <div class="about-section">
            <h2>Tentang Seminar</h2>
            <p><?= nl2br(htmlspecialchars($deskripsiSem)) ?></p>
          </div>
        </section>

        <!-- Right Column -->
        <aside class="info-card">
          <h2>Informasi Seminar</h2>

          <div class="info-list">
            <div class="info-item">
              <span class="info-label">Tanggal</span>
              <strong class="info-value"><?= htmlspecialchars($tglSem) ?></strong>
            </div>

            <div class="info-item">
              <span class="info-label">Waktu</span>
              <strong class="info-value"><?= htmlspecialchars($waktuSem) ?></strong>
            </div>

            <div class="info-item">
              <span class="info-label">Lokasi</span>
              <strong class="info-value"><?= htmlspecialchars($lokasiSem) ?></strong>
            </div>

            <div class="info-item">
              <span class="info-label">Penyelenggara</span>
              <strong class="info-value"><?= htmlspecialchars($penyelenggaraSem) ?></strong>
            </div>

            <div class="info-item">
              <span class="info-label">Kuota</span>
              <strong class="info-value"><?= htmlspecialchars($teksKuota) ?></strong>
            </div>
          </div>

          <!-- Tombol daftar disesuaikan dengan ketersediaan kuota -->
          <?php if ($kuotaHabis): ?>
            <span class="btn-daftar-sekarang disabled" aria-disabled="true">Kuota Penuh</span>
          <?php else: ?>
            <a href="<?= $baseUrl ?>?page=formulir_pendaftaran&id=<?= $idSem ?>" class="btn-daftar-sekarang">Daftar Sekarang</a>
          <?php endif; ?>
        </aside>
      </div>
    </div>
  </main>
</body>
</html>