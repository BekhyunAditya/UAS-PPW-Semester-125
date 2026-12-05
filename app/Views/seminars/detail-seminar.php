<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPENA - Sistem Informasi pendaftaran Seminar</title>
    <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/detail-seminar.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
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
                <a href="keluar.php" class="logout-link">Keluar</a>
            </div>
        </div>
    </header>

    <!--Main Content-->
    <main class="main-wrapper">
        <!--Background Image-->
        <img src="/seminar-information-website/SIPENA/public/assets/bg-pattern.png" alt="" class="bg-image" aria-hidden="true">
        <div class="container">
            <!--Breadcrumb-->
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="/seminar-information-website/SIPENA/app/Views/seminars/beranda.php">Beranda</a>
                <span>/</span>
                <a href="daftar_seminar.php">Seminar</a>
                <span>/</span>
                <a href="detail-seminar.php" class="current">Detail</a>
            </nav>

            <!--Content Grid-->
            <div class="detail-grid">
                <!--Left Column-->
                <section class="left-col">
                    <!--Banner-->
                    <div class="banner-box">
                        <img src="/seminar-information-website/SIPENA/public/assets/banner-seminar.png" alt="Area Banner Seminar" class="banner-img">
                    </div>

                    <!--Seminar Info-->
                    <div class="seminar-heading">
                        <h1>Seminar Inovasi Digital dalam Pelayanan Publik</h1>
                        <p class="organizer">Diselenggarakan oleh Fakultas Matematika dan Ilmu Pengetahuan Alam</p>
                    </div>

                    <div class="about-section">
                        <h2>Tentang Seminar</h2>
                        <p>Seminar ini membahas perkembangan teknologi, inovasi digital, dan penerapannya dalam dunia
                            pendidikan serta industri.</p>
                    </div>
                </section>

                <!--Right Column-->
                <aside class="info-card">
                    <h2>Informasi Seminar</h2>

                    <div class="info-list">
                        <div class="info-item">
                            <span class="info-label">Tanggal</span>
                            <strong class="info-value">25 November 2026</strong>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Waktu</span>
                            <strong class="info-value">08.00 – 12.00 WIB</strong>
                        </div>

                        <div class="info-item">
                            <span class="info-label">Lokasi</span>
                            <strong class="info-value">Aula Latief GDS Kampus A UNJ</strong>
                        </div>

                        <div class="info-item">
                            <span class="info-label">Penyelenggara</span>
                            <strong class="info-value">FMIPA UNJ</strong>
                        </div>

                        <div class="info-item">
                            <span class="info-label">Kuota</span>
                            <strong class="info-value">35 dari 100 tersisa</strong>
                        </div>
                    </div>

                    <a href="/seminar-information-website/SIPENA/app/Views/seminars/formulir_pendaftaran.php" class="btn-daftar-sekarang">Daftar Sekarang</a>
                </aside>
            </div>
        </div>
    </main>
</body>

</html>