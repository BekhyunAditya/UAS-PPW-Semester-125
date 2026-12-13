-- =========================================================================
-- DATABASE SCHEMA: TRIPSTAY (RESERVASI VILLA & DESTINASI WISATA)
-- Engine: MySQL 8.x / MariaDB InnoDB (UTF8MB4)
-- Catatan: Mempertahankan 17 tabel inti ERD Basis Data + 1 tabel wisata_destinations
--          + tabel personal_access_tokens untuk integrasi Laravel Sanctum.
-- =========================================================================

CREATE DATABASE IF NOT EXISTS `db_tripstay`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `db_tripstay`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `personal_access_tokens`;
DROP TABLE IF EXISTS `commissions`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `cancellations`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `room_inventory`;
DROP TABLE IF EXISTS `wisata_destinations`;
DROP TABLE IF EXISTS `hotel_facilities`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `hotel_photos`;
DROP TABLE IF EXISTS `hotels`;
DROP TABLE IF EXISTS `vouchers`;
DROP TABLE IF EXISTS `partners`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `facilities`;
DROP TABLE IF EXISTS `roles`;
SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------------------
-- GELOMBANG 1: TABEL INDUK (MASTER)
-- -------------------------------------------------------------------------

CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name` ENUM('Customer', 'Partner', 'Admin', 'Super_Admin', 'Customer_Support') NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `facilities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `type` VARCHAR(50) NOT NULL COMMENT 'Contoh: Umum, Kamar, Rekreasi, Kuliner, Olahraga, Bisnis',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- GELOMBANG 2: AUTENTIKASI PENGGUNA & TOKEN SANCTUM
-- -------------------------------------------------------------------------

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL COMMENT 'Simpan hash password_hash() / bcrypt Laravel',
  `phone` VARCHAR(20) DEFAULT NULL,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_id` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` VARCHAR(255) NOT NULL,
  `tokenable_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `abilities` TEXT DEFAULT NULL,
  `last_used_at` TIMESTAMP NULL DEFAULT NULL,
  `expires_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pat_token` (`token`),
  KEY `idx_pat_tokenable` (`tokenable_type`, `tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- GELOMBANG 3: PROFIL PENGGUNA & VOUCHER
-- -------------------------------------------------------------------------

CREATE TABLE `customers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `point_balance` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_user_id` (`user_id`),
  CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `partners` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `company_name` VARCHAR(150) NOT NULL,
  `verify_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  `verified_by_admin_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_partners_user_id` (`user_id`),
  KEY `idx_partners_verified_by` (`verified_by_admin_id`),
  CONSTRAINT `fk_partners_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_partners_verified_by_admin` FOREIGN KEY (`verified_by_admin_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vouchers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `title` VARCHAR(150) DEFAULT NULL,
  `subtitle` VARCHAR(255) DEFAULT NULL,
  `discount_type` ENUM('fixed', 'percent') NOT NULL DEFAULT 'fixed',
  `discount` DECIMAL(12, 2) NOT NULL COMMENT 'Nominal rupiah atau persentase sesuai discount_type',
  `max_discount` DECIMAL(12, 2) DEFAULT NULL,
  `min_booking` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('active', 'draft', 'inactive') NOT NULL DEFAULT 'active',
  `created_by_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vouchers_code` (`code`),
  KEY `idx_vouchers_created_by` (`created_by_id`),
  CONSTRAINT `fk_vouchers_created_by` FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- GELOMBANG 4: PROPERTI VILLA / HOTEL & DESTINASI WISATA
-- -------------------------------------------------------------------------

