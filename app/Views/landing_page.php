<?php
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$role = isset($user['role']) ? $user['role'] : '';
?>
<!DOCTYPE html>
<html>
<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>SIPENA - Sistem Informasi pendaftaran Seminar</title>
	<link rel="stylesheet" href="public/css/landing.css">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap"
rel="stylesheet">
</head>
<body>
	<!--Navbar-->
	<header class="navbar">
		<div class="logo">
			<img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
		</div>
		
		<nav class="nav-menu">
			<a href="index.php?page=beranda" class="active">Beranda</a>
			<a href="index.php?page=seminars">Seminar</a>
			<?php if ($role === 'penyelenggara'): ?>
				<a href="index.php?page=dashboard">Dashboard</a>
			<?php else: ?>
				<a href="index.php?page=status_saya">Status Saya</a>
			<?php endif; ?>
		</nav>

		<div class="nav-button">
			<?php if ($user): ?>
				<span class="user-greeting">Halo, <?= htmlspecialchars($user['nama']) ?></span>
				<a href="index.php?page=logout" class="btn-daftar">Keluar</a>
			<?php else: ?>
				<a href="index.php?page=login" class="btn-masuk">Masuk</a>
				<a href="index.php?page=register" class="btn-daftar">Daftar</a>
			<?php endif; ?>
		</div>
	</header>

	<!--Hero-->
	<section class="hero">
		<div class="hero-content">
			<h1>SIPENA</h1>
			<h2> Sistem Informasi<br>
				Pendaftaran Seminar
			</h2>

			<p>Temukan, daftar, dan ikuti berbagai<br>seminar menarik dengan mudah<br>dan cepat</p>

			<a href="index.php?page=seminars" class="btn-seminar">Lihat Seminar <span>➜</span>
			</a>
		</div>

		<div class="hero-image">
			<img src="/seminar-information-website/SIPENA/public/assets/hero-sipena.png" alt="Ilustrasi SIPENA">
		</div>
	</section>

	<!--Features-->
	<section class="features">
		<div class="feature-item">
			<img src="/seminar-information-website/SIPENA/public/assets/kalender.png" alt="Kalender Seminar">
			<p>Informasi Seminar<br>Lengkap & Terbaru</p>
		</div>

		<div class="feature-item">
			<img src="/seminar-information-website/SIPENA/public/assets/pendaftaran.png" alt="Pendaftaran Online">
			<p>Pendaftaran Online<br>yang Mudah</p>
		</div>

		<div class="feature-item">
			<img src="/seminar-information-website/SIPENA/public/assets/status.png" alt="Status Pendaftaran">
			<p>Pantau Status<br>Pendaftaran</p>
		</div>
	</section>
</body>
</html>
