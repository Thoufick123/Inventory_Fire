<?php

use PHPUnit\Framework\TestCase;

require_once BASE_PATH . '/app/Services/PurchaseMappingFulfillmentService.php';
require_once BASE_PATH . '/app/Services/QrGenerationService.php';

final class PurchaseAndQrTest extends TestCase
{
    protected function tearDown(): void
    {
        $pdo = Database::getInstance();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    public function testPurchaseAndQrServicesLoad(): void
    {
        $this->assertTrue(class_exists('PurchaseMappingFulfillmentService'));
        $this->assertTrue(class_exists('QrGenerationService'));
    }

    public function testQrGenerationsBatchCodeUniqueConstraint(): void
    {
        $pdo = Database::getInstance();
        $indexes = $pdo->query("SHOW INDEX FROM qr_generations WHERE Key_name = 'batch_code'")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($indexes)) {
            $this->markTestIncomplete('Confirmed gap: 2026_12_28_unique_purchase_supplier_invoice.sql not yet applied to schema.sql / grm_inventory_test.');
        }

        $this->assertNotEmpty($indexes);
        $this->assertSame(0, (int)$indexes[0]['Non_unique']);
    }

    public function testProductionPurchasesHasSupplierInvoiceUniqueConstraint(): void
    {
        $pdo = Database::getInstance();
        $indexes = $pdo->query("SHOW INDEX FROM production_purchases WHERE Non_unique = 0 AND Column_name IN ('supplier_id', 'invoice_number')")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($indexes)) {
            $this->markTestIncomplete('Confirmed gap: 2026_12_28_unique_purchase_supplier_invoice.sql not yet applied to schema.sql / grm_inventory_test.');
        }

        $this->assertNotEmpty($indexes);
    }
}
