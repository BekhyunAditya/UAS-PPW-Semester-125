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
    <link rel="stylesheet" href="../../public/css/dashboard.css">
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
            <a href="login.php?switch=1" class="login-link" data-logout data-switch-account data-en="Switch Account" data-id="Ganti Akun">Switch Account</a>
            <a href="home.php" class="login-link" data-logout data-en="Log Out" data-id="Keluar">Log Out</a>
        </div>
    </header>

    <main class="dashboard-main">
        <section class="dashboard-welcome" id="overview">
            <div>
                <span class="eyebrow" data-en="CUSTOMER DASHBOARD" data-id="DASHBOARD PELANGGAN">CUSTOMER DASHBOARD</span>
                <h1 data-en="Welcome back, Pet Parent!" data-id="Selamat datang kembali, Pemilik Hewan!">Welcome back, Pet Parent!</h1>
                <p data-en="Here's what's happening with your pet's journeys." data-id="Berikut informasi terbaru tentang perjalanan hewan kesayangan Anda.">
                    Here's what's happening with your pet's journeys.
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
                    <strong>4</strong>
                </div>
            </article>
            <article class="dashboard-stat-card">
                <div class="dashboard-stat-icon">🚗</div>
                <div>
                    <span data-en="Active Bookings" data-id="Pesanan Aktif">Active Bookings</span>
                    <strong>3</strong>
                </div>
            </article>
            <article class="dashboard-stat-card">
                <div class="dashboard-stat-icon">✓</div>
                <div>
                    <span data-en="Completed" data-id="Selesai">Completed</span>
                    <strong>1</strong>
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
                </div>
            </div>

            <div class="dashboard-booking-list" id="booking-list">
                <article class="dashboard-booking-card" data-period="active">
                    <div class="dashboard-booking-top">
                        <div class="dashboard-pet-avatar">🐱</div>
                        <div class="dashboard-booking-title">
                            <h3>Mochi</h3>
                            <span data-en="Cat · Veterinary visit" data-id="Kucing · Kunjungan dokter hewan">Cat · Veterinary visit</span>
                        </div>
                        <span class="booking-status status-assigned" data-en="Courier Assigned" data-id="Kurir Ditugaskan">Courier Assigned</span>
                    </div>
                    <div class="dashboard-booking-details">
                        <div><span data-en="Booking ID" data-id="ID Pesanan">Booking ID</span><strong>PR-2026-004</strong></div>
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Dec 12, 2026 · 09:30 AM" data-id="12 Des 2026 · 09.30">Dec 12, 2026 · 09:30 AM</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="Paws Veterinary Clinic" data-id="Klinik Hewan Paws">Paws Veterinary Clinic</strong></div>
                    </div>
                </article>

                <article class="dashboard-booking-card" data-period="active">
                    <div class="dashboard-booking-top">
                        <div class="dashboard-pet-avatar">🐶</div>
                        <div class="dashboard-booking-title">
                            <h3>Bruno</h3>
                            <span data-en="Dog · Pet grooming" data-id="Anjing · Perawatan hewan">Dog · Pet grooming</span>
                        </div>
                        <span class="booking-status status-progress" data-en="In Progress" data-id="Sedang Berjalan">In Progress</span>
                    </div>
                    <div class="dashboard-booking-details">
                        <div><span data-en="Booking ID" data-id="ID Pesanan">Booking ID</span><strong>PR-2026-003</strong></div>
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Dec 11, 2026 · 10:00 AM" data-id="11 Des 2026 · 10.00">Dec 11, 2026 · 10:00 AM</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="Happy Tails Grooming" data-id="Happy Tails Grooming">Happy Tails Grooming</strong></div>
                    </div>
                    <div class="dashboard-booking-actions">
                        <a href="order-details.php" class="dashboard-track-link" data-en="Track Booking →" data-id="Lacak Pesanan →">Track Booking →</a>
                    </div>
                </article>

                <article class="dashboard-booking-card" data-period="active">
                    <div class="dashboard-booking-top">
                        <div class="dashboard-pet-avatar">🐰</div>
                        <div class="dashboard-booking-title">
                            <h3>Luna</h3>
                            <span data-en="Rabbit · Pet daycare" data-id="Kelinci · Penitipan hewan">Rabbit · Pet daycare</span>
                        </div>
                        <span class="booking-status status-progress" data-en="In Progress" data-id="Sedang Berjalan">In Progress</span>
                    </div>
                    <div class="dashboard-booking-details">
                        <div><span data-en="Booking ID" data-id="ID Pesanan">Booking ID</span><strong>PR-2026-002</strong></div>
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Dec 10, 2026 · 02:00 PM" data-id="10 Des 2026 · 14.00">Dec 10, 2026 · 02:00 PM</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="Little Paws Daycare" data-id="Little Paws Daycare">Little Paws Daycare</strong></div>
                    </div>
                </article>

                <article class="dashboard-booking-card" data-period="completed">
                    <div class="dashboard-booking-top">
                        <div class="dashboard-pet-avatar">🐦</div>
                        <div class="dashboard-booking-title">
                            <h3>Kiwi</h3>
                            <span data-en="Bird · Veterinary visit" data-id="Burung · Kunjungan dokter hewan">Bird · Veterinary visit</span>
                        </div>
                        <span class="booking-status status-completed" data-en="Completed" data-id="Selesai">Completed</span>
                    </div>
                    <div class="dashboard-booking-details">
                        <div><span data-en="Booking ID" data-id="ID Pesanan">Booking ID</span><strong>PR-2026-001</strong></div>
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Dec 08, 2026 · 08:30 AM" data-id="08 Des 2026 · 08.30">Dec 08, 2026 · 08:30 AM</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="City Animal Hospital" data-id="City Animal Hospital">City Animal Hospital</strong></div>
                    </div>
                </article>
            </div>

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
    <script src="../../public/js/dashboard.js"></script>
    <script src="../../public/js/session.js"></script>
</body>
</html>
