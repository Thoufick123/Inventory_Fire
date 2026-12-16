<style>
.inward-wrapper {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}
.custom-inward-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 0.65rem;
}
.custom-inward-pills .nav-item {
    margin: 0;
}
.custom-inward-pills .nav-link {
    border-radius: 8px;
    padding: 0.65rem 1.15rem;
    font-weight: 600;
    font-size: 0.875rem;
    color: #4b5563;
    border: 1px solid #e5e7eb;
    background-color: #ffffff;
    transition: all 0.2s ease-in-out;
    white-space: nowrap;
}
.custom-inward-pills .nav-link:hover {
    background-color: #f3f4f6;
    color: #1f2937;
    border-color: #d1d5db;
}
.custom-inward-pills .nav-link.active {
    background-color: #2563eb;
    color: #ffffff;
    border-color: #2563eb;
    box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2), 0 2px 4px -2px rgba(37, 99, 235, 0.2);
}
.custom-inward-pills .nav-link.active .badge {
    background-color: #ffffff !important;
    color: #2563eb !important;
}

.batch-card-hover {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.batch-card-hover:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1) !important;
}

.source-badge-box {
    background: #fffbeb;
    border: 1px solid #fef3c7;
    border-radius: 6px;
}
.dest-badge-box {
    background: #eff6ff;
    border: 1px solid #dbeafe;
    border-radius: 6px;
}
.variant-scroll-box {
    max-height: 110px;
    overflow-y: auto;
    scrollbar-width: thin;
}
.variant-scroll-box::-webkit-scrollbar {
    width: 4px;
}
.variant-scroll-box::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 4px;
}
.fs-7 { font-size: 0.825rem; }
.fs-8 { font-size: 0.75rem; }
@media (max-width: 1200px) {
    .metric-card-title {
        font-size: 0.72rem !important;
    }
    .metric-card-value {
        font-size: 1.35rem !important;
    }
}

#inwardSearchGroup {
    min-height: 34px;
    overflow: hidden;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    background: #fff;
}
#inwardSearchGroup:focus-within {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15);
}
#inwardSearchGroup .input-group-text,
#inwardSearchGroup .form-control {
    min-height: 32px;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}
