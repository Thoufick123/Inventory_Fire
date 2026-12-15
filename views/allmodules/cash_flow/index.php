<?php
declare(strict_types=1);
$denomSpecs = $denomSpecs ?? CashFlowService::getDenominationSpecs();
$allDenomSpecs = CashFlowService::getDenominationSpecs(true);
$formatDenomBadges = static function (array $map) use ($allDenomSpecs): string {
    $parts = [];
    foreach ($allDenomSpecs as $spec) {
        $cnt = (int)($map[$spec['key']] ?? 0);
        if ($cnt > 0) {
            $parts[] = e($spec['label']) . '×' . $cnt;
        }
    }
    return implode(', ', $parts);
};
?>

<style>
.open-denomination-grid .input-group-sm > .input-group-text,
.open-denomination-grid .input-group-sm > .form-control {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    line-height: 1.5;
    border-width: 2px;
    border-radius: 8px;
}
.denomination-editor .save-denomination-option {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    line-height: 1.5;
    border-width: 2px;
    border-radius: 8px;
}
</style>

<div class="container-fluid py-3 cash-flow-page">
<div class="mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <h2 class="mb-0 fw-bold">Cash Management</h2>
            <span class="badge bg-light text-primary border px-2 py-1"><i class="bi bi-building me-1"></i><?= e($concernName) ?></span>
            <?php if (!empty($activeShift)): ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                    <i class="bi bi-circle-fill me-1 small"></i>Shift Active: <?= e($activeShift['shift_code']) ?>
                </span>
            <?php else: ?>
                <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                    <i class="bi bi-pause-circle me-1"></i>Till Closed (No Active Shift)
                </span>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCashDynamicExport">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Dynamic Export (Excel / PDF)
            </button>
            <?php if (!empty($activeShift)): ?>
                <?php if (hasPermission('cash_flow', 'delete')): ?>
                    <button type="button" class="btn btn-outline-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCloseShift">
                        <i class="bi bi-lock me-1"></i>Close Shift / End Day
                    </button>
                <?php endif; ?>
                <?php if (hasPermission('cash_flow', 'create')): ?>
                    <button type="button" class="btn btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCashTopUp">
                        <i class="bi bi-plus-circle me-1"></i>Cash Top-Up
                    </button>
                    <button type="button" class="btn btn-info text-white fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBankDrop">
                        <i class="bi bi-bank me-1"></i>Bank Deposit
                    </button>
                <?php endif; ?>
            <?php elseif (hasPermission('cash_flow', 'create')): ?>
                <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalOpenShift">
                    <i class="bi bi-play-circle me-1"></i>Start Shift / Open Till
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 4 Top Metrics Cards -->
<div class="row g-3 mb-4">
    <!-- Card 1: Live Drawer Cash -->
    <div class="col-xl-3 col-md-6">
        <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Live Drawer Cash</div>
                    <div class="fw-bold text-primary fs-3 mt-1"><?= formatCurrency((float)((float)($activeShift ? $activeShift['expected_drawer'] : 0))) ?></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <?php if (!empty($activeShift)): ?>
                            <span class="text-success"><i class="bi bi-circle-fill me-1" style="font-size: 8px;"></i>Till Open</span> (Shift: <?= e($activeShift['shift_code']) ?>)
                        <?php else: ?>
                            <span class="text-muted"><i class="bi bi-lock me-1"></i>Drawer Till Closed</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="bg-primary-subtle text-primary revenue-kpi-icon">
                    <i class="bi bi-cash-stack fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Today's Cash Inflow -->
    <div class="col-xl-3 col-md-6">
        <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Today's Cash Inflow</div>
                    <div class="fw-bold text-success fs-3 mt-1">+<?= formatCurrency((float)($todayCashInflow)) ?></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-arrow-up-right me-1 text-success"></i>Sales: <?= formatCurrency((float)($todayCashSales)) ?>
                    </div>
                </div>
                <div class="bg-success-subtle text-success revenue-kpi-icon">
                    <i class="bi bi-arrow-down-left-circle fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 3: Net Cash Position -->
    <div class="col-xl-3 col-md-6">
        <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Net Cash Position</div>
                    <div class="fw-bold <?= $netCashPosition >= 0 ? 'text-info-emphasis' : 'text-danger' ?> fs-3 mt-1">
                        <?= $netCashPosition >= 0 ? '+' : '' ?><?= formatCurrency((float)($netCashPosition)) ?>
                    </div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-bank text-info me-1"></i>Bank Deposits: <?= formatCurrency((float)($todayBankDeposits)) ?>
                    </div>
                </div>
                <div class="bg-info-subtle text-info-emphasis revenue-kpi-icon">
                    <i class="bi bi-graph-up-arrow fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 4: Digital Channels -->
    <div class="col-xl-3 col-md-6">
        <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div class="me-2" style="min-width: 0;">
                    <div class="text-uppercase fw-semibold text-muted small">Digital Channels</div>
                    <div class="fw-bold text-warning-emphasis fs-3 mt-1"><?= formatCurrency((float)((float)($digitalStats['total'] ?? 0))) ?></div>
                    <div class="small text-muted mt-2 text-truncate">
                        <i class="bi bi-credit-card-2-front text-warning me-1"></i>UPI: <?= formatCurrency((float)((float)($digitalStats['upi'] ?? 0))) ?> · Card: <?= formatCurrency((float)((float)($digitalStats['card'] ?? 0))) ?>
                    </div>
                </div>
                <div class="bg-warning-subtle text-warning-emphasis revenue-kpi-icon">
                    <i class="bi bi-credit-card-2-front fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Active Shift Banner & Balance Equation Card -->
<?php if (!empty($activeShift)): ?>
<div class="card border border-success-subtle shadow-sm mb-4 bg-light-subtle">
    <div class="card-body p-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="p-2 bg-success text-white rounded">
                    <i class="bi bi-calculator fs-5"></i>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold">Active Shift: <span class="font-monospace text-primary"><?= e($activeShift['shift_code']) ?></span></h5>
                    <div class="small text-muted">
                        Cashier: <strong><?= e($activeShift['cashier_name'] ?? 'System') ?></strong> · 
                        Opened at: <strong><?= e(formatDateTime($activeShift['opened_at'])) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formula Balance Row (Inventory KPI Card Style) -->
        <div class="row g-3">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card revenue-kpi-card border-0 border-start border-secondary border-4 p-3 shadow-sm h-100">
                    <div class="text-uppercase fw-semibold text-muted small">Opening Float</div>
                    <div class="fw-bold text-dark fs-4 mt-1"><?= formatCurrency((float)((float)$activeShift['opening_float'])) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card revenue-kpi-card border-0 border-start border-success border-4 p-3 shadow-sm h-100">
                    <div class="text-uppercase fw-semibold text-muted small">Cash Sales</div>
                    <div class="fw-bold text-success fs-4 mt-1">+<?= formatCurrency((float)((float)$activeShift['total_sales'])) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card revenue-kpi-card border-0 border-start border-danger border-4 p-3 shadow-sm h-100">
                    <div class="text-uppercase fw-semibold text-muted small">Cash Refunds</div>
                    <div class="fw-bold text-danger fs-4 mt-1">-<?= formatCurrency((float)((float)$activeShift['total_refunds'])) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card revenue-kpi-card border-0 border-start border-warning border-4 p-3 shadow-sm h-100">
                    <div class="text-uppercase fw-semibold text-muted small">Expenses</div>
                    <div class="fw-bold text-warning-emphasis fs-4 mt-1">-<?= formatCurrency((float)((float)$activeShift['total_expenses'])) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card revenue-kpi-card border-0 border-start border-info border-4 p-3 shadow-sm h-100">
                    <div class="text-uppercase fw-semibold text-muted small">Bank Drops</div>
                    <div class="fw-bold text-info fs-4 mt-1">-<?= formatCurrency((float)((float)$activeShift['total_bank_drops'])) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card revenue-kpi-card border-0 border-start border-primary border-4 p-3 shadow-sm h-100">
                    <div class="text-uppercase fw-semibold text-muted small">Expected Drawer Till</div>
                    <div class="fw-bold text-primary fs-4 mt-1"><?= formatCurrency((float)((float)$activeShift['expected_drawer'])) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tabs Navigation -->
