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
            <a href="/seminar-information-website/SIPENA/app/Views/seminars/beranda.php">Beranda</a>
            <a href="/seminar-information-website/SIPENA/app/Views/seminars/daftar_seminar.php" class="active">Seminar</a>
            <a href="url">Status Saya</a>
        </nav>

        <!--Account-->
        <div class="account-menu">
            <input type="checkbox" id="account-toggle" class="account-checkbox">
            <label for="account-toggle" class="account-trigger">
                <img src="/seminar-information-website/SIPENA/public/assets/account-icon.png" alt="Akun" class="account-avatar">
                <img src="/seminar-information-website/SIPENA/public/assets/chevron-down.png" alt="Menu Akun" class="account-chevron">
            </label>

            <div class="account-dropdown">
                <a href="profile.php">Profil Saya</a>
                <a href="/seminar-information-website/SIPENA/app/Views/seminars/keluar.php" class="logout-link">Keluar</a>
            </div>
        </div>
    </header>

	<main>

		<h1>Daftar Seminar</h1>
		
		<div class="pencarian">
			<div class="input-box">
				<input type="text" name="cari-seminar" placeholder="Cari Seminar....">
			</div>

			<div class="filter-kategori">
				<select name="kategori">
					<option>Semua Kategori</option>
					<option>Teknologi</option>
					<option>Kesehatan</option>
					<option>Pendidikan</option>
				</select>
			</div>
		</div>

		<div class="daftar-seminar">

			<div class="seminar-satu">
				<div class="gambar-seminar">
					<img src="/seminar-information-website/SIPENA/public/assets/seminar1.png" alt="gambar seminar1">
				</div>

				<div class="informasi-seminar">
					<h2>Seminar Inovasi Digital dalam Pelayanan Publik</h2>

					<div class="jadwal-seminar">

					    <p class="tanggal-seminar">
					    <img src="/seminar-information-website/SIPENA/public/assets/tanggal.png" alt="ikon tanggal">
					    Sel, 25 Nov 2026</p>

					    <p class="waktu-seminar">
					    <img src="/seminar-information-website/SIPENA/public/assets/waktu.png" alt="ikon waktu">
					    08.00 - 12.00 WIB</p>

					</div>

					<p class="lokasi-seminar">
					    <img src="/seminar-information-website/SIPENA/public/assets/lokasi.png" alt="ikon lokasi">
					    Aula Kampus A UNJ
					</p>

				</div>

				<div class="aksi-seminar">
			        <p class="status-seminar">Tersedia</p>
			        <a href="/seminar-information-website/SIPENA/app/Views/seminars/detail-seminar.php" class="tombol-detail">
					    Detail
					    <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="ikon panah">
					</a>
			    </div>

			</div>

			<div class="seminar-dua">
				<div class="gambar-seminar">
					<img src="/seminar-information-website/SIPENA/public/assets/seminar2.png" alt="gambar seminar2">
				</div>

				<div class="informasi-seminar">
					<h2>Seminar Lingkungan dan Pembangunan Berkelanjutan</h2>

					<div class="jadwal-seminar">

					    <p class="tanggal-seminar">
					    <img src="/seminar-information-website/SIPENA/public/assets/tanggal.png" alt="ikon tanggal">
					    Rab, 1 Des 2026</p>

					    <p class="waktu-seminar">
					    <img src="/seminar-information-website/SIPENA/public/assets/waktu.png" alt="ikon waktu">
					    13.00 - 14.00 WIB</p>

					</div>

					<p class="lokasi-seminar">
					    <img src="/seminar-information-website/SIPENA/public/assets/lokasi.png" alt="ikon lokasi">
					    Aula Latief GDS
					</p>

				</div>

				<div class="aksi-seminar">
			        <p class="status-seminar">Tersedia</p>
			        <a href="/seminar-information-website/SIPENA/app/Views/seminars/detail-seminar.php" class="tombol-detail">
					    Detail
					    <img src="/seminar-information-website/SIPENA/public/assets/panah-kanan.png" alt="ikon panah">
					</a>
			    </div>
			</div>
		</div>

	</main>
</body>
</html>