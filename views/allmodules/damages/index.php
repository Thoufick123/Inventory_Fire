<div class="page-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
        <div>
            <h2 class="mb-0"><i class="bi bi-exclamation-octagon me-2 text-danger"></i>Fabric &amp; Roll Damages</h2>
            </div>
        <div class="d-flex gap-2 align-items-center ms-auto">
            <?php if (hasPermission('damages', 'create')): ?>
            <button type="button" class="btn btn-outline-dark shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#damageOutwardModal">
                <i class="bi bi-truck me-1"></i> Damage Outward
            </button>
            <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#reportDamageModal">
                <i class="bi bi-plus-circle me-1"></i> Report Roll Damage
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- KPI Stats Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-danger border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Damaged Rolls</div>
                    <div class="fw-bold text-danger fs-3 mt-1"><?= number_format($stats['total_damaged_records']) ?> <span class="fs-6 fw-normal text-muted">records</span></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i><?= number_format($stats['total_damaged_weight'], 2) ?> kg total
                    </div>
                </div>
                <div class="bg-danger-subtle text-danger revenue-kpi-icon">
                    <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Estimated Loss Value</div>
                    <div class="fw-bold text-warning-emphasis fs-3 mt-1"><?= formatCurrency((float)($stats['total_loss_amount'])) ?></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-currency-rupee text-warning me-1"></i><?= $stats['count_logged'] ?> pending action
                    </div>
                </div>
                <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                    <i class="bi bi-currency-rupee fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Returns / Claims</div>
                    <div class="fw-bold text-info-emphasis fs-3 mt-1"><?= number_format($stats['count_return_initiated']) ?> <span class="fs-6 fw-normal text-muted">in transit</span></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-arrow-left-right text-info me-1"></i><?= $stats['count_replacement'] ?> replacements
                    </div>
                </div>
                <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon">
                    <i class="bi bi-arrow-left-right fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Refunds Recovered</div>
                    <div class="fw-bold text-success fs-3 mt-1"><?= formatCurrency((float)($stats['total_refund_received'])) ?></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-check2-circle text-success me-1"></i><?= $stats['count_refunded'] ?> debit claims
                    </div>
                </div>
                <div class="bg-success-subtle text-success revenue-kpi-icon">
                    <i class="bi bi-check2-circle fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters & Search Card -->
