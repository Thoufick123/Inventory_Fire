<?php

namespace App\Services;

use Database;

/**
 * ExportService
 * 
 * High-performance data extraction, transformation, and streaming service
 * for enterprise CSV spreadsheets and printable summary reports.
 * Employs SARGable range scans, eliminated correlated subqueries, and
 * pre-indexed joins for fast database throughput.
 */
class ExportService
{
    /**
     * Fetch complete dataset for the given date range and selected modules,
     * including executive financial P&L and operational stock reconciliation metrics.
     */
    public static function getReportData(
        string $startDate,
        string $endDate,
        array $selectedModules,
        ?int $productionUnitId = null,
        array $warehouseIds = [],
        array $concernIds = [],
        int $staffId = 0
    ): array
    {
        $data = [];
        $staffId = max(0, (int)$staffId);
        $hasStaff = $staffId > 0;
        $warehouseIds = array_values(array_unique(array_filter(array_map('intval', $warehouseIds), static function (int $id): bool {
            return $id > 0;
        })));
        $concernIds = array_values(array_unique(array_filter(array_map('intval', $concernIds), static function (int $id): bool {
            return $id > 0;
        })));
        $hasConcerns = !empty($concernIds);
        $concernPlaceholders = $hasConcerns ? implode(',', array_fill(0, count($concernIds), '?')) : '';
        $cWhere = static function (string $col) use ($hasConcerns, $concernPlaceholders): string {
            return $hasConcerns ? " AND {$col} IN ({$concernPlaceholders})" : '';
        };
        $cParams = static function (array $base) use ($hasConcerns, $concernIds): array {
            return $hasConcerns ? array_merge($base, $concernIds) : $base;
        };
        $sWhere = static function (string $col) use ($hasStaff): string {
            return $hasStaff ? " AND {$col} = ?" : '';
        };
        $s2Where = static function (string $colA, string $colB) use ($hasStaff): string {
            return $hasStaff ? " AND ({$colA} = ? OR {$colB} = ?)" : '';
        };
        $csParams = static function (array $base, int $staffArgCount = 1) use ($hasConcerns, $concernIds, $hasStaff, $staffId): array {
            $res = $hasConcerns ? array_merge($base, $concernIds) : $base;
            if ($hasStaff) {
                for ($i = 0; $i < $staffArgCount; $i++) {
                    $res[] = $staffId;
                }
            }
            return $res;
        };

        // Prepare optimized SARGable timestamp boundaries for MariaDB/MySQL index utilization
        $startDateTime = $startDate . ' 00:00:00';
        $endDateTime   = $endDate . ' 23:59:59';
        $startDateOnly = $startDate;
        $endDateOnly   = $endDate;

        // Cache default active production unit name once to eliminate correlated per-row subqueries
        $defaultUnit = Database::fetchOne("SELECT name FROM production_units WHERE is_active = 1 ORDER BY id ASC LIMIT 1");
        $defaultUnitName = $defaultUnit['name'] ?? 'Production Facility';

        // 0. Supplier Purchases (POs & Invoices)
        if (in_array('purchases', $selectedModules, true)) {
            $purParams = array_merge(
                [$startDateOnly, $endDateOnly],
                $hasConcerns ? $concernIds : [],
                [$startDateOnly, $endDateOnly],
                $hasConcerns ? $concernIds : [],
                $hasStaff ? [$staffId] : []
            );
            $data['purchases'] = Database::fetchAll(
                "SELECT pp.id, pp.purchase_number, pp.purchase_type, pp.purchase_date, pp.invoice_number,
                        pp.grn_number, pp.is_inwarded, pp.accounts_status,
                        s.name AS supplier_name, s.company AS supplier_company,
                        c.code AS concern_code, c.name AS concern_name,
                        pp.total_amount, pp.notes, pp.created_at,
                        COALESCE(items_stat.total_items, 0) AS total_items,
                        COALESCE(items_stat.total_rolls, 0) AS total_rolls,
                        COALESCE(items_stat.total_qty, 0) AS total_qty,
                        COALESCE(items_stat.total_weight, 0) AS total_weight
                 FROM production_purchases pp
                 LEFT JOIN sellers s ON s.id = pp.seller_id
                 LEFT JOIN concerns c ON c.id = pp.concern_id
                 LEFT JOIN (
                     SELECT ppi.purchase_id,
                            COUNT(*) AS total_items,
                            SUM(CASE WHEN ppi.item_type = 'FABRIC_ROLL' THEN 1 ELSE 0 END) AS total_rolls,
                            SUM(COALESCE(ppi.quantity, 0)) AS total_qty,
                            SUM(COALESCE(ppi.weight_kg, 0)) AS total_weight
                     FROM production_purchase_items ppi
                     JOIN production_purchases pp_sub ON pp_sub.id = ppi.purchase_id
                     WHERE pp_sub.purchase_date >= ? AND pp_sub.purchase_date <= ?
                     " . $cWhere('pp_sub.concern_id') . "
                     GROUP BY ppi.purchase_id
                 ) items_stat ON items_stat.purchase_id = pp.id
                 WHERE pp.purchase_date >= ? AND pp.purchase_date <= ?
                 " . $cWhere('pp.concern_id') . $sWhere('pp.created_by') . "
                 ORDER BY pp.id DESC",
                $purParams
            );
        }

        // 1. Rolls & Inwards (from seller_rolls)
        if (in_array('rolls', $selectedModules, true)) {
            $rollConcernClause = $hasConcerns 
                ? " AND (sr.concern_id IN ($concernPlaceholders) OR sr.id IN (SELECT ppi_c.seller_roll_id FROM production_purchase_items ppi_c JOIN production_purchases pp_c ON pp_c.id = ppi_c.purchase_id WHERE pp_c.concern_id IN ($concernPlaceholders)))" 
                : "";
            $rollsParams = array_merge(
                [$startDateTime, $endDateTime],
                $hasConcerns ? $concernIds : [],
                $hasConcerns ? $concernIds : []
            );
            $data['rolls'] = Database::fetchAll(
                "SELECT sr.roll_number, sr.created_at, s.name AS supplier_name, s.company AS supplier_company,
                        c.code AS concern_code, c.name AS concern_name,
                        sr.material_type AS fabric_type, sr.color, COALESCE(sr.weight, 0) AS weight,
                        COALESCE(sr.price, 0) AS total_cost, 'IN_STOCK' AS status,
                        sr.start_code, sr.end_code, sr.qr_code,
                        '-' AS length,
                        0.00 AS cost_per_meter,
                        ROUND(COALESCE(sr.price, 0) / NULLIF(sr.weight, 0), 2) AS cost_per_kg
                 FROM seller_rolls sr
                 LEFT JOIN sellers s ON s.id = sr.seller_id
                 LEFT JOIN concerns c ON c.id = sr.concern_id
                 WHERE sr.created_at >= ? AND sr.created_at <= ?
                 $rollConcernClause
                 ORDER BY sr.id DESC",
                $rollsParams
            );
        }

        // 2. Production Programs
        if (in_array('programs', $selectedModules, true)) {
            $data['programs'] = Database::fetchAll(
                "SELECT pp.program_number, pp.name AS program_name, p.code AS style_code,
                        c.code AS concern_code, c.name AS concern_name,
                        pp.planned_quantity AS target_pieces, pp.completed_quantity, pp.status,
                        pp.created_at, pp.target_date
                 FROM production_programs pp
                 LEFT JOIN products p ON p.id = pp.product_id
                 LEFT JOIN concerns c ON c.id = pp.concern_id
                 WHERE pp.created_at >= ? AND pp.created_at <= ?
                 " . $cWhere('pp.concern_id') . $sWhere('pp.created_by') . "
                 ORDER BY pp.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // 3. Cutting Batches
        if (in_array('cuttings', $selectedModules, true)) {
            $data['cuttings'] = Database::fetchAll(
                "SELECT cb.batch_number, pp.program_number,
                        c.code AS concern_code, c.name AS concern_name,
                        cb.roll_weight, cb.planned_qty, cb.cut_qty AS actual_pieces,
                        cb.wastage_qty, cb.rejected_qty, cb.status, cb.created_at
                 FROM cutting_batches cb
                 LEFT JOIN production_programs pp ON pp.id = cb.program_id
                 LEFT JOIN concerns c ON c.id = cb.concern_id
                 WHERE cb.created_at >= ? AND cb.created_at <= ?
                 " . $cWhere('cb.concern_id') . $sWhere('cb.created_by') . "
                 ORDER BY cb.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // 4. Stitching Batches
        if (in_array('stitching', $selectedModules, true)) {
            $data['stitching'] = Database::fetchAll(
                "SELECT sb.batch_number, pp.program_number, sb.received_qty AS target_quantity,
                        c.code AS concern_code, c.name AS concern_name,
                        sb.stitched_qty AS completed_quantity, sb.rework_qty AS rework_quantity,
                        sb.rejected_qty, sb.status, sb.created_at
                 FROM stitching_batches sb
                 LEFT JOIN production_programs pp ON pp.id = sb.program_id
                 LEFT JOIN concerns c ON c.id = sb.concern_id
                 WHERE sb.created_at >= ? AND sb.created_at <= ?
                 " . $cWhere('sb.concern_id') . $sWhere('sb.created_by') . "
                 ORDER BY sb.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // 5. Quality Check (QC)
        if (in_array('qc', $selectedModules, true)) {
            $data['qc'] = Database::fetchAll(
                "SELECT qb.batch_number, qb.qc_number, pp.program_number, qb.total_qty AS inspected_quantity,
                        c.code AS concern_code, c.name AS concern_name,
                        qb.passed_qty AS passed_quantity, qb.rework_qty AS rework_quantity, qb.rejected_qty AS rejected_quantity,
                        CASE WHEN qb.total_qty > 0 
                             THEN ROUND((qb.passed_qty / qb.total_qty) * 100, 2) 
                             ELSE 0 END AS yield_percentage,
                        qb.status, qb.created_at
                 FROM qc_batches qb
                 LEFT JOIN production_programs pp ON pp.id = qb.program_id
                 LEFT JOIN concerns c ON c.id = qb.concern_id
                 WHERE qb.created_at >= ? AND qb.created_at <= ?
                 " . $cWhere('qb.concern_id') . $sWhere('qb.inspector_id') . "
                 ORDER BY qb.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // 6. Finished Goods Batches (Master Cartons)
        if (in_array('batches', $selectedModules, true)) {
            $data['batches'] = Database::fetchAll(
                "SELECT pb.id, pb.batch_number, pp.program_number, pp.name AS program_name,
                        c.code AS concern_code, c.name AS concern_name,
                        qb.batch_number AS qc_batch_number,
                        COALESCE(pb.box_count, 0) AS box_count,
                        COALESCE(CASE WHEN pb.total_qty > 0 THEN pb.total_qty ELSE pb.quantity END, 0) AS total_pieces,
                        COALESCE(pb.cost_per_piece, 0.00) AS cost_per_piece,
                        COALESCE(pb.total_cost, 0.00) AS total_cost,
                        COALESCE(w.name, 'Central Distribution Warehouse') AS destination_warehouse,
                        pb.status,
                        COALESCE(pb.packed_date, pb.created_at) AS packed_date,
                        pb.created_at
                 FROM production_batches pb
                 LEFT JOIN production_programs pp ON pp.id = pb.program_id
                 LEFT JOIN qc_batches qb ON qb.id = pb.qc_batch_id
                 LEFT JOIN warehouses w ON w.id = pb.destination_warehouse_id
                 LEFT JOIN concerns c ON c.id = pb.concern_id
                 WHERE ((pb.packed_date >= ? AND pb.packed_date <= ?)
                    OR (pb.packed_date IS NULL AND pb.created_at >= ? AND pb.created_at <= ?))
                 " . $cWhere('pb.concern_id') . $sWhere('pb.created_by') . "
                 ORDER BY pb.id DESC",
                $csParams([$startDateOnly, $endDateOnly, $startDateTime, $endDateTime])
            );
        }

        // 7. Production Outward & Dispatches
        if (in_array('outward', $selectedModules, true)) {
            $outwardWarehouseFilter = '';
            $outwardParams = [$startDateOnly, $endDateOnly, $startDateTime, $endDateTime];
            if ($warehouseIds) {
                $outwardWarehouseFilter = ' AND po.warehouse_id IN (' . implode(',', array_fill(0, count($warehouseIds), '?')) . ')';
                $outwardParams = array_merge($outwardParams, $warehouseIds);
            }
            if ($hasConcerns) {
                $outwardWarehouseFilter .= $cWhere('po.concern_id');
                $outwardParams = array_merge($outwardParams, $concernIds);
            }
            if ($hasStaff) {
                $outwardWarehouseFilter .= $s2Where('po.created_by', 'po.received_by');
                $outwardParams[] = $staffId;
                $outwardParams[] = $staffId;
            }
            $data['outward'] = Database::fetchAll(
                "SELECT po.id, po.outward_number, pb.batch_number,
                        c.code AS concern_code, c.name AS concern_name,
                        COALESCE(w.name, 'Central Distribution Warehouse') AS warehouse_name,
                        COALESCE(po.total_boxes, 0) AS total_boxes,
                        COALESCE(CASE WHEN po.total_quantity > 0 THEN po.total_quantity ELSE po.quantity END, 0) AS total_pieces,
                        COALESCE(po.transporter_name, '-') AS transporter_name,
                        COALESCE(po.vehicle_number, '-') AS vehicle_number,
                        COALESCE(po.lr_number, '-') AS lr_number,
                        COALESCE(po.driver_name, '-') AS driver_name,
                        COALESCE(po.driver_contact, '-') AS driver_contact,
                        po.status,
                        COALESCE(po.dispatch_date, po.created_at) AS dispatch_date,
                        po.created_at
                 FROM production_outwards po
                 LEFT JOIN production_batches pb ON pb.id = po.production_batch_id
                 LEFT JOIN warehouses w ON w.id = po.warehouse_id
                 LEFT JOIN concerns c ON c.id = po.concern_id
                 WHERE ((po.dispatch_date >= ? AND po.dispatch_date <= ?)
                    OR (po.dispatch_date IS NULL AND po.created_at >= ? AND po.created_at <= ?))
                 $outwardWarehouseFilter
                 ORDER BY po.id DESC",
                $outwardParams
            );
        }

        // Overall detailed stock ledger (Warehouse, Production Unit & all locations).
        // StockService records increases as positive quantities and decreases as negative quantities.
        if (in_array('stock_ledger', $selectedModules, true)) {
            $ledgerFilter = '';
            $stockParams = [$startDateTime, $endDateTime];
            if ($warehouseIds) {
                $ledgerFilter .= " AND st.location_type = 'WAREHOUSE' AND st.location_id IN (" . implode(',', array_fill(0, count($warehouseIds), '?')) . ')';
                $stockParams = array_merge($stockParams, $warehouseIds);
            }
            if ($hasConcerns) {
                $ledgerFilter .= " AND (st.concern_id IN ({$concernPlaceholders}) OR (st.concern_id IS NULL AND (w.concern_id IN ({$concernPlaceholders}) OR pu.concern_id IN ({$concernPlaceholders}))))";
                $stockParams = array_merge($stockParams, $concernIds, $concernIds, $concernIds);
            }
            if ($hasStaff) {
                $ledgerFilter .= $sWhere('st.user_id');
                $stockParams[] = $staffId;
            }

            $data['stock_ledger'] = Database::fetchAll(
                "SELECT st.id AS transaction_id, st.created_at AS transaction_date,
                        st.location_type, st.location_id AS warehouse_id,
                        COALESCE(w.name, pu.name, CONCAT(st.location_type, ' #', st.location_id)) AS warehouse_name,
                        COALESCE(w.code, pu.code, '') AS warehouse_code,
                        COALESCE(c.code, wc.code, puc.code, '') AS concern_code,
                        COALESCE(c.name, wc.name, puc.name, 'Main / Consolidated') AS concern_name,
                        st.stock_state, st.transaction_type, st.quantity AS movement_quantity,
                        CASE WHEN st.quantity > 0 THEN st.quantity ELSE 0 END AS stock_in,
                        CASE WHEN st.quantity < 0 THEN -st.quantity ELSE 0 END AS stock_out,
                        st.balance_after, st.reference_type, st.reference_id, st.notes,
                        st.source_type, st.source_id, st.dest_type, st.dest_id,
                        pv.id AS variant_id, pv.variant_code, pv.qr_code, pv.qr_type,
                        pv.series_start_code, pv.series_end_code, pv.is_complementary,
                        pv.hsn_code, pv.gst_rate, pv.mrp, pv.purchase_price, pv.production_cost,
                        pv.selling_price, pv.weight,
                        p.name AS product_name, p.material, p.description,
                        cat.name AS category_name, sub.name AS subcategory_name,
                        subsub.name AS sub_subcategory_name,
                        sz.name AS size_name, col.name AS color_name,
                        d.name AS design_name, d.code AS design_code,
                        CASE
                            WHEN u.emp_id IS NOT NULL AND TRIM(u.emp_id) <> '' THEN CONCAT(u.full_name, ' [', u.emp_id, ']')
                            ELSE u.full_name
                        END AS performed_by
                 FROM stock_transactions st
                 INNER JOIN product_variants pv ON pv.id = st.variant_id
                 LEFT JOIN products p ON p.id = pv.product_id
                 LEFT JOIN categories cat ON cat.id = p.category_id
                 LEFT JOIN subcategories sub ON sub.id = p.subcategory_id
                 LEFT JOIN sub_subcategories subsub ON subsub.id = p.sub_subcategory_id
                 LEFT JOIN sizes sz ON sz.id = pv.size_id
                 LEFT JOIN colors col ON col.id = pv.color_id
                 LEFT JOIN designs d ON d.id = pv.design_id
                 LEFT JOIN warehouses w ON st.location_type = 'WAREHOUSE' AND w.id = st.location_id
                 LEFT JOIN production_units pu ON st.location_type = 'PRODUCTION_UNIT' AND pu.id = st.location_id
                 LEFT JOIN concerns c ON c.id = st.concern_id
                 LEFT JOIN concerns wc ON wc.id = w.concern_id
                 LEFT JOIN concerns puc ON puc.id = pu.concern_id
                 LEFT JOIN users u ON u.id = st.user_id
                 WHERE st.created_at >= ? AND st.created_at <= ?
                   $ledgerFilter
                 ORDER BY st.created_at ASC, st.id ASC",
                $stockParams
            );
        }

        // 8. Production Billing (Standard / Normal Bills Only)
        if (in_array('billing', $selectedModules, true)) {
            $billParams = array_merge(
                [$startDateOnly, $endDateOnly],
                $hasConcerns ? $concernIds : [],
                [$startDateOnly, $endDateOnly],
                $hasConcerns ? $concernIds : [],
                $hasStaff ? [$staffId, $staffId] : []
            );
            $data['billing'] = Database::fetchAll(
                "SELECT pb.bill_number, pb.bill_date, pb.buyer_type,
                        c.code AS concern_code, c.name AS concern_name,
                        COALESCE(pb.customer_name, pb.company_name, 'Direct Client') AS client_name,
                        pb.customer_phone, pb.subtotal, pb.tax_amount, pb.total_amount,
                        pb.payment_method, pb.payment_status,
                        COALESCE(tag_stats.total_pieces, 0) AS total_pieces
                 FROM production_bills pb
                 LEFT JOIN concerns c ON c.id = pb.concern_id
                 LEFT JOIN (
                     SELECT pbit.bill_id, COUNT(*) AS total_pieces
                     FROM production_bill_item_tags pbit
                     JOIN production_bills pb_sub ON pb_sub.id = pbit.bill_id
                     WHERE pb_sub.bill_date >= ? AND pb_sub.bill_date <= ? AND COALESCE(pb_sub.is_direct_bill, 0) = 0
                     " . $cWhere('pb_sub.concern_id') . "
                     GROUP BY pbit.bill_id
                 ) tag_stats ON tag_stats.bill_id = pb.id
                 WHERE pb.bill_date >= ? AND pb.bill_date <= ? AND COALESCE(pb.is_direct_bill, 0) = 0
                 " . $cWhere('pb.concern_id') . $s2Where('COALESCE(pb.staff_id, 0)', 'pb.created_by') . "
                 ORDER BY pb.id DESC",
                $billParams
            );
        }

        // 8b. Direct Bills (Separated Sales Invoices Excluded from Normal Bills)
        if (in_array('direct_billing', $selectedModules, true)) {
            $directBillParams = array_merge(
                [$startDateOnly, $endDateOnly],
                $hasConcerns ? $concernIds : [],
                [$startDateOnly, $endDateOnly],
                $hasConcerns ? $concernIds : [],
                $hasStaff ? [$staffId, $staffId] : []
            );
            $data['direct_billing'] = Database::fetchAll(
                "SELECT pb.bill_number, pb.bill_date, pb.buyer_type,
                        c.code AS concern_code, c.name AS concern_name,
                        COALESCE(pb.customer_name, pb.company_name, 'Direct Client') AS client_name,
                        pb.customer_phone, pb.subtotal, pb.tax_amount, pb.total_amount,
                        pb.payment_method, pb.payment_status,
                        COALESCE(tag_stats.total_pieces, 0) AS total_pieces
                 FROM production_bills pb
                 LEFT JOIN concerns c ON c.id = pb.concern_id
                 LEFT JOIN (
                     SELECT pbit.bill_id, COUNT(*) AS total_pieces
                     FROM production_bill_item_tags pbit
                     JOIN production_bills pb_sub ON pb_sub.id = pbit.bill_id
                     WHERE pb_sub.bill_date >= ? AND pb_sub.bill_date <= ? AND COALESCE(pb_sub.is_direct_bill, 0) = 1
                     " . $cWhere('pb_sub.concern_id') . "
                     GROUP BY pbit.bill_id
                 ) tag_stats ON tag_stats.bill_id = pb.id
                 WHERE pb.bill_date >= ? AND pb.bill_date <= ? AND COALESCE(pb.is_direct_bill, 0) = 1
                 " . $cWhere('pb.concern_id') . $s2Where('COALESCE(pb.staff_id, 0)', 'pb.created_by') . "
                 ORDER BY pb.id DESC",
                $directBillParams
            );
        }

        // 9. Customer Returns & Credit Notes
        if (in_array('returns', $selectedModules, true)) {
            $data['returns'] = Database::fetchAll(
                "SELECT pr.return_number, pr.bill_number, pr.customer_name,
                        c.code AS concern_code, c.name AS concern_name,
                        pr.return_type, pr.disposition, pr.total_returned_qty,
                        pr.subtotal, pr.gst_reversal_amount, pr.net_amount,
                        pr.refund_mode, pr.status, pr.created_at
                 FROM production_returns pr
                 LEFT JOIN concerns c ON c.id = pr.concern_id
                 WHERE pr.created_at >= ? AND pr.created_at <= ?
                 " . $cWhere('pr.concern_id') . $sWhere('pr.created_by') . "
                 ORDER BY pr.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // 10. Warehouse Stock Requests
        if (in_array('stock_requests', $selectedModules, true)) {
            $data['stock_requests'] = Database::fetchAll(
                "SELECT psr.request_number, psr.warehouse_name, psr.requested_by_name,
                        c.code AS concern_code, c.name AS concern_name,
                        psr.priority, psr.required_by_date, psr.total_requested_pieces,
                        psr.fulfilled_pieces, psr.status, psr.created_at
                 FROM production_stock_requests psr
                 LEFT JOIN concerns c ON c.id = psr.concern_id
                 WHERE psr.created_at >= ? AND psr.created_at <= ?
                 " . $cWhere('psr.concern_id') . $sWhere('psr.created_by') . "
                 ORDER BY psr.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // 11. Wastage Selling (Cutting + Stitching Scrap)
        if (in_array('wastage', $selectedModules, true)) {
            $cuttingWastage = Database::fetchAll(
                "SELECT ws.sale_number AS invoice_number, 'Cutting Scrap' AS wastage_type, ws.buyer_name,
                        c.code AS concern_code, c.name AS concern_name,
                        ws.weight AS weight_kg, ws.rate_per_kg, ws.total_amount, ws.sale_date AS created_at
                 FROM wastage_sales ws
                 LEFT JOIN concerns c ON c.id = ws.concern_id
                 WHERE ws.sale_date >= ? AND ws.sale_date <= ?
                 " . $cWhere('ws.concern_id') . $sWhere('ws.created_by') . "
                 ORDER BY ws.id DESC",
                $csParams([$startDateOnly, $endDateOnly])
            );

            $stitchingWastage = Database::fetchAll(
                "SELECT sws.sale_number AS invoice_number, 'Stitching Scrap' AS wastage_type, sws.buyer_name,
                        c.code AS concern_code, c.name AS concern_name,
                        sws.quantity AS weight_kg, sws.rate_per_unit AS rate_per_kg, sws.total_amount, sws.sale_date AS created_at
                 FROM stitching_wastage_sales sws
                 LEFT JOIN concerns c ON c.id = sws.concern_id
                 WHERE sws.sale_date >= ? AND sws.sale_date <= ?
                 " . $cWhere('sws.concern_id') . $sWhere('sws.created_by') . "
                 ORDER BY sws.id DESC",
                $csParams([$startDateOnly, $endDateOnly])
            );

            $data['wastage'] = array_merge($cuttingWastage, $stitchingWastage);
        }

        // 12. Production Expenses
        if (in_array('expenses', $selectedModules, true)) {
            $data['expenses'] = Database::fetchAll(
                "SELECT pe.item_name AS title, pe.category,
                        c.code AS concern_code, c.name AS concern_name,
                        COALESCE(NULLIF(pe.production_unit, ''), ?, 'Production Facility') AS production_unit,
                        pe.total_cost, pe.paid_amount, (pe.total_cost - pe.paid_amount) AS pending_amount,
                        pe.payment_status, pe.expense_date
                 FROM production_expenses pe
                 LEFT JOIN concerns c ON c.id = pe.concern_id
                 WHERE pe.expense_date >= ? AND pe.expense_date <= ?
                 " . $cWhere('pe.concern_id') . $sWhere('pe.created_by') . "
                 ORDER BY pe.id DESC",
                $csParams([$defaultUnitName, $startDateOnly, $endDateOnly])
            );
        }

        // 13. Raw Materials Supply & Procurement
        if (in_array('raw_materials', $selectedModules, true)) {
            $data['raw_materials'] = Database::fetchAll(
                "SELECT ppi.id, pp.purchase_number, pp.purchase_date, pp.invoice_number,
                        s.name AS supplier_name, s.company AS supplier_company,
                        c.code AS concern_code, c.name AS concern_name,
                        ppi.item_name, ppi.color, ppi.size, ppi.unit, ppi.quantity, ppi.unit_price,
                        ppi.total_price, ppi.hsn_code, ppi.gst_type, ppi.tax_treatment,
                        ppi.sgst_amount, ppi.cgst_amount, ppi.igst_amount, ppi.start_code, ppi.created_at
                 FROM production_purchase_items ppi
                 JOIN production_purchases pp ON pp.id = ppi.purchase_id
                 LEFT JOIN sellers s ON s.id = pp.seller_id
                 LEFT JOIN concerns c ON c.id = pp.concern_id
                 WHERE ppi.item_type = 'RAW_MATERIAL'
                   AND pp.purchase_date >= ? AND pp.purchase_date <= ?
                   " . $cWhere('pp.concern_id') . $sWhere('pp.created_by') . "
                 ORDER BY ppi.id DESC",
                $csParams([$startDateOnly, $endDateOnly])
            );
        }

        // 14. Third-Party Products & Catalog Mapping
        if (in_array('third_party_products', $selectedModules, true)) {
            $data['third_party_products'] = Database::fetchAll(
                "SELECT ppi.id, pp.purchase_number, pp.purchase_date, pp.invoice_number,
                        s.name AS supplier_name, s.company AS supplier_company,
                        c.code AS concern_code, c.name AS concern_name,
                        ppi.item_name, ppi.product_code, ppi.vendor_sku, ppi.color, ppi.size,
                        ppi.unit, ppi.quantity,
                        COALESCE(ppi.original_quantity, ppi.quantity) AS original_purchased_qty,
                        COALESCE(ppi.extra_added_qty, 0) AS extra_added_qty,
                        COALESCE(ppi.is_extra_purchase_item, 0) AS is_extra_purchase_item,
                        ppi.is_inwarded, ppi.inwarded_qty,
                        (SELECT COALESCE(MAX(qg.stock_added), 0) FROM qr_generations qg WHERE qg.source_purchase_item_id = ppi.id) AS qr_stock_added,
                        ppi.unit_price, ppi.mrp, ppi.selling_price, ppi.total_price,
                        ppi.hsn_code, ppi.is_mapped, ppi.mapped_at,
                        tc.name AS category_name, tsc.name AS subcategory_name, tssc.name AS sub_subcategory_name
                 FROM production_purchase_items ppi
                 JOIN production_purchases pp ON pp.id = ppi.purchase_id
                 LEFT JOIN sellers s ON s.id = pp.seller_id
                 LEFT JOIN concerns c ON c.id = pp.concern_id
                 LEFT JOIN third_party_categories tc ON tc.id = ppi.mapped_third_party_category_id
                 LEFT JOIN third_party_subcategories tsc ON tsc.id = ppi.mapped_third_party_subcategory_id
                 LEFT JOIN third_party_sub_subcategories tssc ON tssc.id = ppi.mapped_third_party_sub_subcategory_id
                 WHERE ppi.item_type = 'THIRD_PARTY'
                   AND pp.purchase_date >= ? AND pp.purchase_date <= ?
                   " . $cWhere('pp.concern_id') . $sWhere('pp.created_by') . "
                 ORDER BY ppi.id DESC",
                $csParams([$startDateOnly, $endDateOnly])
            );
        }

        // 15. Sellers & Mills Directory
        if (in_array('suppliers', $selectedModules, true)) {
            $suppOrdersFilter = $hasConcerns ? " AND pp.concern_id IN ($concernPlaceholders)" : "";
            $suppParams = array_merge(
                $hasConcerns ? $concernIds : [],
                $hasConcerns ? $concernIds : [],
                $hasConcerns ? $concernIds : []
            );
            $data['suppliers'] = Database::fetchAll(
                "SELECT s.id, s.name, s.company, s.seller_type, s.phone, s.email, s.gstin, s.gst_number,
                        c.code AS concern_code, c.name AS concern_name,
                        s.address, s.city, s.state, s.payment_terms, s.material_type, s.created_at,
                        (SELECT COUNT(*) FROM production_purchases pp WHERE pp.seller_id = s.id $suppOrdersFilter) AS total_orders,
                        (SELECT COALESCE(SUM(total_amount), 0) FROM production_purchases pp WHERE pp.seller_id = s.id $suppOrdersFilter) AS total_order_value
                 FROM sellers s
                 LEFT JOIN concerns c ON c.id = s.concern_id
                 WHERE s.production_deleted_at IS NULL
                 " . $cWhere('s.concern_id') . "
                 ORDER BY s.id DESC",
                $suppParams
            );
        }

        // 16. Inward Notes (GRN)
        if (in_array('goods_inward', $selectedModules, true)) {
            $data['goods_inward'] = Database::fetchAll(
                "SELECT pi.id, pi.grn_number, pi.invoice_number, pi.invoice_date, pi.received_date,
                        c.code AS concern_code, c.name AS concern_name,
                        pi.status, pi.total_received_qty, pi.total_accepted_qty, pi.total_rejected_qty,
                        pi.gate_pass_number, pi.vehicle_number, pi.driver_name, pi.notes,
                        w.name AS warehouse_name, u.full_name AS received_by_name
                 FROM purchase_inwards pi
                 LEFT JOIN warehouses w ON w.id = pi.warehouse_id
                 LEFT JOIN concerns c ON c.id = pi.concern_id
                 LEFT JOIN users u ON u.id = pi.received_by
                 WHERE pi.received_date >= ? AND pi.received_date <= ?
                 " . $cWhere('pi.concern_id') . $sWhere('pi.received_by') . "
                 ORDER BY pi.id DESC",
                $csParams([$startDateOnly, $endDateOnly])
            );
        }

        // 17. Damage & Rejection Management
        if (in_array('damages', $selectedModules, true)) {
            $data['damages'] = Database::fetchAll(
                "SELECT rd.id, rd.damage_number, rd.item_type, rd.damaged_quantity, rd.damaged_weight,
                        c.code AS concern_code, c.name AS concern_name,
                        rd.loss_amount, rd.damage_reason, rd.defect_notes, rd.status, rd.resolution_type,
                        rd.refund_amount, rd.debit_note_number, rd.created_at,
                        s.company AS supplier_company, s.name AS supplier_name,
                        sr.roll_number, p.name AS product_name
                 FROM roll_damages rd
                 LEFT JOIN sellers s ON s.id = rd.seller_id
                 LEFT JOIN seller_rolls sr ON sr.id = rd.seller_roll_id
                 LEFT JOIN products p ON p.id = rd.product_id
                 LEFT JOIN concerns c ON c.id = rd.concern_id
                 WHERE rd.created_at >= ? AND rd.created_at <= ?
                 " . $cWhere('rd.concern_id') . "
                 ORDER BY rd.id DESC",
                $cParams([$startDateTime, $endDateTime])
            );
        }

        // 18. Catalog & Style Master
        if (in_array('catalog', $selectedModules, true)) {
            $data['catalog'] = Database::fetchAll(
                "SELECT p.id, p.name AS product_name, p.code AS product_code, p.source_type,
                        c.name AS category_name, sc.name AS subcategory_name, ssc.name AS sub_subcategory_name,
                        p.hsn_code, p.material, p.is_active, p.created_at,
                        (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id) AS variant_count
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 LEFT JOIN subcategories sc ON sc.id = p.subcategory_id
                 LEFT JOIN sub_subcategories ssc ON ssc.id = p.sub_subcategory_id
                 WHERE (p.created_at >= ? AND p.created_at <= ?) OR p.is_active = 1
                 ORDER BY p.id DESC",
                [$startDateTime, $endDateTime]
            );
        }

        // 18b. Product Variants
        if (in_array('variants', $selectedModules, true)) {
            $data['variants'] = Database::fetchAll(
                "SELECT pv.id, pv.variant_code, pv.hsn_code, pv.gst_rate, pv.qr_code,
                        pv.mrp, pv.selling_price, pv.purchase_price, pv.production_cost,
                        pv.weight, pv.created_at,
                        COALESCE(stock.available_quantity, 0) AS available_quantity,
                        p.name AS product_name,
                        c.name AS category_name, sc.name AS subcategory_name, ssc.name AS sub_subcategory_name,
                        col.name AS color_name, d.name AS design_name, s.name AS size_name
                 FROM product_variants pv
                 JOIN products p ON p.id = pv.product_id
                 LEFT JOIN categories c ON c.id = p.category_id
                 LEFT JOIN subcategories sc ON sc.id = p.subcategory_id
                 LEFT JOIN sub_subcategories ssc ON ssc.id = p.sub_subcategory_id
                 LEFT JOIN colors col ON col.id = pv.color_id
                 LEFT JOIN designs d ON d.id = pv.design_id
                 LEFT JOIN sizes s ON s.id = pv.size_id
                 LEFT JOIN (
                     SELECT variant_id, SUM(quantity) AS available_quantity
                     FROM stock_balances
                     WHERE stock_state = 'AVAILABLE'
                     GROUP BY variant_id
                 ) stock ON stock.variant_id = pv.id
                 WHERE (pv.created_at >= ? AND pv.created_at <= ?) OR pv.is_active = 1
                 ORDER BY pv.id DESC",
                [$startDateTime, $endDateTime]
            );
        }

        // 19. QR Code Generations
        if (in_array('qr_generations', $selectedModules, true)) {
            $data['qr_generations'] = Database::fetchAll(
                "SELECT qg.id, qg.batch_code, qg.generation_type, qg.qr_source, qg.brand_name,
                        pp.purchase_number AS source_purchase_number,
                        sb.batch_number AS stitching_batch_number,
                        qb.qc_number AS qc_number,
                        c.code AS concern_code, c.name AS concern_name,
                        qg.category_name, qg.subcategory_name, qg.sub_subcategory_name,
                        qg.color_name, qg.size_name, qg.design_name,
                        qg.quantity, qg.mrp,
                        COALESCE(NULLIF(qg.purchase_rate, 0), NULLIF(mi.unit_price, 0), NULLIF(ppi.unit_price, 0), NULLIF(pv.purchase_price, 0), 0) AS purchase_rate,
                        COALESCE(NULLIF(NULLIF(UPPER(TRIM(pv.hsn_code)), ''), 'PENDING'), NULLIF(NULLIF(UPPER(TRIM(mi.hsn_code)), ''), 'PENDING'), NULLIF(NULLIF(UPPER(TRIM(p.hsn_code)), ''), 'PENDING'), '') AS hsn_code,
                        qg.selling_price, qg.qr_prefix, qg.stock_added,
                        qg.created_at, u.full_name AS created_by_name
                 FROM qr_generations qg
                 LEFT JOIN third_party_mapping_items mi ON mi.id = qg.source_mapping_item_id
                 LEFT JOIN production_purchase_items ppi ON ppi.id = qg.source_purchase_item_id
                 LEFT JOIN product_variants pv ON pv.id = qg.variant_id
                 LEFT JOIN products p ON p.id = COALESCE(NULLIF(qg.product_id, 0), NULLIF(mi.product_id, 0), NULLIF(ppi.product_id, 0), pv.product_id)
                 LEFT JOIN production_purchases pp ON pp.id = qg.source_purchase_id
                 LEFT JOIN stitching_batches sb ON sb.id = qg.stitching_batch_id
                 LEFT JOIN qc_batches qb ON qb.id = qg.qc_batch_id
                 LEFT JOIN concerns c ON c.id = qg.concern_id
                 LEFT JOIN users u ON u.id = qg.created_by
                 WHERE qg.created_at >= ? AND qg.created_at <= ?
                 " . $cWhere('qg.concern_id') . $sWhere('qg.created_by') . "
                 ORDER BY qg.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // 19a. QR Profit & Loss Detailed Report (Purchase Rate vs Selling Price)
        if (in_array('qr_profit_loss', $selectedModules, true)) {
            try {
                if (class_exists('QrGenerationService')) {
                    \QrGenerationService::ensureSourceSchema();
                }
                $hasBillLotsTable = (bool)Database::fetchOne("SHOW TABLES LIKE 'production_bill_item_lots'");
                $hasLotBalTable = (bool)Database::fetchOne("SHOW TABLES LIKE 'stock_lot_balances'");

                $soldJoinSql = $hasBillLotsTable
                    ? "LEFT JOIN (
                           SELECT pbil.qr_generation_id,
                                  COALESCE(SUM(pbil.quantity), 0) AS sold_qty,
                                  COALESCE(SUM(CASE WHEN pbi.quantity > 0 THEN (pbi.total_amount / pbi.quantity) * pbil.quantity ELSE pbi.unit_price * pbil.quantity END), 0) AS actual_sold_revenue,
                                  GROUP_CONCAT(DISTINCT CONCAT(COALESCE(NULLIF(pb.customer_name, ''), NULLIF(pb.company_name, ''), 'Walk-in'), ' (#', pb.bill_number, ')') ORDER BY pb.id DESC SEPARATOR ' | ') AS customer_buyers,
                                  COUNT(DISTINCT pb.id) AS customer_count,
                                  MAX(CASE WHEN UPPER(TRIM(COALESCE(pbi.hsn_code, ''))) NOT IN ('', 'PENDING', 'N/A', 'NA', 'NONE', '-', 'NULL') THEN UPPER(TRIM(pbi.hsn_code)) ELSE NULL END) AS bill_hsn_code
                           FROM production_bill_item_lots pbil
                           JOIN production_bill_items pbi ON pbi.id = pbil.bill_item_id
                           JOIN production_bills pb ON pb.id = pbi.bill_id
                           WHERE pbil.qr_generation_id IS NOT NULL
                           GROUP BY pbil.qr_generation_id
                       ) lot_sales ON lot_sales.qr_generation_id = qg.id"
                    : "LEFT JOIN (
                           SELECT pbi.qr_generation_id,
                                  COALESCE(SUM(pbi.quantity), 0) AS sold_qty,
                                  COALESCE(SUM(pbi.total_amount), 0) AS actual_sold_revenue,
                                  GROUP_CONCAT(DISTINCT CONCAT(COALESCE(NULLIF(pb.customer_name, ''), NULLIF(pb.company_name, ''), 'Walk-in'), ' (#', pb.bill_number, ')') ORDER BY pb.id DESC SEPARATOR ' | ') AS customer_buyers,
                                  COUNT(DISTINCT pb.id) AS customer_count,
                                  MAX(CASE WHEN UPPER(TRIM(COALESCE(pbi.hsn_code, ''))) NOT IN ('', 'PENDING', 'N/A', 'NA', 'NONE', '-', 'NULL') THEN UPPER(TRIM(pbi.hsn_code)) ELSE NULL END) AS bill_hsn_code
                           FROM production_bill_items pbi
                           JOIN production_bills pb ON pb.id = pbi.bill_id
                           WHERE pbi.qr_generation_id IS NOT NULL
                           GROUP BY pbi.qr_generation_id
                       ) lot_sales ON lot_sales.qr_generation_id = qg.id";

                $availJoinSql = $hasLotBalTable
                    ? "LEFT JOIN (
                           SELECT qr_generation_id, COALESCE(SUM(quantity), 0) AS available_qty
                           FROM stock_lot_balances
                           WHERE stock_state = 'AVAILABLE' AND qr_generation_id IS NOT NULL
                           GROUP BY qr_generation_id
                       ) lot_stock ON lot_stock.qr_generation_id = qg.id"
                    : "";

                $availExpr = $hasLotBalTable
                    ? "CASE WHEN qg.stock_added = 1 AND lot_stock.qr_generation_id IS NOT NULL THEN COALESCE(lot_stock.available_qty, 0) ELSE GREATEST(0, qg.quantity - COALESCE(lot_sales.sold_qty, 0)) END"
                    : "GREATEST(0, qg.quantity - COALESCE(lot_sales.sold_qty, 0))";

                $plRows = Database::fetchAll(
                    "SELECT qg.id, qg.batch_code, qg.qr_source, qg.generation_type, qg.brand_name,
                            COALESCE(NULLIF(mi.item_name, ''), NULLIF(ppi.item_name, ''), NULLIF(p.name, ''), NULLIF(qg.design_name, ''), qg.sub_subcategory_name, qg.batch_code) AS product_name,
                            COALESCE(NULLIF(pv.variant_code, ''), CASE WHEN qg.variant_id > 0 THEN CONCAT('V', LPAD(qg.variant_id, 4, '0')) ELSE '' END) AS variant_code,
                            qg.category_name, qg.subcategory_name, qg.sub_subcategory_name,
                            qg.size_name, qg.color_name, qg.design_name,
                            pv.hsn_code AS variant_hsn_code, mi.hsn_code AS mapping_hsn_code, p.hsn_code AS prod_hsn_code, lot_sales.bill_hsn_code,
                            COALESCE(mi.unit, ppi.unit, 'PCS') AS unit,
                            COALESCE(pp.purchase_number, '') AS purchase_number,
                            COALESCE(mb.invoice_number, pp.invoice_number, '') AS invoice_number,
                            COALESCE(s.company, s.name, mb_s.company, mb_s.name, '') AS supplier_name,
                            qg.quantity AS generated_qty,
                            COALESCE(lot_sales.sold_qty, 0) AS sold_qty,
                            COALESCE(lot_sales.customer_buyers, '') AS customer_buyers,
                            COALESCE(lot_sales.customer_count, 0) AS customer_count,
                            {$availExpr} AS available_qty,
                            COALESCE(NULLIF(qg.purchase_rate, 0), NULLIF(mi.unit_price, 0), NULLIF(ppi.unit_price, 0), NULLIF(pv.purchase_price, 0), NULLIF(pv.production_cost, 0), 0) AS purchase_rate,
                            COALESCE(NULLIF(qg.mrp, 0), NULLIF(mi.mrp, 0), NULLIF(ppi.mrp, 0), NULLIF(pv.mrp, 0), 0) AS mrp,
                            COALESCE(NULLIF(qg.selling_price, 0), NULLIF(mi.selling_price, 0), NULLIF(ppi.selling_price, 0), NULLIF(pv.selling_price, 0), 0) AS selling_price,
                            COALESCE(lot_sales.actual_sold_revenue, 0) AS actual_sold_revenue,
                            qg.purchased_date, qg.expiry_date, qg.stock_added, qg.created_at,
                            c.code AS concern_code, c.name AS concern_name,
                            u.full_name AS created_by_name
                     FROM qr_generations qg
                     LEFT JOIN third_party_mapping_items mi ON mi.id = qg.source_mapping_item_id
                     LEFT JOIN third_party_mapping_bills mb ON mb.id = mi.mapping_bill_id
                     LEFT JOIN production_purchase_items ppi ON ppi.id = qg.source_purchase_item_id
                     LEFT JOIN production_purchases pp ON pp.id = COALESCE(qg.source_purchase_id, ppi.purchase_id)
                     LEFT JOIN sellers s ON s.id = pp.seller_id
                     LEFT JOIN sellers mb_s ON mb_s.id = mb.seller_id
                     LEFT JOIN product_variants pv ON pv.id = COALESCE(NULLIF(qg.variant_id, 0), NULLIF(mi.variant_id, 0), NULLIF(ppi.variant_id, 0))
                     LEFT JOIN products p ON p.id = COALESCE(NULLIF(qg.product_id, 0), NULLIF(mi.product_id, 0), NULLIF(ppi.product_id, 0), pv.product_id)
                     LEFT JOIN concerns c ON c.id = qg.concern_id
                     LEFT JOIN users u ON u.id = qg.created_by
                     {$soldJoinSql}
                     {$availJoinSql}
                     WHERE qg.created_at >= ? AND qg.created_at <= ?
                     " . $cWhere('qg.concern_id') . $sWhere('qg.created_by') . "
                     ORDER BY qg.id DESC",
                    $csParams([$startDateTime, $endDateTime])
                ) ?: [];

                $plExpStat = self::fetchPeriodExpenseTotals($startDateOnly, $endDateOnly, $cWhere, $sWhere, $csParams);
                $plExpensesTotal = (float)$plExpStat['total_cost'];
                $plExpensesPaid = (float)$plExpStat['paid_amount'];
                $plExpensesPending = (float)$plExpStat['pending_amount'];
                $plExpensesCount = (int)$plExpStat['count'];

                $plSummary = [
                    'total_batches'                      => 0,
                    'total_generated_qty'                => 0.0,
                    'total_sold_qty'                     => 0.0,
                    'total_available_qty'                => 0.0,
                    'total_purchase_cost'                => 0.0,
                    'total_expected_selling_value'       => 0.0,
                    'total_expected_profit_loss'         => 0.0,
                    'overall_margin_pct'                 => 0.0,
                    'total_realized_revenue'             => 0.0,
                    'total_realized_cost'                => 0.0,
                    'total_realized_profit_loss'         => 0.0,
                    'total_expenses'                     => $plExpensesTotal,
                    'expenses_paid'                      => $plExpensesPaid,
                    'expenses_pending'                   => $plExpensesPending,
                    'expenses_count'                     => $plExpensesCount,
                    'net_expected_profit_after_expenses' => 0.0,
                    'net_realized_profit_after_expenses' => 0.0,
                    'profit_batches_count'               => 0,
                    'loss_batches_count'                 => 0,
                    'breakeven_batches_count'            => 0,
                ];

                foreach ($plRows as &$pr) {
                    $qty = (float)($pr['generated_qty'] ?? 0);
                    $soldQty = (float)($pr['sold_qty'] ?? 0);
                    $availQty = (float)($pr['available_qty'] ?? 0);
                    $purRate = round((float)($pr['purchase_rate'] ?? 0), 2);
                    $sp = round((float)($pr['selling_price'] ?? 0), 2);
                    $mrp = round((float)($pr['mrp'] ?? 0), 2);

                    $unitPL = round($sp - $purRate, 2);
                    $marginPct = $sp > 0 ? round(($unitPL / $sp) * 100, 2) : 0.0;
                    $markupPct = $purRate > 0 ? round(($unitPL / $purRate) * 100, 2) : 0.0;
                    $totalPurCost = round($qty * $purRate, 2);
                    $totalExpSpVal = round($qty * $sp, 2);
                    $totalExpPL = round($totalExpSpVal - $totalPurCost, 2);

                    $actualSoldRev = round((float)($pr['actual_sold_revenue'] ?? 0), 2);
                    $realizedCost = round($soldQty * $purRate, 2);
                    $realizedPL = round($actualSoldRev - $realizedCost, 2);

                    $plStatus = $unitPL > 0.004 ? 'PROFIT' : ($unitPL < -0.004 ? 'LOSS' : 'BREAK-EVEN');

                    $pr['purchase_rate'] = $purRate;
                    $pr['selling_price'] = $sp;
                    $pr['mrp'] = $mrp;
                    $pr['hsn_code'] = function_exists('cleanHsnCode')
                        ? cleanHsnCode($pr['variant_hsn_code'] ?? '', $pr['mapping_hsn_code'] ?? '', $pr['prod_hsn_code'] ?? '', $pr['bill_hsn_code'] ?? '')
                        : '';
                    $pr['unit_profit_loss'] = $unitPL;
                    $pr['margin_pct'] = $marginPct;
                    $pr['markup_pct'] = $markupPct;
                    $pr['total_purchase_cost'] = $totalPurCost;
                    $pr['total_expected_selling_value'] = $totalExpSpVal;
                    $pr['total_expected_profit_loss'] = $totalExpPL;
                    $pr['realized_cost'] = $realizedCost;
                    $pr['realized_profit_loss'] = $realizedPL;
                    $pr['pl_status'] = $plStatus;

                    $plSummary['total_batches']++;
                    $plSummary['total_generated_qty'] += $qty;
                    $plSummary['total_sold_qty'] += $soldQty;
                    $plSummary['total_available_qty'] += $availQty;
                    $plSummary['total_purchase_cost'] += $totalPurCost;
                    $plSummary['total_expected_selling_value'] += $totalExpSpVal;
                    $plSummary['total_expected_profit_loss'] += $totalExpPL;
                    $plSummary['total_realized_revenue'] += $actualSoldRev;
                    $plSummary['total_realized_cost'] += $realizedCost;
                    $plSummary['total_realized_profit_loss'] += $realizedPL;
                    if ($plStatus === 'PROFIT') {
                        $plSummary['profit_batches_count']++;
                    } elseif ($plStatus === 'LOSS') {
                        $plSummary['loss_batches_count']++;
                    } else {
                        $plSummary['breakeven_batches_count']++;
                    }
                }
                unset($pr);

                $plSummary['overall_margin_pct'] = $plSummary['total_expected_selling_value'] > 0
                    ? round(($plSummary['total_expected_profit_loss'] / $plSummary['total_expected_selling_value']) * 100, 2)
                    : 0.0;
                $plSummary['net_expected_profit_after_expenses'] = round($plSummary['total_expected_profit_loss'] - $plExpensesTotal, 2);
                $plSummary['net_realized_profit_after_expenses'] = round($plSummary['total_realized_profit_loss'] - $plExpensesTotal, 2);

                $data['qr_profit_loss'] = $plRows;
                $data['qr_profit_loss_summary'] = $plSummary;
            } catch (\Throwable $e) {
                $data['qr_profit_loss'] = [];
                $data['qr_profit_loss_summary'] = [];
            }
        }

        // 19b. Cutting Outwards
        if (in_array('cutting_outwards', $selectedModules, true)) {
            try {
                $data['cutting_outwards'] = Database::fetchAll(
                    "SELECT co.id, co.outward_number, co.outward_date, co.total_batches, co.total_cut_qty,
                            co.vehicle_number, co.driver_name, co.notes, co.inward_status, co.inwarded_at,
                            c_src.code AS concern_code, c_src.name AS concern_name,
                            c_dest.code AS dest_concern_code, c_dest.name AS dest_concern_name,
                            (SELECT GROUP_CONCAT(coi.batch_number SEPARATOR ', ') FROM cutting_outward_items coi WHERE coi.cutting_outward_id = co.id) AS batch_numbers_csv,
                            u.full_name AS created_by_name
                     FROM cutting_outwards co
                     LEFT JOIN concerns c_src ON c_src.id = COALESCE(co.concern_id, 1)
                     LEFT JOIN concerns c_dest ON c_dest.id = co.destination_concern_id
                     LEFT JOIN users u ON u.id = co.created_by
                     WHERE co.outward_date >= ? AND co.outward_date <= ?
                     " . $cWhere('co.concern_id') . $sWhere('co.created_by') . "
                     ORDER BY co.id DESC",
                    $csParams([$startDateOnly, $endDateOnly])
                );
            } catch (\Throwable $e) {
                $data['cutting_outwards'] = [];
            }
        }

        // 19c. Damage Outwards
        if (in_array('damage_outwards', $selectedModules, true)) {
            try {
                $data['damage_outwards'] = Database::fetchAll(
                    "SELECT do.id, do.outward_number, do.outward_date, do.total_items,
                            do.vehicle_number, do.driver_name, do.notes, do.inward_status, do.inwarded_at,
                            c_src.code AS concern_code, c_src.name AS concern_name,
                            c_dest.code AS dest_concern_code, c_dest.name AS dest_concern_name,
                            (SELECT GROUP_CONCAT(doi.damage_number SEPARATOR ', ') FROM damage_outward_items doi WHERE doi.damage_outward_id = do.id) AS damage_numbers_csv,
                            (SELECT COALESCE(SUM(doi.damaged_quantity), 0) FROM damage_outward_items doi WHERE doi.damage_outward_id = do.id) AS total_damaged_qty,
                            (SELECT COALESCE(SUM(doi.damaged_weight), 0) FROM damage_outward_items doi WHERE doi.damage_outward_id = do.id) AS total_damaged_weight,
                            u.full_name AS created_by_name
                     FROM damage_outwards do
                     LEFT JOIN concerns c_src ON c_src.id = COALESCE(do.concern_id, 1)
                     LEFT JOIN concerns c_dest ON c_dest.id = do.destination_concern_id
                     LEFT JOIN users u ON u.id = do.created_by
                     WHERE do.outward_date >= ? AND do.outward_date <= ?
                     " . $cWhere('do.concern_id') . $sWhere('do.created_by') . "
                     ORDER BY do.id DESC",
                    $csParams([$startDateOnly, $endDateOnly])
                );
            } catch (\Throwable $e) {
                $data['damage_outwards'] = [];
            }
        }

        // 19d. POS Coupons
        if (in_array('coupons', $selectedModules, true)) {
            try {
                $data['coupons'] = Database::fetchAll(
                    "SELECT pc.id, pc.coupon_code, pc.title, pc.customer_name, pc.customer_phone,
                            pc.discount_type, pc.discount_value, pc.min_redemption_amount,
                            pc.max_uses, pc.used_count, pc.status, pc.expires_at, pc.created_at,
                            c.code AS concern_code, c.name AS concern_name,
                            pb_iss.bill_number AS issued_bill_number,
                            pb_red.bill_number AS redeemed_bill_number,
                            u.full_name AS created_by_name
                     FROM pos_coupons pc
                     LEFT JOIN concerns c ON c.id = COALESCE(pc.concern_id, 1)
                     LEFT JOIN production_bills pb_iss ON pb_iss.id = pc.issued_bill_id
                     LEFT JOIN production_bills pb_red ON pb_red.id = pc.redeemed_bill_id
                     LEFT JOIN users u ON u.id = pc.created_by
                     WHERE pc.created_at >= ? AND pc.created_at <= ?
                     " . $cWhere('pc.concern_id') . $sWhere('pc.created_by') . "
                     ORDER BY pc.id DESC",
                    $csParams([$startDateTime, $endDateTime])
                );
            } catch (\Throwable $e) {
                $data['coupons'] = [];
            }
        }

        // 19e. HSN Config & Category/Product Mapping
        if (in_array('hsn_config', $selectedModules, true)) {
            try {
                $data['hsn_config'] = Database::fetchAll(
                    "SELECT h.id, h.hsn_code, h.gst_percentage, h.categories, h.subcategories,
                            h.sub_subcategories, h.product, h.is_active, h.created_at,
                            0 AS mapped_products_count,
                            0 AS mapped_variants_count,
                            0 AS qr_batch_count,
                            0 AS qr_total_qty
                     FROM production_hsn_config h
                     ORDER BY h.hsn_code ASC"
                ) ?: [];
            } catch (\Throwable $e) {
                error_log('ExportService hsn_config error: ' . $e->getMessage());
                $data['hsn_config'] = [];
            }
        }

        // 20. Inventory (On-Hand Balances)
        if (in_array('inventory', $selectedModules, true)) {
            $data['inventory'] = Database::fetchAll(
                "SELECT sb.id, sb.location_type, sb.stock_state, sb.quantity, sb.last_updated,
                        c.code AS concern_code, c.name AS concern_name,
                        pv.variant_code, pv.mrp, pv.selling_price, pv.purchase_price,
                        p.name AS product_name,
                        sz.name AS size_name, col.name AS color_name,
                        CASE WHEN sb.location_type = 'WAREHOUSE' THEN w.name ELSE pu.name END AS location_name
                 FROM stock_balances sb
                 JOIN product_variants pv ON pv.id = sb.variant_id
                 JOIN products p ON p.id = pv.product_id
                 LEFT JOIN sizes sz ON sz.id = pv.size_id
                 LEFT JOIN colors col ON col.id = pv.color_id
                 LEFT JOIN warehouses w ON (w.id = sb.location_id AND sb.location_type = 'WAREHOUSE')
                 LEFT JOIN production_units pu ON (pu.id = sb.location_id AND sb.location_type = 'PRODUCTION_UNIT')
                 LEFT JOIN concerns c ON c.id = sb.concern_id
                 WHERE sb.quantity > 0
                 " . $cWhere('sb.concern_id') . "
                 ORDER BY p.name ASC, pv.variant_code ASC",
                $hasConcerns ? $concernIds : []
            );
        }

        // 21. Warehouse Rework & Repairs
        if (in_array('warehouse_rework', $selectedModules, true)) {
            $data['warehouse_rework'] = Database::fetchAll(
                "SELECT pwr.id, pwr.rework_number, pwr.quantity, pwr.repaired_qty, pwr.scrapped_qty,
                        c.code AS concern_code, c.name AS concern_name,
                        pwr.defect_type, pwr.damage_reason, pwr.defect_notes, pwr.status,
                        pwr.received_date, pwr.challan_number, pwr.created_at,
                        w.name AS warehouse_name, p.name AS product_name, pv.variant_code
                 FROM production_warehouse_reworks pwr
                 LEFT JOIN warehouses w ON w.id = pwr.warehouse_id
                 LEFT JOIN products p ON p.id = pwr.product_id
                 LEFT JOIN product_variants pv ON pv.id = pwr.variant_id
                 LEFT JOIN concerns c ON c.id = pwr.concern_id
                 WHERE pwr.created_at >= ? AND pwr.created_at <= ?
                 " . $cWhere('pwr.concern_id') . $s2Where('pwr.created_by', 'pwr.received_by') . "
                 ORDER BY pwr.id DESC",
                $csParams([$startDateTime, $endDateTime], 2)
            );
        }

        // 22. Fixed Assets Register
        if (in_array('assets', $selectedModules, true)) {
            $data['assets'] = Database::fetchAll(
                "SELECT a.id, a.asset_code, a.name, a.brand, a.model_number, a.serial_number,
                        c.code AS concern_code, c.name AS concern_name,
                        a.purchase_date, a.purchase_cost, a.current_book_value, a.salvage_value,
                        a.useful_life_years, a.vendor_name, a.invoice_number, a.status,
                        a.condition_state, a.location_type, ac.name AS category_name
                 FROM assets a
                 LEFT JOIN asset_categories ac ON ac.id = a.category_id
                 LEFT JOIN concerns c ON c.id = a.concern_id
                 WHERE ((a.purchase_date >= ? AND a.purchase_date <= ?) OR (a.created_at >= ? AND a.created_at <= ?))
                 " . $cWhere('a.concern_id') . $sWhere('a.created_by') . "
                 ORDER BY a.id DESC",
                $csParams([$startDateOnly, $endDateOnly, $startDateTime, $endDateTime])
            );
        }

        // 23. Asset Maintenance & Service Logs
        if (in_array('asset_maintenance', $selectedModules, true)) {
            $data['asset_maintenance'] = Database::fetchAll(
                "SELECT aml.id, aml.log_number, a.asset_code, a.name AS asset_name,
                        c.code AS concern_code, c.name AS concern_name,
                        aml.service_type, aml.issue_description, aml.action_taken,
                        aml.serviced_by_vendor, aml.technician_name, aml.service_cost,
                        aml.parts_replaced, aml.service_date, aml.next_due_date,
                        aml.downtime_hours, aml.status
                 FROM asset_maintenance_logs aml
                 JOIN assets a ON a.id = aml.asset_id
                 LEFT JOIN concerns c ON c.id = aml.concern_id
                 WHERE aml.service_date >= ? AND aml.service_date <= ?
                 " . $cWhere('aml.concern_id') . $sWhere('aml.created_by') . "
                 ORDER BY aml.id DESC",
                $csParams([$startDateOnly, $endDateOnly])
            );
        }

        // 24. Cash Management & Register Shifts
        if (in_array('cash_flow', $selectedModules, true)) {
            $data['cash_flow_shifts'] = Database::fetchAll(
                "SELECT s.id, s.shift_code, s.opening_float, s.opened_at, s.closed_at,
                        s.expected_cash, s.actual_cash, s.variance, s.status, s.closing_notes,
                        u.full_name AS cashier_name, cu.full_name AS closed_by_name,
                        con.code AS concern_code, con.name AS concern_name
                 FROM shop_shifts s
                 LEFT JOIN users u ON u.id = s.cashier_id
                 LEFT JOIN users cu ON cu.id = s.closed_by
                 LEFT JOIN concerns con ON con.id = COALESCE(s.concern_id, 1)
                 WHERE s.opened_at >= ? AND s.opened_at <= ?
                 " . $cWhere('s.concern_id') . $s2Where('s.cashier_id', 's.closed_by') . "
                 ORDER BY s.id DESC",
                $csParams([$startDateTime, $endDateTime], 2)
            );

            $data['cash_flow'] = Database::fetchAll(
                "SELECT c.id, c.tx_number, c.transaction_type, c.flow, c.payment_mode, c.amount,
                        c.source_or_recipient, c.reference_number AS reference_type, NULL AS reference_id,
                        c.reason AS notes, c.created_at, s.shift_code, u.full_name AS user_name,
                        con.code AS concern_code, con.name AS concern_name
                 FROM cash_flow_transactions c
                 LEFT JOIN shop_shifts s ON s.id = c.shift_id
                 LEFT JOIN users u ON u.id = c.created_by
                 LEFT JOIN concerns con ON con.id = COALESCE(c.concern_id, 1)
                 WHERE c.created_at >= ? AND c.created_at <= ?
                 " . $cWhere('c.concern_id') . $sWhere('c.created_by') . "
                 ORDER BY c.id DESC",
                $csParams([$startDateTime, $endDateTime])
            );
        }

        // =========================================================================
        // EXECUTIVE FINANCIAL & OPERATIONAL STOCK RECONCILIATION SUMMARY
        // All summary stats are concern-scoped when concern filter is active.
        // =========================================================================
        // Billing Revenue & Sold Pieces (Optimized single-pass query)
        // Standard bills only (excludes separated direct bills)
        $billStat = Database::fetchOne(
            "SELECT COUNT(DISTINCT pb.id) AS bill_count,
                    COALESCE(SUM(pb.subtotal), 0) AS taxable_amt,
                    COALESCE(SUM(pb.tax_amount), 0) AS gst_amt,
                    COALESCE(SUM(pb.total_amount), 0) AS total_revenue
             FROM production_bills pb
             WHERE pb.bill_date >= ? AND pb.bill_date <= ? AND COALESCE(pb.is_direct_bill, 0) = 0" . $cWhere('pb.concern_id') . $s2Where('COALESCE(pb.staff_id, 0)', 'pb.created_by'),
            $csParams([$startDateOnly, $endDateOnly], 2)
        );
        $billPcs = Database::fetchOne(
            "SELECT COUNT(*) AS total_pcs
             FROM production_bill_item_tags pbit
             JOIN production_bills pb ON pb.id = pbit.bill_id
             WHERE pb.bill_date >= ? AND pb.bill_date <= ? AND COALESCE(pb.is_direct_bill, 0) = 0" . $cWhere('pb.concern_id') . $s2Where('COALESCE(pb.staff_id, 0)', 'pb.created_by'),
            $csParams([$startDateOnly, $endDateOnly], 2)
        );
        $billingPieces  = (int)($billPcs['total_pcs'] ?? 0);
        $billingTotal   = (float)($billStat['total_revenue'] ?? 0);
        $billingTaxable = (float)($billStat['taxable_amt'] ?? 0);
        $billingGst     = (float)($billStat['gst_amt'] ?? 0);
        $billingCount   = (int)($billStat['bill_count'] ?? 0);

        // Direct Bills (Separated Sales Invoices - tracked separately)
        $directBillStat = Database::fetchOne(
            "SELECT COUNT(DISTINCT pb.id) AS bill_count,
                    COALESCE(SUM(pb.subtotal), 0) AS taxable_amt,
                    COALESCE(SUM(pb.tax_amount), 0) AS gst_amt,
                    COALESCE(SUM(pb.total_amount), 0) AS total_revenue
             FROM production_bills pb
             WHERE pb.bill_date >= ? AND pb.bill_date <= ? AND COALESCE(pb.is_direct_bill, 0) = 1" . $cWhere('pb.concern_id') . $s2Where('COALESCE(pb.staff_id, 0)', 'pb.created_by'),
            $csParams([$startDateOnly, $endDateOnly], 2)
        );
        $directBillPcs = Database::fetchOne(
            "SELECT COUNT(*) AS total_pcs
             FROM production_bill_item_tags pbit
             JOIN production_bills pb ON pb.id = pbit.bill_id
             WHERE pb.bill_date >= ? AND pb.bill_date <= ? AND COALESCE(pb.is_direct_bill, 0) = 1" . $cWhere('pb.concern_id') . $s2Where('COALESCE(pb.staff_id, 0)', 'pb.created_by'),
            $csParams([$startDateOnly, $endDateOnly], 2)
        );
        $directBillingPieces  = (int)($directBillPcs['total_pcs'] ?? 0);
        $directBillingTotal   = (float)($directBillStat['total_revenue'] ?? 0);
        $directBillingTaxable = (float)($directBillStat['taxable_amt'] ?? 0);
        $directBillingGst     = (float)($directBillStat['gst_amt'] ?? 0);
        $directBillingCount   = (int)($directBillStat['bill_count'] ?? 0);

        // Scrap / Wastage Revenue
        $cWastage = Database::fetchOne(
            "SELECT COALESCE(SUM(weight), 0) AS weight, COALESCE(SUM(total_amount), 0) AS rev
             FROM wastage_sales
             WHERE sale_date >= ? AND sale_date <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateOnly, $endDateOnly])
        );
        $sWastage = Database::fetchOne(
            "SELECT COALESCE(SUM(quantity), 0) AS weight, COALESCE(SUM(total_amount), 0) AS rev
             FROM stitching_wastage_sales
             WHERE sale_date >= ? AND sale_date <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateOnly, $endDateOnly])
        );
        $wastageCuttingRev   = (float)($cWastage['rev'] ?? 0);
        $wastageStitchingRev = (float)($sWastage['rev'] ?? 0);
        $wastageTotalRev     = $wastageCuttingRev + $wastageStitchingRev;

        // Total Gross Revenue / Inflows
        $grossRevenue = $billingTotal + $wastageTotalRev;

        // Expenditures / Outflows: Purchases
        $purStat = Database::fetchOne(
            "SELECT COUNT(*) AS count, COALESCE(SUM(total_amount), 0) AS total_cost
             FROM production_purchases
             WHERE purchase_date >= ? AND purchase_date <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateOnly, $endDateOnly])
        );
        $purchasesCost  = (float)($purStat['total_cost'] ?? 0);
        $purchasesCount = (int)($purStat['count'] ?? 0);

        // Expenditures: Factory Operating & Machinery Expenses
        $expStat = self::fetchPeriodExpenseTotals($startDateOnly, $endDateOnly, $cWhere, $sWhere, $csParams);
        $expensesCost    = (float)$expStat['total_cost'];
        $expensesPaid    = (float)$expStat['paid_amount'];
        $expensesPending = (float)$expStat['pending_amount'];
        $expensesCount   = (int)$expStat['count'];

        // Expenditures: Customer Returns Reversal / Refunds
        $retStat = Database::fetchOne(
            "SELECT COUNT(*) AS count,
                    COALESCE(SUM(total_returned_qty), 0) AS returned_pcs,
                    COALESCE(SUM(subtotal), 0) AS taxable_reversal,
                    COALESCE(SUM(gst_reversal_amount), 0) AS gst_reversal,
                    COALESCE(SUM(net_amount), 0) AS net_refund
             FROM production_returns
             WHERE created_at >= ? AND created_at <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateTime, $endDateTime])
        );
        $returnsRefund  = (float)($retStat['net_refund'] ?? 0);
        $returnsCount   = (int)($retStat['count'] ?? 0);
        $returnsPieces  = (int)($retStat['returned_pcs'] ?? 0);

        // Total Outflow / Cost
        $totalExpenditure = $purchasesCost + $expensesCost + $returnsRefund;
        $netProfitLoss    = $grossRevenue - $totalExpenditure;
        $profitMarginPct  = ($grossRevenue > 0) ? round(($netProfitLoss / $grossRevenue) * 100, 2) : 0.0;

        // Operational Stock Pipeline Metrics
        $rollsStat = Database::fetchOne(
            "SELECT COUNT(*) as rolls_count, COALESCE(SUM(weight), 0) as weight_kg, COALESCE(SUM(price), 0) as total_value
             FROM seller_rolls
             WHERE created_at >= ? AND created_at <= ?" . $cWhere('concern_id'),
            $cParams([$startDateTime, $endDateTime])
        );
        $cutStat = Database::fetchOne(
            "SELECT COUNT(*) as batches_count, COALESCE(SUM(cut_qty), 0) as cut_pieces, COALESCE(SUM(wastage_qty), 0) as wastage_kg
             FROM cutting_batches
             WHERE created_at >= ? AND created_at <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateTime, $endDateTime])
        );
        $stitchStat = Database::fetchOne(
            "SELECT COUNT(*) as batches_count, COALESCE(SUM(stitched_qty), 0) as stitched_pieces,
                    COALESCE(SUM(rework_qty), 0) as rework_pieces, COALESCE(SUM(rejected_qty), 0) as rejected_pieces
             FROM stitching_batches
             WHERE created_at >= ? AND created_at <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateTime, $endDateTime])
        );
        $qcStat = Database::fetchOne(
            "SELECT COUNT(*) as batches_count, COALESCE(SUM(total_qty), 0) as inspected_pieces,
                    COALESCE(SUM(passed_qty), 0) as passed_pieces, COALESCE(SUM(rework_qty), 0) as rework_pieces,
                    COALESCE(SUM(rejected_qty), 0) as rejected_pieces
             FROM qc_batches
             WHERE created_at >= ? AND created_at <= ?" . $cWhere('concern_id') . $sWhere('inspector_id'),
            $csParams([$startDateTime, $endDateTime])
        );
        $batchStat = Database::fetchOne(
            "SELECT COUNT(*) as batches_count, COALESCE(SUM(box_count), 0) as box_count,
                    COALESCE(SUM(CASE WHEN total_qty > 0 THEN total_qty ELSE quantity END), 0) as packed_pieces
             FROM production_batches
             WHERE ((packed_date >= ? AND packed_date <= ?)
                OR (packed_date IS NULL AND created_at >= ? AND created_at <= ?))" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateOnly, $endDateOnly, $startDateTime, $endDateTime])
        );
        $outwardStat = Database::fetchOne(
            "SELECT COUNT(*) as outward_count, COALESCE(SUM(total_boxes), 0) as total_boxes,
                    COALESCE(SUM(CASE WHEN total_quantity > 0 THEN total_quantity ELSE quantity END), 0) as dispatched_pieces
             FROM production_outwards
             WHERE ((dispatch_date >= ? AND dispatch_date <= ?)
                OR (dispatch_date IS NULL AND created_at >= ? AND created_at <= ?))" . $cWhere('concern_id') . $s2Where('created_by', 'received_by'),
            $csParams([$startDateOnly, $endDateOnly, $startDateTime, $endDateTime], 2)
        );
        $stockReqStat = Database::fetchOne(
            "SELECT COUNT(*) as req_count, COALESCE(SUM(total_requested_pieces), 0) as requested_pieces,
                    COALESCE(SUM(fulfilled_pieces), 0) as fulfilled_pieces
             FROM production_stock_requests
             WHERE created_at >= ? AND created_at <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
            $csParams([$startDateTime, $endDateTime])
        );

