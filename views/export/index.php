<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <h2 class="mb-1 d-flex align-items-center gap-2">
            <span class="p-2 bg-primary bg-opacity-10 text-primary rounded-3 d-inline-flex align-items-center justify-content-center">
                <i class="bi bi-file-earmark-arrow-down-fill fs-4"></i>
            </span>
            <span>Data Export</span>
        </h2>
    </div>

</div>

<!-- Quick Stats & Facility Overview -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Active Business Concern</div>
                    <div class="fw-bold text-primary fs-5 mt-1 d-flex align-items-center gap-2 flex-wrap">
                        <span><?= e($activeConcern['name'] ?? ($activeFacility['name'] ?? 'Consolidated Enterprise')) ?></span>
                        <?php if (!empty($activeConcern['code'])): ?>
                            <span class="badge bg-primary text-white" style="font-size: 10px;"><?= e($activeConcern['code']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-buildings text-primary me-1"></i><?= !empty($activeConcern['legal_name']) ? e($activeConcern['legal_name']) : (!empty($activeFacility['name']) ? 'Facility: ' . e($activeFacility['name']) : 'Multi-Concern Architecture') ?>
                    </div>
                </div>
                <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                    <i class="bi bi-buildings fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Export Format Support</div>
                    <div class="fw-bold text-success fs-5 mt-1">Excel CSV &amp; Printable Summary</div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i>Native decimal formatting with UTF-8 BOM
                    </div>
                </div>
                <div class="bg-success-subtle text-success revenue-kpi-icon">
                    <i class="bi bi-file-earmark-spreadsheet fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Query Engine Optimization</div>
                    <div class="fw-bold text-info-emphasis fs-5 mt-1">High-Speed SARGable Range Scan</div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-lightning-charge text-info me-1"></i>Indexed date predicates &amp; pre-joined aggregations
                    </div>
                </div>
                <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon">
                    <i class="bi bi-lightning-charge fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Export Configuration Form -->
<form method="GET" action="<?= url('export/download') ?>" target="_blank" id="exportMainForm">
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-sliders text-primary"></i>
                    <span>Configure Export Dataset</span>
                </h5>
                <span class="badge bg-primary-subtle text-primary fw-semibold px-2.5 py-1.5 rounded-pill">
                    <?= count($modules) ?> Data Modules Available
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <!-- 1. Report Period Selection -->
            <div class="mb-4 pb-3 border-bottom">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <label class="form-label fw-bold text-dark mb-0 fs-6">
                        <span class="badge bg-primary text-white rounded-circle me-1" style="width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">1</span>
                        Select Export Date Period
                    </label>
                    <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="period_type" id="periodTypeMonth" value="MONTH" checked onchange="togglePeriodInputs()">
                        <label class="btn btn-outline-primary fw-semibold" for="periodTypeMonth">Month-Wise</label>

                        <input type="radio" class="btn-check" name="period_type" id="periodTypeCustom" value="CUSTOM" onchange="togglePeriodInputs()">
                        <label class="btn btn-outline-primary fw-semibold" for="periodTypeCustom">Custom Date Range</label>
                    </div>
                </div>

                <!-- Month-wise Picker -->
                <div class="row g-3" id="monthPickerRow">
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1 fw-semibold">Select Month</label>
                        <select name="selected_month" class="form-select fw-semibold" onchange="refreshExportModuleCounts()">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= ($curMonth === $m) ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1 fw-semibold">Select Year</label>
                        <select name="selected_year" class="form-select fw-semibold" onchange="refreshExportModuleCounts()">
                            <?php for ($y = $curYear - 3; $y <= $curYear + 2; $y++): ?>
                                <option value="<?= $y ?>" <?= ($y === $curYear) ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <!-- Custom Date Picker -->
                <div class="row g-3 d-none" id="customPickerRow">
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1 fw-semibold" for="exportDateFrom">From Date (Start)</label>
                        <input type="date" id="exportDateFrom" name="date_from" class="form-control" value="<?= e($firstDayOfMonth) ?>" onchange="onExportCustomDateChange()" oninput="onExportCustomDateChange()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1 fw-semibold" for="exportDateTo">To Date (End)</label>
                        <input type="date" id="exportDateTo" name="date_to" class="form-control" value="<?= e($today) ?>" onchange="onExportCustomDateChange()" oninput="onExportCustomDateChange()">
                    </div>
                </div>
            </div>

            <!-- 1b. Business Concern Scoping & Filtering -->
            <?php if (!empty($showConcernFilter)): ?>
            <div class="mb-4 pb-3 border-bottom">
                <div class="concern-filter-panel border rounded-3 bg-light bg-opacity-50 p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                        <div>
                            <label class="form-label fw-bold text-dark mb-1 fs-6">
                                <i class="bi bi-buildings-fill me-1 text-primary"></i>
                                Filter by Business Concern
                            </label>
                            <div class="small text-muted">Choose one or more entities, or leave all unselected for a consolidated export.</div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <?php if (!empty($isAdminUser)): ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="selectConcernFilter('ALL')">
                                <i class="bi bi-globe me-1"></i>All concerns
                            </button>
                            <?php endif; ?>
                            <?php if (!empty($activeConcern['id'])): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="selectConcernFilter('<?= (int)$activeConcern['id'] ?>')">
                                    <i class="bi bi-crosshair me-1"></i>Active: <?= e($activeConcern['code']) ?>
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm btn-link text-secondary text-decoration-none" onclick="clearConcernFilter()">
                                Clear
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($concerns)): ?>
                        <div class="row g-2" id="exportConcernOptions" role="group" aria-label="Business concern filters">
                            <?php foreach ($concerns as $concern): ?>
                                <?php $preCheck = empty($isAdminUser) && !empty($activeConcern['id']) && (int)$activeConcern['id'] === (int)$concern['id']; ?>
                                <div class="col-sm-6 col-xl-4">
                                    <label class="concern-filter-card d-flex align-items-start gap-3 border rounded-3 bg-white p-3 h-100" for="exportConcern<?= (int)$concern['id'] ?>">
                                        <input type="checkbox"
                                               class="form-check-input mt-1 concern-filter-checkbox"
                                               name="concern_ids[]"
                                               id="exportConcern<?= (int)$concern['id'] ?>"
                                               value="<?= (int)$concern['id'] ?>"
                                               data-code="<?= e($concern['code']) ?>"
                                               data-modules="<?= e($concern['enabled_modules'] ?? '') ?>"
                                               <?= $preCheck ? 'checked' : '' ?>
                                               onchange="handleConcernSelectionChange()">
                                        <span class="flex-grow-1">
                                            <span class="d-flex justify-content-between align-items-center gap-2">
                                                <span class="fw-semibold text-dark"><?= e($concern['name']) ?></span>
                                                <span class="badge bg-primary-subtle text-primary border"><?= e($concern['code']) ?></span>
                                            </span>
                                            <?php if (!empty($concern['legal_name'])): ?>
                                                <span class="d-block small text-muted mt-1"><?= e($concern['legal_name']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($concern['gst_number'])): ?>
                                                <span class="d-block small text-muted mt-1">GSTIN <?= e($concern['gst_number']) ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-light border mb-0 small">No business concerns are available to filter.</div>
                    <?php endif; ?>

                    <div id="concernFilterHelp" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                        <span class="small text-muted">The selected concerns scope procurement, manufacturing, warehousing, and financial records.</span>
                        <span id="concernSelectionBadge" class="badge rounded-pill bg-primary-subtle text-primary border px-3 py-2" aria-live="polite">All Business Concerns (Consolidated)</span>
                    </div>
                </div>
            </div>
            <?php elseif (!empty($concerns) && empty($isAdminUser)): ?>
                <?php foreach ($concerns as $onlyConcern): ?>
                    <input type="hidden" name="concern_ids[]" class="concern-filter-hidden" value="<?= (int)$onlyConcern['id'] ?>">
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- 1c. Destination Warehouse Filter -->
            <div class="mb-4 pb-3 border-bottom">
                <div class="warehouse-filter-panel border rounded-3 bg-light bg-opacity-50 p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                        <div>
                            <label class="form-label fw-bold text-dark mb-1 fs-6">
                                <i class="bi bi-buildings me-1 text-primary"></i>
                                Filter by Consignee / Destination Warehouse
                            </label>
                            <div class="small text-muted">Choose one or more warehouses to scope outward dispatches &amp; stock ledger, or leave unselected for all warehouses.</div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="selectWarehouseFilter('ALL')">
                                <i class="bi bi-check2-all me-1"></i>All warehouses
                            </button>
                            <button type="button" class="btn btn-sm btn-link text-secondary text-decoration-none" onclick="clearWarehouseFilter()">
                                Clear
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($warehouses)): ?>
                        <div class="row g-2" id="exportWarehouseOptions" role="group" aria-label="Destination warehouse filters">
                            <?php foreach ($warehouses as $warehouse): ?>
                                <div class="col-sm-6 col-xl-4 warehouse-filter-col" data-concern-id="<?= (int)($warehouse['concern_id'] ?? 0) ?>">
                                    <label class="warehouse-filter-card concern-filter-card d-flex align-items-start gap-3 border rounded-3 bg-white p-3 h-100" for="exportWarehouse<?= (int)$warehouse['id'] ?>">
                                        <input type="checkbox"
                                               class="form-check-input mt-1 warehouse-filter-checkbox"
                                               name="warehouse_ids[]"
                                               id="exportWarehouse<?= (int)$warehouse['id'] ?>"
                                               value="<?= (int)$warehouse['id'] ?>"
                                               data-code="<?= e($warehouse['code'] ?? '') ?>"
                                               data-name="<?= e($warehouse['name'] ?? '') ?>"
                                               data-concern-id="<?= (int)($warehouse['concern_id'] ?? 0) ?>"
                                               onchange="handleWarehouseSelectionChange()">
                                        <span class="flex-grow-1 min-w-0">
                                            <span class="d-flex justify-content-between align-items-center gap-2">
                                                <span class="fw-semibold text-dark text-truncate"><?= e($warehouse['name']) ?></span>
                                                <?php if (!empty($warehouse['code'])): ?>
                                                    <span class="badge bg-primary-subtle text-primary border flex-shrink-0"><?= e($warehouse['code']) ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <?php if (!empty($warehouse['concern_name']) || !empty($warehouse['concern_code'])): ?>
                                                <span class="d-block small text-muted mt-1">
                                                    <i class="bi bi-diagram-2 me-1"></i><?= e($warehouse['concern_name'] ?: $warehouse['concern_code']) ?><?= (!empty($warehouse['concern_name']) && !empty($warehouse['concern_code'])) ? ' (' . e($warehouse['concern_code']) . ')' : '' ?>
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div id="warehouseFilterEmpty" class="alert alert-warning <?= empty($warehouses) ? '' : 'd-none' ?> small mt-2 mb-0" role="status" aria-live="polite">
                        <?= empty($warehouses) ? 'No active warehouses are available. Create or activate a warehouse to use this filter.' : '' ?>
                    </div>

                    <div id="warehouseFilterHelp" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                        <span class="small text-muted">Leave unselected to include every destination warehouse across your export.</span>
                        <span id="warehouseSelectionBadge" class="badge rounded-pill bg-primary-subtle text-primary border px-3 py-2" aria-live="polite">All Warehouses (Consolidated)</span>
                    </div>
                </div>
            </div>

            <!-- 1d. Staff / User & Employee ID Filter -->
            <div class="mb-4 pb-3 border-bottom">
                <label class="form-label fw-bold text-dark mb-2 fs-6">
                    <i class="bi bi-person-badge me-1 text-primary"></i>
                    Filter by Staff / Employee ID
                </label>
                <div class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <input type="hidden" name="staff_id" id="exportStaffSelect" value="0">
                        <div class="dropdown staff-searchable-dropdown position-relative" id="mainStaffDropdown">
                            <button type="button" class="form-select text-start d-flex align-items-center justify-content-between fw-semibold" onclick="toggleStaffDropdown('mainStaffDropdown', event)" aria-expanded="false">
                                <span class="text-truncate staff-dd-label" id="mainStaffDropdownLabel">All Staff / Users (No Staff Filter)</span>
                            </button>
                            <div class="dropdown-menu staff-dd-menu shadow-lg p-2 w-100" style="position: absolute; top: 100%; left: 0; z-index: 2500; margin-top: 2px;">
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 staff-dd-search" placeholder="Search staff name, employee ID, username or role..." autocomplete="off" oninput="filterStaffDropdownOptions('mainStaffDropdown', this.value)">
                                </div>
                                <div class="staff-dd-options list-group list-group-flush" style="max-height: 220px; overflow-y: auto;">
                                    <button type="button" class="list-group-item list-group-item-action py-1.5 px-2 small fw-semibold staff-dd-opt active" data-id="0" data-emp-id="" data-label="All Staff / Users (No Staff Filter)" data-search="all staff users" onclick="selectStaffOption('main', 0, 'All Staff / Users (No Staff Filter)')">
                                        All Staff / Users (No Staff Filter)
                                    </button>
                                    <?php foreach (($staffUsers ?? []) as $su):
                                        $suName = $su['full_name'] ?: $su['username'];
                                        $suEmpId = trim((string)($su['emp_id'] ?? ''));
                                        $suRole = !empty($su['staff_role']) ? $su['staff_role'] : ($su['department'] ?? '');
                                        $suDisplay = $suName . ($suEmpId !== '' ? ' [' . $suEmpId . ']' : '') . ($suRole !== '' ? ' · ' . $suRole : '');
                                        $suSearch = strtolower($suName . ' ' . $suEmpId . ' ' . ($su['username'] ?? '') . ' ' . $suRole);
                                    ?>
                                        <button type="button" class="list-group-item list-group-item-action py-1.5 px-2 small staff-dd-opt d-flex align-items-center justify-content-between gap-2" data-id="<?= (int)$su['id'] ?>" data-emp-id="<?= e(strtoupper($suEmpId)) ?>" data-label="<?= e($suDisplay) ?>" data-search="<?= e($suSearch) ?>" onclick='selectStaffOption("main", <?= (int)$su['id'] ?>, <?= json_encode($suDisplay, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                            <span class="fw-semibold text-truncate"><?= e($suName) ?></span>
                                            <span class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                                                <?php if ($suEmpId !== ''): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 10px;"><?= e($suEmpId) ?></span>
                                                <?php endif; ?>
                                                <?php if ($suRole !== ''): ?>
                                                    <span class="badge bg-light text-secondary border" style="font-size: 10px;"><?= e($suRole) ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="input-group">
                            <span class="input-group-text bg-light text-primary fw-semibold" title="Filter directly by Employee ID"><i class="bi bi-hash"></i></span>
                            <input type="text" name="emp_id" id="exportEmpIdQuickInput" class="form-control text-uppercase font-monospace" placeholder="Emp ID (e.g. EMP0001)" autocomplete="off" oninput="applyEmpIdQuickFilter(this.value)">
                            <button type="button" class="btn btn-outline-secondary" title="Clear Employee ID filter" onclick="applyEmpIdQuickFilter('', true)">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-muted">
                            <i class="bi bi-info-circle me-1 text-primary"></i>Select a staff member or type an Employee ID to filter bills, stock movements, QC, cutting, stitching, outward, expenses, coupons &amp; cash entries.
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Data Modules Selection -->
            <div class="mb-4 pb-3 border-bottom" id="exportModulesSection">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <label class="form-label fw-bold text-dark mb-0 fs-6">
                        <span class="badge bg-primary text-white rounded-circle me-1" style="width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">2</span>
                        Choose Data Modules to Include
                    </label>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="form-check form-switch mb-0 me-2">
                            <input class="form-check-input cursor-pointer" type="checkbox" id="toggleOnlyWithData" onchange="applyExportModuleVisibility()">
                            <label class="form-check-label small fw-semibold cursor-pointer" for="toggleOnlyWithData">Only With Data</label>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-success py-0.5 px-2.5 fw-semibold fs-7" onclick="selectStockLedgerOnly()" title="Select only Stock Ledger for export or live preview">
                            <i class="bi bi-arrow-left-right me-1"></i>Stock Ledger Only
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-dark py-0.5 px-2.5 fw-semibold fs-7" onclick="selectQrProfitLossOnly()" title="Select only Profit & Loss module for standalone export or live preview">
                            <i class="bi bi-graph-up-arrow me-1 text-success"></i>Profit &amp; Loss Only
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary py-0.5 px-2.5 fw-semibold fs-7" onclick="selectEnabledConcernModules()" id="btnAutoConcernModules" title="Automatically check only modules authorized for the selected concern(s)">
                            <i class="bi bi-shield-check me-1"></i>Select Concern Modules
                        </button>
                        <span class="text-muted">|</span>
                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none fw-semibold" onclick="toggleAllExportModules(true)">Select All</button>
                        <span class="text-muted">|</span>
                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary fw-semibold" onclick="toggleAllExportModules(false)">Clear</button>
                    </div>
                </div>

                <div class="row g-3">
                    <?php 
                    $categories = [];
                    foreach ($modules as $modKey => $modInfo) {
                        $cat = $modInfo['category'] ?? 'General';
                        $categories[$cat][$modKey] = $modInfo;
                    }
                    ?>
                    <?php foreach ($categories as $catName => $catModules): ?>
                        <div class="col-12 mt-3 export-cat-header" data-export-cat="<?= e($catName) ?>">
                            <span class="text-uppercase tracking-wider text-muted fw-bold small" style="letter-spacing: 0.05em; font-size: 11px;">
                                <i class="bi bi-tag-fill me-1 text-primary"></i> <?= e($catName) ?>
                            </span>
                        </div>
                        <?php foreach ($catModules as $modKey => $mod): ?>
                            <div class="col-md-6 col-lg-4 export-mod-card" data-export-mod="<?= e($modKey) ?>" data-export-cat="<?= e($catName) ?>">
                                <div class="p-3 bg-light bg-opacity-50 rounded-3 border h-100 hover-shadow transition">
                                    <div class="form-check d-flex align-items-start gap-2">
                                        <input class="form-check-input export-mod-cb mt-1" type="checkbox" name="modules[]" value="<?= e($modKey) ?>" id="mod_<?= e($modKey) ?>" checked>
                                        <label class="form-check-label w-100 cursor-pointer" for="mod_<?= e($modKey) ?>">
                                            <div class="fw-bold text-dark d-flex align-items-center justify-content-between gap-1.5 mb-1">
                                                <span class="d-flex align-items-center gap-1.5">
                                                    <i class="<?= e($mod['icon']) ?> text-<?= e($mod['color']) ?>"></i>
                                                    <span><?= e($mod['name']) ?></span>
                                                </span>
                                                <span class="badge bg-secondary-subtle text-secondary border export-mod-count" data-mod="<?= e($modKey) ?>" style="font-size: 10px;">...</span>
                                            </div>
                                            <div class="text-muted small" style="font-size: 11.5px; line-height: 1.35;">
                                                <?= e($mod['desc']) ?>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 3. Export Format Selection -->
            <div>
                <label class="form-label fw-bold text-dark mb-3 fs-6">
                    <span class="badge bg-primary text-white rounded-circle me-1" style="width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">3</span>
                    Choose Export Format
                </label>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="card border p-3 rounded-3 cursor-pointer h-100 transition format-card active" for="formatCsv" style="border-width: 2px !important;">
                            <div class="form-check d-flex align-items-start gap-3">
                                <input class="form-check-input mt-1" type="radio" name="format" id="formatCsv" value="CSV" checked onchange="highlightFormat(this)">
                                <div>
                                    <div class="fw-bold text-success fs-6 d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-file-earmark-excel-fill fs-5"></i>
                                        <span>CSV Spreadsheet (Microsoft Excel Compatible)</span>
                                    </div>
                                    <div class="text-muted small">
                                        Exports raw dataset tables, executive summaries, numeric totals, and clean decimal numbers compatible with Microsoft Excel, Google Sheets, and ERP imports.
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="card border p-3 rounded-3 cursor-pointer h-100 transition format-card" for="formatPrint" style="border-width: 2px !important;">
                            <div class="form-check d-flex align-items-start gap-3">
                                <input class="form-check-input mt-1" type="radio" name="format" id="formatPrint" value="PRINT" onchange="highlightFormat(this)">
                                <div>
                                    <div class="fw-bold text-primary fs-6 d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-printer-fill fs-5"></i>
                                        <span>Printable Master Summary Report (HTML / PDF)</span>
                                    </div>
                                    <div class="text-muted small">
                                        Generates a formatted executive visual presentation with KPI cards, P&amp;L margin tables, operational yields, and ready-to-print PDF layout.
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer bg-light py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small">
                    <i class="bi bi-info-circle me-1 text-primary"></i> Data is retrieved with high-speed indexed range scans.
                </span>
                <span id="exportSyncedFilterBadge" class="badge bg-success-subtle text-success border border-success-subtle d-none" style="font-size: 11px;"></span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-primary px-4 py-2.5 fw-semibold shadow-sm d-flex align-items-center gap-2" id="btnPreviewExportPdf" onclick="openExportPdfPreview()">
                    <i class="bi bi-eye-fill"></i>
                    <span>Preview PDF Report</span>
                </button>
                <button type="submit" class="btn btn-primary px-4 py-2.5 fw-semibold shadow-sm d-flex align-items-center gap-2">
                    <i class="bi bi-download"></i>
                    <span>Generate &amp; Download Export</span>
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Floating Exact PDF Format Preview Modal -->
<div class="modal fade" id="exportPreviewModal" tabindex="-1" aria-labelledby="exportPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered export-preview-dialog">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-white py-3 px-4 border-bottom rounded-top-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="me-auto">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-1" id="exportPreviewModalLabel">
                        <span class="p-1.5 bg-primary bg-opacity-10 text-primary rounded-2 d-inline-flex align-items-center justify-content-center">
                            <i class="bi bi-file-earmark-pdf-fill"></i>
                        </span>
                        <span>Live Report Preview (Exact Printable PDF Format)</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-none" id="previewStaleBadge" style="font-size: 11px;">
                            <i class="bi bi-arrow-repeat me-1"></i>Selection changed — click Apply &amp; Refresh
                        </span>
                    </h5>
                    <div class="small text-muted" id="previewScopeSummary">Preparing PDF preview...</div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold d-flex align-items-center gap-1" onclick="scrollBackToExportModules()">
                        <i class="bi bi-sliders"></i>
                        <span>Change Modules</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold d-flex align-items-center gap-1" onclick="applyPreviewFiltersAndReload()">
                        <i class="bi bi-arrow-clockwise"></i>
                        <span>Refresh</span>
                    </button>
                    <a href="#" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold d-flex align-items-center gap-1" id="previewOpenTabLink">
                        <i class="bi bi-box-arrow-up-right"></i>
                        <span>Full Tab</span>
                    </a>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold d-flex align-items-center gap-1" onclick="printExportPreviewFrame()">
                        <i class="bi bi-printer-fill"></i>
                        <span>Print / Save PDF</span>
                    </button>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close" onclick="closeExportPdfPreview()"></button>
                </div>
            </div>
            <div class="modal-body p-0 position-relative bg-light d-flex flex-column" style="overflow: visible;">
                <!-- Preview Filter Box: Searchable Staff + Optimized Table Selection (Syncs to Export Form on Close) -->
                <div id="previewFilterBox" class="bg-white border-bottom px-4 py-2.5" style="position: relative; z-index: 50;">
                    <div class="row g-2 align-items-end">
                        <div class="col-lg-4 col-md-5">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-person-badge me-1 text-primary"></i>Filter by Staff / Employee ID
                            </label>
                            <input type="hidden" id="previewStaffSelect" value="0">
                            <div class="dropdown staff-searchable-dropdown position-relative" id="previewStaffDropdown">
                                <button type="button" class="form-select form-select-sm text-start d-flex align-items-center justify-content-between fw-semibold" onclick="toggleStaffDropdown('previewStaffDropdown', event)" aria-expanded="false">
                                    <span class="text-truncate staff-dd-label" id="previewStaffDropdownLabel">All Staff / Users</span>
                                </button>
                                <div class="dropdown-menu staff-dd-menu shadow-lg p-2 w-100" style="position: absolute; top: 100%; left: 0; z-index: 2500; margin-top: 2px;">
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                        <input type="text" class="form-control border-start-0 staff-dd-search" id="previewStaffSearchInput" placeholder="Search name, emp ID, username or role..." autocomplete="off" oninput="filterStaffDropdownOptions('previewStaffDropdown', this.value)">
                                    </div>
                                    <div class="staff-dd-options list-group list-group-flush" style="max-height: 220px; overflow-y: auto;">
                                        <button type="button" class="list-group-item list-group-item-action py-1.5 px-2 small fw-semibold staff-dd-opt active" data-id="0" data-emp-id="" data-label="All Staff / Users" data-search="all staff users" onclick="selectStaffOption('preview', 0, 'All Staff / Users')">
                                            All Staff / Users
                                        </button>
                                        <?php foreach (($staffUsers ?? []) as $su):
                                            $suName = $su['full_name'] ?: $su['username'];
                                            $suEmpId = trim((string)($su['emp_id'] ?? ''));
                                            $suRole = !empty($su['staff_role']) ? $su['staff_role'] : ($su['department'] ?? '');
                                            $suDisplay = $suName . ($suEmpId !== '' ? ' [' . $suEmpId . ']' : '') . ($suRole !== '' ? ' · ' . $suRole : '');
                                            $suSearch = strtolower($suName . ' ' . $suEmpId . ' ' . ($su['username'] ?? '') . ' ' . $suRole);
                                        ?>
                                            <button type="button" class="list-group-item list-group-item-action py-1.5 px-2 small staff-dd-opt d-flex align-items-center justify-content-between gap-2" data-id="<?= (int)$su['id'] ?>" data-emp-id="<?= e(strtoupper($suEmpId)) ?>" data-label="<?= e($suDisplay) ?>" data-search="<?= e($suSearch) ?>" onclick='selectStaffOption("preview", <?= (int)$su['id'] ?>, <?= json_encode($suDisplay, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                <span class="fw-semibold text-truncate"><?= e($suName) ?></span>
                                                <span class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                                                    <?php if ($suEmpId !== ''): ?>
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 10px;"><?= e($suEmpId) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($suRole !== ''): ?>
                                                        <span class="badge bg-light text-secondary border" style="font-size: 10px;"><?= e($suRole) ?></span>
                                                    <?php endif; ?>
                                                </span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-4">
                            <label for="previewTableSearchInput" class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-search me-1 text-primary"></i>Search Table / Module
                            </label>
                            <input type="text" id="previewTableSearchInput" class="form-control form-control-sm" placeholder="Find module (e.g. billing, coupons)..." oninput="filterPreviewTablePills(this.value)">
                        </div>

                        <div class="col-lg-5 col-md-3 d-flex align-items-center justify-content-lg-end gap-1.5 flex-wrap">
                            <span class="badge bg-primary-subtle text-primary border px-2 py-1.5 fw-semibold me-auto" id="previewTableCountLabel" style="font-size: 11px;">0 tables</span>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" style="font-size: 11.5px;" onclick="toggleAllPreviewTables(true)">All</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" style="font-size: 11.5px;" onclick="toggleAllPreviewTables(false)">Clear</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" id="btnTogglePreviewTables" style="font-size: 11.5px;" onclick="togglePreviewTablesDrawer()">
                                <i class="bi bi-chevron-up me-1"></i>Hide Tables
                            </button>
                            <button type="button" class="btn btn-primary btn-sm fw-semibold px-3 py-1" onclick="applyPreviewFiltersAndReload()">
                                <i class="bi bi-funnel-fill me-1"></i>Apply &amp; Refresh
                            </button>
                        </div>
                    </div>

                    <div id="previewTableSelectionWrap" class="mt-2 pt-2 border-top">
                        <div class="preview-mod-grid" id="previewTableSelectionGrid">
                            <?php foreach ($modules as $modKey => $modInfo): ?>
                                <label class="preview-mod-chip" data-search="<?= e(strtolower($modInfo['name'] . ' ' . ($modInfo['category'] ?? ''))) ?>">
                                    <input type="checkbox" class="form-check-input preview-mod-cb m-0" value="<?= e($modKey) ?>" data-label="<?= e($modInfo['name']) ?>" onchange="onPreviewControlChanged(false)">
                                    <i class="<?= e($modInfo['icon']) ?> text-<?= e($modInfo['color']) ?> preview-mod-icon"></i>
                                    <span class="preview-mod-name text-truncate"><?= e($modInfo['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="position-relative flex-grow-1" style="min-height: 380px;">
                    <div id="exportPreviewLoading" class="position-absolute top-0 start-0 w-100 h-100 d-none flex-column align-items-center justify-content-center bg-white bg-opacity-75" style="z-index: 5;">
                        <div class="spinner-border text-primary mb-2" role="status"></div>
                        <div class="fw-semibold text-dark small">Rendering exact PDF layout for selected tables &amp; staff...</div>
                    </div>
                    <iframe id="exportPreviewFrame" title="PDF Report Preview" style="width: 100%; height: 58vh; min-height: 380px; border: 0; display: block; background: #f8fafc;"></iframe>
                </div>
            </div>
            <div class="modal-footer bg-white py-2.5 px-4 border-top rounded-bottom-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">
                    <i class="bi bi-check2-circle text-success me-1"></i>When you close preview, your selected tables &amp; staff filter automatically stay applied for export.
                </span>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="scrollBackToExportModules()">
                        <i class="bi bi-sliders me-1"></i>Back to Change Selection
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary fw-semibold" data-bs-dismiss="modal" onclick="closeExportPdfPreview()">
                        <i class="bi bi-x-circle me-1"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const CONCERN_MODULE_MAPPING = {
    'purchases': ['purchases', 'rolls', 'raw_materials', 'third_party_products', 'qr_generations', 'qr_profit_loss', 'suppliers', 'goods_inward'],
    'production': ['programs', 'cuttings', 'cutting_outwards', 'stitching', 'qc', 'damages', 'damage_outwards', 'catalog', 'variants', 'qr_generations', 'qr_profit_loss'],
    'warehouse': ['outward', 'inventory', 'stock_ledger', 'stock_requests'],
    'retail_pos': ['billing', 'direct_billing', 'coupons', 'cash_flow', 'qr_profit_loss'],
    'digital_sales': ['billing', 'direct_billing', 'outward', 'cash_flow'],
    'returns': ['returns'],
    'expenses': ['expenses', 'wastage', 'cash_flow'],
    'assets': ['assets', 'asset_maintenance']
};
let latestExportCounts = {};

function togglePeriodInputs(skipRefresh = false) {
    const isMonth = Boolean(document.getElementById('periodTypeMonth')?.checked);
    const mRow = document.getElementById('monthPickerRow');
    const cRow = document.getElementById('customPickerRow');
    const monthSelect = document.querySelector('[name="selected_month"]');
    const yearSelect = document.querySelector('[name="selected_year"]');
    const fromInput = document.getElementById('exportDateFrom');
    const toInput = document.getElementById('exportDateTo');

    if (mRow) mRow.classList.toggle('d-none', !isMonth);
    if (cRow) cRow.classList.toggle('d-none', isMonth);
    if (monthSelect) monthSelect.disabled = !isMonth;
    if (yearSelect) yearSelect.disabled = !isMonth;
    if (fromInput) {
        fromInput.disabled = isMonth;
        fromInput.required = !isMonth;
    }
    if (toInput) {
        toInput.disabled = isMonth;
        toInput.required = !isMonth;
    }
    syncCustomDateBounds();
    markExportPreviewStale();
    if (!skipRefresh) {
        refreshExportModuleCounts();
    }
}

function syncCustomDateBounds() {
    const fromInput = document.getElementById('exportDateFrom');
    const toInput = document.getElementById('exportDateTo');
    if (!fromInput || !toInput) return;
    toInput.min = fromInput.value || '';
    fromInput.max = toInput.value || '';
}

function onExportCustomDateChange() {
    const fromInput = document.getElementById('exportDateFrom');
    const toInput = document.getElementById('exportDateTo');
    if (fromInput && toInput && fromInput.value && toInput.value && fromInput.value > toInput.value) {
        toInput.value = fromInput.value;
    }
    syncCustomDateBounds();
    markExportPreviewStale();
    refreshExportModuleCounts();
}

function toggleAllExportModules(check) {
    document.querySelectorAll('.export-mod-cb').forEach(cb => cb.checked = check);
    markExportPreviewStale();
}

function highlightFormat(radio) {
    document.querySelectorAll('.format-card').forEach(c => c.classList.remove('active', 'border-primary', 'border-success'));
    if (radio.value === 'CSV') {
        radio.closest('.format-card').classList.add('active', 'border-success');
    } else {
        radio.closest('.format-card').classList.add('active', 'border-primary');
    }
}

function submitQuickPrint() {
    const form = document.getElementById('exportMainForm');
    const oldFormat = form.querySelector('input[name="format"]:checked').value;
    document.getElementById('formatPrint').checked = true;
    form.submit();
    setTimeout(() => {
        document.getElementById('format' + (oldFormat === 'CSV' ? 'Csv' : 'Print')).checked = true;
    }, 100);
}

function selectSingleExportModule(moduleKey) {
    document.querySelectorAll('.export-mod-cb').forEach(cb => {
        cb.checked = (cb.value === moduleKey);
    });
    markExportPreviewStale();
    const modSection = document.getElementById('exportModulesSection');
    if (modSection) {
        modSection.classList.add('ring-highlight-modules');
        setTimeout(() => modSection.classList.remove('ring-highlight-modules'), 1200);
    }
}

function selectStockLedgerOnly() {
    selectSingleExportModule('stock_ledger');
}

function selectQrProfitLossOnly() {
    selectSingleExportModule('qr_profit_loss');
}

function submitSingleModuleExport(csvBaseUrl, printBaseUrl, format = 'CSV') {
    const params = new URLSearchParams();
    const isMonth = Boolean(document.getElementById('periodTypeMonth')?.checked);
    params.set('period_type', isMonth ? 'MONTH' : 'CUSTOM');
    if (isMonth) {
        params.set('selected_month', document.querySelector('select[name="selected_month"]')?.value || '');
        params.set('selected_year', document.querySelector('select[name="selected_year"]')?.value || '');
    } else {
        const fromVal = document.getElementById('exportDateFrom')?.value || '';
        const toVal = document.getElementById('exportDateTo')?.value || '';
        if (!fromVal || !toVal) {
            alert('Please select both From Date and To Date for custom export.');
            return;
        }
        params.set('date_from', fromVal);
        params.set('date_to', toVal);
    }

    const staffId = document.getElementById('exportStaffSelect')?.value || '0';
    if (parseInt(staffId, 10) > 0) {
        params.set('staff_id', staffId);
    }
    const empIdVal = (document.getElementById('exportEmpIdQuickInput')?.value || '').trim();
    if (empIdVal !== '') {
        params.set('emp_id', empIdVal);
    }

    document.querySelectorAll('.warehouse-filter-checkbox:checked').forEach(cb => {
        if (cb.value && !cb.disabled) params.append('warehouse_ids[]', cb.value);
    });

    const selectedConcerns = Array.from(document.querySelectorAll('.concern-filter-checkbox:checked, .concern-filter-hidden'))
        .map(cb => cb.value)
        .filter(v => v && v !== '0');
    if (selectedConcerns.length > 0) {
        selectedConcerns.forEach(cid => params.append('concern_ids[]', cid));
    } else {
        params.set('overall', '1');
    }

    const targetBase = format === 'PRINT' ? printBaseUrl : csvBaseUrl;
    const targetUrl = `${targetBase}?${params.toString()}`;
    if (format === 'PRINT') {
        window.open(targetUrl, '_blank');
    } else {
        window.location.href = targetUrl;
    }
}

function submitStockLedgerOnlyExport(format = 'CSV') {
    submitSingleModuleExport(`<?= url('export/stock-ledger-csv') ?>`, `<?= url('export/stock-ledger-print') ?>`, format);
}

function submitQrProfitLossExport(format = 'CSV') {
    submitSingleModuleExport(`<?= url('export/qr-profit-loss-csv') ?>`, `<?= url('export/qr-profit-loss-print') ?>`, format);
}

function handleConcernSelectionChange() {
    const badge = document.getElementById('concernSelectionBadge');
    if (!badge) return;

    const concernCheckboxes = Array.from(document.querySelectorAll('.concern-filter-checkbox'));
    const selectedOptions = concernCheckboxes.filter(checkbox => checkbox.checked);
    const selectedValues = selectedOptions.map(checkbox => checkbox.value).filter(value => value !== '' && value !== '0');

    concernCheckboxes.forEach(checkbox => {
        const card = checkbox.closest('.concern-filter-card');
        if (card) {
            card.classList.toggle('border-primary', checkbox.checked);
            card.classList.toggle('bg-primary-subtle', checkbox.checked);
            card.classList.toggle('shadow-sm', checkbox.checked);
        }
    });

    if (selectedValues.length === 0) {
        badge.className = 'badge rounded-pill bg-primary-subtle text-primary border px-3 py-2';
        badge.textContent = 'All Business Concerns (Consolidated)';
        filterWarehousesByConcerns([]);
        const onlyDataEl = document.getElementById('toggleOnlyWithData');
        if (onlyDataEl) onlyDataEl.checked = false;
        refreshExportModuleCounts();
        return;
    }

    const codes = selectedOptions.map(option => option.dataset.code).filter(Boolean);
    badge.className = 'badge rounded-pill bg-success-subtle text-success border px-3 py-2';
    badge.textContent = selectedValues.length === 1 
        ? `Scoped Concern: ${codes[0] || '1 Selected'}` 
        : `Scoped: ${selectedValues.length} Concerns (${codes.join(', ')})`;

    filterWarehousesByConcerns(selectedValues);
    refreshExportModuleCounts();
}

function refreshExportModuleCounts() {
    const params = new URLSearchParams();
    const isMonth = document.getElementById('periodTypeMonth')?.checked;
    params.set('period_type', isMonth ? 'MONTH' : 'CUSTOM');
    if (isMonth) {
        params.set('selected_month', document.querySelector('[name="selected_month"]')?.value || '');
        params.set('selected_year', document.querySelector('[name="selected_year"]')?.value || '');
    } else {
        params.set('date_from', document.querySelector('[name="date_from"]')?.value || '');
        params.set('date_to', document.querySelector('[name="date_to"]')?.value || '');
    }
    document.querySelectorAll('.concern-filter-checkbox:checked, .concern-filter-hidden').forEach(cb => {
        if (cb.value) params.append('concern_ids[]', cb.value);
    });

    fetch(`<?= url('api/export/concern-summary') ?>?${params.toString()}`)
        .then(r => r.json())
        .then(res => {
            if (!res || !res.success || !res.counts) return;
            latestExportCounts = res.counts;
            document.querySelectorAll('.export-mod-count').forEach(badge => {
                const mod = badge.dataset.mod;
                const cnt = Number(latestExportCounts[mod] ?? 0);
                badge.textContent = cnt === 1 ? '1 record' : `${cnt.toLocaleString()} records`;
                badge.className = cnt > 0
                    ? 'badge bg-success-subtle text-success border border-success-subtle export-mod-count'
                    : 'badge bg-secondary-subtle text-secondary border export-mod-count';
            });
            applyExportModuleVisibility();
        })
        .catch(() => {});
}

function applyExportModuleVisibility() {
    const onlyWithData = Boolean(document.getElementById('toggleOnlyWithData')?.checked);
    const hasScopedConcern = document.querySelectorAll('.concern-filter-checkbox:checked, .concern-filter-hidden').length > 0;
    const catVisibleCount = {};

    document.querySelectorAll('.export-mod-card').forEach(card => {
        const mod = card.dataset.exportMod;
        const cat = card.dataset.exportCat || '';
        const cnt = Number(latestExportCounts[mod] ?? 0);
        const cb = card.querySelector('.export-mod-cb');
        const shouldHide = onlyWithData && Object.prototype.hasOwnProperty.call(latestExportCounts, mod) && cnt === 0;
        card.classList.toggle('d-none', shouldHide);
        if (onlyWithData && Object.prototype.hasOwnProperty.call(latestExportCounts, mod) && cb) {
            cb.checked = cnt > 0;
        }
        if (!shouldHide) {
            catVisibleCount[cat] = (catVisibleCount[cat] || 0) + 1;
        }
    });

    document.querySelectorAll('.export-cat-header').forEach(hdr => {
        const cat = hdr.dataset.exportCat || '';
        hdr.classList.toggle('d-none', (catVisibleCount[cat] || 0) === 0);
    });
    markExportPreviewStale();
}

function selectConcernFilter(val) {
    const concernCheckboxes = Array.from(document.querySelectorAll('.concern-filter-checkbox'));
    concernCheckboxes.forEach(checkbox => {
        checkbox.checked = val !== 'ALL' && checkbox.value === String(val);
    });
    handleConcernSelectionChange();
}

function clearConcernFilter() {
    selectConcernFilter('ALL');
}

function filterWarehousesByConcerns(concernIds) {
    const whCheckboxes = Array.from(document.querySelectorAll('.warehouse-filter-checkbox'));
    if (whCheckboxes.length === 0) return;

    const cIds = concernIds.map(id => parseInt(id, 10));
    let visibleCount = 0;
    whCheckboxes.forEach(cb => {
        const col = cb.closest('.warehouse-filter-col');
        const whCid = parseInt(cb.dataset.concernId || '0', 10);
        const visible = (cIds.length === 0 || cIds.includes(whCid) || whCid === 0);
        if (col) col.classList.toggle('d-none', !visible);
        cb.disabled = !visible;
        if (!visible) cb.checked = false;
        if (visible) visibleCount++;
    });

    handleWarehouseSelectionChange(true);

    const emptyState = document.getElementById('warehouseFilterEmpty');
    if (emptyState) {
        if (visibleCount > 0) {
            emptyState.classList.add('d-none');
            emptyState.textContent = '';
        } else {
            emptyState.classList.remove('d-none');
            emptyState.textContent = whCheckboxes.length === 0
                ? 'No active warehouses are available. Create or activate a warehouse to use this filter.'
                : 'No active warehouses are linked to the selected concern. Choose All concerns or assign a warehouse to the concern.';
        }
    }
}

function handleWarehouseSelectionChange(skipRefresh = false) {
    const badge = document.getElementById('warehouseSelectionBadge');
    const whCheckboxes = Array.from(document.querySelectorAll('.warehouse-filter-checkbox'));
    const checked = [];

    whCheckboxes.forEach(cb => {
        const card = cb.closest('.warehouse-filter-card');
        if (card) {
            card.classList.toggle('border-primary', cb.checked && !cb.disabled);
            card.classList.toggle('bg-primary-subtle', cb.checked && !cb.disabled);
            card.classList.toggle('shadow-sm', cb.checked && !cb.disabled);
        }
        if (cb.checked && !cb.disabled) checked.push(cb);
    });

    if (badge) {
        if (checked.length === 0) {
            badge.className = 'badge rounded-pill bg-primary-subtle text-primary border px-3 py-2';
            badge.textContent = 'All Warehouses (Consolidated)';
        } else {
            const labels = checked.map(cb => cb.dataset.code || cb.dataset.name).filter(Boolean);
            badge.className = 'badge rounded-pill bg-success-subtle text-success border px-3 py-2';
            badge.textContent = checked.length === 1
                ? `Scoped Warehouse: ${labels[0] || '1 Selected'}`
                : `Scoped: ${checked.length} Warehouses (${labels.join(', ')})`;
        }
    }
    if (!skipRefresh) {
        markExportPreviewStale();
    }
}

function selectWarehouseFilter(target) {
    document.querySelectorAll('.warehouse-filter-checkbox').forEach(cb => {
        if (cb.disabled) {
            cb.checked = false;
            return;
        }
        cb.checked = (target === 'ALL');
    });
    handleWarehouseSelectionChange();
}

function clearWarehouseFilter() {
    selectWarehouseFilter('NONE');
}

function selectEnabledConcernModules() {
    const selectedOptions = Array.from(document.querySelectorAll('.concern-filter-checkbox:checked'))
        .filter(checkbox => checkbox.value !== '' && checkbox.value !== '0');
    if (selectedOptions.length === 0) {
        // If all concerns selected, check all
        toggleAllExportModules(true);
        return;
    }

    // Collect all enabled concern module keys
    const enabledConcernModules = new Set();
    selectedOptions.forEach(opt => {
        const raw = opt.dataset.modules || '';
        raw.split(',').map(s => s.trim()).filter(Boolean).forEach(m => enabledConcernModules.add(m));
    });

    // Determine target export modules
    const targetExportModules = new Set();
    enabledConcernModules.forEach(cMod => {
        const mapped = CONCERN_MODULE_MAPPING[cMod] || [];
        mapped.forEach(m => targetExportModules.add(m));
    });

    // Update checkboxes
    let checkedCount = 0;
    document.querySelectorAll('.export-mod-cb').forEach(cb => {
        if (targetExportModules.has(cb.value)) {
            cb.checked = true;
            checkedCount++;
        } else {
            cb.checked = false;
        }
    });

    const btn = document.getElementById('btnAutoConcernModules');
    if (btn) {
        const originalHtml = btn.innerHTML;
        btn.innerHTML = `<i class="bi bi-check-lg me-1 text-success"></i>Selected (${checkedCount}) Modules`;
        setTimeout(() => { btn.innerHTML = originalHtml; }, 2500);
    }
    markExportPreviewStale();
}

function buildExportPrintParams(includePreviewFlag) {
    const params = new URLSearchParams();
    const isMonth = Boolean(document.getElementById('periodTypeMonth')?.checked);
    params.set('period_type', isMonth ? 'MONTH' : 'CUSTOM');
    if (isMonth) {
        params.set('selected_month', document.querySelector('[name="selected_month"]')?.value || '');
        params.set('selected_year', document.querySelector('[name="selected_year"]')?.value || '');
    } else {
        params.set('date_from', document.querySelector('[name="date_from"]')?.value || '');
        params.set('date_to', document.querySelector('[name="date_to"]')?.value || '');
    }

    document.querySelectorAll('.concern-filter-checkbox:checked, .concern-filter-hidden').forEach(cb => {
        if (cb.value) params.append('concern_ids[]', cb.value);
    });

    document.querySelectorAll('.warehouse-filter-checkbox:checked').forEach(cb => {
        if (cb.value && !cb.disabled) params.append('warehouse_ids[]', cb.value);
    });

    const staffVal = document.getElementById('exportStaffSelect')?.value || '0';
    if (parseInt(staffVal, 10) > 0) {
        params.set('staff_id', staffVal);
    }
    const empIdVal = (document.getElementById('exportEmpIdQuickInput')?.value || '').trim();
    if (empIdVal !== '') {
        params.set('emp_id', empIdVal);
    }

    const checkedModules = Array.from(document.querySelectorAll('.export-mod-cb:checked'));
    checkedModules.forEach(cb => {
        if (cb.value) params.append('modules[]', cb.value);
    });

    params.set('format', 'PRINT');
    if (includePreviewFlag) {
        params.set('preview', '1');
    }
    return { params, checkedModules, isMonth };
}

let exportPreviewModalInstance = null;

function closeAllStaffDropdowns(exceptId = null) {
    document.querySelectorAll('.staff-searchable-dropdown').forEach(dd => {
        if (exceptId && dd.id === exceptId) return;
        const menu = dd.querySelector('.staff-dd-menu');
        const btn = dd.querySelector('button[aria-expanded]');
        if (menu) menu.classList.remove('show');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    });
}

function toggleStaffDropdown(dropdownId, evt) {
    if (evt) {
        evt.preventDefault();
        evt.stopPropagation();
    }
    const wrap = document.getElementById(dropdownId);
    if (!wrap) return;
    const menu = wrap.querySelector('.staff-dd-menu');
    const btn = wrap.querySelector('button[aria-expanded]');
    const searchInput = wrap.querySelector('.staff-dd-search');
    if (!menu) return;

    const willOpen = !menu.classList.contains('show');
    closeAllStaffDropdowns(willOpen ? dropdownId : null);
    menu.classList.toggle('show', willOpen);
    if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

    if (willOpen && searchInput) {
        searchInput.value = '';
        filterStaffDropdownOptions(dropdownId, '');
        setTimeout(() => searchInput.focus(), 20);
    }
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('.staff-searchable-dropdown')) {
        closeAllStaffDropdowns();
    }
});

