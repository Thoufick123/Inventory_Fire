<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="mb-1 fw-bold">Production Billing</h4>
        <div class="text-muted small">Bills from QC-passed Production Inventory</div>
    </div>
    <?php if (hasPermission('production_billing', 'create')): ?>
        <?php if (!empty($activeCashShift)): ?>
            <a class="btn btn-primary" href="<?= url('production/billing/create') ?>"><i class="bi bi-plus-lg me-1"></i>Create Bill</a>
        <?php else: ?>
            <a class="btn btn-warning fw-semibold" href="<?= url('allmodules/cash-flow') ?>"><i class="bi bi-lock-fill me-1"></i>Open Cash Shift to Bill</a>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (empty($activeCashShift)): ?>
<div class="alert alert-warning border-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 shadow-sm">
    <div>
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Cash Management Shift Closed:</strong> You must open Cash Management &amp; record the opening count before creating any POS bill.
    </div>
    <a href="<?= url('allmodules/cash-flow') ?>" class="btn btn-sm btn-dark fw-semibold text-nowrap">
        <i class="bi bi-door-open me-1"></i>Open Cash Shift Now
    </a>
</div>
<?php endif; ?>

<!-- Production Billing KPI Summary Cards -->
<div class="row g-3 mb-4">
    <!-- Card 1: Total Revenue -->
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small"><?= ($activeTab ?? 'normal') === 'direct' ? 'Direct Bills Revenue' : (($activeTab ?? 'normal') === 'exchange' ? 'Exchange Billed Revenue' : (($activeTab ?? 'normal') === 'all' ? 'All Billed Revenue' : 'Standard Billed Revenue')) ?></div>
                    <div class="fw-bold text-success fs-3 mt-1"><?= formatCurrency((float)($stats['total_revenue'] ?? 0)) ?></div>
                    <div class="small text-muted mt-2 d-flex align-items-center gap-1 flex-wrap">
                        <span class="text-success fw-semibold"><?= formatCurrency((float)($stats['paid_revenue'] ?? 0)) ?></span> Paid
                        <span class="text-muted">&bull;</span>
                        <span class="text-warning-emphasis fw-semibold"><?= formatCurrency((float)($stats['pending_revenue'] ?? 0)) ?></span> Pending
                    </div>
                </div>
                <div class="bg-success-subtle text-success revenue-kpi-icon">
                    <i class="bi bi-currency-rupee fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Total Bills -->
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small"><?= ($activeTab ?? 'normal') === 'direct' ? 'Direct Invoices' : (($activeTab ?? 'normal') === 'exchange' ? 'Exchange Invoices' : (($activeTab ?? 'normal') === 'all' ? 'Total Invoices' : 'Standard Invoices')) ?></div>
                    <div class="fw-bold text-primary fs-3 mt-1"><?= number_format($stats['total_bills'] ?? 0) ?></div>
                    <div class="small text-muted mt-2 d-flex align-items-center gap-1 flex-wrap">
                        <span class="badge bg-success-subtle text-success"><?= $stats['paid_count'] ?? 0 ?> Settled</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis"><?= $stats['pending_count'] ?? 0 ?> Unsettled</span>
                    </div>
                </div>
                <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                    <i class="bi bi-receipt-cutoff fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 3: Bill-based Customers -->
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Billed Customers</div>
                    <div class="fw-bold text-info-emphasis fs-3 mt-1"><?= number_format($stats['unique_customers'] ?? 0) ?></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-people-fill text-info me-1"></i><span class="fw-semibold text-info-emphasis">Unique Clients</span> billed across QC inventory
                    </div>
                </div>
                <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon">
                    <i class="bi bi-people-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 4: Realization Ratio -->
    <div class="col-sm-6 col-xl-3">
        <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Realization Ratio</div>
                    <div class="fw-bold text-warning-emphasis fs-3 mt-1"><?= !empty($stats['total_revenue']) ? round(($stats['paid_revenue'] / $stats['total_revenue']) * 100, 1) . '%' : '0%' ?></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-check2-circle text-warning me-1"></i>Payment collection conversion rate
                    </div>
                </div>
                <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                    <i class="bi bi-check2-circle fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs for Bills Filtering (All, Customer, B2B Company, Direct) -->
