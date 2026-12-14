<?php
// URL dasar aplikasi sama folder aset biar path gambar & CSS aman
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Ambil data panitia yg lagi login; kalo kosong pake fallback 'Panitia'
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

// Siapin list pendaftaran dari variabel yg dikirim controller, atau ambil langsung dari Model kalo ada
$regList = array();
if (isset($participants) && is_array($participants)) {
    $regList = $participants;
} elseif (isset($registrations) && is_array($registrations)) {
    $regList = $registrations;
} elseif (isset($registrationModel) && is_object($registrationModel) && method_exists($registrationModel, 'getAll')) {
    $fetched = $registrationModel->getAll();
    if (is_array($fetched)) {
        $regList = $fetched;
    }
}

// Kumpulin opsi seminar buat dropdown filter (dari list seminar dulu, terus nyusul dari data peserta)
$seminarOptions = array();
if (isset($seminars) && is_array($seminars) && !empty($seminars)) {
    foreach ($seminars as $sem) {
        $semId = isset($sem['id_seminar']) ? (int) $sem['id_seminar'] : (isset($sem['id']) ? (int) $sem['id'] : 0);
        $semJudul = !empty($sem['judul']) ? $sem['judul'] : (!empty($sem['nama_seminar']) ? $sem['nama_seminar'] : '');
        if ($semId > 0 && $semJudul !== '') {
            $seminarOptions[$semId] = $semJudul;
        }
    }
}
foreach ($regList as $row) {
    $semId = isset($row['id_seminar']) ? (int) $row['id_seminar'] : 0;
    $semJudul = !empty($row['nama_seminar']) ? $row['nama_seminar'] : (!empty($row['judul_seminar']) ? $row['judul_seminar'] : '');
    if ($semId > 0 && $semJudul !== '' && !isset($seminarOptions[$semId])) {
        $seminarOptions[$semId] = $semJudul;
    }
}

