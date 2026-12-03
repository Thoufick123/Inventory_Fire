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
            <i class="bi bi-arrow-left me-1"></i> Back to Purchased Stock
        </a>
    </div>
</div>

<!-- Product & Procurement Summary Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white py-2 px-3 fw-bold small text-uppercase text-secondary">
        <i class="bi bi-info-circle me-1 text-primary"></i> Product &amp; Procurement Summary
    </div>
    <div class="card-body p-3">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small fw-semibold">ITEM / MATERIAL NAME</div>
                <div class="fw-bold fs-6 text-dark mt-1"><?= e($stock['item_name']) ?></div>
                <div class="small text-muted mt-1">
                    <?php
                        $sumVarId = (int)($stock['variant_id'] ?? 0);
                        $sumVarCode = trim((string)($stock['variant_code'] ?? ''));
                        if ($sumVarCode === '' && $sumVarId > 0) {
                            $sumVarCode = 'V' . str_pad((string)$sumVarId, 4, '0', STR_PAD_LEFT);
                        }
                    ?>
                    <?php if ($sumVarCode !== ''): ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1 font-monospace">Variant ID: <?= e($sumVarCode) ?> (#<?= $sumVarId ?>)</span>
                    <?php endif; ?>
                    <?php if (!empty($stock['roll_number']) && empty($sumVarCode)): ?>
                        <span class="badge bg-light text-dark border me-1"><?= e($stock['roll_number']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($stock['color_name'])): ?>
                        <span class="me-1">Color: <strong><?= e($stock['color_name']) ?></strong></span>
                    <?php endif; ?>
                    <?php if (!empty($stock['design_name'])): ?>
                        <span class="me-1">· Pattern: <strong><?= e($stock['design_name']) ?></strong></span>
                    <?php endif; ?>
                    <?php if (!empty($stock['vendor_sku'])): ?>
                        <span class="font-monospace text-muted">[<?= e($stock['vendor_sku']) ?>]</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small fw-semibold">PURCHASE ORDER &amp; VENDOR</div>
                <div class="mt-1">
                    <a href="<?= e($purchaseUrl) ?>" target="_blank" class="fw-bold font-monospace text-primary text-decoration-none">
                        <?= e($stock['purchase_number']) ?>
                    </a>
                </div>
                <div class="small text-dark fw-semibold"><?= e($stock['seller_company'] ?: $stock['seller_name']) ?></div>
                <?php if (!empty($stock['purchase_date'])): ?>
                    <div class="small text-muted">Date: <?= date('d M Y', strtotime($stock['purchase_date'])) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-4">
                <div class="text-muted small fw-semibold">QUANTITY &amp; VALUATION</div>
                <div class="fs-6 fw-bold text-dark mt-1">
                    <?php if ($takenQtyView > 0): ?>
                        <span class="text-primary"><?= number_format($remQtyView, 2) ?></span>
                        <span class="text-muted fw-normal fs-6">/ <?= number_format($totalQtyView, 2) ?> <?= e($stock['unit'] ?: 'PCS') ?> remaining</span>
                    <?php else: ?>
                        <?= number_format($totalQtyView, 2) ?> <?= e($stock['unit'] ?: 'PCS') ?>
                    <?php endif; ?>
                    <?php if ($totalWeightView > 0): ?>
                        <span class="text-muted fw-normal fs-6">(<?= ($takenQtyView > 0 && $remWeightView != $totalWeightView) ? number_format($remWeightView, 2) . ' / ' . number_format($totalWeightView, 2) : number_format($totalWeightView, 2) ?> kg)</span>
                    <?php endif; ?>
                </div>
                <?php if ($takenQtyView > 0): ?>
                    <div class="small text-muted">
                        Used: <span class="fw-semibold text-danger"><?= number_format($usedQtyView, 2) ?></span>
                        <?php if ($dmgQtyView > 0): ?>
                            · Damaged: <span class="fw-semibold text-warning-emphasis"><?= number_format($dmgQtyView, 2) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="small text-muted">
                    Purchased Price: <span class="fw-semibold text-dark"><?= formatCurrency((float)((float)($stock['purchase_price'] ?: $stock['unit_price']))) ?></span>
                    · Total: <span class="fw-semibold text-success"><?= formatCurrency((float)((float)$stock['total_price'])) ?></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small fw-semibold">CATEGORY HIERARCHY</div>
                <div class="small fw-semibold text-dark mt-1">
                    <?= e($stock['category_name'] ?: 'General') ?>
                    <?php if (!empty($stock['subcategory_name'])): ?> › <?= e($stock['subcategory_name']) ?><?php endif; ?>
                    <?php if (!empty($stock['sub_subcategory_name'])): ?> › <?= e($stock['sub_subcategory_name']) ?><?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small fw-semibold">STOCK RECEIPT &amp; AUDIT</div>
                <div class="small fw-semibold text-dark mt-1"><?= !empty($stock['stock_added_at']) ? date('d M Y H:i', strtotime($stock['stock_added_at'])) : '—' ?></div>
                <div class="small text-muted">Received by: <span class="text-dark"><?= e($stock['stock_added_by_name'] ?: 'System') ?></span></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small fw-semibold">BRAND &amp; NOTES</div>
                <div class="small fw-bold text-dark text-uppercase mt-1"><?= e($stock['brand_name'] ?: 'GRM GROUP') ?></div>
                <div class="small text-muted fst-italic"><?= e($stock['notes'] ?: 'No remarks recorded.') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Generated QR Items Grid Card -->
