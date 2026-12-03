<?php
$items = $gen['items'] ?? [];
$totalLabels = count($items);
$concernName = trim((string)($concern['name'] ?? ($batch['concern_name'] ?? '')));
$brandLabel = trim((string)($gen['brand_name'] ?? '')) ?: ($concernName ?: 'GRM APPARELS');
$productTitle = trim((string)($gen['product_name'] ?? ($batch['product_name'] ?? ($batch['program_name'] ?? ($batch['name'] ?? 'Finished Garment')))));
$defaultSubSub = trim((string)($batch['sub_subcategory_name'] ?? ''));
$isPrinted = !empty($gen['labels_printed_at']);
$printCount = (int)($gen['labels_print_count'] ?? 0);
$stitchDateCaption = function_exists('formatQrStickerDateLine')
    ? formatQrStickerDateLine($gen['purchased_date'] ?? null, $gen['expiry_date'] ?? null)
    : '';

// Map stitching batch item sub-subcategories per variant_id or Size|Color
$subSubByVid = [];
$subSubByAttr = [];
$srcBatchItems = $batchItems ?? (class_exists('StitchingBatch') && !empty($batch['id']) ? StitchingBatch::getItems((int)$batch['id']) : []);
foreach ($srcBatchItems as $bi) {
    $subSub = trim((string)($bi['sub_subcategory_name'] ?? ''));
    if ($subSub === '') continue;
    $bVid = (int)($bi['variant_id'] ?? 0);
    if ($bVid > 0) {
        $subSubByVid[$bVid] = $subSub;
    }
    $bKey = strtoupper(trim((string)($bi['size_name'] ?? '')) . '|' . trim((string)($bi['color_name'] ?? '')));
    if ($bKey !== '|') {
        $subSubByAttr[$bKey] = $subSub;
    }
}

// Build one QR card per piece in $items (e.g., 50 pcs -> 50 QR labels)
$variantCards = [];
foreach ($items as $it) {
    $vid = (int)($it['variant_id'] ?? 0);
    $sizeStr = trim((string)($it['size_name'] ?: 'Standard'));
    $colorStr = trim((string)($it['color_name'] ?: 'Standard'));
    $attrKey = strtoupper($sizeStr . '|' . $colorStr);

    $vCode = trim((string)($it['variant_code'] ?? ''));
    if ($vCode === '' && $vid > 0) {
        $vCode = 'V' . str_pad((string)$vid, 4, '0', STR_PAD_LEFT);
    }
    if ($vCode === '') {
        $rawQr = trim((string)($it['qr_code'] ?? ''));
        $vCode = str_contains($rawQr, '-') ? explode('-', $rawQr)[0] : ($rawQr ?: 'V0001');
    }
    $subSubStr = ($vid > 0 && isset($subSubByVid[$vid]))
        ? $subSubByVid[$vid]
        : ($subSubByAttr[$attrKey] ?? $defaultSubSub);

    $variantCards[] = [
        'variant_id'           => $vid,
        'variant_code'         => $vCode,
        'sub_subcategory_name' => $subSubStr,
        'size_name'            => $sizeStr,
        'color_name'           => $colorStr,
        'mrp'                  => (float)($it['mrp'] ?? 0),
        'selling_price'        => (float)($it['selling_price'] ?? 0),
        'qty'                  => 1,
        'sample_qrs'           => !empty($it['qr_code']) ? [$it['qr_code']] : [],
    ];
}
$totalVariants = count($variantCards);
?>
<style>
.variant-qr-card {
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    page-break-inside: avoid;
    break-inside: avoid;
}
.variant-qr-box {
    width: 86px;
    height: 86px;
    padding: 4px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.variant-price-text {
    font-size: 1.05rem;
    font-weight: 800;
    color: #881337;
}
@media print {
    .sidebar, .top-navbar, .app-footer, .no-print, .alert {
        display: none !important;
    }
    .main-content, .page-content, .container-fluid {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        background: #fff !important;
    }
    .variant-print-hidden {
        display: none !important;
    }
    #variantQrCardsGrid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 12px !important;
    }
    #variantQrCardsGrid > .variant-card-col {
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
    }
    .variant-qr-card {
        box-shadow: none !important;
        border: 1.5px solid #0f172a !important;
    }
}
</style>

