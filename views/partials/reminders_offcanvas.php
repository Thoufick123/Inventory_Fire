<?php
/**
 * Right-Side Expiry Reminders Offcanvas Drawer
 * Triggered from the top navbar "Reminders" button.
 */
$canEditReminderItem = hasPermission('reminders', 'edit') || hasPermission('purchased_stock', 'edit');
$canViewPurchasedStock = hasPermission('purchased_stock', 'view') || hasPermission('reminders', 'view');
$activeConcernId = function_exists('currentConcernId') ? (int)(currentConcernId() ?? 0) : 0;
?>
<style>
.reminders-drawer {
    --bs-offcanvas-width: min(560px, 100vw);
    background: #f8fafc;
}
.reminders-drawer-header {
    background: linear-gradient(135deg, #4b152b 0%, #7d193d 55%, #9f1239 100%);
    color: #fff;
    padding: 1rem 1.25rem;
}
.reminders-drawer-header .btn-close {
    filter: invert(1) grayscale(100%) brightness(200%);
    opacity: 0.85;
}
.reminders-drawer-header .btn-close:hover {
    opacity: 1;
}
.rem-kpi-pill {
    cursor: pointer;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    border-radius: 0.75rem;
    padding: 0.55rem 0.65rem;
    text-align: left;
    transition: all 0.16s ease;
    width: 100%;
}
.rem-kpi-pill:hover {
    border-color: #cbd5e1;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
}
.rem-kpi-pill.active {
    border-color: #9f1239;
    background: #fff1f2;
    box-shadow: 0 0 0 2px rgba(159, 18, 57, 0.14);
}
.rem-item-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left-width: 4px;
    border-radius: 0.85rem;
    padding: 0.85rem 0.95rem;
    transition: box-shadow 0.16s ease, transform 0.16s ease;
}
.rem-item-card:hover {
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.07);
}
.rem-item-card.status-expired,
.rem-item-card.status-today {
    border-left-color: #dc2626;
}
.rem-item-card.status-soon {
    border-left-color: #f59e0b;
}
.rem-item-card.status-upcoming {
    border-left-color: #16a34a;
}
.rem-meta-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.45rem;
    background: #f8fafc;
    border: 1px solid #eef2f7;
    border-radius: 0.6rem;
    padding: 0.5rem 0.65rem;
}
@media (max-width: 575.98px) {
    .reminders-drawer-header {
        padding: 0.85rem 1rem;
    }
    .rem-meta-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .rem-card-actions {
        width: 100%;
        justify-content: flex-end;
    }
}
</style>

