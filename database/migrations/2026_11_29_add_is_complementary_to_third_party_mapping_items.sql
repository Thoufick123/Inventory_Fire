-- Add is_complementary to third_party_mapping_items (and ensure products.is_complementary exists)
-- Safe & idempotent for both MySQL and MariaDB.

SET @db_name = DATABASE();

SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'third_party_mapping_items' AND COLUMN_NAME = 'is_complementary'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `third_party_mapping_items` ADD COLUMN `is_complementary` TINYINT(1) NOT NULL DEFAULT 0 AFTER `sub_subcategory_id`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists_prod = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'products' AND COLUMN_NAME = 'is_complementary'
);
SET @sql_prod = IF(@col_exists_prod = 0,
    'ALTER TABLE `products` ADD COLUMN `is_complementary` TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE stmt_prod FROM @sql_prod; EXECUTE stmt_prod; DEALLOCATE PREPARE stmt_prod;
