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

        $this->assertNotEmpty($indexes);
        $this->assertSame(0, (int)$indexes[0]['Non_unique']);
    }

    public function testProductionPurchasesHasSupplierInvoiceUniqueConstraint(): void
    {
        $pdo = Database::getInstance();
        $indexes = $pdo->query("SHOW INDEX FROM production_purchases WHERE Key_name = 'uq_purchase_supplier_invoice' AND Non_unique = 0")->fetchAll(PDO::FETCH_ASSOC);

        $this->assertCount(3, $indexes);
    }
}
