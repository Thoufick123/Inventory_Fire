<?php
/**
 * ReminderService
 * Tracks QR generation products with expiry dates and dynamically calculates
 * remaining days to expiry for the Expiry Reminders module & Admin dashboard.
 */

if (defined('BASE_PATH') && file_exists(BASE_PATH . '/app/Helpers/Database.php')) {
    require_once BASE_PATH . '/app/Helpers/Database.php';
}
if (defined('BASE_PATH') && file_exists(BASE_PATH . '/app/Services/SettingsService.php')) {
    require_once BASE_PATH . '/app/Services/SettingsService.php';
}
if (defined('BASE_PATH') && file_exists(BASE_PATH . '/app/Services/QrGenerationService.php')) {
    require_once BASE_PATH . '/app/Services/QrGenerationService.php';
}

class ReminderService {

    public const DEFAULT_THRESHOLD_DAYS = 30;
    private static ?bool $hasStockLotTable = null;
    private static array $alertCountCache = [];

    /**
     * Get the admin-configured dynamic reminder threshold in days.
     */
    public static function getThresholdDays(): int {
        $raw = 0;
        try {
            if (class_exists('SettingsService')) {
                $raw = (int)SettingsService::get('expiry_reminder_days', self::DEFAULT_THRESHOLD_DAYS);
            }
        } catch (\Throwable $e) {
            $raw = self::DEFAULT_THRESHOLD_DAYS;
        }
        if ($raw <= 0) {
            return self::DEFAULT_THRESHOLD_DAYS;
        }
        return max(1, min(365, $raw));
    }

    /**
     * Save the admin-configured dynamic reminder threshold in days.
     */
    public static function saveThresholdDays(int $days): int {
        $clamped = max(1, min(365, $days));
        if (class_exists('SettingsService')) {
            SettingsService::set('expiry_reminder_days', (string)$clamped, 'reminders');
        }
        return $clamped;
    }

    /**
     * Build human-readable remaining duration text from signed day count.
     */
    public static function formatRemainingLabel(int $remainingDays): string {
        if ($remainingDays < 0) {
            $ago = abs($remainingDays);
            return 'Expired ' . $ago . ' ' . ($ago === 1 ? 'day' : 'days') . ' ago';
        }
        if ($remainingDays === 0) {
            return 'Expires Today';
        }
        if ($remainingDays === 1) {
            return '1 day left';
        }
        if ($remainingDays < 30) {
            return $remainingDays . ' days left';
        }
        $months = intdiv($remainingDays, 30);
        $daysRem = $remainingDays % 30;
        $mText = $months . ' ' . ($months === 1 ? 'month' : 'months');
        if ($daysRem > 0) {
            return $mText . ' ' . $daysRem . ' ' . ($daysRem === 1 ? 'day' : 'days') . ' left';
        }
        return $mText . ' left';
    }

