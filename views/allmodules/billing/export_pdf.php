<?php
/**
 * Dynamic Production Billing Printable / PDF & Iframe Preview View
 */
$meta   = $report['meta'] ?? [];
$bills  = $report['bills'] ?? [];
$totals = $report['totals'] ?? [];

$companyName = trim((string)($company['company_name'] ?? $company['name'] ?? 'GRM Inventory Management'));
$esc = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$cur = static fn(float $v): string => '₹' . formatCleanNumber($v, 2, '.', ',');
$dte = static fn(?string $v): string => !empty($v) ? date('d M Y', strtotime($v)) : '—';

$excelQuery = $_GET;
$excelQuery['format'] = 'excel';
unset($excelQuery['preview']);
$excelUrl = url('allmodules/billing/export') . '?' . http_build_query($excelQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $esc($meta['tab_label'] ?? 'Billing Report') ?> — PDF Export</title>
<style>
    @page { size: A4 landscape; margin: 10mm; }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; font-size: 11px; color: #1e293b; background: #f1f5f9; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .toolbar { position: sticky; top: 0; z-index: 100; background: #0f172a; color: #f8fafc; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .tbtn { border: none; border-radius: 6px; padding: 7px 14px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .tbtn-pdf { background: #dc2626; color: #fff; }
    .tbtn-xls { background: #16a34a; color: #fff; }
    .tbtn-close { background: #475569; color: #fff; }
    .sheet { max-width: 1180px; margin: 14px auto 24px; background: #fff; padding: 18px 20px; border-radius: 8px; box-shadow: 0 2px 12px rgba(15,23,42,.08); }
    .hdr { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #6b1d2f; padding-bottom: 10px; margin-bottom: 14px; }
    .hdr h1 { margin: 0 0 2px; font-size: 18px; color: #6b1d2f; }
    .meta { text-align: right; font-size: 10.5px; color: #334155; }
    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }
    .kpi { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; background: #f8fafc; }
    .kpi-lbl { font-size: 9.5px; text-transform: uppercase; color: #475569; font-weight: 700; }
    .kpi-val { font-size: 15px; font-weight: 800; color: #0f172a; margin-top: 2px; }
    .sec-title { background: #1e293b; color: #fff; padding: 6px 10px; font-size: 11px; font-weight: 700; border-radius: 4px 4px 0 0; margin-top: 12px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 7px; font-size: 10px; text-align: left; }
    thead th { background: #e2e8f0; color: #0f172a; font-size: 9.5px; text-transform: uppercase; font-weight: 700; }
    .r { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .c { text-align: center; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    .pos { color: #0f766e; font-weight: 700; }
    .neg { color: #b91c1c; font-weight: 700; }
    .tot-row td { background: #f1f5f9; font-weight: 700; border-top: 2px solid #64748b; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .sheet { margin: 0; padding: 0; box-shadow: none; max-width: 100%; border-radius: 0; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    }
</style>
</head>
<body>

<?php if (empty($isPreview)): ?>
<div class="toolbar">
    <div style="font-weight:700; font-size:13px;"><?= $esc($meta['tab_label'] ?? 'Production Billing Report') ?> — PDF Export</div>
    <div style="display:flex; gap:8px;">
        <button type="button" class="tbtn tbtn-pdf" onclick="window.print()">Download / Save PDF</button>
        <a href="<?= $esc($excelUrl) ?>" class="tbtn tbtn-xls">Download Excel (.xls)</a>
        <button type="button" class="tbtn tbtn-close" onclick="window.close()">Close</button>
    </div>
</div>
<?php endif; ?>

<div class="sheet">
    <div class="hdr">
        <div>
            <h1><?= $esc($companyName) ?></h1>
            <div style="font-weight:700; color:#334155;"><?= $esc(strtoupper((string)($meta['tab_label'] ?? 'PRODUCTION BILLING REPORT'))) ?></div>
        </div>
        <div class="meta">
            <div><strong>Period:</strong> <?= ($meta['start_date'] || $meta['end_date']) ? $esc(($meta['start_date'] ?: 'Start') . ' to ' . ($meta['end_date'] ?: 'Today')) : 'All Dates' ?></div>
            <div><strong>Concern:</strong> <?= $esc($meta['concern_name'] ?? 'All Concerns') ?> | <strong>Status:</strong> <?= $esc($meta['payment_status'] ?: 'All') ?></div>
            <div><strong>Generated:</strong> <?= $esc($meta['generated_at'] ?? '') ?> by <?= $esc($meta['generated_by'] ?? 'User') ?></div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi">
            <div class="kpi-lbl">Total Invoices</div>
            <div class="kpi-val"><?= (int)($totals['bill_count'] ?? 0) ?></div>
            <div style="font-size:9.5px; color:#64748b;">Total Qty: <?= (int)($totals['total_qty'] ?? 0) ?> pcs</div>
        </div>
        <div class="kpi">
            <div class="kpi-lbl">Total Billed Amount</div>
            <div class="kpi-val"><?= $cur((float)($totals['total_amount'] ?? 0)) ?></div>
            <div style="font-size:9.5px; color:#64748b;">Taxable: <?= $cur((float)($totals['subtotal'] ?? 0)) ?> | GST: <?= $cur((float)($totals['tax_amount'] ?? 0)) ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-lbl">Total Collected</div>
            <div class="kpi-val pos"><?= $cur((float)($totals['paid_amount'] ?? 0)) ?></div>
            <div style="font-size:9.5px; color:#64748b;">Cash: <?= $cur((float)($totals['cash_paid'] ?? 0)) ?> | Digital: <?= $cur((float)($totals['digital_paid'] ?? 0)) ?></div>
        </div>
        <div class="kpi">
            <div class="kpi-lbl">Pending Balance</div>
            <div class="kpi-val <?= ((float)($totals['remaining'] ?? 0)) > 0 ? 'neg' : '' ?>"><?= $cur((float)($totals['remaining'] ?? 0)) ?></div>
            <div style="font-size:9.5px; color:#64748b;"><?= !empty($meta['search']) ? 'Filter: ' . $esc($meta['search']) : 'All matching bills' ?></div>
        </div>
    </div>

    <?php if (!empty($meta['include_summary']) && !empty($totals['by_method'])): ?>
    <div class="sec-title">1. SUMMARY BY PAYMENT MODE</div>
    <table>
        <thead>
            <tr>
                <th>Payment Mode</th>
                <th class="r">Bills</th>
                <th class="r">Gross Total</th>
                <th class="r">Collected</th>
                <th class="r">Cash</th>
                <th class="r">Digital / UPI</th>
                <th class="r">Pending</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($totals['by_method'] as $pm => $row): ?>
                <tr>
                    <td><strong><?= $esc($pm) ?></strong></td>
                    <td class="r"><?= (int)$row['count'] ?></td>
                    <td class="r"><?= $cur((float)$row['total']) ?></td>
                    <td class="r pos"><?= $cur((float)$row['paid']) ?></td>
                    <td class="r"><?= $cur((float)$row['cash']) ?></td>
                    <td class="r"><?= $cur((float)$row['digital']) ?></td>
                    <td class="r"><?= $cur((float)$row['pending']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($meta['include_bills'])): ?>
    <div class="sec-title">2. ITEMIZED INVOICES &amp; BILLS REGISTER (<?= count($bills) ?>)</div>
    <table>
        <thead>
            <tr>
                <th>Bill No.</th>
                <th>Date &amp; Time</th>
                <th>Type</th>
                <th>Buyer / Customer</th>
                <th class="r">Qty</th>
                <th>Mode</th>
                <th class="c">Status</th>
                <th class="r">Taxable</th>
                <th class="r">Tax</th>
                <th class="r">Discount</th>
                <th>Coupon</th>
                <th class="r">Cash</th>
                <th class="r">Digital</th>
                <th class="r">Total Bill</th>
                <th class="r">Collected</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($bills)): ?>
                <tr><td colspan="15" class="c">No bills match the selected filters.</td></tr>
            <?php else: foreach ($bills as $b):
                $isCust = ($b['buyer_type'] ?? 'CUSTOMER') === 'CUSTOMER';
                $party = $isCust ? ($b['customer_name'] ?: 'Walk-in') : ($b['company_name'] ?: 'Company');
                $cat = !empty($b['is_direct_bill']) ? 'Direct' : (!empty($b['is_exchange_bill']) ? 'Exchange' : ($isCust ? 'Customer' : 'Company'));
                $timePart = !empty($b['created_at']) ? date('h:i A', strtotime($b['created_at'])) : '';
            ?>
                <tr>
                    <td class="mono"><strong><?= $esc($b['bill_number']) ?></strong></td>
                    <td><?= $esc($dte($b['bill_date'] ?? null) . ($timePart !== '' ? ', ' . $timePart : '')) ?></td>
                    <td><?= $esc($cat) ?></td>
                    <td><?= $esc($party) ?></td>
                    <td class="r"><?= (int)($b['total_qty'] ?? 0) ?></td>
                    <td><?= $esc($b['payment_method'] ?? 'CASH') ?></td>
                    <td class="c"><?= $esc($b['payment_status'] ?? 'PAID') ?></td>
                    <td class="r"><?= $cur((float)($b['subtotal'] ?? 0)) ?></td>
                    <td class="r"><?= $cur((float)($b['tax_amount'] ?? 0)) ?></td>
                    <?php
                    $bDisc = (float)($b['discount_amount'] ?? 0);
                    $bCouponCode = trim((string)($b['applied_coupon_code'] ?? ''));
                    $bCouponDisc = (float)($b['coupon_discount_amount'] ?? 0);
                    ?>
                    <td class="r"><?= $bDisc > 0 ? '-' . $cur($bDisc) : '—' ?></td>
                    <td><?= $bCouponCode !== '' || $bCouponDisc > 0 ? $esc($bCouponCode !== '' ? $bCouponCode : 'COUPON') . ($bCouponDisc > 0 ? ' (-' . $cur($bCouponDisc) . ')' : '') : '—' ?></td>
                    <td class="r"><?= $cur((float)($b['computed_cash'] ?? 0)) ?></td>
                    <td class="r"><?= $cur((float)($b['computed_digital'] ?? 0)) ?></td>
                    <td class="r"><strong><?= $cur((float)($b['total_amount'] ?? 0)) ?></strong></td>
                    <td class="r pos"><?= $cur((float)($b['paid_amount'] ?? 0)) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            <?php if (!empty($meta['include_totals']) && !empty($bills)): ?>
                <tr class="tot-row">
                    <td colspan="4">TOTALS (<?= (int)($totals['bill_count'] ?? 0) ?> Invoices)</td>
                    <td class="r"><?= (int)($totals['total_qty'] ?? 0) ?></td>
                    <td colspan="2">Due: <?= $cur((float)($totals['remaining'] ?? 0)) ?></td>
                    <td class="r"><?= $cur((float)($totals['subtotal'] ?? 0)) ?></td>
                    <td class="r"><?= $cur((float)($totals['tax_amount'] ?? 0)) ?></td>
                    <td class="r">—</td>
                    <td>—</td>
                    <td class="r"><?= $cur((float)($totals['cash_paid'] ?? 0)) ?></td>
                    <td class="r"><?= $cur((float)($totals['digital_paid'] ?? 0)) ?></td>
                    <td class="r"><?= $cur((float)($totals['total_amount'] ?? 0)) ?></td>
                    <td class="r pos"><?= $cur((float)($totals['paid_amount'] ?? 0)) ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php if (!empty($autoPrint)): ?>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 250));</script>
<?php endif; ?>
</body>
</html>
