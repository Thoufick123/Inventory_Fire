<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

require_once BASE_PATH . '/app/Helpers/Database.php';

class CashFlowService {
    private static array $denominationSpecsCache = [];

    public static function ensureSchema(): void {
        static $initialized = false;
        if ($initialized) return;
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_cash_flow_schema_v5_denominations'])) {
            $initialized = true;
            return;
        }

        // 1. Shop Shifts table
        Database::execute("CREATE TABLE IF NOT EXISTS shop_shifts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            concern_id INT UNSIGNED NULL,
            shift_code VARCHAR(50) NOT NULL UNIQUE,
            cashier_id INT UNSIGNED NOT NULL,
            opening_float DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            closed_at DATETIME DEFAULT NULL,
            closed_by INT UNSIGNED DEFAULT NULL,
            expected_cash DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            actual_cash DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            variance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            denominations JSON DEFAULT NULL,
            closing_notes TEXT DEFAULT NULL,
            status ENUM('OPEN', 'CLOSED') NOT NULL DEFAULT 'OPEN',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_shift_concern_status (concern_id, status),
            INDEX idx_shift_concern_status_id (concern_id, status, id),
            INDEX idx_shift_opened_at (opened_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        Database::ensureColumn('shop_shifts', 'opening_denominations', 'JSON DEFAULT NULL AFTER opening_float');

        Database::execute("CREATE TABLE IF NOT EXISTS cash_flow_custom_denominations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            label VARCHAR(80) NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            deactivated_at DATETIME DEFAULT NULL,
            created_by INT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_cash_denom_label_amount (label, amount),
            INDEX idx_cash_denom_amount (amount, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        Database::ensureColumn('cash_flow_custom_denominations', 'is_active', 'TINYINT(1) NOT NULL DEFAULT 1 AFTER amount');
        Database::ensureColumn('cash_flow_custom_denominations', 'deactivated_at', 'DATETIME DEFAULT NULL AFTER is_active');

        // 2. Cash Flow Transactions Ledger table
        Database::execute("CREATE TABLE IF NOT EXISTS cash_flow_transactions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            concern_id INT UNSIGNED NULL,
            shift_id INT UNSIGNED NULL,
            tx_number VARCHAR(50) NOT NULL UNIQUE,
            transaction_type ENUM('FLOAT_OPEN', 'FLOAT_TOPUP', 'PETTY_EXPENSE', 'BANK_DROP', 'SALE_INFLOW', 'REFUND_OUTFLOW') NOT NULL,
            flow ENUM('INFLOW', 'OUTFLOW') NOT NULL,
            payment_mode VARCHAR(50) NOT NULL DEFAULT 'CASH',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            source_or_recipient VARCHAR(255) DEFAULT NULL,
            reference_number VARCHAR(100) DEFAULT NULL,
            reason TEXT DEFAULT NULL,
            created_by INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cftx_concern (concern_id),
            INDEX idx_cftx_shift (shift_id),
            INDEX idx_cftx_type (transaction_type),
            INDEX idx_cftx_created (created_at),
            INDEX idx_cftx_concern_created (concern_id, created_at),
            INDEX idx_cftx_shift_type_mode (shift_id, transaction_type, payment_mode, amount),
            INDEX idx_cftx_type_ref (transaction_type, reference_number)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 3. Bank Cash Drops & Safe Transfers table
        Database::execute("CREATE TABLE IF NOT EXISTS bank_deposits (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            concern_id INT UNSIGNED NULL,
            shift_id INT UNSIGNED NULL,
            deposit_number VARCHAR(50) NOT NULL UNIQUE,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            bank_name VARCHAR(150) NOT NULL,
            deposit_date DATE NOT NULL,
            slip_number VARCHAR(100) DEFAULT NULL,
            remarks TEXT DEFAULT NULL,
            created_by INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_bd_concern (concern_id),
            INDEX idx_bd_shift (shift_id),
            INDEX idx_bd_concern_date (concern_id, deposit_date, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Ensure composite performance indexes on existing deployments
        Database::ensureIndex('shop_shifts', 'idx_shift_concern_status_id', 'concern_id, status, id');
        Database::ensureIndex('cash_flow_transactions', 'idx_cftx_concern_created', 'concern_id, created_at');
        Database::ensureIndex('cash_flow_transactions', 'idx_cftx_shift_type_mode', 'shift_id, transaction_type, payment_mode, amount');
        Database::ensureIndex('cash_flow_transactions', 'idx_cftx_type_ref', 'transaction_type, reference_number');
        Database::ensureIndex('bank_deposits', 'idx_bd_concern_date', 'concern_id, deposit_date, id');

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_cash_flow_schema_v5_denominations'] = true;
        }
        $initialized = true;
    }

    public static function getActiveShift(?int $concernId): ?array {
        self::ensureSchema();
        $params = [];
        $scope = '';
        if ($concernId !== null) {
            $scope = ($concernId === 1) ? 'AND (s.concern_id = ? OR s.concern_id IS NULL)' : 'AND s.concern_id = ?';
            $params[] = $concernId;
        }

        $shift = Database::fetchOne(
            "SELECT s.*, u.full_name AS cashier_name, c.name AS concern_name
             FROM shop_shifts s
             LEFT JOIN users u ON u.id = s.cashier_id
             LEFT JOIN concerns c ON c.id = s.concern_id
             WHERE s.status = 'OPEN' {$scope}
             ORDER BY s.id DESC LIMIT 1",
            $params
        );

        if (!$shift) return null;

        // Calculate live drawer totals
        $shiftId = (int)$shift['id'];
        $stats = Database::fetchOne(
            "SELECT 
                COALESCE(SUM(CASE WHEN transaction_type = 'FLOAT_TOPUP' THEN amount ELSE 0 END), 0) AS total_topup,
                COALESCE(SUM(CASE WHEN transaction_type = 'SALE_INFLOW' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS total_sales,
                COALESCE(SUM(CASE WHEN transaction_type = 'REFUND_OUTFLOW' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS total_refunds,
                COALESCE(SUM(CASE WHEN transaction_type = 'PETTY_EXPENSE' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS total_expenses,
                COALESCE(SUM(CASE WHEN transaction_type = 'BANK_DROP' THEN amount ELSE 0 END), 0) AS total_bank_drops
             FROM cash_flow_transactions
             WHERE shift_id = ?",
            [$shiftId]
        );

        $openingFloat = (float)$shift['opening_float'];
        $topUp = (float)($stats['total_topup'] ?? 0);
        $sales = (float)($stats['total_sales'] ?? 0);
        $refunds = (float)($stats['total_refunds'] ?? 0);
        $expenses = (float)($stats['total_expenses'] ?? 0);
        $bankDrops = (float)($stats['total_bank_drops'] ?? 0);

        $expectedDrawer = $openingFloat + $topUp + $sales - $refunds - $expenses - $bankDrops;

        $shift['total_topup'] = $topUp;
        $shift['total_sales'] = $sales;
        $shift['total_refunds'] = $refunds;
        $shift['total_expenses'] = $expenses;
        $shift['total_bank_drops'] = $bankDrops;
        $shift['expected_drawer'] = max(0, $expectedDrawer);

        return $shift;
    }

    /**
     * Fetch the most recently closed shift for a concern so its closing balance
     * and denominations can be carried forward into the next shift's opening float.
     */
    public static function getLastClosedShift(?int $concernId): ?array {
        self::ensureSchema();
        $where = "s.status = 'CLOSED'";
        $params = [];
        if ($concernId) {
            if ($concernId === 1) {
                $where .= " AND (s.concern_id = ? OR s.concern_id IS NULL)";
            } else {
                $where .= " AND s.concern_id = ?";
            }
            $params[] = $concernId;
        }

        $shift = Database::fetchOne(
            "SELECT s.*,
                    u.full_name AS cashier_name,
                    cu.full_name AS closed_by_name
             FROM shop_shifts s
             LEFT JOIN users u ON u.id = s.cashier_id
             LEFT JOIN users cu ON cu.id = s.closed_by
             WHERE {$where}
             ORDER BY COALESCE(s.closed_at, s.opened_at) DESC, s.id DESC
             LIMIT 1",
            $params
        );

        if (!$shift) {
            return null;
        }

        $decodedDenoms = [];
        if (!empty($shift['denominations'])) {
            $parsed = json_decode((string)$shift['denominations'], true);
            if (is_array($parsed)) {
                $decodedDenoms = $parsed;
            }
        }

        $shift['denominations_map'] = self::normalizeDenominationMap($shift['denominations'] ?? null);

        $carriedFloat = $shift['actual_cash'] !== null
            ? (float)$shift['actual_cash']
            : (float)($shift['expected_cash'] ?? 0);
        $shift['carried_float'] = max(0.0, $carriedFloat);

        return $shift;
    }

    /**
     * Physical cash denominations, including user-added currency options.
     */
    public static function getDenominationSpecs(bool $includeInactive = false): array {
        self::ensureSchema();
        $cacheKey = $includeInactive ? 1 : 0;
        if (isset(self::$denominationSpecsCache[$cacheKey])) {
            return self::$denominationSpecsCache[$cacheKey];
        }

        $specs = [
            ['key' => 'c500',     'post' => 'denom_500',     'label' => '₹500',     'mult' => 500, 'step' => '1'],
            ['key' => 'c200',     'post' => 'denom_200',     'label' => '₹200',     'mult' => 200, 'step' => '1'],
            ['key' => 'c100',     'post' => 'denom_100',     'label' => '₹100',     'mult' => 100, 'step' => '1'],
            ['key' => 'c50',      'post' => 'denom_50',      'label' => '₹50',      'mult' => 50,  'step' => '1'],
            ['key' => 'c20',      'post' => 'denom_20',      'label' => '₹20',      'mult' => 20,  'step' => '1'],
            ['key' => 'c10',      'post' => 'denom_10',      'label' => '₹10',      'mult' => 10,  'step' => '1'],
            ['key' => 'c5',       'post' => 'denom_5',       'label' => '₹5',       'mult' => 5,   'step' => '1'],
            ['key' => 'c20_coin', 'post' => 'denom_20_coin', 'label' => '₹20 Coin', 'mult' => 20,  'step' => '1'],
            ['key' => 'c10_coin', 'post' => 'denom_10_coin', 'label' => '₹10 Coin', 'mult' => 10,  'step' => '1'],
            ['key' => 'c5_coin',  'post' => 'denom_5_coin',  'label' => '₹5 Coin',  'mult' => 5,   'step' => '1'],
            ['key' => 'c2_coin',  'post' => 'denom_2_coin',  'label' => '₹2 Coin',  'mult' => 2,   'step' => '1'],
            ['key' => 'c1_coin',  'post' => 'denom_1_coin',  'label' => '₹1 Coin',  'mult' => 1,   'step' => '1'],
        ];

        $customSpecs = Database::fetchAll(
            "SELECT id, label, amount, is_active, deactivated_at FROM cash_flow_custom_denominations " .
            ($includeInactive ? '' : 'WHERE is_active = 1 ') .
            "ORDER BY amount DESC, id ASC"
        ) ?: [];
        foreach ($customSpecs as $custom) {
            $id = (int)$custom['id'];
            $specs[] = [
                'key' => 'custom_' . $id,
                'post' => 'denom_custom_' . $id,
                'label' => (string)$custom['label'],
                'mult' => (float)$custom['amount'],
                'step' => '1',
                'is_custom' => true,
                'custom_id' => $id,
                'is_active' => (bool)$custom['is_active'],
                'deactivated_at' => $custom['deactivated_at'] ?? null,
            ];
        }

        self::$denominationSpecsCache[$cacheKey] = $specs;
        return $specs;
    }

    public static function addCustomDenomination(string $label, float $amount, ?int $userId = null): array {
        self::ensureSchema();
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 80) {
            throw new InvalidArgumentException('Enter a denomination label (up to 80 characters).');
        }
        if (!is_finite($amount) || $amount <= 0 || $amount > 1000000 || abs($amount - round($amount, 2)) > 0.000001) {
            throw new InvalidArgumentException('Enter a valid denomination value greater than ₹0 and up to ₹1,000,000, with no more than two decimal places.');
        }
        $existing = Database::fetchOne(
            "SELECT id, is_active FROM cash_flow_custom_denominations WHERE label = ? AND amount = ? LIMIT 1",
            [$label, number_format($amount, 2, '.', '')]
        );
        if ($existing && !empty($existing['is_active'])) {
            throw new InvalidArgumentException('That denomination option already exists.');
        }
        if ($existing) {
            $id = (int)$existing['id'];
            Database::execute(
                "UPDATE cash_flow_custom_denominations SET is_active = 1, deactivated_at = NULL WHERE id = ?",
                [$id]
            );
        } else {
            Database::execute(
                "INSERT INTO cash_flow_custom_denominations (label, amount, created_by) VALUES (?, ?, ?)",
                [$label, number_format($amount, 2, '.', ''), ($userId ?? 0) > 0 ? $userId : null]
            );
            $id = (int)Database::lastInsertId();
        }
        self::$denominationSpecsCache = [];

        return [
            'key' => 'custom_' . $id,
            'post' => 'denom_custom_' . $id,
            'label' => $label,
            'mult' => $amount,
            'step' => '1',
            'is_custom' => true,
            'custom_id' => $id,
            'is_active' => true,
        ];
    }

    public static function updateCustomDenomination(int $id, string $label, float $amount): array {
        self::ensureSchema();
        $label = trim($label);
        if ($id <= 0 || $label === '' || mb_strlen($label) > 80) {
            throw new InvalidArgumentException('Enter a denomination label (up to 80 characters).');
        }
        if (!is_finite($amount) || $amount <= 0 || $amount > 1000000 || abs($amount - round($amount, 2)) > 0.000001) {
            throw new InvalidArgumentException('Enter a valid denomination value greater than ₹0 and up to ₹1,000,000, with no more than two decimal places.');
        }
        if (Database::fetchOne("SELECT id FROM shop_shifts WHERE status = 'OPEN' LIMIT 1")) {
            throw new InvalidArgumentException('Close all active cash shifts before editing denomination options.');
        }
        if (!Database::fetchOne(
            "SELECT id FROM cash_flow_custom_denominations WHERE id = ? AND is_active = 1 LIMIT 1",
            [$id]
        )) {
            throw new InvalidArgumentException('This denomination option is no longer available.');
        }
        if (Database::fetchOne(
            "SELECT id FROM cash_flow_custom_denominations WHERE label = ? AND amount = ? AND id <> ? LIMIT 1",
            [$label, number_format($amount, 2, '.', ''), $id]
        )) {
            throw new InvalidArgumentException('That denomination option already exists.');
        }

        $jsonPath = '$."custom_' . $id . '"';
        if (Database::fetchOne(
            "SELECT id FROM shop_shifts
             WHERE JSON_EXTRACT(opening_denominations, ?) > 0
                OR JSON_EXTRACT(denominations, ?) > 0
             LIMIT 1",
            [$jsonPath, $jsonPath]
        )) {
            throw new InvalidArgumentException('This denomination has been used in shift history and cannot be edited. Delete it and add a new option instead.');
        }

        Database::execute(
            "UPDATE cash_flow_custom_denominations SET label = ?, amount = ? WHERE id = ? AND is_active = 1",
            [$label, number_format($amount, 2, '.', ''), $id]
        );
        self::$denominationSpecsCache = [];

        return [
            'key' => 'custom_' . $id,
            'post' => 'denom_custom_' . $id,
            'label' => $label,
            'mult' => $amount,
            'step' => '1',
            'is_custom' => true,
            'custom_id' => $id,
            'is_active' => true,
        ];
    }

    public static function deleteCustomDenomination(int $id): void {
        self::ensureSchema();
        if ($id <= 0) {
            throw new InvalidArgumentException('Select a valid denomination option.');
        }
        if (Database::execute(
            "UPDATE cash_flow_custom_denominations SET is_active = 0, deactivated_at = NOW() WHERE id = ? AND is_active = 1",
            [$id]
        ) === 0) {
            throw new InvalidArgumentException('This denomination option is no longer available.');
        }
        self::$denominationSpecsCache = [];
    }

    /**
     * Extract physical denomination counts from POST fields cleanly.
     */
    public static function extractDenominationsFromPost(array $post): array {
        $map = [];
        foreach (self::getDenominationSpecs() as $spec) {
            $val = max(0, (int)($post[$spec['post']] ?? 0));
            $map[$spec['key']] = $val;
        }
        // Backwards compatibility with legacy single `denom_coins` field if posted
        if (isset($post['denom_coins']) && (float)$post['denom_coins'] > 0 && $map['c1_coin'] === 0) {
            $map['c1_coin'] = max(0, (int)round((float)$post['denom_coins']));
        }
        return $map;
    }

    /**
     * Normalize stored JSON or array denomination map to include new coin keys cleanly.
     */
    public static function normalizeDenominationMap(mixed $raw): array {
        $decoded = [];
        if (is_string($raw) && trim($raw) !== '') {
            $parsed = json_decode($raw, true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        } elseif (is_array($raw)) {
            $decoded = $raw;
        }

        $map = [];
        foreach (self::getDenominationSpecs(true) as $spec) {
            $map[$spec['key']] = max(0, (int)($decoded[$spec['key']] ?? 0));
        }
        if ($map['c1_coin'] === 0 && isset($decoded['coins']) && (float)$decoded['coins'] > 0) {
            $map['c1_coin'] = max(0, (int)round((float)$decoded['coins']));
        }
        return $map;
    }

    /**
     * Compute total ₹ value represented by a denomination count map.
     */
    public static function calculateDenominationTotal(array $map): float {
        $total = 0.0;
        foreach (self::getDenominationSpecs(true) as $spec) {
            $total += (max(0, (int)($map[$spec['key']] ?? 0)) * (float)$spec['mult']);
        }
        return round($total, 2);
    }

    /**
     * Require an open Cash Management shift before POS billing, expense, or asset expense creation.
     */
    public static function ensureOpenShiftOrBlock(string $actionLabel = 'continuing', ?int $concernId = null, bool $isJson = false): ?array {
        self::ensureSchema();
        $cid = $concernId ?? (function_exists('currentConcernId') ? currentConcernId() : null);
        $active = self::getActiveShift($cid);
        if ($active) {
            return $active;
        }

        $msg = "Cash Management shift is not open (opening count not recorded). Please open a Cash Shift & record your opening count before {$actionLabel}.";
        $cashFlowUrl = function_exists('url') ? url('allmodules/cash-flow') : '/allmodules/cash-flow';

        if ($isJson || (class_exists('Request') && Request::isAjax())) {
            Response::json([
                'success'  => false,
                'message'  => $msg,
                'redirect' => $cashFlowUrl,
            ], 403);
            return null;
        }

        if (class_exists('Session')) {
            Session::flash('error', $msg);
        }
        if (class_exists('Response')) {
            Response::redirect($cashFlowUrl);
        }
        return null;
    }

    public static function openShift(?int $concernId, int $cashierId, float $openingFloat, string $notes = '', array $openingDenominations = []): int {
        self::ensureSchema();
        if ($openingFloat < 0) {
            throw new InvalidArgumentException('Opening float cannot be negative.');
        }

        $existing = self::getActiveShift($concernId);
        if ($existing) {
            throw new RuntimeException("A shift is already active ({$existing['shift_code']}). Close it first.");
        }

        $shiftCode = 'REG-' . date('Ymd') . '-' . sprintf('%04d', rand(1000, 9999));
        while (Database::fetchOne("SELECT id FROM shop_shifts WHERE shift_code = ?", [$shiftCode])) {
            $shiftCode = 'REG-' . date('Ymd') . '-' . sprintf('%04d', rand(1000, 9999));
        }

        $openDenomJson = !empty($openingDenominations) ? json_encode(self::normalizeDenominationMap($openingDenominations)) : null;

        Database::beginTransaction();
        try {
            Database::execute(
                "INSERT INTO shop_shifts (concern_id, shift_code, cashier_id, opening_float, opening_denominations, opened_at, expected_cash, status, closing_notes)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?, 'OPEN', ?)",
                [$concernId, $shiftCode, $cashierId, $openingFloat, $openDenomJson, $openingFloat, $notes]
            );
            $shiftId = (int)Database::lastInsertId();

            // Record initial float in transaction ledger
            $txNumber = 'TX-' . date('Ymd') . '-' . sprintf('%04d', rand(100, 9999));
            Database::execute(
                "INSERT INTO cash_flow_transactions (concern_id, shift_id, tx_number, transaction_type, flow, payment_mode, amount, source_or_recipient, reason, created_by, created_at)
                 VALUES (?, ?, ?, 'FLOAT_OPEN', 'INFLOW', 'CASH', ?, 'Till Open Float', 'Opening cash float placed into drawer', ?, NOW())",
                [$concernId, $shiftId, $txNumber, $openingFloat, $cashierId]
            );

            Database::commit();
            return $shiftId;
        } catch (\Throwable $e) {
            if (Database::inTransaction()) Database::rollback();
            throw $e;
        }
    }

    public static function addTopUp(?int $concernId, int $shiftId, float $amount, string $source, string $reason, int $userId): void {
        self::ensureSchema();
        if ($amount <= 0) {
            throw new InvalidArgumentException('Top-up amount must be greater than zero.');
        }

        $txNumber = 'TX-' . date('Ymd') . '-' . sprintf('%04d', rand(100, 9999));
        Database::execute(
            "INSERT INTO cash_flow_transactions (concern_id, shift_id, tx_number, transaction_type, flow, payment_mode, amount, source_or_recipient, reason, created_by, created_at)
             VALUES (?, ?, ?, 'FLOAT_TOPUP', 'INFLOW', 'CASH', ?, ?, ?, ?, NOW())",
            [$concernId, $shiftId, $txNumber, $amount, $source ?: 'Store Owner', $reason ?: 'Cash float injection', $userId]
        );
    }

    public static function recordBankDrop(?int $concernId, int $shiftId, float $amount, string $bankName, string $depositDate, ?string $slipNumber, string $remarks, int $userId): void {
        self::ensureSchema();
        if ($amount <= 0) {
            throw new InvalidArgumentException('Deposit amount must be greater than zero.');
        }
        if (trim($bankName) === '') {
            throw new InvalidArgumentException('Bank name is required.');
        }

        Database::beginTransaction();
        try {
            $depositNumber = 'BD-' . date('Ymd') . '-' . sprintf('%04d', rand(100, 9999));
            Database::execute(
                "INSERT INTO bank_deposits (concern_id, shift_id, deposit_number, amount, bank_name, deposit_date, slip_number, remarks, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [$concernId, $shiftId, $depositNumber, $amount, $bankName, $depositDate, $slipNumber ?: null, $remarks, $userId]
            );

            $txNumber = 'TX-' . date('Ymd') . '-' . sprintf('%04d', rand(100, 9999));
            Database::execute(
                "INSERT INTO cash_flow_transactions (concern_id, shift_id, tx_number, transaction_type, flow, payment_mode, amount, source_or_recipient, reference_number, reason, created_by, created_at)
                 VALUES (?, ?, ?, 'BANK_DROP', 'OUTFLOW', 'CASH', ?, ?, ?, ?, ?, NOW())",
                [$concernId, $shiftId, $txNumber, $amount, $bankName, $slipNumber ?: $depositNumber, $remarks ?: 'Bank Cash Drop / Safe Transfer', $userId]
            );

            Database::commit();
        } catch (\Throwable $e) {
            if (Database::inTransaction()) Database::rollback();
            throw $e;
        }
    }

    public static function recordExpense(?int $concernId, int $shiftId, float $amount, string $category, string $paidTo, ?string $voucher, string $reason, int $userId): void {
        self::ensureSchema();
        if ($amount <= 0) {
            throw new InvalidArgumentException('Expense amount must be greater than zero.');
        }

        $txNumber = 'TX-' . date('Ymd') . '-' . sprintf('%04d', rand(100, 9999));
        Database::execute(
            "INSERT INTO cash_flow_transactions (concern_id, shift_id, tx_number, transaction_type, flow, payment_mode, amount, source_or_recipient, reference_number, reason, created_by, created_at)
             VALUES (?, ?, ?, 'PETTY_EXPENSE', 'OUTFLOW', 'CASH', ?, ?, ?, ?, ?, NOW())",
            [$concernId, $shiftId, $txNumber, $amount, $paidTo ?: $category, $voucher, $reason ?: "Petty Expense: {$category}", $userId]
        );
    }

    public static function closeShift(int $shiftId, float $actualCash, array $denominations, string $closingNotes, int $closedBy): array {
        self::ensureSchema();
        $shift = Database::fetchOne("SELECT * FROM shop_shifts WHERE id = ? AND status = 'OPEN'", [$shiftId]);
        if (!$shift) {
            throw new RuntimeException('Shift not found or already closed.');
        }

        // Live calculation of expected cash
        $stats = Database::fetchOne(
            "SELECT 
                COALESCE(SUM(CASE WHEN transaction_type = 'FLOAT_TOPUP' THEN amount ELSE 0 END), 0) AS total_topup,
                COALESCE(SUM(CASE WHEN transaction_type = 'SALE_INFLOW' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS total_sales,
                COALESCE(SUM(CASE WHEN transaction_type = 'REFUND_OUTFLOW' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS total_refunds,
                COALESCE(SUM(CASE WHEN transaction_type = 'PETTY_EXPENSE' AND payment_mode = 'CASH' THEN amount ELSE 0 END), 0) AS total_expenses,
                COALESCE(SUM(CASE WHEN transaction_type = 'BANK_DROP' THEN amount ELSE 0 END), 0) AS total_bank_drops
             FROM cash_flow_transactions
             WHERE shift_id = ?",
            [$shiftId]
        );

        $expectedCash = (float)$shift['opening_float'] + (float)$stats['total_topup'] + (float)$stats['total_sales']
            - (float)$stats['total_refunds'] - (float)$stats['total_expenses'] - (float)$stats['total_bank_drops'];

        $variance = round($actualCash - $expectedCash, 2);
        if (abs($variance) > 0.009 && trim($closingNotes) === '') {
            throw new \InvalidArgumentException('A reason / closing note is required when there is a cash mismatch (variance).');
        }

        Database::execute(
            "UPDATE shop_shifts 
             SET status = 'CLOSED', closed_at = NOW(), closed_by = ?, expected_cash = ?, actual_cash = ?, variance = ?, denominations = ?, closing_notes = ?
             WHERE id = ?",
            [$closedBy, $expectedCash, $actualCash, $variance, json_encode($denominations), $closingNotes, $shiftId]
        );

        return [
            'expected_cash' => $expectedCash,
            'actual_cash' => $actualCash,
            'variance' => $variance
        ];
    }

    /**
     * Record a POS sale inflow into cash_flow_transactions (linked to active shift if open).
     */
    public static function recordSaleInflow(
        ?int $concernId,
        float $amount,
        string $paymentMode,
        string $billNumber,
        string $partyName,
        int $userId
    ): void {
        self::ensureSchema();
        if ($amount <= 0) {
            return;
        }
        $shift = self::getActiveShift($concernId);
        $shiftId = $shift ? (int)$shift['id'] : null;
        $mode = strtoupper(trim($paymentMode)) ?: 'CASH';
        $txNumber = 'TX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

        Database::execute(
            "INSERT INTO cash_flow_transactions
             (concern_id, shift_id, tx_number, transaction_type, flow, payment_mode, amount, source_or_recipient, reference_number, reason, created_by, created_at)
             VALUES (?, ?, ?, 'SALE_INFLOW', 'INFLOW', ?, ?, ?, ?, ?, ?, NOW())",
            [
                $concernId,
                $shiftId,
                $txNumber,
                $mode,
                $amount,
                $partyName !== '' ? $partyName : 'POS Customer',
                $billNumber,
                "POS Sale ({$mode}) - {$billNumber}",
                $userId > 0 ? $userId : 1,
            ]
        );
    }

    /**
     * Remove previous POS sale inflow entries for a bill (used on bill edit before re-recording).
     */
    public static function clearSaleInflowByBill(string $billNumber): void {
        if ($billNumber === '') return;
        self::ensureSchema();
        Database::execute(
            "DELETE FROM cash_flow_transactions WHERE transaction_type = 'SALE_INFLOW' AND reference_number = ?",
            [$billNumber]
        );
    }

    /**
     * Remove previously synced Cash Management outflow entry for a Production Expense.
     */
    public static function clearProductionExpenseOutflow(string $expenseNumber): void {
        if (trim($expenseNumber) === '') {
            return;
        }
        self::ensureSchema();
        Database::execute(
            "DELETE FROM cash_flow_transactions WHERE transaction_type = 'PETTY_EXPENSE' AND reference_number = ?",
            [$expenseNumber]
        );
    }

    /**
     * Sync a paid Production Expense into cash_flow_transactions (linked to active shift if open)
     * so recorded expense amounts track directly into Cash Management and exports with timestamp.
     */
    public static function syncProductionExpenseOutflow(
        ?int $concernId,
        string $expenseNumber,
        float $paidAmount,
        string $paymentMethod,
        string $vendorName,
        string $itemName,
        string $category,
        int $userId
    ): void {
        self::ensureSchema();
        self::clearProductionExpenseOutflow($expenseNumber);

        if ($paidAmount <= 0 || trim($expenseNumber) === '') {
            return;
        }

        $shift = self::getActiveShift($concernId);
        $shiftId = $shift ? (int)$shift['id'] : null;
        $mode = strtoupper(trim($paymentMethod)) ?: 'CASH';
        $txNumber = 'TX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $recipient = trim($vendorName) !== '' ? trim($vendorName) : 'Operating Expense';
        $reason = trim("Expense: {$itemName}" . ($category !== '' ? " ({$category})" : ''));

        Database::execute(
            "INSERT INTO cash_flow_transactions
             (concern_id, shift_id, tx_number, transaction_type, flow, payment_mode, amount, source_or_recipient, reference_number, reason, created_by, created_at)
             VALUES (?, ?, ?, 'PETTY_EXPENSE', 'OUTFLOW', ?, ?, ?, ?, ?, ?, NOW())",
            [
                $concernId,
                $shiftId,
                $txNumber,
                $mode,
                round($paidAmount, 2),
                $recipient,
                $expenseNumber,
                $reason,
                $userId > 0 ? $userId : 1,
            ]
        );
    }

    /**
     * Format stored denomination map/JSON into a compact readable breakdown string.
     */
    public static function formatDenominationSummary(mixed $raw): string {
        if (empty($raw)) {
            return '—';
        }
        $map = self::normalizeDenominationMap($raw);
        $parts = [];
        foreach (self::getDenominationSpecs(true) as $spec) {
            $cnt = (int)($map[$spec['key']] ?? 0);
            if ($cnt > 0) {
                $parts[] = $spec['label'] . '×' . $cnt;
            }
        }
        return !empty($parts) ? implode(', ', $parts) : '—';
    }

    /**
     * Normalize a Y-m-d date string with safe fallback.
     */
    private static function normalizeExportDate(?string $value, string $fallback): string {
        $raw = trim((string)$value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }
        return $fallback;
    }

    /**
     * Build scoped SQL condition and parameter list for concern_id filtering.
     */
    private static function concernFilterSql(string $col, ?int $concernId): array {
        if ($concernId !== null && $concernId > 0) {
            return [" AND COALESCE({$col}, 1) = ?", [$concernId]];
        }
        return ['', []];
    }

    /**
     * Build comprehensive dynamic cash management export dataset covering:
     * petty cash openings, purchase & transaction counts, separated expense details,
     * direct payments & direct bills, bank deposits, ledger, and closing tally report.
     */
    public static function buildDynamicExportReport(array $options): array {
        self::ensureSchema();

        $today = date('Y-m-d');
        $startDate = self::normalizeExportDate($options['start_date'] ?? null, $today);
        $endDate   = self::normalizeExportDate($options['end_date'] ?? null, $startDate);
        if ($endDate < $startDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $startDT = $startDate . ' 00:00:00';
        $endDT   = $endDate . ' 23:59:59';

        $concernId = isset($options['concern_id']) && (int)$options['concern_id'] > 0
            ? (int)$options['concern_id']
            : null;
        $shiftId = isset($options['shift_id']) && (int)$options['shift_id'] > 0
            ? (int)$options['shift_id']
            : null;

        $sections = [
            'petty_open'      => !isset($options['include_petty_open']) || !empty($options['include_petty_open']),
            'purchase_counts' => !isset($options['include_purchase_counts']) || !empty($options['include_purchase_counts']),
            'expenses'        => !isset($options['include_expenses']) || !empty($options['include_expenses']),
            'direct_payments' => !isset($options['include_direct_payments']) || !empty($options['include_direct_payments']),
            'ledger_bank'     => !isset($options['include_ledger_bank']) || !empty($options['include_ledger_bank']),
            'tally'           => !isset($options['include_tally']) || !empty($options['include_tally']),
        ];

        $concernName = 'All Concerns';
        if ($concernId) {
            $conRow = Database::fetchOne("SELECT name, code FROM concerns WHERE id = ?", [$concernId]);
            if ($conRow) {
                $concernName = trim(($conRow['name'] ?? '') . (!empty($conRow['code']) ? ' (' . $conRow['code'] . ')' : ''));
            }
        }

        // Resolve optional shift metadata
        $selectedShift = null;
        if ($shiftId) {
            [$scSql, $scParams] = self::concernFilterSql('s.concern_id', $concernId);
            $selectedShift = Database::fetchOne(
                "SELECT s.*, u.full_name AS cashier_name, cb.full_name AS closed_by_name,
                        con.code AS concern_code, con.name AS concern_name
                 FROM shop_shifts s
                 LEFT JOIN users u ON u.id = s.cashier_id
                 LEFT JOIN users cb ON cb.id = s.closed_by
                 LEFT JOIN concerns con ON con.id = COALESCE(s.concern_id, 1)
                 WHERE s.id = ?{$scSql}",
                array_merge([$shiftId], $scParams)
            );
        }

        // 1. Petty Cash Opening & Shift Registers
        [$shConSql, $shConParams] = self::concernFilterSql('s.concern_id', $concernId);
        if ($shiftId) {
            $shiftsSql = "SELECT s.*, u.full_name AS cashier_name, cb.full_name AS closed_by_name,
                                 con.code AS concern_code, con.name AS concern_name
                          FROM shop_shifts s
                          LEFT JOIN users u ON u.id = s.cashier_id
                          LEFT JOIN users cb ON cb.id = s.closed_by
                          LEFT JOIN concerns con ON con.id = COALESCE(s.concern_id, 1)
                          WHERE s.id = ?{$shConSql}
                          ORDER BY s.id ASC";
            $shiftsParams = array_merge([$shiftId], $shConParams);
        } else {
            $shiftsSql = "SELECT s.*, u.full_name AS cashier_name, cb.full_name AS closed_by_name,
                                 con.code AS concern_code, con.name AS concern_name
                          FROM shop_shifts s
                          LEFT JOIN users u ON u.id = s.cashier_id
                          LEFT JOIN users cb ON cb.id = s.closed_by
                          LEFT JOIN concerns con ON con.id = COALESCE(s.concern_id, 1)
                          WHERE ((s.opened_at >= ? AND s.opened_at <= ?) OR (s.status = 'OPEN' AND s.opened_at <= ?))
                          {$shConSql}
                          ORDER BY s.opened_at ASC, s.id ASC";
            $shiftsParams = array_merge([$startDT, $endDT, $endDT], $shConParams);
        }
        $shifts = Database::fetchAll($shiftsSql, $shiftsParams) ?: [];
        foreach ($shifts as &$sh) {
            $sh['open_denom_text']  = self::formatDenominationSummary($sh['opening_denominations'] ?? null);
            $sh['close_denom_text'] = self::formatDenominationSummary($sh['denominations'] ?? null);
        }
        unset($sh);

        // 2. Cash Flow Transactions (Ledger)
        [$cfConSql, $cfConParams] = self::concernFilterSql('c.concern_id', $concernId);
        $cfWhere = $shiftId ? "c.shift_id = ?" : "(c.created_at >= ? AND c.created_at <= ?)";
        $cfParams = $shiftId ? array_merge([$shiftId], $cfConParams) : array_merge([$startDT, $endDT], $cfConParams);

        $ledger = Database::fetchAll(
            "SELECT c.*, u.full_name AS user_name, s.shift_code,
                    con.code AS concern_code, con.name AS concern_name
             FROM cash_flow_transactions c
             LEFT JOIN users u ON u.id = c.created_by
             LEFT JOIN shop_shifts s ON s.id = c.shift_id
             LEFT JOIN concerns con ON con.id = COALESCE(c.concern_id, 1)
             WHERE {$cfWhere}{$cfConSql}
             ORDER BY c.created_at ASC, c.id ASC",
            $cfParams
        ) ?: [];

        $floatOpenings  = [];
        $floatTopups    = [];
        $pettyExpenses  = [];
        $ledgerTotals = [
            'float_open_amount'     => 0.0,
            'float_topup_amount'    => 0.0,
            'float_topup_count'     => 0,
            'sale_inflow_cash'      => 0.0,
            'sale_inflow_cash_cnt'  => 0,
            'sale_inflow_upi'       => 0.0,
            'sale_inflow_upi_cnt'   => 0,
            'sale_inflow_card'      => 0.0,
            'sale_inflow_card_cnt'  => 0,
            'sale_inflow_other'     => 0.0,
            'sale_inflow_other_cnt' => 0,
            'petty_expense_amount'        => 0.0,
            'petty_expense_cash'          => 0.0,
            'petty_expense_digital'       => 0.0,
            'petty_expense_count'         => 0,
            'bank_drop_amount'            => 0.0,
            'bank_drop_count'             => 0,
            'refund_outflow_amount'       => 0.0,
            'refund_outflow_count'        => 0,
        ];

        foreach ($ledger as $tx) {
            $type = strtoupper((string)($tx['transaction_type'] ?? ''));
            $mode = strtoupper((string)($tx['payment_mode'] ?? 'CASH'));
            $amt  = (float)($tx['amount'] ?? 0);

            if ($type === 'FLOAT_OPEN') {
                $floatOpenings[] = $tx;
                $ledgerTotals['float_open_amount'] += $amt;
            } elseif ($type === 'FLOAT_TOPUP') {
                $floatTopups[] = $tx;
                $ledgerTotals['float_topup_amount'] += $amt;
                $ledgerTotals['float_topup_count']++;
            } elseif ($type === 'PETTY_EXPENSE') {
                $pettyExpenses[] = $tx;
                $ledgerTotals['petty_expense_amount'] += $amt;
                if ($mode === 'CASH') {
                    $ledgerTotals['petty_expense_cash'] += $amt;
                } else {
                    $ledgerTotals['petty_expense_digital'] += $amt;
                }
                $ledgerTotals['petty_expense_count']++;
            } elseif ($type === 'BANK_DROP') {
                $ledgerTotals['bank_drop_amount'] += $amt;
                $ledgerTotals['bank_drop_count']++;
            } elseif ($type === 'REFUND_OUTFLOW') {
                $ledgerTotals['refund_outflow_amount'] += $amt;
                $ledgerTotals['refund_outflow_count']++;
            } elseif ($type === 'SALE_INFLOW') {
                if ($mode === 'CASH') {
                    $ledgerTotals['sale_inflow_cash'] += $amt;
                    $ledgerTotals['sale_inflow_cash_cnt']++;
                } elseif ($mode === 'UPI') {
                    $ledgerTotals['sale_inflow_upi'] += $amt;
                    $ledgerTotals['sale_inflow_upi_cnt']++;
                } elseif ($mode === 'CARD') {
                    $ledgerTotals['sale_inflow_card'] += $amt;
                    $ledgerTotals['sale_inflow_card_cnt']++;
                } else {
                    $ledgerTotals['sale_inflow_other'] += $amt;
                    $ledgerTotals['sale_inflow_other_cnt']++;
                }
            }
        }

        // Opening float from shifts (fallback to FLOAT_OPEN ledger rows when no shift row found)
        $shiftOpeningFloatSum = 0.0;
        $shiftExpectedSum     = 0.0;
        $shiftActualSum       = 0.0;
        $shiftClosedCount     = 0;
        $shiftOpenCount       = 0;
        foreach ($shifts as $sh) {
            $shiftOpeningFloatSum += (float)($sh['opening_float'] ?? 0);
            if (($sh['status'] ?? '') === 'OPEN') {
                $shiftOpenCount++;
            } else {
                $shiftClosedCount++;
                $shiftActualSum += (float)($sh['actual_cash'] ?? 0);
            }
            $shiftExpectedSum += (float)($sh['expected_cash'] ?? 0);
        }
        $pettyCashOpenAmount = !empty($shifts) ? $shiftOpeningFloatSum : $ledgerTotals['float_open_amount'];

        // 3. Bank Deposits
        [$bdConSql, $bdConParams] = self::concernFilterSql('b.concern_id', $concernId);
        $bdWhere = $shiftId ? "b.shift_id = ?" : "(b.deposit_date >= ? AND b.deposit_date <= ?)";
        $bdParams = $shiftId ? array_merge([$shiftId], $bdConParams) : array_merge([$startDate, $endDate], $bdConParams);
        $bankDeposits = Database::fetchAll(
            "SELECT b.*, u.full_name AS user_name, s.shift_code,
                    con.code AS concern_code, con.name AS concern_name
             FROM bank_deposits b
             LEFT JOIN users u ON u.id = b.created_by
             LEFT JOIN shop_shifts s ON s.id = b.shift_id
             LEFT JOIN concerns con ON con.id = COALESCE(b.concern_id, 1)
             WHERE {$bdWhere}{$bdConSql}
             ORDER BY b.deposit_date ASC, b.id ASC",
            $bdParams
        ) ?: [];

        $bankDepositTotal = 0.0;
        foreach ($bankDeposits as $bd) {
            $bankDepositTotal += (float)($bd['amount'] ?? 0);
        }

        // 4. Separate Operating / Production Expenses (production_expenses)
        [$peConSql, $peConParams] = self::concernFilterSql('pe.concern_id', $concernId);
        $productionExpenses = Database::fetchAll(
            "SELECT pe.id, pe.expense_number, pe.expense_date, pe.production_unit, pe.category,
                    pe.item_name, pe.item_type, pe.quantity, pe.unit_type, pe.unit_cost,
                    pe.total_cost, pe.paid_amount,
                    GREATEST(0, pe.total_cost - pe.paid_amount) AS pending_amount,
                    pe.payment_status, pe.payment_method, pe.payment_reference,
                    pe.vendor_name, pe.vendor_company, pe.invoice_number, pe.notes, pe.created_at,
                    u.full_name AS user_name, con.code AS concern_code, con.name AS concern_name
             FROM production_expenses pe
             LEFT JOIN users u ON u.id = pe.created_by
             LEFT JOIN concerns con ON con.id = COALESCE(pe.concern_id, 1)
             WHERE pe.expense_date >= ? AND pe.expense_date <= ?{$peConSql}
             ORDER BY pe.expense_date ASC, pe.id ASC",
            array_merge([$startDate, $endDate], $peConParams)
        ) ?: [];

        $prodExpTotals = [
            'count'         => count($productionExpenses),
            'total_cost'    => 0.0,
            'paid_amount'   => 0.0,
            'pending_amount'=> 0.0,
            'cash_paid'     => 0.0,
            'digital_paid'  => 0.0,
        ];
        foreach ($productionExpenses as $pe) {
            $cost = (float)($pe['total_cost'] ?? 0);
            $paid = (float)($pe['paid_amount'] ?? 0);
            $pend = max(0.0, $cost - $paid);
            $pm   = strtoupper((string)($pe['payment_method'] ?? 'CASH'));
            $prodExpTotals['total_cost']     += $cost;
            $prodExpTotals['paid_amount']    += $paid;
            $prodExpTotals['pending_amount'] += $pend;
            if ($pm === 'CASH') {
                $prodExpTotals['cash_paid'] += $paid;
            } else {
                $prodExpTotals['digital_paid'] += $paid;
            }
        }

        // 5. Purchases & Procurement Counts (production_purchases)
        [$ppConSql, $ppConParams] = self::concernFilterSql('pp.concern_id', $concernId);
        $purchaseTypeCounts = Database::fetchAll(
            "SELECT pp.purchase_type,
                    COUNT(*) AS po_count,
                    SUM(CASE WHEN COALESCE(pp.is_inwarded, 0) = 1 THEN 1 ELSE 0 END) AS inwarded_count,
                    COALESCE(SUM(pp.total_amount), 0) AS total_value
             FROM production_purchases pp
             WHERE pp.purchase_date >= ? AND pp.purchase_date <= ?{$ppConSql}
             GROUP BY pp.purchase_type
             ORDER BY po_count DESC",
            array_merge([$startDate, $endDate], $ppConParams)
        ) ?: [];

        $purchaseRows = Database::fetchAll(
            "SELECT pp.id, pp.purchase_number, pp.purchase_type, pp.purchase_date,
                    pp.invoice_number, pp.grn_number, pp.total_amount, pp.is_inwarded,
                    pp.accounts_status,
                    COALESCE(s.company_name, s.name, 'Direct Supplier') AS supplier_name,
                    con.code AS concern_code, con.name AS concern_name,
                    COALESCE(ppi_agg.total_qty, 0) AS total_qty
             FROM production_purchases pp
             LEFT JOIN sellers s ON s.id = pp.seller_id
             LEFT JOIN concerns con ON con.id = COALESCE(pp.concern_id, 1)
             LEFT JOIN (
                 SELECT purchase_id, COALESCE(SUM(quantity), 0) AS total_qty
                 FROM production_purchase_items
                 GROUP BY purchase_id
             ) ppi_agg ON ppi_agg.purchase_id = pp.id
             WHERE pp.purchase_date >= ? AND pp.purchase_date <= ?{$ppConSql}
             ORDER BY pp.purchase_date ASC, pp.id ASC",
            array_merge([$startDate, $endDate], $ppConParams)
        ) ?: [];

        $totalPurchaseCount = 0;
        $totalPurchaseInwarded = 0;
        $totalPurchaseValue = 0.0;
        foreach ($purchaseTypeCounts as $pt) {
            $totalPurchaseCount    += (int)($pt['po_count'] ?? 0);
            $totalPurchaseInwarded += (int)($pt['inwarded_count'] ?? 0);
            $totalPurchaseValue    += (float)($pt['total_value'] ?? 0);
        }

        // 6. POS Bills & Direct Bills / Direct Payments (production_bills)
        [$pbConSql, $pbConParams] = self::concernFilterSql('pb.concern_id', $concernId);
        $allBills = Database::fetchAll(
            "SELECT pb.id, pb.bill_number, pb.bill_date, pb.buyer_type,
                    COALESCE(NULLIF(pb.customer_name, ''), NULLIF(pb.company_name, ''), 'Walk-in Customer') AS party_name,
                    pb.customer_phone, pb.payment_method, pb.is_direct_bill, pb.is_exchange_bill,
                    pb.payment_status, pb.paid_amount, pb.remaining_amount,
                    pb.cash_amount, pb.upi_amount, pb.upi_reference,
                    pb.coupon_discount_amount, pb.exchange_credit_amount,
                    pb.subtotal, pb.tax_amount, pb.total_amount, pb.created_at,
                    u.full_name AS created_by_name, con.code AS concern_code, con.name AS concern_name
             FROM production_bills pb
             LEFT JOIN users u ON u.id = pb.created_by
             LEFT JOIN concerns con ON con.id = COALESCE(pb.concern_id, 1)
             WHERE pb.bill_date >= ? AND pb.bill_date <= ?{$pbConSql}
             ORDER BY pb.bill_date ASC, pb.id ASC",
            array_merge([$startDate, $endDate], $pbConParams)
        ) ?: [];

        $directBills = [];
        $billingSummary = [
            'normal_count'        => 0,
            'normal_total'        => 0.0,
            'normal_paid'         => 0.0,
            'exchange_count'      => 0,
            'exchange_total'      => 0.0,
            'direct_count'        => 0,
            'direct_total'        => 0.0,
            'direct_paid'         => 0.0,
            'direct_pending'      => 0.0,
            'direct_cash_paid'    => 0.0,
            'direct_digital_paid' => 0.0,
            'all_cash_paid'       => 0.0,
            'all_digital_paid'    => 0.0,
            'all_pending'         => 0.0,
            'by_payment_method'   => [],
        ];

        foreach ($allBills as $b) {
            $isDirect   = !empty($b['is_direct_bill']);
            $isExchange = !empty($b['is_exchange_bill']);
            $method     = strtoupper(trim((string)($b['payment_method'] ?? 'CASH'))) ?: 'CASH';
            $totalAmt   = (float)($b['total_amount'] ?? 0);
            $paidAmt    = (float)($b['paid_amount'] ?? 0);
            $remAmt     = (float)($b['remaining_amount'] ?? 0);
            $cashPart   = (float)($b['cash_amount'] ?? 0);
            $upiPart    = (float)($b['upi_amount'] ?? 0);

            // Reconstruct cash/digital breakdown when cash_amount/upi_amount were not split-stored
            if ($cashPart <= 0 && $upiPart <= 0 && $paidAmt > 0) {
                if ($method === 'CASH') {
                    $cashPart = $paidAmt;
                } else {
                    $upiPart = $paidAmt;
                }
            }

            if (!isset($billingSummary['by_payment_method'][$method])) {
                $billingSummary['by_payment_method'][$method] = [
                    'count' => 0, 'total' => 0.0, 'paid' => 0.0, 'cash' => 0.0, 'digital' => 0.0, 'pending' => 0.0
                ];
            }
            $billingSummary['by_payment_method'][$method]['count']++;
            $billingSummary['by_payment_method'][$method]['total']   += $totalAmt;
            $billingSummary['by_payment_method'][$method]['paid']    += $paidAmt;
            $billingSummary['by_payment_method'][$method]['cash']    += $cashPart;
            $billingSummary['by_payment_method'][$method]['digital'] += $upiPart;
            $billingSummary['by_payment_method'][$method]['pending'] += $remAmt;

            $billingSummary['all_cash_paid']    += $cashPart;
            $billingSummary['all_digital_paid'] += $upiPart;
            $billingSummary['all_pending']      += $remAmt;

            if ($isDirect) {
                $b['computed_cash']    = $cashPart;
                $b['computed_digital'] = $upiPart;
                $directBills[] = $b;
                $billingSummary['direct_count']++;
                $billingSummary['direct_total']        += $totalAmt;
                $billingSummary['direct_paid']         += $paidAmt;
                $billingSummary['direct_pending']      += $remAmt;
                $billingSummary['direct_cash_paid']    += $cashPart;
                $billingSummary['direct_digital_paid'] += $upiPart;
            } elseif ($isExchange) {
                $billingSummary['exchange_count']++;
                $billingSummary['exchange_total'] += $totalAmt;
            } else {
                $billingSummary['normal_count']++;
                $billingSummary['normal_total'] += $totalAmt;
                $billingSummary['normal_paid']  += $paidAmt;
            }
        }

        // 7. Customer Returns & Refunds (production_returns)
        [$prConSql, $prConParams] = self::concernFilterSql('pr.concern_id', $concernId);
        $returnsRow = Database::fetchOne(
            "SELECT COUNT(*) AS ret_count,
                    COALESCE(SUM(pr.total_returned_qty), 0) AS ret_qty,
                    COALESCE(SUM(pr.net_amount), 0) AS ret_total,
                    COALESCE(SUM(CASE WHEN UPPER(COALESCE(pr.refund_mode, '')) = 'CASH' THEN pr.net_amount ELSE 0 END), 0) AS cash_refunds
             FROM production_returns pr
             WHERE pr.created_at >= ? AND pr.created_at <= ?{$prConSql}",
            array_merge([$startDT, $endDT], $prConParams)
        ) ?: [];

        // 8. Build Normalized Count Summary Table Rows ("Each & Every Purchase / Transaction Count")
        $countRows = [
            [
                'category' => 'Petty Cash & Shift Openings',
                'metric'   => 'Shifts Opened / Active',
                'count'    => count($shifts),
                'amount'   => $pettyCashOpenAmount,
                'note'     => "Open: {$shiftOpenCount}, Closed: {$shiftClosedCount}",
            ],
            [
                'category' => 'Petty Cash & Shift Openings',
                'metric'   => 'Petty Cash Float Top-Ups',
                'count'    => $ledgerTotals['float_topup_count'],
                'amount'   => $ledgerTotals['float_topup_amount'],
                'note'     => 'Cash injections into drawer',
            ],
            [
                'category' => 'Purchases (Procurement)',
                'metric'   => 'Total Material & Product Purchases',
                'count'    => $totalPurchaseCount,
                'amount'   => $totalPurchaseValue,
                'note'     => "Inwarded POs: {$totalPurchaseInwarded} / {$totalPurchaseCount}",
            ],
        ];
        foreach ($purchaseTypeCounts as $pt) {
            $typeLabel = ucwords(strtolower(str_replace('_', ' ', (string)($pt['purchase_type'] ?? 'OTHER'))));
            $countRows[] = [
                'category' => 'Purchases (By Type)',
                'metric'   => "Purchase - {$typeLabel}",
                'count'    => (int)($pt['po_count'] ?? 0),
                'amount'   => (float)($pt['total_value'] ?? 0),
                'note'     => 'Inwarded: ' . (int)($pt['inwarded_count'] ?? 0),
            ];
        }
        $countRows[] = [
            'category' => 'Sales & Direct Payments',
            'metric'   => 'Normal POS Bills',
            'count'    => $billingSummary['normal_count'],
            'amount'   => $billingSummary['normal_total'],
            'note'     => 'Collected: ' . number_format($billingSummary['normal_paid'], 2, '.', ','),
        ];
        $countRows[] = [
            'category' => 'Sales & Direct Payments',
            'metric'   => 'Direct Bills / Direct Payments',
            'count'    => $billingSummary['direct_count'],
            'amount'   => $billingSummary['direct_total'],
            'note'     => 'Cash: ' . number_format($billingSummary['direct_cash_paid'], 2, '.', ',') . ' | Digital: ' . number_format($billingSummary['direct_digital_paid'], 2, '.', ','),
        ];
        $countRows[] = [
            'category' => 'Sales & Direct Payments',
            'metric'   => 'Exchange Bills',
            'count'    => $billingSummary['exchange_count'],
            'amount'   => $billingSummary['exchange_total'],
            'note'     => 'Replacement / exchange invoices',
        ];
        $countRows[] = [
            'category' => 'Returns & Refunds',
            'metric'   => 'Customer Returns / Refunds',
            'count'    => (int)($returnsRow['ret_count'] ?? 0),
            'amount'   => (float)($returnsRow['ret_total'] ?? 0),
            'note'     => 'Cash refunds: ' . number_format((float)($returnsRow['cash_refunds'] ?? 0), 2, '.', ',') . ' (' . (int)($returnsRow['ret_qty'] ?? 0) . ' pcs)',
        ];
        $countRows[] = [
            'category' => 'Expenses (Separate)',
            'metric'   => 'Petty Cash Drawer Expenses',
            'count'    => $ledgerTotals['petty_expense_count'],
            'amount'   => $ledgerTotals['petty_expense_amount'],
            'note'     => 'Paid directly from till / petty cash',
        ];
        $countRows[] = [
            'category' => 'Expenses (Separate)',
            'metric'   => 'Production & Operating Expenses',
            'count'    => $prodExpTotals['count'],
            'amount'   => $prodExpTotals['total_cost'],
            'note'     => 'Paid: ' . number_format($prodExpTotals['paid_amount'], 2, '.', ',') . ' | Pending: ' . number_format($prodExpTotals['pending_amount'], 2, '.', ','),
        ];
        $countRows[] = [
            'category' => 'Banking & Ledger',
            'metric'   => 'Bank Cash Deposits (Drops)',
            'count'    => count($bankDeposits),
            'amount'   => $bankDepositTotal,
            'note'     => 'Cash deposited to bank',
        ];
        $countRows[] = [
            'category' => 'Banking & Ledger',
            'metric'   => 'Cash Flow Ledger Entries',
            'count'    => count($ledger),
            'amount'   => $ledgerTotals['sale_inflow_cash'] + $ledgerTotals['sale_inflow_upi'] + $ledgerTotals['sale_inflow_card'],
            'note'     => 'Cash + Digital register inflow total',
        ];

        // Deduplicate synced production_expenses (reference_number = expense_number) from manual petty cash expenses
        $prodExpNumberSet = [];
        foreach ($productionExpenses as $pe) {
            $expNoKey = strtoupper(trim((string)($pe['expense_number'] ?? '')));
            if ($expNoKey !== '') {
                $prodExpNumberSet[$expNoKey] = true;
            }
        }
        $pettyManualAmount = 0.0;
        $pettyManualCount  = 0;
        $pettyManualExpenses = [];
        foreach ($pettyExpenses as $px) {
            $refKey = strtoupper(trim((string)($px['reference_number'] ?? '')));
            if ($refKey === '' || !isset($prodExpNumberSet[$refKey])) {
                $pettyManualExpenses[] = $px;
                $pettyManualAmount += (float)($px['amount'] ?? 0);
                $pettyManualCount++;
            }
        }

        // Exports show only petty cash transactions; keep synced production outflows
        // in the ledger calculations above so drawer reconciliation remains accurate.
        $exportLedger = array_values(array_filter($ledger, static function (array $tx) use ($prodExpNumberSet): bool {
            $refKey = strtoupper(trim((string)($tx['reference_number'] ?? '')));
            return strtoupper((string)($tx['transaction_type'] ?? '')) !== 'PETTY_EXPENSE'
                || $refKey === ''
                || !isset($prodExpNumberSet[$refKey]);
        }));
        foreach ($countRows as &$countRow) {
            if (($countRow['metric'] ?? '') === 'Petty Cash Drawer Expenses') {
                $countRow['count'] = $pettyManualCount;
                $countRow['amount'] = $pettyManualAmount;
            } elseif (($countRow['metric'] ?? '') === 'Cash Flow Ledger Entries') {
                $countRow['count'] = count($exportLedger);
            }
        }
        unset($countRow);

        // 9. Build Direct Operating Expense Payments list (paid via Cash/UPI/Bank directly)
        $directOperatingPayments = array_values(array_filter(
            $productionExpenses,
            static fn(array $pe): bool => (float)($pe['paid_amount'] ?? 0) > 0
        ));

        // 10. Closing Tally Report Calculations (placed LAST in Excel & PDF)
        $drawerInflowCash = $pettyCashOpenAmount
            + $ledgerTotals['sale_inflow_cash']
            + $ledgerTotals['float_topup_amount'];
        $drawerOutflowCash = $ledgerTotals['petty_expense_cash']
            + $ledgerTotals['bank_drop_amount']
            + $ledgerTotals['refund_outflow_amount'];
        $expectedDrawerTill = $drawerInflowCash - $drawerOutflowCash;

        $digitalTotal = $ledgerTotals['sale_inflow_upi'] + $ledgerTotals['sale_inflow_card'] + $ledgerTotals['sale_inflow_other'];
        $directPaymentsTotalCollected = $billingSummary['direct_paid'];
        $directPaymentsTotalPaidOut   = $pettyManualAmount;
        $actualCountedTotal = $shiftClosedCount > 0 ? $shiftActualSum : null;
        $shiftVarianceTotal = ($shiftClosedCount > 0 && $actualCountedTotal !== null)
            ? ($actualCountedTotal - $shiftExpectedSum)
            : null;

        $tally = [
            'petty_cash_open'                => $pettyCashOpenAmount,
            'float_topups'                   => $ledgerTotals['float_topup_amount'],
            'ledger_cash_sales'              => $ledgerTotals['sale_inflow_cash'],
            'ledger_upi_sales'               => $ledgerTotals['sale_inflow_upi'],
            'ledger_card_sales'              => $ledgerTotals['sale_inflow_card'],
            'ledger_digital_total'           => $digitalTotal,
            'drawer_total_cash_available'    => $drawerInflowCash,
            'petty_expenses_total'           => $ledgerTotals['petty_expense_cash'],
            'petty_expenses_all_ledger'      => $ledgerTotals['petty_expense_amount'],
            'petty_expenses_manual_only'     => $pettyManualAmount,
            'production_expenses_total'      => $prodExpTotals['total_cost'],
            'production_expenses_paid'       => $prodExpTotals['paid_amount'],
            'production_expenses_cash_paid'  => $prodExpTotals['cash_paid'],
            'production_expenses_digital_paid'=> $prodExpTotals['digital_paid'],
            'production_expenses_pending'    => $prodExpTotals['pending_amount'],
            'combined_expenses_total'        => $pettyManualAmount + $prodExpTotals['total_cost'],
            'cash_refunds_ledger'            => $ledgerTotals['refund_outflow_amount'],
            'bank_deposits_total'            => $bankDepositTotal,
            'bank_drops_ledger'              => $ledgerTotals['bank_drop_amount'],
            'expected_drawer_till'           => $expectedDrawerTill,
            'actual_counted_cash'            => $actualCountedTotal,
            'shift_expected_sum'             => $shiftExpectedSum,
            'shift_variance_total'           => $shiftVarianceTotal,
            'direct_bills_count'             => $billingSummary['direct_count'],
            'direct_bills_total'             => $billingSummary['direct_total'],
            'direct_bills_paid'              => $directPaymentsTotalCollected,
            'direct_bills_cash'              => $billingSummary['direct_cash_paid'],
            'direct_bills_digital'           => $billingSummary['direct_digital_paid'],
            'direct_bills_pending'           => $billingSummary['direct_pending'],
            'direct_expense_outflows_paid'   => $directPaymentsTotalPaidOut,
            'purchases_count'                => $totalPurchaseCount,
            'purchases_total'                => $totalPurchaseValue,
            'bills_total_count'              => count($allBills),
            'bills_all_cash_paid'            => $billingSummary['all_cash_paid'],
            'bills_all_digital_paid'         => $billingSummary['all_digital_paid'],
            'bills_all_pending'              => $billingSummary['all_pending'],
            'returns_count'                  => (int)($returnsRow['ret_count'] ?? 0),
            'returns_total'                  => (float)($returnsRow['ret_total'] ?? 0),
            'net_cash_movement'              => ($ledgerTotals['sale_inflow_cash'] + $ledgerTotals['float_topup_amount']) - ($ledgerTotals['petty_expense_cash'] + $ledgerTotals['bank_drop_amount'] + $ledgerTotals['refund_outflow_amount']),
            'grand_gross_collections'        => $ledgerTotals['sale_inflow_cash'] + $digitalTotal,
        ];

        return [
            'meta' => [
                'start_date'    => $startDate,
                'end_date'      => $endDate,
                'concern_id'    => $concernId,
                'concern_name'  => $concernName,
                'shift_id'      => $shiftId,
                'shift_code'    => $selectedShift['shift_code'] ?? null,
                'generated_at'  => date('d M Y, h:i A'),
                'generated_by'  => (string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User'),
                'sections'      => $sections,
            ],
            'shifts'                    => $shifts,
            'float_openings'            => $floatOpenings,
            'float_topups'              => $floatTopups,
            'count_rows'                => $countRows,
            'purchase_type_counts'      => $purchaseTypeCounts,
            'purchase_rows'             => $purchaseRows,
            'billing_summary'           => $billingSummary,
            'petty_expenses'            => $pettyExpenses,
            'petty_manual_expenses'     => $pettyManualExpenses,
            'production_expenses'       => $productionExpenses,
            'prod_expense_totals'       => $prodExpTotals,
            'direct_bills'              => $directBills,
            'direct_operating_payments' => $directOperatingPayments,
            'bank_deposits'             => $bankDeposits,
            'ledger'                    => $exportLedger,
            'ledger_totals'             => $ledgerTotals,
            'tally'                     => $tally,
        ];
    }
}