<div class="page-header mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h2 class="mb-0"><i class="bi bi-qr-code me-2 text-primary"></i>Garment QR Labels</h2>
            <span class="badge bg-dark font-monospace fs-6"><?= e($gen['batch_code'] ?? '') ?></span>
            <span id="labelPrintStatusBadge" class="badge <?= $isPrinted ? 'bg-success' : 'bg-warning text-dark' ?>">
                <?php if ($isPrinted): ?>
                    <i class="bi bi-printer-fill me-1"></i>Labels Printed (<?= $printCount ?>x)
                <?php else: ?>
                    <i class="bi bi-hourglass-split me-1"></i>Ready to Print
                <?php endif; ?>
            </span>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= url('production/stitching') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Stitching
        </a>
        <?php if (hasPermission('stitching', 'create') || hasPermission('stitching', 'edit')): ?>
            <a href="<?= url('production/stitching/qr/' . (int)$batch['id']) ?>" class="btn btn-outline-warning text-dark fw-semibold">
                <i class="bi bi-pencil-square me-1"></i> Edit QR Config
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-outline-primary fw-semibold px-3" id="btnOpenStitchingPrintConfig" data-bs-toggle="modal" data-bs-target="#modalTscPrinterConfig">
            <i class="bi bi-sliders me-1"></i> Print Config
        </button>
        <button type="button" class="btn btn-dark fw-semibold px-3" id="btnPrintStitchingLabels" onclick="triggerStitchingLabelPrint(null)">
            <i class="bi bi-printer-fill me-1"></i> Print All Variant QRs (<?= $totalVariants ?>)
        </button>
    </div>
</div>

