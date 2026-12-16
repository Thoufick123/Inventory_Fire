<?php

use PHPUnit\Framework\TestCase;

require_once BASE_PATH . '/app/Services/CashFlowService.php';

final class CashFlowServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        $pdo = Database::getInstance();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    public function testCashFlowServiceLoadsAndTableExists(): void
    {
        $this->assertTrue(class_exists('CashFlowService'));

        $pdo = Database::getInstance();
        $exists = (bool)$pdo->query("SHOW TABLES LIKE 'cash_flow_transactions'")->fetchColumn();
        $this->assertTrue($exists);
    }

    public function testCashFlowTransactionRollbackPreservesBalance(): void
    {
        $pdo = Database::getInstance();
        $beforeCount = (int)$pdo->query("SELECT COUNT(*) FROM cash_flow_transactions")->fetchColumn();

        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "INSERT INTO cash_flow_transactions (concern_id, tx_number, transaction_type, flow, amount, reason, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([1, 'TX-TEST-' . uniqid(), 'PETTY_EXPENSE', 'OUTFLOW', 250.75, 'PHPUnit rollback test', 1]);

        $duringCount = (int)$pdo->query("SELECT COUNT(*) FROM cash_flow_transactions")->fetchColumn();
        $this->assertSame($beforeCount + 1, $duringCount);

        $pdo->rollBack();

        $afterCount = (int)$pdo->query("SELECT COUNT(*) FROM cash_flow_transactions")->fetchColumn();
        $this->assertSame($beforeCount, $afterCount);
    }
}