<ul class="nav nav-pills mb-3 gap-2" id="billingTypeTabs">
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? 'normal') === 'normal' ? 'active bg-primary' : 'bg-white border text-dark' ?> fw-semibold py-2 px-3 d-flex align-items-center gap-2" href="<?= url('production/billing?tab=normal') ?>">
            <i class="bi bi-receipt"></i>
            <span>Standard Bills</span>
            <span class="badge <?= ($activeTab ?? 'normal') === 'normal' ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' ?> rounded-pill">
                <?= (int)($tabCounts['normal_count'] ?? 0) ?>
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'customer' ? 'active bg-info text-white' : 'bg-white border text-dark' ?> fw-semibold py-2 px-3 d-flex align-items-center gap-2" href="<?= url('production/billing?tab=customer') ?>">
            <i class="bi bi-person"></i>
            <span>Customer Bills</span>
            <span class="badge <?= ($activeTab ?? '') === 'customer' ? 'bg-white text-info' : 'bg-info-subtle text-info' ?> rounded-pill">
                <?= (int)($tabCounts['customer_count'] ?? 0) ?>
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'company' ? 'active bg-primary text-white' : 'bg-white border text-dark' ?> fw-semibold py-2 px-3 d-flex align-items-center gap-2" href="<?= url('production/billing?tab=company') ?>">
            <i class="bi bi-building"></i>
            <span>Company Bills</span>
            <span class="badge <?= ($activeTab ?? '') === 'company' ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' ?> rounded-pill">
                <?= (int)($tabCounts['company_count'] ?? 0) ?>
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'exchange' ? 'active bg-danger text-white' : 'bg-white border text-dark' ?> fw-semibold py-2 px-3 d-flex align-items-center gap-2" href="<?= url('production/billing?tab=exchange') ?>">
            <i class="bi bi-arrow-left-right"></i>
            <span>Exchange Bills</span>
            <span class="badge <?= ($activeTab ?? '') === 'exchange' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' ?> rounded-pill">
                <?= (int)($tabCounts['exchange_count'] ?? 0) ?>
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'direct' ? 'active bg-warning text-dark' : 'bg-white border text-dark' ?> fw-semibold py-2 px-3 d-flex align-items-center gap-2" href="<?= url('production/billing?tab=direct') ?>">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>Direct Bills (Separated)</span>
            <span class="badge <?= ($activeTab ?? '') === 'direct' ? 'bg-dark text-white' : 'bg-warning-subtle text-warning-emphasis' ?> rounded-pill">
                <?= (int)($tabCounts['direct_count'] ?? 0) ?>
            </span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($activeTab ?? '') === 'all' ? 'active bg-secondary text-white' : 'bg-white border text-dark' ?> fw-semibold py-2 px-3 d-flex align-items-center gap-2" href="<?= url('production/billing?tab=all') ?>">
            <i class="bi bi-layers-half"></i>
            <span>All Bills</span>
            <span class="badge <?= ($activeTab ?? '') === 'all' ? 'bg-white text-secondary' : 'bg-secondary-subtle text-secondary' ?> rounded-pill">
                <?= (int)($tabCounts['total_count'] ?? 0) ?>
            </span>
        </a>
    </li>
</ul>

