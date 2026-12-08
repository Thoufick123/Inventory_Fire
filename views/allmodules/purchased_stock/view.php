<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="mb-1"><i class="bi bi-qr-code text-primary me-2"></i>Purchased Stock Details: <span class="font-monospace text-primary"><?= e($stock['batch_code']) ?></span></h2>
            <?php if ($stock['item_type'] === 'FABRIC_ROLL'): ?>
                <span class="badge bg-primary-subtle text-primary border"><i class="bi bi-layers-half me-1"></i>Fabric Roll</span>
            <?php elseif ($stock['item_type'] === 'RAW_MATERIAL'): ?>
                <span class="badge bg-warning-subtle text-dark border"><i class="bi bi-boxes me-1"></i>Raw Material</span>
            <?php else: ?>
                <span class="badge bg-info-subtle text-dark border"><i class="bi bi-box-seam me-1"></i>Third-Party</span>
            <?php endif; ?>
        </div>
        <?php
            $psPurchaseId = (int)($stock['source_purchase_id'] ?? ($stock['purchase_id'] ?? 0));
            $psInvInfo = null;
            if ($psPurchaseId > 0) {
                $psInvInfo = Database::fetchOne(
                    "SELECT pp.purchase_number, pp.invoice_number, pp.purchase_date, COALESCE(NULLIF(s.company_name, ''), s.name) AS seller_name
                     FROM production_purchases pp
                     LEFT JOIN sellers s ON s.id = pp.seller_id
                     WHERE pp.id = ? LIMIT 1",
                    [$psPurchaseId]
                );
            }
        ?>
        <?php if ($psInvInfo): ?>
            <div class="text-muted small mt-1 d-flex flex-wrap align-items-center gap-2">
                <?php if (!empty($psInvInfo['seller_name'])): ?>
                    <span>Supplier: <strong class="text-dark"><?= e($psInvInfo['seller_name']) ?></strong></span>
                <?php endif; ?>
                <?php if (!empty($psInvInfo['purchase_number'])): ?>
                    <span>&middot; Purchase: <strong class="text-dark font-monospace"><?= e($psInvInfo['purchase_number']) ?></strong></span>
                <?php endif; ?>
                <?php if (!empty($psInvInfo['invoice_number'])): ?>
                    <span>&middot; Invoice: <strong class="text-dark font-monospace"><?= e($psInvInfo['invoice_number']) ?></strong></span>
                <?php endif; ?>
                <?php if (!empty($psInvInfo['purchase_date'])): ?>
                    <span>&middot; Inv Date: <strong class="text-dark"><?= date('d M Y', strtotime($psInvInfo['purchase_date'])) ?></strong></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php
            $totalQtyView = (float)($stock['purchase_qty'] ?? count($items));
            $usedQtyView = max((float)($progInfo['used_qty'] ?? 0), (float)($progInfo['used_count'] ?? 0));
            $dmgQtyView = max((float)($progInfo['damaged_qty'] ?? 0), (float)($progInfo['damaged_count'] ?? 0));
            $takenQtyView = min($totalQtyView, $usedQtyView + $dmgQtyView);
            $remQtyView = max(0.0, $totalQtyView - $takenQtyView);
            $totalWeightView = (float)($stock['weight_kg'] ?? 0);
            $usedWeightView = (float)($progInfo['used_weight'] ?? 0) + (float)($progInfo['damaged_weight'] ?? 0);
            $remWeightView = $totalWeightView > 0 ? max(0.0, $totalWeightView - $usedWeightView) : 0.0;
        ?>
        <p class="text-muted small mb-0">
            Brand: <strong class="text-dark"><?= e($stock['brand_name'] ?: 'GRM GROUP') ?></strong>
            · <?= count($items) ?> QR Unit Labels
            <?php if ($takenQtyView > 0): ?>
                · <span class="text-primary fw-semibold">Remaining: <?= rtrim(rtrim(number_format($remQtyView, 2), '0'), '.') ?> / <?= rtrim(rtrim(number_format($totalQtyView, 2), '0'), '.') ?></span>
                · <span class="text-danger fw-semibold">Used: <?= rtrim(rtrim(number_format($takenQtyView, 2), '0'), '.') ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= e($listUrl) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Inventory
        </a>
    </div>
</div>

