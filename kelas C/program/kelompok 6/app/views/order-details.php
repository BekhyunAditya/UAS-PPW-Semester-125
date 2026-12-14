<?php
$requiredRole = 'customer';
require_once __DIR__ . '/../includes/auth_guard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetRide | Order Details</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/tracking.css">
</head>
<body class="tracking-page">
    <header class="navbar tracking-navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">🇬🇧 EN</button>
            <a href="dashboard.php" class="login-link" data-en="My Dashboard" data-id="Dashboard Saya">My Dashboard</a>
        </div>
    </header>

    <main class="tracking-main">
        <div class="tracking-page-heading">
            <div>
                <span class="eyebrow" data-en="YOUR PET'S JOURNEY" data-id="PERJALANAN HEWAN ANDA">YOUR PET'S JOURNEY</span>
                <h1 data-en="Booking Details" data-id="Detail Pesanan">Booking Details</h1>
                <p data-en="View the latest information saved for your booking." data-id="Lihat informasi terbaru yang tersimpan untuk pesanan Anda.">View the latest information saved for your booking.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline" data-en="← Back to Dashboard" data-id="← Kembali ke Dashboard">← Back to Dashboard</a>
        </div>

        <p id="tracking-loading" role="status">Loading your booking…</p>
        <p id="tracking-error" role="alert" hidden></p>

        <div id="tracking-content" hidden>
            <section class="tracking-overview">
                <div class="tracking-pet-icon" id="tracking-pet-icon">🐾</div>
                <div class="tracking-pet-info">
                    <span>BOOKING ID</span>
                    <strong id="tracking-order-id"></strong>
                    <h2 id="tracking-pet-name"></h2>
                    <p id="tracking-pet-service"></p>
                </div>
                <div class="tracking-current-status">
                    <span class="tracking-status-pill" id="tracking-status"></span>
                    <span>Current Status</span>
                </div>
            </section>

            <section class="tracking-content-grid">
                <div class="tracking-primary-column">
                    <section class="tracking-card">
                        <div class="tracking-card-heading">
                            <div><h2>Journey Progress</h2><p id="tracking-progress-description"></p></div>
                        </div>
                        <ol class="tracking-timeline" id="tracking-timeline"></ol>
                    </section>

                    <section class="tracking-card">
                        <div class="tracking-card-heading"><div><h2>Trip Information</h2><p>Pickup and destination details for this booking.</p></div></div>
                        <div class="tracking-route">
                            <div class="tracking-route-point"><span class="tracking-route-marker pickup"></span><div><span>PICKUP ADDRESS</span><strong id="tracking-pickup"></strong></div></div>
                            <div class="tracking-route-line"></div>
                            <div class="tracking-route-point"><span class="tracking-route-marker destination"></span><div><span>DESTINATION</span><strong id="tracking-destination"></strong></div></div>
                        </div>
                        <div class="tracking-trip-meta">
                            <div><span>Scheduled Pickup</span><strong id="tracking-schedule"></strong></div>
                            <div><span>Service</span><strong id="tracking-service"></strong></div>
                            <div><span>Service Price</span><strong id="tracking-price"></strong></div>
                        </div>
                        <div class="tracking-trip-meta"><div><span>Additional Notes</span><strong id="tracking-notes"></strong></div></div>
                    </section>
                </div>

                <aside class="tracking-side-column">
                    <section class="tracking-card courier-contact-card">
                        <h2>Your Courier</h2>
                        <div class="tracking-courier-profile"><div class="tracking-courier-avatar">🚗</div><div><strong id="tracking-courier"></strong><span>PetRide Courier</span></div></div>
                        <p class="tracking-contact-note" id="tracking-courier-note"></p>
                    </section>
                </aside>
            </section>
        </div>
    </main>

    <footer class="footer tracking-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">Making every pet journey easier.</p>
        <p class="copyright">© 2026 PetRide. All rights reserved.</p>
    </footer>
    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/order-details.js?v=20261211-details2"></script>
</body>
</html>
