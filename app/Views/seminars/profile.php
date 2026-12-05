<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Saya - SIPENA</title>

    <!-- Font Bevan -->
    <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

    <!-- Font Open Sauce -->
    <link href="https://fonts.cdnfonts.com/css/open-sauce-one" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/profile.css">
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">

        <div class="navbar-left">
            <img src="/seminar-information-website/SIPENA/public/assets/logo-sipena.png" alt="Logo SIPENA" class="logo">
        </div>

        <div class="navbar-menu">
            <a href="beranda.php">Beranda</a>
            <a href="daftar_seminar.php">Seminar</a>
            <a href="status.html">Status Saya</a>
        </div>

        <!-- PROFILE DROPDOWN -->
        <div class="profile-menu" id="profileMenu">

            <button class="profile-button" id="profileButton" type="button">
                <img
                    src="/seminar-information-website/SIPENA/public/assets/profile-icon.jpeg"
                    alt="Foto Profil"
                    class="navbar-avatar"
                >

                <img
                    src="/seminar-information-website/SIPENA/public/assets/dropdown-arrow.jpeg"
                    alt="Dropdown"
                    class="dropdown-arrow-img"
                >
            </button>

            <div class="profile-dropdown" id="profileDropdown">
                <a href="profile.php">Profil Saya</a>
                <a href="#" id="logoutTop" class="logout-link">Keluar</a>
            </div>

        </div>

    </nav>


    <!-- MAIN CONTENT -->
    <main class="main-container">

        <h1 class="page-title">Profil Saya</h1>

        <div class="profile-layout">

            <!-- LEFT PROFILE CARD -->
            <section class="profile-card">

                <div class="profile-avatar" id="profileAvatar">
                    AD
                </div>

                <h2 class="profile-name">Anggun Dyah</h2>

                <p class="profile-role">
                    Mahasiswa <span>•</span> 1234567890
                </p>

                <input
                    type="file"
                    id="photoInput"
                    accept="image/*"
                    hidden
                >

                <button
                    type="button"
                    class="change-photo-button"
                    id="changePhotoButton"
                >
                    Ubah Foto
                </button>

                <div class="profile-divider"></div>

                <button
                    type="button"
                    class="logout-button"
                    id="logoutButton"
                >
                    <span>Keluar dari Akun</span>
                    <span class="logout-arrow">→</span>
                </button>

            </section>


            <!-- RIGHT CONTENT -->
            <div class="profile-content">

                <!-- PERSONAL INFORMATION -->
                <section class="info-card">

                    <h2 class="card-title">
                        Informasi Pribadi
                    </h2>

                    <div class="info-list">

                        <div class="info-item">
                            <p class="info-label">Nama Lengkap</p>
                            <p class="info-value">Anggun Dyah</p>
                        </div>

                        <div class="info-item">
                            <p class="info-label">NIM</p>
                            <p class="info-value">1234567890</p>
                        </div>

                        <div class="info-item">
                            <p class="info-label">Email</p>
                            <p class="info-value">anggun@email.com</p>
                        </div>

                    </div>

                </section>


                <!-- REGISTRATION HISTORY -->
                <section class="info-card history-card">

                    <h2 class="card-title">
                        Riwayat Pendaftaran
                    </h2>

                    <div class="seminar-history">

                        <div class="seminar-details">
                            <h3>
                                Seminar Inovasi Digital dalam Pelayanan Publik
                            </h3>
                        </div>

                        <p class="seminar-date">
                            25 November 2026
                        </p>

                        <span class="status-badge">
                            Terverifikasi
                        </span>

                    </div>

                </section>

            </div>

        </div>

    </main>


    <!-- JAVASCRIPT -->
    <script src="js/script.js"></script>

</body>
</html>
