<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userSession = isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
$profileData = isset($userProfile) && is_array($userProfile) ? $userProfile : $userSession;

$namaProfil = !empty($profileData['nama']) ? $profileData['nama'] : 'Anggun Dyah';
$emailProfil = !empty($profileData['email']) ? $profileData['email'] : 'anggun@email.com';
$roleProfil = !empty($profileData['role']) ? ucfirst($profileData['role']) : 'Mahasiswa';
$nimProfil = !empty($profileData['nim'])
    ? $profileData['nim']
    : (!empty($profileData['id_user']) ? (string) $profileData['id_user'] : '1234567890');
$roleUser = !empty($userSession['role']) ? $userSession['role'] : '';
$idUser = !empty($userSession['id_user'])
    ? (int) $userSession['id_user']
    : (!empty($userSession['id']) ? (int) $userSession['id'] : 0);

$words = preg_split('/\s+/', trim($namaProfil));
$inisial = '';
if (!empty($words)) {
    $inisial .= strtoupper(mb_substr($words[0], 0, 1, 'UTF-8'));
    if (count($words) > 1) {
        $inisial .= strtoupper(mb_substr($words[count($words) - 1], 0, 1, 'UTF-8'));
    }
}
if ($inisial === '') {
    $inisial = 'U';
}

$historyList = array();
if (isset($registrations) && is_array($registrations)) {
    $historyList = $registrations;
} elseif (isset($registrationModel) && is_object($registrationModel) && $idUser > 0) {
    if (method_exists($registrationModel, 'getByUser')) {
        $historyList = $registrationModel->getByUser($idUser);
    } elseif (method_exists($registrationModel, 'getUserRegistrations')) {
        $historyList = $registrationModel->getUserRegistrations($idUser);
    } elseif (method_exists($registrationModel, 'getByPeserta')) {
        $historyList = $registrationModel->getByPeserta($idUser);
    }
}
?>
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
            <a href="index.php?page=beranda">Beranda</a>
            <a href="index.php?page=seminars">Seminar</a>
            <?php if ($roleUser === 'penyelenggara'): ?>
                <a href="index.php?page=dashboard">Dashboard</a>
            <?php else: ?>
                <a href="index.php?page=status_saya">Status Saya</a>
            <?php endif; ?>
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
                <?php if ($userSession): ?>
                    <a href="index.php?page=profile">Profil Saya</a>
                    <a href="index.php?page=logout" id="logoutTop" class="logout-link">Keluar</a>
                <?php else: ?>
                    <a href="index.php?page=login">Masuk</a>
                    <a href="index.php?page=register">Daftar</a>
                <?php endif; ?>
            </div>

        </div>

    </nav>


    <!-- MAIN CONTENT -->
    <main class="main-container">

        <h1 class="page-title">Profil Saya</h1>

        <?php if (!$userSession): ?>
            <div style="background: #fef3c7; color: #92400e; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
                Anda sedang melihat tampilan pratinjau. <a href="index.php?page=login">Masuk</a> untuk melihat data akun asli Anda.
            </div>
        <?php endif; ?>

        <div class="profile-layout">

            <!-- LEFT PROFILE CARD -->
            <section class="profile-card">

                <div class="profile-avatar" id="profileAvatar">
                    <?= htmlspecialchars($inisial) ?>
                </div>

                <h2 class="profile-name"><?= htmlspecialchars($namaProfil) ?></h2>

                <p class="profile-role">
                    <?= htmlspecialchars($roleProfil) ?> <span>•</span> <?= htmlspecialchars($nimProfil) ?>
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

                <?php if ($userSession): ?>
                    <a
                        href="index.php?page=logout"
                        class="logout-button"
                        id="logoutButton"
                    >
                        <span>Keluar dari Akun</span>
                        <span class="logout-arrow">→</span>
                    </a>
                <?php else: ?>
                    <a
                        href="index.php?page=login"
                        class="logout-button"
                        id="logoutButton"
                    >
                        <span>Masuk ke Akun</span>
                        <span class="logout-arrow">→</span>
                    </a>
                <?php endif; ?>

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
                            <p class="info-value"><?= htmlspecialchars($namaProfil) ?></p>
                        </div>

                        <div class="info-item">
                            <p class="info-label">NIM / ID</p>
                            <p class="info-value"><?= htmlspecialchars($nimProfil) ?></p>
                        </div>

                        <div class="info-item">
                            <p class="info-label">Email</p>
                            <p class="info-value"><?= htmlspecialchars($emailProfil) ?></p>
                        </div>

                    </div>

                </section>


                <!-- REGISTRATION HISTORY -->
                <section class="info-card history-card">

                    <h2 class="card-title">
                        Riwayat Pendaftaran
                    </h2>

                    <?php if (!empty($historyList)): ?>
                        <?php foreach ($historyList as $reg): ?>
                            <?php
                            $judulReg = !empty($reg['nama_seminar']) ? $reg['nama_seminar'] : 'Seminar';
                            $tglReg = !empty($reg['tanggal']) ? $reg['tanggal'] : '-';
                            $statusReg = !empty($reg['status_pendaftaran'])
                                ? $reg['status_pendaftaran']
                                : (!empty($reg['status']) ? $reg['status'] : 'Menunggu');
                            ?>
                            <div class="seminar-history">

                                <div class="seminar-details">
                                    <h3>
                                        <?= htmlspecialchars($judulReg) ?>
                                    </h3>
                                </div>

                                <p class="seminar-date">
                                    <?= htmlspecialchars($tglReg) ?>
                                </p>

                                <span class="status-badge">
                                    <?= htmlspecialchars($statusReg) ?>
                                </span>

                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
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
                    <?php endif; ?>

                </section>

            </div>

        </div>

    </main>


    <!-- JAVASCRIPT -->
    <script src="/seminar-information-website/SIPENA/public/js/script.js"></script>

</body>
</html>