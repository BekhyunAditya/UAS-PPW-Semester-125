<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIPENA - Tambah Seminar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
  <link href="https://fonts.cdnfonts.com/css/open-sauce-one" rel="stylesheet">
  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/tambah_seminar.css">
</head>
<body>
  <div class="app">
    <aside class="sidebar" id="sidebar">
      <div class="brand" id="brandToggle" title="Klik logo untuk menutup sidebar">
        <img src="/seminar-information-website/SIPENA/public/assets/logo_sipena.png" alt="Logo SIPENA">
      </div>

      <nav class="navigation" aria-label="Navigasi utama">
        <a class="nav-link" href="#">
          <img src="/seminar-information-website/SIPENA/public/assets/dashboard.png" alt="">
          <span>Dashboard</span>
        </a>
        <a class="nav-link" href="#">
          <img src="/seminar-information-website/SIPENA/public/assets/kelola_seminar.png" alt="">
          <span>Kelola Seminar</span>
        </a>
        <a class="nav-link" href="#">
          <img src="/seminar-information-website/SIPENA/public/assets/data_peserta.png" alt="">
          <span>Data Peserta</span>
        </a>
        <a class="nav-link" href="#">
          <img src="/seminar-information-website/SIPENA/public/assets/pendaftaran.png" alt="">
          <span>Pendaftaran</span>
        </a>
        <a class="nav-link" href="#">
          <img src="/seminar-information-website/SIPENA/public/assets/settings.png" alt="">
          <span>Pengaturan</span>
        </a>
      </nav>

      <a class="nav-link logout" href="#">
        <img src="/seminar-information-website/SIPENA/public/assets/keluar.png" alt="">
        <span>Keluar</span>
      </a>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <div class="topbar-left">
          <button class="menu-button" id="menuButton" type="button"
                  aria-label="Buka atau tutup navigasi" aria-expanded="true">
            <img src="/seminar-information-website/SIPENA/public/assets/menu.png" alt="">
          </button>
          <img class="top-logo" src="/seminar-information-website/SIPENA/public/assets/logo_sipena.png" alt="SIPENA">
        </div>
        <button class="profile-button" type="button">
          <img src="/seminar-information-website/SIPENA/public/assets/profile.png" alt="">
          <span>Panitia</span>
          <span class="chevron"></span>
        </button>
      </header>

      <section class="content">
        <div class="page-heading">
          <h1>Tambah Seminar</h1>
          <p>Isi detail kegiatan yang akan ditampilkan kepada peserta.</p>
        </div>

        <form class="seminar-form">
          <div class="field full">
            <label for="nama">Nama Kegiatan</label>
            <input id="nama" type="text" placeholder="Masukkan judul seminar">
          </div>

          <div class="field">
            <label for="penyelenggara">Penyelenggara</label>
            <input id="penyelenggara" type="text" placeholder="Nama fakultas / organisasi">
          </div>
          <div class="field">
            <label for="kuota">Kuota Peserta</label>
            <input id="kuota" type="number" min="1" placeholder="Contoh: 100">
          </div>

          <div class="field">
            <label for="tanggal">Tanggal</label>
            <input id="tanggal" type="text" placeholder="Pilih tanggal pelaksanaan"
                   onfocus="this.type='date'" onblur="if(!this.value)this.type='text'">
          </div>
          <div class="field">
            <label for="waktu">Waktu</label>
            <input id="waktu" type="text" placeholder="Contoh: 09.00 - 12.00 WIB">
          </div>

          <div class="field full">
            <label for="lokasi">Lokasi</label>
            <input id="lokasi" type="text" placeholder="Masukkan lokasi seminar">
          </div>

          <div class="field full">
            <label for="deskripsi">Deskripsi Seminar</label>
            <textarea id="deskripsi" rows="3"></textarea>
          </div>

          <div class="form-actions full">
            <button class="button button-cancel" type="reset">Batal</button>
            <button class="button button-primary" type="submit">Deskripsi Seminar</button>
          </div>
        </form>
      </section>
    </main>
  </div>

  <script>
    const menuButton = document.getElementById('menuButton');
    const sidebar = document.getElementById('sidebar');

    if (window.innerWidth <= 760) {
      sidebar.classList.add('collapsed');
      menuButton.setAttribute('aria-expanded', 'false');
    }

    function toggleSidebar() {
      sidebar.classList.toggle('collapsed');
      const isOpen = !sidebar.classList.contains('collapsed');
      menuButton.setAttribute('aria-expanded', isOpen);
    }

    menuButton.addEventListener('click', toggleSidebar);

    // Klik logo saat sidebar terbuka untuk menutup sidebar.
    document.getElementById('brandToggle').addEventListener('click', function () {
      if (!sidebar.classList.contains('collapsed')) {
        toggleSidebar();
      }
    });

    // Highlight baru muncul setelah salah satu menu diklik.
    const navLinks = document.querySelectorAll('.navigation .nav-link');
    navLinks.forEach(function (link) {
      link.addEventListener('click', function (event) {
        event.preventDefault();

        navLinks.forEach(function (item) {
          item.classList.remove('active');
          item.removeAttribute('aria-current');
        });

        link.classList.add('active');
        link.setAttribute('aria-current', 'page');
      });
    });

    document.querySelector('.seminar-form').addEventListener('submit', function (event) {
      event.preventDefault();
      alert('Detail seminar siap disimpan.');
    });
  </script>
</body>
</html>
