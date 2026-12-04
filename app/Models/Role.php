<?php
/**
 * Role Model
 * Handles role and permission data access.
 */

class Role {
    private static bool $scopeSchemaEnsured = false;

    /**
     * Additive compatibility for databases created before role scope fields existed.
     */
    private static function ensureScopeSchema(): void {
        if (self::$scopeSchemaEnsured) {
            return;
        }

        Database::ensureColumn('roles', 'concern_scope', "VARCHAR(20) NOT NULL DEFAULT 'ALL' AFTER `description`");
        Database::ensureColumn('roles', 'applicable_concerns', 'TEXT DEFAULT NULL AFTER `concern_scope`');
        self::$scopeSchemaEnsured = true;
    }

    /**
     * Get all roles (excluding root Super Admin).
     */
    public static function getAll(): array {
        return Database::fetchAll("SELECT * FROM roles WHERE id != 1 ORDER BY name ASC");
    }

    /**
     * Map of operational departments to their respective functional modules.
     */
    /**
     * Map of operational departments to their respective functional modules.
     */
    public const DEPT_MODULE_MAP = [
        'PRODUCTION' => [
            'production', 'sellers', 'production_purchases', 'production_purchase_mapping', 'cash_flow', 'damages', 'catalog', 'variants', 'purchased_stock', 'programs', 'cutting', 'wastage',
            'stitching', 'qc', 'inventory', 'production_expenses',
            'production_billing', 'production_returns', 'batches', 'outward', 'production_stock_requests',
            'production_hsn', 'reminders', 'qr_finder', 'reports'
        ],
        'ASSETS' => ['asset_register', 'asset_dashboard', 'asset_maintenance'],
        'GENERAL'    => [
            'dashboard', 'concerns', 'staff', 'roles', 'audit', 'settings', 'backup', 'notifications', 'qr_finder'
        ],
    ];

    /**
     * Get all active roles with their detected department scopes based on assigned permissions.
     */
    public static function getAllWithDepartmentScope(bool $onlyActive = true): array {
        $sql = "SELECT * FROM roles WHERE id != 1";
        if ($onlyActive) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY name ASC";
        $roles = Database::fetchAll($sql);

        foreach ($roles as &$role) {
            $roleId = (int)$role['id'];
            $permModules = Database::fetchAll(
                "SELECT DISTINCT p.module FROM role_permissions rp JOIN permissions p ON rp.permission_id = p.id WHERE rp.role_id = ?",
                [$roleId]
            );
            $modules = array_column($permModules, 'module');

            $matchedDepts = [];
            foreach (self::DEPT_MODULE_MAP as $deptName => $deptMods) {
                if (!empty(array_intersect($modules, $deptMods))) {
                    $matchedDepts[] = $deptName;
                }
            }

            if (empty($matchedDepts)) {
                $scope = 'ALL';
            } elseif (count($matchedDepts) === 1) {
                $scope = $matchedDepts[0];
            } else {
                $scope = 'ALL';
            }

            $role['departments'] = $matchedDepts;
            $role['primary_department'] = $scope;
            $role['modules_count'] = count($modules);
        }

        return $roles;
    }

    /**
     * Check if a role is compatible with a given department.
     */
    public static function isRoleCompatibleWithDepartment(int $roleId, string $department): bool {
        if ($roleId === 1) return true;
        $department = strtoupper($department);
        if ($department === 'GENERAL' || $department === 'ALL') return true;

        $deptMods = self::DEPT_MODULE_MAP[$department] ?? [];
        if (empty($deptMods)) return true;

        $count = (int)(Database::fetchOne(
            "SELECT COUNT(p.id) as cnt
             FROM role_permissions rp
             JOIN permissions p ON rp.permission_id = p.id
             WHERE rp.role_id = ? AND p.module IN (" . implode(',', array_fill(0, count($deptMods), '?')) . ")",
            array_merge([$roleId], $deptMods)
        )['cnt'] ?? 0);

        if ($count > 0) return true;

        $allDeptMods = array_merge(
            self::DEPT_MODULE_MAP['PRODUCTION'],
            self::DEPT_MODULE_MAP['ASSETS']
        );
        $otherDeptsCount = (int)(Database::fetchOne(
            "SELECT COUNT(p.id) as cnt
             FROM role_permissions rp
             JOIN permissions p ON rp.permission_id = p.id
             WHERE rp.role_id = ? AND p.module IN (" . implode(',', array_fill(0, count($allDeptMods), '?')) . ")",
            array_merge([$roleId], $allDeptMods)
        )['cnt'] ?? 0);

        return ($otherDeptsCount === 0);
    }

    /**
     * Filter permission IDs so that only permissions allowed for the given department are retained.
     */
    public static function filterPermissionsForDepartment(array $permissionIds, string $department): array {
        $department = strtoupper($department);
        if (empty($permissionIds) || $department === 'ALL' || $department === 'GENERAL') {
            return array_values(array_filter(array_map('intval', $permissionIds)));
        }

        $allDeptMap = self::DEPT_MODULE_MAP;
        if (!isset($allDeptMap[$department])) {
            return array_values(array_filter(array_map('intval', $permissionIds)));
        }

        $moduleDepartments = [];
        foreach ($allDeptMap as $dept => $mods) {
            foreach ($mods as $mod) {
                $moduleDepartments[$mod][] = $dept;
            }
        }

        // Fetch modules for the given permission IDs
        $cleanIds = array_values(array_filter(array_map('intval', $permissionIds)));
        if (empty($cleanIds)) return [];

        $inClause = implode(',', array_fill(0, count($cleanIds), '?'));
        $rows = Database::fetchAll(
            "SELECT id, module FROM permissions WHERE id IN ($inClause)",
            $cleanIds
        );

        $allowedIds = [];
        foreach ($rows as $row) {
            $moduleDepts = $moduleDepartments[$row['module']] ?? [];
            if ($moduleDepts && !in_array($department, $moduleDepts, true)) {
                continue;
            }
            $allowedIds[] = (int)$row['id'];
        }

        return $allowedIds;
    }

    /**
     * Get all active roles.
     */
    public static function getActive(): array {
        return self::getAllWithDepartmentScope(true);
    }

    /**
     * Find role by ID.
     */
    public static function findById(int $id): ?array {
        return Database::fetchOne("SELECT * FROM roles WHERE id = ?", [$id]);
    }

    /**
     * Create a new role.
     */
    public static function create(array $data): int {
        self::ensureScopeSchema();
        Database::execute(
            "INSERT INTO roles (name, slug, description, concern_scope, applicable_concerns, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW())",
            [
                $data['name'],
                $data['slug'],
                $data['description'] ?? '',
                $data['concern_scope'] ?? 'ALL',
                isset($data['applicable_concerns']) ? (is_array($data['applicable_concerns']) ? json_encode(array_values(array_map('intval', $data['applicable_concerns']))) : $data['applicable_concerns']) : null
            ]
        );
        return (int) Database::lastInsertId();
    }

    /**
     * Update a role.
     */
    public static function update(int $id, array $data): void {
        self::ensureScopeSchema();
        Database::execute(
            "UPDATE roles SET name = ?, slug = ?, description = ?, concern_scope = ?, applicable_concerns = ?, is_active = ? WHERE id = ?",
            [
                $data['name'],
                $data['slug'],
                $data['description'] ?? '',
                $data['concern_scope'] ?? 'ALL',
                isset($data['applicable_concerns']) ? (is_array($data['applicable_concerns']) ? json_encode(array_values(array_map('intval', $data['applicable_concerns']))) : $data['applicable_concerns']) : null,
                $data['is_active'] ?? 1,
                $id
            ]
        );
    }