    /**
     * Lightweight count of expired + expiring-soon QR batches for sidebar/navbar badges.
     */
    public static function getAlertCount(?int $concernId = null, ?int $thresholdDays = null): int {
        $cacheKey = (int)($concernId ?? 0) . ':' . (int)($thresholdDays ?? 0);
        if (isset(self::$alertCountCache[$cacheKey])) {
            return self::$alertCountCache[$cacheKey];
        }
        try {
            if (class_exists('QrGenerationService')) {
                QrGenerationService::ensureSourceSchema();
            }
            $days = $thresholdDays !== null ? max(1, min(365, $thresholdDays)) : self::getThresholdDays();
            $cutoffDate = date('Y-m-d', strtotime('+' . $days . ' days'));

            $where = "COALESCE(qg.expiry_date, mi.expiry_date) IS NOT NULL AND COALESCE(qg.expiry_date, mi.expiry_date) <= ?";
            $params = [$cutoffDate];
            if ($concernId !== null && $concernId > 0) {
                $where .= " AND (qg.concern_id = ? OR (qg.concern_id IS NULL AND ? = 1))";
                $params[] = $concernId;
                $params[] = $concernId;
            }

            $row = Database::fetchOne(
                "SELECT COUNT(*) AS cnt
                 FROM qr_generations qg
                 LEFT JOIN third_party_mapping_items mi ON mi.id = qg.source_mapping_item_id
                 WHERE {$where}",
                $params
            );
            $count = (int)($row['cnt'] ?? 0);
            self::$alertCountCache[$cacheKey] = $count;
            return $count;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Fetch expiry reminder items with dynamic remaining-days calculation & summary stats.
     */
    public static function getExpiryReminders(array $filters = []): array {
        if (class_exists('QrGenerationService')) {
            QrGenerationService::ensureSourceSchema();
        }

        $configuredDays = self::getThresholdDays();
        $thresholdDays = isset($filters['days']) && (int)$filters['days'] > 0
            ? max(1, min(365, (int)$filters['days']))
            : $configuredDays;

        $statusFilter = strtolower(trim((string)($filters['status'] ?? 'all')));
        $sourceFilter = strtoupper(trim((string)($filters['source'] ?? 'ALL')));
        $search = trim((string)($filters['search'] ?? ''));

        $concernIds = [];
        if (!empty($filters['concern_ids']) && is_array($filters['concern_ids'])) {
            $concernIds = array_values(array_unique(array_filter(array_map('intval', $filters['concern_ids']), static fn(int $id): bool => $id > 0)));
        } elseif (!empty($filters['concern_id']) && (int)$filters['concern_id'] > 0) {
            $concernIds = [(int)$filters['concern_id']];
        }

        $whereParts = ["COALESCE(qg.expiry_date, mi.expiry_date, pv.expiry_date) IS NOT NULL"];
        $params = [];

        if (!empty($concernIds)) {
            $ph = implode(',', array_fill(0, count($concernIds), '?'));
            $whereParts[] = "COALESCE(qg.concern_id, 1) IN ({$ph})";
            $params = array_merge($params, $concernIds);
        }

        if ($sourceFilter !== '' && $sourceFilter !== 'ALL') {
            $whereParts[] = "UPPER(COALESCE(qg.qr_source, 'THIRD_PARTY')) = ?";
            $params[] = $sourceFilter;
        }

        if (self::$hasStockLotTable === null) {
            try {
                self::$hasStockLotTable = (bool)Database::fetchOne("SHOW TABLES LIKE 'stock_lot_balances'");
            } catch (\Throwable $e) {
                self::$hasStockLotTable = false;
            }
        }
        $hasLotTable = self::$hasStockLotTable;

        $lotJoinSql = $hasLotTable
            ? "LEFT JOIN (
                   SELECT qr_generation_id, COALESCE(SUM(quantity), 0) AS lot_available_qty
                   FROM stock_lot_balances
                   WHERE stock_state = 'AVAILABLE' AND qr_generation_id IS NOT NULL
                   GROUP BY qr_generation_id
               ) slb_agg ON slb_agg.qr_generation_id = qg.id"
            : "";
        $lotQtySelect = $hasLotTable
            ? "CASE WHEN qg.stock_added = 1 AND slb_agg.qr_generation_id IS NOT NULL THEN COALESCE(slb_agg.lot_available_qty, 0) ELSE qg.quantity END AS available_qty"
            : "qg.quantity AS available_qty";

        $sql = "
            SELECT qg.id AS generation_id,
                   qg.batch_code,
                   qg.qr_source,
                   qg.generation_type,
                   qg.brand_name,
                   qg.category_name,
                   qg.subcategory_name,
                   qg.sub_subcategory_name,
                   qg.color_name,
                   qg.size_name,
                   qg.design_name,
                   qg.quantity AS generated_qty,
                   qg.mrp,
                   qg.purchase_rate,
                   qg.selling_price,
                   qg.stock_added,
                   qg.source_mapping_item_id,
                   qg.source_purchase_id,
                   qg.stitching_batch_id,
                   qg.created_at,
                   COALESCE(qg.purchased_date, mi.purchased_date, pp.purchase_date, mb.invoice_date, pv.mfg_date) AS purchased_date,
                   COALESCE(qg.expiry_date, mi.expiry_date, pv.expiry_date) AS expiry_date,
                   COALESCE(NULLIF(mi.item_name, ''), NULLIF(ppi.item_name, ''), NULLIF(p.name, ''), NULLIF(qg.design_name, ''), qg.sub_subcategory_name, qg.batch_code) AS product_name,
                   COALESCE(NULLIF(pv.variant_code, ''), CASE WHEN qg.variant_id > 0 THEN CONCAT('V', LPAD(qg.variant_id, 4, '0')) ELSE '' END) AS variant_code,
                   COALESCE(mi.unit, ppi.unit, 'PCS') AS unit,
                   COALESCE(mb.id, 0) AS mapping_bill_id,
                   COALESCE(mb.invoice_number, pp.invoice_number, '') AS invoice_number,
                   COALESCE(pp.purchase_number, '') AS purchase_number,
                   COALESCE(sb.batch_number, '') AS stitching_batch_number,
                   COALESCE(s.company, s.name, mb_s.company, mb_s.name, '') AS supplier_name,
                   c.id AS concern_id,
                   c.code AS concern_code,
                   c.name AS concern_name,
                   {$lotQtySelect}
            FROM qr_generations qg
            LEFT JOIN third_party_mapping_items mi ON mi.id = qg.source_mapping_item_id
            LEFT JOIN third_party_mapping_bills mb ON mb.id = mi.mapping_bill_id
            LEFT JOIN production_purchase_items ppi ON ppi.id = qg.source_purchase_item_id
            LEFT JOIN production_purchases pp ON pp.id = COALESCE(qg.source_purchase_id, ppi.purchase_id)
            LEFT JOIN stitching_batches sb ON sb.id = qg.stitching_batch_id
            LEFT JOIN sellers s ON s.id = pp.seller_id
            LEFT JOIN sellers mb_s ON mb_s.id = mb.seller_id
            LEFT JOIN product_variants pv ON pv.id = COALESCE(NULLIF(qg.variant_id, 0), NULLIF(mi.variant_id, 0), NULLIF(ppi.variant_id, 0))
            LEFT JOIN products p ON p.id = COALESCE(NULLIF(qg.product_id, 0), NULLIF(mi.product_id, 0), NULLIF(ppi.product_id, 0), pv.product_id)
            LEFT JOIN concerns c ON c.id = COALESCE(qg.concern_id, 1)
            {$lotJoinSql}
            WHERE " . implode(' AND ', $whereParts) . "
            ORDER BY COALESCE(qg.expiry_date, mi.expiry_date, pv.expiry_date) ASC, qg.id DESC
        ";

        $rows = Database::fetchAll($sql, $params) ?: [];

        $todayStr = date('Y-m-d');
        $todayDt = new \DateTimeImmutable($todayStr);

        $summary = [
            'total_tracked'       => 0,
            'expired_count'       => 0,
            'expiring_today_count'=> 0,
            'expiring_soon_count' => 0,
            'upcoming_count'      => 0,
            'alert_count'         => 0,
            'total_available_qty' => 0.0,
            'alert_available_qty' => 0.0,
        ];

        $items = [];
        $searchLower = mb_strtolower($search);

        foreach ($rows as $r) {
            $expRaw = substr((string)($r['expiry_date'] ?? ''), 0, 10);
            if ($expRaw === '' || $expRaw === '0000-00-00') {
                continue;
            }
            $expDt = \DateTimeImmutable::createFromFormat('Y-m-d', $expRaw);
            if (!$expDt) {
                continue;
            }
            $diff = $todayDt->diff($expDt);
            $remainingDays = (int)$diff->format('%r%a');

            if ($remainingDays < 0) {
                $expStatus = 'EXPIRED';
                $badgeClass = 'bg-danger text-white';
                $rowClass = 'table-danger';
            } elseif ($remainingDays === 0) {
                $expStatus = 'EXPIRING_TODAY';
                $badgeClass = 'bg-danger text-white';
                $rowClass = 'table-danger';
            } elseif ($remainingDays <= $thresholdDays) {
                $expStatus = 'EXPIRING_SOON';
                $badgeClass = $remainingDays <= 7
                    ? 'bg-danger-subtle text-danger border border-danger-subtle'
                    : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                $rowClass = $remainingDays <= 7 ? 'table-warning' : '';
            } else {
                $expStatus = 'UPCOMING';
                $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                $rowClass = '';
            }

            $purRaw = !empty($r['purchased_date']) ? substr((string)$r['purchased_date'], 0, 10) : '';
            $availQty = (float)($r['available_qty'] ?? 0);

            if ($searchLower !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $r['batch_code'] ?? '',
                    $r['product_name'] ?? '',
                    $r['brand_name'] ?? '',
                    $r['variant_code'] ?? '',
                    $r['size_name'] ?? '',
                    $r['color_name'] ?? '',
                    $r['category_name'] ?? '',
                    $r['supplier_name'] ?? '',
                    $r['invoice_number'] ?? '',
                    $r['purchase_number'] ?? '',
                    $r['concern_code'] ?? '',
                ]));
                if (!str_contains($haystack, $searchLower)) {
                    continue;
                }
            }

