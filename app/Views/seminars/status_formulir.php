<?php
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$namaUser = ($user && !empty($user['nama'])) ? $user['nama'] : '';
$idUser = ($user && !empty($user['id_user'])) ? (int) $user['id_user'] : (($user && !empty($user['id'])) ? (int) $user['id'] : 0);

$regList = array();
if (isset($registrations) && is_array($registrations)) {
    $regList = $registrations;
} elseif (isset($registrationModel) && is_object($registrationModel) && $idUser > 0) {
    if (method_exists($registrationModel, 'getByUser')) {
        $regList = $registrationModel->getByUser($idUser);
    } elseif (method_exists($registrationModel, 'getUserRegistrations')) {
        $regList = $registrationModel->getUserRegistrations($idUser);
    }
}

if (!empty($regList)) {
    $currentReg = $regList[0];
} else {
    $currentReg = array(
        'id_seminar' => 0,
        'status_pendaftaran' => 'Menunggu',
        'nama_seminar' => 'Inovasi Digital dalam Pelayanan Publik',
        'tanggal' => 'Rabu, 25 November 2026',
        'waktu' => '08.00 - 12.00 WIB',
        'lokasi' => 'Aula Kampus A UNJ',
    );
}

$statusRaw = !empty($currentReg['status_pendaftaran'])
    ? $currentReg['status_pendaftaran']
    : (!empty($currentReg['status']) ? $currentReg['status'] : 'Menunggu');

$statusLower = strtolower(trim($statusRaw));
if (in_array($statusLower, array('terverifikasi', 'diterima', 'disetujui', 'verified', 'approved'), true)) {
    $statusLabel = 'Terverifikasi';
    $statusClass = 'status-terverifikasi';
    $judulStatus = 'Pendaftaran Berhasil!';
    $ketStatus = 'Anda telah terdaftar pada seminar berikut:';
} elseif (in_array($statusLower, array('ditolak', 'rejected'), true)) {
    $statusLabel = 'Ditolak';
    $statusClass = 'status-ditolak';
    $judulStatus = 'Pendaftaran Belum Disetujui';
    $ketStatus = 'Detail pengajuan seminar Anda:';
} else {
    $statusLabel = ucfirst($statusRaw);
    $statusClass = 'status-menunggu';
    $judulStatus = 'Pendaftaran Sedang Diproses';
    $ketStatus = 'Pengajuan pendaftaran Anda untuk seminar berikut:';
}

$idSeminarTerkait = isset($currentReg['id_seminar']) ? (int) $currentReg['id_seminar'] : 0;
$namaSeminarItem = !empty($currentReg['nama_seminar']) ? $currentReg['nama_seminar'] : 'Inovasi Digital dalam Pelayanan Publik';
$tanggalSeminarItem = !empty($currentReg['tanggal']) ? $currentReg['tanggal'] : '-';
$waktuSeminarItem = !empty($currentReg['waktu']) ? $currentReg['waktu'] : '-';
$lokasiSeminarItem = !empty($currentReg['lokasi']) ? $currentReg['lokasi'] : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Status Formulir Saya - SIPENA</title>

	<link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

	<link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/status_formulir.css">
