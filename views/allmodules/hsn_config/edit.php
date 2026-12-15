<?php
/**
 * Production HSN Config – Edit View
 */
?>
<div class="px-0 pb-4">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0 fw-semibold"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit HSN Code</h4>
        </div>
        <a href="<?= url('production/hsn-config') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to List
        </a>
    </div>

    <!-- Form Card -->
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-semibold text-primary">
                        <i class="bi bi-pencil-square me-2"></i>Editing: <?= htmlspecialchars($record['hsn_code']) ?>
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST"
                          action="<?= url('production/hsn-config/update/' . $record['id']) ?>"
                          onsubmit="return validateHsnForm(this)">
                        <?= CSRF::field() ?>

                        <div class="row g-3">
                            <!-- Field 1: HSN Code -->
                            <div class="col-md-6">
                                <label for="hsn_code" class="form-label fw-semibold">
                                    HSN Code <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       class="form-control font-monospace"
                                       id="hsn_code"
                                       name="hsn_code"
                                       maxlength="8"
                                       pattern="[0-9]{1,8}"
                                       inputmode="numeric"
                                       placeholder="Enter HSN code e.g. 5208, 6109, 61091000"
                                       value="<?= htmlspecialchars($record['hsn_code']) ?>"
                                       required autofocus>
                                <div class="form-text">Numbers only, up to 8 digits (e.g. 3, 5, 6, or 8 digits).</div>
                            </div>

                            <!-- Field 2: GST Percentage -->
                            <div class="col-md-6">
                                <label for="gst_percentage" class="form-label fw-semibold">GST Percentage</label>
                                <input type="text"
                                       class="form-control"
                                       id="gst_percentage"
                                       name="gst_percentage"
                                       placeholder="e.g. 5, 12, 18"
                                       value="<?= htmlspecialchars($record['gst_percentage'] ?? '') ?>">
                            </div>

                            <?php
                            $hsnCatalogCats = Database::fetchAll("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC");
                            $hsnCatalogSubs = Database::fetchAll("SELECT id, category_id, name FROM subcategories WHERE is_active = 1 ORDER BY name ASC");
                            $hsnCatalogSubSubs = Database::fetchAll("SELECT id, subcategory_id, name FROM sub_subcategories WHERE is_active = 1 ORDER BY name ASC");
                            $curCat = trim((string)($record['categories'] ?? ''));
                            $curSub = trim((string)($record['subcategories'] ?? ''));
                            $curSubSub = trim((string)($record['sub_subcategories'] ?? ''));
                            ?>
                            <!-- Field 3: Categories -->
                            <div class="col-md-6">
                                <label for="categories" class="form-label fw-semibold">Categories</label>
                                <select class="form-select" id="categories" name="categories" onchange="filterHsnSubcategories();">
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($hsnCatalogCats as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat['name']) ?>" data-id="<?= (int)$cat['id'] ?>" <?= (strcasecmp($curCat, $cat['name']) === 0) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Field 4: Subcategories -->
                            <div class="col-md-6">
                                <label for="subcategories" class="form-label fw-semibold">Subcategories</label>
                                <select class="form-select" id="subcategories" name="subcategories" onchange="filterHsnSubSubcategories();">
                                    <option value="">-- Select Subcategory --</option>
                                    <?php foreach ($hsnCatalogSubs as $sub): ?>
                                        <option value="<?= htmlspecialchars($sub['name']) ?>" data-id="<?= (int)$sub['id'] ?>" data-cat-id="<?= (int)$sub['category_id'] ?>" <?= (strcasecmp($curSub, $sub['name']) === 0) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($sub['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Field 5: Product Names -->
                            <div class="col-md-6">
                                <label for="sub_subcategories" class="form-label fw-semibold">Product Names</label>
                                <select class="form-select" id="sub_subcategories" name="sub_subcategories">
                                    <option value="">-- Select Product Name --</option>
                                    <?php foreach ($hsnCatalogSubSubs as $ss): ?>
                                        <option value="<?= htmlspecialchars($ss['name']) ?>" data-sub-id="<?= (int)$ss['subcategory_id'] ?>" <?= (strcasecmp($curSubSub, $ss['name']) === 0) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ss['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <script>
                            function filterHsnSubcategories() {
                                const catSel = document.getElementById('categories');
                                const subSel = document.getElementById('subcategories');
                                if (!catSel || !subSel) return;
                                const catId = catSel.options[catSel.selectedIndex]?.getAttribute('data-id') || '';
                                Array.from(subSel.options).forEach(opt => {
                                    if (!opt.value) return;
                                    opt.hidden = catId !== '' && opt.getAttribute('data-cat-id') !== catId;
                                });
                            }
                            function filterHsnSubSubcategories() {
                                const subSel = document.getElementById('subcategories');
                                const ssSel = document.getElementById('sub_subcategories');
                                if (!subSel || !ssSel) return;
                                const subId = subSel.options[subSel.selectedIndex]?.getAttribute('data-id') || '';
                                Array.from(ssSel.options).forEach(opt => {
                                    if (!opt.value) return;
                                    opt.hidden = subId !== '' && opt.getAttribute('data-sub-id') !== subId;
                                });
                            }
                            document.addEventListener('DOMContentLoaded', function() {
                                filterHsnSubcategories();
                                filterHsnSubSubcategories();
                            });
                            </script>

                            <!-- Field 6: Product -->
                            <div class="col-md-6">
                                <label for="product" class="form-label fw-semibold">Description</label>
                                <input type="text"
                                       class="form-control"
                                       id="product"
                                       name="product"
                                       placeholder="e.g. Cotton Dress"
                                       value="<?= htmlspecialchars($record['product'] ?? '') ?>">
                            </div>

                            <!-- Status Toggle -->
                            <div class="col-12">
                                <label class="form-label fw-semibold d-block">Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           id="isActiveToggle"
                                           name="is_active"
                                           value="1"
                                           <?= !empty($record['is_active']) ? 'checked' : '' ?>
                                           role="switch">
                                    <label class="form-check-label" for="isActiveToggle" id="toggleLabel">
                                        <?= !empty($record['is_active']) ? 'Active' : 'Inactive' ?>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <a href="<?= url('allmodules/hsn-config') ?>" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i> Update HSN Code
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('isActiveToggle').addEventListener('change', function () {
    document.getElementById('toggleLabel').textContent = this.checked ? 'Active' : 'Inactive';
});

function validateHsnForm(form) {
    var val = form.hsn_code.value.trim();
    if (!/^\d{1,8}$/.test(val)) {
        alert('HSN Code must be numbers only and up to 8 digits.');
        form.hsn_code.focus();
        return false;
    }
    return true;
}
</script>
