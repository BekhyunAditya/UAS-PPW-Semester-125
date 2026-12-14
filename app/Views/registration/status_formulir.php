<?php

// Cek apakah session sudah berjalan. Kalau belum, mulai session baru.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil URL utama aplikasi dan URL untuk mengakses file aset.
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Mengambil data user dari session. Kalau belum login atau datanya tidak sesuai, nilainya null.
$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;

// Mengambil role dan nama user untuk menentukan tampilan halaman.
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : '';

// Mengambil ID user. Sistem mengecek id_user terlebih dahulu,
// kalau tidak tersedia, sistem akan mencoba mengambil dari id.
$idUser = ($user && !empty($user['id_user']))
    ? (int) $user['id_user']
    : (($user && !empty($user['id'])) ? (int) $user['id'] : 0);

// Menyiapkan array kosong untuk menampung daftar pendaftaran seminar.
$regList = array();

// Kalau data pendaftaran sudah dikirim sebelumnya dalam bentuk array,
// langsung gunakan data tersebut.
if (isset($registrations) && is_array($registrations)) {
    $regList = $registrations;

// Kalau belum ada data pendaftaran, sistem mencoba mengambilnya melalui RegistrationModel.
// Syaratnya model tersedia dan ID user valid.
} elseif (isset($registrationModel) && is_object($registrationModel) && $idUser > 0) {

    // Mengecek method yang tersedia pada RegistrationModel.
    // Method pertama yang ditemukan akan digunakan untuk mengambil data pendaftaran user.
    if (method_exists($registrationModel, 'getByPeserta')) {
        $regList = $registrationModel->getByPeserta($idUser);
    } elseif (method_exists($registrationModel, 'getByUser')) {
        $regList = $registrationModel->getByUser($idUser);
    } elseif (method_exists($registrationModel, 'getUserRegistrations')) {
        $regList = $registrationModel->getUserRegistrations($idUser);
    }
}

// Mengecek apakah user memiliki data pendaftaran seminar.
$hasRegistration = !empty($regList);

// Mengambil data pendaftaran pertama sebagai pendaftaran utama yang ditampilkan.
$currentReg = $hasRegistration ? $regList[0] : array();

// Mengambil status pendaftaran dari database.
// Menggunakan status sebagai alternatif jika status_pendaftaran tidak tersedia.
// Kalau keduanya kosong, status awal dianggap Menunggu.
$statusRaw = !empty($currentReg['status_pendaftaran'])
    ? $currentReg['status_pendaftaran']
    : (!empty($currentReg['status']) ? $currentReg['status'] : 'Menunggu');

// Mengubah status menjadi huruf kecil dan menghapus spasi di bagian awal maupun akhir
// supaya lebih mudah dibandingkan dengan beberapa kemungkinan nama status.
$statusLower = strtolower(trim($statusRaw));

