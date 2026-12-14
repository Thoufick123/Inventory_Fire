<?php
/**
 * Response Helper
 * Handles view rendering, JSON responses, and redirects.
 */

class Response {
    /**
     * Render a view within the main layout.
     */
    public static function view(string $template, array $data = [], ?string $layout = 'main'): void {
        // Make data available as variables
        extract($data);
        
        // Capture the content
        ob_start();
        $normalizedTemplate = $template;
        if (str_starts_with($normalizedTemplate, 'production.')) {
            $normalizedTemplate = 'allmodules.' . substr($normalizedTemplate, 11);
        }
        $viewPath = __DIR__ . '/../../views/' . str_replace('.', '/', $normalizedTemplate) . '.php';
        if (!file_exists($viewPath)) {
            $fallbackPath = __DIR__ . '/../../views/' . str_replace('.', '/', $template) . '.php';
            if (file_exists($fallbackPath)) {
                $viewPath = $fallbackPath;
            } else {
                ob_end_clean();
                self::error(404, "View not found: $template");
                return;
            }
        }
        require $viewPath;
        $content = ob_get_clean();
        
        // Render within layout
        if ($layout) {
            $layoutPath = __DIR__ . '/../../views/layouts/' . $layout . '.php';
            if (file_exists($layoutPath)) {
                require $layoutPath;
            } else {
                echo $content;
            }
        } else {
            echo $content;
        }
    }

    /**
     * Render a view without layout (for POS, print pages, etc.)
     */
    public static function viewOnly(string $template, array $data = []): void {
        self::view($template, $data, null);
    }

    /**
     * Alias for viewOnly.
     */
    public static function rawView(string $template, array $data = []): void {
        self::view($template, $data, null);
    }

    /**
     * Send a JSON response.
     */
    public static function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * JSON success response.
     */
    public static function jsonSuccess(string $message, array $data = [], int $statusCode = 200): void {
        self::json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $statusCode);
    }

    /**
     * JSON error response.
     */
    public static function jsonError(string $message, array|int $errors = [], int $statusCode = 400): void {
        if (is_int($errors)) {
            $statusCode = $errors;
            $errors = [];
        }
        self::json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $statusCode);
    }

    /**
     * Redirect to a URL.
     */
    public static function redirect(string $url, ?string $flashType = null, ?string $flashMessage = null): void {
        if ($flashType && $flashMessage) {
            Session::flash($flashType, $flashMessage);
        }
        if (str_starts_with($url, 'production/')) {
            $url = 'allmodules/' . substr($url, 11);
        }
        $targetUrl = (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) ? $url : url($url);
        header("Location: $targetUrl");
        exit;
    }

    /**
     * Redirect with an error flash message.
     */
    public static function redirectWithError(string $url, string $message): void {
        self::redirect($url, 'error', $message);
    }

    /**
     * Redirect with a success flash message.
     */
    public static function redirectWithSuccess(string $url, string $message): void {
        self::redirect($url, 'success', $message);
    }

    /**
     * Redirect back to the previous page.
     */
    public static function back(?string $flashType = null, ?string $flashMessage = null): void {
        $referer = $_SERVER['HTTP_REFERER'] ?? url('/');
        self::redirect($referer, $flashType, $flashMessage);
    }

    /**
     * Show an error page.
     */
    public static function error(int $code, string $message = ''): void {
        error_log("Response::error called with code $code and message: $message");
        http_response_code($code);
        $data = ['errorCode' => $code, 'errorMessage' => $message];
        $errorView = __DIR__ . '/../../views/errors/' . $code . '.php';
        if (file_exists($errorView)) {
            extract($data);
            require $errorView;
        } else {
            echo "<h1>Error $code</h1><p>" . htmlspecialchars($message) . "</p>";
        }
        exit;
    }
}

/**
 * Generate application URL.
 */
function url(string $path = ''): string {
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    $configuredUrl = env('APP_URL', '');
    if (!empty($_SERVER['HTTP_HOST'])) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on')
            ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        
        // Dynamically detect the base path from the current request
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if (str_ends_with($scriptDir, '/public')) {
            $scriptDir = substr($scriptDir, 0, -strlen('/public'));
        }

        $configuredHost = parse_url($configuredUrl, PHP_URL_HOST);
        $isSameHost = empty($configuredHost) || strtolower($configuredHost) === strtolower($host);

        if (!empty($scriptDir) && $scriptDir !== '/') {
            $pathPrefix = $scriptDir;
        } elseif ($isSameHost && !empty($configuredUrl)) {
            $pathPrefix = parse_url($configuredUrl, PHP_URL_PATH) ?? '';
            if (empty($pathPrefix) || $pathPrefix === '/') {
                $pathPrefix = '';
            }
        } else {
            $pathPrefix = '';
        }
        $baseUrl = $protocol . '://' . $host . rtrim($pathPrefix, '/');
    } else {
        $baseUrl = !empty($configuredUrl) ? rtrim($configuredUrl, '/') : 'http://localhost';
    }
    $cleanPath = ltrim($path, '/');
    if (str_starts_with($cleanPath, 'production/')) {
        $cleanPath = 'allmodules/' . substr($cleanPath, 11);
    } elseif (str_starts_with($cleanPath, 'api/production/')) {
        $cleanPath = 'api/allmodules/' . substr($cleanPath, 15);
    }
    if (str_starts_with($cleanPath, 'uploads/')) {
        $cleanPath = 'public/' . $cleanPath;
    }
    return rtrim($baseUrl, '/') . ($cleanPath !== '' ? '/' . $cleanPath : '');
}


/**
 * CSRF field global helper.
 */
function csrf_field(): string {
    require_once BASE_PATH . '/app/Helpers/CSRF.php';
    return CSRF::field();
}

/**
 * CSRF field global helper (camelCase alias).
 */
function csrfField(): string {
    return csrf_field();
}

/**
 * CSRF token name global helper.
 */
function csrf_token(): string {
    return '_csrf_token';
}

/**
 * CSRF token name global helper (camelCase alias).
 */
function csrfToken(): string {
    return csrf_token();
}

/**
 * CSRF token value / hash global helper.
 */
function csrf_hash(): string {
    require_once BASE_PATH . '/app/Helpers/CSRF.php';
    return CSRF::token();
}

/**
 * CSRF token value / hash global helper (camelCase alias).
 */
