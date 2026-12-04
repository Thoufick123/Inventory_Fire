<?php
$prodUnit = $prodUnit ?? (class_exists('ProductionUnit') ? ProductionUnit::getActiveFacility($return['production_unit_id'] ?? null) : []);
$sellerCompany = $sellerCompany ?? [];
$seller = static fn(string $key): string => htmlspecialchars((string)($sellerCompany[$key] ?? ''), ENT_QUOTES, 'UTF-8');
$concernBrand = function_exists('getConcernBranding')
    ? getConcernBranding($return['concern_id'] ?? null, $prodUnit)
    : [];
$returnLogo = !empty($concernBrand['logo_url']) ? $concernBrand['logo_url'] : (!empty($prodUnit['logo_url']) ? $prodUnit['logo_url'] : (!empty($sellerCompany['company_logo']) ? uploadUrl($sellerCompany['company_logo']) : ''));
$returnFirmName = !empty($concernBrand['name']) ? $concernBrand['name'] : ($prodUnit['name'] ?? ($seller('company_name') ?: 'Production Facility'));
$returnFirmAddress = !empty($concernBrand['address']) ? $concernBrand['address'] : (!empty($prodUnit['address']) ? $prodUnit['address'] : $seller('address'));
$returnFirmPhone = !empty($concernBrand['phone']) ? $concernBrand['phone'] : (!empty($prodUnit['phone']) ? $prodUnit['phone'] : $seller('phone'));
$returnFirmEmail = !empty($concernBrand['email']) ? $concernBrand['email'] : (!empty($prodUnit['email']) ? $prodUnit['email'] : $seller('email'));
$returnFirmGstin = !empty($concernBrand['gst_number']) ? $concernBrand['gst_number'] : (!empty($prodUnit['gst_number']) ? $prodUnit['gst_number'] : $seller('gstin'));
$isExchangeReturn = (($return['return_type'] ?? '') === 'EXCHANGE') || !empty($return['exchange_bill_number']);
$returnDateFormatted = !empty($return['created_at']) ? date('d M Y', strtotime($return['created_at'])) : date('d M Y');
$returnTimeFormatted = !empty($return['created_at']) ? date('d M Y, h:i A', strtotime($return['created_at'])) : $returnDateFormatted;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Credit Note <?= htmlspecialchars($return['return_number']) ?> — <?= htmlspecialchars($returnFirmName) ?></title>
    <?php include BASE_PATH . '/views/partials/a4_invoice_theme.php'; ?>
