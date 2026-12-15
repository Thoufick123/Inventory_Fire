<!-- ========================================================================= -->
<!-- UNIVERSAL QR & BARCODE STATUS FINDER MODAL                                 -->
<!-- ========================================================================= -->
<div class="modal fade" id="qrStatusFinderModal" tabindex="-1" aria-labelledby="qrStatusFinderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0">
            <!-- Modal Header -->
            <div class="modal-header bg-dark text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-2 bg-primary rounded-3 text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-qr-code-scan fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="qrStatusFinderModalLabel">Universal QR Status Finder</h5>
                        <small class="text-white-50">Instant full lifecycle &amp; current location tracker across all inventory modules</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-4">
                <!-- Search & Scanner Input Bar -->
                <div class="card border bg-light shadow-sm mb-4">
                    <div class="card-body p-3">
                        <label for="qrFinderInput" class="form-label fw-bold text-dark small text-uppercase mb-2">
                            <i class="bi bi-upc-scan me-1 text-primary"></i> Scan or Enter Any QR Code / Barcode / Number
                        </label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" id="qrFinderInput" class="form-control border-start-0 font-monospace fs-6" placeholder="e.g. AST-PRD-0001, FB112601, MSF112606, BAT-..., CUT-..., PP-..." autocomplete="off">
                            <button class="btn btn-primary px-4 fw-semibold d-flex align-items-center gap-1.5" type="button" id="btnTraceQr" onclick="runQrStatusFinder()">
                                <i class="bi bi-geo-alt-fill"></i>
                                <span>Trace Status</span>
                            </button>
                            <button class="btn btn-outline-secondary px-3" type="button" id="btnClearQrFinder" onclick="clearQrFinder()" title="Clear">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>Supports: Equipment &amp; Assets (AST-...), Fabric Roll labels, QC garment tags, Warehouse QRs, Batches, Invoices &amp; Damages.
                            </small>
                            <button type="button" class="btn btn-sm btn-outline-dark d-inline-flex align-items-center gap-1 py-0 px-2" id="btnToggleCameraScanner" onclick="toggleCameraScanner()">
                                <i class="bi bi-camera me-1"></i><span id="cameraToggleText">Scan with Camera</span>
                            </button>
                        </div>
                        
                        <!-- Camera Scanner Container (Hidden by default) -->
                        <div id="qrCameraScannerContainer" class="mt-3 text-center border rounded p-2 bg-white" style="display: none;">
                            <div id="qrInteractiveScanner" style="max-width: 400px; margin: 0 auto;"></div>
                            <small class="text-muted d-block mt-2">Position the barcode / QR code in front of your camera</small>
                        </div>
                    </div>
                </div>

                <!-- Status / Error Notification Box -->
                <div id="qrFinderFeedback" class="alert d-none py-2 px-3 mb-3 small" role="alert"></div>

                <!-- Spinner / Loading State -->
                <div id="qrFinderLoading" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">Scanning Inventory Ecosystem…</h6>
                    <p class="text-muted small mb-0">Searching Raw Materials, Cutting, QC, Batches, Outwards, Warehouse Stock, Damages and Billing records.</p>
                </div>

                <!-- Empty Initial State -->
                <div id="qrFinderEmpty" class="text-center py-5 text-muted">
                    <div class="p-3 bg-light rounded-circle d-inline-flex mb-3">
                        <i class="bi bi-compass fs-1 text-primary"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">Ready to Find Item Status</h6>
                    <p class="small text-muted mb-0" style="max-width: 420px; margin: 0 auto;">
                        Scan any sticker with a barcode reader or type the identifier above to reveal where this item physically is right now and its complete historical journey.
                    </p>
                </div>

                <!-- Results Display Container (Hidden until scanned) -->
                <div id="qrFinderResults" class="d-none">
                    <!-- 1. Hero Summary Card (Current Location & Status) -->
                    <div class="card border-0 shadow-sm mb-4 text-white overflow-hidden" id="qrHeroCard" style="background: linear-gradient(135deg, #1e293b, #0f172a);">
                        <div class="card-body p-4 position-relative">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <span class="badge bg-light text-dark font-monospace px-2.5 py-1 mb-2" id="qrBadgeCode">CODE-12345</span>
                                    <span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25 ms-1" id="qrBadgeType">Item Type</span>
                                    <span class="badge bg-info text-dark ms-1 d-none" id="qrBadgeHsn">HSN: —</span>
                                    <h4 class="fw-bold text-white mb-1" id="qrItemTitle">Item Title</h4>
                                </div>
                                <div class="text-end">
                                    <span class="badge px-3 py-2 fs-7 fw-bold" id="qrStatusBadge">STATUS</span>
                                </div>
                            </div>

                            <!-- Current Physical / System Location Callout -->
                            <div class="p-3 rounded-3 mt-3 d-flex align-items-center gap-3" style="background: rgba(255,255,255,0.08); border-left: 4px solid #38bdf8;">
                                <div class="fs-2 text-info">
                                    <i class="bi bi-geo-alt-fill"></i>
                                </div>
                                <div>
                                    <span class="text-uppercase text-white-50 small fw-bold d-block">Current Physical &amp; System Location</span>
                                    <div class="fs-6 fw-bold text-white" id="qrCurrentLocation">Facility Location</div>
                                </div>
                            </div>

                            <!-- Quick Summary Strip (Live Stock, MRP, Disc, Sold) -->
                            <div class="row g-2 mt-2 d-none" id="qrSummaryStrip"></div>
                        </div>
                    </div>

                    <!-- 1B. Live Stock by Location & Batch Lot Dates -->
                    <div class="card border shadow-sm mb-4 d-none" id="qrLocationsCard">
                        <div class="card-header bg-white py-2.5 px-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold small text-uppercase text-secondary">
                                <i class="bi bi-boxes me-1 text-success"></i> Live Stock Locations &amp; Lot Dates
                            </h6>
                            <span class="badge bg-success-subtle text-success border border-success-subtle" id="qrLocationsCount">0</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-3" id="qrLocationsBody"></div>
                        </div>
                    </div>

                    <!-- 2. Item Specifications & Metrics Cards -->
                    <div class="card border shadow-sm mb-4">
                        <div class="card-header bg-white py-2.5 px-3">
                            <h6 class="mb-0 fw-bold small text-uppercase text-secondary">
                                <i class="bi bi-info-circle me-1 text-primary"></i> Scanned Item Attributes
                            </h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2" id="qrAttributesGrid">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </div>
                    </div>

                    <!-- 2B. Customer Purchase Log -->
                    <div class="card border shadow-sm mb-4" id="qrCustomerSalesCard">
                        <div class="card-header bg-white py-2.5 px-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold small text-uppercase text-secondary">
                                <i class="bi bi-people-fill me-1 text-primary"></i> Customer Purchase Log
                            </h6>
                            <span class="badge bg-dark" id="qrCustomerSalesCount">0 Invoices</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" id="qrCustomerSalesBody">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </div>
                    </div>

                    <!-- 3. Lifecycle History Timeline -->
                    <div class="card border shadow-sm">
                        <div class="card-header bg-white py-2.5 px-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold small text-uppercase text-secondary">
                                <i class="bi bi-clock-history me-1 text-primary"></i> Complete Lifecycle History &amp; Movement Timeline
                            </h6>
                            <span class="badge bg-secondary" id="qrTimelineCount">0 Steps</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="qr-timeline position-relative" id="qrTimelineContainer">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted"><i class="bi bi-shield-check me-1 text-success"></i>Live database synchronization enabled</small>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <div id="qrFinderExportActions" class="d-none d-flex align-items-center gap-2">
                        <a href="#" id="qrExportCsvBtn" class="btn btn-sm btn-success fw-semibold px-3">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
                        </a>
                        <a href="#" id="qrExportPdfBtn" target="_blank" class="btn btn-sm btn-primary fw-semibold px-3">
                            <i class="bi bi-printer me-1"></i> Export / Print PDF
                        </a>
                        <button type="button" id="qrPrintLabelBtn" class="btn btn-sm btn-dark fw-semibold px-3">
                            <i class="bi bi-qr-code me-1"></i> Print QR Label
                        </button>
                    </div>
                    <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- DEDICATED POP ALERT BOX MODAL (WHEN QR IS NOT IN INVENTORY SECTIONS)       -->
