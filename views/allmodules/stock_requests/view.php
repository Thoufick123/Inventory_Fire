<?php
$st = strtoupper((string)($req['status'] ?? 'PENDING'));
$act = $eligibleActions ?? [];
$totalReq = (int)($req['total_requested_pieces'] ?? 0);
$totalDisp = (int)($req['dispatched_pieces'] ?? 0);
$totalRec = (int)($req['fulfilled_pieces'] ?? 0);
$totalShort = (int)($req['shortage_pieces'] ?? 0);
$totalInTransit = in_array($st, ['IN_TRANSIT', 'DISPATCHED'], true) ? max(0, $totalDisp - $totalRec - $totalShort) : 0;
$totalNeverShipped = $totalDisp > 0 ? max(0, $totalReq - $totalDisp) : 0;

$badgeMap = [
    'PENDING'               => ['bg-warning text-dark', 'bi-clock', 'Pending Review'],
    'REPLIED'               => ['bg-info-subtle text-info-emphasis border', 'bi-chat-dots', 'Replied'],
    'RECEIVED_BY_SEND_AREA' => ['bg-info text-white', 'bi-box-seam', 'Acknowledged / Ready to Dispatch'],
    'READY_FOR_DISPATCH'    => ['bg-info text-white', 'bi-box-seam', 'Ready for Dispatch'],
    'IN_TRANSIT'            => ['bg-primary text-white', 'bi-truck', 'In Transit'],
    'DISPATCHED'            => ['bg-primary text-white', 'bi-truck', 'In Transit'],
    'RECEIVED'              => ['bg-success text-white', 'bi-check2-all', 'Received'],
    'FULFILLED'             => ['bg-success text-white', 'bi-check2-all', 'Received'],
    'SHORTAGE'              => ['bg-warning-subtle text-danger border border-danger', 'bi-exclamation-triangle', 'Shortage Recorded'],
    'REJECTED'              => ['bg-danger text-white', 'bi-x-circle', 'Rejected'],
    'CANCELLED'             => ['bg-secondary text-white', 'bi-slash-circle', 'Cancelled'],
];
[$badgeCls, $badgeIcon, $badgeLabel] = $badgeMap[$st] ?? ['bg-secondary text-white', 'bi-info-circle', $st];
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <h4 class="fw-bold text-dark mb-0 font-monospace">
                    <i class="bi bi-arrow-left-right text-primary me-2"></i><?= e($req['request_number']) ?>
                </h4>
                <span class="badge <?= $badgeCls ?> px-3 py-1.5 shadow-sm">
                    <i class="bi <?= $badgeIcon ?> me-1"></i><?= e($badgeLabel) ?>
                </span>
                <?php if (!empty($req['challan_number'])): ?>
                    <span class="badge bg-dark text-white px-2.5 py-1.5 font-monospace">
                        <i class="bi bi-file-earmark-text me-1"></i>Challan: <?= e($req['challan_number']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="text-muted small">
                <strong>Requesting (Destination):</strong>
                <span class="badge bg-light text-dark border font-monospace"><?= e($req['from_module']) ?></span>
                <i class="bi bi-arrow-right mx-1"></i>
                <strong>Supplying (Source):</strong>
                <span class="badge bg-primary-subtle text-primary border font-monospace fw-bold"><?= e($req['to_module']) ?></span>
                &middot; Created <?= date('d M Y, h:i A', strtotime($req['created_at'])) ?> by <?= e($req['requested_by_name'] ?: 'Staff') ?>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= url('allmodules/stock-requests') ?>" class="btn btn-outline-secondary btn-sm fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Back to requests
            </a>
            <?php if (!empty($act['edit'])): ?>
                <a href="<?= url('allmodules/stock-requests/edit/' . (int)$req['id']) ?>" class="btn btn-outline-primary btn-sm fw-semibold">
                    <i class="bi bi-pencil me-1"></i> Edit request
                </a>
            <?php endif; ?>
            <?php if (!empty($act['challan'])): ?>
                <a href="<?= url('allmodules/stock-requests/challan/' . (int)$req['id']) ?>" target="_blank" class="btn btn-outline-dark btn-sm fw-semibold">
                    <i class="bi bi-printer me-1"></i> Print Challan
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Who Needs to Act Next Banner -->
    <div class="alert <?= in_array($st, ['RECEIVED', 'FULFILLED', 'CANCELLED', 'REJECTED'], true) ? 'alert-secondary' : ($st === 'SHORTAGE' ? 'alert-warning' : 'alert-info') ?> border-0 shadow-sm rounded-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <?php if (in_array($st, ['PENDING', 'REPLIED', 'RECEIVED_BY_SEND_AREA', 'READY_FOR_DISPATCH', 'APPROVED'], true)): ?>
                <i class="bi bi-person-exclamation me-1 fw-bold"></i>
                <strong>Next Action:</strong> <u><?= e($req['to_module']) ?></u> (Supplying Concern) — Reply, Reject, or Dispatch stock (<?= e($sourceLocation['location_name'] ?? $req['to_module']) ?>).
            <?php elseif (in_array($st, ['IN_TRANSIT', 'DISPATCHED'], true)): ?>
                <i class="bi bi-truck me-1 fw-bold"></i>
                <strong>Next Action:</strong> <u><?= e($req['from_module']) ?></u> (Receiving Concern) — Confirm actual quantities received at <?= e($destLocation['location_name'] ?? $req['from_module']) ?>.
            <?php elseif ($st === 'SHORTAGE'): ?>
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <strong>Closed with Shortage:</strong> <?= $totalRec ?> pcs received, <?= $totalShort ?> pcs short<?php if ($totalNeverShipped > 0): ?>, <?= $totalNeverShipped ?> pcs never shipped<?php endif; ?>.
            <?php elseif ($st === 'RECEIVED' || $st === 'FULFILLED'): ?>
                <i class="bi bi-check-circle-fill me-1"></i>
                <strong>Completed:</strong> All <?= $totalRec ?> dispatched pcs received<?php if ($totalNeverShipped > 0): ?> (<?= $totalNeverShipped ?> pcs never shipped)<?php endif; ?>.
            <?php elseif ($st === 'CANCELLED'): ?>
                <i class="bi bi-slash-circle-fill me-1"></i>
                <strong>Cancelled</strong> by <?= e($req['cancelled_by'] ?: 'Staff') ?>: <?= e($req['cancellation_reason'] ?: 'No reason recorded') ?>
            <?php elseif ($st === 'REJECTED'): ?>
                <i class="bi bi-x-circle-fill me-1"></i>
                <strong>Rejected</strong> by <?= e($req['rejected_by'] ?: 'Supplier') ?>: <?= e($req['rejection_reason'] ?: 'No reason recorded') ?>
            <?php endif; ?>
        </div>
        <?php if ($totalNeverShipped > 0 && in_array($st, ['IN_TRANSIT', 'DISPATCHED', 'RECEIVED', 'FULFILLED', 'SHORTAGE'], true)): ?>
            <a href="<?= url('allmodules/stock-requests/create') ?>" class="btn btn-sm btn-outline-dark fw-semibold">
                <i class="bi bi-plus-circle me-1"></i> Request Unshipped Balance (<?= $totalNeverShipped ?> pcs)
            </a>
        <?php endif; ?>
    </div>

    <!-- Summary KPI Strip -->
    <div class="row g-2 mb-4">
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small fw-semibold">Requested</span>
                <h5 class="fw-bold text-dark mb-0 mt-1"><?= number_format($totalReq) ?> pcs</h5>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small fw-semibold">Dispatched</span>
                <h5 class="fw-bold text-primary mb-0 mt-1"><?= number_format($totalDisp) ?> pcs</h5>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small fw-semibold">In Transit</span>
                <h5 class="fw-bold text-info mb-0 mt-1"><?= number_format($totalInTransit) ?> pcs</h5>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small fw-semibold">Received</span>
                <h5 class="fw-bold text-success mb-0 mt-1"><?= number_format($totalRec) ?> pcs</h5>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small fw-semibold">Shortage</span>
                <h5 class="fw-bold <?= $totalShort > 0 ? 'text-danger' : 'text-muted' ?> mb-0 mt-1"><?= number_format($totalShort) ?> pcs</h5>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small fw-semibold">Never Shipped</span>
                <h5 class="fw-bold <?= $totalNeverShipped > 0 ? 'text-warning' : 'text-muted' ?> mb-0 mt-1"><?= number_format($totalNeverShipped) ?> pcs</h5>
            </div>
        </div>
    </div>

    <!-- Line Items Table -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-boxes text-primary me-2"></i>Requested Variants &amp; Stock Movement Breakdown</h6>
                <span class="text-muted small">Source: <?= e($sourceLocation['location_name'] ?? $req['to_module']) ?> &rarr; Destination: <?= e($destLocation['location_name'] ?? $req['from_module']) ?></span>
            </div>
            <span class="badge bg-light text-dark border px-3 py-2 font-monospace">
                Required by: <?= $req['required_by_date'] ? date('d M Y', strtotime($req['required_by_date'])) : 'Immediate' ?>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Product &amp; Variant</th>
                            <th class="text-end">Requested</th>
                            <th class="text-end">Source Avail.</th>
                            <th class="text-end">Dispatched</th>
                            <th class="text-end">In Transit</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Shortage</th>
                            <th class="text-end pe-3">Never Shipped</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark"><?= e($it['product_name']) ?></div>
                                    <div class="small text-muted">
                                        <?= $it['variant_id'] ? 'V' . str_pad((string)$it['variant_id'], 4, '0', STR_PAD_LEFT) : 'Style' ?>
                                        <?= $it['color_name'] ? ' · ' . e($it['color_name']) : '' ?>
                                        <?= $it['size_name'] ? ' · ' . e($it['size_name']) : '' ?>
                                    </div>
                                </td>
                                <td class="text-end fw-bold"><?= (int)$it['requested_qty'] ?></td>
                                <td class="text-end">
                                    <span class="badge <?= (int)$it['available_stock'] >= (int)$it['requested_qty'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark' ?> border">
                                        <?= (int)$it['available_stock'] ?> pcs
                                    </span>
                                </td>
                                <td class="text-end fw-semibold text-primary"><?= (int)($it['dispatched_qty'] ?? 0) ?></td>
                                <td class="text-end fw-semibold text-info"><?= (int)($it['in_transit_qty'] ?? 0) ?></td>
                                <td class="text-end fw-semibold text-success"><?= (int)($it['received_qty'] ?? 0) ?></td>
                                <td class="text-end fw-semibold <?= (int)($it['shortage_qty'] ?? 0) > 0 ? 'text-danger' : 'text-muted' ?>"><?= (int)($it['shortage_qty'] ?? 0) ?></td>
                                <td class="text-end pe-3 fw-semibold <?= (int)($it['unshipped_qty'] ?? 0) > 0 && $totalDisp > 0 ? 'text-warning' : 'text-muted' ?>">
                                    <?= $totalDisp > 0 ? (int)$it['unshipped_qty'] : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Supplier Actions: Reply / Reject / Dispatch -->
    <?php if (!empty($act['reply']) || !empty($act['reject']) || !empty($act['dispatch'])): ?>
        <div class="card border-0 shadow-sm rounded-3 mb-4" id="dispatchSection">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="fw-bold text-primary mb-0"><i class="bi bi-truck me-2"></i>Supplying Concern Actions (<?= e($req['to_module']) ?>)</h6>
                <div class="d-flex gap-2">
                    <?php if (!empty($act['reply'])): ?>
                        <button type="button" class="btn btn-outline-info btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#replyReqModal">
                            <i class="bi bi-chat-dots me-1"></i> Reply
                        </button>
                    <?php endif; ?>
                    <?php if (!empty($act['reject'])): ?>
                        <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#rejectReqModal">
                            <i class="bi bi-x-circle me-1"></i> Reject with reason
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($act['dispatch'])): ?>
                <form method="POST" action="<?= url('allmodules/stock-requests/send-stocks/' . (int)$req['id']) ?>" class="card-body p-4">
                    <?= CSRF::field() ?>
                    <p class="small text-muted mb-3">
                        Single-shipment dispatch from <strong><?= e($sourceLocation['location_name'] ?? $req['to_module']) ?></strong>.
                        Confirm quantities below (enter <code>0</code> explicitly to skip a line). Dispatched stock moves into <strong>IN TRANSIT</strong> and issues a Challan.
                    </p>
                    <div class="table-responsive border rounded mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-3">Item</th>
                                    <th class="text-end">Requested</th>
                                    <th class="text-end">Available at Source</th>
                                    <th class="text-end pe-3" style="width: 170px;">Dispatch Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $it): ?>
                                    <?php $defaultDispatch = min((int)$it['requested_qty'], max(0, (int)$it['available_stock'])); ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><?= e($it['product_name']) ?> <span class="text-muted small"><?= e(trim(($it['color_name'] ?? '') . ' ' . ($it['size_name'] ?? ''))) ?></span></td>
                                        <td class="text-end"><?= (int)$it['requested_qty'] ?></td>
                                        <td class="text-end"><?= (int)$it['available_stock'] ?> pcs</td>
                                        <td class="pe-3">
                                            <input type="number" name="items[<?= (int)$it['id'] ?>][send_qty]" class="form-control form-control-sm text-end fw-bold"
                                                   value="<?= $defaultDispatch ?>" min="0" max="<?= (int)$it['requested_qty'] ?>" required>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold mb-1">Dispatch Notes / Vehicle / LR Ref</label>
                            <input type="text" name="dispatch_notes" class="form-control form-control-sm" placeholder="Optional dispatch remarks...">
                        </div>
                        <div class="col-md-4 text-end">
                            <button type="submit" class="btn btn-primary fw-semibold px-4">
                                <i class="bi bi-truck me-1"></i> Dispatch stock &amp; Issue Challan
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Receiver Action: Confirm Receipt -->
    <?php if (!empty($act['receive'])): ?>
        <div class="card border-0 shadow-sm rounded-3 mb-4 border-start border-4 border-success" id="receiptSection">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold text-success mb-0"><i class="bi bi-check2-circle me-2"></i>Confirm Receipt (<?= e($req['from_module']) ?>)</h6>
            </div>
            <form method="POST" action="<?= url('allmodules/stock-requests/confirm-received/' . (int)$req['id']) ?>" class="card-body p-4">
                <?= CSRF::field() ?>
                <p class="small text-muted mb-3">
                    Enter the actual physical quantities received at <strong><?= e($destLocation['location_name'] ?? $req['from_module']) ?></strong>.
                    Any difference between Dispatched and Received is recorded as a <strong>Shortage</strong>.
                </p>
                <div class="table-responsive border rounded mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th class="ps-3">Item</th>
                                <th class="text-end">In Transit</th>
                                <th class="text-end" style="width: 170px;">Actual Received</th>
                                <th class="text-end pe-3">Shortage Preview</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <?php if ((int)($it['dispatched_qty'] ?? 0) <= 0) continue; ?>
                                <tr>
                                    <td class="ps-3 fw-semibold"><?= e($it['product_name']) ?></td>
                                    <td class="text-end fw-bold text-info"><?= (int)$it['dispatched_qty'] ?></td>
                                    <td>
                                        <input type="number" name="items[<?= (int)$it['id'] ?>][received_qty]"
                                               class="form-control form-control-sm text-end fw-bold sr-rec-input"
                                               data-dispatched="<?= (int)$it['dispatched_qty'] ?>"
                                               data-short-target="short-prev-<?= (int)$it['id'] ?>"
                                               value="<?= (int)$it['dispatched_qty'] ?>" min="0" max="<?= (int)$it['dispatched_qty'] ?>" required>
                                    </td>
                                    <td class="text-end pe-3 fw-bold text-muted" id="short-prev-<?= (int)$it['id'] ?>">0 pcs</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold mb-1">Receiving Notes</label>
                        <input type="text" name="receiving_notes" class="form-control form-control-sm" placeholder="Note any transit damage or missing pieces...">
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="submit" class="btn btn-success fw-semibold px-4">
                            <i class="bi bi-check2-all me-1"></i> Confirm receipt
                        </button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Separated Lifecycle / Closure Controls -->
    <?php if (!empty($act['cancel']) || !empty($act['reopen']) || !empty($act['delete'])): ?>
        <div class="card border border-danger-subtle shadow-xs rounded-3 mb-4 bg-light">
            <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    <strong>Request Lifecycle Controls</strong> — Cancellation, Reopening, and Permanent Deletion are separated from routine dispatch/receipt actions.
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if (!empty($act['cancel'])): ?>
                        <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#cancelReqModal">
                            <i class="bi bi-slash-circle me-1"></i> Cancel request
                        </button>
                    <?php endif; ?>
                    <?php if (!empty($act['reopen'])): ?>
                        <form method="POST" action="<?= url('allmodules/stock-requests/reopen/' . (int)$req['id']) ?>" class="d-inline" onsubmit="return confirm('Reopen this closed request to PENDING? Earlier cancellation/rejection history will be preserved.');">
                            <?= CSRF::field() ?>
                            <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reopen request
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if (!empty($act['delete'])): ?>
                        <form method="POST" action="<?= url('allmodules/stock-requests/delete/' . (int)$req['id']) ?>" class="d-inline" onsubmit="return confirm('Delete permanently? This action removes the closed request record and cannot be undone.');">
                            <?= CSRF::field() ?>
                            <button type="submit" class="btn btn-danger btn-sm fw-semibold">
                                <i class="bi bi-trash me-1"></i> Delete permanently
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Audit History & Notes -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-2.5 px-3">
            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Audit Trail &amp; Notes</h6>
        </div>
        <div class="card-body p-3">
            <?php if (!empty($auditHistory)): ?>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach (array_reverse($auditHistory) as $ev): ?>
                        <li class="list-group-item px-0 py-2 small d-flex justify-content-between flex-wrap gap-2">
                            <div>
                                <span class="badge bg-light text-dark border me-1"><?= e($ev['event'] ?? '') ?></span>
                                <strong><?= e($ev['actor'] ?? '') ?></strong>
                                <?php if (!empty($ev['detail'])): ?>
                                    — <span class="text-muted"><?= e($ev['detail']) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="text-muted font-monospace"><?= e($ev['at'] ?? '') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if (!empty($req['notes'])): ?>
                <pre class="bg-light p-3 rounded border small mb-0" style="white-space: pre-wrap;"><?= e($req['notes']) ?></pre>
            <?php else: ?>
                <div class="text-muted small">No movement notes recorded yet.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Reply Modal -->
