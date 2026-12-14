<?php
// views/system/settings.php
$requestedTab = $_GET['tab'] ?? '';
$activeTab = is_string($requestedTab) && isset($visibleTabs[$requestedTab]) ? $requestedTab : array_key_first($visibleTabs);
$canViewBackup = isset($visibleTabs['backup']);
$canCreateBackup = Role::canAccessSettingsTab('backup', 'create');
$canDeleteBackup = Role::canAccessSettingsTab('backup', 'delete');
$canRestoreBackup = $canViewBackup && isSuperAdmin();
?>
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-sliders text-primary me-2"></i>Unified System Settings Hub</h3>
            <p class="text-muted small mb-0">Manage inventory rules, security policies, and theme customization.</p>
        </div>
    </div>

    <!-- Navigation Tabs Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom p-0">
            <ul class="nav nav-tabs card-header-tabs ms-3 border-0" id="settingsTabs" role="tablist">
                <?php foreach ($visibleTabs as $tab => [, $label, $icon]): ?>
                    <?php $tabId = str_replace('_', '-', $tab); ?>
                    <li class="nav-item">
                        <button type="button" class="nav-link fw-semibold py-3 border-0 <?= $activeTab === $tab ? 'active text-primary border-bottom border-primary border-3' : 'text-muted' ?>" id="<?= e($tabId) ?>-tab" data-bs-toggle="tab" data-bs-target="#<?= e($tabId) ?>-pane">
                            <i class="bi <?= e($icon) ?> me-2"></i><?= e($label) ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="card-body p-4">
            <div class="tab-content" id="settingsTabContent">

                <?php if (isset($visibleTabs['printer_config'])): ?>
                <div class="tab-pane fade <?= $activeTab === 'printer_config' ? 'show active' : '' ?>" id="printer-config-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-1"><i class="bi bi-upc-scan text-primary me-2"></i>Global Sticker &amp; Label Printer Configuration</h5>
                            <p class="text-muted small mb-0">Create up to 3+ layout versions, preview 2 stickers per row diagrammatically, and activate the version to apply globally to all sticker prints.</p>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <?php if (Role::canAccessSettingsTab('printer_config', 'edit')): ?>
                            <form method="POST" action="<?= url('system/settings/printer-config/feed') ?>" id="feedPrinterConfigForm" class="d-inline">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="versions_json" id="feedPrinterVersionsInput" value="">
                                <button type="submit" class="btn btn-outline-success btn-sm fw-semibold" id="btnFeedPrinterConfig">
                                    <i class="bi bi-database-add me-1"></i>Feed Printer Config
                                </button>
                            </form>
                            <?php endif; ?>
                            <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnAddPrinterVersion">
                                <i class="bi bi-plus-circle me-1"></i>Add New Version
                            </button>
                        </div>
                    </div>

                    <!-- Saved Versions List -->
                    <div class="row g-2 mb-4" id="printerVersionsList"></div>

                    <!-- Editor + Live Diagrammatic Preview -->
                    <div class="row g-3">
                        <div class="col-lg-5">
                            <div class="card border shadow-xs">
                                <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span class="fw-bold small text-primary"><i class="bi bi-sliders me-1"></i>Edit Version: <span id="pcEditingNameBadge" class="badge bg-primary-subtle text-primary border ms-1">v1</span></span>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <div class="input-group input-group-sm" style="width: auto;">
                                            <select class="form-select form-select-sm" id="pcSwitchVersionSelect" title="Select version to switch"></select>
                                            <button type="button" class="btn btn-outline-success fw-semibold" id="btnSwitchPrinterVersion" title="Switch active version and update UI">
                                                <i class="bi bi-arrow-left-right me-1"></i>Switch
                                            </button>
                                        </div>
                                        <span id="pcDbSyncBadge" class="badge bg-success-subtle text-success border d-none">Saved to DB</span>
                                        <button type="button" class="btn btn-sm btn-primary fw-semibold" id="btnSavePrinterVersion">
                                            <i class="bi bi-check-lg me-1"></i>Save Version
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body p-3" style="max-height: 62vh; overflow-y: auto;">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold mb-1">Version Name</label>
                                        <input type="text" class="form-control form-control-sm" id="pcVersionName" placeholder="e.g. v1 - 40x25mm Dual Roll">
                                    </div>

                                    <div class="fw-bold small text-primary mb-2"><i class="bi bi-rulers me-1"></i>1. Sticker Dimensions (2 Stickers / Row)</div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Width (mm)</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcWidth" value="40" min="15" max="110">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Height (mm)</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcHeight" value="25" min="15" max="150">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Stickers Per Row</label>
                                            <select class="form-select form-select-sm pc-cfg-input" id="pcColumns">
                                                <option value="2" selected>2 Stickers (Dual Roll)</option>
                                                <option value="1">1 Sticker (Single Roll)</option>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Row Gap (mm)</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcGap" value="2" min="0" max="15" step="0.5">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small mb-1">2nd Sticker X Shift (dots)</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcCol2Shift" value="0" min="-150" max="150">
                                        </div>
                                    </div>

                                    <div class="fw-bold small text-primary mb-2"><i class="bi bi-qr-code me-1"></i>2. QR Code Alignment</div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-4">
                                            <label class="form-label small mb-1">QR X (dots)</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcQrX" value="16" min="0" max="300">
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label small mb-1">QR Y (dots)</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcQrY" value="34" min="0" max="300">
                                        </div>
                                        <div class="col-4">
                                            <label class="form-label small mb-1">QR Size</label>
                                            <select class="form-select form-select-sm pc-cfg-input" id="pcQrCell">
                                                <option value="2">Size 2</option>
                                                <option value="3" selected>Size 3</option>
                                                <option value="4">Size 4</option>
                                                <option value="5">Size 5</option>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Code Subtitle X</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcCodeX" value="16" min="0" max="300">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Code Subtitle Y</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcCodeY" value="128" min="0" max="300">
                                        </div>
                                    </div>

                                    <div class="fw-bold small text-primary mb-2"><i class="bi bi-fonts me-1"></i>3. Text Alignment (X, Y &amp; Font Size pt)</div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Default Right Text X</label>
                                            <input type="number" class="form-control form-control-sm pc-cfg-input" id="pcTextX" value="116" min="20" max="300">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">TSPL Font Size</label>
                                            <select class="form-select form-select-sm pc-cfg-input" id="pcFont">
                                                <option value="1">Font 1 (Compact)</option>
                                                <option value="2" selected>Font 2 (Standard)</option>
                                                <option value="3">Font 3 (Large)</option>
                                            </select>
                                        </div>
                                        <div class="col-4"><label class="form-label small mb-1">Header X</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcHeaderX" value="116"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Header Y</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcHeaderY" value="14"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Header Font (pt)</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcHeaderFont" value="6" min="4" max="24" step="0.5"></div>

                                        <div class="col-4"><label class="form-label small mb-1">Title X</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcTitleX" value="116"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Title Y</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcTitleY" value="34"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Title Font (pt)</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcTitleFont" value="7" min="4" max="24" step="0.5"></div>

                                        <div class="col-4"><label class="form-label small mb-1">Variant X</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcVariantX" value="116"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Variant Y</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcVariantY" value="58"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Variant Font (pt)</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcVariantFont" value="6" min="4" max="24" step="0.5"></div>

                                        <div class="col-4"><label class="form-label small mb-1">Date X</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcDateX" value="116"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Date Y</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcDateY" value="84"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Date Font (pt)</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcDateFont" value="5.5" min="4" max="24" step="0.5"></div>

                                        <div class="col-4"><label class="form-label small mb-1">MRP X</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcMrpX" value="116"></div>
                                        <div class="col-4"><label class="form-label small mb-1">MRP Y</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcMrpY" value="106"></div>
                                        <div class="col-4"><label class="form-label small mb-1">MRP Font (pt)</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcMrpFont" value="6" min="4" max="24" step="0.5"></div>

                                        <div class="col-4"><label class="form-label small mb-1">Disc X</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcDiscX" value="116"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Disc Y</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcDiscY" value="128"></div>
                                        <div class="col-4"><label class="form-label small mb-1">Disc Font (pt)</label><input type="number" class="form-control form-control-sm pc-cfg-input" id="pcDiscFont" value="6" min="4" max="24" step="0.5"></div>
                                    </div>

                                    <div class="fw-bold small text-primary mb-2"><i class="bi bi-eye me-1"></i>4. Header &amp; Visible Fields</div>
                                    <div class="mb-2">
                                        <input type="text" class="form-control form-control-sm pc-cfg-input" id="pcHeaderText" value="GRM APPARELS" maxlength="30">
                                    </div>
                                    <div class="row g-1 small">
                                        <div class="col-6"><label class="form-check form-switch mb-1"><input class="form-check-input pc-cfg-input" type="checkbox" id="pcShowHeader" checked> <span class="form-check-label">Show Header</span></label></div>
                                        <div class="col-6"><label class="form-check form-switch mb-1"><input class="form-check-input pc-cfg-input" type="checkbox" id="pcShowCode" checked> <span class="form-check-label">Show Code</span></label></div>
                                        <div class="col-6"><label class="form-check form-switch mb-1"><input class="form-check-input pc-cfg-input" type="checkbox" id="pcShowDate" checked> <span class="form-check-label">Show Date</span></label></div>
                                        <div class="col-6"><label class="form-check form-switch mb-1"><input class="form-check-input pc-cfg-input" type="checkbox" id="pcShowMrp" checked> <span class="form-check-label">Show MRP</span></label></div>
                                        <div class="col-6"><label class="form-check form-switch mb-0"><input class="form-check-input pc-cfg-input" type="checkbox" id="pcShowDisc" checked> <span class="form-check-label">Show Disc</span></label></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Diagrammatic Live Preview -->
                        <div class="col-lg-7">
                            <div class="card border shadow-xs h-100">
                                <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="small fw-bold text-primary"><i class="bi bi-broadcast me-1"></i>Diagrammatic Live Preview (2 Stickers Per Row)</span>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary-subtle text-primary border" id="pcPreviewBadge">Dual Roll 40×25mm</span>
                                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold py-0 px-2" id="btnTestPrintPrinterConfig">
                                            <i class="bi bi-printer me-1"></i>Test Print
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body d-flex flex-column align-items-center justify-content-center bg-light p-4" style="min-height: 380px;">
                                    <div id="pcLivePreviewStage" class="d-flex gap-3 align-items-center justify-content-center p-3 bg-white border rounded shadow-sm" style="max-width: 100%; overflow-x: auto;"></div>
                                    <div class="small text-muted mt-3 text-center" id="pcPreviewMeta"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                (function () {
                    const VERSIONS_KEY = 'tsc_printer_versions_v1';
                    const ACTIVE_KEY = 'tsc_te244_label_config_v1';
                    const DB_PRINTER_VERSIONS = <?= json_encode($printerVersions ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
                    const SAVE_PRINTER_URL = <?= json_encode(url('system/settings/printer-config/save')) ?>;
                    const CSRF_TOKEN = <?= json_encode(CSRF::token()) ?>;
                    const DEFAULT_CFG = {
                        widthMm: 40, heightMm: 25, columns: 2, gapMm: 2, col2ShiftDots: 0,
                        qrX: 16, qrY: 34, qrCell: 3, codeX: 16, codeY: 128,
                        textX: 116, font: 2,
                        headerX: 116, headerY: 14, headerFont: 6,
                        titleX: 116, titleY: 34, titleFont: 7,
                        variantX: 116, variantY: 58, variantFont: 6,
                        dateX: 116, dateY: 84, dateFont: 5.5,
                        mrpX: 116, mrpY: 106, mrpFont: 6,
                        discX: 116, discY: 128, discFont: 6,
                        headerText: 'GRM APPARELS',
                        showHeader: true, showCode: true, showDate: true, showMrp: true, showDisc: true
                    };

                    function syncLocalStorage(list) {
                        localStorage.setItem(VERSIONS_KEY, JSON.stringify(list));
                        const act = list.find(v => v.active) || list[0];
                        if (act && act.config) localStorage.setItem(ACTIVE_KEY, JSON.stringify(act.config));
                    }

                    function loadVersions() {
                        if (Array.isArray(DB_PRINTER_VERSIONS) && DB_PRINTER_VERSIONS.length) {
                            syncLocalStorage(DB_PRINTER_VERSIONS);
                            return DB_PRINTER_VERSIONS;
                        }
                        try {
                            const raw = localStorage.getItem(VERSIONS_KEY);
                            if (raw) {
                                const parsed = JSON.parse(raw);
                                if (Array.isArray(parsed) && parsed.length) return parsed;
                            }
                        } catch (e) {}
                        let initialCfg = { ...DEFAULT_CFG };
                        try {
                            const activeRaw = localStorage.getItem(ACTIVE_KEY);
                            if (activeRaw) initialCfg = { ...DEFAULT_CFG, ...JSON.parse(activeRaw) };
                        } catch (e) {}
                        const init = [{ id: 'v1', name: 'Version 1 (Default)', active: true, config: initialCfg }];
                        syncLocalStorage(init);
                        return init;
                    }

                    let versions = loadVersions();
                    let editingId = (versions.find(v => v.active) || versions[0]).id;

                    function showSyncBadge(text, isError = false) {
                        const badge = document.getElementById('pcDbSyncBadge');
                        if (!badge) return;
                        badge.textContent = text;
                        badge.className = 'badge border ' + (isError ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success');
                        badge.classList.remove('d-none');
                        clearTimeout(badge._hideTimer);
                        badge._hideTimer = setTimeout(() => badge.classList.add('d-none'), 3000);
                    }

                    async function saveVersions(syncToDb = true) {
                        syncLocalStorage(versions);
                        if (!syncToDb) return;
                        try {
                            const body = new URLSearchParams();
                            body.set('_csrf_token', CSRF_TOKEN);
                            body.set('versions_json', JSON.stringify(versions));
                            const res = await fetch(SAVE_PRINTER_URL, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
                                body: body.toString()
                            });
                            const data = await res.json();
                            if (data && data.success) {
                                if (Array.isArray(data.versions) && data.versions.length) {
                                    versions = data.versions;
                                    syncLocalStorage(versions);
                                }
                                showSyncBadge('Saved to DB');
                            } else {
                                showSyncBadge((data && data.message) ? data.message : 'DB sync failed', true);
                            }
                        } catch (err) {
                            showSyncBadge('Saved locally (DB offline)', true);
                        }
                    }

                    document.getElementById('feedPrinterConfigForm')?.addEventListener('submit', () => {
                        const input = document.getElementById('feedPrinterVersionsInput');
                        if (input) {
                            input.value = localStorage.getItem(VERSIONS_KEY) || JSON.stringify(versions);
                        }
                    });

                    function readFormCfg() {
                        const n = (id, def) => parseFloat(document.getElementById(id)?.value ?? def) || 0;
                        const b = (id) => !!document.getElementById(id)?.checked;
                        return {
                            widthMm: Math.max(15, n('pcWidth', 40)),
                            heightMm: Math.max(15, n('pcHeight', 25)),
                            columns: parseInt(document.getElementById('pcColumns')?.value || '2', 10),
                            gapMm: Math.max(0, n('pcGap', 2)),
                            col2ShiftDots: n('pcCol2Shift', 0),
                            qrX: n('pcQrX', 16), qrY: n('pcQrY', 34),
                            qrCell: parseInt(document.getElementById('pcQrCell')?.value || '3', 10),
                            codeX: n('pcCodeX', 16), codeY: n('pcCodeY', 128),
                            textX: n('pcTextX', 116), font: parseInt(document.getElementById('pcFont')?.value || '2', 10),
                            headerX: n('pcHeaderX', n('pcTextX', 116)), headerY: n('pcHeaderY', 14), headerFont: n('pcHeaderFont', 6),
                            titleX: n('pcTitleX', n('pcTextX', 116)), titleY: n('pcTitleY', 34), titleFont: n('pcTitleFont', 7),
                            variantX: n('pcVariantX', n('pcTextX', 116)), variantY: n('pcVariantY', 58), variantFont: n('pcVariantFont', 6),
                            dateX: n('pcDateX', n('pcTextX', 116)), dateY: n('pcDateY', 84), dateFont: n('pcDateFont', 5.5),
                            mrpX: n('pcMrpX', n('pcTextX', 116)), mrpY: n('pcMrpY', 106), mrpFont: n('pcMrpFont', 6),
                            discX: n('pcDiscX', n('pcTextX', 116)), discY: n('pcDiscY', 128), discFont: n('pcDiscFont', 6),
                            headerText: document.getElementById('pcHeaderText')?.value || 'GRM APPARELS',
                            showHeader: b('pcShowHeader'), showCode: b('pcShowCode'),
                            showDate: b('pcShowDate'), showMrp: b('pcShowMrp'), showDisc: b('pcShowDisc')
                        };
                    }

                    function loadFormFromVersion(v) {
                        editingId = v.id;
                        const c = { ...DEFAULT_CFG, ...v.config };
                        document.getElementById('pcEditingNameBadge').textContent = v.name;
                        document.getElementById('pcVersionName').value = v.name;
                        document.getElementById('pcWidth').value = c.widthMm;
                        document.getElementById('pcHeight').value = c.heightMm;
                        document.getElementById('pcColumns').value = String(c.columns);
                        document.getElementById('pcGap').value = c.gapMm;
                        document.getElementById('pcCol2Shift').value = c.col2ShiftDots;
                        document.getElementById('pcQrX').value = c.qrX;
                        document.getElementById('pcQrY').value = c.qrY;
                        document.getElementById('pcQrCell').value = String(c.qrCell);
                        document.getElementById('pcCodeX').value = c.codeX;
                        document.getElementById('pcCodeY').value = c.codeY;
                        document.getElementById('pcTextX').value = c.textX;
                        document.getElementById('pcFont').value = String(c.font);
                        document.getElementById('pcHeaderX').value = c.headerX ?? c.textX;
                        document.getElementById('pcHeaderY').value = c.headerY;
                        document.getElementById('pcHeaderFont').value = c.headerFont ?? 6;
                        document.getElementById('pcTitleX').value = c.titleX ?? c.textX;
                        document.getElementById('pcTitleY').value = c.titleY;
                        document.getElementById('pcTitleFont').value = c.titleFont ?? 7;
                        document.getElementById('pcVariantX').value = c.variantX ?? c.textX;
                        document.getElementById('pcVariantY').value = c.variantY;
                        document.getElementById('pcVariantFont').value = c.variantFont ?? 6;
                        document.getElementById('pcDateX').value = c.dateX ?? c.textX;
                        document.getElementById('pcDateY').value = c.dateY;
                        document.getElementById('pcDateFont').value = c.dateFont ?? 5.5;
                        document.getElementById('pcMrpX').value = c.mrpX ?? c.textX;
                        document.getElementById('pcMrpY').value = c.mrpY;
                        document.getElementById('pcMrpFont').value = c.mrpFont ?? 6;
                        document.getElementById('pcDiscX').value = c.discX ?? c.textX;
                        document.getElementById('pcDiscY').value = c.discY;
                        document.getElementById('pcDiscFont').value = c.discFont ?? 6;
                        document.getElementById('pcHeaderText').value = c.headerText;
                        document.getElementById('pcShowHeader').checked = !!c.showHeader;
                        document.getElementById('pcShowCode').checked = !!c.showCode;
                        document.getElementById('pcShowDate').checked = !!c.showDate;
                        document.getElementById('pcShowMrp').checked = !!c.showMrp;
                        document.getElementById('pcShowDisc').checked = !!c.showDisc;
                        renderPreview();
                    }

                    function renderPreview() {
                        const c = readFormCfg();
                        const stage = document.getElementById('pcLivePreviewStage');
                        const badge = document.getElementById('pcPreviewBadge');
                        const meta = document.getElementById('pcPreviewMeta');
                        if (!stage) return;
                        const dotsW = Math.round(c.widthMm * 8);
                        const dotsH = Math.round(c.heightMm * 8);
                        const scale = Math.min(1.1, 260 / dotsW);
                        const pxW = Math.round(dotsW * scale);
                        const pxH = Math.round(dotsH * scale);
                        badge.textContent = `${c.columns === 2 ? 'Dual Roll (2/row)' : 'Single Roll'} · ${c.widthMm}×${c.heightMm}mm`;
                        meta.textContent = `Scale preview (${dotsW}×${dotsH} dots) · Gap ${c.gapMm}mm · Col 2 shift: ${c.col2ShiftDots} dots`;

                        const qrPx = Math.round((c.qrCell * 25) * scale);
                        const ptToPreviewPx = (pt) => (pt * 2.822 * scale).toFixed(1);
                        const stickerHtml = (idx) => `
                            <div style="position:relative;width:${pxW}px;height:${pxH}px;border:1.5px dashed #94a3b8;border-radius:6px;background:#fff;overflow:hidden;flex-shrink:0;font-family:Arial,sans-serif;line-height:1.1;">
                                <span style="position:absolute;top:2px;right:4px;font-size:9px;color:#94a3b8;">#${idx}</span>
                                <div style="position:absolute;left:${Math.round(c.qrX * scale)}px;top:${Math.round(c.qrY * scale)}px;width:${qrPx}px;height:${qrPx}px;border:2px solid #111;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;background:#f8fafc;">QR</div>
                                ${c.showCode ? `<div style="position:absolute;left:${Math.round(c.codeX * scale)}px;top:${Math.round(c.codeY * scale)}px;font-size:9px;font-family:monospace;white-space:nowrap;">VID-001</div>` : ''}
                                ${c.showHeader ? `<div style="position:absolute;left:${Math.round((c.headerX ?? c.textX) * scale)}px;top:${Math.round(c.headerY * scale)}px;font-size:${ptToPreviewPx(c.headerFont ?? 6)}px;font-weight:700;color:#475569;white-space:nowrap;">${c.headerText}</div>` : ''}
                                <div style="position:absolute;left:${Math.round((c.titleX ?? c.textX) * scale)}px;top:${Math.round(c.titleY * scale)}px;font-size:${ptToPreviewPx(c.titleFont ?? 7)}px;font-weight:700;color:var(--primary);white-space:nowrap;">COTTON ROLL</div>
                                <div style="position:absolute;left:${Math.round((c.variantX ?? c.textX) * scale)}px;top:${Math.round(c.variantY * scale)}px;font-size:${ptToPreviewPx(c.variantFont ?? 6)}px;white-space:nowrap;">22.5kg / Blue</div>
                                ${c.showDate ? `<div style="position:absolute;left:${Math.round((c.dateX ?? c.textX) * scale)}px;top:${Math.round(c.dateY * scale)}px;font-size:${ptToPreviewPx(c.dateFont ?? 5.5)}px;color:#64748b;white-space:nowrap;">10-12-2026</div>` : ''}
                                ${c.showMrp ? `<div style="position:absolute;left:${Math.round((c.mrpX ?? c.textX) * scale)}px;top:${Math.round(c.mrpY * scale)}px;font-size:${ptToPreviewPx(c.mrpFont ?? 6)}px;white-space:nowrap;">MRP: ₹500</div>` : ''}
                                ${c.showDisc ? `<div style="position:absolute;left:${Math.round((c.discX ?? c.textX) * scale)}px;top:${Math.round(c.discY * scale)}px;font-size:${ptToPreviewPx(c.discFont ?? 6)}px;font-weight:700;color:#16a34a;white-space:nowrap;">Disc: ₹450</div>` : ''}
                            </div>`;
                        stage.innerHTML = c.columns === 2 ? stickerHtml(1) + stickerHtml(2) : stickerHtml(1);
                    }

                    function renderSwitchSelect() {
                        const sel = document.getElementById('pcSwitchVersionSelect');
                        if (!sel) return;
                        sel.innerHTML = versions.map(v =>
                            `<option value="${v.id}" ${v.id === editingId ? 'selected' : ''}>${v.name}${v.active ? ' (Active)' : ''}</option>`
                        ).join('');
                    }

                    function switchToVersion(targetId, activateGlobally = true) {
                        const target = versions.find(v => v.id === targetId);
                        if (!target) return;
                        if (activateGlobally) {
                            versions.forEach(v => v.active = (v.id === target.id));
                        }
                        loadFormFromVersion(target);
                        renderVersionsList();
                        renderSwitchSelect();
                        if (activateGlobally) {
                            saveVersions();
                        }
                    }

                    function renderVersionsList() {
                        const box = document.getElementById('printerVersionsList');
                        if (!box) return;
                        box.innerHTML = versions.map(v => `
                            <div class="col-md-4">
                                <div class="card h-100 border ${v.active ? 'border-primary shadow-sm' : (v.id === editingId ? 'border-info' : '')}">
                                    <div class="card-body p-2.5 d-flex flex-column justify-content-between">
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <strong class="small">${v.name}</strong>
                                            <div class="d-flex gap-1">
                                                ${v.id === editingId ? '<span class="badge bg-primary-subtle text-primary border">Loaded</span>' : ''}
                                                ${v.active ? '<span class="badge bg-success">Active Globally</span>' : '<span class="badge bg-light text-secondary border">Inactive</span>'}
                                            </div>
                                        </div>
                                        <div class="text-muted mb-2" style="font-size:11px;">${v.config.widthMm}×${v.config.heightMm}mm · ${v.config.columns === 2 ? '2 Stickers/Row' : '1 Sticker/Row'}</div>
                                        <div class="d-flex gap-1 flex-wrap">
                                            ${!v.active ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 pc-act-btn" data-id="${v.id}"><i class="bi bi-arrow-left-right me-1"></i>Switch</button>` : ''}
                                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 pc-edit-btn" data-id="${v.id}">Edit</button>
                                            ${versions.length > 1 ? `<button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 pc-del-btn" data-id="${v.id}">Delete</button>` : ''}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `).join('');
                        renderSwitchSelect();
                    }

                    document.getElementById('btnSwitchPrinterVersion')?.addEventListener('click', () => {
                        const sel = document.getElementById('pcSwitchVersionSelect');
                        if (!sel || !versions.length) return;
                        let nextId = sel.value;
                        if (nextId === editingId && versions.length > 1) {
                            const curIdx = versions.findIndex(v => v.id === editingId);
                            nextId = versions[(curIdx + 1) % versions.length].id;
                        }
                        switchToVersion(nextId, true);
                    });

                    document.getElementById('pcSwitchVersionSelect')?.addEventListener('change', (e) => {
                        switchToVersion(e.target.value, true);
                    });

                    document.getElementById('btnAddPrinterVersion')?.addEventListener('click', () => {
                        const nextNum = versions.length + 1;
                        const newV = { id: 'v' + Date.now(), name: `Version ${nextNum}`, active: false, config: readFormCfg() };
                        versions.push(newV);
                        saveVersions();
                        loadFormFromVersion(newV);
                        renderVersionsList();
                    });

                    document.getElementById('btnSavePrinterVersion')?.addEventListener('click', () => {
                        const v = versions.find(x => x.id === editingId);
                        if (!v) return;
                        v.name = document.getElementById('pcVersionName').value.trim() || v.name;
                        v.config = readFormCfg();
                        saveVersions();
                        renderVersionsList();
                        document.getElementById('pcEditingNameBadge').textContent = v.name;
                    });

                    document.getElementById('printerVersionsList')?.addEventListener('click', (e) => {
                        const act = e.target.closest('.pc-act-btn');
                        const edt = e.target.closest('.pc-edit-btn');
                        const del = e.target.closest('.pc-del-btn');
                        if (act) {
                            switchToVersion(act.dataset.id, true);
                        } else if (edt) {
                            switchToVersion(edt.dataset.id, false);
                        } else if (del) {
                            if (versions.length <= 1) return;
                            const idx = versions.findIndex(x => x.id === del.dataset.id);
                            if (idx === -1) return;
                            const wasActive = versions[idx].active;
                            versions.splice(idx, 1);
                            if (wasActive && versions[0]) versions[0].active = true;
                            saveVersions();
                            loadFormFromVersion(versions.find(v => v.active) || versions[0]);
                            renderVersionsList();
                        }
                    });

                    document.querySelectorAll('.pc-cfg-input').forEach(el => {
                        el.addEventListener('input', renderPreview);
                        el.addEventListener('change', renderPreview);
                    });

                    document.getElementById('btnTestPrintPrinterConfig')?.addEventListener('click', () => {
                        const c = readFormCfg();
                        const totalW = c.columns === 2 ? (c.widthMm * 2 + c.gapMm) : c.widthMm;
                        let printRoot = document.getElementById('pcPrintTestStage');
                        if (!printRoot) {
                            printRoot = document.createElement('div');
                            printRoot.id = 'pcPrintTestStage';
                            document.body.appendChild(printRoot);
                        }
                        let pageStyle = document.getElementById('pcPrintPageStyle');
                        if (!pageStyle) {
                            pageStyle = document.createElement('style');
                            pageStyle.id = 'pcPrintPageStyle';
                            document.head.appendChild(pageStyle);
                        }
                        pageStyle.textContent = `@page { size: ${totalW}mm ${c.heightMm}mm; margin: 0; } @media print { body.pc-test-printing > *:not(#pcPrintTestStage) { display: none !important; } #pcPrintTestStage { display: flex !important; gap: ${c.gapMm}mm; padding: 0; margin: 0; background: #fff; width: ${totalW}mm; height: ${c.heightMm}mm; } }`;

                        const mmPerDot = 1 / 8;
                        const qrMm = (c.qrCell * 25 * mmPerDot).toFixed(2);
                        const mkSticker = () => `
                            <div style="position:relative;width:${c.widthMm}mm;height:${c.heightMm}mm;overflow:hidden;flex-shrink:0;background:#fff;color:#000;font-family:Arial,sans-serif;line-height:1.1;">
                                <div style="position:absolute;left:${(c.qrX * mmPerDot).toFixed(2)}mm;top:${(c.qrY * mmPerDot).toFixed(2)}mm;width:${qrMm}mm;height:${qrMm}mm;border:1.5px solid #000;display:flex;align-items:center;justify-content:center;font-size:7pt;font-weight:700;">QR</div>
                                ${c.showCode ? `<div style="position:absolute;left:${(c.codeX * mmPerDot).toFixed(2)}mm;top:${(c.codeY * mmPerDot).toFixed(2)}mm;font-size:6pt;font-family:monospace;white-space:nowrap;">VID-001</div>` : ''}
                                ${c.showHeader ? `<div style="position:absolute;left:${((c.headerX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.headerY * mmPerDot).toFixed(2)}mm;font-size:${c.headerFont ?? 6}pt;font-weight:700;white-space:nowrap;">${c.headerText}</div>` : ''}
                                <div style="position:absolute;left:${((c.titleX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.titleY * mmPerDot).toFixed(2)}mm;font-size:${c.titleFont ?? 7}pt;font-weight:700;white-space:nowrap;">COTTON ROLL</div>
                                <div style="position:absolute;left:${((c.variantX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.variantY * mmPerDot).toFixed(2)}mm;font-size:${c.variantFont ?? 6}pt;white-space:nowrap;">22.5kg / Blue</div>
                                ${c.showDate ? `<div style="position:absolute;left:${((c.dateX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.dateY * mmPerDot).toFixed(2)}mm;font-size:${c.dateFont ?? 5.5}pt;white-space:nowrap;">10-12-2026</div>` : ''}
                                ${c.showMrp ? `<div style="position:absolute;left:${((c.mrpX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.mrpY * mmPerDot).toFixed(2)}mm;font-size:${c.mrpFont ?? 6}pt;white-space:nowrap;">MRP: ₹500</div>` : ''}
                                ${c.showDisc ? `<div style="position:absolute;left:${((c.discX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.discY * mmPerDot).toFixed(2)}mm;font-size:${c.discFont ?? 6}pt;font-weight:700;white-space:nowrap;">Disc: ₹450</div>` : ''}
                            </div>`;
                        printRoot.innerHTML = c.columns === 2 ? mkSticker() + mkSticker() : mkSticker();
                        document.body.classList.add('pc-test-printing');
                        window.print();
                        setTimeout(() => {
                            document.body.classList.remove('pc-test-printing');
                            printRoot.innerHTML = '';
                        }, 300);
                    });

                    renderVersionsList();
                    loadFormFromVersion(versions.find(v => v.active) || versions[0]);
                })();
                </script>
                <?php endif; ?>

                <?php if (isset($visibleTabs['versions'])): ?>
                <div class="tab-pane fade <?= $activeTab === 'versions' ? 'show active' : '' ?>" id="versions-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-1"><i class="bi bi-clock-history text-primary me-2"></i>Settings &amp; QR Version History</h5>
                            <p class="text-muted small mb-0">Every time QR, UI, or system configuration values are saved, a new version snapshot is stored here.</p>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                            <?= count($settingVersions ?? []) ?> Version<?= count($settingVersions ?? []) === 1 ? '' : 's' ?>
                        </span>
                    </div>

                    <?php if (empty($settingVersions)): ?>
                        <div class="text-center py-5 border rounded-3 bg-light">
                            <i class="bi bi-clock-history fs-1 text-muted"></i>
                            <p class="text-muted mt-2 mb-0">No versions recorded yet. Save any settings tab (such as Assets QR or Theme) to create Version 1.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Version</th>
                                        <th>Section / Group</th>
                                        <th>Summary</th>
                                        <th>Changed By</th>
                                        <th>Date &amp; Time</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($settingVersions as $ver): ?>
                                        <?php
                                            $decoded = json_decode((string)($ver['settings_json'] ?? '{}'), true);
                                            if (!is_array($decoded)) $decoded = [];
                                            $groupLabel = strtoupper(str_replace('_', ' ', (string)$ver['setting_group']));
                                        ?>
                                        <tr>
                                            <td><span class="badge bg-dark font-monospace">v<?= (int)$ver['version_number'] ?></span></td>
                                            <td class="fw-semibold text-uppercase small"><?= e($groupLabel) ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark border">
                                                    <?= count($decoded) ?> setting<?= count($decoded) === 1 ? '' : 's' ?> saved
                                                </span>
                                            </td>
                                            <td class="small"><?= e((string)($ver['changed_by_name'] ?? 'Admin')) ?></td>
                                            <td class="small text-muted"><?= e((string)$ver['created_at']) ?></td>
                                            <?php
                                                $canApplyVer = Role::canAccessSettingsTab((string)$ver['setting_group'], 'edit');
                                            ?>
                                            <td class="text-end text-nowrap">
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-primary btn-view-version"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalVersionDetail"
                                                        data-ver-id="<?= (int)$ver['id'] ?>"
                                                        data-can-apply="<?= $canApplyVer ? '1' : '0' ?>"
                                                        data-version="v<?= (int)$ver['version_number'] ?>"
                                                        data-group="<?= e($groupLabel) ?>"
                                                        data-user="<?= e((string)($ver['changed_by_name'] ?? 'Admin')) ?>"
                                                        data-date="<?= e((string)$ver['created_at']) ?>"
                                                        data-json="<?= e((string)($ver['settings_json'] ?? '{}')) ?>">
                                                    <i class="bi bi-eye me-1"></i> View
                                                </button>
                                                <?php if ($canApplyVer): ?>
                                                <form method="POST"
                                                      action="<?= url('system/settings/versions/apply') ?>"
                                                      class="d-inline ms-1"
                                                      onsubmit="return confirm('Apply v<?= (int)$ver['version_number'] ?> (<?= e($groupLabel) ?>)? This will load and overwrite the current configuration for this section.');">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="version_id" value="<?= (int)$ver['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                                        <i class="bi bi-check2-circle me-1"></i> Apply
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Version Detail Modal -->
                <div class="modal fade" id="modalVersionDetail" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content border-0 shadow-lg">
                            <div class="modal-header bg-light">
                                <div>
                                    <h5 class="modal-title fw-bold mb-0">
                                        <span class="badge bg-dark font-monospace me-2" id="verModalBadge">v1</span>
                                        <span id="verModalGroup">SETTINGS</span>
                                    </h5>
                                    <small class="text-muted" id="verModalMeta"></small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3" style="width: 42%;">Setting / Option</th>
                                                <th class="pe-3">Saved Value</th>
                                            </tr>
                                        </thead>
                                        <tbody id="verModalBody"></tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="modal-footer bg-light d-flex justify-content-between align-items-center">
                                <form method="POST"
                                      action="<?= url('system/settings/versions/apply') ?>"
                                      id="verModalApplyForm"
                                      class="d-none"
                                      onsubmit="return confirm('Apply this configuration version? This will load and overwrite the current settings for this section.');">
                                    <?= CSRF::field() ?>
                                    <input type="hidden" name="version_id" id="verModalApplyId" value="">
                                    <button type="submit" class="btn btn-success btn-sm fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i> Apply This Version
                                    </button>
                                </form>
                                <button type="button" class="btn btn-secondary btn-sm ms-auto" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const applyForm = document.getElementById('verModalApplyForm');
                    const applyIdInput = document.getElementById('verModalApplyId');
                    document.querySelectorAll('.btn-view-version').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            document.getElementById('verModalBadge').textContent = btn.dataset.version || '';
                            document.getElementById('verModalGroup').textContent = btn.dataset.group || '';
                            document.getElementById('verModalMeta').textContent = 'Changed by ' + (btn.dataset.user || 'Admin') + ' on ' + (btn.dataset.date || '');
                            if (applyForm && applyIdInput) {
                                if (btn.dataset.canApply === '1' && btn.dataset.verId) {
                                    applyIdInput.value = btn.dataset.verId;
                                    applyForm.classList.remove('d-none');
                                } else {
                                    applyIdInput.value = '';
                                    applyForm.classList.add('d-none');
                                }
                            }
                            const tbody = document.getElementById('verModalBody');
                            tbody.innerHTML = '';
                            let data = {};
                            try {
                                data = JSON.parse(btn.dataset.json || '{}');
                            } catch (e) {}
                            const entries = Object.entries(data);
                            if (entries.length === 0) {
                                tbody.innerHTML = '<tr><td colspan="2" class="text-center py-4 text-muted">No settings recorded.</td></tr>';
                                return;
                            }
                            entries.forEach(function ([key, val]) {
                                if (key === 'printer_versions_json') {
                                    let pvList = [];
                                    try { pvList = typeof val === 'string' ? JSON.parse(val) : val; } catch (e) {}
                                    if (Array.isArray(pvList) && pvList.length) {
                                        pvList.forEach(function (pv, idx) {
                                            const c = pv.config || {};
                                            const tr = document.createElement('tr');
                                            const tdKey = document.createElement('td');
                                            tdKey.className = 'ps-3 fw-semibold small text-dark';
                                            tdKey.textContent = 'Layout #' + (idx + 1) + ': ' + (pv.name || pv.id || 'Unnamed');
                                            if (pv.active) {
                                                const b = document.createElement('span');
                                                b.className = 'badge bg-success ms-1';
                                                b.textContent = 'Active';
                                                tdKey.appendChild(b);
                                            }
                                            const tdVal = document.createElement('td');
                                            tdVal.className = 'pe-3 small';
                                            tdVal.textContent = `${c.widthMm ?? 40}×${c.heightMm ?? 25}mm · ${c.columns === 2 ? 'Dual Roll (2/row)' : 'Single Roll'} · Gap ${c.gapMm ?? 2}mm · QR (${c.qrX ?? 16},${c.qrY ?? 34}) Size ${c.qrCell ?? 3} · Header: ${c.headerText ?? ''}`;
                                            tr.appendChild(tdKey);
                                            tr.appendChild(tdVal);
                                            tbody.appendChild(tr);
                                        });
                                        return;
                                    }
                                }
                                const tr = document.createElement('tr');
                                const tdKey = document.createElement('td');
                                tdKey.className = 'ps-3 fw-semibold small text-dark';
                                tdKey.textContent = key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                                const tdVal = document.createElement('td');
                                tdVal.className = 'pe-3 font-monospace small text-break';
                                tdVal.textContent = (typeof val === 'object' && val !== null) ? JSON.stringify(val) : String(val);
                                tr.appendChild(tdKey);
                                tr.appendChild(tdVal);
                                tbody.appendChild(tr);
                            });
                        });
                    });
                });
                </script>

                <?php endif; ?>

                <?php if (isset($visibleTabs['assets_qr'])): ?>
                <?php $canEditSettings = Role::canAccessSettingsTab('assets_qr', 'edit'); ?>
                <div class="tab-pane fade <?= $activeTab === 'assets_qr' ? 'show active' : '' ?>" id="assets-qr-pane">
                    <form method="POST" action="<?= url('system/settings/update') ?>">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="group" value="assets_qr">
                        <fieldset <?= !$canEditSettings ? 'disabled' : '' ?>>
                            <h5 class="fw-bold text-dark mb-2"><i class="bi bi-qr-code me-2 text-primary"></i>Asset QR &amp; Variant ID</h5>
                            <p class="text-muted small mb-3">This setting affects new assets only. Standard product QR codes and POS billing remain unchanged.</p>
                            <div class="form-check form-switch">
                                <input type="hidden" name="settings[asset_variant_id_enabled]" value="false">
                                <input class="form-check-input" type="checkbox" name="settings[asset_variant_id_enabled]" value="true" id="assetVariantIdEnabled" <?= ($settings['assets_qr']['asset_variant_id_enabled'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="assetVariantIdEnabled">Generate Variant IDs (Vxxxx) for new asset QR codes</label>
                                <div class="form-text">When enabled, each new asset receives a unique Vxxxx QR ID. Scanning its QR label opens that asset’s details. Color, pattern/design, and size can be selected from the existing masters.</div>
                            </div>
                            <div class="mt-4 pt-3 border-top text-end">
                                <?php if ($canEditSettings): ?>
                                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i>Save Asset QR Settings</button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-secondary px-4" disabled><i class="bi bi-lock me-1"></i>Edit Restricted (View Only)</button>
                                <?php endif; ?>
                            </div>
                        </fieldset>
                    </form>
                </div>

                <?php endif; ?>

                <?php if (isset($visibleTabs['inventory'])): ?>
                <?php $canEditSettings = Role::canAccessSettingsTab('inventory', 'edit'); ?>
                <!-- TAB 1: INVENTORY RULES -->
                <div class="tab-pane fade <?= $activeTab === 'inventory' ? 'show active' : '' ?>" id="inventory-pane">
                    <form method="POST" action="<?= url('system/settings/update') ?>">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="group" value="inventory">
                        <fieldset <?= !$canEditSettings ? 'disabled' : '' ?>>
                        <h5 class="fw-bold text-dark mb-3"><i class="bi bi-box-seam me-2 text-primary"></i>Stock & Inventory Threshold Rules</h5>
                        
                        <?php
                        $activeReminderDays = max(1, min(365, (int)(SettingsService::get('expiry_reminder_days', 30) ?: 30)));
                        ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Default Low Stock Alert Threshold (Units)</label>
                                <input type="number" name="settings[low_stock_threshold]" class="form-control" value="<?= e($settings['inventory']['low_stock_threshold'] ?? '10') ?>" min="1">
                                <div class="form-text">Triggers automated low-stock warnings when available inventory drops below this quantity.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold d-flex align-items-center justify-content-between gap-2">
                                    <span>Dynamic Expiry Reminder Window (Days)</span>
                                    <span class="badge bg-primary-subtle text-primary border" id="settingsReminderWindowBadge">
                                        Alerting within <?= $activeReminderDays ?> day<?= $activeReminderDays === 1 ? '' : 's' ?>
                                    </span>
                                </label>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Quick expiry reminder presets">
                                        <?php foreach ([7, 15, 30, 60, 90] as $presetDay): ?>
                                            <button type="button"
                                                    class="btn <?= $activeReminderDays === $presetDay ? 'btn-primary' : 'btn-outline-primary' ?> js-settings-reminder-preset"
                                                    data-days="<?= $presetDay ?>">
                                                <?= $presetDay ?>d
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="input-group input-group-sm" style="max-width: 145px;">
                                        <span class="input-group-text bg-light fw-semibold">Days</span>
                                        <input type="number"
                                               name="settings[expiry_reminder_days]"
                                               id="settingsExpiryReminderDays"
                                               class="form-control fw-bold text-center"
                                               value="<?= $activeReminderDays ?>"
                                               min="1"
                                               max="365">
                                    </div>
                                </div>
                                <div class="form-text">Products expiring within this number of days (or already expired) are highlighted in Navbar, Reminders Drawer &amp; Reminders page.</div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-check form-switch mt-2">
                                    <input type="hidden" name="settings[audit_stock_movement]" value="false">
                                    <input class="form-check-input" type="checkbox" name="settings[audit_stock_movement]" value="true" id="auditStockCheck" <?= ($settings['inventory']['audit_stock_movement'] ?? 'true') === 'true' ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="auditStockCheck">Strict Stock Movement Audit Logging</label>
                                    <div class="form-text">Logs every individual stock increase, decrease, reserve, and transfer in `stock_transactions`.</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top text-end">
                            <?php if ($canEditSettings): ?>
                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i> Save Inventory Rules</button>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-secondary px-4" disabled><i class="bi bi-lock me-1"></i> Edit Restricted (View Only)</button>
                            <?php endif; ?>
                        </div>
                        </fieldset>
                    </form>
                </div>

                <?php endif; ?>

                <?php if (isset($visibleTabs['security'])): ?>
                <?php $canEditSettings = Role::canAccessSettingsTab('security', 'edit'); ?>
                <!-- TAB 4: SECURITY POLICIES -->
                <div class="tab-pane fade <?= $activeTab === 'security' ? 'show active' : '' ?>" id="security-pane">
                    <form method="POST" action="<?= url('system/settings/update') ?>">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="group" value="security">
                        <fieldset <?= !$canEditSettings ? 'disabled' : '' ?>>
                        <h5 class="fw-bold text-dark mb-3"><i class="bi bi-shield-lock me-2 text-primary"></i>Security & Authentication Policies</h5>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Session Timeout Duration (Minutes)</label>
                                <input type="number" name="settings[session_timeout_mins]" class="form-control" value="<?= e($settings['security']['session_timeout_mins'] ?? '60') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Max Invalid Login Attempts</label>
                                <input type="number" name="settings[max_login_attempts]" class="form-control" value="<?= e($settings['security']['max_login_attempts'] ?? '5') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Account Lockout Duration (Minutes)</label>
                                <input type="number" name="settings[lockout_duration_mins]" class="form-control" value="<?= e($settings['security']['lockout_duration_mins'] ?? '15') ?>">
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mt-4">
                                    <input type="hidden" name="settings[force_password_change]" value="false">
                                    <input class="form-check-input" type="checkbox" name="settings[force_password_change]" value="true" id="forcePassCheck" <?= ($settings['security']['force_password_change'] ?? 'false') === 'true' ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="forcePassCheck">Force Password Change on Admin Reset</label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top text-end">
                            <?php if ($canEditSettings): ?>
                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i> Save Security Policies</button>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-secondary px-4" disabled><i class="bi bi-lock me-1"></i> Edit Restricted (View Only)</button>
                            <?php endif; ?>
                        </div>
                        </fieldset>
                    </form>

                    <!-- Admin / Account Password Change -->
                    <hr class="my-4">
                    <form method="POST" action="<?= url('admin/change-password') ?>">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="redirect_to" value="settings_security">
                        <h5 class="fw-bold text-dark mb-1"><i class="bi bi-key-fill me-2 text-primary"></i>Change Account / Admin Password</h5>
                        <p class="text-muted small mb-3">Update your current login password. Once changed, your old password will no longer work.</p>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="current_password" id="settingsCurrentPassword" class="form-control" required autocomplete="current-password" placeholder="Enter current login password">
                                    <button type="button" class="btn btn-outline-secondary js-toggle-password" data-target="#settingsCurrentPassword" title="Show / Hide Password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="new_password" id="settingsNewPassword" class="form-control" required minlength="6" autocomplete="new-password" placeholder="Minimum 6 characters">
                                    <button type="button" class="btn btn-outline-secondary js-toggle-password" data-target="#settingsNewPassword" title="Show / Hide Password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="settingsConfirmPassword" class="form-control" required minlength="6" autocomplete="new-password" placeholder="Re-enter new password">
                                    <button type="button" class="btn btn-outline-secondary js-toggle-password" data-target="#settingsConfirmPassword" title="Show / Hide Password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            document.querySelectorAll('.js-toggle-password').forEach(function(btn) {
                                btn.addEventListener('click', function() {
                                    const input = document.querySelector(this.getAttribute('data-target'));
                                    if (!input) return;
                                    const isHidden = input.type === 'password';
                                    input.type = isHidden ? 'text' : 'password';
                                    const icon = this.querySelector('i');
                                    if (icon) {
                                        icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
                                    }
                                });
                            });
                        });
                        </script>
                        <div class="mt-3 text-end">
                            <button type="submit" class="btn btn-dark px-4"><i class="bi bi-shield-check me-1"></i> Update Password</button>
                        </div>
                    </form>
                </div>

                <?php endif; ?>

                <?php if (isset($visibleTabs['theme'])): ?>
                <?php $canEditSettings = Role::canAccessSettingsTab('theme', 'edit'); ?>
                <!-- TAB 5: THEME & COLORS -->
                <?php
                $themeCfg = SettingsService::getThemeConfig();
                $presetsList = $themePresets ?? SettingsService::getThemePresets();
                $currentPreset = $themeCfg['preset'] ?? 'indigo';
                ?>
                <div class="tab-pane fade <?= $activeTab === 'theme' ? 'show active' : '' ?>" id="theme-pane">
                    <form method="POST" action="<?= url('system/settings/update') ?>" id="themeSettingsForm">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="group" value="theme">
                        <input type="hidden" name="settings[theme_preset]" id="themePresetInput" value="<?= e($currentPreset) ?>">
                        <fieldset <?= !$canEditSettings ? 'disabled' : '' ?>>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h5 class="fw-bold text-dark mb-1"><i class="bi bi-palette-fill me-2 text-primary"></i>Software Theme &amp; Color Customizer</h5>
                                <p class="text-muted small mb-0">Choose a curated preset or pick custom brand colors. Changes preview live immediately before saving.</p>
                            </div>
                        </div>

                        <!-- Quick Color Presets -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <label class="form-label fw-semibold small text-uppercase text-muted mb-0">Quick Color Presets</label>
                                <span class="small text-muted"><?= count($presetsList) ?> saved preset<?= count($presetsList) === 1 ? '' : 's' ?></span>
                            </div>
                            <?php if (empty($presetsList)): ?>
                                <div class="alert alert-light border small text-muted mb-0">
                                    No quick presets currently listed. Enter a preset name below to save your own, or click <strong>Reset to Default</strong> to restore the built-in presets.
                                </div>
                            <?php else: ?>
                                <div class="row g-2">
                                    <?php foreach ($presetsList as $presetId => $preset): ?>
                                        <?php $isPresetActive = ($currentPreset === $presetId); ?>
                                        <div class="col-sm-6 col-lg-4">
                                            <div class="position-relative h-100">
                                                <button type="button"
                                                        class="btn w-100 h-100 text-start p-3 <?= $canEditSettings ? 'pe-5' : '' ?> border rounded-3 bg-white shadow-xs theme-preset-btn <?= $isPresetActive ? 'border-primary border-2 bg-light' : '' ?>"
                                                        data-preset="<?= e($presetId) ?>"
                                                        data-primary="<?= e($preset['primary']) ?>"
                                                        data-sidebar-bg="<?= e($preset['sidebar_bg']) ?>"
                                                        data-sidebar-text="<?= e($preset['sidebar_text']) ?>"
                                                        data-navbar-bg="<?= e($preset['navbar_bg']) ?>"
                                                        data-page-bg="<?= e($preset['page_bg']) ?>">
                                                    <div class="d-flex justify-content-between align-items-center gap-1 mb-2">
                                                        <div class="d-flex align-items-center gap-1 text-truncate">
                                                            <span class="fw-semibold text-dark small text-truncate"><?= e($preset['label']) ?></span>
                                                            <?php if (!empty($preset['is_custom'])): ?>
                                                                <span class="badge bg-primary-subtle text-primary border" style="font-size: 9px;">Custom</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <i class="bi bi-check-circle-fill text-primary preset-check flex-shrink-0 <?= $isPresetActive ? '' : 'd-none' ?>"></i>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1">
                                                        <span class="rounded-circle border" style="width: 20px; height: 20px; background: <?= e($preset['sidebar_bg']) ?>;" title="Sidebar"></span>
                                                        <span class="rounded-circle border" style="width: 20px; height: 20px; background: <?= e($preset['primary']) ?>;" title="Primary Accent"></span>
                                                        <span class="rounded-circle border" style="width: 20px; height: 20px; background: <?= e($preset['navbar_bg']) ?>;" title="Top Bar"></span>
                                                        <span class="rounded-circle border" style="width: 20px; height: 20px; background: <?= e($preset['page_bg']) ?>;" title="Page Background"></span>
                                                    </div>
                                                </button>
                                                <?php if ($canEditSettings): ?>
                                                    <button type="button"
                                                            class="btn btn-sm btn-link text-danger p-1 position-absolute top-0 end-0 mt-2 me-2 theme-preset-delete-btn"
                                                            data-delete-preset="<?= e($presetId) ?>"
                                                            data-preset-label="<?= e($preset['label']) ?>"
                                                            title="Delete preset <?= e($preset['label']) ?>"
                                                            aria-label="Delete preset <?= e($preset['label']) ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-4 align-items-start">
                            <!-- Custom Color Pickers -->
                            <div class="col-lg-7">
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="row g-3">
                                        <?php
                                        $colorFields = [
                                            ['key' => 'theme_primary',      'label' => 'Primary Accent Color',       'desc' => 'Buttons, links, badges, active highlights', 'val' => $themeCfg['primary']],
                                            ['key' => 'theme_sidebar_bg',   'label' => 'Sidebar Background',         'desc' => 'Left navigation menu background',           'val' => $themeCfg['sidebar_bg']],
                                            ['key' => 'theme_sidebar_text', 'label' => 'Sidebar Menu Text',          'desc' => 'Inactive navigation links and icons',       'val' => $themeCfg['sidebar_text']],
                                            ['key' => 'theme_navbar_bg',    'label' => 'Top Header Background',      'desc' => 'Top breadcrumb and user toolbar',           'val' => $themeCfg['navbar_bg']],
                                            ['key' => 'theme_page_bg',      'label' => 'Page Content Background',    'desc' => 'Main workspace canvas background',          'val' => $themeCfg['page_bg']],
                                        ];
                                        foreach ($colorFields as $cf):
                                            $fieldId = 'picker_' . $cf['key'];
                                        ?>
                                            <div class="col-sm-6">
                                                <label class="form-label fw-semibold mb-1" for="<?= e($fieldId) ?>"><?= e($cf['label']) ?></label>
                                                <div class="input-group input-group-sm">
                                                    <input type="color"
                                                           class="form-control form-control-color theme-color-picker"
                                                           id="<?= e($fieldId) ?>"
                                                           name="settings[<?= e($cf['key']) ?>]"
                                                           value="<?= e($cf['val']) ?>"
                                                           data-theme-key="<?= e($cf['key']) ?>"
                                                           title="Choose <?= e($cf['label']) ?>">
                                                    <input type="text"
                                                           class="form-control font-monospace text-uppercase theme-hex-input"
                                                           maxlength="7"
                                                           value="<?= e($cf['val']) ?>"
                                                           data-hex-for="<?= e($fieldId) ?>"
                                                           aria-label="<?= e($cf['label']) ?> hex code">
                                                </div>
                                                <div class="form-text small"><?= e($cf['desc']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Live Mini UI Preview -->
                            <div class="col-lg-5">
                                <label class="form-label fw-semibold small text-uppercase text-muted mb-2">Live Preview</label>
                                <div class="border rounded-3 overflow-hidden shadow-sm" id="themeMiniPreview" style="min-height: 230px; background: <?= e($themeCfg['page_bg']) ?>;">
                                    <div class="d-flex" style="min-height: 230px;">
                                        <div id="previewSidebar" class="p-3 d-flex flex-column gap-2" style="width: 115px; background: <?= e($themeCfg['sidebar_bg']) ?>; color: <?= e($themeCfg['sidebar_text']) ?>;">
                                            <div class="fw-bold small text-white d-flex align-items-center gap-1 mb-1">
                                                <i class="bi bi-boxes" id="previewBrandIcon" style="color: <?= e($themeCfg['primary']) ?>;"></i>
                                                <span>GRM</span>
                                            </div>
                                            <div class="small px-2 py-1 rounded text-white fw-semibold" id="previewActiveLink" style="background: rgba(<?= e($themeCfg['primary_rgb']) ?>, 0.22); border-left: 3px solid <?= e($themeCfg['primary']) ?>; font-size: 11px;">Dashboard</div>
                                            <div class="small px-2 py-1" style="font-size: 11px;">All Modules</div>
                                            <div class="small px-2 py-1" style="font-size: 11px;">Billing</div>
                                            <div class="small px-2 py-1" style="font-size: 11px;">Settings</div>
                                        </div>
                                        <div class="flex-grow-1 d-flex flex-column">
                                            <div id="previewNavbar" class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center" style="background: <?= e($themeCfg['navbar_bg']) ?>;">
                                                <span class="small fw-semibold text-dark" style="font-size: 11px;"><i class="bi bi-house-door me-1" id="previewHomeIcon" style="color: <?= e($themeCfg['primary']) ?>;"></i>Home / Settings</span>
                                                <span class="badge" id="previewBadge" style="background: <?= e($themeCfg['primary']) ?>; font-size: 10px;">ADMIN</span>
                                            </div>
                                            <div class="p-3 flex-grow-1">
                                                <div class="card border-0 shadow-xs mb-2">
                                                    <div class="card-body p-2">
                                                        <div class="fw-bold small text-dark mb-1">Sample Card</div>
                                                        <div class="text-muted" style="font-size: 11px;">Live color styling across buttons &amp; links</div>
                                                        <div class="mt-2 d-flex gap-2">
                                                            <span class="btn btn-sm py-0 px-2 text-white" id="previewPrimaryBtn" style="background: <?= e($themeCfg['primary']) ?>; font-size: 11px;">Primary Action</span>
                                                            <span class="btn btn-sm py-0 px-2 border" id="previewOutlineBtn" style="color: <?= e($themeCfg['primary']) ?>; border-color: <?= e($themeCfg['primary']) ?> !important; font-size: 11px;">Outline</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($canEditSettings): ?>
                        <div class="mt-4 p-3 border rounded-3 bg-light">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold mb-1" for="customPresetNameInput">
                                        <i class="bi bi-bookmark-plus text-primary me-1"></i>Save Current Colors to Quick Color Presets
                                    </label>
                                    <input type="text"
                                           name="preset_name"
                                           id="customPresetNameInput"
                                           maxlength="50"
                                           class="form-control"
                                           placeholder="Enter a preset name (e.g. Store Gold &amp; Navy)">
                                </div>
                                <div class="col-md-4 d-grid">
                                    <button type="submit"
                                            formaction="<?= url('system/settings/presets/save') ?>"
                                            id="saveQuickPresetBtn"
                                            class="btn btn-outline-primary fw-semibold">
                                        <i class="bi bi-plus-circle me-1"></i> Add to Quick Presets
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <?php if ($canEditSettings): ?>
                                <button type="submit" name="reset_theme_defaults" value="1" class="btn btn-outline-secondary" onclick="return confirm('Reset software colors back to Indigo Classic defaults?');">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset to Default
                                </button>
                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i> Save Theme &amp; Colors</button>
                            <?php else: ?>
                                <span></span>
                                <button type="button" class="btn btn-outline-secondary px-4" disabled><i class="bi bi-lock me-1"></i> Edit Restricted (View Only)</button>
                            <?php endif; ?>
                        </div>
                        </fieldset>
                    </form>
                    <?php if ($canEditSettings): ?>
                    <form method="POST" action="<?= url('system/settings/presets/delete') ?>" id="deleteThemePresetForm" class="d-none">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="preset_id" id="deletePresetIdInput" value="">
                    </form>
                    <?php endif; ?>
                </div>

                <?php endif; ?>
                <?php if ($canViewBackup): ?>
                <?php $canEditSettings = Role::canAccessSettingsTab('backup', 'edit'); ?>
                <!-- TAB 5: DATA BACKUP & AUTO-SCHEDULE -->
                <?php
                    $bCfg = $settings['backup'] ?? [];
                    $autoEnabled = ($bCfg['auto_backup_enabled'] ?? 'true') !== 'false';
                    $autoFreq = strtolower(trim((string)($bCfg['auto_backup_frequency'] ?? 'monthly')));
                    if (!in_array($autoFreq, ['monthly', 'weekly', 'daily', 'specific_date'], true)) {
                        $autoFreq = 'monthly';
                    }
                    $rawAutoDay = (int)($bCfg['auto_backup_day'] ?? 1);
                    $autoDay = ($rawAutoDay === -1) ? -1 : max(1, min(31, $rawAutoDay));
                    $autoWeekday = max(1, min(7, (int)($bCfg['auto_backup_weekday'] ?? 1)));
                    $autoSpecificDate = (string)($bCfg['auto_backup_specific_date'] ?? date('Y-m-d'));
                    $autoSendTime = (string)($bCfg['auto_backup_send_time'] ?? '00:00');
                    $autoDataRange = strtolower(trim((string)($bCfg['auto_backup_data_range'] ?? 'current_month')));
                    if (!in_array($autoDataRange, ['current_month', 'previous_month', 'last_7_days', 'last_30_days', 'custom'], true)) {
                        $autoDataRange = 'current_month';
                    }
                    $autoRangeStart = (string)($bCfg['auto_backup_range_start'] ?? date('Y-m-01'));
                    $autoRangeEnd = (string)($bCfg['auto_backup_range_end'] ?? date('Y-m-d'));
                    $autoFormat = (string)($bCfg['auto_backup_format'] ?? 'ALL');
                    $primaryEmail = (string)($bCfg['auto_backup_email'] ?? env('BACKUP_EMAIL', ''));
                    $secondaryEmail = (string)($bCfg['auto_backup_secondary_email'] ?? '');
                    $lastRunAt = (string)($bCfg['auto_backup_last_run_at'] ?? '');
                    $lastStatus = (string)($bCfg['auto_backup_last_status'] ?? '');
                    $weekdaysMap = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
                    $nextScheduleText = class_exists('BackupService') && method_exists('BackupService', 'getAutoBackupScheduleSummary')
                        ? BackupService::getAutoBackupScheduleSummary()
                        : '';
                ?>
                <div class="tab-pane fade <?= $activeTab === 'backup' ? 'show active' : '' ?>" id="backup-pane">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <div>
                            <h5 class="fw-bold text-dark mb-1"><i class="bi bi-cloud-check text-primary me-2"></i>Whole Data Backup &amp; Auto-Schedule</h5>
                            <p class="text-muted small mb-0">Configure which date &amp; time automated backups send to Primary &amp; Secondary emails, what report period to include, or download/restore manual archives.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($canRestoreBackup): ?>
                                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" data-bs-toggle="modal" data-bs-target="#importBackupModal">
                                    <i class="bi bi-upload me-1"></i> Import &amp; Restore Backup
                                </button>
                            <?php endif; ?>
                            <?php if ($canRestoreBackup): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#wipeTestDataModal">
                                    <i class="bi bi-trash3 me-1"></i> Reset Test Data
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 1. Auto-Backup Schedule & Date Configuration -->
                    <div class="card border shadow-xs rounded-3 mb-4">
                        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="fw-bold small text-uppercase text-secondary"><i class="bi bi-calendar-check me-1 text-primary"></i>Auto-Backup Date &amp; Email Configuration</span>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <?php if ($nextScheduleText !== ''): ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle small">
                                        <i class="bi bi-alarm me-1"></i><?= e($nextScheduleText) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($lastRunAt !== ''): ?>
                                    <span class="badge bg-info-subtle text-dark border small">
                                        Last Run: <?= e($lastRunAt) ?><?= $lastStatus !== '' ? ' · ' . e($lastStatus) : '' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <form method="POST" action="<?= url('system/settings/update') ?>">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="group" value="backup">
                                <fieldset <?= !$canEditSettings ? 'disabled' : '' ?>>
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <div class="form-check form-switch">
                                                <input type="hidden" name="settings[auto_backup_enabled]" value="false">
                                                <input class="form-check-input" type="checkbox" name="settings[auto_backup_enabled]" value="true" id="autoBackupEnabledSwitch" <?= $autoEnabled ? 'checked' : '' ?>>
                                                <label class="form-check-label fw-semibold" for="autoBackupEnabledSwitch">Enable Automated Backup Delivery</label>
                                                <div class="form-text">Automatically generates the whole-data backup on the configured schedule date/time and emails it to both configured addresses.</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold small">Send Schedule Frequency</label>
                                            <select name="settings[auto_backup_frequency]" id="autoBackupFreqSelect" class="form-select" onchange="toggleAutoBackupScheduleFields()">
                                                <option value="monthly" <?= $autoFreq === 'monthly' ? 'selected' : '' ?>>Monthly (Selected Date)</option>
                                                <option value="weekly" <?= $autoFreq === 'weekly' ? 'selected' : '' ?>>Weekly (Selected Weekday)</option>
                                                <option value="daily" <?= $autoFreq === 'daily' ? 'selected' : '' ?>>Daily (Every Day)</option>
                                                <option value="specific_date" <?= $autoFreq === 'specific_date' ? 'selected' : '' ?>>Specific Calendar Date</option>
                                            </select>
                                            <div class="form-text">Choose how often auto-backup runs.</div>
                                        </div>
                                        <div class="col-md-3 <?= $autoFreq !== 'monthly' ? 'd-none' : '' ?>" id="backupMonthlyDayWrap">
                                            <label class="form-label fw-semibold small">Monthly Date to Send (1–31)</label>
                                            <select name="settings[auto_backup_day]" class="form-select">
                                                <?php for ($d = 1; $d <= 31; $d++): ?>
                                                    <option value="<?= $d ?>" <?= $autoDay === $d ? 'selected' : '' ?>>Day <?= $d ?> of every month</option>
                                                <?php endfor; ?>
                                                <option value="-1" <?= $autoDay === -1 ? 'selected' : '' ?>>Last Day of every month (28–31)</option>
                                            </select>
                                            <div class="form-text">Supports any day (1–31) or month-end.</div>
                                        </div>
                                        <div class="col-md-3 <?= $autoFreq !== 'weekly' ? 'd-none' : '' ?>" id="backupWeeklyDayWrap">
                                            <label class="form-label fw-semibold small">Weekly Day to Send</label>
                                            <select name="settings[auto_backup_weekday]" class="form-select">
                                                <?php foreach ($weekdaysMap as $wNum => $wLabel): ?>
                                                    <option value="<?= $wNum ?>" <?= $autoWeekday === $wNum ? 'selected' : '' ?>>Every <?= e($wLabel) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">Weekly recurring delivery day.</div>
                                        </div>
                                        <div class="col-md-3 <?= $autoFreq !== 'specific_date' ? 'd-none' : '' ?>" id="backupSpecificDateWrap">
                                            <label class="form-label fw-semibold small">Specific Date to Send <span class="text-danger">*</span></label>
                                            <input type="date" name="settings[auto_backup_specific_date]" class="form-control" value="<?= e($autoSpecificDate) ?>">
                                            <div class="form-text">Backup dispatches on this exact date.</div>
                                        </div>
                                        <div class="col-md-3 <?= $autoFreq !== 'daily' ? 'd-none' : '' ?>" id="backupDailyInfoWrap">
                                            <label class="form-label fw-semibold small">Daily Delivery</label>
                                            <div class="form-control bg-light text-muted small">Every calendar day</div>
                                            <div class="form-text">Runs once per day after the configured time.</div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label fw-semibold small">Send After Time</label>
                                            <input type="time" name="settings[auto_backup_send_time]" class="form-control" value="<?= e($autoSendTime) ?>">
                                            <div class="form-text">Earliest send time.</div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">Report Data Date Range</label>
                                            <select name="settings[auto_backup_data_range]" id="autoBackupRangeSelect" class="form-select" onchange="toggleAutoBackupScheduleFields()">
                                                <option value="current_month" <?= $autoDataRange === 'current_month' ? 'selected' : '' ?>>Current Month (1st of Month to Run Date)</option>
                                                <option value="previous_month" <?= $autoDataRange === 'previous_month' ? 'selected' : '' ?>>Previous Full Month (Recommended for Day 1)</option>
                                                <option value="last_7_days" <?= $autoDataRange === 'last_7_days' ? 'selected' : '' ?>>Last 7 Days</option>
                                                <option value="last_30_days" <?= $autoDataRange === 'last_30_days' ? 'selected' : '' ?>>Last 30 Days</option>
                                                <option value="custom" <?= $autoDataRange === 'custom' ? 'selected' : '' ?>>Custom Report Date Range</option>
                                            </select>
                                            <div class="form-text">Select which dates' report data gets sent.</div>
                                        </div>
                                        <div class="col-md-3 <?= $autoDataRange !== 'custom' ? 'd-none' : '' ?>" id="backupCustomRangeStartWrap">
                                            <label class="form-label fw-semibold small">Data From Date</label>
                                            <input type="date" name="settings[auto_backup_range_start]" class="form-control" value="<?= e($autoRangeStart) ?>">
                                        </div>
                                        <div class="col-md-3 <?= $autoDataRange !== 'custom' ? 'd-none' : '' ?>" id="backupCustomRangeEndWrap">
                                            <label class="form-label fw-semibold small">Data To Date</label>
                                            <input type="date" name="settings[auto_backup_range_end]" class="form-control" value="<?= e($autoRangeEnd) ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">Auto-Backup Package Content</label>
                                            <select name="settings[auto_backup_format]" class="form-select">
                                                <option value="ALL" <?= $autoFormat === 'ALL' ? 'selected' : '' ?>>Whole DB + Excel + PDF Reports</option>
                                                <option value="DB_AND_EXCEL" <?= $autoFormat === 'DB_AND_EXCEL' ? 'selected' : '' ?>>Whole DB + Excel Report (.xlsx)</option>
                                                <option value="DB_AND_PDF" <?= $autoFormat === 'DB_AND_PDF' ? 'selected' : '' ?>>Whole DB + PDF Report (.pdf)</option>
                                                <option value="DB_ONLY" <?= $autoFormat === 'DB_ONLY' ? 'selected' : '' ?>>Database SQL/ZIP Only</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">Primary Backup Email <span class="text-danger">*</span></label>
                                            <input type="email" name="settings[auto_backup_email]" class="form-control" value="<?= e($primaryEmail) ?>" placeholder="primary@example.com">
                                            <div class="form-text">Primary recipient for scheduled backups.</div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold small">Secondary Backup Email</label>
                                            <input type="email" name="settings[auto_backup_secondary_email]" class="form-control" value="<?= e($secondaryEmail) ?>" placeholder="secondary@example.com">
                                            <div class="form-text">Optional secondary / CC backup email.</div>
                                        </div>
                                    </div>
                                </fieldset>
                                    <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php if ($canCreateBackup): ?>
                                                <button type="submit" formaction="<?= url('system/backup/run-auto-now') ?>" class="btn btn-outline-info btn-sm fw-semibold" onclick="return confirm('Run the auto-backup now using your configured data range and email it to Primary & Secondary addresses?');">
                                                    <i class="bi bi-send-check me-1"></i> Run Auto-Backup Now
                                                </button>
                                                <button type="submit" formaction="<?= url('system/backup/download-local') ?>" class="btn btn-outline-success btn-sm fw-semibold" id="btnDownloadAutoConfigLocal">
                                                    <i class="bi bi-download me-1"></i> Download Local Backup
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($canEditSettings): ?>
                                            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i> Save Auto-Backup Config</button>
                                        <?php endif; ?>
                                    </div>
                            </form>
                        </div>
                    </div>

                    <!-- 2. Manual Local Backup Download & Saved Archives -->
                    <div class="card border shadow-xs rounded-3">
                        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="fw-bold small text-uppercase text-secondary"><i class="bi bi-hdd-stack me-1 text-success"></i>Manual Local Download &amp; Saved Archives</span>
                            <span class="badge bg-secondary-subtle text-dark border small"><?= count($backups ?? []) ?> Archive<?= count($backups ?? []) === 1 ? '' : 's' ?></span>
                        </div>
                        <div class="card-body p-3">
                            <?php if ($canCreateBackup): ?>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <a href="<?= url('system/backup/export-sql') ?>" class="btn btn-sm btn-outline-primary fw-semibold">
                                    <i class="bi bi-filetype-sql me-1"></i> Download DB (.sql)
                                </a>
                                <a href="<?= url('system/backup/export-zip') ?>" class="btn btn-sm btn-outline-primary fw-semibold">
                                    <i class="bi bi-file-earmark-zip me-1"></i> Download DB (.zip)
                                </a>
                                <a href="<?= url('system/backup/export-report?format=EXCEL&start_date=' . urlencode(date('Y-m-01')) . '&end_date=' . urlencode(date('Y-m-d'))) ?>" class="btn btn-sm btn-outline-success fw-semibold">
                                    <i class="bi bi-file-earmark-excel me-1"></i> Download Excel Report (.xlsx)
                                </a>
                                <a href="<?= url('system/backup/export-report?format=PDF&start_date=' . urlencode(date('Y-m-01')) . '&end_date=' . urlencode(date('Y-m-d'))) ?>" class="btn btn-sm btn-outline-danger fw-semibold">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF Report (.pdf)
                                </a>
                            </div>

                            <form method="POST" action="<?= url('system/backup/download-local') ?>" class="row g-2 align-items-end bg-light border rounded-3 p-3 mb-4">
                                <?= CSRF::field() ?>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Package Content</label>
                                    <select name="package_type" class="form-select form-select-sm">
                                        <option value="ALL">Whole DB + Excel + PDF Reports (.zip)</option>
                                        <option value="DB_AND_EXCEL">Whole DB + Excel Report (.zip)</option>
                                        <option value="DB_AND_PDF">Whole DB + PDF Report (.zip)</option>
                                        <option value="DB_ONLY">Database SQL Only (.zip)</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Report From Date</label>
                                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e(date('Y-m-01')) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Report To Date</label>
                                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="submit" class="btn btn-success btn-sm fw-semibold">
                                        <i class="bi bi-download me-1"></i> Download ZIP
                                    </button>
                                </div>
                            </form>
                            <?php endif; ?>

                            <?php if (empty($backups)): ?>
                                <div class="text-center py-4 text-muted small border rounded-3 bg-light">
                                    <i class="bi bi-archive fs-4 d-block mb-1"></i>
                                    No saved backup archives on server yet. Click <strong>Download Local Backup</strong> or <strong>Download ZIP</strong> above to generate and download one.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive border rounded-3">
                                    <?php if ($canDeleteBackup): ?>
                                    <form method="POST" action="<?= url('system/backup/bulk-delete') ?>" id="bulkDeleteBackupsForm" class="d-flex align-items-center justify-content-between px-3 py-2 bg-light border-bottom" onsubmit="return confirm('Delete all selected backup archives?');">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="redirect_to" value="settings">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" id="selectAllBackups">
                                            <label class="form-check-label small fw-semibold text-secondary" for="selectAllBackups">Select All</label>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="submit" class="btn btn-xs btn-danger py-1 px-2 fw-semibold" id="bulkDeleteBackupsBtn" disabled>
                                                <i class="bi bi-trash me-1"></i>Delete Selected (<span id="selectedBackupsCount">0</span>)
                                            </button>
                                            <button type="submit" form="deleteAllBackupsForm" class="btn btn-xs btn-outline-danger py-1 px-2 fw-semibold">
                                                <i class="bi bi-trash3 me-1"></i>Delete All
                                            </button>
                                        </div>
                                    </form>
                                    <form method="POST" action="<?= url('system/backup/delete-all') ?>" id="deleteAllBackupsForm" class="d-none" onsubmit="return confirm('Delete ALL backup archives permanently?');">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="redirect_to" value="settings">
                                    </form>
                                    <?php endif; ?>
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <?php if ($canDeleteBackup): ?><th class="ps-3" style="width:36px;"></th><?php endif; ?>
                                                <th class="ps-3">Filename</th>
                                                <th>Type</th>
                                                <th>Size</th>
                                                <th>Created At</th>
                                                <th class="text-end pe-3">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($backups, 0, 15) as $bk): ?>
                                                <tr>
                                                    <?php if ($canDeleteBackup): ?>
                                                    <td class="ps-3">
                                                        <input class="form-check-input backup-row-cb" type="checkbox" name="filenames[]" value="<?= e((string)($bk['filename'] ?? '')) ?>" form="bulkDeleteBackupsForm">
                                                    </td>
                                                    <?php endif; ?>
                                                    <td class="ps-3 font-monospace small fw-semibold text-dark"><?= e((string)($bk['filename'] ?? '')) ?></td>
                                                    <td><span class="badge bg-light text-dark border small"><?= e((string)($bk['type'] ?? 'BACKUP')) ?></span></td>
                                                    <td class="small text-muted"><?= e((string)($bk['size_formatted'] ?? '')) ?></td>
                                                    <td class="small text-muted"><?= e((string)($bk['created_at'] ?? '')) ?></td>
                                                    <td class="text-end pe-3 text-nowrap">
                                                        <?php if ($canCreateBackup): ?>
                                                            <a href="<?= url('system/backup/download/' . urlencode((string)$bk['filename'])) ?>" class="btn btn-xs btn-outline-success py-0 px-2 fw-semibold">
                                                                <i class="bi bi-download me-1"></i>Download
                                                            </a>
                                                        <?php endif; ?>
                                                        <?php if ($canDeleteBackup): ?>
                                                            <form method="POST" action="<?= url('system/backup/delete/' . urlencode((string)$bk['filename'])) ?>" class="d-inline ms-1" onsubmit="return confirm('Delete backup archive <?= e((string)$bk['filename']) ?>?');">
                                                                <?= CSRF::field() ?>
                                                                <input type="hidden" name="redirect_to" value="settings">
                                                                <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-2" title="Delete">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                    <?php if ($canDeleteBackup): ?>
                                    <script>
                                    (function() {
                                        const selectAll = document.getElementById('selectAllBackups');
                                        const cbs = document.querySelectorAll('.backup-row-cb');
                                        const btn = document.getElementById('bulkDeleteBackupsBtn');
                                        const cnt = document.getElementById('selectedBackupsCount');
                                        function sync() {
                                            const checked = document.querySelectorAll('.backup-row-cb:checked').length;
                                            if (cnt) cnt.textContent = checked;
                                            if (btn) btn.disabled = checked === 0;
                                        }
                                        if (selectAll) {
                                            selectAll.addEventListener('change', function() {
                                                cbs.forEach(cb => cb.checked = selectAll.checked);
                                                sync();
                                            });
                                        }
                                        cbs.forEach(cb => cb.addEventListener('change', sync));
                                    })();
                                    </script>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <!-- TAB 6: POS TERMINAL CONFIG -->
                <?php $posCfg = SettingsService::getPosReceiptConfig(); ?>
                <div class="tab-pane fade <?= $activeTab === 'pos_terminal' ? 'show active' : '' ?>" id="pos-terminal-pane">
                    <form method="POST" action="<?= url('system/settings/update') ?>" id="posTerminalConfigForm">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="group" value="pos_terminal">
                        <fieldset <?= !$canEditSettings ? 'disabled' : '' ?>>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1">
                                        <i class="bi bi-printer me-2 text-primary"></i>POS Terminal Receipt Print Config &amp; Live Preview
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        Adjust left/right thermal margins, font darkness, roll width, typography, and bill fields. Changes preview live and dynamically apply to all POS bills once saved.
                                    </p>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="posReceiptResetDefaultBtn">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Default
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="posReceiptTestPrintBtn">
                                        <i class="bi bi-printer me-1"></i>Test Print Preview
                                    </button>
                                </div>
                            </div>

                            <div class="row g-4 align-items-start">
                                <!-- Left Column: Terminal Layout, Alignment, Darkness & Typography -->
                                <div class="col-lg-7">
                                    <div class="card border bg-light bg-opacity-50 rounded-3">
                                        <div class="card-body p-3">
                                            <div class="row g-3">
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Thermal Paper Width</label>
                                                    <select name="settings[pos_paper_width]" id="posPaperWidthInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="80mm" <?= $posCfg['paper_width'] === '80mm' ? 'selected' : '' ?>>80mm Standard Roll (76mm print)</option>
                                                        <option value="58mm" <?= $posCfg['paper_width'] === '58mm' ? 'selected' : '' ?>>58mm Compact Roll (54mm print)</option>
                                                    </select>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Receipt Font Family</label>
                                                    <select name="settings[pos_font_family]" id="posFontFamilyInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="monospace" <?= $posCfg['font_family'] === 'monospace' ? 'selected' : '' ?>>Thermal Monospace (Default)</option>
                                                        <option value="sans" <?= $posCfg['font_family'] === 'sans' ? 'selected' : '' ?>>Modern Sans-Serif</option>
                                                        <option value="serif" <?= $posCfg['font_family'] === 'serif' ? 'selected' : '' ?>>Classic Serif</option>
                                                    </select>
                                                </div>

                                                <!-- Left & Right Adjustment -->
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold small mb-1">
                                                        <i class="bi bi-align-start text-primary me-1"></i>Left Adjustment / Margin (mm)
                                                    </label>
                                                    <div class="input-group input-group-sm">
                                                        <button type="button" class="btn btn-outline-secondary js-pos-step" data-target="posMarginLeftInput" data-step="-0.5" title="Shift further left">
                                                            <i class="bi bi-dash"></i>
                                                        </button>
                                                        <input type="number"
                                                               name="settings[pos_margin_left]"
                                                               id="posMarginLeftInput"
                                                               class="form-control text-center fw-semibold js-pos-live-input"
                                                               value="<?= e((string)$posCfg['margin_left']) ?>"
                                                               min="-8"
                                                               max="20"
                                                               step="0.5">
                                                        <span class="input-group-text bg-white text-muted">mm</span>
                                                        <button type="button" class="btn btn-outline-secondary js-pos-step" data-target="posMarginLeftInput" data-step="0.5" title="Shift right (add left margin)">
                                                            <i class="bi bi-plus"></i>
                                                        </button>
                                                    </div>
                                                    <div class="form-text">Negative pulls content left; positive adds left padding (-8 to 20mm).</div>
                                                </div>

                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold small mb-1">
                                                        <i class="bi bi-align-end text-primary me-1"></i>Right Adjustment / Margin (mm)
                                                    </label>
                                                    <div class="input-group input-group-sm">
                                                        <button type="button" class="btn btn-outline-secondary js-pos-step" data-target="posMarginRightInput" data-step="-0.5" title="Reduce right margin">
                                                            <i class="bi bi-dash"></i>
                                                        </button>
                                                        <input type="number"
                                                               name="settings[pos_margin_right]"
                                                               id="posMarginRightInput"
                                                               class="form-control text-center fw-semibold js-pos-live-input"
                                                               value="<?= e((string)$posCfg['margin_right']) ?>"
                                                               min="-8"
                                                               max="20"
                                                               step="0.5">
                                                        <span class="input-group-text bg-white text-muted">mm</span>
                                                        <button type="button" class="btn btn-outline-secondary js-pos-step" data-target="posMarginRightInput" data-step="0.5" title="Increase right margin">
                                                            <i class="bi bi-plus"></i>
                                                        </button>
                                                    </div>
                                                    <div class="form-text">Controls right edge clearance to prevent cutoff (-8 to 20mm).</div>
                                                </div>

                                                <!-- Font Size, Weight & Darkness -->
                                                <div class="col-sm-4">
                                                    <label class="form-label fw-semibold small">POS Font Size (px)</label>
                                                    <input type="number"
                                                           name="settings[pos_font_size]"
                                                           id="posFontSizeInput"
                                                           class="form-control form-control-sm js-pos-live-input"
                                                           value="<?= e((string)$posCfg['font_size']) ?>"
                                                           min="8"
                                                           max="24"
                                                           step="0.5">
                                                    <div class="form-text">Default: 12.5px</div>
                                                </div>

                                                <div class="col-sm-4">
                                                    <label class="form-label fw-semibold small">POS Font Weight</label>
                                                    <select name="settings[pos_font_weight]" id="posFontWeightInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="400" <?= (int)$posCfg['font_weight'] === 400 ? 'selected' : '' ?>>400 (Normal)</option>
                                                        <option value="500" <?= (int)$posCfg['font_weight'] === 500 ? 'selected' : '' ?>>500 (Medium)</option>
                                                        <option value="600" <?= (int)$posCfg['font_weight'] === 600 ? 'selected' : '' ?>>600 (Semi-Bold)</option>
                                                        <option value="700" <?= (int)$posCfg['font_weight'] === 700 ? 'selected' : '' ?>>700 (Bold)</option>
                                                        <option value="800" <?= (int)$posCfg['font_weight'] === 800 ? 'selected' : '' ?>>800 (Extra Bold)</option>
                                                    </select>
                                                </div>

                                                <div class="col-sm-4">
                                                    <label class="form-label fw-semibold small">Font Darkness (Ink)</label>
                                                    <select name="settings[pos_font_darkness]" id="posFontDarknessInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="standard" <?= $posCfg['font_darkness'] === 'standard' ? 'selected' : '' ?>>Standard (75%)</option>
                                                        <option value="dark" <?= $posCfg['font_darkness'] === 'dark' ? 'selected' : '' ?>>Dark Ink (90%)</option>
                                                        <option value="extra_dark" <?= $posCfg['font_darkness'] === 'extra_dark' ? 'selected' : '' ?>>Extra Dark / Jet Black (100%)</option>
                                                        <option value="ultra_black" <?= $posCfg['font_darkness'] === 'ultra_black' ? 'selected' : '' ?>>Ultra Heavy Thermal Black (120%)</option>
                                                    </select>
                                                </div>

                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold small">Line Spacing</label>
                                                    <select name="settings[pos_line_height]" id="posLineHeightInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="1.15" <?= abs($posCfg['line_height'] - 1.15) < 0.05 ? 'selected' : '' ?>>1.15 (Compact)</option>
                                                        <option value="1.25" <?= abs($posCfg['line_height'] - 1.25) < 0.05 ? 'selected' : '' ?>>1.25 (Tight)</option>
                                                        <option value="1.35" <?= abs($posCfg['line_height'] - 1.35) < 0.05 ? 'selected' : '' ?>>1.35 (Balanced)</option>
                                                        <option value="1.5" <?= abs($posCfg['line_height'] - 1.50) < 0.05 ? 'selected' : '' ?>>1.50 (Relaxed)</option>
                                                    </select>
                                                </div>

                                                <div class="col-sm-6 d-flex align-items-center">
                                                    <div class="form-check form-switch mt-3">
                                                        <input type="hidden" name="settings[pos_force_bold]" value="false">
                                                        <input class="form-check-input js-pos-live-input"
                                                               type="checkbox"
                                                               name="settings[pos_force_bold]"
                                                               value="true"
                                                               id="posForceBoldInput"
                                                               <?= $posCfg['force_bold'] ? 'checked' : '' ?>>
                                                        <label class="form-check-label fw-semibold" for="posForceBoldInput">Force Bolder Thermal Print</label>
                                                        <div class="form-text">Locks minimum 700 bold + Jet Black ink.</div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Dynamic Text Sizes (Coupons, Exchange &amp; Remaining)</label>
                                                    <div class="row g-2">
                                                        <div class="col-sm-4">
                                                            <label class="form-label small fw-medium mb-1" for="posCouponFontSizeInput">Coupons Text Size (px)</label>
                                                            <input type="number"
                                                                   name="settings[pos_coupon_font_size]"
                                                                   id="posCouponFontSizeInput"
                                                                   class="form-control form-control-sm js-pos-live-input"
                                                                   value="<?= e((string)$posCfg['coupon_font_size']) ?>"
                                                                   min="7"
                                                                   max="22"
                                                                   step="0.5">
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <label class="form-label small fw-medium mb-1" for="posExchangeFontSizeInput">Exchange Values Size (px)</label>
                                                            <input type="number"
                                                                   name="settings[pos_exchange_font_size]"
                                                                   id="posExchangeFontSizeInput"
                                                                   class="form-control form-control-sm js-pos-live-input"
                                                                   value="<?= e((string)$posCfg['exchange_font_size']) ?>"
                                                                   min="7"
                                                                   max="22"
                                                                   step="0.5">
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <label class="form-label small fw-medium mb-1" for="posRemainingFontSizeInput">Remaining / COD Size (px)</label>
                                                            <input type="number"
                                                                   name="settings[pos_remaining_font_size]"
                                                                   id="posRemainingFontSizeInput"
                                                                   class="form-control form-control-sm js-pos-live-input"
                                                                   value="<?= e((string)$posCfg['remaining_font_size']) ?>"
                                                                   min="7"
                                                                   max="22"
                                                                   step="0.5">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label fw-semibold small text-uppercase text-muted mb-2">Receipt Fields &amp; Format Toggles</label>
                                                    <div class="row g-2">
                                                        <div class="col-6 col-sm-3">
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="settings[pos_show_logo]" value="false">
                                                                <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_logo]" value="true" id="posShowLogoInput" <?= $posCfg['show_logo'] ? 'checked' : '' ?>>
                                                                <label class="form-check-label small fw-medium" for="posShowLogoInput">Store Logo</label>
                                                            </div>
                                                        </div>
                                                        <div class="col-6 col-sm-3">
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="settings[pos_show_gstin]" value="false">
                                                                <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_gstin]" value="true" id="posShowGstinInput" <?= $posCfg['show_gstin'] ? 'checked' : '' ?>>
                                                                <label class="form-check-label small fw-medium" for="posShowGstinInput">GSTIN</label>
                                                            </div>
                                                        </div>
                                                        <div class="col-6 col-sm-3">
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="settings[pos_show_hsn]" value="false">
                                                                <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_hsn]" value="true" id="posShowHsnInput" <?= $posCfg['show_hsn'] ? 'checked' : '' ?>>
                                                                <label class="form-check-label small fw-medium" for="posShowHsnInput">HSN Code</label>
                                                            </div>
                                                        </div>
                                                        <div class="col-6 col-sm-3">
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="settings[pos_show_variant_id]" value="false">
                                                                <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_variant_id]" value="true" id="posShowVariantInput" <?= $posCfg['show_variant_id'] ? 'checked' : '' ?>>
                                                                <label class="form-check-label small fw-medium" for="posShowVariantInput">Variant ID</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-sm-5 d-flex align-items-center">
                                                    <div class="form-check form-switch mt-sm-3">
                                                        <input type="hidden" name="settings[pos_show_total_qty]" value="false">
                                                        <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_total_qty]" value="true" id="posShowTotalQtyInput" <?= $posCfg['show_total_qty'] ? 'checked' : '' ?>>
                                                        <label class="form-check-label small fw-semibold" for="posShowTotalQtyInput">Show Total Qty</label>
                                                    </div>
                                                </div>
                                                <div class="col-sm-7">
                                                    <label class="form-label fw-semibold small mb-1">
                                                        <i class="bi bi-arrows-move text-primary me-1"></i>Total Qty Placement
                                                    </label>
                                                    <select name="settings[pos_total_qty_position]" id="posTotalQtyPositionInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="above_subtotal" <?= $posCfg['total_qty_position'] === 'above_subtotal' ? 'selected' : '' ?>>Above Taxable Subtotal (Totals Top)</option>
                                                        <option value="below_net" <?= $posCfg['total_qty_position'] === 'below_net' ? 'selected' : '' ?>>Below Net Amount (Summary Bar)</option>
                                                        <option value="table_footer" <?= $posCfg['total_qty_position'] === 'table_footer' ? 'selected' : '' ?>>Items Table Footer (Under Qty Column)</option>
                                                        <option value="customer_row" <?= $posCfg['total_qty_position'] === 'customer_row' ? 'selected' : '' ?>>Header Info Block (With Invoice/Date)</option>
                                                    </select>
                                                </div>

                                                <div class="col-sm-5 d-flex align-items-center">
                                                    <div class="form-check form-switch mt-sm-3">
                                                        <input type="hidden" name="settings[pos_show_coupon]" value="false">
                                                        <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_coupon]" value="true" id="posShowCouponInput" <?= $posCfg['show_coupon'] ? 'checked' : '' ?>>
                                                        <label class="form-check-label small fw-semibold" for="posShowCouponInput">Show Coupons</label>
                                                    </div>
                                                </div>
                                                <div class="col-sm-7">
                                                    <label class="form-label fw-semibold small mb-1">
                                                        <i class="bi bi-ticket-perforated text-primary me-1"></i>Coupon Placement (Row / Column)
                                                    </label>
                                                    <select name="settings[pos_coupon_position]" id="posCouponPositionInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="totals_row" <?= $posCfg['coupon_position'] === 'totals_row' ? 'selected' : '' ?>>Totals Summary Row (Full Width)</option>
                                                        <option value="totals_col" <?= $posCfg['coupon_position'] === 'totals_col' ? 'selected' : '' ?>>Totals Dual-Column Grid (Side Column)</option>
                                                        <option value="header_col" <?= $posCfg['coupon_position'] === 'header_col' ? 'selected' : '' ?>>Header Info Column (Invoice Side)</option>
                                                        <option value="table_footer" <?= $posCfg['coupon_position'] === 'table_footer' ? 'selected' : '' ?>>Items Table Footer Row</option>
                                                        <option value="below_net" <?= $posCfg['coupon_position'] === 'below_net' ? 'selected' : '' ?>>Below Net Amount Row</option>
                                                    </select>
                                                </div>

                                                <div class="col-sm-5 d-flex align-items-center">
                                                    <div class="form-check form-switch mt-sm-3">
                                                        <input type="hidden" name="settings[pos_show_discount]" value="false">
                                                        <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_discount]" value="true" id="posShowDiscountInput" <?= $posCfg['show_discount'] ? 'checked' : '' ?>>
                                                        <label class="form-check-label small fw-semibold" for="posShowDiscountInput">Show Discount Values</label>
                                                    </div>
                                                </div>
                                                <div class="col-sm-7">
                                                    <label class="form-label fw-semibold small mb-1">
                                                        <i class="bi bi-percent text-primary me-1"></i>Discount Placement (Row / Column)
                                                    </label>
                                                    <select name="settings[pos_discount_position]" id="posDiscountPositionInput" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="totals_row" <?= $posCfg['discount_position'] === 'totals_row' ? 'selected' : '' ?>>Totals Summary Row (Above Subtotal)</option>
                                                        <option value="item_col" <?= $posCfg['discount_position'] === 'item_col' ? 'selected' : '' ?>>Items Table Column (DISC Column)</option>
                                                        <option value="item_row" <?= $posCfg['discount_position'] === 'item_row' ? 'selected' : '' ?>>Under Each Item Row + Totals Row</option>
                                                        <option value="header_col" <?= $posCfg['discount_position'] === 'header_col' ? 'selected' : '' ?>>Header Info Column (Customer Side)</option>
                                                        <option value="below_net" <?= $posCfg['discount_position'] === 'below_net' ? 'selected' : '' ?>>Below Net Amount Row</option>
                                                    </select>
                                                </div>

                                                <?php
                                                $posFieldPlacementRows = [
                                                    [
                                                        'toggle_name' => 'pos_show_selling_price',
                                                        'toggle_id'   => 'posShowSellingPriceInput',
                                                        'toggle_lbl'  => 'Show Selling Price',
                                                        'checked'     => $posCfg['show_selling_price'],
                                                        'pos_name'    => 'pos_selling_price_position',
                                                        'pos_id'      => 'posSellingPricePositionInput',
                                                        'pos_lbl'     => 'Selling Price Placement (Row / Column)',
                                                        'pos_icon'    => 'bi-tag',
                                                        'pos_val'     => $posCfg['selling_price_position'],
                                                        'col_tag'     => 'SELL',
                                                    ],
                                                    [
                                                        'toggle_name' => 'pos_show_gst',
                                                        'toggle_id'   => 'posShowGstInput',
                                                        'toggle_lbl'  => 'Show GST',
                                                        'checked'     => $posCfg['show_gst'],
                                                        'pos_name'    => 'pos_gst_position',
                                                        'pos_id'      => 'posGstPositionInput',
                                                        'pos_lbl'     => 'GST Placement (Row / Column)',
                                                        'pos_icon'    => 'bi-receipt',
                                                        'pos_val'     => $posCfg['gst_position'],
                                                        'col_tag'     => 'GST',
                                                    ],
                                                    [
                                                        'toggle_name' => 'pos_show_tax_added_amount',
                                                        'toggle_id'   => 'posShowTaxAddedInput',
                                                        'toggle_lbl'  => 'Show Tax Added Amount',
                                                        'checked'     => $posCfg['show_tax_added_amount'],
                                                        'pos_name'    => 'pos_tax_added_position',
                                                        'pos_id'      => 'posTaxAddedPositionInput',
                                                        'pos_lbl'     => 'Tax Added Amt Placement (Row / Column)',
                                                        'pos_icon'    => 'bi-plus-slash-minus',
                                                        'pos_val'     => $posCfg['tax_added_position'],
                                                        'col_tag'     => 'TAX+AMT',
                                                    ],
                                                ];
                                                foreach ($posFieldPlacementRows as $fRow):
                                                ?>
                                                <div class="col-sm-5 d-flex align-items-center">
                                                    <div class="form-check form-switch mt-sm-3">
                                                        <input type="hidden" name="settings[<?= $fRow['toggle_name'] ?>]" value="false">
                                                        <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[<?= $fRow['toggle_name'] ?>]" value="true" id="<?= $fRow['toggle_id'] ?>" <?= $fRow['checked'] ? 'checked' : '' ?>>
                                                        <label class="form-check-label small fw-semibold" for="<?= $fRow['toggle_id'] ?>"><?= $fRow['toggle_lbl'] ?></label>
                                                    </div>
                                                </div>
                                                <div class="col-sm-7">
                                                    <label class="form-label fw-semibold small mb-1">
                                                        <i class="bi <?= $fRow['pos_icon'] ?> text-primary me-1"></i><?= $fRow['pos_lbl'] ?>
                                                    </label>
                                                    <select name="settings[<?= $fRow['pos_name'] ?>]" id="<?= $fRow['pos_id'] ?>" class="form-select form-select-sm js-pos-live-input">
                                                        <option value="totals_row" <?= $fRow['pos_val'] === 'totals_row' ? 'selected' : '' ?>>Totals Summary Row (Full Width)</option>
                                                        <option value="totals_col" <?= $fRow['pos_val'] === 'totals_col' ? 'selected' : '' ?>>Totals Dual-Column Grid (Side Column)</option>
                                                        <option value="item_col" <?= $fRow['pos_val'] === 'item_col' ? 'selected' : '' ?>>Items Table Column (<?= $fRow['col_tag'] ?> Column)</option>
                                                        <option value="item_row" <?= $fRow['pos_val'] === 'item_row' ? 'selected' : '' ?>>Under Each Item Row + Totals Row</option>
                                                        <option value="header_col" <?= $fRow['pos_val'] === 'header_col' ? 'selected' : '' ?>>Header Info Column</option>
                                                        <option value="table_footer" <?= $fRow['pos_val'] === 'table_footer' ? 'selected' : '' ?>>Items Table Footer Row</option>
                                                        <option value="below_net" <?= $fRow['pos_val'] === 'below_net' ? 'selected' : '' ?>>Below Net Amount Row</option>
                                                    </select>
                                                </div>
                                                <?php endforeach; ?>

                                                <div class="col-12">
                                                    <div class="border rounded-2 bg-white p-2">
                                                        <div class="small fw-semibold text-uppercase text-muted mb-2" style="font-size: 11px;">
                                                            <i class="bi bi-percent text-primary me-1"></i>CGST &amp; SGST Row &amp; Percentage Toggles
                                                        </div>
                                                        <div class="row g-2">
                                                            <div class="col-6 col-sm-3">
                                                                <div class="form-check form-switch mb-0">
                                                                    <input type="hidden" name="settings[pos_show_cgst]" value="false">
                                                                    <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_cgst]" value="true" id="posShowCgstInput" <?= $posCfg['show_cgst'] ? 'checked' : '' ?>>
                                                                    <label class="form-check-label small fw-medium" for="posShowCgstInput">Show CGST</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-6 col-sm-3">
                                                                <div class="form-check form-switch mb-0">
                                                                    <input type="hidden" name="settings[pos_show_cgst_pct]" value="false">
                                                                    <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_cgst_pct]" value="true" id="posShowCgstPctInput" <?= $posCfg['show_cgst_pct'] ? 'checked' : '' ?>>
                                                                    <label class="form-check-label small fw-medium" for="posShowCgstPctInput">Show CGST %</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-6 col-sm-3">
                                                                <div class="form-check form-switch mb-0">
                                                                    <input type="hidden" name="settings[pos_show_sgst]" value="false">
                                                                    <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_sgst]" value="true" id="posShowSgstInput" <?= $posCfg['show_sgst'] ? 'checked' : '' ?>>
                                                                    <label class="form-check-label small fw-medium" for="posShowSgstInput">Show SGST</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-6 col-sm-3">
                                                                <div class="form-check form-switch mb-0">
                                                                    <input type="hidden" name="settings[pos_show_sgst_pct]" value="false">
                                                                    <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_sgst_pct]" value="true" id="posShowSgstPctInput" <?= $posCfg['show_sgst_pct'] ? 'checked' : '' ?>>
                                                                    <label class="form-check-label small fw-medium" for="posShowSgstPctInput">Show SGST %</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="border rounded-2 bg-white p-2">
                                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                                            <span class="small fw-semibold text-uppercase text-muted" style="font-size: 11px;">
                                                                <i class="bi bi-arrows-expand-vertical text-primary me-1"></i>Items Table Column Order &amp; Column Names
                                                            </span>
                                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="posColOrderResetBtn" style="font-size: 11px;">Reset Order</button>
                                                        </div>
                                                        <input type="hidden" name="settings[pos_column_order]" id="posColumnOrderInput" value="<?= e($posCfg['column_order_str']) ?>">
                                                        <div id="posColumnOrderList" class="d-flex flex-column gap-1">
                                                            <?php
                                                            $colMetaLabels = [
                                                                'item'      => ['code' => 'ITEM', 'hint' => 'Always shown'],
                                                                'qty'       => ['code' => 'QTY', 'hint' => 'Always shown'],
                                                                'mrp'       => ['code' => 'MRP', 'hint' => 'Always shown'],
                                                                'disc'      => ['code' => 'DISC', 'hint' => 'Active when Discount = Items Table Column'],
                                                                'sell'      => ['code' => 'SELL', 'hint' => 'Active when Selling Price = Items Table Column'],
                                                                'gst'       => ['code' => 'GST', 'hint' => 'Active when GST = Items Table Column'],
                                                                'tax_added' => ['code' => 'TAX+AMT', 'hint' => 'Active when Tax Added = Items Table Column'],
                                                                'amt'       => ['code' => 'AMT', 'hint' => 'Always shown'],
                                                            ];
                                                            foreach ($posCfg['column_order'] as $idx => $cKey):
                                                                $meta = $colMetaLabels[$cKey] ?? ['code' => strtoupper($cKey), 'hint' => ''];
                                                            ?>
                                                            <div class="d-flex align-items-center gap-2 border rounded px-2 py-1 bg-light bg-opacity-50 pos-col-order-item" data-col-key="<?= e($cKey) ?>">
                                                                <div class="btn-group btn-group-sm" role="group">
                                                                    <button type="button" class="btn btn-outline-secondary py-0 px-1 js-pos-col-move" data-dir="-1" title="Move left / up"><i class="bi bi-arrow-up"></i></button>
                                                                    <button type="button" class="btn btn-outline-secondary py-0 px-1 js-pos-col-move" data-dir="1" title="Move right / down"><i class="bi bi-arrow-down"></i></button>
                                                                </div>
                                                                <span class="badge bg-secondary-subtle text-dark border font-monospace pos-col-order-idx" style="min-width: 22px;"><?= $idx + 1 ?></span>
                                                                <span class="badge bg-white text-dark border font-monospace" style="min-width: 66px;"><?= e($meta['code']) ?></span>
                                                                <input type="text"
                                                                       name="settings[pos_col_label_<?= e($cKey) ?>]"
                                                                       id="posColLabel_<?= e($cKey) ?>"
                                                                       class="form-control form-control-sm js-pos-live-input"
                                                                       maxlength="24"
                                                                       value="<?= e($posCfg['col_labels'][$cKey] ?? $meta['code']) ?>"
                                                                       placeholder="Column name"
                                                                       style="max-width: 145px;">
                                                                <span class="text-muted small text-truncate" style="font-size: 11px;"><?= e($meta['hint']) ?></span>
                                                            </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="border rounded-2 bg-white p-2">
                                                        <div class="small fw-semibold text-uppercase text-muted mb-2" style="font-size: 11px;">
                                                            <i class="bi bi-input-cursor-text text-primary me-1"></i>Customizable Receipt Label Names
                                                        </div>
                                                        <div class="row g-2">
                                                            <?php
                                                            $fieldLabelInputs = [
                                                                'taxable'    => 'Taxable Subtotal Label',
                                                                'cgst'       => 'CGST Label',
                                                                'sgst'       => 'SGST Label',
                                                                'total_gst'  => 'Total GST Label',
                                                                'tax_added'  => 'Tax Added Amt Label',
                                                                'selling'    => 'Selling Price Label',
                                                                'discount'   => 'Discount Label',
                                                                'coupon'     => 'Coupon Label',
                                                                'net_amount' => 'Net Amount Label',
                                                            ];
                                                            foreach ($fieldLabelInputs as $fKey => $fTitle):
                                                            ?>
                                                            <div class="col-sm-4">
                                                                <label class="form-label mb-1 text-muted" for="posFieldLabel_<?= e($fKey) ?>" style="font-size: 11px;"><?= e($fTitle) ?></label>
                                                                <input type="text"
                                                                       name="settings[pos_label_<?= e($fKey) ?>]"
                                                                       id="posFieldLabel_<?= e($fKey) ?>"
                                                                       class="form-control form-control-sm js-pos-live-input"
                                                                       maxlength="48"
                                                                       value="<?= e($posCfg['field_labels'][$fKey] ?? '') ?>">
                                                            </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="border rounded-2 bg-white p-2">
                                                        <div class="small fw-semibold text-uppercase text-muted mb-2" style="font-size: 11px;">
                                                            <i class="bi bi-hash text-primary me-1"></i>Dynamic Invoice Numbering &amp; Bill Time
                                                        </div>
                                                        <div class="row g-2 align-items-end">
                                                            <div class="col-sm-5">
                                                                <label class="form-label mb-1 fw-semibold small" for="posInvoiceFormatInput">Invoice Number Format</label>
                                                                <select name="settings[pos_invoice_format]" id="posInvoiceFormatInput" class="form-select form-select-sm js-pos-live-input">
                                                                    <option value="seq_only" <?= $posCfg['invoice_format'] === 'seq_only' ? 'selected' : '' ?>>5-Digit / Sequence Only (e.g. 00001)</option>
                                                                    <option value="prefix_seq" <?= $posCfg['invoice_format'] === 'prefix_seq' ? 'selected' : '' ?>>Prefix + Sequence (e.g. PB-00001)</option>
                                                                    <option value="prefix_year_seq" <?= $posCfg['invoice_format'] === 'prefix_year_seq' ? 'selected' : '' ?>>Prefix + Year + Seq (e.g. PB-26-00001)</option>
                                                                    <option value="legacy_timestamp" <?= $posCfg['invoice_format'] === 'legacy_timestamp' ? 'selected' : '' ?>>Legacy Long Format (YYYY-MMDDHHMMSS)</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-sm-2 col-4">
                                                                <label class="form-label mb-1 fw-semibold small" for="posInvoiceDigitsInput">Digits</label>
                                                                <input type="number" name="settings[pos_invoice_digits]" id="posInvoiceDigitsInput" class="form-control form-control-sm js-pos-live-input" min="3" max="10" step="1" value="<?= (int)$posCfg['invoice_digits'] ?>">
                                                            </div>
                                                            <div class="col-sm-3 col-4">
                                                                <label class="form-label mb-1 fw-semibold small" for="posInvoicePrefixInput">Custom Prefix</label>
                                                                <input type="text" name="settings[pos_invoice_prefix]" id="posInvoicePrefixInput" class="form-control form-control-sm js-pos-live-input" maxlength="12" placeholder="Auto (PB)" value="<?= e($posCfg['invoice_prefix']) ?>">
                                                            </div>
                                                            <div class="col-sm-2 col-4">
                                                                <label class="form-label mb-1 fw-semibold small" for="posInvoiceStartInput">Start #</label>
                                                                <input type="number" name="settings[pos_invoice_start_number]" id="posInvoiceStartInput" class="form-control form-control-sm js-pos-live-input" min="1" step="1" value="<?= (int)$posCfg['invoice_start_number'] ?>">
                                                            </div>

                                                            <div class="col-sm-4 d-flex align-items-center mt-2">
                                                                <div class="form-check form-switch mb-0">
                                                                    <input type="hidden" name="settings[pos_show_time]" value="false">
                                                                    <input class="form-check-input js-pos-live-input" type="checkbox" name="settings[pos_show_time]" value="true" id="posShowTimeInput" <?= $posCfg['show_time'] ? 'checked' : '' ?>>
                                                                    <label class="form-check-label small fw-semibold" for="posShowTimeInput">Show Bill Time</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-sm-4">
                                                                <label class="form-label mb-1 fw-semibold small" for="posTimeFormatInput">Time Format</label>
                                                                <select name="settings[pos_time_format]" id="posTimeFormatInput" class="form-select form-select-sm js-pos-live-input">
                                                                    <option value="12h" <?= $posCfg['time_format'] === '12h' ? 'selected' : '' ?>>12-Hour (12:00 PM)</option>
                                                                    <option value="12h_sec" <?= $posCfg['time_format'] === '12h_sec' ? 'selected' : '' ?>>12-Hour + Sec (12:00:00 PM)</option>
                                                                    <option value="24h" <?= $posCfg['time_format'] === '24h' ? 'selected' : '' ?>>24-Hour (12:00)</option>
                                                                    <option value="24h_sec" <?= $posCfg['time_format'] === '24h_sec' ? 'selected' : '' ?>>24-Hour + Sec (12:00:00)</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-sm-4">
                                                                <label class="form-label mb-1 fw-semibold small" for="posTimePositionInput">Time Placement</label>
                                                                <select name="settings[pos_time_position]" id="posTimePositionInput" class="form-select form-select-sm js-pos-live-input">
                                                                    <option value="with_date" <?= $posCfg['time_position'] === 'with_date' ? 'selected' : '' ?>>Same Line (Date · Time)</option>
                                                                    <option value="below_date" <?= $posCfg['time_position'] === 'below_date' ? 'selected' : '' ?>>Separate Line Below Date</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold small">Receipt Title / Header Label</label>
                                                    <input type="text"
                                                           name="settings[pos_receipt_header]"
                                                           id="posReceiptHeaderInput"
                                                           class="form-control form-control-sm js-pos-live-input"
                                                           maxlength="120"
                                                           value="<?= e($posCfg['header_text']) ?>">
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold small">Receipt Footer Message</label>
                                                    <input type="text"
                                                           name="settings[pos_receipt_footer]"
                                                           id="posReceiptFooterInput"
                                                           class="form-control form-control-sm js-pos-live-input"
                                                           maxlength="180"
                                                           value="<?= e($posCfg['footer_text']) ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column: Live Thermal Receipt Preview -->
                                <div class="col-lg-5">
                                    <div class="border rounded-3 bg-light p-3">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-2">
                                            <span class="small fw-bold text-uppercase text-muted">
                                                <i class="bi bi-eye-fill text-primary me-1"></i>Live Thermal Bill Preview
                                            </span>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <div class="form-check form-switch mb-0 small">
                                                    <input class="form-check-input" type="checkbox" id="posPreviewSampleExchangeToggle">
                                                    <label class="form-check-label text-muted fw-semibold" for="posPreviewSampleExchangeToggle" style="font-size: 11px;">Preview Exchange/COD</label>
                                                </div>
                                                <span class="badge bg-white text-dark border font-monospace" id="posPreviewMetaBadge">
                                                    <?= e($posCfg['paper_width']) ?> &middot; <?= e((string)$posCfg['font_size']) ?>px &middot; L<?= e((string)$posCfg['margin_left']) ?>/R<?= e((string)$posCfg['margin_right']) ?>mm
                                                </span>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-center py-2 overflow-auto">
                                            <div id="posSettingsLivePaper"
                                                 class="bg-white border shadow-sm rounded-2 py-3 overflow-hidden"
                                                 style="width: 100%; max-width: <?= (int)$posCfg['preview_max_px'] ?>px; font-family: <?= $posCfg['font_family_css'] ?>; font-size: <?= (float)$posCfg['font_size'] ?>px; font-weight: <?= (int)$posCfg['effective_weight'] ?>; line-height: <?= (float)$posCfg['line_height'] ?>; color: <?= $posCfg['ink_color'] ?>;">
                                                <div id="posSettingsLiveInner" style="padding-left: <?= max(0, (float)$posCfg['margin_left']) ?>mm; padding-right: <?= max(0, (float)$posCfg['margin_right']) ?>mm; margin-left: <?= (float)$posCfg['margin_left'] < 0 ? (float)$posCfg['margin_left'] : 0 ?>mm; margin-right: <?= (float)$posCfg['margin_right'] < 0 ? (float)$posCfg['margin_right'] : 0 ?>mm;">
                                                    <div class="text-center mb-2">
                                                        <div id="posPreviewLogoWrap" class="<?= $posCfg['show_logo'] ? '' : 'd-none' ?> mb-1">
                                                            <span class="d-inline-flex align-items-center justify-content-center border rounded-2 px-2 py-1 bg-light text-dark fw-semibold" style="font-size: 0.85em;">
                                                                <i class="bi bi-shop me-1"></i>STORE LOGO
                                                            </span>
                                                        </div>
                                                        <div class="fw-bold" style="font-size: 1.12em;">GRM APPARELS</div>
                                                        <div class="text-muted" style="font-size: 0.85em;">123 Market Road, Tirupur</div>
                                                        <div id="posPreviewGstinRow" class="<?= $posCfg['show_gstin'] ? '' : 'd-none' ?> text-muted" style="font-size: 0.85em;">GSTIN: 33AABCU9603R1ZU</div>
                                                        <div id="posPreviewHeaderLabel" class="fw-semibold mt-1" style="font-size: 0.9em;"><?= e($posCfg['header_text']) ?></div>
                                                    </div>

                                                    <div class="py-1 my-1 pos-preview-divider" style="border-top: 1px dashed <?= $posCfg['border_color'] ?>; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>; font-size: 0.9em;">
                                                        <div class="d-flex justify-content-between gap-2">
                                                            <div>
                                                                <div><strong>Customer:</strong> Walk-in</div>
                                                                <div>Payment: <span id="posPreviewPaymentLabel">CASH (PAID)</span></div>
                                                                <div class="pos-preview-disc-slot <?= ($posCfg['show_discount'] && $posCfg['discount_position'] === 'header_col') ? '' : 'd-none' ?>" data-disc-pos="header_col">Discount: -₹60.00</div>
                                                                <div class="pos-preview-sell-slot <?= ($posCfg['show_selling_price'] && $posCfg['selling_price_position'] === 'header_col') ? '' : 'd-none' ?>" data-sell-pos="header_col">Selling: ₹1,140.00</div>
                                                            </div>
                                                            <?php
                                                            $previewSampleBillNo = class_exists('SettingsService')
                                                                ? SettingsService::formatPosBillNumber(max(142, (int)$posCfg['invoice_start_number']), $posCfg)
                                                                : '00142';
                                                            $previewDateStr = date('d M Y');
                                                            $previewTimeStr = date((string)($posCfg['time_php_format'] ?? 'h:i A'));
                                                            ?>
                                                            <div class="text-end">
                                                                <div><strong>Inv:</strong> #<span id="posPreviewInvVal"><?= e($previewSampleBillNo) ?></span></div>
                                                                <div id="posPreviewDateLine">Date: <?= e($previewDateStr) ?><span id="posPreviewInlineTime"><?= ($posCfg['show_time'] && $posCfg['time_position'] === 'with_date') ? ' &middot; ' . e($previewTimeStr) : '' ?></span></div>
                                                                <div id="posPreviewSeparateTimeLine" class="<?= ($posCfg['show_time'] && $posCfg['time_position'] === 'below_date') ? '' : 'd-none' ?>">Time: <span id="posPreviewSeparateTimeVal"><?= e($previewTimeStr) ?></span></div>
                                                                <div class="pos-preview-qty-slot <?= ($posCfg['show_total_qty'] && $posCfg['total_qty_position'] === 'customer_row') ? '' : 'd-none' ?>" data-qty-pos="customer_row">Total Qty: 2 pcs</div>
                                                                <div class="pos-preview-gst-slot <?= ($posCfg['show_gst'] && $posCfg['gst_position'] === 'header_col') ? '' : 'd-none' ?>" data-gst-pos="header_col">GST (5%): ₹54.29</div>
                                                                <div class="pos-preview-tax-added-slot <?= ($posCfg['show_tax_added_amount'] && $posCfg['tax_added_position'] === 'header_col') ? '' : 'd-none' ?>" data-tax-added-pos="header_col">Tax Added Amt: ₹1,140.00</div>
                                                                <div class="pos-preview-coupon-slot pos-preview-coupon-text <?= ($posCfg['show_coupon'] && $posCfg['coupon_position'] === 'header_col') ? '' : 'd-none' ?>" data-coupon-pos="header_col" style="font-size: <?= (float)$posCfg['coupon_font_size'] ?>px;">Coupon: SAVE10 (-₹100)</div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div id="posPreviewExchangeReturnWrap" class="mb-1 pb-1 pos-preview-divider pos-preview-exchange-text d-none" style="border-bottom: 1px dashed <?= $posCfg['border_color'] ?>; font-size: <?= (float)$posCfg['exchange_font_size'] ?>px;">
                                                        <div class="fw-semibold">RETURNED ITEM(S) (RET-2026-014)</div>
                                                        <div class="d-flex justify-content-between text-muted">
                                                            <span>Classic Tee (Size: M) &times; 1</span>
                                                            <span>-₹200.00</span>
                                                        </div>
                                                    </div>

                                                    <?php
                                                    $prevShowDiscCol = $posCfg['show_discount'] && $posCfg['discount_position'] === 'item_col';
                                                    $prevShowSellCol = $posCfg['show_selling_price'] && $posCfg['selling_price_position'] === 'item_col';
                                                    $prevShowGstCol = $posCfg['show_gst'] && $posCfg['gst_position'] === 'item_col';
                                                    $prevShowTaxAddedCol = $posCfg['show_tax_added_amount'] && $posCfg['tax_added_position'] === 'item_col';
                                                    $prevExtraCols = ($prevShowDiscCol ? 1 : 0) + ($prevShowSellCol ? 1 : 0) + ($prevShowGstCol ? 1 : 0) + ($prevShowTaxAddedCol ? 1 : 0);
                                                    $prevTfootSpan = 2 + $prevExtraCols;
                                                    ?>
                                                    <table id="posSettingsLiveItemsTable" class="table table-sm table-borderless mb-1" style="font-size: 0.92em; color: inherit; table-layout: fixed; width: 100%;">
                                                        <thead class="pos-preview-divider" style="border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                            <tr>
                                                                <th class="ps-0 py-1" data-col-key="item" style="width: 33%; padding-right: 2px;"><?= e($posCfg['col_labels']['item'] ?? 'Item') ?></th>
                                                                <th class="text-center py-1" data-col-key="qty" style="width: 10%; padding: 4px 2px; white-space: nowrap;"><?= e($posCfg['col_labels']['qty'] ?? 'Qty') ?></th>
                                                                <th class="text-end py-1" data-col-key="mrp" style="width: 19%; padding: 4px 2px; white-space: nowrap;"><?= e($posCfg['col_labels']['mrp'] ?? 'MRP') ?></th>
                                                                <th class="text-end py-1 pos-preview-disc-col <?= $prevShowDiscCol ? '' : 'd-none' ?>" data-col-key="disc" style="width: 15%; padding: 4px 2px; white-space: nowrap;"><?= e($posCfg['col_labels']['disc'] ?? 'Disc') ?></th>
                                                                <th class="text-end py-1 pos-preview-sell-col <?= $prevShowSellCol ? '' : 'd-none' ?>" data-col-key="sell" style="width: 15%; padding: 4px 2px; white-space: nowrap;"><?= e($posCfg['col_labels']['sell'] ?? 'Sell') ?></th>
                                                                <th class="text-end py-1 pos-preview-gst-col <?= $prevShowGstCol ? '' : 'd-none' ?>" data-col-key="gst" style="width: 14%; padding: 4px 2px; white-space: nowrap;"><?= e($posCfg['col_labels']['gst'] ?? 'GST') ?></th>
                                                                <th class="text-end py-1 pos-preview-tax-added-col <?= $prevShowTaxAddedCol ? '' : 'd-none' ?>" data-col-key="tax_added" style="width: 15%; padding: 4px 2px; white-space: nowrap;"><?= e($posCfg['col_labels']['tax_added'] ?? 'Tax+Amt') ?></th>
                                                                <th class="pe-0 text-end py-1" data-col-key="amt" style="width: 21%; padding-left: 2px; white-space: nowrap;"><?= e($posCfg['col_labels']['amt'] ?? 'Amt') ?></th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="pos-preview-divider" style="border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                            <tr>
                                                                <td class="ps-0 py-1" data-col-key="item" style="word-break: break-word; padding-right: 2px;">
                                                                    <div class="fw-semibold">Cotton Polo T-Shirt</div>
                                                                    <div class="text-muted" style="font-size: 0.85em;">Size: L</div>
                                                                    <div class="text-muted pos-preview-hsn <?= $posCfg['show_hsn'] ? '' : 'd-none' ?>" style="font-size: 0.85em;">HSN Code: 6105</div>
                                                                    <div class="text-muted pos-preview-variant <?= $posCfg['show_variant_id'] ? '' : 'd-none' ?>" style="font-size: 0.85em;">Variant ID: V0012</div>
                                                                    <div class="text-muted pos-preview-disc-slot <?= ($posCfg['show_discount'] && $posCfg['discount_position'] === 'item_row') ? '' : 'd-none' ?>" data-disc-pos="item_row" style="font-size: 0.85em;"><span data-pos-label="discount"><?= e($posCfg['field_labels']['discount'] ?? 'Total Discount') ?></span>: -₹60.00 (5%)</div>
                                                                    <div class="text-muted pos-preview-sell-slot <?= ($posCfg['show_selling_price'] && $posCfg['selling_price_position'] === 'item_row') ? '' : 'd-none' ?>" data-sell-pos="item_row" style="font-size: 0.85em;"><span data-pos-label="selling"><?= e($posCfg['field_labels']['selling'] ?? 'Selling Price Total') ?></span>: ₹570.00/pc (₹1,140.00)</div>
                                                                    <div class="text-muted pos-preview-gst-slot <?= ($posCfg['show_gst'] && !in_array($posCfg['gst_position'], ['item_col', 'item_row'], true)) ? '' : 'd-none' ?>" data-gst-pos="totals_row totals_col header_col table_footer below_net" style="font-size: 0.85em;"><span class="pos-preview-item-gst-line">GST: 5%</span></div>
                                                                    <div class="text-muted pos-preview-gst-slot <?= ($posCfg['show_gst'] && $posCfg['gst_position'] === 'item_row') ? '' : 'd-none' ?>" data-gst-pos="item_row" style="font-size: 0.85em;"><span class="pos-preview-item-gst-line">GST: 5%</span> (₹54.29)</div>
                                                                    <div class="text-muted pos-preview-tax-added-slot <?= ($posCfg['show_tax_added_amount'] && $posCfg['tax_added_position'] === 'item_row') ? '' : 'd-none' ?>" data-tax-added-pos="item_row" style="font-size: 0.85em;"><span data-pos-label="tax_added"><?= e($posCfg['field_labels']['tax_added'] ?? 'Tax Added Amount') ?></span>: ₹1,140.00</div>
                                                                </td>
                                                                <td class="text-center py-1 align-middle" data-col-key="qty" style="padding: 4px 2px; white-space: nowrap;">2</td>
                                                                <td class="text-end py-1 align-middle" data-col-key="mrp" style="padding: 4px 2px; white-space: nowrap;">1,200.00</td>
                                                                <td class="text-end py-1 align-middle pos-preview-disc-col <?= $prevShowDiscCol ? '' : 'd-none' ?>" data-col-key="disc" style="padding: 4px 2px; white-space: nowrap;">-60.00</td>
                                                                <td class="text-end py-1 align-middle pos-preview-sell-col <?= $prevShowSellCol ? '' : 'd-none' ?>" data-col-key="sell" style="padding: 4px 2px; white-space: nowrap;">570.00</td>
                                                                <td class="text-end py-1 align-middle pos-preview-gst-col <?= $prevShowGstCol ? '' : 'd-none' ?>" data-col-key="gst" style="padding: 4px 2px; white-space: nowrap;"><div class="pos-preview-col-gst-pct">5%</div><div class="text-muted" style="font-size: 0.78em;">54.29</div></td>
                                                                <td class="text-end py-1 align-middle pos-preview-tax-added-col <?= $prevShowTaxAddedCol ? '' : 'd-none' ?>" data-col-key="tax_added" style="padding: 4px 2px; white-space: nowrap;">1,140.00</td>
                                                                <td class="pe-0 text-end py-1 align-middle" data-col-key="amt" style="padding-left: 2px; white-space: nowrap;">1,085.71</td>
                                                            </tr>
                                                        </tbody>
                                                        <tfoot class="pos-preview-divider" style="border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                            <tr class="pos-preview-qty-slot <?= ($posCfg['show_total_qty'] && $posCfg['total_qty_position'] === 'table_footer') ? '' : 'd-none' ?>" data-qty-pos="table_footer">
                                                                <td class="ps-0 py-1">Total Qty</td>
                                                                <td class="text-center py-1" style="padding: 4px 2px; white-space: nowrap;">2</td>
                                                                <td colspan="<?= $prevTfootSpan ?>" class="pos-preview-tfoot-span pe-0 text-end py-1 text-muted" style="font-size: 0.85em; white-space: nowrap;">2 pcs</td>
                                                            </tr>
                                                            <tr class="pos-preview-sell-slot <?= ($posCfg['show_selling_price'] && $posCfg['selling_price_position'] === 'table_footer') ? '' : 'd-none' ?>" data-sell-pos="table_footer">
                                                                <td colspan="<?= $prevTfootSpan ?>" class="pos-preview-tfoot-span ps-0 py-1"><span data-pos-label="selling"><?= e($posCfg['field_labels']['selling'] ?? 'Selling Price Total') ?></span></td>
                                                                <td colspan="2" class="pe-0 text-end py-1" style="white-space: nowrap;">₹1,140.00</td>
                                                            </tr>
                                                            <tr class="text-muted pos-preview-gst-slot pos-preview-cgst-row <?= ($posCfg['show_gst'] && $posCfg['gst_position'] === 'table_footer' && $posCfg['show_cgst']) ? '' : 'd-none' ?>" data-gst-pos="table_footer" style="font-size: 0.85em;">
                                                                <td colspan="<?= $prevTfootSpan ?>" class="pos-preview-tfoot-span ps-0 py-0"><span data-pos-label="cgst"><?= e($posCfg['field_labels']['cgst'] ?? 'CGST') ?></span><span class="pos-preview-cgst-pct <?= $posCfg['show_cgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span></td>
                                                                <td colspan="2" class="pe-0 text-end py-0" style="white-space: nowrap;">₹27.15</td>
                                                            </tr>
                                                            <tr class="text-muted pos-preview-gst-slot pos-preview-sgst-row <?= ($posCfg['show_gst'] && $posCfg['gst_position'] === 'table_footer' && $posCfg['show_sgst']) ? '' : 'd-none' ?>" data-gst-pos="table_footer" style="font-size: 0.85em;">
                                                                <td colspan="<?= $prevTfootSpan ?>" class="pos-preview-tfoot-span ps-0 py-0"><span data-pos-label="sgst"><?= e($posCfg['field_labels']['sgst'] ?? 'SGST') ?></span><span class="pos-preview-sgst-pct <?= $posCfg['show_sgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span></td>
                                                                <td colspan="2" class="pe-0 text-end py-0" style="white-space: nowrap;">₹27.14</td>
                                                            </tr>
                                                            <tr class="pos-preview-gst-slot <?= ($posCfg['show_gst'] && $posCfg['gst_position'] === 'table_footer') ? '' : 'd-none' ?>" data-gst-pos="table_footer">
                                                                <td colspan="<?= $prevTfootSpan ?>" class="pos-preview-tfoot-span ps-0 py-1"><span data-pos-label="total_gst"><?= e($posCfg['field_labels']['total_gst'] ?? 'Total GST') ?></span><span class="pos-preview-total-gst-pct"> (5%)</span></td>
                                                                <td colspan="2" class="pe-0 text-end py-1" style="white-space: nowrap;">₹54.29</td>
                                                            </tr>
                                                            <tr class="pos-preview-tax-added-slot <?= ($posCfg['show_tax_added_amount'] && $posCfg['tax_added_position'] === 'table_footer') ? '' : 'd-none' ?>" data-tax-added-pos="table_footer">
                                                                <td colspan="<?= $prevTfootSpan ?>" class="pos-preview-tfoot-span ps-0 py-1"><span data-pos-label="tax_added"><?= e($posCfg['field_labels']['tax_added'] ?? 'Tax Added Amount') ?></span></td>
                                                                <td colspan="2" class="pe-0 text-end py-1" style="white-space: nowrap;">₹1,140.00</td>
                                                            </tr>
                                                            <tr class="pos-preview-coupon-slot pos-preview-coupon-text <?= ($posCfg['show_coupon'] && $posCfg['coupon_position'] === 'table_footer') ? '' : 'd-none' ?>" data-coupon-pos="table_footer" style="font-size: <?= (float)$posCfg['coupon_font_size'] ?>px;">
                                                                <td colspan="<?= $prevTfootSpan ?>" class="pos-preview-tfoot-span ps-0 py-1"><span data-pos-label="coupon"><?= e($posCfg['field_labels']['coupon'] ?? 'Coupon') ?></span> (SAVE10)</td>
                                                                <td colspan="2" class="pe-0 text-end py-1" style="white-space: nowrap;">-₹100.00</td>
                                                            </tr>
                                                        </tfoot>
                                                    </table>

                                                    <div class="py-1 pos-preview-divider" style="border-bottom: 1px dashed <?= $posCfg['border_color'] ?>; font-size: 0.92em;">
                                                        <div class="d-flex justify-content-between pos-preview-qty-slot <?= ($posCfg['show_total_qty'] && $posCfg['total_qty_position'] === 'above_subtotal') ? '' : 'd-none' ?>" data-qty-pos="above_subtotal">
                                                            <span>Total Qty:</span><span>2 pcs</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between pos-preview-disc-slot <?= ($posCfg['show_discount'] && in_array($posCfg['discount_position'], ['totals_row', 'item_row'], true)) ? '' : 'd-none' ?>" data-disc-pos="totals_row item_row">
                                                            <span><span data-pos-label="discount"><?= e($posCfg['field_labels']['discount'] ?? 'Total Discount') ?></span>:</span><span>-₹60.00</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between pos-preview-sell-slot <?= ($posCfg['show_selling_price'] && in_array($posCfg['selling_price_position'], ['totals_row', 'item_row'], true)) ? '' : 'd-none' ?>" data-sell-pos="totals_row item_row">
                                                            <span><span data-pos-label="selling"><?= e($posCfg['field_labels']['selling'] ?? 'Selling Price Total') ?></span>:</span><span>1,140.00</span>
                                                        </div>
                                                        <div class="row g-1 py-1 pos-preview-sell-slot <?= ($posCfg['show_selling_price'] && $posCfg['selling_price_position'] === 'totals_col') ? '' : 'd-none' ?>" data-sell-pos="totals_col">
                                                            <div class="col-6"><span class="text-muted"><span data-pos-label="selling"><?= e($posCfg['field_labels']['selling'] ?? 'Selling Price Total') ?></span>:</span></div>
                                                            <div class="col-6 text-end">1,140.00</div>
                                                        </div>
                                                        <div class="d-flex justify-content-between">
                                                            <span><span data-pos-label="taxable"><?= e($posCfg['field_labels']['taxable'] ?? 'Taxable Subtotal') ?></span>:</span><span>1,085.71</span>
                                                        </div>
                                                        <div class="pos-preview-gst-slot <?= ($posCfg['show_gst'] && in_array($posCfg['gst_position'], ['totals_row', 'item_row', 'item_col'], true)) ? '' : 'd-none' ?>" data-gst-pos="totals_row item_row item_col">
                                                            <div class="d-flex justify-content-between text-muted pos-preview-cgst-row <?= $posCfg['show_cgst'] ? '' : 'd-none' ?>" style="font-size: 0.88em;">
                                                                <span><span data-pos-label="cgst"><?= e($posCfg['field_labels']['cgst'] ?? 'CGST') ?></span><span class="pos-preview-cgst-pct <?= $posCfg['show_cgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span>:</span><span>27.15</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between text-muted pos-preview-sgst-row <?= $posCfg['show_sgst'] ? '' : 'd-none' ?>" style="font-size: 0.88em;">
                                                                <span><span data-pos-label="sgst"><?= e($posCfg['field_labels']['sgst'] ?? 'SGST') ?></span><span class="pos-preview-sgst-pct <?= $posCfg['show_sgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span>:</span><span>27.14</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between">
                                                                <span><span data-pos-label="total_gst"><?= e($posCfg['field_labels']['total_gst'] ?? 'Total GST') ?></span><span class="pos-preview-total-gst-pct"> (5%)</span>:</span><span>54.29</span>
                                                            </div>
                                                        </div>
                                                        <div class="pos-preview-gst-slot <?= ($posCfg['show_gst'] && $posCfg['gst_position'] === 'totals_col') ? '' : 'd-none' ?>" data-gst-pos="totals_col">
                                                            <div class="row g-1 text-muted" style="font-size: 0.88em;">
                                                                <div class="col-6 d-flex justify-content-between pos-preview-cgst-row <?= $posCfg['show_cgst'] ? '' : 'd-none' ?>"><span><span data-pos-label="cgst"><?= e($posCfg['field_labels']['cgst'] ?? 'CGST') ?></span><span class="pos-preview-cgst-pct <?= $posCfg['show_cgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span>:</span><span>27.15</span></div>
                                                                <div class="col-6 d-flex justify-content-between pos-preview-sgst-row <?= $posCfg['show_sgst'] ? '' : 'd-none' ?>"><span><span data-pos-label="sgst"><?= e($posCfg['field_labels']['sgst'] ?? 'SGST') ?></span><span class="pos-preview-sgst-pct <?= $posCfg['show_sgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span>:</span><span>27.14</span></div>
                                                            </div>
                                                            <div class="row g-1 py-1">
                                                                <div class="col-6"><span class="text-muted"><span data-pos-label="total_gst"><?= e($posCfg['field_labels']['total_gst'] ?? 'Total GST') ?></span><span class="pos-preview-total-gst-pct"> (5%)</span>:</span></div>
                                                                <div class="col-6 text-end">54.29</div>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex justify-content-between pos-preview-tax-added-slot <?= ($posCfg['show_tax_added_amount'] && in_array($posCfg['tax_added_position'], ['totals_row', 'item_row'], true)) ? '' : 'd-none' ?>" data-tax-added-pos="totals_row item_row">
                                                            <span><span data-pos-label="tax_added"><?= e($posCfg['field_labels']['tax_added'] ?? 'Tax Added Amount') ?></span>:</span><span>1,140.00</span>
                                                        </div>
                                                        <div class="row g-1 py-1 pos-preview-tax-added-slot <?= ($posCfg['show_tax_added_amount'] && $posCfg['tax_added_position'] === 'totals_col') ? '' : 'd-none' ?>" data-tax-added-pos="totals_col">
                                                            <div class="col-6"><span class="text-muted"><span data-pos-label="tax_added"><?= e($posCfg['field_labels']['tax_added'] ?? 'Tax Added Amount') ?></span>:</span></div>
                                                            <div class="col-6 text-end">1,140.00</div>
                                                        </div>
                                                        <div class="d-flex justify-content-between pos-preview-coupon-slot pos-preview-coupon-text <?= ($posCfg['show_coupon'] && $posCfg['coupon_position'] === 'totals_row') ? '' : 'd-none' ?>" data-coupon-pos="totals_row" style="font-size: <?= (float)$posCfg['coupon_font_size'] ?>px;">
                                                            <span><span data-pos-label="coupon"><?= e($posCfg['field_labels']['coupon'] ?? 'Coupon') ?></span> (SAVE10):</span><span>-₹100.00</span>
                                                        </div>
                                                        <div class="row g-1 pt-1 pos-preview-coupon-slot pos-preview-coupon-text <?= ($posCfg['show_coupon'] && $posCfg['coupon_position'] === 'totals_col') ? '' : 'd-none' ?>" data-coupon-pos="totals_col" style="font-size: <?= (float)$posCfg['coupon_font_size'] ?>px;">
                                                            <div class="col-6"><span class="text-muted"><span data-pos-label="coupon"><?= e($posCfg['field_labels']['coupon'] ?? 'Coupon') ?></span>:</span> SAVE10</div>
                                                            <div class="col-6 text-end">-₹100.00</div>
                                                        </div>
                                                        <div id="posPreviewExchangeTotalsWrap" class="pos-preview-exchange-text d-none" style="font-size: <?= (float)$posCfg['exchange_font_size'] ?>px;">
                                                            <div class="d-flex justify-content-between">
                                                                <span>Replaced Product Total:</span><span>1,140.00</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between">
                                                                <span>Exchange Credit (RET-2026-014):</span><span>-₹200.00</span>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div id="posPreviewNetHighlightRow" class="d-flex justify-content-between align-items-center py-2 px-2 my-1 fw-bold rounded-1 pos-net-amount-highlight" style="font-size: 1.22em; font-weight: 800; background-color: #f1f5f9; border-top: 2px solid <?= $posCfg['ink_color'] ?>; border-bottom: 2px solid <?= $posCfg['ink_color'] ?>;">
                                                        <span><span data-pos-label="net_amount"><?= e($posCfg['field_labels']['net_amount'] ?? 'NET AMOUNT') ?></span>:</span><span id="posPreviewNetAmountVal">₹1,040.00</span>
                                                    </div>

                                                    <div id="posPreviewRemainingWrap" class="d-flex justify-content-between py-1 pos-preview-divider pos-preview-remaining-text d-none" style="font-size: <?= (float)$posCfg['remaining_font_size'] ?>px; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                        <span>Paid: ₹500.00</span><span>Remaining (COD): ₹340.00</span>
                                                    </div>

                                                    <div class="d-flex justify-content-between py-1 pos-preview-qty-slot pos-preview-divider <?= ($posCfg['show_total_qty'] && $posCfg['total_qty_position'] === 'below_net') ? '' : 'd-none' ?>" data-qty-pos="below_net" style="font-size: 0.92em; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                        <span>Total Qty:</span><span>2 pcs</span>
                                                    </div>
                                                    <div class="d-flex justify-content-between py-1 pos-preview-disc-slot pos-preview-divider <?= ($posCfg['show_discount'] && $posCfg['discount_position'] === 'below_net') ? '' : 'd-none' ?>" data-disc-pos="below_net" style="font-size: 0.92em; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                        <span><span data-pos-label="discount"><?= e($posCfg['field_labels']['discount'] ?? 'Total Discount') ?></span>:</span><span>-₹60.00</span>
                                                    </div>
                                                    <div class="d-flex justify-content-between py-1 pos-preview-sell-slot pos-preview-divider <?= ($posCfg['show_selling_price'] && $posCfg['selling_price_position'] === 'below_net') ? '' : 'd-none' ?>" data-sell-pos="below_net" style="font-size: 0.92em; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                        <span><span data-pos-label="selling"><?= e($posCfg['field_labels']['selling'] ?? 'Selling Price Total') ?></span>:</span><span>₹1,140.00</span>
                                                    </div>
                                                    <div class="pos-preview-gst-slot pos-preview-divider <?= ($posCfg['show_gst'] && $posCfg['gst_position'] === 'below_net') ? '' : 'd-none' ?>" data-gst-pos="below_net" style="font-size: 0.92em; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                        <div class="d-flex justify-content-between text-muted pos-preview-cgst-row <?= $posCfg['show_cgst'] ? '' : 'd-none' ?>" style="font-size: 0.88em;"><span><span data-pos-label="cgst"><?= e($posCfg['field_labels']['cgst'] ?? 'CGST') ?></span><span class="pos-preview-cgst-pct <?= $posCfg['show_cgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span>:</span><span>₹27.15</span></div>
                                                        <div class="d-flex justify-content-between text-muted pos-preview-sgst-row <?= $posCfg['show_sgst'] ? '' : 'd-none' ?>" style="font-size: 0.88em;"><span><span data-pos-label="sgst"><?= e($posCfg['field_labels']['sgst'] ?? 'SGST') ?></span><span class="pos-preview-sgst-pct <?= $posCfg['show_sgst_pct'] ? '' : 'd-none' ?>"> (2.5%)</span>:</span><span>₹27.14</span></div>
                                                        <div class="d-flex justify-content-between py-1"><span><span data-pos-label="total_gst"><?= e($posCfg['field_labels']['total_gst'] ?? 'Total GST') ?></span><span class="pos-preview-total-gst-pct"> (5%)</span>:</span><span>₹54.29</span></div>
                                                    </div>
                                                    <div class="d-flex justify-content-between py-1 pos-preview-tax-added-slot pos-preview-divider <?= ($posCfg['show_tax_added_amount'] && $posCfg['tax_added_position'] === 'below_net') ? '' : 'd-none' ?>" data-tax-added-pos="below_net" style="font-size: 0.92em; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                        <span><span data-pos-label="tax_added"><?= e($posCfg['field_labels']['tax_added'] ?? 'Tax Added Amount') ?></span>:</span><span>₹1,140.00</span>
                                                    </div>
                                                    <div class="d-flex justify-content-between py-1 pos-preview-coupon-slot pos-preview-divider pos-preview-coupon-text <?= ($posCfg['show_coupon'] && $posCfg['coupon_position'] === 'below_net') ? '' : 'd-none' ?>" data-coupon-pos="below_net" style="font-size: <?= (float)$posCfg['coupon_font_size'] ?>px; border-bottom: 1px dashed <?= $posCfg['border_color'] ?>;">
                                                        <span><span data-pos-label="coupon"><?= e($posCfg['field_labels']['coupon'] ?? 'Coupon') ?></span> (SAVE10):</span><span>-₹100.00</span>
                                                    </div>

                                                    <div id="posPreviewFooterLabel" class="text-center pt-2" style="font-size: 0.85em;">
                                                        <?= e($posCfg['footer_text']) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top text-end">
                                <?php if ($canEditSettings): ?>
                                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i> Save POS Terminal Config</button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-secondary px-4" disabled><i class="bi bi-lock me-1"></i> Edit Restricted (View Only)</button>
                                <?php endif; ?>
                            </div>
                        </fieldset>
                    </form>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('#settingsTabs button[data-bs-toggle="tab"]').forEach(tabBtn => {
        tabBtn.addEventListener('shown.bs.tab', (e) => {
            document.querySelectorAll('#settingsTabs button[data-bs-toggle="tab"]').forEach(btn => {
                btn.classList.remove('active', 'text-primary', 'border-bottom', 'border-primary', 'border-3');
                btn.classList.add('text-muted');
            });
            e.target.classList.add('active', 'text-primary', 'border-bottom', 'border-primary', 'border-3');
            e.target.classList.remove('text-muted');
        });
    });

    const pickers = {
        theme_primary: document.getElementById('picker_theme_primary'),
        theme_sidebar_bg: document.getElementById('picker_theme_sidebar_bg'),
        theme_sidebar_text: document.getElementById('picker_theme_sidebar_text'),
        theme_navbar_bg: document.getElementById('picker_theme_navbar_bg'),
        theme_page_bg: document.getElementById('picker_theme_page_bg')
    };
    const presetInput = document.getElementById('themePresetInput');
    const presetButtons = Array.from(document.querySelectorAll('.theme-preset-btn'));
    const hexInputs = Array.from(document.querySelectorAll('.theme-hex-input'));

    function hexToRgbTuple(hex) {
        const clean = String(hex || '#4f46e5').replace('#', '');
        if (!/^[0-9a-fA-F]{6}$/.test(clean)) return '79, 70, 229';
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        return `${r}, ${g}, ${b}`;
    }

    function shadeHex(hex, delta) {
        const clean = String(hex || '#4f46e5').replace('#', '');
        if (!/^[0-9a-fA-F]{6}$/.test(clean)) return '#4338ca';
        const clamp = v => Math.max(0, Math.min(255, v));
        const r = clamp(parseInt(clean.slice(0, 2), 16) + delta).toString(16).padStart(2, '0');
        const g = clamp(parseInt(clean.slice(2, 4), 16) + delta).toString(16).padStart(2, '0');
        const b = clamp(parseInt(clean.slice(4, 6), 16) + delta).toString(16).padStart(2, '0');
        return `#${r}${g}${b}`;
    }

    function mixWithWhite(hex, ratio) {
        const clean = String(hex || '#4f46e5').replace('#', '');
        if (!/^[0-9a-fA-F]{6}$/.test(clean)) return '#eef2ff';
        const mix = c => Math.round(c * (1 - ratio) + 255 * ratio).toString(16).padStart(2, '0');
        return `#${mix(parseInt(clean.slice(0, 2), 16))}${mix(parseInt(clean.slice(2, 4), 16))}${mix(parseInt(clean.slice(4, 6), 16))}`;
    }

    function applyLiveThemePreview() {
        if (!pickers.theme_primary) return;
        const primary = pickers.theme_primary.value;
        const primaryHover = shadeHex(primary, -18);
        const primaryLight = mixWithWhite(primary, 0.90);
        const primaryTint = mixWithWhite(primary, 0.45);
        const primaryRgb = hexToRgbTuple(primary);
        const sidebarBg = pickers.theme_sidebar_bg.value;
        const sidebarText = pickers.theme_sidebar_text.value;
        const navbarBg = pickers.theme_navbar_bg.value;
        const pageBg = pickers.theme_page_bg.value;

        // Update root CSS variables for real-time preview across the actual page
        const root = document.documentElement;
        root.style.setProperty('--primary', primary);
        root.style.setProperty('--primary-hover', primaryHover);
        root.style.setProperty('--primary-light', primaryLight);
        root.style.setProperty('--primary-tint', primaryTint);
        root.style.setProperty('--primary-rgb', primaryRgb);
        root.style.setProperty('--bs-primary', primary);
        root.style.setProperty('--bs-primary-rgb', primaryRgb);
        root.style.setProperty('--sidebar-bg', sidebarBg);
        root.style.setProperty('--sidebar-text', sidebarText);
        root.style.setProperty('--navbar-bg', navbarBg);
        root.style.setProperty('--page-bg', pageBg);

        // Update mini preview card
        const mini = document.getElementById('themeMiniPreview');
        if (mini) mini.style.background = pageBg;
        const pSidebar = document.getElementById('previewSidebar');
        if (pSidebar) {
            pSidebar.style.background = sidebarBg;
            pSidebar.style.color = sidebarText;
        }
        const pActive = document.getElementById('previewActiveLink');
        if (pActive) {
            pActive.style.background = `rgba(${primaryRgb}, 0.22)`;
            pActive.style.borderLeftColor = primary;
        }
        const pNavbar = document.getElementById('previewNavbar');
        if (pNavbar) pNavbar.style.background = navbarBg;
        const pPrimaryIds = ['previewBrandIcon', 'previewHomeIcon'];
        pPrimaryIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.color = primary;
        });
        const pBadge = document.getElementById('previewBadge');
        if (pBadge) pBadge.style.background = primary;
        const pBtn = document.getElementById('previewPrimaryBtn');
        if (pBtn) pBtn.style.background = primary;
        const pOutline = document.getElementById('previewOutlineBtn');
        if (pOutline) {
            pOutline.style.color = primary;
            pOutline.style.borderColor = primary;
        }
    }

    function syncPresetSelection(activeId) {
        if (presetInput) presetInput.value = activeId;
        presetButtons.forEach(btn => {
            const isMatch = btn.dataset.preset === activeId;
            btn.classList.toggle('border-primary', isMatch);
            btn.classList.toggle('border-2', isMatch);
            btn.classList.toggle('bg-light', isMatch);
            const chk = btn.querySelector('.preset-check');
            if (chk) chk.classList.toggle('d-none', !isMatch);
        });
    }

    presetButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const mapping = {
                theme_primary: btn.dataset.primary,
                theme_sidebar_bg: btn.dataset.sidebarBg,
                theme_sidebar_text: btn.dataset.sidebarText,
                theme_navbar_bg: btn.dataset.navbarBg,
                theme_page_bg: btn.dataset.pageBg
            };
            Object.entries(mapping).forEach(([key, val]) => {
                if (pickers[key] && val) {
                    pickers[key].value = val;
                    const hexEl = document.querySelector(`[data-hex-for="${pickers[key].id}"]`);
                    if (hexEl) hexEl.value = val.toUpperCase();
                }
            });
            syncPresetSelection(btn.dataset.preset || 'custom');
            applyLiveThemePreview();
        });
    });

    Object.values(pickers).forEach(picker => {
        if (!picker) return;
        picker.addEventListener('input', () => {
            const hexEl = document.querySelector(`[data-hex-for="${picker.id}"]`);
            if (hexEl) hexEl.value = picker.value.toUpperCase();
            syncPresetSelection('custom');
            applyLiveThemePreview();
        });
    });

    hexInputs.forEach(hexEl => {
        hexEl.addEventListener('input', () => {
            let val = hexEl.value.trim();
            if (val && !val.startsWith('#')) val = '#' + val;
            if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                const targetPicker = document.getElementById(hexEl.dataset.hexFor);
                if (targetPicker) {
                    targetPicker.value = val.toLowerCase();
                    syncPresetSelection('custom');
                    applyLiveThemePreview();
                }
            }
        });
        hexEl.addEventListener('blur', () => {
            const targetPicker = document.getElementById(hexEl.dataset.hexFor);
            if (targetPicker) hexEl.value = targetPicker.value.toUpperCase();
        });
    });

    const saveQuickPresetBtn = document.getElementById('saveQuickPresetBtn');
    const customPresetNameInput = document.getElementById('customPresetNameInput');
    if (saveQuickPresetBtn && customPresetNameInput) {
        saveQuickPresetBtn.addEventListener('click', (e) => {
            if (customPresetNameInput.value.trim() === '') {
                e.preventDefault();
                customPresetNameInput.classList.add('is-invalid');
                customPresetNameInput.focus();
                alert('Please enter a name for your Quick Color Preset.');
            }
        });
        customPresetNameInput.addEventListener('input', () => {
            customPresetNameInput.classList.remove('is-invalid');
        });
    }

    const deletePresetForm = document.getElementById('deleteThemePresetForm');
    const deletePresetIdInput = document.getElementById('deletePresetIdInput');
    document.querySelectorAll('.theme-preset-delete-btn').forEach(delBtn => {
        delBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (!deletePresetForm || !deletePresetIdInput) return;
            const presetId = delBtn.dataset.deletePreset || '';
            const presetLabel = delBtn.dataset.presetLabel || 'this preset';
            if (!presetId) return;
            if (!confirm(`Delete Quick Color Preset "${presetLabel}"?`)) return;
            deletePresetIdInput.value = presetId;
            deletePresetForm.submit();
        });
    });

    if (typeof toggleAutoBackupScheduleFields === 'function') {
        toggleAutoBackupScheduleFields();
    }

    const remDaysInput = document.getElementById('settingsExpiryReminderDays');
    const remWindowBadge = document.getElementById('settingsReminderWindowBadge');
    const remPresetBtns = document.querySelectorAll('.js-settings-reminder-preset');
    const syncReminderPresetUI = (val) => {
        const d = Math.max(1, Math.min(365, parseInt(val || '30', 10) || 30));
        remPresetBtns.forEach(btn => {
            const active = parseInt(btn.dataset.days || '0', 10) === d;
            btn.classList.toggle('btn-primary', active);
            btn.classList.toggle('btn-outline-primary', !active);
        });
        if (remWindowBadge) {
            remWindowBadge.textContent = `Alerting within ${d} day${d === 1 ? '' : 's'}`;
        }
    };
    remPresetBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const d = btn.dataset.days || '30';
            if (remDaysInput) remDaysInput.value = d;
            syncReminderPresetUI(d);
        });
    });
    remDaysInput?.addEventListener('input', () => syncReminderPresetUI(remDaysInput.value));

    // =========================================================================
    // LIVE POS THERMAL RECEIPT PREVIEW & TEST PRINT
    // =========================================================================
    const posPaperEl = document.getElementById('posSettingsLivePaper');
    const posInnerEl = document.getElementById('posSettingsLiveInner');
    const posMetaBadgeEl = document.getElementById('posPreviewMetaBadge');
    const posFontFamilyMap = {
        monospace: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
        sans: 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
        serif: 'Georgia, Cambria, "Times New Roman", Times, serif'
    };
    const posDarknessMap = {
        standard:    { ink: '#334155', muted: '#64748b', border: '#cbd5e1', stroke: '0px',    label: 'Standard' },
        dark:        { ink: '#111827', muted: '#374151', border: '#94a3b8', stroke: '0px',    label: 'Dark' },
        extra_dark:  { ink: '#000000', muted: '#000000', border: '#475569', stroke: '0.2px',  label: 'Jet Black' },
        ultra_black: { ink: '#000000', muted: '#000000', border: '#000000', stroke: '0.4px',  label: 'Ultra Black' }
    };

    function syncPosReceiptPreview() {
        if (!posPaperEl) return;
        const paperWidth = document.getElementById('posPaperWidthInput')?.value || '80mm';
        const fontFamilyKey = document.getElementById('posFontFamilyInput')?.value || 'monospace';
        const rawSize = parseFloat(document.getElementById('posFontSizeInput')?.value || '12.5');
        const fontSize = Math.max(8, Math.min(24, isNaN(rawSize) ? 12.5 : rawSize));
        const baseWeight = parseInt(document.getElementById('posFontWeightInput')?.value || '500', 10) || 500;
        const lineHeight = parseFloat(document.getElementById('posLineHeightInput')?.value || '1.35') || 1.35;
        const rawLeft = parseFloat(document.getElementById('posMarginLeftInput')?.value || '2');
        const marginLeft = Math.max(-8, Math.min(20, isNaN(rawLeft) ? 2 : rawLeft));
        const rawRight = parseFloat(document.getElementById('posMarginRightInput')?.value || '2');
        const marginRight = Math.max(-8, Math.min(20, isNaN(rawRight) ? 2 : rawRight));
        const forceBold = !!document.getElementById('posForceBoldInput')?.checked;
        let darknessKey = document.getElementById('posFontDarknessInput')?.value || 'dark';
        if (forceBold && (darknessKey === 'standard' || darknessKey === 'dark')) {
            darknessKey = 'extra_dark';
        }
        const darkSpec = posDarknessMap[darknessKey] || posDarknessMap.dark;
        const showLogo = !!document.getElementById('posShowLogoInput')?.checked;
        const showGstin = !!document.getElementById('posShowGstinInput')?.checked;
        const showHsn = !!document.getElementById('posShowHsnInput')?.checked;
        const showVariant = !!document.getElementById('posShowVariantInput')?.checked;
        const showTotalQty = !!document.getElementById('posShowTotalQtyInput')?.checked;
        const totalQtyPos = document.getElementById('posTotalQtyPositionInput')?.value || 'above_subtotal';
        const showCoupon = !!document.getElementById('posShowCouponInput')?.checked;
        const couponPos = document.getElementById('posCouponPositionInput')?.value || 'totals_row';
        const showDiscount = !!document.getElementById('posShowDiscountInput')?.checked;
        const discountPos = document.getElementById('posDiscountPositionInput')?.value || 'totals_row';
        const showSellingPrice = !!document.getElementById('posShowSellingPriceInput')?.checked;
        const sellingPricePos = document.getElementById('posSellingPricePositionInput')?.value || 'item_col';
        const showGst = !!document.getElementById('posShowGstInput')?.checked;
        const gstPos = document.getElementById('posGstPositionInput')?.value || 'totals_row';
        const showTaxAdded = !!document.getElementById('posShowTaxAddedInput')?.checked;
        const taxAddedPos = document.getElementById('posTaxAddedPositionInput')?.value || 'totals_row';
        const clampSize = (id, defVal) => {
            const v = parseFloat(document.getElementById(id)?.value || String(defVal));
            return Math.max(7, Math.min(22, isNaN(v) ? defVal : v));
        };
        const couponFontSize = clampSize('posCouponFontSizeInput', 11);
        const exchangeFontSize = clampSize('posExchangeFontSizeInput', 11);
        const remainingFontSize = clampSize('posRemainingFontSizeInput', 11);
        const showSampleExchange = !!document.getElementById('posPreviewSampleExchangeToggle')?.checked;
        const headerText = (document.getElementById('posReceiptHeaderInput')?.value || '').trim() || 'TAX INVOICE / RETAIL RECEIPT';
        const footerText = (document.getElementById('posReceiptFooterInput')?.value || '').trim();

        const effectiveWeight = forceBold ? Math.max(700, baseWeight) : baseWeight;
        const isDiscCol = showDiscount && discountPos === 'item_col';
        const isSellCol = showSellingPrice && sellingPricePos === 'item_col';
        const isGstCol = showGst && gstPos === 'item_col';
        const isTaxAddedCol = showTaxAdded && taxAddedPos === 'item_col';
        const extraColsCount = (isDiscCol ? 1 : 0) + (isSellCol ? 1 : 0) + (isGstCol ? 1 : 0) + (isTaxAddedCol ? 1 : 0);
        const colExtraPx = extraColsCount * 52;
        const basePaperPx = (paperWidth === '58mm' ? 300 : 390) + colExtraPx;
        const extraSizePx = Math.max(0, fontSize - 12.5) * 14;
        const extraPadPx = Math.max(0, (marginLeft + marginRight) - 4) * 3.78;
        const maxPx = Math.min(720, Math.max(basePaperPx, Math.round(basePaperPx + extraSizePx + extraPadPx)));
        const contentWidth = paperWidth === '58mm' ? '54mm' : '76mm';

        posPaperEl.style.maxWidth = maxPx + 'px';
        posPaperEl.style.fontFamily = posFontFamilyMap[fontFamilyKey] || posFontFamilyMap.monospace;
        posPaperEl.style.fontSize = fontSize + 'px';
        posPaperEl.style.fontWeight = String(effectiveWeight);
        posPaperEl.style.lineHeight = String(lineHeight);
        posPaperEl.style.color = darkSpec.ink;
        posPaperEl.style.webkitTextStroke = darkSpec.stroke === '0px' ? '' : (darkSpec.stroke + ' ' + darkSpec.ink);

        if (posInnerEl) {
            posInnerEl.style.paddingLeft = Math.max(0, marginLeft) + 'mm';
            posInnerEl.style.paddingRight = Math.max(0, marginRight) + 'mm';
            posInnerEl.style.marginLeft = (marginLeft < 0 ? marginLeft : 0) + 'mm';
            posInnerEl.style.marginRight = (marginRight < 0 ? marginRight : 0) + 'mm';
        }

        posPaperEl.dataset.posPaperWidth = paperWidth;
        posPaperEl.dataset.posContentWidth = contentWidth;
        posPaperEl.dataset.posFontFamily = posFontFamilyMap[fontFamilyKey] || posFontFamilyMap.monospace;
        posPaperEl.dataset.posFontSize = String(fontSize);
        posPaperEl.dataset.posFontWeight = String(effectiveWeight);
        posPaperEl.dataset.posLineHeight = String(lineHeight);
        posPaperEl.dataset.posMarginLeft = String(marginLeft);
        posPaperEl.dataset.posMarginRight = String(marginRight);
        posPaperEl.dataset.posInkColor = darkSpec.ink;
        posPaperEl.dataset.posMutedColor = darkSpec.muted;
        posPaperEl.dataset.posBorderColor = darkSpec.border;
        posPaperEl.dataset.posTextStroke = darkSpec.stroke;
        posPaperEl.dataset.posForceBold = forceBold ? '1' : '0';
        posPaperEl.dataset.posCouponFontSize = String(couponFontSize);
        posPaperEl.dataset.posExchangeFontSize = String(exchangeFontSize);
        posPaperEl.dataset.posRemainingFontSize = String(remainingFontSize);

        posPaperEl.querySelectorAll('.text-muted').forEach(el => {
            el.style.setProperty('color', darkSpec.muted, 'important');
            el.style.fontWeight = String(effectiveWeight);
        });
        posPaperEl.querySelectorAll('.pos-preview-divider').forEach(el => {
            if (el.style.borderTopWidth) el.style.borderTopColor = darkSpec.border;
            if (el.style.borderBottomWidth) el.style.borderBottomColor = darkSpec.border;
        });

        const netRowEl = document.getElementById('posPreviewNetHighlightRow');
        if (netRowEl) {
            netRowEl.style.borderTopColor = darkSpec.ink;
            netRowEl.style.borderBottomColor = darkSpec.ink;
            netRowEl.style.color = darkSpec.ink;
        }
        const netAmtEl = document.getElementById('posPreviewNetAmountVal');
        const payLblEl = document.getElementById('posPreviewPaymentLabel');
        if (netAmtEl) netAmtEl.textContent = showSampleExchange ? '₹840.00' : '₹1,040.00';
        if (payLblEl) payLblEl.textContent = showSampleExchange ? 'CASH (COD)' : 'CASH (PAID)';
        document.getElementById('posPreviewExchangeReturnWrap')?.classList.toggle('d-none', !showSampleExchange);
        document.getElementById('posPreviewExchangeTotalsWrap')?.classList.toggle('d-none', !showSampleExchange);
        document.getElementById('posPreviewRemainingWrap')?.classList.toggle('d-none', !showSampleExchange);

        posPaperEl.querySelectorAll('.pos-preview-coupon-text').forEach(el => {
            el.style.fontSize = couponFontSize + 'px';
        });
        posPaperEl.querySelectorAll('.pos-preview-exchange-text').forEach(el => {
            el.style.fontSize = exchangeFontSize + 'px';
        });
        posPaperEl.querySelectorAll('.pos-preview-remaining-text').forEach(el => {
            el.style.fontSize = remainingFontSize + 'px';
        });

        document.getElementById('posPreviewLogoWrap')?.classList.toggle('d-none', !showLogo);
        document.getElementById('posPreviewGstinRow')?.classList.toggle('d-none', !showGstin);
        posPaperEl.querySelectorAll('.pos-preview-hsn').forEach(el => el.classList.toggle('d-none', !showHsn));
        posPaperEl.querySelectorAll('.pos-preview-variant').forEach(el => el.classList.toggle('d-none', !showVariant));

        const syncSlotGroup = (slotSelector, attrName, enabled, activePos, selectId) => {
            posPaperEl.querySelectorAll(slotSelector).forEach(el => {
                const targets = (el.getAttribute(attrName) || '').split(/\s+/).filter(Boolean);
                el.classList.toggle('d-none', !(enabled && targets.includes(activePos)));
            });
            const selEl = selectId ? document.getElementById(selectId) : null;
            if (selEl) selEl.disabled = !enabled;
        };

        syncSlotGroup('.pos-preview-qty-slot', 'data-qty-pos', showTotalQty, totalQtyPos, 'posTotalQtyPositionInput');
        syncSlotGroup('.pos-preview-coupon-slot', 'data-coupon-pos', showCoupon, couponPos, 'posCouponPositionInput');
        syncSlotGroup('.pos-preview-disc-slot', 'data-disc-pos', showDiscount, discountPos, 'posDiscountPositionInput');
        syncSlotGroup('.pos-preview-sell-slot', 'data-sell-pos', showSellingPrice, sellingPricePos, 'posSellingPricePositionInput');
        syncSlotGroup('.pos-preview-gst-slot', 'data-gst-pos', showGst, gstPos, 'posGstPositionInput');
        syncSlotGroup('.pos-preview-tax-added-slot', 'data-tax-added-pos', showTaxAdded, taxAddedPos, 'posTaxAddedPositionInput');

        posPaperEl.querySelectorAll('.pos-preview-disc-col').forEach(el => el.classList.toggle('d-none', !isDiscCol));
        posPaperEl.querySelectorAll('.pos-preview-sell-col').forEach(el => el.classList.toggle('d-none', !isSellCol));
        posPaperEl.querySelectorAll('.pos-preview-gst-col').forEach(el => el.classList.toggle('d-none', !isGstCol));
        posPaperEl.querySelectorAll('.pos-preview-tax-added-col').forEach(el => el.classList.toggle('d-none', !isTaxAddedCol));

        const showCgst = !!document.getElementById('posShowCgstInput')?.checked;
        const showCgstPct = !!document.getElementById('posShowCgstPctInput')?.checked;
        const showSgst = !!document.getElementById('posShowSgstInput')?.checked;
        const showSgstPct = !!document.getElementById('posShowSgstPctInput')?.checked;
        const cgstPctInputEl = document.getElementById('posShowCgstPctInput');
        const sgstPctInputEl = document.getElementById('posShowSgstPctInput');
        if (cgstPctInputEl) cgstPctInputEl.disabled = !(showGst && showCgst);
        if (sgstPctInputEl) sgstPctInputEl.disabled = !(showGst && showSgst);

        const toggleTaxSplitRow = (selector, enabled) => {
            posPaperEl.querySelectorAll(selector).forEach(el => {
                const slotEl = el.closest('.pos-preview-gst-slot[data-gst-pos]');
                const targets = slotEl ? (slotEl.getAttribute('data-gst-pos') || '').split(/\s+/).filter(Boolean) : [];
                const posMatch = targets.length === 0 || targets.includes(gstPos);
                el.classList.toggle('d-none', !(showGst && enabled && posMatch));
            });
        };
        toggleTaxSplitRow('.pos-preview-cgst-row', showCgst);
        posPaperEl.querySelectorAll('.pos-preview-cgst-pct').forEach(el => el.classList.toggle('d-none', !(showGst && showCgst && showCgstPct)));
        toggleTaxSplitRow('.pos-preview-sgst-row', showSgst);
        posPaperEl.querySelectorAll('.pos-preview-sgst-pct').forEach(el => el.classList.toggle('d-none', !(showGst && showSgst && showSgstPct)));

        const anyTaxPctShown = (showCgst && showCgstPct) || (showSgst && showSgstPct);
        const itemGstLabel = (() => {
            if (showCgst && showCgstPct && showSgst && showSgstPct) return '5%';
            const parts = [];
            if (showCgst && showCgstPct) parts.push('CGST 2.5%');
            if (showSgst && showSgstPct) parts.push('SGST 2.5%');
            return parts.join(' + ');
        })();
        posPaperEl.querySelectorAll('.pos-preview-total-gst-pct').forEach(el => {
            el.textContent = anyTaxPctShown ? ' (5%)' : '';
        });
        posPaperEl.querySelectorAll('.pos-preview-item-gst-line').forEach(el => {
            const gstTitle = (document.getElementById('posColLabel_gst')?.value || '').trim() || 'GST';
            el.textContent = itemGstLabel ? `${gstTitle}: ${itemGstLabel}` : gstTitle;
        });
        posPaperEl.querySelectorAll('.pos-preview-col-gst-pct').forEach(el => {
            el.textContent = itemGstLabel;
            el.classList.toggle('d-none', !itemGstLabel);
        });

        const defaultColOrder = ['item', 'qty', 'mrp', 'disc', 'sell', 'gst', 'tax_added', 'amt'];
        const colOrderInput = document.getElementById('posColumnOrderInput');
        const colOrder = (colOrderInput?.value || defaultColOrder.join(','))
            .split(',').map(s => s.trim()).filter(Boolean);
        defaultColOrder.forEach(k => { if (!colOrder.includes(k)) colOrder.push(k); });

        const colDefaultNames = {
            item: 'Item', qty: 'Qty', mrp: 'MRP', disc: 'Disc',
            sell: 'Sell', gst: 'GST', tax_added: 'Tax+Amt', amt: 'Amt'
        };
        const colWidthLayouts = [
            { item: '38%', qty: '11%', mrp: '25%', extra: '0%',    amt: '26%' },
            { item: '33%', qty: '10%', mrp: '19%', extra: '17%',   amt: '21%' },
            { item: '28%', qty: '9%',  mrp: '16%', extra: '15%',   amt: '17%' },
            { item: '25%', qty: '8%',  mrp: '14%', extra: '13%',   amt: '14%' },
            { item: '22%', qty: '7%',  mrp: '12%', extra: '11.5%', amt: '13%' }
        ];
        const layout = colWidthLayouts[Math.min(4, extraColsCount)];
        const colWidthForKey = (k) => (layout[k] !== undefined ? layout[k] : layout.extra);

        const prevTbl = document.getElementById('posSettingsLiveItemsTable');
        if (prevTbl) {
            const headRow = prevTbl.querySelector('thead tr');
            const bodyRow = prevTbl.querySelector('tbody tr');
            const reorderCells = (rowEl) => {
                if (!rowEl) return;
                const cellMap = {};
                Array.from(rowEl.children).forEach(cell => {
                    const k = cell.getAttribute('data-col-key');
                    if (k) cellMap[k] = cell;
                });
                colOrder.forEach(k => {
                    if (cellMap[k]) rowEl.appendChild(cellMap[k]);
                });
            };
            reorderCells(headRow);
            reorderCells(bodyRow);

            const applyCellStyling = (rowEl, isHead) => {
                if (!rowEl) return;
                const visibleCells = Array.from(rowEl.children).filter(c => !c.classList.contains('d-none'));
                Array.from(rowEl.children).forEach(cell => {
                    const k = cell.getAttribute('data-col-key');
                    if (!k) return;
                    cell.classList.remove('ps-0', 'pe-0', 'text-start', 'text-center', 'text-end');
                    if (k === 'item') cell.classList.add('text-start');
                    else if (k === 'qty') cell.classList.add('text-center');
                    else cell.classList.add('text-end');
                    if (isHead) {
                        cell.style.width = colWidthForKey(k);
                        const lbl = (document.getElementById('posColLabel_' + k)?.value || '').trim() || colDefaultNames[k] || k.toUpperCase();
                        cell.textContent = lbl;
                    }
                    cell.style.paddingLeft = k === 'item' ? '' : '2px';
                    cell.style.paddingRight = k === 'item' ? '2px' : '2px';
                });
                if (visibleCells.length > 0) {
                    visibleCells[0].classList.add('ps-0');
                    visibleCells[0].style.paddingLeft = '0';
                    visibleCells[visibleCells.length - 1].classList.add('pe-0');
                    visibleCells[visibleCells.length - 1].style.paddingRight = '0';
                }
            };
            applyCellStyling(headRow, true);
            applyCellStyling(bodyRow, false);

            prevTbl.querySelectorAll('.pos-preview-tfoot-span').forEach(spanEl => {
                spanEl.setAttribute('colspan', String(2 + extraColsCount));
            });
        }

        const fieldLabelDefaults = {
            taxable: 'Taxable Subtotal', cgst: 'CGST', sgst: 'SGST', total_gst: 'Total GST',
            tax_added: 'Tax Added Amount', selling: 'Selling Price Total',
            discount: 'Total Discount', coupon: 'Coupon', net_amount: 'NET AMOUNT'
        };
        Object.entries(fieldLabelDefaults).forEach(([fKey, defLbl]) => {
            const val = (document.getElementById('posFieldLabel_' + fKey)?.value || '').trim() || defLbl;
            posPaperEl.querySelectorAll(`[data-pos-label="${fKey}"]`).forEach(el => {
                el.textContent = val;
            });
        });

        const hdrEl = document.getElementById('posPreviewHeaderLabel');
        if (hdrEl) hdrEl.textContent = headerText;

        const invFmt = document.getElementById('posInvoiceFormatInput')?.value || 'seq_only';
        const invDigits = Math.max(3, Math.min(10, parseInt(document.getElementById('posInvoiceDigitsInput')?.value || '5', 10) || 5));
        const invPrefixRaw = (document.getElementById('posInvoicePrefixInput')?.value || '').trim().toUpperCase().replace(/[^A-Z0-9\-_]/g, '').replace(/-+$/, '');
        const invPrefix = invPrefixRaw || 'PB';
        const invStart = Math.max(1, parseInt(document.getElementById('posInvoiceStartInput')?.value || '1', 10) || 1);
        const sampleNum = Math.max(142, invStart);
        const paddedSample = String(sampleNum).padStart(invDigits, '0');
        let previewInvStr = paddedSample;
        if (invFmt === 'prefix_seq') {
            previewInvStr = `${invPrefix}-${paddedSample}`;
        } else if (invFmt === 'prefix_year_seq') {
            previewInvStr = `${invPrefix}-${String(new Date().getFullYear()).slice(-2)}-${paddedSample}`;
        } else if (invFmt === 'legacy_timestamp') {
            previewInvStr = `${invPrefix}-${new Date().getFullYear()}-1205120000-42`;
        }
        const invValEl = document.getElementById('posPreviewInvVal');
        if (invValEl) invValEl.textContent = previewInvStr;

        const showTime = !!document.getElementById('posShowTimeInput')?.checked;
        const timeFmt = document.getElementById('posTimeFormatInput')?.value || '12h';
        const timePos = document.getElementById('posTimePositionInput')?.value || 'with_date';
        const nowTime = new Date();
        const pad2 = (n) => String(n).padStart(2, '0');
        const h24 = nowTime.getHours();
        const m2 = pad2(nowTime.getMinutes());
        const s2 = pad2(nowTime.getSeconds());
        const h12 = pad2(h24 % 12 || 12);
        const ampm = h24 >= 12 ? 'PM' : 'AM';
        let formattedTime = `${h12}:${m2} ${ampm}`;
        if (timeFmt === '12h_sec') formattedTime = `${h12}:${m2}:${s2} ${ampm}`;
        else if (timeFmt === '24h') formattedTime = `${pad2(h24)}:${m2}`;
        else if (timeFmt === '24h_sec') formattedTime = `${pad2(h24)}:${m2}:${s2}`;

        const inlineTimeEl = document.getElementById('posPreviewInlineTime');
        if (inlineTimeEl) {
            inlineTimeEl.textContent = (showTime && timePos === 'with_date') ? ` · ${formattedTime}` : '';
        }
        const sepTimeWrapEl = document.getElementById('posPreviewSeparateTimeLine');
        const sepTimeValEl = document.getElementById('posPreviewSeparateTimeVal');
        if (sepTimeValEl) sepTimeValEl.textContent = formattedTime;
        if (sepTimeWrapEl) sepTimeWrapEl.classList.toggle('d-none', !(showTime && timePos === 'below_date'));

        const ftrEl = document.getElementById('posPreviewFooterLabel');
        if (ftrEl) {
            ftrEl.textContent = footerText;
            ftrEl.classList.toggle('d-none', footerText === '');
        }

        if (posMetaBadgeEl) {
            posMetaBadgeEl.textContent = `${paperWidth} · ${fontSize}px · ${darkSpec.label} · L${marginLeft}/R${marginRight}mm`;
        }
    }

    const colOrderListEl = document.getElementById('posColumnOrderList');
    const colOrderInputEl = document.getElementById('posColumnOrderInput');
    const syncColumnOrderState = () => {
        if (!colOrderListEl || !colOrderInputEl) return;
        const items = Array.from(colOrderListEl.querySelectorAll('.pos-col-order-item'));
        const keys = items.map((el, i) => {
            const idxBadge = el.querySelector('.pos-col-order-idx');
            if (idxBadge) idxBadge.textContent = String(i + 1);
            return el.getAttribute('data-col-key') || '';
        }).filter(Boolean);
        colOrderInputEl.value = keys.join(',');
        syncPosReceiptPreview();
    };
    colOrderListEl?.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-pos-col-move');
        if (!btn) return;
        const row = btn.closest('.pos-col-order-item');
        if (!row) return;
        const dir = parseInt(btn.dataset.dir || '0', 10);
        if (dir < 0 && row.previousElementSibling) {
            colOrderListEl.insertBefore(row, row.previousElementSibling);
        } else if (dir > 0 && row.nextElementSibling) {
            colOrderListEl.insertBefore(row.nextElementSibling, row);
        }
        syncColumnOrderState();
    });
    const resetColumnOrderToDefault = () => {
        if (!colOrderListEl) return;
        const order = ['item', 'qty', 'mrp', 'disc', 'sell', 'gst', 'tax_added', 'amt'];
        order.forEach(k => {
            const row = colOrderListEl.querySelector(`.pos-col-order-item[data-col-key="${k}"]`);
            if (row) colOrderListEl.appendChild(row);
        });
        syncColumnOrderState();
    };
    document.getElementById('posColOrderResetBtn')?.addEventListener('click', resetColumnOrderToDefault);

    document.querySelectorAll('.js-pos-live-input').forEach(el => {
        el.addEventListener('input', () => {
            if (el.id === 'posExchangeFontSizeInput' || el.id === 'posRemainingFontSizeInput') {
                const exToggle = document.getElementById('posPreviewSampleExchangeToggle');
                if (exToggle && !exToggle.checked) exToggle.checked = true;
            }
            syncPosReceiptPreview();
        });
        el.addEventListener('change', syncPosReceiptPreview);
    });
    document.getElementById('posPreviewSampleExchangeToggle')?.addEventListener('change', syncPosReceiptPreview);

    document.querySelectorAll('.js-pos-step').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const step = parseFloat(btn.dataset.step || '0');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input || isNaN(step)) return;
            const cur = parseFloat(input.value || '0') || 0;
            const next = Math.max(-8, Math.min(20, Math.round((cur + step) * 2) / 2));
            input.value = String(next);
            syncPosReceiptPreview();
        });
    });

    document.getElementById('posReceiptResetDefaultBtn')?.addEventListener('click', () => {
        const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
        const setChk = (id, v) => { const el = document.getElementById(id); if (el) el.checked = v; };
        setVal('posPaperWidthInput', '80mm');
        setVal('posFontFamilyInput', 'monospace');
        setVal('posMarginLeftInput', '2');
        setVal('posMarginRightInput', '2');
        setVal('posFontSizeInput', '12.5');
        setVal('posFontWeightInput', '500');
        setVal('posFontDarknessInput', 'dark');
        setVal('posLineHeightInput', '1.35');
        setVal('posCouponFontSizeInput', '11');
        setVal('posExchangeFontSizeInput', '11');
        setVal('posRemainingFontSizeInput', '11');
        setChk('posForceBoldInput', false);
        setChk('posShowLogoInput', true);
        setChk('posShowGstinInput', true);
        setChk('posShowHsnInput', true);
        setChk('posShowVariantInput', true);
        setChk('posShowTotalQtyInput', true);
        setVal('posTotalQtyPositionInput', 'above_subtotal');
        setChk('posShowCouponInput', true);
        setVal('posCouponPositionInput', 'totals_row');
        setChk('posShowDiscountInput', true);
        setVal('posDiscountPositionInput', 'totals_row');
        setChk('posShowSellingPriceInput', true);
        setVal('posSellingPricePositionInput', 'item_col');
        setChk('posShowGstInput', true);
        setVal('posGstPositionInput', 'totals_row');
        setChk('posShowTaxAddedInput', true);
        setVal('posTaxAddedPositionInput', 'totals_row');
        setChk('posShowCgstInput', true);
        setChk('posShowCgstPctInput', true);
        setChk('posShowSgstInput', true);
        setChk('posShowSgstPctInput', true);
        setVal('posColLabel_item', 'Item');
        setVal('posColLabel_qty', 'Qty');
        setVal('posColLabel_mrp', 'MRP');
        setVal('posColLabel_disc', 'Disc');
        setVal('posColLabel_sell', 'Sell');
        setVal('posColLabel_gst', 'GST');
        setVal('posColLabel_tax_added', 'Tax+Amt');
        setVal('posColLabel_amt', 'Amt');
        setVal('posFieldLabel_taxable', 'Taxable Subtotal');
        setVal('posFieldLabel_cgst', 'CGST');
        setVal('posFieldLabel_sgst', 'SGST');
        setVal('posFieldLabel_total_gst', 'Total GST');
        setVal('posFieldLabel_tax_added', 'Tax Added Amount');
        setVal('posFieldLabel_selling', 'Selling Price Total');
        setVal('posFieldLabel_discount', 'Total Discount');
        setVal('posFieldLabel_coupon', 'Coupon');
        setVal('posFieldLabel_net_amount', 'NET AMOUNT');
        setVal('posReceiptHeaderInput', 'TAX INVOICE / RETAIL RECEIPT');
        setVal('posReceiptFooterInput', 'Thank you for shopping with us!');
        setVal('posInvoiceFormatInput', 'seq_only');
        setVal('posInvoiceDigitsInput', '5');
        setVal('posInvoicePrefixInput', '');
        setVal('posInvoiceStartInput', '1');
        setChk('posShowTimeInput', true);
        setVal('posTimeFormatInput', '12h');
        setVal('posTimePositionInput', 'with_date');
        resetColumnOrderToDefault();
    });

    document.getElementById('posReceiptTestPrintBtn')?.addEventListener('click', () => {
        syncPosReceiptPreview();
        if (posInnerEl && typeof window.printPosThermalReceipt === 'function') {
            [
                'posPaperWidth', 'posContentWidth', 'posFontFamily', 'posFontSize',
                'posFontWeight', 'posLineHeight', 'posMarginLeft', 'posMarginRight',
                'posInkColor', 'posMutedColor', 'posBorderColor', 'posTextStroke',
                'posForceBold', 'posCouponFontSize', 'posExchangeFontSize', 'posRemainingFontSize'
            ].forEach(key => {
                posInnerEl.dataset[key] = posPaperEl.dataset[key];
            });
            window.printPosThermalReceipt(posInnerEl, 'SAMPLE-PREVIEW');
        }
    });

    syncPosReceiptPreview();
});

