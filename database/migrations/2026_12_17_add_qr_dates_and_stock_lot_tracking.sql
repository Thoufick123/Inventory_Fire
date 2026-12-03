-- -------------------------------------------------------------
-- Migration: Add QR Purchased/Expiry Dates & Stock Lot (FEFO/FIFO) Tracking
-- Variant IDs and encoded QR payloads remain unchanged.
-- -------------------------------------------------------------

-- 1. qr_generations: purchased_date & expiry_date
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qr_generations' AND COLUMN_NAME = 'purchased_date'),
  'SELECT 1',
  'ALTER TABLE `qr_generations` ADD COLUMN `purchased_date` date DEFAULT NULL AFTER `selling_price`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qr_generations' AND COLUMN_NAME = 'expiry_date'),
  'SELECT 1',
  'ALTER TABLE `qr_generations` ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `purchased_date`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 2. third_party_mapping_bills & third_party_mapping_items: invoice_date, purchased_date, expiry_date
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'third_party_mapping_bills' AND COLUMN_NAME = 'invoice_date'),
  'SELECT 1',
  'ALTER TABLE `third_party_mapping_bills` ADD COLUMN `invoice_date` date DEFAULT NULL AFTER `invoice_number`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'third_party_mapping_items' AND COLUMN_NAME = 'purchased_date'),
  'SELECT 1',
  'ALTER TABLE `third_party_mapping_items` ADD COLUMN `purchased_date` date DEFAULT NULL AFTER `qr_generation_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'third_party_mapping_items' AND COLUMN_NAME = 'expiry_date'),
  'SELECT 1',
  'ALTER TABLE `third_party_mapping_items` ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `purchased_date`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 3. third_party_product_variants: purchased_date & expiry_date
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'third_party_product_variants' AND COLUMN_NAME = 'purchased_date'),
  'SELECT 1',
  'ALTER TABLE `third_party_product_variants` ADD COLUMN `purchased_date` date DEFAULT NULL AFTER `qr_batch_code`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'third_party_product_variants' AND COLUMN_NAME = 'expiry_date'),
  'SELECT 1',
  'ALTER TABLE `third_party_product_variants` ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `purchased_date`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 4. stock_transactions: qr_generation_id, purchased_date, expiry_date
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_transactions' AND COLUMN_NAME = 'qr_generation_id'),
  'SELECT 1',
  'ALTER TABLE `stock_transactions` ADD COLUMN `qr_generation_id` int(10) unsigned DEFAULT NULL AFTER `reference_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_transactions' AND COLUMN_NAME = 'purchased_date'),
  'SELECT 1',
  'ALTER TABLE `stock_transactions` ADD COLUMN `purchased_date` date DEFAULT NULL AFTER `qr_generation_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_transactions' AND COLUMN_NAME = 'expiry_date'),
  'SELECT 1',
  'ALTER TABLE `stock_transactions` ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `purchased_date`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 5. production_bill_items: qr_generation_id, purchased_date, expiry_date
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bill_items' AND COLUMN_NAME = 'qr_generation_id'),
  'SELECT 1',
  'ALTER TABLE `production_bill_items` ADD COLUMN `qr_generation_id` int(10) unsigned DEFAULT NULL AFTER `variant_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bill_items' AND COLUMN_NAME = 'purchased_date'),
  'SELECT 1',
  'ALTER TABLE `production_bill_items` ADD COLUMN `purchased_date` date DEFAULT NULL AFTER `qr_generation_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bill_items' AND COLUMN_NAME = 'expiry_date'),
  'SELECT 1',
  'ALTER TABLE `production_bill_items` ADD COLUMN `expiry_date` date DEFAULT NULL AFTER `purchased_date`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 6. stock_lot_balances: lot/month-level balances for FEFO/FIFO deduction
CREATE TABLE IF NOT EXISTS `stock_lot_balances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `variant_id` int(10) unsigned NOT NULL,
  `qr_generation_id` int(10) unsigned DEFAULT NULL,
  `location_type` enum('WAREHOUSE','SHOP','PRODUCTION_UNIT','CHANNEL','OFFICE') NOT NULL,
  `location_id` int(10) unsigned NOT NULL,
  `stock_state` enum('AVAILABLE','RESERVED','DAMAGED','RETURNED') NOT NULL DEFAULT 'AVAILABLE',
  `purchased_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `lot_key` varchar(64) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `concern_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stock_lot_balance` (`variant_id`,`location_type`,`location_id`,`stock_state`,`lot_key`),
  KEY `idx_slb_fefo` (`variant_id`,`location_type`,`location_id`,`stock_state`,`expiry_date`,`purchased_date`,`id`),
  KEY `idx_slb_qr_gen` (`qr_generation_id`),
  CONSTRAINT `stock_lot_balances_ibfk_1` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. production_bill_item_lots: exact lot deduction audit per POS bill line for restore/returns
CREATE TABLE IF NOT EXISTS `production_bill_item_lots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bill_id` int(10) unsigned NOT NULL,
  `bill_item_id` int(10) unsigned NOT NULL,
  `variant_id` int(10) unsigned NOT NULL,
  `qr_generation_id` int(10) unsigned DEFAULT NULL,
  `location_type` enum('WAREHOUSE','SHOP','PRODUCTION_UNIT','CHANNEL','OFFICE') NOT NULL DEFAULT 'PRODUCTION_UNIT',
  `location_id` int(10) unsigned NOT NULL DEFAULT 0,
  `stock_state` enum('AVAILABLE','RESERVED','DAMAGED','RETURNED') NOT NULL DEFAULT 'AVAILABLE',
  `purchased_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `lot_key` varchar(64) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pbil_bill` (`bill_id`),
  KEY `idx_pbil_bill_item` (`bill_item_id`),
  KEY `idx_pbil_variant` (`variant_id`),
  CONSTRAINT `production_bill_item_lots_ibfk_1` FOREIGN KEY (`bill_id`) REFERENCES `production_bills` (`id`) ON DELETE CASCADE,
  CONSTRAINT `production_bill_item_lots_ibfk_2` FOREIGN KEY (`bill_item_id`) REFERENCES `production_bill_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