function filterStaffDropdownOptions(dropdownId, query) {
    const wrap = document.getElementById(dropdownId);
    if (!wrap) return;
    const q = String(query || '').toLowerCase().trim();
    wrap.querySelectorAll('.staff-dd-opt').forEach(btn => {
        const hay = String(btn.dataset.search || btn.textContent || '').toLowerCase();
        const show = !q || hay.includes(q);
        btn.classList.toggle('d-none', !show);
    });
}

function setStaffDropdownUi(target, staffId, explicitLabel) {
    const isMain = target === 'main';
    const inputEl = document.getElementById(isMain ? 'exportStaffSelect' : 'previewStaffSelect');
    const wrapEl = document.getElementById(isMain ? 'mainStaffDropdown' : 'previewStaffDropdown');
    const labelEl = document.getElementById(isMain ? 'mainStaffDropdownLabel' : 'previewStaffDropdownLabel');
    const empInputEl = document.getElementById('exportEmpIdQuickInput');
    const sVal = String(staffId || '0');
    if (inputEl) inputEl.value = sVal;

    let resolvedLabel = explicitLabel || (isMain ? 'All Staff / Users (No Staff Filter)' : 'All Staff / Users');
    let resolvedEmpId = '';
    if (wrapEl) {
        wrapEl.querySelectorAll('.staff-dd-opt').forEach(btn => {
            const match = String(btn.dataset.id || '0') === sVal;
            btn.classList.toggle('active', match);
            if (match) {
                resolvedEmpId = String(btn.dataset.empId || '');
                if (!explicitLabel && btn.dataset.label) {
                    resolvedLabel = btn.dataset.label;
                }
            }
        });
    }
    if (labelEl) labelEl.textContent = resolvedLabel;
    if (isMain && empInputEl && document.activeElement !== empInputEl) {
        empInputEl.value = parseInt(sVal, 10) > 0 ? resolvedEmpId : '';
    }
}

