<?php

class AllmodulesStockRequestController
{
    /**
     * Standard module and facility roster for inter-module requirements
     */
    public const AVAILABLE_MODULES = [
        'Central Warehouse (Main Logistics Hub)'  => 'Central Warehouse',
        'Production Factory - Unit 1'             => 'Production Factory',
        'Retail Showroom / POS Store'             => 'Retail Showroom',
        'Cutting Section'                         => 'Cutting Section',
        'Stitching Unit'                          => 'Stitching Unit',
        'Quality Check (QC) Department'         => 'Quality Check',
        'Finishing & Packing Section'             => 'Finishing & Packing',
        'Raw Materials & Fabric Store'            => 'Fabric Store',
        'WhatsApp B2B Sales Hub'                  => 'WhatsApp Sales Hub',
    ];

    public static function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $statusCol = Database::fetchOne("SHOW COLUMNS FROM production_stock_requests LIKE 'status'");
            $statusType = (string)($statusCol['Type'] ?? '');
            if ($statusCol && (stripos($statusType, "'REPLIED'") === false || stripos($statusType, "'IN_TRANSIT'") === false || stripos($statusType, "'CANCELLED'") === false || stripos($statusType, "'SHORTAGE'") === false)) {
                Database::execute(
                    "ALTER TABLE production_stock_requests MODIFY COLUMN status ENUM('PENDING','RECEIVED_BY_SEND_AREA','REPLIED','APPROVED','IN_PRODUCTION','READY_FOR_DISPATCH','DISPATCHED','IN_TRANSIT','RECEIVED','FULFILLED','SHORTAGE','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING'"
                );
            }

            $itemStatusCol = Database::fetchOne("SHOW COLUMNS FROM production_stock_request_items LIKE 'status'");
            $itemStatusType = (string)($itemStatusCol['Type'] ?? '');
            if ($itemStatusCol && (stripos($itemStatusType, "'IN_TRANSIT'") === false || stripos($itemStatusType, "'SHORTAGE'") === false || stripos($itemStatusType, "'CANCELLED'") === false)) {
                Database::execute(
                    "ALTER TABLE production_stock_request_items MODIFY COLUMN status ENUM('PENDING','RECEIVED_BY_SEND_AREA','PARTIAL','ALLOCATED','DISPATCHED','IN_TRANSIT','RECEIVED','FULFILLED','SHORTAGE','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING'"
                );
            }

            foreach (['stock_balances', 'stock_transactions', 'stock_lot_balances'] as $tbl) {
                $col = Database::fetchOne("SHOW COLUMNS FROM `{$tbl}` LIKE 'stock_state'");
                if ($col && stripos((string)($col['Type'] ?? ''), "'IN_TRANSIT'") === false) {
                    Database::execute(
                        "ALTER TABLE `{$tbl}` MODIFY COLUMN stock_state ENUM('AVAILABLE','RESERVED','IN_TRANSIT','DAMAGED','RETURNED') NOT NULL DEFAULT 'AVAILABLE'"
                    );
                }
            }