<!-- ========================================================================= -->
<div class="modal fade" id="qrNotFoundAlertModal" tabindex="-1" aria-labelledby="qrNotFoundAlertModalLabel" aria-hidden="true" style="z-index: 1080;">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg text-center p-3" style="border-radius: 18px;">
            <div class="modal-body p-3">
                <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex mb-3">
                    <i class="bi bi-exclamation-octagon-fill fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1" id="qrNotFoundAlertModalLabel">Not in Inventory!</h5>
                <div class="badge bg-danger-subtle text-danger border border-danger-subtle font-monospace px-2.5 py-1 mb-2 fs-7" id="qrNotFoundAlertCode">AST-0000</div>
                <p class="text-secondary small mb-3" id="qrNotFoundAlertMsg" style="line-height: 1.45;">
                    This QR code is not in any inventory sections.
                </p>
                <button type="button" class="btn btn-danger btn-sm px-4 fw-semibold w-100 rounded-pill shadow-sm" data-bs-dismiss="modal">
                    <i class="bi bi-check-lg me-1"></i> Understood
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* QR Finder Timeline Styling */
.qr-timeline {
    position: relative;
    padding-left: 32px;
}
.qr-timeline::before {
    content: '';
    position: absolute;
    top: 10px;
    bottom: 10px;
    left: 14px;
    width: 2px;
    background: #e2e8f0;
}
.qr-timeline-item {
    position: relative;
    margin-bottom: 24px;
}
.qr-timeline-item:last-child {
    margin-bottom: 0;
}
.qr-timeline-icon {
    position: absolute;
    left: -32px;
    top: 0;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    border: 2px solid #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
.qr-timeline-content {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 16px;
    transition: background 0.15s ease-in-out;
}
.qr-timeline-content:hover {
    background: #f1f5f9;
}
</style>

<script>
let html5QrScannerInstance = null;
let cameraScannerActive = false;

document.addEventListener('DOMContentLoaded', () => {
    const qrModal = document.getElementById('qrStatusFinderModal');
    const qrInput = document.getElementById('qrFinderInput');

    if (qrModal && qrInput) {
        qrModal.addEventListener('shown.bs.modal', () => {
            qrInput.focus();
            qrInput.select();
        });

        qrModal.addEventListener('hidden.bs.modal', () => {
            stopCameraScanner();
        });

        qrInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                runQrStatusFinder();
            }
        });
    }
});

