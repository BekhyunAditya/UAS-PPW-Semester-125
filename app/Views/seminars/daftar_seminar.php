<?php
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : '';

$keyword = isset($_GET['cari-seminar']) ? trim($_GET['cari-seminar']) : '';
$kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : 'Semua Kategori';

$rawSeminars = (isset($seminars) && is_array($seminars))
    ? $seminars
    : ((isset($seminarModel) && is_object($seminarModel)) ? $seminarModel->getAll() : array());

$filteredSeminars = array();
foreach ($rawSeminars as $item) {
    $judul = isset($item['nama_seminar']) ? $item['nama_seminar'] : '';
    $lokasi = isset($item['lokasi']) ? $item['lokasi'] : '';
    $katItem = isset($item['kategori']) ? $item['kategori'] : '';

    $matchKeyword = ($keyword === '')
        || (stripos($judul, $keyword) !== false)
        || (stripos($lokasi, $keyword) !== false);

    $matchKategori = ($kategori === '' || $kategori === 'Semua Kategori')
        || (strcasecmp($katItem, $kategori) === 0);

    if ($matchKeyword && $matchKategori) {
        $filteredSeminars[] = $item;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Daftar Seminar</title>

	<link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

	<link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/daftar_seminar.css">
</head>
<body>
	<!--Navbar-->
    <header class="navbar">
        <div class="logo">
            <img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
        </div>
        <nav class="nav-menu">
            <a href="index.php?page=beranda">Beranda</a>
            <a href="index.php?page=seminars" class="active">Seminar</a>
            <?php if ($roleUser === 'penyelenggara'): ?>
                <a href="index.php?page=dashboard">Dashboard</a>
            <?php else: ?>
                <a href="index.php?page=status_saya">Status Saya</a>
            <?php endif; ?>
        </nav>

        <!--Account-->
        <div class="account-menu">
            <input type="checkbox" id="account-toggle" class="account-checkbox">
            <label for="account-toggle" class="account-trigger">
                <img src="/seminar-information-website/SIPENA/public/assets/account-icon.png" alt="Akun" class="account-avatar">
                <img src="/seminar-information-website/SIPENA/public/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
            </label>

            <div class="account-dropdown">
                <?php if ($user): ?>
                    <a href="index.php?page=profile">Profil Saya<?= $namaUser !== '' ? ' (' . htmlspecialchars($namaUser) . ')' : '' ?></a>
                    <a href="index.php?page=logout" class="logout-link">Keluar</a>
                <?php else: ?>
                    <a href="index.php?page=login">Masuk</a>
                    <a href="index.php?page=register">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

	<main>

		<h1>Daftar Seminar</h1>
		
		<form method="GET" action="index.php" class="pencarian">
			<input type="hidden" name="page" value="seminars">

			<div class="input-box">
				<input type="text" name="cari-seminar" placeholder="Cari Seminar...." value="<?= htmlspecialchars($keyword) ?>">
			</div>

			<div class="filter-kategori">
				<select name="kategori" onchange="this.form.submit()">
					<option value="Semua Kategori" <?= $kategori === 'Semua Kategori' ? 'selected' : '' ?>>Semua Kategori</option>
					<option value="Teknologi" <?= $kategori === 'Teknologi' ? 'selected' : '' ?>>Teknologi</option>
					<option value="Kesehatan" <?= $kategori === 'Kesehatan' ? 'selected' : '' ?>>Kesehatan</option>
					<option value="Pendidikan" <?= $kategori === 'Pendidikan' ? 'selected' : '' ?>>Pendidikan</option>
				</select>
			</div>
		</form>

		<div class="daftar-seminar">
			<?php if (!empty($filteredSeminars)): ?>
				<?php foreach ($filteredSeminars as $index => $sem): ?>
					<?php
					$idSem = isset($sem['id_seminar']) ? (int) $sem['id_seminar'] : 0;
					$namaSem = isset($sem['nama_seminar']) ? $sem['nama_seminar'] : 'Seminar';
					$tglSem = isset($sem['tanggal']) ? $sem['tanggal'] : '-';
					$waktuSem = isset($sem['waktu']) ? $sem['waktu'] : '-';
					$lokasiSem = isset($sem['lokasi']) ? $sem['lokasi'] : '-';
					$statusSem = isset($sem['status']) ? $sem['status'] : 'Tersedia';
					$defaultPoster = ($index % 2 === 0)
						? '/seminar-information-website/SIPENA/public/assets/seminar1.png'
						: '/seminar-information-website/SIPENA/public/assets/seminar2.png';
					$posterSem = !empty($sem['poster'])
						? '/seminar-information-website/SIPENA/public/assets/' . ltrim($sem['poster'], '/')
						: $defaultPoster;
					$cardClass = ($index % 2 === 0) ? 'seminar-satu' : 'seminar-dua';
					?>
					<div class="<?= $cardClass ?>">
						<div class="gambar-seminar">
							<img src="<?= htmlspecialchars($posterSem) ?>" alt="<?= htmlspecialchars($namaSem) ?>">
						</div>

						<div class="informasi-seminar">
							<h2><?= htmlspecialchars($namaSem) ?></h2>

							<div class="jadwal-seminar">
							    <p class="tanggal-seminar">
							    <img src="/seminar-information-website/SIPENA/public/assets/tanggal.png" alt="ikon tanggal">
							    <?= htmlspecialchars($tglSem) ?></p>

							    <p class="waktu-seminar">
							    <img src="/seminar-information-website/SIPENA/public/assets/waktu.png" alt="ikon waktu">
							    <?= htmlspecialchars($waktuSem) ?></p>
							</div>

							<p class="lokasi-seminar">
							    <img src="/seminar-information-website/SIPENA/public/assets/lokasi.png" alt="ikon lokasi">
							    <?= htmlspecialchars($lokasiSem) ?>
							</p>
						</div>

						<div class="aksi-seminar">
					        <p class="status-seminar"><?= htmlspecialchars($statusSem) ?></p>
					        <a href="index.php?page=detail_seminar&id=<?= $idSem ?>" class="tombol-detail">
							    Detail
							    <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="ikon panah">
							</a>
					    </div>
					</div>
				<?php endforeach; ?>
			<?php else: ?>
				<p>Belum ada seminar yang sesuai dengan pencarian atau filter.</p>
			<?php endif; ?>
		</div>

	</main>
</body>
</html>