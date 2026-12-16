<?php
/**
 * Lightweight Database Migration Runner
 *
 * Usage:
 *   php database/migrate.php --status
 *   php database/migrate.php --baseline
 *   php database/migrate.php --dry-run
 *   php database/migrate.php --up
 */

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/app/Helpers/Database.php';

$options = getopt('', ['status', 'baseline', 'dry-run', 'up']);
$mode = 'status';
if (isset($options['baseline'])) {
    $mode = 'baseline';
} elseif (isset($options['dry-run'])) {
    $mode = 'dry-run';
} elseif (isset($options['up'])) {
    $mode = 'up';
}

$pdo = Database::getInstance();
$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
echo "Connected to database: {$dbName}\n";

$pdo->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL UNIQUE,
        checksum CHAR(64) NOT NULL,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$migrationDir = BASE_PATH . '/database/migrations';
$files = glob($migrationDir . '/*.sql') ?: [];
sort($files, SORT_STRING);

$executed = [];
$rows = $pdo->query("SELECT migration, checksum, executed_at FROM schema_migrations ORDER BY migration ASC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    $executed[$row['migration']] = $row;
}

$pending = [];
$modified = [];
foreach ($files as $file) {
    $name = basename($file);
    $checksum = hash_file('sha256', $file);
    if (!isset($executed[$name])) {
        $pending[] = ['name' => $name, 'path' => $file, 'checksum' => $checksum];
    } elseif ($executed[$name]['checksum'] !== $checksum) {
        $modified[] = $name;
    }
}

echo "Total SQL migrations: " . count($files) . " | Executed: " . count($executed) . " | Pending: " . count($pending) . "\n";
if (!empty($modified)) {
    echo "WARNING: Modified after execution: " . implode(', ', $modified) . "\n";
}

if ($mode === 'status') {
    foreach ($pending as $item) {
        echo "  [PENDING] {$item['name']}\n";
    }
    exit(0);
}

if ($mode === 'baseline') {
    $stmt = $pdo->prepare("INSERT IGNORE INTO schema_migrations (migration, checksum) VALUES (?, ?)");
    $count = 0;
    foreach ($pending as $item) {
        $stmt->execute([$item['name'], $item['checksum']]);
        $count++;
    }
    echo "Baselined {$count} existing migration(s).\n";
    exit(0);
}

if ($mode === 'dry-run') {
    foreach ($pending as $item) {
        echo "  [DRY-RUN] Would execute: {$item['name']} (sha256: " . substr($item['checksum'], 0, 12) . "...)\n";
    }
    exit(0);
}

if ($mode === 'up') {
    if (empty($pending)) {
        echo "Nothing to migrate.\n";
        exit(0);
    }
    $stmt = $pdo->prepare("INSERT INTO schema_migrations (migration, checksum) VALUES (?, ?)");
    foreach ($pending as $item) {
        echo "Executing {$item['name']}... ";
        $sql = file_get_contents($item['path']);
        $pdo->exec($sql);
        $stmt->execute([$item['name'], $item['checksum']]);
        echo "OK\n";
    }
    echo "All pending migrations executed.\n";
}
