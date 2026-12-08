<?php
$error = isset($error) ? $error : '';
$oldEmail = isset($_SESSION['recovery_email']) ? $_SESSION['recovery_email'] : (isset($_POST['email']) ? trim($_POST['email']) : '');
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Lupa Password - SIPENA</title>

	<link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
	<link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/pemulihan_akun.css">
</head>
<body>

	<header class="navbar">
		<div class="logo">
			<img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
		</div>

		<nav class="nav-menu">
			<a href="index.php?page=landing_page">Beranda</a>
			<a href="index.php?page=seminars">Seminar</a>
			<a href="index.php?page=status_saya">Status Saya</a>
		</nav>

		<div class="nav-button">
			<?php if ($user): ?>
				<a href="index.php?page=logout" class="btn-daftar">Keluar</a>
			<?php else: ?>
				<a href="index.php?page=login" class="btn-masuk">Masuk</a>
				<a href="index.php?page=register" class="btn-daftar">Daftar</a>
			<?php endif; ?>
		</div>
	</header>

	<main>

		<section class="informasi">
			<h1>SIPENA</h1>

			<p><b>Sistem Informasi Pendaftaran Seminar</b></p>

			<div class="garis"></div>

			<p><b>
				Daftar seminar dengan mudah, pantau
				status pendaftaran, dan dapatkan
				informasi terbaru seputar seminar.
			</b></p>
			<img src="/seminar-information-website/SIPENA/public/assets/logo-laptop.png" alt="logo laptop">
		</section>

		<section class="login">
			<h1>Lupa Password</h1>

			<h2 class="subjudul-login">Masukkan email akun untuk menerima link pemulihan</h2>

			<?php if ($error !== ''): ?>
				<div style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 8px; margin-bottom: 12px; font-size: 14px;">
					<?= htmlspecialchars($error) ?>
				</div>
			<?php endif; ?>

			<form action="index.php" method="POST">
				<input type="hidden" name="action" value="send_recovery">

				<div class="input-box">
					<img src="/seminar-information-website/SIPENA/public/assets/logo-email.png" alt="Ikon Email">
					<input type="email" name="email" placeholder="Masukkan email" value="<?= htmlspecialchars($oldEmail) ?>" required>
				</div>

				<button type="submit" class="tombol-masuk">
					Kirim link pemulihan
					<img src="/seminar-information-website/SIPENA/public/assets/logo-panah-kanan.png" alt="Panah">
				</button>
			</form>

			<div class="kembali">
				<a href="index.php?page=login">
					<img src="/seminar-information-website/SIPENA/public/assets/logo-panah.png" alt="logo panah">
					Kembali ke Login
				</a>
			</div>
		</section>

	</main>

</body>
</html>