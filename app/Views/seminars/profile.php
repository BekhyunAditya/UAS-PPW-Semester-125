<?php

// ==========================================
// SESSION DAN VALIDASI LOGIN
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userSession = $_SESSION['user'] ?? null;

if (!$userSession) {
    header('Location: index.php?page=login');
    exit;
}

// ==========================================
// AMBIL DATA PROFIL
// ==========================================

$profileData = (isset($userProfile) && is_array($userProfile))
    ? $userProfile
    : $userSession;

$namaProfil = $profileData['nama'] ?? '';
$emailProfil = $profileData['email'] ?? '';
$nimProfil = $profileData['nim_nip'] ?? '';
$noTeleponProfil = $profileData['no_telepon'] ?? '';
$instansiProfil = $profileData['instansi'] ?? '';

$roleUser = $userSession['role'] ?? 'peserta';

$roleProfil = ($roleUser === 'penyelenggara')
    ? 'Penyelenggara'
    : 'Peserta';

$idUser = (int) ($userSession['id_user'] ?? 0);

// ==========================================
// INISIAL FOTO PROFIL
// ==========================================

$words = preg_split('/\s+/', trim($namaProfil));
$inisial = '';

if (!empty($words[0])) {
    $inisial .= strtoupper(
        mb_substr($words[0], 0, 1, 'UTF-8')
    );
}

if (count($words) > 1) {
    $inisial .= strtoupper(
        mb_substr($words[count($words) - 1], 0, 1, 'UTF-8')
    );
}

if ($inisial === '') {
    $inisial = 'U';
}

// ==========================================
// RIWAYAT PENDAFTARAN
// ==========================================

$historyList = [];

if (
    isset($registrationModel) &&
    is_object($registrationModel) &&
    method_exists($registrationModel, 'getByPeserta')
) {
    $historyList = $registrationModel->getByPeserta($idUser);
}

// ==========================================
// FUNGSI KEAMANAN OUTPUT
// ==========================================

