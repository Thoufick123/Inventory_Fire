<?php
// views/admin/concerns/view.php — Read-only Concern Detail Page
$typeBadge = match($concern['concern_type'] ?? 'HEAD_OFFICE') {
    'PRODUCTION' => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', '🏭 Production'],
    'WAREHOUSE'  => ['bg-info-subtle text-info-emphasis border-info-subtle', '🏢 Warehouse'],
    'RETAIL'     => ['bg-success-subtle text-success-emphasis border-success-subtle', '🛍️ Retail POS'],
    default      => ['bg-secondary-subtle text-secondary-emphasis border-secondary-subtle', '🌐 Head Office'],
};

$STANDARD_MODULES = [
    'production'    => ['label' => 'Production', 'icon' => 'bi-gear-wide-connected'],
    'purchases'     => ['label' => 'Purchases',  'icon' => 'bi-cart3'],
    'warehouse'     => ['label' => 'Warehouse',  'icon' => 'bi-buildings'],
    'retail_pos'    => ['label' => 'Retail POS', 'icon' => 'bi-shop'],
    'digital_sales' => ['label' => 'Digital Sales','icon'=> 'bi-globe'],
    'returns'       => ['label' => 'Returns',    'icon' => 'bi-arrow-return-left'],
    'expenses'      => ['label' => 'Expenses',   'icon' => 'bi-receipt'],
    'assets'        => ['label' => 'Assets',     'icon' => 'bi-tools'],
];
?>

<div class="page-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1">
            <i class="bi bi-buildings text-primary me-2"></i><?= e($concern['name']) ?>
        </h2>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge font-monospace bg-primary text-white"><?= e($concern['code']) ?></span>
            <span class="badge <?= $typeBadge[0] ?> border"><?= $typeBadge[1] ?></span>
            <?php if ($concern['is_active']): ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    <i class="bi bi-check-circle me-1"></i>Active
                </span>
            <?php else: ?>
                <span class="badge bg-secondary-subtle text-secondary border">
                    <i class="bi bi-pause-circle me-1"></i>Inactive
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasPermission('concerns', 'edit')): ?>
            <a href="<?= url('admin/concerns/edit/' . $concern['id']) ?>" class="btn btn-primary">
                <i class="bi bi-pencil me-1"></i> Edit Concern
            </a>
        <?php endif; ?>
        <a href="<?= url('admin/concerns') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Concerns
        </a>
    </div>
</div>

