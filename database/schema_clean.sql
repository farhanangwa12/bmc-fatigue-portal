-- Clean Database Schema for OHS Fatigue & Master Data Starter Pack
-- Generated: 2026-12-24 13:35:47

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `app_settings`;
CREATE TABLE `app_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `app_name_short` varchar(50) NOT NULL DEFAULT 'BMC PORTAL',
  `app_name_long` varchar(150) NOT NULL DEFAULT 'BMC Project - Occupational Health & Safety Portal',
  `company_name_short` varchar(50) NOT NULL DEFAULT 'BMC',
  `company_name_long` varchar(150) NOT NULL DEFAULT 'BMC Project',
  `logo_path` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `storage_provider` varchar(50) DEFAULT 'local',
  `storage_config` text DEFAULT NULL,
  `mine_permit_nama_pejabat` varchar(255) DEFAULT 'Nama Pejabat',
  `mine_permit_jabatan_pejabat` varchar(255) DEFAULT 'PJS KEPALA TEKNIK TAMBANG',
  `mine_permit_ttd_pejabat` varchar(255) DEFAULT NULL,
  `smtp_config` text DEFAULT NULL,
  `sleeptime_api_token` varchar(128) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_key` varchar(50) NOT NULL,
  `role_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `permissions` text DEFAULT NULL,
  `hierarchy_level` int(11) NOT NULL DEFAULT 10,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `sleeptime_migrated` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_key` (`role_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `nik` varchar(50) NOT NULL,
  `role` varchar(100) NOT NULL DEFAULT 'karyawan',
  `jabatan` varchar(255) DEFAULT NULL,
  `departemen` varchar(255) DEFAULT NULL,
  `perusahaan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `nik` (`nik`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `companies`;
CREATE TABLE `companies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_perusahaan` varchar(255) NOT NULL,
  `kode` varchar(50) DEFAULT NULL,
  `status` enum('aktif','non-aktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_perusahaan` (`nama_perusahaan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_departemen` varchar(255) NOT NULL,
  `kode` varchar(50) DEFAULT NULL,
  `email_pic` text DEFAULT NULL,
  `status` enum('aktif','non-aktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_departemen` (`nama_departemen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

DROP TABLE IF EXISTS `sub_departments`;
CREATE TABLE `sub_departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `department_id` int(11) DEFAULT NULL,
  `nama_sub_departemen` varchar(255) NOT NULL,
  `kode` varchar(50) DEFAULT NULL,
  `status` enum('aktif','non-aktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_dept_sub` (`department_id`,`nama_sub_departemen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

DROP TABLE IF EXISTS `positions`;
CREATE TABLE `positions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jabatan` varchar(255) NOT NULL,
  `kode` varchar(50) DEFAULT NULL,
  `status` enum('aktif','non-aktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_jabatan` (`nama_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

DROP TABLE IF EXISTS `members`;
CREATE TABLE `members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nik` varchar(50) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `departemen` varchar(100) DEFAULT NULL,
  `perusahaan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nik` (`nik`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `driver_sleep_records`;
CREATE TABLE `driver_sleep_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `shift` varchar(50) NOT NULL DEFAULT 'Shift 1 (Pagi)',
  `nik` varchar(100) NOT NULL,
  `nama_driver` varchar(255) NOT NULL,
  `perusahaan` varchar(255) DEFAULT NULL,
  `departemen` varchar(255) DEFAULT NULL,
  `no_unit` varchar(100) DEFAULT NULL,
  `jam_mulai_tidur` time NOT NULL,
  `jam_bangun` time NOT NULL,
  `durasi_tidur` decimal(5,2) NOT NULL DEFAULT 0.00,
  `status_fit` varchar(50) NOT NULL DEFAULT 'FIT',
  `catatan` text DEFAULT NULL,
  `evidence_path` text DEFAULT NULL,
  `sumber` varchar(80) NOT NULL DEFAULT 'Manual',
  `dicatat_oleh` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sleep_tanggal` (`tanggal`),
  KEY `idx_sleep_nik` (`nik`),
  KEY `idx_sleep_status` (`status_fit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

DROP TABLE IF EXISTS `fatigue_devices`;
CREATE TABLE `fatigue_devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_id` varchar(120) NOT NULL,
  `device_name` varchar(255) DEFAULT NULL,
  `nik` varchar(100) DEFAULT NULL,
  `nama_driver` varchar(255) DEFAULT NULL,
  `perusahaan` varchar(255) DEFAULT NULL,
  `app_version` varchar(50) DEFAULT NULL,
  `status` enum('aktif','non-aktif') DEFAULT 'aktif',
  `is_locked` tinyint(1) NOT NULL DEFAULT 1,
  `last_sync_at` datetime DEFAULT NULL,
  `last_sync_status` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_id` (`device_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

SET FOREIGN_KEY_CHECKS = 1;


-- =====================================================================
-- DATA AWAL BERSIH (CLEAN SEED) - TANPA DATA PERUSAHAAN / DRIVER
-- =====================================================================

INSERT INTO `app_settings` (`id`, `app_name_short`, `app_name_long`, `company_name_short`, `company_name_long`, `logo_path`, `storage_provider`, `smtp_config`)
VALUES (1, 'BMC PORTAL', 'BMC Project - Occupational Health & Safety Portal', 'BMC', 'BMC Project', NULL, 'local', '{"enabled":false}');

INSERT INTO `roles` (`role_key`, `role_name`, `description`, `permissions`, `hierarchy_level`, `is_system`) VALUES
('super_admin', 'Super Admin', 'Akses penuh seluruh modul termasuk Pengaturan Sistem', '{"sleeptime_view":true,"sleeptime_edit":true,"sleeptime_delete":true,"member_view":true,"member_edit":true,"member_delete":true,"user_view":true,"user_edit":true,"user_delete":true,"master_view":true,"master_edit":true,"master_delete":true,"setting_view":true,"setting_edit":true,"setting_delete":true}', 100, 1),
('admin', 'Admin', 'Administrator operasional dan manajemen pengguna', '{"sleeptime_view":true,"sleeptime_edit":true,"sleeptime_delete":true,"member_view":true,"member_edit":true,"member_delete":true,"user_view":true,"user_edit":true,"user_delete":true,"master_view":true,"master_edit":true,"master_delete":true}', 80, 1),
('safety_officer', 'Safety Officer', 'Petugas pemantauan Jam Tidur Driver (Fatigue Check)', '{"sleeptime_view":true,"sleeptime_edit":true,"sleeptime_delete":false,"member_view":true,"member_edit":false,"member_delete":false}', 50, 1),
('karyawan', 'Karyawan', 'Akses dasar profil pengguna', '{}', 10, 1);

-- Akun Super Admin Default: username = admin | password = admin123
INSERT INTO `users` (`username`, `password`, `nama_lengkap`, `nik`, `role`, `jabatan`, `departemen`, `perusahaan`)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator BMC', 'ADMIN001', 'super_admin', 'Super Admin', 'OHS', 'BMC Project');
