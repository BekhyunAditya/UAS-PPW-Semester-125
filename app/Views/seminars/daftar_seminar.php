<?php
// CEK SESSION
// Mengecek apakah session sudah berjalan. Kalau belum, session dimulai.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil URL utama aplikasi dan URL folder aset seperti gambar dan CSS.
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Mengambil data user dari session jika tersedia dan berbentuk array.
$user = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;

// Mengambil role user untuk menentukan menu navigasi yang ditampilkan.
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';

// Mengambil nama user untuk ditampilkan pada menu akun.
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : '';

// Mengambil kata kunci dari parameter GET bernama q.
// Jika q tidak tersedia, sistem akan mencoba mengambil dari cari-seminar.
// trim() digunakan untuk menghapus spasi di awal dan akhir input.
$keyword = isset($_GET['q']) ? trim($_GET['q']) : (isset($_GET['cari-seminar']) ? trim($_GET['cari-seminar']) : '');

// Mengambil filter status dari parameter GET bernama status.
// Jika tidak tersedia, sistem mencoba mengambil kategori.
// Pilihan "Semua Kategori" dianggap tidak menggunakan filter.
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : (isset($_GET['kategori']) && $_GET['kategori'] !== 'Semua Kategori' ? trim($_GET['kategori']) : '');

// MENGAMBIL DATA SEMINAR
// Kalau variabel $seminars sudah tersedia dalam bentuk array, gunakan data tersebut.
// Jika belum, ambil seluruh data seminar melalui seminarModel.
// getAll() menerima kata kunci dan filter agar data bisa dicari sesuai input user.
$rawSeminars = (isset($seminars) && is_array($seminars))
    ? $seminars
    : ((isset($seminarModel) && is_object($seminarModel)) ? $seminarModel->getAll($keyword, $statusFilter) : array());

// MELAKUKAN FILTER DATA SEMINAR
// Menyiapkan array kosong untuk menyimpan seminar yang sesuai dengan pencarian dan filter.
$filteredSeminars = array();

