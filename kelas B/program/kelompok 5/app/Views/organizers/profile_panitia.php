<?php
// Ambil URL dasar sama folder aset biar path gambar & CSS aman
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Gabungin data session sama data profil dari DB kalo ada; kalo ga ada ya fallback ke kosong
$sessionUser = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : array();
$profilData = (isset($userProfile) && is_array($userProfile) && !empty($userProfile))
    ? array_merge($sessionUser, $userProfile)
    : $sessionUser;

// Rapihin field profil & kasih nilai default kalo belom keisi
$namaLengkap = !empty($profilData['nama']) ? $profilData['nama'] : 'Panitia SIPENA';
$roleUser = !empty($profilData['role']) ? ucfirst($profilData['role']) : 'Penyelenggara';
$nimNip = !empty($profilData['nim_nip'])
    ? $profilData['nim_nip']
    : (!empty($profilData['nim']) ? $profilData['nim'] : '-');
$emailUser = !empty($profilData['email']) ? $profilData['email'] : '-';
$noHp = !empty($profilData['no_telepon'])
    ? $profilData['no_telepon']
    : (!empty($profilData['no_hp']) ? $profilData['no_hp'] : '-');
$instansi = !empty($profilData['instansi']) ? $profilData['instansi'] : '-';
$fotoProfil = !empty($sessionUser['foto'])
    ? $sessionUser['foto']
    : (!empty($profilData['foto']) ? $profilData['foto'] : '');

// Bikin inisial 2 huruf dari nama lengkap buat avatar bulet kalo belom ada foto
$words = preg_split('/\s+/', trim($namaLengkap));
$inisial = '';
foreach ($words as $w) {
    if ($w !== '') {
        $inisial .= strtoupper(mb_substr($w, 0, 1));
        if (strlen($inisial) >= 2) {
            break;
        }
    }
}
if ($inisial === '') {
    $inisial = 'PS';
}

// Ambil pesan sukses (sekali tampil abis itu di-unset biar ga muncul terus)
$pesanSukses = '';
if (!empty($_SESSION['success'])) {
    $pesanSukses = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $pesanSukses = 'Profil berhasil diperbarui.';
}

