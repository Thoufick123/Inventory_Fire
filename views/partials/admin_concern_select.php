<?php
/**
 * Global Admin Target Concern Selector Partial
 * Shown ONLY when Super Admin is in the Global Admin context (currentConcernId() === null).
 */
if (function_exists('isSuperAdmin') && isSuperAdmin() && (!empty($concernSelectAlwaysShowForSuperAdmin) || (function_exists('currentConcernId') && currentConcernId() === null))):
    $adminConcerns = function_exists('allActiveConcerns') ? allActiveConcerns() : [];
    if (!empty($concernSelectFilterModule) && !empty($adminConcerns) && class_exists('Database')) {
        $filterModKey = (string)$concernSelectFilterModule;
        $adminConcerns = array_values(array_filter($adminConcerns, function ($ac) use ($filterModKey) {
            $cid = (int)($ac['id'] ?? 0);
            if ($cid <= 0) return false;
            $mod = Database::fetchOne(
                "SELECT is_enabled FROM concern_modules WHERE concern_id = ? AND module_key = ?",
                [$cid, $filterModKey]
            );
            if (is_array($mod)) {
                return !empty($mod['is_enabled']);
            }
            $hasAny = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM concern_modules WHERE concern_id = ?", [$cid])['cnt'] ?? 0);
            return $hasAny === 0;
        }));
    }
    if (!empty($concernSelectFilterPermission) && !empty($adminConcerns) && class_exists('Database')) {
        $permModKey = (string)$concernSelectFilterPermission;
        $adminConcerns = array_values(array_filter($adminConcerns, function ($ac) use ($permModKey) {
            $cid = (int)($ac['id'] ?? 0);
            if ($cid <= 0) return false;
            $hasStaffAccess = Database::fetchOne(
                "SELECT 1 FROM users u
                 INNER JOIN user_concerns uc ON uc.user_id = u.id
                 INNER JOIN user_permissions up ON up.user_id = u.id
                 INNER JOIN permissions p ON p.id = up.permission_id
                 WHERE uc.concern_id = ? AND u.is_active = 1
                   AND p.module = ? AND p.action IN ('view', 'create')
                 LIMIT 1",
                [$cid, $permModKey]
            );
            return !empty($hasStaffAccess);
        }));
    }
    if (!empty($concernSelectFilterStock) && !empty($adminConcerns) && class_exists('Database')) {
        $adminConcerns = array_values(array_filter($adminConcerns, function ($ac) {
            $cid = (int)($ac['id'] ?? 0);
            if ($cid <= 0) return false;
            return (bool)Database::fetchOne(
                "SELECT 1
                 WHERE EXISTS (
                     SELECT 1
                     FROM qc_items qi
                     JOIN qc_batches qb ON qb.id = qi.qc_batch_id
                     JOIN production_programs pp ON pp.id = qb.program_id
                     JOIN products p ON p.id = pp.product_id
                     JOIN product_variants pv ON pv.id = qi.variant_id
                     WHERE qi.passed_qty > 0 AND pv.is_active = 1 AND p.is_active = 1
                       AND pv.product_id = pp.product_id
                       AND COALESCE(p.concern_id, 1) = ?
                       AND COALESCE(qb.concern_id, pp.concern_id, 1) = ?
                 )
                 OR EXISTS (
                     SELECT 1
                     FROM stock_balances sb
                     JOIN product_variants pv ON pv.id = sb.variant_id
                     JOIN products p ON p.id = pv.product_id
                     LEFT JOIN warehouses w ON sb.location_type = 'WAREHOUSE' AND w.id = sb.location_id
                     LEFT JOIN production_units pu ON sb.location_type = 'PRODUCTION_UNIT' AND pu.id = sb.location_id
                     WHERE sb.stock_state = 'AVAILABLE' AND sb.quantity > 0
                       AND pv.is_active = 1 AND p.is_active = 1
                       AND COALESCE(p.concern_id, 1) = ?
                       AND (
                           (sb.location_type = 'WAREHOUSE' AND COALESCE(w.concern_id, 1) = ?)
                           OR (sb.location_type = 'PRODUCTION_UNIT' AND COALESCE(pu.concern_id, 1) = ?)
                           OR (sb.location_type NOT IN ('WAREHOUSE', 'PRODUCTION_UNIT') AND ? = 1)
                       )
                 )
                 OR EXISTS (
                     SELECT 1
                     FROM production_batch_items pbi
                     JOIN production_batches pb ON pb.id = pbi.production_batch_id
                     JOIN warehouses w ON w.id = pb.destination_warehouse_id
                     LEFT JOIN production_programs pp ON pp.id = pb.program_id
                     JOIN product_variants pv ON pv.id = pbi.variant_id
                     JOIN products p ON p.id = pv.product_id
                     WHERE pb.status = 'RECEIVED' AND pbi.received_qty > 0
                       AND pv.is_active = 1 AND p.is_active = 1
                       AND COALESCE(p.concern_id, pp.concern_id, pb.concern_id, 1) = ?
                       AND COALESCE(w.concern_id, 1) = ?
                 )
                 LIMIT 1",
                [$cid, $cid, $cid, $cid, $cid, $cid, $cid, $cid]
            );
        }));
    }
    if (!empty($adminConcerns)):
        $selectedCid = (int)(function_exists('old') && old('concern_id') !== '' ? old('concern_id') : ($concernSelectValue ?? 0));
        $colClass = $concernSelectColClass ?? 'col-md-4';
        $labelText = $concernSelectLabel ?? 'Target Concern';
        $fieldId = $concernSelectId ?? 'adminTargetConcernSelect';
        $wrapCard = !empty($concernSelectWrapCard);
