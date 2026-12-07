<?php

require_once BASE_PATH . '/app/Services/StockService.php';
require_once BASE_PATH . '/app/Models/WarehouseDamage.php';
require_once BASE_PATH . '/app/Models/ProductionUnit.php';
require_once BASE_PATH . '/app/Services/SettingsService.php';
require_once BASE_PATH . '/app/Controllers/AllmodulesBillingController.php';
require_once BASE_PATH . '/app/Controllers/AllmodulesCouponController.php';

class AllmodulesReturnController
{
    public static function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_allmodules_returns_schema_v3_perf'])) {
            $checked = true;
            return;
        }
        $checked = true;

        try {
            AllmodulesBillingController::ensureSchema();
            AllmodulesCouponController::ensureSchema();

            Database::ensureColumn('production_returns', 'exchange_bill_id', 'INT(10) UNSIGNED DEFAULT NULL AFTER `bill_number`');
            Database::ensureColumn('production_returns', 'exchange_bill_number', 'VARCHAR(50) DEFAULT NULL AFTER `exchange_bill_id`');
            Database::ensureColumn('production_returns', 'replacement_total', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `net_amount`');
            Database::ensureColumn('production_returns', 'exchange_credit_applied', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `replacement_total`');
            Database::ensureColumn('production_returns', 'exchange_net_payable', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `exchange_credit_applied`');
            Database::ensureColumn('production_returns', 'store_credit_generated', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `exchange_net_payable`');
            Database::ensureColumn('production_returns', 'store_credit_code', 'VARCHAR(40) DEFAULT NULL AFTER `store_credit_generated`');

            Database::ensureIndex('production_returns', 'idx_prod_returns_exchange_bill', 'exchange_bill_id');
            Database::ensureIndex('production_returns', 'idx_pr_bill_status', 'bill_id, status, id');
            Database::ensureIndex('production_return_items', 'idx_pri_return_action', 'return_id, action_taken');

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['_allmodules_returns_schema_v3_perf'] = true;
            }
        } catch (\Throwable $e) {
            error_log('AllmodulesReturnController::ensureSchema note: ' . $e->getMessage());
        }
    }

    public function index(): void
    {
        self::ensureSchema();
        $search = trim((string)($_GET['search'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $type = trim((string)($_GET['type'] ?? ''));
        $dateFrom = trim((string)($_GET['date_from'] ?? ''));
        $dateTo = trim((string)($_GET['date_to'] ?? ''));

        $where = ['1=1'];
        $params = [];

        // Multi-concern isolation
        if (function_exists('currentConcernId')) {
            $scopedConcernId = currentConcernId();
            if ($scopedConcernId !== null) {
                $where[] = '(pr.concern_id = ? OR pr.concern_id IS NULL)';
                $params[] = $scopedConcernId;
            }
        }

        if ($search !== '') {
            $where[] = '(pr.return_number LIKE ? OR pr.bill_number LIKE ? OR pr.exchange_bill_number LIKE ? OR pr.store_credit_code LIKE ? OR pr.customer_name LIKE ? OR pr.customer_phone LIKE ? OR EXISTS (SELECT 1 FROM production_return_items pri WHERE pri.return_id = pr.id AND (pri.tag_code LIKE ? OR pri.product_name LIKE ?)))';
            $wild = '%' . $search . '%';
            $params = array_merge($params, [$wild, $wild, $wild, $wild, $wild, $wild, $wild, $wild]);
        }

        if ($status !== '') {
            $where[] = 'pr.status = ?';
            $params[] = $status;
        }

        if ($type !== '') {
            $where[] = 'pr.return_type = ?';
            $params[] = $type;
        }

        if ($dateFrom !== '') {
            $where[] = 'DATE(pr.created_at) >= ?';
            $params[] = $dateFrom;
        }

        if ($dateTo !== '') {
            $where[] = 'DATE(pr.created_at) <= ?';
            $params[] = $dateTo;
        }

        $sql = "SELECT pr.*, c_con.name AS concern_name, c_con.code AS concern_code,
                       eb.id AS linked_exchange_bill_id,
                       eb.bill_number AS linked_exchange_bill_number,
                       eb.payment_status AS exchange_payment_status,
                       eb.payment_method AS exchange_payment_method,
                       eb.total_amount AS exchange_bill_total,
                       eb.paid_amount AS exchange_paid_amount,
                       eb.remaining_amount AS exchange_remaining_amount,
                       sc.status AS store_credit_status,
                       sc.redeemed_bill_id AS store_credit_redeemed_bill_id,
                       (SELECT COUNT(*) FROM production_return_items WHERE return_id = pr.id) AS item_count,
                       (SELECT COUNT(*) FROM production_return_items WHERE return_id = pr.id AND action_taken = 'PENDING_INSPECTION') AS pending_triage_count,
                       (SELECT COUNT(*) FROM production_return_items WHERE return_id = pr.id AND action_taken = 'RESTOCKED') AS restocked_count,
                       (SELECT COUNT(*) FROM production_return_items WHERE return_id = pr.id AND action_taken = 'DAMAGED') AS damaged_count
                FROM production_returns pr
                LEFT JOIN concerns c_con ON c_con.id = COALESCE(pr.concern_id, 1)
                LEFT JOIN production_bills eb ON eb.id = pr.exchange_bill_id
                LEFT JOIN pos_coupons sc ON sc.coupon_code = pr.store_credit_code
                WHERE " . implode(' AND ', $where) . "
                ORDER BY pr.id DESC";

        $returns = Database::fetchAll($sql, $params);

        // Stats summary
        $statsWhere = ['1=1'];
        $statsParams = [];
        if (function_exists('currentConcernId')) {
            $scopedConcernId = currentConcernId();
            if ($scopedConcernId !== null) {
                $statsWhere[] = '(concern_id = ? OR concern_id IS NULL)';
                $statsParams[] = $scopedConcernId;
            }
        }
        $statsWhereSql = implode(' AND ', $statsWhere);

        $allStats = Database::fetchOne(
            "SELECT COUNT(*) AS total_returns,
                    COALESCE(SUM(total_returned_qty), 0) AS total_pieces,
                    COALESCE(SUM(net_amount), 0) AS total_amount,
                    COALESCE(SUM(gst_reversal_amount), 0) AS total_gst_reversal
             FROM production_returns
             WHERE {$statsWhereSql}",
            $statsParams
        ) ?: [];

        // Additional triage stats
        $triageStats = Database::fetchOne(
            "SELECT 
                COALESCE(SUM(CASE WHEN pri.action_taken = 'PENDING_INSPECTION' THEN pri.quantity ELSE 0 END), 0) AS pending_pieces,
                COALESCE(SUM(CASE WHEN pri.action_taken = 'RESTOCKED' THEN pri.quantity ELSE 0 END), 0) AS restocked_pieces,
                COALESCE(SUM(CASE WHEN pri.action_taken = 'DAMAGED' THEN pri.quantity ELSE 0 END), 0) AS damaged_pieces
             FROM production_return_items pri
             JOIN production_returns pr ON pri.return_id = pr.id
             WHERE {$statsWhereSql}",
            $statsParams
        ) ?: [];

        $allStats = array_merge($allStats, $triageStats);

        Response::view('allmodules.returns.index', [
            'pageTitle'    => 'Customer Returns & Exchanges | Production Unit',
            'activeModule' => 'production',
            'activeMenu'   => 'prod-returns',
            'breadcrumb'   => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Returns & Exchanges'],
            ],
            'returns'      => $returns,
            'stats'        => $allStats,
            'search'       => $search,
            'status'       => $status,
            'type'         => $type,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
        ]);
    }

    public function create(): void
    {
        self::ensureSchema();
        $activeConcern = function_exists('currentConcern') ? currentConcern() : null;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $prodUnit = null;
        if ($cid !== null) {
            $prodUnit = Database::fetchOne(
                "SELECT * FROM production_units WHERE is_active = 1 AND concern_id = ? ORDER BY id ASC LIMIT 1",
                [$cid]
            );
        }
        if (!$prodUnit) {
            $prodUnit = ProductionUnit::getActiveFacility();
        }
        $canEditPrice = function_exists('hasPermission') ? hasPermission('production_billing', 'price_edit') : true;
        $defaultStaffId = (int)(Auth::id() ?? 0);
        $defaultStaffName = (string)(Auth::user()['full_name'] ?? '');

        Response::view('allmodules.returns.create', [
            'pageTitle'        => 'Record Return & Exchange | Production Unit',
            'activeModule'     => 'production',
            'activeMenu'       => 'prod-returns',
            'breadcrumb'       => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Returns & Exchanges', 'url' => url('allmodules/returns')],
                ['label' => 'Create Return & Exchange'],
            ],
            'activeConcern'    => $activeConcern,
            'prodUnit'         => $prodUnit,
            'canEditPrice'     => $canEditPrice,
            'defaultStaffId'   => $defaultStaffId,
            'defaultStaffName' => $defaultStaffName,
        ]);
    }

    /**
     * Universal Live Scanner & Bill Lookup
     * Handles scanning:
     * 1. Individual piece tracking QR code (e.g., PRD2611-0001, KBD1126101)
     * 2. Variant Barcode / QR code / Variant ID
     * 3. Explicit invoice-number and customer-phone searches
     */
    public function ajaxLookupBill(): void
    {
        try {
            $query = trim((string)($_GET['q'] ?? ''));
            $lookupType = strtolower(trim((string)($_GET['type'] ?? 'scan')));
            if ($lookupType !== 'select' && $query === '') {
                Response::json(['success' => false, 'message' => 'Enter a value to search.']);
                return;
            }

            $concernWhereSql = '';
            $concernParams = [];
            if (function_exists('currentConcernId') && currentConcernId() !== null) {
                $cid = currentConcernId();
                if ($cid === 1) {
                    $concernWhereSql = ' AND (pb.concern_id = ? OR pb.concern_id IS NULL)';
                } else {
                    $concernWhereSql = ' AND pb.concern_id = ?';
                }
                $concernParams[] = $cid;
            }

            $scannedTag = null;
            $scannedSku = null;
            $matchedBillId = null;

            if ($lookupType === 'bill' || $lookupType === 'phone') {
                $where = [];
                $params = [];
                $orderBySql = 'pb.id DESC';
                $orderParams = [];

                if ($lookupType === 'bill') {
                    $cleanBillQ = ltrim(trim($query), '#');
                    if ($cleanBillQ === '') {
                        Response::json(['success' => false, 'message' => 'Enter a valid invoice or bill number.']);
                        return;
                    }
                    if (ctype_digit($cleanBillQ)) {
                        $unpaddedQ = ltrim($cleanBillQ, '0');
                        if ($unpaddedQ === '') {
                            $unpaddedQ = '0';
                        }
                        $where[] = "(REPLACE(UPPER(TRIM(pb.bill_number)), '#', '') LIKE UPPER(?) OR TRIM(LEADING '0' FROM REPLACE(UPPER(TRIM(pb.bill_number)), '#', '')) = ?)";
                        $params[] = '%' . $cleanBillQ . '%';
                        $params[] = $unpaddedQ;
                        $orderBySql = "CASE WHEN REPLACE(UPPER(TRIM(pb.bill_number)), '#', '') = UPPER(?) THEN 0 WHEN TRIM(LEADING '0' FROM REPLACE(UPPER(TRIM(pb.bill_number)), '#', '')) = ? THEN 1 ELSE 2 END ASC, pb.id DESC";
                        $orderParams[] = $cleanBillQ;
                        $orderParams[] = $unpaddedQ;
                    } else {
                        $where[] = "REPLACE(UPPER(TRIM(pb.bill_number)), '#', '') LIKE UPPER(?)";
                        $params[] = '%' . $cleanBillQ . '%';
                        $orderBySql = "CASE WHEN REPLACE(UPPER(TRIM(pb.bill_number)), '#', '') = UPPER(?) THEN 0 ELSE 1 END ASC, pb.id DESC";
                        $orderParams[] = $cleanBillQ;
                    }
                } else {
                    $phoneDigits = preg_replace('/\D+/', '', $query);
                    if (strlen($phoneDigits) < 7) {
                        Response::json(['success' => false, 'message' => 'Enter at least 7 phone digits to search.']);
                        return;
                    }
                    $phoneSuffix = strlen($phoneDigits) > 10 ? substr($phoneDigits, -10) : $phoneDigits;
                    $customerPhone = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(pb.customer_phone, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '')";
                    $companyPhone = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(pb.company_phone, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '')";
                    $where[] = "({$customerPhone} LIKE ? OR {$companyPhone} LIKE ?)";
                    $params[] = '%' . $phoneSuffix;
                    $params[] = '%' . $phoneSuffix;
                }

                $billOptions = Database::fetchAll(
                    "SELECT pb.id, pb.bill_number, pb.bill_date, pb.customer_name, pb.company_name,
                            pb.customer_phone, pb.company_phone, pb.total_amount,
                            (SELECT pr.id FROM production_returns pr
                             WHERE pr.bill_id = pb.id AND pr.status <> 'CANCELLED'
                             ORDER BY pr.id DESC LIMIT 1) AS active_return_id,
                            (SELECT pr.return_number FROM production_returns pr
                             WHERE pr.bill_id = pb.id AND pr.status <> 'CANCELLED'
                             ORDER BY pr.id DESC LIMIT 1) AS active_return_number
                     FROM production_bills pb
                     WHERE " . implode(' AND ', $where) . $concernWhereSql . "
                     ORDER BY {$orderBySql}
                     LIMIT 50",
                    array_merge($params, $concernParams, $orderParams)
                );

                if (!$billOptions) {
                    Response::json(['success' => false, 'message' => 'No invoices found for that search.']);
                    return;
                }

                Response::json([
                    'success' => true,
                    'bill_options' => $billOptions,
                ]);
                return;
            }

            if ($lookupType === 'select') {
                $matchedBillId = (int)($_GET['bill_id'] ?? 0);
                if ($matchedBillId <= 0) {
                    Response::json(['success' => false, 'message' => 'Select a valid invoice.']);
                    return;
                }
            } else {
                $scanNorm = strtoupper(trim($query));
                // 1. Check if the scanned string is an individual piece tag code in production_bill_item_tags (hits idx_pbit_tag_code)
                $tagRow = Database::fetchOne(
                    "SELECT pbit.bill_id, pbit.tag_code, pbit.bill_item_id, pb.bill_number 
                     FROM production_bill_item_tags pbit
                     JOIN production_bills pb ON pbit.bill_id = pb.id
                     WHERE pbit.tag_code = ?{$concernWhereSql}
                     ORDER BY pb.id DESC LIMIT 1",
                    array_merge([$scanNorm], $concernParams)
                );
                if ($tagRow) {
                    $scannedTag = $tagRow['tag_code'];
                    $matchedBillId = (int)$tagRow['bill_id'];
                } else {
                    // Also check if tag was already recorded in previous production_return_items
                    $retTagRow = Database::fetchOne(
                        "SELECT pr.bill_id, pri.tag_code, pb.bill_number
                         FROM production_return_items pri
                         JOIN production_returns pr ON pri.return_id = pr.id
                         JOIN production_bills pb ON pr.bill_id = pb.id
                         WHERE pri.tag_code = ?{$concernWhereSql}
                         ORDER BY pb.id DESC LIMIT 1",
                        array_merge([$scanNorm], $concernParams)
                    );
                    if ($retTagRow) {
                        $scannedTag = $retTagRow['tag_code'];
                        $matchedBillId = (int)$retTagRow['bill_id'];
                    }
                }

                // 2. If not a specific piece tag, check if it matches a product variant QR code or variant code in billed items
                if (!$matchedBillId) {
                    $varRow = Database::fetchOne(
                        "SELECT pbi.bill_id, pv.variant_code
                         FROM production_bill_items pbi
                         JOIN production_bills pb ON pbi.bill_id = pb.id
                         LEFT JOIN product_variants pv ON pbi.variant_id = pv.id
                         WHERE (pv.qr_code = ? OR pv.variant_code = ?){$concernWhereSql}
                         ORDER BY pb.id DESC LIMIT 1",
                        array_merge([$scanNorm, $scanNorm], $concernParams)
                    );
                    if ($varRow) {
                        $matchedBillId = (int)$varRow['bill_id'];
                    }
                }

                // 3. Keep exact and short-number bill scans supported even in scan mode
                if (!$matchedBillId) {
                    $cleanScanBill = ltrim(trim($query), '#');
                    $bill = Database::fetchOne(
                        "SELECT pb.id FROM production_bills pb
                         WHERE pb.bill_number = ?{$concernWhereSql}
                         ORDER BY pb.id DESC LIMIT 1",
                        array_merge([$cleanScanBill], $concernParams)
                    );
                    if (!$bill) {
                        $bill = Database::fetchOne(
                            "SELECT pb.id FROM production_bills pb
                             WHERE REPLACE(UPPER(TRIM(pb.bill_number)), '#', '') = UPPER(?){$concernWhereSql}
                             ORDER BY pb.id DESC LIMIT 1",
                            array_merge([$cleanScanBill], $concernParams)
                        );
                    }
                    if (!$bill && ctype_digit($cleanScanBill)) {
                        $unpaddedScan = ltrim($cleanScanBill, '0') ?: '0';
                        $bill = Database::fetchOne(
                            "SELECT pb.id FROM production_bills pb
                             WHERE (TRIM(LEADING '0' FROM REPLACE(pb.bill_number, '#', '')) = ?
                                    OR pb.bill_number LIKE ?){$concernWhereSql}
                             ORDER BY pb.id DESC LIMIT 1",
                            array_merge([$unpaddedScan, '%-' . $cleanScanBill], $concernParams)
                        );
                    }
                    if ($bill) {
                        $matchedBillId = (int)$bill['id'];
                    }
                }
            }

            if (!$matchedBillId) {
                Response::json([
                    'success' => false, 
                    'message' => 'No production bill or sold piece found matching scan: ' . htmlspecialchars($query)
                ]);
                return;
            }

            $bill = Database::fetchOne(
                "SELECT pb.* FROM production_bills pb WHERE pb.id = ?{$concernWhereSql}",
                array_merge([$matchedBillId], $concernParams)
            );
            if (!$bill) {
                Response::json(['success' => false, 'message' => 'Production bill record could not be loaded.']);
                return;
            }

            $billId = (int)$bill['id'];
            $activeReturn = Database::fetchOne(
                "SELECT id, return_number FROM production_returns
                 WHERE bill_id = ? AND status <> 'CANCELLED'
                 ORDER BY id DESC LIMIT 1",
                [$billId]
            );
            if ($activeReturn) {
                Response::json([
                    'success' => false,
                    'message' => "This invoice already has a return/exchange recorded ({$activeReturn['return_number']}).",
                ]);
                return;
            }

            $billItems = Database::fetchAll(
                "SELECT * FROM production_bill_items WHERE bill_id = ? ORDER BY id",
                [$billId]
            );
            $paidUnitPrices = $this->resolveBillItemPaidPrices($bill, $billItems);

            // Fetch piece tags belonging to this bill from production_bill_item_tags
            // UNION with any tags that were previously returned for this bill in production_return_items
            $tagRows = Database::fetchAll(
                "SELECT bill_item_id, tag_code, 0 as is_returned
                 FROM production_bill_item_tags
                 WHERE bill_id = ?
                 UNION
                 SELECT pri.bill_item_id, pri.tag_code, 1 as is_returned
                 FROM production_return_items pri
                 JOIN production_returns pr ON pr.id = pri.return_id
                 WHERE pr.bill_id = ? AND pri.tag_code IS NOT NULL AND pri.tag_code <> ''",
                [$billId, $billId]
            );

            // Already returned tags for this bill
            $returnedTagRows = Database::fetchAll(
                "SELECT pri.tag_code 
                 FROM production_return_items pri 
                 JOIN production_returns pr ON pr.id = pri.return_id 
                 WHERE pr.bill_id = ? AND pr.status <> 'CANCELLED'",
                [$billId]
            );
            $alreadyReturnedTags = array_fill_keys(array_map('strtoupper', array_column($returnedTagRows, 'tag_code')), true);

            // Already returned quantity per bill_item_id
            $returnedQtyRows = Database::fetchAll(
                "SELECT pri.bill_item_id, SUM(pri.quantity) as total_returned_qty
                 FROM production_return_items pri
                 JOIN production_returns pr ON pr.id = pri.return_id
                 WHERE pr.bill_id = ? AND pr.status <> 'CANCELLED'
                 GROUP BY pri.bill_item_id",
                [$billId]
            );
            $returnedQtyByItem = [];
            foreach ($returnedQtyRows as $rqr) {
                $returnedQtyByItem[(int)$rqr['bill_item_id']] = (int)$rqr['total_returned_qty'];
            }

            // Group tags by item ID, avoiding duplicates
            $seenTags = [];
            $tagsByItem = [];
            foreach ($tagRows as $t) {
                $tagCode = strtoupper(trim((string)$t['tag_code']));
                if (empty($tagCode) || isset($seenTags[$tagCode])) {
                    continue;
                }
                $seenTags[$tagCode] = true;
                $isReturned = isset($alreadyReturnedTags[$tagCode]) || !empty($t['is_returned']);
                $tagsByItem[(int)$t['bill_item_id']][] = [
                    'tag_code'    => $t['tag_code'],
                    'is_returned' => $isReturned,
                ];
            }

            $totalBillPieces = 0;
            $totalReturnedPieces = 0;
            $hasReturnablePieces = false;

            foreach ($billItems as &$bi) {
                $itemId = (int)$bi['id'];
                $bi['paid_unit_price'] = $paidUnitPrices[$itemId] ?? round((float)$bi['unit_price'], 2);
                $biTags = $tagsByItem[$itemId] ?? [];
                $bi['tags'] = $biTags;
                $qty = (int)$bi['quantity'];
                $totalBillPieces += $qty;

                $alreadyReturnedCount = $returnedQtyByItem[$itemId] ?? 0;
                $bi['returned_qty'] = $alreadyReturnedCount;
                $bi['remaining_qty'] = max(0, $qty - $alreadyReturnedCount);
                $totalReturnedPieces += min($qty, $alreadyReturnedCount);

                if (!empty($biTags)) {
                    foreach ($biTags as $t) {
                        if (empty($t['is_returned'])) {
                            $hasReturnablePieces = true;
                            break;
                        }
                    }
                } else {
                    if ($bi['remaining_qty'] > 0) {
                        $hasReturnablePieces = true;
                    }
                }
            }
            unset($bi);

            // Fetch previous returns for this bill
            $prevReturns = Database::fetchAll(
                "SELECT id, return_number, return_type, total_returned_qty, net_amount, status, created_at
                 FROM production_returns
                 WHERE bill_id = ? AND status <> 'CANCELLED'
                 ORDER BY id DESC",
                [$billId]
            );

            Response::json([
                'success'            => true,
                'bill'               => $bill,
                'items'              => $billItems,
                'scanned_tag'        => $scannedTag,
                'scanned_sku'        => $scannedSku,
                'is_fully_returned'  => !$hasReturnablePieces,
                'total_bill_pieces'  => $totalBillPieces,
                'total_returned'     => $totalReturnedPieces,
                'previous_returns'   => $prevReturns,
            ]);
        } catch (Throwable $e) {
            error_log('AllmodulesReturnController::ajaxLookupBill failed: ' . $e->getMessage());
            Response::json([
                'success' => false,
                'message' => 'Unable to look up return invoice right now. Please try again.',
            ], 500);
        }
    }

    /**
     * Store Return & Exchange Record
     * Only 2 Flows:
     * 1. FULL_REFUND (Fully Refunded)
     * 2. PRODUCT_EXCHANGE (Return Product Options)
     * 
     * IMPORTANT: Returned goods are NOT directly added to active inventory here.
     * They are stored in Staging (PENDING_INSPECTION) so warehouse/production staff
     * can inspect them and choose: Add to Stock or Move to Damage Module.
     */
    public function store(): void
    {
        self::ensureSchema();
        $billId = (int)($_POST['bill_id'] ?? 0);
        if ($billId <= 0) {
            Session::setFlash('error', 'Select a valid original production bill.');
            Response::redirect(url('production/returns/create'));
            return;
        }

        // Flow: Fully Refunded (REFUND) vs Return Product Options (EXCHANGE)
        $rawFlow = strtoupper(trim((string)($_POST['return_type'] ?? 'REFUND')));
        $returnType = ($rawFlow === 'EXCHANGE' || $rawFlow === 'PRODUCT_EXCHANGE') ? 'EXCHANGE' : 'REFUND';

        $refundMode = strtoupper(trim((string)($_POST['refund_mode'] ?? 'STORE_CREDIT')));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $exchangeNotes = trim((string)($_POST['exchange_notes'] ?? ''));
        if ($returnType === 'EXCHANGE' && !empty($exchangeNotes)) {
            $notes = trim("[Exchange Requirement]: " . $exchangeNotes . ($notes ? "\n" . $notes : ''));
        }

        // Selected tags and selected non-tagged items
        $selectedTags = $_POST['selected_tags'] ?? [];
        $selectedItemIds = $_POST['selected_items'] ?? [];
        $tagsData = $_POST['tags'] ?? [];
        $itemsData = $_POST['items'] ?? [];
        $exchangeItemsRaw = $_POST['exchange_items'] ?? [];
        $exchangeItems = is_array($exchangeItemsRaw)
            ? array_values(array_filter($exchangeItemsRaw, static fn($it): bool => is_array($it) && !empty($it['tags'])))
            : [];

        if (empty($selectedTags) && empty($selectedItemIds)) {
            Session::setFlash('error', 'Please select at least one garment piece to return.');
            Response::redirect(url('production/returns/create'));
            return;
        }

        if ($returnType === 'EXCHANGE' && empty($exchangeItems) && $exchangeNotes === '') {
            Session::setFlash('error', 'Please scan at least one replacement inventory product or specify exchange notes.');
            Response::redirect(url('production/returns/create'));
            return;
        }

        $selectedTagSet = [];
        if (is_array($selectedTags)) {
            foreach ($selectedTags as $st) {
                $cleanSt = strtoupper(trim((string)$st));
                if ($cleanSt !== '') {
                    $selectedTagSet[$cleanSt] = true;
                }
            }
        }
        if ($returnType === 'EXCHANGE' && !empty($exchangeItems)) {
            foreach ($exchangeItems as $exIt) {
                foreach ((array)($exIt['tags'] ?? []) as $exTag) {
                    $cleanExTag = strtoupper(trim((string)$exTag));
                    if ($cleanExTag !== '' && isset($selectedTagSet[$cleanExTag])) {
                        Session::setFlash('error', "Returned piece tag '{$exTag}' cannot be scanned as its own replacement item.");
                        Response::redirect(url('production/returns/create'));
                        return;
                    }
                }
            }
        }

        Database::beginTransaction();
        try {
            $billSql = "SELECT * FROM production_bills WHERE id = ?";
            $billParams = [$billId];
            if (function_exists('currentConcernId') && currentConcernId() !== null) {
                $billSql .= " AND (concern_id = ? OR concern_id IS NULL)";
                $billParams[] = currentConcernId();
            }
            $bill = Database::fetchOne($billSql . " FOR UPDATE", $billParams);
            if (!$bill) {
                Database::rollBack();
                Session::setFlash('error', 'Original Production Bill not found in the active concern.');
                Response::redirect(url('production/returns/create'));
                return;
            }

            $existingReturn = Database::fetchOne(
                "SELECT id, return_number FROM production_returns
                 WHERE bill_id = ? AND status <> 'CANCELLED'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE",
                [$billId]
            );
            if ($existingReturn) {
                Database::rollBack();
                Session::setFlash('error', "This bill already has a return/exchange record ({$existingReturn['return_number']}).");
                Response::redirect(url('production/returns/view/' . $existingReturn['id']));
                return;
            }

            $returnedTagRows = Database::fetchAll(
                "SELECT pri.tag_code
                 FROM production_return_items pri
                 JOIN production_returns pr ON pr.id = pri.return_id
                 WHERE pr.bill_id = ? AND pr.status <> 'CANCELLED'",
                [$billId]
            );
            $alreadyReturnedTags = array_fill_keys(array_map('strtoupper', array_column($returnedTagRows, 'tag_code')), true);

            $returnedQtyRows = Database::fetchAll(
                "SELECT pri.bill_item_id, SUM(pri.quantity) as total_returned_qty
                 FROM production_return_items pri
                 JOIN production_returns pr ON pr.id = pri.return_id
                 WHERE pr.bill_id = ? AND pr.status <> 'CANCELLED'
                 GROUP BY pri.bill_item_id",
                [$billId]
            );
            $returnedQtyByItem = [];
            foreach ($returnedQtyRows as $rqr) {
                $returnedQtyByItem[(int)$rqr['bill_item_id']] = (int)$rqr['total_returned_qty'];
            }

            $billItemsAll = Database::fetchAll("SELECT * FROM production_bill_items WHERE bill_id = ? ORDER BY id", [$billId]);
            $paidUnitPrices = $this->resolveBillItemPaidPrices($bill, $billItemsAll);

            $totalQty = 0;
            $subtotal = 0.0;
            $gstReversal = 0.0;
            $netAmount = 0.0;
            $itemsToInsert = [];

            // 1. Process strictly selected piece tags
            if (!empty($selectedTags) && is_array($selectedTags)) {
                foreach ($selectedTags as $tagCodeRaw) {
                    $tagCode = trim((string)$tagCodeRaw);
                    if ($tagCode === '') {
                        continue;
                    }

                    $upperTag = strtoupper($tagCode);
                    if (isset($alreadyReturnedTags[$upperTag])) {
                        Database::rollBack();
                        Session::setFlash('error', "Piece tag '{$tagCode}' has already been returned for this bill.");
                        Response::redirect(url('production/returns/create'));
                        return;
                    }

                    $tagInfo = $tagsData[$tagCode] ?? [];
                    $billItemId = (int)($tagInfo['bill_item_id'] ?? 0);

                    if ($billItemId <= 0) {
                        $pbitRow = Database::fetchOne("SELECT bill_item_id FROM production_bill_item_tags WHERE bill_id = ? AND tag_code = ?", [$billId, $tagCode]);
                        if ($pbitRow) {
                            $billItemId = (int)$pbitRow['bill_item_id'];
                        }
                    }

                    $bi = Database::fetchOne("SELECT * FROM production_bill_items WHERE id = ? AND bill_id = ?", [$billItemId, $billId]);
                    if (!$bi) {
                        Database::rollBack();
                        Session::setFlash('error', "Item for tag '{$tagCode}' not found on this bill.");
                        Response::redirect(url('production/returns/create'));
                        return;
                    }

                    $reason = trim((string)($tagInfo['reason'] ?? ($returnType === 'EXCHANGE' ? 'Size/Product Exchange' : 'Customer Return')));

                    // Original POS paid selling price (including GST, after any bill coupon) is already GST-inclusive
                    $unitPrice = (float)($paidUnitPrices[(int)$bi['id']] ?? $bi['unit_price']);
                    $gstPct = (float)$bi['gst_percentage'];
                    $itemTotal = round($unitPrice, 2);
                    if ($gstPct > 0) {
                        $itemTaxable = round($itemTotal / (1 + ($gstPct / 100)), 2);
                        $itemTax = round($itemTotal - $itemTaxable, 2);
                    } else {
                        $itemTaxable = $itemTotal;
                        $itemTax = 0.0;
                    }

                    $totalQty += 1;
                    $subtotal += $itemTaxable;
                    $gstReversal += $itemTax;
                    $netAmount += $itemTotal;

                    // Items start as PENDING_INSPECTION - not directly in stock
                    $itemsToInsert[] = [
                        'bill_item_id'   => (int)$bi['id'],
                        'qc_item_id'     => (int)$bi['qc_item_id'],
                        'variant_id'     => (int)($bi['variant_id'] ?? 0) ?: null,
                        'product_name'   => $bi['product_name'],
                        'sku'            => $bi['sku'],
                        'hsn_code'       => $bi['hsn_code'] ?? '6109',
                        'tag_code'       => $tagCode,
                        'quantity'       => 1,
                        'unit_price'     => $unitPrice,
                        'gst_percentage' => $gstPct,
                        'taxable_amount' => $itemTaxable,
                        'tax_amount'     => $itemTax,
                        'total_amount'   => $itemTotal,
                        'reason'         => $reason,
                        'item_condition' => 'GOOD',
                        'action_taken'   => 'PENDING_INSPECTION',
                    ];
                }
            }

            // 2. Process non-tagged items
            if (!empty($selectedItemIds) && is_array($selectedItemIds)) {
                foreach ($selectedItemIds as $billItemIdRaw) {
                    $billItemId = (int)$billItemIdRaw;
                    if ($billItemId <= 0) {
                        continue;
                    }

                    $bi = Database::fetchOne("SELECT * FROM production_bill_items WHERE id = ? AND bill_id = ?", [$billItemId, $billId]);
                    if (!$bi) {
                        continue;
                    }

                    $itemInfo = $itemsData[$billItemId] ?? [];
                    $alreadyReturned = $returnedQtyByItem[$billItemId] ?? 0;
                    $remainingQty = max(0, (int)$bi['quantity'] - $alreadyReturned);

                    $requestedQty = max(1, (int)($itemInfo['qty'] ?? 1));
                    if ($requestedQty > $remainingQty) {
                        Database::rollBack();
                        Session::setFlash('error', "Return quantity ({$requestedQty}) exceeds remaining returnable quantity ({$remainingQty}) for item '{$bi['product_name']}'.");
                        Response::redirect(url('production/returns/create'));
                        return;
                    }

                    $reason = trim((string)($itemInfo['reason'] ?? ($returnType === 'EXCHANGE' ? 'Size/Product Exchange' : 'Customer Return')));

                    // Original POS paid selling price (including GST, after any bill coupon) is already GST-inclusive
                    $unitPrice = (float)($paidUnitPrices[(int)$bi['id']] ?? $bi['unit_price']);
                    $gstPct = (float)$bi['gst_percentage'];
                    $itemTotal = round($unitPrice * $requestedQty, 2);
                    if ($gstPct > 0) {
                        $itemTaxable = round($itemTotal / (1 + ($gstPct / 100)), 2);
                        $itemTax = round($itemTotal - $itemTaxable, 2);
                    } else {
                        $itemTaxable = $itemTotal;
                        $itemTax = 0.0;
                    }

                    $totalQty += $requestedQty;
                    $subtotal += $itemTaxable;
                    $gstReversal += $itemTax;
                    $netAmount += $itemTotal;

                    $itemsToInsert[] = [
                        'bill_item_id'   => (int)$bi['id'],
                        'qc_item_id'     => (int)$bi['qc_item_id'],
                        'variant_id'     => (int)($bi['variant_id'] ?? 0) ?: null,
                        'product_name'   => $bi['product_name'],
                        'sku'            => $bi['sku'],
                        'hsn_code'       => $bi['hsn_code'] ?? '6109',
                        'tag_code'       => null,
                        'quantity'       => $requestedQty,
                        'unit_price'     => $unitPrice,
                        'gst_percentage' => $gstPct,
                        'taxable_amount' => $itemTaxable,
                        'tax_amount'     => $itemTax,
                        'total_amount'   => $itemTotal,
                        'reason'         => $reason,
                        'item_condition' => 'GOOD',
                        'action_taken'   => 'PENDING_INSPECTION',
                    ];
                }
            }

            if ($totalQty === 0) {
                Database::rollBack();
                Session::setFlash('error', 'No valid items selected for return.');
                Response::redirect(url('production/returns/create'));
                return;
            }

            $subtotal = round($subtotal, 2);
            $gstReversal = round($gstReversal, 2);
            $netAmount = round($netAmount, 2);

            // Generate Return Number: PR-RET-YYYY-XXXX or PR-EXC-YYYY-XXXX
            $count = (int)(Database::fetchOne("SELECT COUNT(*) AS c FROM production_returns")['c'] ?? 0);
            $prefix = ($returnType === 'EXCHANGE') ? 'PR-EXC-' : 'PR-RET-';
            $returnNumber = $prefix . date('Y') . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
            while (Database::fetchOne("SELECT id FROM production_returns WHERE return_number = ?", [$returnNumber])) {
                $count++;
                $returnNumber = $prefix . date('Y') . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
            }

            $initialRefundMode = ($returnType === 'EXCHANGE') ? 'NONE' : $refundMode;
            $billConcernId = (int)($bill['concern_id'] ?? 1);
            $billCustomerName = $bill['customer_name'] ?: ($bill['company_name'] ?? 'B2B Client');
            $billCustomerPhone = $bill['customer_phone'] ?: ($bill['company_phone'] ?? '');

            Database::execute(
                "INSERT INTO production_returns 
                 (return_number, bill_id, bill_number, production_unit_id, concern_id, customer_name, customer_phone, return_type, disposition,
                  total_returned_qty, subtotal, gst_reversal_amount, net_amount, status, refund_mode, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PENDING_INSPECTION', ?, ?, ?, ?, 'PENDING_INSPECTION', ?, ?, ?)",
                [
                    $returnNumber,
                    $billId,
                    $bill['bill_number'],
                    $bill['production_unit_id'] ?? null,
                    $billConcernId,
                    $billCustomerName,
                    $billCustomerPhone,
                    $returnType,
                    $totalQty,
                    $subtotal,
                    $gstReversal,
                    $netAmount,
                    $initialRefundMode,
                    $notes,
                    (int)(Auth::id() ?? 0) ?: null,
                ]
            );
            $returnId = (int)Database::lastInsertId();

            foreach ($itemsToInsert as $ins) {
                Database::execute(
                    "INSERT INTO production_return_items
                     (return_id, bill_item_id, qc_item_id, variant_id, product_name, sku, hsn_code, tag_code,
                      quantity, unit_price, gst_percentage, taxable_amount, tax_amount, total_amount,
                      reason, item_condition, action_taken)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $returnId, $ins['bill_item_id'], $ins['qc_item_id'], $ins['variant_id'],
                        $ins['product_name'], $ins['sku'], $ins['hsn_code'], $ins['tag_code'],
                        $ins['quantity'], $ins['unit_price'], $ins['gst_percentage'],
                        $ins['taxable_amount'], $ins['tax_amount'], $ins['total_amount'],
                        $ins['reason'], $ins['item_condition'], $ins['action_taken'],
                    ]
                );
            }

            $exchangeBillResult = null;
            $storeCreditCode = null;
            if ($returnType === 'EXCHANGE' && !empty($exchangeItems)) {
                $exchangeBillDate = trim((string)($_POST['exchange_bill_date'] ?? date('Y-m-d')));
                $exchangeNotesText = trim((string)($_POST['exchange_bill_notes'] ?? ''));
                if ($exchangeNotesText === '') {
                    $exchangeNotesText = "Exchange for Return #{$returnNumber} (Original Bill: {$bill['bill_number']})";
                }

                $exchangeInput = [
                    'buyer_type'             => $bill['buyer_type'] ?? 'CUSTOMER',
                    'company_name'           => $bill['company_name'] ?? '',
                    'company_address'        => $bill['company_address'] ?? '',
                    'company_phone'          => $bill['company_phone'] ?? '',
                    'company_email'          => $bill['company_email'] ?? '',
                    'company_gstin'          => $bill['company_gstin'] ?? '',
                    'customer_name'          => $bill['customer_name'] ?? '',
                    'customer_phone'         => $bill['customer_phone'] ?? '',
                    'customer_address'       => $bill['customer_address'] ?? '',
                    'customer_city'          => $bill['customer_city'] ?? '',
                    'customer_state'         => $bill['customer_state'] ?? '',
                    'customer_gstin'         => $bill['customer_gstin'] ?? '',
                    'destination_concern_id' => $bill['destination_concern_id'] ?? null,
                    'production_unit_id'     => (int)($bill['production_unit_id'] ?? ($_POST['exchange_production_unit_id'] ?? 0)),
                    'bill_date'              => $exchangeBillDate,
                    'payment_method'         => $_POST['exchange_payment_method'] ?? 'CASH',
                    'payment_status'         => $_POST['exchange_payment_status'] ?? 'PAID',
                    'paid_amount'            => $_POST['exchange_paid_amount'] ?? '0',
                    'cash_amount'            => $_POST['exchange_cash_amount'] ?? '0',
                    'upi_amount'             => $_POST['exchange_upi_amount'] ?? '0',
                    'upi_reference'          => $_POST['exchange_upi_reference'] ?? '',
                    'cash_given'             => $_POST['exchange_cash_given'] ?? '',
                    'change_returned'        => $_POST['exchange_change_returned'] ?? '',
                    'notes'                  => $exchangeNotesText,
                    'staff_id'               => $_POST['exchange_staff_id'] ?? (Auth::id() ?? 0),
                    'staff_name'             => $_POST['exchange_staff_name'] ?? '',
                    'is_direct_bill'         => (int)($bill['is_direct_bill'] ?? 0),
                    'items'                  => $exchangeItems,
                ];
                $exchangeFiles = [
                    'upi_payment_screenshot' => $_FILES['exchange_upi_payment_screenshot'] ?? null,
                ];
                $exchangeMeta = [
                    'is_exchange_bill'     => 1,
                    'source_return_id'     => $returnId,
                    'source_return_number' => $returnNumber,
                    'return_credit_total'  => $netAmount,
                    'concern_id'           => $billConcernId,
                ];

                $billingController = new AllmodulesBillingController();
                $exchangeBillResult = $billingController->createExchangeBillFromInput($exchangeInput, $exchangeMeta, $exchangeFiles);

                $exchangeBillId = (int)$exchangeBillResult['bill_id'];
                $exchangeBillNumber = (string)$exchangeBillResult['bill_number'];
                $replacementTotal = (float)$exchangeBillResult['replacement_total'];
                $exchangeCreditApplied = (float)$exchangeBillResult['exchange_credit_applied'];
                $exchangeNetPayable = (float)$exchangeBillResult['exchange_net_payable'];
                $storeCreditGenerated = (float)$exchangeBillResult['store_credit_generated'];
                $finalRefundMode = 'NONE';

                // Scenario C: Lower-value replacement -> Generate traceable customer store credit (no automatic cash refund)
                if ($storeCreditGenerated > 0) {
                    $finalRefundMode = 'STORE_CREDIT';
                    $storeCreditCode = 'SC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                    while (Database::fetchOne("SELECT id FROM pos_coupons WHERE coupon_code = ?", [$storeCreditCode])) {
                        $storeCreditCode = 'SC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                    }
                    Database::execute(
                        "INSERT INTO pos_coupons
                         (concern_id, coupon_code, title, issued_bill_id, source_return_id, customer_phone, customer_name,
                          discount_type, discount_value, min_redemption_amount, show_near_amount, max_uses, used_count, status, expires_at, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 'FIXED', ?, 0.00, 0.00, 1, 0, 'ACTIVE', NULL, ?)",
                        [
                            $billConcernId ?: null,
                            $storeCreditCode,
                            "Exchange Store Credit ({$returnNumber})",
                            $exchangeBillId,
                            $returnId,
                            $billCustomerPhone !== '' ? $billCustomerPhone : null,
                            $billCustomerName !== '' ? $billCustomerName : null,
                            $storeCreditGenerated,
                            (int)(Auth::id() ?? 0) ?: null,
                        ]
                    );
                }

                Database::execute(
                    "UPDATE production_returns
                     SET exchange_bill_id = ?, exchange_bill_number = ?, replacement_total = ?,
                         exchange_credit_applied = ?, exchange_net_payable = ?,
                         store_credit_generated = ?, store_credit_code = ?, refund_mode = ?
                     WHERE id = ?",
                    [
                        $exchangeBillId,
                        $exchangeBillNumber,
                        $replacementTotal,
                        $exchangeCreditApplied,
                        $exchangeNetPayable,
                        $storeCreditGenerated,
                        $storeCreditCode,
                        $finalRefundMode,
                        $returnId,
                    ]
                );
            }

            // NOTE: We DO NOT delete from production_bill_item_tags and DO NOT add to stock here!
            // Returned items are held in Staging until the warehouse manager inspects them and decides Add to Stock vs Damage.
            // Replacement items are billed and deducted from stock via AllmodulesBillingController::createExchangeBillFromInput().

            Database::commit();
            $flowLabel = ($returnType === 'EXCHANGE') ? 'Product Exchange' : 'Fully Refunded Return';
            $extraMsg = '';
            if ($exchangeBillResult) {
                $extraMsg = " Exchange POS Bill #{$exchangeBillResult['bill_number']} created.";
                if (!empty($storeCreditCode)) {
                    $extraMsg .= " Customer Store Credit #{$storeCreditCode} (" . formatCurrency((float)$exchangeBillResult['store_credit_generated']) . ") issued.";
                }
            }
            Session::setFlash('success', "{$flowLabel} #{$returnNumber} recorded successfully! {$totalQty} returned piece(s) held in Return Staging.{$extraMsg}");
            Response::redirect(url('production/returns/view/' . $returnId));
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('ProductionReturnController::store failed: ' . $e->getMessage());
            Session::setFlash('error', 'Error processing return: ' . $e->getMessage());
            Response::redirect(url('production/returns/create'));
        }
    }

    /**
     * Triage Single Return Item:
     * - Decision: 'ADD_TO_STOCK' -> Restocks into active inventory, releases tag code
     * - Decision: 'DAMAGE_MODULE' -> Logs case in warehouse_damages and quarantines stock
     */
    public function triageItem(): void
    {
        $returnId = (int)($_POST['return_id'] ?? 0);
        $itemId = (int)($_POST['item_id'] ?? 0);
        $decision = strtoupper(trim((string)($_POST['decision'] ?? '')));
        $damageReason = trim((string)($_POST['damage_reason'] ?? ''));
        $defectNotes = trim((string)($_POST['defect_notes'] ?? ''));

        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' || (!empty($_GET['ajax']));

        $return = Database::fetchOne("SELECT * FROM production_returns WHERE id = ?", [$returnId]);
        if (!$return) {
            $msg = 'Return record not found.';
            if ($isAjax) { Response::json(['success' => false, 'message' => $msg]); return; }
            Session::setFlash('error', $msg);
            Response::redirect(url('production/returns'));
            return;
        }

        $item = Database::fetchOne("SELECT * FROM production_return_items WHERE id = ? AND return_id = ?", [$itemId, $returnId]);
        if (!$item) {
            $msg = 'Return item record not found.';
            if ($isAjax) { Response::json(['success' => false, 'message' => $msg]); return; }
            Session::setFlash('error', $msg);
            Response::redirect(url('production/returns/view/' . $returnId));
            return;
        }

        if ($item['action_taken'] !== 'PENDING_INSPECTION') {
            $msg = 'This piece has already been triaged (' . $item['action_taken'] . ').';
            if ($isAjax) { Response::json(['success' => false, 'message' => $msg]); return; }
            Session::setFlash('warning', $msg);
            Response::redirect(url('production/returns/view/' . $returnId));
            return;
        }

        Database::beginTransaction();
        try {
            $variantId = (int)($item['variant_id'] ?? 0);
            $prodUnitId = (int)($return['production_unit_id'] ?? 0);
            if ($prodUnitId <= 0 && $return['bill_id']) {
                $pb = Database::fetchOne("SELECT production_unit_id FROM production_bills WHERE id = ?", [$return['bill_id']]);
                $prodUnitId = (int)($pb['production_unit_id'] ?? 1);
            }
            if ($prodUnitId <= 0) {
                $prodUnitId = 1;
            }

            if ($decision === 'ADD_TO_STOCK') {
                // 1. Release piece tag so it can be scanned and billed again
                if (!empty($item['tag_code']) && $return['bill_id']) {
                    Database::execute(
                        "DELETE FROM production_bill_item_tags WHERE bill_id = ? AND tag_code = ?",
                        [$return['bill_id'], $item['tag_code']]
                    );
                }

                // 2. Add back to AVAILABLE stock via Central StockService (restoring billed lot when tracked)
                if ($variantId > 0) {
                    try {
                        $returnLotMeta = $this->resolveReturnLotMeta($item, (int)($return['bill_id'] ?? 0), $variantId);
                        StockService::increase(
                            $variantId,
                            'PRODUCTION_UNIT',
                            $prodUnitId,
                            'AVAILABLE',
                            (float)$item['quantity'],
                            'PRODUCTION_RETURN',
                            'production_returns',
                            $returnId,
                            (int)(Auth::id() ?? 0) ?: null,
                            "Returned garment added to stock from Return #{$return['return_number']}" . (!empty($item['tag_code']) ? " (Tag: {$item['tag_code']})" : ""),
                            $returnLotMeta
                        );
                    } catch (Throwable $se) {
                        error_log("StockService::increase failed in return triage: " . $se->getMessage());
                    }
                }

                Database::execute(
                    "UPDATE production_return_items 
                     SET action_taken = 'RESTOCKED', item_condition = 'GOOD', triaged_at = NOW(), triaged_by = ?
                     WHERE id = ?",
                    [(int)(Auth::id() ?? 0) ?: null, $itemId]
                );

                $msg = "Garment '{$item['product_name']}' successfully verified and added to active stock!";

            } elseif ($decision === 'DAMAGE_MODULE') {
                // 1. Get warehouse for damage routing
                $whId = function_exists('currentWarehouseId') ? (currentWarehouseId() ?: 1) : 1;
                if ($whId <= 0) {
                    $wh = Database::fetchOne("SELECT id FROM warehouses LIMIT 1");
                    $whId = (int)($wh['id'] ?? 1);
                }

                $reason = $damageReason !== '' ? $damageReason : 'Customer Return Defect';
                $notes = $defectNotes !== '' ? $defectNotes : ("Defective return from Return #{$return['return_number']}" . (!empty($item['tag_code']) ? " (Tag: {$item['tag_code']})" : ""));

                // 2. Create damage record in warehouse_damages
                $damageId = WarehouseDamage::create([
                    'warehouse_id'       => $whId,
                    'variant_id'         => $variantId > 0 ? $variantId : 1,
                    'tag_code'           => !empty($item['tag_code']) ? $item['tag_code'] : null,
                    'source_type'        => 'CUSTOMER_RETURN',
                    'reference_id'       => $returnId,
                    'quantity'           => (int)$item['quantity'],
                    'cost_per_unit'      => (float)$item['unit_price'],
                    'total_loss'         => (float)$item['total_amount'],
                    'damage_reason'      => $reason,
                    'defect_notes'       => $notes,
                    'status'             => 'LOGGED',
                    'reported_by'        => (int)(Auth::id() ?? 1),
                    'production_unit_id' => $prodUnitId,
                ]);

                // 3. Track in DAMAGED stock state
                if ($variantId > 0) {
                    try {
                        StockService::increase(
                            $variantId,
                            'PRODUCTION_UNIT',
                            $prodUnitId,
                            'DAMAGED',
                            (float)$item['quantity'],
                            'PRODUCTION_RETURN',
                            'production_returns',
                            $returnId,
                            (int)(Auth::id() ?? 0) ?: null,
                            "Customer return quarantined to Damage Module (Case #{$damageId})"
                        );
                    } catch (Throwable $se) {
                        error_log("StockService::increase DAMAGED in return triage: " . $se->getMessage());
                    }
                }

                Database::execute(
                    "UPDATE production_return_items 
                     SET action_taken = 'DAMAGED', item_condition = 'DAMAGED', damage_id = ?, triaged_at = NOW(), triaged_by = ?
                     WHERE id = ?",
                    [$damageId, (int)(Auth::id() ?? 0) ?: null, $itemId]
                );

                $msg = "Garment '{$item['product_name']}' routed to Damage Module (Case #{$damageId})!";
            } else {
                throw new InvalidArgumentException("Invalid triage decision: '{$decision}'");
            }

            // Check if all items in this return are triaged
            $remaining = (int)(Database::fetchOne(
                "SELECT COUNT(*) AS c FROM production_return_items WHERE return_id = ? AND action_taken = 'PENDING_INSPECTION'",
                [$returnId]
            )['c'] ?? 0);

            if ($remaining === 0) {
                $hasRestocked = Database::fetchOne("SELECT id FROM production_return_items WHERE return_id = ? AND action_taken = 'RESTOCKED' LIMIT 1", [$returnId]);
                $hasDamaged = Database::fetchOne("SELECT id FROM production_return_items WHERE return_id = ? AND action_taken = 'DAMAGED' LIMIT 1", [$returnId]);
                $finalDisp = ($hasRestocked && $hasDamaged) ? 'MIXED' : ($hasDamaged ? 'SCRAP_DAMAGE' : 'RESTOCK_INVENTORY');

                Database::execute(
                    "UPDATE production_returns SET status = 'COMPLETED', disposition = ?, updated_at = NOW() WHERE id = ?",
                    [$finalDisp, $returnId]
                );
            }

            Database::commit();

            if ($isAjax) {
                Response::json([
                    'success'   => true, 
                    'message'   => $msg, 
                    'remaining' => $remaining,
                    'decision'  => $decision,
                    'damage_id' => $damageId ?? null
                ]);
                return;
            }

            Session::setFlash('success', $msg);
            Response::redirect(url('production/returns/view/' . $returnId));
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('ProductionReturnController::triageItem failed: ' . $e->getMessage());
            $errMsg = 'Error triaging item: ' . $e->getMessage();
            if ($isAjax) { Response::json(['success' => false, 'message' => $errMsg]); return; }
            Session::setFlash('error', $errMsg);
            Response::redirect(url('production/returns/view/' . $returnId));
        }
    }

    /**
     * Bulk Triage:
     * Restock All Pending or Move All Pending to Damage
     */
    public function bulkTriage(): void
    {
        $returnId = (int)($_POST['return_id'] ?? 0);
        $decision = strtoupper(trim((string)($_POST['decision'] ?? 'ADD_TO_STOCK')));
        $damageReason = trim((string)($_POST['damage_reason'] ?? 'Bulk Customer Return Defect'));
        $defectNotes = trim((string)($_POST['defect_notes'] ?? ''));

        $return = Database::fetchOne("SELECT * FROM production_returns WHERE id = ?", [$returnId]);
        if (!$return) {
            Session::setFlash('error', 'Return record not found.');
            Response::redirect(url('production/returns'));
            return;
        }

        $pendingItems = Database::fetchAll(
            "SELECT * FROM production_return_items WHERE return_id = ? AND action_taken = 'PENDING_INSPECTION'",
            [$returnId]
        );

        if (empty($pendingItems)) {
            Session::setFlash('info', 'No pending items found in staging for this return.');
            Response::redirect(url('production/returns/view/' . $returnId));
            return;
        }

        Database::beginTransaction();
        try {
            $prodUnitId = (int)($return['production_unit_id'] ?? 0);
            if ($prodUnitId <= 0 && $return['bill_id']) {
                $pb = Database::fetchOne("SELECT production_unit_id FROM production_bills WHERE id = ?", [$return['bill_id']]);
                $prodUnitId = (int)($pb['production_unit_id'] ?? 1);
            }
            if ($prodUnitId <= 0) {
                $prodUnitId = 1;
            }

            $count = 0;
            foreach ($pendingItems as $item) {
                $variantId = (int)($item['variant_id'] ?? 0);
                $itemId = (int)$item['id'];

                if ($decision === 'ADD_TO_STOCK') {
                    if (!empty($item['tag_code']) && $return['bill_id']) {
                        Database::execute(
                            "DELETE FROM production_bill_item_tags WHERE bill_id = ? AND tag_code = ?",
                            [$return['bill_id'], $item['tag_code']]
                        );
                    }
                    if ($variantId > 0) {
                        try {
                            $returnLotMeta = $this->resolveReturnLotMeta($item, (int)($return['bill_id'] ?? 0), $variantId);
                            StockService::increase(
                                $variantId,
                                'PRODUCTION_UNIT',
                                $prodUnitId,
                                'AVAILABLE',
                                (float)$item['quantity'],
                                'PRODUCTION_RETURN',
                                'production_returns',
                                $returnId,
                                (int)(Auth::id() ?? 0) ?: null,
                                "Bulk restocked from Return #{$return['return_number']}",
                                $returnLotMeta
                            );
                        } catch (Throwable $e) {}
                    }
                    Database::execute(
                        "UPDATE production_return_items 
                         SET action_taken = 'RESTOCKED', item_condition = 'GOOD', triaged_at = NOW(), triaged_by = ?
                         WHERE id = ?",
                        [(int)(Auth::id() ?? 0) ?: null, $itemId]
                    );
                } else {
                    $whId = function_exists('currentWarehouseId') ? (currentWarehouseId() ?: 1) : 1;
                    $damageId = WarehouseDamage::create([
                        'warehouse_id'       => $whId,
                        'variant_id'         => $variantId > 0 ? $variantId : 1,
                        'tag_code'           => !empty($item['tag_code']) ? $item['tag_code'] : null,
                        'source_type'        => 'CUSTOMER_RETURN',
                        'reference_id'       => $returnId,
                        'quantity'           => (int)$item['quantity'],
                        'cost_per_unit'      => (float)$item['unit_price'],
                        'total_loss'         => (float)$item['total_amount'],
                        'damage_reason'      => $damageReason,
                        'defect_notes'       => $defectNotes ?: "Bulk return inspection damage",
                        'status'             => 'LOGGED',
                        'reported_by'        => (int)(Auth::id() ?? 1),
                        'production_unit_id' => $prodUnitId,
                    ]);
                    if ($variantId > 0) {
                        try {
                            StockService::increase(
                                $variantId,
                                'PRODUCTION_UNIT',
                                $prodUnitId,
                                'DAMAGED',
                                (float)$item['quantity'],
                                'PRODUCTION_RETURN',
                                'production_returns',
                                $returnId,
                                (int)(Auth::id() ?? 0) ?: null,
                                "Customer return bulk quarantined to Damage Module"
                            );
                        } catch (Throwable $e) {}
                    }
                    Database::execute(
                        "UPDATE production_return_items 
                         SET action_taken = 'DAMAGED', item_condition = 'DAMAGED', damage_id = ?, triaged_at = NOW(), triaged_by = ?
                         WHERE id = ?",
                        [$damageId, (int)(Auth::id() ?? 0) ?: null, $itemId]
                    );
                }
                $count++;
            }

            // Finalize status
            $finalDisp = ($decision === 'ADD_TO_STOCK') ? 'RESTOCK_INVENTORY' : 'SCRAP_DAMAGE';
            Database::execute(
                "UPDATE production_returns SET status = 'COMPLETED', disposition = ?, updated_at = NOW() WHERE id = ?",
                [$finalDisp, $returnId]
            );

            Database::commit();
            $actionLabel = ($decision === 'ADD_TO_STOCK') ? 'added to stock' : 'routed to Damage Module';
            Session::setFlash('success', "All {$count} pending piece(s) successfully {$actionLabel}!");
            Response::redirect(url('production/returns/view/' . $returnId));
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('ProductionReturnController::bulkTriage failed: ' . $e->getMessage());
            Session::setFlash('error', 'Error in bulk triage: ' . $e->getMessage());
            Response::redirect(url('production/returns/view/' . $returnId));
        }
    }

    public function view(string $id): void
    {
        self::ensureSchema();
        $returnId = (int)$id;
        $return = Database::fetchOne("SELECT * FROM production_returns WHERE id = ?", [$returnId]);
        if (!$return) {
            Session::setFlash('error', 'Return / Credit Note record not found.');
            Response::redirect(url('production/returns'));
            return;
        }

        $items = Database::fetchAll("SELECT * FROM production_return_items WHERE return_id = ? ORDER BY id", [$returnId]);
        $bill = $return['bill_id'] ? Database::fetchOne("SELECT * FROM production_bills WHERE id = ?", [$return['bill_id']]) : null;
        $billingCtrl = new AllmodulesBillingController();
        $exchangeBill = !empty($return['exchange_bill_id']) ? $billingCtrl->loadBill((int)$return['exchange_bill_id']) : null;
        $exchangeBillItems = $exchangeBill ? $billingCtrl->loadBillItems((int)$exchangeBill['id']) : [];
        $storeCreditCoupon = !empty($return['store_credit_code'])
            ? Database::fetchOne("SELECT * FROM pos_coupons WHERE coupon_code = ? LIMIT 1", [$return['store_credit_code']])
            : null;

        $pendingCount = 0;
        $restockedCount = 0;
        $damagedCount = 0;
        foreach ($items as $it) {
            if ($it['action_taken'] === 'PENDING_INSPECTION') {
                $pendingCount += (int)$it['quantity'];
            } elseif ($it['action_taken'] === 'RESTOCKED') {
                $restockedCount += (int)$it['quantity'];
            } elseif ($it['action_taken'] === 'DAMAGED') {
                $damagedCount += (int)$it['quantity'];
            }
        }

        Response::view('allmodules.returns.view', [
            'pageTitle'         => 'Return ' . $return['return_number'],
            'activeModule'      => 'production',
            'activeMenu'        => 'prod-returns',
            'breadcrumb'        => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Returns & Exchanges', 'url' => url('allmodules/returns')],
                ['label' => $return['return_number']],
            ],
            'return'            => $return,
            'items'             => $items,
            'bill'              => $bill,
            'exchangeBill'      => $exchangeBill,
            'exchangeBillItems' => $exchangeBillItems,
            'storeCreditCoupon' => $storeCreditCoupon,
            'pendingCount'      => $pendingCount,
            'restockedCount'    => $restockedCount,
            'damagedCount'      => $damagedCount,
        ]);
    }

    public function print(string $id): void
    {
        self::ensureSchema();
        $returnId = (int)$id;
        $return = Database::fetchOne("SELECT * FROM production_returns WHERE id = ?", [$returnId]);
        if (!$return) {
            Session::setFlash('error', 'Return / Credit Note not found.');
            Response::redirect(url('production/returns'));
            return;
        }

        $items = Database::fetchAll("SELECT * FROM production_return_items WHERE return_id = ? ORDER BY id", [$returnId]);
        $bill = $return['bill_id'] ? Database::fetchOne("SELECT * FROM production_bills WHERE id = ?", [$return['bill_id']]) : null;
        $billingCtrl = new AllmodulesBillingController();
        $exchangeBill = !empty($return['exchange_bill_id']) ? $billingCtrl->loadBill((int)$return['exchange_bill_id']) : null;
        $exchangeBillItems = $exchangeBill ? $billingCtrl->loadBillItems((int)$exchangeBill['id']) : [];
        $storeCreditCoupon = !empty($return['store_credit_code'])
            ? Database::fetchOne("SELECT * FROM pos_coupons WHERE coupon_code = ? LIMIT 1", [$return['store_credit_code']])
            : null;

        Response::viewOnly('allmodules.returns.print', [
            'return'            => $return,
            'items'             => $items,
            'bill'              => $bill,
            'exchangeBill'      => $exchangeBill,
            'exchangeBillItems' => $exchangeBillItems,
            'storeCreditCoupon' => $storeCreditCoupon,
            'sellerCompany'     => SettingsService::getGroup('company'),
            'prodUnit'          => ProductionUnit::getActiveFacility($return['production_unit_id'] ?? null),
        ]);
    }

    /**
     * Render linked Exchange POS Receipt HTML for the Returns & Exchanges list modal.
     */
    public function posReceipt(string $id): void
    {
        self::ensureSchema();
        $returnId = (int)$id;
        $return = Database::fetchOne("SELECT * FROM production_returns WHERE id = ?", [$returnId]);
        if (!$return) {
            Response::jsonError('Return record not found.', 404);
            return;
        }
        if (function_exists('currentConcernId') && currentConcernId() !== null) {
            $cid = (int)currentConcernId();
            if (!empty($return['concern_id']) && (int)$return['concern_id'] !== $cid && !($cid === 1 && $return['concern_id'] === null)) {
                Response::jsonError('Access denied for this concern.', 403);
                return;
            }
        }
        $exchangeBillId = (int)($return['exchange_bill_id'] ?? 0);
        if ($exchangeBillId <= 0) {
            Response::jsonError('No POS billing invoice is linked to this return record.', 404);
            return;
        }

        $billingCtrl = new AllmodulesBillingController();
        $bill = $billingCtrl->loadBill($exchangeBillId);
        if (!$bill) {
            Response::jsonError('Linked exchange POS bill not found.', 404);
            return;
        }
        $billItems = $billingCtrl->loadBillItems($exchangeBillId);
        $sellerCompany = SettingsService::getGroup('company');
        $prodUnit = ProductionUnit::getActiveFacility($bill['production_unit_id'] ?? null);

        ob_start();
        include BASE_PATH . '/views/allmodules/billing/_pos_receipt_body.php';
        $receiptHtml = ob_get_clean();

        Response::json([
            'success'     => true,
            'bill_id'     => (int)$bill['id'],
            'bill_number' => (string)$bill['bill_number'],
            'print_url'   => url('production/billing/print/' . (int)$bill['id']),
            'view_url'    => url('production/billing/view/' . (int)$bill['id']),
            'html'        => $receiptHtml,
        ]);
    }

    /**
     * Resolve exact billed lot metadata for restoring returned garments to their original lot/month.
     */
    private function resolveReturnLotMeta(array $returnItem, int $billId, int $variantId): ?array
    {
        try {
            if (class_exists('StockService') && method_exists('StockService', 'ensureLotSchema')) {
                StockService::ensureLotSchema();
            }
            $billItemId = (int)($returnItem['bill_item_id'] ?? 0);
            $lot = null;
            if ($billItemId > 0) {
                $lot = Database::fetchOne(
                    "SELECT qr_generation_id, purchased_date, expiry_date, lot_key
                     FROM production_bill_item_lots
                     WHERE bill_item_id = ?
                     ORDER BY id ASC LIMIT 1",
                    [$billItemId]
                );
                if (!$lot) {
                    $lot = Database::fetchOne(
                        "SELECT qr_generation_id, purchased_date, expiry_date
                         FROM production_bill_items
                         WHERE id = ?",
                        [$billItemId]
                    );
                }
            }
            if (!$lot && $billId > 0 && $variantId > 0) {
                $lot = Database::fetchOne(
                    "SELECT qr_generation_id, purchased_date, expiry_date, lot_key
                     FROM production_bill_item_lots
                     WHERE bill_id = ? AND variant_id = ?
                     ORDER BY id ASC LIMIT 1",
                    [$billId, $variantId]
                );
            }
            if ($lot && (!empty($lot['qr_generation_id']) || !empty($lot['purchased_date']) || !empty($lot['expiry_date']))) {
                return [
                    'qr_generation_id' => !empty($lot['qr_generation_id']) ? (int)$lot['qr_generation_id'] : null,
                    'purchased_date'   => $lot['purchased_date'] ?? null,
                    'expiry_date'      => $lot['expiry_date'] ?? null,
                    'legacy'           => (($lot['lot_key'] ?? '') === 'LEGACY'),
                ];
            }
        } catch (\Throwable $e) {
            error_log('resolveReturnLotMeta note: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Resolve effective per-piece paid price (GST-inclusive) for each bill item after any coupon discount.
     */
    private function resolveBillItemPaidPrices(array $bill, array $billItems): array
    {
        $result = [];
        $couponDiscount = max(0.0, (float)($bill['coupon_discount_amount'] ?? 0));
        $couponMode = strtoupper(trim((string)($bill['coupon_apply_mode'] ?? 'DIRECT')));

        $eligibleTotal = 0.0;
        foreach ($billItems as $bi) {
            $id = (int)$bi['id'];
            $qty = max(1, (int)($bi['quantity'] ?? 1));
            $unitPrice = max(0.0, (float)($bi['unit_price'] ?? 0));
            $lineTotal = max(0.0, (float)($bi['total_amount'] ?? ($unitPrice * $qty)));
            // Use tax-inclusive paid price per unit (so EXCLUDED-tax bills include paid GST in refunds/exchanges)
            $effectiveUnitPaid = ($lineTotal > 0 && abs($lineTotal - ($unitPrice * $qty)) > 0.01)
                ? round($lineTotal / $qty, 2)
                : round($unitPrice, 2);
            $result[$id] = $effectiveUnitPaid;

            $isEligible = ($couponMode === 'PRODUCT_BUY') ? !empty($bi['is_coupon_product']) : true;
            if ($isEligible && $lineTotal > 0) {
                $eligibleTotal += $lineTotal;
            }
        }

        if ($couponDiscount <= 0 || $eligibleTotal <= 0) {
            return $result;
        }

        $discountRatio = min(1.0, $couponDiscount / $eligibleTotal);
        foreach ($billItems as $bi) {
            $id = (int)$bi['id'];
            $isEligible = ($couponMode === 'PRODUCT_BUY') ? !empty($bi['is_coupon_product']) : true;
            if (!$isEligible) {
                continue;
            }
            $basePaid = (float)($result[$id] ?? 0.0);
            $result[$id] = round(max(0.0, $basePaid * (1.0 - $discountRatio)), 2);
        }

        return $result;
    }
}

if (!class_exists('ProductionReturnController', false)) {
    class_alias('AllmodulesReturnController', 'ProductionReturnController');
}
