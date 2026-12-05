<?php
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

$allSeminars = array();
if (isset($seminars) && is_array($seminars)) {
    $allSeminars = $seminars;
} elseif (isset($seminarModel) && is_object($seminarModel) && method_exists($seminarModel, 'getAll')) {
    $fetched = $seminarModel->getAll();
    if (is_array($fetched)) {
        $allSeminars = $fetched;
    }
}

$allRegistrations = array();
if (isset($registrations) && is_array($registrations)) {
    $allRegistrations = $registrations;
} elseif (isset($registrationModel) && is_object($registrationModel) && method_exists($registrationModel, 'getAll')) {
    $fetchedReg = $registrationModel->getAll();
    if (is_array($fetchedReg)) {
        $allRegistrations = $fetchedReg;
    }
}

$totalSeminar = isset($totalSeminar) ? (int) $totalSeminar : (!empty($allSeminars) ? count($allSeminars) : 10);
$totalPendaftaran = isset($totalPendaftaran) ? (int) $totalPendaftaran : (!empty($allRegistrations) ? count($allRegistrations) : 143);

if (isset($pendaftarAktif)) {
    $pendaftarAktif = (int) $pendaftarAktif;
} elseif (!empty($allRegistrations)) {
    $aktifCount = 0;
    foreach ($allRegistrations as $reg) {
        $st = strtolower(trim(isset($reg['status_pendaftaran']) ? $reg['status_pendaftaran'] : (isset($reg['status']) ? $reg['status'] : '')));
        if (in_array($st, array('terverifikasi', 'diterima', 'disetujui', 'aktif', 'verified', 'approved'), true)) {
            $aktifCount++;
        }
    }
    $pendaftarAktif = $aktifCount;
} else {
    $pendaftarAktif = 80;
}

$latestSeminars = array();
if (isset($recentSeminars) && is_array($recentSeminars)) {
    $latestSeminars = array_slice($recentSeminars, 0, 3);
} elseif (!empty($allSeminars)) {
    $latestSeminars = array_slice($allSeminars, 0, 3);
}

$chartLabels = isset($chartLabels) && is_array($chartLabels)
    ? $chartLabels
    : array('Agu', 'Sep', 'Okt', 'Nov', 'Des');

