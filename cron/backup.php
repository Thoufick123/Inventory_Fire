<?php
/**
 * Cron Execution Runner — Automated Monthly Database & Report Backup Task
 * Executed via CLI (Windows Task Scheduler or Linux Crontab).
 * 
 * Usage: php cron/backup.php
 */

define('BASE_PATH', dirname(__DIR__));

// Load configuration and env() helper function
require_once BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/app/Helpers/Database.php';
require_once BASE_PATH . '/app/Services/AuditService.php';
require_once BASE_PATH . '/app/Services/SettingsService.php';
require_once BASE_PATH . '/app/Services/BackupService.php';

echo "[" . date('Y-m-d H:i:s') . "] Starting automated monthly cron backup check...\n";

try {
    $result = BackupService::runScheduledBackupIfDue(false);
    if (empty($result['ran'])) {
        echo "[" . date('Y-m-d H:i:s') . "] Skipped: " . ($result['reason'] ?? 'not due') . "\n";
        exit(0);
    }

    echo "[" . date('Y-m-d H:i:s') . "] Archive generated: {$result['filename']}\n";
    echo "[" . date('Y-m-d H:i:s') . "] Delivery status: {$result['status']}\n";
    exit(!empty($result['success']) ? 0 : 1);
} catch (Throwable $e) {
    echo "[" . date('Y-m-d H:i:s') . "] Error during cron backup: " . $e->getMessage() . "\n";
    exit(1);
}
