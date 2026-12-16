-- Rollback for 2026_12_30_optimize_stock_transactions_indexes.sql
ALTER TABLE stock_transactions
    DROP INDEX idx_st_variant_created,
    ADD INDEX idx_stock_transactions_concern_id (concern_id),
    ADD INDEX idx_stock_transactions_concern (concern_id),
    ADD INDEX idx_txn_variant (variant_id);
