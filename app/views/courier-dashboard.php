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
    <link rel="stylesheet" href="../../public/css/courier.css">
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
            <a href="login.php?switch=1" class="login-link" data-logout data-switch-account data-en="Switch Account" data-id="Ganti Akun">Switch Account</a>
            <a href="home.php" class="login-link" data-logout data-en="Log Out" data-id="Keluar">Log Out</a>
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
                    <option value="unavailable" data-en="Unavailable" data-id="Tidak Tersedia">Unavailable</option>
                    <option value="available" data-en="Available" data-id="Tersedia">Available</option>
                    <option value="busy" data-en="Busy" data-id="Sibuk">Busy</option>
                </select>
                <p id="courier-availability-message" role="status" aria-live="polite"
                    data-en="Loading your courier profile..."
                    data-id="Memuat profil kurir Anda...">Loading your courier profile...</p>
            </div>
        </section>

        <section class="courier-stats" aria-label="Task summary">
            <article class="courier-stat-card">
                <div class="courier-stat-icon">📋</div>
                <div><span data-en="Assigned Tasks" data-id="Tugas Ditugaskan">Assigned Tasks</span><strong id="assigned-count">1</strong></div>
            </article>
            <article class="courier-stat-card">
                <div class="courier-stat-icon">🚗</div>
                <div><span data-en="In Progress" data-id="Sedang Berjalan">In Progress</span><strong id="progress-count">1</strong></div>
            </article>
            <article class="courier-stat-card">
                <div class="courier-stat-icon">✓</div>
                <div><span data-en="Completed Today" data-id="Selesai Hari Ini">Completed Today</span><strong id="completed-count">1</strong></div>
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
                </div>
            </div>

            <div class="courier-task-list" id="courier-task-list">
                <article class="courier-task-card" data-task data-status="assigned" data-step="0">
                    <div class="courier-task-header">
                        <div class="courier-pet-avatar">🐱</div>
                        <div class="courier-task-name">
                            <h3>Mochi <span class="courier-task-id">PR-2026-004</span></h3>
                            <p data-en="Cat · Veterinary visit" data-id="Kucing · Kunjungan dokter hewan">Cat · Veterinary visit</p>
                        </div>
                        <span class="courier-task-status status-assigned" data-en="Assigned" data-id="Ditugaskan">Assigned</span>
                    </div>

                    <div class="courier-route">
                        <div class="route-point">
                            <span class="route-marker pickup-marker"></span>
                            <div><span data-en="PICKUP" data-id="JEMPUT">PICKUP</span><strong data-en="Jl. Melati No. 12, Jakarta" data-id="Jl. Melati No. 12, Jakarta">Jl. Melati No. 12, Jakarta</strong></div>
                        </div>
                        <div class="route-line"></div>
                        <div class="route-point">
                            <span class="route-marker destination-marker"></span>
                            <div><span data-en="DESTINATION" data-id="TUJUAN">DESTINATION</span><strong data-en="Paws Veterinary Clinic" data-id="Klinik Hewan Paws">Paws Veterinary Clinic</strong></div>
                        </div>
                    </div>

                    <div class="courier-task-meta">
                        <span>🕘 <strong data-en="Dec 12, 2026 · 09:30 AM" data-id="12 Des 2026 · 09.30">Today, 09:30 AM</strong></span>
                        <span>👤 <strong data-en="Customer: Nadia" data-id="Pelanggan: Nadia">Customer: Nadia</strong></span>
                    </div>

                    <div class="courier-task-actions">
                        <button type="button" class="courier-detail-toggle" aria-expanded="false" data-en="View Details" data-id="Lihat Detail">View Details</button>
                        <button type="button" class="btn btn-primary courier-next-step" data-en="Start Pickup" data-id="Mulai Penjemputan">Start Pickup</button>
                    </div>

                    <div class="courier-task-details" hidden>
                        <div><span data-en="Customer Phone" data-id="Telepon Pelanggan">Customer Phone</span><strong>0812-5550-0101</strong></div>
                        <div><span data-en="Pet Notes" data-id="Catatan Hewan">Pet Notes</span><strong data-en="Mochi is shy. Please approach calmly and keep the carrier secure." data-id="Mochi pemalu. Mohon dekati dengan tenang dan pastikan kandangnya aman.">Mochi is shy. Please approach calmly and keep the carrier secure.</strong></div>
                    </div>
                </article>

                <article class="courier-task-card" data-task data-status="in-progress" data-step="2">
                    <div class="courier-task-header">
                        <div class="courier-pet-avatar">🐶</div>
                        <div class="courier-task-name">
                            <h3>Bruno <span class="courier-task-id">PR-2026-003</span></h3>
                            <p data-en="Dog · Pet grooming" data-id="Anjing · Perawatan hewan">Dog · Pet grooming</p>
                        </div>
                        <span class="courier-task-status status-progress" data-en="Pet Picked Up" data-id="Hewan Dijemput">Pet Picked Up</span>
                    </div>

                    <div class="courier-route">
                        <div class="route-point">
                            <span class="route-marker pickup-marker"></span>
                            <div><span data-en="PICKUP" data-id="JEMPUT">PICKUP</span><strong data-en="Jl. Kenanga No. 8, Jakarta" data-id="Jl. Kenanga No. 8, Jakarta">Jl. Kenanga No. 8, Jakarta</strong></div>
                        </div>
                        <div class="route-line"></div>
                        <div class="route-point">
                            <span class="route-marker destination-marker"></span>
                            <div><span data-en="DESTINATION" data-id="TUJUAN">DESTINATION</span><strong data-en="Happy Tails Grooming" data-id="Happy Tails Grooming">Happy Tails Grooming</strong></div>
                        </div>
                    </div>

                    <div class="courier-task-meta">
                        <span>🕙 <strong data-en="Dec 11, 2026 · 10:00 AM" data-id="11 Des 2026 · 10.00">Today, 10:00 AM</strong></span>
                        <span>👤 <strong data-en="Customer: Dimas" data-id="Pelanggan: Dimas">Customer: Dimas</strong></span>
                    </div>

                    <div class="courier-task-actions">
                        <button type="button" class="courier-detail-toggle" aria-expanded="false" data-en="View Details" data-id="Lihat Detail">View Details</button>
                        <button type="button" class="btn btn-primary courier-next-step" data-en="Start Delivery" data-id="Mulai Pengantaran">Start Delivery</button>
                    </div>

                    <div class="courier-task-details" hidden>
                        <div><span data-en="Customer Phone" data-id="Telepon Pelanggan">Customer Phone</span><strong>0813-7770-0202</strong></div>
                        <div><span data-en="Pet Notes" data-id="Catatan Hewan">Pet Notes</span><strong data-en="Bruno has a blue collar. Keep water available during the trip." data-id="Bruno memakai kalung biru. Sediakan air minum selama perjalanan.">Bruno has a blue collar. Keep water available during the trip.</strong></div>
                    </div>
                </article>

                <article class="courier-task-card" data-task data-status="completed" data-step="4">
                    <div class="courier-task-header">
                        <div class="courier-pet-avatar">🐦</div>
                        <div class="courier-task-name">
                            <h3>Kiwi <span class="courier-task-id">PR-2026-001</span></h3>
                            <p data-en="Bird · Veterinary visit" data-id="Kelinci · Penitipan hewan">Rabbit · Pet daycare</p>
                        </div>
                        <span class="courier-task-status status-completed" data-en="Delivered" data-id="Telah Diantar">Delivered</span>
                    </div>

                    <div class="courier-route">
                        <div class="route-point">
                            <span class="route-marker pickup-marker"></span>
                            <div><span data-en="PICKUP" data-id="JEMPUT">PICKUP</span><strong data-en="Jl. Mawar No. 5, Jakarta" data-id="Jl. Mawar No. 5, Jakarta">Jl. Mawar No. 5, Jakarta</strong></div>
                        </div>
                        <div class="route-line"></div>
                        <div class="route-point">
                            <span class="route-marker destination-marker"></span>
                            <div><span data-en="DESTINATION" data-id="TUJUAN">DESTINATION</span><strong data-en="City Animal Hospital" data-id="Little Paws Daycare">Little Paws Daycare</strong></div>
                        </div>
                    </div>

                    <div class="courier-task-meta">
                        <span>🕑 <strong data-en="Dec 08, 2026 · 08:30 AM" data-id="08 Des 2026 · 08.30">Today, 08:00 AM</strong></span>
                        <span>👤 <strong data-en="Customer: Raka" data-id="Pelanggan: Raka">Customer: Raka</strong></span>
                    </div>

                    <div class="courier-task-actions">
                        <button type="button" class="courier-detail-toggle" aria-expanded="false" data-en="View Details" data-id="Lihat Detail">View Details</button>
                        <button type="button" class="courier-completed-button" disabled data-en="Task Completed" data-id="Tugas Selesai">Task Completed</button>
                    </div>

                    <div class="courier-task-details" hidden>
                        <div><span data-en="Customer Phone" data-id="Telepon Pelanggan">Customer Phone</span><strong>0812-4440-0303</strong></div>
                        <div><span data-en="Delivery Notes" data-id="Catatan Pengantaran">Delivery Notes</span><strong data-en="Kiwi was handed over safely to the clinic staff." data-id="Kiwi telah diserahkan dengan aman kepada staf klinik.">Luna was handed over safely to the daycare staff.</strong></div>
                    </div>
                </article>
            </div>

            <p class="courier-empty-state" id="courier-empty-state" hidden
                data-en="There are no tasks in this category."
                data-id="Tidak ada tugas dalam kategori ini.">There are no tasks in this category.</p>
            <p class="courier-demo-note" data-en="Demo dashboard: task updates are temporary and will reset when the page is refreshed." data-id="Dashboard demo: pembaruan tugas hanya sementara dan akan kembali seperti semula saat halaman dimuat ulang.">
                Demo dashboard: task updates are temporary and will reset when the page is refreshed.
            </p>
        </section>
    </main>

    <footer class="footer courier-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">Making every pet journey easier.</p>
        <p class="copyright" data-en="© 2026 PetRide. All rights reserved." data-id="© 2026 PetRide. Hak cipta dilindungi.">© 2026 PetRide. All rights reserved.</p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/courier.js"></script>
    <script src="../../public/js/session.js"></script>
</body>
</html>
