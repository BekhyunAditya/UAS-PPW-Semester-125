<?php
$requiredRole = 'courier';
require_once __DIR__ . '/../includes/auth_guard.php';
$courierDisplayName = htmlspecialchars((string) ($currentUser['nama'] ?? 'Courier'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetRide | Courier Dashboard</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/courier.css?v=20261211-live2">
</head>
<body class="courier-page">

    <header class="navbar courier-navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>

        <nav class="courier-nav-links">
            <a href="#overview" data-en="Overview" data-id="Ringkasan">Overview</a>
            <a href="#assigned-tasks" data-en="My Tasks" data-id="Tugas Saya">My Tasks</a>
        </nav>

        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">🇬🇧 EN</button>
            <?php require __DIR__ . '/../includes/account_switcher.php'; ?>
        </div>
    </header>

    <main class="courier-main">
        <section class="courier-welcome" id="overview">
            <div>
                <span class="eyebrow" data-en="COURIER WORKSPACE" data-id="RUANG KERJA KURIR">COURIER WORKSPACE</span>
                <h1><?= $courierDisplayName ?></h1>
                <p data-en="Here are your assigned pet journeys for today." data-id="Berikut daftar perjalanan hewan yang ditugaskan kepada Anda hari ini.">
                    Here are your assigned pet journeys for today.
                </p>
            </div>
            <div class="courier-availability-panel">
                <label for="courier-availability" data-en="Availability" data-id="Ketersediaan">Availability</label>
                <select id="courier-availability" disabled>
                    <option value="available" data-en="Available" data-id="Tersedia">Available</option>
                    <option value="unavailable" data-en="Unavailable" data-id="Tidak Tersedia">Unavailable</option>
                    <option value="busy" disabled data-en="Busy (automatic)" data-id="Sibuk (otomatis)">Busy (automatic)</option>
                </select>
                <p id="courier-availability-message" role="status" aria-live="polite"
                    data-en="Loading your courier profile..."
                    data-id="Memuat profil kurir Anda...">Loading your courier profile...</p>
            </div>
        </section>

        <section class="courier-stats" aria-label="Task summary">
            <article class="courier-stat-card">
                <div class="courier-stat-icon">📋</div>
                <div><span data-en="Assigned Tasks" data-id="Tugas Ditugaskan">Assigned Tasks</span><strong id="assigned-count">0</strong></div>
            </article>
            <article class="courier-stat-card">
                <div class="courier-stat-icon">🚗</div>
                <div><span data-en="In Progress" data-id="Sedang Berjalan">In Progress</span><strong id="progress-count">0</strong></div>
            </article>
            <article class="courier-stat-card">
                <div class="courier-stat-icon">✓</div>
                <div><span data-en="Completed" data-id="Selesai">Completed</span><strong id="completed-count">0</strong></div>
            </article>
        </section>

        <section class="courier-tasks-section" id="assigned-tasks">
            <div class="courier-section-heading">
                <div>
                    <span class="eyebrow" data-en="YOUR ROUTE LIST" data-id="DAFTAR PERJALANAN ANDA">YOUR ROUTE LIST</span>
                    <h2 data-en="My Assigned Tasks" data-id="Tugas Saya">My Assigned Tasks</h2>
                    <p data-en="Review each trip and update its progress as you go." data-id="Periksa setiap perjalanan dan perbarui statusnya selama bertugas.">
                        Review each trip and update its progress as you go.
                    </p>
                </div>
                <div class="courier-filters" role="group" aria-label="Filter tasks">
                    <button type="button" class="courier-filter active" data-filter="all" data-en="All" data-id="Semua" aria-pressed="true">All</button>
                    <button type="button" class="courier-filter" data-filter="assigned" data-en="Assigned" data-id="Ditugaskan" aria-pressed="false">Assigned</button>
                    <button type="button" class="courier-filter" data-filter="in-progress" data-en="In Progress" data-id="Berjalan" aria-pressed="false">In Progress</button>
                    <button type="button" class="courier-filter" data-filter="completed" data-en="Completed" data-id="Selesai" aria-pressed="false">Completed</button>
                    <button type="button" class="courier-filter" data-filter="cancelled" data-en="Cancelled" data-id="Dibatalkan" aria-pressed="false">Cancelled</button>
                </div>
            </div>

            <p class="courier-empty-state" id="courier-tasks-loading">Loading your assigned tasks...</p>
            <p class="courier-empty-state" id="courier-tasks-error" role="alert" hidden></p>
            <div class="courier-task-list" id="courier-task-list"></div>

            <p class="courier-empty-state" id="courier-empty-state" hidden
                data-en="There are no tasks in this category."
                data-id="Tidak ada tugas dalam kategori ini.">There are no tasks in this category.</p>
            <p class="courier-demo-note" data-en="Your assigned tasks and delivery progress are saved to your account." data-id="Tugas yang ditugaskan dan progres pengantaran tersimpan di akun Anda.">
                Your assigned tasks and delivery progress are saved to your account.
            </p>
        </section>
    </main>

    <footer class="footer courier-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">Making every pet journey easier.</p>
        <p class="copyright" data-en="© 2026 PetRide. All rights reserved." data-id="© 2026 PetRide. Hak cipta dilindungi.">© 2026 PetRide. All rights reserved.</p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/account-switcher.js?v=20261213-password-switch1"></script>
    <script src="../../public/js/courier.js?v=20261211-live3"></script>
    <script src="../../public/js/session.js"></script>
</body>
</html>