        $qcInspected     = (int)($qcStat['inspected_pieces'] ?? 0);
        $qcPassed        = (int)($qcStat['passed_pieces'] ?? 0);
        $qcYieldPct      = ($qcInspected > 0) ? round(($qcPassed / $qcInspected) * 100, 2) : 0.0;
        $packedPcs       = (int)($batchStat['packed_pieces'] ?? 0);
        $dispatchedPcs   = (int)($outwardStat['dispatched_pieces'] ?? 0);
        $onHandEstimated = max(0, $packedPcs - $dispatchedPcs - $billingPieces);

        $data['summary'] = [
            'financial' => [
                'billing_count'          => $billingCount,
                'billing_pieces'         => $billingPieces,
                'billing_taxable'        => $billingTaxable,
                'billing_gst'            => $billingGst,
                'billing_total'          => $billingTotal,
                'direct_billing_count'   => $directBillingCount,
                'direct_billing_pieces'  => $directBillingPieces,
                'direct_billing_taxable' => $directBillingTaxable,
                'direct_billing_gst'     => $directBillingGst,
                'direct_billing_total'   => $directBillingTotal,
                'wastage_cutting'    => $wastageCuttingRev,
                'wastage_stitching'  => $wastageStitchingRev,
                'wastage_total'      => $wastageTotalRev,
                'gross_revenue'      => $grossRevenue,
                'purchases_count'    => $purchasesCount,
                'purchases_total'    => $purchasesCost,
                'expenses_count'     => $expensesCount,
                'expenses_total'     => $expensesCost,
                'expenses_paid'      => $expensesPaid,
                'expenses_pending'   => $expensesPending,
                'returns_count'      => $returnsCount,
                'returns_pieces'     => $returnsPieces,
                'returns_total'      => $returnsRefund,
                'total_expenditure'  => $totalExpenditure,
                'net_profit_loss'    => $netProfitLoss,
                'profit_margin_pct'  => $profitMarginPct,
            ],
            'stock' => [
                'inward_rolls_count'     => (int)($rollsStat['rolls_count'] ?? 0),
                'inward_weight_kg'       => (float)($rollsStat['weight_kg'] ?? 0),
                'inward_value'           => (float)($rollsStat['total_value'] ?? 0),
                'cuttings_batches_count' => (int)($cutStat['batches_count'] ?? 0),
                'cuttings_pieces'        => (int)($cutStat['cut_pieces'] ?? 0),
                'cuttings_wastage_kg'    => (float)($cutStat['wastage_kg'] ?? 0),
                'stitching_batches_count'=> (int)($stitchStat['batches_count'] ?? 0),
                'stitching_pieces'       => (int)($stitchStat['stitched_pieces'] ?? 0),
                'stitching_rework'       => (int)($stitchStat['rework_pieces'] ?? 0),
                'stitching_rejected'     => (int)($stitchStat['rejected_pieces'] ?? 0),
                'qc_batches_count'       => (int)($qcStat['batches_count'] ?? 0),
                'qc_inspected_pieces'    => $qcInspected,
                'qc_passed_pieces'       => $qcPassed,
                'qc_rework_pieces'       => (int)($qcStat['rework_pieces'] ?? 0),
                'qc_rejected_pieces'     => (int)($qcStat['rejected_pieces'] ?? 0),
                'qc_yield_pct'           => $qcYieldPct,
                'batches_count'          => (int)($batchStat['batches_count'] ?? 0),
                'batches_boxes'          => (int)($batchStat['box_count'] ?? 0),
                'batches_pieces'         => $packedPcs,
                'outward_count'          => (int)($outwardStat['outward_count'] ?? 0),
                'outward_boxes'          => (int)($outwardStat['total_boxes'] ?? 0),
                'outward_pieces'         => $dispatchedPcs,
                'billing_pieces'         => $billingPieces,
                'stock_on_hand_pieces'   => $onHandEstimated,
                'stock_req_count'        => (int)($stockReqStat['req_count'] ?? 0),
                'stock_req_pieces'       => (int)($stockReqStat['requested_pieces'] ?? 0),
                'stock_req_fulfilled'    => (int)($stockReqStat['fulfilled_pieces'] ?? 0),
            ]
        ];

