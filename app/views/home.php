<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/RememberTokenModel.php';
require_once __DIR__ . '/../includes/remember_auth.php';

$userModel = new UserModel($pdo);
$rememberTokenModel = new RememberTokenModel($pdo);
petRideRestoreRememberedSession($userModel, $rememberTokenModel);

$homeUser = null;
$sessionUserId = filter_var($_SESSION['user']['id_user'] ?? null, FILTER_VALIDATE_INT);
if ($sessionUserId !== false && $sessionUserId !== null && $sessionUserId > 0) {
    $freshUser = $userModel->findById((int) $sessionUserId);
    if ($freshUser !== null && in_array($freshUser['role'], ['admin', 'courier', 'customer'], true)) {
        $homeUser = [
            'id_user' => (int) $freshUser['id_user'],
            'nama' => (string) $freshUser['nama'],
            'email' => (string) $freshUser['email'],
            'role' => (string) $freshUser['role'],
        ];
        $_SESSION['user'] = $homeUser;
    } else {
        $_SESSION = [];
        session_destroy();
    }
}

$homeDashboardByRole = [
    'admin' => 'admin-dashboard.php',
    'courier' => 'courier-dashboard.php',
    'customer' => 'dashboard.php',
];
$homeDashboardUrl = $homeUser !== null
    ? $homeDashboardByRole[$homeUser['role']]
    : 'login.php';
