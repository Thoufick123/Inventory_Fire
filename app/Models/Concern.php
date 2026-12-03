<?php
/**
 * Concern Model
 *
 * Owns the multi-concern master tables and the concern_id scoping columns used
 * across the application. The management UI is optional, but concern records
 * and scoping are used for access control, branding and module entitlements.
 */

class Concern {

    private static bool $schemaChecked = false;

    /**
     * Tables carrying a nullable concern_id for data scoping.
     * Legacy rows with NULL remain visible to every concern.
     */
    private const SCOPED_TABLES = [
        'cutting_batches',
        'production_batches',
        'production_bills',
        'production_expenses',
        'production_outwards',
        'production_programs',
        'production_purchases',
        'production_stock_requests',
        'purchase_inwards',
        'qc_batches',
        'qr_generations',
        'roll_damages',
        'sellers',
        'stitching_batches',
        'stock_adjustments',
        'stock_balances',
        'stock_transactions',
        'warehouses',
    ];

    /**
     * Ensure the concern master tables and scoping columns exist.
     * Idempotent and safe to call on every request.
     */
    public static function ensureSchema(): void {
        if (self::$schemaChecked) return;
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_concern_schema_checked'])) {
            self::$schemaChecked = true;
            return;
        }
        self::$schemaChecked = true;

