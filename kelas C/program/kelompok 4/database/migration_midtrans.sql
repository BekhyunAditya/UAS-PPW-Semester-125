-- =========================================================================
-- MIGRATION: PERSIAPAN INTEGRASI PAYMENT GATEWAY MIDTRANS
-- Database: db_tripstay (MySQL 8.x / MariaDB InnoDB)
-- Tujuan: Menambahkan dukungan Midtrans pada tabel `payments` tanpa merusak
--         data lama dan fitur website yang sudah berjalan.
-- =========================================================================

USE `db_tripstay`;

-- 1. Ubah relasi booking_id dari 1:1 (UNIQUE) menjadi 1:N (INDEX biasa)
--    agar satu booking dapat memiliki riwayat percobaan pembayaran ulang.
ALTER TABLE `payments`
  DROP FOREIGN KEY `fk_payments_booking`,
  DROP INDEX `uq_payments_booking_id`,
  ADD KEY `idx_payments_booking_id` (`booking_id`),
  ADD CONSTRAINT `fk_payments_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE;

-- 2. Tambah kolom & index untuk kebutuhan Midtrans
ALTER TABLE `payments`
  MODIFY COLUMN `method` VARCHAR(50) DEFAULT NULL COMMENT 'Contoh: Transfer Bank, E-Wallet, Kartu Kredit, QRIS',
  ADD COLUMN `midtrans_order_id` VARCHAR(100) DEFAULT NULL AFTER `booking_id`,
  ADD COLUMN `midtrans_transaction_id` VARCHAR(100) DEFAULT NULL AFTER `midtrans_order_id`,
  ADD COLUMN `payment_type` VARCHAR(50) DEFAULT NULL COMMENT 'Tipe pembayaran Midtrans: bank_transfer, qris, gopay, credit_card, dll' AFTER `method`,
  ADD COLUMN `transaction_status` ENUM(
    'pending',
    'settlement',
    'capture',
    'expire',
    'cancel',
    'deny',
    'refund',
    'partial_refund'
  ) NOT NULL DEFAULT 'pending' COMMENT 'Status transaksi resmi dari Midtrans' AFTER `status`,
  ADD COLUMN `fraud_status` VARCHAR(30) DEFAULT NULL COMMENT 'Status FDS Midtrans (accept, challenge, deny)' AFTER `transaction_status`,
  ADD COLUMN `snap_token` VARCHAR(255) DEFAULT NULL COMMENT 'Token Snap Midtrans untuk pembayaran' AFTER `fraud_status`,
  ADD COLUMN `payment_time` DATETIME DEFAULT NULL COMMENT 'Waktu transaksi/settlement dari Midtrans' AFTER `pay_date`,
  ADD UNIQUE KEY `uq_payments_midtrans_order_id` (`midtrans_order_id`),
  ADD UNIQUE KEY `uq_payments_midtrans_trx_id` (`midtrans_transaction_id`),
  ADD KEY `idx_payments_booking_trx_status` (`booking_id`, `transaction_status`),
  ADD KEY `idx_payments_trx_status` (`transaction_status`);

-- 3. Sinkronisasi data lama agar selaras dengan kolom baru
UPDATE `payments`
SET
  `transaction_status` = CASE `status`
    WHEN 'paid' THEN 'settlement'
    WHEN 'failed' THEN 'deny'
    WHEN 'refunded' THEN 'refund'
    ELSE 'pending'
  END,
  `payment_time` = COALESCE(`payment_time`, `pay_date`),
  `payment_type` = COALESCE(`payment_type`, CASE
    WHEN LOWER(`method`) = 'qris' THEN 'qris'
    WHEN LOWER(`method`) = 'transfer bank' THEN 'bank_transfer'
    WHEN LOWER(`method`) = 'e-wallet' THEN 'gopay'
    WHEN LOWER(`method`) = 'kartu kredit' THEN 'credit_card'
    ELSE NULL
  END);
