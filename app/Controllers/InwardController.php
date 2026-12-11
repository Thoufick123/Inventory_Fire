<?php
/**
 * Inward Controller
 * Goods Receipt Notes (GRN), Production Inward Verification, and Warehouse Cross-Check Workstation
 */

require_once BASE_PATH . '/app/Services/WarehouseService.php';
require_once BASE_PATH . '/app/Services/StockService.php';
require_once BASE_PATH . '/app/Services/AuditService.php';
require_once BASE_PATH . '/app/Models/ProductionBatch.php';
require_once BASE_PATH . '/app/Models/ProductionOutward.php';
require_once BASE_PATH . '/app/Models/ProductionUnit.php';
require_once BASE_PATH . '/app/Models/Warehouse.php';
require_once BASE_PATH . '/app/Models/WarehouseDamage.php';
require_once BASE_PATH . '/app/Models/ProductVariant.php';

class InwardController {

    // =========================================================================
    // 1. PRODUCTION INWARD LEDGER / DISPATCHES LIST (Screen 1)
    // =========================================================================

    public function index(): void {
        if (!hasPermission('inward', 'view')) {
            Session::flash('error', 'Access denied: You do not have permission to view inward shipments.');
            Response::redirect(url('production/dashboard'));
            return;
        }

        $scopedWarehouseId = function_exists('currentWarehouseId') ? currentWarehouseId() : null;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();

        // If the user's scoped warehouse does not belong to the active concern, do not force it
        if ($scopedWarehouseId && $cid) {
            $whRow = Database::fetchOne("SELECT concern_id FROM warehouses WHERE id = ?", [$scopedWarehouseId]);
            if ($whRow && !empty($whRow['concern_id']) && (int)$whRow['concern_id'] !== $cid) {
                $scopedWarehouseId = null;
            }
        }

        $warehouseId = $scopedWarehouseId ? (string)$scopedWarehouseId : ($_GET['warehouse_id'] ?? '');
        $unitId = trim($_GET['production_unit_id'] ?? $_GET['unit_id'] ?? '');
        $status = $_GET['status'] ?? '';
        $search = trim($_GET['search'] ?? '');

        $sql = "SELECT pb.*, 
                       pp.program_number, pp.target_date, pp.name as program_name, pp.production_unit_id as program_unit_id,
                       p.name as product_name, p.code as product_code,
                       w.name as warehouse_name, w.code as warehouse_code,
                       po.outward_number, po.dispatch_date, po.vehicle_number, po.driver_name, po.notes as outward_notes,
                       po.production_unit_id as outward_unit_id,
                       COALESCE(pu_out.name, pu_prog.name, 'Main Production Facility') as production_unit_name,
                       COALESCE(pu_out.code, pu_prog.code, 'PU1') as production_unit_code,
                       COALESCE(pu_out.manager_name, pu_prog.manager_name, '') as production_unit_manager,
                       COALESCE(pu_out.phone, pu_prog.phone, '') as production_unit_phone,
                       COALESCE(pu_out.address, pu_prog.address, '') as production_unit_address,
                       u_prep.full_name as prepared_by_name,
                       c_con.name as concern_name, c_con.code as concern_code
                FROM production_batches pb
                LEFT JOIN concerns c_con ON c_con.id = COALESCE(pb.concern_id, 1)
                LEFT JOIN production_programs pp ON pb.program_id = pp.id
                LEFT JOIN products p ON pp.product_id = p.id
                JOIN warehouses w ON pb.destination_warehouse_id = w.id
                LEFT JOIN production_outwards po ON (po.id = pb.production_outward_id OR po.production_batch_id = pb.id)
                LEFT JOIN production_units pu_prog ON pp.production_unit_id = pu_prog.id
                LEFT JOIN production_units pu_out ON po.production_unit_id = pu_out.id
                LEFT JOIN users u_prep ON pb.prepared_by = u_prep.id
                WHERE pb.status IN ('DISPATCHED', 'RECEIVED')";
        $params = [];

        // Multi-concern isolation: Allow batches whose destination warehouse belongs to this concern, OR created by this concern, OR outwarded by this concern
        if ($cid !== null) {
            $sql .= " AND (
                w.concern_id = ? 
                OR pb.destination_warehouse_id IN (SELECT id FROM warehouses WHERE concern_id = ?) 
                OR pb.concern_id = ? 
                OR po.concern_id = ?
            )";
            $params[] = $cid;
            $params[] = $cid;
            $params[] = $cid;
            $params[] = $cid;
        }

        if (!empty($warehouseId)) {
            $sql .= " AND pb.destination_warehouse_id = ?";
            $params[] = (int)$warehouseId;
        }

        if (!empty($unitId)) {
            $sql .= " AND (pp.production_unit_id = ? OR po.production_unit_id = ?)";
            $params[] = (int)$unitId;
            $params[] = (int)$unitId;
        }

        if (!empty($status)) {
            $sql .= " AND pb.status = ?";
            $params[] = $status;
        }