<div class="offcanvas offcanvas-end reminders-drawer border-0 shadow-lg" tabindex="-1" id="remindersQuickOffcanvas" aria-labelledby="remindersQuickOffcanvasLabel">
    <div class="offcanvas-header reminders-drawer-header align-items-start gap-2">
        <div class="flex-grow-1 min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-white text-danger rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.72rem;">
                    <i class="bi bi-bell-fill"></i>
                    <span id="remDrawerHeaderBadge">0 Alerts</span>
                </span>
                <span class="badge bg-black bg-opacity-25 text-white rounded-pill px-2 py-1" id="remDrawerWindowBadge" style="font-size: 0.72rem;">
                    Window: 30 days
                </span>
            </div>
            <h5 class="offcanvas-title fw-bold mt-2 mb-0 text-truncate" id="remindersQuickOffcanvasLabel">
                Product Expiry Reminders
            </h5>
            <p class="mb-0 small text-white text-opacity-75">
                Live inventory lots expiring soon or already expired
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <button type="button" class="btn btn-sm btn-light text-dark d-inline-flex align-items-center gap-1" id="remDrawerRefreshBtn" title="Refresh Reminders">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh
            </button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
    </div>

    <div class="p-3 bg-white border-bottom">
        <div class="row row-cols-2 row-cols-sm-4 g-2 mb-2" id="remDrawerFilterPills">
            <div class="col">
                <button type="button" class="rem-kpi-pill active" data-rem-status="alert">
                    <div class="text-uppercase fw-bold text-muted" style="font-size: 0.65rem; letter-spacing: .04em;">Urgent</div>
                    <div class="fs-5 fw-bold text-danger lh-sm mt-1" id="remStatAlert">0</div>
                </button>
            </div>
            <div class="col">
                <button type="button" class="rem-kpi-pill" data-rem-status="expired">
                    <div class="text-uppercase fw-bold text-muted" style="font-size: 0.65rem; letter-spacing: .04em;">Expired</div>
                    <div class="fs-5 fw-bold text-dark lh-sm mt-1" id="remStatExpired">0</div>
                </button>
            </div>
            <div class="col">
                <button type="button" class="rem-kpi-pill" data-rem-status="expiring_soon">
                    <div class="text-uppercase fw-bold text-muted" style="font-size: 0.65rem; letter-spacing: .04em;">Expiring Soon</div>
                    <div class="fs-5 fw-bold text-warning-emphasis lh-sm mt-1" id="remStatSoon">0</div>
                </button>
            </div>
            <div class="col">
                <button type="button" class="rem-kpi-pill" data-rem-status="all">
                    <div class="text-uppercase fw-bold text-muted" style="font-size: 0.65rem; letter-spacing: .04em;">All Tracked</div>
                    <div class="fs-5 fw-bold text-primary lh-sm mt-1" id="remStatTotal">0</div>
                </button>
            </div>
        </div>

        <div class="position-relative">
            <input type="text" class="form-control form-control-sm pe-5" id="remDrawerSearchInput" aria-label="Search expiry reminders" placeholder="🔍 Search batch code, product, brand, invoice, supplier..." autocomplete="off">
            <button type="button" class="position-absolute top-50 end-0 translate-middle-y me-2 border-0 bg-transparent text-muted px-1 d-none" id="remDrawerSearchClear" aria-label="Clear search" title="Clear search">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <div class="offcanvas-body p-3 d-flex flex-column gap-2" id="remDrawerBody">
        <div class="text-center py-5 text-muted" id="remDrawerInitialPlaceholder">
            <div class="spinner-border spinner-border-sm text-danger me-2" role="status"></div>
            Loading expiry reminders...
        </div>
    </div>

    <div class="p-3 bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="small text-muted" id="remDrawerFooterNote">Showing urgent items within alert window</span>
        <a href="<?= url('allmodules/reminders') ?>" class="btn btn-primary ms-auto">
            <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i>
            <span>Open Full Expiry Reminders</span>
        </a>
    </div>
</div>