<!-- Stock by Inventory Stock Location -->
<div class="card border shadow-sm mb-4">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-graph-up-arrow text-primary me-2"></i>Stock by Inventory Stock Location
            </h5>
        </div>
        <div class="row g-3">
            <div class="col-md-3 col-sm-6">
                <div class="p-3 rounded-3 border border-primary bg-white shadow-xs">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark small"><?= e(!empty($concernTitle) ? $concernTitle : 'Main Inventory') ?></span>
                        <span class="badge bg-primary text-white rounded-pill" style="font-size: 10px;">Active View</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <span class="fs-3 fw-bold text-dark"><?= number_format($remQtyView, 0) ?></span>
                            <span class="text-muted small ms-1">pcs</span>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold" style="font-size: 10px;">AVAILABLE</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <a href="<?= e($listUrl) ?>" class="text-primary text-decoration-none small fw-semibold d-inline-flex align-items-center gap-2">
                <i class="bi bi-globe"></i> View All Inventory Stock Combined (<?= number_format($remQtyView, 0) ?> pcs)
            </a>
            <span class="text-muted small d-flex flex-wrap align-items-center gap-2">
                <span>Program / Batch: <strong class="text-dark font-monospace"><?= e($psInvInfo['purchase_number'] ?? $stock['batch_code']) ?></strong></span>
                <?php if (!empty($psInvInfo['seller_name'])): ?>
                    <span>&middot; Supplier: <strong class="text-dark"><?= e($psInvInfo['seller_name']) ?></strong></span>
                <?php endif; ?>
                <?php if (!empty($psInvInfo['invoice_number'])): ?>
                    <span>&middot; Invoice: <strong class="text-dark font-monospace"><?= e($psInvInfo['invoice_number']) ?></strong></span>
                <?php endif; ?>
                <?php if (!empty($psInvInfo['purchase_date'])): ?>
                    <span>&middot; Inv Date: <strong class="text-dark"><?= date('d M Y', strtotime($psInvInfo['purchase_date'])) ?></strong></span>
                <?php endif; ?>
            </span>
        </div>
    </div>
</div>

