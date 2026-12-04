-- -------------------------------------------------------------
-- Migration: Return & Exchange + POS Billing Integration
-- Additive, non-destructive schema update
-- -------------------------------------------------------------

-- 1. production_returns: Exchange POS bill & settlement tracking
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND COLUMN_NAME = 'exchange_bill_id'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD COLUMN `exchange_bill_id` int(10) unsigned DEFAULT NULL AFTER `bill_number`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND COLUMN_NAME = 'exchange_bill_number'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD COLUMN `exchange_bill_number` varchar(50) DEFAULT NULL AFTER `exchange_bill_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND COLUMN_NAME = 'replacement_total'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD COLUMN `replacement_total` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `net_amount`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND COLUMN_NAME = 'exchange_credit_applied'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD COLUMN `exchange_credit_applied` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `replacement_total`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND COLUMN_NAME = 'exchange_net_payable'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD COLUMN `exchange_net_payable` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `exchange_credit_applied`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND COLUMN_NAME = 'store_credit_generated'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD COLUMN `store_credit_generated` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `exchange_net_payable`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND COLUMN_NAME = 'store_credit_code'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD COLUMN `store_credit_code` varchar(40) DEFAULT NULL AFTER `store_credit_generated`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND INDEX_NAME = 'idx_prod_returns_exchange_bill'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD INDEX `idx_prod_returns_exchange_bill` (`exchange_bill_id`)'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 2. production_bills: Source return linkage & exchange credit offset
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bills' AND COLUMN_NAME = 'source_return_id'),
  'SELECT 1',
  'ALTER TABLE `production_bills` ADD COLUMN `source_return_id` int(10) unsigned DEFAULT NULL AFTER `bill_number`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bills' AND COLUMN_NAME = 'source_return_number'),
  'SELECT 1',
  'ALTER TABLE `production_bills` ADD COLUMN `source_return_number` varchar(50) DEFAULT NULL AFTER `source_return_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bills' AND COLUMN_NAME = 'exchange_credit_amount'),
  'SELECT 1',
  'ALTER TABLE `production_bills` ADD COLUMN `exchange_credit_amount` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `coupon_discount_amount`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bills' AND COLUMN_NAME = 'is_exchange_bill'),
  'SELECT 1',
  'ALTER TABLE `production_bills` ADD COLUMN `is_exchange_bill` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_direct_bill`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bills' AND INDEX_NAME = 'idx_prod_bills_source_return'),
  'SELECT 1',
  'ALTER TABLE `production_bills` ADD INDEX `idx_prod_bills_source_return` (`source_return_id`)'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 3. pos_coupons: Traceability back to source return when issuing Exchange Store Credit
SET @schema_sql = IF(
  NOT EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pos_coupons')
  OR EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pos_coupons' AND COLUMN_NAME = 'source_return_id'),
  'SELECT 1',
  'ALTER TABLE `pos_coupons` ADD COLUMN `source_return_id` int(10) unsigned DEFAULT NULL AFTER `issued_bill_id`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  NOT EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pos_coupons')
  OR EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pos_coupons' AND INDEX_NAME = 'idx_pos_coupons_source_return'),
  'SELECT 1',
  'ALTER TABLE `pos_coupons` ADD INDEX `idx_pos_coupons_source_return` (`source_return_id`)'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

-- 4. Nullable Foreign Keys for referential integrity
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_returns' AND CONSTRAINT_NAME = 'fk_prod_returns_exchange_bill'),
  'SELECT 1',
  'ALTER TABLE `production_returns` ADD CONSTRAINT `fk_prod_returns_exchange_bill` FOREIGN KEY (`exchange_bill_id`) REFERENCES `production_bills` (`id`) ON DELETE SET NULL'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'production_bills' AND CONSTRAINT_NAME = 'fk_prod_bills_source_return'),
  'SELECT 1',
  'ALTER TABLE `production_bills` ADD CONSTRAINT `fk_prod_bills_source_return` FOREIGN KEY (`source_return_id`) REFERENCES `production_returns` (`id`) ON DELETE SET NULL'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;
