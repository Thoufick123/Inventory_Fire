<?php
$items = $items ?? [];
$summary = $summary ?? [];
$thresholdDays = (int)($thresholdDays ?? 30);
$configuredDays = (int)($configuredDays ?? 30);
$todayDate = $todayDate ?? date('Y-m-d');
$statusFilter = $statusFilter ?? 'all';
$sourceFilter = $sourceFilter ?? 'ALL';
$search = $search ?? '';
$canViewReminder = $canViewReminder ?? (isAdmin() || hasPermission('reminders', 'view'));
$canEditDays = !empty($canEditDays);
$canEditReminder = $canEditReminder ?? (isAdmin() || hasPermission('reminders', 'edit'));
$canDeleteReminder = $canDeleteReminder ?? (isAdmin() || hasPermission('reminders', 'delete'));
$isGlobalAdmin = function_exists('currentConcernId') && currentConcernId() === null && isSuperAdmin();
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <h2 class="mb-1 d-flex align-items-center gap-2">
            <span class="p-2 bg-danger bg-opacity-10 text-danger rounded-3 d-inline-flex align-items-center justify-content-center">
                <i class="bi bi-bell-fill fs-4"></i>
            </span>
            <span>Product Expiry Reminders</span>
        </h2>
        <div class="text-muted small">
            Dynamically tracks QR-generated products with expiry dates and shows remaining days from today
            (<strong class="text-dark"><?= date('d M Y', strtotime($todayDate)) ?></strong>).
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
            <i class="bi bi-calendar-check text-primary me-1"></i>Today: <?= date('d M Y', strtotime($todayDate)) ?>
        </span>
        <?php if (hasPermission('production_purchase_mapping', 'view')): ?>
        <a href="<?= url('allmodules/purchases/mapping') ?>" class="btn btn-outline-primary btn-sm fw-semibold">
            <i class="bi bi-qr-code-scan me-1"></i>QR Generations
        </a>
        <?php endif; ?>
        <?php if (hasPermission('purchased_stock', 'view')): ?>
        <a href="<?= url('allmodules/purchased-stock') ?>" class="btn btn-outline-secondary btn-sm fw-semibold">
            <i class="bi bi-boxes me-1"></i>Purchased Stock
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Admin Dynamic Reminder Threshold Config -->
<div class="card border-0 shadow-sm mb-4 rounded-3">
    <div class="card-body py-3 px-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-sliders text-primary"></i>
                    <span>Dynamic Expiry Reminder Window</span>
                    <span class="badge bg-primary-subtle text-primary border" id="activeWindowBadge">
                        Alerting within <?= $thresholdDays ?> day<?= $thresholdDays === 1 ? '' : 's' ?>
                    </span>
                </div>
                <div class="small text-muted mt-0.5">
                    Products expiring within this number of days (or already expired) are highlighted dynamically across the Reminders module, Navbar &amp; Admin Dashboard.
                </div>
            </div>
            <form method="POST" action="<?= url('allmodules/reminders/settings') ?>" id="reminderThresholdForm" class="d-flex align-items-center gap-2 flex-wrap">
                <?= CSRF::field() ?>
                <div class="btn-group btn-group-sm" role="group" aria-label="Quick days presets">
                    <?php foreach ([7, 15, 30, 60, 90] as $preset): ?>
                        <button type="button"
                                class="btn <?= $thresholdDays === $preset ? 'btn-primary' : 'btn-outline-primary' ?> js-preset-days"
                                data-days="<?= $preset ?>">
                            <?= $preset ?>d
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="input-group input-group-sm" style="width: 175px;">
                    <span class="input-group-text bg-light fw-semibold">Days</span>
                    <input type="number"
                           name="expiry_reminder_days"
                           id="reminderThresholdInput"
                           class="form-control fw-bold text-center"
                           min="1"
                           max="365"
                           value="<?= $thresholdDays ?>"
                           <?= $canEditDays ? '' : 'readonly' ?>>
                    <?php if ($canEditDays): ?>
                        <button type="submit" class="btn btn-primary fw-semibold" title="Save dynamic alert window">
                            <i class="bi bi-check2"></i> Save
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <a href="<?= url('allmodules/reminders?status=all&days=' . $thresholdDays . ($selectedCid !== 'all' ? '&concern_id=' . urlencode($selectedCid) : '')) ?>" class="text-decoration-none">
            <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100 <?= $statusFilter === 'all' ? 'bg-primary bg-opacity-10' : '' ?>">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Tracked Products</div>
                        <div class="fs-3 fw-bold text-primary mt-1" id="kpiTotalTracked"><?= number_format((int)($summary['total_tracked'] ?? 0)) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-box-seam text-primary me-1"></i><?= number_format((float)($summary['total_available_qty'] ?? 0), 0) ?> total qty</div>
                    </div>
                    <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                        <i class="bi bi-calendar2-week fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="<?= url('allmodules/reminders?status=expired&days=' . $thresholdDays . ($selectedCid !== 'all' ? '&concern_id=' . urlencode($selectedCid) : '')) ?>" class="text-decoration-none">
            <div class="card revenue-kpi-card border-0 border-start border-danger border-4 p-3 shadow-sm h-100 <?= $statusFilter === 'expired' ? 'bg-danger bg-opacity-10' : '' ?>">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Already Expired</div>
                        <div class="fs-3 fw-bold text-danger mt-1" id="kpiExpiredCount"><?= number_format((int)($summary['expired_count'] ?? 0)) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-exclamation-octagon text-danger me-1"></i>Immediate action needed</div>
                    </div>
                    <div class="bg-danger-subtle text-danger revenue-kpi-icon">
                        <i class="bi bi-x-octagon-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="<?= url('allmodules/reminders?status=expiring_soon&days=' . $thresholdDays . ($selectedCid !== 'all' ? '&concern_id=' . urlencode($selectedCid) : '')) ?>" class="text-decoration-none">
            <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100 <?= $statusFilter === 'expiring_soon' ? 'bg-warning bg-opacity-10' : '' ?>">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Expiring (&le; <?= $thresholdDays ?>d)</div>
                        <div class="fs-3 fw-bold text-warning-emphasis mt-1" id="kpiExpiringSoonCount"><?= number_format((int)($summary['expiring_soon_count'] ?? 0)) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-hourglass-split text-warning me-1"></i>Due within <?= $thresholdDays ?> days</div>
                    </div>
                    <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                        <i class="bi bi-alarm-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="<?= url('allmodules/reminders?status=upcoming&days=' . $thresholdDays . ($selectedCid !== 'all' ? '&concern_id=' . urlencode($selectedCid) : '')) ?>" class="text-decoration-none">
            <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100 <?= $statusFilter === 'upcoming' ? 'bg-success bg-opacity-10' : '' ?>">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="me-2" style="min-width: 0;">
                        <div class="text-uppercase fw-semibold text-muted small">Safe (&gt; <?= $thresholdDays ?>d)</div>
                        <div class="fs-3 fw-bold text-success mt-1" id="kpiUpcomingCount"><?= number_format((int)($summary['upcoming_count'] ?? 0)) ?></div>
                        <div class="small text-muted mt-2 text-truncate"><i class="bi bi-shield-check text-success me-1"></i>Longer shelf life</div>
                    </div>
                    <div class="bg-success-subtle text-success revenue-kpi-icon">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filters Bar -->
