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
        'paper_width'            => '80mm',
        'content_width'          => '76mm',
        'preview_max_px'         => 390,
        'popup_max_px'           => 490,
        'font_family_css'        => 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
        'font_size'              => 12.5,
        'font_weight'            => 500,
        'effective_weight'       => 500,
        'font_darkness'          => 'dark',
        'ink_color'              => '#111827',
        'muted_color'            => '#374151',
        'border_color'           => '#94a3b8',
        'text_stroke'            => '0px',
        'line_height'            => 1.35,
        'margin_left'            => 2.0,
        'margin_right'           => 2.0,
        'force_bold'             => false,
        'show_logo'              => true,
        'show_gstin'             => true,
        'show_hsn'               => true,
        'show_variant_id'        => true,
        'show_total_qty'         => true,
        'total_qty_position'     => 'above_subtotal',
        'show_coupon'            => true,
        'coupon_position'        => 'totals_row',
        'show_discount'          => true,
        'discount_position'      => 'totals_row',
        'show_selling_price'     => true,
        'selling_price_position' => 'item_col',
        'show_gst'               => true,
        'gst_position'           => 'totals_row',
        'show_tax_added_amount'  => true,
        'tax_added_position'     => 'totals_row',
        'coupon_font_size'       => 11.0,
        'exchange_font_size'     => 11.0,
        'remaining_font_size'    => 11.0,
        'column_order_str'       => 'item,qty,mrp,disc,sell,gst,tax_added,amt',
        'column_order'           => ['item', 'qty', 'mrp', 'disc', 'sell', 'gst', 'tax_added', 'amt'],
        'show_cgst'              => true,
        'show_cgst_pct'          => true,
        'show_sgst'              => true,
        'show_sgst_pct'          => true,
        'col_labels'             => [
            'item' => 'Item', 'qty' => 'Qty', 'mrp' => 'MRP', 'disc' => 'Disc',
            'sell' => 'Sell', 'gst' => 'GST', 'tax_added' => 'Tax+Amt', 'amt' => 'Amt',
        ],
        'field_labels'           => [
            'taxable' => 'Taxable Subtotal', 'cgst' => 'CGST', 'sgst' => 'SGST',
            'total_gst' => 'Total GST', 'tax_added' => 'Tax Added Amount',
            'selling' => 'Selling Price Total', 'discount' => 'Total Discount',
            'coupon' => 'Coupon', 'net_amount' => 'NET AMOUNT',
        ],
        'header_text'            => 'TAX INVOICE / RETAIL RECEIPT',
        'footer_text'            => 'Thank you for shopping with us!',
        'invoice_format'         => 'seq_only',
        'invoice_prefix'         => '',
        'invoice_digits'         => 5,
        'invoice_start_number'   => 1,
        'show_time'              => true,
        'time_format'            => '12h',
        'time_php_format'        => 'h:i A',
        'time_position'          => 'with_date',
    ];
$totalReceiptQty = 0;
$sumItemDiscount = 0.0;
$sumItemSellingTotal = 0.0;
$distinctGstRates = [];
$distinctCgstRates = [];
$distinctSgstRates = [];
$distinctIgstRates = [];
$sumItemCgst = 0.0;
$sumItemSgst = 0.0;
$sumItemIgst = 0.0;
$fmtGstPct = static function (float $val): string {
    return rtrim(rtrim(formatCleanNumber(round($val, 2), 2), '0'), '.') . '%';
};
foreach ($billItems as $qItem) {
    $qQty = (int)($qItem['quantity'] ?? 0);
    $totalReceiptQty += $qQty;
    $sumItemDiscount += (float)($qItem['discount_amount'] ?? 0);
    $qUnitSell = (float)($qItem['unit_price'] ?? 0);
    $qLineTotal = (float)($qItem['total_amount'] ?? ((float)($qItem['taxable_amount'] ?? 0) + (float)($qItem['tax_amount'] ?? 0)));
    $sumItemSellingTotal += ($qUnitSell > 0 && $qQty > 0) ? round($qUnitSell * $qQty, 2) : $qLineTotal;
    $sumItemCgst += (float)($qItem['cgst_amount'] ?? 0);
    $sumItemSgst += (float)($qItem['sgst_amount'] ?? 0);
    $sumItemIgst += (float)($qItem['igst_amount'] ?? 0);
    if (($qItem['tax_input_type'] ?? 'PERCENT') === 'PERCENT') {
        $qCgstR = round((float)($qItem['cgst_rate'] ?? 0), 2);
        $qSgstR = round((float)($qItem['sgst_rate'] ?? 0), 2);
        $qIgstR = round((float)($qItem['igst_rate'] ?? 0), 2);
        $qRate = round((float)($qItem['gst_percentage'] ?? ($qCgstR + $qSgstR + $qIgstR)), 2);
        if ($qRate > 0) $distinctGstRates[(string)$qRate] = $fmtGstPct($qRate);
        if ($qCgstR > 0) $distinctCgstRates[(string)$qCgstR] = $fmtGstPct($qCgstR);
        if ($qSgstR > 0) $distinctSgstRates[(string)$qSgstR] = $fmtGstPct($qSgstR);
        if ($qIgstR > 0) $distinctIgstRates[(string)$qIgstR] = $fmtGstPct($qIgstR);
    }
}
$totalQtyLabel = $totalReceiptQty . ' ' . ($totalReceiptQty === 1 ? 'pc' : 'pcs');
$showTotalQty = !empty($posCfg['show_total_qty']);
$qtyPosition = (string)($posCfg['total_qty_position'] ?? 'above_subtotal');
$showCoupon = !empty($posCfg['show_coupon']);
$couponPosition = (string)($posCfg['coupon_position'] ?? 'totals_row');
$showDiscount = !empty($posCfg['show_discount']);
$discountPosition = (string)($posCfg['discount_position'] ?? 'totals_row');
$showSellingPrice = !empty($posCfg['show_selling_price']);
$sellingPricePosition = (string)($posCfg['selling_price_position'] ?? 'item_col');
$showGst = !empty($posCfg['show_gst']);
$gstPosition = (string)($posCfg['gst_position'] ?? 'totals_row');
$showTaxAdded = !empty($posCfg['show_tax_added_amount']);
$taxAddedPosition = (string)($posCfg['tax_added_position'] ?? 'totals_row');