CREATE TABLE `hotels` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `partner_id` BIGINT UNSIGNED NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `property_type` ENUM('villa', 'hotel') NOT NULL DEFAULT 'villa',
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `address` TEXT NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `region` VARCHAR(100) DEFAULT NULL,
  `bedrooms` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `max_guests` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'active', 'inactive', 'rejected') NOT NULL DEFAULT 'pending',
  `verified_by_admin_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hotels_slug` (`slug`),
  KEY `idx_hotels_partner_id` (`partner_id`),
  KEY `idx_hotels_city` (`city`),
  KEY `idx_hotels_type_status` (`property_type`, `status`),
  KEY `idx_hotels_verified_by` (`verified_by_admin_id`),
  CONSTRAINT `fk_hotels_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_hotels_verified_by_admin` FOREIGN KEY (`verified_by_admin_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wisata_destinations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `partner_id` BIGINT UNSIGNED NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `location` VARCHAR(150) NOT NULL,
  `region` VARCHAR(100) NOT NULL,
  `ticket_price` DECIMAL(12, 2) NOT NULL,
  `open_hours` VARCHAR(60) NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `facilities_json` TEXT DEFAULT NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'active', 'inactive', 'rejected') NOT NULL DEFAULT 'active',
  `verified_by_admin_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wisata_slug` (`slug`),
  KEY `idx_wisata_partner_id` (`partner_id`),
  KEY `idx_wisata_region_status` (`region`, `status`),
  KEY `idx_wisata_verified_by` (`verified_by_admin_id`),
  CONSTRAINT `fk_wisata_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_wisata_verified_by_admin` FOREIGN KEY (`verified_by_admin_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- GELOMBANG 5: DETAIL VILLA / HOTEL & UNIT KAMAR
-- -------------------------------------------------------------------------

CREATE TABLE `hotel_photos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hotel_id` BIGINT UNSIGNED NOT NULL,
  `photo_url` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hotel_photos_hotel_id` (`hotel_id`),
  CONSTRAINT `fk_hotel_photos_hotel` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rooms` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hotel_id` BIGINT UNSIGNED NOT NULL,
  `room_name` VARCHAR(100) NOT NULL,
  `room_type` VARCHAR(50) NOT NULL COMMENT 'Contoh: Entire Villa, Deluxe Suite, Private Cabin',
  `base_price` DECIMAL(12, 2) NOT NULL,
  `capacity` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rooms_hotel_id` (`hotel_id`),
  CONSTRAINT `fk_rooms_hotel` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hotel_facilities` (
  `hotel_id` BIGINT UNSIGNED NOT NULL,
  `facility_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`hotel_id`, `facility_id`),
  KEY `idx_hotel_facilities_facility_id` (`facility_id`),
  CONSTRAINT `fk_hotel_facilities_hotel` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_hotel_facilities_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- GELOMBANG 6: INVENTORI HARIAN & TRANSAKSI BOOKING (VILLA & WISATA)
-- -------------------------------------------------------------------------

