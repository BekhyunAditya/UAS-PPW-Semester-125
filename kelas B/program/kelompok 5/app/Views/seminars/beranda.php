<?php
// CEK SESSION
// Mengecek apakah session sudah berjalan. Kalau belum, session dimulai terlebih dahulu.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil alamat utama aplikasi dan alamat folder untuk file aset seperti gambar dan CSS.
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// MENGAMBIL DATA USER
// Mengambil data user dari session. Data harus tersedia dan berbentuk array.
$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;

// Mengecek apakah user sudah login berdasarkan ada atau tidaknya data user.
$isLoggedIn = ($user !== null);

// Kalau user belum login, arahkan kembali ke halaman landing page.
if (!$isLoggedIn) {
    // Menentukan lokasi file landing_page.php.
    $landingPath = __DIR__ . '/../landing_page.php';

    // Mengecek apakah file landing page tersedia.
    if (file_exists($landingPath)) {
        // Kalau tersedia, langsung tampilkan halaman landing page.
        require $landingPath;
        exit;
    }

    // Kalau file tidak ditemukan, arahkan user melalui URL aplikasi.
    header('Location: ' . $baseUrl . '?page=landing_page');
    exit;
}

// Mengambil nama user. Kalau nama tidak tersedia, gunakan teks "Pengguna".
$namaUser = !empty($user['nama']) ? $user['nama'] : 'Pengguna';

// Mengambil role user untuk menentukan menu yang akan ditampilkan.
$roleUser = !empty($user['role']) ? $user['role'] : '';

// Mengambil ID user dan mengubahnya menjadi integer. Kalau tidak tersedia, nilainya 0.
$idUser   = !empty($user['id_user']) ? (int) $user['id_user'] : 0;

// MENGAMBIL DATA SEMINAR
// Mengambil semua data seminar melalui seminarModel.
// Kalau model tersedia dan berbentuk object, jalankan getAll(). Jika tidak, gunakan array kosong.
$allSeminars = (isset($seminarModel) && is_object($seminarModel)) ? $seminarModel->getAll() : array();

// Mengambil data pendaftaran seminar milik user yang sedang login.
// getByPeserta() digunakan untuk mencari pendaftaran berdasarkan ID peserta.
$myRegs = ($idUser > 0 && isset($registrationModel) && is_object($registrationModel))
    ? $registrationModel->getByPeserta($idUser)
    : array();

// Menyiapkan variabel untuk menghitung jumlah seminar yang tersedia.
$jumlahSeminarTersedia = 0;

// Menyiapkan variabel untuk menyimpan data seminar terbaru.
$seminarTerbaru = null;

// Menghitung seminar yang memiliki status Aktif atau Tersedia.
foreach ($allSeminars as $sem) {
    // Mengambil status seminar. Kalau tidak ada, gunakan string kosong.
    $statusSem = isset($sem['status']) ? $sem['status'] : '';

    // Hanya seminar dengan status Aktif atau Tersedia yang dihitung.
    if ($statusSem === 'Aktif' || $statusSem === 'Tersedia') {
        $jumlahSeminarTersedia++;

        // Mengambil seminar pertama yang memenuhi kondisi sebagai seminar terbaru.
        if ($seminarTerbaru === null) {
            $seminarTerbaru = $sem;
        }
    }
}

// Kalau tidak ada seminar berstatus Aktif atau Tersedia,
// gunakan data seminar pertama yang tersedia sebagai alternatif.
if ($seminarTerbaru === null && !empty($allSeminars)) {
    $seminarTerbaru = $allSeminars[0];
}

// MENGHITUNG STATISTIK PENDAFTARAN USER
// Menyiapkan variabel untuk menghitung jumlah seminar yang diikuti.
$jumlahDiikuti = 0;

// Menyiapkan variabel untuk menghitung pendaftaran yang masih menunggu konfirmasi.
$jumlahMenunggu = 0;

// Menyiapkan variabel untuk menghitung seminar yang sudah selesai.
$jumlahSelesai = 0;

// Menyiapkan variabel untuk menyimpan seminar yang akan datang.
$seminarMendatang = null;

// Mengambil tanggal hari ini dengan format tahun-bulan-tanggal.
$hariIni = date('Y-m-d');

