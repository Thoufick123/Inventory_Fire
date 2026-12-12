<?php if (!$records): ?>
    <p class="text-muted mb-0">No QR variants have been saved for this purchase invoice.</p>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px; white-space: nowrap;">
        <thead class="table-light small text-uppercase text-secondary">
            <tr>
                <th class="text-center">SL. NO</th>
                <th>ITEM NAME</th>
                <th>DESIGN</th>
                <th>COLOR</th>
                <th>SIZE</th>
                <th>HSN</th>
                <th class="text-end">QTY</th>
                <th>UNIT</th>
                <th class="text-end">PURCHASE RATE</th>
                <th class="text-end">MRP RATE</th>
                <th class="text-end">SALE RATE</th>
                <th>PURCHASED DATE</th>
                <th>EXPIRY DATE</th>
                <th>QR / STOCK</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $idx => $row):
                $quantity = (string)$row['quantity'];
                $qtyDisplay = str_contains($quantity, '.') ? rtrim(rtrim($quantity, '0'), '.') : $quantity;
                $unit = trim((string)$row['unit']);
                $unitDisplay = match (strtoupper($unit)) {
                    'PCS', 'PIECES' => 'PIECES',
                    'KG', 'KGS', 'KILOGRAMS' => 'KILOGRAMS',
                    '' => '—',
                    default => strtoupper($unit),
                };
            ?>
                <tr>
                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                    <td>
                        <strong class="text-dark"><?= e($row['item_name']) ?></strong>
                        <?php if (!empty($row['variant_code'])): ?>
                            <span class="badge bg-light text-secondary border ms-1 font-monospace" style="font-size: 11px;"><?= e($row['variant_code']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($row['design_name'] ?: '—') ?></td>
                    <td><?= e($row['color'] ?: '—') ?></td>
                    <td class="fw-semibold"><?= e($row['size'] ?: '—') ?></td>
                    <td><?= e($row['hsn_code'] ?: '—') ?></td>
                    <td class="text-end fw-bold"><?= e($qtyDisplay) ?></td>
                    <td><?= e($unitDisplay) ?></td>
                    <td class="text-end font-monospace"><?= e(formatCurrency((float)$row['unit_price'])) ?></td>
                    <td class="text-end font-monospace text-success fw-semibold"><?= e(formatCurrency((float)$row['mrp'])) ?></td>
                    <td class="text-end font-monospace text-success fw-semibold"><?= e(formatCurrency((float)$row['selling_price'])) ?></td>
                    <td><?= !empty($row['purchased_date']) ? e(date('d M Y', strtotime($row['purchased_date']))) : '—' ?></td>
                    <td><?= !empty($row['expiry_date']) ? e(date('d M Y', strtotime($row['expiry_date']))) : '—' ?></td>
                    <td>
                        <?php if ($row['stock_added']): ?>
                            <span class="badge bg-success text-white rounded-pill px-2 py-1"><i class="bi bi-check-circle me-1"></i>Stocked</span>
                        <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis border rounded-pill px-2 py-1">Pending</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
