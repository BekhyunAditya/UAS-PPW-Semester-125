<?php
// Ambil base URL sama folder aset biar path gambar & CSS aman
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Ambil data user dari session; kalo kosong ya pake 'Panitia' aja
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

// Siapin semua data seminar dari variabel controller atau langsung narik dari Model
$allSeminars = array();
if (isset($seminars) && is_array($seminars)) {
    $allSeminars = $seminars;
} elseif (isset($seminarModel) && is_object($seminarModel) && method_exists($seminarModel, 'getAll')) {
    $fetched = $seminarModel->getAll();
    if (is_array($fetched)) {
        $allSeminars = $fetched;
    }
}

// Siapin semua data pendaftaran dari variabel controller atau langsung narik dari Model
$allRegistrations = array();
if (isset($registrations) && is_array($registrations)) {
    $allRegistrations = $registrations;
} elseif (isset($registrationModel) && is_object($registrationModel) && method_exists($registrationModel, 'getAll')) {
    $fetchedReg = $registrationModel->getAll();
    if (is_array($fetchedReg)) {
        $allRegistrations = $fetchedReg;
    }
}

// Itung jumlah pendaftar per seminar buat cadangan kalo di data seminar belom ada hitungannya
$regCountBySeminar = array();
foreach ($allRegistrations as $reg) {
    $sId = isset($reg['id_seminar']) ? (int) $reg['id_seminar'] : (isset($reg['seminar_id']) ? (int) $reg['seminar_id'] : 0);
    if ($sId > 0) {
        if (!isset($regCountBySeminar[$sId])) {
            $regCountBySeminar[$sId] = 0;
        }
        $regCountBySeminar[$sId]++;
    }
}

// Angka ringkasan di kartu atas: pake yg udah dikirim controller kalo ada, kalo ga ya itung sendiri
$totalSeminar = isset($totalSeminar) ? (int) $totalSeminar : count($allSeminars);
$totalPendaftaran = isset($totalPendaftaran) ? (int) $totalPendaftaran : count($allRegistrations);

if (isset($pendaftarAktif)) {
    $pendaftarAktif = (int) $pendaftarAktif;
} else {
    // Itung pendaftar yg statusnya udah dianggap aktif/diterima
    $aktifCount = 0;
    foreach ($allRegistrations as $reg) {
        $st = strtolower(trim(isset($reg['status_pendaftaran']) ? $reg['status_pendaftaran'] : (isset($reg['status']) ? $reg['status'] : '')));
        if (in_array($st, array('terverifikasi', 'diterima', 'disetujui', 'aktif', 'verified', 'approved'), true)) {
            $aktifCount++;
        }
    }
    $pendaftarAktif = $aktifCount;
}

// Ambil maksimal 3 seminar terbaru buat ditampilin di panel samping
$latestSeminars = array();
if (isset($recentSeminars) && is_array($recentSeminars)) {
    $latestSeminars = array_slice($recentSeminars, 0, 3);
} elseif (!empty($allSeminars)) {
    $latestSeminars = array_slice($allSeminars, 0, 3);
}

// Label bulan buat grafik (default Agu - Des)
$chartLabels = isset($chartLabels) && is_array($chartLabels)
    ? $chartLabels
    : array('Agu', 'Sep', 'Okt', 'Nov', 'Des');

