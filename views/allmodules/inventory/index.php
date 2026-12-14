<?php
// views/production/inventory/index.php
// Production & Inventory: Stitching Stock & Third-Party Products
$activeTab = $activeTab ?? 'all';
$stockState = $stockState ?? '';
$inventoryVariantCount = array_sum(array_map(
    static fn(array $batch): int => count($batch['variants'] ?? []),
    $batches
));
?>
<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-box2-heart me-2 text-success"></i>Production Inventory &amp; Finished Goods</h2>

    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" class="btn btn-outline-success shadow-sm fw-semibold" onclick="openProductMonthlyExportModal(0, 0)">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Product Monthly Export
        </button>
        <button type="button" class="btn <?= $activeTab === 'ledger' ? 'btn-primary' : 'btn-outline-primary' ?> shadow-sm fw-semibold" onclick="openFloatingStockLedger(0)">
            <i class="bi bi-journal-text me-1"></i> Stock Ledger (+/-)
        </button>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Total Available Stock</div>
                    <div class="fw-bold text-success fs-3 mt-1"><?= formatCleanNumber($stats['total_remaining_pieces'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">pcs</span></div>
                    <div class="small text-muted mt-2 text-truncate"><i class="bi bi-check2-circle text-success me-1"></i>Ready for Allocation</div>
                </div>
                <div class="bg-success-subtle text-success revenue-kpi-icon">
                    <i class="bi bi-box-seam-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <?php 
                        $hasStitching = ($stats['stitching_pieces'] ?? 0) > 0;
                        $hasInward = ($stats['inward_pieces'] ?? 0) > 0;
                        $primaryStockTitle = $hasStitching ? 'Production Stitching Stock' : ($hasInward ? 'Inward Finished Stock' : 'Production Stitching Stock');
                        $primaryStockPieces = $hasStitching ? ($stats['stitching_pieces'] ?? 0) : ($stats['inward_pieces'] ?? 0);
                        $primaryStockVal = $hasStitching ? ($stats['stitching_val'] ?? 0) : ($stats['inward_val'] ?? 0);
                    ?>
                    <div class="text-uppercase fw-semibold text-muted small"><?= $primaryStockTitle ?></div>
                    <div class="fw-bold text-primary fs-3 mt-1"><?= formatCleanNumber($primaryStockPieces) ?> <span class="fs-6 fw-normal text-muted">pcs</span></div>
                    <div class="small text-muted mt-2 text-truncate"><i class="bi <?= $hasStitching ? 'bi-scissors' : ($hasInward ? 'bi-box-arrow-in-down' : 'bi-scissors') ?> text-primary me-1"></i>Est. Val: <?= formatCurrency((float)($primaryStockVal)) ?></div>
                </div>
                <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                    <i class="bi <?= $hasStitching ? 'bi-scissors' : ($hasInward ? 'bi-box-arrow-in-down' : 'bi-scissors') ?> fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Third-Party Products</div>
                    <div class="fw-bold text-warning-emphasis fs-3 mt-1"><?= formatCleanNumber($stats['third_party_pieces'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">pcs</span></div>
                    <div class="small text-muted mt-2 text-truncate"><i class="bi bi-bag-check-fill text-warning me-1"></i>Est. Val: <?= formatCurrency((float)($stats['third_party_val'] ?? 0)) ?></div>
                </div>
                <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                    <i class="bi bi-bag-check-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-danger border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Outward / Dispatched</div>
                    <div class="fw-bold text-danger fs-3 mt-1"><?= formatCleanNumber($stats['total_outwarded_pieces'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">pcs</span></div>
                    <div class="small text-muted mt-2 text-truncate"><i class="bi bi-truck text-danger me-1"></i>Dispatched to Warehouse/Billed</div>
                </div>
                <div class="bg-danger-subtle text-danger revenue-kpi-icon">
                    <i class="bi bi-truck fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Navigation Tabs (Image 2 style) -->
<ul class="nav nav-pills mb-4 gap-2 flex-wrap" id="inventoryNavTabs">
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab === 'all' || empty($activeTab)) ? 'active bg-dark text-white shadow-sm' : 'bg-white text-dark border' ?> fw-semibold px-4 py-2 rounded-pill" href="<?= url('production/inventory?tab=all' . (!empty($categoryFilter) ? '&category_id=' . $categoryFilter : '') . (!empty($stockState) ? '&stock_state=' . $stockState : '') . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>">
            <i class="bi bi-collection me-1"></i> All Stock (<?= ($stats['stitching_count'] ?? 0) + ($stats['third_party_count'] ?? 0) + ($stats['inward_count'] ?? 0) ?>)
        </a>
    </li>
    <?php if (($stats['inward_count'] ?? 0) > 0): ?>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab === 'inward') ? 'active bg-info text-white shadow-sm' : 'bg-white text-dark border' ?> fw-semibold px-4 py-2 rounded-pill" href="<?= url('production/inventory?tab=inward' . (!empty($categoryFilter) ? '&category_id=' . $categoryFilter : '') . (!empty($stockState) ? '&stock_state=' . $stockState : '') . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>">
            <i class="bi bi-box-arrow-in-down me-1"></i> Inwarded Finished Goods (<?= $stats['inward_count'] ?? 0 ?>)
        </a>
    </li>
    <?php endif; ?>
    <?php if (($stats['stitching_count'] ?? 0) > 0 || ($stats['inward_count'] ?? 0) === 0): ?>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab === 'stitching') ? 'active bg-success text-white shadow-sm' : 'bg-white text-dark border' ?> fw-semibold px-4 py-2 rounded-pill" href="<?= url('production/inventory?tab=stitching' . (!empty($categoryFilter) ? '&category_id=' . $categoryFilter : '') . (!empty($stockState) ? '&stock_state=' . $stockState : '') . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>">
            <i class="bi bi-scissors me-1"></i> Production Stitching Stock (<?= $stats['stitching_count'] ?? 0 ?>)
        </a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab === 'third_party') ? 'active bg-primary text-white shadow-sm' : 'bg-white text-dark border' ?> fw-semibold px-4 py-2 rounded-pill" href="<?= url('production/inventory?tab=third_party' . (!empty($categoryFilter) ? '&category_id=' . $categoryFilter : '') . (!empty($stockState) ? '&stock_state=' . $stockState : '') . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>">
            <i class="bi bi-box-seam me-1"></i> Third-Party Products (<?= $stats['third_party_count'] ?? 0 ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab === 'fabric_rolls') ? 'active bg-primary text-white shadow-sm' : 'bg-white text-dark border' ?> fw-semibold px-4 py-2 rounded-pill" href="<?= url('production/inventory?tab=fabric_rolls' . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>">
            <i class="bi bi-disc me-1"></i> Fabric Rolls (<?= (int)($fabricRollCount ?? 0) ?>)
        </a>
    </li>
</ul>

<?php if ($activeTab === 'ledger'): ?>
<?php
    $txLabelMap = [
        'PRODUCTION_RECEIPT'   => ['Warehouse Inward', 'bg-success-subtle text-success border-success-subtle', 'bi-box-arrow-in-down'],
        'PRODUCTION_SALE'      => ['POS Bill Sale', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-receipt'],
        'OUTWARD_DISPATCH'     => ['Outward Dispatch', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-truck'],
        'OUTWARD_CANCEL'       => ['Outward Cancelled', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-arrow-counterclockwise'],
        'QC_INSPECTION_PASSED' => ['QC / Stock Added', 'bg-success-subtle text-success border-success-subtle', 'bi-patch-check'],
        'PURCHASE_RECEIPT'     => ['Purchase / Mapping Added', 'bg-success-subtle text-success border-success-subtle', 'bi-bag-plus'],
        'RETURN_RESTOCK'       => ['Customer Return Restock', 'bg-success-subtle text-success border-success-subtle', 'bi-arrow-return-left'],
        'RETURN_DAMAGED'       => ['Return Damaged', 'bg-warning-subtle text-warning-emphasis border-warning-subtle', 'bi-exclamation-triangle'],
        'DAMAGE_QUARANTINE'    => ['Damage Quarantine', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-exclamation-octagon'],
        'INWARD_REVERSAL'      => ['Inward Deleted / Reversed', 'bg-warning-subtle text-warning-emphasis border-warning-subtle', 'bi-arrow-counterclockwise'],
        'BILL_EDIT_REVERSAL'   => ['Bill Edit Restored', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-pencil-square'],
        'BILL_DELETE_REVERSAL' => ['Bill Deleted Restored', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-trash'],
        'STOCK_ADJUSTMENT'     => ['Stock Adjustment', 'bg-primary-subtle text-primary border-primary-subtle', 'bi-sliders'],
    ];
    $ledgerSum = $ledgerSummary ?? ['total_added' => 0, 'total_reduced' => 0, 'net_change' => 0, 'entry_count' => 0];
?>
<!-- Stock Ledger KPI Summary Strip -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 border-start border-success border-4 shadow-sm p-3 h-100">
            <div class="text-uppercase small fw-semibold text-muted">Total Added (+)</div>
            <div class="fs-4 fw-bold text-success mt-1">+<?= formatCleanNumber((float)$ledgerSum['total_added'], 0) ?> <span class="fs-6 fw-normal text-muted">pcs</span></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 border-start border-danger border-4 shadow-sm p-3 h-100">
            <div class="text-uppercase small fw-semibold text-muted">Total Reduced (-)</div>
            <div class="fs-4 fw-bold text-danger mt-1">-<?= formatCleanNumber((float)$ledgerSum['total_reduced'], 0) ?> <span class="fs-6 fw-normal text-muted">pcs</span></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 border-start border-primary border-4 shadow-sm p-3 h-100">
            <div class="text-uppercase small fw-semibold text-muted">Net Stock Movement</div>
            <?php $netMov = (float)$ledgerSum['net_change']; ?>
            <div class="fs-4 fw-bold <?= $netMov >= 0 ? 'text-primary' : 'text-danger' ?> mt-1">
                <?= $netMov > 0 ? '+' : '' ?><?= formatCleanNumber($netMov, 0) ?> <span class="fs-6 fw-normal text-muted">pcs</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 border-start border-secondary border-4 shadow-sm p-3 h-100">
            <div class="text-uppercase small fw-semibold text-muted">Ledger Entries</div>
            <div class="fs-4 fw-bold text-dark mt-1"><?= formatCleanNumber((int)$ledgerSum['entry_count']) ?></div>
        </div>
    </div>
</div>

<!-- Stock Ledger Filter Bar -->
<div class="card mb-4 shadow-sm border">
    <div class="card-body p-3">
        <form method="GET" action="<?= url('production/inventory') ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="ledger">
            <div class="col-lg-2 col-md-4">
                <label class="form-label small text-muted fw-semibold mb-1">Movement</label>
                <select name="tx_flow" class="form-select form-select-sm" style="height: 38px;" onchange="this.form.submit()">
                    <option value="">All (+ / -)</option>
                    <option value="IN" <?= ($ledgerFlow ?? '') === 'IN' ? 'selected' : '' ?>>Added (+) Only</option>
                    <option value="OUT" <?= ($ledgerFlow ?? '') === 'OUT' ? 'selected' : '' ?>>Reduced (-) Only</option>
                </select>
            </div>
            <div class="col-lg-3 col-md-4">
                <label class="form-label small text-muted fw-semibold mb-1">Product / Variant</label>
                <select name="variant_id" class="form-select form-select-sm" style="height: 38px;" onchange="this.form.submit()">
                    <option value="">All Variants</option>
                    <?php foreach ($ledgerVariantOptions ?? [] as $lv): ?>
                        <option value="<?= (int)$lv['variant_id'] ?>" <?= (int)($ledgerVariantId ?? 0) === (int)$lv['variant_id'] ? 'selected' : '' ?>>
                            <?= e($lv['variant_code']) ?> — <?= e($lv['product_name']) ?> (<?= e($lv['size_name']) ?>/<?= e($lv['color_name']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small text-muted fw-semibold mb-1">Action Type</label>
                <select name="tx_type" class="form-select form-select-sm" style="height: 38px;" onchange="this.form.submit()">
                    <option value="">All Actions</option>
                    <?php foreach ($ledgerTypeOptions ?? [] as $lt): ?>
                        <?php $lbl = $txLabelMap[$lt][0] ?? ucwords(strtolower(str_replace('_', ' ', $lt))); ?>
                        <option value="<?= e($lt) ?>" <?= ($ledgerType ?? '') === $lt ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small text-muted fw-semibold mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" style="height: 38px;" value="<?= e($ledgerFromDate ?? '') ?>">
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small text-muted fw-semibold mb-1">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" style="height: 38px;" value="<?= e($ledgerToDate ?? '') ?>">
            </div>
            <div class="col-lg-1 col-md-4 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-semibold" style="height: 38px;" title="Apply Filter"><i class="bi bi-filter"></i></button>
                <a href="<?= url('production/inventory?tab=ledger') ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" style="height: 38px; width: 38px;" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
            <div class="col-12 mt-2">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search Variant ID, SKU, product name, location, reference notes, staff..." value="<?= e($search ?? '') ?>">
                    <button type="submit" class="btn btn-outline-primary fw-semibold px-3">Search Ledger</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Stock Ledger Table -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-journal-text me-2 text-primary"></i>Stock Movement Ledger (Additions &amp; Reductions)</h5>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($ledgerEntries ?? []) ?> Shown</span>
        </div>
        <?php
            $tabLedgerExportParams = [
                'tx_flow'     => $ledgerFlow ?? '',
                'variant_id'  => (int)($ledgerVariantId ?? 0),
                'tx_type'     => $ledgerType ?? '',
                'category_id' => (int)($categoryFilter ?? 0),
                'from_date'   => $ledgerFromDate ?? '',
                'to_date'     => $ledgerToDate ?? '',
                'search'      => $search ?? '',
            ];
            $tabLedgerExportQs = http_build_query(array_filter($tabLedgerExportParams, static fn($v) => $v !== '' && $v !== 0));
            $tabLedgerExportBase = url('allmodules/inventory/stock-ledger-export');
            $tabLedgerCsvUrl = $tabLedgerExportBase . '?format=CSV' . ($tabLedgerExportQs ? '&' . $tabLedgerExportQs : '');
            $tabLedgerPrintUrl = $tabLedgerExportBase . '?format=PRINT' . ($tabLedgerExportQs ? '&' . $tabLedgerExportQs : '');
        ?>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <small class="text-muted d-none d-md-inline">Latest 500 stock movements</small>
            <a href="<?= e($tabLedgerCsvUrl) ?>" class="btn btn-sm btn-outline-success fw-semibold">
                <i class="bi bi-file-earmark-excel me-1"></i>Export CSV
            </a>
            <a href="<?= e($tabLedgerPrintUrl) ?>" target="_blank" class="btn btn-sm btn-outline-primary fw-semibold">
                <i class="bi bi-printer me-1"></i>Print / PDF
            </a>
            <?php if ((function_exists('isSuperAdmin') && isSuperAdmin()) || (function_exists('isAdmin') && isAdmin())): ?>
                <a href="<?= e($tabLedgerCsvUrl . '&overall=1') ?>" class="btn btn-sm btn-outline-dark fw-semibold" title="Admin Overall Stock Ledger across all concerns">
                    <i class="bi bi-globe me-1"></i>Overall CSV
                </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size: 12px; --bs-table-cell-padding-y: 0.25rem; --bs-table-cell-padding-x: 0.45rem;">
                <thead class="table-light">
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Product &amp; Variant</th>
                        <th>Action / Reason</th>
                        <th>Location &amp; State</th>
                        <th class="text-end text-success">Added (+)</th>
                        <th class="text-end text-danger">Reduced (-)</th>
                        <th class="text-end">Balance After</th>
                        <th>Reference &amp; Staff</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ledgerEntries)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-2 d-block mb-2"></i> No stock ledger transactions match the selected filters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ledgerEntries as $le): ?>
                            <?php
                                $qtyVal = (float)($le['quantity'] ?? 0);
                                $isAddition = $qtyVal > 0;
                                $absQty = abs($qtyVal);
                                $tType = strtoupper((string)($le['transaction_type'] ?? ''));
                                $meta = $txLabelMap[$tType] ?? [ucwords(strtolower(str_replace('_', ' ', $tType))), $isAddition ? 'bg-success-subtle text-success border-success-subtle' : 'bg-danger-subtle text-danger border-danger-subtle', $isAddition ? 'bi-plus-circle' : 'bi-dash-circle'];
                                $refType = (string)($le['reference_type'] ?? '');
                                $refId = (int)($le['reference_id'] ?? 0);
                                $refLink = '';
                                if ($refType === 'production_bills' && $refId > 0) {
                                    $refLink = url('allmodules/billing/view/' . $refId);
                                } elseif ($refType === 'production_batches' && $refId > 0) {
                                    $refLink = url('allmodules/inwards/view/' . $refId);
                                } elseif ($refType === 'production_outwards') {
                                    $refLink = url('allmodules/outward');
                                } elseif ($refType === 'qc_items' && $refId > 0) {
                                    $refLink = url('allmodules/inventory');
                                }
                            ?>
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-semibold text-dark small"><?= date('d M Y', strtotime($le['created_at'])) ?></div>
                                    <small class="text-muted font-monospace"><?= date('h:i A', strtotime($le['created_at'])) ?></small>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark small"><?= e($le['product_name'] ?? 'Product') ?></div>
                                    <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                        <a href="<?= url('production/inventory?tab=ledger&variant_id=' . (int)$le['variant_id']) ?>" class="badge bg-primary-subtle text-primary border font-monospace text-decoration-none" title="Filter ledger for <?= e($le['variant_code']) ?>">
                                            <?= e($le['variant_code']) ?>
                                        </a>
                                        <small class="text-muted"><?= e($le['size_name'] ?? 'STD') ?> / <?= e($le['color_name'] ?? 'STD') ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= $meta[1] ?> border px-2 py-1">
                                        <i class="bi <?= $meta[2] ?> me-1"></i><?= e($meta[0]) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?= e($le['location_name'] ?? $le['location_type']) ?></div>
                                    <span class="badge bg-light text-secondary border" style="font-size: 10px;"><?= e($le['location_type']) ?> · <?= e($le['stock_state']) ?></span>
                                </td>
                                <td class="text-end font-monospace fw-bold text-success">
                                    <?= $isAddition ? ('+' . rtrim(rtrim(formatCleanNumber($absQty, 2), '0'), '.')) : '—' ?>
                                </td>
                                <td class="text-end font-monospace fw-bold text-danger">
                                    <?= !$isAddition ? ('-' . rtrim(rtrim(formatCleanNumber($absQty, 2), '0'), '.')) : '—' ?>
                                </td>
                                <td class="text-end font-monospace fw-bold text-dark">
                                    <?= rtrim(rtrim(formatCleanNumber((float)($le['balance_after'] ?? 0), 2), '0'), '.') ?> pcs
                                </td>
                                <td>
                                    <?php if ($refType !== '' || $refId > 0): ?>
                                        <div class="small">
                                            <?php if ($refLink !== ''): ?>
                                                <a href="<?= e($refLink) ?>" class="fw-semibold text-primary text-decoration-none font-monospace">
                                                    <?= e(ucwords(str_replace('_', ' ', $refType))) ?><?= $refId > 0 ? (' #' . $refId) : '' ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="fw-semibold text-dark font-monospace"><?= e(ucwords(str_replace('_', ' ', $refType))) ?><?= $refId > 0 ? (' #' . $refId) : '' ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($le['notes'])): ?>
                                        <div class="small text-muted text-truncate" style="max-width: 240px;" title="<?= e($le['notes']) ?>"><?= e($le['notes']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($le['user_name'])): ?>
                                        <div class="text-muted" style="font-size: 11px;"><i class="bi bi-person me-1"></i><?= e($le['user_name']) ?><?= !empty($le['user_emp_id']) ? ' [' . e($le['user_emp_id']) . ']' : '' ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php else: ?>

<!-- Filters & Search Bar (Image 2 style) -->
<?php if ($activeTab === 'fabric_rolls'): ?>
<?php
    $frStats = $fabricRollStats ?? [];
    $frRows  = $fabricRolls ?? [];
?>
<!-- Fabric Roll KPIs (Isolated from Finished Goods) -->
<div class="row g-3 mb-4">
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100 border-start border-warning border-4">
            <div class="card-body py-3 px-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Roll Batches</div>
                <div class="fs-4 fw-bold text-dark font-monospace"><?= formatCleanNumber((int)($frStats['total_batches'] ?? count($frRows))) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100 border-start border-primary border-4">
            <div class="card-body py-3 px-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Purchased Qty</div>
                <div class="fs-4 fw-bold text-primary font-monospace"><?= formatCleanNumber((float)($frStats['total_purchase_qty'] ?? 0), 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100 border-start border-info border-4">
            <div class="card-body py-3 px-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Used Qty</div>
                <div class="fs-4 fw-bold text-info font-monospace"><?= formatCleanNumber((float)($frStats['total_used_qty'] ?? 0), 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100 border-start border-danger border-4">
            <div class="card-body py-3 px-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Damaged Qty</div>
                <div class="fs-4 fw-bold text-danger font-monospace"><?= formatCleanNumber((float)($frStats['total_damaged_qty'] ?? 0), 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100 border-start border-success border-4">
            <div class="card-body py-3 px-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Remaining Qty</div>
                <div class="fs-4 fw-bold text-success font-monospace"><?= formatCleanNumber((float)($frStats['total_remaining_qty'] ?? 0), 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100 border-start border-secondary border-4">
            <div class="card-body py-3 px-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Remaining Weight</div>
                <div class="fs-4 fw-bold text-dark font-monospace"><?= formatCleanNumber((float)($frStats['total_remaining_weight'] ?? 0), 2) ?> kg</div>
            </div>
        </div>
    </div>
</div>

<!-- Fabric Rolls Header Bar -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <h5 class="mb-0 fw-semibold text-dark">
            <i class="bi bi-disc me-2 text-primary"></i>
            <span>Fabric Rolls</span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill ms-2" id="fabricRollHeaderBadgeCount"><?= count($frRows) ?> Roll Batches</span>
        </h5>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6">
            <i class="bi bi-boxes me-1"></i> <?= formatCleanNumber((float)($frStats['total_remaining_qty'] ?? 0), 2) ?> Remaining Qty
        </span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6">
            <?= formatCurrency((float)($frStats['total_remaining_value'] ?? 0)) ?> Est. Valuation
        </span>
    </div>
</div>

<!-- Fabric Rolls Header & Search -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="GET" action="<?= url('production/inventory') ?>" class="row g-2 align-items-center">
            <input type="hidden" name="tab" value="fabric_rolls">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="fabricRollSearchInput" class="form-control border-start-0"
                           value="<?= e($search ?? '') ?>"
                           placeholder="Search batch code, roll #, PO #, seller, fabric name..."
                           oninput="filterFabricRollsLive(this.value)">
                </div>
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary fw-semibold px-3"><i class="bi bi-filter me-1"></i> Search</button>
                <?php if (!empty($search)): ?>
                    <a href="<?= url('production/inventory?tab=fabric_rolls') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                <?php endif; ?>
            </div>
            <div class="col-md text-md-end">
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2 fs-6" id="fabricRollBadgeCount">
                    <?= count($frRows) ?> Fabric Roll Batches
                </span>
            </div>
        </form>
    </div>
</div>

<?php if (empty($frRows)): ?>
<div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5">
        <i class="bi bi-disc fs-1 d-block mb-3 text-secondary"></i>
        <h6 class="fw-semibold mb-1"><?= !empty($search) ? 'No Matching Fabric Rolls Found' : 'No Fabric Rolls in Stock' ?></h6>
        <p class="small text-muted mb-3">
            <?= !empty($search) ? 'Try adjusting your search terms.' : 'Purchased fabric rolls added to stock via QR generation will appear here.' ?>
        </p>
        <?php if (!empty($search)): ?>
            <a href="<?= url('production/inventory?tab=fabric_rolls') ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Clear Search
            </a>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<div class="table-responsive card border-0 shadow-sm mb-3" id="fabricRollsTableWrap">
    <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size: 12px; --bs-table-cell-padding-y: 0.25rem; --bs-table-cell-padding-x: 0.45rem;">
        <thead class="table-light">
            <tr>
                <th>Batch / Roll #</th>
                <th>PO / Seller</th>
                <th>Fabric &amp; Category</th>
                <th class="text-center">Purchase Qty / Weight</th>
                <th class="text-center">Used / Damaged</th>
                <th class="text-center">Remaining</th>
                <th>Concern</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($frRows as $fr): ?>
                <?php
                    $frGenId   = (int)($fr['qr_generation_id'] ?? 0);
                    $frPurQty  = (float)($fr['purchase_qty'] ?? $fr['qr_quantity'] ?? 0);
                    $frWeight  = (float)($fr['weight_kg'] ?? 0);
                    $frUsed    = (float)($fr['used_qty'] ?? 0);
                    $frDmg     = (float)($fr['damaged_qty'] ?? 0);
                    $frRem     = (float)($fr['remaining_qty'] ?? 0);
                    $frRemWt   = (float)($fr['remaining_weight'] ?? 0);
                    $frUnit    = (string)($fr['unit'] ?? 'ROLL');
                    $frSearch  = strtolower(
                        ($fr['batch_code'] ?? '') . ' ' .
                        ($fr['roll_number'] ?? '') . ' ' .
                        ($fr['purchase_number'] ?? '') . ' ' .
                        ($fr['seller_name'] ?? '') . ' ' .
                        ($fr['seller_company'] ?? '') . ' ' .
                        ($fr['item_name'] ?? '') . ' ' .
                        ($fr['color_name'] ?? '') . ' ' .
                        ($fr['design_name'] ?? '') . ' ' .
                        ($fr['category_name'] ?? '') . ' ' .
                        ($fr['used_program_number'] ?? '')
                    );
                ?>
                <tr class="fabric-roll-row" data-search-text="<?= e($frSearch) ?>" data-filter-match="true">
                    <td class="text-nowrap">
                        <div class="fw-bold text-dark font-monospace"><?= e($fr['batch_code'] ?? ('#' . $frGenId)) ?></div>
                        <?php if (!empty($fr['roll_number'])): ?>
                            <span class="badge bg-light text-dark border font-monospace mt-1">Roll: <?= e($fr['roll_number']) ?></span>
                        <?php endif; ?>
                        <small class="text-muted d-block mt-1">
                            <?= !empty($fr['stock_added_at']) ? (new DateTime($fr['stock_added_at']))->format('d M Y, g:i A') : '—' ?>
                        </small>
                    </td>
                    <td>
                        <div class="fw-semibold text-primary"><?= e($fr['purchase_number'] ?? '—') ?></div>
                        <?php if (!empty($fr['seller_company']) || !empty($fr['seller_name'])): ?>
                            <small class="text-muted d-block"><?= e($fr['seller_company'] ?: $fr['seller_name']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark"><?= e($fr['item_name'] ?? 'Fabric Roll') ?></div>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php if (!empty($fr['color_name'])): ?>
                                <span class="badge bg-info-subtle text-info border">Color: <?= e($fr['color_name']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($fr['design_name'])): ?>
                                <span class="badge bg-secondary-subtle text-secondary border">Design: <?= e($fr['design_name']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($fr['category_name'])): ?>
                                <span class="badge bg-light text-secondary border"><?= e($fr['category_name']) ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="fw-semibold text-dark"><?= formatCleanNumber($frPurQty, 2) ?> <?= e($frUnit) ?></div>
                        <?php if ($frWeight > 0): ?>
                            <small class="text-muted"><?= formatCleanNumber($frWeight, 2) ?> kg</small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <div>
                            <span class="badge bg-info-subtle text-info border">Used: <?= formatCleanNumber($frUsed, 2) ?></span>
                            <?php if ($frDmg > 0): ?>
                                <span class="badge bg-danger-subtle text-danger border">Dmg: <?= formatCleanNumber($frDmg, 2) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($fr['used_program_number'])): ?>
                            <small class="text-muted d-block mt-1 font-monospace"><?= e($fr['used_program_number']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <?php if ($frRem <= 0): ?>
                            <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">0.00 <?= e($frUnit) ?> (Used)</span>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success border px-2 py-1 fw-bold"><?= formatCleanNumber($frRem, 2) ?> <?= e($frUnit) ?></span>
                        <?php endif; ?>
                        <?php if ($frRemWt > 0): ?>
                            <small class="text-muted d-block mt-1"><?= formatCleanNumber($frRemWt, 2) ?> kg</small>
                        <?php endif; ?>
                    </td>
                    <td><?= renderConcernBadge($fr) ?></td>
                    <td class="text-end text-nowrap">
                        <div class="action-btns-group justify-content-end">
                            <?php if (hasPermission('purchased_stock', 'view') || hasPermission('inventory', 'view') || hasPermission('production_inventory', 'view')): ?>
                                <a href="<?= url('allmodules/inventory/fabric-roll/view/' . $frGenId) ?>"
                                   class="btn btn-outline-secondary btn-action-icon" title="View QR Batch">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (hasPermission('purchased_stock', 'delete') || hasPermission('inventory', 'delete') || hasPermission('production_inventory', 'delete')): ?>
                                <button type="button"
                                        class="btn btn-outline-danger btn-action-icon"
                                        title="Delete Fabric Roll Stock"
                                        onclick='deleteFabricRollFromInventory(<?= $frGenId ?>, <?= json_encode((string)($fr["batch_code"] ?? ("#" . $frGenId)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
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
<div class="card-footer bg-white py-3 px-3 px-md-4 border-top d-flex align-items-center justify-content-between flex-wrap gap-3" id="fabricRollPaginationContainer">
    <span class="small text-muted fw-medium" id="fabricRollPageInfo">
        Showing 1 to <?= min(25, count($frRows)) ?> of <?= count($frRows) ?> fabric roll batches
    </span>
    <ul class="pagination pagination-modern mb-0" id="fabricRollPaginationList"></ul>
</div>
<script>
const FABRIC_ROLL_CSRF = <?= json_encode(CSRF::token()) ?>;
let fabricRollPage = 1;
const fabricRollPageSize = 25;

function filterFabricRollsLive(query) {
    const term = (query || '').trim().toLowerCase();
    const rows = Array.from(document.querySelectorAll('.fabric-roll-row'));
    let matchCount = 0;
    rows.forEach(r => {
        const text = (r.getAttribute('data-search-text') || '').toLowerCase();
        const match = !term || text.includes(term);
        r.dataset.filterMatch = String(match);
        if (match) matchCount++;
    });
    const badge = document.getElementById('fabricRollBadgeCount');
    if (badge) badge.textContent = matchCount + ' Fabric Roll Batches';
    fabricRollPage = 1;
    renderFabricRollPagination();
}

function renderFabricRollPagination() {
    const rows = Array.from(document.querySelectorAll('.fabric-roll-row'));
    if (!rows.length) return;
    const matched = rows.filter(r => r.dataset.filterMatch !== 'false');
    const total = matched.length;
    const totalPages = Math.max(1, Math.ceil(total / fabricRollPageSize));
    if (fabricRollPage > totalPages) fabricRollPage = totalPages;
    const start = (fabricRollPage - 1) * fabricRollPageSize;
    const end = Math.min(start + fabricRollPageSize, total);

    rows.forEach(r => r.style.display = 'none');
    matched.forEach((r, idx) => {
        if (idx >= start && idx < end) r.style.display = '';
    });

    const info = document.getElementById('fabricRollPageInfo');
    if (info) {
        info.innerHTML = total === 0
            ? 'Showing <strong>0</strong> fabric roll batches'
            : `Showing <strong>${start + 1}</strong> to <strong>${end}</strong> of <strong>${total}</strong> fabric roll batches`;
    }
    const list = document.getElementById('fabricRollPaginationList');
    if (!list) return;
    if (totalPages <= 1) {
        list.innerHTML = `
            <li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-left me-1"></i> Prev</span></li>
            <li class="page-item active"><span class="page-link">1</span></li>
            <li class="page-item disabled"><span class="page-link">Next <i class="bi bi-chevron-right ms-1"></i></span></li>
        `;
        return;
    }
    let html = '';
    for (let p = 1; p <= totalPages; p++) {
        html += `<li class="page-item ${p === fabricRollPage ? 'active' : ''}">
            <a class="page-link" href="javascript:void(0)" onclick="fabricRollPage=${p}; renderFabricRollPagination();">${p}</a>
        </li>`;
    }
    list.innerHTML = html;
}

function deleteFabricRollFromInventory(genId, batchCode) {
    const doDelete = function() {
        const fd = new FormData();
        fd.append('_csrf_token', FABRIC_ROLL_CSRF);
        fetch('<?= url('allmodules/inventory/fabric-roll/delete/') ?>' + genId, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(r => r.json())
        .then(data => {
            if (data && data.success) {
                window.location.reload();
            } else {
                alert((data && data.message) || 'Failed to delete fabric roll.');
            }
        })
        .catch(err => alert('Error deleting fabric roll: ' + err.message));
    };

    if (typeof window.showModernConfirm === 'function') {
        window.showModernConfirm({
            title: 'Delete Fabric Roll Stock',
            message: 'Delete fabric roll batch <strong>' + batchCode + '</strong>? This will reverse its inwarded stock and remove its QR batch.',
            confirmText: 'Delete',
            btnClass: 'btn-danger',
            iconClass: 'bi bi-trash3-fill text-danger',
            onConfirm: doDelete
        });
    } else if (confirm('Delete fabric roll batch "' + batchCode + '"?')) {
        doDelete();
    }
}

document.addEventListener('DOMContentLoaded', renderFabricRollPagination);
</script>
<?php endif; ?>
<?php else: ?>
<!-- Inventory Products Header & Price Edit Action Bar (Image 2 style) -->
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <h5 class="mb-0 fw-semibold text-dark">
            <i class="bi bi-boxes me-2 text-primary"></i>
            <span id="inventoryItemsTitle"><?= $activeTab === 'stitching' ? 'Production Stitching Stock' : ($activeTab === 'third_party' ? 'Third-Party Products' : ($activeTab === 'inward' ? 'Inwarded Finished Goods' : 'Finished Goods Products')) ?></span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill ms-2" id="totalBatchBadgeCount"><?= count($batches) ?> Variants (<?= (int)($stats['total_lots_count'] ?? count($batches)) ?> Lots)</span>
        </h5>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if (hasPermission('inventory', 'edit') || (function_exists('isAdmin') && isAdmin())): ?>
            <button type="button" class="btn btn-outline-success shadow-sm fw-semibold btnTogglePriceEdit" onclick="togglePriceEditMode()">
                <i class="bi bi-pencil-square me-1"></i> <span class="btnPriceEditLabel">Edit Price</span>
            </button>
            <button type="button" class="btn btn-success shadow-sm fw-semibold btnHeaderApplyPrice d-none" onclick="openBulkPriceModal()">
                <i class="bi bi-check-circle-fill me-1"></i> Change Price (<span class="headerSelectedPriceCount">0</span>)
            </button>
        <?php endif; ?>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6">
            <i class="bi bi-boxes me-1"></i> <?= formatCleanNumber($stats['total_remaining_pieces'] ?? 0) ?> pcs Available
        </span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6">
            <?= formatCurrency((float)($stats['total_remaining_valuation'] ?? 0)) ?> Est. Valuation
        </span>
    </div>
</div>

<?php if (empty($batches)): ?>
<div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5">
        <i class="bi bi-box-seam fs-1 d-block mb-3 text-secondary"></i>
        <h6 class="fw-semibold mb-1"><?= (!empty($search) || !empty($categoryFilter) || !empty($stockState)) ? 'No Matching Variants Found' : 'No Finished Inventory Variants' ?></h6>
        <p class="small text-muted mb-3">
            <?= (!empty($search) || !empty($categoryFilter) || !empty($stockState)) 
                ? 'Try adjusting your search terms or clearing filters.' 
                : 'Finished product variants from stitching QC or third-party purchases will appear here.' ?>
        </p>
        <?php if (!empty($search) || !empty($categoryFilter) || !empty($stockState)): ?>
            <a href="<?= url('production/inventory') ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Clear All Filters
            </a>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<!-- Live Variant ID / Product Search Bar -->
<div class="card border-0 shadow-sm mb-3 rounded-3">
    <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="input-group input-group-sm" style="max-width: 420px;">
            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="inventorySearchInput" class="form-control border-start-0"
                   placeholder="Search Variant ID (e.g. V0018), Product, Size, Color..."
                   value="<?= e($search ?? '') ?>"
                   oninput="if (typeof filterBatchesLive === 'function') filterBatchesLive(this.value)">
            <button type="button" class="btn btn-outline-secondary" onclick="if (typeof clearLiveFilter === 'function') clearLiveFilter();" title="Clear Search">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <span class="small text-muted">Type a Variant ID like <code>V0018</code> to filter inventory rows instantly.</span>
    </div>
</div>

<!-- Live filter empty state (hidden by default) -->
<div id="noMatchingBatchesAlert" class="card border-0 shadow-sm mb-3" style="display: none;">
    <div class="card-body text-center py-5">
        <i class="bi bi-search fs-1 d-block mb-3 text-muted"></i>
        <h6 class="fw-semibold mb-1">No Variants Match Your Search</h6>
        <p class="small text-muted mb-3">No inventory variants matched the current filter keyword.</p>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="clearLiveFilter()">
            <i class="bi bi-x-circle me-1"></i> Clear Search
        </button>
    </div>
</div>

<div class="table-responsive card border-0 shadow-sm mb-3 rounded-3" id="inventoryBatchList">
    <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size: 11.5px; --bs-table-cell-padding-y: 0.32rem; --bs-table-cell-padding-x: 0.4rem;">
        <thead class="table-light">
            <tr>
                <th class="price-checkbox-col" style="display: none; width: 36px;">
                    <input type="checkbox" class="form-check-input" id="thSelectAllPrice" onchange="toggleSelectAllPrice(this)">
                </th>
                <th class="text-center text-muted" style="width: 34px;">#</th>
                <th>Lot / Date</th>
                <th>Variant / Source</th>
                <th>Product &amp; Category</th>
                <th class="text-center">Size</th>
                <th class="text-center">Color</th>
                <th class="text-end">Inward / QC</th>
                <th class="text-end">In Stock</th>
                <th class="text-end">Outward</th>
                <th class="text-center">Stock State</th>
                <th class="text-end">MRP (₹)</th>
                <th class="text-end">Disc. Price (₹)</th>
                <th class="text-end">Valuation (₹)</th>
                <th>Concern / Warehouse</th>
                <th class="text-end pe-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($batches as $batchIdx => $batch): ?>
                <?php
                    $batchStatus = $batch['stock_status'] ?? 'IN_STOCK';
                    $batchVariants = $batch['variants'] ?? [];
                    $allVariantIds = array_filter(array_map('intval', array_column($batchVariants, 'variant_id')));
                    $allVariantIdsStr = implode(',', $allVariantIds);
                    $primaryVariantId = !empty($allVariantIds) ? $allVariantIds[0] : (int)($batch['variant_id'] ?? 0);
                    $rowGroupKey = (string)($batch['group_key'] ?? ('row_' . $batch['qc_batch_id']));
                    $sources = is_array($batch['sources'] ?? null) ? $batch['sources'] : [];
                    $lotCount = (int)($batch['lot_count'] ?? max(1, count($sources)));
                    $packableQcSources = array_values(array_filter($sources, static fn($s) => !empty($s['pack_url'])));
                    $viewableSources = array_values(array_filter($sources, static fn($s) => !empty($s['view_url'])));

                    $batchOutwardSearchText = '';
                    foreach ($batch['outward_history'] ?? [] as $outward) {
                        $batchOutwardSearchText .= ' ' . ($outward['outward_number'] ?? '') . ' ' . ($outward['warehouse_name'] ?? '') . ' ' . ($outward['vehicle_number'] ?? '');
                    }

                    $allVariantSearchText = '';
                    foreach ($batchVariants as $bv) {
                        $allVariantSearchText .= ' ' . ($bv['variant_code'] ?? '') . ' ' . ($bv['sku'] ?? '') . ' ' . ($bv['size_name'] ?? '') . ' ' . ($bv['color_name'] ?? '');
                    }

                    $sourcesSearchText = '';
                    $distinctPos = [];
                    foreach ($sources as $srcItem) {
                        $sourcesSearchText .= ' ' . ($srcItem['source_label'] ?? '') . ' ' . ($srcItem['purchase_number'] ?? '') . ' ' . ($srcItem['program_number'] ?? '');
                        $poKey = trim((string)($srcItem['purchase_number'] ?: ($srcItem['program_number'] ?? '')));
                        if ($poKey !== '' && !isset($distinctPos[$poKey])) {
                            $distinctPos[$poKey] = [
                                'label'       => $poKey,
                                'purchase_id' => (int)($srcItem['purchase_id'] ?? 0),
                                'program_id'  => (int)($srcItem['program_id'] ?? 0),
                            ];
                        }
                    }
                    if (empty($distinctPos) && !empty($batch['program_number'])) {
                        $poFallback = trim((string)$batch['program_number']);
                        $distinctPos[$poFallback] = [
                            'label'       => $poFallback,
                            'purchase_id' => (int)($batch['purchase_id'] ?? 0),
                            'program_id'  => (int)($batch['program_id'] ?? 0),
                        ];
                    }

                    $batchSearchText = strtolower(
                        ($batch['product_name'] ?? '') . ' ' .
                        ($batch['category_name'] ?? '') . ' ' .
                        ($batch['program_number'] ?? '') . ' ' .
                        ($batch['inspector_name'] ?? '') . ' ' .
                        ($batch['variant_code'] ?? '') . ' ' .
                        ($batch['variant_sku'] ?? '') . ' ' .
                        $batch['qc_batch_id'] . ' ' .
                        $allVariantSearchText . ' ' .
                        $sourcesSearchText . ' ' .
                        $batchOutwardSearchText
                    );

                    $mrps = array_unique(array_filter(array_column($batchVariants, 'mrp'), fn($val) => $val > 0));
                    $prices = array_unique(array_filter(array_column($batchVariants, 'selling_price'), fn($val) => $val > 0));
                    $minMrp = !empty($mrps) ? (float)min($mrps) : (float)($batch['mrp'] ?? 0);
                    $maxMrp = !empty($mrps) ? (float)max($mrps) : $minMrp;
                    $minPrice = !empty($prices) ? (float)min($prices) : (float)($batch['selling_price'] ?? 0);
                    $maxPrice = !empty($prices) ? (float)max($prices) : $minPrice;
                    $firstCost = (float)($batch['weighted_cost_price'] ?? ($batchVariants[0]['cost_price'] ?? ($batch['cost_price'] ?? 0)));
                    $latestCost = (float)($batch['latest_cost_price'] ?? $firstCost);
                    $firstVariantCode = (string)($batch['variant_code'] ?: ($batchVariants[0]['variant_code'] ?? ''));
                    $firstVariantSku = (string)($batch['variant_sku'] ?: ($batchVariants[0]['sku'] ?? ''));

                    $totalPassed = (int)($batch['total_pieces'] ?? 0);
                    $totalInStock = (int)($batch['remaining_pieces'] ?? 0);
                    $totalOutward = (int)($batch['total_outward_pieces'] ?? 0);
                    $batchVal = (float)($batch['remaining_value'] ?? 0);

                    $breakdownPayload = [
                        'variant_id'       => $primaryVariantId,
                        'variant_code'     => $firstVariantCode ?: ('#' . $batch['qc_batch_id']),
                        'sku'              => $firstVariantSku,
                        'product_name'     => (string)($batch['product_name'] ?? 'Product'),
                        'size_name'        => (string)($batch['size_name'] ?? ($batchVariants[0]['size_name'] ?? 'STD')),
                        'color_name'       => (string)($batch['color_name'] ?? ($batchVariants[0]['color_name'] ?? '')),
                        'tab_type'         => (string)($batch['tab_type'] ?? 'third_party'),
                        'mrp'              => $minMrp,
                        'selling_price'    => $minPrice,
                        'weighted_cost'    => $firstCost,
                        'latest_cost'      => $latestCost,
                        'total_inward'     => $totalPassed,
                        'remaining_pieces' => $totalInStock,
                        'total_outward'    => $totalOutward,
                        'remaining_value'  => $batchVal,
                        'sources'          => $sources,
                    ];
                ?>
                <tr class="batch-list-row"
                    id="variant-row-<?= e(preg_replace('/[^a-zA-Z0-9_-]/', '_', $rowGroupKey)) ?>"
                    data-batch-id="<?= e($batch['qc_batch_id']) ?>"
                    data-variant-id="<?= $primaryVariantId ?>"
                    data-variant-ids="<?= e($allVariantIdsStr ?: $primaryVariantId) ?>"
                    data-stock="<?= $totalInStock ?>"
                    data-category-id="<?= (int)($batch['category_id'] ?? 0) ?>"
                    data-inv-type="<?= e($batch['tab_type'] ?? 'stitching') ?>"
                    data-search-text="<?= e($batchSearchText) ?>"
                    data-filter-match="true">
                    
                    <!-- Checkbox Column for Price Edit Mode -->
                    <td class="price-checkbox-col" style="display: none;">
                        <input type="checkbox" 
                               class="form-check-input price-item-checkbox" 
                               value="<?= e($allVariantIdsStr ?: $primaryVariantId) ?>" 
                               data-variant-id="<?= $primaryVariantId ?>" 
                               data-variant-ids="<?= e($allVariantIdsStr) ?>"
                               data-variant-code="<?= e($firstVariantCode) ?>" 
                               data-sku="<?= e($firstVariantSku ?: $firstVariantCode) ?>"
                               data-product-name="<?= e($batch['product_name']) ?>" 
                               data-mrp="<?= $minMrp ?>" 
                               data-selling-price="<?= $minPrice ?>" 
                               data-cost-price="<?= $firstCost ?>" 
                               data-stock="<?= $totalInStock ?>" 
                               onchange="updateSelectedPriceCount()">
                    </td>

                    <!-- # -->
                    <td class="text-center text-muted fw-semibold inv-row-num"><?= $batchIdx + 1 ?></td>

                    <!-- Lot / Date (clickable code opens Source Details) -->
                    <td class="text-nowrap">
                        <div class="d-inline-flex align-items-center gap-1.5">
                            <?php
                                $lotBadgeText = $firstVariantCode ?: ('#' . $batch['qc_batch_id']);
                                $sourceUrl = '';
                                if (count($viewableSources) === 1) {
                                    $sourceUrl = (string)$viewableSources[0]['view_url'];
                                } elseif (!empty($batch['is_inward'])) {
                                    $sourceUrl = url('production/inventory/batch/INW-' . ($batch['production_batch_id'] ?? $batch['qc_batch_id']));
                                } elseif (!empty($batch['is_supply']) && !empty($batch['supply_item_id'])) {
                                    $sourceUrl = url('production/inventory/supply/' . $batch['supply_item_id']);
                                } elseif (!empty($batch['is_qc']) && !empty($batch['qc_batch_id'])) {
                                    $vcQuery = !empty($batch['variant_code']) ? ('?variant_code=' . urlencode($batch['variant_code'])) : '';
                                    $sourceUrl = url('production/inventory/batch/' . $batch['qc_batch_id'] . $vcQuery);
                                }
                            ?>
                            <?php if ($lotCount > 1 || count($viewableSources) > 1): ?>
                                <button type="button" class="badge bg-dark text-white font-monospace border-0 px-2 py-1" title="View All Lots Breakdown (<?= $lotCount ?> Lots)" onclick='openVariantLotsModal(<?= json_encode($breakdownPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    <?= e($lotBadgeText) ?>
                                </button>
                            <?php elseif ($sourceUrl !== ''): ?>
                                <a href="<?= e($sourceUrl) ?>" class="badge bg-dark text-white font-monospace text-decoration-none px-2 py-1" title="View Source Details">
                                    <?= e($lotBadgeText) ?>
                                </a>
                            <?php else: ?>
                                <span class="badge bg-dark text-white font-monospace px-2 py-1"><?= e($lotBadgeText) ?></span>
                            <?php endif; ?>
                            <small class="text-muted"><?= (new DateTime($batch['batch_created_at'] ?? 'now'))->format('d M Y, g:i A') ?></small>
                        </div>
                    </td>

                    <!-- Variant / Source (Category Badge) -->
                    <td>
                        <?php if (!empty($batch['category_name'])): ?>
                            <span class="badge bg-light text-secondary border px-2 py-1 fw-semibold"><?= e($batch['category_name']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Product & Category (Product Title) -->
                    <td>
                        <span class="fw-bold text-dark"><?= e($batch['product_name']) ?></span>
                    </td>

                    <!-- Size -->
                    <?php
                        $sizesList = array_values(array_unique(array_filter(array_map(static fn($bv) => trim((string)($bv['size_name'] ?? '')), $batchVariants))));
                        $colorsList = array_values(array_unique(array_filter(array_map(static fn($bv) => trim((string)($bv['color_name'] ?? '')), $batchVariants))));
                        $sizeLabel = !empty($sizesList) ? implode(', ', $sizesList) : (trim((string)($batch['size_name'] ?? '')) ?: 'STD');
                        $colorLabel = !empty($colorsList) ? implode(', ', $colorsList) : trim((string)($batch['color_name'] ?? ''));
                    ?>
                    <td class="text-center">
                        <span class="badge bg-secondary-subtle text-dark border px-2 py-1 fw-bold"><?= e($sizeLabel) ?></span>
                    </td>

                    <!-- Color -->
                    <td class="text-center">
                        <?php if ($colorLabel !== ''): ?>
                            <span class="badge bg-success-subtle text-success border px-2 py-1 fw-semibold"><?= e($colorLabel) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Inward / QC Qty -->
                    <?php
                        $isThirdPartyRow = !empty($batch['is_third_party'])
                            || strtoupper((string)($batch['source_type'] ?? '')) === 'THIRD_PARTY'
                            || stripos((string)($batch['category_name'] ?? ''), 'Third-Party') !== false;
                        $isInwardOrQc = !$isThirdPartyRow && (!empty($batch['is_inward']) || !empty($batch['qc_batch_id']) || !empty($batch['production_batch_id']));
                        $displayInwardQcQty = $isInwardOrQc ? $totalPassed : 0;
                    ?>
                    <td class="text-end">
                        <span class="fw-semibold text-dark"><?= formatCleanNumber($displayInwardQcQty) ?> pcs</span>
                    </td>

                    <!-- In Stock Qty -->
                    <td class="text-end">
                        <span class="fw-bold text-success row-stock-val"><?= formatCleanNumber($totalInStock) ?> pcs</span>
                    </td>

                    <!-- Outward Qty -->
                    <td class="text-end fw-semibold text-danger"><?= formatCleanNumber($totalOutward) ?> pcs</td>

                    <!-- Stock State -->
                    <td class="text-center">
                        <?php
                        $lowStockThreshold = class_exists('SettingsService') ? max(1, (int)SettingsService::get('low_stock_threshold', 10)) : 10;
                        ?>
                        <?php if ($totalInStock === 0): ?>
                            <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">Fully Outwarded</span>
                        <?php elseif ($totalInStock <= $lowStockThreshold): ?>
                            <span class="badge bg-danger-subtle text-danger border px-2 py-1">Low Stock (≤ <?= $lowStockThreshold ?>)</span>
                        <?php elseif ($totalOutward > 0): ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis border px-2 py-1">Partially Outwarded</span>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success border px-2 py-1">In Stock</span>
                        <?php endif; ?>
                    </td>

                    <!-- MRP (₹) -->
                    <td class="text-end text-nowrap">
                        <span class="text-muted font-monospace row-mrp-val">
                            <?= formatCurrency((float)($minMrp)) ?><?= ($maxMrp > $minMrp) ? ' - ₹' . formatCleanNumber($maxMrp, 2) : '' ?>
                        </span>
                    </td>

                    <!-- Disc. Price (₹) -->
                    <td class="text-end text-nowrap">
                        <span class="fw-bold text-success font-monospace row-selling-val">
                            <?= formatCurrency((float)($minPrice)) ?><?= ($maxPrice > $minPrice) ? ' - ₹' . formatCleanNumber($maxPrice, 2) : '' ?>
                        </span>
                    </td>

                    <!-- Valuation (₹) -->
                    <td class="text-end text-nowrap">
                        <span class="fw-bold text-primary font-monospace row-val-val"><?= formatCurrency((float)($batchVal)) ?></span>
                    </td>

                    <!-- Concern / Warehouse -->
                    <td><?= renderConcernBadge($batch) ?></td>

                    <!-- Actions (Edit & Delete only; clicking Lot badge opens Source Details) -->
                    <td class="text-end pe-3">
                        <div class="action-btns-group justify-content-end">
                            <?php if (hasPermission('inventory', 'edit') || (function_exists('isAdmin') && isAdmin())): ?>
                                <?php
                                    $rowSourceType = $primaryVariantId > 0
                                        ? 'variant'
                                        : (!empty($batch['is_inward']) ? 'inward' : (!empty($batch['is_supply']) ? 'supply' : 'qc'));
                                    $rowSourceId = $primaryVariantId > 0
                                        ? $primaryVariantId
                                        : (!empty($batch['is_inward'])
                                            ? (int)($batch['production_batch_id'] ?? $batch['qc_batch_id'])
                                            : (!empty($batch['is_supply']) ? (int)$batch['supply_item_id'] : (int)$batch['qc_batch_id']));
                                ?>
                                <button type="button" 
                                        class="btn btn-outline-success btn-action-icon" 
                                        title="Edit Product Name, Stock Qty (+/-) &amp; Prices"
                                        onclick='openEditPriceModal(<?= json_encode([
                                            'variant_id'          => $allVariantIdsStr ?: $primaryVariantId,
                                            'sku'                 => $firstVariantSku ?: $firstVariantCode,
                                            'variant_code'        => $firstVariantCode,
                                            'product_name'        => (string)$batch['product_name'] . ($firstVariantCode ? " ($firstVariantCode)" : ''),
                                            'raw_product_name'    => (string)$batch['product_name'],
                                            'category_name'       => (string)($batch['category_name'] ?? 'General'),
                                            'source_type'         => $rowSourceType,
                                            'source_id'           => $rowSourceId,
                                            'cost_price'          => $firstCost,
                                            'weighted_cost_price' => $firstCost,
                                            'latest_cost_price'   => $latestCost,
                                            'lot_count'           => $lotCount,
                                            'selling_price'       => $minPrice,
                                            'mrp'                 => $minMrp,
                                            'remaining_qty'       => $totalInStock,
                                            'variants'            => array_values(array_map(static fn($bv) => [
                                                'variant_id'    => (int)($bv['variant_id'] ?? 0),
                                                'sku'           => (string)($bv['sku'] ?? ($bv['variant_code'] ?? '')),
                                                'size_name'     => (string)($bv['size_name'] ?? 'STD'),
                                                'color_name'    => (string)($bv['color_name'] ?? ''),
                                                'mrp'           => (float)($bv['mrp'] ?? $minMrp),
                                                'selling_price' => (float)($bv['selling_price'] ?? $minPrice),
                                                'cost_price'    => (float)($bv['cost_price'] ?? $firstCost),
                                                'remaining_qty' => (int)($bv['remaining_qty'] ?? 0),
                                            ], array_filter($batchVariants, static fn($bv) => (int)($bv['variant_id'] ?? 0) > 0))),
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            <?php endif; ?>

                            <?php if ($lotCount > 1 || count($viewableSources) > 1): ?>
                                <button type="button"
                                        class="btn btn-outline-secondary btn-action-icon"
                                        title="View All Lots Breakdown (<?= $lotCount ?> Lots)"
                                        onclick='openVariantLotsModal(<?= json_encode($breakdownPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    <i class="bi bi-eye"></i>
                                </button>
                            <?php elseif (count($viewableSources) === 1): ?>
                                <a href="<?= e($viewableSources[0]['view_url']) ?>"
                                   class="btn btn-outline-secondary btn-action-icon" title="View Source Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php elseif (!empty($batch['is_inward'])): ?>
                                <a href="<?= url('production/inventory/batch/INW-' . ($batch['production_batch_id'] ?? $batch['qc_batch_id'])) ?>"
                                   class="btn btn-outline-secondary btn-action-icon" title="View Inwarded Batch Stock Ledger & Pieces">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php elseif (!empty($batch['is_supply']) && !empty($batch['supply_item_id'])): ?>
                                <a href="<?= url('production/inventory/supply/' . $batch['supply_item_id']) ?>"
                                   class="btn btn-outline-secondary btn-action-icon" title="View Supply Batch & Inventory">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php elseif (!empty($batch['is_qc']) && !empty($batch['qc_batch_id'])): ?>
                                <?php $vcQuery = !empty($batch['variant_code']) ? ('?variant_code=' . urlencode($batch['variant_code'])) : ''; ?>
                                <a href="<?= url('production/inventory/batch/' . $batch['qc_batch_id'] . $vcQuery) ?>"
                                   class="btn btn-outline-secondary btn-action-icon" title="View Batch Items (Size-wise & Piece-wise)">
                                    <i class="bi bi-eye"></i>
                                </a>
                            <?php endif; ?>

                            <?php if (hasPermission('inventory', 'delete')): ?>
                                <?php
                                    $deleteLotsSummary = array_values(array_map(static function ($s) {
                                        $lbl = (string)($s['source_label'] ?? '');
                                        $po = (string)($s['program_number'] ?? '');
                                        return $po !== '' ? ($lbl . ' (' . $po . ' — ' . (int)($s['inwarded_qty'] ?? 0) . ' pcs)') : $lbl;
                                    }, $sources));
                                ?>
                                <?php if ($primaryVariantId > 0): ?>
                                    <form method="POST" action="<?= url('allmodules/inventory/variant/delete') ?>" class="d-inline">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="variant_id" value="<?= (int)$primaryVariantId ?>">
                                        <button type="button" class="btn btn-outline-danger btn-action-icon"
                                                title="Clear Variant Available Stock (Preserves History)"
                                                onclick='confirmDeleteInventoryRow(this, <?= json_encode(($firstVariantCode ? $firstVariantCode . " - " : "") . ($batch["product_name"] ?? "this variant"), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= json_encode($deleteLotsSummary, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php elseif (!empty($batch['is_supply']) && !empty($batch['supply_item_id'])): ?>
                                    <form method="POST" action="<?= url('allmodules/inventory/supply/delete') ?>" class="d-inline">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="supply_item_id" value="<?= (int)$batch['supply_item_id'] ?>">
                                        <button type="button" class="btn btn-outline-danger btn-action-icon" title="Delete Inventory Stock"
                                                onclick='confirmDeleteInventoryRow(this, <?= json_encode($batch["product_name"] ?? "this item", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= json_encode($deleteLotsSummary, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php elseif (!empty($batch['qc_batch_id'])): ?>
                                    <form method="POST" action="<?= url('allmodules/inventory/qc/delete') ?>" class="d-inline">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="qc_batch_id" value="<?= (int)$batch['qc_batch_id'] ?>">
                                        <input type="hidden" name="variant_id" value="<?= (int)($batch['variant_id'] ?? 0) ?>">
                                        <button type="button" class="btn btn-outline-danger btn-action-icon" title="Delete Inventory Stock"
                                                onclick='confirmDeleteInventoryRow(this, <?= json_encode($batch["product_name"] ?? "this batch", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= json_encode($deleteLotsSummary, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Floating Action Bar for Price Edit (Image 2 style) -->
<div id="priceFloatingActionBar" class="position-fixed bottom-0 start-50 translate-middle-x mb-4 shadow-lg rounded-pill p-2 px-4 bg-dark text-white d-flex align-items-center gap-3 z-3" style="display: none !important;">
    <span class="badge bg-success rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-check2-circle me-1"></i> <span id="floatingSelectedCount">0</span> selected
    </span>
    <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" onclick="selectAllPriceItems(true)">
        <i class="bi bi-check-all me-1"></i> Select All
    </button>
    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 text-white border-secondary" onclick="clearPriceSelection()">
        Clear
    </button>
    <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold shadow-sm" onclick="openBulkPriceModal()">
        <i class="bi bi-pencil-square me-1"></i> Change Price
    </button>
</div>

<!-- Cards Grid Layout -->
<div class="row g-3 inventory-batch-list-mode" id="inventoryBatchesGrid" style="display: none;">
    <?php foreach ($batches as $idx => $batch): ?>
    <?php
        $batchDate = new DateTime($batch['batch_created_at'] ?? 'now');
        $variantKeywords = implode(' ', array_map(function($v) {
            return ($v['variant_code'] ?? '') . ' ' . ($v['sku'] ?? '') . ' ' . ($v['size_name'] ?? '') . ' ' . ($v['color_name'] ?? '');
        }, $batch['variants'] ?? []));
        $cardSources = is_array($batch['sources'] ?? null) ? $batch['sources'] : [];
        $cardLotCount = (int)($batch['lot_count'] ?? max(1, count($cardSources)));
        $cardSourceKeywords = implode(' ', array_map(fn($s) => ($s['source_label'] ?? '') . ' ' . ($s['purchase_number'] ?? '') . ' ' . ($s['program_number'] ?? ''), $cardSources));
        $cardPackableQc = array_values(array_filter($cardSources, static fn($s) => !empty($s['pack_url'])));
        $cardViewable = array_values(array_filter($cardSources, static fn($s) => !empty($s['view_url'])));
        $cardBreakdown = [
            'variant_id'       => (int)($batch['variant_id'] ?? 0),
            'variant_code'     => (string)($batch['variant_code'] ?? ('#' . $batch['qc_batch_id'])),
            'sku'              => (string)($batch['variant_sku'] ?? ''),
            'product_name'     => (string)($batch['product_name'] ?? 'Product'),
            'size_name'        => (string)($batch['size_name'] ?? 'STD'),
            'color_name'       => (string)($batch['color_name'] ?? ''),
            'tab_type'         => (string)($batch['tab_type'] ?? 'third_party'),
            'mrp'              => (float)($batch['mrp'] ?? 0),
            'selling_price'    => (float)($batch['selling_price'] ?? 0),
            'weighted_cost'    => (float)($batch['weighted_cost_price'] ?? ($batch['cost_price'] ?? 0)),
            'latest_cost'      => (float)($batch['latest_cost_price'] ?? ($batch['cost_price'] ?? 0)),
            'total_inward'     => (int)($batch['total_pieces'] ?? 0),
            'remaining_pieces' => (int)($batch['remaining_pieces'] ?? 0),
            'total_outward'    => (int)($batch['total_outward_pieces'] ?? 0),
            'remaining_value'  => (float)($batch['remaining_value'] ?? 0),
            'sources'          => $cardSources,
        ];

        $searchDataText = strtolower(
            ($batch['product_name'] ?? '') . ' ' . 
            ($batch['category_name'] ?? '') . ' ' . 
            ($batch['program_number'] ?? '') . ' ' . 
            ($batch['inspector_name'] ?? '') . ' ' . 
            ($batch['variant_code'] ?? '') . ' ' .
            ($batch['variant_sku'] ?? '') . ' ' .
            $batch['qc_batch_id'] . ' ' . 
            $cardSourceKeywords . ' ' .
            $variantKeywords
        );
        $stockStatus = $batch['stock_status'] ?? 'IN_STOCK';
    ?>
    <div class="col-xl-4 col-md-6 batch-card-col" 
         data-batch-id="<?= e($batch['qc_batch_id']) ?>"
         data-variant-id="<?= (int)($batch['variant_id'] ?? 0) ?>"
         data-category-id="<?= e($batch['category_id'] ?? '') ?>"
         data-search-text="<?= e($searchDataText) ?>">
        <?php $statusColor = in_array($stockStatus, ['FULLY_OUTWARDED', 'NO_PASSED_STOCK'], true) ? 'secondary' : ($stockStatus === 'PARTIALLY_OUTWARDED' ? 'warning' : 'success'); ?>
        <div class="card border-0 shadow-sm h-100 inventory-batch-card" style="border-left: 4px solid var(--bs-<?= $statusColor ?>) !important; transition: transform 0.18s, box-shadow 0.18s;">
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between mb-3 batch-list-header">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <span class="badge bg-dark text-white font-monospace px-3 py-2 fs-6 fw-bold text-nowrap">
                                <?= e(($batch['variant_code'] ?? '') ?: ('#' . $batch['qc_batch_id'])) ?>
                            </span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle small">
                                <?= $cardLotCount ?> <?= $cardLotCount === 1 ? 'Lot' : 'Lots' ?>
                            </span>
                            <span class="badge bg-<?= $statusColor ?>-subtle text-<?= $statusColor ?> border small"><?= e(str_replace('_', ' ', $stockStatus)) ?></span>
                        </div>
                        <small class="text-muted"><?= $batchDate->format('d M Y, g:i A') ?></small>
                    </div>
                </div>

                <div class="mb-3 batch-list-product">
                    <h6 class="fw-bold text-dark mb-1"><?= e($batch['product_name']) ?></h6>
                    <div class="small text-muted"><?= e($batch['program_number']) ?> · <?= e($batch['category_name']) ?></div>
                    <?php if (!empty($cardSources)): ?>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach (array_slice($cardSources, 0, 4) as $cs): ?>
                                <?php if (!empty($cs['view_url'])): ?>
                                    <a href="<?= e($cs['view_url']) ?>" class="badge bg-light text-primary border text-decoration-none"><?= e($cs['source_label']) ?></a>
                                <?php else: ?>
                                    <span class="badge bg-light text-secondary border"><?= e($cs['source_label']) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="mt-1"><?= renderConcernBadge($batch) ?></div>
                </div>

                <div class="row g-2 mb-3 text-center batch-list-stats">
                    <div class="col-4">
                        <div class="p-2 bg-light rounded border">
                            <span class="small text-muted d-block">Inward / QC</span>
                            <span class="fw-bold text-dark"><?= formatCleanNumber($batch['total_pieces']) ?></span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-success bg-opacity-10 rounded border border-success-subtle">
                            <span class="small text-success d-block">In Stock</span>
                            <span class="fw-bold text-success"><?= formatCleanNumber($batch['remaining_pieces']) ?></span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-danger bg-opacity-10 rounded border border-danger-subtle">
                            <span class="small text-danger d-block">Outward</span>
                            <span class="fw-bold text-danger"><?= formatCleanNumber($batch['total_outward_pieces']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="small text-muted fw-semibold">Available Valuation:</span>
                    <span class="fw-bold text-primary"><?= formatCurrency((float)($batch['remaining_value'] ?? 0)) ?></span>
                </div>

                <div class="d-flex gap-1.5 batch-list-actions flex-wrap">
                    <?php if ($cardLotCount > 1 || count($cardViewable) > 1): ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold"
                                onclick='openVariantLotsModal(<?= json_encode($cardBreakdown, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                            <i class="bi bi-layers me-1"></i> Breakdown (<?= $cardLotCount ?>)
                        </button>
                    <?php elseif (count($cardViewable) === 1): ?>
                        <a href="<?= e($cardViewable[0]['view_url']) ?>" class="btn btn-outline-secondary btn-sm fw-semibold">
                            <i class="bi bi-eye me-1"></i> View
                        </a>
                    <?php endif; ?>
                    <?php if (hasPermission('batches', 'create') && $batch['remaining_pieces'] > 0 && count($cardPackableQc) > 0): ?>
                        <?php if (count($cardPackableQc) === 1): ?>
                            <a href="<?= e($cardPackableQc[0]['pack_url']) ?>" class="btn btn-outline-success btn-sm fw-semibold">
                                <i class="bi bi-box-seam me-1"></i> Pack
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline-success btn-sm fw-semibold"
                                    onclick='openVariantLotsModal(<?= json_encode($cardBreakdown, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                <i class="bi bi-box-seam me-1"></i> Pack (Choose QC)
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Pagination Card Footer -->
<div class="card-footer bg-white py-3 px-3 px-md-4 border border-top-0 rounded-bottom shadow-sm d-flex align-items-center justify-content-between flex-wrap gap-3" id="batchPaginationContainer">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <span class="small text-muted fw-medium" id="batchPageInfo">
            Showing 1 to <?= min(25, count($batches)) ?> of <?= count($batches) ?> variants
        </span>
        <div class="d-flex align-items-center gap-2">
            <label for="batchPageSizeSelect" class="small text-muted mb-0 fw-medium">Show:</label>
            <select id="batchPageSizeSelect" class="form-select form-select-sm" style="width: auto; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #334155; padding-left: 0.75rem; padding-right: 2.25rem;" onchange="changeBatchPageSize(this.value)">
                <option value="10">10 per page</option>
                <option value="25" selected>25 per page</option>
                <option value="50">50 per page</option>
                <option value="all">All items</option>
            </select>
        </div>
    </div>
    <nav aria-label="Batch Pagination">
        <ul class="pagination pagination-modern mb-0" id="batchPaginationList"></ul>
    </nav>
</div>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<!-- ========================================== -->
<!-- MODAL: Edit Product, Stock & Prices        -->
<!-- ========================================== -->
<div class="modal fade" id="editProductPriceModal" tabindex="-1" aria-labelledby="editProductPriceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-success text-white py-3 px-4 border-0">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="editProductPriceModalLabel">
                        <i class="bi bi-pencil-square me-2"></i>Edit Product, Stock &amp; Prices
                    </h5>
                    <small class="opacity-75 font-monospace" id="modalPriceHeaderSku">SKU: —</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Product Summary Box -->
                <div class="p-3 bg-light rounded-3 mb-3 border">
                    <h6 class="fw-bold text-dark mb-1" id="modalPriceProductName">—</h6>
                    <div class="d-flex align-items-center gap-2 flex-wrap mt-2">
                        <span class="badge bg-dark font-monospace" id="modalPriceBadgeSku">—</span>
                        <span class="badge bg-light text-dark border font-monospace" id="modalPriceBadgeCost">Weighted Cost: ₹0.00</span>
                        <span class="badge bg-light text-primary border font-monospace d-none" id="modalPriceBadgeLatestCost">Latest Purchase: ₹0.00</span>
                        <span class="badge bg-secondary-subtle text-secondary border" id="modalCategoryReadOnlyBadge"><i class="bi bi-lock-fill me-1"></i>Category: —</span>
                    </div>
                </div>

                <form id="editProductPriceForm" onsubmit="submitProductPriceEdit(event)">
                    <input type="hidden" id="modalVariantIdsInput" name="variant_ids" value="">
                    <input type="hidden" id="modalSourceTypeInput" name="source_type" value="">
                    <input type="hidden" id="modalSourceIdInput" name="source_id" value="0">
                    <input type="hidden" id="modalAllowRenameInput" name="allow_product_rename" value="0">

                    <!-- Editable Product Name (Single product edit only; Category/Subcategory remain locked) -->
                    <div class="mb-3" id="modalProductNameEditWrap">
                        <label for="modalProductNameInput" class="form-label small fw-bold text-uppercase text-muted">
                            PRODUCT NAME <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control fw-semibold" id="modalProductNameInput" name="product_name" maxlength="200" placeholder="Enter product name">
                        <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Only the Product Name updates — Category &amp; Subcategory remain unchanged.</small>
                    </div>

                    <!-- Attribute / Variant Selector (shown when batch has multiple attributes) -->
                    <div class="mb-3 d-none" id="modalAttributeSelectorWrap">
                        <label for="modalVariantAttributeSelect" class="form-label small fw-bold text-uppercase text-muted">
                            SELECT ATTRIBUTE / VARIANT TO EDIT <span class="text-danger">*</span>
                        </label>
                        <select id="modalVariantAttributeSelect" class="form-select form-select-sm fw-semibold border-primary-subtle" onchange="onModalVariantAttributeChange()">
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Choose a single attribute (e.g. Size/Color) to adjust its stock Qty or set a specific price.</small>
                    </div>

                    <!-- Price Inputs -->
                    <div class="row g-2 mb-3">
                        <div class="col-sm-4">
                            <label for="modalCostPriceInput" class="form-label small fw-bold text-uppercase text-muted">
                                COST PRICE (₹)
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white fw-bold">₹</span>
                                <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control fw-bold" id="modalCostPriceInput" name="cost_price" oninput="sanitizeDecimalPriceInput(this); calculatePriceMargins()">
                            </div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Cost per pc</small>
                        </div>
                        <div class="col-sm-4">
                            <label for="modalMrpInput" class="form-label small fw-bold text-uppercase text-muted">
                                MRP (₹) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white fw-bold">₹</span>
                                <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control fw-bold" id="modalMrpInput" name="mrp" required oninput="sanitizeDecimalPriceInput(this); calculatePriceMargins()">
                            </div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Catalog MRP</small>
                        </div>
                        <div class="col-sm-4">
                            <label for="modalSellingPriceInput" class="form-label small fw-bold text-uppercase text-muted">
                                DISCOUNT / SELL (₹) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white fw-bold text-success">₹</span>
                                <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control fw-bold text-success" id="modalSellingPriceInput" name="selling_price" required oninput="sanitizeDecimalPriceInput(this); calculatePriceMargins()">
                            </div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">POS selling rate</small>
                        </div>
                    </div>

                    <div id="modalPriceValidationMessage" class="alert alert-danger py-2 px-3 small mb-3" style="display: none;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> MRP must be greater than or equal to the Discount selling price.
                    </div>

                    <!-- Price Dynamics & Margin Box -->
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-uppercase text-muted" style="letter-spacing: 0.5px;">PRICE DYNAMICS &amp; MARGIN</span>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" id="modalDiscountBadge">0% Discount</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">Markup over Cost: <strong id="modalMarkupVal" class="text-success ms-1 font-monospace">+0%</strong></span>
                            <span class="text-muted">Discount on MRP: <strong id="modalDiscountVal" class="text-primary ms-1 font-monospace">0% Off</strong></span>
                        </div>
                    </div>

                    <!-- Safeguard Checkbox: Old QR Code Price Protection -->
                    <div class="card border-warning-subtle bg-warning bg-opacity-10 mb-3">
                        <div class="card-body p-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="modalDontAffectOldQr" name="dont_affect_old_qr" value="1">
                                <label class="form-check-label fw-bold text-dark small" for="modalDontAffectOldQr">
                                    <i class="bi bi-shield-lock-fill me-1 text-warning"></i> Don't affect old price on existing printed QR codes
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1 ms-4" style="font-size: 0.76rem;">
                                If enabled, already tagged/printed QR stickers keep their original stamped price. When scanned at POS, they will retain their printed price.
                            </small>
                        </div>
                    </div>

                    <!-- Stock Quantity Adjustment (Add + or Reduce -, logged to Stock Ledger) -->
                    <div class="card border-primary-subtle bg-primary bg-opacity-10 mb-3" id="modalStockAdjustCard">
                        <div class="card-body p-3">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" id="modalEnableStockReduction" onchange="toggleStockReductionFields(this.checked)">
                                <label class="form-check-label fw-bold text-dark small" for="modalEnableStockReduction">
                                    <i class="bi bi-plus-slash-minus me-1 text-primary"></i> Adjust Stock Quantity (+ Add / - Reduce in Stock Ledger)
                                </label>
                            </div>
                            <div id="modalStockReductionContainer" style="display: none;" class="mt-2 pt-2 border-top">
                                <div class="btn-group btn-group-sm w-100 mb-2" role="group">
                                    <input type="radio" class="btn-check" name="stock_action" id="stockActionAdd" value="add" checked onchange="updateStockAdjustPreview()">
                                    <label class="btn btn-outline-success fw-semibold" for="stockActionAdd">
                                        <i class="bi bi-plus-circle me-1"></i>Add Stock (+)
                                    </label>
                                    <input type="radio" class="btn-check" name="stock_action" id="stockActionReduce" value="reduce" onchange="updateStockAdjustPreview()">
                                    <label class="btn btn-outline-danger fw-semibold" for="stockActionReduce">
                                        <i class="bi bi-dash-circle me-1"></i>Reduce Stock (-)
                                    </label>
                                </div>
                                <div class="row g-2">
                                    <div class="col-sm-5">
                                        <label for="modalReduceQtyInput" class="form-label small fw-semibold text-muted mb-1" id="modalStockQtyLabel">Add Qty (Pcs)</label>
                                        <input type="number" step="1" min="0" class="form-control form-control-sm fw-bold" id="modalReduceQtyInput" name="stock_adjust_qty" value="0" placeholder="0" oninput="updateStockAdjustPreview()">
                                        <small class="text-muted d-block mt-1" id="modalCurrentStockNotice" style="font-size: 0.72rem;">Available: 0 pcs</small>
                                    </div>
                                    <div class="col-sm-7">
                                        <label for="modalReduceReasonSelect" class="form-label small fw-semibold text-muted mb-1">Reason (Logged in Stock Ledger)</label>
                                        <select class="form-select form-select-sm" id="modalReduceReasonSelect" name="stock_adjust_reason">
                                            <option value="New Stock / Physical Count Addition">New Stock / Count Addition</option>
                                            <option value="Opening Stock Adjustment">Opening Stock Adjustment</option>
                                            <option value="Inventory Audit Count Correction">Inventory Audit Correction</option>
                                            <option value="Damaged / Quarantined during price revision">Damaged / Quarantined</option>
                                            <option value="Promotional Sample / Giveaway">Promotional Sample</option>
                                            <option value="Manual Quantity Adjustment">Manual Adjustment</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Revision Notes -->
                    <div class="mb-3">
                        <label for="modalRevisionNotesInput" class="form-label small fw-bold text-uppercase text-muted">REVISION NOTES / REASON (OPTIONAL)</label>
                        <input type="text" class="form-control" id="modalRevisionNotesInput" name="revision_notes" placeholder="e.g. Stock top-up, product rename, price revision">
                    </div>

                    <!-- Footer Buttons -->
                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <button type="button" class="btn btn-light px-4 border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm" id="btnApplyPriceChanges">
                            <i class="bi bi-check-circle-fill me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: Variant Lots Breakdown              -->
<!-- ========================================== -->
<div class="modal fade" id="variantLotsBreakdownModal" tabindex="-1" aria-labelledby="variantLotsBreakdownModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: 960px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-3 px-4 border-0">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="variantLotsBreakdownModalLabel">
                        <i class="bi bi-layers-fill me-2 text-primary"></i>Variant Lots Breakdown
                    </h5>
                    <small class="text-white-50 font-monospace" id="breakdownHeaderMeta">—</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <div class="row g-2 mb-3">
                    <div class="col-md-2 col-6">
                        <div class="card border-0 border-start border-dark border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Inward</div>
                            <div class="fs-5 fw-bold text-dark font-monospace" id="bkTotalInward">0 pcs</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="card border-0 border-start border-success border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Available Stock</div>
                            <div class="fs-5 fw-bold text-success font-monospace" id="bkAvailableStock">0 pcs</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="card border-0 border-start border-danger border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Outward</div>
                            <div class="fs-5 fw-bold text-danger font-monospace" id="bkTotalOutward">0 pcs</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="card border-0 border-start border-primary border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Est. Valuation</div>
                            <div class="fs-5 fw-bold text-primary font-monospace" id="bkRemainingVal">₹0</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="card border-0 border-start border-info border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Weighted Avg Cost</div>
                            <div class="fs-5 fw-bold text-dark font-monospace" id="bkWeightedCost">₹0</div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="card border-0 border-start border-warning border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Latest Cost</div>
                            <div class="fs-5 fw-bold text-dark font-monospace" id="bkLatestCost">₹0</div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size: 12px; --bs-table-cell-padding-y: 0.25rem; --bs-table-cell-padding-x: 0.45rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Source #</th>
                                    <th>Source Type</th>
                                    <th>Program / PO #</th>
                                    <th>Date</th>
                                    <th class="text-center">Inward Qty</th>
                                    <th class="text-center">Available Qty</th>
                                    <th class="text-end">Unit Cost</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="breakdownSourcesTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.inventory-batch-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12) !important;
}
#inventoryBatchList table {
    min-width: 1050px;
}
.batch-list-row > td {
    padding-top: 0.85rem;
    padding-bottom: 0.85rem;
}
.batch-list-row.row-selected {
    background-color: rgba(25, 135, 84, 0.08) !important;
}
</style>

<script>
let currentBatchPage = 1;
let batchPageSize = 25;
let visibleBatchCards = [];
let currentBatchView = 'list';
let isPriceEditMode = false;
let currentPriceModalInstance = null;
let currentModalCostPrice = 0;

// Price Edit Mode Toggle (Image 2)
function togglePriceEditMode() {
    isPriceEditMode = !isPriceEditMode;
    const btn = document.querySelector('.btnTogglePriceEdit');
    const label = document.querySelector('.btnPriceEditLabel');
    const cols = document.querySelectorAll('.price-checkbox-col');
    const floatingBar = document.getElementById('priceFloatingActionBar');

    if (isPriceEditMode) {
        if (btn) {
            btn.classList.remove('btn-outline-success');
            btn.classList.add('btn-success');
        }
        if (label) label.textContent = 'Close Price Edit';
        cols.forEach(c => c.style.display = '');
    } else {
        if (btn) {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-success');
        }
        if (label) label.textContent = 'Edit Price';
        cols.forEach(c => c.style.display = 'none');
        clearPriceSelection();
        if (floatingBar) floatingBar.style.setProperty('display', 'none', 'important');
    }
}

function updateSelectedPriceCount() {
    const checked = document.querySelectorAll('.price-item-checkbox:checked');
    const count = checked.length;

    // Update row highlighting
    document.querySelectorAll('.batch-list-row').forEach(tr => {
        const chk = tr.querySelector('.price-item-checkbox');
        if (chk && chk.checked) {
            tr.classList.add('row-selected');
        } else {
            tr.classList.remove('row-selected');
        }
    });

    // Update header button
    const headerBtn = document.querySelector('.btnHeaderApplyPrice');
    const headerCount = document.querySelector('.headerSelectedPriceCount');
    if (headerBtn && headerCount) {
        headerCount.textContent = count;
        if (count > 0 && isPriceEditMode) {
            headerBtn.classList.remove('d-none');
        } else {
            headerBtn.classList.add('d-none');
        }
    }

    // Update floating bottom action bar (Image 2)
    const floatingBar = document.getElementById('priceFloatingActionBar');
    const floatingCount = document.getElementById('floatingSelectedCount');
    if (floatingBar && floatingCount) {
        floatingCount.textContent = count;
        if (count > 0 && isPriceEditMode) {
            floatingBar.style.removeProperty('display');
            floatingBar.style.display = 'flex';
        } else {
            floatingBar.style.setProperty('display', 'none', 'important');
        }
    }

    // Update master checkbox
    const allCheckboxes = document.querySelectorAll('.price-item-checkbox');
    const master = document.getElementById('thSelectAllPrice');
    if (master && allCheckboxes.length > 0) {
        master.checked = (checked.length === allCheckboxes.length);
        master.indeterminate = (checked.length > 0 && checked.length < allCheckboxes.length);
    }
}

function toggleSelectAllPrice(master) {
    const checked = master.checked;
    document.querySelectorAll('.price-item-checkbox').forEach(chk => {
        const row = chk.closest('tr');
        if (!row || row.style.display !== 'none') {
            chk.checked = checked;
        }
    });
    updateSelectedPriceCount();
}

function selectAllPriceItems(state) {
    document.querySelectorAll('.price-item-checkbox').forEach(chk => {
        const row = chk.closest('tr');
        if (!row || row.style.display !== 'none') {
            chk.checked = state;
        }
    });
    updateSelectedPriceCount();
}

function clearPriceSelection() {
    document.querySelectorAll('.price-item-checkbox').forEach(chk => {
        chk.checked = false;
    });
    const master = document.getElementById('thSelectAllPrice');
    if (master) {
        master.checked = false;
        master.indeterminate = false;
    }
    updateSelectedPriceCount();
}

let currentModalVariantsList = [];
let currentModalBatchAllIds = '';
let currentModalBaseStock = 0;

function updateStockAdjustPreview() {
    const noticeEl = document.getElementById('modalCurrentStockNotice');
    const qtyLabel = document.getElementById('modalStockQtyLabel');
    const qtyInput = document.getElementById('modalReduceQtyInput');
    const isReduce = document.getElementById('stockActionReduce')?.checked;
    const adjQty = Math.max(0, parseInt(qtyInput?.value || '0', 10) || 0);

    if (qtyLabel) {
        qtyLabel.textContent = isReduce ? 'Deduct Qty (Pcs)' : 'Add Qty (Pcs)';
    }
    if (qtyInput) {
        if (isReduce) {
            qtyInput.max = Math.max(0, currentModalBaseStock);
        } else {
            qtyInput.removeAttribute('max');
        }
    }
    if (noticeEl) {
        const nextQty = isReduce
            ? Math.max(0, currentModalBaseStock - adjQty)
            : (currentModalBaseStock + adjQty);
        noticeEl.innerHTML = adjQty > 0
            ? `Available: <strong>${currentModalBaseStock}</strong> &rarr; New: <strong class="${isReduce ? 'text-danger' : 'text-success'}">${nextQty} pcs</strong>`
            : `Available in stock: <strong>${currentModalBaseStock} pcs</strong>`;
    }
}

function onModalVariantAttributeChange() {
    const sel = document.getElementById('modalVariantAttributeSelect');
    if (!sel) return;
    const val = sel.value;
    document.getElementById('modalVariantIdsInput').value = val;
    const match = currentModalVariantsList.find(v => String(v.variant_id) === String(val));
    if (match) {
        document.getElementById('modalPriceHeaderSku').textContent = 'SKU: ' + (match.sku || '—');
        document.getElementById('modalPriceBadgeSku').textContent = match.sku || 'SKU';
        currentModalCostPrice = parseFloat(match.cost_price || 0);
        document.getElementById('modalPriceBadgeCost').textContent = 'Cost: ₹' + currentModalCostPrice.toFixed(2);
        const costInput = document.getElementById('modalCostPriceInput');
        if (costInput) costInput.value = currentModalCostPrice > 0 ? currentModalCostPrice.toFixed(2) : '0.00';
        document.getElementById('modalMrpInput').value = match.mrp > 0 ? parseFloat(match.mrp).toFixed(2) : '';
        document.getElementById('modalSellingPriceInput').value = match.selling_price > 0 ? parseFloat(match.selling_price).toFixed(2) : '';
        currentModalBaseStock = parseInt(match.remaining_qty || 0, 10);
        updateStockAdjustPreview();
        calculatePriceMargins();
    } else if (currentModalVariantsList.length > 0) {
        currentModalBaseStock = currentModalVariantsList.reduce((acc, v) => acc + parseInt(v.remaining_qty || 0, 10), 0);
        updateStockAdjustPreview();
    }
}

// Open modal for a single product
function openEditPriceModal(data) {
    if (!data) return;
    const modalEl = document.getElementById('editProductPriceModal');
    if (!modalEl) return;

    currentModalVariantsList = Array.isArray(data.variants) ? data.variants : [];
    currentModalBatchAllIds = String(data.variant_id || '');
    const attrWrap = document.getElementById('modalAttributeSelectorWrap');
    const attrSel = document.getElementById('modalVariantAttributeSelect');
    if (attrWrap && attrSel) {
        if (currentModalVariantsList.length > 1) {
            attrSel.innerHTML = '';
            const allOpt = document.createElement('option');
            allOpt.value = currentModalBatchAllIds;
            allOpt.textContent = `All Attributes (${currentModalVariantsList.length} variants)`;
            attrSel.appendChild(allOpt);
            currentModalVariantsList.forEach(v => {
                const opt = document.createElement('option');
                opt.value = String(v.variant_id);
                const labelParts = [
                    v.size_name ? ('Size: ' + v.size_name) : '',
                    v.color_name ? ('Color: ' + v.color_name) : '',
                    v.sku ? ('SKU: ' + v.sku) : ('VID #' + v.variant_id)
                ].filter(Boolean);
                opt.textContent = labelParts.join(' | ') + ' (' + (v.remaining_qty || 0) + ' pcs — ₹' + parseFloat(v.selling_price || 0).toFixed(2) + ')';
                attrSel.appendChild(opt);
            });
            attrWrap.classList.remove('d-none');
        } else {
            attrWrap.classList.add('d-none');
            attrSel.innerHTML = '';
        }
    }

    document.getElementById('modalVariantIdsInput').value = data.variant_id || '';
    document.getElementById('modalSourceTypeInput').value = data.source_type || '';
    document.getElementById('modalSourceIdInput').value = data.source_id || '0';
    document.getElementById('modalAllowRenameInput').value = '1';

    const nameWrap = document.getElementById('modalProductNameEditWrap');
    const nameInput = document.getElementById('modalProductNameInput');
    if (nameWrap && nameInput) {
        nameWrap.classList.remove('d-none');
        nameInput.value = data.raw_product_name || data.product_name || '';
        nameInput.disabled = false;
    }

    const catBadge = document.getElementById('modalCategoryReadOnlyBadge');
    if (catBadge) {
        catBadge.innerHTML = `<i class="bi bi-lock-fill me-1"></i>Category: ${data.category_name || 'Locked'}`;
        catBadge.classList.remove('d-none');
    }

    document.getElementById('modalPriceHeaderSku').textContent = 'SKU: ' + (data.sku || '—');
    document.getElementById('modalPriceProductName').textContent = data.product_name || 'Product';
    document.getElementById('modalPriceBadgeSku').textContent = data.sku || 'SKU';
    
    currentModalCostPrice = parseFloat(data.weighted_cost_price || data.cost_price || 0);
    const latestCostVal = parseFloat(data.latest_cost_price || currentModalCostPrice || 0);
    const lotCountVal = parseInt(data.lot_count || 1, 10);
    document.getElementById('modalPriceBadgeCost').textContent = (lotCountVal > 1 ? 'Weighted Cost: ₹' : 'Cost: ₹') + currentModalCostPrice.toFixed(2);
    const latestCostBadge = document.getElementById('modalPriceBadgeLatestCost');
    if (latestCostBadge) {
        if (lotCountVal > 1 && latestCostVal > 0) {
            latestCostBadge.textContent = 'Latest Purchase: ₹' + latestCostVal.toFixed(2);
            latestCostBadge.classList.remove('d-none');
        } else {
            latestCostBadge.classList.add('d-none');
        }
    }
    const costInput = document.getElementById('modalCostPriceInput');
    if (costInput) costInput.value = currentModalCostPrice > 0 ? currentModalCostPrice.toFixed(2) : '0.00';

    const mrp = parseFloat(data.mrp || 0);
    const sellingPrice = parseFloat(data.selling_price || 0);
    document.getElementById('modalMrpInput').value = mrp > 0 ? mrp.toFixed(2) : '';
    document.getElementById('modalSellingPriceInput').value = sellingPrice > 0 ? sellingPrice.toFixed(2) : '';
    document.getElementById('modalRevisionNotesInput').value = '';

    // Stock adjustment
    currentModalBaseStock = parseInt(data.remaining_qty || 0, 10);
    const addRadio = document.getElementById('stockActionAdd');
    if (addRadio) addRadio.checked = true;
    const reduceInput = document.getElementById('modalReduceQtyInput');
    if (reduceInput) {
        reduceInput.value = '0';
    }
    const reduceCheck = document.getElementById('modalEnableStockReduction');
    if (reduceCheck) {
        reduceCheck.checked = false;
        toggleStockReductionFields(false);
    }
    updateStockAdjustPreview();

    calculatePriceMargins();

    if (!currentPriceModalInstance) {
        currentPriceModalInstance = new bootstrap.Modal(modalEl);
    }
    currentPriceModalInstance.show();
}

// Open modal for multiple selected products
function openBulkPriceModal() {
    const checked = Array.from(document.querySelectorAll('.price-item-checkbox:checked'));
    if (!checked.length) return;

    const modalEl = document.getElementById('editProductPriceModal');
    if (!modalEl) return;

    const variantIds = checked.map(c => c.value);
    document.getElementById('modalVariantIdsInput').value = variantIds.join(',');
    document.getElementById('modalSourceTypeInput').value = '';
    document.getElementById('modalSourceIdInput').value = '0';

    const first = checked[0];
    const count = checked.length;
    document.getElementById('modalAllowRenameInput').value = count === 1 ? '1' : '0';

    const nameWrap = document.getElementById('modalProductNameEditWrap');
    const nameInput = document.getElementById('modalProductNameInput');
    if (nameWrap && nameInput) {
        if (count === 1) {
            nameWrap.classList.remove('d-none');
            nameInput.value = first.getAttribute('data-product-name') || '';
            nameInput.disabled = false;
        } else {
            nameWrap.classList.add('d-none');
            nameInput.value = '';
            nameInput.disabled = true;
        }
    }

    const catBadge = document.getElementById('modalCategoryReadOnlyBadge');
    if (catBadge) catBadge.classList.add('d-none');

    document.getElementById('modalPriceHeaderSku').textContent = count > 1 
        ? `${count} Products Selected` 
        : ('SKU: ' + (first.getAttribute('data-sku') || '—'));
    document.getElementById('modalPriceProductName').textContent = count > 1 
        ? `Bulk Price Update (${count} Selected Items)` 
        : (first.getAttribute('data-product-name') || 'Product');
    document.getElementById('modalPriceBadgeSku').textContent = count > 1 
        ? `${count} Items` 
        : (first.getAttribute('data-sku') || 'SKU');

    currentModalCostPrice = parseFloat(first.getAttribute('data-cost-price') || 0);
    document.getElementById('modalPriceBadgeCost').textContent = 'Cost: ₹' + currentModalCostPrice.toFixed(2);
    const costInput = document.getElementById('modalCostPriceInput');
    if (costInput) costInput.value = currentModalCostPrice > 0 ? currentModalCostPrice.toFixed(2) : '0.00';

    const mrp = parseFloat(first.getAttribute('data-mrp') || 0);
    const sellingPrice = parseFloat(first.getAttribute('data-selling-price') || 0);
    document.getElementById('modalMrpInput').value = mrp > 0 ? mrp.toFixed(2) : '';
    document.getElementById('modalSellingPriceInput').value = sellingPrice > 0 ? sellingPrice.toFixed(2) : '';
    document.getElementById('modalRevisionNotesInput').value = '';

    currentModalBaseStock = checked.reduce((acc, c) => acc + parseInt(c.getAttribute('data-stock') || 0, 10), 0);
    const addRadio = document.getElementById('stockActionAdd');
    if (addRadio) addRadio.checked = true;
    const reduceInput = document.getElementById('modalReduceQtyInput');
    if (reduceInput) {
        reduceInput.value = '0';
    }
    const reduceCheck = document.getElementById('modalEnableStockReduction');
    if (reduceCheck) {
        reduceCheck.checked = false;
        toggleStockReductionFields(false);
    }
    updateStockAdjustPreview();

    calculatePriceMargins();

    if (!currentPriceModalInstance) {
        currentPriceModalInstance = new bootstrap.Modal(modalEl);
    }
    currentPriceModalInstance.show();
}

function toggleStockReductionFields(checked) {
    const container = document.getElementById('modalStockReductionContainer');
    const qtyInput = document.getElementById('modalReduceQtyInput');
    if (container) {
        container.style.display = checked ? 'block' : 'none';
    }
    if (!checked && qtyInput) {
        qtyInput.value = '0';
        updateStockAdjustPreview();
    }
}

// Allow numbers and at most one decimal point (up to 2 decimal places)
function sanitizeDecimalPriceInput(el) {
    if (!el) return;
    let val = String(el.value || '').replace(/[^0-9.]/g, '');
    const dotIdx = val.indexOf('.');
    if (dotIdx !== -1) {
        val = val.slice(0, dotIdx + 1) + val.slice(dotIdx + 1).replace(/\./g, '').slice(0, 2);
    }
    if (el.value !== val) {
        el.value = val;
    }
}

// Live calculation of markup and discount percentage
function calculatePriceMargins() {
    const costInput = document.getElementById('modalCostPriceInput');
    const mrpInput = document.getElementById('modalMrpInput');
    const sellingInput = document.getElementById('modalSellingPriceInput');
    const mrp = parseFloat(mrpInput.value || 0);
    const selling = parseFloat(sellingInput.value || 0);
    const cost = costInput && costInput.value !== '' ? (parseFloat(costInput.value) || 0) : currentModalCostPrice;
    const costBadge = document.getElementById('modalPriceBadgeCost');
    if (costBadge) costBadge.textContent = 'Cost: ₹' + cost.toFixed(2);

    const validationMsg = document.getElementById('modalPriceValidationMessage');
    const isInvalid = selling > 0 && mrp > 0 && mrp < selling;
    if (validationMsg) {
        validationMsg.style.display = isInvalid ? 'block' : 'none';
    }

    // Markup over Cost
    const markupEl = document.getElementById('modalMarkupVal');
    if (markupEl) {
        if (cost > 0 && selling > 0) {
            const markup = ((selling - cost) / cost) * 100;
            const sign = markup >= 0 ? '+' : '';
            markupEl.textContent = sign + Math.round(markup) + '%';
            markupEl.className = (markup >= 0 ? 'text-success' : 'text-danger') + ' ms-1 font-monospace';
        } else {
            markupEl.textContent = '+0%';
            markupEl.className = 'text-success ms-1 font-monospace';
        }
    }

    // Discount on MRP
    const discountValEl = document.getElementById('modalDiscountVal');
    const discountBadgeEl = document.getElementById('modalDiscountBadge');
    if (mrp > 0 && mrp >= selling && selling > 0) {
        const disc = ((mrp - selling) / mrp) * 100;
        const discRound = Math.round(disc);
        if (discountValEl) discountValEl.textContent = discRound + '% Off';
        if (discountBadgeEl) discountBadgeEl.textContent = discRound + '% Discount';
    } else {
        if (discountValEl) discountValEl.textContent = '0% Off';
        if (discountBadgeEl) discountBadgeEl.textContent = '0% Discount';
    }
}

// Submit AJAX Price Update
function submitProductPriceEdit(e) {
    e.preventDefault();
    const btn = document.getElementById('btnApplyPriceChanges');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';
    }

    const form = document.getElementById('editProductPriceForm');
    const formData = new FormData(form);
    const stockAdjCheck = document.getElementById('modalEnableStockReduction');
    if (!stockAdjCheck || !stockAdjCheck.checked) {
        formData.set('stock_adjust_qty', '0');
        formData.set('stock_action', '');
    }

    fetch('<?= url('production/inventory/update-price') ?>', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Save Changes';
        }

        if (data.success) {
            // Update table rows in place
            if (data.updated_variants && Array.isArray(data.updated_variants)) {
                data.updated_variants.forEach(uv => {
                    const matchedRows = Array.from(document.querySelectorAll('.batch-list-row[data-variant-id="' + uv.variant_id + '"]'));
                    const legacyRow = document.getElementById('stock-row-' + uv.variant_id);
                    if (legacyRow && !matchedRows.includes(legacyRow)) matchedRows.push(legacyRow);

                    matchedRows.forEach(row => {
                        const mrpEl = row.querySelector('.row-mrp-val');
                        if (mrpEl) mrpEl.textContent = uv.formatted_mrp || ('₹' + parseFloat(uv.new_mrp).toFixed(2));

                        const sellEl = row.querySelector('.row-selling-val');
                        if (sellEl) sellEl.textContent = uv.formatted_selling_price || ('₹' + parseFloat(uv.new_selling_price).toFixed(2));

                        const stockEl = row.querySelector('.row-stock-val');
                        let remQty = parseInt(row.getAttribute('data-stock') || 0, 10);
                        if (uv.stock_reduced > 0) {
                            remQty = Math.max(0, remQty - parseInt(uv.stock_reduced, 10));
                            if (stockEl) stockEl.textContent = remQty + ' pcs';
                            row.setAttribute('data-stock', remQty);
                        } else if (uv.stock_added > 0) {
                            remQty = remQty + parseInt(uv.stock_added, 10);
                            if (stockEl) stockEl.textContent = remQty + ' pcs';
                            row.setAttribute('data-stock', remQty);
                        }

                        const valEl = row.querySelector('.row-val-val');
                        if (valEl) {
                            const totalVal = remQty * parseFloat(uv.new_selling_price);
                            valEl.textContent = '₹' + totalVal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                        }

                        // Update checkbox dataset
                        const chk = row.querySelector('.price-item-checkbox');
                        if (chk) {
                            chk.setAttribute('data-mrp', uv.new_mrp);
                            chk.setAttribute('data-selling-price', uv.new_selling_price);
                            chk.setAttribute('data-stock', remQty);
                        }
                    });
                });
            }

            clearPriceSelection();
            if (currentPriceModalInstance) {
                currentPriceModalInstance.hide();
            }

            // Show Toast Alert
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed bottom-0 end-0 m-3 shadow-lg z-3';
            alertDiv.style.maxWidth = '420px';
            alertDiv.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill fs-4 me-2 text-success"></i>
                    <div>
                        <strong>Updated!</strong>
                        <div class="small">${data.message || 'Product name, stock, and prices updated successfully.'}</div>
                        ${data.dont_affect_old_qr ? '<div class="small text-muted mt-1"><i class="bi bi-shield-check me-1"></i>Existing printed QR stickers will retain their original price.</div>' : ''}
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            document.body.appendChild(alertDiv);
            setTimeout(() => {
                window.location.reload();
            }, 600);
        } else {
            alert(data.message || 'Failed to update prices. Please try again.');
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Save Changes';
        }
        alert('An error occurred while saving price changes: ' + err.message);
    });
}

// Row click to toggle checkbox in Price Edit mode
document.addEventListener('click', function(e) {
    if (!isPriceEditMode) return;
    const tr = e.target.closest('tr.batch-list-row');
    if (!tr) return;
    if (e.target.closest('a, button, input[type="checkbox"], label')) return;
    const chk = tr.querySelector('.price-item-checkbox');
    if (chk) {
        chk.checked = !chk.checked;
        updateSelectedPriceCount();
    }
});

function switchBatchView(mode) {
    const grid = document.getElementById('inventoryBatchesGrid');
    const table = document.getElementById('inventoryBatchList');
    const cardsButton = document.getElementById('batchCardsViewButton');
    const listButton = document.getElementById('batchListViewButton');
    const showList = mode === 'list';
    currentBatchView = mode;

    if (grid) {
        grid.classList.toggle('inventory-batch-list-mode', showList);
        grid.style.display = showList ? 'none' : '';
    }
    if (table) table.style.display = showList ? '' : 'none';
    if (cardsButton) {
        cardsButton.classList.toggle('btn-primary', !showList);
        cardsButton.classList.toggle('active', !showList);
        cardsButton.classList.toggle('btn-outline-secondary', showList);
    }
    if (listButton) {
        listButton.classList.toggle('btn-primary', showList);
        listButton.classList.toggle('active', showList);
        listButton.classList.toggle('btn-outline-secondary', !showList);
    }
    currentBatchPage = 1;
    renderBatchPagination();
}

function clearSearchInput() {
    const searchInput = document.getElementById('inventorySearchInput');
    if (searchInput) {
        searchInput.value = '';
        document.getElementById('inventoryFilterForm').submit();
    }
}

function clearLiveFilter() {
    const searchInput = document.getElementById('inventorySearchInput');
    if (searchInput) {
        searchInput.value = '';
        filterBatchesLive('');
    }
}

function filterBatchesLive(query) {
    const term = (query || '').trim().toLowerCase();
    const allCards = Array.from(document.querySelectorAll('.batch-card-col'));
    const batchRows = Array.from(document.querySelectorAll('.batch-list-row'));
    const alertEl = document.getElementById('noMatchingBatchesAlert');
    const paginationContainer = document.getElementById('batchPaginationContainer');
    const badgeEl = document.getElementById('totalBatchBadgeCount');

    visibleBatchCards = allCards.filter(card => {
        if (!term) return true;
        const searchText = (card.getAttribute('data-search-text') || '').toLowerCase();
        return searchText.includes(term);
    });
    batchRows.forEach(row => {
        const searchText = (row.getAttribute('data-search-text') || '').toLowerCase();
        row.dataset.filterMatch = String(!term || searchText.includes(term));
    });

    if (badgeEl) {
        const matchingVariants = batchRows.filter(row => row.dataset.filterMatch === 'true').length;
        badgeEl.textContent = `${matchingVariants} Variants`;
    }

    if (visibleBatchCards.length === 0 && allCards.length > 0) {
        if (alertEl) alertEl.style.display = 'block';
        if (paginationContainer) paginationContainer.style.display = 'none';
        allCards.forEach(c => c.style.display = 'none');
        batchRows.forEach(row => row.style.display = 'none');
        return;
    }

    if (alertEl) alertEl.style.display = 'none';
    if (paginationContainer) paginationContainer.style.display = '';

    currentBatchPage = 1;
    renderBatchPagination();
}

function changeBatchPageSize(newSize) {
    batchPageSize = (newSize === 'all') ? 'all' : parseInt(newSize, 10);
    currentBatchPage = 1;
    renderBatchPagination();
}

function goToBatchPage(page) {
    currentBatchPage = page;
    renderBatchPagination();
    const activeList = currentBatchView === 'list'
        ? document.getElementById('inventoryBatchList')
        : document.getElementById('inventoryBatchesGrid');
    if (activeList) activeList.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderBatchPagination() {
    const allCards = Array.from(document.querySelectorAll('.batch-card-col'));
    const batchRows = Array.from(document.querySelectorAll('.batch-list-row'));
    if (allCards.length === 0 && batchRows.length === 0) return;

    const productsToPaginate = batchRows.filter(row => row.dataset.filterMatch !== 'false');
    const cardsToPaginate = (visibleBatchCards && visibleBatchCards.length > 0) ? visibleBatchCards : allCards;
    const totalEntries = productsToPaginate.length;
    const isAll = (batchPageSize === 'all');
    const effectiveSize = isAll ? totalEntries : parseInt(batchPageSize, 10);
    const totalPages = isAll ? 1 : Math.ceil(totalEntries / effectiveSize) || 1;

    if (currentBatchPage > totalPages) currentBatchPage = totalPages;
    if (currentBatchPage < 1) currentBatchPage = 1;

    const startIdx = isAll ? 0 : (currentBatchPage - 1) * effectiveSize;
    const endIdx = isAll ? totalEntries : Math.min(startIdx + effectiveSize, totalEntries);

    allCards.forEach(card => card.style.display = 'none');
    batchRows.forEach(row => row.style.display = 'none');

    productsToPaginate.forEach((entry, idx) => {
        const isOnPage = idx >= startIdx && idx < endIdx;
        entry.style.display = isOnPage ? '' : 'none';
    });
    cardsToPaginate.forEach((card, idx) => {
        const isOnPage = idx >= startIdx && idx < endIdx;
        card.style.display = isOnPage ? '' : 'none';
    });

    const infoEl = document.getElementById('batchPageInfo');
    if (infoEl) {
        if (totalEntries === 0) {
            infoEl.innerHTML = `Showing <strong>0</strong> variants`;
        } else {
            infoEl.innerHTML = `Showing <strong>${startIdx + 1}</strong> to <strong>${endIdx}</strong> of <strong>${totalEntries}</strong> variants`;
        }
    }

    const paginationList = document.getElementById('batchPaginationList');
    if (!paginationList) return;

    if (totalPages <= 1) {
        paginationList.innerHTML = `
            <li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-left me-1"></i> Prev</span></li>
            <li class="page-item active"><span class="page-link">1</span></li>
            <li class="page-item disabled"><span class="page-link">Next <i class="bi bi-chevron-right ms-1"></i></span></li>
        `;
        return;
    }

    let html = '';
    const prevDisabled = (currentBatchPage <= 1) ? 'disabled' : '';
    html += `<li class="page-item ${prevDisabled}">
        <a class="page-link" href="javascript:void(0)" onclick="${currentBatchPage > 1 ? `goToBatchPage(${currentBatchPage - 1})` : 'return false;'}" aria-label="Previous">
            <i class="bi bi-chevron-left me-1"></i> Prev
        </a>
    </li>`;

    for (let p = 1; p <= totalPages; p++) {
        const isActive = (p === currentBatchPage) ? 'active' : '';
        html += `<li class="page-item ${isActive}">
            <a class="page-link" href="javascript:void(0)" onclick="goToBatchPage(${p})">${p}</a>
        </li>`;
    }

    const nextDisabled = (currentBatchPage >= totalPages) ? 'disabled' : '';
    html += `<li class="page-item ${nextDisabled}">
        <a class="page-link" href="javascript:void(0)" onclick="${currentBatchPage < totalPages ? `goToBatchPage(${currentBatchPage + 1})` : 'return false;'}" aria-label="Next">
            Next <i class="bi bi-chevron-right ms-1"></i>
        </a>
    </li>`;

    paginationList.innerHTML = html;
}

document.addEventListener('DOMContentLoaded', function() {
    switchBatchView('list');
    renderBatchPagination();

    const searchInput = document.getElementById('inventorySearchInput');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function(e) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                filterBatchesLive(e.target.value);
            }, 150);
        });
    }
});

function escHtmlInv(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

let currentVariantLotsModalInstance = null;
function openVariantLotsModal(payload) {
    if (!payload) return;
    const modalEl = document.getElementById('variantLotsBreakdownModal');
    if (!modalEl) return;

    const headerTitle = document.getElementById('variantLotsBreakdownModalLabel');
    if (headerTitle) {
        headerTitle.innerHTML = `<i class="bi bi-layers-fill me-2 text-primary"></i>${escHtmlInv(payload.variant_code || '')} — ${escHtmlInv(payload.product_name || 'Variant Lots')}`;
    }
    const headerMeta = document.getElementById('breakdownHeaderMeta');
    if (headerMeta) {
        const parts = [
            payload.size_name ? ('Size: ' + payload.size_name) : '',
            payload.color_name ? ('Color: ' + payload.color_name) : '',
            payload.sku ? ('SKU: ' + payload.sku) : ''
        ].filter(Boolean);
        headerMeta.textContent = parts.join(' | ') || 'Source Lots & Batches';
    }

    document.getElementById('bkTotalInward').textContent = Number(payload.total_inward || 0).toLocaleString() + ' pcs';
    document.getElementById('bkAvailableStock').textContent = Number(payload.remaining_pieces || 0).toLocaleString() + ' pcs';
    document.getElementById('bkTotalOutward').textContent = Number(payload.total_outward || 0).toLocaleString() + ' pcs';
    document.getElementById('bkRemainingVal').textContent = '₹' + Number(payload.remaining_value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('bkWeightedCost').textContent = '₹' + Number(payload.weighted_cost || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('bkLatestCost').textContent = '₹' + Number(payload.latest_cost || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const tbody = document.getElementById('breakdownSourcesTbody');
    const sources = Array.isArray(payload.sources) ? payload.sources : [];
    const typeLabels = {
        supply: '<span class="badge bg-primary-subtle text-primary border">Third-Party Purchase</span>',
        qc: '<span class="badge bg-success-subtle text-success border">Stitching QC</span>',
        inward: '<span class="badge bg-info-subtle text-info border">Inward Transfer</span>',
        catalog: '<span class="badge bg-secondary-subtle text-secondary border">Catalog Stock</span>'
    };

    if (!sources.length) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No source lots found.</td></tr>';
    } else {
        tbody.innerHTML = sources.map(src => {
            const typeBadge = typeLabels[src.source_type] || `<span class="badge bg-light text-dark border">${escHtmlInv(src.source_type || 'Lot')}</span>`;
            const poText = escHtmlInv(src.purchase_number || src.program_number || '—');
            const dtText = escHtmlInv(src.date || '—');
            const viewUrlWithFilter = src.view_url
                ? (src.view_url + (payload.variant_code ? ((src.view_url.includes('?') ? '&' : '?') + 'variant_code=' + encodeURIComponent(payload.variant_code)) : ''))
                : '';
            const viewBtn = viewUrlWithFilter
                ? `<a href="${escHtmlInv(viewUrlWithFilter)}" class="btn btn-sm btn-outline-secondary me-1" title="View Source"><i class="bi bi-eye me-1"></i>View</a>`
                : '';
            const packBtn = '';
            return `<tr>
                <td class="fw-semibold font-monospace text-dark">${escHtmlInv(src.source_label || '—')}</td>
                <td>${typeBadge}</td>
                <td class="fw-medium">${poText}</td>
                <td class="small text-muted">${dtText}</td>
                <td class="text-center fw-semibold">${Number(src.inwarded_qty || 0).toLocaleString()} pcs</td>
                <td class="text-center fw-bold text-success">${Number(src.available_qty || 0).toLocaleString()} pcs</td>
                <td class="text-end font-monospace">₹${Number(src.unit_price || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                <td class="text-end text-nowrap">${viewBtn}${packBtn}</td>
            </tr>`;
        }).join('');
    }

    if (!currentVariantLotsModalInstance) {
        currentVariantLotsModalInstance = new bootstrap.Modal(modalEl);
    }
    currentVariantLotsModalInstance.show();
}

function confirmDeleteInventoryRow(btn, label, lotsList) {
    const form = btn?.closest('form');
    if (!form) return;
    const lotsArray = Array.isArray(lotsList) ? lotsList.filter(Boolean) : [];
    const lotsText = lotsArray.length > 0 ? ('\n\nLinked source lots (preserved in history):\n• ' + lotsArray.join('\n• ')) : '';
    const msg = 'Clear all available stock balances for "' + label + '" in this concern? Purchase bills, QR stickers, and QC history will be preserved.' + lotsText;
    if (typeof window.showModernConfirm === 'function') {
        const lotsHtml = lotsArray.length > 0
            ? '<div class="mt-2 p-2 bg-light rounded border small text-start"><strong>Linked Source Lots (Preserved):</strong><ul class="mb-0 ps-3 mt-1">' + lotsArray.map(l => '<li>' + escHtmlInv(l) + '</li>').join('') + '</ul></div>'
            : '';
        window.showModernConfirm({
            title: 'Clear Variant Available Stock',
            message: 'Clear all available stock balances for <strong>' + escHtmlInv(label) + '</strong> in the active concern? Purchase invoices, QR tags, and QC records will not be deleted.' + lotsHtml,
            confirmText: 'Clear Stock',
            btnClass: 'btn-danger',
            iconClass: 'bi bi-trash3-fill text-danger',
            onConfirm: function() { form.submit(); }
        });
    } else if (confirm(msg)) {
        form.submit();
    }
}
</script>

<!-- ========================================== -->
<!-- FLOATING MODAL: Stock Ledger (+/-)         -->
<!-- ========================================== -->
<div class="modal fade" id="floatingStockLedgerModal" tabindex="-1" aria-labelledby="floatingStockLedgerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: 960px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white py-3 px-4 border-0">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="floatingStockLedgerModalLabel">
                        <i class="bi bi-journal-text me-2 text-info"></i>Stock Ledger (Added &amp; Reduced Counts)
                    </h5>
                    <small class="text-white-50">Live audit log of every stock addition (+), sale/outward reduction (-), damage &amp; adjustment</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" onclick="closeFloatingStockLedger()"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <!-- Floating Summary Strip -->
                <div class="row g-2 mb-3">
                    <div class="col-md-3 col-6">
                        <div class="card border-0 border-start border-success border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Added (+)</div>
                            <div class="fs-5 fw-bold text-success font-monospace" id="flLedgerAdded">+0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card border-0 border-start border-danger border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Reduced (-)</div>
                            <div class="fs-5 fw-bold text-danger font-monospace" id="flLedgerReduced">-0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card border-0 border-start border-primary border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Net Movement</div>
                            <div class="fs-5 fw-bold text-primary font-monospace" id="flLedgerNet">0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card border-0 border-start border-secondary border-4 shadow-xs p-2 px-3 h-100">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Entries</div>
                            <div class="fs-5 fw-bold text-dark font-monospace" id="flLedgerCount">0</div>
                        </div>
                    </div>
                </div>

                <!-- Floating Filters -->
                <div class="card border shadow-xs mb-3">
                    <div class="card-body p-2 px-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-2 col-6">
                                <label class="form-label small text-muted fw-semibold mb-1">Movement</label>
                                <select id="flLedgerFlow" class="form-select form-select-sm" onchange="loadFloatingStockLedger()">
                                    <option value="">All (+ / -)</option>
                                    <option value="IN">Added (+) Only</option>
                                    <option value="OUT">Reduced (-) Only</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small text-muted fw-semibold mb-1">Product / Variant</label>
                                <select id="flLedgerVariant" class="form-select form-select-sm" onchange="loadFloatingStockLedger()">
                                    <option value="0">All Variants</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label small text-muted fw-semibold mb-1">Action Type</label>
                                <select id="flLedgerType" class="form-select form-select-sm" onchange="loadFloatingStockLedger()">
                                    <option value="">All Actions</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label small text-muted fw-semibold mb-1">From Date</label>
                                <input type="date" id="flLedgerFromDate" class="form-control form-control-sm" onchange="loadFloatingStockLedger()">
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label small text-muted fw-semibold mb-1">To Date</label>
                                <input type="date" id="flLedgerToDate" class="form-control form-control-sm" onchange="loadFloatingStockLedger()">
                            </div>
                            <div class="col-md-1 col-6 d-flex gap-1">
                                <button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="resetFloatingStockLedgerFilters()" title="Reset Filters">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </div>
                            <div class="col-12 mt-1">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                    <input type="text" id="flLedgerSearch" class="form-control" placeholder="Search Variant ID (e.g. V0009), SKU, product name, location, notes, staff..." autocomplete="off">
                                    <button type="button" class="btn btn-primary fw-semibold px-3" onclick="loadFloatingStockLedger()">Filter</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Floating Ledger Table -->
                <div class="card border shadow-xs">
                    <div class="table-responsive" style="max-height: 430px;">
                        <table class="table table-hover align-middle mb-0 table-sm">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="ps-3 py-2">Date &amp; Time</th>
                                    <th>Product &amp; Variant</th>
                                    <th>Action / Reason</th>
                                    <th>Location &amp; State</th>
                                    <th class="text-end text-success">Added (+)</th>
                                    <th class="text-end text-danger">Reduced (-)</th>
                                    <th class="text-end">Balance After</th>
                                    <th class="pe-3">Reference &amp; Staff</th>
                                </tr>
                            </thead>
                            <tbody id="flLedgerTableBody">
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div> Loading stock ledger...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white py-2.5 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <small class="text-muted" id="flLedgerScopeNote">Showing latest 500 stock movements in active concern</small>
                    <?php if ((function_exists('isSuperAdmin') && isSuperAdmin()) || (function_exists('isAdmin') && isAdmin())): ?>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input cursor-pointer" type="checkbox" id="flLedgerOverall" onchange="loadFloatingStockLedger()">
                            <label class="form-check-label small fw-semibold cursor-pointer text-dark" for="flLedgerOverall">Admin Overall (All Concerns)</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="exportFloatingStockLedger('CSV')">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i>Export CSV
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="exportFloatingStockLedger('PRINT')">
                        <i class="bi bi-printer-fill me-1"></i>Print / Save PDF
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary px-3 fw-semibold" data-bs-dismiss="modal" onclick="closeFloatingStockLedger()">
                        <i class="bi bi-x-circle me-1"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let floatingStockLedgerModalInstance = null;
let floatingLedgerSearchTimer = null;

const FL_TX_LABEL_MAP = {
    'PRODUCTION_RECEIPT':   ['Warehouse Inward', 'bg-success-subtle text-success border-success-subtle', 'bi-box-arrow-in-down'],
    'PRODUCTION_SALE':      ['POS Bill Sale', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-receipt'],
    'OUTWARD_DISPATCH':     ['Outward Dispatch', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-truck'],
    'OUTWARD_CANCEL':       ['Outward Cancelled', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-arrow-counterclockwise'],
    'QC_INSPECTION_PASSED': ['QC / Stock Added', 'bg-success-subtle text-success border-success-subtle', 'bi-patch-check'],
    'PURCHASE_RECEIPT':     ['Purchase / Mapping Added', 'bg-success-subtle text-success border-success-subtle', 'bi-bag-plus'],
    'PURCHASE_GRN':         ['Purchase GRN Added', 'bg-success-subtle text-success border-success-subtle', 'bi-bag-plus'],
    'RETURN_RESTOCK':       ['Customer Return Restock', 'bg-success-subtle text-success border-success-subtle', 'bi-arrow-return-left'],
    'RETURN_DAMAGED':       ['Return Damaged', 'bg-warning-subtle text-warning-emphasis border-warning-subtle', 'bi-exclamation-triangle'],
    'DAMAGE_QUARANTINE':    ['Damage Quarantine', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-exclamation-octagon'],
    'INWARD_REVERSAL':      ['Inward Reversed', 'bg-warning-subtle text-warning-emphasis border-warning-subtle', 'bi-arrow-counterclockwise'],
    'BILL_EDIT_REVERSAL':   ['Bill Edit Restored', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-pencil-square'],
    'BILL_DELETE_REVERSAL': ['Bill Deleted Restored', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-trash'],
    'STOCK_ADJUSTMENT':     ['Stock Adjustment', 'bg-primary-subtle text-primary border-primary-subtle', 'bi-sliders'],
    'INVENTORY_ADJUSTMENT': ['Inventory Adjustment', 'bg-primary-subtle text-primary border-primary-subtle', 'bi-sliders'],
    'TRANSFER_IN':          ['Transfer In / Received', 'bg-success-subtle text-success border-success-subtle', 'bi-box-arrow-in-down'],
    'TRANSFER_OUT':         ['Transfer Out / Dispatched', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-truck'],
    'ADJUSTMENT':           ['Stock Adjustment', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-arrow-repeat']
};

function flEscapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function flFormatQty(num) {
    const val = parseFloat(num || 0);
    if (!Number.isFinite(val)) return '0';
    return Number.isInteger(val) ? val.toLocaleString() : parseFloat(val.toFixed(2)).toLocaleString();
}

function openFloatingStockLedger(variantId = 0) {
    const modalEl = document.getElementById('floatingStockLedgerModal');
    if (!modalEl) return;

    const varSel = document.getElementById('flLedgerVariant');
    if (varSel) {
        if (variantId > 0) {
            if (!Array.from(varSel.options).some(o => Number(o.value) === Number(variantId))) {
                const tmpOpt = document.createElement('option');
                tmpOpt.value = String(variantId);
                tmpOpt.textContent = 'Variant #' + variantId;
                varSel.appendChild(tmpOpt);
            }
            varSel.value = String(variantId);
        } else {
            varSel.value = '0';
        }
    }

    if (!floatingStockLedgerModalInstance && window.bootstrap && window.bootstrap.Modal) {
        floatingStockLedgerModalInstance = new bootstrap.Modal(modalEl);
    }
    if (floatingStockLedgerModalInstance) {
        floatingStockLedgerModalInstance.show();
    }
    loadFloatingStockLedger();
}

function closeFloatingStockLedger() {
    if (floatingStockLedgerModalInstance) {
        floatingStockLedgerModalInstance.hide();
    }
}

function resetFloatingStockLedgerFilters() {
    const flowEl = document.getElementById('flLedgerFlow');
    const varEl = document.getElementById('flLedgerVariant');
    const typeEl = document.getElementById('flLedgerType');
    const fromEl = document.getElementById('flLedgerFromDate');
    const toEl = document.getElementById('flLedgerToDate');
    const searchEl = document.getElementById('flLedgerSearch');
    if (flowEl) flowEl.value = '';
    if (varEl) varEl.value = '0';
    if (typeEl) typeEl.value = '';
    if (fromEl) fromEl.value = '';
    if (toEl) toEl.value = '';
    if (searchEl) searchEl.value = '';
    loadFloatingStockLedger();
}

function getFloatingStockLedgerFilterParams() {
    const overallEl = document.getElementById('flLedgerOverall');
    return new URLSearchParams({
        tx_flow: document.getElementById('flLedgerFlow')?.value || '',
        variant_id: document.getElementById('flLedgerVariant')?.value || '0',
        tx_type: document.getElementById('flLedgerType')?.value || '',
        from_date: document.getElementById('flLedgerFromDate')?.value || '',
        to_date: document.getElementById('flLedgerToDate')?.value || '',
        search: (document.getElementById('flLedgerSearch')?.value || '').trim(),
        overall: (overallEl && overallEl.checked) ? '1' : '0'
    });
}

function exportFloatingStockLedger(format = 'CSV') {
    const params = getFloatingStockLedgerFilterParams();
    params.set('format', format === 'PRINT' ? 'PRINT' : 'CSV');
    const url = `<?= url('allmodules/inventory/stock-ledger-export') ?>?${params.toString()}`;
    if (format === 'PRINT') {
        window.open(url, '_blank');
    } else {
        window.location.href = url;
    }
}

function loadFloatingStockLedger() {
    const tbody = document.getElementById('flLedgerTableBody');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div> Loading stock ledger...</td></tr>`;

    const params = getFloatingStockLedgerFilterParams();
    const scopeNote = document.getElementById('flLedgerScopeNote');
    if (scopeNote) {
        scopeNote.textContent = params.get('overall') === '1'
            ? 'Showing latest 500 overall movements across ALL concerns (exports include all rows)'
            : 'Showing latest 500 stock movements in active concern (exports include all rows)';
    }

    fetch(`<?= url('api/allmodules/inventory/stock-ledger') ?>?${params.toString()}`)
        .then(r => r.json())
        .then(res => {
            const payload = (res && res.data) ? res.data : {};
            const summary = payload.summary || {};
            const entries = Array.isArray(payload.entries) ? payload.entries : [];
            const variantOpts = Array.isArray(payload.variant_options) ? payload.variant_options : [];
            const typeOpts = Array.isArray(payload.type_options) ? payload.type_options : [];

            // Populate dropdowns preserving current selection
            const varSel = document.getElementById('flLedgerVariant');
            if (varSel && variantOpts.length > 0) {
                const curVar = varSel.value || '0';
                varSel.innerHTML = '<option value="0">All Variants</option>';
                variantOpts.forEach(vo => {
                    const opt = document.createElement('option');
                    opt.value = String(vo.variant_id);
                    opt.textContent = `${vo.variant_code} — ${vo.product_name} (${vo.size_name}/${vo.color_name})`;
                    varSel.appendChild(opt);
                });
                varSel.value = curVar;
            }

            const typeSel = document.getElementById('flLedgerType');
            if (typeSel && typeOpts.length > 0) {
                const curType = typeSel.value || '';
                typeSel.innerHTML = '<option value="">All Actions</option>';
                typeOpts.forEach(lt => {
                    const meta = FL_TX_LABEL_MAP[String(lt).toUpperCase()];
                    const opt = document.createElement('option');
                    opt.value = lt;
                    opt.textContent = meta ? meta[0] : String(lt).replace(/_/g, ' ');
                    typeSel.appendChild(opt);
                });
                typeSel.value = curType;
            }

            // Update KPI strip
            const added = parseFloat(summary.total_added || 0);
            const reduced = parseFloat(summary.total_reduced || 0);
            const net = parseFloat(summary.net_change || 0);
            document.getElementById('flLedgerAdded').textContent = '+' + flFormatQty(added) + ' pcs';
            document.getElementById('flLedgerReduced').textContent = '-' + flFormatQty(reduced) + ' pcs';
            const netEl = document.getElementById('flLedgerNet');
            netEl.textContent = (net > 0 ? '+' : '') + flFormatQty(net) + ' pcs';
            netEl.className = 'fs-5 fw-bold font-monospace ' + (net >= 0 ? 'text-primary' : 'text-danger');
            document.getElementById('flLedgerCount').textContent = parseInt(summary.entry_count || 0, 10).toLocaleString();

            if (!entries.length) {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-journal-x fs-2 d-block mb-2"></i> No stock ledger transactions match the selected filters.</td></tr>`;
                return;
            }

            tbody.innerHTML = entries.map(le => {
                const q = parseFloat(le.quantity || 0);
                const isAdd = q > 0;
                const absQ = Math.abs(q);
                const tKey = String(le.transaction_type || '').toUpperCase();
                const sState = String(le.stock_state || '').toUpperCase();
                let meta = FL_TX_LABEL_MAP[tKey] || [
                    tKey.replace(/_/g, ' '),
                    isAdd ? 'bg-success-subtle text-success border-success-subtle' : 'bg-danger-subtle text-danger border-danger-subtle',
                    isAdd ? 'bi-plus-circle' : 'bi-dash-circle'
                ];
                if (sState === 'IN_TRANSIT') {
                    meta = isAdd
                        ? ['In-Transit Added', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-truck']
                        : ['In-Transit Cleared', 'bg-secondary-subtle text-secondary border-secondary-subtle', 'bi-check2-circle'];
                }
                const refType = String(le.reference_type || '');
                const refId = parseInt(le.reference_id || 0, 10);
                let refUrl = '';
                if (refType === 'production_bills' && refId > 0) refUrl = `<?= url('allmodules/billing/view/') ?>${refId}`;
                else if (refType === 'production_batches' && refId > 0) refUrl = `<?= url('allmodules/inwards/view/') ?>${refId}`;
                else if (refType === 'production_outwards') refUrl = `<?= url('allmodules/outward') ?>`;
                else if (refType === 'STOCK_REQUEST' && refId > 0) refUrl = `<?= url('allmodules/stock-requests/view/') ?>${refId}`;

                const refLabel = (refType ? refType.replace(/_/g, ' ').replace(/\b\w/g, ch => ch.toUpperCase()) : '') + (refId > 0 ? ` #${refId}` : '');
                const dt = le.created_at ? new Date(String(le.created_at).replace(' ', 'T')) : null;
                const dateStr = dt && !isNaN(dt) ? dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : flEscapeHtml(le.created_at || '');
                const timeStr = dt && !isNaN(dt) ? dt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';

                return `
                    <tr>
                        <td class="ps-3 text-nowrap">
                            <div class="fw-semibold text-dark small">${dateStr}</div>
                            <small class="text-muted font-monospace">${timeStr}</small>
                        </td>
                        <td>
                            <div class="fw-bold text-dark small">${flEscapeHtml(le.product_name || 'Product')}</div>
                            <div class="d-flex align-items-center gap-1 flex-wrap mt-0.5">
                                <button type="button" class="badge bg-primary-subtle text-primary border font-monospace" onclick="openFloatingStockLedger(${parseInt(le.variant_id || 0, 10)})" title="Filter for ${flEscapeHtml(le.variant_code)}">${flEscapeHtml(le.variant_code)}</button>
                                <small class="text-muted">${flEscapeHtml(le.size_name || 'STD')} / ${flEscapeHtml(le.color_name || 'STD')}</small>
                            </div>
                        </td>
                        <td>
                            <span class="badge ${meta[1]} border px-2 py-1"><i class="bi ${meta[2]} me-1"></i>${flEscapeHtml(meta[0])}</span>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark">${flEscapeHtml(le.location_name || le.location_type || '')}</div>
                            <span class="badge bg-light text-secondary border" style="font-size: 10px;">${flEscapeHtml(le.location_type || '')} · ${flEscapeHtml(le.stock_state || '')}</span>
                        </td>
                        <td class="text-end font-monospace fw-bold text-success">${isAdd ? '+' + flFormatQty(absQ) : '—'}</td>
                        <td class="text-end font-monospace fw-bold text-danger">${!isAdd ? '-' + flFormatQty(absQ) : '—'}</td>
                        <td class="text-end font-monospace fw-bold text-dark">${flFormatQty(le.balance_after || 0)} pcs</td>
                        <td class="pe-3" style="min-width: 240px;">
                            ${refLabel ? `<div class="small">${refUrl ? `<a href="${refUrl}" class="fw-semibold text-primary text-decoration-none font-monospace">${flEscapeHtml(refLabel)}</a>` : `<span class="fw-semibold text-dark font-monospace">${flEscapeHtml(refLabel)}</span>`}</div>` : ''}
                            ${le.notes ? `<div class="small text-muted" style="white-space: normal; word-break: break-word;">${flEscapeHtml(le.notes)}</div>` : ''}
                            ${le.user_name ? `<div class="text-muted mt-0.5" style="font-size: 11px;"><i class="bi bi-person me-1"></i>${flEscapeHtml(le.user_name)}${le.user_emp_id ? ` [${flEscapeHtml(le.user_emp_id)}]` : ''}</div>` : ''}
                        </td>
                    </tr>
                `;
            }).join('');
        })
        .catch(() => {
            tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger small">Failed to load stock ledger entries. Please try again.</td></tr>`;
        });
}

document.addEventListener('DOMContentLoaded', function () {
    const flSearch = document.getElementById('flLedgerSearch');
    if (flSearch) {
        flSearch.addEventListener('input', () => {
            if (floatingLedgerSearchTimer) clearTimeout(floatingLedgerSearchTimer);
            floatingLedgerSearchTimer = setTimeout(() => loadFloatingStockLedger(), 250);
        });
        flSearch.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                loadFloatingStockLedger();
            }
        });
    }
});
</script>

<!-- Floating Product Monthly Stock-In & Bill Details Export + Preview Modal -->
<?php
$pmeCurMonth = (int)date('n');
$pmeCurYear  = (int)date('Y');
$pmeOptions  = $exportProductOptions ?? [];
?>
<div class="modal fade" id="productMonthlyExportModal" tabindex="-1" aria-labelledby="productMonthlyExportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: min(94vw, 1280px);">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="p-2 rounded-3 bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center">
                        <i class="bi bi-file-earmark-bar-graph-fill fs-5"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="productMonthlyExportModalLabel">Product Monthly Export — Stock In &amp; Bill Details</h5>
                        <div class="small text-muted" id="pmeScopeSubtitle">Select a product and month to preview exact PDF report or download CSV.</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="closeProductMonthlyExportModal()"></button>
            </div>

            <div class="modal-body p-0 d-flex flex-column" style="background: #f8fafc;">
                <!-- Controls / Filters Bar -->
                <div class="p-3 bg-white border-bottom">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark mb-1">Particular Product</label>
                            <select id="pmeProductSelect" class="d-none" onchange="onPmeProductChange(0)">
                                <?php if (empty($pmeOptions)): ?>
                                    <option value="">No products available</option>
                                <?php else: ?>
                                    <?php foreach ($pmeOptions as $po): ?>
                                        <option value="<?= (int)$po['product_id'] ?>">
                                            <?= e($po['product_name']) ?><?= !empty($po['product_code']) ? ' (' . e($po['product_code']) . ')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <div class="dropdown position-relative pme-searchable-dropdown" id="pmeProductDropdown">
                                <button type="button" id="pmeProductDropdownBtn" class="form-select form-select-sm fw-semibold text-start text-truncate" onclick="togglePmeDropdown('pmeProductDropdown', event)" aria-expanded="false">
                                    <?= empty($pmeOptions) ? 'No products available' : e($pmeOptions[0]['product_name'] . (!empty($pmeOptions[0]['product_code']) ? ' (' . $pmeOptions[0]['product_code'] . ')' : '')) ?>
                                </button>
                                <div class="dropdown-menu shadow-lg p-2 w-100 pme-dd-menu" style="position: absolute; top: 100%; left: 0; z-index: 2600; margin-top: 2px; min-width: 280px;">
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                        <input type="text" class="form-control border-start-0 pme-dd-search" id="pmeProductSearchInput" placeholder="Search product name, code, or variant ID..." autocomplete="off" oninput="filterPmeDropdownOptions('pmeProductDropdown', this.value)">
                                    </div>
                                    <div class="list-group list-group-flush pme-dd-options" id="pmeProductOptionsList" style="max-height: 240px; overflow-y: auto;">
                                        <?php if (empty($pmeOptions)): ?>
                                            <div class="text-center text-muted small py-2">No products available</div>
                                        <?php else: ?>
                                            <?php foreach ($pmeOptions as $pIdx => $po):
                                                $pLabel = $po['product_name'] . (!empty($po['product_code']) ? ' (' . $po['product_code'] . ')' : '');
                                                $varSearchParts = array_map(static fn($v) => ($v['variant_code'] ?? '') . ' ' . ($v['size_name'] ?? '') . ' ' . ($v['color_name'] ?? ''), $po['variants'] ?? []);
                                                $pSearch = strtolower($pLabel . ' ' . implode(' ', $varSearchParts));
                                            ?>
                                                <button type="button"
                                                        class="list-group-item list-group-item-action py-1.5 px-2 small pme-dd-opt <?= $pIdx === 0 ? 'active fw-semibold' : '' ?>"
                                                        data-value="<?= (int)$po['product_id'] ?>"
                                                        data-label="<?= e($pLabel) ?>"
                                                        data-search="<?= e($pSearch) ?>"
                                                        onclick='selectPmeProductOption(<?= (int)$po['product_id'] ?>, <?= json_encode($pLabel, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                    <div class="text-truncate"><?= e($po['product_name']) ?></div>
                                                    <?php if (!empty($po['product_code'])): ?>
                                                        <small class="opacity-75 font-monospace"><?= e($po['product_code']) ?></small>
                                                    <?php endif; ?>
                                                </button>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-dark mb-1">Variant (Size / Color)</label>
                            <select id="pmeVariantSelect" class="d-none">
                                <option value="0">All Variants of Product</option>
                            </select>
                            <div class="dropdown position-relative pme-searchable-dropdown" id="pmeVariantDropdown">
                                <button type="button" id="pmeVariantDropdownBtn" class="form-select form-select-sm text-start text-truncate" onclick="togglePmeDropdown('pmeVariantDropdown', event)" aria-expanded="false">
                                    All Variants of Product
                                </button>
                                <div class="dropdown-menu shadow-lg p-2 w-100 pme-dd-menu" style="position: absolute; top: 100%; left: 0; z-index: 2600; margin-top: 2px; min-width: 240px;">
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                        <input type="text" class="form-control border-start-0 pme-dd-search" id="pmeVariantSearchInput" placeholder="Search variant ID, size, or color..." autocomplete="off" oninput="filterPmeDropdownOptions('pmeVariantDropdown', this.value)">
                                    </div>
                                    <div class="list-group list-group-flush pme-dd-options" id="pmeVariantOptionsList" style="max-height: 220px; overflow-y: auto;"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-dark mb-1">Month</label>
                            <select id="pmeMonthSelect" class="form-select form-select-sm fw-semibold">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m ?>" <?= ($m === $pmeCurMonth) ? 'selected' : '' ?>>
                                        <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label small fw-bold text-dark mb-1">Year</label>
                            <select id="pmeYearSelect" class="form-select form-select-sm fw-semibold">
                                <?php for ($y = $pmeCurYear - 3; $y <= $pmeCurYear + 2; $y++): ?>
                                    <option value="<?= $y ?>" <?= ($y === $pmeCurYear) ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <button type="button" class="btn btn-primary btn-sm fw-semibold flex-grow-1" onclick="loadProductMonthlyPreview()" title="Preview exact Stock-In and Bill Details for selected product & month">
                                <i class="bi bi-eye-fill me-1"></i> Preview
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Live Exact PDF Preview Iframe Stage -->
                <div class="position-relative flex-grow-1" style="min-height: 62vh;">
                    <div id="pmePreviewLoading" class="position-absolute top-0 start-0 w-100 h-100 d-none flex-column align-items-center justify-content-center bg-white bg-opacity-75" style="z-index: 5;">
                        <div class="spinner-border text-primary mb-2" role="status"></div>
                        <div class="small fw-semibold text-dark">Loading monthly stock-in &amp; bill details preview...</div>
                    </div>
                    <iframe id="pmePreviewFrame" title="Product Monthly Export Preview" style="width: 100%; height: 64vh; min-height: 520px; border: 0; display: block; background: #f8fafc;"></iframe>
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-2.5 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">
                    <i class="bi bi-info-circle text-primary me-1"></i>Shows Stock-In quantities, ledger entries, and all POS/Direct bills for the selected product and month.
                </span>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="downloadProductMonthlyCsv()">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Export CSV
                    </button>
                    <a href="#" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold" id="pmeOpenTabLink">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Full Tab
                    </a>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="printProductMonthlyPreview()">
                        <i class="bi bi-printer-fill me-1"></i> Print / Save PDF
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary fw-semibold" data-bs-dismiss="modal" onclick="closeProductMonthlyExportModal()">
                        <i class="bi bi-x-circle me-1"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const PME_PRODUCT_CATALOG = <?= json_encode(array_values($pmeOptions), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
let pmeModalInstance = null;

function getPmeModal() {
    const el = document.getElementById('productMonthlyExportModal');
    if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
    if (!pmeModalInstance) {
        pmeModalInstance = bootstrap.Modal.getOrCreateInstance(el);
        el.addEventListener('hidden.bs.modal', () => {
            const frame = document.getElementById('pmePreviewFrame');
            if (frame) frame.removeAttribute('src');
        });
    }
    return pmeModalInstance;
}

function pmeEscapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
}

function findProductByVariantId(variantId) {
    const vNum = parseInt(variantId || 0, 10);
    if (!vNum) return null;
    for (const p of PME_PRODUCT_CATALOG) {
        if ((p.variants || []).some(v => parseInt(v.variant_id || 0, 10) === vNum)) {
            return p;
        }
    }
    return null;
}

function closeAllPmeDropdowns(exceptId = '') {
    document.querySelectorAll('.pme-searchable-dropdown').forEach(dd => {
        if (exceptId && dd.id === exceptId) return;
        const menu = dd.querySelector('.pme-dd-menu');
        const btn = dd.querySelector('button[aria-expanded]');
        if (menu) menu.classList.remove('show');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    });
}

function togglePmeDropdown(dropdownId, evt) {
    if (evt) evt.stopPropagation();
    const dd = document.getElementById(dropdownId);
    if (!dd) return;
    const menu = dd.querySelector('.pme-dd-menu');
    const btn = dd.querySelector('button[aria-expanded]');
    const willOpen = menu ? !menu.classList.contains('show') : false;
    closeAllPmeDropdowns(willOpen ? dropdownId : '');
    if (menu) menu.classList.toggle('show', willOpen);
    if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    if (willOpen) {
        const searchInput = dd.querySelector('.pme-dd-search');
        if (searchInput) {
            searchInput.value = '';
            filterPmeDropdownOptions(dropdownId, '');
            setTimeout(() => searchInput.focus(), 20);
        }
    }
}

function filterPmeDropdownOptions(dropdownId, query) {
    const dd = document.getElementById(dropdownId);
    if (!dd) return;
    const q = String(query || '').trim().toLowerCase();
    dd.querySelectorAll('.pme-dd-opt').forEach(opt => {
        const hay = (opt.getAttribute('data-search') || opt.textContent || '').toLowerCase();
        opt.classList.toggle('d-none', q !== '' && !hay.includes(q));
    });
}

function syncPmeProductDropdownUI(productId) {
    const prodSel = document.getElementById('pmeProductSelect');
    const ddBtn = document.getElementById('pmeProductDropdownBtn');
    const list = document.getElementById('pmeProductOptionsList');
    if (!prodSel) return;
    const targetVal = String(productId || prodSel.value || '');
    let chosenLabel = prodSel.options[prodSel.selectedIndex]?.text?.trim() || 'No products available';
    if (list) {
        list.querySelectorAll('.pme-dd-opt').forEach(opt => {
            const match = opt.getAttribute('data-value') === targetVal;
            opt.classList.toggle('active', match);
            opt.classList.toggle('fw-semibold', match);
            if (match && opt.getAttribute('data-label')) {
                chosenLabel = opt.getAttribute('data-label');
            }
        });
    }
    if (ddBtn) ddBtn.textContent = chosenLabel;
}

function selectPmeProductOption(productId, label) {
    const prodSel = document.getElementById('pmeProductSelect');
    if (prodSel) {
        prodSel.value = String(productId);
    }
    syncPmeProductDropdownUI(productId);
    closeAllPmeDropdowns();
    onPmeProductChange(0);
    loadProductMonthlyPreview();
}

function selectPmeVariantOption(variantId, label) {
    const varSel = document.getElementById('pmeVariantSelect');
    const ddBtn = document.getElementById('pmeVariantDropdownBtn');
    const list = document.getElementById('pmeVariantOptionsList');
    const valStr = String(variantId || 0);
    if (varSel) varSel.value = valStr;
    if (ddBtn) ddBtn.textContent = label || 'All Variants of Product';
    if (list) {
        list.querySelectorAll('.pme-dd-opt').forEach(opt => {
            const match = opt.getAttribute('data-value') === valStr;
            opt.classList.toggle('active', match);
            opt.classList.toggle('fw-semibold', match);
        });
    }
    closeAllPmeDropdowns();
    loadProductMonthlyPreview();
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('.pme-searchable-dropdown')) {
        closeAllPmeDropdowns();
    }
});

function onPmeProductChange(selectedVariantId = 0) {
    const prodSel = document.getElementById('pmeProductSelect');
    const varSel = document.getElementById('pmeVariantSelect');
    const varList = document.getElementById('pmeVariantOptionsList');
    const varBtn = document.getElementById('pmeVariantDropdownBtn');
    if (!prodSel || !varSel) return;

    const pid = parseInt(prodSel.value || 0, 10);
    syncPmeProductDropdownUI(pid);
    const prodObj = PME_PRODUCT_CATALOG.find(p => parseInt(p.product_id || 0, 10) === pid);
    const variants = prodObj ? (prodObj.variants || []) : [];

    const allLabel = `All Variants of Product (${variants.length})`;
    let html = `<option value="0">${allLabel}</option>`;
    let activeVarLabel = allLabel;
    const targetVid = parseInt(selectedVariantId || 0, 10);

    variants.forEach(v => {
        const vid = parseInt(v.variant_id || 0, 10);
        const vText = `${v.variant_code} · ${v.size_name} / ${v.color_name}`;
        const sel = vid > 0 && vid === targetVid ? 'selected' : '';
        if (sel) activeVarLabel = vText;
        html += `<option value="${vid}" ${sel}>${pmeEscapeHtml(vText)}</option>`;
    });
    varSel.innerHTML = html;

    if (varList) {
        varList.innerHTML = '';
        const makeOptBtn = (val, text, isActive) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `list-group-item list-group-item-action py-1.5 px-2 small pme-dd-opt ${isActive ? 'active fw-semibold' : ''}`;
            btn.setAttribute('data-value', String(val));
            btn.setAttribute('data-search', text.toLowerCase());
            btn.textContent = text;
            btn.addEventListener('click', () => selectPmeVariantOption(val, text));
            return btn;
        };
        varList.appendChild(makeOptBtn(0, allLabel, targetVid === 0));
        variants.forEach(v => {
            const vid = parseInt(v.variant_id || 0, 10);
            const vText = `${v.variant_code} · ${v.size_name} / ${v.color_name}`;
            varList.appendChild(makeOptBtn(vid, vText, vid > 0 && vid === targetVid));
        });
    }
    if (varBtn) {
        varBtn.textContent = activeVarLabel;
    }
}

function openProductMonthlyExportModal(productId = 0, variantId = 0) {
    const prodSel = document.getElementById('pmeProductSelect');
    let targetProdId = parseInt(productId || 0, 10);
    const targetVarId = parseInt(variantId || 0, 10);

    if (!targetProdId && targetVarId > 0) {
        const matched = findProductByVariantId(targetVarId);
        if (matched) targetProdId = parseInt(matched.product_id || 0, 10);
    }

    if (prodSel && targetProdId > 0) {
        const hasOption = Array.from(prodSel.options).some(opt => parseInt(opt.value || 0, 10) === targetProdId);
        if (hasOption) {
            prodSel.value = String(targetProdId);
        }
    }

    onPmeProductChange(0);

    const modal = getPmeModal();
    if (modal) modal.show();
    loadProductMonthlyPreview();
}

function closeProductMonthlyExportModal() {
    const modal = getPmeModal();
    if (modal) modal.hide();
    const frame = document.getElementById('pmePreviewFrame');
    if (frame) {
        frame.removeAttribute('src');
        frame.removeAttribute('srcdoc');
    }
}

function buildPmeQueryParams(format, isPreview) {
    const params = new URLSearchParams();
    params.set('product_id', document.getElementById('pmeProductSelect')?.value || '0');
    params.set('variant_id', document.getElementById('pmeVariantSelect')?.value || '0');
    params.set('month', document.getElementById('pmeMonthSelect')?.value || '<?= $pmeCurMonth ?>');
    params.set('year', document.getElementById('pmeYearSelect')?.value || '<?= $pmeCurYear ?>');
    params.set('format', format);
    if (isPreview) params.set('preview', '1');
    return params;
}

function loadProductMonthlyPreview() {
    const prodSel = document.getElementById('pmeProductSelect');
    const varSel  = document.getElementById('pmeVariantSelect');
    const monthEl = document.getElementById('pmeMonthSelect');
    const yearEl  = document.getElementById('pmeYearSelect');
    const frame   = document.getElementById('pmePreviewFrame');
    const loading = document.getElementById('pmePreviewLoading');
    const sub     = document.getElementById('pmeScopeSubtitle');
    const tabLink = document.getElementById('pmeOpenTabLink');

    const pid = parseInt(prodSel?.value || 0, 10);
    const vid = parseInt(varSel?.value || 0, 10);
    if (!pid && !vid) {
        if (sub) sub.textContent = 'No product selected.';
        if (loading) {
            loading.classList.add('d-none');
            loading.classList.remove('d-flex');
        }
        if (frame) {
            frame.removeAttribute('src');
            frame.srcdoc = '<!doctype html><html><body style="font-family:Segoe UI,Arial,sans-serif;display:flex;align-items:center;justify-content:center;min-height:420px;margin:0;background:#f8fafc;color:#64748b;"><div style="text-align:center;padding:24px;"><div style="font-size:15px;font-weight:700;color:#334155;margin-bottom:6px;">No Product Selected</div><div style="font-size:13px;">Select a product above and click Preview to inspect monthly stock-in &amp; bill details.</div></div></body></html>';
        }
        return;
    }
    if (frame && frame.hasAttribute('srcdoc')) {
        frame.removeAttribute('srcdoc');
    }

    const prodName  = prodSel?.options[prodSel.selectedIndex]?.text?.trim() || 'Product';
    const monthName = monthEl?.options[monthEl.selectedIndex]?.text?.trim() || '';
    const yearVal   = yearEl?.value || '';
    if (sub) {
        sub.textContent = `${prodName} · ${monthName} ${yearVal}`;
    }

    const baseExportUrl = `<?= url('allmodules/inventory/product-monthly-export') ?>`;
    const fullParams = buildPmeQueryParams('PRINT', false);
    if (tabLink) {
        tabLink.href = `${baseExportUrl}?${fullParams.toString()}`;
    }

    const previewParams = buildPmeQueryParams('PRINT', true);
    previewParams.set('_ts', String(Date.now()));
    if (loading) {
        loading.classList.remove('d-none');
        loading.classList.add('d-flex');
    }
    if (frame) {
        frame.onload = () => {
            if (loading) {
                loading.classList.add('d-none');
                loading.classList.remove('d-flex');
            }
        };
        frame.src = `${baseExportUrl}?${previewParams.toString()}`;
    }
}

function printProductMonthlyPreview() {
    const frame = document.getElementById('pmePreviewFrame');
    if (frame && frame.contentWindow) {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }
}

function downloadProductMonthlyCsv() {
    const pid = parseInt(document.getElementById('pmeProductSelect')?.value || 0, 10);
    const vid = parseInt(document.getElementById('pmeVariantSelect')?.value || 0, 10);
    if (!pid && !vid) {
        alert('Please select a product to export.');
        return;
    }
    const baseExportUrl = `<?= url('allmodules/inventory/product-monthly-export') ?>`;
    const csvParams = buildPmeQueryParams('CSV', false);
    window.location.href = `${baseExportUrl}?${csvParams.toString()}`;
}
</script>
