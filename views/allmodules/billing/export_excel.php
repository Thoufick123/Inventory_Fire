<?php
/**
 * Dynamic Production Billing Excel (.xls) Export View
 */
$meta   = $report['meta'] ?? [];
$bills  = $report['bills'] ?? [];
$totals = $report['totals'] ?? [];

$companyName = trim((string)($company['company_name'] ?? $company['name'] ?? 'GRM Inventory Management'));
$esc = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$num = static fn(float $v): string => formatCleanNumber($v, 2, '.', ',');
$dte = static fn(?string $v): string => !empty($v) ? date('d M Y', strtotime($v)) : '—';
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="UTF-8">
<!--[if gte mso 9]><xml>
<x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
<x:Name>Billing Report</x:Name>
<x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook>
</xml><![endif]-->
<style>
    body, table { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #1e293b; }
    table { border-collapse: collapse; margin-bottom: 14px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: middle; }
    .banner-title { background: #6b1d2f; color: #ffffff; font-size: 14pt; font-weight: bold; padding: 10px; }
    .banner-sub { background: #f8fafc; color: #334155; font-size: 10pt; font-weight: bold; }
    .sec-hdr { background: #1e293b; color: #ffffff; font-size: 11pt; font-weight: bold; padding: 7px 8px; }
    .tbl-hdr th { background: #e2e8f0; color: #0f172a; font-weight: bold; font-size: 10pt; text-align: left; }
    .tbl-hdr th.r { text-align: right; }
    .tbl-hdr th.c { text-align: center; }
    .r { text-align: right; mso-number-format:"\#\,\#\#0\.00"; }
    .ri { text-align: right; mso-number-format:"\#\,\#\#0"; }
    .c { text-align: center; }
    .txt { mso-number-format:"\@"; }
    .tot-row td { background: #f1f5f9; font-weight: bold; border-top: 2px solid #64748b; }
    .pos { color: #0f766e; font-weight: bold; }
    .neg { color: #b91c1c; font-weight: bold; }
</style>
</head>
<body>

<table style="width:100%;">
    <tr>
        <td colspan="14" class="banner-title"><?= $esc($companyName) ?> — <?= $esc($meta['tab_label'] ?? 'Production Billing Report') ?></td>
    </tr>
    <tr>
        <td colspan="4" class="banner-sub">Period: <?= ($meta['start_date'] || $meta['end_date']) ? $esc(($meta['start_date'] ?: 'Start') . ' to ' . ($meta['end_date'] ?: 'Today')) : 'All Dates' ?></td>
        <td colspan="4" class="banner-sub">Concern: <?= $esc($meta['concern_name'] ?? 'All Concerns') ?></td>
        <td colspan="3" class="banner-sub">Status: <?= $esc($meta['payment_status'] ?: 'All Statuses') ?><?= !empty($meta['search']) ? ' | Filter: ' . $esc($meta['search']) : '' ?></td>
        <td colspan="3" class="banner-sub">Generated: <?= $esc($meta['generated_at'] ?? '') ?></td>
    </tr>
</table>

<?php if (!empty($meta['include_summary']) && !empty($totals['by_method'])): ?>
<table>
    <tr><td colspan="7" class="sec-hdr">1. BILLING SUMMARY &amp; PAYMENT MODE BREAKDOWN</td></tr>
    <tr class="tbl-hdr">
        <th>Payment Method</th>
        <th class="c">Invoices</th>
        <th class="r">Gross Billed (INR)</th>
        <th class="r">Collected (INR)</th>
        <th class="r">Cash Paid (INR)</th>
        <th class="r">Digital / UPI (INR)</th>
        <th class="r">Pending (INR)</th>
    </tr>
    <?php foreach ($totals['by_method'] as $pm => $row): ?>
        <tr>
            <td><strong><?= $esc($pm) ?></strong></td>
            <td class="ri"><?= (int)$row['count'] ?></td>
            <td class="r"><?= $num((float)$row['total']) ?></td>
            <td class="r pos"><?= $num((float)$row['paid']) ?></td>
            <td class="r"><?= $num((float)$row['cash']) ?></td>
            <td class="r"><?= $num((float)$row['digital']) ?></td>
            <td class="r"><?= $num((float)$row['pending']) ?></td>
        </tr>
    <?php endforeach; ?>
    <tr class="tot-row">
        <td>TOTAL</td>
        <td class="ri"><?= (int)($totals['bill_count'] ?? 0) ?></td>
        <td class="r"><?= $num((float)($totals['total_amount'] ?? 0)) ?></td>
        <td class="r pos"><?= $num((float)($totals['paid_amount'] ?? 0)) ?></td>
        <td class="r"><?= $num((float)($totals['cash_paid'] ?? 0)) ?></td>
        <td class="r"><?= $num((float)($totals['digital_paid'] ?? 0)) ?></td>
        <td class="r neg"><?= $num((float)($totals['remaining'] ?? 0)) ?></td>
    </tr>
</table>
<?php endif; ?>

<?php if (!empty($meta['include_bills'])): ?>
<table>
    <tr><td colspan="16" class="sec-hdr">2. ITEMIZED INVOICES &amp; BILLS (<?= count($bills) ?> RECORDS)</td></tr>
    <tr class="tbl-hdr">
        <th>Bill No.</th>
        <th>Date &amp; Time</th>
        <th>Category</th>
        <th>Buyer / Customer</th>
        <th>Phone</th>
        <th class="c">Qty</th>
        <th>Payment Mode</th>
        <th class="c">Status</th>
        <th class="r">Taxable (INR)</th>
        <th class="r">Tax (INR)</th>
        <th class="r">Discount (INR)</th>
        <th>Coupon Applied</th>
        <th class="r">Cash (INR)</th>
        <th class="r">Digital (INR)</th>
        <th class="r">Total Bill (INR)</th>
        <th class="r">Collected (INR)</th>
    </tr>
    <?php if (empty($bills)): ?>
        <tr><td colspan="16" class="c">No bills match the selected filters.</td></tr>
    <?php else: foreach ($bills as $b):
        $isCust = ($b['buyer_type'] ?? 'CUSTOMER') === 'CUSTOMER';
        $party = $isCust ? ($b['customer_name'] ?: 'Walk-in Customer') : ($b['company_name'] ?: 'Company');
        $phone = $isCust ? ($b['customer_phone'] ?: '—') : ($b['company_phone'] ?: '—');
        $cat = !empty($b['is_direct_bill']) ? 'Direct Bill' : (!empty($b['is_exchange_bill']) ? 'Exchange Bill' : ($isCust ? 'Customer' : 'Company'));
        $timePart = !empty($b['created_at']) ? date('h:i A', strtotime($b['created_at'])) : '';
    ?>
        <tr>
            <td class="txt"><?= $esc($b['bill_number']) ?></td>
            <td class="txt"><?= $esc($dte($b['bill_date'] ?? null) . ($timePart !== '' ? ', ' . $timePart : '')) ?></td>
            <td><?= $esc($cat) ?></td>
            <td><?= $esc($party) ?></td>
            <td class="txt"><?= $esc($phone) ?></td>
            <td class="ri"><?= (int)($b['total_qty'] ?? 0) ?></td>
            <td><?= $esc($b['payment_method'] ?? 'CASH') ?></td>
            <td class="c"><?= $esc($b['payment_status'] ?? 'PAID') ?></td>
            <td class="r"><?= $num((float)($b['subtotal'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($b['tax_amount'] ?? 0)) ?></td>
            <?php
            $bDisc = (float)($b['discount_amount'] ?? 0);
            $bCouponCode = trim((string)($b['applied_coupon_code'] ?? ''));
            $bCouponDisc = (float)($b['coupon_discount_amount'] ?? 0);
            ?>
            <td class="r"><?= $num($bDisc) ?></td>
            <td><?= $bCouponCode !== '' || $bCouponDisc > 0 ? $esc($bCouponCode !== '' ? $bCouponCode : 'COUPON') . ($bCouponDisc > 0 ? ' (-' . $num($bCouponDisc) . ')' : '') : '—' ?></td>
            <td class="r"><?= $num((float)($b['computed_cash'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($b['computed_digital'] ?? 0)) ?></td>
            <td class="r"><strong><?= $num((float)($b['total_amount'] ?? 0)) ?></strong></td>
            <td class="r pos"><?= $num((float)($b['paid_amount'] ?? 0)) ?></td>
        </tr>
    <?php endforeach; endif; ?>
    <?php if (!empty($meta['include_totals']) && !empty($bills)): ?>
        <tr class="tot-row">
            <td colspan="5">GRAND TOTALS (<?= (int)($totals['bill_count'] ?? 0) ?> Invoices)</td>
            <td class="ri"><?= (int)($totals['total_qty'] ?? 0) ?></td>
            <td colspan="2">Pending Due: INR <?= $num((float)($totals['remaining'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($totals['subtotal'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($totals['tax_amount'] ?? 0)) ?></td>
            <td class="r">—</td>
            <td>—</td>
            <td class="r"><?= $num((float)($totals['cash_paid'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($totals['digital_paid'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($totals['total_amount'] ?? 0)) ?></td>
            <td class="r pos"><?= $num((float)($totals['paid_amount'] ?? 0)) ?></td>
        </tr>
    <?php endif; ?>
</table>
<?php endif; ?>

</body>
</html>