<!-- Generated QR Items Grid Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white py-3 px-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-check-circle-fill text-success me-2"></i>Generated QR Items (<?= count($items) ?>)
                </h6>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-secondary fw-semibold shadow-sm" onclick="openPsPrinterSettingsModal()">
                    <i class="bi bi-gear me-1.5"></i> Printer Settings
                </button>
                <button type="button" class="btn btn-success fw-bold shadow-sm" onclick="window.print()">
                    <i class="bi bi-printer-fill me-1.5"></i> Print Available Stickers (<?= number_format($remQtyView, 0) ?>)
                </button>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="input-group" style="max-width: 480px;">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" id="qrSearchInput" class="form-control border-start-0" placeholder="Find product by piece tag code, Variant ID, size, color..." oninput="filterQrCards(this.value)">
                <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('qrSearchInput').value=''; filterQrCards('');" title="Clear">&times;</button>
            </div>
            <span class="badge bg-light text-dark border py-2 px-3 rounded-pill fw-normal">
                <?= count($items) ?> pieces &middot; <strong class="text-success"><?= number_format($remQtyView, 0) ?> available</strong> &middot; <?= number_format($takenQtyView, 0) ?> used/damaged
            </span>
        </div>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 pt-2 border-top">
            <span class="small text-muted">
                Showing <strong id="psShowingCount"><?= count($items) ?></strong> piece label(s) &middot; <strong class="text-success"><?= number_format($remQtyView, 0) ?> available pcs</strong>
            </span>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-secondary" id="psBtnVariantView" onclick="togglePsView('variant')">
                    <i class="bi bi-grid-fill me-1"></i> Variant Cards (1)
                </button>
                <button type="button" class="btn btn-primary active" id="psBtnPieceView" onclick="togglePsView('piece')">
                    <i class="bi bi-qr-code me-1"></i> Piece Labels (<?= count($items) ?>)
                </button>
            </div>
        </div>
    </div>
    <div class="card-body p-3">
        <!-- Variant Card View (hidden by default, toggled by Variant Cards button) -->
        <div id="psVariantCardsView" class="d-none">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 g-3">
                <?php
                    $firstItem = $items[0] ?? [];
                    $vcVarId = (int)($firstItem['variant_id'] ?? ($stock['variant_id'] ?? 0));
                    $vcVarCode = trim((string)($firstItem['variant_code'] ?? ($stock['variant_code'] ?? '')));
                    if ($vcVarCode === '' && $vcVarId > 0) {
                        $vcVarCode = 'V' . str_pad((string)$vcVarId, 4, '0', STR_PAD_LEFT);
                    }
                    $vcFabric = trim((string)($stock['item_name'] ?? ($stock['product_name'] ?? '')));
                    $vcColor = trim((string)($firstItem['color_name'] ?? ($stock['color_name'] ?? ($stock['color'] ?? ''))));
                    $vcDesign = trim((string)($firstItem['design_name'] ?? ($stock['design_name'] ?? '')));
                    $vcTs = strtotime((string)($firstItem['created_at'] ?? ($dateSrc ?? 'now')));
                    $vcMonths = ['01'=>'A','02'=>'B','03'=>'C','04'=>'D','05'=>'E','06'=>'F','07'=>'G','08'=>'H','09'=>'I','10'=>'J','11'=>'K','12'=>'L'];
                    $vcDateCode = ($vcMonths[date('m', $vcTs)] ?? 'A') . date('y', $vcTs);
                ?>
                <div class="col">
                    <div class="card h-100 border border-light-subtle shadow-sm" style="border-radius: 12px; overflow: hidden; background: #fff;">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                            <span class="small fw-bold text-secondary">Variant #1 of 1</span>
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1 fw-bold" style="font-size: 10.5px;">
                                <i class="bi bi-check-circle-fill me-1"></i><?= number_format($remQtyView, 0) ?> pcs Available
                            </span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div>
                                <div class="text-center fw-bold text-secondary text-uppercase text-truncate mb-2 pb-1 border-bottom" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                    <?= e(!empty($concernTitle) ? $concernTitle : 'PRODUCTION') ?>
                                </div>
                                <div class="d-flex justify-content-start align-items-start gap-2 py-1 my-auto w-100">
                                    <div class="d-flex flex-column align-items-center flex-shrink-0" style="width: 84px;">
                                        <div class="qr-canvas-holder p-1 bg-white border rounded shadow-xs" id="qr-canvas-variant-0" data-code="<?= e($firstItem['qr_code'] ?? ($stock['batch_code'] ?? '')) ?>" data-size="72" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;"></div>
                                        <?php if ($vcVarCode !== ''): ?>
                                            <div class="font-monospace fw-bold text-dark mt-1 text-center w-100 text-truncate" style="font-size: 10.5px; letter-spacing: 0.3px;"><?= e($vcVarCode) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 text-start flex-grow-1 overflow-hidden">
                                        <?php if ($vcFabric !== ''): ?>
                                            <div class="fw-bolder text-truncate text-uppercase" style="font-size: 12px; color: #881337;" title="<?= e($vcFabric) ?>"><?= e($vcFabric) ?></div>
                                        <?php endif; ?>
                                        <?php if ($vcColor !== ''): ?>
                                            <div class="text-dark fw-semibold text-truncate mt-0.5" style="font-size: 11px;" title="<?= e($vcColor) ?>"><?= e($vcColor) ?></div>
                                        <?php endif; ?>
                                        <?php if ($vcDesign !== ''): ?>
                                            <div class="text-dark fw-semibold text-truncate mt-0.5" style="font-size: 11px;" title="<?= e($vcDesign) ?>"><?= e($vcDesign) ?></div>
                                        <?php endif; ?>
                                        <div class="text-muted font-monospace fw-bold mt-0.5" style="font-size: 10.5px;"><?= e($vcDateCode) ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-end gap-1 pt-2 mt-2 border-top no-print">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="copyQrCode('<?= e($firstItem['qr_code'] ?? '') ?>', this)" title="Copy QR Code">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="printSingleQrCard(this)" title="Print Label">
                                        <i class="bi bi-printer"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div id="psPieceLabelsView">
        <?php if (empty($items)): ?>
            <div class="text-center py-4 text-muted small">No QR items recorded for this batch.</div>
        <?php else: ?>
            <?php
                // Format compact Purchased Date code (alphabet + numbers, e.g. L26)
                $dateSrc = !empty($stock['purchase_date']) ? $stock['purchase_date'] : $stock['stock_added_at'];
                $dateLabel = function_exists('formatAlphaNumMonthYear')
                    ? formatAlphaNumMonthYear((string)$dateSrc)
                    : (!empty($dateSrc) ? date('m/Y', strtotime($dateSrc)) : '');
                $brandDisplay = strtoupper((string)($stock['brand_name'] ?: 'GRM GROUP'));
                $isFabricRoll = strtoupper((string)($stock['item_type'] ?? '')) === 'FABRIC_ROLL';
                $isThirdParty = !in_array(strtoupper((string)($stock['item_type'] ?? '')), ['FABRIC_ROLL', 'RAW_MATERIAL'], true);
                $concernTitle = strtoupper((string)($stock['concern_name'] ?: (function_exists('currentConcern') ? (currentConcern()['name'] ?? 'GRM INVENTORY') : 'GRM INVENTORY')));
                $totalLabels = count($items);
                $catParts = array_filter([
                    $stock['category_name'] ?? '',
                    $stock['subcategory_name'] ?? '',
                    $stock['sub_subcategory_name'] ?? '',
                ]);
                $defaultProductLine = !empty($stock['item_name']) ? $stock['item_name'] : (!empty($catParts) ? implode(' - ', $catParts) : 'PRODUCT');
            ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3" id="qrCardsContainer">
                <?php foreach ($items as $idx => $item): ?>
                    <?php if ($isFabricRoll): ?>
                        <?php
                            $itemVarId = (int)($item['variant_id'] ?? ($stock['variant_id'] ?? 0));
                            $itemVarCode = trim((string)($item['variant_code'] ?? ($stock['variant_code'] ?? '')));
                            if ($itemVarCode === '' && $itemVarId > 0) {
                                $itemVarCode = 'V' . str_pad((string)$itemVarId, 4, '0', STR_PAD_LEFT);
                            }
                            $rollMonthYear = date('M Y', strtotime((string)($item['created_at'] ?? ($dateSrc ?: 'now'))));
                            $labelNo = $idx + 1;
                            $rollVarLabel = $itemVarCode !== '' ? ($itemVarCode . ' (#' . $itemVarId . ')') : ('VID: #' . $itemVarId);
                        ?>
                        <div class="col qr-card-item" data-code="<?= strtolower(e($item['qr_code'] . ' ' . $itemVarCode)) ?>">
                            <div class="card h-100 border border-light-subtle shadow-sm" style="border-radius: 12px; overflow: hidden; background: #fff;">
                                <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                    <span class="small fw-bold text-secondary">Label #<?= $labelNo ?> of <?= $totalLabels ?></span>
                                    <?php if (!empty($item['is_damaged'])): ?>
                                        <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 fw-bold" style="font-size: 10.5px;"><i class="bi bi-exclamation-triangle-fill me-1"></i>Damaged</span>
                                    <?php elseif (!empty($item['is_used_in_program'])): ?>
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1 fw-bold" style="font-size: 10.5px;"><i class="bi bi-check-circle-fill me-1"></i>Used</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1 fw-bold" style="font-size: 10.5px;"><i class="bi bi-check-circle-fill me-1"></i>Available</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <?php
                                        $rollFabricName = trim((string)($stock['item_name'] ?? ($stock['product_name'] ?? '')));
                                        $rollColorName = trim((string)($item['color_name'] ?? ($stock['color_name'] ?? ($stock['color'] ?? ''))));
                                        $rollDesignName = trim((string)($item['design_name'] ?? ($stock['design_name'] ?? '')));
                                        $rollAttrParts = array_filter([$rollColorName, $rollDesignName]);
                                        $rollMrp = (float)($item['mrp'] ?? 0) > 0 ? (float)$item['mrp'] : (float)($stock['mrp'] ?? 0);
                                        $rollSell = (float)($item['selling_price'] ?? 0) > 0 ? (float)$item['selling_price'] : (float)($stock['selling_price'] ?? 0);
                                        $rollRate = (float)($stock['purchase_rate'] ?? 0);
                                    ?>
                                    <?php
                                        $rollTs = strtotime((string)($item['created_at'] ?? ($dateSrc ?: 'now')));
                                        $monthLetters = ['01'=>'A','02'=>'B','03'=>'C','04'=>'D','05'=>'E','06'=>'F','07'=>'G','08'=>'H','09'=>'I','10'=>'J','11'=>'K','12'=>'L'];
                                        $rollDateCode = ($monthLetters[date('m', $rollTs)] ?? 'A') . date('y', $rollTs);
                                    ?>
                                    <div class="text-center fw-bold text-secondary text-uppercase text-truncate mb-2 pb-1 border-bottom" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                        <?= e($concernTitle) ?>
                                    </div>
                                    <div class="d-flex justify-content-start align-items-start gap-2 py-1 my-auto w-100">
                                        <div class="d-flex flex-column align-items-center flex-shrink-0" style="width: 84px;">
                                            <div class="qr-canvas-holder p-1 bg-white border rounded shadow-xs" id="qr-canvas-<?= (int)$item['id'] ?>" data-code="<?= e($item['qr_code']) ?>" data-size="72" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;"></div>
                                            <?php if ($itemVarCode !== ''): ?>
                                                <div class="font-monospace fw-bold text-dark mt-1 text-center w-100 text-truncate" style="font-size: 10.5px; letter-spacing: 0.3px;"><?= e($itemVarCode) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0 text-start flex-grow-1 overflow-hidden">
                                            <?php if ($rollFabricName !== ''): ?>
                                                <div class="fw-bolder text-truncate text-uppercase" style="font-size: 12px; color: #881337;" title="<?= e($rollFabricName) ?>"><?= e($rollFabricName) ?></div>
                                            <?php endif; ?>
                                            <?php if ($rollColorName !== ''): ?>
                                                <div class="text-dark fw-semibold text-truncate mt-0.5" style="font-size: 11px;" title="<?= e($rollColorName) ?>"><?= e($rollColorName) ?></div>
                                            <?php endif; ?>
                                            <?php if ($rollDesignName !== ''): ?>
                                                <div class="text-dark fw-semibold text-truncate mt-0.5" style="font-size: 11px;" title="<?= e($rollDesignName) ?>"><?= e($rollDesignName) ?></div>
                                            <?php endif; ?>
                                            <div class="text-muted font-monospace fw-bold mt-0.5" style="font-size: 10.5px;"><?= e($rollDateCode) ?></div>
                                            <?php if (!empty($item['is_damaged']) && !empty($item['damage_label'])): ?>
                                                <div class="text-danger fw-bold mt-1 text-truncate" style="font-size: 10px;" title="<?= e($item['damage_label']) ?>"><?= e($item['damage_label']) ?></div>
                                            <?php elseif (!empty($item['is_used_in_program']) && !empty($item['used_program_label'])): ?>
                                                <div class="text-success fw-bold mt-1 text-truncate" style="font-size: 10px;" title="<?= e($item['used_program_label']) ?>"><?= e($item['used_program_label']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-end gap-1 pt-2 mt-2 border-top no-print">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="copyQrCode('<?= e($item['qr_code']) ?>', this)" title="Copy QR Code">
                                                <i class="bi bi-clipboard"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="printSingleQrCard(this)" title="Print Label">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($isThirdParty): ?>
                        <?php
                            $itemVarId = (int)($item['variant_id'] ?? ($stock['variant_id'] ?? 0));
                            $itemVarCode = trim((string)($item['variant_code'] ?? ($stock['variant_code'] ?? '')));
                            if ($itemVarCode === '' && $itemVarId > 0) {
                                $itemVarCode = 'V' . str_pad((string)$itemVarId, 4, '0', STR_PAD_LEFT);
                            }
                            $cardQrCode = $itemVarCode !== '' ? $itemVarCode : (string)$item['qr_code'];
                            $itemMrp = (float)($item['mrp'] ?? 0) > 0 ? (float)$item['mrp'] : (float)($stock['mrp'] ?? 0);
                            $itemSell = (float)($item['selling_price'] ?? 0) > 0 ? (float)$item['selling_price'] : (float)($stock['selling_price'] ?? 0);
                            $itemSize = trim((string)($item['size_name'] ?? '') ?: (string)($stock['size_name'] ?? ''));
                            $itemColor = trim((string)($item['color_name'] ?? '') ?: (string)($stock['color_name'] ?? ''));
                            $attrText = implode(' / ', array_filter([$itemSize, $itemColor]));
                            $stockDateCaption = function_exists('formatQrStickerDateLine')
                                ? formatQrStickerDateLine($stock['purchased_date'] ?? ($stock['purchase_date'] ?? null), null)
                                : '';
                            $labelNo = $idx + 1;
                        ?>
                        <div class="col qr-card-item" data-code="<?= strtolower(e($cardQrCode . ' ' . $item['qr_code'])) ?>">
                            <div class="card h-100 border border-light-subtle shadow-sm" style="border-radius: 12px; overflow: hidden; background: #fff;">
                                <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                                    <span class="small fw-bold text-secondary">Label #<?= $labelNo ?> of <?= $totalLabels ?></span>
                                    <?php if (!empty($item['is_damaged'])): ?>
                                        <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 fw-bold" style="font-size: 10.5px;"><i class="bi bi-exclamation-triangle-fill me-1"></i>Damaged</span>
                                    <?php elseif (!empty($item['is_used_in_program'])): ?>
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1 fw-bold" style="font-size: 10.5px;"><i class="bi bi-check-circle-fill me-1"></i>Used</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1 fw-bold" style="font-size: 10.5px;"><i class="bi bi-check-circle-fill me-1"></i>Available</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="text-center fw-bold text-secondary text-uppercase text-truncate mb-2 pb-1 border-bottom" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                            <?= e($concernTitle) ?>
                                        </div>
                                        <div class="d-flex justify-content-center align-items-center gap-3 py-1">
                                            <div class="d-flex flex-column align-items-center flex-shrink-0">
                                                <div class="qr-canvas-holder p-1 bg-white border rounded shadow-xs" id="qr-canvas-<?= (int)$item['id'] ?>" data-code="<?= e($cardQrCode) ?>" data-size="76" style="width: 84px; height: 84px; display: flex; align-items: center; justify-content: center;"></div>
                                                <?php if ($itemVarCode !== ''): ?>
                                                    <div class="font-monospace fw-bold text-dark mt-1" style="font-size: 11px; letter-spacing: 0.3px;"><?= e($itemVarCode) ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="min-w-0 text-start">
                                                <div class="fw-bolder text-truncate text-uppercase" style="font-size: 13.5px; letter-spacing: 0.3px; color: #881337;">
                                                    <?= e($brandDisplay) ?>
                                                </div>
                                                <div class="fw-semibold text-dark text-truncate mb-1" style="font-size: 11.5px;" title="<?= e($defaultProductLine) ?>">
                                                    <?= e($defaultProductLine) ?>
                                                </div>
                                                <?php if ($attrText !== ''): ?>
                                                    <div class="fw-semibold text-dark mb-1" style="font-size: 12.5px;">
                                                        <?= e($attrText) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if ($stockDateCaption !== ''): ?>
                                                    <div class="fw-semibold text-secondary mb-0.5" style="font-size: 10.5px;">
                                                        <?= e($stockDateCaption) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if ($itemMrp > 0 && $itemSell > 0 && $itemMrp > $itemSell): ?>
                                                    <div class="text-muted text-decoration-line-through" style="font-size: 11px;">MRP: <?= formatCurrency($itemMrp, 0) ?></div>
                                                    <div class="fw-bold text-success" style="font-size: 12.5px;">Disc: <?= formatCurrency($itemSell, 0) ?></div>
                                                <?php elseif ($itemSell > 0): ?>
                                                    <div class="fw-bold text-success" style="font-size: 12.5px;">Price: <?= formatCurrency($itemSell, 0) ?></div>
                                                <?php elseif ($itemMrp > 0): ?>
                                                    <div class="fw-bold text-dark" style="font-size: 12px;">MRP: <?= formatCurrency($itemMrp, 0) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-end gap-1 pt-2 mt-2 border-top no-print">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="copyQrCode('<?= e($cardQrCode) ?>', this)" title="Copy QR Code">
                                                <i class="bi bi-clipboard"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="printSingleQrCard(this)" title="Print Label">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                    <div class="col qr-card-item" data-code="<?= strtolower(e($item['qr_code'])) ?>">
                        <div class="p-3 border rounded bg-white text-center shadow-xs h-100 d-flex flex-column align-items-center justify-content-between" style="min-height: 200px;">
                            <div class="w-100">
                                <!-- Brand Name at top (Bold uppercase) -->
                                <div class="fw-bold text-dark text-uppercase pb-1 border-bottom" style="font-size: 11px; letter-spacing: 0.04em;">
                                    <?= e($brandDisplay) ?>
                                </div>
                                <!-- Large QR Canvas Center -->
                                <div class="d-flex justify-content-center my-2">
                                    <div class="qr-canvas-holder p-1 bg-white border rounded" id="qr-canvas-<?= (int)$item['id'] ?>" data-code="<?= e($item['qr_code']) ?>"></div>
                                </div>
                                <!-- QR Code at Bottom in Monospace Blue -->
                                <div class="font-monospace fw-bold text-primary" style="font-size: 11px;">
                                    <?= e($item['qr_code']) ?>
                                    <?php if ($dateLabel !== ''): ?>
                                        <span class="text-muted fw-normal" style="font-size: 10px;">(<?= e($dateLabel) ?>)</span>
                                    <?php endif; ?>
                                </div>

                                <!-- Color & Design Pattern (hidden for Fabric Roll QR cards so only month & year are shown) -->
                                <?php if (($stock['item_type'] ?? '') !== 'FABRIC_ROLL'): ?>
                                    <?php
                                        $cName = trim((string)($item['color_name'] ?: ($stock['color_name'] ?? '')));
                                        $dName = trim((string)($item['design_name'] ?: ($stock['design_name'] ?? '')));
                                    ?>
                                    <?php if ($cName !== '' || $dName !== ''): ?>
                                        <div class="small text-muted mt-1" style="font-size: 11px;">
                                            <?= e($cName) ?><?= ($cName !== '' && $dName !== '') ? ' · ' : '' ?><?= e($dName) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <!-- Used Roll / Damaged / In Stock Status -->
                                <?php if (!empty($item['is_damaged'])): ?>
                                    <div class="mt-2">
                                        <span class="badge bg-danger text-white px-2 py-1" style="font-size: 10px; font-weight: 600;">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Damaged
                                        </span>
                                        <?php if (!empty($item['damage_label'])): ?>
                                            <div class="text-danger fw-bold mt-1 text-truncate" style="font-size: 9.5px;" title="<?= e($item['damage_label']) ?>">
                                                <?= e($item['damage_label']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif (!empty($item['is_used_in_program'])): ?>
                                    <div class="mt-2">
                                        <span class="badge bg-success text-white px-2 py-1" style="font-size: 10px; font-weight: 600;">
                                            <i class="bi bi-check-circle-fill me-1"></i>Used Roll
                                        </span>
                                        <?php if (!empty($item['used_program_label'])): ?>
                                            <div class="text-success fw-bold mt-1 text-truncate" style="font-size: 9.5px;" title="<?= e($item['used_program_label']) ?>">
                                                <?= e($item['used_program_label']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-2">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0" style="font-size: 10px;">
                                            In Stock
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="w-100 d-flex justify-content-between align-items-center mt-2 pt-1 border-top" style="font-size: 10px;">
                                <span class="badge bg-light text-muted border">#<?= $item['sequence_num'] ?></span>
                                <span class="font-monospace text-muted"><?= e($item['qr_code']) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- QR Code Generator JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.qr-canvas-holder').forEach(function(el) {
        const code = el.getAttribute('data-code');
        const sz = parseInt(el.getAttribute('data-size') || '112', 10);
        if (code && window.QRCode) {
            new QRCode(el, {
                text: code,
                width: sz,
                height: sz,
                colorDark: "#111827",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
            const imgs = el.querySelectorAll('img');
            imgs.forEach(function(im) { im.style.setProperty('display', 'none', 'important'); });
        }
    });
});

function copyQrCode(code, btn) {
    if (!code) return;
    navigator.clipboard.writeText(code).then(function() {
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = 'bi bi-check2 text-success';
            setTimeout(function() { icon.className = 'bi bi-clipboard'; }, 1200);
        }
    });
}

