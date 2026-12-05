<?php
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

$regList = array();
if (isset($participants) && is_array($participants) && !empty($participants)) {
    $regList = $participants;
} elseif (isset($registrations) && is_array($registrations) && !empty($registrations)) {
    $regList = $registrations;
} elseif (isset($registrationModel) && is_object($registrationModel) && method_exists($registrationModel, 'getAll')) {
    $fetched = $registrationModel->getAll();
    if (is_array($fetched) && !empty($fetched)) {
        $regList = $fetched;
    }
}

$selectedId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$currentReg = null;

if (isset($registration) && is_array($registration) && !empty($registration)) {
    $currentReg = $registration;
} elseif (!empty($regList)) {
    if ($selectedId > 0) {
        foreach ($regList as $item) {
            $itemId = isset($item['id_pendaftaran']) ? (int) $item['id_pendaftaran'] : (isset($item['id']) ? (int) $item['id'] : 0);
            if ($itemId === $selectedId) {
                $currentReg = $item;
                break;
            }
        }
    }
    if ($currentReg === null) {
        $currentReg = $regList[0];
    }
}

if ($currentReg === null) {
    $currentReg = array(
        'id_pendaftaran' => 1,
        'nama_peserta' => 'Andi Saputra',
        'nim' => '1234567890',
        'email' => 'andi@email.com',
        'nama_seminar' => 'Seminar Teknologi & Inovasi 2026',
        'tanggal_daftar' => '20 November 2026',
        'status_pendaftaran' => 'Menunggu Verifikasi',
    );
}

$idReg = isset($currentReg['id_pendaftaran'])
    ? (int) $currentReg['id_pendaftaran']
    : (isset($currentReg['id']) ? (int) $currentReg['id'] : 1);

$namaPeserta = !empty($currentReg['nama_peserta'])
    ? $currentReg['nama_peserta']
    : (!empty($currentReg['nama']) ? $currentReg['nama'] : 'Andi Saputra');

$nimPeserta = !empty($currentReg['nim'])
    ? $currentReg['nim']
    : (!empty($currentReg['nim_nip']) ? $currentReg['nim_nip'] : (!empty($currentReg['id_user']) ? (string) $currentReg['id_user'] : '-'));

$emailPeserta = !empty($currentReg['email']) ? $currentReg['email'] : '-';
$namaSeminarReg = !empty($currentReg['nama_seminar']) ? $currentReg['nama_seminar'] : 'Seminar Teknologi & Inovasi 2026';
$tglDaftarReg = !empty($currentReg['tanggal_daftar'])
    ? $currentReg['tanggal_daftar']
    : (!empty($currentReg['created_at']) ? $currentReg['created_at'] : '-');

$statusRaw = !empty($currentReg['status_pendaftaran'])
    ? $currentReg['status_pendaftaran']
    : (!empty($currentReg['status']) ? $currentReg['status'] : 'Menunggu Verifikasi');

