<?php
/**
 * Dynamic Cash Management Excel (.xls) Export Template
 * Renders styled spreadsheet tables matching Cash Management Dynamic Export:
 * 1. Petty Cash Opening & Shift Registers
 * 2. Purchase & Transaction Counts (with Purchase & Payment Mode breakdowns)
 * 3. Separate Expense Details (Petty Cash Expenses + Production Operating Expenses)
 * 4. Direct Payments & Direct Bills
 * 5. Bank Deposits & Cash Flow Ledger
 * 6. Final Tally & Reconciliation Report (Always Last)
 */
$meta      = $report['meta'] ?? [];
$sec       = $meta['sections'] ?? [];
$tally     = $report['tally'] ?? [];
$shifts    = $report['shifts'] ?? [];
$topups    = $report['float_topups'] ?? [];
$counts    = $report['count_rows'] ?? [];
$purchases = $report['purchase_rows'] ?? [];
$billByPm  = $report['billing_summary']['by_payment_method'] ?? [];
$pettyExps = $report['petty_expenses'] ?? [];
$pettyManualExps = $report['petty_manual_expenses'] ?? $pettyExps;
$prodExps  = $report['production_expenses'] ?? [];
$prodTot   = $report['prod_expense_totals'] ?? [];
$dirBills  = $report['direct_bills'] ?? [];
$dirOps    = $report['direct_operating_payments'] ?? [];
$bankDeps  = $report['bank_deposits'] ?? [];
$ledger    = $report['ledger'] ?? [];
$ledgerTot = $report['ledger_totals'] ?? [];

