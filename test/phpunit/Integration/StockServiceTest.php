<?php

use PHPUnit\Framework\TestCase;

require_once BASE_PATH . '/app/Services/StockService.php';

final class StockServiceTest extends TestCase
{
    private ?int $fixtureProductId = null;
    private ?int $fixtureVariantId = null;

    protected function tearDown(): void
    {
        $pdo = Database::getInstance();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($this->fixtureVariantId !== null) {
            $pdo->prepare("DELETE FROM stock_balances WHERE variant_id = ?")->execute([$this->fixtureVariantId]);
            $pdo->prepare("DELETE FROM product_variants WHERE id = ?")->execute([$this->fixtureVariantId]);
            $this->fixtureVariantId = null;
        }
        if ($this->fixtureProductId !== null) {
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$this->fixtureProductId]);
            $this->fixtureProductId = null;
        }
    }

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

        $prodStmt = $pdo->prepare("INSERT INTO products (name, code, source_type, is_active) VALUES (?, ?, 'OWN_PRODUCTION', 1)");
        $prodStmt->execute(['PHPUnit Test Product', 'PHPUNIT-PROD-' . uniqid()]);
        $this->fixtureProductId = (int)$pdo->lastInsertId();

        $varStmt = $pdo->prepare("INSERT INTO product_variants (product_id, variant_code, sku, is_active) VALUES (?, ?, ?, 1)");
        $code = 'PV-' . uniqid();
        $varStmt->execute([$this->fixtureProductId, $code, $code]);
        $this->fixtureVariantId = (int)$pdo->lastInsertId();

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO stock_balances (variant_id, location_type, location_id, stock_state, quantity)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)"
        );
        $stmt->execute([$this->fixtureVariantId, 'WAREHOUSE', 1, 'AVAILABLE', 10.00]);

        $qtyDuring = (float)$pdo->query(
            "SELECT quantity FROM stock_balances WHERE variant_id = {$this->fixtureVariantId} AND location_type = 'WAREHOUSE' AND location_id = 1 AND stock_state = 'AVAILABLE'"
        )->fetchColumn();

        $this->assertSame(10.0, $qtyDuring);

        $pdo->rollBack();

        $qtyAfter = $pdo->query(
            "SELECT quantity FROM stock_balances WHERE variant_id = {$this->fixtureVariantId} AND location_type = 'WAREHOUSE' AND location_id = 1 AND stock_state = 'AVAILABLE'"
        )->fetchColumn();

        $this->assertFalse($qtyAfter);
    }
}
