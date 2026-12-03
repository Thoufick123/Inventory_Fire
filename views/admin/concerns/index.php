<div class="page-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1"><i class="bi bi-buildings text-primary me-2"></i>Business Concerns &amp; Sister Entities</h2>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/concerns/create') ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Add New Concern
        </a>
    </div>
</div>

<!-- Metrics Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Total Concerns</div>
                    <div class="fs-3 fw-bold text-primary mt-1"><?= number_format($totalConcerns) ?></div>
                    <div class="small text-muted mt-2 text-truncate"><i class="bi bi-buildings text-primary me-1"></i>Registered business firms</div>
                </div>
                <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                    <i class="bi bi-buildings fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Active Concerns</div>
                    <div class="fs-3 fw-bold text-success mt-1"><?= number_format($activeConcerns) ?></div>
                    <div class="small text-muted mt-2 text-truncate"><i class="bi bi-check-circle text-success me-1"></i>Operational entities</div>
                </div>
                <div class="bg-success-subtle text-success revenue-kpi-icon">
                    <i class="bi bi-check-circle fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Currently Active Context</div>
                    <?php $curC = currentConcern(); ?>
                    <?php if (!empty($curC['is_global'])): ?>
                        <div class="fs-4 fw-bold text-warning-emphasis text-truncate mt-1"><i class="bi bi-shield-lock-fill text-warning me-1"></i>Global Super Admin</div>
                        <div class="small text-muted font-monospace mt-2 text-truncate"><span class="badge bg-dark text-white">ADMIN</span> All Concerns (Global Context)</div>
                    <?php else: ?>
                        <div class="fs-4 fw-bold text-warning-emphasis text-truncate mt-1"><?= e($curC['name'] ?? 'Not Selected') ?></div>
                        <div class="small text-muted font-monospace mt-2 text-truncate"><span class="badge bg-primary text-white"><?= e($curC['code'] ?? 'CN-01') ?></span> Scoped Session Context</div>
                    <?php endif; ?>
                </div>
                <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                    <i class="bi bi-person-badge fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Enterprise Architecture</div>
                    <div class="fs-4 fw-bold text-info-emphasis mt-1"><i class="bi bi-shield-check me-1"></i>Multi-Tenant</div>
                    <div class="small text-muted mt-2 text-truncate"><i class="bi bi-database-lock text-info me-1"></i>Data partitioned by Concern ID</div>
                </div>
                <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon">
                    <i class="bi bi-shield-check fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Table Card -->
