-- Migration: Add Asset Transfers (Outward & Concern-Based Inward Receiving)

ALTER TABLE `assets`
  MODIFY COLUMN `status` ENUM('IN_USE','IDLE','IN_MAINTENANCE','DAMAGED','DISPOSED','WRITTEN_OFF','OUTWARDED') NOT NULL DEFAULT 'IN_USE',
  ADD COLUMN IF NOT EXISTS `asset_outward_id` INT(10) UNSIGNED DEFAULT NULL AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `outward_concern_id` INT(10) UNSIGNED DEFAULT NULL AFTER `asset_outward_id`;

CREATE TABLE IF NOT EXISTS `asset_outwards` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `outward_number` VARCHAR(50) NOT NULL,
  `concern_id` INT(10) UNSIGNED DEFAULT NULL,
  `destination_concern_id` INT(10) UNSIGNED NOT NULL,
  `vehicle_number` VARCHAR(60) DEFAULT NULL,
  `driver_name` VARCHAR(120) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `inward_status` ENUM('PENDING','RECEIVED') NOT NULL DEFAULT 'PENDING',
  `inwarded_by` INT(10) UNSIGNED DEFAULT NULL,
  `inwarded_at` DATETIME DEFAULT NULL,
  `total_assets` INT(11) NOT NULL DEFAULT 0,
  `total_book_value` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `outward_date` DATE NOT NULL,
  `created_by` INT(10) UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_asset_outward_number` (`outward_number`),
  KEY `idx_asset_outward_concern` (`concern_id`),
  KEY `idx_asset_outward_dest` (`destination_concern_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `asset_outward_items` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_outward_id` INT(10) UNSIGNED NOT NULL,
  `asset_id` INT(10) UNSIGNED NOT NULL,
  `asset_code` VARCHAR(50) NOT NULL,
  `asset_name` VARCHAR(200) NOT NULL,
  `category_name` VARCHAR(150) DEFAULT NULL,
  `serial_number` VARCHAR(150) DEFAULT NULL,
  `book_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `prev_status` VARCHAR(30) NOT NULL DEFAULT 'IN_USE',
  `created_at` DATETIME NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_asset_outward_items_parent` (`asset_outward_id`),
  KEY `idx_asset_outward_asset` (`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
