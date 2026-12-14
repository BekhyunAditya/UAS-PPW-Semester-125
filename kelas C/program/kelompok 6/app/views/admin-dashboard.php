<?php
$requiredRole = 'admin';
require_once __DIR__ . '/../includes/auth_guard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetRide | Admin Dashboard</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/admin.css?v=20261211-customers1">
</head>
<body class="admin-page">

    <header class="navbar admin-navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <nav class="admin-nav-links">
            <a href="#overview" data-en="Overview" data-id="Ringkasan">Overview</a>
            <a href="#orders" data-en="Orders" data-id="Pesanan">Orders</a>
            <a href="#couriers" data-en="Couriers" data-id="Kurir">Couriers</a>
            <a href="#customers" data-en="Customers" data-id="Pelanggan">Customers</a>
            <a href="#payments" data-en="Payments" data-id="Pembayaran">Payments</a>
        </nav>
        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">🇬🇧 EN</button>
            <?php require __DIR__ . '/../includes/account_switcher.php'; ?>
        </div>
    </header>

    <main class="admin-main">
        <section class="admin-welcome" id="overview">
            <div>
                <span class="eyebrow" data-en="ADMINISTRATION" data-id="ADMINISTRASI">ADMINISTRATION</span>
                <h1 data-en="Operations Overview" data-id="Ringkasan Operasional">Operations Overview</h1>
                <p data-en="Monitor PetRide bookings, couriers, customers and payments." data-id="Pantau pesanan, kurir, pelanggan, dan pembayaran PetRide.">
                    Monitor PetRide bookings, couriers, customers and payments.
                </p>
            </div>
            <div class="admin-welcome-actions">
                <a href="admin-database.php" class="btn btn-primary admin-database-button"
                    data-en="View Database" data-id="Lihat Database">View Database</a>
                <span class="admin-demo-badge" data-en="Live Order Controls" data-id="Kontrol Pesanan Aktif">Live Order Controls</span>
            </div>
        </section>

        <section class="admin-stats" aria-label="System overview">
            <article class="admin-stat-card">
                <div class="admin-stat-icon">📦</div>
                <div><span data-en="Total Orders" data-id="Total Pesanan">Total Orders</span><strong id="admin-total-orders">0</strong></div>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-icon">⏳</div>
                <div><span data-en="Pending Orders" data-id="Pesanan Menunggu">Pending Orders</span><strong id="admin-pending-orders">0</strong></div>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-icon">🚗</div>
                <div><span data-en="Active Trips" data-id="Perjalanan Aktif">Active Trips</span><strong id="admin-active-orders">0</strong></div>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-icon">💳</div>
                <div><span data-en="Payments Pending" data-id="Pembayaran Menunggu">Payments Pending</span><strong id="admin-pending-payments">0</strong></div>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-icon">👥</div>
                <div><span data-en="Total Customers" data-id="Total Pelanggan">Total Customers</span><strong id="admin-total-customers">0</strong></div>
            </article>
        </section>

        <section class="admin-section" id="orders">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow" data-en="BOOKING MANAGEMENT" data-id="MANAJEMEN PESANAN">BOOKING MANAGEMENT</span>
                    <h2 data-en="Recent Orders" data-id="Pesanan Terbaru">Recent Orders</h2>
                    <p data-en="Review live bookings and cancel an unfinished order when necessary." data-id="Tinjau pesanan aktual dan batalkan pesanan yang belum selesai bila diperlukan.">
                        Review live bookings, assign available couriers, and manage delivery cancellations.
                    </p>
                </div>
                <div class="admin-filters" role="group" aria-label="Filter orders">
                    <button type="button" class="admin-filter active" data-filter="all" data-en="All" data-id="Semua" aria-pressed="true">All</button>
                    <button type="button" class="admin-filter" data-filter="pending" data-en="Pending" data-id="Menunggu" aria-pressed="false">Pending</button>
                    <button type="button" class="admin-filter" data-filter="active" data-en="Active" data-id="Aktif" aria-pressed="false">Active</button>
                    <button type="button" class="admin-filter" data-filter="completed" data-en="Completed" data-id="Selesai" aria-pressed="false">Completed</button>
                    <button type="button" class="admin-filter" data-filter="cancelled" data-en="Cancelled" data-id="Dibatalkan" aria-pressed="false">Cancelled</button>
                </div>
            </div>

            <p class="admin-empty-state" id="admin-orders-loading">Loading live orders...</p>
            <div class="admin-order-list" id="admin-order-list"></div>
            <p class="admin-empty-state" id="admin-orders-error" role="alert" hidden></p>
            <p class="admin-empty-state" id="admin-empty-orders" hidden
                data-en="No orders match this filter."
                data-id="Tidak ada pesanan yang sesuai dengan filter ini.">No orders match this filter.</p>
        </section>

        <section class="admin-section" id="couriers">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow" data-en="TEAM MANAGEMENT" data-id="MANAJEMEN TIM">TEAM MANAGEMENT</span>
                    <h2 data-en="Courier Availability" data-id="Ketersediaan Kurir">Courier Availability</h2>
                    <p data-en="Check which couriers are available for new assignments." data-id="Periksa kurir yang tersedia untuk menerima penugasan baru.">
                        Check which couriers are available for new assignments.
                    </p>
                </div>
            </div>

            <p class="admin-empty-state" id="admin-couriers-loading">Loading live courier profiles...</p>
            <p class="admin-empty-state" id="admin-couriers-error" role="alert" hidden></p>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th data-en="Courier" data-id="Kurir">Courier</th>
                        <th data-en="Active Tasks" data-id="Tugas Aktif">Active Tasks</th>
                        <th data-en="Availability" data-id="Ketersediaan">Availability</th>
                        <th data-en="Action" data-id="Aksi">Action</th>
                    </tr></thead>
                    <tbody id="admin-courier-list">
                        <tr><td colspan="4">Loading courier profiles...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-section" id="customers">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow" data-en="CUSTOMER DIRECTORY" data-id="DAFTAR PELANGGAN">CUSTOMER DIRECTORY</span>
                    <h2 data-en="Registered Customers" data-id="Pelanggan Terdaftar">Registered Customers</h2>
                    <p data-en="Live customer accounts and the number of bookings linked to each account."
                        data-id="Akun pelanggan aktif dan jumlah pesanan yang terhubung ke setiap akun.">
                        Live customer accounts and the number of bookings linked to each account.
                    </p>
                </div>
            </div>

            <p class="admin-empty-state" id="admin-customers-loading">Loading registered customers...</p>
            <p class="admin-empty-state" id="admin-customers-error" role="alert" hidden></p>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th data-en="Customer" data-id="Pelanggan">Customer</th>
                        <th data-en="Email" data-id="Email">Email</th>
                        <th data-en="Phone" data-id="Telepon">Phone</th>
                        <th data-en="Bookings" data-id="Pesanan">Bookings</th>
                    </tr></thead>
                    <tbody id="admin-customer-list">
                        <tr><td colspan="4">Loading registered customers...</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="admin-empty-state" id="admin-empty-customers" hidden
                data-en="No customer accounts have been registered yet."
                data-id="Belum ada akun pelanggan yang terdaftar.">
                No customer accounts have been registered yet.
            </p>
        </section>section>

        <section class="admin-section" id="payments">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow" data-en="PAYMENT MONITORING" data-id="PEMANTAUAN PEMBAYARAN">PAYMENT MONITORING</span>
                    <h2 data-en="Recent Payments" data-id="Pembayaran Terbaru">Recent Payments</h2>
                    <p data-en="Review simulated customer payments and update their status for the project demo."
                        data-id="Tinjau pembayaran simulasi pelanggan dan perbarui statusnya untuk demo proyek.">
                        Review simulated customer payments and update their status for the project demo.
                    </p>
                </div>
            </div>

            <p class="admin-empty-state" id="admin-payments-loading">Loading payment records...</p>
            <p class="admin-empty-state" id="admin-payments-error" role="alert" hidden></p>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th data-en="Payment ID" data-id="ID Pembayaran">Payment ID</th>
                        <th data-en="Booking" data-id="Pesanan">Booking</th>
                        <th data-en="Customer" data-id="Pelanggan">Customer</th>
                        <th data-en="Method" data-id="Metode">Method</th>
                        <th data-en="Amount" data-id="Jumlah">Amount</th>
                        <th data-en="Status" data-id="Status">Status</th>
                        <th data-en="Action" data-id="Aksi">Action</th>
                    </tr></thead>
                    <tbody id="admin-payment-list">
                        <tr><td colspan="7">Loading payment records...</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="admin-empty-state" id="admin-empty-payments" hidden
                data-en="No customer payment records yet."
                data-id="Belum ada catatan pembayaran pelanggan.">No customer payment records yet.</p>
            <p class="admin-payment-demo-note"
                data-en="Demo only. Selecting Paid, Failed, or Refunded changes the local project record; it does not process a real transaction."
                data-id="Hanya demo. Memilih Dibayar, Gagal, atau Dikembalikan mengubah catatan proyek lokal; tidak memproses transaksi sungguhan.">
                Demo only. Selecting Paid, Failed, or Refunded changes the local project record; it does not process a real transaction.
            </p>
        </section>

        <p class="admin-demo-note" data-en="Orders, couriers, customers and payment records are loaded from the local database. Payment statuses are manually simulated for this university project." data-id="Pesanan, kurir, pelanggan, dan pembayaran dimuat dari database lokal. Status pembayaran disimulasikan secara manual untuk proyek kuliah ini.">
            Orders, couriers, customers and payment records are loaded from the local database. Payment statuses are manually simulated for this university project.
        </p>
    </main>

    <footer class="footer admin-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">Making every pet journey easier.</p>
        <p class="copyright" data-en="© 2026 PetRide. All rights reserved." data-id="© 2026 PetRide. Hak cipta dilindungi.">© 2026 PetRide. All rights reserved.</p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/account-switcher.js?v=20261213-password-switch1"></script>
    <script src="../../public/js/admin.js?v=20261211-customers1"></script>
    <script src="../../public/js/session.js"></script>
</body>
</html>