</style>
<div class="inward-wrapper">
<?php
$canVerify = hasPermission('inward', 'verify');
?>
    <!-- Page Header -->
    <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h2 class="mb-1 fs-4 fw-bold"><i class="bi bi-box-arrow-in-down me-2 text-primary"></i>Production Inward</h2>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 1. SUMMARY METRIC CARDS (FLUID 3-COLUMN LAYOUT) -->
    <!-- ========================================================================= -->
    <div class="row g-3 mb-3">
        <!-- 1. Awaiting GRN -->
        <div class="col-12 col-md-4">
            <div class="card revenue-kpi-card border-0 border-start border-danger border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small text-truncate metric-card-title">Awaiting GRN (Missing Stock)</div>
                        <div class="fw-bold text-danger fs-3 mt-1 metric-card-value">
                            <?= formatCleanNumber($pendingBatchesCount ?? 0) ?> <small class="fs-6 text-muted fw-normal">Batches</small>
                        </div>
                        <div class="small text-danger fw-semibold mt-2 text-truncate">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= formatCleanNumber($totalPendingMissingQty ?? 0) ?> pcs pending verification
                        </div>
                    </div>
                    <div class="bg-danger-subtle text-danger revenue-kpi-icon">
                        <i class="bi bi-hourglass-split fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Received & Stock Credited -->
        <div class="col-12 col-md-4">
            <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small text-truncate metric-card-title">Received &amp; Stock Credited</div>
                        <div class="fw-bold text-success fs-3 mt-1 metric-card-value">
                            <?= formatCleanNumber($receivedBatchesCount ?? 0) ?> <small class="fs-6 text-muted fw-normal">Batches</small>
                        </div>
                        <div class="small text-success fw-semibold mt-2 text-truncate">
                            <i class="bi bi-check2-circle me-1"></i><?= formatCleanNumber($totalReceivedQty ?? 0) ?> pcs in warehouse stock
                        </div>
                    </div>
                    <div class="bg-success-subtle text-success revenue-kpi-icon">
                        <i class="bi bi-shield-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Total Inward Dispatches -->
        <div class="col-12 col-md-4">
            <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small text-truncate metric-card-title">Total Inward Dispatches</div>
                        <div class="fw-bold text-primary fs-3 mt-1 metric-card-value">
                            <?= formatCleanNumber(count($batches)) ?> <small class="fs-6 text-muted fw-normal">Batches</small>
                        </div>
                        <div class="small text-muted mt-2 text-truncate">
                            <i class="bi bi-truck text-primary me-1"></i><?= formatCleanNumber(($totalPendingMissingQty ?? 0) + ($totalReceivedQty ?? 0)) ?> total dispatched pcs
                        </div>
                    </div>
                    <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 2. LIVE QR CODE SCANNER BAR -->
    <!-- ========================================================================= -->
    <?php if ($canVerify): ?>
    <?php else: ?>
    <div class="alert alert-light border border-info-subtle d-flex align-items-center gap-2 mb-3 py-2 px-3">
        <i class="bi bi-info-circle-fill text-info fs-5"></i>
        <div class="small text-muted">
            <strong class="text-dark">View-Only Mode:</strong> Inward QR scanning, receiving, and cross-check verification are restricted to authorized personnel.
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- 3. VIEW MODE SELECTION TABS (LIST VIEW VS BATCH CARDS VIEW) -->
    <!-- ========================================================================= -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-2 p-md-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-bold text-dark small text-uppercase d-none d-sm-inline"><i class="bi bi-layout-split me-1 text-primary"></i>View Mode:</span>
                    <ul class="nav nav-pills custom-inward-pills" id="inwardViewTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active d-flex align-items-center gap-2" id="tab-list-btn" data-bs-toggle="pill" data-bs-target="#tab-list-view" type="button" role="tab" aria-controls="tab-list-view" aria-selected="true">
                                <i class="bi bi-list-task fs-6"></i>
                                <span>List / Ledger View</span>
                                <span class="badge bg-secondary"><?= count($batches) ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link d-flex align-items-center gap-2" id="tab-cutting-outwards-btn" data-bs-toggle="pill" data-bs-target="#tab-cutting-outwards" type="button" role="tab" aria-controls="tab-cutting-outwards" aria-selected="false">
                                <i class="bi bi-scissors fs-6"></i>
                                <span>Cutting Outward Inward</span>
                                <?php if (($pendingCuttingOutwardsCount ?? 0) > 0): ?>
                                    <span class="badge bg-warning text-dark"><?= (int)$pendingCuttingOutwardsCount ?> Pending</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= count($incomingCuttingOutwards ?? []) ?></span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link d-flex align-items-center gap-2" id="tab-damage-outwards-btn" data-bs-toggle="pill" data-bs-target="#tab-damage-outwards" type="button" role="tab" aria-controls="tab-damage-outwards" aria-selected="false">
                                <i class="bi bi-exclamation-octagon fs-6"></i>
                                <span>Damage Outward Inward</span>
                                <?php if (($pendingDamageOutwardsCount ?? 0) > 0): ?>
                                    <span class="badge bg-danger"><?= (int)$pendingDamageOutwardsCount ?> Pending</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= count($incomingDamageOutwards ?? []) ?></span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link d-flex align-items-center gap-2" id="tab-asset-outwards-btn" data-bs-toggle="pill" data-bs-target="#tab-asset-outwards" type="button" role="tab" aria-controls="tab-asset-outwards" aria-selected="false">
                                <i class="bi bi-tools fs-6"></i>
                                <span>Assets Inward</span>
                                <?php if (($pendingAssetOutwardsCount ?? 0) > 0): ?>
                                    <span class="badge bg-info text-dark"><?= (int)$pendingAssetOutwardsCount ?> Pending</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= count($incomingAssetOutwards ?? []) ?></span>
                                <?php endif; ?>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 4. TAB CONTENTS -->
    <!-- ========================================================================= -->
    <div class="tab-content" id="inwardViewTabsContent">

        <!-- --------------------------------------------------------------------- -->
        <!-- TAB 1: LIST / LEDGER VIEW -->
        <!-- --------------------------------------------------------------------- -->
        <div class="tab-pane fade show active" id="tab-list-view" role="tabpanel" aria-labelledby="tab-list-btn">
            
            <!-- Filters Card (Fully Responsive Grid Layout) -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-3">
                    <form method="GET" action="<?= url('production/inwards') ?>" class="row g-2 align-items-end">
                        <!-- Search Filter -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-muted mb-1">Search Filter</label>
                            <div class="input-group input-group-sm" id="inwardSearchGroup">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                                <input type="text" name="search" id="mainInwardSearch" class="form-control form-control-sm" placeholder="Search batch, unit, vehicle..." value="<?= e($search ?? '') ?>" autocomplete="off">
                            </div>
                        </div>

                        <!-- Inward Status -->
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Inward Status</label>
                            <select name="status" id="inwardStatusSelect" class="form-select form-select-sm">
                                <option value="">All Statuses</option>
                                <option value="DISPATCHED" <?= ($status ?? '') === 'DISPATCHED' ? 'selected' : '' ?>>DISPATCHED (Awaiting GRN)</option>
                                <option value="RECEIVED" <?= ($status ?? '') === 'RECEIVED' ? 'selected' : '' ?>>RECEIVED (Stocked)</option>
                            </select>
                        </div>

                        <!-- Action Buttons -->
                        <div class="col-12 col-md-3">
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <button type="submit" class="btn btn-primary" title="Apply Filter"><i class="bi bi-funnel-fill"></i> <span class="d-md-none d-lg-inline">Filter</span></button>
                                <a href="<?= url('production/inwards') ?>" class="btn btn-outline-secondary" title="Reset Filters"><i class="bi bi-arrow-clockwise"></i> <span class="d-md-none d-lg-inline">Reset</span></a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Batches Table Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h6 class="card-title mb-0 fw-bold text-dark"><i class="bi bi-table me-2 text-primary"></i>All Inward Batches Detailed Ledger</h6>
                       
                    </div>
                    <span class="badge bg-light text-dark border font-monospace fs-8" id="inwardShowingCountBadge">Showing <?= count($batches) ?> Dispatches</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($batches)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox fs-1 text-muted d-block mb-3"></i>
                            <h5 class="text-muted">No Inward Batches Found</h5>
                            <p class="text-muted small">Finished production batches will appear here once dispatched from manufacturing units.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="inwardBatchesTable" style="min-width: 800px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Batch</th>
                                        <th>Program &amp; Product</th>
                                        <th>Source Unit &rarr; Destination</th>
                                        <th>Quantity &amp; Boxes</th>
                                        <th>Dispatch Date &amp; Vehicle</th>
                                        <th>Status</th>
                                        <th>Concern</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($batches as $b): ?>
                                        <?php
                                        $itemsList = $b['items'] ?? ($batchItemsMap[$b['id']] ?? []);
                                        $skuSearchTerms = implode(' ', array_map(function ($i) {
                                            return ($i['sku'] ?? '') . ' ' . ($i['size_name'] ?? '') . ' ' . ($i['color_name'] ?? '');
                                        }, $itemsList));
                                        $rowSearchPayload = strtolower(e($b['batch_number'] . ' ' . ($b['outward_number'] ?? '') . ' ' . $b['product_name'] . ' ' . $b['program_number'] . ' ' . ($b['warehouse_name'] ?? '') . ' ' . ($b['warehouse_code'] ?? '') . ' ' . ($b['production_unit_name'] ?? '') . ' ' . ($b['production_unit_code'] ?? '') . ' ' . ($b['vehicle_number'] ?? '') . ' ' . ($b['driver_name'] ?? '') . ' ' . $skuSearchTerms));
                                        ?>
                                        <tr id="row-batch-<?= $b['id'] ?>" class="inward-batch-row"
                                            data-search="<?= $rowSearchPayload ?>"
                                            data-unit-id="<?= e($b['outward_unit_id'] ?? $b['program_unit_id'] ?? '') ?>"
                                            data-warehouse-id="<?= e($b['destination_warehouse_id'] ?? '') ?>"
                                            data-status="<?= e($b['status']) ?>">
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <button type="button" class="btn btn-sm btn-light border p-1 btn-show-qr" data-code="<?= e($b['batch_number']) ?>" data-product="<?= e($b['product_name']) ?>" title="Show QR Code">
                                                        <i class="bi bi-qr-code text-primary fs-5"></i>
                                                    </button>
                                                    <div>
                                                        <span class="fw-bold font-monospace text-primary"><?= e($b['batch_number']) ?></span>
                                                        <?php if (!empty($b['outward_number'])): ?>
                                                            <br><span class="badge bg-light text-dark border"><i class="bi bi-truck me-1"></i><?= e($b['outward_number']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-dark"><?= e($b['product_name']) ?></span>
                                                <br><small class="text-muted">Prog: <?= e($b['program_number']) ?></small>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column gap-1">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <span class="small fw-semibold text-dark"><i class="bi bi-gear-wide-connected text-warning me-1"></i>From: <?= e($b['production_unit_name']) ?></span>
                                                        <span class="badge bg-warning text-dark border border-warning border-opacity-50 font-monospace fs-8"><?= e($b['production_unit_code']) ?></span>
                                                    </div>
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <span class="small text-primary fw-semibold"><i class="bi bi-building text-primary me-1"></i>To: <?= e($b['warehouse_name']) ?></span>
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fs-8"><?= e($b['warehouse_code']) ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success fs-6"><?= formatCleanNumber($b['total_qty']) ?> pcs</span>
                                                <br><span class="badge bg-light text-dark border"><?= formatCleanNumber($b['box_count'] ?? 1) ?> Cartons</span>
                                            </td>
                                            <td>
                                                <?php if (!empty($b['dispatch_date'])): ?>
                                                    <small class="text-muted d-block"><?= date('d M Y, h:i A', strtotime($b['dispatch_date'])) ?></small>
                                                    <small class="text-secondary"><i class="bi bi-car-front me-1"></i><?= e($b['vehicle_number'] ?? 'Direct') ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted small">Pending dispatch</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $bTot = (int) $b['total_qty'];
                                                $bRec = (int) ($b['received_qty'] ?? 0);
                                                $bDmg = (int) ($b['damaged_qty'] ?? 0);
                                                $bMis = (int) ($b['missing_qty'] ?? max(0, $bTot - ($bRec + $bDmg)));
                                                $bIsPartial = ($b['status'] === 'RECEIVED' && $bMis > 0);
                                                $bIsFullyStocked = ($b['status'] === 'RECEIVED' && $bMis === 0);
                                                ?>
                                                <?php if ($b['status'] === 'DISPATCHED'): ?>
                                                    <span class="badge bg-warning text-dark batch-status-badge"><i class="bi bi-hourglass-split me-1"></i>Awaiting GRN</span>
                                                <?php elseif ($bIsFullyStocked): ?>
                                                    <span class="badge bg-success batch-status-badge"><i class="bi bi-check2-all me-1"></i>Received &amp; Stocked</span>
                                                <?php elseif ($bIsPartial): ?>
                                                    <span class="badge bg-warning text-dark border border-warning batch-status-badge"><i class="bi bi-exclamation-triangle me-1"></i>Partial (<?= $bMis ?> Short)</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary batch-status-badge"><?= e($b['status']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= renderConcernBadge($b) ?></td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-2">
                                                    <button type="button" class="btn btn-sm btn-outline-success" onclick='openIoImageModal("inward", "production", <?= (int)$b["id"] ?>, <?= json_encode($b["batch_number"] ?? ("INW #" . $b["id"])) ?>)' title="Images &amp; Audit">
                                                        <i class="bi bi-image"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info btn-batch-history" data-batch-id="<?= $b['id'] ?>" data-batch-number="<?= e($b['batch_number']) ?>" title="Batch History &amp; Traceability Logs">
                                                        <i class="bi bi-clock-history"></i>
                                                    </button>
                                                    <?php if ($b['status'] === 'RECEIVED' && hasPermission('inward', 'delete')): ?>
                                                        <form method="POST" action="<?= url('allmodules/inwards/delete/' . $b['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Delete this inward and reverse the credited stock? This will restore the batch to Awaiting GRN.');">
                                                            <?= CSRF::field() ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Inward" aria-label="Delete Inward">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary" title="No inward receipt to delete yet" aria-label="No inward receipt to delete yet" disabled>
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <a href="<?= url('warehouse/inward/view/' . $b['id']) ?>" class="btn btn-sm <?= ($canVerify && ($b['status'] === 'DISPATCHED' || $bIsPartial)) ? ($bIsPartial ? 'btn-warning text-dark fw-bold' : 'btn-primary fw-semibold') : 'btn-outline-primary' ?>">
                                                        <i class="bi <?= ($canVerify && ($b['status'] === 'DISPATCHED' || $bIsPartial)) ? 'bi-qr-code-scan' : 'bi-eye' ?> me-1"></i>
                                                        <?= ($canVerify && ($b['status'] === 'DISPATCHED' || $bIsPartial)) ? 'Inward' : 'View Inward' ?>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- --------------------------------------------------------------------- -->
        <!-- TAB 3: CUTTING OUTWARD INWARD (FROM OTHER CONCERNS) -->
        <!-- --------------------------------------------------------------------- -->
        <div class="tab-pane fade" id="tab-cutting-outwards" role="tabpanel" aria-labelledby="tab-cutting-outwards-btn">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h5 class="mb-0 fw-bold"><i class="bi bi-scissors me-2 text-primary"></i>Incoming Cutting Outwards</h5>
                        <small class="text-muted">Cutting batches outwarded from other concerns to this concern.</small>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="input-group input-group-sm" style="width: 260px;">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                            <input type="text" id="cuttingOutwardSearchInput" class="form-control" placeholder="Search outward #, batch, concern..." autocomplete="off" oninput="filterOutwardInwardTable('cuttingOutwardSearchInput', 'cuttingOutwardInwardTbody')">
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2">
                            <?= count($incomingCuttingOutwards ?? []) ?> Outward(s)
                        </span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Outward #</th>
                                <th>Date</th>
                                <th>From Concern</th>
                                <th>Cutting Batches</th>
                                <th class="text-end">Total Cut Qty</th>
                                <th>Vehicle / Driver</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="cuttingOutwardInwardTbody">
                            <?php if (empty($incomingCuttingOutwards)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-scissors fs-2 d-block mb-2 text-secondary"></i>
                                        No incoming cutting outwards for this concern.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $canReceiveOutward = $canVerify || hasPermission('inward', 'create') || hasPermission('inward', 'edit'); ?>
                                <?php foreach ($incomingCuttingOutwards as $co): ?>
                                    <?php $isRec = ($co['inward_status'] ?? 'PENDING') === 'RECEIVED'; ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold font-monospace text-primary"><?= e($co['outward_number']) ?></div>
                                            <?php if (!empty($co['notes'])): ?>
                                                <small class="text-muted"><?= e($co['notes']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e(date('d M Y', strtotime($co['outward_date']))) ?></td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info-emphasis border">
                                                <?= e($co['source_concern_name']) ?><?= !empty($co['source_concern_code']) ? ' (' . e($co['source_concern_code']) . ')' : '' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($co['items'])): ?>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php foreach ($co['items'] as $ci): ?>
                                                        <span class="badge bg-light text-dark border font-monospace">
                                                            <?= e($ci['batch_number']) ?> (<?= formatCleanNumber((int)$ci['cut_qty']) ?> pcs)
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted"><?= (int)($co['total_batches'] ?? 0) ?> batch(es)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end fw-bold text-success"><?= formatCleanNumber((int)($co['total_cut_qty'] ?? 0)) ?> pcs</td>
                                        <td><?= e(trim(($co['vehicle_number'] ?? '') . ' ' . ($co['driver_name'] ?? '')) ?: '—') ?></td>
                                        <td>
                                            <?php if ($isRec): ?>
                                                <span class="badge bg-success">RECEIVED</span>
                                                <span class="badge bg-warning text-dark">PENDING</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-nowrap">
                                                <?php if (!$isRec && $canReceiveOutward): ?>
                                                    <form method="POST" action="<?= url('allmodules/inwards/cutting-outward/receive/' . $co['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Receive Cutting Outward <?= e($co['outward_number']) ?> into Inward?');">
                                                        <?= CSRF::field() ?>
                                                        <button type="submit" class="btn btn-sm btn-success fw-semibold" title="Receive Cutting Outward">
                                                            <i class="bi bi-check2-circle me-1"></i>Receive
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'view')): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info" title="View Details"
                                                            data-type="Cutting Outward"
                                                            data-number="<?= e($co['outward_number']) ?>"
                                                            data-date="<?= !empty($co['outward_date']) ? e(date('d M Y', strtotime($co['outward_date']))) : '—' ?>"
                                                            data-from="<?= e(($co['from_concern_name'] ?? 'Concern') . (!empty($co['from_concern_code']) ? ' (' . $co['from_concern_code'] . ')' : '')) ?>"
                                                            data-items="<?= e($co['batches_summary'] ?? '—') ?>"
                                                            data-count="<?= (int)($co['total_batches'] ?? 0) ?> batch(es) / <?= formatCleanNumber((int)($co['total_cut_qty'] ?? 0)) ?> pcs"
                                                            data-vehicle="<?= e($co['vehicle_number'] ?? '') ?>"
                                                            data-driver="<?= e($co['driver_name'] ?? '') ?>"
                                                            data-notes="<?= e($co['notes'] ?? '') ?>"
                                                            data-status="<?= $isRec ? 'RECEIVED' : 'PENDING' ?>"
                                                            data-received-at="<?= !empty($co['inwarded_at']) ? e(date('d M Y H:i', strtotime($co['inwarded_at']))) : '—' ?>"
                                                            onclick="openOutwardInwardViewModal(this)">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'edit')): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-success" title="Images &amp; Audit"
                                                            onclick='openIoImageModal("inward", "cutting", <?= (int)$co["id"] ?>, <?= json_encode($co["outward_number"] ?? ("CUT #" . $co["id"])) ?>)'>
                                                        <i class="bi bi-image"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit Inward Details"
                                                            data-action="<?= url('allmodules/inwards/cutting-outward/update/' . $co['id']) ?>"
                                                            data-title="Edit Cutting Outward — <?= e($co['outward_number']) ?>"
                                                            data-vehicle="<?= e($co['vehicle_number'] ?? '') ?>"
                                                            data-driver="<?= e($co['driver_name'] ?? '') ?>"
                                                            data-notes="<?= e($co['notes'] ?? '') ?>"
                                                            onclick="openOutwardInwardEditModal(this)">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'delete')): ?>
                                                    <form method="POST" action="<?= url('allmodules/inwards/cutting-outward/delete/' . $co['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Delete Cutting Outward <?= e($co['outward_number']) ?>? Any inwarded cutting batches will also be removed.');">
                                                        <?= CSRF::field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Outward Inward">
                                                            <i class="bi bi-trash"></i>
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
        </div>

        <!-- --------------------------------------------------------------------- -->
        <!-- TAB 4: DAMAGE OUTWARD INWARD (FROM OTHER CONCERNS) -->
        <!-- --------------------------------------------------------------------- -->
        <div class="tab-pane fade" id="tab-damage-outwards" role="tabpanel" aria-labelledby="tab-damage-outwards-btn">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h5 class="mb-0 fw-bold"><i class="bi bi-exclamation-octagon me-2 text-danger"></i>Incoming Damage Outwards</h5>
                        <small class="text-muted">Damaged items outwarded from other concerns to this concern.</small>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="input-group input-group-sm" style="width: 260px;">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                            <input type="text" id="damageOutwardSearchInput" class="form-control" placeholder="Search outward #, damage #, product..." autocomplete="off" oninput="filterOutwardInwardTable('damageOutwardSearchInput', 'damageOutwardInwardTbody')">
                        </div>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-2">
                            <?= count($incomingDamageOutwards ?? []) ?> Outward(s)
                        </span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Outward #</th>
                                <th>Date</th>
                                <th>From Concern</th>
                                <th>Damaged Items</th>
                                <th class="text-center">Count</th>
                                <th>Vehicle / Driver</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="damageOutwardInwardTbody">
                            <?php if (empty($incomingDamageOutwards)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-exclamation-octagon fs-2 d-block mb-2 text-secondary"></i>
                                        No incoming damage outwards for this concern.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $canReceiveOutward = $canVerify || hasPermission('inward', 'create') || hasPermission('inward', 'edit'); ?>
                                <?php foreach ($incomingDamageOutwards as $do): ?>
                                    <?php
                                        $isRec = ($do['inward_status'] ?? 'PENDING') === 'RECEIVED';
                                        $primaryPhoto = trim((string)($do['photo_url'] ?? ''));
                                        $itemPhotos = is_array($do['item_photos'] ?? null) ? $do['item_photos'] : [];
                                        $hasAnyPhoto = ($primaryPhoto !== '' || !empty($itemPhotos));
                                        $itemPhotosJson = json_encode($itemPhotos, JSON_UNESCAPED_SLASHES) ?: '[]';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold font-monospace text-primary"><?= e($do['outward_number']) ?></div>
                                            <?php if (!empty($do['notes'])): ?>
                                                <small class="text-muted"><?= e($do['notes']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e(date('d M Y', strtotime($do['outward_date']))) ?></td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info-emphasis border">
                                                <?= e($do['source_concern_name']) ?><?= !empty($do['source_concern_code']) ? ' (' . e($do['source_concern_code']) . ')' : '' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($do['items'])): ?>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php foreach ($do['items'] as $di): ?>
                                                        <?php $qtyWt = ((int)$di['damaged_quantity'] > 0) ? ((int)$di['damaged_quantity'] . ' pcs') : (formatCleanNumber((float)$di['damaged_weight'], 2) . ' kg'); ?>
                                                        <span class="badge bg-light text-dark border font-monospace">
                                                            <?= e($di['damage_number']) ?> &bull; <?= e($di['product_name']) ?> (<?= e($qtyWt) ?>)
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted"><?= (int)($do['total_items'] ?? 0) ?> item(s)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center fw-bold"><?= (int)($do['total_items'] ?? 0) ?></td>
                                        <td><?= e(trim(($do['vehicle_number'] ?? '') . ' ' . ($do['driver_name'] ?? '')) ?: '—') ?></td>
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
                                                <?php if (!$isRec && $canReceiveOutward): ?>
                                                    <form method="POST" action="<?= url('allmodules/inwards/damage-outward/receive/' . $do['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Receive Damage Outward <?= e($do['outward_number']) ?> into Inward?');">
                                                        <?= CSRF::field() ?>
                                                        <button type="submit" class="btn btn-sm btn-success fw-semibold" title="Receive Damage Outward">
                                                            <i class="bi bi-check2-circle me-1"></i>Receive
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($hasAnyPhoto && (hasPermission('inward', 'view') || $canReceiveOutward)): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" title="View Uploaded Image"
                                                            data-title="Damage Outward — <?= e($do['outward_number']) ?>"
                                                            data-photo="<?= e($primaryPhoto) ?>"
                                                            data-items-photos="<?= e($itemPhotosJson) ?>"
                                                            onclick="openDamageOutwardImageModal(this)">
                                                        <i class="bi bi-image me-1"></i>View Image
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'view')): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info" title="View Details"
                                                            data-type="Damage Outward"
                                                            data-number="<?= e($do['outward_number']) ?>"
                                                            data-date="<?= !empty($do['outward_date']) ? e(date('d M Y', strtotime($do['outward_date']))) : '—' ?>"
                                                            data-from="<?= e(($do['source_concern_name'] ?? 'Concern') . (!empty($do['source_concern_code']) ? ' (' . $do['source_concern_code'] . ')' : '')) ?>"
                                                            data-items="<?= e(!empty($do['items_summary']) ? $do['items_summary'] : '—') ?>"
                                                            data-count="<?= (int)($do['total_items'] ?? 0) ?> item(s)"
                                                            data-vehicle="<?= e($do['vehicle_number'] ?? '') ?>"
                                                            data-driver="<?= e($do['driver_name'] ?? '') ?>"
                                                            data-notes="<?= e($do['notes'] ?? '') ?>"
                                                            data-status="<?= $isRec ? 'RECEIVED' : 'PENDING' ?>"
                                                            data-received-at="<?= !empty($do['inwarded_at']) ? e(date('d M Y H:i', strtotime($do['inwarded_at']))) : '—' ?>"
                                                            data-photo="<?= e($primaryPhoto) ?>"
                                                            data-items-photos="<?= e($itemPhotosJson) ?>"
                                                            onclick="openOutwardInwardViewModal(this)">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'edit')): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-success" title="Images &amp; Audit"
                                                            onclick='openIoImageModal("inward", "damage", <?= (int)$do["id"] ?>, <?= json_encode($do["outward_number"] ?? ("DMG #" . $do["id"])) ?>)'>
                                                        <i class="bi bi-image"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit Inward Details"
                                                            data-action="<?= url('allmodules/inwards/damage-outward/update/' . $do['id']) ?>"
                                                            data-title="Edit Damage Outward — <?= e($do['outward_number']) ?>"
                                                            data-vehicle="<?= e($do['vehicle_number'] ?? '') ?>"
                                                            data-driver="<?= e($do['driver_name'] ?? '') ?>"
                                                            data-notes="<?= e($do['notes'] ?? '') ?>"
                                                            onclick="openOutwardInwardEditModal(this)">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'delete')): ?>
                                                    <form method="POST" action="<?= url('allmodules/inwards/damage-outward/delete/' . $do['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Delete Damage Outward <?= e($do['outward_number']) ?>? Any inwarded damage records will also be removed.');">
                                                        <?= CSRF::field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Outward Inward">
                                                            <i class="bi bi-trash"></i>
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
        </div>

        <!-- --------------------------------------------------------------------- -->
        <!-- TAB 4: ASSETS INWARD (CONCERN ASSET TRANSFERS)                        -->
        <!-- --------------------------------------------------------------------- -->
        <div class="tab-pane fade" id="tab-asset-outwards" role="tabpanel" aria-labelledby="tab-asset-outwards-btn">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="card-title mb-0 fw-bold"><i class="bi bi-tools me-2 text-primary"></i>Incoming Asset Transfers</h5>
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($incomingAssetOutwards ?? []) ?> Transfer(s)</span>
                    </div>
                    <div class="input-group input-group-sm" style="max-width: 280px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control" id="assetOutwardInwardSearch" placeholder="Search transfer #, concern, asset..." oninput="filterOutwardInwardTable('assetOutwardInwardSearch','assetOutwardInwardTbody')">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th>Transfer #</th>
                                <th>Date</th>
                                <th>From Concern</th>
                                <th>Transferred Assets</th>
                                <th class="text-center">Count</th>
                                <th>Vehicle / Driver</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="assetOutwardInwardTbody">
                            <?php if (empty($incomingAssetOutwards)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-tools fs-2 d-block mb-2 text-secondary"></i>
                                        No incoming asset transfers for this concern.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $canReceiveAssetOutward = $canVerify || hasPermission('inward', 'create') || hasPermission('inward', 'edit'); ?>
                                <?php foreach ($incomingAssetOutwards as $ao): ?>
                                    <?php $isAoRec = ($ao['inward_status'] ?? 'PENDING') === 'RECEIVED'; ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold font-monospace text-primary"><?= e($ao['outward_number']) ?></div>
                                            <?php if (!empty($ao['notes'])): ?>
                                                <small class="text-muted"><?= e($ao['notes']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e(date('d M Y', strtotime($ao['outward_date']))) ?></td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info-emphasis border">
                                                <?= e($ao['source_concern_name']) ?><?= !empty($ao['source_concern_code']) ? ' (' . e($ao['source_concern_code']) . ')' : '' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($ao['items'])): ?>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php foreach ($ao['items'] as $ai): ?>
                                                        <span class="badge bg-light text-dark border font-monospace">
                                                            <?= e($ai['asset_code']) ?> &bull; <?= e($ai['asset_name']) ?> (<?= formatCurrency((float)($ai['book_value'] ?? 0)) ?>)
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted"><?= (int)($ao['total_assets'] ?? 0) ?> asset(s)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center fw-bold">
                                            <?= (int)($ao['total_assets'] ?? 0) ?>
                                            <div class="text-muted fw-normal" style="font-size: 0.72rem;"><?= formatCurrency((float)($ao['total_book_value'] ?? 0)) ?></div>
                                        </td>
                                        <td><?= e(trim(($ao['vehicle_number'] ?? '') . ' ' . ($ao['driver_name'] ?? '')) ?: '—') ?></td>
                                        <td>
                                            <?php if ($isAoRec): ?>
                                                <span class="badge bg-success">RECEIVED</span>
                                                <?php if (!empty($ao['inwarded_at'])): ?>
                                                    <div class="text-muted" style="font-size: 0.72rem;"><?= e(date('d M Y H:i', strtotime($ao['inwarded_at']))) ?></div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">PENDING</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-nowrap">
                                                <?php if (!$isAoRec && $canReceiveAssetOutward): ?>
                                                    <form method="POST" action="<?= url('allmodules/inwards/asset-outward/receive/' . $ao['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Receive Asset Transfer <?= e($ao['outward_number']) ?> into this concern\'s Asset Register?');">
                                                        <?= CSRF::field() ?>
                                                        <button type="submit" class="btn btn-sm btn-success fw-semibold" title="Receive into Asset Register">
                                                            <i class="bi bi-check2-circle me-1"></i>Receive
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'view')): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info" title="View Details"
                                                            data-type="Asset Transfer"
                                                            data-number="<?= e($ao['outward_number']) ?>"
                                                            data-date="<?= !empty($ao['outward_date']) ? e(date('d M Y', strtotime($ao['outward_date']))) : '—' ?>"
                                                            data-from="<?= e(($ao['source_concern_name'] ?? 'Concern') . (!empty($ao['source_concern_code']) ? ' (' . $ao['source_concern_code'] . ')' : '')) ?>"
                                                            data-items="<?= e(!empty($ao['items_summary']) ? $ao['items_summary'] : '—') ?>"
                                                            data-items-json="<?= e(json_encode($ao['items'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                                                            data-count="<?= (int)($ao['total_assets'] ?? 0) ?> asset(s) (<?= formatCurrency((float)($ao['total_book_value'] ?? 0)) ?>)"
                                                            data-vehicle="<?= e($ao['vehicle_number'] ?? '') ?>"
                                                            data-driver="<?= e($ao['driver_name'] ?? '') ?>"
                                                            data-notes="<?= e($ao['notes'] ?? '') ?>"
                                                            data-status="<?= $isAoRec ? 'RECEIVED' : 'PENDING' ?>"
                                                            data-received-at="<?= !empty($ao['inwarded_at']) ? e(date('d M Y H:i', strtotime($ao['inwarded_at']))) : '—' ?>"
                                                            onclick="openOutwardInwardViewModal(this)">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'edit')): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-success" title="Images &amp; Audit"
                                                            onclick='openIoImageModal("inward", "asset", <?= (int)$ao["id"] ?>, <?= json_encode($ao["outward_number"] ?? ("AST #" . $ao["id"])) ?>)'>
                                                        <i class="bi bi-image"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit Inward Details"
                                                            data-action="<?= url('allmodules/inwards/asset-outward/update/' . $ao['id']) ?>"
                                                            data-title="Edit Asset Transfer — <?= e($ao['outward_number']) ?>"
                                                            data-vehicle="<?= e($ao['vehicle_number'] ?? '') ?>"
                                                            data-driver="<?= e($ao['driver_name'] ?? '') ?>"
                                                            data-notes="<?= e($ao['notes'] ?? '') ?>"
                                                            onclick="openOutwardInwardEditModal(this)">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (hasPermission('inward', 'delete')): ?>
                                                    <form method="POST" action="<?= url('allmodules/inwards/asset-outward/delete/' . $ao['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Delete Asset Transfer <?= e($ao['outward_number']) ?>? Linked assets will be restored to the source concern.');">
                                                        <?= CSRF::field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Asset Inward">
                                                            <i class="bi bi-trash"></i>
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
        </div>
    </div>

