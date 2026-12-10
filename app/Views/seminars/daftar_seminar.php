<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = 'index.php';
$assetUrl = '/seminar-information-website/SIPENA/public';

$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : '';

$keyword = isset($_GET['q']) ? trim($_GET['q']) : (isset($_GET['cari-seminar']) ? trim($_GET['cari-seminar']) : '');
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : (isset($_GET['kategori']) && $_GET['kategori'] !== 'Semua Kategori' ? trim($_GET['kategori']) : '');

$rawSeminars = (isset($seminars) && is_array($seminars))
    ? $seminars
    : ((isset($seminarModel) && is_object($seminarModel)) ? $seminarModel->getAll($keyword, $statusFilter) : array());

$filteredSeminars = array();
foreach ($rawSeminars as $item) {
    $judul = isset($item['nama_seminar']) ? $item['nama_seminar'] : '';
    $lokasi = isset($item['lokasi']) ? $item['lokasi'] : '';
    $statusItem = isset($item['status']) ? $item['status'] : '';
    $katItem = isset($item['kategori']) ? $item['kategori'] : '';

    $matchKeyword = ($keyword === '')
        || (stripos($judul, $keyword) !== false)
        || (stripos($lokasi, $keyword) !== false);

    $matchFilter = ($statusFilter === '')
        || (strcasecmp($statusItem, $statusFilter) === 0)
        || ($katItem !== '' && strcasecmp($katItem, $statusFilter) === 0);

    if ($matchKeyword && $matchFilter) {
        $filteredSeminars[] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Seminar - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/daftar_seminar.css">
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
    <div class="container">
      <h1>Daftar Seminar</h1>

      <form method="GET" action="<?= $baseUrl ?>" class="pencarian">
        <input type="hidden" name="page" value="seminars">

        <div class="input-box">
          <input type="text" name="q" placeholder="Cari seminar berdasarkan judul atau lokasi..." value="<?= htmlspecialchars($keyword) ?>">
        </div>

        <div class="filter-kategori">
          <select name="status" onchange="this.form.submit()">
            <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua Status</option>
            <option value="Aktif" <?= $statusFilter === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="Tersedia" <?= $statusFilter === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
            <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
          </select>
        </div>
      </form>

      <div class="daftar-seminar">
        <?php if (!empty($filteredSeminars)): ?>
          <?php foreach ($filteredSeminars as $index => $sem): ?>
            <?php
            $idSem = isset($sem['id_seminar']) ? (int) $sem['id_seminar'] : 0;
            $namaSem = isset($sem['nama_seminar']) ? $sem['nama_seminar'] : 'Seminar';
            $tglSem = isset($sem['tanggal']) ? $sem['tanggal'] : '-';
            $waktuSem = isset($sem['waktu']) ? $sem['waktu'] : '-';
            $lokasiSem = isset($sem['lokasi']) ? $sem['lokasi'] : '-';
            $statusSem = isset($sem['status']) ? $sem['status'] : 'Tersedia';
            $defaultPoster = ($index % 2 === 0)
                ? $assetUrl . '/assets/seminar1.png'
                : $assetUrl . '/assets/seminar2.png';
            $posterSem = !empty($sem['poster'])
                ? $assetUrl . '/assets/' . ltrim($sem['poster'], '/')
                : $defaultPoster;
            $cardClass = ($index % 2 === 0) ? 'seminar-satu' : 'seminar-dua';
            ?>
            <article class="seminar-card <?= $cardClass ?>">
              <div class="gambar-seminar">
                <img src="<?= htmlspecialchars($posterSem) ?>" alt="<?= htmlspecialchars($namaSem) ?>">
              </div>

              <div class="informasi-seminar">
                <h2><?= htmlspecialchars($namaSem) ?></h2>

                <div class="jadwal-seminar">
                  <p class="tanggal-seminar">
                    <img src="<?= $assetUrl ?>/assets/tanggal.png" alt="Ikon tanggal">
                    <span><?= htmlspecialchars($tglSem) ?></span>
                  </p>

                  <p class="waktu-seminar">
                    <img src="<?= $assetUrl ?>/assets/waktu.png" alt="Ikon waktu">
                    <span><?= htmlspecialchars($waktuSem) ?></span>
                  </p>
                </div>

                <p class="lokasi-seminar">
                  <img src="<?= $assetUrl ?>/assets/lokasi.png" alt="Ikon lokasi">
                  <span><?= htmlspecialchars($lokasiSem) ?></span>
                </p>
              </div>

              <div class="aksi-seminar">
                <span class="status-seminar"><?= htmlspecialchars($statusSem) ?></span>
                <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= $idSem ?>" class="tombol-detail">
                  <span>Detail</span>
                  <img src="<?= $assetUrl ?>/assets/panah-kanan.png" alt="Ikon panah">
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-state">
            <p>Belum ada seminar yang sesuai dengan pencarian atau filter.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</body>
</html>