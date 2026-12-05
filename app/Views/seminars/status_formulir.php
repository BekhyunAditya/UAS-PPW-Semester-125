<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Status Formulir Saya</title>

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
				<a href="/seminar-information-website/SIPENA/app/Views/seminars/beranda.php">Beranda</a>
				<a href="/seminar-information-website/SIPENA/app/Views/seminars/daftar_seminar.php" class="tandakuning">Seminar</a>
				<a href="#">Status Saya</a>
			</div>

			<div class="logo-kanan-atas">
			    <details class="dropdown-akun">
			        <summary>
			            <img src="/seminar-information-website/SIPENA/public/assets/logo-kepala.png" class="foto-profil" alt="foto profil">
			            <span class="panah-dropdown"></span>
			        </summary>

			        <div class="menu-akun">
			            <a href="/seminar-information-website/SIPENA/app/Views/seminars/profile.php">Profil Saya</a>
			            <a href="#">Status Pendaftaran</a>
			            <a href="#" class="keluar">Keluar</a>
			        </div>
			    </details>
			</div>

		</nav>
	</header>

	<main>

	    <h1>Status Pendaftaran Saya</h1>

	    <div class="kolom-status">

		    <div class="ilustrasi-status">
		        <img src="/seminar-information-website/SIPENA/public/assets/ilustrasi-status.png" alt="Ilustrasi pendaftaran berhasil">
		    </div>

		    <div class="informasi-status">

		        <p class="status-terverifikasi">Terverifikasi</p>

		        <h2>Pendaftaran Berhasil!</h2>

		        <p class="keterangan">
		            Anda telah terdaftar pada seminar berikut:
		        </p>

		        <div class="detail-pendaftaran">

				    <div class="detail-item">
				        <img src="/seminar-information-website/SIPENA/public/assets/info-seminar.png" alt="Ikon seminar">
				        <p><span>Seminar</span> : Inovasi Digital dalam Pelayanan Publik</p>
				    </div>

				    <div class="detail-item">
				        <img src="/seminar-information-website/SIPENA/public/assets/tanggal.png" alt="Ikon tanggal">
				        <p><span>Tanggal</span> : Rabu, 25 November 2026</p>
				    </div>

				    <div class="detail-item">
				        <img src="/seminar-information-website/SIPENA/public/assets/waktu.png" alt="Ikon waktu">
				        <p><span>Waktu</span> : 08.00 - 12.00 WIB</p>
				    </div>

				    <div class="detail-item">
				        <img src="/seminar-information-website/SIPENA/public/assets/lokasi.png" alt="Ikon lokasi">
				        <p><span>Lokasi</span> : Aula Kampus A UNJ</p>
				    </div>

				</div>

		    </div>

		    <div class="tombol-status">

			    <button>
			        <img src="/seminar-information-website/SIPENA/public/assets/logo-unduh.png" alt="Ikon unduh">
			        Unduh Bukti Pendaftaran
			    </button>

			    <button>
			        Lihat Detail Seminar
			        <img src="/seminar-information-website/SIPENA/public/assets/logo-panah.png" alt="Ikon panah">
			    </button>

			</div>

		</div>

	</main>
</body>
</html>