<div class="card border shadow-sm">
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-grid-3x3-gap me-1 text-primary"></i> Registered Business Concerns</h6>
                <div class="small text-muted">Switch context anytime from the top navigation bar dropdown.</div>
            </div>
            <form method="GET" action="<?= url('admin/concerns') ?>" class="d-flex gap-2">
                <div class="btn-group btn-group-sm">
                    <a href="<?= url('admin/concerns') ?>" class="btn <?= empty($statusFilter) ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
                    <a href="<?= url('admin/concerns?status=active') ?>" class="btn <?= ($statusFilter === 'active') ? 'btn-success text-white' : 'btn-outline-secondary' ?>">Active</a>
                    <a href="<?= url('admin/concerns?status=inactive') ?>" class="btn <?= ($statusFilter === 'inactive') ? 'btn-danger text-white' : 'btn-outline-secondary' ?>">Inactive</a>
                </div>
                <div class="input-group input-group-sm" style="width: 250px;">
                    <input type="text" name="search" class="form-control" placeholder="Search name, code, GSTIN..." value="<?= e($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase text-secondary">
                        <th style="width: 45px;" class="text-center">#</th>
                        <th>Concern / Firm Name</th>
                        <th>Legal Details &amp; Tax</th>
                        <th>Prefixes</th>
                        <th class="text-center">Staff</th>
                        <th class="text-center">Units</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="min-width: 200px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="concernsTableBody">
                <?php if (empty($concerns)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">No business concerns found matching your criteria.</td></tr>
                <?php else: foreach ($concerns as $idx => $c): 
                    $isActiveSession = ((int)$c['id'] === (int)$activeConcernId);
                    $cMods = $modulesByConcern[$c['id']] ?? [];
                    $cStaff = $staffByConcern[$c['id']] ?? [];
                    $cStaffCount = count($cStaff);
                    $assignedMap = array_column($cStaff, 'user_id');
                    $primaryStaff = null;
                    foreach ($cStaff as $cs) {
                        if ((int)$cs['is_default'] === 1) {
                            $primaryStaff = $cs;
                            break;
                        }
                    }
                ?>
                    <tr class="concern-row <?= $isActiveSession ? 'table-primary-subtle' : '' ?>">
                        <td class="text-center text-muted small fw-semibold"><?= $idx + 1 ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (!empty($c['logo_url'])): ?>
                                    <img src="<?= uploadUrl($c['logo_url']) ?>" alt="Logo" class="rounded border bg-white p-1 flex-shrink-0" style="width: 44px; height: 36px; object-fit: contain;">
                                <?php else: ?>
                                    <span class="badge bg-primary text-white font-monospace fs-6 px-2"><?= e($c['code']) ?></span>
                                <?php endif; ?>
                                <div>
                                    <div class="d-flex align-items-center gap-1">
                                        <?php if (!empty($c['logo_url'])): ?>
                                            <span class="badge bg-light text-secondary font-monospace border" style="font-size: 10px;"><?= e($c['code']) ?></span>
                                        <?php endif; ?>
                                        <strong class="text-dark"><?= e($c['name']) ?></strong>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 mt-0.5">
                                        <?php 
                                        $typeBadge = match($c['concern_type'] ?? 'HEAD_OFFICE') {
                                            'PRODUCTION' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', '🏭 Production'],
                                            'WAREHOUSE'  => ['bg-info-subtle text-info-emphasis border-info-subtle', '🏢 Warehouse'],
                                            'RETAIL'     => ['bg-success-subtle text-success-emphasis border-success-subtle', '🛍️ Retail POS'],
                                            default      => ['bg-secondary-subtle text-secondary-emphasis border-secondary-subtle', '🌐 Head Office']
                                        };
                                        ?>
                                        <span class="badge <?= $typeBadge[0] ?> border" style="font-size: 10px;"><?= $typeBadge[1] ?></span>
                                        <?php if ($isActiveSession): ?>
                                            <span class="badge bg-primary text-white" style="font-size: 10px;"><i class="bi bi-check-circle me-1"></i>Active</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark"><?= e($c['legal_name'] ?: '—') ?></div>
                            <div class="small text-muted font-monospace">
                                <?php if (!empty($c['gst_number'])): ?>
                                    <span class="me-2">GST: <strong><?= e($c['gst_number']) ?></strong></span>
                                <?php endif; ?>
                                <?php if (!empty($c['pan_number'])): ?>
                                    <span>PAN: <?= e($c['pan_number']) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="small font-monospace text-muted">
                                <div><span class="text-secondary">Inv:</span> <strong><?= e($c['invoice_prefix']) ?></strong></div>
                                <div><span class="text-secondary">PO:</span> <strong><?= e($c['po_prefix']) ?></strong></div>
                                <div><span class="text-secondary">DSP:</span> <strong><?= e($c['dispatch_prefix']) ?></strong></div>
                            </div>
                        </td>
                        <td class="text-center">
                            <?php if ($cStaffCount > 0): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5 py-1 px-2.5 rounded-pill shadow-xs" data-bs-toggle="modal" data-bs-target="#staffModal_<?= $c['id'] ?>">
                                    <i class="bi bi-people-fill text-primary"></i>
                                    <span class="fw-bold"><?= $cStaffCount ?></span> Staff
                                </button>
                                <?php if ($primaryStaff): ?>
                                    <div class="small text-muted mt-1" style="font-size: 10px;" title="Primary Manager">
                                        <i class="bi bi-star-fill text-warning me-0.5"></i><?= e($primaryStaff['full_name']) ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 py-1 px-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#staffModal_<?= $c['id'] ?>">
                                    <i class="bi bi-person-plus"></i> Assign
                                </button>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border fw-bold"><?= (int)$c['production_units_count'] ?></span>
                        </td>
                        <td class="text-center">
                            <?php if ($c['is_active']): ?>
                                <span class="badge bg-success-subtle text-success border"><i class="bi bi-check-circle me-1"></i>Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary border"><i class="bi bi-pause-circle me-1"></i>Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <?php if (hasPermission('concerns', 'view')): ?>
                                <a href="<?= url('admin/concerns/view/' . $c['id']) ?>" class="btn btn-sm btn-outline-info" title="View Concern Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#staffModal_<?= $c['id'] ?>" title="Manage Staff for this Concern">
                                    <i class="bi bi-people"></i>
                                </button>
                                <a href="<?= url('admin/concerns/edit/' . $c['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Edit Concern &amp; Staff">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        title="Delete Concern"
                                        onclick="openDeleteConcernModal(<?= (int)$c['id'] ?>, <?= htmlspecialchars(json_encode((string)$c['name']), ENT_QUOTES, 'UTF-8') ?>)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$paginationPrefix = 'concerns';
$paginationItemName = 'concerns';
$paginationTotal = count($concerns ?? []);
$paginationDefaultSize = 10;
include BASE_PATH . '/views/partials/pagination_bar.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.initClientPagination === 'function') {
        window.initClientPagination({
            container: '#concernsTableBody',
            itemSelector: '.concern-row',
            footer: '#concernsPaginationFooter',
            infoEl: '#concernsPageInfo',
            paginationList: '#concernsPaginationList',
            pageSizeSelect: '#concernsPageSizeSelect',
            pageSize: 10,
            itemName: 'concerns'
        });
    }
});
</script>

