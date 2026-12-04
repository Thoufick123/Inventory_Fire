<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Status Finder Report - <?= e($data['code'] ?? '') ?></title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; font-size: 12px; margin: 0; padding: 18px; background: #fff; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #cbd5e1; }
        .btn-print { background: #1e293b; color: #fff; border: 0; padding: 8px 14px; border-radius: 6px; font-weight: 700; cursor: pointer; font-size: 12px; }
        .btn-csv { background: #0f766e; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 6px; font-weight: 700; font-size: 12px; margin-left: 6px; }
        .hero { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 14px; }
        .hero-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
        .title { font-size: 18px; font-weight: 800; color: #0f172a; margin: 4px 0; }
        .meta { font-size: 11px; color: #475569; }
        .pill { display: inline-block; padding: 3px 8px; border-radius: 999px; font-size: 10px; font-weight: 700; text-transform: uppercase; background: #e2e8f0; color: #0f172a; }
        .hsn-pill { background: #dbeafe; color: #1d4ed8; }
        .kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 10px; }
        .kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 7px 9px; }
        .kpi-label { font-size: 10px; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .kpi-val { font-size: 13px; font-weight: 800; color: #0f172a; margin-top: 2px; }
        h3 { font-size: 12px; text-transform: uppercase; letter-spacing: .5px; color: #334155; margin: 14px 0 6px; border-left: 3px solid #2563eb; padding-left: 8px; }
        .attr-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
        .attr { border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 8px; background: #fff; }
        .attr-k { font-size: 9px; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .attr-v { font-size: 11.5px; color: #0f172a; font-weight: 700; margin-top: 2px; word-break: break-word; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 11px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 7px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: 700; color: #334155; }
        .text-end { text-align: right; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none !important; }
        }
    </style>
</head>
<body>
<?php
$details = $data['details'] ?? [];
$summary = $data['summary'] ?? [];
$locations = $data['stock_locations'] ?? [];
$lots = $data['lots'] ?? [];
$sales = $data['customer_sales'] ?? [];
$timeline = $data['timeline'] ?? [];
$hsnLabel = $details['HSN Code'] ?? ($details['HSN / GST'] ?? 'Not Set');
?>
<div class="toolbar">
    <div class="meta">Generated on <?= e($generatedAt ?? date('d M Y, h:i A')) ?> by <?= e($generatedBy ?? 'Admin') ?></div>
    <div>
        <button class="btn-print" onclick="window.print()">Print / Save as PDF</button>
        <a class="btn-csv" href="<?= url('api/qr/status-finder/export?code=' . urlencode((string)($data['code'] ?? '')) . '&format=CSV') ?>">Download CSV</a>
    </div>
</div>

<div class="hero">
    <div class="hero-top">
        <div>
            <span class="pill"><?= e($data['item_type'] ?? 'ITEM') ?></span>
            <span class="pill"><?= e($data['current_status'] ?? 'ACTIVE') ?></span>
            <span class="pill hsn-pill">HSN: <?= e($hsnLabel) ?></span>
            <div class="title"><?= e($data['item_title'] ?? 'Item') ?></div>
            <div class="meta"><strong>Scanned Code:</strong> <?= e($data['code'] ?? '') ?> &nbsp;|&nbsp; <strong>Current Location:</strong> <?= e($data['current_location'] ?? '—') ?></div>
        </div>
    </div>
    <?php if (!empty($summary)): ?>
    <div class="kpi-row">
        <div class="kpi"><div class="kpi-label">Available Stock</div><div class="kpi-val"><?= e($summary['available_stock'] ?? '—') ?></div></div>
        <div class="kpi"><div class="kpi-label">MRP</div><div class="kpi-val"><?= e($summary['mrp'] ?? '—') ?></div></div>
        <div class="kpi"><div class="kpi-label">Selling Price</div><div class="kpi-val"><?= e($summary['selling_price'] ?? '—') ?></div></div>
        <div class="kpi"><div class="kpi-label">Total Sold</div><div class="kpi-val"><?= e($summary['total_sold'] ?? '0 pcs') ?></div></div>
    </div>
    <?php endif; ?>
</div>

<?php if (!empty($details)): ?>
<h3>Scanned Item Attributes</h3>
<div class="attr-grid">
    <?php foreach ($details as $k => $v): ?>
    <div class="attr">
        <div class="attr-k"><?= e($k) ?></div>
        <div class="attr-v"><?= e($v) ?></div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($locations)): ?>
<h3>Stock By Location</h3>
<table>
    <thead><tr><th>Location</th><th>Type</th><th>State</th><th class="text-end">Quantity</th></tr></thead>
    <tbody>
        <?php foreach ($locations as $loc): ?>
        <tr>
            <td><?= e($loc['location_name'] ?? '—') ?></td>
            <td><?= e($loc['location_type'] ?? '—') ?></td>
            <td><?= e($loc['stock_state'] ?? 'AVAILABLE') ?></td>
            <td class="text-end"><?= e($loc['quantity'] ?? 0) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php if (!empty($lots)): ?>
<h3>Purchased Lots & Expiry Tracking</h3>
<table>
    <thead><tr><th>Lot / Tag</th><th>Location</th><th>Purchased</th><th>Expiry</th><th class="text-end">Available</th></tr></thead>
    <tbody>
        <?php foreach ($lots as $lot): ?>
        <tr>
            <td><?= e($lot['lot_reference'] ?? 'LOT') ?></td>
            <td><?= e($lot['location_name'] ?? '—') ?></td>
            <td><?= e($lot['purchased_date_display'] ?? ($lot['purchased_date'] ?? '—')) ?></td>
            <td><?= e($lot['expiry_date_display'] ?? ($lot['expiry_date'] ?? '—')) ?></td>
            <td class="text-end"><?= e($lot['quantity'] ?? 0) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<h3>Customer Purchase Log (<?= count($sales) ?>)</h3>
<table>
    <thead>
        <tr>
            <th>Bill #</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Phone / GSTIN</th>
            <th>HSN</th>
            <th class="text-end">Qty</th>
            <th class="text-end">Rate</th>
            <th class="text-end">Total</th>
            <th>Payment</th>
            <th>Tags / Concern</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($sales)): ?>
        <tr><td colspan="10">No customer purchases recorded for this item yet.</td></tr>
        <?php else: foreach ($sales as $s): ?>
        <tr>
            <td><strong>#<?= e($s['bill_number'] ?? '') ?></strong></td>
            <td><?= e($s['bill_date_display'] ?? ($s['bill_date'] ?? '—')) ?></td>
            <td><?= e($s['customer_name'] ?? 'Customer') ?><?= !empty($s['company_name']) ? '<br><small>' . e($s['company_name']) . '</small>' : '' ?></td>
            <td><?= e($s['customer_phone'] ?: '—') ?><?= !empty($s['customer_gstin']) ? '<br><small>GST: ' . e($s['customer_gstin']) . '</small>' : '' ?></td>
            <td><?= e($s['hsn_code'] ?: $hsnLabel) ?></td>
            <td class="text-end"><?= (int)($s['quantity'] ?? 0) ?></td>
            <td class="text-end">₹<?= number_format((float)($s['unit_price'] ?? 0), 2) ?></td>
            <td class="text-end"><strong>₹<?= number_format((float)($s['total_amount'] ?? 0), 2) ?></strong></td>
            <td><?= e(($s['payment_method'] ?? 'CASH') . ' / ' . ($s['payment_status'] ?? 'PAID')) ?></td>
            <td><?= e($s['concern_name'] ?: '—') ?><?= !empty($s['tag_codes']) ? '<br><small>Tags: ' . e($s['tag_codes']) . '</small>' : '' ?></td>
        </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>

<?php if (!empty($timeline)): ?>
<h3>Complete Lifecycle History (<?= count($timeline) ?> Steps)</h3>
<table>
    <thead><tr><th>#</th><th>Timestamp</th><th>Stage</th><th>Event</th><th>Location</th><th>Details</th></tr></thead>
    <tbody>
        <?php foreach ($timeline as $idx => $ev): ?>
        <tr>
            <td><?= $idx + 1 ?></td>
            <td><?= e($ev['timestamp'] ?? '—') ?></td>
            <td><?= e($ev['badge'] ?? ($ev['stage'] ?? '')) ?></td>
            <td><strong><?= e($ev['title'] ?? '') ?></strong></td>
            <td><?= e($ev['location'] ?? '—') ?></td>
            <td><?= e($ev['description'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 350);
});
</script>
</body>
</html>