$showDiscCol = ($showDiscount && $discountPosition === 'item_col');
$showSellCol = ($showSellingPrice && $sellingPricePosition === 'item_col');
$showGstCol = ($showGst && $gstPosition === 'item_col');
$showTaxAddedCol = ($showTaxAdded && $taxAddedPosition === 'item_col');
$showCgst = array_key_exists('show_cgst', $posCfg) ? !empty($posCfg['show_cgst']) : true;
$showCgstPct = array_key_exists('show_cgst_pct', $posCfg) ? !empty($posCfg['show_cgst_pct']) : true;
$showSgst = array_key_exists('show_sgst', $posCfg) ? !empty($posCfg['show_sgst']) : true;
$showSgstPct = array_key_exists('show_sgst_pct', $posCfg) ? !empty($posCfg['show_sgst_pct']) : true;

$colLabels = array_merge([
    'item' => 'Item', 'qty' => 'Qty', 'mrp' => 'MRP', 'disc' => 'Disc',
    'sell' => 'Sell', 'gst' => 'GST', 'tax_added' => 'Tax+Amt', 'amt' => 'Amt',
], is_array($posCfg['col_labels'] ?? null) ? $posCfg['col_labels'] : []);
$fieldLabels = array_merge([
    'taxable' => 'Taxable Subtotal', 'cgst' => 'CGST', 'sgst' => 'SGST',
    'total_gst' => 'Total GST', 'tax_added' => 'Tax Added Amount',
    'selling' => 'Selling Price Total', 'discount' => 'Total Discount',
    'coupon' => 'Coupon', 'net_amount' => 'NET AMOUNT',
], is_array($posCfg['field_labels'] ?? null) ? $posCfg['field_labels'] : []);

$extraColsCount = ($showDiscCol ? 1 : 0) + ($showSellCol ? 1 : 0) + ($showGstCol ? 1 : 0) + ($showTaxAddedCol ? 1 : 0);
$colLayouts = [
    0 => ['item' => '38%', 'qty' => '11%', 'mrp' => '25%', 'extra' => '0%',    'amt' => '26%'],
    1 => ['item' => '33%', 'qty' => '10%', 'mrp' => '19%', 'extra' => '17%',   'amt' => '21%'],
    2 => ['item' => '28%', 'qty' => '9%',  'mrp' => '16%', 'extra' => '15%',   'amt' => '17%'],
    3 => ['item' => '25%', 'qty' => '8%',  'mrp' => '14%', 'extra' => '13%',   'amt' => '14%'],
    4 => ['item' => '22%', 'qty' => '7%',  'mrp' => '12%', 'extra' => '11.5%', 'amt' => '13%'],
];
$colLayout = $colLayouts[min(4, $extraColsCount)];
$tfootLabelSpan = 2 + $extraColsCount;

$defaultColOrder = ['item', 'qty', 'mrp', 'disc', 'sell', 'gst', 'tax_added', 'amt'];
$rawOrder = is_array($posCfg['column_order'] ?? null) ? $posCfg['column_order'] : $defaultColOrder;
$activeColMap = [
    'item' => true, 'qty' => true, 'mrp' => true,
    'disc' => $showDiscCol, 'sell' => $showSellCol,
    'gst' => $showGstCol, 'tax_added' => $showTaxAddedCol,
    'amt' => true,
];
$visibleColumns = [];
foreach ($rawOrder as $cKey) {
    if (!empty($activeColMap[$cKey]) && !in_array($cKey, $visibleColumns, true)) {
        $visibleColumns[] = $cKey;
    }
}
foreach ($defaultColOrder as $cKey) {
    if (!empty($activeColMap[$cKey]) && !in_array($cKey, $visibleColumns, true)) {
        $visibleColumns[] = $cKey;
    }
}