            $summary['total_tracked']++;
            $summary['total_available_qty'] += $availQty;
            if ($expStatus === 'EXPIRED') {
                $summary['expired_count']++;
                $summary['alert_count']++;
                $summary['alert_available_qty'] += $availQty;
            } elseif ($expStatus === 'EXPIRING_TODAY') {
                $summary['expiring_today_count']++;
                $summary['expiring_soon_count']++;
                $summary['alert_count']++;
                $summary['alert_available_qty'] += $availQty;
            } elseif ($expStatus === 'EXPIRING_SOON') {
                $summary['expiring_soon_count']++;
                $summary['alert_count']++;
                $summary['alert_available_qty'] += $availQty;
            } else {
                $summary['upcoming_count']++;
            }

            $includeByStatus = true;
            if ($statusFilter === 'expired') {
                $includeByStatus = ($expStatus === 'EXPIRED');
            } elseif ($statusFilter === 'expiring_soon') {
                $includeByStatus = ($expStatus === 'EXPIRING_TODAY' || $expStatus === 'EXPIRING_SOON');
            } elseif ($statusFilter === 'alert') {
                $includeByStatus = ($expStatus !== 'UPCOMING');
            } elseif ($statusFilter === 'upcoming') {
                $includeByStatus = ($expStatus === 'UPCOMING');
            }

            if (!$includeByStatus) {
                continue;
            }

            $r['remaining_days'] = $remainingDays;
            $r['remaining_label'] = self::formatRemainingLabel($remainingDays);
            $r['expiry_status'] = $expStatus;
            $r['badge_class'] = $badgeClass;
            $r['row_class'] = $rowClass;
            $r['purchased_date_clean'] = $purRaw;
            $r['expiry_date_clean'] = $expRaw;
            $r['available_qty'] = $availQty;
            $items[] = $r;
        }

        return [
            'items'           => $items,
            'summary'         => $summary,
            'threshold_days'  => $thresholdDays,
            'configured_days' => $configuredDays,
            'today'           => $todayStr,
        ];
    }
}
