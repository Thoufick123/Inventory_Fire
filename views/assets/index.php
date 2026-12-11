<?php
// Asset Register Index View
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-tools text-primary me-2"></i>Fixed Assets &amp; Plant Machinery</h4>
        </div>
        <div class="d-flex gap-2">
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
                                <?php if (($ast['qr_type'] ?? '') === 'VARIANT_ID'): ?>
                                    <small class="d-block text-muted">QR: <?= e($ast['barcode_qr']) ?></small>
                                <?php endif; ?>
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
                                    <?php
                                        $astLabels = [];
                                        if (!empty($ast['asset_labels_json'])) {
                                            $dec = json_decode((string)$ast['asset_labels_json'], true);
                                            if (is_array($dec)) $astLabels = $dec;
                                        }
                                        $astLabelPayload = [
                                            'id'           => (int)$ast['id'],
                                            'asset_code'   => (string)$ast['asset_code'],
                                            'name'         => (string)$ast['name'],
                                            'category'     => (string)($ast['category_name'] ?? ''),
                                            'location'     => (string)($ast['floor_area'] ?? ($ast['location_type'] ?? '')),
                                            'concern_name' => (string)($ast['concern_name'] ?? 'GRM Inventory'),
                                            'qr_count'     => max(1, (int)($ast['qr_count'] ?? 1)),
                                            'labels'       => $astLabels,
                                            'save_url'     => url('assets/save-labels/' . (int)$ast['id']),
                                            'print_url'    => url('assets/print/' . (int)$ast['id']),
                                        ];
                                    ?>
                                    <button type="button" class="btn btn-sm btn-outline-dark" title="Label Edit &amp; Print QR"
                                            onclick='openAssetLabelEditModal(<?= json_encode($astLabelPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        <i class="bi bi-qr-code"></i>
                                    </button>
                                    <a href="<?= url('assets/print-batch?ids=' . (int)$ast['id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Browser Print QR (<?= max(1, (int)($ast['qr_count'] ?? 1)) ?> pcs)">
                                        <i class="bi bi-printer"></i>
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

<!-- Label Edit & Regenerate Modal -->
<div class="modal fade" id="assetLabelEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-qr-code text-warning me-2"></i>Label Edit &amp; Regenerate</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <div class="small text-muted fw-bold text-uppercase mb-2">EXISTING LABEL &amp; DETAILS</div>
                            <div class="d-flex align-items-center gap-3">
                                <div id="alExistingQr" class="bg-white p-1 border rounded"></div>
                                <div class="small">
                                    <div class="fw-bold font-monospace" id="alExistingCode"></div>
                                    <div class="fw-semibold" id="alExistingName"></div>
                                    <div class="text-muted" id="alExistingCat"></div>
                                    <div class="text-muted" id="alExistingLoc"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border border-warning rounded-3 p-3 bg-warning bg-opacity-10 h-100">
                            <div class="small text-warning-emphasis fw-bold text-uppercase mb-2">NEW LABEL PREVIEW</div>
                            <div class="d-flex align-items-center gap-3">
                                <div id="alNewQr" class="bg-white p-1 border rounded"></div>
                                <div class="small">
                                    <div class="fw-bold font-monospace text-warning-emphasis" id="alNewCode"></div>
                                    <div class="fw-semibold" id="alNewName"></div>
                                    <div class="text-muted" id="alNewCat"></div>
                                    <div class="text-muted" id="alNewLoc"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Asset Code <span class="text-danger">*</span></label>
                        <input type="text" id="alInputCode" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Asset Name (Label Title) <span class="text-danger">*</span></label>
                        <input type="text" id="alInputName" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Category</label>
                        <input type="text" id="alInputCategory" class="form-control form-control-sm" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Location / Room</label>
                        <input type="text" id="alInputLocation" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Concern Name on Label</label>
                        <input type="text" id="alInputConcern" class="form-control form-control-sm" readonly>
                    </div>
                </div>

                <div class="border rounded-3 p-3 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-dark"><i class="bi bi-upc-scan me-1 text-warning"></i>Unit Label Codes</span>
                        <button type="button" class="btn btn-outline-warning btn-sm fw-semibold" id="btnRegenDefaultCodes">
                            <i class="bi bi-arrow-clockwise me-1"></i>Regenerate Default Codes
                        </button>
                    </div>
                    <div id="alUnitCodesContainer" style="max-height: 200px; overflow-y: auto;"></div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-4">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-outline-warning btn-sm fw-semibold" id="btnSaveAssetLabelsOnly">Save Label Changes</button>
                <button type="button" class="btn btn-warning text-dark btn-sm fw-bold" id="btnSaveAndPrintAssetLabels">
                    <i class="bi bi-printer me-1"></i>Save &amp; Print New Labels
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentAssetLabelCtx = null;
const assetLabelCsrf = <?= json_encode(CSRF::token()) ?>;

