-- ============================================================================
-- Schema Database Lengkap Proyek SANDIKA
-- Mengacu pada PLAN.md Bagian 5.2 & 5.3 dan .env.example (DB_DATABASE=sandika)
-- Siap diimpor langsung ke MySQL / MariaDB:
--   mysql -u root -p < schema.sql
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `sandika`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sandika`;

-- ----------------------------------------------------------------------------
-- 1. Pengguna & Reset Kata Sandi
-- Catatan: users TIDAK menyimpan alias; alias dihitung dari HMAC(K_alias, id | alias_versi)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_induk` VARCHAR(30) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `peran` ENUM('mahasiswa', 'dosen', 'admin') NOT NULL DEFAULT 'mahasiswa',
  `alias_versi` INT UNSIGNED NOT NULL DEFAULT 1,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `remember_token` VARCHAR(100) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_nomor_induk` (`nomor_induk`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_peran_aktif` (`peran`, `aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Kategori Aspirasi
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Aspirasi (Tanpa user_id demi anonimitas; kepemilikan via owner_tag HMAC)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `aspirations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` BINARY(16) NOT NULL,
  `alias` VARCHAR(40) NOT NULL,
  `owner_tag` BINARY(32) NOT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `ciphertext` BLOB NULL,
  `iv` BINARY(16) NULL,
  `mac` BINARY(32) NULL,
  `status` ENUM('diterima', 'diproses', 'selesai') NOT NULL DEFAULT 'diterima',
  `moderation_status` ENUM('lolos', 'ditandai') NOT NULL DEFAULT 'lolos',
  `moderation_reason` VARCHAR(100) NULL,
  `is_view_once` TINYINT(1) NOT NULL DEFAULT 0,
  `is_opened` TINYINT(1) NOT NULL DEFAULT 0,
  `expires_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_aspirations_uuid` (`uuid`),
  KEY `idx_aspirations_owner_tag` (`owner_tag`),
  KEY `idx_aspirations_moderation_created` (`moderation_status`, `created_at`),
  KEY `idx_aspirations_status` (`status`),
  KEY `idx_aspirations_category` (`category_id`),
  CONSTRAINT `fk_aspirations_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Kunci Pesan Per Aspirasi (Dibungkus Master Key / MEK)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `message_keys` (
  `aspiration_id` BIGINT UNSIGNED NOT NULL,
  `wrapped_key` BINARY(32) NOT NULL,
  `iv_wrap` BINARY(16) NOT NULL,
  `mac_wrap` BINARY(32) NOT NULL,
  PRIMARY KEY (`aspiration_id`),
  CONSTRAINT `fk_message_keys_aspiration`
    FOREIGN KEY (`aspiration_id`) REFERENCES `aspirations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Metadata Foto Bukti Terenkripsi (Ciphertext disimpan sebagai file .bin)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `aspiration_images` (
  `aspiration_id` BIGINT UNSIGNED NOT NULL,
  `path` VARCHAR(120) NOT NULL,
  `width` SMALLINT UNSIGNED NOT NULL,
  `height` SMALLINT UNSIGNED NOT NULL,
  `iv` BINARY(16) NOT NULL,
  `mac` BINARY(32) NOT NULL,
  PRIMARY KEY (`aspiration_id`),
  CONSTRAINT `fk_aspiration_images_aspiration`
    FOREIGN KEY (`aspiration_id`) REFERENCES `aspirations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Daftar Kata Terlarang (Moderasi)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `forbidden_words` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `word` VARCHAR(100) NOT NULL,
  `action` ENUM('tahan', 'sensor') NOT NULL DEFAULT 'tahan',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_forbidden_words_word` (`word`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Log Anti-Spam Pengiriman (Tanpa waktu persis & tanpa aspiration_id)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `submission_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `hour_bucket` DATETIME NOT NULL,
  `count` INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submission_user_hour` (`user_id`, `hour_bucket`),
  CONSTRAINT `fk_submission_log_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Riwayat Pemeriksaan Integritas (Admin Pengaturan)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `integrity_checks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `is_intact` TINYINT(1) NOT NULL,
  `total_aspirations` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_images` INT UNSIGNED NOT NULL DEFAULT 0,
  `checked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Laporan Aspirasi oleh Pengguna (reporter_tag via HMAC, tanpa user_id)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `aspiration_id` BIGINT UNSIGNED NOT NULL,
  `reporter_tag` BINARY(32) NOT NULL,
  `reason` VARCHAR(100) NOT NULL DEFAULT 'Dilaporkan pengguna',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reports_aspiration_reporter` (`aspiration_id`, `reporter_tag`),
  CONSTRAINT `fk_reports_aspiration`
    FOREIGN KEY (`aspiration_id`) REFERENCES `aspirations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Data Awal (Kategori Default sesuai PLAN.md 5.3 & Kata Terlarang Contoh)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `categories` (`slug`, `name`) VALUES
  ('akademik', 'Akademik'),
  ('fasilitas', 'Fasilitas'),
  ('hubungan-dosen-mahasiswa', 'Hubungan dosen-mahasiswa'),
  ('kesejahteraan-diri', 'Kesejahteraan diri');

INSERT IGNORE INTO `forbidden_words` (`word`, `action`) VALUES
  ('anjing', 'tahan'),
  ('bodoh', 'sensor'),
  ('goblok', 'tahan');

SET FOREIGN_KEY_CHECKS = 1;