function profileEscape($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Saya - SIPENA</title>

    <!-- Font Bevan untuk judul -->
    <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">

    <!-- Font Open Sauce One untuk teks lainnya -->
    <link href="https://fonts.cdnfonts.com/css/open-sauce-one" rel="stylesheet">

    <!-- CSS Profil -->
    <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/profile.css">

</head>

<body>

    <!-- ==================================
         NAVBAR
    =================================== -->

    <nav class="navbar">

        <div class="navbar-left">
            <a href="index.php?page=beranda">
                <img
                    src="/seminar-information-website/SIPENA/public/assets/logo-sipena.png"
                    alt="Logo SIPENA"
                    class="logo"
                >
            </a>
        </div>

        <div class="navbar-menu">

            <a href="index.php?page=beranda">
                Beranda
            </a>

            <a href="index.php?page=seminars">
                Seminar
            </a>

            <?php if ($roleUser === 'penyelenggara'): ?>

                <a href="index.php?page=dashboard">
                    Dashboard
                </a>

            <?php else: ?>

                <a href="index.php?page=status_saya">
                    Status Saya
                </a>

            <?php endif; ?>

        </div>

        <!-- DROPDOWN PROFIL -->

        <div class="profile-menu" id="profileMenu">

            <button
                class="profile-button"
                id="profileButton"
                type="button"
            >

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

                <a href="index.php?page=profile">
                    Profil Saya
                </a>

                <a href="index.php?page=logout" class="logout-link">
                    Keluar
                </a>

            </div>

        </div>

    </nav>


    <!-- ==================================
         KONTEN UTAMA
    =================================== -->

    <main class="main-container">

        <h1 class="page-title">
            Profil Saya
        </h1>

        <div class="profile-layout">

            <!-- ==================================
                 KARTU PROFIL KIRI
            =================================== -->

            <section class="profile-card">

                <div class="profile-avatar" id="profileAvatar">
                    <?= profileEscape($inisial) ?>
                </div>

                <h2 class="profile-name">
                    <?= profileEscape($namaProfil) ?>
                </h2>

                <p class="profile-role">

                    <?= profileEscape($roleProfil) ?>

                    <span>•</span>

                    <?= profileEscape($nimProfil ?: '-') ?>

                </p>

                <!-- Input foto -->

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

                <a
                    href="index.php?page=logout"
                    class="logout-button"
                >

                    <span>Keluar dari Akun</span>

                    <span class="logout-arrow">→</span>

                </a>

            </section>


            <!-- ==================================
                 KONTEN KANAN
            =================================== -->

            <div class="profile-content">

                <!-- ==================================
                     INFORMASI PRIBADI
                =================================== -->

                <section class="info-card">

                    <div class="profile-card-header">

                        <h2 class="card-title">
                            Informasi Pribadi
                        </h2>

                        <button
                            type="button"
                            class="edit-profile-button"
                            id="editProfileButton"
                        >
                            Edit Profil
                        </button>

                    </div>


                    <!-- PESAN BERHASIL / GAGAL -->

                    <?php if (!empty($_SESSION['success'])): ?>

                        <p class="success-message">
                            <?= profileEscape($_SESSION['success']) ?>
                        </p>

                        <?php unset($_SESSION['success']); ?>

                    <?php endif; ?>


                    <?php if (!empty($_SESSION['error'])): ?>

                        <p class="error-message">
                            <?= profileEscape($_SESSION['error']) ?>
                        </p>

                        <?php unset($_SESSION['error']); ?>

                    <?php endif; ?>


                    <!-- ==================================
                         TAMPILAN DATA PROFIL
                    =================================== -->

                    <div id="profileDisplay">

                        <div class="info-list">

                            <div class="info-item">

                                <p class="info-label">
                                    Nama Lengkap
                                </p>

                                <p class="info-value">
                                    <?= profileEscape($namaProfil) ?>
                                </p>

                            </div>


                            <div class="info-item">

                                <p class="info-label">
                                    NIM
                                </p>

                                <p class="info-value">
                                    <?= profileEscape($nimProfil ?: '-') ?>
                                </p>

                            </div>


                            <div class="info-item">

                                <p class="info-label">
                                    Email
                                </p>

                                <p class="info-value">
                                    <?= profileEscape($emailProfil) ?>
                                </p>

                            </div>


                            <div class="info-item">

                                <p class="info-label">
                                    No. HP
                                </p>

                                <p class="info-value">
                                    <?= profileEscape($noTeleponProfil ?: '-') ?>
                                </p>

                            </div>


                            <div class="info-item">

                                <p class="info-label">
                                    Instansi
                                </p>

                                <p class="info-value">
                                    <?= profileEscape($instansiProfil ?: '-') ?>
                                </p>

                            </div>

                        </div>

                    </div>


                    <!-- ==================================
                         FORM EDIT PROFIL
                    =================================== -->

                    <form
                        action="index.php"
                        method="POST"
                        class="profile-form"
                        id="profileForm"
                        hidden
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="update_profile"
                        >


                        <div class="form-group">

                            <label for="nama">
                                Nama Lengkap
                            </label>

                            <input
                                type="text"
                                id="nama"
                                name="nama"
                                value="<?= profileEscape($namaProfil) ?>"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label for="nim_nip">
                                NIM (opsional)
                            </label>

                            <input
                                type="text"
                                id="nim_nip"
                                name="nim_nip"
                                value="<?= profileEscape($nimProfil) ?>"
                            >

                        </div>


                        <div class="form-group">

                            <label for="no_telepon">
                                No. HP
                            </label>

                            <input
                                type="text"
                                id="no_telepon"
                                name="no_telepon"
                                value="<?= profileEscape($noTeleponProfil) ?>"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label for="email">
                                Email
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= profileEscape($emailProfil) ?>"
                                required
                            >

                        </div>


                        <div class="form-group full-width">

                            <label for="instansi">
                                Instansi
                            </label>

                            <input
                                type="text"
                                id="instansi"
                                name="instansi"
                                value="<?= profileEscape($instansiProfil) ?>"
                            >

                        </div>


                        <!-- TOMBOL FORM -->

                        <div class="profile-form-actions">

                            <button
                                type="button"
                                class="cancel-button"
                                id="cancelEditButton"
                            >
                                Batal
                            </button>

                            <button
                                type="submit"
                                class="save-button"
                            >
                                Simpan
                            </button>

                        </div>

                    </form>

                </section>


                <!-- ==================================
                     RIWAYAT PENDAFTARAN
                =================================== -->

                <section class="info-card history-card">

                    <h2 class="card-title">
                        Riwayat Pendaftaran
                    </h2>


                    <?php if (!empty($historyList)): ?>

                        <?php foreach ($historyList as $reg): ?>

                            <?php

                            $judulReg = $reg['nama_seminar'] ?? 'Seminar';

                            $tglReg = $reg['tanggal'] ??
                                $reg['tanggal_pendaftaran'] ?? '-';

                            $statusReg = $reg['status_pendaftaran'] ??
                                $reg['status'] ?? 'Menunggu';

                            ?>

                            <div class="seminar-history">

                                <div class="seminar-details">

                                    <h3>
                                        <?= profileEscape($judulReg) ?>
                                    </h3>

                                </div>

                                <p class="seminar-date">
                                    <?= profileEscape($tglReg) ?>
                                </p>

                                <span class="status-badge">
                                    <?= profileEscape($statusReg) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>


                    <?php else: ?>

                        <p class="empty-history">
                            Belum ada riwayat pendaftaran seminar.
                        </p>

                    <?php endif; ?>

                </section>

            </div>

        </div>

    </main>

    <!-- ==================================
         JAVASCRIPT
    =================================== -->

    <script>

        // ==================================
        // EDIT PROFIL
        // ==================================

        const editButton = document.getElementById('editProfileButton');

        const cancelButton = document.getElementById('cancelEditButton');

        const profileDisplay = document.getElementById('profileDisplay');

        const profileForm = document.getElementById('profileForm');


        // Membuka form edit

        editButton.addEventListener('click', function () {

            profileDisplay.hidden = true;

            profileForm.hidden = false;

            editButton.style.display = 'none';

        });

        // Membatalkan edit

        cancelButton.addEventListener('click', function () {

            profileForm.reset();

            profileForm.hidden = true;

            profileDisplay.hidden = false;

            editButton.style.display = 'inline-block';

        });

        // ==================================
        // DROPDOWN PROFIL
        // ==================================

        const profileButton = document.getElementById('profileButton');
        const profileDropdown = document.getElementById('profileDropdown');
        const profileMenu = document.getElementById('profileMenu');

        profileButton.addEventListener('click', function (event) {
            event.stopPropagation();

            profileDropdown.classList.toggle('show');
            profileMenu.classList.toggle('active');
        });

        // Menutup dropdown jika klik di luar
        document.addEventListener('click', function (event) {
            if (!profileMenu.contains(event.target)) {
                profileDropdown.classList.remove('show');
                profileMenu.classList.remove('active');
            }
        });

        // ==================================
        // UBAH FOTO SEMENTARA
        // ==================================

        const changePhotoButton = document.getElementById('changePhotoButton');

        const photoInput = document.getElementById('photoInput');

        const profileAvatar = document.getElementById('profileAvatar');


        // Membuka pilihan foto

        changePhotoButton.addEventListener('click', function () {

            photoInput.click();

        });

        // Menampilkan preview foto

        photoInput.addEventListener('change', function () {

            const file = this.files[0];

            if (!file) {
                return;
            }

            if (!file.type.startsWith('image/')) {
                alert('Silakan pilih file gambar.');
                this.value = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {

                const img = document.createElement('img');

                img.src = event.target.result;

                img.alt = 'Foto Profil';

                profileAvatar.replaceChildren(img);

            };

            reader.readAsDataURL(file);

        });

    </script>

</body>
</html>
