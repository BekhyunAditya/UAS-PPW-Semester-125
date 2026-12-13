-- =========================================================================
-- SEED DATA: TRIPSTAY (VILLA & DESTINASI WISATA)
-- Catatan: Default password untuk seluruh akun demo adalah: password123
-- Hash bcrypt diverifikasi langsung dengan PHP password_hash('password123', PASSWORD_BCRYPT)
-- =========================================================================

USE `db_tripstay`;

-- 1. ROLES (5 Peran Sesuai ERD)
INSERT INTO `roles` (`id`, `role_name`) VALUES
(1, 'Customer'),
(2, 'Partner'),
(3, 'Admin'),
(4, 'Super_Admin'),
(5, 'Customer_Support');

-- 2. FACILITIES
INSERT INTO `facilities` (`id`, `name`, `type`) VALUES
(1, 'Wi-Fi', 'Umum'),
(2, 'Infinity Pool', 'Rekreasi'),
(3, 'Sarapan', 'Kuliner'),
(4, 'Perapian', 'Kamar'),
(5, 'Parkir Luas', 'Umum'),
(6, 'AC', 'Kamar'),
(7, 'Dapur Lengkap', 'Umum'),
(8, 'Dek Hutan', 'Rekreasi'),
(9, 'Bathtub', 'Kamar'),
(10, 'Teras Sunset', 'Rekreasi');