?>
<?php if ($wrapCard): ?>
<div class="card shadow-sm border mb-3">
    <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <label class="form-label fw-semibold mb-0" for="<?= e($fieldId) ?>">
            <i class="bi bi-building me-1 text-primary"></i><?= e($labelText) ?>
        </label>
        <div style="min-width: 260px; max-width: 420px; flex: 1 1 260px;">
            <select name="concern_id" id="<?= e($fieldId) ?>" class="form-select form-select-sm" required>
                <option value="">-- Choose Target Concern --</option>
                <?php foreach ($adminConcerns as $ac): ?>
                    <option value="<?= (int)$ac['id'] ?>" <?= ((int)$ac['id'] === $selectedCid) ? 'selected' : '' ?>>
                        <?= e($ac['name']) ?><?= !empty($ac['code']) ? ' (' . e($ac['code']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>
<?php else: ?>
<div class="<?= e($colClass) ?>">
    <label class="form-label fw-semibold" for="<?= e($fieldId) ?>">
        <i class="bi bi-building me-1 text-primary"></i><?= e($labelText) ?>
    </label>
    <select name="concern_id" id="<?= e($fieldId) ?>" class="form-select" required>
        <option value="">-- Choose Target Concern --</option>
        <?php foreach ($adminConcerns as $ac): ?>
            <option value="<?= (int)$ac['id'] ?>" <?= ((int)$ac['id'] === $selectedCid) ? 'selected' : '' ?>>
                <?= e($ac['name']) ?><?= !empty($ac['code']) ? ' (' . e($ac['code']) . ')' : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<?php endif; ?>
<script>
(function() {
    const sel = document.getElementById(<?= json_encode($fieldId) ?>);
    if (!sel) return;
    document.addEventListener('submit', function(e) {
        if (!e.target || !e.target.contains(sel)) return;
        const val = String(sel.value || '').trim();
        if (val === '' || val === '0') {
            e.preventDefault();
            e.stopPropagation();
            sel.classList.add('is-invalid');
            sel.focus();
            alert('Please select a Target Concern before saving.');
        } else {
            sel.classList.remove('is-invalid');
        }
    }, true);
    sel.addEventListener('change', function() {
        if (String(sel.value || '').trim() !== '' && String(sel.value || '').trim() !== '0') {
            sel.classList.remove('is-invalid');
        }
    });
})();
</script>
<?php
    endif;
endif;
?>