    /**
     * Get map of role_id => [permission_id_1, permission_id_2, ...] for all roles.
     */
    public static function getAllRolePermissionsMap(): array {
        $rows = Database::fetchAll("SELECT role_id, permission_id FROM role_permissions");
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['role_id']][] = (int)$row['permission_id'];
        }
        return $map;
    }

    /**
     * Ensure all required module & submodule permissions exist in the database.
     * Automatically self-heals schemas across all environments (Local, Staging, Live/Hostinger).
     */
    public static function ensureRequiredPermissions(): void {
        static $ensured = false;
        if ($ensured) return;
        $ensured = true;

        $required = [
            ['production_purchases', 'view', 'View Production Purchases & Supplier Bills', 'production_purchases.view', 'sellers'],
            ['production_purchases', 'create', 'Create Production Purchase Record', 'production_purchases.create', 'sellers'],
            ['production_purchases', 'edit', 'Edit Production Purchase & Invoices', 'production_purchases.edit', 'sellers'],
            ['production_purchases', 'delete', 'Delete Production Purchase Record', 'production_purchases.delete', 'sellers'],

            ['production_purchase_mapping', 'view', 'View QR Generations', 'production_purchase_mapping.view', 'production_purchases'],
            ['production_purchase_mapping', 'create', 'Add Purchase Lines to QR Generations', 'production_purchase_mapping.create', 'production_purchases'],
            ['production_purchase_mapping', 'edit', 'Map Products & Edit QR Generations', 'production_purchase_mapping.edit', 'production_purchases'],
            ['production_purchase_mapping', 'delete', 'Remove QR Generations Lines', 'production_purchase_mapping.delete', 'production_purchases'],

            ['cash_flow', 'view', 'View Cash Management', 'cash_flow.view', 'production'],
            ['cash_flow', 'create', 'Open Shift, Record Inflow/Expense, Top Up & Bank Drop', 'cash_flow.create', 'production'],
            ['cash_flow', 'edit', 'Edit Cash Flow Entries & Reconcile Till', 'cash_flow.edit', 'production'],
            ['cash_flow', 'delete', 'Close Shift & Void Cash Flow Transactions', 'cash_flow.delete', 'production'],

            ['production_hsn', 'view', 'View HSN Codes & GST Rates', 'production_hsn.view', 'production'],
            ['production_hsn', 'create', 'Add New HSN Code Configurations', 'production_hsn.create', 'production'],
            ['production_hsn', 'edit', 'Edit HSN Details & Tax Percentages', 'production_hsn.edit', 'production'],
            ['production_hsn', 'delete', 'Delete HSN Code Configurations', 'production_hsn.delete', 'production'],

            ['reports', 'view', 'View Reports & Data Export', 'reports.view', null],

            ['production_billing', 'view', 'View Production Sales Invoices & Bills', 'production_billing.view', 'production'],
            ['production_billing', 'create', 'Create Production Billing Invoices', 'production_billing.create', 'production'],
            ['production_billing', 'edit', 'Edit Production Invoices & Pricing', 'production_billing.edit', 'production'],
            ['production_billing', 'price_edit', 'Allow Price & Discount Editing in POS Billing', 'production_billing.price_edit', 'production'],
            ['production_billing', 'delete', 'Delete Production Invoices & Cancel Bills', 'production_billing.delete', 'production'],

            ['coupons', 'view', 'View POS Coupons & Discount Rules', 'coupons.view', 'production'],
            ['coupons', 'create', 'Create POS Coupons & Discount Offers', 'coupons.create', 'production'],
            ['coupons', 'edit', 'Edit POS Coupons & Usage Limits', 'coupons.edit', 'production'],
            ['coupons', 'delete', 'Delete POS Coupons', 'coupons.delete', 'production'],

            ['reminders', 'view', 'View Product Expiry Reminders & Remaining Days', 'reminders.view', 'production'],
            ['reminders', 'create', 'Configure Expiry Reminder Thresholds', 'reminders.create', 'production'],
            ['reminders', 'edit', 'Update Expiry Dates & Reminder Settings', 'reminders.edit', 'production'],
            ['reminders', 'delete', 'Dismiss or Clear Expiry Reminder Records', 'reminders.delete', 'production'],

            ['qr_finder', 'view', 'Access Universal QR Status Finder & Export Trace Report', 'qr_finder.view', 'production'],

            ['production_returns', 'view', 'View Production Customer Returns & Exchanges', 'production_returns.view', 'production'],
            ['production_returns', 'create', 'Process Return Items & Credit Notes', 'production_returns.create', 'production'],
            ['production_returns', 'edit', 'Edit Return Status & Restock Orders', 'production_returns.edit', 'production'],
            ['production_returns', 'delete', 'Cancel & Delete Production Returns', 'production_returns.delete', 'production'],

            ['production_stock_requests', 'view', 'View Warehouse Requisitions & Indents', 'production_stock_requests.view', 'production'],
            ['production_stock_requests', 'create', 'Create Stock Request Indents', 'production_stock_requests.create', 'production'],
            ['production_stock_requests', 'edit', 'Edit & Approve Requisition Quantities', 'production_stock_requests.edit', 'production'],
            ['production_stock_requests', 'delete', 'Cancel & Reject Requisitions', 'production_stock_requests.delete', 'production'],

            ['asset_register', 'view', 'View Asset Register & Machinery Details', 'asset_register.view', 'assets'],
            ['asset_register', 'create', 'Add New Machinery & Hardware Assets', 'asset_register.create', 'assets'],
            ['asset_register', 'edit', 'Edit Asset Specifications & Valuation', 'asset_register.edit', 'assets'],
            ['asset_register', 'delete', 'Archive & Delete Equipment Assets', 'asset_register.delete', 'assets'],

            ['asset_dashboard', 'view', 'View Asset Overview KPIs & Valuation', 'asset_dashboard.view', 'assets'],
            ['asset_dashboard', 'create', 'Create Asset Widgets & Custom KPIs', 'asset_dashboard.create', 'assets'],
            ['asset_dashboard', 'edit', 'Edit Asset Valuation Metrics', 'asset_dashboard.edit', 'assets'],
            ['asset_dashboard', 'delete', 'Delete Custom Valuation Metrics', 'asset_dashboard.delete', 'assets'],

            ['whatsapp_returned_products', 'view', 'View WhatsApp Returned Parcels & Products', 'whatsapp_returned_products.view', 'whatsapp_returns'],
            ['whatsapp_returned_products', 'create', 'Inward & Log WhatsApp Returns', 'whatsapp_returned_products.create', 'whatsapp_returns'],
            ['whatsapp_returned_products', 'edit', 'Inspect & Re-shelve WhatsApp Returns', 'whatsapp_returned_products.edit', 'whatsapp_returns'],
            ['whatsapp_returned_products', 'delete', 'Delete WhatsApp Return Audit Logs', 'whatsapp_returned_products.delete', 'whatsapp_returns'],

            ['dashboard', 'view', 'View Executive Dashboard KPIs & Analytics', 'dashboard.view', null],
            ['dashboard', 'create', 'Create infrastructure facilities (Production Units, Warehouses, Shops, Channels)', 'dashboard.create', null],
            ['dashboard', 'edit', 'Edit infrastructure facilities and dashboard configurations', 'dashboard.edit', null],
            ['dashboard', 'delete', 'Delete infrastructure facilities and records', 'dashboard.delete', null],

            ['allocation_outward', 'view', 'View Warehouse Outward Manifests', 'allocation_outward.view', 'allocation'],
            ['allocation_outward', 'create', 'Create Outward Transport Manifest', 'allocation_outward.create', 'allocation'],
            ['allocation_outward', 'edit', 'Edit Outward Delivery Manifest & Vehicle Notes', 'allocation_outward.edit', 'allocation'],
            ['allocation_outward', 'delete', 'Delete & Cancel Outward & Dispatch Record', 'allocation_outward.delete', 'allocation'],

            ['shop_inward', 'create', 'Scan, Receive & Verify Shop Inward Shipments', 'shop_inward.create', 'inward'],
            ['shop_inward', 'edit', 'Edit Shop Inward Receipts & Notes', 'shop_inward.edit', 'inward'],
            ['shop_inward', 'delete', 'Cancel & Delete Shop Inward Records', 'shop_inward.delete', 'inward'],

            // System: Audit Logs (Full CRUD)
            ['audit', 'view', 'View Audit Trail & System Activity Logs', 'audit.view', null],
            ['audit', 'create', 'Export Audit Records & Log System Events', 'audit.create', 'audit'],
            ['audit', 'edit', 'Archive, Filter & Annotate Audit Trail', 'audit.edit', 'audit'],
            ['audit', 'delete', 'Purge & Clear System Activity Logs', 'audit.delete', 'audit'],

            // System: Settings Hub (Full CRUD)
            ['settings', 'view', 'View System & Company Configurations', 'settings.view', null],
            ['settings', 'create', 'Create System Configurations & Profile Presets', 'settings.create', 'settings'],
            ['settings', 'edit', 'Update System Settings, Tax & Branding', 'settings.edit', null],
            ['settings', 'delete', 'Reset & Delete System Configurations', 'settings.delete', 'settings'],

            // System: Data Backup (Full CRUD)
            ['backup', 'view', 'View Database Snapshots & Recovery Hub', 'backup.view', null],
            ['backup', 'create', 'Generate Manual Database Backup Snapshot', 'backup.create', null],
            ['backup', 'edit', 'Restore Database Snapshots & Edit Configurations', 'backup.edit', 'backup'],
            ['backup', 'delete', 'Delete Database Backup Files & Wipe Test Data', 'backup.delete', null],

            // Concerns Management (Full CRUD)
            ['concerns', 'view', 'View Business Concerns & Legal Profiles', 'concerns.view', null],
            ['concerns', 'create', 'Create Business Concerns & Entities', 'concerns.create', 'concerns'],
            ['concerns', 'edit', 'Edit Concerns, Modules & Staff Assignments', 'concerns.edit', 'concerns'],
            ['concerns', 'delete', 'Delete Business Concerns & Entities', 'concerns.delete', 'concerns'],

            // â”€â”€ Production submodules â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['production', 'view', 'View Production Dashboard & KPIs', 'production.view', null],
            ['production', 'create', 'Create Production Records & Work Orders', 'production.create', null],
            ['production', 'edit', 'Edit Production Records & Configurations', 'production.edit', null],
            ['production', 'delete', 'Delete Production Records', 'production.delete', null],

            ['sellers', 'view', 'View Job Workers & Vendor Ledgers', 'sellers.view', null],
            ['sellers', 'create', 'Add Job Workers & Vendor Contracts', 'sellers.create', null],
            ['sellers', 'edit', 'Edit Vendor Details & Contract Rates', 'sellers.edit', null],
            ['sellers', 'delete', 'Delete Vendor & Job Worker Records', 'sellers.delete', null],

            ['damages', 'view', 'View Production Damage Logs', 'damages.view', null],
            ['damages', 'create', 'Log Production Damages & Scrap', 'damages.create', null],
            ['damages', 'edit', 'Edit Damage Records & Scrap Recovery', 'damages.edit', null],
            ['damages', 'delete', 'Delete Production Damage Logs', 'damages.delete', null],

            ['catalog', 'view', 'View Design Catalog & BOMs', 'catalog.view', null],
            ['catalog', 'create', 'Create Style Codes & BOM Entries', 'catalog.create', null],
            ['catalog', 'edit', 'Edit Style Codes & BOM Configurations', 'catalog.edit', null],
            ['catalog', 'delete', 'Delete Catalog Entries & BOMs', 'catalog.delete', null],

            ['variants', 'view', 'View Product Variants', 'variants.view', null],
            ['variants', 'create', 'Create Product Variants', 'variants.create', null],
            ['variants', 'edit', 'Edit Product Variants', 'variants.edit', null],
            ['variants', 'delete', 'Delete Product Variants', 'variants.delete', null],

            ['purchased_stock', 'view', 'View Purchased Stock & QR Batches', 'purchased_stock.view', null],
            ['purchased_stock', 'edit', 'Edit Purchased Stock Details & QR Prices', 'purchased_stock.edit', null],
            ['purchased_stock', 'delete', 'Delete Purchased Stock Batches & Reverse Stock', 'purchased_stock.delete', null],

            ['programs', 'view', 'View Cutting Programs & Work Orders', 'programs.view', null],
            ['programs', 'create', 'Create Cutting Programs & Size Breakdowns', 'programs.create', null],
            ['programs', 'edit', 'Edit Programs & Work Order Releases', 'programs.edit', null],
            ['programs', 'delete', 'Delete Programs & Work Orders', 'programs.delete', null],

            ['cutting', 'view', 'View Cutting & Roll Lay Records', 'cutting.view', null],
            ['cutting', 'create', 'Create Table Cuts & Bundle Records', 'cutting.create', null],
            ['cutting', 'edit', 'Edit Cutting Records & Cut Counts', 'cutting.edit', null],
            ['cutting', 'delete', 'Delete Cutting Records & Bundles', 'cutting.delete', null],

            ['wastage', 'view', 'View Wastage Selling (Cutting & Stitching Scrap) Records', 'wastage.view', null],
            ['wastage', 'create', 'Create Wastage Selling Tickets & Invoices', 'wastage.create', null],
            ['wastage', 'edit', 'Edit Wastage Selling Records & Weights', 'wastage.edit', null],
            ['wastage', 'delete', 'Delete Wastage Selling Records', 'wastage.delete', null],

            ['stitching', 'view', 'View Stitching Lines & Bundle Allocations', 'stitching.view', null],
            ['stitching', 'create', 'Create Stitching Allocations & Piece Records', 'stitching.create', null],
            ['stitching', 'edit', 'Edit Stitching Allocations & Piece Rates', 'stitching.edit', null],
            ['stitching', 'delete', 'Delete Stitching Records & Allocations', 'stitching.delete', null],

            ['qc', 'view', 'View QC Inspections & Audit Results', 'qc.view', null],
            ['qc', 'create', 'Create QC Inspections & Rework Queues', 'qc.create', null],
            ['qc', 'edit', 'Edit QC Results & Rework Status', 'qc.edit', null],
            ['qc', 'delete', 'Delete QC Records & Inspection Logs', 'qc.delete', null],

            ['inventory', 'view', 'View Production Inventory & Lot Staging', 'inventory.view', null],
            ['inventory', 'create', 'Create Inventory Entries & Lot Records', 'inventory.create', null],
            ['inventory', 'edit', 'Edit Inventory Records & Bay Assignments', 'inventory.edit', null],
            ['inventory', 'delete', 'Delete Inventory Records & Staging Lots', 'inventory.delete', null],

            ['production_expenses', 'view', 'View Production Expenses & Vouchers', 'production_expenses.view', null],
            ['production_expenses', 'create', 'Create Expense Vouchers & Cost Records', 'production_expenses.create', null],
            ['production_expenses', 'edit', 'Edit Expense Records & Cost Allocations', 'production_expenses.edit', null],
            ['production_expenses', 'delete', 'Delete Expense Records & Vouchers', 'production_expenses.delete', null],

            ['outward', 'view', 'View Production Outward Challans', 'outward.view', null],
            ['outward', 'create', 'Create Delivery Challans & Dispatch Records', 'outward.create', null],
            ['outward', 'edit', 'Edit Outward Challans & Delivery Notes', 'outward.edit', null],
            ['outward', 'delete', 'Delete Outward Challans & Dispatch Records', 'outward.delete', null],

            // Warehouse Rework module removed

            // â”€â”€ Warehouse submodules â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['warehouse', 'view', 'View Warehouse Dashboard & Capacity', 'warehouse.view', null],
            ['warehouse', 'create', 'Create Warehouse Records & Bay Configurations', 'warehouse.create', null],
            ['warehouse', 'edit', 'Edit Warehouse Bay & Storage Configurations', 'warehouse.edit', null],
            ['warehouse', 'delete', 'Delete Warehouse Records & Bay Entries', 'warehouse.delete', null],

            ['inward', 'view', 'View Goods Receipt Notes & Inward Records', 'inward.view', null],
            ['inward', 'create', 'Create GRN & Inward Production Receipts', 'inward.create', null],
            ['inward', 'verify', 'Scan, Verify & Receive Inward Stock', 'inward.verify', null],
            ['inward', 'edit', 'Edit GRN & Inward Receipts', 'inward.edit', null],
            ['inward', 'delete', 'Delete GRN & Inward Records', 'inward.delete', null],

            ['stock', 'view', 'View Warehouse Stock Quantities', 'stock.view', null],
            ['stock', 'create', 'Create Stock Entries & Bin Records', 'stock.create', null],
            ['stock', 'edit', 'Edit Stock Records & Bin Assignments', 'stock.edit', null],
            ['stock', 'delete', 'Delete Stock Records & Bin Entries', 'stock.delete', null],

            ['wh_sellers', 'view', 'View Warehouse Sellers & Vendor Ledgers', 'wh_sellers.view', null],
            ['wh_sellers', 'create', 'Add Warehouse Sellers & Procurement Logs', 'wh_sellers.create', null],
            ['wh_sellers', 'edit', 'Edit Supplier Details & Vendor Contracts', 'wh_sellers.edit', null],
            ['wh_sellers', 'delete', 'Delete Warehouse Supplier Records', 'wh_sellers.delete', null],

            ['wh_catalog', 'view', 'View Warehouse Master Catalog', 'wh_catalog.view', null],
            ['wh_catalog', 'create', 'Create Master Catalog & Barcode Mappings', 'wh_catalog.create', null],
            ['wh_catalog', 'edit', 'Edit Warehouse Catalog & Pricing', 'wh_catalog.edit', null],
            ['wh_catalog', 'delete', 'Delete Warehouse Catalog Entries', 'wh_catalog.delete', null],

            ['wh_labels', 'view', 'View Warehouse QR Label Batches', 'wh_labels.view', null],
            ['wh_labels', 'create', 'Create Shelf Labels & Carton QR Stickers', 'wh_labels.create', null],
            ['wh_labels', 'edit', 'Edit Label Configurations & Print Batches', 'wh_labels.edit', null],
            ['wh_labels', 'delete', 'Delete Label Batches & QR Sticker Records', 'wh_labels.delete', null],

            ['purchases', 'view', 'View Purchase Orders & Procurement Bills', 'purchases.view', null],
            ['purchases', 'create', 'Create Purchase Orders & Supplier Invoices', 'purchases.create', null],
            ['purchases', 'edit', 'Edit Purchase Orders & Invoice Details', 'purchases.edit', null],
            ['purchases', 'delete', 'Delete Purchase Orders & Procurement Records', 'purchases.delete', null],

            ['purchases_returns', 'view', 'View Purchase Returns & Credit Notes', 'purchases_returns.view', null],
            ['purchases_returns', 'create', 'Process Purchase Returns & Exchanges', 'purchases_returns.create', null],
            ['purchases_returns', 'edit', 'Edit Return Records & Credit Notes', 'purchases_returns.edit', null],
            ['purchases_returns', 'delete', 'Delete Purchase Return Records', 'purchases_returns.delete', null],

            ['allocation', 'view', 'View Stock Allocation Plans & Demand', 'allocation.view', null],
            ['allocation', 'create', 'Create Allocation Plans & Box Picking', 'allocation.create', null],
            ['allocation', 'edit', 'Edit Allocation Plans & Distribution Schedules', 'allocation.edit', null],
            ['allocation', 'delete', 'Delete Allocation Plans & Picking Records', 'allocation.delete', null],

            ['damage', 'view', 'View Warehouse Damage Logs & Write-offs', 'damage.view', null],
            ['damage', 'create', 'Log Warehouse Damages & Salvage Records', 'damage.create', null],
            ['damage', 'edit', 'Edit Damage Records & Salvage Status', 'damage.edit', null],
            ['damage', 'delete', 'Delete Warehouse Damage Records', 'damage.delete', null],
            ['damage', 'resolve', 'Resolve Warehouse Damage Cases', 'damage.resolve', null],

            ['returns', 'view', 'View Warehouse Return Packages & RTO', 'returns.view', null],
            ['returns', 'create', 'Process Shop Return Packages & Restock', 'returns.create', null],
            ['returns', 'edit', 'Edit Return Records & Restock Evaluations', 'returns.edit', null],
            ['returns', 'delete', 'Delete Return Package Records', 'returns.delete', null],

            ['shop_requests', 'view', 'View Shop Replenishment Requests', 'shop_requests.view', null],
            ['shop_requests', 'create', 'Create Replenishment Indents & Authorizations', 'shop_requests.create', null],
            ['shop_requests', 'edit', 'Edit Shop Request Quantities & Priorities', 'shop_requests.edit', null],
            ['shop_requests', 'delete', 'Delete Shop Replenishment Requests', 'shop_requests.delete', null],

            ['warehouse_expenses', 'view', 'View Warehouse Expenses & Freight Charges', 'warehouse_expenses.view', null],
            ['warehouse_expenses', 'create', 'Create Warehouse Expense Vouchers', 'warehouse_expenses.create', null],
            ['warehouse_expenses', 'edit', 'Edit Warehouse Expense Records', 'warehouse_expenses.edit', null],
            ['warehouse_expenses', 'delete', 'Delete Warehouse Expense Records', 'warehouse_expenses.delete', null],

            ['sales_channels', 'view', 'View Sales Channel Connections', 'sales_channels.view', null],
            ['sales_channels', 'create', 'Create & Connect Sales Channels', 'sales_channels.create', null],
            ['sales_channels', 'edit', 'Edit Sales Channel Configurations', 'sales_channels.edit', null],
            ['sales_channels', 'delete', 'Delete & Disconnect Sales Channels', 'sales_channels.delete', null],

            // â”€â”€ WhatsApp submodules â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['whatsapp_dashboard', 'view', 'View WhatsApp Orders Dashboard & KPIs', 'whatsapp_dashboard.view', null],
            ['whatsapp_dashboard', 'create', 'Create WhatsApp Dashboard Widgets', 'whatsapp_dashboard.create', null],
            ['whatsapp_dashboard', 'edit', 'Edit WhatsApp Dashboard Configurations', 'whatsapp_dashboard.edit', null],
            ['whatsapp_dashboard', 'delete', 'Delete WhatsApp Dashboard Records', 'whatsapp_dashboard.delete', null],

            ['whatsapp_inward', 'view', 'View WhatsApp Stock Inward Records', 'whatsapp_inward.view', null],
            ['whatsapp_inward', 'create', 'Create WhatsApp Inward Receipts & GRNs', 'whatsapp_inward.create', null],
            ['whatsapp_inward', 'edit', 'Edit WhatsApp Inward Records', 'whatsapp_inward.edit', null],
            ['whatsapp_inward', 'delete', 'Delete WhatsApp Inward Records', 'whatsapp_inward.delete', null],

            ['whatsapp_inventory', 'view', 'View WhatsApp Channel Inventory', 'whatsapp_inventory.view', null],
            ['whatsapp_inventory', 'create', 'Create WhatsApp Inventory Entries', 'whatsapp_inventory.create', null],
            ['whatsapp_inventory', 'edit', 'Edit WhatsApp Inventory Allocations', 'whatsapp_inventory.edit', null],
            ['whatsapp_inventory', 'delete', 'Delete WhatsApp Inventory Records', 'whatsapp_inventory.delete', null],

            ['whatsapp_orders', 'view', 'View WhatsApp B2B Orders History', 'whatsapp_orders.view', null],
            ['whatsapp_orders', 'create', 'Create WhatsApp Orders & Packing Queues', 'whatsapp_orders.create', null],
            ['whatsapp_orders', 'edit', 'Edit WhatsApp Orders & Processing Status', 'whatsapp_orders.edit', null],
            ['whatsapp_orders', 'delete', 'Delete WhatsApp Order Records', 'whatsapp_orders.delete', null],

            ['whatsapp_damage', 'view', 'View WhatsApp Damage & Transit Logs', 'whatsapp_damage.view', null],
            ['whatsapp_damage', 'create', 'Log WhatsApp Parcel Damages & Write-offs', 'whatsapp_damage.create', null],
            ['whatsapp_damage', 'edit', 'Edit WhatsApp Damage Records', 'whatsapp_damage.edit', null],
            ['whatsapp_damage', 'delete', 'Delete WhatsApp Damage Records', 'whatsapp_damage.delete', null],

            ['whatsapp_returns', 'view', 'View WhatsApp Returns & Exchanges', 'whatsapp_returns.view', null],
            ['whatsapp_returns', 'create', 'Process WhatsApp Customer Returns', 'whatsapp_returns.create', null],
            ['whatsapp_returns', 'edit', 'Edit Return Records & Credit Notes', 'whatsapp_returns.edit', null],
            ['whatsapp_returns', 'delete', 'Delete WhatsApp Return Records', 'whatsapp_returns.delete', null],

            ['whatsapp_return_to_wh', 'view', 'View WhatsApp-to-Warehouse Returns', 'whatsapp_return_to_wh.view', null],
            ['whatsapp_return_to_wh', 'create', 'Create WhatsApp-to-Warehouse Return Records', 'whatsapp_return_to_wh.create', null],
            ['whatsapp_return_to_wh', 'edit', 'Edit WhatsApp-to-Warehouse Return Details', 'whatsapp_return_to_wh.edit', null],
            ['whatsapp_return_to_wh', 'delete', 'Delete WhatsApp-to-Warehouse Return Records', 'whatsapp_return_to_wh.delete', null],

            ['whatsapp_expenses', 'view', 'View WhatsApp Channel Expenses', 'whatsapp_expenses.view', null],
            ['whatsapp_expenses', 'create', 'Create WhatsApp Expense Vouchers', 'whatsapp_expenses.create', null],
            ['whatsapp_expenses', 'edit', 'Edit WhatsApp Expense Records', 'whatsapp_expenses.edit', null],
            ['whatsapp_expenses', 'delete', 'Delete WhatsApp Expense Records', 'whatsapp_expenses.delete', null],

            // â”€â”€ Website submodules â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['website_dashboard', 'view', 'View Website Orders Dashboard & KPIs', 'website_dashboard.view', null],
            ['website_dashboard', 'create', 'Create Website Dashboard Configurations', 'website_dashboard.create', null],
            ['website_dashboard', 'edit', 'Edit Website Dashboard Settings', 'website_dashboard.edit', null],
            ['website_dashboard', 'delete', 'Delete Website Dashboard Records', 'website_dashboard.delete', null],

            ['website_inward', 'view', 'View Website Stock Inward Records', 'website_inward.view', null],
            ['website_inward', 'edit', 'Edit Website Inward Records & GRNs', 'website_inward.edit', null],
            ['website_inward', 'delete', 'Delete Website Inward Records', 'website_inward.delete', null],

            ['website_inventory', 'view', 'View Website Store Inventory & Stock', 'website_inventory.view', null],
            ['website_inventory', 'create', 'Create Website Inventory Entries', 'website_inventory.create', null],
            ['website_inventory', 'delete', 'Delete Website Inventory Records', 'website_inventory.delete', null],

            ['website_orders', 'view', 'View Website Store Orders History', 'website_orders.view', null],
            ['website_orders', 'create', 'Create Website Order Records & Shipping', 'website_orders.create', null],

            ['website_damage', 'view', 'View Website Damage & Write-off Logs', 'website_damage.view', null],
            ['website_damage', 'create', 'Log Website Customer Defects & Damages', 'website_damage.create', null],
            ['website_damage', 'edit', 'Edit Website Damage Records', 'website_damage.edit', null],

            ['website_returns', 'view', 'View Website RTO & Return Requests', 'website_returns.view', null],
            ['website_returns', 'create', 'Process Website Customer Return Requests', 'website_returns.create', null],
            ['website_returns', 'edit', 'Edit Website Return & Refund Records', 'website_returns.edit', null],
            ['website_returns', 'delete', 'Delete Website Return Records', 'website_returns.delete', null],

            ['website_return_to_wh', 'view', 'View Website-to-Warehouse Returns', 'website_return_to_wh.view', null],
            ['website_return_to_wh', 'create', 'Create Website-to-Warehouse Return Records', 'website_return_to_wh.create', null],
            ['website_return_to_wh', 'edit', 'Edit Website-to-Warehouse Return Details', 'website_return_to_wh.edit', null],
            ['website_return_to_wh', 'delete', 'Delete Website-to-Warehouse Return Records', 'website_return_to_wh.delete', null],

            ['website_customers', 'view', 'View Website Customer Directory', 'website_customers.view', null],
            ['website_customers', 'create', 'Create Website Customer Profiles', 'website_customers.create', null],
            ['website_customers', 'edit', 'Edit Website Customer Details', 'website_customers.edit', null],
            ['website_customers', 'delete', 'Delete Website Customer Records', 'website_customers.delete', null],

            ['website_expenses', 'view', 'View Website Channel Expenses', 'website_expenses.view', null],
            ['website_expenses', 'create', 'Create Website Expense Vouchers', 'website_expenses.create', null],
            ['website_expenses', 'edit', 'Edit Website Expense Records', 'website_expenses.edit', null],
            ['website_expenses', 'delete', 'Delete Website Expense Records', 'website_expenses.delete', null],

            // â”€â”€ Shop submodules â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['shop', 'view', 'View Shop Dashboard & Revenue KPIs', 'shop.view', null],
            ['shop', 'create', 'Create Shop Configurations & Counter Records', 'shop.create', null],
            ['shop', 'edit', 'Edit Shop Dashboard & Counter Configurations', 'shop.edit', null],
            ['shop', 'delete', 'Delete Shop Records & Counter Entries', 'shop.delete', null],

            ['shop_cash', 'view', 'View Shop Cash Register & Flow Records', 'shop_cash.view', null],
            ['shop_cash', 'create', 'Create Cash Register Openings & Drops', 'shop_cash.create', null],
            ['shop_cash', 'edit', 'Edit Cash Entries & Shift Handover Records', 'shop_cash.edit', null],
            ['shop_cash', 'delete', 'Delete Cash Register Records', 'shop_cash.delete', null],

            ['shop_inward', 'view', 'View Shop Inward / GRN Records', 'shop_inward.view', 'inward'],

            ['shop_stock', 'view', 'View Shop Floor Inventory & Rack Counts', 'shop_stock.view', null],
            ['shop_stock', 'create', 'Create Shop Stock Entries & Rack Records', 'shop_stock.create', null],
            ['shop_stock', 'edit', 'Edit Shop Stock Records & Price Adjustments', 'shop_stock.edit', null],
            ['shop_stock', 'delete', 'Delete Shop Stock Records', 'shop_stock.delete', null],

            ['shop_damage', 'view', 'View Shop Damage Logs & Write-offs', 'shop_damage.view', null],
            ['shop_damage', 'create', 'Log Shop Shelf Defects & Damaged Garments', 'shop_damage.create', null],
            ['shop_damage', 'edit', 'Edit Shop Damage Records & Salvage Status', 'shop_damage.edit', null],
            ['shop_damage', 'delete', 'Delete Shop Damage Records', 'shop_damage.delete', null],

            ['pos', 'view', 'View POS Billing History & Receipts', 'pos.view', null],
            ['pos', 'create', 'Create POS Sales Transactions & Invoices', 'pos.create', null],
            ['pos', 'edit', 'Edit POS Invoices & Payment Records', 'pos.edit', null],
            ['pos', 'delete', 'Delete POS Transactions & Void Invoices', 'pos.delete', null],

            ['sales', 'view', 'View Sold Products & Customer Receipts', 'sales.view', null],
            ['sales', 'create', 'Create Sales Records & Invoice Reprints', 'sales.create', null],
            ['sales', 'edit', 'Edit Sales Records & Invoice Details', 'sales.edit', null],
            ['sales', 'delete', 'Delete Sales Records & Receipts', 'sales.delete', null],

            ['customers', 'view', 'View Shop Customer Directory & Histories', 'customers.view', null],
            ['customers', 'create', 'Create Customer Profiles & Shopper Records', 'customers.create', null],
            ['customers', 'edit', 'Edit Customer Details & Purchase Histories', 'customers.edit', null],
            ['customers', 'delete', 'Delete Customer Profiles & Records', 'customers.delete', null],

            ['shop_returns', 'view', 'View Shop Customer Returns & Exchanges', 'shop_returns.view', null],
            ['shop_returns', 'create', 'Process Customer Return Slips & Exchanges', 'shop_returns.create', null],
            ['shop_returns', 'edit', 'Edit Return Records & Credit Notes', 'shop_returns.edit', null],
            ['shop_returns', 'delete', 'Delete Customer Return Records', 'shop_returns.delete', null],

            ['return_to_warehouse', 'view', 'View Shop-to-Warehouse Return Records', 'return_to_warehouse.view', null],
            ['return_to_warehouse', 'create', 'Create Shop-to-Warehouse Return Dispatches', 'return_to_warehouse.create', null],
            ['return_to_warehouse', 'edit', 'Edit Return-to-Warehouse Records', 'return_to_warehouse.edit', null],
            ['return_to_warehouse', 'delete', 'Delete Return-to-Warehouse Records', 'return_to_warehouse.delete', null],

            // â”€â”€ Assets submodules â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['asset_scanner', 'view', 'View & Scan Asset QR Tags', 'asset_scanner.view', 'assets'],
            ['asset_scanner', 'create', 'Create Asset QR Scan Records', 'asset_scanner.create', 'assets'],
            ['asset_scanner', 'edit', 'Edit Asset Scan & Inspection Records', 'asset_scanner.edit', 'assets'],
            ['asset_scanner', 'delete', 'Delete Asset Scan Records', 'asset_scanner.delete', 'assets'],

            ['asset_transfers', 'view', 'View Asset Transfer & Movement Audit', 'asset_transfers.view', 'assets'],
            ['asset_transfers', 'create', 'Create Asset Transfer Records', 'asset_transfers.create', 'assets'],
            ['asset_transfers', 'edit', 'Edit Asset Transfer Details', 'asset_transfers.edit', 'assets'],
            ['asset_transfers', 'delete', 'Delete Asset Transfer Records', 'asset_transfers.delete', 'assets'],

            ['asset_maintenance', 'view', 'View Asset Maintenance & Service Tickets', 'asset_maintenance.view', 'assets'],
            ['asset_maintenance', 'create', 'Create Maintenance Tickets & Service Logs', 'asset_maintenance.create', 'assets'],
            ['asset_maintenance', 'edit', 'Edit Maintenance Records & Repair Status', 'asset_maintenance.edit', 'assets'],
            ['asset_maintenance', 'delete', 'Delete Maintenance Records & Service Logs', 'asset_maintenance.delete', 'assets'],

            ['asset_bulk_labels', 'view', 'View Asset QR Label Print Batches', 'asset_bulk_labels.view', 'assets'],
            ['asset_bulk_labels', 'create', 'Create & Print Asset QR Label Batches', 'asset_bulk_labels.create', 'assets'],
            ['asset_bulk_labels', 'edit', 'Edit Asset Label Configurations', 'asset_bulk_labels.edit', 'assets'],
            ['asset_bulk_labels', 'delete', 'Delete Asset Label Batches', 'asset_bulk_labels.delete', 'assets'],

            // â”€â”€ Staff submodules â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['staff', 'view', 'View Staff Accounts & Employee Directory', 'staff.view', null],
            ['staff', 'create', 'Create Staff Accounts & Employee Records', 'staff.create', null],
            ['staff', 'edit', 'Edit Staff Details & Unit Assignments', 'staff.edit', null],
            ['staff', 'delete', 'Delete Staff Accounts & Employee Records', 'staff.delete', null],

            ['roles', 'view', 'View Roles & Permission Configurations', 'roles.view', null],
            ['roles', 'create', 'Create New Roles & Access Policies', 'roles.create', null],
            ['roles', 'edit', 'Edit Role Permissions & Access Rights', 'roles.edit', null],
            ['roles', 'delete', 'Delete Roles & Access Configurations', 'roles.delete', null],

            // â”€â”€ System: Notifications â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
            ['notifications', 'view', 'View System Notifications & Alerts', 'notifications.view', null],
            ['notifications', 'create', 'Create System Notification Records', 'notifications.create', null],
            ['notifications', 'edit', 'Mark & Archive Notifications', 'notifications.edit', null],
            ['notifications', 'delete', 'Clear & Delete Notifications', 'notifications.delete', null],
        ];

        try {
            // Self-heal slugs for allocation_outward permissions
            Database::execute("UPDATE permissions SET slug = CONCAT(module, '.', action) WHERE module = 'allocation_outward' AND (slug IS NULL OR slug = '')");

            foreach ($required as $r) {
                [$mod, $act, $desc, $slug] = $r;
                $row = Database::fetchOne("SELECT id FROM permissions WHERE module = ? AND action = ?", [$mod, $act]);
                if (!$row) {
                    Database::execute(
                        "INSERT INTO permissions (module, action, description, slug, created_at) VALUES (?, ?, ?, ?, NOW())",
                        [$mod, $act, $desc, $slug]
                    );
                    $newId = (int)Database::lastInsertId();
                    if ($newId > 0) {
                        // Grant newly created system permissions to root Super Admin and Admin roles
                        Database::execute(
                            "INSERT IGNORE INTO role_permissions (role_id, permission_id) 
                             SELECT id, ? FROM roles WHERE slug IN ('super-admin', 'super_admin', 'admin') OR id IN (1, 2)",
                            [$newId]
                        );
                        if ($mod === 'production_purchase_mapping') {
                            $legacyAction = in_array($act, ['create', 'delete'], true) ? 'edit' : $act;
                            Database::execute(
                                "INSERT IGNORE INTO role_permissions (role_id, permission_id)
                                 SELECT DISTINCT legacy_rp.role_id, ?
                                 FROM role_permissions legacy_rp
                                 JOIN permissions legacy_p ON legacy_p.id = legacy_rp.permission_id
                                 WHERE legacy_p.module IN ('production_purchases', 'purchases')
                                   AND legacy_p.action = ?",
                                [$newId, $legacyAction]
                            );
                            if (Database::fetchOne("SHOW TABLES LIKE 'user_permissions'")) {
                                Database::execute(
                                    "INSERT IGNORE INTO user_permissions (user_id, permission_id)
                                     SELECT DISTINCT legacy_up.user_id, ?
                                     FROM user_permissions legacy_up
                                     JOIN permissions legacy_p ON legacy_p.id = legacy_up.permission_id
                                     WHERE legacy_p.module IN ('production_purchases', 'purchases')
                                       AND legacy_p.action = ?",
                                    [$newId, $legacyAction]
                                );
                            }
                        }
                        if ($mod === 'purchased_stock') {
                            $hasUserConcernPerms = (bool)Database::fetchOne("SHOW TABLES LIKE 'user_concern_permissions'");
                            $legacyMatchSql = $act === 'edit'
                                ? "((legacy_p.module IN ('catalog', 'production_purchases') AND legacy_p.action = 'edit') OR (legacy_p.module = 'qr_generation' AND legacy_p.action IN ('create', 'edit')))"
                                : "(legacy_p.module IN ('catalog', 'production_purchases', 'qr_generation') AND legacy_p.action = ?)";
                            $legacyParams = $act === 'edit' ? [$newId] : [$newId, $act];

                            Database::execute(
                                "INSERT IGNORE INTO role_permissions (role_id, permission_id)
                                 SELECT DISTINCT legacy_rp.role_id, ?
                                 FROM role_permissions legacy_rp
                                 JOIN permissions legacy_p ON legacy_p.id = legacy_rp.permission_id
                                 WHERE {$legacyMatchSql}",
                                $legacyParams
                            );
                            if (Database::fetchOne("SHOW TABLES LIKE 'user_permissions'")) {
                                Database::execute(
                                    "INSERT IGNORE INTO user_permissions (user_id, permission_id)
                                     SELECT DISTINCT legacy_up.user_id, ?
                                     FROM user_permissions legacy_up
                                     JOIN permissions legacy_p ON legacy_p.id = legacy_up.permission_id
                                     WHERE {$legacyMatchSql}",
                                    $legacyParams
                                );
                            }
                            if ($hasUserConcernPerms) {
                                Database::execute(
                                    "INSERT IGNORE INTO user_concern_permissions (user_id, concern_id, permission_id)
                                     SELECT DISTINCT legacy_ucp.user_id, legacy_ucp.concern_id, ?
                                     FROM user_concern_permissions legacy_ucp
                                     JOIN permissions legacy_p ON legacy_p.id = legacy_ucp.permission_id
                                     WHERE {$legacyMatchSql}",
                                    $legacyParams
                                );
                            }
                        }
                    }
                } else {
                    if (in_array($mod, ['production_purchase_mapping', 'wastage', 'purchased_stock'], true)) {
                        Database::execute(
                            "UPDATE permissions SET description = ? WHERE id = ? AND description != ?",
                            [$desc, (int)$row['id'], $desc]
                        );
                    }
                }
            }
            // Migrate legacy stitching_wastage assignments into unified wastage module permissions
            $hasUserPermsTable = (bool)Database::fetchOne("SHOW TABLES LIKE 'user_permissions'");
            $hasConcernPermsTable = (bool)Database::fetchOne("SHOW TABLES LIKE 'user_concern_permissions'");
            $legacyStitchingWastageRows = Database::fetchAll(
                "SELECT id, action FROM permissions WHERE module = 'stitching_wastage'"
            );
            foreach ($legacyStitchingWastageRows as $legacySwRow) {
                $legacySwId = (int)$legacySwRow['id'];
                $unifiedWastageRow = Database::fetchOne(
                    "SELECT id FROM permissions WHERE module = 'wastage' AND action = ?",
                    [(string)$legacySwRow['action']]
                );
                if ($unifiedWastageRow) {
                    $unifiedWastageId = (int)$unifiedWastageRow['id'];
                    Database::execute(
                        "INSERT IGNORE INTO role_permissions (role_id, permission_id)
                         SELECT role_id, ? FROM role_permissions WHERE permission_id = ?",
                        [$unifiedWastageId, $legacySwId]
                    );
                    if ($hasUserPermsTable) {
                        Database::execute(
                            "INSERT IGNORE INTO user_permissions (user_id, permission_id)
                             SELECT user_id, ? FROM user_permissions WHERE permission_id = ?",
                            [$unifiedWastageId, $legacySwId]
                        );
                    }
                    if ($hasConcernPermsTable) {
                        Database::execute(
                            "INSERT IGNORE INTO user_concern_permissions (user_id, concern_id, permission_id)
                             SELECT user_id, concern_id, ? FROM user_concern_permissions WHERE permission_id = ?",
                            [$unifiedWastageId, $legacySwId]
                        );
                    }
                }
                Database::execute("DELETE FROM role_permissions WHERE permission_id = ?", [$legacySwId]);
                if ($hasUserPermsTable) {
                    Database::execute("DELETE FROM user_permissions WHERE permission_id = ?", [$legacySwId]);
                }
                if ($hasConcernPermsTable) {
                    Database::execute("DELETE FROM user_concern_permissions WHERE permission_id = ?", [$legacySwId]);
                }
            }
            Database::execute("
                INSERT IGNORE INTO role_permissions (role_id, permission_id)
                SELECT r.id, p.id
                FROM roles r
                CROSS JOIN permissions p
                    WHERE (r.slug IN ('super-admin', 'super_admin', 'admin') OR r.id IN (1, 2))
                  AND (
                      p.module IN ('cash_flow', 'production_hsn', 'purchased_stock', 'wastage', 'reminders', 'qr_finder')
                      OR (p.module = 'production_billing' AND p.action = 'price_edit')
                  )
            ");
        } catch (\Throwable $e) {
            // Silently ignore if database is temporarily unavailable during boot
        }
    }

    /**
     * Get all permissions.
     */
    public static function getAllPermissions(): array {
        self::ensureRequiredPermissions();
        return Database::fetchAll("SELECT * FROM permissions ORDER BY module ASC, action ASC");
    }

    /**
     * Get permissions grouped by module.
     */
    public static function getPermissionsGrouped(): array {
        $permissions = self::getAllPermissions();
        $grouped = [];
        foreach ($permissions as $p) {
            $grouped[$p['module']][] = $p;
        }
        return $grouped;
    }

    /**
     * Get structured module & submodule hierarchy with mapped permissions.
     * Ordering and naming strictly matches Admin Panel Sidebar navigation.
     */
    public static function getHierarchicalPermissions(): array {
        $allPerms = self::getAllPermissions();
        $permsMap = [];
        foreach ($allPerms as $p) {
            if (
                ($p['module'] === 'website_orders' && in_array($p['action'], ['edit', 'delete'], true))
                || ($p['module'] === 'website_inward' && $p['action'] === 'create')
                || ($p['module'] === 'website_inventory' && $p['action'] === 'edit')
                || ($p['module'] === 'website_damage' && $p['action'] === 'delete')
            ) {
                continue;
            }
            $permsMap[$p['module']][$p['action']] = $p;
        }

        $modules = [
            'production' => [
                'title'      => 'Production',
                'icon'       => 'bi-gear-wide-connected',
                'badge'      => 'bg-primary-subtle text-primary border-primary-subtle',
                'department' => 'PRODUCTION',
                'submodules' => [
                    'production'                => ['name' => 'Dashboard', 'icon' => 'bi-speedometer', 'desc' => 'Plant overview, line throughput, and live tracking', 'department' => 'PRODUCTION'],
                    'sellers'                   => ['name' => 'Sellers', 'icon' => 'bi-person-badge', 'desc' => 'Job worker directory, vendor ledgers, and contract rates', 'department' => 'PRODUCTION'],
                    'production_purchases'      => ['name' => 'Purchases', 'icon' => 'bi-cart-check', 'desc' => 'Production fabric, yarn, raw material purchases and supplier invoices', 'department' => 'PRODUCTION'],
                    'production_purchase_mapping' => ['name' => 'QR Generations', 'icon' => 'bi-qr-code-scan', 'desc' => 'Generate QR batches, map purchase items to catalog categories, variants, and prices', 'department' => 'PRODUCTION'],
                    'cash_flow'                 => ['name' => 'Cash Management', 'icon' => 'bi-cash-coin', 'desc' => 'Cash flow register, shifts, top-ups, bank deposits, and daily till balances', 'department' => 'PRODUCTION'],
                    'damages'                   => ['name' => 'Damages', 'icon' => 'bi-exclamation-octagon', 'desc' => 'Defective fabric, floor damages, damage outward, and scrap recovery logs', 'department' => 'PRODUCTION'],
                    'catalog'                   => ['name' => 'Catalog', 'icon' => 'bi-journal-bookmark', 'desc' => 'Design catalogs, style codes, and Bill of Materials (BOM)', 'department' => 'PRODUCTION'],
                    'variants'                  => ['name' => 'Product Variants', 'icon' => 'bi-tags', 'desc' => 'Manage sellable variants and collision-safe Variant IDs', 'department' => 'PRODUCTION'],
                    'purchased_stock'           => ['name' => 'Purchased Stock', 'icon' => 'bi-boxes', 'desc' => 'View, edit, and manage stocked fabric rolls, raw materials, and third-party batches', 'department' => 'PRODUCTION'],
                    'programs'                  => ['name' => 'Programs', 'icon' => 'bi-calendar-check', 'desc' => 'Cutting programs, size breakdowns, and work order releases', 'department' => 'PRODUCTION'],
                    'cutting'                   => ['name' => 'Cutting', 'icon' => 'bi-scissors', 'desc' => 'Roll laying, table cuts, cut piece counts, cutting outward, and bundle creation', 'department' => 'PRODUCTION'],
                    'wastage'                   => ['name' => 'Wastage Selling', 'icon' => 'bi-recycle', 'desc' => 'Cutting & stitching scrap wastage selling, weights, and buyer invoices', 'department' => 'PRODUCTION'],
                    'stitching'                 => ['name' => 'Stitching', 'icon' => 'bi-bounding-box', 'desc' => 'Line allocation, tailor piece-rate tracking, and bundle stitching', 'department' => 'PRODUCTION'],
                    'qc'                        => ['name' => 'Quality Check', 'icon' => 'bi-shield-check', 'desc' => 'AQL inspections, passed/failed piece audits, and rework queues', 'department' => 'PRODUCTION'],
                    'inventory'                 => ['name' => 'Inventory', 'icon' => 'bi-boxes', 'desc' => 'Unassigned lot staging bays and finished goods floor storage', 'department' => 'PRODUCTION'],
                    'inward'                    => ['name' => 'Inward (GRN)', 'icon' => 'bi-box-arrow-in-down', 'desc' => 'Inward finished goods from production units and suppliers', 'department' => 'PRODUCTION'],
                    'production_expenses'       => ['name' => 'Expenses', 'icon' => 'bi-currency-rupee', 'desc' => 'Machine maintenance, repair costs, threads, needles, and daily floor expenses', 'department' => 'PRODUCTION'],
                    'production_billing'        => ['name' => 'Billing / Pos', 'icon' => 'bi-receipt-cutoff', 'desc' => 'Production client orders, sales bills, GST invoicing, and payment receipts', 'department' => 'PRODUCTION'],
                    'coupons'                   => ['name' => 'Coupons', 'icon' => 'bi-ticket-perforated', 'desc' => 'Create and manage POS discount coupons and usage rules', 'department' => 'PRODUCTION'],
                    'production_returns'        => ['name' => 'Returns & Exchanges', 'icon' => 'bi-arrow-left-right', 'desc' => 'Production client customer returns, piece exchanges, and credit notes', 'department' => 'PRODUCTION'],
                    'outward'                   => ['name' => 'Outward & Dispatch', 'icon' => 'bi-truck', 'desc' => 'Direct product outward, delivery challans, and dispatch to warehouses', 'department' => 'PRODUCTION'],
                    'production_stock_requests' => ['name' => 'Stock Request', 'icon' => 'bi-inbox', 'desc' => 'Warehouse stock requisitions and production fulfillment requests', 'department' => 'PRODUCTION'],
                    'production_hsn'            => ['name' => 'HSN Config', 'icon' => 'bi-hash', 'desc' => 'Production HSN codes, tax slabs, GST percentage, and category tax rates', 'department' => 'PRODUCTION'],
                    'reminders'                 => ['name' => 'Expiry Reminders', 'icon' => 'bi-bell-fill', 'desc' => 'Track QR product expiry dates, remaining days countdown, and dynamic admin alert windows', 'department' => 'PRODUCTION'],
                    'qr_finder'                 => ['name' => 'QR Finder', 'icon' => 'bi-qr-code-scan', 'desc' => 'Access Universal QR Status Finder, scan barcodes/QRs, view buyer logs, and export trace reports', 'department' => 'ALL'],
                ]
            ],
            'assets' => [
                'title'      => 'Assets',
                'icon'       => 'bi-tools',
                'badge'      => 'bg-dark-subtle text-dark border-dark',
                'department' => 'ASSETS',
                'submodules' => [
                    'asset_register'    => ['name' => 'Asset Register', 'icon' => 'bi-cpu', 'desc' => 'Plant machinery, stitching machines, cutters, and equipment records', 'department' => 'ASSETS'],
                    'asset_maintenance' => ['name' => 'Asset Maintenance', 'icon' => 'bi-wrench-adjustable-circle', 'desc' => 'Machinery service logs, technician repairs, and downtime tracking', 'department' => 'ASSETS'],
                ]
            ],
            'export' => [
                'title'      => 'Export',
                'icon'       => 'bi-file-earmark-arrow-down',
                'badge'      => 'bg-info-subtle text-info border-info',
                'department' => 'ALL',
                'submodules' => [
                    'reports' => ['name' => 'Data Export Center', 'icon' => 'bi-file-earmark-spreadsheet', 'desc' => 'View and export operational reports and CSV data', 'department' => 'ALL'],
                ]
            ],
                        'concerns' => [
                'title'      => 'Concerns',
                'icon'       => 'bi-buildings',
                'badge'      => 'bg-info-subtle text-info border-info',
                'department' => 'ALL',
                'submodules' => [
                    'concerns' => [
                        'name'       => 'Concerns Management',
                        'icon'       => 'bi-buildings',
                        'desc'       => 'Business entities, multi-firm configurations, legal profiles, and staff assignments',
                        'department' => 'ALL',
                    ],
                ]
            ],
            'staff' => [
                'title'      => 'Staff',
                'icon'       => 'bi-people',
                'badge'      => 'bg-primary-subtle text-primary border-primary',
                'department' => 'ALL',
                'submodules' => [
                    'staff' => ['name' => 'Total Staffs', 'icon' => 'bi-person-lines-fill', 'desc' => 'Manage employee accounts, phone numbers, and unit assignments', 'department' => 'ALL'],
                    'roles' => ['name' => 'Role Assign / Permissions', 'icon' => 'bi-shield-lock', 'desc' => 'Configure role permissions, access rights, and module security', 'department' => 'ALL'],
                ]
            ],
            'system' => [
                'title'      => 'System',
                'icon'       => 'bi-sliders',
                'badge'      => 'bg-dark-subtle text-dark border-dark',
                'department' => 'ALL',
                'submodules' => [
                    'audit'         => ['name' => 'Audit Logs', 'icon' => 'bi-journal-text', 'desc' => 'System activity log, user IP address, and change timestamps', 'department' => 'ALL'],
                    'settings'      => ['name' => 'Settings', 'icon' => 'bi-sliders', 'desc' => 'Inventory rules, security policies, theme colors, and data backup', 'department' => 'ALL'],
                ]
            ]
        ];

        // Attach resolved permissions to each submodule
        foreach ($modules as $modKey => &$modData) {
            foreach ($modData['submodules'] as $subKey => &$subData) {
                $subData['permissions'] = $permsMap[$subKey] ?? [];
                if (!isset($subData['department'])) {
                    $subData['department'] = $modData['department'] ?? 'ALL';
                }
            }
        }

        return $modules;
    }

    public static function getCrudPermissionsByAction(array $permissions): array {
        $columns = [
            'view' => [],
            'create' => [],
            'verify' => [],
            'edit' => [],
            'delete' => [],
        ];

        foreach ($permissions as $action => $permission) {
            if ($action === 'verify' && ($permission['module'] ?? '') !== 'inward') {
                continue;
            }
            if ($action === 'price_edit' && ($permission['module'] ?? '') === 'production_billing') {
                $columns['edit']['price_edit'] = $permission;
                continue;
            }
            if (isset($columns[$action])) {
                $columns[$action][$action] = $permission;
            }
        }

        return $columns;
    }

    /**
     * Keep supported permission IDs and module-specific verification/adjustment actions.
     */
    public static function filterCrudPermissionIds(array $permissionIds): array {
        $permissionIds = array_values(array_unique(array_filter(
            array_map('intval', $permissionIds),
            static fn(int $id): bool => $id > 0
        )));
        if (empty($permissionIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($permissionIds), '?'));
        $rows = Database::fetchAll(
            "SELECT id FROM permissions
             WHERE id IN ($placeholders)
               AND (
                    action IN ('view', 'create', 'edit', 'delete')
                    OR (module = 'inward' AND action = 'verify')
                    OR (module = 'shop_stock' AND action = 'adjust')
                    OR (module = 'production_billing' AND action = 'price_edit')
               )",
            $permissionIds
        );
        $allowedIds = array_fill_keys(array_map('intval', array_column($rows, 'id')), true);

        return array_values(array_filter(
            $permissionIds,
            static fn(int $id): bool => isset($allowedIds[$id])
        ));
    }

    /**
     * Get permission IDs for a role.
     */
    public static function getRolePermissionIds(int $roleId): array {
        $rows = Database::fetchAll(
            "SELECT permission_id FROM role_permissions WHERE role_id = ?",
            [$roleId]
        );
        return array_column($rows, 'permission_id');
    }

    /**
     * Save permissions for a role (replace all).
     */
    public static function savePermissions(int $roleId, array $permissionIds): void {
        $permissionIds = self::filterCrudPermissionIds($permissionIds);
        Database::beginTransaction();
        try {
            Database::execute("DELETE FROM role_permissions WHERE role_id = ?", [$roleId]);
            foreach ($permissionIds as $permId) {
                Database::execute(
                    "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)",
                    [$roleId, (int)$permId]
                );
            }
            Database::commit();
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Count users in a role.
     */
    public static function getUserCount(int $roleId): int {
        $result = Database::fetchOne(
            "SELECT COUNT(*) as cnt FROM users WHERE role_id = ?",
            [$roleId]
        );
        return (int) ($result['cnt'] ?? 0);
    }

    /**
     * Delete a role.
     */
    public static function delete(int $id): bool {
        Database::beginTransaction();
        try {
            Database::execute("DELETE FROM role_permissions WHERE role_id = ?", [$id]);
            Database::execute("UPDATE users SET role_id = NULL WHERE role_id = ?", [$id]);
            Database::execute("DELETE FROM roles WHERE id = ?", [$id]);
            Database::commit();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }
}
