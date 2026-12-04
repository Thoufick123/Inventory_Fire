<?php
$concernBrand = function_exists('getConcernBranding')
    ? getConcernBranding($batch['concern_id'] ?? null, $prodUnit ?? null)
    : [];
$batchLogo = !empty($concernBrand['logo_url']) ? $concernBrand['logo_url'] : (!empty($prodUnit['logo_url']) ? $prodUnit['logo_url'] : '');
$batchFirmName = !empty($concernBrand['name']) ? $concernBrand['name'] : ($prodUnit['name'] ?? 'GRM Production Unit');
$batchFirmAddress = !empty($concernBrand['address']) ? $concernBrand['address'] : ($prodUnit['address'] ?? 'Apparel Production Facility');
$batchFirmPhone = !empty($concernBrand['phone']) ? $concernBrand['phone'] : ($prodUnit['phone'] ?? '—');
$batchFirmEmail = !empty($concernBrand['email']) ? $concernBrand['email'] : ($prodUnit['email'] ?? '');
$batchFirmGstin = !empty($concernBrand['gst_number']) ? $concernBrand['gst_number'] : ($prodUnit['gst_number'] ?? '33AABCU9603R1ZU');
$batchDateFormatted = !empty($batch['created_at']) ? date('d M Y', strtotime($batch['created_at'])) : date('d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Batch Delivery Bill - <?= htmlspecialchars($batch['batch_number'] ?? 'Batch') ?></title>
    <?php include BASE_PATH . '/views/partials/a4_invoice_theme.php'; ?>
</head>
<body class="a4-print-body">

<div class="no-print" style="justify-content: space-between;">
    <a href="<?= url('production/batches') ?>" class="inv-btn">&larr; Back to Batches</a>
    <div style="display:flex; gap:10px;">
        <button type="button" onclick="window.print()" class="inv-btn inv-btn-primary">Print A4 Batch Bill</button>
        <button type="button" onclick="window.close()" class="inv-btn">Close</button>
    </div>
</div>

<div class="a4-sheet">
    <div class="inv-header">
        <div class="brand-block">
            <?php if (!empty($batchLogo)): ?>
                <img src="<?= htmlspecialchars($batchLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($batchFirmName, ENT_QUOTES, 'UTF-8') ?>" class="brand-logo">
            <?php endif; ?>
            <div>
                <div class="brand-name"><?= htmlspecialchars($batchFirmName) ?></div>
                <?php if ($batchFirmAddress !== ''): ?>
                    <div class="muted small"><?= nl2br(htmlspecialchars($batchFirmAddress)) ?></div>
                <?php endif; ?>
                <div class="muted small">
                    Ph: <?= htmlspecialchars($batchFirmPhone) ?>
                    <?php if ($batchFirmEmail !== ''): ?> &bull; Email: <?= htmlspecialchars($batchFirmEmail) ?><?php endif; ?>
                </div>
                <div class="small" style="font-weight:700; margin-top:2px;">GSTIN: <?= htmlspecialchars($batchFirmGstin) ?></div>
            </div>
        </div>
        <div class="inv-badge-box">
            <div class="inv-title">BATCH TRANSFER BILL</div>
            <div class="inv-copy-tag">A4 Software Copy</div>
            <div class="small muted" style="margin-top:8px;">Batch #: <strong class="mono" style="color:#0f172a;"><?= htmlspecialchars($batch['batch_number']) ?></strong></div>
            <div class="small muted">Date: <strong style="color:#0f172a;"><?= htmlspecialchars($batchDateFormatted) ?></strong></div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-card">
            <h4>Destination Warehouse (Consignee)</h4>
            <div style="font-weight:700; font-size:14px;"><?= htmlspecialchars($batch['warehouse_name'] ?? 'Main Warehouse') ?> (<?= htmlspecialchars($batch['warehouse_code'] ?? 'WH') ?>)</div>
            <div class="small muted"><?= htmlspecialchars($batch['warehouse_address'] ?? 'Central Distribution Facility') ?></div>
            <div class="small muted" style="margin-top:4px;">Status: <strong style="color:var(--inv-primary); text-transform:uppercase;"><?= htmlspecialchars($batch['status'] ?? 'PREPARING') ?></strong></div>
        </div>
        <div class="meta-card">
            <h4>Batch &amp; Logistics Particulars</h4>
            <div class="meta-row small"><span class="muted">Program:</span><strong class="mono"><?= htmlspecialchars($batch['program_number'] ?? '—') ?></strong></div>
            <div class="meta-row small"><span class="muted">Product Style:</span><span><?= htmlspecialchars($batch['product_name'] ?? 'Finished Garments') ?></span></div>
            <div class="meta-row small"><span class="muted">Master Cartons:</span><span class="inv-pill mono"><?= (int)($batch['box_count'] ?? 1) ?> BOXES</span></div>
            <div class="meta-row small"><span class="muted">Packed By:</span><span><?= htmlspecialchars($batch['prepared_by_name'] ?? 'Staff') ?></span></div>
        </div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th class="ctr" style="width:32px;">#</th>
                <th>Product &amp; SKU</th>
                <th class="ctr" style="width:68px;">HSN</th>
                <th class="ctr" style="width:52px;">Size</th>
                <th class="ctr" style="width:64px;">Color</th>
                <th class="ctr" style="width:64px;">Qty</th>
                <th class="num" style="width:76px;">Rate (₹)</th>
                <th class="ctr" style="width:86px;">GST Format</th>
                <th class="num" style="width:86px;">Tax (₹)</th>
                <th class="num" style="width:94px;">Valuation</th>
            </tr>
        </thead>
        <tbody>
            <?php
                $puGstin = trim((string)($prodUnit['gst_number'] ?? ($batch['production_unit_gstin'] ?? '33AAACS1429B1ZQ')));
                $whGstin = trim((string)($batch['warehouse_gstin'] ?? ''));
                $puStateCode = strlen($puGstin) >= 2 ? substr($puGstin, 0, 2) : '33';
                $whStateCode = strlen($whGstin) >= 2 ? substr($whGstin, 0, 2) : $puStateCode;
                $isInterStateConsignment = ($whStateCode !== '' && $puStateCode !== '' && $whStateCode !== $puStateCode);

                $totalQty = 0;
                $totalTaxable = 0.0;
                $totalCgst = 0.0;
                $totalSgst = 0.0;
                $totalIgst = 0.0;
                $totalTax = 0.0;
                $totalValuation = 0.0;

                foreach ($items as $idx => $it):
                    $qty = (int)($it['quantity'] ?? 0);
                    $rate = (float)($it['qc_discount_price'] ?: ($it['qc_base_price'] ?: ($it['selling_price'] ?: ($it['mrp'] ?: 0))));
                    $grossValuation = round($qty * $rate, 2);
                    $hsn = !empty($it['hsn_code']) ? $it['hsn_code'] : '6109';
                    $gstPercent = isset($it['gst_rate']) && (float)$it['gst_rate'] > 0
                        ? (float)$it['gst_rate']
                        : (isset($it['gst_percentage']) && (float)$it['gst_percentage'] > 0 ? (float)$it['gst_percentage'] : 5.0);

                    $itemGstType = !empty($it['gst_type']) ? strtoupper($it['gst_type']) : ($isInterStateConsignment ? 'IGST' : 'BOTH');

                    if ($itemGstType !== 'EXEMPTED' && $gstPercent > 0) {
                        $taxable = round($grossValuation / (1 + ($gstPercent / 100)), 2);
                        $taxAmount = round($grossValuation - $taxable, 2);
                    } else {
                        $taxable = $grossValuation;
                        $taxAmount = 0.0;
                    }

                    $cgstRate = 0.0;
                    $sgstRate = 0.0;
                    $igstRate = 0.0;
                    $cgstAmount = 0.0;
                    $sgstAmount = 0.0;
                    $igstAmount = 0.0;

                    if ($itemGstType === 'IGST') {
                        $igstRate = $gstPercent;
                        $igstAmount = $taxAmount;
                    } elseif ($itemGstType === 'CGST') {
                        $cgstRate = $gstPercent;
                        $cgstAmount = $taxAmount;
                    } elseif ($itemGstType === 'SGST') {
                        $sgstRate = $gstPercent;
                        $sgstAmount = $taxAmount;
                    } elseif ($itemGstType === 'EXEMPTED' || $gstPercent <= 0) {
                        $taxAmount = 0.0;
                    } else {
                        $itemGstType = 'BOTH';
                        $cgstRate = round($gstPercent / 2, 2);
                        $sgstRate = round($gstPercent / 2, 2);
                        $cgstAmount = round($taxAmount / 2, 2);
                        $sgstAmount = round($taxAmount - $cgstAmount, 2);
                    }

                    $valuation = $grossValuation;

                    $totalQty += $qty;
                    $totalTaxable += $taxable;
                    $totalCgst += $cgstAmount;
                    $totalSgst += $sgstAmount;
                    $totalIgst += $igstAmount;
                    $totalTax += $taxAmount;
                    $totalValuation += $valuation;
            ?>
                <tr>
                    <td class="ctr"><?= $idx + 1 ?></td>
                    <td>
                        <div style="font-weight:700;"><?= htmlspecialchars($it['product_name'] ?? 'Finished Product') ?></div>
                        <div class="small muted mono"><?= htmlspecialchars($it['sku'] ?? '—') ?></div>
                    </td>
                    <td class="ctr mono small"><?= htmlspecialchars($hsn) ?></td>
                    <td class="ctr"><?= htmlspecialchars($it['size_name'] ?: 'Std') ?></td>
                    <td class="ctr"><?= htmlspecialchars($it['color_name'] ?: 'Std') ?></td>
                    <td class="ctr" style="font-weight:700;"><?= number_format($qty) ?> pcs</td>
                    <td class="num mono"><?= formatCurrency((float)$rate) ?></td>
                    <td class="ctr mono small">
                        <?php if ($itemGstType === 'IGST'): ?>
                            <div style="font-weight:700;"><?= rtrim(rtrim(number_format($igstRate, 2), '0'), '.') ?>%</div>
                            <span class="inv-pill" style="font-size:9.5px;">IGST</span>
                        <?php elseif ($itemGstType === 'BOTH'): ?>
                            <div style="font-weight:700;"><?= rtrim(rtrim(number_format($gstPercent, 2), '0'), '.') ?>%</div>
                            <div class="muted" style="font-size:10px; line-height:1.25;">CGST <?= rtrim(rtrim(number_format($cgstRate, 2), '0'), '.') ?>%<br>SGST <?= rtrim(rtrim(number_format($sgstRate, 2), '0'), '.') ?>%</div>
                        <?php elseif ($itemGstType === 'CGST'): ?>
                            <div style="font-weight:700;"><?= rtrim(rtrim(number_format($cgstRate, 2), '0'), '.') ?>%</div>
                            <span class="inv-pill" style="font-size:9.5px;">CGST</span>
                        <?php elseif ($itemGstType === 'SGST'): ?>
                            <div style="font-weight:700;"><?= rtrim(rtrim(number_format($sgstRate, 2), '0'), '.') ?>%</div>
                            <span class="inv-pill" style="font-size:9.5px;">SGST</span>
                        <?php else: ?>
                            <span class="muted">0% Exempt</span>
                        <?php endif; ?>
                    </td>
                    <td class="num mono">
                        <div style="font-weight:700;"><?= formatCurrency((float)$taxAmount) ?></div>
                        <?php if ($itemGstType === 'BOTH' && $taxAmount > 0): ?>
                            <div class="muted" style="font-size:10px; line-height:1.25;">C: <?= formatCurrency((float)$cgstAmount) ?><br>S: <?= formatCurrency((float)$sgstAmount) ?></div>
                        <?php elseif ($itemGstType === 'IGST' && $taxAmount > 0): ?>
                            <div class="muted" style="font-size:10px;">I: <?= formatCurrency((float)$igstAmount) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="num mono" style="font-weight:700;"><?= formatCurrency((float)$valuation) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="bottom-grid align-end">
        <div class="summary-box">
            <div class="sum-line"><span class="muted">Total Packed Quantity</span><span><?= number_format($totalQty) ?> pcs</span></div>
            <div class="sum-line"><span class="muted">Taxable Value</span><span><?= formatCurrency((float)$totalTaxable) ?></span></div>
            <?php if ($totalCgst > 0): ?>
                <div class="sum-line"><span class="muted">CGST</span><span><?= formatCurrency((float)$totalCgst) ?></span></div>
            <?php endif; ?>
            <?php if ($totalSgst > 0): ?>
                <div class="sum-line"><span class="muted">SGST</span><span><?= formatCurrency((float)$totalSgst) ?></span></div>
            <?php endif; ?>
            <?php if ($totalIgst > 0): ?>
                <div class="sum-line"><span class="muted">IGST</span><span><?= formatCurrency((float)$totalIgst) ?></span></div>
            <?php endif; ?>
            <div class="sum-line"><span class="muted">Total Taxes (Incl.)</span><span><?= formatCurrency((float)$totalTax) ?></span></div>
            <div class="sum-total">
                <span>TOTAL VALUATION</span>
                <span><?= formatCurrency((float)$totalValuation) ?></span>
            </div>
        </div>
    </div>

    <div class="sig-grid">
        <div class="sig-col">
            <div class="sign-line"><?= htmlspecialchars($batch['prepared_by_name'] ?? 'Packing In-charge') ?><br><span class="muted" style="font-weight:400;">Packed By / In-charge</span></div>
        </div>
        <div class="sig-col">
            <div class="sign-line"><?= htmlspecialchars($batch['approved_by_name'] ?? 'Production Manager') ?><br><span class="muted" style="font-weight:400;">Quality / Unit Approved</span></div>
        </div>
        <div class="sig-col">
            <div class="sign-line">Warehouse Receiver Sign &amp; Date<br><span class="muted" style="font-weight:400;">Quality / Warehouse Approved</span></div>
        </div>
    </div>
</div>

</body>
</html>