<?php if (($activeTab ?? '') === 'direct'): ?>
    <div class="alert alert-warning border border-warning-subtle py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 rounded-3">
        <div class="d-flex align-items-center gap-2 small">
            <i class="bi bi-info-circle-fill text-warning fs-5"></i>
            <span><strong>Direct Bills Tab Active:</strong> Showing only bills marked as Direct Bills. These are handled separately and excluded from normal billing counts and standard exports.</span>
        </div>
        <a href="<?= url('export/direct-bills-csv') ?>" class="btn btn-sm btn-outline-dark fw-semibold" target="_blank">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Direct Bills CSV
        </a>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Production Invoices &amp; Bills</h6>
        <div class="d-flex align-items-center gap-2">
            <input type="text" id="billingSearchInput" class="form-control form-control-sm" placeholder="🔍 Search bill #, buyer, amount..." style="width: 250px;" oninput="filterBillingLive(this.value)">
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="billingTable">
            <thead class="table-light">
                <tr>
                    <th>Bill No.</th>
                    <th>Date</th>
                    <th>Bill To</th>
                    <th class="text-center">Lines</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th>Concern</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="billingTableBody">
                <?php if (empty($bills)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">No Production Bills have been created.</td></tr>
                <?php else: ?>
                    <?php foreach ($bills as $bill): ?>
                        <tr class="billing-row">
                            <td class="fw-semibold">
                                <div><?= htmlspecialchars($bill['bill_number']) ?></div>
                                <?php if (!empty($bill['is_direct_bill'])): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-monospace" style="font-size: 10px;">
                                        <i class="bi bi-box-arrow-up-right me-1"></i>Direct Bill
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($bill['is_exchange_bill'])): ?>
                                    <a href="<?= !empty($bill['source_return_id']) ? url('production/returns/view/' . (int)$bill['source_return_id']) : '#' ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace text-decoration-none" style="font-size: 10px;">
                                        <i class="bi bi-arrow-left-right me-1"></i>Exchange<?= !empty($bill['source_return_number']) ? ' · ' . htmlspecialchars($bill['source_return_number']) : '' ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars(date('d M Y', strtotime($bill['bill_date']))) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                                    <span class="badge <?= ($bill['buyer_type'] ?? 'COMPANY') === 'COMPANY' ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'text-bg-light' ?>">
                                        <i class="bi <?= ($bill['buyer_type'] ?? 'COMPANY') === 'COMPANY' ? 'bi-building' : 'bi-person' ?> me-1"></i><?= htmlspecialchars($bill['buyer_type'] ?? 'COMPANY') ?>
                                    </span>
                                    <?php if (($bill['buyer_type'] ?? 'COMPANY') === 'COMPANY' && (int)($bill['linked_batch_count'] ?? 0) === 0): ?>
                                        <a href="<?= url('production/outward?bill_id=' . (int)$bill['id']) ?>" class="badge bg-success text-white text-decoration-none shadow-sm" title="Directly move scanned products to outward and fill vehicle details">
                                            <i class="bi bi-truck me-1"></i>Move to Outward
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-semibold"><?= htmlspecialchars(($bill['buyer_type'] ?? 'COMPANY') === 'CUSTOMER' ? ($bill['customer_name'] ?? '') : ($bill['company_name'] ?? '')) ?></div>
                                <small class="text-muted"><?= htmlspecialchars(($bill['buyer_type'] ?? 'COMPANY') === 'CUSTOMER' ? ($bill['customer_phone'] ?? '') : ($bill['company_phone'] ?? '')) ?></small>
                            </td>
                            <td class="text-center"><?= (int)$bill['line_count'] ?></td>
                            <td class="text-end fw-semibold"><?= formatCurrency((float)((float)$bill['total_amount'])) ?></td>
                            <td>
                                <?php
                                $st = strtoupper((string)($bill['payment_status'] ?? 'PAID'));
                                $stBadge = $st === 'PAID'
                                    ? 'bg-success-subtle text-success'
                                    : ($st === 'COD' ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-warning-subtle text-warning-emphasis');
                                ?>
                                <span class="badge <?= $stBadge ?>">
                                    <?= htmlspecialchars($st) ?>
                                </span>
                                <?php if ($st === 'COD'): ?>
                                    <div class="small text-muted mt-1" style="font-size: 11px;">
                                        Paid: <span class="text-success fw-semibold"><?= formatCurrency((float)($bill['paid_amount'] ?? 0)) ?></span>
                                        &middot;
                                        Rem: <span class="text-danger fw-semibold"><?= formatCurrency((float)($bill['remaining_amount'] ?? 0)) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ((int)($bill['linked_batch_count'] ?? 0) > 0): ?>
                                    <?php if ((int)($bill['received_batch_count'] ?? 0) === (int)$bill['linked_batch_count']): ?>
                                        <span class="badge bg-success-subtle text-success">Received</span>
                                    <?php elseif ((int)($bill['dispatched_batch_count'] ?? 0) > 0): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis">Dispatched</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Outward Pending</span>
                                    <?php endif; ?>
                                <?php elseif (($bill['buyer_type'] ?? 'COMPANY') === 'COMPANY'): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Outward Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?= renderConcernBadge($bill) ?></td>
                            <td class="text-end text-nowrap">
                                <div class="action-btns-group justify-content-end">
                                    <?php if (($bill['buyer_type'] ?? 'COMPANY') === 'COMPANY' && (int)($bill['linked_batch_count'] ?? 0) === 0): ?>
                                        <a class="btn btn-outline-success btn-action-icon" title="Move to Outward &amp; Dispatch" href="<?= url('production/outward?bill_id=' . (int)$bill['id']) ?>"><i class="bi bi-truck"></i></a>
                                    <?php elseif ((int)($bill['linked_batch_count'] ?? 0) > 0): ?>
                                        <a class="btn btn-outline-info btn-action-icon" title="View in Outward &amp; Dispatch" href="<?= url('production/outward') ?>"><i class="bi bi-truck"></i></a>
                                    <?php endif; ?>
                                    <?php if (hasPermission('production_billing', 'view')): ?>
                                        <button type="button" class="btn btn-outline-success btn-action-icon btn-open-pos-receipt" title="Customer POS Bill Format" data-bill-id="<?= (int)$bill['id'] ?>"><i class="bi bi-receipt"></i></button>
                                        <a class="btn btn-outline-info btn-action-icon" title="View" href="<?= url('production/billing/view/' . (int)$bill['id']) ?>"><i class="bi bi-eye"></i></a>
                                    <?php endif; ?>
                                    <?php if (hasPermission('production_billing', 'edit') && (int)($bill['linked_batch_count'] ?? 0) === 0 && empty($bill['is_exchange_bill'])): ?>
                                        <a class="btn btn-outline-primary btn-action-icon" title="Edit" href="<?= url('production/billing/edit/' . (int)$bill['id']) ?>"><i class="bi bi-pencil"></i></a>
                                    <?php endif; ?>
                                    <?php if (hasPermission('production_billing', 'print')): ?>
                                        <a class="btn btn-outline-success btn-action-icon" title="Print" target="_blank" href="<?= url('production/billing/print/' . (int)$bill['id']) ?>"><i class="bi bi-printer"></i></a>
                                    <?php endif; ?>
                                    <?php if (hasPermission('production_billing', 'delete') && (int)($bill['linked_batch_count'] ?? 0) === 0 && empty($bill['is_exchange_bill'])): ?>
                                        <form class="d-inline" method="POST" action="<?= url('production/billing/delete/' . (int)$bill['id']) ?>" onsubmit="return confirm('Delete this bill? Its billed QR pieces will become available again.')">
                                            <?= CSRF::input() ?>
                                            <button class="btn btn-outline-danger btn-action-icon" title="Delete"><i class="bi bi-trash"></i></button>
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

<?php
$paginationPrefix = 'billing';
$paginationItemName = 'bills';
$paginationTotal = count($bills ?? []);
$paginationDefaultSize = 10;
include BASE_PATH . '/views/partials/pagination_bar.php';
?>

<script>
let billingPagination = null;
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.initClientPagination === 'function') {
        billingPagination = window.initClientPagination({
            container: '#billingTableBody',
            itemSelector: '.billing-row',
            footer: '#billingPaginationFooter',
            infoEl: '#billingPageInfo',
            paginationList: '#billingPaginationList',
            pageSizeSelect: '#billingPageSizeSelect',
            pageSize: 10,
            itemName: 'bills'
        });
    }
});

