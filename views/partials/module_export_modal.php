<?php
$umeActiveMod = (string)($activeModule ?? '');
$umeConcern   = function_exists('currentConcern') ? currentConcern() : null;
$umeUnit      = class_exists('ProductionUnit') ? ProductionUnit::getActiveFacility() : null;
$umeOrgName   = trim((string)($umeConcern['name'] ?? ($umeUnit['name'] ?? 'GRM Inventory Management')));
$umeOrgCode   = trim((string)($umeConcern['code'] ?? ($umeUnit['code'] ?? '')));
$umeAllowed   = in_array($umeActiveMod, ['allmodules', 'production', 'purchases', 'warehouse', 'retail_pos', 'returns', 'expenses', 'assets'], true);
$umeUserId    = class_exists('Auth') ? (int)(Auth::id() ?? 0) : 0;
$umeSavedColumnPrefs = ($umeAllowed && $umeUserId > 0 && class_exists('User'))
    ? User::getExportColumnPrefs($umeUserId)
    : [];
?>
<?php if ($umeAllowed): ?>
<!-- Universal Floating Module Export & Exact PDF Preview Modal -->
<div class="modal fade" id="universalModuleExportModal" tabindex="-1" aria-labelledby="umeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: min(94vw, 1320px);">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-white py-3 px-4 border-bottom">
                <div class="d-flex align-items-center gap-2 me-auto">
                    <span class="p-2 rounded-3 bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center">
                        <i class="bi bi-file-earmark-arrow-down-fill fs-5"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2 flex-wrap" id="umeModalTitle">
                            <span id="umeModuleHeading">Module Export &amp; Preview</span>
                            <span class="badge bg-primary-subtle text-primary border" id="umeRecordCountBadge" style="font-size: 11px;">0 records</span>
                        </h5>
                        <div class="small text-muted" id="umeActiveFilterSummary">Filter-aware CSV &amp; exact PDF preview</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="closeUniversalModuleExportModal()"></button>
            </div>

            <div class="modal-body p-0 d-flex flex-column" style="background: #f8fafc;">
                <!-- Export Filter Controls -->
                <div class="p-3 bg-white border-bottom">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3" id="umeTableSelectWrap">
                            <label class="form-label small fw-bold text-dark mb-1">Dataset / Section</label>
                            <select id="umeTableSelect" class="form-select form-select-sm fw-semibold" onchange="onUmeTableSelectionChange()"></select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-dark mb-1">Filter Scope</label>
                            <select id="umeScopeSelect" class="form-select form-select-sm fw-semibold" onchange="refreshUniversalModuleExportPreview()">
                                <option value="filtered" selected>Filtered Records (All Pages)</option>
                                <option value="current_page">Current Page Only</option>
                                <option value="all">All Loaded Rows</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-dark mb-1">Refine Keyword</label>
                            <input type="text" id="umeKeywordInput" class="form-control form-control-sm" placeholder="Filter rows inside export...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-dark mb-1">Date From</label>
                            <input type="date" id="umeDateFrom" class="form-control form-control-sm" onchange="refreshUniversalModuleExportPreview()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-dark mb-1">Date To</label>
                            <input type="date" id="umeDateTo" class="form-control form-control-sm" onchange="refreshUniversalModuleExportPreview()">
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-2 pt-2 border-top">
                        <div class="d-flex align-items-center gap-1 flex-wrap" id="umeColumnsBar"></div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0 flex-wrap">
                            <span id="umeSavedColsStatus" class="badge bg-success-subtle text-success border border-success-subtle d-none" style="font-size: 11px;">
                                <i class="bi bi-bookmark-check-fill me-1"></i>Saved Preset Active
                            </span>
                            <button type="button" id="btnSaveUmeColumns" class="btn btn-primary btn-sm py-0.5 px-2 fw-semibold" style="font-size: 11px;" onclick="saveUniversalModuleExportColumns()" title="Save checked columns for next time you export this module">
                                <i class="bi bi-bookmark-check me-1"></i>Save Columns
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2" style="font-size: 11px;" onclick="resetUniversalModuleExportFilters()">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Export Filters
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2 fw-semibold" style="font-size: 11px;" onclick="refreshUniversalModuleExportPreview()">
                                <i class="bi bi-eye me-1"></i>Refresh Preview
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Live Exact PDF Preview Stage -->
                <div class="position-relative flex-grow-1" style="min-height: 58vh;">
                    <iframe id="umePreviewFrame" title="Module Export PDF Preview" style="width: 100%; height: 60vh; min-height: 480px; border: 0; display: block; background: #f8fafc;"></iframe>
                </div>
            </div>

            <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">
                    <i class="bi bi-funnel-fill text-primary me-1"></i>Active page filters and pagination matches are automatically applied.
                </span>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-success fw-semibold px-3" onclick="downloadUniversalModuleCsv()">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Export CSV
                    </button>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold px-3" onclick="printUniversalModulePreview()">
                        <i class="bi bi-printer-fill me-1"></i> Print / Save PDF
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary fw-semibold px-3" data-bs-dismiss="modal" onclick="closeUniversalModuleExportModal()">
                        <i class="bi bi-x-circle me-1"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const UME_ORG_NAME = <?= json_encode($umeOrgName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const UME_ORG_CODE = <?= json_encode($umeOrgCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const UME_USER_ID  = <?= (int)$umeUserId ?>;
    const UME_SAVE_URL = <?= json_encode(url('api/user/export-columns'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const UME_SERVER_PREFS = <?= json_encode($umeSavedColumnPrefs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || {};
    let umeModalInstance = null;
    let umeTables = [];
    let umeCurrentDataset = { title: '', headers: [], rows: [], filters: [], selectedCols: [] };
    let umeKeywordTimer = null;

    function getUmePrefKey(sectionLabel) {
        const cleanPath = String(window.location.pathname || '')
            .replace(/\/+$/, '')
            .toLowerCase();
        const cleanLabel = String(sectionLabel || 'default')
            .replace(/\s+/g, ' ')
            .trim();
        return `${cleanPath}::${cleanLabel}`.slice(0, 180);
    }

    function getSavedColumnsForKey(prefKey) {
        if (UME_SERVER_PREFS && Array.isArray(UME_SERVER_PREFS[prefKey]) && UME_SERVER_PREFS[prefKey].length > 0) {
            return UME_SERVER_PREFS[prefKey].map(v => String(v).trim());
        }
        try {
            const raw = window.localStorage ? localStorage.getItem(`ume_cols_u${UME_USER_ID}_${prefKey}`) : null;
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    return parsed.map(v => String(v).trim());
                }
            }
        } catch (e) {}
        return null;
    }

    function updateSavedColsIndicator(isActive) {
        const el = document.getElementById('umeSavedColsStatus');
        if (el) el.classList.toggle('d-none', !isActive);
    }

    function umeEsc(str) {
        return String(str ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    function shouldSkipModulePage() {
        const path = String(window.location.pathname || '').toLowerCase();
        if (path.includes('/export')) return true;
        if (/\/(create|edit|inspect|pos|mapping\/create)(\/|$)/.test(path)) return true;
        return false;
    }

    function discoverModuleTables() {
        const root = document.querySelector('.content-wrapper');
        if (!root) return [];

        const tables = Array.from(root.querySelectorAll('table')).filter(tbl => {
            if (tbl.closest('.modal')) return false;
            if (tbl.closest('.no-export')) return false;
            if (tbl.classList.contains('no-export')) return false;
            if (tbl.id === 'posCartTable') return false;
            const formParent = tbl.closest('form');
            if (formParent && String(formParent.method || '').toUpperCase() === 'POST') return false;
            const thCount = tbl.querySelectorAll('thead th').length;
            const hasRows = tbl.querySelectorAll('tbody tr').length > 0;
            return thCount >= 2 && hasRows;
        });

        return tables.map((tbl, idx) => {
            let label = '';
            const tabPane = tbl.closest('.tab-pane');
            if (tabPane && tabPane.id) {
                const tabBtn = document.querySelector(`[data-bs-target="#${CSS.escape(tabPane.id)}"], a[href="#${CSS.escape(tabPane.id)}"]`);
                if (tabBtn) label = tabBtn.textContent.replace(/\s+/g, ' ').trim();
            }
            if (!label) {
                const card = tbl.closest('.card');
                const hdrTitle = card ? card.querySelector('.card-header h4, .card-header h5, .card-header h6, .card-header .card-title, .card-header .fw-bold') : null;
                if (hdrTitle) label = hdrTitle.textContent.replace(/\s+/g, ' ').trim();
            }
            if (!label) {
                const pageTitle = document.querySelector('.content-wrapper h2, .content-wrapper h4');
                label = (pageTitle ? pageTitle.textContent.replace(/\s+/g, ' ').trim() : 'Module Data') + (tables.length > 1 ? ` #${idx + 1}` : '');
            }
            const isVisible = !!(tbl.offsetWidth || tbl.offsetHeight || tbl.getClientRects().length);
            return { id: idx, table: tbl, label, isVisible };
        });
    }

    function getModuleHeadingText() {
        const hdrEl = document.querySelector('.content-wrapper .page-header h2, .content-wrapper .page-header h4, .content-wrapper h2, .content-wrapper h4');
        return hdrEl ? hdrEl.textContent.replace(/\s+/g, ' ').trim() : 'Module Report';
    }

    function injectHeaderExportButton() {
        if (shouldSkipModulePage()) return;
        if (document.getElementById('btnOpenUniversalModuleExport')) return;
        const foundTables = discoverModuleTables();
        if (foundTables.length === 0) return;

        const root = document.querySelector('.content-wrapper');
        if (!root) return;

        let headerRow = root.querySelector('.page-header');
        if (headerRow) {
            const innerFlex = headerRow.querySelector(':scope > .d-flex.justify-content-between');
            if (innerFlex) headerRow = innerFlex;
        } else {
            headerRow = root.querySelector(':scope > .d-flex.justify-content-between, :scope > .container-fluid > .d-flex.justify-content-between, :scope > div > .d-flex.justify-content-between');
        }
        if (!headerRow) return;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.id = 'btnOpenUniversalModuleExport';
        btn.className = 'btn btn-outline-primary shadow-sm fw-semibold d-inline-flex align-items-center gap-1';
        btn.title = 'Export filtered records (CSV & PDF Preview)';
        btn.innerHTML = '<i class="bi bi-file-earmark-arrow-down"></i><span>Export</span>';
        btn.addEventListener('click', () => window.openUniversalModuleExportModal());

        const directChildren = Array.from(headerRow.children);
        let rightContainer = null;
        if (directChildren.length >= 2) {
            const last = directChildren[directChildren.length - 1];
            if (last.tagName === 'DIV' && !last.querySelector('h1, h2, h3, h4, h5')) {
                rightContainer = last;
            } else {
                const wrapper = document.createElement('div');
                wrapper.className = 'd-flex align-items-center gap-2 flex-wrap';
                headerRow.insertBefore(wrapper, last);
                wrapper.appendChild(btn);
                wrapper.appendChild(last);
                return;
            }
        }
        if (rightContainer) {
            const sampleBtn = rightContainer.querySelector('.btn');
            if (sampleBtn && sampleBtn.classList.contains('btn-sm')) {
                btn.classList.add('btn-sm');
            }
            rightContainer.insertBefore(btn, rightContainer.firstChild);
        } else {
            headerRow.appendChild(btn);
        }
    }

    function extractActivePageFilters() {
        const root = document.querySelector('.content-wrapper');
        if (!root) return [];
        const filters = [];
        const seen = new Set();

        const activeTab = root.querySelector('.nav-tabs .nav-link.active, .nav-pills .nav-link.active');
        if (activeTab) {
            const t = activeTab.textContent.replace(/\s+/g, ' ').trim();
            if (t) filters.push(`Tab: ${t}`);
        }

        root.querySelectorAll('form[method="GET"] input, form[method="GET"] select, input[id$="SearchInput"], #supplierSearch, .table-search-input').forEach(el => {
            if (el.closest('.modal') || el.type === 'hidden' || el.type === 'submit' || el.type === 'button' || el.disabled) return;
            if (el.id && el.id.startsWith('ume')) return;
            const key = el.name || el.id || el.placeholder || '';
            if (seen.has(key) || /page_size|PageSize/i.test(key)) return;
            let val = '';
            if (el.tagName === 'SELECT') {
                const opt = el.options[el.selectedIndex];
                if (el.value !== '' && opt) val = opt.textContent.trim();
            } else if (el.type === 'checkbox' || el.type === 'radio') {
                if (el.checked) val = el.value || 'Yes';
            } else {
                val = String(el.value || '').trim();
            }
            if (!val) return;
            seen.add(key);

            let label = '';
            const lbl = el.id ? root.querySelector(`label[for="${CSS.escape(el.id)}"]`) : null;
            if (lbl) label = lbl.textContent.trim();
            if (!label) {
                const prevLbl = el.parentElement?.querySelector('label');
                if (prevLbl) label = prevLbl.textContent.trim();
            }
            if (!label) {
                label = (el.name || 'Filter').replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
            }
            filters.push(`${label}: ${val}`);
        });

        return filters;
    }

    function extractCleanCellText(cell) {
        if (!cell) return '';
        const clone = cell.cloneNode(true);
        clone.querySelectorAll('button, .btn, a.btn, input, select, textarea, .dropdown-menu, .d-none, script, style').forEach(el => el.remove());
        clone.querySelectorAll('br').forEach(br => br.replaceWith(' · '));
        clone.querySelectorAll('div, p, li').forEach(blk => {
            blk.insertAdjacentText('afterend', ' · ');
        });
        return clone.textContent
            .replace(/\s*·\s*/g, ' · ')
            .replace(/(^\s*·\s*|\s*·\s*$)/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function parseRowDateIso(cells, explicitDate = '') {
        const months = { jan: 1, feb: 2, mar: 3, apr: 4, may: 5, jun: 6, jul: 7, aug: 8, sep: 9, oct: 10, nov: 11, dec: 12 };
        const candidates = explicitDate ? [explicitDate, ...cells] : cells;
        for (const raw of candidates) {
            const txt = String(raw || '');
            let m = txt.match(/\b(\d{4})[-\/](\d{2})[-\/](\d{2})\b/);
            if (m) return `${m[1]}-${m[2]}-${m[3]}`;
            m = txt.match(/\b(\d{1,2})[\s-]+(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*[\s,-]+(\d{4})\b/i);
            if (m) {
                const mo = months[m[2].slice(0, 3).toLowerCase()];
                if (mo) return `${m[3]}-${String(mo).padStart(2, '0')}-${String(parseInt(m[1], 10)).padStart(2, '0')}`;
            }
            m = txt.match(/\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+(\d{1,2}),?\s+(\d{4})\b/i);
            if (m) {
                const mo = months[m[1].slice(0, 3).toLowerCase()];
                if (mo) return `${m[3]}-${String(mo).padStart(2, '0')}-${String(parseInt(m[2], 10)).padStart(2, '0')}`;
            }
            m = txt.match(/\b(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})\b/);
            if (m) return `${m[3]}-${String(parseInt(m[2], 10)).padStart(2, '0')}-${String(parseInt(m[1], 10)).padStart(2, '0')}`;
        }
        return '';
    }

    function extractTableColumnsAndRows(tableEl, scope) {
        const ths = Array.from(tableEl.querySelectorAll('thead th'));
        const colMeta = ths.map((th, idx) => {
            const rawText = th.textContent.replace(/\s+/g, ' ').trim();
            const hasCheckbox = !!th.querySelector('input[type="checkbox"]');
            const isAction = /^(action|actions|select|manage|opt)$/i.test(rawText) || th.classList.contains('no-export');
            return {
                idx,
                title: rawText || `Col ${idx + 1}`,
                excludeDefault: hasCheckbox || isAction || rawText === ''
            };
        });
        const exportCols = colMeta.filter(c => !c.excludeDefault);

        const bodyRows = Array.from(tableEl.querySelectorAll('tbody tr')).filter(tr => {
            if (tr.classList.contains('live-no-match-row') || tr.classList.contains('no-export')) return false;
            const tds = tr.querySelectorAll('td');
            if (tds.length === 1 && tds[0].hasAttribute('colspan')) return false;

            if (scope === 'current_page') {
                if (tr.style.display === 'none' || tr.classList.contains('d-none')) return false;
            } else if (scope === 'filtered') {
                if (tr.dataset.tpFilteredOut === '1' || tr.dataset.liveSearchHidden === '1') return false;
                if (tr.classList.contains('d-none')) return false;
                if (tr.style.display === 'none' && tr.dataset.tpPageHidden !== '1') return false;
            }
            return true;
        });

        const parsedRows = bodyRows.map(tr => {
            const cells = Array.from(tr.children);
            const allCellTexts = cells.map(c => extractCleanCellText(c));
            const values = exportCols.map(c => allCellTexts[c.idx] ?? '');
            return {
                values,
                searchBlob: (values.join(' ') + ' ' + (tr.getAttribute('data-search') || '')).toLowerCase(),
                dateIso: parseRowDateIso(allCellTexts, tr.getAttribute('data-date') || '')
            };
        });

        return { cols: exportCols, rows: parsedRows };
    }

    function buildColumnCheckboxes(cols, sectionLabel = '') {
        const bar = document.getElementById('umeColumnsBar');
        if (!bar) return;
        const prefKey = getUmePrefKey(sectionLabel);
        const savedCols = getSavedColumnsForKey(prefKey);
        const savedSet = savedCols ? new Set(savedCols.map(c => c.toLowerCase())) : null;
        const hasAnySavedMatch = savedSet
            ? cols.some(c => savedSet.has(String(c.title || '').trim().toLowerCase()))
            : false;

        updateSavedColsIndicator(hasAnySavedMatch);

        bar.innerHTML = `<span class="small fw-bold text-dark me-1">Columns:</span>
            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1.5 me-1" style="font-size: 10.5px;" onclick="selectAllUmeColumns()" title="Check all columns">All</button>`
            + cols.map((c, i) => {
                const titleClean = String(c.title || '').trim();
                const isChecked = hasAnySavedMatch ? savedSet.has(titleClean.toLowerCase()) : true;
                return `
                    <label class="d-inline-flex align-items-center gap-1 mb-0 small bg-light border rounded px-2 py-1" style="cursor: pointer; font-size: 11px;">
                        <input class="form-check-input ume-col-cb m-0" type="checkbox" value="${i}" data-col-title="${umeEsc(titleClean)}" ${isChecked ? 'checked' : ''} onchange="refreshUniversalModuleExportPreview()">
                        <span>${umeEsc(titleClean)}</span>
                    </label>
                `;
            }).join('');
    }

    window.selectAllUmeColumns = function () {
        document.querySelectorAll('.ume-col-cb').forEach(cb => { cb.checked = true; });
        refreshUniversalModuleExportPreview();
    };

    window.saveUniversalModuleExportColumns = async function () {
        const tblId = parseInt(document.getElementById('umeTableSelect')?.value || 0, 10);
        const entry = umeTables.find(t => t.id === tblId) || umeTables[0];
        if (!entry) return;

        const selectedTitles = Array.from(document.querySelectorAll('.ume-col-cb:checked'))
            .map(cb => String(cb.getAttribute('data-col-title') || '').trim())
            .filter(Boolean);

        if (!selectedTitles.length) {
            const bar = document.getElementById('umeColumnsBar');
            if (bar) {
                bar.classList.add('border', 'border-warning', 'rounded', 'p-1');
                setTimeout(() => bar.classList.remove('border', 'border-warning', 'rounded', 'p-1'), 1500);
            }
            return;
        }

        const prefKey = getUmePrefKey(entry.label);
        UME_SERVER_PREFS[prefKey] = selectedTitles.slice();
        try {
            if (window.localStorage) {
                localStorage.setItem(`ume_cols_u${UME_USER_ID}_${prefKey}`, JSON.stringify(selectedTitles));
            }
        } catch (e) {}
        updateSavedColsIndicator(true);

        const btn = document.getElementById('btnSaveUmeColumns');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(UME_SAVE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    key: prefKey,
                    columns: selectedTitles,
                    _token: csrfToken
                })
            });
            if (res.ok && btn) {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-success');
                btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Columns Saved!';
            }
        } catch (e) {
        } finally {
            if (btn) {
                btn.disabled = false;
                setTimeout(() => {
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-primary');
                    btn.innerHTML = origHtml || '<i class="bi bi-bookmark-check me-1"></i>Save Columns';
                }, 1600);
            }
        }
    };

    function getUmeModal() {
        const el = document.getElementById('universalModuleExportModal');
        if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
        if (!umeModalInstance) {
            umeModalInstance = bootstrap.Modal.getOrCreateInstance(el);
        }
        return umeModalInstance;
    }

    window.openUniversalModuleExportModal = function () {
        umeTables = discoverModuleTables();
        if (umeTables.length === 0) {
            alert('No exportable table data found on this page.');
            return;
        }

        const modTitle = getModuleHeadingText();
        document.getElementById('umeModuleHeading').textContent = `${modTitle} — Export & PDF Preview`;

        const tblSel = document.getElementById('umeTableSelect');
        const tblWrap = document.getElementById('umeTableSelectWrap');
        tblSel.innerHTML = umeTables.map(t => `<option value="${t.id}">${umeEsc(t.label)}</option>`).join('');
        const firstVisible = umeTables.find(t => t.isVisible) || umeTables[0];
        tblSel.value = String(firstVisible.id);
        tblWrap.classList.toggle('d-none', umeTables.length <= 1);

        document.getElementById('umeScopeSelect').value = 'filtered';
        document.getElementById('umeKeywordInput').value = '';
        document.getElementById('umeDateFrom').value = '';
        document.getElementById('umeDateTo').value = '';

        onUmeTableSelectionChange();
        const modal = getUmeModal();
        if (modal) modal.show();
    };

    window.onUmeTableSelectionChange = function () {
        const tblId = parseInt(document.getElementById('umeTableSelect')?.value || 0, 10);
        const entry = umeTables.find(t => t.id === tblId) || umeTables[0];
        if (!entry) return;
        const scope = document.getElementById('umeScopeSelect')?.value || 'filtered';
        const extracted = extractTableColumnsAndRows(entry.table, scope);
        buildColumnCheckboxes(extracted.cols, entry.label);
        refreshUniversalModuleExportPreview();
    };

    window.closeUniversalModuleExportModal = function () {
        const modal = getUmeModal();
        if (modal) modal.hide();
    };

    window.resetUniversalModuleExportFilters = function () {
        document.getElementById('umeScopeSelect').value = 'filtered';
        document.getElementById('umeKeywordInput').value = '';
        document.getElementById('umeDateFrom').value = '';
        document.getElementById('umeDateTo').value = '';
        const tblId = parseInt(document.getElementById('umeTableSelect')?.value || 0, 10);
        const entry = umeTables.find(t => t.id === tblId) || umeTables[0];
        const prefKey = entry ? getUmePrefKey(entry.label) : '';
        const savedCols = prefKey ? getSavedColumnsForKey(prefKey) : null;
        if (savedCols && savedCols.length > 0) {
            const savedSet = new Set(savedCols.map(c => c.toLowerCase()));
            document.querySelectorAll('.ume-col-cb').forEach(cb => {
                const t = String(cb.getAttribute('data-col-title') || '').trim().toLowerCase();
                cb.checked = savedSet.has(t);
            });
        } else {
            document.querySelectorAll('.ume-col-cb').forEach(cb => { cb.checked = true; });
        }
        refreshUniversalModuleExportPreview();
    };

    window.refreshUniversalModuleExportPreview = function () {
        const tblId = parseInt(document.getElementById('umeTableSelect')?.value || 0, 10);
        const entry = umeTables.find(t => t.id === tblId) || umeTables[0];
        if (!entry) return;

        const scope = document.getElementById('umeScopeSelect')?.value || 'filtered';
        const keyword = String(document.getElementById('umeKeywordInput')?.value || '').toLowerCase().trim();
        let dateFrom = String(document.getElementById('umeDateFrom')?.value || '').trim();
        let dateTo = String(document.getElementById('umeDateTo')?.value || '').trim();
        if (dateFrom && dateTo && dateFrom > dateTo) {
            [dateFrom, dateTo] = [dateTo, dateFrom];
        }

        const extracted = extractTableColumnsAndRows(entry.table, scope);
        let selectedColIdx = Array.from(document.querySelectorAll('.ume-col-cb:checked')).map(cb => parseInt(cb.value, 10));
        if (selectedColIdx.length === 0) {
            selectedColIdx = extracted.cols.map((_, idx) => idx);
        }

        const filteredRows = extracted.rows.filter(r => {
            if (keyword && !r.searchBlob.includes(keyword)) return false;
            if ((dateFrom || dateTo) && r.dateIso) {
                if (dateFrom && r.dateIso < dateFrom) return false;
                if (dateTo && r.dateIso > dateTo) return false;
            } else if ((dateFrom || dateTo) && !r.dateIso) {
                return false;
            }
            return true;
        });

        const pageFilters = extractActivePageFilters();
        if (keyword) pageFilters.push(`Export Search: ${keyword}`);
        if (dateFrom) pageFilters.push(`From: ${dateFrom}`);
        if (dateTo) pageFilters.push(`To: ${dateTo}`);

        const headers = selectedColIdx.map(i => extracted.cols[i]?.title || '');
        const rows = filteredRows.map(r => selectedColIdx.map(i => r.values[i] ?? ''));

        umeCurrentDataset = {
            title: getModuleHeadingText(),
            section: entry.label,
            headers,
            rows,
            filters: pageFilters,
        };

        document.getElementById('umeRecordCountBadge').textContent = `${rows.length} record${rows.length === 1 ? '' : 's'}`;
        document.getElementById('umeActiveFilterSummary').textContent = pageFilters.length
            ? `Filters: ${pageFilters.join(' · ')}`
            : `Showing all ${rows.length} records in ${entry.label}`;

        const nowLabel = new Date().toLocaleString('en-IN', {
            day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
        });

        const filterBadgesHtml = pageFilters.length
            ? pageFilters.map(f => `<span class="badge badge-info">${umeEsc(f)}</span>`).join(' ')
            : '<span class="badge badge-secondary">All Records (No Active Filters)</span>';

        const theadHtml = headers.map(h => `<th>${umeEsc(h)}</th>`).join('');
        const tbodyHtml = rows.length
            ? rows.map(r => `<tr>${r.map(v => `<td>${umeEsc(v)}</td>`).join('')}</tr>`).join('')
            : `<tr><td colspan="${Math.max(1, headers.length)}" style="text-align:center; padding: 24px; color:#64748b;">No records match the active filter criteria.</td></tr>`;

        const docHtml = `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>${umeEsc(umeCurrentDataset.title)} — Export Report</title>
<style>
    * { box-sizing: border-box; }
    body { font: 11.5px/1.45 "Segoe UI", Arial, sans-serif; color: #1e293b; background: #f8fafc; margin: 0; padding: 18px; }
    .report-wrap { max-width: 1160px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
    .header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
    .title { font-size: 19px; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
    .sub { font-size: 12px; color: #475569; margin-bottom: 6px; }
    .meta-right { text-align: right; flex-shrink: 0; font-size: 11px; color: #475569; }
    .badge { display: inline-block; padding: 2px 7px; font-size: 10px; font-weight: 700; border-radius: 4px; margin: 2px 3px 2px 0; }
    .badge-info { background: #e0f2fe; color: #0369a1; }
    .badge-secondary { background: #f1f5f9; color: #475569; }
    .kpi-strip { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
    .kpi { background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #2563eb; border-radius: 6px; padding: 10px 12px; }
    .kpi-lbl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; }
    .kpi-val { font-size: 16px; font-weight: 800; color: #0f172a; margin-top: 2px; }
    table.data-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; word-break: break-word; }
    table.data-table th { background: #f1f5f9; font-weight: 700; color: #334155; text-transform: uppercase; font-size: 9.5px; }
    table.data-table tbody tr:nth-child(even) { background: #fcfcfd; }
    .footer { text-align: center; border-top: 1px solid #cbd5e1; padding-top: 12px; margin-top: 18px; font-size: 10px; color: #64748b; }
    @media print {
        body { background: #fff; padding: 0; font-size: 10px; color: #000; }
        .report-wrap { box-shadow: none; padding: 0; max-width: none; }
        table.data-table th, .kpi { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>
<main class="report-wrap">
    <header class="header">
        <div>
            <h1 class="title">${umeEsc(umeCurrentDataset.title)}</h1>
            <div class="sub">${umeEsc(UME_ORG_NAME)}${UME_ORG_CODE ? ' [' + umeEsc(UME_ORG_CODE) + ']' : ''} · Section: <strong>${umeEsc(entry.label)}</strong></div>
            <div>${filterBadgesHtml}</div>
        </div>
        <div class="meta-right">
            <div><strong>Exported Rows:</strong> ${rows.length}</div>
            <div><strong>Generated:</strong> ${umeEsc(nowLabel)}</div>
        </div>
    </header>
    <div class="kpi-strip">
        <div class="kpi"><div class="kpi-lbl">Total Records Exported</div><div class="kpi-val">${rows.length}</div></div>
        <div class="kpi" style="border-left-color:#16a34a;"><div class="kpi-lbl">Columns Included</div><div class="kpi-val">${headers.length}</div></div>
        <div class="kpi" style="border-left-color:#7c3aed;"><div class="kpi-lbl">Filter Mode</div><div class="kpi-val">${umeEsc(scope === 'filtered' ? 'Filtered (All Pages)' : (scope === 'current_page' ? 'Current Page' : 'All Loaded'))}</div></div>
    </div>
    <table class="data-table">
        <thead><tr>${theadHtml}</tr></thead>
        <tbody>${tbodyHtml}</tbody>
    </table>
    <footer class="footer">${umeEsc(UME_ORG_NAME)} · Module Report (${umeEsc(umeCurrentDataset.title)}) · Generated ${umeEsc(nowLabel)}</footer>
</main>
</body>
</html>`;

        const frame = document.getElementById('umePreviewFrame');
        if (frame) frame.srcdoc = docHtml;
    };

    window.downloadUniversalModuleCsv = function () {
        if (!umeCurrentDataset.headers.length) return;
        const csvCell = (val) => '"' + String(val ?? '').replace(/"/g, '""') + '"';
        const lines = [];
        lines.push([csvCell(umeCurrentDataset.title + ' - ' + umeCurrentDataset.section)].join(','));
        if (umeCurrentDataset.filters.length) {
            lines.push([csvCell('Applied Filters: ' + umeCurrentDataset.filters.join(' | '))].join(','));
        }
        lines.push('');
        lines.push(umeCurrentDataset.headers.map(csvCell).join(','));
        umeCurrentDataset.rows.forEach(row => {
            lines.push(row.map(csvCell).join(','));
        });

        const slug = String(umeCurrentDataset.title || 'module_export')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '') || 'module_export';
        const todayStr = new Date().toISOString().slice(0, 10);
        const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `${slug}_${todayStr}.csv`;
        document.body.appendChild(link);
        link.click();
        setTimeout(() => {
            URL.revokeObjectURL(link.href);
            link.remove();
        }, 500);
    };

    window.printUniversalModulePreview = function () {
        const frame = document.getElementById('umePreviewFrame');
        if (frame && frame.contentWindow) {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        injectHeaderExportButton();
        const kw = document.getElementById('umeKeywordInput');
        if (kw) {
            kw.addEventListener('input', () => {
                if (umeKeywordTimer) clearTimeout(umeKeywordTimer);
                umeKeywordTimer = setTimeout(() => refreshUniversalModuleExportPreview(), 180);
            });
        }
    });
})();
</script>
<?php endif; ?>