        try {
            Database::execute("CREATE TABLE IF NOT EXISTS `concerns` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(150) NOT NULL,
                `code` VARCHAR(50) NOT NULL UNIQUE,
                `concern_type` ENUM('HEAD_OFFICE','PRODUCTION','WAREHOUSE','RETAIL') NOT NULL DEFAULT 'HEAD_OFFICE',
                `legal_name` VARCHAR(255) NULL,
                `gst_number` VARCHAR(15) NULL,
                `pan_number` VARCHAR(10) NULL,
                `address` TEXT NULL,
                `city` VARCHAR(100) NULL,
                `state` VARCHAR(100) NULL,
                `pincode` VARCHAR(10) NULL,
                `phone` VARCHAR(20) NULL,
                `email` VARCHAR(150) NULL,
                `logo_url` VARCHAR(255) NULL,
                `invoice_prefix` VARCHAR(20) DEFAULT 'INV',
                `po_prefix` VARCHAR(20) DEFAULT 'PO',
                `dispatch_prefix` VARCHAR(20) DEFAULT 'DSP',
                `is_active` TINYINT(1) DEFAULT 1,
                `created_by` INT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_concerns_code` (`code`),
                INDEX `idx_concerns_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            Database::execute("CREATE TABLE IF NOT EXISTS `concern_modules` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `concern_id` INT NOT NULL,
                `module_key` VARCHAR(50) NOT NULL,
                `is_enabled` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_concern_module` (`concern_id`, `module_key`),
                CONSTRAINT `fk_concern_module_concern` FOREIGN KEY (`concern_id`)
                    REFERENCES `concerns`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Ensure concern_type exists on concerns
            Database::ensureColumn('concerns', 'concern_type', "ENUM('HEAD_OFFICE','PRODUCTION','WAREHOUSE','RETAIL') NOT NULL DEFAULT 'HEAD_OFFICE' AFTER `code`");

            // Referenced by isProductionConcern(); absent on older installs.
            Database::ensureColumn('production_units', 'concern_id', 'INT NULL AFTER `id`');

            // Scoping columns referenced by the production/stock models and controllers.
            foreach (self::SCOPED_TABLES as $table) {
                Database::ensureColumn($table, 'concern_id', 'INT NULL');

                $indexName = 'idx_' . $table . '_concern_id';
                $hasIndex = Database::fetchOne(
                    "SELECT 1 FROM information_schema.STATISTICS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1",
                    [$table, $indexName]
                );
                if (!$hasIndex) {
                    try {
                        Database::execute("CREATE INDEX `$indexName` ON `$table` (`concern_id`)");
                    } catch (Throwable $e) {
                        // Column presence is what matters; ignore index creation races.
                    }
                }
            }

            // Auto-clean unconfigured dummy default concern (CN-01 / GRM Apparels) if previously auto-seeded
            try {
                $dummy = Database::fetchOne(
                    "SELECT id FROM concerns 
                     WHERE (code = 'CN-01' OR name = 'GRM Apparels' OR name = 'GRM Apparels Unit 1') 
                       AND (created_by IS NULL OR created_by = 0)
                       AND legal_name IS NULL 
                       AND gst_number IS NULL 
                       AND address IS NULL 
                     LIMIT 1"
                );
                if ($dummy) {
                    $dummyId = (int)$dummy['id'];
                    $hasUnits = Database::fetchOne("SELECT 1 FROM production_units WHERE concern_id = ? LIMIT 1", [$dummyId]);
                    $hasPurchases = Database::fetchOne("SELECT 1 FROM production_purchases WHERE concern_id = ? LIMIT 1", [$dummyId]);
                    $hasBills = Database::fetchOne("SELECT 1 FROM production_bills WHERE concern_id = ? LIMIT 1", [$dummyId]);
                    if (!$hasUnits && !$hasPurchases && !$hasBills) {
                        Database::execute("DELETE FROM user_concerns WHERE concern_id = ?", [$dummyId]);
                        Database::execute("DELETE FROM concern_modules WHERE concern_id = ?", [$dummyId]);
                        Database::execute("DELETE FROM concerns WHERE id = ?", [$dummyId]);
                    }
                }
            } catch (Throwable $e) {
                // Ignore cleanup errors
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['_concern_schema_checked'] = 1;
            }
        } catch (Throwable $e) {
            error_log("Concern schema bootstrap failed: " . $e->getMessage());
        }
    }

    /**
     * Get all active concerns.
     */
    public static function getAllActive(): array {
        self::ensureSchema();
        return Database::fetchAll("SELECT * FROM concerns WHERE is_active = 1 ORDER BY id ASC") ?: [];
    }

    /**
     * Get active concerns that have Production access enabled (for Cutting Outward).
     */
    public static function getProductionEnabledConcerns(?int $excludeConcernId = null): array {
        self::ensureSchema();
        $sql = "SELECT id, name, code, concern_type FROM concerns WHERE is_active = 1";
        $params = [];
        if ($excludeConcernId) {
            $sql .= " AND id != ?";
            $params[] = $excludeConcernId;
        }
        $sql .= " ORDER BY name ASC";
        $concerns = Database::fetchAll($sql, $params) ?: [];
        if (empty($concerns)) {
            return [];
        }

        $disabledProduction = [];
        $explicitProductionEnabled = [];
        try {
            $modRows = Database::fetchAll("SELECT concern_id, module_key, is_enabled FROM concern_modules") ?: [];
            $hasAnyDisabledByCid = [];
            $prodEnabledByCid = [];
            foreach ($modRows as $mr) {
                $mCid = (int)$mr['concern_id'];
                $mKey = (string)($mr['module_key'] ?? '');
                $isEn = (int)($mr['is_enabled'] ?? 1);
                if ($mKey === 'production') {
                    if ($isEn === 0) {
                        $disabledProduction[$mCid] = true;
                    } else {
                        $prodEnabledByCid[$mCid] = true;
                    }
                } elseif ($isEn === 0) {
                    $hasAnyDisabledByCid[$mCid] = true;
                }
            }
            // If Module Entitlement Matrix was explicitly customized for a concern and kept 'production' ON
            foreach ($prodEnabledByCid as $mCid => $_) {
                if (!empty($hasAnyDisabledByCid[$mCid])) {
                    $explicitProductionEnabled[$mCid] = true;
                }
            }
        } catch (Throwable $e) {}

        if (!class_exists('User') && file_exists(__DIR__ . '/User.php')) {
            require_once __DIR__ . '/User.php';
        }
        $staffProdConcerns = [];
        try {
            $staffRows = Database::fetchAll(
                "SELECT uc.concern_id, u.id AS user_id, COALESCE(NULLIF(uc.role_id, 0), u.role_id) AS effective_role_id
                 FROM user_concerns uc
                 JOIN users u ON u.id = uc.user_id
                 WHERE u.is_active = 1
                   AND (u.role_id != 1 AND u.username != 'admin')"
            ) ?: [];
            foreach ($staffRows as $sr) {
                $sCid = (int)$sr['concern_id'];
                $sUid = (int)$sr['user_id'];
                $sRid = (int)$sr['effective_role_id'];
                if ($sCid <= 0 || $sUid <= 0 || !empty($staffProdConcerns[$sCid])) {
                    continue;
                }
                if (class_exists('User') && User::hasConcernPermissionOverride($sUid, $sCid)) {
                    $hasMod = (bool)Database::fetchOne(
                        "SELECT 1 FROM user_concern_permissions ucp
                         JOIN permissions p ON p.id = ucp.permission_id
                         WHERE ucp.user_id = ? AND ucp.concern_id = ?
                           AND p.module IN ('production', 'cutting', 'stitching')
                         LIMIT 1",
                        [$sUid, $sCid]
                    );
                } elseif (class_exists('User') && User::hasPermissionOverride($sUid)) {
                    $hasMod = (bool)Database::fetchOne(
                        "SELECT 1 FROM user_permissions up
                         JOIN permissions p ON p.id = up.permission_id
                         WHERE up.user_id = ?
                           AND p.module IN ('production', 'cutting', 'stitching')
                         LIMIT 1",
                        [$sUid]
                    );
                } else {
                    $hasMod = $sRid > 0 && (bool)Database::fetchOne(
                        "SELECT 1 FROM role_permissions rp
                         JOIN permissions p ON p.id = rp.permission_id
                         WHERE rp.role_id = ?
                           AND p.module IN ('production', 'cutting', 'stitching')
                         LIMIT 1",
                        [$sRid]
                    );
                }
                if ($hasMod) {
                    $staffProdConcerns[$sCid] = true;
                }
            }
        } catch (Throwable $e) {}

        $result = [];
        foreach ($concerns as $c) {
            $cid = (int)$c['id'];
            if (!empty($disabledProduction[$cid])) {
                continue;
            }
            $hasProdAccess = !empty($explicitProductionEnabled[$cid])
                || (function_exists('isProductionConcern') && isProductionConcern($cid))
                || !empty($staffProdConcerns[$cid]);
            if ($hasProdAccess) {
                $result[] = $c;
            }
        }

        return $result;
    }

    /**
     * Find a concern by ID.
     */
    public static function find(int $id): ?array {
        self::ensureSchema();
        return Database::fetchOne("SELECT * FROM concerns WHERE id = ?", [$id]);
    }
}
