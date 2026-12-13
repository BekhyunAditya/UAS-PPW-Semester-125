-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2026 at 06:41 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `perpustakaan_nusantara`
--

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `ID_BUKU` int(11) NOT NULL,
  `ID_KATEGORI` int(11) NOT NULL,
  `JUDUL_BUKU` varchar(200) NOT NULL,
  `PENULIS_BUKU` varchar(100) NOT NULL,
  `PENERBIT_BUKU` varchar(100) NOT NULL,
  `TAHUN_TERBIT` year(4) DEFAULT NULL,
  `GENRE_BUKU` varchar(100) NOT NULL,
  `STOK_BUKU` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`ID_BUKU`, `ID_KATEGORI`, `JUDUL_BUKU`, `PENULIS_BUKU`, `PENERBIT_BUKU`, `TAHUN_TERBIT`, `GENRE_BUKU`, `STOK_BUKU`) VALUES
(1, 1, 'Belajar Python untuk Pemula', 'Budi Raharjo', 'Informatika', '2023', 'Pemrograman', 5),
(2, 1, 'Dasar-Dasar C++', 'Andi Nugroho', 'Elex Media', '2022', 'Pemrograman', 4),
(3, 2, 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', '2005', 'Drama', 3),
(4, 2, 'Bumi', 'Tere Liye', 'Gramedia', '2014', 'Fantasi', 4),
(5, 3, 'Sejarah Indonesia', 'Ricklefs', 'Gadjah Mada University Press', '2008', 'Sejarah', 2),
(6, 4, 'Matematika Dasar', 'Kanguru', 'Erlangga', '2021', 'Pendidikan', 5);

-- --------------------------------------------------------

--
-- Table structure for table `denda`
--

CREATE TABLE `denda` (
  `ID_DENDA` int(11) NOT NULL,
  `ID_PENGEMBALIAN` int(11) NOT NULL,
  `JUMLAH_HARI_TERLAMBAT` int(11) NOT NULL,
  `JUMLAH_DENDA` decimal(10,2) NOT NULL,
  `STATUS_DENDA` enum('belum_lunas','lunas','','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `denda`
--

INSERT INTO `denda` (`ID_DENDA`, `ID_PENGEMBALIAN`, `JUMLAH_HARI_TERLAMBAT`, `JUMLAH_DENDA`, `STATUS_DENDA`) VALUES
(1, 1, 3, 6000.00, 'belum_lunas');

-- --------------------------------------------------------

--
-- Table structure for table `detail_peminjaman`
--

CREATE TABLE `detail_peminjaman` (
  `ID_DETAIL` int(11) NOT NULL,
  `ID_PEMINJAMAN` int(11) NOT NULL,
  `ID_BUKU` int(11) NOT NULL,
  `TANGGAL_JATUH_TEMPO` datetime DEFAULT NULL,
  `DETAIL_STATUS` enum('dipinjam','dikembalikan','diperpanjang','') NOT NULL,
  `WAKTU_MULAI_AKSES` datetime DEFAULT NULL,
  `WAKTU_AKHIR_AKSES` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_peminjaman`
--

INSERT INTO `detail_peminjaman` (`ID_DETAIL`, `ID_PEMINJAMAN`, `ID_BUKU`, `TANGGAL_JATUH_TEMPO`, `DETAIL_STATUS`, `WAKTU_MULAI_AKSES`, `WAKTU_AKHIR_AKSES`) VALUES
(1, 1, 1, '2026-12-03 00:10:54', 'dipinjam', NULL, NULL),
(2, 1, 2, '2026-12-03 00:10:54', 'dipinjam', NULL, NULL),
(3, 2, 3, '2026-12-03 00:10:54', 'dipinjam', NULL, NULL),
(4, 3, 4, '2026-11-19 00:10:54', 'dikembalikan', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `ID_KATEGORI` int(11) NOT NULL,
  `NAMA_KATEGORI` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`ID_KATEGORI`, `NAMA_KATEGORI`) VALUES
(1, 'Teknologi'),
(2, 'Novel'),
(3, 'Sejarah'),
(4, 'Pendidikan');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `ID_PEMBAYARAN` int(11) NOT NULL,
  `ID_DENDA` int(11) DEFAULT NULL,
  `ID_PERPANJANGAN` int(11) DEFAULT NULL,
  `TANGGAL_PEMBAYARAN` datetime NOT NULL,
  `JUMLAH_BAYAR` decimal(10,2) NOT NULL,
  `METODE_PEMBAYARAN` enum('tunai','transfer','qris','') NOT NULL,
  `REFERENSI_TRANSAKSI` varchar(100) NOT NULL,
  `STATUS_PEMBAYARAN` enum('menunggu','berhasil','gagal','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`ID_PEMBAYARAN`, `ID_DENDA`, `ID_PERPANJANGAN`, `TANGGAL_PEMBAYARAN`, `JUMLAH_BAYAR`, `METODE_PEMBAYARAN`, `REFERENSI_TRANSAKSI`, `STATUS_PEMBAYARAN`) VALUES
(1, 1, NULL, '2026-11-26 00:13:53', 6000.00, 'tunai', 'TRX-DENDA-001', 'berhasil'),
(2, NULL, 1, '2026-11-26 00:13:53', 10000.00, 'transfer', 'TRX-PERPANJANGAN-001', 'berhasil');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `ID_PEMINJAMAN` int(11) NOT NULL,
  `ID_USER` int(11) NOT NULL,
  `TANGGAL_PINJAM` datetime NOT NULL,
  `STATUS_PEMINJAMAN` enum('aktif','selesai','','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`ID_PEMINJAMAN`, `ID_USER`, `TANGGAL_PINJAM`, `STATUS_PEMINJAMAN`) VALUES
(1, 1, '2026-11-26 00:08:14', 'aktif'),
(2, 2, '2026-11-26 00:08:14', 'aktif'),
(3, 3, '2026-11-26 00:08:14', 'selesai');

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `ID_PENGEMBALIAN` int(11) NOT NULL,
  `ID_DETAIL` int(11) NOT NULL,
  `TANGGAL_KEMBALI` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`ID_PENGEMBALIAN`, `ID_DETAIL`, `TANGGAL_KEMBALI`) VALUES
(1, 4, '2026-11-25 00:12:13');

-- --------------------------------------------------------

--
-- Table structure for table `perpanjangan`
--

CREATE TABLE `perpanjangan` (
  `ID_PERPANJANGAN` int(11) NOT NULL,
  `ID_DETAIL` int(11) NOT NULL,
  `TANGGAL_PERPANJANGAN` datetime NOT NULL,
  `BATAS_WAKTU_LAMA` datetime NOT NULL,
  `BATAS_WAKTU_BARU` datetime NOT NULL,
  `BIAYA_PERPANJANGAN` decimal(10,2) NOT NULL,
  `STATUS_PERPANJANGAN` enum('menunggu','berhasil','ditolak','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `perpanjangan`
--

INSERT INTO `perpanjangan` (`ID_PERPANJANGAN`, `ID_DETAIL`, `TANGGAL_PERPANJANGAN`, `BATAS_WAKTU_LAMA`, `BATAS_WAKTU_BARU`, `BIAYA_PERPANJANGAN`, `STATUS_PERPANJANGAN`) VALUES
(1, 1, '2026-11-26 00:13:22', '2026-12-03 00:13:22', '2026-12-10 00:13:22', 10000.00, 'berhasil');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `ID_USER` int(11) NOT NULL,
  `NAMA_USER` varchar(100) NOT NULL,
  `EMAIL_USER` varchar(100) NOT NULL,
  `PASSWORD_USER` varchar(255) NOT NULL,
  `ALAMAT_USER` text DEFAULT NULL,
  `NO_TELEPON` varchar(20) DEFAULT NULL,
  `ROLE_USER` enum('anggota','admin','petugas','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`ID_USER`, `NAMA_USER`, `EMAIL_USER`, `PASSWORD_USER`, `ALAMAT_USER`, `NO_TELEPON`, `ROLE_USER`) VALUES
(1, 'Andi Pratama', 'andi@gmail.com', 'password123', 'Denpasar', '081234567801', 'anggota'),
(2, 'Budi Santoso', 'budi@gmail.com', 'password123', 'Bandung', '081234567802', 'anggota'),
(3, 'Citra Lestari', 'citra@gmail.com', 'password123', 'Jakarta', '081234567803', 'anggota');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`ID_BUKU`),
  ADD KEY `ID_KATEGORI` (`ID_KATEGORI`);

--
-- Indexes for table `denda`
--
ALTER TABLE `denda`
  ADD PRIMARY KEY (`ID_DENDA`),
  ADD UNIQUE KEY `ID_PENGEMBALIAN` (`ID_PENGEMBALIAN`);

--
-- Indexes for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD PRIMARY KEY (`ID_DETAIL`),
  ADD KEY `ID_PEMINJAMAN` (`ID_PEMINJAMAN`),
  ADD KEY `ID_BUKU` (`ID_BUKU`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`ID_KATEGORI`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`ID_PEMBAYARAN`),
  ADD KEY `ID_DENDA` (`ID_DENDA`),
  ADD KEY `ID_PERPANJANGAN` (`ID_PERPANJANGAN`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`ID_PEMINJAMAN`),
  ADD KEY `ID_USER` (`ID_USER`),
  ADD KEY `ID_USER_2` (`ID_USER`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`ID_PENGEMBALIAN`),
  ADD UNIQUE KEY `ID_DETAIL` (`ID_DETAIL`);

--
-- Indexes for table `perpanjangan`
--
ALTER TABLE `perpanjangan`
  ADD PRIMARY KEY (`ID_PERPANJANGAN`),
  ADD KEY `ID_DETAIL` (`ID_DETAIL`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`ID_USER`),
  ADD UNIQUE KEY `EMAIL_USER` (`EMAIL_USER`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `ID_BUKU` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `denda`
--
ALTER TABLE `denda`
  MODIFY `ID_DENDA` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  MODIFY `ID_DETAIL` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `ID_KATEGORI` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `ID_PEMBAYARAN` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `ID_PEMINJAMAN` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `ID_PENGEMBALIAN` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `perpanjangan`
--
ALTER TABLE `perpanjangan`
  MODIFY `ID_PERPANJANGAN` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `ID_USER` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `buku`
--
ALTER TABLE `buku`
  ADD CONSTRAINT `buku_ibfk_1` FOREIGN KEY (`ID_KATEGORI`) REFERENCES `kategori` (`ID_KATEGORI`) ON UPDATE CASCADE;

--
-- Constraints for table `denda`
--
ALTER TABLE `denda`
  ADD CONSTRAINT `fk_denda_pengembalian` FOREIGN KEY (`ID_PENGEMBALIAN`) REFERENCES `pengembalian` (`ID_PENGEMBALIAN`) ON UPDATE CASCADE;

--
-- Constraints for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD CONSTRAINT `fk_detail_buku` FOREIGN KEY (`ID_BUKU`) REFERENCES `buku` (`ID_BUKU`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_peminjaman` FOREIGN KEY (`ID_PEMINJAMAN`) REFERENCES `peminjaman` (`ID_PEMINJAMAN`) ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_denda` FOREIGN KEY (`ID_DENDA`) REFERENCES `denda` (`ID_DENDA`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_perpanjangan` FOREIGN KEY (`ID_PERPANJANGAN`) REFERENCES `perpanjangan` (`ID_PERPANJANGAN`) ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`ID_USER`) REFERENCES `user` (`ID_USER`) ON UPDATE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_pengembalian_detail` FOREIGN KEY (`ID_DETAIL`) REFERENCES `detail_peminjaman` (`ID_DETAIL`) ON UPDATE CASCADE;

--
-- Constraints for table `perpanjangan`
--
ALTER TABLE `perpanjangan`
  ADD CONSTRAINT `fk_perpanjangan_detail` FOREIGN KEY (`ID_DETAIL`) REFERENCES `detail_peminjaman` (`ID_DETAIL`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