function clearQrFinder() {
    const qrInput = document.getElementById('qrFinderInput');
    if (qrInput) {
        qrInput.value = '';
        qrInput.focus();
    }
    document.getElementById('qrFinderResults').classList.add('d-none');
    document.getElementById('qrFinderLoading').classList.add('d-none');
    document.getElementById('qrFinderEmpty').classList.remove('d-none');
    hideQrFeedback();
}

function showQrFeedback(msg, isError = false) {
    const fb = document.getElementById('qrFinderFeedback');
    if (!fb) return;
    fb.className = `alert ${isError ? 'alert-danger' : 'alert-success'} py-2 px-3 mb-3 small d-flex align-items-center gap-2`;
    fb.innerHTML = `<i class="bi bi-${isError ? 'exclamation-circle-fill' : 'check-circle-fill'}"></i><span>${msg}</span>`;
    fb.classList.remove('d-none');
}

function hideQrFeedback() {
    const fb = document.getElementById('qrFinderFeedback');
    if (fb) fb.classList.add('d-none');
}

function runQrStatusFinder() {
    const qrInput = document.getElementById('qrFinderInput');
    const code = qrInput ? qrInput.value.trim() : '';

    if (!code) {
        showQrFeedback('Please enter or scan a QR code / barcode first.', true);
        if (qrInput) qrInput.focus();
        return;
    }

    hideQrFeedback();
    document.getElementById('qrFinderEmpty').classList.add('d-none');
    document.getElementById('qrFinderResults').classList.add('d-none');
    const expBox = document.getElementById('qrFinderExportActions');
    if (expBox) expBox.classList.add('d-none');
    document.getElementById('qrFinderLoading').classList.remove('d-none');

    fetch('<?= url('api/qr/status-finder') ?>?code=' + encodeURIComponent(code))
        .then(async response => {
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'No inventory record matches this QR code.');
            }
            return data;
        })
        .then(data => {
            renderQrFinderResults(data);
        })
        .catch(err => {
            document.getElementById('qrFinderLoading').classList.add('d-none');
            document.getElementById('qrFinderEmpty').classList.remove('d-none');
            const notFoundMsg = err.message || `This QR code (${code}) is not in any inventory sections.`;
            showQrFeedback(notFoundMsg, true);
            showQrNotFoundPopup(code, notFoundMsg);
        });
}

