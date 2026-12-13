-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 06:30 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kleanly`
--
-- Catatan perubahan (login Google): tabel `users` memiliki kolom `google_id`, serta
-- `password_hash` dan `no_hp` boleh kosong (akun yang dibuat lewat Google tidak punya
-- password dan belum tentu punya nomor HP; pelanggan bisa melengkapi di halaman Profil).
--

CREATE DATABASE IF NOT EXISTS `kleanly` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `kleanly`;

-- --------------------------------------------------------

--
-- Table structure for table `alat`
--

CREATE TABLE `alat` (
  `id` int(11) NOT NULL,
  `nama` varchar(64) DEFAULT NULL,
  `kode_aset` varchar(64) NOT NULL,
  `tanggal_beli` date DEFAULT NULL,
  `harga_perolehan` decimal(18,3) DEFAULT NULL,
  `tarif_pakai` decimal(18,3) DEFAULT NULL,
  `status_aset` enum('aktif','perawatan','rusak','hilang') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `area`
--

CREATE TABLE `area` (
  `id` int(11) NOT NULL,
  `nama` varchar(64) DEFAULT NULL,
  `harga_per_unit` decimal(18,3) DEFAULT NULL,
  `durasi_menit_per_unit` int(11) DEFAULT NULL,
  `aktif` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bahan`
--

