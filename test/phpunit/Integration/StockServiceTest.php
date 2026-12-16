<?php

use PHPUnit\Framework\TestCase;

require_once BASE_PATH . '/app/Services/StockService.php';

final class StockServiceTest extends TestCase
{
    public function testEnsureLotSchemaCreatesRequiredTablesOnTestDb(): void
    {
        $pdo = Database::getInstance();
        $this->assertSame('grm_inventory_test', $pdo->query('SELECT DATABASE()')->fetchColumn());

        StockService::ensureLotSchema();

        $lotBalancesExists = (bool)$pdo->query("SHOW TABLES LIKE 'stock_lot_balances'")->fetchColumn();
        $billItemLotsExists = (bool)$pdo->query("SHOW TABLES LIKE 'production_bill_item_lots'")->fetchColumn();

        $this->assertTrue($lotBalancesExists);
        $this->assertTrue($billItemLotsExists);
    }

    public function testStockBalanceTransactionRollbackPreservesConsistency(): void
    {
        $pdo = Database::getInstance();
        $variantId = (int)$pdo->query("SELECT id FROM product_variants ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($variantId <= 0) {
            $this->markTestSkipped('No seeded product_variants row available in grm_inventory_test.');
        }

        $beforeQty = (float)($pdo->query(
            "SELECT quantity FROM stock_balances WHERE variant_id = {$variantId} AND location_type = 'WAREHOUSE' AND location_id = 1 AND stock_state = 'AVAILABLE'"
        )->fetchColumn() ?: 0.0);

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO stock_balances (variant_id, location_type, location_id, stock_state, quantity)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)"
        );
        $stmt->execute([$variantId, 'WAREHOUSE', 1, 'AVAILABLE', 10.00]);

        $qtyDuring = (float)$pdo->query(
            "SELECT quantity FROM stock_balances WHERE variant_id = {$variantId} AND location_type = 'WAREHOUSE' AND location_id = 1 AND stock_state = 'AVAILABLE'"
        )->fetchColumn();

        $this->assertSame($beforeQty + 10.0, $qtyDuring);

        $pdo->rollBack();

        $qtyAfter = (float)($pdo->query(
            "SELECT quantity FROM stock_balances WHERE variant_id = {$variantId} AND location_type = 'WAREHOUSE' AND location_id = 1 AND stock_state = 'AVAILABLE'"
        )->fetchColumn() ?: 0.0);

        $this->assertSame($beforeQty, $qtyAfter);
    }
}
