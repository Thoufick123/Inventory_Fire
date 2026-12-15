<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h2 class="mb-1"><i class="bi bi-threads me-2 text-warning"></i>Stitching Batches</h2>
    </div>
    <?php if (hasPermission('stitching', 'create')): ?>
    <a href="<?= url('production/stitching/create') ?>" class="btn btn-primary px-3 py-2 fw-semibold">
        <i class="bi bi-plus-circle me-1"></i> New Stitching Batch
    </a>
    <?php endif; ?>
</div>

<!-- Filters -->
<div class="card shadow-sm border mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= url('production/stitching') ?>" class="row g-3 align-items-end">
            <div class="col-lg-3 col-md-4 col-sm-6">
                <label class="form-label small text-muted fw-semibold mb-1">Status</label>
                <select name="status" class="form-select" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem;" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="PENDING" <?= ($filters['status'] ?? '') === 'PENDING' ? 'selected' : '' ?>>Pending</option>
                    <option value="IN_PROGRESS" <?= ($filters['status'] ?? '') === 'IN_PROGRESS' ? 'selected' : '' ?>>In Progress</option>
                    <option value="COMPLETED" <?= ($filters['status'] ?? '') === 'COMPLETED' ? 'selected' : '' ?>>Completed</option>
                    <option value="CANCELLED" <?= ($filters['status'] ?? '') === 'CANCELLED' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-lg-7 col-md-4 col-sm-12">
                <label class="form-label small text-muted fw-semibold mb-1">Search</label>
                <input type="text" name="search" id="stitchingSearchInput" class="form-control" style="height: 38px; border-color: #cbd5e1; border-radius: 8px; font-size: 0.875rem;" placeholder="Stitching Name, Batch #, Program #, Product, Worker..." value="<?= e($filters['search'] ?? '') ?>" autocomplete="off">
            </div>
            <div class="col-lg-2 col-md-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1 d-inline-flex align-items-center justify-content-center fw-semibold px-3" style="height: 38px; border-radius: 8px; font-size: 0.875rem; gap: 6px;" title="Filter Records">
                    <i class="bi bi-filter"></i>
                    <span>Filter</span>
                </button>
                <a href="<?= url('production/stitching') ?>" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center" style="height: 38px; width: 38px; min-width: 38px; padding: 0; border-radius: 8px; border-color: #cbd5e1;" title="Reset Filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Stitching Table -->