<div class="card shadow-sm border mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= url('production/damages') ?>" class="row g-2 align-items-center">
            <div class="col-md-3">
                <div class="input-group" style="height: 38px;">
                    <span class="input-group-text bg-white text-muted border-end-0 ps-3 pe-2" style="height: 38px; border-color: #cbd5e1; border-radius: 8px 0 0 8px;">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="search" id="damageSearchInput" class="form-control border-start-0 ps-1" style="height: 38px; border-color: #cbd5e1; border-radius: 0 8px 8px 0; font-size: 0.875rem;" placeholder="Search damage #, roll, supplier..." value="<?= e($search) ?>" autocomplete="off">
                </div>
            </div>
            <div class="col-md-3">
                <select name="seller_id" class="form-select" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem; color: #334155;" onchange="this.form.submit()">
                    <option value="">-- All Material Sellers --</option>
                    <?php foreach ($sellers as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $sellerId == $s['id'] ? 'selected' : '' ?>>
                            <?= e($s['name']) ?><?= !empty($s['company']) ? ' (' . e($s['company']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="reason" class="form-select" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem; color: #334155;" onchange="this.form.submit()">
                    <option value="">-- All Defect Reasons --</option>
                    <?php foreach ($damageReasons as $damageReasonOption): ?>
                        <?php $reasonValue = $damageReasonOption['damage_reason']; ?>
                        <option value="<?= e($reasonValue) ?>" <?= $reason === $reasonValue ? 'selected' : '' ?>><?= e($reasonValue) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem; color: #334155;" onchange="this.form.submit()">
                    <option value="">-- All Statuses --</option>
                    <option value="LOGGED" <?= $status === 'LOGGED' ? 'selected' : '' ?>>Logged (Pending Action)</option>
                    <option value="RETURN_INITIATED" <?= $status === 'RETURN_INITIATED' ? 'selected' : '' ?>>Return Initiated</option>
                    <option value="RETURNED_TO_SELLER" <?= $status === 'RETURNED_TO_SELLER' ? 'selected' : '' ?>>Returned to Supplier</option>
                    <option value="REFUND_RECEIVED" <?= $status === 'REFUND_RECEIVED' ? 'selected' : '' ?>>Refund Received</option>
                    <option value="REPLACEMENT_RECEIVED" <?= $status === 'REPLACEMENT_RECEIVED' ? 'selected' : '' ?>>Replacement Received</option>
                    <option value="REPLACEMENT_THIRD_PARTY" <?= $status === 'REPLACEMENT_THIRD_PARTY' ? 'selected' : '' ?>>Replacement Third Party</option>
                    <option value="CLOSED" <?= $status === 'CLOSED' ? 'selected' : '' ?>>Closed / Resolved</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1 d-inline-flex align-items-center justify-content-center fw-semibold px-3" style="height: 38px; border-radius: 8px; font-size: 0.875rem; gap: 6px;">
                    <i class="bi bi-funnel"></i>
                    <span>Filter</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Damage Records Table Card -->
<div class="card shadow-sm border mb-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h5 class="card-title mb-0 fw-bold">
            <i class="bi bi-list-check me-2 text-danger"></i>Fabric Roll Damage Log (<?= count($damages) ?>)
        </h5>
        <span class="text-muted small">Damaged roll weights are automatically deducted from production programs</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($damages)): ?>
            <div class="text-center py-5 text-muted">
                <div class="d-inline-flex p-3 rounded-circle bg-light mb-2">
                    <i class="bi bi-shield-check fs-1 text-success"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">No Fabric Damages Recorded</h5>
                <p class="text-muted small mb-0">No fabric rolls match your filter criteria or have reported defect issues.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="damagesTable" style="font-size: 13px;">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Damage # &amp; Date</th>
                            <th>Supplier &amp; Lot</th>
                            <th>Roll Details</th>
                            <th>Defect Reason &amp; Notes</th>
                            <th class="text-end">Damaged Qty / Wt</th>
                            <th class="text-end">Loss Valuation</th>
                            <th class="text-center">Resolution &amp; Status</th>
                            <th>Concern</th>
                            <th class="text-center" style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($damages as $d): ?>
                            <tr class="damage-row">
                                <!-- Damage Number & Date -->
                                <td>
                                    <span class="badge bg-dark font-monospace fs-7 px-2 py-1"><?= e($d['damage_number']) ?></span>
                                    <div class="text-muted small mt-1">
                                        <i class="bi bi-clock me-1"></i><?= date('d M Y, h:i A', strtotime($d['created_at'])) ?>
                                    </div>
                                    <small class="text-muted d-block">By: <?= e($d['reported_by_name'] ?? 'Staff') ?></small>
                                </td>

                                <!-- Supplier & Mill / Origin -->
                                <td>
                                    <?php if (!empty($d['seller_name'])): ?>
                                        <a href="<?= url('production/sellers/view/' . $d['seller_id']) ?>" class="fw-bold text-decoration-none text-dark d-block">
                                            <?= e($d['seller_name']) ?>
                                        </a>
                                        <?php if (!empty($d['seller_company'])): ?>
                                            <small class="text-muted"><i class="bi bi-building me-1"></i><?= e($d['seller_company']) ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary border"><i class="bi bi-box-seam me-1"></i>Finished Garment</span>
                                        <small class="text-muted d-block mt-0.5">Own Production</small>
                                    <?php endif; ?>
                                </td>

                                <!-- Roll / Product Details, Photo & QR Code -->
                                <td>
                                    <?php 
                                        $isSupplyDamage = (bool)preg_match('/^SP\d+/i', (string)($d['qr_code'] ?? ''));
                                        $isProductDamage = $isSupplyDamage || (($d['item_type'] ?? '') === 'PRODUCT' || !empty($d['product_id']) || !empty($d['variant_id']) || empty($d['seller_roll_id']));
                                        $qrCodeVal = !empty($d['qr_code']) ? $d['qr_code'] : (!empty($d['roll_qr_code']) ? $d['roll_qr_code'] : (!empty($d['roll_start_code']) ? $d['roll_start_code'] : ($d['roll_number'] ?? 'QR')));
                                        $displayName = $isProductDamage ? (!empty($d['product_name']) ? $d['product_name'] : ($d['catalog_product_name'] ?: ($isSupplyDamage ? 'Garment Supply' : 'Garment Product'))) : ($d['roll_number'] ?: 'Fabric Roll');
                                        $supplierOrOrigin = !empty($d['seller_company']) ? $d['seller_company'] : (!empty($d['seller_name']) ? $d['seller_name'] : 'Production Floor');
                                    ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <!-- Scannable QR Code Thumbnail -->
                                        <div class="damage-qr-thumb position-relative" style="width: 46px; height: 46px; background: #fff; border: 1.5px solid #0f172a; border-radius: 6px; padding: 2px; display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;" title="Click to view & scan Damaged Item QR Code" onclick="showDamageQrModal('<?= e($d['damage_number']) ?>', '<?= e($qrCodeVal) ?>', '<?= e(addslashes($displayName)) ?>', '<?= e(addslashes($d['damage_reason'])) ?>', '<?= number_format($d['damaged_weight'], 2) ?> kg', '<?= e(addslashes($supplierOrOrigin)) ?>')">
                                            <div id="damage-qr-<?= $d['id'] ?>" class="damage-qr-canvas" data-qr="<?= e($qrCodeVal) ?>" style="width: 40px; height: 40px;"></div>
                                        </div>

                                        <div>
                                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                <span class="fw-bold text-dark fs-7"><?= e($displayName) ?></span>
                                                <span class="badge bg-danger text-white font-monospace" style="font-size: 10px; cursor: pointer;" title="Quarantined Damage QR - Click to inspect" onclick="showDamageQrModal('<?= e($d['damage_number']) ?>', '<?= e($qrCodeVal) ?>', '<?= e(addslashes($displayName)) ?>', '<?= e(addslashes($d['damage_reason'])) ?>', '<?= number_format($d['damaged_weight'], 2) ?> kg', '<?= e(addslashes($supplierOrOrigin)) ?>')">
                                                    <i class="bi bi-qr-code me-1"></i><?= e($qrCodeVal) ?>
                                                </span>
                                            </div>
                                            <div class="d-flex gap-1 flex-wrap mt-1">
                                                <?php if ($isProductDamage): ?>
                                                    <?php if (!empty($d['variant_size_name'])): ?>
                                                        <span class="badge bg-light text-dark border px-1">Size: <?= e($d['variant_size_name']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($d['variant_color_name'])): ?>
                                                        <span class="badge bg-info-subtle text-info border px-1"><?= e($d['variant_color_name']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($d['variant_sku'])): ?>
                                                        <span class="badge bg-secondary-subtle text-secondary border px-1"><?= e($d['variant_sku']) ?></span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <?php if (!empty($d['roll_color'])): ?>
                                                        <span class="badge bg-info-subtle text-info border px-1"><?= e($d['roll_color']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($d['roll_design'])): ?>
                                                        <span class="badge bg-warning-subtle text-warning border px-1"><?= e($d['roll_design']) ?></span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <?php if (!empty($d['photo_url'])): ?>
                                                    <a href="<?= uploadUrl($d['photo_url']) ?>" target="_blank" class="badge bg-light text-secondary border text-decoration-none px-1" title="View Defect Photo">
                                                        <i class="bi bi-image me-1"></i>Photo
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Defect Reason & Notes -->
                                <td>
                                    <span class="badge bg-danger-subtle text-danger border fw-bold mb-1 d-inline-block">
                                        <i class="bi bi-exclamation-diamond me-1"></i><?= e($d['damage_reason']) ?>
                                    </span>
                                    <?php if (!empty($d['defect_notes'])): ?>
                                        <div class="small text-muted text-wrap" style="max-width: 240px; line-height: 1.2;">
                                            <?= e($d['defect_notes']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Damaged Qty & Weight -->
                                <td class="text-end">
                                    <?php if ($isSupplyDamage): ?>
                                        <div class="fw-bold text-dark"><?= (int)$d['damaged_quantity'] ?> Pc(s)</div>
                                        <small class="text-muted">Supply Item</small>
                                    <?php else: ?>
                                        <div class="fw-bold text-danger"><?= number_format($d['damaged_weight'], 2) ?> kg</div>
                                        <small class="text-muted"><?= (int)$d['damaged_quantity'] ?> <?= $isProductDamage ? 'Pc(s)' : 'Roll(s)' ?></small>
                                    <?php endif; ?>
                                </td>

                                <!-- Loss Valuation -->
                                <td class="text-end">
                                    <div class="fw-bold text-dark fs-7">₹ <?= number_format($d['loss_amount'], 2) ?></div>
                                    <?php if ($d['refund_amount'] > 0 && !in_array($d['status'] ?? '', ['REPLACEMENT_RECEIVED', 'REPLACEMENT_THIRD_PARTY'], true) && !in_array($d['resolution_type'] ?? '', ['SUPPLIER_REPLACEMENT', 'SUPPLIER_REPLACEMENT_THIRD_PARTY'], true)): ?>
                                        <small class="text-success fw-semibold d-block">
                                            <i class="bi bi-check-all me-1"></i><?= formatCurrency((float)($d['refund_amount'])) ?> Refunded
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <!-- Status & Resolution -->
                                <td class="text-center">
                                    <?php
                                    $statusBadgeClass = match($d['status']) {
                                        'LOGGED'               => 'bg-danger-subtle text-danger border-danger-subtle',
                                        'RETURN_INITIATED'     => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                        'RETURNED_TO_SELLER'   => 'bg-info-subtle text-info border-info-subtle',
                                        'REFUND_RECEIVED'      => 'bg-success-subtle text-success border-success-subtle',
                                        'REPLACEMENT_RECEIVED' => 'bg-primary-subtle text-primary border-primary-subtle',
                                        'REPLACEMENT_THIRD_PARTY' => 'bg-primary-subtle text-primary border-primary-subtle',
                                        'CLOSED'               => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                        default                => 'bg-light text-dark border'
                                    };
                                    $statusLabel = match($d['status']) {
                                        'LOGGED'               => 'Logged (Pending)',
                                        'RETURN_INITIATED'     => 'Return Initiated',
                                        'RETURNED_TO_SELLER'   => 'Returned to Supplier',
                                        'REFUND_RECEIVED'      => 'Refund / Debit Claimed',
                                        'REPLACEMENT_RECEIVED' => 'Replacement Received',
                                        'REPLACEMENT_THIRD_PARTY' => 'Replacement Third Party',
                                        'CLOSED'               => 'Closed / Resolved',
                                        default                => $d['status']
                                    };
                                    ?>
                                    <span class="badge <?= $statusBadgeClass ?> px-2 py-1 mb-1 d-inline-block">
                                        <?= $statusLabel ?>
                                    </span>
                                    <?php if (!empty($d['debit_note_number'])): ?>
                                        <small class="text-muted d-block font-monospace">DN: <?= e($d['debit_note_number']) ?></small>
                                    <?php endif; ?>
                                    <?php if (!empty($d['replacement_roll_number']) || !empty($d['replacement_roll_code'])): ?>
                                        <small class="text-primary d-block font-monospace">Repl: <?= e($d['replacement_roll_code'] ?? $d['replacement_roll_number']) ?></small>
                                    <?php endif; ?>
                                </td>

                                <!-- Concern -->
                                <td><?= renderConcernBadge($d) ?></td>

                                <!-- Actions -->
                                <td class="text-center text-nowrap">
                                    <div class="action-btns-group justify-content-center">
                                        <a href="<?= url('production/damages/view/' . $d['id']) ?>" class="btn btn-action-icon btn-outline-info" title="View Damage Details" aria-label="View Damage Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if (hasPermission('damages', 'edit')): ?>
                                        <button type="button" class="btn btn-action-icon btn-outline-primary" title="Edit Damage Record" aria-label="Edit Damage Record" onclick='openEditDamageModal(<?= json_encode($d) ?>)'>
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-action-icon btn-outline-success" title="Resolve Damage" aria-label="Resolve Damage" onclick='openResolveModal(<?= json_encode($d) ?>)'>
                                            <i class="bi bi-patch-check"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php if (hasPermission('damages', 'delete')): ?>
                                        <button type="button" class="btn btn-action-icon btn-outline-danger" title="Delete Damage Record" aria-label="Delete Damage Record" onclick="confirmDeleteDamage('<?= url('production/damages/delete/' . $d['id']) ?>', '<?= e(addslashes($d['damage_number'])) ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- Pagination Controls Footer -->
            <div class="card-footer bg-white py-3 px-3 px-md-4 border-top d-flex align-items-center justify-content-between flex-wrap gap-3" id="damagesPaginationFooter">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <span class="small text-muted fw-medium" id="damagesPageInfo">
                        Showing 1 to <?= min(10, count($damages)) ?> of <?= count($damages) ?> records
                    </span>
                    <div class="d-flex align-items-center gap-2">
                        <label class="small text-muted mb-0 fw-medium">Show:</label>
                        <select id="damagesPageSizeSelect" class="form-select form-select-sm" style="width: auto; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #334155; padding-left: 0.75rem; padding-right: 2rem;">
                            <option value="10" selected>10 per page</option>
                            <option value="25">25 per page</option>
                            <option value="50">50 per page</option>
                            <option value="100">100 per page</option>
                            <option value="all">All</option>
                        </select>
                    </div>
                </div>
                <nav aria-label="Damages Pagination">
                    <ul class="pagination pagination-modern mb-0" id="damagesPaginationList">
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- 1. Report Damage Modal -->
<div class="modal fade" id="reportDamageModal" tabindex="-1" aria-hidden="true" style="overflow-y: auto;">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-danger">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Report Damage / Defect (Rolls &amp; Finished Products)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('production/damages/store') ?>" enctype="multipart/form-data" id="reportDamageForm">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <?php $concernSelectColClass = 'col-12'; $concernSelectId = 'adminConcernDamage'; include BASE_PATH . '/views/partials/admin_concern_select.php'; unset($concernSelectId); ?>
                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3 border">
                                <!-- Scan Target Options Switcher: Both Roll and Variant -->
                                <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                                    <label class="form-label fw-bold mb-0 text-dark">
                                        <i class="bi bi-upc-scan text-primary me-1"></i>Scan Options:
                                    </label>
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Scan QR Target Options">
                                        <button type="button" class="btn btn-outline-primary active fw-semibold" id="btnDamageModeAuto" onclick="setDamageScanOption('AUTO')">
                                            <i class="bi bi-magic me-1"></i>Auto Detect
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary fw-semibold" id="btnDamageModeRoll" onclick="setDamageScanOption('ROLL')">
                                            <i class="bi bi-layers-fill text-info me-1"></i>Fabric Roll QR
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary fw-semibold" id="btnDamageModeVariant" onclick="setDamageScanOption('VARIANT')">
                                            <i class="bi bi-tag-fill text-success me-1"></i>Product Variant QR
                                        </button>
                                    </div>
                                </div>

                                <div class="input-group">
                                    <span class="input-group-text bg-white text-primary border-end-0" id="damageScanQrIconWrap">
                                        <i class="bi bi-qr-code text-primary" id="damageScanQrIcon"></i>
                                    </span>
                                    <input type="text" id="damageRollQrScan" class="form-control border-start-0" placeholder="Scan or enter Product Variant QR (e.g. V0013) or Fabric Roll QR (e.g. FB112601)..." autocomplete="off">
                                    <button type="button" class="btn btn-primary fw-semibold px-3" onclick="scanDamageRollQr()">
                                        <i class="bi bi-plus-circle me-1"></i>Scan / Add
                                    </button>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mt-1 text-muted small">
                                    <span id="scanModeHelpText">
                                        <i class="bi bi-info-circle me-1 text-primary"></i>Supports both <strong>Fabric Roll QRs</strong> (e.g. FB112601, ROLL #1) and <strong>Product Variant QRs</strong> (e.g. V0013, SKU).
                                    </span>
                                    <span class="badge bg-light text-secondary border">Hardware Scanner Ready</span>
                                </div>
                            </div>
                            <div id="damageRollScanStatus" class="small mt-1" role="status" aria-live="polite"></div>
                            <div class="border rounded mt-2 p-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>Scanned labels</strong>
                                    <span id="damageScannedCount" class="badge bg-secondary">0 items</span>
                                </div>
                                <div id="damageScannedLabels" class="list-group small" style="max-height: none; overflow: visible;">
                                    <div class="list-group-item text-muted" id="damageScannedEmpty">No labels scanned yet.</div>
                                </div>
                            </div>
                            <div id="damageQrInputs"></div>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-danger py-2 mb-0 small d-flex align-items-center">
                                <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger flex-shrink-0"></i>
                                <div>
                                    <strong>Permanent Deletion &amp; Stock Deduction:</strong> Once submitted, scanned QR codes are <strong>deleted from the system</strong> across all modules and corresponding counts are deducted from active inventory.
                                </div>
                            </div>
                        </div>

                        <!-- Damaged Quantity (Auto-calculated from items) -->
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">
                                Total Damaged Qty <span class="badge bg-secondary-subtle text-secondary border ms-1">Auto</span>
                            </label>
                            <div class="input-group">
                                <input type="number" step="1" name="total_damaged_quantity" id="inputDamagedTotalQty" class="form-control bg-light fw-bold text-dark" placeholder="0" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;">
                                <span class="input-group-text bg-light">pcs</span>
                            </div>
                            <small class="text-muted d-block mt-1" id="reportQtyHelp">0 pieces counted</small>
                        </div>

                        <!-- Damaged Weight (Disabled with clear visibility - Auto-calculated) -->
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">
                                Damaged Weight <span class="badge bg-secondary-subtle text-secondary border ms-1">Auto</span>
                            </label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="damaged_weight" id="inputDamagedWeight" class="form-control bg-light fw-bold text-dark" placeholder="0.00" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;">
                                <span class="input-group-text bg-light">kg</span>
                            </div>
                            <small class="text-muted d-block mt-1" id="reportWeightHelp">Rate: ₹0.00 / kg</small>
                        </div>

                        <!-- Estimated Loss Valuation (Disabled with clear visibility - Auto-calculated) -->
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-danger">
                                <i class="bi bi-currency-rupee me-1"></i>Loss Valuation <span class="badge bg-danger-subtle text-danger border ms-1">Auto</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-danger-subtle text-danger fw-bold">₹</span>
                                <input type="number" step="0.01" name="loss_amount" id="inputEstimatedLoss" class="form-control fw-bold text-danger bg-light fs-6" placeholder="0.00" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;">
                            </div>
                            <small class="text-muted d-block mt-1" id="reportLossCalcHelp">Calculated: ₹0.00</small>
                        </div>

                        <!-- Shared notes are optional; reason and evidence are captured per scanned label. -->
                        <div class="col-12">
                            <label class="form-label fw-semibold" id="reportNotesLabel">
                                Additional Notes &amp; Observations <small class="text-muted fw-normal">(Optional, applies to all scanned labels)</small>
                            </label>
                            <textarea name="defect_notes" id="reportDefectNotes" class="form-control" rows="2" placeholder="Add additional observations if needed"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger px-4 fw-semibold shadow-sm">
                        <i class="bi bi-trash3-fill me-1"></i> Confirm Damage &amp; Delete QR from Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Edit Damage Modal -->
<div class="modal fade" id="editDamageModal" tabindex="-1" aria-hidden="true" style="overflow-y: auto;">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-warning">
            <div class="modal-header bg-warning text-dark py-3">
                <div class="d-flex align-items-center gap-2">
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0">
                            <i class="bi bi-pencil-square me-2"></i>Edit Damage / Defect (Rolls &amp; Finished Products)
                        </h5>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editDamageForm" enctype="multipart/form-data">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <!-- Record & Status Header Ribbon -->
                    <div class="py-3 px-4 bg-light rounded-3 border mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted text-uppercase fw-semibold" style="font-size: 11px;">Record Number:</span>
                            <span class="badge bg-dark font-monospace" id="editDamageNo">DMG-ROL-XXXX</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted text-uppercase fw-semibold" style="font-size: 11px;">Status:</span>
                            <span class="badge bg-danger-subtle text-danger border" id="editDamageStatus">LOGGED</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12" id="editDamageRollScanner">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                                    <label for="editDamageRollQrScan" class="form-label fw-bold mb-0">
                                        <i class="bi bi-upc-scan text-success me-1"></i>Scan Fabric Roll QR to Select Roll
                                    </label>
                                    <small class="text-muted">Hardware barcode scanner</small>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-success border-end-0">
                                        <i class="bi bi-qr-code"></i>
                                    </span>
                                    <input type="text" id="editDamageRollQrScan" class="form-control border-start-0" placeholder="Scan a roll QR and press Enter to select it for this record" autocomplete="off">
                                    <button type="button" class="btn btn-warning text-dark fw-semibold px-3" onclick="scanEditDamageRollQr()">
                                        <i class="bi bi-check2-circle me-1"></i>Scan / Select
                                    </button>
                                </div>
                                <div id="editDamageRollScanStatus" class="small mt-1" role="status" aria-live="polite"></div>
                            </div>
                        </div>

                        <div class="d-none">
                            <select name="seller_id" id="editSellerSelect" onchange="loadSupplierRollsForEdit(this.value)">
                                <option value="">-- Choose Supplier --</option>
                                <?php foreach ($sellers as $s): ?>
                                    <option value="<?= $s['id'] ?>">
                                        <?= e($s['name']) ?><?= !empty($s['company']) ? ' (' . e($s['company']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="seller_roll_id" id="editRollSelect" onchange="handleEditRollSelectionChange(this)">
                                <option value="">-- Select Supplier First --</option>
                            </select>
                            <input type="hidden" name="damaged_quantity" id="editDamagedQty" value="1">
                        </div>

                        <div class="col-12">
                            <div class="border rounded mt-2 p-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>Scanned labels</strong>
                                    <span class="badge bg-secondary">1 item</span>
                                </div>
                                <div class="list-group-item rounded small">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="text-break">
                                            <strong id="editDamageLabelCode" class="d-block">Existing damage item</strong>
                                            <div id="editDamageLabelMeta" class="text-muted mt-1"></div>
                                        </div>
                                        <span class="badge bg-secondary flex-shrink-0">Existing record</span>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-5">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label fw-bold small text-dark mb-0" for="editReasonSelect">Damage / Defect Reason <span class="text-danger">*</span></label>
                                                <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 fw-semibold" onclick="addDamageReason('editReasonSelect')" style="font-size: 11px;"><i class="bi bi-plus-circle me-1"></i>New</button>
                                            </div>
                                            <select name="damage_reason" id="editReasonSelect" class="form-select" required>
                                                <option value="">-- Select Reason --</option>
                                                <?php foreach ($damageReasons as $damageReasonOption): ?>
                                                    <option value="<?= e($damageReasonOption['damage_reason']) ?>"><?= e($damageReasonOption['damage_reason']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fw-bold small text-dark" id="editPhotoLabel">
                                                Defect Photo / Evidence <span class="text-danger" id="editPhotoReqStar" style="display:none;">*</span>
                                            </label>
                                            <input type="file" name="photo" id="editPhotoInput" class="form-control" accept="image/*,application/pdf">
                                            <div id="editCurrentPhotoBox" class="mt-2" style="display: none;">
                                                <small class="text-muted d-block mb-1" style="font-size: 11px;">Current Attached Proof:</small>
                                                <a href="#" target="_blank" id="editCurrentPhotoLink" class="d-inline-block">
                                                    <img src="" id="editCurrentPhotoImg" class="rounded border shadow-sm" style="max-height: 60px; max-width: 120px; object-fit: cover;">
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-info py-2 mb-0 small">
                                <i class="bi bi-info-circle me-1"></i>This edits the selected damage record only; scanning will not create another damage entry.
                            </div>
                        </div>

                        <div class="col-md-6" id="editDamageWeightSummary">
                            <label class="form-label fw-bold text-dark">
                                Damaged Weight <span class="badge bg-secondary-subtle text-secondary border ms-1">Auto</span>
                            </label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="damaged_weight" id="editDamagedWeight" class="form-control bg-light fw-bold text-dark" placeholder="0.00" readonly tabindex="-1">
                                <span class="input-group-text bg-light">kg</span>
                            </div>
                            <small class="text-muted d-block mt-1" id="editWeightHelp">Rate: ₹0.00 / kg</small>
                        </div>

                        <div class="col-md-6" id="editDamageLossSummary">
                            <label class="form-label fw-bold text-danger">
                                <i class="bi bi-currency-rupee me-1"></i><span id="editDamageLossLabel">Estimated Loss Valuation</span> <span class="badge bg-danger-subtle text-danger border ms-1">Auto</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-danger-subtle text-danger fw-bold">₹</span>
                                <input type="number" step="0.01" name="loss_amount" id="editEstimatedLoss" class="form-control fw-bold text-danger bg-light" placeholder="0.00" readonly tabindex="-1">
                                <span class="input-group-text bg-light text-muted small" id="editRateBadge">₹0.00 / kg</span>
                            </div>
                            <small class="text-muted d-block mt-1" id="editLossCalcHelp">Calculated from roll rate</small>
                        </div>

                        <!-- Defect Notes -->
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-dark" id="editNotesLabel">
                                Defect Notes &amp; Observations <small class="text-muted fw-normal">(Optional)</small>
                            </label>
                            <textarea name="defect_notes" id="editDefectNotes" class="form-control" rows="2" placeholder="Add additional observations if needed"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark px-4 fw-semibold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> Update Damage Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Resolve / Supplier Return & Refund Modal -->
<div class="modal fade" id="resolveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-primary">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-arrow-repeat me-2"></i>Resolve Fabric Damage &amp; Supplier Return / Claim
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="resolveDamageForm" enctype="multipart/form-data">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <!-- Damage Summary Banner -->
                    <div class="p-3 bg-light rounded border mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="badge bg-dark font-monospace" id="resDamageNo">DMG-ROL-XXXX</span>
                            <strong class="text-dark ms-2" id="resSellerName">Supplier</strong>
                            <div class="small text-muted mt-1">
                                Roll: <span class="fw-semibold text-dark" id="resRollInfo">Roll #01</span> • 
                                Defect: <span class="badge bg-danger-subtle text-danger" id="resReason">Reason</span>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="small text-muted d-block">ORIGINAL LOSS VALUATION</span>
                            <span class="fs-5 fw-bold text-danger" id="resLossAmount">₹0.00</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Action Status (Required) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold required">Update Damage Status</label>
                            <select name="status" id="resStatusSelect" class="form-select form-select-lg" required onchange="handleResolutionStatusChange(this.value)">
                                <option value="">-- Choose Damage Status --</option>
                                <option value="LOGGED">Logged (Pending Action)</option>
                                <option value="RETURN_INITIATED">Return Initiated to Supplier</option>
                                <option value="RETURNED_TO_SELLER">Returned / Delivered to Supplier</option>
                                <option value="REFUND_RECEIVED">Refund / Debit Note Received</option>
                                <option value="REPLACEMENT_RECEIVED">Replacement Roll Received</option>
                                <option value="REPLACEMENT_THIRD_PARTY">Replacement third party</option>
                                <option value="CLOSED">Closed / Resolved</option>
                            </select>
                        </div>

                        <!-- Resolution Type (Required) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold required">Resolution Method</label>
                            <select name="resolution_type" id="resTypeSelect" class="form-select form-select-lg" required onchange="handleResolutionTypeChange(this.value)">
                                <option value="">-- Choose Resolution Method --</option>
                                <option value="SUPPLIER_REFUND">Supplier Refund / Debit Note (Amount Credited)</option>
                                <option value="SUPPLIER_REPLACEMENT">Supplier Replacement Roll (Exchange for New Roll)</option>
                                <option value="SUPPLIER_REPLACEMENT_THIRD_PARTY">suppliers replacement third party (Exchange for new third party)</option>
                                <option value="RATE_CONCESSION">Rate Concession / Discount Adjustment</option>
                                <option value="SCRAP_WRITE_OFF">Scrap / Internal Write-Off</option>
                            </select>
                        </div>

                        <!-- Supplier / Seller (Optional) -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">Supplier / Seller <small class="text-muted fw-normal">(Optional — link to supplier profile)</small></label>
                            <select name="seller_id" id="resSellerSelect" class="form-select">
                                <option value="">-- Keep Existing / Own Production --</option>
                                <?php foreach (($sellers ?? []) as $s): ?>
                                    <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name'] . (!empty($s['company']) ? ' (' . $s['company'] . ')' : '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- 1. Refund Fields (shown when Refund / Debit Note) -->
                        <div class="col-md-6 res-field-refund" id="fieldRefundAmount" style="display: none;">
                            <label class="form-label fw-bold text-success">Refund / Debit Amount Received (₹)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-success-subtle text-success">₹</span>
                                <input type="number" step="0.01" name="refund_amount" id="inputRefundAmount" class="form-control fw-bold text-success" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-6 res-field-refund" id="fieldDebitNote" style="display: none;">
                            <label class="form-label fw-semibold">Supplier Debit / Credit Note #</label>
                            <input type="text" name="debit_note_number" id="inputDebitNote" class="form-control" placeholder="e.g. DN-2026-8841">
                        </div>

                        <!-- 2. Replacement Roll Full Specification Fields (shown when Replacement Roll) -->
                        <div class="col-12 res-field-replacement" id="fieldReplacementBox" style="display: none;">
                            <div class="card border border-primary-subtle shadow-sm rounded-3">
                                <div class="card-header bg-primary-subtle text-primary py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small text-uppercase"><i class="bi bi-box-seam me-1"></i> Supplier Replacement Roll Details</span>
                                    <span class="badge bg-primary text-white font-monospace">New Inward Roll</span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-3">
                                        <!-- Row 1 -->
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Roll Code / #</label>
                                            <input type="text" name="replacement_roll_number" id="inputReplacementRoll" class="form-control text-uppercase" placeholder="ROLL-01" maxlength="50">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Fabric / Material Name</label>
                                            <input type="text" name="replacement_fabric_name" id="inputReplacementFabricName" class="form-control" placeholder="e.g. Cotton Single Jersey 180 GSM...">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Brand</label>
                                            <input type="text" name="replacement_brand" id="inputReplacementBrand" class="form-control" placeholder="E.G. GRM...">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Color / Shade</label>
                                            <input type="text" name="replacement_color" id="inputReplacementColor" class="form-control text-uppercase" placeholder="Navy Blue" maxlength="100">
                                        </div>

                                        <!-- Row 2 -->
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Design / Pattern</label>
                                            <input type="text" name="replacement_design_name" id="inputReplacementDesign" class="form-control text-uppercase" placeholder="Solid, Printed..." maxlength="150">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Qty</label>
                                            <input type="text" inputmode="numeric" data-integer="true" name="replacement_quantity" id="inputReplacementQuantity" class="form-control" value="1" placeholder="1">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Weight (KG)</label>
                                            <div class="input-group">
                                                <input type="text" inputmode="decimal" name="replacement_weight" id="inputReplacementWeight" class="form-control" placeholder="22.50">
                                                <span class="input-group-text">kg</span>
                                            </div>
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Purchase Rate (₹)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">₹</span>
                                                <input type="text" inputmode="decimal" name="replacement_price" id="inputReplacementPrice" class="form-control" placeholder="150.00">
                                            </div>
                                        </div>

                                        <!-- Row 3 -->
                                        <div class="col-lg-3 col-md-6">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label mb-0 small fw-bold">HSN Code</label>
                                                <button type="button" class="btn btn-link p-0 text-decoration-none small text-primary fw-semibold btn-add-hsn-trigger" style="font-size: 11px;" title="Add new HSN Code">
                                                    <i class="bi bi-plus-circle me-0.5"></i>+ Add HSN
                                                </button>
                                            </div>
                                            <div class="dropdown hsn-dropdown w-100 position-relative">
                                                <input type="hidden" name="replacement_hsn_code" id="inputReplacementHsn" class="roll-hsn" value="">
                                                <button type="button" class="form-select form-select-sm text-start d-flex justify-content-between align-items-center hsn-dropdown-btn font-monospace py-1.5 px-2" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="font-size: 0.82rem; height: 38px;">
                                                    <span class="hsn-btn-text text-truncate">-- Select HSN --</span>
                                                </button>
                                                <div class="dropdown-menu shadow-lg p-2 hsn-dropdown-menu" style="min-width: 280px; max-width: 340px; z-index: 1055;">
                                                    <div class="input-group input-group-sm mb-2">
                                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                                        <input type="text" class="form-control border-start-0 hsn-search-input" placeholder="Search HSN code or item..." autocomplete="off">
                                                    </div>
                                                    <div class="overflow-auto hsn-options-list" style="max-height: 200px;"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">GST</label>
                                            <select name="replacement_gst_type" id="inputReplacementGstType" class="form-select" onchange="updateReplacementTaxFields()">
                                                <option value="EXEMPTED">Exempted</option>
                                                <option value="SGST">SGST</option>
                                                <option value="CGST">CGST</option>
                                                <option value="IGST">IGST</option>
                                                <option value="BOTH">Both (CGST and SGST)</option>
                                            </select>
                                        </div>

                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">GST %</label>
                                            <input type="text" inputmode="decimal" name="replacement_gst_percent" id="inputReplacementGstPercent" class="form-control" value="5" placeholder="5">
                                        </div>

                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">GST Mode</label>
                                            <div class="btn-group w-100" role="group">
                                                <input type="radio" class="btn-check" name="replacement_gst_mode" id="replGstIncl" value="INCL" autocomplete="off">
                                                <label class="btn btn-outline-primary" for="replGstIncl">Incl.</label>
                                                <input type="radio" class="btn-check" name="replacement_gst_mode" id="replGstExcl" value="EXCL" autocomplete="off" checked>
                                                <label class="btn btn-outline-primary" for="replGstExcl">Excl.</label>
                                            </div>
                                        </div>

                                        <div class="col-lg-2 col-md-4" id="fieldReplacementTaxMode" style="display: none;">
                                            <label class="form-label small fw-bold">Tax Input Type</label>
                                            <select name="replacement_tax_mode" id="inputReplacementTaxMode" class="form-select" onchange="updateReplacementTaxFields()">
                                                <option value="PERCENT">Percentage (%)</option>
                                                <option value="AMOUNT">Amount (₹)</option>
                                            </select>
                                        </div>

                                        <div class="col-lg-2 col-md-4" id="fieldReplacementTaxValue" style="display: none;">
                                            <label class="form-label small fw-bold" id="labelReplacementTaxValue">Tax (%)</label>
                                            <input type="text" inputmode="decimal" name="replacement_tax_value" id="inputReplacementTaxValue" class="form-control" placeholder="0.00" value="0">
                                        </div>

                                        <div class="col-lg-2 col-md-4" id="fieldReplacementCgstValue" style="display: none;">
                                            <label class="form-label small fw-bold" id="labelReplacementCgstValue">CGST (%)</label>
                                            <input type="text" inputmode="decimal" name="replacement_cgst_value" id="inputReplacementCgstValue" class="form-control" placeholder="0.00" value="0">
                                        </div>

                                        <div class="col-lg-6 col-md-8" id="fieldReplacementPhotoBox">
                                            <label class="form-label small fw-bold">Roll Sample Photo <small class="text-muted fw-normal">(Optional — JPG, PNG, WEBP)</small></label>
                                            <input type="file" name="replacement_photo" id="inputReplacementPhoto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                            <div id="replacementPhotoPreview" class="small mt-1" style="display:none;">
                                                Current replacement photo: <a id="replacementPhotoPreviewLink" href="#" target="_blank" rel="noopener">View photo</a>
                                            </div>
                                        </div>

                                        <div class="col-12 mt-2">
                                            <div class="alert alert-info border-0 bg-info-subtle p-2.5 rounded-3 mb-0 small text-secondary">
                                                <i class="bi bi-info-circle me-1 text-primary"></i>
                                                This replacement roll will be automatically registered in <strong>Supplier Active Rolls</strong> and added to the <strong>Purchase Module</strong> with dynamic Roll QR barcodes generated.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Replacement Third Party Container (shown when Supplier Replacement Third Party) -->
                        <div class="col-12 res-field-replacement-tp" id="fieldReplacementThirdPartyBox" style="display: none;">
                            <div class="card border border-primary-subtle shadow-sm rounded-3">
                                <div class="card-header bg-primary-subtle text-primary py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small text-uppercase"><i class="bi bi-box-seam me-1"></i> Supplier Replacement Third Party</span>
                                    <span class="badge bg-primary text-white font-monospace">New Product</span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-3">
                                        <!-- Row 1 -->
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold text-nowrap">Category</label>
                                            <select name="tp_category" id="inputTpCategory" class="form-select" onchange="filterTpSubCategories()">
                                                <option value="">-- Category --</option>
                                                <?php foreach (($tpCategories ?? []) as $cat): ?>
                                                    <option value="<?= htmlspecialchars($cat['name']) ?>" data-id="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold text-nowrap">Sub Category</label>
                                            <select name="tp_sub_category" id="inputTpSubCategory" class="form-select" onchange="filterTpSubSubCategories()">
                                                <option value="">-- Sub Category --</option>
                                            </select>
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold text-nowrap">Sub Sub Category</label>
                                            <select name="tp_sub_sub_category" id="inputTpSubSubCategory" class="form-select">
                                                <option value="">-- Sub Sub --</option>
                                            </select>
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold text-nowrap">Product / Style Name</label>
                                            <input type="text" name="tp_product_name" id="inputTpProductName" class="form-control" placeholder="e.g. Shirt, Pant...">
                                        </div>

                                        <!-- Row 2 -->
                                        <div class="col-lg-2 col-md-4">
                                            <label class="form-label small fw-bold text-nowrap">Brand</label>
                                            <input type="text" name="tp_brand" id="inputTpBrand" class="form-control" placeholder="E.G. GRM...">
                                        </div>
                                        <div class="col-lg-2 col-md-4">
                                            <label class="form-label small fw-bold">Unit</label>
                                            <select name="tp_unit" id="inputTpUnit" class="form-select">
                                                <option value="Pieces">Pieces</option>
                                                <option value="Kg">Kg</option>
                                                <option value="Meters">Meters</option>
                                                <option value="Box">Box</option>
                                                <option value="Set">Set</option>
                                            </select>
                                        </div>
                                        <div class="col-lg-3 col-md-4">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label mb-0 small fw-bold">HSN Code</label>
                                                <button type="button" class="btn btn-link p-0 text-decoration-none small text-primary fw-semibold btn-add-hsn-trigger" style="font-size: 11px;" title="Add new HSN Code">
                                                    <i class="bi bi-plus-circle me-0.5"></i>+ Add HSN
                                                </button>
                                            </div>
                                            <div class="dropdown hsn-dropdown w-100 position-relative">
                                                <input type="hidden" name="tp_hsn_code" id="inputTpHsn" class="roll-hsn" value="">
                                                <button type="button" class="form-select form-select-sm text-start d-flex justify-content-between align-items-center hsn-dropdown-btn font-monospace py-1.5 px-2" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="font-size: 0.82rem; height: 38px;">
                                                    <span class="hsn-btn-text text-truncate">Type or select HSN</span>
                                                </button>
                                                <div class="dropdown-menu shadow-lg p-2 hsn-dropdown-menu" style="min-width: 280px; max-width: 340px; z-index: 1055;">
                                                    <div class="input-group input-group-sm mb-2">
                                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                                        <input type="text" class="form-control border-start-0 hsn-search-input" placeholder="Search HSN code or item..." autocomplete="off">
                                                    </div>
                                                    <div class="overflow-auto hsn-options-list" style="max-height: 200px;"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">GST Type</label>
                                            <select name="tp_gst_type" id="inputTpGstType" class="form-select">
                                                <option value="BOTH">Both (CGST and SGST)</option>
                                                <option value="IGST">IGST</option>
                                                <option value="EXEMPTED">Exempted</option>
                                            </select>
                                        </div>
                                        <div class="col-lg-2 col-md-6">
                                            <label class="form-label small fw-bold">GST %</label>
                                            <input type="text" inputmode="decimal" name="tp_gst_percent" id="inputTpGstPercent" class="form-control" value="5" placeholder="5">
                                        </div>

                                        <!-- Row 3 -->
                                        <div class="col-lg-3 col-md-4">
                                            <label class="form-label small fw-bold">GST Mode</label>
                                            <div class="btn-group w-100" role="group">
                                                <input type="radio" class="btn-check" name="tp_gst_mode" id="tpGstIncl" value="INCL" autocomplete="off">
                                                <label class="btn btn-outline-primary" for="tpGstIncl">Incl.</label>
                                                <input type="radio" class="btn-check" name="tp_gst_mode" id="tpGstExcl" value="EXCL" autocomplete="off" checked>
                                                <label class="btn btn-outline-primary" for="tpGstExcl">Excl.</label>
                                            </div>
                                        </div>

                                        <div class="col-lg-6 col-md-8">
                                            <label class="form-label small fw-bold">Third Party Sample Photo <small class="text-muted fw-normal">(Optional — JPG, PNG, WEBP)</small></label>
                                            <input type="file" name="replacement_third_party_photo" id="inputTpPhoto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                        </div>

                                        <!-- Row 4: Product Attributes -->
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Size</label>
                                            <input type="text" name="tp_size" id="inputTpSize" class="form-control" placeholder="e.g. M, L, XL">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Color</label>
                                            <input type="text" name="tp_color" id="inputTpColor" class="form-control" placeholder="e.g. Navy Blue">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Quantity</label>
                                            <input type="text" inputmode="numeric" data-integer="true" name="tp_quantity" id="inputTpQuantity" class="form-control" value="1" placeholder="1">
                                        </div>
                                        <div class="col-lg-3 col-md-6">
                                            <label class="form-label small fw-bold">Price (₹)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">₹</span>
                                                <input type="text" inputmode="decimal" name="tp_price" id="inputTpPrice" class="form-control" placeholder="0.00">
                                            </div>
                                        </div>

                                        <div class="col-12 mt-2">
                                            <div class="alert alert-info border-0 bg-info-subtle p-2.5 rounded-3 mb-0 small text-secondary">
                                                <i class="bi bi-info-circle me-1 text-primary"></i>
                                                This replacement third-party product will be dynamically applied to the <strong>Supplier Module</strong> upon saving resolution.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Resolution Notes (Optional) -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                Resolution Notes &amp; Supplier Remarks <span class="text-muted fw-normal">(Optional)</span>
                            </label>
                            <textarea name="resolution_notes" id="inputResolutionNotes" class="form-control" rows="2" placeholder="e.g. Supplier agreed to issue debit note in next invoice / replacement roll delivered on..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> Save Resolution
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Quick Add HSN Code -->
<div class="modal fade" id="modalQuickAddHsn" tabindex="-1" aria-labelledby="modalQuickAddHsnLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title fs-6 fw-bold" id="modalQuickAddHsnLabel">
                    <i class="bi bi-plus-circle me-1"></i> Add New HSN Code
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">HSN Code <span class="text-danger">*</span></label>
                    <input type="text" id="quickHsnCodeInput" class="form-control text-uppercase fw-bold font-monospace" placeholder="e.g. 6206 or 61091000" maxlength="15" required>
                    <small class="text-muted" style="font-size:0.75rem;">Harmonized System of Nomenclature code for invoices</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">Commodity / Description <span class="text-danger">*</span></label>
                    <input type="text" id="quickHsnDescInput" class="form-control" placeholder="e.g. Cotton Woven Fabric / Sewing Thread / Buttons" maxlength="150" required>
                </div>
                <div id="quickHsnAlert" class="alert alert-danger py-2 small d-none mb-0"></div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnSaveQuickHsn">
                    <i class="bi bi-check2-circle me-1"></i> Save &amp; Select HSN
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let loadedEditRollsMap = {};
let damageScannedLabels = [];
let damageScanInProgress = false;
let editDamageRollScanInProgress = false;
let editDamageRollScanRequestId = 0;
let activeDamageReasonEditor = null;
const damageReasonOptions = <?= json_encode(array_values(array_column($damageReasons, 'damage_reason')), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

function setDamageRollScanStatus(message, isError = false) {
    const status = document.getElementById('damageRollScanStatus');
    if (!status) return;
    status.textContent = message;
    status.className = `small mt-1 ${isError ? 'text-danger' : 'text-success'}`;
}

function clearDamageRollSelection() {
    damageScannedLabels = [];
    renderDamageScannedLabels();
    const qtyInput = document.getElementById('inputDamagedTotalQty');
    if (qtyInput) qtyInput.value = '';
    const weightInput = document.getElementById('inputDamagedWeight');
    if (weightInput) weightInput.value = '';
    const lossInput = document.getElementById('inputEstimatedLoss');
    if (lossInput) lossInput.value = '';
}

function updateDamageItemQty(index, newQty) {
    if (!damageScannedLabels[index]) return;
    const maxStock = Math.max(1, parseInt(damageScannedLabels[index].availableStock, 10) || 1);
    let val = parseInt(newQty, 10);
    if (isNaN(val) || val < 1) val = 1;
    if (val > maxStock) {
        val = maxStock;
        alert(`Damage quantity cannot exceed available inventory stock (${maxStock} pcs).`);
    }
    damageScannedLabels[index].qty = val;
    damageScannedLabels[index].weight = (damageScannedLabels[index].unitWeight || 0) * val;
    damageScannedLabels[index].loss = (damageScannedLabels[index].unitLoss || 0) * val;
    renderDamageScannedLabels();
}

function incrementDamageQty(index) {
    if (!damageScannedLabels[index]) return;
    const maxStock = Math.max(1, parseInt(damageScannedLabels[index].availableStock, 10) || 1);
    const curQty = damageScannedLabels[index].qty || 1;
    if (curQty >= maxStock) {
        alert(`Cannot increase: maximum available inventory stock is ${maxStock} pcs.`);
        return;
    }
    updateDamageItemQty(index, curQty + 1);
}

function decrementDamageQty(index) {
    if (!damageScannedLabels[index]) return;
    const curQty = damageScannedLabels[index].qty || 1;
    if (curQty <= 1) return;
    updateDamageItemQty(index, curQty - 1);
}

function renderDamageScannedLabels() {
    const list = document.getElementById('damageScannedLabels');
    const inputs = document.getElementById('damageQrInputs');
    if (!list || !inputs) return;

    if (activeDamageReasonEditor && list.contains(activeDamageReasonEditor.container)) {
        closeDamageReasonEditor();
    }
    list.replaceChildren();
    inputs.replaceChildren();

    let totalQty = 0;
    let totalWeight = 0;
    let totalLoss = 0;

    if (damageScannedLabels.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'list-group-item text-muted';
        empty.textContent = 'No labels scanned yet.';
        list.appendChild(empty);
    }

    damageScannedLabels.forEach((item, index) => {
        const maxStock = Math.max(1, parseInt(item.availableStock, 10) || 1);
        let itemQty = parseInt(item.qty, 10) || 1;
        if (itemQty > maxStock) itemQty = maxStock;
        if (itemQty < 1) itemQty = 1;
        item.qty = itemQty;

        const itemWeight = (item.unitWeight || 0) * itemQty;
        const itemLoss = (item.unitLoss || 0) * itemQty;

        totalQty += itemQty;
        totalWeight += itemWeight;
        totalLoss += itemLoss;

        const row = document.createElement('div');
        row.className = 'list-group-item p-3 border rounded mb-2';

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 pb-2 border-bottom';

        const details = document.createElement('div');
        details.className = 'text-break flex-grow-1';
        const code = document.createElement('strong');
        code.className = 'fs-6 text-dark me-2';
        code.textContent = item.code;
        const metadata = document.createElement('div');
        metadata.className = 'text-muted small mt-1';

        const isProd = (item.itemType === 'PRODUCT');
        const isSupply = (item.damageKind === 'SUPPLY');
        const typeBadge = document.createElement('span');
        typeBadge.className = `badge ${isSupply ? 'bg-info-subtle text-info' : (isProd ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary')} border me-1`;
        typeBadge.textContent = isSupply ? 'Supply' : (isProd ? 'Product' : 'Roll');

        const stockBadge = document.createElement('span');
        stockBadge.className = 'badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 me-1 fw-bold';
        stockBadge.innerHTML = `<i class="bi bi-box-seam me-1"></i>Stock: ${maxStock} pcs`;

        metadata.append(typeBadge, stockBadge, document.createTextNode(
            isSupply
                ? `${item.sellerName} • ${item.rollNumber} • ${formatCurrency(item.unitLoss)}/pc • Subtotal: ${formatCurrency(itemLoss)}`
                : `${item.sellerName} • ${item.rollNumber} • ${itemWeight.toFixed(2)} kg (${item.unitWeight.toFixed(2)} kg/pc) • ${formatCurrency(itemLoss)}`
        ));
        details.append(code, metadata);

        // Actions: Quantity +/- controls and Remove
        const actions = document.createElement('div');
        actions.className = 'd-flex align-items-center gap-2';

        const qtyBox = document.createElement('div');
        qtyBox.className = 'd-flex align-items-center bg-light border rounded px-1';

        const decBtn = document.createElement('button');
        decBtn.type = 'button';
        decBtn.className = 'btn btn-sm btn-link text-decoration-none text-dark fw-bold px-2 py-0';
        decBtn.textContent = '−';
        decBtn.title = itemQty <= 1 ? 'Minimum 1 pc' : 'Decrease quantity';
        if (itemQty <= 1) {
            decBtn.disabled = true;
            decBtn.classList.add('text-muted');
            decBtn.style.opacity = '0.35';
            decBtn.style.cursor = 'not-allowed';
        }
        decBtn.addEventListener('click', () => decrementDamageQty(index));

        const qtyInput = document.createElement('input');
        qtyInput.type = 'number';
        qtyInput.min = '1';
        qtyInput.max = String(maxStock);
        qtyInput.step = '1';
        qtyInput.className = 'form-control form-control-sm text-center fw-bold border-0 bg-transparent px-1 py-0';
        qtyInput.style.width = '55px';
        qtyInput.value = itemQty;
        qtyInput.title = `Available stock: ${maxStock} pcs`;
        qtyInput.addEventListener('input', () => {
            let v = parseInt(qtyInput.value, 10);
            if (!isNaN(v) && v > maxStock) {
                qtyInput.value = maxStock;
            }
        });
        qtyInput.addEventListener('change', () => updateDamageItemQty(index, qtyInput.value));

        const incBtn = document.createElement('button');
        incBtn.type = 'button';
        incBtn.className = 'btn btn-sm btn-link text-decoration-none text-dark fw-bold px-2 py-0';
        incBtn.textContent = '+';
        incBtn.title = itemQty >= maxStock ? `Max available stock reached (${maxStock} pcs)` : 'Increase quantity';
        if (itemQty >= maxStock) {
            incBtn.disabled = true;
            incBtn.classList.add('text-muted');
            incBtn.style.opacity = '0.35';
            incBtn.style.cursor = 'not-allowed';
        }
        incBtn.addEventListener('click', () => incrementDamageQty(index));

        qtyBox.append(decBtn, qtyInput, incBtn);

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm btn-outline-danger flex-shrink-0';
        remove.innerHTML = '<i class="bi bi-trash"></i>';
        remove.title = `Remove ${item.code}`;
        remove.setAttribute('aria-label', `Remove ${item.code}`);
        remove.addEventListener('click', () => {
            if (item.photoPreviewUrl) {
                URL.revokeObjectURL(item.photoPreviewUrl);
                item.photoPreviewUrl = null;
            }
            damageScannedLabels.splice(index, 1);
            renderDamageScannedLabels();
        });

        actions.append(qtyBox, remove);
        header.append(details, actions);
        row.appendChild(header);

        const fields = document.createElement('div');
        fields.className = 'row g-2 mt-2';

        const reasonColumn = document.createElement('div');
        reasonColumn.className = 'col-md-6';
        const reasonHeader = document.createElement('div');
        reasonHeader.className = 'd-flex justify-content-between align-items-center mb-1';
        const reasonLabel = document.createElement('label');
        reasonLabel.className = 'form-label small fw-bold text-dark mb-0';
        reasonLabel.htmlFor = `damageReason_${index}`;
        reasonLabel.textContent = 'Damage / Defect Reason *';
        const reasonSelect = document.createElement('select');
        reasonSelect.id = `damageReason_${index}`;
        reasonSelect.name = `damage_reasons[${index}]`;
        reasonSelect.className = 'form-select form-select-sm';
        reasonSelect.required = true;
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '-- Select Reason --';
        reasonSelect.appendChild(placeholder);
        damageReasonOptions.forEach(reason => {
            const option = document.createElement('option');
            option.value = reason;
            option.textContent = reason;
            reasonSelect.appendChild(option);
        });
        reasonSelect.value = item.damageReason || '';
        reasonSelect.addEventListener('change', () => {
            item.damageReason = reasonSelect.value;
        });
        const addReasonButton = document.createElement('button');
        addReasonButton.type = 'button';
        addReasonButton.className = 'btn btn-link btn-sm text-decoration-none p-0 fw-semibold';
        addReasonButton.title = 'Add damage reason';
        addReasonButton.innerHTML = '<i class="bi bi-plus-circle me-1" aria-hidden="true"></i>New';
        addReasonButton.addEventListener('click', () => addDamageReason(reasonSelect.id));
        reasonHeader.append(reasonLabel, addReasonButton);
        reasonColumn.append(reasonHeader, reasonSelect);

        const photoColumn = document.createElement('div');
        photoColumn.className = 'col-md-6';
        const photoLabel = document.createElement('label');
        photoLabel.className = 'form-label small fw-semibold text-dark mb-1';
        photoLabel.htmlFor = `damagePhoto_${index}`;
        photoLabel.innerHTML = 'Defect Photo / Evidence <span class="text-danger">*</span>';
        if (!item.photoInput) {
            item.photoInput = document.createElement('input');
            item.photoInput.type = 'file';
            item.photoInput.accept = 'image/*';
            item.photoInput.className = 'form-control form-control-sm';
            item.photoInput.required = true;
            item.photoInput.addEventListener('change', () => {
                if (item.photoPreviewUrl) {
                    URL.revokeObjectURL(item.photoPreviewUrl);
                    item.photoPreviewUrl = null;
                }
                const file = item.photoInput.files && item.photoInput.files[0];
                if (!file || !file.type.startsWith('image/')) {
                    if (item.photoPreviewImage) item.photoPreviewImage.removeAttribute('src');
                    if (item.photoPreviewContainer) item.photoPreviewContainer.classList.add('d-none');
                    return;
                }
                item.photoPreviewUrl = URL.createObjectURL(file);
                if (item.photoPreviewImage) item.photoPreviewImage.src = item.photoPreviewUrl;
                if (item.photoPreviewContainer) item.photoPreviewContainer.classList.remove('d-none');
            });
        }
        item.photoInput.id = `damagePhoto_${index}`;
        item.photoInput.name = `damage_photos[${index}]`;
        const photoPreview = document.createElement('div');
        photoPreview.className = `damage-photo-preview mt-2 ${item.photoPreviewUrl ? '' : 'd-none'}`;
        const previewImage = document.createElement('img');
        previewImage.className = 'rounded border bg-white p-1';
        previewImage.alt = `Evidence preview for ${item.code}`;
        previewImage.style.cssText = 'display:block;max-width:100%;max-height:120px;object-fit:contain;';
        if (item.photoPreviewUrl) previewImage.src = item.photoPreviewUrl;
        photoPreview.appendChild(previewImage);
        item.photoPreviewContainer = photoPreview;
        item.photoPreviewImage = previewImage;
        photoColumn.append(photoLabel, item.photoInput, photoPreview);
        fields.append(reasonColumn, photoColumn);
        row.appendChild(fields);
        list.appendChild(row);

        const hiddenCode = document.createElement('input');
        hiddenCode.type = 'hidden';
        hiddenCode.name = `qr_codes[${index}]`;
        hiddenCode.value = item.code;
        inputs.appendChild(hiddenCode);

        const hiddenQty = document.createElement('input');
        hiddenQty.type = 'hidden';
        hiddenQty.name = `damage_quantities[${index}]`;
        hiddenQty.value = itemQty;
        inputs.appendChild(hiddenQty);

        const hiddenSupplyItemId = document.createElement('input');
        hiddenSupplyItemId.type = 'hidden';
        hiddenSupplyItemId.name = `damage_supply_item_ids[${index}]`;
        hiddenSupplyItemId.value = item.supplyItemId || '';
        inputs.appendChild(hiddenSupplyItemId);
    });

    const count = document.getElementById('damageScannedCount');
    if (count) count.textContent = `${totalQty} pieces (${damageScannedLabels.length} items)`;

    const totalQtyInput = document.getElementById('inputDamagedTotalQty');
    if (totalQtyInput) totalQtyInput.value = totalQty;

    const damagedWeightInput = document.getElementById('inputDamagedWeight');
    if (damagedWeightInput) damagedWeightInput.value = totalWeight.toFixed(2);

    const estimatedLossInput = document.getElementById('inputEstimatedLoss');
    if (estimatedLossInput) estimatedLossInput.value = totalLoss.toFixed(2);

    const qtyHelp = document.getElementById('reportQtyHelp');
    if (qtyHelp) qtyHelp.textContent = `${totalQty} total piece(s) across ${damageScannedLabels.length} QR code(s)`;

    const weightHelp = document.getElementById('reportWeightHelp');
    if (weightHelp) weightHelp.textContent = `${damageScannedLabels.length} scanned QR code(s)`;

    const rateBadge = document.getElementById('reportRateBadge');
    if (rateBadge) rateBadge.textContent = totalWeight > 0 ? `${formatCurrency((totalLoss / totalWeight))} / kg` : '₹0.00 / kg';

    const lossHelp = document.getElementById('reportLossCalcHelp');
    if (lossHelp) lossHelp.textContent = `Calculated: ${totalQty} pcs = ${formatCurrency(totalLoss)}`;
}

let currentDamageScanOption = 'AUTO';

function setDamageScanOption(opt) {
    currentDamageScanOption = opt;
    const btnAuto = document.getElementById('btnDamageModeAuto');
    const btnRoll = document.getElementById('btnDamageModeRoll');
    const btnVar = document.getElementById('btnDamageModeVariant');
    const input = document.getElementById('damageRollQrScan');
    const help = document.getElementById('scanModeHelpText');
    const icon = document.getElementById('damageScanQrIcon');

    if (btnAuto) btnAuto.className = (opt === 'AUTO') ? 'btn btn-outline-primary active fw-semibold' : 'btn btn-outline-secondary fw-semibold';
    if (btnRoll) btnRoll.className = (opt === 'ROLL') ? 'btn btn-outline-info active fw-semibold' : 'btn btn-outline-secondary fw-semibold';
    if (btnVar) btnVar.className = (opt === 'VARIANT') ? 'btn btn-outline-success active fw-semibold' : 'btn btn-outline-secondary fw-semibold';

    if (opt === 'ROLL') {
        if (input) input.placeholder = 'Scan or enter Fabric Roll QR (e.g. FB112601, ROLL #1)...';
        if (help) help.innerHTML = '<i class="bi bi-layers-fill text-info me-1"></i>Scanning <strong>Fabric Roll QR</strong>: Deducts weight & quantity from raw fabric inventory.';
        if (icon) icon.className = 'bi bi-layers-fill text-info';
    } else if (opt === 'VARIANT') {
        if (input) input.placeholder = 'Scan or enter Product Variant QR (e.g. V0013, SKU tag)...';
        if (help) help.innerHTML = '<i class="bi bi-tag-fill text-success me-1"></i>Scanning <strong>Product Variant QR</strong>: Deducts piece counts from finished goods stock.';
        if (icon) icon.className = 'bi bi-tag-fill text-success';
    } else {
        if (input) input.placeholder = 'Scan or enter Product Variant QR (e.g. V0013) or Fabric Roll QR (e.g. FB112601)...';
        if (help) help.innerHTML = '<i class="bi bi-info-circle me-1 text-primary"></i>Supports both <strong>Fabric Roll QRs</strong> (e.g. FB112601, ROLL #1) and <strong>Product Variant QRs</strong> (e.g. V0013, SKU).';
        if (icon) icon.className = 'bi bi-qr-code text-primary';
    }

    if (input) input.focus();
}

function scanDamageRollQr() {
    const scanInput = document.getElementById('damageRollQrScan');
    const scannedCode = scanInput ? scanInput.value.trim() : '';
    if (!scannedCode || damageScanInProgress) return;

    const normalizedCode = scannedCode.split('|', 1)[0].trim().toUpperCase().replace(/^#/, '');
    const existingIndex = damageScannedLabels.findIndex(item => item.code === normalizedCode);
    if (existingIndex !== -1) {
        const itemMax = Math.max(1, parseInt(damageScannedLabels[existingIndex].availableStock, 10) || 1);
        if (damageScannedLabels[existingIndex].qty >= itemMax) {
            setDamageRollScanStatus(`Cannot add more: available inventory stock for ${normalizedCode} is reached (${itemMax} pcs).`, true);
            if (scanInput) {
                scanInput.value = '';
                scanInput.focus();
            }
            return;
        }
        incrementDamageQty(existingIndex);
        setDamageRollScanStatus(`Scanned again: incremented count for ${normalizedCode} to ${damageScannedLabels[existingIndex].qty} pcs (max available: ${itemMax} pcs).`);
        if (scanInput) {
            scanInput.value = '';
            scanInput.focus();
        }
        return;
    }

    damageScanInProgress = true;
    setDamageRollScanStatus('Looking up item QR (roll, product, or variant)…');
    fetch('<?= url('api/production/damages/scan-roll') ?>?code=' + encodeURIComponent(scannedCode) + '&scan_type=' + encodeURIComponent(currentDamageScanOption))
        .then(async response => {
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Unable to find this item.');
            }
            return data;
        })
        .then(async data => {
            if (data.needs_supply_selection) {
                const candidate = (data.candidates || [])[0];
                if (!candidate) {
                    throw new Error('No matching purchase supply was found for this label.');
                }

                setDamageRollScanStatus('Verifying matching purchase supply…');
                const query = new URLSearchParams({code: data.code, supply_item_id: candidate.id});
                const response = await fetch('<?= url('api/production/damages/scan-roll') ?>?' + query.toString());
                const supplyData = await response.json();
                if (!response.ok || !supplyData.success || supplyData.needs_supply_selection) {
                    throw new Error(supplyData.message || 'The matching purchase supply could not be verified.');
                }
                addScannedDamageItem(supplyData, scanInput);
                return;
            }
            addScannedDamageItem(data, scanInput);
        })
        .catch(error => {
            setDamageRollScanStatus(error.message || 'Unable to scan this item.', true);
        })
        .finally(() => {
            damageScanInProgress = false;
        });
}

function addScannedDamageItem(data, scanInput) {
    const isProduct = data.item_type === 'PRODUCT';
    const pieceWeight = parseFloat(data.piece_weight !== undefined ? data.piece_weight : data.weight) || 0;
    const loss = parseFloat(data.piece_loss !== undefined ? data.piece_loss : (data.loss !== undefined ? data.loss : data.price)) || 0;
    const normalizedCode = (data.code || '').trim().toUpperCase().replace(/^#/, '');
    const availStock = Math.max(1, parseInt(data.available_stock, 10) || 1);

    const existingIndex = damageScannedLabels.findIndex(item => item.code === normalizedCode);
    if (existingIndex !== -1) {
        const itemMax = Math.max(1, parseInt(damageScannedLabels[existingIndex].availableStock, 10) || 1);
        if (damageScannedLabels[existingIndex].qty >= itemMax) {
            setDamageRollScanStatus(`Cannot add more: available inventory stock for ${normalizedCode} is reached (${itemMax} pcs).`, true);
            if (scanInput) {
                scanInput.value = '';
                scanInput.focus();
            }
            return;
        }
        incrementDamageQty(existingIndex);
        setDamageRollScanStatus(`Scanned again: incremented count for ${normalizedCode} to ${damageScannedLabels[existingIndex].qty} pcs (max available: ${itemMax} pcs).`);
        if (scanInput) {
            scanInput.value = '';
            scanInput.focus();
        }
        return;
    }

    damageScannedLabels.push({
        code: data.code,
        itemType: data.item_type || 'FABRIC_ROLL',
        damageKind: data.damage_kind || null,
        sellerName: data.seller_name || 'Own Production',
        rollNumber: data.roll_number,
        quantityLabel: data.quantity_label || '',
        supplyItemId: data.supply_item_id || null,
        unitWeight: pieceWeight,
        unitLoss: loss,
        qty: 1,
        availableStock: availStock,
        weight: pieceWeight,
        loss: loss,
        damageReason: ''
    });
    renderDamageScannedLabels();
    const badgeType = data.damage_kind === 'SUPPLY' ? 'Other Garment Supply' : (isProduct ? 'Finished Product' : 'Fabric Roll');
    setDamageRollScanStatus(`Added [${badgeType}] ${data.code} — ${data.roll_number}. Qty: 1 pc (Stock: ${availStock} pcs). Scan another label or submit.`);
    if (scanInput) {
        scanInput.value = '';
        scanInput.focus();
    }
}

function getRollMetrics(r) {
    const totQty = parseInt(r.quantity) || 1;
    const totWeight = parseFloat(r.weight) || 0;
    const totPrice = parseFloat(r.price) || 0;
    const availQty = r.available_quantity !== undefined ? Math.max(0, parseInt(r.available_quantity, 10) || 0) : totQty;
    const availWeight = r.available_weight !== undefined ? Math.max(0, parseFloat(r.available_weight) || 0) : totWeight;
    
    const weightPerPc = totQty > 0 ? (totWeight / totQty) : totWeight;
    const ratePerKg = totWeight > 0 ? (totPrice / totWeight) : 0;
    
    return {
        totQty,
        totWeight,
        availQty,
        availWeight,
        usedQty: parseInt(r.used_quantity, 10) || 0,
        weightPerPc,
        ratePerKg
    };
}

function updateEditCalculations(m, weight) {
    if (!m) return;
    const lossVal = weight * m.ratePerKg;
    
    const lossInput = document.getElementById('editEstimatedLoss');
    if (lossInput) lossInput.value = lossVal.toFixed(2);

    const rateBadge = document.getElementById('editRateBadge');
    if (rateBadge) rateBadge.textContent = `${formatCurrency(m.ratePerKg)} / kg`;

    const weightHelp = document.getElementById('editWeightHelp');
    if (weightHelp) weightHelp.textContent = `Total: ${weight.toFixed(2)} kg`;

    const lossHelp = document.getElementById('editLossCalcHelp');
    if (lossHelp) lossHelp.textContent = `Valuation: ${formatCurrency(lossVal)} (${weight.toFixed(2)} kg @ ${formatCurrency(m.ratePerKg)}/kg)`;

    const sellerSelect = document.getElementById('editSellerSelect');
    const sellerOption = sellerSelect.options[sellerSelect.selectedIndex];
    const roll = loadedEditRollsMap[document.getElementById('editRollSelect').value];
    updateEditDamageLabelMeta(sellerOption ? sellerOption.textContent.trim() : '', roll ? roll.roll_number : '');
}

function updateEditDamageLabelMeta(sellerName, rollNumber) {
    const meta = document.getElementById('editDamageLabelMeta');
    if (!meta) return;

    const weight = parseFloat(document.getElementById('editDamagedWeight').value) || 0;
    const loss = parseFloat(document.getElementById('editEstimatedLoss').value) || 0;
    const details = [];
    if (sellerName) details.push(sellerName);
    if (rollNumber) details.push(`Roll ${rollNumber}`);
    if (weight > 0) details.push(`${weight.toFixed(2)} kg`);
    if (loss > 0) details.push(`${formatCurrency(loss)}`);
    meta.textContent = details.join(' • ');
}

function openEditDamageModal(damageData) {
    editDamageRollScanRequestId++;
    editDamageRollScanInProgress = false;
    const editForm = document.getElementById('editDamageForm');
    const isSupplyDamage = Boolean(
        (damageData.qr_code && /^SP\d+/i.test(String(damageData.qr_code).trim())) ||
        (damageData.item_type === 'PRODUCT' && !damageData.seller_roll_id && !damageData.product_id && !damageData.variant_id) ||
        (damageData.item_type === 'SUPPLY')
    );
    editForm.action = '<?= url('production/damages/update') ?>/' + damageData.id;
    editForm.dataset.damageId = String(damageData.id);
    editForm.dataset.originalRollId = String(damageData.seller_roll_id || '');
    editForm.dataset.qrLinked = damageData.qr_code ? '1' : '0';
    editForm.dataset.supplyDamage = isSupplyDamage ? '1' : '0';

    // Show/hide roll scanner and weight based on whether it is a supply
    const scannerEl = document.getElementById('editDamageRollScanner');
    if (scannerEl) scannerEl.classList.toggle('d-none', isSupplyDamage);

    const weightEl = document.getElementById('editDamageWeightSummary');
    if (weightEl) weightEl.classList.toggle('d-none', isSupplyDamage);

    const lossSummary = document.getElementById('editDamageLossSummary');
    if (lossSummary) {
        lossSummary.classList.toggle('col-md-6', !isSupplyDamage);
        lossSummary.classList.toggle('col-12', isSupplyDamage);
    }

    const lossLabel = document.getElementById('editDamageLossLabel');
    if (lossLabel) {
        lossLabel.textContent = isSupplyDamage ? 'Estimated Supply Loss Amount' : 'Estimated Loss Valuation';
    }

    const scanInput = document.getElementById('editDamageRollQrScan');
    if (scanInput) {
        scanInput.value = '';
        scanInput.disabled = isSupplyDamage;
    }

    setEditDamageRollScanStatus(
        isSupplyDamage
            ? 'Purchased supply damage record. Its purchase valuation is preserved when editing.'
            : (damageData.qr_code
                ? 'This QR-linked damage record must remain assigned to its original roll.'
                : 'Scan a roll QR to select the roll for this existing damage record.')
    );

    document.getElementById('editDamageNo').textContent = damageData.damage_number;
    document.getElementById('editDamageStatus').textContent = damageData.status;

    document.getElementById('editSellerSelect').value = damageData.seller_id || '';
    document.getElementById('editReasonSelect').value = damageData.damage_reason || '';
    document.getElementById('editDamagedQty').value = damageData.damaged_quantity || 1;
    document.getElementById('editDamagedWeight').value = parseFloat(damageData.damaged_weight || 0).toFixed(2);
    
    const savedLoss = parseFloat(damageData.loss_amount || 0).toFixed(2);
    document.getElementById('editEstimatedLoss').value = savedLoss;
    document.getElementById('editDefectNotes').value = damageData.defect_notes || '';
    document.getElementById('editDamageLabelCode').textContent =
        damageData.qr_code || damageData.roll_number || damageData.damage_number || 'Existing damage item';

    const rateBadge = document.getElementById('editRateBadge');
    const lossHelp = document.getElementById('editLossCalcHelp');
    const weightHelp = document.getElementById('editWeightHelp');

    if (isSupplyDamage) {
        if (rateBadge) rateBadge.textContent = 'Purchase cost';
        if (weightHelp) weightHelp.textContent = 'Purchased supply has no weight recorded';
        if (lossHelp) lossHelp.textContent = `Purchase valuation: ₹${savedLoss}`;
        const meta = document.getElementById('editDamageLabelMeta');
        if (meta) {
            meta.textContent = [damageData.variant_info, damageData.roll_number, '₹' + savedLoss].filter(Boolean).join(' • ');
        }
    } else {
        if (rateBadge) rateBadge.textContent = '₹0.00 / kg';
        if (weightHelp) weightHelp.textContent = 'Rate: ₹0.00 / kg';
        if (lossHelp) lossHelp.textContent = 'Calculated from roll rate';
        updateEditDamageLabelMeta(damageData.seller_name, damageData.roll_number);
    }

    // Photo preview
    const photoBox = document.getElementById('editCurrentPhotoBox');
    const photoLink = document.getElementById('editCurrentPhotoLink');
    const photoImg = document.getElementById('editCurrentPhotoImg');
    const photoInput = document.getElementById('editPhotoInput');
    const photoReqStar = document.getElementById('editPhotoReqStar');

    if (damageData.photo_url) {
        photoBox.style.display = '';
        const url = damageData.photo_url.startsWith('http') ? damageData.photo_url : ('<?= uploadUrl('') ?>/' + damageData.photo_url);
        photoLink.href = url;
        photoImg.src = url;
        if (photoInput) photoInput.removeAttribute('required');
        if (photoReqStar) photoReqStar.style.display = 'none';
    } else {
        photoBox.style.display = 'none';
        if (photoInput) photoInput.setAttribute('required', 'required');
        if (photoReqStar) photoReqStar.style.display = '';
    }

    // IMPORTANT: Only load supplier rolls if it is a FABRIC ROLL (never for supplies!)
    if (!isSupplyDamage && damageData.seller_id) {
        if (scanInput) scanInput.disabled = true;
        loadSupplierRollsForEdit(damageData.seller_id, damageData.seller_roll_id, damageData.id)
            .finally(() => {
                if (scanInput) {
                    scanInput.disabled = false;
                    if (document.getElementById('editDamageModal').classList.contains('show')) scanInput.focus();
                }
            });
    }

    const modal = new bootstrap.Modal(document.getElementById('editDamageModal'));
    modal.show();
}

function setEditDamageRollScanStatus(message, isError = false) {
    const status = document.getElementById('editDamageRollScanStatus');
    if (!status) return;
    status.textContent = message;
    status.className = `small mt-1 ${isError ? 'text-danger' : 'text-success'}`;
}

async function scanEditDamageRollQr() {
    const editForm = document.getElementById('editDamageForm');
    if (editForm && editForm.dataset.supplyDamage === '1') {
        setEditDamageRollScanStatus('This is a purchased supply record; roll scanning is not applicable.', true);
        return;
    }
    const scanInput = document.getElementById('editDamageRollQrScan');
    const scannedCode = scanInput ? scanInput.value.trim() : '';
    const damageId = parseInt(editForm?.dataset?.damageId, 10) || 0;
    if (!scannedCode || editDamageRollScanInProgress) return;
    if (!damageId) {
        setEditDamageRollScanStatus('Open an existing damage record before scanning a roll.', true);
        return;
    }

    editDamageRollScanInProgress = true;
    const requestId = ++editDamageRollScanRequestId;
    const originalRollId = Number(editForm.dataset.originalRollId) || 0;
    const qrLinked = editForm.dataset.qrLinked === '1';
    if (scanInput) scanInput.disabled = true;
    setEditDamageRollScanStatus('Looking up fabric roll QR…');
    try {
        const scanUrl = '<?= url('api/production/damages/scan-roll-edit') ?>'
            + '?code=' + encodeURIComponent(scannedCode)
            + '&damage_id=' + encodeURIComponent(damageId);
        const response = await fetch(scanUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const result = await response.json();
        if (requestId !== editDamageRollScanRequestId) return;
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to find this fabric roll.');
        }
        if (result.item_type !== 'FABRIC_ROLL' || !result.roll_id || !result.seller_id) {
            throw new Error('This edit form can only select a fabric roll. Please scan a fabric roll QR label.');
        }

        const sellerSelect = document.getElementById('editSellerSelect');
        const rollSelect = document.getElementById('editRollSelect');
        const targetRollId = Number(result.roll_id);
        if (qrLinked && originalRollId !== targetRollId) {
            throw new Error('This QR-linked damage record cannot be moved to a different roll. Scan a QR from its original roll.');
        }
        if (!Array.from(sellerSelect.options).some(option => option.value === String(result.seller_id))) {
            throw new Error('The supplier for this fabric roll is not available in the edit form.');
        }

        const currentRollId = Number(rollSelect.value || originalRollId);
        const resetValues = currentRollId !== targetRollId;
        const rollData = await fetchSupplierRollsForEdit(result.seller_id, damageId);
        if (requestId !== editDamageRollScanRequestId) return;
        const selectedRoll = rollData && Array.isArray(rollData.rolls)
            ? rollData.rolls.find(roll => Number(roll.id) === targetRollId)
            : null;
        if (!selectedRoll || Number(selectedRoll.available_quantity) < 1) {
            throw new Error('This roll has no remaining damageable quantity.');
        }

        sellerSelect.value = String(result.seller_id);
        populateSupplierRollsForEdit(rollData, targetRollId, resetValues);

        if (scanInput) scanInput.value = '';
        setEditDamageRollScanStatus(`Selected ${result.roll_number} for this existing damage record.`);
    } catch (error) {
        if (requestId === editDamageRollScanRequestId) {
            setEditDamageRollScanStatus(error.message || 'Unable to select this fabric roll.', true);
        }
    } finally {
        if (requestId === editDamageRollScanRequestId) {
            editDamageRollScanInProgress = false;
        }
        if (scanInput && requestId === editDamageRollScanRequestId) {
            scanInput.disabled = false;
            scanInput.focus();
        }
    }
}

function fetchSupplierRollsForEdit(sellerId, excludeDamageId = 0) {
    return fetch('<?= url('api/sellers') ?>/' + sellerId + '/rolls?exclude_damage_id=' + encodeURIComponent(excludeDamageId))
        .then(response => {
            if (!response.ok) throw new Error('Unable to load rolls for this supplier.');
            return response.json();
        });
}

function populateSupplierRollsForEdit(data, selectedRollId = null, resetValues = false) {
    const rollSelect = document.getElementById('editRollSelect');
    rollSelect.innerHTML = '<option value="">-- Choose Fabric Roll --</option>';
    loadedEditRollsMap = {};

    if (Array.isArray(data.rolls) && data.rolls.length > 0) {
        data.rolls.forEach(r => {
            loadedEditRollsMap[r.id] = r;
            const opt = document.createElement('option');
            opt.value = r.id;
            const availWt = parseFloat(r.available_weight) || 0;
            const availQty = parseInt(r.available_quantity, 10) || 0;
            const usedQty = parseInt(r.used_quantity, 10) || 0;
            opt.textContent = `${r.roll_number} (${r.color || 'No Color'} - ${r.design_name || 'No Design'}) • Damageable: ${availQty} pcs / ${availWt.toFixed(2)} kg${usedQty > 0 ? ` • ${usedQty} pcs assigned` : ''}`;
            if (selectedRollId && Number(selectedRollId) === Number(r.id)) opt.selected = true;
            rollSelect.appendChild(opt);
        });

        if (selectedRollId && rollSelect.value) {
            handleEditRollSelectionChange(rollSelect, resetValues);
        }
    } else {
        rollSelect.innerHTML = '<option value="">No rolls found for this supplier</option>';
    }
}

function loadSupplierRollsForEdit(sellerId, selectedRollId = null, excludeDamageId = 0, resetValues = false) {
    const rollSelect = document.getElementById('editRollSelect');
    if (!sellerId) {
        rollSelect.innerHTML = '<option value="">-- Select Supplier First --</option>';
        const scanInput = document.getElementById('editDamageRollQrScan');
        if (scanInput) scanInput.disabled = false;
        return Promise.resolve(null);
    }

    const scanInput = document.getElementById('editDamageRollQrScan');
    if (scanInput) scanInput.disabled = true;
    rollSelect.innerHTML = '<option value="">Loading rolls...</option>';

    return fetchSupplierRollsForEdit(sellerId, excludeDamageId)
        .then(data => {
            populateSupplierRollsForEdit(data, selectedRollId, resetValues);
            return data;
        })
        .catch(err => {
            console.error('Error fetching edit rolls:', err);
            rollSelect.innerHTML = '<option value="">Failed to load rolls</option>';
            return null;
        })
        .finally(() => {
            if (scanInput) scanInput.disabled = false;
        });
}

function handleEditRollSelectionChange(selectEl, resetValues = true) {
    const rollId = selectEl.value;
    if (!rollId || !loadedEditRollsMap[rollId]) return;

    const r = loadedEditRollsMap[rollId];
    const m = getRollMetrics(r);

    const qtyInput = document.getElementById('editDamagedQty');
    if (qtyInput) {
        qtyInput.max = m.availQty;
        qtyInput.disabled = m.availQty < 1;
    }

    if (resetValues) {
        const defaultQty = parseInt(qtyInput.value, 10) || 1;
        const defaultWeight = defaultQty * m.weightPerPc;
        if (qtyInput) qtyInput.value = defaultQty;
        document.getElementById('editDamagedWeight').value = defaultWeight.toFixed(2);
        updateEditCalculations(m, defaultWeight);
    } else {
        const curQty = parseInt(document.getElementById('editDamagedQty').value) || 1;
        const curWeight = parseFloat(document.getElementById('editDamagedWeight').value) || (curQty * m.weightPerPc);
        updateEditCalculations(m, curWeight);
    }

}

function openResolveModal(damageData) {
    document.getElementById('resolveDamageForm').action = '<?= url('production/damages/resolve') ?>/' + damageData.id;
    document.getElementById('resDamageNo').textContent = damageData.damage_number || '—';
    document.getElementById('resSellerName').textContent = damageData.seller_company || damageData.seller_name || 'Own Production / In-House';
    document.getElementById('resRollInfo').textContent = damageData.roll_number ? `${damageData.roll_number} (${damageData.damaged_weight || 0} kg)` : `${damageData.product_name || damageData.qr_code || 'Damaged Item'} (${damageData.damaged_quantity || 1} pcs)`;
    document.getElementById('resReason').textContent = damageData.damage_reason || '—';
    document.getElementById('resLossAmount').textContent = '₹ ' + parseFloat(damageData.loss_amount || 0).toFixed(2);

    document.getElementById('resStatusSelect').value = damageData.status || 'LOGGED';
    document.getElementById('resTypeSelect').value = (damageData.resolution_type && damageData.resolution_type !== 'NONE') ? damageData.resolution_type : '';
    document.getElementById('inputRefundAmount').value = damageData.refund_amount > 0 ? damageData.refund_amount : damageData.loss_amount;
    document.getElementById('inputDebitNote').value = damageData.debit_note_number || '';

    const sourceWeight = Number(damageData.initial_roll_weight) || Number(damageData.damaged_weight) || 0;
    const sourcePrice = Number(damageData.initial_roll_price) || Number(damageData.loss_amount) || 0;
    document.getElementById('inputReplacementRoll').value =
        damageData.replacement_roll_code || damageData.replacement_roll_number ||
        (damageData.roll_number ? `${damageData.roll_number}-REPL` : 'ROLL-REPL');
    document.getElementById('inputReplacementColor').value =
        damageData.replacement_roll_color || damageData.roll_color || 'STANDARD';
    document.getElementById('inputReplacementDesign').value =
        damageData.replacement_roll_design || damageData.roll_design || 'PLAIN';
    const designCountEl = document.getElementById('inputReplacementDesignCount');
    if (designCountEl) {
        designCountEl.value = damageData.replacement_roll_design_count || damageData.roll_design_count || '1';
    }
    document.getElementById('inputReplacementQuantity').value =
        damageData.replacement_roll_quantity || damageData.initial_roll_quantity || damageData.damaged_quantity || '1';
    const replacementWeight = Number(damageData.replacement_roll_weight) || sourceWeight;
    const hasSavedReplacementPrice = damageData.replacement_roll_price !== null &&
        damageData.replacement_roll_price !== undefined && String(damageData.replacement_roll_price) !== '';
    const replacementPrice = hasSavedReplacementPrice
        ? Number(damageData.replacement_roll_price)
        : sourcePrice;
    document.getElementById('inputReplacementWeight').value = replacementWeight > 0 ? replacementWeight.toFixed(2) : '';
    document.getElementById('inputReplacementPrice').value =
        Number.isFinite(replacementPrice) && replacementPrice >= 0 ? replacementPrice.toFixed(2) : '';

    const hsnHidden = document.getElementById('inputReplacementHsn');
    if (hsnHidden) {
        hsnHidden.value = damageData.replacement_roll_hsn_code || damageData.roll_hsn_code ||
            damageData.source_roll_purchase_hsn_code || '';
        const btnText = document.querySelector('#fieldReplacementBox .hsn-btn-text');
        if (btnText) {
            const selectedHsn = (window.hsnCodesList || []).find(hsn =>
                String(hsn.hsn_code).toUpperCase() === String(hsnHidden.value).toUpperCase()
            );
            btnText.textContent = selectedHsn
                ? `${selectedHsn.hsn_code}${selectedHsn.description ? ` (${selectedHsn.description})` : ''}`
                : (hsnHidden.value || '-- Select HSN --');
        }
    }
    const gstSelect = document.getElementById('inputReplacementGstType');
    const savedGstType = damageData.replacement_gst_type || damageData.source_roll_gst_type || 'EXEMPTED';
    gstSelect.value = Array.from(gstSelect.options).some(option => option.value === savedGstType)
        ? savedGstType
        : 'EXEMPTED';

    const modeSelect = document.getElementById('inputReplacementTaxMode');
    if (modeSelect) {
        modeSelect.value = damageData.replacement_tax_mode || 'PERCENT';
    }
    const valInput = document.getElementById('inputReplacementTaxValue');
    if (valInput) {
        valInput.value = (damageData.replacement_tax_value !== undefined && damageData.replacement_tax_value !== null)
            ? damageData.replacement_tax_value
            : (damageData.replacement_roll_gst_rate || '0');
    }
    const cgstInput = document.getElementById('inputReplacementCgstValue');
    if (cgstInput) {
        cgstInput.value = (damageData.replacement_cgst_value !== undefined && damageData.replacement_cgst_value !== null)
            ? damageData.replacement_cgst_value
            : '0';
    }
    updateReplacementTaxFields();

    const replPhotoInp = document.getElementById('inputReplacementPhoto');
    if (replPhotoInp) replPhotoInp.value = '';
    const replPhotoPreview = document.getElementById('replacementPhotoPreview');
    const replPhotoLink = document.getElementById('replacementPhotoPreviewLink');
    if (replPhotoPreview && replPhotoLink && damageData.replacement_roll_photo_url) {
        const photoUrl = damageData.replacement_roll_photo_url.startsWith('http')
            ? damageData.replacement_roll_photo_url
            : ('<?= uploadUrl('') ?>/' + damageData.replacement_roll_photo_url);
        replPhotoLink.href = photoUrl;
        replPhotoPreview.style.display = '';
    } else if (replPhotoPreview) {
        replPhotoPreview.style.display = 'none';
    }
    document.getElementById('inputResolutionNotes').value = damageData.resolution_notes || '';

    handleResolutionStatusChange(document.getElementById('resStatusSelect').value);
    handleResolutionTypeChange(document.getElementById('resTypeSelect').value);

    const modal = new bootstrap.Modal(document.getElementById('resolveModal'));
    modal.show();
}

function updateReplacementTaxFields() {
    const gstSelect = document.getElementById('inputReplacementGstType');
    const modeField = document.getElementById('fieldReplacementTaxMode');
    const valField = document.getElementById('fieldReplacementTaxValue');
    const cgstField = document.getElementById('fieldReplacementCgstValue');
    const modeSelect = document.getElementById('inputReplacementTaxMode');
    const valInput = document.getElementById('inputReplacementTaxValue');
    const cgstInput = document.getElementById('inputReplacementCgstValue');
    const valLabel = document.getElementById('labelReplacementTaxValue');
    const cgstLabel = document.getElementById('labelReplacementCgstValue');
    const photoBox = document.getElementById('fieldReplacementPhotoBox');

    if (!gstSelect) return;
    const gstType = gstSelect.value;
    const isExempted = gstType === 'EXEMPTED';
    const isBoth = gstType === 'BOTH';
    const mode = modeSelect ? modeSelect.value : 'PERCENT';
    const symbol = mode === 'PERCENT' ? '%' : '₹';

    if (modeField) modeField.style.display = isExempted ? 'none' : '';
    if (valField) valField.style.display = isExempted ? 'none' : '';
    if (cgstField) cgstField.style.display = (!isExempted && isBoth) ? '' : 'none';

    if (valLabel) {
        valLabel.textContent = isBoth ? `SGST (${symbol})` : `${gstType} (${symbol})`;
    }
    if (cgstLabel) {
        cgstLabel.textContent = `CGST (${symbol})`;
    }

    if (photoBox) {
        if (isExempted) {
            photoBox.className = 'col-lg-5 col-md-8';
        } else if (isBoth) {
            photoBox.className = 'col-lg-3 col-md-12';
        } else {
            photoBox.className = 'col-lg-3 col-md-8';
        }
    }

    if (isExempted) {
        if (valInput) valInput.value = '0';
        if (cgstInput) cgstInput.value = '0';
    } else {
        // If tax value is 0 or empty, try to auto-populate from current selected HSN
        if (valInput && (!valInput.value || parseFloat(valInput.value) === 0)) {
            const hsnCode = document.getElementById('inputReplacementHsn')?.value || '';
            if (hsnCode && window.hsnCodesList) {
                const foundHsn = window.hsnCodesList.find(h => String(h.hsn_code).toUpperCase() === String(hsnCode).toUpperCase());
                if (foundHsn && parseFloat(foundHsn.gst_rate) > 0) {
                    const rate = parseFloat(foundHsn.gst_rate);
                    if (isBoth) {
                        valInput.value = (rate / 2).toFixed(2);
                        if (cgstInput) cgstInput.value = (rate / 2).toFixed(2);
                    } else {
                        valInput.value = rate;
                    }
                }
            }
        }
    }
}

function handleResolutionStatusChange(status) {
    const resType = document.getElementById('resTypeSelect');
    if (status === 'REFUND_RECEIVED') {
        resType.value = 'SUPPLIER_REFUND';
    } else if (status === 'REPLACEMENT_RECEIVED') {
        resType.value = 'SUPPLIER_REPLACEMENT';
    } else if (status === 'REPLACEMENT_THIRD_PARTY') {
        resType.value = 'SUPPLIER_REPLACEMENT_THIRD_PARTY';
    }
    handleResolutionTypeChange(resType.value);
}

function handleResolutionTypeChange(type) {
    const refundFields = document.querySelectorAll('.res-field-refund');
    const replFields = document.querySelectorAll('.res-field-replacement');
    const replTpFields = document.querySelectorAll('.res-field-replacement-tp');

    refundFields.forEach(el => el.style.display = (type === 'SUPPLIER_REFUND' || type === 'RATE_CONCESSION') ? '' : 'none');
    replFields.forEach(el => el.style.display = (type === 'SUPPLIER_REPLACEMENT') ? '' : 'none');
    replTpFields.forEach(el => el.style.display = (type === 'SUPPLIER_REPLACEMENT_THIRD_PARTY') ? '' : 'none');

    // Validation removed for Supplier Replacement Roll Details & Third Party fields
    const replInputs = ['inputReplacementRoll', 'inputReplacementColor', 'inputReplacementDesign', 'inputReplacementDesignCount', 'inputReplacementQuantity', 'inputReplacementWeight', 'inputReplacementPrice'];
    replInputs.forEach(id => {
        const inp = document.getElementById(id);
        if (inp) {
            inp.removeAttribute('required');
        }
    });
}

window.hsnCodesList = <?= json_encode($hsnCodes ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.tpSubCategoriesList = <?= json_encode($tpSubCategories ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.tpSubSubCategoriesList = <?= json_encode($tpSubSubCategories ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

function filterTpSubCategories() {
    const catSelect = document.getElementById('inputTpCategory');
    const subSelect = document.getElementById('inputTpSubCategory');
    const subSubSelect = document.getElementById('inputTpSubSubCategory');
    if (!catSelect || !subSelect || !subSubSelect) return;

    const selectedOpt = catSelect.options[catSelect.selectedIndex];
    const catId = selectedOpt ? selectedOpt.getAttribute('data-id') : '';
    subSelect.innerHTML = '<option value="">-- Sub Category --</option>';
    subSubSelect.innerHTML = '<option value="">-- Sub Sub --</option>';

    if (!catId) return;
    (window.tpSubCategoriesList || []).forEach(sub => {
        if (String(sub.category_id) === String(catId)) {
            const opt = document.createElement('option');
            opt.value = sub.name;
            opt.textContent = sub.name;
            opt.setAttribute('data-id', sub.id);
            subSelect.appendChild(opt);
        }
    });
}

function filterTpSubSubCategories() {
    const subSelect = document.getElementById('inputTpSubCategory');
    const subSubSelect = document.getElementById('inputTpSubSubCategory');
    if (!subSelect || !subSubSelect) return;

    const selectedOpt = subSelect.options[subSelect.selectedIndex];
    const subId = selectedOpt ? selectedOpt.getAttribute('data-id') : '';
    subSubSelect.innerHTML = '<option value="">-- Sub Sub --</option>';

    if (!subId) return;
    (window.tpSubSubCategoriesList || []).forEach(ss => {
        if (String(ss.subcategory_id) === String(subId)) {
            const opt = document.createElement('option');
            opt.value = ss.name;
            opt.textContent = ss.name;
            opt.setAttribute('data-id', ss.id);
            subSubSelect.appendChild(opt);
        }
    });
}
let activeHsnTarget = null;

function safeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function initHsnDropdown(container, hiddenSelector) {
    const hiddenInput = container.querySelector(hiddenSelector);
    const dropdownEl = container.querySelector('.hsn-dropdown');
    if (!hiddenInput || !dropdownEl) return;

    const btn = dropdownEl.querySelector('.hsn-dropdown-btn');
    const btnText = dropdownEl.querySelector('.hsn-btn-text');
    const searchInput = dropdownEl.querySelector('.hsn-search-input');
    const optionsList = dropdownEl.querySelector('.hsn-options-list');

    const triggerBtn = container.querySelector('.btn-add-hsn-trigger');
    if (triggerBtn) {
        triggerBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            activeHsnTarget = { hiddenInput, btnText, btn };
            openQuickAddHsnModal(searchInput ? searchInput.value.trim() : '');
        });
    }

    function renderOptions(query = '') {
        const q = query.trim().toUpperCase();
        const matches = (window.hsnCodesList || []).filter(h => {
            if (!q) return true;
            return (h.hsn_code && h.hsn_code.toUpperCase().includes(q)) ||
                   (h.description && h.description.toUpperCase().includes(q));
        });

        let html = '';
        html += `<div class="dropdown-item px-2 py-1.5 cursor-pointer small border-bottom select-hsn-item" data-code="" style="cursor:pointer;">
            <span class="text-muted fst-italic">-- No HSN Code --</span>
        </div>`;

        if (matches.length === 0) {
            html += `<div class="p-2 text-center text-muted small">No matching HSN codes found.</div>`;
        } else {
            matches.forEach(h => {
                const isSelected = String(hiddenInput.value).toUpperCase() === String(h.hsn_code).toUpperCase();
                html += `<div class="dropdown-item px-2 py-1.5 cursor-pointer d-flex justify-content-between align-items-center select-hsn-item ${isSelected ? 'bg-primary-subtle text-primary fw-bold' : ''}" data-code="${safeHtml(h.hsn_code)}" data-desc="${safeHtml(h.description || '')}" data-gst="${h.gst_rate || 0}" style="cursor:pointer; font-size: 0.82rem;">
                    <div>
                        <span class="font-monospace fw-semibold">${safeHtml(h.hsn_code)}</span>
                        ${h.description ? `<small class="d-block text-muted text-truncate" style="max-width: 200px;">${safeHtml(h.description)}</small>` : ''}
                    </div>
                    <span class="badge bg-light text-dark border ms-1 font-monospace" style="font-size:10px;">${parseFloat(h.gst_rate || 0).toFixed(1)}%</span>
                </div>`;
            });
        }

        html += `<div class="p-1.5 border-top bg-light text-center">
            <button type="button" class="btn btn-outline-primary btn-xs w-100 py-1 small fw-semibold btn-add-hsn-inline">
                <i class="bi bi-plus-circle me-1"></i>+ Add New HSN Code
            </button>
        </div>`;

        optionsList.innerHTML = html;

        optionsList.querySelector('.btn-add-hsn-inline')?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const bsDropdown = bootstrap.Dropdown.getInstance(btn);
            if (bsDropdown) bsDropdown.hide();
            activeHsnTarget = { hiddenInput, btnText, btn };
            openQuickAddHsnModal(searchInput.value.trim());
        });

        optionsList.querySelectorAll('.select-hsn-item').forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const code = item.dataset.code || '';
                const desc = item.dataset.desc || '';
                const gstRate = parseFloat(item.dataset.gst) || 0;
                hiddenInput.value = code;
                if (!code) {
                    btnText.textContent = '-- Select HSN --';
                } else {
                    btnText.innerHTML = `<span class="fw-bold text-primary">${safeHtml(code)}</span> ${desc ? `<span class="text-muted small">(${safeHtml(desc).slice(0, 16)}${desc.length > 16 ? '...' : ''})</span>` : ''}`;
                }
                const bsDropdown = bootstrap.Dropdown.getInstance(btn);
                if (bsDropdown) bsDropdown.hide();
                hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));

                if (hiddenInput.id === 'inputReplacementHsn') {
                    const gstSelect = document.getElementById('inputReplacementGstType');
                    if (gstRate > 0) {
                        if (gstSelect && gstSelect.value === 'EXEMPTED') {
                            gstSelect.value = 'IGST';
                        }
                        const taxVal = document.getElementById('inputReplacementTaxValue');
                        const cgstVal = document.getElementById('inputReplacementCgstValue');
                        if (gstSelect && gstSelect.value === 'BOTH') {
                            if (taxVal) taxVal.value = (gstRate / 2).toFixed(2);
                            if (cgstVal) cgstVal.value = (gstRate / 2).toFixed(2);
                        } else {
                            if (taxVal) taxVal.value = gstRate;
                        }
                    }
                    updateReplacementTaxFields();
                }
            });
        });
    }

    dropdownEl.addEventListener('shown.bs.dropdown', () => {
        renderOptions(searchInput.value);
        setTimeout(() => searchInput.focus(), 50);
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            renderOptions(searchInput.value);
        });
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const firstOption = optionsList.querySelector('.select-hsn-item[data-code]:not([data-code=""])');
                if (firstOption) {
                    firstOption.click();
                } else if (searchInput.value.trim()) {
                    const bsDropdown = bootstrap.Dropdown.getInstance(btn);
                    if (bsDropdown) bsDropdown.hide();
                    activeHsnTarget = { hiddenInput, btnText, btn };
                    openQuickAddHsnModal(searchInput.value.trim());
                }
            }
        });
    }

    renderOptions('');
}

