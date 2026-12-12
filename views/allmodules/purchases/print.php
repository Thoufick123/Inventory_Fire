<?php
$prodUnit = $prodUnit ?? (class_exists('ProductionUnit') ? ProductionUnit::getActiveFacility($purchase['production_unit_id'] ?? null) : []);
$currency = $company['currency_symbol'] ?? '₹';
$concernBrand = function_exists('getConcernBranding')
    ? getConcernBranding($purchase['concern_id'] ?? null, $prodUnit)
    : [];
$companyName = !empty($concernBrand['name']) ? $concernBrand['name'] : (!empty($prodUnit['name']) ? $prodUnit['name'] : ($company['company_name'] ?? 'Production Unit'));
$purchaseLogo = !empty($concernBrand['logo_url']) ? $concernBrand['logo_url'] : (!empty($prodUnit['logo_url']) ? $prodUnit['logo_url'] : (!empty($company['company_logo']) ? uploadUrl($company['company_logo']) : ''));
$dispAddr = !empty($concernBrand['address']) ? $concernBrand['address'] : (!empty($prodUnit['address']) ? $prodUnit['address'] : ($company['company_address'] ?? ''));
$dispPhone = !empty($concernBrand['phone']) ? $concernBrand['phone'] : (!empty($prodUnit['phone']) ? $prodUnit['phone'] : ($company['company_phone'] ?? ''));
$dispEmail = !empty($concernBrand['email']) ? $concernBrand['email'] : (!empty($prodUnit['email']) ? $prodUnit['email'] : ($company['company_email'] ?? ''));
$dispGst = !empty($concernBrand['gst_number']) ? $concernBrand['gst_number'] : (!empty($prodUnit['gst_number']) ? $prodUnit['gst_number'] : ($company['company_gstin'] ?? ''));
$taxLabels = ['SGST' => 'SGST', 'CGST' => 'CGST', 'IGST' => 'IGST'];

$hasSgst = false;
$hasCgst = false;
$hasIgst = false;
$sgstRates = [];
$cgstRates = [];
$igstRates = [];

foreach ($items as $it) {
    $taxType = $it['gst_type'] ?? 'EXEMPTED';
    $sgAmt = (float)($it['sgst_amount'] ?? 0);
    $cgAmt = (float)($it['cgst_amount'] ?? 0);
    $igAmt = (float)($it['igst_amount'] ?? 0);
    $isPct = (($it['tax_input_type'] ?? 'PERCENT') === 'PERCENT');

    if (in_array($taxType, ['SGST', 'BOTH'], true) || $sgAmt > 0) {
        $hasSgst = true;
        if ($isPct && (float)($it['sgst_value'] ?? 0) > 0) {
            $sgstRates[(string)((float)$it['sgst_value'] + 0)] = true;
        }
    }
    if (in_array($taxType, ['CGST', 'BOTH'], true) || $cgAmt > 0) {
        $hasCgst = true;
        if ($isPct && (float)($it['cgst_value'] ?? 0) > 0) {
            $cgstRates[(string)((float)$it['cgst_value'] + 0)] = true;
        }
    }
    if ($taxType === 'IGST' || $igAmt > 0) {
        $hasIgst = true;
        if ($isPct && (float)($it['igst_value'] ?? 0) > 0) {
            $igstRates[(string)((float)$it['igst_value'] + 0)] = true;
        }
    }
}

if (!empty($taxSummary)) {
    if (isset($taxSummary['SGST'])) $hasSgst = true;
    if (isset($taxSummary['CGST'])) $hasCgst = true;
    if (isset($taxSummary['IGST'])) $hasIgst = true;
}

$sgstTitle = count($sgstRates) === 1 ? 'SGST (' . array_key_first($sgstRates) . '%)' : 'SGST';
$cgstTitle = count($cgstRates) === 1 ? 'CGST (' . array_key_first($cgstRates) . '%)' : 'CGST';
$igstTitle = count($igstRates) === 1 ? 'IGST (' . array_key_first($igstRates) . '%)' : 'IGST';
$hasAnyTax = $hasSgst || $hasCgst || $hasIgst;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Invoice <?= e($purchase['purchase_number']) ?> — <?= htmlspecialchars($companyName) ?></title>
    <?php include BASE_PATH . '/views/partials/a4_invoice_theme.php'; ?>
