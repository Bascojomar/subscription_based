-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 12:35 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `subscription_based`
--

-- --------------------------------------------------------

--
-- Table structure for table `annotations`
--

CREATE TABLE `annotations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `material_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `tool_type` enum('pen','highlighter','text','eraser','shape') NOT NULL,
  `color` varchar(30) DEFAULT '#000000',
  `stroke_width` decimal(6,2) DEFAULT 2.00,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`content`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `levels`
--

CREATE TABLE `levels` (
  `id` int(10) UNSIGNED NOT NULL,
  `level_code` varchar(20) NOT NULL,
  `level_name` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `levels`
--

INSERT INTO `levels` (`id`, `level_code`, `level_name`, `sort_order`, `description`, `status`, `created_at`) VALUES
(1, 'K', 'Kindergarten', 1, NULL, 'active', '2026-12-18 10:00:09'),
(2, '1', 'Grade 1', 2, NULL, 'active', '2026-12-18 10:00:09'),
(3, '2', 'Grade 2', 3, NULL, 'active', '2026-12-18 10:00:09'),
(4, '3', 'Grade 3', 4, NULL, 'active', '2026-12-18 10:00:09'),
(5, '4', 'Grade 4', 5, NULL, 'active', '2026-12-18 10:00:09'),
(6, '5', 'Grade 5', 6, NULL, 'active', '2026-12-18 10:00:09'),
(7, '6', 'Grade 6', 7, NULL, 'active', '2026-12-18 10:00:09'),
(8, '7', 'Grade 7', 8, NULL, 'active', '2026-12-18 10:00:09'),
(9, '8', 'Grade 8', 9, NULL, 'active', '2026-12-18 10:00:09'),
(10, '9', 'Grade 9', 10, NULL, 'active', '2026-12-18 10:00:09'),
(11, '10', 'Grade 10', 11, NULL, 'active', '2026-12-18 10:00:09'),
(12, '11', 'Grade 11', 12, NULL, 'active', '2026-12-18 10:00:09'),
(13, '12', 'Grade 12', 13, NULL, 'active', '2026-12-18 10:00:09'),
(14, '13', 'Level 13', 14, NULL, 'active', '2026-12-18 10:00:09'),
(15, '14', 'Level 14', 15, NULL, 'active', '2026-12-18 10:00:09'),
(16, '15', 'Level 15', 16, NULL, 'active', '2026-12-18 10:00:09');

-- --------------------------------------------------------

--
-- Table structure for table `level_categories`
--

CREATE TABLE `level_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `level_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `material_pages`
--

CREATE TABLE `material_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `material_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `page_image` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `plan_levels`
--

CREATE TABLE `plan_levels` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` int(10) UNSIGNED NOT NULL,
  `level_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reward_assets`
--

CREATE TABLE `reward_assets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reward_name` varchar(100) NOT NULL,
  `reward_type` enum('star','sticker','trophy','badge','other') NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reward_events`
--

CREATE TABLE `reward_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` bigint(20) UNSIGNED NOT NULL,
  `reward_asset_id` bigint(20) UNSIGNED NOT NULL,
  `student_name` varchar(150) DEFAULT NULL,
  `message` varchar(255) DEFAULT NULL,
  `displayed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reward_sessions`
--

CREATE TABLE `reward_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `session_title` varchar(150) DEFAULT NULL,
  `class_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_payments`
--

CREATE TABLE `subscription_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(100) DEFAULT NULL,
  `transaction_reference` varchar(150) DEFAULT NULL,
  `proof_of_payment` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','rejected','refunded') NOT NULL DEFAULT 'pending',
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `plan_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `billing_interval` enum('monthly','quarterly','yearly','lifetime') NOT NULL DEFAULT 'monthly',
  `duration_days` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `plan_name`, `description`, `price`, `billing_interval`, `duration_days`, `status`, `created_at`) VALUES
(1, 'Monthly Plan', '30 days access to teaching materials.', 199.00, 'monthly', 30, 'active', '2026-12-18 11:11:42'),
(2, 'Quarterly Plan', '90 days access to teaching materials.', 499.00, 'quarterly', 90, 'active', '2026-12-18 11:11:42'),
(3, 'Annual Plan', '365 days access to teaching materials.', 1499.00, 'yearly', 365, 'active', '2026-12-18 11:11:42');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_level_access`
--

CREATE TABLE `teacher_level_access` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `level_id` int(10) UNSIGNED NOT NULL,
  `granted_by` bigint(20) UNSIGNED NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teacher_subscriptions`
--

CREATE TABLE `teacher_subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` int(10) UNSIGNED NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `status` enum('pending','active','expired','cancelled') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teaching_materials`
--

CREATE TABLE `teaching_materials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `level_category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `material_type` enum('book','pdf','worksheet','presentation','other') NOT NULL DEFAULT 'book',
  `file_path` varchar(500) NOT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL,
  `total_pages` int(10) UNSIGNED DEFAULT 0,
  `access_type` enum('subscription','free') NOT NULL DEFAULT 'subscription',
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher') NOT NULL DEFAULT 'teacher',
  `profile_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `email_verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `profile_image`, `status`, `email_verified_at`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'admin@gmail.com', '$2y$12$9YYLnJuxFaxCIECaoe3FYuKIg8gDoCOn/k76cjn.IgUI96T7T/Jja', 'admin', NULL, 'active', NULL, '2026-12-18 10:01:39', '2026-12-18 10:01:39'),
