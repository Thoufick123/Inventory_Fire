<?php
$concernBrand = function_exists('getConcernBranding')
    ? getConcernBranding($batch['concern_id'] ?? null, $prodUnit ?? null)
    : [];
$gpLogo = !empty($concernBrand['logo_url']) ? $concernBrand['logo_url'] : (!empty($prodUnit['logo_url']) ? $prodUnit['logo_url'] : '');
$gpFirmName = !empty($concernBrand['name']) ? $concernBrand['name'] : ($batch['production_unit_name'] ?? 'Main Apparel Facility');
$gpFirmAddress = !empty($concernBrand['address']) ? $concernBrand['address'] : ($prodUnit['address'] ?? '');
$gpFirmPhone = !empty($concernBrand['phone']) ? $concernBrand['phone'] : ($batch['production_unit_phone'] ?? ($prodUnit['phone'] ?? ''));
$gpFirmGstin = !empty($concernBrand['gst_number']) ? $concernBrand['gst_number'] : ($prodUnit['gst_number'] ?? '');
$dispatchTimeStr = !empty($outward['dispatch_date']) ? date('d M Y, h:i A', strtotime($outward['dispatch_date'])) : date('d M Y, h:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production Outward Gate Pass - <?= e($outward['outward_number'] ?? $batch['batch_number']) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <?php include BASE_PATH . '/views/partials/a4_invoice_theme.php'; ?>
</head>
<body class="a4-print-body">

<div class="no-print">
    <button type="button" onclick="window.print()" class="inv-btn inv-btn-primary">Print A4 Gate Pass</button>
    <button type="button" onclick="window.close()" class="inv-btn">Close</button>
</div>

<div class="a4-sheet">
    <div class="inv-header">
        <div class="brand-block">
            <?php if (!empty($gpLogo)): ?>
                <img src="<?= htmlspecialchars($gpLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($gpFirmName, ENT_QUOTES, 'UTF-8') ?>" class="brand-logo">
            <?php endif; ?>
            <div>
                <div class="brand-name"><?= htmlspecialchars($gpFirmName) ?></div>
                <?php if ($gpFirmAddress !== ''): ?>
                    <div class="muted small"><?= nl2br(htmlspecialchars($gpFirmAddress)) ?></div>
                <?php endif; ?>
                <?php if ($gpFirmPhone !== ''): ?>
                    <div class="muted small">Ph: <?= htmlspecialchars($gpFirmPhone) ?></div>
                <?php endif; ?>
                <?php if ($gpFirmGstin !== ''): ?>
                    <div class="small" style="font-weight:700; margin-top:2px;">GSTIN: <?= htmlspecialchars($gpFirmGstin) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div style="display:flex; align-items:flex-start; gap:14px;">
            <div class="inv-badge-box">
                <div class="inv-title">OUTWARD GATE PASS</div>
                <div class="inv-copy-tag">Finished Goods Transfer</div>
                <div class="small muted" style="margin-top:8px;">Gate Pass #: <strong class="mono" style="color:var(--inv-primary);"><?= e($outward['outward_number'] ?? 'OUT-PENDING') ?></strong></div>
                <div class="small muted">Batch #: <strong class="mono" style="color:#0f172a;"><?= e($batch['batch_number']) ?></strong></div>
                <div class="small muted">Dispatched: <strong style="color:#0f172a;"><?= htmlspecialchars($dispatchTimeStr) ?></strong></div>
            </div>
            <div id="gatepassQr" style="border:1px solid #e2e8f0; padding:6px; background:#fff; border-radius:6px;"></div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-card">
            <h4>Origin Production Unit</h4>
            <div style="font-weight:700; font-size:14px;"><?= e($batch['production_unit_name'] ?? $gpFirmName) ?> (<?= e($batch['production_unit_code'] ?? 'PU1') ?>)</div>
            <?php if (!empty($batch['production_unit_manager'])): ?>
                <div class="small muted" style="margin-top:3px;">
                    Unit In-Charge: <?= e($batch['production_unit_manager']) ?>
                    <?= !empty($batch['production_unit_phone']) ? '(' . e($batch['production_unit_phone']) . ')' : '' ?>
                </div>
            <?php endif; ?>
            <div class="small muted" style="margin-top:3px;">Product / Style: <strong style="color:#0f172a;"><?= e($batch['product_name']) ?></strong> (Prog: <?= e($batch['program_number']) ?>)</div>
        </div>
        <div class="meta-card">
            <h4>Destination Warehouse &amp; Transit</h4>
            <div style="font-weight:700; font-size:14px;"><?= e($batch['warehouse_name']) ?> (<?= e($batch['warehouse_code']) ?>)</div>
            <div class="meta-row small" style="margin-top:4px;"><span class="muted">Vehicle:</span><strong><?= e($outward['vehicle_number'] ?? 'Internal Transfer Van') ?></strong></div>
            <div class="meta-row small"><span class="muted">Carton Boxes:</span><span class="inv-pill mono"><?= formatCleanNumber($batch['box_count'] ?? 1) ?> Boxes</span></div>
        </div>
    </div>

    <div class="section-heading">Dispatched Items &amp; Variant Manifest</div>
    <table class="items-table">
        <thead>
            <tr>
                <th class="ctr" style="width:36px;">#</th>
                <th>Product &amp; Barcode</th>
                <th style="width:190px;">Size &amp; Color</th>
                <th class="num" style="width:120px;">Selling Price</th>
                <th class="num" style="width:120px;">Dispatched Qty</th>
            </tr>
        </thead>
        <tbody>
            <?php $totalQty = 0; ?>
            <?php foreach ($items as $i => $item): ?>
                <?php $totalQty += (int)$item['quantity']; ?>
                <tr>
                    <td class="ctr"><?= $i + 1 ?></td>
                    <td>
                        <div style="font-weight:700;"><?= e($item['product_name'] ?? 'Product') ?></div>
                        <div class="small muted mono"><?= e($item['qr_code'] ?? $item['variant_code'] ?? '') ?></div>
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <?php if (!empty($item['fabric_photo'])): ?>
                                <img src="<?= e(uploadUrl($item['fabric_photo'])) ?>"
                                     alt="<?= e($item['color_name']) ?>"
                                     style="width:28px; height:28px; object-fit:cover; border-radius:4px; border:1px solid #cbd5e1;"
                                     loading="lazy">
                            <?php endif; ?>
                            <div>
                                <span class="inv-pill"><?= e($item['size_name']) ?></span>
                                <span style="font-weight:600; margin-left:4px;"><?= e($item['color_name']) ?></span>
                                <?php if (!empty($item['fabric_design'])): ?>
                                    <div class="muted" style="font-size:10px;"><?= e($item['fabric_design']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td class="num"><?= formatCurrency((float)($item['selling_price'] ?? 0)) ?></td>
                    <td class="num" style="font-weight:700;"><?= formatCleanNumber($item['quantity']) ?> pcs</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="bottom-grid align-end">
        <div class="summary-box">
            <div class="sum-line"><span class="muted">Carton Box Count</span><span><?= formatCleanNumber($batch['box_count'] ?? 1) ?> Boxes</span></div>
            <div class="sum-total">
                <span>TOTAL DISPATCHED</span>
                <span><?= formatCleanNumber($totalQty) ?> pcs</span>
            </div>
        </div>
    </div>

    <div class="sig-grid">
        <div class="sig-col">
            <div class="sign-line">Production Supervisor</div>
        </div>
        <div class="sig-col">
            <div class="sign-line">Driver / Security Sign</div>
        </div>
        <div class="sig-col">
            <div class="sign-line">Warehouse Receiver Sign</div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var qrCodeText = <?= json_encode($outward['outward_number'] ?? $batch['batch_number']) ?>;
        new QRCode(document.getElementById("gatepassQr"), {
            text: qrCodeText,
            width: 78,
            height: 78,
            colorDark : "#0f172a",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.M
        });
    });
</script>

</body>
</html>