function applyEmpIdQuickFilter(rawEmpId, clearField = false) {
    const empInputEl = document.getElementById('exportEmpIdQuickInput');
    const norm = String(rawEmpId || '').trim().toUpperCase();
    if (clearField && empInputEl) {
        empInputEl.value = '';
    }
    if (norm === '') {
        setStaffDropdownUi('main', '0', 'All Staff / Users (No Staff Filter)');
        setStaffDropdownUi('preview', '0', 'All Staff / Users');
        markExportPreviewStale();
        return;
    }
    const opts = Array.from(document.querySelectorAll('#mainStaffDropdown .staff-dd-opt[data-emp-id]'));
    const exactMatch = opts.find(btn => String(btn.dataset.empId || '').toUpperCase() === norm && String(btn.dataset.id || '0') !== '0');
    if (exactMatch) {
        const sid = exactMatch.dataset.id || '0';
        const lbl = exactMatch.dataset.label || '';
        setStaffDropdownUi('main', sid, lbl);
        setStaffDropdownUi('preview', sid, lbl);
    } else {
        setStaffDropdownUi('main', '0', 'All Staff / Users (No Staff Filter)');
        setStaffDropdownUi('preview', '0', 'All Staff / Users');
    }
    markExportPreviewStale();
}

function selectStaffOption(source, staffId, displayLabel) {
    setStaffDropdownUi(source, staffId, displayLabel);
    setStaffDropdownUi(source === 'main' ? 'preview' : 'main', staffId, displayLabel);
    closeAllStaffDropdowns();

    if (source === 'preview') {
        onPreviewControlChanged(true);
    } else {
        markExportPreviewStale();
    }
}

