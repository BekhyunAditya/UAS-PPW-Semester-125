-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2026 at 06:48 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_dapurnusantara`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookmarks`
--

CREATE TABLE `bookmarks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `recipe_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookmarks`
--

INSERT INTO `bookmarks` (`id`, `user_id`, `recipe_id`, `created_at`) VALUES
(1, 2, 3, '2026-12-01 08:03:48');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Nusantara', 'nusantara'),
(2, 'Dessert', 'dessert'),
(3, 'Western', 'western');

-- --------------------------------------------------------

--
-- Table structure for table `recipes`
--

CREATE TABLE `recipes` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `author_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `ingredients` text NOT NULL,
  `instructions` text NOT NULL,
  `cooking_time_minutes` int(11) NOT NULL DEFAULT 30,
  `servings` int(11) NOT NULL DEFAULT 2,
  `thumbnail_url` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `is_premium` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recipes`
--

INSERT INTO `recipes` (`id`, `category_id`, `author_id`, `title`, `description`, `ingredients`, `instructions`, `cooking_time_minutes`, `servings`, `thumbnail_url`, `video_url`, `is_premium`, `created_at`) VALUES
(1, 1, 1, 'Nasi Goreng Kampung Spesial', 'Nasi goreng gurih dengan bumbu ulek tradisional.', '[\"2 piring nasi putih dingin\", \"3 siung bawang merah\", \"2 siung bawang putih\", \"2 sdm kecap manis\", \"1 butir telur\"]', '1. Haluskan bawang merah dan bawang putih.\n2. Tumis bumbu hingga harum, masukkan telur dan orak-arik.\n3. Masukkan nasi dan kecap manis, aduk rata hingga matang.', 20, 2, NULL, NULL, 0, '2026-11-30 15:28:41'),
(2, 1, 1, 'Rendang Daging Sapi Otentik Padang', 'Resep rahasia rendang empuk dengan bumbu rempah lengkap dan video tutorial.', '[\"1 kg daging sapi has dalam\", \"1 liter santan kental murni\", \"3 batang serai memarkan\", \"5 lembar daun jeruk\", \"15 cabai merah keriting\", \"10 siung bawang merah\", \"6 siung bawang putih\", \"2 ruas lengkuas & jahe\"]', '1. Potong daging melawan serat, lumuri dengan bumbu halus.\n2. Masak daging bersama santan dan daun aromatik dengan api sedang.\n3. Aduk perlahan hingga santan menyusut dan mengeluarkan minyak.\n4. Kecilkan api dan terus aduk hingga bumbu menghitam dan meresap sempurna.', 180, 4, NULL, 'https://www.w3schools.com/html/mov_bbb.mp4', 1, '2026-11-30 15:28:41'),
(3, 1, 1, 'Soto Ayam Lamongan Koya Gurih', 'Soto ayam kuning segar lengkap dengan bubuk koya udang.', '[\"500 gr ayam kampung\", \"2 liter air\", \"3 batang serai\", \"4 lembar daun jeruk\", \"50 gr kerupuk udang & bawang putih goreng untuk koya\"]', '1. Rebus ayam bersama bumbu halus dan serai hingga empuk.\n2. Suwir daging ayam, sajikan dengan kuah kaldu panas dan taburan koya.', 45, 4, NULL, NULL, 0, '2026-11-30 15:28:41'),
(4, 2, 1, 'Lava Cake Cokelat Lumer Pak Hambali', 'Kue cokelat hangat dengan lelehan dark chocolate di bagian tengah.', '[\"150 gr dark cooking chocolate\", \"100 gr mentega tawar\", \"2 butir telur utuh\", \"2 kuning telur\", \"50 gr gula halus\", \"35 gr tepung terigu protein sedang\"]', '1. Lelehkan dark chocolate dan mentega dengan teknik tim.\n2. Kocok telur dan gula hingga pucat, campurkan lelehan cokelat.\n3. Tuang ke ramekin dan panggang suhu 200°C selama tepat 11 menit.', 25, 2, 'images/harta.jpg', '', 1, '2026-11-30 15:28:41');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `recipe_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int(11) NOT NULL,
  `plan_name` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `plan_name`, `price`, `duration_days`, `description`) VALUES
(1, 'Membership Bulanan', 29000.00, 30, 'Akses penuh seluruh resep premium & video HD selama 30 hari.'),
(2, 'Membership Tahunan', 249000.00, 365, 'Hemat 30% dengan akses penuh seluruh resep & video HD selama 1 tahun.');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_proof_url` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `rejection_note` varchar(255) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `plan_id`, `amount`, `payment_proof_url`, `status`, `rejection_note`, `verified_by`, `created_at`) VALUES
(1, 2, 2, 249000.00, 'uploads/proofs/sample_bukti.jpg', 'approved', NULL, 5, '2026-11-30 15:28:41'),
(2, 4, 1, 29000.00, 'storage/proofs/Jz2r9JqIuxWltFGl89eiFzP6YjRIFRSP9eqxNzoN.jpg', 'approved', NULL, 5, '2026-11-30 16:13:20');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','member_free','member_premium') NOT NULL DEFAULT 'member_free',
  `premium_expired_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `premium_expired_at`, `created_at`) VALUES
(1, 'Admin Dapur', 'admin@demo.test', '$2y$12$JVrs8TaokP1ZpV2mnivxBua0A3ktVGTTcZks97FwWbZx7Yj7kYIiC', 'admin', NULL, '2026-11-30 15:28:41'),
(2, 'Andi Pratama', 'andi@demo.test', '$2y$12$JVrs8TaokP1ZpV2mnivxBua0A3ktVGTTcZks97FwWbZx7Yj7kYIiC', 'member_free', '2027-11-30 23:22:18', '2026-11-30 15:28:41'),
(3, 'Siti Rahma', 'siti@demo.test', '$2y$12$JVrs8TaokP1ZpV2mnivxBua0A3ktVGTTcZks97FwWbZx7Yj7kYIiC', 'member_premium', '2026-12-30 22:28:41', '2026-11-30 15:28:41'),
(4, 'chikoo', 'chikoozxz@gmail.com', '$2y$12$JVrs8TaokP1ZpV2mnivxBua0A3ktVGTTcZks97FwWbZx7Yj7kYIiC', 'member_premium', '2026-12-30 23:22:09', '2026-11-30 16:12:26'),
(5, 'admin', 'adminn@demo.test', '$2y$12$J0du02mjVYk5yw6DtooIGOZVaDMGSEVi8nBozM81bBuJ46nLtRDM2', 'admin', NULL, '2026-11-30 16:16:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_bookmark` (`user_id`,`recipe_id`),
  ADD KEY `recipe_id` (`recipe_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `recipes`
--
ALTER TABLE `recipes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `recipe_id` (`recipe_id`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `plan_id` (`plan_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookmarks`
--
ALTER TABLE `bookmarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `recipes`
--
ALTER TABLE `recipes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookmarks`
--
ALTER TABLE `bookmarks`
  ADD CONSTRAINT `bookmarks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookmarks_ibfk_2` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `recipes`
--
ALTER TABLE `recipes`
  ADD CONSTRAINT `recipes_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recipes_ibfk_2` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