$billDiscountTotal = round(max((float)($bill['discount_amount'] ?? 0), $sumItemDiscount), 2);
$hasDiscountData = ($billDiscountTotal > 0);
$billTaxableSubtotal = round((float)($bill['subtotal'] ?? 0), 2);
$billTaxTotal = round((float)($bill['tax_amount'] ?? 0), 2);
$billTaxAddedTotal = round($billTaxableSubtotal + $billTaxTotal, 2);
$billSellingTotal = round($sumItemSellingTotal > 0 ? $sumItemSellingTotal : $billTaxAddedTotal, 2);
$billCgstTotal = round((float)($bill['cgst_amount'] ?? 0) > 0 ? (float)$bill['cgst_amount'] : $sumItemCgst, 2);
$billSgstTotal = round((float)($bill['sgst_amount'] ?? 0) > 0 ? (float)$bill['sgst_amount'] : $sumItemSgst, 2);
$billIgstTotal = round((float)($bill['igst_amount'] ?? 0) > 0 ? (float)$bill['igst_amount'] : $sumItemIgst, 2);
if ($billCgstTotal <= 0 && $billSgstTotal <= 0 && $billIgstTotal <= 0 && $billTaxTotal > 0) {
    if (($bill['tax_type'] ?? 'CGST_SGST') === 'IGST') {
        $billIgstTotal = $billTaxTotal;
    } else {
        $billCgstTotal = round($billTaxTotal / 2, 2);
        $billSgstTotal = round($billTaxTotal - $billCgstTotal, 2);
    }
}
$billGstRateSuffix = (($showCgstPct || $showSgstPct) && count($distinctGstRates) === 1) ? (' (' . reset($distinctGstRates) . ')') : '';
$billCgstLabel = $fieldLabels['cgst'] . ($showCgstPct && count($distinctCgstRates) === 1 ? (' (' . reset($distinctCgstRates) . ')') : '');
$billSgstLabel = $fieldLabels['sgst'] . ($showSgstPct && count($distinctSgstRates) === 1 ? (' (' . reset($distinctSgstRates) . ')') : '');
$billIgstLabel = 'IGST' . (($showCgstPct || $showSgstPct) && count($distinctIgstRates) === 1 ? (' (' . reset($distinctIgstRates) . ')') : '');
$billGstLabel = $fieldLabels['total_gst'] . $billGstRateSuffix;
$gstSplitItems = [];
if ($showCgst && $billCgstTotal > 0) $gstSplitItems[] = [$billCgstLabel, $billCgstTotal];
if ($showSgst && $billSgstTotal > 0) $gstSplitItems[] = [$billSgstLabel, $billSgstTotal];
if ($billIgstTotal > 0) $gstSplitItems[] = [$billIgstLabel, $billIgstTotal];

$couponCode = trim((string)($bill['applied_coupon_code'] ?? ''));
$couponDiscAmt = round((float)($bill['coupon_discount_amount'] ?? 0), 2);
$hasCouponData = ($couponDiscAmt > 0 || $couponCode !== '');
$couponValueText = $couponDiscAmt > 0 ? ('-' . formatCurrency($couponDiscAmt)) : 'Applied';

