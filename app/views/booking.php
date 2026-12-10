<?php
$requiredRole = 'customer';
require_once __DIR__ . '/../includes/auth_guard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetRide | Book a Ride</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <link rel="stylesheet" href="../../public/css/booking.css">
</head>
<body class="booking-page">
    <header class="navbar booking-navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">🇬🇧 EN</button>
            <a href="dashboard.php" class="login-link" data-en="My Dashboard" data-id="Dashboard Saya">My Dashboard</a>
        </div>
    </header>

    <main class="booking-main">
        <section class="booking-intro">
            <span class="eyebrow" data-en="LET'S PLAN THE JOURNEY" data-id="MARI RENCANAKAN PERJALANAN">LET'S PLAN THE JOURNEY</span>
            <h1 data-en="Book a Ride for Your Pet" data-id="Pesan Antar-Jemput Hewan Anda">Book a Ride for Your Pet</h1>
            <p data-en="Choose one of your registered pets, select a service, and tell us where to go." data-id="Pilih hewan terdaftar, layanan, dan alamat perjalanan.">Choose one of your registered pets, select a service, and tell us where to go.</p>
        </section>

        <section id="quick-add-pet" class="booking-quick-add booking-pet-manager">
            <div class="booking-pet-manager-heading">
                <div>
                    <span class="eyebrow" data-en="YOUR PET PROFILE" data-id="PROFIL HEWAN ANDA">YOUR PET PROFILE</span>
                    <h2 data-en="Add a Pet" data-id="Tambah Hewan">Add a Pet</h2>
                    <p data-en="Save your pet's details here, then select them in your booking below." data-id="Simpan detail hewan di sini, lalu pilih saat membuat pesanan di bawah.">Save your pet's details here, then select them in your booking below.</p>
                </div>
                <span class="booking-pet-manager-icon">🐾</span>
            </div>
            <form id="quick-add-pet-form" class="booking-fields">
                <div class="form-group">
                    <label for="new-pet-name" data-en="Pet Name" data-id="Nama Hewan">Pet Name</label>
                    <input id="new-pet-name" name="pet_name" required maxlength="100" placeholder="e.g. Mochi">
                </div>
                <div class="form-group">
                    <label for="new-pet-type" data-en="Pet Type" data-id="Jenis Hewan">Pet Type</label>
                    <select id="new-pet-type" name="pet_type" required>
                        <option value="">Select type</option><option>Dog</option><option>Cat</option><option>Bird</option><option>Rabbit</option><option>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="new-pet-breed" data-en="Breed (Optional)" data-id="Ras (Opsional)">Breed (Optional)</label>
                    <input id="new-pet-breed" name="breed" maxlength="100" placeholder="e.g. Persian">
                </div>
                <div class="form-group">
                    <label for="new-pet-age" data-en="Age in Years (Optional)" data-id="Usia dalam Tahun (Opsional)">Age in Years (Optional)</label>
                    <input id="new-pet-age" name="age" type="number" min="0" max="100" step="1" inputmode="numeric" placeholder="e.g. 3">
                </div>
                <div class="form-group booking-field-full">
                    <label for="new-pet-notes" data-en="Special Care Notes (Optional)" data-id="Catatan Perawatan Khusus (Opsional)">Special Care Notes (Optional)</label>
                    <textarea id="new-pet-notes" name="notes" rows="2" maxlength="1000" placeholder="Allergies, behavior, or special instructions"></textarea>
                </div>
                <div class="form-group booking-field-full booking-pet-save-row">
                    <button type="submit" class="btn btn-primary" id="save-pet-button" data-en="+ Save Pet" data-id="+ Simpan Hewan">+ Save Pet</button>
                    <p id="pet-message" class="booking-form-message" aria-live="polite"></p>
                </div>
            </form>
        </section>

        <div class="booking-layout">
            <section class="booking-card">
                <form id="booking-form">
                    <div class="booking-section-heading">
                        <span class="booking-step">01</span>
                        <div><h2 data-en="Pet & Service" data-id="Hewan & Layanan">Pet & Service</h2><p data-en="Choose the pet and transportation service." data-id="Pilih hewan dan layanan transportasi.">Choose the pet and transportation service.</p></div>
                    </div>
                    <div class="booking-fields">
                        <div class="form-group">
                            <label for="pet-id" data-en="Your Pet" data-id="Hewan Anda">Your Pet</label>
                            <select id="pet-id" name="pet_id" required disabled><option value="">Loading your pets…</option></select>
                        </div>
                        <div class="form-group">
                            <label for="service-id" data-en="Service" data-id="Layanan">Service</label>
                            <select id="service-id" name="service_id" required disabled><option value="">Loading services…</option></select>
                        </div>
                        <div class="form-group booking-field-full" id="service-description-wrap" hidden>
                            <p id="service-description" class="booking-form-message"></p>
                            <strong id="service-price"></strong>
                        </div>
                    </div>

                    <div class="booking-divider"></div>
                    <div class="booking-section-heading">
                        <span class="booking-step">02</span>
                        <div><h2 data-en="Trip Details" data-id="Detail Perjalanan">Trip Details</h2><p data-en="Where and when should we pick up your pet?" data-id="Di mana dan kapan kami harus menjemput hewan Anda?">Where and when should we pick up your pet?</p></div>
                    </div>
                    <div class="booking-fields">
                        <div class="form-group booking-field-full">
                            <label for="pickup-location" data-en="Pickup Address" data-id="Alamat Penjemputan">Pickup Address</label>
                            <input type="text" id="pickup-location" name="pickup_location" maxlength="500" required placeholder="Enter the full pickup address">
                        </div>
                        <div class="form-group booking-field-full">
                            <label for="destination" data-en="Destination Address" data-id="Alamat Tujuan">Destination Address</label>
                            <input type="text" id="destination" name="destination" maxlength="500" required placeholder="Enter the destination address">
                        </div>
                        <div class="form-group">
                            <label for="pickup-date" data-en="Pickup Date" data-id="Tanggal Penjemputan">Pickup Date</label>
                            <input type="date" id="pickup-date" name="pickup_date" required>
                        </div>
                        <div class="form-group">
                            <label for="pickup-time" data-en="Pickup Time" data-id="Waktu Penjemputan">Pickup Time</label>
                            <input type="time" id="pickup-time" name="pickup_time" required>
                        </div>
                        <div class="form-group booking-field-full">
                            <label for="booking-notes" data-en="Additional Notes (Optional)" data-id="Catatan Tambahan (Opsional)">Additional Notes (Optional)</label>
                            <textarea id="booking-notes" name="notes" rows="4" maxlength="1000" placeholder="Special care instructions for the courier"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary booking-submit" id="review-booking" disabled data-en="Review Booking" data-id="Tinjau Pesanan">Review Booking</button>
                    <p class="booking-form-message" id="booking-message" aria-live="polite"></p>
                </form>


            </section>

            <aside class="booking-side-panel">
                <div class="booking-side-icon">🐾</div>
                <h2 data-en="Your Pet Comes First" data-id="Hewan Kesayangan Anda Prioritas Kami">Your Pet Comes First</h2>
                <p data-en="Your booking is saved to your account and will appear in your dashboard after confirmation." data-id="Pesanan tersimpan di akun Anda dan akan muncul di dashboard setelah dikirim.">Your booking is saved to your account and will appear in your dashboard after confirmation.</p>
                <div class="booking-tip"><span>✓</span><p data-en="Check both addresses carefully." data-id="Periksa kedua alamat dengan teliti.">Check both addresses carefully.</p></div>
                <div class="booking-tip"><span>✓</span><p data-en="The displayed service price is taken from PetRide's service catalogue." data-id="Harga layanan diambil dari katalog layanan PetRide.">The displayed service price is taken from PetRide's service catalogue.</p></div>
            </aside>
        </div>

        <section class="booking-summary" id="booking-summary" hidden>
            <div class="booking-summary-heading"><span class="booking-step">03</span><div><h2 data-en="Review Your Booking" data-id="Tinjau Pesanan Anda">Review Your Booking</h2><p data-en="Confirm these details to submit your booking." data-id="Konfirmasi detail berikut untuk mengirim pesanan.">Confirm these details to submit your booking.</p></div></div>
            <div class="summary-grid">
                <div><span>Pet</span><strong id="summary-pet"></strong></div>
                <div><span>Service</span><strong id="summary-service"></strong></div>
                <div><span>Price</span><strong id="summary-price"></strong></div>
                <div><span>Pickup</span><strong id="summary-pickup"></strong></div>
                <div><span>Destination</span><strong id="summary-destination"></strong></div>
                <div><span>Pickup date</span><strong id="summary-date"></strong></div>
                <div><span>Pickup time</span><strong id="summary-time"></strong></div>
                <div class="summary-notes"><span>Notes</span><strong id="summary-notes"></strong></div>
            </div>
            <p class="booking-preview-notice" data-en="Your booking will be saved when you press Confirm Booking." data-id="Pesanan akan disimpan setelah Anda menekan Konfirmasi Pesanan.">Your booking will be saved when you press Confirm Booking.</p>
            <div class="booking-summary-actions">
                <button type="button" class="btn btn-outline booking-edit" id="edit-booking">Edit Details</button>
                <button type="button" class="btn btn-primary" id="confirm-booking">Confirm Booking</button>
            </div>
            <p id="submit-message" class="booking-form-message" aria-live="polite"></p>
        </section>
    </main>

    <footer class="footer booking-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">Making every pet journey easier.</p>
        <p class="copyright">© 2026 PetRide. All rights reserved.</p>
    </footer>
    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/booking.js?v=20261211-rupiah2"></script>
</body>
</html>