function csrfHash(): string {
    return csrf_hash();
}

/**
 * Generate uploaded file URL.
 */
function uploadUrl(?string $path = ''): string {
    if (empty($path)) return '';
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        // Automatically deliver Cloudinary image-uploaded PDFs as .jpg to prevent 401 ACL Deny errors
        if (str_contains($path, 'res.cloudinary.com') && str_contains($path, '/image/upload/') && preg_match('/\.pdf($|\?)/i', $path)) {
            return preg_replace('/\.pdf($|\?)/i', '.jpg$1', $path);
        }
        return $path;
    }
    $cleanPath = ltrim($path, '/');
    if (!str_starts_with($cleanPath, 'public/')) {
        $cleanPath = 'public/' . $cleanPath;
    }
    return url($cleanPath);
}

/**
 * Generate safe document view URL (alias for uploadUrl).
 */
function documentViewUrl(?string $path = ''): string {
    return uploadUrl($path);
}

/**
 * Generate force-download URL for an uploaded file or external resource.
 * If Cloudinary, injects fl_attachment transformation with custom filename to trigger direct browser download.
 */
function downloadUrl(?string $path = '', string $filename = ''): string {
    if (empty($path)) return '';
    if (str_contains($path, 'res.cloudinary.com')) {
        $param = 'fl_attachment';
        if (!empty($filename)) {
            $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', pathinfo($filename, PATHINFO_FILENAME));
            if ($safeName) {
                $param .= ':' . $safeName;
            }
        }
        if (str_contains($path, '/image/upload/') && preg_match('/\.pdf($|\?)/i', $path)) {
            $path = preg_replace('/\.pdf($|\?)/i', '.jpg$1', $path);
        }
        if (str_contains($path, '/upload/')) {
            return str_replace('/upload/', '/upload/' . $param . '/', $path);
        }
    }
    return uploadUrl($path);
}

/**
 * Generate asset URL.
 */
function asset(string $path): string {
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Escape HTML output to prevent XSS.
 */
function e(mixed $value): string {
    if (is_array($value)) {
        return htmlspecialchars(implode(', ', array_map(fn($v) => is_array($v) ? json_encode($v) : (string)$v, $value)), ENT_QUOTES, 'UTF-8');
    }
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format a numeric amount using Indian numbering grouping (e.g. 1,00,000)
 * and omit trailing .00 on whole numbers while keeping non-zero decimals (e.g. 10.98).
 */
function formatINR(float|int|string $amount, int $decimals = 2, bool $stripWholeZero = true): string {
    $num = (float)$amount;
    if (!is_finite($num)) {
        return '0';
    }
    $neg = $num < 0 ? '-' : '';
    $fixed = number_format(abs($num), $decimals, '.', '');
    $parts = explode('.', $fixed, 2);
    $intPart = $parts[0];
    $decPart = $parts[1] ?? '';

    if (strlen($intPart) > 3) {
        $lastThree = substr($intPart, -3);
        $rest = substr($intPart, 0, -3);
        $grouped = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $lastThree;
    } else {
        $grouped = $intPart;
    }

    if ($decimals > 0 && $decPart !== '') {
        if ($stripWholeZero && (int)$decPart === 0) {
            return $neg . $grouped;
        }
        return $neg . $grouped . '.' . $decPart;
    }

    return $neg . $grouped;
}

/**
 * Format currency in INR (Indian grouping, no .00 on whole numbers).
 */
function formatCurrency(float|int|string $amount): string {
    $num = (float)$amount;
    if (!is_finite($num)) {
        return '₹0';
    }
    return ($num < 0 ? '-₹' : '₹') . formatINR(abs($num));
}

/**
 * Format a decimal number without trailing .00 on whole numbers.
 */
function formatCleanNumber(float|int|string $value, int $decimals = 2): string {
    $num = (float)$value;
    if (!is_finite($num)) {
        return '0';
    }
    $formatted = number_format($num, $decimals);
    return preg_replace('/\.0+$/', '', $formatted);
}

/**
 * Format date for display.
 */
function formatDate(?string $date, string $format = 'd M Y'): string {
    if (!$date) return '-';
    return date($format, strtotime($date));
}

/**
 * Format datetime for display.
 */
function formatDateTime(?string $datetime, string $format = 'd M Y h:i A'): string {
    if (!$datetime) return '-';
    return date($format, strtotime($datetime));
}

/**
 * Format a UTC datetime using the configured application timezone.
 */
function formatUtcDateTime(?string $datetime, string $format = 'd M Y h:i A'): string {
    if (!$datetime) return '-';

    $applicationTimezone = function_exists('env')
        ? (string)env('APP_TIMEZONE', 'Asia/Kolkata')
        : date_default_timezone_get();
    $utcDateTime = new DateTimeImmutable($datetime, new DateTimeZone('UTC'));
    return $utcDateTime
        ->setTimezone(new DateTimeZone($applicationTimezone))
        ->format($format);
}

/**
 * Normalize a date input string (YYYY-MM-DD or YYYY-MM) to YYYY-MM-DD, or null when blank.
 */
function normalizeDateInput(?string $value): ?string {
    $raw = trim((string)($value ?? ''));
    if ($raw === '' || $raw === '0000-00-00') {
        return null;
    }
    if (preg_match('/^(\d{4})-(\d{2})$/', $raw, $m)) {
        $raw = $m[1] . '-' . $m[2] . '-01';
    }
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
        return null;
    }
    if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return null;
    }
    return $raw;
}

/**
 * Validate and normalize purchased & expiry date pair; ensures expiry >= purchased when both set.
 * @return array{0: ?string, 1: ?string}
 */
function validatePurchasedExpiryDates(?string $purchasedRaw, ?string $expiryRaw): array {
    $purStr = trim((string)($purchasedRaw ?? ''));
    $expStr = trim((string)($expiryRaw ?? ''));

    $pur = $purStr !== '' ? normalizeDateInput($purStr) : null;
    if ($purStr !== '' && $pur === null) {
        throw new InvalidArgumentException('Purchased Date must be a valid date (YYYY-MM-DD).');
    }

    $exp = $expStr !== '' ? normalizeDateInput($expStr) : null;
    if ($expStr !== '' && $exp === null) {
        throw new InvalidArgumentException('Expiry Date must be a valid date (YYYY-MM-DD).');
    }

    if ($pur !== null && $exp !== null && $exp < $pur) {
        throw new InvalidArgumentException('Expiry Date cannot be earlier than Purchased Date.');
    }

    return [$pur, $exp];
}

