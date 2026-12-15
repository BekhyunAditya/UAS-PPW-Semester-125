<?php

// SESSION DAN VALIDASI LOGIN
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

$userSession = $_SESSION['user'] ?? null;

// Mengecek apakah user sudah login
if (!$userSession) {
    header('Location: ' . $baseUrl . '?page=login');
    exit;
}

// AMBIL DATA PROFIL
// Mengambil data profil dari userProfile atau session jika belum tersedia
$profileData = (isset($userProfile) && is_array($userProfile))
    ? $userProfile
    : $userSession;

$namaProfil = $profileData['nama'] ?? '';
$emailProfil = $profileData['email'] ?? '';
$nimProfil = $profileData['nim_nip'] ?? '';
$noTeleponProfil = $profileData['no_telepon'] ?? '';
$instansiProfil = $profileData['instansi'] ?? '';

$roleUser = $userSession['role'] ?? 'peserta';
$roleProfil = ($roleUser === 'penyelenggara') ? 'Penyelenggara' : 'Peserta';
$idUser = (int) ($userSession['id_user'] ?? 0);

// INISIAL FOTO PROFIL
// Membuat inisial dari huruf pertama nama dan nama terakhir
$words = preg_split('/\s+/', trim($namaProfil));
$inisial = '';

if (!empty($words[0])) {
    $inisial .= strtoupper(mb_substr($words[0], 0, 1, 'UTF-8'));
}

if (count($words) > 1) {
    $inisial .= strtoupper(mb_substr($words[count($words) - 1], 0, 1, 'UTF-8'));
}

// Menggunakan huruf U jika nama belum tersedia
if ($inisial === '') {
    $inisial = 'U';
}


// RIWAYAT PENDAFTARAN
$historyList = [];

// Mengambil riwayat pendaftaran berdasarkan ID user
if (
    isset($registrationModel) &&
    is_object($registrationModel) &&
    method_exists($registrationModel, 'getByPeserta')
) {
    $historyList = $registrationModel->getByPeserta($idUser);
}