$couponFontSize = max(7.0, min(22.0, (float)($posCfg['coupon_font_size'] ?? 11.0)));
$exchangeFontSize = max(7.0, min(22.0, (float)($posCfg['exchange_font_size'] ?? 11.0)));
$remainingFontSize = max(7.0, min(22.0, (float)($posCfg['remaining_font_size'] ?? 11.0)));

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
#posThermalReceiptContent .pos-coupon-text,
#posThermalReceiptContent .pos-coupon-text * {
    font-size: <?= $couponFontSize ?>px !important;
}
#posThermalReceiptContent .pos-exchange-text,
#posThermalReceiptContent .pos-exchange-text * {
    font-size: <?= $exchangeFontSize ?>px !important;
}
#posThermalReceiptContent .pos-remaining-text,
#posThermalReceiptContent .pos-remaining-text * {
    font-size: <?= $remainingFontSize ?>px !important;
}
#posThermalReceiptContent .pos-net-amount-highlight {
    font-size: 1.22em !important;
    font-weight: 800 !important;
    background-color: #f1f5f9 !important;
    border-top: 2px solid <?= $posInkColor ?> !important;
    border-bottom: 2px solid <?= $posInkColor ?> !important;
    padding: 6px 6px !important;
    margin: 4px 0 !important;
    color: <?= $posInkColor ?> !important;
    border-radius: 3px;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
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
     data-pos-force-bold="<?= !empty($posCfg['force_bold']) ? '1' : '0' ?>"
     data-pos-coupon-font-size="<?= htmlspecialchars((string)$couponFontSize, ENT_QUOTES, 'UTF-8') ?>"
     data-pos-exchange-font-size="<?= htmlspecialchars((string)$exchangeFontSize, ENT_QUOTES, 'UTF-8') ?>"
     data-pos-remaining-font-size="<?= htmlspecialchars((string)$remainingFontSize, ENT_QUOTES, 'UTF-8') ?>">
    <div class="pos-receipt-inner">
    <div class="text-center mb-3">
        <?php if (!empty($posCfg['show_logo']) && !empty($displayLogo)): ?>
            <img src="<?= htmlspecialchars($displayLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?>" class="mb-2" style="max-height: 52px; max-width: 140px; object-fit: contain; border-radius: 6px;">
        <?php endif; ?>
        <div class="fw-bold" style="font-size: 1.15em;"><?= htmlspecialchars($storeName) ?></div>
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
            <div class="pos-exchange-text">Ref Return: <?= htmlspecialchars($bill['source_return_number']) ?></div>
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
                <div class="mt-1"><?= htmlspecialchars($fieldLabels['discount']) ?>: -<?= formatCurrency($billDiscountTotal) ?></div>
                <?php endif; ?>
                <?php if ($showSellingPrice && $sellingPricePosition === 'header_col'): ?>
                <div class="mt-1"><?= htmlspecialchars($fieldLabels['selling']) ?>: <?= formatCurrency($billSellingTotal) ?></div>
                <?php endif; ?>
            </div>
            <?php
            $billDateStr = !empty($bill['bill_date']) ? date('d M Y', strtotime($bill['bill_date'])) : date('d M Y');
            $showBillTime = array_key_exists('show_time', $posCfg) ? !empty($posCfg['show_time']) : true;
            $billTimePhpFmt = (string)($posCfg['time_php_format'] ?? 'h:i A');
            $billTimePos = (string)($posCfg['time_position'] ?? 'with_date');
            $billTimeTs = !empty($bill['created_at']) ? strtotime((string)$bill['created_at']) : (!empty($bill['updated_at']) ? strtotime((string)$bill['updated_at']) : time());
            $billTimeStr = $billTimeTs ? date($billTimePhpFmt, $billTimeTs) : date($billTimePhpFmt);
            ?>
            <div class="text-end">
                <div class="fw-semibold">Inv No:</div>
                <div><?= htmlspecialchars($bill['bill_number']) ?></div>
                <?php if ($showBillTime && $billTimePos === 'with_date'): ?>
                    <div class="mt-1">Date: <?= htmlspecialchars($billDateStr) ?> &middot; <?= htmlspecialchars($billTimeStr) ?></div>
                <?php else: ?>
                    <div class="mt-1">Date: <?= htmlspecialchars($billDateStr) ?></div>
                    <?php if ($showBillTime): ?>
                        <div class="mt-1">Time: <?= htmlspecialchars($billTimeStr) ?></div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($showTotalQty && $qtyPosition === 'customer_row'): ?>
                <div class="mt-1">Total Qty: <?= htmlspecialchars($totalQtyLabel) ?></div>
                <?php endif; ?>
                <?php if ($showGst && $gstPosition === 'header_col'): ?>
                <div class="mt-1"><?= htmlspecialchars($billGstLabel) ?>: <?= formatCurrency($billTaxTotal) ?></div>
                <?php endif; ?>
                <?php if ($showTaxAdded && $taxAddedPosition === 'header_col'): ?>
                <div class="mt-1"><?= htmlspecialchars($fieldLabels['tax_added']) ?>: <?= formatCurrency($billTaxAddedTotal) ?></div>
                <?php endif; ?>
                <?php if ($showCoupon && $couponPosition === 'header_col' && $hasCouponData): ?>
                <div class="mt-1 pos-coupon-text"><?= htmlspecialchars($fieldLabels['coupon']) ?><?= $couponCode !== '' ? ': ' . htmlspecialchars($couponCode) : '' ?> (<?= htmlspecialchars($couponValueText) ?>)</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($bill['returned_items'])): ?>
    <div class="mb-2 pb-1 pos-exchange-text" style="border-bottom: 1px dashed #cbd5e1;">
        <div class="fw-semibold mb-1">
            RETURNED ITEM(S)<?= !empty($bill['source_return_number']) ? ' (' . htmlspecialchars($bill['source_return_number']) . ')' : '' ?>
        </div>
        <?php if (!empty($bill['exchange_return']['original_bill_number'])): ?>
            <div class="text-muted mb-1">Orig Bill: <?= htmlspecialchars($bill['exchange_return']['original_bill_number']) ?></div>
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
                        <div class="fw-semibold"><?= htmlspecialchars($rItem['product_name'] ?? 'Returned Product') ?></div>
                        <?php if (!empty($rMeta)): ?>
                            <div class="text-muted"><?= htmlspecialchars(implode(' · ', $rMeta)) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($posCfg['show_variant_id'])): ?>
                            <?php if (!empty($rItem['tag_code'])): ?>
                                <div class="text-muted">Tag: <?= htmlspecialchars($rItem['tag_code']) ?></div>
                            <?php elseif (!empty($rItem['variant_code'])): ?>
                                <div class="text-muted">Variant ID: <?= htmlspecialchars($rItem['variant_code']) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($posCfg['show_hsn']) && !empty($rItem['hsn_code'])): ?>
                            <div class="text-muted">HSN: <?= htmlspecialchars($rItem['hsn_code']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center py-1 align-middle"><?= (int)($rItem['quantity'] ?? 1) ?></td>
                    <td class="pe-0 text-end py-1 align-middle">-<?= formatCurrency((float)($rItem['total_amount'] ?? 0)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($bill['returned_items'])): ?>
        <div class="fw-semibold mb-1 pos-exchange-text">REPLACED ITEM(S)</div>
    <?php endif; ?>
    <table class="table table-sm table-borderless pos-items-table mb-2">
        <thead class="pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
            <tr class="text-muted">
                <?php
                $visCount = count($visibleColumns);
                foreach ($visibleColumns as $cIdx => $cKey):
                    $edgeClass = ($cIdx === 0 ? 'ps-0 ' : '') . ($cIdx === $visCount - 1 ? 'pe-0 ' : '');
                    $alignClass = $cKey === 'item' ? 'text-start' : ($cKey === 'qty' ? 'text-center pos-num-col' : 'text-end pos-num-col');
                    $colWidth = $colLayout[$cKey] ?? $colLayout['extra'];
                ?>
                <th class="<?= $edgeClass ?>fw-semibold <?= $alignClass ?>" style="width: <?= $colWidth ?>;"><?= htmlspecialchars($colLabels[$cKey] ?? strtoupper($cKey)) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody class="pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
            <?php foreach ($billItems as $item):
                $qty = (int)$item['quantity'];
                $rowMrp = (float)$item['mrp'] * $qty;
                $rowAmt = (float)$item['taxable_amount'];
                $rowDiscAmt = round((float)($item['discount_amount'] ?? 0), 2);
                $rowDiscPct = round((float)($item['discount_percentage'] ?? 0), 2);
                $rowUnitSell = (float)($item['unit_price'] ?? 0);
                $rowLineSell = ($rowUnitSell > 0 && $qty > 0) ? round($rowUnitSell * $qty, 2) : (float)($item['total_amount'] ?? ($rowAmt + (float)($item['tax_amount'] ?? 0)));
                if ($rowUnitSell <= 0 && $qty > 0) {
                    $rowUnitSell = round($rowLineSell / $qty, 2);
                }
                $rowTaxAmt = round((float)($item['tax_amount'] ?? 0), 2);
                $rowCgstR = round((float)($item['cgst_rate'] ?? 0), 2);
                $rowSgstR = round((float)($item['sgst_rate'] ?? 0), 2);
                $rowIgstR = round((float)($item['igst_rate'] ?? 0), 2);
                $rowGstPct = round((float)($item['gst_percentage'] ?? ($rowCgstR + $rowSgstR + $rowIgstR)), 2);
                if (($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT') {
                    if ($showCgst && $showCgstPct && $showSgst && $showSgstPct) {
                        $rowGstPctLabel = $fmtGstPct($rowGstPct);
                    } elseif ($rowIgstR > 0 && ($showCgstPct || $showSgstPct)) {
                        $rowGstPctLabel = 'IGST ' . $fmtGstPct($rowIgstR);
                    } else {
                        $gstParts = [];
                        if ($showCgst && $showCgstPct && $rowCgstR > 0) $gstParts[] = $fieldLabels['cgst'] . ' ' . $fmtGstPct($rowCgstR);
                        if ($showSgst && $showSgstPct && $rowSgstR > 0) $gstParts[] = $fieldLabels['sgst'] . ' ' . $fmtGstPct($rowSgstR);
                        $rowGstPctLabel = implode(' + ', $gstParts);
                    }
                } else {
                    $fixedPerPc = round($rowCgstR + $rowSgstR + $rowIgstR, 2);
                    $rowGstPctLabel = ($showCgstPct || $showSgstPct) ? (formatCurrency($fixedPerPc) . '/pc') : '';
                }
                $rowTaxAddedAmt = round((float)($item['total_amount'] ?? ($rowAmt + $rowTaxAmt)), 2);

                $variantDisplay = trim((string)($item['display_variant_id'] ?? ($item['variant_code'] ?? '')));
                if ($variantDisplay === '') {
                    $fallbackCode = !empty($item['tags'][0]) ? (string)$item['tags'][0] : (string)($item['sku'] ?? '');
                    $variantDisplay = trim((string)(preg_replace('/-\d+$/', '', trim($fallbackCode)) ?? $fallbackCode));
                }
            ?>
            <tr>
                <?php foreach ($visibleColumns as $cIdx => $cKey):
                    $edgeClass = ($cIdx === 0 ? 'ps-0 ' : '') . ($cIdx === $visCount - 1 ? 'pe-0 ' : '');
                ?>
                    <?php if ($cKey === 'item'): ?>
                    <td class="<?= $edgeClass ?>py-1 text-start">
                        <div class="fw-semibold"><?= htmlspecialchars($item['product_name']) ?></div>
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
                            <div class="text-muted pos-sub-meta"><?= htmlspecialchars($fieldLabels['discount']) ?>: -<?= formatCurrency($rowDiscAmt) ?><?= $rowDiscPct > 0 ? ' (' . rtrim(rtrim(formatCleanNumber($rowDiscPct, 2), '0'), '.') . '%)' : '' ?></div>
                        <?php endif; ?>
                        <?php if ($showSellingPrice && $sellingPricePosition === 'item_row'): ?>
                            <div class="text-muted pos-sub-meta"><?= htmlspecialchars($colLabels['sell']) ?>: <?= formatCurrency($rowUnitSell) ?>/pc (<?= formatCurrency($rowLineSell) ?>)</div>
                        <?php endif; ?>
                        <?php if ($showGst && !$showGstCol && ($rowGstPctLabel !== '' || $gstPosition === 'item_row')): ?>
                            <div class="text-muted pos-sub-meta"><?= htmlspecialchars($colLabels['gst']) ?><?= $rowGstPctLabel !== '' ? (': ' . htmlspecialchars($rowGstPctLabel)) : '' ?><?= $gstPosition === 'item_row' ? ' (' . formatCurrency($rowTaxAmt) . ')' : '' ?></div>
                        <?php endif; ?>
                        <?php if ($showTaxAdded && $taxAddedPosition === 'item_row'): ?>
                            <div class="text-muted pos-sub-meta"><?= htmlspecialchars($fieldLabels['tax_added']) ?>: <?= formatCurrency($rowTaxAddedAmt) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php elseif ($cKey === 'qty'): ?>
                    <td class="<?= $edgeClass ?>text-center py-1 align-middle pos-num-col"><?= $qty ?></td>
                    <?php elseif ($cKey === 'mrp'): ?>
                    <td class="<?= $edgeClass ?>text-end py-1 align-middle pos-num-col"><?= formatCurrency($rowMrp) ?></td>
                    <?php elseif ($cKey === 'disc'): ?>
                    <td class="<?= $edgeClass ?>text-end py-1 align-middle pos-num-col"><?= $rowDiscAmt > 0 ? ('-' . formatCurrency($rowDiscAmt)) : '—' ?></td>
                    <?php elseif ($cKey === 'sell'): ?>
                    <td class="<?= $edgeClass ?>text-end py-1 align-middle pos-num-col"><?= formatCurrency($rowUnitSell) ?></td>
                    <?php elseif ($cKey === 'gst'): ?>
                    <td class="<?= $edgeClass ?>text-end py-1 align-middle pos-num-col"><?php if ($rowGstPctLabel !== ''): ?><div><?= htmlspecialchars($rowGstPctLabel) ?></div><?php endif; ?><div class="text-muted" style="font-size: 0.78em;"><?= formatCurrency($rowTaxAmt) ?></div></td>
                    <?php elseif ($cKey === 'tax_added'): ?>
                    <td class="<?= $edgeClass ?>text-end py-1 align-middle pos-num-col"><?= formatCurrency($rowTaxAddedAmt) ?></td>
                    <?php elseif ($cKey === 'amt'): ?>
                    <td class="<?= $edgeClass ?>text-end py-1 align-middle pos-num-col"><?= formatCurrency($rowAmt) ?></td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <?php
        $hasFooterRows = ($showTotalQty && $qtyPosition === 'table_footer')
            || ($showSellingPrice && $sellingPricePosition === 'table_footer')
            || ($showGst && $gstPosition === 'table_footer')
            || ($showTaxAdded && $taxAddedPosition === 'table_footer')
            || ($showCoupon && $couponPosition === 'table_footer' && $hasCouponData);
        if ($hasFooterRows):
        ?>
        <tfoot class="pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
            <?php if ($showTotalQty && $qtyPosition === 'table_footer'): ?>
            <tr>
                <td class="ps-0 py-1">Total Qty</td>
                <td class="text-center py-1 pos-num-col"><?= (int)$totalReceiptQty ?></td>
                <td colspan="<?= $tfootLabelSpan ?>" class="pe-0 text-end py-1 text-muted pos-sub-meta pos-num-col"><?= htmlspecialchars($totalQtyLabel) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($showSellingPrice && $sellingPricePosition === 'table_footer'): ?>
            <tr>
                <td colspan="<?= $tfootLabelSpan ?>" class="ps-0 py-1"><?= htmlspecialchars($fieldLabels['selling']) ?></td>
                <td colspan="2" class="pe-0 text-end py-1 pos-num-col"><?= formatCurrency($billSellingTotal) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($showGst && $gstPosition === 'table_footer'): ?>
            <?php foreach ($gstSplitItems as [$gLbl, $gVal]): ?>
            <tr class="text-muted pos-sub-meta">
                <td colspan="<?= $tfootLabelSpan ?>" class="ps-0 py-0"><?= htmlspecialchars($gLbl) ?></td>
                <td colspan="2" class="pe-0 text-end py-0 pos-num-col"><?= formatCurrency($gVal) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="<?= $tfootLabelSpan ?>" class="ps-0 py-1"><?= htmlspecialchars($billGstLabel) ?></td>
                <td colspan="2" class="pe-0 text-end py-1 pos-num-col"><?= formatCurrency($billTaxTotal) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($showTaxAdded && $taxAddedPosition === 'table_footer'): ?>
            <tr>
                <td colspan="<?= $tfootLabelSpan ?>" class="ps-0 py-1"><?= htmlspecialchars($fieldLabels['tax_added']) ?></td>
                <td colspan="2" class="pe-0 text-end py-1 pos-num-col"><?= formatCurrency($billTaxAddedTotal) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($showCoupon && $couponPosition === 'table_footer' && $hasCouponData): ?>
            <tr class="pos-coupon-text">
                <td colspan="<?= $tfootLabelSpan ?>" class="ps-0 py-1"><?= htmlspecialchars($fieldLabels['coupon']) ?><?= $couponCode !== '' ? ' (' . htmlspecialchars($couponCode) . ')' : '' ?></td>
                <td colspan="2" class="pe-0 text-end py-1 pos-num-col"><?= htmlspecialchars($couponValueText) ?></td>
            </tr>
            <?php endif; ?>
        </tfoot>
        <?php endif; ?>
    </table>

    <div class="py-1 pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <?php if ($showTotalQty && $qtyPosition === 'above_subtotal'): ?>
        <div class="d-flex justify-content-between py-1">
            <span>Total Qty:</span>
            <span><?= htmlspecialchars($totalQtyLabel) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($showDiscount && in_array($discountPosition, ['totals_row', 'item_row'], true) && $hasDiscountData): ?>
        <div class="d-flex justify-content-between py-1">
            <span><?= htmlspecialchars($fieldLabels['discount']) ?>:</span>
            <span>-<?= formatCurrency($billDiscountTotal) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($showSellingPrice && in_array($sellingPricePosition, ['totals_row', 'item_row'], true)): ?>
        <div class="d-flex justify-content-between py-1">
            <span><?= htmlspecialchars($fieldLabels['selling']) ?>:</span>
            <span><?= formatCurrency($billSellingTotal) ?></span>
        </div>
        <?php elseif ($showSellingPrice && $sellingPricePosition === 'totals_col'): ?>
        <div class="row g-1 py-1">
            <div class="col-6"><span class="text-muted"><?= htmlspecialchars($fieldLabels['selling']) ?>:</span></div>
            <div class="col-6 text-end"><?= formatCurrency($billSellingTotal) ?></div>
        </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between py-1">
            <span><?= htmlspecialchars($fieldLabels['taxable']) ?>:</span>
            <span><?= formatCurrency($billTaxableSubtotal) ?></span>
        </div>
        <?php
        $renderGstLines = static function (string $rowClass = 'd-flex justify-content-between py-1', string $rowStyle = '') use ($gstSplitItems, $billGstLabel, $billTaxTotal): void {
            $styleAttr = $rowStyle !== '' ? (' style="' . $rowStyle . '"') : '';
            foreach ($gstSplitItems as [$gLbl, $gVal]) {
                echo '<div class="' . $rowClass . ' text-muted pos-sub-meta"' . $styleAttr . '><span>' . htmlspecialchars($gLbl) . ':</span><span>' . formatCurrency($gVal) . '</span></div>';
            }
            echo '<div class="' . $rowClass . '"' . $styleAttr . '><span>' . htmlspecialchars($billGstLabel) . ':</span><span>' . formatCurrency($billTaxTotal) . '</span></div>';
        };
        if ($showGst && in_array($gstPosition, ['totals_row', 'item_row', 'item_col'], true)):
            $renderGstLines();
        elseif ($showGst && $gstPosition === 'totals_col'):
        ?>
        <?php if (!empty($gstSplitItems)): ?>
        <div class="row g-1 py-1 text-muted pos-sub-meta">
            <?php foreach ($gstSplitItems as [$gLbl, $gVal]): ?>
            <div class="col-6 d-flex justify-content-between"><span><?= htmlspecialchars($gLbl) ?>:</span><span><?= formatCurrency($gVal) ?></span></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="row g-1 py-1">
            <div class="col-6"><span class="text-muted"><?= htmlspecialchars($billGstLabel) ?>:</span></div>
            <div class="col-6 text-end"><?= formatCurrency($billTaxTotal) ?></div>
        </div>
        <?php endif; ?>
        <?php if ($showTaxAdded && in_array($taxAddedPosition, ['totals_row', 'item_row'], true)): ?>
        <div class="d-flex justify-content-between py-1">
            <span><?= htmlspecialchars($fieldLabels['tax_added']) ?>:</span>
            <span><?= formatCurrency($billTaxAddedTotal) ?></span>
        </div>
        <?php elseif ($showTaxAdded && $taxAddedPosition === 'totals_col'): ?>
        <div class="row g-1 py-1">
            <div class="col-6"><span class="text-muted"><?= htmlspecialchars($fieldLabels['tax_added']) ?>:</span></div>
            <div class="col-6 text-end"><?= formatCurrency($billTaxAddedTotal) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($bill['is_exchange_bill']) || (float)($bill['exchange_credit_amount'] ?? 0) > 0):
            $replacedGrossTotal = round((float)$bill['subtotal'] + (float)$bill['tax_amount'], 2);
        ?>
        <div class="d-flex justify-content-between py-1 pos-exchange-text">
            <span>Total Replaced Product Amount:</span>
            <span><?= formatCurrency($replacedGrossTotal) ?></span>
        </div>
        <?php endif; ?>
        <?php if ((float)($bill['bill_discount_amount'] ?? 0) > 0): ?><div class="sum-line d-flex justify-content-between"><span>Bill discount</span><span>-<?= formatCurrency((float)$bill['bill_discount_amount']) ?></span></div><?php endif; ?>
            <?php if ($showCoupon && $couponPosition === 'totals_row' && $hasCouponData): ?>
        <div class="d-flex justify-content-between py-1 pos-coupon-text">
            <span><?= htmlspecialchars($fieldLabels['coupon']) ?><?= $couponCode !== '' ? ' (' . htmlspecialchars($couponCode) . ')' : '' ?>:</span>
            <span><?= htmlspecialchars($couponValueText) ?></span>
        </div>
        <?php elseif ($showCoupon && $couponPosition === 'totals_col' && $hasCouponData): ?>
        <div class="row g-1 py-1 pos-coupon-text">
            <div class="col-6"><span class="text-muted"><?= htmlspecialchars($fieldLabels['coupon']) ?>:</span> <?= htmlspecialchars($couponCode ?: 'Applied') ?></div>
            <div class="col-6 text-end"><?= htmlspecialchars($couponValueText) ?></div>
        </div>
        <?php endif; ?>
        <?php if ((float)($bill['exchange_credit_amount'] ?? 0) > 0):
            $exRet = $bill['exchange_return'] ?? null;
            $returnedPaidAmt = (float)($exRet['returned_paid_amount'] ?? $bill['exchange_credit_amount'] ?? 0);
            $storeCreditAmt = (float)($exRet['store_credit_generated'] ?? 0);
            $storeCreditCode = (string)($exRet['store_credit_code'] ?? '');
        ?>
        <?php if ($returnedPaidAmt > (float)$bill['exchange_credit_amount'] + 0.009): ?>
        <div class="d-flex justify-content-between py-1 text-muted pos-exchange-text">
            <span>Returned Paid (<?= htmlspecialchars($bill['source_return_number'] ?? 'Return') ?>):</span>
            <span><?= formatCurrency($returnedPaidAmt) ?></span>
        </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between py-1 pos-exchange-text">
            <span>Return Credit Applied (<?= htmlspecialchars($bill['source_return_number'] ?? 'Exchange') ?>):</span>
            <span>-<?= formatCurrency((float)$bill['exchange_credit_amount']) ?></span>
        </div>
        <?php if ($storeCreditAmt > 0): ?>
        <div class="d-flex justify-content-between py-1 pos-exchange-text">
            <span>Store Credit Issued<?= $storeCreditCode !== '' ? ' (' . htmlspecialchars($storeCreditCode) . ')' : '' ?>:</span>
            <span><?= formatCurrency($storeCreditAmt) ?></span>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center pos-net-amount-highlight">
        <span><?= htmlspecialchars($fieldLabels['net_amount']) ?>:</span>
        <span><?= formatCurrency((float)$bill['total_amount']) ?></span>
    </div>

    <?php if (($bill['payment_status'] ?? '') === 'COD' || (float)($bill['remaining_amount'] ?? 0) > 0): ?>
    <div class="d-flex justify-content-between py-1 pos-divider pos-remaining-text" style="border-bottom: 1px dashed #cbd5e1;">
        <span>Paid: <?= formatCurrency((float)($bill['paid_amount'] ?? 0)) ?></span>
        <span>Remaining (COD): <?= formatCurrency((float)($bill['remaining_amount'] ?? 0)) ?></span>
    </div>
    <?php endif; ?>

    <?php if ($showTotalQty && $qtyPosition === 'below_net'): ?>
    <div class="d-flex justify-content-between py-1 pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <span>Total Qty:</span>
        <span><?= htmlspecialchars($totalQtyLabel) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($showDiscount && $discountPosition === 'below_net' && $hasDiscountData): ?>
    <div class="d-flex justify-content-between py-1 pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <span><?= htmlspecialchars($fieldLabels['discount']) ?>:</span>
        <span>-<?= formatCurrency($billDiscountTotal) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($showSellingPrice && $sellingPricePosition === 'below_net'): ?>
    <div class="d-flex justify-content-between py-1 pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <span><?= htmlspecialchars($fieldLabels['selling']) ?>:</span>
        <span><?= formatCurrency($billSellingTotal) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($showGst && $gstPosition === 'below_net'):
        $renderGstLines('d-flex justify-content-between py-1 pos-divider', 'border-bottom: 1px dashed #cbd5e1;');
    endif; ?>
    <?php if ($showTaxAdded && $taxAddedPosition === 'below_net'): ?>
    <div class="d-flex justify-content-between py-1 pos-divider" style="border-bottom: 1px dashed #cbd5e1;">
        <span><?= htmlspecialchars($fieldLabels['tax_added']) ?>:</span>
        <span><?= formatCurrency($billTaxAddedTotal) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($showCoupon && $couponPosition === 'below_net' && $hasCouponData): ?>
    <div class="d-flex justify-content-between py-1 pos-divider pos-coupon-text" style="border-bottom: 1px dashed #cbd5e1;">
        <span><?= htmlspecialchars($fieldLabels['coupon']) ?><?= $couponCode !== '' ? ' (' . htmlspecialchars($couponCode) . ')' : '' ?>:</span>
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