<!-- ========================================================================= -->
<!-- QUICK MANAGE STAFF MODALS FOR EACH CONCERN -->
<!-- ========================================================================= -->
<?php if (!empty($concerns)): foreach ($concerns as $c): 
    $cStaff = $staffByConcern[$c['id']] ?? [];
    $modalStaffList = $modalStaffByConcern[(int)$c['id']] ?? [];
    $assignedIds = array_map('intval', array_column($cStaff, 'user_id'));
    $primaryId = null;
    foreach ($cStaff as $cs) {
        if ((int)$cs['is_default'] === 1) {
            $primaryId = (int)$cs['user_id'];
            break;
        }
    }
?>
<div class="modal fade" id="staffModal_<?= $c['id'] ?>" tabindex="-1" aria-labelledby="staffModalLabel_<?= $c['id'] ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= url('admin/concerns/assign-staff/' . $c['id']) ?>" class="modal-content">
            <?= CSRF::field() ?>
            <div class="modal-header bg-light py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary font-monospace"><?= e($c['code']) ?></span>
                    <h5 class="modal-title fw-bold mb-0" id="staffModalLabel_<?= $c['id'] ?>">
                        Manage Staff — <?= e($c['name']) ?>
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold text-dark">Authorized Staff Members</div>
                        <div class="small text-muted">Select staff members permitted to operate under this concern and designate primary manager.</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary border" id="badge_count_<?= $c['id'] ?>">
                            <span class="count-val"><?= count($assignedIds) ?></span> / <?= count($modalStaffList) ?> Staff
                        </span>
                        <div class="btn-group btn-group-sm flex-shrink-0">
                            <button type="button" class="btn btn-outline-secondary text-nowrap" onclick="batchModalStaff(<?= $c['id'] ?>, true)">Select All</button>
                            <button type="button" class="btn btn-outline-secondary text-nowrap" onclick="batchModalStaff(<?= $c['id'] ?>, false)">Clear</button>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" placeholder="Search staff by name, role, department or username..." oninput="filterModalStaff(<?= $c['id'] ?>, this.value)">
                    </div>
                </div>

                <div class="row g-2.5" id="modalStaffContainer_<?= $c['id'] ?>">
                    <?php if (empty($modalStaffList)): ?>
                        <div class="col-12 text-center text-muted py-4">No active staff members assigned to this concern.</div>
                    <?php else: foreach ($modalStaffList as $st): 
                        $stId = (int)$st['id'];
                        $isAssigned = in_array($stId, $assignedIds, true);
                        $isPrimary = ($stId === $primaryId);
                        $initials = strtoupper(substr($st['full_name'], 0, 1) . (strpos($st['full_name'], ' ') !== false ? substr(strchr($st['full_name'], ' '), 1, 1) : ''));
                    ?>
                        <div class="col-12 col-md-6 modal-staff-item_<?= $c['id'] ?> mb-2" data-search="<?= strtolower(e($st['full_name'] . ' ' . $st['username'] . ' ' . ($st['role_name'] ?? '') . ' ' . ($st['department'] ?? ''))) ?>">
                            <div class="card h-100 border rounded-3 p-3 cursor-pointer transition-all <?= $isAssigned ? 'border-primary bg-primary-subtle' : 'bg-white' ?>" id="mCard_<?= $c['id'] ?>_<?= $stId ?>" onclick="handleModalStaffClick(event, <?= $c['id'] ?>, <?= $stId ?>)">
                                <div class="d-flex align-items-start gap-2.5">
                                    <div class="form-check mt-1">
                                        <input class="form-check-input modal-chk-<?= $c['id'] ?>" type="checkbox" name="staff_ids[]" value="<?= $stId ?>" id="mChk_<?= $c['id'] ?>_<?= $stId ?>" <?= $isAssigned ? 'checked' : '' ?> onchange="syncModalStaff(<?= $c['id'] ?>, <?= $stId ?>)">
                                    </div>
                                    <div class="avatar-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width: 36px; height: 36px; font-size: 13px;">
                                        <?= e($initials) ?>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex align-items-center justify-content-between gap-1">
                                            <span class="fw-bold text-dark text-truncate small"><?= e($st['full_name']) ?></span>
                                            <span class="badge bg-secondary-subtle text-secondary border small" style="font-size: 10px;"><?= e($st['role_name'] ?? 'Staff') ?></span>
                                        </div>
                                        <div class="text-muted small text-truncate" style="font-size: 11px;">
                                            <i class="bi bi-person me-1"></i>@<?= e($st['username']) ?> &bull; <?= e($st['department'] ?? 'GENERAL') ?>
                                        </div>

                                        <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between">
                                            <label class="form-check-label small text-muted cursor-pointer mb-0" for="mRadio_<?= $c['id'] ?>_<?= $stId ?>" style="font-size: 11px;">
                                                <input class="form-check-input me-1 modal-radio-<?= $c['id'] ?>" type="radio" name="primary_staff_id" value="<?= $stId ?>" id="mRadio_<?= $c['id'] ?>_<?= $stId ?>" <?= $isPrimary ? 'checked' : '' ?>>
                                                <span class="fw-semibold text-dark"><i class="bi bi-star-fill text-warning me-1"></i>Primary Manager</span>
                                            </label>
                                            <?php if ($isPrimary): ?>
                                                <span class="badge bg-success-subtle text-success border" style="font-size: 9px;"><i class="bi bi-check2 me-1"></i>Primary</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="modal-footer bg-light py-2.5">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-bold">
                    <i class="bi bi-check2-circle me-1"></i> Save Staff Assignments
                </button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; endif; ?>