-- 3. USERS (Akun Demo untuk 5 Role - password: password123)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role_id`, `status`) VALUES
(1, 'Super Admin TripStay', 'superadmin@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081200000001', 4, 'active'),
(2, 'Admin Verifikasi TripStay', 'admin@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081200000002', 3, 'active'),
(3, 'CS Bantuan TripStay', 'cs@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081200000003', 5, 'active'),
(4, 'Partner Nusantara Stay', 'partner.nusantara@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081200000004', 2, 'active'),
(5, 'Partner Bali Sanctuary', 'partner.bali@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081200000005', 2, 'active'),
(6, 'Muhammad Naufal', 'naufal@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081234567890', 1, 'active'),
(7, 'Siti Rahmawati', 'siti@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081200000007', 1, 'active'),
(8, 'Andi Pratama', 'andi@tripstay.test', '$2y$10$RlJSnQDij01wvFjGLvVDB.cF92vjK0OcwqL/ZlW6hpshIxNYsIePG', '081200000008', 1, 'active');

-- 4. CUSTOMERS
INSERT INTO `customers` (`id`, `user_id`, `full_name`, `point_balance`) VALUES
(1, 6, 'Muhammad Naufal', 250),
(2, 7, 'Siti Rahmawati', 120),
(3, 8, 'Andi Pratama', 0);

-- 5. PARTNERS
INSERT INTO `partners` (`id`, `user_id`, `company_name`, `verify_status`, `verified_by_admin_id`) VALUES
(1, 4, 'PT Nusantara Villa Hospitality', 'verified', 2),
(2, 5, 'CV Samudra Bali Sanctuary', 'verified', 2);

-- 6. VOUCHERS
INSERT INTO `vouchers` (`id`, `code`, `title`, `subtitle`, `discount_type`, `discount`, `max_discount`, `min_booking`, `start_date`, `end_date`, `status`, `created_by_id`) VALUES
(1, 'SINGGAH25', 'Dua malam tenang, diskon Rp 150.000', 'Berlaku untuk reservasi villa pilihan minimal Rp 1.000.000.', 'fixed', 150000.00, 150000.00, 1000000.00, '2026-11-01', '2026-12-31', 'active', 2),
(2, 'LIBURANHEMAT50', 'Potongan Rp 50.000 Spesial Wisata & Stay', 'Berlaku untuk seluruh reservasi minimal Rp 500.000.', 'fixed', 50000.00, 50000.00, 500000.00, '2026-11-01', '2026-12-31', 'active', 2),
(3, 'WEEKEND10', 'Diskon Weekday & Weekend 10%', 'Potongan 10% hingga Rp 250.000 dengan minimal transaksi Rp 1.000.000.', 'percent', 10.00, 250000.00, 1000000.00, '2026-11-01', '2026-12-31', 'active', 1);

-- 7. HOTELS / VILLAS (Selaras dengan aset frontend/public/images/)
INSERT INTO `hotels` (`id`, `partner_id`, `slug`, `property_type`, `name`, `description`, `address`, `city`, `region`, `bedrooms`, `max_guests`, `featured`, `status`, `verified_by_admin_id`) VALUES
(1, 1, 'villa-sunset-view', 'villa', 'Villa Sunset View', 'Villa nyaman berbalut kayu hangat dan kaca panoramik dengan pemandangan langsung ke lembah hijau dan matahari terbenam Puncak.', 'Jl. Raya Puncak Km 84, Cisarua', 'Puncak, Bogor', 'Jawa Barat', 3, 6, 1, 'active', 2),
(2, 1, 'villa-green-forest', 'villa', 'Villa Green Forest', 'Kabin modern minimalis yang tersembunyi di antara rindangnya hutan pinus Lembang dengan jendela kaca tinggi dan dek kayu pribadi.', 'Jl. Cikole Jaya No. 28, Lembang', 'Lembang, Bandung', 'Jawa Barat', 2, 4, 1, 'active', 2),
(3, 2, 'villa-ocean-breeze', 'villa', 'Villa Ocean Breeze', 'Villa tepi tebing bergaya kontemporer tropis dengan kolam renang infinity menghadap langsung ke samudra biru Uluwatu.', 'Jl. Labuansait Tebing No. 19, Pecatu', 'Uluwatu, Bali', 'Bali', 3, 6, 1, 'active', 2),
(4, 2, 'villa-senja-ubud', 'villa', 'Villa Senja Ubud', 'Sanctuary butik dengan paviliun terbuka dan taman tropis rimbun di jantung Ubud untuk suasana menginap yang tenang.', 'Jl. Raya Sanggingan No. 12, Ubud', 'Ubud, Bali', 'Bali', 2, 4, 0, 'active', 2);

-- 8. HOTEL_PHOTOS
INSERT INTO `hotel_photos` (`id`, `hotel_id`, `photo_url`, `is_primary`) VALUES
(1, 1, '/images/villa-sunset.jpg', 1),
(2, 1, '/images/villa-sunset-2.jpg', 0),
(3, 2, '/images/villa-forest.jpg', 1),
(4, 3, '/images/villa-ocean.jpg', 1),
(5, 4, '/images/villa-ubud.jpg', 1);

-- 9. ROOMS (Unit Villa yang bisa dibooking)
INSERT INTO `rooms` (`id`, `hotel_id`, `room_name`, `room_type`, `base_price`, `capacity`) VALUES
(1, 1, 'Unit Utama Sunset View (3 Kamar)', 'Entire Villa', 1500000.00, 6),
(2, 2, 'Unit Cabin Hutan Pinus (2 Kamar)', 'Private Cabin', 1200000.00, 4),
(3, 3, 'Unit Ocean Cliff Infinity (3 Kamar)', 'Entire Villa', 2000000.00, 6),
(4, 4, 'Unit Garden Pavilion (2 Kamar)', 'Entire Villa', 1450000.00, 4);

-- 10. HOTEL_FACILITIES
INSERT INTO `hotel_facilities` (`hotel_id`, `facility_id`) VALUES
(1, 1), (1, 5), (1, 6), (1, 7), (1, 10),
(2, 1), (2, 3), (2, 4), (2, 5), (2, 8),
(3, 1), (3, 2), (3, 5), (3, 6), (3, 10),
(4, 1), (4, 6), (4, 9), (4, 3);

-- 11. ROOM_INVENTORY (Stok & Harga Harian Desember 2026)
INSERT INTO `room_inventory` (`id`, `room_id`, `date`, `available_qty`, `price`) VALUES
(1, 1, '2026-12-10', 1, 1500000.00),
(2, 1, '2026-12-11', 1, 1500000.00),
(3, 1, '2026-12-12', 1, 1500000.00),
(4, 2, '2026-12-10', 1, 1200000.00),
(5, 2, '2026-12-11', 1, 1200000.00),
(6, 2, '2026-12-12', 1, 1200000.00),
(7, 3, '2026-12-15', 1, 2000000.00),
(8, 3, '2026-12-16', 1, 2000000.00),
(9, 4, '2026-12-18', 1, 1450000.00),
(10, 4, '2026-12-19', 1, 1450000.00);

-- 12. WISATA_DESTINATIONS (Selaras dengan aset frontend/public/images/)
INSERT INTO `wisata_destinations` (`id`, `partner_id`, `slug`, `name`, `description`, `location`, `region`, `ticket_price`, `open_hours`, `image_url`, `facilities_json`, `featured`, `status`, `verified_by_admin_id`) VALUES
(1, 2, 'pantai-dreamland', 'Pantai Dreamland', 'Pantai pasir putih yang membentang di balik tebing kapur kawasan Pecatu dengan ombak biru jernih dan panorama matahari terbenam.', 'Pecatu, Bali', 'Bali', 25000.00, '07.00 - 18.00 WITA', '/images/wisata-dreamland.jpg', '["Parkir","Toilet & Bilas","Area Makan","Payung Pantai"]', 1, 'active', 2),
(2, 1, 'kawah-putih-ciwidey', 'Kawah Putih Ciwidey', 'Danau kawah vulkanik dengan air biru kehijauan berkabut dan udara sejuk di kawasan pegunungan Ciwidey Bandung Selatan.', 'Ciwidey, Bandung', 'Jawa Barat', 30000.00, '07.00 - 17.00 WIB', '/images/wisata-kawah.jpg', '["Pemandu Lokal","Tiket Kawasan","Area Foto","Transport Lokal"]', 1, 'active', 2),
(3, 1, 'taman-budaya-nusantara', 'Taman Budaya Nusantara', 'Kawasan rekreasi keluarga dan edukasi arsitektur daerah dengan jalur pejalan kaki teduh dan pertunjukan seni akhir pekan.', 'Jakarta Timur, DKI Jakarta', 'DKI Jakarta', 35000.00, '08.00 - 17.00 WIB', '/images/wisata-taman.jpg', '["Parkir Luas","Restoran","Panggung Budaya","Akses Ramah Keluarga"]', 0, 'active', 2);

-- 13. BOOKINGS (3 Villa + 1 Wisata)
INSERT INTO `bookings` (`id`, `booking_code`, `customer_id`, `item_type`, `room_id`, `wisata_id`, `voucher_id`, `check_in`, `check_out`, `guests`, `notes`, `subtotal`, `discount_amount`, `service_fee`, `total_price`, `status`, `hold_expires_at`, `created_at`) VALUES
(1, 'TS-VL-261201-001', 1, 'villa', 1, NULL, 1, '2026-11-20', '2026-11-22', 4, 'Check-in sekitar pukul 14:30 WIB.', 3000000.00, 150000.00, 25000.00, 2875000.00, 'completed', NULL, '2026-11-15 10:30:00'),
(2, 'TS-VL-261205-002', 2, 'villa', 2, NULL, NULL, '2026-12-05', '2026-12-07', 4, 'Request perlengkapan api unggun.', 2400000.00, 0.00, 25000.00, 2425000.00, 'confirmed', NULL, '2026-11-24 14:15:00'),
(3, 'TS-VL-261210-003', 3, 'villa', 3, NULL, 2, '2026-12-10', '2026-12-11', 2, NULL, 2000000.00, 50000.00, 25000.00, 1975000.00, 'cancelled', NULL, '2026-11-25 09:00:00'),
(4, 'TS-TR-261212-004', 1, 'wisata', NULL, 2, NULL, '2026-12-12', '2026-12-12', 4, 'Titik kumpul di gerbang utama Kawah Putih pukul 08:00 WIB.', 120000.00, 0.00, 10000.00, 130000.00, 'paid', NULL, '2026-12-01 09:20:00');

-- 14. PAYMENTS
INSERT INTO `payments` (`id`, `booking_id`, `midtrans_order_id`, `midtrans_transaction_id`, `payment_ref`, `amount`, `method`, `payment_type`, `status`, `transaction_status`, `pay_date`, `payment_time`) VALUES
(1, 1, 'TS-VL-261201-001', NULL, 'PAY-TS-261115-001', 2875000.00, 'QRIS', 'qris', 'paid', 'settlement', '2026-11-15 10:35:00', '2026-11-15 10:35:00'),
(2, 2, 'TS-VL-261205-002', NULL, 'PAY-TS-261124-002', 2425000.00, 'Transfer Bank', 'bank_transfer', 'paid', 'settlement', '2026-11-24 14:25:00', '2026-11-24 14:25:00'),
(3, 3, 'TS-VL-261210-003', NULL, 'PAY-TS-261125-003', 1975000.00, 'E-Wallet', 'gopay', 'refunded', 'refund', '2026-11-25 09:05:00', '2026-11-25 09:05:00'),
(4, 4, 'TS-TR-261212-004', NULL, 'PAY-TS-261201-004', 130000.00, 'QRIS', 'qris', 'paid', 'settlement', '2026-12-01 09:25:00', '2026-12-01 09:25:00');

-- 15. CANCELLATIONS (Untuk Booking #3)
INSERT INTO `cancellations` (`id`, `booking_id`, `requested_by_customer_id`, `reason`, `refund_amt`, `status`, `approved_by_user_id`) VALUES
(1, 3, 3, 'Perubahan jadwal dinas mendadak dari kantor.', 1975000.00, 'approved', 2);

-- 16. COMPLAINTS (Untuk Booking #1)
INSERT INTO `complaints` (`id`, `customer_id`, `booking_id`, `subject`, `message`, `status`, `handled_by_user_id`) VALUES
(1, 1, 1, 'Suhu AC Ruang Utama Kurang Dingin', 'Suhu AC sempat terasa hangat saat check-in pertama, namun tim pengelola langsung memperbaiki.', 'resolved', 3);

-- 17. REVIEWS (Untuk Booking #1 yang sudah completed)
INSERT INTO `reviews` (`id`, `booking_id`, `customer_id`, `rating`, `comment`, `reply_comment`, `reply_date`) VALUES
(1, 1, 1, 5, 'Pemandangan matahari terbenam dari teras sangat memuaskan, villa bersih dan terawat.', 'Terima kasih Kak Naufal sudah menginap di Villa Sunset View.', '2026-11-23 09:15:00');

-- 18. COMMISSIONS (Bagi Hasil Booking #1: 10% Platform, 90% Partner)
INSERT INTO `commissions` (`id`, `booking_id`, `partner_id`, `commission_rate`, `earnings_amount`, `platform_share`) VALUES
(1, 1, 1, 10.00, 2587500.00, 287500.00);