function openQuickAddHsnModal(presetCode = '') {
    const codeInp = document.getElementById('quickHsnCodeInput');
    const descInp = document.getElementById('quickHsnDescInput');
    const gstInp = document.getElementById('quickHsnGstInput');
    const alertBox = document.getElementById('quickHsnAlert');
    if (codeInp) codeInp.value = presetCode || '';
    if (descInp) descInp.value = '';
    if (alertBox) alertBox.classList.add('d-none');
    const modalEl = document.getElementById('modalQuickAddHsn');
    if (modalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
        setTimeout(() => {
            if (presetCode && descInp) descInp.focus();
            else if (codeInp) codeInp.focus();
        }, 300);
    }
}

function initQuickAddHsnModalHandler() {
    const btnSave = document.getElementById('btnSaveQuickHsn');
    if (!btnSave) return;
    btnSave.addEventListener('click', () => {
        const code = (document.getElementById('quickHsnCodeInput')?.value || '').trim().toUpperCase();
        const desc = (document.getElementById('quickHsnDescInput')?.value || '').trim();
        const alertBox = document.getElementById('quickHsnAlert');

        if (!code || code.length < 2) {
            if (alertBox) { alertBox.textContent = 'Please enter a valid HSN code (at least 2 characters).'; alertBox.classList.remove('d-none'); }
            return;
        }
        if (!desc) {
            if (alertBox) { alertBox.textContent = 'Please enter a commodity / item description.'; alertBox.classList.remove('d-none'); }
            return;
        }

        btnSave.disabled = true;
        btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        const fd = new FormData();
        fd.append('hsn_code', code);
        fd.append('description', desc);
        const csrf = document.querySelector('input[name="csrf_token"]');
        if (csrf) fd.append('csrf_token', csrf.value);

        fetch('<?= url("api/hsn-codes/store") ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(r => r.json())
        .then(res => {
            btnSave.disabled = false;
            btnSave.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Save &amp; Select HSN';

            if (res.success && res.data) {
                const newHsn = res.data;
                const existingIdx = (window.hsnCodesList || []).findIndex(h => String(h.hsn_code).toUpperCase() === String(newHsn.hsn_code).toUpperCase());
                if (existingIdx >= 0) {
                    window.hsnCodesList[existingIdx] = newHsn;
                } else {
                    if (!window.hsnCodesList) window.hsnCodesList = [];
                    window.hsnCodesList.push(newHsn);
                }

                if (activeHsnTarget && activeHsnTarget.hiddenInput) {
                    activeHsnTarget.hiddenInput.value = newHsn.hsn_code;
                    if (activeHsnTarget.btnText) {
                        activeHsnTarget.btnText.innerHTML = `<span class="fw-bold text-primary">${safeHtml(newHsn.hsn_code)}</span> <span class="text-muted small">(${safeHtml(newHsn.description).slice(0, 16)}${newHsn.description.length > 16 ? '...' : ''})</span>`;
                    }
                    const bsDropdown = bootstrap.Dropdown.getInstance(activeHsnTarget.btn);
                    if (bsDropdown) bsDropdown.hide();
                    activeHsnTarget.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                    activeHsnTarget.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));

                    if (activeHsnTarget.hiddenInput.id === 'inputReplacementHsn') {
                        const gstSelect = document.getElementById('inputReplacementGstType');
                        const gstRate = parseFloat(newHsn.gst_rate) || 0;
                        if (gstRate > 0) {
                            if (gstSelect && gstSelect.value === 'EXEMPTED') {
                                gstSelect.value = 'IGST';
                            }
                            const taxVal = document.getElementById('inputReplacementTaxValue');
                            const cgstVal = document.getElementById('inputReplacementCgstValue');
                            if (gstSelect && gstSelect.value === 'BOTH') {
                                if (taxVal) taxVal.value = (gstRate / 2).toFixed(2);
                                if (cgstVal) cgstVal.value = (gstRate / 2).toFixed(2);
                            } else {
                                if (taxVal) taxVal.value = gstRate;
                            }
                        }
                        updateReplacementTaxFields();
                    }
                }

                const modalEl = document.getElementById('modalQuickAddHsn');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
            } else {
                if (alertBox) {
                    alertBox.textContent = res.message || 'Failed to save HSN Code.';
                    alertBox.classList.remove('d-none');
                }
            }
        })
        .catch(err => {
            btnSave.disabled = false;
            btnSave.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Save &amp; Select HSN';
            if (alertBox) {
                alertBox.textContent = 'Server error while saving HSN code.';
                alertBox.classList.remove('d-none');
            }
        });
    });
}