// Mengecek apakah status termasuk kategori pendaftaran yang sudah disetujui.
if (in_array($statusLower, array('terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)) {

    // Kalau sudah disetujui, tampilkan status Terverifikasi.
    $statusLabel = 'Terverifikasi';
    $statusClass = 'status-terverifikasi';
    $judulStatus = 'Pendaftaran Berhasil!';
    $ketStatus = 'Anda telah terdaftar pada seminar berikut:';

// Mengecek apakah pendaftaran termasuk kategori yang ditolak.
} elseif (in_array($statusLower, array('ditolak', 'rejected'), true)) {

    // Kalau ditolak, tampilkan informasi bahwa pendaftaran belum disetujui.
    $statusLabel = 'Ditolak';
    $statusClass = 'status-ditolak';
    $judulStatus = 'Pendaftaran Belum Disetujui';
    $ketStatus = 'Detail pengajuan seminar Anda:';

// Kalau status bukan terverifikasi atau ditolak,
// sistem menganggap pendaftaran masih dalam proses.
} else {
    $statusLabel = ucfirst($statusRaw);
    $statusClass = 'status-menunggu';
    $judulStatus = 'Pendaftaran Sedang Diproses';
    $ketStatus = 'Pengajuan pendaftaran Anda untuk seminar berikut:';
}

// Mengambil ID seminar yang berkaitan dengan pendaftaran utama.
$idSeminarTerkait = isset($currentReg['id_seminar']) ? (int) $currentReg['id_seminar'] : 0;

// Mengambil nama, tanggal, waktu, dan lokasi seminar.
// Kalau datanya kosong, tampilkan tanda '-' sebagai pengganti.
$namaSeminarItem = !empty($currentReg['nama_seminar']) ? $currentReg['nama_seminar'] : '-';
$tanggalSeminarItem = !empty($currentReg['tanggal']) ? $currentReg['tanggal'] : '-';
$waktuSeminarItem = !empty($currentReg['waktu']) ? $currentReg['waktu'] : '-';
$lokasiSeminarItem = !empty($currentReg['lokasi']) ? $currentReg['lokasi'] : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <!-- Mengatur karakter dan tampilan halaman agar responsif di berbagai perangkat. -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Judul halaman yang muncul pada tab browser. -->
  <title>Status Pendaftaran Saya - SIPENA</title>

  <!-- Menghubungkan font yang digunakan pada halaman. -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <!-- Menghubungkan file CSS untuk halaman status dan navbar. -->
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/status_formulir.css">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/navbar.css">
</head>
<body>
  
  <!-- Navbar utama SIPENA yang berisi logo, menu navigasi, dan akun user. -->
  <header class="navbar">
    <div class="logo">
      <a href="<?= $baseUrl ?>?page=beranda">
        <img src="<?= $assetUrl ?>/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <!-- Menu navigasi utama. -->
    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=beranda">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>

      <!-- Menu yang aktif disesuaikan dengan role user. -->
      <?php if ($roleUser === 'penyelenggara'): ?>
        <a href="<?= $baseUrl ?>?page=dashboard" class="active">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya" class="active">Status Saya</a>
      <?php endif; ?>
    </nav>

    <!-- Kalau user sudah login, tampilkan menu akun. -->
    <?php if ($user): ?>
      <div class="account-menu">

        <!-- Checkbox digunakan untuk mengatur buka dan tutup dropdown akun. -->
        <input type="checkbox" id="account-toggle" class="account-checkbox">

        <label for="account-toggle" class="account-trigger">
          <img src="<?= $assetUrl ?>/assets/account-icon.png" alt="Akun" class="account-avatar">
          <img src="<?= $assetUrl ?>/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
        </label>

        <!-- Isi dropdown akun. Nama user ditampilkan jika tersedia. -->
        <div class="account-dropdown">
          <a href="<?= $baseUrl ?>?page=profile">Profil Saya<?= $namaUser !== '' ? ' (' . htmlspecialchars($namaUser) . ')' : '' ?></a>
          <a href="<?= $baseUrl ?>?page=logout" class="logout-link">Keluar</a>
        </div>
      </div>

    <!-- Kalau belum login, tampilkan tombol Masuk dan Daftar. -->
    <?php else: ?>
      <div class="auth-buttons">
        <a href="<?= $baseUrl ?>?page=login" class="btn-masuk">Masuk</a>
        <a href="<?= $baseUrl ?>?page=register" class="btn-daftar">Daftar</a>
      </div>
    <?php endif; ?>
  </header>

  <!-- Bagian utama halaman yang menampilkan informasi status pendaftaran user. -->
  <main class="main-wrapper">
    <div class="container">
      <h1>Status Pendaftaran Saya</h1>

      <!-- Kalau user belum login, tampilkan peringatan untuk masuk terlebih dahulu. -->
      <?php if (!$user): ?>
        <div class="alert-warning">
          Silakan <a href="<?= $baseUrl ?>?page=login">masuk terlebih dahulu</a> untuk melihat riwayat pendaftaran akun Anda.
        </div>
      <?php endif; ?>

      <!-- Mengecek parameter success pada URL untuk menampilkan pesan berhasil. -->
      <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
        <div class="alert-success" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 10px; background: #e8f7ee; color: #166534;">
          Pendaftaran seminar berhasil dikirim dan sedang menunggu verifikasi penyelenggara.
        </div>

      <!-- Kalau parameter already bernilai 1, artinya user sudah pernah mendaftar seminar tersebut. -->
      <?php elseif (isset($_GET['already']) && $_GET['already'] === '1'): ?>
        <div class="alert-warning" style="margin-bottom: 16px; padding: 12px 16px; border-radius: 10px; background: #fef9c3; color: #854d0e;">
          Anda sudah terdaftar pada seminar tersebut.
        </div>
      <?php endif; ?>

      <!-- Kalau user memiliki data pendaftaran, tampilkan informasi status seminar. -->
      <?php if ($hasRegistration): ?>
        <section class="kolom-status">

          <!-- Ilustrasi yang ditampilkan pada bagian status pendaftaran. -->
          <div class="ilustrasi-status">
            <img src="<?= $assetUrl ?>/assets/ilustrasi-status.png" alt="Ilustrasi status pendaftaran">
          </div>

          <!-- Bagian informasi status dan detail seminar. -->
          <div class="informasi-status">

            <!-- Badge status berubah sesuai hasil pengecekan status di bagian PHP. -->
            <span class="status-badge <?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($statusLabel) ?></span>

            <!-- Judul dan keterangan menyesuaikan status pendaftaran user. -->
            <h2><?= htmlspecialchars($judulStatus) ?></h2>

            <p class="keterangan">
              <?= htmlspecialchars($ketStatus) ?>
            </p>

            <!-- Menampilkan detail seminar yang didaftarkan oleh user. -->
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

            <!-- Tombol untuk mencetak halaman sebagai bukti pendaftaran. -->
            <button type="button" class="btn-unduh" onclick="window.print()">
              <span>Unduh Bukti Pendaftaran</span>
            </button>

            <!-- Kalau ID seminar tersedia, arahkan user ke halaman detail seminar tersebut. -->
            <?php if ($idSeminarTerkait > 0): ?>
              <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= $idSeminarTerkait ?>" class="btn-detail-seminar">
                <span>Lihat Detail Seminar</span>
                <span aria-hidden="true">&#8594;</span>
              </a>

            <!-- Kalau ID seminar tidak tersedia, arahkan user ke daftar seluruh seminar. -->
            <?php else: ?>
              <a href="<?= $baseUrl ?>?page=seminars" class="btn-detail-seminar">
                <span>Lihat Daftar Seminar</span>
                <span aria-hidden="true">&#8594;</span>
              </a>
            <?php endif; ?>
          </div>
        </section>

      <!-- Kalau user belum memiliki pendaftaran, tampilkan informasi bahwa belum ada pendaftaran. -->
      <?php else: ?>
        <section class="kolom-status">

          <!-- Ilustrasi untuk kondisi belum ada pendaftaran. -->
          <div class="ilustrasi-status">
            <img src="<?= $assetUrl ?>/assets/ilustrasi-status.png" alt="Belum ada pendaftaran">
          </div>

          <div class="informasi-status">
            <h2>Belum Ada Pendaftaran Seminar</h2>
            <p class="keterangan">
              Anda belum mendaftar pada seminar mana pun. Silakan pilih seminar yang tersedia terlebih dahulu.
            </p>
          </div>

          <!-- Tombol untuk membuka daftar seminar yang tersedia. -->
          <div class="tombol-status">
            <a href="<?= $baseUrl ?>?page=seminars" class="btn-detail-seminar">
              <span>Lihat Daftar Seminar</span>
              <span aria-hidden="true">&#8594;</span>
            </a>
          </div>
        </section>
      <?php endif; ?>

      <!-- Bagian ini hanya ditampilkan kalau user memiliki lebih dari satu pendaftaran. -->
      <?php if (count($regList) > 1): ?>
        <section class="riwayat-lain">
          <h2>Riwayat Pendaftaran Lainnya</h2>

          <div class="riwayat-list">

            <!-- Mengulang setiap data pendaftaran untuk menampilkan riwayat seminar user. -->
            <?php foreach ($regList as $idx => $regItem): ?>
              <?php

              // Pendaftaran pertama sudah ditampilkan sebagai status utama,
              // jadi dilewati agar tidak muncul dua kali.
              if ($idx === 0) {
                  continue;
              }

              // Mengambil nama seminar dan tanggal pendaftaran.
              // Kalau datanya kosong, gunakan nilai pengganti.
              $itemNama = !empty($regItem['nama_seminar']) ? $regItem['nama_seminar'] : 'Seminar';
              $itemTgl = !empty($regItem['tanggal']) ? $regItem['tanggal'] : '-';

              // Mengambil status pendaftaran untuk setiap riwayat.
              $itemStatus = !empty($regItem['status_pendaftaran']) ? $regItem['status_pendaftaran'] : 'Menunggu';

              // Mengubah status menjadi huruf kecil agar mudah dibandingkan.
              $itemLower = strtolower(trim($itemStatus));


              // Menentukan class badge berdasarkan status pendaftaran.
              // Secara default, status dianggap masih menunggu.
              $itemBadgeClass = 'status-menunggu';

              // Kalau sudah disetujui, gunakan class untuk status terverifikasi.
              if (in_array($itemLower, array('terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)) {
                  $itemBadgeClass = 'status-terverifikasi';

              // Kalau ditolak, gunakan class untuk status ditolak.
              } elseif (in_array($itemLower, array('ditolak', 'rejected'), true)) {
                  $itemBadgeClass = 'status-ditolak';
              }

              // Mengambil ID seminar dan ID pendaftaran untuk membuat link detail.
              $itemIdSem = isset($regItem['id_seminar']) ? (int) $regItem['id_seminar'] : 0;
              $itemIdReg = isset($regItem['id_pendaftaran']) ? (int) $regItem['id_pendaftaran'] : 0;
              ?>

              <!-- Satu item untuk setiap riwayat pendaftaran seminar. -->
              <div class="riwayat-item">
                <div class="riwayat-info">
                  <h3><?= htmlspecialchars($itemNama) ?></h3>
                  <span><?= htmlspecialchars($itemTgl) ?></span>
                </div>

                <!-- Menampilkan status dan link yang berkaitan dengan riwayat tersebut. -->
                <div class="riwayat-actions">

                  <!-- Badge status untuk masing-masing riwayat pendaftaran. -->
                  <span class="status-badge <?= $itemBadgeClass ?>"><?= htmlspecialchars(ucfirst($itemStatus)) ?></span>

                  <!-- Link status hanya ditampilkan kalau ID pendaftaran tersedia. -->
                  <?php if ($itemIdReg > 0): ?>
                    <a href="<?= $baseUrl ?>?page=status_saya&id=<?= $itemIdReg ?>" class="link-detail-kecil">Lihat Status</a>
                  <?php endif; ?>

                  <!-- Link detail seminar hanya ditampilkan kalau ID seminar tersedia. -->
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