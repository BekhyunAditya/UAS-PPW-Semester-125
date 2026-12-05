<!DOCTYPE html>
<html>
<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>SIPENA - Sistem Informasi pendaftaran Seminar</title>
	<link rel="stylesheet" href ="/seminar-information-website/SIPENA/public/css/daftar.css">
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
			<a href="/seminar-information-website/SIPENA/app/Views/landing_page.php" class="active">Beranda</a>
			<a href="#">Seminar</a>
			<a href="#">Status Saya</a>
		</nav>

		<div class="nav-button">
			<a href="/seminar-information-website/SIPENA/app/Views/auth/login_peserta.php" class="btn-masuk">Masuk</a>
			<a href="/seminar-information-website/SIPENA/app/Views/auth/daftar.php" class="btn-daftar">Daftar</a>
		</div>
	</header>

	<!--Main Content-->
	<main class="main-wrapper">
		<div class="container content-grid">
			<!--Left-->
			<section class="left-info">
				<h1>SIPENA</h1>
				<h2> Sistem Informasi Pendaftaran Seminar</h2>
				<div class="yellow=line"></div>
				<p>Daftar seminar dengan mudah, pantau<br>status pendaftaran, dan dapatkan<br>informasi terbaru seputar seminar.</p>
				<div class="illustration-box">
					<img src="/seminar-information-website/SIPENA/public/assets/hero-sipena.png" alt="Ilustrasi SIPENA">
				</div>
			</section>

			<!--Right-->
			<section class="form-card">
				<div class="card-header">
					<img src="/seminar-information-website/SIPENA/public/assets/pendaftaran.png" alt="Icon Daftar" class="header-icon">
					<h2>Daftar Akun</h2>
				</div>

				<form action="url" method="POST">
					<div class="form-grid">
						<!--Nama Lengkap-->
						<div class="form-group">
							<label for="nama">Nama Lengkap</label>
							<div class="input-wrapper">
								<img src="/seminar-information-website/SIPENA/public/assets/user.png" alt="Icon User" class="input-icon">
								<input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" required>
							</div>
						</div>

						<!--Email-->
						<div class="form-group">
							<label for="email">Email</label>
							<div class="input-wrapper">
								<img src="/seminar-information-website/SIPENA/public/assets/mail.png" alt="Icon Email" class="input-icon">
								<input type="email" id="email" name="email" placeholder="Masukkan email aktif" required>
							</div>
						</div>

						<!--No HP-->
						<div class="form-group">
							<label for="hp">Nomor Telefon</label>
							<div class="input-wrapper">
								<img src="/seminar-information-website/SIPENA/public/assets/phone.png" alt="Icon Telefon" class="input-icon">
								<input type="tel" id="hp" name="hp" placeholder="Contoh: 081234567890" required>
							</div>
						</div>

						<!--Instansi-->
						<div class="form-group">
							<label for="instansi">Instansi</label>
							<div class="input-wrapper">
								<img src="/seminar-information-website/SIPENA/public/assets/instansi.png" alt="Icon Instansi" class="input-icon">
								<input type="text" id="instansi" name="instansi" placeholder="Masukkan nama instansi" required>
							</div>
						</div>

						<!--Password-->
						<div class="form-group">
							<label for="password">Password</label>
							<div class="input-wrapper">
								<img src="/seminar-information-website/SIPENA/public/assets/lock.png" alt="Icon Lock" class="input-icon">
								<input type="password" id="password" name="password" placeholder="Buat passowrd (min. 8 karakter)" required>
							</div>
						</div>

						<!--Konfirmasi Password-->
						<div class="form-group">
							<label for="confirm_password">Konfirmasi Password</label>
							<div class="input-wrapper">
								<img src="/seminar-information-website/SIPENA/public/assets/lock.png" alt="Icon Lock" class="input-icon">
								<input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
							</div>
						</div>
					</div>

					<!--Jenis akun-->
					<div class="account-type-section">
						<label class="section-label">Jenis Akun</label>
						<div class="role-grid">
							<!--Peserta-->
							<label class="role-card">
								<input type="radio" name="jenis_akun" value="peserta" checked>
								<img src="/seminar-information-website/SIPENA/public/assets/peserta.png" alt="Icon Peserta" class="role-icon">
								<span class="role-info">
									<strong>Peserta</strong>
									<span>Mendaftar dan mengikuti seminar.</span>
								</span>
							</label>

							<!--Penyelenggara-->
							<label class="role-card">
								<input type="radio" name="jenis_akun" value="penyelenggara" checked>
								<img src="/seminar-information-website/SIPENA/public/assets/penyelenggara.png" alt="Icon Penyelenggara" class="role-icon">
								<span class="role-info">
									<strong>Penyelenggara Seminar</strong>
									<span>Mengelola seminar dan data peserta.</span>
								</span>
							</label>

							<!--S&K-->
							<div class="terms-group">
								<input type="checkbox" id="terms" name="terms" required>
								<label for="terms">
									Saya menyetujui <a href="#">Syarat dan Ketentuan</a> serta <a href="#">Kebijakan Privasi <span class="inline-brand">SIPENA</span></a> 
								</label>
							</div>

							<!--Submit-->
							<button type="submit" class="btn-submit">
								<img src="/seminar-information-website/SIPENA/public/assets/user-white.png" alt="Daftar" class="btn-icon">
								Daftar Akun
							</button>

							<!--Footer-->
							<p class="login-prompt">
								Sudah punya akun? <a href="url">Masuk di sini</a>
							</p>
						</div>
					</div>
				</form>
			</section>
		</div>
	</main>
</body>
</html>