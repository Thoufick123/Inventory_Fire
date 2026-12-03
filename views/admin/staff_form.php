<?php
/**
 * Staff Form View (Create & Edit) with Dynamic Role Permissions Matrix
 */
$isEdit = !empty($staff['id']);
$formAction = $isEdit ? url('admin/staff/update/' . $staff['id']) : url('admin/staff/store');
$dept = strtoupper($_GET['department'] ?? $staff['department'] ?? 'ALL');
if (!in_array($dept, ['PRODUCTION', 'GENERAL', 'ALL'])) {
    $dept = 'ALL';
}

$hierarchicalModules = $hierarchicalModules ?? Role::getHierarchicalPermissions();
$rolePermissionsMap = $rolePermissionsMap ?? Role::getAllRolePermissionsMap();
$staffPermissions = array_map('intval', $staffPermissions ?? []);
$staffPermissions = Role::filterCrudPermissionIds($staffPermissions);

$totalPossiblePerms = 0;
foreach ($hierarchicalModules as $m) {
    foreach ($m['submodules'] as $s) {
        $totalPossiblePerms += array_sum(array_map(
            'count',
            Role::getCrudPermissionsByAction($s['permissions'] ?? [])
        ));
    }
}
?>
<style>
.perm-checkbox,
.row-all-toggle,
.concern-checkbox {
    width: 1.2rem;
    height: 1.2rem;
    border: 2px solid #64748b !important;
    cursor: pointer;
}
.perm-checkbox:hover,
.row-all-toggle:hover,
.concern-checkbox:hover {
    border-color: #0d6efd !important;
}
.perm-checkbox:checked,
.row-all-toggle:checked,
.concern-checkbox:checked {
    border-color: #0d6efd !important;
    background-color: #0d6efd !important;
}
</style>
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 fw-bold"><?= $isEdit ? 'Edit Staff Member' : 'Create New Staff Member' ?></h1>
            <p class="text-muted mb-0"><?= $isEdit ? 'Update account details, role assignment, and View, Create, Edit, or Delete access.' : 'Add a team member and assign View, Create, Edit, or Delete access.' ?></p>
        </div>
        <div>
            <a href="<?= url('admin/staff') ?>" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                <i class="bi bi-arrow-left"></i>
                <span>Back to Staff Directory</span>
            </a>
        </div>
    </div>

    <!-- Main Form -->
    <form method="POST" action="<?= $formAction ?>" id="staffForm">
        <?= CSRF::field() ?>
        <input type="hidden" name="permissions[]" value="">

        <div class="row justify-content-center">
            <div class="col-12 col-xl-11">

                <!-- 1. Personal Details & Credentials Card -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <h5 class="card-title mb-0 fw-bold">
                            <i class="bi <?= $isEdit ? 'bi-person-gear' : 'bi-person-plus' ?> text-primary me-2"></i>
                            Personal Details &amp; Credentials
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <!-- Full Name -->
                            <div class="col-12 col-md-6">
                                <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                    <input type="text" id="full_name" name="full_name" class="form-control" placeholder="e.g. Rahul Sharma" value="<?= e($staff['full_name'] ?? '') ?>" required>
                                </div>
                            </div>

                            <!-- Username -->
                            <div class="col-12 col-md-6">
                                <label for="username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">@</span>
                                    <input type="text" id="username" name="username" class="form-control" placeholder="e.g. rahul_sharma" value="<?= e($staff['username'] ?? '') ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
                                </div>
                                <?php if ($isEdit): ?>
                                    <div class="form-text text-muted">Username cannot be changed after creation.</div>
                                <?php endif; ?>
                            </div>

                            <!-- Email -->
                            <div class="col-12 col-md-6">
                                <label for="email" class="form-label fw-semibold">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                    <input type="email" id="email" name="email" class="form-control" placeholder="rahul@example.com" value="<?= e($staff['email'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Employee ID -->
                            <div class="col-12 col-md-6">
                                <label for="emp_id" class="form-label fw-semibold">
                                    Employee ID
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.7rem;">Login & Export Filter</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-person-badge text-primary"></i></span>
                                    <input type="text"
                                           id="emp_id"
                                           name="emp_id"
                                           class="form-control text-uppercase font-monospace fw-semibold"
                                           placeholder="e.g. EMP0001"
                                           maxlength="50"
                                           autocomplete="off"
                                           required
                                           data-staff-id="<?= e($staff['id'] ?? '') ?>"
                                           value="<?= e(!empty($staff['emp_id']) ? $staff['emp_id'] : ($suggestedEmpId ?? '')) ?>">
                                    <span class="input-group-text bg-light" id="empIdStatusIcon">
                                        <i class="bi bi-hash text-muted"></i>
                                    </span>
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            title="Fill next available Employee ID"
                                            onclick="var inp = document.getElementById('emp_id'); if (inp) { inp.value = <?= json_encode((string)($suggestedEmpId ?? '')) ?>; inp.dispatchEvent(new Event('input')); inp.focus(); }">
                                        <i class="bi bi-magic me-1"></i>Auto
                                    </button>
                                </div>
                                <div id="empIdFeedback" class="alert alert-warning py-1.5 px-2.5 small mt-1 mb-0 fw-semibold d-none"></div>
                                <div id="empIdSuccess" class="small mt-1 text-success fw-semibold d-none"></div>
                                <div class="form-text text-muted small">
                                    Unique code across staff. Users can sign in with Username, Email, or Employee ID, and filter exports by it.
                                </div>
                            </div>

                            <!-- Phone -->
                            <div class="col-12 col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="phone" class="form-label fw-semibold mb-0">
                                        <i class="bi bi-telephone text-primary me-1"></i>Phone Number
                                    </label>
                                    <span id="phoneCounter" class="badge bg-light text-muted border font-monospace">0 / 10 digits</span>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold text-secondary">+91</span>
                                    <input type="tel" 
                                           id="phone" 
                                           name="phone" 
                                           class="form-control font-monospace" 
                                           placeholder="10-digit mobile number" 
                                           value="<?= e($staff['phone'] ?? '') ?>"
                                           maxlength="10"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           data-staff-id="<?= e($staff['id'] ?? '') ?>">
                                    <span class="input-group-text bg-light" id="phoneStatusIcon">
                                        <i class="bi bi-hash text-muted"></i>
                                    </span>
                                </div>
                                <div id="phoneFeedback" class="small mt-1 text-danger fw-semibold d-none"></div>
                                <div id="phoneSuccess" class="small mt-1 text-success fw-semibold d-none"></div>
                                <div class="form-text text-muted small">
                                    Only 10-digit numeric mobile numbers (starting with 6-9). Letters and duplicate numbers are rejected.
                                </div>
                            </div>

                            <!-- System Role -->
                            <div class="col-12 col-md-6">
                                <label for="role_id" class="form-label fw-semibold">Assign System Role <span class="text-danger">*</span></label>
                                <input type="hidden" name="role_id" id="resolvedRoleIdInput" value="<?= e($staff['role_id'] ?? '') ?>">
                                <input type="hidden" name="role_assignment_mode" id="roleAssignmentModeInput" value="<?= !empty($isMultiConcernMode) ? 'MULTI_CONCERN' : 'SINGLE' ?>">
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-shield-check"></i></span>
                                    <select id="role_id" name="role_selection" class="form-select fw-semibold" required>
                                        <option value="">-- Select Role --</option>
                                        <option value="MULTI_CONCERN"
                                                data-primary-dept="ALL"
                                                data-departments='[]'
                                                data-concern-scope="MULTI"
                                                data-applicable-concerns='[]'
                                                data-name="Multi-Concerns"
                                                <?= !empty($isMultiConcernMode) ? 'selected' : '' ?>>
                                            Multi-Concerns (Choose Concerns &amp; Roles Below)
                                        </option>
                                        <?php foreach ($roles as $r): ?>
                                            <?php
                                             $rDept = $r['primary_department'] ?? 'ALL';
                                             $rDepts = $r['departments'] ?? [];
                                             $rDeptsJson = htmlspecialchars(json_encode($rDepts), ENT_QUOTES, 'UTF-8');
                                             $isSingleRoleSelected = empty($isMultiConcernMode) && (string)($staff['role_id'] ?? '') === (string)$r['id'];
                                             ?>
                                            <option value="<?= $r['id'] ?>" 
                                                    data-primary-dept="<?= e($rDept) ?>"
                                                    data-departments='<?= $rDeptsJson ?>'
                                                    data-concern-scope="<?= e($r['concern_scope'] ?? 'ALL') ?>"
                                                    data-applicable-concerns='<?= e($r['applicable_concerns'] ?? '[]') ?>'
                                                    data-name="<?= e($r['name']) ?>"
                                                    <?= $isSingleRoleSelected ? 'selected' : '' ?>>
                                                <?= e($r['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div id="singleRoleConcernNotice" class="d-none mt-2 px-3 py-2 rounded-3 border bg-primary-subtle bg-opacity-50 small d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                    <span class="text-dark">
                                        <i class="bi bi-building-check text-primary me-1"></i>Scoped Concern: <strong id="singleRoleConcernLabel">Auto</strong>
                                    </span>
                                    <button type="button" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none" onclick="switchToMultiConcernMode()">
                                        <i class="bi bi-diagram-3 me-1"></i>Switch to Multi-Concerns
                                    </button>
                                </div>
                                <!-- Real-time Department Validation Alert -->
                                <div id="role_mismatch_warning" class="alert alert-warning d-none py-2 px-3 mt-2 small d-flex align-items-center gap-2 mb-0 rounded-3 shadow-xs">
                                    <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0"></i>
                                    <div>
                                        <strong>Department Mismatch:</strong> 
                                        <span id="role_mismatch_msg">The selected role has no access permissions for this department.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="col-12 col-md-6">
                                <label for="password" class="form-label fw-semibold">
                                    Password <?= $isEdit ? '<span class="text-muted fw-normal">(Leave blank to keep unchanged)</span>' : '<span class="text-danger">*</span>' ?>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                                    <input type="password" id="password" name="password" class="form-control" placeholder="<?= $isEdit ? '••••••••' : 'Min 6 characters' ?>" <?= $isEdit ? '' : 'required' ?>>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <input type="hidden" name="department" id="selected_department" value="<?= e($dept ?: 'ALL') ?>">

                                <!-- Status Toggle (Only on Edit) -->
                            <?php if ($isEdit): ?>
                                <div class="col-12 pt-2">
                                    <div class="form-check form-switch card p-3 bg-light border-0">
                                        <input class="form-check-input ms-0 me-3" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= ($staff['is_active'] ?? 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="is_active">
                                            Active Account
                                            <span class="d-block text-muted fw-normal small">Inactive users cannot log into the system and are immediately logged out if deactivated.</span>
                                        </label>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- 2. BUSINESS CONCERN ASSIGNMENT & ACCESS RESTRICTIONS -->
                <!-- ========================================================================= -->
                <div class="card border-0 shadow-sm mb-4 <?= empty($isMultiConcernMode) ? 'd-none' : '' ?>" id="businessConcernAssignmentCard">
                    <div class="card-header bg-white py-3 border-0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h5 class="card-title mb-1 fw-bold d-flex align-items-center gap-2">
                                    <i class="bi bi-buildings-fill text-primary"></i>
                                    Business Concern Assignment &amp; Role Allocation
                                </h5>
                                <p class="text-muted small mb-0">Check all business concerns this staff member can access, then assign a role for each selected concern below.</p>
                            </div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill">
                                <i class="bi bi-shield-check me-1"></i>Multi-Entity Scoped
                            </span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <!-- Authorized Concerns Checkboxes -->
                        <label class="form-label fw-semibold d-block mb-2">
                            Authorized Concerns / Entities <span class="text-danger">*</span>
                            <small class="text-muted fw-normal d-block">Check all business firms this staff member is authorized to access.</small>
                        </label>
                        <input type="hidden" name="concern_assignment_submitted" value="1">
                        
                        <div class="row g-3 mb-4" id="concernCheckboxesList">
                            <?php foreach (($concerns ?? []) as $concern): ?>
                                <?php 
                                $cid = (int)$concern['id'];
                                $isAssigned = in_array($cid, $staffConcerns ?? [], true);
                                ?>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="card h-100 border rounded-3 p-3 concern-select-card <?= $isAssigned ? 'border-primary bg-primary-subtle' : 'bg-light bg-opacity-25' ?>" style="cursor: pointer;" onclick="toggleConcernCard(event, <?= $cid ?>)">
                                        <div class="form-check d-flex align-items-start gap-2">
                                            <input class="form-check-input concern-checkbox mt-1" type="checkbox" name="concerns[]" value="<?= $cid ?>" id="concern_<?= $cid ?>" <?= $isAssigned ? 'checked' : '' ?> data-concern-name="<?= e($concern['name']) ?>" data-concern-code="<?= e($concern['code']) ?>" onchange="syncDefaultConcernOptions()">
                                            <label class="form-check-label w-100" for="concern_<?= $cid ?>" style="cursor: pointer;">
                                                <div class="d-flex align-items-center justify-content-between mb-1">
                                                    <span class="badge bg-secondary-subtle text-primary border fw-bold"><?= e($concern['code']) ?></span>
                                                    <?php if (!empty($concern['legal_name'])): ?>
                                                        <small class="text-muted text-truncate" style="max-width: 140px;"><?= e($concern['legal_name']) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="fw-bold text-dark fs-6"><?= e($concern['name']) ?></div>
                                                <?php if (!empty($concern['gst_number'])): ?>
                                                    <small class="text-muted d-block font-monospace">GSTIN: <?= e($concern['gst_number']) ?></small>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Dynamic Role Assignment Below Selected Concerns -->
                        <div id="multiConcernRoleAssignSection" class="mb-3 p-3 rounded-3 border bg-light bg-opacity-75">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <div class="fw-bold text-dark small d-flex align-items-center gap-2">
                                    <i class="bi bi-person-badge-fill text-primary"></i>
                                    Choose Role Assignment for Checked Concerns <span class="text-danger">*</span>
                                </div>
                                <span class="text-muted small">Selecting a role automatically loads that concern's permissions below.</span>
                            </div>
                            <div class="row g-2" id="multiConcernRoleRows"></div>
                            <div id="multiConcernRoleEmptyHint" class="small text-warning fw-semibold d-none mt-1">
                                <i class="bi bi-exclamation-circle me-1"></i>Check at least one concern card above to assign its role.
                            </div>
                        </div>

                        <input type="hidden" name="default_concern_id" id="default_concern_id" value="<?= (int)($defaultConcernId ?? 0) ?>">

                        <div class="alert alert-info border-0 d-flex align-items-center gap-2 mb-0 py-2 w-100">
                            <i class="bi bi-info-circle fs-5 text-info flex-shrink-0"></i>
                            <div class="small">
                                Staff members will only be able to view documents, records, and switch between entities that are checked above. The first checked concern will be active upon login.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- 3. PERMISSIONS MATRIX & MODULE ACCESS (Dynamic Role Sync & Instant Edit) -->
                <!-- ========================================================================= -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 border-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div>
                            <h5 class="card-title mb-1 fw-bold d-flex align-items-center gap-2">
                                <i class="bi bi-shield-lock-fill text-primary"></i>
                                Staff Permissions &amp; Module Access
                            </h5>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1" id="permSyncBadge">
                                    Role Sync: <span id="syncRoleName">None</span>
                                </span>
                                <span class="badge bg-light text-dark border px-2.5 py-1" id="activePermCountBadge">
                                    <span id="activePermCount">0</span> / <?= $totalPossiblePerms ?> Active Permissions
                                </span>
                            </div>
                        </div>

                        <!-- Quick Controls -->
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <!-- Module Search Input -->
                            <div class="input-group input-group-sm" style="width: 200px;">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="permModuleFilter" class="form-control bg-light border-start-0 ps-0" placeholder="Filter modules..." autocomplete="off">
                            </div>

                            <!-- Global Select / Deselect -->
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAll">
                                <i class="bi bi-check-all me-1"></i>Select All
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnDeselectAll">
                                <i class="bi bi-x-lg me-1"></i>Clear All
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info" id="btnResetToRole" title="Restore permissions to the assigned role defaults">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset to Role Defaults
                            </button>
                        </div>
                    </div>

                    <!-- Concern-Based Access Tabs & Per-Concern Role Selection -->
                    <input type="hidden" name="concern_permissions_json" id="concernPermissionsJsonInput" value="">
                    <input type="hidden" name="concern_roles_json" id="concernRolesJsonInput" value="">
                    <div class="px-3 px-md-4 py-2.5 bg-light bg-opacity-75 border-top border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2" id="permConcernTabsBar">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="small fw-semibold text-muted"><i class="bi bi-buildings me-1 text-primary"></i>Concern Access:</span>
                            <ul class="nav nav-pills gap-1.5 flex-wrap" id="permConcernTabs"></ul>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="input-group input-group-sm" id="permConcernRoleWrap" style="width: auto; min-width: 225px;">
                                <span class="input-group-text bg-white fw-semibold text-primary"><i class="bi bi-person-badge me-1"></i>Concern Role</span>
                                <select id="permConcernRoleSelect" class="form-select form-select-sm fw-semibold" title="Choose a specific Role for this concern tab">
                                    <option value="">-- Use Primary Role --</option>
                                    <?php foreach ($roles as $r): ?>
                                        <option value="<?= (int)$r['id'] ?>" data-name="<?= e($r['name']) ?>"><?= e($r['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5 fw-semibold d-none" id="btnCopyPermsToAllConcerns" title="Copy current concern permissions &amp; role to all other selected concerns">
                                <i class="bi bi-files me-1"></i>Apply to All Concerns
                            </button>
                        </div>
                    </div>
                    <div class="alert alert-warning rounded-0 border-0 border-bottom mb-0 py-2 px-4 small d-none" id="permNoConcernAlert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Select at least one Authorized Concern above to configure concern-based staff permissions.
                    </div>

                    <div class="card-body p-0">
                        <div class="d-flex flex-column gap-3 p-3 p-md-4" id="permModulesWrapper">
                            <?php foreach ($hierarchicalModules as $modKey => $module): ?>
                                <?php
                                $submodules = $module['submodules'] ?? [];
                                $modIcon = $module['icon'] ?? 'bi-grid';
                                $modTitle = $module['title'] ?? ucfirst($modKey);
                                $modBadgeClass = $module['badge'] ?? 'bg-primary-subtle text-primary border-primary';
                                ?>
                                <div class="card border border-light-subtle rounded-3 shadow-xs perm-module-block" 
                                     data-module-key="<?= e($modKey) ?>"
                                     data-dept="<?= e($module['department'] ?? 'ALL') ?>">
                                    
                                    <!-- Module Header -->
                                    <div class="card-header bg-light bg-opacity-50 py-2.5 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi <?= $modIcon ?> text-primary fs-5"></i>
                                            <strong class="text-dark perm-module-title"><?= e($modTitle) ?></strong>
                                            <span class="badge <?= $modBadgeClass ?> border px-2 py-0.5 rounded-pill small">
                                                <?= count($submodules) ?> submodules
                                            </span>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill small perm-dept-lock-badge d-none">
                                                <i class="bi bi-lock-fill me-1"></i>Restricted
                                            </span>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small perm-dept-active-badge d-none">
                                                <i class="bi bi-check-circle-fill me-1"></i>Active Scope
                                            </span>
                                        </div>
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <label class="form-check-label small text-muted cursor-pointer" for="perm_mod_toggle_<?= e($modKey) ?>">
                                                Toggle Module
                                            </label>
                                            <input class="form-check-input perm-module-switch cursor-pointer" 
                                                   type="checkbox" 
                                                   id="perm_mod_toggle_<?= e($modKey) ?>" 
                                                   data-module="<?= e($modKey) ?>"
                                                   title="Select / Deselect all in <?= e($modTitle) ?>">
                                        </div>
                                    </div>

                                    <!-- Submodules Table -->
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 permissions-table">
                                            <thead class="table-light">
                                                <tr class="text-uppercase small text-muted" style="font-size: 11px;">
                                                    <th class="ps-3 py-2" style="width: 34%;">Submodule</th>
                                                    <th class="text-center py-2" style="width: 10%;">View</th>
                                                    <th class="text-center py-2" style="width: 10%;">Create</th>
                                                    <th class="text-center py-2" style="width: 10%;">Verify</th>
                                                    <th class="text-center py-2" style="width: 10%;">Edit</th>
                                                    <th class="text-center py-2" style="width: 10%;">Delete</th>
                                                    <th class="text-center pe-3 py-2" style="width: 16%;">Row All</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($submodules as $subKey => $sub): ?>
                                                    <?php
                                                    $subPerms   = $sub['permissions'] ?? [];
                                                    $subName    = $sub['name'] ?? $sub['title'] ?? ucfirst($subKey);
                                                    $subIcon    = $sub['icon'] ?? 'bi-circle';
                                                    $subDesc    = $sub['desc'] ?? $sub['description'] ?? '';
                                                    $subDept    = $sub['department'] ?? $module['department'] ?? 'ALL';

                                                    $crudColumns = Role::getCrudPermissionsByAction($subPerms);
                                                    ?>
                                                    <tr class="perm-submodule-row" data-submodule-key="<?= e($subKey) ?>" data-dept="<?= e($subDept) ?>">
                                                        <td class="ps-3 py-2">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="bi <?= $subIcon ?> text-primary"></i>
                                                                <div>
                                                                    <div class="fw-semibold text-dark submodule-title"><?= e($subName) ?></div>
                                                                    <?php if (!empty($subDesc)): ?>
                                                                        <div class="text-muted small" style="font-size: 11px;"><?= e($subDesc) ?></div>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </td>

                                                        <?php foreach (['view', 'create', 'verify', 'edit', 'delete'] as $crudAction): ?>
                                                            <td class="text-center">
                                                                <?php $columnPermissions = $crudColumns[$crudAction]; ?>
                                                                <?php if (!empty($columnPermissions)): ?>
                                                                    <div class="d-flex flex-column align-items-center gap-1">
                                                                        <?php foreach ($columnPermissions as $permissionAction => $permission): ?>
                                                                            <label class="form-check-label d-inline-flex align-items-center justify-content-center gap-1 small" title="<?= e($permission['description'] ?? ucfirst($permissionAction)) ?>">
                                                                                <input class="form-check-input perm-checkbox perm-<?= e($crudAction) ?>"
                                                                                       type="checkbox"
                                                                                       name="permissions[]"
                                                                                       value="<?= $permission['id'] ?>"
                                                                                       data-action="<?= e($permissionAction) ?>"
                                                                                       data-module="<?= e($modKey) ?>"
                                                                                       data-submodule="<?= e($subKey) ?>"
                                                                                       <?= in_array((int)$permission['id'], $staffPermissions) ? 'checked' : '' ?>>
                                                                                <?php if ($permissionAction !== $crudAction): ?>
                                                                                    <span class="text-capitalize"><?= e(str_replace('_', ' ', $permissionAction)) ?></span>
                                                                                <?php endif; ?>
                                                                            </label>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <span class="text-muted opacity-25">&mdash;</span>
                                                                <?php endif; ?>
                                                            </td>
                                                        <?php endforeach; ?>

                                                        <!-- Row All -->
                                                        <td class="text-center pe-3">
                                                            <input class="form-check-input row-all-toggle cursor-pointer" 
                                                                   type="checkbox" 
                                                                   data-submodule="<?= e($subKey) ?>"
                                                                   title="Toggle all for this submodule">
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 2b. Left Sidebar Menu Order (Managed via Right-Side Floating Order Box) -->
                <?php
                $sidebarItemMap = [];
                foreach (($sidebarItems ?? SidebarMenu::allModuleItems()) as $sItem) {
                    $sidebarItemMap[$sItem['key']] = $sItem;
                }
                $orderedSidebarKeys = $savedSidebarOrder ?? array_keys($sidebarItemMap);
                ?>
                <input type="hidden" name="sidebar_order" id="sidebarOrderInput" value="<?= e(json_encode($orderedSidebarKeys)) ?>">

                <!-- 3. Form Actions -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <a href="<?= url('admin/staff') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4 shadow-sm fw-semibold">
                            <i class="bi <?= $isEdit ? 'bi-check-circle' : 'bi-person-plus-fill' ?> me-1"></i>
                            <?= $isEdit ? 'Update Staff Member & Permissions' : 'Create Staff Member & Save Permissions' ?>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </form>
</div>

<!-- Right-Side Floating Icon & Smooth Animated Compact Sidebar Order Box -->
<button type="button"
        id="floatingSidebarOrderLauncher"
        class="floating-sidebar-order-btn shadow-lg border-0"
        title="Customize Left Sidebar Menu Order"
        aria-expanded="false"
        aria-controls="floatingSidebarOrderPanel">
    <span class="floating-sidebar-order-icon">
        <i class="bi bi-list-ol"></i>
    </span>
    <span class="floating-sidebar-order-label">Menu Order</span>
    <span class="badge rounded-pill bg-white text-primary fw-bold shadow-sm" id="floatingSidebarOrderCount">0</span>
</button>

<div id="floatingSidebarOrderPanel" class="floating-sidebar-order-panel card border-0 shadow-lg" aria-hidden="true">
    <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 30px; height: 30px; flex-shrink: 0;">
                <i class="bi bi-list-ol"></i>
            </span>
            <div class="min-w-0">
                <div class="fw-bold text-dark small lh-sm">Sidebar Menu Order</div>
                <div class="text-muted" style="font-size: 11px;">Drag or use arrows to reorder</div>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-light rounded-circle p-1 lh-1" id="btnCloseSidebarOrderBox" title="Close">
            <i class="bi bi-x-lg" style="font-size: 12px;"></i>
        </button>
    </div>

    <div class="px-3 py-2 bg-light bg-opacity-75 border-bottom d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <div class="form-check form-switch mb-0">
            <input class="form-check-input cursor-pointer" type="checkbox" id="toggleAllocatedOnly" checked>
            <label class="form-check-label fw-semibold cursor-pointer" style="font-size: 12px;" for="toggleAllocatedOnly">Allocated Only</label>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2" style="font-size: 11px;" id="btnResetSidebarOrder">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
        </button>
    </div>

    <ul class="nav nav-pills gap-1.5 px-3 py-2 border-bottom bg-white flex-wrap" id="sidebarConcernTabs"></ul>

    <div class="card-body p-2.5">
        <div id="sidebarNoConcernHint" class="text-center text-muted small py-3 d-none">
            Select at least one authorized concern to customize menu order.
        </div>
        <div id="sidebarOrderList" class="list-group list-group-flush floating-sidebar-order-list">
            <?php foreach ($orderedSidebarKeys as $pos => $sKey):
                if (!isset($sidebarItemMap[$sKey])) continue;
                $sItem = $sidebarItemMap[$sKey];
            ?>
                <div class="list-group-item d-flex align-items-center justify-content-between gap-2 py-1.5 px-2 sidebar-order-item rounded-2 mb-1 border"
                     draggable="true"
                     data-key="<?= e($sItem['key']) ?>"
                     data-perms="<?= e(json_encode($sItem['permissions'])) ?>">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="text-muted cursor-grab" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                        <span class="badge bg-light text-dark border sidebar-order-pos" style="min-width: 24px; font-size: 11px;"><?= $pos + 1 ?></span>
                        <span class="fw-semibold text-dark text-truncate" style="font-size: 12.5px;"><?= e($sItem['label']) ?></span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle sidebar-alloc-badge flex-shrink-0" style="font-size: 10px;">Allocated</span>
                    </div>
                    <div class="btn-group btn-group-sm flex-shrink-0">
                        <button type="button" class="btn btn-outline-secondary btn-move-top py-0 px-1.5" title="Move to top"><i class="bi bi-chevron-bar-up" style="font-size: 11px;"></i></button>
                        <button type="button" class="btn btn-outline-secondary btn-move-up py-0 px-1.5" title="Move up"><i class="bi bi-arrow-up" style="font-size: 11px;"></i></button>
                        <button type="button" class="btn btn-outline-secondary btn-move-down py-0 px-1.5" title="Move down"><i class="bi bi-arrow-down" style="font-size: 11px;"></i></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div id="sidebarOrderEmptyHint" class="text-center text-muted small py-3 d-none">
            No items have View permission allocated yet. Uncheck "Allocated Only" to view all.
        </div>
    </div>

    <div class="card-footer bg-light py-2 px-3 border-top d-flex align-items-center justify-content-between gap-2">
        <span class="text-muted" style="font-size: 11px;"><i class="bi bi-check2-circle text-success me-1"></i>Applies when saving staff</span>
        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" id="btnDoneSidebarOrderBox">Done</button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // =========================================================================
    // Role Permissions Map & User Permissions Data
    // =========================================================================
    const rolePermissionsMap = <?= json_encode($rolePermissionsMap, JSON_UNESCAPED_UNICODE) ?>;
    const initialStaffPerms = <?= json_encode($staffPermissions, JSON_UNESCAPED_UNICODE) ?>;
    const savedStaffPermsByConcern = <?= json_encode($staffPermissionsByConcern ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const savedStaffRolesByConcern = <?= json_encode($staffRolesByConcern ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const isEditMode = <?= $isEdit ? 'true' : 'false' ?>;

    const permModuleBlocks = document.querySelectorAll('.perm-module-block');
    const allPermCheckboxes = document.querySelectorAll('.perm-checkbox');
    const activePermCountEl = document.getElementById('activePermCount');
    const syncRoleName = document.getElementById('syncRoleName');
    const permSyncBadge = document.getElementById('permSyncBadge');
    const permModuleFilter = document.getElementById('permModuleFilter');
    const btnResetToRole = document.getElementById('btnResetToRole');
    const permConcernTabsBar = document.getElementById('permConcernTabsBar');
    const permConcernTabs = document.getElementById('permConcernTabs');
    const permNoConcernAlert = document.getElementById('permNoConcernAlert');
    const concernPermissionsJsonInput = document.getElementById('concernPermissionsJsonInput');
    const concernRolesJsonInput = document.getElementById('concernRolesJsonInput');
    const permConcernRoleSelect = document.getElementById('permConcernRoleSelect');
    const btnCopyPermsToAllConcerns = document.getElementById('btnCopyPermsToAllConcerns');

    const concernPermsMap = {};
    const concernRolesMap = {};
    let activePermConcernId = null;

    if (savedStaffRolesByConcern && typeof savedStaffRolesByConcern === 'object') {
        Object.keys(savedStaffRolesByConcern).forEach(cidKey => {
            const rVal = parseInt(savedStaffRolesByConcern[cidKey] || 0, 10);
            if (rVal > 0) concernRolesMap[String(cidKey)] = String(rVal);
        });
    }

    if (savedStaffPermsByConcern && typeof savedStaffPermsByConcern === 'object' && savedStaffPermsByConcern.by_concern) {
        const overridden = Array.isArray(savedStaffPermsByConcern.overridden_concerns)
            ? savedStaffPermsByConcern.overridden_concerns.map(String)
            : Object.keys(savedStaffPermsByConcern.by_concern);
        overridden.forEach(cidKey => {
            const list = savedStaffPermsByConcern.by_concern[cidKey];
            concernPermsMap[String(cidKey)] = Array.isArray(list) ? list.map(Number).filter(n => n > 0) : [];
        });
    }

    const toggleBtn = document.getElementById('togglePassword');
    const pwdInput = document.getElementById('password');
    const icon = document.getElementById('togglePasswordIcon');

    if (toggleBtn && pwdInput) {
        toggleBtn.addEventListener('click', function () {
            const isPassword = pwdInput.getAttribute('type') === 'password';
            pwdInput.setAttribute('type', isPassword ? 'text' : 'password');
            icon.classList.toggle('bi-eye', !isPassword);
            icon.classList.toggle('bi-eye-slash', isPassword);
        });
    }

    // =========================================================================
    // Employee ID Inline Duplicate Validation
    // =========================================================================
    const empIdInput = document.getElementById('emp_id');
    const empIdFeedback = document.getElementById('empIdFeedback');
    const empIdSuccess = document.getElementById('empIdSuccess');
    const empIdStatusIcon = document.getElementById('empIdStatusIcon');
    const currentEmpStaffId = empIdInput ? (empIdInput.getAttribute('data-staff-id') || '') : '';
    let empIdCheckTimeout = null;
    let isEmpIdDuplicate = false;
    let empIdDuplicateMsg = '';

    function setEmpIdFeedback(status, message) {
        if (!empIdFeedback || !empIdSuccess || !empIdStatusIcon || !empIdInput) return;

        empIdFeedback.classList.add('d-none');
        empIdSuccess.classList.add('d-none');
        empIdInput.classList.remove('is-invalid', 'is-valid');

        if (status === 'error') {
            empIdFeedback.innerHTML = `<div class="d-flex align-items-center gap-1"><i class="bi bi-exclamation-triangle-fill text-warning flex-shrink-0"></i><span>${message.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</span></div>`;
            empIdFeedback.classList.remove('d-none');
            empIdInput.classList.add('is-invalid');
            empIdStatusIcon.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-warning"></i>';
        } else if (status === 'success') {
            empIdSuccess.textContent = message;
            empIdSuccess.classList.remove('d-none');
            empIdInput.classList.add('is-valid');
            empIdStatusIcon.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
        } else if (status === 'checking') {
            empIdStatusIcon.innerHTML = '<span class="spinner-border spinner-border-sm text-primary" role="status"></span>';
        } else {
            empIdStatusIcon.innerHTML = '<i class="bi bi-hash text-muted"></i>';
        }
    }

    function validateEmpId() {
        if (!empIdInput) return;
        const rawVal = empIdInput.value;
        const cleanedVal = rawVal.trim().toUpperCase();
        if (rawVal.toUpperCase() !== rawVal) {
            const pos = empIdInput.selectionStart;
            empIdInput.value = rawVal.toUpperCase();
            if (typeof pos === 'number') {
                empIdInput.setSelectionRange(pos, pos);
            }
        }

        if (cleanedVal === '') {
            isEmpIdDuplicate = false;
            empIdDuplicateMsg = '';
            setEmpIdFeedback('neutral', '');
            return;
        }

        setEmpIdFeedback('checking', '');
        clearTimeout(empIdCheckTimeout);
        empIdCheckTimeout = setTimeout(() => {
            fetch(`<?= url('admin/staff/check-emp-id') ?>?emp_id=${encodeURIComponent(cleanedVal)}&except_id=${encodeURIComponent(currentEmpStaffId)}`)
                .then(res => res.json())
                .then(data => {
                    if (!data.available) {
                        isEmpIdDuplicate = true;
                        empIdDuplicateMsg = data.message || `Employee ID '${cleanedVal}' is already used by another staff member.`;
                        setEmpIdFeedback('error', empIdDuplicateMsg);
                    } else {
                        isEmpIdDuplicate = false;
                        empIdDuplicateMsg = '';
                        setEmpIdFeedback('success', '✓ Employee ID is available.');
                    }
                })
                .catch(() => {
                    isEmpIdDuplicate = false;
                    empIdDuplicateMsg = '';
                    setEmpIdFeedback('neutral', '');
                });
        }, 250);
    }

    if (empIdInput) {
        empIdInput.addEventListener('input', validateEmpId);
        empIdInput.addEventListener('change', validateEmpId);
        empIdInput.addEventListener('paste', () => setTimeout(validateEmpId, 10));
        if (empIdInput.value.trim() !== '') {
            validateEmpId();
        }
    }

    // =========================================================================
    // Phone Number Strict Validation & Uniqueness Check
    // =========================================================================
    const phoneInput = document.getElementById('phone');
    const phoneCounter = document.getElementById('phoneCounter');
    const phoneFeedback = document.getElementById('phoneFeedback');
    const phoneSuccess = document.getElementById('phoneSuccess');
    const phoneStatusIcon = document.getElementById('phoneStatusIcon');
    const currentStaffId = phoneInput ? (phoneInput.getAttribute('data-staff-id') || '') : '';
    let phoneCheckTimeout = null;
    let isPhoneDuplicate = false;

    function setPhoneFeedback(status, message) {
        if (!phoneFeedback || !phoneSuccess || !phoneStatusIcon || !phoneInput) return;

        phoneFeedback.classList.add('d-none');
        phoneSuccess.classList.add('d-none');
        phoneInput.classList.remove('is-invalid', 'is-valid');

        if (status === 'error') {
            phoneFeedback.textContent = message;
            phoneFeedback.classList.remove('d-none');
            phoneInput.classList.add('is-invalid');
            phoneStatusIcon.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i>';
        } else if (status === 'success') {
            phoneSuccess.textContent = message;
            phoneSuccess.classList.remove('d-none');
            phoneInput.classList.add('is-valid');
            phoneStatusIcon.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
        } else if (status === 'checking') {
            phoneStatusIcon.innerHTML = '<span class="spinner-border spinner-border-sm text-primary" role="status"></span>';
        } else {
            phoneStatusIcon.innerHTML = '<i class="bi bi-hash text-muted"></i>';
        }
    }

    function validatePhone() {
        if (!phoneInput) return true;

        const rawVal = phoneInput.value;
        const cleanedVal = rawVal.replace(/\D/g, '').slice(0, 10);
        if (rawVal !== cleanedVal) {
            phoneInput.value = cleanedVal;
        }

        const len = cleanedVal.length;
        if (phoneCounter) {
            phoneCounter.textContent = `${len} / 10 digits`;
            if (len === 10) {
                phoneCounter.className = 'badge bg-success-subtle text-success border border-success font-monospace';
            } else if (len > 0) {
                phoneCounter.className = 'badge bg-warning-subtle text-dark border border-warning font-monospace';
            } else {
                phoneCounter.className = 'badge bg-light text-muted border font-monospace';
            }
        }

        if (len === 0) {
            isPhoneDuplicate = false;
            setPhoneFeedback('neutral', '');
            return true;
        }

        if (len < 10) {
            isPhoneDuplicate = false;
            setPhoneFeedback('error', `Phone number must be exactly 10 digits (currently ${len} digits).`);
            return false;
        }

        const firstDigit = cleanedVal.charAt(0);
        if (!['6', '7', '8', '9'].includes(firstDigit)) {
            isPhoneDuplicate = false;
            setPhoneFeedback('error', 'Mobile number must start with 6, 7, 8, or 9.');
            return false;
        }

        setPhoneFeedback('checking', '');
        clearTimeout(phoneCheckTimeout);
        phoneCheckTimeout = setTimeout(() => {
            fetch(`<?= url('admin/staff/check-phone') ?>?phone=${encodeURIComponent(cleanedVal)}&except_id=${encodeURIComponent(currentStaffId)}`)
                .then(res => res.json())
                .then(data => {
                    if (!data.valid) {
                        isPhoneDuplicate = false;
                        setPhoneFeedback('error', data.message);
                    } else if (!data.available) {
                        isPhoneDuplicate = true;
                        setPhoneFeedback('error', `⚠️ Duplicate: ${data.message}`);
                    } else {
                        isPhoneDuplicate = false;
                        setPhoneFeedback('success', '✓ Phone number is valid & available.');
                    }
                })
                .catch(() => {
                    isPhoneDuplicate = false;
                    setPhoneFeedback('success', '✓ 10-digit number format valid.');
                });
        }, 300);

        return true;
    }

    if (phoneInput) {
        phoneInput.addEventListener('keypress', function (e) {
            if (['Backspace', 'Delete', 'Tab', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(e.key)) return;
            if (e.key < '0' || e.key > '9') {
                e.preventDefault();
                return false;
            }
            if (this.value.length >= 10 && this.selectionStart === this.selectionEnd) {
                e.preventDefault();
                return false;
            }
        });
        phoneInput.addEventListener('input', validatePhone);
        phoneInput.addEventListener('paste', () => setTimeout(validatePhone, 10));
        if (phoneInput.value) validatePhone();
    }

    // =========================================================================
    // Operational Concern & Role Auto-Choose Logic
    // =========================================================================
    const roleSelect = document.getElementById('role_id');
    const warningBox = document.getElementById('role_mismatch_warning');
    const warningMsg = document.getElementById('role_mismatch_msg');
    const staffForm  = document.getElementById('staffForm');

    function syncRoleAndDepartment(autoSelect = true) {
        // Multi-module enablement: Ensure all modules and submodule rows are visible, active, and selectable
        permModuleBlocks.forEach(block => {
            block.classList.remove('d-none');
            block.classList.remove('perm-block-disabled');
            const modSwitch = block.querySelector('.perm-module-switch');
            if (modSwitch) modSwitch.disabled = false;
            const lockBadge = block.querySelector('.perm-dept-lock-badge');
            if (lockBadge) lockBadge.classList.add('d-none');
            const activeBadge = block.querySelector('.perm-dept-active-badge');
            if (activeBadge) activeBadge.classList.add('d-none');

            const subRows = block.querySelectorAll('.perm-submodule-row');
            subRows.forEach(row => {
                row.classList.remove('d-none');
                row.classList.remove('perm-row-disabled');
                row.querySelectorAll('.perm-checkbox, .row-all-toggle').forEach(cb => {
                    cb.disabled = false;
                });
            });
        });

        if (warningBox) warningBox.classList.add('d-none');
        updateActiveCounterAndSwitches();
    }

    function syncPermissionsScopeWithDepartment(selectedDept) {
        syncRoleAndDepartment();
    }

    function updateActiveCounterAndSwitches() {
        let activeCount = 0;
        allPermCheckboxes.forEach(cb => {
            if (cb.checked && !cb.disabled) activeCount++;
        });
        if (activePermCountEl) activePermCountEl.textContent = activeCount;

        // Sync each row-all toggle
        document.querySelectorAll('.row-all-toggle').forEach(rowToggle => {
            const row = rowToggle.closest('.perm-submodule-row');
            if (row) {
                const cbs = row.querySelectorAll('.perm-checkbox:not(:disabled)');
                const allChecked = cbs.length > 0 && Array.from(cbs).every(c => c.checked);
                rowToggle.checked = allChecked;
            }
        });

        // Sync each module switch
        document.querySelectorAll('.perm-module-switch').forEach(modSwitch => {
            const card = modSwitch.closest('.perm-module-block');
            if (card) {
                const cbs = card.querySelectorAll('.perm-checkbox:not(:disabled)');
                const allChecked = cbs.length > 0 && Array.from(cbs).every(c => c.checked);
                modSwitch.checked = allChecked;
            }
        });

        captureCurrentPermCheckboxesToMap();
        updatePermConcernTabBadges();
    }

    function getCheckedPermissionConcerns() {
        const list = [];
        document.querySelectorAll('.concern-checkbox:checked').forEach(cb => {
            const cid = String(cb.value);
            const code = cb.getAttribute('data-concern-code') || '';
            const name = cb.getAttribute('data-concern-name') || ('Concern #' + cid);
            list.push({ id: cid, code: code, name: name });
        });
        return list;
    }

    function getRoleNameById(rid) {
        if (!rid || !permConcernRoleSelect) return '';
        const opt = Array.from(permConcernRoleSelect.options).find(o => String(o.value) === String(rid));
        return opt ? (opt.getAttribute('data-name') || opt.textContent.trim()) : '';
    }

    const resolvedRoleIdInput = document.getElementById('resolvedRoleIdInput');
    const roleAssignmentModeInput = document.getElementById('roleAssignmentModeInput');
    const businessConcernCard = document.getElementById('businessConcernAssignmentCard');
    const singleRoleConcernNotice = document.getElementById('singleRoleConcernNotice');
    const singleRoleConcernLabel = document.getElementById('singleRoleConcernLabel');
    const multiConcernRoleRows = document.getElementById('multiConcernRoleRows');
    const multiConcernRoleEmptyHint = document.getElementById('multiConcernRoleEmptyHint');
    const rolesCatalog = <?= json_encode(array_map(static fn(array $r): array => [
        'id' => (string)$r['id'],
        'name' => (string)$r['name'],
    ], $roles), JSON_UNESCAPED_UNICODE) ?>;

    function isNumericRoleId(val) {
        return /^\d+$/.test(String(val || '').trim());
    }

    function ensureConcernRoleInitialized(cid) {
        const key = String(cid);
        if (!concernRolesMap[key]) {
            const topVal = roleSelect ? String(roleSelect.value || '') : '';
            concernRolesMap[key] = isNumericRoleId(topVal) ? topVal : '';
        }
        return concernRolesMap[key];
    }

    function getDefaultSeedPermsForNewConcern(cid) {
        const rid = ensureConcernRoleInitialized(cid);
        const topVal = roleSelect ? String(roleSelect.value || '') : '';
        const effectiveRid = isNumericRoleId(rid) ? rid : (isNumericRoleId(topVal) ? topVal : '');
        if (effectiveRid && rolePermissionsMap[effectiveRid]) {
            return (rolePermissionsMap[effectiveRid] || []).map(Number);
        }
        return Array.isArray(initialStaffPerms) ? initialStaffPerms.map(Number) : [];
    }

    function ensureConcernPermsInitialized(cid) {
        const key = String(cid);
        ensureConcernRoleInitialized(cid);
        if (!Array.isArray(concernPermsMap[key])) {
            if (isEditMode && Array.isArray(initialStaffPerms) && initialStaffPerms.length > 0) {
                concernPermsMap[key] = initialStaffPerms.map(Number);
            } else {
                concernPermsMap[key] = getDefaultSeedPermsForNewConcern(key).slice();
            }
        }
        return concernPermsMap[key];
    }

    function syncResolvedPrimaryRole() {
        const topVal = roleSelect ? String(roleSelect.value || '') : '';
        const isMulti = topVal === 'MULTI_CONCERN';
        if (roleAssignmentModeInput) {
            roleAssignmentModeInput.value = isMulti ? 'MULTI_CONCERN' : 'SINGLE';
        }
        if (!resolvedRoleIdInput) return;

        if (!isMulti) {
            resolvedRoleIdInput.value = isNumericRoleId(topVal) ? topVal : '';
            return;
        }

        const checked = getCheckedPermissionConcerns();
        const defCid = String(document.getElementById('default_concern_id')?.value || '');
        let primaryRid = defCid && isNumericRoleId(concernRolesMap[defCid]) ? String(concernRolesMap[defCid]) : '';
        if (!primaryRid) {
            for (const c of checked) {
                if (isNumericRoleId(concernRolesMap[c.id])) {
                    primaryRid = String(concernRolesMap[c.id]);
                    break;
                }
            }
        }
        resolvedRoleIdInput.value = primaryRid || 'MULTI_CONCERN';
    }

    function serializeConcernRolesMap() {
        if (!concernRolesJsonInput) return;
        const checked = getCheckedPermissionConcerns();
        const payload = {};
        checked.forEach(c => {
            const rid = parseInt(ensureConcernRoleInitialized(c.id) || '0', 10);
            if (rid > 0) payload[c.id] = rid;
        });
        concernRolesJsonInput.value = JSON.stringify(payload);
        syncResolvedPrimaryRole();
    }

    function serializeConcernPermsMap() {
        if (!concernPermissionsJsonInput) return;
        const checked = getCheckedPermissionConcerns();
        const payload = {};
        checked.forEach(c => {
            payload[c.id] = ensureConcernPermsInitialized(c.id);
        });
        concernPermissionsJsonInput.value = JSON.stringify(payload);
        serializeConcernRolesMap();
    }

    function captureCurrentPermCheckboxesToMap() {
        if (!activePermConcernId) {
            serializeConcernPermsMap();
            return;
        }
        const checkedIds = [];
        allPermCheckboxes.forEach(cb => {
            if (cb.checked && !cb.disabled) {
                const val = parseInt(cb.value, 10);
                if (val > 0) checkedIds.push(val);
            }
        });
        concernPermsMap[String(activePermConcernId)] = checkedIds;
        serializeConcernPermsMap();
    }

    function loadConcernPermsIntoCheckboxes(cid) {
        const key = String(cid);
        const cidRole = ensureConcernRoleInitialized(key);
        if (permConcernRoleSelect) {
            permConcernRoleSelect.value = cidRole || '';
        }
        const allowedSet = new Set(ensureConcernPermsInitialized(key).map(Number));
        allPermCheckboxes.forEach(cb => {
            cb.checked = allowedSet.has(Number(cb.value));
        });
        updateActiveCounterAndSwitches();
    }

    function updatePermConcernTabBadges() {
        if (!permConcernTabs) return;
        permConcernTabs.querySelectorAll('.perm-concern-tab-btn').forEach(btn => {
            const cid = btn.getAttribute('data-cid');
            const badge = btn.querySelector('.perm-concern-cnt-badge');
            const roleSpan = btn.querySelector('.perm-concern-role-chip');
            if (cid && badge) {
                const cnt = Array.isArray(concernPermsMap[cid]) ? concernPermsMap[cid].length : 0;
                badge.textContent = String(cnt);
            }
            if (cid && roleSpan) {
                const rName = getRoleNameById(ensureConcernRoleInitialized(cid));
                roleSpan.textContent = rName || 'Role';
                roleSpan.classList.toggle('d-none', !rName);
            }
        });
    }

    window.refreshPermissionConcernTabs = function() {
        if (!permConcernTabs) return;
        if (activePermConcernId) {
            captureCurrentPermCheckboxesToMap();
        }
        const checked = getCheckedPermissionConcerns();
        permConcernTabs.innerHTML = '';

        if (checked.length === 0) {
            activePermConcernId = null;
            if (permConcernTabsBar) permConcernTabsBar.classList.add('d-none');
            if (permNoConcernAlert) permNoConcernAlert.classList.remove('d-none');
            if (btnCopyPermsToAllConcerns) btnCopyPermsToAllConcerns.classList.add('d-none');
            serializeConcernPermsMap();
            return;
        }

        if (permConcernTabsBar) permConcernTabsBar.classList.remove('d-none');
        if (permNoConcernAlert) permNoConcernAlert.classList.add('d-none');
        if (btnCopyPermsToAllConcerns) {
            btnCopyPermsToAllConcerns.classList.toggle('d-none', checked.length <= 1);
        }

        const prevActive = activePermConcernId;
        if (!activePermConcernId || !checked.some(c => c.id === activePermConcernId)) {
            activePermConcernId = checked[0].id;
        }

        checked.forEach(c => {
            const permsArr = ensureConcernPermsInitialized(c.id);
            const cRoleName = getRoleNameById(ensureConcernRoleInitialized(c.id));
            const isActive = (c.id === activePermConcernId);
            const li = document.createElement('li');
            li.className = 'nav-item';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('data-cid', c.id);
            btn.className = 'nav-link btn-sm py-1.5 px-3 text-nowrap d-inline-flex align-items-center gap-1.5 perm-concern-tab-btn '
                + (isActive ? 'active fw-semibold shadow-xs' : 'bg-white border text-dark');

            const labelSpan = document.createElement('span');
            labelSpan.textContent = c.code ? `${c.code} - ${c.name}` : c.name;

            const roleChip = document.createElement('span');
            roleChip.className = 'badge rounded-pill perm-concern-role-chip '
                + (isActive ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary')
                + (cRoleName ? '' : ' d-none');
            roleChip.style.fontSize = '10px';
            roleChip.textContent = cRoleName;

            const cntBadge = document.createElement('span');
            cntBadge.className = 'badge rounded-pill perm-concern-cnt-badge '
                + (isActive ? 'bg-white text-primary' : 'bg-primary-subtle text-primary');
            cntBadge.style.fontSize = '10.5px';
            cntBadge.textContent = String(permsArr.length);

            btn.append(labelSpan, roleChip, cntBadge);
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                if (activePermConcernId === c.id) return;
                captureCurrentPermCheckboxesToMap();
                activePermConcernId = c.id;
                loadConcernPermsIntoCheckboxes(c.id);
                window.refreshPermissionConcernTabs();
                if (typeof window.refreshSidebarConcernTabs === 'function') {
                    window.refreshSidebarConcernTabs();
                }
            });

            li.appendChild(btn);
            permConcernTabs.appendChild(li);
        });

        if (permConcernRoleSelect) {
            permConcernRoleSelect.value = ensureConcernRoleInitialized(activePermConcernId) || '';
        }

        if (prevActive !== activePermConcernId) {
            loadConcernPermsIntoCheckboxes(activePermConcernId);
        } else {
            serializeConcernPermsMap();
        }
    };

    function assignRoleToConcern(cid, chosenRid) {
        const key = String(cid);
        const cleanRid = isNumericRoleId(chosenRid) ? String(chosenRid) : '';
        concernRolesMap[key] = cleanRid;
        const allowedPids = (cleanRid && rolePermissionsMap[cleanRid]) ? rolePermissionsMap[cleanRid].map(Number) : [];
        concernPermsMap[key] = allowedPids.slice();

        activePermConcernId = key;
        loadConcernPermsIntoCheckboxes(key);
        updatePermConcernTabBadges();
        serializeConcernPermsMap();
        renderMultiConcernRoleRows();

        const roleName = getRoleNameById(cleanRid) || 'Not Assigned';
        if (permSyncBadge) {
            if (cleanRid) {
                permSyncBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = `<i class="bi bi-shield-check me-1"></i>Concern Role: <strong>${roleName}</strong> (${allowedPids.length} active)`;
            } else {
                permSyncBadge.className = 'badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = 'Role Sync: <span id="syncRoleName">Choose a Role</span>';
            }
        }
        if (typeof window.refreshSidebarOrderUI === 'function') {
            window.refreshSidebarOrderUI();
        }
    }

    function renderMultiConcernRoleRows() {
        if (!multiConcernRoleRows) return;
        const checked = getCheckedPermissionConcerns();
        multiConcernRoleRows.innerHTML = '';

        if (checked.length === 0) {
            if (multiConcernRoleEmptyHint) multiConcernRoleEmptyHint.classList.remove('d-none');
            return;
        }
        if (multiConcernRoleEmptyHint) multiConcernRoleEmptyHint.classList.add('d-none');

        checked.forEach((c, idx) => {
            const currentRid = ensureConcernRoleInitialized(c.id) || '';
            const permCount = Array.isArray(concernPermsMap[c.id]) ? concernPermsMap[c.id].length : 0;

            const col = document.createElement('div');
            col.className = 'col-12 col-md-6 col-lg-4';

            const box = document.createElement('div');
            box.className = 'bg-white border rounded-3 p-2.5 shadow-xs h-100 ' + (!currentRid ? 'border-warning' : 'border-primary-subtle');

            const head = document.createElement('div');
            head.className = 'd-flex align-items-center justify-content-between gap-2 mb-2';

            const titleWrap = document.createElement('div');
            titleWrap.className = 'd-flex align-items-center gap-1.5 text-truncate';
            const codeBadge = document.createElement('span');
            codeBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle';
            codeBadge.textContent = c.code || ('#' + c.id);
            const nameSpan = document.createElement('span');
            nameSpan.className = 'fw-semibold text-dark small text-truncate';
            nameSpan.textContent = c.name;
            titleWrap.append(codeBadge, nameSpan);

            const countSpan = document.createElement('span');
            countSpan.className = 'badge rounded-pill ' + (currentRid ? 'bg-success-subtle text-success' : 'bg-light text-muted border');
            countSpan.style.fontSize = '10.5px';
            countSpan.textContent = currentRid ? `${permCount} perms` : (idx === 0 ? 'Default · Pick Role' : 'Pick Role');

            head.append(titleWrap, countSpan);

            const select = document.createElement('select');
            select.className = 'form-select form-select-sm fw-semibold multi-concern-role-select';
            select.setAttribute('data-cid', c.id);

            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = '-- Choose Role --';
            select.appendChild(emptyOpt);

            rolesCatalog.forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.id;
                opt.textContent = r.name;
                if (String(r.id) === String(currentRid)) {
                    opt.selected = true;
                }
                select.appendChild(opt);
            });

            select.addEventListener('change', function () {
                assignRoleToConcern(c.id, this.value);
                window.refreshPermissionConcernTabs();
            });

            box.append(head, select);
            col.appendChild(box);
            multiConcernRoleRows.appendChild(col);
        });
    }

    function updateRoleAndConcernModeUI() {
        const topVal = roleSelect ? String(roleSelect.value || '') : '';
        const isMulti = topVal === 'MULTI_CONCERN';
        const hasSingleRole = isNumericRoleId(topVal);

        if (businessConcernCard) {
            businessConcernCard.classList.toggle('d-none', !isMulti);
        }

        if (singleRoleConcernNotice) {
            if (hasSingleRole) {
                const checkedLabels = getCheckedPermissionConcerns().map(c => c.code ? `${c.code} - ${c.name}` : c.name);
                if (singleRoleConcernLabel) {
                    singleRoleConcernLabel.textContent = checkedLabels.length > 0 ? checkedLabels.join(', ') : 'Assigned by role';
                }
                singleRoleConcernNotice.classList.remove('d-none');
            } else {
                singleRoleConcernNotice.classList.add('d-none');
            }
        }

        if (isMulti) {
            renderMultiConcernRoleRows();
        }
        syncResolvedPrimaryRole();
    }

    window.switchToMultiConcernMode = function () {
        if (!roleSelect) return;
        roleSelect.value = 'MULTI_CONCERN';
        roleSelect.dispatchEvent(new Event('change'));
        if (businessConcernCard) {
            businessConcernCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    permConcernRoleSelect?.addEventListener('change', function () {
        if (!activePermConcernId) return;
        const fallbackRid = (roleSelect && isNumericRoleId(roleSelect.value)) ? String(roleSelect.value) : '';
        const chosenRid = String(this.value || fallbackRid || '');
        assignRoleToConcern(activePermConcernId, chosenRid);
    });

    btnCopyPermsToAllConcerns?.addEventListener('click', function () {
        captureCurrentPermCheckboxesToMap();
        const activePerms = (activePermConcernId && Array.isArray(concernPermsMap[activePermConcernId]))
            ? concernPermsMap[activePermConcernId].slice()
            : [];
        const activeRole = activePermConcernId ? ensureConcernRoleInitialized(activePermConcernId) : '';
        getCheckedPermissionConcerns().forEach(c => {
            concernPermsMap[c.id] = activePerms.slice();
            if (activeRole) concernRolesMap[c.id] = activeRole;
        });
        serializeConcernPermsMap();
        updatePermConcernTabBadges();
        renderMultiConcernRoleRows();
        if (typeof window.refreshSidebarOrderUI === 'function') {
            window.refreshSidebarOrderUI();
        }
        const origHtml = this.innerHTML;
        this.innerHTML = '<i class="bi bi-check2-circle text-success me-1"></i>Applied to All Concerns';
        setTimeout(() => { this.innerHTML = origHtml; }, 1400);
    });

    function applyRolePermissions(roleId, isManualOverride = false) {
        const roleOption = roleSelect ? roleSelect.options[roleSelect.selectedIndex] : null;
        const roleName = roleOption && roleOption.value ? roleOption.getAttribute('data-name') : 'None';
        
        if (syncRoleName) syncRoleName.textContent = roleName;

        if (!roleId || !rolePermissionsMap[roleId]) {
            if (!isEditMode || !isManualOverride) {
                allPermCheckboxes.forEach(cb => {
                    cb.checked = false;
                });
            }
            if (permSyncBadge) {
                permSyncBadge.className = 'badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = `Role Sync: <span id="syncRoleName">${roleName}</span> (No Role)`;
            }
            updateActiveCounterAndSwitches();
            return;
        }

        const allowedPids = (rolePermissionsMap[roleId] || []).map(Number);
        getCheckedPermissionConcerns().forEach(c => {
            concernRolesMap[c.id] = String(roleId);
            concernPermsMap[c.id] = allowedPids.slice();
        });
        if (permConcernRoleSelect) {
            permConcernRoleSelect.value = String(roleId);
        }
        allPermCheckboxes.forEach(cb => {
            cb.checked = allowedPids.includes(Number(cb.value));
        });

        if (permSyncBadge) {
            permSyncBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1';
            permSyncBadge.innerHTML = `<i class="bi bi-shield-check me-1"></i>Role Defaults: <strong>${roleName}</strong> (${allowedPids.length} active)`;
        }

        updateActiveCounterAndSwitches();
        if (typeof window.refreshPermissionConcernTabs === 'function') {
            window.refreshPermissionConcernTabs();
        }
    }

    function applyRoleConcerns(roleOption) {
        if (!roleOption || !roleOption.value) return;
        const scope = (roleOption.getAttribute('data-concern-scope') || 'ALL').toUpperCase();
        let applicableIds = [];
        try {
            const parsed = JSON.parse(roleOption.getAttribute('data-applicable-concerns') || '[]');
            if (Array.isArray(parsed)) {
                applicableIds = parsed.map(id => String(id));
            }
        } catch (e) {}

        const checkboxes = document.querySelectorAll('.concern-checkbox');
        if (scope === 'SPECIFIC' && applicableIds.length > 0) {
            checkboxes.forEach(cb => {
                cb.checked = applicableIds.includes(String(cb.value));
            });
        } else if (scope === 'ALL') {
            checkboxes.forEach(cb => {
                cb.checked = true;
            });
        }
        if (typeof window.syncDefaultConcernOptions === 'function') {
            window.syncDefaultConcernOptions();
        }
    }

    // When role changes -> toggle Multi-Concerns box vs Single Role scoped concerns & permissions
    roleSelect?.addEventListener('change', function () {
        syncRoleAndDepartment(true);
        const selectedRoleId = this.value;
        const roleOption = this.options[this.selectedIndex];

        if (selectedRoleId === 'MULTI_CONCERN') {
            updateRoleAndConcernModeUI();
            if (typeof window.refreshPermissionConcernTabs === 'function') {
                window.refreshPermissionConcernTabs();
            }
            if (activePermConcernId) {
                loadConcernPermsIntoCheckboxes(activePermConcernId);
            } else {
                updateActiveCounterAndSwitches();
            }
            if (permSyncBadge) {
                permSyncBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = '<i class="bi bi-diagram-3 me-1"></i>Multi-Concerns: <strong>Assign Role Per Concern</strong>';
            }
            return;
        }

        applyRoleConcerns(roleOption);
        applyRolePermissions(selectedRoleId, false);
        updateRoleAndConcernModeUI();
    });

    // Reset to role defaults button (resets active concern tab to its assigned concern/primary role)
    btnResetToRole?.addEventListener('click', function () {
        const fallbackRid = (roleSelect && isNumericRoleId(roleSelect.value)) ? roleSelect.value : '';
        const tabRoleId = (activePermConcernId && isNumericRoleId(concernRolesMap[String(activePermConcernId)]))
            ? concernRolesMap[String(activePermConcernId)]
            : fallbackRid;
        if (!tabRoleId) {
            return;
        }
        if (activePermConcernId && rolePermissionsMap[tabRoleId]) {
            const pids = rolePermissionsMap[tabRoleId].map(Number);
            concernPermsMap[String(activePermConcernId)] = pids.slice();
            loadConcernPermsIntoCheckboxes(activePermConcernId);
            updatePermConcernTabBadges();
            const rName = getRoleNameById(tabRoleId) || 'Role';
            if (permSyncBadge) {
                permSyncBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = `<i class="bi bi-shield-check me-1"></i>Role Defaults: <strong>${rName}</strong> (${pids.length} active)`;
            }
            if (typeof window.refreshSidebarOrderUI === 'function') {
                window.refreshSidebarOrderUI();
            }
            return;
        }
        const roleOption = roleSelect.options[roleSelect.selectedIndex];
        applyRoleConcerns(roleOption);
        applyRolePermissions(tabRoleId, false);
    });

    // When individual permission checkbox is clicked -> mark as customized
    allPermCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            updateActiveCounterAndSwitches();
            const roleOption = roleSelect ? roleSelect.options[roleSelect.selectedIndex] : null;
            const roleName = roleOption && roleOption.value ? roleOption.getAttribute('data-name') : 'Custom';
            if (permSyncBadge) {
                permSyncBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = `<i class="bi bi-pencil-square me-1"></i>Customized: <strong>${roleName}</strong> (Modified)`;
            }
        });
    });

    // Row-all toggles
    document.querySelectorAll('.row-all-toggle').forEach(toggle => {
        toggle.addEventListener('change', function () {
            const row = this.closest('.perm-submodule-row');
            if (row) {
                row.querySelectorAll('.perm-checkbox:not(:disabled)').forEach(cb => cb.checked = this.checked);
                updateActiveCounterAndSwitches();
                if (permSyncBadge) {
                    permSyncBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1';
                    permSyncBadge.innerHTML = `<i class="bi bi-pencil-square me-1"></i>Customized (Modified)`;
                }
            }
        });
    });

    // Module-wide switch toggles
    document.querySelectorAll('.perm-module-switch').forEach(modSwitch => {
        modSwitch.addEventListener('change', function () {
            const card = this.closest('.perm-module-block');
            if (card) {
                card.querySelectorAll('.perm-checkbox:not(:disabled)').forEach(cb => cb.checked = this.checked);
                updateActiveCounterAndSwitches();
                if (permSyncBadge) {
                    permSyncBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1';
                    permSyncBadge.innerHTML = `<i class="bi bi-pencil-square me-1"></i>Customized (Modified)`;
                }
            }
        });
    });

    // Global Select All / Clear All
    document.getElementById('btnSelectAll')?.addEventListener('click', function () {
        allPermCheckboxes.forEach(cb => {
            if (!cb.disabled) cb.checked = true;
        });
        updateActiveCounterAndSwitches();
        if (permSyncBadge) {
            permSyncBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1';
            permSyncBadge.innerHTML = `<i class="bi bi-pencil-square me-1"></i>Customized (All Selected)`;
        }
    });

    document.getElementById('btnDeselectAll')?.addEventListener('click', function () {
        allPermCheckboxes.forEach(cb => {
            if (!cb.disabled) cb.checked = false;
        });
        updateActiveCounterAndSwitches();
        if (permSyncBadge) {
            permSyncBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1';
            permSyncBadge.innerHTML = `<i class="bi bi-pencil-square me-1"></i>Customized (All Cleared)`;
        }
    });

    // Live Module Search Filter
    permModuleFilter?.addEventListener('input', function () {
        const query = this.value.toLowerCase().trim();
        permModuleBlocks.forEach(block => {
            const title = block.querySelector('.perm-module-title')?.textContent.toLowerCase() || '';
            const rows = block.querySelectorAll('.perm-submodule-row');
            let hasVisibleRow = false;

            rows.forEach(row => {
                const subTitle = row.querySelector('.fw-semibold')?.textContent.toLowerCase() || '';
                const match = query === '' || title.includes(query) || subTitle.includes(query);
                row.style.display = match ? '' : 'none';
                if (match) hasVisibleRow = true;
            });

            block.style.display = (query === '' || hasVisibleRow) ? '' : 'none';
        });
    });

    // Form submit guard
    staffForm?.addEventListener('submit', function (e) {
        const checkedRadio = document.querySelector('.dept-radio:checked');
        if (checkedRadio) {
            checkedRadio.disabled = false;
        }

        if (empIdInput && isEmpIdDuplicate) {
            e.preventDefault();
            setEmpIdFeedback('error', empIdDuplicateMsg || 'This Employee ID is already used by another staff member.');
            empIdInput.focus();
            empIdInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
        }

        if (phoneInput && phoneInput.value.trim() !== '') {
            const phoneVal = phoneInput.value.replace(/\D/g, '');
            if (phoneVal.length !== 10) {
                e.preventDefault();
                alert(`⚠️ Invalid Phone Number:\n\nPhone number must be exactly 10 digits. Currently it has ${phoneVal.length} digits.`);
                phoneInput.focus();
                return false;
            }
            if (!['6', '7', '8', '9'].includes(phoneVal.charAt(0))) {
                e.preventDefault();
                alert('⚠️ Invalid Phone Number:\n\nIndian mobile numbers must start with 6, 7, 8, or 9.');
                phoneInput.focus();
                return false;
            }
            if (isPhoneDuplicate) {
                e.preventDefault();
                alert('⚠️ Duplicate Phone Number:\n\nThis phone number is already registered to another staff member. Please use a unique phone number.');
                phoneInput.focus();
                return false;
            }
        }

        // Validate business concern assignment
        const checkedConcerns = document.querySelectorAll('.concern-checkbox:checked');
        if (checkedConcerns.length === 0) {
            e.preventDefault();
            if (businessConcernCard) businessConcernCard.classList.remove('d-none');
            alert('⚠️ Concern Assignment Required:\n\nPlease select at least one authorized Business Concern for this staff member.');
            return false;
        }

        if (roleSelect && roleSelect.value === 'MULTI_CONCERN') {
            const missingRoleRow = Array.from(checkedConcerns).find(cb => {
                const rVal = parseInt(concernRolesMap[String(cb.value)] || '0', 10);
                return rVal <= 0;
            });
            if (missingRoleRow) {
                e.preventDefault();
                updateRoleAndConcernModeUI();
                const sel = multiConcernRoleRows?.querySelector(`.multi-concern-role-select[data-cid="${missingRoleRow.value}"]`);
                if (sel) {
                    sel.classList.add('is-invalid');
                    sel.focus();
                    sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                alert('⚠️ Role Assignment Required:\n\nPlease choose a Role for each selected Business Concern.');
                return false;
            }
        }

        captureCurrentPermCheckboxesToMap();
        serializeConcernPermsMap();
        syncResolvedPrimaryRole();
    });

    // =========================================================================
    // Concern Multi-Select & Default Sync Helpers
    // =========================================================================
    window.toggleConcernCard = function(event, cid) {
        if (event.target.closest('label') || event.target.closest('input')) {
            return;
        }
        const chk = document.getElementById('concern_' + cid);
        if (chk) {
            chk.checked = !chk.checked;
            syncDefaultConcernOptions();
        }
    };

    window.syncDefaultConcernOptions = function() {
        const hiddenInput = document.getElementById('default_concern_id');
        if (!hiddenInput) return;

        const checkboxes = document.querySelectorAll('.concern-checkbox');
        const preferredVal = parseInt(hiddenInput.value) || <?= json_encode((int)($defaultConcernId ?? 0)) ?>;
        const checkedIds = [];

        checkboxes.forEach(cb => {
            const card = cb.closest('.concern-select-card');
            if (cb.checked) {
                checkedIds.push(parseInt(cb.value));
                if (card) {
                    card.classList.add('border-primary', 'bg-primary-subtle');
                    card.classList.remove('bg-light', 'bg-opacity-25');
                }
            } else {
                if (card) {
                    card.classList.remove('border-primary', 'bg-primary-subtle');
                    card.classList.add('bg-light', 'bg-opacity-25');
                }
            }
        });

        const activeCid = checkedIds.includes(preferredVal) ? preferredVal : (checkedIds[0] || '');
        hiddenInput.value = activeCid;

        if (typeof window.refreshPermissionConcernTabs === 'function') {
            window.refreshPermissionConcernTabs();
        }
        if (typeof window.refreshSidebarConcernTabs === 'function') {
            window.refreshSidebarConcernTabs();
        }
        if (typeof renderMultiConcernRoleRows === 'function') {
            renderMultiConcernRoleRows();
        }
        if (typeof syncResolvedPrimaryRole === 'function') {
            syncResolvedPrimaryRole();
        }
    };

    // Initialize concern hidden default value
    syncDefaultConcernOptions();

    // =========================================================================
    // Initial Load Setup
    // =========================================================================
    syncRoleAndDepartment(false);

    if (isEditMode) {
        // In edit mode: load active concern permissions if concern-scoped map exists
        if (typeof window.refreshPermissionConcernTabs === 'function') {
            window.refreshPermissionConcernTabs();
        }
        if (activePermConcernId && concernPermsMap[String(activePermConcernId)]) {
            loadConcernPermsIntoCheckboxes(activePermConcernId);
        } else {
            updateActiveCounterAndSwitches();
        }
        updateRoleAndConcernModeUI();
        const roleOption = roleSelect ? roleSelect.options[roleSelect.selectedIndex] : null;
        const roleName = roleOption && roleOption.value ? roleOption.getAttribute('data-name') : 'Assigned Role';
        const roleId = roleSelect ? roleSelect.value : '';
        if (roleId === 'MULTI_CONCERN') {
            if (permSyncBadge) {
                permSyncBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = '<i class="bi bi-diagram-3 me-1"></i>Multi-Concerns Mode Active';
            }
        } else {
            const rolePerms = (rolePermissionsMap[roleId] || []).map(Number).sort();
            const staffPerms = (initialStaffPerms || []).map(Number).sort();
            const isCustom = rolePerms.length !== staffPerms.length || !rolePerms.every((v, i) => v === staffPerms[i]);
            if (permSyncBadge) {
                if (isCustom) {
                    permSyncBadge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1';
                    permSyncBadge.innerHTML = `<i class="bi bi-pencil-square me-1"></i>Custom Permissions: <strong>${roleName}</strong> (Modified)`;
                } else {
                    permSyncBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1';
                    permSyncBadge.innerHTML = `<i class="bi bi-shield-check me-1"></i>Role Defaults: <strong>${roleName}</strong>`;
                }
            }
        }
    } else {
        // In create mode: Multi-Concerns is selected by default -> reveal Concerns & Role Allocation box
        if (roleSelect && roleSelect.value === 'MULTI_CONCERN') {
            updateRoleAndConcernModeUI();
            if (typeof window.refreshPermissionConcernTabs === 'function') {
                window.refreshPermissionConcernTabs();
            }
            updateActiveCounterAndSwitches();
            if (permSyncBadge) {
                permSyncBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1';
                permSyncBadge.innerHTML = '<i class="bi bi-diagram-3 me-1"></i>Multi-Concerns: <strong>Assign Role Per Concern</strong>';
            }
        } else if (roleSelect && roleSelect.value) {
            applyRoleConcerns(roleSelect.options[roleSelect.selectedIndex]);
            applyRolePermissions(roleSelect.value, false);
            updateRoleAndConcernModeUI();
        } else {
            updateRoleAndConcernModeUI();
            updateActiveCounterAndSwitches();
        }
    }
    // =========================================================================
    // Left Sidebar Menu Order Management (Per-Concern Tabs)
    // =========================================================================
    const sidebarOrderList = document.getElementById('sidebarOrderList');
    const sidebarOrderInput = document.getElementById('sidebarOrderInput');
    const sidebarConcernTabs = document.getElementById('sidebarConcernTabs');
    const sidebarNoConcernHint = document.getElementById('sidebarNoConcernHint');
    const toggleAllocatedOnly = document.getElementById('toggleAllocatedOnly');
    const btnResetSidebarOrder = document.getElementById('btnResetSidebarOrder');
    const sidebarOrderEmptyHint = document.getElementById('sidebarOrderEmptyHint');
    const floatingLauncher = document.getElementById('floatingSidebarOrderLauncher');
    const floatingPanel = document.getElementById('floatingSidebarOrderPanel');
    const floatingCountBadge = document.getElementById('floatingSidebarOrderCount');
    const btnCloseSidebarBox = document.getElementById('btnCloseSidebarOrderBox');
    const btnDoneSidebarBox = document.getElementById('btnDoneSidebarOrderBox');
    const defaultSidebarKeys = <?= json_encode(array_column($sidebarItems ?? SidebarMenu::allModuleItems(), 'key')) ?>;
    const savedSidebarOrderMap = <?= json_encode($savedSidebarOrderMap ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const sidebarOrderMap = {};
    let activeSidebarConcernId = null;

    if (savedSidebarOrderMap && typeof savedSidebarOrderMap === 'object') {
        Object.keys(savedSidebarOrderMap).forEach(k => {
            if (k !== '_default' && Array.isArray(savedSidebarOrderMap[k])) {
                sidebarOrderMap[String(k)] = savedSidebarOrderMap[k].slice();
            }
        });
    }

    function getCheckedConcernsList() {
        const list = [];
        document.querySelectorAll('.concern-checkbox:checked').forEach(cb => {
            const cid = String(cb.value);
            const code = cb.getAttribute('data-concern-code') || '';
            const name = cb.getAttribute('data-concern-name') || ('Concern #' + cid);
            list.push({ id: cid, label: code ? `${code} - ${name}` : name });
        });
        return list;
    }

    function ensureConcernOrder(cid) {
        if (!sidebarOrderMap[cid]) {
            const fallback = Array.isArray(savedSidebarOrderMap._default)
                ? savedSidebarOrderMap._default
                : defaultSidebarKeys;
            sidebarOrderMap[cid] = fallback.slice();
        }
        return sidebarOrderMap[cid];
    }

    function applyOrderToDOM(keys) {
        if (!sidebarOrderList) return;
        const itemsByKey = {};
        sidebarOrderList.querySelectorAll('.sidebar-order-item').forEach(el => {
            itemsByKey[el.getAttribute('data-key')] = el;
        });
        keys.forEach(k => {
            if (itemsByKey[k]) sidebarOrderList.appendChild(itemsByKey[k]);
        });
        defaultSidebarKeys.forEach(k => {
            if (!keys.includes(k) && itemsByKey[k]) sidebarOrderList.appendChild(itemsByKey[k]);
        });
    }

    function serializeSidebarOrderMap() {
        if (!sidebarOrderInput) return;
        const checked = getCheckedConcernsList();
        const payload = {};
        checked.forEach(c => {
            payload[c.id] = ensureConcernOrder(c.id);
        });
        sidebarOrderInput.value = JSON.stringify(payload);
    }

    function getAllocatedViewSubmodules(targetConcernId = null) {
        const allocated = new Set();
        const cidKey = targetConcernId ? String(targetConcernId) : (activeSidebarConcernId ? String(activeSidebarConcernId) : null);
        const concernPermSet = (cidKey && Array.isArray(concernPermsMap[cidKey]))
            ? new Set(concernPermsMap[cidKey].map(Number))
            : null;
        document.querySelectorAll('.perm-checkbox[data-action="view"], .perm-checkbox[data-submodule="outward"][data-action="create"]').forEach(cb => {
            const isChecked = concernPermSet ? concernPermSet.has(Number(cb.value)) : cb.checked;
            if (isChecked) {
                const sub = cb.getAttribute('data-submodule');
                if (sub) allocated.add(sub);
            }
        });
        return allocated;
    }

    function refreshSidebarOrderUI() {
        if (!sidebarOrderList || !sidebarOrderInput) return;
        const checked = getCheckedConcernsList();
        if (checked.length === 0) {
            sidebarOrderList.classList.add('d-none');
            if (sidebarNoConcernHint) sidebarNoConcernHint.classList.remove('d-none');
            if (sidebarOrderEmptyHint) sidebarOrderEmptyHint.classList.add('d-none');
            if (floatingCountBadge) floatingCountBadge.textContent = '0';
            sidebarOrderInput.value = JSON.stringify({});
            return;
        }
        sidebarOrderList.classList.remove('d-none');
        if (sidebarNoConcernHint) sidebarNoConcernHint.classList.add('d-none');

        const allocatedSet = getAllocatedViewSubmodules();
        const showAllocatedOnly = toggleAllocatedOnly ? toggleAllocatedOnly.checked : true;
        const keys = [];
        let visibleCount = 0;

        sidebarOrderList.querySelectorAll('.sidebar-order-item').forEach((item) => {
            const key = item.getAttribute('data-key');
            if (key) keys.push(key);
            let perms = [];
            try { perms = JSON.parse(item.getAttribute('data-perms') || '[]'); } catch (e) {}
            const isAllocated = perms.some(p => allocatedSet.has(p));

            const badge = item.querySelector('.sidebar-alloc-badge');
            if (badge) {
                badge.className = isAllocated
                    ? 'badge bg-success-subtle text-success border border-success-subtle sidebar-alloc-badge flex-shrink-0'
                    : 'badge bg-light text-muted border sidebar-alloc-badge flex-shrink-0';
                badge.style.fontSize = '10px';
                badge.textContent = isAllocated ? 'Allocated' : 'Not Allocated';
            }

            const posEl = item.querySelector('.sidebar-order-pos');
            if (showAllocatedOnly && !isAllocated) {
                item.classList.add('d-none');
            } else {
                item.classList.remove('d-none');
                visibleCount++;
                if (posEl) posEl.textContent = String(visibleCount);
            }
        });

        if (activeSidebarConcernId) {
            sidebarOrderMap[activeSidebarConcernId] = keys;
        }
        serializeSidebarOrderMap();

        if (sidebarOrderEmptyHint) {
            sidebarOrderEmptyHint.classList.toggle('d-none', visibleCount > 0);
        }
        if (floatingCountBadge) {
            floatingCountBadge.textContent = String(visibleCount);
        }
    }

    function setSidebarOrderPanelOpen(open) {
        if (!floatingPanel || !floatingLauncher) return;
        floatingPanel.classList.toggle('is-open', open);
        floatingPanel.setAttribute('aria-hidden', open ? 'false' : 'true');
        floatingLauncher.classList.toggle('is-hidden', open);
        floatingLauncher.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (floatingLauncher && floatingPanel) {
        floatingLauncher.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = floatingPanel.classList.contains('is-open');
            setSidebarOrderPanelOpen(!isOpen);
        });
        floatingPanel.addEventListener('click', function (e) {
            e.stopPropagation();
        });
        btnCloseSidebarBox?.addEventListener('click', () => setSidebarOrderPanelOpen(false));
        btnDoneSidebarBox?.addEventListener('click', () => setSidebarOrderPanelOpen(false));
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && floatingPanel.classList.contains('is-open')) {
                setSidebarOrderPanelOpen(false);
            }
        });
    }

    window.refreshSidebarConcernTabs = function() {
        if (!sidebarConcernTabs) return;
        const checked = getCheckedConcernsList();
        sidebarConcernTabs.innerHTML = '';

        if (checked.length === 0) {
            activeSidebarConcernId = null;
            sidebarConcernTabs.classList.add('d-none');
            refreshSidebarOrderUI();
            return;
        }
        sidebarConcernTabs.classList.remove('d-none');

        if (!activeSidebarConcernId || !checked.some(c => c.id === activeSidebarConcernId)) {
            activeSidebarConcernId = checked[0].id;
        }

        checked.forEach(c => {
            ensureConcernOrder(c.id);
            const li = document.createElement('li');
            li.className = 'nav-item';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'nav-link btn-sm py-1 px-2.5 text-nowrap ' + (c.id === activeSidebarConcernId ? 'active fw-semibold' : 'bg-white border text-dark');
            btn.innerHTML = `<i class="bi bi-buildings me-1"></i>${c.label}`;
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                activeSidebarConcernId = c.id;
                applyOrderToDOM(ensureConcernOrder(c.id));
                window.refreshSidebarConcernTabs();
            });
            li.appendChild(btn);
            sidebarConcernTabs.appendChild(li);
        });

        applyOrderToDOM(ensureConcernOrder(activeSidebarConcernId));
        refreshSidebarOrderUI();
    };

    if (sidebarOrderList) {
        let draggedItem = null;

        sidebarOrderList.addEventListener('dragstart', function (e) {
            const item = e.target.closest('.sidebar-order-item');
            if (!item) return;
            draggedItem = item;
            item.classList.add('opacity-50');
            e.dataTransfer.effectAllowed = 'move';
        });

        sidebarOrderList.addEventListener('dragend', function () {
            if (draggedItem) {
                draggedItem.classList.remove('opacity-50');
                draggedItem = null;
            }
            refreshSidebarOrderUI();
        });

        sidebarOrderList.addEventListener('dragover', function (e) {
            e.preventDefault();
            const target = e.target.closest('.sidebar-order-item');
            if (!draggedItem || !target || target === draggedItem) return;
            const rect = target.getBoundingClientRect();
            const after = (e.clientY - rect.top) > (rect.height / 2);
            if (after) {
                target.after(draggedItem);
            } else {
                target.before(draggedItem);
            }
        });

        sidebarOrderList.addEventListener('click', function (e) {
            const item = e.target.closest('.sidebar-order-item');
            if (!item) return;
            if (e.target.closest('.btn-move-top')) {
                sidebarOrderList.prepend(item);
                refreshSidebarOrderUI();
            } else if (e.target.closest('.btn-move-up')) {
                let prev = item.previousElementSibling;
                while (prev && prev.classList.contains('d-none')) prev = prev.previousElementSibling;
                if (prev) prev.before(item);
                refreshSidebarOrderUI();
            } else if (e.target.closest('.btn-move-down')) {
                let next = item.nextElementSibling;
                while (next && next.classList.contains('d-none')) next = next.nextElementSibling;
                if (next) next.after(item);
                refreshSidebarOrderUI();
            }
        });
    }

    if (toggleAllocatedOnly) {
        toggleAllocatedOnly.addEventListener('change', refreshSidebarOrderUI);
    }

    if (btnResetSidebarOrder && sidebarOrderList) {
        btnResetSidebarOrder.addEventListener('click', function () {
            const itemsByKey = {};
            sidebarOrderList.querySelectorAll('.sidebar-order-item').forEach(el => {
                itemsByKey[el.getAttribute('data-key')] = el;
            });
            defaultSidebarKeys.forEach(k => {
                if (itemsByKey[k]) sidebarOrderList.appendChild(itemsByKey[k]);
            });
            refreshSidebarOrderUI();
        });
    }

    document.addEventListener('change', function (e) {
        if (e.target.matches('.perm-checkbox, .row-all-toggle, .module-master-switch, #role_id')) {
            setTimeout(refreshSidebarOrderUI, 20);
        }
    });
    ['btnSelectAllPerms', 'btnClearAllPerms', 'btnResetRolePerms'].forEach(id => {
        document.getElementById(id)?.addEventListener('click', () => setTimeout(refreshSidebarOrderUI, 30));
    });

    window.refreshSidebarConcernTabs();
});
</script>

