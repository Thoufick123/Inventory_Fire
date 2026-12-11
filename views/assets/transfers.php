<?php
// Assets Transfer (Concern-to-Concern Outward) View
$canCreateTransfer = hasPermission('asset_transfers', 'create') || hasPermission('asset_transfers', 'edit') || hasPermission('asset_register', 'create') || hasPermission('asset_register', 'edit') || hasPermission('assets', 'edit') || isSuperAdmin();
$canDeleteTransfer = hasPermission('asset_transfers', 'delete') || hasPermission('asset_transfers', 'edit') || hasPermission('asset_register', 'delete') || hasPermission('asset_register', 'edit') || hasPermission('assets', 'delete') || isSuperAdmin();
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-arrow-left-right text-primary me-2"></i>Assets Transfer (Outward to Concern)</h4>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canCreateTransfer): ?>
            <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#newAssetTransferModal">
                <i class="bi bi-send me-1"></i> New Assets Outward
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
                                No assets outward records created yet.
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
                                    <?php if (!$isReceived && (hasPermission('asset_register', 'edit') || hasPermission('assets', 'edit') || isSuperAdmin())): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" title="Edit Outward Details"
                                            data-id="<?= (int)$tr['id'] ?>"
                                            data-number="<?= e($tr['outward_number']) ?>"
                                            data-date="<?= e($tr['outward_date']) ?>"
                                            data-vehicle="<?= e($tr['vehicle_number'] ?? '') ?>"
                                            data-driver="<?= e($tr['driver_name'] ?? '') ?>"
                                            data-notes="<?= e($tr['notes'] ?? '') ?>"
                                            onclick="openAssetTransferEditModal(this)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php endif; ?>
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
                    <h5 class="modal-title fw-bold"><i class="bi bi-send text-primary me-2"></i>New Assets Outward (Concern Outward)</h5>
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
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="badge bg-primary" id="transferSelectedCountBadge">0 selected</span>
                                <?php if ($canCreateTransfer): ?>
                                <div class="input-group input-group-sm" style="max-width: 300px;">
                                    <input type="text" id="transferAssetQrInput" class="form-control font-monospace" placeholder="Scan QR / enter asset code" autocomplete="off">
                                    <button type="button" class="btn btn-primary" id="transferAssetQrLookupBtn">
                                        <i class="bi bi-upc-scan me-1"></i>Find / Add
                                    </button>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="transferQrCameraBtn">
                                    <i class="bi bi-camera me-1"></i>Scan QR
                                </button>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnOpenAssetStockModal" data-bs-toggle="modal" data-bs-target="#assetStockPickerModal">
                                    <i class="bi bi-boxes me-1"></i>Stock
                                </button>
                                <?php endif; ?>
                                <input type="text" id="transferAssetSearch" class="form-control form-control-sm" placeholder="Filter assets..." style="max-width: 190px;">
                            </div>
                        </div>

                        <?php if ($canCreateTransfer): ?>
                        <div id="transferQrCameraPanel" class="d-none mb-2">
                            <div id="transferQrReader" class="mx-auto" style="max-width: 420px;"></div>
                        </div>
                        <?php endif; ?>
                        <div id="transferQrFeedback" class="small text-muted mb-2" role="status" aria-live="polite"></div>
                        <div id="transferNoAssetsMessage" class="text-center text-muted py-4 small">
                            <?= $canCreateTransfer ? 'Click <strong>Stock</strong> or scan an asset QR code to pick assets for outward.' : 'No transferable assets available in the current concern.' ?>
                        </div>
                        <div id="transferAssetTableContainer" class="table-responsive d-none" style="max-height: 290px;">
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
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary fw-semibold" <?= empty($transferableAssets) ? 'disabled' : '' ?>>
                        <i class="bi bi-send me-1"></i> Dispatch Assets Outward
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
                <div class="border rounded p-2 bg-light d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="fw-semibold mb-1">Transferred Asset(s)</div>
                        <div id="atViewItems" class="font-monospace"></div>
                    </div>
                    <div id="atViewQrBox" class="p-1 bg-white border rounded flex-shrink-0"></div>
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
    const pickerTable = document.getElementById('transferAssetTableContainer');
    const emptyState = document.getElementById('transferNoAssetsMessage');
    const transferSubmit = document.querySelector('#newAssetTransferForm button[type="submit"]');
    const qrInput = document.getElementById('transferAssetQrInput');
    const qrLookupButton = document.getElementById('transferAssetQrLookupBtn');
    const qrFeedback = document.getElementById('transferQrFeedback');
    const cameraButton = document.getElementById('transferQrCameraBtn');
    const cameraPanel = document.getElementById('transferQrCameraPanel');
    const transferModal = document.getElementById('newAssetTransferModal');
    const transferAssetLookupUrl = <?= json_encode(url('api/assets/transfers/lookup-qr')) ?>;
    let transferQrScanner = null;
    let transferQrLookupBusy = false;

    const updateSelectedCount = () => {
        const checked = pickerTbody?.querySelectorAll('.js-transfer-asset-chk:checked').length || 0;
        if (countBadge) countBadge.textContent = checked + ' selected';
        if (transferSubmit) transferSubmit.disabled = checked === 0;
    };

    const setQrFeedback = (message, type = 'muted') => {
        if (!qrFeedback) return;
        qrFeedback.className = 'small mb-2 text-' + type;
        qrFeedback.textContent = message;
    };

    const formatBookValue = (value) => '₹' + (Number(value) || 0).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const addScannedAssetRow = (asset) => {
        if (!pickerTbody) return null;
        const row = document.createElement('tr');
        row.className = 'transfer-picker-row';
        row.dataset.concernId = String(asset.concern_id || '');

        const checkCell = document.createElement('td');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.className = 'form-check-input js-transfer-asset-chk';
        checkbox.name = 'asset_ids[]';
        checkbox.value = String(asset.id);
        checkbox.checked = true;
        checkCell.appendChild(checkbox);

        const codeCell = document.createElement('td');
        codeCell.className = 'font-monospace fw-semibold text-primary small';
        codeCell.textContent = asset.asset_code || '';
        if (asset.qr_type === 'VARIANT_ID' && asset.barcode_qr) {
            const qrId = document.createElement('div');
            qrId.className = 'text-muted';
            qrId.style.fontSize = '11px';
            qrId.textContent = 'QR: ' + asset.barcode_qr;
            codeCell.appendChild(qrId);
        }

        const nameCell = document.createElement('td');
        const name = document.createElement('div');
        name.className = 'fw-semibold small';
        name.textContent = asset.name || '';
        nameCell.appendChild(name);
        if (asset.serial_number) {
            const serial = document.createElement('div');
            serial.className = 'text-muted';
            serial.style.fontSize = '11px';
            serial.textContent = 'SN: ' + asset.serial_number;
            nameCell.appendChild(serial);
        }
        const attributes = [asset.color_name, asset.design_name, asset.size_name].filter(Boolean);
        if (attributes.length) {
            const attributesLine = document.createElement('div');
            attributesLine.className = 'text-muted';
            attributesLine.style.fontSize = '11px';
            attributesLine.textContent = attributes.join(' / ');
            nameCell.appendChild(attributesLine);
        }
        if (asset.view_url) {
            const detailLink = document.createElement('a');
            detailLink.href = asset.view_url;
            detailLink.className = 'small';
            detailLink.textContent = 'Open asset details';
            nameCell.appendChild(detailLink);
        }

        const categoryCell = document.createElement('td');
        categoryCell.className = 'small text-muted';
        categoryCell.textContent = asset.category_name || '—';

        const concernCell = document.createElement('td');
        concernCell.className = 'small';
        concernCell.textContent = asset.concern_name || 'Current Concern';

        const statusCell = document.createElement('td');
        const status = document.createElement('span');
        status.className = 'badge bg-light text-dark border';
        status.textContent = asset.status || 'IN_USE';
        statusCell.appendChild(status);

        const valueCell = document.createElement('td');
        valueCell.className = 'text-end small fw-semibold';
        valueCell.textContent = formatBookValue(asset.current_book_value);

        row.append(checkCell, codeCell, nameCell, categoryCell, concernCell, statusCell, valueCell);
        pickerTbody.appendChild(row);
        if (pickerTable) pickerTable.classList.remove('d-none');
        if (emptyState) emptyState.classList.add('d-none');
        return checkbox;
    };

    const findAndAddTransferAsset = async (rawCode) => {
        const code = String(rawCode || '').trim();
        if (!code) {
            setQrFeedback('Scan a QR code or enter an asset code first.', 'danger');
            return;
        }
        if (transferQrLookupBusy) return;
        transferQrLookupBusy = true;
        if (qrLookupButton) qrLookupButton.disabled = true;
        setQrFeedback('Looking up asset...', 'muted');
        try {
            const params = new URLSearchParams({ code: code });
            const response = await fetch(transferAssetLookupUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success || !result.asset) {
                throw new Error(result.message || 'Asset lookup failed.');
            }

            const asset = result.asset;
            const existing = pickerTbody?.querySelector('.js-transfer-asset-chk[value="' + Number(asset.id) + '"]');
            const checkbox = existing || addScannedAssetRow(asset);
            if (!checkbox) {
                throw new Error('The transfer asset picker is unavailable.');
            }
            const alreadySelected = checkbox.checked;
            checkbox.checked = true;
            const row = checkbox.closest('tr');
            if (row) row.style.display = '';
            if (pickerSearch) {
                pickerSearch.value = '';
                pickerTbody.querySelectorAll('tr.transfer-picker-row').forEach(assetRow => {
                    assetRow.style.display = '';
                });
            }
            updateSelectedCount();
            setQrFeedback(
                alreadySelected
                    ? (asset.asset_code + ' is already selected.')
                    : (asset.asset_code + ' added to this transfer.'),
                'success'
            );
            if (qrInput) {
                qrInput.value = '';
                qrInput.focus();
            }
        } catch (error) {
            setQrFeedback(error.message || 'Could not look up this asset.', 'danger');
        } finally {
            transferQrLookupBusy = false;
            if (qrLookupButton) qrLookupButton.disabled = false;
        }
    };

    const stopTransferQrCamera = async () => {
        if (transferQrScanner) {
            try {
                if (transferQrScanner.isScanning) await transferQrScanner.stop();
                await transferQrScanner.clear();
            } catch (error) {
                console.error('Unable to stop transfer QR camera:', error);
            }
            transferQrScanner = null;
        }
        if (cameraPanel) cameraPanel.classList.add('d-none');
        if (cameraButton) cameraButton.innerHTML = '<i class="bi bi-camera me-1"></i>Scan QR';
    };

    const startTransferQrCamera = async () => {
        if (typeof Html5Qrcode === 'undefined') {
            setQrFeedback('QR camera is unavailable. Use the scan input to enter the asset code.', 'danger');
            return;
        }
        if (!cameraPanel) return;

        cameraPanel.classList.remove('d-none');
        setQrFeedback('Opening camera...', 'muted');
        try {
            transferQrScanner = new Html5Qrcode('transferQrReader');
            const cameras = await Html5Qrcode.getCameras();
            if (!cameras || cameras.length === 0) {
                throw new Error('No camera was found. Use the scan input to enter the asset code.');
            }
            const camera = cameras.find(device => /back|rear|environment/i.test(device.label || '')) || cameras[0];
            await transferQrScanner.start(
                camera.id,
                { fps: 10, qrbox: { width: 220, height: 220 } },
                async decodedText => {
                    if (qrInput) qrInput.value = decodedText.trim();
                    await stopTransferQrCamera();
                    await findAndAddTransferAsset(decodedText);
                },
                () => {}
            );
            if (cameraButton) cameraButton.innerHTML = '<i class="bi bi-stop-circle me-1"></i>Stop camera';
            setQrFeedback('Point the camera at an asset QR label.', 'muted');
        } catch (error) {
            await stopTransferQrCamera();
            setQrFeedback(error.message || 'Unable to start the QR camera.', 'danger');
        }
    };

    qrLookupButton?.addEventListener('click', () => findAndAddTransferAsset(qrInput?.value));
    qrInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            findAndAddTransferAsset(qrInput.value);
        }
    });
    cameraButton?.addEventListener('click', () => {
        if (transferQrScanner && transferQrScanner.isScanning) {
            stopTransferQrCamera();
        } else {
            startTransferQrCamera();
        }
    });
    transferModal?.addEventListener('hidden.bs.modal', stopTransferQrCamera);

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
    updateSelectedCount();
});