// FUNGSI KEAMANAN OUTPUT
// Mengamankan teks sebelum ditampilkan ke halaman
function profileEscape($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Saya - SIPENA</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/profile.css">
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
        <a href="<?= $baseUrl ?>?page=dashboard">Dashboard</a>
      <?php else: ?>
        <a href="<?= $baseUrl ?>?page=status_saya">Status Saya</a>
      <?php endif; ?>
    </nav>

    <div class="account-menu">
      <input type="checkbox" id="account-toggle" class="account-checkbox">
      <label for="account-toggle" class="account-trigger">
        <img src="<?= $assetUrl ?>/assets/account-icon.png" alt="Akun" class="account-avatar">
        <img src="<?= $assetUrl ?>/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
      </label>

      <div class="account-dropdown">
        <a href="<?= $baseUrl ?>?page=profile">Profil Saya<?= $namaProfil !== '' ? ' (' . profileEscape($namaProfil) . ')' : '' ?></a>
        <a href="<?= $baseUrl ?>?page=logout" class="logout-link">Keluar</a>
      </div>
    </div>
  </header>

  <!-- Konten Utama -->
  <main class="main-wrapper">
    <div class="main-container">
      <h1 class="page-title">Profil Saya</h1>

      <div class="profile-layout">
        <!-- Kartu Profil Kiri -->
        <section class="profile-card">
          <div class="profile-avatar" id="profileAvatar">
            <?= profileEscape($inisial) ?>
          </div>

          <h2 class="profile-name">
            <?= profileEscape($namaProfil) ?>
          </h2>

          <p class="profile-role">
            <?= profileEscape($roleProfil) ?>
            <span>&bull;</span>
            <?= profileEscape($nimProfil ?: '-') ?>
          </p>

          <input type="file" id="photoInput" accept="image/*" hidden>

          <button type="button" class="change-photo-button" id="changePhotoButton">
            Ubah Foto
          </button>

          <div class="profile-divider"></div>

          <a href="<?= $baseUrl ?>?page=logout" class="logout-button">
            <span>Keluar dari Akun</span>
            <span class="logout-arrow">&#8594;</span>
          </a>
        </section>

        <!-- Konten Kanan -->
        <div class="profile-content">
          <!-- Informasi Pribadi -->
          <section class="info-card">
            <div class="profile-card-header">
              <h2 class="card-title">Informasi Pribadi</h2>

              <button type="button" class="edit-profile-button" id="editProfileButton">
                Edit Profil
              </button>
            </div>

            <!-- Menampilkan pesan berhasil atau gagal dari session -->
            <?php if (!empty($_SESSION['success'])): ?>
              <p class="success-message">
                <?= profileEscape($_SESSION['success']) ?>
              </p>
              <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error'])): ?>
              <p class="error-message">
                <?= profileEscape($_SESSION['error']) ?>
              </p>
              <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Tampilan Data Profil -->
            <div id="profileDisplay">
              <div class="info-list">
                <div class="info-item">
                  <p class="info-label">Nama Lengkap</p>
                  <p class="info-value"><?= profileEscape($namaProfil) ?></p>
                </div>

                <div class="info-item">
                  <p class="info-label">NIM</p>
                  <p class="info-value"><?= profileEscape($nimProfil ?: '-') ?></p>
                </div>

                <div class="info-item">
                  <p class="info-label">Email</p>
                  <p class="info-value"><?= profileEscape($emailProfil) ?></p>
                </div>

                <div class="info-item">
                  <p class="info-label">No. HP</p>
                  <p class="info-value"><?= profileEscape($noTeleponProfil ?: '-') ?></p>
                </div>

                <div class="info-item">
                  <p class="info-label">Instansi</p>
                  <p class="info-value"><?= profileEscape($instansiProfil ?: '-') ?></p>
                </div>
              </div>
            </div>

            <!-- Form Edit Profil -->
            <form action="<?= $baseUrl ?>" method="POST" class="profile-form" id="profileForm" hidden>
              <input type="hidden" name="action" value="update_profile">

              <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input
                  type="text"
                  id="nama"
                  name="nama"
                  value="<?= profileEscape($namaProfil) ?>"
                  required
                >
              </div>

              <div class="form-group">
                <label for="nim_nip">NIM (opsional)</label>
                <input
                  type="text"
                  id="nim_nip"
                  name="nim_nip"
                  value="<?= profileEscape($nimProfil) ?>"
                >
              </div>

              <div class="form-group">
                <label for="no_telepon">No. HP</label>
                <input
                  type="text"
                  id="no_telepon"
                  name="no_telepon"
                  value="<?= profileEscape($noTeleponProfil) ?>"
                  required
                >
              </div>

              <div class="form-group">
                <label for="email">Email</label>
                <input
                  type="email"
                  id="email"
                  name="email"
                  value="<?= profileEscape($emailProfil) ?>"
                  required
                >
              </div>

              <div class="form-group full-width">
                <label for="instansi">Instansi</label>
                <input
                  type="text"
                  id="instansi"
                  name="instansi"
                  value="<?= profileEscape($instansiProfil) ?>"
                >
              </div>

              <div class="profile-form-actions">
                <button type="button" class="cancel-button" id="cancelEditButton">
                  Batal
                </button>
                <button type="submit" class="save-button">
                  Simpan
                </button>
              </div>
            </form>
          </section>

          <!-- Riwayat Pendaftaran -->
          <section class="info-card history-card">
            <h2 class="card-title">Riwayat Pendaftaran</h2>

            <!-- Menampilkan seluruh riwayat pendaftaran user -->
            <?php if (!empty($historyList)): ?>
              <?php foreach ($historyList as $reg): ?>
                <?php
                $judulReg = $reg['nama_seminar'] ?? 'Seminar';
                $tglReg = $reg['tanggal'] ?? $reg['tanggal_pendaftaran'] ?? '-';
                $statusReg = $reg['status_pendaftaran'] ?? $reg['status'] ?? 'Menunggu';

                // Menentukan warna badge berdasarkan status pendaftaran
                $badgeClass = 'status-badge';
                if (strcasecmp($statusReg, 'Menunggu') === 0) {
                    $badgeClass .= ' status-menunggu';
                } elseif (strcasecmp($statusReg, 'Ditolak') === 0) {
                    $badgeClass .= ' status-ditolak';
                }
                ?>
                <div class="seminar-history">
                  <div class="seminar-details">
                    <h3><?= profileEscape($judulReg) ?></h3>
                  </div>

                  <p class="seminar-date"><?= profileEscape($tglReg) ?></p>

                  <span class="<?= $badgeClass ?>">
                    <?= profileEscape($statusReg) ?>
                  </span>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <p class="empty-history">Belum ada riwayat pendaftaran seminar.</p>
            <?php endif; ?>
          </section>
        </div>
      </div>
    </div>
  </main>

  <script>
    // Edit Profil
    const editButton = document.getElementById('editProfileButton');
    const cancelButton = document.getElementById('cancelEditButton');
    const profileDisplay = document.getElementById('profileDisplay');
    const profileForm = document.getElementById('profileForm');

    // Menampilkan form edit ketika tombol Edit Profil diklik
    editButton.addEventListener('click', function () {
      profileDisplay.hidden = true;
      profileForm.hidden = false;
      editButton.style.display = 'none';
    });

    // Mengembalikan tampilan profil ketika tombol Batal diklik
    cancelButton.addEventListener('click', function () {
      profileForm.reset();
      profileForm.hidden = true;
      profileDisplay.hidden = false;
      editButton.style.display = 'inline-block';
    });

    // Ubah Foto Sementara
    const changePhotoButton = document.getElementById('changePhotoButton');
    const photoInput = document.getElementById('photoInput');
    const profileAvatar = document.getElementById('profileAvatar');

    // Membuka pilihan file ketika tombol Ubah Foto diklik
    changePhotoButton.addEventListener('click', function () {
      photoInput.click();
    });

    // Mengecek file yang dipilih dan menampilkan foto sementara
    photoInput.addEventListener('change', function () {
      const file = this.files[0];
      if (!file) return;

      if (!file.type.startsWith('image/')) {
        alert('Silakan pilih file gambar.');
        this.value = '';
        return;
      }

      const reader = new FileReader();
      reader.onload = function (event) {
        const img = document.createElement('img');
        img.src = event.target.result;
        img.alt = 'Foto Profil';
        profileAvatar.replaceChildren(img);
      };
      reader.readAsDataURL(file);
    });
  </script>
</body>
</html>