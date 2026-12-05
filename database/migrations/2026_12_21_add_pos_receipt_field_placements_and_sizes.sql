-- Migration: Add POS Thermal Receipt Selling Price, GST, Tax Added Amount placements & dynamic text sizes

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_group`, `is_public`, `created_at`) VALUES
  ('pos_show_selling_price',     'true',       'pos_terminal', 0, NOW()),
  ('pos_selling_price_position', 'item_col',   'pos_terminal', 0, NOW()),
  ('pos_show_gst',               'true',       'pos_terminal', 0, NOW()),
  ('pos_gst_position',           'totals_row', 'pos_terminal', 0, NOW()),
  ('pos_show_tax_added_amount',  'true',       'pos_terminal', 0, NOW()),
  ('pos_tax_added_position',     'totals_row', 'pos_terminal', 0, NOW()),
  ('pos_coupon_font_size',       '11',         'pos_terminal', 0, NOW()),
  ('pos_exchange_font_size',     '11',         'pos_terminal', 0, NOW()),
  ('pos_remaining_font_size',    '11',         'pos_terminal', 0, NOW());
