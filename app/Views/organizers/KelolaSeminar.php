<?php
$user = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$namaPanitia = ($user && !empty($user['nama'])) ? $user['nama'] : 'Panitia';

$seminarRows = array();
if (isset($seminars) && is_array($seminars)) {
    $seminarRows = $seminars;
} elseif (isset($seminarModel) && is_object($seminarModel) && method_exists($seminarModel, 'getAll')) {
    $fetched = $seminarModel->getAll();
    if (is_array($fetched)) {
        $seminarRows = $fetched;
    }
}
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

  <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/KelolaSeminar.css">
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
      <a href="index.php?page=kelola_seminar" class="menu-item active">
        <img src="/seminar-information-website/SIPENA/public/assets/kelolaSeminar.png" alt="">
        <span>Kelola Seminar</span>
      </a>
<<<<<<< HEAD
      <a href="index.php?page=kelola_pendaftaran" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/peserta.png" alt="">
=======
      <a href="/seminar-information-website/SIPENA/app/Views/organizers/KelolaPendaftaran.php" class="menu-item">
        <img src="/seminar-information-website/SIPENA/public/assets/dataPeserta.png" alt="">
>>>>>>> d01cef3396256cd635f6ff0f1e2bcbd394bc4e81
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
          <img src="/seminar-information-website/SIPENA/public/assets/profile.png" alt="" class="profile-icon">
          <span class="profile-name"><?= htmlspecialchars($namaPanitia) ?></span>
          <img src="/seminar-information-website/SIPENA/public/assets/dropDown.png" alt="" class="chevron">
        </button>

        <ul class="dropdown" id="dropdown">
          <li><a href="index.php?page=profile">Profil Saya</a></li>
          <li><a href="index.php?page=profile">Ubah Kata Sandi</a></li>
          <li><a href="index.php?page=beranda">Bantuan</a></li>
          <li class="divider"></li>
          <li><a href="index.php?page=logout" class="danger">Keluar</a></li>
        </ul>
      </div>
    </header>

    <!-- ISI HALAMAN -->
    <main class="content">

      <div class="page-head">
        <div>
          <h1>Kelola Seminar</h1>
          <p class="subtitle">Kelola informasi seminar yang Anda selenggarakan.</p>
        </div>
        <a href="index.php?page=tambah_seminar" class="btn-add"><span class="plus">+</span> Tambah Seminar</a>
      </div>

      <!-- PENCARIAN + FILTER STATUS -->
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

      <!-- TABEL SEMINAR -->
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
<<<<<<< HEAD
            <?php if (!empty($seminarRows)): ?>
              <?php foreach ($seminarRows as $idx => $sem): ?>
                <?php
                $idSem = isset($sem['id_seminar']) ? (int) $sem['id_seminar'] : 0;
                $judulSem = !empty($sem['nama_seminar']) ? $sem['nama_seminar'] : 'Seminar';
                $tglSem = !empty($sem['tanggal']) ? $sem['tanggal'] : '-';
                $kuotaSem = isset($sem['kuota']) ? (int) $sem['kuota'] : 0;
                $statusRaw = !empty($sem['status']) ? $sem['status'] : 'Aktif';
                $statusSlug = (strtolower(trim($statusRaw)) === 'selesai') ? 'selesai' : 'aktif';
                $badgeClass = ($statusSlug === 'selesai') ? 'badge-selesai' : 'badge-aktif';
                $statusLabel = ($statusSlug === 'selesai') ? 'Selesai' : 'Aktif';
                ?>
                <tr data-status="<?= htmlspecialchars($statusSlug) ?>">
                  <td class="col-no"><?= $idx + 1 ?></td>
                  <td class="col-title"><?= htmlspecialchars($judulSem) ?></td>
                  <td class="col-date"><?= htmlspecialchars($tglSem) ?></td>
                  <td class="col-quota"><?= $kuotaSem ?></td>
                  <td class="col-status"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                  <td class="col-edit">
                    <div class="actions">
                      <a href="index.php?page=detail_seminar&id=<?= $idSem ?>" class="icon-btn btn-edit" aria-label="Edit seminar">
                        <img src="/seminar-information-website/SIPENA/public/assets/edit.png" alt="">
                      </a>
                      <button type="button" class="icon-btn btn-delete" aria-label="Hapus seminar">
                        <img src="/seminar-information-website/SIPENA/public/assets/trash.png" alt="">
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr data-status="selesai">
                <td class="col-no">1</td>
                <td class="col-title">Seminar Inovasi Digital dalam Pelayanan Publik</td>
                <td class="col-date">25 Nov 2026</td>
                <td class="col-quota">100</td>
                <td class="col-status"><span class="badge badge-selesai">Selesai</span></td>
                <td class="col-edit">
                  <div class="actions">
                    <a href="index.php?page=detail_seminar&id=1" class="icon-btn btn-edit" aria-label="Edit seminar">
                      <img src="/seminar-information-website/SIPENA/public/assets/edit.png" alt="">
                    </a>
                    <button type="button" class="icon-btn btn-delete" aria-label="Hapus seminar">
                      <img src="/seminar-information-website/SIPENA/public/assets/trash.png" alt="">
                    </button>
                  </div>
                </td>
              </tr>
              <tr data-status="aktif">
                <td class="col-no">2</td>
                <td class="col-title">Seminar Lingkungan dan Pembangunan Berkelanjutan</td>
                <td class="col-date">1 Des 2026</td>
                <td class="col-quota">150</td>
                <td class="col-status"><span class="badge badge-aktif">Aktif</span></td>
                <td class="col-edit">
                  <div class="actions">
                    <a href="index.php?page=detail_seminar&id=2" class="icon-btn btn-edit" aria-label="Edit seminar">
                      <img src="/seminar-information-website/SIPENA/public/assets/edit.png" alt="">
                    </a>
                    <button type="button" class="icon-btn btn-delete" aria-label="Hapus seminar">
                      <img src="/seminar-information-website/SIPENA/public/assets/trash.png" alt="">
                    </button>
                  </div>
                </td>
              </tr>
              <tr data-status="aktif">
                <td class="col-no">3</td>
                <td class="col-title">Seminar Kepemimpinan Mahasiswa</td>
                <td class="col-date">10 Des 2026</td>
                <td class="col-quota">100</td>
                <td class="col-status"><span class="badge badge-aktif">Aktif</span></td>
                <td class="col-edit">
                  <div class="actions">
                    <a href="index.php?page=detail_seminar&id=3" class="icon-btn btn-edit" aria-label="Edit seminar">
                      <img src="/seminar-information-website/SIPENA/public/assets/edit.png" alt="">
                    </a>
                    <button type="button" class="icon-btn btn-delete" aria-label="Hapus seminar">
                      <img src="/seminar-information-website/SIPENA/public/assets/trash.png" alt="">
                    </button>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