$companyName = trim((string)($company['company_name'] ?? $company['name'] ?? 'GRM Inventory Management'));
$esc = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$num = static fn(float $v): string => number_format($v, 2, '.', ',');
$dt  = static fn(?string $v): string => !empty($v) ? date('d M Y, h:i A', strtotime($v)) : '—';
$dte = static fn(?string $v): string => !empty($v) ? date('d M Y', strtotime($v)) : '—';
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="UTF-8">
<!--[if gte mso 9]><xml>
<x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>
<x:Name>Cash Management Report</x:Name>
<x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook>
</xml><![endif]-->
<style>
    body, table { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #1e293b; }
    table { border-collapse: collapse; margin-bottom: 14px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: middle; }
    .banner-title { background: #6b1d2f; color: #ffffff; font-size: 15pt; font-weight: bold; text-align: left; padding: 10px; }
    .banner-sub { background: #f8fafc; color: #334155; font-size: 10pt; font-weight: bold; }
    .sec-hdr { background: #1e293b; color: #ffffff; font-size: 11.5pt; font-weight: bold; text-align: left; padding: 7px 8px; }
    .sub-hdr { background: #475569; color: #ffffff; font-size: 10.5pt; font-weight: bold; text-align: left; }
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
    .tally-hdr { background: #0f172a; color: #ffffff; font-size: 12pt; font-weight: bold; }
    .tally-highlight td { background: #fef3c7; font-weight: bold; font-size: 11.5pt; border: 1.5px solid #d97706; }
    .tally-net td { background: #dcfce7; font-weight: bold; font-size: 11.5pt; color: #14532d; border: 1.5px solid #16a34a; }
    .spacer td { border: none; height: 10px; background: #ffffff; }
</style>
</head>
<body>

<table style="width:100%;">
    <tr>
        <td colspan="11" class="banner-title"><?= $esc($companyName) ?> — Cash Management &amp; Financial Tally Report</td>
    </tr>
    <tr>
        <td colspan="3" class="banner-sub">Period: <?= $esc($dte($meta['start_date'] ?? '')) ?> to <?= $esc($dte($meta['end_date'] ?? '')) ?></td>
        <td colspan="3" class="banner-sub">Concern: <?= $esc($meta['concern_name'] ?? 'All Concerns') ?></td>
        <td colspan="2" class="banner-sub">Shift: <?= $esc($meta['shift_code'] ?? 'All Shifts') ?></td>
        <td colspan="3" class="banner-sub">Generated: <?= $esc($meta['generated_at'] ?? '') ?> (<?= $esc($meta['generated_by'] ?? 'User') ?>)</td>
    </tr>
</table>

<?php if (!empty($sec['petty_open'])): ?>
<table>
    <tr><td colspan="11" class="sec-hdr">1. PETTY CASH OPENING &amp; REGISTER SHIFTS</td></tr>
    <tr class="tbl-hdr">
        <th>Shift Code</th>
        <th class="c">Status</th>
        <th>Cashier</th>
        <th>Opened At</th>
        <th>Closed At</th>
        <th class="r">Petty Cash Open (INR)</th>
        <th class="r">Expected Till (INR)</th>
        <th class="r">Actual Counted (INR)</th>
        <th class="r">Variance (INR)</th>
        <th>Opening Denominations</th>
        <th>Closing Notes / Concern</th>
    </tr>
    <?php if (empty($shifts)): ?>
        <tr><td colspan="11" class="c">No register shifts found in selected period/filter.</td></tr>
    <?php else:
        $sumOpen = 0.0; $sumExp = 0.0; $sumAct = 0.0;
        foreach ($shifts as $sh):
            $op = (float)($sh['opening_float'] ?? 0);
            $ex = (float)($sh['expected_cash'] ?? 0);
            $ac = $sh['actual_cash'] !== null ? (float)$sh['actual_cash'] : null;
            $vr = $sh['variance'] !== null ? (float)$sh['variance'] : null;
            $sumOpen += $op; $sumExp += $ex; if ($ac !== null) $sumAct += $ac;
    ?>
        <tr>
            <td class="txt"><?= $esc($sh['shift_code']) ?></td>
            <td class="c"><?= $esc($sh['status']) ?></td>
            <td><?= $esc($sh['cashier_name'] ?? '—') ?></td>
            <td class="txt"><?= $esc($dt($sh['opened_at'] ?? null)) ?></td>
            <td class="txt"><?= $esc($dt($sh['closed_at'] ?? null)) ?></td>
            <td class="r"><?= $num($op) ?></td>
            <td class="r"><?= $num($ex) ?></td>
            <td class="<?= $ac !== null ? 'r' : 'c' ?>"><?= $ac !== null ? $num($ac) : 'In Progress' ?></td>
            <td class="<?= $vr !== null ? 'r' : 'c' ?>"><?= $vr !== null ? $num($vr) : '—' ?></td>
            <td class="txt"><?= $esc($sh['open_denom_text'] ?? '—') ?></td>
            <td><?= $esc(trim(($sh['closing_notes'] ?: '') . ' [' . ($sh['concern_code'] ?? 'MAIN') . ']')) ?></td>
        </tr>
    <?php endforeach; ?>
        <tr class="tot-row">
            <td colspan="5">Total Shifts (<?= count($shifts) ?>) — Opening Float Sum</td>
            <td class="r"><?= $num($sumOpen) ?></td>
            <td class="r"><?= $num($sumExp) ?></td>
            <td class="r"><?= $num($sumAct) ?></td>
            <td colspan="3">Top-Ups Added: <?= $esc((string)count($topups)) ?> (INR <?= $num((float)($ledgerTot['float_topup_amount'] ?? 0)) ?>) | Total Petty Cash Available: INR <?= $num($sumOpen + (float)($ledgerTot['float_topup_amount'] ?? 0)) ?></td>
        </tr>
    <?php endif; ?>
</table>

<?php if (!empty($topups)): ?>
<table>
    <tr><td colspan="7" class="sub-hdr">1B. Petty Cash Float Top-Ups Detail</td></tr>
    <tr class="tbl-hdr">
        <th>TX #</th>
        <th>Date &amp; Time</th>
        <th>Shift #</th>
        <th>Source / Injected By</th>
        <th>Reason / Notes</th>
        <th class="r">Top-Up Amount (INR)</th>
        <th>Concern</th>
    </tr>
    <?php $topSum = 0.0; foreach ($topups as $tp): $a = (float)($tp['amount'] ?? 0); $topSum += $a; ?>
        <tr>
            <td class="txt"><?= $esc($tp['tx_number']) ?></td>
            <td class="txt"><?= $esc($dt($tp['created_at'] ?? null)) ?></td>
            <td class="txt"><?= $esc($tp['shift_code'] ?? '—') ?></td>
            <td><?= $esc($tp['source_or_recipient'] ?? 'Owner / Bank') ?></td>
            <td><?= $esc($tp['reason'] ?? 'Float Top-Up') ?></td>
            <td class="r pos"><?= $num($a) ?></td>
            <td><?= $esc($tp['concern_code'] ?? '—') ?></td>
        </tr>
    <?php endforeach; ?>
    <tr class="tot-row">
        <td colspan="5">Total Petty Cash Top-Ups (<?= count($topups) ?>)</td>
        <td class="r pos"><?= $num($topSum) ?></td>
        <td></td>
    </tr>
</table>
<?php endif; ?>
<?php endif; ?>

<?php if (!empty($sec['purchase_counts'])): ?>
<table>
    <tr><td colspan="5" class="sec-hdr">2. EACH &amp; EVERY PURCHASE &amp; TRANSACTION COUNT SUMMARY</td></tr>
    <tr class="tbl-hdr">
        <th>Module / Category</th>
        <th>Transaction / Count Metric</th>
        <th class="c">Count</th>
        <th class="r">Total Value (INR)</th>
        <th>Breakdown / Notes</th>
    </tr>
    <?php foreach ($counts as $cr): ?>
        <tr>
            <td><?= $esc($cr['category']) ?></td>
            <td><strong><?= $esc($cr['metric']) ?></strong></td>
            <td class="ri"><?= (int)$cr['count'] ?></td>
            <td class="r"><?= $num((float)$cr['amount']) ?></td>
            <td><?= $esc($cr['note']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<?php if (!empty($billByPm)): ?>
<table>
    <tr><td colspan="7" class="sub-hdr">2B. Sales &amp; Direct Bills Count by Payment Mode</td></tr>
    <tr class="tbl-hdr">
        <th>Payment Mode</th>
        <th class="c">Bill Count</th>
        <th class="r">Gross Billed (INR)</th>
        <th class="r">Total Paid (INR)</th>
        <th class="r">Cash Portion (INR)</th>
        <th class="r">Digital / UPI Portion (INR)</th>
        <th class="r">Balance Pending (INR)</th>
    </tr>
    <?php foreach ($billByPm as $pm => $row): ?>
        <tr>
            <td><strong><?= $esc($pm) ?></strong></td>
            <td class="ri"><?= (int)$row['count'] ?></td>
            <td class="r"><?= $num((float)$row['total']) ?></td>
            <td class="r"><?= $num((float)$row['paid']) ?></td>
            <td class="r"><?= $num((float)$row['cash']) ?></td>
            <td class="r"><?= $num((float)$row['digital']) ?></td>
            <td class="r"><?= $num((float)$row['pending']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<?php if (!empty($purchases)): ?>
<table>
    <tr><td colspan="9" class="sub-hdr">2C. Itemized Purchases Register (<?= count($purchases) ?> Purchases)</td></tr>
    <tr class="tbl-hdr">
        <th>Purchase / PO #</th>
        <th>Purchase Type</th>
        <th>Date</th>
        <th>Supplier</th>
        <th>Invoice #</th>
        <th>GRN #</th>
        <th class="c">Inward Status</th>
        <th class="r">Total Qty</th>
        <th class="r">Purchase Amount (INR)</th>
    </tr>
    <?php $purSum = 0.0; foreach ($purchases as $pur): $pa = (float)($pur['total_amount'] ?? 0); $purSum += $pa; ?>
        <tr>
            <td class="txt"><?= $esc($pur['purchase_number']) ?></td>
            <td><?= $esc($pur['purchase_type'] ?? 'FABRIC_ROLL') ?></td>
            <td class="txt"><?= $esc($dte($pur['purchase_date'] ?? null)) ?></td>
            <td><?= $esc($pur['supplier_name'] ?? 'Direct Supplier') ?></td>
            <td class="txt"><?= $esc($pur['invoice_number'] ?: '—') ?></td>
            <td class="txt"><?= $esc($pur['grn_number'] ?: '—') ?></td>
            <td class="c"><?= !empty($pur['is_inwarded']) ? 'INWARDED' : 'PENDING' ?></td>
            <td class="ri"><?= (int)($pur['total_qty'] ?? 0) ?></td>
            <td class="r"><?= $num($pa) ?></td>
        </tr>
    <?php endforeach; ?>
    <tr class="tot-row">
        <td colspan="8">Total Purchases (<?= count($purchases) ?>)</td>
        <td class="r"><?= $num($purSum) ?></td>
    </tr>
</table>
<?php endif; ?>
<?php endif; ?>

<?php if (!empty($sec['expenses'])): ?>
<table>
    <tr><td colspan="9" class="sec-hdr">3A. SEPARATE EXPENSE DETAILS — PETTY CASH DRAWER EXPENSES</td></tr>
    <tr class="tbl-hdr">
        <th>TX #</th>
        <th>Date &amp; Time</th>
        <th>Shift #</th>
        <th>Recipient / Category</th>
        <th>Voucher / Ref #</th>
        <th>Mode</th>
        <th>Description / Reason</th>
        <th class="r">Amount (INR)</th>
        <th>Handled By (Concern)</th>
    </tr>
    <?php if (empty($pettyExps)): ?>
        <tr><td colspan="9" class="c">No petty cash expenses recorded in selected period.</td></tr>
    <?php else:
        $pettySum = 0.0;
        foreach ($pettyExps as $ex):
            $ea = (float)($ex['amount'] ?? 0); $pettySum += $ea;
    ?>
        <tr>
            <td class="txt"><?= $esc($ex['tx_number']) ?></td>
            <td class="txt"><?= $esc($dt($ex['created_at'] ?? null)) ?></td>
            <td class="txt"><?= $esc($ex['shift_code'] ?? '—') ?></td>
            <td><?= $esc($ex['source_or_recipient'] ?: 'Petty Expense') ?></td>
            <td class="txt"><?= $esc($ex['reference_number'] ?: '—') ?></td>
            <td><?= $esc($ex['payment_mode'] ?? 'CASH') ?></td>
            <td><?= $esc($ex['reason'] ?: '—') ?></td>
            <td class="r neg"><?= $num($ea) ?></td>
            <td><?= $esc(($ex['user_name'] ?? 'System') . ' [' . ($ex['concern_code'] ?? 'MAIN') . ']') ?></td>
        </tr>
    <?php endforeach; ?>
        <tr class="tot-row">
            <td colspan="7">Total Petty Cash Expenses (<?= count($pettyExps) ?> Entries)</td>
            <td class="r neg"><?= $num($pettySum) ?></td>
            <td></td>
        </tr>
    <?php endif; ?>
</table>

<table>
    <tr><td colspan="12" class="sec-hdr">3B. SEPARATE EXPENSE DETAILS — PRODUCTION &amp; OPERATING EXPENSES</td></tr>
    <tr class="tbl-hdr">
        <th>Expense #</th>
        <th>Date</th>
        <th>Category</th>
        <th>Item / Expense Title</th>
        <th>Vendor / Company</th>
        <th>Invoice #</th>
        <th>Pay Mode &amp; Ref</th>
        <th class="c">Status</th>
        <th class="r">Total Cost (INR)</th>
        <th class="r">Paid Amount (INR)</th>
        <th class="r">Pending (INR)</th>
        <th>Notes / Unit</th>
    </tr>
    <?php if (empty($prodExps)): ?>
        <tr><td colspan="12" class="c">No production / operating expenses found in selected period.</td></tr>
    <?php else:
        foreach ($prodExps as $pe):
            $vendor = trim(($pe['vendor_company'] ?: $pe['vendor_name'] ?: '—'));
            $payInfo = trim(($pe['payment_method'] ?? 'CASH') . (!empty($pe['payment_reference']) ? ' / ' . $pe['payment_reference'] : ''));
    ?>
        <tr>
            <td class="txt"><?= $esc($pe['expense_number']) ?></td>
            <td class="txt"><?= $esc(!empty($pe['created_at']) ? $dt($pe['created_at']) : $dte($pe['expense_date'] ?? null)) ?></td>
            <td><?= $esc($pe['category'] ?? '—') ?></td>
            <td><?= $esc($pe['item_name'] ?? '—') ?> (<?= $esc(rtrim(rtrim(number_format((float)($pe['quantity'] ?? 1), 2, '.', ''), '0'), '.')) ?> <?= $esc($pe['unit_type'] ?? 'PCS') ?>)</td>
            <td><?= $esc($vendor) ?></td>
            <td class="txt"><?= $esc($pe['invoice_number'] ?: '—') ?></td>
            <td class="txt"><?= $esc($payInfo) ?></td>
            <td class="c"><?= $esc($pe['payment_status'] ?? 'PAID') ?></td>
            <td class="r"><?= $num((float)($pe['total_cost'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($pe['paid_amount'] ?? 0)) ?></td>
            <td class="r"><?= $num((float)($pe['pending_amount'] ?? 0)) ?></td>
            <td><?= $esc(trim(($pe['notes'] ?: '') . (!empty($pe['production_unit']) ? ' [' . $pe['production_unit'] . ']' : ''))) ?></td>
        </tr>
    <?php endforeach; ?>
        <tr class="tot-row">
            <td colspan="8">Total Operating Expenses (<?= (int)($prodTot['count'] ?? 0) ?> Vouchers | Cash Paid: INR <?= $num((float)($prodTot['cash_paid'] ?? 0)) ?> | Digital Paid: INR <?= $num((float)($prodTot['digital_paid'] ?? 0)) ?>)</td>
            <td class="r"><?= $num((float)($prodTot['total_cost'] ?? 0)) ?></td>
            <td class="r pos"><?= $num((float)($prodTot['paid_amount'] ?? 0)) ?></td>
            <td class="r neg"><?= $num((float)($prodTot['pending_amount'] ?? 0)) ?></td>
            <td></td>
        </tr>
    <?php endif; ?>
</table>
<?php endif; ?>

<?php if (!empty($sec['direct_payments'])): ?>
<table>
    <tr><td colspan="11" class="sec-hdr">4A. DIRECT PAYMENTS — DIRECT BILLS COLLECTED (INFLOW)</td></tr>
    <tr class="tbl-hdr">
        <th>Direct Bill #</th>
        <th>Bill Date</th>
        <th>Client / Customer</th>
        <th>Phone</th>
        <th>Payment Mode</th>
        <th class="c">Status</th>
        <th class="r">Cash Paid (INR)</th>
        <th class="r">Digital / UPI (INR)</th>
        <th class="r">Total Bill (INR)</th>
        <th class="r">Total Collected (INR)</th>
        <th class="r">Balance Due (INR)</th>
    </tr>
    <?php if (empty($dirBills)): ?>
        <tr><td colspan="11" class="c">No direct bills recorded in selected period.</td></tr>
    <?php else:
        $dCash = 0.0; $dDig = 0.0; $dTot = 0.0; $dPaid = 0.0; $dRem = 0.0;
        foreach ($dirBills as $db):
            $cAmt = (float)($db['computed_cash'] ?? 0);
            $uAmt = (float)($db['computed_digital'] ?? 0);
            $tAmt = (float)($db['total_amount'] ?? 0);
            $pAmt = (float)($db['paid_amount'] ?? 0);
            $rAmt = (float)($db['remaining_amount'] ?? 0);
            $dCash += $cAmt; $dDig += $uAmt; $dTot += $tAmt; $dPaid += $pAmt; $dRem += $rAmt;
    ?>
        <tr>
            <td class="txt"><?= $esc($db['bill_number']) ?></td>
            <td class="txt"><?= $esc($dte($db['bill_date'] ?? null)) ?></td>
            <td><?= $esc($db['party_name'] ?? 'Direct Client') ?></td>
            <td class="txt"><?= $esc($db['customer_phone'] ?: '—') ?></td>
            <td><?= $esc($db['payment_method'] ?? 'CASH') ?><?= !empty($db['upi_reference']) ? ' (' . $esc($db['upi_reference']) . ')' : '' ?></td>
            <td class="c"><?= $esc($db['payment_status'] ?? 'PAID') ?></td>
            <td class="r"><?= $num($cAmt) ?></td>
            <td class="r"><?= $num($uAmt) ?></td>
            <td class="r"><?= $num($tAmt) ?></td>
            <td class="r pos"><?= $num($pAmt) ?></td>
            <td class="r"><?= $num($rAmt) ?></td>
        </tr>
    <?php endforeach; ?>
        <tr class="tot-row">
            <td colspan="6">Total Direct Bills (<?= count($dirBills) ?>)</td>
            <td class="r"><?= $num($dCash) ?></td>
            <td class="r"><?= $num($dDig) ?></td>
            <td class="r"><?= $num($dTot) ?></td>
            <td class="r pos"><?= $num($dPaid) ?></td>
            <td class="r"><?= $num($dRem) ?></td>
        </tr>
    <?php endif; ?>
</table>

<table>
    <tr><td colspan="8" class="sub-hdr">4B. DIRECT PAYMENTS — DIRECT EXPENSE &amp; VENDOR SETTLEMENTS (OUTFLOW)</td></tr>
    <tr class="tbl-hdr">
        <th>Voucher #</th>
        <th>Date</th>
        <th>Payee / Vendor</th>
        <th>Category / Purpose</th>
        <th>Payment Method</th>
        <th>Reference / Invoice</th>
        <th class="r">Paid Directly (INR)</th>
        <th>Concern / Staff</th>
    </tr>
    <?php if (empty($dirOps) && empty($pettyManualExps)): ?>
        <tr><td colspan="8" class="c">No direct payment outflows recorded in selected period.</td></tr>
    <?php else:
        $dirOutSum = 0.0;
        foreach ($dirOps as $dp):
            $paid = (float)($dp['paid_amount'] ?? 0); $dirOutSum += $paid;
            $vendor = trim(($dp['vendor_company'] ?: $dp['vendor_name'] ?: 'Vendor'));
            $refStr = trim(($dp['payment_reference'] ?: '') . (!empty($dp['invoice_number']) ? ' Inv:' . $dp['invoice_number'] : ''));
    ?>
        <tr>
            <td class="txt"><?= $esc($dp['expense_number']) ?></td>
            <td class="txt"><?= $esc(!empty($dp['created_at']) ? $dt($dp['created_at']) : $dte($dp['expense_date'] ?? null)) ?></td>
            <td><?= $esc($vendor) ?></td>
            <td><?= $esc(($dp['category'] ?? '') . ' — ' . ($dp['item_name'] ?? '')) ?></td>
            <td><?= $esc($dp['payment_method'] ?? 'CASH') ?></td>
            <td class="txt"><?= $esc($refStr ?: '—') ?></td>
            <td class="r neg"><?= $num($paid) ?></td>
            <td><?= $esc(($dp['concern_code'] ?? 'MAIN') . ' / ' . ($dp['user_name'] ?? 'Staff')) ?></td>
        </tr>
    <?php endforeach;
        foreach ($pettyManualExps as $peTx):
            $pa = (float)($peTx['amount'] ?? 0); $dirOutSum += $pa;
    ?>
        <tr>
            <td class="txt"><?= $esc($peTx['tx_number']) ?></td>
            <td class="txt"><?= $esc($dt($peTx['created_at'] ?? null)) ?></td>
            <td><?= $esc($peTx['source_or_recipient'] ?: 'Petty Payee') ?></td>
            <td>Petty Cash — <?= $esc($peTx['reason'] ?: 'Cash Expense') ?></td>
            <td><?= $esc($peTx['payment_mode'] ?? 'CASH') ?></td>
            <td class="txt"><?= $esc($peTx['reference_number'] ?: '—') ?></td>
            <td class="r neg"><?= $num($pa) ?></td>
            <td><?= $esc(($peTx['concern_code'] ?? 'MAIN') . ' / ' . ($peTx['user_name'] ?? 'Staff')) ?></td>
        </tr>
    <?php endforeach; ?>
        <tr class="tot-row">
            <td colspan="6">Total Direct Payment Outflows (Operating Paid + Petty Cash Expenses)</td>
            <td class="r neg"><?= $num($dirOutSum) ?></td>
            <td></td>
        </tr>
    <?php endif; ?>
</table>
<?php endif; ?>

<?php if (!empty($sec['ledger_bank'])): ?>
<table>
    <tr><td colspan="8" class="sec-hdr">5A. BANK CASH DEPOSITS (DROPS)</td></tr>
    <tr class="tbl-hdr">
        <th>Deposit #</th>
        <th>Deposit Date</th>
        <th>Shift #</th>
        <th>Bank Name</th>
        <th>Slip / CDM #</th>
        <th>Remarks</th>
        <th class="r">Deposit Amount (INR)</th>
        <th>Logged By (Concern)</th>
    </tr>
    <?php if (empty($bankDeps)): ?>
        <tr><td colspan="8" class="c">No bank deposits logged in selected period.</td></tr>
    <?php else:
        $bdSum = 0.0; foreach ($bankDeps as $bd): $ba = (float)($bd['amount'] ?? 0); $bdSum += $ba;
    ?>
        <tr>
            <td class="txt"><?= $esc($bd['deposit_number']) ?></td>
            <td class="txt"><?= $esc($dte($bd['deposit_date'] ?? null)) ?></td>
            <td class="txt"><?= $esc($bd['shift_code'] ?? '—') ?></td>
            <td><?= $esc($bd['bank_name']) ?></td>
            <td class="txt"><?= $esc($bd['slip_number'] ?: '—') ?></td>
            <td><?= $esc($bd['remarks'] ?: '—') ?></td>
            <td class="r"><?= $num($ba) ?></td>
            <td><?= $esc(($bd['user_name'] ?? 'System') . ' [' . ($bd['concern_code'] ?? 'MAIN') . ']') ?></td>
        </tr>
    <?php endforeach; ?>
        <tr class="tot-row">
            <td colspan="6">Total Bank Deposits (<?= count($bankDeps) ?>)</td>
            <td class="r"><?= $num($bdSum) ?></td>
            <td></td>
        </tr>
    <?php endif; ?>
</table>

<table>
    <tr><td colspan="10" class="sec-hdr">5B. CASH FLOW REGISTER LEDGER (<?= count($ledger) ?> ENTRIES)</td></tr>
    <tr class="tbl-hdr">
        <th>TX #</th>
        <th>Date &amp; Time</th>
        <th>Shift #</th>
        <th>Type</th>
        <th>Flow</th>
        <th>Mode</th>
        <th>Party / Source</th>
        <th>Ref #</th>
        <th>Reason / Notes</th>
        <th class="r">Amount (INR)</th>
    </tr>
    <?php if (empty($ledger)): ?>
        <tr><td colspan="10" class="c">No cash flow ledger entries in selected period.</td></tr>
    <?php else: foreach ($ledger as $tx): $isIn = ($tx['flow'] === 'INFLOW'); ?>
        <tr>
            <td class="txt"><?= $esc($tx['tx_number']) ?></td>
            <td class="txt"><?= $esc($dt($tx['created_at'] ?? null)) ?></td>
            <td class="txt"><?= $esc($tx['shift_code'] ?? '—') ?></td>
            <td><?= $esc($tx['transaction_type']) ?></td>
            <td><?= $esc($tx['flow']) ?></td>
            <td><?= $esc($tx['payment_mode']) ?></td>
            <td><?= $esc($tx['source_or_recipient'] ?: '—') ?></td>
            <td class="txt"><?= $esc($tx['reference_number'] ?: '—') ?></td>
            <td><?= $esc($tx['reason'] ?: '—') ?></td>
            <td class="r <?= $isIn ? 'pos' : 'neg' ?>"><?= $num((float)($tx['amount'] ?? 0)) ?></td>
        </tr>
    <?php endforeach; endif; ?>
</table>
<?php endif; ?>

<?php if (!empty($sec['tally'])): ?>
<table>
    <tr><td colspan="3" class="tally-hdr">6. FINAL TALLY &amp; RECONCILIATION REPORT (CLOSING SUMMARY)</td></tr>
    <tr class="tbl-hdr">
        <th>Tally Component</th>
        <th>Formula / Scope Detail</th>
        <th class="r">Amount / Count (INR)</th>
    </tr>
    <tr>
        <td><strong>(+) Petty Cash Opening Float</strong></td>
        <td>Opening drawer float carried/opened across shifts</td>
        <td class="r"><?= $num((float)($tally['petty_cash_open'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>(+) Cash Sales Inflow (POS + Direct Cash)</strong></td>
        <td>All CASH SALE_INFLOW transactions logged in cash register</td>
        <td class="r pos"><?= $num((float)($tally['ledger_cash_sales'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>(+) Petty Cash Float Top-Ups</strong></td>
        <td>Cash injections / top-ups into drawer</td>
        <td class="r pos"><?= $num((float)($tally['float_topups'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>(=) Total Drawer Cash Available</strong></td>
        <td>Opening Float + Cash Sales + Float Top-Ups</td>
        <td class="r"><strong><?= $num((float)($tally['drawer_total_cash_available'] ?? 0)) ?></strong></td>
    </tr>
    <tr>
        <td><strong>(-) Petty Cash Drawer Expenses</strong></td>
        <td>Petty cash paid directly from register (<?= (int)($ledgerTot['petty_expense_count'] ?? 0) ?> entries)</td>
        <td class="r neg">-<?= $num((float)($tally['petty_expenses_total'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>(-) Cash Refunds (Outflow)</strong></td>
        <td>Customer cash refunds from register</td>
        <td class="r neg">-<?= $num((float)($tally['cash_refunds_ledger'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>(-) Bank Cash Deposits (Drops)</strong></td>
        <td>Cash transferred from till to bank (Ledger: <?= $num((float)($tally['bank_drops_ledger'] ?? 0)) ?> | Bank Deposit Log: <?= $num((float)($tally['bank_deposits_total'] ?? 0)) ?>)</td>
        <td class="r neg">-<?= $num((float)($tally['bank_drops_ledger'] ?? 0)) ?></td>
    </tr>
    <tr class="tally-highlight">
        <td><strong>(=) EXPECTED DRAWER / TILL BALANCE</strong></td>
        <td>Opening + Cash Sales + Top-Ups - Petty Expenses - Refunds - Bank Drops</td>
        <td class="r"><?= $num((float)($tally['expected_drawer_till'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>Actual Counted Closing Cash (Closed Shifts)</strong></td>
        <td>Sum of closed shifts actual_cash vs expected_cash (<?= $num((float)($tally['shift_expected_sum'] ?? 0)) ?>)</td>
        <td class="r"><?= $tally['actual_counted_cash'] !== null ? $num((float)$tally['actual_counted_cash']) : '0.00' ?></td>
    </tr>
    <tr>
        <td><strong>Shift Cash Variance (Actual - Expected)</strong></td>
        <td>Exact = 0.00 | Positive = Surplus | Negative = Shortage</td>
        <td class="r"><?= $tally['shift_variance_total'] !== null ? $num((float)$tally['shift_variance_total']) : '0.00' ?></td>
    </tr>
    <tr>
        <td><strong>Digital Channels Inflow (UPI + Card)</strong></td>
        <td>UPI: <?= $num((float)($tally['ledger_upi_sales'] ?? 0)) ?> | Card: <?= $num((float)($tally['ledger_card_sales'] ?? 0)) ?></td>
        <td class="r pos"><?= $num((float)($tally['ledger_digital_total'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>Direct Bills / Direct Payments Collected</strong></td>
        <td><?= (int)($tally['direct_bills_count'] ?? 0) ?> Direct Bills (Cash: <?= $num((float)($tally['direct_bills_cash'] ?? 0)) ?> | Digital: <?= $num((float)($tally['direct_bills_digital'] ?? 0)) ?> | Pending: <?= $num((float)($tally['direct_bills_pending'] ?? 0)) ?>)</td>
        <td class="r pos"><?= $num((float)($tally['direct_bills_paid'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>Production / Operating Expenses (Separate)</strong></td>
        <td><?= (int)($prodTot['count'] ?? 0) ?> Vouchers (Paid Cash: <?= $num((float)($tally['production_expenses_cash_paid'] ?? 0)) ?> | Paid Digital: <?= $num((float)($tally['production_expenses_digital_paid'] ?? 0)) ?> | Pending: <?= $num((float)($tally['production_expenses_pending'] ?? 0)) ?>)</td>
        <td class="r neg"><?= $num((float)($tally['production_expenses_total'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td><strong>Total Procurement Purchases (POs)</strong></td>
        <td><?= (int)($tally['purchases_count'] ?? 0) ?> Purchase Orders in period</td>
        <td class="r"><?= $num((float)($tally['purchases_total'] ?? 0)) ?></td>
    </tr>
    <tr class="tally-net">
        <td><strong>GRAND TOTAL REGISTER COLLECTIONS (CASH + DIGITAL)</strong></td>
        <td>Net Cash Movement (Excl. Float Open): <?= $num((float)($tally['net_cash_movement'] ?? 0)) ?> | Cash Sales + UPI + Card</td>
        <td class="r"><?= $num((float)($tally['grand_gross_collections'] ?? 0)) ?></td>
    </tr>
</table>
<?php endif; ?>

</body>
</html>
