<?php
// Variabel dari RegistrationController::seminarParticipants():
//   $seminars, $idSeminar, $statusFilter, $participants
$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$namaUser   = isset($_SESSION['user']['nama']) ? $_SESSION['user']['nama'] : 'Panitia';
$statusList = ['Menunggu', 'Terverifikasi', 'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Data Peserta | SIPENA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Alfa+Slab+One&family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="public/css/data_peserta.css">
</head>
<body>

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar" aria-label="Menu panitia">
    <a href="index.php?page=dashboard" class="brand">
      <svg class="brand-icon" viewBox="0 0 40 40" aria-hidden="true">
        <rect x="9" y="2" width="22" height="22" fill="#FFC83D"/>
        <circle cx="20" cy="12" r="4" fill="none" stroke="#fff" stroke-width="2"/>
        <circle cx="14" cy="19" r="5" fill="#173B6C"/>
        <rect x="3" y="26" width="22" height="4" rx="1" fill="#173B6C"/>
        <rect x="5" y="31" width="18" height="7" rx="1" fill="#173B6C"/>
      </svg>
      <span class="brand-text">SIPENA</span>
    </a>

    <nav class="menu">
      <a href="index.php?page=dashboard" class="menu-link">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 16v-4M12 16V9M16 16v-2"/></svg>
        Dashboard
      </a>
      <a href="index.php?page=kelola_seminar" class="menu-link">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h5"/></svg>
        Kelola Seminar
      </a>
      <a href="index.php?page=data_peserta" class="menu-link active" aria-current="page">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="6" r="2.5"/><circle cx="6" cy="16" r="2.5"/><circle cx="18" cy="16" r="2.5"/><path d="M12 9v3M9 14l-1 .5M15 14l1 .5"/></svg>
        Data Peserta
      </a>
      <a href="#" class="menu-link"><!-- TODO: halaman Kelola Pendaftaran -->
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20v-3a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v3z"/></svg>
        Pendaftaran
      </a>
      <a href="#" class="menu-link"><!-- TODO: halaman Pengaturan -->
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/></svg>
        Pengaturan
      </a>
    </nav>

    <a href="index.php?page=logout" class="menu-link logout">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5"/><path d="M9 12h11M16 8l4 4-4 4"/></svg>
      Keluar
    </a>
  </aside>
  <div class="overlay" id="overlay"></div>

  <!-- KONTEN UTAMA -->
  <div class="main">
    <header class="topbar">
      <button class="hamburger" id="hamburger" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
      <a href="index.php?page=dashboard" class="brand brand-mobile">
        <span class="brand-text">SIPENA</span>
      </a>
      <button class="user" type="button">
        <svg class="avatar" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#173B6C"/><circle cx="12" cy="9" r="3.6" fill="#fff"/><path d="M5.5 19.5a7 7 0 0 1 13 0A11 11 0 0 1 5.5 19.5z" fill="#fff"/></svg>
        <span><?= $h($namaUser) ?></span>
        <svg class="chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9l7 7 7-7"/></svg>
      </button>
    </header>

    <main class="content">
      <h1>Data Peserta</h1>
      <p class="subtitle">Lihat dan kelola peserta yang telah mendaftar pada seminar Anda</p>

      <form class="filters" method="get" action="index.php">
        <input type="hidden" name="page" value="data_peserta">
        <div class="select-wrap grow">
          <label for="filter-seminar" class="sr-only">Pilih seminar</label>
          <select id="filter-seminar" name="id_seminar">
            <?php foreach ($seminars as $s): ?>
              <option value="<?= (int) $s['id_seminar'] ?>" <?= (int) $s['id_seminar'] === (int) $idSeminar ? 'selected' : '' ?>>
                <?= $h($s['nama_seminar']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="select-wrap">
          <label for="filter-status" class="sr-only">Filter status</label>
          <select id="filter-status" name="status">
            <option value="">Semua Status</option>
            <?php foreach ($statusList as $st): ?>
              <option value="<?= $h($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $h($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <noscript><button type="submit">Terapkan</button></noscript>
      </form>

      <section class="table-card" aria-label="Daftar peserta">
        <div class="table-scroll">
          <table>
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
              <?php foreach ($participants as $i => $p): ?>
                <?php
                  $st = $p['status_pendaftaran'];
                  $badge = $st === 'Terverifikasi' ? 'badge-ok' : ($st === 'Ditolak' ? 'badge-no' : 'badge-wait');
                ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><?= $h($p['nama_peserta']) ?></td>
                  <td><?= $h($p['nim_nip']) ?></td>
                  <td><?= $h($p['email']) ?></td>
                  <td><?= $h($p['no_telepon']) ?></td>
                  <td><span class="badge <?= $badge ?>"><?= $h($st) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if (empty($participants)): ?>
          <p class="empty">
            <?= $statusFilter !== '' ? 'Tidak ada peserta dengan status ini.' : 'Belum ada peserta yang mendaftar pada seminar ini.' ?>
          </p>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <script src="public/js/data_peserta.js"></script>
</body>
</html>