<?php if (empty($variantCards)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-qr-code fs-1 d-block mb-2"></i>
            No variant QR labels found for this batch.
        </div>
    </div>
<?php else: ?>
    <div class="row g-3" id="variantQrCardsGrid">
        <?php foreach ($variantCards as $vIdx => $vc): ?>
            <?php
                $vNum = $vIdx + 1;
                $vCode = $vc['variant_code'];
                $subSubName = trim((string)($vc['sub_subcategory_name'] ?? ''));
                $mrpVal = (float)$vc['mrp'];
                $spVal = (float)$vc['selling_price'];
                $mrpText = $mrpVal > 0 ? ('₹' . ((abs($mrpVal - round($mrpVal)) < 0.005) ? number_format($mrpVal, 0) : number_format($mrpVal, 2))) : '';
                $spText = $spVal > 0 ? ('₹' . ((abs($spVal - round($spVal)) < 0.005) ? number_format($spVal, 0) : number_format($spVal, 2))) : '';
            ?>
            <div class="col-12 col-sm-6 col-lg-3 variant-card-col" id="variant-card-<?= $vNum ?>">
                <div class="card h-100 variant-qr-card"
                     data-qr-code="<?= e($vCode) ?>"
                     data-concern="<?= e($concernName) ?>"
                     data-brand="<?= e($brandLabel) ?>"
                     data-sub-subcategory="<?= e($subSubName) ?>"
                     data-product-name="<?= e($productTitle) ?>"
                     data-size="<?= e($vc['size_name']) ?>"
                     data-color="<?= e($vc['color_name']) ?>"
                     data-attributes="<?= e($vc['size_name'] . ' / ' . $vc['color_name']) ?>"
                     data-date-caption="<?= e($stitchDateCaption) ?>"
                     data-mrp="<?= e($mrpText) ?>"
                     data-selling-price="<?= e($spText) ?>">
                    <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                        <span class="small fw-bold text-secondary">Variant #<?= $vNum ?> of <?= $totalVariants ?></span>
                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="bi bi-check-circle-fill me-1"></i><?= number_format((int)$vc['qty']) ?> pcs Ready
                        </span>
                    </div>
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <?php if ($concernName !== ''): ?>
                                <div class="text-center fw-bold text-secondary text-uppercase text-truncate mb-2 pb-1 border-bottom" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                    <?= e($concernName) ?>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-center align-items-center gap-3 py-1">
                                <!-- Left Side: QR + Variant ID Below -->
                                <div class="d-flex flex-column align-items-center flex-shrink-0">
                                    <div class="variant-qr-box shadow-xs" id="variant_qr_<?= $vNum ?>" data-qr="<?= e($vCode) ?>"></div>
                                    <div class="font-monospace fw-bold text-dark mt-1" style="font-size: 11.5px; letter-spacing: 0.4px;"><?= e($vCode) ?></div>
                                </div>
                                <!-- Right Side: Brand, Sub-Subcategory, Size / Color, MRP, Disc -->
                                <div class="min-w-0 text-start">
                                    <div class="fw-bolder text-truncate text-uppercase" style="font-size: 13.5px; letter-spacing: 0.3px; color: #881337;">
                                        <?= e($brandLabel) ?>
                                    </div>
                                    <?php if ($subSubName !== ''): ?>
                                        <div class="fw-semibold text-dark text-truncate mb-1" style="font-size: 11.5px; letter-spacing: 0.2px;">
                                            <?= e($subSubName) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="fw-semibold text-dark mb-1" style="font-size: 12.5px;">
                                        <?= e($vc['size_name']) ?> / <?= e($vc['color_name']) ?>
                                    </div>
                                    <?php if ($stitchDateCaption !== ''): ?>
                                        <div class="fw-semibold text-secondary mb-0.5" style="font-size: 10.5px;">
                                            <?= e($stitchDateCaption) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($mrpText !== ''): ?>
                                        <div class="text-muted text-decoration-line-through mb-0.5" style="font-size: 12px;">
                                            MRP: <?= e($mrpText) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($spText !== ''): ?>
                                        <div class="fw-bold" style="font-size: 13.5px; color: #15803d;">
                                            Disc: <?= e($spText) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-end gap-1 pt-2 mt-2 border-top no-print">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="copyVariantQrCode('<?= e($vCode) ?>', this)" title="Copy Variant QR Code">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="triggerStitchingLabelPrint(<?= $vNum ?>)" title="Print This Variant Label">
                                    <i class="bi bi-printer"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- TSC TE244 Printer & Dynamic Label Layout Settings Modal -->
<div class="modal fade no-print" id="modalTscPrinterConfig" tabindex="-1" aria-labelledby="modalTscPrinterConfigLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: min(96vw, 1180px);">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header py-2.5 px-3" style="background: #1f242d; color: #fff;">
                <h6 class="modal-title mb-0 fw-bold d-flex align-items-center gap-2" id="modalTscPrinterConfigLabel">
                    <i class="bi bi-sliders text-warning"></i>
                    <span>TSC TE244 Printer &amp; Dynamic Label Layout Settings</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 bg-light-subtle">
                <div class="row g-3">
                    <!-- Left Controls -->
                    <div class="col-lg-5 d-flex flex-column gap-3">
                        <!-- 1. Sticker Dimensions -->
                        <div class="card border shadow-xs">
                            <div class="card-body p-3">
                                <div class="fw-bold small text-dark mb-2"><i class="bi bi-bounding-box text-primary me-1"></i>1. Sticker Dimensions</div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscWidthMm">Sticker Width (mm)</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscWidthMm" value="41" min="15" max="120">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscHeightMm">Sticker Height (mm)</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscHeightMm" value="24" min="15" max="120">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscColumns">Roll Columns</label>
                                        <select class="form-select form-select-sm tsc-cfg-input" id="tscColumns">
                                            <option value="2" selected>2 Columns (Dual Roll)</option>
                                            <option value="1">1 Column (Single Roll)</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscGapMm">Row Gap (mm)</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscGapMm" value="2" min="0" max="20">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small text-primary mb-1" for="tscCol2Shift"><i class="bi bi-arrow-left-right me-1"></i>2nd Sticker (Right Column) X Shift (dots)</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscCol2Shift" value="0" min="-200" max="200">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. QR Code Alignment (Left Column) -->
                        <div class="card border shadow-xs">
                            <div class="card-body p-3">
                                <div class="fw-bold small text-dark mb-2"><i class="bi bi-qr-code text-success me-1"></i>2. QR Code Alignment (Left Column)</div>
                                <div class="row g-2">
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscQrX">QR X (dots)</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscQrX" value="16" min="0" max="300">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscQrY">QR Y (dots)</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscQrY" value="34" min="0" max="300">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscQrSize">QR Size</label>
                                        <select class="form-select form-select-sm tsc-cfg-input" id="tscQrSize">
                                            <option value="2">Size 2 (Small)</option>
                                            <option value="3" selected>Size 3 (Medium)</option>
                                            <option value="4">Size 4 (Large)</option>
                                            <option value="5">Size 5 (XL)</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscSubX">Code Subtitle X</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscSubX" value="16" min="0" max="300">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscSubY">Code Subtitle Y</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscSubY" value="128" min="0" max="300">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Text Positions (Right Column) -->
                        <div class="card border shadow-xs">
                            <div class="card-body p-3">
                                <div class="fw-bold small text-dark mb-2"><i class="bi bi-fonts text-info me-1"></i>3. Text Positions (Right Column)</div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscTextX">Right Text X Offset</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscTextX" value="116" min="0" max="400">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-muted mb-1" for="tscFontSize">TSPL Font Size</label>
                                        <select class="form-select form-select-sm tsc-cfg-input" id="tscFontSize">
                                            <option value="1">Font 1 (Tiny)</option>
                                            <option value="2" selected>Font 2 (Standard)</option>
                                            <option value="3">Font 3 (Medium)</option>
                                            <option value="4">Font 4 (Large)</option>
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscHeaderY">Header Y</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscHeaderY" value="14" min="-1" max="300">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscTitleY">Title Y</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscTitleY" value="34" min="0" max="300">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscVarY">Variant Y</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscVarY" value="58" min="0" max="300">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscDateY">Date Y</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscDateY" value="82" min="0" max="300">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscMrpY">MRP Y</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscMrpY" value="100" min="0" max="300">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small text-muted mb-1" for="tscSpY">Disc Y</label>
                                        <input type="number" class="form-control form-control-sm tsc-cfg-input" id="tscSpY" value="120" min="0" max="300">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Live Dual-Sticker Preview -->
                    <div class="col-lg-7">
                        <div class="card border h-100">
                            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                                <span class="fw-bold small text-dark"><i class="bi bi-eye text-primary me-1"></i>Live Dual-Sticker Preview</span>
                                <span class="badge bg-primary-subtle text-primary border" id="tscPreviewBadge">Dual Roll 40mm × 25mm</span>
                            </div>
                            <div class="card-body d-flex flex-column justify-content-center align-items-center" style="background: #e2e5ea; min-height: 360px;">
                                <div class="bg-white rounded-3 shadow-sm p-3 d-flex justify-content-center align-items-center gap-3 flex-wrap" id="tscLivePreviewStage"></div>
                                <div class="small text-muted mt-3" id="tscPreviewCaption">
                                    <i class="bi bi-info-circle me-1"></i>Simulating physical 2-column TSC thermal sticker roll layout.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white py-2 px-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnTscTestPrint">
                    <i class="bi bi-printer me-1"></i>Test Print 1 Sticker
                </button>
                <button type="button" class="btn btn-sm btn-primary fw-semibold" id="btnSaveTscConfig">
                    <i class="bi bi-check-lg me-1"></i>Save Printer Configuration
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const TSC_CFG_STORAGE_KEY = 'grm_tsc_label_config_v2';

function getDefaultTscConfig() {
    return {
        widthMm: 41,
        heightMm: 24,
        columns: 2,
        gapMm: 2,
        col2Shift: 0,
        qrX: 16,
        qrY: 34,
        qrSize: 3,
        subX: 16,
        subY: 128,
        textX: 116,
        fontSize: 2,
        headerY: 14,
        titleY: 34,
        varY: 58,
        dateY: 82,
        mrpY: 100,
        spY: 120
    };
}

function getSavedTscConfig() {
    const def = getDefaultTscConfig();
    try {
        const raw = localStorage.getItem(TSC_CFG_STORAGE_KEY);
        if (!raw) return def;
        return Object.assign({}, def, JSON.parse(raw));
    } catch (e) {
        return def;
    }
}

function readTscConfigFromInputs() {
    const num = (id, fb) => {
        const v = parseFloat(document.getElementById(id)?.value);
        return Number.isFinite(v) ? v : fb;
    };
    const def = getDefaultTscConfig();
    return {
        widthMm: num('tscWidthMm', def.widthMm),
        heightMm: num('tscHeightMm', def.heightMm),
        columns: parseInt(document.getElementById('tscColumns')?.value || String(def.columns), 10) || 2,
        gapMm: num('tscGapMm', def.gapMm),
        col2Shift: num('tscCol2Shift', def.col2Shift),
        qrX: num('tscQrX', def.qrX),
        qrY: num('tscQrY', def.qrY),
        qrSize: parseInt(document.getElementById('tscQrSize')?.value || String(def.qrSize), 10) || 3,
        subX: num('tscSubX', def.subX),
        subY: num('tscSubY', def.subY),
        textX: num('tscTextX', def.textX),
        fontSize: parseInt(document.getElementById('tscFontSize')?.value || String(def.fontSize), 10) || 2,
        headerY: num('tscHeaderY', def.headerY),
        titleY: num('tscTitleY', def.titleY),
        varY: num('tscVarY', def.varY),
        dateY: num('tscDateY', def.dateY),
        mrpY: num('tscMrpY', def.mrpY),
        spY: num('tscSpY', def.spY)
    };
}

function writeTscConfigToInputs(cfg) {
    const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val; };
    setVal('tscWidthMm', cfg.widthMm);
    setVal('tscHeightMm', cfg.heightMm);
    setVal('tscColumns', String(cfg.columns));
    setVal('tscGapMm', cfg.gapMm);
    setVal('tscCol2Shift', cfg.col2Shift);
    setVal('tscQrX', cfg.qrX);
    setVal('tscQrY', cfg.qrY);
    setVal('tscQrSize', String(cfg.qrSize));
    setVal('tscSubX', cfg.subX);
    setVal('tscSubY', cfg.subY);
    setVal('tscTextX', cfg.textX);
    setVal('tscFontSize', String(cfg.fontSize));
    setVal('tscHeaderY', cfg.headerY);
    setVal('tscTitleY', cfg.titleY);
    setVal('tscVarY', cfg.varY);
    setVal('tscDateY', cfg.dateY);
    setVal('tscMrpY', cfg.mrpY);
    setVal('tscSpY', cfg.spY);
}