// Client-side form submit validation
document.addEventListener('DOMContentLoaded', () => {
    const replBox = document.getElementById('fieldReplacementBox');
    document.querySelectorAll('#reportDamageModal form, #editDamageModal form').forEach(f => {
        f.addEventListener('submit', function(e) {
            if (f.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            f.dataset.submitting = '1';
            const btn = f.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
            }
        });
    });
    if (replBox) {
        initHsnDropdown(replBox, '#inputReplacementHsn');
    }
    const replTpBox = document.getElementById('fieldReplacementThirdPartyBox');
    if (replTpBox) {
        initHsnDropdown(replTpBox, '#inputTpHsn');
    }
    initQuickAddHsnModalHandler();

    const editRollScanInput = document.getElementById('editDamageRollQrScan');
    if (editRollScanInput) {
        const editModal = document.getElementById('editDamageModal');
        editModal.addEventListener('shown.bs.modal', () => {
            if (document.getElementById('editDamageForm')?.dataset.supplyDamage !== '1') {
                editRollScanInput.focus();
            }
        });
        editModal.addEventListener('hidden.bs.modal', () => {
            editDamageRollScanRequestId++;
            editDamageRollScanInProgress = false;
            editRollScanInput.disabled = false;
            editRollScanInput.value = '';
            setEditDamageRollScanStatus('');
        });
        editRollScanInput.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                scanEditDamageRollQr();
            }
        });
        editRollScanInput.addEventListener('input', () => {
            if (!editDamageRollScanInProgress) setEditDamageRollScanStatus('');
        });
    }

    const scanInput = document.getElementById('damageRollQrScan');
    if (scanInput) {
        const damageModal = document.getElementById('reportDamageModal');
        damageModal.addEventListener('shown.bs.modal', () => scanInput.focus());
        damageModal.addEventListener('hidden.bs.modal', () => {
            closeDamageReasonEditor();
            clearDamageRollSelection();
            scanInput.value = '';
            setDamageRollScanStatus('');
        });
        scanInput.addEventListener('keydown', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                scanDamageRollQr();
            }
        });
        scanInput.addEventListener('input', () => {
            if (!damageScanInProgress) setDamageRollScanStatus('');
        });
    }

    const resolveForm = document.getElementById('resolveDamageForm');
    if (resolveForm) {
        resolveForm.addEventListener('submit', function(e) {
            const status = document.getElementById('resStatusSelect').value.trim();
            const resType = document.getElementById('resTypeSelect').value.trim();

            if (!status) {
                alert('Update Damage Status is required. Please select a status.');
                e.preventDefault();
                return false;
            }
            if (!resType || resType === 'NONE') {
                alert('Resolution Method is required. Please select a resolution method.');
                e.preventDefault();
                return false;
            }
        });
    }

    const reportForm = document.getElementById('reportDamageForm');
    if (reportForm) {
        reportForm.addEventListener('submit', function(e) {
            if (damageScannedLabels.length === 0) {
                alert('Scan at least one valid QR label or barcode first.');
                e.preventDefault();
                return false;
            }
            if (damageScanInProgress) {
                alert('Please wait for the current QR scan to finish.');
                e.preventDefault();
                return false;
            }
            for (const item of damageScannedLabels) {
                const maxStock = Math.max(1, parseInt(item.availableStock, 10) || 1);
                if (item.qty > maxStock) {
                    alert(`Damage count for ${item.code} (${item.qty} pcs) cannot exceed available inventory stock (${maxStock} pcs). Random counts are not permitted.`);
                    e.preventDefault();
                    return false;
                }
                if (!item.damageReason || !item.damageReason.trim()) {
                    alert(`Please select a Damage / Defect Reason for QR label ${item.code}.`);
                    e.preventDefault();
                    return false;
                }
                if (!item.photoInput || !item.photoInput.files || item.photoInput.files.length === 0) {
                    alert(`Defect Photo / Evidence image is required for QR label ${item.code}.`);
                    item.photoInput?.focus();
                    e.preventDefault();
                    return false;
                }
            }
        });
    }

    const editForm = document.getElementById('editDamageForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            const sellerId = document.getElementById('editSellerSelect').value;
            const rollId = document.getElementById('editRollSelect').value;
            const reason = document.getElementById('editReasonSelect').value.trim();
            const qty = parseInt(document.getElementById('editDamagedQty').value) || 0;
            const photoInput = document.getElementById('editPhotoInput');

            const isNonRollDamage = editForm.dataset.supplyDamage === '1' || !editForm.dataset.originalRollId || editForm.dataset.originalRollId === '0';
            if (!isNonRollDamage) {
                if (!sellerId) {
                    alert('Please choose a Material Supplier / Mill.');
                    e.preventDefault();
                    return false;
                }
                if (!rollId) {
                    alert('Please select a Defective Fabric Roll.');
                    e.preventDefault();
                    return false;
                }
            }
            if (rollId && loadedEditRollsMap[rollId]) {
                const m = getRollMetrics(loadedEditRollsMap[rollId]);
                const maxQty = m.availQty;
                if (qty > maxQty) {
                    alert(`Damaged Quantity (${qty} pcs) cannot exceed the available roll quantity (${maxQty} pcs).`);
                    e.preventDefault();
                    return false;
                }
                if (qty < 1) {
                    alert('Damaged Quantity must be at least 1 pc.');
                    e.preventDefault();
                    return false;
                }
            }
            if (!reason) {
                alert('Please enter a Damage / Defect Reason.');
                e.preventDefault();
                return false;
            }
            if (photoInput && photoInput.hasAttribute('required') && (!photoInput.files || photoInput.files.length === 0)) {
                alert('Defect Photo / Evidence is required. Please attach a photo.');
                e.preventDefault();
                return false;
            }
        });
    }

    // Deep-linking from Supplier view
    const urlParams = new URLSearchParams(window.location.search);
    const reportSellerId = urlParams.get('report_seller_id');
    if (reportSellerId) {
        const modal = new bootstrap.Modal(document.getElementById('reportDamageModal'));
        modal.show();
        setDamageRollScanStatus('Scan the specific fabric QR label to report damage.');
    }

    // Initialize Damage Records Table Pagination
    if (typeof window.initClientPagination === 'function' && document.getElementById('damagesTable')) {
        const damagesPagination = window.initClientPagination({
            container: '#damagesTable tbody',
            itemSelector: 'tr.damage-row',
            footer: '#damagesPaginationFooter',
            infoEl: '#damagesPageInfo',
            paginationList: '#damagesPaginationList',
            pageSizeSelect: '#damagesPageSizeSelect',
            pageSize: 10,
            itemName: 'records'
        });

        const searchInput = document.getElementById('damageSearchInput');
        if (searchInput && damagesPagination) {
            let debounceTimer;
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    const q = searchInput.value.trim().toLowerCase();
                    damagesPagination.filter(row => {
                        if (!q) return true;
                        const text = (row.textContent || '').toLowerCase();
                        return text.includes(q);
                    });
                }, 150);
            });
        }
    }
});