<script>
function handleModalStaffClick(event, cId, stId) {
    if (event.target.tagName === 'INPUT' || event.target.tagName === 'LABEL') return;
    const chk = document.getElementById('mChk_' + cId + '_' + stId);
    if (chk) {
        chk.checked = !chk.checked;
        syncModalStaff(cId, stId);
    }
}

function syncModalStaff(cId, stId) {
    const chk = document.getElementById('mChk_' + cId + '_' + stId);
    const card = document.getElementById('mCard_' + cId + '_' + stId);
    const radio = document.getElementById('mRadio_' + cId + '_' + stId);

    if (chk && card) {
        if (chk.checked) {
            card.classList.add('border-primary', 'bg-primary-subtle');
            card.classList.remove('bg-white', 'bg-light', 'bg-opacity-25', 'bg-primary', 'bg-opacity-10');
            const curRadio = document.querySelector('.modal-radio-' + cId + ':checked');
            if (!curRadio && radio) radio.checked = true;
        } else {
            card.classList.remove('border-primary', 'bg-primary-subtle', 'bg-primary', 'bg-opacity-10', 'bg-light', 'bg-opacity-25');
            card.classList.add('bg-white');
            if (radio && radio.checked) {
                radio.checked = false;
                const nextChecked = document.querySelector('.modal-chk-' + cId + ':checked');
                if (nextChecked) {
                    const nextRadio = document.getElementById('mRadio_' + cId + '_' + nextChecked.value);
                    if (nextRadio) nextRadio.checked = true;
                }
            }
        }
    }
    updateModalStaffCount(cId);
}

