<?php
/**
 * QrFinderService — Universal QR & Barcode Status Engine
 * Scans, analyzes, and traces the complete lifecycle history of ANY QR code,
 * barcode, piece tag, batch, or transaction number across all inventory modules.
 */

class QrFinderService {

    /**
     * Trace any QR code / barcode across the entire system.
     *
     * @param string $rawCode
     * @return array
     */
    public static function trace(string $rawCode): array {
        $cleanRaw = trim($rawCode);

        // 1. Support JSON payloads from 2D camera or smart barcode readers
        if (str_starts_with($cleanRaw, '{') && str_ends_with($cleanRaw, '}')) {
            $json = json_decode($cleanRaw, true);
            if (is_array($json)) {
                $cleanRaw = $json['qr_code'] ?? $json['code'] ?? $json['batch_code'] ?? $json['tag_code'] ?? $cleanRaw;
            }
        }

        // 2. Support URL parameters (e.g. https://.../qr?code=PRD2611-0001)
        if (str_contains($cleanRaw, '?code=')) {
            $parsedQuery = parse_url($cleanRaw, PHP_URL_QUERY);
            if ($parsedQuery) {
                parse_str($parsedQuery, $urlParams);
                if (!empty($urlParams['code'])) {
                    $cleanRaw = $urlParams['code'];
                }
            }
        }

        $code = strtoupper(trim(explode('|', $cleanRaw, 2)[0]));
        $code = ltrim($code, '#');
        $code = trim($code);

        if ($code === '') {
            return [
                'success' => false,
                'message' => 'Please provide a valid QR code or barcode to scan.',
            ];
        }

        try {
            $timeline = [];
            $matched = false;
            $itemType = 'UNKNOWN';
            $itemTitle = 'Item ' . $code;
            $currentStatus = 'UNKNOWN';
            $statusColor = 'secondary';
            $currentLocation = 'System Archive / Unspecified';
            $details = [];
            $stockLocations = [];
            $lots = [];
            $summary = [];
            $customerSales = [];

        // =========================================================================
        // 0. ACTIVE QR GENERATIONS ENGINE (qr_generation_items & qr_generations)
        // Checks all manual, catalog-variant, stitching, fabric & third-party QR stickers
        // =========================================================================
        $qri = Database::fetchOne("
            SELECT qri.id as qr_item_id, qri.qr_code, qri.sequence_num, qri.status as item_status,
                   qri.variant_id as item_variant_id, qri.size_name as item_size_name, qri.color_name as item_color_name,
                   qri.mrp as item_mrp, qri.selling_price as item_selling_price, qri.created_at as item_created_at,
                   qrg.id as generation_id, qrg.batch_code, qrg.generation_type, qrg.qr_source,
                   qrg.brand_name, qrg.category_name, qrg.subcategory_name, qrg.sub_subcategory_name,
                   qrg.color_name as gen_color_name, qrg.design_name, qrg.size_name as gen_size_name,
                   qrg.mrp as gen_mrp, qrg.selling_price as gen_selling_price, qrg.quantity as batch_qty,
                   qrg.qr_prefix, qrg.notes as batch_notes, qrg.stock_added, qrg.stock_added_at,
                   qrg.source_purchase_id, qrg.source_purchase_item_id, qrg.stitching_batch_id, qrg.program_id, qrg.qc_batch_id,
                   qrg.concern_id, qrg.created_at as batch_created_at,
                   p.name as product_name,
                   pv.variant_code,
                   c.name as concern_name, c.code as concern_code,
                   u.full_name as creator_name
            FROM qr_generation_items qri
            JOIN qr_generations qrg ON qrg.id = qri.generation_id
            LEFT JOIN products p ON p.id = qrg.product_id
            LEFT JOIN product_variants pv ON pv.id = COALESCE(qri.variant_id, qrg.variant_id)
            LEFT JOIN concerns c ON c.id = qrg.concern_id
            LEFT JOIN users u ON u.id = qrg.created_by
            WHERE UPPER(TRIM(qri.qr_code)) = ?
            LIMIT 1
        ", [$code]);

        if ($qri) {
            $matched = true;
            $sourceLabel = match(strtoupper((string)($qri['qr_source'] ?? ''))) {
                'FABRIC_ROLL'        => 'Fabric Roll QR Tag',
                'RAW_MATERIAL'       => 'Raw Material QR Tag',
                'PRODUCTION_PRODUCT' => 'In-House Production Garment',
                'THIRD_PARTY'        => 'Third-Party Product QR',
                default              => 'Active Inventory QR Item'
            };
            $itemType = $sourceLabel;

            $prodTitle = $qri['product_name']
                ?: trim(($qri['brand_name'] ?? 'GRM') . ' ' . ($qri['category_name'] ?? '') . ' ' . ($qri['subcategory_name'] ?? ''));
            if (empty($prodTitle)) {
                $prodTitle = 'Inventory Garment Item';
            }

            $size = $qri['item_size_name'] ?: ($qri['gen_size_name'] ?? '');
            $color = $qri['item_color_name'] ?: ($qri['gen_color_name'] ?? '');
            $variantCode = $qri['variant_code'] ?: $qri['qr_prefix'];

            $itemTitle = $prodTitle . ($size || $color ? " ({$size}" . ($color ? " / {$color}" : '') . ")" : '');
            $price = (float)(($qri['item_selling_price'] ?? 0) > 0 ? $qri['item_selling_price'] : ($qri['gen_selling_price'] ?? 0));
            $mrp = (float)(($qri['item_mrp'] ?? 0) > 0 ? $qri['item_mrp'] : ($qri['gen_mrp'] ?? 0));

            $details = [
                'QR Code / Tag'     => $qri['qr_code'],
                'Brand'             => $qri['brand_name'] ?: 'GRM',
                'QR Batch Code'     => $qri['batch_code'],
                'Category / Type'   => trim(($qri['category_name'] ?? '') . ' ' . ($qri['subcategory_name'] ?? '')),
                'Variant ID'        => $variantCode ?: 'Standard',
                'Size & Color'      => trim(($size ?: 'Standard') . ' ' . ($color ? " ({$color})" : '')),
                'Selling Price'     => '₹ ' . number_format($price, 2) . ($mrp > 0 ? ' (MRP: ₹' . number_format($mrp, 2) . ')' : ''),
                'Facility / Concern'=> $qri['concern_name'] ? "{$qri['concern_name']} ({$qri['concern_code']})" : 'Production Facility',
            ];

            // 1. Generation Record
            $timeline[] = [
                'stage'       => 'QR_GENERATION',
                'title'       => 'QR Label Generated (' . $qri['batch_code'] . ')',
                'timestamp'   => $qri['batch_created_at'] ?: $qri['item_created_at'],
                'badge'       => 'GENERATED',
                'badge_color' => 'primary',
                'icon'        => 'bi-qr-code-scan',
                'location'    => ($qri['concern_name'] ?: 'Production') . ' QR Printing Section',
                'description' => "Sticker {$qri['qr_code']} generated under Batch {$qri['batch_code']} ({$qri['batch_qty']} total stickers) by " . ($qri['creator_name'] ?: 'Staff') . ".",
            ];
            $currentStatus = 'GENERATED';
            $statusColor = 'primary';
            $currentLocation = ($qri['concern_name'] ?: 'Production') . ' Tagging Section';

            // 2. Trace Supplier Purchase if linked
            if (!empty($qri['source_purchase_id'])) {
                $po = Database::fetchOne("
                    SELECT pp.purchase_number, pp.invoice_number, pp.purchase_date, pp.created_at,
                           s.name as seller_name, s.company as seller_company
                    FROM production_purchases pp
                    LEFT JOIN sellers s ON s.id = pp.seller_id
                    WHERE pp.id = ?
                ", [(int)$qri['source_purchase_id']]);
                if ($po) {
                    $supp = $po['seller_company'] ?: $po['seller_name'];
                    $timeline[] = [
                        'stage'       => 'MATERIAL_PURCHASE',
                        'title'       => 'Procured from Mill/Supplier (PO #' . $po['purchase_number'] . ')',
                        'timestamp'   => $po['purchase_date'] ?: $po['created_at'],
                        'badge'       => 'PROCURED',
                        'badge_color' => 'success',
                        'icon'        => 'bi-truck',
                        'location'    => 'Raw Material Store / Inward Bay',
                        'description' => "Procured from {$supp} (Invoice: " . ($po['invoice_number'] ?: 'N/A') . ").",
                    ];
                }
            }

            // 3. Trace Stitching & Cutting if linked
            if (!empty($qri['stitching_batch_id'])) {
                $st = Database::fetchOne("
                    SELECT sb.batch_number, sb.stitched_qty, sb.created_at,
                           cb.batch_number as cutting_batch_number, pu.name as unit_name
                    FROM stitching_batches sb
                    LEFT JOIN cutting_batches cb ON cb.id = sb.cutting_batch_id
                    LEFT JOIN production_units pu ON pu.id = sb.production_unit_id
                    WHERE sb.id = ?
                ", [(int)$qri['stitching_batch_id']]);
                if ($st) {
                    $timeline[] = [
                        'stage'       => 'STITCHING',
                        'title'       => 'Stitching Completed #' . $st['batch_number'],
                        'timestamp'   => $st['created_at'],
                        'badge'       => 'STITCHED',
                        'badge_color' => 'info',
                        'icon'        => 'bi-threads',
                        'location'    => ($st['unit_name'] ?: 'Production') . ' Stitching Floor',
                        'description' => "Stitched under Batch {$st['batch_number']}." . ($st['cutting_batch_number'] ? " Cut from Batch {$st['cutting_batch_number']}." : ''),
                    ];
                }
            }

            // 4. Trace QC Inspection
            if (!empty($qri['qc_batch_id'])) {
                $qc = Database::fetchOne("
                    SELECT qb.*, u.full_name as inspector_name
                    FROM qc_batches qb
                    LEFT JOIN users u ON u.id = qb.inspector_id
                    WHERE qb.id = ?
                ", [(int)$qri['qc_batch_id']]);
                if ($qc) {
                    $timeline[] = [
                        'stage'       => 'QC_INSPECTION',
                        'title'       => 'Quality Check Inspection #' . $qc['batch_number'],
                        'timestamp'   => $qc['created_at'],
                        'badge'       => 'QC_PASSED',
                        'badge_color' => 'success',
                        'icon'        => 'bi-shield-check',
                        'location'    => 'QC & Finishing Floor',
                        'description' => "Quality inspected and approved under QC Batch {$qc['batch_number']} by " . ($qc['inspector_name'] ?: 'Inspector') . ".",
                    ];
                }
            }

            // 5. Trace Stock Addition to Inventory
            if (!empty($qri['stock_added'])) {
                $timeline[] = [
                    'stage'       => 'STOCK_ADDED',
                    'title'       => 'Added to Active Inventory Stock',
                    'timestamp'   => $qri['stock_added_at'] ?: $qri['batch_created_at'],
                    'badge'       => 'IN_STOCK',
                    'badge_color' => 'success',
                    'icon'        => 'bi-boxes',
                    'location'    => ($qri['concern_name'] ?: 'Warehouse') . ' Inventory Store',
                    'description' => "Inventory stock balance confirmed and registered for active sales / allocation.",
                ];
                $currentStatus = 'IN_STOCK';
                $statusColor = 'success';
                $currentLocation = ($qri['concern_name'] ?: 'Warehouse') . ' Active Stock Bin';
            }

            // 7. Check Batches
            $batchItem = Database::fetchOne("
                SELECT pbi.*, pb.batch_number, pb.created_at as batch_date, pb.status as batch_status,
                       w.name as dest_warehouse_name
                FROM production_batch_items pbi
                JOIN production_batches pb ON pb.id = pbi.production_batch_id
                LEFT JOIN warehouses w ON w.id = pb.destination_warehouse_id
                WHERE pbi.piece_tags LIKE ? OR pbi.received_qr_codes LIKE ?
                LIMIT 1
            ", ['%' . $code . '%', '%' . $code . '%']);
            if ($batchItem) {
                $timeline[] = [
                    'stage'       => 'PACKING_BATCH',
                    'title'       => 'Packed in Batch #' . $batchItem['batch_number'],
                    'timestamp'   => $batchItem['batch_date'],
                    'badge'       => $batchItem['batch_status'] ?: 'PACKED',
                    'badge_color' => 'primary',
                    'icon'        => 'bi-box-seam',
                    'location'    => 'Packing & Dispatch Section',
                    'description' => "Batched for transfer to " . ($batchItem['dest_warehouse_name'] ?: 'Warehouse') . ".",
                ];
                $currentStatus = 'BATCH_PACKED';
                $statusColor = 'primary';
                $currentLocation = 'Production Dispatch / Packing Room';

                // Check Outward
                $outward = Database::fetchOne("
                    SELECT po.*, w.name as warehouse_name
                    FROM production_outwards po
                    LEFT JOIN warehouses w ON w.id = po.warehouse_id
                    WHERE po.production_batch_id = ? OR po.notes LIKE ?
                    ORDER BY po.id DESC LIMIT 1
                ", [(int)$batchItem['production_batch_id'], '%' . $code . '%']);
                if ($outward) {
                    $isRcv = ($outward['status'] === 'RECEIVED');
                    $timeline[] = [
                        'stage'       => 'DISPATCH_TRANSIT',
                        'title'       => 'Outward & Dispatch #' . $outward['outward_number'],
                        'timestamp'   => $outward['dispatch_date'] ?: $outward['created_at'],
                        'badge'       => $outward['status'] ?: 'DISPATCHED',
                        'badge_color' => $isRcv ? 'success' : 'warning',
                        'icon'        => 'bi-truck-flatbed',
                        'location'    => $isRcv ? ($outward['warehouse_name'] ?: 'Warehouse') : 'In Transit',
                        'description' => "Dispatched to {$outward['warehouse_name']}. Vehicle: " . ($outward['vehicle_number'] ?: 'Direct') . ".",
                    ];
                    if ($isRcv) {
                        $currentLocation = ($outward['warehouse_name'] ?: 'Warehouse') . ' Inward Floor';
                        $currentStatus = 'AT_WAREHOUSE';
                        $statusColor = 'success';
                    } else {
                        $currentLocation = 'In Transit to ' . ($outward['warehouse_name'] ?: 'Warehouse');
                        $currentStatus = 'IN_TRANSIT';
                        $statusColor = 'warning';
                    }
                }
            }

            // 8. Check Damages
            $dmg = Database::fetchOne("
                SELECT rd.*, u.full_name as reporter_name
                FROM roll_damages rd
                LEFT JOIN users u ON u.id = rd.reported_by
                WHERE UPPER(TRIM(rd.qr_code)) = ? LIMIT 1
            ", [$code]);
            if (!$dmg) {
                $dmg = Database::fetchOne("
                    SELECT wd.*, u.full_name as reporter_name
                    FROM warehouse_damages wd
                    LEFT JOIN users u ON u.id = wd.reported_by
                    WHERE UPPER(TRIM(wd.tag_code)) = ? LIMIT 1
                ", [$code]);
            }
            if ($dmg) {
                $dmgNum = $dmg['damage_number'] ?? 'DMG';
                $lossVal = $dmg['loss_amount'] ?? $dmg['total_loss'] ?? 0;
                $timeline[] = [
                    'stage'       => 'DAMAGE',
                    'title'       => 'Damage Logged #' . $dmgNum,
                    'timestamp'   => $dmg['created_at'],
                    'badge'       => $dmg['status'] ?? 'DAMAGED',
                    'badge_color' => 'danger',
                    'icon'        => 'bi-exclamation-octagon-fill',
                    'location'    => 'Defect Quarantine',
                    'description' => "Defect: " . ($dmg['damage_reason'] ?? 'Damaged') . ". Loss Valuation: ₹" . number_format((float)$lossVal, 2),
                ];
                $currentLocation = "Damage Quarantine ({$dmgNum})";
                $currentStatus = 'DAMAGED';
                $statusColor = 'danger';
            }

            // 9. Check Billing / Sales
            $bill = Database::fetchOne("
                SELECT pb.*, pbit.tag_code
                FROM production_bill_item_tags pbit
                JOIN production_bills pb ON pb.id = pbit.bill_id
                WHERE UPPER(TRIM(pbit.tag_code)) = ?
                LIMIT 1
            ", [$code]);
            if ($bill) {
                $cust = $bill['customer_name'] ?: $bill['company_name'] ?: 'Customer';
                $timeline[] = [
                    'stage'       => 'BILLED',
                    'title'       => 'Sold / Invoiced #' . $bill['bill_number'],
                    'timestamp'   => $bill['created_at'],
                    'badge'       => 'Sold',
                    'badge_color' => 'dark',
                    'icon'        => 'bi-receipt',
                    'location'    => 'Customer Handover (Sold)',
                    'description' => "Sold to {$cust} under Invoice #{$bill['bill_number']}.",
                ];
                $currentLocation = "Sold to Customer (Invoice #{$bill['bill_number']})";
                $currentStatus = 'SOLD';
                $statusColor = 'dark';
            }

            // 10. Check Price Revision Logs & Old QR Protection
            $vId = (int)($qri['item_variant_id'] ?: ($qri['variant_id'] ?? 0));
            if ($vId > 0) {
                $priceLog = Database::fetchOne("
                    SELECT ppl.*, u.full_name as editor_name
                    FROM product_price_logs ppl
                    LEFT JOIN users u ON u.id = ppl.changed_by
                    WHERE ppl.variant_id = ?
                    ORDER BY ppl.id DESC LIMIT 1
                ", [$vId]);
                if ($priceLog) {
                    $isProtected = !empty($priceLog['dont_affect_old_qr']);
                    $timeline[] = [
                        'stage'       => 'PRICE_REVISION',
                        'title'       => 'Price Revision: ₹' . number_format((float)$priceLog['old_selling_price'], 2) . ' ➔ ₹' . number_format((float)$priceLog['new_selling_price'], 2),
                        'timestamp'   => $priceLog['created_at'],
                        'badge'       => 'PRICE_REVISED',
                        'badge_color' => 'warning',
                        'icon'        => 'bi-tag-fill',
                        'location'    => 'Pricing & Catalog Engine',
                        'description' => "Selling price changed from ₹" . number_format((float)$priceLog['old_selling_price'], 2) . " to ₹" . number_format((float)$priceLog['new_selling_price'], 2)
                            . ($isProtected ? " (Old printed QR tags retain original price)" : " (All QR tags updated to new price)")
                            . (!empty($priceLog['change_reason']) ? ". Reason: " . $priceLog['change_reason'] : "")
                            . ($priceLog['editor_name'] ? " by " . $priceLog['editor_name'] : ""),
                    ];
                    $details['Price Revision Status'] = $isProtected
                        ? 'Protected: Scans at Printed Tag Price (₹' . number_format((float)$price, 2) . ')'
                        : 'Updated: Active Catalog Price (₹' . number_format((float)$priceLog['new_selling_price'], 2) . ')';
                }

                $enriched = self::enrichVariantFullDetails(
                    $vId,
                    $details,
                    $timeline,
                    $currentStatus,
                    $statusColor,
                    $currentLocation,
                    [
                        'mrp' => $mrp,
                        'selling_price' => $price,
                        'category_trail' => trim(implode(' / ', array_filter([$qri['category_name'] ?? '', $qri['subcategory_name'] ?? '', $qri['sub_subcategory_name'] ?? '']))),
                    ],
                    false
                );
                $stockLocations = $enriched['stock_locations'];
                $lots = $enriched['lots'];
                $summary = $enriched['summary'];
                $customerSales = $enriched['customer_sales'] ?? [];
            } else {
                $hsnMeta = self::resolveVariantCleanHsn(0, $qri['variant_hsn'] ?? '', $qri['prod_hsn'] ?? '');
                if ($hsnMeta['hsn_code'] !== '') {
                    $details['HSN Code'] = $hsnMeta['hsn_code'];
                    $details['HSN / GST'] = $hsnMeta['hsn_code'] . ' (' . rtrim(rtrim(number_format($hsnMeta['gst_rate'], 2), '0'), '.') . '%)';
                }
                $customerSales = self::fetchCustomerSalesLog(null, $code);
            }
        }

        // =========================================================================
        // 0B. CHECK QR GENERATION BATCH CODE DIRECTLY (e.g. QRG-20261120-0001)
        // =========================================================================
        if (!$matched && (str_starts_with($code, 'QRG-') || preg_match('/^QRG-\d{8}-\d{4}$/', $code))) {
            $batch = Database::fetchOne("
                SELECT qrg.*, c.name as concern_name, c.code as concern_code, u.full_name as creator_name
                FROM qr_generations qrg
                LEFT JOIN concerns c ON c.id = qrg.concern_id
                LEFT JOIN users u ON u.id = qrg.created_by
                WHERE UPPER(TRIM(qrg.batch_code)) = ? OR UPPER(TRIM(qrg.qr_prefix)) = ?
                LIMIT 1
            ", [$code, $code]);

            if ($batch) {
                $matched = true;
                $itemType = 'QR Generation Batch';
                $itemTitle = "Batch {$batch['batch_code']} ({$batch['brand_name']})";
                $currentStatus = $batch['stock_added'] ? 'IN_STOCK' : 'GENERATED';
                $statusColor = $batch['stock_added'] ? 'success' : 'primary';
                $currentLocation = ($batch['concern_name'] ?: 'Production') . ' Warehouse Store';

                $sampleCodes = Database::fetchAll("
                    SELECT qr_code FROM qr_generation_items WHERE generation_id = ? ORDER BY sequence_num ASC LIMIT 3
                ", [(int)$batch['id']]);
                $sampleList = implode(', ', array_column($sampleCodes, 'qr_code'));

                $details = [
                    'Batch Code'         => $batch['batch_code'],
                    'Brand Name'         => $batch['brand_name'],
                    'Total Quantity'     => $batch['quantity'] . ' stickers',
                    'Source Area'        => str_replace('_', ' ', $batch['qr_source']),
                    'Category'           => trim(($batch['category_name'] ?? '') . ' ' . ($batch['subcategory_name'] ?? '')),
                    'QR Prefix'          => $batch['qr_prefix'] ?: 'N/A',
                    'Price / MRP'        => '₹ ' . number_format((float)$batch['selling_price'], 2) . ' (MRP: ₹' . number_format((float)$batch['mrp'], 2) . ')',
                    'Concern Facility'   => $batch['concern_name'] ? "{$batch['concern_name']} ({$batch['concern_code']})" : 'Main Concern',
                    'Sample Piece Codes' => $sampleList ?: 'N/A',
                ];

                $timeline[] = [
                    'stage'       => 'QR_GENERATION',
                    'title'       => 'QR Generation Batch Created',
                    'timestamp'   => $batch['created_at'],
                    'badge'       => 'BATCH_' . $batch['quantity'],
                    'badge_color' => 'primary',
                    'icon'        => 'bi-qr-code-scan',
                    'location'    => ($batch['concern_name'] ?: 'Production') . ' QR Printing Section',
                    'description' => "Generated {$batch['quantity']} stickers under prefix {$batch['qr_prefix']} by " . ($batch['creator_name'] ?: 'Staff') . ".",
                ];

                if (!empty($batch['stock_added'])) {
                    $timeline[] = [
                        'stage'       => 'STOCK_ADDED',
                        'title'       => 'Batch Stock Added to Inventory',
                        'timestamp'   => $batch['stock_added_at'] ?: $batch['created_at'],
                        'badge'       => 'IN_STOCK',
                        'badge_color' => 'success',
                        'icon'        => 'bi-boxes',
                        'location'    => ($batch['concern_name'] ?: 'Warehouse') . ' Stock Store',
                        'description' => "All {$batch['quantity']} items converted into active inventory stock.",
                    ];
                }
            }
        }

        // =========================================================================
        // 1. FABRIC ROLL PIECE (e.g. FB112601) OR ROLL NUMBER (e.g. ROLL #1)
        // =========================================================================
        $isRollPiece = false;
        $roll = null;
        $pieceSeq = null;

        if (preg_match('/^([A-Z]{2}\d{4})(\d+)$/', $code, $matches)) {
            $prefix = $matches[1];
            $seq = (int)$matches[2];
            $candidates = Database::fetchAll(
                "SELECT sr.*, s.name as seller_name, s.company as seller_company,
                        pp.purchase_number, pp.purchase_date, pp.invoice_number, pp.id as purchase_id
                 FROM seller_rolls sr
                 JOIN sellers s ON s.id = sr.seller_id
                 LEFT JOIN production_purchase_items ppi ON ppi.seller_roll_id = sr.id
                 LEFT JOIN production_purchases pp ON pp.id = ppi.purchase_id
                 WHERE sr.start_code LIKE ? AND sr.end_code LIKE ?",
                [$prefix . '%', $prefix . '%']
            );

            foreach ($candidates as $cand) {
                if (strtoupper(substr($cand['start_code'], 0, 6)) === $prefix
                    && $seq >= (int)$cand['start_seq'] && $seq <= (int)$cand['end_seq']) {
                    $isRollPiece = true;
                    $roll = $cand;
                    $pieceSeq = $seq;
                    break;
                }
            }
        }

        if (!$isRollPiece) {
            // Check direct roll number, qr_code, start_code
            $directRoll = Database::fetchOne(
                "SELECT sr.*, s.name as seller_name, s.company as seller_company,
                        pp.purchase_number, pp.purchase_date, pp.invoice_number, pp.id as purchase_id
                 FROM seller_rolls sr
                 JOIN sellers s ON s.id = sr.seller_id
                 LEFT JOIN production_purchase_items ppi ON ppi.seller_roll_id = sr.id
                 LEFT JOIN production_purchases pp ON pp.id = ppi.purchase_id
                 WHERE sr.roll_number = ? OR sr.qr_code = ? OR sr.start_code = ? OR sr.end_code = ?
                 LIMIT 1",
                [$code, $code, $code, $code]
            );
            if ($directRoll) {
                $isRollPiece = true;
                $roll = $directRoll;
            }
        }

        if ($isRollPiece && $roll) {
            $matched = true;
            $itemType = 'Fabric Roll Piece';
            $suppName = $roll['seller_company'] ?: $roll['seller_name'];
            $itemTitle = "{$suppName} — {$roll['roll_number']}";

            $totQty = max(1, (int)$roll['quantity']);
            $pieceWeight = round(((float)$roll['weight']) / $totQty, 2);

            $details = [
                'Roll Label' => $roll['roll_number'],
                'Supplier / Mill' => $suppName,
                'Fabric Type' => $roll['material_type'] ?: 'Textile Fabric',
                'Color & Design' => trim(($roll['color'] ?? '') . ' ' . ($roll['design_name'] ?? '')),
                'Total Lot Weight' => number_format((float)$roll['weight'], 2) . ' kg (' . $totQty . ' Pcs)',
                'Piece Weight' => $pieceWeight . ' kg',
                'Piece Tag' => $pieceSeq ? "Piece #{$pieceSeq} of {$totQty} ({$code})" : $code,
            ];

            // Step 1: Procurement
            $timeline[] = [
                'stage' => 'MATERIAL_PURCHASE',
                'title' => 'Fabric Inward & Procurement',
                'timestamp' => $roll['purchase_date'] ?: $roll['created_at'],
                'badge' => 'Procured',
                'badge_color' => 'success',
                'icon' => 'bi-truck',
                'location' => 'Raw Material Inward / Fabric Store',
                'description' => "Procured from {$suppName} (Invoice: " . ($roll['invoice_number'] ?: 'N/A') . ", PO: " . ($roll['purchase_number'] ?: 'N/A') . "). Lot: {$roll['roll_number']} ({$roll['weight']} kg).",
            ];
            $currentLocation = 'Fabric Inventory / Storage Rack';
            $currentStatus = 'IN_STOCK';
            $statusColor = 'success';

            // Check Cutting Batches
            $cuttings = Database::fetchAll(
                "SELECT cb.*, p.name as product_name, cbr.used_weight
                 FROM cutting_batch_rolls cbr
                 JOIN cutting_batches cb ON cb.id = cbr.cutting_batch_id
                 LEFT JOIN production_programs pp ON pp.id = cb.program_id
                 LEFT JOIN products p ON p.id = pp.product_id
                 WHERE cbr.seller_roll_id = ?
                 ORDER BY cb.id ASC",
                [(int)$roll['id']]
            );

            foreach ($cuttings as $cut) {
                $timeline[] = [
                    'stage' => 'CUTTING',
                    'title' => 'Cutting Batch #' . $cut['batch_number'],
                    'timestamp' => $cut['created_at'],
                    'badge' => $cut['status'] ?: 'CUTTING',
                    'badge_color' => 'info',
                    'icon' => 'bi-scissors',
                    'location' => 'Production Cutting Floor',
                    'description' => "Assigned to Cutting Batch {$cut['batch_number']} for product: " . ($cut['product_name'] ?: 'Garment') . ". Cut Qty: " . ($cut['cut_qty'] ?: 0) . " pcs.",
                ];
                $currentLocation = "Cutting Section (Batch {$cut['batch_number']})";
                $currentStatus = 'IN_CUTTING';
                $statusColor = 'info';

                // Check Stitching Batches for this cutting batch
                $stitchings = Database::fetchAll(
                    "SELECT sb.*, pu.name as unit_name
                     FROM stitching_batches sb
                     LEFT JOIN production_units pu ON pu.id = sb.production_unit_id
                     WHERE sb.cutting_batch_id = ?
                     ORDER BY sb.id ASC",
                    [(int)$cut['id']]
                );
                foreach ($stitchings as $st) {
                    $timeline[] = [
                        'stage' => 'STITCHING',
                        'title' => 'Stitching Batch #' . $st['batch_number'],
                        'timestamp' => $st['created_at'],
                        'badge' => $st['status'] ?: 'STITCHING',
                        'badge_color' => 'info',
                        'icon' => 'bi-threads',
                        'location' => ($st['unit_name'] ?: 'Production') . ' Stitching Floor',
                        'description' => "Stitched under Batch {$st['batch_number']}. Output: {$st['stitched_qty']} pcs stitched.",
                    ];
                    $currentLocation = "Stitching Floor (Batch {$st['batch_number']})";
                    $currentStatus = 'IN_STITCHING';
                    $statusColor = 'info';
                }
            }

            // Check Damage
            $dmg = Database::fetchOne(
                "SELECT rd.*, u.full_name as reporter_name
                 FROM roll_damages rd
                 LEFT JOIN users u ON u.id = rd.reported_by
                 WHERE rd.qr_code = ? OR (rd.seller_roll_id = ? AND rd.qr_code IS NULL)
                 LIMIT 1",
                [$code, (int)$roll['id']]
            );
            if ($dmg) {
                $timeline[] = [
                    'stage' => 'DAMAGE',
                    'title' => 'Damage Quarantined #' . $dmg['damage_number'],
                    'timestamp' => $dmg['created_at'],
                    'badge' => $dmg['status'] ?: 'DAMAGED',
                    'badge_color' => 'danger',
                    'icon' => 'bi-exclamation-octagon-fill',
                    'location' => 'Defect Quarantine / Scrap Room',
                    'description' => "Defect reported: {$dmg['damage_reason']}. Loss valuation: ₹" . number_format((float)$dmg['loss_amount'], 2) . ". By: " . ($dmg['reporter_name'] ?: 'Staff'),
                ];
                $currentLocation = "Defect Quarantine ({$dmg['damage_number']})";
                $currentStatus = 'DAMAGED';
                $statusColor = 'danger';
            }

            // Check Billing / Invoiced
            $bill = Database::fetchOne(
                "SELECT pb.*
                 FROM production_bill_item_tags pbit
                 JOIN production_bills pb ON pb.id = pbit.bill_id
                 WHERE pbit.tag_code = ?
                 LIMIT 1",
                [$code]
            );
            if ($bill) {
                $cust = $bill['customer_name'] ?: $bill['company_name'] ?: 'Customer';
                $timeline[] = [
                    'stage' => 'BILLED',
                    'title' => 'Sold / Invoiced #' . $bill['bill_number'],
                    'timestamp' => $bill['created_at'],
                    'badge' => 'Sold',
                    'badge_color' => 'dark',
                    'icon' => 'bi-receipt',
                    'location' => 'Customer Handover (Sold)',
                    'description' => "Invoiced to {$cust} under Bill #{$bill['bill_number']}. Total: ₹" . number_format((float)$bill['total_amount'], 2),
                ];
                $currentLocation = "Sold / Dispatched to {$cust}";
                $currentStatus = 'SOLD';
                $statusColor = 'dark';
            }
        }

        // =========================================================================
        // 2. FINISHED PRODUCT PIECE TAG / GARMENT QR CODE (e.g. MSF112606, TTT112631)
        // =========================================================================
        if (!$matched) {
            $qcItem = Database::fetchOne(
                "SELECT qi.*, qb.batch_number as qc_batch_number, qb.created_at as qc_date,
                        qb.program_id, qb.stitching_batch_id,
                        p.id as product_id, p.name as product_name,
                        pv.variant_code, COALESCE(qi.size_name, sz.name) as size_name, COALESCE(qi.color_name, cl.name) as color_name,
                        u.full_name as inspector_name
                 FROM qc_items qi
                 JOIN qc_batches qb ON qb.id = qi.qc_batch_id
                 LEFT JOIN product_variants pv ON pv.id = qi.variant_id
                 LEFT JOIN products p ON (p.id = pv.product_id OR p.category_id = qi.category_id)
                 LEFT JOIN sizes sz ON sz.id = pv.size_id
                 LEFT JOIN colors cl ON cl.id = pv.color_id
                 LEFT JOIN users u ON u.id = qb.inspector_id
                 WHERE qi.tag_code = ?
                 LIMIT 1",
                [$code]
            );

            $batchItem = Database::fetchOne(
                "SELECT pbi.*, pb.batch_number, pb.created_at as batch_date,
                        pb.status as batch_status, pb.destination_warehouse_id, w.name as dest_warehouse_name,
                        p.id as product_id, p.name as product_name,
                        pv.variant_code, sz.name as size_name, cl.name as color_name
                 FROM production_batch_items pbi
                 JOIN production_batches pb ON pb.id = pbi.production_batch_id
                 LEFT JOIN product_variants pv ON pv.id = pbi.variant_id
                 LEFT JOIN products p ON p.id = pv.product_id
                 LEFT JOIN sizes sz ON sz.id = pv.size_id
                 LEFT JOIN colors cl ON cl.id = pv.color_id
                 LEFT JOIN warehouses w ON w.id = pb.destination_warehouse_id
                 WHERE pbi.piece_tags LIKE ? OR pbi.received_qr_codes LIKE ?
                 LIMIT 1",
                ['%' . $code . '%', '%' . $code . '%']
            );

            $whQr = Database::fetchOne(
                "SELECT wq.*, w.name as warehouse_name,
                        p.id as product_id, p.name as product_name,
                        pv.variant_code, sz.name as size_name, cl.name as color_name
                 FROM warehouse_qr_codes wq
                 LEFT JOIN warehouses w ON w.id = wq.warehouse_id
                 LEFT JOIN product_variants pv ON pv.id = wq.variant_id
                 LEFT JOIN products p ON p.id = pv.product_id
                 LEFT JOIN sizes sz ON sz.id = pv.size_id
                 LEFT JOIN colors cl ON cl.id = pv.color_id
                 WHERE wq.qr_code = ?
                 LIMIT 1",
                [$code]
            );

            // Also check product variant series
            $variantMatch = null;
            if (!$qcItem && !$batchItem && !$whQr) {
                $variantMatch = Database::fetchOne(
                    "SELECT pv.*, p.name as product_name, p.code as product_code,
                            p.hsn_code as prod_hsn_code, p.gst_percentage as prod_gst_rate,
                            p.source_type as product_source_type, p.mfg_date as prod_mfg_date, p.expiry_date as prod_expiry_date,
                            c.name as category_name, sc.name as subcategory_name, ssc.name as sub_subcategory_name,
                            b.name as brand_name,
                            sz.name as size_name, cl.name as color_name, d.name as design_name
                     FROM product_variants pv
                     JOIN products p ON p.id = pv.product_id
                     LEFT JOIN categories c ON c.id = p.category_id
                     LEFT JOIN subcategories sc ON sc.id = p.subcategory_id
                     LEFT JOIN sub_subcategories ssc ON ssc.id = p.sub_subcategory_id
                     LEFT JOIN brands b ON b.id = p.brand_id
                     LEFT JOIN sizes sz ON sz.id = pv.size_id
                     LEFT JOIN colors cl ON cl.id = pv.color_id
                     LEFT JOIN designs d ON d.id = pv.design_id
                     WHERE UPPER(TRIM(pv.qr_code)) = ? OR UPPER(TRIM(pv.variant_code)) = ?
                     LIMIT 1",
                    [$code, $code]
                );
            }

            if ($qcItem || $batchItem || $whQr || $variantMatch) {
                $matched = true;
                $isVariantOnly = ($variantMatch && !$qcItem && !$batchItem && !$whQr);
                $itemType = $isVariantOnly ? 'Product Variant / Garment' : 'Finished Garment Piece';
                $prodName = $qcItem['product_name'] ?? $batchItem['product_name'] ?? $whQr['product_name'] ?? $variantMatch['product_name'] ?? 'Garment Piece';
                $variantCode = $qcItem['variant_code'] ?? $batchItem['variant_code'] ?? $whQr['variant_code'] ?? $variantMatch['variant_code'] ?? $code;
                $size = $qcItem['size_name'] ?? $batchItem['size_name'] ?? $whQr['size_name'] ?? $variantMatch['size_name'] ?? '';
                $color = $qcItem['color_name'] ?? $batchItem['color_name'] ?? $whQr['color_name'] ?? $variantMatch['color_name'] ?? '';
                $resolvedVariantId = (int)($qcItem['variant_id'] ?? $batchItem['variant_id'] ?? $whQr['variant_id'] ?? $variantMatch['id'] ?? 0);

                $itemTitle = $prodName . ($size || $color ? " ({$size}" . ($color ? " / {$color}" : '') . ")" : '');
                $details = [
                    'Product Name' => $prodName,
                    'Variant ID' => $variantCode,
                    'Size' => $size ?: 'Standard',
                    'Color' => $color ?: 'Standard',
                    'Piece Tag / QR' => $code,
                ];
                if ($variantMatch) {
                    $catTrail = implode(' / ', array_filter([
                        $variantMatch['category_name'] ?? '',
                        $variantMatch['subcategory_name'] ?? '',
                        $variantMatch['sub_subcategory_name'] ?? '',
                    ]));
                    $hsnInfo = self::resolveVariantCleanHsn(
                        (int)($variantMatch['id'] ?? 0),
                        $variantMatch['hsn_code'] ?? '',
                        $variantMatch['prod_hsn_code'] ?? ''
                    );
                    $hsnVal = $hsnInfo['hsn_code'];
                    $gstVal = (float)($variantMatch['gst_rate'] ?? ($variantMatch['prod_gst_rate'] ?? $hsnInfo['gst_rate']));
                    $mrpVal = (float)($variantMatch['mrp'] ?? 0);
                    $spVal = (float)($variantMatch['selling_price'] ?? 0);
                    $costVal = (float)($variantMatch['purchase_price'] ?: ($variantMatch['production_cost'] ?? 0));
                    $purDate = $variantMatch['mfg_date'] ?: ($variantMatch['prod_mfg_date'] ?? null);
                    $expDate = $variantMatch['expiry_date'] ?: ($variantMatch['prod_expiry_date'] ?? null);

                    if (!empty($variantMatch['brand_name'])) {
                        $details['Brand'] = $variantMatch['brand_name'];
                    }
                    if ($catTrail !== '') {
                        $details['Category'] = $catTrail;
                    }
                    if (!empty($variantMatch['sku'])) {
                        $details['SKU'] = $variantMatch['sku'];
                    }
                    if (!empty($variantMatch['design_name']) && strcasecmp((string)$variantMatch['design_name'], 'Standard') !== 0) {
                        $details['Design / Pattern'] = $variantMatch['design_name'];
                    }
                    if ($hsnVal !== '') {
                        $details['HSN Code'] = $hsnVal;
                    }
                    if ($hsnVal !== '' || $gstVal > 0) {
                        $details['HSN / GST'] = ($hsnVal !== '' ? $hsnVal : 'Not Set') . ' (' . rtrim(rtrim(number_format($gstVal, 2), '0'), '.') . '%)';
                    }
                    if ($mrpVal > 0) {
                        $details['MRP'] = '₹ ' . number_format($mrpVal, 2);
                    }
                    if ($spVal > 0) {
                        $details['Selling Price'] = '₹ ' . number_format($spVal, 2);
                    }
                    if ($costVal > 0) {
                        $details['Purchase / Cost Price'] = '₹ ' . number_format($costVal, 2);
                    }
                    if (!empty($purDate) && $purDate !== '0000-00-00') {
                        $details['Purchased Date'] = function_exists('formatAlphaNumMonthYear')
                            ? (formatAlphaNumMonthYear($purDate) ?: date('m/Y', strtotime($purDate)))
                            : (function_exists('formatMonthYear') ? (formatMonthYear($purDate) ?: date('m/Y', strtotime($purDate))) : date('m/Y', strtotime($purDate)));
                    }
                    if (!empty($expDate) && $expDate !== '0000-00-00') {
                        $details['Expiry Date'] = function_exists('formatMonthYear') ? (formatMonthYear($expDate) ?: date('m/Y', strtotime($expDate))) : date('m/Y', strtotime($expDate));
                    }
                    $details['Catalog Status'] = !empty($variantMatch['is_active']) ? 'Active' : 'Inactive';
                }

                // Backward trace to Program & Stitching if linked to QC
                if (!empty($qcItem['stitching_batch_id'])) {
                    $st = Database::fetchOne(
                        "SELECT sb.*, cb.batch_number as cutting_batch_number
                         FROM stitching_batches sb
                         LEFT JOIN cutting_batches cb ON cb.id = sb.cutting_batch_id
                         WHERE sb.id = ?",
                        [(int)$qcItem['stitching_batch_id']]
                    );
                    if ($st) {
                        $timeline[] = [
                            'stage' => 'STITCHING',
                            'title' => 'Stitched in Batch #' . $st['batch_number'],
                            'timestamp' => $st['created_at'],
                            'badge' => 'COMPLETED',
                            'badge_color' => 'info',
                            'icon' => 'bi-threads',
                            'location' => 'Production Stitching Floor',
                            'description' => "Stitched under Batch {$st['batch_number']}." . ($st['cutting_batch_number'] ? " Cut from Batch {$st['cutting_batch_number']}." : ''),
                        ];
                    }
                }

                // QC Inspection
                if ($qcItem) {
                    $timeline[] = [
                        'stage' => 'QC_INSPECTION',
                        'title' => 'Quality Check Inspection',
                        'timestamp' => $qcItem['qc_date'],
                        'badge' => $qcItem['action_taken'] ?: 'PASSED',
                        'badge_color' => ($qcItem['action_taken'] === 'PASSED') ? 'success' : 'warning',
                        'icon' => 'bi-shield-check',
                        'location' => 'QC & Finishing Inspection Floor',
                        'description' => "Inspected under Batch {$qcItem['qc_batch_number']}. Result: {$qcItem['action_taken']}." . ($qcItem['inspector_name'] ? " Inspector: {$qcItem['inspector_name']}." : ''),
                    ];
                    $currentLocation = 'QC & Finishing Station';
                    $currentStatus = 'QC_' . ($qcItem['action_taken'] ?: 'PASSED');
                    $statusColor = 'info';
                }

                // Packaging Batch
                if ($batchItem) {
                    $timeline[] = [
                        'stage' => 'PACKING_BATCH',
                        'title' => 'Packed in Batch #' . $batchItem['batch_number'],
                        'timestamp' => $batchItem['batch_date'],
                        'badge' => $batchItem['batch_status'] ?: 'PACKED',
                        'badge_color' => 'primary',
                        'icon' => 'bi-box-seam',
                        'location' => 'Packing & Dispatch Section',
                        'description' => "Batched for warehouse transfer to " . ($batchItem['dest_warehouse_name'] ?: 'Central Hub') . ". Batch: {$batchItem['batch_number']}.",
                    ];
                    $currentLocation = 'Production Dispatch / Packing Room';
                    $currentStatus = 'BATCH_PACKED';
                    $statusColor = 'primary';
                }

                // Outward & Dispatch
                $prodBatchId = (int)($batchItem['production_batch_id'] ?? 0);
                $outward = Database::fetchOne(
                    "SELECT po.*, w.name as warehouse_name
                     FROM production_outwards po
                     LEFT JOIN warehouses w ON w.id = po.warehouse_id
                     WHERE (po.production_batch_id = ? AND ? > 0) OR po.notes LIKE ?
                     ORDER BY po.id DESC LIMIT 1",
                    [$prodBatchId, $prodBatchId, '%' . $code . '%']
                );
                if ($outward) {
                    $isRcv = ($outward['status'] === 'RECEIVED');
                    $timeline[] = [
                        'stage' => 'DISPATCH_TRANSIT',
                        'title' => 'Outward & Dispatch #' . $outward['outward_number'],
                        'timestamp' => $outward['dispatch_date'] ?: $outward['created_at'],
                        'badge' => $outward['status'] ?: 'DISPATCHED',
                        'badge_color' => $isRcv ? 'success' : 'warning',
                        'icon' => 'bi-truck-flatbed',
                        'location' => $isRcv ? ($outward['warehouse_name'] ?: 'Warehouse') : 'In Transit to ' . ($outward['warehouse_name'] ?: 'Warehouse'),
                        'description' => "Outwarded from Production Unit to {$outward['warehouse_name']}. Tracking/Vehicle: " . ($outward['vehicle_number'] ?: 'Direct Transfer') . ". Status: {$outward['status']}.",
                    ];
                    if ($isRcv) {
                        $currentLocation = ($outward['warehouse_name'] ?: 'Warehouse') . ' Inward Floor';
                        $currentStatus = 'AT_WAREHOUSE';
                        $statusColor = 'success';
                    } else {
                        $currentLocation = 'In Transit to ' . ($outward['warehouse_name'] ?: 'Warehouse');
                        $currentStatus = 'IN_TRANSIT';
                        $statusColor = 'warning';
                    }
                }

                // Warehouse Inward Stock
                if ($whQr) {
                    $inwardTime = $whQr['inwarded_at'] ?: $whQr['created_at'];
                    $timeline[] = [
                        'stage' => 'WAREHOUSE_STOCK',
                        'title' => 'Warehouse Inward & Stock Registration',
                        'timestamp' => $inwardTime,
                        'badge' => 'Active Inward Stock',
                        'badge_color' => 'success',
                        'icon' => 'bi-building-check',
                        'location' => ($whQr['warehouse_name'] ?: 'Main Warehouse') . ' Stock Bin',
                        'description' => "Inwarded into warehouse stock inventory at {$whQr['warehouse_name']}.",
                    ];
                    $currentLocation = ($whQr['warehouse_name'] ?: 'Warehouse') . ' Inventory Stock';
                    $currentStatus = 'IN_WAREHOUSE_STOCK';
                    $statusColor = 'success';
                }

                // Allocations to Shops
                $alloc = Database::fetchOne(
                    "SELECT wa.*, s.name as shop_name, ao.dispatch_date, ao.status as dispatch_status
                     FROM warehouse_allocations wa
                     LEFT JOIN shops s ON s.id = wa.shop_id
                     LEFT JOIN allocation_outwards ao ON ao.allocation_id = wa.id
                     WHERE wa.notes LIKE ? OR wa.allocation_number LIKE ?
                     LIMIT 1",
                    ['%' . $code . '%', '%' . $code . '%']
                );
                if ($alloc) {
                    $timeline[] = [
                        'stage' => 'SHOP_ALLOCATION',
                        'title' => 'Allocated to Retail Shop: ' . ($alloc['shop_name'] ?: 'Shop'),
                        'timestamp' => $alloc['created_at'],
                        'badge' => $alloc['status'] ?: 'ALLOCATED',
                        'badge_color' => 'info',
                        'icon' => 'bi-shop',
                        'location' => 'Retail Shop — ' . ($alloc['shop_name'] ?: 'Shop'),
                        'description' => "Allocated under Allocation #{$alloc['allocation_number']} to {$alloc['shop_name']}.",
                    ];
                    $currentLocation = 'Retail Shop (' . ($alloc['shop_name'] ?: 'Shop') . ')';
                    $currentStatus = 'AT_SHOP';
                    $statusColor = 'info';
                }

                // Damage Checks
                $dmg = Database::fetchOne(
                    "SELECT rd.*, u.full_name as reporter_name
                     FROM roll_damages rd
                     LEFT JOIN users u ON u.id = rd.reported_by
                     WHERE rd.qr_code = ? LIMIT 1",
                    [$code]
                );
                if (!$dmg) {
                    $dmg = Database::fetchOne(
                        "SELECT wd.*, u.full_name as reporter_name
                         FROM warehouse_damages wd
                         LEFT JOIN users u ON u.id = wd.reported_by
                         WHERE wd.tag_code = ? LIMIT 1",
                        [$code]
                    );
                }
                if ($dmg) {
                    $dmgNum = $dmg['damage_number'] ?? 'DMG';
                    $lossVal = $dmg['loss_amount'] ?? $dmg['total_loss'] ?? 0;
                    $timeline[] = [
                        'stage' => 'DAMAGE',
                        'title' => 'Damage Reported #' . $dmgNum,
                        'timestamp' => $dmg['created_at'],
                        'badge' => $dmg['status'] ?? 'DAMAGED',
                        'badge_color' => 'danger',
                        'icon' => 'bi-exclamation-octagon-fill',
                        'location' => 'Defect Quarantine',
                        'description' => "Defect: " . ($dmg['damage_reason'] ?? 'Damaged') . ". Loss Valuation: ₹" . number_format((float)$lossVal, 2),
                    ];
                    $currentLocation = "Damage Quarantine ({$dmgNum})";
                    $currentStatus = 'DAMAGED';
                    $statusColor = 'danger';
                }

                // Billing / Sales
                $bill = Database::fetchOne(
                    "SELECT pb.*
                     FROM production_bill_item_tags pbit
                     JOIN production_bills pb ON pb.id = pbit.bill_id
                     WHERE pbit.tag_code = ?
                     LIMIT 1",
                    [$code]
                );
                if ($bill) {
                    $cust = $bill['customer_name'] ?: $bill['company_name'] ?: 'Customer';
                    $timeline[] = [
                        'stage' => 'BILLED',
                        'title' => 'Sold / Billed #' . $bill['bill_number'],
                        'timestamp' => $bill['created_at'],
                        'badge' => 'Sold',
                        'badge_color' => 'dark',
                        'icon' => 'bi-receipt',
                        'location' => 'Customer Handover (Sold)',
                        'description' => "Invoiced to {$cust} under Bill #{$bill['bill_number']}.",
                    ];
                    $currentLocation = "Sold to Customer (Bill #{$bill['bill_number']})";
                    $currentStatus = 'SOLD';
                    $statusColor = 'dark';
                }

                if ($resolvedVariantId > 0) {
                    $enriched = self::enrichVariantFullDetails(
                        $resolvedVariantId,
                        $details,
                        $timeline,
                        $currentStatus,
                        $statusColor,
                        $currentLocation,
                        $variantMatch ?: [],
                        (bool)$isVariantOnly
                    );
                    $stockLocations = $enriched['stock_locations'];
                    $lots = $enriched['lots'];
                    $summary = $enriched['summary'];
                    $customerSales = $enriched['customer_sales'] ?? [];
                } elseif (!empty($bill)) {
                    $customerSales = self::fetchCustomerSalesLog(null, $code);
                }
            }
        }

        // =========================================================================
        // 3. PURCHASE ORDER / INVOICE NUMBER (e.g. PP-2026-000001)
        // =========================================================================
        if (!$matched) {
            $po = Database::fetchOne(
                "SELECT pp.*, s.name as seller_name, s.company as seller_company
                 FROM production_purchases pp
                 LEFT JOIN sellers s ON s.id = pp.seller_id
                 WHERE pp.purchase_number = ? OR pp.invoice_number = ?
                 LIMIT 1",
                [$code, $code]
            );
            if ($po) {
                $matched = true;
                $itemType = 'Procurement Order';
                $supp = $po['seller_company'] ?: $po['seller_name'];
                $itemTitle = "Procurement Order {$po['purchase_number']} ({$supp})";
                $details = [
                    'PO Number' => $po['purchase_number'],
                    'Supplier' => $supp,
                    'Invoice #' => $po['invoice_number'] ?: 'N/A',
                    'Purchase Date' => date('d M Y', strtotime($po['purchase_date'])),
                    'Total Amount' => '₹ ' . number_format((float)$po['total_amount'], 2),
                ];
                $timeline[] = [
                    'stage' => 'PURCHASE_ORDER',
                    'title' => 'Procurement Order Created',
                    'timestamp' => $po['created_at'],
                    'badge' => 'Recorded',
                    'badge_color' => 'success',
                    'icon' => 'bi-cart-check',
                    'location' => 'Purchasing Department',
                    'description' => "Purchase order generated for {$supp}. Total: ₹" . number_format((float)$po['total_amount'], 2),
                ];
                $currentStatus = 'RECEIVED';
                $statusColor = 'success';
                $currentLocation = 'Inward Materials / Fabric Store';
            }
        }

        // =========================================================================
        // 4. CUTTING BATCH NUMBER (e.g. CUT-20261108-0001)
        // =========================================================================
        if (!$matched) {
            $cutBatch = Database::fetchOne(
                "SELECT cb.*, p.name as product_name
                 FROM cutting_batches cb
                 LEFT JOIN production_programs pp ON pp.id = cb.program_id
                 LEFT JOIN products p ON p.id = pp.product_id
                 WHERE cb.batch_number = ?
                 LIMIT 1",
                [$code]
            );
            if ($cutBatch) {
                $matched = true;
                $itemType = 'Cutting Batch';
                $itemTitle = "Cutting Batch {$cutBatch['batch_number']}";
                $details = [
                    'Batch Number' => $cutBatch['batch_number'],
                    'Target Product' => $cutBatch['product_name'] ?: 'Garment Product',
                    'Status' => $cutBatch['status'] ?: 'IN_PROGRESS',
                    'Planned Qty' => ($cutBatch['planned_qty'] ?: 0) . ' pcs',
                    'Cut Qty' => ($cutBatch['cut_qty'] ?: 0) . ' pcs',
                ];
                $timeline[] = [
                    'stage' => 'CUTTING',
                    'title' => 'Cutting Batch Initialized',
                    'timestamp' => $cutBatch['created_at'],
                    'badge' => $cutBatch['status'] ?: 'CUTTING',
                    'badge_color' => 'info',
                    'icon' => 'bi-scissors',
                    'location' => 'Production Cutting Floor',
                    'description' => "Target Product: " . ($cutBatch['product_name'] ?: 'Garment') . ". Cut: {$cutBatch['cut_qty']} pcs.",
                ];
                $currentStatus = $cutBatch['status'] ?: 'IN_PROGRESS';
                $statusColor = 'info';
                $currentLocation = 'Production Cutting Floor';
            }
        }

        // =========================================================================
        // 5. PACKING / FINISHED PRODUCTION BATCH (e.g. BAT-20261108-0001)
        // =========================================================================
        if (!$matched) {
            $pb = Database::fetchOne(
                "SELECT pb.*, w.name as warehouse_name
                 FROM production_batches pb
                 LEFT JOIN warehouses w ON w.id = pb.destination_warehouse_id
                 WHERE pb.batch_number = ?
                 LIMIT 1",
                [$code]
            );
            if ($pb) {
                $matched = true;
                $itemType = 'Production Batch (Packed)';
                $itemTitle = "Production Batch {$pb['batch_number']}";
                $details = [
                    'Batch Number' => $pb['batch_number'],
                    'Destination Warehouse' => $pb['warehouse_name'] ?: 'Central Hub',
                    'Status' => $pb['status'] ?: 'PACKED',
                    'Total Pieces' => ($pb['total_qty'] ?: 0) . ' pcs',
                    'Total Boxes' => ($pb['box_count'] ?: 1) . ' boxes',
                ];
                $timeline[] = [
                    'stage' => 'PACKING_BATCH',
                    'title' => 'Batch Packed & Registered',
                    'timestamp' => $pb['created_at'],
                    'badge' => $pb['status'] ?: 'PACKED',
                    'badge_color' => 'primary',
                    'icon' => 'bi-box-seam',
                    'location' => 'Packing & Dispatch Section',
                    'description' => "Total {$pb['total_qty']} pcs packed for {$pb['warehouse_name']}.",
                ];
                $currentStatus = $pb['status'] ?: 'PACKED';
                $statusColor = 'primary';
                $currentLocation = 'Production Dispatch / ' . ($pb['warehouse_name'] ?: 'Warehouse');
            }
        }

        // =========================================================================
        // 6. OUTWARD DISPATCH NUMBER (e.g. OUT-20261108-0001)
        // =========================================================================
        if (!$matched) {
            $out = Database::fetchOne(
                "SELECT po.*, w.name as warehouse_name
                 FROM production_outwards po
                 LEFT JOIN warehouses w ON w.id = po.warehouse_id
                 WHERE po.outward_number = ?
                 LIMIT 1",
                [$code]
            );
            if ($out) {
                $matched = true;
                $itemType = 'Outward & Dispatch Consignment';
                $itemTitle = "Outward Consignment {$out['outward_number']}";
                $details = [
                    'Outward #' => $out['outward_number'],
                    'Destination' => $out['warehouse_name'] ?: 'Central Warehouse',
                    'Status' => $out['status'] ?: 'DISPATCHED',
                    'Total Quantity' => ($out['quantity'] ?: $out['total_quantity'] ?: 0) . ' pcs',
                    'Vehicle / LR' => ($out['vehicle_number'] ?: 'Direct Courier') . ' ' . ($out['lr_number'] ? "(LR: {$out['lr_number']})" : ''),
                ];
                $timeline[] = [
                    'stage' => 'DISPATCH_TRANSIT',
                    'title' => 'Dispatched from Production Unit',
                    'timestamp' => $out['dispatch_date'] ?: $out['created_at'],
                    'badge' => $out['status'] ?: 'DISPATCHED',
                    'badge_color' => ($out['status'] === 'RECEIVED') ? 'success' : 'warning',
                    'icon' => 'bi-truck-flatbed',
                    'location' => ($out['status'] === 'RECEIVED') ? $out['warehouse_name'] : 'In Transit',
                    'description' => "Dispatched to {$out['warehouse_name']}. Status: {$out['status']}.",
                ];
                $currentStatus = $out['status'] ?: 'DISPATCHED';
                $statusColor = ($out['status'] === 'RECEIVED') ? 'success' : 'warning';
                $currentLocation = ($out['status'] === 'RECEIVED') ? ($out['warehouse_name'] . ' Inward Bay') : ('In Transit to ' . $out['warehouse_name']);
            }
        }

        // =========================================================================
        // 7. DAMAGE LOG NUMBER (e.g. DMG-ROL-2026-...)
        // =========================================================================
        if (!$matched) {
            $dmgLog = Database::fetchOne(
                "SELECT rd.*, s.name as seller_name, u.full_name as reporter_name
                 FROM roll_damages rd
                 LEFT JOIN sellers s ON s.id = rd.seller_id
                 LEFT JOIN users u ON u.id = rd.reported_by
                 WHERE rd.damage_number = ?
                 LIMIT 1",
                [$code]
            );
            if (!$dmgLog) {
                $dmgLog = Database::fetchOne(
                    "SELECT wd.*, u.full_name as reporter_name
                     FROM warehouse_damages wd
                     LEFT JOIN users u ON u.id = wd.reported_by
                     WHERE wd.damage_number = ?
                     LIMIT 1",
                    [$code]
                );
            }
            if ($dmgLog) {
                $matched = true;
                $itemType = 'Defect / Damage Record';
                $dmgNum = $dmgLog['damage_number'];
                $itemTitle = "Damage Record {$dmgNum}";
                $details = [
                    'Damage Record #' => $dmgNum,
                    'Reason' => $dmgLog['damage_reason'],
                    'Loss Valuation' => '₹ ' . number_format((float)($dmgLog['loss_amount'] ?? $dmgLog['total_loss'] ?? 0), 2),
                    'Reported By' => $dmgLog['reporter_name'] ?: 'Staff',
                    'Status' => $dmgLog['status'] ?: 'LOGGED',
                ];
                $timeline[] = [
                    'stage' => 'DAMAGE',
                    'title' => 'Damage Logged',
                    'timestamp' => $dmgLog['created_at'],
                    'badge' => $dmgLog['status'] ?: 'LOGGED',
                    'badge_color' => 'danger',
                    'icon' => 'bi-exclamation-octagon-fill',
                    'location' => 'Defect Quarantine Floor',
                    'description' => "Defect: {$dmgLog['damage_reason']}. Quarantined from active stock.",
                ];
                $currentStatus = $dmgLog['status'] ?: 'LOGGED';
                $statusColor = 'danger';
                $currentLocation = 'Defect Quarantine Area';
            }
        }

        // =========================================================================
        // 8. BILLING / SALES INVOICE (e.g. PB-2026-000001)
        // =========================================================================
        if (!$matched) {
            $billRec = Database::fetchOne(
                "SELECT pb.*
                 FROM production_bills pb
                 WHERE pb.bill_number = ?
                 LIMIT 1",
                [$code]
            );
            if ($billRec) {
                $matched = true;
                $itemType = 'Sales Invoice';
                $cust = $billRec['customer_name'] ?: $billRec['company_name'] ?: 'Customer';
                $itemTitle = "Invoice {$billRec['bill_number']} ({$cust})";
                $details = [
                    'Invoice #' => $billRec['bill_number'],
                    'Customer' => $cust,
                    'Invoice Date' => date('d M Y', strtotime($billRec['bill_date'] ?: $billRec['created_at'])),
                    'Total Amount' => '₹ ' . number_format((float)$billRec['total_amount'], 2),
                    'Payment Status' => $billRec['payment_status'] ?: 'PAID',
                ];
                $timeline[] = [
                    'stage' => 'BILLED',
                    'title' => 'Invoice Issued & Paid',
                    'timestamp' => $billRec['created_at'],
                    'badge' => 'COMPLETED',
                    'badge_color' => 'success',
                    'icon' => 'bi-receipt',
                    'location' => 'Customer Handover',
                    'description' => "Invoiced to {$cust}. Total: ₹" . number_format((float)$billRec['total_amount'], 2),
                ];
                $currentStatus = 'SOLD';
                $statusColor = 'dark';
                $currentLocation = 'Dispatched to Customer (' . $cust . ')';
                $customerSales = self::fetchCustomerSalesLog(null, null, (int)$billRec['id']);
            }
        }

        

        if (!$matched) {
            return [
                'success' => false,
                'message' => "This QR code ({$code}) is not in any inventory sections.",
            ];
        }

        // Sort timeline chronologically
        usort($timeline, static function(array $a, array $b): int {
            return strtotime($a['timestamp'] ?? '') <=> strtotime($b['timestamp'] ?? '');
        });

        return [
            'success' => true,
            'code' => $code,
            'item_title' => $itemTitle,
            'item_type' => $itemType,
            'current_status' => $currentStatus,
            'status_color' => $statusColor,
            'current_location' => $currentLocation,
            'details' => $details,
            'summary' => $summary,
            'stock_locations' => $stockLocations,
            'lots' => $lots,
            'customer_sales' => $customerSales,
            'timeline' => $timeline,
            'timeline_count' => count($timeline),
        ];
    } catch (Throwable $e) {
        error_log("QrFinderService trace error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => "This QR code ({$code}) is not in any inventory sections.",
            'code' => $code,
        ];
    }
}

    /**
     * Enrich variant / QR search results with live stock balances, lot dates,
     * supplier procurement info, POS sales totals, price logs, and full timeline.
     */
    private static function enrichVariantFullDetails(
        int $variantId,
        array &$details,
        array &$timeline,
        string &$currentStatus,
        string &$statusColor,
        string &$currentLocation,
        array $variantRow = [],
        bool $allowStatusOverride = true
    ): array {
        $stockLocations = [];
        $lots = [];
        $totalAvailable = 0.0;
        $totalReserved = 0.0;
        $totalDamaged = 0.0;
        $totalReturned = 0.0;

        try {
            $balRows = Database::fetchAll(
                "SELECT sb.location_type, sb.location_id, sb.stock_state, sb.quantity, sb.last_updated,
                        COALESCE(w.name, sh.name, pu.name, CONCAT(sb.location_type, ' #', sb.location_id)) AS location_name,
                        c.name AS concern_name
                 FROM stock_balances sb
                 LEFT JOIN warehouses w ON sb.location_type = 'WAREHOUSE' AND w.id = sb.location_id
                 LEFT JOIN shops sh ON sb.location_type = 'SHOP' AND sh.id = sb.location_id
                 LEFT JOIN production_units pu ON sb.location_type = 'PRODUCTION_UNIT' AND pu.id = sb.location_id
                 LEFT JOIN concerns c ON c.id = sb.concern_id
                 WHERE sb.variant_id = ?
                 ORDER BY sb.quantity DESC, sb.id ASC",
                [$variantId]
            );
            foreach ($balRows as $br) {
                $qty = (float)($br['quantity'] ?? 0);
                $state = strtoupper((string)($br['stock_state'] ?? 'AVAILABLE'));
                if ($state === 'AVAILABLE') $totalAvailable += $qty;
                elseif ($state === 'RESERVED') $totalReserved += $qty;
                elseif ($state === 'DAMAGED') $totalDamaged += $qty;
                elseif ($state === 'RETURNED') $totalReturned += $qty;

                if ($qty != 0.0 || $state === 'AVAILABLE') {
                    $locTypeLabel = ucwords(strtolower(str_replace('_', ' ', (string)$br['location_type'])));
                    $stockLocations[] = [
                        'location_name' => (string)($br['location_name'] ?: $locTypeLabel),
                        'location_type' => $locTypeLabel,
                        'concern_name' => (string)($br['concern_name'] ?? ''),
                        'stock_state' => $state,
                        'quantity' => $qty,
                        'last_updated' => (string)($br['last_updated'] ?? ''),
                    ];
                }
            }
        } catch (Throwable $e) {}

        $availLocs = array_values(array_filter($stockLocations, static fn($x) => $x['stock_state'] === 'AVAILABLE' && $x['quantity'] > 0));
        if (!empty($availLocs)) {
            $locSummary = implode(', ', array_map(
                static fn($x) => $x['location_name'] . ': ' . rtrim(rtrim(number_format((float)$x['quantity'], 2), '0'), '.') . ' pcs',
                $availLocs
            ));
            $details['Available Stock'] = rtrim(rtrim(number_format($totalAvailable, 2), '0'), '.') . ' pcs';
            $details['Stock by Location'] = $locSummary;
        } else {
            $details['Available Stock'] = '0 pcs';
        }
        if ($totalReserved > 0) {
            $details['Reserved Stock'] = rtrim(rtrim(number_format($totalReserved, 2), '0'), '.') . ' pcs';
        }
        if ($totalDamaged > 0) {
            $details['Damaged Stock'] = rtrim(rtrim(number_format($totalDamaged, 2), '0'), '.') . ' pcs';
        }

        try {
            $lotRows = Database::fetchAll(
                "SELECT slb.qr_generation_id, slb.location_type, slb.location_id, slb.stock_state,
                        slb.purchased_date, slb.expiry_date, slb.quantity, qrg.batch_code,
                        COALESCE(w.name, sh.name, pu.name, CONCAT(slb.location_type, ' #', slb.location_id)) AS location_name
                 FROM stock_lot_balances slb
                 LEFT JOIN qr_generations qrg ON qrg.id = slb.qr_generation_id
                 LEFT JOIN warehouses w ON slb.location_type = 'WAREHOUSE' AND w.id = slb.location_id
                 LEFT JOIN shops sh ON slb.location_type = 'SHOP' AND sh.id = slb.location_id
                 LEFT JOIN production_units pu ON slb.location_type = 'PRODUCTION_UNIT' AND pu.id = slb.location_id
                 WHERE slb.variant_id = ? AND slb.quantity > 0
                 ORDER BY CASE WHEN slb.expiry_date IS NULL THEN 1 ELSE 0 END, slb.expiry_date ASC, slb.purchased_date ASC, slb.id ASC",
                [$variantId]
            );
            foreach ($lotRows as $lr) {
                $dateLine = function_exists('formatStockLotDateLine')
                    ? formatStockLotDateLine($lr['purchased_date'] ?? null, $lr['expiry_date'] ?? null)
                    : trim((!empty($lr['purchased_date']) ? 'Pur: ' . date('m/Y', strtotime($lr['purchased_date'])) : '') . (!empty($lr['expiry_date']) ? ' | Exp: ' . date('m/Y', strtotime($lr['expiry_date'])) : ''), ' |');
                $lots[] = [
                    'batch_code' => (string)($lr['batch_code'] ?? ('Lot #' . (int)($lr['qr_generation_id'] ?? 0))),
                    'location_name' => (string)($lr['location_name'] ?? ''),
                    'stock_state' => (string)($lr['stock_state'] ?? 'AVAILABLE'),
                    'date_label' => $dateLine ?: 'No Lot Dates',
                    'quantity' => (float)($lr['quantity'] ?? 0),
                ];
            }
        } catch (Throwable $e) {}

        $hasStage = static function(array $tl, string $stage): bool {
            foreach ($tl as $s) {
                if (($s['stage'] ?? '') === $stage) return true;
            }
            return false;
        };

        $qrBatches = [];
        try {
            $qrBatches = Database::fetchAll(
                "SELECT qrg.id, qrg.batch_code, qrg.qr_source, qrg.quantity, qrg.mrp, qrg.selling_price,
                        qrg.purchased_date, qrg.expiry_date, qrg.stock_added, qrg.stock_added_at, qrg.created_at,
                        c.name AS concern_name, u.full_name AS creator_name
                 FROM qr_generations qrg
                 LEFT JOIN concerns c ON c.id = qrg.concern_id
                 LEFT JOIN users u ON u.id = qrg.created_by
                 WHERE qrg.variant_id = ? OR qrg.source_variant_id = ?
                 ORDER BY qrg.id ASC
                 LIMIT 20",
                [$variantId, $variantId]
            );
            if (!empty($qrBatches)) {
                $details['QR Batches Generated'] = count($qrBatches) . ' batch(es)';
                $latestBatch = end($qrBatches);
                if (empty($details['Purchased Date']) && !empty($latestBatch['purchased_date'])) {
                    $details['Purchased Date'] = function_exists('formatAlphaNumMonthYear')
                        ? (formatAlphaNumMonthYear($latestBatch['purchased_date']) ?: '')
                        : (function_exists('formatMonthYear') ? (formatMonthYear($latestBatch['purchased_date']) ?: '') : date('m/Y', strtotime($latestBatch['purchased_date'])));
                }
                if (empty($details['Expiry Date']) && !empty($latestBatch['expiry_date'])) {
                    $details['Expiry Date'] = function_exists('formatMonthYear') ? (formatMonthYear($latestBatch['expiry_date']) ?: '') : date('m/Y', strtotime($latestBatch['expiry_date']));
                }
                if (!$hasStage($timeline, 'QR_GENERATION')) {
                    foreach ($qrBatches as $qb) {
                        $timeline[] = [
                            'stage' => 'QR_GENERATION',
                            'title' => 'QR Batch Generated (' . $qb['batch_code'] . ')',
                            'timestamp' => $qb['created_at'],
                            'badge' => 'GENERATED',
                            'badge_color' => 'primary',
                            'icon' => 'bi-qr-code-scan',
                            'location' => ($qb['concern_name'] ?: 'Warehouse') . ' Tagging Section',
                            'description' => "Generated {$qb['quantity']} QR labels (Batch {$qb['batch_code']})" . ($qb['creator_name'] ? " by {$qb['creator_name']}" : '') . '.',
                        ];
                        if (!empty($qb['stock_added'])) {
                            $timeline[] = [
                                'stage' => 'STOCK_ADDED',
                                'title' => 'Added to Active Stock (' . $qb['batch_code'] . ')',
                                'timestamp' => $qb['stock_added_at'] ?: $qb['created_at'],
                                'badge' => 'IN_STOCK',
                                'badge_color' => 'success',
                                'icon' => 'bi-boxes',
                                'location' => ($qb['concern_name'] ?: 'Warehouse') . ' Inventory',
                                'description' => "Added {$qb['quantity']} pcs from {$qb['batch_code']} into live stock.",
                            ];
                        }
                    }
                }
            }
        } catch (Throwable $e) {}

        // Supplier / Mapping Invoices linked to this variant
        try {
            $mapRows = Database::fetchAll(
                "SELECT mi.id, mi.quantity, mi.unit_price, mi.purchased_date, mi.expiry_date, mi.created_at,
                        mb.invoice_number, mb.invoice_date,
                        COALESCE(s.company, s.name) AS supplier_name,
                        pp.purchase_number
                 FROM third_party_mapping_items mi
                 JOIN third_party_mapping_bills mb ON mb.id = mi.mapping_bill_id
                 LEFT JOIN sellers s ON s.id = mb.seller_id
                 LEFT JOIN production_purchases pp ON pp.id = mb.purchase_id
                 WHERE mi.variant_id = ?
                 ORDER BY mi.id DESC
                 LIMIT 10",
                [$variantId]
            );
            if (!empty($mapRows)) {
                $latestMap = $mapRows[0];
                if (!empty($latestMap['supplier_name'])) {
                    $details['Supplier'] = $latestMap['supplier_name'];
                }
                if (!empty($latestMap['invoice_number']) || !empty($latestMap['purchase_number'])) {
                    $details['Purchase / Invoice #'] = trim(($latestMap['purchase_number'] ? $latestMap['purchase_number'] . ' / ' : '') . ($latestMap['invoice_number'] ?? ''), ' /');
                }
                if (empty($details['Purchase / Cost Price']) && (float)($latestMap['unit_price'] ?? 0) > 0) {
                    $details['Purchase / Cost Price'] = '₹ ' . number_format((float)$latestMap['unit_price'], 2);
                }
                $mapPurDate = $latestMap['purchased_date'] ?: ($latestMap['invoice_date'] ?? null);
                if (empty($details['Purchased Date']) && !empty($mapPurDate)) {
                    $details['Purchased Date'] = function_exists('formatAlphaNumMonthYear')
                        ? (formatAlphaNumMonthYear($mapPurDate) ?: '')
                        : (function_exists('formatMonthYear') ? (formatMonthYear($mapPurDate) ?: '') : date('m/Y', strtotime($mapPurDate)));
                }
                if (empty($details['Expiry Date']) && !empty($latestMap['expiry_date'])) {
                    $details['Expiry Date'] = function_exists('formatMonthYear') ? (formatMonthYear($latestMap['expiry_date']) ?: '') : date('m/Y', strtotime($latestMap['expiry_date']));
                }
                if (!$hasStage($timeline, 'MATERIAL_PURCHASE')) {
                    foreach ($mapRows as $mr) {
                        $suppLabel = $mr['supplier_name'] ?: 'Supplier';
                        $invLabel = $mr['invoice_number'] ?: ($mr['purchase_number'] ?: 'Draft');
                        $qtyTxt = rtrim(rtrim(number_format((float)$mr['quantity'], 2), '0'), '.');
                        $timeline[] = [
                            'stage' => 'MATERIAL_PURCHASE',
                            'title' => 'Purchased / Mapped (' . $invLabel . ')',
                            'timestamp' => $mr['invoice_date'] ?: $mr['created_at'],
                            'badge' => 'PURCHASED',
                            'badge_color' => 'success',
                            'icon' => 'bi-truck',
                            'location' => 'Procurement / Purchase Mapping',
                            'description' => "{$qtyTxt} pcs received from {$suppLabel} (Invoice: {$invLabel}).",
                        ];
                    }
                }
            }
        } catch (Throwable $e) {}

        // Stock Movement Transactions Ledger
        try {
            $txnRows = Database::fetchAll(
                "SELECT st.transaction_type, st.stock_state, st.quantity, st.balance_after,
                        st.reference_type, st.reference_id, st.notes, st.created_at, st.location_type,
                        COALESCE(w.name, sh.name, pu.name, st.location_type) AS location_name,
                        u.full_name AS actor_name
                 FROM stock_transactions st
                 LEFT JOIN warehouses w ON st.location_type = 'WAREHOUSE' AND w.id = st.location_id
                 LEFT JOIN shops sh ON st.location_type = 'SHOP' AND sh.id = st.location_id
                 LEFT JOIN production_units pu ON st.location_type = 'PRODUCTION_UNIT' AND pu.id = st.location_id
                 LEFT JOIN users u ON u.id = COALESCE(st.user_id, st.created_by)
                 WHERE st.variant_id = ?
                 ORDER BY st.id DESC
                 LIMIT 12",
                [$variantId]
            );
            foreach ($txnRows as $tx) {
                $tType = strtoupper((string)($tx['transaction_type'] ?? 'MOVEMENT'));
                $qtyVal = (float)($tx['quantity'] ?? 0);
                $balAfter = (float)($tx['balance_after'] ?? 0);
                $badgeColor = match (true) {
                    str_contains($tType, 'INWARD') || str_contains($tType, 'RETURN') => 'success',
                    str_contains($tType, 'SALE') || str_contains($tType, 'OUTWARD') => 'dark',
                    str_contains($tType, 'DAMAGE') => 'danger',
                    default => 'info',
                };
                $icon = match (true) {
                    str_contains($tType, 'SALE') => 'bi-receipt',
                    str_contains($tType, 'DAMAGE') => 'bi-exclamation-triangle',
                    str_contains($tType, 'RETURN') => 'bi-arrow-return-left',
                    str_contains($tType, 'OUTWARD') || str_contains($tType, 'ALLOC') => 'bi-truck',
                    default => 'bi-arrow-left-right',
                };
                $qtySign = ($qtyVal > 0 && !str_contains($tType, 'SALE') && !str_contains($tType, 'OUTWARD')) ? '+' : '';
                $timeline[] = [
                    'stage' => 'STOCK_TXN_' . $tType,
                    'title' => ucwords(strtolower(str_replace('_', ' ', $tType))) . ' (' . $qtySign . rtrim(rtrim(number_format($qtyVal, 2), '0'), '.') . ' pcs)',
                    'timestamp' => $tx['created_at'],
                    'badge' => $tType,
                    'badge_color' => $badgeColor,
                    'icon' => $icon,
                    'location' => (string)($tx['location_name'] ?: $tx['location_type']),
                    'description' => trim(
                        ($tx['notes'] ? $tx['notes'] . ' · ' : '')
                        . 'Balance after: ' . rtrim(rtrim(number_format($balAfter, 2), '0'), '.') . ' pcs'
                        . ($tx['actor_name'] ? ' by ' . $tx['actor_name'] : '')
                    ),
                ];
            }
        } catch (Throwable $e) {}

        // Ensure clean non-PENDING HSN Code & HSN / GST across every variant path
        $resolvedHsn = self::resolveVariantCleanHsn(
            $variantId,
            $details['HSN Code'] ?? '',
            $variantRow['hsn_code'] ?? '',
            $variantRow['prod_hsn_code'] ?? ''
        );
        if ($resolvedHsn['hsn_code'] !== '') {
            $details['HSN Code'] = $resolvedHsn['hsn_code'];
            $gstRateClean = $resolvedHsn['gst_rate'] > 0
                ? $resolvedHsn['gst_rate']
                : (float)($variantRow['gst_rate'] ?? ($variantRow['prod_gst_rate'] ?? 0));
            if (
                empty($details['HSN / GST'])
                || stripos((string)$details['HSN / GST'], 'PENDING') !== false
                || stripos((string)$details['HSN / GST'], 'N/A') !== false
                || stripos((string)$details['HSN / GST'], 'Not Set') !== false
            ) {
                $details['HSN / GST'] = $resolvedHsn['hsn_code'] . ' (' . rtrim(rtrim(number_format($gstRateClean, 2), '0'), '.') . '%)';
            }
        }

        // POS Sales / Billing Aggregate & Full Customer Purchase Log
        $totalSoldQty = 0;
        $lastBillNo = '';
        $customerSales = self::fetchCustomerSalesLog($variantId);
        try {
            $salesAgg = Database::fetchOne(
                "SELECT COALESCE(SUM(pbi.quantity), 0) AS total_sold_qty,
                        COALESCE(SUM(pbi.total_amount), 0) AS total_sales_amount,
                        COUNT(DISTINCT pb.id) AS invoice_count
                 FROM production_bill_items pbi
                 JOIN production_bills pb ON pb.id = pbi.bill_id
                 WHERE pbi.variant_id = ?",
                [$variantId]
            );
            $totalSoldQty = (int)($salesAgg['total_sold_qty'] ?? 0);
            $details['Total Sold'] = $totalSoldQty . ' pcs' . ($totalSoldQty > 0 ? ' (₹ ' . number_format((float)($salesAgg['total_sales_amount'] ?? 0), 2) . ')' : '');
            if (!empty($customerSales)) {
                $lastSale = $customerSales[0];
                $lastBillNo = (string)$lastSale['bill_number'];
                $custLabel = $lastSale['customer_name'] ?: ($lastSale['company_name'] ?: 'Customer');
                $details['Last Sold Invoice'] = '#' . $lastBillNo . ' — ' . $custLabel . ' (' . $lastSale['bill_date_display'] . ')';
                if (!$hasStage($timeline, 'BILLED')) {
                    foreach (array_slice($customerSales, 0, 5) as $saleRow) {
                        $buyerName = $saleRow['customer_name'] ?: ($saleRow['company_name'] ?: 'Customer');
                        $timeline[] = [
                            'stage' => 'BILLED',
                            'title' => 'Sold to ' . $buyerName . ' (#' . $saleRow['bill_number'] . ')',
                            'timestamp' => $saleRow['created_at'] ?: $saleRow['bill_date'],
                            'badge' => 'Sold · ' . (int)$saleRow['quantity'] . ' pcs',
                            'badge_color' => 'dark',
                            'icon' => 'bi-receipt',
                            'location' => ($saleRow['concern_name'] ?: 'POS Billing') . ' → ' . $buyerName,
                            'description' => 'Qty: ' . (int)$saleRow['quantity'] . ' pcs @ ₹' . number_format((float)$saleRow['unit_price'], 2)
                                . ' (Total ₹' . number_format((float)$saleRow['total_amount'], 2) . ', ' . ($saleRow['payment_method'] ?: 'CASH') . ' / ' . ($saleRow['payment_status'] ?: 'PAID') . ').'
                                . (!empty($saleRow['tag_codes']) ? ' Tags: ' . $saleRow['tag_codes'] : ''),
                        ];
                    }
                }
            }
        } catch (Throwable $e) {}

        // Recent Price Revision logs if any
        try {
            $pLog = Database::fetchOne(
                "SELECT ppl.*, u.full_name AS editor_name
                 FROM product_price_logs ppl
                 LEFT JOIN users u ON u.id = ppl.changed_by
                 WHERE ppl.variant_id = ?
                 ORDER BY ppl.id DESC LIMIT 1",
                [$variantId]
            );
            if ($pLog && !$hasStage($timeline, 'PRICE_REVISION')) {
                $timeline[] = [
                    'stage' => 'PRICE_REVISION',
                    'title' => 'Price Updated: ₹' . number_format((float)$pLog['old_selling_price'], 2) . ' → ₹' . number_format((float)$pLog['new_selling_price'], 2),
                    'timestamp' => $pLog['created_at'],
                    'badge' => 'PRICE_REVISED',
                    'badge_color' => 'warning',
                    'icon' => 'bi-tag-fill',
                    'location' => 'Catalog Pricing',
                    'description' => (!empty($pLog['change_reason']) ? $pLog['change_reason'] : 'Variant pricing updated') . ($pLog['editor_name'] ? ' by ' . $pLog['editor_name'] : ''),
                ];
            }
        } catch (Throwable $e) {}

        // Variant creation milestone if timeline is still empty
        if (empty($timeline) && !empty($variantRow['created_at'])) {
            $timeline[] = [
                'stage' => 'VARIANT_CREATED',
                'title' => 'Variant Registered in Catalog',
                'timestamp' => $variantRow['created_at'],
                'badge' => 'REGISTERED',
                'badge_color' => 'info',
                'icon' => 'bi-tag',
                'location' => 'Catalog Master',
                'description' => 'Variant ' . ($variantRow['variant_code'] ?? '') . ' registered for ' . ($variantRow['product_name'] ?? 'Product') . '.',
            ];
        }

        if ($allowStatusOverride) {
            if ($totalAvailable > 0) {
                $primaryLoc = $availLocs[0]['location_name'] ?? 'Active Inventory';
                $currentStatus = 'IN_STOCK';
                $statusColor = 'success';
                $currentLocation = $primaryLoc . ' — ' . rtrim(rtrim(number_format($totalAvailable, 2), '0'), '.') . ' pcs available'
                    . (count($availLocs) > 1 ? ' (across ' . count($availLocs) . ' locations)' : '');
            } elseif ($totalDamaged > 0) {
                $currentStatus = 'DAMAGED';
                $statusColor = 'danger';
                $currentLocation = 'Damage Quarantine (' . rtrim(rtrim(number_format($totalDamaged, 2), '0'), '.') . ' pcs)';
            } elseif ($totalSoldQty > 0) {
                $currentStatus = 'SOLD_OUT';
                $statusColor = 'dark';
                $currentLocation = 'Out of Stock — All Sold (' . $totalSoldQty . ' pcs billed' . ($lastBillNo ? ', Last #' . $lastBillNo : '') . ')';
            } elseif (!empty($qrBatches)) {
                $lastB = end($qrBatches);
                $currentStatus = !empty($lastB['stock_added']) ? 'IN_STOCK' : 'GENERATED';
                $statusColor = !empty($lastB['stock_added']) ? 'success' : 'primary';
                $currentLocation = ($lastB['concern_name'] ?: 'Warehouse') . (!empty($lastB['stock_added']) ? ' Inventory Store' : ' Tagging Section (Pending Stock Addition)');
            } else {
                $currentStatus = !empty($variantRow['is_active']) ? 'ACTIVE_VARIANT' : 'INACTIVE';
                $statusColor = !empty($variantRow['is_active']) ? 'info' : 'secondary';
                $currentLocation = 'Catalog Master (No Stock Added Yet)';
            }
        }

        $mrpNum = (float)($variantRow['mrp'] ?? 0);
        $spNum = (float)($variantRow['selling_price'] ?? 0);
        $summary = [
            'available_stock' => rtrim(rtrim(number_format($totalAvailable, 2), '0'), '.') . ' pcs',
            'mrp' => $mrpNum > 0 ? ('₹' . number_format($mrpNum, 0)) : ($details['MRP'] ?? '—'),
            'selling_price' => $spNum > 0 ? ('₹' . number_format($spNum, 0)) : ($details['Selling Price'] ?? '—'),
            'total_sold' => $totalSoldQty . ' pcs',
        ];

        return [
            'stock_locations' => $stockLocations,
            'lots' => $lots,
            'summary' => $summary,
            'customer_sales' => $customerSales,
        ];
    }

    /**
     * Resolve first valid non-placeholder HSN code and GST rate for a product variant.
     */
    private static function resolveVariantCleanHsn(int $variantId, ?string ...$inlineCandidates): array {
        $clean = function (?string ...$vals): string {
            if (function_exists('cleanHsnCode')) {
                return cleanHsnCode(...$vals);
            }
            foreach ($vals as $v) {
                $s = strtoupper(trim((string)($v ?? '')));
                if ($s !== '' && !in_array($s, ['PENDING', 'N/A', 'NA', 'NONE', '-', 'NULL'], true)) {
                    return $s;
                }
            }
            return '';
        };

        $hsn = $clean(...$inlineCandidates);
        $gst = 0.0;
        if ($variantId <= 0) {
            return ['hsn_code' => $hsn, 'gst_rate' => $gst];
        }

        try {
            $pvRow = Database::fetchOne(
                "SELECT pv.product_id, pv.hsn_code, pv.gst_rate, p.hsn_code AS prod_hsn_code, p.gst_percentage AS prod_gst_rate
                 FROM product_variants pv
                 LEFT JOIN products p ON p.id = pv.product_id
                 WHERE pv.id = ? LIMIT 1",
                [$variantId]
            );
            if ($pvRow) {
                $gst = (float)(($pvRow['gst_rate'] ?? 0) > 0 ? $pvRow['gst_rate'] : ($pvRow['prod_gst_rate'] ?? 0));
                if ($hsn === '') {
                    $hsn = $clean($pvRow['hsn_code'] ?? '', $pvRow['prod_hsn_code'] ?? '');
                }
                if ($hsn === '') {
                    $tpmi = Database::fetchOne(
                        "SELECT hsn_code, gst_rate
                         FROM third_party_mapping_items
                         WHERE (variant_id = ? OR product_id = ?)
                           AND hsn_code IS NOT NULL AND TRIM(hsn_code) <> ''
                           AND UPPER(TRIM(hsn_code)) NOT IN ('PENDING','N/A','NA','NONE','-','NULL')
                         ORDER BY CASE WHEN variant_id = ? THEN 0 ELSE 1 END, id DESC
                         LIMIT 1",
                        [$variantId, (int)($pvRow['product_id'] ?? 0), $variantId]
                    );
                    if ($tpmi) {
                        $hsn = $clean($tpmi['hsn_code'] ?? '');
                        if ($gst <= 0 && (float)($tpmi['gst_rate'] ?? 0) > 0) {
                            $gst = (float)$tpmi['gst_rate'];
                        }
                    }
                }
                if ($hsn === '') {
                    $pbi = Database::fetchOne(
                        "SELECT hsn_code, gst_percentage
                         FROM production_bill_items
                         WHERE variant_id = ?
                           AND hsn_code IS NOT NULL AND TRIM(hsn_code) <> ''
                           AND UPPER(TRIM(hsn_code)) NOT IN ('PENDING','N/A','NA','NONE','-','NULL')
                         ORDER BY id DESC LIMIT 1",
                        [$variantId]
                    );
                    if ($pbi) {
                        $hsn = $clean($pbi['hsn_code'] ?? '');
                        if ($gst <= 0 && (float)($pbi['gst_percentage'] ?? 0) > 0) {
                            $gst = (float)$pbi['gst_percentage'];
                        }
                    }
                }
            }
        } catch (Throwable $e) {}

        return ['hsn_code' => $hsn, 'gst_rate' => $gst];
    }

    /**
     * Fetch full customer billing / sales log by variant, tag code, or bill id.
     */
    private static function fetchCustomerSalesLog(?int $variantId, ?string $tagCode = null, ?int $billId = null): array {
        $rows = [];
        try {
            $sql = "SELECT pbi.id AS bill_item_id, pbi.bill_id, pbi.product_name, pbi.hsn_code,
                           pbi.quantity, pbi.unit_price, pbi.discount_amount, pbi.tax_amount, pbi.total_amount,
                           pb.bill_number, pb.bill_date, pb.created_at,
                           pb.customer_name, pb.company_name, pb.customer_phone, pb.customer_gstin,
                           pb.payment_method, pb.payment_status, pb.is_direct_bill,
                           c.name AS concern_name,
                           u.full_name AS sold_by_name,
                           GROUP_CONCAT(DISTINCT pbit.tag_code ORDER BY pbit.tag_code SEPARATOR ', ') AS tag_codes
                    FROM production_bill_items pbi
                    JOIN production_bills pb ON pb.id = pbi.bill_id
                    LEFT JOIN production_bill_item_tags pbit ON pbit.bill_item_id = pbi.id
                    LEFT JOIN concerns c ON c.id = pb.concern_id
                    LEFT JOIN users u ON u.id = COALESCE(pb.staff_id, pb.created_by)";
            $params = [];
            if ($billId !== null && $billId > 0) {
                $sql .= " WHERE pb.id = ?";
                $params[] = $billId;
            } elseif ($variantId !== null && $variantId > 0) {
                $sql .= " WHERE pbi.variant_id = ?";
                $params[] = $variantId;
            } elseif ($tagCode !== null && trim($tagCode) !== '') {
                $sql .= " JOIN production_bill_item_tags pbit_f ON pbit_f.bill_item_id = pbi.id
                          WHERE UPPER(TRIM(pbit_f.tag_code)) = ?";
                $params[] = strtoupper(trim($tagCode));
            } else {
                return [];
            }

            $sql .= " GROUP BY pbi.id
                      ORDER BY COALESCE(pb.bill_date, DATE(pb.created_at)) DESC, pb.id DESC, pbi.id DESC
                      LIMIT 100";

            $fetched = Database::fetchAll($sql, $params) ?: [];
            foreach ($fetched as $r) {
                $rawDate = $r['bill_date'] ?: $r['created_at'];
                $rows[] = [
                    'bill_id' => (int)$r['bill_id'],
                    'bill_number' => (string)$r['bill_number'],
                    'bill_date' => $rawDate ? date('Y-m-d', strtotime((string)$rawDate)) : '',
                    'bill_date_display' => $rawDate ? date('d M Y', strtotime((string)$rawDate)) : '—',
                    'created_at' => (string)($r['created_at'] ?? ''),
                    'customer_name' => (string)($r['customer_name'] ?: ($r['company_name'] ?: 'Walk-in Customer')),
                    'company_name' => (string)($r['company_name'] ?? ''),
                    'customer_phone' => (string)($r['customer_phone'] ?? ''),
                    'customer_gstin' => (string)($r['customer_gstin'] ?? ''),
                    'product_name' => (string)($r['product_name'] ?? ''),
                    'hsn_code' => function_exists('cleanHsnCode') ? cleanHsnCode($r['hsn_code'] ?? '') : trim((string)($r['hsn_code'] ?? '')),
                    'quantity' => (int)$r['quantity'],
                    'unit_price' => (float)$r['unit_price'],
                    'discount_amount' => (float)$r['discount_amount'],
                    'tax_amount' => (float)$r['tax_amount'],
                    'total_amount' => (float)$r['total_amount'],
                    'payment_method' => (string)($r['payment_method'] ?: 'CASH'),
                    'payment_status' => (string)($r['payment_status'] ?: 'PAID'),
                    'bill_type' => !empty($r['is_direct_bill']) ? 'Direct Sale' : 'Production Sale',
                    'concern_name' => (string)($r['concern_name'] ?? ''),
                    'sold_by_name' => (string)($r['sold_by_name'] ?? ''),
                    'tag_codes' => (string)($r['tag_codes'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
            error_log("QrFinderService::fetchCustomerSalesLog error: " . $e->getMessage());
        }
        return $rows;
    }
}
