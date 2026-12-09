<?php
// Fabric & Cutting Wastage Selling Management View
?>
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-recycle text-success me-2"></i>Fabric &amp; Cutting Wastage Selling
            </h4>
        </div>
        <div class="d-flex gap-2">
            <?php if (hasPermission('wastage', 'create')): ?>
            <button type="button" class="btn btn-primary px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#recordWastageModal">
                <i class="bi bi-plus-circle me-1"></i> Record Wastage Sale
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Weight Sold -->
        <div class="col-xl-3 col-md-6">
            <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Wastage Sold</div>
                        <div class="fw-bold text-info-emphasis fs-3 mt-1"><?= number_format($stats['total_weight'], 2) ?> <span class="fs-6 fw-normal text-muted">kg</span></div>
                        <div class="small text-muted mt-2 d-flex align-items-center gap-2 flex-wrap">
                            <span><?= number_format($stats['total_records']) ?> Sale Transaction(s)</span>
                            <span class="badge bg-light text-secondary border">Scrap Out</span>
                        </div>
                    </div>
                    <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Total Revenue / Value -->
        <div class="col-xl-3 col-md-6">
            <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Total Sales Value</div>
                        <div class="fw-bold text-primary fs-3 mt-1"><?= formatCurrency((float)($stats['total_amount'])) ?></div>
                        <div class="small text-muted mt-2 d-flex align-items-center gap-2 flex-wrap">
                            <span>Avg: <strong class="text-dark"><?= formatCurrency((float)($stats['avg_rate_per_kg'])) ?>/kg</strong></span>
                            <span class="badge bg-primary-subtle text-primary border">Total Billed</span>
                        </div>
                    </div>
                    <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                        <i class="bi bi-currency-rupee fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Collected Revenue -->
        <div class="col-xl-3 col-md-6">
            <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Paid / Received</div>
                        <div class="fw-bold text-success fs-3 mt-1"><?= formatCurrency((float)($stats['total_paid'])) ?></div>
                        <div class="small text-muted mt-2 d-flex align-items-center gap-2 flex-wrap">
                            <span><?= number_format($stats['count_paid']) ?> Fully Paid</span>
                            <span class="badge bg-success-subtle text-success border">Realized</span>
                        </div>
                    </div>
                    <div class="bg-success-subtle text-success revenue-kpi-icon">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Pending Collections -->
        <div class="col-xl-3 col-md-6">
            <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Pending Receivables</div>
                        <div class="fw-bold text-warning-emphasis fs-3 mt-1"><?= formatCurrency((float)($stats['total_pending'])) ?></div>
                        <div class="small text-muted mt-2 d-flex align-items-center gap-2 flex-wrap">
                            <span><?= number_format($stats['count_pending'] + $stats['count_partial']) ?> Unsettled</span>
                            <span class="badge bg-warning-subtle text-warning-emphasis border">Due</span>
                        </div>
                    </div>
                    <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="card shadow-sm border mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= url('production/wastage') ?>" class="row g-3 align-items-end">
                <!-- Search -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <label class="form-label small text-muted fw-semibold mb-1">Search</label>
                    <input type="text" name="search" id="wastageSearchInput" class="form-control" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem;" placeholder="Search buyer, sale #, invoice..." value="<?= e($search) ?>" autocomplete="off">
                </div>

                <!-- Cutting Batch Filter -->
                <div class="col-lg-2 col-md-6 col-sm-6">
                    <label class="form-label small text-muted fw-semibold mb-1">Cutting Batch</label>
                    <select name="cutting_batch_id" class="form-select" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem; padding-right: 2.25rem;" onchange="this.form.submit()">
                        <option value="">All Cutting Batches</option>
                        <?php foreach ($cuttingBatches as $cb): ?>
                            <option value="<?= $cb['id'] ?>" <?= ($cuttingBatchId == $cb['id']) ? 'selected' : '' ?>>
                                <?= e($cb['batch_number']) ?> (<?= number_format($cb['wastage_weight'], 2) ?> kg waste)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Wastage Type -->
                <div class="col-lg-2 col-md-6 col-sm-6">
                    <label class="form-label small text-muted fw-semibold mb-1">Wastage Type</label>
                    <select name="type" class="form-select" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem; padding-right: 2.25rem;" onchange="this.form.submit()">
                        <option value="">All Wastage Types</option>
                        <option value="FABRIC_SCRAP" <?= $type === 'FABRIC_SCRAP' ? 'selected' : '' ?>>Fabric Scrap</option>
                        <option value="CUTTING_END_BITS" <?= $type === 'CUTTING_END_BITS' ? 'selected' : '' ?>>Cutting End-Bits</option>
                        <option value="DEFECTIVE_FABRIC_SCRAP" <?= $type === 'DEFECTIVE_FABRIC_SCRAP' ? 'selected' : '' ?>>Defective Fabric Scrap</option>
                        <option value="BULK_COTTON_WASTE" <?= $type === 'BULK_COTTON_WASTE' ? 'selected' : '' ?>>Bulk Cotton Waste</option>
                        <option value="OTHER" <?= $type === 'OTHER' ? 'selected' : '' ?>>Other Waste</option>
                    </select>
                </div>

                <!-- Date Range -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <label class="form-label small text-muted fw-semibold mb-1">Date Range</label>
                    <div class="input-group">
                        <input type="date" name="date_from" class="form-control" style="height: 38px; border-color: #cbd5e1; border-radius: 8px 0 0 8px; font-size: 0.875rem;" title="From Date" value="<?= e($dateFrom) ?>" onchange="this.form.submit()">
                        <input type="date" name="date_to" class="form-control" style="height: 38px; border-color: #cbd5e1; border-radius: 0 8px 8px 0; font-size: 0.875rem;" title="To Date" value="<?= e($dateTo) ?>" onchange="this.form.submit()">
                    </div>
                </div>

                <!-- Actions -->
                <div class="col-lg-2 col-md-12 col-sm-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1 d-inline-flex align-items-center justify-content-center fw-semibold px-3" style="height: 38px; border-radius: 8px; font-size: 0.875rem; gap: 6px;" title="Filter Records">
                        <i class="bi bi-filter"></i>
                        <span>Filter</span>
                    </button>
                    <a href="<?= url('production/wastage') ?>" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center" style="height: 38px; width: 38px; min-width: 38px; padding: 0; border-radius: 8px; border-color: #cbd5e1;" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Wastage Sales Table -->
    <div class="card shadow-sm border">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">
                <i class="bi bi-receipt text-success me-2"></i>Wastage Sales Log (<?= count($sales) ?>)
            </h6>
            <span class="text-muted small">Realized selling prices and buyer transactions</span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($sales)): ?>
                <div class="text-center py-5 text-muted">
                    <div class="d-inline-flex p-3 rounded-circle bg-light mb-2">
                        <i class="bi bi-recycle fs-1 text-success"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-1">No Wastage Sales Recorded</h5>
                    <p class="text-muted small mb-0">No sales match your search or filter parameters. Click "Record Wastage Sale" to add a new transaction.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="wastageTable" style="font-size: 13px;">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th>Sale # &amp; Date</th>
                                <th>Buyer &amp; Contact</th>
                                <th>Cutting Batch &amp; Category</th>
                                <th class="text-end">Weight &amp; Rate</th>
                                <th class="text-end">Total Price</th>
                                <th class="text-center">Bill / Proof</th>
                                <th>Concern</th>
                                <th class="text-end pe-3" style="min-width: 130px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sales as $s): ?>
                                <tr class="wastage-row">
                                    <!-- Sale Number & Date -->
                                    <td>
                                        <span class="badge bg-dark font-monospace fs-7 px-2 py-1"><?= e($s['sale_number']) ?></span>
                                        <div class="text-muted small mt-1">
                                            <i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($s['sale_date'])) ?>
                                        </div>
                                        <?php if (!empty($s['invoice_number'])): ?>
                                            <small class="text-muted d-block">Inv: <?= e($s['invoice_number']) ?></small>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Buyer Details -->
                                    <td>
                                        <strong class="text-dark d-block"><?= e($s['buyer_name']) ?></strong>
                                        <?php if (!empty($s['buyer_company'])): ?>
                                            <span class="text-muted small d-block"><i class="bi bi-building me-1"></i><?= e($s['buyer_company']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($s['buyer_phone'])): ?>
                                            <span class="text-muted small d-block"><i class="bi bi-telephone me-1"></i><?= e($s['buyer_phone']) ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Wastage Type & Linked Batch -->
                                    <td>
                                        <?php if (!empty($s['cutting_batch_number'])): ?>
                                            <div class="mb-1">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold">
                                                    <i class="bi bi-scissors me-1"></i><?= e($s['cutting_batch_number']) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($s['cutting_batch_name'])): ?>
                                                <div class="small text-muted text-truncate" style="max-width: 180px;" title="<?= e($s['cutting_batch_name']) ?>">
                                                    <?= e($s['cutting_batch_name']) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php
                                        $typeBadge = match($s['wastage_type']) {
                                            'FABRIC_SCRAP'           => 'bg-success-subtle text-success border-success-subtle',
                                            'CUTTING_END_BITS'       => 'bg-warning-subtle text-dark border-warning-subtle',
                                            'DEFECTIVE_FABRIC_SCRAP' => 'bg-danger-subtle text-danger border-danger-subtle',
                                            'BULK_COTTON_WASTE'      => 'bg-info-subtle text-info border-info-subtle',
                                            default                  => 'bg-secondary-subtle text-secondary border-secondary-subtle'
                                        };
                                        $typeLabel = str_replace('_', ' ', $s['wastage_type']);
                                        ?>
                                        <span class="badge <?= $typeBadge ?> border fw-bold mt-1">
                                            <?= e($typeLabel) ?>
                                        </span>
                                        <?php if (!empty($s['program_number'])): ?>
                                            <div class="small text-muted mt-1">
                                                <i class="bi bi-diagram-3 me-1 text-secondary"></i><?= e($s['program_number']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Weight & Rate -->
                                    <td class="text-end">
                                        <div class="fw-bold text-dark fs-7"><?= number_format($s['weight'], 2) ?> kg</div>
                                        <small class="text-muted">@ <?= formatCurrency((float)($s['rate_per_kg'])) ?>/kg</small>
                                    </td>

                                    <!-- Total Selling Amount -->
                                    <td class="text-end">
                                        <div class="fw-bold text-success fs-6">₹ <?= number_format($s['total_amount'], 2) ?></div>
                                    </td>

                                    <!-- Proof Photo -->
                                    <td class="text-center">
                                        <?php if (!empty($s['photo_url'])): ?>
                                            <a href="<?= uploadUrl($s['photo_url']) ?>" target="_blank" title="View sale bill or evidence photo">
                                                <img src="<?= uploadUrl($s['photo_url']) ?>" alt="Proof" class="rounded border shadow-sm" style="width: 36px; height: 36px; object-fit: cover;">
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Concern -->
                                    <td><?= renderConcernBadge($s) ?></td>

                                    <!-- Actions -->
                                    <td class="text-end text-nowrap pe-3">
                                        <div class="action-btns-group justify-content-end">
                                            <button type="button" class="btn btn-outline-info btn-action-icon" title="View Wastage Sale Details" aria-label="View Wastage Sale Details" onclick="openWastageDetails(<?= (int)$s['id'] ?>)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-success btn-action-icon" title="View & Print Sale Voucher" aria-label="View & Print Sale Voucher" onclick="openWastageReceipt(<?= (int)$s['id'] ?>)">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                            <?php if (hasPermission('wastage', 'edit')): ?>
                                            <!-- Edit Button -->
                                            <button type="button" class="btn btn-outline-primary btn-action-icon" title="Edit Sale Details" onclick='openEditWastageModal(<?= json_encode($s) ?>)'>
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <?php endif; ?>

                                            <?php if (hasPermission('wastage', 'delete')): ?>
                                            <!-- Delete Button -->
                                            <form method="POST" action="<?= url('production/wastage/delete/' . $s['id']) ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to delete Wastage Sale #<?= e(addslashes($s['sale_number'])) ?>?');">
                                                <?= CSRF::field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-action-icon" title="Delete Sale Record">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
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

    <?php if (!empty($sales)): ?>
    <!-- Wastage Pagination Controls Card -->
    <div class="card bg-white mt-4 shadow-sm border" id="wastagePaginationFooter">
        <div class="card-body py-3 px-3 px-md-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="small text-muted fw-medium" id="wastagePageInfo">
                    Showing 1 to <?= min(10, count($sales)) ?> of <?= count($sales) ?> sales
                </span>
                <div class="d-flex align-items-center gap-2">
                    <label class="small text-muted mb-0 fw-medium">Show:</label>
                    <select id="wastagePageSizeSelect" class="form-select form-select-sm" style="width: auto; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #334155; padding-left: 0.75rem; padding-right: 2.25rem;">
                        <option value="10" selected>10 per page</option>
                        <option value="25">25 per page</option>
                        <option value="50">50 per page</option>
                        <option value="100">100 per page</option>
                        <option value="all">All</option>
                    </select>
                </div>
            </div>
            <nav aria-label="Wastage Sales Pagination">
                <ul class="pagination pagination-modern mb-0" id="wastagePaginationList">
                </ul>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ========================================================================= -->
<!-- 1. RECORD WASTAGE SALE MODAL                                              -->
<!-- ========================================================================= -->
<div class="modal fade" id="recordWastageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-success">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-plus-circle me-2"></i>Record Fabric &amp; Cutting Wastage Sale
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('production/wastage/store') ?>" enctype="multipart/form-data" id="recordWastageForm">
                <?= CSRF::field() ?>
                <input type="hidden" name="program_id" id="newProgramId" value="">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <?php $concernSelectColClass = 'col-12'; $concernSelectId = 'adminConcernWastage'; include BASE_PATH . '/views/partials/admin_concern_select.php'; unset($concernSelectId); ?>
                        <!-- 1. Primary Dropdown: Cutting Module Wastage Selection -->
                        <div class="col-12">
                            <div class="p-3 bg-light rounded border border-success-subtle shadow-sm">
                                <label class="form-label fw-bold text-dark d-flex justify-content-between align-items-center mb-1">
                                    <span>
                                        <i class="bi bi-scissors text-success me-1"></i>Select Cutting Module Wastage / Scrap Batch <span class="text-danger">*</span>
                                    </span>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-success-subtle text-success border"><i class="bi bi-check2-square me-1"></i>Multi-Batch Checkbox</span>
                                    </div>
                                </label>
                                <?php 
                                $availableBatches = array_filter($cuttingBatches, fn($b) => (float)$b['available_wastage_weight'] > 0);
                                ?>

                                <!-- Custom Multi-Select Checkbox Dropdown -->
                                <div class="dropdown w-100" id="cuttingBatchDropdownGroup">
                                    <button class="form-select form-select-md fw-semibold border-success text-start d-flex justify-content-between align-items-center bg-white shadow-xs" 
                                            type="button" id="cuttingBatchDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="min-height: 42px;">
                                        <span id="cuttingBatchDropdownBtnText" class="text-truncate">
                                            -- Select Cutting Module Wastage / Scrap Batch * --
                                        </span>
                                        <span class="badge bg-success rounded-pill ms-2 d-none" id="cuttingBatchSelectedPill">0 selected</span>
                                    </button>
                                    <div class="dropdown-menu w-100 p-2 shadow-lg border-success" style="max-height: 320px; overflow-y: auto; z-index: 1060;" aria-labelledby="cuttingBatchDropdownBtn">
                                        <div class="d-flex justify-content-between align-items-center px-2 py-1.5 mb-2 bg-light rounded border small">
                                            <div class="d-flex align-items-center gap-2 mb-0">
                                                <input class="form-check-input cursor-pointer flex-shrink-0" type="checkbox" id="selectAllCuttingBatchesCheck" onchange="toggleSelectAllCuttingBatches(this.checked)" style="width: 1.2rem; height: 1.2rem; margin: 0; float: none;">
                                                <label class="form-check-label fw-bold text-dark cursor-pointer ms-1 mb-0" for="selectAllCuttingBatchesCheck">Select All Batches</label>
                                            </div>
                                            <span class="badge bg-success-subtle text-success border"><?= count($availableBatches) ?> Ready to Sell</span>
                                        </div>
                                        
                                        <div id="cuttingBatchOptionsList">
                                            <?php if (!empty($availableBatches)): ?>
                                                <?php foreach ($availableBatches as $cb): 
                                                    $costRate = ($cb['wastage_weight'] > 0 && $cb['wastage_cost'] > 0) 
                                                        ? round($cb['wastage_cost'] / $cb['wastage_weight'], 2) 
                                                        : ($cb['roll_weight'] > 0 ? round($cb['roll_price'] / $cb['roll_weight'], 2) : 0);
                                                ?>
                                                    <div class="p-2.5 rounded border-bottom bg-white d-flex align-items-center gap-3 cutting-batch-row" 
                                                         style="cursor: pointer; transition: background-color 0.15s ease;"
                                                         onclick="toggleCuttingBatchRow(<?= $cb['id'] ?>, event)">
                                                        <input type="checkbox" class="form-check-input cutting-batch-checkbox cursor-pointer flex-shrink-0" 
                                                               name="cutting_batch_ids[]"
                                                               id="cb_check_<?= $cb['id'] ?>" 
                                                               value="<?= $cb['id'] ?>"
                                                               style="width: 1.25rem; height: 1.25rem; margin: 0; float: none; cursor: pointer;"
                                                               data-id="<?= $cb['id'] ?>"
                                                               data-batch-no="<?= e($cb['batch_number']) ?>" 
                                                               data-batch-name="<?= e($cb['name']) ?>" 
                                                               data-program-id="<?= (int)($cb['program_id'] ?? 0) ?>" 
                                                               data-program-no="<?= e($cb['program_number'] ?? '') ?>" 
                                                               data-program-name="<?= e($cb['program_name'] ?? '') ?>" 
                                                               data-total-wastage="<?= (float)$cb['wastage_weight'] ?>" 
                                                               data-sold-wastage="<?= (float)$cb['sold_weight'] ?>" 
                                                               data-avail-wastage="<?= (float)$cb['available_wastage_weight'] ?>" 
                                                               data-cost-rate="<?= $costRate ?>" 
                                                               data-wastage-cost="<?= (float)$cb['wastage_cost'] ?>" 
                                                               data-seller="<?= e($cb['seller_name'] ?? '') ?>" 
                                                               data-color="<?= e($cb['color'] ?? '') ?>" 
                                                               data-design="<?= e($cb['design_name'] ?? '') ?>"
                                                               onchange="onCuttingBatchCheckChange()">
                                                        <label class="w-100 cursor-pointer mb-0" for="cb_check_<?= $cb['id'] ?>" onclick="event.stopPropagation();">
                                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                                                                <span class="fw-bold text-dark fs-7">[<?= e($cb['batch_number']) ?>] <?= e($cb['name']) ?></span>
                                                                <span class="badge bg-success-subtle text-success border fw-bold">Avail: <?= number_format($cb['available_wastage_weight'], 2) ?> kg</span>
                                                            </div>
                                                            <div class="small text-muted mt-1 d-flex flex-wrap gap-2">
                                                                <span>Total: <strong><?= number_format($cb['wastage_weight'], 2) ?> kg</strong></span>
                                                                <span>•</span>
                                                                <span>Rate: <strong><?= formatCurrency((float)($costRate)) ?>/kg</strong></span>
                                                                <?php if (!empty($cb['program_number'])): ?>
                                                                    <span>•</span>
                                                                    <span class="text-primary fw-semibold"><?= e($cb['program_number']) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="p-3 text-center text-muted small">
                                                    <i class="bi bi-info-circle me-1 text-danger"></i>No cutting batches with unsold wastage currently available
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Hidden primary input for backward compatibility & required validation -->
                                <input type="hidden" name="cutting_batch_id" id="newCuttingBatchId" value="" required>

                                <!-- Selected Batches Badges Bar -->
                                <div id="newSelectedBatchesContainer" class="mt-2 d-none">
                                    <div class="d-flex flex-wrap gap-1 align-items-center" id="newSelectedBatchesPills"></div>
                                </div>

                                <!-- Live Cutting Wastage Info Badge / Card -->
                                <div id="newBatchInfoCard" class="mt-2 p-2 bg-white rounded border small d-none">
                                    <div id="newBatchSoldAlert" class="alert alert-danger py-2 mb-2 small d-none"></div>
                                    <div class="d-flex justify-content-between flex-wrap gap-2">
                                        <div>
                                            <span class="fw-bold text-dark" id="newInfoBatchName"></span>
                                            <span class="text-muted ms-2" id="newInfoProg"></span>
                                        </div>
                                        <div>
                                            <span class="text-muted">Supplier: </span><strong id="newInfoSeller"></strong>
                                        </div>
                                    </div>
                                    <div class="mt-1 d-flex justify-content-between align-items-center flex-wrap gap-2 text-muted">
                                        <span>Total Cut Wastage: <strong class="text-dark" id="newInfoTotalWst">0.00 kg</strong></span>
                                        <span>Already Sold: <strong class="text-secondary" id="newInfoSoldWst">0.00 kg</strong></span>
                                        <span>Available To Sell: <strong class="text-success fs-7" id="newInfoAvailWst">0.00 kg</strong></span>
                                        <span>Fabric Cost: <strong class="text-primary" id="newInfoRate">₹0.00/kg</strong></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Buyer Name (Required) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Scrap Buyer / Vendor Name <span class="text-danger">*</span></label>
                            <input type="text" name="buyer_name" id="newBuyerName" class="form-control" placeholder="e.g. Krishna Scrap Traders" required>
                        </div>

                        <!-- Buyer Phone (Required, 10 digits) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Buyer Phone / Mobile <span class="text-danger">*</span> <small class="text-muted fw-normal">(10 digits)</small></label>
                            <input type="tel" name="buyer_phone" id="newBuyerPhone" class="form-control" placeholder="10-digit mobile (e.g. 9876543210)" pattern="[0-9]{10}" maxlength="10" minlength="10" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);" required>
                        </div>

                        <!-- Buyer Company (Required) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Buyer Company / Business Name <span class="text-danger">*</span></label>
                            <input type="text" name="buyer_company" id="newBuyerCompany" class="form-control" placeholder="e.g. Sri Waste Recycling Mills" required>
                        </div>

                        <!-- Wastage Category (Required, Multi-Select + Quick Add) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Wastage Category <span class="text-danger">*</span></label>
                            <input type="hidden" name="wastage_type" id="newWastageType" value="CUTTING_END_BITS" required>
                            <div class="dropdown w-100" id="newWastageTypeDropdown">
                                <button class="form-select text-start d-flex justify-content-between align-items-center" type="button" id="newWastageTypeBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                    <span id="newWastageTypeLabel" class="text-truncate">Cutting End-Bits (Short length ends &amp; trims)</span>
                                </button>
                                <div class="dropdown-menu w-100 p-2 shadow-sm" style="max-height: 280px; overflow-y: auto;">
                                    <div class="d-flex gap-1 mb-2">
                                        <input type="text" class="form-control form-control-sm" id="addNewWastageCatInput" placeholder="Add new category..." autocomplete="off">
                                        <button type="button" class="btn btn-sm btn-primary text-nowrap" id="btnAddNewWastageCat">Save</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger text-nowrap" id="btnClearAllWastageCat">Clear All</button>
                                    </div>
                                    <div id="newWastageCatList">
                                        <label class="dropdown-item d-flex align-items-center gap-2 rounded py-1.5 px-2" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input mt-0 wastage-cat-cb" value="CUTTING_END_BITS" data-label="Cutting End-Bits (Short length ends & trims)" checked>
                                            <span>Cutting End-Bits (Short length ends &amp; trims)</span>
                                        </label>
                                        <label class="dropdown-item d-flex align-items-center gap-2 rounded py-1.5 px-2" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input mt-0 wastage-cat-cb" value="FABRIC_SCRAP" data-label="Fabric Scrap (General Mixed Fabric)">
                                            <span>Fabric Scrap (General Mixed Fabric)</span>
                                        </label>
                                        <label class="dropdown-item d-flex align-items-center gap-2 rounded py-1.5 px-2" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input mt-0 wastage-cat-cb" value="DEFECTIVE_FABRIC_SCRAP" data-label="Defective Fabric Scrap (Oil/Torn reject)">
                                            <span>Defective Fabric Scrap (Oil/Torn reject)</span>
                                        </label>
                                        <label class="dropdown-item d-flex align-items-center gap-2 rounded py-1.5 px-2" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input mt-0 wastage-cat-cb" value="BULK_COTTON_WASTE" data-label="Bulk Cotton Waste (Pure cotton bits)">
                                            <span>Bulk Cotton Waste (Pure cotton bits)</span>
                                        </label>
                                        <label class="dropdown-item d-flex align-items-center gap-2 rounded py-1.5 px-2" style="cursor:pointer;">
                                            <input type="checkbox" class="form-check-input mt-0 wastage-cat-cb" value="OTHER" data-label="Other Production Scrap">
                                            <span>Other Production Scrap</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Selling Price Maintenance Box (Manual Entry & Two-Way Auto-Calculation) -->
                        <div class="col-12">
                            <div class="p-3 bg-light rounded border">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted fw-bold text-uppercase">
                                        <i class="bi bi-calculator me-1 text-success"></i>Selling Price &amp; Quantity (Manual Entry) <span class="text-danger">*</span>
                                    </span>
                                    <span class="badge bg-white text-secondary border small">Type Rate or Total Price directly</span>
                                </div>
                                <div class="row g-3">
                                    <!-- Row 1: Weight in KG -->
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark">Wastage Weight (kg) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0.01" name="weight" id="newWeight" class="form-control fw-bold fs-6" placeholder="0.00" required oninput="onNewWeightChange()">
                                            <span class="input-group-text bg-white">kg</span>
                                        </div>
                                        <small class="text-muted" id="newWeightHint">Weight being sold to scrap buyer</small>
                                        <div id="newWeightExceedAlert" class="text-danger small mt-1 fw-bold d-none"></div>
                                    </div>

                                    <!-- Row 2: Rate per KG & Total Sale Price (Next Row) -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark">Selling Rate (₹ / kg) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white fw-bold">₹</span>
                                            <input type="number" step="0.01" min="0.01" name="rate_per_kg" id="newRatePerKg" class="form-control fw-bold text-success fs-6" placeholder="0.00" required oninput="onNewRateChange()">
                                            <span class="input-group-text bg-white">/ kg</span>
                                        </div>
                                        <small class="text-muted">Enter manual scrap rate per kg</small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-success">Total Sale Price (₹) <span class="text-danger">*</span> <span class="badge bg-success-subtle text-success border ms-1">Editable</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-success-subtle text-success fw-bold">₹</span>
                                            <input type="number" step="0.01" min="0.01" name="total_amount" id="newTotalAmount" class="form-control fw-bold text-success fs-6" placeholder="0.00" required oninput="onNewTotalChange()">
                                        </div>
                                        <small class="text-muted">Or enter lump-sum total price</small>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2" id="newCalcPreview">Calculated: 0.00 kg × ₹0.00/kg = ₹0.00</small>
                            </div>
                        </div>

                        <!-- Payment & Sale Date Information -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Amount Received (₹) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">₹</span>
                                <input type="number" step="0.01" min="0" name="paid_amount" id="newPaidAmount" class="form-control fw-bold" placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Sale Date <span class="text-danger">*</span></label>
                            <input type="date" name="sale_date" id="newSaleDate" class="form-control fw-semibold" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 fw-semibold shadow-sm" id="btnRecordWastageSubmit">
                        <i class="bi bi-check-circle me-1"></i> Save Wastage Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 2. EDIT WASTAGE SALE MODAL                                                -->