<div class="card shadow-sm border">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="stitchingTable">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 190px;">Batch / Stitching Name</th>
                        <th style="min-width: 155px;">Program</th>
                        <th style="min-width: 210px;">Catalog</th>
                        <th class="text-nowrap">Worker / Line</th>
                        <th class="text-nowrap">Cut vs Stitched</th>
                        <th class="text-nowrap">Total Weight</th>
                        <th class="text-nowrap">Status &amp; QR</th>
                        <th class="text-nowrap">Concern</th>
                        <th class="text-end text-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody id="stitchingTableBody">
                    <?php if (empty($batches)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i> No stitching batches found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($batches as $b): ?>
                            <?php 
                                $statusClass = match($b['status']) {
                                    'COMPLETED'   => 'bg-success',
                                    'IN_PROGRESS' => 'bg-warning text-dark',
                                    default       => 'bg-secondary'
                                };
                                $catList = [];
                                $pRolls = $programRollsMap[(int)($b['program_id'] ?? 0)] ?? [];
                                foreach ($pRolls as $pr) {
                                    $rCat = trim((string)($pr['category_name'] ?? ''));
                                    $rSub = trim((string)($pr['subcategory_name'] ?? ''));
                                    $rSub2 = trim((string)($pr['sub_subcategory_name'] ?? ''));
                                    $parts = array_filter([$rCat, $rSub, $rSub2]);
                                    if (!empty($parts)) {
                                        $catList[implode(' › ', $parts)] = true;
                                    }
                                }
                                if (empty($catList)) {
                                    $catParts = array_filter([
                                        $b['category_name'] ?? '',
                                        $b['subcategory_name'] ?? '',
                                        $b['sub_subcategory_name'] ?? ''
                                    ]);
                                    $fallbackCat = !empty($catParts) ? implode(' › ', $catParts) : ($b['product_name'] ?? 'General Apparel');
                                    $catList[$fallbackCat] = true;
                                }
                            ?>
                            <tr class="stitching-table-row">
                                <td class="py-2">
                                    <div class="fw-bold text-dark text-nowrap"><?= e($b['name'] ?: ($b['batch_number'] ?: ('Batch #' . $b['id']))) ?></div>
                                    <small class="text-muted text-nowrap"><code><?= e($b['batch_number'] ?: ('STCH-' . $b['id'])) ?></code> &bull; <?= formatDate($b['created_at']) ?></small>
                                </td>
                                <td class="py-2">
                                    <a href="<?= url('production/programs/view/' . $b['program_id']) ?>" class="text-decoration-none fw-semibold text-nowrap d-inline-block">
                                        <?= e($b['program_number']) ?>
                                    </a>
                                    <div class="small text-muted text-truncate" style="max-width: 180px;" title="<?= e($b['program_name'] ?: $b['product_name']) ?>"><?= e($b['program_name'] ?: $b['product_name']) ?></div>
                                    <?php if (!empty($b['cutting_batch_number']) || !empty($b['cutting_name'])): ?>
                                        <div class="small text-primary text-truncate" style="max-width: 180px;" title="<?= e($b['cutting_name'] ?: $b['cutting_batch_number']) ?>"><i class="bi bi-scissors me-1"></i><?= e($b['cutting_name'] ?: $b['cutting_batch_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2">
                                    <div class="d-flex flex-column gap-1 align-items-start">
                                        <?php foreach (array_keys($catList) as $cText): ?>
                                            <span class="badge bg-light text-dark border text-truncate text-start" style="max-width: 250px; line-height: 1.3;" title="<?= e($cText) ?>"><?= e($cText) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="py-2 text-nowrap"><?= e($b['worker_name'] ?: 'Unassigned') ?></td>
                                <td class="py-2 text-nowrap">
                                    <div class="fw-bold text-success fs-6"><?= number_format($b['stitched_qty']) ?> Stitched</div>
                                    <small class="text-primary"><i class="bi bi-scissors me-1"></i>Cut: <?= number_format($b['received_qty'] ?? 0) ?> pcs</small>
                                    <?php if (!empty($b['rejected_qty']) || !empty($b['rework_qty'])): ?>
                                        <div class="small text-muted">
                                            <?php if (!empty($b['rejected_qty'])): ?><span class="text-danger"><?= $b['rejected_qty'] ?> rej</span> <?php endif; ?>
                                            <?php if (!empty($b['rework_qty'])): ?><span class="text-warning"><?= $b['rework_qty'] ?> rew</span><?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2 text-nowrap">
                                    <span class="fw-bold text-info fs-6"><?= number_format($b['total_weight'] ?? 0, 2) ?> kg</span>
                                </td>
                                <td class="py-2 text-nowrap">
                                    <span class="badge <?= $statusClass ?>"><?= e($b['status']) ?></span>
                                    <?php if (!empty($b['qr_batch_code'])): ?>
                                        <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                                            <a href="<?= url('production/stitching/labels/' . $b['id']) ?>" class="badge bg-dark-subtle text-dark border font-monospace text-decoration-none" style="font-size: 10.5px;" title="Open QR Labels">
                                                <i class="bi bi-qr-code me-1"></i><?= e($b['qr_batch_code']) ?>
                                            </a>
                                            <?php if (!empty($b['labels_printed_at'])): ?>
                                                <span class="badge bg-success-subtle text-success border" style="font-size: 10px;" title="Labels Printed <?= (int)($b['labels_print_count'] ?? 1) ?> time(s)">
                                                    <i class="bi bi-printer-fill me-1"></i>Printed
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif ($b['status'] !== 'CANCELLED'): ?>
                                        <div class="mt-1">
                                            <a href="<?= url('production/stitching/qr/' . $b['id']) ?>" class="badge bg-warning-subtle text-warning-emphasis border text-decoration-none" style="font-size: 10px;" title="Generate QR Codes for this batch">
                                                <i class="bi bi-qr-code-scan me-1"></i>Generate QR
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= renderConcernBadge($b) ?></td>
                                <td class="text-end text-nowrap">
                                    <div class="action-btns-group justify-content-end">
                                        <a href="<?= url('production/stitching/view/' . $b['id']) ?>" class="btn btn-outline-info btn-action-icon" title="View Stitching Batch">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if (hasPermission('stitching', 'edit')): ?>
                                        <a href="<?= url('production/stitching/edit/' . $b['id']) ?>" class="btn btn-outline-primary btn-action-icon" title="Edit Stitching Batch">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if ($b['status'] !== 'CANCELLED' && (hasPermission('stitching', 'create') || hasPermission('stitching', 'edit'))): ?>
                                            <a href="<?= url('production/stitching/qr/' . $b['id']) ?>" class="btn btn-outline-warning btn-action-icon text-dark" title="<?= !empty($b['qr_generation_id']) ? 'Edit QR Label Configuration' : 'Generate QR Codes &amp; Print Labels' ?>">
                                                <i class="bi bi-qr-code-scan"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($b['qr_generation_id'])): ?>
                                            <a href="<?= url('production/stitching/labels/' . $b['id']) ?>" class="btn btn-outline-dark btn-action-icon" title="QR Codes &amp; Print Garment Labels">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (hasPermission('stitching', 'delete')): ?>
                                        <form method="POST" action="<?= url('production/stitching/delete/' . $b['id']) ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this stitching batch?');">
                                            <?= CSRF::field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-action-icon" title="Delete">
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
    <!-- Stitching Pagination Controls Footer -->
    <div class="card-footer bg-white py-3 px-3 px-md-4 border-top d-flex align-items-center justify-content-between flex-wrap gap-3" id="stitchingPaginationFooter">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <span class="small text-muted fw-medium" id="stitchingPageInfo">
                Showing 1 to <?= min(10, count($batches)) ?> of <?= count($batches) ?> stitching batches
            </span>
            <div class="d-flex align-items-center gap-2">
                <label class="small text-muted mb-0 fw-medium">Show:</label>
                <select id="stitchingPageSizeSelect" class="form-select form-select-sm" style="width: auto; min-width: 120px; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #334155; padding-left: 0.75rem; padding-right: 2.25rem;">
                    <option value="10" selected>10 per page</option>
                    <option value="25">25 per page</option>
                    <option value="50">50 per page</option>
                    <option value="100">100 per page</option>
                    <option value="all">All</option>
                </select>
            </div>
        </div>
        <nav aria-label="Stitching Batches Pagination">
            <ul class="pagination pagination-modern mb-0" id="stitchingPaginationList">
            </ul>
        </nav>
    </div>
</div>

<script>
let stitchingPagination;
function initStitchingPagination() {
    const searchInput = document.getElementById('stitchingSearchInput');
    const tableBody = document.getElementById('stitchingTableBody');
    if (!tableBody) return;

    if (typeof window.initClientPagination === 'function') {
        stitchingPagination = window.initClientPagination({
            container: '#stitchingTableBody',
            itemSelector: 'tr.stitching-table-row',
            footer: '#stitchingPaginationFooter',
            infoEl: '#stitchingPageInfo',
            paginationList: '#stitchingPaginationList',
            pageSizeSelect: '#stitchingPageSizeSelect',
            emptyStateEl: '#noLiveStitchingResultsRow',
            pageSize: 10,
            itemName: 'stitching batches'
        });
    }

    if (searchInput) {
        function filterRows() {
            const query = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;
            const rows = tableBody.querySelectorAll('tr.stitching-table-row');
            const totalCount = rows.length;

            if (stitchingPagination) {
                visibleCount = stitchingPagination.filter(row => {
                    if (!query) return true;
                    const text = (row.textContent || '').toLowerCase();
                    return text.includes(query);
                });
            } else {
                rows.forEach(function(row) {
                    const text = (row.textContent || '').toLowerCase();
                    if (!query || text.includes(query)) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            let noResultRow = document.getElementById('noLiveStitchingResultsRow');
            if (totalCount > 0 && visibleCount === 0 && query !== '') {
                if (!noResultRow) {
                    noResultRow = document.createElement('tr');
                    noResultRow.id = 'noLiveStitchingResultsRow';
                    noResultRow.innerHTML = `<td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-search fs-2 d-block mb-2 text-secondary"></i>
                        <h6 class="fw-bold text-secondary">No stitching batches matching "${escapeHtml(searchInput.value)}"</h6>
                        <small class="text-muted">Try searching with a different keyword or clear the search filter.</small>
                    </td>`;
                    tableBody.appendChild(noResultRow);
                } else {
                    noResultRow.style.display = '';
                    const h6 = noResultRow.querySelector('h6');
                    if (h6) h6.textContent = `No stitching batches matching "${searchInput.value}"`;
                }
            } else if (noResultRow) {
                noResultRow.style.display = 'none';
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        searchInput.addEventListener('input', filterRows);
        searchInput.addEventListener('keyup', filterRows);
        if (searchInput.value.trim() !== '') {
            filterRows();
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStitchingPagination);
} else {
    initStitchingPagination();
}
</script>
