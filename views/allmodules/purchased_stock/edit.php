<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="mb-1"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Purchased Stock: <span class="font-monospace text-primary"><?= e($stock['batch_code']) ?></span></h2>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= e($listUrl) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Purchased Stock
        </a>
    </div>
</div>

<form action="<?= url('production/purchased-stock/edit/' . (int)$stock['generation_id']) ?>" method="POST" id="editStockForm">
    <?= CSRF::field() ?>

    <!-- 1. Stock Line & Roll Metadata -->
    <div class="card border shadow-sm mb-4">
        <div class="card-header bg-light py-2 px-3 fw-bold small text-uppercase text-secondary d-flex align-items-center gap-2">
            <i class="bi bi-info-circle me-1 text-primary"></i> 1. Stock Line &amp; Roll Metadata
            <span class="badge bg-info-subtle text-primary border border-info-subtle ms-1">Dates &amp; Notes Editable</span>
        </div>
        <div class="card-body p-3">
            <?php
                $metaMrp = (float)($stock['mrp'] ?? 0);
                $metaSelling = (float)($stock['selling_price'] ?? 0);
                $metaPurchase = (float)($stock['purchase_price'] ?: ($stock['unit_price'] ?? 0));
                $metaVarCode = trim((string)($stock['variant_code'] ?? ''));
                if ($metaVarCode === '' && !empty($stock['variant_id'])) {
                    $metaVarCode = 'V' . str_pad((string)(int)$stock['variant_id'], 4, '0', STR_PAD_LEFT);
                }
            ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Item / Material</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="<?= e($stock['item_name']) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Roll Number / Identifier</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="<?= e($stock['roll_number'] ?: ($metaVarCode ?: '—')) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Weight (kg) / Variant</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="<?= (float)($stock['weight_kg'] ?? 0) > 0 ? formatCleanNumber((float)$stock['weight_kg'], 2) . ' kg' : ($metaVarCode ?: '—') ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Brand Name</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="<?= e($stock['brand_name'] ?: 'GRM GROUP') ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Color<?= !empty($stock['size_name']) ? ' / Size' : '' ?></label>
                    <input type="text" class="form-control form-control-sm bg-light" value="<?= e(trim(($stock['color_name'] ?: '—') . (!empty($stock['size_name']) ? ' · Size: ' . $stock['size_name'] : ''))) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Design Name / Pattern</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="<?= e($stock['design_name'] ?: '—') ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Purchased Price (₹)</label>
                    <input type="text" class="form-control form-control-sm bg-light fw-semibold" value="<?= formatCurrency($metaPurchase) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">MRP (₹)</label>
                    <input type="text" class="form-control form-control-sm bg-light fw-semibold" value="<?= $metaMrp > 0 ? formatCurrency($metaMrp) : '—' ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-success">Selling Price (₹)</label>
                    <input type="text" class="form-control form-control-sm bg-success-subtle text-success border-success-subtle fw-bold" value="<?= $metaSelling > 0 ? formatCurrency($metaSelling) : '—' ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Purchased Date</label>
                    <input type="date" name="purchased_date" class="form-control form-control-sm" value="<?= e(!empty($stock['purchased_date']) ? substr((string)$stock['purchased_date'], 0, 10) : (!empty($stock['purchase_date']) ? date('Y-m-d', strtotime((string)$stock['purchase_date'])) : '')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control form-control-sm" value="<?= e(!empty($stock['expiry_date']) ? substr((string)$stock['expiry_date'], 0, 10) : '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-muted">Notes &amp; Remarks</label>
                    <input type="text" name="notes" class="form-control form-control-sm" value="<?= e($stock['notes'] ?? '') ?>" placeholder="Optional remarks...">
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Individual QR Labels Table -->
    <div class="card border shadow-sm mb-4">
        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold small text-uppercase text-secondary">
                <i class="bi bi-upc-scan me-1 text-primary"></i> 2. Individual QR Labels (<?= count($items) ?>)
            </span>
            <span class="small text-muted">Total Qty: <strong class="text-dark"><?= formatCleanNumber((float)$stock['purchase_qty'], 2) ?> <?= e($stock['unit'] ?: 'PCS') ?></strong></span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 13.5px;">
                <thead class="table-light text-uppercase small">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th style="min-width: 270px;">Generated QR Label Format</th>
                        <th style="min-width: 150px;">Piece Tag / Status</th>
                        <th style="min-width: 140px;">MRP / Selling Price</th>
                        <th style="min-width: 130px;">Color / Size</th>
                        <th style="min-width: 150px;">Design Pattern</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $dateSrc = !empty($stock['purchased_date']) ? $stock['purchased_date'] : (!empty($stock['purchase_date']) ? $stock['purchase_date'] : $stock['stock_added_at']);
                        $dateLabel = function_exists('formatAlphaNumMonthYear')
                            ? formatAlphaNumMonthYear((string)$dateSrc)
                            : (!empty($dateSrc) ? date('m/Y', strtotime($dateSrc)) : '');
                        $brandDisplay = strtoupper((string)($stock['brand_name'] ?: 'GRM GROUP'));
                        $rollColor = $stock['color_name'] ?? '';
                        $rollSize = $stock['size_name'] ?? '';
                        $rollDesign = $stock['design_name'] ?? '';
                        $isFabricRoll = strtoupper((string)($stock['item_type'] ?? '')) === 'FABRIC_ROLL';
                        $isThirdParty = !in_array(strtoupper((string)($stock['item_type'] ?? '')), ['FABRIC_ROLL', 'RAW_MATERIAL'], true);
                        $concernTitle = strtoupper((string)($stock['concern_name'] ?: (function_exists('currentConcern') ? (currentConcern()['name'] ?? 'GRM INVENTORY') : 'GRM INVENTORY')));
                        $catParts = array_filter([
                            $stock['category_name'] ?? '',
                            $stock['subcategory_name'] ?? '',
                            $stock['sub_subcategory_name'] ?? '',
                        ]);
                        $defaultProductLine = !empty($stock['item_name']) ? $stock['item_name'] : (!empty($catParts) ? implode(' - ', $catParts) : 'PRODUCT');
                    ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                            $itemColor = trim((string)($item['color_name'] ?: $rollColor));
                            $itemSize = trim((string)($item['size_name'] ?: $rollSize));
                            $itemDesign = trim((string)($item['design_name'] ?: $rollDesign));
                            $itemVarId = (int)($item['variant_id'] ?? ($stock['variant_id'] ?? 0));
                            $itemVarCode = trim((string)($item['variant_code'] ?? ($stock['variant_code'] ?? '')));
                            if ($itemVarCode === '' && $itemVarId > 0) {
                                $itemVarCode = 'V' . str_pad((string)$itemVarId, 4, '0', STR_PAD_LEFT);
                            }
                            $cardQrCode = ($isThirdParty && $itemVarCode !== '') ? $itemVarCode : (string)$item['qr_code'];
                            $itemMrp = (float)($item['mrp'] ?? 0) > 0 ? (float)$item['mrp'] : $metaMrp;
                            $itemSell = (float)($item['selling_price'] ?? 0) > 0 ? (float)$item['selling_price'] : $metaSelling;
                            $attrText = implode(' / ', array_filter([$itemSize, $itemColor]));
                            $stockDateCaption = function_exists('formatQrStickerDateLine')
                                ? formatQrStickerDateLine($stock['purchased_date'] ?? ($stock['purchase_date'] ?? null), null)
                                : ($dateLabel !== '' ? 'Pur: ' . $dateLabel : '');
                        ?>
                        <tr>
                            <td class="text-muted small fw-semibold"><?= (int)$item['sequence_num'] ?></td>
                            <td>
                                <?php if ($isFabricRoll): ?>
                                    <?php
                                        $rollMonthYear = date('M Y', strtotime((string)($item['created_at'] ?? ($dateSrc ?: 'now'))));
                                        $rollVarLabel = $itemVarCode !== '' ? ($itemVarCode . ' (#' . $itemVarId . ')') : ('VID: #' . $itemVarId);
                                    ?>
                                    <div class="d-inline-flex flex-column align-items-center p-2 border rounded bg-white text-center shadow-xs" style="min-width: 150px;">
                                        <div class="qr-canvas-holder p-1 bg-white border rounded" id="qr-canvas-<?= (int)$item['id'] ?>" data-code="<?= e($item['qr_code']) ?>" data-size="76"></div>
                                        <div class="font-monospace fw-bold text-dark mt-1" style="font-size: 11px;"><?= e($rollMonthYear) ?> &middot; <span class="text-primary"><?= e($rollVarLabel) ?></span></div>
                                    </div>
                                <?php elseif ($isThirdParty): ?>
                                    <div class="p-2 border rounded bg-white shadow-xs" style="max-width: 265px;">
                                        <div class="text-center fw-bold text-secondary text-uppercase text-truncate mb-1 pb-1 border-bottom" style="font-size: 10.5px; letter-spacing: 0.4px;">
                                            <?= e($concernTitle) ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="d-flex flex-column align-items-center flex-shrink-0">
                                                <div class="qr-canvas-holder p-1 bg-white border rounded" id="qr-canvas-<?= (int)$item['id'] ?>" data-code="<?= e($cardQrCode) ?>" data-size="72" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;"></div>
                                                <?php if ($itemVarCode !== ''): ?>
                                                    <div class="font-monospace fw-bold text-dark mt-1" style="font-size: 10.5px;"><?= e($itemVarCode) ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="min-w-0 text-start">
                                                <div class="fw-bolder text-truncate text-uppercase" style="font-size: 12.5px; color: #881337;">
                                                    <?= e($brandDisplay) ?>
                                                </div>
                                                <div class="fw-semibold text-dark text-truncate" style="font-size: 11px;" title="<?= e($defaultProductLine) ?>">
                                                    <?= e($defaultProductLine) ?>
                                                </div>
                                                <?php if ($attrText !== ''): ?>
                                                    <div class="fw-semibold text-dark" style="font-size: 11.5px;"><?= e($attrText) ?></div>
                                                <?php endif; ?>
                                                <?php if ($stockDateCaption !== ''): ?>
                                                    <div class="fw-semibold text-secondary" style="font-size: 10px;"><?= e($stockDateCaption) ?></div>
                                                <?php endif; ?>
                                                <?php if ($itemMrp > 0 && $itemSell > 0 && $itemMrp > $itemSell): ?>
                                                    <div class="text-muted text-decoration-line-through" style="font-size: 10.5px;">MRP: <?= formatCurrency($itemMrp, 0) ?></div>
                                                    <div class="fw-bold text-success" style="font-size: 12px;">Disc: <?= formatCurrency($itemSell, 0) ?></div>
                                                <?php elseif ($itemSell > 0): ?>
                                                    <div class="fw-bold text-success" style="font-size: 12px;">Price: <?= formatCurrency($itemSell, 0) ?></div>
                                                <?php elseif ($itemMrp > 0): ?>
                                                    <div class="fw-bold text-dark" style="font-size: 11.5px;">MRP: <?= formatCurrency($itemMrp, 0) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="d-inline-flex flex-column align-items-center p-2 border rounded bg-white text-center shadow-xs" style="min-width: 130px;">
                                        <div class="fw-bold text-dark text-uppercase mb-1" style="font-size: 9px; letter-spacing: 0.03em;">
                                            <?= e($brandDisplay) ?>
                                        </div>
                                        <div class="qr-canvas-holder" id="qr-canvas-<?= (int)$item['id'] ?>" data-code="<?= e($item['qr_code']) ?>" data-size="64"></div>
                                        <div class="mt-1 font-monospace text-primary" style="font-size: 10px; font-weight: bold;">
                                            <?= e($item['qr_code']) ?>
                                            <?php if ($dateLabel !== ''): ?>
                                                <span class="text-muted fw-normal" style="font-size: 9px;">(<?= e($dateLabel) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="font-monospace fw-bold text-primary small"><?= e($item['qr_code']) ?></div>
                                <?php if (!empty($item['is_used_in_program'])): ?>
                                    <span class="badge bg-success text-white px-2 py-1 mt-1" style="font-size: 10px; font-weight: 600;">
                                        <i class="bi bi-check-circle-fill me-1"></i>Used Roll
                                    </span>
                                    <?php if (!empty($item['used_program_label'])): ?>
                                        <div class="text-success fw-bold mt-1 text-truncate" style="font-size: 10px; max-width: 140px;" title="<?= e($item['used_program_label']) ?>">
                                            <?= e($item['used_program_label']) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border px-2 py-1 mt-1" style="font-size: 10px;">In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($itemSell > 0): ?>
                                    <div class="fw-bold text-success"><?= formatCurrency($itemSell) ?></div>
                                <?php else: ?>
                                    <div class="text-muted">—</div>
                                <?php endif; ?>
                                <?php if ($itemMrp > 0): ?>
                                    <div class="small text-muted">MRP: <?= formatCurrency($itemMrp) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark"><?= e(trim($itemColor . ($itemSize !== '' ? ($itemColor !== '' ? ' / ' : '') . $itemSize : '')) ?: '—') ?></span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark"><?= e($itemDesign ?: '—') ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="d-flex justify-content-between align-items-center mb-5">
        <a href="<?= e($viewUrl) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle me-1"></i> Cancel
        </a>
        <button type="submit" class="btn btn-primary fw-bold px-4" id="saveEditBtn">
            <i class="bi bi-check2-circle me-1"></i> Save Changes
        </button>
    </div>
</form>

<!-- QR Code Generator JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.qr-canvas-holder').forEach(function(el) {
        const code = el.getAttribute('data-code');
        const qrSize = parseInt(el.getAttribute('data-size') || '72', 10) || 72;
        if (code && window.QRCode) {
            new QRCode(el, {
                text: code,
                width: qrSize,
                height: qrSize,
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    });
});
</script>
