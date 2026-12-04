-- -------------------------------------------------------------
-- Migration: Add QR Purchase Rate & Expiry Reminders Setting/Indexes
-- -------------------------------------------------------------

-- 1. qr_generations: purchase_rate, purchased_date, expiry_date
SET @schema_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qr_generations' AND COLUMN_NAME = 'purchase_rate'),
  'SELECT 1',
  'ALTER TABLE `qr_generations` ADD COLUMN `purchase_rate` decimal(12,2) DEFAULT NULL AFTER `mrp`'
);
PREPARE schema_stmt FROM @schema_sql; EXECUTE schema_stmt; DEALLOCATE PREPARE schema_stmt;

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

-- 2. Backfill purchase_rate on existing qr_generations from mapping items, purchase items, or variants
UPDATE `qr_generations` qg
LEFT JOIN `third_party_mapping_items` mi ON mi.id = qg.source_mapping_item_id
LEFT JOIN `production_purchase_items` ppi ON ppi.id = qg.source_purchase_item_id
LEFT JOIN `product_variants` pv ON pv.id = qg.variant_id
SET qg.purchase_rate = COALESCE(
    NULLIF(mi.unit_price, 0),
    NULLIF(ppi.unit_price, 0),
    NULLIF(pv.purchase_price, 0),
    NULLIF(pv.production_cost, 0),
    0.00
)
WHERE qg.purchase_rate IS NULL;

-- 3. Add index on qr_generations.expiry_date for fast Expiry Reminders queries
SET @idx_sql = IF(
  EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qr_generations' AND INDEX_NAME = 'idx_qrg_expiry_date'),
  'SELECT 1',
  'ALTER TABLE `qr_generations` ADD KEY `idx_qrg_expiry_date` (`expiry_date`, `concern_id`)'
);
PREPARE idx_stmt FROM @idx_sql; EXECUTE idx_stmt; DEALLOCATE PREPARE idx_stmt;

-- 4. Default dynamic expiry reminder window setting (30 days)
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_group`, `is_public`, `created_at`)
VALUES ('expiry_reminder_days', '30', 'reminders', 0, NOW());

-- 5. Seed Expiry Reminders CRUD permissions (view, create, edit, delete) & grant to Admin roles
INSERT IGNORE INTO `permissions` (`module`, `action`, `description`, `slug`, `created_at`) VALUES
  ('reminders', 'view',   'View Product Expiry Reminders & Remaining Days', 'reminders.view', NOW()),
  ('reminders', 'create', 'Configure Expiry Reminder Thresholds',          'reminders.create', NOW()),
  ('reminders', 'edit',   'Update Expiry Dates & Reminder Settings',       'reminders.edit', NOW()),
  ('reminders', 'delete', 'Dismiss or Clear Expiry Reminder Records',      'reminders.delete', NOW());

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.module = 'reminders'
WHERE r.slug IN ('super-admin', 'super_admin', 'admin') OR r.id IN (1, 2);
