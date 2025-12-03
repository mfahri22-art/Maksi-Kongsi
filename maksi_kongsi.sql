-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2025 at 04:41 PM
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
-- Database: `maksi_kongsi`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_details`
--

CREATE TABLE `admin_details` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `divisi` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_details`
--

INSERT INTO `admin_details` (`id`, `admin_id`, `jabatan`, `divisi`, `created_at`) VALUES
(1, 3, 'Pembimbing', 'Keuangan', '2025-11-19 02:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `internship_stage_tracking`
--

CREATE TABLE `internship_stage_tracking` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `stage_number` int(11) NOT NULL,
  `status` enum('locked','in_progress','pending_review','approved','rejected') DEFAULT 'locked',
  `started_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `internship_stage_tracking`
--

INSERT INTO `internship_stage_tracking` (`id`, `user_id`, `stage_number`, `status`, `started_at`, `submitted_at`, `reviewed_at`, `reviewed_by`, `admin_notes`, `rejection_reason`, `created_at`, `updated_at`) VALUES
(1, 1, 5, 'in_progress', '2025-11-19 02:36:52', NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(2, 4, 4, 'in_progress', '2025-11-19 03:20:56', NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(3, 6, 5, 'in_progress', '2025-11-19 07:33:28', NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(4, 7, 8, 'in_progress', '2025-11-19 07:49:55', NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(5, 8, 5, 'in_progress', '2025-11-24 06:12:37', NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(8, 1, 0, 'approved', '2025-11-19 02:36:52', NULL, '2025-11-19 02:36:52', NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(9, 4, 0, 'approved', '2025-11-19 03:20:56', NULL, '2025-11-19 03:20:56', NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(10, 6, 0, 'approved', '2025-11-19 07:33:28', NULL, '2025-11-19 07:33:28', NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(11, 7, 0, 'approved', '2025-11-19 07:49:55', NULL, '2025-11-19 07:49:55', NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(12, 8, 0, 'approved', '2025-11-24 06:12:37', NULL, '2025-11-24 06:12:37', NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(15, 4, 5, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(16, 1, 6, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(17, 4, 6, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(18, 6, 6, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(19, 8, 6, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(20, 1, 7, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(21, 4, 7, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(22, 6, 7, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(23, 8, 7, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(24, 1, 8, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(25, 4, 8, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(26, 6, 8, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45'),
(27, 8, 8, 'locked', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 14:51:45', '2025-11-30 14:51:45');

-- --------------------------------------------------------

--
-- Table structure for table `internship_submissions`
--

CREATE TABLE `internship_submissions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `stage_tracking_id` int(11) DEFAULT NULL,
  `submission_type` enum('aplikasi_proposal','draft_laporan_seminar','video_testimoni','laporan_akhir','laporan_berkala') NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `content_link` text DEFAULT NULL,
  `status` enum('submitted','approved','rejected') NOT NULL DEFAULT 'submitted',
  `admin_notes` text DEFAULT NULL,
  `admin_feedback` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `internship_submissions`
--

INSERT INTO `internship_submissions` (`id`, `user_id`, `stage_tracking_id`, `submission_type`, `title`, `file_path`, `file_size`, `mime_type`, `content_link`, `status`, `admin_notes`, `admin_feedback`, `submitted_at`, `reviewed_at`) VALUES
(1, 1, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', 'Setuju', NULL, '2025-11-19 02:37:23', '2025-11-19 02:48:30'),
(2, 4, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'rejected', 'REVISI', NULL, '2025-11-19 03:21:37', '2025-11-19 06:44:53'),
(6, 4, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', '', NULL, '2025-11-19 06:45:03', '2025-11-19 06:45:19'),
(7, 6, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', 'lanjutkan', NULL, '2025-11-19 07:33:43', '2025-11-19 07:34:39'),
(8, 7, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', '', NULL, '2025-11-19 07:50:05', '2025-11-19 07:50:58'),
(9, 7, NULL, 'laporan_berkala', 'jdhds', '/maksi_kongsi/assets/uploads/1763538901_1763531159_Blue_and_White_Modern_Online_Business_Intelligence_Presentation.pptx', NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', '', NULL, '2025-11-19 07:55:01', '2025-11-19 07:55:57'),
(10, 7, NULL, 'draft_laporan_seminar', NULL, '/maksi_kongsi/assets/uploads/1763538933_INCOMA__1_-dikompresi.pdf', NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'rejected', 'REVISI', NULL, '2025-11-19 07:55:33', '2025-11-19 07:56:08'),
(11, 7, NULL, 'draft_laporan_seminar', NULL, '/maksi_kongsi/assets/uploads/1763538993_INCOMA__1_.docx', NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', '', NULL, '2025-11-19 07:56:33', '2025-11-19 07:57:39'),
(12, 7, NULL, 'laporan_akhir', NULL, '/maksi_kongsi/assets/uploads/1763539235_1763531159_Blue_and_White_Modern_Online_Business_Intelligence_Presentation.pptx', NULL, NULL, NULL, 'rejected', '', NULL, '2025-11-19 08:00:35', '2025-11-19 08:01:51'),
(13, 7, NULL, 'video_testimoni', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', '', NULL, '2025-11-19 08:00:43', '2025-11-19 08:01:54'),
(14, 7, NULL, 'laporan_akhir', NULL, '/maksi_kongsi/assets/uploads/1763539331_1763531159_Blue_and_White_Modern_Online_Business_Intelligence_Presentation.pptx', NULL, NULL, NULL, 'approved', '', NULL, '2025-11-19 08:02:11', '2025-11-19 08:02:21'),
(15, 8, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'rejected', 'REVISI', NULL, '2025-11-24 06:25:32', '2025-11-24 06:27:46'),
(16, 8, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', '', NULL, '2025-11-24 06:28:14', '2025-11-24 06:28:32'),
(17, 8, NULL, 'laporan_berkala', 'Laporan progres 1', '/maksi_kongsi/assets/uploads/1763966020_X_BANNER_GROWFISH.pdf', NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'approved', '', NULL, '2025-11-24 06:33:40', '2025-11-24 06:34:43'),
(18, 1, NULL, 'laporan_berkala', 'Laporan 1', '/maksi_kongsi/assets/uploads/1764493756_image-removebg-preview.png', NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'submitted', NULL, NULL, '2025-11-30 09:09:16', NULL),
(19, 1, NULL, 'draft_laporan_seminar', NULL, '/maksi_kongsi/assets/uploads/1764493773_image-removebg-preview.png', NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'submitted', NULL, NULL, '2025-11-30 09:09:33', NULL),
(20, 11, NULL, 'aplikasi_proposal', NULL, NULL, NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'submitted', NULL, NULL, '2025-12-01 03:56:04', NULL),
(21, 1, NULL, 'laporan_berkala', 'Laporan 2', '/maksi_kongsi/assets/uploads/1764565521_Modul_Praktikum.pdf', NULL, NULL, 'https://drive.google.com/drive/folders/1_NxVilROXJnk74Sd8SsoZQO-fxKa6RX6?usp=sharing', 'submitted', NULL, NULL, '2025-12-01 05:05:21', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `role` enum('user','admin','superadmin') NOT NULL DEFAULT 'user',
  `fullname` varchar(255) DEFAULT '',
  `email` varchar(255) DEFAULT '',
  `student_id` varchar(50) DEFAULT '',
  `phone` varchar(50) DEFAULT '',
  `institution` varchar(255) DEFAULT NULL,
  `internship_location` enum('kantor_brpl','pulau_kongsi') NOT NULL DEFAULT 'kantor_brpl',
  `mentor_admin_id` int(11) DEFAULT NULL,
  `bio` text DEFAULT '',
  `photo_path` varchar(255) DEFAULT 'default.png',
  `internship_stage` enum('1_pengajuan_aplikasi','2_penerbitan_persetujuan','3_pembekalan','4_penerbitan_surat_jalan','5_pelaksanaan_magang','6_seminar_hasil','7_dokumen_akhir','8_selesai') NOT NULL DEFAULT '1_pengajuan_aplikasi',
  `onboarding_completed` tinyint(1) DEFAULT 0,
  `approval_letter_link` text DEFAULT NULL,
  `gdrive_backup_link` varchar(500) DEFAULT NULL,
  `pembekalan_info` text DEFAULT NULL,
  `pembekalan_date` datetime DEFAULT NULL,
  `seminar_info` text DEFAULT NULL,
  `seminar_date` datetime DEFAULT NULL,
  `surat_jalan_link` text DEFAULT NULL,
  `certificate_link` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `google_id`, `role`, `fullname`, `email`, `student_id`, `phone`, `institution`, `internship_location`, `mentor_admin_id`, `bio`, `photo_path`, `internship_stage`, `onboarding_completed`, `approval_letter_link`, `gdrive_backup_link`, `pembekalan_info`, `pembekalan_date`, `seminar_info`, `seminar_date`, `surat_jalan_link`, `certificate_link`, `created_at`) VALUES
(1, 'mfahri22', '$2y$10$a3QbKb81kD7RM7pfapMiUu99Yz/dCxxsVe/vEYzoBJ7e.RPtGvwLC', '115298868947473586612', 'user', 'M. FAHRI', 'mfahri22@upi.edu', '2308465', '085198983771', 'Universitas Pendidikan Indonesia', 'kantor_brpl', 3, '', '1_1763520011.jpeg', '5_pelaksanaan_magang', 1, 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', NULL, 'https://meet.google.com/szq-uvwa-tse', '2025-11-19 09:55:00', '', '0000-00-00 00:00:00', 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', '', '2025-11-19 02:36:52'),
(2, 'adminbrpl', '$2y$10$fTqeHP64Lhbb6a/Dm1sgq.Eow35jOMG0D.vHvDj2HkgaDtAr9Unsi', NULL, 'superadmin', 'Admin BRPL', 'admin@brpl.local', NULL, '', '', 'kantor_brpl', NULL, '', 'default.png', '1_pengajuan_aplikasi', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-19 02:45:58'),
(3, 'muhamadfhry', '$2y$10$DjuhLhqBUPShPQ7FdoD9peMcoBNu.HgxoFw4Sd/0xMdhrs139VCmS', '103997463144045214674', 'admin', 'Muhamad Fahri', 'muhamadfhry@gmail.com', '', '', 'BRPL Staff', 'kantor_brpl', NULL, '', 'https://lh3.googleusercontent.com/a/ACg8ocLGajfw5ONz7F5awGFMTiHKQjDt28Kfouyh5KBqkN54JKsZawM=s96-c', '1_pengajuan_aplikasi', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-19 02:47:37'),
(4, 'mfahri24', '$2y$10$QLvDJcPvY60tPJoPHlF4o.5Vkpc4rLPbr0/KazwpFicwnG5/1kCX2', '107471671332556492800', 'user', 'M. Fahri', 'mfahri24@sma.belajar.id', '2307423', '080987654321', 'Universitas Gajah Mada', 'kantor_brpl', NULL, '', '4_1763522469.jpeg', '4_penerbitan_surat_jalan', 1, 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', NULL, 'https://meet.google.com/szq-uvwa-tse', '2025-11-19 13:46:00', '', '0000-00-00 00:00:00', '', '', '2025-11-19 03:20:56'),
(6, 'riifah689', '$2y$10$OwQzRevPC9vN7fLXveU2I.ZvkBR63YdoegyPtWtgmvi9wYUBNSIb2', '115395903194967030242', 'user', 'Fah rii', 'riifah689@gmail.com', '2312345', '085179673635', 'Universitas Indonesia', 'kantor_brpl', 3, '', '6_1763537657.jpeg', '5_pelaksanaan_magang', 1, 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', NULL, 'https://meet.google.com/szq-uvwa-tse', '2025-11-19 14:35:00', NULL, NULL, NULL, NULL, '2025-11-19 07:33:28'),
(7, 'agtssmanpatpdg', '$2y$10$2E5pXc4NJEh/vgOJkKtSs.6RDuwYOIOfb.idrxFB6/qHkQ9wh96h.', '111278006194641613324', 'user', 'agts sman 4 pandeglang', 'agtssmanpatpdg@gmail.com', '2307423', '085198983771', 'Universitas Gajah Mada', 'pulau_kongsi', 3, '', '7_1763538775.png', '8_selesai', 1, 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', NULL, 'https://meet.google.com/szq-uvwa-tse', '2025-11-19 14:51:00', 'https://meet.google.com/szq-uvwa-tse', '2025-11-19 14:59:00', 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', '2025-11-19 07:49:55'),
(8, 'gizzaaurelia05', '$2y$10$BQ2rQLHsdVEXZ.aPEuSZJ.xZ0d2uEpBov73VzBlM0I7PfnziwE.Ra', '113372022443309016205', 'user', 'Gizza Auralia', 'gizzaaurelia05@gmail.com', '234567', '081345944543', 'Universitas Pendidikan Indonesia', 'kantor_brpl', 3, '', 'https://lh3.googleusercontent.com/a/ACg8ocIyYbPzNTXqzCxnteGgyV78d10DQN8wsHEnJO4wpI3J3o1XdiQ=s96-c', '5_pelaksanaan_magang', 1, 'https://drive.google.com/file/d/1IFAD5Mcza3Mtm4rPvyqaXNZf8gE_Y_3A/view?usp=sharing', NULL, 'https://meet.google.com/szq-uvwa-tse', '2025-11-24 13:31:00', NULL, NULL, NULL, NULL, '2025-11-24 06:12:37'),
(9, 'testmagang', '$2y$10$HDT0auInUEBfXlGyIQE9neVWyVprwIN5ucJMWs8iJc8tBrF5GQMGe', NULL, 'user', 'Test User Magang', 'testmagang@example.com', '123456', '081234567890', 'Universitas Test Indonesia', 'kantor_brpl', 3, '', '9_1764516867.jpg', '1_pengajuan_aplikasi', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 15:29:50'),
(10, 'Coba', '$2y$10$FXEpY9Z5KPzSNwf4t0b2OOCQyVi2Hfg5X.MlNDeLezSBwNOYz7f.u', NULL, 'user', 'coba', 'coba@aja', '654321', '081234567880', 'UNMA', 'kantor_brpl', NULL, '', 'default.png', '1_pengajuan_aplikasi', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 15:38:30'),
(11, 'testuser3', '$2y$10$/vhkvKBeWnN3NlwHLTiYa.1be26uaD/bZXoj2nKE2vq9kXscGCYRW', NULL, 'user', 'Test User 3', 'testuser3@example.com', '1234123', '08123456789', 'Test Univ', 'kantor_brpl', NULL, '', '11_1764523115.png', '1_pengajuan_aplikasi', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 15:50:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_details`
--
ALTER TABLE `admin_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admin_id` (`admin_id`);

--
-- Indexes for table `internship_stage_tracking`
--
ALTER TABLE `internship_stage_tracking`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_stage` (`user_id`,`stage_number`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_user_stage` (`user_id`,`stage_number`);

--
-- Indexes for table `internship_submissions`
--
ALTER TABLE `internship_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_uploaded` (`uploaded_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `google_id` (`google_id`),
  ADD KEY `fk_mentor_admin` (`mentor_admin_id`),
  ADD KEY `idx_onboarding` (`onboarding_completed`,`role`),
  ADD KEY `idx_internship_stage` (`internship_stage`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_details`
--
ALTER TABLE `admin_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `internship_stage_tracking`
--
ALTER TABLE `internship_stage_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `internship_submissions`
--
ALTER TABLE `internship_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_details`
--
ALTER TABLE `admin_details`
  ADD CONSTRAINT `admin_details_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `internship_stage_tracking`
--
ALTER TABLE `internship_stage_tracking`
  ADD CONSTRAINT `internship_stage_tracking_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `internship_stage_tracking_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `internship_submissions`
--
ALTER TABLE `internship_submissions`
  ADD CONSTRAINT `internship_submissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_mentor_admin` FOREIGN KEY (`mentor_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`mentor_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