function toggleAutoBackupScheduleFields() {
    const freqEl = document.getElementById('autoBackupFreqSelect');
    const rangeEl = document.getElementById('autoBackupRangeSelect');
    const freq = freqEl ? freqEl.value : 'monthly';
    const rangeVal = rangeEl ? rangeEl.value : 'current_month';

    const showHide = (id, show) => {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('d-none', !show);
    };

    showHide('backupMonthlyDayWrap', freq === 'monthly');
    showHide('backupWeeklyDayWrap', freq === 'weekly');
    showHide('backupSpecificDateWrap', freq === 'specific_date');
    showHide('backupDailyInfoWrap', freq === 'daily');

    const isCustom = rangeVal === 'custom';
    showHide('backupCustomRangeStartWrap', isCustom);
    showHide('backupCustomRangeEndWrap', isCustom);
}
</script>

<?php if (!empty($canRestoreBackup)): ?>
<div class="modal fade" id="importBackupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= url('system/backup/import') ?>" enctype="multipart/form-data">
                <?= CSRF::field() ?>
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-upload text-success me-2"></i>Import Backup File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Choose Backup Archive (.zip or .sql) <span class="text-danger">*</span></label>
                        <input type="file" name="backup_file" class="form-control" accept=".zip,.sql" required>
                        <div class="form-text text-muted">Supports complete ZIP backup archives (containing SQL data dumps) or direct .sql files.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Note / Description (Optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Exported backup snapshot">
                    </div>
                    <div class="form-check form-switch bg-light p-3 rounded-3 border mb-2">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="restore_now" id="restoreNowSwitch" value="1" checked>
                        <label class="form-check-label fw-bold text-dark" for="restoreNowSwitch">
                            Restore Database Immediately After Upload
                        </label>
                        <div class="small text-muted ms-4">The system will automatically create a pre-restore safety rollback point and apply the uploaded backup data immediately.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-4 fw-semibold shadow-sm"><i class="bi bi-cloud-upload me-1"></i> Import &amp; Apply Backup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>