</div> <!-- /.inward-wrapper -->

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabParam = new URLSearchParams(window.location.search).get('tab');
    const tabBtnMap = {
        'cutting-outwards': 'tab-cutting-outwards-btn',
        'damage-outwards': 'tab-damage-outwards-btn',
        'asset-outwards': 'tab-asset-outwards-btn'
    };
    if (tabParam && tabBtnMap[tabParam] && typeof bootstrap !== 'undefined') {
        const btn = document.getElementById(tabBtnMap[tabParam]);
        if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
    }
});
function filterOutwardInwardTable(inputId, tbodyId) {
    const input = document.getElementById(inputId);
    const tbody = document.getElementById(tbodyId);
    if (!input || !tbody) return;
    const q = (input.value || '').trim().toLowerCase();
    const rows = Array.from(tbody.querySelectorAll('tr')).filter(r => !r.classList.contains('outward-no-match-row'));
    let visible = 0;
    rows.forEach(row => {
        if (row.querySelector('td[colspan]')) return;
        const text = (row.textContent || '').toLowerCase();
        const show = !q || text.includes(q);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    let noMatch = tbody.querySelector('.outward-no-match-row');
    if (rows.length > 0 && visible === 0 && q !== '') {
        if (!noMatch) {
            noMatch = document.createElement('tr');
            noMatch.className = 'outward-no-match-row';
            noMatch.innerHTML = '<td colspan="8" class="text-center py-4 text-muted"><i class="bi bi-search me-1"></i>No matching outward records found.</td>';
            tbody.appendChild(noMatch);
        }
        noMatch.style.display = '';
    } else if (noMatch) {
        noMatch.style.display = 'none';
    }
}

function openOutwardInwardViewModal(btn) {
    if (!btn) return;
    document.getElementById('oiViewTitle').textContent = (btn.dataset.type || 'Outward') + ' — ' + (btn.dataset.number || '');
    document.getElementById('oiViewDate').textContent = btn.dataset.date || '—';
    document.getElementById('oiViewFrom').textContent = btn.dataset.from || '—';
    document.getElementById('oiViewStatus').textContent = btn.dataset.status || 'PENDING';
    document.getElementById('oiViewReceivedAt').textContent = btn.dataset.receivedAt || '—';
    document.getElementById('oiViewCount').textContent = btn.dataset.count || '—';
    document.getElementById('oiViewVehicle').textContent = [btn.dataset.vehicle, btn.dataset.driver].filter(Boolean).join(' / ') || '—';
    const itemsEl = document.getElementById('oiViewItems');
    let parsedAssetItems = [];
    if (btn.dataset.itemsJson) {
        try { parsedAssetItems = JSON.parse(btn.dataset.itemsJson); } catch (e) { parsedAssetItems = []; }
    }
    if (Array.isArray(parsedAssetItems) && parsedAssetItems.length > 0) {
        const escHtml = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        itemsEl.innerHTML = '<div class="d-flex flex-column gap-2 mt-1">' + parsedAssetItems.map((it, idx) => {
            const code = escHtml(it.asset_code || '');
            const name = escHtml(it.asset_name || '');
            const qrVal = String(it.qr_code || it.asset_code || '');
            const qrCount = parseInt(it.qr_count || 1, 10) || 1;
            const val = Number(it.book_value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            let labelsHtml = '';
            if (it.asset_labels_json) {
                try {
                    const labels = JSON.parse(it.asset_labels_json);
                    if (Array.isArray(labels) && labels.length) {
                        labelsHtml = '<div class="mt-1 d-flex flex-wrap gap-1">' + labels.slice(0, 6).map(l => {
                            const lbl = typeof l === 'string' ? l : (l.label || l.code || '');
                            return lbl ? `<span class="badge bg-light text-dark border" style="font-size:0.7rem;">${escHtml(lbl)}</span>` : '';
                        }).join('') + (labels.length > 6 ? `<span class="badge bg-light text-muted border" style="font-size:0.7rem;">+${labels.length - 6} more</span>` : '') + '</div>';
                    }
                } catch (e) {}
            }
            const qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=72x72&data=' + encodeURIComponent(qrVal);
            return `<div class="d-flex align-items-center gap-3 p-2 border rounded bg-light-subtle">
                <div class="flex-shrink-0 bg-white p-1 border rounded" style="width:68px;height:68px;display:flex;align-items:center;justify-content:center;" id="oiAssetQrBox_${idx}">
                    <img src="${qrImgUrl}" alt="QR ${code}" style="width:60px;height:60px;object-fit:contain;" />
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold text-dark" style="font-size:0.88rem;">${code} <span class="text-muted fw-normal">•</span> ${name}</div>
                    <div class="text-muted" style="font-size:0.78rem;">Book Value: <strong class="text-dark">₹${val}</strong> &nbsp;|&nbsp; QR: <code>${escHtml(qrVal)}</code> &nbsp;|&nbsp; Units: <strong>${qrCount}</strong></div>
                    ${labelsHtml}
                </div>
            </div>`;
        }).join('') + '</div>';
    } else {
        itemsEl.textContent = btn.dataset.items || '—';
    }
    document.getElementById('oiViewNotes').textContent = btn.dataset.notes || '—';

    const photoSection = document.getElementById('oiViewPhotoSection');
    const photoBtn = document.getElementById('oiViewPhotoBtn');
    const photoThumb = document.getElementById('oiViewPhotoThumb');
    const mainPhoto = (btn.dataset.photo || '').trim();
    const rawItemsPhotos = btn.dataset.itemsPhotos || '[]';
    let parsedItemPhotos = [];
    try { parsedItemPhotos = JSON.parse(rawItemsPhotos); } catch (e) { parsedItemPhotos = []; }
    const firstValidPhoto = mainPhoto || (Array.isArray(parsedItemPhotos) && parsedItemPhotos.length ? (parsedItemPhotos[0].photo_url || '') : '');

    if (photoSection && photoBtn) {
        if (firstValidPhoto) {
            photoSection.classList.remove('d-none');
            photoBtn.dataset.title = (btn.dataset.type || 'Damage Outward') + ' — ' + (btn.dataset.number || '');
            photoBtn.dataset.photo = mainPhoto;
            photoBtn.dataset.itemsPhotos = rawItemsPhotos;
            if (photoThumb) {
                photoThumb.src = firstValidPhoto;
                photoThumb.classList.remove('d-none');
            }
        } else {
            photoSection.classList.add('d-none');
            if (photoThumb) {
                photoThumb.removeAttribute('src');
                photoThumb.classList.add('d-none');
            }
        }
    }

    const modalEl = document.getElementById('outwardInwardViewModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function openDamageOutwardImageModal(btn) {
    if (!btn) return;
    const titleEl = document.getElementById('doImgModalTitle');
    const bodyEl = document.getElementById('doImgModalBody');
    const openLink = document.getElementById('doImgOpenOriginal');
    if (!bodyEl) return;

    if (titleEl) {
        titleEl.textContent = btn.dataset.title || 'Damage Outward Uploaded Image';
    }
    bodyEl.innerHTML = '';

    const mainPhoto = (btn.dataset.photo || '').trim();
    let itemPhotos = [];
    try {
        itemPhotos = JSON.parse(btn.dataset.itemsPhotos || '[]');
        if (!Array.isArray(itemPhotos)) itemPhotos = [];
    } catch (e) {
        itemPhotos = [];
    }

    const isSafeUrl = (u) => /^(https?:\/\/|\/)/i.test(String(u || '').trim());
    let primaryLinkUrl = '';

    const appendPhotoCard = (heading, subLabel, url, isPrimary) => {
        if (!isSafeUrl(url)) return;
        if (!primaryLinkUrl) primaryLinkUrl = url;

        const card = document.createElement('div');
        card.className = isPrimary
            ? 'border rounded-3 p-3 bg-light-subtle mb-3'
            : 'border rounded-3 p-2 bg-white';

        const header = document.createElement('div');
        header.className = 'd-flex align-items-center justify-content-between gap-2 mb-2';
        const labelWrap = document.createElement('div');
        const strong = document.createElement('div');
        strong.className = 'fw-semibold small text-dark';
        strong.textContent = heading;
        labelWrap.appendChild(strong);
        if (subLabel) {
            const sub = document.createElement('div');
            sub.className = 'text-muted';
            sub.style.fontSize = '0.75rem';
            sub.textContent = subLabel;
            labelWrap.appendChild(sub);
        }
        const link = document.createElement('a');
        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.className = 'btn btn-sm btn-outline-primary';
        link.innerHTML = '<i class="bi bi-box-arrow-up-right me-1"></i>Open Full Size';
        header.appendChild(labelWrap);
        header.appendChild(link);
        card.appendChild(header);

        const imgWrap = document.createElement('div');
        imgWrap.className = 'text-center bg-white border rounded p-2';
        const img = document.createElement('img');
        img.src = url;
        img.alt = heading;
        img.className = 'img-fluid rounded';
        img.style.maxHeight = isPrimary ? '420px' : '240px';
        img.style.objectFit = 'contain';
        img.onerror = function () {
            imgWrap.innerHTML = '<div class="text-danger small py-3"><i class="bi bi-exclamation-triangle me-1"></i>Unable to load image preview. Use Open Full Size to inspect.</div>';
        };
        imgWrap.appendChild(img);
        card.appendChild(imgWrap);

        return card;
    };

    if (isSafeUrl(mainPhoto)) {
        const primaryCard = appendPhotoCard('Outward Dispatch Uploaded Image', 'Captured during Damage Outward dispatch', mainPhoto, true);
        if (primaryCard) bodyEl.appendChild(primaryCard);
    }

    const validItemPhotos = itemPhotos.filter((it) => it && isSafeUrl(it.photo_url));
    if (validItemPhotos.length > 0) {
        const sectionTitle = document.createElement('div');
        sectionTitle.className = 'fw-bold small text-uppercase text-muted mb-2 mt-2';
        sectionTitle.textContent = 'Linked Damaged Item Defect Photo(s)';
        bodyEl.appendChild(sectionTitle);

        const grid = document.createElement('div');
        grid.className = validItemPhotos.length > 1 ? 'row g-3' : '';
        validItemPhotos.forEach((it) => {
            const label = (it.damage_number ? it.damage_number + ' — ' : '') + (it.product_name || 'Damaged Item');
            const card = appendPhotoCard(label, 'Recorded on Damage Entry', it.photo_url, false);
            if (!card) return;
            if (validItemPhotos.length > 1) {
                const col = document.createElement('div');
                col.className = 'col-md-6';
                col.appendChild(card);
                grid.appendChild(col);
            } else {
                grid.appendChild(card);
            }
        });
        bodyEl.appendChild(grid);
    }

    if (!bodyEl.children.length) {
        bodyEl.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-image fs-2 d-block mb-2"></i>No uploaded image found for this Damage Outward.</div>';
    }

    if (openLink) {
        if (primaryLinkUrl) {
            openLink.href = primaryLinkUrl;
            openLink.classList.remove('d-none');
        } else {
            openLink.classList.add('d-none');
        }
    }

    const viewModalEl = document.getElementById('outwardInwardViewModal');
    if (viewModalEl && viewModalEl.classList.contains('show') && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(viewModalEl).hide();
    }

    const modalEl = document.getElementById('damageOutwardImageModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function openOutwardInwardEditModal(btn) {
    if (!btn) return;
    const form = document.getElementById('outwardInwardEditForm');
    if (form) form.action = btn.dataset.action || '';
    document.getElementById('oiEditTitle').textContent = btn.dataset.title || 'Edit Outward Inward';
    document.getElementById('oiEditVehicle').value = btn.dataset.vehicle || '';
    document.getElementById('oiEditDriver').value = btn.dataset.driver || '';
    document.getElementById('oiEditNotes').value = btn.dataset.notes || '';
    const modalEl = document.getElementById('outwardInwardEditModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}
</script>

<!-- Modal: View Outward Inward Details -->
<div class="modal fade" id="outwardInwardViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold mb-0" id="oiViewTitle">Outward Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 small">
                    <div class="col-6"><div class="text-muted">Date</div><div class="fw-semibold" id="oiViewDate">—</div></div>
                    <div class="col-6"><div class="text-muted">From Concern</div><div class="fw-semibold" id="oiViewFrom">—</div></div>
                    <div class="col-6"><div class="text-muted">Status</div><div class="fw-semibold" id="oiViewStatus">—</div></div>
                    <div class="col-6"><div class="text-muted">Received At</div><div class="fw-semibold" id="oiViewReceivedAt">—</div></div>
                    <div class="col-6"><div class="text-muted">Count</div><div class="fw-semibold" id="oiViewCount">—</div></div>
                    <div class="col-6"><div class="text-muted">Vehicle / Driver</div><div class="fw-semibold" id="oiViewVehicle">—</div></div>
                    <div class="col-12"><div class="text-muted">Items</div><div class="fw-semibold" id="oiViewItems">—</div></div>
                    <div class="col-12"><div class="text-muted">Notes</div><div class="text-dark" id="oiViewNotes">—</div></div>
                    <div class="col-12 d-none" id="oiViewPhotoSection">
                        <div class="text-muted mb-1">Uploaded Damage Outward Image</div>
                        <div class="d-flex align-items-center gap-3 p-2 border rounded bg-light-subtle">
                            <img id="oiViewPhotoThumb" src="" alt="Uploaded Image" class="rounded border d-none" style="width: 64px; height: 64px; object-fit: cover;">
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="oiViewPhotoBtn" onclick="openDamageOutwardImageModal(this)">
                                    <i class="bi bi-image me-1"></i>View Image
                                </button>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">Inspect full-size outward dispatch &amp; item defect images</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: View Damage Outward Uploaded Image -->
<div class="modal fade" id="damageOutwardImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="bi bi-image text-primary me-2"></i><span id="doImgModalTitle">Damage Outward Uploaded Image</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="doImgModalBody"></div>
            <div class="modal-footer border-top justify-content-between">
                <a href="#" target="_blank" rel="noopener noreferrer" id="doImgOpenOriginal" class="btn btn-sm btn-outline-primary d-none">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Open in New Tab
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Edit Outward Inward -->
<div class="modal fade" id="outwardInwardEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="outwardInwardEditForm" class="modal-content border-0 shadow">
            <?= CSRF::field() ?>
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold mb-0" id="oiEditTitle">Edit Outward Inward</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Vehicle Number</label>
                    <input type="text" name="vehicle_number" id="oiEditVehicle" class="form-control form-control-sm" placeholder="e.g. TN39CP0115">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Driver Name</label>
                    <input type="text" name="driver_name" id="oiEditDriver" class="form-control form-control-sm" placeholder="Driver name">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Notes</label>
                    <textarea name="notes" id="oiEditNotes" class="form-control form-control-sm" rows="3" placeholder="Remarks or inward notes..."></textarea>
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

<!-- ========================================================================= -->
<!-- MODAL: BATCH LIFECYCLE HISTORY & TRACEABILITY LOGS -->
<!-- ========================================================================= -->
<div class="modal fade" id="batchHistoryModal" tabindex="-1" aria-labelledby="batchHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history fs-4 text-warning"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="batchHistoryModalLabel">Batch Traceability &amp; Lifecycle Logs</h5>
                        <small class="text-white-50" id="batchHistorySubTitle">Complete manufacturing &amp; inward audit trail</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light" id="batchHistoryBody">
                <div class="text-center py-5" id="batchHistoryLoading">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-muted mt-2">Loading batch lifecycle &amp; production unit logs...</p>
                </div>
                <div id="batchHistoryContent" class="d-none">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>
            <div class="modal-footer bg-white">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: CAMERA QR SCANNER -->
<!-- ========================================================================= -->
<div class="modal fade" id="cameraScanModal" tabindex="-1" aria-labelledby="cameraScanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="cameraScanModalLabel">
                    <i class="bi bi-camera me-2 text-primary"></i> Live Camera QR Scanner
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="btnCloseCam"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div id="cameraReader" style="width: 100%; min-height: 250px; background:#000; border-radius: 8px;"></div>
                <div class="mt-3">
                    <small class="text-muted">Point your camera at the Batch or Outward QR code.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: SHOW QR CODE -->
<!-- ========================================================================= -->
<div class="modal fade" id="qrPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="qrModalTitle">Batch QR Code</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="modalQrCode" class="d-flex justify-content-center mb-3"></div>
                <div id="qrModalCodeText" class="font-monospace fw-bold fs-6 text-primary"></div>
                <small id="qrModalProductText" class="text-muted d-block mt-1"></small>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // =========================================================================
    // 1. TAB VIEW PERSISTENCE & SWITCHING
    // =========================================================================
    const TAB_STORAGE_KEY = 'grm_inward_view_mode';
    const listTabBtn = document.getElementById('tab-list-btn');
    const cardsTabBtn = document.getElementById('tab-cards-btn');

    function activateTab(tabName) {
        if (tabName === 'cards' && cardsTabBtn) {
            const tab = bootstrap.Tab.getInstance(cardsTabBtn) || new bootstrap.Tab(cardsTabBtn);
            tab.show();
        } else if (listTabBtn) {
            const tab = bootstrap.Tab.getInstance(listTabBtn) || new bootstrap.Tab(listTabBtn);
            tab.show();
        }
    }

    // Check URL hash first, then localStorage
    const hash = window.location.hash;
    if (hash === '#tab-cards-view' || hash === '#cards') {
        activateTab('cards');
    } else if (hash === '#tab-list-view' || hash === '#list') {
        activateTab('list');
    } else {
        const savedTab = localStorage.getItem(TAB_STORAGE_KEY) || 'list';
        activateTab(savedTab);
    }

    if (listTabBtn) {
        listTabBtn.addEventListener('shown.bs.tab', function() {
            localStorage.setItem(TAB_STORAGE_KEY, 'list');
        });
    }
    if (cardsTabBtn) {
        cardsTabBtn.addEventListener('shown.bs.tab', function() {
            localStorage.setItem(TAB_STORAGE_KEY, 'cards');
        });
    }

    // =========================================================================
    // 2. LIVE QR SCANNER PROCESSING
    // =========================================================================
    const qrInput = document.getElementById('qrInput');
    const btnSubmit = document.getElementById('btnScanSubmit');
    const autoSwitch = document.getElementById('autoReceiveSwitch');
    const switchHelp = document.getElementById('switchHelpText');
    const feedbackBox = document.getElementById('scanFeedback');
    let html5QrScanner = null;

    // Toggle switch text
    if (autoSwitch && switchHelp) {
        autoSwitch.addEventListener('change', function() {
            if (this.checked) {
                switchHelp.innerHTML = '<strong class="text-success">ON:</strong> Auto-credits inventory on scan.';
            } else {
                switchHelp.innerHTML = '<strong class="text-warning text-dark">OFF:</strong> Manual review mode before stock update.';
            }
        });
    }

    // Handle QR Input Enter key (for barcode/QR handheld guns)
    if (qrInput) {
        qrInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                processScannedCode(qrInput.value);
            }
        });
    }

    if (btnSubmit) {
        btnSubmit.addEventListener('click', function() {
            processScannedCode(qrInput ? qrInput.value : '');
        });
    }

    function processScannedCode(code) {
        code = (code || '').trim();
        if (!code) {
            showFeedback('warning', 'Please enter or scan a valid QR code.');
            return;
        }

        const isAuto = autoSwitch ? autoSwitch.checked : true;
        const whSelect = document.getElementById('scanWarehouseId');
        const selectedWh = whSelect ? whSelect.value : '';

        showFeedback('info', '<div class="spinner-border spinner-border-sm me-2"></div> Processing QR Code: <strong>' + escapeHtml(code) + '</strong>...');

        const formData = new FormData();
        formData.append('qr_code', code);
        formData.append('warehouse_id', selectedWh);
        formData.append('auto_receive', isAuto ? '1' : '0');
        formData.append('_csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');

        fetch('<?= url('api/warehouse/inward/scan') ?>', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                playAudioBeep(false);
                showFeedback('danger', '<i class="bi bi-exclamation-triangle-fill me-2"></i> ' + (data.message || 'Batch not found.'));
                return;
            }

            const batch = data.data.batch;
            const whText = batch.warehouse_name ? `<span class="badge bg-primary fs-7"><i class="bi bi-building me-1"></i>Credited to: ${escapeHtml(batch.warehouse_name)} ${batch.warehouse_code ? '(' + escapeHtml(batch.warehouse_code) + ')' : ''}</span>` : '';

            if (data.data.already_received) {
                playAudioBeep(false);
                showFeedback('warning', '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2"><div><i class="bi bi-exclamation-octagon-fill me-2 fs-5 text-warning"></i> <strong>ALREADY INWARDED:</strong> ' + escapeHtml(data.message) + ' ' + whText + '</div> <a href="' + data.data.viewUrl + '" class="btn btn-sm btn-outline-dark ms-2">View Inward</a></div>');
            } else if (data.data.credited) {
                playAudioBeep(true);
                // Auto-received!
                showFeedback('success', '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2"><div><i class="bi bi-check-circle-fill me-2 fs-5"></i> <strong>SUCCESS!</strong> ' + escapeHtml(data.message) + ' <div class="mt-1">' + whText + ' <span class="badge bg-dark font-monospace fs-7 ms-1">Batch #' + escapeHtml(batch.batch_number) + '</span> <span class="badge bg-success font-monospace fs-7 ms-1">' + (batch.total_qty || 0) + ' pcs</span></div></div> <a href="' + data.data.viewUrl + '" class="btn btn-sm btn-dark ms-2">View Inward</a></div>');
                // Update row in table if present
                const row = document.getElementById('row-batch-' + batch.id);
                if (row) {
                    const badge = row.querySelector('.batch-status-badge');
                    if (badge) {
                        badge.className = 'badge bg-success batch-status-badge';
                        badge.innerHTML = '<i class="bi bi-check2-all me-1"></i>Received &amp; Stocked';
                    }
                }
            } else {
                // Manual mode: Redirect or prompt view
                showFeedback('info', '<i class="bi bi-eye-fill me-2"></i> Batch <strong>' + escapeHtml(batch.batch_number) + '</strong> found (' + (batch.total_qty || 0) + ' pcs). Destination: ' + whText + ' <a href="' + data.data.viewUrl + '" class="btn btn-sm btn-success ms-2">Inspect &amp; Inward Now &rarr;</a>');
                setTimeout(() => {
                    window.location.href = data.data.viewUrl;
                }, 800);
            }

            if (qrInput) {
                qrInput.value = '';
                qrInput.focus();
            }
        })
        .catch(err => {
            playAudioBeep(false);
            showFeedback('danger', 'Server communication error: ' + err.message);
        });
    }

    function showFeedback(type, html) {
        if (!feedbackBox) return;
        feedbackBox.className = 'mt-3 alert alert-' + type + ' d-flex align-items-center justify-content-between';
        feedbackBox.innerHTML = '<div>' + html + '</div><button type="button" class="btn-close" onclick="this.parentElement.classList.add(\'d-none\')"></button>';
        feedbackBox.classList.remove('d-none');
    }

    // Audio Beep generator using Web Audio API
    function playAudioBeep(isSuccess) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.value = isSuccess ? 880 : 330;
            gain.gain.value = 0.15;
            osc.start();
            setTimeout(() => { osc.stop(); ctx.close(); }, isSuccess ? 120 : 300);
        } catch(e) {}
    }

    // Camera QR Scanner Modal
    const camModal = document.getElementById('cameraScanModal');
    if (camModal) {
        camModal.addEventListener('shown.bs.modal', function() {
            if (!html5QrScanner && typeof Html5QrcodeScanner !== 'undefined') {
                html5QrScanner = new Html5QrcodeScanner("cameraReader", { fps: 10, qrbox: 250 });
                html5QrScanner.render(function(decodedText) {
                    bootstrap.Modal.getInstance(camModal).hide();
                    processScannedCode(decodedText);
                }, function(err) {});
            }
        });

        camModal.addEventListener('hidden.bs.modal', function() {
            if (html5QrScanner) {
                try { html5QrScanner.clear(); } catch(e){}
                html5QrScanner = null;
            }
        });
    }

    // View QR Modal
    document.querySelectorAll('.btn-show-qr').forEach(btn => {
        btn.addEventListener('click', function() {
            const code = this.dataset.code;
            const product = this.dataset.product;
            const modalEl = document.getElementById('qrPreviewModal');
            document.getElementById('modalQrCode').innerHTML = '';
            document.getElementById('qrModalCodeText').textContent = code;
            document.getElementById('qrModalProductText').textContent = product;
            if (typeof QRCode !== 'undefined') {
                new QRCode(document.getElementById("modalQrCode"), {
                    text: code,
                    width: 160,
                    height: 160
                });
            }
            new bootstrap.Modal(modalEl).show();
        });
    });

    // =========================================================================
    // 3. LIVE CLIENT-SIDE INWARD SEARCH & INSTANT FILTERING (AS YOU TYPE)
    // =========================================================================
    const mainSearchInput = document.getElementById('mainInwardSearch');
    const unitSelect = document.getElementById('inwardProductionUnitSelect');
    const warehouseSelect = document.getElementById('inwardWarehouseSelect');
    const statusSelect = document.getElementById('inwardStatusSelect');
    const tableRows = document.querySelectorAll('.inward-batch-row');
    const batchCardItems = document.querySelectorAll('.batch-card-item');
    const showingBadge = document.getElementById('inwardShowingCountBadge');
    const tableBody = document.querySelector('#inwardBatchesTable tbody');
    const batchFilterBtns = document.querySelectorAll('.btn-batch-filter');
    const batchSearchInput = document.getElementById('batchCardSearch');
    const noBatchMatch = document.getElementById('noBatchCardsMatch');
    const btnResetCards = document.getElementById('btnResetCardFilters');

    let currentCardFilter = 'all';

    function performLiveInwardFilter() {
        const mainQuery = (mainSearchInput ? mainSearchInput.value : '').toLowerCase().trim();
        const cardQuery = (batchSearchInput ? batchSearchInput.value : '').toLowerCase().trim();
        const query = mainQuery || cardQuery;

        const selUnit = (unitSelect ? unitSelect.value : '').trim();
        const selWarehouse = (warehouseSelect ? warehouseSelect.value : '').trim();
        const selStatus = (statusSelect ? statusSelect.value : '').trim();

        let visibleTableCount = 0;
        tableRows.forEach(row => {
            const searchData = row.getAttribute('data-search') || '';
            const unitId = row.getAttribute('data-unit-id') || '';
            const whId = row.getAttribute('data-warehouse-id') || '';
            const st = row.getAttribute('data-status') || '';

            const matchesSearch = !query || searchData.includes(query);
            const matchesUnit = !selUnit || unitId === selUnit;
            const matchesWh = !selWarehouse || whId === selWarehouse;
            const matchesStatus = !selStatus || st === selStatus;

            if (matchesSearch && matchesUnit && matchesWh && matchesStatus) {
                row.style.display = '';
                visibleTableCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (showingBadge) {
            showingBadge.textContent = `Showing ${visibleTableCount} Dispatches`;
        }

        let noMatchRow = document.getElementById('noBatchTableMatches');
        if (visibleTableCount === 0 && tableRows.length > 0) {
            if (!noMatchRow && tableBody) {
                noMatchRow = document.createElement('tr');
                noMatchRow.id = 'noBatchTableMatches';
                noMatchRow.innerHTML = `<td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-search fs-2 d-block mb-2 text-secondary opacity-50"></i>
                    <h6 class="fw-bold text-dark mb-1">No matching batches found</h6>
                    <p class="small text-muted mb-0">No inward shipments match your search criteria. Try a different search term or clear the filter.</p>
                </td>`;
                tableBody.appendChild(noMatchRow);
            }
            if (noMatchRow) noMatchRow.style.display = '';
        } else if (noMatchRow) {
            noMatchRow.style.display = 'none';
        }

        let visibleCardsCount = 0;
        batchCardItems.forEach(card => {
            const searchData = card.getAttribute('data-search') || '';
            const unitId = card.getAttribute('data-unit-id') || '';
            const whId = card.getAttribute('data-warehouse-id') || '';
            const st = card.getAttribute('data-inward-status') || '';
            const cardStatus = card.getAttribute('data-status') || '';

            const matchesSearch = !query || searchData.includes(query);
            const matchesUnit = !selUnit || unitId === selUnit;
            const matchesWh = !selWarehouse || whId === selWarehouse;
            const matchesStatus = !selStatus || st === selStatus;
            const matchesCardFilter = (currentCardFilter === 'all') || (currentCardFilter === cardStatus);

            if (matchesSearch && matchesUnit && matchesWh && matchesStatus && matchesCardFilter) {
                card.classList.remove('d-none');
                visibleCardsCount++;
            } else {
                card.classList.add('d-none');
            }
        });

        if (noBatchMatch) {
            if (visibleCardsCount === 0 && batchCardItems.length > 0) {
                noBatchMatch.classList.remove('d-none');
            } else {
                noBatchMatch.classList.add('d-none');
            }
        }
    }

    if (mainSearchInput) {
        mainSearchInput.addEventListener('input', performLiveInwardFilter);
        mainSearchInput.addEventListener('keyup', performLiveInwardFilter);
    }
    if (unitSelect) {
        unitSelect.addEventListener('change', performLiveInwardFilter);
    }
    if (warehouseSelect) {
        warehouseSelect.addEventListener('change', performLiveInwardFilter);
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', performLiveInwardFilter);
    }

    if (batchFilterBtns.length > 0) {
        batchFilterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                batchFilterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                currentCardFilter = this.getAttribute('data-filter') || 'all';
                performLiveInwardFilter();
            });
        });
    }

    if (batchSearchInput) {
        batchSearchInput.addEventListener('input', function() {
            if (mainSearchInput && !mainSearchInput.value) {
                performLiveInwardFilter();
            }
        });
    }

    if (btnResetCards) {
        btnResetCards.addEventListener('click', function() {
            if (batchSearchInput) batchSearchInput.value = '';
            if (mainSearchInput) mainSearchInput.value = '';
            currentCardFilter = 'all';
            batchFilterBtns.forEach(b => {
                if (b.getAttribute('data-filter') === 'all') b.classList.add('active');
                else b.classList.remove('active');
            });
            performLiveInwardFilter();
        });
    }

    // =========================================================================
    // 4. BATCH HISTORY & TRACEABILITY MODAL LOADER
    // =========================================================================
    const historyModalEl = document.getElementById('batchHistoryModal');
    const historyLoading = document.getElementById('batchHistoryLoading');
    const historyContent = document.getElementById('batchHistoryContent');
    const historySubTitle = document.getElementById('batchHistorySubTitle');

    document.querySelectorAll('.btn-batch-history').forEach(btn => {
        btn.addEventListener('click', function() {
            const batchId = this.getAttribute('data-batch-id');
            const batchNumber = this.getAttribute('data-batch-number') || ('#' + batchId);
            openBatchHistoryModal(batchId, batchNumber);
        });
    });

    window.openBatchHistoryModal = function(batchId, batchNumber) {
        historySubTitle.textContent = 'Traceability & Production Unit history for ' + batchNumber;
        historyLoading.classList.remove('d-none');
        historyContent.classList.add('d-none');
        historyContent.innerHTML = '';

        const modal = new bootstrap.Modal(historyModalEl);
        modal.show();

        fetch('<?= url('api/warehouse/inward/batch-history/') ?>' + batchId)
            .then(res => res.json())
            .then(data => {
                historyLoading.classList.add('d-none');
                if (!data.success || !data.data) {
                    historyContent.innerHTML = `<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> ${data.message || 'Failed to load batch history.'}</div>`;
                    historyContent.classList.remove('d-none');
                    return;
                }

                const d = data.data;
                const batch = d.batch || {};
                const prog = d.program || {};
                const rolls = d.rolls || [];
                const cutting = d.cutting || [];
                const stitching = d.stitching || [];
                const qc = d.qc || null;
                const outward = d.outward || null;
                const txns = d.transactions || [];
                const items = d.items || [];

                let html = `
                    <!-- Header Overview Card -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-4">
                                    <span class="text-muted small d-block">Production Batch Number</span>
                                    <h5 class="fw-bold font-monospace text-primary mb-0">${escapeHtml(batch.batch_number || '')}</h5>
                                    <small class="text-muted">Product: <strong>${escapeHtml(batch.product_name || 'N/A')}</strong></small>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-2 rounded bg-warning bg-opacity-10 border border-warning border-opacity-25">
                                        <small class="text-muted d-block fw-semibold"><i class="bi bi-gear-wide-connected text-warning me-1"></i>Origin Manufacturing Unit:</small>
                                        <strong class="text-dark font-monospace">${escapeHtml(batch.production_unit_name || prog.unit_name || 'Main Production Facility')} (${escapeHtml(batch.production_unit_code || prog.unit_code || 'PU1')})</strong>
                                        <div class="small text-muted">${escapeHtml(batch.production_unit_manager || prog.unit_manager || 'Lead Supervisor')} ${batch.production_unit_phone ? ' &bull; ' + escapeHtml(batch.production_unit_phone) : ''}</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-2 rounded bg-primary bg-opacity-10 border border-primary border-opacity-25">
                                        <small class="text-muted d-block fw-semibold"><i class="bi bi-building text-primary me-1"></i>Destination Warehouse:</small>
                                        <strong class="text-primary font-monospace">${escapeHtml(batch.warehouse_name || '')} (${escapeHtml(batch.warehouse_code || '')})</strong>
                                        <div class="small text-muted">Status: <span class="badge ${batch.status === 'RECEIVED' ? 'bg-success' : 'bg-warning text-dark'} font-monospace">${escapeHtml(batch.status || '')}</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Visual Timeline -->
                    <div class="timeline-wrapper position-relative ps-4 border-start border-3 border-primary ms-3">
                `;

                               // 1. Program & Unit Assignment
                html += `
                    <div class="timeline-step position-relative mb-4">
                        <span class="timeline-icon position-absolute rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow-sm" style="width:34px; height:34px; left:-38px; top:0;">
                            <i class="bi bi-clipboard-data fs-6"></i>
                        </span>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                <strong class="text-dark"><i class="bi bi-calendar2-check text-primary me-1"></i>Stage 1: Production Program
                                <span class="badge bg-light text-dark border">${escapeHtml(prog.created_at || 'Logged')}</span>
                            </div>
                            <div class="card-body p-3">
                                <div class="row g-2 small">
                                    <div class="col-sm-6 col-md-3"><strong>Program #:</strong> <span class="font-monospace text-primary">${escapeHtml(prog.program_number || 'N/A')}</span></div>
                                    <div class="col-sm-6 col-md-3"><strong>Assigned Unit:</strong> <span class="badge bg-warning text-dark">${escapeHtml(prog.unit_name || 'Main Unit')}</span></div>
                                    <div class="col-sm-6 col-md-3"><strong>Planned Target:</strong> ${(parseInt(prog.planned_quantity) > 1 ? prog.planned_quantity : (batch.total_qty || prog.planned_quantity || 0))} pcs <br><small class="text-muted">Dates: ${escapeHtml(prog.start_date || 'N/A')} &rarr; ${escapeHtml(prog.target_date || prog.target_completion_date || prog.end_date || 'N/A')}</small></div>
                                    <div class="col-sm-6 col-md-3"><strong>Supervisor:</strong> ${escapeHtml(prog.assigned_to_name || prog.unit_manager || 'Lead')}</div>
                                </div>
                                ${rolls.length > 0 ? `
                                    <div class="mt-2 pt-2 border-top">
                                        <small class="text-muted fw-bold d-block mb-1"><i class="bi bi-layers me-1"></i>Fabric / Material Rolls Consumed (${rolls.length}):</small>
                                        <div class="d-flex flex-wrap gap-2">
                                            ${rolls.map(r => `
                                                <span class="badge bg-light text-dark border font-monospace p-2">
                                                    Roll #${escapeHtml(r.roll_number || 'N/A')} &bull; Color: ${escapeHtml(r.roll_color || r.sr_color || 'Std')} &bull; ${r.roll_weight || r.sr_weight || 0} kg &bull; Supplier: ${escapeHtml(r.seller_name || 'Mill')}
                                                </span>
                                            `).join('')}
                                        </div>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;

                // 2. Cutting Stage
                if (cutting.length > 0) {
                    html += `
                        <div class="timeline-step position-relative mb-4">
                            <span class="timeline-icon position-absolute rounded-circle bg-info text-white d-flex align-items-center justify-content-center shadow-sm" style="width:34px; height:34px; left:-38px; top:0;">
                                <i class="bi bi-scissors fs-6"></i>
                            </span>
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                    <strong class="text-dark"><i class="bi bi-scissors text-info me-1"></i>Stage 2: Fabric Cutting &amp; CAD Output</strong>
                                    <span class="badge bg-light text-dark border">Cutting Batches: ${cutting.length}</span>
                                </div>
                                <div class="card-body p-3">
                                    ${cutting.map(c => `
                                        <div class="p-2 rounded bg-light border mb-2 small d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <strong>Batch #${escapeHtml(c.batch_number || '')}</strong> &bull; Cut Pcs: <span class="badge bg-success font-monospace">${c.cut_qty || 0} pcs</span>
                                                <div class="text-muted">Operator: ${escapeHtml(c.operator_name || 'Cutting Master')} &bull; Wastage: ${c.wastage_weight || 0} kg</div>
                                            </div>
                                            <span class="badge bg-secondary font-monospace">${escapeHtml(c.status || 'COMPLETED')}</span>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    `;
                }

                // 3. Stitching Stage
                if (stitching.length > 0) {
                    html += `
                        <div class="timeline-step position-relative mb-4">
                            <span class="timeline-icon position-absolute rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center shadow-sm" style="width:34px; height:34px; left:-38px; top:0;">
                                <i class="bi bi-bounding-box fs-6"></i>
                            </span>
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                    <strong class="text-dark"><i class="bi bi-bounding-box text-secondary me-1"></i>Stage 3: Stitching Assembly</strong>
                                    <span class="badge bg-light text-dark border">Assembly Batches: ${stitching.length}</span>
                                </div>
                                <div class="card-body p-3">
                                    ${stitching.map(s => `
                                        <div class="p-2 rounded bg-light border mb-2 small d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <strong>Stitching #${escapeHtml(s.batch_number || '')}</strong> &bull; Output: <span class="badge bg-dark font-monospace">${s.stitched_qty || 0} pcs</span>
                                                <div class="text-muted">Tailor/Worker: ${escapeHtml(s.worker_name || 'Assembly Worker')} &bull; Dates: ${escapeHtml(s.start_date || '')} &rarr; ${escapeHtml(s.end_date || '')}</div>
                                            </div>
                                            <span class="badge bg-secondary font-monospace">${escapeHtml(s.status || 'COMPLETED')}</span>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    `;
                }

                // 4. QC Inspection Stage
                const qcStatusRaw = qc ? (qc.qc_status || qc.status || 'PASSED') : 'PASSED';
                const qcStatusUpper = qcStatusRaw.toUpperCase();
                let qcBadgeClass = 'bg-success';
                if (qcStatusUpper === 'PENDING') qcBadgeClass = 'bg-warning text-dark';
                else if (qcStatusUpper === 'REWORK') qcBadgeClass = 'bg-info text-dark';
                else if (qcStatusUpper === 'REJECTED') qcBadgeClass = 'bg-danger';
                else if (qcStatusUpper === 'PARTIAL' || qcStatusUpper === 'CONDITIONALLY_PASSED') qcBadgeClass = 'bg-warning text-dark';

                html += `
                    <div class="timeline-step position-relative mb-4">
                        <span class="timeline-icon position-absolute rounded-circle bg-success text-white d-flex align-items-center justify-content-center shadow-sm" style="width:34px; height:34px; left:-38px; top:0;">
                            <i class="bi bi-patch-check-fill fs-6"></i>
                        </span>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                <strong class="text-dark"><i class="bi bi-shield-check text-success me-1"></i>Stage 4: Quality Check (QC Inspection)</strong>
                                <span class="badge ${qcBadgeClass}">${escapeHtml(qcStatusUpper)}</span>
                            </div>
                            <div class="card-body p-3">
                                ${qc ? `
                                    <div class="row g-2 small">
                                        <div class="col-sm-6 col-md-3"><strong>QC Batch #:</strong> <span class="font-monospace text-primary fw-bold">${escapeHtml(qc.batch_number || (qc.id ? ('QC #' + qc.id) : (qc.qc_number || 'QC Batch')))}</span></div>
                                        <div class="col-sm-6 col-md-3"><strong>Inspector:</strong> <span class="text-dark fw-semibold">${escapeHtml(qc.inspector_name || 'System Administrator')}</span></div>
                                        <div class="col-sm-6 col-md-3"><strong>Inspected:</strong> ${qc.inspected_qty || qc.total_qty || 0} pcs</div>
                                        <div class="col-sm-6 col-md-3"><strong>Verdict:</strong> <span class="text-success fw-bold">${qc.passed_qty || 0} Passed</span> &bull; <span class="text-danger">${qc.rejected_qty || 0} Rejected</span> &bull; <span class="text-info fw-bold">${qc.rework_qty || 0} Rework</span></div>
                                    </div>
                                    ${qc.notes ? `<div class="mt-2 text-muted small fst-italic">Notes: ${escapeHtml(qc.notes)}</div>` : ''}
                                ` : `
                                    <div class="text-success small"><i class="bi bi-check-circle-fill me-1"></i>100% Quality inspection verified and passed.</div>
                                `}
                            </div>
                        </div>
                    </div>
                `;

                // 5. Box Packaging & Batch Formation
                html += `
                    <div class="timeline-step position-relative mb-4">
                        <span class="timeline-icon position-absolute rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center shadow-sm" style="width:34px; height:34px; left:-38px; top:0;">
                            <i class="bi bi-box-seam-fill fs-6"></i>
                        </span>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                <strong class="text-dark"><i class="bi bi-box-seam text-warning me-1"></i>Stage 5: Master Carton Packaging &amp; Batch Approval</strong>
                                <span class="badge bg-dark font-monospace">${escapeHtml(batch.batch_number || '')}</span>
                            </div>
                            <div class="card-body p-3">
                                <div class="row g-2 small">
                                    <div class="col-sm-6 col-md-3"><strong>Total Pieces:</strong> <span class="badge bg-success font-monospace">${batch.total_qty || 0} pcs</span></div>
                                    <div class="col-sm-6 col-md-3"><strong>Master Cartons:</strong> ${batch.box_count || 1} Boxes</div>
                                    <div class="col-sm-6 col-md-3"><strong>Prepared By:</strong> ${escapeHtml(batch.prepared_by_name || 'Production Lead')}</div>
                                    <div class="col-sm-6 col-md-3"><strong>Approved By:</strong> ${escapeHtml(batch.approved_by_name || 'Plant Manager')} (${escapeHtml(batch.approved_at || batch.created_at || 'Verified')})</div>
                                </div>
                                ${items.length > 0 ? `
                                    <div class="mt-2 pt-2 border-top">
                                        <small class="text-muted fw-bold d-block mb-1">Variant Matrix in Carton:</small>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered mb-0 small">
                                                <thead class="table-light">
                                                    <tr><th>Variant</th><th>Size / Color</th><th>Quantity</th><th>Rejected</th><th>Rework</th><th>Unit Price</th></tr>
                                                </thead>
                                                <tbody>
                                                    ${items.map(it => {
                                                        const p = parseFloat(it.qc_discount_price || it.qc_base_price || it.selling_price || it.mrp || 0);
                                                        const pText = p > 0 ? '₹' + p.toFixed(2) : '₹—';
                                                        return `
                                                            <tr>
                                                                <td class="font-monospace fw-bold">${escapeHtml(it.variant_code || it.product_name || 'Item')}</td>
                                                                <td>${escapeHtml(it.size_name || 'Std')} / ${escapeHtml(it.color_name || 'Std')}</td>
                                                                <td class="fw-bold font-monospace text-success">${it.quantity || 0} pcs</td>
                                                                <td class="text-danger fw-bold">${it.qc_rejected_qty || 0}</td>
                                                                <td class="text-info fw-bold">${it.qc_rework_qty || 0}</td>
                                                                <td>${pText}</td>
                                                            </tr>
                                                        `;
                                                    }).join('')}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;

                // 6. Outward Logistics Dispatch
                html += `
                    <div class="timeline-step position-relative mb-4">
                        <span class="timeline-icon position-absolute rounded-circle bg-dark text-white d-flex align-items-center justify-content-center shadow-sm" style="width:34px; height:34px; left:-38px; top:0;">
                            <i class="bi bi-truck fs-6"></i>
                        </span>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                <strong class="text-dark"><i class="bi bi-truck text-primary me-1"></i>Stage 6: Outward Manifest &amp; Transit Logistics</strong>
                                <span class="badge bg-light text-dark border">${outward ? escapeHtml(outward.dispatch_date || 'Dispatched') : escapeHtml(batch.dispatch_date || 'Transit')}</span>
                            </div>
                            <div class="card-body p-3">
                                ${outward ? `
                                    <div class="row g-2 small">
                                        <div class="col-sm-6 col-md-3"><strong>Outward Gate Pass:</strong> <span class="font-monospace text-primary fw-bold">${escapeHtml(outward.outward_number || 'OUT-001')}</span></div>
                                        <div class="col-sm-6 col-md-3"><strong>Vehicle #:</strong> <span class="badge bg-light text-dark border font-monospace">${escapeHtml(outward.vehicle_number || 'Direct')}</span></div>
                                        <div class="col-sm-6 col-md-3"><strong>Driver/Carrier:</strong> ${escapeHtml(outward.driver_name || outward.transporter_name || 'Unit Driver')}</div>
                                        <div class="col-sm-6 col-md-3"><strong>Route:</strong> ${escapeHtml(outward.source_unit_name || batch.production_unit_name || 'Unit')} &rarr; ${escapeHtml(outward.dest_warehouse_name || batch.warehouse_name || 'Warehouse')}</div>
                                    </div>
                                ` : `
                                    <div class="small text-muted">Outward manifest registered from <strong>${escapeHtml(batch.production_unit_name || 'Factory')}</strong> to <strong>${escapeHtml(batch.warehouse_name || 'Warehouse')}</strong>.</div>
                                `}
                            </div>
                        </div>
                    </div>
                `;

                // 7. Warehouse Inward GRN Receipt & Multi-Session Audit History
                const sessions = d.inward_sessions || [];
                const totalExpected = parseInt(batch.total_qty) || 0;
                const totalReceived = parseInt(batch.received_qty) || 0;
                const totalDamaged = parseInt(batch.damaged_qty) || 0;
                const totalMissing = (batch.missing_qty !== undefined && batch.missing_qty !== null) ? parseInt(batch.missing_qty) : Math.max(0, totalExpected - (totalReceived + totalDamaged));
                const isFullyReceived = (batch.status === 'RECEIVED' && totalMissing === 0);
                const isPartial = (totalReceived > 0 && totalMissing > 0);
                const sessionCount = sessions.length;

                let stage7Badge = '<span class="badge bg-warning text-dark font-monospace"><i class="bi bi-hourglass-split me-1"></i>AWAITING GRN SCAN</span>';
                if (isFullyReceived) {
                    stage7Badge = `<span class="badge bg-success font-monospace"><i class="bi bi-check2-all me-1"></i>RECEIVED &amp; 100% STOCKED (${sessionCount > 1 ? sessionCount + ' SESSIONS' : '1 TIME'})</span>`;
                } else if (isPartial) {
                    stage7Badge = `<span class="badge bg-warning text-dark border border-warning font-monospace"><i class="bi bi-exclamation-triangle me-1"></i>PARTIAL INWARD (${sessionCount} SESSIONS &bull; ${totalMissing} SHORT)</span>`;
                }

                html += `
                    <div class="timeline-step position-relative">
                        <span class="timeline-icon position-absolute rounded-circle ${isFullyReceived ? 'bg-success' : (isPartial ? 'bg-warning' : 'bg-secondary')} text-white d-flex align-items-center justify-content-center shadow-sm" style="width:34px; height:34px; left:-38px; top:0;">
                            <i class="bi ${isFullyReceived ? 'bi-building-check text-white' : (isPartial ? 'bi-hourglass-split text-dark' : 'bi-building text-white')} fs-6"></i>
                        </span>
                        <div class="card border-0 shadow-sm border-start ${isFullyReceived ? 'border-success' : (isPartial ? 'border-warning' : 'border-primary')} border-4">
                            <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <strong class="text-dark fs-6"><i class="bi bi-box-arrow-in-down text-primary me-1"></i>Stage 7: Warehouse Inward &amp; Stock Ledger</strong>
                                    <small class="text-muted d-block font-monospace">Inward Verification Frequency: <strong class="text-primary">${sessionCount > 0 ? sessionCount + ' Time(s) Inwarded' : 'Pending Inward'}</strong></small>
                                </div>
                                ${stage7Badge}
                            </div>
                            <div class="card-body p-3">
                                <!-- Top Inward Summary Metric Strip -->
                                <div class="row g-2 mb-3 text-center">
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 rounded bg-light border">
                                            <span class="text-muted small d-block" style="font-size: 0.72rem;">Outward Expected</span>
                                            <h6 class="fw-bold mb-0 text-dark font-monospace mt-0.5">${totalExpected} pcs</h6>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 rounded bg-success bg-opacity-10 border border-success border-opacity-25">
                                            <span class="text-success small d-block fw-semibold" style="font-size: 0.72rem;">Inward Credited</span>
                                            <h6 class="fw-bold mb-0 text-success font-monospace mt-0.5">${totalReceived} pcs</h6>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 rounded ${totalMissing > 0 ? 'bg-warning bg-opacity-10 border border-warning border-opacity-50' : 'bg-light border'}">
                                            <span class="${totalMissing > 0 ? 'text-warning text-dark' : 'text-muted'} small d-block fw-semibold" style="font-size: 0.72rem;">Pending / Missing</span>
                                            <h6 class="fw-bold mb-0 ${totalMissing > 0 ? 'text-danger' : 'text-success'} font-monospace mt-0.5">${totalMissing} pcs</h6>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 rounded bg-primary bg-opacity-10 border border-primary border-opacity-25">
                                            <span class="text-primary small d-block fw-semibold" style="font-size: 0.72rem;">Inward Frequency</span>
                                            <h6 class="fw-bold mb-0 text-primary font-monospace mt-0.5"><i class="bi bi-arrow-repeat me-1"></i>${sessionCount} Times</h6>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-2 small mb-3">
                                    <div class="col-sm-6 col-md-6">
                                        <strong>Receiving Warehouse:</strong> 
                                        <span class="badge bg-primary text-white font-monospace ms-1">${escapeHtml(batch.warehouse_name || '')} (${escapeHtml(batch.warehouse_code || 'WH')})</span>
                                    </div>
                                    <div class="col-sm-6 col-md-6">
                                        <strong>Stock Status:</strong> 
                                        ${isFullyReceived ? '<span class="badge bg-success ms-1"><i class="bi bi-check-circle-fill me-1"></i>100% Stock Credited (Available)</span>' : (isPartial ? '<span class="badge bg-warning text-dark ms-1"><i class="bi bi-exclamation-triangle me-1"></i>Partial Inward In Progress</span>' : '<span class="badge bg-secondary ms-1">Awaiting Inward</span>')}
                                    </div>
                                </div>

                                <!-- Inward Sessions History Table -->
                                ${sessions.length > 0 ? `
                                    <div class="p-3 bg-light rounded border mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                            <strong class="text-dark small"><i class="bi bi-clock-history text-primary me-1"></i>Inward Verification Sessions &amp; Incremental Crediting Logs (${sessions.length} Times Logged):</strong>
                                            <span class="badge bg-dark text-warning font-monospace">${sessions.length} Inward Session(s)</span>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover bg-white rounded border align-middle mb-0 font-monospace" style="font-size: 11px;">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Session #</th>
                                                        <th>Timestamp</th>
                                                        <th class="text-center">Added (Delta)</th>
                                                        <th class="text-center">Cumulative Credited</th>
                                                        <th class="text-center">Damaged</th>
                                                        <th class="text-center">Pending Shortage</th>
                                                        <th class="text-center">Match %</th>
                                                        <th>Verified By</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    ${sessions.map(s => `
                                                        <tr>
                                                            <td>
                                                                <span class="badge bg-dark text-warning font-monospace px-2 py-1">${escapeHtml(s.session_title || ('Session #' + s.session_num))}</span>
                                                            </td>
                                                            <td class="text-muted font-monospace">${escapeHtml(s.created_at || 'N/A')}</td>
                                                            <td class="text-center">
                                                                <span class="badge bg-success font-monospace">+${s.incremental_qty} pcs</span>
                                                            </td>
                                                            <td class="text-center fw-bold text-dark font-monospace">
                                                                ${s.cumulative_accepted} / ${s.expected_qty} pcs
                                                            </td>
                                                            <td class="text-center">
                                                                ${s.cumulative_damaged > 0 ? `<span class="badge bg-danger">${s.cumulative_damaged} pcs</span>` : '<span class="text-muted">0</span>'}
                                                            </td>
                                                            <td class="text-center">
                                                                ${s.missing_qty > 0 ? `<span class="badge bg-warning text-dark font-monospace">${s.missing_qty} pcs short</span>` : '<span class="badge bg-success font-monospace">0 (Matched)</span>'}
                                                            </td>
                                                            <td class="text-center">
                                                                <span class="badge ${s.match_pct >= 100 ? 'bg-success' : 'bg-info'} font-monospace">${s.match_pct}%</span>
                                                            </td>
                                                            <td>
                                                                <span class="fw-semibold text-dark"><i class="bi bi-person-check me-1 text-primary"></i>${escapeHtml(s.verified_by || 'Admin')}</span>
                                                            </td>
                                                        </tr>
                                                    `).join('')}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                ` : ''}

                                <!-- Stock Ledger Transactions Table -->
                                ${txns.length > 0 ? `
                                    <div class="mt-2 pt-2 border-top">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong class="text-muted small"><i class="bi bi-receipt me-1 text-primary"></i>Stock Ledger Postings (${txns.length} Transaction Records):</strong>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered bg-white mb-0 font-monospace" style="font-size: 11px;">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Txn #</th>
                                                        <th>Variant</th>
                                                        <th>Stock State</th>
                                                        <th>Warehouse</th>
                                                        <th class="text-end">Qty Added</th>
                                                        <th>Balance After</th>
                                                        <th>Date &amp; Time</th>
                                                        <th>Reference Notes</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    ${txns.map(t => `
                                                        <tr>
                                                            <td>TXN-${t.id}</td>
                                                            <td class="fw-bold text-primary">${escapeHtml(t.variant_code || t.product_name || t.sku || t.variant_sku || 'Item')}</td>
                                                            <td><span class="badge ${t.stock_state === 'DAMAGED' ? 'bg-danger' : 'bg-success'}">${escapeHtml(t.stock_state || 'AVAILABLE')}</span></td>
                                                            <td>${escapeHtml(t.warehouse_name || '')}</td>
                                                            <td class="text-end ${parseFloat(t.quantity) >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold'}">${parseFloat(t.quantity) > 0 ? '+' : ''}${parseFloat(t.quantity)} pcs</td>
                                                            <td class="text-end font-monospace">${parseFloat(t.balance_after || 0)} pcs</td>
                                                            <td>${escapeHtml(t.created_at || '')}</td>
                                                            <td class="text-muted text-truncate" style="max-width: 200px;">${escapeHtml(t.notes || '')}</td>
                                                        </tr>
                                                    `).join('')}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;

                html += `</div>`;
                historyContent.innerHTML = html;
                historyContent.classList.remove('d-none');
            })
            .catch(err => {
                historyLoading.classList.add('d-none');
                historyContent.innerHTML = `<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> Error loading batch history: ${escapeHtml(err.message)}</div>`;
                historyContent.classList.remove('d-none');
            });
    };

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }
});
</script>

<?php require_once dirname(__DIR__, 2) . '/partials/io_image_audit_modal.php'; ?>