function printSingleQrCard(btn) {
    const card = btn.closest('.qr-card-item');
    if (!card) return;
    const holder = card.querySelector('.qr-canvas-holder');
    const code = holder?.getAttribute('data-code') || '';
    if (!code) return;
    window.TscWebUsb.printDirect([{
        code,
        subtitle: code,
        itemType: <?= json_encode((string)($stock['item_type'] ?? '')) ?>,
        concern: <?= json_encode($concernTitle ?? '') ?>,
        brand: <?= json_encode($brandDisplay ?? '') ?>,
        productName: <?= json_encode($defaultProductLine ?? ($stock['item_name'] ?? '')) ?>,
        attributes: <?= json_encode(trim(implode(' / ', array_filter([trim((string)($stock['size_name'] ?? '')), trim((string)($stock['color_name'] ?? ''))])))) ?>
    }]);
}

</script>
<!-- Barcode & QR Printer Settings Modal -->
<div class="modal fade" id="psPrinterSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="bi bi-gear text-primary me-2"></i>Barcode &amp; QR Printer Settings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-dark">Sticker Label Size</label>
                    <select class="form-select" id="psPrinterLabelSize">
                        <option value="50x25">50mm &times; 25mm (Standard Barcode/QR)</option>
                        <option value="40x30">40mm &times; 30mm (Compact Tag)</option>
                        <option value="38x25">38mm &times; 25mm (Jewelry / Small Apparel)</option>
                        <option value="100x50">100mm &times; 50mm (Shipping Box / Carton)</option>
                    </select>
                </div>
                <div class="mb-2 fw-semibold small text-dark">Label Content Options</div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="psShowMrpSwitch" checked>
                    <label class="form-check-label small" for="psShowMrpSwitch">Show Base MRP (Strikethrough)</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="psShowSellSwitch" checked>
                    <label class="form-check-label small" for="psShowSellSwitch">Show Selling / Discount Price</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="psShowHeaderSwitch" checked>
                    <label class="form-check-label small" for="psShowHeaderSwitch">Show Warehouse / Concern Header</label>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary fw-semibold" onclick="savePsPrinterSettings()">Save Preferences</button>
            </div>
        </div>
    </div>