function addDamageReason(selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;

    if (activeDamageReasonEditor && activeDamageReasonEditor.select === select) {
        closeDamageReasonEditor();
        return;
    }
    closeDamageReasonEditor();

    const editor = document.createElement('div');
    editor.className = 'mt-2 p-2 border rounded bg-light';
    const label = document.createElement('label');
    label.className = 'form-label small fw-semibold mb-1';
    label.textContent = 'New Damage / Defect Reason';
    const input = document.createElement('input');
    input.type = 'text';
    input.maxLength = 255;
    input.className = 'form-control form-control-sm';
    input.placeholder = 'Enter a damage reason';
    const actions = document.createElement('div');
    actions.className = 'd-flex justify-content-end gap-2 mt-2';
    const cancelButton = document.createElement('button');
    cancelButton.type = 'button';
    cancelButton.className = 'btn btn-sm btn-outline-secondary';
    cancelButton.textContent = 'Cancel';
    cancelButton.addEventListener('click', () => closeDamageReasonEditor());
    const saveButton = document.createElement('button');
    saveButton.type = 'button';
    saveButton.className = 'btn btn-sm btn-primary';
    saveButton.textContent = 'Save Reason';
    saveButton.addEventListener('click', () => saveDamageReason());
    const status = document.createElement('div');
    status.className = 'small mt-1 d-none';
    status.setAttribute('role', 'status');
    actions.append(cancelButton, saveButton);
    editor.append(label, input, actions, status);
    (select.closest('.col-md-6') || select.parentElement).appendChild(editor);

    activeDamageReasonEditor = { container: editor, select, input, saveButton, cancelButton, status };
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            saveDamageReason();
        } else if (event.key === 'Escape') {
            closeDamageReasonEditor();
        }
    });
    input.focus();
}

