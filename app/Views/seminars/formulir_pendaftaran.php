<?php
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$roleUser = ($user && !empty($user['role'])) ? $user['role'] : '';
$namaUserSession = ($user && !empty($user['nama'])) ? $user['nama'] : '';
$emailUserSession = ($user && !empty($user['email'])) ? $user['email'] : '';
$hpUserSession = ($user && !empty($user['no_telepon'])) ? $user['no_telepon'] : (($user && !empty($user['hp'])) ? $user['hp'] : '');

$idParam = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id_seminar']) ? (int) $_POST['id_seminar'] : 0);

if (!isset($seminar) || !is_array($seminar)) {
    if (isset($seminarModel) && is_object($seminarModel) && $idParam > 0 && method_exists($seminarModel, 'getById')) {
        $seminar = $seminarModel->getById($idParam);
    } else {
        $seminar = array();
    }
}

$idSem = isset($seminar['id_seminar']) ? (int) $seminar['id_seminar'] : $idParam;
$namaSem = !empty($seminar['nama_seminar']) ? $seminar['nama_seminar'] : 'Seminar Inovasi Digital dalam Pelayanan Publik';
$tglSem = !empty($seminar['tanggal']) ? $seminar['tanggal'] : '25 November 2026';
$waktuSem = !empty($seminar['waktu']) ? $seminar['waktu'] : '08.00 - 12.00 WIB';
$lokasiSem = !empty($seminar['lokasi']) ? $seminar['lokasi'] : 'Aula Latief GDS Kampus A UNJ';

$error = isset($error) ? $error : '';
$oldNama = isset($_POST['nama']) ? $_POST['nama'] : $namaUserSession;
$oldNim = isset($_POST['nim']) ? $_POST['nim'] : '';
$oldEmail = isset($_POST['email']) ? $_POST['email'] : $emailUserSession;
$oldTelepon = isset($_POST['telepon']) ? $_POST['telepon'] : $hpUserSession;
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Formulir Pendaftaran - SIPENA</title>

	<link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

	<link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/formulir_pendaftaran.css">
</head>
<body>
	<header>
		<nav class="navbar">

			<div class="logo">
				<a href="index.php?page=beranda">
				<img src="/seminar-information-website/SIPENA/public/assets/logo-sipena.png" alt="logo SIPENA">
				</a>
			</div>

			<div class="menu">
				<a href="index.php?page=beranda">Beranda</a>
				<a href="index.php?page=seminars" class="tandakuning">Seminar</a>
				<?php if ($roleUser === 'penyelenggara'): ?>
					<a href="index.php?page=dashboard">Dashboard</a>
				<?php else: ?>
					<a href="index.php?page=status_saya">Status Saya</a>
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
							<a href="index.php?page=profile">Profil Saya<?= $namaUserSession !== '' ? ' (' . htmlspecialchars($namaUserSession) . ')' : '' ?></a>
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

		<h1>Formulir Pendaftaran</h1>

		<?php if ($error !== ''): ?>
			<div style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 14px;">
				<?= htmlspecialchars($error) ?>
			</div>
		<?php endif; ?>

		<form action="index.php" method="POST" class="konten-pendaftaran">
			<input type="hidden" name="action" value="register_seminar">
			<input type="hidden" name="id_seminar" value="<?= $idSem ?>">

			<section class="formulir">

				<h2>Data Peserta</h2>

				<div class="input-form">
					<label for="nama">Nama Lengkap</label>
					<input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($oldNama) ?>" required>
				</div>

				<div class="input-form">
					<label for="nim">NIM / NIP</label>
					<input type="text" id="nim" name="nim" placeholder="Masukkan NIM atau NIP" value="<?= htmlspecialchars($oldNim) ?>" required>
				</div>

				<div class="input-form">
					<label for="email">Email Aktif</label>
					<input type="email" id="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($oldEmail) ?>" required>
				</div>

				<div class="input-form">
					<label for="telepon">Nomor Telepon</label>
					<input type="tel" id="telepon" name="telepon" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($oldTelepon) ?>" required>
				</div>

				<div class="input-form">
					<label for="seminar">Seminar yang dipilih</label>
					<input type="text" id="seminar" name="seminar" value="<?= htmlspecialchars($namaSem) ?>" readonly>
				</div>

			</section>

			<div class="bagian-kanan">

				<section class="ringkasan">

					<h2>Ringkasan Pendaftaran</h2>

					<p class="nama-seminar">
						<?= htmlspecialchars($namaSem) ?>
					</p>

					<div class="detail-seminar">
						<p><?= htmlspecialchars($tglSem) ?></p>
						<p><?= htmlspecialchars($waktuSem) ?></p>
						<p><?= htmlspecialchars($lokasiSem) ?></p>
					</div>

				</section>

				<button type="submit" class="tombol-konfirmasi">
					Konfirmasi Pendaftaran
				</button>

			</div>
		</form>

	</main>

</body>
</html>