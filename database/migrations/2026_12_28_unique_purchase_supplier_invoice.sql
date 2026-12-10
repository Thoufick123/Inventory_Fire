-- Review any returned invoice groups before applying the unique index.
SELECT COALESCE(concern_id, 1) AS concern, seller_id, UPPER(TRIM(invoice_number)) AS invoice,
       GROUP_CONCAT(id ORDER BY id) AS purchase_ids
FROM production_purchases
WHERE NULLIF(TRIM(invoice_number), '') IS NOT NULL
GROUP BY COALESCE(concern_id, 1), seller_id, UPPER(TRIM(invoice_number))
HAVING COUNT(*) > 1;

ALTER TABLE production_purchases
  ADD COLUMN IF NOT EXISTS invoice_concern_key INT GENERATED ALWAYS AS (COALESCE(concern_id, 1)) STORED,
  ADD COLUMN IF NOT EXISTS supplier_invoice_key VARCHAR(100) GENERATED ALWAYS AS (NULLIF(UPPER(TRIM(invoice_number)), '')) STORED,
  ADD UNIQUE INDEX IF NOT EXISTS uq_purchase_supplier_invoice (invoice_concern_key, seller_id, supplier_invoice_key);