function closeDamageReasonEditor(expectedEditor = null) {
    if (!activeDamageReasonEditor || (expectedEditor && activeDamageReasonEditor.container !== expectedEditor.container)) return;
    activeDamageReasonEditor.container.remove();
    activeDamageReasonEditor = null;
}

async function saveDamageReason() {
    const editor = activeDamageReasonEditor;
    if (!editor) return;
    const reason = editor.input.value.trim();
    if (!reason) {
        editor.status.textContent = 'Please enter a damage reason.';
        editor.status.className = 'small mt-1 text-danger';
        editor.input.focus();
        return;
    }

    editor.saveButton.disabled = true;
    editor.cancelButton.disabled = true;
    editor.saveButton.textContent = 'Saving...';
    editor.status.textContent = '';
    editor.status.className = 'small mt-1 d-none';

    const formData = new FormData();
    formData.append('_csrf_token', '<?= CSRF::token() ?>');
    formData.append('reason', reason);

    try {
        const response = await fetch('<?= url('production/damages/reasons/store') ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to save this damage reason.');
        }

        const savedReason = result.reason;
        if (!damageReasonOptions.some(option => option.toLowerCase() === savedReason.toLowerCase())) {
            damageReasonOptions.push(savedReason);
        }
        if (!Array.from(editor.select.options).some(option => option.value.toLowerCase() === savedReason.toLowerCase())) {
            const option = document.createElement('option');
            option.value = savedReason;
            option.textContent = savedReason;
            editor.select.appendChild(option);
        }
        editor.select.value = savedReason;
        editor.select.dispatchEvent(new Event('change', { bubbles: true }));
        closeDamageReasonEditor(editor);
    } catch (error) {
        editor.status.textContent = error.message || 'Unable to save this damage reason.';
        editor.status.className = 'small mt-1 text-danger';
        editor.saveButton.disabled = false;
        editor.cancelButton.disabled = false;
        editor.saveButton.textContent = 'Save Reason';
    }
}
</script>