function renderMiniQr(el, text) {
    if (!el) return;
    el.innerHTML = '';
    if (typeof QRCode !== 'undefined') {
        new QRCode(el, { text: text || 'ASSET', width: 56, height: 56, correctLevel: QRCode.CorrectLevel.M });
    } else {
        el.innerHTML = `<div class="p-2 font-monospace small fw-bold">${text || 'QR'}</div>`;
    }
}

function updateNewLabelPreview() {
    if (!currentAssetLabelCtx) return;
    const code = document.getElementById('alInputCode').value.trim() || currentAssetLabelCtx.asset_code;
    const name = document.getElementById('alInputName').value.trim() || currentAssetLabelCtx.name;
    const cat = document.getElementById('alInputCategory').value.trim();
    const loc = document.getElementById('alInputLocation').value.trim();
    const con = document.getElementById('alInputConcern').value.trim();
    const firstUnit = document.querySelector('#alUnitCodesContainer .al-unit-input')?.value.trim() || `${code} - 1/${currentAssetLabelCtx.qr_count}`;

    document.getElementById('alNewCode').textContent = firstUnit;
    document.getElementById('alNewName').textContent = name;
    document.getElementById('alNewCat').textContent = cat;
    document.getElementById('alNewLoc').textContent = [con, loc].filter(Boolean).join(' | ');
    renderMiniQr(document.getElementById('alNewQr'), firstUnit);
}

function renderUnitCodeRows(codes) {
    const box = document.getElementById('alUnitCodesContainer');
    if (!box) return;
    box.innerHTML = codes.map((c, idx) => `
        <div class="input-group input-group-sm mb-2">
            <span class="input-group-text bg-white text-muted fw-semibold" style="min-width: 72px;">Unit #${idx + 1}</span>
            <input type="text" class="form-control font-monospace al-unit-input" value="${String(c).replace(/"/g, '&quot;')}">
        </div>
    `).join('');
    box.querySelectorAll('.al-unit-input').forEach(inp => inp.addEventListener('input', updateNewLabelPreview));
    updateNewLabelPreview();
}

function openAssetLabelEditModal(ctx) {
    currentAssetLabelCtx = ctx;
    const count = Math.max(1, parseInt(ctx.qr_count || 1, 10));
    const codes = [];
    for (let i = 0; i < count; i++) {
        codes.push((ctx.labels && ctx.labels[i] && ctx.labels[i].label_code) ? ctx.labels[i].label_code : `${ctx.asset_code} - ${i + 1}/${count}`);
    }

    document.getElementById('alExistingCode').textContent = codes[0];
    document.getElementById('alExistingName').textContent = ctx.name;
    document.getElementById('alExistingCat').textContent = ctx.category;
    document.getElementById('alExistingLoc').textContent = [ctx.concern_name, ctx.location].filter(Boolean).join(' | ');
    renderMiniQr(document.getElementById('alExistingQr'), codes[0]);

    document.getElementById('alInputCode').value = ctx.asset_code;
    document.getElementById('alInputName').value = ctx.name;
    document.getElementById('alInputCategory').value = ctx.category;
    document.getElementById('alInputLocation').value = ctx.location;
    document.getElementById('alInputConcern').value = ctx.concern_name;

    renderUnitCodeRows(codes);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('assetLabelEditModal')).show();
}

['alInputCode', 'alInputName', 'alInputLocation'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', updateNewLabelPreview);
});

document.getElementById('btnRegenDefaultCodes')?.addEventListener('click', () => {
    if (!currentAssetLabelCtx) return;
    const code = document.getElementById('alInputCode').value.trim() || currentAssetLabelCtx.asset_code;
    const count = Math.max(1, parseInt(currentAssetLabelCtx.qr_count || 1, 10));
    const codes = Array.from({ length: count }, (_, i) => `${code} - ${i + 1}/${count}`);
    renderUnitCodeRows(codes);
});

async function submitAssetLabelChanges(andPrint) {
    if (!currentAssetLabelCtx) return;
    const body = new URLSearchParams();
    body.set('_csrf_token', assetLabelCsrf);
    body.set('asset_code', document.getElementById('alInputCode').value.trim());
    body.set('name', document.getElementById('alInputName').value.trim());
    body.set('floor_area', document.getElementById('alInputLocation').value.trim());
    document.querySelectorAll('#alUnitCodesContainer .al-unit-input').forEach((inp, idx) => {
        body.set(`unit_codes[${idx}]`, inp.value.trim());
    });
    const res = await fetch(currentAssetLabelCtx.save_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: body.toString()
    });
    const data = await res.json();
    if (data && data.success) {
        bootstrap.Modal.getInstance(document.getElementById('assetLabelEditModal'))?.hide();
        if (andPrint) {
            window.open(data.print_url || currentAssetLabelCtx.print_url, '_blank', 'noopener');
        } else {
            window.location.reload();
        }
    } else {
        alert((data && data.message) ? data.message : 'Failed to save label changes.');
    }
}

document.getElementById('btnSaveAssetLabelsOnly')?.addEventListener('click', () => submitAssetLabelChanges(false));
document.getElementById('btnSaveAndPrintAssetLabels')?.addEventListener('click', () => submitAssetLabelChanges(true));
</script>