        return $data;
    }

    /**
     * Generate and stream CSV export directly to browser output.
     * Formats all numbers with pure decimal notation (no comma thousands separators)
     * so Microsoft Excel interprets all values natively as numeric data.
     */
    public static function streamCsv(string $periodLabel, string $startDate, string $endDate, array $data, ?array $facility = null, array $selectedConcerns = [], ?array $selectedStaff = null): void
    {
        $facility = $facility ?? (class_exists('ProductionUnit') ? \ProductionUnit::getActiveFacility() : []);
        $facilityName = !empty($facility['name']) ? strtoupper($facility['name']) : 'PRODUCTION MANUFACTURING FACILITY';

        $filenamePrefix = !empty($_REQUEST['custom_filename']) ? trim((string)$_REQUEST['custom_filename']) : 'export_report';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filenamePrefix . '_' . date('Ymd_His') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Microsoft Excel recognition
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

        // 1. Facility Header
        fputcsv($out, [$facilityName . ' — COMPREHENSIVE DATA EXPORT REPORT']);
        if (!empty($selectedStaff['full_name'])) {
            $staffLabel = $selectedStaff['full_name']
                . (!empty($selectedStaff['emp_id']) ? ' [' . $selectedStaff['emp_id'] . ']' : '')
                . (!empty($selectedStaff['username']) ? ' (@' . $selectedStaff['username'] . ')' : '');
            fputcsv($out, ['Staff Filter:', $staffLabel]);
        }
        if (!empty($facility['address'])) {
            fputcsv($out, ['Facility Address:', str_replace(["\r\n", "\n", "\r"], ' ', (string)$facility['address'])]);
        }
        fputcsv($out, [
            'Unit Code:', $facility['code'] ?? 'PU-01',
            'Phone / Contact:', $facility['phone'] ?? '-',
            'GSTIN:', $facility['gst_number'] ?? '-'
        ]);
        fputcsv($out, ['Report Period:', $periodLabel, "From: {$startDate}", "To: {$endDate}"]);
        fputcsv($out, ['Generated Timestamp:', date('Y-m-d H:i:s') . ' IST']);
        if (!empty($selectedConcerns)) {
            $concernLabels = array_map(function($c) {
                return '[' . ($c['code'] ?? '') . '] ' . ($c['name'] ?? '');
            }, $selectedConcerns);
            fputcsv($out, ['Business Concern Scope:', implode(' | ', $concernLabels)]);
        } else {
            fputcsv($out, ['Business Concern Scope:', 'All Concerns (Consolidated Enterprise)']);
        }
        fputcsv($out, []); // Blank separator line

        // 2. Executive Financial Summary (Income & Loss)
        if (!empty($data['summary']['financial'])) {
            $fin = $data['summary']['financial'];
            fputcsv($out, ['=== EXECUTIVE FINANCIAL PERFORMANCE (REVENUE, COSTS & PROFIT / LOSS) ===']);
            fputcsv($out, ['Financial Metric', 'Value (INR)', 'Details / Component Breakdown']);
            fputcsv($out, ['Direct Factory Billing Sales', number_format($fin['billing_total'], 2, '.', ''), "Taxable: " . number_format($fin['billing_taxable'], 2, '.', '') . " + GST: " . number_format($fin['billing_gst'], 2, '.', '') . " ({$fin['billing_count']} bills, {$fin['billing_pieces']} pcs)"]);
            fputcsv($out, ['Cutting & Stitching Scrap Sales', number_format($fin['wastage_total'], 2, '.', ''), "Cutting Scrap: " . number_format($fin['wastage_cutting'], 2, '.', '') . " + Stitching Scrap: " . number_format($fin['wastage_stitching'], 2, '.', '')]);
            fputcsv($out, ['TOTAL GROSS REVENUE (INFLOW)', number_format($fin['gross_revenue'], 2, '.', ''), 'All Sales Revenue Inflow for the Period']);
            fputcsv($out, ['Fabric & Material Purchases', number_format($fin['purchases_total'], 2, '.', ''), "{$fin['purchases_count']} Material Purchase Orders"]);
            fputcsv($out, ['Factory Operating & Asset Expenses', number_format($fin['expenses_total'], 2, '.', ''), "Paid: " . number_format($fin['expenses_paid'], 2, '.', '') . " / Pending: " . number_format($fin['expenses_pending'], 2, '.', '')]);
            fputcsv($out, ['Customer Returns Reversal / Refunds', number_format($fin['returns_total'], 2, '.', ''), "{$fin['returns_count']} Returns ({$fin['returns_pieces']} pcs returned)"]);
            fputcsv($out, ['TOTAL OPERATING EXPENDITURES (OUTFLOW)', number_format($fin['total_expenditure'], 2, '.', ''), 'Purchases + Operating Expenses + Return Refunds']);
            fputcsv($out, ['NET PROFIT / LOSS', number_format($fin['net_profit_loss'], 2, '.', ''), ($fin['net_profit_loss'] >= 0 ? 'NET OPERATING PROFIT' : 'NET OPERATING LOSS')]);
            fputcsv($out, ['OPERATING MARGIN (%)', number_format($fin['profit_margin_pct'], 2, '.', '') . '%', 'Net Profit Margin on Gross Inflow']);
            fputcsv($out, []);
        }

        // 3. Executive Stock Pipeline & Production Volume
        if (!empty($data['summary']['stock'])) {
            $stk = $data['summary']['stock'];
            fputcsv($out, ['=== PRODUCTION PIPELINE & STOCK INVENTORY RECONCILIATION ===']);
            fputcsv($out, ['Operational Stage', 'Count / Batches', 'Primary Units', 'Secondary Metric']);
            fputcsv($out, ['Fabric Rolls Inward', $stk['inward_rolls_count'] . ' Rolls', number_format($stk['inward_weight_kg'], 2, '.', '') . ' kg', 'Value: INR ' . number_format($stk['inward_value'], 2, '.', '')]);
            fputcsv($out, ['Cutting Output', $stk['cuttings_batches_count'] . ' Batches', $stk['cuttings_pieces'] . ' Cut Pcs', 'Scrap: ' . number_format($stk['cuttings_wastage_kg'], 2, '.', '') . ' kg']);
            fputcsv($out, ['Stitching Output', $stk['stitching_batches_count'] . ' Batches', $stk['stitching_pieces'] . ' Stitched Pcs', "Rework: {$stk['stitching_rework']} / Reject: {$stk['stitching_rejected']}"]);
            fputcsv($out, ['Quality Check (QC)', $stk['qc_batches_count'] . ' Batches', $stk['qc_passed_pieces'] . ' Passed Pcs', "Yield: {$stk['qc_yield_pct']}% / Inspected: {$stk['qc_inspected_pieces']}"]);
            fputcsv($out, ['Finished Goods Packed (Batches)', $stk['batches_count'] . ' Batches', $stk['batches_pieces'] . ' Pcs Packed', $stk['batches_boxes'] . ' Master Cartons']);
            fputcsv($out, ['Dispatched to Warehouses (Outward)', $stk['outward_count'] . ' Outwards', $stk['outward_pieces'] . ' Dispatched Pcs', $stk['outward_boxes'] . ' Cartons Dispatched']);
            fputcsv($out, ['Direct Factory Sales (Billed)', ($data['summary']['financial']['billing_count'] ?? 0) . ' Invoices', $stk['billing_pieces'] . ' Sold Pcs', 'Direct Billed Pieces']);
            fputcsv($out, ['Warehouse Stock Requisitions', $stk['stock_req_count'] . ' Requisitions', $stk['stock_req_fulfilled'] . ' Fulfilled Pcs', "Total Requested: {$stk['stock_req_pieces']} Pcs"]);
            fputcsv($out, ['Estimated Finished Stock On-Hand', '-', $stk['stock_on_hand_pieces'] . ' Finished Pcs', 'Packed minus Dispatched & Sold']);
            fputcsv($out, []);
        }

        // =========================================================================
        // DETAILED MODULE DATA TABLES
        // =========================================================================

        // 1. Purchases
        if (!empty($data['purchases'])) {
            fputcsv($out, ['=== 1. FABRIC & MATERIAL PURCHASES (PO ORDERS) ===']);
            fputcsv($out, ['Purchase / PO #', 'Purchase Type', 'Purchase Date', 'Supplier', 'Invoice #', 'GRN #', 'Inward Status', 'Accounts Status', 'Total Items', 'Fabric Rolls Count', 'Total Qty (pcs)', 'Total Weight (kg)', 'Total Value (INR)', 'Notes', 'Concern']);
            foreach ($data['purchases'] as $pur) {
                fputcsv($out, [
                    $pur['purchase_number'],
                    $pur['purchase_type'] ?? 'FABRIC_ROLL',
                    date('d M Y', strtotime($pur['purchase_date'])),
                    $pur['supplier_company'] ?: ($pur['supplier_name'] ?? 'Direct Supplier'),
                    $pur['invoice_number'] ?: '-',
                    $pur['grn_number'] ?: '-',
                    !empty($pur['is_inwarded']) ? 'INWARDED' : 'PENDING',
                    $pur['accounts_status'] ?? 'VERIFIED',
                    (int)$pur['total_items'],
                    (int)$pur['total_rolls'],
                    (int)($pur['total_qty'] ?? 0),
                    number_format((float)$pur['total_weight'], 2, '.', ''),
                    number_format((float)$pur['total_amount'], 2, '.', ''),
                    $pur['notes'] ?? '',
                    $pur['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 2. Rolls & Inwards
        if (!empty($data['rolls'])) {
            fputcsv($out, ['=== 2. FABRIC ROLLS & INWARDS ===']);
            fputcsv($out, ['Roll Number', 'Inward Date', 'Supplier', 'Fabric Type', 'Color', 'Weight (kg)', 'Cost/kg (INR)', 'Total Cost (INR)', 'Status', 'Concern']);
            foreach ($data['rolls'] as $r) {
                fputcsv($out, [
                    $r['roll_number'],
                    !empty($r['created_at']) ? date('d M Y', strtotime($r['created_at'])) : '-',
                    $r['supplier_company'] ?: ($r['supplier_name'] ?? 'Direct Supplier'),
                    $r['fabric_type'] ?? '-',
                    $r['color'] ?? '-',
                    number_format((float)($r['weight'] ?? 0), 2, '.', ''),
                    number_format((float)($r['cost_per_kg'] ?? 0), 2, '.', ''),
                    number_format((float)($r['total_cost'] ?? 0), 2, '.', ''),
                    $r['status'] ?? 'IN_STOCK',
                    $r['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 3. Programs
        if (!empty($data['programs'])) {
            fputcsv($out, ['=== 3. PRODUCTION PROGRAMS ===']);
            fputcsv($out, ['Program Number', 'Program Name', 'Style Code', 'Target Pieces', 'Completed Pieces', 'Status', 'Target Date', 'Concern']);
            foreach ($data['programs'] as $p) {
                fputcsv($out, [
                    $p['program_number'],
                    $p['program_name'],
                    $p['style_code'] ?? '-',
                    (int)$p['target_pieces'],
                    (int)($p['completed_quantity'] ?? 0),
                    $p['status'],
                    $p['target_date'] ?? '-',
                    $p['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 4. Cuttings
        if (!empty($data['cuttings'])) {
            fputcsv($out, ['=== 4. CUTTING BATCHES ===']);
            fputcsv($out, ['Batch Number', 'Program #', 'Roll Weight (kg)', 'Planned Qty', 'Cut Pieces', 'Wastage Pcs / kg', 'Status', 'Date', 'Concern']);
            foreach ($data['cuttings'] as $c) {
                fputcsv($out, [
                    $c['batch_number'],
                    $c['program_number'] ?? '-',
                    number_format((float)($c['roll_weight'] ?? 0), 2, '.', ''),
                    (int)$c['planned_qty'],
                    (int)$c['actual_pieces'],
                    number_format((float)($c['wastage_qty'] ?? 0), 2, '.', ''),
                    $c['status'],
                    !empty($c['created_at']) ? date('d M Y', strtotime($c['created_at'])) : '-',
                    $c['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 5. Stitching
        if (!empty($data['stitching'])) {
            fputcsv($out, ['=== 5. STITCHING OPERATIONS ===']);
            fputcsv($out, ['Batch Number', 'Program #', 'Target Qty', 'Stitched Pcs', 'Rework Pcs', 'Rejected Pcs', 'Status', 'Date', 'Concern']);
            foreach ($data['stitching'] as $s) {
                fputcsv($out, [
                    $s['batch_number'],
                    $s['program_number'] ?? '-',
                    (int)$s['target_quantity'],
                    (int)$s['completed_quantity'],
                    (int)$s['rework_quantity'],
                    (int)$s['rejected_qty'],
                    $s['status'],
                    !empty($s['created_at']) ? date('d M Y', strtotime($s['created_at'])) : '-',
                    $s['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 6. QC
        if (!empty($data['qc'])) {
            fputcsv($out, ['=== 6. QUALITY CONTROL (QC) INSPECTIONS ===']);
            fputcsv($out, ['QC Inspection #', 'Batch Number', 'Program #', 'Inspected Pcs', 'Passed Pcs', 'Rework Pcs', 'Rejected Pcs', 'Yield %', 'Status', 'Date', 'Concern']);
            foreach ($data['qc'] as $q) {
                fputcsv($out, [
                    $q['qc_number'],
                    $q['batch_number'] ?? '-',
                    $q['program_number'] ?? '-',
                    (int)$q['inspected_quantity'],
                    (int)$q['passed_quantity'],
                    (int)$q['rework_quantity'],
                    (int)$q['rejected_quantity'],
                    number_format((float)$q['yield_percentage'], 2, '.', '') . '%',
                    $q['status'],
                    !empty($q['created_at']) ? date('d M Y', strtotime($q['created_at'])) : '-',
                    $q['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 7. Batches (Packed Master Cartons)
        if (!empty($data['batches'])) {
            fputcsv($out, ['=== 7. FINISHED GOODS PACKING BATCHES ===']);
            fputcsv($out, ['Batches #', 'Program #', 'QC Batch #', 'Cartons Count', 'Total Pieces', 'Cost/Pc (INR)', 'Total Value (INR)', 'Destination Warehouse', 'Status', 'Packed Date', 'Concern']);
            foreach ($data['batches'] as $b) {
                fputcsv($out, [
                    $b['batch_number'],
                    $b['program_number'] ?? '-',
                    $b['qc_batch_number'] ?? '-',
                    (int)$b['box_count'],
                    (int)$b['total_pieces'],
                    number_format((float)$b['cost_per_piece'], 2, '.', ''),
                    number_format((float)$b['total_cost'], 2, '.', ''),
                    $b['destination_warehouse'],
                    $b['status'],
                    !empty($b['packed_date']) ? date('d M Y', strtotime($b['packed_date'])) : '-',
                    $b['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 8. Outward & Dispatch
        if (!empty($data['outward'])) {
            fputcsv($out, ['=== 8. WAREHOUSE OUTWARD DISPATCHES ===']);
            fputcsv($out, ['Outward #', 'Batches #', 'Destination Warehouse', 'Boxes Dispatched', 'Pieces Dispatched', 'Transporter', 'Vehicle #', 'LR / Docket #', 'Driver', 'Status', 'Dispatch Date', 'Concern']);
            foreach ($data['outward'] as $o) {
                fputcsv($out, [
                    $o['outward_number'],
                    $o['batch_number'] ?? '-',
                    $o['warehouse_name'],
                    (int)$o['total_boxes'],
                    (int)$o['total_pieces'],
                    $o['transporter_name'],
                    $o['vehicle_number'],
                    $o['lr_number'],
                    $o['driver_name'],
                    $o['status'],
                    !empty($o['dispatch_date']) ? date('d M Y', strtotime($o['dispatch_date'])) : '-',
                    $o['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        if (array_key_exists('stock_ledger', $data)) {
            fputcsv($out, ['=== DETAILED STOCK MOVEMENT LEDGER (OVERALL) ===']);
            fputcsv($out, ['Each month is a separate table. Positive movements are stock added; negative movements are stock removed. Balance is the recorded balance after each transaction.']);

            $monthlyLedger = [];
            foreach ($data['stock_ledger'] as $movement) {
                $monthKey = date('Y-m', strtotime($movement['transaction_date']));
                $monthlyLedger[$monthKey][] = $movement;
            }

            if (!$monthlyLedger) {
                fputcsv($out, ['No stock movements found for the selected period and filters.']);
            }

            foreach ($monthlyLedger as $monthKey => $movements) {
                fputcsv($out, []);
                fputcsv($out, ['=== ' . date('F Y', strtotime($monthKey . '-01')) . ' — OVERALL STOCK MOVEMENTS ===']);
                fputcsv($out, [
                    'Date & Time', 'Transaction ID', 'Location / Warehouse', 'Location Type', 'Stock State', 'Transaction Type',
                    'QR Code', 'QR Type', 'QR Series Start', 'QR Series End', 'Variant ID', 'Variant Code',
                    'Product', 'Material', 'Description', 'Category', 'Subcategory', 'Sub-Subcategory',
                    'Size', 'Color', 'Design / Pattern', 'Design Code', 'HSN', 'GST %', 'Weight',
                    'MRP (INR)', 'Purchase Price (INR)', 'Production Cost (INR)', 'Selling Price (INR)',
                    'Stock Added', 'Stock Removed', 'Net Movement', 'Balance After',
                    'Complementary', 'Source Type', 'Source ID', 'Destination Type', 'Destination ID',
                    'Reference Type', 'Reference ID', 'Notes', 'Updated By', 'Concern',
                ]);
                foreach ($movements as $movement) {
                    fputcsv($out, [
                        $movement['transaction_date'],
                        (int)$movement['transaction_id'],
                        $movement['warehouse_name'] ?? '-',
                        $movement['location_type'] ?? '-',
                        $movement['stock_state'],
                        $movement['transaction_type'],
                        $movement['qr_code'] ?? '-',
                        $movement['qr_type'] ?? '-',
                        $movement['series_start_code'] ?? '-',
                        $movement['series_end_code'] ?? '-',
                        (int)$movement['variant_id'],
                        $movement['variant_code'] ?? '-',
                        $movement['product_name'] ?? '-',
                        $movement['material'] ?? '-',
                        str_replace(["\r\n", "\n", "\r"], ' ', (string)($movement['description'] ?? '')),
                        $movement['category_name'] ?? '-',
                        $movement['subcategory_name'] ?? '-',
                        $movement['sub_subcategory_name'] ?? '-',
                        $movement['size_name'] ?? '-',
                        $movement['color_name'] ?? '-',
                        $movement['design_name'] ?? '-',
                        $movement['design_code'] ?? '-',
                        $movement['hsn_code'] ?? '-',
                        number_format((float)($movement['gst_rate'] ?? 0), 2, '.', ''),
                        number_format((float)($movement['weight'] ?? 0), 3, '.', ''),
                        number_format((float)($movement['mrp'] ?? 0), 2, '.', ''),
                        number_format((float)($movement['purchase_price'] ?? 0), 2, '.', ''),
                        number_format((float)($movement['production_cost'] ?? 0), 2, '.', ''),
                        number_format((float)($movement['selling_price'] ?? 0), 2, '.', ''),
                        number_format((float)$movement['stock_in'], 2, '.', ''),
                        number_format((float)$movement['stock_out'], 2, '.', ''),
                        number_format((float)$movement['movement_quantity'], 2, '.', ''),
                        number_format((float)$movement['balance_after'], 2, '.', ''),
                        !empty($movement['is_complementary']) ? 'YES' : 'NO',
                        $movement['source_type'] ?? '-',
                        $movement['source_id'] ?? '-',
                        $movement['dest_type'] ?? '-',
                        $movement['dest_id'] ?? '-',
                        $movement['reference_type'] ?? '-',
                        $movement['reference_id'] ?? '-',
                        str_replace(["\r\n", "\n", "\r"], ' ', (string)($movement['notes'] ?? '')),
                        $movement['performed_by'] ?? '-',
                        $movement['concern_code'] ?? '-',
                    ]);
                }
            }
            fputcsv($out, []);
        }

        // 9. Standard Billing / Pos Sales
        if (!empty($data['billing'])) {
            fputcsv($out, ['=== 9. STANDARD FACTORY BILLING (NORMAL POS SALES) ===']);
            fputcsv($out, ['Invoice / Bill #', 'Bill Date', 'Client / Buyer Type', 'Customer Name', 'Phone', 'Total Pieces', 'Taxable (INR)', 'GST Tax (INR)', 'Grand Total (INR)', 'Payment Mode', 'Status', 'Concern']);
            foreach ($data['billing'] as $bl) {
                fputcsv($out, [
                    $bl['bill_number'],
                    date('d M Y', strtotime($bl['bill_date'])),
                    $bl['buyer_type'] ?? 'RETAIL',
                    $bl['client_name'],
                    $bl['customer_phone'] ?: '-',
                    (int)$bl['total_pieces'],
                    number_format((float)$bl['subtotal'], 2, '.', ''),
                    number_format((float)$bl['tax_amount'], 2, '.', ''),
                    number_format((float)$bl['total_amount'], 2, '.', ''),
                    $bl['payment_method'] ?? 'CASH',
                    $bl['payment_status'] ?? 'PAID',
                    $bl['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 9b. Direct Bills (Separated Sales Invoices Excluded from Normal Bills)
        if (!empty($data['direct_billing'])) {
            fputcsv($out, ['=== 9b. DIRECT BILLS & SEPARATED SALES (EXCLUDED FROM NORMAL BILLS) ===']);
            fputcsv($out, ['Invoice / Bill #', 'Bill Date', 'Client / Buyer Type', 'Customer Name', 'Phone', 'Total Pieces', 'Taxable (INR)', 'GST Tax (INR)', 'Grand Total (INR)', 'Payment Mode', 'Status', 'Concern']);
            foreach ($data['direct_billing'] as $bl) {
                fputcsv($out, [
                    $bl['bill_number'],
                    date('d M Y', strtotime($bl['bill_date'])),
                    $bl['buyer_type'] ?? 'RETAIL',
                    $bl['client_name'],
                    $bl['customer_phone'] ?: '-',
                    (int)$bl['total_pieces'],
                    number_format((float)$bl['subtotal'], 2, '.', ''),
                    number_format((float)$bl['tax_amount'], 2, '.', ''),
                    number_format((float)$bl['total_amount'], 2, '.', ''),
                    $bl['payment_method'] ?? 'CASH',
                    $bl['payment_status'] ?? 'PAID',
                    $bl['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 10. Customer Returns
        if (!empty($data['returns'])) {
            fputcsv($out, ['=== 10. CUSTOMER RETURNS & CREDIT NOTES ===']);
            fputcsv($out, ['Return #', 'Original Bill #', 'Customer Name', 'Return Type', 'Returned Pcs', 'Disposition', 'Net Refund (INR)', 'Refund Mode', 'Status', 'Return Date', 'Concern']);
            foreach ($data['returns'] as $rt) {
                fputcsv($out, [
                    $rt['return_number'],
                    $rt['bill_number'] ?? '-',
                    $rt['customer_name'] ?? '-',
                    $rt['return_type'] ?? 'REFUND',
                    (int)$rt['total_returned_qty'],
                    $rt['disposition'] ?? 'RESTOCK',
                    number_format((float)$rt['net_amount'], 2, '.', ''),
                    $rt['refund_mode'] ?? 'CASH',
                    $rt['status'],
                    !empty($rt['created_at']) ? date('d M Y', strtotime($rt['created_at'])) : '-',
                    $rt['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 11. Stock Requests
        if (!empty($data['stock_requests'])) {
            fputcsv($out, ['=== 11. WAREHOUSE STOCK REQUISITIONS ===']);
            fputcsv($out, ['Request #', 'Requesting Warehouse', 'Requested By', 'Priority', 'Requested Pcs', 'Fulfilled Pcs', 'Status', 'Required Date', 'Requested Date', 'Concern']);
            foreach ($data['stock_requests'] as $sr) {
                fputcsv($out, [
                    $sr['request_number'],
                    $sr['warehouse_name'] ?? 'Main Warehouse',
                    $sr['requested_by_name'] ?? '-',
                    $sr['priority'] ?? 'MEDIUM',
                    (int)$sr['total_requested_pieces'],
                    (int)$sr['fulfilled_pieces'],
                    $sr['status'],
                    $sr['required_by_date'] ?? '-',
                    !empty($sr['created_at']) ? date('d M Y', strtotime($sr['created_at'])) : '-',
                    $sr['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 12. Wastage Selling
        if (!empty($data['wastage'])) {
            fputcsv($out, ['=== 12. FABRIC & STITCHING SCRAP SALES ===']);
            fputcsv($out, ['Sale / Invoice #', 'Scrap Type', 'Buyer Name', 'Weight / Qty (kg)', 'Rate/kg (INR)', 'Total Amount (INR)', 'Sale Date', 'Concern']);
            foreach ($data['wastage'] as $w) {
                fputcsv($out, [
                    $w['invoice_number'],
                    $w['wastage_type'],
                    $w['buyer_name'] ?? 'Scrap Trader',
                    number_format((float)$w['weight_kg'], 2, '.', ''),
                    number_format((float)$w['rate_per_kg'], 2, '.', ''),
                    number_format((float)$w['total_amount'], 2, '.', ''),
                    !empty($w['created_at']) ? date('d M Y', strtotime($w['created_at'])) : '-',
                    $w['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 13. Production Expenses
        if (!empty($data['expenses'])) {
            fputcsv($out, ['=== 13. PRODUCTION EXPENSES & OPERATING COSTS ===']);
            fputcsv($out, ['Expense Title', 'Category', 'Production Facility', 'Total Cost (INR)', 'Paid (INR)', 'Pending (INR)', 'Payment Status', 'Expense Date', 'Concern']);
            foreach ($data['expenses'] as $ex) {
                fputcsv($out, [
                    $ex['title'],
                    $ex['category'] ?? 'General',
                    $ex['production_unit'],
                    number_format((float)$ex['total_cost'], 2, '.', ''),
                    number_format((float)$ex['paid_amount'], 2, '.', ''),
                    number_format((float)$ex['pending_amount'], 2, '.', ''),
                    $ex['payment_status'],
                    !empty($ex['expense_date']) ? date('d M Y', strtotime($ex['expense_date'])) : '-',
                    $ex['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 14. Raw Materials Supply & Procurement
        if (!empty($data['raw_materials'])) {
            fputcsv($out, ['=== 14. RAW MATERIALS SUPPLY & PROCUREMENT ===']);
            fputcsv($out, ['PO Number', 'Purchase Date', 'Supplier', 'Invoice #', 'Material Name', 'Color', 'Count / Size', 'Unit', 'Quantity', 'Purchase Price (INR)', 'Total Amount (INR)', 'HSN Code', 'GST Type', 'Tax Treatment', 'Item Code', 'Concern']);
            foreach ($data['raw_materials'] as $rm) {
                fputcsv($out, [
                    $rm['purchase_number'],
                    !empty($rm['purchase_date']) ? date('d M Y', strtotime($rm['purchase_date'])) : '-',
                    $rm['supplier_company'] ?: ($rm['supplier_name'] ?? 'Direct Supplier'),
                    $rm['invoice_number'] ?: '-',
                    $rm['item_name'],
                    $rm['color'] ?: '-',
                    $rm['size'] ?: '-',
                    $rm['unit'] ?? 'Kilograms',
                    number_format((float)$rm['quantity'], 2, '.', ''),
                    number_format((float)$rm['unit_price'], 2, '.', ''),
                    number_format((float)$rm['total_price'], 2, '.', ''),
                    $rm['hsn_code'] ?: '-',
                    $rm['gst_type'] ?? 'EXEMPTED',
                    $rm['tax_treatment'] ?? 'INCLUDED',
                    $rm['start_code'] ?: '-',
                    $rm['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 15. Third-Party Finished Products & Mapping
        if (!empty($data['third_party_products'])) {
            fputcsv($out, ['=== 15. THIRD-PARTY PRODUCTS & CATALOG MAPPING ===']);
            fputcsv($out, ['PO Number', 'Purchase Date', 'Supplier', 'Invoice #', 'Product Name', 'Vendor SKU / Code', 'Color', 'Size', 'Unit', 'Original Purchased Qty', 'Extra Added Stock Qty', 'Final Total Qty', 'Entry Source', 'Unit Cost (INR)', 'MRP (INR)', 'Selling Price (INR)', 'Total Cost (INR)', 'HSN Code', 'Mapped Category', 'Mapped Subcategory', 'Mapped Sub-Subcategory', 'Mapping Status', 'Concern']);
            foreach ($data['third_party_products'] as $tp) {
                $origQty = (float)($tp['original_purchased_qty'] ?? $tp['quantity']);
                $extraQty = (float)($tp['extra_added_qty'] ?? 0);
                $isExtraLine = !empty($tp['is_extra_purchase_item']);
                $entrySource = $isExtraLine
                    ? 'NEWLY ADDED (NOT IN ORIGINAL PURCHASE LIST)'
                    : ($extraQty > 0 ? 'PURCHASE LIST + EXTRA ADDED STOCK' : 'ORIGINAL PURCHASE LIST');
                fputcsv($out, [
                    $tp['purchase_number'],
                    !empty($tp['purchase_date']) ? date('d M Y', strtotime($tp['purchase_date'])) : '-',
                    $tp['supplier_company'] ?: ($tp['supplier_name'] ?? 'Direct Supplier'),
                    $tp['invoice_number'] ?: '-',
                    $tp['item_name'],
                    $tp['vendor_sku'] ?: ($tp['product_code'] ?? '-'),
                    $tp['color'] ?: '-',
                    $tp['size'] ?: '-',
                    $tp['unit'] ?? 'Pieces',
                    number_format($origQty, 2, '.', ''),
                    number_format($extraQty, 2, '.', ''),
                    number_format((float)$tp['quantity'], 2, '.', ''),
                    $entrySource,
                    number_format((float)$tp['unit_price'], 2, '.', ''),
                    number_format((float)$tp['mrp'], 2, '.', ''),
                    number_format((float)$tp['selling_price'], 2, '.', ''),
                    number_format((float)$tp['total_price'], 2, '.', ''),
                    $tp['hsn_code'] ?: '-',
                    $tp['category_name'] ?: 'Uncategorized',
                    $tp['subcategory_name'] ?: '-',
                    $tp['sub_subcategory_name'] ?: '-',
                    !empty($tp['is_mapped']) ? 'MAPPED TO CATALOG' : 'PENDING MAPPING',
                    $tp['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 16. Sellers & Mills Directory
        if (!empty($data['suppliers'])) {
            fputcsv($out, ['=== 16. SUPPLIERS & MILLS DIRECTORY ===']);
            fputcsv($out, ['Supplier / Mill Name', 'Company', 'Type', 'Phone', 'Email', 'GSTIN', 'City', 'State', 'Payment Terms', 'Total Orders Placed', 'Total Inward Value (INR)', 'Registered Date', 'Concern']);
            foreach ($data['suppliers'] as $sup) {
                fputcsv($out, [
                    $sup['name'],
                    $sup['company'] ?: '-',
                    $sup['seller_type'] ?? 'MILL',
                    $sup['phone'] ?: '-',
                    $sup['email'] ?: '-',
                    $sup['gstin'] ?: ($sup['gst_number'] ?? '-'),
                    $sup['city'] ?: '-',
                    $sup['state'] ?: '-',
                    $sup['payment_terms'] ?: '-',
                    (int)($sup['total_orders'] ?? 0),
                    number_format((float)($sup['total_order_value'] ?? 0), 2, '.', ''),
                    !empty($sup['created_at']) ? date('d M Y', strtotime($sup['created_at'])) : '-',
                    $sup['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 17. Inward Notes (GRN)
        if (!empty($data['goods_inward'])) {
            fputcsv($out, ['=== 17. GOODS INWARD NOTES (GRN) ===']);
            fputcsv($out, ['GRN Number', 'Invoice #', 'Invoice Date', 'Received Date', 'Destination Warehouse', 'Gate Pass #', 'Vehicle #', 'Driver Name', 'Total Received Qty', 'Accepted Qty', 'Rejected Qty', 'Status', 'Received By', 'Concern']);
            foreach ($data['goods_inward'] as $grn) {
                fputcsv($out, [
                    $grn['grn_number'],
                    $grn['invoice_number'] ?: '-',
                    !empty($grn['invoice_date']) ? date('d M Y', strtotime($grn['invoice_date'])) : '-',
                    !empty($grn['received_date']) ? date('d M Y', strtotime($grn['received_date'])) : '-',
                    $grn['warehouse_name'] ?? 'Main Warehouse',
                    $grn['gate_pass_number'] ?: '-',
                    $grn['vehicle_number'] ?: '-',
                    $grn['driver_name'] ?: '-',
                    number_format((float)$grn['total_received_qty'], 2, '.', ''),
                    number_format((float)$grn['total_accepted_qty'], 2, '.', ''),
                    number_format((float)$grn['total_rejected_qty'], 2, '.', ''),
                    $grn['status'] ?? 'COMPLETED',
                    $grn['received_by_name'] ?: '-',
                    $grn['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 18. Damage & Rejection Management
        if (!empty($data['damages'])) {
            fputcsv($out, ['=== 18. DAMAGE & REJECTION MANAGEMENT ===']);
            fputcsv($out, ['Damage Report #', 'Item Type', 'Product / Roll Name', 'Roll Number', 'Supplier', 'Damaged Qty', 'Damaged Weight (kg)', 'Loss Amount (INR)', 'Damage Reason', 'Defect Notes', 'Status', 'Resolution Type', 'Debit Note #', 'Refund Amount (INR)', 'Reported Date', 'Concern']);
            foreach ($data['damages'] as $dm) {
                fputcsv($out, [
                    $dm['damage_number'],
                    $dm['item_type'] ?? 'ROLL',
                    $dm['product_name'] ?: 'Fabric Roll',
                    $dm['roll_number'] ?: '-',
                    $dm['supplier_company'] ?: ($dm['supplier_name'] ?? '-'),
                    number_format((float)($dm['damaged_quantity'] ?? 0), 2, '.', ''),
                    number_format((float)($dm['damaged_weight'] ?? 0), 2, '.', ''),
                    number_format((float)($dm['loss_amount'] ?? 0), 2, '.', ''),
                    $dm['damage_reason'] ?: '-',
                    $dm['defect_notes'] ?: '-',
                    $dm['status'] ?? 'PENDING',
                    $dm['resolution_type'] ?: '-',
                    $dm['debit_note_number'] ?: '-',
                    number_format((float)($dm['refund_amount'] ?? 0), 2, '.', ''),
                    !empty($dm['created_at']) ? date('d M Y', strtotime($dm['created_at'])) : '-',
                    $dm['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 19. Catalog & Style Master
        if (!empty($data['catalog'])) {
            fputcsv($out, ['=== 19. PRODUCT CATALOG & STYLE MASTER ===']);
            fputcsv($out, ['Product / Style Name', 'Product Code', 'Source Type', 'Category', 'Subcategory', 'Sub-Subcategory', 'HSN Code', 'Material', 'Active Variants Count', 'Status', 'Created Date']);
            foreach ($data['catalog'] as $cat) {
                fputcsv($out, [
                    $cat['product_name'],
                    $cat['product_code'] ?: '-',
                    $cat['source_type'] ?? 'MANUFACTURED',
                    $cat['category_name'] ?: '-',
                    $cat['subcategory_name'] ?: '-',
                    $cat['sub_subcategory_name'] ?: '-',
                    $cat['hsn_code'] ?: '-',
                    $cat['material'] ?: '-',
                    (int)($cat['variant_count'] ?? 0),
                    !empty($cat['is_active']) ? 'ACTIVE' : 'INACTIVE',
                    !empty($cat['created_at']) ? date('d M Y', strtotime($cat['created_at'])) : '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 19b. Product Variants
        if (!empty($data['variants'])) {
            fputcsv($out, ['=== PRODUCT VARIANTS ===']);
            fputcsv($out, [
                'Product Variant Code',
                'Product / Style Name',
                'Size',
                'Color',
                'Design',
                'Category Path',
                'HSN Code',
                'GST Rate (%)',
                'MRP (INR)',
                'Selling Price (INR)',
                'Cost Per Piece (INR)',
                'QR Code / Barcode',
                'Available Qty',
                'Created Date'
            ]);
            foreach ($data['variants'] as $v) {
                $categoryPath = implode(' > ', array_filter([$v['category_name'] ?? '', $v['subcategory_name'] ?? '', $v['sub_subcategory_name'] ?? ''])) ?: '-';
                fputcsv($out, [
                    $v['variant_code'] ?: '-',
                    $v['product_name'] ?: '-',
                    $v['size_name'] ?: '-',
                    $v['color_name'] ?: '-',
                    $v['design_name'] ?: '-',
                    $categoryPath,
                    $v['hsn_code'] ?: '-',
                    number_format((float)($v['gst_rate'] ?? 0), 2, '.', ''),
                    number_format((float)($v['mrp'] ?? 0), 2, '.', ''),
                    number_format((float)($v['selling_price'] ?? 0), 2, '.', ''),
                    number_format((float)($v['production_cost'] ?: ($v['purchase_price'] ?? 0)), 2, '.', ''),
                    $v['qr_code'] ?: '-',
                    number_format((float)($v['available_quantity'] ?? 0), 0, '.', ''),
                    !empty($v['created_at']) ? date('d M Y', strtotime($v['created_at'])) : '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 20. QR Code Generation Batches
        if (!empty($data['qr_generations'])) {
            fputcsv($out, ['=== 20. QR CODE GENERATION BATCHES ===']);
            fputcsv($out, ['Batch Code', 'QR Source', 'Generation Type', 'Source PO / Batch', 'Brand', 'HSN Code', 'Category', 'Subcategory', 'Sub-Subcategory', 'Color', 'Size', 'Design', 'Generated Quantity', 'Purchase Rate (INR)', 'MRP (INR)', 'Selling Price (INR)', 'QR Prefix', 'Stock Added Status', 'Created By', 'Created Date', 'Concern']);
            foreach ($data['qr_generations'] as $qr) {
                $srcRef = $qr['source_purchase_number'] ?: ($qr['stitching_batch_number'] ?: ($qr['qc_number'] ?: '-'));
                $qrHsn = function_exists('cleanHsnCode') ? cleanHsnCode($qr['hsn_code'] ?? '') : trim((string)($qr['hsn_code'] ?? ''));
                fputcsv($out, [
                    $qr['batch_code'],
                    $qr['qr_source'] ?? 'THIRD_PARTY',
                    $qr['generation_type'] ?? 'STANDARD',
                    $srcRef,
                    $qr['brand_name'] ?: '-',
                    $qrHsn !== '' ? $qrHsn : '-',
                    $qr['category_name'] ?: '-',
                    $qr['subcategory_name'] ?: '-',
                    $qr['sub_subcategory_name'] ?: '-',
                    $qr['color_name'] ?: '-',
                    $qr['size_name'] ?: '-',
                    $qr['design_name'] ?: '-',
                    (int)($qr['quantity'] ?? 0),
                    number_format((float)($qr['purchase_rate'] ?? 0), 2, '.', ''),
                    number_format((float)($qr['mrp'] ?? 0), 2, '.', ''),
                    number_format((float)($qr['selling_price'] ?? 0), 2, '.', ''),
                    $qr['qr_prefix'] ?: '-',
                    !empty($qr['stock_added']) ? 'ADDED TO STOCK' : 'PENDING INWARD',
                    $qr['created_by_name'] ?: '-',
                    !empty($qr['created_at']) ? date('d M Y', strtotime($qr['created_at'])) : '-',
                    $qr['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 20a. QR Profit & Loss Detailed Report (Purchase Rate vs Selling Price)
        if (!empty($data['qr_profit_loss'])) {
            $plSum = $data['qr_profit_loss_summary'] ?? [];
            fputcsv($out, ['=== 20A. QR PROFIT & LOSS DETAILED REPORT (PURCHASE RATE VS SELLING PRICE) ===']);
            if (!empty($plSum)) {
                fputcsv($out, [
                    'Summary:',
                    'Batches: ' . (int)($plSum['total_batches'] ?? 0),
                    'Total Gen Qty: ' . number_format((float)($plSum['total_generated_qty'] ?? 0), 0, '.', ''),
                    'Total Purchase Cost: ' . number_format((float)($plSum['total_purchase_cost'] ?? 0), 2, '.', ''),
                    'Total Expected Selling: ' . number_format((float)($plSum['total_expected_selling_value'] ?? 0), 2, '.', ''),
                    'Net Expected Profit/Loss: ' . number_format((float)($plSum['total_expected_profit_loss'] ?? 0), 2, '.', ''),
                    'Overall Margin %: ' . number_format((float)($plSum['overall_margin_pct'] ?? 0), 2, '.', '') . '%',
                    'Sold Qty: ' . number_format((float)($plSum['total_sold_qty'] ?? 0), 0, '.', ''),
                    'Realized Revenue: ' . number_format((float)($plSum['total_realized_revenue'] ?? 0), 2, '.', ''),
                    'Realized Profit/Loss: ' . number_format((float)($plSum['total_realized_profit_loss'] ?? 0), 2, '.', ''),
                    'Less Expenses (' . (int)($plSum['expenses_count'] ?? 0) . '): ' . number_format((float)($plSum['total_expenses'] ?? 0), 2, '.', ''),
                    'Final Net Realized P/L: ' . number_format((float)($plSum['net_realized_profit_after_expenses'] ?? 0), 2, '.', ''),
                ]);
            }
            fputcsv($out, [
                'Batch Code', 'Generated Date', 'Source', 'Supplier', 'Invoice / PO #',
                'Product Name', 'Brand', 'Category', 'Variant Code', 'HSN Code', 'Size / Color',
                'Generated Qty', 'Sold Qty', 'Available Qty',
                'Purchase Rate (INR)', 'MRP (INR)', 'Selling Price (INR)',
                'Unit Profit / Loss (INR)', 'Margin %', 'Markup %',
                'Total Purchase Cost (INR)', 'Total Expected Selling (INR)', 'Expected Profit / Loss (INR)',
                'Actual Sold Revenue (INR)', 'Realized Cost (INR)', 'Realized Profit / Loss (INR)',
                'Customer Buyers', 'Status', 'Concern'
            ]);
            foreach ($data['qr_profit_loss'] as $pl) {
                $catTrail = implode(' / ', array_filter([$pl['category_name'] ?? '', $pl['subcategory_name'] ?? '', $pl['sub_subcategory_name'] ?? '']));
                $attrTxt = implode(' / ', array_filter([$pl['size_name'] ?? '', $pl['color_name'] ?? '']));
                fputcsv($out, [
                    $pl['batch_code'],
                    !empty($pl['created_at']) ? date('d M Y', strtotime($pl['created_at'])) : '-',
                    $pl['qr_source'] ?? 'THIRD_PARTY',
                    $pl['supplier_name'] ?: '-',
                    $pl['invoice_number'] ?: ($pl['purchase_number'] ?: '-'),
                    $pl['product_name'] ?: '-',
                    $pl['brand_name'] ?: '-',
                    $catTrail ?: '-',
                    $pl['variant_code'] ?: '-',
                    !empty($pl['hsn_code']) ? $pl['hsn_code'] : '-',
                    $attrTxt ?: 'Standard',
                    number_format((float)($pl['generated_qty'] ?? 0), 0, '.', ''),
                    number_format((float)($pl['sold_qty'] ?? 0), 0, '.', ''),
                    number_format((float)($pl['available_qty'] ?? 0), 0, '.', ''),
                    number_format((float)($pl['purchase_rate'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['mrp'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['selling_price'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['unit_profit_loss'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['margin_pct'] ?? 0), 2, '.', '') . '%',
                    number_format((float)($pl['markup_pct'] ?? 0), 2, '.', '') . '%',
                    number_format((float)($pl['total_purchase_cost'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['total_expected_selling_value'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['total_expected_profit_loss'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['actual_sold_revenue'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['realized_cost'] ?? 0), 2, '.', ''),
                    number_format((float)($pl['realized_profit_loss'] ?? 0), 2, '.', ''),
                    !empty($pl['customer_buyers']) ? $pl['customer_buyers'] : '-',
                    $pl['pl_status'] ?? 'BREAK-EVEN',
                    $pl['concern_code'] ?? '-',
                ]);
            }
            if (!empty($plSum)) {
                $expTotalCsv = (float)($plSum['total_expenses'] ?? 0);
                $netExpAfterCsv = (float)($plSum['net_expected_profit_after_expenses'] ?? (($plSum['total_expected_profit_loss'] ?? 0) - $expTotalCsv));
                $netRealAfterCsv = (float)($plSum['net_realized_profit_after_expenses'] ?? (($plSum['total_realized_profit_loss'] ?? 0) - $expTotalCsv));
                fputcsv($out, [
                    'TOTAL (GROSS)', '', '', '', '', '', '', '', '', '', '',
                    number_format((float)($plSum['total_generated_qty'] ?? 0), 0, '.', ''),
                    number_format((float)($plSum['total_sold_qty'] ?? 0), 0, '.', ''),
                    number_format((float)($plSum['total_available_qty'] ?? 0), 0, '.', ''),
                    '-', '-', '-', '-',
                    number_format((float)($plSum['overall_margin_pct'] ?? 0), 2, '.', '') . '%',
                    '-',
                    number_format((float)($plSum['total_purchase_cost'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_expected_selling_value'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_expected_profit_loss'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_realized_revenue'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_realized_cost'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_realized_profit_loss'] ?? 0), 2, '.', ''),
                    '',
                    ($plSum['total_expected_profit_loss'] ?? 0) >= 0 ? 'GROSS PROFIT' : 'GROSS LOSS',
                    ''
                ]);
                fputcsv($out, [
                    'LESS: EXPENSES (' . (int)($plSum['expenses_count'] ?? 0) . ' entries)', '', '', '', '', '', '', '', '', '', '',
                    '', '', '', '-', '-', '-', '-', '-', '-',
                    '', '',
                    '-',
                    '', '',
                    number_format(-$expTotalCsv, 2, '.', ''),
                    'Paid: ' . number_format((float)($plSum['expenses_paid'] ?? 0), 2, '.', '') . ' | Pending: ' . number_format((float)($plSum['expenses_pending'] ?? 0), 2, '.', ''),
                    'EXPENSE',
                    ''
                ]);
                fputcsv($out, [
                    'NET PROFIT / LOSS (AFTER EXPENSES)', '', '', '', '', '', '', '', '', '', '',
                    number_format((float)($plSum['total_generated_qty'] ?? 0), 0, '.', ''),
                    number_format((float)($plSum['total_sold_qty'] ?? 0), 0, '.', ''),
                    number_format((float)($plSum['total_available_qty'] ?? 0), 0, '.', ''),
                    '-', '-', '-', '-',
                    number_format((float)($plSum['overall_margin_pct'] ?? 0), 2, '.', '') . '%',
                    '-',
                    number_format((float)($plSum['total_purchase_cost'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_expected_selling_value'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_expected_profit_loss'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_realized_revenue'] ?? 0), 2, '.', ''),
                    number_format((float)($plSum['total_realized_cost'] ?? 0), 2, '.', ''),
                    number_format($netRealAfterCsv, 2, '.', ''),
                    '',
                    $netRealAfterCsv >= 0 ? 'NET PROFIT' : 'NET LOSS',
                    ''
                ]);
            }
            fputcsv($out, []);
        }

        // 20b. Cutting Outwards
        if (!empty($data['cutting_outwards'])) {
            fputcsv($out, ['=== CUTTING OUTWARDS TO OTHER CONCERNS ===']);
            fputcsv($out, ['Outward #', 'Outward Date', 'From Concern', 'Destination Concern', 'Cutting Batches', 'Total Batches', 'Total Cut Qty (pcs)', 'Vehicle #', 'Driver', 'Inward Status', 'Inwarded At', 'Notes']);
            foreach ($data['cutting_outwards'] as $co) {
                fputcsv($out, [
                    $co['outward_number'],
                    !empty($co['outward_date']) ? date('d M Y', strtotime($co['outward_date'])) : '-',
                    $co['concern_code'] ?: ($co['concern_name'] ?? '-'),
                    $co['dest_concern_code'] ?: ($co['dest_concern_name'] ?? '-'),
                    $co['batch_numbers_csv'] ?: '-',
                    (int)($co['total_batches'] ?? 0),
                    (int)($co['total_cut_qty'] ?? 0),
                    $co['vehicle_number'] ?: '-',
                    $co['driver_name'] ?: '-',
                    $co['inward_status'] ?? 'PENDING',
                    !empty($co['inwarded_at']) ? date('d M Y H:i', strtotime($co['inwarded_at'])) : '-',
                    $co['notes'] ?? '',
                ]);
            }
            fputcsv($out, []);
        }

        // 20c. Damage Outwards
        if (!empty($data['damage_outwards'])) {
            fputcsv($out, ['=== DAMAGE OUTWARDS TO OTHER CONCERNS ===']);
            fputcsv($out, ['Outward #', 'Outward Date', 'From Concern', 'Destination Concern', 'Damage Numbers', 'Total Items', 'Total Damaged Qty (pcs)', 'Total Damaged Weight (kg)', 'Vehicle #', 'Driver', 'Inward Status', 'Inwarded At', 'Notes']);
            foreach ($data['damage_outwards'] as $do) {
                fputcsv($out, [
                    $do['outward_number'],
                    !empty($do['outward_date']) ? date('d M Y', strtotime($do['outward_date'])) : '-',
                    $do['concern_code'] ?: ($do['concern_name'] ?? '-'),
                    $do['dest_concern_code'] ?: ($do['dest_concern_name'] ?? '-'),
                    $do['damage_numbers_csv'] ?: '-',
                    (int)($do['total_items'] ?? 0),
                    (int)($do['total_damaged_qty'] ?? 0),
                    number_format((float)($do['total_damaged_weight'] ?? 0), 2, '.', ''),
                    $do['vehicle_number'] ?: '-',
                    $do['driver_name'] ?: '-',
                    $do['inward_status'] ?? 'PENDING',
                    !empty($do['inwarded_at']) ? date('d M Y H:i', strtotime($do['inwarded_at'])) : '-',
                    $do['notes'] ?? '',
                ]);
            }
            fputcsv($out, []);
        }

        // 20d. POS Coupons
        if (!empty($data['coupons'])) {
            fputcsv($out, ['=== POS COUPONS & DISCOUNT OFFERS ===']);
            fputcsv($out, ['Coupon Code', 'Title', 'Discount Type', 'Discount Value', 'Min Bill (INR)', 'Max Uses', 'Used Count', 'Status', 'Expires At', 'Issued Bill #', 'Redeemed Bill #', 'Customer', 'Created Date', 'Concern']);
            foreach ($data['coupons'] as $cp) {
                fputcsv($out, [
                    $cp['coupon_code'],
                    $cp['title'] ?: '-',
                    $cp['discount_type'],
                    number_format((float)($cp['discount_value'] ?? 0), 2, '.', ''),
                    number_format((float)($cp['min_redemption_amount'] ?? 0), 2, '.', ''),
                    (int)($cp['max_uses'] ?? 0),
                    (int)($cp['used_count'] ?? 0),
                    $cp['status'] ?? 'ACTIVE',
                    !empty($cp['expires_at']) ? date('d M Y', strtotime($cp['expires_at'])) : 'No Expiry',
                    $cp['issued_bill_number'] ?: '-',
                    $cp['redeemed_bill_number'] ?: '-',
                    trim(($cp['customer_name'] ?? '') . ' ' . ($cp['customer_phone'] ?? '')) ?: '-',
                    !empty($cp['created_at']) ? date('d M Y', strtotime($cp['created_at'])) : '-',
                    $cp['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 20e. HSN Config & Category/Product Mapping
        if (!empty($data['hsn_config'])) {
            fputcsv($out, ['=== HSN CONFIG & CATEGORY / PRODUCT MAPPING ===']);
            fputcsv($out, ['HSN Code', 'GST %', 'CGST %', 'SGST %', 'IGST %', 'Categories', 'Subcategories', 'Sub-Subcategories', 'Products', 'Mapped Products', 'Mapped Variants', 'QR Batches', 'QR Total Qty', 'Status']);
            foreach ($data['hsn_config'] as $hsn) {
                $gst = (float)($hsn['gst_percentage'] ?? 0);
                $halfGst = $gst / 2;
                fputcsv($out, [
                    $hsn['hsn_code'],
                    number_format($gst, 2, '.', ''),
                    number_format($halfGst, 2, '.', ''),
                    number_format($halfGst, 2, '.', ''),
                    number_format($gst, 2, '.', ''),
                    $hsn['categories'] ?: '-',
                    $hsn['subcategories'] ?: '-',
                    $hsn['sub_subcategories'] ?: '-',
                    $hsn['product'] ?: '-',
                    (int)($hsn['mapped_products_count'] ?? 0),
                    (int)($hsn['mapped_variants_count'] ?? 0),
                    (int)($hsn['qr_batch_count'] ?? 0),
                    number_format((float)($hsn['qr_total_qty'] ?? 0), 2, '.', ''),
                    !empty($hsn['is_active']) ? 'ACTIVE' : 'INACTIVE',
                ]);
            }
            fputcsv($out, []);
        }

        // 21. Inventory (On-Hand)
        if (!empty($data['inventory'])) {
            fputcsv($out, ['=== 21. FINISHED GOODS INVENTORY (ON-HAND) ===']);
            fputcsv($out, ['Product Name', 'Variant Code', 'Size', 'Color', 'Location Name', 'Location Type', 'Stock State', 'On-Hand Quantity', 'Purchase Price (INR)', 'Selling Price (INR)', 'MRP (INR)', 'Last Updated', 'Concern']);
            foreach ($data['inventory'] as $inv) {
                fputcsv($out, [
                    $inv['product_name'],
                    $inv['variant_code'] ?: '-',
                    $inv['size_name'] ?: '-',
                    $inv['color_name'] ?: '-',
                    $inv['location_name'] ?: 'Central Facility',
                    $inv['location_type'],
                    $inv['stock_state'],
                    number_format((float)$inv['quantity'], 2, '.', ''),
                    number_format((float)($inv['purchase_price'] ?? 0), 2, '.', ''),
                    number_format((float)($inv['selling_price'] ?? 0), 2, '.', ''),
                    number_format((float)($inv['mrp'] ?? 0), 2, '.', ''),
                    !empty($inv['last_updated']) ? date('d M Y H:i', strtotime($inv['last_updated'])) : '-',
                    $inv['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 22. Warehouse Rework & Repairs
        if (!empty($data['warehouse_rework'])) {
            fputcsv($out, ['=== 22. WAREHOUSE REWORK & REPAIRS ===']);
            fputcsv($out, ['Rework #', 'Warehouse', 'Product Name', 'Variant Code', 'Defect Type', 'Damage Reason', 'Defect Notes', 'Quantity Dispatched', 'Repaired Qty', 'Scrapped Qty', 'Challan #', 'Status', 'Received Date', 'Concern']);
            foreach ($data['warehouse_rework'] as $wr) {
                fputcsv($out, [
                    $wr['rework_number'],
                    $wr['warehouse_name'] ?? 'Main Warehouse',
                    $wr['product_name'] ?: '-',
                    $wr['variant_code'] ?: '-',
                    $wr['defect_type'] ?: '-',
                    $wr['damage_reason'] ?: '-',
                    $wr['defect_notes'] ?: '-',
                    number_format((float)($wr['quantity'] ?? 0), 2, '.', ''),
                    number_format((float)($wr['repaired_qty'] ?? 0), 2, '.', ''),
                    number_format((float)($wr['scrapped_qty'] ?? 0), 2, '.', ''),
                    $wr['challan_number'] ?: '-',
                    $wr['status'] ?? 'PENDING',
                    !empty($wr['received_date']) ? date('d M Y', strtotime($wr['received_date'])) : '-',
                    $wr['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 23. Fixed Assets Register
        if (!empty($data['assets'])) {
            fputcsv($out, ['=== 23. FIXED ASSETS & MACHINERY REGISTER ===']);
            fputcsv($out, ['Asset Code', 'Asset Name', 'Category', 'Brand', 'Model Number', 'Serial Number', 'Location Type', 'Purchase Date', 'Purchase Cost (INR)', 'Current Book Value (INR)', 'Salvage Value (INR)', 'Useful Life (Years)', 'Vendor Name', 'Invoice #', 'Condition', 'Status', 'Concern']);
            foreach ($data['assets'] as $ast) {
                fputcsv($out, [
                    $ast['asset_code'],
                    $ast['name'],
                    $ast['category_name'] ?: 'General Equipment',
                    $ast['brand'] ?: '-',
                    $ast['model_number'] ?: '-',
                    $ast['serial_number'] ?: '-',
                    $ast['location_type'] ?? 'FACTORY',
                    !empty($ast['purchase_date']) ? date('d M Y', strtotime($ast['purchase_date'])) : '-',
                    number_format((float)($ast['purchase_cost'] ?? 0), 2, '.', ''),
                    number_format((float)($ast['current_book_value'] ?? 0), 2, '.', ''),
                    number_format((float)($ast['salvage_value'] ?? 0), 2, '.', ''),
                    (int)($ast['useful_life_years'] ?? 0),
                    $ast['vendor_name'] ?: '-',
                    $ast['invoice_number'] ?: '-',
                    $ast['condition_state'] ?? 'GOOD',
                    $ast['status'] ?? 'OPERATIONAL',
                    $ast['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 24. Asset Maintenance & Service Logs
        if (!empty($data['asset_maintenance'])) {
            fputcsv($out, ['=== 24. ASSET MAINTENANCE & SERVICE LOGS ===']);
            fputcsv($out, ['Service Log #', 'Asset Code', 'Asset Name', 'Service Type', 'Issue Description', 'Action Taken', 'Serviced By Vendor', 'Technician Name', 'Parts Replaced', 'Service Cost (INR)', 'Downtime Hours', 'Next Due Date', 'Status', 'Service Date', 'Concern']);
            foreach ($data['asset_maintenance'] as $am) {
                fputcsv($out, [
                    $am['log_number'],
                    $am['asset_code'],
                    $am['asset_name'],
                    $am['service_type'] ?? 'PREVENTIVE',
                    $am['issue_description'] ?: '-',
                    $am['action_taken'] ?: '-',
                    $am['serviced_by_vendor'] ?: '-',
                    $am['technician_name'] ?: '-',
                    $am['parts_replaced'] ?: '-',
                    number_format((float)($am['service_cost'] ?? 0), 2, '.', ''),
                    number_format((float)($am['downtime_hours'] ?? 0), 2, '.', ''),
                    !empty($am['next_due_date']) ? date('d M Y', strtotime($am['next_due_date'])) : '-',
                    $am['status'] ?? 'COMPLETED',
                    !empty($am['service_date']) ? date('d M Y', strtotime($am['service_date'])) : '-',
                    $am['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 25. Cash Management Shifts
        if (!empty($data['cash_flow_shifts'])) {
            fputcsv($out, ['=== 25. CASH MANAGEMENT & REGISTER SHIFTS ===']);
            fputcsv($out, ['Shift Code', 'Cashier', 'Opened At', 'Closed At', 'Opening Float (INR)', 'Expected Cash (INR)', 'Actual Cash (INR)', 'Variance (INR)', 'Status', 'Closed By', 'Notes', 'Concern']);
            foreach ($data['cash_flow_shifts'] as $sh) {
                fputcsv($out, [
                    $sh['shift_code'],
                    $sh['cashier_name'] ?: '-',
                    !empty($sh['opened_at']) ? date('d M Y h:i A', strtotime($sh['opened_at'])) : '-',
                    !empty($sh['closed_at']) ? date('d M Y h:i A', strtotime($sh['closed_at'])) : '-',
                    number_format((float)($sh['opening_float'] ?? 0), 2, '.', ''),
                    $sh['expected_cash'] !== null ? number_format((float)$sh['expected_cash'], 2, '.', '') : '-',
                    $sh['actual_cash'] !== null ? number_format((float)$sh['actual_cash'], 2, '.', '') : '-',
                    $sh['variance'] !== null ? number_format((float)$sh['variance'], 2, '.', '') : '-',
                    $sh['status'] ?? 'OPEN',
                    $sh['closed_by_name'] ?: '-',
                    $sh['closing_notes'] ?: '-',
                    $sh['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        // 26. Cash Flow Ledger Transactions
        if (!empty($data['cash_flow'])) {
            fputcsv($out, ['=== 26. CASH FLOW LEDGER TRANSACTIONS ===']);
            fputcsv($out, ['Txn ID', 'Timestamp', 'Shift Code', 'Transaction Type', 'Amount (INR)', 'Reference', 'Notes', 'Staff', 'Concern']);
            foreach ($data['cash_flow'] as $cf) {
                $ref = trim(($cf['reference_type'] ?? '') . (!empty($cf['reference_id']) ? ' #' . $cf['reference_id'] : ''));
                fputcsv($out, [
                    'CF-' . $cf['id'],
                    !empty($cf['created_at']) ? date('d M Y h:i A', strtotime($cf['created_at'])) : '-',
                    $cf['shift_code'] ?: '-',
                    $cf['transaction_type'] ?? '-',
                    number_format((float)($cf['amount'] ?? 0), 2, '.', ''),
                    $ref ?: '-',
                    $cf['notes'] ?: '-',
                    $cf['user_name'] ?: '-',
                    $cf['concern_code'] ?? '-',
                ]);
            }
            fputcsv($out, []);
        }

        fclose($out);
        exit;
    }

    /**
     * Lightweight record count per export module for dynamic concern-based UI filtering.
     */
    public static function getModuleCounts(string $startDate, string $endDate, array $concernIds = []): array
    {
        $concernIds = array_values(array_unique(array_filter(array_map('intval', $concernIds), static fn(int $id): bool => $id > 0)));
        $hasConcerns = !empty($concernIds);
        $ph = $hasConcerns ? implode(',', array_fill(0, count($concernIds), '?')) : '';
        $cWhere = static fn(string $col): string => $hasConcerns ? " AND {$col} IN ({$ph})" : '';
        $cParams = static fn(array $base): array => $hasConcerns ? array_merge($base, $concernIds) : $base;

        $startDT = $startDate . ' 00:00:00';
        $endDT   = $endDate . ' 23:59:59';

        $queries = [
            'purchases'            => ["SELECT COUNT(*) AS c FROM production_purchases pp WHERE pp.purchase_date >= ? AND pp.purchase_date <= ?" . $cWhere('pp.concern_id'), $cParams([$startDate, $endDate])],
            'rolls'                => ["SELECT COUNT(*) AS c FROM seller_rolls sr WHERE sr.created_at >= ? AND sr.created_at <= ?" . $cWhere('sr.concern_id'), $cParams([$startDT, $endDT])],
            'raw_materials'        => ["SELECT COUNT(*) AS c FROM production_purchase_items ppi JOIN production_purchases pp ON pp.id = ppi.purchase_id WHERE ppi.item_type = 'RAW_MATERIAL' AND pp.purchase_date >= ? AND pp.purchase_date <= ?" . $cWhere('pp.concern_id'), $cParams([$startDate, $endDate])],
            'third_party_products' => ["SELECT COUNT(*) AS c FROM third_party_products tpp WHERE tpp.created_at >= ? AND tpp.created_at <= ?" . $cWhere('tpp.concern_id'), $cParams([$startDT, $endDT])],
            'qr_generations'       => ["SELECT COUNT(*) AS c FROM qr_generations qg WHERE qg.created_at >= ? AND qg.created_at <= ?" . $cWhere('qg.concern_id'), $cParams([$startDT, $endDT])],
            'qr_profit_loss'       => ["SELECT COUNT(*) AS c FROM qr_generations qg WHERE qg.created_at >= ? AND qg.created_at <= ?" . $cWhere('qg.concern_id'), $cParams([$startDT, $endDT])],
            'suppliers'            => ["SELECT COUNT(*) AS c FROM sellers s WHERE (s.is_active IS NULL OR s.is_active = 1)" . $cWhere('s.concern_id'), $hasConcerns ? $concernIds : []],
            'goods_inward'         => ["SELECT COUNT(*) AS c FROM production_batches pb WHERE pb.status IN ('DISPATCHED','RECEIVED') AND pb.created_at >= ? AND pb.created_at <= ?" . $cWhere('pb.concern_id'), $cParams([$startDT, $endDT])],
            'programs'             => ["SELECT COUNT(*) AS c FROM production_programs pp WHERE pp.created_at >= ? AND pp.created_at <= ?" . $cWhere('pp.concern_id'), $cParams([$startDT, $endDT])],
            'cuttings'             => ["SELECT COUNT(*) AS c FROM cutting_batches cb WHERE cb.created_at >= ? AND cb.created_at <= ?" . $cWhere('cb.concern_id'), $cParams([$startDT, $endDT])],
            'cutting_outwards'     => ["SELECT COUNT(*) AS c FROM cutting_outwards co WHERE co.outward_date >= ? AND co.outward_date <= ?" . $cWhere('co.concern_id'), $cParams([$startDate, $endDate])],
            'stitching'            => ["SELECT COUNT(*) AS c FROM stitching_batches sb WHERE sb.created_at >= ? AND sb.created_at <= ?" . $cWhere('sb.concern_id'), $cParams([$startDT, $endDT])],
            'qc'                   => ["SELECT COUNT(*) AS c FROM qc_batches qb WHERE qb.created_at >= ? AND qb.created_at <= ?" . $cWhere('qb.concern_id'), $cParams([$startDT, $endDT])],
            'damages'              => ["SELECT COUNT(*) AS c FROM roll_damages rd WHERE rd.created_at >= ? AND rd.created_at <= ?" . $cWhere('rd.concern_id'), $cParams([$startDT, $endDT])],
            'damage_outwards'      => ["SELECT COUNT(*) AS c FROM damage_outwards do WHERE do.outward_date >= ? AND do.outward_date <= ?" . $cWhere('do.concern_id'), $cParams([$startDate, $endDate])],
            'catalog'              => ["SELECT COUNT(*) AS c FROM products p WHERE p.is_active = 1" . $cWhere('p.concern_id'), $hasConcerns ? $concernIds : []],
            'variants'             => ["SELECT COUNT(*) AS c FROM product_variants pv JOIN products p ON p.id = pv.product_id WHERE pv.is_active = 1" . $cWhere('p.concern_id'), $hasConcerns ? $concernIds : []],
            'outward'              => ["SELECT COUNT(*) AS c FROM production_outwards po WHERE po.created_at >= ? AND po.created_at <= ?" . $cWhere('po.concern_id'), $cParams([$startDT, $endDT])],
            'inventory'            => ["SELECT COUNT(*) AS c FROM stock_balances sb WHERE sb.quantity > 0" . $cWhere('sb.concern_id'), $hasConcerns ? $concernIds : []],
            'stock_ledger'         => ["SELECT COUNT(*) AS c FROM stock_transactions st WHERE st.created_at >= ? AND st.created_at <= ?" . $cWhere('st.concern_id'), $cParams([$startDT, $endDT])],
            'stock_requests'       => ["SELECT COUNT(*) AS c FROM production_stock_requests sr WHERE sr.created_at >= ? AND sr.created_at <= ?" . $cWhere('sr.concern_id'), $cParams([$startDT, $endDT])],
            'billing'              => ["SELECT COUNT(*) AS c FROM production_bills pb WHERE COALESCE(pb.is_direct_bill, 0) = 0 AND pb.bill_date >= ? AND pb.bill_date <= ?" . $cWhere('pb.concern_id'), $cParams([$startDate, $endDate])],
            'direct_billing'       => ["SELECT COUNT(*) AS c FROM production_bills pb WHERE pb.is_direct_bill = 1 AND pb.bill_date >= ? AND pb.bill_date <= ?" . $cWhere('pb.concern_id'), $cParams([$startDate, $endDate])],
            'coupons'              => ["SELECT COUNT(*) AS c FROM pos_coupons pc WHERE pc.created_at >= ? AND pc.created_at <= ?" . $cWhere('pc.concern_id'), $cParams([$startDT, $endDT])],
            'hsn_config'           => ["SELECT COUNT(*) AS c FROM production_hsn_config h WHERE h.is_active = 1", []],
            'returns'              => ["SELECT COUNT(*) AS c FROM production_returns pr WHERE pr.created_at >= ? AND pr.created_at <= ?" . $cWhere('pr.concern_id'), $cParams([$startDT, $endDT])],
            'cash_flow'            => ["SELECT COUNT(*) AS c FROM cash_flow_transactions c WHERE c.created_at >= ? AND c.created_at <= ?" . $cWhere('c.concern_id'), $cParams([$startDT, $endDT])],
            'wastage'              => ["SELECT COUNT(*) AS c FROM wastage_sales ws WHERE ws.sale_date >= ? AND ws.sale_date <= ?" . $cWhere('ws.concern_id'), $cParams([$startDate, $endDate])],
            'expenses'             => ["SELECT COUNT(*) AS c FROM production_expenses pe WHERE pe.expense_date >= ? AND pe.expense_date <= ?" . $cWhere('pe.concern_id'), $cParams([$startDate, $endDate])],
            'assets'               => ["SELECT COUNT(*) AS c FROM assets a WHERE (a.is_active IS NULL OR a.is_active = 1)" . $cWhere('a.concern_id'), $hasConcerns ? $concernIds : []],
            'asset_maintenance'    => ["SELECT COUNT(*) AS c FROM asset_maintenance_logs am WHERE am.service_date >= ? AND am.service_date <= ?" . $cWhere('am.concern_id'), $cParams([$startDate, $endDate])],
        ];

        $counts = [];
        foreach ($queries as $key => [$sql, $params]) {
            try {
                $row = Database::fetchOne($sql, $params);
                $counts[$key] = (int)($row['c'] ?? 0);
            } catch (\Throwable $e) {
                $counts[$key] = 0;
            }
        }
        return $counts;
    }

    /**
     * Fetch period expense totals from production_expenses using active concern and staff filters.
     */
    private static function fetchPeriodExpenseTotals(
        string $startDateOnly,
        string $endDateOnly,
        callable $cWhere,
        callable $sWhere,
        callable $csParams
    ): array {
        try {
            $row = Database::fetchOne(
                "SELECT COUNT(*) AS count,
                        COALESCE(SUM(total_cost), 0) AS total_cost,
                        COALESCE(SUM(paid_amount), 0) AS paid_amount
                 FROM production_expenses
                 WHERE expense_date >= ? AND expense_date <= ?" . $cWhere('concern_id') . $sWhere('created_by'),
                $csParams([$startDateOnly, $endDateOnly])
            );
            $totalCost = round((float)($row['total_cost'] ?? 0), 2);
            $paidAmt = round((float)($row['paid_amount'] ?? 0), 2);
            return [
                'count'          => (int)($row['count'] ?? 0),
                'total_cost'     => $totalCost,
                'paid_amount'    => $paidAmt,
                'pending_amount' => max(0.0, round($totalCost - $paidAmt, 2)),
            ];
        } catch (\Throwable $e) {
            return ['count' => 0, 'total_cost' => 0.0, 'paid_amount' => 0.0, 'pending_amount' => 0.0];
        }
    }
}
