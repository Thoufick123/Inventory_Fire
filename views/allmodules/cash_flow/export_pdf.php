<?php
/**
 * Dynamic Cash Management Printable / PDF Report View
 * Structured in exact sequence:
 * 1. Petty Cash Opening & Shift Registers
 * 2. Each & Every Purchase & Transaction Count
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

$companyName    = trim((string)($company['company_name'] ?? $company['name'] ?? 'GRM Inventory Management'));
$companyAddress = trim((string)($company['address'] ?? $company['company_address'] ?? ''));
$companyGstin   = trim((string)($company['gstin'] ?? $company['company_gstin'] ?? ''));

$esc = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$cur = static fn(float $v): string => '₹' . number_format($v, 2, '.', ',');
$dt  = static fn(?string $v): string => !empty($v) ? date('d M Y, h:i A', strtotime($v)) : '—';
$dte = static fn(?string $v): string => !empty($v) ? date('d M Y', strtotime($v)) : '—';

$excelQuery = $_GET;
$excelQuery['format'] = 'excel';
$excelUrl = url('allmodules/cash-flow/export') . '?' . http_build_query($excelQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cash Management &amp; Tally Report — <?= $esc($meta['start_date'] ?? '') ?></title>
<style>
    @page { size: A4 landscape; margin: 10mm 10mm 12mm 10mm; }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        padding: 0;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        font-size: 11px;
        line-height: 1.4;
        color: #1e293b;
        background: #f1f5f9;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .toolbar {
        position: sticky;
        top: 0;
        z-index: 100;
        background: #0f172a;
        color: #f8fafc;
        padding: 10px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    .toolbar-title { font-weight: 700; font-size: 13px; }
    .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .tbtn {
        border: none;
        border-radius: 6px;
        padding: 7px 14px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .tbtn-pdf { background: #dc2626; color: #fff; }
    .tbtn-xls { background: #16a34a; color: #fff; }
    .tbtn-close { background: #475569; color: #fff; }
    .sheet {
        max-width: 1180px;
        margin: 16px auto 28px;
        background: #ffffff;
        padding: 20px 22px;
        border-radius: 8px;
        box-shadow: 0 2px 14px rgba(15, 23, 42, 0.08);
    }
    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        border-bottom: 3px solid #6b1d2f;
        padding-bottom: 12px;
        margin-bottom: 14px;
    }
    .company-name { font-size: 19px; font-weight: 800; color: #6b1d2f; margin: 0 0 2px; }
    .company-sub { font-size: 11px; color: #475569; margin: 0; }
    .report-meta { text-align: right; font-size: 11px; color: #334155; }
    .report-meta strong { color: #0f172a; }
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 10px;
        margin-bottom: 16px;
    }
    .kpi-card {
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 8px 10px;
        background: #f8fafc;
    }
    .kpi-card.highlight { background: #fef3c7; border-color: #f59e0b; }
    .kpi-card.net { background: #dcfce7; border-color: #22c55e; }
    .kpi-lbl { font-size: 9.5px; text-transform: uppercase; letter-spacing: .04em; color: #475569; font-weight: 700; }
    .kpi-val { font-size: 15px; font-weight: 800; color: #0f172a; margin-top: 2px; }
    .kpi-sub { font-size: 9.5px; color: #64748b; margin-top: 2px; }

    .sec-block { margin-bottom: 18px; page-break-inside: auto; }
    .sec-title {
        background: #1e293b;
        color: #ffffff;
        padding: 6px 10px;
        font-size: 11.5px;
        font-weight: 700;
        border-radius: 4px 4px 0 0;
        letter-spacing: .02em;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .sub-title {
        background: #475569;
        color: #ffffff;
        padding: 5px 10px;
        font-size: 10.5px;
        font-weight: 700;
        margin-top: 10px;
        border-radius: 4px 4px 0 0;
    }
    table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    th, td {
        border: 1px solid #cbd5e1;
        padding: 5px 7px;
        vertical-align: top;
        text-align: left;
        font-size: 10px;
    }
    thead th {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        font-size: 9.5px;
        text-transform: uppercase;
    }
    .r { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .c { text-align: center; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    .pos { color: #0f766e; font-weight: 700; }
    .neg { color: #b91c1c; font-weight: 700; }
    .tot-row td { background: #f1f5f9; font-weight: 700; border-top: 2px solid #64748b; }
    .badge {
        display: inline-block;
        padding: 1px 6px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: 700;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
    }
    .badge-open { background: #dcfce7; color: #166534; border-color: #86efac; }
    .badge-closed { background: #e2e8f0; color: #334155; border-color: #cbd5e1; }
    .badge-paid { background: #dcfce7; color: #166534; border-color: #86efac; }
    .badge-pend { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }

    .tally-sec { page-break-inside: avoid; border: 2px solid #0f172a; border-radius: 6px; overflow: hidden; margin-top: 14px; }
    .tally-sec .sec-title { background: #0f172a; font-size: 12px; border-radius: 0; }
    .tally-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 10px; background: #fff; }
    .tally-highlight td { background: #fef3c7; font-weight: 800; font-size: 11px; border-color: #d97706; }
    .tally-net td { background: #dcfce7; font-weight: 800; font-size: 11px; color: #14532d; border-color: #16a34a; }

    .sign-strip {
        margin-top: 20px;
        padding-top: 12px;
        border-top: 1px dashed #94a3b8;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
        text-align: center;
        font-size: 10px;
        color: #475569;
    }
    .sign-line { border-top: 1px solid #334155; margin-top: 26px; padding-top: 4px; font-weight: 600; color: #0f172a; }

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
    <div class="toolbar-title">Cash Management Dynamic PDF Report — Ready to Save / Print as PDF</div>
    <div class="toolbar-actions">
        <button type="button" class="tbtn tbtn-pdf" onclick="window.print()">Download / Save as PDF</button>
        <a href="<?= $esc($excelUrl) ?>" class="tbtn tbtn-xls">Download Excel (.xls)</a>
        <button type="button" class="tbtn tbtn-close" onclick="window.close()">Close</button>
    </div>
</div>
<?php endif; ?>

<div class="sheet">
    <div class="report-header">
        <div>
            <h1 class="company-name"><?= $esc($companyName) ?></h1>
            <p class="company-sub"><strong>CASH MANAGEMENT, EXPENSES, DIRECT PAYMENTS &amp; FINAL TALLY REPORT</strong></p>
            <?php if ($companyAddress !== '' || $companyGstin !== ''): ?>
                <p class="company-sub">
                    <?= $esc($companyAddress) ?>
                    <?= ($companyAddress !== '' && $companyGstin !== '') ? ' | ' : '' ?>
                    <?= $companyGstin !== '' ? 'GSTIN: ' . $esc($companyGstin) : '' ?>
                </p>
            <?php endif; ?>
        </div>
        <div class="report-meta">
            <div><strong>Period:</strong> <?= $esc($dte($meta['start_date'] ?? '')) ?> to <?= $esc($dte($meta['end_date'] ?? '')) ?></div>
            <div><strong>Concern Scope:</strong> <?= $esc($meta['concern_name'] ?? 'All Concerns') ?></div>
            <div><strong>Shift Filter:</strong> <?= $esc($meta['shift_code'] ?? 'All Shifts in Period') ?></div>
            <div><strong>Generated:</strong> <?= $esc($meta['generated_at'] ?? '') ?> by <?= $esc($meta['generated_by'] ?? 'User') ?></div>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-lbl">Petty Cash Open</div>
            <div class="kpi-val"><?= $cur((float)($tally['petty_cash_open'] ?? 0)) ?></div>
            <div class="kpi-sub">Top-Ups: +<?= $cur((float)($tally['float_topups'] ?? 0)) ?> (<?= count($shifts) ?> shifts)</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Purchases &amp; Bills Count</div>
            <div class="kpi-val"><?= (int)($tally['purchases_count'] ?? 0) ?> POs / <?= (int)($tally['bills_total_count'] ?? 0) ?> Bills</div>
            <div class="kpi-sub">Purchases Val: <?= $cur((float)($tally['purchases_total'] ?? 0)) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Separate Expenses Total</div>
            <div class="kpi-val neg"><?= $cur((float)($tally['combined_expenses_total'] ?? 0)) ?></div>
            <div class="kpi-sub">Petty: <?= $cur((float)($tally['petty_expenses_total'] ?? 0)) ?> | Operating: <?= $cur((float)($tally['production_expenses_total'] ?? 0)) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-lbl">Direct Bills &amp; Payments</div>
            <div class="kpi-val pos"><?= $cur((float)($tally['direct_bills_paid'] ?? 0)) ?></div>
            <div class="kpi-sub"><?= (int)($tally['direct_bills_count'] ?? 0) ?> Direct Bills (Due: <?= $cur((float)($tally['direct_bills_pending'] ?? 0)) ?>)</div>
        </div>
        <div class="kpi-card highlight">
            <div class="kpi-lbl">Expected Drawer Till</div>
            <div class="kpi-val"><?= $cur((float)($tally['expected_drawer_till'] ?? 0)) ?></div>
            <div class="kpi-sub">Bank Drops: -<?= $cur((float)($tally['bank_drops_ledger'] ?? 0)) ?></div>
        </div>
    </div>

    <?php if (!empty($sec['petty_open'])): ?>
    <div class="sec-block">
        <div class="sec-title">
            <span>1. PETTY CASH OPENING &amp; REGISTER SHIFTS</span>
            <span>Opening Float Sum: <?= $cur((float)($tally['petty_cash_open'] ?? 0)) ?> | Top-Ups: <?= $cur((float)($tally['float_topups'] ?? 0)) ?></span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Shift Code</th>
                    <th class="c">Status</th>
                    <th>Cashier</th>
                    <th>Opened At</th>
                    <th>Closed At</th>
                    <th class="r">Petty Cash Open</th>
                    <th class="r">Expected Till</th>
                    <th class="r">Actual Counted</th>
                    <th class="r">Variance</th>
                    <th>Opening Denominations</th>
                    <th>Concern / Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($shifts)): ?>
                    <tr><td colspan="11" class="c">No register shifts found in selected period/filter.</td></tr>
                <?php else:
                    $sOpen = 0.0; $sExp = 0.0; $sAct = 0.0;
                    foreach ($shifts as $sh):
                        $op = (float)($sh['opening_float'] ?? 0);
                        $ex = (float)($sh['expected_cash'] ?? 0);
                        $ac = $sh['actual_cash'] !== null ? (float)$sh['actual_cash'] : null;
                        $vr = $sh['variance'] !== null ? (float)$sh['variance'] : null;
                        $sOpen += $op; $sExp += $ex; if ($ac !== null) $sAct += $ac;
                ?>
                    <tr>
                        <td class="mono"><strong><?= $esc($sh['shift_code']) ?></strong></td>
                        <td class="c"><span class="badge <?= ($sh['status'] ?? '') === 'OPEN' ? 'badge-open' : 'badge-closed' ?>"><?= $esc($sh['status']) ?></span></td>
                        <td><?= $esc($sh['cashier_name'] ?? '—') ?></td>
                        <td><?= $esc($dt($sh['opened_at'] ?? null)) ?></td>
                        <td><?= $esc($dt($sh['closed_at'] ?? null)) ?></td>
                        <td class="r"><strong><?= $cur($op) ?></strong></td>
                        <td class="r"><?= $cur($ex) ?></td>
                        <td class="r"><?= $ac !== null ? $cur($ac) : 'In Progress' ?></td>
                        <td class="r"><?= $vr !== null ? ($vr >= 0 ? '+' : '-') . $cur(abs($vr)) : '—' ?></td>
                        <td><?= $esc($sh['open_denom_text'] ?? '—') ?></td>
                        <td><?= $esc(trim(($sh['concern_code'] ?? 'MAIN') . ' ' . ($sh['closing_notes'] ?: ''))) ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="tot-row">
                        <td colspan="5">Total (<?= count($shifts) ?> Shifts)</td>
                        <td class="r"><?= $cur($sOpen) ?></td>
                        <td class="r"><?= $cur($sExp) ?></td>
                        <td class="r"><?= $cur($sAct) ?></td>
                        <td colspan="3">Float Top-Ups: <?= count($topups) ?> (<?= $cur((float)($ledgerTot['float_topup_amount'] ?? 0)) ?>)</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($sec['purchase_counts'])): ?>
    <div class="sec-block">
        <div class="sec-title">
            <span>2. EACH &amp; EVERY PURCHASE &amp; TRANSACTION COUNT</span>
            <span>POs: <?= (int)($tally['purchases_count'] ?? 0) ?> | Bills: <?= (int)($tally['bills_total_count'] ?? 0) ?> | Ledger Txns: <?= count($ledger) ?></span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Purchase / Transaction Metric</th>
                    <th class="r">Count</th>
                    <th class="r">Total Value (INR)</th>
                    <th>Details / Breakdown</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($counts as $cr): ?>
                    <tr>
                        <td><?= $esc($cr['category']) ?></td>
                        <td><strong><?= $esc($cr['metric']) ?></strong></td>
                        <td class="r"><strong><?= number_format((int)$cr['count']) ?></strong></td>
                        <td class="r"><?= $cur((float)$cr['amount']) ?></td>
                        <td><?= $esc($cr['note']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (!empty($billByPm)): ?>
        <div class="sub-title">2B. Sales &amp; Direct Bills Count by Payment Mode</div>
        <table>
            <thead>
                <tr>
                    <th>Payment Method</th>
                    <th class="r">Bills Count</th>
                    <th class="r">Gross Billed</th>
                    <th class="r">Total Collected</th>
                    <th class="r">Cash Paid</th>
                    <th class="r">Digital / UPI Paid</th>
                    <th class="r">Pending</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($billByPm as $pm => $row): ?>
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

        <?php if (!empty($purchases)): ?>
        <div class="sub-title">2C. Itemized Purchase Orders Register (<?= count($purchases) ?> Purchases)</div>
        <table>
            <thead>
                <tr>
                    <th>PO #</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Invoice #</th>
                    <th>GRN #</th>
                    <th class="c">Inward</th>
                    <th class="r">Qty</th>
                    <th class="r">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                <?php $pSum = 0.0; foreach ($purchases as $pur): $pa = (float)($pur['total_amount'] ?? 0); $pSum += $pa; ?>
                    <tr>
                        <td class="mono"><?= $esc($pur['purchase_number']) ?></td>
                        <td><?= $esc($pur['purchase_type'] ?? 'FABRIC_ROLL') ?></td>
                        <td><?= $esc($dte($pur['purchase_date'] ?? null)) ?></td>
                        <td><?= $esc($pur['supplier_name'] ?? 'Direct Supplier') ?></td>
                        <td class="mono"><?= $esc($pur['invoice_number'] ?: '—') ?></td>
                        <td class="mono"><?= $esc($pur['grn_number'] ?: '—') ?></td>
                        <td class="c"><?= !empty($pur['is_inwarded']) ? 'INWARDED' : 'PENDING' ?></td>
                        <td class="r"><?= (int)($pur['total_qty'] ?? 0) ?></td>
                        <td class="r"><strong><?= $cur($pa) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="tot-row">
                    <td colspan="8">Total Procurement Purchases (<?= count($purchases) ?> POs)</td>
                    <td class="r"><?= $cur($pSum) ?></td>
                </tr>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($sec['expenses'])): ?>
    <div class="sec-block">
        <div class="sec-title">
            <span>3A. SEPARATE EXPENSE DETAILS — PETTY CASH DRAWER EXPENSES</span>
            <span><?= count($pettyExps) ?> Entries | Total: <?= $cur((float)($tally['petty_expenses_total'] ?? 0)) ?></span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>TX #</th>
                    <th>Date &amp; Time</th>
                    <th>Shift #</th>
                    <th>Recipient / Category</th>
                    <th>Voucher / Ref #</th>
                    <th>Mode</th>
                    <th>Reason / Description</th>
                    <th class="r">Amount (INR)</th>
                    <th>Handled By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pettyExps)): ?>
                    <tr><td colspan="9" class="c">No petty cash expenses recorded in selected period.</td></tr>
                <?php else:
                    $petSum = 0.0;
                    foreach ($pettyExps as $ex):
                        $ea = (float)($ex['amount'] ?? 0); $petSum += $ea;
                ?>
                    <tr>
                        <td class="mono"><?= $esc($ex['tx_number']) ?></td>
                        <td><?= $esc($dt($ex['created_at'] ?? null)) ?></td>
                        <td class="mono"><?= $esc($ex['shift_code'] ?? '—') ?></td>
                        <td><strong><?= $esc($ex['source_or_recipient'] ?: 'Expense') ?></strong></td>
                        <td class="mono"><?= $esc($ex['reference_number'] ?: '—') ?></td>
                        <td><?= $esc($ex['payment_mode'] ?? 'CASH') ?></td>
                        <td><?= $esc($ex['reason'] ?: '—') ?></td>
                        <td class="r neg">-<?= $cur($ea) ?></td>
                        <td><?= $esc(($ex['user_name'] ?? 'System') . ' [' . ($ex['concern_code'] ?? 'MAIN') . ']') ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="tot-row">
                        <td colspan="7">Total Petty Cash Drawer Expenses (<?= count($pettyExps) ?> Entries)</td>
                        <td class="r neg">-<?= $cur($petSum) ?></td>
                        <td></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="sec-title" style="margin-top: 10px;">
            <span>3B. SEPARATE EXPENSE DETAILS — PRODUCTION &amp; OPERATING EXPENSES</span>
            <span><?= (int)($prodTot['count'] ?? 0) ?> Vouchers | Total Cost: <?= $cur((float)($prodTot['total_cost'] ?? 0)) ?> | Paid: <?= $cur((float)($prodTot['paid_amount'] ?? 0)) ?></span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Expense #</th>
                    <th>Date</th>
                    <th>Category</th>
                    <th>Item / Particulars</th>
                    <th>Vendor / Company</th>
                    <th>Pay Mode / Ref</th>
                    <th class="c">Status</th>
                    <th class="r">Total Cost</th>
                    <th class="r">Paid</th>
                    <th class="r">Pending</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prodExps)): ?>
                    <tr><td colspan="10" class="c">No production / operating expenses recorded in selected period.</td></tr>
                <?php else:
                    foreach ($prodExps as $pe):
                        $vendor = trim(($pe['vendor_company'] ?: $pe['vendor_name'] ?: '—'));
                        $pmInfo = trim(($pe['payment_method'] ?? 'CASH') . (!empty($pe['payment_reference']) ? ' / ' . $pe['payment_reference'] : ''));
                        $st     = strtoupper((string)($pe['payment_status'] ?? 'PAID'));
                ?>
                    <tr>
                        <td class="mono"><?= $esc($pe['expense_number']) ?></td>
                        <td><?= $esc(!empty($pe['created_at']) ? $dt($pe['created_at']) : $dte($pe['expense_date'] ?? null)) ?></td>
                        <td><?= $esc($pe['category'] ?? '—') ?></td>
                        <td><strong><?= $esc($pe['item_name'] ?? '—') ?></strong> <span style="color:#64748b;">(<?= $esc(rtrim(rtrim(number_format((float)($pe['quantity'] ?? 1), 2, '.', ''), '0'), '.')) ?> <?= $esc($pe['unit_type'] ?? 'PCS') ?>)</span></td>
                        <td><?= $esc($vendor) ?></td>
                        <td class="mono"><?= $esc($pmInfo) ?></td>
                        <td class="c"><span class="badge <?= $st === 'PAID' ? 'badge-paid' : 'badge-pend' ?>"><?= $esc($st) ?></span></td>
                        <td class="r"><?= $cur((float)($pe['total_cost'] ?? 0)) ?></td>
                        <td class="r pos"><?= $cur((float)($pe['paid_amount'] ?? 0)) ?></td>
                        <td class="r neg"><?= $cur((float)($pe['pending_amount'] ?? 0)) ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="tot-row">
                        <td colspan="7">Total Operating Expenses (Cash Paid: <?= $cur((float)($prodTot['cash_paid'] ?? 0)) ?> | Digital Paid: <?= $cur((float)($prodTot['digital_paid'] ?? 0)) ?>)</td>
                        <td class="r"><?= $cur((float)($prodTot['total_cost'] ?? 0)) ?></td>
                        <td class="r pos"><?= $cur((float)($prodTot['paid_amount'] ?? 0)) ?></td>
                        <td class="r neg"><?= $cur((float)($prodTot['pending_amount'] ?? 0)) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($sec['direct_payments'])): ?>
    <div class="sec-block">
        <div class="sec-title">
            <span>4. DIRECT PAYMENTS &amp; DIRECT BILLS SUMMARY</span>
            <span>Direct Bills: <?= count($dirBills) ?> (Collected: <?= $cur((float)($tally['direct_bills_paid'] ?? 0)) ?>) | Direct Outflows: <?= $cur((float)($tally['direct_expense_outflows_paid'] ?? 0)) ?></span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Direct Bill #</th>
                    <th>Date</th>
                    <th>Client / Customer</th>
                    <th>Phone</th>
                    <th>Payment Mode &amp; Ref</th>
                    <th class="c">Status</th>
                    <th class="r">Cash Paid</th>
                    <th class="r">Digital / UPI</th>
                    <th class="r">Total Bill</th>
                    <th class="r">Collected</th>
                    <th class="r">Balance</th>
                </tr>
            </thead>
            <tbody>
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
                        <td class="mono"><strong><?= $esc($db['bill_number']) ?></strong></td>
                        <td><?= $esc($dte($db['bill_date'] ?? null)) ?></td>
                        <td><?= $esc($db['party_name'] ?? 'Direct Client') ?></td>
                        <td class="mono"><?= $esc($db['customer_phone'] ?: '—') ?></td>
                        <td><?= $esc($db['payment_method'] ?? 'CASH') ?><?= !empty($db['upi_reference']) ? ' (' . $esc($db['upi_reference']) . ')' : '' ?></td>
                        <td class="c"><?= $esc($db['payment_status'] ?? 'PAID') ?></td>
                        <td class="r"><?= $cur($cAmt) ?></td>
                        <td class="r"><?= $cur($uAmt) ?></td>
                        <td class="r"><?= $cur($tAmt) ?></td>
                        <td class="r pos"><?= $cur($pAmt) ?></td>
                        <td class="r"><?= $cur($rAmt) ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="tot-row">
                        <td colspan="6">Total Direct Bills (<?= count($dirBills) ?>)</td>
                        <td class="r"><?= $cur($dCash) ?></td>
                        <td class="r"><?= $cur($dDig) ?></td>
                        <td class="r"><?= $cur($dTot) ?></td>
                        <td class="r pos"><?= $cur($dPaid) ?></td>
                        <td class="r"><?= $cur($dRem) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="sub-title">4B. Direct Vendor / Expense Payment Outflows (Paid Cash / UPI / Bank)</div>
        <table>
            <thead>
                <tr>
                    <th>Voucher #</th>
                    <th>Date</th>
                    <th>Payee / Vendor</th>
                    <th>Category / Description</th>
                    <th>Method</th>
                    <th>Reference / Inv #</th>
                    <th class="r">Paid Directly</th>
                    <th>Staff / Concern</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dirOps) && empty($pettyManualExps)): ?>
                    <tr><td colspan="8" class="c">No direct payment outflows recorded in selected period.</td></tr>
                <?php else:
                    $dOut = 0.0;
                    foreach ($dirOps as $dp):
                        $paid = (float)($dp['paid_amount'] ?? 0); $dOut += $paid;
                        $vendor = trim(($dp['vendor_company'] ?: $dp['vendor_name'] ?: 'Vendor'));
                        $refStr = trim(($dp['payment_reference'] ?: '') . (!empty($dp['invoice_number']) ? ' Inv:' . $dp['invoice_number'] : ''));
                ?>
                    <tr>
                        <td class="mono"><?= $esc($dp['expense_number']) ?></td>
                        <td><?= $esc(!empty($dp['created_at']) ? $dt($dp['created_at']) : $dte($dp['expense_date'] ?? null)) ?></td>
                        <td><?= $esc($vendor) ?></td>
                        <td><?= $esc(($dp['category'] ?? '') . ' — ' . ($dp['item_name'] ?? '')) ?></td>
                        <td><?= $esc($dp['payment_method'] ?? 'CASH') ?></td>
                        <td class="mono"><?= $esc($refStr ?: '—') ?></td>
                        <td class="r neg">-<?= $cur($paid) ?></td>
                        <td><?= $esc(($dp['concern_code'] ?? 'MAIN') . ' / ' . ($dp['user_name'] ?? 'Staff')) ?></td>
                    </tr>
                <?php endforeach;
                    foreach ($pettyManualExps as $peTx):
                        $pa = (float)($peTx['amount'] ?? 0); $dOut += $pa;
                ?>
                    <tr>
                        <td class="mono"><?= $esc($peTx['tx_number']) ?></td>
                        <td><?= $esc($dt($peTx['created_at'] ?? null)) ?></td>
                        <td><?= $esc($peTx['source_or_recipient'] ?: 'Petty Payee') ?></td>
                        <td>Petty Cash — <?= $esc($peTx['reason'] ?: 'Cash Expense') ?></td>
                        <td><?= $esc($peTx['payment_mode'] ?? 'CASH') ?></td>
                        <td class="mono"><?= $esc($peTx['reference_number'] ?: '—') ?></td>
                        <td class="r neg">-<?= $cur($pa) ?></td>
                        <td><?= $esc(($peTx['concern_code'] ?? 'MAIN') . ' / ' . ($peTx['user_name'] ?? 'Staff')) ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="tot-row">
                        <td colspan="6">Total Direct Payment Outflows</td>
                        <td class="r neg">-<?= $cur($dOut) ?></td>
                        <td></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($sec['ledger_bank'])): ?>
    <div class="sec-block">
        <div class="sec-title">
            <span>5. BANK DEPOSITS &amp; CASH FLOW REGISTER LEDGER</span>
            <span>Bank Deposits: <?= count($bankDeps) ?> (<?= $cur((float)($tally['bank_deposits_total'] ?? 0)) ?>) | Ledger Rows: <?= count($ledger) ?></span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Deposit #</th>
                    <th>Deposit Date</th>
                    <th>Shift #</th>
                    <th>Bank Name</th>
                    <th>Slip / CDM #</th>
                    <th>Remarks</th>
                    <th class="r">Amount (INR)</th>
                    <th>Logged By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bankDeps)): ?>
                    <tr><td colspan="8" class="c">No bank deposits logged in selected period.</td></tr>
                <?php else:
                    $bdSum = 0.0; foreach ($bankDeps as $bd): $ba = (float)($bd['amount'] ?? 0); $bdSum += $ba;
                ?>
                    <tr>
                        <td class="mono"><?= $esc($bd['deposit_number']) ?></td>
                        <td><?= $esc($dte($bd['deposit_date'] ?? null)) ?></td>
                        <td class="mono"><?= $esc($bd['shift_code'] ?? '—') ?></td>
                        <td><strong><?= $esc($bd['bank_name']) ?></strong></td>
                        <td class="mono"><?= $esc($bd['slip_number'] ?: '—') ?></td>
                        <td><?= $esc($bd['remarks'] ?: '—') ?></td>
                        <td class="r"><strong><?= $cur($ba) ?></strong></td>
                        <td><?= $esc($bd['user_name'] ?? 'System') ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="tot-row">
                        <td colspan="6">Total Bank Cash Deposits (<?= count($bankDeps) ?>)</td>
                        <td class="r"><?= $cur($bdSum) ?></td>
                        <td></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if (!empty($ledger)): ?>
        <div class="sub-title">5B. Cash Flow Register Ledger (<?= count($ledger) ?> Entries)</div>
        <table>
            <thead>
                <tr>
                    <th>TX #</th>
                    <th>Timestamp</th>
                    <th>Shift #</th>
                    <th>Type</th>
                    <th>Flow</th>
                    <th>Mode</th>
                    <th>Party / Source</th>
                    <th>Ref #</th>
                    <th>Description / Notes</th>
                    <th class="r">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ledger as $tx): $isIn = ($tx['flow'] === 'INFLOW'); ?>
                    <tr>
                        <td class="mono"><?= $esc($tx['tx_number']) ?></td>
                        <td><?= $esc($dt($tx['created_at'] ?? null)) ?></td>
                        <td class="mono"><?= $esc($tx['shift_code'] ?? '—') ?></td>
                        <td><?= $esc($tx['transaction_type']) ?></td>
                        <td><?= $esc($tx['flow']) ?></td>
                        <td><?= $esc($tx['payment_mode']) ?></td>
                        <td><?= $esc($tx['source_or_recipient'] ?: '—') ?></td>
                        <td class="mono"><?= $esc($tx['reference_number'] ?: '—') ?></td>
                        <td><?= $esc($tx['reason'] ?: '—') ?></td>
                        <td class="r <?= $isIn ? 'pos' : 'neg' ?>"><?= $isIn ? '+' : '-' ?><?= $cur((float)($tx['amount'] ?? 0)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($sec['tally'])): ?>
    <div class="tally-sec">
        <div class="sec-title">
            <span>6. FINAL TALLY &amp; RECONCILIATION REPORT (CLOSING SUMMARY)</span>
            <span>Period: <?= $esc($dte($meta['start_date'] ?? '')) ?> — <?= $esc($dte($meta['end_date'] ?? '')) ?></span>
        </div>
        <div class="tally-grid">
            <table>
                <thead>
                    <tr><th colspan="2">A. Cash Drawer &amp; Till Formula Tally</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>(+) Petty Cash Opening Float</td>
                        <td class="r"><strong><?= $cur((float)($tally['petty_cash_open'] ?? 0)) ?></strong></td>
                    </tr>
                    <tr>
                        <td>(+) Cash Sales Inflow (POS + Direct Cash)</td>
                        <td class="r pos">+<?= $cur((float)($tally['ledger_cash_sales'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>(+) Petty Cash Float Top-Ups</td>
                        <td class="r pos">+<?= $cur((float)($tally['float_topups'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>(=) Total Cash Available in Drawer</td>
                        <td class="r"><strong><?= $cur((float)($tally['drawer_total_cash_available'] ?? 0)) ?></strong></td>
                    </tr>
                    <tr>
                        <td>(-) Petty Cash Drawer Expenses (<?= (int)($ledgerTot['petty_expense_count'] ?? 0) ?>)</td>
                        <td class="r neg">-<?= $cur((float)($tally['petty_expenses_total'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>(-) Customer Cash Refunds</td>
                        <td class="r neg">-<?= $cur((float)($tally['cash_refunds_ledger'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>(-) Bank Cash Deposits (Drops)</td>
                        <td class="r neg">-<?= $cur((float)($tally['bank_drops_ledger'] ?? 0)) ?></td>
                    </tr>
                    <tr class="tally-highlight">
                        <td>(=) EXPECTED DRAWER TILL BALANCE</td>
                        <td class="r"><?= $cur((float)($tally['expected_drawer_till'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>Actual Counted Cash (Closed Shifts)</td>
                        <td class="r"><?= $tally['actual_counted_cash'] !== null ? $cur((float)$tally['actual_counted_cash']) : 'Shift Open / N/A' ?></td>
                    </tr>
                    <tr>
                        <td>Shift Cash Variance (Actual - Expected)</td>
                        <td class="r">
                            <?php if ($tally['shift_variance_total'] === null): ?>
                                Open / In Progress
                            <?php else:
                                $sv = (float)$tally['shift_variance_total']; ?>
                                <span class="<?= abs($sv) < 0.01 ? 'pos' : 'neg' ?>">
                                    <?= ($sv >= 0 ? '+' : '-') . $cur(abs($sv)) ?> (<?= abs($sv) < 0.01 ? 'Exact' : ($sv > 0 ? 'Surplus' : 'Short') ?>)
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <table>
                <thead>
                    <tr><th colspan="2">B. Digital, Direct Payments &amp; Business Outflows Tally</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>UPI Sales Inflow</td>
                        <td class="r pos"><?= $cur((float)($tally['ledger_upi_sales'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>Card / Bank Digital Inflow</td>
                        <td class="r pos"><?= $cur((float)($tally['ledger_card_sales'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>Total Digital Collections</td>
                        <td class="r pos"><strong><?= $cur((float)($tally['ledger_digital_total'] ?? 0)) ?></strong></td>
                    </tr>
                    <tr>
                        <td>Direct Bills Collected (<?= (int)($tally['direct_bills_count'] ?? 0) ?> Bills)</td>
                        <td class="r pos"><?= $cur((float)($tally['direct_bills_paid'] ?? 0)) ?> <small style="color:#64748b;">(Cash <?= $cur((float)($tally['direct_bills_cash'] ?? 0)) ?> / Dig <?= $cur((float)($tally['direct_bills_digital'] ?? 0)) ?>)</small></td>
                    </tr>
                    <tr>
                        <td>Production / Operating Expenses (<?= (int)($prodTot['count'] ?? 0) ?> Vouchers)</td>
                        <td class="r neg"><?= $cur((float)($tally['production_expenses_total'] ?? 0)) ?> <small style="color:#64748b;">(Paid <?= $cur((float)($tally['production_expenses_paid'] ?? 0)) ?>)</small></td>
                    </tr>
                    <tr>
                        <td>Combined Expenses (Petty + Operating)</td>
                        <td class="r neg"><strong><?= $cur((float)($tally['combined_expenses_total'] ?? 0)) ?></strong></td>
                    </tr>
                    <tr>
                        <td>Total Purchases (<?= (int)($tally['purchases_count'] ?? 0) ?> POs)</td>
                        <td class="r"><?= $cur((float)($tally['purchases_total'] ?? 0)) ?></td>
                    </tr>
                    <tr>
                        <td>Net Cash Movement (Excl. Opening Float)</td>
                        <td class="r <?= ((float)($tally['net_cash_movement'] ?? 0)) >= 0 ? 'pos' : 'neg' ?>"><?= $cur((float)($tally['net_cash_movement'] ?? 0)) ?></td>
                    </tr>
                    <tr class="tally-net">
                        <td>GRAND TOTAL COLLECTIONS (CASH + DIGITAL)</td>
                        <td class="r"><?= $cur((float)($tally['grand_gross_collections'] ?? 0)) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="sign-strip">
        <div><div class="sign-line">Prepared By (Cashier / Staff)</div></div>
        <div><div class="sign-line">Verified By (Accounts / Supervisor)</div></div>
        <div><div class="sign-line">Authorized Signatory</div></div>
    </div>
</div>

<?php if (!empty($autoPrint)): ?>
<script>
window.addEventListener('load', function() {
    setTimeout(function() { window.print(); }, 250);
});
</script>
<?php endif; ?>
</body>
</html>