            Database::ensureColumn('production_stock_requests', 'challan_number', 'VARCHAR(60) DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'source_location_type', 'VARCHAR(30) DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'source_location_id', 'INT(10) UNSIGNED DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'dest_location_type', 'VARCHAR(30) DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'dest_location_id', 'INT(10) UNSIGNED DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'shortage_pieces', 'INT(10) UNSIGNED NOT NULL DEFAULT 0');
            Database::ensureColumn('production_stock_requests', 'reply_note', 'TEXT DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'replied_by', 'VARCHAR(150) DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'replied_at', 'DATETIME DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'rejection_reason', 'TEXT DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'rejected_by', 'VARCHAR(150) DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'rejected_at', 'DATETIME DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'cancellation_reason', 'TEXT DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'cancelled_by', 'VARCHAR(150) DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'cancelled_at', 'DATETIME DEFAULT NULL');
            Database::ensureColumn('production_stock_requests', 'audit_history', 'LONGTEXT DEFAULT NULL');
            Database::ensureColumn('production_stock_request_items', 'shortage_qty', 'INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `received_qty`');
        } catch (Throwable $e) {
            error_log('AllmodulesStockRequestController::ensureSchema error: ' . $e->getMessage());
        }
    }

    private function resolveConcernLocation(int $concernId): array
    {
        if ($concernId <= 0) {
            return ['location_type' => null, 'location_id' => null, 'location_name' => 'Unknown'];
        }
        $wh = Database::fetchOne(
            "SELECT id, name FROM warehouses WHERE concern_id = ? AND is_active = 1 ORDER BY id ASC LIMIT 1",
            [$concernId]
        );
        if ($wh) {
            return ['location_type' => 'WAREHOUSE', 'location_id' => (int)$wh['id'], 'location_name' => (string)$wh['name']];
        }
        $pu = Database::fetchOne(
            "SELECT id, name FROM production_units WHERE concern_id = ? AND is_active = 1 ORDER BY id ASC LIMIT 1",
            [$concernId]
        );
        if ($pu) {
            return ['location_type' => 'PRODUCTION_UNIT', 'location_id' => (int)$pu['id'], 'location_name' => (string)$pu['name']];
        }
        return ['location_type' => null, 'location_id' => null, 'location_name' => 'No active location'];
    }

    private function getRequestConcernIds(array $req): array
    {
        $requesterId = (int)($req['from_unit_id'] ?? $req['concern_id'] ?? 0);
        $supplierId  = (int)($req['to_unit_id'] ?? 0);
        return [$requesterId, $supplierId];
    }

    private function hasDispatchHistory(array $req): bool
    {
        return (int)($req['dispatched_pieces'] ?? 0) > 0 || !empty($req['dispatched_at']) || !empty($req['challan_number']);
    }

    private function getEligibleActions(array $req): array
    {
        $status = strtoupper((string)($req['status'] ?? 'PENDING'));
        [$requesterId, $supplierId] = $this->getRequestConcernIds($req);
        $activeConcernId = function_exists('currentConcernId') ? currentConcernId() : null;
        $isGlobal = $activeConcernId === null || (function_exists('isSuperAdmin') && isSuperAdmin() && $activeConcernId === null);
        $isRequester = $isGlobal || ($activeConcernId && $requesterId > 0 && (int)$activeConcernId === $requesterId);
        $isSupplier  = $isGlobal || ($activeConcernId && $supplierId > 0 && (int)$activeConcernId === $supplierId);

        $canView   = hasPermission('production_stock_requests', 'view');
        $canEdit   = hasPermission('production_stock_requests', 'edit');
        $canDelete = hasPermission('production_stock_requests', 'delete');
        $hasDispatched = $this->hasDispatchHistory($req);

        $awaitingSupplier = in_array($status, ['PENDING', 'REPLIED', 'RECEIVED_BY_SEND_AREA', 'APPROVED', 'IN_PRODUCTION', 'READY_FOR_DISPATCH'], true);
        $inTransit = in_array($status, ['IN_TRANSIT', 'DISPATCHED'], true);
        $isClosedNoMovement = in_array($status, ['CANCELLED', 'REJECTED'], true) && !$hasDispatched;

        return [
            'view'     => $canView && ($isGlobal || $isRequester || $isSupplier),
            'edit'     => $canEdit && $isRequester && in_array($status, ['PENDING', 'REPLIED'], true) && !$hasDispatched,
            'reply'    => $canEdit && $isSupplier && in_array($status, ['PENDING', 'REPLIED', 'RECEIVED_BY_SEND_AREA'], true),
            'reject'   => $canEdit && $isSupplier && in_array($status, ['PENDING', 'REPLIED', 'RECEIVED_BY_SEND_AREA'], true) && !$hasDispatched,
            'dispatch' => $canEdit && $isSupplier && $awaitingSupplier && !$hasDispatched,
            'receive'  => $canEdit && $isRequester && $inTransit,
            'cancel'   => $canDelete && ($isRequester || $isSupplier) && ($awaitingSupplier || $inTransit),
            'reopen'   => $canEdit && ($isRequester || $isSupplier) && $isClosedNoMovement,
            'delete'   => $canDelete && ($isRequester || $isSupplier) && $isClosedNoMovement,
            'challan'  => $canView && ($isGlobal || $isRequester || $isSupplier) && $hasDispatched,
        ];
    }

    private function canPerformAction(array $req, string $action): bool
    {
        $actions = $this->getEligibleActions($req);
        return !empty($actions[$action]);
    }

    private function appendAuditEvent(array $req, string $event, string $actor, string $detail = ''): string
    {
        $history = [];
        if (!empty($req['audit_history'])) {
            $decoded = json_decode((string)$req['audit_history'], true);
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }
        $history[] = [
            'at'     => date('Y-m-d H:i:s'),
            'event'  => $event,
            'actor'  => $actor,
            'detail' => $detail,
        ];
        return json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Retrieve all identity names associated with a concern (concern name, warehouses, production units)
     */
    private function getConcernIdentityNames(?int $concernId): array
    {
        if (!$concernId) return [];
        $names = [];
        $c = Database::fetchOne("SELECT name FROM concerns WHERE id = ?", [$concernId]);
        if ($c && !empty($c['name'])) {
            $names[] = trim($c['name']);
        }
        $whs = Database::fetchAll("SELECT name FROM warehouses WHERE concern_id = ?", [$concernId]);
        foreach ($whs as $w) {
            if (!empty($w['name'])) $names[] = trim($w['name']);
        }
        $pus = Database::fetchAll("SELECT name FROM production_units WHERE concern_id = ?", [$concernId]);
        foreach ($pus as $p) {
            if (!empty($p['name'])) $names[] = trim($p['name']);
        }
        return array_values(array_unique(array_filter($names)));
    }

    /**
     * Display all Stock Request and Requisitions (Separated by Requests Sent vs Requests Received)
     */
    public function index(): void
    {
        self::ensureSchema();
        $activeTab   = strtolower(trim((string)($_GET['tab'] ?? 'sent')));
        if ($activeTab !== 'received') {
            $activeTab = 'sent';
        }

        $status      = trim((string)($_GET['status'] ?? ''));
        $priority    = trim((string)($_GET['priority'] ?? ''));
        $fromModule  = trim((string)($_GET['from_module'] ?? ''));
        $toModule    = trim((string)($_GET['to_module'] ?? ''));
        $search      = trim((string)($_GET['search'] ?? ''));

        $cid = currentConcernId();
        $identityNames = $this->getConcernIdentityNames($cid);

        // Build Sent Base Condition & Params (where active concern is Requester / Who is Asking)
        $sentCond = '1=1';
        $sentParams = [];
        if ($cid) {
            $sentParts = ['psr.concern_id = ?', 'psr.from_unit_id = ?'];
            $sentParams[] = $cid;
            $sentParams[] = $cid;
            if ($cid === 1) {
                $sentParts[] = 'psr.concern_id IS NULL';
            }
            if (!empty($identityNames)) {
                $placeholders = implode(',', array_fill(0, count($identityNames), '?'));
                $sentParts[] = "psr.from_module IN ($placeholders)";
                $sentParams = array_merge($sentParams, $identityNames);
            }
            $sentCond = '(' . implode(' OR ', $sentParts) . ')';
        }

        // Build Received Base Condition & Params (where active concern is Fulfill / Send Area Being Asked)
        $receivedCond = '1=1';
        $receivedParams = [];
        if ($cid) {
            $recParts = ['psr.to_unit_id = ?'];
            $receivedParams[] = $cid;
            if (!empty($identityNames)) {
                $placeholders = implode(',', array_fill(0, count($identityNames), '?'));
                $recParts[] = "psr.to_module IN ($placeholders)";
                $recParts[] = "psr.warehouse_name IN ($placeholders)";
                $receivedParams = array_merge($receivedParams, $identityNames, $identityNames);
            }
            $receivedCond = '(' . implode(' OR ', $recParts) . ')';
        }

        // Compute Counts for Tab Badges
        $sentCount = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE $sentCond",
            $sentParams
        )['c'] ?? 0);

        $receivedCount = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE $receivedCond",
            $receivedParams
        )['c'] ?? 0);

        // Pending received requests count (useful for action notifications)
        $pendingReceivedCount = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE psr.status = 'PENDING' AND $receivedCond",
            $receivedParams
        )['c'] ?? 0);

        // Select the active base condition & params based on $activeTab
        if ($activeTab === 'received') {
            $baseCond = $receivedCond;
            $baseParams = $receivedParams;
        } else {
            $baseCond = $sentCond;
            $baseParams = $sentParams;
        }

        $where = [$baseCond];
        $params = $baseParams;

        if ($status !== '') {
            $where[] = 'psr.status = ?';
            $params[] = $status;
        }

        if ($priority !== '') {
            $where[] = 'psr.priority = ?';
            $params[] = $priority;
        }

        if ($fromModule !== '') {
            $where[] = 'psr.from_module = ?';
            $params[] = $fromModule;
        }

        if ($toModule !== '') {
            $where[] = 'psr.to_module = ?';
            $params[] = $toModule;
        }

        if ($search !== '') {
            $where[] = '(psr.request_number LIKE ? OR psr.from_module LIKE ? OR psr.to_module LIKE ? OR psr.requested_by_name LIKE ? OR psr.notes LIKE ?)';
            $wild = '%' . $search . '%';
            $params = array_merge($params, [$wild, $wild, $wild, $wild, $wild]);
        }

        $requests = Database::fetchAll(
            "SELECT psr.*, c_con.name AS concern_name, c_con.code AS concern_code,
                    (SELECT COUNT(*) FROM production_stock_request_items WHERE request_id = psr.id) AS item_count
             FROM production_stock_requests psr
             LEFT JOIN concerns c_con ON c_con.id = COALESCE(psr.concern_id, 1)
             WHERE " . implode(' AND ', $where) . "
             ORDER BY CASE psr.status 
                        WHEN 'PENDING' THEN 1 
                        WHEN 'REPLIED' THEN 2 
                        WHEN 'RECEIVED_BY_SEND_AREA' THEN 3 
                        WHEN 'APPROVED' THEN 4 
                        WHEN 'IN_PRODUCTION' THEN 5 
                        WHEN 'READY_FOR_DISPATCH' THEN 6 
                        WHEN 'IN_TRANSIT' THEN 7 
                        WHEN 'DISPATCHED' THEN 8 
                        WHEN 'SHORTAGE' THEN 9 
                        WHEN 'RECEIVED' THEN 10 
                        WHEN 'FULFILLED' THEN 11 
                        ELSE 12 END,
                      psr.id DESC",
            $params
        );

        foreach ($requests as &$r) {
            $r['eligible_actions'] = $this->getEligibleActions($r);
        }
        unset($r);

        $stats = [
            'total_requests'          => (int)(Database::fetchOne("SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE $baseCond", $baseParams)['c'] ?? 0),
            'pending_receipt_count'   => (int)(Database::fetchOne("SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE psr.status IN ('PENDING','REPLIED') AND $baseCond", $baseParams)['c'] ?? 0),
            'received_send_area_count'=> (int)(Database::fetchOne("SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE psr.status IN ('RECEIVED_BY_SEND_AREA','APPROVED','READY_FOR_DISPATCH') AND $baseCond", $baseParams)['c'] ?? 0),
            'dispatched_count'        => (int)(Database::fetchOne("SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE psr.status IN ('IN_TRANSIT','DISPATCHED') AND $baseCond", $baseParams)['c'] ?? 0),
            'fulfilled_count'         => (int)(Database::fetchOne("SELECT COUNT(*) AS c FROM production_stock_requests psr WHERE psr.status IN ('RECEIVED','FULFILLED','SHORTAGE') AND $baseCond", $baseParams)['c'] ?? 0),
            'total_requested_pieces'  => (int)(Database::fetchOne("SELECT COALESCE(SUM(psr.total_requested_pieces), 0) AS s FROM production_stock_requests psr WHERE $baseCond", $baseParams)['s'] ?? 0),
            'total_dispatched_pieces' => (int)(Database::fetchOne("SELECT COALESCE(SUM(psr.dispatched_pieces), 0) AS s FROM production_stock_requests psr WHERE $baseCond", $baseParams)['s'] ?? 0),
            'total_fulfilled_pieces'  => (int)(Database::fetchOne("SELECT COALESCE(SUM(psr.fulfilled_pieces), 0) AS s FROM production_stock_requests psr WHERE $baseCond", $baseParams)['s'] ?? 0),
        ];

        Response::view('allmodules.stock_requests.index', [
            'pageTitle'            => 'Stock Request',
            'activeModule'         => 'production',
            'activeMenu'           => 'prod-stock-requests',
            'activeTab'            => $activeTab,
            'sentCount'            => $sentCount,
            'receivedCount'        => $receivedCount,
            'pendingReceivedCount' => $pendingReceivedCount,
            'requests'             => $requests,
            'stats'                => $stats,
            'status'               => $status,
            'priority'             => $priority,
            'fromModule'           => $fromModule,
            'toModule'             => $toModule,
            'search'               => $search,
            'modulesList'          => self::AVAILABLE_MODULES,
        ]);
    }

    /**
     * Show form to create a new Stock Requirement (asking another module)
     */
    public function create(): void
    {
        $categories = Database::fetchAll("SELECT id, name, code FROM categories WHERE is_active = 1 ORDER BY name ASC");

        $products = Database::fetchAll(
            "SELECT p.id, p.name, p.code, p.category_id, c.name AS category_name, p.material, p.hsn_code 
             FROM products p 
             LEFT JOIN categories c ON p.category_id = c.id 
             WHERE p.is_active = 1 
             ORDER BY p.name ASC"
        );

        $variants = Database::fetchAll(
            "SELECT pv.id, pv.product_id, pv.variant_code, s.name AS size_name, c.name AS color_name, d.name AS design_name, pv.mrp, pv.selling_price
             FROM product_variants pv
             LEFT JOIN sizes s ON pv.size_id = s.id
             LEFT JOIN colors c ON pv.color_id = c.id
             LEFT JOIN designs d ON pv.design_id = d.id
             WHERE pv.is_active = 1
             ORDER BY pv.id ASC"
        );

        $activeConcernId = resolveSubmittedConcernId();
        $activeConcern = concernById($activeConcernId) ?: currentConcern();
        if (!$activeConcern || empty($activeConcern['id'])) {
            $activeConcern = Database::fetchOne("SELECT id, name, code, concern_type FROM concerns WHERE id = ?", [$activeConcernId]) ?: [
                'id'           => 1,
                'name'         => 'GRM Apparels',
                'code'         => 'CN-01',
                'concern_type' => 'HEAD_OFFICE'
            ];
        }

        $allConcerns = Database::fetchAll("SELECT id, name, code, concern_type FROM concerns WHERE is_active = 1 ORDER BY name ASC");
        $fulfillingConcerns = array_values(array_filter($allConcerns, function($c) use ($activeConcernId) {
            return (int)$c['id'] !== (int)$activeConcernId;
        }));

        $productionUnits = Database::fetchAll("SELECT id, name, code, concern_id FROM production_units WHERE is_active = 1");
        $warehouses = Database::fetchAll("SELECT id, name, code, concern_id FROM warehouses WHERE is_active = 1");

        Response::view('allmodules.stock_requests.create', [
            'pageTitle'          => 'Create New Stock Requirement | Inter-Module Flow',
            'activeModule'       => 'production',
            'activeMenu'         => 'prod-stock-requests',
            'categories'         => $categories,
            'products'           => $products,
            'variants'           => $variants,
            'activeConcern'      => $activeConcern,
            'activeConcernId'    => $activeConcernId,
            'fulfillingConcerns' => $fulfillingConcerns,
            'allConcerns'        => $allConcerns,
            'productionUnits'    => $productionUnits,
            'warehouses'         => $warehouses,
            'modulesList'        => self::AVAILABLE_MODULES,
        ]);
    }

    /**
     * AJAX endpoint to return live stock for a product or variant in both requester and fulfilling concerns
     */
    public function ajaxGetStock(): void
    {
        $variantId     = (int)($_GET['variant_id'] ?? 0);
        $productId     = (int)($_GET['product_id'] ?? 0);
        $fromConcernId = (int)($_GET['from_concern_id'] ?? 0);
        $toConcernId   = (int)($_GET['to_concern_id'] ?? 0);

        if (!$fromConcernId) {
            $fromConcernId = currentConcernId() ?: 1;
        }

        $requesterStock = $this->calculateStockForConcern($productId, $variantId, $fromConcernId);
        $fulfillingStock = $toConcernId > 0 ? $this->calculateStockForConcern($productId, $variantId, $toConcernId) : 0;

        Response::json([
            'success'          => true,
            'requester_stock'  => $requesterStock,
            'fulfilling_stock' => $fulfillingStock,
        ]);
    }

    /**
     * Bulk AJAX endpoint returning stock per variant_id for both requester and fulfilling concerns.
     */
    public function ajaxBulkStock(): void
    {
        $fromConcernId = (int)($_GET['from_concern_id'] ?? 0);
        $toConcernId   = (int)($_GET['to_concern_id'] ?? 0);
        if ($fromConcernId <= 0) {
            $fromConcernId = currentConcernId() ?: 1;
        }

        $requester = $this->bulkStockByVariantForConcern($fromConcernId);
        $fulfilling = $toConcernId > 0 ? $this->bulkStockByVariantForConcern($toConcernId) : [];

        Response::json([
            'success'    => true,
            'requester'  => $requester,
            'fulfilling' => $fulfilling,
        ]);
    }

    private function bulkStockByVariantForConcern(int $concernId): array
    {
        if ($concernId <= 0) {
            return [];
        }
        $stockMap = [];
        $sbRows = Database::fetchAll("
            SELECT sb.variant_id, COALESCE(SUM(sb.quantity), 0) AS qty
            FROM stock_balances sb
            LEFT JOIN warehouses w ON sb.location_type = 'WAREHOUSE' AND sb.location_id = w.id
            LEFT JOIN production_units pu ON sb.location_type = 'PRODUCTION_UNIT' AND sb.location_id = pu.id
            WHERE sb.variant_id > 0
              AND sb.stock_state = 'AVAILABLE'
              AND (sb.concern_id = ? OR w.concern_id = ? OR pu.concern_id = ?)
            GROUP BY sb.variant_id
        ", [$concernId, $concernId, $concernId]);
        foreach ($sbRows as $r) {
            $vId = (int)$r['variant_id'];
            $qty = max(0.0, (float)$r['qty']);
            if ($qty > 0) {
                $stockMap[$vId] = $qty;
            }
        }
        return $stockMap;
    }

    /**
     * AJAX endpoint to scan a Product QR, Variant tag, or SKU
     */
    public function ajaxScanProduct(): void
    {
        $code = strtoupper(trim((string)($_GET['code'] ?? '')));
        $code = ltrim($code, '#');
        $codePrefix = explode('-', $code)[0];
        $varId = 0;
        if (preg_match('/^V0*([1-9]\d*)/i', $code, $m)) {
            $varId = (int)$m[1];
        }

        $sql = "
            SELECT pv.id as variant_id, pv.product_id, pv.variant_code,
                   p.name as product_name, p.category_id,
                   c.name as category_name, s.name as size_name, cl.name as color_name
            FROM product_variants pv
            JOIN products p ON p.id = pv.product_id
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN sizes s ON pv.size_id = s.id
            LEFT JOIN colors cl ON pv.color_id = cl.id
            WHERE UPPER(TRIM(pv.variant_code)) = ? 
               OR UPPER(TRIM(pv.qr_code)) = ?
               OR UPPER(TRIM(pv.variant_code)) = ?
        ";
        $params = [$code, $code, $codePrefix];
        if ($varId > 0) {
            $sql .= " OR pv.id = ?";
            $params[] = $varId;
        }
        $sql .= " LIMIT 1";

        $variant = Database::fetchOne($sql, $params);

        if ($variant) {
            Response::json([
                'success'       => true,
                'is_variant'    => true,
                'variant_id'    => (int)$variant['variant_id'],
                'product_id'    => (int)$variant['product_id'],
                'variant_code'  => $variant['variant_code'] ?: ('V' . str_pad($variant['variant_id'], 4, '0', STR_PAD_LEFT)),
                'product_name'  => $variant['product_name'],
                'category_id'   => $variant['category_id'] ? (int)$variant['category_id'] : null,
                'category_name' => $variant['category_name'] ?: 'Apparel',
                'size_name'     => $variant['size_name'],
                'color_name'    => $variant['color_name'],
            ]);
            return;
        }

        // Check by product code or name
        $prod = Database::fetchOne("
            SELECT p.id as product_id, p.name as product_name, p.code as product_code, p.category_id,
                   c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE UPPER(TRIM(p.code)) = ? OR UPPER(TRIM(p.name)) = ?
            LIMIT 1
        ", [$code, $code]);

        if ($prod) {
            Response::json([
                'success'       => true,
                'is_variant'    => false,
                'product_id'    => (int)$prod['product_id'],
                'variant_id'    => null,
                'product_name'  => $prod['product_name'],
                'product_code'  => $prod['product_code'],
                'category_id'   => $prod['category_id'] ? (int)$prod['category_id'] : null,
                'category_name' => $prod['category_name'] ?: 'Apparel',
            ]);
            return;
        }

        Response::json(['success' => false, 'message' => "Product or Variant QR '{$code}' was not found."], 404);
    }

    private function calculateStockForConcern(int $productId, int $variantId, int $concernId): float
    {
        $stock = 0.0;
        if ($variantId > 0) {
            $stock = (float)(Database::fetchColumn("
                SELECT COALESCE(SUM(sb.quantity), 0)
                FROM stock_balances sb
                LEFT JOIN warehouses w ON sb.location_type = 'WAREHOUSE' AND sb.location_id = w.id
                LEFT JOIN production_units pu ON sb.location_type = 'PRODUCTION_UNIT' AND sb.location_id = pu.id
                WHERE sb.variant_id = ?
                  AND sb.stock_state = 'AVAILABLE'
                  AND (sb.concern_id = ? OR w.concern_id = ? OR pu.concern_id = ?)
            ", [$variantId, $concernId, $concernId, $concernId]) ?? 0);

            if ($stock <= 0) {
                $stock = (float)(Database::fetchColumn("
                    SELECT COALESCE(SUM(COALESCE(NULLIF(pbi.received_qty, 0), pbi.quantity)), 0)
                    FROM production_batch_items pbi
                    JOIN production_batches pb ON pb.id = pbi.production_batch_id
                    WHERE pbi.variant_id = ? 
                      AND (pb.concern_id = ? OR pb.destination_warehouse_id IN (SELECT id FROM warehouses WHERE concern_id = ?))
                ", [$variantId, $concernId, $concernId]) ?? 0);
            }
        } elseif ($productId > 0) {
            $stock = (float)(Database::fetchColumn("
                SELECT COALESCE(SUM(sb.quantity), 0)
                FROM stock_balances sb
                JOIN product_variants pv ON pv.id = sb.variant_id
                LEFT JOIN warehouses w ON sb.location_type = 'WAREHOUSE' AND sb.location_id = w.id
                LEFT JOIN production_units pu ON sb.location_type = 'PRODUCTION_UNIT' AND sb.location_id = pu.id
                WHERE pv.product_id = ?
                  AND sb.stock_state = 'AVAILABLE'
                  AND (sb.concern_id = ? OR w.concern_id = ? OR pu.concern_id = ?)
            ", [$productId, $concernId, $concernId, $concernId]) ?? 0);

            if ($stock <= 0) {
                $stock = (float)(Database::fetchColumn("
                    SELECT COALESCE(SUM(COALESCE(NULLIF(pbi.received_qty, 0), pbi.quantity)), 0)
                    FROM production_batch_items pbi
                    JOIN production_batches pb ON pb.id = pbi.production_batch_id
                    JOIN product_variants pv_pbi ON pv_pbi.id = pbi.variant_id
                    WHERE pv_pbi.product_id = ? 
                      AND (pb.concern_id = ? OR pb.destination_warehouse_id IN (SELECT id FROM warehouses WHERE concern_id = ?))
                ", [$productId, $concernId, $concernId]) ?? 0);
            }
        }

        return max(0, $stock);
    }

    /**
     * Store new Stock Requirement in database
     */
    public function store(): void
    {
        $activeConcernId = resolveSubmittedConcernId();
        $activeConcern = concernById($activeConcernId) ?: currentConcern();
        $defaultFrom = ($activeConcern && !empty($activeConcern['name'])) ? $activeConcern['name'] : 'Main Business Concern';

        $fromModule     = trim((string)($_POST['from_module'] ?? $defaultFrom));
        if (empty($fromModule)) $fromModule = $defaultFrom;
        $toModule       = trim((string)($_POST['to_module'] ?? ''));
        $fromConcernId  = (int)($_POST['from_concern_id'] ?? $activeConcernId);
        $toConcernId    = (int)($_POST['to_concern_id'] ?? 0);
        $requestedByName= trim((string)($_POST['requested_by_name'] ?? (Auth::user()['full_name'] ?? 'Staff Incharge')));
        $priority       = strtoupper(trim((string)($_POST['priority'] ?? 'NORMAL')));
        $requiredByDate = !empty($_POST['required_by_date']) ? $_POST['required_by_date'] : null;
        $notes          = trim((string)($_POST['notes'] ?? ''));

        if (empty($toModule)) {
            Session::setFlash('error', 'Please choose a fulfilling concern/send area to request stock from.');
            Response::redirect(url('production/stock-requests/create'));
            return;
        }

        if ($fromModule === $toModule || ($fromConcernId > 0 && $toConcernId > 0 && $fromConcernId === $toConcernId)) {
            Session::setFlash('error', 'Requesting concern and Fulfilling Send Area concern cannot be the same. Please choose distinct concerns.');
            Response::redirect(url('production/stock-requests/create'));
            return;
        }

        $items = $_POST['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            Session::setFlash('error', 'Please specify at least one product style and asked count.');
            Response::redirect(url('production/stock-requests/create'));
            return;
        }

        Database::beginTransaction();
        try {
            $totalPieces = 0;
            $itemsToInsert = [];

            foreach ($items as $it) {
                $qty = (int)($it['qty'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $productId = (int)($it['product_id'] ?? 0);
                $variantId = !empty($it['variant_id']) ? (int)$it['variant_id'] : null;

                $prod = $productId > 0 ? Database::fetchOne("SELECT * FROM products WHERE id = ?", [$productId]) : null;
                $productName = $prod ? $prod['name'] : trim((string)($it['product_name'] ?? 'Garment Style'));
                $sizeName = trim((string)($it['size_name'] ?? ''));
                $colorName = trim((string)($it['color_name'] ?? ''));

                if ($variantId) {
                    $v = Database::fetchOne(
                        "SELECT pv.*, s.name AS size_name, c.name AS color_name, d.name AS design_name 
                         FROM product_variants pv 
                         LEFT JOIN sizes s ON pv.size_id = s.id 
                         LEFT JOIN colors c ON pv.color_id = c.id 
                         LEFT JOIN designs d ON pv.design_id = d.id 
                         WHERE pv.id = ?",
                        [$variantId]
                    );
                    if ($v) {
                        $sizeName = $v['size_name'] ?: $sizeName;
                        $colorName = $v['color_name'] ?: $colorName;
                    }
                }

                $totalPieces += $qty;
                $itemsToInsert[] = [
                    'product_id'   => $productId ?: null,
                    'variant_id'   => $variantId,
                    'product_name' => $productName,
                    'size_name'    => $sizeName,
                    'color_name'   => $colorName,
                    'requested_qty'=> $qty,
                ];
            }

            if ($totalPieces <= 0) {
                Database::rollBack();
                Session::setFlash('error', 'Total asked product count must be greater than zero.');
                Response::redirect(url('production/stock-requests/create'));
                return;
            }

            $count = (int)(Database::fetchOne("SELECT COUNT(*) AS c FROM production_stock_requests")['c'] ?? 0);
            $reqNumber = 'STK-REQ-' . date('Y') . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);

            $cid = currentConcernId();

            if ($toConcernId <= 0 && !empty($toModule)) {
                $cFound = Database::fetchOne("SELECT id FROM concerns WHERE name = ? LIMIT 1", [$toModule]);
                if ($cFound) {
                    $toConcernId = (int)$cFound['id'];
                } else {
                    $wFound = Database::fetchOne("SELECT concern_id FROM warehouses WHERE name = ? LIMIT 1", [$toModule]);
                    if ($wFound && !empty($wFound['concern_id'])) {
                        $toConcernId = (int)$wFound['concern_id'];
                    } else {
                        $pFound = Database::fetchOne("SELECT concern_id FROM production_units WHERE name = ? LIMIT 1", [$toModule]);
                        if ($pFound && !empty($pFound['concern_id'])) {
                            $toConcernId = (int)$pFound['concern_id'];
                        }
                    }
                }
            }

            Database::execute(
                "INSERT INTO production_stock_requests
                 (concern_id, request_number, from_module, to_module, warehouse_name, requested_by_name, priority, required_by_date,
                  total_requested_pieces, fulfilled_pieces, dispatched_pieces, status, notes, created_by, created_at, to_unit_id, from_unit_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 'PENDING', ?, ?, NOW(), ?, ?)",
                [
                    $fromConcernId ?: $cid,
                    $reqNumber,
                    $fromModule,
                    $toModule,
                    $toModule,
                    $requestedByName,
                    $priority,
                    $requiredByDate,
                    $totalPieces,
                    $notes,
                    (int)(Auth::id() ?? 0) ?: null,
                    $toConcernId > 0 ? $toConcernId : null,
                    $fromConcernId > 0 ? $fromConcernId : ($cid ?: 1),
                ]
            );
            $reqId = (int)Database::lastInsertId();

            foreach ($itemsToInsert as $ins) {
                Database::execute(
                    "INSERT INTO production_stock_request_items
                     (request_id, product_id, variant_id, product_name, size_name, color_name, requested_qty, dispatched_qty, received_qty, fulfilled_qty, status, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 'PENDING', NOW())",
                    [
                        $reqId, $ins['product_id'], $ins['variant_id'], $ins['product_name'],
                        $ins['size_name'], $ins['color_name'], $ins['requested_qty']
                    ]
                );
            }

            Database::commit();
            Session::setFlash('success', "Stock Requirement #{$reqNumber} created successfully for {$totalPieces} pieces. Awaiting receipt by Send Area ({$toModule}).");
            Response::redirect(url('production/stock-requests/view/' . $reqId));
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('ProductionStockRequestController::store error: ' . $e->getMessage());
            Session::setFlash('error', 'Error creating stock requirement: ' . $e->getMessage());
            Response::redirect(url('production/stock-requests/create'));
        }
    }

    /**
     * View detailed Stock Requirement & Execute Workflow Steps
     */
    public function view(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ?", [$reqId]);
        if (!$req) {
            Session::setFlash('error', 'Stock requirement not found.');
            Response::redirect(url('allmodules/stock-requests'));
            return;
        }
        if (!$this->canPerformAction($req, 'view')) {
            Response::error(403, 'You do not have access to view this stock request.');
            return;
        }

        [$requesterId, $supplierId] = $this->getRequestConcernIds($req);
        $sourceLocation = !empty($req['source_location_type']) && !empty($req['source_location_id'])
            ? ['location_type' => $req['source_location_type'], 'location_id' => (int)$req['source_location_id'], 'location_name' => $req['to_module']]
            : $this->resolveConcernLocation($supplierId);
        $destLocation = !empty($req['dest_location_type']) && !empty($req['dest_location_id'])
            ? ['location_type' => $req['dest_location_type'], 'location_id' => (int)$req['dest_location_id'], 'location_name' => $req['from_module']]
            : $this->resolveConcernLocation($requesterId);

        $items = Database::fetchAll("SELECT * FROM production_stock_request_items WHERE request_id = ? ORDER BY id ASC", [$reqId]);

        foreach ($items as &$it) {
            $availableStock = 0;
            if (!empty($it['variant_id'])) {
                $vid = (int)$it['variant_id'];
                if (!empty($sourceLocation['location_type']) && !empty($sourceLocation['location_id'])) {
                    $availableStock = (int)StockService::getAvailable(
                        $vid,
                        (string)$sourceLocation['location_type'],
                        (int)$sourceLocation['location_id']
                    );
                } else {
                    $sb = Database::fetchOne(
                        "SELECT COALESCE(SUM(quantity), 0) AS qty FROM stock_balances WHERE variant_id = ? AND stock_state = 'AVAILABLE'",
                        [$vid]
                    );
                    $availableStock = (int)($sb['qty'] ?? 0);
                }
            } elseif (!empty($it['product_id'])) {
                $pid = (int)$it['product_id'];
                $qc = Database::fetchOne(
                    "SELECT COALESCE(SUM(qi.passed_qty), 0) AS passed 
                     FROM qc_items qi 
                     JOIN qc_batches qb ON qb.id = qi.qc_batch_id 
                     JOIN production_programs pp ON pp.id = qb.program_id 
                     WHERE pp.product_id = ?",
                    [$pid]
                );
                $availableStock = (int)($qc['passed'] ?? 0);
            }

            $reqQty = (int)$it['requested_qty'];
            $dispQty = (int)($it['dispatched_qty'] ?? 0);
            $recQty = (int)($it['received_qty'] ?? 0);
            $shortQty = (int)($it['shortage_qty'] ?? 0);
            $inTransitQty = in_array(strtoupper((string)$req['status']), ['IN_TRANSIT', 'DISPATCHED'], true)
                ? max(0, $dispQty - $recQty - $shortQty)
                : 0;

            $it['available_stock'] = $availableStock;
            $it['unshipped_qty'] = max(0, $reqQty - $dispQty);
            $it['in_transit_qty'] = $inTransitQty;
            $it['shortage_qty'] = $shortQty;
            $it['remaining_to_send'] = max(0, $reqQty - $dispQty);
            $it['remaining_to_receive'] = $inTransitQty;
        }
        unset($it);

        $statusUpper = strtoupper((string)$req['status']);
        $workflowStep = 1;
        if (in_array($statusUpper, ['REPLIED', 'RECEIVED_BY_SEND_AREA', 'APPROVED', 'IN_PRODUCTION', 'READY_FOR_DISPATCH'], true)) {
            $workflowStep = 2;
        } elseif (in_array($statusUpper, ['IN_TRANSIT', 'DISPATCHED'], true)) {
            $workflowStep = 3;
        } elseif (in_array($statusUpper, ['RECEIVED', 'FULFILLED', 'SHORTAGE'], true)) {
            $workflowStep = 4;
        }

        $auditHistory = [];
        if (!empty($req['audit_history'])) {
            $decoded = json_decode((string)$req['audit_history'], true);
            if (is_array($decoded)) $auditHistory = $decoded;
        }

        Response::view('allmodules.stock_requests.view', [
            'pageTitle'       => 'Requirement #' . $req['request_number'] . ' | ' . e($req['from_module']) . ' -> ' . e($req['to_module']),
            'activeModule'    => 'production',
            'activeMenu'      => 'prod-stock-requests',
            'req'             => $req,
            'items'           => $items,
            'workflowStep'    => $workflowStep,
            'eligibleActions' => $this->getEligibleActions($req),
            'sourceLocation'  => $sourceLocation,
            'destLocation'    => $destLocation,
            'auditHistory'    => $auditHistory,
        ]);
    }

    /**
     * STEP 2: Send Area Receives and Acknowledges the Asked Product Counts
     * ("that count recive the send area")
     */
    public function receiveBySendArea(string $id): void
    {
        $reqId = (int)$id;
        $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ?", [$reqId]);
        if (!$req) {
            Session::setFlash('error', 'Stock requirement not found.');
            Response::redirect(url('production/stock-requests'));
            return;
        }

        if ($req['status'] !== 'PENDING') {
            Session::setFlash('warning', 'This requirement has already been acknowledged by the Send Area (Status: ' . $req['status'] . ').');
            Response::redirect(url('production/stock-requests/view/' . $reqId));
            return;
        }

        $userName = Auth::user()['full_name'] ?? 'Send Area Staff';
        $timestamp = date('d M Y, h:i A');
        $ackNote = "[{$timestamp}] Acknowledged & Received by Send Area ({$req['to_module']}) by {$userName}. Asked product count of {$req['total_requested_pieces']} pcs confirmed.";

        Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE production_stock_requests 
                 SET status = 'RECEIVED_BY_SEND_AREA',
                     received_by_send_area_at = NOW(),
                     received_by_send_area_by = ?,
                     notes = CASE WHEN notes != '' AND notes IS NOT NULL THEN CONCAT(notes, '\n', ?) ELSE ? END,
                     updated_at = NOW()
                 WHERE id = ?",
                [$userName, $ackNote, $ackNote, $reqId]
            );

            Database::execute(
                "UPDATE production_stock_request_items 
                 SET status = 'RECEIVED_BY_SEND_AREA' 
                 WHERE request_id = ? AND status = 'PENDING'",
                [$reqId]
            );

            Database::commit();
            Session::setFlash('success', "Send Area ({$req['to_module']}) has officially received and acknowledged the requirement for {$req['total_requested_pieces']} pcs. You can now dispatch the asked stocks.");
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('receiveBySendArea error: ' . $e->getMessage());
            Session::setFlash('error', 'Failed to acknowledge requirement: ' . $e->getMessage());
        }

        Response::redirect(url('production/stock-requests/view/' . $reqId));
    }

    /**
     * Edit an un-dispatched stock request
     */
    public function edit(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ?", [$reqId]);
        if (!$req) {
            Session::setFlash('error', 'Stock requirement not found.');
            Response::redirect(url('allmodules/stock-requests'));
            return;
        }
        if (!$this->canPerformAction($req, 'edit')) {
            Session::setFlash('error', 'This stock request cannot be edited in its current state or by your active concern.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }

        $items = Database::fetchAll("SELECT * FROM production_stock_request_items WHERE request_id = ? ORDER BY id ASC", [$reqId]);
        $categories = Database::fetchAll("SELECT id, name, code FROM categories WHERE is_active = 1 ORDER BY name ASC");
        $products = Database::fetchAll(
            "SELECT p.id, p.name, p.code, p.category_id, c.name AS category_name, p.material, p.hsn_code
             FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.name ASC"
        );
        $variants = Database::fetchAll(
            "SELECT pv.id, pv.product_id, pv.variant_code, s.name AS size_name, c.name AS color_name, d.name AS design_name, pv.mrp, pv.selling_price
             FROM product_variants pv
             LEFT JOIN sizes s ON pv.size_id = s.id
             LEFT JOIN colors c ON pv.color_id = c.id
             LEFT JOIN designs d ON pv.design_id = d.id
             WHERE pv.is_active = 1 ORDER BY pv.id ASC"
        );
        $allConcerns = Database::fetchAll("SELECT id, name, code, concern_type FROM concerns WHERE is_active = 1 ORDER BY name ASC");
        $fromConcernId = (int)($req['from_unit_id'] ?? $req['concern_id'] ?? 1);
        $fulfillingConcerns = array_values(array_filter($allConcerns, static fn($c) => (int)$c['id'] !== $fromConcernId));

        Response::view('allmodules.stock_requests.edit', [
            'pageTitle'          => 'Edit Stock Request ' . $req['request_number'],
            'activeModule'       => 'production',
            'activeMenu'         => 'prod-stock-requests',
            'req'                => $req,
            'items'              => $items,
            'categories'         => $categories,
            'products'           => $products,
            'variants'           => $variants,
            'fulfillingConcerns' => $fulfillingConcerns,
        ]);
    }

    /**
     * Save changes to an un-dispatched stock request
     */
    public function update(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests/edit/' . $reqId));
            return;
        }

        $itemsInput = $_POST['items'] ?? [];
        $priority = strtoupper(trim((string)($_POST['priority'] ?? 'NORMAL')));
        if (!in_array($priority, ['LOW', 'NORMAL', 'HIGH', 'URGENT'], true)) $priority = 'NORMAL';
        $requiredByDate = !empty($_POST['required_by_date']) ? $_POST['required_by_date'] : null;
        $notes = trim((string)($_POST['notes'] ?? ''));
        $toModule = trim((string)($_POST['to_module'] ?? ''));
        $toConcernId = (int)($_POST['to_unit_id'] ?? 0);
        $userName = Auth::user()['full_name'] ?? 'Staff';

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req || !$this->canPerformAction($req, 'edit')) {
                Database::rollBack();
                Session::setFlash('error', 'This stock request can no longer be edited.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }

            $totalPieces = 0;
            $itemsToInsert = [];
            foreach ($itemsInput as $it) {
                $qtyRaw = $it['qty'] ?? '';
                if ($qtyRaw === '' || !is_numeric($qtyRaw) || (int)$qtyRaw <= 0) continue;
                $qty = (int)$qtyRaw;
                $productId = (int)($it['product_id'] ?? 0);
                $variantId = !empty($it['variant_id']) ? (int)$it['variant_id'] : null;
                $prod = $productId > 0 ? Database::fetchOne("SELECT id, name FROM products WHERE id = ?", [$productId]) : null;
                if (!$prod) continue;
                $sizeName = '';
                $colorName = '';
                if ($variantId) {
                    $v = Database::fetchOne(
                        "SELECT s.name AS size_name, c.name AS color_name FROM product_variants pv
                         LEFT JOIN sizes s ON pv.size_id = s.id LEFT JOIN colors c ON pv.color_id = c.id WHERE pv.id = ?",
                        [$variantId]
                    );
                    if ($v) {
                        $sizeName = (string)($v['size_name'] ?? '');
                        $colorName = (string)($v['color_name'] ?? '');
                    }
                }
                $totalPieces += $qty;
                $itemsToInsert[] = [
                    'product_id'    => $productId,
                    'variant_id'    => $variantId,
                    'product_name'  => $prod['name'],
                    'size_name'     => $sizeName,
                    'color_name'    => $colorName,
                    'requested_qty' => $qty,
                ];
            }

            if ($totalPieces <= 0 || !$itemsToInsert) {
                Database::rollBack();
                Session::setFlash('error', 'Please include at least one valid product line with a positive quantity.');
                Response::redirect(url('allmodules/stock-requests/edit/' . $reqId));
                return;
            }

            Database::execute("DELETE FROM production_stock_request_items WHERE request_id = ?", [$reqId]);
            foreach ($itemsToInsert as $ins) {
                Database::execute(
                    "INSERT INTO production_stock_request_items
                     (request_id, product_id, variant_id, product_name, size_name, color_name, requested_qty, dispatched_qty, received_qty, shortage_qty, fulfilled_qty, status, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 'PENDING', NOW())",
                    [$reqId, $ins['product_id'], $ins['variant_id'], $ins['product_name'], $ins['size_name'], $ins['color_name'], $ins['requested_qty']]
                );
            }

            $audit = $this->appendAuditEvent($req, 'EDITED', $userName, "Updated request ({$totalPieces} pcs).");
            Database::execute(
                "UPDATE production_stock_requests
                 SET to_module = COALESCE(NULLIF(?, ''), to_module),
                     to_unit_id = CASE WHEN ? > 0 THEN ? ELSE to_unit_id END,
                     priority = ?, required_by_date = ?, notes = ?, total_requested_pieces = ?,
                     audit_history = ?, updated_at = NOW()
                 WHERE id = ?",
                [$toModule, $toConcernId, $toConcernId, $priority, $requiredByDate, $notes, $totalPieces, $audit, $reqId]
            );
            Database::commit();
            Session::setFlash('success', "Changes saved to {$req['request_number']}.");
        } catch (Throwable $e) {
            Database::rollBack();
            Session::setFlash('error', 'Failed to save changes: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
    }

    /**
     * Supplying concern replies to request (PENDING -> REPLIED)
     */
    public function reply(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }
        $replyNote = trim((string)($_POST['reply_note'] ?? ''));
        if ($replyNote === '') {
            Session::setFlash('error', 'Please enter a reply message.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }
        $userName = Auth::user()['full_name'] ?? 'Supplier';

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req || !$this->canPerformAction($req, 'reply')) {
                Database::rollBack();
                Session::setFlash('error', 'You are not authorized to reply to this request in its current status.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }
            $audit = $this->appendAuditEvent($req, 'REPLIED', $userName, $replyNote);
            $logLine = '[' . date('d M Y, h:i A') . "] Reply by {$userName}: {$replyNote}";
            Database::execute(
                "UPDATE production_stock_requests
                 SET status = 'REPLIED', reply_note = ?, replied_by = ?, replied_at = NOW(),
                     notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, '\n', ?) ELSE ? END,
                     audit_history = ?, updated_at = NOW()
                 WHERE id = ?",
                [$replyNote, $userName, $logLine, $logLine, $audit, $reqId]
            );
            Database::commit();
            Session::setFlash('success', 'Reply saved. Request remains eligible for dispatch or rejection.');
        } catch (Throwable $e) {
            Database::rollBack();
            Session::setFlash('error', 'Failed to save reply: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
    }

    /**
     * Supplying concern rejects request with reason (no stock moved)
     */
    public function reject(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        if ($reason === '') {
            Session::setFlash('error', 'Rejection reason is required.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }
        $userName = Auth::user()['full_name'] ?? 'Supplier';

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req || !$this->canPerformAction($req, 'reject')) {
                Database::rollBack();
                Session::setFlash('error', 'This request cannot be rejected in its current state.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }
            $audit = $this->appendAuditEvent($req, 'REJECTED', $userName, $reason);
            $logLine = '[' . date('d M Y, h:i A') . "] Rejected by {$userName}: {$reason}";
            Database::execute(
                "UPDATE production_stock_requests
                 SET status = 'REJECTED', rejection_reason = ?, rejected_by = ?, rejected_at = NOW(),
                     notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, '\n', ?) ELSE ? END,
                     audit_history = ?, updated_at = NOW()
                 WHERE id = ?",
                [$reason, $userName, $logLine, $logLine, $audit, $reqId]
            );
            Database::execute("UPDATE production_stock_request_items SET status = 'REJECTED' WHERE request_id = ?", [$reqId]);
            Database::commit();
            Session::setFlash('success', 'Request rejected. No stock was moved.');
        } catch (Throwable $e) {
            Database::rollBack();
            Session::setFlash('error', 'Failed to reject request: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
    }

    /**
     * Single-shipment Dispatch: moves dispatched qty from source AVAILABLE -> IN_TRANSIT and issues a challan.
     */
    public function sendStocks(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }

        $itemsInput = $_POST['items'] ?? [];
        $dispatchNotes = trim((string)($_POST['dispatch_notes'] ?? ''));
        $userName = Auth::user()['full_name'] ?? 'Dispatcher';
        $userId = Auth::id() ?: null;

        if (empty($itemsInput) || !is_array($itemsInput)) {
            Session::setFlash('error', 'Please specify dispatch quantities for the request lines.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req) {
                Database::rollBack();
                Session::setFlash('error', 'Stock requirement not found.');
                Response::redirect(url('allmodules/stock-requests'));
                return;
            }
            if ($this->hasDispatchHistory($req)) {
                Database::rollBack();
                Session::setFlash('info', "This request was already dispatched under Challan {$req['challan_number']} (Status: {$req['status']}).");
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }
            if (!$this->canPerformAction($req, 'dispatch')) {
                Database::rollBack();
                Session::setFlash('error', 'You are not authorized to dispatch this request in its current state.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }

            [$requesterId, $supplierId] = $this->getRequestConcernIds($req);
            $srcLoc = $this->resolveConcernLocation($supplierId);
            $dstLoc = $this->resolveConcernLocation($requesterId);
            if (empty($srcLoc['location_type']) || empty($srcLoc['location_id'])) {
                throw new RuntimeException("No active warehouse or production unit found for supplying concern.");
            }
            if (empty($dstLoc['location_type']) || empty($dstLoc['location_id'])) {
                throw new RuntimeException("No active warehouse or production unit found for requesting concern.");
            }

            $items = Database::fetchAll("SELECT * FROM production_stock_request_items WHERE request_id = ? FOR UPDATE", [$reqId]);
            $itemsById = [];
            foreach ($items as $it) {
                $itemsById[(int)$it['id']] = $it;
            }
            foreach (array_keys($itemsInput) as $submittedId) {
                if (!isset($itemsById[(int)$submittedId])) {
                    throw new RuntimeException("Submitted line item #{$submittedId} does not belong to this request.");
                }
            }

            $totalSent = 0;
            $challanNumber = 'CH-SR-' . date('Ymd') . '-' . str_pad((string)$reqId, 4, '0', STR_PAD_LEFT);

            foreach ($items as $item) {
                $itemId = (int)$item['id'];
                if (!isset($itemsInput[$itemId]) || !array_key_exists('send_qty', $itemsInput[$itemId])) {
                    throw new RuntimeException("Missing dispatch quantity field for {$item['product_name']}. Enter 0 explicitly to skip.");
                }
                $rawQty = trim((string)$itemsInput[$itemId]['send_qty']);
                if ($rawQty === '' || !is_numeric($rawQty) || (int)$rawQty < 0 || (string)(int)$rawQty !== $rawQty) {
                    throw new RuntimeException("Invalid dispatch quantity for {$item['product_name']}.");
                }
                $sendQty = (int)$rawQty;
                if ($sendQty > (int)$item['requested_qty']) {
                    throw new RuntimeException("Dispatch quantity ({$sendQty}) exceeds requested quantity ({$item['requested_qty']}) for {$item['product_name']}.");
                }

                if ($sendQty > 0 && !empty($item['variant_id'])) {
                    $vId = (int)$item['variant_id'];
                    $avail = StockService::getAvailable($vId, (string)$srcLoc['location_type'], (int)$srcLoc['location_id']);
                    if ($avail < $sendQty) {
                        throw new RuntimeException("Insufficient stock at {$srcLoc['location_name']} for {$item['product_name']}. Available: {$avail}, Requested dispatch: {$sendQty}.");
                    }
                    StockService::decrease(
                        $vId,
                        (string)$srcLoc['location_type'],
                        (int)$srcLoc['location_id'],
                        'AVAILABLE',
                        (float)$sendQty,
                        'TRANSFER_OUT',
                        'STOCK_REQUEST',
                        $reqId,
                        $userId,
                        "Dispatched {$sendQty} pcs for {$req['request_number']} ({$challanNumber})"
                    );
                    StockService::increase(
                        $vId,
                        (string)$srcLoc['location_type'],
                        (int)$srcLoc['location_id'],
                        'IN_TRANSIT',
                        (float)$sendQty,
                        'TRANSFER_OUT',
                        'STOCK_REQUEST',
                        $reqId,
                        $userId,
                        "In transit {$sendQty} pcs for {$req['request_number']} ({$challanNumber})"
                    );
                }

                $itemStatus = $sendQty > 0 ? 'IN_TRANSIT' : 'PENDING';
                Database::execute(
                    "UPDATE production_stock_request_items SET dispatched_qty = ?, status = ? WHERE id = ?",
                    [$sendQty, $itemStatus, $itemId]
                );
                $totalSent += $sendQty;
            }

            if ($totalSent <= 0) {
                throw new RuntimeException('Total dispatch quantity must be greater than zero.');
            }

            $audit = $this->appendAuditEvent($req, 'DISPATCHED', $userName, "Dispatched {$totalSent} pcs under Challan {$challanNumber}.");
            $dispatchLog = '[' . date('d M Y, h:i A') . "] Dispatched {$totalSent} pcs by {$userName} (Challan {$challanNumber})." . ($dispatchNotes ? " Notes: {$dispatchNotes}" : '');

            Database::execute(
                "UPDATE production_stock_requests
                 SET status = 'IN_TRANSIT',
                     dispatched_pieces = ?,
                     challan_number = ?,
                     source_location_type = ?,
                     source_location_id = ?,
                     dest_location_type = ?,
                     dest_location_id = ?,
                     dispatched_at = NOW(),
                     dispatched_by = ?,
                     notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, '\n', ?) ELSE ? END,
                     audit_history = ?,
                     updated_at = NOW()
                 WHERE id = ?",
                [
                    $totalSent, $challanNumber,
                    $srcLoc['location_type'], $srcLoc['location_id'],
                    $dstLoc['location_type'], $dstLoc['location_id'],
                    $userName, $dispatchLog, $dispatchLog, $audit, $reqId,
                ]
            );

            Database::commit();
            Session::setFlash('success', "Dispatched {$totalSent} pcs under Challan {$challanNumber}. Stock moved to In Transit.");
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('sendStocks error: ' . $e->getMessage());
            Session::setFlash('error', 'Dispatch failed: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
    }

    /**
     * Confirm Receipt: clears IN_TRANSIT, credits received_qty to destination AVAILABLE, records shortage_qty.
     */
    public function confirmReceived(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }

        $itemsInput = $_POST['items'] ?? [];
        $receivingNotes = trim((string)($_POST['receiving_notes'] ?? ''));
        $userName = Auth::user()['full_name'] ?? 'Receiver';
        $userId = Auth::id() ?: null;

        if (empty($itemsInput) || !is_array($itemsInput)) {
            Session::setFlash('error', 'Please enter the actual received quantity for each dispatched line.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req) {
                Database::rollBack();
                Session::setFlash('error', 'Stock requirement not found.');
                Response::redirect(url('allmodules/stock-requests'));
                return;
            }
            if (in_array(strtoupper((string)$req['status']), ['RECEIVED', 'FULFILLED', 'SHORTAGE'], true)) {
                Database::rollBack();
                Session::setFlash('info', "Receipt was already confirmed for {$req['request_number']} (Status: {$req['status']}).");
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }
            if (!$this->canPerformAction($req, 'receive')) {
                Database::rollBack();
                Session::setFlash('error', 'You are not authorized to confirm receipt for this request in its current state.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }

            [$requesterId, $supplierId] = $this->getRequestConcernIds($req);
            $srcType = (string)($req['source_location_type'] ?? '');
            $srcId   = (int)($req['source_location_id'] ?? 0);
            $dstType = (string)($req['dest_location_type'] ?? '');
            $dstId   = (int)($req['dest_location_id'] ?? 0);
            if ($srcType === '' || $srcId <= 0) {
                $src = $this->resolveConcernLocation($supplierId);
                $srcType = (string)$src['location_type'];
                $srcId   = (int)$src['location_id'];
            }
            if ($dstType === '' || $dstId <= 0) {
                $dst = $this->resolveConcernLocation($requesterId);
                $dstType = (string)$dst['location_type'];
                $dstId   = (int)$dst['location_id'];
            }

            $items = Database::fetchAll("SELECT * FROM production_stock_request_items WHERE request_id = ? FOR UPDATE", [$reqId]);
            $itemsById = [];
            foreach ($items as $it) {
                $itemsById[(int)$it['id']] = $it;
            }
            foreach (array_keys($itemsInput) as $submittedId) {
                if (!isset($itemsById[(int)$submittedId])) {
                    throw new RuntimeException("Submitted line item #{$submittedId} does not belong to this request.");
                }
            }

            $totalReceived = 0;
            $totalShortage = 0;

            foreach ($items as $item) {
                $itemId = (int)$item['id'];
                $dispatchedQty = (int)($item['dispatched_qty'] ?? 0);
                if ($dispatchedQty <= 0) {
                    continue;
                }
                if (!isset($itemsInput[$itemId]) || !array_key_exists('received_qty', $itemsInput[$itemId])) {
                    throw new RuntimeException("Missing received quantity for {$item['product_name']}. Enter 0 explicitly if none arrived.");
                }
                $rawRec = trim((string)$itemsInput[$itemId]['received_qty']);
                if ($rawRec === '' || !is_numeric($rawRec) || (int)$rawRec < 0 || (string)(int)$rawRec !== $rawRec) {
                    throw new RuntimeException("Invalid received quantity for {$item['product_name']}.");
                }
                $recQty = (int)$rawRec;
                if ($recQty > $dispatchedQty) {
                    throw new RuntimeException("Received quantity ({$recQty}) cannot exceed dispatched quantity ({$dispatchedQty}) for {$item['product_name']}.");
                }
                $shortageQty = $dispatchedQty - $recQty;

                if (!empty($item['variant_id'])) {
                    $vId = (int)$item['variant_id'];
                    if ($srcType !== '' && $srcId > 0) {
                        StockService::decrease(
                            $vId,
                            $srcType,
                            $srcId,
                            'IN_TRANSIT',
                            (float)$dispatchedQty,
                            'TRANSFER_IN',
                            'STOCK_REQUEST',
                            $reqId,
                            $userId,
                            "Cleared {$dispatchedQty} pcs in-transit on receipt of {$req['request_number']}"
                        );
                    }
                    if ($recQty > 0 && $dstType !== '' && $dstId > 0) {
                        StockService::increase(
                            $vId,
                            $dstType,
                            $dstId,
                            'AVAILABLE',
                            (float)$recQty,
                            'TRANSFER_IN',
                            'STOCK_REQUEST',
                            $reqId,
                            $userId,
                            "Received {$recQty} pcs from {$req['request_number']} ({$req['challan_number']})"
                        );
                    }
                }

                $itemStatus = $shortageQty > 0 ? 'SHORTAGE' : 'RECEIVED';
                Database::execute(
                    "UPDATE production_stock_request_items
                     SET received_qty = ?, shortage_qty = ?, fulfilled_qty = ?, status = ?
                     WHERE id = ?",
                    [$recQty, $shortageQty, $recQty, $itemStatus, $itemId]
                );

                $totalReceived += $recQty;
                $totalShortage += $shortageQty;
            }

            $reqStatus = $totalShortage > 0 ? 'SHORTAGE' : 'RECEIVED';
            $audit = $this->appendAuditEvent($req, $reqStatus, $userName, "Received {$totalReceived} pcs; Shortage {$totalShortage} pcs.");
            $receiveLog = '[' . date('d M Y, h:i A') . "] Confirmed receipt: {$totalReceived} pcs received, {$totalShortage} pcs short by {$userName}." . ($receivingNotes ? " Notes: {$receivingNotes}" : '');

            Database::execute(
                "UPDATE production_stock_requests
                 SET status = ?,
                     fulfilled_pieces = ?,
                     shortage_pieces = ?,
                     received_at = NOW(),
                     received_by = ?,
                     notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, '\n', ?) ELSE ? END,
                     audit_history = ?,
                     updated_at = NOW()
                 WHERE id = ?",
                [$reqStatus, $totalReceived, $totalShortage, $userName, $receiveLog, $receiveLog, $audit, $reqId]
            );

            Database::commit();
            Session::setFlash('success', $totalShortage > 0
                ? "Receipt confirmed with shortage: {$totalReceived} pcs received, {$totalShortage} pcs recorded as shortage."
                : "Receipt confirmed: all {$totalReceived} dispatched pcs credited to destination stock."
            );
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('confirmReceived error: ' . $e->getMessage());
            Session::setFlash('error', 'Failed to confirm receipt: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
    }

    /**
     * Cancel Request: records reason & reverses exact outstanding IN_TRANSIT stock back to source AVAILABLE if dispatched.
     */
    public function cancel(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }
        $reason = trim((string)($_POST['cancellation_reason'] ?? ''));
        if ($reason === '') {
            Session::setFlash('error', 'Cancellation reason is required.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }
        $userName = Auth::user()['full_name'] ?? 'Staff';
        $userId = Auth::id() ?: null;

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req) {
                Database::rollBack();
                Session::setFlash('error', 'Stock requirement not found.');
                Response::redirect(url('allmodules/stock-requests'));
                return;
            }
            if (strtoupper((string)$req['status']) === 'CANCELLED') {
                Database::rollBack();
                Session::setFlash('info', 'This request is already cancelled.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }
            if (!$this->canPerformAction($req, 'cancel')) {
                Database::rollBack();
                Session::setFlash('error', 'This request cannot be cancelled in its current state or by your active concern.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }

            $statusUpper = strtoupper((string)$req['status']);
            $reversedTotal = 0;
            if (in_array($statusUpper, ['IN_TRANSIT', 'DISPATCHED'], true)) {
                [$requesterId, $supplierId] = $this->getRequestConcernIds($req);
                $srcType = (string)($req['source_location_type'] ?? '');
                $srcId   = (int)($req['source_location_id'] ?? 0);
                if ($srcType === '' || $srcId <= 0) {
                    $src = $this->resolveConcernLocation($supplierId);
                    $srcType = (string)$src['location_type'];
                    $srcId   = (int)$src['location_id'];
                }

                $items = Database::fetchAll("SELECT * FROM production_stock_request_items WHERE request_id = ? FOR UPDATE", [$reqId]);
                foreach ($items as $item) {
                    $outstanding = max(0, (int)($item['dispatched_qty'] ?? 0) - (int)($item['received_qty'] ?? 0) - (int)($item['shortage_qty'] ?? 0));
                    if ($outstanding > 0 && !empty($item['variant_id']) && $srcType !== '' && $srcId > 0) {
                        $vId = (int)$item['variant_id'];
                        StockService::decrease(
                            $vId,
                            $srcType,
                            $srcId,
                            'IN_TRANSIT',
                            (float)$outstanding,
                            'ADJUSTMENT',
                            'STOCK_REQUEST',
                            $reqId,
                            $userId,
                            "Reversed in-transit on cancellation of {$req['request_number']}: {$reason}"
                        );
                        StockService::increase(
                            $vId,
                            $srcType,
                            $srcId,
                            'AVAILABLE',
                            (float)$outstanding,
                            'ADJUSTMENT',
                            'STOCK_REQUEST',
                            $reqId,
                            $userId,
                            "Returned {$outstanding} pcs to available on cancellation of {$req['request_number']}"
                        );
                        $reversedTotal += $outstanding;
                    }
                }
            }

            $audit = $this->appendAuditEvent($req, 'CANCELLED', $userName, $reason . ($reversedTotal > 0 ? " (Reversed {$reversedTotal} pcs to source)" : ''));
            $cancelLog = '[' . date('d M Y, h:i A') . "] Cancelled by {$userName}: {$reason}" . ($reversedTotal > 0 ? " | Reversed {$reversedTotal} pcs to available stock." : '');

            Database::execute(
                "UPDATE production_stock_requests
                 SET status = 'CANCELLED',
                     cancellation_reason = ?,
                     cancelled_by = ?,
                     cancelled_at = NOW(),
                     notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, '\n', ?) ELSE ? END,
                     audit_history = ?,
                     updated_at = NOW()
                 WHERE id = ?",
                [$reason, $userName, $cancelLog, $cancelLog, $audit, $reqId]
            );
            Database::execute("UPDATE production_stock_request_items SET status = 'CANCELLED' WHERE request_id = ?", [$reqId]);

            Database::commit();
            Session::setFlash('success', $reversedTotal > 0
                ? "Request cancelled and {$reversedTotal} in-transit pcs returned to source available stock."
                : 'Request cancelled and retained in history.'
            );
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('cancel error: ' . $e->getMessage());
            Session::setFlash('error', 'Failed to cancel request: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
    }

    /**
     * Explicit Reopen for closed (CANCELLED/REJECTED) requests with zero dispatch history.
     */
    public function reopen(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
            return;
        }
        $userName = Auth::user()['full_name'] ?? 'Staff';

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req || !$this->canPerformAction($req, 'reopen')) {
                Database::rollBack();
                Session::setFlash('error', 'This request cannot be reopened (only closed requests with zero dispatch history can be reopened).');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }
            $prevStatus = $req['status'];
            $prevReason = $req['cancellation_reason'] ?: ($req['rejection_reason'] ?: '');
            $audit = $this->appendAuditEvent($req, 'REOPENED', $userName, "Reopened from {$prevStatus}" . ($prevReason ? " (Previous reason: {$prevReason})" : ''));
            $logLine = '[' . date('d M Y, h:i A') . "] Reopened from {$prevStatus} by {$userName}.";

            Database::execute(
                "UPDATE production_stock_requests
                 SET status = 'PENDING',
                     notes = CASE WHEN notes IS NOT NULL AND notes != '' THEN CONCAT(notes, '\n', ?) ELSE ? END,
                     audit_history = ?,
                     updated_at = NOW()
                 WHERE id = ?",
                [$logLine, $logLine, $audit, $reqId]
            );
            Database::execute("UPDATE production_stock_request_items SET status = 'PENDING' WHERE request_id = ?", [$reqId]);
            Database::commit();
            Session::setFlash('success', "Request {$req['request_number']} reopened to PENDING. Earlier history preserved.");
        } catch (Throwable $e) {
            Database::rollBack();
            Session::setFlash('error', 'Failed to reopen request: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
    }

    /**
     * Permanent Delete: only allowed on CANCELLED/REJECTED requests with zero dispatch/stock history.
     */
    public function delete(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('allmodules/stock-requests'));
            return;
        }

        Database::beginTransaction();
        try {
            $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ? FOR UPDATE", [$reqId]);
            if (!$req || !$this->canPerformAction($req, 'delete')) {
                Database::rollBack();
                Session::setFlash('error', 'Permanent deletion is only allowed for closed requests with no stock movement or challan history.');
                Response::redirect(url('allmodules/stock-requests/view/' . $reqId));
                return;
            }
            $reqNumber = $req['request_number'];
            Database::execute("DELETE FROM production_stock_requests WHERE id = ?", [$reqId]);
            Database::commit();
            Session::setFlash('success', "Stock request {$reqNumber} permanently deleted.");
        } catch (Throwable $e) {
            Database::rollBack();
            Session::setFlash('error', 'Failed to delete request: ' . $e->getMessage());
        }
        Response::redirect(url('allmodules/stock-requests'));
    }

    /**
     * Printable Dispatch Challan
     */
    public function challan(string $id): void
    {
        self::ensureSchema();
        $reqId = (int)$id;
        $req = Database::fetchOne("SELECT * FROM production_stock_requests WHERE id = ?", [$reqId]);
        if (!$req || !$this->canPerformAction($req, 'challan')) {
            Response::error(403, 'Challan not available for this stock request.');
            return;
        }
        $items = Database::fetchAll("SELECT * FROM production_stock_request_items WHERE request_id = ? ORDER BY id ASC", [$reqId]);
        Response::view('allmodules.stock_requests.challan', [
            'pageTitle' => 'Challan ' . ($req['challan_number'] ?: $req['request_number']),
            'req'       => $req,
            'items'     => $items,
        ]);
    }

    /**
     * Administrative generic status update
     */
    public function updateStatus(string $id): void
    {
        $reqId = (int)$id;
        $newStatus = strtoupper(trim((string)($_POST['status'] ?? '')));
        $fulfilledPieces = max(0, (int)($_POST['fulfilled_pieces'] ?? 0));
        $notes = trim((string)($_POST['notes'] ?? ''));

        $validStatuses = ['PENDING', 'RECEIVED_BY_SEND_AREA', 'APPROVED', 'IN_PRODUCTION', 'READY_FOR_DISPATCH', 'DISPATCHED', 'FULFILLED', 'REJECTED'];
        if (!in_array($newStatus, $validStatuses, true)) {
            Session::setFlash('error', 'Invalid requisition status.');
            Response::redirect(url('production/stock-requests/view/' . $reqId));
            return;
        }

        Database::execute(
            "UPDATE production_stock_requests 
             SET status = ?, 
                 fulfilled_pieces = CASE WHEN ? > 0 THEN ? ELSE fulfilled_pieces END,
                 notes = CASE WHEN ? != '' THEN CONCAT(COALESCE(notes, ''), '\n', ?) ELSE notes END,
                 updated_at = NOW()
             WHERE id = ?",
            [$newStatus, $fulfilledPieces, $fulfilledPieces, $notes, $notes, $reqId]
        );

        Session::setFlash('success', "Stock requirement status updated to {$newStatus}.");
        Response::redirect(url('production/stock-requests/view/' . $reqId));
    }
}

if (!class_exists('ProductionStockRequestController', false)) {
    class_alias('AllmodulesStockRequestController', 'ProductionStockRequestController');
}
