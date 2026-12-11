<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = 'index.php';
$assetUrl = '/seminar-information-website/SIPENA/public';

$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : '';
$idUser = ($user && !empty($user['id_user']))
    ? (int) $user['id_user']
    : (($user && !empty($user['id'])) ? (int) $user['id'] : 0);

$regList = array();
if (isset($registrations) && is_array($registrations)) {
    $regList = $registrations;
} elseif (isset($registrationModel) && is_object($registrationModel) && $idUser > 0) {
    if (method_exists($registrationModel, 'getByPeserta')) {
        $regList = $registrationModel->getByPeserta($idUser);
    } elseif (method_exists($registrationModel, 'getByUser')) {
        $regList = $registrationModel->getByUser($idUser);
    } elseif (method_exists($registrationModel, 'getUserRegistrations')) {
        $regList = $registrationModel->getUserRegistrations($idUser);
    }
}

$hasRegistration = !empty($regList);
$currentReg = $hasRegistration ? $regList[0] : array();

$statusRaw = !empty($currentReg['status_pendaftaran'])
    ? $currentReg['status_pendaftaran']
    : (!empty($currentReg['status']) ? $currentReg['status'] : 'Menunggu');

$statusLower = strtolower(trim($statusRaw));
if (in_array($statusLower, array('terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)) {
    $statusLabel = 'Terverifikasi';
    $statusClass = 'status-terverifikasi';
    $judulStatus = 'Pendaftaran Berhasil!';
    $ketStatus = 'Anda telah terdaftar pada seminar berikut:';
} elseif (in_array($statusLower, array('ditolak', 'rejected'), true)) {
    $statusLabel = 'Ditolak';
    $statusClass = 'status-ditolak';
    $judulStatus = 'Pendaftaran Belum Disetujui';
    $ketStatus = 'Detail pengajuan seminar Anda:';
} else {
    $statusLabel = ucfirst($statusRaw);
    $statusClass = 'status-menunggu';
    $judulStatus = 'Pendaftaran Sedang Diproses';
    $ketStatus = 'Pengajuan pendaftaran Anda untuk seminar berikut:';
}

$idSeminarTerkait = isset($currentReg['id_seminar']) ? (int) $currentReg['id_seminar'] : 0;
$namaSeminarItem = !empty($currentReg['nama_seminar']) ? $currentReg['nama_seminar'] : '-';
$tanggalSeminarItem = !empty($currentReg['tanggal']) ? $currentReg['tanggal'] : '-';
$waktuSeminarItem = !empty($currentReg['waktu']) ? $currentReg['waktu'] : '-';
$lokasiSeminarItem = !empty($currentReg['lokasi']) ? $currentReg['lokasi'] : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Status Pendaftaran Saya - SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/status_formulir.css">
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
      <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard" class="active">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya" class="active">Status Saya</a>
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
      <h1>Status Pendaftaran Saya</h1>

      <?php if (!$user): ?>
        <div class="alert-warning">
          Silakan <a href="<?= $baseUrl ?>?page=login">masuk terlebih dahulu</a> untuk melihat riwayat pendaftaran akun Anda.
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
        <div class="alert-success" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 10px; background: #e8f7ee; color: #166534;">
          Pendaftaran seminar berhasil dikirim dan sedang menunggu verifikasi penyelenggara.
        </div>
      <?php elseif (isset($_GET['already']) && $_GET['already'] === '1'): ?>
        <div class="alert-warning" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 10px; background: #fef9c3; color: #854d0e;">
          Anda sudah terdaftar pada seminar tersebut.
        </div>
      <?php endif; ?>

      <?php if ($hasRegistration): ?>
        <section class="kolom-status">
          <div class="ilustrasi-status">
            <img src="<?= $assetUrl ?>/assets/ilustrasi-status.png" alt="Ilustrasi status pendaftaran">
          </div>

          <div class="informasi-status">
            <span class="status-badge <?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($statusLabel) ?></span>

            <h2><?= htmlspecialchars($judulStatus) ?></h2>

            <p class="keterangan">
              <?= htmlspecialchars($ketStatus) ?>
            </p>

            <div class="detail-pendaftaran">
              <div class="detail-item">
                <img src="<?= $assetUrl ?>/assets/info-seminar.png" alt="Ikon seminar">
                <p><span>Seminar</span>: <strong><?= htmlspecialchars($namaSeminarItem) ?></strong></p>
              </div>

              <div class="detail-item">
                <img src="<?= $assetUrl ?>/assets/tanggal.png" alt="Ikon tanggal">
                <p><span>Tanggal</span>: <?= htmlspecialchars($tanggalSeminarItem) ?></p>
              </div>

              <div class="detail-item">
                <img src="<?= $assetUrl ?>/assets/waktu.png" alt="Ikon waktu">
                <p><span>Waktu</span>: <?= htmlspecialchars($waktuSeminarItem) ?></p>
              </div>

              <div class="detail-item">
                <img src="<?= $assetUrl ?>/assets/lokasi.png" alt="Ikon lokasi">
                <p><span>Lokasi</span>: <?= htmlspecialchars($lokasiSeminarItem) ?></p>
              </div>
            </div>
          </div>

          <div class="tombol-status">
            <button type="button" class="btn-unduh" onclick="window.print()">
              <span>Unduh Bukti Pendaftaran</span>
            </button>

            <?php if ($idSeminarTerkait > 0): ?>
              <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= $idSeminarTerkait ?>" class="btn-detail-seminar">
                <span>Lihat Detail Seminar</span>
                <span aria-hidden="true">&#8594;</span>
              </a>
            <?php else: ?>
              <a href="<?= $baseUrl ?>?page=seminars" class="btn-detail-seminar">
                <span>Lihat Daftar Seminar</span>
                <span aria-hidden="true">&#8594;</span>
              </a>
            <?php endif; ?>
          </div>
        </section>
      <?php else: ?>
        <section class="kolom-status">
          <div class="ilustrasi-status">
            <img src="<?= $assetUrl ?>/assets/ilustrasi-status.png" alt="Belum ada pendaftaran">
          </div>

          <div class="informasi-status">
            <h2>Belum Ada Pendaftaran Seminar</h2>
            <p class="keterangan">
              Anda belum mendaftar pada seminar mana pun. Silakan pilih seminar yang tersedia terlebih dahulu.
            </p>
          </div>

          <div class="tombol-status">
            <a href="<?= $baseUrl ?>?page=seminars" class="btn-detail-seminar">
              <span>Lihat Daftar Seminar</span>
              <span aria-hidden="true">&#8594;</span>
            </a>
          </div>
        </section>
      <?php endif; ?>

      <?php if (count($regList) > 1): ?>
        <section class="riwayat-lain">
          <h2>Riwayat Pendaftaran Lainnya</h2>

          <div class="riwayat-list">
            <?php foreach ($regList as $idx => $regItem): ?>
              <?php
              if ($idx === 0) {
                  continue;
              }
              $itemNama = !empty($regItem['nama_seminar']) ? $regItem['nama_seminar'] : 'Seminar';
              $itemTgl = !empty($regItem['tanggal']) ? $regItem['tanggal'] : '-';
              $itemStatus = !empty($regItem['status_pendaftaran']) ? $regItem['status_pendaftaran'] : 'Menunggu';
              $itemLower = strtolower(trim($itemStatus));

              $itemBadgeClass = 'status-menunggu';
              if (in_array($itemLower, array('terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)) {
                  $itemBadgeClass = 'status-terverifikasi';
              } elseif (in_array($itemLower, array('ditolak', 'rejected'), true)) {
                  $itemBadgeClass = 'status-ditolak';
              }
              $itemIdSem = isset($regItem['id_seminar']) ? (int) $regItem['id_seminar'] : 0;
              $itemIdReg = isset($regItem['id_pendaftaran']) ? (int) $regItem['id_pendaftaran'] : 0;
              ?>
              <div class="riwayat-item">
                <div class="riwayat-info">
                  <h3><?= htmlspecialchars($itemNama) ?></h3>
                  <span><?= htmlspecialchars($itemTgl) ?></span>
                </div>

                <div class="riwayat-actions">
                  <span class="status-badge <?= $itemBadgeClass ?>"><?= htmlspecialchars(ucfirst($itemStatus)) ?></span>
                  <?php if ($itemIdReg > 0): ?>
                    <a href="<?= $baseUrl ?>?page=status_saya&id=<?= $itemIdReg ?>" class="link-detail-kecil">Lihat Status</a>
                  <?php endif; ?>
                  <?php if ($itemIdSem > 0): ?>
                    <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= $itemIdSem ?>" class="link-detail-kecil">Detail &#8594;</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>