function renderTscStickerHtml(cfg, data, labelBadge = '') {
    const scale = 0.85;
    const widthMm = Math.max(15, Number(cfg.widthMm || 41));
    const heightMm = Math.max(15, Number(cfg.heightMm || 24));
    const colDots = Math.round(widthMm * 8);
    const heightDots = Math.round(heightMm * 8);
    const stickerW = Math.round(colDots * scale);
    const stickerH = Math.round(heightDots * scale);
    const qrDots = Math.max(36, Math.min(130, (parseInt(cfg.qrSize, 10) || 3) * 25));
    const qrPx = Math.round(qrDots * scale);
    const fontNum = parseInt(cfg.fontSize, 10) || 2;
    const fontPx = Math.round(({ 1: 11, 2: 14, 3: 17, 4: 21 }[fontNum] || 14) * scale);
    const smallFontPx = Math.max(8, Math.round(10 * scale));
    const esc = (v) => String(v || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    const isCol2 = data.colIndex === 2;
    const shiftPx = isCol2 ? Math.round((Number(cfg.col2Shift) || 0) * scale) : 0;
    const qrLeft = Math.round((Number(cfg.qrX) || 0) * scale) + shiftPx;
    const qrTop = Math.round((Number(cfg.qrY) || 0) * scale);
    const subLeft = Math.round((Number(cfg.subX) || 0) * scale) + shiftPx;
    const subTop = Math.round((Number(cfg.subY) || 0) * scale);
    const txtLeft = Math.round((Number(cfg.textX) || 0) * scale) + shiftPx;
    const txtMaxW = Math.max(40, stickerW - txtLeft - 6);
    const headerDotsY = Number.isFinite(Number(cfg.headerY)) ? Number(cfg.headerY) : 14;
    const headerTop = Math.round(headerDotsY * scale);
    const titleTop = Math.round((Number(cfg.titleY) || 0) * scale);
    const varTop = Math.round((Number(cfg.varY) || 0) * scale);
    const dateDotsY = Number.isFinite(Number(cfg.dateY)) ? Number(cfg.dateY) : 82;
    const dateTop = Math.round(dateDotsY * scale);
    const mrpTop = Math.round((Number(cfg.mrpY) || 0) * scale);
    const spTop = Math.round((Number(cfg.spY) || 0) * scale);

    const concern = esc((data.concern || '').slice(0, 28));
    const brandTxt = String(data.brand || '').trim();
    const prodTxt = String(data.subSubcategory || data.productName || 'PRODUCT').trim();
    const titleTxt = esc((brandTxt ? (brandTxt + ' ' + prodTxt) : prodTxt).slice(0, 22));
    const attrs = esc((data.attributes || '').slice(0, 22));
    const dateRaw = String(data.dateCaption || '').trim();
    const purM = dateRaw.match(/Pur:\s*(\d{2})\/(\d{4})/i);
    const expM = dateRaw.match(/Exp:\s*(\d{2})\/(\d{4})/i);
    const dateCap = esc((purM && expM) ? `P:${purM[1]}/${purM[2].slice(2)} E:${expM[1]}/${expM[2].slice(2)}` : dateRaw.slice(0, 24));
    const mrp = esc(data.mrp || '');
    const sp = esc(data.sellingPrice || '');
    const code = esc(data.qrCode || '');
    const showConcern = Boolean(concern) && headerDotsY >= 0;

    return `
        <div class="border rounded bg-white position-relative overflow-hidden shadow-sm" style="width:${stickerW}px;height:${stickerH}px;flex-shrink:0;">
            ${labelBadge ? `<span class="badge bg-light text-secondary border position-absolute" style="top:2px;right:4px;font-size:8px;z-index:3;opacity:0.85;">${esc(labelBadge)}</span>` : ''}
            ${showConcern ? `<div class="position-absolute fw-bold text-secondary text-uppercase text-truncate" style="left:${qrLeft}px;top:${headerTop}px;max-width:${stickerW - Math.max(0, qrLeft) - 8}px;font-size:${smallFontPx}px;line-height:1.1;">${concern}</div>` : ''}
            <div class="position-absolute border rounded d-flex align-items-center justify-content-center bg-white tsc-qr-target" data-code="${code}" data-qr-px="${qrPx}" style="left:${qrLeft}px;top:${qrTop}px;width:${qrPx}px;height:${qrPx}px;"></div>
            <div class="position-absolute font-monospace fw-bold text-dark text-truncate" style="left:${subLeft}px;top:${subTop}px;max-width:${Math.max(36, txtLeft - subLeft - 4)}px;font-size:${smallFontPx}px;line-height:1.1;">${code}</div>
            <div class="position-absolute fw-bold text-uppercase text-truncate" style="left:${txtLeft}px;top:${titleTop}px;max-width:${txtMaxW}px;font-size:${fontPx}px;line-height:1.1;color:#881337;">${titleTxt}</div>
            <div class="position-absolute fw-semibold text-dark text-truncate" style="left:${txtLeft}px;top:${varTop}px;max-width:${txtMaxW}px;font-size:${fontPx}px;line-height:1.1;">${attrs}</div>
            ${dateCap ? `<div class="position-absolute fw-semibold text-secondary text-truncate" style="left:${txtLeft}px;top:${dateTop}px;max-width:${txtMaxW}px;font-size:${smallFontPx}px;line-height:1.1;">${dateCap}</div>` : ''}
            ${mrp ? `<div class="position-absolute text-muted text-decoration-line-through text-truncate" style="left:${txtLeft}px;top:${mrpTop}px;max-width:${txtMaxW}px;font-size:${smallFontPx}px;line-height:1.1;">MRP: ${mrp}</div>` : ''}
            ${sp ? `<div class="position-absolute fw-bold text-truncate" style="left:${txtLeft}px;top:${spTop}px;max-width:${txtMaxW}px;font-size:${fontPx}px;line-height:1.1;color:#15803d;">Disc: ${sp}</div>` : ''}
        </div>
    `;
}

function renderTscLivePreview(cfg) {
    const stage = document.getElementById('tscLivePreviewStage');
    const badge = document.getElementById('tscPreviewBadge');
    const caption = document.getElementById('tscPreviewCaption');
    if (!stage) return;

    const isDual = cfg.columns === 2;
    const totalW = isDual ? (cfg.widthMm * 2 + cfg.gapMm) : cfg.widthMm;
    const scale = 0.85;
    stage.style.gap = Math.max(4, Math.round(cfg.gapMm * 8 * scale)) + 'px';
    if (badge) badge.textContent = `${isDual ? 'Dual Roll' : 'Single Roll'} ${cfg.widthMm}×${cfg.heightMm}mm (Total ${totalW}mm)`;
    if (caption) caption.innerHTML = `<i class="bi bi-info-circle me-1"></i>Scale preview (${Math.round(cfg.widthMm * 8)}×${Math.round(cfg.heightMm * 8)} dots) · Col 2 shift: ${cfg.col2Shift} dots.`;

    const cards = document.querySelectorAll('#variantQrCardsGrid .variant-qr-card');
    const c1 = cards[0]?.dataset || {};
    const c2 = cards[1]?.dataset || c1;

    const d1 = {
        concern: c1.concern || '<?= e($concernName) ?>',
        brand: c1.brand || '<?= e($brandLabel) ?>',
        subSubcategory: c1.subSubcategory || '<?= e($defaultSubSub) ?>',
        productName: c1.productName || '<?= e($productTitle) ?>',
        attributes: c1.attributes || 'S / LAVENDER',
        dateCaption: c1.dateCaption || '<?= e($stitchDateCaption) ?>',
        mrp: c1.mrp || '',
        sellingPrice: c1.sellingPrice || '',
        qrCode: c1.qrCode || 'V0012',
        colIndex: 1
    };
    const d2 = {
        concern: c2.concern || d1.concern,
        brand: c2.brand || d1.brand,
        subSubcategory: c2.subSubcategory || d1.subSubcategory,
        productName: c2.productName || d1.productName,
        attributes: c2.attributes || d1.attributes,
        dateCaption: c2.dateCaption || d1.dateCaption,
        mrp: c2.mrp || d1.mrp,
        sellingPrice: c2.sellingPrice || d1.sellingPrice,
        qrCode: c2.qrCode || d1.qrCode,
        colIndex: 2
    };

    stage.innerHTML = renderTscStickerHtml(cfg, d1, '#1') + (isDual ? renderTscStickerHtml(cfg, d2, '#2') : '');
    if (typeof QRCode !== 'undefined') {
        stage.querySelectorAll('.tsc-qr-target').forEach(el => {
            const qrPx = parseInt(el.dataset.qrPx || '48', 10);
            el.innerHTML = '';
            new QRCode(el, {
                text: el.dataset.code || 'QR',
                width: Math.max(24, qrPx - 4),
                height: Math.max(24, qrPx - 4),
                correctLevel: QRCode.CorrectLevel.M
            });
        });
    }
}

function renderVariantQrCards() {
    if (typeof QRCode === 'undefined') return;
    document.querySelectorAll('.variant-qr-box').forEach(el => {
        if (el.dataset.rendered === '1') return;
        const code = el.getAttribute('data-qr') || '';
        if (!code) return;
        el.innerHTML = '';
        new QRCode(el, {
            text: code,
            width: 76,
            height: 76,
            colorDark: '#111827',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
        el.querySelectorAll('img').forEach(img => img.style.setProperty('display', 'none', 'important'));
        el.dataset.rendered = '1';
    });
}

function copyVariantQrCode(code, btn) {
    if (navigator.clipboard && code) {
        navigator.clipboard.writeText(code).then(() => {
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
                setTimeout(() => { btn.innerHTML = orig; }, 1200);
            }
        }).catch(() => {});
    }
}

function buildStitchingDirectLabels(cardNodes) {
    return Array.from(cardNodes || []).map(wrap => {
        const card = wrap.classList?.contains('variant-qr-card') ? wrap : (wrap.querySelector('.variant-qr-card') || wrap);
        const d = card.dataset || {};
        const code = d.qrCode || d.code || card.querySelector('.variant-qr-box')?.getAttribute('data-qr') || card.querySelector('.tsc-qr-target')?.dataset.code || '';
        const subtitle = d.vid || code;
        return {
            code,
            subtitle,
            concern: d.concern || '',
            brand: d.brand || '',
            productName: d.productName || d.subSubcategory || '',
            attributes: d.attributes || '',
            dateCaption: d.dateCaption || '',
            mrp: d.mrp || '',
            sellingPrice: d.sellingPrice || ''
        };
    }).filter(x => x.code);
}

function buildThermalPrintWindow(cardNodes, cfg) {
    const directLabels = buildStitchingDirectLabels(cardNodes);
    if (!directLabels.length) {
        alert('No QR labels found to print.');
        return false;
    }
    window.TscWebUsb.printDirect(directLabels, cfg || getSavedTscConfig());
    return true;
}

function triggerStitchingLabelPrint(singleCardNum) {
    const cards = Array.from(document.querySelectorAll('#variantQrCardsGrid .variant-card-col'));
    const selectedCards = singleCardNum
        ? cards.filter(c => c.id === 'variant-card-' + singleCardNum)
        : cards;

    if (!selectedCards.length) {
        alert('No QR labels found to print.');
        return;
    }

    const formData = new FormData();
    formData.append('_csrf_token', '<?= e(CSRF::token()) ?>');

    fetch('<?= url('production/stitching/labels/' . (int)$batch['id'] . '/mark-printed') ?>', {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res && res.success) {
            const badge = document.getElementById('labelPrintStatusBadge');
            if (badge) {
                badge.className = 'badge bg-success';
                badge.innerHTML = `<i class="bi bi-printer-fill me-1"></i>Labels Printed (${res.labels_print_count}x)`;
            }
        }
    })
    .catch(() => {})
    .finally(() => {
        const cfg = getSavedTscConfig();
        buildThermalPrintWindow(selectedCards, cfg);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    renderVariantQrCards();

    const tscConfigModalEl = document.getElementById('modalTscPrinterConfig');
    if (tscConfigModalEl) {
        tscConfigModalEl.addEventListener('shown.bs.modal', function () {
            const cfg = getSavedTscConfig();
            writeTscConfigToInputs(cfg);
            renderTscLivePreview(cfg);
        });
        tscConfigModalEl.addEventListener('input', function (e) {
            if (e.target.classList.contains('tsc-cfg-input')) {
                renderTscLivePreview(readTscConfigFromInputs());
            }
        });
        tscConfigModalEl.addEventListener('change', function (e) {
            if (e.target.classList.contains('tsc-cfg-input')) {
                renderTscLivePreview(readTscConfigFromInputs());
            }
        });
    }

    document.getElementById('btnSaveTscConfig')?.addEventListener('click', function () {
        const cfg = readTscConfigFromInputs();
        try {
            localStorage.setItem(TSC_CFG_STORAGE_KEY, JSON.stringify(cfg));
        } catch (err) {}
        const cfgInst = bootstrap.Modal.getInstance(tscConfigModalEl);
        cfgInst?.hide();
    });

    document.getElementById('btnTscTestPrint')?.addEventListener('click', function () {
        const cfg = readTscConfigFromInputs();
        const sampleCard = document.querySelector('#variantQrCardsGrid .variant-qr-card');
        if (sampleCard) {
            window.TscWebUsb.printDirect(buildStitchingDirectLabels([sampleCard]), cfg);
            return;
        }
        window.TscWebUsb.printDirect([{
            code: 'V0012',
            subtitle: 'V0012',
            concern: '<?= e($concernName) ?>',
            brand: '<?= e($brandLabel) ?>',
            productName: '<?= e($defaultSubSub ?: $productTitle) ?>',
            attributes: 'S / LAVENDER',
            dateCaption: '<?= e($stitchDateCaption) ?>'
        }], cfg);
    });
});
</script>

<script><?php readfile((defined('BASE_PATH') ? BASE_PATH : __DIR__ . '/../../..') . '/public/js/tsc-qz-print.js'); ?></script>