<!-- ========================================================================= -->
<div class="modal fade" id="editWastageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-primary">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-pencil-square me-2"></i>Edit Wastage Sale Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editWastageForm" enctype="multipart/form-data">
                <?= CSRF::field() ?>
                <input type="hidden" name="program_id" id="editProgramId" value="">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <?php $concernSelectColClass = 'col-12'; $concernSelectId = 'adminConcernWastage'; include BASE_PATH . '/views/partials/admin_concern_select.php'; unset($concernSelectId); ?>
                        <!-- Cutting Module Wastage Selection in Edit -->
                        <div class="col-12">
                            <div class="p-3 bg-light rounded border border-primary-subtle shadow-sm">
                                <label class="form-label fw-bold text-dark d-flex justify-content-between align-items-center mb-1">
                                    <span>
                                        <i class="bi bi-scissors text-primary me-1"></i>Select Cutting Module Wastage / Scrap Batch <span class="text-danger">*</span>
                                    </span>
                                    <span class="badge bg-primary-subtle text-primary border">Cutting Wastage Dropdown</span>
                                </label>
                                <select name="cutting_batch_id" id="editCuttingBatchId" class="form-select form-select-md fw-semibold" onchange="onEditCuttingBatchChange(this)" required>
                                    <option value="" data-avail-wastage="0" data-cost-rate="0">-- Select Cutting Module Wastage / Scrap Batch * --</option>
                                    <?php foreach ($cuttingBatches as $cb): 
                                        $costRate = ($cb['wastage_weight'] > 0 && $cb['wastage_cost'] > 0) 
                                            ? round($cb['wastage_cost'] / $cb['wastage_weight'], 2) 
                                            : ($cb['roll_weight'] > 0 ? round($cb['roll_price'] / $cb['roll_weight'], 2) : 0);
                                    ?>
                                        <option value="<?= $cb['id'] ?>" 
                                            data-batch-no="<?= e($cb['batch_number']) ?>" 
                                            data-batch-name="<?= e($cb['name']) ?>" 
                                            data-program-id="<?= (int)($cb['program_id'] ?? 0) ?>" 
                                            data-program-no="<?= e($cb['program_number'] ?? '') ?>" 
                                            data-program-name="<?= e($cb['program_name'] ?? '') ?>" 
                                            data-total-wastage="<?= (float)$cb['wastage_weight'] ?>" 
                                            data-sold-wastage="<?= (float)$cb['sold_weight'] ?>" 
                                            data-avail-wastage="<?= (float)$cb['available_wastage_weight'] ?>" 
                                            data-cost-rate="<?= $costRate ?>" 
                                            data-wastage-cost="<?= (float)$cb['wastage_cost'] ?>" 
                                            data-seller="<?= e($cb['seller_name'] ?? '') ?>" 
                                            data-color="<?= e($cb['color'] ?? '') ?>" 
                                            data-design="<?= e($cb['design_name'] ?? '') ?>">
                                            [<?= e($cb['batch_number']) ?>] <?= e($cb['name']) ?> • Wastage: <?= number_format($cb['wastage_weight'], 2) ?> kg (Avail: <?= number_format($cb['available_wastage_weight'], 2) ?> kg) • Rate: <?= formatCurrency((float)($costRate)) ?>/kg
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Scrap Buyer / Vendor Name <span class="text-danger">*</span></label>
                            <input type="text" name="buyer_name" id="editBuyerName" class="form-control" placeholder="e.g. Krishna Scrap Traders" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Buyer Phone / Mobile <span class="text-danger">*</span> <small class="text-muted fw-normal">(10 digits)</small></label>
                            <input type="tel" name="buyer_phone" id="editBuyerPhone" class="form-control" placeholder="10-digit mobile (e.g. 9876543210)" pattern="[0-9]{10}" maxlength="10" minlength="10" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Buyer Company / Business Name <span class="text-danger">*</span></label>
                            <input type="text" name="buyer_company" id="editBuyerCompany" class="form-control" placeholder="e.g. Sri Waste Recycling Mills" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Wastage Category <span class="text-danger">*</span></label>
                            <select name="wastage_type" id="editWastageType" class="form-select" required>
                                <option value="">-- Select Wastage Category * --</option>
                                <option value="CUTTING_END_BITS">Cutting End-Bits (Short length ends &amp; trims)</option>
                                <option value="FABRIC_SCRAP">Fabric Scrap (General Mixed Fabric)</option>
                                <option value="DEFECTIVE_FABRIC_SCRAP">Defective Fabric Scrap (Oil/Torn reject)</option>
                                <option value="BULK_COTTON_WASTE">Bulk Cotton Waste (Pure cotton bits)</option>
                                <option value="OTHER">Other Production Scrap</option>
                            </select>
                        </div>

                        <!-- Price Calculation Box (Manual Entry) -->
                        <div class="col-12">
                            <div class="p-3 bg-light rounded border">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted fw-bold text-uppercase">
                                        <i class="bi bi-calculator me-1 text-primary"></i>Selling Price &amp; Quantity (Manual Entry) <span class="text-danger">*</span>
                                    </span>
                                    <span class="badge bg-white text-secondary border small">Type Rate or Total Price directly</span>
                                </div>
                                <div class="row g-3">
                                    <!-- Row 1: Wastage Weight in KG -->
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark">Wastage Weight (kg) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0.01" name="weight" id="editWeight" class="form-control fw-bold fs-6" required oninput="onEditWeightChange()">
                                            <span class="input-group-text bg-white">kg</span>
                                        </div>
                                    </div>

                                    <!-- Row 2: Rate per KG & Total Sale Price (Next Row) -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark">Selling Rate (₹ / kg) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white fw-bold">₹</span>
                                            <input type="number" step="0.01" min="0.01" name="rate_per_kg" id="editRatePerKg" class="form-control fw-bold text-success fs-6" required oninput="onEditRateChange()">
                                            <span class="input-group-text bg-white">/ kg</span>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-success">Total Sale Price (₹) <span class="text-danger">*</span> <span class="badge bg-success-subtle text-success border ms-1">Editable</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-success-subtle text-success fw-bold">₹</span>
                                            <input type="number" step="0.01" min="0.01" name="total_amount" id="editTotalAmount" class="form-control fw-bold text-success fs-6" required oninput="onEditTotalChange()">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Amount Received (₹) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">₹</span>
                                <input type="number" step="0.01" min="0" name="paid_amount" id="editPaidAmount" class="form-control fw-bold" placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Sale Date <span class="text-danger">*</span></label>
                            <input type="date" name="sale_date" id="editSaleDate" class="form-control fw-semibold" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-save me-1"></i> Update Sale Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 2.5. MODERN FABRIC & CUTTING WASTAGE SALE DETAILS VIEW MODAL              -->