</head>
<body>
	<header>
		<nav class="navbar">

			<div class="logo">
				<img src="/seminar-information-website/SIPENA/public/assets/logo-sipena.png" alt="logo SIPENA">
			</div>

			<div class="menu">
				<a href="index.php?page=beranda">Beranda</a>
				<a href="index.php?page=seminars">Seminar</a>
				<?php if ($roleUser === 'penyelenggara'): ?>
					<a href="index.php?page=dashboard" class="tandakuning">Dashboard</a>
				<?php else: ?>
					<a href="index.php?page=status_saya" class="tandakuning">Status Saya</a>
				<?php endif; ?>
			</div>

			<div class="logo-kanan-atas">
				<details class="dropdown-akun">
					<summary>
						<img src="/seminar-information-website/SIPENA/public/assets/logo-kepala.png" class="foto-profil" alt="foto profil">
						<span class="panah-dropdown"></span>
					</summary>

					<div class="menu-akun">
						<?php if ($user): ?>
							<a href="index.php?page=profile">Profil Saya<?= $namaUser !== '' ? ' (' . htmlspecialchars($namaUser) . ')' : '' ?></a>
							<a href="index.php?page=status_saya">Status Pendaftaran</a>
							<a href="index.php?page=logout" class="keluar">Keluar</a>
						<?php else: ?>
							<a href="index.php?page=login">Masuk</a>
							<a href="index.php?page=register">Daftar</a>
						<?php endif; ?>
					</div>
				</details>
			</div>

		</nav>
	</header>

	<main>

		<h1>Status Pendaftaran Saya</h1>

		<?php if (!$user): ?>
			<div style="background: #fef3c7; color: #92400e; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
				Silakan <a href="index.php?page=login">masuk terlebih dahulu</a> untuk melihat riwayat pendaftaran akun Anda.
			</div>
		<?php endif; ?>

		<div class="kolom-status">

			<div class="ilustrasi-status">
				<img src="/seminar-information-website/SIPENA/public/assets/ilustrasi-status.png" alt="Ilustrasi pendaftaran berhasil">
			</div>

			<div class="informasi-status">

				<p class="<?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($statusLabel) ?></p>

				<h2><?= htmlspecialchars($judulStatus) ?></h2>

				<p class="keterangan">
					<?= htmlspecialchars($ketStatus) ?>
				</p>

				<div class="detail-pendaftaran">

					<div class="detail-item">
						<img src="/seminar-information-website/SIPENA/public/assets/info-seminar.png" alt="Ikon seminar">
						<p><span>Seminar</span> : <?= htmlspecialchars($namaSeminarItem) ?></p>
					</div>

					<div class="detail-item">
						<img src="/seminar-information-website/SIPENA/public/assets/tanggal.png" alt="Ikon tanggal">
						<p><span>Tanggal</span> : <?= htmlspecialchars($tanggalSeminarItem) ?></p>
					</div>

					<div class="detail-item">
						<img src="/seminar-information-website/SIPENA/public/assets/waktu.png" alt="Ikon waktu">
						<p><span>Waktu</span> : <?= htmlspecialchars($waktuSeminarItem) ?></p>
					</div>

					<div class="detail-item">
						<img src="/seminar-information-website/SIPENA/public/assets/lokasi.png" alt="Ikon lokasi">
						<p><span>Lokasi</span> : <?= htmlspecialchars($lokasiSeminarItem) ?></p>
					</div>

				</div>

			</div>

			<div class="tombol-status">

				<button type="button" onclick="window.print()">
					<img src="/seminar-information-website/SIPENA/public/assets/logo-unduh.png" alt="Ikon unduh">
					Unduh Bukti Pendaftaran
				</button>

				<?php if ($idSeminarTerkait > 0): ?>
					<a href="index.php?page=detail_seminar&id=<?= $idSeminarTerkait ?>" class="btn-detail-seminar">
						Lihat Detail Seminar
						<img src="/seminar-information-website/SIPENA/public/assets/logo-panah.png" alt="Ikon panah">
					</a>
				<?php else: ?>
					<a href="index.php?page=seminars" class="btn-detail-seminar">
						Lihat Daftar Seminar
						<img src="/seminar-information-website/SIPENA/public/assets/logo-panah.png" alt="Ikon panah">
					</a>
				<?php endif; ?>

			</div>

		</div>

		<?php if (count($regList) > 1): ?>
			<section class="riwayat-lain" style="margin-top: 24px;">
				<h2>Riwayat Pendaftaran Lainnya</h2>
				<ul>
					<?php foreach ($regList as $idx => $regItem): ?>
						<?php if ($idx === 0) continue; ?>
						<li>
							<strong><?= htmlspecialchars(!empty($regItem['nama_seminar']) ? $regItem['nama_seminar'] : 'Seminar') ?></strong>
							— Status: <?= htmlspecialchars(!empty($regItem['status_pendaftaran']) ? $regItem['status_pendaftaran'] : 'Menunggu') ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

	</main>
</body>
</html>