function batchModalStaff(cId, state) {
    document.querySelectorAll('.modal-chk-' + cId).forEach(cb => {
        cb.checked = state;
        const stId = cb.value;
        const card = document.getElementById('mCard_' + cId + '_' + stId);
        if (card) {
            if (state) {
                card.classList.add('border-primary', 'bg-primary-subtle');
                card.classList.remove('bg-white', 'bg-light', 'bg-opacity-25', 'bg-primary', 'bg-opacity-10');
            } else {
                card.classList.remove('border-primary', 'bg-primary-subtle', 'bg-primary', 'bg-opacity-10', 'bg-light', 'bg-opacity-25');
                card.classList.add('bg-white');
            }
        }
    });
    if (state) {
        const curRadio = document.querySelector('.modal-radio-' + cId + ':checked');
        if (!curRadio) {
            const first = document.querySelector('.modal-radio-' + cId);
            if (first) first.checked = true;
        }
    } else {
        document.querySelectorAll('.modal-radio-' + cId).forEach(r => r.checked = false);
    }
    updateModalStaffCount(cId);
}

function filterModalStaff(cId, q) {
    const query = q.trim().toLowerCase();
    document.querySelectorAll('.modal-staff-item_' + cId).forEach(item => {
        const s = item.getAttribute('data-search') || '';
        item.style.display = (!query || s.includes(query)) ? '' : 'none';
    });
}

function updateModalStaffCount(cId) {
    const checked = document.querySelectorAll('.modal-chk-' + cId + ':checked');
    const badge = document.getElementById('badge_count_' + cId);
    if (badge) {
        const valSpan = badge.querySelector('.count-val');
        if (valSpan) valSpan.textContent = checked.length;
    }
}

function openDeleteConcernModal(concernId, concernName) {
    const form = document.getElementById('deleteConcernForm');
    const nameEl = document.getElementById('deleteConcernName');
    if (form) {
        form.action = '<?= url('admin/concerns/delete/') ?>' + concernId;
    }
    if (nameEl) {
        nameEl.textContent = concernName || 'this concern';
    }
    const modalEl = document.getElementById('deleteConcernModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}
</script>

<!-- Delete Concern Confirmation Modal -->
<div class="modal fade" id="deleteConcernModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="deleteConcernForm" class="modal-content border-0 shadow">
            <?= CSRF::field() ?>
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>Delete Business Concern
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Are you sure you want to delete <strong id="deleteConcernName">this concern</strong>?</p>
                <p class="text-muted small mb-0">This action cannot be undone. Concerns with linked units, warehouses, shops, or transactions cannot be deleted.</p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-trash me-1"></i>Delete Concern
                </button>
            </div>
        </form>
    </div>
</div>
