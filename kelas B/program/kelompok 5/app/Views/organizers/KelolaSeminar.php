<?php
// Ambil base URL sama folder aset biar path gambar & CSS aman
$baseUrl = APP_URL;
$assetUrl = ASSET_URL;

// Cek panitia yg lagi login; kalo belom ada ya pake 'Panitia' aja
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

// Siapin list seminar dari variabel controller; kalo gak ada ya kosongin dulu
$seminarRows = (isset($seminars) && is_array($seminars)) ? $seminars : array();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Seminar - SIPENA</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bevan&family=Mulish:wght@400;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $assetUrl ?>/css/KelolaSeminar.css">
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
      <a href="<?= $baseUrl ?>?page=kelola_seminar" class="menu-item active">
        <img src="<?= $assetUrl ?>/assets/kelolaSeminar.png" alt="">
        <span>Kelola Seminar</span>
      </a>
      <a href="<?= $baseUrl ?>?page=data_peserta" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/dataPeserta.png" alt="">
        <span>Data Peserta</span>
      </a>
      <a href="<?= $baseUrl ?>?page=kelola_pendaftaran" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/logoDaftar.png" alt="">
        <span>Pendaftaran</span>
      </a>
      <a href="<?= $baseUrl ?>?page=profile" class="menu-item">
        <img src="<?= $assetUrl ?>/assets/user-white.png" alt="">
        <span>Profil Saya</span>
      </a>
    </nav>

    <a href="<?= $baseUrl ?>?page=logout" class="menu-item menu-exit">
      <img src="<?= $assetUrl ?>/assets/exit.png" alt="">
      <span>Keluar</span>
    </a>
  </aside>

  <!-- Konten utama bagian kanan -->
  <div class="main" id="main">

    <!-- Topbar burger menu + dropdown profil -->
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="btn-burger" id="btnBurger" aria-label="Buka menu">
          <span></span><span></span><span></span>
        </button>
        <img src="<?= $assetUrl ?>/assets/logo.png" alt="SIPENA" class="logo logo-topbar">
      </div>

      <!-- Profil + dropdown -->
      <div class="profile" id="profile">
        <button type="button" class="profile-btn" id="profileBtn" aria-haspopup="true" aria-expanded="false">
          <img src="<?= $assetUrl ?>/assets/profile.png" alt="" class="profile-icon">
          <span class="profile-name"><?= htmlspecialchars($namaPanitia) ?></span>
          <img src="<?= $assetUrl ?>/assets/dropDown.png" alt="" class="chevron">
        </button>

        <ul class="dropdown" id="dropdown">
          <li><a href="<?= $baseUrl ?>?page=profile">Profil Saya</a></li>
          <li class="divider"></li>
          <li><a href="<?= $baseUrl ?>?page=logout" class="danger">Keluar</a></li>
        </ul>
      </div>
    </header>

    <!-- Isi utama halaman kelola seminar -->
    <main class="content">

      <div class="page-head">
        <div>
          <h1>Kelola Seminar</h1>
          <p class="subtitle">Kelola informasi seminar yang Anda selenggarakan.</p>
        </div>
        <a href="<?= $baseUrl ?>?page=tambah_seminar" class="btn-add"><span class="plus">+</span> Tambah Seminar</a>
      </div>

      <!-- Kotak cari judul + filter status seminar -->
      <div class="toolbar">
        <label class="search">
          <input type="text" id="searchInput" placeholder="Cari seminar....">
          <svg viewBox="0 0 24 24" fill="none" stroke="#4a5d7a" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
            <circle cx="10.5" cy="10.5" r="7"/>
            <path d="M16 16l5 5"/>
          </svg>
        </label>

        <select class="filter" id="statusFilter" aria-label="Filter status seminar">
          <option value="semua">Semua Status</option>
          <option value="aktif">Aktif</option>
          <option value="selesai">Selesai</option>
        </select>
      </div>

      <!-- Tabel daftar seminar -->
      <div class="table-wrap">
        <table class="seminar-table">
          <thead>
            <tr>
              <th class="col-no">No.</th>
              <th class="col-title">Judul Seminar</th>
              <th class="col-date">Tanggal</th>
              <th class="col-quota">Kuota</th>
              <th class="col-status">Status</th>
              <th class="col-edit">Edit</th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php if (!empty($seminarRows)): ?>
              <?php foreach ($seminarRows as $idx => $sem): ?>
                <?php
                // Rapihin data per baris seminar & tentuin warna badge sesuai statusnya
                $idSem = isset($sem['id_seminar']) ? (int) $sem['id_seminar'] : 0;
                $judulSem = !empty($sem['nama_seminar']) ? $sem['nama_seminar'] : 'Seminar';
                $tglSem = !empty($sem['tanggal']) ? $sem['tanggal'] : '-';
                $kuotaSem = isset($sem['kuota']) ? (int) $sem['kuota'] : 0;
                $statusRaw = !empty($sem['status']) ? $sem['status'] : 'Aktif';
                $statusKey = (strtolower(trim($statusRaw)) === 'selesai') ? 'selesai' : 'aktif';
                $badgeClass = ($statusKey === 'selesai') ? 'badge-selesai' : 'badge-aktif';
                ?>
                <tr data-status="<?= htmlspecialchars($statusKey) ?>">
                  <td class="col-no"><?= $idx + 1 ?></td>
                  <td class="col-title"><?= htmlspecialchars($judulSem) ?></td>
                  <td class="col-date"><?= htmlspecialchars($tglSem) ?></td>
                  <td class="col-quota"><?= $kuotaSem ?></td>
                  <td class="col-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($statusRaw)) ?></span></td>
                  <td class="col-edit">
                    <div class="actions">
                      <a href="<?= $baseUrl ?>?page=edit_seminar&id=<?= $idSem ?>" class="icon-btn btn-edit" aria-label="Edit seminar">
                        <img src="<?= $assetUrl ?>/assets/edit.png" alt="">
                      </a>
                      <!-- Kirim form POST buat hapus seminar + minta konfirmasi dulu biar gak kepencet -->
                      <form action="<?= $baseUrl ?>" method="POST" style="display:inline;" onsubmit="return confirm('Hapus seminar <?= htmlspecialchars(addslashes($judulSem)) ?>?');">
                        <input type="hidden" name="action" value="delete_seminar">
                        <input type="hidden" name="id_seminar" value="<?= $idSem ?>">
                        <button type="submit" class="icon-btn btn-delete" aria-label="Hapus seminar">
                          <img src="<?= $assetUrl ?>/assets/trash.png" alt="">
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center; padding: 24px;">Belum ada seminar yang Anda selenggarakan.</td>
              </tr>
            <?php endif; ?>

            <!-- Muncul otomatis kalo hasil search/filter gak nemu baris apa pun -->
            <tr class="empty-row" id="emptyRow" hidden>
              <td colspan="6">Seminar tidak ditemukan.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    // Buka-tutup sidebar pas tombol burger atau tombol silang diklik
    const body = document.body;
    document.getElementById('btnBurger').addEventListener('click', () => body.classList.remove('collapsed'));
    document.getElementById('btnClose').addEventListener('click', () => body.classList.add('collapsed'));

    // Buka-tutup dropdown profil, terus tutup sendiri kalo klik di luar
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

    // Filter baris tabel secara langsung pas ngetik di kolom cari atau ganti dropdown status
    const tableBody    = document.getElementById('tableBody');
    const statusFilter = document.getElementById('statusFilter');
    const searchInput  = document.getElementById('searchInput');
    const emptyRow     = document.getElementById('emptyRow');

    function applyFilter() {
      const status = statusFilter.value;
      const keyword = searchInput.value.trim().toLowerCase();
      const rows = [...tableBody.querySelectorAll('tr[data-status]')];

      if (rows.length === 0) {
        emptyRow.hidden = true;
        return;
      }

      let no = 0;
      const visible = [];

      rows.forEach(row => {
        const title = row.querySelector('.col-title').textContent.toLowerCase();
        const cocokStatus = status === 'semua' || row.dataset.status === status;
        const cocokCari = title.includes(keyword);
        const tampil = cocokStatus && cocokCari;

        // Sembunyiin baris yg gak cocok & reset class ujung tabel sebelum dihitung ulang
        row.hidden = !tampil;
        row.classList.remove('is-first', 'is-last');
        if (tampil) {
          // Urutin ulang nomor baris yg keliatan biar gak bolong
          row.querySelector('.col-no').textContent = ++no;
          visible.push(row);
        }
      });

      // Tandain baris pertama & terakhir yg muncul buat styling sudut tabel
      if (visible.length) {
        visible[0].classList.add('is-first');
        visible[visible.length - 1].classList.add('is-last');
      }
      emptyRow.hidden = visible.length > 0;
      emptyRow.classList.toggle('is-first', visible.length === 0);
      emptyRow.classList.toggle('is-last', visible.length === 0);
    }

    statusFilter.addEventListener('change', applyFilter);
    searchInput.addEventListener('input', applyFilter);

    // Jalanin sekali pas halaman baru dibuka biar nomor & class ujungnya langsung rapi
    applyFilter();
  </script>
</body>
</html>