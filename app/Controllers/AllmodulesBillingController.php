<?php

require_once BASE_PATH . '/app/Services/StockService.php';
require_once BASE_PATH . '/app/Services/VariantService.php';
require_once BASE_PATH . '/app/Services/CloudinaryService.php';
require_once BASE_PATH . '/app/Services/CashFlowService.php';
require_once BASE_PATH . '/app/Services/SettingsService.php';

class AllmodulesBillingController
{
    public static function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_allmodules_billing_schema_v15_customer_channel_checked'])) {
            $checked = true;
            return;
        }
        $checked = true;

        try {
            Database::ensureColumn('production_purchase_items', 'tax_treatment', "ENUM('INCLUDED','EXCLUDED') NOT NULL DEFAULT 'INCLUDED' AFTER `tax_input_type`");
            Database::ensureColumn('third_party_mapping_items', 'gst_mode', "VARCHAR(20) NOT NULL DEFAULT 'EXCLUDED' AFTER `gst_rate`");
            Database::ensureColumn('qr_generations', 'tax_treatment', "ENUM('INCLUDED','EXCLUDED') DEFAULT NULL AFTER `selling_price`");
            Database::ensureColumn('production_bills', 'tax_treatment', "ENUM('INCLUDED','EXCLUDED') NOT NULL DEFAULT 'INCLUDED' AFTER `tax_type`");
            Database::ensureColumn('production_bill_items', 'tax_treatment', "ENUM('INCLUDED','EXCLUDED') NOT NULL DEFAULT 'INCLUDED' AFTER `tax_input_type`");
            Database::ensureColumn('production_bills', 'is_direct_bill', 'TINYINT(1) NOT NULL DEFAULT 0');
            Database::ensureColumn('production_bills', 'is_exchange_bill', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_direct_bill`');
            Database::ensureColumn('production_bills', 'source_return_id', 'INT(10) UNSIGNED DEFAULT NULL AFTER `bill_number`');
            Database::ensureColumn('production_bills', 'source_return_number', 'VARCHAR(50) DEFAULT NULL AFTER `source_return_id`');
            Database::ensureColumn('production_bills', 'upi_payment_screenshot_url', 'VARCHAR(500) DEFAULT NULL');
            Database::ensureColumn('production_bills', 'cash_given', 'DECIMAL(12,2) DEFAULT 0.00');
            Database::ensureColumn('production_bills', 'change_returned', 'DECIMAL(12,2) DEFAULT 0.00');
            Database::ensureColumn('production_bills', 'staff_id', 'INT(10) UNSIGNED DEFAULT NULL');
            Database::ensureColumn('production_bills', 'staff_name', 'VARCHAR(150) DEFAULT NULL');
            Database::ensureColumn('production_bills', 'paid_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            Database::ensureColumn('production_bills', 'remaining_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            Database::ensureColumn('production_bills', 'applied_coupon_id', 'INT(10) UNSIGNED DEFAULT NULL');
            Database::ensureColumn('production_bills', 'applied_coupon_code', 'VARCHAR(40) DEFAULT NULL');
            Database::ensureColumn('production_bills', 'coupon_discount_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            Database::ensureColumn('production_bills', 'bill_discount_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            Database::ensureColumn('production_bills', 'exchange_credit_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `coupon_discount_amount`');
            Database::ensureColumn('production_bills', 'coupon_apply_mode', "VARCHAR(20) NOT NULL DEFAULT 'DIRECT'");
            Database::ensureColumn('production_bills', 'customer_channel', 'VARCHAR(120) DEFAULT NULL');

            Database::execute(
                "CREATE TABLE IF NOT EXISTS `pos_customer_channels` (
                    `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `concern_id` INT(10) UNSIGNED DEFAULT NULL,
                    `name` VARCHAR(120) NOT NULL,
                    `tag_label` VARCHAR(120) DEFAULT NULL,
                    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                    `sort_order` INT(11) NOT NULL DEFAULT 0,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    PRIMARY KEY (`id`),
                    KEY `idx_pos_cust_channels_concern` (`concern_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            $statusCol = Database::fetchOne("SHOW COLUMNS FROM production_bills LIKE 'payment_status'");
            if ($statusCol && stripos((string)($statusCol['Type'] ?? ''), "'COD'") === false) {
                Database::execute("ALTER TABLE production_bills MODIFY COLUMN payment_status ENUM('PENDING','PAID','COD') NOT NULL DEFAULT 'PAID'");
            }

            Database::execute(
                "CREATE TABLE IF NOT EXISTS `pos_coupons` (
                    `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                    `concern_id` int(10) unsigned DEFAULT NULL,
                    `coupon_code` varchar(40) NOT NULL,
                    `issued_bill_id` int(10) unsigned NOT NULL,
                    `customer_phone` varchar(20) DEFAULT NULL,
                    `customer_name` varchar(150) DEFAULT NULL,
                    `discount_type` enum('FIXED','PERCENT') NOT NULL DEFAULT 'FIXED',
                    `discount_value` decimal(12,2) NOT NULL DEFAULT 0.00,
                    `min_redemption_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
                    `status` enum('ACTIVE','REDEEMED','EXPIRED','CANCELLED') NOT NULL DEFAULT 'ACTIVE',
                    `redeemed_bill_id` int(10) unsigned DEFAULT NULL,
                    `redeemed_at` datetime DEFAULT NULL,
                    `expires_at` date DEFAULT NULL,
                    `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_pos_coupons_code` (`coupon_code`),
                    KEY `idx_pos_coupons_issued_bill` (`issued_bill_id`),
                    KEY `idx_pos_coupons_redeemed_bill` (`redeemed_bill_id`),
                    KEY `idx_pos_coupons_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            Database::ensureColumn('pos_coupons', 'title', 'VARCHAR(150) DEFAULT NULL AFTER `coupon_code`');
            Database::ensureColumn('pos_coupons', 'source_return_id', 'INT(10) UNSIGNED DEFAULT NULL AFTER `issued_bill_id`');
            Database::ensureColumn('pos_coupons', 'show_near_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `min_redemption_amount`');
            Database::ensureColumn('pos_coupons', 'max_uses', 'INT(11) NOT NULL DEFAULT 0 AFTER `show_near_amount`');
            Database::ensureColumn('pos_coupons', 'used_count', 'INT(11) NOT NULL DEFAULT 0 AFTER `max_uses`');

            $idx = Database::fetchOne("SHOW INDEX FROM production_bills WHERE Key_name = 'idx_production_bills_direct'");
            if (!$idx) {
                Database::execute("ALTER TABLE production_bills ADD INDEX idx_production_bills_direct (is_direct_bill)");
            }
            $srcRetIdx = Database::fetchOne("SHOW INDEX FROM production_bills WHERE Key_name = 'idx_prod_bills_source_return'");
            if (!$srcRetIdx) {
                Database::execute("ALTER TABLE production_bills ADD INDEX idx_prod_bills_source_return (source_return_id)");
            }

            // Scope QR tag uniqueness per concern so inwarded items can be billed by the receiving concern
            Database::ensureColumn('production_bill_item_tags', 'concern_id', 'INT(10) UNSIGNED NOT NULL DEFAULT 1 AFTER bill_id');
            Database::execute(
                "UPDATE production_bill_item_tags pbit
                 JOIN production_bills pb ON pb.id = pbit.bill_id
                 SET pbit.concern_id = COALESCE(pb.concern_id, 1)
                 WHERE pbit.concern_id <> COALESCE(pb.concern_id, 1)"
            );
            $tagIdxRows = Database::fetchAll("SHOW INDEX FROM production_bill_item_tags WHERE Key_name = 'uniq_production_bill_tag'");
            if (count($tagIdxRows) === 1 && ($tagIdxRows[0]['Column_name'] ?? '') === 'tag_code') {
                Database::execute("ALTER TABLE production_bill_item_tags DROP INDEX uniq_production_bill_tag, ADD UNIQUE KEY uniq_production_bill_tag (concern_id, tag_code)");
            }

            Database::ensureColumn('production_bill_items', 'qr_generation_id', 'INT UNSIGNED DEFAULT NULL AFTER variant_id');
            Database::ensureColumn('production_bill_items', 'purchased_date', 'DATE DEFAULT NULL AFTER qr_generation_id');
            Database::ensureColumn('production_bill_items', 'expiry_date', 'DATE DEFAULT NULL AFTER purchased_date');
            if (class_exists('StockService') && method_exists('StockService', 'ensureLotSchema')) {
                StockService::ensureLotSchema();
            }

            // Composite & lookup performance indexes for billing, batches, tags & expenses
            Database::ensureIndex('production_bills', 'idx_pb_concern_date_flags', 'concern_id, bill_date, is_direct_bill, is_exchange_bill, buyer_type, id');
            Database::ensureIndex('production_bills', 'idx_pb_company_phone', 'company_phone');
            Database::ensureIndex('production_bill_items', 'idx_pbi_bill_variant', 'bill_id, variant_id');
            Database::ensureIndex('production_bill_item_tags', 'idx_pbit_tag_code', 'tag_code, bill_id');
            Database::ensureIndex('production_batches', 'idx_pbat_bill_status', 'production_bill_id, status');
            Database::ensureIndex('production_expenses', 'idx_pe_concern_date_status', 'concern_id, expense_date, payment_status, payment_method');

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['_allmodules_billing_schema_v14_customer_channel_checked'] = true;
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Compute line-item GST amounts for POS Billing supporting both GST INCLUDED and GST EXCLUDED.
     */
    public static function calculateBillItemAmounts(array $item, float $mrp): array
    {
        $qty = max(1, (int)($item['quantity'] ?? 1));
        $unitPrice = max(0.0, (float)($item['unit_price'] ?? 0));
        $taxInputType = strtoupper(trim((string)($item['tax_input_type'] ?? 'PERCENT'))) === 'FIXED' ? 'FIXED' : 'PERCENT';
        $taxTreatment = strtoupper(trim((string)($item['tax_treatment'] ?? 'INCLUDED'))) === 'EXCLUDED' ? 'EXCLUDED' : 'INCLUDED';

        $gross = round(max(0.0, $mrp) * $qty, 2);
        $netLine = round($unitPrice * $qty, 2);
        $discount = max(0.0, round($gross - $netLine, 2));

        $cgstRate = max(0.0, (float)($item['cgst_rate'] ?? 0));
        $sgstRate = max(0.0, (float)($item['sgst_rate'] ?? 0));
        $igstRate = max(0.0, (float)($item['igst_rate'] ?? 0));
        $totalRate = ($taxInputType === 'PERCENT') ? ($cgstRate + $sgstRate + $igstRate) : 0.0;

        if ($taxInputType === 'PERCENT' && $totalRate > 0) {
            if ($taxTreatment === 'EXCLUDED') {
                $taxable = $netLine;
                $tax = round($taxable * ($totalRate / 100), 2);
                $lineTotal = round($taxable + $tax, 2);
            } else {
                // GST is INCLUSIVE inside selling price
                $taxable = round($netLine / (1 + ($totalRate / 100)), 2);
                $tax = round($netLine - $taxable, 2);
                $lineTotal = $netLine;
            }
            if ($igstRate > 0) {
                $cgst = $cgstRate > 0 ? round($tax * ($cgstRate / $totalRate), 2) : 0.0;
                $sgst = $sgstRate > 0 ? round($tax * ($sgstRate / $totalRate), 2) : 0.0;
                $igst = round($tax - ($cgst + $sgst), 2);
            } elseif ($cgstRate > 0 && $sgstRate > 0) {
                $cgst = round($tax * ($cgstRate / $totalRate), 2);
                $sgst = round($tax - $cgst, 2);
                $igst = 0.0;
            } elseif ($cgstRate > 0) {
                $cgst = $tax;
                $sgst = 0.0;
                $igst = 0.0;
            } else {
                $cgst = 0.0;
                $sgst = $tax;
                $igst = 0.0;
            }
        } elseif ($taxInputType !== 'PERCENT') {
            $cgst = round($cgstRate * $qty, 2);
            $sgst = round($sgstRate * $qty, 2);
            $igst = round($igstRate * $qty, 2);
            $tax = round($cgst + $sgst + $igst, 2);
            if ($taxTreatment === 'EXCLUDED') {
                $taxable = $netLine;
                $lineTotal = round($taxable + $tax, 2);
            } else {
                $taxable = max(0.0, round($netLine - $tax, 2));
                $lineTotal = $netLine;
            }
        } else {
            $taxable = $netLine;
            $tax = 0.0;
            $cgst = 0.0;
            $sgst = 0.0;
            $igst = 0.0;
            $lineTotal = $netLine;
        }

        return [
            'mrp' => max(0.0, $mrp),
            'discount_percentage' => $gross > 0 ? round(($discount / $gross) * 100, 3) : 0,
            'discount_amount' => $discount,
            'taxable_amount' => $taxable,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => $igst,
            'tax_amount' => $tax,
            'total_amount' => $lineTotal,
        ];
    }

    public function billList(): void
    {
        self::ensureSchema();
        $cid = currentConcernId();
        $whereConditions = [];
        if ($cid) {
            $whereConditions[] = ($cid === 1) ? "(pb.concern_id = 1 OR pb.concern_id IS NULL)" : "pb.concern_id = " . (int)$cid;
        }

        $activeTab = trim((string)($_GET['tab'] ?? 'normal')); // 'normal', 'customer', 'company', 'exchange', 'direct', or 'all'
        if ($activeTab === 'normal') {
            $whereConditions[] = "COALESCE(pb.is_direct_bill, 0) = 0 AND COALESCE(pb.is_exchange_bill, 0) = 0";
        } elseif ($activeTab === 'customer') {
            $whereConditions[] = "COALESCE(pb.is_direct_bill, 0) = 0 AND pb.buyer_type = 'CUSTOMER'";
        } elseif ($activeTab === 'company') {
            $whereConditions[] = "COALESCE(pb.is_direct_bill, 0) = 0 AND pb.buyer_type = 'COMPANY'";
        } elseif ($activeTab === 'exchange') {
            $whereConditions[] = "COALESCE(pb.is_exchange_bill, 0) = 1";
        } elseif ($activeTab === 'direct') {
            $whereConditions[] = "COALESCE(pb.is_direct_bill, 0) = 1";
        }

        $whereSql = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

        $bills = Database::fetchAll(
            "SELECT pb.id, pb.bill_number, pb.bill_date, pb.buyer_type,
                    pb.customer_name, pb.customer_phone, pb.company_name, pb.company_phone,
                    pb.total_amount, pb.discount_amount, pb.applied_coupon_code, pb.coupon_discount_amount,
                    pb.payment_status, pb.paid_amount, pb.remaining_amount,
                    pb.is_direct_bill, pb.is_exchange_bill, pb.source_return_id, pb.source_return_number,
                    pb.concern_id, c_con.name AS concern_name, c_con.code AS concern_code,
                    COALESCE(item_agg.line_count, 0) AS line_count,
                    COALESCE(batch_agg.linked_batch_count, 0) AS linked_batch_count,
                    COALESCE(batch_agg.preparing_batch_count, 0) AS preparing_batch_count,
                    COALESCE(batch_agg.approved_batch_count, 0) AS approved_batch_count,
                    COALESCE(batch_agg.dispatched_batch_count, 0) AS dispatched_batch_count,
                    COALESCE(batch_agg.received_batch_count, 0) AS received_batch_count
             FROM production_bills pb
             LEFT JOIN concerns c_con ON c_con.id = COALESCE(pb.concern_id, 1)
             LEFT JOIN (
                 SELECT bill_id, COUNT(*) AS line_count
                 FROM production_bill_items
                 GROUP BY bill_id
             ) item_agg ON item_agg.bill_id = pb.id
             LEFT JOIN (
                 SELECT production_bill_id,
                        COUNT(*) AS linked_batch_count,
                        SUM(CASE WHEN status = 'PREPARING' THEN 1 ELSE 0 END) AS preparing_batch_count,
                        SUM(CASE WHEN status = 'APPROVED' THEN 1 ELSE 0 END) AS approved_batch_count,
                        SUM(CASE WHEN status = 'DISPATCHED' THEN 1 ELSE 0 END) AS dispatched_batch_count,
                        SUM(CASE WHEN status = 'RECEIVED' THEN 1 ELSE 0 END) AS received_batch_count
                 FROM production_batches
                 WHERE production_bill_id IS NOT NULL
                 GROUP BY production_bill_id
             ) batch_agg ON batch_agg.production_bill_id = pb.id
             {$whereSql}
             ORDER BY pb.bill_date DESC, pb.id DESC"
        );

        // Fetch counts for all tabs so badges show correct counts
        $baseWhere = "";
        if ($cid) {
            $baseWhere = ($cid === 1) ? "WHERE (concern_id = 1 OR concern_id IS NULL)" : "WHERE concern_id = " . (int)$cid;
        }
        $tabCounts = Database::fetchOne("
            SELECT 
                COUNT(*) AS total_count,
                SUM(CASE WHEN COALESCE(is_direct_bill, 0) = 0 AND COALESCE(is_exchange_bill, 0) = 0 THEN 1 ELSE 0 END) AS normal_count,
                SUM(CASE WHEN COALESCE(is_direct_bill, 0) = 0 AND buyer_type = 'CUSTOMER' THEN 1 ELSE 0 END) AS customer_count,
                SUM(CASE WHEN COALESCE(is_direct_bill, 0) = 0 AND buyer_type = 'COMPANY' THEN 1 ELSE 0 END) AS company_count,
                SUM(CASE WHEN COALESCE(is_exchange_bill, 0) = 1 THEN 1 ELSE 0 END) AS exchange_count,
                SUM(CASE WHEN COALESCE(is_direct_bill, 0) = 1 THEN 1 ELSE 0 END) AS direct_count,
                COALESCE(SUM(CASE WHEN COALESCE(is_direct_bill, 0) = 0 AND COALESCE(is_exchange_bill, 0) = 0 THEN total_amount ELSE 0 END), 0) AS normal_revenue,
                COALESCE(SUM(CASE WHEN COALESCE(is_exchange_bill, 0) = 1 THEN total_amount ELSE 0 END), 0) AS exchange_revenue,
                COALESCE(SUM(CASE WHEN COALESCE(is_direct_bill, 0) = 1 THEN total_amount ELSE 0 END), 0) AS direct_revenue
            FROM production_bills
            {$baseWhere}
        ") ?: [];

        $stats = [
            'total_revenue'    => 0.0,
            'paid_revenue'     => 0.0,
            'pending_revenue'  => 0.0,
            'total_bills'      => count($bills),
            'unique_customers' => 0,
            'paid_count'       => 0,
            'pending_count'    => 0,
            'tab_counts'       => $tabCounts,
        ];

        $customerSet = [];
        foreach ($bills as $b) {
            $amount = (float)($b['total_amount'] ?? 0);
            $stats['total_revenue'] += $amount;
            $status = strtoupper((string)($b['payment_status'] ?? 'PAID'));
            if ($status === 'PAID') {
                $stats['paid_revenue'] += $amount;
                $stats['paid_count']++;
            } elseif ($status === 'COD') {
                $paidPart = min($amount, max(0.0, (float)($b['paid_amount'] ?? 0)));
                $remPart = max(0.0, $amount - $paidPart);
                $stats['paid_revenue'] += $paidPart;
                $stats['pending_revenue'] += $remPart;
                $stats['pending_count']++;
            } else {
                $stats['pending_revenue'] += $amount;
                $stats['pending_count']++;
            }
            $buyer = trim(($b['buyer_type'] ?? '') . '_' . (($b['buyer_type'] ?? '') === 'CUSTOMER' ? ($b['customer_name'] ?? '') : ($b['company_name'] ?? '')));
            if ($buyer !== '_' && $buyer !== '') {
                $customerSet[$buyer] = true;
            }
        }
        $stats['unique_customers'] = count($customerSet);

        Response::view('allmodules.billing.index', [
            'pageTitle' => 'Billing / Pos',
            'activeModule' => 'production',
            'activeMenu' => 'prod-billing',
            'breadcrumb' => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Billing / Pos'],
            ],
            'bills' => $bills,
            'stats' => $stats,
            'activeTab' => $activeTab,
            'tabCounts' => $tabCounts,
            'activeCashShift' => CashFlowService::getActiveShift(function_exists('currentConcernId') ? currentConcernId() : null),
        ]);
    }

    public function createBill(): void
    {
        self::ensureSchema();
        if (!CashFlowService::ensureOpenShiftOrBlock('creating a POS bill')) {
            return;
        }
        $qcBatchId = !empty($_REQUEST['qc_batch_id']) ? (int)$_REQUEST['qc_batch_id'] : 0;
        $batchId = !empty($_REQUEST['batch_id']) ? (int)$_REQUEST['batch_id'] : 0;
        $selectedTags = !empty($_POST['selected_tags']) && is_array($_POST['selected_tags']) ? $_POST['selected_tags'] : [];
        if (empty($selectedTags) && !empty($_GET['tags'])) {
            $selectedTags = explode(',', (string)$_GET['tags']);
        }

        $preloadedItems = [];
        $overrideUnitId = null;

        if ($qcBatchId > 0) {
            $preloadedItems = $this->loadQCItemsForBilling($qcBatchId, $selectedTags);
            $qb = Database::fetchOne("SELECT pp.production_unit_id FROM qc_batches qb JOIN production_programs pp ON pp.id = qb.program_id WHERE qb.id = ?", [$qcBatchId]);
            if (!empty($qb['production_unit_id'])) {
                $overrideUnitId = (int)$qb['production_unit_id'];
            }
        } elseif ($batchId > 0) {
            $preloadedItems = $this->loadBatchItemsForBilling($batchId);
            $pb = Database::fetchOne("SELECT pp.production_unit_id FROM production_batches pb JOIN production_programs pp ON pp.id = pb.program_id WHERE pb.id = ?", [$batchId]);
            if (!empty($pb['production_unit_id'])) {
                $overrideUnitId = (int)$pb['production_unit_id'];
            }
        }

        $this->renderForm(null, $preloadedItems, $overrideUnitId);
    }

    public function editBill(string $id): void
    {
        self::ensureSchema();
        $bill = $this->findBill((int)$id);
        if (!$bill) {
            Response::redirect('production/billing', 'error', 'Bill not found.');
            return;
        }
        if (!empty($bill['is_exchange_bill']) || !empty($bill['source_return_id'])) {
            Response::redirect('production/billing', 'error', 'Exchange POS bills linked to a Return & Exchange record cannot be edited directly.');
            return;
        }
        $linkedBatchCount = (int)(Database::fetchOne("SELECT COUNT(*) AS total FROM production_batches WHERE production_bill_id = ?", [(int)$bill['id']])['total'] ?? 0);
        if ($linkedBatchCount > 0) {
            Response::redirect('production/billing', 'error', 'This bill cannot be edited because linked batch fulfillment has started.');
            return;
        }

        $this->renderForm($bill);
    }

    public function moveBillToBatchForm(string $id): void
    {
        Response::redirect('production/outward?bill_id=' . (int)$id);
    }

    public function createBillDispatchBatch(string $id): void
    {
        if (!isAdmin() && !hasPermission('batches', 'create') && !hasPermission('production_billing', 'create')) {
            Response::error(403, 'You do not have permission to move a billed order to production batches.');
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::redirect('production/billing', 'error', 'Invalid security token.');
            return;
        }

        $bill = $this->findBill((int)$id);
        if (!$bill || ($bill['payment_status'] ?? '') !== 'PAID') {
            Response::redirect('production/billing', 'error', 'A valid paid bill is required for batch dispatch.');
            return;
        }
        $linkedBatchCount = (int)(Database::fetchOne("SELECT COUNT(*) AS total FROM production_batches WHERE production_bill_id = ?", [(int)$bill['id']])['total'] ?? 0);
        if ($linkedBatchCount > 0) {
            Response::redirect('production/billing', 'error', 'This bill has already been moved to a production batch.');
            return;
        }

        $warehouseId = (int)($_POST['destination_warehouse_id'] ?? 0);
        $boxCount = filter_var($_POST['box_count'] ?? null, FILTER_VALIDATE_INT);
        $warehouse = $warehouseId > 0
            ? Database::fetchOne("SELECT id FROM warehouses WHERE id = ? AND is_active = 1", [$warehouseId])
            : null;
        if (!$warehouse || $boxCount === false || $boxCount < 1 || $boxCount > 10000) {
            Response::redirect('production/billing/move-to-batch/' . (int)$bill['id'], 'error', 'Select an active warehouse and enter a valid box count.');
            return;
        }

        $sourceRows = Database::fetchAll(
            "SELECT pbi.id AS bill_item_id, pbi.qc_item_id, pbi.variant_id, pbi.quantity,
                    COALESCE(qi.qc_batch_id, (SELECT qb2.id FROM qc_items qi2 JOIN qc_batches qb2 ON qi2.qc_batch_id = qb2.id WHERE qi2.variant_id = pbi.variant_id ORDER BY qb2.id DESC LIMIT 1), (SELECT id FROM qc_batches ORDER BY id DESC LIMIT 1)) AS qc_batch_id,
                    COALESCE(qb.program_id, (SELECT pp2.id FROM qc_items qi2 JOIN qc_batches qb2 ON qi2.qc_batch_id = qb2.id JOIN production_programs pp2 ON qb2.program_id = pp2.id WHERE qi2.variant_id = pbi.variant_id ORDER BY qb2.id DESC LIMIT 1), (SELECT program_id FROM qc_batches ORDER BY id DESC LIMIT 1), 1) AS program_id
             FROM production_bill_items pbi
             LEFT JOIN qc_items qi ON qi.id = pbi.qc_item_id
             LEFT JOIN qc_batches qb ON qb.id = qi.qc_batch_id
             WHERE pbi.bill_id = ?
             ORDER BY pbi.id",
            [(int)$bill['id']]
        );
        if (!$sourceRows) {
            Response::redirect('production/billing', 'error', 'This bill has no QC-linked items to pack.');
            return;
        }

        $billTags = Database::fetchAll(
            "SELECT bill_item_id, tag_code FROM production_bill_item_tags WHERE bill_id = ? ORDER BY id",
            [(int)$bill['id']]
        );
        $tagsByBillItem = [];
        foreach ($billTags as $tagRow) {
            $tagsByBillItem[(int)$tagRow['bill_item_id']][] = trim((string)$tagRow['tag_code']);
        }

        $groups = [];
        foreach ($sourceRows as $row) {
            $billItemId = (int)$row['bill_item_id'];
            $qcItemId = (int)$row['qc_item_id'];
            $qcBatchId = (int)$row['qc_batch_id'];
            $programId = (int)$row['program_id'];
            $variantId = (int)($row['variant_id'] ?? 0);
            $tags = array_values(array_unique(array_filter($tagsByBillItem[$billItemId] ?? [])));
            if ($variantId <= 0 || count($tags) !== (int)$row['quantity']) {
                Response::redirect('production/billing', 'error', 'A billed item is missing its variant or complete QR tag list.');
                return;
            }
            $groupKey = (string)$programId;
            $groups[$groupKey]['program_id'] = $programId;
            $groups[$groupKey]['qc_ids'][$qcBatchId] = $qcBatchId;
            $groups[$groupKey]['items'][] = [
                'qc_item_id' => $qcItemId,
                'variant_id' => $variantId,
                'quantity' => (int)$row['quantity'],
                'piece_tags' => $tags,
                'qc_batch_id' => $qcBatchId,
            ];
        }

        $allTags = [];
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                foreach ($item['piece_tags'] as $tag) {
                    $normalized = strtoupper(trim($tag));
                    if ($normalized === '' || isset($allTags[$normalized])) {
                        Response::redirect('production/billing', 'error', 'Bill QR tags are empty or duplicated.');
                        return;
                    }
                    $allTags[$normalized] = true;
                }
            }
        }

        $warehouseRows = Database::fetchAll("SELECT qr_code FROM warehouse_qr_codes");
        $warehouseTags = array_fill_keys(array_map(static fn(array $row): string => strtoupper(trim((string)$row['qr_code'])), $warehouseRows), true);
        $approvedTagsByQc = [];
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $qcBatchId = (int)$item['qc_batch_id'];
                if (!isset($approvedTagsByQc[$qcBatchId])) {
                    $approvedTagsByQc[$qcBatchId] = ProductionService::getAvailableQCPieceTags($qcBatchId);
                }
                $availableTags = array_fill_keys(array_map('strtoupper', $approvedTagsByQc[$qcBatchId][(int)$item['qc_item_id']] ?? []), true);
                foreach ($item['piece_tags'] as $tag) {
                    $normalized = strtoupper(trim($tag));
                    if (empty($availableTags[$normalized]) || isset($warehouseTags[$normalized])) {
                        Response::redirect('production/billing', 'error', "QR {$tag} is no longer available for dispatch or is already in warehouse stock.");
                        return;
                    }
                }
            }
        }

        $userId = (int)(Auth::id() ?? Session::userId() ?? 0);
        if ($userId <= 0) {
            Response::redirect('production/billing', 'error', 'Unable to identify the administrator creating these batches.');
            return;
        }

        if (!class_exists('CashFlowService')) {
            require_once BASE_PATH . '/app/Services/CashFlowService.php';
        }
        CashFlowService::ensureSchema();

        Database::beginTransaction();
        try {
            Database::fetchOne("SELECT id FROM production_bills WHERE id = ? FOR UPDATE", [(int)$bill['id']]);
            $lockedBatchCount = (int)(Database::fetchOne("SELECT COUNT(*) AS total FROM production_batches WHERE production_bill_id = ?", [(int)$bill['id']])['total'] ?? 0);
            if ($lockedBatchCount > 0) {
                Database::rollback();
                Response::redirect('production/billing', 'error', 'This bill has already been moved to a production batch.');
                return;
            }
            foreach ($groups as $group) {
                $qcIds = array_values($group['qc_ids']);
                $primaryQcId = array_shift($qcIds);
                $batchItems = array_map(static function (array $item): array {
                    unset($item['qc_batch_id']);
                    return $item;
                }, $group['items']);
                ProductionService::createProductionBatch([
                    'production_bill_id' => (int)$bill['id'],
                    'concern_id' => currentConcernId(),
                    'program_id' => (int)$group['program_id'],
                    'qc_batch_id' => $primaryQcId,
                    'additional_qc_batch_ids' => $qcIds,
                    'is_multi_qc' => !empty($qcIds) ? 1 : 0,
                    'destination_warehouse_id' => $warehouseId,
                    'box_count' => (int)$boxCount,
                    'status' => 'PREPARING',
                    'notes' => 'Customer dispatch for production bill ' . $bill['bill_number'],
                ], $batchItems, $userId);
            }
            Database::commit();
            Response::redirect('production/batches', 'success', 'Bill items packed into Batch (Status: PREPARING). Please approve and dispatch to move stock.');
        } catch (Throwable $e) {
            Database::rollback();
            error_log('ProductionBillingController::createBillDispatchBatch failed: ' . $e->getMessage());
            Response::redirect('production/billing/move-to-batch/' . (int)$bill['id'], 'error', 'Unable to create dispatch batches. Refresh and verify that the bill QR items are still available.');
        }
    }

    public function viewBill(string $id): void
    {
        $bill = $this->loadBill((int)$id);
        if (!$bill) {
            if (!empty($_GET['receipt_only'])) {
                Response::jsonError('Bill not found.', 404);
                return;
            }
            Response::redirect('production/billing', 'error', 'Bill not found.');
            return;
        }

        $billItems = $this->loadBillItems((int)$bill['id']);
        $sellerCompany = SettingsService::getGroup('company');
        $prodUnit = ProductionUnit::getActiveFacility($bill['production_unit_id'] ?? null);

        if (!empty($_GET['receipt_only'])) {
            ob_start();
            include BASE_PATH . '/views/allmodules/billing/_pos_receipt_body.php';
            $receiptHtml = ob_get_clean();
            Response::json([
                'success' => true,
                'bill_id' => (int)$bill['id'],
                'bill_number' => (string)$bill['bill_number'],
                'print_url' => url('production/billing/print/' . (int)$bill['id']),
                'html' => $receiptHtml,
            ]);
            return;
        }

        Response::view('allmodules.billing.view', [
            'pageTitle' => 'Production Bill ' . $bill['bill_number'],
            'activeModule' => 'production',
            'activeMenu' => 'prod-billing',
            'breadcrumb' => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Billing / Pos', 'url' => url('production/billing')],
                ['label' => 'Billing ' . (!empty($bill['bill_number']) ? $bill['bill_number'] : '#' . (int)$bill['id'])],
            ],
            'bill' => $bill,
            'billItems' => $billItems,
            'sellerCompany' => $sellerCompany,
            'prodUnit' => $prodUnit,
            'showCompletedModal' => !empty($_GET['completed']),
        ]);
    }

    public function printBill(string $id): void
    {
        $bill = $this->loadBill((int)$id);
        if (!$bill) {
            Response::redirect('production/billing', 'error', 'Bill not found.');
            return;
        }

        Response::viewOnly('allmodules.billing.print', [
            'bill' => $bill,
            'billItems' => $this->loadBillItems((int)$bill['id']),
            'sellerCompany' => SettingsService::getGroup('company'),
            'prodUnit' => ProductionUnit::getActiveFacility($bill['production_unit_id'] ?? null),
        ]);
    }

    public function lookupCoupon(): void
    {
        self::ensureSchema();
        $code = strtoupper(trim((string)($_GET['code'] ?? '')));
        $billTotal = max(0.0, (float)($_GET['bill_total'] ?? 0));
        $billId = (int)($_GET['bill_id'] ?? 0);

        if ($code === '') {
            Response::jsonError('Please scan or enter a coupon code.', 422);
            return;
        }

        $coupon = Database::fetchOne(
            "SELECT * FROM pos_coupons WHERE coupon_code = ? LIMIT 1",
            [$code]
        );
        if (!$coupon) {
            Response::jsonError("Coupon '{$code}' not found.", 404);
            return;
        }

        $cid = currentConcernId();
        if ($cid && !empty($coupon['concern_id']) && (int)$coupon['concern_id'] !== (int)$cid) {
            Response::jsonError('This coupon belongs to a different concern.', 422);
            return;
        }

        $isAlreadyAppliedToThisBill = ($billId > 0 && (int)($coupon['redeemed_bill_id'] ?? 0) === $billId);
        if ($coupon['status'] !== 'ACTIVE' && !$isAlreadyAppliedToThisBill) {
            Response::jsonError("Coupon '{$code}' is {$coupon['status']} and cannot be used.", 422);
            return;
        }
        if (!empty($coupon['expires_at']) && $coupon['expires_at'] < date('Y-m-d')) {
            Response::jsonError("Coupon '{$code}' expired on {$coupon['expires_at']}.", 422);
            return;
        }
        if ($billId > 0 && (int)$coupon['issued_bill_id'] === $billId) {
            Response::jsonError('A coupon cannot be redeemed on the same bill that issued it.', 422);
            return;
        }

        $minRedeem = (float)($coupon['min_redemption_amount'] ?? 0);
        if ($minRedeem > 0 && $billTotal < $minRedeem) {
            Response::jsonError('Minimum bill amount of ₹' . number_format($minRedeem, 2) . ' is required to apply this coupon.', 422);
            return;
        }

        $discountType = strtoupper((string)($coupon['discount_type'] ?? 'FIXED'));
        $discountValue = (float)($coupon['discount_value'] ?? 0);
        $computedDiscount = $discountType === 'PERCENT'
            ? round($billTotal * ($discountValue / 100), 2)
            : round(min($billTotal, $discountValue), 2);

        Response::jsonSuccess('Coupon valid', [
            'coupon_id' => (int)$coupon['id'],
            'coupon_code' => $coupon['coupon_code'],
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'min_redemption_amount' => $minRedeem,
            'computed_discount' => $computedDiscount,
            'expires_at' => $coupon['expires_at'],
        ]);
    }

    public function getBatchItemsJson(): void
    {
        $batchId = (int)($_GET['batch_id'] ?? 0);
        if ($batchId <= 0) {
            Response::json(['success' => false, 'message' => 'Invalid batch ID']);
            return;
        }
        $items = $this->loadBatchItemsForBilling($batchId);
        $batch = Database::fetchOne(
            "SELECT pb.*, 
                    COALESCE(p.name, pp.name, 'Finished Product') AS product_name,
                    w.name AS warehouse_name,
                    w.code AS warehouse_code,
                    c.name AS concern_name,
                    c.code AS concern_code,
                    c.address AS concern_address,
                    c.phone AS concern_phone,
                    c.email AS concern_email,
                    c.gst_number AS concern_gst
             FROM production_batches pb
             JOIN production_programs pp ON pb.program_id = pp.id
             LEFT JOIN products p ON pp.product_id = p.id
             LEFT JOIN warehouses w ON pb.destination_warehouse_id = w.id
             LEFT JOIN concerns c ON pb.concern_id = c.id OR w.concern_id = c.id
             WHERE pb.id = ?",
            [$batchId]
        );
        Response::json([
            'success' => true,
            'batch'   => $batch,
            'items'   => $items,
        ]);
    }

    public function searchInventory(): void
    {
        self::ensureSchema();
        if (
            !hasPermission('production_billing', 'create')
            && !hasPermission('production_billing', 'edit')
            && !hasPermission('production_returns', 'create')
        ) {
            Response::error(403, 'You do not have permission to search Production Billing inventory.');
            return;
        }

        $query = trim((string)($_GET['q'] ?? ''));
        $showAll = !empty($_GET['all']);
        if ($query === '' && !$showAll) {
            Response::jsonSuccess('Inventory items loaded.', ['items' => []]);
            return;
        }

        $billId = max(0, (int)($_GET['bill_id'] ?? 0));
        $productionUnitId = max(0, (int)($_GET['production_unit_id'] ?? 0));
        $scopedUnitId = function_exists('currentProductionUnitId') ? currentProductionUnitId() : null;
        if ($scopedUnitId !== null) {
            $productionUnitId = (int)$scopedUnitId;
        }
        $activeConcernId = function_exists('currentConcernId') ? currentConcernId() : null;
        if ($activeConcernId !== null) {
            $targetConcernId = (int)$activeConcernId;
        } elseif (function_exists('isSuperAdmin') && isSuperAdmin()) {
            $targetConcernId = max(0, (int)($_GET['concern_id'] ?? 0));
            $selectedConcern = $targetConcernId > 0
                ? Database::fetchOne("SELECT id, name FROM concerns WHERE id = ? AND is_active = 1", [$targetConcernId])
                : null;
            if (!$selectedConcern) {
                Response::jsonError('Select an active target concern before scanning inventory.', 422);
                return;
            }
        } else {
            $targetConcernId = (int)(resolveSubmittedConcernId() ?: 1);
        }
        $targetConcern = $selectedConcern ?? concernById($targetConcernId);
        $targetConcernName = (string)($targetConcern['name'] ?? ('Concern ' . $targetConcernId));
        $concernMismatchMessage = static function (array $owner) use ($targetConcernName): string {
            $ownerName = htmlspecialchars((string)($owner['product_concern_name'] ?? $owner['concern_name'] ?? 'another concern'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $productName = htmlspecialchars((string)($owner['product_name'] ?? 'This product'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $targetName = htmlspecialchars($targetConcernName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return "{$productName} belongs to {$ownerName}. The bill is set to {$targetName}; scan a product from the selected concern.";
        };

        if ($showAll && $query === '') {
            $items = $this->getAvailableInventory($billId, $productionUnitId, $targetConcernId);
            Response::jsonSuccess('Inventory items loaded.', ['items' => array_values($items)]);
            return;
        }

        $needle = strtoupper($query);

        $isVariantLookupNeedle = (bool)preg_match('/^V0*[0-9]+$/i', $needle);
        if (!$isVariantLookupNeedle) {
            $isVariantRow = Database::fetchOne(
                "SELECT id FROM product_variants WHERE variant_code = ? OR qr_code = ? LIMIT 1",
                [$needle, $needle]
            );
            $isVariantLookupNeedle = !empty($isVariantRow);
        }

        if (!$isVariantLookupNeedle) {
            $activeCidSearch = $targetConcernId;
            $billedTagParams = [$needle];
            $billExclusion = '';
            if ($billId > 0) {
                $billExclusion .= ' AND pbit.bill_id <> ?';
                $billedTagParams[] = $billId;
            }
            if ($activeCidSearch > 0) {
                $billExclusion .= ' AND COALESCE(pb.concern_id, 1) = ?';
                $billedTagParams[] = $activeCidSearch;
            }
            $billedTag = Database::fetchOne(
                "SELECT pbit.id FROM production_bill_item_tags pbit
                 JOIN production_bills pb ON pb.id = pbit.bill_id
                 WHERE UPPER(TRIM(pbit.tag_code)) = ?{$billExclusion}
                 LIMIT 1",
                $billedTagParams
            );
            if ($billedTag) {
                Response::jsonSuccess('QR item already billed.', [
                    'items' => [],
                    'stock_limit_reached' => true,
                    'message' => 'This QR item has already been billed and is no longer available.',
                ]);
                return;
            }
        }

        // Check if scanned tag / QR matches a quarantined fabric roll in Damages
        $damagedMatch = Database::fetchOne(
            "SELECT rd.damage_number, rd.damage_reason, rd.qr_code, rd.damaged_weight, rd.status,
                    sr.roll_number
             FROM roll_damages rd
             LEFT JOIN seller_rolls sr ON sr.id = rd.seller_roll_id
             WHERE (UPPER(TRIM(rd.qr_code)) = ? OR UPPER(TRIM(sr.roll_number)) = ? OR UPPER(TRIM(sr.qr_code)) = ?)
               AND rd.status NOT IN ('CANCELLED', 'REJECTED')
               AND (rd.item_type IS NULL OR rd.item_type != 'PRODUCT' OR rd.variant_id IS NULL)",
            [$needle, $needle, $needle]
        );

        if ($damagedMatch) {
            $dmgQr = !empty($damagedMatch['qr_code']) ? $damagedMatch['qr_code'] : $damagedMatch['roll_number'];
            Response::jsonSuccess('Damaged item quarantined.', [
                'items'         => [],
                'is_damaged'    => true,
                'damage_number' => $damagedMatch['damage_number'],
                'damage_reason' => $damagedMatch['damage_reason'],
                'qr_code'       => $dmgQr,
                'message'       => "Cannot bill QR item '{$dmgQr}'! This item is quarantined in the Damages module (Damage #{$damagedMatch['damage_number']} — {$damagedMatch['damage_reason']}). Damaged items cannot be sold or billed!"
            ]);
            return;
        }

        // Check if scanned tag matches Warehouse Damages
        $whDamageMatch = Database::fetchOne(
            "SELECT wd.damage_number, wd.damage_reason, wd.tag_code, w.name as warehouse_name
             FROM warehouse_damages wd
             LEFT JOIN warehouses w ON w.id = wd.warehouse_id
             WHERE UPPER(TRIM(wd.tag_code)) = ?
               AND wd.status NOT IN ('SALVAGED', 'REPAIRED')",
            [$needle]
        );
        if ($whDamageMatch) {
            Response::jsonSuccess('Damaged item in warehouse.', [
                'items'         => [],
                'is_damaged'    => true,
                'damage_number' => $whDamageMatch['damage_number'],
                'damage_reason' => $whDamageMatch['damage_reason'],
                'qr_code'       => $needle,
                'message'       => "Cannot bill QR item '{$needle}'! This item is quarantined in the Warehouse Damage module (Damage #{$whDamageMatch['damage_number']} — {$whDamageMatch['damage_reason']}). Damaged items cannot be sold or billed!"
            ]);
            return;
        }

        $items = $this->getAvailableInventory($billId, $productionUnitId, $targetConcernId);
        $exactAvailableItems = [];
        $cleanNeedle = ltrim($needle, '#');
        $cleanNum = preg_replace('/^V0*|^#0*/i', '', $needle);
        $needleNum = (int)preg_replace('/[^0-9]/', '', $needle);
        $needleIsVariantCode = (bool)preg_match('/^V0*([0-9]+)$/i', $needle);

        // Batch-load variant_code & qr_code once instead of N+1 queries inside the loop
        $variantMetaById = [];
        $allVariantIds = array_values(array_unique(array_filter(array_map(
            static fn(array $it): int => (int)($it['variant_id'] ?? 0),
            $items
        ), static fn(int $id): bool => $id > 0)));
        if ($allVariantIds) {
            $vPlaceholders = implode(',', array_fill(0, count($allVariantIds), '?'));
            $vMetaRows = Database::fetchAll(
                "SELECT id, variant_code, qr_code FROM product_variants WHERE id IN ($vPlaceholders)",
                $allVariantIds
            );
            foreach ($vMetaRows as $vmr) {
                $variantMetaById[(int)$vmr['id']] = $vmr;
            }
        }

        foreach ($items as $item) {
            $tagsUpper = array_map('strtoupper', array_map('trim', $item['available_tags']));
            $vCodeUpper = strtoupper(trim((string)($item['variant_code'] ?? '')));
            $vId = (int)($item['variant_id'] ?? 0);
            $vIdStr = (string)$vId;
            $formattedVCode = $vId > 0 ? sprintf('V%04d', $vId) : '';
            $shortVCode = $vId > 0 ? ('V' . $vId) : '';

            $vMetaRow = $vId > 0 ? ($variantMetaById[$vId] ?? null) : null;
            $vDbCode = $vMetaRow ? strtoupper(trim((string)($vMetaRow['variant_code'] ?? ''))) : '';
            $vDbQr = $vMetaRow ? strtoupper(trim((string)($vMetaRow['qr_code'] ?? ''))) : '';

            $tagPrefixMatch = false;
            if (!empty($tagsUpper)) {
                foreach ($tagsUpper as $t) {
                    if (str_starts_with($t, $needle . '-') || str_starts_with($t, $needle . '_')) {
                        $tagPrefixMatch = true;
                        break;
                    }
                }
            }

            $explicitCodeCandidates = array_values(array_filter([$vCodeUpper, $vDbCode, $vDbQr], static fn(string $c): bool => $c !== ''));
            $hasExplicitVariantCode = !empty($explicitCodeCandidates);
            $matchesExplicitVariantCode = false;
            foreach ($explicitCodeCandidates as $codeCandidate) {
                if ($codeCandidate === $needle || ('V' . $codeCandidate) === $needle || $codeCandidate === ('V' . $needle)) {
                    $matchesExplicitVariantCode = true;
                    break;
                }
            }
            $matchesSyntheticVCode = !$hasExplicitVariantCode
                && (($formattedVCode !== '' && $formattedVCode === $needle) || ($shortVCode !== '' && $shortVCode === $needle));
            $matchesNumericId = !$needleIsVariantCode
                && $vIdStr !== '0'
                && ($vIdStr === $needle || $vIdStr === $cleanNeedle || ('#' . $vIdStr) === $needle || (is_numeric($cleanNum) && (int)$cleanNum === $vId));

            $isExactMatch = in_array($needle, $tagsUpper, true)
                || $matchesExplicitVariantCode
                || $matchesSyntheticVCode
                || $matchesNumericId
                || $tagPrefixMatch;

            if ($isExactMatch) {
                $matchedTag = in_array($needle, $tagsUpper, true) ? $needle : ($item['available_tags'][0] ?? $needle);
                $item['matched_tag'] = $matchedTag;
                $otherTags = array_values(array_filter(
                    $item['available_tags'],
                    static fn(string $tag): bool => strtoupper(trim($tag)) !== strtoupper(trim($matchedTag))
                ));
                $item['available_tags'] = array_merge([$matchedTag], $otherTags);
                $exactAvailableItems[] = $item;
            }
        }
        // Helper to cross-check scanned QR price against active catalog prices and price revision logs
        $attachLotsFn = fn(array &$itemList) => $this->attachLotsToInventoryItems($itemList);
        $checkPriceForItems = static function(array &$itemList, string $scannedQuery) use ($attachLotsFn) {
            Database::ensureColumn('product_price_logs', 'dont_affect_old_qr', 'TINYINT(1) DEFAULT 0');

            foreach ($itemList as &$it) {
                $isCompItem = !empty($it['is_complementary']);
                $tagCode = $it['matched_tag'] ?? $scannedQuery;
                $vId = (int)($it['variant_id'] ?? 0);

                // 1. Check if the printed QR code has a recorded stamped price
                $qrItem = Database::fetchOne(
                    "SELECT COALESCE(NULLIF(qri.mrp, 0), qrg.mrp) AS mrp,
                            COALESCE(NULLIF(qri.selling_price, 0), qrg.selling_price) AS selling_price,
                            COALESCE(NULLIF(qrg.tax_treatment, ''), NULLIF(mi.gst_mode, ''), NULLIF(ppi.tax_treatment, ''), NULLIF(mapping_ppi.tax_treatment, '')) AS tax_treatment
                     FROM qr_generation_items qri
                     JOIN qr_generations qrg ON qrg.id = qri.generation_id
                     LEFT JOIN production_purchase_items ppi ON ppi.id = qrg.source_purchase_item_id
                     LEFT JOIN third_party_mapping_items mi ON mi.id = qrg.source_mapping_item_id
                     LEFT JOIN production_purchase_items mapping_ppi ON mapping_ppi.id = mi.purchase_item_id
                     WHERE qri.qr_code = ? LIMIT 1",
                    [strtoupper(trim($tagCode))]
                );

                // QR-generated purchase labels inherit the tax treatment saved on their source purchase item.
                // Legacy/production QR labels without a purchase source keep the bill-level default.
                $qrTaxTreatment = strtoupper(trim((string)($qrItem['tax_treatment'] ?? '')));
                if (in_array($qrTaxTreatment, ['INCLUDED', 'EXCLUDED'], true)) {
                    $it['tax_treatment'] = $qrTaxTreatment;
                }

                $priceLog = null;
                if ($vId > 0) {
                    $priceLog = Database::fetchOne(
                        "SELECT * 
                         FROM product_price_logs 
                         WHERE variant_id = ? 
                         ORDER BY id DESC LIMIT 1",
                        [$vId]
                    );
                }

                $catalogPrice = $isCompItem
                    ? (float)($it['paid_unit_price'] ?? $it['mrp'] ?? 0)
                    : (float)($it['unit_price'] ?? 0);
                $catalogMrp = (float)($it['mrp'] ?? 0);

                if ($qrItem && !empty($qrItem['selling_price'])) {
                    $printedPrice = (float)$qrItem['selling_price'];
                    $printedMrp = (float)($qrItem['mrp'] ?? 0);

                    if (abs($printedPrice - $catalogPrice) > 0.01) {
                        $it['price_edited'] = true;
                        $it['printed_price'] = $printedPrice;
                        $it['printed_mrp'] = $printedMrp;
                        $it['current_catalog_price'] = $catalogPrice;
                        $it['current_catalog_mrp'] = $catalogMrp;

                        $isProtected = $priceLog && !empty($priceLog['dont_affect_old_qr']);
                        if ($isProtected) {
                            if ($isCompItem) {
                                $it['paid_unit_price'] = $printedPrice;
                            } else {
                                $it['unit_price'] = $printedPrice;
                            }
                            if ($printedMrp > 0) $it['mrp'] = $printedMrp;
                            $it['price_alert'] = "Printed Tag Honored: ₹" . number_format($printedPrice, 2) . " (Current Catalog: ₹" . number_format($catalogPrice, 2) . ")";
                        } else {
                            if ($isCompItem) {
                                $it['paid_unit_price'] = $catalogPrice;
                            } else {
                                $it['unit_price'] = $catalogPrice;
                            }
                            $it['price_alert'] = "Price Updated: Tag was ₹" . number_format($printedPrice, 2) . " -> Billed at Updated ₹" . number_format($catalogPrice, 2);
                        }
                    }
                } elseif ($priceLog) {
                    $oldLogPrice = (float)$priceLog['old_selling_price'];
                    $newLogPrice = (float)$priceLog['new_selling_price'];
                    if (abs($oldLogPrice - $newLogPrice) > 0.01) {
                        $it['price_edited'] = true;
                        $it['printed_price'] = $oldLogPrice;
                        $it['printed_mrp'] = (float)$priceLog['old_mrp'];
                        $it['current_catalog_price'] = $catalogPrice > 0 ? $catalogPrice : $newLogPrice;
                        $it['current_catalog_mrp'] = $catalogMrp > 0 ? $catalogMrp : (float)$priceLog['new_mrp'];
                        // No individual printed QR tag matched (e.g. Variant ID scan): always bill at current catalog price
                        if ($isCompItem) {
                            $it['paid_unit_price'] = $it['current_catalog_price'];
                        } else {
                            $it['unit_price'] = $it['current_catalog_price'];
                        }
                        $it['price_alert'] = "Price Updated: Was ₹" . number_format($oldLogPrice, 2) . " -> Billed at Current ₹" . number_format($it['current_catalog_price'], 2);
                    }
                }
            }
            unset($it);
            $attachLotsFn($itemList);
        };

        if ($exactAvailableItems) {
            $checkPriceForItems($exactAvailableItems, $needle);
            Response::jsonSuccess('Available finished-goods QR found.', ['items' => $exactAvailableItems]);
            return;
        }

        // Check if scanned input matches a Variant QR Code, Variant Code, or Variant ID
        $cleanId = preg_replace('/[^0-9]/', '', $needle);
        $cleanNeedleNum = (int)$cleanId;
        // Only treat as primary key ID if needle explicitly starts with '#' or is purely numeric
        $isPureIdLookup = (str_starts_with($needle, '#') || (is_numeric($cleanNeedle) && !str_starts_with($needle, 'V')));
        $variantIdParam = ($isPureIdLookup && $cleanNeedleNum > 0) ? $cleanNeedleNum : 0;
        $vPadded = $cleanNeedleNum > 0 ? sprintf('V%04d', $cleanNeedleNum) : $needle;
        $vShort = $cleanNeedleNum > 0 ? ('V' . $cleanNeedleNum) : $needle;

        $variantMatch = Database::fetchOne(
            "SELECT pv.*, p.name as product_name, p.hsn_code as prod_hsn, p.gst_percentage as prod_gst,
                    p.is_complementary as prod_is_comp,
                    COALESCE(p.concern_id, 1) AS product_concern_id,
                    product_concern.name AS product_concern_name,
                    c.name as category_name, sc.name as subcategory_name,
                    col.name as color_name, d.name as design_name, sz.name as size_name
             FROM product_variants pv
             JOIN products p ON p.id = pv.product_id
             LEFT JOIN concerns product_concern ON product_concern.id = COALESCE(p.concern_id, 1)
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN subcategories sc ON sc.id = p.subcategory_id
             LEFT JOIN colors col ON col.id = pv.color_id
             LEFT JOIN designs d ON d.id = pv.design_id
             LEFT JOIN sizes sz ON sz.id = pv.size_id
             WHERE UPPER(TRIM(pv.variant_code)) = ? 
                OR UPPER(TRIM(pv.qr_code)) = ? 
                OR UPPER(TRIM(pv.variant_code)) = ?
                OR UPPER(TRIM(pv.variant_code)) = ?
                OR UPPER(TRIM(pv.qr_code)) = ?
                OR (? > 0 AND pv.id = ?)
             ORDER BY 
                CASE WHEN COALESCE(p.concern_id, 1) = ? THEN 0 ELSE 1 END ASC,
                CASE 
                    WHEN UPPER(TRIM(pv.variant_code)) = ? THEN 1
                    WHEN UPPER(TRIM(pv.qr_code)) = ? THEN 2
                    WHEN UPPER(TRIM(pv.variant_code)) = ? THEN 3
                    WHEN pv.id = ? THEN 4
                    ELSE 5
                END ASC
             LIMIT 1",
            [
                $needle, $needle, $vPadded, $vShort, $vPadded,
                $variantIdParam, $variantIdParam,
                $targetConcernId,
                $needle, $needle, $vPadded,
                $variantIdParam
            ]
        );

        if ($variantMatch && (int)$variantMatch['product_concern_id'] !== $targetConcernId) {
            Response::jsonSuccess('Product belongs to another concern.', [
                'items' => [],
                'message' => $concernMismatchMessage($variantMatch),
            ]);
            return;
        }

        if (!$variantMatch) {
            $qrProductMatch = Database::fetchOne(
                "SELECT COALESCE(p.concern_id, qb.concern_id, pp.concern_id, 1) AS product_concern_id,
                        pc.name AS product_concern_name,
                        COALESCE(p.name, pp.name, 'This product') AS product_name
                 FROM qr_generation_items qri
                 JOIN qr_generations qrg ON qrg.id = qri.generation_id
                 LEFT JOIN qc_batches qb ON qb.id = qrg.qc_batch_id
                 LEFT JOIN production_programs pp ON pp.id = qb.program_id
                 LEFT JOIN product_variants pv ON pv.id = qri.variant_id
                 LEFT JOIN products p ON p.id = COALESCE(pv.product_id, pp.product_id)
                 LEFT JOIN concerns pc ON pc.id = COALESCE(p.concern_id, qb.concern_id, pp.concern_id, 1)
                 WHERE UPPER(TRIM(qri.qr_code)) = ?
                 LIMIT 1",
                [$needle]
            );
            if ($qrProductMatch && (int)$qrProductMatch['product_concern_id'] !== $targetConcernId) {
                Response::jsonSuccess('Product belongs to another concern.', [
                    'items' => [],
                    'message' => $concernMismatchMessage($qrProductMatch),
                ]);
                return;
            }
        }

        if ($variantMatch) {
            if ((int)$variantMatch['is_active'] !== 1) {
                Response::jsonSuccess('Variant is inactive.', [
                    'items'   => [],
                    'message' => "Cannot bill Variant '{$variantMatch['variant_code']}'! This variant is currently inactive in the system."
                ]);
                return;
            }

            $varId = (int)$variantMatch['id'];
            $varCode = strtoupper(trim((string)($variantMatch['variant_code'] ?: sprintf('V%04d', $varId))));

            // Find matching item in available inventory from QC batches
            $variantItems = [];
            foreach ($items as $item) {
                $iVarId = (int)($item['variant_id'] ?? 0);
                $iVarCode = strtoupper(trim((string)($item['variant_code'] ?? '')));
                $iVarPadded = ($iVarCode === '' && $iVarId > 0) ? sprintf('V%04d', $iVarId) : '';
                $itemTagsUpper = array_map('strtoupper', array_map('trim', $item['available_tags']));
                if ($iVarId === $varId
                    || ($iVarCode !== '' && ($iVarCode === $varCode || $iVarCode === $needle))
                    || ($iVarPadded !== '' && $iVarPadded === $varCode)
                    || in_array($needle, $itemTagsUpper, true)
                    || in_array($varCode, $itemTagsUpper, true)) {
                    $variantItems[] = $item;
                }
            }

            if ($variantItems) {
                $checkPriceForItems($variantItems, $needle);
                Response::jsonSuccess('Variant QR item found.', ['items' => $variantItems]);
                return;
            }

            // Direct fallback: check QC items belonging to THIS product & variant across active batches
            $cidFilterSql = '';
            $cidFilterParams = [];
            $activeCid = $targetConcernId;
            if ($activeCid) {
                if ((int)$activeCid === 1) {
                    $cidFilterSql = ' AND COALESCE(p.concern_id, 1) = 1 AND COALESCE(qb.concern_id, pp.concern_id, 1) = 1';
                } else {
                    $cidFilterSql = ' AND COALESCE(p.concern_id, 1) = ? AND (qb.concern_id = ? OR (qb.concern_id IS NULL AND pp.concern_id = ?))';
                    $cidFilterParams = [(int)$activeCid, (int)$activeCid, (int)$activeCid];
                }
            }
            $directQcRows = Database::fetchAll("
                SELECT qi.id as qc_item_id, qi.qc_batch_id, qi.variant_id, qi.size_name, qi.color_name,
                       qi.base_price, qi.discount_price, qi.passed_qty,
                       pp.program_number, pp.name as program_name,
                       p.name as product_name, p.code as product_code, p.gst_percentage, p.hsn_code,
                       p.is_complementary as prod_is_comp,
                       pv.mrp as variant_mrp, pv.selling_price, pv.variant_code
                FROM qc_items qi
                JOIN qc_batches qb ON qb.id = qi.qc_batch_id
                JOIN production_programs pp ON pp.id = qb.program_id
                JOIN products p ON p.id = pp.product_id
                JOIN product_variants pv ON pv.id = ?
                WHERE pp.product_id = pv.product_id
                  AND (
                        qi.variant_id = ?
                        OR (
                            (qi.variant_id IS NULL OR qi.variant_id = 0)
                            AND (? = '' OR UPPER(TRIM(COALESCE(qi.size_name, ''))) = UPPER(TRIM(?)))
                            AND (? = '' OR UPPER(TRIM(COALESCE(qi.color_name, ''))) = UPPER(TRIM(?)))
                        )
                  )
                  AND qi.passed_qty > 0{$cidFilterSql}
                ORDER BY qb.id DESC
            ", array_merge([
                $varId,
                $varId,
                (string)($variantMatch['size_name'] ?? ''),
                (string)($variantMatch['size_name'] ?? ''),
                (string)($variantMatch['color_name'] ?? ''),
                (string)($variantMatch['color_name'] ?? ''),
            ], $cidFilterParams));

            if (!empty($directQcRows)) {
                $activeCidFb = $targetConcernId;
                $fbSql = "SELECT pbit.tag_code FROM production_bill_item_tags pbit JOIN production_bills pb ON pb.id = pbit.bill_id WHERE 1=1";
                $fbParams = [];
                if ($billId > 0) { $fbSql .= " AND pbit.bill_id <> ?"; $fbParams[] = $billId; }
                if ($activeCidFb > 0) { $fbSql .= " AND COALESCE(pb.concern_id, 1) = ?"; $fbParams[] = $activeCidFb; }
                $soldFallbackRows = Database::fetchAll($fbSql, $fbParams);
                $soldFallbackMap = array_fill_keys(array_map(
                    static fn(array $r): string => strtoupper(trim((string)$r['tag_code'])),
                    $soldFallbackRows
                ), true);

                foreach ($directQcRows as $dRow) {
                    $mrp = max(0.0, (float)($dRow['variant_mrp'] ?: ($dRow['base_price'] ?: $variantMatch['mrp'])));
                    $sellingPrice = max(0.0, (float)($dRow['selling_price'] ?: ($dRow['discount_price'] ?: $variantMatch['selling_price'])));
                    if ($sellingPrice <= 0) $sellingPrice = $mrp;

                    $genTagRows = Database::fetchAll("
                        SELECT qri.qr_code
                        FROM qr_generation_items qri
                        JOIN qr_generations qrg ON qrg.id = qri.generation_id
                        WHERE (qrg.qc_batch_id = ?
                               OR qrg.id = (SELECT qr_generation_id FROM qc_batches WHERE id = ?)
                               OR (qrg.stitching_batch_id > 0 AND qrg.stitching_batch_id = (SELECT stitching_batch_id FROM qc_batches WHERE id = ?)))
                          AND (qri.variant_id = ? OR (? = 0 AND UPPER(TRIM(COALESCE(qri.size_name, ''))) = UPPER(TRIM(COALESCE(?, '')))))
                        ORDER BY qri.sequence_num ASC
                    ", [(int)$dRow['qc_batch_id'], (int)$dRow['qc_batch_id'], (int)$dRow['qc_batch_id'], $varId, $varId, (string)($dRow['size_name'] ?? '')]);

                    $vTags = [];
                    foreach ($genTagRows as $gtRow) {
                        $cand = trim((string)($gtRow['qr_code'] ?? ''));
                        if ($cand !== '' && !isset($soldFallbackMap[strtoupper($cand)])) {
                            $vTags[] = $cand;
                        }
                    }
                    if (empty($vTags)) {
                        $qCount = max(1, (int)$dRow['passed_qty']);
                        for ($t = 1; $t <= $qCount; $t++) {
                            $cand = ($varCode ?: 'V' . $varId) . '-' . sprintf('%03d', $t);
                            if (!isset($soldFallbackMap[strtoupper($cand)])) {
                                $vTags[] = $cand;
                            }
                        }
                    }
                    if (empty($vTags)) {
                        continue;
                    }

                    $isDirectComp = (!empty($dRow['prod_is_comp']) || !empty($variantMatch['is_complementary']));
                    $variantItems[] = [
                        'qc_item_id'       => (int)$dRow['qc_item_id'],
                        'qc_batch_id'      => (int)$dRow['qc_batch_id'],
                        'variant_id'       => $varId,
                        'product_name'     => (string)$dRow['product_name'],
                        'program_number'   => (string)$dRow['program_number'],
                        'sku'              => (string)($dRow['sku'] ?: $dRow['product_code']),
                        'variant_code'     => $varCode,
                        'size_name'        => (string)($dRow['size_name'] ?: ($variantMatch['size_name'] ?? 'STD')),
                        'color_name'       => (string)($dRow['color_name'] ?: ($variantMatch['color_name'] ?? 'STD')),
                        'mrp'              => $mrp,
                        'unit_price'       => $isDirectComp ? 0.00 : $sellingPrice,
                        'paid_unit_price'  => $sellingPrice,
                        'is_complementary' => $isDirectComp ? 1 : 0,
                        'gst_percentage'   => max(0, (float)($dRow['gst_percentage'] ?? 0)),
                        'hsn_code'         => (string)($dRow['hsn_code'] ?? '6109'),
                        'available_tags'   => $vTags,
                    ];
                }
                if (!empty($variantItems)) {
                    $checkPriceForItems($variantItems, $needle);
                    Response::jsonSuccess('Variant QC inventory found.', ['items' => $variantItems]);
                    return;
                }
            }

            // Fallback: check available stock balances scoped to the active concern
            [$sbConcernSql, $sbConcernParams] = $this->buildStockBalanceConcernFilter('sb', $targetConcernId);
            $balance = Database::fetchOne(
                "SELECT COALESCE(SUM(sb.quantity), 0) AS quantity
                 FROM stock_balances sb
                 WHERE sb.variant_id = ? AND sb.stock_state = 'AVAILABLE'{$sbConcernSql}",
                array_merge([$varId], $sbConcernParams)
            );
            $activeCidForBills = $targetConcernId;
            $billConcernSql = $activeCidForBills > 0 ? ' AND COALESCE(pb.concern_id, 1) = ?' : '';
            $billConcernParams = $activeCidForBills > 0 ? [$activeCidForBills] : [];
            $untrackedBilledRow = Database::fetchOne(
                "SELECT COALESCE(SUM(pbi.quantity), 0) AS qty
                 FROM production_bill_items pbi
                 JOIN production_bills pb ON pb.id = pbi.bill_id
                 WHERE pbi.variant_id = ?
                   AND (? = 0 OR pbi.bill_id <> ?){$billConcernSql}
                   AND NOT EXISTS (
                       SELECT 1 FROM stock_transactions st
                       WHERE st.reference_type = 'production_bills'
                         AND st.reference_id = pbi.bill_id
                         AND st.variant_id = pbi.variant_id
                   )",
                array_merge([$varId, $billId, $billId], $billConcernParams)
            );
            $availableQty = max(0.0, (float)($balance['quantity'] ?? 0) - (float)($untrackedBilledRow['qty'] ?? 0));

            if ($availableQty > 0) {
                $mrp = max(0.0, (float)$variantMatch['mrp']);
                $sellingPrice = max(0.0, (float)$variantMatch['selling_price']);
                if ($sellingPrice <= 0) $sellingPrice = $mrp;

                $isComp = (!empty($variantMatch['is_complementary']) || !empty($variantMatch['prod_is_comp']));
                $paidSellingPrice = $sellingPrice;
                if ($isComp) {
                    $sellingPrice = 0.00;
                }

                $sbTagSql = "SELECT pbit.tag_code FROM production_bill_item_tags pbit JOIN production_bills pb ON pb.id = pbit.bill_id WHERE 1=1";
                $sbTagParams = [];
                if ($billId > 0) { $sbTagSql .= " AND pbit.bill_id <> ?"; $sbTagParams[] = $billId; }
                if ($activeCidForBills > 0) { $sbTagSql .= " AND COALESCE(pb.concern_id, 1) = ?"; $sbTagParams[] = $activeCidForBills; }
                $soldBalRows = Database::fetchAll($sbTagSql, $sbTagParams);
                $soldBalMap = array_fill_keys(array_map(
                    static fn(array $r): string => strtoupper(trim((string)$r['tag_code'])),
                    $soldBalRows
                ), true);

                $damagedBalRows = Database::fetchAll(
                    "SELECT DISTINCT qr_code FROM roll_damages
                     WHERE qr_code IS NOT NULL AND TRIM(qr_code) <> ''
                       AND status NOT IN ('CANCELLED', 'REJECTED')"
                );
                $damagedBalMap = array_fill_keys(array_map(
                    static fn(array $r): string => strtoupper(trim((string)$r['qr_code'])),
                    $damagedBalRows
                ), true);

                $qrBalRows = Database::fetchAll(
                    "SELECT qr_code FROM qr_generation_items
                     WHERE variant_id = ? AND COALESCE(status, 'ACTIVE') <> 'DAMAGED'
                     ORDER BY sequence_num ASC, id ASC",
                    [$varId]
                );
                $vCode = $variantMatch['variant_code'] ?: ('V' . str_pad((string)$varId, 4, '0', STR_PAD_LEFT));
                $vTags = [];
                foreach ($qrBalRows as $qbRow) {
                    $cand = trim((string)($qbRow['qr_code'] ?? ''));
                    if ($cand !== '' && !isset($soldBalMap[strtoupper($cand)]) && !isset($damagedBalMap[strtoupper($cand)])) {
                        $vTags[] = $cand;
                        if (count($vTags) >= (int)$availableQty) {
                            break;
                        }
                    }
                }
                for ($t = 1; count($vTags) < (int)$availableQty && $t <= ((int)$availableQty * 2 + 20); $t++) {
                    $cand = $vCode . '-' . sprintf('%03d', $t);
                    if (!isset($soldBalMap[strtoupper($cand)]) && !isset($damagedBalMap[strtoupper($cand)]) && !in_array($cand, $vTags, true)) {
                        $vTags[] = $cand;
                    }
                }
                $variantItems = [
                    [
                        'qc_item_id' => 0,
                        'qc_batch_id' => 0,
                        'variant_id' => $varId,
                        'product_name' => (string)$variantMatch['product_name'],
                        'program_number' => '',
                        'sku' => '',
                        'variant_code' => (string)$variantMatch['variant_code'],
                        'size_name' => (string)($variantMatch['size_name'] ?? 'STD'),
                        'color_name' => (string)($variantMatch['color_name'] ?? 'STD'),
                        'mrp' => $mrp,
                        'unit_price' => $sellingPrice,
                        'paid_unit_price' => $paidSellingPrice,
                        'is_complementary' => $isComp ? 1 : 0,
                        'gst_percentage' => max(0, (float)($variantMatch['gst_rate'] ?? $variantMatch['prod_gst'] ?? 0)),
                        'hsn_code' => (string)($variantMatch['hsn_code'] ?? $variantMatch['prod_hsn'] ?? '6109'),
                        'available_stock' => $availableQty,
                        'available_tags' => $vTags,
                    ]
                ];
                $checkPriceForItems($variantItems, $needle);
                Response::jsonSuccess('Variant stock found.', ['items' => $variantItems]);
                return;
            }

            Response::jsonSuccess('No available variant stock.', [
                'items' => [],
                'stock_limit_reached' => true,
                'message' => 'No available stock remains for this product variant at the selected facility.',
            ]);
            return;
        }

        // Check if scanned QR / roll has already been outwarded to warehouse
        $outwardedRoll = null;
        if (preg_match('/^([A-Z]{2}\d{4})(\d+)$/', $needle, $m)) {
            $pfx = $m[1];
            $seq = (int)$m[2];
            $outwardedRoll = Database::fetchOne(
                "SELECT po.outward_number, po.dispatch_date, pb.batch_number, w.name as warehouse_name, sr.roll_number
                 FROM seller_rolls sr
                 JOIN production_program_rolls ppr ON ppr.seller_roll_id = sr.id
                 JOIN production_programs pp ON pp.id = ppr.production_program_id
                 JOIN production_batches pb ON pb.program_id = pp.id
                 JOIN production_outwards po ON po.production_batch_id = pb.id
                 LEFT JOIN warehouses w ON (w.id = po.warehouse_id OR w.id = pb.destination_warehouse_id)
                 WHERE sr.start_code LIKE ? AND sr.end_code LIKE ?
                   AND ? >= sr.start_seq AND ? <= sr.end_seq
                   AND (po.status IN ('DISPATCHED', 'RECEIVED') OR pb.status IN ('DISPATCHED', 'RECEIVED'))
                 LIMIT 1",
                [$pfx . '%', $pfx . '%', $seq, $seq]
            );
        }
        if (!$outwardedRoll) {
            $outwardedRoll = Database::fetchOne(
                "SELECT po.outward_number, po.dispatch_date, pb.batch_number, w.name as warehouse_name, sr.roll_number
                 FROM seller_rolls sr
                 JOIN production_program_rolls ppr ON ppr.seller_roll_id = sr.id
                 JOIN production_programs pp ON pp.id = ppr.production_program_id
                 JOIN production_batches pb ON pb.program_id = pp.id
                 JOIN production_outwards po ON po.production_batch_id = pb.id
                 LEFT JOIN warehouses w ON (w.id = po.warehouse_id OR w.id = pb.destination_warehouse_id)
                 WHERE (UPPER(TRIM(sr.roll_number)) = ? OR UPPER(TRIM(sr.start_code)) = ? OR UPPER(TRIM(sr.qr_code)) = ?)
                   AND (po.status IN ('DISPATCHED', 'RECEIVED') OR pb.status IN ('DISPATCHED', 'RECEIVED'))
                 LIMIT 1",
                [$needle, $needle, $needle]
            );
        }

        $activeCidOut = function_exists('currentConcernId') ? (int)(currentConcernId() ?: 0) : 0;
        $outwardedBatchTag = Database::fetchOne(
            "SELECT po.outward_number, po.dispatch_date, pb.batch_number, w.name as warehouse_name, w.concern_id as dest_concern_id, pb.status as batch_status
             FROM production_batch_items pbi
             JOIN production_batches pb ON pb.id = pbi.production_batch_id
             JOIN production_outwards po ON po.production_batch_id = pb.id
             LEFT JOIN warehouses w ON (w.id = po.warehouse_id OR w.id = pb.destination_warehouse_id)
             WHERE (pbi.piece_tags LIKE ? OR pbi.received_qr_codes LIKE ? OR UPPER(TRIM(pb.batch_number)) = ?)
               AND (po.status IN ('DISPATCHED', 'RECEIVED') OR pb.status IN ('DISPATCHED', 'RECEIVED'))
               " . ($activeCidOut > 0 ? "AND NOT (COALESCE(w.concern_id, 1) = " . $activeCidOut . " AND pb.status = 'RECEIVED')" : "") . "
             LIMIT 1",
            ['%' . $needle . '%', '%' . $needle . '%', $needle]
        );

        $warehouseQr = Database::fetchOne(
            "SELECT wq.qr_code, w.name as warehouse_name
             FROM warehouse_qr_codes wq
             LEFT JOIN warehouses w ON w.id = wq.warehouse_id
             WHERE UPPER(TRIM(wq.qr_code)) = ?
               " . ($activeCidOut > 0 ? "AND COALESCE(w.concern_id, 1) <> " . $activeCidOut : "") . "
             LIMIT 1",
            [$needle]
        );

        $outwardMatch = $outwardedRoll ?: ($outwardedBatchTag ?: null);
        if ($outwardMatch || $warehouseQr) {
            $outNum = $outwardMatch['outward_number'] ?? 'OUTWARD';
            $whName = $outwardMatch['warehouse_name'] ?? ($warehouseQr['warehouse_name'] ?? 'Warehouse');
            Response::jsonSuccess('Product already outwarded.', [
                'items'          => [],
                'is_outwarded'   => true,
                'outward_number' => $outNum,
                'warehouse_name' => $whName,
                'qr_code'        => $needle,
                'message'        => "Cannot bill QR item '{$needle}'! This product/roll has already been outwarded to the warehouse ({$whName} under Outward #{$outNum}). Outwarded products cannot be billed in production!"
            ]);
            return;
        }

        $matches = [];

        foreach ($items as $item) {
            $matchingTags = array_values(array_filter(
                $item['available_tags'],
                static fn(string $tag): bool => str_contains(strtoupper($tag), $needle)
            ));
            $vCodeUpper = strtoupper(trim((string)($item['variant_code'] ?? '')));
            $vId = (int)($item['variant_id'] ?? 0);
            $formattedVCode = ($vCodeUpper === '' && $vId > 0) ? sprintf('V%04d', $vId) : '';
            $shortVCode = ($vCodeUpper === '' && $vId > 0) ? ('V' . $vId) : '';

            $metadataMatch = stripos($item['product_name'], $query) !== false
                || stripos((string)$item['sku'], $query) !== false
                || stripos((string)$item['size_name'], $query) !== false
                || stripos((string)$item['color_name'], $query) !== false
                || stripos((string)$item['program_number'], $query) !== false
                || ($vCodeUpper !== '' && stripos($vCodeUpper, $needle) !== false)
                || ($formattedVCode !== '' && stripos($formattedVCode, $needle) !== false)
                || ($shortVCode !== '' && stripos($shortVCode, $needle) !== false)
                || (!$needleIsVariantCode && $vId > 0 && ($needleNum === $vId || (string)$vId === $cleanNeedle || ('#' . $vId) === $needle || (is_numeric($cleanNum) && (int)$cleanNum === $vId)));

            if ($metadataMatch || $matchingTags) {
                if ($matchingTags) {
                    $item['matched_tag'] = $matchingTags[0];
                    $matchingUpper = array_map('strtoupper', $matchingTags);
                    $otherTags = array_values(array_filter(
                        $item['available_tags'],
                        static fn(string $tag): bool => !in_array(strtoupper($tag), $matchingUpper, true)
                    ));
                    $item['available_tags'] = array_merge($matchingTags, $otherTags);
                }
                $matches[] = $item;
                if (count($matches) >= 20) {
                    break;
                }
            }
        }

        if (!$matches && preg_match('/^([A-Z]{2}\d{4})(\d+)$/', $needle, $fabricCode)) {
            $fabricRoll = Database::fetchOne(
                "SELECT roll_number FROM seller_rolls
                 WHERE UPPER(LEFT(start_code, 6)) = ? AND UPPER(LEFT(end_code, 6)) = ?
                   AND ? BETWEEN start_seq AND end_seq
                 LIMIT 1",
                [$fabricCode[1], $fabricCode[1], (int)$fabricCode[2]]
            );
            if ($fabricRoll) {
                Response::jsonSuccess('Fabric roll QR is not billable finished inventory.', [
                    'items' => [],
                    'is_fabric_roll' => true,
                    'message' => "QR {$needle} is a purchased fabric-roll label ({$fabricRoll['roll_number']}). Production billing accepts only available finished-goods QR labels that passed QC; use the fabric roll in production first.",
                ]);
                return;
            }
        }

        $this->attachLotsToInventoryItems($matches);
        Response::jsonSuccess('Inventory items loaded.', ['items' => $matches]);
    }

    /**
     * Live Customer Auto-Suggest by Phone Number or Name
     */
    public function searchCustomer(): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        if (strlen($query) < 2) {
            Response::jsonSuccess('Matches', ['customers' => []]);
            return;
        }

        $wild = '%' . $query . '%';
        $cid = function_exists('currentConcernId') ? (int)(currentConcernId() ?: 0) : 0;
        $concernSql = $cid > 0 ? ($cid === 1 ? " AND (concern_id = 1 OR concern_id IS NULL)" : " AND concern_id = ?") : '';
        $params = [$wild, $wild, $wild, $wild];
        if ($cid > 1) $params[] = $cid;

        $sql = "SELECT 
                    COALESCE(NULLIF(customer_phone, ''), company_phone) AS phone,
                    COALESCE(NULLIF(customer_name, ''), company_name) AS name,
                    COALESCE(NULLIF(customer_address, ''), company_address) AS address,
                    customer_city,
                    customer_state,
                    COALESCE(NULLIF(customer_gstin, ''), company_gstin) AS gstin,
                    buyer_type,
                    COUNT(id) AS purchase_count,
                    COALESCE(SUM(total_amount), 0) AS total_spent,
                    MAX(bill_date) AS last_purchase_date,
                    MAX(id) AS last_bill_id
                FROM production_bills
                WHERE (customer_phone LIKE ? OR company_phone LIKE ? OR customer_name LIKE ? OR company_name LIKE ?)
                  AND (customer_phone IS NOT NULL AND customer_phone <> '' OR company_phone IS NOT NULL AND company_phone <> ''){$concernSql}
                GROUP BY phone
                ORDER BY purchase_count DESC, last_bill_id DESC
                LIMIT 8";

        $customers = Database::fetchAll($sql, $params);
        Response::jsonSuccess('Matches', ['customers' => $customers]);
    }

    /**
     * Customer Purchase History & Products Log
     */
    public function customerHistory(): void
    {
        $phone = trim((string)($_GET['phone'] ?? ''));
        if ($phone === '') {
            Response::jsonError('Customer phone is required.', 400);
            return;
        }

        $cid = function_exists('currentConcernId') ? (int)(currentConcernId() ?: 0) : 0;
        $concernSql = $cid > 0 ? ($cid === 1 ? " AND (concern_id = 1 OR concern_id IS NULL)" : " AND concern_id = ?") : '';
        $histParams = [$phone, $phone];
        if ($cid > 1) $histParams[] = $cid;

        $bills = Database::fetchAll(
            "SELECT id, bill_number, bill_date, buyer_type, customer_name, company_name, 
                    payment_method, total_amount, staff_name, created_at
             FROM production_bills 
             WHERE (customer_phone = ? OR company_phone = ?){$concernSql} 
             ORDER BY bill_date DESC, id DESC LIMIT 15",
            $histParams
        );

        foreach ($bills as &$b) {
            $b['items'] = Database::fetchAll(
                "SELECT pbi.*, 
                        (SELECT GROUP_CONCAT(tag_code SEPARATOR ', ') FROM production_bill_item_tags WHERE bill_item_id = pbi.id) AS tags_csv
                 FROM production_bill_items pbi 
                 WHERE pbi.bill_id = ?
                 ORDER BY pbi.id ASC",
                [$b['id']]
            );
        }
        unset($b);

        $summary = Database::fetchOne(
            "SELECT 
                COALESCE(NULLIF(customer_name, ''), company_name) AS name,
                COALESCE(NULLIF(customer_phone, ''), company_phone) AS phone,
                COALESCE(NULLIF(customer_address, ''), company_address) AS address,
                customer_city,
                customer_state,
                COUNT(id) AS total_orders,
                COALESCE(SUM(total_amount), 0) AS lifetime_spent,
                MAX(bill_date) AS last_order_date
             FROM production_bills
             WHERE (customer_phone = ? OR company_phone = ?){$concernSql}",
            $histParams
        );

        Response::jsonSuccess('Customer History', [
            'summary' => $summary,
            'bills'   => $bills,
        ]);
    }

    public function storeBill(): void
    {
        $cid = function_exists('resolveSubmittedConcernId') ? resolveSubmittedConcernId() : (function_exists('currentConcernId') ? currentConcernId() : null);
        $isAjax = class_exists('Request') && Request::isAjax();
        if (!CashFlowService::ensureOpenShiftOrBlock('saving a POS bill', $cid, $isAjax)) {
            return;
        }
        $this->persistBill(null);
    }

    public function updateBill(string $id): void
    {
        $billId = (int)$id;
        $existing = $this->findBill($billId);
        if (!$existing) {
            Response::redirect('production/billing', 'error', 'Bill not found.');
            return;
        }
        if (!empty($existing['is_exchange_bill']) || !empty($existing['source_return_id'])) {
            Response::redirect('production/billing', 'error', 'Exchange POS bills linked to a Return & Exchange record cannot be edited directly.');
            return;
        }
        $linkedBatchCount = (int)(Database::fetchOne("SELECT COUNT(*) AS total FROM production_batches WHERE production_bill_id = ?", [$billId])['total'] ?? 0);
        if ($linkedBatchCount > 0) {
            Response::redirect('production/billing', 'error', 'This bill cannot be edited because linked batch fulfillment has started.');
            return;
        }
        $this->persistBill($billId);
    }

    public function deleteBill(string $id): void
    {
        $billId = (int)$id;
        $billRow = $this->findBill($billId);
        if (!$billRow) {
            Response::redirect('production/billing', 'error', 'Bill not found.');
            return;
        }
        if (!empty($billRow['is_exchange_bill']) || !empty($billRow['source_return_id'])) {
            Response::redirect('production/billing', 'error', 'This bill cannot be deleted because it is linked to a Return & Exchange record.');
            return;
        }
        $linkedBatches = (int)(Database::fetchOne("SELECT COUNT(*) AS total FROM production_batches WHERE production_bill_id = ?", [$billId])['total'] ?? 0);
        if ($linkedBatches > 0) {
            Response::redirect('production/billing', 'error', 'This bill cannot be deleted because it has linked batch or outward records.');
            return;
        }
        try {
            $pUnitId = (int)($billRow['production_unit_id'] ?? 0);
            $this->restoreBillStock($billId, $pUnitId, 'PRODUCTION_BILL_DELETE_RESTORE', "Restored stock on delete of Bill #{$billId}");
            if (!empty($billRow['applied_coupon_id'])) {
                Database::execute(
                    "UPDATE pos_coupons
                     SET used_count = GREATEST(0, used_count - 1),
                         status = CASE WHEN status = 'REDEEMED' THEN 'ACTIVE' ELSE status END,
                         redeemed_bill_id = CASE WHEN redeemed_bill_id = ? THEN NULL ELSE redeemed_bill_id END,
                         redeemed_at = CASE WHEN redeemed_bill_id = ? THEN NULL ELSE redeemed_at END
                     WHERE id = ?",
                    [$billId, $billId, (int)$billRow['applied_coupon_id']]
                );
            }
            Database::execute("DELETE FROM production_bills WHERE id = ?", [$billId]);
            Response::redirect('production/billing', 'success', 'Production bill deleted and inventory stock restored.');
        } catch (Throwable $e) {
            error_log('ProductionBillingController::deleteBill failed: ' . $e->getMessage());
            Response::redirect('production/billing', 'error', 'Unable to delete this bill.');
        }
    }

    private function canEditBillingPrice(): bool
    {
        if (class_exists('Role') && method_exists('Role', 'ensureRequiredPermissions')) {
            static $ensured = false;
            if (!$ensured) {
                Role::ensureRequiredPermissions();
                $ensured = true;
            }
        }
        return function_exists('hasPermission') ? hasPermission('production_billing', 'price_edit') : true;
    }

    private function renderForm(?array $bill, array $preloadedItems = [], ?int $overrideUnitId = null): void
    {
        $billItems = $bill ? $this->loadBillItems((int)$bill['id']) : $preloadedItems;
        $activeConcern = function_exists('currentConcern') ? currentConcern() : null;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;

        // Fetch production units scoped to active concern
        $productionUnits = [];
        if ($cid !== null) {
            $productionUnits = Database::fetchAll(
                "SELECT * FROM production_units WHERE is_active = 1 AND concern_id = ? ORDER BY name ASC",
                [$cid]
            );
        }

        // If no units specifically allocated to this concern, also include shared units (concern_id IS NULL)
        if (empty($productionUnits)) {
            $productionUnits = Database::fetchAll(
                "SELECT * FROM production_units WHERE is_active = 1 AND concern_id IS NULL ORDER BY name ASC"
            );
        }

        // If still empty and we have an active concern, auto-provision a default facility for the concern
        if (empty($productionUnits) && !empty($activeConcern)) {
            $concernCode = !empty($activeConcern['code']) ? $activeConcern['code'] : '01';
            $puCode = 'PU-' . $concernCode;
            $suffix = 1;
            while (Database::fetchOne("SELECT id FROM production_units WHERE code = ?", [$puCode])) {
                $puCode = 'PU-' . $concernCode . '-' . (++$suffix);
            }
            $concernName = !empty($activeConcern['name']) ? $activeConcern['name'] : 'Production Unit';
            $puName = $concernName . ' (Plant)';
            try {
                $newPuId = ProductionUnit::create([
                    'concern_id' => $cid,
                    'name'       => $puName,
                    'code'       => $puCode,
                    'address'    => !empty($activeConcern['address']) ? $activeConcern['address'] : 'Primary Production Facility',
                    'phone'      => !empty($activeConcern['phone']) ? $activeConcern['phone'] : null,
                    'gst_number' => !empty($activeConcern['gst_number']) ? $activeConcern['gst_number'] : null,
                    'is_active'  => 1,
                ]);
                $productionUnits = Database::fetchAll(
                    "SELECT * FROM production_units WHERE is_active = 1 AND (id = ? OR concern_id = ?)",
                    [$newPuId, $cid]
                );
            } catch (\Throwable $e) {
                // If creation fails, fallback to all active production units
                $productionUnits = Database::fetchAll("SELECT * FROM production_units WHERE is_active = 1 ORDER BY id ASC");
            }
        }

        // Ultimate fallback to ensure dropdown is never empty
        if (empty($productionUnits)) {
            $productionUnits = Database::fetchAll("SELECT * FROM production_units WHERE is_active = 1 ORDER BY id ASC");
        }

        $targetUnitId = !empty($bill['production_unit_id']) ? (int)$bill['production_unit_id'] : ($overrideUnitId ?: 0);
        $savedUnit = $targetUnitId > 0 ? ProductionUnit::find($targetUnitId) : null;
        $prodUnit = $savedUnit ?: (!empty($productionUnits) ? $productionUnits[0] : ProductionUnit::getActiveFacility());
        if ($savedUnit && !array_filter($productionUnits, static fn(array $unit): bool => (int)$unit['id'] === (int)$savedUnit['id'])) {
            $productionUnits[] = $savedUnit;
        }

        $staffUsers = Database::fetchAll("SELECT id, full_name, username, emp_id, phone, department, staff_role FROM users WHERE is_active = 1 ORDER BY full_name ASC");
        $targetConcerns = Database::fetchAll("SELECT id, name, legal_name, code, address, phone, email, gst_number FROM concerns WHERE is_active = 1 ORDER BY name ASC");
        $availablePackingBatches = [];

        $couponWhere = ["(pc.status = 'ACTIVE' AND (pc.expires_at IS NULL OR pc.expires_at >= CURDATE()) AND (pc.max_uses = 0 OR pc.used_count < pc.max_uses))"];
        $couponParams = [];
        if (!empty($bill['applied_coupon_id'])) {
            $couponWhere[] = "pc.id = ?";
            $couponParams[] = (int)$bill['applied_coupon_id'];
        }
        $couponScopeSql = '';
        if ($cid) {
            if ((int)$cid === 1) {
                $couponScopeSql = " AND (pc.concern_id = 1 OR pc.concern_id IS NULL)";
            } else {
                $couponScopeSql = " AND pc.concern_id = ?";
                $couponParams[] = (int)$cid;
            }
        }
        $availableCoupons = Database::fetchAll(
            "SELECT pc.* FROM pos_coupons pc WHERE (" . implode(' OR ', $couponWhere) . "){$couponScopeSql} ORDER BY pc.id DESC",
            $couponParams
        );

        $billLabel = $bill ? (!empty($bill['bill_number']) ? $bill['bill_number'] : '#' . (int)$bill['id']) : '';

        Response::view('allmodules.billing.form', [
            'pageTitle'               => $bill ? 'Edit Production Bill' : 'Create Production Bill',
            'activeModule'            => 'production',
            'activeMenu'              => 'prod-billing',
            'breadcrumb'              => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Billing / Pos', 'url' => url('production/billing')],
                ['label' => $bill ? ('Edit Billing ' . $billLabel) : 'Create Billing'],
            ],
            'bill'                    => $bill,
            'billItems'               => $billItems,
            'prodUnit'                => $prodUnit,
            'productionUnits'         => $productionUnits,
            'activeConcern'           => $activeConcern,
            'targetConcerns'          => $targetConcerns,
            'staffUsers'              => $staffUsers,
            'availablePackingBatches' => $availablePackingBatches,
            'availableCoupons'        => $availableCoupons,
            'customerChannels'        => $this->getCustomerChannels($cid ?: null),
            'currentUserId'           => Auth::id(),
            'canEditPrice'            => $this->canEditBillingPrice(),
        ]);
    }

    /**
     * Load QC items and available piece tags to pre-populate bill.
     */
    private function loadQCItemsForBilling(int $qcBatchId, array $filterTags = []): array
    {
        $rows = Database::fetchAll(
            "SELECT qi.*, 
                    pp.program_number, pp.name AS program_name,
                    COALESCE(p.name, pp.name, 'Finished Product') AS product_name,
                    p.code AS product_code, p.gst_percentage, p.hsn_code,
                    p.is_complementary AS prod_is_comp,
                    pv.sku, pv.mrp AS variant_mrp, pv.selling_price,
                    pv.is_complementary AS var_is_comp
             FROM qc_items qi
             JOIN qc_batches qb ON qb.id = qi.qc_batch_id
             LEFT JOIN production_programs pp ON pp.id = qb.program_id
             LEFT JOIN products p ON p.id = pp.product_id
             LEFT JOIN product_variants pv ON pv.id = qi.variant_id
             WHERE qi.qc_batch_id = ? AND qi.passed_qty > 0
             ORDER BY qi.id ASC",
            [$qcBatchId]
        );

        $availableTagsMap = ProductionService::getAvailableQCPieceTags($qcBatchId);
        $cleanFilterTags = array_flip(array_map('strtoupper', array_map('trim', $filterTags)));

        // Exclude already billed tags
        $billedRows = Database::fetchAll("SELECT tag_code FROM production_bill_item_tags");
        $billedTags = array_fill_keys(array_map(static fn($r) => strtoupper(trim((string)$r['tag_code'])), $billedRows), true);

        // Exclude damage tags
        $damagedRows = Database::fetchAll("SELECT qr_code FROM roll_damages WHERE qr_code IS NOT NULL AND status NOT IN ('CANCELLED', 'REJECTED')");
        $damagedTags = array_fill_keys(array_map(static fn($r) => strtoupper(trim((string)$r['qr_code'])), $damagedRows), true);

        $billItems = [];
        foreach ($rows as $r) {
            $qcItemId = (int)$r['id'];
            $itemTags = $availableTagsMap[$qcItemId] ?? [];

            // Filter unbilled and undamaged
            $validTags = [];
            foreach ($itemTags as $tag) {
                $uTag = strtoupper(trim((string)$tag));
                if (isset($billedTags[$uTag]) || isset($damagedTags[$uTag])) {
                    continue;
                }
                if (!empty($cleanFilterTags) && !isset($cleanFilterTags[$uTag])) {
                    continue;
                }
                $validTags[] = $tag;
            }

            if (empty($validTags)) {
                continue;
            }

            $mrp = (float)($r['variant_mrp'] ?: ($r['base_price'] ?: 0));
            $unitPrice = (float)($r['selling_price'] ?: ($r['discount_price'] ?: ($r['base_price'] ?: $mrp)));
            $paidUnitPrice = $unitPrice;
            $isComp = (!empty($r['prod_is_comp']) || !empty($r['var_is_comp']));
            if ($isComp) {
                $unitPrice = 0.00;
            }
            $gstRate = $r['gst_percentage'] === null ? 5.0 : (float)$r['gst_percentage'];

            $billItems[] = [
                'qc_item_id'     => $qcItemId,
                'product_name'   => $r['product_name'] ?? 'Finished Product',
                'sku'            => $r['sku'] ?: trim(($r['size_name'] ?? '') . '-' . ($r['color_name'] ?? '')),
                'hsn_code'       => $r['hsn_code'] ?: '6109',
                'size_name'      => $r['size_name'] ?? '',
                'color_name'     => $r['color_name'] ?? '',
                'mrp'            => $mrp,
                'unit_price'     => $unitPrice,
                'paid_unit_price'=> $paidUnitPrice,
                'is_complementary' => $isComp ? 1 : 0,
                'gst_percentage' => $gstRate,
                'gst_type'       => $gstRate > 0 ? 'BOTH' : 'EXEMPTED',
                'tax_input_type' => 'PERCENT',
                'sgst_rate'      => round($gstRate / 2, 2),
                'cgst_rate'      => round($gstRate / 2, 2),
                'igst_rate'      => 0.0,
                'tags'           => array_values($validTags),
            ];
        }

        return $billItems;
    }

    /**
     * Load packed Batch items and piece tags to pre-populate bill.
     */
    private function loadBatchItemsForBilling(int $batchId): array
    {
        $batch = Database::fetchOne("SELECT * FROM production_batches WHERE id = ?", [$batchId]);
        if (!$batch) return [];

        $pbiRows = Database::fetchAll(
            "SELECT pbi.*,
                    COALESCE(p.name, pp.name, 'Finished Product') AS product_name,
                    p.code AS product_code, p.gst_percentage, p.hsn_code,
                    p.is_complementary AS prod_is_comp,
                    pv.sku, pv.mrp AS variant_mrp, pv.selling_price,
                    pv.is_complementary AS var_is_comp,
                    c.name AS color_name, sz.name AS size_name
             FROM production_batch_items pbi
             JOIN production_batches pb ON pb.id = pbi.production_batch_id
             JOIN production_programs pp ON pp.id = pb.program_id
             LEFT JOIN products p ON p.id = pp.product_id
             LEFT JOIN product_variants pv ON pv.id = pbi.variant_id
             LEFT JOIN colors c ON c.id = pv.color_id
             LEFT JOIN sizes sz ON sz.id = pv.size_id
             WHERE pbi.production_batch_id = ?
             ORDER BY pbi.id ASC",
            [$batchId]
        );

        $billedRows = Database::fetchAll("SELECT tag_code FROM production_bill_item_tags");
        $billedTags = array_fill_keys(array_map(static fn($r) => strtoupper(trim((string)$r['tag_code'])), $billedRows), true);

        $damagedRows = Database::fetchAll("SELECT qr_code FROM roll_damages WHERE qr_code IS NOT NULL AND status NOT IN ('CANCELLED', 'REJECTED')");
        $damagedTags = array_fill_keys(array_map(static fn($r) => strtoupper(trim((string)$r['qr_code'])), $damagedRows), true);

        $billItems = [];
        foreach ($pbiRows as $r) {
            $tags = [];
            if (!empty($r['piece_tags'])) {
                $decoded = json_decode($r['piece_tags'], true);
                $tags = is_array($decoded) ? $decoded : explode(',', $r['piece_tags']);
            }

            $validTags = [];
            foreach ($tags as $t) {
                $tClean = strtoupper(trim((string)$t));
                if ($tClean !== '' && !isset($billedTags[$tClean]) && !isset($damagedTags[$tClean])) {
                    $validTags[] = trim((string)$t);
                }
            }

            if (empty($validTags)) continue;

            $qcItemId = 0;
            if (!empty($batch['qc_batch_id'])) {
                $qi = Database::fetchOne("SELECT id FROM qc_items WHERE qc_batch_id = ? AND variant_id = ? LIMIT 1", [(int)$batch['qc_batch_id'], (int)$r['variant_id']]);
                if ($qi) $qcItemId = (int)$qi['id'];
            }

            $mrp = (float)($r['variant_mrp'] ?: 0);
            $unitPrice = (float)($r['selling_price'] ?: $mrp);
            $isComp = (!empty($r['prod_is_comp']) || !empty($r['var_is_comp']));
            if ($isComp) {
                $unitPrice = 0.00;
            }
            $gstRate = $r['gst_percentage'] === null ? 5.0 : (float)$r['gst_percentage'];

            $billItems[] = [
                'qc_item_id'     => $qcItemId,
                'product_name'   => $r['product_name'] ?? 'Finished Product',
                'sku'            => $r['sku'] ?: trim(($r['size_name'] ?? '') . '-' . ($r['color_name'] ?? '')),
                'hsn_code'       => $r['hsn_code'] ?: '6109',
                'size_name'      => $r['size_name'] ?? '',
                'color_name'     => $r['color_name'] ?? '',
                'mrp'            => $mrp,
                'unit_price'     => $unitPrice,
                'is_complementary' => $isComp ? 1 : 0,
                'gst_percentage' => $gstRate,
                'gst_type'       => $gstRate > 0 ? 'BOTH' : 'EXEMPTED',
                'tax_input_type' => 'PERCENT',
                'sgst_rate'      => round($gstRate / 2, 2),
                'cgst_rate'      => round($gstRate / 2, 2),
                'igst_rate'      => 0.0,
                'tags'           => array_values($validTags),
            ];
        }

        return $billItems;
    }

    private function findBill(int $id): ?array
    {
        return $id > 0
            ? Database::fetchOne("SELECT * FROM production_bills WHERE id = ?", [$id])
            : null;
    }

    public function loadBill(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $bill = Database::fetchOne("SELECT * FROM production_bills WHERE id = ?", [$id]);
        if ($bill && !empty($bill['source_return_id'])) {
            try {
                if (class_exists('AllmodulesReturnController')) {
                    AllmodulesReturnController::ensureSchema();
                }
                $bill['exchange_return'] = Database::fetchOne(
                    "SELECT id, return_number, bill_number AS original_bill_number, net_amount AS returned_paid_amount,
                            replacement_total, exchange_credit_applied, exchange_net_payable,
                            store_credit_generated, store_credit_code
                     FROM production_returns
                     WHERE id = ?",
                    [(int)$bill['source_return_id']]
                ) ?: null;
                $bill['returned_items'] = Database::fetchAll(
                    "SELECT pri.*,
                            COALESCE(pbi.size_name, '') AS size_name,
                            COALESCE(pbi.color_name, '') AS color_name,
                            COALESCE(NULLIF(pv.variant_code, ''), IF(pri.variant_id > 0, CONCAT('V', LPAD(pri.variant_id, 4, '0')), '')) AS variant_code
                     FROM production_return_items pri
                     LEFT JOIN production_bill_items pbi ON pbi.id = pri.bill_item_id
                     LEFT JOIN product_variants pv ON pv.id = pri.variant_id
                     WHERE pri.return_id = ?
                     ORDER BY pri.id",
                    [(int)$bill['source_return_id']]
                ) ?: [];
            } catch (\Throwable $e) {
                $bill['exchange_return'] = null;
                $bill['returned_items'] = [];
            }
        }
        return $bill;
    }

    public function loadBillItems(int $billId): array
    {
        $items = Database::fetchAll(
            "SELECT pbi.*,
                    COALESCE(NULLIF(TRIM(pbi.hsn_code), ''), NULLIF(TRIM(pv.hsn_code), ''), NULLIF(TRIM(p.hsn_code), ''), '') AS hsn_code,
                    COALESCE(NULLIF(pv.variant_code, ''), IF(pbi.variant_id > 0, CONCAT('V', LPAD(pbi.variant_id, 4, '0')), '')) AS variant_code
             FROM production_bill_items pbi
             LEFT JOIN product_variants pv ON pv.id = pbi.variant_id
             LEFT JOIN products p ON p.id = pv.product_id
             WHERE pbi.bill_id = ?
             ORDER BY pbi.id",
            [$billId]
        );

        $tagsByItem = [];
        if ($items) {
            $tagRows = Database::fetchAll(
                "SELECT bill_item_id, tag_code
                 FROM production_bill_item_tags
                 WHERE bill_id = ?
                 ORDER BY id",
                [$billId]
            );
            foreach ($tagRows as $tagRow) {
                $tagsByItem[(int)$tagRow['bill_item_id']][] = (string)$tagRow['tag_code'];
            }
        }
        foreach ($items as &$item) {
            $item['tags'] = $tagsByItem[(int)$item['id']] ?? [];
            $item['is_complementary'] = (int)($item['is_complementary'] ?? 0);
            if (empty($item['variant_code']) && !empty($item['tags'][0]) && preg_match('/^([A-Z0-9-]+?)-\d+$/i', (string)$item['tags'][0], $m)) {
                $item['variant_code'] = strtoupper($m[1]);
            }
            $baseVariant = trim((string)($item['variant_code'] ?? ''));
            if ($baseVariant === '' && !empty($item['tags'])) {
                $firstTag = trim((string)$item['tags'][0]);
                $baseVariant = preg_replace('/-\d+$/', '', $firstTag) ?? $firstTag;
            }
            if ($baseVariant === '' && !empty($item['sku'])) {
                $rawSku = trim((string)$item['sku']);
                $baseVariant = preg_replace('/-\d+$/', '', $rawSku) ?? $rawSku;
            }
            $item['display_variant_id'] = $baseVariant;
            $item['selected_qr_generation_id'] = !empty($item['qr_generation_id']) ? (int)$item['qr_generation_id'] : null;
        }
        unset($item);
        $this->attachLotsToInventoryItems($items);
        return $items;
    }

    /**
     * Attach FEFO/FIFO sorted stock lots for variant-based items returned to POS Billing.
     */
    private function attachLotsToInventoryItems(array &$items): void
    {
        if (!class_exists('StockService') || !method_exists('StockService', 'getAvailableLotsForVariant')) {
            return;
        }
        $cid = function_exists('currentConcernId') ? (int)(currentConcernId() ?: 0) : null;
        $lotCache = [];
        foreach ($items as &$it) {
            $vId = (int)($it['variant_id'] ?? 0);
            if ($vId <= 0) {
                $it['available_lots'] = [];
                continue;
            }
            if (!array_key_exists($vId, $lotCache)) {
                try {
                    $lotCache[$vId] = StockService::getAvailableLotsForVariant($vId, ($cid && $cid > 0) ? $cid : null);
                } catch (\Throwable $e) {
                    $lotCache[$vId] = [];
                }
            }
            $it['available_lots'] = $lotCache[$vId];
            if (empty($it['selected_qr_generation_id']) && !empty($it['available_lots'][0]['qr_generation_id'])) {
                $it['selected_qr_generation_id'] = (int)$it['available_lots'][0]['qr_generation_id'];
            }
        }
        unset($it);
    }

    /**
     * Restore exact deducted lot slices (or fallback legacy aggregate stock) on POS bill edit/delete.
     */
    private function restoreBillStock(int $billId, int $productionUnitId, string $transactionType, string $notes): void
    {
        if (!class_exists('StockService')) {
            return;
        }
        StockService::ensureLotSchema();
        $userId = (int)(Auth::id() ?? 0) ?: null;
        $trackedLots = [];
        try {
            $trackedLots = Database::fetchAll(
                "SELECT * FROM production_bill_item_lots WHERE bill_id = ? ORDER BY id ASC",
                [$billId]
            );
        } catch (\Throwable $e) {
            $trackedLots = [];
        }

        $restoredBillItemIds = [];
        foreach ($trackedLots as $lot) {
            $vId = (int)($lot['variant_id'] ?? 0);
            $qty = (float)($lot['quantity'] ?? 0);
            $locType = (string)($lot['location_type'] ?: 'PRODUCTION_UNIT');
            $locId = (int)($lot['location_id'] ?: ($productionUnitId ?: 1));
            $restoredBillItemIds[(int)$lot['bill_item_id']] = true;
            if ($vId <= 0 || $qty <= 0) {
                continue;
            }
            try {
                StockService::increase(
                    $vId,
                    $locType,
                    $locId,
                    'AVAILABLE',
                    $qty,
                    $transactionType,
                    'production_bills',
                    $billId,
                    $userId,
                    $notes,
                    [
                        'qr_generation_id' => !empty($lot['qr_generation_id']) ? (int)$lot['qr_generation_id'] : null,
                        'purchased_date'   => $lot['purchased_date'] ?? null,
                        'expiry_date'      => $lot['expiry_date'] ?? null,
                        'legacy'           => (($lot['lot_key'] ?? '') === 'LEGACY'),
                    ]
                );
            } catch (Throwable $se) {}
        }

        $oldItems = Database::fetchAll("SELECT id, variant_id, quantity FROM production_bill_items WHERE bill_id = ?", [$billId]);
        foreach ($oldItems as $oi) {
            if (isset($restoredBillItemIds[(int)$oi['id']])) {
                continue;
            }
            $vId = (int)($oi['variant_id'] ?? 0);
            $qty = (float)($oi['quantity'] ?? 0);
            if ($vId > 0 && $qty > 0) {
                $whBal = Database::fetchOne(
                    "SELECT location_type, location_id FROM stock_balances WHERE variant_id = ? AND stock_state = 'AVAILABLE' ORDER BY (location_type = 'WAREHOUSE') DESC, id ASC LIMIT 1",
                    [$vId]
                );
                $locType = $whBal['location_type'] ?? 'PRODUCTION_UNIT';
                $locId = (int)($whBal['location_id'] ?? ($productionUnitId ?: 1));
                try {
                    StockService::increase($vId, $locType, $locId, 'AVAILABLE', $qty, $transactionType, 'production_bills', $billId, $userId, $notes);
                } catch (Throwable $se) {}
            }
        }
    }

    /**
     * Restrict stock_balances queries to locations owned by the active concern.
     *
     * @return array{0: string, 1: array<int, int>}
     */
    private function buildStockBalanceConcernFilter(string $alias = 'sb', ?int $concernId = null): array
    {
        $activeCid = $concernId ?? (function_exists('currentConcernId') ? currentConcernId() : null);
        $cid = (int)($activeCid ?: 0);
        if ($cid <= 0) {
            return ['', []];
        }
        $sql = " AND (
            ({$alias}.location_type = 'WAREHOUSE' AND EXISTS (
                SELECT 1 FROM warehouses w_cf WHERE w_cf.id = {$alias}.location_id AND COALESCE(w_cf.concern_id, 1) = ?
            ))
            OR ({$alias}.location_type = 'PRODUCTION_UNIT' AND EXISTS (
                SELECT 1 FROM production_units pu_cf WHERE pu_cf.id = {$alias}.location_id AND COALESCE(pu_cf.concern_id, 1) = ?
            ))
            OR ({$alias}.location_type NOT IN ('WAREHOUSE', 'PRODUCTION_UNIT') AND ? = 1)
        )
        AND EXISTS (
            SELECT 1
            FROM product_variants pv_cf
            JOIN products p_cf ON p_cf.id = pv_cf.product_id
            WHERE pv_cf.id = {$alias}.variant_id
              AND COALESCE(p_cf.concern_id, 1) = ?
        )";
        return [$sql, [$cid, $cid, $cid, $cid]];
    }

    private function getAvailableInventory(int $excludeBillId = 0, int $productionUnitId = 0, ?int $concernId = null): array
    {
        Database::ensureColumn('products', 'variants_deferred', 'TINYINT(1) NOT NULL DEFAULT 0');
        $cid = $concernId ?? (function_exists('currentConcernId') ? currentConcernId() : null);
        if ($concernId === null && $productionUnitId > 0) {
            $unitRow = Database::fetchOne("SELECT concern_id FROM production_units WHERE id = ?", [$productionUnitId]);
            if (!empty($unitRow['concern_id'])) {
                $cid = (int)$unitRow['concern_id'];
            }
        }

        $concernFilter = '';
        $params = [];
        if ($cid) {
            $concernFilter = ' AND COALESCE(pv_owner.concern_id, p.concern_id, 1) = ?';
            $params[] = (int)$cid;
            if ((int)$cid === 1) {
                $concernFilter .= ' AND COALESCE(qb.concern_id, pp.concern_id, 1) = 1';
            } else {
                $concernFilter .= ' AND (qb.concern_id = ? OR (qb.concern_id IS NULL AND pp.concern_id = ?))';
                $params[] = (int)$cid;
                $params[] = (int)$cid;
            }
        }

        $rows = Database::fetchAll(
            "SELECT qi.id AS qc_item_id, qi.qc_batch_id, qi.variant_id, qi.size_name, qi.color_name,
                    qi.passed_qty,
                    qi.base_price AS qc_base_price, qi.discount_price AS qc_discount_price,
                    pp.program_number, pp.name AS program_name,
                    COALESCE(p.name, pp.name, 'Finished Product') AS product_name,
                    p.id AS product_id,
                    COALESCE(p.variants_deferred, 0) AS variants_deferred,
                    p.code AS product_code, p.gst_percentage, p.hsn_code,
                    p.is_complementary AS prod_is_comp,
                    COALESCE(NULLIF(pv.variant_code, ''), IF(qi.variant_id > 0, CONCAT('V', LPAD(qi.variant_id, 4, '0')), NULL)) AS variant_code,
                    pv.sku, pv.mrp AS variant_mrp, pv.selling_price,
                    pv.is_complementary AS var_is_comp,
                    c.name AS color_from_variant, sz.name AS size_from_variant
             FROM qc_items qi
             JOIN qc_batches qb ON qb.id = qi.qc_batch_id
             LEFT JOIN production_programs pp ON pp.id = qb.program_id
             LEFT JOIN products p ON p.id = pp.product_id
             LEFT JOIN product_variants pv ON pv.id = qi.variant_id
             LEFT JOIN products pv_owner ON pv_owner.id = pv.product_id
             LEFT JOIN colors c ON c.id = pv.color_id
             LEFT JOIN sizes sz ON sz.id = pv.size_id
             WHERE qi.passed_qty > 0{$concernFilter}
             ORDER BY qb.created_at DESC, qi.id DESC",
            $params
        );

        // Resolve variant_id for rows if missing
        foreach ($rows as &$row) {
            $vId = (int)($row['variant_id'] ?? 0);
            if ($vId <= 0 && !empty($row['qc_batch_id'])) {
                // 1. Try to resolve variant_id from linked QR generation items
                $qrItem = Database::fetchOne("
                    SELECT qri.variant_id, pv.variant_code
                    FROM qr_generation_items qri
                    JOIN qr_generations qrg ON qrg.id = qri.generation_id
                    LEFT JOIN product_variants pv ON pv.id = qri.variant_id
                    WHERE (qrg.qc_batch_id = ? 
                           OR qrg.id = (SELECT qr_generation_id FROM qc_batches WHERE id = ?)
                           OR (qrg.stitching_batch_id > 0 AND qrg.stitching_batch_id = (SELECT stitching_batch_id FROM qc_batches WHERE id = ?)))
                      AND (? = '' OR UPPER(TRIM(COALESCE(qri.size_name, ''))) = UPPER(TRIM(?)))
                      AND (? = '' OR UPPER(TRIM(COALESCE(qri.color_name, ''))) = UPPER(TRIM(?)))
                      AND qri.variant_id > 0
                    ORDER BY qri.id ASC LIMIT 1
                ", [
                    (int)$row['qc_batch_id'],
                    (int)$row['qc_batch_id'],
                    (int)$row['qc_batch_id'],
                    (string)($row['size_name'] ?? ''),
                    (string)($row['size_name'] ?? ''),
                    (string)($row['color_name'] ?? ''),
                    (string)($row['color_name'] ?? ''),
                ]);
                if (!empty($qrItem['variant_id'])) {
                    $vId = (int)$qrItem['variant_id'];
                    $row['variant_id'] = $vId;
                    if (!empty($qrItem['variant_code'])) $row['variant_code'] = $qrItem['variant_code'];
                    Database::execute("UPDATE qc_items SET variant_id = ? WHERE id = ?", [$vId, (int)$row['qc_item_id']]);
                }
            }

            if ($vId <= 0 && !empty($row['product_id'])) {
                $sizeName = trim((string)($row['size_name'] ?: ($row['size_from_variant'] ?? '')));
                $colorName = trim((string)($row['color_name'] ?: ($row['color_from_variant'] ?? '')));
                if ($sizeName !== '' || $colorName !== '') {
                    try {
                        $vMatch = VariantService::findOrCreateVariantForInward((int)$row['product_id'], [
                            'size' => $sizeName ?: null,
                            'color' => $colorName ?: null,
                            'mrp' => (float)($row['qc_base_price'] ?? 0),
                            'selling_price' => (float)($row['qc_discount_price'] ?? 0),
                            'is_active' => 1
                        ], true);
                        if (!empty($vMatch['id'])) {
                            $vId = (int)$vMatch['id'];
                            $row['variant_id'] = $vId;
                            $row['variant_code'] = $vMatch['variant_code'] ?? null;
                            Database::execute("UPDATE qc_items SET variant_id = ? WHERE id = ?", [$vId, (int)$row['qc_item_id']]);
                        }
                    } catch (\Throwable $e) {}
                }
            }

            if ($vId > 0 && empty($row['variant_code'])) {
                $vMeta = Database::fetchOne("SELECT variant_code FROM product_variants WHERE id = ?", [$vId]);
                if ($vMeta && !empty($vMeta['variant_code'])) {
                    $row['variant_code'] = $vMeta['variant_code'];
                }
            }
        }
        unset($row);

        $batchIds = array_values(array_unique(array_map(
            static fn(array $row): int => (int)$row['qc_batch_id'],
            $rows
        )));
        $tagsByItem = [];
        foreach ($batchIds as $batchId) {
            $batchTags = ProductionService::getAvailableQCPieceTags($batchId);
            foreach ($batchTags as $itemId => $tags) {
                $tagsByItem[(int)$itemId] = $tags;
            }
        }

        $soldRows = $excludeBillId > 0
            ? Database::fetchAll("SELECT tag_code FROM production_bill_item_tags WHERE bill_id <> ?", [$excludeBillId])
            : Database::fetchAll("SELECT tag_code FROM production_bill_item_tags");
        $soldTags = array_fill_keys(array_map(
            static fn(array $row): string => strtoupper(trim((string)$row['tag_code'])),
            $soldRows
        ), true);

        // Track billed quantities that have fewer linked piece tags than quantity (concern-scoped)
        $unlinkedBillSql = "
            SELECT COALESCE(pbi.qc_item_id, 0) AS qc_item_id,
                   COALESCE(pbi.variant_id, 0) AS variant_id,
                   SUM(GREATEST(0, pbi.quantity - COALESCE(pbt.tag_cnt, 0))) AS unlinked_qty
            FROM production_bill_items pbi
            JOIN production_bills pb ON pb.id = pbi.bill_id
            LEFT JOIN (
                SELECT bill_item_id, COUNT(*) AS tag_cnt
                FROM production_bill_item_tags
                GROUP BY bill_item_id
            ) pbt ON pbt.bill_item_id = pbi.id
            WHERE 1=1
        ";
        $unlinkedBillParams = [];
        if ($excludeBillId > 0) {
            $unlinkedBillSql .= " AND pbi.bill_id <> ?";
            $unlinkedBillParams[] = $excludeBillId;
        }
        if ($cid) {
            $unlinkedBillSql .= ((int)$cid === 1)
                ? " AND (pb.concern_id = 1 OR pb.concern_id IS NULL)"
                : " AND pb.concern_id = ?";
            if ((int)$cid !== 1) {
                $unlinkedBillParams[] = (int)$cid;
            }
        }
        $unlinkedBillSql .= " GROUP BY COALESCE(pbi.qc_item_id, 0), COALESCE(pbi.variant_id, 0) HAVING unlinked_qty > 0";
        $unlinkedBillRows = Database::fetchAll($unlinkedBillSql, $unlinkedBillParams);
        $unlinkedByQcItem = [];
        $unlinkedByVariantQc0 = [];
        foreach ($unlinkedBillRows as $ubRow) {
            $ubQcItem = (int)$ubRow['qc_item_id'];
            $ubVarId = (int)$ubRow['variant_id'];
            $ubQty = (int)$ubRow['unlinked_qty'];
            if ($ubQcItem > 0) {
                $unlinkedByQcItem[$ubQcItem] = ($unlinkedByQcItem[$ubQcItem] ?? 0) + $ubQty;
            } elseif ($ubVarId > 0) {
                $unlinkedByVariantQc0[$ubVarId] = ($unlinkedByVariantQc0[$ubVarId] ?? 0) + $ubQty;
            }
        }

        $damagedRows = Database::fetchAll(
            "SELECT DISTINCT qr_code FROM roll_damages 
             WHERE qr_code IS NOT NULL AND TRIM(qr_code) <> '' 
               AND status NOT IN ('CANCELLED', 'REJECTED')"
        );
        $damagedTags = array_fill_keys(array_map(
            static fn(array $row): string => strtoupper(trim((string)$row['qr_code'])),
            $damagedRows
        ), true);

        // Get all piece tags that were already packed into dispatched batches
        $outwardedTagRows = Database::fetchAll(
            "SELECT pbi.piece_tags, pb.status as batch_status, w.concern_id as dest_concern_id
             FROM production_batch_items pbi
             JOIN production_batches pb ON pb.id = pbi.production_batch_id
             LEFT JOIN warehouses w ON pb.destination_warehouse_id = w.id
             JOIN production_outwards po ON po.production_batch_id = pb.id
             WHERE po.status IN ('DISPATCHED', 'RECEIVED') OR pb.status IN ('DISPATCHED', 'RECEIVED')"
        );
        $outwardedTags = [];
        foreach ($outwardedTagRows as $otRow) {
            // If the batch was received into a warehouse belonging to the active concern, do not mark as outwarded for this concern
            if ($cid && !empty($otRow['dest_concern_id']) && (int)$otRow['dest_concern_id'] === (int)$cid && ($otRow['batch_status'] ?? '') === 'RECEIVED') {
                continue;
            }
            if (!empty($otRow['piece_tags'])) {
                $decoded = json_decode($otRow['piece_tags'], true);
                $tagList = is_array($decoded) ? $decoded : explode(',', $otRow['piece_tags']);
                foreach ($tagList as $t) {
                    $tClean = strtoupper(trim((string)$t));
                    if ($tClean !== '') $outwardedTags[$tClean] = true;
                }
            }
        }
        $whQrSql = "SELECT wq.qr_code FROM warehouse_qr_codes wq LEFT JOIN warehouses w ON w.id = wq.warehouse_id";
        $whQrParams = [];
        if ($cid) {
            $whQrSql .= " WHERE COALESCE(w.concern_id, 1) <> ?";
            $whQrParams[] = (int)$cid;
        }
        $whQrRows = Database::fetchAll($whQrSql, $whQrParams);
        foreach ($whQrRows as $wqRow) {
            $t = strtoupper(trim((string)$wqRow['qr_code']));
            if ($t !== '') $outwardedTags[$t] = true;
        }

        $available = [];
        foreach ($rows as $row) {
            if (!empty($row['variant_setup_pending'])) {
                continue;
            }
            $qcItemId = (int)$row['qc_item_id'];
            $tags = array_values(array_filter(
                $tagsByItem[$qcItemId] ?? [],
                static fn(string $tag): bool => !isset($soldTags[strtoupper(trim($tag))])
                    && !isset($damagedTags[strtoupper(trim($tag))])
                    && !isset($outwardedTags[strtoupper(trim($tag))])
            ));

            // If piece tags empty, fetch from qr_generation_items
            if (empty($tags)) {
                $genItems = Database::fetchAll("
                    SELECT qri.qr_code
                    FROM qr_generation_items qri
                    JOIN qr_generations qrg ON qrg.id = qri.generation_id
                    WHERE (qrg.qc_batch_id = ? 
                           OR qrg.id = (SELECT qr_generation_id FROM qc_batches WHERE id = ?)
                           OR (qrg.stitching_batch_id > 0 AND qrg.stitching_batch_id = (SELECT stitching_batch_id FROM qc_batches WHERE id = ?)))
                      AND (qri.variant_id = ? OR (? = 0 AND UPPER(TRIM(COALESCE(qri.size_name, ''))) = UPPER(TRIM(COALESCE(?, '')))))
                    ORDER BY qri.sequence_num ASC
                ", [(int)$row['qc_batch_id'], (int)$row['qc_batch_id'], (int)$row['qc_batch_id'], (int)($row['variant_id'] ?? 0), (int)($row['variant_id'] ?? 0), (string)($row['size_name'] ?? '')]);
                foreach ($genItems as $gi) {
                    $t = strtoupper(trim((string)$gi['qr_code']));
                    if ($t !== '' && !isset($soldTags[$t]) && !isset($damagedTags[$t]) && !isset($outwardedTags[$t])) {
                        $tags[] = $gi['qr_code'];
                    }
                }
            }

            // Fallback generation of piece tags if still empty but passed_qty > 0
            if (empty($tags) && (int)($row['passed_qty'] ?? 0) > 0) {
                $remQty = (int)$row['passed_qty'];
                $vPrefix = !empty($row['variant_code']) ? $row['variant_code'] : ('QC' . $row['qc_batch_id']);
                for ($p = 1; $p <= $remQty; $p++) {
                    $cand = $vPrefix . '-' . sprintf('%03d', $p);
                    if (!isset($soldTags[strtoupper($cand)]) && !isset($damagedTags[strtoupper($cand)]) && !isset($outwardedTags[strtoupper($cand)])) {
                        $tags[] = $cand;
                    }
                }
            }

            $tags = array_values(array_unique($tags));
            natcasesort($tags);
            $tags = array_values($tags);

            if (!empty($unlinkedByQcItem[$qcItemId]) && !empty($tags)) {
                $trimCount = min(count($tags), (int)$unlinkedByQcItem[$qcItemId]);
                if ($trimCount > 0) {
                    $tags = array_slice($tags, $trimCount);
                    $unlinkedByQcItem[$qcItemId] -= $trimCount;
                }
            }
            $rowVarId = (int)($row['variant_id'] ?? 0);
            if ($rowVarId > 0 && !empty($unlinkedByVariantQc0[$rowVarId]) && !empty($tags)) {
                $trimCount = min(count($tags), (int)$unlinkedByVariantQc0[$rowVarId]);
                if ($trimCount > 0) {
                    $tags = array_slice($tags, $trimCount);
                    $unlinkedByVariantQc0[$rowVarId] -= $trimCount;
                }
            }

            if (!$tags) {
                continue;
            }

            $mrp = (float)($row['variant_mrp'] ?? 0);
            if ($mrp <= 0) {
                $mrp = (float)($row['qc_base_price'] ?? 0);
            }
            $defaultPrice = (float)($row['selling_price'] ?? 0);
            if ($defaultPrice <= 0) {
                $defaultPrice = (float)($row['qc_discount_price'] ?? 0);
            }
            if ($defaultPrice <= 0) {
                $defaultPrice = $mrp;
            }

            $isComp = (!empty($row['prod_is_comp']) || !empty($row['var_is_comp']));
            $paidDefaultPrice = $defaultPrice;
            if ($isComp) {
                $defaultPrice = 0.00;
            }

            $available[] = [
                'qc_item_id' => $qcItemId,
                'qc_batch_id' => (int)$row['qc_batch_id'],
                'variant_id' => (int)($row['variant_id'] ?? 0),
                'variant_code' => (string)(!empty($row['variant_code']) ? $row['variant_code'] : ((int)($row['variant_id'] ?? 0) > 0 ? sprintf('V%04d', (int)$row['variant_id']) : '')),
                'product_name' => (string)$row['product_name'],
                'program_number' => (string)($row['program_number'] ?? ''),
                'sku' => (string)(!empty($row['sku']) ? $row['sku'] : ($row['product_code'] ?? '')),
                'size_name' => (string)(!empty($row['size_name']) ? $row['size_name'] : ($row['size_from_variant'] ?? '')),
                'color_name' => (string)(!empty($row['color_name']) ? $row['color_name'] : ($row['color_from_variant'] ?? '')),
                'mrp' => $mrp,
                'unit_price' => $defaultPrice,
                'paid_unit_price' => $paidDefaultPrice,
                'is_complementary' => $isComp ? 1 : 0,
                'gst_percentage' => max(0, (float)($row['gst_percentage'] ?? 0)),
                'hsn_code' => (string)($row['hsn_code'] ?? '6109'),
                'available_stock' => count($tags),
                'available_tags' => $tags,
            ];
        }

        // Also fetch inwarded finished goods received in warehouses belonging to this concern
        if ($cid) {
            try {
                $inwardBillingRows = Database::fetchAll(
                    "SELECT pbi.id AS batch_item_id, pbi.production_batch_id, pbi.variant_id, pbi.quantity,
                            pbi.received_qty, pbi.received_qr_codes, pbi.piece_tags,
                            pb.batch_number, pb.program_id,
                            COALESCE(p.name, pp.name, 'Finished Product') AS product_name,
                            p.id AS product_id,
                            COALESCE(p.variants_deferred, 0) AS variants_deferred,
                            p.code AS product_code, p.gst_percentage, p.hsn_code,
                            p.is_complementary AS prod_is_comp,
                            COALESCE(NULLIF(pv.variant_code, ''), IF(pbi.variant_id > 0, CONCAT('V', LPAD(pbi.variant_id, 4, '0')), NULL)) AS variant_code,
                            pv.mrp AS variant_mrp, pv.selling_price,
                            pv.is_complementary AS var_is_comp,
                            s.name AS size_name, c.name AS color_name,
                            pp.program_number
                     FROM production_batch_items pbi
                     JOIN production_batches pb ON pb.id = pbi.production_batch_id
                     JOIN warehouses w ON pb.destination_warehouse_id = w.id
                     LEFT JOIN production_programs pp ON pb.program_id = pp.id
                     LEFT JOIN product_variants pv ON pbi.variant_id = pv.id
                     LEFT JOIN products p ON pv.product_id = p.id
                     LEFT JOIN sizes s ON pv.size_id = s.id
                     LEFT JOIN colors c ON pv.color_id = c.id
                     WHERE pb.status = 'RECEIVED'
                       AND (w.concern_id = ? OR (w.concern_id IS NULL AND pb.destination_warehouse_id = ?))
                       AND COALESCE(p.concern_id, pp.concern_id, pb.concern_id, 1) = ?",
                    [$cid, $cid, $cid]
                );

                foreach ($inwardBillingRows as $iRow) {
                    $rawTags = [];
                    if (!empty($iRow['received_qr_codes'])) {
                        $rawTags = array_filter(array_map('trim', explode(',', $iRow['received_qr_codes'])));
                    } elseif (!empty($iRow['piece_tags'])) {
                        $dec = json_decode($iRow['piece_tags'], true);
                        $rawTags = is_array($dec) ? $dec : array_filter(array_map('trim', explode(',', $iRow['piece_tags'])));
                    }
                    
                    // Exclude tags already sold in bills or marked as damaged
                    $availTags = array_values(array_filter(
                        $rawTags,
                        static fn(string $tag): bool => !isset($soldTags[strtoupper(trim($tag))])
                            && !isset($damagedTags[strtoupper(trim($tag))])
                    ));

                    if (empty($availTags)) {
                        continue;
                    }
                    $availTags = array_values(array_unique($availTags));
                    natcasesort($availTags);
                    $availTags = array_values($availTags);

                    $mrp = (float)($iRow['variant_mrp'] ?? 0);
                    $price = (float)($iRow['selling_price'] ?? 0);
                    if ($price <= 0) $price = $mrp;
                    $paidInwardPrice = $price;
                    $isComp = (!empty($iRow['prod_is_comp']) || !empty($iRow['var_is_comp']));
                    if ($isComp) $price = 0.00;

                    $available[] = [
                        'qc_item_id' => 0,
                        'qc_batch_id' => (int)$iRow['production_batch_id'],
                        'variant_id' => (int)($iRow['variant_id'] ?? 0),
                        'variant_code' => (string)(!empty($iRow['variant_code']) ? $iRow['variant_code'] : ((int)($iRow['variant_id'] ?? 0) > 0 ? sprintf('V%04d', (int)$iRow['variant_id']) : '')),
                        'product_name' => (string)$iRow['product_name'],
                        'program_number' => (string)($iRow['program_number'] ?? $iRow['batch_number']),
                        'sku' => (string)(!empty($iRow['sku']) ? $iRow['sku'] : ($iRow['product_code'] ?? '')),
                        'size_name' => (string)($iRow['size_name'] ?? 'Std'),
                        'color_name' => (string)($iRow['color_name'] ?? 'Std'),
                        'mrp' => $mrp,
                        'unit_price' => $price,
                        'paid_unit_price' => $paidInwardPrice,
                        'is_complementary' => $isComp ? 1 : 0,
                        'gst_percentage' => max(0, (float)($iRow['gst_percentage'] ?? 0)),
                        'hsn_code' => (string)($iRow['hsn_code'] ?? '6109'),
                        'available_stock' => count($availTags),
                        'available_tags' => $availTags,
                    ];
                }
            } catch (\Throwable $e) {
                error_log('Error loading inward billing inventory: ' . $e->getMessage());
            }
        }

        return $available;
    }

    /**
     * Create a linked Exchange POS Bill using the standard POS billing pipeline.
     * Must be called inside or alongside an active transaction; throws on validation/DB failure.
     */
    public function createExchangeBillFromInput(array $input, array $exchangeMeta, array $files = []): array
    {
        return $this->executeBillPersistence(null, $input, $files, $exchangeMeta);
    }

    private function persistBill(?int $billId): void
    {
        $isNewBill = $billId === null;
        try {
            $result = $this->executeBillPersistence($billId, $_POST, $_FILES, []);
            $savedBillId = (int)$result['bill_id'];
            $moveToOutward = !empty($_POST['move_to_outward']) && strtoupper(trim((string)($_POST['buyer_type'] ?? 'COMPANY'))) === 'COMPANY';
            if ($moveToOutward) {
                Response::redirect('production/outward?bill_id=' . $savedBillId, 'success', 'Company bill saved. Fill vehicle details to complete outward dispatch.');
                return;
            }
            Response::redirect('production/billing/view/' . $savedBillId . ($isNewBill ? '?completed=1' : ''), 'success', $isNewBill ? 'Production bill created.' : 'Production bill saved.');
        } catch (\DomainException $e) {
            Response::redirect((!$isNewBill && $billId) ? 'production/billing/edit/' . $billId : 'production/billing/create', 'error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('ProductionBillingController::persistBill failed: ' . $e->getMessage());
            if (str_contains($e->getMessage(), 'uniq_production_bill_tag')) {
                $message = 'A QR code was just billed in another transaction. Refresh inventory and try again.';
            } elseif (str_contains($e->getMessage(), 'Insufficient stock.')) {
                $message = 'Available stock changed while this bill was being saved. Refresh inventory and reduce the quantity before trying again.';
            } else {
                $message = 'Unable to save the production bill. Please verify the details and try again.';
            }
            Response::redirect((!$isNewBill && $billId) ? 'production/billing/edit/' . $billId : 'production/billing/create', 'error', $message);
        }
    }

    /**
     * Core POS bill persistence shared by direct POS Billing and Return/Exchange POS Billing.
     */
    private function executeBillPersistence(?int $billId, array $input, array $files = [], array $exchangeMeta = []): array
    {
        self::ensureSchema();
        $isNewBill = $billId === null;
        $isExchangeBill = !empty($exchangeMeta['is_exchange_bill']) ? 1 : 0;
        $sourceReturnId = !empty($exchangeMeta['source_return_id']) ? (int)$exchangeMeta['source_return_id'] : null;
        $sourceReturnNumber = !empty($exchangeMeta['source_return_number']) ? trim((string)$exchangeMeta['source_return_number']) : null;
        $returnCreditTotal = $isExchangeBill ? max(0.0, round((float)($exchangeMeta['return_credit_total'] ?? 0), 2)) : 0.0;
        $overrideConcernId = !empty($exchangeMeta['concern_id']) ? (int)$exchangeMeta['concern_id'] : 0;
        $existingBillConcern = $billId !== null
            ? Database::fetchOne("SELECT concern_id, bill_discount_amount FROM production_bills WHERE id = ?", [$billId])
            : null;
        $activeConcernId = $overrideConcernId > 0
            ? $overrideConcernId
            : ((int)($existingBillConcern['concern_id'] ?? 0) ?: resolveSubmittedConcernId());

        $companyName = trim((string)($input['company_name'] ?? ''));
        $companyAddress = trim((string)($input['company_address'] ?? ''));
        $companyPhone = trim((string)($input['company_phone'] ?? ''));
        $companyEmail = trim((string)($input['company_email'] ?? ''));
        $companyGstin = trim((string)($input['company_gstin'] ?? ''));
        $customerName = trim((string)($input['customer_name'] ?? ''));
        $customerPhone = preg_replace('/\s+/', '', (string)($input['customer_phone'] ?? ''));
        $customerAddress = trim((string)($input['customer_address'] ?? ''));
        $customerCity = trim((string)($input['customer_city'] ?? ''));
        $customerState = trim((string)($input['customer_state'] ?? ''));
        $customerGstin = trim((string)($input['customer_gstin'] ?? ''));
        $buyerType = strtoupper(trim((string)($input['buyer_type'] ?? 'COMPANY')));
        $billDate = trim((string)($input['bill_date'] ?? date('Y-m-d')));
        $paymentMethod = strtoupper(trim((string)($input['payment_method'] ?? 'CASH')));
        $billTaxTreatment = strtoupper(trim((string)($input['tax_treatment'] ?? 'INCLUDED')));
        if (!in_array($billTaxTreatment, ['INCLUDED', 'EXCLUDED'], true)) {
            $billTaxTreatment = 'INCLUDED';
        }
        $productionUnitId = (int)($input['production_unit_id'] ?? 0);
        $submittedItems = $input['items'] ?? [];

        $scopedUnitId = function_exists('currentProductionUnitId') ? currentProductionUnitId() : null;
        if ($scopedUnitId !== null) {
            $productionUnitId = $scopedUnitId;
        }
        $productionUnit = $productionUnitId > 0
            ? Database::fetchOne("SELECT id, is_active, concern_id FROM production_units WHERE id = ?", [$productionUnitId])
            : null;
        $unitConcernId = (int)($productionUnit['concern_id'] ?? 0);
        $productionUnitMatchesConcern = $productionUnit
            && (int)$productionUnit['is_active'] === 1
            && ($unitConcernId === $activeConcernId || ($unitConcernId === 0 && $activeConcernId === 1));
        if (!$productionUnitMatchesConcern) {
            $productionUnit = Database::fetchOne(
                "SELECT id, is_active, concern_id FROM production_units
                 WHERE concern_id = ? AND is_active = 1 ORDER BY id ASC LIMIT 1",
                [$activeConcernId]
            );
            if (!$productionUnit && $activeConcernId === 1) {
                $productionUnit = Database::fetchOne(
                    "SELECT id, is_active, concern_id FROM production_units
                     WHERE concern_id IS NULL AND is_active = 1 ORDER BY id ASC LIMIT 1"
                );
            }
            if ($productionUnit) {
                $productionUnitId = (int)$productionUnit['id'];
            }
        }
        if (!$productionUnit || (int)$productionUnit['is_active'] !== 1) {
            throw new \DomainException('Select an active production unit for this bill.');
        }

        if (!in_array($buyerType, ['COMPANY', 'CUSTOMER'], true)) {
            throw new \DomainException('Select whether this bill is for a company or customer.');
        }
        if (($buyerType === 'COMPANY' && $companyName === '') || ($buyerType === 'CUSTOMER' && ($customerName === '' || $customerPhone === ''))) {
            $requiredMessage = $buyerType === 'COMPANY'
                ? 'Company name is required.'
                : 'Customer name and phone are required.';
            throw new \DomainException($requiredMessage);
        }
        $validPhone = static fn(string $phone): bool => $phone === '' || (bool)preg_match('/^\+?[0-9][0-9 ()-]{6,19}$/', $phone);
        $validGstin = static fn(string $gstin): bool => $gstin === '' || (bool)preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', strtoupper($gstin));
        if (
            ($buyerType === 'COMPANY' && (
                strlen($companyName) > 200 ||
                !$validPhone($companyPhone) || strlen($companyPhone) > 30 ||
                ($companyEmail !== '' && (!filter_var($companyEmail, FILTER_VALIDATE_EMAIL) || strlen($companyEmail) > 150)) ||
                !$validGstin($companyGstin) || strlen($companyGstin) > 30
            )) ||
            ($buyerType === 'CUSTOMER' && (
                strlen($customerName) > 150 || !$validPhone($customerPhone) || strlen($customerPhone) > 20 ||
                !$validGstin($customerGstin) || strlen($customerGstin) > 30 ||
                strlen($customerCity) > 100 || strlen($customerState) > 100
            ))
        ) {
            throw new \DomainException('Check the company or customer contact details, phone, email, and GSTIN.');
        }
        $companyGstin = strtoupper($companyGstin);
        $customerGstin = strtoupper($customerGstin);
        if ($buyerType === 'COMPANY') {
            $customerName = null;
            $customerPhone = null;
            $customerAddress = null;
            $customerCity = null;
            $customerState = null;
            $customerGstin = null;
        } else {
            $companyName = null;
            $companyAddress = null;
            $companyPhone = null;
            $companyEmail = null;
            $companyGstin = null;
        }
        $dateParts = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $billDate, $dateMatch) ? $dateMatch : null;
        if (!$dateParts || !checkdate((int)$dateParts[2], (int)$dateParts[3], (int)$dateParts[1])) {
            throw new \DomainException('The bill date is invalid.');
        }
        if (!in_array($paymentMethod, ['CASH', 'UPI', 'CASH_UPI', 'CARD', 'NET_BANKING', 'CREDIT'], true)) {
            throw new \DomainException('Select a valid payment method.');
        }
        $upiReference = trim((string)($input['upi_reference'] ?? ''));
        if (strlen($upiReference) > 150) {
            throw new \DomainException('UPI reference must be 150 characters or fewer.');
        }
        $paymentScreenshotFile = $files['upi_payment_screenshot'] ?? null;
        $hasPaymentScreenshot = is_array($paymentScreenshotFile)
            && ($paymentScreenshotFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasPaymentScreenshot) {
            if (!in_array($paymentMethod, ['UPI', 'CASH_UPI'], true)) {
                throw new \DomainException('A GPay screenshot can only be attached to a UPI payment.');
            }
            if (($paymentScreenshotFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new \DomainException('The GPay screenshot could not be uploaded. Please try again.');
            }
            if (empty($paymentScreenshotFile['tmp_name']) || (int)($paymentScreenshotFile['size'] ?? 0) > 5 * 1024 * 1024) {
                throw new \DomainException('Choose a valid GPay screenshot under 5 MB.');
            }
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $screenshotMime = $fileInfo->file($paymentScreenshotFile['tmp_name']);
            if (!in_array($screenshotMime, ['image/jpeg', 'image/png', 'image/webp', 'image/avif'], true)) {
                throw new \DomainException('The GPay proof must be a JPG, PNG, WEBP, or AVIF image.');
            }
        }

        $inventory = [];
        foreach ($this->getAvailableInventory($billId ?? 0, $productionUnitId, $activeConcernId) as $entry) {
            $inventory[(int)$entry['qc_item_id']] = $entry;
        }

        $canEditBillingPrice = $this->canEditBillingPrice();
        $itemPayload = [];
        $usedTags = [];
        $variantRequestedQuantities = [];
        foreach (is_array($submittedItems) ? $submittedItems : [] as $submitted) {
            if (!is_array($submitted)) {
                continue;
            }
            $qcItemId = (int)($submitted['qc_item_id'] ?? 0);
            $variantId = (int)($submitted['variant_id'] ?? 0);
            $rawTags = array_values(array_filter(array_map(
                static fn($tag): string => trim((string)$tag),
                (array)($submitted['tags'] ?? [])
            )));
            $submittedQty = max(count($rawTags), (int)($submitted['quantity'] ?? 0));
            $tags = array_values(array_unique($rawTags));
            if (!$tags) {
                continue;
            }
            $tags = array_values(array_unique($tags));
            natcasesort($tags);
            $tags = array_values($tags);
            $lineQty = max(count($tags), $submittedQty);

            if ($qcItemId > 0 && !isset($inventory[$qcItemId]) && $productionUnitId > 0) {
                foreach ($this->getAvailableInventory($billId ?? 0, 0, $activeConcernId) as $fallbackEntry) {
                    $inventory[(int)$fallbackEntry['qc_item_id']] = $fallbackEntry;
                }
            }

            if (($qcItemId === 0 || !isset($inventory[$qcItemId])) && $variantId > 0) {
                $varRow = Database::fetchOne(
                    "SELECT pv.*, p.name as product_name, p.hsn_code as prod_hsn, p.gst_percentage as prod_gst,
                            p.is_complementary as prod_is_comp,
                            COALESCE(p.concern_id, 1) AS product_concern_id,
                            product_concern.name AS product_concern_name,
                            sz.name as size_name, col.name as color_name
                     FROM product_variants pv
                     JOIN products p ON p.id = pv.product_id
                     LEFT JOIN concerns product_concern ON product_concern.id = COALESCE(p.concern_id, 1)
                     LEFT JOIN sizes sz ON sz.id = pv.size_id
                     LEFT JOIN colors col ON col.id = pv.color_id
                     WHERE pv.id = ?",
                    [$variantId]
                );
                if ($varRow && (int)$varRow['product_concern_id'] !== $activeConcernId) {
                    $billConcern = concernById($activeConcernId);
                    $productConcernName = (string)($varRow['product_concern_name'] ?? 'another concern');
                    $billConcernName = (string)($billConcern['name'] ?? ('Concern ' . $activeConcernId));
                    throw new \DomainException("{$varRow['product_name']} belongs to {$productConcernName}; this bill is for {$billConcernName}.");
                }
                $balRow = Database::fetchOne(
                    "SELECT COALESCE(SUM(quantity), 0) AS quantity
                     FROM stock_balances
                     WHERE variant_id = ? AND location_type = 'PRODUCTION_UNIT'
                       AND location_id = ? AND stock_state = 'AVAILABLE'",
                    [$variantId, $productionUnitId]
                );
                $availableVariantQty = (float)($balRow['quantity'] ?? 0);
                if ($availableVariantQty <= 0) {
                    [$sbConcernSql, $sbConcernParams] = $this->buildStockBalanceConcernFilter('sb', $activeConcernId);
                    $anyBalRow = Database::fetchOne(
                        "SELECT COALESCE(SUM(sb.quantity), 0) AS quantity
                         FROM stock_balances sb
                         WHERE sb.variant_id = ? AND sb.stock_state = 'AVAILABLE'{$sbConcernSql}",
                        array_merge([$variantId], $sbConcernParams)
                    );
                    $availableVariantQty = (float)($anyBalRow['quantity'] ?? 0);
                }
                if ($availableVariantQty <= 0) {
                    foreach ($this->getAvailableInventory($billId ?? 0, $productionUnitId, $activeConcernId) as $availEntry) {
                        if ((int)($availEntry['variant_id'] ?? 0) === $variantId) {
                            $availableVariantQty += count($availEntry['available_tags'] ?? []);
                        }
                    }
                }
                $requestedVariantQty = ($variantRequestedQuantities[$variantId] ?? 0) + $lineQty;
                if (!$varRow || $availableVariantQty < $requestedVariantQty) {
                    throw new \DomainException('Insufficient available stock for variant ' . ($varRow['variant_code'] ?? "ID $variantId") . '. Available: ' . $availableVariantQty);
                }
                $variantRequestedQuantities[$variantId] = $requestedVariantQty;
                $isComp = (!empty($varRow['is_complementary']) || !empty($varRow['prod_is_comp']));
                $varSellingPrice = max(0.0, (float)($varRow['selling_price'] ?? 0));
                if ($varSellingPrice <= 0) $varSellingPrice = (float)($varRow['mrp'] ?? 0);
                $stock = [
                    'qc_item_id' => 0,
                    'qc_batch_id' => 0,
                    'variant_id' => $variantId,
                    'product_name' => $varRow['product_name'],
                    'program_number' => '',
                    'sku' => '',
                    'size_name' => $varRow['size_name'] ?? 'STD',
                    'color_name' => $varRow['color_name'] ?? 'STD',
                    'mrp' => (float)$varRow['mrp'],
                    'unit_price' => $isComp ? 0.00 : $varSellingPrice,
                    'paid_unit_price' => $varSellingPrice,
                    'is_complementary' => $isComp ? 1 : 0,
                    'gst_percentage' => (float)($varRow['gst_rate'] ?? $varRow['prod_gst'] ?? 0),
                    'hsn_code' => (string)($varRow['hsn_code'] ?? $varRow['prod_hsn'] ?? '6109'),
                    'available_tags' => $tags,
                ];
                $availableTagMap = array_fill_keys(array_map('strtoupper', $tags), true);
            } else {
                if (!isset($inventory[$qcItemId])) {
                    throw new \DomainException('One or more selected items are no longer available.');
                }
                $stock = $inventory[$qcItemId];
                $availableTagMap = array_fill_keys(array_map('strtoupper', $stock['available_tags']), true);
            }

            // Check against Damages records (quarantined fabric rolls)
            $damagedCheckRows = Database::fetchAll(
                "SELECT rd.damage_number, rd.damage_reason, rd.qr_code, sr.roll_number
                 FROM roll_damages rd
                 LEFT JOIN seller_rolls sr ON sr.id = rd.seller_roll_id
                 WHERE rd.status NOT IN ('CANCELLED', 'REJECTED')
                   AND (rd.item_type IS NULL OR rd.item_type != 'PRODUCT' OR rd.variant_id IS NULL)"
            );
            $damagedLookup = [];
            foreach ($damagedCheckRows as $dCR) {
                if (!empty($dCR['qr_code'])) $damagedLookup[strtoupper(trim($dCR['qr_code']))] = $dCR;
                if (!empty($dCR['roll_number'])) $damagedLookup[strtoupper(trim($dCR['roll_number']))] = $dCR;
            }

            // Check against Outward & Dispatch to warehouse (skip batches/QRs received by the active concern itself)
            $activeCidPersist = $activeConcernId;
            $outwardCheckRows = Database::fetchAll(
                "SELECT po.outward_number, w.name as warehouse_name, w.concern_id as dest_concern_id, pb.status as batch_status, pbi.piece_tags
                 FROM production_batch_items pbi
                 JOIN production_batches pb ON pb.id = pbi.production_batch_id
                 JOIN production_outwards po ON po.production_batch_id = pb.id
                 LEFT JOIN warehouses w ON (w.id = po.warehouse_id OR w.id = pb.destination_warehouse_id)
                 WHERE (po.status IN ('DISPATCHED', 'RECEIVED') OR pb.status IN ('DISPATCHED', 'RECEIVED'))"
                . ($activeCidPersist > 0 ? " AND NOT (COALESCE(w.concern_id, 1) = " . $activeCidPersist . " AND pb.status = 'RECEIVED')" : "")
            );
            $outwardLookup = [];
            foreach ($outwardCheckRows as $oCR) {
                if (!empty($oCR['piece_tags'])) {
                    $decoded = json_decode($oCR['piece_tags'], true);
                    $tagList = is_array($decoded) ? $decoded : explode(',', $oCR['piece_tags']);
                    foreach ($tagList as $t) {
                        $tClean = strtoupper(trim((string)$t));
                        if ($tClean !== '') $outwardLookup[$tClean] = $oCR;
                    }
                }
            }
            $whQrCheck = Database::fetchAll(
                "SELECT wq.qr_code, w.name as warehouse_name
                 FROM warehouse_qr_codes wq
                 LEFT JOIN warehouses w ON w.id = wq.warehouse_id"
                . ($activeCidPersist > 0 ? " WHERE COALESCE(w.concern_id, 1) <> " . $activeCidPersist : "")
            );
            foreach ($whQrCheck as $wQC) {
                $tClean = strtoupper(trim((string)$wQC['qr_code']));
                if ($tClean !== '') $outwardLookup[$tClean] = ['outward_number' => 'WAREHOUSE_STOCK', 'warehouse_name' => $wQC['warehouse_name']];
            }

            foreach ($tags as $tag) {
                $normalized = strtoupper($tag);
                if (isset($damagedLookup[$normalized])) {
                    $d = $damagedLookup[$normalized];
                    throw new \DomainException("Cannot bill QR item '{$tag}'! It has been quarantined in Damages (Damage #{$d['damage_number']} — {$d['damage_reason']}).");
                }
                if (isset($outwardLookup[$normalized])) {
                    $o = $outwardLookup[$normalized];
                    throw new \DomainException("Cannot bill QR item '{$tag}'! It has already been outwarded to warehouse ({$o['warehouse_name']} under Outward #{$o['outward_number']}).");
                }
                $isBareVariantFallback = ((int)($stock['qc_item_id'] ?? 0) === 0 && preg_match('/^V0*[1-9]\d*$/i', $normalized));
                if (!isset($availableTagMap[$normalized]) || (!$isBareVariantFallback && isset($usedTags[$normalized]))) {
                    throw new \DomainException('A scanned QR code is unavailable or duplicated. Please scan the item again.');
                }
                if (!$isBareVariantFallback) {
                    $usedTags[$normalized] = true;
                }
            }

            $unitPrice = filter_var($submitted['unit_price'] ?? null, FILTER_VALIDATE_FLOAT);
            if (array_key_exists('discount_percentage', $submitted) && trim((string)$submitted['discount_percentage']) !== '') {
                $submittedDiscount = filter_var($submitted['discount_percentage'], FILTER_VALIDATE_FLOAT);
                if ($submittedDiscount === false || $submittedDiscount < 0 || $submittedDiscount > 100) {
                    throw new \DomainException('Enter a valid numeric discount percentage between 0 and 100.');
                }
            }
            $rawHsnCode = trim((string)($submitted['hsn_code'] ?? ''));
            if ($rawHsnCode === '') {
                $rawHsnCode = trim((string)($stock['hsn_code'] ?? '6109'));
            }
            if ($rawHsnCode === '') {
                $rawHsnCode = '6109';
            }
            $hsnCode = preg_replace('/[\s.\/-]+/', '', $rawHsnCode);
            if ($hsnCode === null) {
                $hsnCode = $rawHsnCode;
            }
            $gstType = strtoupper(trim((string)($submitted['gst_type'] ?? 'BOTH')));
            $taxInputType = strtoupper(trim((string)($submitted['tax_input_type'] ?? 'PERCENT')));
            $itemTaxTreatment = strtoupper(trim((string)($submitted['tax_treatment'] ?? $billTaxTreatment)));
            if (!in_array($itemTaxTreatment, ['INCLUDED', 'EXCLUDED'], true)) {
                $itemTaxTreatment = $billTaxTreatment;
            }
            $validGstTypes = ['SGST', 'IGST', 'CGST', 'BOTH', 'EXEMPTED'];
            $validTaxInputTypes = ['PERCENT', 'FIXED'];
            $hasComponentRates = array_key_exists('sgst_rate', $submitted)
                || array_key_exists('cgst_rate', $submitted)
                || array_key_exists('igst_rate', $submitted);
            $enteredGstRate = null;
            if ($hasComponentRates) {
                $sgstRate = filter_var($submitted['sgst_rate'] ?? 0, FILTER_VALIDATE_FLOAT);
                $cgstRate = filter_var($submitted['cgst_rate'] ?? 0, FILTER_VALIDATE_FLOAT);
                $igstRate = filter_var($submitted['igst_rate'] ?? 0, FILTER_VALIDATE_FLOAT);
            } else {
                $enteredGstRate = filter_var($submitted['gst_percentage'] ?? 0, FILTER_VALIDATE_FLOAT);
                $sgstRate = $cgstRate = $igstRate = 0.0;
                if ($enteredGstRate !== false) {
                    if ($gstType === 'BOTH') {
                        $sgstRate = $cgstRate = $enteredGstRate / 2;
                    } elseif ($gstType === 'SGST') {
                        $sgstRate = $enteredGstRate;
                    } elseif ($gstType === 'CGST') {
                        $cgstRate = $enteredGstRate;
                    } elseif ($gstType === 'IGST') {
                        $igstRate = $enteredGstRate;
                    }
                }
            }
            if ($unitPrice === false || $unitPrice < 0) {
                throw new \DomainException('Enter a valid non-negative item price.');
            }
            if (!preg_match('/^(?:[0-9]{4}|[0-9]{6}|[0-9]{8})$/', $hsnCode)) {
                throw new \DomainException('The HSN code must contain 4, 6, or 8 digits.');
            }
            if (
                !in_array($gstType, $validGstTypes, true) ||
                !in_array($taxInputType, $validTaxInputTypes, true) ||
                (!$hasComponentRates && $enteredGstRate === false) ||
                $sgstRate === false || $cgstRate === false || $igstRate === false ||
                min($sgstRate, $cgstRate, $igstRate) < 0 ||
                ($taxInputType === 'PERCENT' && ($sgstRate + $cgstRate + $igstRate) > 100)
            ) {
                throw new \DomainException('A GST rate or tax type is invalid.');
            }

            if ($gstType === 'EXEMPTED') {
                $sgstRate = $cgstRate = $igstRate = 0.0;
            } elseif ($gstType === 'SGST') {
                $cgstRate = $igstRate = 0.0;
            } elseif ($gstType === 'CGST') {
                $sgstRate = $igstRate = 0.0;
            } elseif ($gstType === 'IGST') {
                $sgstRate = $cgstRate = 0.0;
            } else {
                $igstRate = 0.0;
            }

            $compMode = strtoupper(trim((string)($submitted['complementary_charge_mode'] ?? '')));
            $sourceIsComp = !empty($stock['is_complementary']);
            if ($sourceIsComp) {
                $isPaidComplementary = ($compMode === 'PAY');
                $isComplementary = !$isPaidComplementary;
            } else {
                $isComplementary = $canEditBillingPrice ? !empty($submitted['is_complementary']) : false;
            }

            if ($isComplementary) {
                $unitPrice = 0.00;
            } elseif ($sourceIsComp && $compMode === 'PAY') {
                $configuredPaid = (float)($stock['paid_unit_price'] ?? 0);
                if ($configuredPaid <= 0) {
                    $configuredPaid = (float)($stock['mrp'] ?? 0);
                }
                if (!$canEditBillingPrice || (float)$unitPrice <= 0) {
                    $unitPrice = $configuredPaid;
                }
            } elseif (!$canEditBillingPrice) {
                $lockedPrice = (float)($stock['unit_price'] ?? 0);
                $firstTagCode = !empty($tags[0]) ? strtoupper(trim((string)$tags[0])) : '';
                if ($firstTagCode !== '') {
                    try {
                        Database::ensureColumn('product_price_logs', 'dont_affect_old_qr', 'TINYINT(1) DEFAULT 0');
                        $qrStamped = Database::fetchOne(
                            "SELECT COALESCE(NULLIF(qri.selling_price, 0), qrg.selling_price) AS selling_price
                             FROM qr_generation_items qri
                             JOIN qr_generations qrg ON qrg.id = qri.generation_id
                             WHERE UPPER(TRIM(qri.qr_code)) = ? LIMIT 1",
                            [$firstTagCode]
                        );
                        $vIdForLock = (int)($stock['variant_id'] ?? $variantId ?? 0);
                        $latestPriceLog = $vIdForLock > 0
                            ? Database::fetchOne("SELECT dont_affect_old_qr FROM product_price_logs WHERE variant_id = ? ORDER BY id DESC LIMIT 1", [$vIdForLock])
                            : null;
                        if ($qrStamped && !empty($qrStamped['selling_price']) && $latestPriceLog && !empty($latestPriceLog['dont_affect_old_qr'])) {
                            $lockedPrice = (float)$qrStamped['selling_price'];
                        }
                    } catch (\Throwable $e) {
                        // Fall back to catalog/stock unit_price
                    }
                }
                $unitPrice = $lockedPrice;
            }

            $itemPayload[] = [
                'stock' => $stock,
                'tags' => $tags,
                'quantity' => $lineQty,
                'selected_qr_generation_id' => !empty($submitted['selected_qr_generation_id']) ? (int)$submitted['selected_qr_generation_id'] : null,
                'unit_price' => round((float)$unitPrice, 2),
                'is_complementary' => $isComplementary ? 1 : 0,
                'is_coupon_product' => !empty($submitted['is_coupon_product']) ? 1 : 0,
                'hsn_code' => $hsnCode,
                'gst_type' => $gstType,
                'tax_input_type' => $taxInputType,
                'tax_treatment' => $itemTaxTreatment,
                'sgst_rate' => round((float)$sgstRate, 3),
                'cgst_rate' => round((float)$cgstRate, 3),
                'igst_rate' => round((float)$igstRate, 3),
            ];
        }
        if (!$itemPayload) {
            throw new \DomainException('Scan at least one available Production Inventory QR item.');
        }

        $totals = [
            'gross_amount' => 0.0, 'discount_amount' => 0.0, 'subtotal' => 0.0,
            'cgst_amount' => 0.0, 'sgst_amount' => 0.0, 'igst_amount' => 0.0,
            'tax_amount' => 0.0, 'total_amount' => 0.0,
        ];
        foreach ($itemPayload as &$item) {
            $stock = $item['stock'];
            $qty = $item['quantity'];
            $mrp = max(0, (float)$stock['mrp']);
            $gross = round($mrp * $qty, 2);

            $amounts = self::calculateBillItemAmounts($item, $mrp);
            $item['gst_percentage'] = ($item['tax_input_type'] === 'PERCENT')
                ? round($item['cgst_rate'] + $item['sgst_rate'] + $item['igst_rate'], 3)
                : 0.0;
            $item['amounts'] = $amounts;

            $totals['gross_amount'] += $gross;
            $totals['discount_amount'] += $amounts['discount_amount'];
            $totals['subtotal'] += $amounts['taxable_amount'];
            $totals['cgst_amount'] += $amounts['cgst_amount'];
            $totals['sgst_amount'] += $amounts['sgst_amount'];
            $totals['igst_amount'] += $amounts['igst_amount'];
            $totals['tax_amount'] += $amounts['tax_amount'];
            $totals['total_amount'] += $amounts['total_amount'];
        }
        unset($item);
        $taxType = count(array_unique(array_column($itemPayload, 'gst_type'))) === 1
            && $itemPayload[0]['gst_type'] === 'IGST'
            ? 'IGST'
            : 'CGST_SGST';
        $uniqueTreatments = array_values(array_unique(array_column($itemPayload, 'tax_treatment')));
        $savedTaxTreatment = count($uniqueTreatments) === 1 ? $uniqueTreatments[0] : $billTaxTreatment;
        foreach ($totals as &$amount) {
            $amount = round($amount, 2);
        }
        unset($amount);

        // Coupon validation & discount application
        $appliedCouponCode = strtoupper(trim((string)($input['applied_coupon_code'] ?? '')));
        $couponApplyMode = strtoupper(trim((string)($input['coupon_apply_mode'] ?? 'DIRECT')));
        if (!in_array($couponApplyMode, ['DIRECT', 'PRODUCT_BUY'], true)) {
            $couponApplyMode = 'DIRECT';
        }
        $appliedCouponId = null;
        $couponDiscountAmount = 0.0;
        if ($appliedCouponCode !== '') {
            $couponRow = Database::fetchOne(
                "SELECT * FROM pos_coupons WHERE coupon_code = ? LIMIT 1",
                [$appliedCouponCode]
            );
            if (!$couponRow) {
                throw new \DomainException("Coupon '{$appliedCouponCode}' was not found.");
            }
            $isSameBillRedeem = ($billId !== null && (int)($couponRow['redeemed_bill_id'] ?? 0) === $billId);
            if ($couponRow['status'] !== 'ACTIVE' && !$isSameBillRedeem) {
                throw new \DomainException("Coupon '{$appliedCouponCode}' is {$couponRow['status']} and cannot be applied.");
            }
            $cMaxUses = (int)($couponRow['max_uses'] ?? 0);
            $cUsedCount = (int)($couponRow['used_count'] ?? 0);
            if (!$isSameBillRedeem && $cMaxUses > 0 && $cUsedCount >= $cMaxUses) {
                throw new \DomainException("Coupon '{$appliedCouponCode}' has reached its maximum usage limit.");
            }
            if (!empty($couponRow['expires_at']) && $couponRow['expires_at'] < date('Y-m-d')) {
                throw new \DomainException("Coupon '{$appliedCouponCode}' has expired.");
            }
            $cVal = (float)($couponRow['discount_value'] ?? 0);
            $cType = strtoupper((string)$couponRow['discount_type']);
            $minRedeem = (float)($couponRow['min_redemption_amount'] ?? 0);
            $requiredTotal = max($minRedeem, $cType === 'FIXED' ? $cVal : 0.0);

            if ($couponApplyMode === 'PRODUCT_BUY') {
                // Only items marked as New Product (Use Coupon) receive the coupon discount;
                // remaining balance (e.g. ₹600 product - ₹500 coupon = ₹100) stays added to the bill automatically.
                $extraProductAmount = 0.0;
                foreach ($itemPayload as $it) {
                    if (!empty($it['is_coupon_product'])) {
                        $extraProductAmount += (float)$it['amounts']['total_amount'];
                    }
                }
                if ($extraProductAmount <= 0) {
                    throw new \DomainException("Product Buy coupon '{$appliedCouponCode}' requires scanning or selecting a New Product (Use Coupon).");
                }
                if ($minRedeem > 0 && $totals['total_amount'] < $minRedeem) {
                    throw new \DomainException('Bill total must reach ₹' . number_format($minRedeem, 2) . ' to apply this coupon.');
                }
                $couponDiscountAmount = $cType === 'PERCENT'
                    ? round($extraProductAmount * ($cVal / 100), 2)
                    : round(min($extraProductAmount, $cVal), 2);
            } else {
                if ($requiredTotal > 0 && $totals['total_amount'] < $requiredTotal) {
                    throw new \DomainException('Bill total must reach ₹' . number_format($requiredTotal, 2) . ' to apply this coupon.');
                }
                $couponDiscountAmount = $cType === 'PERCENT'
                    ? round($totals['total_amount'] * ($cVal / 100), 2)
                    : round(min($totals['total_amount'], $cVal), 2);
            }

            $appliedCouponId = (int)$couponRow['id'];
            $appliedCouponCode = (string)$couponRow['coupon_code'];
        }

        // Apply Exchange Return Credit (GST-inclusive original POS selling price)
        $replacementTotal = $totals['total_amount'];
        $exchangeCreditApplied = 0.0;
        $storeCreditGenerated = 0.0;
        if ($isExchangeBill) {
            if ($replacementTotal <= 0) {
                throw new \DomainException('Replacement items must have a positive value for an exchange bill.');
            }
            $exchangeCreditApplied = round(min($returnCreditTotal, $replacementTotal), 2);
            $storeCreditGenerated = round(max(0.0, $returnCreditTotal - $replacementTotal), 2);
            $totals['total_amount'] = round(max(0.0, $replacementTotal - $exchangeCreditApplied), 2);
        } elseif ($totals['total_amount'] <= 0) {
            throw new \DomainException('Cannot create a POS bill with ₹0.00 total amount. Please add at least one chargeable item.');
        }

        $rawDiscount = $existingBillConcern['bill_discount_amount'] ?? 0;
        if ($this->canEditBillingPrice()) {
            $rawDiscount = $input['bill_discount_amount'] ?? $rawDiscount;
        }
        if ($rawDiscount === '') {
            $rawDiscount = 0;
        }
        if (!is_scalar($rawDiscount) || !preg_match('/^\d+(?:\.\d{1,2})?$/D', (string)$rawDiscount)) {
            throw new DomainException('Enter a bill discount with up to two decimal places.');
        }
        $billDiscount = (float)$rawDiscount;
        if ($billDiscount > 0 && $billDiscount >= round($totals['total_amount'], 2)) {
            throw new DomainException('The bill discount must be less than the payable balance.');
        }
        $totalTaxableReduction = round(max(0.0, $couponDiscountAmount + $billDiscount), 2);
        if ($totalTaxableReduction > 0 && $totals['subtotal'] > 0) {
            $reducedTaxable = round(max(0.0, $totals['subtotal'] - $totalTaxableReduction), 2);
            $ratio = $reducedTaxable / $totals['subtotal'];
            $totals['cgst_amount'] = round($totals['cgst_amount'] * $ratio, 2);
            $totals['sgst_amount'] = round($totals['sgst_amount'] * $ratio, 2);
            $totals['igst_amount'] = round($totals['igst_amount'] * $ratio, 2);
            $totals['tax_amount'] = round($totals['cgst_amount'] + $totals['sgst_amount'] + $totals['igst_amount'], 2);
            $totals['subtotal'] = $reducedTaxable;
            $totals['total_amount'] = round($totals['subtotal'] + $totals['tax_amount'], 2);
        } else {
            $totals['total_amount'] = round($totals['total_amount'] - $billDiscount, 2);
        }
        $netBillTotal = (float)$totals['total_amount'];
        $requestedPaymentStatus = strtoupper(trim((string)($input['payment_status'] ?? 'PAID')));
        if (!in_array($requestedPaymentStatus, ['PAID', 'COD'], true)) {
            $requestedPaymentStatus = 'PAID';
        }

        if ($netBillTotal <= 0.0 && $isExchangeBill) {
            $paymentStatus = 'PAID';
            $paidAmount = 0.0;
            $remainingAmount = 0.0;
            $upiReference = '';
        } elseif ($requestedPaymentStatus === 'COD') {
            $paymentStatus = 'COD';
            $rawPaidAmount = trim((string)($input['paid_amount'] ?? '0'));
            $parsedPaidAmount = filter_var($rawPaidAmount === '' ? '0' : $rawPaidAmount, FILTER_VALIDATE_FLOAT);
            if ($parsedPaidAmount === false || $parsedPaidAmount < 0) {
                throw new \DomainException('Enter a valid non-negative COD paid amount.');
            }
            if ((float)$parsedPaidAmount > $netBillTotal + 0.01) {
                throw new \DomainException('COD paid amount cannot exceed the bill total.');
            }
            $paidAmount = min($netBillTotal, round((float)$parsedPaidAmount, 2));
            $remainingAmount = round(max(0.0, $netBillTotal - $paidAmount), 2);
        } elseif ($paymentMethod === 'CREDIT') {
            $paymentStatus = 'PENDING';
            $paidAmount = 0.0;
            $remainingAmount = $netBillTotal;
        } else {
            $paymentStatus = 'PAID';
            $paidAmount = $netBillTotal;
            $remainingAmount = 0.0;
        }

        $effectivePayableTarget = $paymentStatus === 'COD' ? $paidAmount : $netBillTotal;

        if ($effectivePayableTarget > 0 && in_array($paymentMethod, ['UPI', 'CASH_UPI'], true) && $upiReference === '') {
            throw new \DomainException('Enter the UPI reference for this payment.');
        }

        $cashAmount = 0.0;
        $upiAmount = 0.0;
        if ($effectivePayableTarget <= 0) {
            $cashAmount = 0.0;
            $upiAmount = 0.0;
        } elseif ($paymentMethod === 'CASH') {
            $cashAmount = $effectivePayableTarget;
        } elseif ($paymentMethod === 'UPI') {
            $upiAmount = $effectivePayableTarget;
        } elseif ($paymentMethod === 'CASH_UPI') {
            $cashInput = filter_var($input['cash_amount'] ?? null, FILTER_VALIDATE_FLOAT);
            $upiInput = filter_var($input['upi_amount'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($cashInput === false || $upiInput === false || $cashInput < 0 || $upiInput < 0) {
                throw new \DomainException('Enter valid non-negative cash and UPI amounts.');
            }
            $cashAmount = round((float)$cashInput, 2);
            $upiAmount = round((float)$upiInput, 2);
            if (abs(($cashAmount + $upiAmount) - $effectivePayableTarget) > 0.01) {
                $targetLabel = $paymentStatus === 'COD' ? 'the COD paid amount' : 'the bill total';
                throw new \DomainException("Cash and UPI amounts must add up to {$targetLabel}.");
            }
        }

        $staffId = (int)($input['staff_id'] ?? (Auth::id() ?? 0));
        $staffName = trim((string)($input['staff_name'] ?? ''));
        if ($staffId > 0 && empty($staffName)) {
            $u = Database::fetchOne("SELECT full_name FROM users WHERE id = ?", [$staffId]);
            $staffName = $u['full_name'] ?? '';
        }
        $rawCashGiven = trim((string)($input['cash_given'] ?? ''));
        $rawChangeReturned = trim((string)($input['change_returned'] ?? ''));
        if ($paymentMethod === 'CASH' && $paymentStatus === 'PAID' && $netBillTotal > 0 && $rawCashGiven === '') {
            throw new \DomainException('Please enter the Cash Given by Customer amount.');
        }
        if ($rawCashGiven !== '' && $effectivePayableTarget > 0) {
            $parsedCashGiven = filter_var($rawCashGiven, FILTER_VALIDATE_FLOAT);
            if ($parsedCashGiven === false || $parsedCashGiven < 0) {
                throw new \DomainException('Cash given by customer must be a valid non-negative number.');
            }
            $cashGiven = round((float)$parsedCashGiven, 2);
            if ($paymentMethod === 'CASH' && $paymentStatus === 'PAID' && $netBillTotal > 0 && ($cashGiven + 0.01) < $netBillTotal) {
                throw new \DomainException('Cash Given by Customer cannot be less than the total bill amount.');
            }
        } else {
            $cashGiven = 0.0;
        }
        if ($rawChangeReturned !== '' && $effectivePayableTarget > 0) {
            $parsedChangeReturned = filter_var($rawChangeReturned, FILTER_VALIDATE_FLOAT);
            if ($parsedChangeReturned === false || $parsedChangeReturned < 0) {
                throw new \DomainException('Change to return must be a valid non-negative number.');
            }
            $changeReturned = round((float)$parsedChangeReturned, 2);
        } else {
            $changeReturned = 0.0;
        }

        $existingBill = $billId !== null
            ? Database::fetchOne("SELECT upi_payment_screenshot_url FROM production_bills WHERE id = ?", [$billId])
            : null;
        $upiPaymentScreenshotUrl = ($effectivePayableTarget > 0 && in_array($paymentMethod, ['UPI', 'CASH_UPI'], true))
            ? ($existingBill['upi_payment_screenshot_url'] ?? null)
            : null;
        if ($hasPaymentScreenshot && $effectivePayableTarget > 0) {
            $upiPaymentScreenshotUrl = CloudinaryService::upload(
                $paymentScreenshotFile,
                'grm_inventory/production/billing/payment_proofs',
                'image'
            );
            if (!$upiPaymentScreenshotUrl) {
                throw new \DomainException('The GPay screenshot could not be saved. Please try again.');
            }
        }

        $isDirectBill = !empty($input['is_direct_bill']) ? 1 : 0;
        $destinationConcernId = ($buyerType === 'COMPANY' && !empty($input['destination_concern_id'])) ? (int)$input['destination_concern_id'] : null;
        Database::ensureColumn('production_bills', 'destination_concern_id', 'INT NULL DEFAULT NULL');
        $header = [
            $productionUnitId,
            $buyerType,
            $companyName,
            $companyAddress,
            $companyPhone,
            $companyEmail,
            $companyGstin,
            $customerName,
            $customerPhone,
            $customerAddress,
            $customerCity,
            $customerState,
            $customerGstin,
            $billDate,
            $paymentMethod,
            $isDirectBill,
            $isExchangeBill,
            $paymentStatus,
            $paidAmount,
            $remainingAmount,
            $taxType,
            $savedTaxTreatment,
            $cashAmount,
            $upiAmount,
            $upiReference,
            $upiPaymentScreenshotUrl,
            $totals['gross_amount'],
            $totals['discount_amount'],
            $totals['subtotal'],
            $totals['cgst_amount'],
            $totals['sgst_amount'],
            $totals['igst_amount'],
            $totals['tax_amount'],
            $totals['total_amount'],
            trim((string)($input['notes'] ?? '')),
            $cashGiven,
            $changeReturned,
            $staffId > 0 ? $staffId : null,
            $staffName ?: null,
            $appliedCouponId,
            $appliedCouponCode !== '' ? $appliedCouponCode : null,
            $couponDiscountAmount,
            $exchangeCreditApplied,
            $couponApplyMode,
        ];

        if (!class_exists('CashFlowService')) {
            require_once BASE_PATH . '/app/Services/CashFlowService.php';
        }
        CashFlowService::ensureSchema();

        Database::beginTransaction();
        try {
            $billNumber = '';
            if ($billId === null) {
                $activeConcern = concernById($activeConcernId) ?: currentConcern();
                $billNumber = SettingsService::generateNextPosBillNumber($activeConcern);
                Database::execute(
                    "INSERT INTO production_bills
                     (concern_id, destination_concern_id, bill_number, source_return_id, source_return_number, production_unit_id, buyer_type, company_name, company_address, company_phone, company_email, company_gstin,
                      customer_name, customer_phone, customer_address, customer_city, customer_state, customer_gstin,
                      bill_date, payment_method, is_direct_bill, is_exchange_bill, payment_status, paid_amount, remaining_amount, tax_type, tax_treatment, cash_amount, upi_amount, upi_reference,
                      upi_payment_screenshot_url,
                      gross_amount, discount_amount, subtotal, cgst_amount, sgst_amount, igst_amount, tax_amount,
                      total_amount, notes, cash_given, change_returned, staff_id, staff_name, applied_coupon_id, applied_coupon_code, coupon_discount_amount, exchange_credit_amount, coupon_apply_mode, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    array_merge([$activeConcernId, $destinationConcernId, $billNumber, $sourceReturnId, $sourceReturnNumber], $header, [(int)(Auth::id() ?? 0) ?: null])
                );
                $billId = (int)Database::lastInsertId();
            } else {
                $prevCouponRow = Database::fetchOne("SELECT bill_number, applied_coupon_id FROM production_bills WHERE id = ?", [$billId]);
                $billNumber = (string)($prevCouponRow['bill_number'] ?? ('BILL-' . $billId));
                $prevCouponId = (int)($prevCouponRow['applied_coupon_id'] ?? 0);
                if ($prevCouponId > 0 && $prevCouponId !== (int)$appliedCouponId) {
                    Database::execute(
                        "UPDATE pos_coupons SET status = 'ACTIVE', redeemed_bill_id = NULL, redeemed_at = NULL WHERE id = ? AND redeemed_bill_id = ?",
                        [$prevCouponId, $billId]
                    );
                }
                Database::execute(
                    "UPDATE production_bills SET destination_concern_id = ?, production_unit_id = ?, buyer_type = ?, company_name = ?, company_address = ?, company_phone = ?, company_email = ?,
                     company_gstin = ?, customer_name = ?, customer_phone = ?, customer_address = ?, customer_city = ?,
                     customer_state = ?, customer_gstin = ?, bill_date = ?, payment_method = ?, is_direct_bill = ?, is_exchange_bill = ?, payment_status = ?,
                     paid_amount = ?, remaining_amount = ?,
                     tax_type = ?, tax_treatment = ?, cash_amount = ?, upi_amount = ?, upi_reference = ?, upi_payment_screenshot_url = ?,
                     gross_amount = ?, discount_amount = ?,
                     subtotal = ?, cgst_amount = ?, sgst_amount = ?, igst_amount = ?, tax_amount = ?, total_amount = ?, notes = ?,
                     cash_given = ?, change_returned = ?, staff_id = ?, staff_name = ?,
                     applied_coupon_id = ?, applied_coupon_code = ?, coupon_discount_amount = ?, exchange_credit_amount = ?, coupon_apply_mode = ?
                     WHERE id = ?",
                    array_merge([$destinationConcernId], $header, [$billId])
                );
                // Restore exact lot balances for previous items before replacing them on edit
                $this->restoreBillStock($billId, $productionUnitId, 'PRODUCTION_BILL_EDIT_RESTORE', "Restored stock on edit of Bill #{$billId}");
                try {
                    Database::execute("DELETE FROM production_bill_item_lots WHERE bill_id = ?", [$billId]);
                } catch (\Throwable $e) {}
                Database::execute("DELETE FROM production_bill_items WHERE bill_id = ?", [$billId]);
                Database::execute("DELETE FROM production_bill_item_tags WHERE bill_id = ?", [$billId]);
            }

            $customerChannel = trim((string)($_POST['customer_channel'] ?? ''));
            if ($buyerType !== 'CUSTOMER' || $customerChannel === '') {
                $customerChannel = null;
            } else {
                $customerChannel = mb_substr($customerChannel, 0, 120);
            }
            try {
                Database::execute(
                    "UPDATE production_bills SET bill_discount_amount = ?, customer_channel = ? WHERE id = ?",
                    [$billDiscount, $customerChannel, $billId]
                );
            } catch (\Throwable $e) {
                Database::execute(
                    "UPDATE production_bills SET bill_discount_amount = ? WHERE id = ?",
                    [$billDiscount, $billId]
                );
            }
            foreach ($itemPayload as $item) {
                $stock = $item['stock'];
                $amounts = $item['amounts'];
                Database::execute(
                    "INSERT INTO production_bill_items
                     (bill_id, qc_item_id, variant_id, product_name, sku, size_name, color_name, quantity, mrp,
                      unit_price, is_complementary, hsn_code, discount_percentage, discount_amount, gst_percentage, gst_type, tax_input_type, tax_treatment,
                      sgst_rate, cgst_rate, igst_rate, taxable_amount, cgst_amount, sgst_amount, igst_amount,
                      tax_amount, total_amount)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $billId, $stock['qc_item_id'], $stock['variant_id'] ?: null,
                        $stock['product_name'], $stock['sku'], $stock['size_name'], $stock['color_name'],
                        $item['quantity'], $amounts['mrp'], $item['unit_price'],
                        $item['is_complementary'] ? 1 : 0, $item['hsn_code'],
                        $amounts['discount_percentage'],
                        $amounts['discount_amount'], $item['gst_percentage'], $item['gst_type'], $item['tax_input_type'], $item['tax_treatment'],
                        $item['sgst_rate'], $item['cgst_rate'], $item['igst_rate'], $amounts['taxable_amount'],
                        $amounts['cgst_amount'], $amounts['sgst_amount'], $amounts['igst_amount'],
                        $amounts['tax_amount'], $amounts['total_amount'],
                    ]
                );
                $billItemId = (int)Database::lastInsertId();
                $billTagCid = (int)($activeConcernId ?: (currentConcernId() ?: 1));
                foreach ($item['tags'] as $tag) {
                    if (preg_match('/^V0*[1-9]\d*$/i', trim((string)$tag))) {
                        continue;
                    }
                    Database::execute(
                        "INSERT INTO production_bill_item_tags (bill_id, concern_id, bill_item_id, qc_item_id, tag_code) VALUES (?, ?, ?, ?, ?)",
                        [$billId, $billTagCid, $billItemId, $stock['qc_item_id'], $tag]
                    );
                }

                // Inventory integration: Deduct FEFO -> FIFO lots (or preferred lot) and save lot trace for returns/edits
                $vId = (int)($stock['variant_id'] ?? 0);
                if ($vId > 0) {
                    try {
                        $remainingToDeduct = (float)$item['quantity'];
                        $preferredQrGenId = !empty($item['selected_qr_generation_id']) ? (int)$item['selected_qr_generation_id'] : null;
                        $billUid = (int)(Auth::id() ?? 0) ?: null;
                        $primaryLotResult = null;
                        $capturePrimary = static function (array $res) use (&$primaryLotResult): void {
                            if ($primaryLotResult === null && !empty($res['primary_qr_generation_id'])) {
                                $primaryLotResult = $res;
                            } elseif ($primaryLotResult === null && (!empty($res['primary_purchased_date']) || !empty($res['primary_expiry_date']))) {
                                $primaryLotResult = $res;
                            }
                        };

                        if ($preferredQrGenId !== null && $preferredQrGenId > 0 && $remainingToDeduct > 0) {
                            StockService::ensureLotSchema();
                            [$prefCidSql, $prefCidParams] = $this->buildStockBalanceConcernFilter('sb', $activeConcernId);
                            $prefRows = Database::fetchAll(
                                "SELECT slb.location_type, slb.location_id,
                                        LEAST(slb.quantity, sb.quantity) AS deductable_qty
                                 FROM stock_lot_balances slb
                                 JOIN stock_balances sb
                                   ON sb.variant_id = slb.variant_id
                                  AND sb.location_type = slb.location_type
                                  AND sb.location_id = slb.location_id
                                  AND sb.stock_state = slb.stock_state
                                 WHERE slb.variant_id = ?
                                   AND slb.qr_generation_id = ?
                                   AND slb.stock_state = 'AVAILABLE'
                                   AND slb.quantity > 0
                                   AND sb.quantity > 0{$prefCidSql}
                                 ORDER BY (slb.location_type = 'PRODUCTION_UNIT' AND slb.location_id = ?) DESC,
                                          (slb.location_type = 'PRODUCTION_UNIT') DESC,
                                          slb.id ASC",
                                array_merge([$vId, $preferredQrGenId], $prefCidParams, [$productionUnitId])
                            );
                            foreach ($prefRows as $pr) {
                                if ($remainingToDeduct <= 0) break;
                                $take = min((float)($pr['deductable_qty'] ?? 0), $remainingToDeduct);
                                if ($take > 0) {
                                    $resLot = StockService::decreaseForBillItem(
                                        $vId,
                                        (string)$pr['location_type'],
                                        (int)$pr['location_id'],
                                        $take,
                                        'PRODUCTION_SALE',
                                        $billId,
                                        $billItemId,
                                        $preferredQrGenId,
                                        $billUid,
                                        "Billed in Production Bill #{$billId}"
                                    );
                                    $capturePrimary($resLot);
                                    $remainingToDeduct -= $take;
                                }
                            }
                        }

                        if ($productionUnitId > 0 && $remainingToDeduct > 0) {
                            $puBal = StockService::getBalance($vId, 'PRODUCTION_UNIT', $productionUnitId, 'AVAILABLE');
                            if ($puBal > 0) {
                                $deductPu = min($puBal, $remainingToDeduct);
                                $resLot = StockService::decreaseForBillItem(
                                    $vId,
                                    'PRODUCTION_UNIT',
                                    $productionUnitId,
                                    $deductPu,
                                    'PRODUCTION_SALE',
                                    $billId,
                                    $billItemId,
                                    $preferredQrGenId,
                                    $billUid,
                                    "Billed in Production Bill #{$billId}"
                                );
                                $capturePrimary($resLot);
                                $remainingToDeduct -= $deductPu;
                            }
                        }
                        if ($remainingToDeduct > 0) {
                            [$sbDeductSql, $sbDeductParams] = $this->buildStockBalanceConcernFilter('sb', $activeConcernId);
                            $otherBalances = Database::fetchAll(
                                "SELECT sb.location_type, sb.location_id, sb.quantity
                                 FROM stock_balances sb
                                 WHERE sb.variant_id = ? AND sb.stock_state = 'AVAILABLE' AND sb.quantity > 0{$sbDeductSql}
                                 ORDER BY (sb.location_type = 'WAREHOUSE') DESC, sb.quantity DESC",
                                array_merge([$vId], $sbDeductParams)
                            );
                            foreach ($otherBalances as $ob) {
                                if ($remainingToDeduct <= 0) break;
                                $obQty = (float)$ob['quantity'];
                                $take = min($obQty, $remainingToDeduct);
                                if ($take > 0) {
                                    $resLot = StockService::decreaseForBillItem(
                                        $vId,
                                        (string)$ob['location_type'],
                                        (int)$ob['location_id'],
                                        $take,
                                        'PRODUCTION_SALE',
                                        $billId,
                                        $billItemId,
                                        $preferredQrGenId,
                                        $billUid,
                                        "Billed in Production Bill #{$billId}"
                                    );
                                    $capturePrimary($resLot);
                                    $remainingToDeduct -= $take;
                                }
                            }
                        }
                        if ($remainingToDeduct > 0 && $productionUnitId > 0) {
                            StockService::increase(
                                $vId,
                                'PRODUCTION_UNIT',
                                $productionUnitId,
                                'AVAILABLE',
                                $remainingToDeduct,
                                'QC_INSPECTION_PASSED',
                                'qc_items',
                                (int)$stock['qc_item_id'],
                                $billUid,
                                "Pre-bill sync for manufactured stock (Bill #{$billId})"
                            );
                            $resLot = StockService::decreaseForBillItem(
                                $vId,
                                'PRODUCTION_UNIT',
                                $productionUnitId,
                                $remainingToDeduct,
                                'PRODUCTION_SALE',
                                $billId,
                                $billItemId,
                                $preferredQrGenId,
                                $billUid,
                                "Billed in Production Bill #{$billId}"
                            );
                            $capturePrimary($resLot);
                        }
                        if ($primaryLotResult !== null) {
                            Database::execute(
                                "UPDATE production_bill_items
                                 SET qr_generation_id = ?, purchased_date = ?, expiry_date = ?
                                 WHERE id = ?",
                                [
                                    $primaryLotResult['primary_qr_generation_id'],
                                    $primaryLotResult['primary_purchased_date'],
                                    $primaryLotResult['primary_expiry_date'],
                                    $billItemId,
                                ]
                            );
                        }
                    } catch (Throwable $se) {
                        error_log("StockService production sync note: " . $se->getMessage());
                    }
                }
            }

            // Mark coupon usage atomically
            if ($appliedCouponId !== null) {
                $lockedCoupon = Database::fetchOne("SELECT id, status, max_uses, used_count, redeemed_bill_id FROM pos_coupons WHERE id = ? FOR UPDATE", [$appliedCouponId]);
                $cMax = (int)($lockedCoupon['max_uses'] ?? 0);
                $cUsed = (int)($lockedCoupon['used_count'] ?? 0);
                $alreadyAppliedHere = (!$isNewBill && (int)($lockedCoupon['redeemed_bill_id'] ?? 0) === $billId);
                if (!$lockedCoupon || (!$alreadyAppliedHere && ($lockedCoupon['status'] !== 'ACTIVE' || ($cMax > 0 && $cUsed >= $cMax)))) {
                    throw new RuntimeException('This coupon is no longer available or has reached its usage limit.');
                }
                if (!$alreadyAppliedHere) {
                    $newUsed = $cUsed + 1;
                    $nextSt = ($cMax > 0 && $newUsed >= $cMax) ? 'REDEEMED' : 'ACTIVE';
                    Database::execute(
                        "UPDATE pos_coupons SET used_count = ?, status = ?, redeemed_bill_id = ?, redeemed_at = NOW() WHERE id = ?",
                        [$newUsed, $nextSt, $billId, $appliedCouponId]
                    );
                }
            }

            // Record POS sale inflow in Cash Management when allocated to user/concern or an active shift is open
            $cashFlowEnabled = (function_exists('isSuperAdmin') && isSuperAdmin())
                || (function_exists('hasPermission') && (hasPermission('cash_flow', 'view') || hasPermission('cash_flow', 'create') || hasPermission('shop_cash', 'view') || hasPermission('shop_cash', 'create')))
                || (function_exists('hasConcernModule') && (hasConcernModule('production') || hasConcernModule('retail_pos') || hasConcernModule('expenses')))
                || CashFlowService::getActiveShift($activeConcernId) !== null;
            if ($cashFlowEnabled) {
                $billNoRow = $isNewBill ? $billNumber : (string)(Database::fetchColumn("SELECT bill_number FROM production_bills WHERE id = ?", [$billId]) ?: ('BILL-' . $billId));
                if (!$isNewBill) {
                    CashFlowService::clearSaleInflowByBill($billNoRow);
                }
                $partyLabel = $buyerType === 'COMPANY' ? ($companyName ?: 'Company') : ($customerName ?: 'Walk-in Customer');
                $actorUid = (int)(Auth::id() ?? 0) ?: 1;
                $cashIn = (float)($cashAmount ?? 0);
                $upiIn = (float)($upiAmount ?? 0);
                $paidIn = (float)($paidAmount ?? 0);

                if ($cashIn > 0 || $upiIn > 0) {
                    if ($cashIn > 0) {
                        CashFlowService::recordSaleInflow($activeConcernId, $cashIn, 'CASH', $billNoRow, $partyLabel, $actorUid);
                    }
                    if ($upiIn > 0) {
                        CashFlowService::recordSaleInflow($activeConcernId, $upiIn, 'UPI', $billNoRow, $partyLabel, $actorUid);
                    }
                } elseif ($paidIn > 0) {
                    CashFlowService::recordSaleInflow($activeConcernId, $paidIn, (string)$paymentMethod, $billNoRow, $partyLabel, $actorUid);
                }
            }

            Database::commit();

            return [
                'bill_id'                 => $billId,
                'bill_number'             => $billNumber,
                'replacement_total'       => $replacementTotal,
                'exchange_credit_applied' => $exchangeCreditApplied,
                'exchange_net_payable'    => $netBillTotal,
                'store_credit_generated'  => $storeCreditGenerated,
                'paid_amount'             => $paidAmount,
                'remaining_amount'        => $remainingAmount,
                'payment_status'          => $paymentStatus,
            ];
        } catch (Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Dynamic Billing Export (Preview / Printable PDF / Styled Excel .xls / CSV)
     * Respects active tab (normal, customer, company, exchange, direct, all), dates, status, search & concern.
     */
    public function exportDynamic(): void
    {
        if (!hasPermission('production_billing', 'view')) {
            Response::error(403, 'Access denied: You do not have permission to export Billing reports.');
            return;
        }

        self::ensureSchema();

        $activeCid = function_exists('currentConcernId') ? currentConcernId() : null;
        $isAdminUser = function_exists('isAdmin') && isAdmin();
        $requestedCid = isset($_GET['concern_id']) && $_GET['concern_id'] !== '' ? (int)$_GET['concern_id'] : null;

        if ($isAdminUser) {
            $concernId = $requestedCid !== null ? ($requestedCid > 0 ? $requestedCid : null) : ($activeCid ?: null);
        } else {
            $concernId = $activeCid ?: null;
        }

        $tab = strtolower(trim((string)($_GET['tab'] ?? 'direct')));
        if (!in_array($tab, ['normal', 'customer', 'company', 'exchange', 'direct', 'all'], true)) {
            $tab = 'all';
        }

        $startDate = trim((string)($_GET['start_date'] ?? ''));
        $endDate   = trim((string)($_GET['end_date'] ?? ''));
        if ($startDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = '';
        if ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) $endDate = '';
        if ($startDate !== '' && $endDate !== '' && $endDate < $startDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $paymentStatus = strtoupper(trim((string)($_GET['payment_status'] ?? '')));
        if (!in_array($paymentStatus, ['PAID', 'PENDING', 'COD'], true)) {
            $paymentStatus = '';
        }

        $search = trim((string)($_GET['search'] ?? ''));

        $where = [];
        $params = [];

        if ($concernId) {
            if ($concernId === 1) {
                $where[] = "(pb.concern_id = 1 OR pb.concern_id IS NULL)";
            } else {
                $where[] = "pb.concern_id = ?";
                $params[] = $concernId;
            }
        }

        if ($tab === 'normal') {
            $where[] = "COALESCE(pb.is_direct_bill, 0) = 0 AND COALESCE(pb.is_exchange_bill, 0) = 0";
        } elseif ($tab === 'customer') {
            $where[] = "COALESCE(pb.is_direct_bill, 0) = 0 AND pb.buyer_type = 'CUSTOMER'";
        } elseif ($tab === 'company') {
            $where[] = "COALESCE(pb.is_direct_bill, 0) = 0 AND pb.buyer_type = 'COMPANY'";
        } elseif ($tab === 'exchange') {
            $where[] = "COALESCE(pb.is_exchange_bill, 0) = 1";
        } elseif ($tab === 'direct') {
            $where[] = "COALESCE(pb.is_direct_bill, 0) = 1";
        }

        if ($startDate !== '') {
            $where[] = "pb.bill_date >= ?";
            $params[] = $startDate;
        }
        if ($endDate !== '') {
            $where[] = "pb.bill_date <= ?";
            $params[] = $endDate;
        }
        if ($paymentStatus !== '') {
            $where[] = "UPPER(COALESCE(pb.payment_status, 'PAID')) = ?";
            $params[] = $paymentStatus;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(pb.bill_number LIKE ? OR pb.customer_name LIKE ? OR pb.company_name LIKE ? OR pb.customer_phone LIKE ? OR pb.company_phone LIKE ? OR CAST(pb.total_amount AS CHAR) LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $bills = Database::fetchAll(
            "SELECT pb.id, pb.bill_number, pb.bill_date, pb.created_at, pb.buyer_type,
                    pb.customer_name, pb.customer_phone, pb.company_name, pb.company_phone,
                    pb.payment_method, pb.payment_status, pb.is_direct_bill, pb.is_exchange_bill,
                    pb.source_return_number, pb.cash_amount, pb.upi_amount, pb.upi_reference,
                    pb.subtotal, pb.tax_amount, pb.discount_amount, pb.bill_discount_amount, pb.coupon_discount_amount,
                    pb.exchange_credit_amount, pb.total_amount, pb.paid_amount, pb.remaining_amount,
                    c_con.code AS concern_code, c_con.name AS concern_name,
                    u.full_name AS created_by_name,
                    COALESCE(item_agg.line_count, 0) AS line_count,
                    COALESCE(item_agg.total_qty, 0) AS total_qty
             FROM production_bills pb
             LEFT JOIN concerns c_con ON c_con.id = COALESCE(pb.concern_id, 1)
             LEFT JOIN users u ON u.id = pb.created_by
             LEFT JOIN (
                 SELECT bill_id, COUNT(*) AS line_count, COALESCE(SUM(quantity), 0) AS total_qty
                 FROM production_bill_items
                 GROUP BY bill_id
             ) item_agg ON item_agg.bill_id = pb.id
             {$whereSql}
             ORDER BY pb.bill_date DESC, pb.id DESC",
            $params
        ) ?: [];

        $totals = [
            'bill_count'     => count($bills),
            'total_qty'      => 0,
            'subtotal'       => 0.0,
            'tax_amount'     => 0.0,
            'discount'       => 0.0,
            'total_amount'   => 0.0,
            'paid_amount'    => 0.0,
            'remaining'      => 0.0,
            'cash_paid'      => 0.0,
            'digital_paid'   => 0.0,
            'by_method'      => [],
        ];

        foreach ($bills as &$b) {
            $qty = (int)($b['total_qty'] ?? 0);
            $sub = (float)($b['subtotal'] ?? 0);
            $tax = (float)($b['tax_amount'] ?? 0);
            $disc = (float)($b['bill_discount_amount'] ?? 0) + (float)($b['discount_amount'] ?? 0) + (float)($b['coupon_discount_amount'] ?? 0);
            $tot = (float)($b['total_amount'] ?? 0);
            $paid = (float)($b['paid_amount'] ?? 0);
            $rem = (float)($b['remaining_amount'] ?? 0);
            $pm = strtoupper(trim((string)($b['payment_method'] ?? 'CASH'))) ?: 'CASH';
            $cashPart = (float)($b['cash_amount'] ?? 0);
            $upiPart  = (float)($b['upi_amount'] ?? 0);
            if ($cashPart <= 0 && $upiPart <= 0 && $paid > 0) {
                if ($pm === 'CASH') $cashPart = $paid;
                else $upiPart = $paid;
            }
            $b['computed_cash'] = $cashPart;
            $b['computed_digital'] = $upiPart;

            $totals['total_qty']    += $qty;
            $totals['subtotal']     += $sub;
            $totals['tax_amount']   += $tax;
            $totals['discount']     += $disc;
            $totals['total_amount'] += $tot;
            $totals['paid_amount']  += $paid;
            $totals['remaining']    += $rem;
            $totals['cash_paid']    += $cashPart;
            $totals['digital_paid'] += $upiPart;

            if (!isset($totals['by_method'][$pm])) {
                $totals['by_method'][$pm] = ['count' => 0, 'total' => 0.0, 'paid' => 0.0, 'cash' => 0.0, 'digital' => 0.0, 'pending' => 0.0];
            }
            $totals['by_method'][$pm]['count']++;
            $totals['by_method'][$pm]['total']   += $tot;
            $totals['by_method'][$pm]['paid']    += $paid;
            $totals['by_method'][$pm]['cash']    += $cashPart;
            $totals['by_method'][$pm]['digital'] += $upiPart;
            $totals['by_method'][$pm]['pending'] += $rem;
        }
        unset($b);

        $tabLabels = [
            'normal'   => 'Standard POS Bills',
            'customer' => 'Customer Bills',
            'company'  => 'Company (B2B) Bills',
            'exchange' => 'Exchange Bills',
            'direct'   => 'Direct Bills (Separated)',
            'all'      => 'All Production & POS Bills',
        ];
        $concernName = 'All Concerns';
        if ($concernId) {
            $conRow = Database::fetchOne("SELECT code, name FROM concerns WHERE id = ?", [$concernId]);
            if ($conRow) {
                $concernName = trim(($conRow['name'] ?? '') . (!empty($conRow['code']) ? ' (' . $conRow['code'] . ')' : ''));
            }
        }

        $sectionsSubmitted = !empty($_GET['sections_submitted']);
        $report = [
            'meta' => [
                'tab'           => $tab,
                'tab_label'     => $tabLabels[$tab] ?? 'Production Bills',
                'start_date'    => $startDate,
                'end_date'      => $endDate,
                'payment_status'=> $paymentStatus,
                'search'        => $search,
                'concern_name'  => $concernName,
                'generated_at'  => date('d M Y, h:i A'),
                'generated_by'  => (string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User'),
                'include_summary'=> $sectionsSubmitted ? !empty($_GET['include_summary']) : true,
                'include_bills'  => $sectionsSubmitted ? !empty($_GET['include_bills']) : true,
                'include_totals' => $sectionsSubmitted ? !empty($_GET['include_totals']) : true,
            ],
            'bills'  => $bills,
            'totals' => $totals,
        ];

        $company = class_exists('SettingsService') ? SettingsService::getGroup('company') : [];
        $format = strtolower(trim((string)($_GET['format'] ?? 'pdf')));

        if ($format === 'csv') {
            while (ob_get_level() > 0) @ob_end_clean();
            $fname = 'billing_' . $tab . '_export_' . date('Ymd_His') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $fname . '"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Bill #', 'Bill Date', 'Time', 'Category', 'Buyer Name', 'Phone', 'Qty', 'Payment Mode', 'Status', 'Taxable (INR)', 'Tax (INR)', 'Cash Paid (INR)', 'Digital/UPI (INR)', 'Total Bill (INR)', 'Collected (INR)', 'Pending (INR)', 'Concern']);
            foreach ($bills as $b) {
                $isCust = ($b['buyer_type'] ?? 'CUSTOMER') === 'CUSTOMER';
                $party = $isCust ? ($b['customer_name'] ?: 'Walk-in Customer') : ($b['company_name'] ?: 'Company');
                $phone = $isCust ? ($b['customer_phone'] ?: '-') : ($b['company_phone'] ?: '-');
                $cat = !empty($b['is_direct_bill']) ? 'Direct Bill' : (!empty($b['is_exchange_bill']) ? 'Exchange Bill' : ($isCust ? 'Customer' : 'Company'));
                fputcsv($out, [
                    $b['bill_number'],
                    $b['bill_date'],
                    !empty($b['created_at']) ? date('h:i A', strtotime($b['created_at'])) : '-',
                    $cat,
                    $party,
                    $phone,
                    (int)$b['total_qty'],
                    $b['payment_method'] ?? 'CASH',
                    $b['payment_status'] ?? 'PAID',
                    number_format((float)$b['subtotal'], 2, '.', ''),
                    number_format((float)$b['tax_amount'], 2, '.', ''),
                    number_format((float)$b['computed_cash'], 2, '.', ''),
                    number_format((float)$b['computed_digital'], 2, '.', ''),
                    number_format((float)$b['total_amount'], 2, '.', ''),
                    number_format((float)$b['paid_amount'], 2, '.', ''),
                    number_format((float)$b['remaining_amount'], 2, '.', ''),
                    $b['concern_code'] ?? 'MAIN',
                ]);
            }
            fclose($out);
            exit;
        }

        if ($format === 'excel' || $format === 'xls') {
            while (ob_get_level() > 0) @ob_end_clean();
            $fname = 'billing_' . $tab . '_export_' . date('Ymd_His') . '.xls';
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fname . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            echo "\xEF\xBB\xBF";
            include BASE_PATH . '/views/allmodules/billing/export_excel.php';
            exit;
        }

        Response::viewOnly('allmodules.billing.export_pdf', [
            'report'    => $report,
            'company'   => $company,
            'isPreview' => !empty($_GET['preview']),
            'autoPrint' => !empty($_GET['autoprint']),
        ]);
    }

    private function getCustomerChannels(?int $concernId = null): array
    {
        self::ensureSchema();
        $cid = $concernId ?: (int)(currentConcernId() ?: 1);
        $where = ($cid === 1) ? "(concern_id = 1 OR concern_id IS NULL)" : "concern_id = ?";
        $params = ($cid === 1) ? [] : [$cid];

        $rows = Database::fetchAll(
            "SELECT id, concern_id, name, tag_label, is_default, sort_order FROM pos_customer_channels WHERE {$where} ORDER BY sort_order ASC, id ASC",
            $params
        );

        if (empty($rows)) {
            $defaults = [
                ['name' => 'Direct Customer', 'tag_label' => null, 'is_default' => 1, 'sort_order' => 1],
                ['name' => 'Website Customer', 'tag_label' => 'Shipping & Payment', 'is_default' => 0, 'sort_order' => 2],
                ['name' => 'WhatsApp Customer', 'tag_label' => 'Shipping & Payment', 'is_default' => 0, 'sort_order' => 3],
            ];
            foreach ($defaults as $def) {
                Database::execute(
                    "INSERT INTO pos_customer_channels (concern_id, name, tag_label, is_default, sort_order) VALUES (?, ?, ?, ?, ?)",
                    [$cid, $def['name'], $def['tag_label'], $def['is_default'], $def['sort_order']]
                );
            }
            $rows = Database::fetchAll(
                "SELECT id, concern_id, name, tag_label, is_default, sort_order FROM pos_customer_channels WHERE {$where} ORDER BY sort_order ASC, id ASC",
                $params
            );
        }

        return $rows;
    }

    public function listCustomerChannels(): void
    {
        $cid = (int)(currentConcernId() ?: 1);
        Response::json([
            'success' => true,
            'channels' => $this->getCustomerChannels($cid),
        ]);
    }

    public function saveCustomerChannel(): void
    {
        self::ensureSchema();
        $cid = (int)(currentConcernId() ?: 1);
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $tagLabel = trim((string)($_POST['tag_label'] ?? ''));

        if ($name === '') {
            Response::json(['success' => false, 'message' => 'Channel name is required.'], 422);
            return;
        }
        $name = mb_substr($name, 0, 120);
        $tagLabel = $tagLabel !== '' ? mb_substr($tagLabel, 0, 120) : null;

        $where = ($cid === 1) ? "(concern_id = 1 OR concern_id IS NULL)" : "concern_id = ?";
        $dupParams = ($cid === 1) ? [$name, $id] : [$cid, $name, $id];
        $dup = Database::fetchOne(
            "SELECT id FROM pos_customer_channels WHERE {$where} AND LOWER(name) = LOWER(?) AND id <> ? LIMIT 1",
            $dupParams
        );
        if ($dup) {
            Response::json(['success' => false, 'message' => 'A channel with this name already exists.'], 422);
            return;
        }

        if ($id > 0) {
            $updateWhere = ($cid === 1) ? "id = ? AND (concern_id = 1 OR concern_id IS NULL)" : "id = ? AND concern_id = ?";
            $updateParams = ($cid === 1) ? [$name, $tagLabel, $id] : [$name, $tagLabel, $id, $cid];
            Database::execute(
                "UPDATE pos_customer_channels SET name = ?, tag_label = ? WHERE {$updateWhere}",
                $updateParams
            );
        } else {
            $maxOrderRow = Database::fetchOne(
                "SELECT COALESCE(MAX(sort_order), 0) AS max_ord FROM pos_customer_channels WHERE {$where}",
                ($cid === 1) ? [] : [$cid]
            );
            $nextOrder = (int)($maxOrderRow['max_ord'] ?? 0) + 1;
            Database::execute(
                "INSERT INTO pos_customer_channels (concern_id, name, tag_label, is_default, sort_order) VALUES (?, ?, ?, 0, ?)",
                [$cid, $name, $tagLabel, $nextOrder]
            );
            $id = (int)Database::lastInsertId();
        }

        $saved = Database::fetchOne("SELECT id, concern_id, name, tag_label, is_default, sort_order FROM pos_customer_channels WHERE id = ?", [$id]);
        Response::json([
            'success' => true,
            'channel' => $saved,
            'channels' => $this->getCustomerChannels($cid),
        ]);
    }

    public function deleteCustomerChannel(): void
    {
        self::ensureSchema();
        $cid = (int)(currentConcernId() ?: 1);
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Response::json(['success' => false, 'message' => 'Invalid channel ID.'], 422);
            return;
        }

        $channels = $this->getCustomerChannels($cid);
        if (count($channels) <= 1) {
            Response::json(['success' => false, 'message' => 'At least one customer channel must remain.'], 422);
            return;
        }

        $delWhere = ($cid === 1) ? "id = ? AND (concern_id = 1 OR concern_id IS NULL)" : "id = ? AND concern_id = ?";
        $delParams = ($cid === 1) ? [$id] : [$id, $cid];
        Database::execute("DELETE FROM pos_customer_channels WHERE {$delWhere}", $delParams);

        Response::json([
            'success' => true,
            'channels' => $this->getCustomerChannels($cid),
        ]);
    }
}

if (!class_exists('ProductionBillingController', false)) {
    class_alias('AllmodulesBillingController', 'ProductionBillingController');
}