</head>
<body class="a4-print-body">
    <div class="no-print">
        <button type="button" class="inv-btn inv-btn-primary" onclick="window.print()">Print A4 Purchase Invoice</button>
        <button type="button" class="inv-btn" onclick="window.close()">Close</button>
    </div>

    <div class="a4-sheet">
        <div class="inv-header">
            <div class="brand-block">
                <?php if (!empty($purchaseLogo)): ?>
                    <img src="<?= htmlspecialchars($purchaseLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?>" class="brand-logo">
                <?php endif; ?>
                <div>
                    <div class="brand-name"><?= htmlspecialchars($companyName ?: 'Production Unit') ?></div>
                    <?php if (!empty($dispAddr)): ?>
                        <div class="muted small"><?= nl2br(htmlspecialchars($dispAddr)) ?></div>
                    <?php endif; ?>
                    <div class="muted small">
                        <?php if (!empty($dispPhone)): ?>Ph: <?= htmlspecialchars($dispPhone) ?><?php endif; ?>
                        <?php if (!empty($dispPhone) && !empty($dispEmail)): ?> &bull; <?php endif; ?>
                        <?php if (!empty($dispEmail)): ?>Email: <?= htmlspecialchars($dispEmail) ?><?php endif; ?>
                        <?php if (!empty($prodUnit['code'])): ?> &bull; Unit: <?= htmlspecialchars($prodUnit['code']) ?><?php endif; ?>
                    </div>
                    <?php if (!empty($dispGst)): ?>
                        <div class="small" style="font-weight:700; margin-top:2px;">GSTIN: <?= htmlspecialchars($dispGst) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="inv-badge-box">
                <div class="inv-title">PURCHASE INVOICE</div>
                <div class="inv-copy-tag">A4 Software Copy</div>
                <div class="small muted" style="margin-top:8px;">Purchase #: <strong style="color:#0f172a;"><?= e($purchase['purchase_number']) ?></strong></div>
                <div class="small muted">Date: <strong style="color:#0f172a;"><?= e(formatDate($purchase['purchase_date'])) ?></strong></div>
                <?php if (!empty($purchase['invoice_number'])): ?>
                    <div class="small muted">Supplier Inv #: <strong style="color:#0f172a;"><?= e($purchase['invoice_number']) ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-card">
                <h4>Purchased From (Supplier)</h4>
                <div style="font-weight:700; font-size:14px;"><?= e($purchase['seller_company'] ?: ($purchase['seller_name'] ?: 'Supplier')) ?></div>
                <?php if (!empty($purchase['seller_company']) && !empty($purchase['seller_name'])): ?>
                    <div class="small muted">Contact: <?= e($purchase['seller_name']) ?></div>
                <?php endif; ?>
                <?php if (!empty($purchase['seller_address'])): ?>
                    <div class="small muted"><?= nl2br(htmlspecialchars($purchase['seller_address'])) ?></div>
                <?php endif; ?>
                <?php if (!empty($purchase['seller_city']) || !empty($purchase['seller_state'])): ?>
                    <div class="small muted"><?= e(trim(($purchase['seller_city'] ?? '') . ', ' . ($purchase['seller_state'] ?? ''), ', ')) ?></div>
                <?php endif; ?>
                <div class="small muted" style="margin-top:3px;">
                    Phone: <?= e($purchase['seller_phone'] ?: '—') ?>
                    <?php if (!empty($purchase['seller_email'])): ?> &bull; <?= e($purchase['seller_email']) ?><?php endif; ?>
                </div>
                <?php if (!empty($purchase['seller_gst_number'])): ?>
                    <div class="small" style="font-weight:700; margin-top:2px;">GSTIN: <?= e($purchase['seller_gst_number']) ?></div>
                <?php endif; ?>
            </div>
            <div class="meta-card">
                <h4>Receiving Facility &amp; Bill Details</h4>
                <div class="meta-row small"><span class="muted">Facility:</span><strong><?= htmlspecialchars($companyName ?: '—') ?></strong></div>
                <div class="meta-row small"><span class="muted">Purchase #:</span><strong class="mono"><?= e($purchase['purchase_number']) ?></strong></div>
                <div class="meta-row small"><span class="muted">Purchase Date:</span><span><?= e(formatDate($purchase['purchase_date'])) ?></span></div>
                <div class="meta-row small"><span class="muted">Invoice / Bill No.:</span><span><?= e($purchase['invoice_number'] ?: '—') ?></span></div>
                <div class="meta-row small"><span class="muted">Line Items:</span><span><?= count($items) ?> item(s)</span></div>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:30px;">#</th>
                    <th>Purchased Item</th>
                    <th>HSN</th>
                    <th>Quantity</th>
                    <th>Size</th>
                    <th>Unit</th>
                    <th class="num">Price</th>
                    <th class="num">Subtotal</th>
                    <?php if ($hasSgst): ?>
                        <th class="num"><?= e($sgstTitle) ?></th>
                    <?php endif; ?>
                    <?php if ($hasCgst): ?>
                        <th class="num"><?= e($cgstTitle) ?></th>
                    <?php endif; ?>
                    <?php if ($hasIgst): ?>
                        <th class="num"><?= e($igstTitle) ?></th>
                    <?php endif; ?>
                    <?php if (!$hasAnyTax): ?>
                        <th class="num">Tax</th>
                    <?php endif; ?>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $index => $item): ?>
                <?php
                    $itemTax = (float)($item['sgst_amount'] ?? 0) + (float)($item['cgst_amount'] ?? 0) + (float)($item['igst_amount'] ?? 0);
                    $description = $item['item_type'] === 'FABRIC_ROLL'
                        ? trim(($item['item_name'] ?? '') . ' — ' . ($item['roll_number'] ?? '') . ' — ' . ($item['color'] ?? '') . ' / ' . ($item['design_name'] ?? ''), ' —/')
                        : ($item['item_name'] ?? '');

                    $isPercent = (($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT');
                    $sgstVal = (float)($item['sgst_value'] ?? 0);
                    $cgstVal = (float)($item['cgst_value'] ?? 0);
                    $igstVal = (float)($item['igst_value'] ?? 0);

                    $taxTreatment = $item['tax_treatment'] ?? 'INCLUDED';
                    $gross = (float)$item['unit_price'] * (float)$item['quantity'];
                    $itemBase = isset($item['base_amount']) ? (float)$item['base_amount'] : ($taxTreatment === 'INCLUDED' ? max(0, (float)$item['total_price'] - $itemTax) : $gross);
                ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td>
                        <div style="font-weight:700;"><?= e($description) ?></div>
                        <div class="small muted"><?= $item['item_type'] === 'FABRIC_ROLL' ? 'Fabric Roll' : ($item['item_type'] === 'RAW_MATERIAL' ? 'Raw Material' : ($item['item_type'] === 'THIRD_PARTY' ? 'Third-Party Product' : 'Own Production Product')) ?></div>
                    </td>
                    <td class="mono small"><?= e($item['hsn_code'] ?: '—') ?></td>
                    <td><?= number_format((float)$item['quantity'], 3) ?><?= !empty($item['weight_kg']) ? ' · ' . number_format((float)$item['weight_kg'], 2) . ' kg' : '' ?></td>
                    <td><?= e(trim((string)($item['size'] ?? $item['count_size'] ?? $item['size_name'] ?? '')) ?: '—') ?></td>
                    <td><?= e(trim((string)($item['unit'] ?? '')) ?: '—') ?></td>
                    <td class="num">
                        <?= e($currency) ?><?= number_format((float)$item['unit_price'], 2) ?>
                        <div class="muted" style="font-size:10px;"><?= $taxTreatment === 'EXCLUDED' ? 'GST Excl.' : 'GST Incl.' ?></div>
                    </td>
                    <td class="num"><?= e($currency) ?><?= number_format($itemBase, 2) ?></td>
                    <?php if ($hasSgst): ?>
                        <td class="num">
                            <?= e($currency) ?><?= number_format((float)($item['sgst_amount'] ?? 0), 2) ?>
                            <?php if (count($sgstRates) > 1 && $isPercent && $sgstVal > 0): ?>
                                <div class="muted mono" style="font-size:10px;">(<?= ($sgstVal + 0) ?>%)</div>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($hasCgst): ?>
                        <td class="num">
                            <?= e($currency) ?><?= number_format((float)($item['cgst_amount'] ?? 0), 2) ?>
                            <?php if (count($cgstRates) > 1 && $isPercent && $cgstVal > 0): ?>
                                <div class="muted mono" style="font-size:10px;">(<?= ($cgstVal + 0) ?>%)</div>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($hasIgst): ?>
                        <td class="num">
                            <?= e($currency) ?><?= number_format((float)($item['igst_amount'] ?? 0), 2) ?>
                            <?php if (count($igstRates) > 1 && $isPercent && $igstVal > 0): ?>
                                <div class="muted mono" style="font-size:10px;">(<?= ($igstVal + 0) ?>%)</div>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php if (!$hasAnyTax): ?>
                        <td class="num muted">—</td>
                    <?php endif; ?>
                    <td class="num" style="font-weight:700;"><?= e($currency) ?><?= number_format((float)$item['total_price'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="bottom-grid<?= empty($purchase['notes']) ? ' align-end' : '' ?>">
            <?php if (!empty($purchase['notes'])): ?>
                <div class="notes-box">
                    <div style="font-weight:700; color:#0f172a; margin-bottom:4px;">Notes / Remarks</div>
                    <div><?= nl2br(htmlspecialchars((string)$purchase['notes'])) ?></div>
                </div>
            <?php endif; ?>

            <div class="summary-box">
                <div class="sum-line"><span class="muted">Subtotal</span><span><?= e($currency) ?><?= number_format((float)$subtotal, 2) ?></span></div>
                <?php if (!empty($taxSummary)): ?>
                    <?php foreach ($taxSummary as $taxRow): ?>
                        <div class="sum-line">
                            <span class="muted">
                                <?= e($taxRow['name']) ?>
                                <?php if (!empty($taxRow['rate_label'])): ?>
                                    <small>(<?= e($taxRow['rate_label']) ?>)</small>
                                <?php endif; ?>
                            </span>
                            <span><?= e($currency) ?><?= number_format((float)$taxRow['amount'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach ($taxes as $type => $amount): if ((float)$amount > 0): ?>
                        <div class="sum-line"><span class="muted"><?= e($type) ?></span><span><?= e($currency) ?><?= number_format((float)$amount, 2) ?></span></div>
                    <?php endif; endforeach; ?>
                <?php endif; ?>
                <div class="sum-line"><span class="muted">Total Taxes</span><span><?= e($currency) ?><?= number_format((float)($totalTax ?? 0), 2) ?></span></div>
                <div class="sum-total">
                    <span>OVERALL TOTAL</span>
                    <span><?= e($currency) ?><?= number_format((float)($overallTotal ?? $purchase['total_amount'] ?? 0), 2) ?></span>
                </div>
            </div>
        </div>

        <div class="inv-footer">
            <div class="small muted"><?= e(!empty($company['invoice_footer']) ? $company['invoice_footer'] : 'Thank you for your business! This is a computer-generated A4 Purchase Invoice.') ?></div>
            <div class="sign-line">For <?= htmlspecialchars($companyName ?: 'Production Unit') ?><br><span class="muted" style="font-weight:400;">Authorized Signatory</span></div>
        </div>
    </div>
</body>
</html>