<script>
(function() {
    const offcanvasEl = document.getElementById('remindersQuickOffcanvas');
    if (!offcanvasEl) return;

    const summaryApiUrl = <?= json_encode(url('api/allmodules/reminders/summary')) ?>;
    const stockViewBaseUrl = <?= json_encode(url('allmodules/purchased-stock/view')) ?>;
    const stockEditBaseUrl = <?= json_encode(url('allmodules/purchased-stock/edit')) ?>;
    const canViewStock = <?= $canViewPurchasedStock ? 'true' : 'false' ?>;
    const canEditItem = <?= $canEditReminderItem ? 'true' : 'false' ?>;
    const activeConcernId = <?= (int)$activeConcernId ?>;

    const bodyEl = document.getElementById('remDrawerBody');
    const searchInput = document.getElementById('remDrawerSearchInput');
    const searchClearBtn = document.getElementById('remDrawerSearchClear');
    const refreshBtn = document.getElementById('remDrawerRefreshBtn');
    const pillsWrap = document.getElementById('remDrawerFilterPills');
    const headerBadgeEl = document.getElementById('remDrawerHeaderBadge');
    const windowBadgeEl = document.getElementById('remDrawerWindowBadge');
    const footerNoteEl = document.getElementById('remDrawerFooterNote');

    const statAlertEl = document.getElementById('remStatAlert');
    const statExpiredEl = document.getElementById('remStatExpired');
    const statSoonEl = document.getElementById('remStatSoon');
    const statTotalEl = document.getElementById('remStatTotal');

    let allItems = [];
    let currentSummary = { total_tracked: 0, expired_count: 0, expiring_soon_count: 0, alert_count: 0 };
    let activeStatus = 'alert';
    let isLoading = false;
    let hasLoadedOnce = false;

    function escHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDisplayDate(isoDate) {
        if (!isoDate) return '-';
        const parts = String(isoDate).slice(0, 10).split('-');
        if (parts.length !== 3) return String(isoDate);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const mIdx = parseInt(parts[1], 10) - 1;
        return parts[2] + ' ' + (months[mIdx] || parts[1]) + ' ' + parts[0];
    }

    function syncNavbarBadge(alertCount) {
        const navBtn = document.getElementById('navbarRemindersBtn');
        if (!navBtn) return;
        let badge = document.getElementById('navbarRemindersCountBadge');
        if (alertCount > 0) {
            navBtn.classList.remove('btn-outline-secondary');
            navBtn.classList.add('btn-outline-danger');
            if (!badge) {
                badge = document.createElement('span');
                badge.id = 'navbarRemindersCountBadge';
                badge.className = 'badge rounded-pill bg-danger text-white';
                navBtn.appendChild(badge);
            }
            badge.textContent = String(alertCount);
        } else {
            navBtn.classList.remove('btn-outline-danger');
            navBtn.classList.add('btn-outline-secondary');
            if (badge) badge.remove();
        }
    }

    function filterItems() {
        const q = (searchInput ? searchInput.value.trim().toLowerCase() : '');
        return allItems.filter(function(item) {
            const st = String(item.expiry_status || '');
            if (activeStatus === 'expired' && st !== 'EXPIRED') return false;
            if (activeStatus === 'expiring_soon' && st !== 'EXPIRING_TODAY' && st !== 'EXPIRING_SOON') return false;
            if (activeStatus === 'alert' && st === 'UPCOMING') return false;

            if (q !== '') {
                const haystack = [
                    item.batch_code,
                    item.product_name,
                    item.brand_name,
                    item.variant_code,
                    item.size_name,
                    item.color_name,
                    item.supplier_name,
                    item.invoice_number,
                    item.purchase_number,
                    item.concern_code
                ].join(' ').toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
    }

    function renderItems() {
        const filtered = filterItems();

        if (footerNoteEl) {
            const labelMap = {
                alert: 'urgent items',
                expired: 'expired items',
                expiring_soon: 'expiring soon items',
                all: 'tracked items'
            };
            footerNoteEl.textContent = 'Showing ' + filtered.length + ' ' + (labelMap[activeStatus] || 'items');
        }

        if (filtered.length === 0) {
            const emptyMsg = activeStatus === 'alert' && Number(currentSummary.total_tracked || 0) > 0
                ? 'No expired or soon-expiring items right now. Switch to "All Tracked" to browse safe batches.'
                : 'No matching expiry reminder batches found.';
            bodyEl.innerHTML =
                '<div class="text-center py-5 px-3 bg-white rounded-3 border">' +
                    '<div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px;">' +
                        '<i class="bi bi-check2-circle fs-4"></i>' +
                    '</div>' +
                    '<div class="fw-semibold text-dark mb-1">All Clear Here</div>' +
                    '<p class="small text-muted mb-0">' + escHtml(emptyMsg) + '</p>' +
                '</div>';
            return;
        }

        const html = filtered.map(function(item) {
            const st = String(item.expiry_status || 'UPCOMING');
            const cardStatusClass = st === 'EXPIRED'
                ? 'status-expired'
                : (st === 'EXPIRING_TODAY' ? 'status-today' : (st === 'EXPIRING_SOON' ? 'status-soon' : 'status-upcoming'));

            const variantBits = [item.variant_code, item.size_name, item.color_name]
                .filter(function(v) { return v && String(v).trim() !== ''; })
                .map(escHtml)
                .join(' • ');

            const availQty = Number(item.available_qty || 0);
            const genQty = Number(item.generated_qty || 0);
            const unit = escHtml(item.unit || 'PCS');
            const availLabel = Number.isInteger(availQty) ? String(availQty) : availQty.toFixed(2);
            const genLabel = Number.isInteger(genQty) ? String(genQty) : genQty.toFixed(2);

            const genId = parseInt(item.generation_id || 0, 10);
            let actionsHtml = '';
            if (genId > 0 && canViewStock) {
                actionsHtml += '<a href="' + escHtml(stockViewBaseUrl + '/' + genId) + '" class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">' +
                    '<i class="bi bi-eye"></i><span>View</span></a>';
            }
            if (genId > 0 && canEditItem) {
                actionsHtml += '<a href="' + escHtml(stockEditBaseUrl + '/' + genId) + '" class="btn btn-sm btn-outline-secondary py-1 px-2 d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">' +
                    '<i class="bi bi-pencil-square"></i><span>Edit</span></a>';
            }

            const supplierOrInvoice = [item.supplier_name, item.invoice_number]
                .filter(function(v) { return v && String(v).trim() !== ''; })
                .map(escHtml)
                .join(' · ');

            return (
                '<div class="rem-item-card ' + cardStatusClass + '">' +
                    '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                        '<div class="min-w-0">' +
                            '<div class="fw-bold text-dark text-truncate" title="' + escHtml(item.product_name || '') + '">' + escHtml(item.product_name || 'Unnamed Product') + '</div>' +
                            '<div class="d-flex flex-wrap align-items-center gap-1 mt-1">' +
                                ((item.concern_name || item.concern_code) ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;"><i class="bi bi-building me-1"></i>' + escHtml(item.concern_name ? (item.concern_code ? item.concern_name + ' (' + item.concern_code + ')' : item.concern_name) : item.concern_code) + '</span>' : '') +
                                (item.batch_code ? '<span class="badge bg-light text-dark border font-monospace" style="font-size: 0.68rem;">' + escHtml(item.batch_code) + '</span>' : '') +
                                (item.brand_name ? '<span class="small text-muted fw-medium">' + escHtml(item.brand_name) + '</span>' : '') +
                            '</div>' +
                            (variantBits ? '<div class="small text-muted mt-1" style="font-size: 0.75rem;">' + variantBits + '</div>' : '') +
                        '</div>' +
                        '<span class="badge rounded-pill flex-shrink-0 px-2.5 py-1.5 ' + escHtml(item.badge_class || 'bg-secondary text-white') + '" style="font-size: 0.72rem;">' +
                            escHtml(item.remaining_label || '-') +
                        '</span>' +
                    '</div>' +
                    '<div class="rem-meta-grid mb-2">' +
                        '<div>' +
                            '<div class="text-muted" style="font-size: 0.66rem;">EXPIRY DATE</div>' +
                            '<div class="fw-semibold text-dark" style="font-size: 0.78rem;">' + escHtml(formatDisplayDate(item.expiry_date_clean)) + '</div>' +
                        '</div>' +
                        '<div>' +
                            '<div class="text-muted" style="font-size: 0.66rem;">PURCHASED</div>' +
                            '<div class="fw-medium text-secondary" style="font-size: 0.78rem;">' + escHtml(formatDisplayDate(item.purchased_date_clean)) + '</div>' +
                        '</div>' +
                        '<div>' +
                            '<div class="text-muted" style="font-size: 0.66rem;">STOCK (AVAIL/GEN)</div>' +
                            '<div class="fw-semibold text-dark" style="font-size: 0.78rem;">' + availLabel + ' / ' + genLabel + ' ' + unit + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">' +
                        '<div class="small text-muted text-truncate" style="max-width: 65%; font-size: 0.74rem;" title="' + supplierOrInvoice + '">' +
                            (supplierOrInvoice ? '<i class="bi bi-building me-1"></i>' + supplierOrInvoice : '<span class="text-muted">Direct / In-House Batch</span>') +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 rem-card-actions">' + actionsHtml + '</div>' +
                    '</div>' +
                '</div>'
            );
        }).join('');

        bodyEl.innerHTML = html;
    }

    function setActiveStatus(status) {
        activeStatus = status;
        if (pillsWrap) {
            pillsWrap.querySelectorAll('[data-rem-status]').forEach(function(btn) {
                btn.classList.toggle('active', btn.getAttribute('data-rem-status') === status);
            });
        }
        renderItems();
    }

    function loadReminders(forceAllFallback) {
        if (isLoading) return;
        isLoading = true;
        if (refreshBtn) {
            refreshBtn.disabled = true;
            refreshBtn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Refreshing';
        }
        bodyEl.innerHTML =
            '<div class="text-center py-5 text-muted">' +
                '<div class="spinner-border spinner-border-sm text-danger me-2" role="status"></div>' +
                'Loading live expiry reminders...' +
            '</div>';

        const url = new URL(summaryApiUrl, window.location.origin);
        url.searchParams.set('status', 'all');
        if (activeConcernId > 0) {
            url.searchParams.set('concern_id', String(activeConcernId));
        }

        fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function(data) {
                if (!data || !data.success) {
                    throw new Error((data && data.message) || 'Failed to load expiry reminders.');
                }
                allItems = Array.isArray(data.items) ? data.items : [];
                currentSummary = data.summary || { total_tracked: 0, expired_count: 0, expiring_soon_count: 0, alert_count: 0 };

                const alertCount = Number(currentSummary.alert_count || 0);
                const thresholdDays = Number(data.threshold_days || data.configured_days || 30);

                if (statAlertEl) statAlertEl.textContent = String(alertCount);
                if (statExpiredEl) statExpiredEl.textContent = String(currentSummary.expired_count || 0);
                if (statSoonEl) statSoonEl.textContent = String(currentSummary.expiring_soon_count || 0);
                if (statTotalEl) statTotalEl.textContent = String(currentSummary.total_tracked || 0);
                if (headerBadgeEl) headerBadgeEl.textContent = alertCount + ' Alert' + (alertCount === 1 ? '' : 's');
                if (windowBadgeEl) windowBadgeEl.textContent = 'Window: ' + thresholdDays + 'd';

                syncNavbarBadge(alertCount);

                if (forceAllFallback && alertCount === 0 && Number(currentSummary.total_tracked || 0) > 0) {
                    setActiveStatus('all');
                } else {
                    renderItems();
                }
                hasLoadedOnce = true;
            })
            .catch(function(err) {
                bodyEl.innerHTML =
                    '<div class="alert alert-danger mb-0">' +
                        '<i class="bi bi-exclamation-triangle-fill me-2"></i>' +
                        escHtml(err && err.message ? err.message : 'Unable to fetch expiry reminders.') +
                    '</div>';
            })
            .finally(function() {
                isLoading = false;
                if (refreshBtn) {
                    refreshBtn.disabled = false;
                    refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh';
                }
            });
    }

    offcanvasEl.addEventListener('show.bs.offcanvas', function() {
        loadReminders(!hasLoadedOnce);
    });

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            loadReminders(false);
        });
    }

    if (pillsWrap) {
        pillsWrap.addEventListener('click', function(ev) {
            const btn = ev.target.closest('[data-rem-status]');
            if (!btn) return;
            setActiveStatus(btn.getAttribute('data-rem-status') || 'alert');
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            if (searchClearBtn) {
                searchClearBtn.classList.toggle('d-none', searchInput.value.trim() === '');
            }
            renderItems();
        });
    }

    if (searchClearBtn && searchInput) {
        searchClearBtn.addEventListener('click', function() {
            searchInput.value = '';
            searchClearBtn.classList.add('d-none');
            renderItems();
            searchInput.focus();
        });
    }
})();
</script>
