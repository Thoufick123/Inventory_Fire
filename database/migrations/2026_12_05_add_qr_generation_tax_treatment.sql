-- Snapshot the tax price treatment used when generating a QR batch.
-- Existing rows remain NULL and fall back to their linked source item at POS lookup.
ALTER TABLE qr_generations
    ADD COLUMN IF NOT EXISTS tax_treatment ENUM('INCLUDED', 'EXCLUDED') DEFAULT NULL AFTER selling_price;