function filterPreviewTablePills(query) {
    const q = String(query || '').toLowerCase().trim();
    document.querySelectorAll('#previewTableSelectionGrid .preview-mod-chip').forEach(chip => {
        const hay = String(chip.dataset.search || chip.textContent || '').toLowerCase();
        chip.classList.toggle('d-none', q !== '' && !hay.includes(q));
    });
}

function togglePreviewTablesDrawer() {
    const wrap = document.getElementById('previewTableSelectionWrap');
    const btn = document.getElementById('btnTogglePreviewTables');
    if (!wrap || !btn) return;
    const willHide = !wrap.classList.contains('d-none');
    wrap.classList.toggle('d-none', willHide);
    btn.innerHTML = willHide
        ? '<i class="bi bi-chevron-down me-1"></i>Show Tables'
        : '<i class="bi bi-chevron-up me-1"></i>Hide Tables';
}

function updatePreviewChipStates() {
    document.querySelectorAll('#previewTableSelectionGrid .preview-mod-chip').forEach(chip => {
        const cb = chip.querySelector('.preview-mod-cb');
        chip.classList.toggle('is-selected', Boolean(cb && cb.checked));
    });
}

function syncMainFiltersToPreviewControls() {
    const selectedSet = new Set(
        Array.from(document.querySelectorAll('.export-mod-cb:checked')).map(cb => cb.value)
    );
    document.querySelectorAll('.preview-mod-cb').forEach(pcb => {
        pcb.checked = selectedSet.has(pcb.value);
    });
    updatePreviewChipStates();
    const mainStaff = document.getElementById('exportStaffSelect');
    const mainLabel = document.getElementById('mainStaffDropdownLabel')?.textContent;
    setStaffDropdownUi('preview', mainStaff ? mainStaff.value : '0', mainLabel);
    updatePreviewTableCountLabel();
}

