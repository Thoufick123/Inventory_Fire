<?php
/**
 * Central Stock Service — THE SINGLE SOURCE OF TRUTH
 * 
 * ALL stock-changing operations across ALL modules MUST go through this service.
 * Production, Warehouse, Shop, Sales — everyone calls this.
 * 
 * Uses MySQL transactions and row locking (SELECT ... FOR UPDATE)
 * for data consistency.
 */

require_once BASE_PATH . '/app/Models/StockBalance.php';
require_once BASE_PATH . '/app/Models/StockTransaction.php';

class StockService {
    private static ?bool $deferredVariantColumnAvailable = null;
    private static bool $lotSchemaEnsured = false;

    /**
     * Ensure stock lot tracking tables and transaction columns exist.
     */
    public static function ensureLotSchema(): void {
        if (self::$lotSchemaEnsured) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_stock_lot_schema_v2'])) {
            self::$lotSchemaEnsured = true;
            return;
        }

        try {
            Database::execute("CREATE TABLE IF NOT EXISTS stock_lot_balances (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                variant_id INT UNSIGNED NOT NULL,
                qr_generation_id INT UNSIGNED DEFAULT NULL,
                location_type ENUM('WAREHOUSE','SHOP','PRODUCTION_UNIT','CHANNEL','OFFICE') NOT NULL,
                location_id INT UNSIGNED NOT NULL,
                stock_state ENUM('AVAILABLE','RESERVED','DAMAGED','RETURNED') NOT NULL DEFAULT 'AVAILABLE',
                purchased_date DATE DEFAULT NULL,
                expiry_date DATE DEFAULT NULL,
                lot_key VARCHAR(64) NOT NULL,
                quantity DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                concern_id INT DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_stock_lot_balance (variant_id, location_type, location_id, stock_state, lot_key),
                KEY idx_slb_fefo (variant_id, location_type, location_id, stock_state, expiry_date, purchased_date, id),
                KEY idx_slb_qr_gen (qr_generation_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            Database::execute("CREATE TABLE IF NOT EXISTS production_bill_item_lots (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                bill_id INT UNSIGNED NOT NULL,
                bill_item_id INT UNSIGNED NOT NULL,
                variant_id INT UNSIGNED NOT NULL,
                qr_generation_id INT UNSIGNED DEFAULT NULL,
                location_type ENUM('WAREHOUSE','SHOP','PRODUCTION_UNIT','CHANNEL','OFFICE') NOT NULL DEFAULT 'PRODUCTION_UNIT',
                location_id INT UNSIGNED NOT NULL DEFAULT 0,
                stock_state ENUM('AVAILABLE','RESERVED','DAMAGED','RETURNED') NOT NULL DEFAULT 'AVAILABLE',
                purchased_date DATE DEFAULT NULL,
                expiry_date DATE DEFAULT NULL,
                lot_key VARCHAR(64) NOT NULL,
                quantity DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                KEY idx_pbil_bill (bill_id),
                KEY idx_pbil_bill_item (bill_item_id),
                KEY idx_pbil_variant (variant_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            Database::ensureColumn('stock_transactions', 'qr_generation_id', 'INT UNSIGNED DEFAULT NULL AFTER reference_id');
            Database::ensureColumn('stock_transactions', 'purchased_date', 'DATE DEFAULT NULL AFTER qr_generation_id');
            Database::ensureColumn('stock_transactions', 'expiry_date', 'DATE DEFAULT NULL AFTER purchased_date');
            Database::ensureColumn('qr_generations', 'purchased_date', 'DATE DEFAULT NULL AFTER selling_price');
            Database::ensureColumn('qr_generations', 'expiry_date', 'DATE DEFAULT NULL AFTER purchased_date');
            if (Database::fetchOne("SHOW TABLES LIKE 'third_party_mapping_bills'")) {
                Database::ensureColumn('third_party_mapping_bills', 'invoice_date', 'DATE DEFAULT NULL AFTER invoice_number');
            }
            if (Database::fetchOne("SHOW TABLES LIKE 'third_party_mapping_items'")) {
                Database::ensureColumn('third_party_mapping_items', 'purchased_date', 'DATE DEFAULT NULL AFTER qr_generation_id');
                Database::ensureColumn('third_party_mapping_items', 'expiry_date', 'DATE DEFAULT NULL AFTER purchased_date');
            }
            if (method_exists('StockTransaction', 'resetSchemaCache')) {
                StockTransaction::resetSchemaCache();
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['_stock_lot_schema_v2'] = true;
            }
            self::$lotSchemaEnsured = true;
        } catch (\Throwable $e) {
            error_log('StockService::ensureLotSchema note: ' . $e->getMessage());
        }
    }

    /**
     * Build a non-NULL deterministic key for stock_lot_balances uniqueness.
     */
    public static function buildLotKey(?int $qrGenerationId, ?string $purchasedDate, ?string $expiryDate): string {
        if ($qrGenerationId !== null && $qrGenerationId > 0) {
            return 'QRG:' . $qrGenerationId;
        }
        return 'DT:' . ($purchasedDate ?: 'NONE') . ':' . ($expiryDate ?: 'NONE');
    }

    /**
     * Increase stock at a location.
     * Used for: Production GRN, Purchase GRN, Transfer In, Return (good stock)
     */
    public static function increase(
        int $variantId,
        string $locationType,
        int $locationId,
        string $stockState,
        float $quantity,
        string $transactionType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null,
        ?array $lotMeta = null
    ): bool {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Increase quantity must be positive. Got: $quantity");
        }
        self::ensureLotSchema();
        if (self::$deferredVariantColumnAvailable === null) {
            self::$deferredVariantColumnAvailable = Database::fetchOne(
                "SHOW COLUMNS FROM products LIKE 'variants_deferred'"
            ) !== null;
        }

        Database::beginTransaction();
        try {
            // Get or create balance record with row lock
            $balance = self::getBalanceLocked($variantId, $locationType, $locationId, $stockState);
            $newQty = $balance + $quantity;

            // Update balance
            self::upsertBalance($variantId, $locationType, $locationId, $stockState, $newQty);

            $resolvedLot = self::resolveLotMeta($variantId, $referenceType, $referenceId, $lotMeta);
            $skipLotInsert = !empty($resolvedLot['legacy']);
            if (!$skipLotInsert && (
                !empty($resolvedLot['qr_generation_id'])
                || !empty($resolvedLot['purchased_date'])
                || !empty($resolvedLot['expiry_date'])
            )) {
                self::increaseLotBalanceLocked(
                    $variantId,
                    $locationType,
                    $locationId,
                    $stockState,
                    $quantity,
                    $resolvedLot
                );
            }

            // Record transaction
            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $locationType,
                'location_id'      => $locationId,
                'stock_state'      => $stockState,
                'transaction_type' => $transactionType,
                'quantity'         => $quantity,
                'balance_after'    => $newQty,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'qr_generation_id' => $resolvedLot['qr_generation_id'] ?? null,
                'purchased_date'   => $resolvedLot['purchased_date'] ?? null,
                'expiry_date'      => $resolvedLot['expiry_date'] ?? null,
                'user_id'          => $userId,
                'notes'            => $notes,
            ]);

            if (self::$deferredVariantColumnAvailable && strtoupper($stockState) === 'AVAILABLE') {
                Database::execute(
                    "UPDATE product_variants pv
                     JOIN products p ON p.id = pv.product_id
                     SET pv.is_active = 1
                     WHERE pv.id = ? AND p.variants_deferred = 1",
                    [$variantId]
                );
            }

            Database::commit();

            // Check low stock alerts
            self::checkLowStockAlert($variantId, $locationType, $locationId);

            return true;
        } catch (Exception $e) {
            Database::rollback();
            error_log("StockService::increase failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Decrease stock at a location.
     * Used for: Sale, Transfer Out, Damage, Disposal
     */
    public static function decrease(
        int $variantId,
        string $locationType,
        int $locationId,
        string $stockState,
        float $quantity,
        string $transactionType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null,
        ?array $lotMeta = null
    ): bool {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Decrease quantity must be positive. Got: $quantity");
        }
        self::ensureLotSchema();

        Database::beginTransaction();
        try {
            // Get balance with row lock
            $balance = self::getBalanceLocked($variantId, $locationType, $locationId, $stockState);

            if ($balance < $quantity) {
                throw new RuntimeException(
                    "Insufficient stock. Available: $balance, Requested: $quantity " .
                    "(Variant: $variantId, Location: $locationType/$locationId, State: $stockState)"
                );
            }

            $newQty = $balance - $quantity;

            // Update balance
            self::upsertBalance($variantId, $locationType, $locationId, $stockState, $newQty);

            $preferredQrGenId = !empty($lotMeta['qr_generation_id']) ? (int)$lotMeta['qr_generation_id'] : null;
            $lotSlices = self::deductLotsLocked($variantId, $locationType, $locationId, $stockState, $quantity, $preferredQrGenId);
            $firstSlice = $lotSlices[0] ?? null;

            // Record transaction
            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $locationType,
                'location_id'      => $locationId,
                'stock_state'      => $stockState,
                'transaction_type' => $transactionType,
                'quantity'         => -$quantity,
                'balance_after'    => $newQty,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'qr_generation_id' => $firstSlice['qr_generation_id'] ?? ($lotMeta['qr_generation_id'] ?? null),
                'purchased_date'   => $firstSlice['purchased_date'] ?? ($lotMeta['purchased_date'] ?? null),
                'expiry_date'      => $firstSlice['expiry_date'] ?? ($lotMeta['expiry_date'] ?? null),
                'user_id'          => $userId,
                'notes'            => $notes,
            ]);

            Database::commit();

            // Check low stock alerts
            self::checkLowStockAlert($variantId, $locationType, $locationId);

            return true;
        } catch (Exception $e) {
            Database::rollback();
            error_log("StockService::decrease failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Reserve stock (move from Available → Reserved).
     * Used for: Allocation, Order confirmation
     */
    public static function reserve(
        int $variantId,
        string $locationType,
        int $locationId,
        float $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): bool {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Reserve quantity must be positive.");
        }

        Database::beginTransaction();
        try {
            // Lock available balance
            $availableBalance = self::getBalanceLocked($variantId, $locationType, $locationId, 'AVAILABLE');

            if ($availableBalance < $quantity) {
                throw new RuntimeException(
                    "Insufficient available stock for reservation. Available: $availableBalance, Requested: $quantity"
                );
            }

            $newAvailable = $availableBalance - $quantity;

            // Lock reserved balance
            $reservedBalance = self::getBalanceLocked($variantId, $locationType, $locationId, 'RESERVED');
            $newReserved = $reservedBalance + $quantity;

            // Update both balances
            self::upsertBalance($variantId, $locationType, $locationId, 'AVAILABLE', $newAvailable);
            self::upsertBalance($variantId, $locationType, $locationId, 'RESERVED', $newReserved);

            // Record decrease from available
            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $locationType,
                'location_id'      => $locationId,
                'stock_state'      => 'AVAILABLE',
                'transaction_type' => 'ALLOCATION_RESERVE',
                'quantity'         => -$quantity,
                'balance_after'    => $newAvailable,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'user_id'          => $userId,
                'notes'            => $notes,
            ]);

            // Record increase in reserved
            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $locationType,
                'location_id'      => $locationId,
                'stock_state'      => 'RESERVED',
                'transaction_type' => 'ALLOCATION_RESERVE',
                'quantity'         => $quantity,
                'balance_after'    => $newReserved,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'user_id'          => $userId,
                'notes'            => $notes,
            ]);

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            error_log("StockService::reserve failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Release reserved stock (move from Reserved → Available).
     * Used for: Cancelled allocation, Order cancellation
     */
    public static function release(
        int $variantId,
        string $locationType,
        int $locationId,
        float $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): bool {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Release quantity must be positive.");
        }

        Database::beginTransaction();
        try {
            $reservedBalance = self::getBalanceLocked($variantId, $locationType, $locationId, 'RESERVED');

            if ($reservedBalance < $quantity) {
                throw new RuntimeException(
                    "Insufficient reserved stock for release. Reserved: $reservedBalance, Requested: $quantity"
                );
            }

            $newReserved = $reservedBalance - $quantity;
            $availableBalance = self::getBalanceLocked($variantId, $locationType, $locationId, 'AVAILABLE');
            $newAvailable = $availableBalance + $quantity;

            self::upsertBalance($variantId, $locationType, $locationId, 'RESERVED', $newReserved);
            self::upsertBalance($variantId, $locationType, $locationId, 'AVAILABLE', $newAvailable);

            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $locationType,
                'location_id'      => $locationId,
                'stock_state'      => 'RESERVED',
                'transaction_type' => 'ALLOCATION_RELEASE',
                'quantity'         => -$quantity,
                'balance_after'    => $newReserved,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'user_id'          => $userId,
                'notes'            => $notes,
            ]);

            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $locationType,
                'location_id'      => $locationId,
                'stock_state'      => 'AVAILABLE',
                'transaction_type' => 'ALLOCATION_RELEASE',
                'quantity'         => $quantity,
                'balance_after'    => $newAvailable,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'user_id'          => $userId,
                'notes'            => $notes,
            ]);

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            error_log("StockService::release failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Transfer stock between locations.
     * Used for: Warehouse-to-Warehouse, Warehouse-to-Shop transfers
     */
    public static function transfer(
        int $variantId,
        string $srcLocationType,
        int $srcLocationId,
        string $destLocationType,
        int $destLocationId,
        float $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null,
        ?array $lotMeta = null
    ): bool {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Transfer quantity must be positive.");
        }
        self::ensureLotSchema();

        Database::beginTransaction();
        try {
            // Decrease source available
            $srcBalance = self::getBalanceLocked($variantId, $srcLocationType, $srcLocationId, 'AVAILABLE');

            if ($srcBalance < $quantity) {
                throw new RuntimeException(
                    "Insufficient stock at source for transfer. Available: $srcBalance, Requested: $quantity"
                );
            }

            $newSrcBalance = $srcBalance - $quantity;
            self::upsertBalance($variantId, $srcLocationType, $srcLocationId, 'AVAILABLE', $newSrcBalance);

            // Increase destination available
            $destBalance = self::getBalanceLocked($variantId, $destLocationType, $destLocationId, 'AVAILABLE');
            $newDestBalance = $destBalance + $quantity;
            self::upsertBalance($variantId, $destLocationType, $destLocationId, 'AVAILABLE', $newDestBalance);

            // Carry exact lot slices from source to destination (FEFO -> FIFO)
            $preferredQrGenId = !empty($lotMeta['qr_generation_id']) ? (int)$lotMeta['qr_generation_id'] : null;
            $lotSlices = self::deductLotsLocked($variantId, $srcLocationType, $srcLocationId, 'AVAILABLE', $quantity, $preferredQrGenId);
            foreach ($lotSlices as $slice) {
                if (empty($slice['legacy']) && (float)($slice['quantity'] ?? 0) > 0) {
                    self::increaseLotBalanceLocked(
                        $variantId,
                        $destLocationType,
                        $destLocationId,
                        'AVAILABLE',
                        (float)$slice['quantity'],
                        $slice
                    );
                }
            }
            $firstSlice = $lotSlices[0] ?? null;

            // Record source transaction
            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $srcLocationType,
                'location_id'      => $srcLocationId,
                'stock_state'      => 'AVAILABLE',
                'transaction_type' => 'TRANSFER_OUT',
                'quantity'         => -$quantity,
                'balance_after'    => $newSrcBalance,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'qr_generation_id' => $firstSlice['qr_generation_id'] ?? null,
                'purchased_date'   => $firstSlice['purchased_date'] ?? null,
                'expiry_date'      => $firstSlice['expiry_date'] ?? null,
                'user_id'          => $userId,
                'notes'            => $notes . " (Transfer to $destLocationType #$destLocationId)",
            ]);

            // Record destination transaction
            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $destLocationType,
                'location_id'      => $destLocationId,
                'stock_state'      => 'AVAILABLE',
                'transaction_type' => 'TRANSFER_IN',
                'quantity'         => $quantity,
                'balance_after'    => $newDestBalance,
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'qr_generation_id' => $firstSlice['qr_generation_id'] ?? null,
                'purchased_date'   => $firstSlice['purchased_date'] ?? null,
                'expiry_date'      => $firstSlice['expiry_date'] ?? null,
                'user_id'          => $userId,
                'notes'            => $notes . " (Transfer from $srcLocationType #$srcLocationId)",
            ]);

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            error_log("StockService::transfer failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Decrease stock for a POS bill line using FEFO -> FIFO (optionally prioritizing cashier-selected lot)
     * and persist exact deducted lot slices in production_bill_item_lots for edit/return restore.
     *
     * @return array{lots: array<int, array>, primary_qr_generation_id: ?int, primary_purchased_date: ?string, primary_expiry_date: ?string}
     */
    public static function decreaseForBillItem(
        int $variantId,
        string $locationType,
        int $locationId,
        float $quantity,
        string $transactionType,
        int $billId,
        int $billItemId,
        ?int $preferredQrGenerationId = null,
        ?int $userId = null,
        ?string $notes = null
    ): array {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Decrease quantity must be positive. Got: $quantity");
        }
        self::ensureLotSchema();

        Database::beginTransaction();
        try {
            $balance = self::getBalanceLocked($variantId, $locationType, $locationId, 'AVAILABLE');
            if ($balance < $quantity) {
                throw new RuntimeException(
                    "Insufficient stock. Available: $balance, Requested: $quantity " .
                    "(Variant: $variantId, Location: $locationType/$locationId, State: AVAILABLE)"
                );
            }

            $newQty = $balance - $quantity;
            self::upsertBalance($variantId, $locationType, $locationId, 'AVAILABLE', $newQty);

            $slices = self::deductLotsLocked($variantId, $locationType, $locationId, 'AVAILABLE', $quantity, $preferredQrGenerationId);
            $primary = null;
            foreach ($slices as $slice) {
                if ($primary === null && empty($slice['legacy'])) {
                    $primary = $slice;
                }
                Database::execute(
                    "INSERT INTO production_bill_item_lots
                        (bill_id, bill_item_id, variant_id, qr_generation_id, location_type, location_id, stock_state,
                         purchased_date, expiry_date, lot_key, quantity, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, 'AVAILABLE', ?, ?, ?, ?, NOW())",
                    [
                        $billId,
                        $billItemId,
                        $variantId,
                        $slice['qr_generation_id'] ?? null,
                        $locationType,
                        $locationId,
                        $slice['purchased_date'] ?? null,
                        $slice['expiry_date'] ?? null,
                        (string)($slice['lot_key'] ?? 'LEGACY'),
                        (float)$slice['quantity'],
                    ]
                );
            }

            StockTransaction::create([
                'variant_id'       => $variantId,
                'location_type'    => $locationType,
                'location_id'      => $locationId,
                'stock_state'      => 'AVAILABLE',
                'transaction_type' => $transactionType,
                'quantity'         => -$quantity,
                'balance_after'    => $newQty,
                'reference_type'   => 'production_bills',
                'reference_id'     => $billId,
                'qr_generation_id' => $primary['qr_generation_id'] ?? null,
                'purchased_date'   => $primary['purchased_date'] ?? null,
                'expiry_date'      => $primary['expiry_date'] ?? null,
                'user_id'          => $userId,
                'notes'            => $notes,
            ]);

            Database::commit();
            self::checkLowStockAlert($variantId, $locationType, $locationId);

            return [
                'lots'                     => $slices,
                'primary_qr_generation_id' => $primary['qr_generation_id'] ?? null,
                'primary_purchased_date'   => $primary['purchased_date'] ?? null,
                'primary_expiry_date'      => $primary['expiry_date'] ?? null,
            ];
        } catch (Exception $e) {
            Database::rollback();
            error_log("StockService::decreaseForBillItem failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Fetch active FEFO -> FIFO sorted stock lots for a variant (for POS cashier display & auto-selection).
     */
    public static function getAvailableLotsForVariant(int $variantId, ?int $concernId = null): array {
        if ($variantId <= 0) {
            return [];
        }
        self::ensureLotSchema();
        $params = [$variantId];
        $concernSql = '';
        if ($concernId !== null && $concernId > 0) {
            $concernSql = " AND (slb.concern_id IS NULL OR slb.concern_id = ?)";
            $params[] = $concernId;
        }
        $rows = Database::fetchAll(
            "SELECT slb.id, slb.variant_id, slb.qr_generation_id, slb.location_type, slb.location_id,
                    slb.purchased_date, slb.expiry_date, slb.lot_key, slb.quantity,
                    qrg.batch_code
             FROM stock_lot_balances slb
             LEFT JOIN qr_generations qrg ON qrg.id = slb.qr_generation_id
             WHERE slb.variant_id = ?
               AND slb.stock_state = 'AVAILABLE'
               AND slb.quantity > 0
               {$concernSql}
             ORDER BY
               CASE WHEN slb.expiry_date IS NULL THEN 1 ELSE 0 END ASC,
               slb.expiry_date ASC,
               CASE WHEN slb.purchased_date IS NULL THEN 1 ELSE 0 END ASC,
               slb.purchased_date ASC,
               slb.id ASC",
            $params
        );
        foreach ($rows as &$r) {
            $r['quantity'] = (float)($r['quantity'] ?? 0);
            $r['qr_generation_id'] = !empty($r['qr_generation_id']) ? (int)$r['qr_generation_id'] : null;
            $r['label'] = function_exists('formatQrStickerDateLine')
                ? formatQrStickerDateLine($r['purchased_date'] ?? null, $r['expiry_date'] ?? null)
                : trim((string)($r['purchased_date'] ?? '') . ' / ' . (string)($r['expiry_date'] ?? ''), ' /');
            if ($r['label'] === '') {
                $r['label'] = !empty($r['batch_code']) ? (string)$r['batch_code'] : 'Standard Lot';
            }
        }
        unset($r);
        return $rows;
    }

    // ====================================================
    // QUERY METHODS
    // ====================================================

    /**
     * Get current balance for a variant at a specific location.
     */
    public static function getBalance(int $variantId, string $locationType, int $locationId, ?string $stockState = null): float {
        if ($stockState) {
            $result = Database::fetchOne(
                "SELECT quantity FROM stock_balances 
                 WHERE variant_id = ? AND location_type = ? AND location_id = ? AND stock_state = ?",
                [$variantId, $locationType, $locationId, $stockState]
            );
            return (float) ($result['quantity'] ?? 0);
        }

        // Sum all states
        $result = Database::fetchOne(
            "SELECT SUM(quantity) as total FROM stock_balances 
             WHERE variant_id = ? AND location_type = ? AND location_id = ?",
            [$variantId, $locationType, $locationId]
        );
        return (float) ($result['total'] ?? 0);
    }

    /**
     * Get available stock balance for a variant at a specific location.
     */
    public static function getAvailable(int $variantId, string $locationType, int $locationId): float {
        return self::getBalance($variantId, $locationType, $locationId, 'AVAILABLE');
    }

    /**
     * Move stock between locations and/or stock states.
     */
    public static function move(
        int $variantId,
        string $fromLocationType,
        int $fromLocationId,
        string $fromStockState,
        string $toLocationType,
        int $toLocationId,
        string $toStockState,
        float $quantity,
        string $transactionType = 'TRANSFER',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): bool {
        if ($quantity <= 0) {
            return true;
        }

        Database::beginTransaction();
        try {
            $fromBal = self::getBalanceLocked($variantId, $fromLocationType, $fromLocationId, $fromStockState);
            if ($fromBal < $quantity) {
                $quantity = max(0.0, $fromBal);
                if ($quantity <= 0.0) {
                    Database::commit();
                    return true;
                }
            }

            self::upsertBalance($variantId, $fromLocationType, $fromLocationId, $fromStockState, -$quantity);
            self::upsertBalance($variantId, $toLocationType, $toLocationId, $toStockState, $quantity);

            $cid = currentConcernId();
            Database::execute(
                "INSERT INTO stock_transactions 
                 (concern_id, variant_id, from_location_type, from_location_id, to_location_type, to_location_id, 
                  transaction_type, quantity, reference_type, reference_id, created_by, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $cid, $variantId, $fromLocationType, $fromLocationId, $toLocationType, $toLocationId,
                    $transactionType, $quantity, $referenceType, $referenceId,
                    $userId ?? (Session::userId() ?? 1),
                    $notes ?: "Moved $quantity pcs from $fromStockState to $toStockState"
                ]
            );

            Database::commit();
            return true;
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Get all stock balances for a location.
     */
    public static function getStockByLocation(string $locationType, int $locationId, array $filters = []): array {
        $sql = "SELECT sb.*, pv.variant_code, pv.qr_code, pv.selling_price, pv.mrp,
                       p.name as product_name,
                       s.name as size_name, c.name as color_name
                FROM stock_balances sb
                JOIN product_variants pv ON sb.variant_id = pv.id
                JOIN products p ON pv.product_id = p.id
                LEFT JOIN sizes s ON pv.size_id = s.id
                LEFT JOIN colors c ON pv.color_id = c.id
                WHERE sb.location_type = ? AND sb.location_id = ?";
        $params = [$locationType, $locationId];

        if (!empty($filters['stock_state'])) {
            $sql .= " AND sb.stock_state = ?";
            $params[] = $filters['stock_state'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR pv.variant_code LIKE ? OR pv.qr_code LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params = array_merge($params, [$search, $search, $search]);
        }
        if (isset($filters['min_qty'])) {
            $sql .= " AND sb.quantity >= ?";
            $params[] = $filters['min_qty'];
        }

        $sql .= " ORDER BY p.name ASC, pv.variant_code ASC";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Get transaction history for a variant.
     */
    public static function getTransactionHistory(int $variantId, array $filters = []): array {
        $sql = "SELECT st.*, u.full_name as user_name
                FROM stock_transactions st
                LEFT JOIN users u ON st.user_id = u.id
                WHERE st.variant_id = ?";
        $params = [$variantId];

        if (!empty($filters['location_type'])) {
            $sql .= " AND st.location_type = ?";
            $params[] = $filters['location_type'];
        }
        if (!empty($filters['location_id'])) {
            $sql .= " AND st.location_id = ?";
            $params[] = $filters['location_id'];
        }
        if (!empty($filters['transaction_type'])) {
            $sql .= " AND st.transaction_type = ?";
            $params[] = $filters['transaction_type'];
        }
        if (!empty($filters['date_from'])) {
            $sql .= " AND st.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND st.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $sql .= " ORDER BY st.created_at DESC, st.id DESC";

        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . (int) $filters['limit'];
        }

        return Database::fetchAll($sql, $params);
    }

    /**
     * Get low stock alerts for a location.
     */
    public static function getLowStockAlerts(string $locationType, int $locationId): array {
        $defaultThreshold = class_exists('SettingsService') ? max(1, (int)SettingsService::get('low_stock_threshold', 10)) : 10;
        return Database::fetchAll(
            "SELECT sb.*, pv.variant_code, p.name as product_name,
                    COALESCE(NULLIF(p.min_stock, 0), ?) as min_stock,
                    s.name as size_name, c.name as color_name
             FROM stock_balances sb
             JOIN product_variants pv ON sb.variant_id = pv.id
             JOIN products p ON pv.product_id = p.id
             LEFT JOIN sizes s ON pv.size_id = s.id
             LEFT JOIN colors c ON pv.color_id = c.id
             WHERE sb.location_type = ? AND sb.location_id = ?
               AND sb.stock_state = 'AVAILABLE'
               AND sb.quantity <= COALESCE(NULLIF(p.min_stock, 0), ?)
             ORDER BY sb.quantity ASC",
            [$defaultThreshold, $locationType, $locationId, $defaultThreshold]
        );
    }

    /**
     * Get total stock value for a location.
     */
    public static function getStockValue(string $locationType, int $locationId): float {
        $result = Database::fetchOne(
            "SELECT SUM(sb.quantity * pv.selling_price) as total_value
             FROM stock_balances sb
             JOIN product_variants pv ON sb.variant_id = pv.id
             WHERE sb.location_type = ? AND sb.location_id = ?
               AND sb.stock_state = 'AVAILABLE'",
            [$locationType, $locationId]
        );
        return (float) ($result['total_value'] ?? 0);
    }

    // ====================================================
    // PRIVATE HELPERS
    // ====================================================

    /**
     * Get balance with row lock for transactional safety.
     */
    private static function getBalanceLocked(int $variantId, string $locationType, int $locationId, string $stockState): float {
        $result = Database::fetchOne(
            "SELECT quantity FROM stock_balances 
             WHERE variant_id = ? AND location_type = ? AND location_id = ? AND stock_state = ?
             FOR UPDATE",
            [$variantId, $locationType, $locationId, $stockState]
        );
        return (float) ($result['quantity'] ?? 0);
    }

    /**
     * Insert or update a stock balance record.
     */
    private static function upsertBalance(int $variantId, string $locationType, int $locationId, string $stockState, float $quantity): void {
        $cid = null;
        if ($locationType === 'WAREHOUSE') {
            $whRow = Database::fetchOne("SELECT concern_id FROM warehouses WHERE id = ?", [$locationId]);
            $cid = !empty($whRow['concern_id']) ? (int)$whRow['concern_id'] : null;
        } elseif ($locationType === 'PRODUCTION_UNIT') {
            $puRow = Database::fetchOne("SELECT concern_id FROM production_units WHERE id = ?", [$locationId]);
            $cid = !empty($puRow['concern_id']) ? (int)$puRow['concern_id'] : null;
        }
        if (!$cid && function_exists('currentConcernId')) {
            $cid = currentConcernId();
        }
        Database::execute(
            "INSERT INTO stock_balances (concern_id, variant_id, location_type, location_id, stock_state, quantity, last_updated, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), concern_id = COALESCE(VALUES(concern_id), concern_id), last_updated = NOW()",
            [$cid, $variantId, $locationType, $locationId, $stockState, $quantity]
        );

        // Keep master products.quantity cached total synchronized
        try {
            Database::execute(
                "UPDATE products p
                 JOIN product_variants pv ON p.id = pv.product_id
                 SET p.quantity = (
                     SELECT COALESCE(SUM(sb.quantity), 0)
                     FROM stock_balances sb
                     JOIN product_variants pv2 ON sb.variant_id = pv2.id
                     WHERE pv2.product_id = p.id AND sb.location_type = 'WAREHOUSE' AND sb.stock_state = 'AVAILABLE'
                 )
                 WHERE pv.id = ?",
                [$variantId]
            );
        } catch (Exception $e) {
            // Ignore during nested triggers or migrations
        }
    }

    /**
     * Check and trigger low stock notification.
     */
    private static function checkLowStockAlert(int $variantId, string $locationType, int $locationId): void {
        $product = Database::fetchOne(
            "SELECT p.name, p.min_stock, pv.variant_code
             FROM product_variants pv
             JOIN products p ON pv.product_id = p.id
             WHERE pv.id = ?",
            [$variantId]
        );

        if (!$product) return;

        $threshold = (int)($product['min_stock'] ?? 0) > 0
            ? (int)$product['min_stock']
            : (class_exists('SettingsService') ? max(1, (int)SettingsService::get('low_stock_threshold', 10)) : 10);

        $balance = self::getBalance($variantId, $locationType, $locationId, 'AVAILABLE');

        if ($balance <= $threshold) {
            // Create notification (if NotificationService is available)
            $notifFile = BASE_PATH . '/app/Services/NotificationService.php';
            if (file_exists($notifFile)) {
                require_once $notifFile;
                if (class_exists('NotificationService')) {
                    NotificationService::createLowStockAlert(
                        $variantId, $locationType, $locationId,
                        $balance, $threshold,
                        $product['name'] . ($product['variant_code'] ? ' (' . $product['variant_code'] . ')' : '')
                    );
                }
            }
        }
    }

    /**
     * Resolve lot metadata (qr_generation_id, purchased_date, expiry_date) from explicit meta or reference.
     */
    private static function resolveLotMeta(int $variantId, ?string $referenceType, ?int $referenceId, ?array $lotMeta = null): array {
        $normDate = static function (?string $d): ?string {
            if (function_exists('normalizeDateInput')) {
                return normalizeDateInput($d);
            }
            $s = trim((string)($d ?? ''));
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) ? $s : null;
        };

        $qrGenId = !empty($lotMeta['qr_generation_id']) ? (int)$lotMeta['qr_generation_id'] : null;
        $purDate = $normDate($lotMeta['purchased_date'] ?? null);
        $expDate = $normDate($lotMeta['expiry_date'] ?? null);
        $legacy = !empty($lotMeta['legacy']);

        if (!$legacy) {
            if ($qrGenId === null && $referenceId && $referenceId > 0) {
                $refUpper = strtoupper((string)$referenceType);
                if ($refUpper === 'QR_BATCH' || $refUpper === 'QR_GENERATIONS') {
                    $qrGenId = $referenceId;
                } elseif ($refUpper === 'QC_ITEMS') {
                    $row = Database::fetchOne(
                        "SELECT qb.qr_generation_id FROM qc_items qi
                         JOIN qc_batches qb ON qb.id = qi.qc_batch_id
                         WHERE qi.id = ?",
                        [$referenceId]
                    );
                    if (!empty($row['qr_generation_id'])) {
                        $qrGenId = (int)$row['qr_generation_id'];
                    }
                } elseif ($refUpper === 'QC_BATCHES') {
                    $row = Database::fetchOne("SELECT qr_generation_id FROM qc_batches WHERE id = ?", [$referenceId]);
                    if (!empty($row['qr_generation_id'])) {
                        $qrGenId = (int)$row['qr_generation_id'];
                    }
                } elseif ($refUpper === 'PRODUCTION_BATCH' || $refUpper === 'PRODUCTION_BATCHES') {
                    $row = Database::fetchOne(
                        "SELECT COALESCE(qrg.id, qb.qr_generation_id, sb.qr_generation_id) AS qrg_id
                         FROM production_batches pb
                         LEFT JOIN qc_batches qb ON qb.id = pb.qc_batch_id
                         LEFT JOIN stitching_batches sb ON sb.id = COALESCE(pb.stitching_batch_id, qb.stitching_batch_id)
                         LEFT JOIN qr_generations qrg ON qrg.id = COALESCE(qb.qr_generation_id, sb.qr_generation_id)
                         WHERE pb.id = ?",
                        [$referenceId]
                    );
                    if (!empty($row['qrg_id'])) {
                        $qrGenId = (int)$row['qrg_id'];
                    }
                }
            }

            if ($qrGenId !== null && $qrGenId > 0 && ($purDate === null || $expDate === null)) {
                $qrg = Database::fetchOne(
                    "SELECT qrg.purchased_date, qrg.expiry_date,
                            mb.invoice_date, pp.purchase_date
                     FROM qr_generations qrg
                     LEFT JOIN third_party_mapping_items tpmi ON tpmi.id = qrg.source_mapping_item_id
                     LEFT JOIN third_party_mapping_bills mb ON mb.id = tpmi.mapping_bill_id
                     LEFT JOIN production_purchases pp ON pp.id = qrg.source_purchase_id
                     WHERE qrg.id = ?",
                    [$qrGenId]
                );
                if ($qrg) {
                    if ($purDate === null) {
                        $purDate = $normDate($qrg['purchased_date'] ?? ($qrg['purchase_date'] ?? ($qrg['invoice_date'] ?? null)));
                    }
                    if ($expDate === null) {
                        $expDate = $normDate($qrg['expiry_date'] ?? null);
                    }
                }
            }

            if ($purDate === null && $expDate === null && $variantId > 0) {
                $pv = Database::fetchOne("SELECT mfg_date, expiry_date FROM product_variants WHERE id = ?", [$variantId]);
                if ($pv) {
                    $purDate = $normDate($pv['mfg_date'] ?? null);
                    $expDate = $normDate($pv['expiry_date'] ?? null);
                }
            }
        }

        return [
            'qr_generation_id' => $qrGenId,
            'purchased_date'   => $purDate,
            'expiry_date'     => $expDate,
            'legacy'          => $legacy,
            'lot_key'         => $legacy ? 'LEGACY' : self::buildLotKey($qrGenId, $purDate, $expDate),
        ];
    }

    /**
     * Upsert lot quantity increment inside an open transaction.
     */
    private static function increaseLotBalanceLocked(
        int $variantId,
        string $locationType,
        int $locationId,
        string $stockState,
        float $quantity,
        array $lotMeta
    ): void {
        if ($quantity <= 0) {
            return;
        }
        $qrGenId = !empty($lotMeta['qr_generation_id']) ? (int)$lotMeta['qr_generation_id'] : null;
        $purDate = !empty($lotMeta['purchased_date']) ? (string)$lotMeta['purchased_date'] : null;
        $expDate = !empty($lotMeta['expiry_date']) ? (string)$lotMeta['expiry_date'] : null;
        $lotKey = self::buildLotKey($qrGenId, $purDate, $expDate);

        $cid = null;
        if ($locationType === 'WAREHOUSE') {
            $whRow = Database::fetchOne("SELECT concern_id FROM warehouses WHERE id = ?", [$locationId]);
            $cid = !empty($whRow['concern_id']) ? (int)$whRow['concern_id'] : null;
        } elseif ($locationType === 'PRODUCTION_UNIT') {
            $puRow = Database::fetchOne("SELECT concern_id FROM production_units WHERE id = ?", [$locationId]);
            $cid = !empty($puRow['concern_id']) ? (int)$puRow['concern_id'] : null;
        }
        if (!$cid && function_exists('currentConcernId')) {
            $cid = currentConcernId();
        }

        Database::execute(
            "INSERT INTO stock_lot_balances
                (variant_id, qr_generation_id, location_type, location_id, stock_state,
                 purchased_date, expiry_date, lot_key, quantity, concern_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE
                quantity = quantity + VALUES(quantity),
                purchased_date = COALESCE(VALUES(purchased_date), purchased_date),
                expiry_date = COALESCE(VALUES(expiry_date), expiry_date),
                concern_id = COALESCE(VALUES(concern_id), concern_id),
                updated_at = NOW()",
            [$variantId, $qrGenId, $locationType, $locationId, $stockState, $purDate, $expDate, $lotKey, $quantity, $cid]
        );
    }

    /**
     * Deduct quantity across stock_lot_balances using FEFO -> FIFO (or preferred lot first) inside an open transaction.
     * Any remainder covered only by legacy aggregate stock_balances returns a 'LEGACY' slice without failing.
     */
    private static function deductLotsLocked(
        int $variantId,
        string $locationType,
        int $locationId,
        string $stockState,
        float $quantity,
        ?int $preferredQrGenerationId = null
    ): array {
        $prefId = ($preferredQrGenerationId !== null && $preferredQrGenerationId > 0) ? $preferredQrGenerationId : 0;
        $rows = Database::fetchAll(
            "SELECT id, qr_generation_id, purchased_date, expiry_date, lot_key, quantity
             FROM stock_lot_balances
             WHERE variant_id = ? AND location_type = ? AND location_id = ? AND stock_state = ? AND quantity > 0
             ORDER BY
               CASE WHEN ? > 0 AND qr_generation_id = ? THEN 0 ELSE 1 END ASC,
               CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC,
               expiry_date ASC,
               CASE WHEN purchased_date IS NULL THEN 1 ELSE 0 END ASC,
               purchased_date ASC,
               id ASC
             FOR UPDATE",
            [$variantId, $locationType, $locationId, $stockState, $prefId, $prefId]
        );

        $remaining = $quantity;
        $slices = [];
        foreach ($rows as $row) {
            if ($remaining <= 0.0001) {
                break;
            }
            $lotQty = (float)($row['quantity'] ?? 0);
            if ($lotQty <= 0) {
                continue;
            }
            $take = min($lotQty, $remaining);
            $newLotQty = max(0.0, round($lotQty - $take, 2));
            Database::execute(
                "UPDATE stock_lot_balances SET quantity = ?, updated_at = NOW() WHERE id = ?",
                [$newLotQty, (int)$row['id']]
            );
            $slices[] = [
                'qr_generation_id' => !empty($row['qr_generation_id']) ? (int)$row['qr_generation_id'] : null,
                'purchased_date'   => $row['purchased_date'] ?? null,
                'expiry_date'      => $row['expiry_date'] ?? null,
                'lot_key'          => (string)$row['lot_key'],
                'quantity'         => $take,
                'legacy'           => false,
            ];
            $remaining = round($remaining - $take, 4);
        }

        if ($remaining > 0.0001) {
            $slices[] = [
                'qr_generation_id' => null,
                'purchased_date'   => null,
                'expiry_date'      => null,
                'lot_key'          => 'LEGACY',
                'quantity'         => $remaining,
                'legacy'           => true,
            ];
        }

        return $slices;
    }
}