<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-dark">
                <i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i>Generated QR Items (<?= count($items) ?>)
            </h6>
            <span class="small text-muted">All individual QR barcodes generated for this stock line</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <input type="text" id="qrSearchInput" class="form-control form-control-sm" placeholder="Filter QR codes..." style="max-width: 220px;" oninput="filterQrCards(this.value)">
        </div>
    </div>
    <div class="card-body p-3">
        <?php if (empty($items)): ?>
            <div class="text-center py-4 text-muted small">No QR items recorded for this batch.</div>
        <?php else: ?>
            <?php
                // Format MM/YYYY date code
                $dateSrc = !empty($stock['purchase_date']) ? $stock['purchase_date'] : $stock['stock_added_at'];
                $dateLabel = !empty($dateSrc) ? date('m/Y', strtotime($dateSrc)) : '';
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
                                    <div class="d-flex flex-column align-items-center justify-content-center py-2 my-auto">
                                        <div class="qr-canvas-holder p-1 bg-white border rounded shadow-xs" id="qr-canvas-<?= (int)$item['id'] ?>" data-code="<?= e($item['qr_code']) ?>" data-size="92" style="width: 100px; height: 100px; display: flex; align-items: center; justify-content: center;"></div>
                                        <div class="font-monospace fw-bold text-dark mt-2" style="font-size: 12px; letter-spacing: 0.4px;"><?= e($rollMonthYear) ?> &middot; <span class="text-primary"><?= e($rollVarLabel) ?></span></div>
                                        <?php if (!empty($item['is_damaged']) && !empty($item['damage_label'])): ?>
                                            <div class="text-danger fw-bold mt-1 text-truncate w-100 text-center" style="font-size: 10px;" title="<?= e($item['damage_label']) ?>"><?= e($item['damage_label']) ?></div>
                                        <?php elseif (!empty($item['is_used_in_program']) && !empty($item['used_program_label'])): ?>
                                            <div class="text-success fw-bold mt-1 text-truncate w-100 text-center" style="font-size: 10px;" title="<?= e($item['used_program_label']) ?>"><?= e($item['used_program_label']) ?></div>
                                        <?php endif; ?>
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
                                ? formatQrStickerDateLine($stock['purchased_date'] ?? ($stock['purchase_date'] ?? null), $stock['expiry_date'] ?? null)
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
    const canvas = card.querySelector('canvas');
    const qrDataUrl = canvas ? canvas.toDataURL('image/png') : '';
    const clone = card.querySelector('.card-body > div:first-child').cloneNode(true);
    const qrHolder = clone.querySelector('.qr-canvas-holder');
    if (qrHolder && qrDataUrl) {
        qrHolder.innerHTML = '<img src="' + qrDataUrl + '" style="width:76px;height:76px;">';
    }
    const w = window.open('', '_blank', 'width=420,height=320');
    if (!w) return;
    w.document.write('<html><head><title>Print Label</title>' +
        '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">' +
        '<style>body{padding:16px;font-family:Inter,sans-serif;} @media print{body{padding:0;}}</style></head>' +
        '<body><div class="border rounded p-3" style="max-width:340px;">' + clone.innerHTML + '</div>' +
        '<script>window.onload=function(){window.print();setTimeout(function(){window.close();},300);};<\/script></body></html>');
    w.document.close();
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