function openAssetTransferViewModal(btn) {
    if (!btn) return;
    document.getElementById('atViewTitle').textContent = 'Assets Outward — ' + (btn.dataset.number || '');
    document.getElementById('atViewDate').textContent = btn.dataset.date || '—';
    document.getElementById('atViewStatus').textContent = btn.dataset.status || 'PENDING';
    document.getElementById('atViewFrom').textContent = btn.dataset.from || '—';
    document.getElementById('atViewTo').textContent = btn.dataset.to || '—';
    document.getElementById('atViewValue').textContent = btn.dataset.value || '—';
    document.getElementById('atViewReceivedAt').textContent = btn.dataset.receivedAt || '—';
    document.getElementById('atViewVehicle').textContent = [btn.dataset.vehicle, btn.dataset.driver].filter(Boolean).join(' / ') || '—';
    document.getElementById('atViewNotes').textContent = btn.dataset.notes || '—';
    document.getElementById('atViewItems').textContent = btn.dataset.items || '—';
    const qrBox = document.getElementById('atViewQrBox');
    if (qrBox) {
        qrBox.innerHTML = '';
        if (typeof QRCode !== 'undefined' && btn.dataset.number) {
            new QRCode(qrBox, { text: btn.dataset.number, width: 76, height: 76 });
        }
    }
    const modalEl = document.getElementById('assetTransferViewModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}
</script>

<!-- Modal: Asset Stock Picker -->
<div class="modal fade" id="assetStockPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-boxes text-primary me-2"></i>Select Assets from Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control border-start-0" id="assetStockSearchInput" placeholder="Search by asset code, name, category, serial #...">
                </div>
                <div class="table-responsive border rounded" style="max-height: 380px; overflow-y: auto;">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-light sticky-top small">
                            <tr>
                                <th style="width: 36px;"><input type="checkbox" class="form-check-input" id="assetStockSelectAll"></th>
                                <th>Asset Code</th>
                                <th>Asset Name</th>
                                <th>Category</th>
                                <th>Concern</th>
                                <th>Status</th>
                                <th class="text-end">Book Value</th>
                            </tr>
                        </thead>
                        <tbody id="assetStockPickerBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between align-items-center">
                <span class="small fw-semibold text-muted" id="assetStockPickedCount">0 selected</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm fw-semibold px-4" id="btnAssetStockDone">
                        <i class="bi bi-check2-circle me-1"></i>Done
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const stockModalEl = document.getElementById('assetStockPickerModal');
    const stockBody = document.getElementById('assetStockPickerBody');
    const stockSearch = document.getElementById('assetStockSearchInput');
    const stockSelectAll = document.getElementById('assetStockSelectAll');
    const stockCountEl = document.getElementById('assetStockPickedCount');
    const stockDoneBtn = document.getElementById('btnAssetStockDone');
    const mainTbody = document.getElementById('transferAssetPickerTbody');
    const mainContainer = document.getElementById('transferAssetTableContainer');
    const mainEmpty = document.getElementById('transferNoAssetsMessage');
    if (!stockModalEl || !stockBody || !mainTbody) return;

    function updateStockCount() {
        const cnt = stockBody.querySelectorAll('.ast-stock-chk:checked').length;
        if (stockCountEl) stockCountEl.textContent = `${cnt} selected`;
    }

    function renderStockPickerRows() {
        const q = (stockSearch ? stockSearch.value : '').trim().toLowerCase();
        const sourceRows = Array.from(mainTbody.querySelectorAll('.transfer-picker-row'));
        const rows = sourceRows.filter(tr => !q || (tr.textContent || '').toLowerCase().includes(q));
        if (!rows.length) {
            stockBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No matching assets found.</td></tr>';
            updateStockCount();
            return;
        }
        stockBody.innerHTML = rows.map(tr => {
            const chk = tr.querySelector('.js-transfer-asset-chk');
            const id = chk ? chk.value : '';
            const isChecked = chk && chk.checked;
            const cells = Array.from(tr.children).slice(1).map(td => td.outerHTML).join('');
            return `<tr><td><input type="checkbox" class="form-check-input ast-stock-chk" value="${id}" ${isChecked ? 'checked' : ''}></td>${cells}</tr>`;
        }).join('');
        updateStockCount();
    }

    stockModalEl.addEventListener('shown.bs.modal', () => {
        if (stockSelectAll) stockSelectAll.checked = false;
        if (stockSearch) stockSearch.value = '';
        renderStockPickerRows();
    });
    stockSearch?.addEventListener('input', renderStockPickerRows);
    stockSelectAll?.addEventListener('change', () => {
        stockBody.querySelectorAll('.ast-stock-chk').forEach(c => { c.checked = stockSelectAll.checked; });
        updateStockCount();
    });
    stockBody.addEventListener('change', e => {
        if (e.target.classList.contains('ast-stock-chk')) updateStockCount();
    });

    stockDoneBtn?.addEventListener('click', () => {
        const pickedIds = new Set(Array.from(stockBody.querySelectorAll('.ast-stock-chk:checked')).map(c => c.value));
        let anyChecked = false;
        mainTbody.querySelectorAll('.transfer-picker-row').forEach(tr => {
            const chk = tr.querySelector('.js-transfer-asset-chk');
            if (!chk) return;
            const checked = pickedIds.has(chk.value);
            chk.checked = checked;
            tr.style.display = checked ? '' : 'none';
            if (checked) anyChecked = true;
            chk.dispatchEvent(new Event('change', { bubbles: true }));
        });
        if (mainContainer) mainContainer.classList.toggle('d-none', !anyChecked);
        if (mainEmpty) mainEmpty.classList.toggle('d-none', anyChecked);
        bootstrap.Modal.getInstance(stockModalEl)?.hide();
    });
})();
</script>