$homeRoleLabels = [
    'admin' => 'Administrator',
    'courier' => 'Courier',
    'customer' => 'Customer',
];
$homeUserName = $homeUser !== null ? htmlspecialchars($homeUser['nama'], ENT_QUOTES, 'UTF-8') : '';
$homeUserEmail = $homeUser !== null ? htmlspecialchars($homeUser['email'], ENT_QUOTES, 'UTF-8') : '';
$homeUserRole = $homeUser !== null ? htmlspecialchars($homeUser['role'], ENT_QUOTES, 'UTF-8') : '';
$homeUserRoleLabel = $homeUser !== null ? $homeRoleLabels[$homeUser['role']] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetRide | Pet Transportation Made Easy</title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>
<body>

    <!-- Navigation -->
    <header class="navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>

        <nav class="nav-links">
            <a href="#home" data-en="Home" data-id="Beranda">Home</a>
            <a href="#services" data-en="Our Services" data-id="Layanan Kami">Our Services</a>
            <a href="#how-it-works" data-en="How It Works" data-id="Cara Kerja">How It Works</a>
            <?php if ($homeUser === null): ?>
                <a href="login.php?role=courier" data-en="Courier Portal" data-id="Portal Kurir">Courier Portal</a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">
                🇬🇧 EN
            </button>

            <?php if ($homeUser !== null): ?>
                <div class="account-switcher" id="home-account-switcher"
                    data-current-email="<?= $homeUserEmail ?>"
                    data-current-role="<?= $homeUserRole ?>"
                    data-dashboard-url="<?= htmlspecialchars($homeDashboardUrl, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="account-switcher-trigger" id="home-account-toggle" type="button"
                        aria-expanded="false" aria-controls="home-account-menu">
                        <span class="account-switcher-avatar" aria-hidden="true">👤</span>
                        <span class="account-switcher-trigger-copy">
                            <strong><?= $homeUserName ?></strong>
                            <small data-en="Account" data-id="Akun">Account</small>
                        </span>
                        <span class="account-switcher-chevron" aria-hidden="true">⌄</span>
                    </button>

                    <div class="account-switcher-menu" id="home-account-menu" hidden>
                        <div class="account-switcher-current">
                            <strong><?= $homeUserName ?></strong>
                            <span><?= $homeUserEmail ?></span>
                            <small><?= htmlspecialchars($homeUserRoleLabel, ENT_QUOTES, 'UTF-8') ?></small>
                        </div>

                        <p class="account-switcher-heading" data-en="Switch to another account" data-id="Beralih ke akun lain">Switch to another account</p>
                        <div class="account-switcher-list" id="home-saved-account-list"></div>

                        <button class="account-switcher-add" id="home-add-account" type="button">
                            <span class="account-plus" aria-hidden="true">+</span>
                            <span data-en="Add another account" data-id="Tambah akun lain">Add another account</span>
                        </button>

                        <a class="account-switcher-dashboard" href="<?= htmlspecialchars($homeDashboardUrl, ENT_QUOTES, 'UTF-8') ?>"
                            data-en="Open dashboard" data-id="Buka dasbor">Open dashboard</a>
                        <button class="account-switcher-signout" id="home-sign-out" type="button"
                            data-en="Sign out" data-id="Keluar">Sign out</button>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="login-link" data-en="Login" data-id="Masuk">Login</a>
                <a href="register.php" class="btn btn-primary" data-en="Create an Account" data-id="Buat Akun">Create an Account</a>
            <?php endif; ?>
        </div>
    </header>

    <main>

        <!-- Hero Section -->
        <section class="hero" id="home">
            <div class="hero-content">
                <span class="eyebrow"
                    data-en="YOUR PET'S JOURNEY STARTS HERE"
                    data-id="PERJALANAN HEWAN KESAYANGAN ANDA DIMULAI DI SINI">
                    YOUR PET'S JOURNEY STARTS HERE
                </span>

                <h1>
                    <span data-en="Safe Rides for Your" data-id="Antar-Jemput Aman untuk">Safe Rides for Your</span>
                    <span data-en="Beloved Pets." data-id="Hewan Kesayangan Anda.">Beloved Pets.</span>
                </h1>

                <p
                    data-en="Getting your furry friends where they need to be has never been easier. Reliable pet transportation, made simple and convenient."
                    data-id="Mengantar hewan kesayangan Anda ke tempat tujuan kini semakin mudah. Layanan antar-jemput hewan yang praktis, nyaman, dan terpercaya.">
                    Getting your furry friends where they need to be
                    has never been easier. Reliable pet transportation,
                    made simple and convenient.
                </p>

                <div class="hero-actions">
                    <?php if ($homeUser !== null): ?>
                        <a href="<?= htmlspecialchars($homeDashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary"
                            data-en="Open Dashboard" data-id="Buka Dasbor">Open Dashboard</a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-primary"
                            data-en="Create an Account" data-id="Buat Akun">Create an Account</a>
                    <?php endif; ?>

                    <a href="#how-it-works" class="btn btn-outline"
                        data-en="Learn More" data-id="Pelajari Lebih Lanjut">
                        Learn More
                    </a>
                </div>

                <div class="hero-note">
                    <span>✓</span>
                    <span data-en="Convenient booking" data-id="Pemesanan praktis">Convenient booking</span>

                    <span>✓</span>
                    <span data-en="Dedicated pet couriers" data-id="Kurir khusus hewan">Dedicated pet couriers</span>
                </div>
            </div>

            <div class="hero-image">
                <div class="image-placeholder">
                    <span>🐕</span>
                    <p
                        data-en="Your pet's next adventure awaits!"
                        data-id="Petualangan berikutnya bersama hewan kesayangan Anda menanti!">
                        Your pet's next adventure awaits!
                    </p>
                </div>
            </div>
        </section>

        <!-- Services Section -->
        <section class="services section" id="services">
            <div class="section-heading">
                <span class="eyebrow"
                    data-en="WHAT WE OFFER" data-id="LAYANAN KAMI">
                    WHAT WE OFFER
                </span>

                <h2
                    data-en="Transportation Made for Pets"
                    data-id="Layanan Antar-Jemput Khusus Hewan">
                    Transportation Made for Pets
                </h2>

                <p
                    data-en="Whether it's a visit to the vet or a trip to the pet shop, we're here to help."
                    data-id="Baik untuk kunjungan ke dokter hewan maupun perjalanan ke toko hewan, kami siap membantu.">
                    Whether it's a visit to the vet or a trip to the
                    pet shop, we're here to help.
                </p>
            </div>

            <div class="service-grid">

                <article class="service-card">
                    <div class="service-icon">🏥</div>
                    <h3 data-en="Veterinary Visits" data-id="Kunjungan Dokter Hewan">Veterinary Visits</h3>
                    <p
                        data-en="Convenient transportation for your pet's veterinary appointments."
                        data-id="Layanan antar-jemput praktis untuk jadwal pemeriksaan hewan kesayangan Anda.">
                        Convenient transportation for your pet's
                        veterinary appointments.
                    </p>
                </article>

                <article class="service-card">
                    <div class="service-icon">✂️</div>
                    <h3 data-en="Pet Grooming" data-id="Perawatan Hewan">Pet Grooming</h3>
                    <p
                        data-en="Get your furry friend to their grooming appointment with ease."
                        data-id="Antarkan hewan kesayangan Anda ke tempat perawatan dengan mudah.">
                        Get your furry friend to their grooming
                        appointment with ease.
                    </p>
                </article>

                <article class="service-card">
                    <div class="service-icon">🏠</div>
                    <h3 data-en="Pet Daycare" data-id="Penitipan Hewan">Pet Daycare</h3>
                    <p
                        data-en="Reliable rides to pet daycare and boarding facilities."
                        data-id="Layanan antar-jemput terpercaya ke tempat penitipan hewan.">
                        Reliable rides to pet daycare and
                        boarding facilities.
                    </p>
                </article>

            </div>
        </section>

        <!-- How It Works -->
        <section class="how-it-works section" id="how-it-works">
            <div class="section-heading">
                <span class="eyebrow"
                    data-en="SIMPLE AND CONVENIENT"
                    data-id="MUDAH DAN PRAKTIS">
                    SIMPLE AND CONVENIENT
                </span>

                <h2 data-en="How PetRide Works" data-id="Cara Kerja PetRide">
                    How PetRide Works
                </h2>

                <p
                    data-en="Getting your pet where they need to go takes just a few steps."
                    data-id="Mengantar hewan kesayangan Anda hanya membutuhkan beberapa langkah mudah.">
                    Getting your pet where they need to go takes just a few steps.
                </p>
            </div>

            <div class="steps-grid">
                <article class="step-card">
                    <span class="step-number">01</span>
                    <h3 data-en="Choose a Service" data-id="Pilih Layanan">Choose a Service</h3>
                    <p
                        data-en="Select the transportation service your pet needs."
                        data-id="Pilih layanan antar-jemput yang dibutuhkan hewan kesayangan Anda.">
                        Select the transportation service your pet needs.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">02</span>
                    <h3 data-en="Book Your Ride" data-id="Pesan Antar-Jemput">Book Your Ride</h3>
                    <p
                        data-en="Enter your pet's details, pickup location, and destination."
                        data-id="Masukkan informasi hewan, lokasi penjemputan, dan tujuan.">
                        Enter your pet's details, pickup location, and destination.
                    </p>
                </article>

                <article class="step-card">
                    <span class="step-number">03</span>
                    <h3 data-en="Track Your Order" data-id="Lacak Pesanan">Track Your Order</h3>
                    <p
                        data-en="Follow your order's progress until the journey is complete."
                        data-id="Pantau perkembangan pesanan hingga perjalanan selesai.">
                        Follow your order's progress until the journey is complete.
                    </p>
                </article>
            </div>
        </section>

        <!-- Call to Action -->
        <section class="cta-section">
            <h2
                data-en="Ready to Give Your Pet a Better Ride?"
                data-id="Siap Memberikan Perjalanan Terbaik untuk Hewan Kesayangan Anda?">
                Ready to Give Your Pet a Better Ride?
            </h2>

            <p
                data-en="Make your pet's next journey easier with PetRide."
                data-id="Buat perjalanan hewan kesayangan Anda lebih mudah bersama PetRide.">
                Make your pet's next journey easier with PetRide.
            </p>

            <div class="hero-actions hero-actions-secondary">
                <?php if ($homeUser !== null): ?>
                    <a href="<?= htmlspecialchars($homeDashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-light"
                        data-en="Open Your Dashboard" data-id="Buka Dasbor Anda">Open Your Dashboard</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-light"
                        data-en="Create a Customer Account" data-id="Buat Akun Pelanggan">
                        Create a Customer Account
                    </a>
                <?php endif; ?>
                <a href="courier-register.php" class="btn btn-outline"
                    data-en="Become a Courier" data-id="Daftar sebagai Kurir">
                    Become a Courier
                </a>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="footer">
        <a href="#home" class="logo">Pet<span>Ride</span></a>

        <p
            data-en="Making every pet journey easier."
            data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">
            Making every pet journey easier.
        </p>

        <p class="copyright"
            data-en="© 2026 PetRide. All rights reserved."
            data-id="© 2026 PetRide. Hak cipta dilindungi.">
            © 2026 PetRide. All rights reserved.
        </p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <?php if ($homeUser !== null): ?>
        <script src="../../public/js/home.js"></script>
    <?php endif; ?>

</body>
</html>