// Memeriksa setiap data seminar yang sudah diambil.
foreach ($rawSeminars as $item) {
    // Mengambil judul seminar. Jika tidak tersedia, gunakan string kosong.
    $judul = isset($item['nama_seminar']) ? $item['nama_seminar'] : '';

    // Mengambil lokasi seminar.
    $lokasi = isset($item['lokasi']) ? $item['lokasi'] : '';

    // Mengambil status seminar.
    $statusItem = isset($item['status']) ? $item['status'] : '';

    // Mengambil kategori seminar.
    $katItem = isset($item['kategori']) ? $item['kategori'] : '';

    // Mengecek apakah judul atau lokasi seminar mengandung kata kunci pencarian.
    // stripos() digunakan untuk mencari teks tanpa membedakan huruf besar dan kecil.
    // Jika keyword kosong, semua seminar dianggap sesuai.
    $matchKeyword = ($keyword === '')
        || (stripos($judul, $keyword) !== false)
        || (stripos($lokasi, $keyword) !== false);

    // Mengecek apakah status atau kategori seminar sesuai dengan filter yang dipilih.
    // strcasecmp() membandingkan teks tanpa membedakan huruf besar dan kecil.
    // Jika filter kosong, semua status dan kategori dianggap sesuai.
    $matchFilter = ($statusFilter === '')
        || (strcasecmp($statusItem, $statusFilter) === 0)
        || ($katItem !== '' && strcasecmp($katItem, $statusFilter) === 0);

    // Seminar dimasukkan ke array hasil jika cocok dengan pencarian dan filter.
    if ($matchKeyword && $matchFilter) {
        $filteredSeminars[] = $item;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <!-- Mengatur karakter agar teks dan simbol dapat ditampilkan dengan benar. -->
  <meta charset="UTF-8">

  <!-- Membuat tampilan halaman menyesuaikan ukuran layar perangkat. -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Judul yang ditampilkan pada tab browser. -->
  <title>Daftar Seminar - SIPENA</title>

  <!-- Menghubungkan Google Fonts untuk menggunakan font pada halaman. -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <!-- Menghubungkan CSS khusus halaman daftar seminar dan navbar. -->
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/daftar_seminar.css">
  <link rel="stylesheet" href="<?= $assetUrl ?>/css/navbar.css">
</head>
<body>

  <!-- NAVBAR -->
  <!-- Bagian navigasi yang berisi logo, menu halaman, dan menu akun. -->
  <header class="navbar">
    <div class="logo">
      <!-- Logo SIPENA dapat diklik untuk kembali ke halaman beranda. -->
      <a href="<?= $baseUrl ?>?page=beranda">
        <img src="<?= $assetUrl ?>/assets/sipena.png" alt="Logo SIPENA">
      </a>
    </div>

    <!-- Menu navigasi utama. -->
    <nav class="nav-menu">
      <a href="<?= $baseUrl ?>?page=beranda">Beranda</a>
      <a href="<?= $baseUrl ?>?page=seminars" class="active">Seminar</a>

      <!-- Menu disesuaikan dengan role user. -->
      <?php if ($roleUser === 'penyelenggara'): ?>
        <!-- Jika role penyelenggara, tampilkan menu Dashboard. -->
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <!-- Jika bukan penyelenggara, tampilkan menu Status Saya. -->
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <!-- MENU AKUN USER -->
    <!-- Mengecek apakah user sudah login untuk menentukan tombol yang ditampilkan. -->
    <?php if ($user): ?>
      <!-- Jika sudah login, tampilkan menu akun. -->
      <div class="account-menu">
        <!-- Checkbox digunakan untuk mengatur dropdown akun melalui CSS. -->
        <input type="checkbox" id="account-toggle" class="account-checkbox">

        <!-- Label menjadi pemicu untuk membuka atau menutup dropdown. -->
        <label for="account-toggle" class="account-trigger">
          <img src="<?= $assetUrl ?>/assets/account-icon.png" alt="Akun" class="account-avatar">
          <img src="<?= $assetUrl ?>/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
        </label>

        <!-- Isi dropdown akun. -->
        <div class="account-dropdown">
          <!-- Menampilkan link profil dan nama user jika tersedia. -->
          <a href="<?= $baseUrl ?>?page=profile">Profil Saya<?= $namaUser !== '' ? ' (' . htmlspecialchars($namaUser) . ')' : '' ?></a>

          <!-- Link untuk keluar dari akun. -->
          <a href="<?= $baseUrl ?>?page=logout" class="logout-link">Keluar</a>
        </div>
      </div>
    <?php else: ?>
      <!-- Jika belum login, tampilkan tombol Masuk dan Daftar. -->
      <div class="auth-buttons">
        <a href="<?= $baseUrl ?>?page=login" class="btn-masuk">Masuk</a>
        <a href="<?= $baseUrl ?>?page=register" class="btn-daftar">Daftar</a>
      </div>
    <?php endif; ?>
  </header>

  <!-- KONTEN UTAMA -->
  <!-- Bagian yang menampilkan judul halaman, pencarian, filter, dan daftar seminar. -->
  <main class="main-wrapper">
    <div class="container">
      <h1>Daftar Seminar</h1>

      <!-- FORM PENCARIAN DAN FILTER -->
      <!-- Method GET digunakan agar kata kunci dan filter dikirim melalui URL. -->
      <form method="GET" action="<?= $baseUrl ?>" class="pencarian">

        <!-- Menyimpan parameter halaman agar setelah pencarian tetap berada di halaman seminar. -->
        <input type="hidden" name="page" value="seminars">

        <div class="input-box">
          <!-- Input untuk mencari seminar berdasarkan judul atau lokasi.
               Value digunakan agar kata kunci sebelumnya tetap muncul setelah pencarian. -->
          <input type="text" name="q" placeholder="Cari seminar berdasarkan judul atau lokasi..." value="<?= htmlspecialchars($keyword) ?>">
        </div>

        <div class="filter-kategori">
          <!-- Dropdown untuk memilih status seminar.
               onchange akan langsung mengirim form ketika pilihan berubah. -->
          <select name="status" onchange="this.form.submit()">

            <!-- Pilihan untuk menampilkan semua status seminar. -->
            <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua Status</option>

            <!-- Pilihan untuk menampilkan seminar berstatus Aktif. -->
            <option value="Aktif" <?= $statusFilter === 'Aktif' ? 'selected' : '' ?>>Aktif</option>

            <!-- Pilihan untuk menampilkan seminar berstatus Tersedia. -->
            <option value="Tersedia" <?= $statusFilter === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>

            <!-- Pilihan untuk menampilkan seminar berstatus Selesai. -->
            <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
          </select>
        </div>
      </form>

      <!-- DAFTAR KARTU SEMINAR -->
      <div class="daftar-seminar">

        <!-- Mengecek apakah ada seminar yang sesuai dengan pencarian dan filter. -->
        <?php if (!empty($filteredSeminars)): ?>

          <!-- Menampilkan setiap seminar menggunakan perulangan foreach.
               $index digunakan untuk mengetahui urutan seminar. -->
          <?php foreach ($filteredSeminars as $index => $sem): ?>

            <?php
            // MENGAMBIL DETAIL SETIAP SEMINAR

            // Mengambil ID seminar dan mengubahnya menjadi integer.
            $idSem = isset($sem['id_seminar']) ? (int) $sem['id_seminar'] : 0;

            // Mengambil nama seminar. Jika kosong, gunakan nama default "Seminar".
            $namaSem = isset($sem['nama_seminar']) ? $sem['nama_seminar'] : 'Seminar';

            // Mengambil tanggal seminar. Jika tidak tersedia, tampilkan tanda "-".
            $tglSem = isset($sem['tanggal']) ? $sem['tanggal'] : '-';

            // Mengambil waktu seminar.
            $waktuSem = isset($sem['waktu']) ? $sem['waktu'] : '-';

            // Mengambil lokasi seminar.
            $lokasiSem = isset($sem['lokasi']) ? $sem['lokasi'] : '-';

            // Mengambil status seminar. Jika kosong, gunakan status default "Tersedia".
            $statusSem = isset($sem['status']) ? $sem['status'] : 'Tersedia';

            // Menentukan poster default berdasarkan urutan seminar.
            // Jika index genap, gunakan seminar1.png. Jika ganjil, gunakan seminar2.png.
            $defaultPoster = ($index % 2 === 0)
                ? $assetUrl . '/assets/seminar1.png'
                : $assetUrl . '/assets/seminar2.png';

            // Jika seminar memiliki poster sendiri, gunakan poster tersebut.
            // Jika tidak, gunakan poster default yang sudah ditentukan sebelumnya.
            // ltrim() menghapus karakter "/" di awal nama file poster.
            $posterSem = !empty($sem['poster'])
                ? $assetUrl . '/assets/' . ltrim($sem['poster'], '/')
                : $defaultPoster;

            // Menentukan class CSS berdasarkan urutan seminar.
            // Class ini dapat digunakan untuk memberikan tampilan berbeda pada kartu.
            $cardClass = ($index % 2 === 0) ? 'seminar-satu' : 'seminar-dua';
            ?>

            <!-- KARTU INFORMASI SEMINAR -->
            <!-- Setiap seminar ditampilkan dalam satu elemen article. -->
            <article class="seminar-card <?= $cardClass ?>">

              <!-- Bagian gambar poster seminar. -->
              <div class="gambar-seminar">
                <img src="<?= htmlspecialchars($posterSem) ?>" alt="<?= htmlspecialchars($namaSem) ?>">
              </div>

              <!-- Bagian informasi seminar. -->
              <div class="informasi-seminar">

                <!-- Menampilkan nama seminar. -->
                <h2><?= htmlspecialchars($namaSem) ?></h2>

                <!-- Menampilkan jadwal seminar berupa tanggal dan waktu. -->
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

                <!-- Menampilkan lokasi pelaksanaan seminar. -->
                <p class="lokasi-seminar">
                  <img src="<?= $assetUrl ?>/assets/lokasi.png" alt="Ikon lokasi">
                  <span><?= htmlspecialchars($lokasiSem) ?></span>
                </p>
              </div>

              <!-- Bagian status seminar dan tombol detail. -->
              <div class="aksi-seminar">

                <!-- Menampilkan status seminar. -->
                <span class="status-seminar"><?= htmlspecialchars($statusSem) ?></span>

                <!-- Mengarahkan user ke halaman detail berdasarkan ID seminar yang dipilih. -->
                <a href="<?= $baseUrl ?>?page=detail_seminar&id=<?= $idSem ?>" class="tombol-detail">
                  <span>Detail</span>
                  <img src="<?= $assetUrl ?>/assets/panah-kanan.png" alt="Ikon panah">
                </a>
              </div>
            </article>

          <!-- Akhir perulangan untuk menampilkan semua seminar. -->
          <?php endforeach; ?>

        <?php else: ?>
          <!-- Tampilan jika tidak ada seminar yang cocok dengan pencarian atau filter. -->
          <div class="empty-state">
            <p>Belum ada seminar yang sesuai dengan pencarian atau filter.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</body>
</html>