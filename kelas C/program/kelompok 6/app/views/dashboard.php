<?php
$requiredRole = 'customer';
require_once __DIR__ . '/../includes/auth_guard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetRide | Customer Dashboard</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/dashboard.css?v=20261211-payment1?v=20261211-cancel1">
</head>
<body class="dashboard-page">

    <header class="navbar dashboard-navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>

        <nav class="dashboard-nav-links">
            <a href="#overview" data-en="Overview" data-id="Ringkasan">Overview</a>
            <a href="#my-bookings" data-en="My Bookings" data-id="Pesanan Saya">My Bookings</a>
        </nav>

        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">
                🇬🇧 EN
            </button>
            <a href="booking.php" class="btn btn-primary" data-en="Book a Ride" data-id="Pesan Antar-Jemput">Book a Ride</a>
            <?php require __DIR__ . '/../includes/account_switcher.php'; ?>
        </div>
    </header>

    <main class="dashboard-main">
        <section class="dashboard-welcome" id="overview">
            <div>
                <span class="eyebrow" data-en="CUSTOMER DASHBOARD" data-id="DASHBOARD PELANGGAN">CUSTOMER DASHBOARD</span>
                <h1 data-en="Welcome back, <?= htmlspecialchars((string) ($currentUser['nama'] ?? 'Pet Parent'), ENT_QUOTES, 'UTF-8') ?>!" data-id="Selamat datang kembali, <?= htmlspecialchars((string) ($currentUser['nama'] ?? 'Pemilik Hewan'), ENT_QUOTES, 'UTF-8') ?>!">Welcome back, <?= htmlspecialchars((string) ($currentUser['nama'] ?? 'Pet Parent'), ENT_QUOTES, 'UTF-8') ?>!</h1>
                <p data-en="Here's what's happening with your pet's journeys." data-id="Berikut informasi terbaru tentang perjalanan hewan kesayangan Anda.">
                    Here's what's happening with your pet's journeys.
                </p>
                <p
                    class="dashboard-account-context"
                    id="customer-account-context"
                    data-user-id="<?= (int) ($currentUser['id_user'] ?? 0) ?>"
                    data-user-email="<?= htmlspecialchars((string) ($currentUser['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                >
                    Signed in as <strong><?= htmlspecialchars((string) ($currentUser['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                    · Account #<?= (int) ($currentUser['id_user'] ?? 0) ?>
                </p>
            </div>
            <a href="booking.php" class="btn btn-primary dashboard-welcome-button"
                data-en="+ Book a New Ride" data-id="+ Pesan Antar-Jemput Baru">+ Book a New Ride</a>
        </section>

        <section class="dashboard-stats" aria-label="Booking overview">
            <article class="dashboard-stat-card">
                <div class="dashboard-stat-icon">📋</div>
                <div>
                    <span data-en="Total Bookings" data-id="Total Pesanan">Total Bookings</span>
                    <strong id="customer-total-bookings">0</strong>
                </div>
            </article>
            <article class="dashboard-stat-card">
                <div class="dashboard-stat-icon">🚗</div>
                <div>
                    <span data-en="Active Bookings" data-id="Pesanan Aktif">Active Bookings</span>
                    <strong id="customer-active-bookings">0</strong>
                </div>
            </article>
            <article class="dashboard-stat-card">
                <div class="dashboard-stat-icon">✓</div>
                <div>
                    <span data-en="Completed" data-id="Selesai">Completed</span>
                    <strong id="customer-completed-bookings">0</strong>
                </div>
            </article>
        </section>

        <section class="dashboard-bookings-section" id="my-bookings">
            <div class="dashboard-section-heading">
                <div>
                    <span class="eyebrow" data-en="YOUR ACTIVITY" data-id="AKTIVITAS ANDA">YOUR ACTIVITY</span>
                    <h2 data-en="My Bookings" data-id="Pesanan Saya">My Bookings</h2>
                    <p data-en="Keep track of your pet's scheduled and previous rides." data-id="Pantau jadwal antar-jemput dan riwayat perjalanan hewan Anda.">
                        Keep track of your pet's scheduled and previous rides.
                    </p>
                </div>
                <div class="booking-filters" role="group" aria-label="Filter bookings">
                    <button type="button" class="booking-filter active" data-filter="all"
                        data-en="All" data-id="Semua" aria-pressed="true">All</button>
                    <button type="button" class="booking-filter" data-filter="active"
                        data-en="Active" data-id="Aktif" aria-pressed="false">Active</button>
                    <button type="button" class="booking-filter" data-filter="completed"
                        data-en="Completed" data-id="Selesai" aria-pressed="false">Completed</button>
                    <button type="button" class="booking-filter" data-filter="cancelled"
                        data-en="Cancelled" data-id="Dibatalkan" aria-pressed="false">Cancelled</button>
                </div>
            </div>

            <p id="booking-notice" class="dashboard-booking-notice" role="status" hidden></p>
            <p class="dashboard-demo-note"
                data-en="Class project demo: payment records are simulated. No actual money is charged or transferred."
                data-id="Demo tugas kuliah: pembayaran hanya simulasi. Tidak ada uang sungguhan yang ditagihkan atau ditransfer.">
                Class project demo: payment records are simulated. No actual money is charged or transferred.
            </p>
            <p id="bookings-loading" class="dashboard-empty-state"
                data-en="Loading your bookings..."
                data-id="Memuat pesanan Anda...">Loading your bookings...</p>
            <p id="bookings-error" class="dashboard-empty-state" role="alert" hidden></p>
            <div class="dashboard-booking-list" id="booking-list"></div>

            <p class="dashboard-empty-state" id="empty-bookings" hidden
                data-en="There are no bookings in this category yet."
                data-id="Belum ada pesanan dalam kategori ini.">
                There are no bookings in this category yet.
            </p>
        </section>

        <section class="dashboard-help">
            <div class="dashboard-help-icon">💙</div>
            <div>
                <h2 data-en="Need a ride for another pet?" data-id="Butuh antar-jemput untuk hewan lainnya?">Need a ride for another pet?</h2>
                <p data-en="Arrange their next journey with just a few details." data-id="Atur perjalanan berikutnya hanya dengan beberapa detail.">
                    Arrange their next journey with just a few details.
                </p>
            </div>
            <a href="booking.php" class="btn btn-primary" data-en="Book a Ride" data-id="Pesan Antar-Jemput">Book a Ride</a>
        </section>
    </main>

    <footer class="footer dashboard-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">
            Making every pet journey easier.
        </p>
        <p class="copyright" data-en="© 2026 PetRide. All rights reserved." data-id="© 2026 PetRide. Hak cipta dilindungi.">
            © 2026 PetRide. All rights reserved.
        </p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/account-switcher.js?v=20261213-password-switch1"></script>
    <script src="../../public/js/dashboard.js?v=20261211-payment2"></script>
    <script src="../../public/js/session.js"></script>
</body>
</html>