CREATE TABLE `bahan` (
  `id` int(11) NOT NULL,
  `nama` varchar(64) NOT NULL,
  `satuan` int(11) DEFAULT NULL,
  `stok` decimal(18,3) DEFAULT NULL,
  `stok_minimum` decimal(18,3) DEFAULT NULL,
  `harga_per_satuan` decimal(18,3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `biaya_operasional`
--

CREATE TABLE `biaya_operasional` (
  `id` int(11) NOT NULL,
  `periode` varchar(6) DEFAULT NULL,
  `kategori` enum('sewa_kantor','listrik_air','internet','perlengkapan_kantor','lainnya') DEFAULT NULL,
  `jumlah` decimal(18,3) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `dicatat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `karyawan`
--

CREATE TABLE `karyawan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nama` varchar(64) NOT NULL,
  `no_hp` varchar(32) DEFAULT NULL,
  `kode_karyawan` varchar(64) NOT NULL,
  `jabatan` enum('ketua_tim','petugas','staf_kantor') DEFAULT NULL,
  `status_kepegawaian` enum('tetap','kontrak','paruh_waktu') DEFAULT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `gaji_pokok` decimal(18,3) NOT NULL,
  `tunjangan_transport` decimal(18,3) DEFAULT NULL,
  `tunjangan_jabatan` decimal(18,3) DEFAULT NULL,
  `aktif` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `layanan`
--

CREATE TABLE `layanan` (
  `id` int(11) NOT NULL,
  `nama` varchar(64) DEFAULT NULL,
  `jenis_tempat` enum('rumah','kantor','acara') DEFAULT NULL,
  `metode_hitung` enum('paket','per_area','per_m2','per_jam_orang') DEFAULT NULL,
  `tarif_dasar` decimal(18,3) DEFAULT NULL,
  `durasi_menit` int(11) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `aktif` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `jenis` enum('penuh','dp','pelunasan') DEFAULT NULL,
  `metode` varchar(32) DEFAULT NULL,
  `jumlah` int(11) DEFAULT NULL,
  `status` enum('menunggu','dikonfirmasi','ditolak','batal') DEFAULT NULL,
  `dikonfirmasi_oleh` int(11) NOT NULL,
  `dibayar_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembelian_bahan`
--

CREATE TABLE `pembelian_bahan` (
  `id` int(11) NOT NULL,
  `bahan_id` int(11) NOT NULL,
  `tanggal` date DEFAULT NULL,
  `pemasok` varchar(64) DEFAULT NULL,
  `jumlah` decimal(18,3) DEFAULT NULL,
  `harga_satuan` decimal(18,3) DEFAULT NULL,
  `total` decimal(18,3) DEFAULT NULL,
  `dicatat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman_alat`
--

CREATE TABLE `peminjaman_alat` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `alat_id` int(11) NOT NULL,
  `karyawan_id` int(11) NOT NULL,
  `status` enum('dialokasikan','dipinjamkan','dikembalikan','hilang','dibatalakan') DEFAULT NULL,
  `dialokasikan_pada` datetime DEFAULT NULL,
  `dipinjam_pada` datetime DEFAULT NULL,
  `batas_kembali` datetime DEFAULT NULL,
  `dikembalikan_pada` datetime DEFAULT NULL,
  `kondisi_keluar` enum('baik','rusak') DEFAULT NULL,
  `kondisi_kembali` enum('baik','rusak') DEFAULT NULL,
  `biaya_pakai` decimal(18,3) DEFAULT NULL,
  `dicatat_oleh` int(11) NOT NULL,
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `kunci` varchar(64) NOT NULL,
  `nilai` varchar(64) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengeluaran_bahan`
--

CREATE TABLE `pengeluaran_bahan` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `bahan_id` int(11) NOT NULL,
  `jumlah` decimal(18,3) DEFAULT NULL,
  `harga_satuan` decimal(18,3) DEFAULT NULL,
  `biaya` decimal(18,3) DEFAULT NULL,
  `dikeluarkan_oleh` int(11) NOT NULL,
  `dikeluarkan_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `penugasan`
--

CREATE TABLE `penugasan` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `karyawan_id` int(11) NOT NULL,
  `peran_tim` enum('ketua','anggota') DEFAULT NULL,
  `bobot` decimal(18,3) DEFAULT NULL,
  `insentif` decimal(18,3) DEFAULT NULL,
  `bonus_kepuasan` decimal(18,3) DEFAULT NULL,
  `ditugaskan_oleh` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id` int(11) NOT NULL,
  `kode` varchar(64) NOT NULL,
  `pelanggan_id` int(11) NOT NULL,
  `layanan_id` int(11) NOT NULL,
  `tingkat_kotor_id` int(11) NOT NULL,
  `faktor_kotor` decimal(9,3) DEFAULT NULL,
  `luas_m2` decimal(9,3) DEFAULT NULL,
  `jumlah_petugas` int(11) DEFAULT NULL,
  `jam_kerja` decimal(9,3) DEFAULT NULL,
  `zona_transport` int(11) DEFAULT NULL,
  `butuh_sampah` tinyint(1) DEFAULT NULL,
  `biaya_tambahan` decimal(18,3) DEFAULT NULL,
  `skema_bayar` enum('penuh_di_muka','dp_pelunasan') DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai_estimasi` time DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `subtotal` decimal(18,3) DEFAULT NULL,
  `total_harga` decimal(18,3) DEFAULT NULL,
  `status` enum('menunggu_pembayaran','dibayar','ditugaskan','dikerjakan','selesai','dibatalkan') DEFAULT NULL,
  `biaya_bahan` decimal(18,3) DEFAULT NULL,
  `biaya_alat` decimal(18,3) DEFAULT NULL,
  `pool_insentif` decimal(18,3) DEFAULT NULL,
  `mulai_pada` datetime DEFAULT NULL,
  `selesai_pada` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pesanan_area`
--

CREATE TABLE `pesanan_area` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `area_id` int(11) NOT NULL,
  `jumlah` int(11) DEFAULT NULL,
  `harga_satuan` decimal(18,3) DEFAULT NULL,
  `subtotal` decimal(18,3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `potongan_gaji`
--

CREATE TABLE `potongan_gaji` (
  `id` int(11) NOT NULL,
  `karyawan_id` int(11) NOT NULL,
  `periode` varchar(6) DEFAULT NULL,
  `jenis` enum('kerusakan_alat','kehilangan_alat','lainnya') DEFAULT NULL,
  `jumlah` decimal(18,3) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `peminjaman_alat_id` int(11) DEFAULT NULL,
  `status` enum('diusulkan','disetujui','ditolak') DEFAULT NULL,
  `diputuskan_oleh` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resep_bahan`
--

CREATE TABLE `resep_bahan` (
  `id` int(11) NOT NULL,
  `layanan_id` int(11) DEFAULT NULL,
  `area_id` int(11) DEFAULT NULL,
  `bahan_id` int(11) NOT NULL,
  `jumlah_per_unit` decimal(18,3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_status`
--

CREATE TABLE `riwayat_status` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `status_lama` enum('menunggu_pembayaran','dibayar','ditugaskan','dikerjakan','selesai','dibatalkan') DEFAULT NULL,
  `status_baru` enum('menunggu_pembayaran','dibayar','ditugaskan','dikerjakan','selesai','dibatalkan') DEFAULT NULL,
  `diubah_oleh` int(11) NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `slip_gaji`
--

CREATE TABLE `slip_gaji` (
  `id` int(11) NOT NULL,
  `karyawan_id` int(11) NOT NULL,
  `periode` varchar(6) DEFAULT NULL,
  `gaji_pokok` decimal(18,3) DEFAULT NULL,
  `tunjangan_transport` decimal(18,3) DEFAULT NULL,
  `tunjangan_jabatan` decimal(18,3) DEFAULT NULL,
  `total_insentif` decimal(18,3) DEFAULT NULL,
  `total_bonus` decimal(18,3) DEFAULT NULL,
  `total_potongan` decimal(18,3) DEFAULT NULL,
  `gaji_diterima` decimal(18,3) DEFAULT NULL,
  `status` enum('draft','dibayar') DEFAULT NULL,
  `dibayar_pada` datetime DEFAULT NULL,
  `dibuat_oleh` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tingkat_kotor`
--

CREATE TABLE `tingkat_kotor` (
  `id` int(11) NOT NULL,
  `nama` varchar(64) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `pengali_harga` decimal(9,3) DEFAULT NULL,
  `pengali_bahan` decimal(9,3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ulasan`
--

CREATE TABLE `ulasan` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `pelanggan_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `komentar` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `nama` varchar(64) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `no_hp` varchar(32) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `google_id` varchar(64) DEFAULT NULL,
  `role` enum('pelanggan','admin','petugas') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alat`
--
ALTER TABLE `alat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_aset` (`kode_aset`);

--
-- Indexes for table `area`
--
ALTER TABLE `area`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bahan`
--
ALTER TABLE `bahan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indexes for table `biaya_operasional`
--
ALTER TABLE `biaya_operasional`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dicatat_oleh` (`dicatat_oleh`);

--
-- Indexes for table `karyawan`
--
ALTER TABLE `karyawan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_karyawan` (`kode_karyawan`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `layanan`
--
ALTER TABLE `layanan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `dikonfirmasi_oleh` (`dikonfirmasi_oleh`);

--
-- Indexes for table `pembelian_bahan`
--
ALTER TABLE `pembelian_bahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bahan_id` (`bahan_id`),
  ADD KEY `dicatat_oleh` (`dicatat_oleh`);

--
-- Indexes for table `peminjaman_alat`
--
ALTER TABLE `peminjaman_alat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `alat_id` (`alat_id`),
  ADD KEY `karyawan_id` (`karyawan_id`),
  ADD KEY `dicatat_oleh` (`dicatat_oleh`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`kunci`);

--
-- Indexes for table `pengeluaran_bahan`
--
ALTER TABLE `pengeluaran_bahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `bahan_id` (`bahan_id`),
  ADD KEY `dikeluarkan_oleh` (`dikeluarkan_oleh`);

--
-- Indexes for table `penugasan`
--
ALTER TABLE `penugasan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `karyawan_id` (`karyawan_id`),
  ADD KEY `ditugaskan_oleh` (`ditugaskan_oleh`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD KEY `pelanggan_id` (`pelanggan_id`),
  ADD KEY `layanan_id` (`layanan_id`),
  ADD KEY `tingkat_kotor_id` (`tingkat_kotor_id`);

--
-- Indexes for table `pesanan_area`
--
ALTER TABLE `pesanan_area`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `area_id` (`area_id`);

--
-- Indexes for table `potongan_gaji`
--
ALTER TABLE `potongan_gaji`
  ADD PRIMARY KEY (`id`),
  ADD KEY `karyawan_id` (`karyawan_id`),
  ADD KEY `peminjaman_alat_id` (`peminjaman_alat_id`),
  ADD KEY `diputuskan_oleh` (`diputuskan_oleh`);

--
-- Indexes for table `resep_bahan`
--
ALTER TABLE `resep_bahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `layanan_id` (`layanan_id`),
  ADD KEY `area_id` (`area_id`),
  ADD KEY `bahan_id` (`bahan_id`);

--
-- Indexes for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `diubah_oleh` (`diubah_oleh`);

--
-- Indexes for table `slip_gaji`
--
ALTER TABLE `slip_gaji`
  ADD PRIMARY KEY (`id`),
  ADD KEY `karyawan_id` (`karyawan_id`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `tingkat_kotor`
--
ALTER TABLE `tingkat_kotor`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indexes for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `pelanggan_id` (`pelanggan_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_id` (`google_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alat`
--
ALTER TABLE `alat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `area`
--
ALTER TABLE `area`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bahan`
--
ALTER TABLE `bahan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `biaya_operasional`
--
ALTER TABLE `biaya_operasional`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `karyawan`
--
ALTER TABLE `karyawan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `layanan`
--
ALTER TABLE `layanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembelian_bahan`
--
ALTER TABLE `pembelian_bahan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `peminjaman_alat`
--
ALTER TABLE `peminjaman_alat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengeluaran_bahan`
--
ALTER TABLE `pengeluaran_bahan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penugasan`
--
ALTER TABLE `penugasan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pesanan_area`
--
ALTER TABLE `pesanan_area`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `potongan_gaji`
--
ALTER TABLE `potongan_gaji`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resep_bahan`
--
ALTER TABLE `resep_bahan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `slip_gaji`
--
ALTER TABLE `slip_gaji`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tingkat_kotor`
--
ALTER TABLE `tingkat_kotor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `biaya_operasional`
--
ALTER TABLE `biaya_operasional`
  ADD CONSTRAINT `biaya_operasional_ibfk_1` FOREIGN KEY (`dicatat_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `karyawan`
--
ALTER TABLE `karyawan`
  ADD CONSTRAINT `karyawan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`dikonfirmasi_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `pembelian_bahan`
--
ALTER TABLE `pembelian_bahan`
  ADD CONSTRAINT `pembelian_bahan_ibfk_1` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  ADD CONSTRAINT `pembelian_bahan_ibfk_2` FOREIGN KEY (`dicatat_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `peminjaman_alat`
--
ALTER TABLE `peminjaman_alat`
  ADD CONSTRAINT `peminjaman_alat_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `peminjaman_alat_ibfk_2` FOREIGN KEY (`alat_id`) REFERENCES `alat` (`id`),
  ADD CONSTRAINT `peminjaman_alat_ibfk_3` FOREIGN KEY (`karyawan_id`) REFERENCES `karyawan` (`id`),
  ADD CONSTRAINT `peminjaman_alat_ibfk_4` FOREIGN KEY (`dicatat_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `pengeluaran_bahan`
--
ALTER TABLE `pengeluaran_bahan`
  ADD CONSTRAINT `pengeluaran_bahan_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `pengeluaran_bahan_ibfk_2` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  ADD CONSTRAINT `pengeluaran_bahan_ibfk_3` FOREIGN KEY (`dikeluarkan_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `penugasan`
--
ALTER TABLE `penugasan`
  ADD CONSTRAINT `penugasan_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `penugasan_ibfk_2` FOREIGN KEY (`karyawan_id`) REFERENCES `karyawan` (`id`),
  ADD CONSTRAINT `penugasan_ibfk_3` FOREIGN KEY (`ditugaskan_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`pelanggan_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `pesanan_ibfk_2` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`),
  ADD CONSTRAINT `pesanan_ibfk_3` FOREIGN KEY (`tingkat_kotor_id`) REFERENCES `tingkat_kotor` (`id`);

--
-- Constraints for table `pesanan_area`
--
ALTER TABLE `pesanan_area`
  ADD CONSTRAINT `pesanan_area_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `pesanan_area_ibfk_2` FOREIGN KEY (`area_id`) REFERENCES `area` (`id`);

--
-- Constraints for table `potongan_gaji`
--
ALTER TABLE `potongan_gaji`
  ADD CONSTRAINT `potongan_gaji_ibfk_1` FOREIGN KEY (`karyawan_id`) REFERENCES `karyawan` (`id`),
  ADD CONSTRAINT `potongan_gaji_ibfk_2` FOREIGN KEY (`peminjaman_alat_id`) REFERENCES `peminjaman_alat` (`id`),
  ADD CONSTRAINT `potongan_gaji_ibfk_3` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `resep_bahan`
--
ALTER TABLE `resep_bahan`
  ADD CONSTRAINT `resep_bahan_ibfk_1` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`),
  ADD CONSTRAINT `resep_bahan_ibfk_2` FOREIGN KEY (`area_id`) REFERENCES `area` (`id`),
  ADD CONSTRAINT `resep_bahan_ibfk_3` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`);

--
-- Constraints for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD CONSTRAINT `riwayat_status_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `riwayat_status_ibfk_2` FOREIGN KEY (`diubah_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `slip_gaji`
--
ALTER TABLE `slip_gaji`
  ADD CONSTRAINT `slip_gaji_ibfk_1` FOREIGN KEY (`karyawan_id`) REFERENCES `karyawan` (`id`),
  ADD CONSTRAINT `slip_gaji_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`);

--
-- Constraints for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `ulasan_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `ulasan_ibfk_2` FOREIGN KEY (`pelanggan_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
