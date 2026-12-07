-- Add GST Included / Excluded treatment support to POS Production Bills & Bill Items

ALTER TABLE `production_bills`
  ADD COLUMN IF NOT EXISTS `tax_treatment` ENUM('INCLUDED', 'EXCLUDED') NOT NULL DEFAULT 'INCLUDED' AFTER `tax_type`;

ALTER TABLE `production_bill_items`
  ADD COLUMN IF NOT EXISTS `tax_treatment` ENUM('INCLUDED', 'EXCLUDED') NOT NULL DEFAULT 'INCLUDED' AFTER `tax_input_type`;
