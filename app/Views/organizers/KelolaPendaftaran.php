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
      <button class="btn-close" id="btnClose" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="menu">
      <a href="/seminar-information-website/SIPENA/app/Views/admin/dashboard.php" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/dashboard.png" alt="">
        <span>Dashboard</span>
      </a>
      <a href="/seminar-information-website/SIPENA/app/Views/organizers/KelolaSeminar.php" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/kelolaSeminar.png" alt="">
        <span>Kelola Seminar</span>
      </a>
      <a href="/seminar-information-website/SIPENA/app/Views/organizers/KelolaPendaftaran.php" class="menu-item active">
        <img src="/seminar-information-website/SIPENA/public/assets/dataPeserta.png" alt="">
        <span>Data Peserta</span>
      </a>
      <a href="#" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/logoDaftar.png" alt="">
        <span>Pendaftaran</span>
      </a>
      <a href="#" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/setting.png" alt="">
        <span>Pengaturan</span>
      </a>
    </nav>

    <a href="#" class="menu-item menu-exit">
      <img src="/seminar-information-website/SIPENA/public/assets/exit.png" alt="">
      <span>Keluar</span>
    </a>
  </aside>

  <!-- ================= KONTEN UTAMA ================= -->
  <div class="main" id="main">

    <!-- TOPBAR -->
    <header class="topbar">
      <div class="topbar-left">
        <!-- tombol menu (tiga garis) + logo, hanya tampil saat menu tertutup -->
        <button class="btn-burger" id="btnBurger" aria-label="Buka menu">
          <span></span><span></span><span></span>
        </button>
        <img src="/seminar-information-website/SIPENA/public/assets/logo.png" alt="SIPENA" class="logo logo-topbar">
      </div>

      <!-- PROFIL + DROPDOWN -->
      <div class="profile" id="profile">
        <button class="profile-btn" id="profileBtn" aria-haspopup="true" aria-expanded="false">
          <img src="/seminar-information-website/SIPENA/public/assets/profile-icon.jpeg" alt="" class="profile-icon">
          <span class="profile-name">Panitia</span>
          <img src="/seminar-information-website/SIPENA/public/assets/dropDown.png" alt="" class="chevron">
        </button>

        <ul class="dropdown" id="dropdown">
          <li><a href="#">Profil Saya</a></li>
          <li><a href="#">Ubah Kata Sandi</a></li>
          <li><a href="#">Bantuan</a></li>
          <li class="divider"></li>
          <li><a href="#" class="danger">Keluar</a></li>
        </ul>
      </div>
    </header>

    <!-- ISI HALAMAN -->
    <main class="content">
      <h1>Kelola Pendaftaran</h1>
      <p class="subtitle">Periksa dan perbarui status pendaftaran peserta.</p>

      <section class="card">
        <h2>Detail Pendaftaran</h2>

        <div class="row">
          <span class="label">Nama Peserta</span>
          <span class="value">Andi Saputra</span>
        </div>
        <div class="row">
          <span class="label">NIM / NIP</span>
          <span class="value">1234567890</span>
        </div>
        <div class="row">
          <span class="label">Email</span>
          <span class="value">andi@email.com</span>
        </div>
        <div class="row">
          <span class="label">Seminar</span>
          <span class="value">Seminar Teknologi &amp; Inovasi 2026</span>
        </div>
        <div class="row">
          <span class="label">Tanggal Daftar</span>
          <span class="value">20 November 2026</span>
        </div>

        <div class="row row-status">
          <span class="label">Status Pendaftaran</span>
          <select id="status" class="status status-wait">
            <option value="wait">Menunggu Verifikasi</option>
            <option value="ok">Terverifikasi</option>
            <option value="no">Ditolak</option>
          </select>
        </div>

        <div class="actions">
          <button class="btn-save" type="button">Simpan Perubahan</button>
        </div>
      </section>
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
    status.addEventListener('change', () => {
      status.className = 'status status-' + status.value;
    });
  </script>
</body>
</html>
