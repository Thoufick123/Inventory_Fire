<?php

use PHPUnit\Framework\TestCase;

final class DatabaseAndAuthTest extends TestCase
{
    public function testConnectedToIsolatedTestDatabase(): void
    {
        $pdo = Database::getInstance();
        $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

        $this->assertSame('grm_inventory_test', $dbName);
        $this->assertTrue(Database::ping());
    }

    public function testTransactionRollbackLeavesDatabaseClean(): void
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO roles (name, slug, description) VALUES (?, ?, ?)");
        $stmt->execute(['Temp Test Role', 'temp_test_role', 'Rollback test']);

        $countDuring = (int)$pdo->query("SELECT COUNT(*) FROM roles WHERE slug = 'temp_test_role'")->fetchColumn();
        $this->assertSame(1, $countDuring);

        $pdo->rollBack();

        $countAfter = (int)$pdo->query("SELECT COUNT(*) FROM roles WHERE slug = 'temp_test_role'")->fetchColumn();
        $this->assertSame(0, $countAfter);
    }

    public function testSeededAdminUserExists(): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT id, username, is_active FROM users WHERE username = ?");
        $stmt->execute(['admin']);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($user);
        $this->assertSame('admin', $user['username']);
        $this->assertSame(1, (int)$user['is_active']);
    }
}
