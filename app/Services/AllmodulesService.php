<?php
/**
 * Production Service
 * Central business logic engine for the Production Module.
 * Enforces production lifecycle workflow, status transitions, and data integrity.
 */

require_once BASE_PATH . '/app/Models/ProductionProgram.php';
require_once BASE_PATH . '/app/Models/ProductionProgramItem.php';
require_once BASE_PATH . '/app/Models/CuttingBatch.php';
require_once BASE_PATH . '/app/Models/CuttingItem.php';
require_once BASE_PATH . '/app/Models/StitchingBatch.php';
require_once BASE_PATH . '/app/Models/StitchingItem.php';
require_once BASE_PATH . '/app/Models/QCBatch.php';
require_once BASE_PATH . '/app/Models/QCItem.php';
require_once BASE_PATH . '/app/Models/ProductionBatch.php';
require_once BASE_PATH . '/app/Models/ProductionBatchItem.php';
require_once BASE_PATH . '/app/Models/ProductionOutward.php';
require_once BASE_PATH . '/app/Services/AuditService.php';
require_once BASE_PATH . '/app/Services/StockService.php';

class AllmodulesService {

    /**
     * Generate unique sequential number with prefix.
     */
    public static function generateSequenceNumber(string $table, string $column, string $prefix): string {
        $today = date('Ymd');
        $pattern = $prefix . '-' . $today . '-%';
        
        $lastRecord = Database::fetchOne(
            "SELECT $column FROM $table WHERE $column LIKE ? ORDER BY id DESC LIMIT 1",
            [$pattern]
        );

        if ($lastRecord && !empty($lastRecord[$column])) {
            $parts = explode('-', $lastRecord[$column]);
            $sequence = (int)end($parts) + 1;
        } else {
            $sequence = 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $today, $sequence);
    }

    /**
     * Get the next continuous global sequence for fabric rolls in a given month/year.
     * Format: FB{MM}{YY}{count} (e.g., FB102601)
     */
    public static function getNextFabricRollSequence(int $qty = 1, ?string $date = null): array {
        $timestamp = !empty($date) ? strtotime($date) : time();
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $prefix = 'FB' . $month . $year;

        $row = Database::fetchOne(
            "SELECT MAX(end_seq) as max_seq FROM seller_rolls WHERE start_code LIKE ? OR qr_code LIKE ?",
            [$prefix . '%', $prefix . '%']
        );
        $startSeq = !empty($row['max_seq']) ? ((int)$row['max_seq'] + 1) : 1;
        $qty = max(1, $qty);
        $endSeq = $startSeq + $qty - 1;

        $startCode = sprintf('%s%02d', $prefix, $startSeq);
        $endCode = sprintf('%s%02d', $prefix, $endSeq);
        $qrCode = ($qty > 1) ? ($startCode . '-' . $endCode) : $startCode;

        $codes = [];
        for ($i = 0; $i < $qty; $i++) {
            $s = $startSeq + $i;
            $codes[] = [
                'seq'  => $s,
                'code' => sprintf('%s%02d', $prefix, $s),
            ];
        }

        return [
            'prefix'     => $prefix,
            'start_seq'  => $startSeq,
            'end_seq'    => $endSeq,
            'start_code' => $startCode,
            'end_code'   => $endCode,
            'qr_code'    => $qrCode,
            'codes'      => $codes,
        ];
    }