<!-- Modal to View Damaged Item QR Code Details -->
<div class="modal fade" id="damageQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-qr-code-scan me-2"></i>Damaged Item Quarantined QR Code
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="alert alert-danger py-1 px-3 mb-3 d-inline-block fw-bold small">
                    <i class="bi bi-shield-x me-1"></i> QUARANTINED DEFECTIVE ITEM · NOT FOR SALE
                </div>

                <!-- Big QR Code Container -->
                <div class="d-flex justify-content-center mb-3">
                    <div id="modalDamageQrBox" class="p-2 border rounded bg-white shadow-sm" style="width: 170px; height: 170px; display: flex; align-items: center; justify-content: center;"></div>
                </div>

                <h4 class="fw-bold font-monospace text-dark mb-1" id="modalDamageQrText"></h4>
                <div class="text-danger fw-bold small mb-3" id="modalDamageNum"></div>

                <div class="bg-light p-3 rounded text-start small border">
                    <div class="row g-2">
                        <div class="col-6"><span class="text-muted d-block" id="modalDamageRollLabel">Roll Number:</span><strong id="modalDamageRoll"></strong></div>
                        <div class="col-6"><span class="text-muted d-block" id="modalDamageWeightLabel">Damaged Weight:</span><strong id="modalDamageWeight" class="text-danger"></strong></div>
                        <div class="col-6"><span class="text-muted d-block">Supplier:</span><strong id="modalDamageSupplier"></strong></div>
                        <div class="col-6"><span class="text-muted d-block">Defect Reason:</span><strong id="modalDamageReason" class="text-danger"></strong></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 justify-content-between">
                <span class="text-muted small">Billing restriction active for this QR code.</span>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Generate clean QR thumbnails for all damage rows
    document.querySelectorAll('.damage-qr-canvas').forEach(function(box) {
        const qrText = box.getAttribute('data-qr');
        if (qrText && typeof QRCode !== 'undefined') {
            try {
                box.innerHTML = '';
                new QRCode(box, {
                    text: qrText,
                    width: 40,
                    height: 40,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.L
                });
                setTimeout(function() {
                    box.removeAttribute('title');
                    box.querySelectorAll('img, canvas').forEach(function(el) { el.removeAttribute('title'); });
                }, 40);
            } catch (err) {
                console.error("Damage QR Thumb Error:", err);
            }
        }
    });
});

