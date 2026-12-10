<?php
$requiredRole = 'customer';
require_once __DIR__ . '/../includes/auth_guard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetRide | Order Tracking</title>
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
                <h1 data-en="Track Your Booking" data-id="Lacak Pesanan Anda">Track Your Booking</h1>
                <p data-en="Follow the progress of your pet's ride." data-id="Pantau perkembangan perjalanan hewan kesayangan Anda.">Follow the progress of your pet's ride.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline" data-en="← Back to Dashboard" data-id="← Kembali ke Dashboard">← Back to Dashboard</a>
        </div>

        <section class="tracking-overview">
            <div class="tracking-pet-icon">🐶</div>
            <div class="tracking-pet-info">
                <span data-en="BOOKING ID" data-id="ID PESANAN">BOOKING ID</span>
                <strong class="tracking-order-id">PR-2026-003</strong>
                <h2>Bruno</h2>
                <p data-en="Dog · Pet grooming" data-id="Anjing · Perawatan hewan">Dog · Pet grooming</p>
            </div>
            <div class="tracking-current-status">
                <span class="tracking-status-pill" data-en="Pet Picked Up" data-id="Hewan Dijemput">Pet Picked Up</span>
                <span data-en="Current Status" data-id="Status Saat Ini">Current Status</span>
            </div>
        </section>

        <section class="tracking-content-grid">
            <div class="tracking-primary-column">
                <section class="tracking-card">
                    <div class="tracking-card-heading">
                        <div>
                            <h2 data-en="Journey Progress" data-id="Progres Perjalanan">Journey Progress</h2>
                            <p data-en="Your courier is taking Bruno to the destination." data-id="Kurir sedang mengantarkan Bruno ke tempat tujuan.">
                                Your courier is taking Bruno to the destination.
                            </p>
                        </div>
                        <span class="tracking-live-label"><span></span><span data-en="In progress" data-id="Sedang berjalan">In progress</span></span>
                    </div>

                    <ol class="tracking-timeline">
                        <li class="timeline-step completed">
                            <span class="timeline-marker">✓</span>
                            <div><strong data-en="Booking Confirmed" data-id="Pesanan Dikonfirmasi">Booking Confirmed</strong><p data-en="Your booking has been received." data-id="Pesanan Anda telah diterima.">Your booking has been received.</p><time>Dec 11, 2026 · 08:45 AM</time></div>
                        </li>
                        <li class="timeline-step completed">
                            <span class="timeline-marker">✓</span>
                            <div><strong data-en="Courier Assigned" data-id="Kurir Ditugaskan">Courier Assigned</strong><p data-en="Rendi has accepted this trip." data-id="Rendi telah menerima perjalanan ini.">Rendi has accepted this trip.</p><time>Dec 11, 2026 · 09:00 AM</time></div>
                        </li>
                        <li class="timeline-step current">
                            <span class="timeline-marker">3</span>
                            <div><strong data-en="Pet Picked Up" data-id="Hewan Telah Dijemput">Pet Picked Up</strong><p data-en="Bruno is safely with the courier." data-id="Bruno telah bersama kurir dengan aman.">Bruno is safely with the courier.</p><time>Dec 11, 2026 · 10:05 AM</time></div>
                        </li>
                        <li class="timeline-step upcoming">
                            <span class="timeline-marker">4</span>
                            <div><strong data-en="On the Way to Destination" data-id="Dalam Perjalanan ke Tujuan">On the Way to Destination</strong><p data-en="The courier is on the way to Happy Tails Grooming." data-id="Kurir sedang menuju Happy Tails Grooming.">The courier is on the way to Happy Tails Grooming.</p><span class="timeline-current-note" data-en="Current step" data-id="Tahap saat ini">Current step</span></div>
                        </li>
                        <li class="timeline-step upcoming">
                            <span class="timeline-marker">5</span>
                            <div><strong data-en="Delivered" data-id="Telah Diantar">Delivered</strong><p data-en="You will see an update here once Bruno arrives." data-id="Pembaruan akan muncul di sini setelah Bruno tiba.">You will see an update here once Bruno arrives.</p></div>
                        </li>
                    </ol>
                    <p class="tracking-demo-note" data-en="This is a sample tracking timeline for the frontend demonstration." data-id="Ini adalah contoh lini masa pelacakan untuk demonstrasi frontend.">
                        This is a sample tracking timeline for the frontend demonstration.
                    </p>
                </section>

                <section class="tracking-card">
                    <div class="tracking-card-heading">
                        <div>
                            <h2 data-en="Trip Information" data-id="Informasi Perjalanan">Trip Information</h2>
                            <p data-en="Pickup and destination details for this booking." data-id="Detail lokasi penjemputan dan tujuan pesanan ini.">
                                Pickup and destination details for this booking.
                            </p>
                        </div>
                    </div>
                    <div class="tracking-route">
                        <div class="tracking-route-point">
                            <span class="tracking-route-marker pickup"></span>
                            <div><span data-en="PICKUP ADDRESS" data-id="ALAMAT PENJEMPUTAN">PICKUP ADDRESS</span><strong>Jl. Kenanga No. 8, Jakarta</strong></div>
                        </div>
                        <div class="tracking-route-line"></div>
                        <div class="tracking-route-point">
                            <span class="tracking-route-marker destination"></span>
                            <div><span data-en="DESTINATION" data-id="TUJUAN">DESTINATION</span><strong>Happy Tails Grooming</strong><p>Jl. Sudirman No. 21, Jakarta</p></div>
                        </div>
                    </div>
                    <div class="tracking-trip-meta">
                        <div><span data-en="Scheduled Pickup" data-id="Jadwal Penjemputan">Scheduled Pickup</span><strong>Dec 11, 2026 · 10:00 AM</strong></div>
                        <div><span data-en="Service" data-id="Layanan">Service</span><strong data-en="Pet grooming" data-id="Perawatan hewan">Pet grooming</strong></div>
                    </div>
                </section>
            </div>

            <aside class="tracking-side-column">
                <section class="tracking-card courier-contact-card">
                    <h2 data-en="Your Courier" data-id="Kurir Anda">Your Courier</h2>
                    <div class="tracking-courier-profile">
                        <div class="tracking-courier-avatar">👨🏻‍🦱</div>
                        <div><strong>Rendi</strong><span data-en="PetRide Courier · CR-002" data-id="Kurir PetRide · CR-002">PetRide Courier · CR-002</span></div>
                    </div>
                    <div class="tracking-contact-row">
                        <span data-en="Phone Number" data-id="Nomor Telepon">Phone Number</span>
                        <strong>0813-7770-0202</strong>
                    </div>
                    <p class="tracking-contact-note" data-en="Contact details shown here are demonstration data." data-id="Informasi kontak yang ditampilkan merupakan data demonstrasi.">
                        Contact details shown here are demonstration data.
                    </p>
                </section>

                <section class="tracking-card">
                    <h2 data-en="Pet Information" data-id="Informasi Hewan">Pet Information</h2>
                    <div class="tracking-info-row"><span data-en="Pet Name" data-id="Nama Hewan">Pet Name</span><strong>Bruno</strong></div>
                    <div class="tracking-info-row"><span data-en="Pet Type" data-id="Jenis Hewan">Pet Type</span><strong data-en="Dog" data-id="Anjing">Dog</strong></div>
                    <div class="tracking-info-row"><span data-en="Special Notes" data-id="Catatan Khusus">Special Notes</span><strong data-en="Blue collar. Keep water available during the trip." data-id="Kalung biru. Sediakan air minum selama perjalanan.">Blue collar. Keep water available during the trip.</strong></div>
                </section>

                <section class="tracking-card">
                    <h2 data-en="Payment Summary" data-id="Ringkasan Pembayaran">Payment Summary</h2>
                    <div class="tracking-info-row"><span data-en="Payment ID" data-id="ID Pembayaran">Payment ID</span><strong>PAY-005</strong></div>
                    <div class="tracking-info-row"><span data-en="Payment Method" data-id="Metode Pembayaran">Payment Method</span><strong data-en="Bank Transfer" data-id="Transfer Bank">Bank Transfer</strong></div>
                    <div class="tracking-payment-total"><span data-en="Total Paid" data-id="Total Dibayar">Total Paid</span><strong>Rp125.000</strong></div>
                    <span class="tracking-paid-badge" data-en="Paid" data-id="Lunas">Paid</span>
                </section>
            </aside>
        </section>
    </main>

    <footer class="footer tracking-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">Making every pet journey easier.</p>
        <p class="copyright" data-en="© 2026 PetRide. All rights reserved." data-id="© 2026 PetRide. Hak cipta dilindungi.">© 2026 PetRide. All rights reserved.</p>
    </footer>

    <script src="../../public/js/language.js"></script>
</body>
</html>