function syncPreviewFiltersToMainForm(showSyncedBadge = false) {
    const previewCbs = Array.from(document.querySelectorAll('.preview-mod-cb'));
    const checkedPreviewValues = previewCbs.filter(cb => cb.checked).map(cb => cb.value);

    if (checkedPreviewValues.length > 0) {
        const previewSet = new Set(checkedPreviewValues);
        document.querySelectorAll('.export-mod-cb').forEach(cb => {
            cb.checked = previewSet.has(cb.value);
        });
    }

    const prevStaffVal = document.getElementById('previewStaffSelect')?.value || '0';
    const prevStaffLabel = document.getElementById('previewStaffDropdownLabel')?.textContent;
    setStaffDropdownUi('main', prevStaffVal, parseInt(prevStaffVal, 10) > 0 ? prevStaffLabel : 'All Staff / Users (No Staff Filter)');

    if (showSyncedBadge) {
        const badge = document.getElementById('exportSyncedFilterBadge');
        if (badge) {
            const modCount = checkedPreviewValues.length;
            const staffTxt = parseInt(prevStaffVal, 10) > 0 && prevStaffLabel
                ? ` · Staff: ${prevStaffLabel.trim()}`
                : '';
            badge.textContent = `Active Export Filter: ${modCount} table(s)${staffTxt}`;
            badge.classList.remove('d-none');
        }
    }
}

