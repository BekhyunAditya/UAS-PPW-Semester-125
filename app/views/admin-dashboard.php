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
    <link rel="stylesheet" href="../../public/css/admin.css">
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
            <a href="login.php?switch=1" class="login-link" data-logout data-switch-account data-en="Switch Account" data-id="Ganti Akun">Switch Account</a>
            <a href="home.php" class="login-link" data-logout data-en="Log Out" data-id="Keluar">Log Out</a>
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
                <span class="admin-demo-badge" data-en="Demo Data" data-id="Data Demo">Demo Data</span>
            </div>
        </section>

        <section class="admin-stats" aria-label="System overview">
            <article class="admin-stat-card">
                <div class="admin-stat-icon">📦</div>
                <div><span data-en="Total Orders" data-id="Total Pesanan">Total Orders</span><strong id="admin-total-orders">4</strong></div>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-icon">⏳</div>
                <div><span data-en="Pending Orders" data-id="Pesanan Menunggu">Pending Orders</span><strong id="admin-pending-orders">1</strong></div>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-icon">🚗</div>
                <div><span data-en="Active Trips" data-id="Perjalanan Aktif">Active Trips</span><strong id="admin-active-orders">2</strong></div>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-icon">💳</div>
                <div><span data-en="Payments Pending" data-id="Pembayaran Menunggu">Payments Pending</span><strong id="admin-pending-payments">1</strong></div>
            </article>
        </section>

        <section class="admin-section" id="orders">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow" data-en="BOOKING MANAGEMENT" data-id="MANAJEMEN PESANAN">BOOKING MANAGEMENT</span>
                    <h2 data-en="Recent Orders" data-id="Pesanan Terbaru">Recent Orders</h2>
                    <p data-en="Review incoming bookings and assign an available courier." data-id="Tinjau pesanan masuk dan tugaskan kurir yang tersedia.">
                        Review incoming bookings and assign an available courier.
                    </p>
                </div>
                <div class="admin-filters" role="group" aria-label="Filter orders">
                    <button type="button" class="admin-filter active" data-filter="all" data-en="All" data-id="Semua" aria-pressed="true">All</button>
                    <button type="button" class="admin-filter" data-filter="pending" data-en="Pending" data-id="Menunggu" aria-pressed="false">Pending</button>
                    <button type="button" class="admin-filter" data-filter="active" data-en="Active" data-id="Aktif" aria-pressed="false">Active</button>
                    <button type="button" class="admin-filter" data-filter="completed" data-en="Completed" data-id="Selesai" aria-pressed="false">Completed</button>
                </div>
            </div>

            <div class="admin-order-list" id="admin-order-list">
                <article class="admin-order-card" data-order data-status="pending">
                    <div class="admin-order-top">
                        <div><span class="admin-order-id">PR-2026-005</span><h3>Milo <span data-en="· Cat" data-id="· Kucing">· Cat</span></h3><p data-en="Customer: Sinta · Veterinary visit" data-id="Pelanggan: Sinta · Kunjungan dokter hewan">Customer: Sinta · Veterinary visit</p></div>
                        <span class="admin-order-status status-pending" data-en="Pending" data-id="Menunggu">Pending</span>
                    </div>
                    <div class="admin-order-info">
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Jl. Anggrek No. 15, Jakarta" data-id="Jl. Anggrek No. 15, Jakarta">Jl. Anggrek No. 15, Jakarta</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="Sehat Pet Clinic" data-id="Klinik Sehat Pet">Sehat Pet Clinic</strong></div>
                        <div><span data-en="Schedule" data-id="Jadwal">Schedule</span><strong data-en="Dec 13, 2026 · 09:00 AM" data-id="13 Des 2026 · 09.00">Dec 13, 2026 · 09:00 AM</strong></div>
                    </div>
                    <div class="admin-assignment">
                        <label for="courier-pr005" data-en="Assign Courier" data-id="Tugaskan Kurir">Assign Courier</label>
                        <select id="courier-pr005" class="admin-courier-select">
                            <option value="" data-en="Choose an available courier" data-id="Pilih kurir yang tersedia">Choose an available courier</option>
                            <option value="Alya">Alya</option>
                            <option value="Rendi">Rendi</option>
                            <option value="Dewi">Dewi</option>
                        </select>
                        <button type="button" class="btn btn-primary admin-assign-button" data-en="Assign" data-id="Tugaskan">Assign</button>
                    </div>
                    <p class="admin-assignment-message" aria-live="polite"></p>
                </article>

                <article class="admin-order-card" data-order data-status="active">
                    <div class="admin-order-top">
                        <div><span class="admin-order-id">PR-2026-004</span><h3>Mochi <span data-en="· Cat" data-id="· Kucing">· Cat</span></h3><p data-en="Customer: Nadia · Veterinary visit" data-id="Pelanggan: Nadia · Kunjungan dokter hewan">Customer: Nadia · Veterinary visit</p></div>
                        <span class="admin-order-status status-assigned" data-en="Courier Assigned" data-id="Kurir Ditugaskan">Courier Assigned</span>
                    </div>
                    <div class="admin-order-info">
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Jl. Melati No. 12, Jakarta" data-id="Jl. Melati No. 12, Jakarta">Jl. Melati No. 12, Jakarta</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="Paws Veterinary Clinic" data-id="Klinik Hewan Paws">Paws Veterinary Clinic</strong></div>
                        <div><span data-en="Assigned Courier" data-id="Kurir Ditugaskan">Assigned Courier</span><strong class="admin-assigned-name">Alya</strong></div>
                    </div>
                    <p class="admin-order-note" data-en="Courier assignment confirmed. Waiting for pickup." data-id="Penugasan kurir dikonfirmasi. Menunggu penjemputan.">Courier assignment confirmed. Waiting for pickup.</p>
                </article>

                <article class="admin-order-card" data-order data-status="active">
                    <div class="admin-order-top">
                        <div><span class="admin-order-id">PR-2026-003</span><h3>Bruno <span data-en="· Dog" data-id="· Anjing">· Dog</span></h3><p data-en="Customer: Dimas · Pet grooming" data-id="Pelanggan: Dimas · Perawatan hewan">Customer: Dimas · Pet grooming</p></div>
                        <span class="admin-order-status status-progress" data-en="In Progress" data-id="Sedang Berjalan">In Progress</span>
                    </div>
                    <div class="admin-order-info">
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Jl. Kenanga No. 8, Jakarta" data-id="Jl. Kenanga No. 8, Jakarta">Jl. Kenanga No. 8, Jakarta</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="Happy Tails Grooming" data-id="Happy Tails Grooming">Happy Tails Grooming</strong></div>
                        <div><span data-en="Assigned Courier" data-id="Kurir Ditugaskan">Assigned Courier</span><strong class="admin-assigned-name">Rendi</strong></div>
                    </div>
                </article>

                <article class="admin-order-card" data-order data-status="completed">
                    <div class="admin-order-top">
                        <div><span class="admin-order-id">PR-2026-001</span><h3>Kiwi <span data-en="· Bird" data-id="· Burung">· Bird</span></h3><p data-en="Customer: Raka · Veterinary visit" data-id="Pelanggan: Raka · Kunjungan dokter hewan">Customer: Raka · Veterinary visit</p></div>
                        <span class="admin-order-status status-completed" data-en="Completed" data-id="Selesai">Completed</span>
                    </div>
                    <div class="admin-order-info">
                        <div><span data-en="Pickup" data-id="Penjemputan">Pickup</span><strong data-en="Jl. Mawar No. 5, Jakarta" data-id="Jl. Mawar No. 5, Jakarta">Jl. Mawar No. 5, Jakarta</strong></div>
                        <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong data-en="City Animal Hospital" data-id="City Animal Hospital">City Animal Hospital</strong></div>
                        <div><span data-en="Assigned Courier" data-id="Kurir Ditugaskan">Assigned Courier</span><strong class="admin-assigned-name">Dewi</strong></div>
                    </div>
                </article>
            </div>
            <p class="admin-empty-state" id="admin-empty-orders" hidden data-en="No orders match this filter." data-id="Tidak ada pesanan yang sesuai dengan filter ini.">No orders match this filter.</p>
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

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th data-en="Courier" data-id="Kurir">Courier</th>
                        <th data-en="Active Tasks" data-id="Tugas Aktif">Active Tasks</th>
                        <th data-en="Availability" data-id="Ketersediaan">Availability</th>
                        <th data-en="Action" data-id="Aksi">Action</th>
                    </tr></thead>
                    <tbody>
                        <tr data-courier-row>
                            <td><strong>Alya</strong><span class="admin-person-subtitle">CR-001</span></td>
                            <td>1</td>
                            <td><span class="courier-availability available" data-en="Available" data-id="Tersedia">Available</span></td>
                            <td><button type="button" class="admin-availability-button" data-en="Set Off Duty" data-id="Nonaktifkan">Set Off Duty</button></td>
                        </tr>
                        <tr data-courier-row>
                            <td><strong>Rendi</strong><span class="admin-person-subtitle">CR-002</span></td>
                            <td>1</td>
                            <td><span class="courier-availability available" data-en="Available" data-id="Tersedia">Available</span></td>
                            <td><button type="button" class="admin-availability-button" data-en="Set Off Duty" data-id="Nonaktifkan">Set Off Duty</button></td>
                        </tr>
                        <tr data-courier-row>
                            <td><strong>Dewi</strong><span class="admin-person-subtitle">CR-003</span></td>
                            <td>0</td>
                            <td><span class="courier-availability off-duty" data-en="Off Duty" data-id="Tidak Bertugas">Off Duty</span></td>
                            <td><button type="button" class="admin-availability-button" data-en="Set On Duty" data-id="Aktifkan">Set On Duty</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-section" id="customers">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow" data-en="CUSTOMER DIRECTORY" data-id="DAFTAR PELANGGAN">CUSTOMER DIRECTORY</span>
                    <h2 data-en="Recent Customers" data-id="Pelanggan Terbaru">Recent Customers</h2>
                    <p data-en="A quick view of registered customer accounts." data-id="Ringkasan akun pelanggan yang terdaftar.">
                        A quick view of registered customer accounts.
                    </p>
                </div>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th data-en="Customer" data-id="Pelanggan">Customer</th>
                        <th data-en="Email" data-id="Email">Email</th>
                        <th data-en="Phone" data-id="Telepon">Phone</th>
                        <th data-en="Bookings" data-id="Pesanan">Bookings</th>
                    </tr></thead>
                    <tbody>
                        <tr><td><strong>Nadia Putri</strong></td><td>nadia@example.com</td><td>0812-5550-0101</td><td>2</td></tr>
                        <tr><td><strong>Dimas Pratama</strong></td><td>dimas@example.com</td><td>0813-7770-0202</td><td>3</td></tr>
                        <tr><td><strong>Raka Wijaya</strong></td><td>raka@example.com</td><td>0812-4440-0303</td><td>1</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-section" id="payments">
            <div class="admin-section-heading">
                <div>
                    <span class="eyebrow" data-en="PAYMENT MONITORING" data-id="PEMANTAUAN PEMBAYARAN">PAYMENT MONITORING</span>
                    <h2 data-en="Recent Payments" data-id="Pembayaran Terbaru">Recent Payments</h2>
                    <p data-en="Review the demo payment records and their current status." data-id="Periksa data pembayaran demo dan status terkininya.">
                        Review the demo payment records and their current status.
                    </p>
                </div>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th data-en="Payment ID" data-id="ID Pembayaran">Payment ID</th>
                        <th data-en="Booking" data-id="Pesanan">Booking</th>
                        <th data-en="Customer" data-id="Pelanggan">Customer</th>
                        <th data-en="Amount" data-id="Jumlah">Amount</th>
                        <th data-en="Status" data-id="Status">Status</th>
                    </tr></thead>
                    <tbody>
                        <tr><td>PAY-006</td><td>PR-2026-004</td><td>Nadia</td><td>Rp150.000</td><td><span class="payment-status payment-pending" data-en="Pending" data-id="Menunggu">Pending</span></td></tr>
                        <tr><td>PAY-005</td><td>PR-2026-003</td><td>Dimas</td><td>Rp125.000</td><td><span class="payment-status payment-paid" data-en="Paid" data-id="Dibayar">Paid</span></td></tr>
                        <tr><td>PAY-004</td><td>PR-2026-001</td><td>Raka</td><td>Rp100.000</td><td><span class="payment-status payment-paid" data-en="Paid" data-id="Dibayar">Paid</span></td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <p class="admin-demo-note" data-en="Demo dashboard: orders, customers, couriers and payment records are sample data. Changes are temporary and will reset when the page is refreshed." data-id="Dashboard demo: data pesanan, pelanggan, kurir, dan pembayaran adalah contoh. Perubahan hanya sementara dan akan kembali seperti semula saat halaman dimuat ulang.">
            Demo dashboard: orders, customers, couriers and payment records are sample data. Changes are temporary and will reset when the page is refreshed.
        </p>
    </main>

    <footer class="footer admin-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">Making every pet journey easier.</p>
        <p class="copyright" data-en="© 2026 PetRide. All rights reserved." data-id="© 2026 PetRide. Hak cipta dilindungi.">© 2026 PetRide. All rights reserved.</p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/admin.js"></script>
    <script src="../../public/js/session.js"></script>
</body>
</html>
