<?php
// Asset Register Index View
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-tools text-primary me-2"></i>Fixed Assets &amp; Plant Machinery</h4>
        </div>
        <div class="d-flex gap-2">
            <?php if (hasPermission('asset_register', 'view') || hasPermission('assets', 'view') || isSuperAdmin()): ?>
            <a href="<?= url('assets/transfers') ?>" class="btn btn-outline-primary fw-semibold">
                <i class="bi bi-arrow-left-right me-1"></i> Assets Transfer
            </a>
            <?php endif; ?>
            <?php if (hasPermission('asset_register', 'create') || hasPermission('assets', 'create') || isSuperAdmin()): ?>
            <a href="<?= url('assets/create') ?>" class="btn btn-primary fw-semibold">
                <i class="bi bi-plus-circle me-1"></i> Register New Asset
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Total Assets</div>
                        <div class="fw-bold text-primary fs-3 mt-1"><?= number_format($metrics['total']) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-cpu text-primary me-1"></i>Registered equipment</div>
                    </div>
                    <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                        <i class="bi bi-cpu fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Active In-Use</div>
                        <div class="fw-bold text-success fs-3 mt-1"><?= number_format($metrics['in_use']) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-check-circle text-success me-1"></i>Operational machinery</div>
                    </div>
                    <div class="bg-success-subtle text-success revenue-kpi-icon">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Under Maintenance</div>
                        <div class="fw-bold text-warning-emphasis fs-3 mt-1"><?= number_format($metrics['in_maintenance']) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-wrench text-warning me-1"></i>Servicing &amp; repair</div>
                    </div>
                    <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                        <i class="bi bi-wrench fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Total Book Value</div>
                        <div class="fw-bold text-info-emphasis fs-3 mt-1"><?= formatCurrency((float)($metrics['total_book_val'])) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-currency-rupee text-info me-1"></i>Asset valuation</div>
                    </div>
                    <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon">
                        <i class="bi bi-currency-rupee fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= url('assets') ?>" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search Code, Name, Brand, Serial #, QR..." value="<?= e($filters['search']) ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="category_id" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $filters['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="IN_USE" <?= $filters['status'] === 'IN_USE' ? 'selected' : '' ?>>In Use / Operational</option>
                        <option value="IDLE" <?= $filters['status'] === 'IDLE' ? 'selected' : '' ?>>Idle / Standby</option>
                        <option value="IN_MAINTENANCE" <?= $filters['status'] === 'IN_MAINTENANCE' ? 'selected' : '' ?>>Under Maintenance</option>
                        <option value="DAMAGED" <?= $filters['status'] === 'DAMAGED' ? 'selected' : '' ?>>Damaged</option>
                        <option value="OUTWARDED" <?= $filters['status'] === 'OUTWARDED' ? 'selected' : '' ?>>Outwarded / In Transit</option>
                        <option value="DISPOSED" <?= $filters['status'] === 'DISPOSED' ? 'selected' : '' ?>>Disposed / Scrapped</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="condition_state" class="form-select">
                        <option value="">All Conditions</option>
                        <option value="EXCELLENT" <?= $filters['condition_state'] === 'EXCELLENT' ? 'selected' : '' ?>>Excellent</option>
                        <option value="GOOD" <?= $filters['condition_state'] === 'GOOD' ? 'selected' : '' ?>>Good</option>
                        <option value="FAIR" <?= $filters['condition_state'] === 'FAIR' ? 'selected' : '' ?>>Fair</option>
                        <option value="POOR" <?= $filters['condition_state'] === 'POOR' ? 'selected' : '' ?>>Poor</option>
                        <option value="CRITICAL" <?= $filters['condition_state'] === 'CRITICAL' ? 'selected' : '' ?>>Critical</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-semibold flex-grow-1 shadow-xs">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="<?= url('assets') ?>" class="btn btn-outline-secondary shadow-xs" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Assets Data Table -->
    <div class="d-flex justify-content-between align-items-center mb-2" id="assetQrBulkBar">
        <label class="small text-muted d-flex align-items-center gap-2 mb-0"><input type="checkbox" class="form-check-input m-0" id="selectAllAssetQr"> Select all assets</label>
        <button type="button" class="btn btn-sm btn-primary" id="printSelectedAssetQrs" disabled>
            <i class="bi bi-qr-code me-1"></i>Print selected QR stickers (<span id="selectedAssetQrCount">0</span>)
        </button>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-3" style="width:36px"><span class="visually-hidden">Select</span></th>
                            <th class="ps-3">Asset Code</th>
                            <th>Asset Name &amp; Category</th>
                            <th>Brand &amp; Model</th>
                            <th>Serial #</th>
                            <th>Location / Area</th>
                            <th>Status</th>
                            <th>Condition</th>
                            <th>Book Value</th>
                            <th>Concern</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="assetsTableBody">
                        <?php if (empty($assets)): ?>
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-tools fs-1 d-block mb-2 text-secondary"></i>
                                No equipment or fixed assets registered yet.
                                <?php if (hasPermission('asset_register', 'create') || hasPermission('assets', 'create') || isSuperAdmin()): ?>
                                <div class="mt-2">
                                    <a href="<?= url('assets/create') ?>" class="btn btn-sm btn-primary">Register First Asset</a>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($assets as $ast): ?>
                        <tr class="asset-row">
                            <td class="ps-3"><input class="form-check-input asset-qr-select" type="checkbox" value="<?= (int)$ast['id'] ?>" aria-label="Select <?= e($ast['asset_code']) ?> QR sticker"></td>
                            <td class="ps-3 fw-bold text-primary font-monospace">
                                <a href="<?= url('assets/view/' . $ast['id']) ?>" class="text-decoration-none">
                                    <?= e($ast['asset_code']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($ast['name']) ?></div>
                                <small class="text-muted"><i class="bi <?= e($ast['category_icon'] ?: 'bi-box-seam') ?> me-1"></i><?= e($ast['category_name']) ?></small>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= e($ast['brand'] ?: '—') ?></div>
                                <small class="text-muted"><?= e($ast['model_number'] ?: '') ?></small>
                            </td>
                            <td>
                                <span class="font-monospace small"><?= e($ast['serial_number'] ?: '—') ?></span>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= e($ast['location_type']) ?></div>
                                <small class="text-muted"><?= e($ast['floor_area'] ?: 'Floor #1') ?></small>
                            </td>
                            <td>
                                <?php
                                $statusBadge = match ($ast['status']) {
                                    'IN_USE'         => 'bg-success text-white',
                                    'IN_MAINTENANCE' => 'bg-warning text-dark',
                                    'IDLE'           => 'bg-secondary text-white',
                                    'DAMAGED'        => 'bg-danger text-white',
                                    'OUTWARDED'      => 'bg-info text-dark',
                                    default          => 'bg-dark text-white',
                                };
                                ?>
                                <span class="badge <?= $statusBadge ?>"><?= e($ast['status']) ?></span>
                            </td>
                            <td>
                                <?php
                                $condBadge = match ($ast['condition_state']) {
                                    'EXCELLENT' => 'text-success',
                                    'GOOD'      => 'text-primary',
                                    'FAIR'      => 'text-warning',
                                    default     => 'text-danger',
                                };
                                ?>
                                <span class="small fw-bold <?= $condBadge ?>"><?= e($ast['condition_state']) ?></span>
                            </td>
                            <td class="fw-semibold"><?= formatCurrency((float)($ast['current_book_value'])) ?></td>
                            <td><?= renderConcernBadge($ast) ?></td>
                            <td class="text-end pe-3 text-nowrap">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <a href="<?= url('assets/view/' . $ast['id']) ?>" class="btn btn-sm btn-outline-info" title="View Passport">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (hasPermission('asset_register', 'edit') || hasPermission('assets', 'edit')): ?>
                                    <a href="<?= url('assets/edit/' . $ast['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="<?= url('assets/print/' . $ast['id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Print QR Sticker">
                                        <i class="bi bi-qr-code"></i>
                                    </a>
                                    <?php if (hasPermission('asset_register', 'delete') || hasPermission('assets', 'delete') || isSuperAdmin()): ?>
                                    <form method="POST" action="<?= url('assets/delete/' . $ast['id']) ?>" class="d-inline js-asset-delete-form" data-asset-name="<?= e($ast['name']) ?>" data-asset-code="<?= e($ast['asset_code']) ?>">
                                        <?= CSRF::field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Asset">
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

<?php
$paginationPrefix = 'assets';
$paginationItemName = 'assets';
$paginationTotal = count($assets ?? []);
$paginationDefaultSize = 10;
include BASE_PATH . '/views/partials/pagination_bar.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const allAssetChecks = () => Array.from(document.querySelectorAll('.asset-qr-select'));
    const updateAssetQrSelection = () => {
        const selected = allAssetChecks().filter((input) => input.checked);
        const count = document.getElementById('selectedAssetQrCount');
        const printButton = document.getElementById('printSelectedAssetQrs');
        const selectAll = document.getElementById('selectAllAssetQr');
        if (count) count.textContent = String(selected.length);
        if (printButton) printButton.disabled = selected.length === 0;
        if (selectAll) {
            selectAll.checked = selected.length > 0 && selected.length === allAssetChecks().length;
            selectAll.indeterminate = selected.length > 0 && selected.length < allAssetChecks().length;
        }
    };
    document.getElementById('selectAllAssetQr')?.addEventListener('change', function() {
        allAssetChecks().forEach((input) => { input.checked = this.checked; });
        updateAssetQrSelection();
    });
    document.getElementById('assetsTableBody')?.addEventListener('change', function(event) {
        if (event.target.matches('.asset-qr-select')) updateAssetQrSelection();
    });
    document.getElementById('printSelectedAssetQrs')?.addEventListener('click', function() {
        const ids = allAssetChecks().filter((input) => input.checked).map((input) => input.value);
        if (!ids.length) return;
        window.open('<?= url('assets/print-batch') ?>?ids=' + encodeURIComponent(ids.join(',')), '_blank', 'noopener');
    });
    updateAssetQrSelection();
    if (typeof window.initClientPagination === 'function') {
        window.initClientPagination({
            container: '#assetsTableBody',
            itemSelector: '.asset-row',
            footer: '#assetsPaginationFooter',
            infoEl: '#assetsPageInfo',
            paginationList: '#assetsPaginationList',
            pageSizeSelect: '#assetsPageSizeSelect',
            pageSize: 10,
            itemName: 'assets'
        });
    }

    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form.classList || !form.classList.contains('js-asset-delete-form')) return;
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        e.stopImmediatePropagation();
        const code = form.dataset.assetCode || '';
        const name = form.dataset.assetName || 'this asset';
        const msg = `Delete asset ${code ? code + ' (' + name + ')' : name}? This will permanently remove it from the register.`;
        if (typeof window.showModernConfirm === 'function') {
            window.showModernConfirm({
                title: 'Confirm Deletion',
                message: msg,
                isDelete: true,
                btnText: 'Yes, Delete',
                onConfirm: function() {
                    form.dataset.confirmed = '1';
                    if (typeof form.requestSubmit === 'function') form.requestSubmit();
                    else form.submit();
                }
            });
        } else {
            form.dataset.confirmed = '1';
            form.submit();
        }
    }, true);
});
</script>