// Ambil pesan error kalo ada gagal pas update
$pesanError = '';
if (!empty($_SESSION['error'])) {
    $pesanError = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SIPENA - Profil Saya</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Bevan&family=Mulish:wght@400;600;700&display=swap"
    rel="stylesheet"
  />

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/profile_panitia.css" />
</head>
<body class="collapsed">

  <!-- Sidebar navigasi kiri -->
  <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-header">
      <a href="<?= $baseUrl ?>?page=dashboard" aria-label="Dashboard SIPENA">
        <img src="<?= $assetUrl ?>/assets/logo.png" alt="Logo SIPENA" class="logo logo-sidebar" />
      </a>
      <button type="button" class="btn-close" id="btnClose" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="menu">
      <a href="<?= $baseUrl ?>?page=dashboard" class="menu-item">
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

      <a href="<?= $baseUrl ?>?page=profile" class="menu-item active">
        <img src="<?= $assetUrl ?>/assets/user-white.png" alt="" aria-hidden="true" />
        <span>Profil Saya</span>
      </a>
    </nav>

    <a href="<?= $baseUrl ?>?page=logout" class="menu-item menu-exit">
      <img src="<?= $assetUrl ?>/assets/exit.png" alt="" aria-hidden="true" />
      <span>Keluar</span>
    </a>
  </aside>

  <!-- Konten utama bagian kanan -->
  <div class="main" id="main">

    <!-- Topbar burger menu + dropdown profil -->
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="btn-burger" id="btnBurger" aria-label="Buka menu" aria-expanded="false">
          <span></span><span></span><span></span>
        </button>
        <a href="<?= $baseUrl ?>?page=dashboard" aria-label="Dashboard SIPENA">
          <img src="<?= $assetUrl ?>/assets/logo.png" alt="Logo SIPENA" class="logo logo-topbar" />
        </a>
      </div>

      <!-- Profil + dropdown -->
      <div class="profile" id="profile">
        <button type="button" class="profile-btn" id="profileBtn" aria-haspopup="true" aria-expanded="false">
          <img src="<?= $assetUrl ?>/assets/profile-icon.jpeg" alt="" class="profile-icon" />
          <span class="profile-name"><?= htmlspecialchars($namaLengkap) ?></span>
          <img src="<?= $assetUrl ?>/assets/dropDown.png" alt="" class="chevron" />
        </button>

        <ul class="dropdown" id="dropdown">
          <li class="dropdown-item-first">
            <a href="<?= $baseUrl ?>?page=profile">Profil Panitia (<?= htmlspecialchars($namaLengkap) ?>)</a>
          </li>
          <li>
            <a href="<?= $baseUrl ?>?page=logout" class="danger">Keluar</a>
          </li>
        </ul>
      </div>
    </header>

    <!-- Isi utama halaman profil -->
    <main class="content">
      <section class="page-header">
        <h1>Profil Saya</h1>
      </section>

      <!-- Notif sukses atau error abis submit form -->
      <?php if ($pesanSukses !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($pesanSukses) ?></div>
      <?php endif; ?>

      <?php if ($pesanError !== ''): ?>
        <div class="alert alert-error"><?= htmlspecialchars($pesanError) ?></div>
      <?php endif; ?>

      <!-- Form gabungan buat ubah foto sama data pribadi -->
      <form
        action="<?= $baseUrl ?>"
        method="POST"
        enctype="multipart/form-data"
        class="profile-grid"
        id="profileForm"
      >
        <input type="hidden" name="action" value="update_profile" />

        <!-- Kartu kiri: avatar, info singkat, tombol ubah foto, sama link keluar -->
        <aside class="card card-avatar">
          <div class="avatar-circle" id="avatarPreviewWrap">
            <?php if ($fotoProfil !== ''): ?>
              <img
                src="<?= $assetUrl ?>/uploads/<?= htmlspecialchars($fotoProfil) ?>"
                alt="Foto Profil"
                id="avatarPreviewImg"
              />
            <?php else: ?>
              <span id="avatarInitials"><?= htmlspecialchars($inisial) ?></span>
            <?php endif; ?>
          </div>

          <h2 class="avatar-name"><?= htmlspecialchars($namaLengkap) ?></h2>
          <p class="avatar-sub">
            <?= htmlspecialchars($roleUser) ?>
            <?php if ($nimNip !== '-'): ?>
              &bull; <?= htmlspecialchars($nimNip) ?>
            <?php endif; ?>
          </p>

          <!-- Input file disembunyiin, dipicu lewat tombol "Ubah Foto" -->
          <input
            type="file"
            name="foto"
            id="fotoInput"
            accept="image/png, image/jpeg, image/jpg"
            hidden
          />
          <button type="button" class="btn-outline btn-photo" id="btnUbahFoto">
            Ubah Foto
          </button>

          <a href="<?= $baseUrl ?>?page=logout" class="logout-text">
            Keluar dari Akun &rarr;
          </a>
        </aside>

        <!-- Kartu kanan: informasi pribadi (bisa mode baca doang atau mode edit) -->
        <section class="card card-info">
          <div class="card-info-head">
            <h2>Informasi Pribadi</h2>
            <button type="button" class="btn-outline" id="btnToggleEdit">
              Edit Profil
            </button>
          </div>

          <!-- Mode tampil (read-only) -->
          <div class="info-view" id="infoView">
            <div class="info-grid-view">
              <div class="info-item">
                <span class="info-label">Nama Lengkap</span>
                <span class="info-value"><?= htmlspecialchars($namaLengkap) ?></span>
              </div>

              <div class="info-item">
                <span class="info-label">NIM / NIP</span>
                <span class="info-value"><?= htmlspecialchars($nimNip) ?></span>
              </div>

              <div class="info-item">
                <span class="info-label">Email</span>
                <span class="info-value"><?= htmlspecialchars($emailUser) ?></span>
              </div>

              <div class="info-item">
                <span class="info-label">No. HP</span>
                <span class="info-value"><?= htmlspecialchars($noHp) ?></span>
              </div>

              <div class="info-item">
                <span class="info-label">Instansi</span>
                <span class="info-value"><?= htmlspecialchars($instansi) ?></span>
              </div>
            </div>
          </div>

          <!-- Mode edit (form input, muncul pas klik Edit Profil) -->
          <div class="info-edit" id="infoEdit" hidden>
            <div class="info-grid-edit">
              <div class="form-group">
                <label for="inputNama">Nama Lengkap</label>
                <input
                  type="text"
                  id="inputNama"
                  name="nama"
                  value="<?= htmlspecialchars($namaLengkap) ?>"
                  required
                />
              </div>

              <div class="form-group">
                <label for="inputNim">NIM / NIP (opsional)</label>
                <input
                  type="text"
                  id="inputNim"
                  name="nim_nip"
                  value="<?= $nimNip !== '-' ? htmlspecialchars($nimNip) : '' ?>"
                  placeholder="Masukkan NIM atau NIP"
                />
              </div>

              <div class="form-group">
                <label for="inputHp">No. HP</label>
                <input
                  type="text"
                  id="inputHp"
                  name="no_telepon"
                  value="<?= $noHp !== '-' ? htmlspecialchars($noHp) : '' ?>"
                  placeholder="Contoh: 081234567890"
                  required
                />
              </div>

              <div class="form-group">
                <label for="inputEmail">Email</label>
                <input
                  type="email"
                  id="inputEmail"
                  name="email"
                  value="<?= $emailUser !== '-' ? htmlspecialchars($emailUser) : '' ?>"
                  required
                />
              </div>

              <div class="form-group form-group-full">
                <label for="inputInstansi">Instansi</label>
                <input
                  type="text"
                  id="inputInstansi"
                  name="instansi"
                  value="<?= $instansi !== '-' ? htmlspecialchars($instansi) : '' ?>"
                  placeholder="Contoh: FMIPA UNJ"
                />
              </div>
            </div>

            <div class="edit-actions">
              <button type="button" class="btn-cancel" id="btnBatalEdit">Batal</button>
              <button type="submit" class="btn-save">Simpan</button>
            </div>
          </div>
        </section>
      </form>
    </main>
  </div>

  <script>
    // Buka-tutup sidebar pas tombol burger/close diklik atau pas pencet Esc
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

    // Buka-tutup dropdown profil, terus nutup sendiri kalo klik di luar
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

    // Tuker-tukeran antara mode baca doang sama mode edit form
    const infoView = document.getElementById('infoView');
    const infoEdit = document.getElementById('infoEdit');
    const btnToggleEdit = document.getElementById('btnToggleEdit');
    const btnBatalEdit = document.getElementById('btnBatalEdit');

    function setEditMode(isEdit) {
      infoView.hidden = isEdit;
      infoEdit.hidden = !isEdit;
    }

    btnToggleEdit.addEventListener('click', () => {
      setEditMode(infoEdit.hidden);
    });

    btnBatalEdit.addEventListener('click', () => {
      setEditMode(false);
    });

    // Buka picker file pas klik Ubah Foto, terus tampilin preview & buka mode edit biar gampang disimpen
    const btnUbahFoto = document.getElementById('btnUbahFoto');
    const fotoInput = document.getElementById('fotoInput');
    const avatarPreviewWrap = document.getElementById('avatarPreviewWrap');

    btnUbahFoto.addEventListener('click', () => {
      fotoInput.click();
    });

    fotoInput.addEventListener('change', (e) => {
      const file = e.target.files && e.target.files[0];
      if (!file) return;

      const reader = new FileReader();
      reader.onload = (ev) => {
        avatarPreviewWrap.innerHTML = `<img src="${ev.target.result}" alt="Preview Foto Profil" />`;
        setEditMode(true);
      };
      reader.readAsDataURL(file);
    });
  </script>
</body>
</html>