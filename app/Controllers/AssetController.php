<?php
/**
 * Asset Controller
 * Asset Register, Machinery & Equipment Tracking, Maintenance & Servicing
 */

require_once BASE_PATH . '/app/Models/Asset.php';
require_once BASE_PATH . '/app/Models/AssetCategory.php';
require_once BASE_PATH . '/app/Models/AssetMaintenance.php';
require_once BASE_PATH . '/app/Services/CashFlowService.php';
require_once BASE_PATH . '/app/Services/SettingsService.php';

class AssetController {

    public function index(): void {
        if (!hasPermission('asset_register', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied. You do not have permission to view the Asset Register.');
            return;
        }
        Asset::ensureTransferSchema();

        $filters = [
            'search'          => trim($_GET['search'] ?? ''),
            'category_id'     => trim($_GET['category_id'] ?? ''),
            'status'          => trim($_GET['status'] ?? ''),
            'condition_state' => trim($_GET['condition_state'] ?? ''),
        ];

        $assets = Asset::getAll($filters);
        $metrics = Asset::getMetrics();
        $categories = AssetCategory::getAll();

        Response::view('assets.index', [
            'pageTitle'    => 'Asset Register & Plant Machinery',
            'activeModule' => 'assets',
            'activeMenu'   => 'assets-list',
            'breadcrumb'   => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => 'Asset Register'],
            ],
            'assets'       => $assets,
            'metrics'      => $metrics,
            'categories'   => $categories,
            'filters'      => $filters,
        ]);
    }

    public function create(): void {
        if (!hasPermission('asset_register', 'create') && !hasPermission('assets', 'create')) {
            Response::error(403, 'Access denied.');
            return;
        }
        // Asset creation is independent of POS/Cash Flow shifts

        Asset::ensureTransferSchema();
        $categories = AssetCategory::getAll();
        $nextCode = Asset::generateAssetCode();
        $variantIdEnabled = SettingsService::get('asset_variant_id_enabled', false) === true;
        $nextQrCode = $variantIdEnabled ? Asset::generateNextVariantId() : $nextCode;
        $locationConcerns = function_exists('allActiveConcerns') ? allActiveConcerns() : (Database::fetchAll("SELECT id, name, code FROM concerns WHERE is_active = 1 ORDER BY name ASC") ?: []);
        $staffUsers = Database::fetchAll("SELECT id, full_name, emp_id FROM users WHERE is_active = 1 ORDER BY full_name ASC") ?: [];

        Response::view('assets.create', [
            'pageTitle'        => 'Register New Asset',
            'activeModule'     => 'assets',
            'activeMenu'       => 'assets-create',
            'breadcrumb'       => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => 'Register Asset'],
            ],
            'categories'       => $categories,
            'nextCode'         => $nextCode,
            'variantIdEnabled' => $variantIdEnabled,
            'nextQrCode'       => $nextQrCode,
            'locationConcerns' => $locationConcerns,
            'staffUsers'       => $staffUsers,
        ]);
    }

    public function ajaxStoreCategory(): void {
        if (!hasPermission('asset_register', 'create') && !hasPermission('assets', 'create')) {
            Response::json(['success' => false, 'message' => 'Access denied.'], 403);
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::json(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.'], 403);
            return;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150) {
            Response::json(['success' => false, 'message' => 'Please enter a valid category name (max 150 characters).'], 422);
            return;
        }
        try {
            $category = AssetCategory::createQuick($name);
            Response::json([
                'success'  => true,
                'message'  => 'Category saved successfully.',
                'category' => [
                    'id'   => (int)$category['id'],
                    'name' => (string)$category['name'],
                    'code' => (string)($category['code'] ?? ''),
                ],
            ]);
        } catch (\Throwable $e) {
            Response::json(['success' => false, 'message' => 'Could not save category: ' . $e->getMessage()], 500);
        }
    }

    private function ensureAssetLocationTypeVarchar(): void {
        try {
            $col = Database::fetchOne("SHOW COLUMNS FROM assets LIKE 'location_type'");
            if ($col && stripos((string)($col['Type'] ?? ''), 'enum') !== false) {
                Database::execute("ALTER TABLE assets MODIFY COLUMN location_type VARCHAR(150) NOT NULL DEFAULT 'PRODUCTION'");
            }
        } catch (\Throwable $e) {}
    }

    public function store(): void {
        if (!hasPermission('asset_register', 'create') && !hasPermission('assets', 'create')) {
            Response::error(403, 'Access denied.');
            return;
        }
        $assetCid = function_exists('resolveSubmittedConcernId') ? resolveSubmittedConcernId() : (function_exists('currentConcernId') ? currentConcernId() : null);
        // Asset storage is independent of POS/Cash Flow shifts
        $this->ensureAssetLocationTypeVarchar();

        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $brand = trim($_POST['brand'] ?? '');
        $qrCount = (int)($_POST['qr_count'] ?? 1);
        $purchaseCost = (float)($_POST['purchase_cost'] ?? 0);
        $vendorContact = trim($_POST['vendor_contact'] ?? '');
        $conditionState = strtoupper(trim((string)($_POST['condition_state'] ?? 'GOOD')));
        $status = strtoupper(trim((string)($_POST['status'] ?? 'IN_USE')));
        $custodianId = !empty($_POST['custodian_id']) ? (int)$_POST['custodian_id'] : null;
        $custodianName = trim($_POST['custodian_name'] ?? '');

        if ($name === '' || $categoryId <= 0 || $brand === '') {
            Response::redirectWithError('assets/create', 'Asset Name, Category, and Manufacturer / Brand are required.');
            return;
        }
        if ($qrCount < 1 || $qrCount > 1000) {
            Response::redirectWithError('assets/create', 'QR Count must be between 1 and 1000.');
            return;
        }
        if ($purchaseCost < 0) {
            Response::redirectWithError('assets/create', 'Purchase Cost cannot be negative.');
            return;
        }
        if ($vendorContact !== '' && !preg_match('/^[0-9]{10}$/', $vendorContact)) {
            Response::redirectWithError('assets/create', 'Vendor Contact Phone must be 10 numeric digits.');
            return;
        }
        if (!in_array($conditionState, ['EXCELLENT', 'GOOD', 'FAIR', 'POOR', 'CRITICAL'], true)) {
            $conditionState = 'GOOD';
        }
        if (!in_array($status, ['IN_USE', 'IDLE', 'IN_MAINTENANCE', 'DAMAGED', 'DISPOSED', 'WRITTEN_OFF', 'OUTWARDED'], true)) {
            $status = 'IN_USE';
        }
        if ($custodianId && $custodianName === '') {
            $staffRow = Database::fetchOne("SELECT full_name FROM users WHERE id = ?", [$custodianId]);
            if ($staffRow && !empty($staffRow['full_name'])) {
                $custodianName = trim((string)$staffRow['full_name']);
            }
        }

        $rawLabels = is_array($_POST['asset_labels'] ?? null) ? $_POST['asset_labels'] : [];
        $assetLabels = [];
        for ($i = 0; $i < $qrCount; $i++) {
            $row = is_array($rawLabels[$i] ?? null) ? $rawLabels[$i] : [];
            $lblStaff = trim((string)($row['staff_name'] ?? $custodianName));
            $lblCond = strtoupper(trim((string)($row['condition_state'] ?? $conditionState)));
            if (!in_array($lblCond, ['EXCELLENT', 'GOOD', 'FAIR', 'POOR', 'CRITICAL'], true)) {
                $lblCond = $conditionState;
            }
            $assetLabels[] = [
                'label_code'      => $assetCode . ' - ' . ($i + 1) . '/' . $qrCount,
                'staff_name'      => $lblStaff,
                'condition_state' => $lblCond,
            ];
        }
        if ($custodianName === '' && !empty($assetLabels[0]['staff_name'])) {
            $custodianName = $assetLabels[0]['staff_name'];
        }

        $assetCode = trim($_POST['asset_code'] ?? '') ?: Asset::generateAssetCode();
        $variantIdEnabled = SettingsService::get('asset_variant_id_enabled', false) === true;
        $barcodeQr = $variantIdEnabled
            ? Asset::generateNextVariantId($categoryId, $name)
            : (trim($_POST['barcode_qr'] ?? '') ?: ($assetCode . '-QR'));

        $data = [
            'concern_id'         => resolveSubmittedConcernId(),
            'asset_code'         => $assetCode,
            'name'               => $name,
            'category_id'        => $categoryId,
            'location_type'      => $_POST['location_type'] ?? 'PRODUCTION',
            'location_id'        => (int)($_POST['location_id'] ?? 1),
            'floor_area'         => trim($_POST['floor_area'] ?? ''),
            'brand'              => $brand,
            'model_number'       => trim($_POST['model_number'] ?? ''),
            'serial_number'      => trim($_POST['serial_number'] ?? ''),
            'barcode_qr'         => $barcodeQr,
            'qr_count'           => $qrCount,
            'asset_labels_json'  => json_encode($assetLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'qr_type'            => $variantIdEnabled ? 'VARIANT_ID' : 'ASSET_CODE',
            'specifications'     => trim($_POST['specifications'] ?? ''),
            'purchase_date'      => trim($_POST['purchase_date'] ?? ''),
            'purchase_cost'      => $purchaseCost,
            'vendor_name'        => trim($_POST['vendor_name'] ?? ''),
            'vendor_contact'     => $vendorContact,
            'invoice_number'     => trim($_POST['invoice_number'] ?? ''),
            'warranty_expiry'    => trim($_POST['warranty_expiry'] ?? ''),
            'useful_life_years'  => (int)($_POST['useful_life_years'] ?? 5),
            'salvage_value'      => (float)($_POST['salvage_value'] ?? 0),
            'current_book_value' => (float)($_POST['current_book_value'] ?? $purchaseCost),
            'status'             => $status,
            'condition_state'    => $conditionState,
            'custodian_id'       => $custodianId,
            'custodian_name'     => $custodianName,
            'notes'              => trim($_POST['notes'] ?? ''),
            'created_by'         => Auth::id() ?? 1,
        ];

        try {
            $id = Asset::create($data);
            Response::redirectWithSuccess('assets', "Asset '{$name}' ({$assetCode}) registered successfully with QR ID '{$barcodeQr}'.");
        } catch (Exception $e) {
            Response::redirectWithError('assets/create', 'Failed to register asset: ' . $e->getMessage());
        }
    }

    public function view(string $id): void {
        if (!hasPermission('asset_register', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied.');
            return;
        }

        $asset = Asset::find((int)$id);
        if (!$asset) {
            Response::error(404, 'Asset not found.');
            return;
        }

        $maintenanceLogs = Asset::getMaintenanceHistory((int)$id);

        Response::view('assets.view', [
            'pageTitle'       => 'Asset: ' . $asset['name'] . ' (' . $asset['asset_code'] . ')',
            'activeModule'    => 'assets',
            'activeMenu'      => 'assets-list',
            'breadcrumb'      => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => $asset['asset_code']],
            ],
            'asset'           => $asset,
            'maintenanceLogs' => $maintenanceLogs,
        ]);
    }

    public function resolveQr(string $code): void {
        if (!hasPermission('asset_register', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied.');
            return;
        }

        $asset = Asset::findByQr(rawurldecode($code));
        if (!$asset) {
            Response::error(404, 'Asset not found for this QR code.');
            return;
        }

        Response::redirect(url('assets/view/' . $asset['id']));
    }

    public function edit(string $id): void {
        if (!hasPermission('asset_register', 'edit') && !hasPermission('assets', 'edit')) {
            Response::error(403, 'Access denied.');
            return;
        }

        $asset = Asset::find((int)$id);
        if (!$asset) {
            Response::error(404, 'Asset not found.');
            return;
        }

        $categories = AssetCategory::getAll();
        $showVariantAttributes = SettingsService::get('asset_variant_id_enabled', false) === true
            || ($asset['qr_type'] ?? '') === 'VARIANT_ID';
        $locationConcerns = function_exists('allActiveConcerns') ? allActiveConcerns() : (Database::fetchAll("SELECT id, name, code FROM concerns WHERE is_active = 1 ORDER BY name ASC") ?: []);

        Response::view('assets.edit', [
            'pageTitle'        => 'Edit Asset: ' . $asset['asset_code'],
            'activeModule'     => 'assets',
            'activeMenu'       => 'assets-list',
            'breadcrumb'       => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => $asset['asset_code'], 'url' => url('assets/view/' . $asset['id'])],
                ['label' => 'Edit'],
            ],
            'asset'            => $asset,
            'categories'       => $categories,
            'locationConcerns' => $locationConcerns,
        ]);
    }

    public function update(string $id): void {
        if (!hasPermission('asset_register', 'edit') && !hasPermission('assets', 'edit')) {
            Response::error(403, 'Access denied.');
            return;
        }
        $this->ensureAssetLocationTypeVarchar();

        $assetId = (int)$id;
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);

        if ($name === '' || $categoryId <= 0) {
            Response::redirectWithError('assets/edit/' . $assetId, 'Asset Name and Category are required.');
            return;
        }

        $data = [
            'name'               => $name,
            'category_id'        => $categoryId,
            'location_type'      => $_POST['location_type'] ?? 'PRODUCTION',
            'location_id'        => (int)($_POST['location_id'] ?? 1),
            'floor_area'         => trim($_POST['floor_area'] ?? ''),
            'brand'              => trim($_POST['brand'] ?? ''),
            'model_number'       => trim($_POST['model_number'] ?? ''),
            'serial_number'      => trim($_POST['serial_number'] ?? ''),
            'specifications'     => trim($_POST['specifications'] ?? ''),
            'purchase_date'      => trim($_POST['purchase_date'] ?? ''),
            'purchase_cost'      => (float)($_POST['purchase_cost'] ?? 0),
            'vendor_name'        => trim($_POST['vendor_name'] ?? ''),
            'vendor_contact'     => trim($_POST['vendor_contact'] ?? ''),
            'invoice_number'     => trim($_POST['invoice_number'] ?? ''),
            'warranty_expiry'    => trim($_POST['warranty_expiry'] ?? ''),
            'useful_life_years'  => (int)($_POST['useful_life_years'] ?? 5),
            'salvage_value'      => (float)($_POST['salvage_value'] ?? 0),
            'current_book_value' => (float)($_POST['current_book_value'] ?? 0),
            'status'             => $_POST['status'] ?? 'IN_USE',
            'condition_state'    => $_POST['condition_state'] ?? 'GOOD',
            'custodian_name'     => trim($_POST['custodian_name'] ?? ''),
            'notes'              => trim($_POST['notes'] ?? ''),
        ];

        try {
            Asset::update($assetId, $data);
            Response::redirectWithSuccess('assets', 'Asset details updated successfully!');
        } catch (Exception $e) {
            Response::redirectWithError('assets/edit/' . $assetId, 'Failed to update asset: ' . $e->getMessage());
        }
    }

    public function delete(string $id): void {
        if (!hasPermission('asset_register', 'delete') && !hasPermission('assets', 'delete') && !isSuperAdmin()) {
            Response::error(403, 'Access denied.');
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::redirectWithError('assets', 'Invalid security token. Please try again.');
            return;
        }
        $assetId = (int)$id;
        $asset = Asset::find($assetId);
        if (!$asset) {
            Response::redirectWithError('assets', 'Asset not found.');
            return;
        }
        try {
            Database::beginTransaction();
            try {
                Database::execute("DELETE FROM asset_maintenance_logs WHERE asset_id = ?", [$assetId]);
            } catch (\Throwable $e) {}
            Database::execute("DELETE FROM assets WHERE id = ?", [$assetId]);
            Database::commit();
            try {
                AuditService::log('assets', 'DELETE', 'assets', $assetId, $asset, null);
            } catch (\Throwable $e) {}
            Response::redirectWithSuccess('assets', "Asset '{$asset['asset_code']}' deleted successfully.");
        } catch (\Throwable $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            Response::redirectWithError('assets', 'Could not delete asset: ' . $e->getMessage());
        }
    }

    public function printLabel(string $id): void {
        if (!hasPermission('asset_register', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied.');
            return;
        }

        $asset = Asset::find((int)$id);
        if (!$asset) {
            Response::error(404, 'Asset not found.');
            return;
        }

        Response::viewOnly('assets.print_label', [
            'asset' => $asset,
        ]);
    }

    public function saveLabels(string $id): void {
        if (!hasPermission('asset_register', 'edit') && !hasPermission('assets', 'edit')) {
            Response::json(['success' => false, 'message' => 'Access denied.'], 403);
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::json(['success' => false, 'message' => 'Invalid security token.'], 403);
            return;
        }
        $assetId = (int)$id;
        $asset = Asset::find($assetId);
        if (!$asset) {
            Response::json(['success' => false, 'message' => 'Asset not found.'], 404);
            return;
        }
        $assetCode = trim((string)($_POST['asset_code'] ?? $asset['asset_code']));
        $name = trim((string)($_POST['name'] ?? $asset['name']));
        $floorArea = trim((string)($_POST['floor_area'] ?? ($asset['floor_area'] ?? '')));
        $rawCodes = is_array($_POST['unit_codes'] ?? null) ? $_POST['unit_codes'] : [];

        $existingLabels = [];
        if (!empty($asset['asset_labels_json'])) {
            $decoded = json_decode((string)$asset['asset_labels_json'], true);
            if (is_array($decoded)) $existingLabels = $decoded;
        }
        $qrCount = max(1, count($rawCodes) ?: (int)($asset['qr_count'] ?? 1));
        $updatedLabels = [];
        for ($i = 0; $i < $qrCount; $i++) {
            $code = trim((string)($rawCodes[$i] ?? ($existingLabels[$i]['label_code'] ?? ($assetCode . ' - ' . ($i + 1) . '/' . $qrCount))));
            $updatedLabels[] = [
                'label_code'      => $code,
                'staff_name'      => (string)($existingLabels[$i]['staff_name'] ?? ($asset['custodian_name'] ?? '')),
                'condition_state' => (string)($existingLabels[$i]['condition_state'] ?? ($asset['condition_state'] ?? 'GOOD')),
            ];
        }

        Asset::update($assetId, [
            'name'              => $name !== '' ? $name : $asset['name'],
            'floor_area'        => $floorArea,
            'qr_count'          => $qrCount,
            'asset_labels_json' => json_encode($updatedLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        if ($assetCode !== '' && $assetCode !== $asset['asset_code']) {
            Database::execute("UPDATE assets SET asset_code = ? WHERE id = ?", [$assetCode, $assetId]);
        }

        Response::json([
            'success' => true,
            'message' => 'Asset labels updated.',
            'print_url' => url('assets/print/' . $assetId),
        ]);
    }

    public function printLabelBatch(): void {
        if (!hasPermission('asset_register', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied.');
            return;
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))), static function ($id) {
            return $id > 0;
        })));
        if (!$ids || count($ids) > 200) {
            Response::error(400, 'Select between 1 and 200 assets to print.');
            return;
        }
        $assets = [];
        foreach ($ids as $id) {
            $asset = Asset::find($id);
            if ($asset) $assets[] = $asset;
        }
        if (!$assets) {
            Response::error(404, 'No selected assets were found.');
            return;
        }
        Response::viewOnly('assets.print_labels', ['assets' => $assets]);
    }

    public function maintenanceList(): void {
        if (!hasPermission('asset_maintenance', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied.');
            return;
        }

        $filters = [
            'search'       => trim($_GET['search'] ?? ''),
            'status'       => trim($_GET['status'] ?? ''),
            'service_type' => trim($_GET['service_type'] ?? ''),
            'asset_id'     => trim($_GET['asset_id'] ?? ''),
        ];

        $logs = AssetMaintenance::getAll($filters);

        Response::view('assets.maintenance_list', [
            'pageTitle'    => 'Asset Maintenance & Repair Logs',
            'activeModule' => 'assets',
            'activeMenu'   => 'assets-maintenance',
            'breadcrumb'   => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => 'Maintenance Logs'],
            ],
            'logs'         => $logs,
            'filters'      => $filters,
        ]);
    }

    public function maintenanceCreate(): void {
        if (!hasPermission('asset_maintenance', 'create') && !hasPermission('assets', 'create')) {
            Response::error(403, 'Access denied.');
            return;
        }
        // Asset maintenance is independent of POS/Cash Flow shifts

        $assets = Asset::getAll();
        $nextLogNumber = AssetMaintenance::generateLogNumber();
        $selectedAssetId = (int)($_GET['asset_id'] ?? 0);

        Response::view('assets.maintenance_create', [
            'pageTitle'       => 'Log Asset Maintenance Ticket',
            'activeModule'    => 'assets',
            'activeMenu'      => 'assets-maintenance-create',
            'breadcrumb'      => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => 'Maintenance', 'url' => url('assets/maintenance')],
                ['label' => 'Log Ticket'],
            ],
            'assets'          => $assets,
            'nextLogNumber'   => $nextLogNumber,
            'selectedAssetId' => $selectedAssetId,
        ]);
    }

    public function maintenanceStore(): void {
        if (!hasPermission('asset_maintenance', 'create') && !hasPermission('assets', 'create')) {
            Response::error(403, 'Access denied.');
            return;
        }
        // Asset maintenance is independent of POS/Cash Flow shifts

        $assetId = (int)($_POST['asset_id'] ?? 0);
        if ($assetId <= 0) {
            Response::redirectWithError('assets/maintenance/create', 'Please select an asset.');
            return;
        }

        $logNumber = trim($_POST['log_number'] ?? '') ?: AssetMaintenance::generateLogNumber();

        $data = [
            'log_number'         => $logNumber,
            'asset_id'           => $assetId,
            'service_type'       => $_POST['service_type'] ?? 'ROUTINE_PREVENTIVE',
            'issue_description'  => trim($_POST['issue_description'] ?? ''),
            'action_taken'       => trim($_POST['action_taken'] ?? ''),
            'serviced_by_vendor' => trim($_POST['serviced_by_vendor'] ?? ''),
            'technician_name'    => trim($_POST['technician_name'] ?? ''),
            'technician_contact' => trim($_POST['technician_contact'] ?? ''),
            'service_cost'       => (float)($_POST['service_cost'] ?? 0),
            'parts_replaced'     => trim($_POST['parts_replaced'] ?? ''),
            'service_date'       => trim($_POST['service_date'] ?? date('Y-m-d')),
            'next_due_date'      => trim($_POST['next_due_date'] ?? ''),
            'downtime_hours'     => (float)($_POST['downtime_hours'] ?? 0),
            'status'             => $_POST['status'] ?? 'COMPLETED',
            'created_by'         => Auth::id() ?? 1,
        ];

        try {
            $logId = AssetMaintenance::create($data);
            Response::redirectWithSuccess('assets/maintenance', "Maintenance log {$logNumber} recorded successfully!");
        } catch (Exception $e) {
            Response::redirectWithError('assets/maintenance/create', 'Failed to save maintenance ticket: ' . $e->getMessage());
        }
    }

    public function maintenanceView(string $id): void {
        if (!hasPermission('asset_maintenance', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied.');
            return;
        }

        $log = AssetMaintenance::find((int)$id);
        if (!$log) {
            Response::error(404, 'Maintenance log not found.');
            return;
        }

        Response::view('assets.maintenance_view', [
            'pageTitle'    => 'Maintenance Ticket: ' . $log['log_number'],
            'activeModule' => 'assets',
            'activeMenu'   => 'assets-maintenance',
            'breadcrumb'   => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => 'Maintenance', 'url' => url('assets/maintenance')],
                ['label' => $log['log_number']],
            ],
            'log'          => $log,
        ]);
    }

    public function maintenanceEdit(string $id): void {
        if (!hasPermission('asset_maintenance', 'edit') && !hasPermission('assets', 'edit') && !isSuperAdmin()) {
            Response::error(403, 'Access denied.');
            return;
        }
        $log = AssetMaintenance::find((int)$id);
        if (!$log) {
            Response::error(404, 'Maintenance log not found.');
            return;
        }
        $assets = Asset::getAll();
        Response::view('assets.maintenance_edit', [
            'pageTitle'    => 'Edit Maintenance Ticket: ' . $log['log_number'],
            'activeModule' => 'assets',
            'activeMenu'   => 'assets-maintenance',
            'breadcrumb'   => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => 'Maintenance', 'url' => url('assets/maintenance')],
                ['label' => 'Edit ' . $log['log_number']],
            ],
            'log'          => $log,
            'assets'       => $assets,
        ]);
    }

    public function maintenanceUpdate(string $id): void {
        if (!hasPermission('asset_maintenance', 'edit') && !hasPermission('assets', 'edit') && !isSuperAdmin()) {
            Response::error(403, 'Access denied.');
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::redirectWithError('assets/maintenance', 'Invalid security token.');
            return;
        }
        $logId = (int)$id;
        $log = AssetMaintenance::find($logId);
        if (!$log) {
            Response::redirectWithError('assets/maintenance', 'Maintenance log not found.');
            return;
        }
        $assetId = (int)($_POST['asset_id'] ?? 0);
        if ($assetId <= 0) {
            Response::redirectWithError('assets/maintenance/edit/' . $logId, 'Please select an asset.');
            return;
        }
        try {
            $nextDue = trim((string)($_POST['next_due_date'] ?? ''));
            $serviceDate = trim((string)($_POST['service_date'] ?? $log['service_date']));
            Database::execute(
                "UPDATE asset_maintenance_logs
                 SET asset_id = ?, service_type = ?, issue_description = ?, action_taken = ?,
                     serviced_by_vendor = ?, technician_name = ?, technician_contact = ?,
                     service_cost = ?, parts_replaced = ?, service_date = ?, next_due_date = ?,
                     downtime_hours = ?, status = ?
                 WHERE id = ?",
                [
                    $assetId,
                    $_POST['service_type'] ?? 'ROUTINE_PREVENTIVE',
                    trim((string)($_POST['issue_description'] ?? '')),
                    trim((string)($_POST['action_taken'] ?? '')),
                    trim((string)($_POST['serviced_by_vendor'] ?? '')),
                    trim((string)($_POST['technician_name'] ?? '')),
                    trim((string)($_POST['technician_contact'] ?? '')),
                    (float)($_POST['service_cost'] ?? 0),
                    trim((string)($_POST['parts_replaced'] ?? '')),
                    $serviceDate,
                    $nextDue !== '' ? $nextDue : null,
                    (float)($_POST['downtime_hours'] ?? 0),
                    $_POST['status'] ?? 'COMPLETED',
                    $logId,
                ]
            );
            Response::redirectWithSuccess('assets/maintenance', "Maintenance log {$log['log_number']} updated successfully!");
        } catch (\Throwable $e) {
            Response::redirectWithError('assets/maintenance/edit/' . $logId, 'Failed to update maintenance ticket: ' . $e->getMessage());
        }
    }

    public function maintenanceDelete(string $id): void {
        if (!hasPermission('asset_maintenance', 'delete') && !hasPermission('assets', 'delete') && !isSuperAdmin()) {
            Response::error(403, 'Access denied.');
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::redirectWithError('assets/maintenance', 'Invalid security token.');
            return;
        }
        $logId = (int)$id;
        $log = AssetMaintenance::find($logId);
        if (!$log) {
            Response::redirectWithError('assets/maintenance', 'Maintenance log not found.');
            return;
        }
        try {
            Database::execute("DELETE FROM asset_maintenance_logs WHERE id = ?", [$logId]);
            try {
                AuditService::log('assets', 'DELETE', 'asset_maintenance_logs', $logId, $log, null);
            } catch (\Throwable $e) {}
            Response::redirectWithSuccess('assets/maintenance', "Maintenance log '{$log['log_number']}' deleted successfully.");
        } catch (\Throwable $e) {
            Response::redirectWithError('assets/maintenance', 'Could not delete maintenance log: ' . $e->getMessage());
        }
    }

    public function lookupTransferAsset(): void {
        if (!hasPermission('asset_transfers', 'create') && !hasPermission('asset_transfers', 'edit')
            && !hasPermission('asset_register', 'create') && !hasPermission('asset_register', 'edit')
            && !hasPermission('assets', 'edit')) {
            Response::json(['success' => false, 'message' => 'Access denied.'], 403);
            return;
        }

        Asset::ensureTransferSchema();
        $code = trim((string)($_GET['code'] ?? ''));
        if ($code === '' || strlen($code) > 200) {
            Response::json(['success' => false, 'message' => 'Enter or scan an asset QR code.'], 422);
            return;
        }

        $asset = Asset::findByQr($code);
        if (!$asset) {
            Response::json(['success' => false, 'message' => 'No asset was found for this QR code.'], 404);
            return;
        }

        $activeCid = function_exists('currentConcernId') ? currentConcernId() : null;
        $assetConcernId = (int)($asset['concern_id'] ?? 1);
        if ($activeCid !== null && $assetConcernId !== (int)$activeCid) {
            Response::json(['success' => false, 'message' => 'This asset does not belong to the active concern.'], 422);
            return;
        }

        $status = strtoupper((string)($asset['status'] ?? 'IN_USE'));
        if ($status === 'OUTWARDED' || !empty($asset['asset_outward_id'])) {
            Response::json(['success' => false, 'message' => 'This asset is already in an active outward transfer.'], 422);
            return;
        }
        if (in_array($status, ['DISPOSED', 'WRITTEN_OFF'], true)) {
            Response::json(['success' => false, 'message' => 'Disposed or written-off assets cannot be transferred.'], 422);
            return;
        }

        $concern = Database::fetchOne("SELECT name FROM concerns WHERE id = ?", [$assetConcernId]);
        Response::json([
            'success' => true,
            'asset' => [
                'id' => (int)$asset['id'],
                'asset_code' => (string)$asset['asset_code'],
                'barcode_qr' => (string)$asset['barcode_qr'],
                'qr_type' => (string)($asset['qr_type'] ?? 'ASSET_CODE'),
                'name' => (string)$asset['name'],
                'category_name' => (string)($asset['category_name'] ?? ''),
                'serial_number' => (string)($asset['serial_number'] ?? ''),
                'color_name' => (string)($asset['color_name'] ?? ''),
                'design_name' => (string)($asset['design_name'] ?? ''),
                'size_name' => (string)($asset['size_name'] ?? ''),
                'concern_id' => $assetConcernId,
                'concern_name' => (string)($concern['name'] ?? 'Current Concern'),
                'status' => $status,
                'current_book_value' => (float)($asset['current_book_value'] ?? 0),
                'view_url' => url('assets/view/' . $asset['id']),
            ],
        ]);
    }

    public function transfers(): void {
        if (!hasPermission('asset_transfers', 'view') && !hasPermission('asset_register', 'view') && !hasPermission('assets', 'view')) {
            Response::error(403, 'Access denied.');
            return;
        }
        Asset::ensureTransferSchema();

        $activeCid = function_exists('currentConcernId') ? currentConcernId() : null;
        $allConcerns = function_exists('allActiveConcerns')
            ? allActiveConcerns()
            : (Database::fetchAll("SELECT id, name, code, concern_type FROM concerns WHERE is_active = 1 ORDER BY name ASC") ?: []);

        $destConcerns = array_values(array_filter($allConcerns, static function ($c) use ($activeCid) {
            return $activeCid === null || (int)$c['id'] !== (int)$activeCid;
        }));

        $transferableAssets = Asset::getAll(['transferable_only' => true]);

        $aoWhere = $activeCid !== null ? "WHERE COALESCE(ao.concern_id, 1) = ?" : "WHERE 1=1";
        $aoParams = $activeCid !== null ? [(int)$activeCid] : [];
        $transfers = Database::fetchAll(
            "SELECT ao.*,
                    COALESCE(c_src.name, 'Main Concern') AS source_concern_name,
                    COALESCE(c_src.code, '') AS source_concern_code,
                    COALESCE(c_dest.name, 'Destination Concern') AS destination_concern_name,
                    COALESCE(c_dest.code, '') AS destination_concern_code,
                    u_rec.full_name AS inwarded_by_name,
                    u_crt.full_name AS created_by_name
             FROM asset_outwards ao
             LEFT JOIN concerns c_src ON c_src.id = COALESCE(ao.concern_id, 1)
             LEFT JOIN concerns c_dest ON c_dest.id = ao.destination_concern_id
             LEFT JOIN users u_rec ON u_rec.id = ao.inwarded_by
             LEFT JOIN users u_crt ON u_crt.id = ao.created_by
             {$aoWhere}
             ORDER BY (ao.inward_status = 'PENDING') DESC, ao.id DESC",
            $aoParams
        ) ?: [];

        if (!empty($transfers)) {
            $aoIds = array_column($transfers, 'id');
            $ph = implode(',', array_fill(0, count($aoIds), '?'));
            $items = Database::fetchAll(
                "SELECT * FROM asset_outward_items WHERE asset_outward_id IN ($ph) ORDER BY id ASC",
                $aoIds
            ) ?: [];
            $itemMap = [];
            foreach ($items as $it) {
                $itemMap[(int)$it['asset_outward_id']][] = $it;
            }
            foreach ($transfers as &$tr) {
                $tr['items'] = $itemMap[(int)$tr['id']] ?? [];
            }
            unset($tr);
        }

        $pendingCount = 0;
        $receivedCount = 0;
        $transferredValue = 0.0;
        foreach ($transfers as $tr) {
            if (($tr['inward_status'] ?? 'PENDING') === 'RECEIVED') {
                $receivedCount++;
            } else {
                $pendingCount++;
            }
            $transferredValue += (float)($tr['total_book_value'] ?? 0);
        }

        Response::view('assets.transfers', [
            'pageTitle'          => 'Assets Transfer (Concern Outward)',
            'activeModule'       => 'assets',
            'activeMenu'         => 'assets-transfers',
            'breadcrumb'         => [
                ['label' => 'Asset Management', 'url' => url('assets')],
                ['label' => 'Assets Transfer'],
            ],
            'transfers'          => $transfers,
            'transferableAssets' => $transferableAssets,
            'allConcerns'        => $allConcerns,
            'destConcerns'       => $destConcerns,
            'activeCid'          => $activeCid,
            'metrics'            => [
                'total'             => count($transfers),
                'pending'           => $pendingCount,
                'received'          => $receivedCount,
                'transferred_value' => $transferredValue,
            ],
        ]);
    }

    public function storeTransfer(): void {
        if (!hasPermission('asset_transfers', 'create') && !hasPermission('asset_transfers', 'edit')
            && !hasPermission('asset_register', 'create') && !hasPermission('asset_register', 'edit')
            && !hasPermission('assets', 'edit')) {
            Response::error(403, 'Access denied.');
            return;
        }
        Asset::ensureTransferSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('assets/transfers', 'error', 'Invalid security token. Please try again.');
            return;
        }

        $activeCid = function_exists('currentConcernId') ? currentConcernId() : null;
        $destConcernId = (int)($_POST['destination_concern_id'] ?? 0);
        $vehicleNumber = trim((string)($_POST['vehicle_number'] ?? ''));
        $driverName = trim((string)($_POST['driver_name'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $outwardDate = trim((string)($_POST['outward_date'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $outwardDate)) {
            $outwardDate = date('Y-m-d');
        }

        $rawAssetIds = is_array($_POST['asset_ids'] ?? null) ? $_POST['asset_ids'] : [];
        $assetIds = array_values(array_unique(array_filter(array_map('intval', $rawAssetIds), static fn($v) => $v > 0)));

        if ($destConcernId <= 0) {
            Response::redirect('assets/transfers', 'error', 'Please select a Destination Concern.');
            return;
        }
        $destConcern = Database::fetchOne("SELECT id, name, code FROM concerns WHERE id = ? AND is_active = 1", [$destConcernId]);
        if (!$destConcern) {
            Response::redirect('assets/transfers', 'error', 'Selected Destination Concern not found or inactive.');
            return;
        }
        if (empty($assetIds)) {
            Response::redirect('assets/transfers', 'error', 'Please select at least one Asset to transfer.');
            return;
        }

        Database::beginTransaction();
        try {
            $ph = implode(',', array_fill(0, count($assetIds), '?'));
            $lockedAssets = Database::fetchAll(
                "SELECT a.*, COALESCE(c.name, '') AS category_name
                 FROM assets a
                 LEFT JOIN asset_categories c ON c.id = a.category_id
                 WHERE a.id IN ($ph) FOR UPDATE",
                $assetIds
            );
            $assetMap = [];
            foreach ($lockedAssets as $la) {
                $assetMap[(int)$la['id']] = $la;
            }

            $sourceCid = $activeCid;
            $totalBookValue = 0.0;
            $validatedAssets = [];

            foreach ($assetIds as $aId) {
                $asset = $assetMap[$aId] ?? null;
                if (!$asset) {
                    throw new \RuntimeException("Asset #{$aId} was not found.");
                }
                $aCid = (int)($asset['concern_id'] ?? 1);
                if ($activeCid !== null && $aCid !== (int)$activeCid) {
                    throw new \RuntimeException("Asset '{$asset['asset_code']}' does not belong to the active concern.");
                }
                if ($sourceCid === null) {
                    $sourceCid = $aCid;
                } elseif ((int)$sourceCid !== $aCid) {
                    throw new \RuntimeException("All assets in a single transfer must belong to the same source concern.");
                }
                if ((int)$sourceCid === $destConcernId) {
                    throw new \RuntimeException("Asset '{$asset['asset_code']}' is already in '{$destConcern['name']}'.");
                }
                $st = strtoupper((string)($asset['status'] ?? 'IN_USE'));
                if ($st === 'OUTWARDED' || !empty($asset['asset_outward_id'])) {
                    throw new \RuntimeException("Asset '{$asset['asset_code']}' is already in an active outward transfer.");
                }
                if (in_array($st, ['DISPOSED', 'WRITTEN_OFF'], true)) {
                    throw new \RuntimeException("Disposed/written-off asset '{$asset['asset_code']}' cannot be transferred.");
                }
                $totalBookValue += (float)($asset['current_book_value'] ?? 0);
                $validatedAssets[] = $asset;
            }

            $outwardNum = 'AST-OUT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $userId = (int)(Auth::id() ?? 0) ?: null;
            Database::execute(
                "INSERT INTO asset_outwards
                 (outward_number, concern_id, destination_concern_id, vehicle_number, driver_name, notes,
                  total_assets, total_book_value, outward_date, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $outwardNum,
                    (int)$sourceCid,
                    $destConcernId,
                    $vehicleNumber !== '' ? $vehicleNumber : null,
                    $driverName !== '' ? $driverName : null,
                    $notes !== '' ? $notes : null,
                    count($validatedAssets),
                    round($totalBookValue, 2),
                    $outwardDate,
                    $userId,
                ]
            );
            $outwardId = (int)Database::lastInsertId();

            foreach ($validatedAssets as $asset) {
                $prevStatus = strtoupper((string)($asset['status'] ?? 'IN_USE'));
                Database::execute(
                    "INSERT INTO asset_outward_items
                     (asset_outward_id, asset_id, asset_code, asset_name, category_name, serial_number, book_value, prev_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $outwardId,
                        (int)$asset['id'],
                        (string)$asset['asset_code'],
                        (string)$asset['name'],
                        $asset['category_name'] ?? null,
                        $asset['serial_number'] ?? null,
                        (float)($asset['current_book_value'] ?? 0),
                        $prevStatus,
                    ]
                );
                Database::execute(
                    "UPDATE assets SET status = 'OUTWARDED', asset_outward_id = ?, outward_concern_id = ?, updated_at = NOW() WHERE id = ?",
                    [$outwardId, $destConcernId, (int)$asset['id']]
                );
            }

            Database::commit();
            try {
                AuditService::log('assets', 'transfer_outward', 'asset_outwards', $outwardId, null, [
                    'outward_number'         => $outwardNum,
                    'destination_concern_id' => $destConcernId,
                    'total_assets'           => count($validatedAssets),
                ]);
            } catch (\Throwable $e) {}
            Response::redirect('assets/transfers', 'success', "Asset Transfer {$outwardNum} dispatched to {$destConcern['name']} (" . count($validatedAssets) . " asset(s)). It will move to their Asset Register once received in Inward.");
        } catch (\Throwable $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            Response::redirect('assets/transfers', 'error', 'Asset Transfer failed: ' . $e->getMessage());
        }
    }

    public function updateTransfer(string $id): void {
        if (!hasPermission('asset_register', 'edit') && !hasPermission('assets', 'edit') && !isSuperAdmin()) {
            Response::error(403, 'Access denied.');
            return;
        }
        if (!CSRF::validateRequest()) {
            Response::redirect('assets/transfers', 'error', 'Invalid security token.');
            return;
        }
        $transferId = (int)$id;
        $row = Database::fetchOne("SELECT * FROM asset_outwards WHERE id = ?", [$transferId]);
        if (!$row) {
            Response::redirect('assets/transfers', 'error', 'Assets Outward record not found.');
            return;
        }
        if (!empty($row['inwarded_at'])) {
            Response::redirect('assets/transfers', 'error', 'Cannot edit an outward that has already been received.');
            return;
        }
        $date = trim((string)($_POST['outward_date'] ?? $row['outward_date']));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = $row['outward_date'];
        $vehicle = trim((string)($_POST['vehicle_number'] ?? ''));
        $driver = trim((string)($_POST['driver_name'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        Database::execute(
            "UPDATE asset_outwards SET outward_date = ?, vehicle_number = ?, driver_name = ?, notes = ? WHERE id = ?",
            [$date, $vehicle ?: null, $driver ?: null, $notes ?: null, $transferId]
        );
        Response::redirect('assets/transfers', 'success', "Updated Assets Outward {$row['outward_number']}.");
    }

    public function deleteTransfer(string $id): void {
        if (!hasPermission('asset_transfers', 'delete') && !hasPermission('asset_transfers', 'edit')
            && !hasPermission('asset_register', 'delete') && !hasPermission('asset_register', 'edit')
            && !hasPermission('assets', 'delete') && !isSuperAdmin()) {
            Response::error(403, 'Access denied.');
            return;
        }
        Asset::ensureTransferSchema();
        if (!CSRF::validateRequest()) {
            Response::redirect('assets/transfers', 'error', 'Invalid security token.');
            return;
        }
        $outwardId = (int)$id;
        $activeCid = function_exists('currentConcernId') ? currentConcernId() : null;
        $row = Database::fetchOne("SELECT * FROM asset_outwards WHERE id = ?", [$outwardId]);
        if (!$row) {
            Response::redirect('assets/transfers', 'error', 'Asset transfer record not found.');
            return;
        }
        if ($activeCid !== null && (int)($row['concern_id'] ?? 1) !== (int)$activeCid) {
            Response::redirect('assets/transfers', 'error', 'You cannot cancel a transfer created by another concern.');
            return;
        }
        if (($row['inward_status'] ?? 'PENDING') === 'RECEIVED') {
            Response::redirect('assets/transfers', 'error', "Asset Transfer {$row['outward_number']} has already been received by the destination concern.");
            return;
        }

        Database::beginTransaction();
        try {
            $items = Database::fetchAll("SELECT * FROM asset_outward_items WHERE asset_outward_id = ?", [$outwardId]) ?: [];
            foreach ($items as $it) {
                $restoreStatus = strtoupper((string)($it['prev_status'] ?? 'IN_USE'));
                if ($restoreStatus === 'OUTWARDED' || $restoreStatus === '') {
                    $restoreStatus = 'IN_USE';
                }
                Database::execute(
                    "UPDATE assets SET status = ?, asset_outward_id = NULL, outward_concern_id = NULL, updated_at = NOW()
                     WHERE id = ? AND asset_outward_id = ?",
                    [$restoreStatus, (int)$it['asset_id'], $outwardId]
                );
            }
            Database::execute("DELETE FROM asset_outward_items WHERE asset_outward_id = ?", [$outwardId]);
            Database::execute("DELETE FROM asset_outwards WHERE id = ?", [$outwardId]);
            Database::commit();
            try {
                AuditService::log('assets', 'DELETE', 'asset_outwards', $outwardId, $row, null);
            } catch (\Throwable $e) {}
            Response::redirect('assets/transfers', 'success', "Pending Asset Transfer {$row['outward_number']} cancelled and assets restored.");
        } catch (\Throwable $e) {
            if (Database::inTransaction()) {
                Database::rollback();
            }
            Response::redirect('assets/transfers', 'error', 'Could not cancel Asset Transfer: ' . $e->getMessage());
        }
    }
}