function filterBillingLive(query) {
    const q = (query || '').toLowerCase().trim();
    const matchFn = (r) => {
        const text = (r.textContent || '').toLowerCase();
        return !q || text.includes(q);
    };
    if (billingPagination) {
        billingPagination.filter(matchFn);
    } else {
        document.querySelectorAll('#billingTableBody .billing-row').forEach(r => {
            r.style.display = matchFn(r) ? '' : 'none';
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('posReceiptListModal');
    const bodyEl = document.getElementById('posReceiptListModalBody');
    const a4LinkEl = document.getElementById('posReceiptListA4Link');
    const printBtnEl = document.getElementById('btnPrintListPosThermal');
    let activeReceiptBillNo = '';

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-open-pos-receipt');
        if (!btn || !modalEl || !bodyEl) return;
        const billId = btn.getAttribute('data-bill-id');
        if (!billId) return;

        bodyEl.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading receipt...</div>';
        if (a4LinkEl) a4LinkEl.href = '<?= url('production/billing/print/') ?>' + encodeURIComponent(billId);

        if (typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        fetch('<?= url('production/billing/view/') ?>' + encodeURIComponent(billId) + '?receipt_only=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (!data || !data.success || !data.html) {
                bodyEl.innerHTML = '<div class="alert alert-danger mb-0">Unable to load POS receipt.</div>';
                return;
            }
            activeReceiptBillNo = data.bill_number || ('BILL-' + billId);
            if (a4LinkEl && data.print_url) a4LinkEl.href = data.print_url;
            bodyEl.innerHTML = data.html;
        })
        .catch(() => {
            bodyEl.innerHTML = '<div class="alert alert-danger mb-0">Network error while loading POS receipt.</div>';
        });
    });

    if (printBtnEl) {
        printBtnEl.addEventListener('click', function () {
            const contentEl = bodyEl ? bodyEl.querySelector('#posThermalReceiptContent') : null;
            if (!contentEl) return;
            const win = window.open('', '_blank', 'width=380,height=650');
            if (!win) return;
            win.document.write(
                '<!DOCTYPE html><html><head><meta charset="utf-8"><title>POS Receipt - ' + activeReceiptBillNo + '</title>' +
                '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">' +
                '<style>@page { size: 80mm auto; margin: 1.5mm 2mm; } body { width: 100%; margin: 0; padding: 2px 4px; font-family: ui-monospace, monospace; font-size: ' + (contentEl.style.fontSize || '12.5px') + '; font-weight: ' + (contentEl.style.fontWeight || '500') + '; color: #000; }</style>' +
                '</head><body>' + contentEl.innerHTML +
                '<script>window.onload = function(){ setTimeout(function(){ window.print(); }, 250); };<\/script></body></html>'
            );
            win.document.close();
        });
    }
});
</script>

<!-- Customer POS Receipt Modal (Billing List) -->
<div class="modal fade" id="posReceiptListModal" tabindex="-1" aria-labelledby="posReceiptListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 490px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0 pt-3 px-4 d-flex align-items-center justify-content-between">
                <span class="badge bg-success px-3 py-2 rounded-pill fw-semibold" id="posReceiptListModalLabel">
                    <i class="bi bi-check-circle me-1"></i>SALE COMPLETED
                </span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-2" id="posReceiptListModalBody"></div>
            <div class="modal-footer border-0 pt-2 pb-3 px-4 d-flex justify-content-center align-items-center gap-2 flex-nowrap">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3 text-nowrap" data-bs-dismiss="modal">Close</button>
                <a href="#" target="_blank" class="btn btn-outline-primary rounded-pill px-3 text-nowrap" id="posReceiptListA4Link">
                    <i class="bi bi-file-earmark-text me-1"></i>A4 Format
                </a>
                <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold text-nowrap" id="btnPrintListPosThermal">
                    <i class="bi bi-printer me-1"></i>POS Format
                </button>
            </div>
        </div>
    </div>
</div>