=======
            <tr data-status="selesai">
              <td class="col-no">1</td>
              <td class="col-title">Seminar Inovasi Digital dalam Pelayanan Publik</td>
              <td class="col-date">25 Nov 2026</td>
              <td class="col-quota">100</td>
              <td class="col-status"><span class="badge badge-selesai">Selesai</span></td>
              <td class="col-edit">
                <div class="actions">
                  <a href="#" class="icon-btn btn-edit" aria-label="Edit seminar"><img src="/seminar-information-website/SIPENA/public/assets/edit.png" alt=""></a>
                  <button type="button" class="icon-btn btn-delete" aria-label="Hapus seminar"><img src="/seminar-information-website/SIPENA/public/assets/trash.png" alt=""></button>
                </div>
              </td>
            </tr>
            <tr data-status="aktif">
              <td class="col-no">2</td>
              <td class="col-title">Seminar Lingkungan dan Pembangunan Berkelanjutan</td>
              <td class="col-date">1 Des 2026</td>
              <td class="col-quota">150</td>
              <td class="col-status"><span class="badge badge-aktif">Aktif</span></td>
              <td class="col-edit">
                <div class="actions">
                  <a href="#" class="icon-btn btn-edit" aria-label="Edit seminar"><img src="/seminar-information-website/SIPENA/public/assets/edit.png" alt=""></a>
                  <button type="button" class="icon-btn btn-delete" aria-label="Hapus seminar"><img src="/seminar-information-website/SIPENA/public/assets/trash.png" alt=""></button>
                </div>
              </td>
            </tr>
            <tr data-status="aktif">
              <td class="col-no">3</td>
              <td class="col-title">Seminar Kepemimpinan Mahasiswa</td>
              <td class="col-date">10 Des 2026</td>
              <td class="col-quota">100</td>
              <td class="col-status"><span class="badge badge-aktif">Aktif</span></td>
              <td class="col-edit">
                <div class="actions">
                  <a href="#" class="icon-btn btn-edit" aria-label="Edit seminar"><img src="/seminar-information-website/SIPENA/public/assets/edit.png" alt=""></a>
                  <button type="button" class="icon-btn btn-delete" aria-label="Hapus seminar"><img src="/seminar-information-website/SIPENA/public/assets/trash.png" alt=""></button>
                </div>
              </td>
            </tr>
>>>>>>> d01cef3396256cd635f6ff0f1e2bcbd394bc4e81
            <!-- baris ini tampil kalau tidak ada seminar yang cocok -->
            <tr class="empty-row" id="emptyRow" hidden>
              <td colspan="6">Seminar tidak ditemukan.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <script>
    /* ===== Sidebar buka / tutup ===== */
    const body = document.body;
    document.getElementById('btnBurger').addEventListener('click', () => body.classList.remove('collapsed'));
    document.getElementById('btnClose').addEventListener('click', () => body.classList.add('collapsed'));

    /* ===== Dropdown profil ===== */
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

    /* ===== Filter status + pencarian ===== */
    const tableBody   = document.getElementById('tableBody');
    const statusFilter = document.getElementById('statusFilter');
    const searchInput  = document.getElementById('searchInput');
    const emptyRow     = document.getElementById('emptyRow');

    function applyFilter() {
      const status = statusFilter.value;                       // semua | aktif | selesai
      const keyword = searchInput.value.trim().toLowerCase();
      const rows = [...tableBody.querySelectorAll('tr[data-status]')];

      let no = 0;
      const visible = [];

      rows.forEach(row => {
        const title = row.querySelector('.col-title').textContent.toLowerCase();
        const cocokStatus = status === 'semua' || row.dataset.status === status;
        const cocokCari = title.includes(keyword);
        const tampil = cocokStatus && cocokCari;

        row.hidden = !tampil;
        row.classList.remove('is-first', 'is-last');
        if (tampil) {
          row.querySelector('.col-no').textContent = ++no;      // nomor urut ulang
          visible.push(row);
        }
      });

      // sudut membulat untuk baris pertama & terakhir yang tampil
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

    /* ===== Hapus seminar ===== */
    tableBody.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-delete');
      if (!btn) return;
      const row = btn.closest('tr');
      const judul = row.querySelector('.col-title').textContent;
      if (confirm('Hapus seminar "' + judul + '"?')) {
        row.remove();
        applyFilter();
      }
    });

    applyFilter();   // jalankan sekali saat halaman dibuka
  </script>
</body>
</html>