</head>
<body class="a4-print-body">
    <div class="no-print">
        <button type="button" class="inv-btn inv-btn-primary" onclick="window.print()">Print A4 Credit Note</button>
        <button type="button" class="inv-btn" onclick="window.close()">Close</button>
    </div>

    <div class="a4-sheet">
        <div class="inv-header">
            <div class="brand-block">
                <?php if (!empty($returnLogo)): ?>
                    <img src="<?= htmlspecialchars($returnLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($returnFirmName, ENT_QUOTES, 'UTF-8') ?>" class="brand-logo">
                <?php endif; ?>
                <div>
                    <div class="brand-name"><?= htmlspecialchars($returnFirmName) ?></div>
                    <?php if (!empty($returnFirmAddress)): ?>
                        <div class="muted small"><?= nl2br(htmlspecialchars($returnFirmAddress)) ?></div>
                    <?php endif; ?>
                    <div class="muted small">
                        <?php if (!empty($returnFirmPhone)): ?>Ph: <?= htmlspecialchars($returnFirmPhone) ?><?php endif; ?>
                        <?php if (!empty($returnFirmPhone) && !empty($returnFirmEmail)): ?> &bull; <?php endif; ?>
                        <?php if (!empty($returnFirmEmail)): ?>Email: <?= htmlspecialchars($returnFirmEmail) ?><?php endif; ?>
                        <?php if (!empty($prodUnit['code'])): ?> &bull; Unit: <?= htmlspecialchars($prodUnit['code']) ?><?php endif; ?>
                    </div>
                    <?php if (!empty($returnFirmGstin)): ?>
                        <div class="small" style="font-weight:700; margin-top:2px;">GSTIN: <?= htmlspecialchars($returnFirmGstin) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="inv-badge-box">
                <div class="inv-title"><?= $isExchangeReturn ? 'EXCHANGE CREDIT NOTE' : 'GST CREDIT NOTE' ?></div>
                <div class="inv-copy-tag">A4 Software Copy</div>
                <div class="small muted" style="margin-top:8px;">Credit Note #: <strong style="color:#0f172a;"><?= htmlspecialchars($return['return_number']) ?></strong></div>
                <div class="small muted">Date: <strong style="color:#0f172a;"><?= htmlspecialchars($returnDateFormatted) ?></strong></div>
                <div class="small muted">Original Bill #: <strong style="color:#0f172a;"><?= htmlspecialchars($return['bill_number'] ?? '—') ?></strong></div>
                <?php if (!empty($return['exchange_bill_number'])): ?>
                    <div class="small muted">Exchange Bill #: <strong style="color:var(--inv-primary);"><?= htmlspecialchars($return['exchange_bill_number']) ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-card">
                <h4>Customer / Party</h4>
                <div style="font-weight:700; font-size:14px;"><?= htmlspecialchars($return['customer_name'] ?: 'Walk-in Customer') ?></div>
                <div class="small muted" style="margin-top:4px;">Phone: <?= htmlspecialchars($return['customer_phone'] ?: '—') ?></div>
                <?php if (!empty($return['store_credit_code'])): ?>
                    <div class="small" style="margin-top:4px;">Store Credit Code: <span class="inv-pill mono"><?= htmlspecialchars($return['store_credit_code']) ?></span></div>
                <?php endif; ?>
            </div>
            <div class="meta-card">
                <h4>Return &amp; Settlement Details</h4>
                <div class="meta-row small"><span class="muted">Return ID:</span><strong>#<?= (int)($return['id'] ?? 0) ?></strong></div>
                <div class="meta-row small"><span class="muted">Recorded At:</span><span><?= htmlspecialchars($returnTimeFormatted) ?></span></div>
                <div class="meta-row small"><span class="muted">Return Flow:</span><strong><?= htmlspecialchars((string)($return['return_type'] ?? 'SALES_RETURN')) ?></strong></div>
                <div class="meta-row small"><span class="muted">Stock Disposition:</span><span><?= htmlspecialchars((string)($return['disposition'] ?? 'RESTOCK')) ?></span></div>
                <div class="meta-row small"><span class="muted">Settlement Mode:</span><strong><?= htmlspecialchars((string)($return['refund_mode'] ?? 'CASH')) ?></strong></div>
            </div>
        </div>

        <div class="section-heading">Returned Item(s)</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:32px;">#</th>
                    <th>Item Description &amp; Reason</th>
                    <th style="width:76px;">HSN</th>
                    <th class="ctr" style="width:120px;">Tag Code</th>
                    <th class="ctr" style="width:48px;">Qty</th>
                    <th class="num" style="width:88px;">Unit Price</th>
                    <th class="num" style="width:88px;">Taxable</th>
                    <th class="num" style="width:84px;">GST Rev.</th>
                    <th class="num" style="width:94px;">Total Credit</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $item): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td>
                            <div style="font-weight:700;"><?= htmlspecialchars($item['product_name']) ?></div>
                            <div class="small muted"><?= htmlspecialchars(trim((string)($item['sku'] ?? '') . (!empty($item['reason']) ? ' · ' . $item['reason'] : ''), ' ·')) ?></div>
                        </td>
                        <td class="mono small"><?= htmlspecialchars($item['hsn_code'] ?? '6109') ?></td>
                        <td class="ctr mono small"><?= htmlspecialchars($item['tag_code'] ?: '—') ?></td>
                        <td class="ctr"><?= (int)$item['quantity'] ?></td>
                        <td class="num"><?= formatCurrency((float)$item['unit_price']) ?></td>
                        <td class="num"><?= formatCurrency((float)$item['taxable_amount']) ?></td>
                        <td class="num"><?= formatCurrency((float)$item['tax_amount']) ?></td>
                        <td class="num" style="font-weight:700;"><?= formatCurrency((float)$item['total_amount']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (!empty($exchangeBillItems)): ?>
        <div class="section-heading" style="margin-top:16px;">Exchange Replacement Items (Bill: <?= htmlspecialchars($return['exchange_bill_number'] ?? '') ?>)</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:32px;">#</th>
                    <th>Item Description</th>
                    <th style="width:76px;">HSN</th>
                    <th class="ctr" style="width:140px;">Tag(s) / Variant</th>
                    <th class="ctr" style="width:48px;">Qty</th>
                    <th class="num" style="width:92px;">Price / Pc</th>
                    <th class="num" style="width:96px;">Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($exchangeBillItems as $eIdx => $exIt): ?>
                    <tr>
                        <td><?= $eIdx + 1 ?></td>
                        <td><div style="font-weight:700;"><?= htmlspecialchars($exIt['product_name']) ?></div></td>
                        <td class="mono small"><?= htmlspecialchars($exIt['hsn_code'] ?? '6109') ?></td>
                        <td class="ctr mono small"><?= htmlspecialchars(!empty($exIt['tags']) ? implode(', ', $exIt['tags']) : ($exIt['variant_code'] ?? '—')) ?></td>
                        <td class="ctr"><?= (int)$exIt['quantity'] ?></td>
                        <td class="num"><?= formatCurrency((float)$exIt['unit_price']) ?></td>
                        <td class="num" style="font-weight:700;"><?= formatCurrency((float)$exIt['total_amount']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <div class="bottom-grid<?= empty($return['notes']) ? ' align-end' : '' ?>">
            <?php if (!empty($return['notes'])): ?>
                <div class="notes-box">
                    <div style="font-weight:700; color:#0f172a; margin-bottom:4px;">Remarks / Exchange Notes</div>
                    <div><?= nl2br(htmlspecialchars($return['notes'])) ?></div>
                </div>
            <?php endif; ?>

            <div class="summary-box">
                <div class="sum-line"><span class="muted">Taxable Value Reversal</span><span><?= formatCurrency((float)($return['subtotal'] ?? $return['subtotal_taxable'] ?? 0)) ?></span></div>
                <div class="sum-line"><span class="muted">GST Reversal Amount</span><span><?= formatCurrency((float)($return['gst_reversal_amount'] ?? $return['total_gst_reversal'] ?? 0)) ?></span></div>
                <div class="sum-total">
                    <span>NET CREDIT NOTE</span>
                    <span><?= formatCurrency((float)($return['net_amount'] ?? $return['total_credit_amount'] ?? 0)) ?></span>
                </div>
                <?php if (!empty($return['exchange_bill_number'])): ?>
                    <div style="margin-top:8px; padding-top:8px; border-top:1px dashed #cbd5e1;">
                        <div class="sum-line"><span class="muted">Current Buying Amount (Replacement)</span><span><?= formatCurrency((float)($return['replacement_total'] ?? 0)) ?></span></div>
                        <div class="sum-line" style="color:#16a34a;"><span>Returned Paid Amount</span><span>-<?= formatCurrency((float)($return['net_amount'] ?? 0)) ?></span></div>
                        <div class="sum-line"><span class="muted">Credit Applied to Exchange Bill</span><span><?= formatCurrency((float)($return['exchange_credit_applied'] ?? 0)) ?></span></div>
                        <div class="sum-line" style="font-weight:700;"><span>Exchange Customer Payment</span><span><?= formatCurrency((float)($return['exchange_net_payable'] ?? 0)) ?></span></div>
                    </div>
                <?php endif; ?>
                <?php if ((float)($return['store_credit_generated'] ?? 0) > 0): ?>
                    <div class="sum-line" style="color:var(--inv-primary); font-weight:700; margin-top:4px;">
                        <span>Store Credit Issued<?= !empty($return['store_credit_code']) ? ' (' . htmlspecialchars($return['store_credit_code']) . ')' : '' ?></span>
                        <span><?= formatCurrency((float)$return['store_credit_generated']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="inv-footer">
            <div class="small muted">This is a computer-generated A4 GST Credit Note.</div>
            <div class="sign-line">For <?= htmlspecialchars($returnFirmName) ?><br><span class="muted" style="font-weight:400;">Authorized Signatory</span></div>
        </div>
    </div>
</body>
</html>