$statusLower = strtolower(trim($statusRaw));
if (in_array($statusLower, array('ok', 'terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)) {
    $statusCode = 'ok';
    $statusValueForm = 'Terverifikasi';
} elseif (in_array($statusLower, array('no', 'ditolak', 'rejected'), true)) {
    $statusCode = 'no';
    $statusValueForm = 'Ditolak';
} else {
    $statusCode = 'wait';
    $statusValueForm = 'Menunggu Verifikasi';
}

$pesanSukses = isset($_GET['updated']) && $_GET['updated'] === '1'
    ? 'Status pendaftaran berhasil diperbarui.'
    : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Pendaftaran - SIPENA</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Mulish:wght@400;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/KelolaPendaftaran.css">
</head>
<body class="collapsed">

  <!-- ================= SIDEBAR ================= -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <img src="/seminar-information-website/SIPENA/public/assets/logo.png" alt="SIPENA" class="logo logo-sidebar">
      <button type="button" class="btn-close" id="btnClose" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="menu">
      <a href="index.php?page=dashboard" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/dashboard.png" alt="">
        <span>Dashboard</span>
      </a>
      <a href="index.php?page=kelola_seminar" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/kelolaSeminar.png" alt="">
        <span>Kelola Seminar</span>
      </a>
      <a href="index.php?page=kelola_pendaftaran" class="menu-item active">
        <img src="/seminar-information-website/SIPENA/public/assets/peserta.png" alt="">
        <span>Data Peserta</span>
      </a>
      <a href="index.php?page=kelola_pendaftaran" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/logoDaftar.png" alt="">
        <span>Pendaftaran</span>
      </a>
      <a href="index.php?page=profile" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/setting.png" alt="">
        <span>Pengaturan</span>
      </a>
    </nav>

    <a href="index.php?page=logout" class="menu-item menu-exit">
      <img src="/seminar-information-website/SIPENA/public/assets/exit.png" alt="">
      <span>Keluar</span>
    </a>
  </aside>

  <!-- ================= KONTEN UTAMA ================= -->
  <div class="main" id="main">

    <!-- TOPBAR -->
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="btn-burger" id="btnBurger" aria-label="Buka menu">
          <span></span><span></span><span></span>
        </button>
        <img src="/seminar-information-website/SIPENA/public/assets/logo.png" alt="SIPENA" class="logo logo-topbar">
      </div>

      <!-- PROFIL + DROPDOWN -->
      <div class="profile" id="profile">
        <button type="button" class="profile-btn" id="profileBtn" aria-haspopup="true" aria-expanded="false">
          <img src="/seminar-information-website/SIPENA/public/assets/profile-icon.jpeg" alt="" class="profile-icon">
          <span class="profile-name"><?= htmlspecialchars($namaPanitia) ?></span>
          <img src="/seminar-information-website/SIPENA/public/assets/dropDown.png" alt="" class="chevron">
        </button>

        <ul class="dropdown" id="dropdown">
          <li><a href="index.php?page=profile">Profil Saya</a></li>
          <li><a href="index.php?page=kelola_seminar">Kelola Seminar</a></li>
          <li><a href="index.php?page=kelola_pendaftaran">Kelola Pendaftaran</a></li>
          <li class="divider"></li>
          <li><a href="index.php?page=logout" class="danger">Keluar</a></li>
        </ul>
      </div>
    </header>

    <!-- ISI HALAMAN -->
    <main class="content">
      <h1>Kelola Pendaftaran</h1>
      <p class="subtitle">Periksa dan perbarui status pendaftaran peserta.</p>

      <?php if ($pesanSukses !== ''): ?>
        <div style="color: #166534; background: #dcfce7; padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 14px;">
          <?= htmlspecialchars($pesanSukses) ?>
        </div>
      <?php endif; ?>

      <?php if (count($regList) > 1): ?>
        <div style="margin-bottom: 14px; display: flex; flex-wrap: wrap; gap: 8px;">
          <?php foreach ($regList as $idx => $regRow): ?>
            <?php
            $rowId = isset($regRow['id_pendaftaran']) ? (int) $regRow['id_pendaftaran'] : (isset($regRow['id']) ? (int) $regRow['id'] : ($idx + 1));
            $rowNama = !empty($regRow['nama_peserta']) ? $regRow['nama_peserta'] : (!empty($regRow['nama']) ? $regRow['nama'] : 'Peserta #' . ($idx + 1));
            $isActiveItem = ($rowId === $idReg);
            ?>
            <a
              href="index.php?page=kelola_pendaftaran&id=<?= $rowId ?>"
              style="padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 13px; background: <?= $isActiveItem ? '#173B6C' : '#DCEBFA' ?>; color: <?= $isActiveItem ? '#ffffff' : '#173B6C' ?>;"
            >
              <?= htmlspecialchars($rowNama) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form action="index.php" method="POST" class="card">
        <input type="hidden" name="action" value="update_registration_status">
        <input type="hidden" name="id_pendaftaran" value="<?= $idReg ?>">

        <h2>Detail Pendaftaran</h2>

        <div class="row">
          <span class="label">Nama Peserta</span>
          <span class="value"><?= htmlspecialchars($namaPeserta) ?></span>
        </div>
        <div class="row">
          <span class="label">NIM / NIP</span>
          <span class="value"><?= htmlspecialchars($nimPeserta) ?></span>
        </div>
        <div class="row">
          <span class="label">Email</span>
          <span class="value"><?= htmlspecialchars($emailPeserta) ?></span>
        </div>
        <div class="row">
          <span class="label">Seminar</span>
          <span class="value"><?= htmlspecialchars($namaSeminarReg) ?></span>
        </div>
        <div class="row">
          <span class="label">Tanggal Daftar</span>
          <span class="value"><?= htmlspecialchars($tglDaftarReg) ?></span>
        </div>

        <div class="row row-status">
          <span class="label">Status Pendaftaran</span>
          <select id="status" name="status_pendaftaran" class="status status-<?= $statusCode ?>">
            <option value="Menunggu Verifikasi" data-code="wait" <?= $statusValueForm === 'Menunggu Verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
            <option value="Terverifikasi" data-code="ok" <?= $statusValueForm === 'Terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="Ditolak" data-code="no" <?= $statusValueForm === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
          </select>
        </div>

        <div class="actions">
          <button class="btn-save" type="submit">Simpan Perubahan</button>
        </div>
      </form>
    </main>
  </div>

  <script>
    const body = document.body;
    const btnBurger = document.getElementById('btnBurger');
    const btnClose = document.getElementById('btnClose');

    // Buka / tutup sidebar
    btnBurger.addEventListener('click', () => body.classList.remove('collapsed'));
    btnClose.addEventListener('click', () => body.classList.add('collapsed'));

    // Dropdown profil
    const profile = document.getElementById('profile');
    const profileBtn = document.getElementById('profileBtn');

    profileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = profile.classList.toggle('open');
      profileBtn.setAttribute('aria-expanded', open);
    });

    // Klik di luar dropdown = tutup
    document.addEventListener('click', (e) => {
      if (!profile.contains(e.target)) {
        profile.classList.remove('open');
        profileBtn.setAttribute('aria-expanded', 'false');
      }
    });

    // Ubah warna status sesuai pilihan
    const status = document.getElementById('status');
    function syncStatusClass() {
      const selectedOption = status.options[status.selectedIndex];
      const code = selectedOption ? selectedOption.dataset.code : 'wait';
      status.className = 'status status-' + code;
    }
    status.addEventListener('change', syncStatusClass);
  </script>
</body>
</html>