<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white py-2">
        <ul class="nav nav-tabs card-header-tabs" id="cashFlowTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold active" id="tabShiftsBtn" data-bs-toggle="tab" data-bs-target="#tabShifts" type="button" role="tab">
                    <i class="bi bi-clock-history me-1"></i>Open/Close Shift Logs <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($shiftLogs) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="tabLedgerBtn" data-bs-toggle="tab" data-bs-target="#tabLedger" type="button" role="tab">
                    <i class="bi bi-journal-text me-1"></i>Cash Flow Ledger <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($transactions) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="tabExpensesBtn" data-bs-toggle="tab" data-bs-target="#tabExpenses" type="button" role="tab">
                    <i class="bi bi-wallet2 me-1"></i>Petty Cash Expenses <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($expenses) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="tabBankDropsBtn" data-bs-toggle="tab" data-bs-target="#tabBankDrops" type="button" role="tab">
                    <i class="bi bi-bank me-1"></i>Bank Deposits <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($bankDeposits) ?></span>
                </button>
            </li>
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="tab-content" id="cashFlowTabContent">

            <!-- TAB 1 (Default): Open/Close Shift Logs -->
            <div class="tab-pane fade show active" id="tabShifts" role="tabpanel">
                <div class="p-3 border-bottom bg-light-subtle d-flex justify-content-end align-items-center flex-wrap gap-2">
                    <input type="text" id="shiftsSearchInput" class="form-control form-control-sm" placeholder="🔍 Search shifts..." style="width: 240px;" oninput="document.querySelectorAll('#tabShifts tbody tr').forEach(tr => { tr.style.display = tr.textContent.toLowerCase().includes(this.value.toLowerCase().trim()) ? '' : 'none'; });">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px; white-space: nowrap;">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-secondary">
                                <th>Shift Code</th>
                                <th>Status</th>
                                <th>Cashier</th>
                                <th>Opened At</th>
                                <th>Closed At</th>
                                <th class="text-end">Opening Float</th>
                                <th class="text-end">Expected Till</th>
                                <th class="text-end">Actual Counted</th>
                                <th class="text-end">Variance</th>
                                <th>Denominations (Open / Close)</th>
                                <th>Closing Notes</th>
                                <th>Concern</th>
                            </tr>
                        </thead>
                        <tbody id="shiftsTableBody">
                            <?php if (empty($shiftLogs)): ?>
                                <tr><td colspan="12" class="text-center text-muted py-5">No shift history found. Open a shift to record your starting drawer count.</td></tr>
                            <?php else: foreach ($shiftLogs as $sh):
                                $var = (float)$sh['variance'];
                                $openDenomStr = !empty($sh['opening_denominations'])
                                    ? $formatDenomBadges(CashFlowService::normalizeDenominationMap($sh['opening_denominations']))
                                    : '';
                                $closeDenomStr = !empty($sh['denominations'])
                                    ? $formatDenomBadges(CashFlowService::normalizeDenominationMap($sh['denominations']))
                                    : '';
                            ?>
                                <tr>
                                    <td class="font-monospace fw-bold text-primary"><?= e($sh['shift_code']) ?></td>
                                    <td>
                                        <?php if ($sh['status'] === 'OPEN'): ?>
                                            <span class="badge bg-success"><i class="bi bi-circle-fill me-1" style="font-size: 8px;"></i>OPEN</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="bi bi-lock me-1"></i>CLOSED</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold small"><?= e($sh['cashier_name'] ?? '—') ?></td>
                                    <td class="small text-nowrap"><?= e(formatDateTime($sh['opened_at'])) ?></td>
                                    <td class="small text-nowrap"><?= !empty($sh['closed_at']) ? e(formatDateTime($sh['closed_at'])) : '—' ?></td>
                                    <td class="text-end fw-semibold"><?= formatCurrency((float)((float)$sh['opening_float'])) ?></td>
                                    <td class="text-end fw-semibold text-primary"><?= formatCurrency((float)((float)$sh['expected_cash'])) ?></td>
                                    <td class="text-end fw-bold"><?= formatCurrency((float)((float)$sh['actual_cash'])) ?></td>
                                    <td class="text-end">
                                        <?php if ($sh['status'] === 'OPEN'): ?>
                                            <span class="text-muted small">In Progress</span>
                                        <?php elseif ($var == 0): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>₹0.00 Exact</span>
                                        <?php elseif ($var > 0): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border"><i class="bi bi-arrow-up me-1"></i>+<?= formatCurrency((float)($var)) ?> Surplus</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border"><i class="bi bi-arrow-down me-1"></i>-<?= formatCurrency((float)(abs($var))) ?> Short</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small" style="min-width: 170px;">
                                        <?php if ($openDenomStr !== ''): ?>
                                            <div class="text-muted"><strong class="text-primary">Open:</strong> <?= $openDenomStr ?></div>
                                        <?php endif; ?>
                                        <?php if ($closeDenomStr !== ''): ?>
                                            <div class="text-muted"><strong class="text-danger">Close:</strong> <?= $closeDenomStr ?></div>
                                        <?php endif; ?>
                                        <?php if ($openDenomStr === '' && $closeDenomStr === ''): ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= e($sh['closing_notes'] ?: '—') ?></td>
                                    <td><?= renderConcernBadge($sh) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div id="cashShiftsPaginationFooter" class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 border-top">
                    <div class="d-flex align-items-center gap-2 small text-muted">
                        <span id="cashShiftsPageInfo"></span>
                        <select id="cashShiftsPageSizeSelect" class="form-select form-select-sm" style="width: auto;">
                            <option value="10" selected>10 per page</option>
                            <option value="25">25 per page</option>
                            <option value="50">50 per page</option>
                        </select>
                    </div>
                    <nav aria-label="Shift logs pagination">
                        <ul class="pagination pagination-sm mb-0" id="cashShiftsPaginationList"></ul>
                    </nav>
                </div>
            </div>

            <!-- TAB 2: Cash Flow Ledger -->
            <div class="tab-pane fade" id="tabLedger" role="tabpanel">
                <div class="p-3 border-bottom bg-light-subtle d-flex justify-content-end align-items-center flex-wrap gap-2">
                    <input type="text" id="ledgerSearchInput" class="form-control form-control-sm" placeholder="🔍 Search records..." style="width: 240px;" oninput="filterLedgerTable(this.value)">
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" id="ledgerTable" style="font-size: 12.5px;">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-secondary">
                                <th>TX #</th>
                                <th>Date &amp; Time</th>
                                <th>Type / Category</th>
                                <th>Flow</th>
                                <th>Mode</th>
                                <th class="text-end">Amount</th>
                                <th>Shift #</th>
                                <th>Description / Ref</th>
                                <th>Concern</th>
                                <th>Handled By</th>
                            </tr>
                        </thead>
                        <tbody id="ledgerTableBody">
                            <?php if (empty($transactions)): ?>
                                <tr><td colspan="10" class="text-center text-muted py-5">No cash transactions logged yet.</td></tr>
                            <?php else: foreach ($transactions as $tx): 
                                $isInflow = ($tx['flow'] === 'INFLOW');
                            ?>
                                <tr class="ledger-row" data-search="<?= strtolower(e($tx['tx_number'] . ' ' . $tx['transaction_type'] . ' ' . ($tx['source_or_recipient'] ?? '') . ' ' . ($tx['reason'] ?? '') . ' ' . ($tx['shift_code'] ?? '') . ' ' . ($tx['concern_name'] ?? '') . ' ' . ($tx['concern_code'] ?? ''))) ?>">
                                    <td class="py-2 font-monospace fw-bold text-primary text-nowrap"><?= e($tx['tx_number']) ?></td>
                                    <td class="py-2 small text-nowrap"><?= e(formatDateTime($tx['created_at'])) ?></td>
                                    <td class="py-2 text-nowrap">
                                        <?php if ($tx['transaction_type'] === 'FLOAT_OPEN'): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Float Opening</span>
                                        <?php elseif ($tx['transaction_type'] === 'FLOAT_TOPUP'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Float Top-Up</span>
                                        <?php elseif ($tx['transaction_type'] === 'BANK_DROP'): ?>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">Bank Cash Drop</span>
                                        <?php elseif ($tx['transaction_type'] === 'PETTY_EXPENSE'): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Petty Expense</span>
                                        <?php elseif ($tx['transaction_type'] === 'SALE_INFLOW'): ?>
                                            <span class="badge bg-success text-white">Cash Sale</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?= e($tx['transaction_type']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $isInflow ? 'bg-success text-white' : 'bg-danger text-white' ?>">
                                            <i class="bi <?= $isInflow ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?> me-1"></i><?= e($tx['flow']) ?>
                                        </span>
                                    </td>
                                    <td class="py-2 text-nowrap"><span class="badge bg-light text-dark border"><?= e($tx['payment_mode']) ?></span></td>
                                    <td class="py-2 text-end fw-bold text-nowrap <?= $isInflow ? 'text-success' : 'text-danger' ?>">
                                        <?= $isInflow ? '+' : '-' ?><?= formatCurrency((float)((float)$tx['amount'])) ?>
                                    </td>
                                    <td class="py-2 font-monospace small text-nowrap"><?= e($tx['shift_code'] ?? '—') ?></td>
                                    <td class="py-2">
                                        <div class="fw-semibold small text-dark text-truncate" style="max-width: 210px;" title="<?= e($tx['source_or_recipient'] ?: '—') ?>"><?= e($tx['source_or_recipient'] ?: '—') ?></div>
                                        <div class="small text-muted text-truncate" style="max-width: 210px;" title="<?= e($tx['reason'] ?: '—') ?>"><?= e($tx['reason'] ?: '—') ?></div>
                                    </td>
                                    <td class="py-2 text-nowrap"><?= renderConcernBadge($tx) ?></td>
                                    <td class="py-2 small text-muted text-nowrap"><?= e($tx['user_name'] ?? 'System') ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                $paginationPrefix = 'cashLedger';
                $paginationItemName = 'transactions';
                $paginationTotal = count($transactions ?? []);
                $paginationDefaultSize = 10;
                include BASE_PATH . '/views/partials/pagination_bar.php';
                ?>
            </div>

            <!-- TAB 3: Petty Expenses -->
            <div class="tab-pane fade" id="tabExpenses" role="tabpanel">
                <div class="p-3 border-bottom bg-light-subtle d-flex justify-content-end align-items-center flex-wrap gap-2">
                    <input type="text" id="expensesSearchInput" class="form-control form-control-sm" placeholder="🔍 Search expenses..." style="width: 240px;" oninput="document.querySelectorAll('#tabExpenses tbody tr').forEach(tr => { tr.style.display = tr.textContent.toLowerCase().includes(this.value.toLowerCase().trim()) ? '' : 'none'; });">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px; white-space: nowrap;">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-secondary">
                                <th>TX #</th>
                                <th>Date &amp; Time</th>
                                <th>Recipient / Category</th>
                                <th>Voucher / Ref</th>
                                <th>Description / Reason</th>
                                <th class="text-end">Amount</th>
                                <th>Concern</th>
                                <th>Handled By</th>
                            </tr>
                        </thead>
                        <tbody id="shiftsTableBody">
                            <?php if (empty($expenses)): ?>
                                <tr><td colspan="8" class="text-center text-muted py-5">No petty cash expenses recorded yet.</td></tr>
                            <?php else: foreach ($expenses as $ex): ?>
                                <tr>
                                    <td class="font-monospace text-primary fw-bold"><?= e($ex['tx_number']) ?></td>
                                    <td class="small text-nowrap"><?= e(formatDateTime($ex['created_at'])) ?></td>
                                    <td><strong class="text-dark"><?= e($ex['source_or_recipient'] ?: 'Expense') ?></strong></td>
                                    <td class="font-monospace small"><?= e($ex['reference_number'] ?: '—') ?></td>
                                    <td class="small text-muted"><?= e($ex['reason'] ?: '—') ?></td>
                                    <td class="text-end fw-bold text-danger">-<?= formatCurrency((float)((float)$ex['amount'])) ?></td>
                                    <td><?= renderConcernBadge($ex) ?></td>
                                    <td class="small text-muted"><?= e($ex['user_name'] ?? 'System') ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div id="cashShiftsPaginationFooter" class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 border-top">
                    <div class="d-flex align-items-center gap-2 small text-muted">
                        <span id="cashShiftsPageInfo"></span>
                        <select id="cashShiftsPageSizeSelect" class="form-select form-select-sm" style="width: auto;">
                            <option value="10" selected>10 per page</option>
                            <option value="25">25 per page</option>
                            <option value="50">50 per page</option>
                        </select>
                    </div>
                    <nav aria-label="Shift logs pagination">
                        <ul class="pagination pagination-sm mb-0" id="cashShiftsPaginationList"></ul>
                    </nav>
                </div>
            </div>

            <!-- TAB 4: Bank Deposits -->
            <div class="tab-pane fade" id="tabBankDrops" role="tabpanel">
                <div class="p-3 border-bottom bg-light-subtle d-flex justify-content-end align-items-center flex-wrap gap-2">
                    <input type="text" id="bankDropsSearchInput" class="form-control form-control-sm" placeholder="🔍 Search deposits..." style="width: 240px;" oninput="document.querySelectorAll('#tabBankDrops tbody tr').forEach(tr => { tr.style.display = tr.textContent.toLowerCase().includes(this.value.toLowerCase().trim()) ? '' : 'none'; });">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px; white-space: nowrap;">
                        <thead class="table-light">
                            <tr class="small text-uppercase text-secondary">
                                <th>Deposit #</th>
                                <th>Deposit Date</th>
                                <th>Bank Name</th>
                                <th>Slip / CDM #</th>
                                <th>Remarks</th>
                                <th class="text-end">Deposit Amount</th>
                                <th>Concern</th>
                                <th>Logged By</th>
                            </tr>
                        </thead>
                        <tbody id="shiftsTableBody">
                            <?php if (empty($bankDeposits)): ?>
                                <tr><td colspan="8" class="text-center text-muted py-5">No bank deposits logged yet.</td></tr>
                            <?php else: foreach ($bankDeposits as $bd): ?>
                                <tr>
                                    <td class="font-monospace text-info fw-bold"><?= e($bd['deposit_number']) ?></td>
                                    <td class="small text-nowrap"><i class="bi bi-calendar3 me-1 text-muted"></i><?= e(formatDate($bd['deposit_date'])) ?></td>
                                    <td><strong class="text-dark"><i class="bi bi-bank me-1 text-primary"></i><?= e($bd['bank_name']) ?></strong></td>
                                    <td class="font-monospace small"><?= e($bd['slip_number'] ?: '—') ?></td>
                                    <td class="small text-muted"><?= e($bd['remarks'] ?: '—') ?></td>
                                    <td class="text-end fw-bold text-primary"><?= formatCurrency((float)((float)$bd['amount'])) ?></td>
                                    <td><?= renderConcernBadge($bd) ?></td>
                                    <td class="small text-muted"><?= e($bd['user_name'] ?? 'System') ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div id="cashShiftsPaginationFooter" class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 border-top">
                    <div class="d-flex align-items-center gap-2 small text-muted">
                        <span id="cashShiftsPageInfo"></span>
                        <select id="cashShiftsPageSizeSelect" class="form-select form-select-sm" style="width: auto;">
                            <option value="10" selected>10 per page</option>
                            <option value="25">25 per page</option>
                            <option value="50">50 per page</option>
                        </select>
                    </div>
                    <nav aria-label="Shift logs pagination">
                        <ul class="pagination pagination-sm mb-0" id="cashShiftsPaginationList"></ul>
                    </nav>
                </div>
            </div>

        </div>
    </div>
</div>

</div>

<!-- ================= MODALS MATCHING SCREENSHOTS ================= -->

<!-- MODAL 1: Cash Injection / Float Top-Up (media_1795340136095_d54264ce.jpg) -->
<div class="modal fade" id="modalCashTopUp" tabindex="-1" aria-labelledby="modalCashTopUpLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-success d-flex align-items-center" id="modalCashTopUpLabel">
                    <i class="bi bi-plus-circle me-2"></i>Cash Injection / Float Top-Up
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('production/cash-flow/top-up') ?>">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">Top-Up Amount (₹) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0 fw-bold">₹</span>
                            <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control border-start-0 fw-bold fs-4 decimal-only-input" name="top_up_amount" required placeholder="0.00" autofocus>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">Source / Provided By</label>
                        <input type="text" class="form-control" name="source" placeholder="Store Owner" value="Store Owner">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small text-muted">Reason / Description</label>
                        <input type="text" class="form-control" name="reason" placeholder="e.g. Added change float for busy weekend">
                    </div>
                </div>
                <div class="modal-footer border-top d-flex justify-content-end gap-2 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Add Cash to Drawer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: Bank Cash Drop / Safe Transfer (media_1795340139850_7c29e53a.jpg) -->
<div class="modal fade" id="modalBankDrop" tabindex="-1" aria-labelledby="modalBankDropLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-info d-flex align-items-center" id="modalBankDropLabel">
                    <i class="bi bi-bank me-2"></i>Bank Cash Drop / Safe Transfer
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('production/cash-flow/bank-drop') ?>">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">Deposit Amount (₹) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0 fw-bold">₹</span>
                            <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control border-start-0 fw-bold fs-4 decimal-only-input" name="deposit_amount" required placeholder="0.00" autofocus>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Bank Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="bank_name" value="Primary Bank" required placeholder="e.g. HDFC / SBI / ICICI">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Deposit Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="deposit_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">Account / CDM Slip # (Optional)</label>
                        <input type="text" class="form-control font-monospace" name="slip_number" placeholder="e.g. CDM-895123">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small text-muted">Remarks</label>
                        <input type="text" class="form-control" name="remarks" placeholder="e.g. Day cash deposit dropped at CDM machine">
                    </div>
                </div>
                <div class="modal-footer border-top d-flex justify-content-end gap-2 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white fw-semibold"><i class="bi bi-check2-circle me-1"></i>Record Bank Drop</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 3: End Shift & Reconcile Drawer Till (media_1795340144232_64427dce.jpg) -->
<div class="modal fade" id="modalCloseShift" tabindex="-1" aria-labelledby="modalCloseShiftLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-danger d-flex align-items-center mb-0" id="modalCloseShiftLabel">
                        <i class="bi bi-lock-fill me-2"></i>End Shift &amp; Reconcile Drawer Till
                    </h5>
                    <div class="small text-muted">Shift: <strong class="font-monospace text-primary"><?= e($activeShift['shift_code'] ?? 'NONE') ?></strong></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('production/cash-flow/close-shift') ?>" id="closeShiftReconciliationForm">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <?php $concernSelectColClass = 'col-12 mb-3'; $concernSelectId = 'adminConcernCloseShift'; $concernSelectAlwaysShowForSuperAdmin = true; $concernSelectSelected = (int)($activeShift['concern_id'] ?? 0); include BASE_PATH . '/views/partials/admin_concern_select.php'; ?>
                    <!-- Expected Cash Banner -->
                    <div class="p-3 bg-light rounded-3 border mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <div class="text-uppercase small fw-bold text-muted" style="font-size: 11px;">Expected Cash in Drawer Till</div>
                            <div class="fs-4 fw-bold text-primary" id="reconcileExpectedDisplay"><?= formatCurrency((float)((float)($activeShift['expected_drawer'] ?? 0))) ?></div>
                        </div>
                        <div class="text-muted small text-end">
                            Sales: <span class="text-success">+<?= formatCurrency((float)((float)($activeShift['total_sales'] ?? 0))) ?></span> · 
                            Exp: <span class="text-danger">-<?= formatCurrency((float)((float)($activeShift['total_expenses'] ?? 0))) ?></span><br>
                            Refunds: <span class="text-danger">-<?= formatCurrency((float)((float)($activeShift['total_refunds'] ?? 0))) ?></span> · 
                            Drops: <span class="text-info">-<?= formatCurrency((float)((float)($activeShift['total_bank_drops'] ?? 0))) ?></span>
                        </div>
                    </div>

                    <!-- Denomination Grid -->
                    <div class="mb-4 denomination-section">
                        <?php
                        $closeDenomSpecs = $denomSpecs;
                        $activeOpeningDenoms = CashFlowService::normalizeDenominationMap($activeShift['opening_denominations'] ?? null);
                        $activeDenomKeys = array_column($denomSpecs, 'key');
                        $shiftOpenedAt = strtotime((string)($activeShift['opened_at'] ?? ''));
                        foreach ($allDenomSpecs as $spec) {
                            $deletedDuringShift = !empty($spec['deactivated_at'])
                                && $shiftOpenedAt !== false
                                && strtotime((string)$spec['deactivated_at']) >= $shiftOpenedAt;
                            if (!empty($spec['is_custom']) && empty($spec['is_active'])
                                && !in_array($spec['key'], $activeDenomKeys, true)
                                && ((int)($activeOpeningDenoms[$spec['key']] ?? 0) > 0 || $deletedDuringShift)) {
                                $closeDenomSpecs[] = $spec;
                            }
                        }
                        ?>
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <span class="fw-bold small text-muted"><i class="bi bi-cash me-1"></i>Physical Cash Denomination Count</span>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (hasPermission('cash_flow', 'create')): ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm toggle-denomination-editor">
                                        <i class="bi bi-plus-circle me-1"></i>Add denomination
                                    </button>
                                <?php endif; ?>
                                <span class="btn btn-primary btn-sm fw-semibold pe-none" id="denomCountedBadge">Counted Total: ₹0</span>
                            </div>
                        </div>
                        <?php if (hasPermission('cash_flow', 'create') || hasPermission('cash_flow', 'edit')): ?>
                            <div class="row g-2 align-items-end mb-2 denomination-editor d-none">
                                <div class="col-md-5 col-12">
                                    <label class="form-label small mb-1">Option label</label>
                                    <input type="text" class="form-control form-control-sm new-denomination-label" maxlength="80" placeholder="e.g. ₹2000 Note">
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label small mb-1">Value (₹)</label>
                                    <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control form-control-sm new-denomination-amount decimal-only-input" placeholder="2000">
                                </div>
                                <div class="col-md-4 col-6">
                                    <button type="button" class="btn btn-primary btn-sm save-denomination-option w-100">
                                        <i class="bi bi-check2 me-1"></i>Save option
                                    </button>
                                </div>
                                <div class="col-12"><div class="small text-muted denomination-editor-message" aria-live="polite"></div></div>
                            </div>
                        <?php endif; ?>
                        <div class="row g-2 text-center denomination-grid close-denomination-grid">
                            <?php foreach ($closeDenomSpecs as $spec): ?>
                            <div class="col-md-3 col-6 <?= !empty($spec['is_custom']) ? 'denomination-option' : '' ?>" <?= !empty($spec['is_custom']) ? 'data-denomination-id="' . (int)$spec['custom_id'] . '"' : '' ?>>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light fw-bold justify-content-center denomination-option-label" style="width: 74px;"><?= e($spec['label']) ?></span>
                                    <input type="text" inputmode="numeric" pattern="^\d+$" class="form-control text-center denom-input numeric-only-input" data-multiplier="<?= formatCleanNumber((float)$spec['mult'], 2, '.', '') ?>" name="<?= e($spec['post']) ?>" value="0">
                                </div>
                                <?php if (!empty($spec['is_custom']) && !empty($spec['is_active'])): ?>
                                    <?php if ((hasPermission('cash_flow', 'edit') && empty($activeShift)) || hasPermission('cash_flow', 'delete')): ?>
                                        <div class="d-flex justify-content-end gap-1 mt-1">
                                            <?php if (hasPermission('cash_flow', 'edit') && empty($activeShift)): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 edit-denomination-option" data-id="<?= (int)$spec['custom_id'] ?>" data-label="<?= e($spec['label']) ?>" data-amount="<?= formatCleanNumber((float)$spec['mult'], 2, '.', '') ?>" title="Edit denomination" aria-label="Edit denomination"><i class="bi bi-pencil me-1"></i>Edit</button>
                                            <?php endif; ?>
                                            <?php if (hasPermission('cash_flow', 'delete')): ?>
                                                <button type="button" class="btn btn-outline-danger btn-sm py-0 delete-denomination-option" data-id="<?= (int)$spec['custom_id'] ?>" data-label="<?= e($spec['label']) ?>" title="Delete denomination" aria-label="Delete denomination"><i class="bi bi-trash me-1"></i>Delete</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="small denomination-management-message mt-1" aria-live="polite"></div>
                    </div>

                    <!-- Counted Total & Discrepancy Display -->
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Actual Total Physical Cash Counted (₹) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white fw-bold">₹</span>
                                <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control fw-bold fs-5 decimal-only-input" name="actual_cash" id="actualCashInput" value="<?= formatCleanNumber((float)($activeShift['expected_drawer'] ?? 0), 2, '.', '') ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Cash Discrepancy / Variance</label>
                            <div id="varianceBadgeContainer">
                                <div class="form-control fw-bold fs-6 d-flex align-items-center justify-content-center bg-success-subtle text-success border border-success-subtle" id="varianceBadge" style="min-height: 44px;">
                                    <i class="bi bi-check-circle me-1"></i>₹0.00 (Exact Match)
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold small text-muted">End of Shift Closing Notes</label>
                        <textarea class="form-control" name="closing_notes" rows="2" placeholder="e.g. Register handed over to evening cashier"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top d-flex justify-content-end gap-2 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-semibold" onclick="return confirm('Are you sure you want to reconcile and close this till shift?')">
                        <i class="bi bi-lock-fill me-1"></i>Confirm &amp; Close Shift
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 4: Start Shift / Open Till -->
<?php
$hasLastClosed = !empty($lastClosedShift);
$carriedFloat = $hasLastClosed ? (float)($lastClosedShift['carried_float'] ?? 0) : 0.0;
$carriedDenoms = $hasLastClosed ? ($lastClosedShift['denominations_map'] ?? []) : [];
$cashierUser = Session::user() ?? [];
$currentCashierDisplay = trim((string)($cashierUser['full_name'] ?? ''));
if ($currentCashierDisplay === '') {
    $currentCashierDisplay = trim((string)($cashierUser['username'] ?? '')) ?: 'Cashier';
}
$defaultOpenNotes = $hasLastClosed
    ? ('Opening float carried from shift ' . ($lastClosedShift['shift_code'] ?? ''))
    : '';
$lastClosedAtText = ($hasLastClosed && !empty($lastClosedShift['closed_at']))
    ? date('d M Y, h:i A', strtotime((string)$lastClosedShift['closed_at']))
    : 'N/A';
$lastCashierDisplay = $hasLastClosed
    ? (string)(($lastClosedShift['closed_by_name'] ?? '') ?: ($lastClosedShift['cashier_name'] ?? 'Staff'))
    : '';
$openDenomTotal = 0.0;
$openDenomSpecs = $denomSpecs;
if ($hasLastClosed) {
    $activeKeys = array_column($denomSpecs, 'key');
    foreach ($allDenomSpecs as $spec) {
        if (!empty($spec['is_custom']) && empty($spec['is_active'])
            && !in_array($spec['key'], $activeKeys, true)
            && (int)($carriedDenoms[$spec['key']] ?? 0) > 0) {
            $openDenomSpecs[] = $spec;
        }
    }
}
foreach ($openDenomSpecs as $spec) {
    $openDenomTotal += ((float)($carriedDenoms[$spec['key']] ?? 0) * $spec['mult']);
}
?>
<div class="modal fade" id="modalOpenShift" tabindex="-1" aria-labelledby="modalOpenShiftLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-primary d-flex align-items-center mb-0" id="modalOpenShiftLabel">
                        <i class="bi bi-door-open me-2"></i>Open Cashier Shift Register
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('production/cash-flow/open-shift') ?>">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <?php $concernSelectColClass = 'mb-3'; $concernSelectId = 'adminConcernCashOpen'; include BASE_PATH . '/views/partials/admin_concern_select.php'; unset($concernSelectId); ?>

                    <?php if ($hasLastClosed): ?>
                    <div class="p-3 rounded-3 border border-primary-subtle bg-primary-subtle bg-opacity-25 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <div class="text-uppercase fw-bold text-muted" style="font-size: 11px;">Expected Opening Float (From Last Closed Shift)</div>
                            <div class="d-flex align-items-center gap-2 flex-wrap my-1">
                                <span class="fs-3 fw-bold text-primary"><?= formatCurrency($carriedFloat) ?></span>
                                <span class="badge bg-primary font-monospace"><?= e($lastClosedShift['shift_code'] ?? '') ?></span>
                            </div>
                            <div class="small text-muted">
                                Closed: <?= e($lastClosedAtText) ?> &bull; Last Cashier: <?= e($lastCashierDisplay) ?>
                            </div>
                        </div>
                        <span class="badge bg-white text-dark border px-3 py-2 rounded-pill">
                            <i class="bi bi-lock-fill me-1 text-muted"></i>System Reference (Not Editable)
                        </span>
                    </div>
                    <?php endif; ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted"><i class="bi bi-person-badge me-1"></i>Cashier Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light fw-semibold" value="<?= e($currentCashierDisplay) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-muted"><i class="bi bi-card-text me-1"></i>Opening Notes / Shift Remarks</label>
                            <input type="text" class="form-control" name="opening_notes" value="<?= e($defaultOpenNotes) ?>" placeholder="e.g. Morning shift opened by supervisor">
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted mb-1"><i class="bi bi-cash-stack me-1 text-success"></i>Total Starting Cash Float (₹) <span class="text-danger">*</span></label>
                                <div class="text-muted small mb-2"><?= $hasLastClosed ? 'Unmodified closing balance from previous shift.' : 'Enter initial loose change float placed in drawer.' ?></div>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-white fw-bold">₹</span>
                                    <?php $carriedFloatRounded = round((float)$carriedFloat, 2); ?>
                                    <input type="number" step="0.01" min="0"
                                           class="form-control fw-bold fs-4 text-primary bg-light"
                                           id="openShiftFloatInput"
                                           name="opening_float"
                                           value="<?= abs($carriedFloatRounded - round($carriedFloatRounded)) < 0.0001 ? formatCleanNumber($carriedFloatRounded, 0, '.', '') : formatCleanNumber($carriedFloatRounded, 2, '.', '') ?>"
                                           readonly>
                                    <?php if ($hasLastClosed): ?>
                                    <span class="input-group-text bg-light text-muted small"><i class="bi bi-lock-fill me-1"></i>Unmodified</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fw-semibold small text-muted mb-1">Float Match Status &amp; Variance</div>
                                <div class="text-muted small mb-2">Denomination count vs starting float</div>
                                <div id="openFloatVarianceBadge" class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6 w-100 d-flex align-items-center justify-content-between">
                                    <span><i class="bi bi-check-circle me-1"></i>₹0.00 (Exact Match)</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Matched</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border denomination-section">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <span class="fw-bold small text-muted"><i class="bi bi-calculator me-1 text-success"></i>Physical Cash Denomination Count (Opening Count)</span>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (hasPermission('cash_flow', 'create')): ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm toggle-denomination-editor">
                                        <i class="bi bi-plus-circle me-1"></i>Add denomination
                                    </button>
                                <?php endif; ?>
                                <?php $openDenomTotalRounded = round((float)$openDenomTotal, 2); ?>
                                <span class="btn btn-primary btn-sm pe-none" id="openDenomTotalBadge">Denom Total: <?= abs($openDenomTotalRounded - round($openDenomTotalRounded)) < 0.0001 ? ('₹' . formatCleanNumber($openDenomTotalRounded, 0)) : formatCurrency($openDenomTotalRounded) ?></span>
                            </div>
                        </div>
                        <?php if (hasPermission('cash_flow', 'create') || hasPermission('cash_flow', 'edit')): ?>
                            <div class="row g-2 align-items-end mb-2 denomination-editor d-none">
                                <div class="col-md-5 col-12">
                                    <label class="form-label small mb-1">Option label</label>
                                    <input type="text" class="form-control form-control-sm new-denomination-label" maxlength="80" placeholder="e.g. ₹2000 Note">
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label small mb-1">Value (₹)</label>
                                    <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control form-control-sm new-denomination-amount decimal-only-input" placeholder="2000">
                                </div>
                                <div class="col-md-4 col-6">
                                    <button type="button" class="btn btn-primary btn-sm save-denomination-option w-100">
                                        <i class="bi bi-check2 me-1"></i>Save option
                                    </button>
                                </div>
                                <div class="col-12"><div class="small text-muted denomination-editor-message" aria-live="polite"></div></div>
                            </div>
                        <?php endif; ?>
                        <div class="row g-2 denomination-grid open-denomination-grid">
                            <?php foreach ($openDenomSpecs as $spec): ?>
                            <div class="col-md-3 col-6 <?= !empty($spec['is_custom']) ? 'denomination-option' : '' ?>" <?= !empty($spec['is_custom']) ? 'data-denomination-id="' . (int)$spec['custom_id'] . '"' : '' ?>>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light fw-bold justify-content-center denomination-option-label" style="width: 74px;"><?= e($spec['label']) ?></span>
                                    <input type="text"
                                           inputmode="numeric"
                                           pattern="^\d+$"
                                           class="form-control text-center fw-semibold open-denom-input numeric-only-input"
                                           name="<?= e($spec['post']) ?>"
                                           data-multiplier="<?= formatCleanNumber((float)$spec['mult'], 2, '.', '') ?>"
                                           value="0">
                                </div>
                                <?php if (!empty($spec['is_custom']) && !empty($spec['is_active']) && empty($activeShift)): ?>
                                    <?php if (hasPermission('cash_flow', 'edit') || hasPermission('cash_flow', 'delete')): ?>
                                        <div class="d-flex justify-content-end gap-1 mt-1">
                                            <?php if (hasPermission('cash_flow', 'edit')): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 edit-denomination-option" data-id="<?= (int)$spec['custom_id'] ?>" data-label="<?= e($spec['label']) ?>" data-amount="<?= formatCleanNumber((float)$spec['mult'], 2, '.', '') ?>" title="Edit denomination" aria-label="Edit denomination"><i class="bi bi-pencil me-1"></i>Edit</button>
                                            <?php endif; ?>
                                            <?php if (hasPermission('cash_flow', 'delete')): ?>
                                                <button type="button" class="btn btn-outline-danger btn-sm py-0 delete-denomination-option" data-id="<?= (int)$spec['custom_id'] ?>" data-label="<?= e($spec['label']) ?>" title="Delete denomination" aria-label="Delete denomination"><i class="bi bi-trash me-1"></i>Delete</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="small denomination-management-message mt-1" aria-live="polite"></div>
                    </div>
                </div>
                <div class="modal-footer border-top d-flex justify-content-end gap-2 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-check-circle me-1"></i>Start Shift Register</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 5: Record Petty Expense -->
<div class="modal fade" id="modalRecordExpense" tabindex="-1" aria-labelledby="modalRecordExpenseLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-warning-emphasis d-flex align-items-center" id="modalRecordExpenseLabel">
                    <i class="bi bi-dash-circle me-2"></i>Record Petty Cash Expense
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('production/cash-flow/expense') ?>">
                <?= CSRF::field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">Expense Amount (₹) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white border-end-0 fw-bold">₹</span>
                            <input type="text" inputmode="decimal" pattern="^\d+(\.\d{1,2})?$" class="form-control border-start-0 fw-bold fs-4 decimal-only-input" name="amount" required placeholder="0.00" autofocus>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Expense Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="category" required>
                                <option value="Tea & Refreshments">Tea &amp; Refreshments</option>
                                <option value="Office Supplies">Office Supplies</option>
                                <option value="Delivery & Transport">Delivery &amp; Transport</option>
                                <option value="Cleaning & Sanitation">Cleaning &amp; Sanitation</option>
                                <option value="Minor Repairs">Minor Repairs</option>
                                <option value="Miscellaneous">Miscellaneous</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Paid To / Recipient</label>
                            <input type="text" class="form-control" name="paid_to" placeholder="e.g. Tea Vendor">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">Voucher / Bill # (Optional)</label>
                        <input type="text" class="form-control font-monospace" name="voucher" placeholder="e.g. VCH-0045">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small text-muted">Reason / Notes</label>
                        <input type="text" class="form-control" name="reason" placeholder="e.g. Evening staff refreshments">
                    </div>
                </div>
                <div class="modal-footer border-top d-flex justify-content-end gap-2 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning fw-semibold"><i class="bi bi-dash-circle me-1"></i>Deduct from Cash Drawer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 6: Dynamic Cash Management Export (Excel & PDF with Tally Report) -->
<div class="modal fade" id="modalCashDynamicExport" tabindex="-1" aria-labelledby="modalCashDynamicExportLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="modalCashDynamicExportLabel">
                        <i class="bi bi-file-earmark-bar-graph text-primary me-2"></i>Dynamic Cash Management Export
                    </h5>
                    <small class="text-muted">Export Petty Cash Opening, Purchase Counts, Separate Expenses, Direct Payments &amp; Closing Tally in Excel or PDF</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="cashDynamicExportForm" method="GET" action="<?= url('allmodules/cash-flow/export') ?>" target="_blank">
                <input type="hidden" name="sections_submitted" value="1">
                <input type="hidden" name="format" id="cashExportFormatInput" value="pdf">
                <div class="modal-body p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <span class="small fw-semibold text-muted text-uppercase">Quick Period Presets:</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary" onclick="setCashExportPreset('today')">Today</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="setCashExportPreset('yesterday')">Yesterday</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="setCashExportPreset('week')">This Week</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="setCashExportPreset('month')">This Month</button>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Start Date</label>
                            <input type="date" class="form-control form-control-sm" name="start_date" id="cashExportStartDate" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted">End Date</label>
                            <input type="date" class="form-control form-control-sm" name="end_date" id="cashExportEndDate" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Shift Filter</label>
                            <select class="form-select form-select-sm" name="shift_id" id="cashExportShiftSelect">
                                <option value="">All Shifts in Period</option>
                                <?php foreach (($shiftLogs ?? []) as $shOpt): ?>
                                    <option value="<?= (int)$shOpt['id'] ?>"
                                            data-open-date="<?= !empty($shOpt['opened_at']) ? e(date('Y-m-d', strtotime($shOpt['opened_at']))) : '' ?>"
                                            data-close-date="<?= !empty($shOpt['closed_at']) ? e(date('Y-m-d', strtotime($shOpt['closed_at']))) : date('Y-m-d') ?>">
                                        <?= e($shOpt['shift_code']) ?> (<?= e($shOpt['status']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted">Concern Scope</label>
                            <?php if (!empty($exportConcerns) && count($exportConcerns) > 1 && (function_exists('isAdmin') && isAdmin())): ?>
                                <select class="form-select form-select-sm" name="concern_id" id="cashExportConcernSelect">
                                    <option value="">All Concerns</option>
                                    <?php foreach ($exportConcerns as $ec): ?>
                                        <option value="<?= (int)$ec['id'] ?>" <?= ((int)($currentCid ?? 0) === (int)$ec['id']) ? 'selected' : '' ?>>
                                            <?= e(($ec['code'] ?? '') . ' — ' . ($ec['name'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" class="form-control form-control-sm bg-light" value="<?= e($concernName ?? 'Current Concern') ?>" readonly>
                                <?php if (!empty($currentCid)): ?>
                                    <input type="hidden" name="concern_id" value="<?= (int)$currentCid ?>">
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="border rounded p-3 bg-light-subtle">
                        <div class="fw-semibold small text-dark mb-2">
                            <i class="bi bi-ui-checks-grid me-1 text-primary"></i>Dynamic Report Sections to Include:
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_petty_open" value="1" id="expSecPetty" checked>
                                    <label class="form-check-label small fw-semibold" for="expSecPetty">1. Petty Cash Opening &amp; Shift Registers</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_purchase_counts" value="1" id="expSecCounts" checked>
                                    <label class="form-check-label small fw-semibold" for="expSecCounts">2. Each &amp; Every Purchase &amp; Transaction Count</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_expenses" value="1" id="expSecExpenses" checked>
                                    <label class="form-check-label small fw-semibold" for="expSecExpenses">3. Separate Expense Details (Petty &amp; Operating)</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_direct_payments" value="1" id="expSecDirect" checked>
                                    <label class="form-check-label small fw-semibold" for="expSecDirect">4. Direct Payments &amp; Direct Bills</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_ledger_bank" value="1" id="expSecLedger" checked>
                                    <label class="form-check-label small fw-semibold" for="expSecLedger">5. Bank Deposits &amp; Cash Flow Ledger</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="include_tally" value="1" id="expSecTally" checked>
                                    <label class="form-check-label small fw-semibold text-primary" for="expSecTally">6. Final Tally &amp; Reconciliation Report (At End)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top d-flex justify-content-between align-items-center flex-wrap gap-2 bg-light">
                    <a href="<?= url('allmodules/cash-flow/export-csv') ?>" class="btn btn-link btn-sm text-muted text-decoration-none">
                        <i class="bi bi-filetype-csv me-1"></i>Raw Ledger CSV
                    </a>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" onclick="openCashExportPreview()">
                            <i class="bi bi-eye me-1"></i>Preview Report
                        </button>
                        <button type="button" class="btn btn-success btn-sm fw-semibold" onclick="triggerCashDynamicExport('excel')">
                            <i class="bi bi-file-earmark-excel me-1"></i>Download Excel (.xls)
                        </button>
                        <button type="button" class="btn btn-danger btn-sm fw-semibold" onclick="triggerCashDynamicExport('pdf')">
                            <i class="bi bi-file-earmark-pdf me-1"></i>Download / Print PDF
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 7: Live Cash Management Export Preview Modal -->
<div class="modal fade" id="cashExportPreviewModal" tabindex="-1" aria-labelledby="cashExportPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 96vw;">
        <div class="modal-content border-0 shadow-lg" style="height: 90vh;">
            <div class="modal-header border-bottom bg-white py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h6 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="cashExportPreviewModalLabel">
                        <i class="bi bi-eye-fill text-primary"></i>
                        <span>Cash Management Dynamic Report Preview</span>
                    </h6>
                    <small class="text-muted" id="cashPreviewScopeSummary">Loading preview...</small>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-success btn-sm fw-semibold" onclick="triggerCashDynamicExport('excel')">
                        <i class="bi bi-file-earmark-excel me-1"></i>Download Excel (.xls)
                    </button>
                    <button type="button" class="btn btn-danger btn-sm fw-semibold" onclick="printCashPreviewFrame()">
                        <i class="bi bi-printer me-1"></i>Print / Save PDF
                    </button>
                    <a href="#" target="_blank" id="cashPreviewOpenTabBtn" class="btn btn-outline-dark btn-sm fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Open Full Tab
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="backToCashExportFilters()">
                        <i class="bi bi-sliders me-1"></i>Filters
                    </button>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0 position-relative bg-light flex-grow-1" style="overflow: hidden;">
                <div id="cashExportPreviewSpinner" class="position-absolute top-50 start-50 translate-middle text-center">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small text-muted fw-semibold">Generating Cash Management &amp; Tally Preview...</div>
                </div>
                <iframe id="cashExportPreviewFrame" title="Cash Management Report Preview" style="width: 100%; height: 100%; border: 0; background: #f1f5f9;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
function setCashExportPreset(preset) {
    const startEl = document.getElementById('cashExportStartDate');
    const endEl = document.getElementById('cashExportEndDate');
    if (!startEl || !endEl) return;

    const now = new Date();
    const fmt = (d) => {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + day;
    };

    const todayStr = fmt(now);
    if (preset === 'today') {
        startEl.value = todayStr;
        endEl.value = todayStr;
    } else if (preset === 'yesterday') {
        const yest = new Date(now);
        yest.setDate(now.getDate() - 1);
        startEl.value = fmt(yest);
        endEl.value = fmt(yest);
    } else if (preset === 'week') {
        const weekStart = new Date(now);
        const dayOfWeek = now.getDay();
        const diffToMon = dayOfWeek === 0 ? 6 : dayOfWeek - 1;
        weekStart.setDate(now.getDate() - diffToMon);
        startEl.value = fmt(weekStart);
        endEl.value = todayStr;
    } else if (preset === 'month') {
        const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
        startEl.value = fmt(monthStart);
        endEl.value = todayStr;
    }
}

function triggerCashDynamicExport(format) {
    const form = document.getElementById('cashDynamicExportForm');
    const fmtInput = document.getElementById('cashExportFormatInput');
    if (!form || !fmtInput) return;

    fmtInput.value = format;
    if (format === 'excel') {
        form.removeAttribute('target');
    } else {
        form.setAttribute('target', '_blank');
    }
    form.submit();
}

function buildCashExportQueryParams(extraParams) {
    const form = document.getElementById('cashDynamicExportForm');
    if (!form) return new URLSearchParams();
    const params = new URLSearchParams(new FormData(form));
    if (extraParams) {
        Object.entries(extraParams).forEach(([k, v]) => params.set(k, v));
    }
    return params;
}

function openCashExportPreview() {
    const form = document.getElementById('cashDynamicExportForm');
    const frame = document.getElementById('cashExportPreviewFrame');
    const spinner = document.getElementById('cashExportPreviewSpinner');
    const summary = document.getElementById('cashPreviewScopeSummary');
    const openTabBtn = document.getElementById('cashPreviewOpenTabBtn');
    const exportModalEl = document.getElementById('modalCashDynamicExport');
    const previewModalEl = document.getElementById('cashExportPreviewModal');
    if (!form || !frame || !previewModalEl) return;

    const baseAction = form.getAttribute('action') || '';
    const previewParams = buildCashExportQueryParams({ format: 'pdf', preview: '1' });
    const fullTabParams = buildCashExportQueryParams({ format: 'pdf' });
    fullTabParams.delete('preview');

    const startVal = previewParams.get('start_date') || '';
    const endVal = previewParams.get('end_date') || '';
    const shiftOpt = document.getElementById('cashExportShiftSelect')?.selectedOptions?.[0]?.textContent?.trim() || 'All Shifts';
    if (summary) {
        summary.textContent = `Period: ${startVal} to ${endVal} · ${shiftOpt}`;
    }
    if (openTabBtn) {
        openTabBtn.href = baseAction + '?' + fullTabParams.toString();
    }
    if (spinner) spinner.classList.remove('d-none');

    frame.onload = function() {
        if (spinner) spinner.classList.add('d-none');
    };
    frame.src = baseAction + '?' + previewParams.toString();

    if (exportModalEl) {
        bootstrap.Modal.getOrCreateInstance(exportModalEl).hide();
    }
    bootstrap.Modal.getOrCreateInstance(previewModalEl).show();
}

function printCashPreviewFrame() {
    const frame = document.getElementById('cashExportPreviewFrame');
    if (frame && frame.contentWindow) {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }
}

function backToCashExportFilters() {
    const exportModalEl = document.getElementById('modalCashDynamicExport');
    const previewModalEl = document.getElementById('cashExportPreviewModal');
    if (previewModalEl) {
        bootstrap.Modal.getOrCreateInstance(previewModalEl).hide();
    }
    if (exportModalEl) {
        bootstrap.Modal.getOrCreateInstance(exportModalEl).show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const shiftSel = document.getElementById('cashExportShiftSelect');
    const startEl = document.getElementById('cashExportStartDate');
    const endEl = document.getElementById('cashExportEndDate');
    if (shiftSel && startEl && endEl) {
        shiftSel.addEventListener('change', function() {
            const opt = shiftSel.options[shiftSel.selectedIndex];
            if (opt && opt.value) {
                const od = opt.getAttribute('data-open-date');
                const cd = opt.getAttribute('data-close-date');
                if (od) startEl.value = od;
                if (cd) endEl.value = cd >= od ? cd : od;
            }
        });
    }
});

let cashShiftsPagination = null;
let cashLedgerPagination = null;
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.initClientPagination === 'function') {
        cashShiftsPagination = window.initClientPagination({
            container: '#shiftsTableBody',
            itemSelector: 'tr.shift-row, tr',
            footer: '#cashShiftsPaginationFooter',
            infoEl: '#cashShiftsPageInfo',
            paginationList: '#cashShiftsPaginationList',
            pageSizeSelect: '#cashShiftsPageSizeSelect',
            pageSize: 10,
            itemName: 'shifts'
        });
        cashLedgerPagination = window.initClientPagination({
            container: '#ledgerTableBody',
            itemSelector: '.ledger-row',
            footer: '#cashLedgerPaginationFooter',
            infoEl: '#cashLedgerPageInfo',
            paginationList: '#cashLedgerPaginationList',
            pageSizeSelect: '#cashLedgerPageSizeSelect',
            pageSize: 10,
            itemName: 'transactions'
        });
    }
});

// Filter Ledger Table
function filterLedgerTable(query) {
    const term = query.toLowerCase().trim();
    const matchFn = function(row) {
        const text = row.getAttribute('data-search') || '';
        return term === '' || text.includes(term);
    };
    if (cashLedgerPagination) {
        cashLedgerPagination.filter(matchFn);
    } else {
        document.querySelectorAll('#ledgerTable .ledger-row').forEach(function(row) {
            row.style.display = matchFn(row) ? '' : 'none';
        });
    }
}

// Denomination calculation for End Shift Modal
document.addEventListener('DOMContentLoaded', function() {
    // Enforce integer-only input for denomination counts
    document.querySelectorAll('.numeric-only-input').forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });

    // Enforce numeric/decimal-only input (max 2 decimal places) for cash amount fields
    document.querySelectorAll('.decimal-only-input').forEach(function(input) {
        input.addEventListener('input', function() {
            let val = this.value.replace(/[^0-9.]/g, '');
            const parts = val.split('.');
            if (parts.length > 2) {
                val = parts[0] + '.' + parts.slice(1).join('');
            }
            if (parts.length === 2 && parts[1].length > 2) {
                val = parts[0] + '.' + parts[1].slice(0, 2);
            }
            this.value = val;
        });
    });

    const denomInputs = Array.from(document.querySelectorAll('.denom-input'));
    const actualCashInput = document.getElementById('actualCashInput');
    const countedBadge = document.getElementById('denomCountedBadge');
    const varianceBadge = document.getElementById('varianceBadge');
    const expectedDrawerAmount = <?= (float)($activeShift['expected_drawer'] ?? 0) ?>;

    function recalculateReconciliation() {
        let totalCounted = 0;
        let anyCountedEntered = false;
        denomInputs.forEach(function(input) {
            const count = parseFloat(input.value) || 0;
            const mult = parseFloat(input.dataset.multiplier) || 1;
            if (count > 0) anyCountedEntered = true;
            totalCounted += (count * mult);
        });

        if (countedBadge) {
            const displayCounted = anyCountedEntered ? totalCounted : (parseFloat(actualCashInput?.value) || 0);
            const formattedCounted = Number.isInteger(displayCounted)
                ? displayCounted.toLocaleString('en-IN')
                : displayCounted.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            countedBadge.textContent = 'Counted Total: ₹' + formattedCounted;
        }

        if (anyCountedEntered && actualCashInput) {
            actualCashInput.value = totalCounted.toFixed(2);
        }

        const actualVal = parseFloat(actualCashInput ? actualCashInput.value : 0) || 0;
        const diff = actualVal - expectedDrawerAmount;

        if (varianceBadge) {
            if (Math.abs(diff) < 0.01) {
                varianceBadge.className = 'badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6 w-100 text-center';
                varianceBadge.innerHTML = '<i class="bi bi-check-circle me-1"></i>₹0.00 (Exact Match)';
            } else if (diff > 0) {
                varianceBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 fs-6 w-100 text-center';
                varianceBadge.innerHTML = '<i class="bi bi-arrow-up-circle me-1"></i>+₹' + diff.toFixed(2) + ' (Cash Surplus)';
            } else {
                varianceBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fs-6 w-100 text-center';
                varianceBadge.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i>-₹' + Math.abs(diff).toFixed(2) + ' (Cash Shortage)';
            }
        }
    }
    window.cashFlowDenominationInputs = denomInputs;
    window.cashFlowRecalculateReconciliation = recalculateReconciliation;

    denomInputs.forEach(function(input) {
        input.addEventListener('input', recalculateReconciliation);
    });

    if (actualCashInput) {
        actualCashInput.addEventListener('input', recalculateReconciliation);
    }

    // Open Shift Modal denomination & float match calculation
    const openDenomInputs = Array.from(document.querySelectorAll('.open-denom-input'));
    const openFloatInput = document.getElementById('openShiftFloatInput');
    const openDenomBadge = document.getElementById('openDenomTotalBadge');
    const openVarianceBadge = document.getElementById('openFloatVarianceBadge');
    const hasLastClosedShift = <?= !empty($lastClosedShift) ? 'true' : 'false' ?>;

    function recalculateOpenShiftFloat(syncFloatFromDenominations) {
        let denomTotal = 0;
        openDenomInputs.forEach(function(input) {
            const count = parseFloat(input.value) || 0;
            const mult = parseFloat(input.dataset.multiplier) || 1;
            denomTotal += (count * mult);
        });

        const roundedDenomTotal = Math.round(denomTotal * 100) / 100;
        const isWholeDenomTotal = Number.isInteger(roundedDenomTotal);

        if (openDenomBadge) {
            openDenomBadge.textContent = 'Denom Total: ₹' + roundedDenomTotal.toLocaleString('en-IN', {
                minimumFractionDigits: isWholeDenomTotal ? 0 : 2,
                maximumFractionDigits: 2
            });
        }

        if (!hasLastClosedShift && syncFloatFromDenominations && openFloatInput) {
            openFloatInput.value = isWholeDenomTotal ? String(roundedDenomTotal) : roundedDenomTotal.toFixed(2);
        }

        const floatVal = parseFloat(openFloatInput ? openFloatInput.value : 0) || 0;
        const diff = denomTotal - floatVal;

        if (openVarianceBadge) {
            if (Math.abs(diff) < 0.01) {
                openVarianceBadge.className = 'badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6 w-100 d-flex align-items-center justify-content-between';
                openVarianceBadge.innerHTML = '<span><i class="bi bi-check-circle me-1"></i>₹0.00 (Exact Match)</span><span class="badge bg-success-subtle text-success border border-success-subtle">Matched</span>';
            } else if (diff > 0) {
                openVarianceBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 fs-6 w-100 d-flex align-items-center justify-content-between';
                openVarianceBadge.innerHTML = '<span><i class="bi bi-arrow-up-circle me-1"></i>+₹' + Math.round(diff) + ' (Surplus)</span><span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Differs</span>';
            } else {
                openVarianceBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fs-6 w-100 d-flex align-items-center justify-content-between';
                openVarianceBadge.innerHTML = '<span><i class="bi bi-exclamation-triangle me-1"></i>-₹' + Math.round(Math.abs(diff)) + ' (Shortage)</span><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Differs</span>';
            }
        }
    }
    window.cashFlowOpenDenominationInputs = openDenomInputs;
    window.cashFlowRecalculateOpenShiftFloat = recalculateOpenShiftFloat;

    if (openDenomInputs.length || openFloatInput) {
        recalculateOpenShiftFloat(false);
        openDenomInputs.forEach(function(input) {
            input.addEventListener('input', function() {
                recalculateOpenShiftFloat(true);
            });
        });
        if (openFloatInput) {
            openFloatInput.addEventListener('input', function() {
                recalculateOpenShiftFloat(false);
            });
        }
    }

    const denominationSaveUrl = <?= json_encode(url('allmodules/cash-flow/denominations')) ?>;
    const denominationUpdateUrl = <?= json_encode(url('allmodules/cash-flow/denominations/update')) ?>;
    const denominationDeleteUrl = <?= json_encode(url('allmodules/cash-flow/denominations/delete')) ?>;
    const canCreateDenominations = <?= hasPermission('cash_flow', 'create') ? 'true' : 'false' ?>;
    const canEditDenominations = <?= hasPermission('cash_flow', 'edit') ? 'true' : 'false' ?>;
    const canDeleteDenominations = <?= hasPermission('cash_flow', 'delete') ? 'true' : 'false' ?>;
    const hasActiveCashShift = <?= !empty($activeShift) ? 'true' : 'false' ?>;

    function setManagementMessage(section, message, isError) {
        const output = section ? section.querySelector('.denomination-management-message') : null;
        if (!output) return;
        output.className = 'small denomination-management-message mt-1 ' + (isError ? 'text-danger' : 'text-success');
        output.textContent = message;
    }

    function createDenominationActions(column, denomination) {
        if (!denomination.is_custom || !denomination.is_active) return;
        const canEditThisDenomination = canEditDenominations && !hasActiveCashShift;
        if (!canEditThisDenomination && !canDeleteDenominations) return;

        const actions = document.createElement('div');
        actions.className = 'd-flex justify-content-end gap-1 mt-1';
        if (canEditThisDenomination) {
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'btn btn-outline-secondary btn-sm py-0 edit-denomination-option';
            edit.dataset.id = String(denomination.custom_id);
            edit.dataset.label = denomination.label;
            edit.dataset.amount = Number(denomination.mult).toFixed(2);
            edit.title = 'Edit denomination';
            edit.setAttribute('aria-label', 'Edit denomination');
            edit.innerHTML = '<i class="bi bi-pencil me-1"></i>Edit';
            actions.appendChild(edit);
        }
        if (canDeleteDenominations) {
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-outline-danger btn-sm py-0 delete-denomination-option';
            remove.dataset.id = String(denomination.custom_id);
            remove.dataset.label = denomination.label;
            remove.title = 'Delete denomination';
            remove.setAttribute('aria-label', 'Delete denomination');
            remove.innerHTML = '<i class="bi bi-trash me-1"></i>Delete';
            actions.appendChild(remove);
        }
        column.appendChild(actions);
    }

    function appendDenominationInput(grid, denomination) {
        const isClosingGrid = grid.classList.contains('close-denomination-grid');
        const column = document.createElement('div');
        column.className = 'col-md-3 col-6 denomination-option';
        column.dataset.denominationId = String(denomination.custom_id);

        const inputGroup = document.createElement('div');
        inputGroup.className = 'input-group input-group-sm';

        const label = document.createElement('span');
        label.className = 'input-group-text bg-light fw-bold justify-content-center text-truncate denomination-option-label';
        label.style.maxWidth = '150px';
        label.title = denomination.label;
        label.textContent = denomination.label;

        const input = document.createElement('input');
        input.name = denomination.post;
        input.dataset.multiplier = String(denomination.mult);
        input.value = '0';
        if (isClosingGrid) {
            input.type = 'text';
            input.inputMode = 'numeric';
            input.pattern = '^\\d+$';
            input.className = 'form-control text-center denom-input numeric-only-input';
            if (Array.isArray(window.cashFlowDenominationInputs)) {
                window.cashFlowDenominationInputs.push(input);
            }
            input.addEventListener('input', function() {
                input.value = input.value.replace(/[^0-9]/g, '');
                if (typeof window.cashFlowRecalculateReconciliation === 'function') {
                    window.cashFlowRecalculateReconciliation();
                }
            });
        } else {
            input.type = 'text';
            input.inputMode = 'numeric';
            input.pattern = '^\\d+$';
            input.className = 'form-control text-center fw-semibold open-denom-input numeric-only-input';
            input.readOnly = hasLastClosedShift;
            if (Array.isArray(window.cashFlowOpenDenominationInputs)) {
                window.cashFlowOpenDenominationInputs.push(input);
            }
            input.addEventListener('input', function() {
                input.value = input.value.replace(/[^0-9]/g, '');
                if (typeof window.cashFlowRecalculateOpenShiftFloat === 'function') {
                    window.cashFlowRecalculateOpenShiftFloat(true);
                }
            });
        }

        inputGroup.append(label, input);
        column.appendChild(inputGroup);
        createDenominationActions(column, denomination);
        grid.appendChild(column);
    }

    function updateDenominationInputs(denomination) {
        document.querySelectorAll('.denomination-option').forEach(function(column) {
            if (column.dataset.denominationId !== String(denomination.custom_id)) return;
            const label = column.querySelector('.denomination-option-label');
            if (label) {
                label.textContent = denomination.label;
                label.title = denomination.label;
            }
            const input = column.querySelector('input');
            if (input) input.dataset.multiplier = String(denomination.mult);
            column.querySelectorAll('.edit-denomination-option, .delete-denomination-option').forEach(function(button) {
                button.dataset.label = denomination.label;
            });
            column.querySelectorAll('.edit-denomination-option').forEach(function(button) {
                button.dataset.amount = Number(denomination.mult).toFixed(2);
            });
        });
    }

    async function postDenomination(url, values) {
        const csrfInput = document.querySelector('input[name="_csrf_token"]');
        if (!csrfInput) throw new Error('Security token missing. Refresh the page and try again.');
        const formData = new FormData();
        formData.append('_csrf_token', csrfInput.value);
        Object.keys(values).forEach(function(key) {
            formData.append(key, values[key]);
        });
        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not update this denomination option.');
        }
        return result;
    }

    document.querySelectorAll('.toggle-denomination-editor').forEach(function(button) {
        button.addEventListener('click', function() {
            const section = button.closest('.denomination-section');
            const editor = section ? section.querySelector('.denomination-editor') : null;
            if (!editor) return;
            editor.dataset.editId = '';
            editor.querySelector('.new-denomination-label').value = '';
            editor.querySelector('.new-denomination-amount').value = '';
            const saveButton = editor.querySelector('.save-denomination-option');
            if (saveButton) saveButton.innerHTML = '<i class="bi bi-check2 me-1"></i>Save option';
            editor.querySelector('.denomination-editor-message').textContent = '';
            editor.classList.toggle('d-none');
        });
    });

    document.addEventListener('click', async function(event) {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) return;
        const editButton = target.closest('.edit-denomination-option');
        if (editButton) {
            const section = editButton.closest('.denomination-section');
            const editor = section ? section.querySelector('.denomination-editor') : null;
            if (!editor) return;
            editor.dataset.editId = editButton.dataset.id || '';
            editor.querySelector('.new-denomination-label').value = editButton.dataset.label || '';
            editor.querySelector('.new-denomination-amount').value = editButton.dataset.amount || '';
            editor.classList.remove('d-none');
            const saveButton = editor.querySelector('.save-denomination-option');
            if (saveButton) saveButton.innerHTML = '<i class="bi bi-check2 me-1"></i>Save changes';
            const message = editor.querySelector('.denomination-editor-message');
            if (message) {
                message.className = 'small text-muted denomination-editor-message';
                message.textContent = 'Options already used in shift history cannot be edited.';
            }
            editor.querySelector('.new-denomination-label').focus();
            return;
        }

        const deleteButton = target.closest('.delete-denomination-option');
        if (!deleteButton || !window.confirm('Remove denomination option "' + (deleteButton.dataset.label || '') + '"?')) return;
        const section = deleteButton.closest('.denomination-section');
        deleteButton.disabled = true;
        try {
            const result = await postDenomination(denominationDeleteUrl, { id: deleteButton.dataset.id || '' });
            if (hasActiveCashShift) {
                document.querySelectorAll('.denomination-option').forEach(function(column) {
                    if (column.dataset.denominationId !== (deleteButton.dataset.id || '')) return;
                    column.querySelectorAll('.edit-denomination-option, .delete-denomination-option').forEach(function(action) {
                        action.remove();
                    });
                });
                setManagementMessage(section, 'Removed from future shifts; this shift can still count it before closing.', false);
            } else {
                const editor = section ? section.querySelector('.denomination-editor') : null;
                if (editor && editor.dataset.editId === (deleteButton.dataset.id || '')) {
                    editor.dataset.editId = '';
                    editor.classList.add('d-none');
                }
                document.querySelectorAll('.denomination-option').forEach(function(column) {
                    if (column.dataset.denominationId === (deleteButton.dataset.id || '')) column.remove();
                });
                setManagementMessage(section, result.message, false);
            }
            if (typeof window.cashFlowRecalculateReconciliation === 'function') window.cashFlowRecalculateReconciliation();
            if (typeof window.cashFlowRecalculateOpenShiftFloat === 'function') window.cashFlowRecalculateOpenShiftFloat(false);
        } catch (error) {
            setManagementMessage(section, error.message || 'Could not remove this denomination option.', true);
        } finally {
            deleteButton.disabled = false;
        }
    });

    document.querySelectorAll('.save-denomination-option').forEach(function(button) {
        button.addEventListener('click', async function() {
            const editor = button.closest('.denomination-editor');
            if (!editor) return;

            const labelInput = editor.querySelector('.new-denomination-label');
            const amountInput = editor.querySelector('.new-denomination-amount');
            const message = editor.querySelector('.denomination-editor-message');
            const label = labelInput ? labelInput.value.trim() : '';
            const amount = amountInput ? amountInput.value.trim() : '';
            const editingId = editor.dataset.editId || '';
            const numericAmount = Number(amount);
            if (!label || !amount || !Number.isFinite(numericAmount) || numericAmount <= 0 || numericAmount > 1000000) {
                if (message) {
                    message.className = 'small text-danger denomination-editor-message';
                    message.textContent = 'Enter an option label and a valid value between 0.01 and 1,000,000.';
                }
                return;
            }

            button.disabled = true;
            if (message) {
                message.className = 'small text-muted denomination-editor-message';
                message.textContent = 'Saving denomination option...';
            }

            try {
                const endpoint = editingId ? denominationUpdateUrl : denominationSaveUrl;
                const values = { label: label, amount: amount };
                if (editingId) values.id = editingId;
                const result = await postDenomination(endpoint, values);
                if (!result.denomination) throw new Error('The saved denomination option was not returned.');
                if (editingId) {
                    updateDenominationInputs(result.denomination);
                } else {
                    document.querySelectorAll('.denomination-grid').forEach(function(grid) {
                        appendDenominationInput(grid, result.denomination);
                    });
                }
                if (typeof window.cashFlowRecalculateReconciliation === 'function') {
                    window.cashFlowRecalculateReconciliation();
                }
                if (typeof window.cashFlowRecalculateOpenShiftFloat === 'function') {
                    window.cashFlowRecalculateOpenShiftFloat(false);
                }
                labelInput.value = '';
                amountInput.value = '';
                editor.dataset.editId = '';
                const saveButton = editor.querySelector('.save-denomination-option');
                if (saveButton) saveButton.innerHTML = '<i class="bi bi-check2 me-1"></i>Save option';
                editor.classList.add('d-none');
                if (message) {
                    message.className = 'small text-success denomination-editor-message';
                    message.textContent = result.message + (editingId ? '' : ' It is now available for opening and closing counts.');
                }
            } catch (error) {
                if (message) {
                    message.className = 'small text-danger denomination-editor-message';
                    message.textContent = error.message || 'Could not save this denomination option.';
                }
            } finally {
                button.disabled = false;
            }
        });
    });
});
</script>