</div>

<script>
function openPsPrinterSettingsModal() {
    try {
        const saved = JSON.parse(localStorage.getItem('ps_printer_settings') || '{}');
        if (saved.size) document.getElementById('psPrinterLabelSize').value = saved.size;
        if (typeof saved.showMrp === 'boolean') document.getElementById('psShowMrpSwitch').checked = saved.showMrp;
        if (typeof saved.showSell === 'boolean') document.getElementById('psShowSellSwitch').checked = saved.showSell;
        if (typeof saved.showHeader === 'boolean') document.getElementById('psShowHeaderSwitch').checked = saved.showHeader;
    } catch (e) {}
    bootstrap.Modal.getOrCreateInstance(document.getElementById('psPrinterSettingsModal')).show();
}

function savePsPrinterSettings() {
    const prefs = {
        size: document.getElementById('psPrinterLabelSize').value,
        showMrp: document.getElementById('psShowMrpSwitch').checked,
        showSell: document.getElementById('psShowSellSwitch').checked,
        showHeader: document.getElementById('psShowHeaderSwitch').checked
    };
    localStorage.setItem('ps_printer_settings', JSON.stringify(prefs));
    bootstrap.Modal.getOrCreateInstance(document.getElementById('psPrinterSettingsModal')).hide();
}

