<?php
define('BASE_PATH', __DIR__ . '/..');
require_once BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/app/Helpers/Database.php';

$perms = [
    ['concerns', 'view',   'View Business Concerns & Legal Profiles',    'concerns.view'],
    ['concerns', 'create', 'Create Business Concerns & Entities',        'concerns.create'],
    ['concerns', 'edit',   'Edit Concerns, Modules & Staff Assignments', 'concerns.edit'],
    ['concerns', 'delete', 'Delete Business Concerns & Entities',        'concerns.delete'],
];

$db = Database::getInstance();
$inserted = 0;

foreach ($perms as $p) {
    $existing = $db->prepare('SELECT id FROM permissions WHERE module = ? AND action = ? LIMIT 1');
    $existing->execute([$p[0], $p[1]]);
    if (!$existing->fetch()) {
        $stmt = $db->prepare('INSERT INTO permissions (module, action, label, slug) VALUES (?, ?, ?, ?)');
        $stmt->execute($p);
        $inserted++;
        echo "Inserted: {$p[0]}.{$p[1]}\n";
    } else {
        echo "Already exists: {$p[0]}.{$p[1]}\n";
    }
}

// Grant all 4 concerns permissions to Super Admin (role_id = 1)
$permIds = $db->query("SELECT id FROM permissions WHERE module = 'concerns'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($permIds as $pid) {
    $check = $db->prepare('SELECT 1 FROM role_permissions WHERE role_id = 1 AND permission_id = ?');
    $check->execute([$pid]);
    if (!$check->fetch()) {
        $db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (1, ?)')->execute([$pid]);
        echo "Granted permission_id {$pid} to Super Admin\n";
    }
}

echo "Done. Inserted {$inserted} new permission(s).\n";
