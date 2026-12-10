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

    <!-- Simple page navigation -->
    <header class="navbar booking-navbar">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>

        <div class="nav-actions">
            <button id="language-toggle" class="language-toggle" type="button">
                🇬🇧 EN
            </button>
            <a href="home.php" class="login-link" data-en="Back to Home" data-id="Kembali ke Beranda">Back to Home</a>
        </div>
    </header>

    <main class="booking-main">
        <section class="booking-intro">
            <span class="eyebrow" data-en="LET'S PLAN THE JOURNEY" data-id="MARI RENCANAKAN PERJALANAN">LET'S PLAN THE JOURNEY</span>
            <h1 data-en="Book a Ride for Your Pet" data-id="Pesan Antar-Jemput Hewan Anda">Book a Ride for Your Pet</h1>
            <p data-en="Tell us a little about your pet and where they need to go." data-id="Ceritakan sedikit tentang hewan kesayangan Anda dan ke mana mereka akan pergi.">
                Tell us a little about your pet and where they need to go.
            </p>
        </section>

        <div class="booking-layout">
            <section class="booking-card">
                <form id="booking-form">
                    <div class="booking-section-heading">
                        <span class="booking-step">01</span>
                        <div>
                            <h2 data-en="Pet Information" data-id="Informasi Hewan">Pet Information</h2>
                            <p data-en="Who are we taking on this journey?" data-id="Siapa yang akan kami antar?">Who are we taking on this journey?</p>
                        </div>
                    </div>

                    <div class="booking-fields">
                        <div class="form-group">
                            <label for="pet-name" data-en="Pet's Name" data-id="Nama Hewan">Pet's Name</label>
                            <input type="text" id="pet-name" name="pet_name" required
                                placeholder="e.g. Mochi"
                                data-placeholder-en="e.g. Mochi" data-placeholder-id="Contoh: Mochi">
                        </div>

                        <div class="form-group">
                            <label for="pet-type" data-en="Pet Type" data-id="Jenis Hewan">Pet Type</label>
                            <select id="pet-type" name="pet_type" required>
                                <option value="" data-en="Select a pet type" data-id="Pilih jenis hewan">Select a pet type</option>
                                <option value="Dog" data-en="Dog" data-id="Anjing">Dog</option>
                                <option value="Cat" data-en="Cat" data-id="Kucing">Cat</option>
                                <option value="Bird" data-en="Bird" data-id="Burung">Bird</option>
                                <option value="Rabbit" data-en="Rabbit" data-id="Kelinci">Rabbit</option>
                                <option value="Other" data-en="Other" data-id="Lainnya">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="pet-breed" data-en="Breed (Optional)" data-id="Ras (Opsional)">Breed (Optional)</label>
                            <input type="text" id="pet-breed" name="pet_breed"
                                placeholder="e.g. Golden Retriever"
                                data-placeholder-en="e.g. Golden Retriever" data-placeholder-id="Contoh: Golden Retriever">
                        </div>

                        <div class="form-group">
                            <label for="service-type" data-en="Service Purpose" data-id="Tujuan Layanan">Service Purpose</label>
                            <select id="service-type" name="service_type" required>
                                <option value="" data-en="Choose a purpose" data-id="Pilih tujuan">Choose a purpose</option>
                                <option value="Veterinary visit" data-en="Veterinary visit" data-id="Kunjungan dokter hewan">Veterinary visit</option>
                                <option value="Pet grooming" data-en="Pet grooming" data-id="Perawatan hewan">Pet grooming</option>
                                <option value="Pet daycare" data-en="Pet daycare" data-id="Penitipan hewan">Pet daycare</option>
                                <option value="Other" data-en="Other" data-id="Lainnya">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="booking-divider"></div>

                    <div class="booking-section-heading">
                        <span class="booking-step">02</span>
                        <div>
                            <h2 data-en="Trip Details" data-id="Detail Perjalanan">Trip Details</h2>
                            <p data-en="Where and when should we pick up your pet?" data-id="Di mana dan kapan kami harus menjemput hewan Anda?">
                                Where and when should we pick up your pet?
                            </p>
                        </div>
                    </div>

                    <div class="booking-fields">
                        <div class="form-group booking-field-full">
                            <label for="pickup-address" data-en="Pickup Address" data-id="Alamat Penjemputan">Pickup Address</label>
                            <input type="text" id="pickup-address" name="pickup_address" required
                                placeholder="Enter the full pickup address"
                                data-placeholder-en="Enter the full pickup address" data-placeholder-id="Masukkan alamat penjemputan lengkap">
                        </div>

                        <div class="form-group booking-field-full">
                            <label for="destination-address" data-en="Destination Address" data-id="Alamat Tujuan">Destination Address</label>
                            <input type="text" id="destination-address" name="destination_address" required
                                placeholder="Enter the destination address"
                                data-placeholder-en="Enter the destination address" data-placeholder-id="Masukkan alamat tujuan">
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
                            <textarea id="booking-notes" name="booking_notes" rows="4"
                                placeholder="Anything our courier should know about your pet?"
                                data-placeholder-en="Anything our courier should know about your pet?" data-placeholder-id="Apakah ada hal yang perlu diketahui kurir tentang hewan Anda?"></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary booking-submit"
                        data-en="Review Booking" data-id="Tinjau Pesanan">Review Booking</button>
                    <p class="booking-form-message" id="booking-message" aria-live="polite"></p>
                </form>
            </section>

            <aside class="booking-side-panel">
                <div class="booking-side-icon">🐾</div>
                <h2 data-en="Your Pet Comes First" data-id="Hewan Kesayangan Anda Prioritas Kami">Your Pet Comes First</h2>
                <p data-en="Please provide accurate trip details so the transportation can be planned properly." data-id="Mohon berikan detail perjalanan yang akurat agar transportasi dapat direncanakan dengan baik.">
                    Please provide accurate trip details so the transportation can be planned properly.
                </p>

                <div class="booking-tip">
                    <span>✓</span>
                    <p data-en="Double-check both addresses before reviewing." data-id="Periksa kembali kedua alamat sebelum meninjau pesanan.">Double-check both addresses before reviewing.</p>
                </div>
                <div class="booking-tip">
                    <span>✓</span>
                    <p data-en="Add any special care instructions in the notes." data-id="Tambahkan instruksi perawatan khusus pada kolom catatan.">Add any special care instructions in the notes.</p>
                </div>
            </aside>
        </div>

        <!-- Preview appears after the form is submitted -->
        <section class="booking-summary" id="booking-summary" hidden>
            <div class="booking-summary-heading">
                <span class="booking-step">03</span>
                <div>
                    <h2 data-en="Review Your Booking" data-id="Tinjau Pesanan Anda">Review Your Booking</h2>
                    <p data-en="Please check these details carefully." data-id="Harap periksa detail berikut dengan teliti.">Please check these details carefully.</p>
                </div>
            </div>

            <div class="summary-grid">
                <div><span data-en="Pet" data-id="Hewan">Pet</span><strong id="summary-pet"></strong></div>
                <div><span data-en="Pet Type" data-id="Jenis Hewan">Pet Type</span><strong id="summary-type"></strong></div>
                <div><span data-en="Breed" data-id="Ras">Breed</span><strong id="summary-breed"></strong></div>
                <div><span data-en="Service Purpose" data-id="Tujuan Layanan">Service Purpose</span><strong id="summary-service"></strong></div>
                <div><span data-en="Pickup Address" data-id="Alamat Penjemputan">Pickup Address</span><strong id="summary-pickup"></strong></div>
                <div><span data-en="Destination" data-id="Tujuan">Destination</span><strong id="summary-destination"></strong></div>
                <div><span data-en="Pickup Date" data-id="Tanggal Penjemputan">Pickup Date</span><strong id="summary-date"></strong></div>
                <div><span data-en="Pickup Time" data-id="Waktu Penjemputan">Pickup Time</span><strong id="summary-time"></strong></div>
                <div class="summary-notes"><span data-en="Additional Notes" data-id="Catatan Tambahan">Additional Notes</span><strong id="summary-notes"></strong></div>
            </div>

            <p class="booking-preview-notice"
                data-en="This is only a preview. Your booking has not been submitted or saved."
                data-id="Ini hanya pratinjau. Pesanan Anda belum dikirim atau disimpan.">
                This is only a preview. Your booking has not been submitted or saved.
            </p>
            <button type="button" class="btn btn-outline booking-edit" id="edit-booking"
                data-en="Edit Details" data-id="Ubah Detail">Edit Details</button>
        </section>
    </main>

    <footer class="footer booking-footer">
        <a href="home.php" class="logo">Pet<span>Ride</span></a>
        <p data-en="Making every pet journey easier." data-id="Membuat setiap perjalanan hewan menjadi lebih mudah.">
            Making every pet journey easier.
        </p>
        <p class="copyright" data-en="© 2026 PetRide. All rights reserved." data-id="© 2026 PetRide. Hak cipta dilindungi.">
            © 2026 PetRide. All rights reserved.
        </p>
    </footer>

    <script src="../../public/js/language.js"></script>
    <script src="../../public/js/booking.js"></script>
</body>
</html>
