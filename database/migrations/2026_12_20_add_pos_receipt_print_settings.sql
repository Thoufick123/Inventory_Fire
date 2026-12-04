-- Migration: Seed POS Thermal Receipt Print & Terminal Config Settings

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_group`, `is_public`, `created_at`) VALUES
  ('pos_paper_width',     '80mm',                            'pos_terminal', 0, NOW()),
  ('pos_font_family',     'monospace',                       'pos_terminal', 0, NOW()),
  ('pos_font_size',       '12.5',                            'pos_terminal', 0, NOW()),
  ('pos_font_weight',     '500',                             'pos_terminal', 0, NOW()),
  ('pos_font_darkness',   'dark',                            'pos_terminal', 0, NOW()),
  ('pos_line_height',     '1.35',                            'pos_terminal', 0, NOW()),
  ('pos_margin_left',     '2',                               'pos_terminal', 0, NOW()),
  ('pos_margin_right',    '2',                               'pos_terminal', 0, NOW()),
  ('pos_force_bold',      'false',                           'pos_terminal', 0, NOW()),
  ('pos_show_logo',       'true',                            'pos_terminal', 0, NOW()),
  ('pos_show_gstin',      'true',                            'pos_terminal', 0, NOW()),
  ('pos_show_hsn',          'true',                            'pos_terminal', 0, NOW()),
  ('pos_show_variant_id',   'true',                            'pos_terminal', 0, NOW()),
  ('pos_show_total_qty',    'true',                            'pos_terminal', 0, NOW()),
  ('pos_total_qty_position','above_subtotal',                  'pos_terminal', 0, NOW()),
  ('pos_show_coupon',       'true',                            'pos_terminal', 0, NOW()),
  ('pos_coupon_position',   'totals_row',                      'pos_terminal', 0, NOW()),
  ('pos_show_discount',     'true',                            'pos_terminal', 0, NOW()),
  ('pos_discount_position', 'totals_row',                      'pos_terminal', 0, NOW()),
  ('pos_receipt_header',    'TAX INVOICE / RETAIL RECEIPT',    'pos_terminal', 0, NOW()),
  ('pos_receipt_footer',  'Thank you for shopping with us!', 'pos_terminal', 0, NOW());