// Tangkap nilai filter & pencarian dari query string URL
$selectedSeminar = isset($_GET['seminar_id']) ? (int) $_GET['seminar_id'] : 0;
$selectedStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$selectedId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Saring data peserta sesuai seminar, status, sama kata kunci yg lagi dicari
$filteredList = array();
foreach ($regList as $idx => $row) {
    $rowId = isset($row['id_pendaftaran']) ? (int) $row['id_pendaftaran'] : (isset($row['id']) ? (int) $row['id'] : ($idx + 1));
    $rowSemId = isset($row['id_seminar']) ? (int) $row['id_seminar'] : 0;
    $rowNama = !empty($row['nama_peserta']) ? $row['nama_peserta'] : (!empty($row['nama']) ? $row['nama'] : '-');
    $rowNim = !empty($row['nim']) ? $row['nim'] : (!empty($row['nim_nip']) ? $row['nim_nip'] : '-');
    $rowEmail = !empty($row['email']) ? $row['email'] : '-';
    $rowHp = !empty($row['no_hp']) ? $row['no_hp'] : (!empty($row['no_telepon']) ? $row['no_telepon'] : '-');
    $rowSeminar = !empty($row['nama_seminar']) ? $row['nama_seminar'] : (isset($seminarOptions[$rowSemId]) ? $seminarOptions[$rowSemId] : '-');
    $rowTanggal = !empty($row['tanggal_daftar']) ? $row['tanggal_daftar'] : (!empty($row['created_at']) ? $row['created_at'] : '-');

    // Samain berbagai variasi teks status biar warna badge & filternya konsisten
    $rawStatus = !empty($row['status_pendaftaran']) ? $row['status_pendaftaran'] : (!empty($row['status']) ? $row['status'] : 'Menunggu Verifikasi');
    $lowerStatus = strtolower(trim($rawStatus));

    if (in_array($lowerStatus, array('ok', 'terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)) {
        $badgeClass = 'badge-ok';
        $badgeLabel = 'Terverifikasi';
        $filterKey = 'terverifikasi';
    } elseif (in_array($lowerStatus, array('no', 'ditolak', 'rejected'), true)) {
        $badgeClass = 'badge-no';
        $badgeLabel = 'Ditolak';
        $filterKey = 'ditolak';
    } else {
        $badgeClass = 'badge-wait';
        $badgeLabel = 'Menunggu';
        $filterKey = 'menunggu';
    }

    // Skip baris kalo gak cocok sama filter seminar yg dipilih
    if ($selectedSeminar > 0 && $rowSemId !== $selectedSeminar) {
        continue;
    }

    // Skip baris kalo gak cocok sama filter status yg dipilih
    if ($selectedStatus !== '' && strtolower($selectedStatus) !== 'semua' && $filterKey !== strtolower($selectedStatus)) {
        continue;
    }

    // Cek keyword di beberapa kolom sekaligus biar pencarian terasa luwes
    if ($keyword !== '') {
        $haystack = strtolower($rowNama . ' ' . $rowNim . ' ' . $rowEmail . ' ' . $rowHp . ' ' . $badgeLabel);
        if (strpos($haystack, strtolower($keyword)) === false) {
            continue;
        }
    }

    $filteredList[] = array(
        'id' => $rowId,
        'nama' => $rowNama,
        'nim' => $rowNim,
        'email' => $rowEmail,
        'no_hp' => $rowHp,
        'seminar' => $rowSeminar,
        'tanggal' => $rowTanggal,
        'badge_class' => $badgeClass,
        'badge_label' => $badgeLabel,
    );
}

// Cari data detail peserta kalo URL bawa ?id= tertentu (biar panel detail bisa kebuka dari awal)
$activeDetail = null;
if ($selectedId > 0) {
    foreach ($filteredList as $item) {
        if ($item['id'] === $selectedId) {
            $activeDetail = $item;
            break;
        }
    }
    // Kalo pas difilter gak ketemu di $filteredList, coba cari di list awal biar tetep bisa dibuka
    if ($activeDetail === null) {
        foreach ($regList as $idx => $row) {
            $rowId = isset($row['id_pendaftaran']) ? (int) $row['id_pendaftaran'] : (isset($row['id']) ? (int) $row['id'] : ($idx + 1));
            if ($rowId === $selectedId) {
                $rawStatus = !empty($row['status_pendaftaran']) ? $row['status_pendaftaran'] : (!empty($row['status']) ? $row['status'] : 'Menunggu Verifikasi');
                $lowerStatus = strtolower(trim($rawStatus));
                $badgeClass = in_array($lowerStatus, array('ok', 'terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)
                    ? 'badge-ok'
                    : (in_array($lowerStatus, array('no', 'ditolak', 'rejected'), true) ? 'badge-no' : 'badge-wait');
                $badgeLabel = $badgeClass === 'badge-ok' ? 'Terverifikasi' : ($badgeClass === 'badge-no' ? 'Ditolak' : 'Menunggu');

                $activeDetail = array(
                    'id' => $rowId,
                    'nama' => !empty($row['nama_peserta']) ? $row['nama_peserta'] : (!empty($row['nama']) ? $row['nama'] : '-'),
                    'nim' => !empty($row['nim']) ? $row['nim'] : (!empty($row['nim_nip']) ? $row['nim_nip'] : '-'),
                    'email' => !empty($row['email']) ? $row['email'] : '-',
                    'no_hp' => !empty($row['no_hp']) ? $row['no_hp'] : (!empty($row['no_telepon']) ? $row['no_telepon'] : '-'),
                    'seminar' => !empty($row['nama_seminar']) ? $row['nama_seminar'] : '-',
                    'tanggal' => !empty($row['tanggal_daftar']) ? $row['tanggal_daftar'] : (!empty($row['created_at']) ? $row['created_at'] : '-'),
                    'badge_class' => $badgeClass,
                    'badge_label' => $badgeLabel,
                );
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Peserta - SIPENA</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Mulish:wght@400;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/data_peserta.css">
</head>
<body class="collapsed">

  <!-- Sidebar navigasi kiri -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <img src="<?= $assetUrl ?>/assets/logo.png" alt="SIPENA" class="logo logo-sidebar">
      <button type="button" class="btn-close" id="btnClose" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="menu">
      <a href="<?= $baseUrl ?>?page=dashboard" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/dashboard.png" alt="">
        <span>Dashboard</span>
      </a>
      <a href="<?= $baseUrl ?>?page=kelola_seminar" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/kelolaSeminar.png" alt="">
        <span>Kelola Seminar</span>
      </a>
      <a href="<?= $baseUrl ?>?page=data_peserta" class="menu-item active">
        <img src="<?= $assetUrl ?>/assets/peserta.png" alt="">
        <span>Data Peserta</span>
      </a>
      <a href="<?= $baseUrl ?>?page=kelola_pendaftaran" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/logoDaftar.png" alt="">
        <span>Pendaftaran</span>
      </a>
      <a href="<?= $baseUrl ?>?page=profile" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/setting.png" alt="">
        <span>Pengaturan</span>
      </a>
    </nav>

    <a href="<?= $baseUrl ?>?page=logout" class="menu-item menu-exit">
      <img src="<?= $assetUrl ?>/assets/exit.png" alt="">
      <span>Keluar</span>
    </a>
  </aside>

  <!-- Pembungkus utama konten kanan -->
  <div class="main" id="main">

    <!-- Topbar burger menu + dropdown profil -->
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="btn-burger" id="btnBurger" aria-label="Buka menu">
          <span></span><span></span><span></span>
        </button>
        <img src="<?= $assetUrl ?>/assets/logo.png" alt="SIPENA" class="logo logo-topbar">
      </div>

      <!-- Menu profil & dropdown -->
      <div class="profile" id="profile">
        <button type="button" class="profile-btn" id="profileBtn" aria-haspopup="true" aria-expanded="false">
          <img src="<?= $assetUrl ?>/assets/profile-icon.jpeg" alt="" class="profile-icon">
          <span class="profile-name"><?= htmlspecialchars($namaPanitia) ?></span>
          <img src="<?= $assetUrl ?>/assets/dropDown.png" alt="" class="chevron">
        </button>

        <ul class="dropdown" id="dropdown">
          <li><a href="<?= $baseUrl ?>?page=profile">Profil Saya</a></li>
          <li><a href="<?= $baseUrl ?>?page=kelola_seminar">Kelola Seminar</a></li>
          <li><a href="<?= $baseUrl ?>?page=data_peserta">Data Peserta</a></li>
          <li><a href="<?= $baseUrl ?>?page=kelola_pendaftaran">Kelola Pendaftaran</a></li>
          <li class="divider"></li>
          <li><a href="<?= $baseUrl ?>?page=logout" class="danger">Keluar</a></li>
        </ul>
      </div>
    </header>

    <!-- Konten utama halaman data peserta -->
    <main class="content">
      <h1>Data Peserta</h1>
      <p class="subtitle">Lihat dan kelola peserta yang telah mendaftar pada seminar Anda</p>

      <!-- Form filter seminar, status, sama kotak cari -->
      <form action="<?= $baseUrl ?>" method="GET" class="filter-bar">
        <input type="hidden" name="page" value="data_peserta">

        <div class="select-wrap">
          <select name="seminar_id" class="filter-select" aria-label="Pilih seminar">
            <option value="0">Semua Seminar</option>
            <?php foreach ($seminarOptions as $sId => $sJudul): ?>
              <option value="<?= (int) $sId ?>" <?= $selectedSeminar === (int) $sId ? 'selected' : '' ?>>
                <?= htmlspecialchars($sJudul) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="search-box">
          <select name="status" class="status-filter" aria-label="Filter status">
            <option value="" <?= $selectedStatus === '' ? 'selected' : '' ?>>Semua Status</option>
            <option value="menunggu" <?= strtolower($selectedStatus) === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
            <option value="terverifikasi" <?= strtolower($selectedStatus) === 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="ditolak" <?= strtolower($selectedStatus) === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
          </select>
          <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama atau NIM..." aria-label="Cari peserta">
          <button type="submit" class="btn-search" aria-label="Cari">
            <img src="<?= $assetUrl ?>/assets/lihat.png" alt="Cari">
          </button>
        </div>
      </form>

      <!-- Layout dua kolom: detail peserta di kiri (muncul pas diklik) + tabel di kanan -->
      <div class="data-layout <?= $activeDetail ? 'has-detail' : 'table-only' ?>">

        <!-- Panel detail peserta -->
        <aside class="detail-panel" id="detailPanel" <?= $activeDetail ? '' : 'hidden' ?>>
          <div class="detail-header">
            <h2>Detail Peserta</h2>
            <a href="<?= $baseUrl ?>?page=data_peserta" class="btn-tutup-detail" id="btnCloseDetail" aria-label="Tutup detail">&times;</a>
          </div>

          <div class="detail-body">
            <div class="detail-item">
              <span class="detail-label">Nama Peserta</span>
              <span class="detail-value" id="detailNama"><?= $activeDetail ? htmlspecialchars($activeDetail['nama']) : '-' ?></span>
            </div>
            <div class="detail-item">
              <span class="detail-label">NIM</span>
              <span class="detail-value" id="detailNim"><?= $activeDetail ? htmlspecialchars($activeDetail['nim']) : '-' ?></span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Email</span>
              <span class="detail-value" id="detailEmail"><?= $activeDetail ? htmlspecialchars($activeDetail['email']) : '-' ?></span>
            </div>
            <div class="detail-item">
              <span class="detail-label">No Hp</span>
              <span class="detail-value" id="detailHp"><?= $activeDetail ? htmlspecialchars($activeDetail['no_hp']) : '-' ?></span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Seminar</span>
              <span class="detail-value" id="detailSeminar"><?= $activeDetail ? htmlspecialchars($activeDetail['seminar']) : '-' ?></span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Tanggal Daftar</span>
              <span class="detail-value" id="detailTanggal"><?= $activeDetail ? htmlspecialchars($activeDetail['tanggal']) : '-' ?></span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Status</span>
              <span id="detailStatusBadge" class="status-badge <?= $activeDetail ? htmlspecialchars($activeDetail['badge_class']) : 'badge-wait' ?>">
                <?= $activeDetail ? htmlspecialchars($activeDetail['badge_label']) : 'Menunggu' ?>
              </span>
            </div>
          </div>

          <div class="detail-footer">
            <a
              href="<?= $baseUrl ?>?page=kelola_pendaftaran&id=<?= $activeDetail ? (int) $activeDetail['id'] : 0 ?>"
              id="detailKelolaLink"
              class="btn-kelola"
            >
              Kelola Status Pendaftaran
            </a>
          </div>
        </aside>

        <!-- Tabel daftar peserta -->
        <section class="table-card">
          <div class="table-responsive">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th>No.</th>
                  <th>Nama Peserta</th>
                  <th>NIM</th>
                  <th>Email</th>
                  <th>No Hp</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($filteredList)): ?>
                  <tr>
                    <td colspan="6" class="empty-row">Belum ada data peserta yang sesuai.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($filteredList as $i => $item): ?>
                    <?php $isSelected = ($activeDetail && $activeDetail['id'] === $item['id']); ?>
                    <tr
                      class="peserta-row <?= $isSelected ? 'selected' : '' ?>"
                      tabindex="0"
                      data-id="<?= (int) $item['id'] ?>"
                      data-nama="<?= htmlspecialchars($item['nama'], ENT_QUOTES) ?>"
                      data-nim="<?= htmlspecialchars($item['nim'], ENT_QUOTES) ?>"
                      data-email="<?= htmlspecialchars($item['email'], ENT_QUOTES) ?>"
                      data-hp="<?= htmlspecialchars($item['no_hp'], ENT_QUOTES) ?>"
                      data-seminar="<?= htmlspecialchars($item['seminar'], ENT_QUOTES) ?>"
                      data-tanggal="<?= htmlspecialchars($item['tanggal'], ENT_QUOTES) ?>"
                      data-status="<?= htmlspecialchars($item['badge_label'], ENT_QUOTES) ?>"
                      data-badge-class="<?= htmlspecialchars($item['badge_class'], ENT_QUOTES) ?>"
                    >
                      <td><?= $i + 1 ?></td>
                      <td class="col-nama"><?= htmlspecialchars($item['nama']) ?></td>
                      <td><?= htmlspecialchars($item['nim']) ?></td>
                      <td class="col-email"><?= htmlspecialchars($item['email']) ?></td>
                      <td><?= htmlspecialchars($item['no_hp']) ?></td>
                      <td>
                        <span class="status-badge <?= htmlspecialchars($item['badge_class']) ?>">
                          <?= htmlspecialchars($item['badge_label']) ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

      </div>
    </main>
  </div>

  <script>
    // Oper base URL ke JS buat bikin link kelola pendaftaran pas baris diklik
    const SIPENA_BASE_URL = <?= json_encode($baseUrl) ?>;

    // Buka-tutup sidebar pas tombol burger atau tombol close diklik
    const body = document.body;
    const btnBurger = document.getElementById('btnBurger');
    const btnClose = document.getElementById('btnClose');

    btnBurger.addEventListener('click', () => body.classList.remove('collapsed'));
    btnClose.addEventListener('click', () => body.classList.add('collapsed'));

    // Buka-tutup dropdown profil, terus tutup otomatis kalo klik di luar area profil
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

    // Isi & munculin panel detail peserta di kiri pas salah satu baris tabel diklik atau ditekan Enter/Spasi
    const dataLayout = document.querySelector('.data-layout');
    const detailPanel = document.getElementById('detailPanel');
    const btnCloseDetail = document.getElementById('btnCloseDetail');
    const rows = document.querySelectorAll('.peserta-row');

    function openDetailFromRow(row) {
      document.getElementById('detailNama').textContent = row.dataset.nama || '-';
      document.getElementById('detailNim').textContent = row.dataset.nim || '-';
      document.getElementById('detailEmail').textContent = row.dataset.email || '-';
      document.getElementById('detailHp').textContent = row.dataset.hp || '-';
      document.getElementById('detailSeminar').textContent = row.dataset.seminar || '-';
      document.getElementById('detailTanggal').textContent = row.dataset.tanggal || '-';

      // Sesuaiin warna badge status di panel detail
      const badge = document.getElementById('detailStatusBadge');
      badge.textContent = row.dataset.status || 'Menunggu';
      badge.className = 'status-badge ' + (row.dataset.badgeClass || 'badge-wait');

      // Arahin tombol kelola ke ID pendaftaran yg lagi dipilih
      const link = document.getElementById('detailKelolaLink');
      link.href = SIPENA_BASE_URL + '?page=kelola_pendaftaran&id=' + encodeURIComponent(row.dataset.id || '');

      // Tandain baris yg aktif biar keliatan mana yg lagi dibuka
      rows.forEach(r => r.classList.remove('selected'));
      row.classList.add('selected');

      // Munculin panel detail & ubah layout jadi split
      detailPanel.hidden = false;
      dataLayout.classList.remove('table-only');
      dataLayout.classList.add('has-detail');
    }

    rows.forEach(row => {
      row.addEventListener('click', () => openDetailFromRow(row));
      row.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          openDetailFromRow(row);
        }
      });
    });

    // Sembunyiin lagi panel detail & balikin layout jadi full tabel pas tombol X diklik
    if (btnCloseDetail) {
      btnCloseDetail.addEventListener('click', (e) => {
        e.preventDefault();
        detailPanel.hidden = true;
        dataLayout.classList.remove('has-detail');
        dataLayout.classList.add('table-only');
        rows.forEach(r => r.classList.remove('selected'));
      });
    }
  </script>
</body>
</html>