<style>
.dept-card {
    transition: all 0.25s ease-in-out;
    cursor: pointer;
}
.dept-card-disabled {
    opacity: 0.4 !important;
    filter: grayscale(0.85);
    cursor: not-allowed !important;
    pointer-events: none !important;
    background-color: #f8f9fa !important;
    border-color: #dee2e6 !important;
}
.perm-block-disabled {
    opacity: 0.45 !important;
    filter: grayscale(0.7);
    background-color: #f8f9fa !important;
    border-color: #e2e8f0 !important;
}
.perm-block-disabled .table {
    pointer-events: none !important;
}
.perm-row-disabled {
    opacity: 0.35 !important;
    filter: grayscale(0.8);
    background-color: #f8f9fa !important;
    pointer-events: none !important;
}
.permissions-table th, .permissions-table td {
    vertical-align: middle;
}
.cursor-pointer {
    cursor: pointer;
}
.cursor-grab {
    cursor: grab;
}
.floating-sidebar-order-btn {
    position: fixed;
    right: 18px;
    top: 50%;
    transform: translateY(-50%) translateX(0) scale(1);
    z-index: 1050;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: 999px;
    background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
    color: #ffffff;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.22s ease, box-shadow 0.22s ease;
}
.floating-sidebar-order-btn:hover {
    transform: translateY(-52%) scale(1.04);
    box-shadow: 0 12px 26px rgba(37, 99, 235, 0.34) !important;
}
.floating-sidebar-order-btn.is-hidden {
    opacity: 0;
    transform: translateY(-50%) translateX(18px) scale(0.85);
    pointer-events: none;
}
.floating-sidebar-order-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}
.floating-sidebar-order-panel {
    position: fixed;
    right: 18px;
    top: 50%;
    width: fit-content;
    min-width: 485px;
    max-width: min(760px, calc(100vw - 28px));
    max-height: 84vh;
    z-index: 1051;
    border-radius: 16px;
    overflow: hidden;
    opacity: 0;
    transform: translateY(-50%) translateX(28px) scale(0.94);
    transform-origin: right center;
    pointer-events: none;
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.24s ease, width 0.22s ease;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
}
.floating-sidebar-order-panel.is-open {
    opacity: 1;
    transform: translateY(-50%) translateX(0) scale(1);
    pointer-events: auto;
}
.floating-sidebar-order-list {
    max-height: 46vh;
    overflow-y: auto;
    overflow-x: hidden;
    padding-right: 2px;
}
.floating-sidebar-order-list .sidebar-order-item {
    transition: background-color 0.15s ease, transform 0.15s ease;
}
.floating-sidebar-order-list .sidebar-order-item:hover {
    background-color: #f8fafc;
}
@media (max-width: 576px) {
    .floating-sidebar-order-btn {
        right: 12px;
        top: auto;
        bottom: 20px;
        transform: translateX(0) scale(1);
        padding: 10px 12px;
    }
    .floating-sidebar-order-btn:hover {
        transform: scale(1.04);
    }
    .floating-sidebar-order-btn.is-hidden {
        transform: translateX(18px) scale(0.85);
    }
    .floating-sidebar-order-panel {
        right: 12px;
        top: auto;
        bottom: 16px;
        width: calc(100vw - 24px);
        min-width: 0;
        transform: translateY(18px) scale(0.95);
    }
    .floating-sidebar-order-panel.is-open {
        transform: translateY(0) scale(1);
    }
}
</style>