<div class="row g-4">

    <!-- Left Column -->
    <div class="col-lg-8">

        <!-- Identity & Legal Details -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-primary"></i>
                <h6 class="mb-0 fw-bold">Identity & Legal Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php if (!empty($concern['logo_url'])): ?>
                        <div class="col-12 mb-2">
                            <img src="<?= uploadUrl($concern['logo_url']) ?>" alt="Logo"
                                 class="border rounded bg-white p-2"
                                 style="max-height: 72px; max-width: 200px; object-fit: contain;">
                        </div>
                    <?php endif; ?>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Legal / Trade Name</div>
                        <div class="fw-semibold text-dark"><?= e($concern['legal_name'] ?: '—') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Concern Type</div>
                        <span class="badge <?= $typeBadge[0] ?> border"><?= $typeBadge[1] ?></span>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">GST Number</div>
                        <div class="font-monospace fw-semibold text-dark"><?= e($concern['gst_number'] ?: '—') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">PAN Number</div>
                        <div class="font-monospace fw-semibold text-dark"><?= e($concern['pan_number'] ?: '—') ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Registered Address</div>
                        <div class="text-dark"><?= nl2br(e($concern['address'] ?? '—')) ?></div>
                    </div>
                    <?php if (!empty($concern['state'])): ?>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">State</div>
                        <div class="text-dark"><?= e($concern['state']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($concern['pincode'])): ?>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Pincode</div>
                        <div class="text-dark font-monospace"><?= e($concern['pincode']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($concern['email'])): ?>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Email</div>
                        <div class="text-dark"><?= e($concern['email']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($concern['phone'])): ?>
                    <div class="col-sm-6">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Phone</div>
                        <div class="text-dark"><?= e($concern['phone']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Document Prefixes -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-text text-primary"></i>
                <h6 class="mb-0 fw-bold">Document Prefixes</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-4">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Invoice Prefix</div>
                        <code class="text-primary fs-6"><?= e($concern['invoice_prefix'] ?: '—') ?></code>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">PO Prefix</div>
                        <code class="text-primary fs-6"><?= e($concern['po_prefix'] ?: '—') ?></code>
                    </div>
                    <div class="col-sm-4">
                        <div class="text-muted small fw-semibold text-uppercase mb-1">Dispatch Prefix</div>
                        <code class="text-primary fs-6"><?= e($concern['dispatch_prefix'] ?: '—') ?></code>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assigned Staff -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-people text-primary"></i>
                    <h6 class="mb-0 fw-bold">Assigned Staff</h6>
                </div>
                <span class="badge bg-primary-subtle text-primary border"><?= count($assignedStaff) ?> Member(s)</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($assignedStaff)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-person-x fs-3 d-block mb-2 opacity-25"></i>
                        No staff members assigned to this concern yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase text-secondary">
                                    <th class="ps-4">Name</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Department</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Primary</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignedStaff as $st): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold text-dark">
                                            <a href="<?= url('admin/staff/view/' . $st['id']) ?>" class="text-decoration-none text-dark">
                                                <?= e($st['full_name']) ?>
                                            </a>
                                        </td>
                                        <td class="text-muted font-monospace small">@<?= e($st['username']) ?></td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary border">
                                                <?= e($st['role_name'] ?? 'Staff') ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted"><?= e(strtoupper($st['department'] ?? 'GENERAL')) ?></td>
                                        <td class="text-center">
                                            <?php if ($st['is_active']): ?>
                                                <span class="badge bg-success-subtle text-success border">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($st['is_default']): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border">
                                                    <i class="bi bi-star-fill me-1"></i>Primary
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted small">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Right Column -->
    <div class="col-lg-4">

        <!-- Quick Stats -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-graph-up text-primary"></i>
                <h6 class="mb-0 fw-bold">Quick Stats</h6>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="text-muted small fw-semibold text-uppercase">Staff</div>
                        <div class="fs-4 fw-bold text-primary"><?= count($assignedStaff) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted small fw-semibold text-uppercase">Units</div>
                        <div class="fs-4 fw-bold text-dark"><?= $unitCount ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted small fw-semibold text-uppercase">Modules On</div>
                        <div class="fs-4 fw-bold text-success"><?= count($enabledModuleKeys) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted small fw-semibold text-uppercase">Status</div>
                        <div class="fs-6 fw-bold mt-1">
                            <?php if ($concern['is_active']): ?>
                                <span class="text-success"><i class="bi bi-check-circle-fill"></i> Active</span>
                            <?php else: ?>
                                <span class="text-secondary"><i class="bi bi-pause-circle-fill"></i> Inactive</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Enabled Modules -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-toggles text-primary"></i>
                <h6 class="mb-0 fw-bold">Module Access</h6>
            </div>
            <div class="card-body p-3">
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($STANDARD_MODULES as $key => $mod): ?>
                        <?php $on = in_array($key, $enabledModuleKeys, true); ?>
                        <div class="d-flex align-items-center justify-content-between py-1 border-bottom">
                            <span class="small text-dark d-flex align-items-center gap-2">
                                <i class="bi <?= $mod['icon'] ?> text-<?= $on ? 'primary' : 'secondary' ?>"></i>
                                <?= $mod['label'] ?>
                            </span>
                            <?php if ($on): ?>
                                <span class="badge bg-success-subtle text-success border" style="font-size: 10px;">
                                    <i class="bi bi-check2 me-1"></i>Enabled
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 10px;">
                                    Off
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (hasPermission('concerns', 'edit')): ?>
                    <div class="mt-3">
                        <a href="<?= url('admin/concerns/modules/' . $concern['id']) ?>" class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-toggles me-1"></i> Manage Modules
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-lightning text-primary"></i>
                <h6 class="mb-0 fw-bold">Quick Actions</h6>
            </div>
            <div class="card-body d-flex flex-column gap-2 p-3">
                <?php if (hasPermission('concerns', 'edit')): ?>
                    <a href="<?= url('admin/concerns/edit/' . $concern['id']) ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-pencil me-1"></i> Edit Concern Details
                    </a>
                    <a href="<?= url('admin/concerns/modules/' . $concern['id']) ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-toggles me-1"></i> Configure Modules
                    </a>
                    <a href="<?= url('admin/concerns/toggle/' . $concern['id']) ?>"
                       class="btn btn-sm <?= $concern['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                       onclick="return confirm('<?= $concern['is_active'] ? 'Deactivate' : 'Activate' ?> this concern?')">
                        <i class="bi bi-<?= $concern['is_active'] ? 'pause' : 'play' ?>-circle me-1"></i>
                        <?= $concern['is_active'] ? 'Deactivate' : 'Activate' ?> Concern
                    </a>
                <?php endif; ?>
                <a href="<?= url('admin/concerns') ?>" class="btn btn-light border btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Concerns
                </a>
            </div>
        </div>

    </div>
</div>