        if (!empty($search)) {
            $sql .= " AND (
                pb.batch_number LIKE ? 
                OR pp.program_number LIKE ? 
                OR po.outward_number LIKE ? 
                OR p.name LIKE ? 
                OR po.vehicle_number LIKE ?
                OR pu_prog.name LIKE ?
                OR pu_out.name LIKE ?
                OR pu_prog.code LIKE ?
                OR pu_out.code LIKE ?
            )";
            $s = '%' . $search . '%';
            $params = array_merge($params, [$s, $s, $s, $s, $s, $s, $s, $s, $s]);
        }

        $sql .= " ORDER BY pb.id DESC";
        $batches = Database::fetchAll($sql, $params);
        $warehouses = function_exists('getScopedWarehouses') ? getScopedWarehouses() : Warehouse::getAll(['is_active' => 1]);
        $productionUnits = function_exists('getScopedProductionUnits') ? getScopedProductionUnits() : ProductionUnit::getAll(['is_active' => 1]);

        // Fetch variant items for all retrieved batches for rich batch-wise card cards UI
        $batchIds = array_column($batches, 'id');
        $batchItemsMap = [];
        if (!empty($batchIds)) {
            $placeholders = implode(',', array_fill(0, count($batchIds), '?'));
            $itemsSql = "SELECT pbi.*, pv.variant_code, pv.qr_code, pv.size_id, pv.color_id, pv.selling_price,
                                s.name as size_name, c.name as color_name, c.hex_code as color_hex,
                                p.name as product_name, p.image_url as product_image, cat.name as category_name
                         FROM production_batch_items pbi
                         JOIN product_variants pv ON pbi.variant_id = pv.id
                         JOIN products p ON pv.product_id = p.id
                         LEFT JOIN categories cat ON p.category_id = cat.id
                         LEFT JOIN sizes s ON pv.size_id = s.id
                         LEFT JOIN colors c ON pv.color_id = c.id
                         WHERE pbi.production_batch_id IN ($placeholders)
                         ORDER BY pbi.id ASC";
            $rawItems = Database::fetchAll($itemsSql, $batchIds);
            foreach ($rawItems as $row) {
                $batchItemsMap[$row['production_batch_id']][] = $row;
            }
        }

        $pendingBatchesCount = 0;
        $totalPendingMissingQty = 0;
        $receivedBatchesCount = 0;
        $totalReceivedQty = 0;

        foreach ($batches as &$b) {
            $b['items'] = $batchItemsMap[$b['id']] ?? [];
            $b['total_variants'] = count($b['items']);

            $batchExpected = (int)($b['total_qty'] ?? $b['quantity'] ?? 0);
            $itemsExpected = 0;
            $itemsReceived = 0;
            $itemsDamaged = 0;
            $itemsMissing = 0;

            foreach ($b['items'] as &$item) {
                $iExp = (int)($item['quantity'] ?? 0);
                $iRec = (int)($item['received_qty'] ?? 0);
                $iDmg = (int)($item['damaged_qty'] ?? 0);
                $iMis = isset($item['missing_qty']) ? (int)$item['missing_qty'] : max(0, $iExp - ($iRec + $iDmg));

                if ($b['status'] === 'RECEIVED' && $iRec === 0 && $iDmg === 0 && $iMis === 0) {
                    $iRec = $iExp;
                    $iMis = 0;
                    $item['received_qty'] = $iRec;
                    $item['missing_qty'] = 0;
                }

                $itemsExpected += $iExp;
                $itemsReceived += $iRec;
                $itemsDamaged += $iDmg;
                $itemsMissing += $iMis;
            }
            unset($item);

            if ($itemsExpected > 0) {
                $batchExpected = $itemsExpected;
                $b['total_qty'] = $itemsExpected;
            }

            if ($b['status'] === 'RECEIVED') {
                $b['received_qty'] = isset($b['received_qty']) && (int)$b['received_qty'] > 0 ? (int)$b['received_qty'] : $itemsReceived;
                $b['damaged_qty'] = isset($b['damaged_qty']) ? (int)$b['damaged_qty'] : $itemsDamaged;
                $b['missing_qty'] = isset($b['missing_qty']) ? (int)$b['missing_qty'] : max(0, $batchExpected - ($b['received_qty'] + $b['damaged_qty']));

                $receivedBatchesCount++;
                $totalReceivedQty += $b['received_qty'];
                if ($b['missing_qty'] > 0) {
                    $totalPendingMissingQty += $b['missing_qty'];
                }
            } else {
                $b['received_qty'] = $itemsReceived;
                $b['damaged_qty'] = $itemsDamaged;
                $b['missing_qty'] = max(0, $batchExpected - ($itemsReceived + $itemsDamaged));
                $pendingBatchesCount++;
                $totalPendingMissingQty += $b['missing_qty'];
            }
        }
        unset($b);

        $incomingCuttingOutwards = [];
        $incomingDamageOutwards = [];
        $incomingAssetOutwards = [];
        $pendingCuttingOutwardsCount = 0;
        $pendingDamageOutwardsCount = 0;
        $pendingAssetOutwardsCount = 0;

        try {
            $coWhere = $cid !== null ? "WHERE co.destination_concern_id = ?" : "WHERE 1=1";
            $coParams = $cid !== null ? [(int)$cid] : [];
            $incomingCuttingOutwards = Database::fetchAll(
                "SELECT co.*,
                        COALESCE(c_src.name, 'Main Concern') AS source_concern_name,
                        COALESCE(c_src.code, '') AS source_concern_code,
                        c_dest.name AS destination_concern_name,
                        u_rec.full_name AS inwarded_by_name
                 FROM cutting_outwards co
                 LEFT JOIN concerns c_src ON c_src.id = COALESCE(co.concern_id, 1)
                 LEFT JOIN concerns c_dest ON c_dest.id = co.destination_concern_id
                 LEFT JOIN users u_rec ON u_rec.id = co.inwarded_by
                 {$coWhere}
                 ORDER BY (co.inward_status = 'PENDING') DESC, co.id DESC",
                $coParams
            );
            if (!empty($incomingCuttingOutwards)) {
                $coIds = array_column($incomingCuttingOutwards, 'id');
                $ph = implode(',', array_fill(0, count($coIds), '?'));
                $coItems = Database::fetchAll(
                    "SELECT * FROM cutting_outward_items WHERE cutting_outward_id IN ($ph) ORDER BY id ASC",
                    $coIds
                );
                $coItemMap = [];
                foreach ($coItems as $ci) {
                    $coItemMap[(int)$ci['cutting_outward_id']][] = $ci;
                }
                foreach ($incomingCuttingOutwards as &$coRow) {
                    $coRow['items'] = $coItemMap[(int)$coRow['id']] ?? [];
                    if (($coRow['inward_status'] ?? 'PENDING') === 'PENDING') {
                        $pendingCuttingOutwardsCount++;
                    }
                }
                unset($coRow);
            }
        } catch (\Throwable $e) {
            error_log('InwardController incomingCuttingOutwards error: ' . $e->getMessage());
        }

        try {
            Database::ensureColumn('damage_outwards', 'photo_url', 'VARCHAR(500) DEFAULT NULL');
            $doWhere = $cid !== null ? "WHERE do.destination_concern_id = ?" : "WHERE 1=1";
            $doParams = $cid !== null ? [(int)$cid] : [];
            $incomingDamageOutwards = Database::fetchAll(
                "SELECT do.*,
                        COALESCE(c_src.name, 'Main Concern') AS source_concern_name,
                        COALESCE(c_src.code, '') AS source_concern_code,
                        c_dest.name AS destination_concern_name,
                        u_rec.full_name AS inwarded_by_name
                 FROM damage_outwards do
                 LEFT JOIN concerns c_src ON c_src.id = COALESCE(do.concern_id, 1)
                 LEFT JOIN concerns c_dest ON c_dest.id = do.destination_concern_id
                 LEFT JOIN users u_rec ON u_rec.id = do.inwarded_by
                 {$doWhere}
                 ORDER BY (do.inward_status = 'PENDING') DESC, do.id DESC",
                $doParams
            );
            if (!empty($incomingDamageOutwards)) {
                $doIds = array_column($incomingDamageOutwards, 'id');
                $ph = implode(',', array_fill(0, count($doIds), '?'));
                $doItems = Database::fetchAll(
                    "SELECT doi.*, rd.photo_url AS item_photo_url
                     FROM damage_outward_items doi
                     LEFT JOIN roll_damages rd ON rd.id = doi.roll_damage_id
                     WHERE doi.damage_outward_id IN ($ph)
                     ORDER BY doi.id ASC",
                    $doIds
                );
                $doItemMap = [];
                foreach ($doItems as $di) {
                    $doItemMap[(int)$di['damage_outward_id']][] = $di;
                }
                foreach ($incomingDamageOutwards as &$doRow) {
                    $itemsList = $doItemMap[(int)$doRow['id']] ?? [];
                    $doRow['items'] = $itemsList;
                    $itemPhotos = [];
                    $summaryParts = [];
                    foreach ($itemsList as $it) {
                        $qtyLabel = ((int)($it['damaged_quantity'] ?? 0) > 0)
                            ? ((int)$it['damaged_quantity'] . ' pcs')
                            : (number_format((float)($it['damaged_weight'] ?? 0), 2) . ' kg');
                        $summaryParts[] = trim((string)($it['damage_number'] ?? '')) . ' • ' . trim((string)($it['product_name'] ?? '')) . ' (' . $qtyLabel . ')';
                        $itPhoto = trim((string)($it['item_photo_url'] ?? ''));
                        if ($itPhoto !== '') {
                            $itemPhotos[] = [
                                'damage_number' => (string)($it['damage_number'] ?? ''),
                                'product_name'  => (string)($it['product_name'] ?? ''),
                                'photo_url'     => $itPhoto,
                            ];
                        }
                    }
                    $doRow['item_photos'] = $itemPhotos;
                    $doRow['items_summary'] = !empty($summaryParts) ? implode(', ', $summaryParts) : '';
                    if (($doRow['inward_status'] ?? 'PENDING') === 'PENDING') {
                        $pendingDamageOutwardsCount++;
                    }
                }
                unset($doRow);
            }
        } catch (\Throwable $e) {
            error_log('InwardController incomingDamageOutwards error: ' . $e->getMessage());
        }

        try {
            if (!class_exists('Asset') && file_exists(BASE_PATH . '/app/Models/Asset.php')) {
                require_once BASE_PATH . '/app/Models/Asset.php';
            }
            if (class_exists('Asset')) {
                Asset::ensureTransferSchema();
            }
            $aoWhere = $cid !== null ? "WHERE ao.destination_concern_id = ?" : "WHERE 1=1";
            $aoParams = $cid !== null ? [(int)$cid] : [];
            $incomingAssetOutwards = Database::fetchAll(
                "SELECT ao.*,
                        COALESCE(c_src.name, 'Main Concern') AS source_concern_name,
                        COALESCE(c_src.code, '') AS source_concern_code,
                        c_dest.name AS destination_concern_name,
                        u_rec.full_name AS inwarded_by_name
                 FROM asset_outwards ao
                 LEFT JOIN concerns c_src ON c_src.id = COALESCE(ao.concern_id, 1)
                 LEFT JOIN concerns c_dest ON c_dest.id = ao.destination_concern_id
                 LEFT JOIN users u_rec ON u_rec.id = ao.inwarded_by
                 {$aoWhere}
                 ORDER BY (ao.inward_status = 'PENDING') DESC, ao.id DESC",
                $aoParams
            ) ?: [];
            if (!empty($incomingAssetOutwards)) {
                $aoIds = array_column($incomingAssetOutwards, 'id');
                $ph = implode(',', array_fill(0, count($aoIds), '?'));
                $aoItems = Database::fetchAll(
                    "SELECT aoi.*, a.barcode_qr AS qr_code, a.qr_count, a.asset_labels_json
                     FROM asset_outward_items aoi
                     LEFT JOIN assets a ON a.id = aoi.asset_id
                     WHERE aoi.asset_outward_id IN ($ph)
                     ORDER BY aoi.id ASC",
                    $aoIds
                ) ?: [];
                $aoItemMap = [];
                foreach ($aoItems as $ai) {
                    $aoItemMap[(int)$ai['asset_outward_id']][] = $ai;
                }
                foreach ($incomingAssetOutwards as &$aoRow) {
                    $itemsList = $aoItemMap[(int)$aoRow['id']] ?? [];
                    $aoRow['items'] = $itemsList;
                    $summaryParts = [];
                    foreach ($itemsList as $it) {
                        $summaryParts[] = trim((string)($it['asset_code'] ?? '')) . ' • ' . trim((string)($it['asset_name'] ?? '')) . ' (₹' . number_format((float)($it['book_value'] ?? 0), 2) . ')';
                    }
                    $aoRow['items_summary'] = !empty($summaryParts) ? implode(', ', $summaryParts) : '';
                    if (($aoRow['inward_status'] ?? 'PENDING') === 'PENDING') {
                        $pendingAssetOutwardsCount++;
                    }
                }
                unset($aoRow);
            }
        } catch (\Throwable $e) {
            error_log('InwardController incomingAssetOutwards error: ' . $e->getMessage());
        }

        Response::view('allmodules.inwards.index', [
            'pageTitle'                   => 'Inward',
            'activeModule'                => 'production',
            'activeMenu'                  => 'prod-inwards',
            'batches'                     => $batches,
            'warehouses'                  => $warehouses,
            'productionUnits'             => $productionUnits,
            'warehouseId'                 => $warehouseId,
            'scopedWarehouseId'           => $scopedWarehouseId,
            'unitId'                      => $unitId,
            'status'                      => $status,
            'search'                      => $search,
            'pendingBatchesCount'         => $pendingBatchesCount,
            'totalPendingMissingQty'      => $totalPendingMissingQty,
            'receivedBatchesCount'        => $receivedBatchesCount,
            'totalReceivedQty'            => $totalReceivedQty,
            'incomingCuttingOutwards'     => $incomingCuttingOutwards,
            'incomingDamageOutwards'      => $incomingDamageOutwards,
            'incomingAssetOutwards'       => $incomingAssetOutwards,
            'pendingCuttingOutwardsCount' => $pendingCuttingOutwardsCount,
            'pendingDamageOutwardsCount'  => $pendingDamageOutwardsCount,
            'pendingAssetOutwardsCount'   => $pendingAssetOutwardsCount,
            'breadcrumb'                  => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Inward'],
            ],
        ]);
    }

    private static function ensureOutwardInwardSchema(): void {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            if (Database::fetchOne("SHOW TABLES LIKE 'damage_outwards'")) {
                Database::ensureColumn('damage_outwards', 'inward_status', "ENUM('PENDING','RECEIVED') NOT NULL DEFAULT 'PENDING'");
                Database::ensureColumn('damage_outwards', 'inwarded_by', 'INT(10) UNSIGNED DEFAULT NULL');
                Database::ensureColumn('damage_outwards', 'inwarded_at', 'DATETIME DEFAULT NULL');
            }
            if (Database::fetchOne("SHOW TABLES LIKE 'cutting_outwards'")) {
                Database::ensureColumn('cutting_outwards', 'inward_status', "ENUM('PENDING','RECEIVED') NOT NULL DEFAULT 'PENDING'");
                Database::ensureColumn('cutting_outwards', 'inwarded_by', 'INT(10) UNSIGNED DEFAULT NULL');
                Database::ensureColumn('cutting_outwards', 'inwarded_at', 'DATETIME DEFAULT NULL');
            }
            if (Database::fetchOne("SHOW TABLES LIKE 'roll_damages'")) {
                Database::ensureColumn('roll_damages', 'warehouse_damage_id', 'INT(10) UNSIGNED DEFAULT NULL');
            }
        } catch (\Throwable $e) {
            error_log('ensureOutwardInwardSchema error: ' . $e->getMessage());
        }
    }

    public function receiveCuttingOutward(string $id): void {
        self::ensureOutwardInwardSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM cutting_outwards WHERE id = ?", [$outwardId]);
        if (!$row) {
            Response::redirect('allmodules/inwards', 'error', 'Cutting outward record not found.');
            return;
        }
        if ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid) {
            Response::redirect('allmodules/inwards', 'error', 'This cutting outward is addressed to another concern.');
            return;
        }
        if (($row['inward_status'] ?? 'PENDING') === 'RECEIVED') {
            Response::redirect('allmodules/inwards', 'info', "Cutting Outward {$row['outward_number']} has already been received.");
            return;
        }

        $destConcernId = (int)$row['destination_concern_id'];
        $userId = (int)(Auth::id() ?? 0) ?: null;
        $items = Database::fetchAll("SELECT * FROM cutting_outward_items WHERE cutting_outward_id = ?", [$outwardId]);

        Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE cutting_outwards SET inward_status = 'RECEIVED', inwarded_by = ?, inwarded_at = NOW() WHERE id = ?",
                [$userId, $outwardId]
            );

            $allocatedCount = 0;
            foreach ($items as $coi) {
                $srcBatchId = (int)($coi['cutting_batch_id'] ?? 0);
                $srcBatch = $srcBatchId > 0
                    ? Database::fetchOne("SELECT * FROM cutting_batches WHERE id = ?", [$srcBatchId])
                    : null;

                $baseBatchNum = ($srcBatch['batch_number'] ?? $coi['batch_number'] ?? ('CUT-' . $outwardId)) . '-IN';
                $newBatchNum = $baseBatchNum;
                $suffix = 1;
                while (Database::fetchOne("SELECT id FROM cutting_batches WHERE batch_number = ?", [$newBatchNum])) {
                    $suffix++;
                    $newBatchNum = $baseBatchNum . '-' . $suffix;
                }

                $notePrefix = trim((string)($srcBatch['notes'] ?? ''));
                $recvNote = "Received via Cutting Outward {$row['outward_number']}";
                $fullNotes = $notePrefix !== '' ? ($notePrefix . "\n" . $recvNote) : $recvNote;

                Database::execute(
                    "INSERT INTO cutting_batches
                     (concern_id, program_id, seller_roll_id, category_id, subcategory_id, sub_subcategory_id,
                      batch_number, name, cut_qty, used_weight, wastage_weight, status, is_active, notes, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'COMPLETED', 1, ?, NOW(), NOW())",
                    [
                        $destConcernId,
                        !empty($srcBatch['program_id']) ? (int)$srcBatch['program_id'] : null,
                        !empty($srcBatch['seller_roll_id']) ? (int)$srcBatch['seller_roll_id'] : null,
                        !empty($srcBatch['category_id']) ? (int)$srcBatch['category_id'] : null,
                        !empty($srcBatch['subcategory_id']) ? (int)$srcBatch['subcategory_id'] : null,
                        !empty($srcBatch['sub_subcategory_id']) ? (int)$srcBatch['sub_subcategory_id'] : null,
                        $newBatchNum,
                        $srcBatch['name'] ?? ($coi['batch_name'] ?? $newBatchNum),
                        (int)($srcBatch['cut_qty'] ?? $coi['cut_qty'] ?? 0),
                        (float)($srcBatch['used_weight'] ?? $coi['used_weight'] ?? 0),
                        $fullNotes,
                    ]
                );
                $newBatchId = (int)Database::lastInsertId();

                if ($srcBatchId > 0 && $newBatchId > 0) {
                    $srcItems = Database::fetchAll("SELECT * FROM cutting_items WHERE cutting_batch_id = ?", [$srcBatchId]);
                    foreach ($srcItems as $ci) {
                        Database::execute(
                            "INSERT INTO cutting_items
                             (cutting_batch_id, variant_id, category_id, subcategory_id, sub_subcategory_id, catalog_hierarchy, size_name, color_name, planned_qty, cut_qty, rejected_qty, wastage_qty)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [
                                $newBatchId,
                                !empty($ci['variant_id']) ? (int)$ci['variant_id'] : null,
                                !empty($ci['category_id']) ? (int)$ci['category_id'] : null,
                                !empty($ci['subcategory_id']) ? (int)$ci['subcategory_id'] : null,
                                !empty($ci['sub_subcategory_id']) ? (int)$ci['sub_subcategory_id'] : null,
                                $ci['catalog_hierarchy'] ?? null,
                                $ci['size_name'] ?? null,
                                $ci['color_name'] ?? null,
                                (int)($ci['planned_qty'] ?? 0),
                                (int)($ci['cut_qty'] ?? 0),
                                (int)($ci['rejected_qty'] ?? 0),
                                (float)($ci['wastage_qty'] ?? 0),
                            ]
                        );
                    }
                }
                $allocatedCount++;
            }

            Database::commit();
            AuditService::log('inward', 'receive', 'cutting_outwards', $outwardId, null, [
                'outward_number' => $row['outward_number'],
                'inward_status' => 'RECEIVED',
                'allocated_cutting_batches' => $allocatedCount,
            ]);
            Response::redirect('allmodules/inwards', 'success', "Cutting Outward {$row['outward_number']} received and {$allocatedCount} cutting batch(es) added to this concern's Cutting module.");
        } catch (\Throwable $e) {
            Database::rollback();
            Response::redirect('allmodules/inwards', 'error', 'Failed to receive Cutting Outward: ' . $e->getMessage());
        }
    }

    public function receiveDamageOutward(string $id): void {
        self::ensureOutwardInwardSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM damage_outwards WHERE id = ?", [$outwardId]);
        if (!$row) {
            Response::redirect('allmodules/inwards', 'error', 'Damage outward record not found.');
            return;
        }
        if ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid) {
            Response::redirect('allmodules/inwards', 'error', 'This damage outward is addressed to another concern.');
            return;
        }
        if (($row['inward_status'] ?? 'PENDING') === 'RECEIVED') {
            Response::redirect('allmodules/inwards', 'info', "Damage Outward {$row['outward_number']} has already been received.");
            return;
        }

        $destConcernId = (int)$row['destination_concern_id'];
        $userId = (int)(Auth::id() ?? 0) ?: null;
        $items = Database::fetchAll("SELECT * FROM damage_outward_items WHERE damage_outward_id = ?", [$outwardId]);

        Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE damage_outwards SET inward_status = 'RECEIVED', inwarded_by = ?, inwarded_at = NOW() WHERE id = ?",
                [$userId, $outwardId]
            );

            $allocatedCount = 0;
            foreach ($items as $doi) {
                $srcDmgId = (int)($doi['roll_damage_id'] ?? 0);
                $srcDmg = $srcDmgId > 0
                    ? Database::fetchOne("SELECT * FROM roll_damages WHERE id = ?", [$srcDmgId])
                    : null;

                $newDamageNumber = 'DMG-IN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $srcNotes = trim((string)($srcDmg['defect_notes'] ?? ''));
                $recvNote = "Received via Damage Outward {$row['outward_number']}";
                $fullNotes = $srcNotes !== '' ? ($srcNotes . "\n" . $recvNote) : $recvNote;

                Database::execute(
                    "INSERT INTO roll_damages (
                        concern_id, damage_number, item_type, seller_id, seller_roll_id, product_id, variant_id,
                        product_name, variant_info, qr_code, damaged_quantity, damaged_weight, loss_amount,
                        damage_reason, defect_notes, photo_url, status, resolution_type, reported_by, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'LOGGED', 'NONE', ?, NOW(), NOW())",
                    [
                        $destConcernId,
                        $newDamageNumber,
                        $srcDmg['item_type'] ?? 'PRODUCT',
                        !empty($srcDmg['seller_id']) ? (int)$srcDmg['seller_id'] : null,
                        !empty($srcDmg['seller_roll_id']) ? (int)$srcDmg['seller_roll_id'] : null,
                        !empty($srcDmg['product_id']) ? (int)$srcDmg['product_id'] : null,
                        !empty($srcDmg['variant_id']) ? (int)$srcDmg['variant_id'] : null,
                        $srcDmg['product_name'] ?? ($doi['product_name'] ?? 'Damaged Item'),
                        $srcDmg['variant_info'] ?? null,
                        $srcDmg['qr_code'] ?? ($doi['qr_code'] ?? $newDamageNumber),
                        (int)($srcDmg['damaged_quantity'] ?? $doi['damaged_quantity'] ?? 0),
                        (float)($srcDmg['damaged_weight'] ?? $doi['damaged_weight'] ?? 0),
                        (float)($srcDmg['loss_amount'] ?? 0),
                        $srcDmg['damage_reason'] ?? 'Inward Damage Transfer',
                        $fullNotes,
                        !empty($srcDmg['photo_url']) ? $srcDmg['photo_url'] : ($row['photo_url'] ?? null),
                        $userId,
                    ]
                );
                $allocatedCount++;
            }

            Database::commit();
            AuditService::log('inward', 'receive', 'damage_outwards', $outwardId, null, [
                'outward_number' => $row['outward_number'],
                'inward_status' => 'RECEIVED',
                'allocated_damages' => $allocatedCount,
            ]);
            Response::redirect('allmodules/inwards', 'success', "Damage Outward {$row['outward_number']} received and {$allocatedCount} item(s) added to this concern's Damages module.");
        } catch (\Throwable $e) {
            Database::rollback();
            Response::redirect('allmodules/inwards', 'error', 'Failed to receive Damage Outward: ' . $e->getMessage());
        }
    }

    public function updateCuttingOutward(string $id): void {
        self::ensureOutwardInwardSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM cutting_outwards WHERE id = ?", [$outwardId]);
        if (!$row || ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid)) {
            Response::redirect('allmodules/inwards', 'error', 'Cutting outward record not found for this concern.');
            return;
        }
        $vehicleNumber = trim((string)($_POST['vehicle_number'] ?? ''));
        $driverName = trim((string)($_POST['driver_name'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        Database::execute(
            "UPDATE cutting_outwards SET vehicle_number = ?, driver_name = ?, notes = ? WHERE id = ?",
            [$vehicleNumber ?: null, $driverName ?: null, $notes ?: null, $outwardId]
        );
        AuditService::log('inward', 'update', 'cutting_outwards', $outwardId, $row, [
            'vehicle_number' => $vehicleNumber ?: null,
            'driver_name' => $driverName ?: null,
            'notes' => $notes ?: null,
        ]);
        Response::redirect('allmodules/inwards', 'success', "Cutting Outward {$row['outward_number']} updated.");
    }

    public function deleteCuttingOutward(string $id): void {
        self::ensureOutwardInwardSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM cutting_outwards WHERE id = ?", [$outwardId]);
        if (!$row || ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid)) {
            Response::redirect('allmodules/inwards', 'error', 'Cutting outward record not found for this concern.');
            return;
        }

        Database::beginTransaction();
        try {
            $destCid = (int)$row['destination_concern_id'];
            $allocatedBatches = Database::fetchAll(
                "SELECT id FROM cutting_batches WHERE concern_id = ? AND notes LIKE ?",
                [$destCid, '%Received via Cutting Outward ' . $row['outward_number'] . '%']
            );
            foreach ($allocatedBatches as $ab) {
                Database::execute("DELETE FROM cutting_items WHERE cutting_batch_id = ?", [(int)$ab['id']]);
                Database::execute("DELETE FROM cutting_batches WHERE id = ?", [(int)$ab['id']]);
            }

            Database::execute(
                "UPDATE cutting_batches SET status = 'COMPLETED', cutting_outward_id = NULL, outward_concern_id = NULL WHERE cutting_outward_id = ?",
                [$outwardId]
            );
            Database::execute("DELETE FROM cutting_outward_items WHERE cutting_outward_id = ?", [$outwardId]);
            Database::execute("DELETE FROM cutting_outwards WHERE id = ?", [$outwardId]);
            Database::commit();
            AuditService::log('inward', 'delete', 'cutting_outwards', $outwardId, $row, null);
            Response::redirect('allmodules/inwards', 'success', "Cutting Outward {$row['outward_number']} deleted.");
        } catch (\Throwable $e) {
            Database::rollback();
            Response::redirect('allmodules/inwards', 'error', 'Failed to delete Cutting Outward: ' . $e->getMessage());
        }
    }

    public function updateDamageOutward(string $id): void {
        self::ensureOutwardInwardSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM damage_outwards WHERE id = ?", [$outwardId]);
        if (!$row || ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid)) {
            Response::redirect('allmodules/inwards', 'error', 'Damage outward record not found for this concern.');
            return;
        }
        $vehicleNumber = trim((string)($_POST['vehicle_number'] ?? ''));
        $driverName = trim((string)($_POST['driver_name'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        Database::execute(
            "UPDATE damage_outwards SET vehicle_number = ?, driver_name = ?, notes = ? WHERE id = ?",
            [$vehicleNumber ?: null, $driverName ?: null, $notes ?: null, $outwardId]
        );
        AuditService::log('inward', 'update', 'damage_outwards', $outwardId, $row, [
            'vehicle_number' => $vehicleNumber ?: null,
            'driver_name' => $driverName ?: null,
            'notes' => $notes ?: null,
        ]);
        Response::redirect('allmodules/inwards', 'success', "Damage Outward {$row['outward_number']} updated.");
    }

    public function deleteDamageOutward(string $id): void {
        self::ensureOutwardInwardSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM damage_outwards WHERE id = ?", [$outwardId]);
        if (!$row || ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid)) {
            Response::redirect('allmodules/inwards', 'error', 'Damage outward record not found for this concern.');
            return;
        }

        Database::beginTransaction();
        try {
            $destCid = (int)$row['destination_concern_id'];
            Database::execute(
                "DELETE FROM roll_damages WHERE concern_id = ? AND defect_notes LIKE ?",
                [$destCid, '%Received via Damage Outward ' . $row['outward_number'] . '%']
            );
            Database::execute(
                "UPDATE roll_damages SET status = 'LOGGED', damage_outward_id = NULL, outward_concern_id = NULL WHERE damage_outward_id = ?",
                [$outwardId]
            );
            Database::execute("DELETE FROM damage_outward_items WHERE damage_outward_id = ?", [$outwardId]);
            Database::execute("DELETE FROM damage_outwards WHERE id = ?", [$outwardId]);
            Database::commit();
            AuditService::log('inward', 'delete', 'damage_outwards', $outwardId, $row, null);
            Response::redirect('allmodules/inwards', 'success', "Damage Outward {$row['outward_number']} deleted.");
        } catch (\Throwable $e) {
            Database::rollback();
            Response::redirect('allmodules/inwards', 'error', 'Failed to delete Damage Outward: ' . $e->getMessage());
        }
    }

    private function ensureAssetTransferReady(): void {
        if (!class_exists('Asset') && file_exists(BASE_PATH . '/app/Models/Asset.php')) {
            require_once BASE_PATH . '/app/Models/Asset.php';
        }
        if (class_exists('Asset')) {
            Asset::ensureTransferSchema();
        }
        try {
            $col = Database::fetchOne("SHOW COLUMNS FROM assets LIKE 'location_type'");
            if ($col && stripos((string)($col['Type'] ?? ''), 'enum') !== false) {
                Database::execute("ALTER TABLE assets MODIFY COLUMN location_type VARCHAR(150) NOT NULL DEFAULT 'PRODUCTION'");
            }
        } catch (\Throwable $e) {}
    }

    public function receiveAssetOutward(string $id): void {
        $this->ensureAssetTransferReady();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM asset_outwards WHERE id = ?", [$outwardId]);
        if (!$row) {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Asset transfer record not found.');
            return;
        }
        if ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid) {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'This asset transfer is addressed to another concern.');
            return;
        }
        if (($row['inward_status'] ?? 'PENDING') === 'RECEIVED') {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'info', "Asset Transfer {$row['outward_number']} has already been received.");
            return;
        }

        $destConcernId = (int)$row['destination_concern_id'];
        $destConcern = Database::fetchOne("SELECT id, name, code FROM concerns WHERE id = ?", [$destConcernId]);
        $srcConcern = Database::fetchOne("SELECT id, name, code FROM concerns WHERE id = ?", [(int)($row['concern_id'] ?? 1)]);
        $destLocLabel = $destConcern
            ? ($destConcern['name'] . (!empty($destConcern['code']) ? ' (' . $destConcern['code'] . ')' : ''))
            : 'PRODUCTION';
        $srcConcernName = $srcConcern ? $srcConcern['name'] : 'Source Concern';
        $userId = (int)(Auth::id() ?? 0) ?: null;
        $items = Database::fetchAll("SELECT * FROM asset_outward_items WHERE asset_outward_id = ?", [$outwardId]) ?: [];

        Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE asset_outwards SET inward_status = 'RECEIVED', inwarded_by = ?, inwarded_at = NOW() WHERE id = ?",
                [$userId, $outwardId]
            );

            $receivedCount = 0;
            foreach ($items as $aoi) {
                $assetId = (int)($aoi['asset_id'] ?? 0);
                if ($assetId <= 0) continue;
                $asset = Database::fetchOne("SELECT id, status, notes FROM assets WHERE id = ? FOR UPDATE", [$assetId]);
                if (!$asset) continue;

                $prevStatus = strtoupper((string)($aoi['prev_status'] ?? 'IN_USE'));
                $newStatus = in_array($prevStatus, ['IN_USE', 'IDLE', 'IN_MAINTENANCE', 'DAMAGED'], true)
                    ? $prevStatus
                    : 'IN_USE';

                $existingNotes = trim((string)($asset['notes'] ?? ''));
                $recvNote = "Received via Asset Transfer {$row['outward_number']} from {$srcConcernName}";
                $updatedNotes = $existingNotes !== '' ? ($existingNotes . "\n" . $recvNote) : $recvNote;

                Database::execute(
                    "UPDATE assets
                     SET concern_id = ?, location_type = ?, status = ?, notes = ?,
                         asset_outward_id = NULL, outward_concern_id = NULL, updated_at = NOW()
                     WHERE id = ?",
                    [$destConcernId, mb_substr($destLocLabel, 0, 150), $newStatus, $updatedNotes, $assetId]
                );
                $receivedCount++;
            }

            Database::commit();
            try {
                AuditService::log('inward', 'receive', 'asset_outwards', $outwardId, null, [
                    'outward_number'  => $row['outward_number'],
                    'inward_status'   => 'RECEIVED',
                    'received_assets' => $receivedCount,
                    'concern_id'      => $destConcernId,
                ]);
            } catch (\Throwable $e) {}
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'success', "Asset Transfer {$row['outward_number']} received and {$receivedCount} asset(s) added to this concern's Asset Register.");
        } catch (\Throwable $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Failed to receive Asset Transfer: ' . $e->getMessage());
        }
    }

    public function updateAssetOutward(string $id): void {
        $this->ensureAssetTransferReady();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM asset_outwards WHERE id = ?", [$outwardId]);
        if (!$row || ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid)) {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Asset transfer record not found for this concern.');
            return;
        }
        $vehicleNumber = trim((string)($_POST['vehicle_number'] ?? ''));
        $driverName = trim((string)($_POST['driver_name'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        Database::execute(
            "UPDATE asset_outwards SET vehicle_number = ?, driver_name = ?, notes = ? WHERE id = ?",
            [$vehicleNumber ?: null, $driverName ?: null, $notes ?: null, $outwardId]
        );
        try {
            AuditService::log('inward', 'update', 'asset_outwards', $outwardId, $row, [
                'vehicle_number' => $vehicleNumber ?: null,
                'driver_name'    => $driverName ?: null,
                'notes'          => $notes ?: null,
            ]);
        } catch (\Throwable $e) {}
        Response::redirect('allmodules/inwards?tab=asset-outwards', 'success', "Asset Transfer {$row['outward_number']} updated.");
    }

    public function deleteAssetOutward(string $id): void {
        $this->ensureAssetTransferReady();
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM asset_outwards WHERE id = ?", [$outwardId]);
        if (!$row || ($cid !== null && (int)$row['destination_concern_id'] !== (int)$cid)) {
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Asset transfer record not found for this concern.');
            return;
        }

        Database::beginTransaction();
        try {
            $srcConcernId = !empty($row['concern_id']) ? (int)$row['concern_id'] : 1;
            $srcConcern = Database::fetchOne("SELECT id, name, code FROM concerns WHERE id = ?", [$srcConcernId]);
            $srcLocLabel = $srcConcern
                ? ($srcConcern['name'] . (!empty($srcConcern['code']) ? ' (' . $srcConcern['code'] . ')' : ''))
                : 'PRODUCTION';

            $items = Database::fetchAll("SELECT * FROM asset_outward_items WHERE asset_outward_id = ?", [$outwardId]) ?: [];
            foreach ($items as $aoi) {
                $assetId = (int)($aoi['asset_id'] ?? 0);
                if ($assetId <= 0) continue;
                $restoreStatus = strtoupper((string)($aoi['prev_status'] ?? 'IN_USE'));
                if ($restoreStatus === 'OUTWARDED' || $restoreStatus === '') {
                    $restoreStatus = 'IN_USE';
                }
                Database::execute(
                    "UPDATE assets
                     SET concern_id = ?, location_type = ?, status = ?,
                         asset_outward_id = NULL, outward_concern_id = NULL, updated_at = NOW()
                     WHERE id = ?",
                    [$srcConcernId, mb_substr($srcLocLabel, 0, 150), $restoreStatus, $assetId]
                );
            }
            Database::execute("DELETE FROM asset_outward_items WHERE asset_outward_id = ?", [$outwardId]);
            Database::execute("DELETE FROM asset_outwards WHERE id = ?", [$outwardId]);
            Database::commit();
            try {
                AuditService::log('inward', 'delete', 'asset_outwards', $outwardId, $row, null);
            } catch (\Throwable $e) {}
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'success', "Asset Transfer {$row['outward_number']} deleted and asset(s) restored to source concern.");
        } catch (\Throwable $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            Response::redirect('allmodules/inwards?tab=asset-outwards', 'error', 'Failed to delete Asset Transfer: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // 2. INWARD SHIPMENT CROSS-CHECK WORKSTATION (Screens 2 & 3)
    // =========================================================================

    /**
     * Check if a production batch can be accessed / inwarded under the active concern context.
     */
    private function canAccessBatch(array $batch, ?int $cid): bool {
        if ($cid === null) {
            return true;
        }

        $batchCid = !empty($batch['concern_id']) ? (int)$batch['concern_id'] : null;
        if ($batchCid === $cid) {
            return true;
        }

        $destWhId = !empty($batch['destination_warehouse_id']) ? (int)$batch['destination_warehouse_id'] : 0;
        if ($destWhId > 0) {
            $wh = Warehouse::find($destWhId);
            if ($wh) {
                if (empty($wh['concern_id']) || (int)$wh['concern_id'] === $cid) {
                    return true;
                }
                // Check if warehouse is assigned to users in this concern
                $assignedInConcern = Database::fetchOne(
                    "SELECT 1 FROM users u 
                     WHERE u.warehouse_id = ? 
                       AND (u.default_concern_id = ? OR EXISTS (SELECT 1 FROM user_concerns uc WHERE uc.user_id = u.id AND uc.concern_id = ?)) 
                     LIMIT 1",
                    [$destWhId, $cid, $cid]
                );
                if ($assignedInConcern) {
                    return true;
                }
            }
        }

        // Check if outward dispatch belongs to this concern or destination warehouse belongs to this concern
        if (!empty($batch['id'])) {
            $outward = ProductionOutward::findByBatchId((int)$batch['id']);
            if ($outward) {
                if (!empty($outward['concern_id']) && (int)$outward['concern_id'] === $cid) {
                    return true;
                }
                if (!empty($outward['warehouse_id'])) {
                    $outWh = Warehouse::find((int)$outward['warehouse_id']);
                    if ($outWh && ((int)($outWh['concern_id'] ?? 0) === $cid || empty($outWh['concern_id']))) {
                        return true;
                    }
                }
            }
        }

        // Check if program belongs to this concern
        if (!empty($batch['program_id'])) {
            $prog = Database::fetchOne("SELECT concern_id FROM production_programs WHERE id = ?", [(int)$batch['program_id']]);
            if ($prog && !empty($prog['concern_id']) && (int)$prog['concern_id'] === $cid) {
                return true;
            }
        }

        return false;
    }

    private function getDamageReasonOptions(): array {
        $legacyReasons = [
            'Transit / Inward Verification Damage',
            'Fabric Stain / Oil Dirt',
            'Weaving / Knitting Defect',
            'Color Bleed / Shade Variation',
            'Torn / Hole / Cut Fabric',
            'Moisture / Water Damage',
            'Needle / Machinery Tear',
            'Shortage / Misprint Defect',
            'Other Fabric Damage',
        ];
        $savedReasons = [];
        try {
            if (Database::fetchOne("SHOW TABLES LIKE 'roll_damage_reasons'")) {
                $savedReasons = Database::fetchAll(
                    "SELECT reason AS damage_reason FROM roll_damage_reasons
                     UNION
                     SELECT DISTINCT TRIM(damage_reason) AS damage_reason
                     FROM roll_damages
                     WHERE damage_reason IS NOT NULL AND TRIM(damage_reason) <> ''
                     ORDER BY damage_reason ASC"
                );
            }
        } catch (\Throwable $e) {}

        $byKey = [];
        foreach (array_merge($legacyReasons, array_column($savedReasons, 'damage_reason')) as $reason) {
            $reason = trim((string)$reason);
            if ($reason !== '') {
                $byKey[mb_strtolower($reason)] = $reason;
            }
        }
        $reasons = array_values($byKey);
        natcasesort($reasons);
        return array_values($reasons);
    }

    public function view(string $id): void {
        if (!hasPermission('inward', 'view')) {
            Session::flash('error', 'Access denied: You do not have permission to view inward shipments.');
            Response::redirect(url('production/dashboard'));
            return;
        }

        $batchId = (int)$id;
        $batch = ProductionBatch::find($batchId);
        if (!$batch) {
            Response::redirect(url('production/inwards'), 'error', 'Production batch not found.');
            return;
        }

        // Multi-concern isolation check
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();
        if (!$this->canAccessBatch($batch, $cid)) {
            Response::redirect(url('production/inwards'), 'error', 'This production batch belongs to another concern.');
            return;
        }

        $outward = ProductionOutward::findByBatchId($batchId);
        $items = ProductionBatch::getItems($batchId);
        $lifecycle = ProductionBatch::getLifecycleHistory($batchId);
        $damages = WarehouseDamage::getByBatchId($batchId);

        $totalExpected = 0;
        $totalReceived = 0;
        $totalDamaged = 0;
        $totalMissing = 0;
        foreach ($items as &$item) {
            $exp = (int)($item['quantity'] ?? 0);
            $rec = (int)($item['received_qty'] ?? 0);
            $dmg = (int)($item['damaged_qty'] ?? 0);
            $mis = isset($item['missing_qty']) ? (int)$item['missing_qty'] : max(0, $exp - ($rec + $dmg));

            if ($batch['status'] === 'RECEIVED' && $rec === 0 && $dmg === 0 && $mis === 0) {
                $rec = $exp;
                $mis = 0;
                $item['received_qty'] = $rec;
                $item['missing_qty'] = 0;
            }

            $totalExpected += $exp;
            $totalReceived += $rec;
            $totalDamaged += $dmg;
            $totalMissing += $mis;
        }
        unset($item);

        if ($batch['status'] === 'RECEIVED') {
            if (isset($batch['received_qty']) && (int)$batch['received_qty'] > 0) {
                $totalReceived = (int)$batch['received_qty'];
            }
            if (isset($batch['damaged_qty'])) {
                $totalDamaged = (int)$batch['damaged_qty'];
            }
            if (isset($batch['missing_qty'])) {
                $totalMissing = (int)$batch['missing_qty'];
            }
        }

        Response::view('allmodules.inwards.view', [
            'pageTitle'     => 'Cross-Check Inward Batch #' . $batch['batch_number'],
            'activeModule'  => 'production',
            'activeMenu'    => 'prod-inwards',
            'batch'         => $batch,
            'outward'       => $outward,
            'items'         => $items,
            'lifecycle'     => $lifecycle,
            'damages'       => $damages,
            'damageReasons' => $this->getDamageReasonOptions(),
            'totalExpected' => $totalExpected,
            'totalReceived' => $totalReceived,
            'totalDamaged'  => $totalDamaged,
            'totalMissing'  => $totalMissing,
            'breadcrumb'    => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Inward', 'url' => url('production/inwards')],
                ['label' => 'Cross-Check Batch #' . $batch['batch_number']],
            ],
        ]);
    }

    // =========================================================================
    // 3. INWARD VERIFY & STOCK CREDITING
    // =========================================================================

    public function verifyInward(string $id): void {
        $batchId = (int)$id;
        if (!hasPermission('inward', 'verify')) {
            Session::flash('error', 'Access denied: You do not have permission to verify or inward stock.');
            Response::redirect(url('production/inwards/view/' . $batchId));
            return;
        }

        $batch = ProductionBatch::find($batchId);
        if (!$batch) {
            Response::redirect(url('production/inwards'), 'error', 'Production batch not found.');
            return;
        }

        // Multi-concern isolation check
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();
        if (!$this->canAccessBatch($batch, $cid)) {
            Response::redirect(url('production/inwards'), 'error', 'This production batch belongs to another concern.');
            return;
        }

        $notes = trim($_POST['notes'] ?? '');
        $damageReason = trim($_POST['damage_reason'] ?? '');
        $damageNotes = trim($_POST['damage_defect_notes'] ?? '');

        $receivedItems = null;
        $submittedDamagedQty = 0;
        if (!empty($_POST['items']) && is_array($_POST['items'])) {
            $receivedItems = [];
            foreach ($_POST['items'] as $varId => $data) {
                $dmgQty = (float)($data['damaged_qty'] ?? 0);
                $submittedDamagedQty += (int)$dmgQty;
                $receivedItems[(int)$varId] = [
                    'received_qty'  => (float)($data['received_qty'] ?? 0),
                    'damaged_qty'   => $dmgQty,
                    'received_tags' => trim($data['received_tags'] ?? ''),
                    'damaged_tags'  => trim($data['damaged_tags'] ?? ''),
                    'notes'         => trim($data['notes'] ?? ''),
                ];
            }
        }

        try {
            $prevDamagedTotal = (int)($batch['damaged_qty'] ?? 0);
            $userId = Session::userId() ?? 1;
            WarehouseService::receiveProductionBatch($batchId, $userId, $notes, $receivedItems, $damageReason, $damageNotes);

            $batchNum = $batch['batch_number'] ?? "#$batchId";
            $newDamagedCount = max(0, $submittedDamagedQty - $prevDamagedTotal);
            $msg = "Batch $batchNum successfully verified and credited to warehouse inventory!";
            if ($newDamagedCount > 0) {
                $msg = "Batch $batchNum verified! Intact stock credited to warehouse inventory and {$newDamagedCount} damaged piece(s) sent directly to the Damages module.";
            }
            Response::redirect(url('production/inwards/view/' . $batchId), 'success', $msg);
        } catch (Exception $e) {
            Response::redirect(url('production/inwards/view/' . $batchId), 'error', "Inward verification failed: " . $e->getMessage());
        }
    }

    public function deleteInward(string $id): void {
        if (!CSRF::validateRequest()) {
            Response::redirect('allmodules/inwards', 'error', 'Invalid security token.');
            return;
        }

        $batchId = (int)$id;
        self::ensureOutwardInwardSchema();
        Database::beginTransaction();

        try {
            $batch = Database::fetchOne(
                "SELECT * FROM production_batches WHERE id = ? FOR UPDATE",
                [$batchId]
            );
            if (!$batch || $batch['status'] !== 'RECEIVED') {
                throw new RuntimeException('Only received inward batches can be deleted.');
            }

            $cid = function_exists('currentConcernId') ? currentConcernId() : null;
            if (!$this->canAccessBatch($batch, $cid)) {
                throw new RuntimeException('This batch is outside your authorized concern.');
            }

            $items = Database::fetchAll(
                "SELECT * FROM production_batch_items WHERE production_batch_id = ? FOR UPDATE",
                [$batchId]
            );
            $receivedTotal = 0;
            $damagedTotal = 0;
            $damagedByVariant = [];
            foreach ($items as $item) {
                $receivedTotal += (int)$item['received_qty'];
                $damagedTotal += (int)$item['damaged_qty'];
                $damagedByVariant[(int)$item['variant_id']] = ($damagedByVariant[(int)$item['variant_id']] ?? 0) + (int)$item['damaged_qty'];
            }

            if ($receivedTotal !== (int)($batch['received_qty'] ?? 0) || $damagedTotal !== (int)($batch['damaged_qty'] ?? 0)) {
                throw new RuntimeException('The batch receipt totals do not match its item records; inward deletion was stopped to protect stock accuracy.');
            }

            $damageRows = Database::fetchAll(
                "SELECT * FROM warehouse_damages
                 WHERE source_type = 'PRODUCTION_INWARD' AND reference_id = ? AND status <> 'CANCELLED'
                 FOR UPDATE",
                [$batchId]
            );
            $damageByVariant = [];
            foreach ($damageRows as $damage) {
                if ($damage['status'] !== 'LOGGED' || !empty($damage['replacement_inwarded_at'])) {
                    throw new RuntimeException('An inward damage case has already been processed and cannot be reversed.');
                }
                $variantId = (int)$damage['variant_id'];
                $damageByVariant[$variantId] = ($damageByVariant[$variantId] ?? 0) + (int)$damage['quantity'];
            }
            foreach ($damagedByVariant as $variantId => $quantity) {
                if (($damageByVariant[$variantId] ?? 0) !== $quantity) {
                    throw new RuntimeException('Inward damage records do not match the batch quantities; deletion was stopped to protect stock accuracy.');
                }
            }
            foreach ($damageByVariant as $variantId => $quantity) {
                if (($damagedByVariant[$variantId] ?? 0) !== $quantity) {
                    throw new RuntimeException('Inward damage records do not match the batch quantities; deletion was stopped to protect stock accuracy.');
                }
            }

            $userId = (int)(Session::userId() ?? 0);
            $warehouseId = (int)$batch['destination_warehouse_id'];
            foreach ($items as $item) {
                $variantId = (int)$item['variant_id'];
                $receivedQty = (int)$item['received_qty'];
                if ($receivedQty > 0) {
                    StockService::decrease(
                        $variantId,
                        'WAREHOUSE',
                        $warehouseId,
                        'AVAILABLE',
                        $receivedQty,
                        'PRODUCTION_GRN_REVERSAL',
                        'production_batch',
                        $batchId,
                        $userId,
                        'Inward reversal for Batch #' . $batch['batch_number']
                    );
                }
            }

            foreach ($damageRows as $damage) {
                $whDmgId = (int)$damage['id'];
                if (Database::fetchOne("SHOW TABLES LIKE 'roll_damages'")) {
                    $linkedRollDamages = Database::fetchAll(
                        "SELECT id, status, damage_outward_id, qr_code FROM roll_damages WHERE warehouse_damage_id = ? FOR UPDATE",
                        [$whDmgId]
                    );
                    foreach ($linkedRollDamages as $lrd) {
                        if (strtoupper((string)$lrd['status']) !== 'LOGGED' || !empty($lrd['damage_outward_id'])) {
                            throw new RuntimeException('An inward damage case has already been processed or outwarded in the Damages module and cannot be reversed.');
                        }
                    }
                    foreach ($linkedRollDamages as $lrd) {
                        $lrdQr = strtoupper(trim((string)($lrd['qr_code'] ?? '')));
                        if ($lrdQr !== '') {
                            Database::execute(
                                "UPDATE qr_generation_items SET status = 'ACTIVE' WHERE UPPER(TRIM(qr_code)) = ? AND status = 'DAMAGED'",
                                [$lrdQr]
                            );
                        }
                        Database::execute("DELETE FROM roll_damages WHERE id = ?", [(int)$lrd['id']]);
                    }
                }

                StockService::decrease(
                    (int)$damage['variant_id'],
                    'WAREHOUSE',
                    $warehouseId,
                    'DAMAGED',
                    (int)$damage['quantity'],
                    'PRODUCTION_GRN_REVERSAL',
                    'warehouse_damage',
                    $whDmgId,
                    $userId,
                    'Inward damage reversal for Batch #' . $batch['batch_number']
                );
                Database::execute(
                    "UPDATE warehouse_damages SET status = 'CANCELLED', deleted_at = NOW(), deleted_by = ? WHERE id = ?",
                    [$userId, $whDmgId]
                );
            }

            Database::execute(
                "UPDATE production_batch_items
                 SET received_qty = 0, damaged_qty = 0, missing_qty = 0, received_qr_codes = NULL, damaged_qr_codes = NULL
                 WHERE production_batch_id = ?",
                [$batchId]
            );
            Database::execute(
                "UPDATE production_batches SET received_qty = 0, damaged_qty = 0, missing_qty = 0, status = 'DISPATCHED' WHERE id = ?",
                [$batchId]
            );
            Database::execute(
                "UPDATE production_outwards SET status = 'DISPATCHED', updated_at = NOW()
                 WHERE status = 'RECEIVED' AND (production_batch_id = ? OR id = ?)",
                [$batchId, (int)($batch['production_outward_id'] ?? 0)]
            );

            AuditService::logStrict('warehouse', 'inward_deleted', 'production_batches', $batchId, [
                'batch_number' => $batch['batch_number'],
                'received_qty' => $receivedTotal,
                'damaged_qty' => $damagedTotal,
                'status' => 'RECEIVED',
            ], [
                'received_qty' => 0,
                'damaged_qty' => 0,
                'status' => 'DISPATCHED',
            ], $userId);

            Database::commit();
            Response::redirect('allmodules/inwards', 'success', 'Inward deleted and stock reversed. The batch is awaiting inward again.');
        } catch (Throwable $e) {
            Database::rollback();
            error_log('Inward deletion failed for batch ' . $batchId . ': ' . $e->getMessage());
            Response::redirect('allmodules/inwards', 'error', 'Inward deletion failed: ' . $e->getMessage());
        }
    }

    public function store(): void {
        $batchId = (int)($_POST['production_batch_id'] ?? $_POST['batch_id'] ?? 0);
        if ($batchId > 0) {
            $this->verifyInward((string)$batchId);
            return;
        }
        Response::redirect(url('production/inwards'));
    }

    public function create(): void {
        Response::redirect(url('production/inwards'));
    }

    // =========================================================================
    // 4. PRINTING LABELS & GATE PASS
    // =========================================================================

    public function printBatchQRLabel(string $id): void {
        if (!hasPermission('inward', 'view')) {
            Session::flash('error', 'Access denied: You do not have permission to print batch labels.');
            Response::redirect(url('production/inwards'));
            return;
        }
        $batchId = (int)$id;
        $batch = ProductionBatch::find($batchId);
        if (!$batch) {
            Response::error(404, 'Production batch not found.');
            return;
        }
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();
        if (!$this->canAccessBatch($batch, $cid)) {
            Response::error(403, 'Access denied: Production batch belongs to another concern.');
            return;
        }
        $items = ProductionBatch::getItems($batchId);
        Response::viewOnly('allmodules.inwards.label', [
            'batch' => $batch,
            'items' => $items,
        ]);
    }

    public function printOutwardGatePass(string $id): void {
        if (!hasPermission('inward', 'view')) {
            Session::flash('error', 'Access denied: You do not have permission to print outward gatepasses.');
            Response::redirect(url('production/inwards'));
            return;
        }
        $batchId = (int)$id;
        $batch = ProductionBatch::find($batchId);
        if (!$batch) {
            Response::error(404, 'Production batch not found.');
            return;
        }
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();
        if (!$this->canAccessBatch($batch, $cid)) {
            Response::error(403, 'Access denied: Production batch belongs to another concern.');
            return;
        }
        $outward = ProductionOutward::findByBatchId($batchId);
        $items = ProductionBatch::getItems($batchId);
        Response::viewOnly('allmodules.inwards.gatepass', [
            'batch'   => $batch,
            'outward' => $outward,
            'items'   => $items,
        ]);
    }

    // =========================================================================
    // 5. SCAN & CROSS-CHECK AJAX ENDPOINTS
    // =========================================================================

    public function ajaxCrossCheckScan(): void {
        if (!hasPermission('inward', 'verify')) {
            Response::jsonError('Access denied: You do not have permission to verify inward scans.', [], 403);
            return;
        }
        $batchId = (int)($_POST['batch_id'] ?? 0);
        $scannedCode = trim($_POST['qr_code'] ?? '');
        $rawScannedMap = $_POST['scanned_map'] ?? [];

        if (is_string($rawScannedMap)) {
            $scannedMap = json_decode($rawScannedMap, true) ?? [];
        } else {
            $scannedMap = (array)$rawScannedMap;
        }

        if ($batchId <= 0) {
            Response::jsonError("Invalid batch identifier.");
            return;
        }

        if (empty($scannedCode)) {
            Response::jsonError("QR code cannot be empty.");
            return;
        }

        // Multi-concern validation
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();
        $batch = ProductionBatch::find($batchId);
        if (!$batch || !$this->canAccessBatch($batch, $cid)) {
            Response::jsonError("Batch belongs to another concern and cannot be accessed.", [], 403);
            return;
        }

        if (str_starts_with($scannedCode, '{') && str_ends_with($scannedCode, '}')) {
            $json = json_decode($scannedCode, true);
            if (!empty($json['sku'])) {
                $scannedCode = $json['sku'];
            } elseif (!empty($json['qr_code'])) {
                $scannedCode = $json['qr_code'];
            } elseif (!empty($json['batch_number'])) {
                $scannedCode = $json['batch_number'];
            }
        }

        try {
            $result = WarehouseService::processCrossCheckScan($batchId, $scannedCode, $scannedMap);
            if (!$result['success']) {
                Response::jsonError($result['message'], $result, 404);
                return;
            }
            Response::jsonSuccess($result['message'], $result);
        } catch (Exception $e) {
            Response::jsonError("Cross-check scan error: " . $e->getMessage());
        }
    }

    public function ajaxLookupBatch(string $code): void {
        if (!hasPermission('inward', 'view')) {
            Response::jsonError('Access denied: You do not have permission to look up batches.', [], 403);
            return;
        }
        $code = trim($code);
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();

        $sql = "SELECT pb.*, pp.program_number, COALESCE(p.name, pp.name, 'General Apparel') as product_name, p.code as product_code,
                       w.name as warehouse_name, w.code as warehouse_code,
                       po.outward_number, po.dispatch_date, po.vehicle_number
                FROM production_batches pb
                LEFT JOIN production_programs pp ON pb.program_id = pp.id
                LEFT JOIN products p ON pp.product_id = p.id
                JOIN warehouses w ON pb.destination_warehouse_id = w.id
                LEFT JOIN production_outwards po ON (po.id = pb.production_outward_id OR po.production_batch_id = pb.id)
                WHERE (pb.batch_number = ? OR po.outward_number = ?)";
        $params = [$code, $code];

        if ($cid !== null) {
            $sql .= " AND (w.concern_id = ? OR pb.destination_warehouse_id IN (SELECT id FROM warehouses WHERE concern_id = ?) OR pb.concern_id = ? OR po.concern_id = ?)";
            $params[] = $cid;
            $params[] = $cid;
            $params[] = $cid;
            $params[] = $cid;
        }

        $batch = Database::fetchOne($sql, $params);

        if (!$batch) {
            Response::jsonError("No batch found matching '$code' for the active concern. Please check QR/Batch code.", [], 404);
            return;
        }

        $items = ProductionBatch::getItems((int)$batch['id']);
        Response::jsonSuccess("Batch found.", [
            'batch'    => $batch,
            'items'    => $items,
            'viewUrl'  => url('production/inwards/view/' . $batch['id']),
            'labelUrl' => url('production/inwards/label/' . $batch['id']),
        ]);
    }

    public function ajaxScanInward(): void {
        if (!hasPermission('inward', 'verify')) {
            Response::jsonError('Access denied: You do not have permission to receive or inward stock via scan.', [], 403);
            return;
        }
        $code = trim($_POST['qr_code'] ?? '');
        $autoReceive = isset($_POST['auto_receive']) && ($_POST['auto_receive'] === '1' || $_POST['auto_receive'] === 'true');
        $notes = trim($_POST['notes'] ?? 'Scanned & Received via Inward QR Scanner');

        if (empty($code)) {
            Response::jsonError("QR code or batch identifier cannot be empty.");
            return;
        }

        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();

        // Clean code and handle JSON / Pipe formats
        $parsedCode = $code;
        $extractedSku = '';
        $extractedTag = '';

        if (str_starts_with($code, '{') && str_ends_with($code, '}')) {
            $json = json_decode($code, true);
            if (!empty($json['batch_number'])) {
                $parsedCode = $json['batch_number'];
            } elseif (!empty($json['outward_number'])) {
                $parsedCode = $json['outward_number'];
            }
        } elseif (str_contains($code, '|')) {
            $parts = explode('|', $code);
            $extractedTag = trim($parts[0]);
        }

        // Search for matching batch
        $batchSql = "SELECT pb.*, pp.program_number, p.name as product_name, w.name as warehouse_name, w.code as warehouse_code
                     FROM production_batches pb
                     LEFT JOIN production_programs pp ON pb.program_id = pp.id
                     LEFT JOIN products p ON pp.product_id = p.id
                     JOIN warehouses w ON pb.destination_warehouse_id = w.id
                     LEFT JOIN production_outwards po ON (po.id = pb.production_outward_id OR po.production_batch_id = pb.id)
                     LEFT JOIN production_batch_items pbi ON pbi.production_batch_id = pb.id
                     LEFT JOIN product_variants pv ON pbi.variant_id = pv.id
                     WHERE (
                         pb.batch_number = ?
                         OR po.outward_number = ?
                         OR pv.variant_code = ?
                         OR pv.qr_code = ?
                         OR ? IN (pb.batch_number, po.outward_number)
                     )";
        $params = [$code, $code, $parsedCode, $parsedCode, $parsedCode];

        if ($cid !== null) {
            $batchSql .= " AND (w.concern_id = ? OR pb.destination_warehouse_id IN (SELECT id FROM warehouses WHERE concern_id = ?) OR pb.concern_id = ? OR po.concern_id = ?)";
            $params[] = $cid;
            $params[] = $cid;
            $params[] = $cid;
            $params[] = $cid;
        }

        $batchSql .= " ORDER BY pb.id DESC LIMIT 1";
        $batch = Database::fetchOne($batchSql, $params);

        if (!$batch) {
            Response::jsonError("No production batch found matching code '$code' in this concern.", [], 404);
            return;
        }

        $batchId = (int)$batch['id'];

        if ($autoReceive) {
            try {
                $userId = Session::userId() ?? 1;
                WarehouseService::receiveProductionBatch($batchId, $userId, $notes);
                Response::jsonSuccess("Batch #{$batch['batch_number']} scanned & successfully received into warehouse!", [
                    'batch'     => $batch,
                    'viewUrl'   => url('production/inwards/view/' . $batchId),
                    'received'  => true,
                ]);
                return;
            } catch (Exception $e) {
                Response::jsonError("Failed to auto-receive batch: " . $e->getMessage());
                return;
            }
        }

        Response::jsonSuccess("Batch identified. Redirecting to cross-check workstation...", [
            'batch'    => $batch,
            'viewUrl'  => url('production/inwards/view/' . $batchId),
            'received' => false,
        ]);
    }

    public function ajaxBatchHistory(string $id): void {
        if (!hasPermission('inward', 'view')) {
            Response::jsonError('Access denied: You do not have permission to view batch history.', [], 403);
            return;
        }
        $batchId = (int)$id;
        $batch = ProductionBatch::find($batchId);
        $cid = function_exists('currentConcernId') ? currentConcernId() : null;
        self::ensureOutwardInwardSchema();
        if ($batch && !$this->canAccessBatch($batch, $cid)) {
            Response::jsonError('Access denied: Batch belongs to another concern.', [], 403);
            return;
        }
        $history = ProductionBatch::getLifecycleHistory($batchId);
        if (!$history) {
            Response::jsonError('Batch not found or no traceability history recorded.', [], 404);
            return;
        }
        Response::jsonSuccess('Batch lifecycle history loaded successfully', $history);
    }
}