// Melakukan perulangan untuk memeriksa semua pendaftaran milik user.
foreach ($myRegs as $reg) {
    // Mengambil status pendaftaran. Kalau tidak tersedia, gunakan string kosong.
    $statusReg = isset($reg['status_pendaftaran']) ? $reg['status_pendaftaran'] : '';

    // Mengambil tanggal seminar. Kalau tidak tersedia, gunakan string kosong.
    $tglSem = isset($reg['tanggal']) ? $reg['tanggal'] : '';

    // Menghitung pendaftaran yang tidak ditolak sebagai seminar yang diikuti.
    if ($statusReg !== 'Ditolak') {
        $jumlahDiikuti++;
    }

    // Menghitung jumlah pendaftaran yang masih menunggu konfirmasi.
    if ($statusReg === 'Menunggu') {
        $jumlahMenunggu++;
    }

    // Menghitung seminar yang sudah selesai jika pendaftaran terverifikasi
    // dan tanggal seminar lebih kecil dari tanggal hari ini.
    if ($statusReg === 'Terverifikasi' && $tglSem !== '' && $tglSem < $hariIni) {
        $jumlahSelesai++;
    }

    // Mengambil seminar mendatang pertama yang tidak ditolak.
    // Tanggal seminar harus kosong atau sama dengan/melewati tanggal hari ini.
    if ($seminarMendatang === null && $statusReg !== 'Ditolak' && ($tglSem === '' || $tglSem >= $hariIni)) {
        $seminarMendatang = $reg;
    }
}

// MENENTUKAN GAMBAR POSTER
// Menggunakan poster seminar mendatang jika tersedia.
// Kalau tidak ada, gunakan gambar default seminar1.png.
$posterMendatang = ($seminarMendatang && !empty($seminarMendatang['poster']))
    ? $assetUrl . '/assets/' . ltrim($seminarMendatang['poster'], '/')
    : $assetUrl . '/assets/seminar1.png';

