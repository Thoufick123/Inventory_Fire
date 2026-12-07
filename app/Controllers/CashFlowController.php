<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

require_once BASE_PATH . '/app/Helpers/Database.php';
require_once BASE_PATH . '/app/Helpers/Session.php';
require_once BASE_PATH . '/app/Helpers/Response.php';
require_once BASE_PATH . '/app/Helpers/CSRF.php';
require_once BASE_PATH . '/app/Services/CashFlowService.php';
require_once BASE_PATH . '/app/Services/SettingsService.php';

class CashFlowController {

    public function index(): void {
        if (!hasPermission('cash_flow', 'view') && !hasPermission('shop_cash', 'view')) {
            Response::error(403, 'Access denied: You do not have permission to view Cash Management.');
            return;
        }

        CashFlowService::ensureSchema();
        $cid = currentConcernId();

        $activeShift = CashFlowService::getActiveShift($cid);
        $lastClosedShift = CashFlowService::getLastClosedShift($cid);

        // Fetch Concern name
        $concernName = 'All Concerns';
        if ($cid) {
            $concern = Database::fetchOne("SELECT name FROM concerns WHERE id = ?", [$cid]);
            $concernName = $concern['name'] ?? 'Concern #' . $cid;
        }

        // Concern scope for queries
        $scope = '';
        $params = [];
        if ($cid) {
            $scope = 'WHERE c.concern_id = ?';
            $params[] = $cid;
        }

        // Today's statistics using sargable created_at range so idx_cftx_concern_created / idx_cftx_created is used
        $todayRangeSql = "c.created_at >= CURDATE() AND c.created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
        $todayWhere = $scope ? ($scope . " AND {$todayRangeSql}") : "WHERE {$todayRangeSql}";
        $todayStats = Database::fetchOne(
            "SELECT 
                COALESCE(SUM(CASE WHEN flow = 'INFLOW' AND transaction_type = 'SALE_INFLOW' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS today_cash_sales,
                COALESCE(SUM(CASE WHEN flow = 'INFLOW' AND transaction_type IN ('SALE_INFLOW', 'FLOAT_TOPUP') AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS today_total_inflow,
                COALESCE(SUM(CASE WHEN flow = 'OUTFLOW' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS today_total_outflow,
                COALESCE(SUM(CASE WHEN transaction_type = 'BANK_DROP' THEN amount ELSE 0 END), 0) AS today_bank_deposits
             FROM cash_flow_transactions c {$todayWhere}",
            $params
        );

        $todayCashInflow = (float)($todayStats['today_total_inflow'] ?? 0);
        $todayCashSales = (float)($todayStats['today_cash_sales'] ?? 0);
        $todayBankDeposits = (float)($todayStats['today_bank_deposits'] ?? 0);
        $netCashPosition = $todayCashInflow - (float)($todayStats['today_total_outflow'] ?? 0);

        // Digital Channels (UPI, Card from today's sale inflows)
        $digitalRow = Database::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN payment_mode = 'UPI' THEN amount ELSE 0 END), 0) AS upi,
                COALESCE(SUM(CASE WHEN payment_mode = 'CARD' THEN amount ELSE 0 END), 0) AS card,
                COALESCE(SUM(CASE WHEN payment_mode != 'CASH' THEN amount ELSE 0 END), 0) AS total
             FROM cash_flow_transactions c {$todayWhere} AND flow = 'INFLOW' AND transaction_type = 'SALE_INFLOW'",
            $params
        );
        $digitalStats = [
            'total' => (float)($digitalRow['total'] ?? 0),
            'upi'   => (float)($digitalRow['upi'] ?? 0),
            'card'  => (float)($digitalRow['card'] ?? 0),
        ];

        // 1. Shift Logs (All closed and open shifts)
        $shiftScope = '';
        $shiftParams = [];
        if ($cid) {
            $shiftScope = 'WHERE s.concern_id = ?';
            $shiftParams[] = $cid;
        }
        $shiftLogs = Database::fetchAll(
            "SELECT s.*, u.full_name AS cashier_name, cb.full_name AS closed_by_name, c_con.name AS concern_name, c_con.code AS concern_code
             FROM shop_shifts s
             LEFT JOIN users u ON u.id = s.cashier_id
             LEFT JOIN users cb ON cb.id = s.closed_by
             LEFT JOIN concerns c_con ON c_con.id = COALESCE(s.concern_id, 1)
             {$shiftScope}
             ORDER BY s.id DESC LIMIT 100",
            $shiftParams
        );

        // 2. Petty Expenses
        $expenseWhere = $scope ? ($scope . " AND c.transaction_type = 'PETTY_EXPENSE'") : "WHERE c.transaction_type = 'PETTY_EXPENSE'";
        $expenses = Database::fetchAll(
            "SELECT c.*, u.full_name AS user_name, s.shift_code, c_con.name AS concern_name, c_con.code AS concern_code
             FROM cash_flow_transactions c
             LEFT JOIN users u ON u.id = c.created_by
             LEFT JOIN shop_shifts s ON s.id = c.shift_id
             LEFT JOIN concerns c_con ON c_con.id = COALESCE(c.concern_id, 1)
             {$expenseWhere}
             ORDER BY c.id DESC LIMIT 100",
            $params
        );

        // 3. Bank Deposits
        $bdScope = '';
        $bdParams = [];
        if ($cid) {
            $bdScope = 'WHERE b.concern_id = ?';
            $bdParams[] = $cid;
        }
        $bankDeposits = Database::fetchAll(
            "SELECT b.*, u.full_name AS user_name, s.shift_code, c_con.name AS concern_name, c_con.code AS concern_code
             FROM bank_deposits b
             LEFT JOIN users u ON u.id = b.created_by
             LEFT JOIN shop_shifts s ON s.id = b.shift_id
             LEFT JOIN concerns c_con ON c_con.id = COALESCE(b.concern_id, 1)
             {$bdScope}
             ORDER BY b.id DESC LIMIT 100",
            $bdParams
        );

        // 4. Cash Flow Ledger (All transactions)
        $transactions = Database::fetchAll(
            "SELECT c.*, u.full_name AS user_name, s.shift_code, c_con.name AS concern_name, c_con.code AS concern_code
             FROM cash_flow_transactions c
             LEFT JOIN users u ON u.id = c.created_by
             LEFT JOIN shop_shifts s ON s.id = c.shift_id
             LEFT JOIN concerns c_con ON c_con.id = COALESCE(c.concern_id, 1)
             {$scope}
             ORDER BY c.id DESC LIMIT 200",
            $params
        );

        // Fetch Concerns list for Dynamic Export filter
        $exportConcerns = [];
        try {
            $isAdminUser = function_exists('isAdmin') && isAdmin();
            if ($isAdminUser) {
                $exportConcerns = Database::fetchAll("SELECT id, code, name FROM concerns WHERE is_active = 1 ORDER BY is_default DESC, name ASC") ?: [];
            } else {
                $uid = (int)(Session::get('user_id') ?? 0);
                if ($uid > 0) {
                    $exportConcerns = Database::fetchAll(
                        "SELECT DISTINCT c.id, c.code, c.name
                         FROM concerns c
                         LEFT JOIN user_concerns uc ON uc.concern_id = c.id
                         LEFT JOIN users u ON u.id = ?
                         WHERE c.is_active = 1 AND (uc.user_id = ? OR u.concern_id = c.id)
                         ORDER BY c.is_default DESC, c.name ASC",
                        [$uid, $uid]
                    ) ?: [];
                }
            }
        } catch (\Throwable $e) {
            $exportConcerns = [];
        }

        Response::view('allmodules.cash_flow.index', [
            'pageTitle' => 'Cash Management',
            'activeModule' => 'production',
            'activeMenu' => 'cash-flow',
            'breadcrumb' => [
                ['label' => 'All Modules', 'url' => url('purchases')],
                ['label' => 'Cash Management'],
            ],
            'concernName' => $concernName,
            'currentCid' => $cid,
            'exportConcerns' => $exportConcerns,
            'activeShift' => $activeShift,
            'lastClosedShift' => $lastClosedShift,
            'todayCashInflow' => $todayCashInflow,
            'todayCashSales' => $todayCashSales,
            'todayBankDeposits' => $todayBankDeposits,
            'netCashPosition' => $netCashPosition,
            'digitalStats' => $digitalStats,
            'shiftLogs' => $shiftLogs,
            'expenses' => $expenses,
            'bankDeposits' => $bankDeposits,
            'transactions' => $transactions,
            'denomSpecs' => CashFlowService::getDenominationSpecs(),
        ]);
    }

    public function addDenomination(): void {
        if (!hasPermission('cash_flow', 'create')) {
            Response::json(['success' => false, 'message' => 'Access denied.'], 403);
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::json(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.'], 403);
            return;
        }

        $label = trim((string)($_POST['label'] ?? ''));
        $amountInput = trim((string)($_POST['amount'] ?? ''));
        if ($amountInput === '' || !is_numeric($amountInput)) {
            Response::json(['success' => false, 'message' => 'Enter a valid denomination value.'], 422);
            return;
        }

        try {
            $denomination = CashFlowService::addCustomDenomination(
                $label,
                (float)$amountInput,
                Session::userId()
            );
            Response::json([
                'success' => true,
                'message' => 'Denomination option saved.',
                'denomination' => $denomination,
            ]);
        } catch (\InvalidArgumentException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            error_log('Cash denomination save failed: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => 'Could not save this denomination option. Please try again.'], 500);
        }
    }

    public function updateDenomination(): void {
        if (!hasPermission('cash_flow', 'edit')) {
            Response::json(['success' => false, 'message' => 'Access denied.'], 403);
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::json(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.'], 403);
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $label = trim((string)($_POST['label'] ?? ''));
        $amountInput = trim((string)($_POST['amount'] ?? ''));
        if ($amountInput === '' || !is_numeric($amountInput)) {
            Response::json(['success' => false, 'message' => 'Enter a valid denomination value.'], 422);
            return;
        }

        try {
            $denomination = CashFlowService::updateCustomDenomination($id, $label, (float)$amountInput);
            Response::json([
                'success' => true,
                'message' => 'Denomination option updated.',
                'denomination' => $denomination,
            ]);
        } catch (\InvalidArgumentException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            error_log('Cash denomination update failed: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => 'Could not update this denomination option. Please try again.'], 500);
        }
    }

    public function deleteDenomination(): void {
        if (!hasPermission('cash_flow', 'delete')) {
            Response::json(['success' => false, 'message' => 'Access denied.'], 403);
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::json(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.'], 403);
            return;
        }

        try {
            CashFlowService::deleteCustomDenomination((int)($_POST['id'] ?? 0));
            Response::json(['success' => true, 'message' => 'Denomination option removed.']);
        } catch (\InvalidArgumentException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            error_log('Cash denomination delete failed: ' . $e->getMessage());
            Response::json(['success' => false, 'message' => 'Could not remove this denomination option. Please try again.'], 500);
        }
    }

    public function openShift(): void {
        CashFlowService::ensureSchema();
        if (!CSRF::validateRequest()) {
            Session::flash('error', 'Invalid security token.');
            Response::back();
            return;
        }
        $cid = currentConcernId();
        $cashierId = Session::userId() ?? 0;
        if ($cashierId <= 0) {
            Response::error(401, 'Unable to identify the signed-in cashier. Please sign in again.');
            return;
        }
        $lastClosedShift = CashFlowService::getLastClosedShift($cid);
        $openingDenoms = CashFlowService::extractDenominationsFromPost($_POST);
        if ($lastClosedShift) {
            $previousDenoms = $lastClosedShift['denominations_map'] ?? [];
            foreach (CashFlowService::getDenominationSpecs(true) as $spec) {
                if (!empty($spec['is_custom']) && empty($spec['is_active'])) {
                    $openingDenoms[$spec['key']] = max(0, (int)($previousDenoms[$spec['key']] ?? 0));
                }
            }
        }
        $denomSum = CashFlowService::calculateDenominationTotal($openingDenoms);
        if ($lastClosedShift) {
            $floatAmount = (float)$lastClosedShift['carried_float'];
            if ($denomSum <= 0 && !empty($lastClosedShift['denominations_map'])) {
                $openingDenoms = CashFlowService::normalizeDenominationMap($lastClosedShift['denominations_map']);
            }
        } else {
            $postedFloat = (float)($_POST['opening_float'] ?? 0);
            $floatAmount = $postedFloat > 0 ? $postedFloat : $denomSum;
        }
        $notes = trim((string)($_POST['opening_notes'] ?? ''));
        if ($notes === '' && $lastClosedShift) {
            $notes = 'Opening float carried from shift ' . ($lastClosedShift['shift_code'] ?? '');
        }

        try {
            $shiftId = CashFlowService::openShift($cid, $cashierId, $floatAmount, $notes, $openingDenoms);
            Session::flash('success', 'Till shift opened successfully with ₹' . number_format($floatAmount, 2) . ' opening float.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect(url('allmodules/cash-flow'));
    }

    public function topUp(): void {
        CashFlowService::ensureSchema();
        if (!CSRF::validateRequest()) {
            Session::flash('error', 'Invalid security token.');
            Response::back();
            return;
        }
        $cid = currentConcernId();
        $activeShift = CashFlowService::getActiveShift($cid);
        if (!$activeShift) {
            Session::flash('error', 'No active shift found. Open a shift first.');
            Response::redirect(url('production/cash-flow'));
            return;
        }

        $amount = (float)($_POST['top_up_amount'] ?? 0);
        $source = trim((string)($_POST['source'] ?? 'Store Owner'));
        $reason = trim((string)($_POST['reason'] ?? ''));
        $userId = (int)(Session::get('user_id') ?? 1);

        try {
            CashFlowService::addTopUp($cid, (int)$activeShift['id'], $amount, $source, $reason, $userId);
            Session::flash('success', 'Cash float top-up of ₹' . number_format($amount, 2) . ' added to drawer.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect(url('production/cash-flow'));
    }

    public function recordExpense(): void {
        CashFlowService::ensureSchema();
        if (!CSRF::validateRequest()) {
            Session::flash('error', 'Invalid security token.');
            Response::back();
            return;
        }
        $cid = currentConcernId();
        $activeShift = CashFlowService::getActiveShift($cid);
        if (!$activeShift) {
            Session::flash('error', 'No active shift found. Open a shift first.');
            Response::redirect(url('production/cash-flow'));
            return;
        }

        $amount = (float)($_POST['amount'] ?? 0);
        $category = trim((string)($_POST['category'] ?? 'Miscellaneous'));
        $paidTo = trim((string)($_POST['paid_to'] ?? ''));
        $voucher = trim((string)($_POST['voucher'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? ''));
        $userId = (int)(Session::get('user_id') ?? 1);

        try {
            CashFlowService::recordExpense($cid, (int)$activeShift['id'], $amount, $category, $paidTo, $voucher ?: null, $reason, $userId);
            Session::flash('success', 'Expense of ₹' . number_format($amount, 2) . ' recorded and deducted from drawer.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect(url('production/cash-flow'));
    }

    public function bankDrop(): void {
        CashFlowService::ensureSchema();
        if (!CSRF::validateRequest()) {
            Session::flash('error', 'Invalid security token.');
            Response::back();
            return;
        }
        $cid = currentConcernId();
        $activeShift = CashFlowService::getActiveShift($cid);
        if (!$activeShift) {
            Session::flash('error', 'No active shift found. Open a shift first.');
            Response::redirect(url('production/cash-flow'));
            return;
        }

        $amount = (float)($_POST['deposit_amount'] ?? 0);
        $bankName = trim((string)($_POST['bank_name'] ?? 'Primary Bank'));
        $depositDate = trim((string)($_POST['deposit_date'] ?? date('Y-m-d')));
        $slipNumber = trim((string)($_POST['slip_number'] ?? ''));
        $remarks = trim((string)($_POST['remarks'] ?? ''));
        $userId = (int)(Session::get('user_id') ?? 1);

        try {
            CashFlowService::recordBankDrop($cid, (int)$activeShift['id'], $amount, $bankName, $depositDate, $slipNumber ?: null, $remarks, $userId);
            Session::flash('success', 'Bank cash drop of ₹' . number_format($amount, 2) . ' recorded successfully.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect(url('production/cash-flow'));
    }

    public function closeShift(): void {
        CashFlowService::ensureSchema();
        if (!CSRF::validateRequest()) {
            Session::flash('error', 'Invalid security token.');
            Response::back();
            return;
        }
        $cid = currentConcernId();
        $activeShift = CashFlowService::getActiveShift($cid);
        if (!$activeShift) {
            Session::flash('error', 'No active shift found to close.');
            Response::redirect(url('production/cash-flow'));
            return;
        }

        $actualCash = (float)($_POST['actual_cash'] ?? 0);
        $closingNotes = trim((string)($_POST['closing_notes'] ?? ''));
        $denominations = CashFlowService::extractDenominationsFromPost($_POST);
        $openingDenoms = CashFlowService::normalizeDenominationMap($activeShift['opening_denominations'] ?? null);
        $shiftOpenedAt = strtotime((string)($activeShift['opened_at'] ?? ''));
        foreach (CashFlowService::getDenominationSpecs(true) as $spec) {
            $deletedDuringShift = !empty($spec['deactivated_at'])
                && $shiftOpenedAt !== false
                && strtotime((string)$spec['deactivated_at']) >= $shiftOpenedAt;
            if (!empty($spec['is_custom']) && empty($spec['is_active'])
                && ((int)($openingDenoms[$spec['key']] ?? 0) > 0 || $deletedDuringShift)) {
                $denominations[$spec['key']] = max(0, (int)($_POST[$spec['post']] ?? 0));
            }
        }
        $userId = (int)(Session::get('user_id') ?? 1);

        try {
            $result = CashFlowService::closeShift((int)$activeShift['id'], $actualCash, $denominations, $closingNotes, $userId);
            $varMsg = ($result['variance'] == 0)
                ? 'Exact match with zero variance!'
                : (($result['variance'] > 0) ? ('Cash surplus of ₹' . number_format($result['variance'], 2)) : ('Cash shortage of ₹' . number_format(abs($result['variance']), 2)));
            Session::flash('success', "Shift {$activeShift['shift_code']} closed successfully. Expected: ₹" . number_format($result['expected_cash'], 2) . " | Counted: ₹" . number_format($result['actual_cash'], 2) . " ({$varMsg})");
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect(url('production/cash-flow'));
    }

    public function exportCsv(): void {
        CashFlowService::ensureSchema();
        $cid = currentConcernId();
        $scope = '';
        $params = [];
        if ($cid) {
            $scope = 'WHERE c.concern_id = ?';
            $params[] = $cid;
        }
        $transactions = Database::fetchAll(
            "SELECT c.tx_number, c.created_at, c.transaction_type, c.flow, c.payment_mode, c.amount,
                    s.shift_code, c.source_or_recipient, c.reference_number, c.reason, u.full_name AS user_name
             FROM cash_flow_transactions c
             LEFT JOIN users u ON u.id = c.created_by
             LEFT JOIN shop_shifts s ON s.id = c.shift_id
             {$scope}
             ORDER BY c.id DESC",
            $params
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="cash_flow_ledger_' . date('Ymd_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['TX #', 'Date & Time', 'Type', 'Flow', 'Mode', 'Amount (₹)', 'Shift #', 'Source / Recipient', 'Ref #', 'Reason', 'Handled By']);

        foreach ($transactions as $t) {
            fputcsv($out, [
                $t['tx_number'],
                $t['created_at'],
                $t['transaction_type'],
                $t['flow'],
                $t['payment_mode'],
                number_format((float)$t['amount'], 2, '.', ''),
                $t['shift_code'] ?? '—',
                $t['source_or_recipient'] ?? '—',
                $t['reference_number'] ?? '—',
                $t['reason'] ?? '—',
                $t['user_name'] ?? '—'
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Dynamic Cash Management Export (Excel .xls or Printable PDF report).
     * Includes Petty Cash Opening, Purchase & Transaction Counts, Separated Expense Details,
     * Direct Payments / Direct Bills, Bank Deposits & Ledger, and Closing Tally Report.
     */
    public function exportDynamic(): void {
        if (!hasPermission('cash_flow', 'view') && !hasPermission('shop_cash', 'view')) {
            Response::error(403, 'Access denied: You do not have permission to export Cash Management reports.');
            return;
        }

        CashFlowService::ensureSchema();

        $activeCid = currentConcernId();
        $isAdminUser = function_exists('isAdmin') && isAdmin();
        $requestedCid = isset($_GET['concern_id']) && $_GET['concern_id'] !== '' ? (int)$_GET['concern_id'] : null;

        if ($isAdminUser) {
            $concernId = $requestedCid !== null ? ($requestedCid > 0 ? $requestedCid : null) : ($activeCid > 0 ? $activeCid : null);
        } elseif ($activeCid > 0) {
            $concernId = $activeCid;
        } else {
            $concernId = $requestedCid;
        }

        $sectionsSubmitted = !empty($_GET['sections_submitted']);
        $options = [
            'start_date'              => (string)($_GET['start_date'] ?? date('Y-m-d')),
            'end_date'                => (string)($_GET['end_date'] ?? ($_GET['start_date'] ?? date('Y-m-d'))),
            'concern_id'              => $concernId,
            'shift_id'                => isset($_GET['shift_id']) && (int)$_GET['shift_id'] > 0 ? (int)$_GET['shift_id'] : null,
            'include_petty_open'      => $sectionsSubmitted ? !empty($_GET['include_petty_open']) : true,
            'include_purchase_counts' => $sectionsSubmitted ? !empty($_GET['include_purchase_counts']) : true,
            'include_expenses'        => $sectionsSubmitted ? !empty($_GET['include_expenses']) : true,
            'include_direct_payments' => $sectionsSubmitted ? !empty($_GET['include_direct_payments']) : true,
            'include_ledger_bank'     => $sectionsSubmitted ? !empty($_GET['include_ledger_bank']) : true,
            'include_tally'           => $sectionsSubmitted ? !empty($_GET['include_tally']) : true,
        ];

        $report = CashFlowService::buildDynamicExportReport($options);
        $company = class_exists('SettingsService') ? SettingsService::getGroup('company') : [];
        $format = strtolower(trim((string)($_GET['format'] ?? 'pdf')));

        if ($format === 'excel' || $format === 'xls') {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            $fileDate = $report['meta']['start_date'] . '_to_' . $report['meta']['end_date'];
            $filename = 'cash_management_report_' . $fileDate . '_' . date('His') . '.xls';
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            echo "\xEF\xBB\xBF";
            include BASE_PATH . '/views/allmodules/cash_flow/export_excel.php';
            exit;
        }

        Response::viewOnly('allmodules.cash_flow.export_pdf', [
            'report'    => $report,
            'company'   => $company,
            'autoPrint' => !empty($_GET['autoprint']),
            'isPreview' => !empty($_GET['preview']),
        ]);
    }
}