    /**
     * Create a complete production program with variant items.
     */
    public static function createProgram(array $programData, array $items, int $userId): int {
        Database::beginTransaction();
        try {
            if (empty($programData['program_number'])) {
                $programData['program_number'] = self::generateSequenceNumber('production_programs', 'program_number', 'PRG');
            }
            $programData['created_by'] = $userId;

            $totalPlanned = (int)($programData['planned_quantity'] ?? 0);
            if (!empty($items)) {
                $calcPlanned = 0;
                foreach ($items as $item) {
                    $calcPlanned += (int)($item['planned_quantity'] ?? 0);
                }
                if ($calcPlanned > 0) {
                    $totalPlanned = $calcPlanned;
                }
            }
            $programData['planned_quantity'] = $totalPlanned;

            $programId = ProductionProgram::create($programData);

            foreach ($items as $item) {
                if ((int)($item['planned_quantity'] ?? 0) > 0) {
                    ProductionProgramItem::create([
                        'program_id'       => $programId,
                        'variant_id'       => (int)$item['variant_id'],
                        'planned_quantity' => (int)$item['planned_quantity'],
                        'completed_quantity' => 0,
                    ]);
                }
            }

            AuditService::log('production', 'create', 'production_program', $programId, null, $programData);
            Database::commit();
            return $programId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Update a production program and its items.
     */
    public static function updateProgram(int $id, array $programData, ?array $items = null): bool {
        Database::beginTransaction();
        try {
            $existing = ProductionProgram::find($id);
            if (!$existing) {
                throw new Exception("Program not found: $id");
            }

            if ($items !== null) {
                $totalPlanned = 0;
                foreach ($items as $item) {
                    $totalPlanned += (int)($item['planned_quantity'] ?? 0);
                }
                $programData['planned_quantity'] = $totalPlanned;

                // Replace items
                ProductionProgramItem::deleteByProgram($id);
                foreach ($items as $item) {
                    if ((int)($item['planned_quantity'] ?? 0) > 0) {
                        ProductionProgramItem::create([
                            'program_id'       => $id,
                            'variant_id'       => (int)$item['variant_id'],
                            'planned_quantity' => (int)$item['planned_quantity'],
                            'completed_quantity' => (int)($item['completed_quantity'] ?? 0),
                        ]);
                    }
                }
            }

            ProductionProgram::update($id, $programData);
            AuditService::log('production', 'edit', 'production_program', $id, $existing, $programData);

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Approve production program.
     */
    public static function approveProgram(int $id, int $userId): bool {
        $program = ProductionProgram::find($id);
        if (!$program) {
            throw new Exception("Program not found: $id");
        }
        if ($program['status'] !== 'DRAFT') {
            throw new Exception("Only DRAFT programs can be approved.");
        }

        $result = ProductionProgram::approve($id, $userId);
        if ($result) {
            AuditService::log('production', 'approve', 'production_program', $id, ['status' => 'DRAFT'], ['status' => 'APPROVED']);
        }
        return $result;
    }

    /**
     * Create Cutting Batch from Program.
     */
    public static function createCuttingBatch(array $batchData, array $items, int $userId): int {
        Database::beginTransaction();
        try {
            $programId = (int)($batchData['program_id'] ?? 0);
            $program = ProductionProgram::find($programId);
            if (!$program) {
                throw new Exception("Production program not found.");
            }

            // Prevent duplicate cutting of the same program
            $existingCutting = Database::fetchOne(
                "SELECT id, batch_number FROM cutting_batches WHERE program_id = ?",
                [$programId]
            );
            if ($existingCutting) {
                $progNum = $program['program_number'] ?? ('#' . $programId);
                throw new Exception("Validation Error: Production Program ({$progNum}) has already been assigned to Cutting Batch {$existingCutting['batch_number']}. Duplicate cutting of the same program is not allowed.");
            }

            if (empty($batchData['batch_number'])) {
                $batchData['batch_number'] = self::generateSequenceNumber('cutting_batches', 'batch_number', 'CUT');
            }

            $batchId = CuttingBatch::create($batchData);

            foreach ($items as $item) {
                CuttingItem::create([
                    'cutting_batch_id'   => $batchId,
                    'variant_id'         => !empty($item['variant_id']) ? (int)$item['variant_id'] : null,
                    'category_id'        => !empty($item['category_id']) ? (int)$item['category_id'] : null,
                    'subcategory_id'     => !empty($item['subcategory_id']) ? (int)$item['subcategory_id'] : null,
                    'sub_subcategory_id' => !empty($item['sub_subcategory_id']) ? (int)$item['sub_subcategory_id'] : null,
                    'catalog_hierarchy'  => $item['catalog_hierarchy'] ?? null,
                    'size_name'          => $item['size_name'] ?? null,
                    'color_name'         => $item['color_name'] ?? null,
                    'planned_qty'        => (int)($item['planned_qty'] ?? 0),
                    'cut_qty'            => (int)($item['cut_qty'] ?? 0),
                    'rejected_qty'       => (int)($item['rejected_qty'] ?? 0),
                    'wastage_qty'        => (int)($item['wastage_qty'] ?? 0),
                ]);
            }

            CuttingBatch::recalculateTotals($batchId);

            if ($program['status'] === 'DRAFT' || $program['status'] === 'APPROVED' || $program['status'] === 'SCHEDULED') {
                ProductionProgram::updateStatus($program['id'], 'IN_PROGRESS');
            }

            AuditService::log('production', 'create', 'cutting_batches', $batchId, null, $batchData);
            Database::commit();
            return $batchId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Update Cutting Batch and Items.
     */
    public static function updateCuttingBatch(int $id, array $batchData, array $items): bool {
        Database::beginTransaction();
        try {
            $existing = CuttingBatch::find($id);
            if (!$existing) {
                throw new Exception("Cutting batch not found: $id");
            }

            CuttingBatch::update($id, $batchData);

            CuttingItem::deleteByBatch($id);
            foreach ($items as $item) {
                CuttingItem::create([
                    'cutting_batch_id'   => $id,
                    'variant_id'         => !empty($item['variant_id']) ? (int)$item['variant_id'] : null,
                    'category_id'        => !empty($item['category_id']) ? (int)$item['category_id'] : null,
                    'subcategory_id'     => !empty($item['subcategory_id']) ? (int)$item['subcategory_id'] : null,
                    'sub_subcategory_id' => !empty($item['sub_subcategory_id']) ? (int)$item['sub_subcategory_id'] : null,
                    'catalog_hierarchy'  => $item['catalog_hierarchy'] ?? null,
                    'size_name'          => $item['size_name'] ?? null,
                    'color_name'         => $item['color_name'] ?? null,
                    'planned_qty'        => (int)($item['planned_qty'] ?? 0),
                    'cut_qty'            => (int)($item['cut_qty'] ?? 0),
                    'rejected_qty'       => (int)($item['rejected_qty'] ?? 0),
                    'wastage_qty'        => (int)($item['wastage_qty'] ?? 0),
                ]);
            }

            CuttingBatch::recalculateTotals($id);
            AuditService::log('production', 'edit', 'cutting_batches', $id, $existing, $batchData);

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Create Stitching Batch from Cutting Output.
     */
    public static function createStitchingBatch(array $batchData, array $items, int $userId): int {
        Database::beginTransaction();
        try {
            if (empty($batchData['batch_number'])) {
                $batchData['batch_number'] = self::generateSequenceNumber('stitching_batches', 'batch_number', 'STCH');
            }

            if (!empty($batchData['cutting_batch_id'])) {
                $cuttingBatch = CuttingBatch::find((int)$batchData['cutting_batch_id']);
                if ($cuttingBatch && empty($batchData['program_id'])) {
                    $batchData['program_id'] = $cuttingBatch['program_id'];
                }
            }

            if (empty($batchData['program_id'])) {
                throw new Exception("Production Program is required.");
            }

            // Prevent duplicate stitching
            if (!empty($batchData['cutting_batch_id'])) {
                $existingStitching = Database::fetchOne(
                    "SELECT id, batch_number FROM stitching_batches WHERE cutting_batch_id = ? AND (is_active = 1 OR is_active IS NULL) AND status != 'CANCELLED'",
                    [(int)$batchData['cutting_batch_id']]
                );
                if ($existingStitching) {
                    throw new Exception("Validation Error: This Cutting Batch has already been assigned to Stitching Batch {$existingStitching['batch_number']}. Duplicate stitching is not allowed.");
                }
            }
            if (empty($batchData['cutting_batch_id']) && !empty($batchData['program_id'])) {
                $existingStitchingProg = Database::fetchOne(
                    "SELECT id, batch_number FROM stitching_batches WHERE program_id = ? AND cutting_batch_id IS NULL AND (is_active = 1 OR is_active IS NULL) AND status != 'CANCELLED'",
                    [(int)$batchData['program_id']]
                );
                if ($existingStitchingProg) {
                    throw new Exception("Validation Error: This Production Program has already been assigned to Stitching Batch {$existingStitchingProg['batch_number']}. Duplicate stitching is not allowed.");
                }
            }

            $batchId = StitchingBatch::create($batchData);

            foreach ($items as $item) {
                $itemStitchedQty = (int)($item['stitched_qty'] ?? 0);
                $itemWeight = (float)($item['weight'] ?? 0.00);
                $itemUnitWeight = isset($item['weight_per_piece']) ? (float)$item['weight_per_piece'] : ($itemStitchedQty > 0 ? round($itemWeight / $itemStitchedQty, 4) : 0.0000);

                StitchingItem::create([
                    'stitching_batch_id' => $batchId,
                    'variant_id'         => !empty($item['variant_id']) ? (int)$item['variant_id'] : null,
                    'category_id'        => !empty($item['category_id']) ? (int)$item['category_id'] : null,
                    'subcategory_id'     => !empty($item['subcategory_id']) ? (int)$item['subcategory_id'] : null,
                    'sub_subcategory_id' => !empty($item['sub_subcategory_id']) ? (int)$item['sub_subcategory_id'] : null,
                    'catalog_hierarchy'  => $item['catalog_hierarchy'] ?? null,
                    'size_name'          => $item['size_name'] ?? null,
                    'color_name'         => $item['color_name'] ?? null,
                    'received_qty'       => (int)($item['received_qty'] ?? 0),
                    'stitched_qty'       => $itemStitchedQty,
                    'weight_per_piece'   => $itemUnitWeight,
                    'weight'             => $itemWeight,
                    'base_price'         => (float)($item['base_price'] ?? 0.00),
                    'discount_price'     => (float)($item['discount_price'] ?? 0.00),
                    'rejected_qty'       => (int)($item['rejected_qty'] ?? 0),
                    'rework_qty'         => (int)($item['rework_qty'] ?? 0),
                ]);
            }

            StitchingBatch::recalculateTotals($batchId);
            AuditService::log('production', 'create', 'stitching_batch', $batchId, null, $batchData);
            Database::commit();
            return $batchId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Update Stitching Batch.
     */
    public static function updateStitchingBatch(int $id, array $batchData, array $items): bool {
        Database::beginTransaction();
        try {
            $existing = StitchingBatch::find($id);
            if (!$existing) {
                throw new Exception("Stitching batch not found: $id");
            }

            StitchingBatch::update($id, $batchData);

            StitchingItem::deleteByBatch($id);
            foreach ($items as $item) {
                $itemStitchedQty = (int)($item['stitched_qty'] ?? 0);
                $itemWeight = (float)($item['weight'] ?? 0.00);
                $itemUnitWeight = isset($item['weight_per_piece']) ? (float)$item['weight_per_piece'] : ($itemStitchedQty > 0 ? round($itemWeight / $itemStitchedQty, 4) : 0.0000);

                StitchingItem::create([
                    'stitching_batch_id' => $id,
                    'variant_id'         => !empty($item['variant_id']) ? (int)$item['variant_id'] : null,
                    'category_id'        => !empty($item['category_id']) ? (int)$item['category_id'] : null,
                    'subcategory_id'     => !empty($item['subcategory_id']) ? (int)$item['subcategory_id'] : null,
                    'sub_subcategory_id' => !empty($item['sub_subcategory_id']) ? (int)$item['sub_subcategory_id'] : null,
                    'catalog_hierarchy'  => $item['catalog_hierarchy'] ?? null,
                    'size_name'          => $item['size_name'] ?? null,
                    'color_name'         => $item['color_name'] ?? null,
                    'received_qty'       => (int)($item['received_qty'] ?? 0),
                    'stitched_qty'       => $itemStitchedQty,
                    'weight_per_piece'   => $itemUnitWeight,
                    'weight'             => $itemWeight,
                    'base_price'         => (float)($item['base_price'] ?? 0.00),
                    'discount_price'     => (float)($item['discount_price'] ?? 0.00),
                    'rejected_qty'       => (int)($item['rejected_qty'] ?? 0),
                    'rework_qty'         => (int)($item['rework_qty'] ?? 0),
                ]);
            }

            StitchingBatch::recalculateTotals($id);
            AuditService::log('production', 'edit', 'stitching_batch', $id, $existing, $batchData);

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Inspect & Update QC Batch.
     */
    public static function updateQC(int $id, array $batchData, array $items): bool {
        Database::beginTransaction();
        try {
            $existing = QCBatch::find($id);
            if (!$existing) {
                throw new Exception("QC batch not found: $id");
            }

            QCBatch::update($id, $batchData);

            QCItem::deleteByBatch($id);
            foreach ($items as $item) {
                QCItem::create([
                    'qc_batch_id'   => $id,
                    'variant_id'    => (int)$item['variant_id'],
                    'inspected_qty' => (int)($item['inspected_qty'] ?? 0),
                    'passed_qty'    => (int)($item['passed_qty'] ?? 0),
                    'rejected_qty'  => (int)($item['rejected_qty'] ?? 0),
                    'rework_qty'    => (int)($item['rework_qty'] ?? 0),
                    'defect_notes'  => $item['defect_notes'] ?? null,
                ]);
            }

            QCBatch::recalculateTotals($id);
            AuditService::log('production', 'edit', 'qc_batch', $id, $existing, $batchData);

            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Resolve approved (and optionally rework) QR tags by QC item, including legacy label sequence tags.
     */
    private static function getApprovedQCPieceTags(int $qcBatchId, bool $includeRework = false): array {
        if ($qcBatchId <= 0) {
            return [];
        }

        $qcItems = QCBatch::getItems($qcBatchId);
        $batch = Database::fetchOne("SELECT pieces_data FROM qc_batches WHERE id = ?", [$qcBatchId]);
        $rawPieces = (string)($batch['pieces_data'] ?? '');
        $piecesData = json_decode($rawPieces, true);
        if (!is_array($piecesData)) {
            $piecesData = json_decode(html_entity_decode($rawPieces, ENT_QUOTES, 'UTF-8'), true);
        }
        if (!is_array($piecesData)) {
            $piecesData = json_decode(stripslashes($rawPieces), true);
        }

        $allowedStatuses = $includeRework ? ['APPROVED', 'REWORK'] : ['APPROVED'];
        $savedApprovedByItem = [];
        if (is_array($piecesData)) {
            foreach ($piecesData as $piece) {
                if (!is_array($piece) || !in_array(strtoupper((string)($piece['status'] ?? '')), $allowedStatuses, true)) {
                    continue;
                }
                $itemId = (int)($piece['item_id'] ?? 0);
                $tagCode = trim((string)($piece['tag_code'] ?? ''));
                if ($itemId > 0 && $tagCode !== '') {
                    $savedApprovedByItem[$itemId][] = $tagCode;
                }
            }
        }

        $approvedByItem = [];
        foreach ($qcItems as $item) {
            $itemId = (int)$item['id'];
            $tags = array_values(array_unique($savedApprovedByItem[$itemId] ?? []));
            if (empty($tags)) {
                $fallbackTag = trim((string)($item['tag_code'] ?? ''));
                if ($fallbackTag !== '') {
                    $tags[] = $fallbackTag;
                }
            }
            $approvedByItem[$itemId] = [
                'variant_id' => (int)($item['variant_id'] ?? 0),
                'tags' => $tags,
            ];
        }

        return $approvedByItem;
    }

    public static function getQCPieceTagPositions(int $qcBatchId): array {
        $approvedByItem = self::getApprovedQCPieceTags($qcBatchId);
        $items = QCBatch::getItems($qcBatchId);
        $positions = [];
        $pieceNo = 0;
        foreach ($items as $item) {
            $itemId = (int)$item['id'];
            $passedQty = max(0, (int)($item['passed_qty'] ?? 0));
            $tags = $approvedByItem[$itemId]['tags'] ?? [];
            for ($pieceIndex = 0; $pieceIndex < $passedQty; $pieceIndex++) {
                $pieceNo++;
                if (!empty($tags[$pieceIndex])) {
                    $positions[strtoupper(trim((string)$tags[$pieceIndex]))] = $pieceNo;
                }
            }
        }

        return $positions;
    }

    public static function getAvailableQCPieceTags(int $qcBatchId, bool $includeRework = false): array {
        if ($qcBatchId <= 0) {
            return [];
        }

        $approvedByItem = self::getApprovedQCPieceTags($qcBatchId, $includeRework);
        $legacyPackedByVariant = [];
        $assignedTagsByVariant = [];
        $previousRows = Database::fetchAll(
            "SELECT pbi.variant_id, pbi.quantity, pbi.piece_tags
             FROM production_batch_items pbi
             JOIN production_batches pb ON pb.id = pbi.production_batch_id
             WHERE pb.qc_batch_id = ? AND pb.status != 'CANCELLED'
             ORDER BY pb.id ASC, pbi.id ASC",
            [$qcBatchId]
        );
        foreach ($previousRows as $row) {
            $variantId = (int)$row['variant_id'];
            $tags = json_decode((string)($row['piece_tags'] ?? ''), true);
            if (is_array($tags) && !empty($tags)) {
                foreach ($tags as $tag) {
                    $tag = trim((string)$tag);
                    if ($tag !== '') {
                        $assignedTagsByVariant[$variantId][strtoupper($tag)] = true;
                    }
                }
            } else {
                $legacyPackedByVariant[$variantId] = ($legacyPackedByVariant[$variantId] ?? 0) + (int)$row['quantity'];
            }
        }

        $deletedRows = Database::fetchAll("SELECT code FROM production_deleted_label_codes");
        $deletedTags = array_fill_keys(array_map(
            static fn(array $row): string => strtoupper(trim((string)$row['code'])),
            $deletedRows
        ), true);

        // Also exclude pieces already billed in POS Billing
        $billedRows = Database::fetchAll("SELECT tag_code FROM production_bill_item_tags");
        $billedTags = array_fill_keys(array_map(
            static fn(array $row): string => strtoupper(trim((string)$row['tag_code'])),
            $billedRows
        ), true);

        $availableByItem = [];
        foreach ($approvedByItem as $itemId => $itemData) {
            $variantId = $itemData['variant_id'];
            $legacySkip = $legacyPackedByVariant[$variantId] ?? 0;
            $available = [];
            foreach ($itemData['tags'] as $tag) {
                if ($legacySkip > 0) {
                    $legacySkip--;
                    continue;
                }
                $upperTag = strtoupper($tag);
                if (empty($assignedTagsByVariant[$variantId][$upperTag]) && empty($deletedTags[$upperTag]) && empty($billedTags[$upperTag])) {
                    $available[] = $tag;
                }
            }
            $legacyPackedByVariant[$variantId] = $legacySkip;
            $availableByItem[$itemId] = $available;
        }

        return $availableByItem;
    }

    public static function getDeletedQCPieceCounts(int $qcBatchId, array $deletedCodes = []): array {
        if ($qcBatchId <= 0) {
            return [];
        }

        $approvedByItem = self::getApprovedQCPieceTags($qcBatchId);
        $deletedTags = array_fill_keys(array_map(
            static fn($code): string => strtoupper(trim((string)$code)),
            $deletedCodes
        ), true);
        $deletedCounts = [];

        foreach (QCBatch::getItems($qcBatchId) as $item) {
            $itemId = (int)$item['id'];
            $tags = $approvedByItem[$itemId]['tags'] ?? [];

            $deletedCounts[$itemId] = count(array_filter(
                $tags,
                static fn(string $tag): bool => isset($deletedTags[strtoupper($tag)])
            ));
        }

        return $deletedCounts;
    }

    /**
     * Create Production Batch (Finished Goods Packing).
     */
    public static function createProductionBatch(array $batchData, array $items, int $userId): int {
        Database::beginTransaction();
        try {
            $includeRework = !empty($batchData['include_rework']);
            $primaryQcId = !empty($batchData['qc_batch_id']) ? (int)$batchData['qc_batch_id'] : 0;
            
            $additionalQcIds = [];
            if (!empty($batchData['additional_qc_batch_ids'])) {
                if (is_array($batchData['additional_qc_batch_ids'])) {
                    $additionalQcIds = array_map('intval', $batchData['additional_qc_batch_ids']);
                } else {
                    $decoded = json_decode((string)$batchData['additional_qc_batch_ids'], true);
                    if (is_array($decoded)) {
                        $additionalQcIds = array_map('intval', $decoded);
                    } else {
                        $additionalQcIds = array_map('intval', explode(',', (string)$batchData['additional_qc_batch_ids']));
                    }
                }
            }
            $allQcIds = array_values(array_filter(array_unique(array_merge($primaryQcId > 0 ? [$primaryQcId] : [], $additionalQcIds))));

            if (!empty($allQcIds)) {
                $availableTagsByItem = [];
                $qcItemsById = [];
                $totalCombinedPool = 0;
                $totalCombinedPacked = 0;

                foreach ($allQcIds as $qId) {
                    $tagsForBatch = self::getAvailableQCPieceTags($qId, $includeRework);
                    foreach ($tagsForBatch as $itemId => $tagList) {
                        $availableTagsByItem[$itemId] = array_values(array_unique(array_merge($availableTagsByItem[$itemId] ?? [], $tagList)));
                    }
                    foreach (QCBatch::getItems($qId) as $qcItem) {
                        $qcItemsById[(int)$qcItem['id']] = $qcItem;
                    }

                    $qPassed = (int)(Database::fetchOne("SELECT COALESCE(SUM(passed_qty), 0) as total FROM qc_items WHERE qc_batch_id = ?", [$qId])['total'] ?? 0);
                    if ($qPassed <= 0) {
                        $qcRow = QCBatch::find($qId);
                        $qPassed = (int)($qcRow['passed_qty'] ?? 0);
                    }

                    $qRework = 0;
                    if ($includeRework) {
                        $qRework = (int)(Database::fetchOne("SELECT COALESCE(SUM(rework_qty), 0) as total FROM qc_items WHERE qc_batch_id = ?", [$qId])['total'] ?? 0);
                        if ($qRework <= 0) {
                            $qcRow = $qcRow ?? QCBatch::find($qId);
                            $qRework = (int)($qcRow['rework_qty'] ?? 0);
                        }
                    }

                    $qPacked = (int)(Database::fetchOne(
                        "SELECT COALESCE(SUM(pbi.quantity), 0) as total
                         FROM production_batch_items pbi
                         JOIN production_batches pb ON pbi.production_batch_id = pb.id
                         WHERE (pb.qc_batch_id = ? OR pb.additional_qc_batch_ids LIKE ?) AND pb.status != 'CANCELLED'",
                        [$qId, '%' . $qId . '%']
                    )['total'] ?? 0);

                    $totalCombinedPool += ($qPassed + $qRework);
                    $totalCombinedPacked += $qPacked;
                }

                $remainingQty = max(0, $totalCombinedPool - $totalCombinedPacked);

                $requestedTags = [];
                foreach ($items as &$item) {
                    $qty = (int)($item['quantity'] ?? 0);
                    $itemId = (int)($item['qc_item_id'] ?? 0);
                    $tags = array_values(array_unique(array_filter(array_map(
                        static fn($tag) => trim((string)$tag),
                        is_array($item['piece_tags'] ?? null) ? $item['piece_tags'] : []
                    ), static fn($tag) => $tag !== '')));
                    $item['piece_tags'] = $tags;

                    if ($qty <= 0 || empty($availableTagsByItem[$itemId])) {
                        if (!empty($tags)) {
                            throw new Exception('Selected QR codes are not available for this QC item.');
                        }
                        continue;
                    }
                    if (count($tags) !== $qty) {
                        throw new Exception("Select exactly {$qty} approved QR code(s) for each packed variant.");
                    }

                    $qcItem = $qcItemsById[$itemId] ?? null;
                    if (!$qcItem || (int)($qcItem['variant_id'] ?? 0) !== (int)$item['variant_id']) {
                        throw new Exception('The selected QC item does not match the packed variant.');
                    }
                    $availableSet = array_fill_keys($availableTagsByItem[$itemId], true);
                    foreach ($tags as $tag) {
                        if (empty($availableSet[$tag]) || isset($requestedTags[$tag])) {
                            throw new Exception("QR code {$tag} is no longer available for packing. Refresh the page and select available codes.");
                        }
                        $requestedTags[$tag] = true;
                    }
                }
                unset($item);

                $requestPackingQty = 0;
                foreach ($items as $item) {
                    $requestPackingQty += (int)($item['quantity'] ?? 0);
                }

                if ($remainingQty <= 0) {
                    $batchLabels = implode(', ', array_map(fn($id) => '#' . $id, $allQcIds));
                    throw new Exception("Validation Error: All garments in selected QC Batch(es) {$batchLabels} have already been packed into finished batches.");
                }

                if ($requestPackingQty > $remainingQty) {
                    $batchLabels = implode(', ', array_map(fn($id) => '#' . $id, $allQcIds));
                    throw new Exception("Validation Error: Cannot pack {$requestPackingQty} pcs. Only {$remainingQty} pcs remain available across selected QC Batch(es) {$batchLabels}.");
                }
            }

            if (empty($batchData['batch_number'])) {
                $batchData['batch_number'] = self::generateSequenceNumber('production_batches', 'batch_number', 'BAT');
            }
            $batchData['prepared_by'] = $userId;

            $totalQty = 0;
            foreach ($items as $item) {
                $totalQty += (int)($item['quantity'] ?? 0);
            }
            $batchData['total_qty'] = $totalQty;
            if (!empty($additionalQcIds)) {
                $batchData['additional_qc_batch_ids'] = $additionalQcIds;
                $batchData['is_multi_qc'] = 1;
            }

            $batchId = ProductionBatch::create($batchData);

            foreach ($items as $item) {
                if ((int)($item['quantity'] ?? 0) > 0) {
                    ProductionBatchItem::create([
                        'production_batch_id' => $batchId,
                        'variant_id'          => (int)$item['variant_id'],
                        'quantity'            => (int)$item['quantity'],
                        'piece_tags'          => $item['piece_tags'] ?? [],
                    ]);
                }
            }

            AuditService::log('production', 'create', 'production_batch', $batchId, null, $batchData);
            Database::commit();
            return $batchId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Approve Production Batch.
     */
    public static function approveProductionBatch(int $id, int $userId): bool {
        $batch = ProductionBatch::find($id);
        if (!$batch) {
            throw new Exception("Batch not found: $id");
        }
        if ($batch['status'] === 'DISPATCHED' || $batch['status'] === 'RECEIVED') {
            throw new Exception("Batch {$batch['batch_number']} has already been dispatched and cannot be approved again.");
        }
        if ($batch['status'] === 'APPROVED') {
            throw new Exception("Batch {$batch['batch_number']} is already approved.");
        }

        $result = ProductionBatch::approve($id, $userId);
        if ($result) {
            // Update program completed quantity
            ProductionProgram::recalculateCompletedQty((int)$batch['program_id']);
            AuditService::log('production', 'approve', 'production_batch', $id, ['status' => $batch['status']], ['status' => 'APPROVED']);
        }
        return $result;
    }

    /**
     * Create Outward & Dispatch for Finished Batch(es) — supports multiple batch selection.
     */
    public static function createOutward(array $outwardData, int $userId): int {
        Database::beginTransaction();
        try {
            $batchIds = [];
            if (!empty($outwardData['production_batch_ids']) && is_array($outwardData['production_batch_ids'])) {
                foreach ($outwardData['production_batch_ids'] as $bid) {
                    $bid = (int)$bid;
                    if ($bid > 0 && !in_array($bid, $batchIds, true)) {
                        $batchIds[] = $bid;
                    }
                }
            }
            if (empty($batchIds) && !empty($outwardData['production_batch_id'])) {
                $batchIds[] = (int)$outwardData['production_batch_id'];
            }

            if (empty($batchIds)) {
                throw new Exception("Please select at least one production batch to dispatch.");
            }

            $primaryBatchId = $batchIds[0];
            $batches = [];
            $totalQuantity = 0;
            $totalBoxes = 0;
            $destinationWhId = null;
            $productionUnitId = null;

            foreach ($batchIds as $bId) {
                $batch = ProductionBatch::find($bId);
                if (!$batch) {
                    throw new Exception("Production batch #{$bId} not found.");
                }
                if ($batch['status'] === 'DISPATCHED' || $batch['status'] === 'RECEIVED') {
                    throw new Exception("Batch {$batch['batch_number']} has already been dispatched and cannot be dispatched again.");
                }
                if ($batch['status'] !== 'APPROVED') {
                    throw new Exception("Only APPROVED batches can be dispatched. Batch {$batch['batch_number']} status is: {$batch['status']}.");
                }

                // Check if outward record already exists for this batch
                $existingOutward = Database::fetchOne("
                    SELECT po.id, po.outward_number 
                    FROM production_outwards po 
                    WHERE po.production_batch_id = ? 
                       OR EXISTS (SELECT 1 FROM production_outward_batches pob WHERE pob.production_outward_id = po.id AND pob.production_batch_id = ?)
                ", [$bId, $bId]);
                if ($existingOutward) {
                    throw new Exception("Batch {$batch['batch_number']} has already been dispatched under Outward #{$existingOutward['outward_number']}.");
                }

                if ($destinationWhId === null) {
                    $destinationWhId = (int)$batch['destination_warehouse_id'];
                } elseif ($destinationWhId !== (int)$batch['destination_warehouse_id']) {
                    throw new Exception("All selected batches must be assigned to the same destination warehouse to dispatch together in one vehicle.");
                }

                if ($productionUnitId === null && !empty($batch['production_unit_id'])) {
                    $productionUnitId = (int)$batch['production_unit_id'];
                }

                $bQty = (int)($batch['total_qty'] ?: ($batch['quantity'] ?: 0));
                $bBoxes = max(1, (int)($batch['box_count'] ?: 1));
                $totalQuantity += $bQty;
                $totalBoxes += $bBoxes;
                $batches[] = $batch;
            }

            if (empty($outwardData['outward_number'])) {
                $outwardData['outward_number'] = self::generateSequenceNumber('production_outwards', 'outward_number', 'OUT');
            }

            $isMulti = count($batchIds) > 1 ? 1 : 0;
            $batchNumbers = array_column($batches, 'batch_number');
            $multiNote = $isMulti ? ('[Multi-Batch Mixed Outward: ' . implode(', ', $batchNumbers) . ' (' . $totalQuantity . ' pcs)]') : '';
            $finalNotes = trim(($outwardData['notes'] ?? '') . ($multiNote ? "\n" . $multiNote : ''));

            $insertData = [
                'concern_id'          => currentConcernId(),
                'production_batch_id' => $primaryBatchId,
                'batch_ids'           => json_encode($batchIds),
                'is_multi_batch'      => $isMulti,
                'warehouse_id'        => $destinationWhId,
                'production_unit_id'  => $productionUnitId,
                'quantity'            => $totalQuantity,
                'total_quantity'      => $totalQuantity,
                'total_boxes'         => $totalBoxes,
                'outward_number'      => $outwardData['outward_number'],
                'dispatch_date'       => !empty($outwardData['dispatch_date']) ? $outwardData['dispatch_date'] : date('Y-m-d H:i:s'),
                'vehicle_number'      => trim($outwardData['vehicle_number'] ?? ''),
                'driver_name'         => trim($outwardData['driver_name'] ?? ''),
                'driver_contact'      => trim($outwardData['driver_contact'] ?? ''),
                'transporter_name'    => trim($outwardData['transporter_name'] ?? ''),
                'lr_number'           => trim($outwardData['lr_number'] ?? ''),
                'notes'               => $finalNotes,
                'dispatched_by'       => $userId,
                'created_by'          => $userId,
                'status'              => 'DISPATCHED',
            ];

            $outwardId = ProductionOutward::create($insertData);

            // Record each batch in production_outward_batches and update batch status to DISPATCHED
            foreach ($batches as $b) {
                $bId = (int)$b['id'];
                $bQty = (int)($b['total_qty'] ?: ($b['quantity'] ?: 0));
                $bBoxes = max(1, (int)($b['box_count'] ?: 1));
                Database::execute(
                    "INSERT INTO production_outward_batches (production_outward_id, production_batch_id, total_qty, box_count) VALUES (?, ?, ?, ?)",
                    [$outwardId, $bId, $bQty, $bBoxes]
                );
                Database::execute(
                    "UPDATE production_batches SET status = 'DISPATCHED', production_outward_id = ?, updated_at = NOW() WHERE id = ?",
                    [$outwardId, $bId]
                );

                // Move finished stock out of production unit upon outward dispatch
                $bItems = ProductionBatch::getItems($bId);
                $pUnitId = $productionUnitId ?: (!empty($b['production_unit_id']) ? (int)$b['production_unit_id'] : 0);
                if ($pUnitId <= 0 && !empty($b['program_id'])) {
                    $progRow = Database::fetchOne("SELECT production_unit_id FROM production_programs WHERE id = ?", [(int)$b['program_id']]);
                    $pUnitId = (int)($progRow['production_unit_id'] ?? 0);
                }
                if ($pUnitId <= 0) {
                    $pUnitId = (int)(Database::fetchOne("SELECT id FROM production_units WHERE is_active = 1 LIMIT 1")['id'] ?? 1);
                }

                foreach ($bItems as $it) {
                    $vId = (int)($it['variant_id'] ?? 0);
                    $qty = (float)($it['quantity'] ?? 0);
                    if ($vId > 0 && $qty > 0 && $pUnitId > 0) {
                        try {
                            $curBal = StockService::getBalance($vId, 'PRODUCTION_UNIT', $pUnitId, 'AVAILABLE');
                            if ($curBal < $qty) {
                                StockService::increase(
                                    $vId,
                                    'PRODUCTION_UNIT',
                                    $pUnitId,
                                    'AVAILABLE',
                                    ($qty - $curBal),
                                    'QC_INSPECTION_PASSED',
                                    'production_batches',
                                    $bId,
                                    $userId,
                                    "Stock adjustment prior to outward dispatch for Batch #{$b['batch_number']}"
                                );
                            }
                            StockService::decrease(
                                $vId,
                                'PRODUCTION_UNIT',
                                $pUnitId,
                                'AVAILABLE',
                                $qty,
                                'PRODUCTION_OUTWARD',
                                'production_outwards',
                                $outwardId,
                                $userId,
                                "Dispatched under Outward #{$outwardData['outward_number']} for Batch #{$b['batch_number']}"
                            );
                        } catch (Throwable $stEx) {
                            error_log("StockService production outward note: " . $stEx->getMessage());
                        }
                    }
                }
            }

            AuditService::log('production', 'create', 'production_outward', $outwardId, null, [
                'outward_number' => $outwardData['outward_number'],
                'batch_ids'      => $batchIds,
                'total_quantity' => $totalQuantity,
                'total_boxes'    => $totalBoxes,
                'is_multi_batch' => $isMulti,
            ]);

            Database::commit();
            return $outwardId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Create Outward & Dispatch directly from a B2B Company POS Bill (bypassing manual Batch UI).
     */
    public static function createOutwardFromBill(int $billId, array $outwardData, int $userId): int {
        Database::ensureColumn('production_outwards', 'production_bill_id', 'INT NULL DEFAULT NULL');
        try {
            Database::execute("ALTER TABLE production_batches MODIFY program_id INT(10) UNSIGNED NULL DEFAULT NULL");
        } catch (Throwable $e) {
            try {
                Database::execute("ALTER TABLE production_batches MODIFY program_id INT NULL DEFAULT NULL");
            } catch (Throwable $e2) {}
        }

        Database::beginTransaction();
        try {
            $bill = Database::fetchOne("SELECT * FROM production_bills WHERE id = ? FOR UPDATE", [$billId]);
            if (!$bill) {
                throw new Exception("Company bill #{$billId} not found.");
            }
            if (strtoupper((string)($bill['buyer_type'] ?? '')) !== 'COMPANY') {
                throw new Exception("Only B2B Company bills can be moved directly to Outward.");
            }

            $existingBatch = Database::fetchOne("SELECT id FROM production_batches WHERE production_bill_id = ? LIMIT 1", [$billId]);
            $existingOutward = Database::fetchOne("SELECT id, outward_number FROM production_outwards WHERE production_bill_id = ? LIMIT 1", [$billId]);
            if ($existingBatch || $existingOutward) {
                throw new Exception("Bill " . ($bill['bill_number'] ?? "#{$billId}") . " has already been moved to Outward.");
            }

            $warehouseId = (int)($outwardData['warehouse_id'] ?? 0);
            if ($warehouseId <= 0) {
                throw new Exception("Please select a Destination Warehouse.");
            }
            $wh = Database::fetchOne("SELECT id, name FROM warehouses WHERE id = ? AND is_active = 1", [$warehouseId]);
            if (!$wh) {
                throw new Exception("Selected Destination Warehouse is invalid or inactive.");
            }

            $vehicleNumber = trim((string)($outwardData['vehicle_number'] ?? ''));
            if ($vehicleNumber === '') {
                throw new Exception("Please enter Vehicle / Transport Number or Courier reference.");
            }

            $billItems = Database::fetchAll(
                "SELECT pbi.*, qi.qc_batch_id, qb.program_id
                 FROM production_bill_items pbi
                 LEFT JOIN qc_items qi ON qi.id = pbi.qc_item_id
                 LEFT JOIN qc_batches qb ON qb.id = qi.qc_batch_id
                 WHERE pbi.bill_id = ?
                 ORDER BY pbi.id ASC",
                [$billId]
            );
            if (empty($billItems)) {
                throw new Exception("This bill has no scanned items to outward.");
            }

            $tagRows = Database::fetchAll("SELECT bill_item_id, tag_code FROM production_bill_item_tags WHERE bill_id = ? ORDER BY id ASC", [$billId]);
            $tagsByItem = [];
            foreach ($tagRows as $tr) {
                $tagsByItem[(int)$tr['bill_item_id']][] = trim((string)$tr['tag_code']);
            }

            $totalQty = 0;
            $programId = null;
            $qcBatchId = null;
            foreach ($billItems as $bi) {
                $totalQty += (int)($bi['quantity'] ?? 0);
                if ($programId === null && !empty($bi['program_id'])) {
                    $programId = (int)$bi['program_id'];
                }
                if ($qcBatchId === null && !empty($bi['qc_batch_id'])) {
                    $qcBatchId = (int)$bi['qc_batch_id'];
                }
            }

            $boxCount = max(1, (int)($outwardData['total_boxes'] ?? 1));
            $concernId = !empty($outwardData['concern_id']) ? (int)$outwardData['concern_id'] : (!empty($bill['concern_id']) ? (int)$bill['concern_id'] : currentConcernId());
            $pUnitId = !empty($bill['production_unit_id']) ? (int)$bill['production_unit_id'] : (int)(Database::fetchOne("SELECT id FROM production_units WHERE is_active = 1 LIMIT 1")['id'] ?? 1);

            if ($programId === null) {
                $progCol = Database::fetchOne("SHOW COLUMNS FROM production_batches LIKE 'program_id'");
                if ($progCol && strtoupper((string)($progCol['Null'] ?? '')) === 'NO') {
                    $fallbackProg = Database::fetchOne("SELECT id FROM production_programs ORDER BY id DESC LIMIT 1");
                    $programId = !empty($fallbackProg['id']) ? (int)$fallbackProg['id'] : 1;
                }
            }

            // Create internal tracking record in production_batches so Warehouse Inward continues to work seamlessly
            $internalBatchNumber = self::generateSequenceNumber('production_batches', 'batch_number', 'BAT');
            Database::execute(
                "INSERT INTO production_batches
                 (concern_id, batch_number, production_bill_id, program_id, qc_batch_id, is_multi_qc, total_qty, box_count, destination_warehouse_id, status, prepared_by, approved_by, approved_at, notes)
                 VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, 'DISPATCHED', ?, ?, NOW(), ?)",
                [
                    $concernId,
                    $internalBatchNumber,
                    $billId,
                    $programId,
                    $qcBatchId,
                    $totalQty,
                    $boxCount,
                    $warehouseId,
                    $userId,
                    $userId,
                    'Direct outward from Bill ' . ($bill['bill_number'] ?? ('#' . $billId)),
                ]
            );
            $internalBatchId = (int)Database::lastInsertId();

            foreach ($billItems as $bi) {
                $biId = (int)$bi['id'];
                $vId = (int)($bi['variant_id'] ?? 0);
                $qty = (int)($bi['quantity'] ?? 0);
                $tags = $tagsByItem[$biId] ?? [];
                if ($qty > 0 && $vId > 0) {
                    ProductionBatchItem::create([
                        'production_batch_id' => $internalBatchId,
                        'variant_id'          => $vId,
                        'quantity'            => $qty,
                        'piece_tags'          => $tags,
                    ]);
                }
            }

            $outwardNumber = !empty($outwardData['outward_number'])
                ? (string)$outwardData['outward_number']
                : self::generateSequenceNumber('production_outwards', 'outward_number', 'OUT');

            $outwardId = ProductionOutward::create([
                'concern_id'          => $concernId,
                'production_bill_id'  => $billId,
                'production_batch_id' => $internalBatchId,
                'batch_ids'           => json_encode([$internalBatchId]),
                'is_multi_batch'      => 0,
                'warehouse_id'        => $warehouseId,
                'production_unit_id'  => $pUnitId,
                'quantity'            => $totalQty,
                'total_quantity'      => $totalQty,
                'total_boxes'         => $boxCount,
                'outward_number'      => $outwardNumber,
                'dispatch_date'       => !empty($outwardData['dispatch_date']) ? $outwardData['dispatch_date'] : date('Y-m-d H:i:s'),
                'vehicle_number'      => $vehicleNumber,
                'driver_name'         => trim((string)($outwardData['driver_name'] ?? '')),
                'driver_contact'      => trim((string)($outwardData['driver_contact'] ?? '')),
                'transporter_name'    => trim((string)($outwardData['transporter_name'] ?? '')),
                'lr_number'           => trim((string)($outwardData['lr_number'] ?? '')),
                'notes'               => trim((string)($outwardData['notes'] ?? '')),
                'staff_id'            => !empty($outwardData['staff_id']) ? (int)$outwardData['staff_id'] : ($userId ?: null),
                'staff_name'          => !empty($outwardData['staff_name']) ? trim((string)$outwardData['staff_name']) : null,
                'dispatched_by'       => $userId,
                'created_by'          => $userId,
                'status'              => 'DISPATCHED',
            ]);

            Database::execute("UPDATE production_outwards SET production_bill_id = ? WHERE id = ?", [$billId, $outwardId]);
            Database::execute(
                "INSERT INTO production_outward_batches (production_outward_id, production_batch_id, total_qty, box_count) VALUES (?, ?, ?, ?)",
                [$outwardId, $internalBatchId, $totalQty, $boxCount]
            );
            Database::execute(
                "UPDATE production_batches SET production_outward_id = ?, updated_at = NOW() WHERE id = ?",
                [$outwardId, $internalBatchId]
            );

            // Inventory stock was already deducted when the POS Bill was created (persistBill)

            AuditService::log('production', 'create', 'production_outward', $outwardId, null, [
                'outward_number' => $outwardNumber,
                'bill_id'        => $billId,
                'bill_number'    => $bill['bill_number'] ?? null,
                'total_quantity' => $totalQty,
                'total_boxes'    => $boxCount,
            ]);

            Database::commit();
            return $outwardId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Create Outward & Dispatch directly from selected/scanned products without a POS Bill.
     */
    public static function createDirectOutward(array $itemsPayload, array $outwardData, int $userId): int {
        Database::ensureColumn('production_outwards', 'production_bill_id', 'INT NULL DEFAULT NULL');
        Database::ensureColumn('production_outwards', 'is_direct_outward', 'TINYINT(1) NOT NULL DEFAULT 0');
        try {
            Database::execute("ALTER TABLE production_batches MODIFY program_id INT(10) UNSIGNED NULL DEFAULT NULL");
        } catch (Throwable $e) {
            try {
                Database::execute("ALTER TABLE production_batches MODIFY program_id INT NULL DEFAULT NULL");
            } catch (Throwable $e2) {}
        }

        Database::beginTransaction();
        try {
            $warehouseId = (int)($outwardData['warehouse_id'] ?? 0);
            if ($warehouseId <= 0) {
                throw new Exception("Please select a Destination Warehouse / Concern.");
            }
            $wh = Database::fetchOne("SELECT id, name, concern_id FROM warehouses WHERE id = ? AND is_active = 1", [$warehouseId]);
            if (!$wh) {
                throw new Exception("Selected Destination Warehouse is invalid or inactive.");
            }

            $vehicleNumber = trim((string)($outwardData['vehicle_number'] ?? ''));
            if ($vehicleNumber === '') {
                throw new Exception("Please enter Vehicle / Transport Number or Courier reference.");
            }

            $cleanItems = [];
            $totalQty = 0;
            $firstProgramId = null;
            $firstQcBatchId = null;

            foreach ($itemsPayload as $rawIt) {
                $vId = (int)($rawIt['variant_id'] ?? 0);
                $qcItemId = (int)($rawIt['qc_item_id'] ?? 0);
                $qty = max(0, (int)($rawIt['quantity'] ?? 0));
                $rawTags = is_array($rawIt['tags'] ?? null) ? $rawIt['tags'] : [];
                $tags = array_values(array_unique(array_filter(array_map(
                    static fn($t): string => trim((string)$t),
                    $rawTags
                ))));
                if ($qty <= 0 && !empty($tags)) {
                    $qty = count($tags);
                }
                if ($vId <= 0 || $qty <= 0) {
                    continue;
                }
                if ($qcItemId > 0 && ($firstProgramId === null || $firstQcBatchId === null)) {
                    $qcMeta = Database::fetchOne(
                        "SELECT qi.qc_batch_id, qb.program_id FROM qc_items qi JOIN qc_batches qb ON qb.id = qi.qc_batch_id WHERE qi.id = ?",
                        [$qcItemId]
                    );
                    if ($qcMeta) {
                        if ($firstQcBatchId === null && !empty($qcMeta['qc_batch_id'])) $firstQcBatchId = (int)$qcMeta['qc_batch_id'];
                        if ($firstProgramId === null && !empty($qcMeta['program_id'])) $firstProgramId = (int)$qcMeta['program_id'];
                    }
                }
                $cleanItems[] = [
                    'variant_id' => $vId,
                    'qc_item_id' => $qcItemId,
                    'quantity'   => $qty,
                    'tags'       => $tags,
                ];
                $totalQty += $qty;
            }

            if (empty($cleanItems) || $totalQty <= 0) {
                throw new Exception("Please add at least one product with quantity greater than 0 to outward.");
            }

            $concernId = !empty($outwardData['concern_id']) ? (int)$outwardData['concern_id'] : (currentConcernId() ?: 1);
            $unitRow = Database::fetchOne(
                "SELECT id FROM production_units WHERE is_active = 1 AND (? <= 0 OR COALESCE(concern_id, 1) = ?) ORDER BY id ASC LIMIT 1",
                [$concernId, $concernId]
            );
            if (!$unitRow) {
                $unitRow = Database::fetchOne("SELECT id FROM production_units WHERE is_active = 1 ORDER BY id ASC LIMIT 1");
            }
            $pUnitId = !empty($unitRow['id']) ? (int)$unitRow['id'] : 1;

            if ($firstProgramId === null) {
                $progCol = Database::fetchOne("SHOW COLUMNS FROM production_batches LIKE 'program_id'");
                if ($progCol && strtoupper((string)($progCol['Null'] ?? '')) === 'NO') {
                    $fallbackProg = Database::fetchOne("SELECT id FROM production_programs ORDER BY id DESC LIMIT 1");
                    $firstProgramId = !empty($fallbackProg['id']) ? (int)$fallbackProg['id'] : 1;
                }
            }

            $boxCount = max(1, (int)($outwardData['total_boxes'] ?? 1));
            $internalBatchNumber = self::generateSequenceNumber('production_batches', 'batch_number', 'BAT');
            $userNotes = trim((string)($outwardData['notes'] ?? ''));
            $batchNotes = 'Direct product outward (No POS Bill)' . ($userNotes !== '' ? ' — ' . $userNotes : '');

            Database::execute(
                "INSERT INTO production_batches
                 (concern_id, batch_number, production_bill_id, program_id, qc_batch_id, is_multi_qc, total_qty, box_count, destination_warehouse_id, status, prepared_by, approved_by, approved_at, notes)
                 VALUES (?, ?, NULL, ?, ?, 0, ?, ?, ?, 'DISPATCHED', ?, ?, NOW(), ?)",
                [
                    $concernId,
                    $internalBatchNumber,
                    $firstProgramId,
                    $firstQcBatchId,
                    $totalQty,
                    $boxCount,
                    $warehouseId,
                    $userId,
                    $userId,
                    $batchNotes,
                ]
            );
            $internalBatchId = (int)Database::lastInsertId();

            foreach ($cleanItems as $ci) {
                ProductionBatchItem::create([
                    'production_batch_id' => $internalBatchId,
                    'variant_id'          => $ci['variant_id'],
                    'quantity'            => $ci['quantity'],
                    'piece_tags'          => $ci['tags'],
                ]);
            }

            $outwardNumber = !empty($outwardData['outward_number'])
                ? (string)$outwardData['outward_number']
                : self::generateSequenceNumber('production_outwards', 'outward_number', 'OUT');

            $outwardId = ProductionOutward::create([
                'concern_id'          => $concernId,
                'production_bill_id'  => null,
                'production_batch_id' => $internalBatchId,
                'batch_ids'           => json_encode([$internalBatchId]),
                'is_multi_batch'      => 0,
                'warehouse_id'        => $warehouseId,
                'production_unit_id'  => $pUnitId,
                'quantity'            => $totalQty,
                'total_quantity'      => $totalQty,
                'total_boxes'         => $boxCount,
                'outward_number'      => $outwardNumber,
                'dispatch_date'       => !empty($outwardData['dispatch_date']) ? $outwardData['dispatch_date'] : date('Y-m-d H:i:s'),
                'vehicle_number'      => $vehicleNumber,
                'driver_name'         => trim((string)($outwardData['driver_name'] ?? '')),
                'driver_contact'      => trim((string)($outwardData['driver_contact'] ?? '')),
                'transporter_name'    => trim((string)($outwardData['transporter_name'] ?? '')),
                'lr_number'           => trim((string)($outwardData['lr_number'] ?? '')),
                'notes'               => $userNotes,
                'staff_id'            => !empty($outwardData['staff_id']) ? (int)$outwardData['staff_id'] : ($userId ?: null),
                'staff_name'          => !empty($outwardData['staff_name']) ? trim((string)$outwardData['staff_name']) : null,
                'dispatched_by'       => $userId,
                'created_by'          => $userId,
                'status'              => 'DISPATCHED',
            ]);

            Database::execute("UPDATE production_outwards SET production_bill_id = NULL, is_direct_outward = 1 WHERE id = ?", [$outwardId]);
            Database::execute(
                "INSERT INTO production_outward_batches (production_outward_id, production_batch_id, total_qty, box_count) VALUES (?, ?, ?, ?)",
                [$outwardId, $internalBatchId, $totalQty, $boxCount]
            );
            Database::execute(
                "UPDATE production_batches SET production_outward_id = ?, updated_at = NOW() WHERE id = ?",
                [$outwardId, $internalBatchId]
            );

            // Deduct dispatched quantities from sending concern's AVAILABLE stock_balances
            foreach ($cleanItems as $ci) {
                $vId = (int)$ci['variant_id'];
                $remainingToDeduct = (float)$ci['quantity'];
                $balRows = Database::fetchAll(
                    "SELECT sb.location_type, sb.location_id, sb.quantity
                     FROM stock_balances sb
                     WHERE sb.variant_id = ? AND sb.stock_state = 'AVAILABLE' AND sb.quantity > 0
                       AND (
                           (sb.location_type = 'PRODUCTION_UNIT' AND EXISTS (
                               SELECT 1 FROM production_units pu WHERE pu.id = sb.location_id AND COALESCE(pu.concern_id, 1) = ?
                           ))
                           OR (sb.location_type = 'WAREHOUSE' AND sb.location_id <> ? AND EXISTS (
                               SELECT 1 FROM warehouses w WHERE w.id = sb.location_id AND COALESCE(w.concern_id, 1) = ?
                           ))
                           OR (sb.location_type NOT IN ('WAREHOUSE', 'PRODUCTION_UNIT') AND ? = 1)
                       )
                     ORDER BY (sb.location_type = 'PRODUCTION_UNIT') DESC, sb.quantity DESC",
                    [$vId, $concernId, $warehouseId, $concernId, $concernId]
                );

                foreach ($balRows as $br) {
                    if ($remainingToDeduct <= 0) break;
                    $take = min((float)$br['quantity'], $remainingToDeduct);
                    if ($take > 0) {
                        StockService::decrease(
                            $vId,
                            (string)$br['location_type'],
                            (int)$br['location_id'],
                            'AVAILABLE',
                            $take,
                            'OUTWARD_DISPATCH',
                            'production_outwards',
                            $outwardId,
                            $userId ?: null,
                            "Direct Outward #{$outwardNumber}"
                        );
                        $remainingToDeduct -= $take;
                    }
                }

                // If originating from QC items without initialized stock_balances yet, sync then deduct cleanly
                if ($remainingToDeduct > 0 && (int)$ci['qc_item_id'] > 0) {
                    StockService::increase(
                        $vId,
                        'PRODUCTION_UNIT',
                        $pUnitId,
                        'AVAILABLE',
                        $remainingToDeduct,
                        'QC_INSPECTION_PASSED',
                        'qc_items',
                        (int)$ci['qc_item_id'],
                        $userId ?: null,
                        "Pre-outward sync for QC stock (Outward #{$outwardNumber})"
                    );
                    StockService::decrease(
                        $vId,
                        'PRODUCTION_UNIT',
                        $pUnitId,
                        'AVAILABLE',
                        $remainingToDeduct,
                        'OUTWARD_DISPATCH',
                        'production_outwards',
                        $outwardId,
                        $userId ?: null,
                        "Direct Outward #{$outwardNumber}"
                    );
                    $remainingToDeduct = 0;
                }

                if ($remainingToDeduct > 0.0001) {
                    $vInfo = Database::fetchOne("SELECT variant_code FROM product_variants WHERE id = ?", [$vId]);
                    $vLabel = !empty($vInfo['variant_code']) ? $vInfo['variant_code'] : ("Variant #" . $vId);
                    throw new Exception("Insufficient available stock in active concern for {$vLabel} to outward {$ci['quantity']} pcs.");
                }
            }

            AuditService::log('production', 'create', 'production_outward', $outwardId, null, [
                'outward_number'    => $outwardNumber,
                'is_direct_outward' => 1,
                'total_quantity'    => $totalQty,
                'total_boxes'       => $boxCount,
            ]);

            Database::commit();
            return $outwardId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Dispatch an Outward.
     */
    public static function dispatchOutward(int $id, int $userId): bool {
        $outward = ProductionOutward::find($id);
        if (!$outward) {
            throw new Exception("Outward record not found: $id");
        }

        ProductionBatch::updateStatus((int)$outward['production_batch_id'], 'DISPATCHED');
        AuditService::log('production', 'dispatch', 'production_outward', $id, null, ['status' => 'DISPATCHED']);
        return true;
    }

    /**
     * Get Complete Timeline & Stage Information for a Program.
     */
    public static function getProgramTimeline(int $programId): array {
        $program = ProductionProgram::find($programId);
        $items = ProductionProgram::getItems($programId);
        $cutting = Database::fetchAll("SELECT * FROM cutting_batches WHERE program_id = ? ORDER BY id DESC", [$programId]);
        $stitching = Database::fetchAll("SELECT * FROM stitching_batches WHERE program_id = ? ORDER BY id DESC", [$programId]);
        $qc = Database::fetchAll("SELECT * FROM qc_batches WHERE program_id = ? ORDER BY id DESC", [$programId]);
        $batches = Database::fetchAll("SELECT * FROM production_batches WHERE program_id = ? ORDER BY id DESC", [$programId]);

        return [
            'program'   => $program,
            'items'     => $items,
            'cutting'   => $cutting,
            'stitching' => $stitching,
            'qc'        => $qc,
            'batches'   => $batches,
        ];
    }

    /**
     * Find or create a product for a production program.
     */
    public static function findOrCreateProductForProgram(int $programId): int {
        if ($programId <= 0) {
            return 0;
        }

        $prog = Database::fetchOne("SELECT * FROM production_programs WHERE id = ?", [$programId]);
        if (!$prog) {
            return 0;
        }

        if (!empty($prog['product_id'])) {
            $existing = Database::fetchOne("SELECT id FROM products WHERE id = ?", [(int)$prog['product_id']]);
            if ($existing) {
                return (int)$existing['id'];
            }
        }

        // Try matching an existing product by category hierarchy or name
        $prod = null;
        if (!empty($prog['sub_subcategory_id'])) {
            $prod = Database::fetchOne(
                "SELECT id FROM products WHERE sub_subcategory_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1",
                [(int)$prog['sub_subcategory_id']]
            );
        }
        if (!$prod && !empty($prog['subcategory_id'])) {
            $prod = Database::fetchOne(
                "SELECT id FROM products WHERE subcategory_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1",
                [(int)$prog['subcategory_id']]
            );
        }
        if (!$prod && !empty($prog['name'])) {
            $prod = Database::fetchOne(
                "SELECT id FROM products WHERE name = ? AND is_active = 1 ORDER BY id DESC LIMIT 1",
                [$prog['name']]
            );
        }

        if ($prod) {
            $productId = (int)$prod['id'];
            Database::execute("UPDATE production_programs SET product_id = ? WHERE id = ?", [$productId, $programId]);
            return $productId;
        }

        // Auto-create product for this program
        $catNames = [];
        $catCode = null;
        $subCode = null;
        $sscCode = null;

        if (!empty($prog['sub_subcategory_id'])) {
            $ssc = Database::fetchOne("SELECT name, code FROM sub_subcategories WHERE id = ?", [(int)$prog['sub_subcategory_id']]);
            if ($ssc) {
                $catNames[] = $ssc['name'];
                $sscCode = $ssc['code'];
            }
        }
        if (!empty($prog['subcategory_id'])) {
            $sc = Database::fetchOne("SELECT name, code FROM subcategories WHERE id = ?", [(int)$prog['subcategory_id']]);
            if ($sc) {
                $catNames[] = $sc['name'];
                $subCode = $sc['code'];
            }
        }
        if (!empty($prog['category_id'])) {
            $c = Database::fetchOne("SELECT name, code FROM categories WHERE id = ?", [(int)$prog['category_id']]);
            if ($c) {
                $catNames[] = $c['name'];
                $catCode = $c['code'];
            }
        }

        $name = !empty($catNames) ? implode(' - ', array_reverse($catNames)) : (!empty($prog['name']) ? $prog['name'] : 'PRODUCT STYLE');

        $qrPrefix = '';
        if ($catCode) $qrPrefix .= substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $catCode)), 0, 1);
        if ($subCode) $qrPrefix .= substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $subCode)), 0, 1);
        if ($sscCode) $qrPrefix .= substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $sscCode)), 0, 1);

        Database::execute(
            "INSERT INTO products (name, category_id, subcategory_id, sub_subcategory_id, category_code, subcategory_code, sub_subcategory_code, qr_code_prefix, source_type, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'OWN_PRODUCTION', 1, NOW(), NOW())",
            [
                $name,
                $prog['category_id'] ?? null,
                $prog['subcategory_id'] ?? null,
                $prog['sub_subcategory_id'] ?? null,
                $catCode,
                $subCode,
                $sscCode,
                $qrPrefix ?: null,
            ]
        );

        $productId = (int)Database::lastInsertId();
        Database::execute("UPDATE production_programs SET product_id = ? WHERE id = ?", [$productId, $programId]);

        return $productId;
    }

    /**
     * Find or create a product variant for a product with given size and color names.
     */
    public static function findOrCreateVariant(int $productId, ?string $sizeName = null, ?string $colorName = null, ?string $sku = null): int {
        $sizeName = trim($sizeName ?? '');
        $colorName = trim($colorName ?? '');
        $product = Database::fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
        if (!$product) {
            return 0;
        }

        $sizeId = null;
        if ($sizeName !== '' && $sizeName !== 'Standard' && $sizeName !== 'All') {
            $size = Database::fetchOne("SELECT id FROM sizes WHERE name = ? OR code = ?", [$sizeName, $sizeName]);
            if ($size) {
                $sizeId = (int)$size['id'];
            } else {
                Database::execute("INSERT INTO sizes (name, code, is_active) VALUES (?, ?, 1)", [$sizeName, $sizeName]);
                $sizeId = (int)Database::lastInsertId();
            }
        }

        $colorId = null;
        if ($colorName !== '' && $colorName !== 'Assorted' && $colorName !== 'Standard' && $colorName !== 'All') {
            $color = Database::fetchOne("SELECT id FROM colors WHERE name = ?", [$colorName]);
            if ($color) {
                $colorId = (int)$color['id'];
            } else {
                Database::execute("INSERT INTO colors (name, is_active) VALUES (?, 1)", [$colorName]);
                $colorId = (int)Database::lastInsertId();
            }
        }

        // Check if variant already exists with size_id & color_id
        if ($sizeId && $colorId) {
            $v = Database::fetchOne(
                "SELECT id FROM product_variants WHERE product_id = ? AND size_id = ? AND color_id = ? AND is_active = 1",
                [$productId, $sizeId, $colorId]
            );
            if ($v) return (int)$v['id'];

            // If a placeholder variant exists for this size with NULL color and 0 price, reuse and assign color instead of duplicating
            $placeholder = Database::fetchOne(
                "SELECT id FROM product_variants WHERE product_id = ? AND size_id = ? AND (color_id IS NULL OR color_id = 0) AND (selling_price = 0 OR selling_price IS NULL) AND is_active = 1 ORDER BY id ASC",
                [$productId, $sizeId]
            );
            if ($placeholder) {
                Database::execute(
                    "UPDATE product_variants SET color_id = ? WHERE id = ?",
                    [$colorId, $placeholder['id']]
                );
                return (int)$placeholder['id'];
            }
        } elseif ($sizeId) {
            $v = Database::fetchOne(
                "SELECT id FROM product_variants WHERE product_id = ? AND size_id = ? AND (color_id IS NULL OR color_id = 0) AND is_active = 1",
                [$productId, $sizeId]
            );
            if ($v) return (int)$v['id'];
        } elseif ($colorId) {
            $v = Database::fetchOne(
                "SELECT id FROM product_variants WHERE product_id = ? AND (size_id IS NULL OR size_id = 0) AND color_id = ? AND is_active = 1",
                [$productId, $colorId]
            );
            if ($v) return (int)$v['id'];
        }

        // Create new variant with collision-safe Variant ID (V0001...) and no SKU
        require_once BASE_PATH . '/app/Services/VariantService.php';
        $variantCode = VariantService::generateNextVariantCode();
        $attrHash = $productId . ':' . ($colorId ?: 0) . ':0:' . ($sizeId ?: 0);

        $sku = 'SKU-' . $variantCode;
        Database::execute(
            "INSERT INTO product_variants (variant_code, sku, product_id, size_id, color_id, attr_hash, qr_code, mrp, purchase_price, production_cost, selling_price, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, 0.00, 0.00, 0.00, 1)",
            [$variantCode, $sku, $productId, $sizeId, $colorId, $attrHash, $variantCode]
        );

        return (int)Database::lastInsertId();
    }
}

if (!class_exists('ProductionService', false)) {
    class_alias('AllmodulesService', 'ProductionService');
}