function syncMainStaffToPreview(val) {
    setStaffDropdownUi('preview', val || '0');
    markExportPreviewStale();
}

function updatePreviewTableCountLabel() {
    const total = document.querySelectorAll('.preview-mod-cb').length;
    const cnt = document.querySelectorAll('.preview-mod-cb:checked').length;
    const lbl = document.getElementById('previewTableCountLabel');
    if (lbl) {
        lbl.textContent = `${cnt} / ${total} tables`;
    }
}

function toggleAllPreviewTables(check) {
    document.querySelectorAll('.preview-mod-cb').forEach(cb => { cb.checked = check; });
    onPreviewControlChanged(false);
}

function onPreviewControlChanged(autoReload) {
    updatePreviewChipStates();
    updatePreviewTableCountLabel();
    if (autoReload) {
        applyPreviewFiltersAndReload();
    } else {
        const staleBadge = document.getElementById('previewStaleBadge');
        if (staleBadge) staleBadge.classList.remove('d-none');
        syncPreviewFiltersToMainForm(true);
    }
}

function applyPreviewFiltersAndReload() {
    const checkedPreview = document.querySelectorAll('.preview-mod-cb:checked');
    if (checkedPreview.length === 0) {
        alert('Please select at least one table / module in the preview filter box.');
        return;
    }
    syncPreviewFiltersToMainForm(true);
    loadExportPreviewIframe();
}