CREATE TABLE `room_inventory` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `date` DATE NOT NULL,
  `available_qty` INT UNSIGNED NOT NULL DEFAULT 0,
  `price` DECIMAL(12, 2) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_room_inventory_room_date` (`room_id`, `date`),
  CONSTRAINT `fk_room_inventory_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bookings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(40) NOT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `item_type` ENUM('villa', 'wisata') NOT NULL DEFAULT 'villa',
  `room_id` BIGINT UNSIGNED DEFAULT NULL,
  `wisata_id` BIGINT UNSIGNED DEFAULT NULL,
  `voucher_id` BIGINT UNSIGNED DEFAULT NULL,
  `check_in` DATE NOT NULL,
  `check_out` DATE NOT NULL,
  `guests` INT UNSIGNED NOT NULL DEFAULT 1,
  `notes` TEXT DEFAULT NULL,
  `subtotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `service_fee` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `total_price` DECIMAL(12, 2) NOT NULL,
  `status` ENUM('pending', 'paid', 'confirmed', 'checked_in', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `hold_expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bookings_booking_code` (`booking_code`),
  KEY `idx_bookings_customer_id` (`customer_id`),
  KEY `idx_bookings_room_id` (`room_id`),
  KEY `idx_bookings_wisata_id` (`wisata_id`),
  KEY `idx_bookings_voucher_id` (`voucher_id`),
  KEY `idx_bookings_dates_status` (`item_type`, `status`, `check_in`, `check_out`),
  CONSTRAINT `fk_bookings_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bookings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bookings_wisata` FOREIGN KEY (`wisata_id`) REFERENCES `wisata_destinations` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_bookings_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- GELOMBANG 7: PEMBAYARAN, PEMBATALAN, ULASAN, KOMPLAIN & KOMISI
-- -------------------------------------------------------------------------

CREATE TABLE `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `midtrans_order_id` VARCHAR(100) DEFAULT NULL,
  `midtrans_transaction_id` VARCHAR(100) DEFAULT NULL,
  `payment_ref` VARCHAR(80) DEFAULT NULL,
  `amount` DECIMAL(12, 2) NOT NULL,
  `method` VARCHAR(50) DEFAULT NULL COMMENT 'Contoh: Transfer Bank, E-Wallet, Kartu Kredit, QRIS',
  `payment_type` VARCHAR(50) DEFAULT NULL COMMENT 'Tipe pembayaran Midtrans: bank_transfer, qris, gopay, credit_card, dll',
  `status` ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
  `transaction_status` VARCHAR(30) NOT NULL DEFAULT 'pending' COMMENT 'Status transaksi resmi dari Midtrans',
  `fraud_status` VARCHAR(30) DEFAULT NULL COMMENT 'Status FDS Midtrans (accept, challenge, deny)',
  `snap_token` VARCHAR(255) DEFAULT NULL COMMENT 'Token Snap Midtrans untuk pembayaran',
  `pay_date` DATETIME DEFAULT NULL,
  `payment_time` DATETIME DEFAULT NULL COMMENT 'Waktu transaksi/settlement dari Midtrans',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_midtrans_order_id` (`midtrans_order_id`),
  UNIQUE KEY `uq_payments_midtrans_trx_id` (`midtrans_transaction_id`),
  UNIQUE KEY `uq_payments_ref` (`payment_ref`),
  KEY `idx_payments_booking_id` (`booking_id`),
  KEY `idx_payments_booking_trx_status` (`booking_id`, `transaction_status`),
  KEY `idx_payments_trx_status` (`transaction_status`),
  CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cancellations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `requested_by_customer_id` BIGINT UNSIGNED NOT NULL,
  `reason` TEXT NOT NULL,
  `refund_amt` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `approved_by_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cancellations_booking_id` (`booking_id`),
  KEY `idx_cancellations_customer` (`requested_by_customer_id`),
  KEY `idx_cancellations_approved_by` (`approved_by_user_id`),
  CONSTRAINT `fk_cancellations_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_cancellations_customer` FOREIGN KEY (`requested_by_customer_id`) REFERENCES `customers` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_cancellations_approved_by` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `complaints` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `subject` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
  `handled_by_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_complaints_customer` (`customer_id`),
  KEY `idx_complaints_booking` (`booking_id`),
  KEY `idx_complaints_handled_by` (`handled_by_user_id`),
  CONSTRAINT `fk_complaints_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_complaints_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_complaints_handled_by` FOREIGN KEY (`handled_by_user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL COMMENT 'Skala 1 sampai 5',
  `comment` TEXT DEFAULT NULL,
  `reply_comment` TEXT DEFAULT NULL,
  `reply_date` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reviews_booking_id` (`booking_id`),
  KEY `idx_reviews_customer` (`customer_id`),
  CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `commissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `partner_id` BIGINT UNSIGNED NOT NULL,
  `commission_rate` DECIMAL(5, 2) NOT NULL COMMENT 'Persentase komisi platform, misal 10.00 (%)',
  `earnings_amount` DECIMAL(12, 2) NOT NULL COMMENT 'Pendapatan bersih diterima Partner',
  `platform_share` DECIMAL(12, 2) NOT NULL COMMENT 'Potongan komisi untuk Platform',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_commissions_booking_id` (`booking_id`),
  KEY `idx_commissions_partner` (`partner_id`),
  CONSTRAINT `fk_commissions_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_commissions_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
