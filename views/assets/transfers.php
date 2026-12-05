<?php
// Assets Transfer (Concern-to-Concern Outward) View
$canCreateTransfer = hasPermission('asset_register', 'create') || hasPermission('asset_register', 'edit') || hasPermission('assets', 'edit') || isSuperAdmin();
$canDeleteTransfer = hasPermission('asset_register', 'delete') || hasPermission('asset_register', 'edit') || hasPermission('assets', 'delete') || isSuperAdmin();
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-arrow-left-right text-primary me-2"></i>Assets Transfer (Outward to Concern)</h4>
            <p class="text-muted small mb-0">Transfer machinery and fixed assets to another concern. Assets move to the destination concern's register once received in Inward &rarr; Assets Inward.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= url('assets') ?>" class="btn btn-outline-secondary fw-semibold">
                <i class="bi bi-cpu me-1"></i> Asset Register
            </a>
            <?php if ($canCreateTransfer): ?>
            <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#newAssetTransferModal">
                <i class="bi bi-send me-1"></i> New Asset Transfer
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-semibold text-muted small">Total Transfers</div>
                        <div class="fw-bold text-primary fs-3 mt-1"><?= number_format((int)($metrics['total'] ?? 0)) ?></div>
                    </div>
                    <div class="bg-primary-subtle text-primary revenue-kpi-icon"><i class="bi bi-arrow-left-right fs-4"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-semibold text-muted small">Pending Inward</div>
                        <div class="fw-bold text-warning-emphasis fs-3 mt-1"><?= number_format((int)($metrics['pending'] ?? 0)) ?></div>
                    </div>
                    <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon"><i class="bi bi-hourglass-split fs-4"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-semibold text-muted small">Received by Concern</div>
                        <div class="fw-bold text-success fs-3 mt-1"><?= number_format((int)($metrics['received'] ?? 0)) ?></div>
                    </div>
                    <div class="bg-success-subtle text-success revenue-kpi-icon"><i class="bi bi-check2-circle fs-4"></i></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase fw-semibold text-muted small">Transferred Value</div>
                        <div class="fw-bold text-info-emphasis fs-3 mt-1"><?= formatCurrency((float)($metrics['transferred_value'] ?? 0)) ?></div>
                    </div>
                    <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon"><i class="bi bi-currency-rupee fs-4"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Outgoing Transfers Ledger -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="card-title mb-0 fw-bold"><i class="bi bi-send-check me-2 text-primary"></i>Asset Outward Transfers</h5>
            <div class="input-group input-group-sm" style="max-width: 280px;">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="assetTransfersSearchInput" class="form-control" placeholder="Search transfer #, concern, asset...">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-3">Transfer #</th>
                            <th>Date</th>
                            <th>From Concern</th>
                            <th>To Concern</th>
                            <th>Transferred Assets</th>
                            <th class="text-center">Count</th>
                            <th class="text-end">Book Value</th>
                            <th>Vehicle / Driver</th>
                            <th>Inward Status</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody id="assetTransfersTbody">
                        <?php if (empty($transfers)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-arrow-left-right fs-1 d-block mb-2 text-secondary"></i>
                                No asset transfers created yet.
                                <?php if ($canCreateTransfer): ?>
                                <div class="mt-2">
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newAssetTransferModal">Create First Transfer</button>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($transfers as $tr):
                            $isReceived = ($tr['inward_status'] ?? 'PENDING') === 'RECEIVED';
                            $items = is_array($tr['items'] ?? null) ? $tr['items'] : [];
                            $summaryParts = array_map(static fn($it) => ($it['asset_code'] ?? '') . ' • ' . ($it['asset_name'] ?? ''), $items);
                        ?>
                        <tr class="asset-transfer-row">
                            <td class="ps-3">
                                <div class="fw-bold font-monospace text-primary"><?= e($tr['outward_number']) ?></div>
                                <?php if (!empty($tr['notes'])): ?>
                                    <small class="text-muted"><?= e($tr['notes']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e(date('d M Y', strtotime($tr['outward_date']))) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?= e($tr['source_concern_name']) ?><?= !empty($tr['source_concern_code']) ? ' (' . e($tr['source_concern_code']) . ')' : '' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border">
                                    <?= e($tr['destination_concern_name']) ?><?= !empty($tr['destination_concern_code']) ? ' (' . e($tr['destination_concern_code']) . ')' : '' ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($items)): ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($items as $it): ?>
                                            <span class="badge bg-light text-dark border font-monospace">
                                                <?= e($it['asset_code']) ?> &bull; <?= e($it['asset_name']) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted"><?= (int)($tr['total_assets'] ?? 0) ?> asset(s)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-bold"><?= (int)($tr['total_assets'] ?? 0) ?></td>
                            <td class="text-end fw-semibold"><?= formatCurrency((float)($tr['total_book_value'] ?? 0)) ?></td>
                            <td><?= e(trim(($tr['vehicle_number'] ?? '') . ' ' . ($tr['driver_name'] ?? '')) ?: '—') ?></td>
                            <td>
                                <?php if ($isReceived): ?>
                                    <span class="badge bg-success">RECEIVED</span>
                                    <?php if (!empty($tr['inwarded_at'])): ?>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= e(date('d M Y H:i', strtotime($tr['inwarded_at']))) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">PENDING INWARD</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <button type="button" class="btn btn-sm btn-outline-info" title="View Transfer Details"
                                            data-number="<?= e($tr['outward_number']) ?>"
                                            data-date="<?= e(date('d M Y', strtotime($tr['outward_date']))) ?>"
                                            data-from="<?= e(($tr['source_concern_name'] ?? '') . (!empty($tr['source_concern_code']) ? ' (' . $tr['source_concern_code'] . ')' : '')) ?>"
                                            data-to="<?= e(($tr['destination_concern_name'] ?? '') . (!empty($tr['destination_concern_code']) ? ' (' . $tr['destination_concern_code'] . ')' : '')) ?>"
                                            data-status="<?= $isReceived ? 'RECEIVED' : 'PENDING INWARD' ?>"
                                            data-received-at="<?= !empty($tr['inwarded_at']) ? e(date('d M Y H:i', strtotime($tr['inwarded_at']))) : '—' ?>"
                                            data-vehicle="<?= e($tr['vehicle_number'] ?? '') ?>"
                                            data-driver="<?= e($tr['driver_name'] ?? '') ?>"
                                            data-value="<?= formatCurrency((float)($tr['total_book_value'] ?? 0)) ?>"
                                            data-items="<?= e(implode(' | ', $summaryParts) ?: '—') ?>"
                                            data-notes="<?= e($tr['notes'] ?? '') ?>"
                                            onclick="openAssetTransferViewModal(this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if (!$isReceived && $canDeleteTransfer): ?>
                                    <form method="POST" action="<?= url('assets/transfers/delete/' . $tr['id']) ?>" class="d-inline m-0" onsubmit="return confirm('Cancel pending Asset Transfer <?= e($tr['outward_number']) ?>? Selected assets will be restored to this concern.');">
                                        <?= CSRF::field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancel & Restore Assets">
                                            <i class="bi bi-x-circle"></i>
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

<!-- Modal: New Asset Transfer -->
<div class="modal fade" id="newAssetTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= url('assets/transfers/store') ?>" id="newAssetTransferForm">
                <?= CSRF::field() ?>
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold"><i class="bi bi-send text-primary me-2"></i>New Asset Transfer (Concern Outward)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Destination Concern <span class="text-danger">*</span></label>
                            <select name="destination_concern_id" id="transferDestConcernSelect" class="form-select" required>
                                <option value="">-- Select Destination Concern --</option>
                                <?php foreach ($destConcerns as $dc): ?>
                                    <option value="<?= (int)$dc['id'] ?>">
                                        <?= e($dc['name']) ?><?= !empty($dc['code']) ? ' (' . e($dc['code']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Transferred assets will appear in this concern's Inward &rarr; Assets Inward tab.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Transfer Date</label>
                            <input type="date" name="outward_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Vehicle Number</label>
                            <input type="text" name="vehicle_number" class="form-control" maxlength="60" placeholder="e.g. TN 39 AB 1234">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Driver / Handler Name</label>
                            <input type="text" name="driver_name" class="form-control" maxlength="120" placeholder="Optional">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Transfer Notes / Reason</label>
                            <input type="text" name="notes" class="form-control" maxlength="500" placeholder="Reason for shifting machinery / equipment...">
                        </div>
                    </div>

                    <div class="border rounded p-2 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <label class="form-label fw-bold small mb-0">
                                <i class="bi bi-cpu text-primary me-1"></i>Select Assets to Transfer <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary" id="transferSelectedCountBadge">0 selected</span>
                                <input type="text" id="transferAssetSearch" class="form-control form-control-sm" placeholder="Filter assets..." style="max-width: 190px;">
                            </div>
                        </div>

                        <?php if (empty($transferableAssets)): ?>
                            <div class="text-center text-muted py-4 small">
                                No transferable assets available in the current concern.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive" style="max-height: 290px;">
                                <table class="table table-sm table-hover align-middle mb-0 bg-white">
                                    <thead class="table-light sticky-top small">
                                        <tr>
                                            <th style="width: 36px;"><input type="checkbox" class="form-check-input" id="transferSelectAllChk"></th>
                                            <th>Asset Code</th>
                                            <th>Asset Name</th>
                                            <th>Category</th>
                                            <th>Concern</th>
                                            <th>Status</th>
                                            <th class="text-end">Book Value</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transferAssetPickerTbody">
                                        <?php foreach ($transferableAssets as $ta): ?>
                                        <tr class="transfer-picker-row" data-concern-id="<?= (int)($ta['concern_id'] ?? 1) ?>">
                                            <td>
                                                <input type="checkbox" class="form-check-input js-transfer-asset-chk" name="asset_ids[]" value="<?= (int)$ta['id'] ?>">
                                            </td>
                                            <td class="font-monospace fw-semibold text-primary small"><?= e($ta['asset_code']) ?></td>
                                            <td>
                                                <div class="fw-semibold small"><?= e($ta['name']) ?></div>
                                                <?php if (!empty($ta['serial_number'])): ?>
                                                    <div class="text-muted" style="font-size: 11px;">SN: <?= e($ta['serial_number']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-muted"><?= e($ta['category_name'] ?? '—') ?></td>
                                            <td class="small"><?= renderConcernBadge($ta) ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= e($ta['status']) ?></span></td>
                                            <td class="text-end small fw-semibold"><?= formatCurrency((float)($ta['current_book_value'] ?? 0)) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary fw-semibold" <?= empty($transferableAssets) ? 'disabled' : '' ?>>
                        <i class="bi bi-send me-1"></i> Dispatch Asset Transfer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: View Asset Transfer -->
<div class="modal fade" id="assetTransferViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="atViewTitle">Asset Transfer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="row g-2 mb-2">
                    <div class="col-6"><strong>Transfer Date:</strong> <span id="atViewDate">—</span></div>
                    <div class="col-6"><strong>Status:</strong> <span id="atViewStatus">—</span></div>
                    <div class="col-6"><strong>From Concern:</strong> <span id="atViewFrom">—</span></div>
                    <div class="col-6"><strong>To Concern:</strong> <span id="atViewTo">—</span></div>
                    <div class="col-6"><strong>Book Value:</strong> <span id="atViewValue">—</span></div>
                    <div class="col-6"><strong>Received At:</strong> <span id="atViewReceivedAt">—</span></div>
                    <div class="col-12"><strong>Vehicle / Driver:</strong> <span id="atViewVehicle">—</span></div>
                    <div class="col-12"><strong>Notes:</strong> <span id="atViewNotes">—</span></div>
                </div>
                <div class="border rounded p-2 bg-light">
                    <div class="fw-semibold mb-1">Transferred Asset(s)</div>
                    <div id="atViewItems" class="font-monospace"></div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('assetTransfersSearchInput');
    const tbody = document.getElementById('assetTransfersTbody');
    searchInput?.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        tbody?.querySelectorAll('tr.asset-transfer-row').forEach(tr => {
            tr.style.display = (!q || (tr.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
        });
    });

    const pickerSearch = document.getElementById('transferAssetSearch');
    const pickerTbody = document.getElementById('transferAssetPickerTbody');
    const selectAllChk = document.getElementById('transferSelectAllChk');
    const countBadge = document.getElementById('transferSelectedCountBadge');

    const updateSelectedCount = () => {
        const checked = document.querySelectorAll('.js-transfer-asset-chk:checked').length;
        if (countBadge) countBadge.textContent = checked + ' selected';
    };

    pickerSearch?.addEventListener('input', () => {
        const q = pickerSearch.value.trim().toLowerCase();
        pickerTbody?.querySelectorAll('tr.transfer-picker-row').forEach(tr => {
            tr.style.display = (!q || (tr.textContent || '').toLowerCase().includes(q)) ? '' : 'none';
        });
    });

    selectAllChk?.addEventListener('change', () => {
        pickerTbody?.querySelectorAll('tr.transfer-picker-row').forEach(tr => {
            if (tr.style.display === 'none') return;
            const chk = tr.querySelector('.js-transfer-asset-chk');
            if (chk) chk.checked = selectAllChk.checked;
        });
        updateSelectedCount();
    });

    pickerTbody?.addEventListener('change', (e) => {
        if (e.target.classList?.contains('js-transfer-asset-chk')) {
            updateSelectedCount();
        }
    });

    document.getElementById('newAssetTransferForm')?.addEventListener('submit', (e) => {
        if (!document.querySelector('.js-transfer-asset-chk:checked')) {
            e.preventDefault();
            alert('Please select at least one asset to transfer.');
        }
    });
});

function openAssetTransferViewModal(btn) {
    if (!btn) return;
    document.getElementById('atViewTitle').textContent = 'Asset Transfer — ' + (btn.dataset.number || '');
    document.getElementById('atViewDate').textContent = btn.dataset.date || '—';
    document.getElementById('atViewStatus').textContent = btn.dataset.status || 'PENDING';
    document.getElementById('atViewFrom').textContent = btn.dataset.from || '—';
    document.getElementById('atViewTo').textContent = btn.dataset.to || '—';
    document.getElementById('atViewValue').textContent = btn.dataset.value || '—';
    document.getElementById('atViewReceivedAt').textContent = btn.dataset.receivedAt || '—';
    document.getElementById('atViewVehicle').textContent = [btn.dataset.vehicle, btn.dataset.driver].filter(Boolean).join(' / ') || '—';
    document.getElementById('atViewNotes').textContent = btn.dataset.notes || '—';
    document.getElementById('atViewItems').textContent = btn.dataset.items || '—';
    const modalEl = document.getElementById('assetTransferViewModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}
</script>
