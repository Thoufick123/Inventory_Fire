<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-truck me-2 text-primary"></i>Production Outward &amp; Dispatch</h2>
    </div>
    <?php if (hasPermission('outward', 'create')): ?>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-primary shadow-sm fw-semibold" onclick="openDispatchModal(null, 'direct')">
                <i class="bi bi-plus-circle me-1"></i> Create Outward
            </button>
            <?php if (!empty($pendingOutwardBills)): ?>
                <button type="button" class="btn btn-outline-primary shadow-sm fw-semibold" onclick="openDispatchModal(null, 'bill')">
                    <i class="bi bi-receipt-cutoff me-1"></i> Outward Company Bill (<?= count($pendingOutwardBills) ?>)
                </button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Pending Company Bills Ready for Outward Dispatch -->
<?php if (!empty($pendingOutwardBills) && hasPermission('outward', 'create')): ?>
    <div class="card border-primary shadow-sm mb-4">
        <div class="card-header bg-primary bg-opacity-10 border-primary py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-receipt-cutoff text-primary fs-5"></i>
                <div>
                    <h6 class="mb-0 fw-bold text-dark">Company Bills Ready for Outward</h6>
                    <small class="text-muted">B2B Company bills moved from POS Billing awaiting vehicle details &amp; outward dispatch:</small>
                </div>
            </div>
            <span class="badge bg-primary rounded-pill px-3 py-2 fs-7 fw-semibold">
                <i class="bi bi-clock-history me-1"></i><?= count($pendingOutwardBills) ?> Bill(s) Ready
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th>Bill #</th>
                            <th>Company</th>
                            <th>Products</th>
                            <th>Total Pieces</th>
                            <th class="text-end">Bill Amount</th>
                            <th>Concern</th>
                            <th class="text-end" style="min-width: 180px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingOutwardBills as $idx => $pb): ?>
                            <tr>
                                <td class="text-muted fw-bold"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="fw-bold text-primary font-monospace fs-7">
                                        <i class="bi bi-receipt me-1"></i><?= e($pb['bill_number']) ?>
                                    </div>
                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= formatDate($pb['bill_date']) ?></small>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($pb['company_name'] ?: 'Company') ?></div>
                                    <?php if (!empty($pb['company_phone'])): ?>
                                        <small class="text-muted"><?= e($pb['company_phone']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small text-dark fw-semibold"><?= e($pb['product_summary'] ?: 'Scanned Products') ?></div>
                                    <small class="text-muted"><?= (int)$pb['line_count'] ?> line(s)</small>
                                </td>
                                <td>
                                    <div class="fw-bold text-success fs-6">
                                        <i class="bi bi-check-circle me-1"></i><?= formatCleanNumber((int)$pb['total_qty']) ?> pcs
                                    </div>
                                </td>
                                <td class="text-end fw-semibold"><?= formatCurrency((float)($pb['total_amount'] ?? 0)) ?></td>
                                <td><?= renderConcernBadge($pb) ?></td>
                                <td class="text-end">
                                    <button type="button" 
                                            class="btn btn-sm btn-primary fw-semibold shadow-xs" 
                                            onclick='openDispatchModal(<?= json_encode($pb, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        <i class="bi bi-truck me-1"></i> Fill Vehicle &amp; Dispatch &rarr;
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
$cuttingOutwards = $cuttingOutwards ?? [];
$damageOutwards  = $damageOutwards ?? [];
?>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <ul class="nav nav-pills gap-2" id="outwardModuleTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" id="tab-b2b-outwards-btn" data-bs-toggle="pill" data-bs-target="#tab-b2b-outwards" type="button" role="tab">
                    <i class="bi bi-truck me-1"></i>B2B Dispatch Outwards
                    <span class="badge bg-white text-primary ms-1"><?= count($outwards) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="tab-cutting-outwards-btn" data-bs-toggle="pill" data-bs-target="#tab-cutting-outwards" type="button" role="tab">
                    <i class="bi bi-scissors me-1"></i>Cutting Outwards
                    <span class="badge bg-primary-subtle text-primary ms-1"><?= count($cuttingOutwards) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="tab-damage-outwards-btn" data-bs-toggle="pill" data-bs-target="#tab-damage-outwards" type="button" role="tab">
                    <i class="bi bi-exclamation-octagon me-1"></i>Damage Outwards
                    <span class="badge bg-danger-subtle text-danger ms-1"><?= count($damageOutwards) ?></span>
                </button>
            </li>
        </ul>
        <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" onclick="openIoImageAuditModal('outward')">
            <i class="bi bi-shield-check me-1"></i>Image Audit &amp; Analysis
        </button>
    </div>
</div>

<div class="tab-content" id="outwardModuleTabContent">
<div class="tab-pane fade show active" id="tab-b2b-outwards" role="tabpanel">
<!-- Outward History Table -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="card-title mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Outward & Dispatch History</h5>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2"><?= count($outwards) ?> Records</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 250px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="outwardSearchInput" class="form-control border-start-0 ps-0" placeholder="Search dispatches...">
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="outwardTable">
                <thead class="table-light">
                    <tr>
                        <th>Outward #</th>
                        <th>Bill # / Company</th>
                        <th>Product</th>
                        <th>Destination Warehouse</th>
                        <th>Total Pieces</th>
                        <th>Vehicle Number</th>
                        <th>Dispatched At</th>
                        <th>Status</th>
                        <th>Concern</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody id="outwardTableBody">
                    <?php if (empty($outwards)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i> No outward dispatches recorded yet.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($outwards as $o): ?>
                            <?php
                                $searchData = strtolower(
                                    ($o['outward_number'] ?? '') . ' ' . 
                                    ($o['batch_number'] ?? '') . ' ' . 
                                    ($o['product_name'] ?? '') . ' ' . 
                                    ($o['warehouse_name'] ?? '') . ' ' . 
                                    ($o['vehicle_number'] ?? '') . ' ' . 
                                    ($o['dispatched_staff_name'] ?? ($o['created_by_name'] ?? '')) . ' ' . 
                                    ($o['total_qty'] ?? '') . ' ' . 
                                    ($o['box_count'] ?? '') . ' ' . 
                                    ($o['concern_name'] ?? '') . ' ' . 
                                    ($o['concern_code'] ?? '') . ' ' . 
                                    'dispatched'
                                );
                            ?>
                            <tr class="outward-row" data-search-text="<?= e($searchData) ?>">
                                <td>
                                    <div class="fw-bold text-primary font-monospace"><?= e($o['outward_number']) ?></div>
                                    <small class="text-muted">Dispatched by <?= e($o['dispatched_staff_name'] ?? ($o['created_by_name'] ?? 'Staff')) ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($o['bill_number'])): ?>
                                        <div class="fw-bold text-dark font-monospace"><?= e($o['bill_number']) ?></div>
                                        <?php if (!empty($o['company_name'])): ?>
                                            <small class="text-muted"><?= e($o['company_name']) ?></small>
                                        <?php endif; ?>
                                    <?php elseif (!empty($o['is_direct_outward']) || str_starts_with((string)($o['notes'] ?? ''), 'Direct product outward')): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Direct Outward</span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($o['product_name'] ?: 'Finished Product') ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($o['warehouse_name']) ?></span></td>
                                <td class="text-success fw-bold"><?= formatCleanNumber($o['total_quantity'] ?: $o['total_qty']) ?> pcs (<?= (int)($o['total_boxes'] ?: $o['box_count']) ?> <?= ($o['total_boxes'] ?: $o['box_count']) == 1 ? 'box' : 'boxes' ?>)</td>
                                <td><span class="badge bg-dark font-monospace"><?= e($o['vehicle_number'] ?: 'Direct Handover') ?></span></td>
                                <td><?= formatDateTime($o['dispatch_date']) ?></td>
                                <td><span class="badge bg-success px-2 py-1"><i class="bi bi-check-all me-1"></i>DISPATCHED</span></td>
                                <td><?= renderConcernBadge($o) ?></td>
                                <td class="text-end">
                                    <div class="action-btns-group justify-content-end d-flex gap-1">
                                        <button type="button" class="btn btn-outline-info btn-action-icon" onclick="viewOutwardDispatchDetails(<?= $o['id'] ?>)" title="View Outward & Product Breakdown">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-success btn-action-icon" onclick='openIoImageModal("outward", "b2b_dispatch", <?= (int)$o["id"] ?>, <?= json_encode($o["outward_number"] ?? ("OUT #" . $o["id"])) ?>)' title="Images &amp; Audit">
                                            <i class="bi bi-image"></i>
                                        </button>
                                        <?php if (hasPermission('outward', 'edit')): ?>
                                            <button type="button" class="btn btn-outline-primary btn-action-icon" onclick='openEditOutwardModal(<?= json_encode($o, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Edit Outward & Dispatch">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (hasPermission('outward', 'delete')): ?>
                                            <form method="POST" action="<?= url('production/outward/delete/' . $o['id']) ?>" class="d-inline" onsubmit="return confirm('Delete Outward & Dispatch <?= e($o['outward_number']) ?>? Associated batch(es) will be returned to Approved status.');">
                                                <?= CSRF::field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-action-icon" title="Delete Outward & Dispatch">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Pagination Controls Footer -->
    <div class="card-footer bg-white py-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-3" id="outwardPaginationFooter">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <span class="small text-muted fw-medium" id="outwardPageInfo">
                Showing 1 to 10 of <?= count($outwards) ?> records
            </span>
            <div class="d-flex align-items-center gap-2">
                <label class="small text-muted mb-0 fw-medium">Show:</label>
                <select id="outwardPageSizeSelect" class="form-select form-select-sm" style="width: auto;">
                    <option value="10" selected>10 per page</option>
                    <option value="25">25 per page</option>
                    <option value="50">50 per page</option>
                    <option value="100">100 per page</option>
                    <option value="all">All</option>
                </select>
            </div>
        </div>
        <nav aria-label="Outward Pagination">
            <ul class="pagination pagination-modern mb-0" id="outwardPaginationList">
            </ul>
        </nav>
    </div>
</div>
</div><!-- /#tab-b2b-outwards -->

<!-- TAB 2: CUTTING OUTWARDS -->
<div class="tab-pane fade" id="tab-cutting-outwards" role="tabpanel">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="card-title mb-0 fw-bold"><i class="bi bi-scissors me-2 text-primary"></i>Cutting Outwards</h5>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-2"><?= count($cuttingOutwards) ?> Records</span>
            </div>
            <div class="input-group input-group-sm" style="width: 260px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="cuttingOutwardSearch" class="form-control border-start-0 ps-0" placeholder="Search outward #, batch, concern..." oninput="filterCdOutwardTable('cuttingOutwardSearch', 'cuttingOutwardTbody')">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-secondary">
                            <th>Outward #</th>
                            <th>Date</th>
                            <th>To Concern</th>
                            <th>Cutting Batches</th>
                            <th class="text-center">Batches / Qty</th>
                            <th>Vehicle / Driver</th>
                            <th>Inward Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody id="cuttingOutwardTbody">
                        <?php if (empty($cuttingOutwards)): ?>
                            <tr><td colspan="8" class="text-center py-5 text-muted">No cutting outwards recorded yet.</td></tr>
                        <?php else: foreach ($cuttingOutwards as $co):
                            $isRec = strtoupper((string)($co['inward_status'] ?? 'PENDING')) === 'RECEIVED';
                        ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-primary font-monospace"><?= e($co['outward_number']) ?></div>
                                    <?php if (!empty($co['notes'])): ?>
                                        <small class="text-muted"><?= e($co['notes']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-nowrap"><?= !empty($co['outward_date']) ? e(date('d M Y', strtotime($co['outward_date']))) : '—' ?></td>
                                <td>
                                    <span class="badge bg-info-subtle text-info-emphasis border">
                                        <?= e($co['destination_concern_name'] ?? 'Concern') ?><?= !empty($co['destination_concern_code']) ? ' (' . e($co['destination_concern_code']) . ')' : '' ?>
                                    </span>
                                </td>
                                <td><span class="small text-dark fw-medium"><?= e($co['items_summary'] ?? '—') ?></span></td>
                                <td class="text-center small fw-semibold"><?= (int)($co['total_batches'] ?? 0) ?> / <?= formatCleanNumber((int)($co['total_cut_qty'] ?? 0)) ?> pcs</td>
                                <td class="small"><?= e(trim(($co['vehicle_number'] ?? '') . ' ' . ($co['driver_name'] ?? '')) ?: '—') ?></td>
                                <td>
                                    <?php if ($isRec): ?>
                                        <span class="badge bg-success">RECEIVED</span>
                                        <?php if (!empty($co['inwarded_at'])): ?>
                                            <div class="text-muted" style="font-size: 0.72rem;"><?= e(date('d M Y H:i', strtotime($co['inwarded_at']))) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">PENDING</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-nowrap">
                                        <?php if (hasPermission('outward', 'view')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-info" title="View Details"
                                                    data-type="Cutting Outward"
                                                    data-number="<?= e($co['outward_number']) ?>"
                                                    data-date="<?= !empty($co['outward_date']) ? e(date('d M Y', strtotime($co['outward_date']))) : '—' ?>"
                                                    data-to="<?= e(($co['destination_concern_name'] ?? 'Concern') . (!empty($co['destination_concern_code']) ? ' (' . $co['destination_concern_code'] . ')' : '')) ?>"
                                                    data-items="<?= e($co['items_summary'] ?? '—') ?>"
                                                    data-count="<?= (int)($co['total_batches'] ?? 0) ?> batch(es) / <?= formatCleanNumber((int)($co['total_cut_qty'] ?? 0)) ?> pcs"
                                                    data-vehicle="<?= e($co['vehicle_number'] ?? '') ?>"
                                                    data-driver="<?= e($co['driver_name'] ?? '') ?>"
                                                    data-notes="<?= e($co['notes'] ?? '') ?>"
                                                    data-status="<?= $isRec ? 'RECEIVED' : 'PENDING' ?>"
                                                    data-received-at="<?= !empty($co['inwarded_at']) ? e(date('d M Y H:i', strtotime($co['inwarded_at']))) : '—' ?>"
                                                    onclick="openCdOutwardViewModal(this)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (hasPermission('outward', 'edit')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-success" title="Images &amp; Audit"
                                                    onclick='openIoImageModal("outward", "damage", <?= (int)$do["id"] ?>, <?= json_encode($do["outward_number"] ?? ("DMG #" . $do["id"])) ?>)'>
                                                <i class="bi bi-image"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit Outward"
                                                    data-action="<?= url('allmodules/outward/cutting/update/' . $co['id']) ?>"
                                                    data-title="Edit Cutting Outward — <?= e($co['outward_number']) ?>"
                                                    data-raw-date="<?= e($co['outward_date'] ?? '') ?>"
                                                    data-vehicle="<?= e($co['vehicle_number'] ?? '') ?>"
                                                    data-driver="<?= e($co['driver_name'] ?? '') ?>"
                                                    data-notes="<?= e($co['notes'] ?? '') ?>"
                                                    onclick="openCdOutwardEditModal(this)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (hasPermission('outward', 'delete')): ?>
                                            <form method="POST" action="<?= url('allmodules/outward/cutting/delete/' . $co['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Delete Cutting Outward <?= e($co['outward_number']) ?>? Linked cutting batches will be restored.');">
                                                <?= CSRF::field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Outward">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- TAB 3: DAMAGE OUTWARDS -->
<div class="tab-pane fade" id="tab-damage-outwards" role="tabpanel">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="card-title mb-0 fw-bold"><i class="bi bi-exclamation-octagon me-2 text-danger"></i>Damage Outwards</h5>
                <span class="badge bg-danger-subtle text-danger border rounded-pill px-3 py-2"><?= count($damageOutwards) ?> Records</span>
            </div>
            <div class="input-group input-group-sm" style="width: 260px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="damageOutwardSearch" class="form-control border-start-0 ps-0" placeholder="Search outward #, damage #, concern..." oninput="filterCdOutwardTable('damageOutwardSearch', 'damageOutwardTbody')">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-secondary">
                            <th>Outward #</th>
                            <th>Date</th>
                            <th>To Concern</th>
                            <th>Damaged Items</th>
                            <th class="text-center">Count</th>
                            <th>Vehicle / Driver</th>
                            <th>Inward Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody id="damageOutwardTbody">
                        <?php if (empty($damageOutwards)): ?>
                            <tr><td colspan="8" class="text-center py-5 text-muted">No damage outwards recorded yet.</td></tr>
                        <?php else: foreach ($damageOutwards as $do):
                            $isRec = strtoupper((string)($do['inward_status'] ?? 'PENDING')) === 'RECEIVED';
                        ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-primary font-monospace"><?= e($do['outward_number']) ?></div>
                                    <?php if (!empty($do['notes'])): ?>
                                        <small class="text-muted"><?= e($do['notes']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-nowrap"><?= !empty($do['outward_date']) ? e(date('d M Y', strtotime($do['outward_date']))) : '—' ?></td>
                                <td>
                                    <span class="badge bg-info-subtle text-info-emphasis border">
                                        <?= e($do['destination_concern_name'] ?? 'Concern') ?><?= !empty($do['destination_concern_code']) ? ' (' . e($do['destination_concern_code']) . ')' : '' ?>
                                    </span>
                                </td>
                                <td><span class="small text-dark fw-medium"><?= e($do['items_summary'] ?? '—') ?></span></td>
                                <td class="text-center fw-bold"><?= (int)($do['total_items'] ?? 0) ?></td>
                                <td class="small"><?= e(trim(($do['vehicle_number'] ?? '') . ' ' . ($do['driver_name'] ?? '')) ?: '—') ?></td>
                                <td>
                                    <?php if ($isRec): ?>
                                        <span class="badge bg-success">RECEIVED</span>
                                        <?php if (!empty($do['inwarded_at'])): ?>
                                            <div class="text-muted" style="font-size: 0.72rem;"><?= e(date('d M Y H:i', strtotime($do['inwarded_at']))) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">PENDING</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-nowrap">
                                        <?php if (hasPermission('outward', 'view')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-info" title="View Details"
                                                    data-type="Damage Outward"
                                                    data-number="<?= e($do['outward_number']) ?>"
                                                    data-date="<?= !empty($do['outward_date']) ? e(date('d M Y', strtotime($do['outward_date']))) : '—' ?>"
                                                    data-to="<?= e(($do['destination_concern_name'] ?? 'Concern') . (!empty($do['destination_concern_code']) ? ' (' . $do['destination_concern_code'] . ')' : '')) ?>"
                                                    data-items="<?= e($do['items_summary'] ?? '—') ?>"
                                                    data-count="<?= (int)($do['total_items'] ?? 0) ?> item(s)"
                                                    data-vehicle="<?= e($do['vehicle_number'] ?? '') ?>"
                                                    data-driver="<?= e($do['driver_name'] ?? '') ?>"
                                                    data-notes="<?= e($do['notes'] ?? '') ?>"
                                                    data-status="<?= $isRec ? 'RECEIVED' : 'PENDING' ?>"
                                                    data-received-at="<?= !empty($do['inwarded_at']) ? e(date('d M Y H:i', strtotime($do['inwarded_at']))) : '—' ?>"
                                                    onclick="openCdOutwardViewModal(this)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (hasPermission('outward', 'edit')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-success" title="Images &amp; Audit"
                                                    onclick='openIoImageModal("outward", "damage", <?= (int)$do["id"] ?>, <?= json_encode($do["outward_number"] ?? ("DMG #" . $do["id"])) ?>)'>
                                                <i class="bi bi-image"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit Outward"
                                                    data-action="<?= url('allmodules/outward/damage/update/' . $do['id']) ?>"
                                                    data-title="Edit Damage Outward — <?= e($do['outward_number']) ?>"
                                                    data-raw-date="<?= e($do['outward_date'] ?? '') ?>"
                                                    data-vehicle="<?= e($do['vehicle_number'] ?? '') ?>"
                                                    data-driver="<?= e($do['driver_name'] ?? '') ?>"
                                                    data-notes="<?= e($do['notes'] ?? '') ?>"
                                                    onclick="openCdOutwardEditModal(this)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (hasPermission('outward', 'delete')): ?>
                                            <form method="POST" action="<?= url('allmodules/outward/damage/delete/' . $do['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Delete Damage Outward <?= e($do['outward_number']) ?>? Linked damage records will be restored.');">
                                                <?= CSRF::field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Outward">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div><!-- /.tab-content -->

<!-- Modal: View Cutting / Damage Outward -->
<div class="modal fade" id="cdOutwardViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold mb-0" id="cdViewTitle">Outward Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 small">
                    <div class="col-6"><div class="text-muted">Date</div><div class="fw-semibold" id="cdViewDate">—</div></div>
                    <div class="col-6"><div class="text-muted">To Concern</div><div class="fw-semibold" id="cdViewTo">—</div></div>
                    <div class="col-6"><div class="text-muted">Inward Status</div><div class="fw-semibold" id="cdViewStatus">—</div></div>
                    <div class="col-6"><div class="text-muted">Received At</div><div class="fw-semibold" id="cdViewReceivedAt">—</div></div>
                    <div class="col-6"><div class="text-muted">Count</div><div class="fw-semibold" id="cdViewCount">—</div></div>
                    <div class="col-6"><div class="text-muted">Vehicle / Driver</div><div class="fw-semibold" id="cdViewVehicle">—</div></div>
                    <div class="col-12"><div class="text-muted">Items / Batches</div><div class="fw-semibold" id="cdViewItems">—</div></div>
                    <div class="col-12"><div class="text-muted">Notes</div><div class="text-dark" id="cdViewNotes">—</div></div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Edit Cutting / Damage Outward -->
<div class="modal fade" id="cdOutwardEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="cdOutwardEditForm" class="modal-content border-0 shadow">
            <?= CSRF::field() ?>
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold mb-0" id="cdEditTitle">Edit Outward</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Outward Date</label>
                    <input type="date" name="outward_date" id="cdEditDate" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Vehicle Number</label>
                    <input type="text" name="vehicle_number" id="cdEditVehicle" class="form-control form-control-sm" placeholder="e.g. TN39CP0115">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Driver Name</label>
                    <input type="text" name="driver_name" id="cdEditDriver" class="form-control form-control-sm" placeholder="Driver name">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Notes</label>
                    <textarea name="notes" id="cdEditNotes" class="form-control form-control-sm" rows="3" placeholder="Remarks..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i>Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function filterCdOutwardTable(inputId, tbodyId) {
    const q = (document.getElementById(inputId)?.value || '').trim().toLowerCase();
    const tbody = document.getElementById(tbodyId);
    if (!tbody) return;
    tbody.querySelectorAll('tr').forEach(tr => {
        if (tr.querySelector('td[colspan]')) return;
        tr.style.display = (!q || (tr.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
    });
}
function openCdOutwardViewModal(btn) {
    if (!btn) return;
    document.getElementById('cdViewTitle').textContent = (btn.dataset.type || 'Outward') + ' — ' + (btn.dataset.number || '');
    document.getElementById('cdViewDate').textContent = btn.dataset.date || '—';
    document.getElementById('cdViewTo').textContent = btn.dataset.to || '—';
    document.getElementById('cdViewStatus').textContent = btn.dataset.status || 'PENDING';
    document.getElementById('cdViewReceivedAt').textContent = btn.dataset.receivedAt || '—';
    document.getElementById('cdViewCount').textContent = btn.dataset.count || '—';
    document.getElementById('cdViewVehicle').textContent = [btn.dataset.vehicle, btn.dataset.driver].filter(Boolean).join(' / ') || '—';
    document.getElementById('cdViewItems').textContent = btn.dataset.items || '—';
    document.getElementById('cdViewNotes').textContent = btn.dataset.notes || '—';
    const el = document.getElementById('cdOutwardViewModal');
    if (el && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(el).show();
}
function openCdOutwardEditModal(btn) {
    if (!btn) return;
    const f = document.getElementById('cdOutwardEditForm');
    if (f) f.action = btn.dataset.action || '';
    document.getElementById('cdEditTitle').textContent = btn.dataset.title || 'Edit Outward';
    document.getElementById('cdEditDate').value = btn.dataset.rawDate || '';
    document.getElementById('cdEditVehicle').value = btn.dataset.vehicle || '';
    document.getElementById('cdEditDriver').value = btn.dataset.driver || '';
    document.getElementById('cdEditNotes').value = btn.dataset.notes || '';
    const el = document.getElementById('cdOutwardEditModal');
    if (el && typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(el).show();
}
</script>

<!-- Modal: View Outward & Dispatch Breakdown -->
<div class="modal fade" id="viewOutwardDispatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-truck me-2 text-primary"></i>Outward & Dispatch Breakdown
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center py-4 text-muted" id="vodLoadingSpinner">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>Loading outward dispatch breakdown...</div>
                </div>
                <div id="vodContent" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3 bg-light border mb-4 flex-wrap gap-2">
                        <div>
                            <span class="text-uppercase small text-muted fw-bold d-block">Outward Document #</span>
                            <span class="fs-5 fw-bold text-primary font-monospace" id="vodOutwardNumber">—</span>
                        </div>
                        <div>
                            <span class="badge bg-success px-3 py-2 fs-7" id="vodStatusBadge">DISPATCHED</span>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="small fw-bold text-muted text-uppercase mb-2"><i class="bi bi-box-seam me-1 text-primary"></i> Batch &amp; Product</div>
                                <div class="mb-1"><strong>Batch #:</strong> <span class="font-monospace text-dark fw-bold" id="vodBatchNumber">—</span></div>
                                <div class="mb-1"><strong>Product:</strong> <span class="text-dark fw-bold" id="vodProductName">—</span></div>
                                <div class="mb-1"><strong>Program:</strong> <span class="text-primary fw-bold" id="vodProgramNumber">—</span></div>
                                <div><strong>Destination:</strong> <span class="badge bg-primary-subtle text-primary border" id="vodWarehouseName">—</span></div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="small fw-bold text-muted text-uppercase mb-2"><i class="bi bi-truck me-1 text-primary"></i> Transport &amp; Vehicle</div>
                                <div class="mb-1"><strong>Vehicle / Courier #:</strong> <span class="badge bg-dark font-monospace" id="vodVehicleNumber">—</span></div>
                                <div class="mb-1"><strong>Dispatch Date:</strong> <span class="text-dark" id="vodDispatchDate">—</span></div>
                                <div class="mb-1"><strong>Dispatched By:</strong> <span class="text-dark" id="vodDispatchedBy">—</span></div>
                                <div><strong>Total Dispatched:</strong> <span class="text-success fw-bold" id="vodTotalQty">—</span></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4" id="vodNotesContainer" style="display: none;">
                        <div class="small fw-bold text-muted mb-1">Dispatch Notes / Gate Pass:</div>
                        <div class="p-2 bg-white border rounded small text-dark" id="vodNotes"></div>
                    </div>

                    <div>
                        <h6 class="fw-bold mb-2"><i class="bi bi-layers-fill text-primary me-1"></i> Dispatched Variant Items Breakdown</h6>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>SKU / Variant</th>
                                        <th>Size</th>
                                        <th>Color</th>
                                        <th class="text-end">Quantity (pcs)</th>
                                        <th>Outward Piece QR Codes</th>
                                    </tr>
                                </thead>
                                <tbody id="vodItemsTableBody">
                                    <!-- Populated via Ajax -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Outward & Dispatch (Direct Product Outward or from Company Bill) -->
<?php if (hasPermission('outward', 'create')): ?>
<div class="modal fade" id="newOutwardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <form method="POST" action="<?= url('production/outward/store') ?>" id="outwardDispatchForm">
                <?= CSRF::field() ?>
                <input type="hidden" name="outward_mode" id="outwardModeInput" value="<?= !empty($pendingOutwardBills) && !empty($preselectBillId) ? 'bill' : 'direct' ?>">
                <div class="modal-header bg-dark text-white py-3">
                    <h5 class="modal-title fw-bold"><i class="bi bi-truck me-2 text-primary"></i>Create Outward &amp; Vehicle Dispatch</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <?php $concernSelectColClass = 'mb-3'; $concernSelectId = 'adminConcernOutward'; include BASE_PATH . '/views/partials/admin_concern_select.php'; unset($concernSelectId); ?>

                    <!-- Outward Mode Selector -->
                    <div class="mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 p-2 bg-light border rounded-3">
                        <span class="small fw-bold text-muted text-uppercase ps-1"><i class="bi bi-sliders me-1"></i>Outward Type:</span>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Outward Creation Mode">
                            <input type="radio" class="btn-check" name="outward_mode_radio" id="outwardModeDirectRadio" value="direct" onchange="setOutwardMode('direct')">
                            <label class="btn btn-outline-primary fw-semibold" for="outwardModeDirectRadio">
                                <i class="bi bi-box-seam me-1"></i>Direct Products (No Bill)
                            </label>
                            <input type="radio" class="btn-check" name="outward_mode_radio" id="outwardModeBillRadio" value="bill" onchange="setOutwardMode('bill')">
                            <label class="btn btn-outline-primary fw-semibold" for="outwardModeBillRadio">
                                <i class="bi bi-receipt me-1"></i>From Company Bill (<?= count($pendingOutwardBills ?? []) ?>)
                            </label>
                        </div>
                    </div>

                    <!-- Dynamic Summary Preview -->
                    <div class="mb-3 p-3 bg-light border rounded-3" id="modalBillPreview">
                        <div class="small text-muted fw-semibold text-uppercase" id="modalPreviewLabel">Direct Product Outward Summary</div>
                        <div class="fw-bold text-dark fs-6" id="modalBillTitle">Add products below to outward</div>
                        <div class="small text-muted mt-1" id="modalBillDetails">No POS bill required — stock is deducted directly on dispatch.</div>
                    </div>

                    <!-- Direct Product Selection Panel -->
                    <div id="directOutwardPanel" class="mb-3 p-3 border rounded-3 bg-white">
                        <label class="form-label fw-semibold mb-2">
                            <i class="bi bi-upc-scan me-1 text-primary"></i>Scan QR Tag, Variant Code, or Search Product <span class="text-danger">*</span>
                        </label>
                        <div class="position-relative mb-3">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="directOutwardSearchInput" class="form-control" autocomplete="off" placeholder="Scan QR tag, enter Variant ID (e.g. V0009), or search product name...">
                                <button type="button" class="btn btn-primary fw-semibold" id="directOutwardAddBtn" onclick="searchDirectOutwardProducts(true)">
                                    <i class="bi bi-qr-code-scan me-1"></i>Scan
                                </button>
                                <button type="button" class="btn btn-outline-primary fw-semibold" id="btnOpenOutwardStockModal" data-bs-toggle="modal" data-bs-target="#outwardStockPickerModal">
                                    <i class="bi bi-boxes me-1"></i>Stocks
                                </button>
                            </div>
                            <div id="directOutwardSearchResults" class="list-group position-absolute w-100 shadow-sm mt-1 d-none" style="display: none !important; z-index: 1060; max-height: 220px; overflow-y: auto;"></div>
                        </div>

                        <div class="table-responsive border rounded-2">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product &amp; Variant</th>
                                        <th class="text-center">Available</th>
                                        <th class="text-center" style="width: 150px;">Outward Qty</th>
                                        <th class="text-end" style="width: 60px;">Remove</th>
                                    </tr>
                                </thead>
                                <tbody id="directOutwardItemsBody">
                                    <tr id="directOutwardEmptyRow">
                                        <td colspan="4" class="text-center py-3 text-muted small">
                                            <i class="bi bi-box-seam me-1"></i>Scan or search products above to add them to this outward.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6" id="billSelectCol">
                            <label class="form-label fw-semibold required">Company Bill <span class="text-danger">*</span></label>
                            <select name="production_bill_id" id="modal_bill_id" class="form-select fw-medium" onchange="updateModalBillSummary(this.value)">
                                <?php if (empty($pendingOutwardBills)): ?>
                                    <option value="">No pending Company Bills</option>
                                <?php else: ?>
                                    <?php foreach ($pendingOutwardBills as $pb): ?>
                                        <option value="<?= (int)$pb['id'] ?>" <?= ((int)($preselectBillId ?? 0) === (int)$pb['id']) ? 'selected' : '' ?>>
                                            <?= e($pb['bill_number']) ?> — <?= e($pb['company_name'] ?: 'Company') ?> (<?= formatCleanNumber((int)$pb['total_qty']) ?> pcs)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-md-6" id="destWarehouseCol">
                            <label class="form-label fw-semibold required">Destination Warehouse / Concern <span class="text-danger">*</span></label>
                            <select name="destination_warehouse_id" id="modal_warehouse_id" class="form-select fw-medium" required>
                                <option value="">Select Destination...</option>
                                <?php
                                $whConcernIds = [];
                                foreach ($warehouses ?? [] as $wh):
                                    if (!empty($wh['concern_id'])) $whConcernIds[(int)$wh['concern_id']] = true;
                                ?>
                                    <option value="<?= (int)$wh['id'] ?>" data-concern-id="<?= (int)($wh['concern_id'] ?? 0) ?>">
                                        <?= e($wh['name']) ?> (<?= e($wh['code'] ?? 'WH') ?>)<?= !empty($wh['concern_name']) ? ' — [' . e($wh['concern_name']) . ']' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php foreach ($otherConcerns ?? [] as $oc):
                                    if (!empty($whConcernIds[(int)$oc['id']])) continue;
                                ?>
                                    <option value="CONCERN:<?= (int)$oc['id'] ?>" data-concern-id="<?= (int)$oc['id'] ?>">
                                        <?= e($oc['name']) ?> (<?= e($oc['code'] ?? 'CN') ?>) — [Concern]
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Vehicle / Transport Number <small class="text-muted fw-normal">(Optional)</small></label>
                            <input type="text" name="vehicle_number" id="vehicle_number" class="form-control text-uppercase fw-semibold" placeholder="e.g. TN-38-AB-1234 or Courier Ref (Optional)">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Dispatch Date &amp; Time</label>
                            <input type="datetime-local" name="dispatch_date" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Driver Name</label>
                            <input type="text" name="driver_name" class="form-control" placeholder="Driver name">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Driver Contact</label>
                            <input type="text" name="driver_contact" class="form-control" placeholder="Mobile number">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Total Boxes / Cartons</label>
                            <input type="number" name="total_boxes" class="form-control" min="1" value="1">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Handled / Dispatched By Staff</label>
                            <select name="staff_id" id="modal_staff_id" class="form-select">
                                <option value="">Current User (<?= e(Auth::user()['full_name'] ?? 'Staff') ?>)</option>
                                <?php foreach ($staffUsers ?? [] as $su): ?>
                                    <option value="<?= (int)$su['id'] ?>" <?= ((int)($currentUserId ?? 0) === (int)$su['id']) ? 'selected' : '' ?>>
                                        <?= e($su['full_name']) ?><?= !empty($su['emp_id']) ? ' [' . e($su['emp_id']) . ']' : '' ?><?= !empty($su['department']) ? ' (' . e($su['department']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Delivery / Dispatch Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Gate pass #, delivery challan reference, remarks..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="confirmCreateDispatch" class="btn btn-primary fw-semibold px-4"><i class="bi bi-check2-circle me-1"></i> Confirm Dispatch</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal: Edit Production Outward & Dispatch -->
<div class="modal fade" id="editOutwardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-pencil-square me-2"></i>Edit Outward & Dispatch
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editOutwardForm" action="">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <?php $concernSelectColClass = 'mb-3'; $concernSelectId = 'adminConcernOutward'; include BASE_PATH . '/views/partials/admin_concern_select.php'; unset($concernSelectId); ?>
                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3 bg-light border mb-4 flex-wrap gap-2">
                        <div>
                            <span class="text-uppercase small text-muted fw-bold d-block">Outward Document #</span>
                            <span class="fs-5 fw-bold text-primary font-monospace" id="editOutwardNumberBadge">—</span>
                        </div>
                        <div>
                            <span class="small text-muted d-block fw-bold text-uppercase">Batch &amp; Product</span>
                            <span class="badge bg-dark font-monospace me-1" id="editOutwardBatchBadge">—</span>
                            <span class="fw-semibold text-dark" id="editOutwardProduct">—</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Destination Warehouse <span class="text-danger">*</span></label>
                            <select name="warehouse_id" id="editOutwardWarehouse" class="form-select fw-semibold" required>
                                <option value="">Select Warehouse</option>
                                <?php if (!empty($warehouses)): ?>
                                    <?php foreach ($warehouses as $wh): ?>
                                        <option value="<?= (int)$wh['id'] ?>">
                                            <?= e($wh['name']) ?> (<?= e($wh['code'] ?? 'WH') ?>)<?= !empty($wh['concern_name']) ? ' — [' . e($wh['concern_name']) . ']' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Vehicle / Transport Number <small class="text-muted fw-normal">(Optional)</small></label>
                            <input type="text" name="vehicle_number" id="editOutwardVehicle" class="form-control text-uppercase fw-semibold" placeholder="e.g. TN-38-AB-1234 or Handover (Optional)">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Driver Name</label>
                            <input type="text" name="driver_name" id="editOutwardDriverName" class="form-control" placeholder="e.g. Ramesh Kumar">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Driver Contact / Phone</label>
                            <input type="text" name="driver_contact" id="editOutwardDriverContact" class="form-control" placeholder="e.g. 9840123456">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Total Boxes</label>
                            <input type="number" name="total_boxes" id="editOutwardBoxes" class="form-control fw-bold" min="1" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Transporter / Logistics</label>
                            <input type="text" name="transporter_name" id="editOutwardTransporter" class="form-control" placeholder="e.g. VRL Logistics, Delhivery">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">LR / Consignment / Bill #</label>
                            <input type="text" name="lr_number" id="editOutwardLrNumber" class="form-control" placeholder="e.g. LR-987654">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Dispatch Date &amp; Time</label>
                            <input type="datetime-local" name="dispatch_date" id="editOutwardDispatchDate" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Handled By Staff</label>
                            <select name="staff_id" id="editOutwardStaffId" class="form-select">
                                <option value="">Default / Creator</option>
                                <?php foreach ($staffUsers ?? [] as $su): ?>
                                    <option value="<?= (int)$su['id'] ?>">
                                        <?= e($su['full_name']) ?><?= !empty($su['emp_id']) ? ' [' . e($su['emp_id']) . ']' : '' ?><?= !empty($su['department']) ? ' (' . e($su['department']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Dispatch Notes / Gate Pass</label>
                            <textarea name="notes" id="editOutwardNotes" class="form-control" rows="2" placeholder="Gate pass #, delivery instructions, driver details..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-check-circle me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditOutwardModal(outward) {
    if (!outward) return;
    const form = document.getElementById('editOutwardForm');
    if (form) {
        form.action = '<?= url('production/outward/update') ?>/' + outward.id;
    }
    document.getElementById('editOutwardNumberBadge').textContent = outward.outward_number || ('#' + outward.id);
    document.getElementById('editOutwardBatchBadge').textContent = outward.all_batch_numbers || outward.batch_number || '—';
    document.getElementById('editOutwardProduct').textContent = outward.product_name || 'Finished Product';

    const whSelect = document.getElementById('editOutwardWarehouse');
    if (whSelect) {
        whSelect.value = outward.warehouse_id || outward.destination_warehouse_id || '';
    }
    const vehicleInput = document.getElementById('editOutwardVehicle');
    if (vehicleInput) {
        vehicleInput.value = outward.vehicle_number || '';
    }
    const driverInput = document.getElementById('editOutwardDriverName');
    if (driverInput) {
        driverInput.value = outward.driver_name || '';
    }
    const contactInput = document.getElementById('editOutwardDriverContact');
    if (contactInput) {
        contactInput.value = outward.driver_contact || '';
    }
    const transporterInput = document.getElementById('editOutwardTransporter');
    if (transporterInput) {
        transporterInput.value = outward.transporter_name || '';
    }
    const lrInput = document.getElementById('editOutwardLrNumber');
    if (lrInput) {
        lrInput.value = outward.lr_number || '';
    }
    const boxesInput = document.getElementById('editOutwardBoxes');
    if (boxesInput) {
        boxesInput.value = outward.total_boxes || outward.box_count || 1;
    }
    const dateInput = document.getElementById('editOutwardDispatchDate');
    if (dateInput) {
        if (outward.dispatch_date) {
            const parts = String(outward.dispatch_date).trim().split(' ');
            if (parts.length >= 2) {
                const timeParts = parts[1].split(':');
                dateInput.value = `${parts[0]}T${String(timeParts[0]).padStart(2, '0')}:${String(timeParts[1] || '00').padStart(2, '0')}`;
            } else if (parts.length === 1 && parts[0]) {
                dateInput.value = `${parts[0]}T00:00`;
            }
        }
    }
    const notesInput = document.getElementById('editOutwardNotes');
    if (notesInput) {
        notesInput.value = outward.notes || '';
    }
    const staffSelect = document.getElementById('editOutwardStaffId');
    if (staffSelect) {
        staffSelect.value = outward.staff_id || outward.created_by || '';
    }

    const modalEl = document.getElementById('editOutwardModal');
    if (modalEl) {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}
window.pendingOutwardBillsData = <?= json_encode($pendingOutwardBills ?? []) ?>;
const directOutwardCart = new Map();
let directOutwardSearchTimer = null;

function setOutwardMode(mode) {
    const hasBills = Array.isArray(window.pendingOutwardBillsData) && window.pendingOutwardBillsData.length > 0;
    const resolvedMode = mode === 'bill' ? 'bill' : 'direct';
    const modeInput = document.getElementById('outwardModeInput');
    const directRadio = document.getElementById('outwardModeDirectRadio');
    const billRadio = document.getElementById('outwardModeBillRadio');
    const directPanel = document.getElementById('directOutwardPanel');
    const billCol = document.getElementById('billSelectCol');
    const destCol = document.getElementById('destWarehouseCol');
    const billSelect = document.getElementById('modal_bill_id');

    if (modeInput) modeInput.value = resolvedMode;
    if (directRadio) directRadio.checked = (resolvedMode === 'direct');
    if (billRadio) billRadio.checked = (resolvedMode === 'bill');

    if (directPanel) directPanel.classList.toggle('d-none', resolvedMode !== 'direct');
    if (billCol) billCol.classList.toggle('d-none', resolvedMode !== 'bill');
    if (destCol) {
        destCol.classList.toggle('col-12', resolvedMode === 'direct');
        destCol.classList.toggle('col-md-6', resolvedMode === 'bill');
    }
    if (billSelect) {
        billSelect.disabled = (resolvedMode !== 'bill' || !hasBills);
        billSelect.required = (resolvedMode === 'bill');
    }

    document.getElementById('confirmCreateDispatch').disabled = resolvedMode === 'bill' && !hasBills;
    if (resolvedMode === 'bill') {
        updateModalBillSummary(billSelect?.value);
    } else {
        updateDirectOutwardSummary();
        searchDirectOutwardProducts(false);
    }
}

function updateDirectOutwardSummary() {
    const labelEl = document.getElementById('modalPreviewLabel');
    const titleEl = document.getElementById('modalBillTitle');
    const detailsEl = document.getElementById('modalBillDetails');
    if (!titleEl || !detailsEl) return;

    if (labelEl) labelEl.textContent = 'Direct Product Outward Summary';
    let itemCount = 0;
    let totalQty = 0;
    const names = [];
    directOutwardCart.forEach(item => {
        itemCount++;
        totalQty += Math.max(1, parseInt(item.quantity || 1, 10));
        if (names.length < 3) names.push(`${item.product_name} (${item.variant_code})`);
    });

    if (itemCount === 0) {
        titleEl.innerHTML = '<i class="bi bi-box-seam me-1 text-primary"></i> Add products below to outward';
        detailsEl.textContent = 'No POS bill required — stock will be deducted directly from active concern on dispatch.';
    } else {
        titleEl.innerHTML = `<i class="bi bi-box-seam me-1 text-primary"></i> Direct Outward — ${itemCount} Product(s)`;
        detailsEl.innerHTML = `<strong>Items:</strong> ${escapeHtml(names.join(', '))}${itemCount > 3 ? '...' : ''} &nbsp;|&nbsp; <strong>Total Qty:</strong> <span class="text-success fw-bold">${totalQty.toLocaleString()} pcs</span>`;
    }
}

function renderDirectOutwardCart() {
    const tbody = document.getElementById('directOutwardItemsBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (directOutwardCart.size === 0) {
        tbody.innerHTML = `<tr id="directOutwardEmptyRow"><td colspan="4" class="text-center py-3 text-muted small"><i class="bi bi-box-seam me-1"></i>Scan or search products above to add them to this outward.</td></tr>`;
        updateDirectOutwardSummary();
        return;
    }

    let idx = 0;
    directOutwardCart.forEach((item, key) => {
        const maxQty = Math.max(1, parseInt(item.available_qty || 1, 10));
        const curQty = Math.min(maxQty, Math.max(1, parseInt(item.quantity || 1, 10)));
        item.quantity = curQty;
        const selectedTags = Array.isArray(item.available_tags) ? item.available_tags.slice(0, curQty) : [];

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div class="fw-bold text-dark small">${escapeHtml(item.product_name || 'Product')}</div>
                <div class="text-muted" style="font-size: 11px;">
                    <span class="badge bg-primary-subtle text-primary border font-monospace">${escapeHtml(item.variant_code || ('V' + item.variant_id))}</span>
                    ${escapeHtml(item.size_name || '')}${item.color_name ? ' · ' + escapeHtml(item.color_name) : ''}
                </div>
                <input type="hidden" name="items[${idx}][variant_id]" value="${parseInt(item.variant_id || 0, 10)}">
                <input type="hidden" name="items[${idx}][qc_item_id]" value="${parseInt(item.qc_item_id || 0, 10)}">
                <input type="hidden" name="items[${idx}][quantity]" value="${curQty}">
                ${selectedTags.map(t => `<input type="hidden" name="items[${idx}][tags][]" value="${escapeHtml(t)}">`).join('')}
            </td>
            <td class="text-center">
                <span class="badge bg-success-subtle text-success border">${maxQty} pcs</span>
            </td>
            <td class="text-center">
                <div class="input-group input-group-sm mx-auto" style="max-width: 120px;">
                    <button type="button" class="btn btn-outline-secondary" onclick="changeDirectOutwardQty('${key}', -1)">-</button>
                    <input type="number" class="form-control text-center fw-bold" min="1" max="${maxQty}" value="${curQty}" onchange="setDirectOutwardQty('${key}', this.value)">
                    <button type="button" class="btn btn-outline-secondary" onclick="changeDirectOutwardQty('${key}', 1)">+</button>
                </div>
            </td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeDirectOutwardItem('${key}')" title="Remove"><i class="bi bi-trash3"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
        idx++;
    });

    updateDirectOutwardSummary();
}

function addDirectOutwardProduct(item) {
    if (!item || !item.variant_id) return;
    const key = `var_${item.variant_id}`;
    const existing = directOutwardCart.get(key);
    const maxQty = Math.max(1, parseInt(item.available_qty || 1, 10));
    if (existing) {
        if (existing.quantity < maxQty) {
            existing.quantity++;
        } else {
            alert(`Maximum available stock (${maxQty} pcs) reached for ${item.product_name}.`);
        }
        if (item.matched_tag && Array.isArray(existing.available_tags) && !existing.available_tags.includes(item.matched_tag)) {
            existing.available_tags.unshift(item.matched_tag);
        }
    } else {
        directOutwardCart.set(key, {
            ...item,
            quantity: 1
        });
    }
    renderDirectOutwardCart();
}

function changeDirectOutwardQty(key, delta) {
    const item = directOutwardCart.get(key);
    if (!item) return;
    const maxQty = Math.max(1, parseInt(item.available_qty || 1, 10));
    const nextQty = (parseInt(item.quantity || 1, 10)) + delta;
    if (nextQty < 1) return;
    if (nextQty > maxQty) {
        alert(`Only ${maxQty} pcs available in stock.`);
        return;
    }
    item.quantity = nextQty;
    renderDirectOutwardCart();
}

function setDirectOutwardQty(key, val) {
    const item = directOutwardCart.get(key);
    if (!item) return;
    const maxQty = Math.max(1, parseInt(item.available_qty || 1, 10));
    const parsed = parseInt(val || '1', 10);
    item.quantity = Number.isFinite(parsed) ? Math.min(maxQty, Math.max(1, parsed)) : 1;
    renderDirectOutwardCart();
}

function removeDirectOutwardItem(key) {
    directOutwardCart.delete(key);
    renderDirectOutwardCart();
}

function searchDirectOutwardProducts(autoAddOnMatch = false) {
    const input = document.getElementById('directOutwardSearchInput');
    const resultsBox = document.getElementById('directOutwardSearchResults');
    if (!input || !resultsBox) return;

    const q = (input.value || '').trim();
    fetch(`<?= url('api/allmodules/outward/products') ?>?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(res => {
            const items = (res && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
            if (autoAddOnMatch && q !== '' && items.length === 1) {
                addDirectOutwardProduct(items[0]);
                input.value = '';
                resultsBox.classList.add('d-none');
                resultsBox.innerHTML = '';
                input.focus();
                return;
            }
            if (!items.length) {
                if (q !== '') {
                    const msg = (res && res.data && res.data.message) ? res.data.message : `No available stock matching "${escapeHtml(q)}".`;
                    resultsBox.innerHTML = `<div class="list-group-item small text-danger">${msg}</div>`;
                    resultsBox.classList.remove('d-none');
                } else {
                    resultsBox.classList.add('d-none');
                    resultsBox.innerHTML = '';
                }
                return;
            }

            resultsBox.innerHTML = '';
            items.forEach(it => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action py-2 px-3 d-flex justify-content-between align-items-center';
                btn.innerHTML = `
                    <div>
                        <strong class="text-dark small">${escapeHtml(it.product_name)}</strong>
                        <span class="badge bg-dark font-monospace ms-1">${escapeHtml(it.variant_code)}</span>
                        <span class="text-muted small ms-1">${escapeHtml(it.size_name || '')}${it.color_name ? ' · ' + escapeHtml(it.color_name) : ''}</span>
                    </div>
                    <span class="badge bg-success-subtle text-success border">${parseInt(it.available_qty || 0, 10)} pcs avail</span>
                `;
                btn.addEventListener('click', () => {
                    addDirectOutwardProduct(it);
                    input.value = '';
                    resultsBox.classList.add('d-none');
                    resultsBox.innerHTML = '';
                    input.focus();
                });
                resultsBox.appendChild(btn);
            });
            resultsBox.classList.remove('d-none');
        })
        .catch(() => {});
}

function openDispatchModal(billData, preferredMode = null) {
    const modalEl = document.getElementById('newOutwardModal');
    if (!modalEl) return;

    const selectEl = document.getElementById('modal_bill_id');
    const vehicleInput = document.getElementById('vehicle_number');
    const hasBills = Array.isArray(window.pendingOutwardBillsData) && window.pendingOutwardBillsData.length > 0;
    const targetMode = preferredMode || ((billData && billData.id) ? 'bill' : (hasBills ? 'bill' : 'direct'));

    if (billData && billData.id && selectEl) {
        selectEl.value = billData.id;
    }

    setOutwardMode(targetMode);

    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    setTimeout(() => {
        if (targetMode === 'direct') {
            document.getElementById('directOutwardSearchInput')?.focus();
        } else if (vehicleInput) {
            vehicleInput.focus();
        }
    }, 350);
}

function updateModalBillSummary(billId) {
    const labelEl = document.getElementById('modalPreviewLabel');
    const titleEl = document.getElementById('modalBillTitle');
    const detailsEl = document.getElementById('modalBillDetails');
    if (!titleEl || !detailsEl) return;

    if (labelEl) labelEl.textContent = 'Selected Company Bill for Outward';
    const bill = window.pendingOutwardBillsData.find(b => b.id == billId);
    if (bill) {
        titleEl.innerHTML = `<i class="bi bi-receipt me-1 text-primary"></i> ${escapeHtml(bill.bill_number)} — ${escapeHtml(bill.company_name || 'Company')}`;
        detailsEl.innerHTML = `<strong>Products:</strong> ${escapeHtml(bill.product_summary || 'Scanned Items')} &nbsp;|&nbsp; <strong>Quantity:</strong> <span class="text-success fw-bold">${parseInt(bill.total_qty || 0).toLocaleString()} pcs</span>`;
        const whSelect = document.getElementById('modal_warehouse_id');
        if (whSelect && bill.destination_concern_id) {
            const matchOpt = Array.from(whSelect.options).find(opt => opt.dataset.concernId == bill.destination_concern_id);
            if (matchOpt) {
                whSelect.value = matchOpt.value;
            }
        }
    } else {
        titleEl.textContent = 'No pending company bills';
        detailsEl.textContent = 'Company bills eligible for dispatch in the current concern will appear here.';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const directSearchInput = document.getElementById('directOutwardSearchInput');
    if (directSearchInput) {
        directSearchInput.addEventListener('input', () => {
            if (directOutwardSearchTimer) clearTimeout(directOutwardSearchTimer);
            directOutwardSearchTimer = setTimeout(() => searchDirectOutwardProducts(false), 200);
        });
        directSearchInput.addEventListener('focus', () => {
            searchDirectOutwardProducts(false);
        });
        directSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchDirectOutwardProducts(true);
            }
        });
    }
    document.addEventListener('click', (e) => {
        const box = document.getElementById('directOutwardSearchResults');
        const inp = document.getElementById('directOutwardSearchInput');
        if (box && !box.contains(e.target) && e.target !== inp) {
            box.classList.add('d-none');
        }
    });

    // Auto-open modal if bill_id is in query string
    const urlParams = new URLSearchParams(window.location.search);
    const preselectBillId = urlParams.get('bill_id') || <?= (int)($preselectBillId ?? 0) ?>;
    if (preselectBillId && window.pendingOutwardBillsData && window.pendingOutwardBillsData.length) {
        const found = window.pendingOutwardBillsData.find(b => b.id == preselectBillId);
        if (found) {
            openDispatchModal(found, 'bill');
        }
    }

    const form = document.getElementById('outwardDispatchForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const currentMode = document.getElementById('outwardModeInput')?.value || 'direct';
            const billSelect = document.getElementById('modal_bill_id');
            const whSelect = document.getElementById('modal_warehouse_id');
            const vehicleInput = document.getElementById('vehicle_number');

            if (currentMode === 'bill') {
                if (!billSelect || !billSelect.value) {
                    e.preventDefault();
                    alert('Please select a Company Bill to outward.');
                    if (billSelect) billSelect.focus();
                    return false;
                }
            } else {
                if (directOutwardCart.size === 0) {
                    e.preventDefault();
                    alert('Please add at least one product to outward.');
                    document.getElementById('directOutwardSearchInput')?.focus();
                    return false;
                }
            }

            if (!whSelect || !whSelect.value) {
                e.preventDefault();
                alert('Please select a Destination Warehouse / Concern.');
                if (whSelect) whSelect.focus();
                return false;
            }

            if (vehicleInput) {
                vehicleInput.classList.remove('is-invalid', 'border-danger');
            }

            return true;
        });
    }
});
</script>

<script>
function viewOutwardDispatchDetails(outwardId) {
    const modalEl = document.getElementById('viewOutwardDispatchModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    const spinner = document.getElementById('vodLoadingSpinner');
    const content = document.getElementById('vodContent');
    if (spinner) spinner.style.display = 'block';
    if (content) content.style.display = 'none';

    fetch('<?= url("production/outward/view-ajax/") ?>' + outwardId)
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Error loading outward dispatch details.');
                modal.hide();
                return;
            }

            const outward = data.outward || {};
            const batch = data.batch || {};
            const items = data.items || [];

            document.getElementById('vodOutwardNumber').textContent = outward.outward_number || ('Outward #' + outward.id);
            document.getElementById('vodBatchNumber').textContent = batch.batch_number || outward.batch_number || '—';
            document.getElementById('vodProductName').textContent = batch.product_name || outward.product_name || 'Finished Product';
            document.getElementById('vodProgramNumber').textContent = batch.program_number || outward.program_number || '—';
            document.getElementById('vodWarehouseName').textContent = batch.warehouse_name || outward.warehouse_name || 'Unassigned';

            const totalQty = parseInt(outward.total_qty || batch.total_qty || 0);
            const boxCount = parseInt(outward.box_count || batch.box_count || 1);
            document.getElementById('vodTotalQty').textContent = totalQty.toLocaleString() + ' pcs (' + boxCount + ' ' + (boxCount === 1 ? 'box' : 'boxes') + ')';

            document.getElementById('vodVehicleNumber').textContent = outward.vehicle_number || 'Direct Handover';
            document.getElementById('vodDispatchDate').textContent = outward.dispatch_date || '—';
            document.getElementById('vodDispatchedBy').textContent = outward.created_by_name || 'Staff';

            // Notes
            const notes = outward.notes || '';
            const notesContainer = document.getElementById('vodNotesContainer');
            const notesEl = document.getElementById('vodNotes');
            if (notes.trim()) {
                notesEl.textContent = notes;
                notesContainer.style.display = 'block';
            } else {
                notesContainer.style.display = 'none';
            }

            // Variant Items Breakdown
            const tbody = document.getElementById('vodItemsTableBody');
            tbody.innerHTML = '';
            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">No individual variant breakdown records found.</td></tr>';
            } else {
                items.forEach((it, idx) => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="text-muted small">${idx + 1}</td>
                        <td class="font-monospace fw-bold text-dark">${escapeHtml(it.sku || it.product_sku || '—')}</td>
                        <td><span class="badge bg-secondary-subtle text-secondary border font-monospace">${escapeHtml(it.size_name || 'Std')}</span></td>
                        <td><span class="badge bg-info-subtle text-info border font-monospace">${escapeHtml(it.color_name || 'Std')}</span></td>
                        <td class="text-end fw-bold text-success">${parseInt(it.quantity || 0).toLocaleString()} pcs</td>
                        <td><div class="d-flex flex-wrap gap-2 vod-piece-qrs"></div></td>
                    `;
                    tbody.appendChild(row);

                    const qrList = row.querySelector('.vod-piece-qrs');
                    const pieceTags = Array.isArray(it.outward_piece_tags) ? it.outward_piece_tags : [];
                    if (!pieceTags.length) {
                        qrList.innerHTML = '<span class="small text-muted">Individual piece QR tags are unavailable.</span>';
                        return;
                    }

                    const primaryTag = pieceTags[0];
                    const pieceCard = document.createElement('div');
                    pieceCard.className = 'border rounded-2 p-2 text-center bg-white d-inline-block';
                    pieceCard.style.minWidth = '88px';
                    pieceCard.title = `Variant QR: ${primaryTag}`;

                    const qr = document.createElement('div');
                    qr.className = 'vod-piece-qr mx-auto';
                    qr.setAttribute('aria-label', `QR code for ${primaryTag}`);
                    const code = document.createElement('div');
                    code.className = 'font-monospace text-dark text-break mt-1';
                    code.style.fontSize = '0.65rem';
                    code.textContent = primaryTag;
                    pieceCard.append(qr, code);
                    if (pieceTags.length > 1) {
                        const qtyBadge = document.createElement('div');
                        qtyBadge.className = 'badge bg-light text-muted border mt-1';
                        qtyBadge.style.fontSize = '0.62rem';
                        qtyBadge.textContent = `${pieceTags.length} pcs`;
                        pieceCard.appendChild(qtyBadge);
                    }
                    qrList.appendChild(pieceCard);

                    if (typeof QRCode === 'undefined') {
                        qr.textContent = 'QR unavailable';
                        qr.className += ' small text-danger';
                    } else {
                        new QRCode(qr, {
                            text: primaryTag,
                            width: 64,
                            height: 64,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }
                });
            }

            if (spinner) spinner.style.display = 'none';
            if (content) content.style.display = 'block';
        })
        .catch(err => {
            console.error(err);
            alert('Failed to fetch outward dispatch breakdown.');
            modal.hide();
        });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

let outwardPagination;
function initOutwardPagination() {
    const searchInput = document.getElementById('outwardSearchInput');
    const tableBody = document.getElementById('outwardTableBody');
    if (!tableBody) return;

    if (typeof window.initClientPagination === 'function') {
        outwardPagination = window.initClientPagination({
            container: '#outwardTableBody',
            itemSelector: 'tr.outward-row',
            footer: '#outwardPaginationFooter',
            infoEl: '#outwardPageInfo',
            paginationList: '#outwardPaginationList',
            pageSizeSelect: '#outwardPageSizeSelect',
            emptyStateEl: '#noLiveOutwardResultsRow',
            pageSize: 10,
            itemName: 'records'
        });
    }

    if (searchInput) {
        function filterRows() {
            const query = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;
            const rows = tableBody.querySelectorAll('.outward-row');
            const totalCount = rows.length;

            if (outwardPagination) {
                visibleCount = outwardPagination.filter(row => {
                    if (!query) return true;
                    const searchText = (row.getAttribute('data-search-text') || row.textContent || '').toLowerCase();
                    return searchText.includes(query);
                });
            } else {
                rows.forEach(function(row) {
                    const searchText = (row.getAttribute('data-search-text') || row.textContent || '').toLowerCase();
                    if (!query || searchText.includes(query)) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            let noResultRow = document.getElementById('noLiveOutwardResultsRow');
            if (totalCount > 0 && visibleCount === 0 && query !== '') {
                if (!noResultRow) {
                    noResultRow = document.createElement('tr');
                    noResultRow.id = 'noLiveOutwardResultsRow';
                    noResultRow.innerHTML = `<td colspan="10" class="text-center py-5 text-muted">
                        <i class="bi bi-search fs-2 d-block mb-2 text-secondary"></i>
                        <h6 class="fw-bold text-secondary">No outward dispatches matching "${escapeHtml(searchInput.value)}"</h6>
                        <small class="text-muted d-block mb-2">Try searching with a different keyword or clear the search filter.</small>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="clearOutwardSearchLive()">Clear Search</button>
                    </td>`;
                    tableBody.appendChild(noResultRow);
                } else {
                    noResultRow.style.display = '';
                    const h6 = noResultRow.querySelector('h6');
                    if (h6) h6.textContent = `No outward dispatches matching "${searchInput.value}"`;
                }
            } else if (noResultRow) {
                noResultRow.style.display = 'none';
            }
        }

        window.clearOutwardSearchLive = function() {
            if (searchInput) {
                searchInput.value = '';
                filterRows();
            }
        };

        let debounceTimer;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(filterRows, 150);
        });

        if (searchInput.value.trim() !== '') {
            filterRows();
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initOutwardPagination);
} else {
    initOutwardPagination();
}
</script>

<!-- Outward Stock Multi-Select Modal -->
<div class="modal fade" id="outwardStockPickerModal" tabindex="-1" aria-labelledby="outwardStockPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="outwardStockPickerModalLabel">
                    <i class="bi bi-boxes text-primary"></i>
                    <span>Available Stock Inventory</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control border-start-0" id="outwardStockSearchInput" placeholder="Search by product name, variant, code, color, size...">
                </div>
                <div class="table-responsive border rounded" style="max-height: 420px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" class="form-check-input" id="outwardStockSelectAll"></th>
                                <th>Product &amp; Details</th>
                                <th class="text-center">Code / VID</th>
                                <th class="text-end">Available</th>
                                <th class="text-end">MRP</th>
                                <th class="text-end">Selling Price</th>
                            </tr>
                        </thead>
                        <tbody id="outwardStockTableBody">
                            <tr><td colspan="6" class="text-center text-muted py-4">Loading stock...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between align-items-center">
                <span class="small fw-semibold text-muted" id="outwardStockSelectedCount">0 selected</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary fw-semibold px-4" id="btnOutwardStockDone">
                        <i class="bi bi-check2-circle me-1"></i>Done
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const modalEl = document.getElementById('outwardStockPickerModal');
    const tbody = document.getElementById('outwardStockTableBody');
    const searchInput = document.getElementById('outwardStockSearchInput');
    const selectAllEl = document.getElementById('outwardStockSelectAll');
    const countEl = document.getElementById('outwardStockSelectedCount');
    const doneBtn = document.getElementById('btnOutwardStockDone');
    if (!modalEl || !tbody) return;

    let allItems = [];

    function updateCount() {
        const checked = tbody.querySelectorAll('.outward-stock-chk:checked').length;
        if (countEl) countEl.textContent = `${checked} selected`;
    }

    function renderRows(q) {
        const needle = (q || '').trim().toLowerCase();
        const filtered = !needle ? allItems : allItems.filter(it => {
            const hay = `${it.product_name || ''} ${it.variant_name || ''} ${it.variant_code || ''} ${it.color || ''} ${it.size || ''} ${it.brand_name || ''}`.toLowerCase();
            return hay.includes(needle);
        });
        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No matching stock items found.</td></tr>';
            updateCount();
            return;
        }
        tbody.innerHTML = filtered.map(it => {
            const code = it.variant_code || (Array.isArray(it.available_tags) && it.available_tags[0]) || ('V' + String(it.variant_id || '').padStart(4, '0'));
            const avail = it.available_qty ?? (Array.isArray(it.available_tags) ? it.available_tags.length : 1);
            const mrp = Number(it.mrp || 0).toLocaleString('en-IN');
            const sp = Number(it.selling_price || it.unit_price || 0).toLocaleString('en-IN');
            return `
                <tr>
                    <td><input type="checkbox" class="form-check-input outward-stock-chk" data-code="${String(code).replace(/"/g, '&quot;')}"></td>
                    <td>
                        <div class="fw-semibold text-dark">${it.product_name || 'Item'}</div>
                        <div class="small text-muted">${[it.brand_name, it.color, it.size].filter(Boolean).join(' · ') || '—'}</div>
                    </td>
                    <td class="text-center font-monospace small">${code}</td>
                    <td class="text-end fw-semibold">${avail}</td>
                    <td class="text-end">₹${mrp}</td>
                    <td class="text-end fw-bold text-success">₹${sp}</td>
                </tr>`;
        }).join('');
        updateCount();
    }

    modalEl.addEventListener('shown.bs.modal', () => {
        if (selectAllEl) selectAllEl.checked = false;
        if (searchInput) searchInput.value = '';
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Loading stock...</td></tr>';
        const concernId = document.querySelector('#createOutwardModal select[name="concern_id"], select[name="concern_id"]')?.value || 0;
        fetch(`<?= url('api/production/billing/search') ?>?all=1&q=&concern_id=${concernId}`)
            .then(r => r.json())
            .then(res => {
                allItems = (res && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
                renderRows('');
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Failed to load stock.</td></tr>';
            });
    });

    searchInput?.addEventListener('input', () => renderRows(searchInput.value));
    selectAllEl?.addEventListener('change', () => {
        tbody.querySelectorAll('.outward-stock-chk').forEach(c => { c.checked = selectAllEl.checked; });
        updateCount();
    });
    tbody.addEventListener('change', (e) => {
        if (e.target.classList.contains('outward-stock-chk')) updateCount();
    });

    doneBtn?.addEventListener('click', () => {
        const codes = Array.from(tbody.querySelectorAll('.outward-stock-chk:checked')).map(c => c.dataset.code).filter(Boolean);
        bootstrap.Modal.getInstance(modalEl)?.hide();
        const inp = document.getElementById('directOutwardSearchInput');
        if (!inp || typeof searchDirectOutwardProducts !== 'function') return;
        codes.forEach((code, idx) => {
            setTimeout(() => {
                inp.value = code;
                searchDirectOutwardProducts(true);
            }, idx * 180);
        });
    });
})();
</script>
<?php require_once dirname(__DIR__, 2) . '/partials/io_image_audit_modal.php'; ?>