function getExportPreviewModal() {
    const modalEl = document.getElementById('exportPreviewModal');
    if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
    if (!exportPreviewModalInstance) {
        exportPreviewModalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalEl.addEventListener('hidden.bs.modal', () => {
            syncPreviewFiltersToMainForm(true);
            const frame = document.getElementById('exportPreviewFrame');
            const staleBadge = document.getElementById('previewStaleBadge');
            if (staleBadge) staleBadge.classList.add('d-none');
            if (frame) frame.removeAttribute('src');
        });
    }
    return exportPreviewModalInstance;
}

function openExportPdfPreview() {
    syncMainFiltersToPreviewControls();
    const tblSearch = document.getElementById('previewTableSearchInput');
    if (tblSearch) tblSearch.value = '';
    filterPreviewTablePills('');
    const checkedModules = Array.from(document.querySelectorAll('.export-mod-cb:checked'));
    if (checkedModules.length === 0) {
        alert('Please select at least one data module in Step 2 to preview.');
        scrollBackToExportModules();
        return;
    }

    const modal = getExportPreviewModal();
    if (modal) {
        modal.show();
    }
    loadExportPreviewIframe();
}

function loadExportPreviewIframe() {
    const { params, checkedModules, isMonth } = buildExportPrintParams(true);
    const frame = document.getElementById('exportPreviewFrame');
    const loading = document.getElementById('exportPreviewLoading');
    const scopeSummary = document.getElementById('previewScopeSummary');
    const staleBadge = document.getElementById('previewStaleBadge');
    const openTabLink = document.getElementById('previewOpenTabLink');

    if (staleBadge) staleBadge.classList.add('d-none');
    if (loading) {
        loading.classList.remove('d-none');
        loading.classList.add('d-flex');
    }

    const modNames = checkedModules.map(cb => {
        const labelEl = cb.closest('.export-mod-card')?.querySelector('label span span');
        return labelEl ? labelEl.textContent.trim() : cb.value;
    });
    const periodTxt = isMonth
        ? `${document.querySelector('[name="selected_month"] option:checked')?.textContent?.trim() || ''} ${document.querySelector('[name="selected_year"]')?.value || ''}`.trim()
        : `${document.querySelector('[name="date_from"]')?.value || ''} to ${document.querySelector('[name="date_to"]')?.value || ''}`;
    const previewNames = modNames.length <= 4
        ? modNames.join(', ')
        : `${modNames.slice(0, 4).join(', ')} +${modNames.length - 4} more`;

    const staffVal = document.getElementById('exportStaffSelect')?.value || '0';
    const staffDropdownLabel = document.getElementById('mainStaffDropdownLabel')?.textContent?.trim() || '';
    const staffLabel = parseInt(staffVal, 10) > 0 && staffDropdownLabel
        ? ` · Staff: ${staffDropdownLabel}`
        : '';

    if (scopeSummary) {
        scopeSummary.textContent = `Period: ${periodTxt} · ${checkedModules.length} table(s): ${previewNames}${staffLabel}`;
    }

    const fullTabParams = new URLSearchParams(params.toString());
    fullTabParams.delete('preview');
    const baseDownloadUrl = `<?= url('export/download') ?>`;
    if (openTabLink) {
        openTabLink.href = `${baseDownloadUrl}?${fullTabParams.toString()}`;
    }

    params.set('_ts', String(Date.now()));
    if (frame) {
        frame.onload = () => {
            if (loading) {
                loading.classList.add('d-none');
                loading.classList.remove('d-flex');
            }
        };
        frame.src = `${baseDownloadUrl}?${params.toString()}`;
    }
}

