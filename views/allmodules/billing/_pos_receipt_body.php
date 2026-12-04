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
?>
<?php
$posFontSize = class_exists('SettingsService') ? (float)SettingsService::get('pos_font_size', 12.5) : 12.5;
if ($posFontSize <= 0) $posFontSize = 12.5;
$posFontWeight = class_exists('SettingsService') ? trim((string)SettingsService::get('pos_font_weight', '500')) : '500';
$posBolder = class_exists('SettingsService') ? (string)SettingsService::get('pos_bolder', '0') : '0';
$effectivePosWeight = ($posBolder === '1' || $posBolder === 'true') ? '700' : ($posFontWeight !== '' ? $posFontWeight : '500');
?>
<div id="posThermalReceiptContent" style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: <?= $posFontSize ?>px; font-weight: <?= e($effectivePosWeight) ?>; color: #0f172a;">
    <div class="text-center mb-3">
        <?php if (!empty($displayLogo)): ?>
            <img src="<?= htmlspecialchars($displayLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?>" class="mb-2" style="max-height: 52px; max-width: 140px; object-fit: contain; border-radius: 6px;">
        <?php endif; ?>
        <div class="fw-bold fs-6 text-dark"><?= htmlspecialchars($storeName) ?></div>
        <?php if ($storeAddress !== ''): ?>
            <div class="text-muted small"><?= htmlspecialchars($storeAddress) ?></div>
        <?php endif; ?>
        <?php if ($storeGstin !== ''): ?>
            <div class="text-muted small">GSTIN: <?= htmlspecialchars($storeGstin) ?></div>
        <?php endif; ?>
        <div class="fw-semibold small mt-1">
            <?= !empty($bill['is_exchange_bill']) ? 'EXCHANGE TAX INVOICE / POS RECEIPT' : 'TAX INVOICE / RETAIL RECEIPT' ?>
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
            </div>
            <div class="text-end">
                <div class="fw-semibold">Inv No:</div>
                <div><?= htmlspecialchars($bill['bill_number']) ?></div>
                <div class="mt-1">Date: <?= htmlspecialchars(date('d M Y', strtotime($bill['bill_date']))) ?></div>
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
        <table class="table table-sm table-borderless mb-0" style="font-size: 11.5px;">
            <thead style="border-bottom: 1px dashed #cbd5e1;">
                <tr class="text-muted">
                    <th class="ps-0 fw-semibold">Returned Item</th>
                    <th class="text-center fw-semibold">Qty</th>
                    <th class="pe-0 text-end fw-semibold">Paid Value</th>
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
                        <?php if (!empty($rItem['tag_code'])): ?>
                            <div class="text-muted" style="font-size: 10.5px;">Tag: <?= htmlspecialchars($rItem['tag_code']) ?></div>
                        <?php elseif (!empty($rItem['variant_code'])): ?>
                            <div class="text-muted" style="font-size: 10.5px;">Variant ID: <?= htmlspecialchars($rItem['variant_code']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($rItem['hsn_code'])): ?>
                            <div class="text-muted" style="font-size: 10.5px;">HSN: <?= htmlspecialchars($rItem['hsn_code']) ?></div>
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
    <table class="table table-sm table-borderless mb-2" style="font-size: 12px;">
        <thead style="border-bottom: 1px dashed #cbd5e1;">
            <tr class="text-muted">
                <th class="ps-0 fw-semibold">Item</th>
                <th class="text-center fw-semibold">Qty</th>
                <th class="text-end fw-semibold">MRP Price</th>
                <th class="pe-0 text-end fw-semibold">Bill Amount</th>
            </tr>
        </thead>
        <tbody style="border-bottom: 1px dashed #cbd5e1;">
            <?php foreach ($billItems as $item):
                $rowMrp = (float)$item['mrp'] * (int)$item['quantity'];
                $rowAmt = (float)$item['taxable_amount'];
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
                        <div class="text-muted" style="font-size: 11px;">Size: <?= htmlspecialchars($item['size_name']) ?></div>
                    <?php endif; ?>
                    <div class="text-muted" style="font-size: 11px;">HSN Code: <?= htmlspecialchars(!empty($item['hsn_code']) ? (string)$item['hsn_code'] : '—') ?></div>
                    <?php if ($variantDisplay !== ''): ?>
                        <div class="text-muted" style="font-size: 11px;">Variant ID: <?= htmlspecialchars($variantDisplay) ?></div>
                    <?php endif; ?>
                </td>
                <td class="text-center py-1 align-middle"><?= (int)$item['quantity'] ?></td>
                <td class="text-end py-1 align-middle"><?= formatCurrency($rowMrp) ?></td>
                <td class="pe-0 text-end py-1 align-middle"><?= formatCurrency($rowAmt) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="py-1" style="border-bottom: 1px dashed #cbd5e1;">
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
        <?php if ((float)($bill['coupon_discount_amount'] ?? 0) > 0): ?>
        <div class="d-flex justify-content-between py-1 text-primary">
            <span>Coupon (<?= htmlspecialchars($bill['applied_coupon_code'] ?? '') ?>):</span>
            <span>-<?= formatCurrency((float)$bill['coupon_discount_amount']) ?></span>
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

    <div class="d-flex justify-content-between py-2 fw-bold fs-6 text-dark" style="border-bottom: 1px dashed #cbd5e1;">
        <span>NET AMOUNT:</span>
        <span><?= formatCurrency((float)$bill['total_amount']) ?></span>
    </div>

    <div class="text-center text-muted small pt-2 pb-1">
        <div>Thank you for shopping with us!</div>
    </div>
</div>
