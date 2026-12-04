-- Migration: Seed POS Thermal Receipt Print & Format Settings

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_group`, `is_public`, `created_at`) VALUES
  ('pos_paper_width',     '80mm',                            'inventory', 0, NOW()),
  ('pos_font_family',     'monospace',                       'inventory', 0, NOW()),
  ('pos_font_size',       '12.5',                            'inventory', 0, NOW()),
  ('pos_font_weight',     '500',                             'inventory', 0, NOW()),
  ('pos_line_height',     '1.35',                            'inventory', 0, NOW()),
  ('pos_force_bold',      'false',                           'inventory', 0, NOW()),
  ('pos_show_logo',       'true',                            'inventory', 0, NOW()),
  ('pos_show_gstin',      'true',                            'inventory', 0, NOW()),
  ('pos_show_hsn',        'true',                            'inventory', 0, NOW()),
  ('pos_show_variant_id', 'true',                            'inventory', 0, NOW()),
  ('pos_receipt_header',  'TAX INVOICE / RETAIL RECEIPT',    'inventory', 0, NOW()),
  ('pos_receipt_footer',  'Thank you for shopping with us!', 'inventory', 0, NOW());
