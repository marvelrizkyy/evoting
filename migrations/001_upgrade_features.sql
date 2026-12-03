-- ============================================================================
-- MIGRASI IDEMPOTEN - FITUR TAMBAHAN E-VOTING SEKOLAH
-- Jalankan sekali atau ulangi dengan aman pada database existing.
-- Migrasi ini tidak menghapus data kandidat, pemilih, admin, atau suara.
-- ============================================================================

USE `evoting_db`;

-- Jadwal pemilihan
SET @sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='settings' AND COLUMN_NAME='waktu_mulai'),
  'SELECT 1',
  'ALTER TABLE `settings` ADD COLUMN `waktu_mulai` DATETIME NULL DEFAULT NULL AFTER `status_pemilihan`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='settings' AND COLUMN_NAME='waktu_selesai'),
  'SELECT 1',
  'ALTER TABLE `settings` ADD COLUMN `waktu_selesai` DATETIME NULL DEFAULT NULL AFTER `waktu_mulai`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Kolom profil kandidat
SET @sql = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='candidates' AND COLUMN_NAME='biodata'),'SELECT 1','ALTER TABLE `candidates` ADD COLUMN `biodata` TEXT NULL AFTER `misi`');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='candidates' AND COLUMN_NAME='pengalaman_organisasi'),'SELECT 1','ALTER TABLE `candidates` ADD COLUMN `pengalaman_organisasi` TEXT NULL AFTER `biodata`');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='candidates' AND COLUMN_NAME='prestasi'),'SELECT 1','ALTER TABLE `candidates` ADD COLUMN `prestasi` TEXT NULL AFTER `pengalaman_organisasi`');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='candidates' AND COLUMN_NAME='program_kerja'),'SELECT 1','ALTER TABLE `candidates` ADD COLUMN `program_kerja` TEXT NULL AFTER `prestasi`');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='candidates' AND COLUMN_NAME='slogan'),'SELECT 1','ALTER TABLE `candidates` ADD COLUMN `slogan` VARCHAR(255) NULL AFTER `program_kerja`');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='candidates' AND COLUMN_NAME='video_url'),'SELECT 1','ALTER TABLE `candidates` ADD COLUMN `video_url` VARCHAR(500) NULL AFTER `slogan`');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Pemisahan partisipasi dan suara anonim
CREATE TABLE IF NOT EXISTS `voter_participation` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `voter_id` INT NOT NULL,
  `voted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_participation_voter_id` (`voter_id`),
  CONSTRAINT `fk_participation_voter`
    FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sinkronkan status lama pada voters
UPDATE `voters` v
INNER JOIN `voter_participation` vp ON vp.voter_id = v.id
SET v.status_memilih = 1
WHERE v.status_memilih = 0;

CREATE TABLE IF NOT EXISTS `import_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `admin_id` INT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `total_rows` INT NOT NULL DEFAULT 0,
  `success_count` INT NOT NULL DEFAULT 0,
  `failed_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_import_logs_admin` (`admin_id`),
  CONSTRAINT `fk_import_logs_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Untuk database lama: migrasi voter_id lama harus dilakukan sebelum menghapus kolom tersebut.
-- Jika kolom votes.voter_id masih ada, catat partisipasi lalu ubah tabel secara terpisah
-- setelah membuat backup lengkap. Script tidak menghapus kolom voter_id secara otomatis.
