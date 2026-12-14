<?php
$esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$companyName = $sellerCompany['company_name'] ?? ($prodUnit['name'] ?? 'GRM Inventory');
$txLabels = [
    'PRODUCTION_RECEIPT'   => 'Warehouse Inward',
    'PRODUCTION_SALE'      => 'POS Bill Sale',
    'OUTWARD_DISPATCH'     => 'Outward Dispatch',
    'OUTWARD_CANCEL'       => 'Outward Cancelled',
    'QC_INSPECTION_PASSED' => 'QC / Stock Added',
    'PURCHASE_RECEIPT'     => 'Purchase / Mapping Added',
    'PURCHASE_GRN'         => 'Purchase GRN Added',
    'RETURN_RESTOCK'       => 'Customer Return Restock',
    'RETURN_DAMAGED'       => 'Return Damaged',
    'DAMAGE_QUARANTINE'    => 'Damage Quarantine',
    'INWARD_REVERSAL'      => 'Inward Reversed',
    'BILL_EDIT_REVERSAL'   => 'Bill Edit Restored',
    'BILL_DELETE_REVERSAL' => 'Bill Deleted Restored',
    'STOCK_ADJUSTMENT'     => 'Stock Adjustment',
    'INVENTORY_ADJUSTMENT' => 'Inventory Adjustment',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Ledger Report — <?= $esc($scopeLabel ?? 'Active Concern') ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 18px;
            font-size: 12px;
        }
        .toolbar {
            max-width: 1120px;
            margin: 0 auto 14px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            font-weight: 600;
            font-size: 12.5px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        .sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 24px 26px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
        }
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header-row h1 {
            margin: 0 0 4px 0;
            font-size: 19px;
            font-weight: 800;
        }
        .meta-muted { color: #475569; font-size: 11.5px; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }
        .kpi-box {
            border: 1px solid #e2e8f0;
            border-left-width: 4px;
            border-radius: 8px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .kpi-box.add { border-left-color: #16a34a; }
        .kpi-box.red { border-left-color: #dc2626; }
        .kpi-box.net { border-left-color: #2563eb; }
        .kpi-box.cnt { border-left-color: #475569; }
        .kpi-title { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 3px; }
        .kpi-val { font-size: 16px; font-weight: 800; font-family: ui-monospace, SFMono-Regular, monospace; }
        .kpi-box.add .kpi-val { color: #16a34a; }
        .kpi-box.red .kpi-val { color: #dc2626; }
        .kpi-box.net .kpi-val { color: #2563eb; }
        .filter-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 14px;
        }
        .pill {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
            text-align: left;
        }
        th {
            background: #f1f5f9;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            color: #334155;
        }
        .right { text-align: right; font-family: ui-monospace, SFMono-Regular, monospace; }
        .text-add { color: #15803d; font-weight: 700; }
        .text-red { color: #b91c1c; font-weight: 700; }
        .mono { font-family: ui-monospace, SFMono-Regular, monospace; }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 8px; max-width: none; border-radius: 0; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Stock Ledger Printable Report</strong>
            <span class="meta-muted"> · <?= (int)($summary['entry_count'] ?? count($entries ?? [])) ?> entries</span>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save PDF</button>
            <button type="button" class="btn" onclick="window.close()">Close</button>
        </div>
    </div>

    <div class="sheet">
        <div class="header-row">
            <div>
                <h1><?= $esc($companyName) ?> — Stock Ledger Report</h1>
                <div class="meta-muted">Scope: <strong><?= $esc($scopeLabel ?? 'Active Concern') ?></strong></div>
            </div>
            <div style="text-align: right;">
                <div class="meta-muted"><strong>Generated:</strong> <?= date('d M Y, h:i A') ?></div>
                <div class="meta-muted">Added (+) &amp; Reduced (-) Inventory Movements</div>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-box add">
                <div class="kpi-title">Total Added (+)</div>
                <div class="kpi-val">+<?= formatCleanNumber((float)($summary['total_added'] ?? 0), 2) ?> pcs</div>
            </div>
            <div class="kpi-box red">
                <div class="kpi-title">Total Reduced (-)</div>
                <div class="kpi-val">-<?= formatCleanNumber((float)($summary['total_reduced'] ?? 0), 2) ?> pcs</div>
            </div>
            <div class="kpi-box net">
                <div class="kpi-title">Net Movement</div>
                <?php $net = (float)($summary['net_change'] ?? 0); ?>
                <div class="kpi-val"><?= ($net > 0 ? '+' : '') . formatCleanNumber($net, 2) ?> pcs</div>
            </div>
            <div class="kpi-box cnt">
                <div class="kpi-title">Total Entries</div>
                <div class="kpi-val"><?= formatCleanNumber((int)($summary['entry_count'] ?? count($entries ?? []))) ?></div>
            </div>
        </div>

        <div class="filter-strip">
            <span class="pill">Flow: <?= !empty($filters['tx_flow']) ? $esc($filters['tx_flow']) : 'All (+ / -)' ?></span>
            <?php if (!empty($filters['tx_type'])): ?>
                <span class="pill">Action: <?= $esc($txLabels[$filters['tx_type']] ?? $filters['tx_type']) ?></span>
            <?php endif; ?>
            <?php if (!empty($filters['from_date']) || !empty($filters['to_date'])): ?>
                <span class="pill">Period: <?= $esc($filters['from_date'] ?: 'Start') ?> to <?= $esc($filters['to_date'] ?: 'Today') ?></span>
            <?php endif; ?>
            <?php if (!empty($filters['search'])): ?>
                <span class="pill">Search: <?= $esc($filters['search']) ?></span>
            <?php endif; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Date &amp; Time</th>
                    <th>Product &amp; Variant</th>
                    <th>Action / Reason</th>
                    <th>Location &amp; State</th>
                    <th class="right">Added (+)</th>
                    <th class="right">Reduced (-)</th>
                    <th class="right">Balance After</th>
                    <th>Reference &amp; Staff</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($entries)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding: 24px; color: #64748b;">No stock ledger movements match the selected filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($entries as $le):
                        $q = (float)($le['quantity'] ?? 0);
                        $tKey = strtoupper((string)($le['transaction_type'] ?? ''));
                        $actionLabel = $txLabels[$tKey] ?? ucwords(strtolower(str_replace('_', ' ', $tKey)));
                    ?>
                        <tr>
                            <td style="white-space: nowrap;">
                                <div><strong><?= $esc(date('d M Y', strtotime($le['created_at']))) ?></strong></div>
                                <div class="meta-muted mono"><?= $esc(date('h:i A', strtotime($le['created_at']))) ?></div>
                            </td>
                            <td>
                                <div><strong><?= $esc($le['product_name'] ?? 'Product') ?></strong></div>
                                <div class="meta-muted mono"><?= $esc($le['variant_code'] ?? '') ?> · <?= $esc(($le['size_name'] ?? 'STD') . ' / ' . ($le['color_name'] ?? 'STD')) ?></div>
                            </td>
                            <td><?= $esc($actionLabel) ?></td>
                            <td>
                                <div><?= $esc($le['location_name'] ?? ($le['location_type'] ?? '-')) ?></div>
                                <div class="meta-muted"><?= $esc(($le['location_type'] ?? '') . ' · ' . ($le['stock_state'] ?? '')) ?></div>
                            </td>
                            <td class="right text-add"><?= $q > 0 ? '+' . formatCleanNumber($q, 2) : '—' ?></td>
                            <td class="right text-red"><?= $q < 0 ? '-' . formatCleanNumber(abs($q), 2) : '—' ?></td>
                            <td class="right"><strong><?= formatCleanNumber((float)($le['balance_after'] ?? 0), 2) ?> pcs</strong></td>
                            <td>
                                <?php if (!empty($le['reference_type'])): ?>
                                    <div><?= $esc(ucwords(str_replace('_', ' ', $le['reference_type'])) . (!empty($le['reference_id']) ? ' #' . (int)$le['reference_id'] : '')) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($le['notes'])): ?>
                                    <div class="meta-muted"><?= $esc($le['notes']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($le['user_name'])): ?>
                                    <div class="meta-muted">By: <?= $esc($le['user_name']) ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($autoprint)): ?>
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 250));</script>
    <?php endif; ?>
</body>
</html>
