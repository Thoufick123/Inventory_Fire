-- Migration: Add Composite & Lookup Performance Indexes for Billing, Cash Flow, Returns, Expenses & Dispatch

ALTER TABLE `shop_shifts`
  ADD INDEX IF NOT EXISTS `idx_shift_concern_status_id` (`concern_id`, `status`, `id`);

ALTER TABLE `cash_flow_transactions`
  ADD INDEX IF NOT EXISTS `idx_cftx_concern_created` (`concern_id`, `created_at`),
  ADD INDEX IF NOT EXISTS `idx_cftx_shift_type_mode` (`shift_id`, `transaction_type`, `payment_mode`, `amount`),
  ADD INDEX IF NOT EXISTS `idx_cftx_type_ref` (`transaction_type`, `reference_number`);

ALTER TABLE `bank_deposits`
  ADD INDEX IF NOT EXISTS `idx_bd_concern_date` (`concern_id`, `deposit_date`, `id`);

ALTER TABLE `production_bills`
  ADD INDEX IF NOT EXISTS `idx_pb_concern_date_flags` (`concern_id`, `bill_date`, `is_direct_bill`, `is_exchange_bill`, `buyer_type`, `id`),
  ADD INDEX IF NOT EXISTS `idx_pb_company_phone` (`company_phone`);

ALTER TABLE `production_bill_items`
  ADD INDEX IF NOT EXISTS `idx_pbi_bill_variant` (`bill_id`, `variant_id`);

ALTER TABLE `production_bill_item_tags`
  ADD INDEX IF NOT EXISTS `idx_pbit_tag_code` (`tag_code`, `bill_id`);

ALTER TABLE `production_batches`
  ADD INDEX IF NOT EXISTS `idx_pbat_bill_status` (`production_bill_id`, `status`);

ALTER TABLE `production_expenses`
  ADD INDEX IF NOT EXISTS `idx_pe_concern_date_status` (`concern_id`, `expense_date`, `payment_status`, `payment_method`);

ALTER TABLE `production_returns`
  ADD INDEX IF NOT EXISTS `idx_pr_bill_status` (`bill_id`, `status`, `id`);

ALTER TABLE `production_return_items`
  ADD INDEX IF NOT EXISTS `idx_pri_return_action` (`return_id`, `action_taken`);
