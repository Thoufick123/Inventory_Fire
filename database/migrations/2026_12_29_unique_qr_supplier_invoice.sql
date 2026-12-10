-- Existing duplicate groups require review before the unique index can be applied.
SELECT concern_id, seller_id, UPPER(TRIM(invoice_number)) AS invoice, GROUP_CONCAT(id ORDER BY id) AS ids
FROM third_party_mapping_bills
WHERE COALESCE(source_module,'QR_GENERATION')='QR_GENERATION' AND TRIM(invoice_number) <> ''
GROUP BY concern_id, seller_id, UPPER(TRIM(invoice_number)) HAVING COUNT(*) > 1;

ALTER TABLE third_party_mapping_bills
  ADD COLUMN IF NOT EXISTS qr_invoice_key VARCHAR(100) GENERATED ALWAYS AS
    (CASE WHEN COALESCE(source_module,'QR_GENERATION')='QR_GENERATION' THEN NULLIF(UPPER(TRIM(invoice_number)),'') END) STORED,
  ADD UNIQUE INDEX IF NOT EXISTS uq_qr_supplier_invoice (concern_id,seller_id,qr_invoice_key);

ALTER TABLE production_purchases
  ADD COLUMN IF NOT EXISTS invoice_concern_key INT GENERATED ALWAYS AS (COALESCE(concern_id,1)) STORED,
  ADD COLUMN IF NOT EXISTS supplier_invoice_key VARCHAR(100) GENERATED ALWAYS AS (NULLIF(UPPER(TRIM(invoice_number)),'')) STORED,
  ADD INDEX IF NOT EXISTS idx_purchase_invoice_lookup (invoice_concern_key,supplier_invoice_key,seller_id);