function togglePsView(mode) {
    const varView = document.getElementById('psVariantCardsView');
    const pieceView = document.getElementById('psPieceLabelsView');
    const btnVar = document.getElementById('psBtnVariantView');
    const btnPiece = document.getElementById('psBtnPieceView');
    if (!varView || !pieceView) return;
    if (mode === 'variant') {
        varView.classList.remove('d-none');
        pieceView.classList.add('d-none');
        btnVar.classList.add('btn-primary', 'active');
        btnVar.classList.remove('btn-outline-secondary');
        btnPiece.classList.remove('btn-primary', 'active');
        btnPiece.classList.add('btn-outline-secondary');
    } else {
        varView.classList.add('d-none');
        pieceView.classList.remove('d-none');
        btnPiece.classList.add('btn-primary', 'active');
        btnPiece.classList.remove('btn-outline-secondary');
        btnVar.classList.remove('btn-primary', 'active');
        btnVar.classList.add('btn-outline-secondary');
    }
}

function filterQrCards(query) {
    const q = (query || '').toLowerCase().trim();
    document.querySelectorAll('.qr-card-item').forEach(function(el) {
        if (!q || el.getAttribute('data-code').includes(q)) {
            el.style.display = '';
        } else {
            el.style.display = 'none';
        }
    });
}
</script>
<script><?php readfile((defined('BASE_PATH') ? BASE_PATH : __DIR__ . '/../../..') . '/public/js/tsc-qz-print.js'); ?></script>
