<?php
$concernBrand = function_exists('getConcernBranding')
    ? getConcernBranding($bill['concern_id'] ?? null, $prodUnit ?? null)
    : [];
$displayLogo = !empty($concernBrand['logo_url']) ? $concernBrand['logo_url'] : (!empty($prodUnit['logo_url']) ? $prodUnit['logo_url'] : '');
$storeName = trim((string)($concernBrand['name'] ?? ($sellerCompany['company_name'] ?? ($prodUnit['name'] ?? 'Retail Store'))));
$storeAddress = trim((string)($concernBrand['address'] ?? ($sellerCompany['company_address'] ?? ($prodUnit['address'] ?? ''))));
$storeGstin = trim((string)($concernBrand['gst_number'] ?? ($sellerCompany['gst_number'] ?? ($prodUnit['gst_number'] ?? ''))));
$isCust = ($bill['buyer_type'] ?? 'COMPANY') === 'CUSTOMER';
$receiptPartyName = $isCust ? ($bill['customer_name'] ?? 'Walk-in Customer') : ($bill['company_name'] ?? 'Company');
$receiptPartyPhone = $isCust ? ($bill['customer_phone'] ?? '') : ($bill['company_phone'] ?? '');
$receiptPayLabel = strtoupper((string)($bill['payment_method'] ?? 'CASH')) . ' (' . strtoupper((string)($bill['payment_status'] ?? 'PAID')) . ')';

$posCfg = class_exists('SettingsService')
    ? SettingsService::getPosReceiptConfig()
    : [
        'paper_width'        => '80mm',
        'content_width'      => '76mm',
        'preview_max_px'     => 390,
        'popup_max_px'       => 490,
        'font_family_css'    => 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
        'font_size'          => 12.5,
        'font_weight'        => 500,
        'effective_weight'   => 500,
        'font_darkness'      => 'dark',
        'ink_color'          => '#111827',
        'muted_color'        => '#374151',
        'border_color'       => '#94a3b8',
        'text_stroke'        => '0px',
        'line_height'        => 1.35,
        'margin_left'        => 2.0,
        'margin_right'       => 2.0,
        'force_bold'         => false,
        'show_logo'          => true,
        'show_gstin'         => true,
        'show_hsn'           => true,
        'show_variant_id'    => true,
        'show_total_qty'     => true,
        'total_qty_position' => 'above_subtotal',
        'show_coupon'        => true,
        'coupon_position'    => 'totals_row',
        'show_discount'      => true,
        'discount_position'  => 'totals_row',
        'header_text'        => 'TAX INVOICE / RETAIL RECEIPT',
        'footer_text'        => 'Thank you for shopping with us!',
    ];
$totalReceiptQty = 0;
$sumItemDiscount = 0.0;
foreach ($billItems as $qItem) {
    $totalReceiptQty += (int)($qItem['quantity'] ?? 0);
    $sumItemDiscount += (float)($qItem['discount_amount'] ?? 0);
}
$totalQtyLabel = $totalReceiptQty . ' ' . ($totalReceiptQty === 1 ? 'pc' : 'pcs');
$showTotalQty = !empty($posCfg['show_total_qty']);
$qtyPosition = (string)($posCfg['total_qty_position'] ?? 'above_subtotal');
$showCoupon = !empty($posCfg['show_coupon']);
$couponPosition = (string)($posCfg['coupon_position'] ?? 'totals_row');
$showDiscount = !empty($posCfg['show_discount']);
$discountPosition = (string)($posCfg['discount_position'] ?? 'totals_row');
$showDiscCol = ($showDiscount && $discountPosition === 'item_col');

$billDiscountTotal = round(max((float)($bill['discount_amount'] ?? 0), $sumItemDiscount), 2);
$hasDiscountData = ($billDiscountTotal > 0);
$couponCode = trim((string)($bill['applied_coupon_code'] ?? ''));
$couponDiscAmt = round((float)($bill['coupon_discount_amount'] ?? 0), 2);
$hasCouponData = ($couponDiscAmt > 0 || $couponCode !== '');
$couponValueText = $couponDiscAmt > 0 ? ('-' . formatCurrency($couponDiscAmt)) : 'Applied';

