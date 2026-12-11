<?php
// Edit Un-Dispatched Stock Request
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-pencil-square text-primary me-2"></i>Edit Stock Request <?= e($req['request_number']) ?>
            </h4>
            <p class="text-muted small mb-0">
                <?= e($req['from_module']) ?> &rarr; <?= e($req['to_module']) ?> &middot; Status: <strong><?= e($req['status']) ?></strong>
            </p>
        </div>
        <a href="<?= url('allmodules/stock-requests/view/' . (int)$req['id']) ?>" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnBackToViewFromEdit">
            <i class="bi bi-arrow-left me-1"></i> Back to request
        </a>
    </div>

    <form method="POST" action="<?= url('allmodules/stock-requests/update/' . (int)$req['id']) ?>" id="stockReqEditForm">
        <?= CSRF::field() ?>
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-sliders me-2 text-primary"></i>1. Request Details</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Supplying Concern (Send Area)</label>
                        <select name="to_module" id="editToModuleSelect" class="form-select" onchange="onEditToConcernChange(this)">
                            <?php foreach ($fulfillingConcerns as $fc): ?>
                                <option value="<?= e($fc['name']) ?>" data-concern-id="<?= (int)$fc['id'] ?>" <?= ((int)($req['to_unit_id'] ?? 0) === (int)$fc['id'] || $req['to_module'] === $fc['name']) ? 'selected' : '' ?>>
                                    <?= e($fc['name']) ?> (<?= e($fc['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="to_unit_id" id="editToConcernId" value="<?= (int)($req['to_unit_id'] ?? 0) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold small">Priority</label>
                        <select name="priority" class="form-select">
                            <?php foreach (['LOW' => 'Low', 'NORMAL' => 'Normal', 'HIGH' => 'High', 'URGENT' => 'Urgent'] as $pKey => $pLbl): ?>
                                <option value="<?= $pKey ?>" <?= strtoupper((string)$req['priority']) === $pKey ? 'selected' : '' ?>><?= $pLbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold small">Required By Date</label>
                        <input type="date" name="required_by_date" class="form-control" value="<?= e($req['required_by_date'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Purpose / Notes</label>
                        <input type="text" name="notes" class="form-control" value="<?= e($req['notes'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-list-check text-primary me-2"></i>2. Requested Products &amp; Quantities</h6>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="addEditRow()">
                    <i class="bi bi-plus-circle me-1"></i> Add Product Line
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th class="ps-3" style="width: 35%;">Product Style</th>
                                <th style="width: 40%;">Variant (V-ID)</th>
                                <th style="width: 15%;" class="text-center">Asked Qty</th>
                                <th style="width: 10%;" class="text-end pe-3">Remove</th>
                            </tr>
                        </thead>
                        <tbody id="editItemsBody">
                            <?php foreach ($items as $idx => $it): ?>
                                <tr class="edit-item-row">
                                    <td class="ps-3">
                                        <select name="items[<?= $idx ?>][product_id]" class="form-select form-select-sm edit-prod-sel" onchange="filterEditVariants(this)" required>
                                            <option value="">-- Choose Product --</option>
                                            <?php foreach ($products as $p): ?>
                                                <option value="<?= (int)$p['id'] ?>" <?= (int)$it['product_id'] === (int)$p['id'] ? 'selected' : '' ?>>
                                                    <?= e($p['name']) ?> (<?= e($p['code']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="items[<?= $idx ?>][variant_id]" class="form-select form-select-sm edit-var-sel">
                                            <option value="">-- Any Variant --</option>
                                            <?php foreach ($variants as $v): ?>
                                                <?php if ((int)$it['product_id'] > 0 && (int)$v['product_id'] !== (int)$it['product_id']) continue; ?>
                                                <?php $vCode = $v['variant_code'] ?: ('V' . str_pad((string)$v['id'], 4, '0', STR_PAD_LEFT)); ?>
                                                <option value="<?= (int)$v['id'] ?>" <?= (int)($it['variant_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
                                                    [<?= e($vCode) ?>] <?= e(trim(($v['color_name'] ?? '') . ' ' . ($v['size_name'] ?? ''))) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="items[<?= $idx ?>][qty]" class="form-control form-control-sm text-center fw-bold" value="<?= (int)$it['requested_qty'] ?>" min="1" required>
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeEditRow(this)"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-5">
            <a href="<?= url('allmodules/stock-requests/view/' . (int)$req['id']) ?>" class="btn btn-outline-secondary px-4 fw-semibold" id="btnDiscardEdit">
                <i class="bi bi-x-circle me-1"></i> Discard changes
            </a>
            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">
                <i class="bi bi-check-lg me-1"></i> Save changes
            </button>
        </div>
    </form>
</div>

<script>
const editAllProducts = <?= json_encode($products) ?>;
const editAllVariants = <?= json_encode($variants) ?>;
let editRowIdx = <?= count($items) ?>;
let editFormDirty = false;

function onEditToConcernChange(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('editToConcernId').value = opt ? (opt.dataset.concernId || '') : '';
}

function filterEditVariants(prodSel) {
    const row = prodSel.closest('tr');
    const varSel = row?.querySelector('.edit-var-sel');
    if (!varSel) return;
    const pid = prodSel.value;
    varSel.innerHTML = '<option value="">-- Any Variant --</option>';
    editAllVariants.filter(v => !pid || String(v.product_id) === String(pid)).forEach(v => {
        const vCode = v.variant_code || ('V' + String(v.id).padStart(4, '0'));
        const lbl = `[${vCode}] ${[v.color_name, v.size_name].filter(Boolean).join(' ')}`;
        const opt = document.createElement('option');
        opt.value = v.id;
        opt.textContent = lbl;
        varSel.appendChild(opt);
    });
}

function addEditRow() {
    const tbody = document.getElementById('editItemsBody');
    const idx = editRowIdx++;
    const pOpts = '<option value="">-- Choose Product --</option>' + editAllProducts.map(p => `<option value="${p.id}">${p.name} (${p.code})</option>`).join('');
    const tr = document.createElement('tr');
    tr.className = 'edit-item-row';
    tr.innerHTML = `
        <td class="ps-3"><select name="items[${idx}][product_id]" class="form-select form-select-sm edit-prod-sel" onchange="filterEditVariants(this)" required>${pOpts}</select></td>
        <td><select name="items[${idx}][variant_id]" class="form-select form-select-sm edit-var-sel"><option value="">-- Any Variant --</option></select></td>
        <td><input type="number" name="items[${idx}][qty]" class="form-control form-control-sm text-center fw-bold" value="1" min="1" required></td>
        <td class="text-end pe-3"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeEditRow(this)"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
    editFormDirty = true;
}

function removeEditRow(btn) {
    const rows = document.querySelectorAll('#editItemsBody tr');
    if (rows.length <= 1) return;
    btn.closest('tr')?.remove();
    editFormDirty = true;
}

document.getElementById('stockReqEditForm')?.addEventListener('input', () => { editFormDirty = true; });
document.getElementById('stockReqEditForm')?.addEventListener('change', () => { editFormDirty = true; });
['btnDiscardEdit', 'btnBackToViewFromEdit'].forEach(id => {
    document.getElementById(id)?.addEventListener('click', (e) => {
        if (editFormDirty && !confirm('Discard unsaved changes to this stock request?')) {
            e.preventDefault();
        }
    });
});
</script>
