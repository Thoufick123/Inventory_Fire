<?php
$concernBrand = function_exists('getConcernBranding') 
    ? getConcernBranding($bill['concern_id'] ?? null, $prodUnit ?? null) 
    : [];
$displayLogo = !empty($concernBrand['logo_url']) ? $concernBrand['logo_url'] : (!empty($prodUnit['logo_url']) ? $prodUnit['logo_url'] : '');
$isCompletedMode = !empty($showCompletedModal);
?>
<div class="<?= $isCompletedMode ? 'd-none' : '' ?>" id="billDetailBackground">
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <?php if (!empty($displayLogo)): ?>
            <img src="<?= htmlspecialchars($displayLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($concernBrand['name'] ?? ($prodUnit['name'] ?? 'Production unit'), ENT_QUOTES, 'UTF-8') ?> logo" class="mb-2" style="max-width:180px;max-height:64px;object-fit:contain;">
        <?php endif; ?>
        <h4 class="mb-1 fw-bold d-flex align-items-center gap-2 flex-wrap">
            <span><?= htmlspecialchars($bill['bill_number']) ?></span>
            <?php if (!empty($bill['is_direct_bill'])): ?>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-6"><i class="bi bi-box-arrow-up-right me-1"></i>Direct Bill</span>
            <?php endif; ?>
            <?php if (!empty($bill['is_exchange_bill'])): ?>
                <a href="<?= !empty($bill['source_return_id']) ? url('production/returns/view/' . (int)$bill['source_return_id']) : '#' ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle fs-6 text-decoration-none">
                    <i class="bi bi-arrow-left-right me-1"></i>Exchange Bill<?= !empty($bill['source_return_number']) ? ' (' . htmlspecialchars($bill['source_return_number']) . ')' : '' ?>
                </a>
            <?php endif; ?>
        </h4>
        <div class="text-muted small">Production bill · <?= htmlspecialchars(date('d M Y', strtotime($bill['bill_date']))) ?> · <?= htmlspecialchars($concernBrand['name'] ?? '') ?></div>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="<?= url('production/billing') ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#posReceiptModal"><i class="bi bi-receipt me-1"></i>POS Receipt</button>
        <a class="btn btn-outline-primary" href="<?= url('production/billing/print/' . (int)$bill['id']) ?>" target="_blank"><i class="bi bi-printer me-1"></i>Print Invoice</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-4">
            <?php if (($bill['buyer_type'] ?? 'COMPANY') === 'CUSTOMER'): ?>
            <div class="col-md-6">
                <div class="text-uppercase text-muted small fw-semibold mb-2">Customer</div>
                <h5><?= htmlspecialchars($bill['customer_name'] ?? '') ?></h5>
                <div><?= htmlspecialchars($bill['customer_phone'] ?? '') ?></div>
                <div><?= nl2br(htmlspecialchars($bill['customer_address'] ?? '')) ?></div>
                <div><?= htmlspecialchars(trim(($bill['customer_city'] ?? '') . ' ' . ($bill['customer_state'] ?? ''))) ?></div>
                <?php if (!empty($bill['customer_gstin'])): ?><div class="small text-muted">GSTIN: <?= htmlspecialchars($bill['customer_gstin']) ?></div><?php endif; ?>
            </div>
            <?php else: ?>
            <div class="col-md-6">
                <div class="text-uppercase text-muted small fw-semibold mb-2">Buyer company</div>
                <h5><?= htmlspecialchars($bill['company_name'] ?? '') ?></h5>
                <div><?= nl2br(htmlspecialchars($bill['company_address'] ?? '')) ?></div>
                <div><?= htmlspecialchars($bill['company_phone'] ?? '') ?> <?= htmlspecialchars($bill['company_email'] ?? '') ?></div>
                <?php if (!empty($bill['company_gstin'])): ?><div class="small text-muted">GSTIN: <?= htmlspecialchars($bill['company_gstin']) ?></div><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($bill['returned_items'])): ?>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="fw-bold text-danger">
            <i class="bi bi-arrow-return-left me-1"></i>Returned Product(s) Against Exchange
            <?php if (!empty($bill['source_return_number'])): ?>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1 font-monospace"><?= htmlspecialchars($bill['source_return_number']) ?></span>
            <?php endif; ?>
        </div>
        <?php if (!empty($bill['exchange_return']['original_bill_number'])): ?>
            <span class="small text-muted">Original Bill: <strong class="font-monospace text-dark"><?= htmlspecialchars($bill['exchange_return']['original_bill_number']) ?></strong></span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Returned Item / Tag</th>
                    <th>HSN</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Unit Price (Incl.)</th>
                    <th class="text-end">Taxable</th>
                    <th class="text-end">Tax</th>
                    <th class="text-end">Return Value</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bill['returned_items'] as $rItem): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark"><?= htmlspecialchars($rItem['product_name'] ?? 'Returned Product') ?></div>
                            <div class="small text-muted"><?= htmlspecialchars(trim(($rItem['size_name'] ?? '') . ' ' . ($rItem['color_name'] ?? ''))) ?></div>
                            <?php if (!empty($rItem['tag_code'])): ?>
                                <div class="small font-monospace text-muted">Tag: <?= htmlspecialchars($rItem['tag_code']) ?></div>
                            <?php elseif (!empty($rItem['variant_code'])): ?>
                                <div class="small font-monospace text-muted">Variant ID: <?= htmlspecialchars($rItem['variant_code']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars(!empty($rItem['hsn_code']) ? (string)$rItem['hsn_code'] : '—') ?></span></td>
                        <td class="text-center"><?= (int)($rItem['quantity'] ?? 1) ?></td>
                        <td class="text-end"><?= formatCurrency((float)($rItem['unit_price'] ?? 0)) ?></td>
                        <td class="text-end"><?= formatCurrency((float)($rItem['taxable_amount'] ?? 0)) ?></td>
                        <td class="text-end"><?= formatCurrency((float)($rItem['tax_amount'] ?? 0)) ?></td>
                        <td class="text-end fw-semibold text-danger">-<?= formatCurrency((float)($rItem['total_amount'] ?? 0)) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars(!empty($rItem['reason']) ? (string)$rItem['reason'] : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <?php if (!empty($bill['returned_items'])): ?>
        <div class="card-header bg-white py-2">
            <div class="fw-bold text-primary">
                <i class="bi bi-arrow-repeat me-1"></i>Replaced Item(s) (New POS Bill)
            </div>
        </div>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Item / Variant ID</th><th>HSN</th><th class="text-center">Qty</th><th class="text-end">MRP</th><th class="text-end">Discount</th><th class="text-end">Selling</th><th>GST details</th><th class="text-end">Tax</th><th class="text-end">Total</th></tr></thead>
            <tbody>
                <?php foreach ($billItems as $item): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($item['product_name']) ?>
                                <?php if (!empty($item['is_complementary'])): ?>
                                    <span class="badge bg-info-subtle text-info border ms-1"><i class="bi bi-gift-fill me-1"></i>Complementary</span>
                                <?php endif; ?>
                            </div>
                            <?php
                                $viewVariantDisplay = trim((string)($item['display_variant_id'] ?? ($item['variant_code'] ?? '')));
                                if ($viewVariantDisplay === '') {
                                    $vFallback = !empty($item['tags'][0]) ? (string)$item['tags'][0] : (string)($item['sku'] ?? '');
                                    $viewVariantDisplay = trim((string)(preg_replace('/-\d+$/', '', trim($vFallback)) ?? $vFallback));
                                }
                            ?>
                            <div class="small text-muted"><?= htmlspecialchars(trim(($item['size_name'] ?? '') . ' ' . ($item['color_name'] ?? ''))) ?></div>
                            <?php if ($viewVariantDisplay !== ''): ?>
                                <div class="small font-monospace text-muted">Variant ID: <?= htmlspecialchars($viewVariantDisplay) ?></div>
                            <?php endif; ?></td>
                        <td><span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($item['hsn_code'] ?? '6109') ?></span></td><td class="text-center"><?= (int)$item['quantity'] ?></td>
                        <td class="text-end"><?= formatCurrency((float)((float)$item['mrp'] * (int)$item['quantity'])) ?></td>
                        <td class="text-end"><?= formatCurrency((float)((float)$item['discount_amount'])) ?></td>
                        <td class="text-end"><?= formatCurrency((float)((float)$item['taxable_amount'])) ?></td>
                        <td>
                            <?php $rowTaxTreat = strtoupper((string)($item['tax_treatment'] ?? ($bill['tax_treatment'] ?? 'INCLUDED'))) === 'EXCLUDED' ? 'EXCLUDED' : 'INCLUDED'; ?>
                            <div><?= htmlspecialchars($item['gst_type'] ?? 'BOTH') ?> · <?= ($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT' ? 'Percentage' : 'Fixed' ?> <span class="badge <?= $rowTaxTreat === 'EXCLUDED' ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-info-subtle text-info-emphasis border border-info-subtle' ?> ms-1"><?= $rowTaxTreat === 'EXCLUDED' ? 'Excl.' : 'Incl.' ?></span></div>
                            <?php if (($item['gst_type'] ?? '') === 'BOTH'): ?>
                                <small class="text-muted">SGST <?= formatCleanNumber((float)$item['sgst_rate'], 2) ?><?= ($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT' ? '%' : ' ₹/piece' ?> · CGST <?= formatCleanNumber((float)$item['cgst_rate'], 2) ?><?= ($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT' ? '%' : ' ₹/piece' ?></small>
                            <?php elseif (($item['gst_type'] ?? '') === 'IGST'): ?>
                                <small class="text-muted">IGST <?= formatCleanNumber((float)$item['igst_rate'], 2) ?><?= ($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT' ? '%' : ' ₹/piece' ?></small>
                            <?php elseif (($item['gst_type'] ?? '') === 'SGST'): ?>
                                <small class="text-muted">SGST <?= formatCleanNumber((float)$item['sgst_rate'], 2) ?><?= ($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT' ? '%' : ' ₹/piece' ?></small>
                            <?php elseif (($item['gst_type'] ?? '') === 'CGST'): ?>
                                <small class="text-muted">CGST <?= formatCleanNumber((float)$item['cgst_rate'], 2) ?><?= ($item['tax_input_type'] ?? 'PERCENT') === 'PERCENT' ? '%' : ' ₹/piece' ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= formatCurrency((float)((float)$item['tax_amount'])) ?></td>
                        <td class="text-end fw-semibold"><?= formatCurrency((float)((float)$item['total_amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row justify-content-end">
    <div class="col-md-5 col-lg-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <div class="d-flex justify-content-between py-1"><span>Gross / MRP</span><strong><?= formatCurrency((float)((float)$bill['gross_amount'])) ?></strong></div>
            <div class="d-flex justify-content-between py-1"><span>Discount</span><strong><?= formatCurrency((float)((float)$bill['discount_amount'])) ?></strong></div>
            <div class="d-flex justify-content-between py-1"><span>Taxable Base</span><strong><?= formatCurrency((float)((float)$bill['subtotal'])) ?></strong></div>
            <?php if ((float)$bill['cgst_amount'] > 0): ?>
                <div class="d-flex justify-content-between py-1"><span>CGST</span><strong><?= formatCurrency((float)((float)$bill['cgst_amount'])) ?></strong></div>
            <?php endif; ?>
            <?php if ((float)$bill['sgst_amount'] > 0): ?>
                <div class="d-flex justify-content-between py-1"><span>SGST</span><strong><?= formatCurrency((float)((float)$bill['sgst_amount'])) ?></strong></div>
            <?php endif; ?>
            <?php if ((float)$bill['igst_amount'] > 0): ?>
                <div class="d-flex justify-content-between py-1"><span>IGST</span><strong><?= formatCurrency((float)((float)$bill['igst_amount'])) ?></strong></div>
            <?php endif; ?>
            <?php
                $viewTreatments = array_unique(array_map(
                    static fn(array $bi): string => strtoupper((string)($bi['tax_treatment'] ?? ($bill['tax_treatment'] ?? 'INCLUDED'))) === 'EXCLUDED' ? 'EXCLUDED' : 'INCLUDED',
                    $billItems
                ));
                $viewTaxLabel = count($viewTreatments) === 1
                    ? ($viewTreatments[0] === 'EXCLUDED' ? 'Total Taxes (Excl.)' : 'Total Taxes (Incl.)')
                    : 'Total Taxes (Mixed)';
            ?>
            <div class="d-flex justify-content-between py-1"><span><?= $viewTaxLabel ?></span><strong><?= formatCurrency((float)((float)$bill['tax_amount'])) ?></strong></div>
            <?php if (!empty($bill['is_exchange_bill']) || (float)($bill['exchange_credit_amount'] ?? 0) > 0):
                $replacedGrossTotal = round((float)$bill['subtotal'] + (float)$bill['tax_amount'], 2);
            ?>
                <div class="d-flex justify-content-between py-1 text-dark"><span>Total Replaced Product Amount</span><strong><?= formatCurrency($replacedGrossTotal) ?></strong></div>
            <?php endif; ?>
            <?php if ((float)($bill['bill_discount_amount'] ?? 0) > 0): ?><div class="sum-line d-flex justify-content-between"><span>Bill discount</span><span>-<?= formatCurrency((float)$bill['bill_discount_amount']) ?></span></div><?php endif; ?>
            <?php if ((float)($bill['coupon_discount_amount'] ?? 0) > 0): ?>
                <div class="d-flex justify-content-between py-1 text-success">
                    <span>Coupon (<?= htmlspecialchars($bill['applied_coupon_code'] ?? '') ?>)</span>
                    <strong>-<?= formatCurrency((float)$bill['coupon_discount_amount']) ?></strong>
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
                        <span>Returned Paid Amount<?= !empty($bill['source_return_number']) ? ' (' . htmlspecialchars($bill['source_return_number']) . ')' : '' ?></span>
                        <strong><?= formatCurrency($returnedPaidAmt) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between py-1 text-primary">
                    <span>Exchange Credit Applied<?= !empty($bill['source_return_number']) ? ' (' . htmlspecialchars($bill['source_return_number']) . ')' : '' ?></span>
                    <strong>-<?= formatCurrency((float)$bill['exchange_credit_amount']) ?></strong>
                </div>
                <?php if ($storeCreditAmt > 0): ?>
                    <div class="d-flex justify-content-between py-1 text-info-emphasis">
                        <span>Store Credit Issued<?= $storeCreditCode !== '' ? ' (' . htmlspecialchars($storeCreditCode) . ')' : '' ?></span>
                        <strong><?= formatCurrency($storeCreditAmt) ?></strong>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <hr>
            <div class="d-flex justify-content-between fs-5"><span class="fw-bold">Total</span><strong><?= formatCurrency((float)((float)$bill['total_amount'])) ?></strong></div>
            <div class="small text-muted mt-2">
                Payment: <?= htmlspecialchars($bill['payment_method']) ?> ·
                <span class="badge <?= ($bill['payment_status'] ?? '') === 'PAID' ? 'bg-success-subtle text-success' : (($bill['payment_status'] ?? '') === 'COD' ? 'bg-info-subtle text-info-emphasis' : 'bg-warning-subtle text-warning-emphasis') ?>">
                    <?= htmlspecialchars($bill['payment_status']) ?>
                </span>
            </div>
            <?php if (($bill['payment_status'] ?? '') === 'COD'): ?>
                <div class="small mt-1">
                    Paid: <strong class="text-success"><?= formatCurrency((float)($bill['paid_amount'] ?? 0)) ?></strong> ·
                    Remaining (COD): <strong class="text-danger"><?= formatCurrency((float)($bill['remaining_amount'] ?? 0)) ?></strong>
                </div>
            <?php endif; ?>
            <?php if (!empty($bill['staff_name'])): ?>
                <div class="small text-muted"><i class="bi bi-person-badge me-1"></i>Billed By: <strong><?= htmlspecialchars($bill['staff_name']) ?></strong></div>
            <?php endif; ?>
            <?php if ((float)($bill['cash_given'] ?? 0) > 0): ?>
                <div class="small text-muted mt-1">
                    Cash Tendered: <strong><?= formatCurrency((float)((float)$bill['cash_given'])) ?></strong> · 
                    Change Returned: <strong class="text-success"><?= formatCurrency((float)((float)($bill['change_returned'] ?? 0))) ?></strong>
                </div>
            <?php endif; ?>
            <?php if ($bill['payment_method'] === 'CASH_UPI'): ?><div class="small text-muted">Cash <?= formatCurrency((float)((float)$bill['cash_amount'])) ?> · UPI <?= formatCurrency((float)((float)$bill['upi_amount'])) ?></div><?php endif; ?>
            <?php if (!empty($bill['upi_payment_screenshot_url'])): ?>
                <div class="small mt-2">
                    <a href="<?= htmlspecialchars(uploadUrl($bill['upi_payment_screenshot_url']), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                        <i class="bi bi-image me-1"></i>View GPay payment screenshot
                    </a>
                </div>
            <?php endif; ?>
        </div></div>
    </div>
</div>
</div>

<?php
$posViewCfg = class_exists('SettingsService') ? SettingsService::getPosReceiptConfig() : ['popup_max_px' => 520];
$posViewPopupMax = (int)($posViewCfg['popup_max_px'] ?? 520);
?>
<?php if ($isCompletedMode): ?>
<div class="py-3 d-flex justify-content-center">
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden w-100" style="max-width: <?= $posViewPopupMax ?>px;">
        <div class="card-header bg-white border-0 pb-0 pt-3 px-4 d-flex align-items-center justify-content-between">
            <span class="badge bg-success px-3 py-2 rounded-pill fw-semibold">
                <i class="bi bi-check-circle me-1"></i>SALE COMPLETED
            </span>
            <a href="<?= url('production/billing') ?>" class="btn-close" aria-label="Close"></a>
        </div>
        <div class="card-body px-3 px-sm-4 pt-3 pb-2">
            <?php include __DIR__ . '/_pos_receipt_body.php'; ?>
        </div>
        <div class="card-footer bg-white border-0 pt-2 pb-3 px-4 d-flex justify-content-center align-items-center gap-2 flex-nowrap">
            <a href="<?= url('production/billing') ?>" class="btn btn-outline-secondary rounded-pill px-3 text-nowrap">Close</a>
            <a href="<?= url('production/billing/print/' . (int)$bill['id']) ?>" target="_blank" class="btn btn-outline-primary rounded-pill px-3 text-nowrap">
                <i class="bi bi-file-earmark-text me-1"></i>A4 Format
            </a>
            <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold text-nowrap" id="btnPrintPosThermal">
                <i class="bi bi-printer me-1"></i>POS Format
            </button>
        </div>
    </div>
</div>
<?php else: ?>
<!-- POS Receipt / Sale Completed Modal -->
<div class="modal fade" id="posReceiptModal" tabindex="-1" aria-labelledby="posReceiptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: <?= $posViewPopupMax ?>px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0 pt-3 px-4 d-flex align-items-center justify-content-between">
                <span class="badge bg-success px-3 py-2 rounded-pill fw-semibold" id="posReceiptModalLabel">
                    <i class="bi bi-check-circle me-1"></i>SALE COMPLETED
                </span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-3 px-sm-4 pt-3 pb-2">
                <?php include __DIR__ . '/_pos_receipt_body.php'; ?>
            </div>
            <div class="modal-footer border-0 pt-2 pb-3 px-4 d-flex justify-content-center align-items-center gap-2 flex-nowrap">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3 text-nowrap" data-bs-dismiss="modal">Close</button>
                <a href="<?= url('production/billing/print/' . (int)$bill['id']) ?>" target="_blank" class="btn btn-outline-primary rounded-pill px-3 text-nowrap">
                    <i class="bi bi-file-earmark-text me-1"></i>A4 Format
                </a>
                <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold text-nowrap" id="btnPrintPosThermal">
                    <i class="bi bi-printer me-1"></i>POS Format
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const printPosBtn = document.getElementById('btnPrintPosThermal');
    if (printPosBtn) {
        printPosBtn.addEventListener('click', function () {
            const contentEl = document.getElementById('posThermalReceiptContent');
            if (!contentEl) return;
            window.printPosThermalReceipt(contentEl, <?= json_encode((string)$bill['bill_number']) ?>);
        });
    }
});
</script>
</div>