<!-- ========================================================================= -->
<div class="modal fade" id="wastageDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-eye fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Fabric &amp; Cutting Wastage Sale Details</h5>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span class="badge bg-primary-subtle text-primary border" id="viewWstSaleNo">WST-2026-0001</span>
                            <span class="badge" id="viewWstStatusBadge">PAID</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light-subtle">
                <!-- Summary Metrics Ribbon -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm p-3 h-100 bg-white">
                            <span class="text-muted small fw-semibold">Quantity Sold</span>
                            <h4 class="fw-bold text-dark mt-1 mb-0" id="viewWstQty">0.00 KG</h4>
                            <span class="small text-muted" id="viewWstType">Fabric Scrap</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm p-3 h-100 bg-white">
                            <span class="text-muted small fw-semibold">Rate / Unit</span>
                            <h4 class="fw-bold text-primary mt-1 mb-0" id="viewWstRate">₹0.00 / KG</h4>
                            <span class="small text-muted">Per Unit Price</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm p-3 h-100 bg-white">
                            <span class="text-muted small fw-semibold">Total Amount</span>
                            <h4 class="fw-bold text-success mt-1 mb-0" id="viewWstTotal">₹0.00</h4>
                            <span class="small text-muted">Invoice Value</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card border-0 shadow-sm p-3 h-100 bg-white">
                            <span class="text-muted small fw-semibold">Balance Due</span>
                            <h4 class="fw-bold text-danger mt-1 mb-0" id="viewWstDue">₹0.00</h4>
                            <span class="small text-muted" id="viewWstPaidSub">Paid: ₹0.00</span>
                        </div>
                    </div>
                </div>

                <!-- 2-Column Detail Cards -->
                <div class="row g-3 mb-3">
                    <!-- Left: Production & Batch Context -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100 bg-white">
                            <div class="card-header bg-white py-2.5 border-bottom">
                                <h6 class="card-title mb-0 fw-bold text-dark">
                                    <i class="bi bi-gear-wide-connected text-warning me-2"></i>Production &amp; Batch Origin
                                </h6>
                            </div>
                            <div class="card-body p-3">
                                <div class="mb-2.5">
                                    <div class="text-muted small fw-semibold">Cutting Batch</div>
                                    <div class="fw-bold text-dark" id="viewWstBatch">—</div>
                                </div>
                                <div class="mb-2.5">
                                    <div class="text-muted small fw-semibold">Production Program</div>
                                    <div class="text-dark" id="viewWstProgram">—</div>
                                </div>
                                <div class="mb-2.5">
                                    <div class="text-muted small fw-semibold">Sale Date</div>
                                    <div class="text-dark" id="viewWstDate">—</div>
                                </div>
                                <div>
                                    <div class="text-muted small fw-semibold">Recorded By / Operator</div>
                                    <div class="text-dark" id="viewWstCreator">—</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Buyer & Settlement Details -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100 bg-white">
                            <div class="card-header bg-white py-2.5 border-bottom">
                                <h6 class="card-title mb-0 fw-bold text-dark">
                                    <i class="bi bi-person-badge text-primary me-2"></i>Buyer &amp; Payment Settlement
                                </h6>
                            </div>
                            <div class="card-body p-3">
                                <div class="mb-2.5">
                                    <div class="text-muted small fw-semibold">Buyer Name</div>
                                    <div class="fw-bold text-dark" id="viewWstBuyer">—</div>
                                </div>
                                <div class="mb-2.5" id="viewWstCompanyRow">
                                    <div class="text-muted small fw-semibold">Company / Business</div>
                                    <div class="text-dark" id="viewWstCompany">—</div>
                                </div>
                                <div class="mb-2.5" id="viewWstPhoneRow">
                                    <div class="text-muted small fw-semibold">Contact Phone</div>
                                    <div class="text-dark" id="viewWstPhone">—</div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="text-muted small fw-semibold">Payment Mode</div>
                                        <div class="text-dark fw-semibold" id="viewWstMethod">CASH</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted small fw-semibold">Invoice / Ref #</div>
                                        <div class="text-dark" id="viewWstRef">—</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes & Attachment Card -->
                <div class="card border-0 shadow-sm bg-white" id="viewWstExtraCard">
                    <div class="card-body p-3">
                        <div id="viewWstNotesRow" class="mb-2">
                            <div class="text-muted small fw-semibold">Remarks / Notes</div>
                            <div class="text-dark bg-light p-2.5 rounded border small" id="viewWstNotes">—</div>
                        </div>
                        <div id="viewWstBillRow">
                            <div class="text-muted small fw-semibold">Bill / Delivery Proof Attachment</div>
                            <div class="mt-1" id="viewWstBillAttachment">
                                <a href="#" target="_blank" class="btn btn-sm btn-outline-primary" id="viewWstBillLink">
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i>View Uploaded Document
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top py-2.5">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 3. PRINTABLE RECEIPT SLIP MODAL                                           -->
<!-- ========================================================================= -->
<div class="modal fade" id="wastageReceiptModal" tabindex="-1" aria-hidden="true">
    <?php
        $_vBrand = function_exists('getConcernBranding') ? getConcernBranding() : [];
        $_vName = !empty($_vBrand['name']) ? $_vBrand['name'] : 'GRM APPARELS';
        $_vLogo = $_vBrand['logo_url'] ?? '';
        $_vAddr = $_vBrand['address'] ?? '';
        $_vPhone = $_vBrand['phone'] ?? '';
        $_vGst = $_vBrand['gst_number'] ?? '';
    ?>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg">
            <div class="modal-header text-white py-2" style="background: var(--primary, #0f172a);">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-receipt me-1"></i>Wastage Sale Voucher
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="printableReceiptArea">
                <div class="inv-header" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding-bottom:12px;border-bottom:2px solid var(--sidebar-bg,#0f172a);margin-bottom:14px;">
                    <div class="brand-block" style="display:flex;gap:12px;align-items:flex-start;">
                        <?php if (!empty($_vLogo)): ?>
                            <img src="<?= htmlspecialchars($_vLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($_vName, ENT_QUOTES, 'UTF-8') ?>" class="brand-logo" style="max-width:72px;max-height:54px;object-fit:contain;border-radius:6px;">
                        <?php endif; ?>
                        <div>
                            <div class="brand-name fw-bold fs-5 text-dark"><?= htmlspecialchars($_vName) ?></div>
                            <?php if ($_vAddr !== ''): ?><div class="small text-muted"><?= nl2br(htmlspecialchars($_vAddr)) ?></div><?php endif; ?>
                            <?php if ($_vPhone !== ''): ?><div class="small text-muted">Ph: <?= htmlspecialchars($_vPhone) ?></div><?php endif; ?>
                            <?php if ($_vGst !== ''): ?><div class="small fw-semibold">GSTIN: <?= htmlspecialchars($_vGst) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="inv-badge-box text-end">
                        <div class="inv-title fw-bold" style="font-size:16px;color:var(--primary,#4f46e5);letter-spacing:0.04em;">WASTAGE SALE VOUCHER</div>
                        <span class="badge inv-copy-tag mt-1" id="recSaleNo" style="background:var(--primary-light,#eef2ff);color:var(--primary,#4f46e5);border:1px solid var(--primary-tint,#c7d2fe);">WST-2026-0001</span>
                        <div class="small text-muted mt-1">Date: <strong id="recDate" class="text-dark">-</strong></div>
                        <div class="small text-muted">Status: <strong id="recStatus" class="text-dark">-</strong></div>
                    </div>
                </div>
                <div class="row g-2 mb-3 small meta-grid">
                    <div class="col-md-6">
                        <div class="p-2 rounded border bg-light meta-card h-100">
                            <div class="text-uppercase fw-bold text-muted" style="font-size:10.5px;">Buyer / Party</div>
                            <div class="fw-bold text-dark mt-1" id="recBuyer">-</div>
                            <div id="recCompanyRow"><strong>Company:</strong> <span id="recCompany">-</span></div>
                            <div id="recPhoneRow"><strong>Phone:</strong> <span id="recPhone">-</span></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-2 rounded border bg-light meta-card h-100">
                            <div class="text-uppercase fw-bold text-muted" style="font-size:10.5px;">Batch Reference</div>
                            <div id="recBatchRow" class="mt-1"><strong>Cutting Batch:</strong> <span id="recBatch">-</span></div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive mb-3 voucher-table-wrap" style="overflow-x: visible;">
                    <table class="table table-sm small mb-0 items-table" style="width: 100%; table-layout: fixed;">
                        <thead>
                            <tr style="background: var(--sidebar-bg, #0f172a); color: #fff;">
                                <th style="width: 38%; background: var(--sidebar-bg, #0f172a); color: #fff;">Item / Type</th>
                                <th class="text-end" style="width: 20%; background: var(--sidebar-bg, #0f172a); color: #fff;">Weight</th>
                                <th class="text-end" style="width: 20%; background: var(--sidebar-bg, #0f172a); color: #fff;">Rate/kg</th>
                                <th class="text-end" style="width: 22%; background: var(--sidebar-bg, #0f172a); color: #fff;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td id="recType" style="word-break: break-word; font-weight:600;">Fabric Scrap</td>
                                <td class="text-end" id="recWeight">0.00 kg</td>
                                <td class="text-end" id="recRate">₹0.00</td>
                                <td class="text-end fw-bold" id="recTotal">₹0.00</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total Payable:</th>
                                <th class="text-end text-success" id="recTotalFooter">₹0.00</th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Amount Paid:</th>
                                <th class="text-end" id="recPaid">₹0.00</th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Balance Due:</th>
                                <th class="text-end text-danger" id="recDue">₹0.00</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="small text-muted mb-3" id="recNotes"></div>
                <div class="d-flex justify-content-between text-muted small pt-3 border-top inv-footer">
                    <div>Receiver's Signature</div>
                    <div>For <?= htmlspecialchars($_vName) ?> &middot; Authorized Signatory</div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-dark btn-sm px-3" onclick="printReceiptArea()">
                    <i class="bi bi-printer me-1"></i> Print Receipt
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentTotalAvailCuttingWst = 0;

function toggleCuttingBatchRow(id, event) {
    if (event && event.target && event.target.tagName && event.target.tagName.toLowerCase() === 'input') {
        return;
    }
    const cb = document.getElementById('cb_check_' + id);
    if (cb) {
        cb.checked = !cb.checked;
        onCuttingBatchCheckChange();
    }
}

function toggleSelectAllCuttingBatches(checked) {
    const checkboxes = document.querySelectorAll('.cutting-batch-checkbox');
    checkboxes.forEach(cb => cb.checked = checked);
    onCuttingBatchCheckChange();
}

function removeCuttingBatch(id) {
    const cb = document.getElementById('cb_check_' + id);
    if (cb) {
        cb.checked = false;
        onCuttingBatchCheckChange();
    }
}

function onCuttingBatchCheckChange() {
    const checkedBoxes = Array.from(document.querySelectorAll('.cutting-batch-checkbox:checked'));
    const btnText = document.getElementById('cuttingBatchDropdownBtnText');
    const pill = document.getElementById('cuttingBatchSelectedPill');
    const hiddenIdInput = document.getElementById('newCuttingBatchId');
    const infoCard = document.getElementById('newBatchInfoCard');
    const soldAlert = document.getElementById('newBatchSoldAlert');
    const submitBtn = document.getElementById('btnRecordWastageSubmit');
    const weightInput = document.getElementById('newWeight');
    const weightAlert = document.getElementById('newWeightExceedAlert');
    const pillsContainer = document.getElementById('newSelectedBatchesContainer');
    const pillsList = document.getElementById('newSelectedBatchesPills');
    const selectAllCheck = document.getElementById('selectAllCuttingBatchesCheck');
    const allBoxes = document.querySelectorAll('.cutting-batch-checkbox');

    if (selectAllCheck) {
        selectAllCheck.checked = (allBoxes.length > 0 && checkedBoxes.length === allBoxes.length);
    }

    if (checkedBoxes.length === 0) {
        btnText.textContent = '-- Select Cutting Module Wastage / Scrap Batch * --';
        if (pill) pill.classList.add('d-none');
        hiddenIdInput.value = '';
        hiddenIdInput.setAttribute('data-avail-wastage', '0');
        document.getElementById('newProgramId').value = '';
        infoCard.classList.add('d-none');
        if (pillsContainer) pillsContainer.classList.add('d-none');
        if (soldAlert) soldAlert.classList.add('d-none');
        if (weightAlert) weightAlert.classList.add('d-none');
        weightInput.value = '0.00';
        weightInput.setAttribute('max', '0');
        currentTotalAvailCuttingWst = 0;
        onNewWeightChange();
        return;
    }

    let totalAvail = 0;
    let totalWst = 0;
    let totalSold = 0;
    let weightedCostSum = 0;
    let programIds = [];
    let programNos = [];
    let batchNames = [];
    let pillsHtml = '';

    checkedBoxes.forEach(cb => {
        const id = cb.value;
        const bNo = cb.getAttribute('data-batch-no') || '';
        const bName = cb.getAttribute('data-batch-name') || '';
        const pId = cb.getAttribute('data-program-id') || '';
        const pNo = cb.getAttribute('data-program-no') || '';
        const avail = parseFloat(cb.getAttribute('data-avail-wastage')) || 0;
        const tot = parseFloat(cb.getAttribute('data-total-wastage')) || 0;
        const sld = parseFloat(cb.getAttribute('data-sold-wastage')) || 0;
        const rate = parseFloat(cb.getAttribute('data-cost-rate')) || 0;

        totalAvail += avail;
        totalWst += tot;
        totalSold += sld;
        weightedCostSum += (avail * rate);

        if (pId && !programIds.includes(pId)) programIds.push(pId);
        if (pNo && !programNos.includes(pNo)) programNos.push(pNo);
        batchNames.push(`[${bNo}] ${bName}`);

        pillsHtml += `<span class="badge bg-light text-dark border px-2 py-1 d-inline-flex align-items-center gap-1 shadow-xs">
            <strong>${bNo}</strong> (${avail.toFixed(2)} kg)
            <i class="bi bi-x-circle text-danger cursor-pointer ms-1" onclick="removeCuttingBatch(${id})" title="Remove batch"></i>
        </span>`;
    });

    const avgRate = totalAvail > 0 ? (weightedCostSum / totalAvail) : 0;
    currentTotalAvailCuttingWst = totalAvail;

    // Set hidden inputs
    hiddenIdInput.value = checkedBoxes[0].value;
    hiddenIdInput.setAttribute('data-avail-wastage', totalAvail.toFixed(2));
    document.getElementById('newProgramId').value = programIds[0] || '';

    // Update dropdown button text & pill
    if (checkedBoxes.length === 1) {
        const first = checkedBoxes[0];
        btnText.textContent = `[${first.getAttribute('data-batch-no')}] ${first.getAttribute('data-batch-name')} • Avail: ${totalAvail.toFixed(2)} kg`;
        if (pill) {
            pill.textContent = '1 batch';
            pill.classList.remove('d-none');
        }
    } else {
        btnText.textContent = `${checkedBoxes.length} Batches Selected • Total Avail: ${totalAvail.toFixed(2)} kg`;
        if (pill) {
            pill.textContent = `${checkedBoxes.length} batches`;
            pill.classList.remove('d-none');
        }
    }

    // Pills bar
    if (pillsContainer && pillsList) {
        pillsList.innerHTML = `<span class="text-muted small fw-semibold me-1"><i class="bi bi-tags me-1 text-success"></i>Selected (${checkedBoxes.length}):</span> ` + pillsHtml;
        pillsContainer.classList.remove('d-none');
    }

    // Update info card
    if (checkedBoxes.length === 1) {
        const first = checkedBoxes[0];
        document.getElementById('newInfoBatchName').textContent = `${first.getAttribute('data-batch-no')} - ${first.getAttribute('data-batch-name')}`;
        document.getElementById('newInfoProg').textContent = first.getAttribute('data-program-no') ? `(${first.getAttribute('data-program-no')})` : '';
        document.getElementById('newInfoSeller').textContent = first.getAttribute('data-seller') || 'In-House';
    } else {
        document.getElementById('newInfoBatchName').textContent = `Multiple Batches (${checkedBoxes.length} Selected)`;
        document.getElementById('newInfoProg').textContent = programNos.length ? `(Programs: ${programNos.join(', ')})` : '';
        document.getElementById('newInfoSeller').textContent = 'Multiple Sellers / In-House';
    }

    document.getElementById('newInfoTotalWst').textContent = `${totalWst.toFixed(2)} kg`;
    document.getElementById('newInfoSoldWst').textContent = `${totalSold.toFixed(2)} kg`;
    document.getElementById('newInfoAvailWst').textContent = `${totalAvail.toFixed(2)} kg`;
    document.getElementById('newInfoRate').textContent = `${formatCurrency(avgRate)}/kg`;
    infoCard.classList.remove('d-none');

    // Auto set weight to total available weight
    weightInput.value = totalAvail.toFixed(2);
    weightInput.setAttribute('max', totalAvail.toFixed(2));

    // If rate input is empty or 0, suggest average cost rate
    const rateInput = document.getElementById('newRatePerKg');
    if (rateInput && (parseFloat(rateInput.value) <= 0 || !rateInput.value)) {
        if (avgRate > 0) rateInput.value = avgRate.toFixed(2);
    }

    // Auto select Cutting End-Bits
    const typeSelect = document.getElementById('newWastageType');
    if (typeSelect && !typeSelect.value) {
        typeSelect.value = 'CUTTING_END_BITS';
    }

    if (soldAlert) soldAlert.classList.add('d-none');
    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.title = "";
    }

    onNewWeightChange();
}