// Menggunakan poster seminar terbaru jika tersedia.
// Kalau tidak ada, gunakan gambar default seminar2.png.
$posterTerbaru = ($seminarTerbaru && !empty($seminarTerbaru['poster']))
    ? $assetUrl . '/assets/' . ltrim($seminarTerbaru['poster'], '/')
    : $assetUrl . '/assets/seminar2.png';
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <!-- Mengatur karakter agar teks dan simbol bahasa Indonesia tampil dengan benar. -->
  <meta charset="UTF-8">

  <!-- Mengatur tampilan halaman agar menyesuaikan ukuran layar perangkat. -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Judul halaman yang muncul pada tab browser. -->
  <title>Beranda - SIPENA</title>

  <!-- Menghubungkan Google Fonts agar font bisa digunakan pada halaman. -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Menghubungkan file CSS khusus untuk halaman beranda dan navbar. -->
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/beranda.css">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/navbar.css">
</head>
<body>

  <!-- NAVBAR -->
  <!-- Bagian navigasi utama yang berisi logo, menu halaman, dan menu akun. -->
  <header class="navbar">
    <div class="logo">
      <!-- Ketika logo diklik, user diarahkan kembali ke halaman beranda. -->
      <a href="<?= $baseUrl ?>?page=beranda">
        <img src="<?= $assetUrl ?>/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <!-- Menu navigasi untuk berpindah antarhalaman SIPENA. -->
    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=beranda" class="active">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars">Seminar</a>

      <!-- Menu ditampilkan berdasarkan role user. -->
      <?php if ($roleUser === 'penyelenggara'): ?>
        <!-- User dengan role penyelenggara mendapatkan menu Dashboard. -->
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <!-- User selain penyelenggara mendapatkan menu Status Saya. -->
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <!-- MENU AKUN -->
    <!-- Checkbox digunakan untuk mengatur buka dan tutup dropdown akun melalui CSS. -->
    <div class="account-menu">
      <input type="checkbox" id="account-toggle" class="account-checkbox">

      <!-- Label berfungsi sebagai tombol untuk membuka dropdown akun. -->
      <label for="account-toggle" class="account-trigger">
        <img src="<?= $assetUrl ?>/assets/account-icon.png" alt="Akun" class="account-avatar">
        <img src="<?= $assetUrl ?>/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
      </label>

      <!-- Isi dropdown berisi akses ke profil dan fitur logout. -->
      <div class="account-dropdown">
        <!-- Nama user ditampilkan pada menu profil. htmlspecialchars() membantu mengamankan output teks. -->
        <a href="<?= $baseUrl ?>?page=profile">Profil Saya (<?= htmlspecialchars($namaUser) ?>)</a>

        <!-- Ketika diklik, user diarahkan ke proses logout. -->
        <a href="<?= $baseUrl ?>?page=logout" class="logout-link">Keluar</a>
      </div>
    </div>
  </header>

  <!-- HERO BERANDA -->
  <!-- Bagian sambutan yang menampilkan nama user dan tombol menuju daftar seminar. -->
  <section class="hero">
    <div class="hero-content">
      <!-- Nama user diambil dari session dan ditampilkan pada halaman. -->
      <h1>Halo, <?= htmlspecialchars($namaUser) ?>!<br>Selamat datang kembali di SIPENA.</h1>

      <p>Temukan seminar menarik, daftar dengan mudah, dan pantau status pendaftaranmu di sini.</p>

      <!-- Tombol untuk membuka halaman daftar seminar. -->
      <a href="<?= $baseUrl ?>?page=seminars" class="btn-seminar">
        Lihat Seminar <span>&#8594;</span>
      </a>
    </div>

    <!-- Menampilkan ilustrasi utama pada bagian hero. -->
    <div class="hero-image">
      <img src="<?= $assetUrl ?>/assets/hero-sipena.png" alt="Ilustrasi SIPENA">
    </div>
  </section>

  <!-- STATISTIK DAN PANEL SEMINAR -->
  <!-- Bagian utama beranda yang menampilkan ringkasan aktivitas user dan informasi seminar. -->
  <main class="main-content">
    <div class="container">

      <!-- KARTU STATISTIK -->
      <!-- Menampilkan empat jenis informasi dalam bentuk angka. -->
      <section class="stats-grid">

        <!-- Statistik jumlah seminar yang tersedia. -->
        <div class="stat-card">
          <img src="<?= $assetUrl ?>/assets/icon-calendar.png" alt="Seminar Tersedia" class="stat-icon">
          <div class="stat-info">
            <!-- Nilai jumlah seminar diambil dari hasil perhitungan PHP. -->
            <strong><?= (int) $jumlahSeminarTersedia ?></strong>
            <span>Seminar Tersedia</span>
          </div>
        </div>

        <!-- Statistik jumlah seminar yang diikuti user. -->
        <div class="stat-card">
          <img src="<?= $assetUrl ?>/assets/data_peserta.png" alt="Seminar Diikuti" class="stat-icon">
          <div class="stat-info">
            <strong><?= (int) $jumlahDiikuti ?></strong>
            <span>Seminar Diikuti</span>
          </div>
        </div>

        <!-- Statistik jumlah pendaftaran yang masih menunggu konfirmasi. -->
        <div class="stat-card">
          <img src="<?= $assetUrl ?>/assets/icon-hourglass.png" alt="Menunggu Konfirmasi" class="stat-icon">
          <div class="stat-info">
            <strong><?= (int) $jumlahMenunggu ?></strong>
            <span>Menunggu Konfirmasi</span>
          </div>
        </div>

        <!-- Statistik jumlah seminar yang sudah selesai. -->
        <div class="stat-card">
          <img src="<?= $assetUrl ?>/assets/icon-check-circle.png" alt="Seminar Selesai" class="stat-icon">
          <div class="stat-info">
            <strong><?= (int) $jumlahSelesai ?></strong>
            <span>Seminar Selesai</span>
          </div>
        </div>
      </section>

      <!-- PANEL INFORMASI SEMINAR -->
      <!-- Menampilkan seminar mendatang dan seminar terbaru dalam dua panel. -->
      <section class="panels-grid">

        <!-- PANEL SEMINAR MENDATANG -->
        <div class="panel-box">
          <div class="panel-header">
            <div class="panel-title">
              <img src="<?= $assetUrl ?>/assets/icon-presentation.png" alt="Seminar Saya" class="panel-icon">
              <h2>Seminar Saya yang Akan Datang</h2>
            </div>

            <!-- Link untuk melihat seluruh daftar seminar. -->
            <a href="<?= $baseUrl ?>?page=seminars" class="see-all-link">
              <span>Lihat Semua</span>
              <img src="<?= $assetUrl ?>/assets/arrow-right-blue.png" alt="Panah" class="small-arrow">
            </a>
          </div>

          <!-- Mengecek apakah user memiliki seminar yang akan datang. -->
          <?php if ($seminarMendatang): ?>
            <div class="seminar-card">

              <!-- Menampilkan poster seminar mendatang. -->
              <img src="<?= htmlspecialchars($posterMendatang) ?>" alt="<?= htmlspecialchars($seminarMendatang['nama_seminar']) ?>" class="seminar-thumb">

              <div class="seminar-body">
                <div class="seminar-top">
                  <!-- Menampilkan nama seminar dan status pendaftaran user. -->
                  <h3><?= htmlspecialchars($seminarMendatang['nama_seminar']) ?></h3>
                  <span class="badge badge-terdaftar"><?= htmlspecialchars($seminarMendatang['status_pendaftaran']) ?></span>
                </div>

                <!-- Menampilkan informasi tanggal, lokasi, dan waktu seminar. -->
                <div class="seminar-meta">
                  <div class="meta-row">
                    <img src="<?= $assetUrl ?>/assets/icon-calendar.png" alt="Tanggal" class="meta-icon">
                    <span><?= htmlspecialchars($seminarMendatang['tanggal']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="<?= $assetUrl ?>/assets/icon-location.png" alt="Lokasi" class="meta-icon">
                    <span><?= htmlspecialchars($seminarMendatang['lokasi']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="<?= $assetUrl ?>/assets/icon-clock.png" alt="Waktu" class="meta-icon">
                    <span><?= htmlspecialchars($seminarMendatang['waktu']) ?></span>
                  </div>
                </div>

                <!-- Tombol detail mengarahkan user ke halaman detail seminar berdasarkan ID seminar. -->
                <div class="seminar-action">
                  <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= (int) $seminarMendatang['id_seminar'] ?>" class="btn-detail">
                    <span>Detail</span>
                    <img src="<?= $assetUrl ?>/assets/panah-kanan.png" alt="Panah" class="btn-arrow-sm">
                  </a>
                </div>
              </div>
            </div>

          <?php else: ?>
            <!-- Tampilan alternatif jika user belum memiliki seminar mendatang. -->
            <div class="seminar-card seminar-card-empty">
              <div class="seminar-body">
                <h3>Belum ada seminar yang akan datang</h3>
                <p>Silakan pilih seminar yang tersedia di halaman daftar seminar.</p>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <!-- PANEL SEMINAR TERBARU -->
        <div class="panel-box">
          <div class="panel-header">
            <div class="panel-title">
              <img src="<?= $assetUrl ?>/assets/icon-sparkles.png" alt="Seminar Terbaru" class="panel-icon">
              <h2>Seminar Terbaru</h2>
            </div>

            <!-- Link untuk membuka halaman yang menampilkan semua seminar. -->
            <a href="<?= $baseUrl ?>?page=seminars" class="see-all-link">
              <span>Lihat Semua</span>
              <img src="<?= $assetUrl ?>/assets/arrow-right-blue.png" alt="Panah" class="small-arrow">
            </a>
          </div>

          <!-- Mengecek apakah data seminar terbaru tersedia. -->
          <?php if ($seminarTerbaru): ?>
            <div class="seminar-card">

              <!-- Menampilkan poster seminar terbaru. -->
              <img src="<?= htmlspecialchars($posterTerbaru) ?>" alt="<?= htmlspecialchars($seminarTerbaru['nama_seminar']) ?>" class="seminar-thumb">

              <div class="seminar-body">
                <div class="seminar-top">
                  <!-- Menampilkan nama dan status seminar terbaru. -->
                  <h3><?= htmlspecialchars($seminarTerbaru['nama_seminar']) ?></h3>
                  <span class="badge badge-tersedia"><?= htmlspecialchars($seminarTerbaru['status']) ?></span>
                </div>

                <!-- Menampilkan tanggal, lokasi, dan waktu seminar terbaru. -->
                <div class="seminar-meta">
                  <div class="meta-row">
                    <img src="<?= $assetUrl ?>/assets/icon-calendar.png" alt="Tanggal" class="meta-icon">
                    <span><?= htmlspecialchars($seminarTerbaru['tanggal']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="<?= $assetUrl ?>/assets/icon-location.png" alt="Lokasi" class="meta-icon">
                    <span><?= htmlspecialchars($seminarTerbaru['lokasi']) ?></span>
                  </div>
                  <div class="meta-row">
                    <img src="<?= $assetUrl ?>/assets/icon-clock.png" alt="Waktu" class="meta-icon">
                    <span><?= htmlspecialchars($seminarTerbaru['waktu']) ?></span>
                  </div>
                </div>

                <!-- Tombol detail menuju halaman informasi seminar yang dipilih. -->
                <div class="seminar-action">
                  <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= (int) $seminarTerbaru['id_seminar'] ?>" class="btn-detail">
                    <span>Detail</span>
                    <img src="<?= $assetUrl ?>/assets/panah-kanan.png" alt="Panah" class="btn-arrow-sm">
                  </a>
                </div>
              </div>
            </div>

          <?php else: ?>
            <!-- Tampilan alternatif jika belum ada data seminar yang tersedia. -->
            <div class="seminar-card seminar-card-empty">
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