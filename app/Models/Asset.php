<?php
/**
 * Asset Model
 * Fixed Assets, Plant Machinery, Tools and IT Equipment
 */

require_once BASE_PATH . '/app/Helpers/Database.php';

class Asset {

    private static bool $transferSchemaChecked = false;

    public static function ensureTransferSchema(): void {
        if (self::$transferSchemaChecked) return;
        self::$transferSchemaChecked = true;
        try {
            $statusCol = Database::fetchOne("SHOW COLUMNS FROM assets LIKE 'status'");
            if ($statusCol && stripos((string)($statusCol['Type'] ?? ''), 'OUTWARDED') === false) {
                Database::execute("ALTER TABLE assets MODIFY COLUMN status ENUM('IN_USE','IDLE','IN_MAINTENANCE','DAMAGED','DISPOSED','WRITTEN_OFF','OUTWARDED') NOT NULL DEFAULT 'IN_USE'");
            }
            Database::ensureColumn('assets', 'asset_outward_id', 'INT(10) UNSIGNED DEFAULT NULL');
            Database::ensureColumn('assets', 'outward_concern_id', 'INT(10) UNSIGNED DEFAULT NULL');

            Database::execute(
                "CREATE TABLE IF NOT EXISTS `asset_outwards` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            Database::execute(
                "CREATE TABLE IF NOT EXISTS `asset_outward_items` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (\Throwable $e) {
            error_log('Asset::ensureTransferSchema error: ' . $e->getMessage());
        }
    }

    public static function generateAssetCode(): string {
        $db = Database::getInstance();
        $prefix = 'AST-' . date('Y') . '-';
        $stmt = $db->prepare("SELECT asset_code FROM assets WHERE asset_code LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        if ($lastCode && preg_match('/AST-\d{4}-(\d+)/', $lastCode, $m)) {
            $nextNum = (int)$m[1] + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
    }

    public static function getMetrics(?int $concernId = null): array {
        $db = Database::getInstance();
        $cid = $concernId !== null ? $concernId : (function_exists('currentConcernId') ? currentConcernId() : null);
        $where = $cid !== null ? " WHERE COALESCE(concern_id, 1) = ?" : "";
        $params = $cid !== null ? [(int)$cid] : [];

        $scalar = static function (string $sql) use ($db, $params) {
            $st = $db->prepare($sql);
            $st->execute($params);
            return $st->fetchColumn();
        };

        $total = (int)$scalar("SELECT COUNT(*) FROM assets" . $where);
        $inUse = (int)$scalar("SELECT COUNT(*) FROM assets" . ($where ? $where . " AND" : " WHERE") . " status = 'IN_USE'");
        $maintenance = (int)$scalar("SELECT COUNT(*) FROM assets" . ($where ? $where . " AND" : " WHERE") . " status = 'IN_MAINTENANCE'");
        $totalBookVal = (float)$scalar("SELECT COALESCE(SUM(current_book_value), 0) FROM assets" . ($where ? $where . " AND" : " WHERE") . " status NOT IN ('DISPOSED','WRITTEN_OFF','OUTWARDED')");

        return [
            'total'          => $total,
            'in_use'         => $inUse,
            'in_maintenance' => $maintenance,
            'total_book_val' => $totalBookVal,
        ];
    }

    public static function getAll(array $filters = []): array {
        $db = Database::getInstance();
        $sql = "SELECT a.*, c.name AS category_name, c.icon AS category_icon, c.code AS category_code,
                       c_con.name AS concern_name, c_con.code AS concern_code
                FROM assets a
                LEFT JOIN asset_categories c ON c.id = a.category_id
                LEFT JOIN concerns c_con ON c_con.id = COALESCE(a.concern_id, 1)
                WHERE 1=1";
        $params = [];

        $cid = !empty($filters['concern_id']) ? (int)$filters['concern_id'] : (function_exists('currentConcernId') ? currentConcernId() : null);
        if ($cid !== null && $cid > 0) {
            $sql .= " AND COALESCE(a.concern_id, 1) = ?";
            $params[] = $cid;
        }

        if (!empty($filters['transferable_only'])) {
            $sql .= " AND a.status NOT IN ('OUTWARDED', 'DISPOSED', 'WRITTEN_OFF')";
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $sql .= " AND (a.asset_code LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.serial_number LIKE ? OR a.barcode_qr LIKE ?)";
            $params = array_merge($params, [$term, $term, $term, $term, $term]);
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND a.category_id = ?";
            $params[] = (int)$filters['category_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND a.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['condition_state'])) {
            $sql .= " AND a.condition_state = ?";
            $params[] = $filters['condition_state'];
        }

        $sql .= " ORDER BY a.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT a.*, c.name AS category_name, c.icon AS category_icon, c.code AS category_code,
                              u.full_name AS creator_name
                              FROM assets a
                              LEFT JOIN asset_categories c ON c.id = a.category_id
                              LEFT JOIN users u ON u.id = a.created_by
                              WHERE a.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function findByQr(string $qr): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT a.*, c.name AS category_name FROM assets a LEFT JOIN asset_categories c ON c.id = a.category_id WHERE a.barcode_qr = ? OR a.asset_code = ?");
        $stmt->execute([$qr, $qr]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): int {
        $db = Database::getInstance();
        $sql = "INSERT INTO assets (
            concern_id, asset_code, name, category_id, location_type, location_id, floor_area, brand,
            model_number, serial_number, barcode_qr, specifications, purchase_date, purchase_cost,
            vendor_name, vendor_contact, invoice_number, warranty_expiry, useful_life_years,
            salvage_value, current_book_value, status, condition_state, custodian_name,
            notes, created_by, created_at
        ) VALUES (
            :concern_id, :asset_code, :name, :category_id, :location_type, :location_id, :floor_area, :brand,
            :model_number, :serial_number, :barcode_qr, :specifications, :purchase_date, :purchase_cost,
            :vendor_name, :vendor_contact, :invoice_number, :warranty_expiry, :useful_life_years,
            :salvage_value, :current_book_value, :status, :condition_state, :custodian_name,
            :notes, :created_by, NOW()
        )";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':concern_id'         => !empty($data['concern_id']) ? (int)$data['concern_id'] : (function_exists('currentConcernId') ? (currentConcernId() ?: 1) : 1),
            ':asset_code'         => $data['asset_code'],
            ':name'               => $data['name'],
            ':category_id'        => $data['category_id'],
            ':location_type'      => $data['location_type'] ?? 'PRODUCTION',
            ':location_id'        => $data['location_id'] ?? 1,
            ':floor_area'         => $data['floor_area'] ?? null,
            ':brand'              => $data['brand'] ?? null,
            ':model_number'       => $data['model_number'] ?? null,
            ':serial_number'      => $data['serial_number'] ?? null,
            ':barcode_qr'         => $data['barcode_qr'],
            ':specifications'     => $data['specifications'] ?? null,
            ':purchase_date'      => !empty($data['purchase_date']) ? $data['purchase_date'] : null,
            ':purchase_cost'      => (float)($data['purchase_cost'] ?? 0),
            ':vendor_name'        => $data['vendor_name'] ?? null,
            ':vendor_contact'     => $data['vendor_contact'] ?? null,
            ':invoice_number'     => $data['invoice_number'] ?? null,
            ':warranty_expiry'    => !empty($data['warranty_expiry']) ? $data['warranty_expiry'] : null,
            ':useful_life_years'  => (int)($data['useful_life_years'] ?? 5),
            ':salvage_value'      => (float)($data['salvage_value'] ?? 0),
            ':current_book_value' => (float)($data['current_book_value'] ?? ($data['purchase_cost'] ?? 0)),
            ':status'             => $data['status'] ?? 'IN_USE',
            ':condition_state'    => $data['condition_state'] ?? 'GOOD',
            ':custodian_name'     => $data['custodian_name'] ?? null,
            ':notes'              => $data['notes'] ?? null,
            ':created_by'         => $data['created_by'] ?? null,
        ]);

        return (int)$db->lastInsertId();
    }

    public static function update(int $id, array $data): bool {
        $db = Database::getInstance();
        $fields = [];
        $params = [];

        $allowed = [
            'name', 'category_id', 'location_type', 'location_id', 'floor_area', 'brand',
            'model_number', 'serial_number', 'specifications', 'purchase_date', 'purchase_cost',
            'vendor_name', 'vendor_contact', 'invoice_number', 'warranty_expiry', 'useful_life_years',
            'salvage_value', 'current_book_value', 'status', 'condition_state', 'custodian_name',
            'notes'
        ];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $fields[] = "`$col` = ?";
                $params[] = $data[$col];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "`updated_at` = NOW()";
        $params[] = $id;

        $sql = "UPDATE assets SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    public static function getMaintenanceHistory(int $assetId): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM asset_maintenance_logs WHERE asset_id = ? ORDER BY service_date DESC, id DESC");
        $stmt->execute([$assetId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