function onNewCuttingBatchChange(selectEl) {
    onCuttingBatchCheckChange();
}

function onEditCuttingBatchChange(selectEl) {
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const progId = selectedOption.getAttribute('data-program-id') || '';
    document.getElementById('editProgramId').value = progId;
}

// Two-way manual selling price calculation for Record Modal with balance validation
function onNewWeightChange() {
    const w = parseFloat(document.getElementById('newWeight').value) || 0;
    const r = parseFloat(document.getElementById('newRatePerKg').value) || 0;
    const t = parseFloat(document.getElementById('newTotalAmount').value) || 0;
    const selectEl = document.getElementById('newCuttingBatchId');
    const availWst = parseFloat(selectEl?.getAttribute('data-avail-wastage')) || currentTotalAvailCuttingWst || 0;
    const weightAlert = document.getElementById('newWeightExceedAlert');
    const submitBtn = document.getElementById('btnRecordWastageSubmit');

    // Validate weight against available balance
    if (selectEl && selectEl.value) {
        if (availWst <= 0) {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.title = "Cannot save: selected batch wastage is already fully sold.";
            }
        } else if (w > availWst) {
            if (weightAlert) {
                weightAlert.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i>Weight (${w.toFixed(2)} kg) exceeds available balance (${availWst.toFixed(2)} kg)!`;
                weightAlert.classList.remove('d-none');
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.title = `Weight cannot exceed available wastage (${availWst.toFixed(2)} kg)`;
            }
        } else {
            if (weightAlert) weightAlert.classList.add('d-none');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.title = "";
            }
        }
    }

    if (r > 0) {
        const total = w * r;
        document.getElementById('newTotalAmount').value = total > 0 ? total.toFixed(2) : '';
        document.getElementById('newCalcPreview').textContent = `Calculated: ${w.toFixed(2)} kg × ${formatCurrency(r)}/kg = ${formatCurrency(total)}`;
    } else if (t > 0 && w > 0) {
        const rate = t / w;
        document.getElementById('newRatePerKg').value = rate.toFixed(2);
        document.getElementById('newCalcPreview').textContent = `Calculated: ${w.toFixed(2)} kg × ${formatCurrency(rate)}/kg = ${formatCurrency(t)}`;
    } else {
        document.getElementById('newCalcPreview').textContent = `Calculated: ${w.toFixed(2)} kg × ${formatCurrency(r)}/kg = ₹0.00`;
    }
    autoCheckNewPaymentStatus();
}

function onNewRateChange() {
    const w = parseFloat(document.getElementById('newWeight').value) || 0;
    const r = parseFloat(document.getElementById('newRatePerKg').value) || 0;
    const total = w * r;
    document.getElementById('newTotalAmount').value = total > 0 ? total.toFixed(2) : '';
    document.getElementById('newCalcPreview').textContent = `Calculated: ${w.toFixed(2)} kg × ${formatCurrency(r)}/kg = ${formatCurrency(total)}`;
    autoCheckNewPaymentStatus();
}

function onNewTotalChange() {
    const w = parseFloat(document.getElementById('newWeight').value) || 0;
    const t = parseFloat(document.getElementById('newTotalAmount').value) || 0;
    if (w > 0 && t > 0) {
        const rate = t / w;
        document.getElementById('newRatePerKg').value = rate.toFixed(2);
        document.getElementById('newCalcPreview').textContent = `Calculated: ${w.toFixed(2)} kg × ${formatCurrency(rate)}/kg = ${formatCurrency(t)}`;
    } else {
        document.getElementById('newCalcPreview').textContent = `Total Price Entered: ${formatCurrency(t)}`;
    }
    autoCheckNewPaymentStatus();
}

function autoCheckNewPaymentStatus() {
    const total = parseFloat(document.getElementById('newTotalAmount').value) || 0;
    const paid = parseFloat(document.getElementById('newPaidAmount').value) || 0;
    const statusSelect = document.getElementById('newPaymentStatus');

    if (total > 0 && paid >= total) {
        statusSelect.value = 'PAID';
    } else if (paid > 0 && paid < total) {
        statusSelect.value = 'PARTIAL';
    } else {
        statusSelect.value = 'PENDING';
    }
}

// Two-way manual selling price calculation for Edit Modal
function onEditWeightChange() {
    const w = parseFloat(document.getElementById('editWeight').value) || 0;
    const r = parseFloat(document.getElementById('editRatePerKg').value) || 0;
    const t = parseFloat(document.getElementById('editTotalAmount').value) || 0;

    if (r > 0) {
        const total = w * r;
        document.getElementById('editTotalAmount').value = total > 0 ? total.toFixed(2) : '';
    } else if (t > 0 && w > 0) {
        const rate = t / w;
        document.getElementById('editRatePerKg').value = rate.toFixed(2);
    }
}

function onEditRateChange() {
    const w = parseFloat(document.getElementById('editWeight').value) || 0;
    const r = parseFloat(document.getElementById('editRatePerKg').value) || 0;
    const total = w * r;
    document.getElementById('editTotalAmount').value = total > 0 ? total.toFixed(2) : '';
}

function onEditTotalChange() {
    const w = parseFloat(document.getElementById('editWeight').value) || 0;
    const t = parseFloat(document.getElementById('editTotalAmount').value) || 0;
    if (w > 0 && t > 0) {
        const rate = t / w;
        document.getElementById('editRatePerKg').value = rate.toFixed(2);
    }
}

function openEditWastageModal(data) {
    document.getElementById('editWastageForm').action = '<?= url('production/wastage/update') ?>/' + data.id;
    document.getElementById('editCuttingBatchId').value = data.cutting_batch_id || '';
    document.getElementById('editProgramId').value = data.program_id || '';
    document.getElementById('editBuyerName').value = data.buyer_name || '';
    document.getElementById('editBuyerPhone').value = (data.buyer_phone || '').replace(/[^0-9]/g, '').slice(0, 10);
    document.getElementById('editBuyerCompany').value = data.buyer_company || '';
    document.getElementById('editWastageType').value = data.wastage_type || 'CUTTING_END_BITS';
    document.getElementById('editWeight').value = parseFloat(data.weight).toFixed(2);
    document.getElementById('editRatePerKg').value = parseFloat(data.rate_per_kg).toFixed(2);
    document.getElementById('editTotalAmount').value = parseFloat(data.total_amount).toFixed(2);
    document.getElementById('editPaidAmount').value = parseFloat(data.paid_amount || 0).toFixed(2);
    document.getElementById('editSaleDate').value = data.sale_date || '';

    const modal = new bootstrap.Modal(document.getElementById('editWastageModal'));
    modal.show();
}

let currentWastageSaleId = null;

function openWastageDetails(id) {
    currentWastageSaleId = id;
    fetch('<?= url('production/wastage/receipt') ?>/' + id)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.sale) {
                const s = res.sale;
                document.getElementById('viewWstSaleNo').textContent = s.sale_number || ('WST-' + s.id);

                const statusBadge = document.getElementById('viewWstStatusBadge');
                const status = (s.payment_status || 'PENDING').toUpperCase();
                statusBadge.textContent = status;
                if (status === 'PAID') {
                    statusBadge.className = 'badge bg-success';
                } else if (status === 'PARTIAL') {
                    statusBadge.className = 'badge bg-warning text-dark';
                } else if (status === 'CANCELLED') {
                    statusBadge.className = 'badge bg-danger';
                } else {
                    statusBadge.className = 'badge bg-secondary';
                }

                // Summary metric cards
                document.getElementById('viewWstQty').textContent = parseFloat(s.weight || 0).toFixed(2) + ' KG';
                document.getElementById('viewWstType').textContent = (s.wastage_type || 'FABRIC SCRAP').replace(/_/g, ' ');
                document.getElementById('viewWstRate').textContent = '₹' + parseFloat(s.rate_per_kg || 0).toFixed(2) + ' / KG';
                document.getElementById('viewWstTotal').textContent = '₹' + parseFloat(s.total_amount || 0).toFixed(2);

                const total = parseFloat(s.total_amount || 0);
                const paid = parseFloat(s.paid_amount || 0);
                const due = Math.max(0, total - paid);
                document.getElementById('viewWstDue').textContent = '₹' + due.toFixed(2);
                document.getElementById('viewWstPaidSub').textContent = 'Paid: ₹' + paid.toFixed(2);

                // Origin & Context
                document.getElementById('viewWstBatch').textContent = s.cutting_batch_number ? (s.cutting_batch_number + (s.cutting_batch_name ? ' (' + s.cutting_batch_name + ')' : '')) : 'Direct / Unlinked';
                document.getElementById('viewWstProgram').textContent = s.program_number ? (s.program_number + (s.program_name ? ' (' + s.program_name + ')' : '')) : '—';
                document.getElementById('viewWstDate').textContent = s.sale_date || s.created_at || '—';
                document.getElementById('viewWstCreator').textContent = s.created_by_name || 'System Staff';

                // Buyer & Settlement
                document.getElementById('viewWstBuyer').textContent = s.buyer_name || '—';

                if (s.buyer_company) {
                    document.getElementById('viewWstCompanyRow').classList.remove('d-none');
                    document.getElementById('viewWstCompany').textContent = s.buyer_company;
                } else {
                    document.getElementById('viewWstCompanyRow').classList.add('d-none');
                }

                if (s.buyer_phone) {
                    document.getElementById('viewWstPhoneRow').classList.remove('d-none');
                    document.getElementById('viewWstPhone').textContent = s.buyer_phone;
                } else {
                    document.getElementById('viewWstPhoneRow').classList.add('d-none');
                }

                document.getElementById('viewWstMethod').textContent = (s.payment_method || 'CASH').replace(/_/g, ' ');
                document.getElementById('viewWstRef').textContent = s.payment_reference || s.invoice_number || '—';

                // Notes
                if (s.notes && s.notes.trim()) {
                    document.getElementById('viewWstNotesRow').classList.remove('d-none');
                    document.getElementById('viewWstNotes').textContent = s.notes;
                } else {
                    document.getElementById('viewWstNotesRow').classList.add('d-none');
                }

                // Bill proof attachment
                if (s.photo_url) {
                    document.getElementById('viewWstBillRow').classList.remove('d-none');
                    document.getElementById('viewWstBillLink').href = '<?= url('') ?>/' + s.photo_url;
                } else {
                    document.getElementById('viewWstBillRow').classList.add('d-none');
                }

                const modal = new bootstrap.Modal(document.getElementById('wastageDetailsModal'));
                modal.show();
            }
        })
        .catch(err => {
            console.error('Error fetching wastage details:', err);
            alert('Failed to load sale details.');
        });
}

function openPrintFromWastageDetails() {
    const detailsModalEl = document.getElementById('wastageDetailsModal');
    if (detailsModalEl) {
        const modalInstance = bootstrap.Modal.getInstance(detailsModalEl);
        if (modalInstance) modalInstance.hide();
    }
    if (currentWastageSaleId) {
        openWastageReceipt(currentWastageSaleId);
    }
}

function openWastageReceipt(id) {
    fetch('<?= url('production/wastage/receipt') ?>/' + id)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.sale) {
                const s = res.sale;
                document.getElementById('recSaleNo').textContent = s.sale_number;
                document.getElementById('recDate').textContent = s.sale_date;
                document.getElementById('recStatus').textContent = s.payment_status;
                document.getElementById('recBuyer').textContent = s.buyer_name;
                document.getElementById('recCompany').textContent = s.buyer_company || '-';
                document.getElementById('recPhone').textContent = s.buyer_phone || '-';
                
                if (s.cutting_batch_number) {
                    document.getElementById('recBatchRow').classList.remove('d-none');
                    document.getElementById('recBatch').textContent = s.cutting_batch_number + (s.cutting_batch_name ? (' - ' + s.cutting_batch_name) : '');
                } else {
                    document.getElementById('recBatchRow').classList.add('d-none');
                }

                document.getElementById('recType').textContent = s.wastage_type.replace(/_/g, ' ');
                document.getElementById('recWeight').textContent = parseFloat(s.weight).toFixed(2) + ' kg';
                document.getElementById('recRate').textContent = '₹' + parseFloat(s.rate_per_kg).toFixed(2);
                document.getElementById('recTotal').textContent = '₹' + parseFloat(s.total_amount).toFixed(2);
                document.getElementById('recTotalFooter').textContent = '₹' + parseFloat(s.total_amount).toFixed(2);
                document.getElementById('recPaid').textContent = '₹' + parseFloat(s.paid_amount).toFixed(2);
                const due = Math.max(0, parseFloat(s.total_amount) - parseFloat(s.paid_amount));
                document.getElementById('recDue').textContent = '₹' + due.toFixed(2);
                document.getElementById('recNotes').textContent = s.notes ? ('Remarks: ' + s.notes) : '';

                const modal = new bootstrap.Modal(document.getElementById('wastageReceiptModal'));
                modal.show();
            }
        })
        .catch(err => {
            console.error('Error fetching receipt data:', err);
            alert('Failed to load sale voucher.');
        });
}

function printReceiptArea() {
    printVoucherDocument('printableReceiptArea', 'Production Scrap & Wastage Sales Voucher');
}

function printVoucherDocument(areaId, docTitle) {
    const el = document.getElementById(areaId);
    if (!el) return;

    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    iframe.setAttribute('aria-hidden', 'true');
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>${docTitle || 'Sales Voucher'}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #fff !important;
            color: #111 !important;
            margin: 0;
            padding: 16px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .voucher-sheet {
            max-width: 210mm;
            margin: 0 auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 14mm;
            background: #fff;
        }
        <?php
            $_wTheme = class_exists('SettingsService') ? SettingsService::getThemeConfig() : ['primary' => '#4f46e5', 'primary_light' => '#eef2ff', 'primary_tint' => '#c7d2fe', 'sidebar_bg' => '#0f172a'];
        ?>
        :root {
            --primary: <?= htmlspecialchars((string)$_wTheme['primary'], ENT_QUOTES, 'UTF-8') ?>;
            --primary-light: <?= htmlspecialchars((string)$_wTheme['primary_light'], ENT_QUOTES, 'UTF-8') ?>;
            --primary-tint: <?= htmlspecialchars((string)$_wTheme['primary_tint'], ENT_QUOTES, 'UTF-8') ?>;
            --sidebar-bg: <?= htmlspecialchars((string)$_wTheme['sidebar_bg'], ENT_QUOTES, 'UTF-8') ?>;
        }
        .table-responsive {
            overflow: visible !important;
            overflow-x: visible !important;
            display: block !important;
            width: 100% !important;
        }
        table {
            width: 100% !important;
            table-layout: fixed !important;
            border-collapse: collapse !important;
            margin-bottom: 0 !important;
        }
        th, td {
            vertical-align: middle !important;
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
            font-size: 13px !important;
            padding: 7px 8px !important;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        thead th {
            background-color: var(--sidebar-bg, #0f172a) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            text-transform: uppercase;
            font-size: 11px !important;
        }
        tfoot th {
            background-color: #f8fafc !important;
            color: #0f172a !important;
            font-weight: 700 !important;
        }
        .badge {
            display: inline-block !important;
            padding: 3px 9px !important;
            font-size: 11px !important;
            border: 1px solid var(--primary-tint, #c7d2fe) !important;
            background-color: var(--primary-light, #eef2ff) !important;
            color: var(--primary, #4f46e5) !important;
            border-radius: 999px !important;
        }
        hr {
            margin: 12px 0 !important;
            border-top: 1px solid #dee2e6 !important;
            opacity: 1 !important;
        }
        .text-success { color: #198754 !important; }
        .text-danger { color: #dc3545 !important; }
        .text-muted { color: #6c757d !important; }
        .fw-bold { font-weight: 700 !important; }
        @media print {
            body {
                padding: 0 !important;
            }
            .voucher-sheet {
                border: 1px solid #ccc !important;
                padding: 20px !important;
                max-width: 100% !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .table-responsive {
                overflow: visible !important;
                overflow-x: visible !important;
            }
        }
    </style>
</head>
<body>
    <div class="voucher-sheet">
        ${el.innerHTML}
    </div>
</body>
</html>`);
    doc.close();

    iframe.contentWindow.focus();
    setTimeout(() => {
        iframe.contentWindow.print();
        setTimeout(() => {
            if (iframe.parentNode) {
                document.body.removeChild(iframe);
            }
        }, 1500);
    }, 300);
}

// Client-side Validation Handlers
document.addEventListener('DOMContentLoaded', function() {
    const recordForm = document.getElementById('recordWastageForm');
    if (recordForm) {
        recordForm.addEventListener('submit', function(e) {
            const batchId = document.getElementById('newCuttingBatchId').value;
            const buyerName = document.getElementById('newBuyerName').value.trim();
            const buyerPhone = document.getElementById('newBuyerPhone').value.trim();
            const buyerCompany = document.getElementById('newBuyerCompany').value.trim();
            const wastageType = document.getElementById('newWastageType').value;
            const weight = parseFloat(document.getElementById('newWeight').value) || 0;
            const rate = parseFloat(document.getElementById('newRatePerKg').value) || 0;
            const total = parseFloat(document.getElementById('newTotalAmount').value) || 0;
            const paid = document.getElementById('newPaidAmount').value.trim();
            const status = document.getElementById('newPaymentStatus').value;
            const method = document.getElementById('newPaymentMethod').value;
            const date = document.getElementById('newSaleDate').value.trim();

            if (!batchId) {
                e.preventDefault();
                alert('Select Cutting Module Wastage / Scrap Batch is required. Please check at least one batch from the dropdown.');
                const btn = document.getElementById('cuttingBatchDropdownBtn');
                if (btn) btn.focus();
                return false;
            }
            if (!buyerName) {
                e.preventDefault();
                alert('Scrap Buyer / Vendor Name is required.');
                document.getElementById('newBuyerName').focus();
                return false;
            }
            if (!buyerPhone || !/^[0-9]{10}$/.test(buyerPhone)) {
                e.preventDefault();
                alert('Buyer Phone / Mobile is required and must be exactly 10 digits.');
                document.getElementById('newBuyerPhone').focus();
                return false;
            }
            if (!buyerCompany) {
                e.preventDefault();
                alert('Buyer Company / Business Name is required.');
                document.getElementById('newBuyerCompany').focus();
                return false;
            }
            if (!wastageType) {
                e.preventDefault();
                alert('Wastage Category is required.');
                document.getElementById('newWastageType').focus();
                return false;
            }
            if (weight <= 0) {
                e.preventDefault();
                alert('Wastage Weight must be greater than 0.');
                document.getElementById('newWeight').focus();
                return false;
            }
            if (rate <= 0 && total <= 0) {
                e.preventDefault();
                alert('Selling Price & Quantity (Manual Entry) is required. Enter Rate per kg or Total Sale Price.');
                document.getElementById('newRatePerKg').focus();
                return false;
            }
            if (paid === '' || isNaN(parseFloat(paid)) || parseFloat(paid) < 0) {
                e.preventDefault();
                alert('Amount Received (₹) is required (enter 0 if unpaid).');
                document.getElementById('newPaidAmount').focus();
                return false;
            }
            if (!date) {
                e.preventDefault();
                alert('Sale Date is required.');
                document.getElementById('newSaleDate').focus();
                return false;
            }
        });
    }

    const editForm = document.getElementById('editWastageForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            const batchId = document.getElementById('editCuttingBatchId').value;
            const buyerName = document.getElementById('editBuyerName').value.trim();
            const buyerPhone = document.getElementById('editBuyerPhone').value.trim();
            const buyerCompany = document.getElementById('editBuyerCompany').value.trim();
            const wastageType = document.getElementById('editWastageType').value;
            const weight = parseFloat(document.getElementById('editWeight').value) || 0;
            const rate = parseFloat(document.getElementById('editRatePerKg').value) || 0;
            const total = parseFloat(document.getElementById('editTotalAmount').value) || 0;
            const paid = document.getElementById('editPaidAmount').value.trim();
            const status = document.getElementById('editPaymentStatus').value;
            const method = document.getElementById('editPaymentMethod').value;
            const date = document.getElementById('editSaleDate').value.trim();

            if (!batchId) {
                e.preventDefault();
                alert('Select Cutting Module Wastage / Scrap Batch is required.');
                document.getElementById('editCuttingBatchId').focus();
                return false;
            }
            if (!buyerName) {
                e.preventDefault();
                alert('Scrap Buyer / Vendor Name is required.');
                document.getElementById('editBuyerName').focus();
                return false;
            }
            if (!buyerPhone || !/^[0-9]{10}$/.test(buyerPhone)) {
                e.preventDefault();
                alert('Buyer Phone / Mobile is required and must be exactly 10 digits.');
                document.getElementById('editBuyerPhone').focus();
                return false;
            }
            if (!buyerCompany) {
                e.preventDefault();
                alert('Buyer Company / Business Name is required.');
                document.getElementById('editBuyerCompany').focus();
                return false;
            }
            if (!wastageType) {
                e.preventDefault();
                alert('Wastage Category is required.');
                document.getElementById('editWastageType').focus();
                return false;
            }
            if (weight <= 0) {
                e.preventDefault();
                alert('Wastage Weight must be greater than 0.');
                document.getElementById('editWeight').focus();
                return false;
            }
            if (rate <= 0 && total <= 0) {
                e.preventDefault();
                alert('Selling Price & Quantity (Manual Entry) is required. Enter Rate per kg or Total Sale Price.');
                document.getElementById('editRatePerKg').focus();
                return false;
            }
            if (paid === '' || isNaN(parseFloat(paid)) || parseFloat(paid) < 0) {
                e.preventDefault();
                alert('Amount Received (₹) is required (enter 0 if unpaid).');
                document.getElementById('editPaidAmount').focus();
                return false;
            }
            if (!date) {
                e.preventDefault();
                alert('Sale Date is required.');
                document.getElementById('editSaleDate').focus();
                return false;
            }
        });
    }

    // Auto-select first batch on Record Wastage Modal shown if none checked
    const recordModal = document.getElementById('recordWastageModal');
    if (recordModal) {
        recordModal.addEventListener('shown.bs.modal', function() {
            const checked = document.querySelectorAll('.cutting-batch-checkbox:checked');
            const allBoxes = document.querySelectorAll('.cutting-batch-checkbox');
            if (checked.length === 0 && allBoxes.length > 0) {
                allBoxes[0].checked = true;
                onCuttingBatchCheckChange();
            }
        });
    }

    // Initialize Wastage Sales Table Pagination
    if (typeof window.initClientPagination === 'function' && document.getElementById('wastageTable')) {
        const wastagePagination = window.initClientPagination({
            container: '#wastageTable tbody',
            itemSelector: 'tr.wastage-row',
            footer: '#wastagePaginationFooter',
            infoEl: '#wastagePageInfo',
            paginationList: '#wastagePaginationList',
            pageSizeSelect: '#wastagePageSizeSelect',
            pageSize: 10,
            itemName: 'sales'
        });

        const searchInput = document.getElementById('wastageSearchInput');
        if (searchInput && wastagePagination) {
            let debounceTimer;
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    const q = searchInput.value.trim().toLowerCase();
                    wastagePagination.filter(row => {
                        if (!q) return true;
                        const text = (row.textContent || '').toLowerCase();
                        return text.includes(q);
                    });
                }, 150);
            });
        }
    }

    const wastageCatList = document.getElementById('newWastageCatList');
    const wastageCatHidden = document.getElementById('newWastageType');
    const wastageCatLabel = document.getElementById('newWastageTypeLabel');
    const addWastageCatInput = document.getElementById('addNewWastageCatInput');
    const btnAddWastageCat = document.getElementById('btnAddNewWastageCat');

    function syncWastageCategories() {
        if (!wastageCatList) return;
        const checked = Array.from(wastageCatList.querySelectorAll('.wastage-cat-cb:checked'));
        if (wastageCatHidden) {
            wastageCatHidden.value = checked.map(cb => cb.value).join(', ');
        }
        if (wastageCatLabel) {
            wastageCatLabel.textContent = checked.length
                ? checked.map(cb => cb.dataset.label || cb.value).join(', ')
                : '-- Select Wastage Category * --';
        }
    }

    wastageCatList?.addEventListener('change', (e) => {
        if (e.target.classList.contains('wastage-cat-cb')) syncWastageCategories();
    });

    document.getElementById('btnClearAllWastageCat')?.addEventListener('click', () => {
        wastageCatList?.querySelectorAll('.wastage-cat-cb').forEach(cb => { cb.checked = false; });
        syncWastageCategories();
    });

    function appendCustomWastageCategory(code, name, checkIt = false) {
        if (!wastageCatList || wastageCatList.querySelector(`.wastage-cat-cb[value="${CSS.escape(code)}"]`)) return;
        const lbl = document.createElement('label');
        lbl.className = 'dropdown-item d-flex align-items-center gap-2 rounded py-1.5 px-2';
        lbl.style.cursor = 'pointer';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.className = 'form-check-input mt-0 wastage-cat-cb';
        cb.value = code;
        cb.dataset.label = name;
        cb.checked = checkIt;
        const span = document.createElement('span');
        span.textContent = name;
        lbl.appendChild(cb);
        lbl.appendChild(span);
        wastageCatList.appendChild(lbl);

        const editSel = document.getElementById('editWastageType');
        if (editSel && !editSel.querySelector(`option[value="${CSS.escape(code)}"]`)) {
            const opt = document.createElement('option');
            opt.value = code;
            opt.textContent = name;
            editSel.appendChild(opt);
        }
    }

    try {
        const savedCats = JSON.parse(localStorage.getItem('grm_custom_wastage_categories') || '[]');
        if (Array.isArray(savedCats)) {
            savedCats.forEach(c => { if (c && c.code && c.name) appendCustomWastageCategory(c.code, c.name, false); });
        }
    } catch (e) {}

    btnAddWastageCat?.addEventListener('click', () => {
        const name = (addWastageCatInput?.value || '').trim();
        if (!name || !wastageCatList) return;
        const code = name.toUpperCase().replace(/[^A-Z0-9]+/g, '_').replace(/^_|_$/g, '') || name;
        appendCustomWastageCategory(code, name, true);
        try {
            const savedCats = JSON.parse(localStorage.getItem('grm_custom_wastage_categories') || '[]');
            const list = Array.isArray(savedCats) ? savedCats : [];
            if (!list.some(c => c.code === code)) {
                list.push({ code, name });
                localStorage.setItem('grm_custom_wastage_categories', JSON.stringify(list));
            }
        } catch (e) {}
        if (addWastageCatInput) addWastageCatInput.value = '';
        syncWastageCategories();
    });
});
</script>
