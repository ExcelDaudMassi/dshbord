-- phpMyAdmin SQL Dump
-- Database: `db_training`
-- VERSI 4: Mendukung Sistem Perwakilan Divisi, Nama Peserta, & Layout Request
-- CARA IMPORT: Drop database lama, buat ulang db_training, lalu import file ini.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET foreign_key_checks = 0;

-- -----------------------------------------------
-- Table: `users`
-- -----------------------------------------------
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('Admin BBSO', 'admin@bbso.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('User Demo', 'user@bbso.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- -----------------------------------------------
-- Table: `categories`
-- -----------------------------------------------
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`name`, `description`) VALUES
('Operasional & Teknik', 'Pelatihan terkait teknis operasional tambang dan alat berat'),
('SHE (Safety, Health, Environment)', 'Pelatihan K3 dan lingkungan'),
('Leadership & Management', 'Pelatihan manajerial dan kepemimpinan'),
('General / Umum', 'Pelatihan umum lainnya');

-- -----------------------------------------------
-- Table: `trainings`
-- -----------------------------------------------
CREATE TABLE `trainings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `instructor` varchar(100) DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `layout` enum('1','2','3') NOT NULL DEFAULT '1' COMMENT '1: Classroom, 2: U-Shape, 3: Group/Round',
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 30,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','published','completed') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_training_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data training aktual (Juni - Juli 2026)
INSERT INTO `trainings` (`category_id`, `title`, `location`, `layout`, `start_date`, `end_date`, `capacity`, `price`, `status`) VALUES
(1, 'TYRE BACKLOG STUDY', 'Ruang 4', '1', '2026-06-01 08:00:00', '2026-06-05 17:00:00', 30, 0, 'published'),
(1, 'MSA SH Site', 'Ruang 1', '1', '2026-06-01 08:00:00', '2026-06-04 17:00:00', 30, 0, 'published'),
(3, 'WORKSHOP ASSESOR BACTH 2', 'Ruang 2', '2', '2026-05-25 08:00:00', '2026-05-30 17:00:00', 30, 0, 'published'),
(1, 'WORKSHOP TYRE PLANNER', 'Ruang 3', '2', '2026-06-02 08:00:00', '2026-06-06 17:00:00', 30, 0, 'published'),
(4, 'Sertifikasi hubungan industrial', 'Ruang 7', '1', '2026-06-02 08:00:00', '2026-06-06 17:00:00', 30, 0, 'published'),
(2, 'Training Supervisi Perancah', 'Ruang 5', '1', '2026-06-01 08:00:00', '2026-06-05 17:00:00', 30, 0, 'published'),
(1, 'TOST 2', 'Ruang 2', '1', '2026-06-08 08:00:00', '2026-06-11 17:00:00', 30, 0, 'published'),
(1, 'BASIC TYRE COURSE (BTC)', 'Ruang 6', '1', '2026-06-08 08:00:00', '2026-06-19 17:00:00', 30, 0, 'published'),
(3, 'EMDP Batch 5', 'Ruang 3', '3', '2026-06-08 08:00:00', '2026-06-12 17:00:00', 30, 0, 'published');

-- -----------------------------------------------
-- Table: `bookings`
-- -----------------------------------------------
CREATE TABLE `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `training_id` int(11) NOT NULL,
  `reg_nrp` varchar(50) DEFAULT NULL,
  `reg_dept` varchar(100) DEFAULT NULL,
  `reg_phone` varchar(20) DEFAULT NULL,
  `participant_name` varchar(100) DEFAULT NULL,
  `layout` enum('1','2','3') DEFAULT '1',
  `booking_date` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','step1_confirmed','step2_confirmed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `step1_at` datetime DEFAULT NULL,
  `step1_notes` text DEFAULT NULL,
  `step2_at` datetime DEFAULT NULL,
  `step2_notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_training_id` (`training_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_training` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;
COMMIT;