function closeExportPdfPreview() {
    syncPreviewFiltersToMainForm(true);
    const modal = getExportPreviewModal();
    if (modal) {
        modal.hide();
    }
    const frame = document.getElementById('exportPreviewFrame');
    const staleBadge = document.getElementById('previewStaleBadge');
    if (staleBadge) staleBadge.classList.add('d-none');
    if (frame) frame.removeAttribute('src');
}

function scrollBackToExportModules() {
    closeExportPdfPreview();
    setTimeout(() => {
        const modSection = document.getElementById('exportModulesSection');
        if (!modSection) return;
        modSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        modSection.classList.add('ring-highlight-modules');
        setTimeout(() => modSection.classList.remove('ring-highlight-modules'), 1600);
    }, 180);
}

function printExportPreviewFrame() {
    const frame = document.getElementById('exportPreviewFrame');
    if (frame && frame.contentWindow) {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }
}

function markExportPreviewStale() {
    const modalEl = document.getElementById('exportPreviewModal');
    const staleBadge = document.getElementById('previewStaleBadge');
    if (modalEl && modalEl.classList.contains('show') && staleBadge) {
        staleBadge.classList.remove('d-none');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    togglePeriodInputs(true);

    const hasConcernCheckboxes = document.querySelectorAll('.concern-filter-checkbox').length > 0;
    if (hasConcernCheckboxes) {
        handleConcernSelectionChange();
    } else {
        const hiddenConcernIds = Array.from(document.querySelectorAll('.concern-filter-hidden')).map(el => el.value).filter(Boolean);
        filterWarehousesByConcerns(hiddenConcernIds);
        refreshExportModuleCounts();
    }

    const mainForm = document.getElementById('exportMainForm');
    if (mainForm) {
        mainForm.addEventListener('change', (e) => {
            if (e.target && e.target.name !== 'format') {
                markExportPreviewStale();
            }
        });
        mainForm.addEventListener('submit', (e) => {
            const isCustom = Boolean(document.getElementById('periodTypeCustom')?.checked);
            if (isCustom) {
                const fromVal = document.getElementById('exportDateFrom')?.value || '';
                const toVal = document.getElementById('exportDateTo')?.value || '';
                if (!fromVal || !toVal) {
                    e.preventDefault();
                    alert('Please select both From Date and To Date for Custom Date Range.');
                    return;
                }
                if (fromVal > toVal) {
                    e.preventDefault();
                    alert('From Date cannot be after To Date.');
                    return;
                }
            }
        });
    }
});
</script>

<style>
.concern-filter-card {
    cursor: pointer;
    transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
}

.concern-filter-card:hover,
.concern-filter-card:focus-within {
    border-color: var(--bs-primary) !important;
}

.ring-highlight-modules {
    box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.25);
    border-radius: 0.75rem;
    transition: box-shadow .25s ease;
}

@media (min-width: 1200px) {
    .export-preview-dialog {
        max-width: min(94vw, 1320px);
    }
}

.preview-mod-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
    gap: 6px;
    max-height: 118px;
    overflow-y: auto;
    padding: 2px;
}

.preview-mod-chip {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 5px 9px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #334155;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    user-select: none;
    transition: all .14s ease;
    min-width: 0;
}

.preview-mod-chip:hover {
    border-color: #93c5fd;
    background: #f0f9ff;
}

.preview-mod-chip.is-selected {
    background: #eff6ff;
    border-color: #3b82f6;
    color: #1e40af;
    box-shadow: 0 1px 2px rgba(37, 99, 235, 0.08);
}

.preview-mod-chip .preview-mod-icon {
    font-size: 13px;
    flex-shrink: 0;
}

.preview-mod-chip .preview-mod-name {
    flex: 1 1 auto;
    min-width: 0;
}
</style>
