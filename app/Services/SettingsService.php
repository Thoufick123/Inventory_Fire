<?php
/**
 * Settings Service — Central Configuration Repository
 * Provides unified getter/setter interface for system settings.
 */

require_once BASE_PATH . '/app/Services/AuditService.php';

class SettingsService {
    private static ?array $cache = null;

    /**
     * Load all settings into static memory cache.
     */
    private static function loadCache(): void {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                $rows = Database::fetchAll("SELECT setting_key, setting_value, setting_group FROM settings");
                foreach ($rows as $row) {
                    self::$cache[$row['setting_key']] = [
                        'value' => $row['setting_value'],
                        'group' => $row['setting_group'],
                    ];
                }
            } catch (Exception $e) {
                error_log("SettingsService::loadCache failed: " . $e->getMessage());
            }
        }
    }

    /**
     * Get a setting value by key with optional default.
     */
    public static function get(string $key, $default = null) {
        self::loadCache();
        if (array_key_exists($key, self::$cache)) {
            $val = self::$cache[$key]['value'];
            // Auto-decode JSON if valid JSON structure
            if ($val !== null && is_string($val) && ($val === 'true' || $val === 'false')) {
                return $val === 'true';
            }
            return $val;
        }
        return $default;
    }

    /**
     * Set/update a setting value by key.
     */
    public static function set(string $key, $value, string $group = 'general'): bool {
        self::loadCache();

        $strVal = is_array($value) || is_object($value) ? json_encode($value) : (string)$value;
        $prevVal = self::$cache[$key]['value'] ?? null;

        Database::execute(
            "INSERT INTO settings (setting_key, setting_value, setting_group, created_at, updated_at) 
             VALUES (?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_at = NOW()",
            [$key, $strVal, $group]
        );

        self::$cache[$key] = [
            'value' => $strVal,
            'group' => $group,
        ];

        AuditService::log('system_settings', 'UPDATE', 'setting', null, [$key => $prevVal], [$key => $strVal]);
        return true;
    }

    /**
     * Get all settings in a specific group.
     */
    public static function getGroup(string $group): array {
        self::loadCache();
        $groupData = [];
        foreach (self::$cache as $key => $data) {
            if ($data['group'] === $group) {
                $groupData[$key] = $data['value'];
            }
        }
        return $groupData;
    }

    /**
     * Update an entire group section of settings.
     */
    public static function updateGroup(string $group, array $settings): bool {
        Database::beginTransaction();
        try {
            foreach ($settings as $key => $val) {
                self::set($key, $val, $group);
            }
            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            error_log("SettingsService::updateGroup failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get all settings formatted by group.
     */
    public static function getAllGrouped(): array {
        self::loadCache();
        $grouped = [
            'company'      => [],
            'switches'     => [],
            'inventory'    => [],
            'security'     => [],
            'backup'       => [],
            'pos_terminal' => [],
            'theme'        => [],
            'general'      => [],
        ];

        foreach (self::$cache as $key => $data) {
            $grp = $data['group'] ?? 'general';
            if (!isset($grouped[$grp])) {
                $grouped[$grp] = [];
            }
            $grouped[$grp][$key] = $data['value'];
        }

        // Merge defaults for missing keys
        return array_replace_recursive(self::getDefaults(), $grouped);
    }

    /**
     * Pre-defined default settings schema.
     */
    public static function getDefaults(): array {
        return [
            'company' => [
                'company_name'       => 'GRM Textiles & Apparel Ltd',
                'company_tagline'    => 'Quality Garment Manufacturing & Retail',
                'company_email'      => 'support@grminventory.com',
                'company_phone'      => '+91 98765 43210',
                'company_gstin'      => '33AAAAA0000A1Z5',
                'company_pan'        => 'AAAAA0000A',
                'company_address'    => '123 Textile Park Road, Tirupur, Tamil Nadu 641601',
                'currency_symbol'    => '₹',
            ],
            'switches' => [
                'maintenance_mode'      => 'false',
                'disable_pos_guest'     => 'false',
                'auto_approve_program'  => 'false',
                'allow_negative_stock'  => 'false',
            ],
            'inventory' => [
                'low_stock_threshold'   => '10',
                'default_warehouse_id'  => '1',
                'expiry_reminder_days'  => '30',
                'audit_stock_movement' => 'true',
            ],
            'pos_terminal' => [
                'pos_paper_width'     => '80mm',
                'pos_font_family'     => 'monospace',
                'pos_font_size'       => '12.5',
                'pos_font_weight'     => '500',
                'pos_font_darkness'   => 'dark',
                'pos_line_height'     => '1.35',
                'pos_margin_left'     => '2',
                'pos_margin_right'    => '2',
                'pos_force_bold'      => 'false',
                'pos_show_logo'          => 'true',
                'pos_show_gstin'         => 'true',
                'pos_show_hsn'           => 'true',
                'pos_show_variant_id'    => 'true',
                'pos_show_total_qty'     => 'true',
                'pos_total_qty_position' => 'above_subtotal',
                'pos_show_coupon'        => 'true',
                'pos_coupon_position'    => 'totals_row',
                'pos_show_discount'          => 'true',
                'pos_discount_position'      => 'totals_row',
                'pos_show_selling_price'     => 'true',
                'pos_selling_price_position' => 'item_col',
                'pos_show_gst'               => 'true',
                'pos_gst_position'           => 'totals_row',
                'pos_show_tax_added_amount'  => 'true',
                'pos_tax_added_position'     => 'totals_row',
                'pos_coupon_font_size'       => '11',
                'pos_exchange_font_size'     => '11',
                'pos_remaining_font_size'    => '11',
                'pos_column_order'           => 'item,qty,mrp,disc,sell,gst,tax_added,amt',
                'pos_show_cgst'              => 'true',
                'pos_show_cgst_pct'          => 'true',
                'pos_show_sgst'              => 'true',
                'pos_show_sgst_pct'          => 'true',
                'pos_col_label_item'         => 'Item',
                'pos_col_label_qty'          => 'Qty',
                'pos_col_label_mrp'          => 'MRP',
                'pos_col_label_disc'         => 'Disc',
                'pos_col_label_sell'         => 'Sell',
                'pos_col_label_gst'          => 'GST',
                'pos_col_label_tax_added'    => 'Tax+Amt',
                'pos_col_label_amt'          => 'Amt',
                'pos_label_taxable'          => 'Taxable Subtotal',
                'pos_label_cgst'             => 'CGST',
                'pos_label_sgst'             => 'SGST',
                'pos_label_total_gst'        => 'Total GST',
                'pos_label_tax_added'        => 'Tax Added Amount',
                'pos_label_selling'          => 'Selling Price Total',
                'pos_label_discount'         => 'Total Discount',
                'pos_label_coupon'           => 'Coupon',
                'pos_label_net_amount'       => 'NET AMOUNT',
                'pos_receipt_header'         => 'TAX INVOICE / RETAIL RECEIPT',
                'pos_receipt_footer'  => 'Thank you for shopping with us!',
                'pos_invoice_format'       => 'seq_only',
                'pos_invoice_prefix'       => '',
                'pos_invoice_digits'       => '5',
                'pos_invoice_start_number' => '1',
                'pos_show_time'            => 'true',
                'pos_time_format'          => '12h',
                'pos_time_position'        => 'with_date',
            ],
            'assets_qr' => [
                'asset_variant_id_enabled' => 'false',
            ],
            'coupons' => [
                'pos_coupon_enabled'                => 'true',
                'pos_coupon_min_bill_amount'        => '2000.00',
                'pos_coupon_discount_type'          => 'FIXED',
                'pos_coupon_discount_value'         => '200.00',
                'pos_coupon_min_redemption_amount'  => '1000.00',
                'pos_coupon_validity_days'          => '30',
            ],
            'security' => [
                'session_timeout_mins'  => '60',
                'max_login_attempts'   => '5',
                'lockout_duration_mins' => '15',
                'force_password_change' => 'false',
            ],
            'backup' => [
                'auto_backup_enabled'       => 'true',
                'auto_backup_frequency'     => 'monthly',
                'auto_backup_day'           => '1',
                'auto_backup_weekday'       => '1',
                'auto_backup_specific_date' => '',
                'auto_backup_send_time'     => '00:00',
                'auto_backup_data_range'    => 'current_month',
                'auto_backup_range_start'   => '',
                'auto_backup_range_end'     => '',
                'auto_backup_format'        => 'ALL',
                'backup_retention_days'     => '30',
                'alert_recipients'          => 'admin@grminventory.com',
            ],
            'theme' => [
                'theme_preset'       => 'redwine',
                'theme_primary'      => '#8B0139',
                'theme_sidebar_bg'   => '#241018',
                'theme_sidebar_text' => '#D8BFC8',
                'theme_navbar_bg'    => '#FFFFFF',
                'theme_page_bg'      => '#FAF5F7',
            ],
            'printer_config' => [
                'printer_versions_json'      => '',
                'printer_active_config_json' => '',
            ],
        ];
    }

    /**
     * Built-in default color presets.
     */
    public static function getDefaultThemePresets(): array {
        return [
            'indigo' => [
                'label'        => 'Indigo Classic',
                'primary'      => '#4f46e5',
                'sidebar_bg'   => '#1e293b',
                'sidebar_text' => '#94a3b8',
                'navbar_bg'    => '#ffffff',
                'page_bg'      => '#f8fafc',
                'is_custom'    => false,
            ],
            'plum' => [
                'label'        => 'Modern Crimson Plum',
                'primary'      => '#9333ea',
                'sidebar_bg'   => '#1f1630',
                'sidebar_text' => '#b8accf',
                'navbar_bg'    => '#ffffff',
                'page_bg'      => '#faf8ff',
                'is_custom'    => false,
            ],
            'redwine' => [
                'label'        => 'Modern Crimson Plum',
                'primary'      => '#8B0139',
                'sidebar_bg'   => '#241018',
                'sidebar_text' => '#D8BFC8',
                'navbar_bg'    => '#FFFFFF',
                'page_bg'      => '#FAF5F7',
                'is_custom'    => false,
            ],
        ];
    }

    public static function getCustomThemePresets(): array {
        $raw = (string)self::get('theme_custom_presets', '[]');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $defaults = self::getDefaults()['theme'];
        $clean = [];
        foreach ($decoded as $id => $item) {
            if (!is_array($item)) {
                continue;
            }
            $presetId = preg_replace('/[^a-z0-9_-]/i', '', (string)$id);
            $label = trim((string)($item['label'] ?? ''));
            if ($presetId === '' || $label === '') {
                continue;
            }
            $clean[$presetId] = [
                'label'        => mb_substr($label, 0, 50),
                'primary'      => self::sanitizeHexColor($item['primary'] ?? null, $defaults['theme_primary']),
                'sidebar_bg'   => self::sanitizeHexColor($item['sidebar_bg'] ?? null, $defaults['theme_sidebar_bg']),
                'sidebar_text' => self::sanitizeHexColor($item['sidebar_text'] ?? null, $defaults['theme_sidebar_text']),
                'navbar_bg'    => self::sanitizeHexColor($item['navbar_bg'] ?? null, $defaults['theme_navbar_bg']),
                'page_bg'      => self::sanitizeHexColor($item['page_bg'] ?? null, $defaults['theme_page_bg']),
                'is_custom'    => true,
            ];
        }
        return $clean;
    }

    public static function getHiddenThemePresets(): array {
        $raw = (string)self::get('theme_hidden_presets', '[]');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('strval', $decoded), static fn(string $v): bool => $v !== '')));
    }

    /**
     * Active quick color presets (visible built-ins + customer-saved custom presets).
     */
    public static function getThemePresets(): array {
        $hidden = self::getHiddenThemePresets();
        $visibleDefaults = array_filter(
            self::getDefaultThemePresets(),
            static fn(array $preset, string $id): bool => !in_array($id, $hidden, true),
            ARRAY_FILTER_USE_BOTH
        );
        return array_merge($visibleDefaults, self::getCustomThemePresets());
    }

    public static function saveCustomThemePreset(string $label, array $colors, bool $applyNow = true): string {
        $cleanLabel = trim(preg_replace('/\s+/', ' ', $label) ?? '');
        if ($cleanLabel === '') {
            throw new InvalidArgumentException('Preset name is required.');
        }
        $cleanLabel = mb_substr($cleanLabel, 0, 50);

        $defaults = self::getDefaults()['theme'];
        $sanitized = [
            'label'        => $cleanLabel,
            'primary'      => self::sanitizeHexColor($colors['primary'] ?? null, $defaults['theme_primary']),
            'sidebar_bg'   => self::sanitizeHexColor($colors['sidebar_bg'] ?? null, $defaults['theme_sidebar_bg']),
            'sidebar_text' => self::sanitizeHexColor($colors['sidebar_text'] ?? null, $defaults['theme_sidebar_text']),
            'navbar_bg'    => self::sanitizeHexColor($colors['navbar_bg'] ?? null, $defaults['theme_navbar_bg']),
            'page_bg'      => self::sanitizeHexColor($colors['page_bg'] ?? null, $defaults['theme_page_bg']),
            'is_custom'    => true,
        ];

        $customPresets = self::getCustomThemePresets();
        $slugBase = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '_', $cleanLabel), '_'));
        if ($slugBase === '') {
            $slugBase = 'palette';
        }
        $presetId = 'custom_' . $slugBase;
        $counter = 2;
        while (isset($customPresets[$presetId]) || isset(self::getDefaultThemePresets()[$presetId])) {
            $presetId = 'custom_' . $slugBase . '_' . ($counter++);
        }

        $customPresets[$presetId] = $sanitized;
        $payload = ['theme_custom_presets' => json_encode($customPresets)];

        if ($applyNow) {
            $payload['theme_preset']       = $presetId;
            $payload['theme_primary']      = $sanitized['primary'];
            $payload['theme_sidebar_bg']   = $sanitized['sidebar_bg'];
            $payload['theme_sidebar_text'] = $sanitized['sidebar_text'];
            $payload['theme_navbar_bg']    = $sanitized['navbar_bg'];
            $payload['theme_page_bg']      = $sanitized['page_bg'];
        }

        self::updateGroup('theme', $payload);
        return $presetId;
    }

    public static function deleteThemePreset(string $presetId): bool {
        $cleanId = preg_replace('/[^a-z0-9_-]/i', '', trim($presetId));
        if ($cleanId === '') {
            return false;
        }

        $customPresets = self::getCustomThemePresets();
        $defaultPresets = self::getDefaultThemePresets();
        $payload = [];
        $deleted = false;

        if (isset($customPresets[$cleanId])) {
            unset($customPresets[$cleanId]);
            $payload['theme_custom_presets'] = json_encode($customPresets);
            $deleted = true;
        } elseif (isset($defaultPresets[$cleanId])) {
            $hidden = self::getHiddenThemePresets();
            if (!in_array($cleanId, $hidden, true)) {
                $hidden[] = $cleanId;
            }
            $payload['theme_hidden_presets'] = json_encode(array_values($hidden));
            $deleted = true;
        }

        if (!$deleted) {
            return false;
        }

        if ((string)self::get('theme_preset', 'redwine') === $cleanId) {
            $payload['theme_preset'] = 'custom';
        }

        return self::updateGroup('theme', $payload);
    }

    public static function sanitizeHexColor(?string $value, string $fallback): string {
        $candidate = trim((string)$value);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $candidate)) {
            return strtolower($candidate);
        }
        return strtolower($fallback);
    }

    public static function hexToRgbString(string $hex): string {
        $hex = ltrim(self::sanitizeHexColor($hex, '#4f46e5'), '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return "{$r}, {$g}, {$b}";
    }

    public static function adjustHexBrightness(string $hex, int $steps): string {
        $hex = ltrim(self::sanitizeHexColor($hex, '#4f46e5'), '#');
        $r = max(0, min(255, hexdec(substr($hex, 0, 2)) + $steps));
        $g = max(0, min(255, hexdec(substr($hex, 2, 2)) + $steps));
        $b = max(0, min(255, hexdec(substr($hex, 4, 2)) + $steps));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    public static function mixWithWhite(string $hex, float $whiteRatio = 0.90): string {
        $hex = ltrim(self::sanitizeHexColor($hex, '#4f46e5'), '#');
        $ratio = max(0.0, min(1.0, $whiteRatio));
        $r = (int)round(hexdec(substr($hex, 0, 2)) * (1 - $ratio) + 255 * $ratio);
        $g = (int)round(hexdec(substr($hex, 2, 2)) * (1 - $ratio) + 255 * $ratio);
        $b = (int)round(hexdec(substr($hex, 4, 2)) * (1 - $ratio) + 255 * $ratio);
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Resolve active theme colors and derived CSS variables safely.
     */
    public static function getThemeConfig(): array {
        $defaults = self::getDefaults()['theme'];
        $presets = self::getThemePresets();
        $presetKey = trim((string)self::get('theme_preset', $defaults['theme_preset']));
        if ($presetKey !== 'custom' && !isset($presets[$presetKey])) {
            $presetKey = $defaults['theme_preset'];
        }

        $primary     = self::sanitizeHexColor((string)self::get('theme_primary', $defaults['theme_primary']), $defaults['theme_primary']);
        $sidebarBg   = self::sanitizeHexColor((string)self::get('theme_sidebar_bg', $defaults['theme_sidebar_bg']), $defaults['theme_sidebar_bg']);
        $sidebarText = self::sanitizeHexColor((string)self::get('theme_sidebar_text', $defaults['theme_sidebar_text']), $defaults['theme_sidebar_text']);
        $navbarBg    = self::sanitizeHexColor((string)self::get('theme_navbar_bg', $defaults['theme_navbar_bg']), $defaults['theme_navbar_bg']);
        $pageBg      = self::sanitizeHexColor((string)self::get('theme_page_bg', $defaults['theme_page_bg']), $defaults['theme_page_bg']);

        return [
            'preset'        => $presetKey,
            'primary'       => $primary,
            'primary_hover' => self::adjustHexBrightness($primary, -18),
            'primary_light' => self::mixWithWhite($primary, 0.90),
            'primary_tint'  => self::mixWithWhite($primary, 0.45),
            'primary_rgb'   => self::hexToRgbString($primary),
            'sidebar_bg'    => $sidebarBg,
            'sidebar_text'  => $sidebarText,
            'navbar_bg'     => $navbarBg,
            'page_bg'       => $pageBg,
        ];
    }

    /**
     * Normalize POS thermal receipt settings for storage and rendering.
     */
    public static function sanitizePosReceiptInput(array $input): array {
        $defaults = self::getDefaults()['pos_terminal'];

        $paperWidth = trim((string)($input['pos_paper_width'] ?? $defaults['pos_paper_width']));
        if (!in_array($paperWidth, ['58mm', '80mm'], true)) {
            $paperWidth = '80mm';
        }

        $fontFamily = strtolower(trim((string)($input['pos_font_family'] ?? $defaults['pos_font_family'])));
        if (!in_array($fontFamily, ['monospace', 'sans', 'serif'], true)) {
            $fontFamily = 'monospace';
        }

        $rawSize = is_numeric($input['pos_font_size'] ?? null) ? (float)$input['pos_font_size'] : 12.5;
        $fontSize = round(max(8.0, min(24.0, $rawSize)), 1);

        $fontWeight = trim((string)($input['pos_font_weight'] ?? $defaults['pos_font_weight']));
        if (!in_array($fontWeight, ['400', '500', '600', '700', '800'], true)) {
            $fontWeight = '500';
        }

        $fontDarkness = strtolower(trim((string)($input['pos_font_darkness'] ?? $defaults['pos_font_darkness'])));
        if (!in_array($fontDarkness, ['standard', 'dark', 'extra_dark', 'ultra_black'], true)) {
            $fontDarkness = 'dark';
        }

        $rawLineHeight = is_numeric($input['pos_line_height'] ?? null) ? (float)$input['pos_line_height'] : 1.35;
        $lineHeight = round(max(1.0, min(2.2, $rawLineHeight)), 2);

        $rawLeft = is_numeric($input['pos_margin_left'] ?? null) ? (float)$input['pos_margin_left'] : 2.0;
        $marginLeft = round(max(-8.0, min(20.0, $rawLeft)), 1);

        $rawRight = is_numeric($input['pos_margin_right'] ?? null) ? (float)$input['pos_margin_right'] : 2.0;
        $marginRight = round(max(-8.0, min(20.0, $rawRight)), 1);

        $toBoolStr = static function ($val, string $fallback = 'false'): string {
            if (is_bool($val)) return $val ? 'true' : 'false';
            $str = strtolower(trim((string)$val));
            if ($str === 'true' || $str === '1' || $str === 'on') return 'true';
            if ($str === 'false' || $str === '0' || $str === 'off') return 'false';
            return $fallback;
        };

        $clampFloat = static function ($val, float $defaultVal, float $min, float $max, int $precision = 1): float {
            $num = is_numeric($val) ? (float)$val : $defaultVal;
            return round(max($min, min($max, $num)), $precision);
        };
        $sanitizePlacement = static function (string $key, array $allowed, string $fallback) use ($input, $defaults): string {
            $val = strtolower(trim((string)($input[$key] ?? $defaults[$key] ?? $fallback)));
            return in_array($val, $allowed, true) ? $val : $fallback;
        };

        $qtyPosition = $sanitizePlacement('pos_total_qty_position', ['above_subtotal', 'below_net', 'table_footer', 'customer_row'], 'above_subtotal');
        $couponPosition = $sanitizePlacement('pos_coupon_position', ['totals_row', 'totals_col', 'header_col', 'table_footer', 'below_net'], 'totals_row');
        $discountPosition = $sanitizePlacement('pos_discount_position', ['totals_row', 'item_col', 'item_row', 'header_col', 'below_net'], 'totals_row');
        $fieldPositions = ['totals_row', 'totals_col', 'item_col', 'item_row', 'header_col', 'table_footer', 'below_net'];
        $sellingPricePosition = $sanitizePlacement('pos_selling_price_position', $fieldPositions, 'item_col');
        $gstPosition = $sanitizePlacement('pos_gst_position', $fieldPositions, 'totals_row');
        $taxAddedPosition = $sanitizePlacement('pos_tax_added_position', $fieldPositions, 'totals_row');

        $couponFontSize = $clampFloat($input['pos_coupon_font_size'] ?? null, (float)$defaults['pos_coupon_font_size'], 7.0, 22.0, 1);
        $exchangeFontSize = $clampFloat($input['pos_exchange_font_size'] ?? null, (float)$defaults['pos_exchange_font_size'], 7.0, 22.0, 1);
        $remainingFontSize = $clampFloat($input['pos_remaining_font_size'] ?? null, (float)$defaults['pos_remaining_font_size'], 7.0, 22.0, 1);

        $defaultColOrder = ['item', 'qty', 'mrp', 'disc', 'sell', 'gst', 'tax_added', 'amt'];
        $rawColOrder = explode(',', strtolower(trim((string)($input['pos_column_order'] ?? $defaults['pos_column_order']))));
        $colOrder = [];
        foreach ($rawColOrder as $colKey) {
            $colKey = trim($colKey);
            if (in_array($colKey, $defaultColOrder, true) && !in_array($colKey, $colOrder, true)) {
                $colOrder[] = $colKey;
            }
        }
        foreach ($defaultColOrder as $colKey) {
            if (!in_array($colKey, $colOrder, true)) {
                $colOrder[] = $colKey;
            }
        }
        $cleanLabels = [];
        $labelLimits = [
            'pos_col_label_item'      => 24,
            'pos_col_label_qty'       => 24,
            'pos_col_label_mrp'       => 24,
            'pos_col_label_disc'      => 24,
            'pos_col_label_sell'      => 24,
            'pos_col_label_gst'       => 24,
            'pos_col_label_tax_added' => 24,
            'pos_col_label_amt'       => 24,
            'pos_label_taxable'       => 48,
            'pos_label_cgst'          => 48,
            'pos_label_sgst'          => 48,
            'pos_label_total_gst'     => 48,
            'pos_label_tax_added'     => 48,
            'pos_label_selling'       => 48,
            'pos_label_discount'      => 48,
            'pos_label_coupon'        => 48,
            'pos_label_net_amount'    => 48,
        ];
        foreach ($labelLimits as $lKey => $maxLen) {
            $val = trim((string)($input[$lKey] ?? $defaults[$lKey]));
            if ($val === '') {
                $val = $defaults[$lKey];
            }
            $cleanLabels[$lKey] = mb_substr($val, 0, $maxLen);
        }

        $headerText = trim((string)($input['pos_receipt_header'] ?? $defaults['pos_receipt_header']));
        if ($headerText === '') {
            $headerText = $defaults['pos_receipt_header'];
        }
        $headerText = mb_substr($headerText, 0, 120);

        $footerText = trim((string)($input['pos_receipt_footer'] ?? $defaults['pos_receipt_footer']));
        $footerText = mb_substr($footerText, 0, 180);

        $invoiceFormat = strtolower(trim((string)($input['pos_invoice_format'] ?? $defaults['pos_invoice_format'])));
        if (!in_array($invoiceFormat, ['seq_only', 'prefix_seq', 'prefix_year_seq', 'legacy_timestamp'], true)) {
            $invoiceFormat = 'seq_only';
        }
        $invoicePrefixRaw = trim((string)($input['pos_invoice_prefix'] ?? $defaults['pos_invoice_prefix']));
        $invoicePrefixClean = strtoupper((string)preg_replace('/[^A-Za-z0-9\-_]/', '', $invoicePrefixRaw));
        $invoicePrefixClean = rtrim(substr($invoicePrefixClean, 0, 12), '-');

        $invoiceDigits = is_numeric($input['pos_invoice_digits'] ?? null) ? (int)$input['pos_invoice_digits'] : (int)$defaults['pos_invoice_digits'];
        $invoiceDigits = max(3, min(10, $invoiceDigits));

        $invoiceStart = is_numeric($input['pos_invoice_start_number'] ?? null) ? (int)$input['pos_invoice_start_number'] : (int)$defaults['pos_invoice_start_number'];
        $invoiceStart = max(1, min(99999999, $invoiceStart));

        $timeFormat = strtolower(trim((string)($input['pos_time_format'] ?? $defaults['pos_time_format'])));
        if (!in_array($timeFormat, ['12h', '12h_sec', '24h', '24h_sec'], true)) {
            $timeFormat = '12h';
        }
        $timePosition = strtolower(trim((string)($input['pos_time_position'] ?? $defaults['pos_time_position'])));
        if (!in_array($timePosition, ['with_date', 'below_date'], true)) {
            $timePosition = 'with_date';
        }

        return array_merge([
            'pos_paper_width'            => $paperWidth,
            'pos_font_family'            => $fontFamily,
            'pos_font_size'              => (string)$fontSize,
            'pos_font_weight'            => $fontWeight,
            'pos_font_darkness'          => $fontDarkness,
            'pos_line_height'            => (string)$lineHeight,
            'pos_margin_left'            => (string)$marginLeft,
            'pos_margin_right'           => (string)$marginRight,
            'pos_force_bold'             => $toBoolStr($input['pos_force_bold'] ?? 'false', 'false'),
            'pos_show_logo'              => $toBoolStr($input['pos_show_logo'] ?? 'true', 'true'),
            'pos_show_gstin'             => $toBoolStr($input['pos_show_gstin'] ?? 'true', 'true'),
            'pos_show_hsn'               => $toBoolStr($input['pos_show_hsn'] ?? 'true', 'true'),
            'pos_show_variant_id'        => $toBoolStr($input['pos_show_variant_id'] ?? 'true', 'true'),
            'pos_show_total_qty'         => $toBoolStr($input['pos_show_total_qty'] ?? 'true', 'true'),
            'pos_total_qty_position'     => $qtyPosition,
            'pos_show_coupon'            => $toBoolStr($input['pos_show_coupon'] ?? 'true', 'true'),
            'pos_coupon_position'        => $couponPosition,
            'pos_show_discount'          => $toBoolStr($input['pos_show_discount'] ?? 'true', 'true'),
            'pos_discount_position'      => $discountPosition,
            'pos_show_selling_price'     => $toBoolStr($input['pos_show_selling_price'] ?? 'true', 'true'),
            'pos_selling_price_position' => $sellingPricePosition,
            'pos_show_gst'               => $toBoolStr($input['pos_show_gst'] ?? 'true', 'true'),
            'pos_gst_position'           => $gstPosition,
            'pos_show_tax_added_amount'  => $toBoolStr($input['pos_show_tax_added_amount'] ?? 'true', 'true'),
            'pos_tax_added_position'     => $taxAddedPosition,
            'pos_coupon_font_size'       => (string)$couponFontSize,
            'pos_exchange_font_size'     => (string)$exchangeFontSize,
            'pos_remaining_font_size'    => (string)$remainingFontSize,
            'pos_column_order'           => implode(',', $colOrder),
            'pos_show_cgst'              => $toBoolStr($input['pos_show_cgst'] ?? 'true', 'true'),
            'pos_show_cgst_pct'          => $toBoolStr($input['pos_show_cgst_pct'] ?? 'true', 'true'),
            'pos_show_sgst'              => $toBoolStr($input['pos_show_sgst'] ?? 'true', 'true'),
            'pos_show_sgst_pct'          => $toBoolStr($input['pos_show_sgst_pct'] ?? 'true', 'true'),
            'pos_receipt_header'         => $headerText,
            'pos_receipt_footer'         => $footerText,
            'pos_invoice_format'         => $invoiceFormat,
            'pos_invoice_prefix'         => $invoicePrefixClean,
            'pos_invoice_digits'         => (string)$invoiceDigits,
            'pos_invoice_start_number'   => (string)$invoiceStart,
            'pos_show_time'              => $toBoolStr($input['pos_show_time'] ?? 'true', 'true'),
            'pos_time_format'            => $timeFormat,
            'pos_time_position'          => $timePosition,
        ], $cleanLabels);
    }

    /**
     * Get resolved POS thermal receipt configuration for templates & print scripts.
     */
    public static function getPosReceiptConfig(): array {
        $defaults = self::getDefaults()['pos_terminal'];
        $raw = [];
        foreach (array_keys($defaults) as $key) {
            $raw[$key] = self::get($key, $defaults[$key]);
        }
        if (self::get('pos_force_bold', null) === null && self::get('pos_bolder', null) !== null) {
            $raw['pos_force_bold'] = self::get('pos_bolder');
        }
        $clean = self::sanitizePosReceiptInput($raw);

        $familyCssMap = [
            'monospace' => 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
            'sans'      => 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
            'serif'     => 'Georgia, Cambria, "Times New Roman", Times, serif',
        ];
        $darknessMap = [
            'standard'    => ['ink' => '#334155', 'muted' => '#64748b', 'border' => '#cbd5e1', 'stroke' => '0px'],
            'dark'        => ['ink' => '#111827', 'muted' => '#374151', 'border' => '#94a3b8', 'stroke' => '0px'],
            'extra_dark'  => ['ink' => '#000000', 'muted' => '#000000', 'border' => '#475569', 'stroke' => '0.2px'],
            'ultra_black' => ['ink' => '#000000', 'muted' => '#000000', 'border' => '#000000', 'stroke' => '0.4px'],
        ];
        $forceBold = ($clean['pos_force_bold'] === 'true');
        $darknessKey = $clean['pos_font_darkness'];
        if ($forceBold && ($darknessKey === 'standard' || $darknessKey === 'dark')) {
            $darknessKey = 'extra_dark';
        }
        $darkSpec = $darknessMap[$darknessKey] ?? $darknessMap['dark'];
        $baseWeight = (int)$clean['pos_font_weight'];
        $effectiveWeight = $forceBold ? max(700, $baseWeight) : $baseWeight;
        $fontSizeVal = (float)$clean['pos_font_size'];
        $marginLeftVal = (float)$clean['pos_margin_left'];
        $marginRightVal = (float)$clean['pos_margin_right'];
        $showDiscount = ($clean['pos_show_discount'] === 'true');
        $showSellingPrice = ($clean['pos_show_selling_price'] === 'true');
        $showGst = ($clean['pos_show_gst'] === 'true');
        $showTaxAdded = ($clean['pos_show_tax_added_amount'] === 'true');
        $extraColsCount = ($showDiscount && $clean['pos_discount_position'] === 'item_col' ? 1 : 0)
            + ($showSellingPrice && $clean['pos_selling_price_position'] === 'item_col' ? 1 : 0)
            + ($showGst && $clean['pos_gst_position'] === 'item_col' ? 1 : 0)
            + ($showTaxAdded && $clean['pos_tax_added_position'] === 'item_col' ? 1 : 0);
        $colExtraPx = $extraColsCount * 52;
        $basePaperPx = ($clean['pos_paper_width'] === '58mm' ? 300 : 390) + $colExtraPx;
        $extraSizePx = max(0.0, $fontSizeVal - 12.5) * 14.0;
        $extraPadPx = max(0.0, ($marginLeftVal + $marginRightVal) - 4.0) * 3.78;
        $previewMaxPx = (int)min(720, max($basePaperPx, round($basePaperPx + $extraSizePx + $extraPadPx)));
        $popupMaxPx = (int)min(800, max(440, $previewMaxPx + 90));

        return [
            'paper_width'            => $clean['pos_paper_width'],
            'content_width'          => $clean['pos_paper_width'] === '58mm' ? '54mm' : '76mm',
            'preview_max_px'         => $previewMaxPx,
            'popup_max_px'           => $popupMaxPx,
            'font_family'            => $clean['pos_font_family'],
            'font_family_css'        => $familyCssMap[$clean['pos_font_family']] ?? $familyCssMap['monospace'],
            'font_size'              => $fontSizeVal,
            'font_weight'            => $baseWeight,
            'effective_weight'       => $effectiveWeight,
            'font_darkness'          => $clean['pos_font_darkness'],
            'ink_color'              => $darkSpec['ink'],
            'muted_color'            => $darkSpec['muted'],
            'border_color'           => $darkSpec['border'],
            'text_stroke'            => $darkSpec['stroke'],
            'line_height'            => (float)$clean['pos_line_height'],
            'margin_left'            => $marginLeftVal,
            'margin_right'           => $marginRightVal,
            'force_bold'             => $forceBold,
            'show_logo'              => $clean['pos_show_logo'] === 'true',
            'show_gstin'             => $clean['pos_show_gstin'] === 'true',
            'show_hsn'               => $clean['pos_show_hsn'] === 'true',
            'show_variant_id'        => $clean['pos_show_variant_id'] === 'true',
            'show_total_qty'         => $clean['pos_show_total_qty'] === 'true',
            'total_qty_position'     => $clean['pos_total_qty_position'],
            'show_coupon'            => $clean['pos_show_coupon'] === 'true',
            'coupon_position'        => $clean['pos_coupon_position'],
            'show_discount'          => $showDiscount,
            'discount_position'      => $clean['pos_discount_position'],
            'show_selling_price'     => $showSellingPrice,
            'selling_price_position' => $clean['pos_selling_price_position'],
            'show_gst'               => $showGst,
            'gst_position'           => $clean['pos_gst_position'],
            'show_tax_added_amount'  => $showTaxAdded,
            'tax_added_position'     => $clean['pos_tax_added_position'],
            'coupon_font_size'       => (float)$clean['pos_coupon_font_size'],
            'exchange_font_size'     => (float)$clean['pos_exchange_font_size'],
            'remaining_font_size'    => (float)$clean['pos_remaining_font_size'],
            'column_order_str'       => $clean['pos_column_order'],
            'column_order'           => explode(',', $clean['pos_column_order']),
            'show_cgst'              => $clean['pos_show_cgst'] === 'true',
            'show_cgst_pct'          => $clean['pos_show_cgst_pct'] === 'true',
            'show_sgst'              => $clean['pos_show_sgst'] === 'true',
            'show_sgst_pct'          => $clean['pos_show_sgst_pct'] === 'true',
            'col_labels'             => [
                'item'      => $clean['pos_col_label_item'],
                'qty'       => $clean['pos_col_label_qty'],
                'mrp'       => $clean['pos_col_label_mrp'],
                'disc'      => $clean['pos_col_label_disc'],
                'sell'      => $clean['pos_col_label_sell'],
                'gst'       => $clean['pos_col_label_gst'],
                'tax_added' => $clean['pos_col_label_tax_added'],
                'amt'       => $clean['pos_col_label_amt'],
            ],
            'field_labels'           => [
                'taxable'    => $clean['pos_label_taxable'],
                'cgst'       => $clean['pos_label_cgst'],
                'sgst'       => $clean['pos_label_sgst'],
                'total_gst'  => $clean['pos_label_total_gst'],
                'tax_added'  => $clean['pos_label_tax_added'],
                'selling'    => $clean['pos_label_selling'],
                'discount'   => $clean['pos_label_discount'],
                'coupon'     => $clean['pos_label_coupon'],
                'net_amount' => $clean['pos_label_net_amount'],
            ],
            'header_text'            => $clean['pos_receipt_header'],
            'footer_text'            => $clean['pos_receipt_footer'],
            'invoice_format'         => $clean['pos_invoice_format'],
            'invoice_prefix'         => $clean['pos_invoice_prefix'],
            'invoice_digits'         => (int)$clean['pos_invoice_digits'],
            'invoice_start_number'   => (int)$clean['pos_invoice_start_number'],
            'show_time'              => $clean['pos_show_time'] === 'true',
            'time_format'            => $clean['pos_time_format'],
            'time_php_format'        => match ($clean['pos_time_format']) {
                '12h_sec' => 'h:i:s A',
                '24h'     => 'H:i',
                '24h_sec' => 'H:i:s',
                default   => 'h:i A',
            },
            'time_position'          => $clean['pos_time_position'],
        ];
    }

    /**
     * Resolve effective invoice prefix from POS Terminal config or active concern.
     */
    public static function resolvePosInvoicePrefix(array $posCfg, ?array $activeConcern = null): string {
        $custom = trim((string)($posCfg['invoice_prefix'] ?? ''));
        if ($custom !== '') {
            return rtrim($custom, '-');
        }
        $concernPrefix = trim((string)($activeConcern['invoice_prefix'] ?? ''));
        if ($concernPrefix !== '') {
            return rtrim($concernPrefix, '-');
        }
        return 'PB';
    }

    /**
     * Format a sequential integer as an invoice number according to POS Terminal settings.
     */
    public static function formatPosBillNumber(int $sequence, array $posCfg, ?array $activeConcern = null): string {
        $digits = max(3, min(10, (int)($posCfg['invoice_digits'] ?? 5)));
        $format = (string)($posCfg['invoice_format'] ?? 'seq_only');
        $seqStr = str_pad((string)max(1, $sequence), $digits, '0', STR_PAD_LEFT);

        if ($format === 'seq_only') {
            return $seqStr;
        }
        $prefix = self::resolvePosInvoicePrefix($posCfg, $activeConcern);
        if ($format === 'prefix_year_seq') {
            return $prefix . '-' . date('y') . '-' . $seqStr;
        }
        return $prefix . '-' . $seqStr;
    }

    /**
     * Generate the next unique invoice / bill number using dynamic POS Terminal settings.
     */
    public static function generateNextPosBillNumber(?array $activeConcern = null): string {
        $posCfg = self::getPosReceiptConfig();
        $format = (string)($posCfg['invoice_format'] ?? 'seq_only');
        $prefix = self::resolvePosInvoicePrefix($posCfg, $activeConcern);

        if ($format === 'legacy_timestamp') {
            $candidate = $prefix . '-' . date('Y') . '-' . date('mdHis') . '-' . random_int(10, 99);
            while (Database::fetchOne("SELECT id FROM production_bills WHERE bill_number = ? LIMIT 1", [$candidate])) {
                $candidate = $prefix . '-' . date('Y') . '-' . date('mdHis') . '-' . random_int(10, 99);
            }
            return $candidate;
        }

        $startSeq = max(1, (int)($posCfg['invoice_start_number'] ?? 1));
        $maxSeq = 0;

        if ($format === 'seq_only') {
            $rows = Database::fetchAll(
                "SELECT bill_number FROM production_bills WHERE bill_number REGEXP '^[0-9]{1,10}$' ORDER BY id DESC LIMIT 200"
            ) ?: [];
            $pattern = '/^(\d{1,10})$/';
        } elseif ($format === 'prefix_year_seq') {
            $head = $prefix . '-' . date('y') . '-';
            $rows = Database::fetchAll(
                "SELECT bill_number FROM production_bills WHERE bill_number LIKE ? ORDER BY id DESC LIMIT 200",
                [$head . '%']
            ) ?: [];
            $pattern = '/^' . preg_quote($head, '/') . '(\d{1,10})$/i';
        } else {
            $head = $prefix . '-';
            $rows = Database::fetchAll(
                "SELECT bill_number FROM production_bills WHERE bill_number LIKE ? ORDER BY id DESC LIMIT 200",
                [$head . '%']
            ) ?: [];
            $pattern = '/^' . preg_quote($head, '/') . '(\d{1,10})$/i';
        }

        foreach ($rows as $row) {
            $bn = trim((string)($row['bill_number'] ?? ''));
            if (preg_match($pattern, $bn, $m)) {
                $val = (int)$m[1];
                if ($val > $maxSeq && $val < 999999999) {
                    $maxSeq = $val;
                }
            }
        }

        $nextSeq = max($startSeq, $maxSeq + 1);
        $candidate = self::formatPosBillNumber($nextSeq, $posCfg, $activeConcern);
        while (Database::fetchOne("SELECT id FROM production_bills WHERE bill_number = ? LIMIT 1", [$candidate])) {
            $nextSeq++;
            $candidate = self::formatPosBillNumber($nextSeq, $posCfg, $activeConcern);
        }
        return $candidate;
    }

    /**
     * Canonical default TSC / sticker label layout configuration.
     */
    public static function getDefaultPrinterConfig(): array {
        return [
            'widthMm'       => 40.0,
            'heightMm'      => 25.0,
            'columns'       => 2,
            'gapMm'         => 2.0,
            'col2ShiftDots' => 0,
            'qrX'           => 16,
            'qrY'           => 34,
            'qrCell'        => 3,
            'codeX'         => 16,
            'codeY'         => 128,
            'textX'         => 116,
            'font'          => 2,
            'headerX'       => 116,
            'headerY'       => 14,
            'headerFont'    => 6.0,
            'titleX'        => 116,
            'titleY'        => 34,
            'titleFont'     => 7.0,
            'variantX'      => 116,
            'variantY'      => 58,
            'variantFont'   => 6.0,
            'dateX'         => 116,
            'dateY'         => 84,
            'dateFont'      => 5.5,
            'mrpX'          => 116,
            'mrpY'          => 106,
            'mrpFont'       => 6.0,
            'discX'         => 116,
            'discY'         => 128,
            'discFont'      => 6.0,
            'headerText'    => 'GRM APPARELS',
            'showHeader'    => true,
            'showCode'      => true,
            'showDate'      => true,
            'showMrp'       => true,
            'showDisc'      => true,
        ];
    }

    /**
     * Default list of printer layout versions.
     */
    public static function getDefaultPrinterVersions(): array {
        return [
            [
                'id'     => 'v1',
                'name'   => 'Version 1 (Default)',
                'active' => true,
                'config' => self::getDefaultPrinterConfig(),
            ],
        ];
    }

    /**
     * Sanitize a single printer layout config array against defaults.
     */
    public static function sanitizePrinterConfig(array $cfg): array {
        $def = self::getDefaultPrinterConfig();
        $num = static function ($key, float $min, float $max, int $precision = 1) use ($cfg, $def): float {
            $raw = $cfg[$key] ?? $def[$key];
            $val = is_numeric($raw) ? (float)$raw : (float)$def[$key];
            $val = max($min, min($max, $val));
            return $precision === 0 ? (float)round($val) : round($val, $precision);
        };
        $intVal = static function ($key, int $min, int $max) use ($cfg, $def): int {
            $raw = $cfg[$key] ?? $def[$key];
            $val = is_numeric($raw) ? (int)round((float)$raw) : (int)$def[$key];
            return max($min, min($max, $val));
        };
        $boolVal = static function ($key) use ($cfg, $def): bool {
            if (!array_key_exists($key, $cfg)) return (bool)$def[$key];
            $v = $cfg[$key];
            if (is_bool($v)) return $v;
            return in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
        };

        $columns = $intVal('columns', 1, 2);
        $qrCell  = $intVal('qrCell', 2, 5);
        $font    = $intVal('font', 1, 3);
        $headerText = trim((string)($cfg['headerText'] ?? $def['headerText']));
        if ($headerText === '') $headerText = $def['headerText'];
        $headerText = mb_substr($headerText, 0, 30);

        return [
            'widthMm'       => $num('widthMm', 15, 110, 1),
            'heightMm'      => $num('heightMm', 15, 150, 1),
            'columns'       => $columns,
            'gapMm'         => $num('gapMm', 0, 15, 1),
            'col2ShiftDots' => $intVal('col2ShiftDots', -150, 150),
            'qrX'           => $intVal('qrX', 0, 300),
            'qrY'           => $intVal('qrY', 0, 300),
            'qrCell'        => $qrCell,
            'codeX'         => $intVal('codeX', 0, 300),
            'codeY'         => $intVal('codeY', 0, 300),
            'textX'         => $intVal('textX', 20, 300),
            'font'          => $font,
            'headerX'       => $intVal('headerX', 0, 300),
            'headerY'       => $intVal('headerY', 0, 300),
            'headerFont'    => $num('headerFont', 4, 24, 1),
            'titleX'        => $intVal('titleX', 0, 300),
            'titleY'        => $intVal('titleY', 0, 300),
            'titleFont'     => $num('titleFont', 4, 24, 1),
            'variantX'      => $intVal('variantX', 0, 300),
            'variantY'      => $intVal('variantY', 0, 300),
            'variantFont'   => $num('variantFont', 4, 24, 1),
            'dateX'         => $intVal('dateX', 0, 300),
            'dateY'         => $intVal('dateY', 0, 300),
            'dateFont'      => $num('dateFont', 4, 24, 1),
            'mrpX'          => $intVal('mrpX', 0, 300),
            'mrpY'          => $intVal('mrpY', 0, 300),
            'mrpFont'       => $num('mrpFont', 4, 24, 1),
            'discX'         => $intVal('discX', 0, 300),
            'discY'         => $intVal('discY', 0, 300),
            'discFont'      => $num('discFont', 4, 24, 1),
            'headerText'    => $headerText,
            'showHeader'    => $boolVal('showHeader'),
            'showCode'      => $boolVal('showCode'),
            'showDate'      => $boolVal('showDate'),
            'showMrp'       => $boolVal('showMrp'),
            'showDisc'      => $boolVal('showDisc'),
        ];
    }

    /**
     * Sanitize an array of printer layout versions and guarantee one active version.
     */
    public static function sanitizePrinterVersions(array $versions): array {
        $clean = [];
        $seenIds = [];
        foreach ($versions as $idx => $item) {
            if (!is_array($item)) continue;
            $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['id'] ?? ''));
            if ($id === '' || isset($seenIds[$id])) {
                $id = 'v' . ($idx + 1) . '_' . substr(md5((string)$idx . microtime(true)), 0, 6);
            }
            $seenIds[$id] = true;
            $name = trim((string)($item['name'] ?? ''));
            if ($name === '') $name = 'Version ' . (count($clean) + 1);
            $name = mb_substr($name, 0, 80);
            $cfg = is_array($item['config'] ?? null) ? $item['config'] : [];

            $clean[] = [
                'id'     => $id,
                'name'   => $name,
                'active' => !empty($item['active']),
                'config' => self::sanitizePrinterConfig($cfg),
            ];
        }

        if (!$clean) {
            return self::getDefaultPrinterVersions();
        }

        $activeFound = false;
        foreach ($clean as &$v) {
            if ($v['active'] && !$activeFound) {
                $activeFound = true;
            } else {
                $v['active'] = false;
            }
        }
        unset($v);
        if (!$activeFound) {
            $clean[0]['active'] = true;
        }
        return $clean;
    }

    /**
     * Load printer versions stored in DB. Returns [] if not yet seeded/saved in DB.
     */
    public static function getPrinterVersions(): array {
        $raw = trim((string)self::get('printer_versions_json', ''));
        if ($raw === '') return [];
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !$decoded) return [];
        return self::sanitizePrinterVersions($decoded);
    }

    /**
     * Load the active printer config from DB (or defaults if not yet saved).
     */
    public static function getActivePrinterConfig(): array {
        $versions = self::getPrinterVersions();
        foreach ($versions as $v) {
            if (!empty($v['active'])) {
                return $v['config'];
            }
        }
        $raw = trim((string)self::get('printer_active_config_json', ''));
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return self::sanitizePrinterConfig($decoded);
            }
        }
        return self::getDefaultPrinterConfig();
    }

    /**
     * Persist printer versions & active config into system_settings.
     */
    public static function savePrinterVersions(array $versions): array {
        $clean = self::sanitizePrinterVersions($versions);
        $activeConfig = self::getDefaultPrinterConfig();
        foreach ($clean as $v) {
            if (!empty($v['active'])) {
                $activeConfig = $v['config'];
                break;
            }
        }
        self::updateGroup('printer_config', [
            'printer_versions_json'      => json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'printer_active_config_json' => json_encode($activeConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        return $clean;
    }
}