<?php if (!empty($act['reply'])): ?>
<div class="modal fade" id="replyReqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= url('allmodules/stock-requests/reply/' . (int)$req['id']) ?>" class="modal-content">
            <?= CSRF::field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Reply to Stock Request</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Reply Message <span class="text-danger">*</span></label>
                <textarea name="reply_note" class="form-control" rows="3" required placeholder="e.g. Stock is packed and will be dispatched today evening."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Save reply</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Reject Modal -->
<?php if (!empty($act['reject'])): ?>
<div class="modal fade" id="rejectReqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= url('allmodules/stock-requests/reject/' . (int)$req['id']) ?>" class="modal-content">
            <?= CSRF::field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger">Reject Stock Request</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Rejecting closes this request without moving any stock.</p>
                <label class="form-label small fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Specify why this request cannot be fulfilled..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-danger btn-sm fw-semibold">Confirm rejection</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Cancel Request Modal -->
<?php if (!empty($act['cancel'])): ?>
<div class="modal fade" id="cancelReqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" action="<?= url('allmodules/stock-requests/cancel/' . (int)$req['id']) ?>" class="modal-content">
            <?= CSRF::field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger"><i class="bi bi-slash-circle me-1"></i>Cancel Stock Request <?= e($req['request_number']) ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if ($totalInTransit > 0): ?>
                    <div class="alert alert-warning small">
                        <strong>In-Transit Reversal:</strong> Cancelling will return the following outstanding in-transit quantities back to available stock at <strong><?= e($sourceLocation['location_name'] ?? $req['to_module']) ?></strong>:
                    </div>
                    <ul class="list-group list-group-flush mb-3 small">
                        <?php foreach ($items as $it): ?>
                            <?php if ((int)($it['in_transit_qty'] ?? 0) <= 0) continue; ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= e($it['product_name']) ?></span>
                                <strong class="text-primary">+<?= (int)$it['in_transit_qty'] ?> pcs returning to <?= e($sourceLocation['location_name'] ?? $req['to_module']) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="alert alert-light border small">
                        Cancelling closes this request as <strong>CANCELLED</strong> and retains its record in history. No stock was moved.
                    </div>
                <?php endif; ?>
                <label class="form-label small fw-semibold">Cancellation Reason <span class="text-danger">*</span></label>
                <textarea name="cancellation_reason" class="form-control" rows="2" required placeholder="Explain why this request is being cancelled..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Keep active</button>
                <button type="submit" class="btn btn-danger btn-sm fw-semibold">Confirm cancellation</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.querySelectorAll('.sr-rec-input').forEach(inp => {
    inp.addEventListener('input', () => {
        const disp = parseInt(inp.dataset.dispatched || '0', 10);
        const rec = Math.max(0, Math.min(disp, parseInt(inp.value || '0', 10) || 0));
        const shortQty = Math.max(0, disp - rec);
        const target = document.getElementById(inp.dataset.shortTarget);
        if (target) {
            target.textContent = `${shortQty} pcs`;
            target.className = 'text-end pe-3 fw-bold ' + (shortQty > 0 ? 'text-danger' : 'text-muted');
        }
    });
});
</script>
