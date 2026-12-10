<?php if (!$records): ?>
    <p class="text-muted mb-0">No QR variants have been saved for this purchase invoice.</p>
<?php else: ?>
<div class="d-grid gap-3">
    <?php foreach ($records as $row):
        $variant = implode(' · ', array_filter([$row['variant_code'], $row['design_name'], $row['color'], $row['size']], static fn($part) => $part !== null && $part !== ''));
        $quantity = (string)$row['quantity'];
        $unit = trim((string)$row['unit']);
        $details = [
            'Quantity' => str_contains($quantity, '.') ? rtrim(rtrim($quantity, '0'), '.') : $quantity,
            'Unit' => match (strtoupper($unit)) {
                'PCS', 'PIECES' => 'Pieces',
                'KG', 'KGS', 'KILOGRAMS' => 'Kilograms',
                '' => '—',
                default => ucfirst(strtolower($unit)),
            },
            'HSN' => $row['hsn_code'],
            'Purchase rate' => formatCurrency((float)$row['unit_price']),
            'MRP' => formatCurrency((float)$row['mrp']),
            'Sale rate' => formatCurrency((float)$row['selling_price']),
            'Purchased' => $row['purchased_date'],
            'Expiry' => $row['expiry_date'],
            'QR batch' => $row['batch_code'],
            'Labels' => (string)(int)$row['qr_count'],
        ];
    ?>
        <article class="border rounded p-3 text-break">
            <header class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                <div>
                    <h3 class="h6 mb-1"><?= e($row['item_name']) ?></h3>
                    <?php if ($variant !== ''): ?><div class="small text-muted"><?= e($variant) ?></div><?php endif; ?>
                </div>
                <span class="badge <?= $row['stock_added'] ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' ?>">
                    Stock <?= $row['stock_added'] ? 'posted' : 'pending' ?>
                </span>
            </header>
            <dl class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-3 mb-0">
                <?php foreach ($details as $label => $value): ?>
                    <div class="col">
                        <dt class="small fw-normal text-muted"><?= e($label) ?></dt>
                        <dd class="mb-0 fw-semibold"><?= e($value ?? '—') ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