<div class="card border shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= url('allmodules/reminders') ?>" class="row g-2 align-items-end" id="reminderFilterForm">
            <input type="hidden" name="days" value="<?= $thresholdDays ?>">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Search Product / Batch / Brand / Supplier</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" id="reminderLiveSearch" class="form-control" value="<?= e($search) ?>" placeholder="Type product, batch code, variant ID, supplier..." autocomplete="off">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Expiry Status</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="alert" <?= $statusFilter === 'alert' ? 'selected' : '' ?>>All Alerts (Expired + Soon)</option>
                    <option value="expired" <?= $statusFilter === 'expired' ? 'selected' : '' ?>>Expired Only</option>
                    <option value="expiring_soon" <?= $statusFilter === 'expiring_soon' ? 'selected' : '' ?>>Expiring Soon (&le; <?= $thresholdDays ?>d)</option>
                    <option value="upcoming" <?= $statusFilter === 'upcoming' ? 'selected' : '' ?>>Safe (&gt; <?= $thresholdDays ?>d)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">QR Source</label>
                <select name="source" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="ALL" <?= $sourceFilter === 'ALL' ? 'selected' : '' ?>>All Sources</option>
                    <option value="THIRD_PARTY" <?= $sourceFilter === 'THIRD_PARTY' ? 'selected' : '' ?>>Third-Party Products</option>
                    <option value="PRODUCTION_PRODUCT" <?= $sourceFilter === 'PRODUCTION_PRODUCT' ? 'selected' : '' ?>>Production / Stitching</option>
                    <option value="FABRIC_ROLL" <?= $sourceFilter === 'FABRIC_ROLL' ? 'selected' : '' ?>>Fabric Rolls</option>
                    <option value="RAW_MATERIAL" <?= $sourceFilter === 'RAW_MATERIAL' ? 'selected' : '' ?>>Raw Materials</option>
                </select>
            </div>
            <?php if ($isGlobalAdmin && !empty($concerns)): ?>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Concern</label>
                <select name="concern_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" <?= $selectedCid === 'all' ? 'selected' : '' ?>>All Concerns</option>
                    <?php foreach ($concerns as $con): ?>
                        <option value="<?= (int)$con['id'] ?>" <?= (string)$selectedCid === (string)$con['id'] ? 'selected' : '' ?>>
                            <?= e($con['code'] ?: $con['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm fw-semibold flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Apply
                </button>
                <a href="<?= url('allmodules/reminders') ?>" class="btn btn-outline-secondary btn-sm" title="Reset filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Reminders Table -->
<div class="card border shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-danger"></i>Expiry Countdown List</h5>
            <span class="badge bg-secondary" id="remindersCountBadge"><?= count($items) ?> items</span>
        </div>
        <div class="small text-muted">
            Sorted by soonest expiry date first
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th class="text-center" style="width: 50px;">#</th>
                    <th>QR Batch / Source</th>
                    <th>Product &amp; Brand</th>
                    <th>Variant (Size / Color)</th>
                    <th>Supplier / Invoice</th>
                    <th class="text-end">Available / Gen Qty</th>
                    <th>Purchased Date</th>
                    <th>Expiry Date</th>
                    <th class="text-center">Remaining Days</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody id="remindersTableBody">
                <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="11" class="text-center text-muted py-5">
                            <i class="bi bi-calendar-check fs-1 d-block mb-2 text-success opacity-50"></i>
                            <div class="fw-semibold text-dark">No products with expiry dates matched your filter.</div>
                            <div class="small mt-1">Fill in an Expiry Date during QR Generation to track product expiry reminders here.</div>
                        </td>
                    </tr>
                <?php else: foreach ($items as $idx => $it): ?>
                    <?php
                        $remDays = (int)$it['remaining_days'];
                        $searchStr = strtolower(implode(' ', [
                            $it['batch_code'] ?? '',
                            $it['product_name'] ?? '',
                            $it['brand_name'] ?? '',
                            $it['variant_code'] ?? '',
                            $it['size_name'] ?? '',
                            $it['color_name'] ?? '',
                            $it['supplier_name'] ?? '',
                            $it['invoice_number'] ?? '',
                            $it['concern_code'] ?? '',
                        ]));
                        $catTrail = implode(' / ', array_filter([
                            $it['category_name'] ?? '',
                            $it['subcategory_name'] ?? '',
                            $it['sub_subcategory_name'] ?? '',
                        ]));
                        $statusLabel = match ($it['expiry_status']) {
                            'EXPIRED'        => 'Expired',
                            'EXPIRING_TODAY' => 'Expires Today',
                            'EXPIRING_SOON'  => 'Expiring Soon',
                            default          => 'Safe / Active',
                        };
                        $viewHref = url('allmodules/purchased-stock/view/' . (int)$it['generation_id']);
                        $editHref = url('allmodules/purchased-stock/edit/' . (int)$it['generation_id']);
                    ?>
                    <tr class="reminder-row <?= e($it['row_class']) ?>" data-search="<?= e($searchStr) ?>">
                        <td class="text-center text-muted font-monospace"><?= $idx + 1 ?></td>
                        <td>
                            <div class="fw-bold font-monospace text-dark"><?= e($it['batch_code']) ?></div>
                            <span class="badge bg-light text-secondary border" style="font-size: 10px;"><?= e($it['qr_source'] ?: 'THIRD_PARTY') ?></span>
                            <?php if (!empty($it['concern_code'])): ?>
                                <span class="badge bg-primary-subtle text-primary border" style="font-size: 10px;"><?= e($it['concern_code']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-bold text-dark"><?= e($it['product_name']) ?></div>
                            <div class="small text-muted">
                                <?php if (!empty($it['brand_name'])): ?><span class="fw-semibold text-uppercase"><?= e($it['brand_name']) ?></span><?php endif; ?>
                                <?php if ($catTrail !== ''): ?><span><?= !empty($it['brand_name']) ? ' · ' : '' ?><?= e($catTrail) ?></span><?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if (!empty($it['variant_code'])): ?>
                                <span class="badge bg-secondary-subtle text-dark border font-monospace"><?= e($it['variant_code']) ?></span>
                            <?php endif; ?>
                            <div class="small text-muted mt-0.5">
                                <?= e(trim(($it['size_name'] ?? '') . ' / ' . ($it['color_name'] ?? ''), ' /') ?: 'Standard') ?>
                            </div>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark"><?= e($it['supplier_name'] ?: '—') ?></div>
                            <?php if (!empty($it['invoice_number'])): ?>
                                <div class="small text-muted font-monospace">Inv: <?= e($it['invoice_number']) ?></div>
                            <?php elseif (!empty($it['purchase_number'])): ?>
                                <div class="small text-muted font-monospace">PO: <?= e($it['purchase_number']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end font-monospace">
                            <div class="fw-bold text-dark"><?= number_format((float)$it['available_qty'], 0) ?> <small class="text-muted"><?= e($it['unit'] ?? 'PCS') ?></small></div>
                            <div class="small text-muted">Gen: <?= number_format((float)$it['generated_qty'], 0) ?></div>
                        </td>
                        <td class="font-monospace small">
                            <?= !empty($it['purchased_date_clean']) ? date('d M Y', strtotime($it['purchased_date_clean'])) : '—' ?>
                        </td>
                        <td class="font-monospace fw-bold text-dark">
                            <?= date('d M Y', strtotime($it['expiry_date_clean'])) ?>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= e($it['badge_class']) ?> px-2.5 py-1.5 fw-bold" style="font-size: 11.5px;">
                                <?php if ($remDays < 0): ?>
                                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                                <?php elseif ($remDays <= $thresholdDays): ?>
                                    <i class="bi bi-alarm-fill me-1"></i>
                                <?php else: ?>
                                    <i class="bi bi-clock me-1"></i>
                                <?php endif; ?>
                                <?= e($it['remaining_label']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= e($it['badge_class']) ?>"><?= e($statusLabel) ?></span>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="btn-group btn-group-sm">
                                <?php if ($canViewReminder): ?>
                                <a href="<?= $viewHref ?>" class="btn btn-outline-primary" title="View Product / QR Batch">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php endif; ?>
                                <?php if ($canEditReminder): ?>
                                <a href="<?= $editHref ?>" class="btn btn-outline-secondary" title="Edit Expiry Date">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php endif; ?>
                                <?php if ($canDeleteReminder): ?>
                                <form method="POST" action="<?= url('allmodules/reminders/clear/' . (int)$it['generation_id']) ?>" class="d-inline" onsubmit="return confirm('Clear expiry date reminder for <?= e($it['batch_code']) ?>?');">
                                    <?= CSRF::field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Clear Expiry Reminder">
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

<?php
$paginationPrefix = 'reminders';
$paginationItemName = 'items';
$paginationTotal = count($items);
$paginationDefaultSize = 15;
include BASE_PATH . '/views/partials/pagination_bar.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('reminderLiveSearch');
    const countBadge = document.getElementById('remindersCountBadge');
    const rows = Array.from(document.querySelectorAll('tr.reminder-row'));

    let pagination = null;
    if (typeof window.initClientPagination === 'function') {
        pagination = window.initClientPagination({
            container: '#remindersTableBody',
            itemSelector: '.reminder-row',
            footer: '#remindersPaginationFooter',
            infoEl: '#remindersPageInfo',
            paginationList: '#remindersPaginationList',
            pageSizeSelect: '#remindersPageSizeSelect',
            pageSize: 15,
            itemName: 'items'
        });
    }

    function filterRows() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const matchFn = (row) => !q || (row.dataset.search || '').includes(q);
        let visible = 0;
        rows.forEach(r => { if (matchFn(r)) visible++; });
        if (pagination) {
            pagination.filter(matchFn);
        } else {
            rows.forEach(r => { r.style.display = matchFn(r) ? '' : 'none'; });
        }
        if (countBadge) {
            countBadge.textContent = visible + (visible === 1 ? ' item' : ' items');
        }
    }

    searchInput?.addEventListener('input', filterRows);

    const daysInput = document.getElementById('reminderThresholdInput');
    const thresholdForm = document.getElementById('reminderThresholdForm');
    document.querySelectorAll('.js-preset-days').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = this.dataset.days;
            if (daysInput) daysInput.value = d;
            if (thresholdForm && !daysInput?.readOnly) {
                thresholdForm.submit();
            } else {
                const url = new URL(window.location.href);
                url.searchParams.set('days', d);
                window.location.href = url.toString();
            }
        });
    });
});
</script>
