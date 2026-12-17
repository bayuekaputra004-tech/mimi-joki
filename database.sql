CREATE DATABASE IF NOT EXISTS `mimi_joki`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `mimi_joki`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `whatsapp` VARCHAR(30) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin', 'admin', 'user') NOT NULL DEFAULT 'user',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `service_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `service_packages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `price_type` ENUM('fixed', 'starting_from', 'range') NOT NULL DEFAULT 'fixed',
  `base_price` DECIMAL(12,2) NOT NULL,
  `max_price` DECIMAL(12,2) NULL,
  `max_revisions` INT NOT NULL DEFAULT 2,
  `default_admin_fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 60.00,
  `unit_label` VARCHAR(60) NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_packages_category`
    FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_code` VARCHAR(30) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `package_id` INT UNSIGNED NOT NULL,
  `assigned_admin_id` INT UNSIGNED NULL,
  `topic_title` VARCHAR(200) NOT NULL,
  `customer_notes` TEXT NULL,
  `deadline_at` DATETIME NOT NULL,
  `quoted_price` DECIMAL(12,2) NOT NULL,
  `quote_status` ENUM('not_required', 'pending', 'awaiting_customer', 'accepted') NOT NULL DEFAULT 'not_required',
  `quote_min` DECIMAL(12,2) NULL,
  `quote_max` DECIMAL(12,2) NULL,
  `quote_amount` DECIMAL(12,2) NULL,
  `quote_note` VARCHAR(500) NULL,
  `payment_scheme` ENUM('full', 'dp_50') NOT NULL DEFAULT 'full',
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `admin_fee_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `admin_fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 60.00,
  `revision_used` INT NOT NULL DEFAULT 0,
  `payment_status` ENUM('unpaid', 'pending_verification', 'dp_verified', 'paid', 'rejected') NOT NULL DEFAULT 'unpaid',
  `work_status` ENUM('new', 'assigned', 'in_progress', 'review', 'revision', 'completed', 'cancelled') NOT NULL DEFAULT 'new',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_package`
    FOREIGN KEY (`package_id`) REFERENCES `service_packages` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_admin`
    FOREIGN KEY (`assigned_admin_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `order_payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `payment_type` ENUM('dp', 'settlement', 'full') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `proof_path` VARCHAR(255) NOT NULL,
  `status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  `verified_by` INT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_payments_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_payments_verifier`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `order_files` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `file_role` ENUM('brief', 'draft', 'final', 'revision_note_file', 'revision_output') NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_files_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_files_uploader`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `order_revisions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `requested_by` INT UNSIGNED NOT NULL,
  `revision_notes` TEXT NOT NULL,
  `status` ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_revisions_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_revisions_user`
    FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `order_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `is_internal` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_messages_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(80) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `target_type` VARCHAR(80) NOT NULL DEFAULT '',
  `target_id` BIGINT UNSIGNED NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_audit_logs_created` (`created_at`),
  INDEX `idx_audit_logs_target` (`target_type`, `target_id`),
  CONSTRAINT `fk_audit_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `comment` TEXT NOT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_testimonials_published_created` (`is_published`, `created_at`),
  CONSTRAINT `chk_testimonials_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_testimonials_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_testimonials_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `service_categories` (`id`, `name`, `slug`, `sort_order`, `is_active`) VALUES
  (1, 'Skripsi & Tugas Akhir', 'skripsi-tugas-akhir', 1, 1),
  (2, 'Olah Data Statistik (SPSS)', 'olah-data-spss', 2, 1),
  (3, 'Pembuatan Slide PPT Presentasi', 'slide-ppt-presentasi', 3, 1),
  (4, 'Rapikan Bahan & Formatting Dokumen', 'formatting-dokumen', 4, 1),
  (5, 'Pengerjaan Tugas Kuliah Harian', 'tugas-kuliah-harian', 5, 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `service_packages`
  (`id`, `category_id`, `title`, `price_type`, `base_price`, `max_price`, `max_revisions`, `default_admin_fee_percent`, `unit_label`, `description`)
VALUES
  (1, 1, 'Paket Sempro (Bab 1–3)', 'starting_from', 350000.00, NULL, 3, 65.00, 'paket', 'Pembuatan/revisi Bab 1–3, pencarian referensi jurnal, penyesuaian pedoman kampus. Mendukung DP 50%.'),
  (2, 1, 'Paket Semhas / Sidang (Bab 4–6)', 'starting_from', 450000.00, NULL, 3, 65.00, 'paket', 'Pembahasan hasil, kesimpulan, saran, dan integrasi output data. Mendukung DP 50%.'),
  (3, 1, 'Paket Full All-In (Bab 1–6)', 'starting_from', 750000.00, NULL, 5, 70.00, 'paket', 'Pengerjaan dari nol hingga siap cetak/sidang. Mendukung DP 50%.'),
  (4, 2, 'Olah Data SPSS — Paket Basic', 'range', 120000.00, 150000.00, 2, 60.00, 'paket', 'Olah data statistik dasar sesuai uji yang dibutuhkan + bonus ringkasan interpretasi hasil.'),
  (5, 2, 'Olah Data SPSS — Paket Lengkap', 'range', 180000.00, 250000.00, 2, 60.00, 'paket', 'Olah data statistik lengkap + bonus ringkasan interpretasi hasil untuk bahan jawab penguji.'),
  (6, 3, 'PPT Tugas Kuliah Biasa (5–10 Slide)', 'fixed', 50000.00, NULL, 2, 60.00, 'file', 'Desain visual modern, ringkasan poin inti (bukan textbook), siap pakai presentasi.'),
  (7, 3, 'PPT Sempro / Semhas / Sidang Premium (10–20 Slide)', 'range', 65000.00, 90000.00, 2, 60.00, 'file', 'Desain visual premium, ringkasan poin inti, siap pakai presentasi sidang.'),
  (8, 4, 'Rapikan Format Skripsi / Makalah (Layouting)', 'range', 35000.00, 60000.00, 2, 60.00, 'file', 'Setting margin, font, spasi, penomoran halaman, serta Daftar Isi/Gambar/Tabel otomatis.'),
  (9, 4, 'Rapikan Sitasi & Daftar Pustaka (Mendeley / Zotero)', 'range', 25000.00, 40000.00, 2, 60.00, 'file', 'Merapikan sitasi dan daftar pustaka otomatis menggunakan Mendeley atau Zotero.'),
  (10, 5, 'Tugas Ringkas / Resume / Esai / Soal Jawab', 'range', 20000.00, 40000.00, 1, 60.00, 'tugas', 'Pengerjaan cepat tugas kuliah harian ringkas.'),
  (11, 5, 'Makalah Lengkap + Cover & Daftar Pustaka', 'range', 45000.00, 75000.00, 2, 60.00, 'makalah', 'Penyusunan makalah lengkap beserta cover dan daftar pustaka.'),
  (12, 5, 'Laporan Praktikum / Analisis Kasus', 'range', 50000.00, 85000.00, 2, 60.00, 'laporan', 'Penyusunan laporan praktikum atau analisis kasus perkuliahan.')
ON DUPLICATE KEY UPDATE
  `price_type` = VALUES(`price_type`),
  `base_price` = VALUES(`base_price`),
  `max_price` = VALUES(`max_price`),
  `max_revisions` = VALUES(`max_revisions`),
  `default_admin_fee_percent` = VALUES(`default_admin_fee_percent`),
  `unit_label` = VALUES(`unit_label`),
  `description` = VALUES(`description`);

INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
  ('brand_name', 'MIMI JOKI'),
  ('official_whatsapp', '6282211697190'),
  ('instagram_handle', '@jasajokimu2026'),
  ('tiktok_handle', '@jasajokimu2026'),
  ('bank_info', 'Silakan atur nama bank, nomor rekening, dan atas nama di panel Super Admin.'),
  ('tiktok_url', ''),
  ('instagram_url', ''),
  ('telegram_url', ''),
  ('facebook_url', ''),
  ('youtube_url', ''),
  ('livechat_greeting', 'Halo! Ada yang bisa kami bantu terkait tugas atau skripsi Anda?')
ON DUPLICATE KEY UPDATE `setting_value` = `site_settings`.`setting_value`;
