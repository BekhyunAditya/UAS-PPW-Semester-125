<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Formulir Pendaftaran</title>

	<link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

	<link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/formulir_pendaftaran.css">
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

	    <h1>Formulir Pendaftaran</h1>

	    <div class="konten-pendaftaran">

	        <section class="formulir">

	            <h2>Data Peserta</h2>

	            <form>

	                <div class="input-form">
	                    <label for="nama">Nama Lengkap</label>
						<input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap">
	                </div>

	                <div class="input-form">
	                   <label for="nim">NIM / NIP</label>
						<input type="text" id="nim" name="nim" placeholder="Masukkan NIM atau NIP">
	                </div>

	                <div class="input-form">
	                    <label for="email">Email Aktif</label>
	                    <input type="email" id="email" name="email" placeholder="nama@email.com">
	                </div>

	                <div class="input-form">
	                    <label for="telepon">Nomor Telepon</label>
    					<input type="tel" id="telepon" name="telepon" placeholder="08xxxxxxxxxx">
	                </div>

	                <div class="input-form">
					    <label for="seminar">Seminar yang dipilih</label>
    					<input type="text" id="seminar" name="seminar" value="Seminar Inovasi Digital dalam Pelayanan Publik" readonly>
					</div>

	            </form>

	        </section>

				<div class="bagian-kanan">

				    <section class="ringkasan">

				        <h2>Ringkasan Pendaftaran</h2>

				        <p class="nama-seminar">
				            Seminar Inovasi Digital dalam Pelayanan Publik
				        </p>

				        <div class="detail-seminar">
				            <p>25 November 2026</p>
				            <p>08.00 - 12.00 WIB</p>
				            <p>Aula Latief GDS Kampus A UNJ</p>
				        </div>

					</section>

					<button type="button" class="tombol-konfirmasi">
					        Konfirmasi Pendaftaran
					</button>

				</div>
	    </div>

	</main>

</body>
</html>