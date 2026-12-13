-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 05:06 PM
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
(3, 'Western', 'western'),
(4, 'Minuman', 'minuman');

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
  `servings` varchar(100) NOT NULL,
  `thumbnail_url` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `is_premium` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recipes`
--

INSERT INTO `recipes` (`id`, `category_id`, `author_id`, `title`, `description`, `ingredients`, `instructions`, `cooking_time_minutes`, `servings`, `thumbnail_url`, `video_url`, `is_premium`, `created_at`) VALUES
(5, 1, 8, 'Pempek Dos Kapal Selam', 'Pempek dos adalah pempek tanpa ikan. Istilah \"dos\" dalam bahasa Palembang berarti palsu/tiruan.', '[\"BAHAN CUKO:\",\"Bahan Cuko\",\"secukupnya Garam\",\"3 sdm Cuka \\/ asam jawa\",\"3 sdm Ebi kering, rendam + sangrai\",\"10 buah Cabe rawit merah\",\"5-7 siung Bawang putih\",\"350-500 g Gula jawa \\/ gula aren, sisir halus\",\"600-700 ml Air\",\"ADONAN PEMPEK DOS:\",\"2 sdm \\/ 2 sachet Kaldu bubuk\",\"1\\/2 sdt Merica bubuk\",\"300 g Tepung Beras Rose Brand\",\"1,5 sdm Gula pasir\",\"1 sdm Garam halus\",\"6 siung Bawang putih\",\"6 siung Bawang merah\",\"800 ml Air\",\"2 butir Telur ayam ukuran sedang\",\"50-80 g Terigu protein sedang\",\"500-550 g Tepung Tapioka Cap Pak Tani Gunung\",\"3 butir Telur kocok lepas (untuk isian kapal selam)\"]', '1. Blender bawang merah dan bawang putih dengan sedikit air sampai halus. Tuang ke wajan bersama sisa air (total 800ml), garam, gula, kaldu, merica. Aduk rata.\r\n\r\n\r\n2. Timbang Tepung Beras Rose Brand sesuai takaran resep. Masukkan tepung beras ke dalam wajan, aduk sampai larut, lalu nyalakan api. Masak sambil diaduk terus sampai mengental, menggumpal, dan kalis. Angkat, dinginkan sampai hangat suam-suam kuku.\r\n\r\n3. Masukkan telur, aduk rata pakai spatula. Masukkan tepung tapioka Cap Pak Tani Gunung dan terigu, uleni ringan hingga bisa dibentuk. Siapkan ekstra tapioka untuk baluran tangan.\r\n\r\n4. Bagi adonan sesuai selera, bulatkan, lubangi pakai jempol, isi telur kocok 2/3 aja, cubit atasnya sampai rapat.\r\n\r\n5. Didihkan air di panci besar + 1 sdm minyak. Rebus pempek sampai mengapung, jangan langsung angkat, biarkan sebentar sampai matang sempurna. Tiriskan.\r\n\r\n6. Sangrai ebi, blender bareng bawang putih + cabe + sedikit air. Masak air + gula merah sampai larut, masukkan bumbu halus, garam, cuka/asam. Masak sampai pekat, koreksi rasa. Dinginkan, saring.\r\n\r\n7. Sajikan pempek dengan cuko, bihun, mentimun, dan mie kuning jika suka. Bisa digoreng dulu agar lebih renyah.', 60, '6', 'uploads/recipes/1797051321_foto_pempek-dos-kapal-selam-foto-resep-utama.webp', 'uploads/videos/1797053285_video_Istimewa!_Resep_PEMPEK_DOS-_Wangi_Gurih_TANPA_Ikan_&_Ayam!_[Lengkap_Kuah_Cuko].mp4', 1, '2026-12-12 04:55:21'),
(6, 1, 8, 'Mie Instan Carbonara Ala Chef Suguszzz', 'Rasa yang gaada tapi di ada ada in. Mie ini resep buatan saya yang diapakan dulu biar gak apa kali', '[\"2 bungkus mie instan jumbo (Indomie goreng)\",\"2 slice keju melted\",\"200 ml susu cair (1 kotak kecil)\",\"2 buah sosis mini, iris tipis\",\"Nori flake untuk taburan\"]', '1. Didihkan air, rebus mie instan + sosis sampai setengah matang, angkat, buang airnya.\r\n\r\n2. Nyalakan kompor, Masukkan mie kembali kedalam wajan, tuang susu cair, keju melted, bumbu mie instan (kecuali kecap) aduk-aduk sampai merata dan matang.\r\n\r\n3. Angkat dan hidangkan.', 15, '2', 'uploads/recipes/1797053710_foto_mie-instan-carbonara-foto-resep-utama.webp', 'uploads/videos/1797053710_video_resep-indomie-carbonara-murah-mewah-praktis-creamy-banget-ytmp4.savetube.vip.mp4', 1, '2026-12-12 05:35:10'),
(7, 4, 7, 'Es kopi Nescafe ice roast x bonteh matcha', 'Ketagihan Hack nescafe ada ide lah aku mix wkwk\r\nSilahkan mencobaa ~\r\nSemoga suka ya dengan rasanya kopi mix ini', '[\"1 sachet Nescafe ice roast\",\"1 sachet Bonteh matcha\",\"2 scoop es batu (sesuai selera)\",\"1\\/2 gelas Air putih (untuk melarutkan)\"]', '1. Tuangkan 1 sachet bonteh matcha ke dalam gelas dan tuangkan air putih aduk sampai larut\r\n\r\n2. Di tempat lain larutkan 1 sachet ice roast dengan sedikit air secukupnya kemudian mixer dengan hand mixer kecil yaa untuk di bikin foam seperti di foto. Kebetulan aku pakai frother dari unakaffe\r\n\r\n3. Tambahkan es batu ke dalam larutan Bonteh matcha kemudian tuang foam ice roast di atasnya\r\n\r\n4. Dan siap di minum 🤤', 10, '1 Porsi', 'uploads/recipes/1797062788_foto_es-kopi-nescafe-ice-roast-x-bonteh-matcha-foto-resep-utama_cropped.jpg', NULL, 1, '2026-12-12 08:06:28'),
(8, 2, 7, 'Marmer Cake Jadul', 'Ini Resep warisan dari Ibu. Jadi ingat saat masih kecil, ibu selalu bikin Marmer Cake Jadul ini. Biasanya untuk pesanan tetangga, dan Ibu selalu membuat cake ini untuk anak-anaknya juga. Bikinnya simple, dengan metode all in one. Rasanya enak, lembut, membawa nostalgia masa kecil disetiap gigitan.', '[\"BAHAN CAKE:\",\"150 gr Terigu protein Sedang\",\"5 butir Telur\",\"130 gr Gula pasir halus\",\"15 gr Maizena\",\"1 sdt (8 gr) SP\",\"2 gr Garam\",\"2 gr Vanilla bubuk\",\"PELEMBAB :\",\"100 gr Margarine cair\",\"40 gr Minyak goreng\",\"2 sdm (10 gr) coklat bubuk\",\"1 sdt Pasta Coklat\"]', '1. Campur Bahan cake, mixer selama 8 menit sampai pucat, berjejak.\r\n\r\n2. Panaskan margarine 30 detik dalam microwave. Campur bahan cake dgn margarine cair + minyak goreng, aduk rata dgn spatula. Campurkan bubuk dan pasta coklat dgn 250 gr adonan cake, aduk rata dgn spatula. Tuang dalam loyang yg sdh disemir carlo, dgn cara selang seling antara adonan cake dan adonan coklat. Putar dgn garpu untuk membentuk design bagian atas cake.\r\n\r\n3. Panaskan oven 180°C selama 10 menit. Panggang dalam oven 180°C selama 35 menit, sampai matang.\r\n\r\n4. Dinginkan 15 menit pada suhu ruang.\r\n\r\n5. Keluarkan dari loyang.\r\n\r\n6. Potong dan sajikan untuk snack manis minum teh / kopi. Bagian dalam cake lembut.', 40, '1 loyang', 'uploads/recipes/1797077318_foto_marmer_cake_cropped.jpg', 'uploads/videos/1797077318_video_bolu_marmer_jadoel.mp4', 1, '2026-12-12 11:48:32');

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

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `recipe_id`, `rating`, `comment`, `created_at`) VALUES
(2, 7, 8, 5, 'Rasanya enak dan mudah sekali dibuatnya', '2026-12-12 08:44:46');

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
(3, 8, 1, 29000.00, 'storage/proofs/57Ap8BKzbtt1bkalASRUNOinLhgkWPJZpiWTJlWA.jpg', 'rejected', NULL, NULL, '2026-12-12 06:18:43');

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
(7, 'akun premium', 'akunpremium@gmail.com', '$2y$12$uzZb6gNaZgdx8zYB2.bvmO1JgcBxU18ys8AF8uEHAViLhMcvrcNei', 'member_premium', '2029-12-05 13:22:05', '2026-12-12 03:47:10'),
(8, 'akun gratis', 'akungratis@gmail.com', '$2y$12$mqBBo1/cy6ADleqBs7TOnuD0VomOD5xKXf5WQvPloxL3j38m2Aoxu', 'member_free', NULL, '2026-12-12 03:49:54'),
(9, 'akun admin', 'akunadmin@gmail.com', '$2y$12$YwHSX1zyKKh/IeMInk7Ov.Zs599PWafbya4xC6we078U3UJ6QOEPe', 'admin', NULL, '2026-12-12 06:05:23');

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `recipes`
--
ALTER TABLE `recipes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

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
