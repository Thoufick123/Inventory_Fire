<?php
/**
 * System Controller — Handles Notifications, Audit Logs, Settings Hub, and Data Backups.
 */

require_once BASE_PATH . '/app/Services/AuditService.php';
require_once BASE_PATH . '/app/Services/SettingsService.php';
require_once BASE_PATH . '/app/Services/BackupService.php';

class SystemController {

    // =========================================================================
    // AUDIT LOGS
    // =========================================================================

    public function auditLogs(): void {
        if (!hasPermission('audit', 'view')) {
            Response::error(403, 'Your assigned role does not have permission to view Audit Logs.');
            return;
        }
        $filters = [
            'search'    => $_GET['search'] ?? '',
            'module'    => $_GET['module'] ?? '',
            'action'    => $_GET['action'] ?? '',
            'user_id'   => $_GET['user_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to'   => $_GET['date_to'] ?? '',
        ];

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $logs = AuditService::getLogs($filters, $limit, $offset);
        $totalLogs = AuditService::count($filters);
        $stats = AuditService::getStats();
        $users = Database::fetchAll("SELECT id, full_name, username, emp_id FROM users ORDER BY full_name ASC");

        $staffProfiles = Database::fetchAll(
            "SELECT u.id, u.username, u.emp_id, u.full_name, u.email, u.phone, u.department, u.is_active, u.last_login,
                    r.name as role_name, r.slug as role_slug,
                    pu.name as production_unit_name, w.name as warehouse_name, s.name as shop_name,
                    COUNT(al.id) as log_count,
                    SUM(CASE WHEN al.action = 'CREATE' THEN 1 ELSE 0 END) as create_count,
                    SUM(CASE WHEN al.action = 'UPDATE' THEN 1 ELSE 0 END) as update_count,
                    SUM(CASE WHEN al.action = 'DELETE' THEN 1 ELSE 0 END) as delete_count,
                    MAX(al.created_at) as last_activity_at,
                    (SELECT al2.action FROM audit_logs al2 WHERE al2.user_id = u.id ORDER BY al2.id DESC LIMIT 1) as last_action,
                    (SELECT al2.module FROM audit_logs al2 WHERE al2.user_id = u.id ORDER BY al2.id DESC LIMIT 1) as last_module,
                    (SELECT al2.reference_type FROM audit_logs al2 WHERE al2.user_id = u.id ORDER BY al2.id DESC LIMIT 1) as last_ref_type
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.id
             LEFT JOIN production_units pu ON u.production_unit_id = pu.id
             LEFT JOIN warehouses w ON u.warehouse_id = w.id
             LEFT JOIN shops s ON u.shop_id = s.id
             LEFT JOIN audit_logs al ON al.user_id = u.id
             GROUP BY u.id, u.username, u.emp_id, u.full_name, u.email, u.phone, u.department, u.is_active, u.last_login, r.name, r.slug, pu.name, w.name, s.name
             ORDER BY log_count DESC, u.full_name ASC"
        );

        $selectedStaff = null;
        if (!empty($filters['user_id'])) {
            foreach ($staffProfiles as $sp) {
                if ((int)$sp['id'] === (int)$filters['user_id']) {
                    $selectedStaff = $sp;
                    break;
                }
            }
        }

        Response::view('system.audit', [
            'pageTitle'     => 'Master Audit Logs & Activity Tracker',
            'activeModule'  => 'system',
            'activeMenu'    => 'system-audit',
            'breadcrumb'    => [
                ['label' => 'System', 'url' => url('system/audit')],
                ['label' => 'Audit Logs'],
            ],
            'logs'          => $logs,
            'totalLogs'     => $totalLogs,
            'stats'         => $stats,
            'users'         => $users,
            'staffProfiles' => $staffProfiles,
            'selectedStaff' => $selectedStaff,
            'filters'       => $filters,
            'page'          => $page,
            'totalPages'    => ceil($totalLogs / $limit),
        ]);
    }

    public function exportAuditLogs(): void {
        if (!hasPermission('audit', 'create') && !hasPermission('audit', 'view')) {
            Response::error(403, 'Your assigned role does not have permission to export Audit Logs.');
            return;
        }
        $filters = [
            'search'    => $_GET['search'] ?? '',
            'module'    => $_GET['module'] ?? '',
            'action'    => $_GET['action'] ?? '',
            'user_id'   => $_GET['user_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to'   => $_GET['date_to'] ?? '',
        ];
        AuditService::exportCsv($filters);
    }

    public function purgeAuditLogs(): void {
        if (!hasPermission('audit', 'delete')) {
            Response::error(403, 'Your assigned role does not have permission to purge Audit Logs.');
            return;
        }
        $submittedToken = $_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? null;
        if (!CSRF::validate($submittedToken)) {
            Session::setFlash('error', 'Invalid security token or session expired.');
            Response::redirect(url('system/audit'));
            return;
        }
        $days = max(30, (int)($_POST['older_than_days'] ?? 90));
        try {
            $deleted = Database::execute("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)", [$days]);
            Session::setFlash('success', "Successfully purged $deleted audit logs older than $days days.");
        } catch (\Exception $e) {
            Session::setFlash('error', 'Failed to purge audit logs: ' . $e->getMessage());
        }
        Response::redirect(url('system/audit'));
    }

    // =========================================================================
    // SYSTEM SETTINGS HUB
    // =========================================================================

    public function settings(): void {
        $visibleTabs = Role::visibleSettingsTabs();
        if (!$visibleTabs) {
            Response::error(403, 'Your assigned role does not have permission to view Settings.');
            return;
        }
        $groupedSettings = array_intersect_key(SettingsService::getAllGrouped(), $visibleTabs);
        $backups = isset($visibleTabs['backup']) ? BackupService::listBackups() : [];
        $settingVersions = [];
        $visibleGroups = array_keys(array_diff_key($visibleTabs, ['versions' => true]));
        if (isset($visibleTabs['versions']) && $visibleGroups) {
            $this->ensureVersionSchema();
            $placeholders = implode(', ', array_fill(0, count($visibleGroups), '?'));
            $settingVersions = Database::fetchAll(
                "SELECT * FROM system_setting_versions WHERE setting_group IN ($placeholders) ORDER BY id DESC LIMIT 100",
                $visibleGroups
            );
        }

        Response::view('system.settings', [
            'pageTitle'    => 'Unified System Settings Hub',
            'activeModule' => 'system',
            'activeMenu'   => 'system-settings',
            'breadcrumb'   => [
                ['label' => 'System', 'url' => url('system/settings')],
                ['label' => 'Settings'],
            ],
            'settings'            => $groupedSettings,
            'themePresets'        => isset($visibleTabs['theme']) ? SettingsService::getThemePresets() : [],
            'visibleTabs'         => $visibleTabs,
            'backups'             => $backups,
            'settingVersions'     => $settingVersions,
            'printerVersions'     => isset($visibleTabs['printer_config']) ? SettingsService::getPrinterVersions() : [],
            'activePrinterConfig' => isset($visibleTabs['printer_config']) ? SettingsService::getActivePrinterConfig() : [],
        ]);
    }

    public function updateSettings(): void {
        $group = $_POST['group'] ?? '';
        if (!is_string($group) || !Role::canAccessSettingsTab($group, 'edit')) {
            Response::error(403, 'Your assigned role does not have permission to update Settings.');
            return;
        }
        $settingsData = is_array($_POST['settings'] ?? null) ? $_POST['settings'] : [];
        $allowedKeys = SettingsService::getDefaults()[$group];
        if ($group === 'backup') {
            $allowedKeys += ['auto_backup_email' => '', 'auto_backup_secondary_email' => ''];
        }
        $settingsData = array_filter(array_intersect_key($settingsData, $allowedKeys), 'is_string');
        if ($group === 'inventory') {
            unset($settingsData['default_warehouse_id']);
            if (isset($settingsData['expiry_reminder_days'])) {
                $remDays = (int)$settingsData['expiry_reminder_days'];
                $settingsData['expiry_reminder_days'] = (string)max(1, min(365, $remDays > 0 ? $remDays : 30));
            }
        }
        if ($group === 'pos_terminal') {
            $settingsData = SettingsService::sanitizePosReceiptInput($settingsData);
        }
        if ($group === 'assets_qr') {
            $settingsData = [
                'asset_variant_id_enabled' => ($settingsData['asset_variant_id_enabled'] ?? 'false') === 'true' ? 'true' : 'false',
            ];
        }
        if ($group === 'backup') {
            $freq = strtolower(trim((string)($settingsData['auto_backup_frequency'] ?? 'monthly')));
            if (!in_array($freq, ['monthly', 'weekly', 'daily', 'specific_date'], true)) {
                $freq = 'monthly';
            }

            $rawDay = (int)($settingsData['auto_backup_day'] ?? 1);
            $day = ($rawDay === -1) ? -1 : max(1, min(31, $rawDay));

            $weekday = max(1, min(7, (int)($settingsData['auto_backup_weekday'] ?? 1)));
            $specificDate = trim((string)($settingsData['auto_backup_specific_date'] ?? ''));
            if ($specificDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $specificDate)) {
                Session::setFlash('error', 'Scheduled specific backup date must be a valid YYYY-MM-DD date.');
                Response::redirect(url('system/settings?tab=backup'));
                return;
            }
            $isAutoEnabled = ($settingsData['auto_backup_enabled'] ?? 'false') === 'true';
            if ($isAutoEnabled && $freq === 'specific_date' && $specificDate === '') {
                Session::setFlash('error', 'Please choose a Specific Backup Date to send.');
                Response::redirect(url('system/settings?tab=backup'));
                return;
            }

            $sendTime = trim((string)($settingsData['auto_backup_send_time'] ?? '00:00'));
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $sendTime)) {
                $sendTime = '00:00';
            }

            $dataRange = strtolower(trim((string)($settingsData['auto_backup_data_range'] ?? 'current_month')));
            if (!in_array($dataRange, ['current_month', 'previous_month', 'last_7_days', 'last_30_days', 'custom'], true)) {
                $dataRange = 'current_month';
            }
            $rangeStart = trim((string)($settingsData['auto_backup_range_start'] ?? ''));
            $rangeEnd = trim((string)($settingsData['auto_backup_range_end'] ?? ''));
            if ($dataRange === 'custom') {
                if ($rangeStart === '' || $rangeEnd === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $rangeStart) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $rangeEnd)) {
                    Session::setFlash('error', 'Please select valid From and To dates for the custom backup data range.');
                    Response::redirect(url('system/settings?tab=backup'));
                    return;
                }
                if ($rangeStart > $rangeEnd) {
                    Session::setFlash('error', 'Backup data From Date cannot be later than To Date.');
                    Response::redirect(url('system/settings?tab=backup'));
                    return;
                }
            }

            $primaryEmail = trim((string)($settingsData['auto_backup_email'] ?? ''));
            $secondaryEmail = trim((string)($settingsData['auto_backup_secondary_email'] ?? ''));

            if ($primaryEmail !== '' && !filter_var($primaryEmail, FILTER_VALIDATE_EMAIL)) {
                Session::setFlash('error', 'Primary backup email address is invalid.');
                Response::redirect(url('system/settings?tab=backup'));
                return;
            }
            if ($secondaryEmail !== '' && !filter_var($secondaryEmail, FILTER_VALIDATE_EMAIL)) {
                Session::setFlash('error', 'Secondary backup email address is invalid.');
                Response::redirect(url('system/settings?tab=backup'));
                return;
            }
            $settingsData['auto_backup_frequency'] = $freq;
            $settingsData['auto_backup_day'] = (string)$day;
            $settingsData['auto_backup_weekday'] = (string)$weekday;
            $settingsData['auto_backup_specific_date'] = $specificDate;
            $settingsData['auto_backup_send_time'] = $sendTime;
            $settingsData['auto_backup_data_range'] = $dataRange;
            $settingsData['auto_backup_range_start'] = $rangeStart;
            $settingsData['auto_backup_range_end'] = $rangeEnd;
            $settingsData['auto_backup_email'] = $primaryEmail;
            $settingsData['auto_backup_secondary_email'] = $secondaryEmail;

            unset($_SESSION['_auto_backup_checked_key'], $_SESSION['_auto_backup_checked_ym']);
        }

        if ($group === 'theme') {
            $defaults = SettingsService::getDefaults()['theme'];
            $presets = SettingsService::getThemePresets();
            if (!empty($_POST['reset_theme_defaults'])) {
                $settingsData = array_merge($defaults, ['theme_hidden_presets' => '[]']);
            } else {
                $presetKey = trim((string)($settingsData['theme_preset'] ?? $defaults['theme_preset']));
                if ($presetKey !== 'custom' && !isset($presets[$presetKey])) {
                    $presetKey = 'custom';
                }
                $settingsData = [
                    'theme_preset'       => $presetKey,
                    'theme_primary'      => SettingsService::sanitizeHexColor($settingsData['theme_primary'] ?? null, $defaults['theme_primary']),
                    'theme_sidebar_bg'   => SettingsService::sanitizeHexColor($settingsData['theme_sidebar_bg'] ?? null, $defaults['theme_sidebar_bg']),
                    'theme_sidebar_text' => SettingsService::sanitizeHexColor($settingsData['theme_sidebar_text'] ?? null, $defaults['theme_sidebar_text']),
                    'theme_navbar_bg'    => SettingsService::sanitizeHexColor($settingsData['theme_navbar_bg'] ?? null, $defaults['theme_navbar_bg']),
                    'theme_page_bg'      => SettingsService::sanitizeHexColor($settingsData['theme_page_bg'] ?? null, $defaults['theme_page_bg']),
                ];
            }
        }

        try {
            SettingsService::updateGroup($group, $settingsData);
            $this->recordSettingsVersion($group, $settingsData);
            Session::setFlash('success', 'Settings section updated successfully.');
        } catch (Exception $e) {
            Session::setFlash('error', 'Failed to save settings: ' . $e->getMessage());
        }

        Response::redirect(url('system/settings?tab=' . $group));
    }

    private function ensureVersionSchema(): void {
        Database::execute(
            "CREATE TABLE IF NOT EXISTS `system_setting_versions` (
                `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `version_number` INT(10) UNSIGNED NOT NULL,
                `setting_group` VARCHAR(50) NOT NULL,
                `settings_json` LONGTEXT NOT NULL,
                `changed_by` INT(10) UNSIGNED DEFAULT NULL,
                `changed_by_name` VARCHAR(120) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (`id`),
                KEY `idx_setting_group` (`setting_group`),
                KEY `idx_version_number` (`version_number`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    private function recordSettingsVersion(string $group, array $settingsData): void {
        $this->ensureVersionSchema();
        $nextVer = (int)(Database::fetchOne("SELECT COALESCE(MAX(version_number), 0) AS m FROM system_setting_versions")['m'] ?? 0) + 1;
        $user = Auth::user();
        $userName = is_array($user) ? ($user['name'] ?? ($user['username'] ?? 'Admin')) : 'Admin';
        Database::execute(
            "INSERT INTO system_setting_versions (version_number, setting_group, settings_json, changed_by, changed_by_name)
             VALUES (?, ?, ?, ?, ?)",
            [
                $nextVer,
                $group,
                json_encode($settingsData, JSON_UNESCAPED_UNICODE),
                Auth::id(),
                $userName,
            ]
        );
    }

    public function saveThemePreset(): void {
        if (!Role::canAccessSettingsTab('theme', 'edit')) {
            Response::error(403, 'Your assigned role does not have permission to update Settings.');
            return;
        }

        $presetName = trim((string)($_POST['preset_name'] ?? ''));
        $settingsData = is_array($_POST['settings'] ?? null) ? $_POST['settings'] : [];

        try {
            SettingsService::saveCustomThemePreset($presetName, [
                'primary'      => $settingsData['theme_primary'] ?? null,
                'sidebar_bg'   => $settingsData['theme_sidebar_bg'] ?? null,
                'sidebar_text' => $settingsData['theme_sidebar_text'] ?? null,
                'navbar_bg'    => $settingsData['theme_navbar_bg'] ?? null,
                'page_bg'      => $settingsData['theme_page_bg'] ?? null,
            ], true);
            Session::setFlash('success', 'Custom Quick Color Preset saved and applied.');
        } catch (Throwable $e) {
            Session::setFlash('error', 'Failed to save Quick Color Preset: ' . $e->getMessage());
        }

        Response::redirect(url('system/settings?tab=theme'));
    }

    public function deleteThemePreset(): void {
        if (!Role::canAccessSettingsTab('theme', 'edit')) {
            Response::error(403, 'Your assigned role does not have permission to update Settings.');
            return;
        }

        $presetId = trim((string)($_POST['preset_id'] ?? ''));
        try {
            if (SettingsService::deleteThemePreset($presetId)) {
                Session::setFlash('success', 'Quick Color Preset deleted.');
            } else {
                Session::setFlash('error', 'Selected Quick Color Preset was not found.');
            }
        } catch (Throwable $e) {
            Session::setFlash('error', 'Failed to delete Quick Color Preset: ' . $e->getMessage());
        }

        Response::redirect(url('system/settings?tab=theme'));
    }

    /**
     * Save Printer Config versions & active layout to the database (AJAX JSON).
     */
    public function savePrinterConfig(): void {
        if (!Role::canAccessSettingsTab('printer_config', 'edit')) {
            Response::json(['success' => false, 'message' => 'Your assigned role does not have permission to update Printer Config.'], 403);
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::json(['success' => false, 'message' => 'Invalid security token.'], 403);
            return;
        }

        $rawJson = $_POST['versions_json'] ?? '';
        if ($rawJson === '') {
            $body = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($body) && isset($body['versions'])) {
                $versions = $body['versions'];
            } else {
                $versions = [];
            }
        } else {
            $versions = json_decode((string)$rawJson, true);
        }

        if (!is_array($versions) || !$versions) {
            Response::json(['success' => false, 'message' => 'No valid printer configuration versions provided.'], 422);
            return;
        }

        try {
            $saved = SettingsService::savePrinterVersions($versions);
            $activeConfig = SettingsService::getActivePrinterConfig();
            $this->recordSettingsVersion('printer_config', [
                'printer_versions_count' => count($saved),
                'printer_versions_json'  => json_encode($saved, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            Response::json([
                'success'      => true,
                'versions'     => $saved,
                'activeConfig' => $activeConfig,
                'message'      => 'Saved ' . count($saved) . ' printer configuration version(s) to database.',
            ]);
        } catch (Throwable $e) {
            Response::json(['success' => false, 'message' => 'Failed to save printer configuration: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Feed / Sync Printer Config versions between DB, standard defaults, and browser.
     * Mirrors HSN Config's "Feed Standard HSN Master" button flow.
     */
    public function feedPrinterConfig(): void {
        if (!Role::canAccessSettingsTab('printer_config', 'edit')) {
            Response::error(403, 'Your assigned role does not have permission to feed Printer Config.');
            return;
        }
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('system/settings?tab=printer_config'));
            return;
        }

        try {
            $dbVersions = SettingsService::getPrinterVersions();
            $clientRaw = trim((string)($_POST['versions_json'] ?? ''));
            $clientVersions = $clientRaw !== '' ? json_decode($clientRaw, true) : null;

            if (!empty($dbVersions)) {
                // DB already has saved versions: ensure standard default (v1) exists without overwriting custom ones
                $hasV1 = false;
                foreach ($dbVersions as $v) {
                    if (($v['id'] ?? '') === 'v1') {
                        $hasV1 = true;
                        break;
                    }
                }
                if (!$hasV1) {
                    $defaultV1 = SettingsService::getDefaultPrinterVersions()[0];
                    $defaultV1['active'] = false;
                    array_unshift($dbVersions, $defaultV1);
                }
                $targetVersions = $dbVersions;
            } elseif (is_array($clientVersions) && !empty($clientVersions)) {
                // DB is empty: seed from current browser's saved versions
                $targetVersions = $clientVersions;
            } else {
                // Both DB and browser are empty: seed canonical default version
                $targetVersions = SettingsService::getDefaultPrinterVersions();
            }

            $saved = SettingsService::savePrinterVersions($targetVersions);
            $this->recordSettingsVersion('printer_config', [
                'printer_versions_count' => count($saved),
                'printer_versions_json'  => json_encode($saved, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            Session::setFlash('success', 'Fed ' . count($saved) . ' printer configuration version(s) from database.');
        } catch (Throwable $e) {
            Session::setFlash('error', 'Failed to feed printer configuration: ' . $e->getMessage());
        }

        Response::redirect(url('system/settings?tab=printer_config'));
    }

    /**
     * Apply / restore a historical settings version snapshot from system_setting_versions.
     */
    public function applySettingsVersion(): void {
        if (!CSRF::validateRequest()) {
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('system/settings?tab=versions'));
            return;
        }

        $versionId = (int)($_POST['version_id'] ?? 0);
        if ($versionId <= 0) {
            Session::setFlash('error', 'Invalid settings version selected.');
            Response::redirect(url('system/settings?tab=versions'));
            return;
        }

        $this->ensureVersionSchema();
        $row = Database::fetchOne("SELECT * FROM system_setting_versions WHERE id = ? LIMIT 1", [$versionId]);
        if (!$row) {
            Session::setFlash('error', 'Selected settings version was not found.');
            Response::redirect(url('system/settings?tab=versions'));
            return;
        }

        $group = (string)($row['setting_group'] ?? '');
        if ($group === '' || !Role::canAccessSettingsTab($group, 'edit')) {
            Response::error(403, 'Your assigned role does not have permission to apply settings for this section.');
            return;
        }

        $decoded = json_decode((string)($row['settings_json'] ?? '{}'), true);
        if (!is_array($decoded) || !$decoded) {
            Session::setFlash('error', 'Selected version does not contain valid configuration data.');
            Response::redirect(url('system/settings?tab=versions'));
            return;
        }

        try {
            if ($group === 'printer_config') {
                $versionsRaw = $decoded['printer_versions_json'] ?? '[]';
                $versionsArr = is_string($versionsRaw) ? json_decode($versionsRaw, true) : $versionsRaw;
                if (!is_array($versionsArr) || !$versionsArr) {
                    Session::setFlash('error', 'Selected Printer Config version has no valid layout versions.');
                    Response::redirect(url('system/settings?tab=versions'));
                    return;
                }
                $saved = SettingsService::savePrinterVersions($versionsArr);
                $this->recordSettingsVersion('printer_config', [
                    'printer_versions_count' => count($saved),
                    'printer_versions_json'  => json_encode($saved, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            } else {
                $defaults = SettingsService::getDefaults();
                if (!isset($defaults[$group])) {
                    Session::setFlash('error', 'Unsupported settings group: ' . $group);
                    Response::redirect(url('system/settings?tab=versions'));
                    return;
                }
                $allowedKeys = $defaults[$group];
                if ($group === 'backup') {
                    $allowedKeys += ['auto_backup_email' => '', 'auto_backup_secondary_email' => ''];
                }
                $settingsData = [];
                foreach (array_intersect_key($decoded, $allowedKeys) as $k => $v) {
                    $settingsData[$k] = is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE);
                }
                if ($group === 'pos_terminal') {
                    $settingsData = SettingsService::sanitizePosReceiptInput($settingsData);
                } elseif ($group === 'assets_qr') {
                    $settingsData = [
                        'asset_variant_id_enabled' => ($settingsData['asset_variant_id_enabled'] ?? 'false') === 'true' ? 'true' : 'false',
                    ];
                }
                SettingsService::updateGroup($group, $settingsData);
                $this->recordSettingsVersion($group, $settingsData);
            }

            $groupLabel = strtoupper(str_replace('_', ' ', $group));
            Session::setFlash('success', 'Applied v' . (int)$row['version_number'] . ' (' . $groupLabel . ') configuration.');
            Response::redirect(url('system/settings?tab=' . $group));
        } catch (Throwable $e) {
            Session::setFlash('error', 'Failed to apply settings version: ' . $e->getMessage());
            Response::redirect(url('system/settings?tab=versions'));
        }
    }

    // =========================================================================
    // DATA BACKUP & DISASTER RECOVERY
    // =========================================================================

    private function canBackupAction(string $action): bool {
        return Role::canAccessSettingsTab('backup', $action);
    }

    public function backupList(): void {
        if (!$this->canBackupAction('view')) {
            Response::error(403, 'Your assigned role does not have permission to view Backups.');
            return;
        }
        Response::redirect(url('system/settings?tab=backup'));
    }

    private function backupRedirectUrl(): string {
        $target = trim((string)($_POST['redirect_to'] ?? $_GET['redirect_to'] ?? ''));
        if ($target === 'legacy_backup') {
            return url('system/backup');
        }
        return url('system/settings?tab=backup');
    }

    public function createWholeBackup(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to create backups.');
            return;
        }
        CSRF::verify();
        $packageType = strtoupper(trim((string)($_POST['package_type'] ?? 'ALL')));
        $startDate = trim((string)($_POST['start_date'] ?? date('Y-m-01')));
        $endDate = trim((string)($_POST['end_date'] ?? date('Y-m-d')));
        $notes = trim((string)($_POST['notes'] ?? 'Whole Data & Report Backup'));
        $sendEmail = isset($_POST['send_email']) && $_POST['send_email'] === '1';

        try {
            $filename = BackupService::createWholeBackupPackage($packageType, $startDate, $endDate, $notes, 'whole_backup');
            if ($sendEmail) {
                $delivery = BackupService::sendBackupByEmail(null, $filename, false);
                if ($delivery['success']) {
                    Session::setFlash('success', "Whole-data backup {$filename} created and emailed to: " . implode(', ', $delivery['sent_to'] ?? [$delivery['email']]));
                } else {
                    $mailError = MailService::getLastError() ?: 'Check SMTP settings.';
                    Session::setFlash('warning', "Whole-data backup {$filename} created, but email failed: {$mailError}");
                }
            } else {
                Session::setFlash('success', "Whole-data backup snapshot created: {$filename}");
            }
        } catch (Throwable $e) {
            Session::setFlash('error', 'Whole-data backup failed: ' . $e->getMessage());
        }

        Response::redirect($this->backupRedirectUrl());
    }

    public function bulkDeleteBackups(): void {
        if (!$this->canBackupAction('delete')) {
            Response::error(403, 'Your assigned role does not have permission to delete backups.');
            return;
        }
        $filenames = $_POST['filenames'] ?? [];
        if (!is_array($filenames) || empty($filenames)) {
            Session::setFlash('error', 'No backup archives selected for deletion.');
            Response::redirect($this->backupRedirectUrl());
            return;
        }
        $deleted = 0;
        foreach ($filenames as $fn) {
            $clean = basename(trim((string)$fn));
            if ($clean === '') {
                continue;
            }
            try {
                if (BackupService::deleteBackup($clean)) {
                    $deleted++;
                }
            } catch (Exception $e) {
                error_log('Bulk backup delete error for ' . $clean . ': ' . $e->getMessage());
            }
        }
        if ($deleted > 0) {
            Session::setFlash('success', "Deleted {$deleted} backup archive(s).");
        } else {
            Session::setFlash('error', 'Failed to delete selected backup archive(s).');
        }
        Response::redirect($this->backupRedirectUrl());
    }

    public function deleteAllBackups(): void {
        if (!$this->canBackupAction('delete')) {
            Response::error(403, 'Your assigned role does not have permission to delete backups.');
            return;
        }
        $backups = BackupService::listBackups();
        $deleted = 0;
        foreach ($backups as $bk) {
            $fn = basename(trim((string)($bk['filename'] ?? '')));
            if ($fn === '') {
                continue;
            }
            try {
                if (BackupService::deleteBackup($fn)) {
                    $deleted++;
                }
            } catch (Exception $e) {
                error_log('Delete all backups error for ' . $fn . ': ' . $e->getMessage());
            }
        }
        Session::setFlash('success', "Cleared {$deleted} backup archive(s).");
        Response::redirect($this->backupRedirectUrl());
    }

    public function exportReportBackup(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to export report backups.');
            return;
        }
        $format = strtoupper(trim((string)($_REQUEST['format'] ?? 'EXCEL')));
        $startDate = trim((string)($_REQUEST['start_date'] ?? date('Y-m-01')));
        $endDate = trim((string)($_REQUEST['end_date'] ?? date('Y-m-d')));
        $concernId = !empty($_REQUEST['concern_id']) ? (int)$_REQUEST['concern_id'] : null;

        try {
            BackupService::streamReportBackup($format, $startDate, $endDate, $concernId);
        } catch (Throwable $e) {
            Session::setFlash('error', 'Report backup export failed: ' . $e->getMessage());
            Response::redirect($this->backupRedirectUrl());
        }
    }

    public function runAutoBackupNow(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to trigger auto-backup.');
            return;
        }
        CSRF::verify();
        try {
            $res = BackupService::runScheduledBackupIfDue(true);
            if (!empty($res['success'])) {
                Session::setFlash('success', "Auto-backup dispatched ({$res['filename']}) to: " . implode(', ', $res['emails'] ?? []));
            } else {
                Session::setFlash('warning', "Auto-backup ran ({$res['filename']}), but email delivery reported: " . ($res['status'] ?? 'Failed'));
            }
        } catch (Throwable $e) {
            Session::setFlash('error', 'Auto-backup failed: ' . $e->getMessage());
        }
        Response::redirect(url('system/settings?tab=backup'));
    }

    /**
     * Create a backup package using the selected format/date range and stream it directly to the user's browser,
     * keeping the snapshot in storage/backups/ for re-download or restore.
     */
    public function downloadLocalPackage(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to download backups.');
            return;
        }
        CSRF::verify();

        $settingsPost = is_array($_POST['settings'] ?? null) ? $_POST['settings'] : [];
        $packageType = strtoupper(trim((string)($_POST['package_type'] ?? $settingsPost['auto_backup_format'] ?? 'ALL')));
        if (!in_array($packageType, ['ALL', 'DB_AND_EXCEL', 'DB_AND_PDF', 'DB_ONLY'], true)) {
            $packageType = 'ALL';
        }

        $startDate = trim((string)($_POST['start_date'] ?? ''));
        $endDate = trim((string)($_POST['end_date'] ?? ''));

        if ($startDate === '' || $endDate === '') {
            $dataRange = strtolower(trim((string)($settingsPost['auto_backup_data_range'] ?? 'current_month')));
            $customStart = trim((string)($settingsPost['auto_backup_range_start'] ?? ''));
            $customEnd = trim((string)($settingsPost['auto_backup_range_end'] ?? ''));
            $nowTs = time();
            $today = date('Y-m-d', $nowTs);
            if ($dataRange === 'previous_month') {
                $firstPrev = strtotime('first day of previous month', $nowTs);
                $lastPrev = strtotime('last day of previous month', $nowTs);
                $startDate = date('Y-m-d', $firstPrev);
                $endDate = date('Y-m-d', $lastPrev);
            } elseif ($dataRange === 'last_7_days') {
                $startDate = date('Y-m-d', strtotime('-6 days', $nowTs));
                $endDate = $today;
            } elseif ($dataRange === 'last_30_days') {
                $startDate = date('Y-m-d', strtotime('-29 days', $nowTs));
                $endDate = $today;
            } elseif ($dataRange === 'custom' && $customStart !== '' && $customEnd !== '') {
                $startDate = $customStart;
                $endDate = $customEnd;
            } else {
                $startDate = date('Y-m-01', $nowTs);
                $endDate = $today;
            }
        }

        try {
            $filename = BackupService::createWholeBackupPackage(
                $packageType,
                $startDate,
                $endDate,
                'Manual Local Download (' . $packageType . ')',
                'manual_local'
            );
            $backupDir = BASE_PATH . '/storage/backups/';
            $filePath = realpath($backupDir . basename($filename));
            if (!$filePath || !file_exists($filePath) || strpos($filePath, realpath($backupDir)) !== 0) {
                throw new RuntimeException('Generated backup file could not be located.');
            }
            if (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Description: File Transfer');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } catch (Throwable $e) {
            Session::setFlash('error', 'Local backup download failed: ' . $e->getMessage());
            Response::redirect($this->backupRedirectUrl());
        }
    }

    public function createBackup(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to create backups.');
            return;
        }
        CSRF::verify();
        $compress = isset($_POST['compress']) && $_POST['compress'] == '1';
        $notes = $_POST['notes'] ?? 'Manual backup from Admin Dashboard';
        $recipient = trim((string)env('BACKUP_EMAIL', ''));
        if ($recipient === '') {
            $recipient = 'abiprasath6@gmail.com';
        }

        try {
            $filename = BackupService::createBackup(null, $compress, $notes);
            $delivery = BackupService::sendBackupByEmail($recipient, $filename, false);
            if ($delivery['success']) {
                Session::setFlash('success', "Database snapshot created and emailed to {$delivery['email']}: {$filename}");
            } else {
                $mailError = MailService::getLastError() ?: 'Email delivery failed. Check SMTP configuration.';
                Session::setFlash('warning', "Database snapshot {$filename} was created and saved, but email to {$recipient} failed: {$mailError}");
            }
        } catch (Exception $e) {
            Session::setFlash('error', 'Backup creation failed: ' . $e->getMessage());
        }

        Response::redirect(url('system/backup'));
    }

    public function importBackup(): void {
        if (!isSuperAdmin() || !$this->canBackupAction('view')) {
            Response::error(403, 'Your assigned role does not have permission to import backups.');
            return;
        }
        $submittedToken = $_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? null;
        if (!CSRF::validate($submittedToken)) {
            Session::setFlash('error', 'Invalid security token or session expired. Please try again.');
            Response::redirect(url('system/backup'));
            return;
        }

        $notes = $_POST['notes'] ?? 'Imported external backup file';
        $fileInfo = $_FILES['backup_file'] ?? [];
        $restoreNow = isset($_POST['restore_now']) && $_POST['restore_now'] == '1';
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        try {
            $filename = BackupService::importBackup($fileInfo, $notes);

            if ($restoreNow) {
                BackupService::restoreBackup($filename, $password, $confirmation);
                Session::setFlash('success', "External backup $filename uploaded and database restored successfully! All data is now active.");
            } else {
                Session::setFlash('success', "External backup snapshot imported successfully: $filename. You can download or click Restore to apply it.");
            }
        } catch (Exception $e) {
            Session::setFlash('error', 'Backup import failed: ' . $e->getMessage());
        }

        Response::redirect(url('system/backup'));
    }

    public function downloadBackup(string $filename): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to download backups.');
            return;
        }
        $backupDir = BASE_PATH . '/storage/backups/';
        $filePath = realpath($backupDir . basename($filename));

        if ($filePath && file_exists($filePath) && strpos($filePath, realpath($backupDir)) === 0) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } else {
            Session::setFlash('error', 'Backup file not found.');
            Response::redirect(url('system/backup'));
        }
    }

    public function restoreBackup(): void {
        if (!isSuperAdmin() || !$this->canBackupAction('view')) {
            Response::error(403, 'Your assigned role does not have permission to restore database backups.');
            return;
        }
        $filename = $_POST['filename'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        try {
            BackupService::restoreBackup($filename, $password, $confirmation);
            Session::setFlash('success', "System database successfully restored from snapshot $filename. Pre-restore rollback snapshot created.");
        } catch (Exception $e) {
            Session::setFlash('error', 'Restore failed: ' . $e->getMessage());
        }

        Response::redirect(url('system/backup'));
    }

    public function exportSqlDirect(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to export backups.');
            return;
        }
        try {
            BackupService::streamInstantSqlExport();
        } catch (\Throwable $e) {
            error_log("Direct SQL Export failed: " . $e->getMessage());
            Session::setFlash('error', 'Direct SQL Export failed: ' . $e->getMessage());
            Response::redirect(url('system/backup'));
        }
    }

    public function exportZipDirect(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to export backups.');
            return;
        }
        try {
            BackupService::streamInstantZipExport();
        } catch (\Throwable $e) {
            error_log("Direct ZIP Export failed: " . $e->getMessage());
            Session::setFlash('error', 'Direct ZIP Export failed: ' . $e->getMessage());
            Response::redirect(url('system/backup'));
        }
    }

    public function wipeTestData(): void {
        if (!isSuperAdmin() || !$this->canBackupAction('view')) {
            Response::error(403, 'Your assigned role does not have permission to delete or wipe data.');
            return;
        }
        $submittedToken = $_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? null;
        if (!CSRF::validate($submittedToken)) {
            Session::setFlash('error', 'Invalid security token or session expired. Please try again.');
            Response::redirect(url('system/backup'));
            return;
        }

        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        try {
            $result = BackupService::wipeTestData($password, $confirmation);
            $msg = sprintf(
                "Test data successfully deleted! Saved auto-safety snapshot: %s. Cleared %d records across %d operational tables. Core Super Admin accounts, master categories, and facilities remain safely preserved.",
                $result['safety_snapshot'],
                $result['total_records_deleted'],
                $result['tables_count']
            );
            Session::setFlash('success', $msg);
        } catch (Exception $e) {
            Session::setFlash('error', 'Delete test data failed: ' . $e->getMessage());
        }

        Response::redirect(url('system/backup'));
    }

    public function deleteBackup(string $filename): void {
        if (!$this->canBackupAction('delete')) {
            Response::error(403, 'Your assigned role does not have permission to delete backups.');
            return;
        }
        try {
            if (BackupService::deleteBackup($filename)) {
                Session::setFlash('success', "Backup snapshot deleted: $filename");
            } else {
                Session::setFlash('error', "Failed to delete backup snapshot.");
            }
        } catch (Exception $e) {
            Session::setFlash('error', 'Error: ' . $e->getMessage());
        }

        Response::redirect($this->backupRedirectUrl());
    }

    public function emailLatestBackup(): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to email backups.');
            return;
        }
        $submittedToken = $_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? null;
        if (!CSRF::validate($submittedToken)) {
            Session::setFlash('error', 'Invalid security token or session expired. Please try again.');
            Response::redirect(url('system/backup'));
            return;
        }

        $email = trim($_POST['email'] ?? 'abiprasath6@gmail.com');
        $deleteLocal = $this->canBackupAction('delete') && ($_POST['delete_local'] ?? '') === '1';
        $fresh = isset($_POST['fresh']) && $_POST['fresh'] == '1';

        try {
            if ($fresh) {
                $result = BackupService::createAndEmailBackup($email, true, 'Manual On-Demand Cloud Backup', !$deleteLocal);
            } else {
                $result = BackupService::sendBackupByEmail($email, null, $deleteLocal);
            }

            if ($result['success']) {
                $delNote = $result['deleted_local'] ? ' (Local temporary files automatically removed — Zero Disk Storage)' : '';
                Session::setFlash('success', "✓ Database backup archive ({$result['filename']}) successfully sent to {$result['email']}!{$delNote}");
            } else {
                $errMsg = MailService::getLastError() ?: "Mail delivery returned false. Please verify SMTP configuration in .env.";
                Session::setFlash('warning', "Backup generated ({$result['filename']}) but mail delivery failed: {$errMsg}");
            }
        } catch (Exception $e) {
            Session::setFlash('error', 'Email delivery failed: ' . $e->getMessage());
        }

        Response::redirect(url('system/backup'));
    }

    public function emailSpecificBackup(string $filename): void {
        if (!$this->canBackupAction('create')) {
            Response::error(403, 'Your assigned role does not have permission to email backups.');
            return;
        }
        $email = trim((string)($_POST['email'] ?? ''));

        try {
            $result = BackupService::sendBackupByEmail($email !== '' ? $email : null, $filename, false);
            if ($result['success']) {
                $sentList = !empty($result['sent_to']) ? implode(', ', $result['sent_to']) : $result['email'];
                Session::setFlash('success', "✓ Backup archive {$filename} successfully sent to {$sentList}!");
            } else {
                $errMsg = MailService::getLastError() ?: "Please verify SMTP configuration in .env.";
                Session::setFlash('warning', "Failed to deliver {$filename}: {$errMsg}");
            }
        } catch (Exception $e) {
            Session::setFlash('error', 'Failed to send backup email: ' . $e->getMessage());
        }

        Response::redirect(url('system/settings?tab=backup'));
    }

    // =========================================================================
    // SYSTEM NOTIFICATIONS
    // =========================================================================

    private function notificationScopeWhere(): array {
        if (isSuperAdmin()) {
            return ['1=1', []];
        }
        $uid = (int)(Auth::id() ?? 0);
        if ($uid > 0) {
            return ['(user_id = ? OR user_id IS NULL)', [$uid]];
        }
        return ['user_id IS NULL', []];
    }

    public function notifications(): void {
        [$scopeSql, $scopeParams] = $this->notificationScopeWhere();
        $notifications = Database::fetchAll(
            "SELECT * FROM notifications WHERE {$scopeSql} ORDER BY created_at DESC LIMIT 100",
            $scopeParams
        ) ?: [];

        $unreadRow = Database::fetchOne(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE {$scopeSql} AND COALESCE(is_read, 0) = 0",
            $scopeParams
        );
        $unreadCount = (int)($unreadRow['cnt'] ?? 0);

        Response::view('system.notifications', [
            'pageTitle'     => 'System Notifications',
            'activeModule'  => 'system',
            'activeMenu'    => 'system-notifications',
            'breadcrumb'    => [
                ['label' => 'System', 'url' => url('system/notifications')],
                ['label' => 'Notifications'],
            ],
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
        ]);
    }

    public function unreadNotifications(): void {
        [$scopeSql, $scopeParams] = $this->notificationScopeWhere();
        $rows = Database::fetchAll(
            "SELECT id, type, title, message, link, created_at
             FROM notifications
             WHERE {$scopeSql} AND COALESCE(is_read, 0) = 0
             ORDER BY created_at DESC
             LIMIT 15",
            $scopeParams
        ) ?: [];
        $countRow = Database::fetchOne(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE {$scopeSql} AND COALESCE(is_read, 0) = 0",
            $scopeParams
        );
        Response::json([
            'count'         => (int)($countRow['cnt'] ?? 0),
            'notifications' => $rows,
        ]);
    }

    public function markRead(string $id): void {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!CSRF::validateRequest()) {
            if ($isAjax) {
                Response::jsonError('Invalid security token.', [], 403);
            }
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('system/notifications'));
            return;
        }

        $notifId = (int)$id;
        [$scopeSql, $scopeParams] = $this->notificationScopeWhere();
        if ($notifId > 0) {
            Database::execute(
                "UPDATE notifications SET is_read = 1 WHERE id = ? AND {$scopeSql}",
                array_merge([$notifId], $scopeParams)
            );
        }

        if ($isAjax) {
            Response::jsonSuccess('Notification marked as read.');
        }
        Session::setFlash('success', 'Notification marked as read.');
        Response::redirect(url('system/notifications'));
    }

    public function markAllRead(): void {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!CSRF::validateRequest()) {
            if ($isAjax) {
                Response::jsonError('Invalid security token.', [], 403);
            }
            Session::setFlash('error', 'Invalid security token.');
            Response::redirect(url('system/notifications'));
            return;
        }

        [$scopeSql, $scopeParams] = $this->notificationScopeWhere();
        Database::execute(
            "UPDATE notifications SET is_read = 1 WHERE {$scopeSql} AND COALESCE(is_read, 0) = 0",
            $scopeParams
        );

        if ($isAjax) {
            Response::jsonSuccess('All notifications marked as read.');
        }
        Session::setFlash('success', 'All notifications marked as read.');
        Response::redirect(url('system/notifications'));
    }
}
