<?php
$prodUnit      = $prodUnit ?? (class_exists('ProductionUnit') ? \ProductionUnit::getActiveFacility() : []);
$activeConcern = $activeConcern ?? [];
$report        = $report ?? [];
$product       = $report['product'] ?? [];
$summary       = $report['summary'] ?? [];
$stockInRows   = $report['stock_in_entries'] ?? [];
$billRows      = $report['bill_items'] ?? [];
$periodLabel   = (string)($report['period_label'] ?? date('F Y'));
$startDate     = (string)($report['start_date'] ?? date('Y-m-01'));
$endDate       = (string)($report['end_date'] ?? date('Y-m-d'));
$variantScope  = (string)($report['variant_scope_label'] ?? 'All Variants');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars((string)($product['name'] ?? 'Product')) ?> — Monthly Stock In &amp; Bill Details (<?= htmlspecialchars($periodLabel) ?>)</title>
    <style>
        * { box-sizing: border-box; }
        body { font: 12px/1.45 "Segoe UI", Arial, sans-serif; color: #1e293b; background: #f8fafc; margin: 0; padding: 18px; }
        .actions { max-width: 1120px; margin: 0 auto 14px; text-align: right; }
        .btn-print { padding: 8px 18px; background: #2563eb; color: #fff; font-weight: 600; font-size: 13px; border: none; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        .btn-print:hover { background: #1d4ed8; }
        .report-wrap { max-width: 1120px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }

        .facility-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        .facility-title { font-size: 20px; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
        .product-sub { font-size: 13.5px; font-weight: 700; color: #1d4ed8; margin-bottom: 4px; }
        .facility-meta { font-size: 11.5px; color: #475569; line-height: 1.5; }
        .period-box { text-align: right; flex-shrink: 0; }
        .period-badge { display: inline-block; background: #0f172a; color: #fff; font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; padding: 3px 9px; border-radius: 4px; margin-bottom: 5px; }
        .period-dates { font-size: 14px; font-weight: 700; color: #0f172a; }
        .period-time { font-size: 10.5px; color: #64748b; margin-top: 3px; }

        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; }
        .kpi-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; }
        .kpi-card.in { border-left: 4px solid #16a34a; background: #f0fdf4; }
        .kpi-card.bills { border-left: 4px solid #2563eb; background: #eff6ff; }
        .kpi-card.rev { border-left: 4px solid #059669; background: #ecfdf5; }
        .kpi-card.bal { border-left: 4px solid #7c3aed; background: #f5f3ff; }
        .kpi-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 4px; }
        .kpi-val { font-size: 19px; font-weight: 800; color: #0f172a; line-height: 1.2; margin-bottom: 3px; }
        .kpi-sub { font-size: 11px; color: #475569; }

        .section { margin: 22px 0; page-break-inside: avoid; }
        .section-header { display: flex; justify-content: space-between; align-items: center; background: #f1f5f9; padding: 8px 12px; border-left: 4px solid #2563eb; border-radius: 0 4px 4px 0; margin-bottom: 10px; }
        .section-header.green { border-left-color: #16a34a; }
        .section-title { font-size: 13px; font-weight: 700; color: #0f172a; margin: 0; }
        .section-count { font-size: 11px; font-weight: 600; color: #475569; }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 11px; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: middle; }
        table.data-table th { background: #f8fafc; font-weight: 700; color: #334155; text-transform: uppercase; font-size: 10px; letter-spacing: 0.03em; }
        table.data-table tbody tr:nth-child(even) { background: #fcfcfd; }
        table.data-table tfoot td { background: #f1f5f9; font-weight: 800; color: #0f172a; border-top: 2px solid #94a3b8; }
        .right { text-align: right !important; }
        .center { text-align: center !important; }
        .fw-bold { font-weight: 700; }
        .text-success { color: #16a34a !important; }
        .text-primary { color: #2563eb !important; }
        .text-muted { color: #64748b !important; }
        .badge { display: inline-block; padding: 2px 6px; font-size: 9.5px; font-weight: 700; border-radius: 4px; text-transform: uppercase; }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-info { background: #e0f2fe; color: #0369a1; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-secondary { background: #f1f5f9; color: #475569; }
        .empty-box { padding: 14px; border: 1px dashed #cbd5e1; border-radius: 6px; text-align: center; color: #64748b; background: #f8fafc; font-size: 11.5px; }

        @media print {
            body { margin: 0; padding: 0; background: #fff; font-size: 10.5px; color: #000; }
            .report-wrap { max-width: none; width: 100%; padding: 0; box-shadow: none; border-radius: 0; }
            .actions { display: none !important; }
            .section { page-break-inside: avoid; }
            .kpi-card, table.data-table th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<?php if (empty($isPreview)): ?>
<div class="actions">
    <button class="btn-print" onclick="window.print()">Print / Save PDF</button>
</div>
<?php endif; ?>

<main class="report-wrap">
    <header class="facility-header">
        <div>
            <h1 class="facility-title"><?= htmlspecialchars((string)($product['name'] ?? 'Selected Product')) ?></h1>
            <div class="product-sub">Monthly Stock In &amp; Bill Details Report</div>
            <div class="facility-meta">
                <div>
                    <strong>Product Code:</strong> <?= htmlspecialchars((string)($product['code'] ?? '-')) ?>
                    &nbsp;·&nbsp; <strong>Category:</strong> <?= htmlspecialchars((string)($product['category_name'] ?? 'General')) ?>
                    &nbsp;·&nbsp; <strong>Variant Scope:</strong> <?= htmlspecialchars($variantScope) ?>
                </div>
                <div style="margin-top: 3px;">
                    <?php if (!empty($activeConcern['name'])): ?>
                        <span class="badge badge-info">[<?= htmlspecialchars((string)($activeConcern['code'] ?? '')) ?>] <?= htmlspecialchars((string)$activeConcern['name']) ?></span>
                    <?php elseif (!empty($prodUnit['name'])): ?>
                        <span class="badge badge-secondary"><?= htmlspecialchars((string)$prodUnit['name']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="period-box">
            <span class="period-badge">Month Period</span>
            <div class="period-dates"><?= htmlspecialchars($periodLabel) ?></div>
            <div style="font-size: 11px; color: #475569; margin-top: 2px;">
                <?= date('d M Y', strtotime($startDate)) ?> to <?= date('d M Y', strtotime($endDate)) ?>
            </div>
            <div class="period-time">Generated on <?= date('d M Y, h:i A') ?> IST</div>
        </div>
    </header>

    <div class="kpi-grid">
        <div class="kpi-card in">
            <div class="kpi-label text-success">Stock In (This Month)</div>
            <div class="kpi-val text-success">+<?= formatCleanNumber((float)($summary['stock_in_qty'] ?? 0), 0) ?> pcs</div>
            <div class="kpi-sub"><?= (int)($summary['stock_in_count'] ?? 0) ?> stock-in entries · Out: <?= formatCleanNumber((float)($summary['stock_out_qty'] ?? 0), 0) ?> pcs</div>
        </div>
        <div class="kpi-card bills">
            <div class="kpi-label text-primary">Billed Qty (This Month)</div>
            <div class="kpi-val text-primary"><?= formatCleanNumber((int)($summary['billed_qty'] ?? 0)) ?> pcs</div>
            <div class="kpi-sub">Across <?= (int)($summary['billed_count'] ?? 0) ?> bill(s)</div>
        </div>
        <div class="kpi-card rev">
            <div class="kpi-label text-success">Total Billed Amount</div>
            <div class="kpi-val text-success"><?= formatCurrency((float)($summary['billed_amount'] ?? 0)) ?></div>
            <div class="kpi-sub">Incl. tax &amp; discounts for this product</div>
        </div>
        <div class="kpi-card bal">
            <div class="kpi-label" style="color: #6d28d9;">Current On-Hand Stock</div>
            <div class="kpi-val" style="color: #6d28d9;"><?= formatCleanNumber((float)($summary['current_stock'] ?? 0), 0) ?> pcs</div>
            <div class="kpi-sub">Live available warehouse/unit balance</div>
        </div>
    </div>

    <!-- Section 1: Monthly Stock In Details -->
    <div class="section">
        <div class="section-header green">
            <h3 class="section-title">1. Monthly Stock In Movements (<?= htmlspecialchars($periodLabel) ?>)</h3>
            <span class="section-count"><?= count($stockInRows) ?> entries · +<?= formatCleanNumber((float)($summary['stock_in_qty'] ?? 0), 0) ?> pcs</span>
        </div>
        <?php if (empty($stockInRows)): ?>
            <div class="empty-box">No stock-in ledger movements recorded for this product in <?= htmlspecialchars($periodLabel) ?>.</div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Variant / SKU</th>
                        <th>Size / Color</th>
                        <th>Location</th>
                        <th>Stock-In Type</th>
                        <th class="right">Qty Added</th>
                        <th class="right">Balance After</th>
                        <th>Reference / Notes</th>
                        <th>Updated By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stockInRows as $inRow): ?>
                        <tr>
                            <td><?= !empty($inRow['created_at']) ? date('d M Y H:i', strtotime((string)$inRow['created_at'])) : '-' ?></td>
                            <td>
                                <strong><?= htmlspecialchars((string)($inRow['variant_code'] ?? '-')) ?></strong>
                                <?php if (!empty($inRow['variant_sku']) && $inRow['variant_sku'] !== ($inRow['variant_code'] ?? '')): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars((string)$inRow['variant_sku']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string)($inRow['size_name'] ?? 'STD')) ?> / <?= htmlspecialchars((string)($inRow['color_name'] ?? 'STD')) ?></td>
                            <td><?= htmlspecialchars((string)($inRow['location_name'] ?? '-')) ?></td>
                            <td><span class="badge badge-success"><?= htmlspecialchars((string)($inRow['transaction_type'] ?? 'IN')) ?></span></td>
                            <td class="right fw-bold text-success">+<?= formatCleanNumber((float)($inRow['quantity'] ?? 0), 0) ?></td>
                            <td class="right fw-bold"><?= formatCleanNumber((float)($inRow['balance_after'] ?? 0), 0) ?></td>
                            <td>
                                <?php if (!empty($inRow['reference_type'])): ?>
                                    <span class="badge badge-secondary"><?= htmlspecialchars((string)$inRow['reference_type']) ?><?= !empty($inRow['reference_id']) ? ' #' . (int)$inRow['reference_id'] : '' ?></span>
                                <?php endif; ?>
                                <?php if (!empty($inRow['notes'])): ?>
                                    <div style="font-size: 10px; color: #475569; margin-top: 2px;"><?= htmlspecialchars((string)$inRow['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string)($inRow['user_name'] ?? 'System')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="right">TOTAL STOCK IN (<?= htmlspecialchars($periodLabel) ?>)</td>
                        <td class="right text-success">+<?= formatCleanNumber((float)($summary['stock_in_qty'] ?? 0), 0) ?> pcs</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>

    <!-- Section 2: Monthly Bill Details -->
    <div class="section">
        <div class="section-header">
            <h3 class="section-title">2. Monthly Bill Details (<?= htmlspecialchars($periodLabel) ?>)</h3>
            <span class="section-count"><?= (int)($summary['billed_count'] ?? 0) ?> bill(s) · <?= (int)($summary['billed_qty'] ?? 0) ?> pcs</span>
        </div>
        <?php if (empty($billRows)): ?>
            <div class="empty-box">No POS or Direct Sales bills found for this product in <?= htmlspecialchars($periodLabel) ?>.</div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bill #</th>
                        <th>Bill Date</th>
                        <th>Type</th>
                        <th>Customer / Client</th>
                        <th>Variant / Size / Color</th>
                        <th class="center">Qty</th>
                        <th class="right">Rate (₹)</th>
                        <th class="right">Discount (₹)</th>
                        <th class="right">GST (₹)</th>
                        <th class="right">Line Total (₹)</th>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $sumTax = 0.0;
                        $sumDisc = 0.0;
                    ?>
                    <?php foreach ($billRows as $bRow): ?>
                        <?php
                            $sumTax += (float)($bRow['tax_amount'] ?? 0);
                            $sumDisc += (float)($bRow['discount_amount'] ?? 0);
                            $isDirect = !empty($bRow['is_direct_bill']);
                            $pStat = strtoupper((string)($bRow['payment_status'] ?? 'PAID'));
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string)($bRow['bill_number'] ?? '-')) ?></strong></td>
                            <td><?= !empty($bRow['bill_date']) ? date('d M Y', strtotime((string)$bRow['bill_date'])) : '-' ?></td>
                            <td>
                                <span class="badge <?= $isDirect ? 'badge-warning' : 'badge-info' ?>">
                                    <?= $isDirect ? 'Direct Bill' : 'POS Bill' ?>
                                </span>
                            </td>
                            <td>
                                <?= htmlspecialchars((string)($bRow['customer_name'] ?? 'Walk-in')) ?>
                                <?php if (!empty($bRow['customer_phone'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars((string)$bRow['customer_phone']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars((string)($bRow['variant_code'] ?? '-')) ?></strong>
                                <br><small class="text-muted"><?= htmlspecialchars((string)($bRow['size_name'] ?? 'STD')) ?> / <?= htmlspecialchars((string)($bRow['color_name'] ?? 'STD')) ?></small>
                            </td>
                            <td class="center fw-bold">
                                <?= (int)($bRow['quantity'] ?? 0) ?>
                                <?php if (!empty($bRow['is_complementary'])): ?>
                                    <br><span class="badge badge-success" style="font-size: 8.5px;">FREE</span>
                                <?php endif; ?>
                            </td>
                            <td class="right"><?= formatCurrency((float)($bRow['unit_price'] ?? 0)) ?></td>
                            <td class="right"><?= formatCurrency((float)($bRow['discount_amount'] ?? 0)) ?></td>
                            <td class="right"><?= formatCurrency((float)($bRow['tax_amount'] ?? 0)) ?></td>
                            <td class="right fw-bold text-primary"><?= formatCurrency((float)($bRow['total_amount'] ?? 0)) ?></td>
                            <td>
                                <?= htmlspecialchars((string)($bRow['payment_method'] ?? '-')) ?>
                                <br><span class="badge <?= $pStat === 'PAID' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($pStat) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="right">TOTAL BILLED (<?= htmlspecialchars($periodLabel) ?>)</td>
                        <td class="center"><?= (int)($summary['billed_qty'] ?? 0) ?> pcs</td>
                        <td></td>
                        <td class="right"><?= formatCurrency($sumDisc) ?></td>
                        <td class="right"><?= formatCurrency($sumTax) ?></td>
                        <td class="right text-primary"><?= formatCurrency((float)($summary['billed_amount'] ?? 0)) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>

    <footer style="text-align: center; border-top: 1px solid #cbd5e1; padding-top: 14px; margin-top: 24px; font-size: 10.5px; color: #64748b;">
        <?= htmlspecialchars((string)($product['name'] ?? 'Product')) ?> · <?= htmlspecialchars($periodLabel) ?> Stock-In &amp; Billing Export · Generated on <?= date('d M Y, h:i A') ?> IST
    </footer>
</main>
</body>
</html>
