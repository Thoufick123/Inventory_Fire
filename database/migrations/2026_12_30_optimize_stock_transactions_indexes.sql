-- Phase 12: Remove duplicate/redundant indexes on stock_transactions and add composite (variant_id, created_at)
ALTER TABLE stock_transactions
    DROP INDEX idx_stock_transactions_concern_id,
    DROP INDEX idx_stock_transactions_concern,
    DROP INDEX idx_txn_variant,
    ADD INDEX idx_st_variant_created (variant_id, created_at);