function showQrNotFoundPopup(code, customMsg = null) {
    const cleanMsg = customMsg || `This QR code (${code}) is not in any inventory sections.`;

    // 1. Toast Notification if App helper is available
    if (typeof App !== 'undefined' && typeof App.toast === 'function') {
        App.toast(cleanMsg, 'error');
    }

    // 2. SweetAlert2 if available
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: 'Not in Inventory',
            text: cleanMsg,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'OK'
        });
        return;
    }

    // 3. Dedicated Pop Alert Box Modal
    const alertModalEl = document.getElementById('qrNotFoundAlertModal');
    if (alertModalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const codeBadge = document.getElementById('qrNotFoundAlertCode');
        const textMsg = document.getElementById('qrNotFoundAlertMsg');
        if (codeBadge) codeBadge.textContent = code;
        if (textMsg) textMsg.textContent = cleanMsg;
        const alertModal = bootstrap.Modal.getOrCreateInstance(alertModalEl);
        alertModal.show();
    }
}

function escQrHtml(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function renderQrFinderResults(data) {
    document.getElementById('qrFinderLoading').classList.add('d-none');
    document.getElementById('qrFinderEmpty').classList.add('d-none');
    const resultsBox = document.getElementById('qrFinderResults');
    resultsBox.classList.remove('d-none');

    // 1. Hero Card
    document.getElementById('qrBadgeCode').textContent = data.code;
    document.getElementById('qrBadgeType').textContent = data.item_type || 'Inventory Item';
    document.getElementById('qrItemTitle').textContent = data.item_title;
    document.getElementById('qrCurrentLocation').textContent = data.current_location;

    const hsnBadge = document.getElementById('qrBadgeHsn');
    if (hsnBadge) {
        const detHsn = (data.details && (data.details['HSN Code'] || data.details['HSN / GST'])) ? String(data.details['HSN Code'] || data.details['HSN / GST']) : '';
        if (detHsn && detHsn.indexOf('Not Set') === -1 && detHsn.indexOf('PENDING') === -1) {
            hsnBadge.textContent = 'HSN: ' + detHsn;
            hsnBadge.classList.remove('d-none');
        } else {
            hsnBadge.classList.add('d-none');
        }
    }

    const expActions = document.getElementById('qrFinderExportActions');
    const csvBtn = document.getElementById('qrExportCsvBtn');
    const pdfBtn = document.getElementById('qrExportPdfBtn');
    const printQrBtn = document.getElementById('qrPrintLabelBtn');
    if (expActions && csvBtn && pdfBtn && data.code) {
        const exportBase = '<?= url('api/qr/status-finder/export') ?>?code=' + encodeURIComponent(data.code);
        csvBtn.href = exportBase + '&format=CSV';
        pdfBtn.href = exportBase + '&format=PRINT';
        if (printQrBtn) {
            printQrBtn.onclick = function() {
                const copiesRaw = window.prompt('How many QR label copies to print?', '1');
                if (copiesRaw === null) return;
                const copies = Math.max(1, Math.min(100, parseInt(copiesRaw, 10) || 1));
                <?php
                    $printerCfgList = [];
                    try {
                        if (class_exists('SettingsService')) {
                            $rawP = SettingsService::get('printer_versions_json', '[]');
                            $decodedP = is_string($rawP) ? json_decode($rawP, true) : $rawP;
                            if (is_array($decodedP)) $printerCfgList = $decodedP;
                        }
                    } catch (\Throwable $e) {}
                ?>
                const dbPrinters = <?= json_encode($printerCfgList, JSON_UNESCAPED_UNICODE) ?>;
                const activePrinter = (Array.isArray(dbPrinters) && dbPrinters.length)
                    ? (dbPrinters.find(p => p.is_default || p.is_active) || dbPrinters[0])
                    : null;
                const labelW = activePrinter && Number(activePrinter.width_mm || activePrinter.label_width_mm || 0) > 0
                    ? Number(activePrinter.width_mm || activePrinter.label_width_mm) + 'mm'
                    : '40mm';
                const labelH = activePrinter && Number(activePrinter.height_mm || activePrinter.label_height_mm || 0) > 0
                    ? Number(activePrinter.height_mm || activePrinter.label_height_mm) + 'mm'
                    : '25mm';
                const cols = activePrinter && Number(activePrinter.stickers_per_row || activePrinter.columns || 0) > 0
                    ? Number(activePrinter.stickers_per_row || activePrinter.columns)
                    : 2;
                const gapMm = activePrinter && Number(activePrinter.gap_mm || 0) > 0
                    ? Number(activePrinter.gap_mm) + 'mm'
                    : '2mm';
                const codeText = String(data.code || '');
                const det = data.details || {};
                const titleText = String(data.item_title || data.title || data.product_name || 'Inventory Item');
                const qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(codeText);
                const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                const mrpVal = data.mrp || det['MRP'] || det['Mrp'] || '';
                const spVal = data.selling_price || det['Selling Price'] || det['Sale Price'] || det['SP'] || '';
                const mrpText = mrpVal ? ('MRP: ' + String(mrpVal).replace(/^₹\s*/, '₹')) : '';
                const spText = spVal ? ('Disc: ' + String(spVal).replace(/^₹\s*/, '₹')) : '';
                const variantText = [data.size || det['Size'], data.color || det['Color'], data.weight || det['Weight']].filter(Boolean).join(' / ');
                const headerText = String(data.concern_name || det['Concern'] || 'GRM APPARELS');
                let labelsHtml = '';
                for (let i = 0; i < copies; i++) {
                    labelsHtml += `<div class="qr-label">
                        <div class="qr-left">
                            <img src="${qrImgUrl}" alt="QR" />
                            <div class="qr-code">${esc(codeText)}</div>
                        </div>
                        <div class="qr-right">
                            <div class="qr-header">${esc(headerText)}</div>
                            <div class="qr-title">${esc(titleText)}</div>
                            ${variantText ? `<div class="qr-meta">${esc(variantText)}</div>` : ''}
                            ${mrpText ? `<div class="qr-meta" style="text-decoration: line-through;">${esc(mrpText)}</div>` : ''}
                            ${spText ? `<div class="qr-disc">${esc(spText)}</div>` : ''}
                        </div>
                    </div>`;
                }
                const win = window.open('', '_blank', 'width=800,height=600');
                if (!win) return;
                win.document.write(`<!DOCTYPE html><html><head><title>Print QR - ${esc(codeText)}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 12px; }
                    .grid { display: grid; grid-template-columns: repeat(${cols}, ${labelW}); gap: ${gapMm}; }
                    .qr-label { border: 1px dashed #999; padding: 1.5mm; width: ${labelW}; height: ${labelH}; display: flex; align-items: center; gap: 2mm; page-break-inside: avoid; box-sizing: border-box; overflow: hidden; }
                    .qr-left { flex: 0 0 15mm; text-align: center; }
                    .qr-left img { width: 14mm; height: 14mm; display: block; margin: 0 auto 1px; }
                    .qr-code { font-family: monospace; font-size: 6px; font-weight: bold; word-break: break-all; }
                    .qr-right { flex: 1; min-width: 0; text-align: left; line-height: 1.2; }
                    .qr-header { font-size: 6.5px; font-weight: bold; color: #111; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                    .qr-title { font-size: 7.5px; font-weight: bold; color: #881337; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                    .qr-meta { font-size: 6px; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                    .qr-disc { font-size: 6.5px; font-weight: bold; color: #15803d; }
                    @media print { body { margin: 0; } .no-print { display: none; } }
                </style></head><body>
                <div class="no-print" style="margin-bottom:12px;">
                    <button onclick="window.print()" style="padding:6px 14px;font-weight:bold;cursor:pointer;">Print Now</button>
                </div>
                <div class="grid">${labelsHtml}</div>
                <script>window.onload = function() { setTimeout(function(){ window.print(); }, 400); };<\/script>
                </body></html>`);
                win.document.close();
            };
        }
        expActions.classList.remove('d-none');
    }

    const statusBadge = document.getElementById('qrStatusBadge');
    statusBadge.textContent = (data.current_status || 'ACTIVE').replace(/_/g, ' ');
    statusBadge.className = `badge px-3 py-2 fs-7 fw-bold bg-${data.status_color || 'primary'}`;

    // Quick Summary Strip inside Hero
    const summaryStrip = document.getElementById('qrSummaryStrip');
    if (summaryStrip) {
        summaryStrip.replaceChildren();
        const s = data.summary || null;
        if (s && typeof s === 'object') {
            const pills = [
                { label: 'Available Stock', val: s.available_stock, color: '#4ade80' },
                { label: 'MRP', val: s.mrp, color: '#cbd5e1' },
                { label: 'Selling Price', val: s.selling_price, color: '#38bdf8' },
                { label: 'Total Sold', val: s.total_sold, color: '#fbbf24' }
            ];
            pills.forEach(p => {
                const col = document.createElement('div');
                col.className = 'col-6 col-sm-3';
                col.innerHTML = `
                    <div class="p-2 rounded-2" style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12);">
                        <div class="text-white-50 text-uppercase" style="font-size: 10px; letter-spacing: 0.4px;">${escQrHtml(p.label)}</div>
                        <div class="fw-bold fs-6" style="color: ${p.color};">${escQrHtml(p.val || '—')}</div>
                    </div>
                `;
                summaryStrip.appendChild(col);
            });
            summaryStrip.classList.remove('d-none');
        } else {
            summaryStrip.classList.add('d-none');
        }
    }

    // 1B. Live Stock Locations & Lots Card
    const locsCard = document.getElementById('qrLocationsCard');
    const locsBody = document.getElementById('qrLocationsBody');
    const locsCount = document.getElementById('qrLocationsCount');
    if (locsCard && locsBody) {
        locsBody.replaceChildren();
        const stockLocs = Array.isArray(data.stock_locations) ? data.stock_locations : [];
        const lotsList = Array.isArray(data.lots) ? data.lots : [];
        if (stockLocs.length > 0 || lotsList.length > 0) {
            if (locsCount) {
                locsCount.textContent = `${stockLocs.length} Location${stockLocs.length === 1 ? '' : 's'}${lotsList.length ? ` · ${lotsList.length} Lot${lotsList.length === 1 ? '' : 's'}` : ''}`;
            }
            if (stockLocs.length > 0) {
                const locCol = document.createElement('div');
                locCol.className = lotsList.length > 0 ? 'col-md-6' : 'col-12';
                const rowsHtml = stockLocs.map(l => {
                    const stColor = l.stock_state === 'AVAILABLE' ? 'success' : (l.stock_state === 'DAMAGED' ? 'danger' : 'secondary');
                    const qFmt = Number(l.quantity || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
                    return `
                        <div class="d-flex justify-content-between align-items-center p-2 rounded border bg-light mb-1.5">
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark small text-truncate">${escQrHtml(l.location_name)}</div>
                                <div class="text-muted" style="font-size: 10.5px;">${escQrHtml(l.location_type)}${l.concern_name ? ' · ' + escQrHtml(l.concern_name) : ''}</div>
                            </div>
                            <div class="text-end flex-shrink-0 ms-2">
                                <span class="badge bg-${stColor}">${qFmt} pcs</span>
                                <div class="text-muted" style="font-size: 9.5px;">${escQrHtml(l.stock_state)}</div>
                            </div>
                        </div>
                    `;
                }).join('');
                locCol.innerHTML = `<div class="small fw-bold text-muted text-uppercase mb-2" style="font-size: 11px;">Facility Stock Balances</div>${rowsHtml}`;
                locsBody.appendChild(locCol);
            }
            if (lotsList.length > 0) {
                const lotCol = document.createElement('div');
                lotCol.className = stockLocs.length > 0 ? 'col-md-6' : 'col-12';
                const lotsHtml = lotsList.map(lt => {
                    const qFmt = Number(lt.quantity || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
                    return `
                        <div class="d-flex justify-content-between align-items-center p-2 rounded border bg-light mb-1.5">
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark small text-truncate">${escQrHtml(lt.date_label)}</div>
                                <div class="text-muted" style="font-size: 10.5px;">${escQrHtml(lt.batch_code)} · ${escQrHtml(lt.location_name)}</div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle flex-shrink-0 ms-2">${qFmt} pcs</span>
                        </div>
                    `;
                }).join('');
                lotCol.innerHTML = `<div class="small fw-bold text-muted text-uppercase mb-2" style="font-size: 11px;">Batch / Purchased &amp; Expiry Lots</div>${lotsHtml}`;
                locsBody.appendChild(lotCol);
            }
            locsCard.classList.remove('d-none');
        } else {
            locsCard.classList.add('d-none');
        }
    }

    // 2. Attributes Grid
    const attrGrid = document.getElementById('qrAttributesGrid');
    attrGrid.replaceChildren();

    if (data.details && typeof data.details === 'object') {
        for (const [key, val] of Object.entries(data.details)) {
            const col = document.createElement('div');
            col.className = 'col-sm-6 col-md-4';
            const isHsn = (key === 'HSN Code' || key === 'HSN / GST');
            const boxCls = isHsn ? 'p-2 bg-primary-subtle bg-opacity-25 rounded border border-primary-subtle h-100' : 'p-2 bg-light rounded border h-100';
            col.innerHTML = `
                <div class="${boxCls}">
                    <span class="text-uppercase text-muted d-block" style="font-size: 11px;">${escQrHtml(key)}</span>
                    <strong class="text-dark small text-break">${escQrHtml(val || '—')}</strong>
                </div>
            `;
            attrGrid.appendChild(col);
        }
    }

    // 2B. Customer Purchase Log
    const salesBody = document.getElementById('qrCustomerSalesBody');
    const salesCount = document.getElementById('qrCustomerSalesCount');
    if (salesBody && salesCount) {
        const salesRows = Array.isArray(data.customer_sales) ? data.customer_sales : [];
        const totalBuyerQty = salesRows.reduce((sum, r) => sum + Number(r.quantity || 0), 0);
        salesCount.textContent = `${salesRows.length} ${salesRows.length === 1 ? 'Invoice' : 'Invoices'} · ${totalBuyerQty} pcs`;
        if (salesRows.length === 0) {
            salesBody.innerHTML = '<div class="p-3 text-muted small"><i class="bi bi-info-circle me-1"></i>No customer purchases recorded for this item yet.</div>';
        } else {
            const billViewBase = '<?= url('allmodules/billing/view') ?>';
            const trs = salesRows.map(r => {
                const payStatusCls = String(r.payment_status || '').toUpperCase() === 'PAID' ? 'success' : 'warning';
                const contactParts = [];
                if (r.customer_phone) contactParts.push('<i class="bi bi-telephone me-1"></i>' + escQrHtml(r.customer_phone));
                if (r.customer_gstin) contactParts.push('GST: ' + escQrHtml(r.customer_gstin));
                const metaParts = [];
                if (r.concern_name) metaParts.push(escQrHtml(r.concern_name));
                if (r.sold_by_name) metaParts.push('By ' + escQrHtml(r.sold_by_name));
                if (r.tag_codes) metaParts.push('<span class="font-monospace">Tags: ' + escQrHtml(r.tag_codes) + '</span>');
                return `
                    <tr>
                        <td class="ps-3 py-2 text-nowrap">
                            <a href="${billViewBase}/${Number(r.bill_id || 0)}" target="_blank" class="fw-bold text-decoration-none">#${escQrHtml(r.bill_number)}</a>
                            <div class="text-muted" style="font-size: 11px;">${escQrHtml(r.bill_date_display || r.bill_date || '—')}</div>
                        </td>
                        <td class="py-2">
                            <div class="fw-semibold text-dark small">${escQrHtml(r.customer_name || 'Customer')}</div>
                            ${r.company_name ? `<div class="text-muted" style="font-size: 11px;">${escQrHtml(r.company_name)}</div>` : ''}
                            ${contactParts.length ? `<div class="text-muted" style="font-size: 10.5px;">${contactParts.join(' · ')}</div>` : ''}
                        </td>
                        <td class="py-2 text-nowrap small font-monospace">${escQrHtml(r.hsn_code || '—')}</td>
                        <td class="py-2 text-end fw-semibold text-nowrap">${Number(r.quantity || 0)} pcs</td>
                        <td class="py-2 text-end text-nowrap small">₹${Number(r.unit_price || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                        <td class="py-2 text-end fw-bold text-nowrap">₹${Number(r.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                        <td class="py-2 text-nowrap">
                            <span class="badge bg-${payStatusCls}-subtle text-${payStatusCls} border border-${payStatusCls}-subtle">${escQrHtml(r.payment_status || 'PAID')}</span>
                            <div class="text-muted" style="font-size: 10.5px;">${escQrHtml(r.payment_method || 'CASH')}</div>
                        </td>
                        <td class="pe-3 py-2 text-muted" style="font-size: 11px;">${metaParts.length ? metaParts.join(' · ') : '—'}</td>
                    </tr>
                `;
            }).join('');
            salesBody.innerHTML = `
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted" style="font-size: 10.5px;">
                            <th class="ps-3">Invoice</th>
                            <th>Customer &amp; Contact</th>
                            <th>HSN</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">Total</th>
                            <th>Payment</th>
                            <th class="pe-3">Location / Tags</th>
                        </tr>
                    </thead>
                    <tbody>${trs}</tbody>
                </table>
            `;
        }
    }

    // 3. Timeline
    const tlContainer = document.getElementById('qrTimelineContainer');
    tlContainer.replaceChildren();

    const timeline = data.timeline || [];
    document.getElementById('qrTimelineCount').textContent = `${timeline.length} ${timeline.length === 1 ? 'Step' : 'Steps'}`;

    if (timeline.length === 0) {
        tlContainer.innerHTML = '<div class="text-muted small">No lifecycle movement steps logged yet.</div>';
    } else {
        timeline.forEach((step, idx) => {
            const isLast = (idx === timeline.length - 1);
            const stepEl = document.createElement('div');
            stepEl.className = 'qr-timeline-item';

            const badgeBg = step.badge_color || 'primary';
            const iconName = step.icon || 'bi-circle-fill';

            const dt = step.timestamp ? new Date(step.timestamp.replace(/-/g, '/')) : null;
            const dateStr = dt && !isNaN(dt.getTime()) 
                ? dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
                : (step.timestamp || 'N/A');

            stepEl.innerHTML = `
                <div class="qr-timeline-icon bg-${badgeBg} text-white">
                    <i class="bi ${iconName}"></i>
                </div>
                <div class="qr-timeline-content ${isLast ? 'border-primary border-opacity-50 shadow-sm' : ''}">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                        <strong class="text-dark fs-7">${step.title}</strong>
                        <div class="d-flex align-items-center gap-1.5">
                            <span class="badge bg-${badgeBg}-subtle text-${badgeBg} border border-${badgeBg}-subtle font-monospace" style="font-size: 11px;">${step.badge || 'LOG'}</span>
                            <span class="text-muted small" style="font-size: 11px;"><i class="bi bi-clock me-1"></i>${dateStr}</span>
                        </div>
                    </div>
                    <div class="small text-secondary mb-1">
                        <i class="bi bi-geo-alt me-1 text-primary"></i><strong>${step.location || 'Facility'}</strong>
                    </div>
                    <p class="small text-muted mb-0" style="line-height: 1.4;">${step.description}</p>
                </div>
            `;
            tlContainer.appendChild(stepEl);
        });
    }
}

function toggleCameraScanner() {
    if (cameraScannerActive) {
        stopCameraScanner();
    } else {
        startCameraScanner();
    }
}

function startCameraScanner() {
    const container = document.getElementById('qrCameraScannerContainer');
    const toggleBtnText = document.getElementById('cameraToggleText');
    if (!container) return;

    if (typeof Html5Qrcode === 'undefined') {
        alert('Camera scanner module is loading or unavailable in this environment.');
        return;
    }

    container.style.display = 'block';
    if (toggleBtnText) toggleBtnText.textContent = 'Stop Camera';
    cameraScannerActive = true;

    html5QrScannerInstance = new Html5Qrcode('qrInteractiveScanner');
    html5QrScannerInstance.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 250, height: 250 } },
        (decodedText) => {
            const qrInput = document.getElementById('qrFinderInput');
            if (qrInput) {
                qrInput.value = decodedText;
                stopCameraScanner();
                runQrStatusFinder();
            }
        },
        () => {} // Ignore frame-by-frame read errors
    ).catch(err => {
        showQrFeedback('Could not access camera: ' + err, true);
        stopCameraScanner();
    });
}

function stopCameraScanner() {
    const container = document.getElementById('qrCameraScannerContainer');
    const toggleBtnText = document.getElementById('cameraToggleText');
    if (container) container.style.display = 'none';
    if (toggleBtnText) toggleBtnText.textContent = 'Scan with Camera';
    cameraScannerActive = false;

    if (html5QrScannerInstance) {
        html5QrScannerInstance.stop().then(() => {
            html5QrScannerInstance.clear();
            html5QrScannerInstance = null;
        }).catch(() => {
            html5QrScannerInstance = null;
        });
    }
}
</script>