$posInkColor = (string)($posCfg['ink_color'] ?? '#111827');
$posMutedColor = (string)($posCfg['muted_color'] ?? '#374151');
$posBorderColor = (string)($posCfg['border_color'] ?? '#94a3b8');
$posTextStroke = (string)($posCfg['text_stroke'] ?? '0px');
$posPadLeft = max(0.0, (float)($posCfg['margin_left'] ?? 2.0));
$posPadRight = max(0.0, (float)($posCfg['margin_right'] ?? 2.0));
$posNegLeft = (float)($posCfg['margin_left'] ?? 2.0) < 0 ? (float)$posCfg['margin_left'] : 0.0;
$posNegRight = (float)($posCfg['margin_right'] ?? 2.0) < 0 ? (float)$posCfg['margin_right'] : 0.0;
$posPaperMaxPx = (int)($posCfg['preview_max_px'] ?? 390);
$posPopupMaxPx = (int)($posCfg['popup_max_px'] ?? 490);
?>
<style>
#posThermalReceiptContent {
    box-sizing: border-box;
    width: 100%;
    max-width: <?= $posPaperMaxPx ?>px;
    margin: 0 auto;
    font-family: <?= $posCfg['font_family_css'] ?>;
    font-size: <?= (float)$posCfg['font_size'] ?>px;
    font-weight: <?= (int)$posCfg['effective_weight'] ?>;
    line-height: <?= (float)$posCfg['line_height'] ?>;
    color: <?= $posInkColor ?>;
    overflow-x: hidden;
    <?php if ($posTextStroke !== '0px'): ?>
    -webkit-text-stroke: <?= $posTextStroke ?> <?= $posInkColor ?>;
    <?php endif; ?>
}
#posThermalReceiptContent .pos-receipt-inner {
    box-sizing: border-box;
    width: 100%;
    padding-left: <?= $posPadLeft ?>mm;
    padding-right: <?= $posPadRight ?>mm;
    margin-left: <?= $posNegLeft ?>mm;
    margin-right: <?= $posNegRight ?>mm;
}
#posThermalReceiptContent .text-muted {
    color: <?= $posMutedColor ?> !important;
    font-weight: <?= (int)$posCfg['effective_weight'] ?> !important;
}
#posThermalReceiptContent .pos-divider,
#posThermalReceiptContent [style*="dashed"] {
    border-color: <?= $posBorderColor ?> !important;
}
#posThermalReceiptContent table.pos-items-table {
    font-size: 0.94em;
    color: inherit;
    width: 100%;
    table-layout: fixed;
    margin-bottom: 0.25rem;
}
#posThermalReceiptContent table.pos-items-table th,
#posThermalReceiptContent table.pos-items-table td {
    word-break: break-word;
    overflow-wrap: anywhere;
    padding: 0.2rem 2px;
}
#posThermalReceiptContent table.pos-items-table th.pos-num-col,
#posThermalReceiptContent table.pos-items-table td.pos-num-col {
    white-space: nowrap;
}
#posThermalReceiptContent .pos-sub-meta {
    font-size: 0.86em;
}
</style>
<div id="posThermalReceiptContent"
     data-pos-paper-width="<?= htmlspecialchars((string)$posCfg['paper_width'], ENT_QUOTES, 'UTF-8') ?>"
     data-pos-content-width="<?= htmlspecialchars((string)$posCfg['content_width'], ENT_QUOTES, 'UTF-8') ?>"
     data-pos-modal-width="<?= $posPopupMaxPx ?>"
     data-pos-font-family="<?= htmlspecialchars((string)$posCfg['font_family_css'], ENT_QUOTES, 'UTF-8') ?>"
     data-pos-font-size="<?= htmlspecialchars((string)$posCfg['font_size'], ENT_QUOTES, 'UTF-8') ?>"
     data-pos-font-weight="<?= (int)$posCfg['effective_weight'] ?>"
     data-pos-line-height="<?= htmlspecialchars((string)$posCfg['line_height'], ENT_QUOTES, 'UTF-8') ?>"
     data-pos-margin-left="<?= htmlspecialchars((string)($posCfg['margin_left'] ?? 2), ENT_QUOTES, 'UTF-8') ?>"
     data-pos-margin-right="<?= htmlspecialchars((string)($posCfg['margin_right'] ?? 2), ENT_QUOTES, 'UTF-8') ?>"
     data-pos-ink-color="<?= htmlspecialchars($posInkColor, ENT_QUOTES, 'UTF-8') ?>"
     data-pos-muted-color="<?= htmlspecialchars($posMutedColor, ENT_QUOTES, 'UTF-8') ?>"
     data-pos-border-color="<?= htmlspecialchars($posBorderColor, ENT_QUOTES, 'UTF-8') ?>"
     data-pos-text-stroke="<?= htmlspecialchars($posTextStroke, ENT_QUOTES, 'UTF-8') ?>"
     data-pos-force-bold="<?= !empty($posCfg['force_bold']) ? '1' : '0' ?>">
    <div class="pos-receipt-inner">
    <div class="text-center mb-3">
        <?php if (!empty($posCfg['show_logo']) && !empty($displayLogo)): ?>
            <img src="<?= htmlspecialchars($displayLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?>" class="mb-2" style="max-height: 52px; max-width: 140px; object-fit: contain; border-radius: 6px;">
        <?php endif; ?>
        <div class="fw-bold text-dark" style="font-size: 1.15em;"><?= htmlspecialchars($storeName) ?></div>
        <?php if ($storeAddress !== ''): ?>
            <div class="text-muted pos-sub-meta"><?= htmlspecialchars($storeAddress) ?></div>
        <?php endif; ?>
        <?php if (!empty($posCfg['show_gstin']) && $storeGstin !== ''): ?>
            <div class="text-muted pos-sub-meta">GSTIN: <?= htmlspecialchars($storeGstin) ?></div>
        <?php endif; ?>
        <div class="fw-semibold mt-1" style="font-size: 0.92em;">
            <?= !empty($bill['is_exchange_bill']) ? 'EXCHANGE ' . htmlspecialchars((string)($posCfg['header_text'] ?: 'TAX INVOICE / POS RECEIPT')) : htmlspecialchars((string)($posCfg['header_text'] ?: 'TAX INVOICE / RETAIL RECEIPT')) ?>
        </div>
        <?php if (!empty($bill['source_return_number'])): ?>
            <div class="text-primary small fw-semibold">Ref Return: <?= htmlspecialchars($bill['source_return_number']) ?></div>
        <?php endif; ?>
    </div>

    <div class="py-2 mb-2" style="border-top: 1px dashed #cbd5e1; border-bottom: 1px dashed #cbd5e1;">
        <div class="d-flex justify-content-between gap-2">
            <div>
                <div class="fw-semibold"><?= $isCust ? 'Customer:' : 'Company:' ?></div>
                <div><?= htmlspecialchars($receiptPartyName) ?></div>
                <?php if ($receiptPartyPhone !== ''): ?>
                    <div><?= htmlspecialchars($receiptPartyPhone) ?></div>
                <?php endif; ?>
                <div class="mt-1">Payment: <?= htmlspecialchars($receiptPayLabel) ?></div>
                <?php if ($showDiscount && $discountPosition === 'header_col' && $hasDiscountData): ?>
                <div class="mt-1 fw-semibold">Discount: -<?= formatCurrency($billDiscountTotal) ?></div>
                <?php endif; ?>
            </div>
            <div class="text-end">
                <div class="fw-semibold">Inv No:</div>
                <div><?= htmlspecialchars($bill['bill_number']) ?></div>
                <div class="mt-1">Date: <?= htmlspecialchars(date('d M Y', strtotime($bill['bill_date']))) ?></div>
                <?php if ($showTotalQty && $qtyPosition === 'customer_row'): ?>
                <div class="mt-1 fw-semibold">Total Qty: <?= htmlspecialchars($totalQtyLabel) ?></div>
                <?php endif; ?>
                <?php if ($showCoupon && $couponPosition === 'header_col' && $hasCouponData): ?>
                <div class="mt-1 fw-semibold">Coupon<?= $couponCode !== '' ? ': ' . htmlspecialchars($couponCode) : '' ?> (<?= htmlspecialchars($couponValueText) ?>)</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($bill['returned_items'])): ?>
    <div class="mb-2 pb-1" style="border-bottom: 1px dashed #cbd5e1;">
        <div class="fw-bold text-danger small mb-1">
            RETURNED ITEM(S)<?= !empty($bill['source_return_number']) ? ' (' . htmlspecialchars($bill['source_return_number']) . ')' : '' ?>
        </div>
        <?php if (!empty($bill['exchange_return']['original_bill_number'])): ?>
            <div class="text-muted mb-1" style="font-size: 11px;">Orig Bill: <?= htmlspecialchars($bill['exchange_return']['original_bill_number']) ?></div>
        <?php endif; ?>
        <table class="table table-sm table-borderless pos-items-table mb-0">
            <thead class="pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
                <tr class="text-muted">
                    <th class="ps-0 fw-semibold" style="width: 48%;">Returned Item</th>
                    <th class="text-center fw-semibold" style="width: 14%;">Qty</th>
                    <th class="pe-0 text-end fw-semibold" style="width: 38%;">Paid Value</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bill['returned_items'] as $rItem):
                    $rMeta = array_filter([
                        !empty($rItem['size_name']) ? 'Size: ' . $rItem['size_name'] : '',
                        !empty($rItem['color_name']) ? 'Color: ' . $rItem['color_name'] : '',
                    ]);
                ?>
                <tr>
                    <td class="ps-0 py-1">
                        <div class="fw-semibold text-dark"><?= htmlspecialchars($rItem['product_name'] ?? 'Returned Product') ?></div>
                        <?php if (!empty($rMeta)): ?>
                            <div class="text-muted" style="font-size: 10.5px;"><?= htmlspecialchars(implode(' · ', $rMeta)) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($posCfg['show_variant_id'])): ?>
                            <?php if (!empty($rItem['tag_code'])): ?>
                                <div class="text-muted pos-sub-meta">Tag: <?= htmlspecialchars($rItem['tag_code']) ?></div>
                            <?php elseif (!empty($rItem['variant_code'])): ?>
                                <div class="text-muted pos-sub-meta">Variant ID: <?= htmlspecialchars($rItem['variant_code']) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($posCfg['show_hsn']) && !empty($rItem['hsn_code'])): ?>
                            <div class="text-muted pos-sub-meta">HSN: <?= htmlspecialchars($rItem['hsn_code']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center py-1 align-middle"><?= (int)($rItem['quantity'] ?? 1) ?></td>
                    <td class="pe-0 text-end py-1 align-middle text-danger fw-semibold">-<?= formatCurrency((float)($rItem['total_amount'] ?? 0)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($bill['returned_items'])): ?>
        <div class="fw-bold text-primary small mb-1">REPLACED ITEM(S)</div>
    <?php endif; ?>
    <table class="table table-sm table-borderless pos-items-table mb-2">
        <thead class="pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
            <tr class="text-muted">
                <th class="ps-0 fw-semibold" style="width: <?= $showDiscCol ? '33%' : '38%' ?>;">Item</th>
                <th class="text-center fw-semibold pos-num-col" style="width: <?= $showDiscCol ? '10%' : '11%' ?>;">Qty</th>
                <th class="text-end fw-semibold pos-num-col" style="width: <?= $showDiscCol ? '19%' : '25%' ?>;">MRP</th>
                <?php if ($showDiscCol): ?>
                <th class="text-end fw-semibold pos-num-col" style="width: 17%;">Disc</th>
                <?php endif; ?>
                <th class="pe-0 text-end fw-semibold pos-num-col" style="width: <?= $showDiscCol ? '21%' : '26%' ?>;">Amt</th>
            </tr>
        </thead>
        <tbody class="pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
            <?php foreach ($billItems as $item):
                $rowMrp = (float)$item['mrp'] * (int)$item['quantity'];
                $rowAmt = (float)$item['taxable_amount'];
                $rowDiscAmt = round((float)($item['discount_amount'] ?? 0), 2);
                $rowDiscPct = round((float)($item['discount_percentage'] ?? 0), 2);
                $variantDisplay = trim((string)($item['display_variant_id'] ?? ($item['variant_code'] ?? '')));
                if ($variantDisplay === '') {
                    $fallbackCode = !empty($item['tags'][0]) ? (string)$item['tags'][0] : (string)($item['sku'] ?? '');
                    $variantDisplay = trim((string)(preg_replace('/-\d+$/', '', trim($fallbackCode)) ?? $fallbackCode));
                }
            ?>
            <tr>
                <td class="ps-0 py-1">
                    <div class="fw-semibold text-dark"><?= htmlspecialchars($item['product_name']) ?></div>
                    <?php if (!empty($item['size_name'])): ?>
                        <div class="text-muted pos-sub-meta">Size: <?= htmlspecialchars($item['size_name']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($posCfg['show_hsn'])): ?>
                        <div class="text-muted pos-sub-meta">HSN Code: <?= htmlspecialchars(!empty($item['hsn_code']) ? (string)$item['hsn_code'] : '—') ?></div>
                    <?php endif; ?>
                    <?php if (!empty($posCfg['show_variant_id']) && $variantDisplay !== ''): ?>
                        <div class="text-muted pos-sub-meta">Variant ID: <?= htmlspecialchars($variantDisplay) ?></div>
                    <?php endif; ?>
                    <?php if ($showDiscount && $discountPosition === 'item_row' && $rowDiscAmt > 0): ?>
                        <div class="text-muted pos-sub-meta">Disc: -<?= formatCurrency($rowDiscAmt) ?><?= $rowDiscPct > 0 ? ' (' . rtrim(rtrim(number_format($rowDiscPct, 2), '0'), '.') . '%)' : '' ?></div>
                    <?php endif; ?>
                </td>
                <td class="text-center py-1 align-middle pos-num-col"><?= (int)$item['quantity'] ?></td>
                <td class="text-end py-1 align-middle pos-num-col"><?= formatCurrency($rowMrp) ?></td>
                <?php if ($showDiscCol): ?>
                <td class="text-end py-1 align-middle pos-num-col"><?= $rowDiscAmt > 0 ? ('-' . formatCurrency($rowDiscAmt)) : '—' ?></td>
                <?php endif; ?>
                <td class="pe-0 text-end py-1 align-middle pos-num-col"><?= formatCurrency($rowAmt) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <?php if (($showTotalQty && $qtyPosition === 'table_footer') || ($showCoupon && $couponPosition === 'table_footer' && $hasCouponData)): ?>
        <tfoot class="pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
            <?php if ($showTotalQty && $qtyPosition === 'table_footer'): ?>
            <tr class="fw-bold">
                <td class="ps-0 py-1">Total Qty</td>
                <td class="text-center py-1 pos-num-col"><?= (int)$totalReceiptQty ?></td>
                <td colspan="<?= $showDiscCol ? 3 : 2 ?>" class="pe-0 text-end py-1 text-muted pos-sub-meta pos-num-col"><?= htmlspecialchars($totalQtyLabel) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($showCoupon && $couponPosition === 'table_footer' && $hasCouponData): ?>
            <tr class="fw-semibold">
                <td colspan="<?= $showDiscCol ? 3 : 2 ?>" class="ps-0 py-1">Coupon<?= $couponCode !== '' ? ' (' . htmlspecialchars($couponCode) . ')' : '' ?></td>
                <td colspan="2" class="pe-0 text-end py-1 pos-num-col"><?= htmlspecialchars($couponValueText) ?></td>
            </tr>
            <?php endif; ?>
        </tfoot>
        <?php endif; ?>
    </table>

    <div class="py-1 pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <?php if ($showTotalQty && $qtyPosition === 'above_subtotal'): ?>
        <div class="d-flex justify-content-between py-1 fw-semibold">
            <span>Total Qty:</span>
            <span><?= htmlspecialchars($totalQtyLabel) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($showDiscount && in_array($discountPosition, ['totals_row', 'item_row'], true) && $hasDiscountData): ?>
        <div class="d-flex justify-content-between py-1">
            <span>Total Discount:</span>
            <span>-<?= formatCurrency($billDiscountTotal) ?></span>
        </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between py-1">
            <span>Taxable Subtotal:</span>
            <span><?= formatCurrency((float)$bill['subtotal']) ?></span>
        </div>
        <div class="d-flex justify-content-between py-1">
            <span>GST Tax Amount:</span>
            <span><?= formatCurrency((float)$bill['tax_amount']) ?></span>
        </div>
        <?php if (!empty($bill['is_exchange_bill']) || (float)($bill['exchange_credit_amount'] ?? 0) > 0):
            $replacedGrossTotal = round((float)$bill['subtotal'] + (float)$bill['tax_amount'], 2);
        ?>
        <div class="d-flex justify-content-between py-1 fw-semibold text-dark">
            <span>Total Replaced Product Amount:</span>
            <span><?= formatCurrency($replacedGrossTotal) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($showCoupon && $couponPosition === 'totals_row' && $hasCouponData): ?>
        <div class="d-flex justify-content-between py-1 text-primary">
            <span>Coupon<?= $couponCode !== '' ? ' (' . htmlspecialchars($couponCode) . ')' : '' ?>:</span>
            <span><?= htmlspecialchars($couponValueText) ?></span>
        </div>
        <?php elseif ($showCoupon && $couponPosition === 'totals_col' && $hasCouponData): ?>
        <div class="row g-1 py-1">
            <div class="col-6"><span class="text-muted">Coupon:</span> <strong><?= htmlspecialchars($couponCode ?: 'Applied') ?></strong></div>
            <div class="col-6 text-end fw-semibold text-primary"><?= htmlspecialchars($couponValueText) ?></div>
        </div>
        <?php endif; ?>
        <?php if ((float)($bill['exchange_credit_amount'] ?? 0) > 0):
            $exRet = $bill['exchange_return'] ?? null;
            $returnedPaidAmt = (float)($exRet['returned_paid_amount'] ?? $bill['exchange_credit_amount'] ?? 0);
            $storeCreditAmt = (float)($exRet['store_credit_generated'] ?? 0);
            $storeCreditCode = (string)($exRet['store_credit_code'] ?? '');
        ?>
        <?php if ($returnedPaidAmt > (float)$bill['exchange_credit_amount'] + 0.009): ?>
        <div class="d-flex justify-content-between py-1 text-muted">
            <span>Returned Paid (<?= htmlspecialchars($bill['source_return_number'] ?? 'Return') ?>):</span>
            <span><?= formatCurrency($returnedPaidAmt) ?></span>
        </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between py-1 text-success">
            <span>Return Credit Applied (<?= htmlspecialchars($bill['source_return_number'] ?? 'Exchange') ?>):</span>
            <span>-<?= formatCurrency((float)$bill['exchange_credit_amount']) ?></span>
        </div>
        <?php if ($storeCreditAmt > 0): ?>
        <div class="d-flex justify-content-between py-1 text-info-emphasis">
            <span>Store Credit Issued<?= $storeCreditCode !== '' ? ' (' . htmlspecialchars($storeCreditCode) . ')' : '' ?>:</span>
            <span><?= formatCurrency($storeCreditAmt) ?></span>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="d-flex justify-content-between py-2 fw-bold text-dark pos-divider" style="font-size: 1.08em; border-bottom: 1px dashed #cbd5e1;">
        <span>NET AMOUNT:</span>
        <span><?= formatCurrency((float)$bill['total_amount']) ?></span>
    </div>

    <?php if ($showTotalQty && $qtyPosition === 'below_net'): ?>
    <div class="d-flex justify-content-between py-1 fw-semibold pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <span>Total Qty:</span>
        <span><?= htmlspecialchars($totalQtyLabel) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($showDiscount && $discountPosition === 'below_net' && $hasDiscountData): ?>
    <div class="d-flex justify-content-between py-1 fw-semibold pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <span>Total Discount:</span>
        <span>-<?= formatCurrency($billDiscountTotal) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($showCoupon && $couponPosition === 'below_net' && $hasCouponData): ?>
    <div class="d-flex justify-content-between py-1 fw-semibold pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <span>Coupon<?= $couponCode !== '' ? ' (' . htmlspecialchars($couponCode) . ')' : '' ?>:</span>
        <span><?= htmlspecialchars($couponValueText) ?></span>
    </div>
    <?php endif; ?>

    <?php if (trim((string)($posCfg['footer_text'] ?? '')) !== ''): ?>
    <div class="text-center text-muted pos-sub-meta pt-2 pb-1">
        <div><?= htmlspecialchars((string)$posCfg['footer_text']) ?></div>
    </div>
    <?php endif; ?>
    </div>
</div>