(2, 'Juan Dela Cruz', 'jomar@gmail.com', '$2y$12$AQHLKT7UQl641LPOrQ8UUO6QvZeL3/pG9GtGgx5t1jIGVTiG/Ru.G', 'teacher', NULL, 'active', NULL, '2026-12-18 10:01:39', '2026-12-18 10:02:02'),
(3, 'Maria Santos', 'menchie@gmail.com', '$2y$12$AQHLKT7UQl641LPOrQ8UUO6QvZeL3/pG9GtGgx5t1jIGVTiG/Ru.G', 'teacher', NULL, 'active', NULL, '2026-12-18 10:01:39', '2026-12-18 10:02:14');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `annotations`
--
ALTER TABLE `annotations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `material_id` (`material_id`),
  ADD KEY `idx_teacher_material_page` (`teacher_id`,`material_id`,`page_number`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `levels`
--
ALTER TABLE `levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `level_code` (`level_code`);

--
-- Indexes for table `level_categories`
--
ALTER TABLE `level_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_level_category` (`level_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `material_pages`
--
ALTER TABLE `material_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_material_page` (`material_id`,`page_number`);

--
-- Indexes for table `plan_levels`
--
ALTER TABLE `plan_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_plan_level` (`plan_id`,`level_id`),
  ADD KEY `level_id` (`level_id`);

--
-- Indexes for table `reward_assets`
--
ALTER TABLE `reward_assets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `reward_events`
--
ALTER TABLE `reward_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `reward_asset_id` (`reward_asset_id`);

--
-- Indexes for table `reward_sessions`
--
ALTER TABLE `reward_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subscription_id` (`subscription_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teacher_level_access`
--
ALTER TABLE `teacher_level_access`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_level` (`teacher_id`,`level_id`),
  ADD KEY `level_id` (`level_id`),
  ADD KEY `granted_by` (`granted_by`);

--
-- Indexes for table `teacher_subscriptions`
--
ALTER TABLE `teacher_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `plan_id` (`plan_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_teacher_subscription` (`teacher_id`,`status`),
  ADD KEY `idx_subscription_dates` (`start_date`,`end_date`);

--
-- Indexes for table `teaching_materials`
--
ALTER TABLE `teaching_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_material_status` (`status`),
  ADD KEY `idx_material_category` (`level_category_id`);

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
-- AUTO_INCREMENT for table `annotations`
--
ALTER TABLE `annotations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `levels`
--
ALTER TABLE `levels`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `level_categories`
--
ALTER TABLE `level_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `material_pages`
--
ALTER TABLE `material_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `plan_levels`
--
ALTER TABLE `plan_levels`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reward_assets`
--
ALTER TABLE `reward_assets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reward_events`
--
ALTER TABLE `reward_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reward_sessions`
--
ALTER TABLE `reward_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `teacher_level_access`
--
ALTER TABLE `teacher_level_access`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teacher_subscriptions`
--
ALTER TABLE `teacher_subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teaching_materials`
--
ALTER TABLE `teaching_materials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `annotations`
--
ALTER TABLE `annotations`
  ADD CONSTRAINT `annotations_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `annotations_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `teaching_materials` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `level_categories`
--
ALTER TABLE `level_categories`
  ADD CONSTRAINT `level_categories_ibfk_1` FOREIGN KEY (`level_id`) REFERENCES `levels` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `level_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `material_pages`
--
ALTER TABLE `material_pages`
  ADD CONSTRAINT `material_pages_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `teaching_materials` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_levels`
--
ALTER TABLE `plan_levels`
  ADD CONSTRAINT `plan_levels_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `plan_levels_ibfk_2` FOREIGN KEY (`level_id`) REFERENCES `levels` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reward_assets`
--
ALTER TABLE `reward_assets`
  ADD CONSTRAINT `reward_assets_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `reward_events`
--
ALTER TABLE `reward_events`
  ADD CONSTRAINT `reward_events_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `reward_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reward_events_ibfk_2` FOREIGN KEY (`reward_asset_id`) REFERENCES `reward_assets` (`id`);

--
-- Constraints for table `reward_sessions`
--
ALTER TABLE `reward_sessions`
  ADD CONSTRAINT `reward_sessions_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD CONSTRAINT `subscription_payments_ibfk_1` FOREIGN KEY (`subscription_id`) REFERENCES `teacher_subscriptions` (`id`),
  ADD CONSTRAINT `subscription_payments_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `teacher_level_access`
--
ALTER TABLE `teacher_level_access`
  ADD CONSTRAINT `teacher_level_access_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `teacher_level_access_ibfk_2` FOREIGN KEY (`level_id`) REFERENCES `levels` (`id`),
  ADD CONSTRAINT `teacher_level_access_ibfk_3` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `teacher_subscriptions`
--
ALTER TABLE `teacher_subscriptions`
  ADD CONSTRAINT `teacher_subscriptions_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `teacher_subscriptions_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`),
  ADD CONSTRAINT `teacher_subscriptions_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `teaching_materials`
--
ALTER TABLE `teaching_materials`
  ADD CONSTRAINT `teaching_materials_ibfk_1` FOREIGN KEY (`level_category_id`) REFERENCES `level_categories` (`id`),
  ADD CONSTRAINT `teaching_materials_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