function showDamageQrModal(damageNumber, qrCode, rollNumber, reason, weight, supplier) {
    const isSupply = /^SP\d+/i.test(String(qrCode).trim());
    const rollLabel = document.getElementById('modalDamageRollLabel');
    const weightLabel = document.getElementById('modalDamageWeightLabel');

    if (rollLabel) rollLabel.textContent = isSupply ? 'Supply Item:' : 'Roll Number:';
    if (weightLabel) weightLabel.textContent = isSupply ? 'Item Type:' : 'Damaged Weight:';

    document.getElementById('modalDamageNum').textContent = 'Damage Record: ' + damageNumber;
    document.getElementById('modalDamageQrText').textContent = qrCode;
    document.getElementById('modalDamageRoll').textContent = rollNumber;
    document.getElementById('modalDamageReason').textContent = reason;
    document.getElementById('modalDamageWeight').textContent = isSupply ? 'GARMENT SUPPLY' : weight;
    document.getElementById('modalDamageSupplier').textContent = supplier;

    const qrBox = document.getElementById('modalDamageQrBox');
    qrBox.innerHTML = '';
    if (typeof QRCode !== 'undefined') {
        new QRCode(qrBox, {
            text: qrCode,
            width: 154,
            height: 154,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.L
        });
        setTimeout(function() {
            qrBox.removeAttribute('title');
            qrBox.querySelectorAll('img, canvas').forEach(function(el) { el.removeAttribute('title'); });
        }, 40);
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById('damageQrModal')).show();
}

function confirmDeleteDamage(actionUrl, damageNumber) {
    const modalEl = document.getElementById('modalConfirmDeleteDamage');
    const formEl = document.getElementById('deleteDamageForm');
    const numEl = document.getElementById('deleteDamageNumber');
    if (formEl) formEl.action = actionUrl;
    if (numEl) numEl.textContent = '#' + damageNumber;
    if (modalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

// Strict numeric-only typing validation for numeric fields (Designs, RQ, Weight, Price, etc.)
(function() {
    function isDamageNumericInput(input) {
        if (!input) return false;
        return input.matches(
            '#inputReplacementDesignCount, #inputReplacementQuantity, #inputReplacementWeight, #inputReplacementPrice, ' +
            '#inputReplacementTaxValue, #inputReplacementCgstValue, ' +
            '#inputRefundAmount, #inputDamagedWeight, #editDamagedWeight, #inputEstimatedLoss, #editEstimatedLoss'
        ) || (input.type === 'number');
    }

    function isDamageIntegerOnly(input) {
        return input.id === 'inputReplacementDesignCount' || input.id === 'inputReplacementQuantity' || input.dataset.integer === 'true';
    }

    document.addEventListener('keydown', function(e) {
        const input = e.target;
        if (!isDamageNumericInput(input)) return;

        // Allow navigation / editing controls
        if (
            e.ctrlKey || e.metaKey || e.altKey ||
            ['Backspace', 'Delete', 'Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key)
        ) {
            return;
        }

        // Strictly block scientific notation 'e', 'E' and sign keys '+', '-'
        if (['e', 'E', '+', '-'].includes(e.key)) {
            e.preventDefault();
            return;
        }

        if (isDamageIntegerOnly(input)) {
            // Integer: Only digits 0-9 allowed (NO decimal point)
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        } else {
            // Decimal: Only digits 0-9 and single decimal point allowed
            if (e.key === '.') {
                if (input.value && input.value.includes('.')) {
                    e.preventDefault();
                }
            } else if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        }
    });

    document.addEventListener('beforeinput', function(e) {
        const input = e.target;
        if (!isDamageNumericInput(input)) return;
        if (!e.data) return;

        if (['e', 'E', '+', '-'].some(ch => e.data.includes(ch))) {
            e.preventDefault();
            return;
        }

        if (isDamageIntegerOnly(input)) {
            if (/[^0-9]/.test(e.data)) {
                e.preventDefault();
            }
        } else {
            if (/[^0-9.]/.test(e.data)) {
                e.preventDefault();
            } else if (e.data.includes('.') && input.value && input.value.includes('.')) {
                e.preventDefault();
            }
        }
    });

    document.addEventListener('paste', function(e) {
        const input = e.target;
        if (!isDamageNumericInput(input)) return;
        const pasteData = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        const isInt = isDamageIntegerOnly(input);
        const regex = isInt ? /^[0-9]+$/ : /^[0-9]+(\.[0-9]*)?$/;
        if (!regex.test(pasteData.trim())) {
            e.preventDefault();
            const clean = isInt ? pasteData.replace(/\D/g, '') : pasteData.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');
            if (clean) {
                input.value = clean;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    });
})();
</script>

<!-- Modal: Modern Confirmation Popup for Deleting Damage Records -->
<div class="modal fade" id="modalConfirmDeleteDamage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-body p-4 text-center">
                <div class="mb-3 d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 68px; height: 68px;">
                    <i class="bi bi-trash3-fill fs-2"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2">Delete Damage Record</h5>
                <p class="text-secondary small mb-3">
                    Are you sure you want to delete Damage Record <strong class="text-dark" id="deleteDamageNumber"></strong>?
                </p>
                <div class="alert alert-info border-0 bg-info-subtle text-start p-3 rounded-3 small mb-4">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-arrow-counterclockwise text-primary fs-5 flex-shrink-0 mt-n1"></i>
                        <div>
                            <strong class="text-primary">Inventory Roll Restoration:</strong>
                            <div class="text-secondary mt-1">
                                Deleting this record will automatically restore the damaged roll quantity and weight back to the active fabric inventory stock.
                            </div>
                        </div>
                    </div>
                </div>
                <form method="POST" id="deleteDamageForm" action="">
                    <?= CSRF::field() ?>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-light px-4 fw-semibold border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger px-4 fw-semibold shadow-sm d-flex align-items-center gap-1">
                            <i class="bi bi-trash me-1"></i> Delete &amp; Restore
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Damage Outwards History Card -->
<?php if (!empty($damageOutwards)): ?>
<div class="card shadow-sm border mb-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h5 class="card-title mb-0 fw-bold"><i class="bi bi-truck me-2 text-primary"></i>Damage Outwards to Other Concerns (<?= count($damageOutwards) ?>)</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Outward #</th>
                    <th>Date</th>
                    <th>Destination Concern</th>
                    <th>Damage Items</th>
                    <th class="text-center">Count</th>
                    <th>Vehicle / Driver</th>
                    <th>Image</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($damageOutwards as $do): ?>
                    <tr>
                        <td class="fw-bold font-monospace text-primary"><?= e($do['outward_number']) ?></td>
                        <td><?= e(date('d M Y', strtotime($do['outward_date']))) ?></td>
                        <td><span class="badge bg-info-subtle text-info-emphasis border"><?= e($do['destination_concern_name'] ?? 'Concern') ?></span></td>
                        <td class="font-monospace text-muted"><?= e($do['damage_numbers_csv'] ?? '') ?></td>
                        <td class="text-center fw-bold"><?= (int)$do['total_items'] ?></td>
                        <td><?= e(trim(($do['vehicle_number'] ?? '') . ' ' . ($do['driver_name'] ?? '')) ?: '—') ?></td>
                        <td>
                            <?php if (!empty($do['photo_url'])): ?>
                                <a href="<?= e($do['photo_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11px;">
                                    <i class="bi bi-image me-1"></i>View
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($do['notes'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (hasPermission('damages', 'create')): ?>
<!-- Modal: Damage Outward (Scan Damage-Module Items Only -> Other Concern) -->
<div class="modal fade" id="damageOutwardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-3 px-4">
                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-truck me-2"></i>Damage Outward to Other Concern</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('allmodules/damages/outward/store') ?>" id="damageOutwardForm" enctype="multipart/form-data">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Destination Concern <span class="text-danger">*</span></label>
                            <select name="destination_concern_id" class="form-select fw-semibold" required>
                                <option value="">-- Select Target Concern --</option>
                                <?php foreach ($targetConcerns ?? [] as $tc): ?>
                                    <option value="<?= (int)$tc['id'] ?>"><?= e($tc['name']) ?><?= !empty($tc['code']) ? ' (' . e($tc['code']) . ')' : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Vehicle / Carrier <small class="text-muted fw-normal">(Optional)</small></label>
                            <input type="text" name="vehicle_number" class="form-control" placeholder="e.g. TN39...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Driver</label>
                            <input type="text" name="driver_name" class="form-control" placeholder="Driver name">
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <label class="form-label fw-bold text-dark mb-1" for="damageOutwardScanInput">
                            <i class="bi bi-qr-code-scan text-danger me-1"></i>Scan Damaged Product / QR / Damage #
                        </label>
                        <div class="input-group">
                            <input type="text" id="damageOutwardScanInput" class="form-control font-monospace fw-bold" placeholder="Scan QR code or Damage # (only Damage-logged items allowed)..." autocomplete="off">
                            <button type="button" class="btn btn-dark fw-semibold" onclick="scanDamageForOutward()">Scan / Add</button>
                        </div>
                        <div id="damageOutwardScanMsg" class="small mt-2 text-muted">Only items already logged in the Damage module can be scanned here.</div>
                    </div>

                    <div class="table-responsive border rounded-3 mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Damage #</th>
                                    <th>QR / Roll</th>
                                    <th>Product</th>
                                    <th>Reason</th>
                                    <th class="text-end">Qty / Wt</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="damageOutwardItemsBody">
                                <tr id="damageOutwardEmptyRow"><td colspan="6" class="text-center text-muted py-4">No damaged items scanned yet.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="damageOutwardImage">
                                Outward Photo / Image Proof <span class="text-danger">*</span>
                            </label>
                            <input type="file" name="outward_image" id="damageOutwardImage" class="form-control" accept="image/*" required onchange="previewDamageOutwardImage(this)">
                            <div id="damageOutwardImagePreviewWrap" class="mt-2 d-none">
                                <img id="damageOutwardImagePreview" src="" alt="Damage Outward Preview" class="rounded border bg-white p-1" style="max-height: 110px; max-width: 100%; object-fit: contain;">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Outward remarks..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark fw-semibold px-4"><i class="bi bi-truck me-1"></i>Create Damage Outward</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function previewDamageOutwardImage(input) {
    const wrap = document.getElementById('damageOutwardImagePreviewWrap');
    const img = document.getElementById('damageOutwardImagePreview');
    if (!wrap || !img) return;
    const file = input?.files && input.files[0];
    if (!file || !file.type.startsWith('image/')) {
        img.removeAttribute('src');
        wrap.classList.add('d-none');
        return;
    }
    img.src = URL.createObjectURL(file);
    wrap.classList.remove('d-none');
}
const damageOutwardMap = new Map();

function scanDamageForOutward() {
    const input = document.getElementById('damageOutwardScanInput');
    const msgEl = document.getElementById('damageOutwardScanMsg');
    const q = (input?.value || '').trim();
    if (!q) return;

    if (msgEl) msgEl.innerHTML = '<span class="text-muted">Checking Damage records...</span>';
    fetch(`<?= url('api/allmodules/damages/outward-scan') ?>?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(res => {
            if (!res || !res.success || !res.data) {
                if (msgEl) msgEl.innerHTML = `<span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>${res?.message || 'Item not found in Damage module.'}</span>`;
                return;
            }
            const d = res.data;
            if (damageOutwardMap.has(d.roll_damage_id)) {
                if (msgEl) msgEl.innerHTML = `<span class="text-warning-emphasis fw-semibold">Damage ${d.damage_number} is already added to this outward.</span>`;
                input.value = '';
                return;
            }
            damageOutwardMap.set(d.roll_damage_id, d);
            renderDamageOutwardRows();
            input.value = '';
            input.focus();
            if (msgEl) msgEl.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Added ${d.damage_number} (${d.product_name}).</span>`;
        })
        .catch(() => {
            if (msgEl) msgEl.innerHTML = '<span class="text-danger">Error checking Damage records.</span>';
        });
}

function removeDamageOutwardItem(id) {
    damageOutwardMap.delete(id);
    renderDamageOutwardRows();
}

function renderDamageOutwardRows() {
    const tbody = document.getElementById('damageOutwardItemsBody');
    if (!tbody) return;
    if (!damageOutwardMap.size) {
        tbody.innerHTML = '<tr id="damageOutwardEmptyRow"><td colspan="6" class="text-center text-muted py-4">No damaged items scanned yet.</td></tr>';
        return;
    }
    let html = '';
    damageOutwardMap.forEach((d, id) => {
        const qtyWt = d.damaged_quantity > 0 ? `${d.damaged_quantity} pcs` : `${Number(d.damaged_weight || 0).toFixed(2)} kg`;
        html += `<tr>
            <td class="fw-bold font-monospace">${d.damage_number}<input type="hidden" name="damage_ids[]" value="${id}"></td>
            <td class="font-monospace small">${d.qr_code || ''}</td>
            <td>${d.product_name || ''}</td>
            <td class="small text-muted">${d.damage_reason || ''}</td>
            <td class="text-end font-monospace">${qtyWt}</td>
            <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeDamageOutwardItem(${id})"><i class="bi bi-x"></i></button></td>
        </tr>`;
    });
    tbody.innerHTML = html;
}

document.getElementById('damageOutwardScanInput')?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
        e.preventDefault();
        scanDamageForOutward();
    }
});

document.getElementById('damageOutwardForm')?.addEventListener('submit', (e) => {
    if (!damageOutwardMap.size) {
        e.preventDefault();
        alert('Please scan at least one damaged product from the Damage module.');
        return;
    }
    const imgInput = document.getElementById('damageOutwardImage');
    if (!imgInput || !imgInput.files || imgInput.files.length === 0) {
        e.preventDefault();
        alert('Please upload an Outward Photo / Image Proof before submitting.');
        imgInput?.focus();
    }
});
</script>
<?php endif; ?>