/**
 * Format a date as alphabet + 2-digit year code (e.g., Dec 2026 -> L26, A=Jan..L=Dec).
 */
function formatAlphaNumMonthYear(?string $date): string {
    $norm = normalizeDateInput($date);
    if ($norm === null) {
        $raw = trim((string)($date ?? ''));
        if ($raw === '' || $raw === '0000-00-00' || $raw === '0000-00-00 00:00:00') {
            return '';
        }
        $ts = strtotime($raw);
        if ($ts === false) {
            return '';
        }
        $monthIndex = (int)date('n', $ts) - 1;
        $yearShort = date('y', $ts);
    } else {
        $parts = explode('-', $norm);
        $monthIndex = (int)($parts[1] ?? 0) - 1;
        $yearShort = substr((string)($parts[0] ?? ''), -2);
    }
    $monthLetters = 'ABCDEFGHIJKL';
    $letter = $monthLetters[$monthIndex] ?? '';
    return ($letter !== '' && $yearShort !== '') ? ($letter . $yearShort) : '';
}

/**
 * Format a date as Month/Year only (MM/YYYY).
 */
function formatMonthYear(?string $date): string {
    $norm = normalizeDateInput($date);
    if ($norm === null) {
        $raw = trim((string)($date ?? ''));
        if ($raw === '') {
            return '';
        }
        $ts = strtotime($raw);
        return $ts ? date('m/Y', $ts) : '';
    }
    $parts = explode('-', $norm);
    return ($parts[1] ?? '') . '/' . ($parts[0] ?? '');
}

/**
 * Format compact Month/Year sticker date caption placed above price on QR labels.
 * Shows Purchased Month/Year in alphabet+number format (e.g. L26; expiry date excluded from printed QR stickers).
 */
function formatQrStickerDateLine(?string $purchasedDate, ?string $expiryDate = null, string $purLabel = 'Pur', string $expLabel = 'Exp'): string {
    return formatStockLotDateLine($purchasedDate, $expiryDate, $purLabel, $expLabel);
}

/**
 * Format full lot date line (Purchased in alphabet+number e.g. Pur: L26, plus optional Expiry MM/YYYY) for stock lot & POS displays.
 */
function formatStockLotDateLine(?string $purchasedDate, ?string $expiryDate, string $purLabel = 'Pur', string $expLabel = 'Exp'): string {
    $p = formatAlphaNumMonthYear($purchasedDate);
    $e = formatAlphaNumMonthYear($expiryDate);
    $chunks = [];
    if ($p !== '') {
        $chunks[] = $purLabel . ': ' . $p;
    }
    if ($e !== '') {
        $chunks[] = $expLabel . ': ' . $e;
    }
    return implode(' | ', $chunks);
}

/**
 * Check if current user is an Admin or Super Admin.
 */
function isAdmin(): bool {
    $user = Session::user();
    if (empty($user)) {
        return false;
    }
    $roleSlug = strtolower($user['role_slug'] ?? '');
    $roleId = (int)($user['role_id'] ?? 0);
    return $roleId === 1 || in_array($roleSlug, ['super_admin', 'admin', 'administrator', 'system_admin'], true);
}

/**
 * Map permission areas to their concern-level module entitlement.
 */
function concernModuleForPermission(string $module): ?string {
    static $moduleMap = [
        'production' => 'production',
        'catalog' => 'production',
        'variants' => 'production',
        'purchased_stock' => 'production',
        'qr_generation' => 'production',
        'programs' => 'production',
        'cutting' => 'production',
        'stitching' => 'production',
        'stitching_wastage' => 'production',
        'qc' => 'production',
        'damages' => 'production',
        'wastage' => 'production',
        'purchases' => 'purchases',
        'sellers' => 'purchases',
        'production_purchases' => 'purchases',
        'production_purchase_mapping' => 'purchases',
        'inventory' => 'warehouse',
        'inward' => 'warehouse',
        'batches' => 'warehouse',
        'outward' => 'warehouse',
        'production_stock_requests' => 'warehouse',
        'retail_pos' => 'retail_pos',
        'production_billing' => 'retail_pos',
        'coupons' => 'retail_pos',
        'returns' => 'returns',
        'production_returns' => 'returns',
        'expenses' => 'expenses',
        'production_expenses' => 'expenses',
        'assets' => 'assets',
        'asset_register' => 'assets',
        'asset_maintenance' => 'assets',
        'reports_production' => 'production',
        'digital_sales' => 'digital_sales',
        'cash_flow' => 'production',
        'production_hsn' => 'production',
        'hsn_config' => 'production',
        'reminders' => 'production',
    ];

    return $moduleMap[$module] ?? null;
}

/**
 * Get the union of effective permission keys for active non-super-admin staff
 * assigned to a concern. Returns null if no staff are assigned to that concern.
 */
function getConcernStaffPermissions(int $concernId): ?array {
    static $cache = [];
    if (array_key_exists($concernId, $cache)) {
        return $cache[$concernId];
    }

    if (!class_exists('Database')) {
        $cache[$concernId] = null;
        return null;
    }

    $staffRows = Database::fetchAll(
        "SELECT DISTINCT u.id
         FROM users u
         LEFT JOIN user_concerns uc ON uc.user_id = u.id
         WHERE u.is_active = 1
           AND u.role_id != 1
           AND (u.default_concern_id = ? OR uc.concern_id = ?)",
        [$concernId, $concernId]
    );

    if (empty($staffRows)) {
        $cache[$concernId] = null;
        return null;
    }

    if (!class_exists('User')) {
        $userModelPath = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/app/Models/User.php';
        if (file_exists($userModelPath)) {
            require_once $userModelPath;
        }
    }

    $merged = [];
    if (class_exists('User')) {
        foreach ($staffRows as $row) {
            $perms = User::getPermissions((int)$row['id'], $concernId);
            if (!empty($perms)) {
                $merged = array_merge($merged, $perms);
            }
        }
    }

    $cache[$concernId] = array_values(array_unique($merged));
    return $cache[$concernId];
}

