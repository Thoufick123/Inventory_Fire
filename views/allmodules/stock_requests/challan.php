<?php
// Printable Stock Request Dispatch Challan
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
        <a href="<?= url('allmodules/stock-requests/view/' . (int)$req['id']) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to request
        </a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Challan
        </button>
    </div>

    <div class="card border p-4">
        <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h4 class="fw-bold mb-1">STOCK TRANSFER CHALLAN</h4>
                <div class="small text-muted">Reference Request: <strong><?= e($req['request_number']) ?></strong></div>
            </div>
            <div class="text-end">
                <div class="fw-bold font-monospace fs-5"><?= e($req['challan_number'] ?: $req['request_number']) ?></div>
                <div class="small text-muted">Dispatched: <?= $req['dispatched_at'] ? date('d M Y, h:i A', strtotime($req['dispatched_at'])) : '—' ?></div>
            </div>
        </div>

        <div class="row mb-4 small">
            <div class="col-6">
                <div class="text-muted fw-semibold">FROM (SUPPLYING CONCERN)</div>
                <div class="fw-bold fs-6"><?= e($req['to_module']) ?></div>
                <div>Dispatched by: <?= e($req['dispatched_by'] ?: 'Staff') ?></div>
            </div>
            <div class="col-6 text-end">
                <div class="text-muted fw-semibold">TO (REQUESTING CONCERN)</div>
                <div class="fw-bold fs-6"><?= e($req['from_module']) ?></div>
                <div>Requested by: <?= e($req['requested_by_name'] ?: 'Staff') ?></div>
            </div>
        </div>

        <table class="table table-bordered table-sm mb-4">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Product &amp; Variant</th>
                    <th class="text-end">Requested</th>
                    <th class="text-end">Dispatched</th>
                    <th class="text-end">Received</th>
                    <th class="text-end">Shortage</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $it): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($it['product_name']) ?> <?= e(trim(($it['color_name'] ?? '') . ' ' . ($it['size_name'] ?? ''))) ?></td>
                        <td class="text-end"><?= (int)$it['requested_qty'] ?></td>
                        <td class="text-end fw-bold"><?= (int)$it['dispatched_qty'] ?></td>
                        <td class="text-end"><?= (int)$it['received_qty'] ?></td>
                        <td class="text-end"><?= (int)($it['shortage_qty'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="d-flex justify-content-between small text-muted pt-3 border-top">
            <span>Status: <strong><?= e($req['status']) ?></strong></span>
            <span>Receiver Signature: ______________________</span>
        </div>
    </div>
</div>
