CREATE TABLE IF NOT EXISTS `media_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `concern_id` int unsigned NOT NULL DEFAULT 0,
  `sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `content_md5` char(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(64) NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `storage_url` varchar(500) NOT NULL,
  `source_folder` varchar(150) NOT NULL,
  `catalog_reusable` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_media_concern_hash` (`concern_id`, `sha256`),
  KEY `idx_media_hash` (`sha256`),
  KEY `idx_media_concern_md5` (`concern_id`, `content_md5`),
  KEY `idx_media_concern_archive_id` (`concern_id`, `archived_at`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `permissions` (`module`, `action`, `description`, `slug`, `created_at`) VALUES
  ('media_manager', 'view', 'Browse and reuse images in the Media Manager', 'media_manager.view', NOW()),
  ('media_manager', 'create', 'Upload images to the Media Manager', 'media_manager.create', NOW()),
  ('media_manager', 'edit', 'Rename, archive and restore library entries', 'media_manager.edit', NOW());

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE (r.id = 1 OR r.slug IN ('super-admin', 'super_admin', 'admin'))
  AND p.module = 'media_manager';

-- Register existing application images by URL without downloading or re-uploading them.
-- The original file bytes are unavailable for these entries, so their key is derived from the stored URL.
INSERT INTO media_images (concern_id, sha256, original_name, mime_type, size_bytes, storage_url, source_folder, catalog_reusable)
SELECT scope_id, SHA2(CONCAT('legacy:', file_url), 256),
       LEFT(SUBSTRING_INDEX(SUBSTRING_INDEX(file_url, '?', 1), '/', -1), 255),
       CONCAT('image/', LOWER(SUBSTRING_INDEX(SUBSTRING_INDEX(file_url, '?', 1), '.', -1))),
       0, file_url, source_folder, catalog_reusable
FROM (
  SELECT COALESCE(concern_id, 1) AS scope_id, image_url AS file_url, 'grm_inventory/catalog' AS source_folder, 1 AS catalog_reusable
  FROM products
  UNION ALL
  SELECT COALESCE(p.concern_id, 1), v.image_url, 'grm_inventory/catalog', 1
  FROM product_variants v JOIN products p ON p.id = v.product_id
  UNION ALL
  SELECT id, logo_url, 'grm_inventory/concerns', 0
  FROM concerns
  UNION ALL
  SELECT COALESCE(concern_id, 1), logo_url, 'grm_inventory/production_units', 0
  FROM production_units
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/assets', 0
  FROM assets
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/sellers/rolls', 0
  FROM seller_rolls
  UNION ALL
  SELECT COALESCE(concern_id, 1), roll_photo, 'grm_inventory/sellers', 0
  FROM sellers
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/damages', 0
  FROM roll_damages
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/damage_outwards', 0
  FROM damage_outwards
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/warehouse_rework', 0
  FROM production_warehouse_reworks
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/production/expenses', 0
  FROM production_expenses
  UNION ALL
  SELECT COALESCE(concern_id, 1), upi_payment_screenshot_url, 'grm_inventory/production/billing', 0
  FROM production_bills
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/stitching_wastage', 0
  FROM stitching_wastage_sales
  UNION ALL
  SELECT COALESCE(concern_id, 1), photo_url, 'grm_inventory/wastage', 0
  FROM wastage_sales
  UNION ALL
  SELECT COALESCE(b.concern_id, 1), i.item_image_url, 'grm_inventory/mapping_items', 0
  FROM third_party_mapping_items i JOIN third_party_mapping_bills b ON b.id = i.mapping_bill_id
) AS legacy_images
WHERE (file_url LIKE 'https://res.cloudinary.com/%/image/upload/%' OR file_url LIKE 'uploads/%' OR file_url LIKE 'public/uploads/%')
  AND file_url NOT LIKE '%/media_library/%'
  AND LOWER(SUBSTRING_INDEX(file_url, '?', 1)) REGEXP '[.](avif|bmp|gif|jpeg|jpg|png|webp)$'
  AND NOT EXISTS (SELECT 1 FROM media_images m WHERE m.concern_id = scope_id AND m.storage_url = file_url)
ON DUPLICATE KEY UPDATE catalog_reusable = GREATEST(media_images.catalog_reusable, VALUES(catalog_reusable));