/**
 * Check if current user has a specific permission.
 * Supports both hasPermission('module.action') and hasPermission('module', 'action')
 */
function hasPermission(string $module, ?string $action = null): bool {
    if ($action === null) {
        if (strpos($module, '.') !== false) {
            [$module, $action] = explode('.', $module, 2);
        } else {
            $action = 'view';
        }
    }

    $user = Session::user();
    if (empty($user)) {
        return false;
    }

    $concernModule = concernModuleForPermission($module);
    if ($concernModule !== null && !hasConcernModule($concernModule)) {
        return false;
    }

    $roleSlug = strtolower($user['role_slug'] ?? '');
    $roleId = (int)($user['role_id'] ?? 0);
    $userPermissions = null;

    if ($roleId === 1 || $roleSlug === 'super_admin') {
        if ($module === 'qr_finder') {
            return true;
        }
        $activeCid = function_exists('currentConcernId') ? currentConcernId() : null;
        if ($activeCid === null) {
            return true;
        }
        $concernStaffPerms = getConcernStaffPermissions($activeCid);
        if ($concernStaffPerms === null) {
            return true;
        }
        $userPermissions = $concernStaffPerms;
    } else {
        // Cache permissions for the current request per user + active concern
        static $cachedKey = null;
        static $cachedUserPerms = null;

        $currentUserId = (int)($user['id'] ?? 0);
        $activeCid = function_exists('currentConcernId') ? currentConcernId() : null;
        $cacheKey = $currentUserId . ':' . ($activeCid ?? '0');
        if ($cachedKey !== $cacheKey || $cachedUserPerms === null) {
            $cachedKey = $cacheKey;
            if (!class_exists('User')) {
                $userModelPath = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/app/Models/User.php';
                if (file_exists($userModelPath)) {
                    require_once $userModelPath;
                }
            }
            $cachedUserPerms = class_exists('User') ? User::getPermissions($currentUserId, $activeCid ? (int)$activeCid : null) : (Session::get('permissions') ?? []);
            Session::set('permissions', $cachedUserPerms);
        }
        $userPermissions = $cachedUserPerms;
    }

    if (empty($userPermissions)) {
        return false;
    }

    if (in_array('*', $userPermissions, true)) {
        return true;
    }

    $key = $module . '.' . $action;
    if (in_array($key, $userPermissions, true)) {
        return true;
    }
    if ($module === 'allocation' && in_array('allocations.' . $action, $userPermissions, true)) {
        return true;
    }
    if ($module === 'allocation_outward') {
        if (in_array('allocation_outward.' . $action, $userPermissions, true)) {
            return true;
        }
    }

    if ($module === 'wastage' || $module === 'stitching_wastage') {
        if (in_array('wastage.' . $action, $userPermissions, true)
            || in_array('stitching_wastage.' . $action, $userPermissions, true)) {
            return true;
        }
    }

    // Module alias fallbacks for legacy/alternative naming strictly within the same module
    if ($module === 'production_purchases') {
        if (in_array('production_purchases.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'production_billing') {
        if (in_array('production_billing.' . $action, $userPermissions, true) || in_array('billing.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'purchases' || $module === 'production_purchases' || $module === 'third_party_mapping') {
        if (in_array('production_purchases.' . $action, $userPermissions, true) || in_array('purchases.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'production_returns') {
        if (in_array('production_returns.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'production_stock_requests' || $module === 'stock_requests' || $module === 'stock_requirements') {
        if (in_array('production_stock_requests.' . $action, $userPermissions, true) || in_array('stock_requests.' . $action, $userPermissions, true) || in_array('inventory.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'cash_flow') {
        if (in_array('cash_flow.' . $action, $userPermissions, true) || in_array('shop_cash.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'production_hsn' || $module === 'hsn_config') {
        if (in_array('production_hsn.' . $action, $userPermissions, true) || in_array('hsn_config.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'hsn' || $module === 'hsn_codes') {
        if (in_array('hsn.' . $action, $userPermissions, true) || in_array('catalog.' . $action, $userPermissions, true) || in_array('production_purchases.' . $action, $userPermissions, true) || in_array('purchases.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'asset_register' || $module === 'asset_dashboard') {
        if (in_array('assets.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'qr_generations' || $module === 'qr_generation') {
        if (in_array('qr_generation.' . $action, $userPermissions, true) || in_array('qr_generations.' . $action, $userPermissions, true) || in_array('catalog.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'variants' || $module === 'product_variants') {
        if (in_array('variants.' . $action, $userPermissions, true) || in_array('product_variants.' . $action, $userPermissions, true) || in_array('catalog.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'inward' || $module === 'inwards') {
        if (in_array('inward.' . $action, $userPermissions, true)) {
            return true;
        }
    }
    if ($module === 'whatsapp_returned_products') {
        if (in_array('whatsapp_returns.' . $action, $userPermissions, true) || in_array('whatsapp_orders.' . $action, $userPermissions, true) || in_array('whatsapp_inventory.' . $action, $userPermissions, true)) {
            return true;
        }
    }

    // Secondary fallback alias checks for returns
    if ($module === 'whatsapp_return_to_wh') {
        if (in_array('whatsapp_returns.' . $action, $userPermissions, true) || in_array('whatsapp_return_to_wh.' . $action, $userPermissions, true)) {
            return true;
        }
    }

    // Direct Purchases permission aliases (allows standard create/view/edit permissions to access invoices and receiving)
    if ($module === 'purchases') {
        if ($action === 'receive') {
            if (in_array('purchases.create', $userPermissions, true) || 
                in_array('purchases.view', $userPermissions, true) || 
                in_array('purchases.edit', $userPermissions, true) ||
                in_array('inward.create', $userPermissions, true) ||
                in_array('inward.verify', $userPermissions, true)) {
                return true;
            }
        }
        if ($action === 'view' && in_array('purchases.receive', $userPermissions, true)) {
            return true;
        }
        if ($action === 'create' && in_array('purchases.receive', $userPermissions, true)) {
            return true;
        }
    }

    // Purchases Returns & Exchanges aliases (maps standard create/view permissions to process/print)
    if ($module === 'purchases_returns') {
        if ($action === 'process' && (in_array('purchases_returns.create', $userPermissions, true) || in_array('purchases_returns.edit', $userPermissions, true))) {
            return true;
        }
        if ($action === 'print' && (in_array('purchases_returns.view', $userPermissions, true) || in_array('purchases_returns.create', $userPermissions, true))) {
            return true;
        }
        if ($action === 'create' && in_array('purchases_returns.process', $userPermissions, true)) {
            return true;
        }
    }

    // Shop Inward GRN verification / receiving aliases
    if ($module === 'shop_inward') {
        if (($action === 'receive' || $action === 'verify' || $action === 'create') && (
            in_array('shop_inward.create', $userPermissions, true) || 
            in_array('shop_inward.receive', $userPermissions, true) ||
            in_array('shop_inward.verify', $userPermissions, true) ||
            in_array('shop_inward.edit', $userPermissions, true)
        )) {
            return true;
        }
        if ($action === 'view' && in_array('shop_inward.view', $userPermissions, true)) {
            return true;
        }
    }

    // System: Audit Logs aliases
    if ($module === 'audit' || $module === 'audit_logs') {
        if ($module === 'audit_logs' && in_array('audit.' . $action, $userPermissions, true)) {
            return true;
        }
        if ($module === 'audit' && in_array('audit_logs.' . $action, $userPermissions, true)) {
            return true;
        }
        if ($action === 'create' && in_array('audit.export', $userPermissions, true)) {
            return true;
        }
        if ($action === 'export' && (in_array('audit.create', $userPermissions, true) || in_array('audit.view', $userPermissions, true))) {
            return true;
        }
    }

    // System: Settings Hub aliases
    if ($module === 'settings') {
        if ($action === 'edit' && in_array('settings.create', $userPermissions, true)) {
            return true;
        }
        if ($action === 'create' && in_array('settings.edit', $userPermissions, true)) {
            return true;
        }
    }

    // System: Backup & Recovery aliases
    if ($module === 'backup') {
        if ($action === 'download' && (in_array('backup.view', $userPermissions, true) || in_array('backup.create', $userPermissions, true))) {
            return true;
        }
        if ($action === 'restore' && (in_array('backup.edit', $userPermissions, true) || in_array('backup.create', $userPermissions, true))) {
            return true;
        }
        if ($action === 'edit' && in_array('backup.restore', $userPermissions, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Get old form input (for repopulating forms after validation errors).
 */
function old(string $field, $default = '') {
    return Session::get('_old_input')[$field] ?? $default;
}

/**
 * Get current authenticated user array with live unit assignment from DB.
 */
function currentUser(): ?array {
    $user = Session::user();
    if (empty($user)) {
        $uid = Session::get('user_id');
        if (!empty($uid)) {
            $user = ['id' => (int)$uid];
        } else {
            return null;
        }
    }

    static $cachedUser = null;
    static $cachedId = null;

    $uid = (int)($user['id'] ?? Session::get('user_id') ?? 0);
    if ($cachedId !== $uid || $cachedUser === null) {
        $cachedId = $uid;
        if (class_exists('Database')) {
            $fresh = Database::fetchOne(
                "SELECT u.*, r.name as role_name, r.slug as role_slug,
                        pu.name as production_unit_name, w.name as warehouse_name, s.name as shop_name
                 FROM users u 
                 LEFT JOIN roles r ON u.role_id = r.id 
                 LEFT JOIN production_units pu ON u.production_unit_id = pu.id
                 LEFT JOIN warehouses w ON u.warehouse_id = w.id
                 LEFT JOIN shops s ON u.shop_id = s.id
                 WHERE u.id = ?",
                [$uid]
            );
            if ($fresh) {
                $user = array_merge($user, [
                    'id'                   => (int)$fresh['id'],
                    'username'             => $fresh['username'],
                    'full_name'            => $fresh['full_name'],
                    'email'                => $fresh['email'],
                    'role_id'              => (int)$fresh['role_id'],
                    'role_name'            => $fresh['role_name'] ?? ($user['role_name'] ?? ''),
                    'role_slug'            => $fresh['role_slug'] ?? ($user['role_slug'] ?? ''),
                    'department'           => $fresh['department'] ?? null,
                    'production_unit_id'   => !empty($fresh['production_unit_id']) ? (int)$fresh['production_unit_id'] : null,
                    'warehouse_id'         => !empty($fresh['warehouse_id']) ? (int)$fresh['warehouse_id'] : null,
                    'shop_id'              => !empty($fresh['shop_id']) ? (int)$fresh['shop_id'] : null,
                    'production_unit_name' => $fresh['production_unit_name'] ?? null,
                    'warehouse_name'       => $fresh['warehouse_name'] ?? null,
                    'shop_name'            => $fresh['shop_name'] ?? null,
                    'default_concern_id'   => !empty($fresh['default_concern_id']) ? (int)$fresh['default_concern_id'] : null,
                    'is_active'            => (int)$fresh['is_active'],
                ]);
                Session::set('user', $user);
            }
        }
        $cachedUser = $user;
    }
    return $cachedUser;
}

/**
 * Check if the current user is a super admin with unrestricted access.
 */
function isSuperAdmin(): bool {
    $u = currentUser();
    if (!$u) return false;
    $roleId = (int)($u['role_id'] ?? 0);
    $roleSlug = strtolower($u['role_slug'] ?? '');
    return ($roleId === 1 || $roleSlug === 'super_admin');
}

/**
 * Get the restricted production unit ID for the current user.
 * Returns null if user is Super Admin or has unrestricted access.
 */
function currentProductionUnitId(): ?int {
    if (isSuperAdmin()) {
        return null;
    }
    $u = currentUser();
    return !empty($u['production_unit_id']) ? (int)$u['production_unit_id'] : null;
}

/**
 * Get the restricted warehouse ID for the current user.
 * Returns null if user is Super Admin or has unrestricted access.
 */
function currentWarehouseId(): ?int {
    if (isSuperAdmin()) {
        return null;
    }
    $u = currentUser();
    return !empty($u['warehouse_id']) ? (int)$u['warehouse_id'] : null;
}

/**
 * Get the restricted shop ID for the current user.
 * Returns null if user is Super Admin or has unrestricted access.
 */
function currentShopId(): ?int {
    if (isSuperAdmin()) {
        return null;
    }
    $u = currentUser();
    return !empty($u['shop_id']) ? (int)$u['shop_id'] : null;
}

/**
 * Get production units scoped to the current user's assignment.
 */
function getScopedProductionUnits(bool $activeOnly = true): array {
    $scopedId = currentProductionUnitId();
    if ($scopedId !== null) {
        $pu = Database::fetchOne("SELECT * FROM production_units WHERE id = ?", [$scopedId]);
        return $pu ? [$pu] : [];
    }
    $sql = "SELECT * FROM production_units" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY name ASC";
    return Database::fetchAll($sql);
}

/**
 * Get warehouses scoped to the current user's assignment.
 */
function getScopedWarehouses(bool $activeOnly = true): array {
    $scopedId = currentWarehouseId();
    if ($scopedId !== null) {
        $wh = Database::fetchOne("SELECT * FROM warehouses WHERE id = ?", [$scopedId]);
        return $wh ? [$wh] : [];
    }
    $sql = "SELECT * FROM warehouses" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY name ASC";
    return Database::fetchAll($sql);
}

/**
 * Get shops scoped to the current user's assignment.
 */
function getScopedShops(bool $activeOnly = true): array {
    $scopedId = currentShopId();
    if ($scopedId !== null) {
        $sh = Database::fetchOne("SELECT * FROM shops WHERE id = ?", [$scopedId]);
        return $sh ? [$sh] : [];
    }
    $sql = "SELECT * FROM shops" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY name ASC";
    return Database::fetchAll($sql);
}

/**
 * =========================================================================
 * Multi-Concern Architecture Helpers (Scoped Context Engine)
 * =========================================================================
 */

/**
 * Get current active concern ID from Session.
 */
/**
 * Get current active concern ID from Session with strict access authorization.
 */
function currentConcernId(): ?int {
    $u = currentUser();
    $isSuper = isSuperAdmin();

    if (Session::has('active_concern_id')) {
        $rawCid = Session::get('active_concern_id');
        // If super admin explicitly chose Global Admin (0 or 'all')
        if ($isSuper && ($rawCid === 0 || $rawCid === '0' || $rawCid === 'all')) {
            return null;
        }
        $cid = (int)$rawCid;
        if ($cid > 0) {
            if ($isSuper) {
                return $cid;
            }
            // Strict authorization check: ensure current user is assigned to this concern
            if (!empty($u['id']) && class_exists('Database')) {
                $isAllowed = Database::fetchOne(
                    "SELECT 1 FROM user_concerns WHERE user_id = ? AND concern_id = ?
                     UNION
                     SELECT 1 FROM users WHERE id = ? AND default_concern_id = ?",
                    [$u['id'], $cid, $u['id'], $cid]
                );
                if ($isAllowed) {
                    return $cid;
                }
            }
        }
    }

    // Staff use an assigned default concern; global admins select context independently.
    if (!$isSuper && !empty($u['default_concern_id'])) {
        Session::set('active_concern_id', (int)$u['default_concern_id']);
        return (int)$u['default_concern_id'];
    }

    // Next fallback: first concern assigned in user_concerns
    if (!empty($u['id']) && class_exists('Database') && !$isSuper) {
        $firstAssigned = Database::fetchOne("
            SELECT c.id FROM concerns c
            JOIN user_concerns uc ON uc.concern_id = c.id
            WHERE uc.user_id = ? AND c.is_active = 1
            ORDER BY uc.is_default DESC, c.id ASC LIMIT 1
        ", [$u['id']]);
        if ($firstAssigned) {
            Session::set('active_concern_id', (int)$firstAssigned['id']);
            return (int)$firstAssigned['id'];
        }
    }

    // Super admin default: stays in Global Admin context (null / All Concerns) unless explicitly switched
    if ($isSuper) {
        return null;
    }
    return null;
}

/**
 * Get full active concern record.
 */
function currentConcern(): ?array {
    $cid = currentConcernId();
    if ($cid === null) {
        if (isSuperAdmin()) {
            return [
                'id'              => 0,
                'name'            => 'Global Admin',
                'code'            => 'ADMIN',
                'legal_name'      => 'System Administrator (All Concerns)',
                'concern_type'    => 'HEAD_OFFICE',
                'is_active'       => 1,
                'is_global'       => true,
                'address'         => '',
                'phone'           => '',
                'gst_number'      => '',
                'email'           => '',
                'city'            => '',
                'state'           => '',
                'pincode'         => '',
                'invoice_prefix'  => 'PB-',
                'po_prefix'       => 'PO-',
                'dispatch_prefix' => 'DSP-',
            ];
        }
        return null;
    }
    static $cachedConcern = [];
    if (!isset($cachedConcern[$cid])) {
        if (class_exists('Database')) {
            $cachedConcern[$cid] = Database::fetchOne("SELECT * FROM concerns WHERE id = ?", [$cid]) ?: null;
        } else {
            return null;
        }
    }
    return $cachedConcern[$cid];
}

/**
 * Get all active concerns ordered by ID.
 *
 * @return array<int, array<string, mixed>>
 */
function allActiveConcerns(): array {
    static $concerns = null;
    if ($concerns !== null) {
        return $concerns;
    }
    if (!class_exists('Database')) {
        return [];
    }
    try {
        $concerns = Database::fetchAll(
            "SELECT id, name, code, concern_type, po_prefix, invoice_prefix, dispatch_prefix
             FROM concerns
             WHERE is_active = 1
             ORDER BY id ASC"
        ) ?: [];
    } catch (\Throwable $e) {
        $concerns = [];
    }
    return $concerns;
}

/**
 * Fetch a specific concern record by ID.
 */
function concernById(?int $concernId): ?array {
    if (!$concernId || $concernId <= 0 || !class_exists('Database')) {
        return null;
    }
    static $cache = [];
    if (!isset($cache[$concernId])) {
        $cache[$concernId] = Database::fetchOne("SELECT * FROM concerns WHERE id = ?", [$concernId]) ?: null;
    }
    return $cache[$concernId];
}

/**
 * Resolve the target concern ID for a store/update action.
 * When Super Admin is in Global Admin context (currentConcernId() === null):
 * - If a valid active concern_id (> 0) is submitted, return that ID.
 * - If 0 (or empty/'all') is submitted ("All Concerns (Admin Created)"), return null.
 * Otherwise use currentConcernId() ?: 1 for concern-scoped users.
 */
function resolveSubmittedConcernId(string $field = 'concern_id'): ?int {
    $activeCid = currentConcernId();
    if (isSuperAdmin() && $activeCid === null) {
        if (isset($_POST[$field]) && is_numeric($_POST[$field])) {
            $postedCid = (int)$_POST[$field];
            if ($postedCid === 0) {
                return null;
            }
            if ($postedCid > 0) {
                foreach (allActiveConcerns() as $c) {
                    if ((int)$c['id'] === $postedCid) {
                        return $postedCid;
                    }
                }
            }
        }
        return null;
    }
    return $activeCid ?: 1;
}

/**
 * Render a consistent Concern badge for list tables.
 */
function renderConcernBadge(array $row, string $nameKey = 'concern_name', string $codeKey = 'concern_code', string $idKey = 'concern_id'): string {
    $name = trim((string)($row[$nameKey] ?? ''));
    $code = trim((string)($row[$codeKey] ?? ''));
    $rawId = $row[$idKey] ?? null;
    if ($name === '' && $code === '') {
        if ($rawId === null || $rawId === '' || (int)$rawId === 0) {
            return '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1" style="font-size: 11px;">'
                 . '<i class="bi bi-globe me-1"></i>All Concerns (Admin)</span>';
        }
        $cid = (int)$rawId;
        $c = concernById($cid);
        if ($c) {
            $name = trim((string)($c['name'] ?? ''));
            $code = trim((string)($c['code'] ?? ''));
        }
    }
    if ($name === '' && $code === '') {
        return '<span class="text-muted">—</span>';
    }
    $label = e($name !== '' ? $name : 'Concern') . ($code !== '' ? ' (' . e($code) . ')' : '');
    return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size: 11px;">'
         . '<i class="bi bi-building me-1"></i>' . $label . '</span>';
}

/**
 * Get concern archetype type string (HEAD_OFFICE, PRODUCTION, WAREHOUSE, RETAIL).
 */
function currentConcernType(?int $concernId = null): string {
    $c = $concernId ? (class_exists('Database') ? Database::fetchOne("SELECT concern_type, name FROM concerns WHERE id = ?", [$concernId]) : null) : currentConcern();
    if (!$c) return 'HEAD_OFFICE';
    if (!empty($c['concern_type'])) {
        return strtoupper($c['concern_type']);
    }
    $n = strtolower($c['name'] ?? '');
    if (strpos($n, 'production') !== false || strpos($n, 'plant') !== false || strpos($n, 'factory') !== false || strpos($n, 'processing') !== false || strpos($n, 'manufacturing') !== false || strpos($n, 'unit') !== false) {
        return 'PRODUCTION';
    }
    if (strpos($n, 'warehouse') !== false || strpos($n, 'storage') !== false || strpos($n, 'depot') !== false) {
        return 'WAREHOUSE';
    }
    if (strpos($n, 'retail') !== false || strpos($n, 'store') !== false || strpos($n, 'pos') !== false || strpos($n, 'shop') !== false) {
        return 'RETAIL';
    }
    return 'HEAD_OFFICE';
}

/**
 * Check if a module is enabled for the current active concern.
 */
function hasConcernModule(string $moduleKey): bool {
    if (isSuperAdmin() && currentConcernId() === null) {
        return true;
    }

    $concernId = currentConcernId();
    if (!$concernId || !class_exists('Database')) {
        return false;
    }

    $module = Database::fetchOne(
        "SELECT is_enabled FROM concern_modules WHERE concern_id = ? AND module_key = ?",
        [$concernId, $moduleKey]
    );

    if (is_array($module)) {
        return !empty($module['is_enabled']);
    }

    // Fallback: If no concern_modules records exist for this concern, default to enabled
    $hasConfig = Database::fetchOne(
        "SELECT COUNT(*) as cnt FROM concern_modules WHERE concern_id = ?",
        [$concernId]
    );
    if (empty($hasConfig['cnt'])) {
        return true;
    }

    return false;
}

/**
 * Check if a concern is designated as a Manufacturing / Production entity.
 */
function isProductionConcern(?int $concernId = null): bool {
    $cid = $concernId ?: currentConcernId();
    if (!$cid) return false;
    
    static $prodConcernCache = [];
    if (isset($prodConcernCache[$cid])) {
        return $prodConcernCache[$cid];
    }

    if (!class_exists('Database')) {
        return false;
    }

    $c = Database::fetchOne("SELECT id, name, code, concern_type FROM concerns WHERE id = ?", [$cid]);
    if (!$c) {
        $prodConcernCache[$cid] = false;
        return false;
    }

    // Direct archetype check
    if (!empty($c['concern_type']) && strtoupper($c['concern_type']) === 'PRODUCTION') {
        $prodConcernCache[$cid] = true;
        return true;
    }

    $name = strtolower($c['name'] ?? '');
    // If name contains production keywords
    if (strpos($name, 'production') !== false || strpos($name, 'processing') !== false || strpos($name, 'factory') !== false || strpos($name, 'plant') !== false || strpos($name, 'mill') !== false || strpos($name, 'manufacturing') !== false) {
        $prodConcernCache[$cid] = true;
        return true;
    }

    // Check linked production unit without head office / retail keywords
    if (strpos($name, 'head office') === false && strpos($name, 'retail') === false && strpos($name, 'store') === false) {
        $hasUnit = Database::fetchOne("SELECT id FROM production_units WHERE concern_id = ? AND is_active = 1 LIMIT 1", [$cid]);
        if ($hasUnit) {
            $prodConcernCache[$cid] = true;
            return true;
        }
    }

    $prodConcernCache[$cid] = false;
    return false;
}

/**
 * Check if a concern is designated as a Central Warehouse / Storage entity.
 */
function isWarehouseConcern(?int $concernId = null): bool {
    $cid = $concernId ?: currentConcernId();
    if (!$cid) return false;
    $type = currentConcernType($cid);
    if ($type === 'WAREHOUSE') return true;
    $c = currentConcern();
    $n = strtolower($c['name'] ?? '');
    return strpos($n, 'warehouse') !== false || strpos($n, 'storage') !== false || strpos($n, 'depot') !== false;
}

/**
 * Check if a concern is designated as a Retail Store / POS entity.
 */
function isRetailConcern(?int $concernId = null): bool {
    $cid = $concernId ?: currentConcernId();
    if (!$cid) return false;
    $type = currentConcernType($cid);
    if ($type === 'RETAIL') return true;
    $c = currentConcern();
    $n = strtolower($c['name'] ?? '');
    return strpos($n, 'retail') !== false || strpos($n, 'store') !== false || strpos($n, 'pos') !== false || strpos($n, 'showroom') !== false;
}

/**
 * Resolve unified concern branding (logo, title, legal name, tax IDs, and address) for documents/invoices.
 */
function getConcernBranding(?int $concernId = null, ?array $facility = null): array {
    $cid = $concernId;
    if (!$cid && !empty($facility['concern_id'])) {
        $cid = (int)$facility['concern_id'];
    }
    if (!$cid) {
        $cid = currentConcernId();
    }

    $concern = null;
    if ($cid && class_exists('Database')) {
        $concern = Database::fetchOne("SELECT * FROM concerns WHERE id = ?", [$cid]);
    }

    $company = class_exists('SettingsService') ? SettingsService::getGroup('company') : [];

    $logoUrl = '';
    if (!empty($concern['logo_url'])) {
        $logoUrl = uploadUrl($concern['logo_url']);
    } elseif (!empty($facility['logo_url'])) {
        $logoUrl = uploadUrl($facility['logo_url']);
    } elseif (!empty($company['company_logo'])) {
        $logoUrl = uploadUrl($company['company_logo']);
    }

    $name = !empty($concern['name']) ? $concern['name'] : (!empty($facility['name']) ? $facility['name'] : ($company['company_name'] ?? 'GRM APPARELS'));
    $legalName = !empty($concern['legal_name']) ? $concern['legal_name'] : (!empty($facility['legal_name']) ? $facility['legal_name'] : ($company['company_name'] ?? $name));
    $gstNumber = !empty($concern['gst_number']) ? $concern['gst_number'] : (!empty($facility['gst_number']) ? $facility['gst_number'] : ($company['company_gstin'] ?? ''));
    $panNumber = !empty($concern['pan_number']) ? $concern['pan_number'] : (!empty($company['company_pan'] ?? '') ? $company['company_pan'] : '');
    $phone = !empty($concern['phone']) ? $concern['phone'] : (!empty($facility['phone']) ? $facility['phone'] : ($company['company_phone'] ?? ''));
    $email = !empty($concern['email']) ? $concern['email'] : (!empty($facility['email']) ? $facility['email'] : ($company['company_email'] ?? ''));
    $address = !empty($concern['address']) ? $concern['address'] : (!empty($facility['address']) ? $facility['address'] : ($company['company_address'] ?? ''));
    $city = !empty($concern['city']) ? $concern['city'] : (!empty($facility['city']) ? $facility['city'] : ($company['company_city'] ?? ''));
    $state = !empty($concern['state']) ? $concern['state'] : (!empty($facility['state']) ? $facility['state'] : ($company['company_state'] ?? ''));
    $pincode = !empty($concern['pincode']) ? $concern['pincode'] : (!empty($facility['pincode']) ? $facility['pincode'] : ($company['company_pincode'] ?? ''));

    return [
        'concern' => $concern,
        'logo_url' => $logoUrl,
        'name' => $name,
        'legal_name' => $legalName,
        'gst_number' => $gstNumber,
        'pan_number' => $panNumber,
        'phone' => $phone,
        'email' => $email,
        'address' => $address,
        'city' => $city,
        'state' => $state,
        'pincode' => $pincode,
    ];
}

/**
 * Quick helper to get concern or fallback logo URL.
 */
function getConcernLogoUrl(?int $concernId = null, ?array $facility = null): string {
    $b = getConcernBranding($concernId, $facility);
    return $b['logo_url'] ?? '';
}

/**
 * Get available concerns strictly authorized for a user.
 * Non-admin staff are STRICTLY restricted to their assigned entities.
 */
function getAvailableUserConcerns(?int $userId = null): array {
    if (!class_exists('Database')) return [];
    if (isSuperAdmin()) {
        return Database::fetchAll("SELECT * FROM concerns WHERE is_active = 1 ORDER BY id ASC") ?: [];
    }
    $u = currentUser();
    $uid = $userId ?? ($u['id'] ?? null);
    if (!$uid) {
        return [];
    }

    $concerns = Database::fetchAll("
        SELECT c.* 
        FROM concerns c
        JOIN user_concerns uc ON c.id = uc.concern_id
        WHERE uc.user_id = ? AND c.is_active = 1
        ORDER BY uc.is_default DESC, c.id ASC
    ", [$uid]);

    // Strict boundary: if no explicit user_concerns mapped, fall back ONLY to their assigned default concern!
    if (empty($concerns) && !empty($u['default_concern_id'])) {
        $concerns = Database::fetchAll("SELECT * FROM concerns WHERE id = ? AND is_active = 1", [(int)$u['default_concern_id']]) ?: [];
    }
    return $concerns;
}

/**
 * Switch active concern in session with strict authorization verification.
 */
function switchConcern(int $concernId): bool {
    if (!class_exists('Database')) return false;

    // Support Global Admin mode (0) for super admins
    if ($concernId === 0) {
        if (isSuperAdmin()) {
            Session::set('active_concern_id', 0);
            return true;
        }
        return false;
    }

    $concern = Database::fetchOne("SELECT id, name, code FROM concerns WHERE id = ? AND is_active = 1", [$concernId]);
    if (!$concern) return false;

    // Verify user authorization strictly if not super admin
    if (!isSuperAdmin()) {
        $u = currentUser();
        $uid = $u['id'] ?? 0;
        $allowed = Database::fetchOne("
            SELECT 1 FROM user_concerns WHERE user_id = ? AND concern_id = ?
            UNION
            SELECT 1 FROM users WHERE id = ? AND default_concern_id = ?
        ", [$uid, $concernId, $uid, $concernId]);
        if (!$allowed) {
            return false;
        }
    }

    Session::set('active_concern_id', (int)$concernId);
    return true;
}

/**
 * Return the first valid non-placeholder HSN code from candidates, or empty string.
 */
function cleanHsnCode(?string ...$candidates): string {
    foreach ($candidates as $candidate) {
        $val = strtoupper(trim((string)($candidate ?? '')));
        if ($val === '' || in_array($val, ['PENDING', 'N/A', 'NA', 'NONE', '-', 'NULL'], true)) {
            continue;
        }
        return $val;
    }
    return '';
}