// Data grafik per bulan: pake $chartData kalo udah ada, kalo ga ya rekap otomatis dari tanggal daftar
if (isset($chartData) && is_array($chartData)) {
    $finalChartData = array_map('intval', array_values($chartData));
} else {
    $monthMap = array(
        '08' => 0, '8' => 0,
        '09' => 1, '9' => 1,
        '10' => 2,
        '11' => 3,
        '12' => 4,
    );
    $finalChartData = array(0, 0, 0, 0, 0);

    foreach ($allRegistrations as $reg) {
        $tglRaw = !empty($reg['tanggal_daftar']) ? $reg['tanggal_daftar'] : (!empty($reg['created_at']) ? $reg['created_at'] : '');
        if ($tglRaw !== '') {
            $ts = strtotime($tglRaw);
            if ($ts !== false) {
                $bulanAngka = date('n', $ts);
                // Kalo bulannya masuk Agu-Des, tambahin hitungan ke index bulannya
                if (isset($monthMap[(string) $bulanAngka])) {
                    $idxBulan = $monthMap[(string) $bulanAngka];
                    $finalChartData[$idxBulan]++;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SIPENA - Dashboard</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Bevan&family=Mulish:wght@400;600;700&display=swap"
    rel="stylesheet"
  />

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/dashboard_panitia.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="collapsed">

  <!-- Sidebar navigasi kiri -->
  <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-header">
      <a href="<?= $baseUrl ?>?page=beranda" aria-label="Beranda SIPENA">
        <img src="<?= $assetUrl ?>/assets/logo.png" alt="Logo SIPENA" class="logo logo-sidebar" />
      </a>
      <button type="button" class="btn-close" id="btnClose" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="menu">
      <a href="<?= $baseUrl ?>?page=dashboard" class="menu-item active">
        <img src="<?= $assetUrl ?>/assets/dashboard.png" alt="" aria-hidden="true" />
        <span>Dashboard</span>
      </a>

      <a href="<?= $baseUrl ?>?page=kelola_seminar" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/kelolaSeminar.png" alt="" aria-hidden="true" />
        <span>Kelola Seminar</span>
      </a>

      <a href="<?= $baseUrl ?>?page=data_peserta" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/dataPeserta.png" alt="" aria-hidden="true" />
        <span>Data Peserta</span>
      </a>

      <a href="<?= $baseUrl ?>?page=kelola_pendaftaran" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/logoDaftar.png" alt="" aria-hidden="true" />
        <span>Pendaftaran</span>
      </a>

      <a href="<?= $baseUrl ?>?page=profile" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/user-white.png" alt="" aria-hidden="true" />
        <span>Profil Saya</span>
      </a>
    </nav>

    <a href="<?= $baseUrl ?>?page=logout" class="menu-item menu-exit">
      <img src="<?= $assetUrl ?>/assets/exit.png" alt="" aria-hidden="true" />
      <span>Keluar</span>
    </a>
  </aside>

  <!-- Pembungkus utama konten kanan -->
  <div class="main" id="main">

    <!-- Topbar burger menu + menu profil -->
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="btn-burger" id="btnBurger" aria-label="Buka menu" aria-expanded="false">
          <span></span><span></span><span></span>
        </button>
        <a href="<?= $baseUrl ?>?page=beranda" aria-label="Beranda SIPENA">
          <img src="<?= $assetUrl ?>/assets/logo.png" alt="Logo SIPENA" class="logo logo-topbar" />
        </a>
      </div>

      <!-- Profil + dropdown -->
      <div class="profile" id="profile">
        <button type="button" class="profile-btn" id="profileBtn" aria-haspopup="true" aria-expanded="false">
          <img src="<?= $assetUrl ?>/assets/profile-icon.jpeg" alt="" class="profile-icon" />
          <span class="profile-name"><?= htmlspecialchars($namaPanitia) ?></span>
          <img src="<?= $assetUrl ?>/assets/dropDown.png" alt="" class="chevron" />
        </button>

        <ul class="dropdown" id="dropdown">
          <li><a href="<?= $baseUrl ?>?page=profile">Profil Panitia (<?= htmlspecialchars($namaPanitia) ?>)</a></li>
          <li class="divider"></li>
          <li><a href="<?= $baseUrl ?>?page=logout" class="danger">Keluar</a></li>
        </ul>
      </div>
    </header>

    <!-- Isi utama dashboard -->
    <main class="content">
      <section class="page-header">
        <h1>Dashboard</h1>
        <p class="subtitle">Ringkasan aktivitas SIPENA.</p>
      </section>

      <!-- Tiga kartu ringkasan angka -->
      <section class="summary-grid" aria-label="Ringkasan statistik">
        <article class="stat-card card-seminar">
          <img src="<?= $assetUrl ?>/assets/icon-presentation.png" alt="" class="stat-logo" aria-hidden="true" />
          <div class="stat-info">
            <h2>Total<br />Seminar</h2>
            <p class="stat-number"><?= (int) $totalSeminar ?></p>
          </div>
        </article>

        <article class="stat-card card-pendaftar">
          <img src="<?= $assetUrl ?>/assets/totalPendaftar.png" alt="" class="stat-logo" aria-hidden="true" />
          <div class="stat-info">
            <h2>Total<br />Pendaftaran</h2>
            <p class="stat-number"><?= (int) $totalPendaftaran ?></p>
          </div>
        </article>

        <article class="stat-card card-aktif">
          <img src="<?= $assetUrl ?>/assets/icon-check-circle.png" alt="" class="stat-logo" aria-hidden="true" />
          <div class="stat-info">
            <h2>Pendaftar<br />Aktif</h2>
            <p class="stat-number"><?= (int) $pendaftarAktif ?></p>
          </div>
        </article>
      </section>

      <!-- Bagian bawah: grafik batang + daftar seminar terbaru -->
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
                // Ambil ID, judul, sama status seminar; fallback kalo nama key di array beda
                $semIdItem = isset($semItem['id_seminar']) ? (int) $semItem['id_seminar'] : (isset($semItem['id']) ? (int) $semItem['id'] : 0);
                $judulItem = !empty($semItem['nama_seminar'])
                    ? $semItem['nama_seminar']
                    : (!empty($semItem['judul']) ? $semItem['judul'] : 'Seminar');
                $statusItem = !empty($semItem['status']) ? $semItem['status'] : 'Aktif';

                // Tentukan jumlah pendaftar buat seminar ini dari data yg tersedia
                if (isset($semItem['jumlah_pendaftar'])) {
                    $jumlahItem = (int) $semItem['jumlah_pendaftar'];
                } elseif (isset($semItem['total_pendaftar'])) {
                    $jumlahItem = (int) $semItem['total_pendaftar'];
                } elseif ($semIdItem > 0 && isset($regCountBySeminar[$semIdItem])) {
                    $jumlahItem = (int) $regCountBySeminar[$semIdItem];
                } else {
                    $jumlahItem = 0;
                }
                ?>
                <li class="seminar-item">
                  <h3><?= htmlspecialchars($judulItem) ?></h3>
                  <p><?= htmlspecialchars($statusItem) ?> &bull; <?= $jumlahItem ?> peserta</p>
                </li>
              <?php endforeach; ?>
            <?php else: ?>
              <li class="seminar-item">
                <h3>Belum ada seminar</h3>
                <p>0 peserta</p>
              </li>
            <?php endif; ?>
          </ul>
        </article>
      </section>
    </main>
  </div>

  <script>
    // Oper label bulan sama angka pendaftar dari PHP ke JS buat digambar Chart.js
    const labelsBulan = <?= json_encode(array_values($chartLabels)) ?>;
    const dataPendaftar = <?= json_encode(array_values($finalChartData)) ?>;

    // Bikin grafik batang statistik pendaftaran
    const ctx = document.getElementById('registrationChart').getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labelsBulan,
        datasets: [{
          label: 'Pendaftar',
          data: dataPendaftar,
          backgroundColor: '#2563a6',
          hoverBackgroundColor: '#17386d',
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
            backgroundColor: '#17386d',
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
              color: '#4a5d7a',
              font: {
                family: "'Open Sauce', 'Mulish', sans-serif",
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

    // Atur buka-tutup sidebar pas tombol burger/close diklik atau pas pencet Esc
    const body = document.body;
    const btnBurger = document.getElementById('btnBurger');
    const btnClose = document.getElementById('btnClose');

    function setSidebarState(isOpen) {
      body.classList.toggle('collapsed', !isOpen);
      btnBurger.setAttribute('aria-expanded', isOpen);
    }

    btnBurger.addEventListener('click', (e) => {
      e.stopPropagation();
      setSidebarState(body.classList.contains('collapsed'));
    });

    btnClose.addEventListener('click', () => setSidebarState(false));

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !body.classList.contains('collapsed')) {
        setSidebarState(false);
      }
    });

    // Buka-tutup dropdown profil, terus nutup otomatis kalo klik di luar
    const profile = document.getElementById('profile');
    const profileBtn = document.getElementById('profileBtn');

    profileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = profile.classList.toggle('open');
      profileBtn.setAttribute('aria-expanded', open);
    });

    document.addEventListener('click', (e) => {
      if (!profile.contains(e.target)) {
        profile.classList.remove('open');
        profileBtn.setAttribute('aria-expanded', 'false');
      }
    });
  </script>
</body>
</html>