$chartData = isset($chartData) && is_array($chartData)
    ? $chartData
    : array(22, 58, 102, 124, 86);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SIPENA - Dashboard</title>

  <!-- Google Fonts: Bevan untuk judul Dashboard + fallback sans-serif -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Bevan&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  />

  <!-- CSS Eksternal -->
  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/dashboard_panitia.css" />

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <div class="app-layout" id="appLayout">
    <!-- Sidebar Navigasi (Muncul saat hamburger diklik) -->
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
      <div class="sidebar-top">
        <a href="index.php?page=beranda" class="sidebar-brand" aria-label="Beranda SIPENA">
          <img src="/seminar-information-website/SIPENA/public/assets/logo.png" alt="Logo SIPENA" class="brand-img" />
        </a>

        <nav class="sidebar-nav">
          <a href="index.php?page=dashboard" class="nav-item active">
            <img src="/seminar-information-website/SIPENA/public/assets/dashboard.png" alt="" class="nav-icon" aria-hidden="true" />
            <span>Dashboard</span>
          </a>

          <a href="index.php?page=kelola_seminar" class="nav-item">
            <img src="/seminar-information-website/SIPENA/public/assets/kelolaSeminar.png" alt="" class="nav-icon" aria-hidden="true" />
            <span>Kelola Seminar</span>
          </a>

          <a href="index.php?page=kelola_pendaftaran" class="nav-item">
            <img src="/seminar-information-website/SIPENA/public/assets/dataPeserta.png" alt="" class="nav-icon" aria-hidden="true" />
            <span>Data Peserta</span>
          </a>

          <a href="index.php?page=kelola_pendaftaran" class="nav-item">
            <img src="/seminar-information-website/SIPENA/public/assets/pendaftaran.png" alt="" class="nav-icon" aria-hidden="true" />
            <span>Pendaftaran</span>
          </a>

          <a href="index.php?page=profile" class="nav-item">
            <img src="/seminar-information-website/SIPENA/public/assets/pengaturan.png" alt="" class="nav-icon" aria-hidden="true" />
            <span>Pengaturan</span>
          </a>
        </nav>
      </div>

      <!-- Tombol Keluar di Bagian Bawah -->
      <div class="sidebar-bottom">
        <a href="index.php?page=logout" class="nav-item logout-link">
          <img src="/seminar-information-website/SIPENA/public/assets/keluar.png" alt="" class="nav-icon" aria-hidden="true" />
          <span>Keluar</span>
        </a>
      </div>
    </aside>

    <!-- Area Kanan (Navbar Putih Ramping + Konten dengan bgSIPENA.png) -->
    <div class="main-wrapper" id="mainWrapper">
      <header class="navbar">
        <div class="navbar-left">
          <button
            type="button"
            class="hamburger-btn"
            id="hamburgerBtn"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
          >
            <span></span>
            <span></span>
            <span></span>
          </button>

          <a href="index.php?page=beranda" class="navbar-brand" aria-label="Beranda SIPENA">
            <img src="/seminar-information-website/SIPENA/public/assets/logo.png" alt="Logo SIPENA" class="brand-img" />
          </a>
        </div>

        <div class="navbar-right">
          <div class="user-menu" id="userMenu">
            <button type="button" class="user-btn" id="userBtn" aria-expanded="false">
              <span class="user-avatar" aria-hidden="true">
                <img src="/seminar-information-website/SIPENA/public/assets/userSIPENA.png" alt="Avatar Panitia" class="user-avatar-img" />
              </span>
              <span class="user-name"></span>
              <svg class="chevron-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m5 7.5 5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>

            <div class="dropdown-menu" id="dropdownMenu">
              <a href="index.php?page=profile">Profil Panitia (<?= htmlspecialchars($namaPanitia) ?>)</a>
              <a href="index.php?page=logout" class="logout-item">Keluar</a>
            </div>
          </div>
        </div>
      </header>

      <!-- Konten Dashboard -->
      <main class="dashboard-container">
        <section class="page-header">
          <h1>Dashboard</h1>
          <p>Ringkasan aktivitas SIPENA</p>
        </section>

        <!-- 3 Kartu Ringkasan -->
        <section class="summary-grid" aria-label="Ringkasan statistik">
          <article class="stat-card card-seminar">
            <div class="stat-info">
              <h2>Total<br />Seminar</h2>
              <p class="stat-number"><?= (int) $totalSeminar ?></p>
            </div>
          </article>

          <article class="stat-card card-pendaftar">
            <div class="stat-info">
              <h2>Total<br />Pendaftaran</h2>
              <p class="stat-number"><?= (int) $totalPendaftaran ?></p>
            </div>
          </article>

          <article class="stat-card card-aktif">
            <div class="stat-info">
              <h2>Pendaftar<br />Aktif</h2>
              <p class="stat-number"><?= (int) $pendaftarAktif ?></p>
            </div>
          </article>
        </section>

        <!-- Bagian Bawah: Grafik + Seminar Terbaru -->
        <section class="content-grid">
          <article class="panel chart-panel">
            <h2 class="panel-title">Statistik Pendaftaran</h2>
            <div class="chart-wrapper">
              <canvas id="registrationChart"></canvas>
            </div>
          </article>

          <article class="panel seminar-panel">
            <h2 class="panel-title">Seminar Terbaru</h2>
            <ul class="seminar-list">
              <?php if (!empty($latestSeminars)): ?>
                <?php foreach ($latestSeminars as $semItem): ?>
                  <?php
                  $judulItem = !empty($semItem['nama_seminar']) ? $semItem['nama_seminar'] : 'Seminar';
                  $statusItem = !empty($semItem['status']) ? $semItem['status'] : 'Aktif';
                  $jumlahItem = isset($semItem['jumlah_pendaftar'])
                    ? (int) $semItem['jumlah_pendaftar']
                    : (isset($semItem['terdaftar']) ? (int) $semItem['terdaftar'] : (isset($semItem['kuota']) ? (int) $semItem['kuota'] : 0));
                  ?>
                  <li class="seminar-item">
                    <h3><?= htmlspecialchars($judulItem) ?></h3>
                    <p><?= htmlspecialchars($statusItem) ?> &bull; <?= $jumlahItem ?> peserta</p>
                  </li>
                <?php endforeach; ?>
              <?php else: ?>
                <li class="seminar-item">
                  <h3>Seminar Teknologi</h3>
                  <p>Aktif &bull; 35 peserta</p>
                </li>
                <li class="seminar-item">
                  <h3>Workshop UI/UX</h3>
                  <p>Aktif &bull; 35 peserta</p>
                </li>
                <li class="seminar-item">
                  <h3>Seminar Data</h3>
                  <p>Aktif &bull; 35 peserta</p>
                </li>
              <?php endif; ?>
            </ul>
          </article>
        </section>
      </main>
    </div>
  </div>

  <script>
    // 1. Grafik Batang Chart.js
    const labelsBulan = <?= json_encode(array_values($chartLabels)) ?>;
    const dataPendaftar = <?= json_encode(array_map('intval', array_values($chartData))) ?>;

    const ctx = document.getElementById('registrationChart').getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labelsBulan,
        datasets: [{
          label: 'Pendaftar',
          data: dataPendaftar,
          backgroundColor: '#2563A6',
          hoverBackgroundColor: '#173B6C',
          borderRadius: 2,
          barPercentage: 0.44,
          categoryPercentage: 0.82
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#173B6C',
            padding: 10,
            cornerRadius: 8,
            callbacks: {
              label: (context) => ` ${context.parsed.y} pendaftar`
            }
          }
        },
        scales: {
          x: {
            grid: { display: false },
            border: { display: false },
            ticks: {
              color: '#52647A',
              font: {
                family: "'Open Sauce', 'Open Sauce Sans', 'Plus Jakarta Sans', sans-serif",
                size: 13
              }
            }
          },
          y: {
            beginAtZero: true,
            grid: { display: false },
            border: { display: false },
            ticks: { display: false }
          }
        }
      }
    });

    // 2. Toggle Sidebar (Buka dari hamburger, tutup dengan klik area kosong luar sidebar)
    const appLayout = document.getElementById('appLayout');
    const sidebar = document.getElementById('sidebar');
    const hamburgerBtn = document.getElementById('hamburgerBtn');

    function setSidebarState(isOpen) {
      appLayout.classList.toggle('sidebar-open', isOpen);
      hamburgerBtn.setAttribute('aria-expanded', isOpen);
    }

    hamburgerBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !appLayout.classList.contains('sidebar-open');
      setSidebarState(willOpen);
    });

    document.addEventListener('click', (e) => {
      if (
        appLayout.classList.contains('sidebar-open') &&
        !sidebar.contains(e.target) &&
        !hamburgerBtn.contains(e.target)
      ) {
        setSidebarState(false);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && appLayout.classList.contains('sidebar-open')) {
        setSidebarState(false);
      }
    });

    // 3. Interaksi Dropdown "Panitia"
    const userBtn = document.getElementById('userBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');

    userBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = dropdownMenu.classList.toggle('show');
      userBtn.setAttribute('aria-expanded', isOpen);
    });

    document.addEventListener('click', (e) => {
      if (!userBtn.contains(e.target) && !dropdownMenu.contains(e.target)) {
        dropdownMenu.classList.remove('show');
        userBtn.setAttribute('aria-expanded', 'false');
      }
    });
  </script>
</body>
</html>