<!-- Modal: Edit Assets Outward -->
<div class="modal fade" id="assetTransferEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="atEditForm" action="" class="modal-content border-0 shadow">
            <?= CSRF::field() ?>
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="atEditTitle">Edit Assets Outward</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Transfer Date</label>
                    <input type="date" name="outward_date" id="atEditDate" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Vehicle Number</label>
                    <input type="text" name="vehicle_number" id="atEditVehicle" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Driver / Handler Name</label>
                    <input type="text" name="driver_name" id="atEditDriver" class="form-control form-control-sm">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Notes / Reason</label>
                    <textarea name="notes" id="atEditNotes" class="form-control form-control-sm" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<script src="<?= asset('js/qrcode.min.js') ?>"></script>
<script>
function openAssetTransferEditModal(btn) {
    if (!btn) return;
    document.getElementById('atEditTitle').textContent = 'Edit Assets Outward — ' + (btn.dataset.number || '');
    document.getElementById('atEditForm').action = '<?= url('assets/transfers/update/') ?>' + (btn.dataset.id || '');
    document.getElementById('atEditDate').value = btn.dataset.date || '';
    document.getElementById('atEditVehicle').value = btn.dataset.vehicle || '';
    document.getElementById('atEditDriver').value = btn.dataset.driver || '';
    document.getElementById('atEditNotes').value = btn.dataset.notes || '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('assetTransferEditModal')).show();
}
</script>
