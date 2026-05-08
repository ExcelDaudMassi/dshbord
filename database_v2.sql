-- phpMyAdmin SQL Dump
-- Database: `db_training`
-- VERSI 5: Enterprise Training Management System (TMS)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET foreign_key_checks = 0;

-- -----------------------------------------------
-- Table: `users` (Digunakan sebagai Akun Departemen)
-- -----------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'Nama Departemen / PIC',
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('GS Team (Admin)', 'admin@bbso.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Dept. Produksi', 'produksi@bbso.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Dept. Engineering', 'engineering@bbso.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- -----------------------------------------------
-- Table: `rooms` (Master Ruangan)
-- -----------------------------------------------
DROP TABLE IF EXISTS `rooms`;
CREATE TABLE `rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 30,
  `location` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rooms` (`name`, `capacity`, `location`, `description`) VALUES
('Ruang Training 1', 30, 'Lantai 1, Gedung A', 'Proyektor, AC, Whiteboard, Flipchart'),
('Ruang Training 2', 50, 'Lantai 2, Gedung A', 'Proyektor 2x, AC, Sound System'),
('Meeting Room VIP', 15, 'Lantai 3, Gedung B', 'Smart TV, AC, Papan Tulis Kaca');

-- -----------------------------------------------
-- Table: `trainings` (Booking Event dari Departemen)
-- -----------------------------------------------
DROP TABLE IF EXISTS `trainings`;
CREATE TABLE `trainings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'ID Departemen yang membooking',
  `room_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `participant_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('pending','booked','confirmed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `layout` enum('classroom','u-shape','o-shape') NOT NULL DEFAULT 'classroom',
  `request_notes` text DEFAULT NULL COMMENT 'Permintaan khusus fasilitas',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_room_id` (`room_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_training_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_training_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dummy Data Booking (Beberapa skenario status)
-- 1. Pending (Menunggu approval awal)
INSERT INTO `trainings` (`user_id`, `room_id`, `title`, `start_date`, `end_date`, `participant_count`, `status`, `layout`, `request_notes`) VALUES
(2, 1, 'Safety Induction Batch 10', '2026-06-10 08:00:00', '2026-06-11 17:00:00', 25, 'pending', 'classroom', 'Butuh tambahan 2 flipchart');

-- 2. Booked (Kuning - Sudah diapprove awal, tapi belum upload peserta)
INSERT INTO `trainings` (`user_id`, `room_id`, `title`, `start_date`, `end_date`, `participant_count`, `status`, `layout`, `request_notes`) VALUES
(3, 2, 'Leadership Training', '2026-06-15 08:00:00', '2026-06-17 17:00:00', 40, 'booked', 'u-shape', 'Sound system harus prima');

-- 3. Confirmed (Biru - Sudah fix, peserta sudah diupload)
INSERT INTO `trainings` (`user_id`, `room_id`, `title`, `start_date`, `end_date`, `participant_count`, `status`, `layout`, `request_notes`) VALUES
(2, 3, 'Evaluasi SOP Produksi', '2026-06-20 09:00:00', '2026-06-20 15:00:00', 10, 'confirmed', 'o-shape', '');

-- -----------------------------------------------
-- Table: `participants` (Data Peserta per Training)
-- -----------------------------------------------
DROP TABLE IF EXISTS `participants`;
CREATE TABLE `participants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `training_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `gender` enum('L','P') NOT NULL DEFAULT 'L',
  `department` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `dietary_req` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_training_id` (`training_id`),
  CONSTRAINT `fk_participant_training` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dummy peserta untuk training yang Confirmed
INSERT INTO `participants` (`training_id`, `name`, `gender`, `department`, `email`, `dietary_req`) VALUES
(3, 'Budi Santoso', 'L', 'IT Support', 'budi@bbso.com', 'None'),
(3, 'Siti Aminah', 'P', 'Finance', 'siti@bbso.com', 'Vegetarian'),
(3, 'Andi Wijaya', 'L', 'Operations', 'andi@bbso.com', 'None');

-- -----------------------------------------------
-- Table: `uploads` (Riwayat Upload Excel)
-- -----------------------------------------------
DROP TABLE IF EXISTS `uploads`;
CREATE TABLE `uploads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `training_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_training_id` (`training_id`),
  CONSTRAINT `fk_upload_training` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Table: `complaints` (Pengaduan saat Training)
-- -----------------------------------------------
DROP TABLE IF EXISTS `complaints`;
CREATE TABLE `complaints` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `training_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `status` enum('open','resolved') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_training_id` (`training_id`),
  CONSTRAINT `fk_complaint_training` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;
COMMIT;
