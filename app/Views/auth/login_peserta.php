<?php
$error = isset($error) ? $error : '';
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';
$oldEmail = isset($_POST['email']) ? $_POST['email'] : '';
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Halaman Login</title>

	<link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
	
	<link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/login_peserta.css">
</head>
<body>
	
	<header class="navbar">
		<div class="logo">
			<img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
		</div>
		
		<nav class="nav-menu">
			<a href="index.php?page=beranda">Beranda</a>
			<a href="index.php?page=seminars">Seminar</a>
			<a href="index.php?page=status_saya">Status Saya</a>
		</nav>

		<div class="nav-button">
			<a href="index.php?page=login" class="btn-masuk">Masuk</a>
			<a href="index.php?page=register" class="btn-daftar">Daftar</a>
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
			<h1>Login Peserta</h1>

			<?php if ($registered): ?>
				<div style="color: #166534; background: #dcfce7; padding: 10px 14px; border-radius: 8px; margin-bottom: 12px; font-size: 14px;">
					Pendaftaran berhasil! Silakan masuk dengan akun Anda.
				</div>
			<?php endif; ?>

			<?php if ($error !== ''): ?>
				<div style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 8px; margin-bottom: 12px; font-size: 14px;">
					<?= htmlspecialchars($error) ?>
				</div>
			<?php endif; ?>

			<form action="index.php" method="POST">
				<input type="hidden" name="action" value="login">
				<input type="hidden" name="role" value="peserta">

		        <div class="input-box">
		            <img src="/seminar-information-website/SIPENA/public/assets/logo-email.png" alt="Ikon Email">
		            <input type="email" name="email" placeholder="Masukkan email" value="<?= htmlspecialchars($oldEmail) ?>" required>
		        </div>

		        <div class="input-box">
		            <img src="/seminar-information-website/SIPENA/public/assets/logo-gembok.jpeg" alt="Ikon Gembok">
		            <input type="password" name="password" placeholder="Masukkan password" required>
		        </div>

		        <a href="#" class="lupa-password">Lupa password?</a>

		        <button type="submit" class="tombol-masuk">Masuk</button>

		    </form>

			<div class="atau">
				<span></span>
				<p>atau</p>
				<span></span>
			</div>

			<a href="index.php?page=register" class="daftar-akun">
				<img src="/seminar-information-website/SIPENA/public/assets/logo-daftarakun.png" alt="Ikon Daftar Akun">
				Daftar Akun Baru
			</a>

			<div class="kembali">
			<a href="index.php?page=beranda">
			<img src="/seminar-information-website/SIPENA/public/assets/logo-panah.png" alt="logo panah">
			Kembali ke Beranda</a>
			</div>

		</section>

	</main>

</body>
</html>