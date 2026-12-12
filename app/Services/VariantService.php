<?php
/**
 * VariantService — Central Product Variant ID Management Engine
 *
 * Implements:
 * 1. Collision-safe Variant ID generation (e.g. V001, V002...)
 * 2. Duplicate combination validation
 * 3. QR code resolution & linking
 * 4. Production unit inventory integration
 */

require_once BASE_PATH . '/app/Models/ProductVariant.php';
require_once BASE_PATH . '/app/Models/Design.php';
require_once BASE_PATH . '/app/Services/StockService.php';

class VariantService {

    /**
     * Generate the next collision-safe human-readable Variant ID (e.g. V0001, V0002).
     */
    public static function generateNextVariantCode(): string {
        $db = Database::getInstance();
        
        // Keep product and asset QR identities in one collision-free Vxxxx sequence.
        $rows = Database::fetchAll(
            "SELECT variant_code AS code FROM product_variants WHERE variant_code IS NOT NULL
             UNION ALL
             SELECT qr_code AS code FROM product_variants WHERE qr_code IS NOT NULL
             UNION ALL
             SELECT barcode_qr AS code FROM assets WHERE barcode_qr IS NOT NULL
             UNION ALL
             SELECT asset_code AS code FROM assets WHERE asset_code IS NOT NULL"
        );
        $maxNum = 0;
        foreach ($rows as $r) {
            $code = $r['code'];
            if (preg_match('/^V(\d+)$/i', $code, $m)) {
                $num = (int)$m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        // Keep sequential Vxxxx numbering without skipping gaps from deleted/rolled-back IDs
        $next = $maxNum + 1;

        // Verify collision-free loop
        do {
            $candidate = 'V' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
            $exists = Database::fetchOne(
                "SELECT id FROM product_variants WHERE variant_code = ? OR qr_code = ?
                 UNION ALL
                 SELECT id FROM assets WHERE barcode_qr = ? OR asset_code = ?
                 LIMIT 1",
                [$candidate, $candidate, $candidate, $candidate]
            );
            if (!$exists) {
                return $candidate;
            }
            $next++;
        } while (true);
    }

    /**
     * Validate whether an attribute combination already exists under the parent catalog.
     */
    public static function checkDuplicateCombination(
        int $productId,
        ?int $colorId = null,
        ?int $designId = null,
        ?int $sizeId = null,
        ?int $excludeVariantId = null,
        ?float $identitySellingPrice = null
    ): bool {
        $colorVal = $colorId ? (int)$colorId : 0;
        $designVal = $designId ? (int)$designId : 0;
        $sizeVal = $sizeId ? (int)$sizeId : 0;
        $hash = self::buildAttributeHash($productId, $colorVal, $designVal, $sizeVal, $identitySellingPrice);

        $sql = "SELECT id FROM product_variants WHERE attr_hash = ?";
        $params = [$hash];

        if ($excludeVariantId) {
            $sql .= " AND id != ?";
            $params[] = $excludeVariantId;
        }

        $existing = Database::fetchOne($sql, $params);
        return !empty($existing);
    }

    private static function buildAttributeHash(
        int $productId,
        int $colorId,
        int $designId,
        int $sizeId,
        ?float $identitySellingPrice = null
    ): string {
        $hash = $productId . ':' . $colorId . ':' . $designId . ':' . $sizeId;
        if ($identitySellingPrice !== null) {
            $hash .= ':SP=' . number_format(max(0.0, round($identitySellingPrice, 2)), 2, '.', '');
        }
        return $hash;
    }

    public static function buildThirdPartyIdentityHash(
        int $concernId,
        int $catId,
        int $subCatId,
        int $subSubCatId,
        float $sellingPrice,
        int $colorId,
        int $sizeId
    ): string {
        return sprintf(
            'TP:%d:%d:%d:%d:SP=%s:%d:%d',
            $concernId,
            $catId,
            $subCatId,
            $subSubCatId,
            number_format(max(0.0, round($sellingPrice, 2)), 2, '.', ''),
            $colorId,
            $sizeId
        );
    }

    public static function buildRollIdentityHash(
        int $concernId,
        int $colorId,
        int $designId,
        float $materialAmount
    ): string {
        return sprintf(
            'ROLL:%d:%d:%d:AMT=%s',
            $concernId,
            $colorId,
            $designId,
            number_format(max(0.0, round($materialAmount, 2)), 2, '.', '')
        );
    }

    /**
     * Create a new Variant record.
     */
    public static function createVariant(array $data, bool $allowDeferredProduction = false): array {
        $productId = (int)($data['product_id'] ?? 0);
        if ($productId <= 0) {
            throw new InvalidArgumentException("Please select a valid Parent Catalog.");
        }

        $product = Database::fetchOne(
            "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?",
            [$productId]
        );
        if (!$product) {
            throw new InvalidArgumentException("Parent Catalog not found.");
        }
        if ((int)($product['variants_deferred'] ?? 0) === 1 && !$allowDeferredProduction) {
            throw new RuntimeException('Variants for this production style are created after stitching is completed and QR codes are generated.');
        }

        $colorId = !empty($data['color_id']) ? (int)$data['color_id'] : null;
        $designId = !empty($data['design_id']) ? (int)$data['design_id'] : null;
        $sizeId = !empty($data['size_id']) ? (int)$data['size_id'] : null;

        // Calculate attribute uniqueness hash
        $colorVal = $colorId ? (int)$colorId : 0;
        $designVal = $designId ? (int)$designId : 0;
        $sizeVal = $sizeId ? (int)$sizeId : 0;
        $sellingPrice = max(0.0, round((float)($data['selling_price'] ?? 0), 2));
        $identitySellingPrice = array_key_exists('identity_selling_price', $data)
            ? max(0.0, round((float)$data['identity_selling_price'], 2))
            : null;
        if (!empty($data['attr_hash_override'])) {
            $attrHash = (string)$data['attr_hash_override'];
            $dupHash = Database::fetchOne("SELECT id FROM product_variants WHERE attr_hash = ?", [$attrHash]);
            if ($dupHash) {
                throw new RuntimeException("A variant with this exact identity already exists!");
            }
        } else {
            $attrHash = self::buildAttributeHash($productId, $colorVal, $designVal, $sizeVal, $identitySellingPrice);

            // Check duplicate combination
            if (self::checkDuplicateCombination($productId, $colorId, $designId, $sizeId, null, $identitySellingPrice)) {
                $identityFields = $identitySellingPrice !== null
                    ? 'Color, Design, Size, and Selling Price'
                    : 'Color, Design, and Size';
                throw new RuntimeException("A variant with this exact combination of {$identityFields} already exists in this Catalog!");
            }
        }

        // Generate variant_code
        $variantCode = !empty($data['variant_code']) ? strtoupper(trim($data['variant_code'])) : self::generateNextVariantCode();
        $codeExists = Database::fetchOne(
            "SELECT id FROM product_variants WHERE variant_code = ? OR qr_code = ?
             UNION ALL
             SELECT id FROM assets WHERE barcode_qr = ? OR asset_code = ?
             LIMIT 1",
            [$variantCode, $variantCode, $variantCode, $variantCode]
        );
        if ($codeExists) {
            $variantCode = self::generateNextVariantCode();
        }

        // Assign QR Code: default to variant_code so the variant has a permanent, scannable QR identity
        $qrCode = !empty($data['qr_code']) ? strtoupper(trim($data['qr_code'])) : $variantCode;
        if ($qrCode) {
            $qrExists = Database::fetchOne("SELECT id FROM product_variants WHERE qr_code = ?", [$qrCode]);
            if ($qrExists) {
                $qrCode = $variantCode;
            }
        }

        $mrp = max(0.0, (float)($data['mrp'] ?? 0));
        $productionCost = max(0.0, (float)($data['production_cost'] ?? 0));
        $purchasePrice = max(0.0, (float)($data['purchase_price'] ?? $productionCost));
        $hsnCode = !empty($data['hsn_code']) ? trim($data['hsn_code']) : ($product['hsn_code'] ?? '6109');
        $gstRate = isset($data['gst_rate']) ? (float)$data['gst_rate'] : (float)($product['gst_percentage'] ?? 5.0);
        $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;
        $mfgDateRaw = $data['purchased_date'] ?? ($data['mfg_date'] ?? null);
        $expDateRaw = $data['expiry_date'] ?? null;
        if (function_exists('validatePurchasedExpiryDates')) {
            [$mfgDate, $expiryDate] = validatePurchasedExpiryDates($mfgDateRaw, $expDateRaw);
        } else {
            $mfgDate = !empty($mfgDateRaw) ? (string)$mfgDateRaw : null;
            $expiryDate = !empty($expDateRaw) ? (string)$expDateRaw : null;
        }

        $prodCode = trim((string)($product['code'] ?? ''));
        $sku = !empty($data['sku']) ? strtoupper(trim((string)$data['sku'])) : (($prodCode !== '' ? $prodCode . '-' : 'SKU-') . $variantCode);
        if (Database::fetchOne("SELECT id FROM product_variants WHERE sku = ? LIMIT 1", [$sku])) {
            $sku = ($prodCode !== '' ? $prodCode . '-' : 'SKU-') . $variantCode;
            $skuSuffix = 2;
            while (Database::fetchOne("SELECT id FROM product_variants WHERE sku = ? LIMIT 1", [$sku])) {
                $sku = ($prodCode !== '' ? $prodCode . '-' : 'SKU-') . $variantCode . '-' . $skuSuffix++;
            }
        }

        Database::beginTransaction();
        try {
            Database::execute(
                "INSERT INTO product_variants 
                 (variant_code, sku, product_id, size_id, color_id, design_id, attr_hash, hsn_code, gst_rate, qr_code, mrp, purchase_price, production_cost, selling_price, mfg_date, expiry_date, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $variantCode,
                    $sku,
                    $productId,
                    $sizeId,
                    $colorId,
                    $designId,
                    $attrHash,
                    $hsnCode,
                    $gstRate,
                    $qrCode,
                    $mrp,
                    $purchasePrice,
                    $productionCost,
                    $sellingPrice,
                    $mfgDate,
                    $expiryDate,
                    $isActive
                ]
            );

            $variantId = (int)Database::lastInsertId();
            Database::commit();

            return ProductVariant::find($variantId);
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Update an existing Variant.
     * Prevents altering identity attributes (catalog, color, design, size, SKU) if historical records exist.
     */
    public static function updateVariant(int $id, array $data): array {
        $variant = ProductVariant::find($id);
        if (!$variant) {
            throw new InvalidArgumentException("Variant not found.");
        }

        $hasHistory = ProductVariant::hasHistory($id);

        $colorId = array_key_exists('color_id', $data) ? (!empty($data['color_id']) ? (int)$data['color_id'] : null) : $variant['color_id'];
        $designId = array_key_exists('design_id', $data) ? (!empty($data['design_id']) ? (int)$data['design_id'] : null) : $variant['design_id'];
        $sizeId = array_key_exists('size_id', $data) ? (!empty($data['size_id']) ? (int)$data['size_id'] : null) : $variant['size_id'];
        $sellingPrice = isset($data['selling_price'])
            ? max(0.0, round((float)$data['selling_price'], 2))
            : (float)$variant['selling_price'];
        $identitySellingPrice = strpos((string)($variant['attr_hash'] ?? ''), ':SP=') !== false
            ? $sellingPrice
            : null;
        $structureChanged = $colorId != $variant['color_id']
            || $designId != $variant['design_id']
            || $sizeId != $variant['size_id'];

        if ($hasHistory && $structureChanged) {
            throw new RuntimeException("Cannot alter Color, Design, or Size for this variant because it already has inventory, batch, or billing history.");
        }
        $identityChanged = $structureChanged
            || ($identitySellingPrice !== null && $sellingPrice !== (float)$variant['selling_price']);
        if ($identityChanged && self::checkDuplicateCombination(
            (int)$variant['product_id'],
            $colorId,
            $designId,
            $sizeId,
            $id,
            $identitySellingPrice
        )) {
            throw new RuntimeException("Another variant with this exact identity already exists in this Catalog!");
        }

        // Compute updated attribute hash
        $cVal = $colorId ? (int)$colorId : 0;
        $dVal = $designId ? (int)$designId : 0;
        $sVal = $sizeId ? (int)$sizeId : 0;
        $attrHash = self::buildAttributeHash((int)$variant['product_id'], $cVal, $dVal, $sVal, $identitySellingPrice);

        $mrp = isset($data['mrp']) ? max(0.0, (float)$data['mrp']) : (float)$variant['mrp'];
        $productionCost = isset($data['production_cost']) ? max(0.0, (float)$data['production_cost']) : (float)$variant['production_cost'];
        $purchasePrice = isset($data['purchase_price']) ? max(0.0, (float)$data['purchase_price']) : (float)$variant['purchase_price'];
        $hsnCode = isset($data['hsn_code']) ? trim($data['hsn_code']) : $variant['hsn_code'];
        $gstRate = isset($data['gst_rate']) ? (float)$data['gst_rate'] : (float)$variant['gst_rate'];
        $isActive = isset($data['is_active']) ? (int)$data['is_active'] : (int)$variant['is_active'];

        $sku = isset($data['sku']) ? strtoupper(trim((string)$data['sku'])) : (string)$variant['sku'];
        if ($sku === '') {
            throw new InvalidArgumentException("Variant ID (SKU) cannot be empty.");
        }
        if ($sku !== (string)$variant['sku']) {
            $dupSku = Database::fetchOne("SELECT id FROM product_variants WHERE sku = ? AND id != ? LIMIT 1", [$sku, $id]);
            if ($dupSku) {
                throw new RuntimeException("Variant ID '{$sku}' is already in use by another variant.");
            }
        }
        $hasMfg = array_key_exists('purchased_date', $data) || array_key_exists('mfg_date', $data);
        $hasExp = array_key_exists('expiry_date', $data);
        $mfgDateRaw = $hasMfg ? ($data['purchased_date'] ?? ($data['mfg_date'] ?? null)) : ($variant['mfg_date'] ?? null);
        $expDateRaw = $hasExp ? ($data['expiry_date'] ?? null) : ($variant['expiry_date'] ?? null);
        if (function_exists('validatePurchasedExpiryDates')) {
            [$mfgDate, $expiryDate] = validatePurchasedExpiryDates($mfgDateRaw, $expDateRaw);
        } else {
            $mfgDate = !empty($mfgDateRaw) ? (string)$mfgDateRaw : null;
            $expiryDate = !empty($expDateRaw) ? (string)$expDateRaw : null;
        }

        Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE product_variants SET
                    sku = ?, color_id = ?, design_id = ?, size_id = ?, attr_hash = ?,
                    mrp = ?, selling_price = ?, production_cost = ?, purchase_price = ?,
                    hsn_code = ?, gst_rate = ?, mfg_date = ?, expiry_date = ?, is_active = ?
                 WHERE id = ?",
                [
                    $sku, $colorId, $designId, $sizeId, $attrHash,
                    $mrp, $sellingPrice, $productionCost, $purchasePrice,
                    $hsnCode, $gstRate, $mfgDate, $expiryDate, $isActive,
                    $id
                ]
            );
            Database::commit();

            return ProductVariant::find($id);
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Resolve a scanned QR code to its exact Variant and real-time Production Unit stock.
     */
    public static function resolveQrCode(string $rawQr, ?int $productionUnitId = null): ?array {
        $code = strtoupper(trim($rawQr));
        if ($code === '') return null;

        // Try exact QR match or Variant Code match
        $variant = ProductVariant::findByQr($code);
        if (!$variant) {
            return null;
        }

        // Fetch real-time available stock at production units
        $variantId = (int)$variant['id'];
        $stock = self::getVariantStock($variantId, $productionUnitId);

        return array_merge($variant, [
            'available_stock'   => $stock['available_qty'],
            'production_unit_id'=> $productionUnitId,
            'unit_stock_breakdown' => $stock['breakdown']
        ]);
    }

    /**
     * Get real-time stock balance for a variant at Production Units.
     */
    public static function getVariantStock(int $variantId, ?int $productionUnitId = null): array {
        $params = [$variantId];
        $sql = "SELECT sb.*,
                       CASE WHEN sb.location_type = 'WAREHOUSE' THEN w.name ELSE pu.name END AS unit_name
                FROM stock_balances sb
                LEFT JOIN production_units pu ON sb.location_type = 'PRODUCTION_UNIT' AND pu.id = sb.location_id
                LEFT JOIN warehouses w ON sb.location_type = 'WAREHOUSE' AND w.id = sb.location_id
                WHERE sb.variant_id = ?
                  AND sb.location_type IN ('PRODUCTION_UNIT', 'WAREHOUSE')
                  AND sb.stock_state = 'AVAILABLE'";

        if ($productionUnitId) {
            $sql .= " AND sb.location_type = 'PRODUCTION_UNIT' AND sb.location_id = ?";
            $params[] = $productionUnitId;
        }

        $rows = Database::fetchAll($sql, $params);
        $total = 0.0;
        $breakdown = [];

        foreach ($rows as $r) {
            $qty = (float)$r['quantity'];
            $total += $qty;
            $locLabel = $r['unit_name'] ?? (($r['location_type'] === 'WAREHOUSE' ? 'Warehouse #' : 'Unit #') . $r['location_id']);
            if ($r['location_type'] === 'WAREHOUSE' && !empty($r['unit_name'])) {
                $locLabel .= ' (Warehouse)';
            }
            $breakdown[] = [
                'unit_id'       => (int)$r['location_id'],
                'location_type' => $r['location_type'],
                'unit_name'     => $locLabel,
                'quantity'      => $qty
            ];
        }

        return [
            'available_qty' => $total,
            'breakdown'     => $breakdown
        ];
    }

    /**
     * Query variants with rich filtering and pagination.
     */
    public static function listVariants(array $filters = []): array {
        try {
            Database::execute("
                UPDATE product_variants 
                SET qr_code = COALESCE(NULLIF(variant_code, ''), CONCAT('V', LPAD(id, 4, '0')))
                WHERE (qr_code IS NULL OR qr_code = '')
            ");
        } catch (\Throwable $e) {}

        $sql = "SELECT pv.*,
                       COALESCE(NULLIF(pv.qr_code, ''), NULLIF(pv.variant_code, ''), CONCAT('V', LPAD(pv.id, 4, '0'))) as qr_code,
                       COALESCE(NULLIF(pv.variant_code, ''), CONCAT('V', LPAD(pv.id, 4, '0'))) as variant_code,
                       p.name as product_name,
                       p.concern_id as product_concern_id,
                       c_con.name as concern_name, c_con.code as concern_code,
                       c.name as category_name, c.id as category_id,
                       sc.name as subcategory_name, sc.id as subcategory_id,
                       b.name as brand_name,
                       col.name as color_name, col.hex_code as color_hex,
                       d.name as design_name, d.code as design_code,
                       s.name as size_name, s.code as size_code,
                       (COALESCE(stk.total_stock, 0) + COALESCE(qc_stk.total_stock, 0)) as current_stock
                FROM product_variants pv
                JOIN products p ON p.id = pv.product_id
                LEFT JOIN concerns c_con ON c_con.id = COALESCE(p.concern_id, 1)
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN subcategories sc ON sc.id = p.subcategory_id
                LEFT JOIN brands b ON b.id = p.brand_id
                LEFT JOIN colors col ON col.id = pv.color_id
                LEFT JOIN designs d ON d.id = pv.design_id
                LEFT JOIN sizes s ON s.id = pv.size_id
                LEFT JOIN (
                    SELECT variant_id, SUM(quantity) as total_stock
                    FROM stock_balances
                    WHERE location_type = 'PRODUCTION_UNIT' AND stock_state = 'AVAILABLE'
                    GROUP BY variant_id
                ) stk ON stk.variant_id = pv.id
                LEFT JOIN (
                    SELECT qi.variant_id, 
                           GREATEST(0, SUM(qi.passed_qty) - COALESCE(ow.out_qty, 0) - COALESCE(bl.bill_qty, 0)) as total_stock
                    FROM qc_items qi
                    LEFT JOIN (
                        SELECT pbi.variant_id, SUM(pbi.quantity) as out_qty
                        FROM production_batch_items pbi
                        WHERE pbi.variant_id > 0
                        GROUP BY pbi.variant_id
                    ) ow ON ow.variant_id = qi.variant_id
                    LEFT JOIN (
                        SELECT pbi2.variant_id, SUM(pbi2.quantity) as bill_qty
                        FROM production_bill_items pbi2
                        WHERE pbi2.variant_id > 0
                        GROUP BY pbi2.variant_id
                    ) bl ON bl.variant_id = qi.variant_id
                    WHERE qi.passed_qty > 0 AND qi.variant_id IS NOT NULL AND qi.variant_id > 0
                    GROUP BY qi.variant_id
                ) qc_stk ON qc_stk.variant_id = pv.id
                WHERE 1 = 1";
        
        $params = [];

        if (!empty($filters['search'])) {
            $s = '%' . trim($filters['search']) . '%';
            $sql .= " AND (
                pv.variant_code LIKE ? 
                OR pv.qr_code LIKE ? 
                OR p.name LIKE ? 
                OR col.name LIKE ? 
                OR d.name LIKE ? 
                OR s.name LIKE ?
            )";
            $params = array_merge($params, [$s, $s, $s, $s, $s, $s]);
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND p.category_id = ?";
            $params[] = (int)$filters['category_id'];
        }

        if (!empty($filters['subcategory_id'])) {
            $sql .= " AND p.subcategory_id = ?";
            $params[] = (int)$filters['subcategory_id'];
        }

        if (!empty($filters['product_id'])) {
            $sql .= " AND pv.product_id = ?";
            $params[] = (int)$filters['product_id'];
        }

        if (!empty($filters['hide_unstocked_deferred'])) {
            $sql .= " AND (COALESCE(p.variants_deferred, 0) = 0 OR pv.is_active = 1)
                      AND (
                          UPPER(COALESCE(p.source_type, '')) <> 'EXTERNAL_PURCHASE'
                          OR EXISTS (SELECT 1 FROM qr_generations qg WHERE qg.variant_id = pv.id)
                          OR EXISTS (SELECT 1 FROM qr_generation_items qgi WHERE qgi.variant_id = pv.id)
                          OR EXISTS (SELECT 1 FROM stock_balances sb WHERE sb.variant_id = pv.id AND sb.quantity > 0)
                      )";
        }

        if (!empty($filters['color_id'])) {
            $sql .= " AND pv.color_id = ?";
            $params[] = (int)$filters['color_id'];
        }

        if (!empty($filters['design_id'])) {
            $sql .= " AND pv.design_id = ?";
            $params[] = (int)$filters['design_id'];
        }

        if (!empty($filters['size_id'])) {
            $sql .= " AND pv.size_id = ?";
            $params[] = (int)$filters['size_id'];
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $sql .= " AND pv.is_active = ?";
            $params[] = (int)$filters['is_active'];
        }

        if (!empty($filters['qr_status'])) {
            if ($filters['qr_status'] === 'with_qr') {
                $sql .= " AND (pv.qr_code IS NOT NULL AND pv.qr_code != '')";
            } elseif ($filters['qr_status'] === 'no_qr') {
                $sql .= " AND (pv.qr_code IS NULL OR pv.qr_code = '')";
            }
        }

        $sql .= " ORDER BY pv.id DESC";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Find or create a Color record by name.
     */
    public static function findOrCreateColor(?string $colorName): ?int {
        $name = trim($colorName ?? '');
        if ($name === '') return null;

        $existing = Database::fetchOne("SELECT id FROM colors WHERE LOWER(name) = LOWER(?)", [$name]);
        if ($existing) return (int)$existing['id'];

        Database::execute("INSERT INTO colors (name, is_active) VALUES (?, 1)", [strtoupper($name)]);
        return (int)Database::lastInsertId();
    }

    /**
     * Find or create a Size record by name / code.
     */
    public static function findOrCreateSize(?string $sizeName): ?int {
        $name = trim($sizeName ?? '');
        if ($name === '') return null;

        $existing = Database::fetchOne("SELECT id FROM sizes WHERE LOWER(name) = LOWER(?) OR LOWER(code) = LOWER(?)", [$name, $name]);
        if ($existing) return (int)$existing['id'];

        $code = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', $name), 0, 10)) ?: strtoupper($name);
        Database::execute("INSERT INTO sizes (name, code, is_active) VALUES (?, ?, 1)", [strtoupper($name), $code]);
        return (int)Database::lastInsertId();
    }

    /**
     * Find or create a Design record by name.
     */
    public static function findOrCreateDesign(?string $designName): ?int {
        $name = trim($designName ?? '');
        if ($name === '') return null;

        $existing = Database::fetchOne("SELECT id FROM designs WHERE LOWER(name) = LOWER(?)", [$name]);
        if ($existing) return (int)$existing['id'];

        $code = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', $name), 0, 10)) ?: strtoupper($name);
        Database::execute("INSERT INTO designs (name, code, is_active) VALUES (?, ?, 1)", [strtoupper($name), $code]);
        return (int)Database::lastInsertId();
    }

    /**
     * Find an existing variant matching catalog + attributes, or create a brand new one.
     * Enforces the single stable QR per variant requirement.
     */
    public static function findOrCreateVariantForInward(int $productId, array $attrs = [], bool $allowDeferredProduction = false): array {
        if (!$allowDeferredProduction) {
            $product = Database::fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
            if ((int)($product['variants_deferred'] ?? 0) === 1) {
                throw new RuntimeException('Variants for this production style are created after stitching is completed and QR codes are generated.');
            }
        }

        $colorId = !empty($attrs['color_id']) ? (int)$attrs['color_id'] : self::findOrCreateColor($attrs['color'] ?? null);
        $sizeId = !empty($attrs['size_id']) ? (int)$attrs['size_id'] : self::findOrCreateSize($attrs['size'] ?? null);
        $designId = !empty($attrs['design_id']) ? (int)$attrs['design_id'] : self::findOrCreateDesign($attrs['design_name'] ?? null);

        $colorVal = $colorId ?: 0;
        $designVal = $designId ?: 0;
        $sizeVal = $sizeId ?: 0;
        $identityMode = strtoupper(trim((string)($attrs['identity_mode'] ?? '')));
        $concernVal = max(0, (int)($attrs['concern_id'] ?? 0));
        $identitySellingPrice = !empty($attrs['identity_include_selling_price'])
            ? max(0.0, round((float)($attrs['selling_price'] ?? 0), 2))
            : null;

        if ($identityMode === 'THIRD_PARTY') {
            $catVal = max(0, (int)($attrs['category_id'] ?? 0));
            $subCatVal = max(0, (int)($attrs['subcategory_id'] ?? 0));
            $subSubCatVal = max(0, (int)($attrs['sub_subcategory_id'] ?? 0));
            $tpSelling = max(0.0, round((float)($attrs['selling_price'] ?? 0), 2));
            $hash = self::buildThirdPartyIdentityHash($concernVal, $catVal, $subCatVal, $subSubCatVal, $tpSelling, $colorVal, $sizeVal);
            $identitySellingPrice = $tpSelling;
        } elseif ($identityMode === 'FABRIC_ROLL') {
            $rollAmt = max(0.0, round((float)($attrs['unit_price'] ?? 0), 2));
            $hash = self::buildRollIdentityHash($concernVal, $colorVal, $designVal, $rollAmt);
        } else {
            $hash = self::buildAttributeHash($productId, $colorVal, $designVal, $sizeVal, $identitySellingPrice);
        }

        // Match existing variant by exact identity hash
        $existing = Database::fetchOne("SELECT * FROM product_variants WHERE attr_hash = ?", [$hash]);
        if (!$existing && $identityMode === '' && $identitySellingPrice !== null) {
            $baseHash = self::buildAttributeHash($productId, $colorVal, $designVal, $sizeVal);
            $legacyVariant = Database::fetchOne("SELECT * FROM product_variants WHERE attr_hash = ?", [$baseHash]);
            if ($legacyVariant && round((float)$legacyVariant['selling_price'], 2) === $identitySellingPrice) {
                $existing = $legacyVariant;
            }
        }
        if ($existing) {
            $mrp = isset($attrs['mrp']) ? (float)$attrs['mrp'] : (float)$existing['mrp'];
            $selling = isset($attrs['selling_price']) ? (float)$attrs['selling_price'] : (float)$existing['selling_price'];
            $cost = isset($attrs['unit_price']) ? (float)$attrs['unit_price'] : (float)$existing['purchase_price'];
            $mfgRaw = $attrs['purchased_date'] ?? ($attrs['mfg_date'] ?? null);
            $expRaw = $attrs['expiry_date'] ?? null;
            if (function_exists('normalizeDateInput')) {
                $mfgDate = normalizeDateInput($mfgRaw);
                $expiryDate = normalizeDateInput($expRaw);
            } else {
                $mfgDate = !empty($mfgRaw) ? (string)$mfgRaw : null;
                $expiryDate = !empty($expRaw) ? (string)$expRaw : null;
            }

            $cleanIncomingHsn = function_exists('cleanHsnCode') ? cleanHsnCode($attrs['hsn_code'] ?? null) : '';
            $incomingGst = isset($attrs['gst_rate']) ? (float)$attrs['gst_rate'] : 0.0;

            if ($selling > 0 || $mrp > 0 || $mfgDate !== null || $expiryDate !== null || $cleanIncomingHsn !== '') {
                Database::execute("
                    UPDATE product_variants 
                    SET mrp = GREATEST(mrp, ?), 
                        selling_price = CASE WHEN ? > 0 THEN ? ELSE selling_price END,
                        purchase_price = CASE WHEN ? > 0 THEN ? ELSE purchase_price END,
                        mfg_date = COALESCE(mfg_date, ?),
                        expiry_date = COALESCE(expiry_date, ?),
                        hsn_code = CASE WHEN ? <> '' AND (hsn_code IS NULL OR TRIM(hsn_code) = '' OR UPPER(TRIM(hsn_code)) IN ('PENDING','N/A','NA','NONE','-','NULL')) THEN ? ELSE hsn_code END,
                        gst_rate = CASE WHEN COALESCE(gst_rate, 0) = 0 AND ? > 0 THEN ? ELSE gst_rate END
                    WHERE id = ?
                ", [$mrp, $selling, $selling, $cost, $cost, $mfgDate, $expiryDate, $cleanIncomingHsn, $cleanIncomingHsn, $incomingGst, $incomingGst, $existing['id']]);
            }
            return ProductVariant::find((int)$existing['id']);
        }

        // Otherwise create new variant
        $cleanNewHsn = function_exists('cleanHsnCode') ? cleanHsnCode($attrs['hsn_code'] ?? null) : '';
        $createData = [
            'product_id'     => $productId,
            'color_id'       => $colorId,
            'design_id'      => $designId,
            'size_id'        => $sizeId,
            'hsn_code'       => $cleanNewHsn !== '' ? $cleanNewHsn : null,
            'gst_rate'       => $attrs['gst_rate'] ?? 5.0,
            'mrp'            => $attrs['mrp'] ?? 0,
            'selling_price'  => $attrs['selling_price'] ?? 0,
            'purchase_price' => $attrs['unit_price'] ?? 0,
            'production_cost'=> $attrs['unit_price'] ?? 0,
            'purchased_date' => $attrs['purchased_date'] ?? ($attrs['mfg_date'] ?? null),
            'expiry_date'    => $attrs['expiry_date'] ?? null,
            'is_active'      => isset($attrs['is_active']) ? (int)$attrs['is_active'] : 1
        ];
        if ($identitySellingPrice !== null) {
            $createData['identity_selling_price'] = $identitySellingPrice;
        }
        if ($identityMode === 'THIRD_PARTY' || $identityMode === 'FABRIC_ROLL') {
            $createData['attr_hash_override'] = $hash;
        }
        return self::createVariant($createData, $allowDeferredProduction);
    }
}
