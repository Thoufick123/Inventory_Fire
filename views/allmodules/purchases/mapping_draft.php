<?php
$mappingBillId = (int)($bill['id'] ?? 0);
$isCreateMode = !empty($isCreateMode) || $mappingBillId <= 0;
$billConcernName = trim((string)($bill['concern_name'] ?? ''));
if ($billConcernName === '' && function_exists('currentConcern')) {
    $cc = currentConcern();
    $ccCode = strtoupper(trim((string)($cc['code'] ?? '')));
    $ccName = strtoupper(trim((string)($cc['name'] ?? '')));
    if (!empty($cc['name']) && $ccCode !== 'ADMIN' && $ccName !== 'GLOBAL ADMIN') {
        $billConcernName = trim((string)$cc['name']);
    }
}
if ($billConcernName === '') {
    $billConcernName = 'GRM APPARELS';
}
$billConcernName = strtoupper($billConcernName);
$pendingQrCount = 0;
$firstQrId = 0;
foreach ($items as $savedItem) {
    if (empty($savedItem['qr_generation_id'])) {
        $pendingQrCount++;
    } elseif ($firstQrId === 0) {
        $firstQrId = (int)$savedItem['qr_generation_id'];
    }
}
$variantRow = static function (int $pIndex = 0, int $vIndex = 0) use ($categories, $subcategories, $subSubcategories, $hsnList): void { ?>
    <tr class="mapping-variant-row">
        <td><input class="form-control form-control-sm" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][size]" placeholder="Size"></td>
        <td><input class="form-control form-control-sm" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][color]" placeholder="Color"></td>
        <td><input class="form-control form-control-sm map-qty" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][quantity]" type="text" inputmode="numeric" required placeholder="Qty" autocomplete="off"></td>
        <td><input class="form-control form-control-sm map-rate" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][unit_price]" type="text" inputmode="decimal" required placeholder="Rate" autocomplete="off"></td>
        <td><input class="form-control form-control-sm map-mrp" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][mrp]" type="text" inputmode="decimal" required placeholder="MRP" autocomplete="off"></td>
        <td><input class="form-control form-control-sm map-sp" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][selling_price]" type="text" inputmode="decimal" required placeholder="Sale" autocomplete="off"></td>
        <td><input class="form-control form-control-sm map-gst" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][gst_rate]" type="text" inputmode="decimal" value="0" required placeholder="GST %" autocomplete="off"></td>
        <td>
            <input type="hidden" class="map-purchased-date" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][purchased_date]" value="">
            <input type="hidden" class="map-expiry-date" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][expiry_date]" value="">
            <select class="form-select form-select-sm mapping-hsn-select font-monospace" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][hsn_code]">
                <option value="">Select HSN</option>
                <?php foreach (($hsnList ?? []) as $hsnItem): ?>
                    <option value="<?= e($hsnItem['hsn_code']) ?>" data-gst="<?= (float)($hsnItem['gst_rate'] ?? 0) ?>">
                        <?= e($hsnItem['hsn_code']) ?><?= !empty($hsnItem['description']) ? ' - ' . e(mb_strimwidth($hsnItem['description'], 0, 24, '...')) : '' ?><?= isset($hsnItem['gst_rate']) && $hsnItem['gst_rate'] !== null ? ' (' . (float)$hsnItem['gst_rate'] . '%)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <select class="form-select form-select-sm mapping-category" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][category_id]" required>
                <option value="">Category *</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int)$category['id'] ?>"><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select form-select-sm mt-1 mapping-subcategory" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][subcategory_id]">
                <option value="">Subcategory (Optional)</option>
                <?php foreach ($subcategories as $subcategory): ?>
                    <option value="<?= (int)$subcategory['id'] ?>" data-parent="<?= (int)$subcategory['category_id'] ?>"><?= e($subcategory['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select form-select-sm mt-1 mapping-subsubcategory" name="products[<?= $pIndex ?>][variants][<?= $vIndex ?>][sub_subcategory_id]">
                <option value="">Product Name (Optional)</option>
                <?php foreach ($subSubcategories as $subSubcategory): ?>
                    <option value="<?= (int)$subSubcategory['id'] ?>" data-parent="<?= (int)$subSubcategory['subcategory_id'] ?>"><?= e($subSubcategory['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-mapping-variant" title="Remove variant"><i class="bi bi-x-lg"></i></button></td>
    </tr>
<?php };
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h2 class="mb-1">
            <i class="bi bi-qr-code-scan me-2 text-primary"></i>
            <?php if ($isCreateMode): ?>
                Create QR Generation
            <?php else: ?>
                QR Generations<?= !empty($viewOnly) ? ' — View' : ' — Edit' ?>
            <?php endif; ?>
        </h2>
        <?php if (!$isCreateMode): ?>
            <div class="text-muted small">
                Supplier: <strong><?= e($bill['seller_company'] ?: $bill['seller_name']) ?></strong>
                <span class="mx-1">·</span> Invoice: <strong class="font-monospace"><?= e($bill['invoice_number']) ?></strong>
                <span class="mx-1">·</span>
                <span class="badge <?= $bill['status'] === 'MOVED' ? 'bg-success' : ($bill['status'] === 'READY' ? 'bg-info text-dark' : 'bg-secondary') ?>"><?= e($bill['status']) ?></span>
                <?php if ($bill['status'] === 'MOVED' && !empty($bill['purchase_number'])): ?>
                    <span class="ms-1">Purchase <a href="<?= url('purchases/view/' . (int)$bill['purchase_id']) ?>"><?= e($bill['purchase_number']) ?></a></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="<?= url('purchases/mapping') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to QR Generations</a>
    </div>
</div>

<?php
$invoiceLocked = !empty($viewOnly);
$currentSellerIdVal = (int)($selectedSellerId ?? ($bill['seller_id'] ?? 0));
$currentInvoiceNumVal = (string)($invoiceNumber ?? ($bill['invoice_number'] ?? ''));
$currentInvoiceDateVal = !empty($bill['invoice_date'])
    ? (string)$bill['invoice_date']
    : (!empty($bill['created_at']) ? date('Y-m-d', strtotime((string)$bill['created_at'])) : date('Y-m-d'));
?>
<?php
$concernSelectWrapCard = true;
$concernSelectValue = (int)($bill['concern_id'] ?? 1);
include BASE_PATH . '/views/partials/admin_concern_select.php';
?>
<div class="card border shadow-sm w-100 mb-4" id="supplierInvoiceDetailsCard">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 fw-bold"><i class="bi bi-receipt me-2 text-success"></i>Supplier Invoice Details</h5>
        <button type="button" class="btn btn-outline-secondary" id="toggleSupplierInvoiceBox" title="Collapse / Expand Supplier Invoice Details">
            <i class="bi bi-arrows-collapse me-1"></i>Compact
        </button>
    </div>
    <div id="supplierInvoiceDetailsBody">
        <div class="card-body p-4">
            <form method="POST" action="<?= $isCreateMode ? url('purchases/mapping/create') : url('purchases/mapping/draft/' . $mappingBillId . '/update') ?>" id="mappingInvoiceHeaderForm" enctype="multipart/form-data">
                <?= CSRF::field() ?>
                <style>
                    #mappingInvoiceHeaderForm .invoice-fields > div > .form-label,
                    #mappingInvoiceHeaderForm .invoice-field-heading {
                        display: flex;
                        align-items: center;
                        min-height: 1.75rem;
                        margin-bottom: .25rem;
                    }
                </style>
                <div class="row g-3 invoice-fields">
                    <div class="col-12 col-md-6 col-xl">
                        <label class="form-label fw-semibold" for="mappingInvoiceNumber">Supplier Invoice Number</label>
                        <div class="input-group">
                            <input type="text" name="invoice_number" id="mappingInvoiceNumber" class="form-control font-monospace" style="border-top-right-radius: 0.375rem !important; border-bottom-right-radius: 0.375rem !important;" maxlength="100" placeholder="Optional — auto-generated if blank" value="<?= e($currentInvoiceNumVal) ?>" autocomplete="off" <?= $invoiceLocked ? 'readonly' : '' ?>>
                            <a href="#" id="btnUseExistingMappingInvoice" class="btn btn-warning fw-semibold d-none">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Use Existing Invoice
                            </a>
                        </div>
                        <div id="mappingInvoiceError" class="invalid-feedback d-none fw-semibold"></div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="invoice-field-heading justify-content-between gap-1 flex-wrap">
                            <label class="form-label fw-semibold mb-0 text-nowrap">Supplier / Person <span class="text-danger">*</span></label>
                            <?php if (!$invoiceLocked && (hasPermission('sellers', 'create') || hasPermission('production_purchase_mapping', 'create') || hasPermission('production_purchase_mapping', 'edit'))): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap py-0 px-2" data-bs-toggle="modal" data-bs-target="#createMappingSupplierModal" style="font-size: 12px;">
                                    <i class="bi bi-person-plus me-1"></i>Create Supplier
                                </button>
                            <?php endif; ?>
                        </div>
                        <select class="form-select" name="seller_id" id="mappingSellerSelect" required <?= $invoiceLocked ? 'disabled' : '' ?>>
                            <option value="">-- Select supplier --</option>
                            <?php foreach ($sellers as $seller): ?>
                                <option value="<?= (int)$seller['id'] ?>" <?= $currentSellerIdVal === (int)$seller['id'] ? 'selected' : '' ?>><?= e($seller['company'] ? $seller['company'] . ' (' . $seller['name'] . ')' : $seller['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label fw-semibold" for="mappingInvoiceDate">Invoice Date <span class="text-danger">*</span></label>
                        <input type="date" name="invoice_date" id="mappingInvoiceDate" class="form-control" required value="<?= e($currentInvoiceDateVal) ?>" <?= $invoiceLocked ? 'readonly' : '' ?>>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                            <label class="form-label fw-semibold" for="purchaseDocuments">
                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i>Tax Invoice / Bill Attachments (Optional)
                            </label>
                        <input type="file" class="form-control" name="documents[]" id="purchaseDocuments" accept=".jpg,.jpeg,.png,.webp,.avif,.pdf" multiple <?= $invoiceLocked ? 'disabled' : '' ?>>
                            <div class="d-flex gap-1 align-items-center flex-wrap mt-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;">
                                    <i class="bi bi-files me-1"></i>Multiple Supported (5+)
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;" title="All images are converted to AVIF format for high compression and quality">
                                    <i class="bi bi-lightning-charge me-1"></i>Auto AVIF
                                </span>
                            </div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <button type="button" class="btn btn-link btn-sm text-danger p-0 d-none text-decoration-none" id="btnClearAllDocs" onclick="clearAllSelectedDocumentFiles()" style="font-size:11px;">
                                <i class="bi bi-trash3 me-1"></i>Clear All
                            </button>
                        </div>
                        <div id="multiDocumentPreviewContainer" class="d-none p-2 bg-light border rounded mt-2">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                <span class="small fw-bold text-dark" id="selectedDocCountLabel">
                                    <i class="bi bi-paperclip me-1 text-primary"></i>0 invoices selected
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;">
                                    <i class="bi bi-check2-circle me-1"></i>AVIF Conversion Active
                                </span>
                            </div>
                            <div class="row g-2" id="docPreviewCardsRow"></div>
                        </div>
                        <?php if (!empty($mappingDocuments)): ?>
                            <div class="p-2 bg-light border rounded mt-2" id="savedMappingDocumentsContainer">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                    <span class="small fw-bold text-dark">
                                        <i class="bi bi-check2-circle me-1 text-success"></i><?= count($mappingDocuments) ?> Saved Invoice Attachment<?= count($mappingDocuments) > 1 ? 's' : '' ?>
                                    </span>
                                </div>
                                <div class="row g-2">
                                    <?php foreach ($mappingDocuments as $doc): ?>
                                        <?php
                                        $docUrl = (string)($doc['document_url'] ?? '');
                                        $docName = (string)($doc['file_name'] ?? basename($docUrl));
                                        $docType = strtolower((string)($doc['file_type'] ?? ''));
                                        $isPdfDoc = $docType === 'pdf' || str_ends_with(strtolower($docUrl), '.pdf');
                                        ?>
                                        <div class="col-sm-6 col-md-4 col-lg-3">
                                            <div class="card h-100 border shadow-xs bg-white" style="font-size:12px;">
                                                <div class="card-body p-2 d-flex flex-column justify-content-between">
                                                    <div class="d-flex align-items-center justify-content-center mb-1 rounded bg-light border" style="height:75px; overflow:hidden;">
                                                        <?php if ($isPdfDoc): ?>
                                                            <i class="bi bi-file-earmark-pdf text-danger fs-2"></i>
                                                        <?php else: ?>
                                                            <img src="<?= e($docUrl) ?>" alt="<?= e($docName) ?>" class="img-fluid" style="max-height:75px; object-fit:contain;">
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="fw-semibold text-truncate" title="<?= e($docName) ?>"><?= e($docName) ?></div>
                                                    <div class="mt-2 pt-1 border-top">
                                                        <a href="<?= e($docUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px;">
                                                            <i class="bi bi-eye me-1"></i>View
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Existing Invoice All Data Preview Card -->
                    <div class="col-12 d-none" id="existingInvoicePreviewCard">
                        <div class="card border-warning shadow-sm">
                            <div class="card-header bg-warning-subtle text-dark py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span class="fw-bold small">Linked purchase invoice</span>
                                <a href="#" id="btnUseExistingMappingInvoiceCard" class="btn btn-sm btn-warning fw-semibold">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>Use Existing Invoice
                                </a>
                            </div>
                            <div class="card-body p-3" id="existingInvoicePreviewBody"></div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (!$viewOnly && $bill['status'] === 'READY'): ?>
    <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <i class="bi bi-info-circle-fill me-2"></i>This mapping entry is ready. Click <strong>Move to Purchase Now</strong> to create the purchase bill in the Purchases module immediately.
        </div>
        <form method="POST" action="<?= url('purchases/mapping/draft/' . $mappingBillId . '/move') ?>" class="m-0 js-move-to-purchase-form">
            <?= CSRF::field() ?>
            <button class="btn btn-sm btn-success" type="submit" <?= !$items ? 'disabled' : '' ?>>
                <i class="bi bi-box-arrow-in-right me-1"></i>Move to Purchase Now
            </button>
        </form>
    </div>
<?php elseif (!$viewOnly && $bill['status'] === 'MOVED'): ?>
    <div class="alert alert-success d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <i class="bi bi-check-circle-fill me-2"></i>Products were moved and linked to Purchase <strong><?= e($bill['purchase_number'] ?? ('#' . $bill['purchase_id'])) ?></strong>.
        </div>
        <?php if (!empty($bill['purchase_id'])): ?>
            <a href="<?= url('purchases/view/' . (int)$bill['purchase_id']) ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-eye me-1"></i>View Purchase Bill
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($bill['status'] === 'DRAFT' && !$viewOnly): ?>
<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Items to Mapping</h5>
            </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <style>
                #mappingEntryTabs .btn:not(.active):hover,
                #mappingEntryTabs .btn:not(.active):focus {
                    color: var(--primary);
                    background: var(--bs-body-bg, white);
                }
            </style>
            <div class="btn-group btn-group-sm" id="mappingEntryTabs" role="tablist">
                <button class="btn btn-outline-primary fw-semibold active" id="tabThirdPartyBtn" data-bs-toggle="pill" data-bs-target="#tabThirdParty" type="button" role="tab" aria-selected="true">
                    <i class="bi bi-tag me-1"></i>Third-Party Products &amp; Raw Materials
                </button>
                <button class="btn btn-outline-primary fw-semibold" id="tabFabricRollsBtn" data-bs-toggle="pill" data-bs-target="#tabFabricRolls" type="button" role="tab" aria-selected="false">
                    <i class="bi bi-layers-half me-1"></i>Fabric Rolls 
                </button>
            </div>
            <button type="button" class="btn btn-outline-secondary" id="toggleAddItemsBox" title="Collapse / Expand Add Items box">
                <i class="bi bi-arrows-collapse me-1"></i>Compact
            </button>
        </div>
    </div>
    <div class="card-body" id="addItemsMappingBody">
        <div class="tab-content" id="mappingEntryTabContent">
            <!-- PANE 1: Third-Party Products -->
            <div class="tab-pane fade show active" id="tabThirdParty" role="tabpanel">
                <form method="POST" action="<?= url('purchases/mapping/draft/' . $mappingBillId . '/add-product') ?>" id="mappingDraftProductForm">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="entry_type" value="THIRD_PARTY">

                    <div id="tpProductsContainer">
                        <!-- Product Block 0 -->
                        <div class="tp-product-card border rounded-3 mb-3 p-3 bg-white" data-product-index="0">
                            <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-primary text-white rounded-pill px-2 py-1 tp-product-badge">Product #1</span>
                                    <strong class="text-dark tp-product-title-display">New Product</strong>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-none tp-complementary-badge"><i class="bi bi-gift-fill me-1"></i>Complementary Category</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-product" style="display: none;" title="Remove this product">
                                    <i class="bi bi-trash me-1"></i>Remove
                                </button>
                            </div>

                            <!-- Step 1: Compact Product, Category & Attributes Generator -->
                            <div class="row g-2 align-items-end mb-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1 d-flex align-items-center justify-content-between">
                                        <span>Category <span class="text-danger">*</span></span>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-none gen-category-comp-badge"><i class="bi bi-gift-fill me-1"></i>Complementary</span>
                                    </label>
                                    <div class="position-relative">
                                        <input type="text" class="form-control form-control-sm gen-category-input" required placeholder="Type category..." autocomplete="off">
                                        <div class="list-group position-absolute w-100 shadow-sm d-none gen-category-suggestions" style="z-index: 1055; max-height: 220px; overflow-y: auto; top: 100%; left: 0;"></div>
                                        <select class="form-select form-select-sm gen-category d-none">
                                            <option value="">-- Category --</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= (int)$cat['id'] ?>" data-complementary="<?= !empty($cat['is_complementary']) ? '1' : '0' ?>"><?= e($cat['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3 position-relative">
                                    <label class="form-label small fw-semibold mb-1">Sub Category</label>
                                    <input type="text" class="form-control form-control-sm gen-subcategory-input" placeholder="Type sub category..." autocomplete="off">
                                    <div class="list-group position-absolute w-100 shadow-sm d-none gen-subcategory-suggestions" style="z-index: 1055; max-height: 220px; overflow-y: auto; top: 100%; left: 0;"></div>
                                    <select class="form-select form-select-sm gen-subcategory d-none">
                                        <option value="">-- Sub Category --</option>
                                        <?php foreach ($subcategories as $sc): ?>
                                            <option value="<?= (int)$sc['id'] ?>" data-parent="<?= (int)$sc['category_id'] ?>" hidden><?= e($sc['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <script>
                                (function() {
                                    const row = document.currentScript.closest('.row');
                                    if (!row) return;
                                    function setupSelectSearch(inputSel, suggSel, selectSel, parentSelectSel) {
                                        const input = row.querySelector(inputSel);
                                        const suggBox = row.querySelector(suggSel);
                                        const hiddenSel = row.querySelector(selectSel);
                                        if (!input || !suggBox || !hiddenSel) return;
                                        function render() {
                                            const q = input.value.trim().toLowerCase();
                                            const isCat = inputSel === '.gen-category-input';
                                            let warnEl = isCat ? input.parentElement.querySelector('.gen-category-warning') : null;
                                            if (!q) {
                                                suggBox.classList.add('d-none');
                                                suggBox.innerHTML = '';
                                                if (warnEl) warnEl.remove();
                                                return;
                                            }
                                            const parentId = parentSelectSel ? (row.querySelector(parentSelectSel)?.value || '') : '';
                                            const opts = Array.from(hiddenSel.options).filter(o => o.value !== '');
                                            const exact = opts.find(o => (!parentId || o.dataset.parent === parentId) && o.textContent.trim().toLowerCase() === q);
                                            if (exact) {
                                                hiddenSel.value = exact.value;
                                            } else if (isCat) {
                                                hiddenSel.value = '';
                                            }
                                            const matches = opts.filter(o => (!parentId || o.dataset.parent === parentId) && o.textContent.toLowerCase().includes(q)).slice(0, 15);
                                            if (!matches.length) {
                                                suggBox.classList.add('d-none');
                                                suggBox.innerHTML = '';
                                                if (isCat) {
                                                    if (!warnEl) {
                                                        warnEl = document.createElement('div');
                                                        warnEl.className = 'text-danger small fw-semibold mt-1 gen-category-warning';
                                                        warnEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>First create this category in the <a href="<?= url("allmodules/catalog") ?>" target="_blank" class="text-danger text-decoration-underline">Catalog</a>.';
                                                        input.parentElement.appendChild(warnEl);
                                                    }
                                                }
                                                return;
                                            }
                                            if (warnEl) warnEl.remove();
                                            suggBox.innerHTML = matches.map(o => `<button type="button" class="list-group-item list-group-item-action py-1 px-2 small" data-val="${o.value}">${o.textContent}</button>`).join('');
                                            suggBox.classList.remove('d-none');
                                        }
                                        input.addEventListener('input', render);
                                        suggBox.addEventListener('click', (e) => {
                                            const btn = e.target.closest('button[data-val]');
                                            if (!btn) return;
                                            input.value = btn.textContent.trim();
                                            hiddenSel.value = btn.dataset.val;
                                            hiddenSel.dispatchEvent(new Event('change', { bubbles: true }));
                                            suggBox.classList.add('d-none');
                                        });
                                        document.addEventListener('click', (e) => {
                                            if (!input.parentElement.contains(e.target)) suggBox.classList.add('d-none');
                                        });
                                    }
                                    setupSelectSearch('.gen-category-input', '.gen-category-suggestions', '.gen-category', null);
                                    setupSelectSearch('.gen-subcategory-input', '.gen-subcategory-suggestions', '.gen-subcategory', '.gen-category');
                                })();
                                </script>
                                <div class="col-md-3 position-relative">
                                    <label class="form-label small fw-semibold mb-1">Product Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm tp-product-name-input" name="products[0][product_name]" required maxlength="255" placeholder="Type product name..." autocomplete="off">
                                    <div class="list-group position-absolute w-100 shadow-sm d-none gen-subsub-suggestions" style="z-index: 1055; max-height: 220px; overflow-y: auto; top: 100%; left: 0;"></div>
                                    <select class="form-select form-select-sm gen-subsubcategory d-none">
                                        <option value="">-- Sub Sub --</option>
                                        <?php foreach ($subSubcategories as $ssc): ?>
                                            <option value="<?= (int)$ssc['id'] ?>" data-parent="<?= (int)$ssc['subcategory_id'] ?>" hidden><?= e($ssc['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <script>
                                (function() {
                                    const container = document.currentScript.previousElementSibling;
                                    if (!container) return;
                                    const input = container.querySelector('.tp-product-name-input');
                                    const suggBox = container.querySelector('.gen-subsub-suggestions');
                                    const hiddenSel = container.querySelector('.gen-subsubcategory');
                                    if (!input || !suggBox || !hiddenSel) return;

                                    function renderSuggestions() {
                                        const q = input.value.trim().toLowerCase();
                                        if (!q) {
                                            suggBox.classList.add('d-none');
                                            suggBox.innerHTML = '';
                                            return;
                                        }
                                        const subSel = container.closest('.row')?.querySelector('.gen-subcategory');
                                        const subId = subSel ? subSel.value : '';
                                        const opts = Array.from(hiddenSel.options).filter(o => o.value !== '');
                                        const matches = opts.filter(o => {
                                            const parentMatch = !subId || o.dataset.parent === subId;
                                            const textMatch = !q || o.textContent.toLowerCase().includes(q);
                                            return parentMatch && textMatch;
                                        }).slice(0, 15);

                                        if (!matches.length) {
                                            suggBox.classList.add('d-none');
                                            suggBox.innerHTML = '';
                                            return;
                                        }
                                        suggBox.innerHTML = matches.map(o =>
                                            `<button type="button" class="list-group-item list-group-item-action py-1 px-2 small" data-val="${o.value}">${o.textContent}</button>`
                                        ).join('');
                                        suggBox.classList.remove('d-none');
                                    }

                                    input.addEventListener('input', renderSuggestions);
                                    input.addEventListener('focus', renderSuggestions);
                                    suggBox.addEventListener('click', (e) => {
                                        const btn = e.target.closest('button[data-val]');
                                        if (!btn) return;
                                        input.value = btn.textContent.trim();
                                        hiddenSel.value = btn.dataset.val;
                                        hiddenSel.dispatchEvent(new Event('change', { bubbles: true }));
                                        suggBox.classList.add('d-none');
                                    });
                                    document.addEventListener('click', (e) => {
                                        if (!container.contains(e.target)) suggBox.classList.add('d-none');
                                    });
                                })();
                                </script>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Brand</label>
                                    <input class="form-control form-control-sm" name="products[0][brand_name]" placeholder="E.G. GRM..." maxlength="120" autocomplete="off">
                                </div>

                                <!-- Row 2: Image, Unit, HSN Code, GST Type, GST %, GST Mode, Generate & Save -->
                                <div class="col-12 mt-2">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small fw-semibold mb-1 text-nowrap">Image (Optional)</label>
                                            <input type="file" accept="image/*" class="form-control form-control-sm tp-item-image-input" id="tpItemImageInput">
                                        </div>
                                        <div class="col-6 col-md" style="min-width: 115px;">
                                            <label class="form-label small fw-semibold mb-1 text-nowrap">Unit</label>
                                            <select class="form-select form-select-sm gen-unit-select" name="products[0][unit]">
                                                <option value="Kilograms">Kilograms</option>
                                                <option value="Pieces" selected>Pieces</option>
                                                <option value="Metres">Metres</option>
                                                <option value="Litres">Litres</option>
                                                <option value="Boxes">Boxes</option>
                                                <option value="Packs">Packs</option>
                                                <option value="Pairs">Pairs</option>
                                                <option value="Sets">Sets</option>
                                                <option value="Bundles">Bundles</option>
                                                <option value="Other">Other</option>
                                            </select>
                                            <input type="text" class="form-control form-control-sm mt-1 d-none gen-custom-unit" placeholder="Custom unit...">
                                        </div>
                                        <div class="col-6 col-md" style="min-width: 145px;">
                                            <label class="form-label small fw-semibold mb-1 text-nowrap">HSN Code (Optional)</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control form-control-sm gen-hsn font-monospace" placeholder="Type or select HSN" maxlength="20" autocomplete="off">
                                                <button type="button" class="btn btn-outline-secondary btn-hsn-dropdown-toggle" title="Browse all HSN codes" tabindex="-1" style="border: 2px solid var(--border); border-left: 0; background: #fff;">
                                                    <i class="bi bi-chevron-down"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md" style="min-width: 185px;">
                                            <label class="form-label small fw-semibold mb-1 text-nowrap">GST Type</label>
                                            <select class="form-select form-select-sm gen-gst-type">
                                                <option value="EXEMPTED">Exempted</option>
                                                <option value="BOTH" selected>Both (CGST and SGST)</option>
                                                <option value="SGST">SGST</option>
                                                <option value="CGST">CGST</option>
                                                <option value="IGST">IGST</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md" style="min-width: 195px;">
                                            <label class="form-label small fw-semibold mb-1 d-flex align-items-center gap-1 flex-wrap"><span>GST %</span><span class="gen-gst-split-preview text-muted fw-normal" style="font-size:11px;">(CGST 2.5% + SGST 2.5%)</span></label>
                                            <input type="text" inputmode="decimal" class="form-control form-control-sm gen-gst" value="5">
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: GST Mode, Purchased Date, Expiry Date -->
                                <div class="col-12 mt-2">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-6 col-md-auto" style="min-width: 115px;">
                                            <label class="form-label small fw-semibold mb-1 text-nowrap">GST Mode</label>
                                            <div class="btn-group btn-group-sm w-100 gen-gst-mode-group" role="group" style="height: 38px;">
                                                <input type="radio" class="btn-check gen-gst-mode" name="gen_gst_mode_0" id="gstInc0" value="INCLUDED" autocomplete="off">
                                                <label class="btn btn-outline-primary fw-semibold d-flex align-items-center justify-content-center" for="gstInc0">Incl.</label>
                                                <input type="radio" class="btn-check gen-gst-mode" name="gen_gst_mode_0" id="gstExc0" value="EXCLUDED" autocomplete="off" checked>
                                                <label class="btn btn-outline-primary fw-semibold d-flex align-items-center justify-content-center" for="gstExc0">Excl.</label>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small fw-semibold mb-1 text-nowrap">Purchased Date</label>
                                            <input type="date" class="form-control form-control-sm gen-purchased-date" value="">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small fw-semibold mb-1 text-nowrap">Expiry Date <span class="text-muted fw-normal">(Opt.)</span></label>
                                            <input type="date" class="form-control form-control-sm gen-expiry-date" value="">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6 d-none gen-attributes-col" style="display:none !important;">
                                    <label class="form-label small fw-semibold mb-1">Sizes <span class="text-muted fw-normal">(auto-loaded from Category)</span></label>
                                    <div class="d-flex flex-wrap gap-1 mb-1 gen-size-chips"></div>
                                    <input type="hidden" class="gen-sizes-input">
                                </div>
                                <div class="col-md-6 d-none gen-attributes-col" style="display:none !important;">
                                    <label class="form-label small fw-semibold mb-1">Colors <span class="text-muted fw-normal">(auto-loaded from Category)</span></label>
                                    <div class="d-flex flex-wrap gap-1 mb-1 gen-color-chips"></div>
                                    <input type="hidden" class="gen-colors-input">
                                </div>
                                <div class="col-12 d-none gen-custom-attrs-wrap"></div>

                                <!-- Per-Attribute Rate Table (appears when Sizes / Colors / Custom Attributes are selected) -->
                                <div class="col-12 mt-2 d-none gen-variant-rates-wrap">
                                    <div class="border rounded bg-light-subtle p-2">
                                        <div class="d-flex justify-content-between align-items-center mb-1.5">
                                            <span class="small fw-bold text-dark"><i class="bi bi-sliders me-1 text-primary"></i>Selected Attributes — Qty &amp; Pricing</span>
                                            <span class="text-muted" style="font-size: 11px;">Customize Qty, Purchase Rate, MRP &amp; Selling Price per attribute before saving.</span>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered bg-white align-middle mb-0" style="font-size: 12px;">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Attribute (Size / Color)</th>
                                                        <th style="width: 140px;">Qty *</th>
                                                        <th style="width: 140px;">Purchase Rate *</th>
                                                        <th style="width: 140px;">MRP (₹) *</th>
                                                        <th style="width: 140px;">Selling Price (₹) *</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="gen-variant-rates-body"></tbody>
                                            </table>
                                        </div>
                                        <div class="d-flex justify-content-end mt-2 pt-1">
                                            <button type="button" class="btn btn-primary fw-semibold px-4 text-nowrap btn-generate-variants">
                                                <i class="bi bi-lightning-charge-fill me-1"></i>Generate &amp; Save
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Hidden Variant Payload Table (populated & submitted automatically by Generate & Save) -->
                            <div class="d-none">
                                <table>
                                    <tbody class="tp-variant-rows">
                                        <?php $variantRow(0, 0); ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- PANE 2: Fabric Rolls (2-row layout) -->
            <div class="tab-pane fade" id="tabFabricRolls" role="tabpanel">
                <form method="POST" action="<?= url('purchases/mapping/draft/' . $mappingBillId . '/add-product') ?>" id="mappingDraftRollsForm">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="entry_type" value="FABRIC_ROLL">
                    <?php
                    $existingRollCount = 0;
                    foreach (($items ?? []) as $it) {
                        if (($it['item_type'] ?? '') === 'FABRIC_ROLL') {
                            $existingRollCount++;
                        }
                    }
                    $autoRollCode = sprintf('ROLL-%02d', $existingRollCount + 1);
                    ?>
                    <div class="border rounded-3 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary text-white rounded-pill px-2 py-1">Roll Batch</span>
                                <strong class="text-dark">Fabric / Material Rolls</strong>
                            </div>
                        </div>

                        <!-- Row 1 -->
                        <div class="row g-2 align-items-end">
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1">Roll Code</label>
                                <input type="text" class="form-control form-control-sm font-monospace" name="rolls[0][roll_code]" value="<?= e($autoRollCode) ?>" placeholder="ROLL-01">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Fabric Name</label>
                                <input type="text" class="form-control form-control-sm" name="fabric_name" id="fabricNameInput" required maxlength="255" placeholder="e.g. Cotton Single Jersey 180 GSM..." autocomplete="off">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1">Brand</label>
                                <input type="text" class="form-control form-control-sm text-uppercase" name="brand_name" placeholder="e.g. GRM...">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1">Color</label>
                                <input type="text" class="form-control form-control-sm" name="rolls[0][color]" placeholder="Navy Blue" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1">Design</label>
                                <input type="text" class="form-control form-control-sm" name="rolls[0][design_name]" placeholder="Solid, Printed...">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label small fw-semibold mb-1">Qty</label>
                                <input type="text" inputmode="numeric" class="form-control form-control-sm roll-num-int" name="rolls[0][quantity]" value="1">
                            </div>
                        </div>

                        <!-- Row 2 -->
                        <div class="qr-roll-fields mt-2">
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-wrap">Weight (KG)</label>
                                <input type="text" inputmode="decimal" class="form-control form-control-sm roll-num-dec roll-weight" name="rolls[0][weight_kg]" placeholder="22.50" required autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-wrap">Purchase Rate (₹)</label>
                                <input type="text" inputmode="decimal" class="form-control form-control-sm roll-num-dec roll-rate" name="rolls[0][rate]" placeholder="150.00" required autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-wrap">HSN Code (Optional)</label>
                                <div class="input-group">
                                    <input type="text" class="form-control form-control-sm font-monospace gen-hsn" id="draftRollHsnInput" name="rolls[0][hsn_code]" placeholder="HSN..." maxlength="20" autocomplete="off">
                                    <button type="button" class="btn btn-outline-secondary btn-hsn-dropdown-toggle" title="Browse all HSN codes" tabindex="-1" style="border: 2px solid var(--border); border-left: 0; background: #fff;">
                                        <i class="bi bi-chevron-down"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-wrap">Image (Optional)</label>
                                <input type="file" accept="image/*" class="form-control form-control-sm roll-item-image-input" id="rollItemImageInput">
                            </div>
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-wrap">GST</label>
                                <select class="d-none" id="draftRollGstType" name="rolls[0][gst_type]">
                                    <option value="EXEMPTED">Exempted</option>
                                    <option value="BOTH" selected>Both (CGST and SGST)</option>
                                    <option value="SGST">SGST</option>
                                    <option value="CGST">CGST</option>
                                    <option value="IGST">IGST</option>
                                </select>
                                <div class="dropdown w-100" id="draftRollGstDropdown">
                                    <button type="button" class="form-select form-select-sm text-start d-flex justify-content-between align-items-center" id="draftRollGstDropdownBtn" data-bs-toggle="dropdown" data-bs-auto-close="true" aria-expanded="false">
                                        <span id="draftRollGstSelectedText" class="text-truncate">Both (CGST and SGST)</span>
                                    </button>
                                    <div class="dropdown-menu shadow w-100 p-1" id="draftRollGstDropdownMenu">
                                        <button type="button" class="dropdown-item py-2 border-bottom gst-opt-item" data-value="EXEMPTED" data-display="Exempted">Exempted</button>
                                        <button type="button" class="dropdown-item py-2 border-bottom gst-opt-item active" data-value="BOTH" data-display="Both (CGST and SGST)">Both (CGST and SGST)</button>
                                        <button type="button" class="dropdown-item py-2 border-bottom gst-opt-item" data-value="SGST" data-display="SGST">SGST</button>
                                        <button type="button" class="dropdown-item py-2 border-bottom gst-opt-item" data-value="CGST" data-display="CGST">CGST</button>
                                        <button type="button" class="dropdown-item py-2 gst-opt-item" data-value="IGST" data-display="IGST">IGST</button>
                                    </div>
                                </div>
                                <style>
                                    .qr-roll-fields {
                                        display: grid;
                                        grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
                                        align-items: end;
                                        gap: .75rem;
                                    }
                                    .qr-roll-fields > div { min-width: 0; }
                                    .gst-opt-item.active,
                                    .gst-opt-item:active,
                                    #draftHsnSuggestDropdown .list-group-item.active,
                                    #draftHsnSuggestDropdown .list-group-item:active {
                                        background-color: var(--primary) !important;
                                        border-color: var(--primary) !important;
                                        color: #fff !important;
                                    }
                                    .gst-opt-item:hover:not(.active),
                                    .gst-opt-item:focus:not(.active),
                                    #draftHsnSuggestDropdown .list-group-item:hover:not(.active),
                                    #draftHsnSuggestDropdown .list-group-item:focus:not(.active) {
                                        background-color: var(--primary-tint, rgba(var(--primary-rgb), 0.1)) !important;
                                        color: var(--primary) !important;
                                    }
                                    #draftHsnSuggestDropdown .list-group-item.active .text-muted {
                                        color: rgba(255, 255, 255, 0.85) !important;
                                    }
                                </style>
                                <script>
                                    (function () {
                                        const sel = document.getElementById('draftRollGstType');
                                        const menu = document.getElementById('draftRollGstDropdownMenu');
                                        const textEl = document.getElementById('draftRollGstSelectedText');
                                        if (!sel || !menu || !textEl) return;

                                        function syncGstDropdownFromSelect() {
                                            const val = sel.value;
                                            let matchedText = '';
                                            menu.querySelectorAll('.gst-opt-item').forEach(btn => {
                                                const isMatch = btn.dataset.value === val;
                                                btn.classList.toggle('active', isMatch);
                                                if (isMatch) matchedText = btn.dataset.display || btn.textContent.trim();
                                            });
                                            if (matchedText) textEl.textContent = matchedText;
                                        }

                                        menu.addEventListener('click', function (e) {
                                            const btn = e.target.closest('.gst-opt-item');
                                            if (!btn) return;
                                            sel.value = btn.dataset.value;
                                            syncGstDropdownFromSelect();
                                            sel.dispatchEvent(new Event('change', { bubbles: true }));
                                        });

                                        sel.addEventListener('change', syncGstDropdownFromSelect);
                                    })();
                                </script>
                            </div>
                        </div>
                        <!-- Row 3: GST rate, mode, dates and save -->
                        <div class="qr-roll-fields mt-2">
                            <div>
                                <label class="form-label small fw-semibold mb-1 d-flex align-items-center gap-1 flex-wrap"><span>GST %</span></label>
                                <input type="text" inputmode="decimal" class="form-control form-control-sm roll-gst-input roll-num-dec" id="draftRollGstRate" name="rolls[0][gst_rate]" value="5" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-nowrap">GST Mode</label>
                                <div class="btn-group btn-group-sm w-100" role="group" style="height: 38px;">
                                    <input type="radio" class="btn-check" name="rolls[0][gst_mode]" id="draftRollGstInc" value="INCLUDED" autocomplete="off">
                                    <label class="btn btn-outline-primary fw-semibold d-flex align-items-center justify-content-center" for="draftRollGstInc">Incl.</label>
                                    <input type="radio" class="btn-check" name="rolls[0][gst_mode]" id="draftRollGstExc" value="EXCLUDED" autocomplete="off" checked>
                                    <label class="btn btn-outline-primary fw-semibold d-flex align-items-center justify-content-center" for="draftRollGstExc">Excl.</label>
                                </div>
                            </div>
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-nowrap">Purchased Date</label>
                                <input type="date" class="form-control form-control-sm" name="rolls[0][purchased_date]" value="">
                            </div>
                            <div>
                                <label class="form-label small fw-semibold mb-1 text-nowrap">Expiry Date</label>
                                <input type="date" class="form-control form-control-sm" name="rolls[0][expiry_date]" value="">
                            </div>
                            <div class="d-flex justify-content-md-end">
                                <button type="submit" class="btn btn-primary fw-semibold px-3 text-nowrap" id="btnGenerateSaveRolls">
                                    <i class="bi bi-lightning-charge-fill me-1"></i>Generate &amp; Save
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
    .saved-variants-scroll {
        max-height: 360px;
        overflow: auto;
        border-top: 1px solid #dee2e6;
    }
    .saved-variants-scroll.is-expanded {
        max-height: none;
        overflow-y: visible;
    }
    .saved-variants-table {
        font-size: 12px;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .saved-variants-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f1f5f9;
        color: #1e293b;
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 6px 8px;
        white-space: nowrap;
        border-bottom: 2px solid #cbd5e1;
        border-right: 1px solid #e2e8f0;
    }
    .saved-variants-table tbody td {
        padding: 4px 8px;
        white-space: nowrap;
        vertical-align: middle;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
    }
    .saved-variants-table tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }
    .saved-variants-table tbody tr:hover {
        background-color: #eef2ff;
    }
    .saved-variants-table .btn-xs {
        padding: 1px 6px;
        font-size: 11px;
        line-height: 1.4;
    }
</style>

<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 id="saved-product-variants" style="scroll-margin-top: 6rem" class="mb-0 fw-bold fs-6"><i class="bi bi-list-ul me-2 text-primary"></i>Saved Product Variants</h5>
            <span class="badge bg-secondary" id="savedVariantsCountBadge"><?= count($items) ?> variants</span>
        </div>
        <div class="d-flex align-items-stretch gap-2 flex-wrap mw-100">
            <?php if ($items): ?>
                <div class="input-group flex-nowrap" style="width: 17rem; max-width: 100%;">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" id="savedVariantSearch" class="form-control rounded-end" placeholder="Filter item, VID, color, size..." aria-label="Filter saved product variants" autocomplete="off">
                </div>
                <button type="button" class="btn btn-outline-secondary" id="toggleSavedVariantsHeight" title="Collapse / Expand Saved Product Variants">
                    <i class="bi bi-arrows-collapse me-1"></i>Compact
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="saved-variants-scroll is-expanded" id="savedVariantsScroll">
        <table class="table table-hover align-middle saved-variants-table" id="savedVariantsTable">
            <thead>
                <tr>
                    <th class="text-center">Sl. No</th>
                    <th>Category</th>
                    <th>Item Name</th>
                    <th>Brand</th>
                    <th>Design</th>
                    <th>Color</th>
                    <th>Size</th>
                    <th>HSN</th>
                    <th class="text-end">Qty</th>
                    <th>Unit</th>
                    <th class="text-end">Purchase Rate</th>
                    <th class="text-end tp-rate-col">MRP Rate (Third-Party)</th>
                    <th class="text-end tp-rate-col">Sale Rate (Third-Party)</th>
                    <th class="text-end">Total Amount</th>
                    <th>Purchased Date</th>
                    <th>Expiry Date</th>
                    <th>QR / Stock</th>
                    <th>Image</th>
                    <th>QR Count</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$items): ?>
                    <tr><td colspan="20" class="text-center text-muted py-4">No products saved yet.</td></tr>
                <?php else:
                    $draftSubtotal = 0.0;
                    $draftTotalTaxes = 0.0;
                    $draftOverallTotal = 0.0;
                    foreach ($items as $idx => $item): ?>
                    <?php
                        $catParts = array_filter([
                            $item['category_name'] ?? '',
                            $item['subcategory_name'] ?? '',
                            $item['sub_subcategory_name'] ?? ''
                        ]);
                        $isFabricRollItem = strtoupper((string)($item['item_type'] ?? '')) === 'FABRIC_ROLL';
                        $isThirdPartyItem = strtoupper((string)($item['item_type'] ?? '')) === 'THIRD_PARTY';
                        $catLabel = $isFabricRollItem ? 'Fabric Roll' : ($catParts ? implode(' / ', $catParts) : '—');
                        $hierKey = strtolower(trim((string)($item['category_name'] ?? ''))) . '|' . strtolower(trim((string)($item['subcategory_name'] ?? ''))) . '|' . strtolower(trim((string)($item['sub_subcategory_name'] ?? '')));
                        $isCompItem = !$isFabricRollItem && (!empty($item['resolved_is_complementary']) || !empty($item['is_complementary']) || in_array($hierKey, $complementaryCatalogHierarchies ?? [], true));
                        $searchText = strtolower(trim(implode(' ', [
                            $item['item_name'] ?? '',
                            $item['brand_name'] ?? '',
                            $item['resolved_brand_name'] ?? '',
                            $item['design_name'] ?? '',
                            'vid ' . (int)$item['variant_id'],
                            $catLabel,
                            $item['color'] ?? '',
                            $item['size'] ?? '',
                            $item['hsn_code'] ?? '',
                            $item['batch_code'] ?? ''
                        ])));
                    ?>
                    <tr class="saved-variant-row" data-search="<?= e($searchText) ?>">
                        <td class="text-center text-muted fw-semibold font-monospace"><?= $idx + 1 ?></td>
                        <td title="<?= e($catLabel) ?>">
                            <?= e(mb_strimwidth($catLabel, 0, 28, '...')) ?>
                            <?php if ($isCompItem): ?>
                                <div class="mt-1"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-gift-fill me-1"></i>Complementary</span></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong class="text-dark"><?= e($item['item_name']) ?></strong>
                            <span class="badge bg-secondary-subtle text-secondary border font-monospace ms-1">VID: #<?= (int)$item['variant_id'] ?></span>
                        </td>
                        <td><?= e(($item['resolved_brand_name'] ?? '') ?: (($item['brand_name'] ?? '') ?: '—')) ?></td>
                        <td><?= e(($item['design_name'] ?? '') ?: ((!empty($item['design']) ? $item['design'] : (!empty($item['pattern']) ? $item['pattern'] : '—')))) ?></td>
                        <td><?= e($item['color'] ?: '—') ?></td>
                        <td><?= e($item['size'] ?: '—') ?></td>
                        <td class="font-monospace"><?= e($item['hsn_code'] ?: '—') ?></td>
                        <td class="text-end font-monospace fw-semibold"><?= preg_replace('/\.00$/', '', number_format((float)$item['quantity'], 2)) ?></td>
                        <td><?= e($item['unit'] ?: 'PCS') ?></td>
                        <td class="text-end font-monospace"><?= preg_replace('/\.00$/', '', formatCurrency((float)((float)$item['unit_price']))) ?></td>
                        <td class="text-end font-monospace text-success fw-semibold tp-rate-col"><?= $isThirdPartyItem ? preg_replace('/\.00$/', '', formatCurrency((float)$item['mrp'])) : '—' ?></td>
                        <td class="text-end font-monospace text-success fw-semibold tp-rate-col"><?= $isThirdPartyItem ? preg_replace('/\.00$/', '', formatCurrency((float)$item['selling_price'])) : '—' ?></td>
                        <?php
                            $itemQty = (float)($item['quantity'] ?? 0);
                            $itemRate = (float)($item['unit_price'] ?? 0);
                            $itemGstRate = strtoupper((string)($item['gst_type'] ?? 'BOTH')) === 'EXEMPTED' ? 0.0 : (float)($item['gst_rate'] ?? 0);
                            $itemGstMode = strtoupper((string)($item['gst_mode'] ?? 'EXCLUDED'));
                            $baseLine = $itemQty * $itemRate;
                            if ($itemGstMode === 'INCLUDED' && $itemGstRate > 0) {
                                $lineTaxable = $baseLine / (1 + ($itemGstRate / 100));
                                $lineTax = $baseLine - $lineTaxable;
                                $lineTotal = $baseLine;
                            } else {
                                $lineTaxable = $baseLine;
                                $lineTax = $baseLine * ($itemGstRate / 100);
                                $lineTotal = $lineTaxable + $lineTax;
                            }
                            $draftSubtotal += $lineTaxable;
                            $draftTotalTaxes += $lineTax;
                            $draftOverallTotal += $lineTotal;
                        ?>
                        <td class="text-end font-monospace fw-bold"><?= preg_replace('/\.00$/', '', formatCurrency($lineTotal)) ?></td>
                        <td class="small text-nowrap"><?= !empty($item['purchased_date']) ? e(formatDate($item['purchased_date'])) : '—' ?></td>
                        <td class="small text-nowrap"><?= !empty($item['expiry_date']) ? e(formatDate($item['expiry_date'])) : '—' ?></td>
                        <td>
                            <?php if (!empty($item['qr_generation_id'])): ?>
                                <span class="qr-status-badge-<?= (int)$item['qr_generation_id'] ?>"><?php if (!empty($item['stock_added'])): ?><span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Stocked</span><?php else: ?><span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Not stocked</span><?php endif; ?></span>
                            <?php else: ?><span class="badge bg-secondary">No QR</span><?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1 js-item-image-cell" data-item-id="<?= (int)$item['id'] ?>">
                                <?php if (!empty($item['item_image_url'])): ?>
                                    <a href="<?= e($item['item_image_url']) ?>" target="_blank" rel="noopener noreferrer" title="View uploaded image">
                                        <img src="<?= e($item['item_image_url']) ?>" alt="Item" style="width:32px;height:32px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;">
                                    </a>
                                <?php endif; ?>
                                <?php if (!$viewOnly): ?>
                                    <label class="btn btn-xs btn-outline-secondary mb-0 py-0 px-1" style="font-size:11px;cursor:pointer;" title="Upload / Change Image (Auto AVIF)">
                                        <i class="bi bi-image"></i>
                                        <input type="file" accept=".jpg,.jpeg,.png,.webp,.avif" class="d-none js-mapping-item-image-input" data-upload-url="<?= url('purchases/mapping/draft/item/' . (int)$item['id'] . '/upload-image') ?>">
                                    </label>
                                <?php elseif (empty($item['item_image_url'])): ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if (!empty($item['qr_generation_id'])):
                                $qrBatchCnt = max(1, count($qrItemMap[(int)$item['qr_generation_id']] ?? []));
                            ?>
                                <input type="text"
                                       inputmode="numeric"
                                       class="form-control form-control-sm text-center qr-print-count-input"
                                       data-generation-id="<?= (int)$item['qr_generation_id'] ?>"
                                       value="<?= $qrBatchCnt ?>"
                                       style="width: 68px;"
                                       title="Customize QR label print count">
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($viewOnly): ?>
                                <?php if (!empty($item['qr_generation_id'])): ?>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-xs btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalQrBatch_<?= (int)$item['qr_generation_id'] ?>" title="View QR &amp; Stock History">
                                            <i class="bi bi-eye me-1"></i>View QR
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary btn-print-tsc-batch" data-generation-id="<?= (int)$item['qr_generation_id'] ?>" title="Print Labels">
                                            <i class="bi bi-printer"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">View only</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if (empty($item['qr_generation_id'])): ?>
                                <?php if ($bill['status'] === 'MOVED'): ?>
                                    <form method="POST" action="<?= url('purchases/mapping/draft/item/' . (int)$item['id'] . '/generate-qr') ?>" class="d-inline-flex align-items-center gap-1">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="mapping_bill_id" value="<?= $mappingBillId ?>">
                                        <button class="btn btn-xs btn-outline-info" type="submit"><i class="bi bi-qr-code me-1"></i>Generate QR</button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-xs btn-outline-secondary" type="button" disabled title="Move to Purchase first to generate QR"><i class="bi bi-lock me-1"></i>Generate QR</button>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-xs btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalQrBatch_<?= (int)$item['qr_generation_id'] ?>" title="View QR in this panel">
                                        <i class="bi bi-eye me-1"></i>View QR
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-print-tsc-batch" data-generation-id="<?= (int)$item['qr_generation_id'] ?>" title="Print Labels">
                                        <i class="bi bi-printer"></i>
                                    </button>
                                </div>
                                <?php endif; ?>
                                <?php if (empty($item['stock_added']) && hasPermission('production_purchase_mapping', 'edit')): ?>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-primary btn-edit-saved-item"
                                            title="Edit saved variant"
                                            data-id="<?= (int)$item['id'] ?>"
                                            data-item-type="<?= e(strtoupper((string)($item['item_type'] ?? ''))) ?>"
                                            data-name="<?= e($item['item_name']) ?>"
                                            data-brand="<?= e(($item['resolved_brand_name'] ?? '') ?: ($item['brand_name'] ?? '')) ?>"
                                            data-color="<?= e($item['color'] ?? '') ?>"
                                            data-size="<?= e($item['size'] ?? '') ?>"
                                            data-hsn="<?= e($item['hsn_code'] ?? '') ?>"
                                            data-unit="<?= e($item['unit'] ?: 'Pieces') ?>"
                                            data-qty="<?= e((string)(float)$item['quantity']) ?>"
                                            data-rate="<?= e((string)(float)$item['unit_price']) ?>"
                                            data-mrp="<?= e((string)(float)$item['mrp']) ?>"
                                            data-selling="<?= e((string)(float)$item['selling_price']) ?>"
                                            data-gst-type="<?= e($item['gst_type'] ?? 'BOTH') ?>"
                                            data-gst-rate="<?= e((string)(float)($item['gst_rate'] ?? 5)) ?>"
                                            data-gst-mode="<?= e($item['gst_mode'] ?? 'EXCLUDED') ?>"
                                            data-purchased-date="<?= e(!empty($item['purchased_date']) ? substr((string)$item['purchased_date'], 0, 10) : (!empty($item['invoice_date']) ? substr((string)$item['invoice_date'], 0, 10) : '')) ?>"
                                            data-expiry-date="<?= e(!empty($item['expiry_date']) ? substr((string)$item['expiry_date'], 0, 10) : '') ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                <?php endif; ?>
                                <?php if (empty($item['stock_added']) && hasPermission('production_purchase_mapping', 'delete')): ?>
                                    <form method="POST" action="<?= url('purchases/mapping/draft/item/' . (int)$item['id'] . '/delete') ?>" class="d-inline js-draft-confirm-form" data-confirm-title="Delete Saved Product" data-confirm-msg="Delete this product and its unposted QR batch? This cannot be undone." data-confirm-btn="Yes, Delete" data-confirm-class="btn-danger">
                                        <?= CSRF::field() ?>
                                        <button class="btn btn-xs btn-outline-danger" type="submit" title="Delete product from mapping invoice">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="bg-light-subtle border-top px-4 py-3">
        <div class="d-flex flex-column align-items-end gap-1">
            <div class="d-flex justify-content-end align-items-center gap-4">
                <span class="small fw-semibold text-muted">Subtotal</span>
                <span class="fw-semibold text-dark font-monospace text-end" style="min-width: 110px;" id="draftSavedSubtotalAmount"><?= preg_replace('/\.00$/', '', formatCurrency($draftSubtotal ?? 0)) ?></span>
            </div>
            <div class="d-flex justify-content-end align-items-center gap-4">
                <span class="small fw-semibold text-muted">Total Taxes</span>
                <span class="fw-semibold text-dark font-monospace text-end" style="min-width: 110px;" id="draftSavedTaxAmount"><?= preg_replace('/\.00$/', '', formatCurrency($draftTotalTaxes ?? 0)) ?></span>
            </div>
            <div class="d-flex justify-content-end align-items-center gap-4 pt-1 border-top">
                <span class="fw-bold text-dark">Overall Total</span>
                <span class="fs-5 fw-bold text-success font-monospace text-end" style="min-width: 110px;" id="draftSavedTotalAmount"><?= preg_replace('/\.00$/', '', formatCurrency($draftOverallTotal ?? 0)) ?></span>
            </div>
        </div>
    </div>
</div>
<!-- Edit Saved Variant Modal -->
<div class="modal fade" id="editSavedVariantModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <form method="POST" action="" id="editSavedVariantForm" class="modal-content border-0 shadow-lg rounded-3">
            <?= CSRF::field() ?>
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Saved Variant: <span id="editVarTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Row 1 -->
                <div class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Brand</label>
                        <input type="text" name="brand_name" id="editVarBrand" class="form-control form-control-sm text-uppercase" placeholder="e.g. GRM...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Color</label>
                        <input type="text" name="color" id="editVarColor" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Size</label>
                        <input type="text" name="size" id="editVarSize" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-1" style="min-width: 90px;">
                        <label class="form-label small fw-semibold mb-1">Qty <span class="text-danger">*</span></label>
                        <input type="text" inputmode="decimal" name="quantity" id="editVarQty" class="form-control form-control-sm attr-num-decimal" required>
                    </div>
                    <div class="col-md">
                        <label class="form-label small fw-semibold mb-1">Purchase Rate <span class="text-danger">*</span></label>
                        <input type="text" inputmode="decimal" name="unit_price" id="editVarRate" class="form-control form-control-sm attr-num-decimal" required>
                    </div>
                    <div class="col-md edit-var-third-party-pricing">
                        <label class="form-label small fw-semibold mb-1">MRP (₹)</label>
                        <input type="text" inputmode="decimal" name="mrp" id="editVarMrp" class="form-control form-control-sm attr-num-decimal">
                    </div>
                    <div class="col-md edit-var-third-party-pricing">
                        <label class="form-label small fw-semibold mb-1">Selling Price (₹)</label>
                        <input type="text" inputmode="decimal" name="selling_price" id="editVarSelling" class="form-control form-control-sm attr-num-decimal">
                    </div>
                </div>

                <!-- Row 2 (same style as Image 2) -->
                <div class="row g-2 align-items-end mt-2 flex-md-nowrap">
                    <div class="col-6 col-md" style="min-width: 115px;">
                        <label class="form-label small fw-semibold mb-1 text-nowrap">Unit</label>
                        <select name="unit" id="editVarUnit" class="form-select form-select-sm gen-unit-select">
                            <option value="Kilograms">Kilograms</option>
                            <option value="Pieces" selected>Pieces</option>
                            <option value="Metres">Metres</option>
                            <option value="Litres">Litres</option>
                            <option value="Boxes">Boxes</option>
                            <option value="Packs">Packs</option>
                            <option value="Pairs">Pairs</option>
                            <option value="Sets">Sets</option>
                            <option value="Bundles">Bundles</option>
                            <option value="Other">Other</option>
                        </select>
                        <input type="text" id="editVarCustomUnit" class="form-control form-control-sm mt-1 d-none gen-custom-unit" placeholder="Custom unit...">
                    </div>
                    <div class="col-6 col-md" style="min-width: 145px;">
                        <label class="form-label small fw-semibold mb-1 text-nowrap">HSN Code</label>
                        <div class="input-group">
                            <input type="text" name="hsn_code" id="editVarHsn" class="form-control form-control-sm gen-hsn font-monospace" placeholder="Type or select HSN" maxlength="20" autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary btn-hsn-dropdown-toggle" title="Browse all HSN codes" tabindex="-1" style="border: 2px solid var(--border); border-left: 0; background: #fff;">
                                <i class="bi bi-chevron-down"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-6 col-md" style="min-width: 155px;">
                        <label class="form-label small fw-semibold mb-1 text-nowrap">GST Type</label>
                        <select name="gst_type" id="editVarGstType" class="form-select form-select-sm">
                            <option value="EXEMPTED">Exempted</option>
                            <option value="BOTH" selected>Both (CGST and SGST)</option>
                            <option value="SGST">SGST</option>
                            <option value="CGST">CGST</option>
                            <option value="IGST">IGST</option>
                        </select>
                    </div>
                    <div class="col-6 col-md" style="min-width: 195px;">
                        <label class="form-label small fw-semibold mb-1 text-nowrap d-block">GST % <span id="editVarGstSplitPreview" class="text-primary fw-normal" style="font-size:0.68rem;">(CGST 2.50% + SGST 2.50%)</span></label>
                        <input type="text" inputmode="decimal" name="gst_rate" id="editVarGstRate" class="form-control form-control-sm attr-num-decimal" value="5">
                    </div>
                    <div class="col-6 col-md-auto" style="min-width: 115px;">
                        <label class="form-label small fw-semibold mb-1 text-nowrap">GST Mode</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="gst_mode" id="editVarGstInc" value="INCLUDED" autocomplete="off">
                            <label class="btn btn-outline-primary fw-semibold" for="editVarGstInc">Incl.</label>
                            <input type="radio" class="btn-check" name="gst_mode" id="editVarGstExc" value="EXCLUDED" autocomplete="off" checked>
                            <label class="btn btn-outline-primary fw-semibold" for="editVarGstExc">Excl.</label>
                        </div>
                    </div>
                    <div class="col-6 col-md" style="min-width: 135px;">
                        <label class="form-label small fw-semibold mb-1 text-nowrap">Purchased Date</label>
                        <input type="date" name="purchased_date" id="editVarPurchasedDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md" style="min-width: 135px;">
                        <label class="form-label small fw-semibold mb-1 text-nowrap">Expiry Date</label>
                        <input type="date" name="expiry_date" id="editVarExpiryDate" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="col-12 d-none mt-2" id="editVarPriceError">
                    <div class="alert alert-danger py-1.5 px-2.5 small mb-0">MRP cannot be less than Selling Price.</div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-semibold px-4"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Draft Header Modal -->
<div class="modal fade" id="modalEditDraftHeader" tabindex="-1" aria-labelledby="modalEditDraftHeaderLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0 rounded-3">
            <form method="POST" action="<?= url('purchases/mapping/draft/' . $mappingBillId . '/update') ?>">
                <?= CSRF::field() ?>
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold fs-6" id="modalEditDraftHeaderLabel">
                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Invoice Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Supplier / Vendor <span class="text-danger">*</span></label>
                        <select name="seller_id" class="form-select" required>
                            <option value="">-- Select Supplier --</option>
                            <?php foreach ($sellers ?? [] as $s): ?>
                                <option value="<?= (int)$s['id'] ?>" <?= ((int)$s['id'] === (int)$bill['seller_id']) ? 'selected' : '' ?>>
                                    <?= e($s['company'] ? ($s['company'] . ' (' . $s['name'] . ')') : $s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Supplier Invoice Number</label>
                        <input type="text" name="invoice_number" class="form-control font-monospace" value="<?= e($bill['invoice_number']) ?>" placeholder="Optional — e.g. INV-2026-001">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Invoice Date <span class="text-danger">*</span></label>
                        <input type="date" name="invoice_date" class="form-control" value="<?= e(!empty($bill['invoice_date']) ? $bill['invoice_date'] : date('Y-m-d', strtotime($bill['created_at'] ?? 'now'))) ?>" required>
                    </div>

                    <?php if (!empty($concerns) && count($concerns) > 1): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Concern</label>
                            <select name="concern_id" class="form-select">
                                <?php foreach ($concerns as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= ((int)$c['id'] === (int)($bill['concern_id'] ?? 1)) ? 'selected' : '' ?>>
                                        <?= e($c['name']) ?> (<?= e($c['code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modern UI Alert Modal (replaces native browser showDraftModernAlert()) -->
<div class="modal fade" id="draftModernAlertModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-body p-4 text-center">
                <div id="draftModernAlertIconWrap" class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 56px; height: 56px; background: #fef3c7; color: #d97706;">
                    <i id="draftModernAlertIcon" class="bi bi-exclamation-triangle-fill fs-3"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2" id="draftModernAlertTitle">Notice</h5>
                <p class="text-secondary small mb-3" id="draftModernAlertMsg"></p>
                <button type="button" class="btn btn-primary px-4 rounded-pill fw-semibold" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<script>
window.showDraftModernAlert = function (message, title = 'Notice', type = 'warning') {
    const modalEl = document.getElementById('draftModernAlertModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;
    const msgStr = String(message ?? '');
    if (type === 'warning' && msgStr.startsWith('Success:')) type = 'success';
    else if (type === 'warning' && (msgStr.startsWith('Error:') || msgStr.startsWith('Server error:'))) type = 'danger';
    const styles = {
        success: { bg: '#dcfce7', color: '#16a34a', icon: 'bi bi-check-circle-fill fs-3', title: 'Success' },
        danger:  { bg: '#fee2e2', color: '#dc2626', icon: 'bi bi-x-circle-fill fs-3', title: 'Error' },
        warning: { bg: '#fef3c7', color: '#d97706', icon: 'bi bi-exclamation-triangle-fill fs-3', title: title },
    };
    const st = styles[type] || styles.warning;
    const iconWrap = document.getElementById('draftModernAlertIconWrap');
    const iconEl = document.getElementById('draftModernAlertIcon');
    const titleEl = document.getElementById('draftModernAlertTitle');
    const msgEl = document.getElementById('draftModernAlertMsg');
    const okBtn = modalEl.querySelector('button[data-bs-dismiss="modal"]');
    if (iconWrap) { iconWrap.style.background = st.bg; iconWrap.style.color = st.color; }
    if (iconEl) iconEl.className = st.icon;
    if (titleEl) titleEl.textContent = st.title;
    if (msgEl) msgEl.textContent = msgStr;
    if (okBtn) {
        okBtn.className = (type === 'success')
            ? 'btn btn-success px-4 rounded-pill fw-semibold'
            : 'btn btn-primary px-4 rounded-pill fw-semibold';
    }
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
};

window.showDraftSuccessAndRefresh = function (message, targetUrl = null, delayMs = 1200) {
    const modalEl = document.getElementById('draftModernAlertModal');
    let navigated = false;
    const doRefresh = () => {
        if (navigated) return;
        navigated = true;
        if (targetUrl) {
            window.location.href = targetUrl;
        } else {
            window.location.reload();
        }
    };
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', doRefresh, { once: true });
    }
    window.showDraftModernAlert(message, 'Success', 'success');
    window.setTimeout(doRefresh, delayMs);
};

window.showDraftModernConfirm = function (title, message, onConfirm, confirmText = 'Confirm', btnClass = 'btn-primary') {
    if (typeof window.showModernConfirm === 'function') {
        const isDelete = btnClass === 'btn-danger';
        const iconClass = isDelete
            ? 'bi bi-trash3-fill text-danger'
            : (btnClass === 'btn-success'
                ? 'bi bi-box-arrow-in-right text-success'
                : 'bi bi-question-circle-fill text-primary');
        window.showModernConfirm({
            title: title,
            message: message,
            isDelete: isDelete,
            isSuccess: btnClass === 'btn-success',
            btnText: confirmText,
            confirmText: confirmText,
            btnClass: btnClass,
            iconClass: iconClass,
            btnIconClass: btnClass === 'btn-success' ? 'bi bi-box-arrow-in-right' : 'bi bi-check2-circle',
            onConfirm: onConfirm
        });
    } else {
        onConfirm();
    }
};

window.syncInvoiceDetailsToMoveForm = function (moveForm) {
    if (!moveForm) return true;
    const sellerSel = document.getElementById('mappingSellerSelect');
    const invInput = document.getElementById('mappingInvoiceNumber');
    const dateInput = document.getElementById('mappingInvoiceDate');
    const concernSel = document.getElementById('adminTargetConcernSelect');

    if (sellerSel && !sellerSel.disabled) {
        if (!sellerSel.value) {
            sellerSel.classList.add('is-invalid');
            sellerSel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            sellerSel.focus();
            if (typeof window.showDraftModernAlert === 'function') {
                window.showDraftModernAlert('Please select a Supplier / Person in Supplier Invoice Details before moving to Purchase.');
            }
            return false;
        }
        sellerSel.classList.remove('is-invalid');
    }
    if (dateInput && !dateInput.readOnly && !dateInput.value) {
        dateInput.classList.add('is-invalid');
        dateInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        dateInput.focus();
        if (typeof window.showDraftModernAlert === 'function') {
            window.showDraftModernAlert('Please select a valid Invoice Date in Supplier Invoice Details.');
        }
        return false;
    }
    if (invInput && invInput.classList.contains('is-invalid')) {
        invInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        invInput.focus();
        if (typeof window.showDraftModernAlert === 'function') {
            window.showDraftModernAlert('This supplier invoice already exists in QR Generation. Open the existing QR invoice or enter a different number.');
        }
        return false;
    }

    const fields = {
        seller_id: sellerSel ? sellerSel.value : '',
        invoice_number: invInput ? invInput.value.trim() : '',
        invoice_date: dateInput ? dateInput.value : '',
        concern_id: concernSel ? concernSel.value : ''
    };
    Object.entries(fields).forEach(([name, val]) => {
        if (val === '' && name === 'concern_id') return;
        let inp = moveForm.querySelector('input[type="hidden"][name="' + name + '"]');
        if (!inp) {
            inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = name;
            moveForm.appendChild(inp);
        }
        inp.value = val;
    });
    return true;
};

document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form.classList && form.classList.contains('js-move-to-purchase-form')) {
        if (!window.syncInvoiceDetailsToMoveForm(form)) {
            e.preventDefault();
            e.stopImmediatePropagation();
            return;
        }
    }
    if (!form.classList || !form.classList.contains('js-draft-confirm-form')) return;
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    const isSavedItemDelete = /\/purchases\/mapping\/draft\/item\/\d+\/delete\/?$/.test(form.action || '');
    window.showDraftModernConfirm(
        form.dataset.confirmTitle || 'Please Confirm',
        form.dataset.confirmMsg || 'Are you sure?',
        function () {
            if (isSavedItemDelete) {
                const row = form.closest('tr.saved-variant-row');
                const btn = form.querySelector('button[type="submit"]');
                if (btn) btn.disabled = true;
                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: new FormData(form)
                })
                .then(window.parseJsonResponseSafe)
                .then(function (data) {
                    if (data && data.success) {
                        if (Array.isArray(data.items) && typeof window.renderSavedVariantsTable === 'function') {
                            window.renderSavedVariantsTable(data.items);
                        } else {
                            if (row) row.remove();
                            if (typeof window.reindexSavedVariantsTable === 'function') {
                                window.reindexSavedVariantsTable();
                            }
                        }
                    } else {
                        if (btn) btn.disabled = false;
                        window.showDraftModernAlert('Error: ' + (data?.message || 'Could not delete mapped product.'));
                    }
                })
                .catch(function (err) {
                    if (btn) btn.disabled = false;
                    window.showDraftModernAlert('Server error: ' + (err?.message || 'Unable to delete product.'));
                });
                return;
            }
            form.dataset.confirmed = '1';
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.submit();
        },
        form.dataset.confirmBtn || 'Confirm',
        form.dataset.confirmClass || 'btn-primary'
    );
}, true);
</script>

<script>
window.reindexSavedVariantsTable = function () {
    const tbody = document.querySelector('#savedVariantsTable tbody');
    const countBadge = document.getElementById('savedVariantsCountBadge');
    const searchInput = document.getElementById('savedVariantSearch');
    if (!tbody) return;
    const rows = Array.from(tbody.querySelectorAll('tr.saved-variant-row'));
    if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="15" class="text-center text-muted py-4">No products saved yet.</td></tr>';
        if (countBadge) countBadge.textContent = '0 variants';
        return;
    }
    const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
    let visible = 0;
    rows.forEach(function (row, idx) {
        const slCell = row.querySelector('td:first-child');
        if (slCell) slCell.textContent = String(idx + 1);
        const match = !q || (row.dataset.search || '').includes(q);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    if (countBadge) {
        countBadge.textContent = q ? `${visible} / ${rows.length} variants` : `${rows.length} variants`;
    }
};

window.__isMovedToPurchase = <?= $bill['status'] === 'MOVED' ? 'true' : 'false' ?>;

(function () {
    const docInput = document.getElementById('purchaseDocuments');
    const headerForm = document.getElementById('mappingInvoiceHeaderForm');
    const draftId = <?= (int)($mappingBillId ?? 0) ?>;
    if (docInput && headerForm && draftId > 0 && <?= empty($viewOnly) ? 'true' : 'false' ?>) {
        docInput.addEventListener('change', function () {
            if (!docInput.files || docInput.files.length === 0) return;
            const fd = new FormData(headerForm);
            fetch(headerForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            }).then(function (res) {
                if (res.ok) {
                    window.location.reload();
                }
            }).catch(function () {});
        });
    }
})();

window.autoMoveMappingToPurchase = function (draftId, latestItems) {
    if (!draftId || draftId <= 0 || <?= !empty($viewOnly) ? 'true' : 'false' ?>) {
        return Promise.resolve(false);
    }
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const fd = new FormData();
    if (csrfToken) fd.append('_token', csrfToken);
    const sellerSel = document.getElementById('mappingSellerSelect');
    const invInput = document.getElementById('mappingInvoiceNumber');
    const dateInput = document.getElementById('mappingInvoiceDate');
    const concernSel = document.getElementById('adminTargetConcernSelect');
    if (sellerSel && sellerSel.value) fd.append('seller_id', sellerSel.value);
    if (invInput) fd.append('invoice_number', (invInput.value || '').trim());
    if (dateInput && dateInput.value) fd.append('invoice_date', dateInput.value);
    if (concernSel && concernSel.value) fd.append('concern_id', concernSel.value);

    return fetch('<?= url('purchases/mapping/draft/') ?>' + draftId + '/move', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: fd
    })
    .then(window.parseJsonResponseSafe)
    .then(function (moveData) {
        if (!moveData || !moveData.success) return false;
        window.__isMovedToPurchase = true;
        document.querySelectorAll('.js-move-to-purchase-form').forEach(function (mForm) {
            const box = mForm.parentElement;
            if (box) {
                const badge = document.createElement('div');
                badge.className = 'alert alert-success py-2 px-3 mb-0 text-center small fw-semibold';
                badge.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Moved to Purchase';
                mForm.replaceWith(badge);
            }
        });
        document.querySelectorAll('form[action$="/generate-all-qr"]').forEach(function (gForm) {
            gForm.action = '<?= url('purchases/mapping/draft/') ?>' + draftId + '/generate-all-qr';
            const btn = gForm.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-outline-info');
                btn.innerHTML = '<i class="bi bi-qr-code me-1"></i>Generate All QRs';
            }
            const card = gForm.closest('.opacity-75');
            if (card) card.classList.remove('opacity-75');
        });
        if (Array.isArray(latestItems) && typeof window.renderSavedVariantsTable === 'function') {
            window.renderSavedVariantsTable(latestItems);
        }
        return true;
    })
    .catch(function () { return false; });
};

window.renderSavedVariantsTable = function (items) {
    const tbody = document.querySelector('#savedVariantsTable tbody');
    if (!tbody) return;
    if (!Array.isArray(items) || items.length === 0) {
        tbody.innerHTML = '';
        window.reindexSavedVariantsTable();
        return;
    }
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[ch]);
    const fmtMoney = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const canEdit = <?= (!$viewOnly && hasPermission('production_purchase_mapping', 'edit')) ? 'true' : 'false' ?>;
    const canDelete = <?= (!$viewOnly && hasPermission('production_purchase_mapping', 'delete')) ? 'true' : 'false' ?>;
    const canUploadImages = <?= $viewOnly ? 'false' : 'true' ?>;
    const isMoved = Boolean(window.__isMovedToPurchase);
    const draftId = Number(window.__currentMappingBillId || <?= (int)$mappingBillId ?>);

    tbody.innerHTML = items.map(function (item, idx) {
        const catParts = [item.category_name, item.subcategory_name, item.sub_subcategory_name].filter(Boolean);
        const isRoll = String(item.item_type || '').toUpperCase() === 'FABRIC_ROLL';
        const catLabel = isRoll ? 'Fabric Roll' : (catParts.length ? catParts.join(' / ') : '—');
        const catShort = catLabel.length > 28 ? (catLabel.slice(0, 25) + '...') : catLabel;
        const isComp = !isRoll && Number(item.resolved_is_complementary || item.is_complementary || 0) === 1;
        const brandVal = item.resolved_brand_name || item.brand_name || '';
        const vid = Number(item.variant_id || 0);
        const qgId = Number(item.qr_generation_id || 0);
        const stockAdded = Number(item.stock_added || 0) === 1;
        const isThirdParty = String(item.item_type || '').toUpperCase() === 'THIRD_PARTY';
        const quantity = Number(item.quantity || 0);
        const purchaseRate = Number(item.unit_price || 0);
        const gstRate = String(item.gst_type || '').toUpperCase() === 'EXEMPTED' ? 0 : Number(item.gst_rate || 0);
        const gstMode = String(item.gst_mode || '').toUpperCase();
        const baseAmount = quantity * purchaseRate;
        const totalAmount = gstMode === 'INCLUDED' && gstRate > 0
            ? baseAmount
            : baseAmount + (baseAmount * gstRate / 100);
        const design = item.design_name || item.design || item.pattern || '';
        const searchStr = [
            item.item_name || '', brandVal, 'vid ' + vid, catLabel,
            item.color || '', item.size || '', item.hsn_code || '', item.batch_code || ''
        ].join(' ').trim().toLowerCase();

        const qrBadge = qgId > 0
            ? `<span class="qr-status-badge-${qgId}">${stockAdded ? '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Stocked</span>' : '<span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Not stocked</span>'}</span>`
            : '<span class="badge bg-secondary">No QR</span>';

        const qrActionHtml = qgId > 0
            ? `<div class="btn-group btn-group-sm"><button type="button" class="btn btn-xs btn-outline-dark" data-bs-toggle="modal" data-bs-target="#modalQrBatch_${qgId}" title="View QR in this panel"><i class="bi bi-eye me-1"></i>View QR</button><button type="button" class="btn btn-xs btn-outline-secondary btn-print-tsc-batch" data-generation-id="${qgId}" title="Print Labels"><i class="bi bi-printer"></i></button></div>`
            : (isMoved
                ? `<form method="POST" action="<?= url('purchases/mapping/draft/item/') ?>${Number(item.id)}/generate-qr" class="d-inline"><input type="hidden" name="_csrf_token" value="${esc(csrfToken)}"><input type="hidden" name="mapping_bill_id" value="${draftId}"><button class="btn btn-xs btn-outline-info" type="submit"><i class="bi bi-qr-code me-1"></i>Generate QR</button></form>`
                : '<button class="btn btn-xs btn-outline-secondary" type="button" disabled title="Move to Purchase first to generate QR"><i class="bi bi-lock me-1"></i>Generate QR</button>');

        const editBtnHtml = (canEdit && !stockAdded)
            ? `<button type="button" class="btn btn-xs btn-outline-primary btn-edit-saved-item" title="Edit saved variant" data-id="${Number(item.id)}" data-item-type="${esc(item.item_type || '')}" data-name="${esc(item.item_name)}" data-brand="${esc(brandVal)}" data-color="${esc(item.color || '')}" data-size="${esc(item.size || '')}" data-hsn="${esc(item.hsn_code || '')}" data-unit="${esc(item.unit || 'Pieces')}" data-qty="${Number(item.quantity || 0)}" data-rate="${Number(item.unit_price || 0)}" data-mrp="${Number(item.mrp || 0)}" data-selling="${Number(item.selling_price || 0)}" data-gst-type="${esc(item.gst_type || 'BOTH')}" data-gst-rate="${Number(item.gst_rate ?? 5)}" data-gst-mode="${esc(item.gst_mode || 'EXCLUDED')}" data-purchased-date="${esc(String(item.purchased_date || item.invoice_date || '').slice(0, 10))}" data-expiry-date="${esc(String(item.expiry_date || '').slice(0, 10))}"><i class="bi bi-pencil"></i></button>`
            : '';

        const delBtnHtml = (canDelete && !stockAdded)
            ? `<form method="POST" action="<?= url('purchases/mapping/draft/item/') ?>${Number(item.id)}/delete" class="d-inline js-draft-confirm-form" data-confirm-title="Delete Saved Product" data-confirm-msg="Delete this product and its unposted QR batch? This cannot be undone." data-confirm-btn="Yes, Delete" data-confirm-class="btn-danger"><input type="hidden" name="_csrf_token" value="${esc(csrfToken)}"><button class="btn btn-xs btn-outline-danger" type="submit" title="Delete product from mapping invoice"><i class="bi bi-trash"></i></button></form>`
            : '';
        const imageUrl = String(item.item_image_url || '');
        const imageHtml = `<div class="d-flex align-items-center gap-1 js-item-image-cell" data-item-id="${Number(item.id)}">
            ${imageUrl ? `<a href="${esc(imageUrl)}" target="_blank" rel="noopener noreferrer" title="View uploaded image"><img src="${esc(imageUrl)}" alt="Item" style="width:32px;height:32px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;"></a>` : ''}
            ${canUploadImages ? `<label class="btn btn-xs btn-outline-secondary mb-0 py-0 px-1" style="font-size:11px;cursor:pointer;" title="Upload / Change Image (Auto AVIF)"><i class="bi bi-image"></i><input type="file" accept=".jpg,.jpeg,.png,.webp,.avif" class="d-none js-mapping-item-image-input" data-upload-url="<?= url('purchases/mapping/draft/item/') ?>${Number(item.id)}/upload-image"></label>` : (!imageUrl ? '<span class="text-muted small">—</span>' : '')}
        </div>`;

        return `<tr class="saved-variant-row" data-search="${esc(searchStr)}">
            <td class="text-center text-muted fw-semibold font-monospace">${idx + 1}</td>
            <td title="${esc(catLabel)}">${esc(catShort)}${isComp ? '<div class="mt-1"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-gift-fill me-1"></i>Complementary</span></div>' : ''}</td>
            <td><strong class="text-dark">${esc(item.item_name)}</strong> <span class="badge bg-secondary-subtle text-secondary border font-monospace ms-1">VID: #${vid}</span></td>
            <td>${esc(brandVal || '—')}</td>
            <td>${esc(design || '—')}</td>
            <td>${esc(item.color || '—')}</td>
            <td>${esc(item.size || '—')}</td>
            <td class="font-monospace">${esc(item.hsn_code || '—')}</td>
            <td class="text-end font-monospace fw-semibold">${quantity.toFixed(2).replace(/\.00$/, '')}</td>
            <td>${esc(item.unit || 'PCS')}</td>
            <td class="text-end font-monospace">${fmtMoney(baseAmount)}</td>
            <td class="text-end font-monospace text-success fw-semibold tp-rate-col">${isThirdParty ? fmtMoney(item.mrp) : '—'}</td>
            <td class="text-end font-monospace text-success fw-semibold tp-rate-col">${isThirdParty ? fmtMoney(item.selling_price) : '—'}</td>
            <td class="text-end font-monospace fw-bold">${fmtMoney(totalAmount)}</td>
            <td class="small text-nowrap">${item.purchased_date ? esc(item.purchased_date) : '—'}</td>
            <td class="small text-nowrap">${item.expiry_date ? esc(item.expiry_date) : '—'}</td>
            <td>${qrBadge}</td>
            <td>${imageHtml}</td>
            <td>${qgId > 0 ? `<input type="text" inputmode="numeric" class="form-control form-control-sm text-center qr-print-count-input" data-generation-id="${qgId}" value="1" style="width: 68px;" title="Customize QR label print count">` : '<span class="text-muted small">—</span>'}</td>
            <td class="text-end">${qrActionHtml} ${editBtnHtml} ${delBtnHtml}</td>
        </tr>`;
    }).join('');

    window.reindexSavedVariantsTable();
};

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('savedVariantSearch');
    const scrollBox = document.getElementById('savedVariantsScroll');
    const toggleBtn = document.getElementById('toggleSavedVariantsHeight');

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            window.reindexSavedVariantsTable();
        });
    }

    if (toggleBtn && scrollBox) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = scrollBox.classList.toggle('d-none');
            if (!isHidden) scrollBox.classList.add('is-expanded');
            toggleBtn.innerHTML = isHidden
                ? '<i class="bi bi-arrows-expand me-1"></i>Expand'
                : '<i class="bi bi-arrows-collapse me-1"></i>Compact';
        });
    }

    const toggleSupplierInvoiceBtn = document.getElementById('toggleSupplierInvoiceBox');
    const supplierInvoiceBody = document.getElementById('supplierInvoiceDetailsBody');
    if (toggleSupplierInvoiceBtn && supplierInvoiceBody) {
        toggleSupplierInvoiceBtn.addEventListener('click', () => {
            const isHidden = supplierInvoiceBody.classList.toggle('d-none');
            toggleSupplierInvoiceBtn.innerHTML = isHidden
                ? '<i class="bi bi-arrows-expand me-1"></i>Expand'
                : '<i class="bi bi-arrows-collapse me-1"></i>Compact';
        });
    }

    const toggleAddItemsBtn = document.getElementById('toggleAddItemsBox');
    const addItemsBody = document.getElementById('addItemsMappingBody');
    if (toggleAddItemsBtn && addItemsBody) {
        toggleAddItemsBtn.addEventListener('click', () => {
            const isHidden = addItemsBody.classList.toggle('d-none');
            toggleAddItemsBtn.innerHTML = isHidden
                ? '<i class="bi bi-arrows-expand me-1"></i>Expand'
                : '<i class="bi bi-arrows-collapse me-1"></i>Compact';
        });
    }

    const editModalEl = document.getElementById('editSavedVariantModal');
    const editForm = document.getElementById('editSavedVariantForm');
    const editVarGstTypeEl = document.getElementById('editVarGstType');
    const editVarGstRateEl = document.getElementById('editVarGstRate');
    const editVarGstPrevEl = document.getElementById('editVarGstSplitPreview');
    function updateEditVarGstPreview() {
        if (!editVarGstTypeEl || !editVarGstRateEl || !editVarGstPrevEl) return;
        const t = editVarGstTypeEl.value || 'BOTH';
        if (t === 'EXEMPTED') {
            editVarGstRateEl.value = '0';
            editVarGstRateEl.readOnly = true;
            editVarGstPrevEl.textContent = '(0%)';
            return;
        }
        editVarGstRateEl.readOnly = false;
        const r = parseFloat(editVarGstRateEl.value || '0') || 0;
        if (t === 'BOTH') {
            const half = (r / 2).toFixed(2).replace(/\.00$/, '');
            editVarGstPrevEl.textContent = `(CGST ${half}% + SGST ${half}%)`;
        } else {
            editVarGstPrevEl.textContent = `(${t} ${r}%)`;
        }
    }
    editVarGstTypeEl?.addEventListener('change', updateEditVarGstPreview);
    editVarGstRateEl?.addEventListener('input', updateEditVarGstPreview);

    document.querySelectorAll('.btn-edit-saved-item').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!editForm || !editModalEl) return;
            editForm.action = '<?= url('purchases/mapping/draft/item/') ?>' + btn.dataset.id + '/update';
            document.getElementById('editVarTitle').textContent = btn.dataset.name || '';
            document.getElementById('editVarBrand').value = btn.dataset.brand || '';
            document.getElementById('editVarColor').value = btn.dataset.color || '';
            document.getElementById('editVarSize').value = btn.dataset.size || '';
            document.getElementById('editVarHsn').value = btn.dataset.hsn || '';
            document.getElementById('editVarQty').value = btn.dataset.qty || '1';
            const unitSel = document.getElementById('editVarUnit');
            const customUnitEl = document.getElementById('editVarCustomUnit');
            const rawU = (btn.dataset.unit || 'Pieces').trim();
            const unitAliasMap = {
                'pieces': 'Pieces', 'piece': 'Pieces', 'pcs': 'Pieces', 'pc': 'Pieces',
                'kilograms': 'Kilograms', 'kilogram': 'Kilograms', 'kg': 'Kilograms', 'kgs': 'Kilograms',
                'metres': 'Metres', 'metre': 'Metres', 'meters': 'Metres', 'meter': 'Metres', 'mtr': 'Metres', 'mtrs': 'Metres', 'm': 'Metres',
                'litres': 'Litres', 'litre': 'Litres', 'liters': 'Litres', 'liter': 'Litres', 'ltr': 'Litres', 'ltrs': 'Litres', 'l': 'Litres',
                'boxes': 'Boxes', 'box': 'Boxes',
                'packs': 'Packs', 'pack': 'Packs', 'pkt': 'Packs', 'pkts': 'Packs',
                'pairs': 'Pairs', 'pair': 'Pairs', 'prs': 'Pairs',
                'sets': 'Sets', 'set': 'Sets',
                'bundles': 'Bundles', 'bundle': 'Bundles', 'bdl': 'Bundles'
            };
            const normalizedU = unitAliasMap[rawU.toLowerCase()] || rawU;
            const matchedOpt = Array.from(unitSel?.options || []).find(
                o => o.value !== 'Other' && o.value.toLowerCase() === normalizedU.toLowerCase()
            );
            if (unitSel && matchedOpt) {
                unitSel.value = matchedOpt.value;
                if (customUnitEl) {
                    customUnitEl.value = '';
                    customUnitEl.classList.add('d-none');
                }
            } else if (unitSel) {
                unitSel.value = 'Other';
                if (customUnitEl) {
                    customUnitEl.value = rawU;
                    customUnitEl.classList.remove('d-none');
                }
            }
            document.getElementById('editVarRate').value = btn.dataset.rate || '0';
            const isThirdPartyItem = (btn.dataset.itemType || '').toUpperCase() === 'THIRD_PARTY';
            document.querySelectorAll('.edit-var-third-party-pricing').forEach(field => {
                field.classList.toggle('d-none', !isThirdPartyItem);
            });
            document.getElementById('editVarMrp').value = isThirdPartyItem ? (btn.dataset.mrp || '0') : '0';
            document.getElementById('editVarSelling').value = isThirdPartyItem ? (btn.dataset.selling || '0') : '0';
            const gstT = (btn.dataset.gstType || 'BOTH').toUpperCase();
            if (editVarGstTypeEl) editVarGstTypeEl.value = ['EXEMPTED','BOTH','SGST','CGST','IGST'].includes(gstT) ? gstT : 'BOTH';
            if (editVarGstRateEl) editVarGstRateEl.value = btn.dataset.gstRate || '5';
            const gstM = (btn.dataset.gstMode || 'EXCLUDED').toUpperCase();
            document.getElementById(gstM === 'INCLUDED' ? 'editVarGstInc' : 'editVarGstExc').checked = true;
            const purEl = document.getElementById('editVarPurchasedDate');
            const expEl = document.getElementById('editVarExpiryDate');
            if (purEl) purEl.value = btn.dataset.purchasedDate || '';
            if (expEl) expEl.value = btn.dataset.expiryDate || '';
            updateEditVarGstPreview();
            document.getElementById('editVarPriceError')?.classList.add('d-none');
            if (typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(editModalEl).show();
            }
        });
    });

    editForm?.addEventListener('submit', (e) => {
        const mrp = parseFloat(document.getElementById('editVarMrp')?.value || '0') || 0;
        const sell = parseFloat(document.getElementById('editVarSelling')?.value || '0') || 0;
        const purVal = (document.getElementById('editVarPurchasedDate')?.value || '').trim();
        const expVal = (document.getElementById('editVarExpiryDate')?.value || '').trim();
        const errBox = document.getElementById('editVarPriceError');
        if (mrp > 0 && sell > mrp) {
            e.preventDefault();
            if (errBox) {
                errBox.querySelector('.alert').textContent = 'MRP cannot be less than Selling Price.';
                errBox.classList.remove('d-none');
            }
            return;
        }
        if (purVal && expVal && expVal < purVal) {
            e.preventDefault();
            if (errBox) {
                errBox.querySelector('.alert').textContent = 'Expiry Date cannot be earlier than Purchased Date.';
                errBox.classList.remove('d-none');
            }
            return;
        }
        errBox?.classList.add('d-none');
    });
});
</script>

<!-- ========================================================================= -->
<!-- 3 ACTION OPTIONS CONTAINER (Scenario 2)                                  -->
<!-- ========================================================================= -->
<?php if (!$viewOnly): ?>
<div class="card border shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom">
        <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-gear-wide-connected me-2 text-primary"></i>Mapping Actions &amp; Workflows</h5>
    </div>
    <div class="card-body p-4">
        <div class="row g-4 align-items-stretch">
            <!-- OPTION 1: Move to Purchase -->
            <div class="col-lg-4 col-md-6">
                <div class="border rounded-3 p-3 h-100 bg-light-subtle d-flex flex-column justify-content-between shadow-sm">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold text-success mb-0"><i class="bi bi-box-arrow-in-right me-1"></i>Option 1: Move to Purchase</h6>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Purchases</span>
                        </div>
                       
                    </div>
                    <?php if ($bill['status'] === 'MOVED'): ?>
                        <div class="alert alert-success py-2 px-3 mb-0 text-center small fw-semibold">
                            <i class="bi bi-check-circle-fill me-1"></i>Moved to Purchase <?= e($bill['purchase_number'] ?? ('#' . $bill['purchase_id'])) ?>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="<?= url('purchases/mapping/draft/' . $mappingBillId . '/move') ?>" class="m-0 js-draft-confirm-form js-move-to-purchase-form" data-confirm-title="Move to Purchases" data-confirm-msg="Create a new purchase bill for this mapping invoice? Stock will remain unchanged until you click Add to Stock." data-confirm-btn="Move to Purchase" data-confirm-class="btn-success">
                            <?= CSRF::field() ?>
                            <button class="btn btn-success w-100 py-2 fw-semibold" type="submit" <?= !$items ? 'disabled' : '' ?>>
                                <i class="bi bi-box-arrow-in-right me-1"></i>Move to Purchase
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php $isMovedToPurchase = ($bill['status'] === 'MOVED'); ?>
            <!-- OPTION 2: QR Generations & In-Panel Inventory Addition -->
            <div class="col-lg-4 col-md-6">
                <div class="border rounded-3 p-3 h-100 bg-light-subtle d-flex flex-column justify-content-between shadow-sm <?= !$isMovedToPurchase ? 'opacity-75' : '' ?>">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2 gap-1 flex-wrap">
                            <h6 class="fw-bold text-info mb-0"><i class="bi bi-qr-code me-1"></i>Option 2: QR Generations</h6>
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge <?= $isMovedToPurchase ? 'bg-info-subtle text-info border border-info-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                    <?= $isMovedToPurchase ? 'Labels &amp; Stock' : 'Locked' ?>
                                </span>
                            </div>
                        </div>
                        <?php if (!$isMovedToPurchase): ?>
                            <p class="small text-muted mb-2"><i class="bi bi-lock me-1"></i>Move this mapping to Purchase first to enable QR generation.</p>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <form method="POST" action="<?= url('purchases/mapping/draft/' . $mappingBillId . '/generate-all-qr') ?>" class="m-0 js-draft-confirm-form" data-confirm-title="Generate All Variant QRs" data-confirm-msg="Generate QR batches for all saved variants that do not already have QR codes?" data-confirm-btn="Generate QRs" data-confirm-class="btn-primary">
                            <?= CSRF::field() ?>
                            <button class="btn <?= $isMovedToPurchase ? 'btn-outline-info' : 'btn-outline-secondary' ?> w-100 py-2 fw-semibold" type="submit" <?= (!$isMovedToPurchase || $pendingQrCount === 0) ? 'disabled' : '' ?>>
                                <i class="bi <?= $isMovedToPurchase ? 'bi-qr-code' : 'bi-lock' ?> me-1"></i><?= !$isMovedToPurchase ? 'Move to Purchase First' : ($pendingQrCount > 0 ? 'Generate QR for ' . $pendingQrCount . ' Variants' : ($items ? 'All Variants Have QR' : 'No Variants to Generate')) ?>
                            </button>
                        </form>
                        <?php if ($isMovedToPurchase && !empty($firstQrId)): ?>
                            <button type="button" class="btn btn-dark w-100 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalQrBatch_<?= (int)$firstQrId ?>">
                                <i class="bi bi-eye me-1"></i>View QRs &amp; Stock in Popup
                            </button>
                            <?php if (count($items) > 1): ?>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php foreach ($items as $v): if (!empty($v['qr_generation_id'])): ?>
                                        <button type="button" class="btn btn-outline-dark btn-sm py-0 px-2 flex-grow-1" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalQrBatch_<?= (int)$v['qr_generation_id'] ?>" title="Open <?= e($v['item_name']) ?> QR modal">
                                            <i class="bi bi-qr-code me-1"></i><?= e(trim(($v['color'] ?? '') . ' ' . ($v['size'] ?? ''))) ?: e($v['item_name']) ?> (VID: #<?= (int)$v['variant_id'] ?>)
                                        </button>
                                    <?php endif; endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- OPTION 3: Purchase Bill Status -->
            <div class="col-lg-4 col-md-12">
                <div class="border rounded-3 p-3 h-100 bg-light-subtle d-flex flex-column justify-content-between shadow-sm <?= !$isMovedToPurchase ? 'opacity-75' : '' ?>">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold text-warning mb-0"><i class="bi bi-clock-history me-1"></i>Option 3: Purchase Bill Status</h6>
                            <span class="badge <?= $isMovedToPurchase ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                                <?= $isMovedToPurchase ? 'Mapping Status' : 'Locked' ?>
                            </span>
                        </div>
                        <p class="small text-muted mb-3">
                            <?php if ($bill['status'] === 'MOVED'): ?>
                                <span class="badge bg-success mb-1">Status: MOVED</span><br>
                                Linked to Purchase Order <strong><?= e($bill['purchase_number'] ?? ('#' . $bill['purchase_id'])) ?></strong>.
                            <?php else: ?>
                                <span class="badge bg-warning text-dark mb-1">Status: WAITING FOR PURCHASE BILL</span><br>
                                Move this mapping to Purchase first to create its purchase bill for invoice <strong class="font-monospace"><?= e($bill['invoice_number']) ?></strong>.
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="bg-white border rounded p-2 text-center small text-muted">
                        <i class="bi <?= $isMovedToPurchase ? 'bi-info-circle' : 'bi-lock' ?> me-1"></i><?= $isMovedToPurchase ? 'Synchronization complete' : 'Move to Purchase first to unlock' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

<script>
(function () {
    const container = document.getElementById('tpProductsContainer');
    const form = document.getElementById('mappingDraftProductForm');
    const addProductBtn = document.getElementById('btnAddAnotherProduct');
    const headerAddBtn = document.getElementById('btnHeaderAddProduct');
    const bannerAddBtn = document.getElementById('btnBannerAddProduct');

    if (!container || !form) return;

    // Helper: update category cascade on any row
    function updateRowCascade(row) {
        const catSelect = row.querySelector('.mapping-category');
        const subcatSelect = row.querySelector('.mapping-subcategory');
        const subSubcatSelect = row.querySelector('.mapping-subsubcategory');
        if (!catSelect || !subcatSelect || !subSubcatSelect) return;

        const categoryId = String(catSelect.value || '');
        const subcategoryId = String(subcatSelect.value || '');

        // Subcategory options: only show if belongs to chosen category
        Array.from(subcatSelect.options).forEach(function (option) {
            if (!option.value) return;
            const matches = Boolean(categoryId && option.dataset.parent === categoryId);
            option.hidden = !matches;
            if (!matches && option.selected) option.selected = false;
        });

        // Product Name options: only show if belongs to chosen subcategory
        Array.from(subSubcatSelect.options).forEach(function (option) {
            if (!option.value) return;
            const matches = Boolean(subcategoryId && option.dataset.parent === subcategoryId);
            option.hidden = !matches;
            if (!matches && option.selected) option.selected = false;
        });
    }

    // Initialize cascade on initial rows
    container.querySelectorAll('.mapping-variant-row').forEach(updateRowCascade);

    // Live update of product title preview in header & numeric masks
    container.addEventListener('input', function (e) {
        if (e.target.classList.contains('tp-product-name-input')) {
            const card = e.target.closest('.tp-product-card');
            const titleDisplay = card?.querySelector('.tp-product-title-display');
            if (titleDisplay) {
                titleDisplay.textContent = e.target.value.trim() || 'New Product';
            }
        } else if (e.target.classList.contains('map-qty')) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        } else if (e.target.classList.contains('map-rate') || e.target.classList.contains('map-mrp') || e.target.classList.contains('map-sp') || e.target.classList.contains('map-gst')) {
            e.target.value = e.target.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');
        }
    });

    // Cascades & HSN auto-GST
    container.addEventListener('change', function (e) {
        const row = e.target.closest('tr');
        if (!row) return;

        if (e.target.classList.contains('mapping-category')) {
            const subcat = row.querySelector('.mapping-subcategory');
            const subSubcat = row.querySelector('.mapping-subsubcategory');
            if (subcat) subcat.value = '';
            if (subSubcat) subSubcat.value = '';
            updateRowCascade(row);
        } else if (e.target.classList.contains('mapping-subcategory')) {
            const subSubcat = row.querySelector('.mapping-subsubcategory');
            if (subSubcat) subSubcat.value = '';
            updateRowCascade(row);
        } else if (e.target.classList.contains('mapping-hsn-select')) {
            const opt = e.target.options[e.target.selectedIndex];
            const gst = opt ? opt.getAttribute('data-gst') : null;
            if (gst !== null && gst !== undefined && gst !== '') {
                const gstInput = row.querySelector('.map-gst');
                if (gstInput) gstInput.value = gst;
            }
        }
    });

    // Handle adding variant rows inside any product card
    container.addEventListener('click', function (e) {
        const addVarBtn = e.target.closest('.btn-add-variant-row');
        if (addVarBtn) {
            const card = addVarBtn.closest('.tp-product-card');
            const tbody = card?.querySelector('.tp-variant-rows');
            if (!card || !tbody) return;

            const pIdx = card.getAttribute('data-product-index') || '0';
            const vRows = tbody.querySelectorAll('tr');
            const nextVIdx = vRows.length;
            const firstRow = vRows[0];
            if (!firstRow) return;

            const tempTbody = document.createElement('tbody');
            tempTbody.innerHTML = firstRow.outerHTML.replace(
                new RegExp('products\\[' + pIdx + '\\]\\[variants\\]\\[\\d+\\]', 'g'),
                'products[' + pIdx + '][variants][' + nextVIdx + ']'
            );
            const newRow = tempTbody.firstElementChild;
            newRow.querySelectorAll('input').forEach(function (inp) {
                if (inp.classList.contains('map-gst')) inp.value = '0';
                else inp.value = '';
            });
            tbody.appendChild(newRow);
            updateRowCascade(newRow);
            return;
        }

        // Handle removing a variant row
        const removeVarBtn = e.target.closest('.remove-mapping-variant');
        if (removeVarBtn) {
            const tbody = removeVarBtn.closest('.tp-variant-rows');
            if (tbody && tbody.querySelectorAll('tr').length > 1) {
                removeVarBtn.closest('tr').remove();
            }
            return;
        }

        // Handle removing an entire product card
        const removeProdBtn = e.target.closest('.btn-remove-product');
        if (removeProdBtn) {
            const card = removeProdBtn.closest('.tp-product-card');
            const allCards = container.querySelectorAll('.tp-product-card');
            if (card && allCards.length > 1) {
                card.remove();
                renumberProductCards();
            }
            return;
        }
    });

    // Renumber product badges and adjust remove buttons
    function renumberProductCards() {
        const cards = container.querySelectorAll('.tp-product-card');
        cards.forEach(function (c, idx) {
            const badge = c.querySelector('.tp-product-badge');
            if (badge) badge.textContent = 'Product #' + (idx + 1);
            const removeBtn = c.querySelector('.btn-remove-product');
            if (removeBtn) {
                removeBtn.style.display = (cards.length > 1) ? 'inline-block' : 'none';
            }
        });
    }

    // Add another product card
    let productCounter = 1;
    function addAnotherProductCard() {
        const firstCard = container.querySelector('.tp-product-card');
        if (!firstCard) return;

        const newPIdx = productCounter++;
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = firstCard.outerHTML.replace(/products\[\d+\]/g, 'products[' + newPIdx + ']');
        const newCard = tempDiv.firstElementChild;
        newCard.setAttribute('data-product-index', String(newPIdx));

        const nameInput = newCard.querySelector('.tp-product-name-input');
        if (nameInput) nameInput.value = '';
        const titleDisplay = newCard.querySelector('.tp-product-title-display');
        if (titleDisplay) titleDisplay.textContent = 'New Product';

        const tbody = newCard.querySelector('.tp-variant-rows');
        if (tbody) {
            const rows = tbody.querySelectorAll('tr');
            for (let i = 1; i < rows.length; i++) rows[i].remove();
            const r0 = tbody.querySelector('tr');
            if (r0) {
                r0.innerHTML = r0.innerHTML.replace(
                    /products\[\d+\]\[variants\]\[\d+\]/g,
                    'products[' + newPIdx + '][variants][0]'
                );
                r0.querySelectorAll('input').forEach(function (inp) {
                    if (inp.classList.contains('map-gst')) inp.value = '0';
                    else inp.value = '';
                });
                updateRowCascade(r0);
            }
        }

        container.appendChild(newCard);
        renumberProductCards();
        newCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        nameInput?.focus();
    }

    addProductBtn?.addEventListener('click', addAnotherProductCard);
    headerAddBtn?.addEventListener('click', addAnotherProductCard);
    bannerAddBtn?.addEventListener('click', addAnotherProductCard);

    // Form submit validation & AJAX
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const cards = container.querySelectorAll('.tp-product-card');
        if (cards.length === 0) {
            showDraftModernAlert('Please add at least one product.');
            return;
        }

        for (let p = 0; p < cards.length; p++) {
            const card = cards[p];
            const pName = card.querySelector('.tp-product-name-input')?.value?.trim();
            if (!pName) {
                showDraftModernAlert('Validation Error: Please enter a Product Name for Product #' + (p + 1) + '.');
                card.querySelector('.tp-product-name-input')?.focus();
                return;
            }

            const variantRows = card.querySelectorAll('.tp-variant-rows tr');
            if (variantRows.length === 0) {
                showDraftModernAlert('Validation Error: Please add at least one variant for Product #' + (p + 1) + ' (' + pName + ').');
                return;
            }

            for (let i = 0; i < variantRows.length; i++) {
                const vRow = variantRows[i];
                const catVal = vRow.querySelector('.mapping-category')?.value;
                if (!catVal) {
                    showDraftModernAlert('Validation Error: Please select a Category for Product #' + (p + 1) + ' (' + pName + ') on variant row #' + (i + 1) + '.');
                    vRow.querySelector('.mapping-category')?.focus();
                    return;
                }

                const qVal = parseFloat(vRow.querySelector('.map-qty')?.value || '0') || 0;
                const mrpVal = parseFloat(vRow.querySelector('.map-mrp')?.value || '0') || 0;
                const spVal = parseFloat(vRow.querySelector('.map-sp')?.value || '0') || 0;
                const gstVal = parseFloat(vRow.querySelector('.map-gst')?.value || '0') || 0;

                if (qVal <= 0) {
                    showDraftModernAlert('Validation Error: Please enter a valid quantity for Product #' + (p + 1) + ' (' + pName + ') on row #' + (i + 1) + '.');
                    vRow.querySelector('.map-qty')?.focus();
                    return;
                }
                if (mrpVal <= 0) {
                    showDraftModernAlert('Validation Error: Please enter a valid MRP for Product #' + (p + 1) + ' (' + pName + ') on row #' + (i + 1) + '.');
                    vRow.querySelector('.map-mrp')?.focus();
                    return;
                }
                if (spVal <= 0) {
                    showDraftModernAlert('Validation Error: Please enter a valid Selling Price for Product #' + (p + 1) + ' (' + pName + ') on row #' + (i + 1) + '.');
                    vRow.querySelector('.map-sp')?.focus();
                    return;
                }
                if (mrpVal < spVal) {
                    showDraftModernAlert('Validation Error: MRP (₹' + mrpVal.toFixed(2) + ') cannot be lower than Selling Price (₹' + spVal.toFixed(2) + ') for Product #' + (p + 1) + ' on row #' + (i + 1) + '.');
                    vRow.querySelector('.map-mrp')?.focus();
                    return;
                }
                if (gstVal < 0 || gstVal > 100) {
                    showDraftModernAlert('Validation Error: GST rate must be between 0 and 100% for Product #' + (p + 1) + ' on row #' + (i + 1) + '.');
                    vRow.querySelector('.map-gst')?.focus();
                    return;
                }
            }
        }

        const submitBtn = document.getElementById('btnSaveAllProducts');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving Products...';
        }

        const resetBtn = () => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save All Products to Mapping';
            }
        };

        window.ensureMappingDraftBeforeSubmit(form)
            .then(function (draftInfo) {
                const formData = new FormData(form);
                return fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(window.parseJsonResponseSafe)
                .then(function (data) {
                    if (data.success) {
                        resetBtn();
                        if (Array.isArray(data.items) && typeof window.renderSavedVariantsTable === 'function') {
                            window.renderSavedVariantsTable(data.items);
                        }
                        if (draftInfo.isNew && draftInfo.id > 0) {
                            window.__currentMappingBillId = draftInfo.id;
                            form.action = '<?= url('purchases/mapping/draft/') ?>' + draftInfo.id + '/add-product';
                            if (window.history && typeof window.history.replaceState === 'function') {
                                window.history.replaceState({}, '', '<?= url('purchases/mapping/draft/') ?>' + draftInfo.id);
                            }
                        }
                        // Reset entire Product box (Category, Subcategories, Name, Brand, HSN, GST, Attributes)
                        form.querySelectorAll('.tp-product-name-input').forEach(el => { el.value = ''; });
                        form.querySelectorAll('.tp-product-title-display').forEach(el => { el.textContent = 'New Product'; });
                        form.querySelectorAll('[name$="[brand_name]"]').forEach(el => { el.value = ''; });
                        form.querySelectorAll('.gen-unit-select').forEach(el => { el.value = 'Pieces'; });
                        form.querySelectorAll('.gen-custom-unit').forEach(el => { el.value = ''; el.classList.add('d-none'); });
                        form.querySelectorAll('.gen-hsn').forEach(el => {
                            el.value = '';
                            delete el.dataset.hsnConfigAutofilled;
                            delete el.dataset.hsnConfigValue;
                            delete el.dataset.autoFilled;
                        });
                        form.querySelectorAll('.gen-gst-type').forEach(el => {
                            el.value = 'BOTH';
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        form.querySelectorAll('.gen-gst').forEach(el => {
                            el.value = '5';
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                        });
                        form.querySelectorAll('.gen-gst-mode[value="EXCLUDED"]').forEach(el => { el.checked = true; });
                        form.querySelectorAll('.gen-category').forEach(el => {
                            el.value = '';
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        form.querySelectorAll('.gen-subcategory, .gen-subsubcategory').forEach(el => { el.value = ''; });
                        form.querySelectorAll('.gen-category-comp-badge').forEach(el => { el.classList.add('d-none'); });
                        form.querySelectorAll('.gen-attributes-col').forEach(el => { el.classList.add('d-none'); });
                        form.querySelectorAll('.gen-size-chips, .gen-color-chips').forEach(el => { el.innerHTML = ''; });
                        form.querySelectorAll('.gen-sizes-input, .gen-colors-input').forEach(el => { el.value = ''; });
                        form.querySelectorAll('.gen-variant-rates-body').forEach(el => { el.innerHTML = ''; });
                        form.querySelectorAll('.gen-variant-rates-wrap, .gen-custom-attrs-wrap').forEach(el => {
                            el.classList.add('d-none');
                            if (el.classList.contains('gen-custom-attrs-wrap')) el.innerHTML = '';
                        });
                        form.querySelectorAll('.tp-variant-rows').forEach((tb) => { tb.innerHTML = ''; });
                        form.querySelectorAll('.gen-matrix-body').forEach((mb) => { mb.innerHTML = ''; });
                        form.querySelectorAll('.gen-matrix-wrap').forEach((mw) => { mw.classList.add('d-none'); });
                        const refreshDraftId = (draftInfo && draftInfo.id > 0) ? draftInfo.id : (window.__currentMappingBillId || 0);
                        const refreshUrl = refreshDraftId > 0 ? ('<?= url('purchases/mapping/draft/') ?>' + refreshDraftId) : null;
                        window.showDraftSuccessAndRefresh('Success: ' + data.message, refreshUrl);
                    } else {
                        resetBtn();
                        showDraftModernAlert('Error: ' + (data.message || 'Failed to save products.'));
                    }
                });
            })
            .catch(function (err) {
                resetBtn();
                if (err && err.handled) return;
                showDraftModernAlert('Server error: ' + (err?.message || 'Unable to save products.'));
            });
    });

    const headerAddProductBtn = document.getElementById('btnHeaderAddProduct');
    const fabricTab = document.getElementById('tabFabricRollsBtn');
    const productTab = document.getElementById('tabThirdPartyBtn');
    const tabStorageKey = 'mapping_draft_active_tab_' + <?= (int)$mappingBillId ?>;
    try {
        const savedTabId = sessionStorage.getItem(tabStorageKey);
        if (savedTabId && typeof bootstrap !== 'undefined') {
            const targetTabEl = document.getElementById(savedTabId);
            if (targetTabEl) {
                bootstrap.Tab.getOrCreateInstance(targetTabEl).show();
                if (savedTabId === 'tabFabricRollsBtn') {
                    headerAddProductBtn?.classList.add('d-none');
                }
            }
        }
    } catch (e) {}
    fabricTab?.addEventListener('shown.bs.tab', function () {
        headerAddProductBtn?.classList.add('d-none');
        try { sessionStorage.setItem(tabStorageKey, 'tabFabricRollsBtn'); } catch (e) {}
    });
    productTab?.addEventListener('shown.bs.tab', function () {
        headerAddProductBtn?.classList.remove('d-none');
        try { sessionStorage.setItem(tabStorageKey, 'tabThirdPartyBtn'); } catch (e) {}
    });
})();
</script>

<!-- QR Code Modals for Generated Batches (In-Panel View) -->
<?php if (!empty($items)):
    $renderedQrGenerationIds = [];
    foreach ($items as $item):
    $modalGenerationId = (int)($item['qr_generation_id'] ?? 0);
    if ($modalGenerationId > 0 && !isset($renderedQrGenerationIds[$modalGenerationId])):
    $renderedQrGenerationIds[$modalGenerationId] = true;
    $batchQrItems = $qrItemMap[(int)$item['qr_generation_id']] ?? [];
    $itemVarId = (int)($item['variant_id'] ?? 0);
    $itemVarCode = trim((string)($item['variant_code'] ?? ''));
    if ($itemVarCode === '' && $itemVarId > 0) {
        $itemVarCode = 'V' . str_pad((string)$itemVarId, 4, '0', STR_PAD_LEFT);
    }
    $itemVarBadge = $itemVarCode !== '' ? ($itemVarCode . ' (#' . $itemVarId . ')') : ('#' . $itemVarId);
    $uniqueQrGenerationIds = [];
    foreach ($items as $batchItem) {
        $batchGenerationId = (int)($batchItem['qr_generation_id'] ?? 0);
        if ($batchGenerationId > 0) {
            $uniqueQrGenerationIds[$batchGenerationId] = true;
        }
    }
?>
<style>
@media print {
    body.pm-printing-qr > *:not(#pmPrintStage) {
        display: none !important;
    }
    #pmPrintStage {
        display: block !important;
        width: 100% !important;
        background: #fff !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    body:has([id^="modalQrBatch_"].show) .modal-backdrop {
        display: none !important;
    }
    [id^="modalQrBatch_"].show .modal-dialog {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        transform: none !important;
    }
    [id^="modalQrBatch_"].show .modal-content {
        border: none !important;
        box-shadow: none !important;
    }
    [id^="modalQrBatch_"].show .modal-header,
    [id^="modalQrBatch_"].show .modal-footer {
        display: none !important;
    }
    [id^="modalQrBatch_"].show .modal-body {
        padding: 0 !important;
        overflow: visible !important;
    }
}
</style>
<div class="modal fade" id="modalQrBatch_<?= (int)$item['qr_generation_id'] ?>" tabindex="-1" aria-labelledby="modalQrBatchLabel_<?= (int)$item['qr_generation_id'] ?>" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-width: min(96vw, 1280px);">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h6 class="modal-title mb-0 fw-bold" id="modalQrBatchLabel_<?= (int)$item['qr_generation_id'] ?>">
                        <i class="bi bi-qr-code me-2"></i>QR Labels
                    </h6>
                    <span class="badge bg-primary"><i class="bi bi-tag-fill me-1"></i>Variant ID: <?= e($itemVarBadge) ?></span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <?php if (count($uniqueQrGenerationIds) > 1): ?>
                    <div class="mb-2 p-2 bg-light rounded-3 border">
                        <div class="small fw-bold text-muted mb-1 text-uppercase d-flex justify-content-between align-items-center flex-wrap gap-1" style="font-size: 11px;">
                            <span><i class="bi bi-collection me-1 text-primary"></i>Switch Variant QRs (<?= count($uniqueQrGenerationIds) ?> Total Variants):</span>
                            <span class="text-primary fw-semibold"><i class="bi bi-eye me-1"></i>Currently viewing: <?= e($item['item_name']) ?> (<?= e($itemVarCode !== '' ? $itemVarCode : ('VID: #' . $itemVarId)) ?>)</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1 align-items-center">
                            <?php if (!$viewOnly): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold qr-stock-select-all-btn" onclick="
                                    const container = this.closest('.bg-light');
                                    const chks = container ? Array.from(container.querySelectorAll('.qr-stock-select-chk:not(:disabled)')) : [];
                                    const allChecked = chks.length > 0 && chks.every(c => c.checked);
                                    chks.forEach(c => { c.checked = !allChecked; c.dispatchEvent(new Event('change', { bubbles: true })); });
                                    this.innerHTML = !allChecked ? '<i class=\'bi bi-check2-square me-1\'></i>Deselect All' : '<i class=\'bi bi-check2-all me-1\'></i>Select All';
                                ">
                                    <i class="bi bi-check2-all me-1"></i>Select All
                                </button>
                            <?php endif; ?>
                            <?php $shownQrGenerationIds = []; foreach ($items as $vItem):
                                $vGenId = (int)($vItem['qr_generation_id'] ?? 0);
                                if ($vGenId > 0 && !isset($shownQrGenerationIds[$vGenId])):
                                $shownQrGenerationIds[$vGenId] = true;
                                $isActiveVariant = ($vGenId === $modalGenerationId);
                                $vCount = count($qrItemMap[(int)$vItem['qr_generation_id']] ?? []);
                                $vStocked = !empty($vItem['stock_added']);
                                $vVarId = (int)($vItem['variant_id'] ?? 0);
                                $vVarCode = trim((string)($vItem['variant_code'] ?? ''));
                                if ($vVarCode === '' && $vVarId > 0) {
                                    $vVarCode = 'V' . str_pad((string)$vVarId, 4, '0', STR_PAD_LEFT);
                                }
                            ?>
                                <div class="btn-group btn-group-sm align-items-center">
                                    <?php if (!$viewOnly && !$vStocked): ?>
                                        <label class="btn btn-sm btn-outline-secondary d-flex align-items-center px-2" title="Select to add to inventory">
                                            <input type="checkbox"
                                                   class="form-check-input m-0 qr-stock-select-chk"
                                                   value="<?= $vGenId ?>"
                                                   <?= $isActiveVariant ? 'checked' : '' ?>>
                                        </label>
                                    <?php endif; ?>
                                    <button type="button" 
                                            class="btn btn-sm <?= $isActiveVariant ? 'btn-primary' : 'btn-outline-secondary' ?>" 
                                            data-bs-target="#modalQrBatch_<?= $vGenId ?>" 
                                            data-bs-toggle="modal">
                                        <i class="bi bi-box-seam me-1"></i><?= e($vItem['item_name']) ?>
                                        <span class="opacity-75">(<?= e(trim(($vItem['color'] ?? '') . ' ' . ($vItem['size'] ?? ''))) ?>)</span>
                                        <span class="badge bg-light text-dark ms-1"><?= e($vVarCode !== '' ? $vVarCode : ('VID: #' . $vVarId)) ?></span>
                                        <span class="badge <?= $isActiveVariant ? 'bg-dark text-white' : 'bg-secondary text-white' ?> ms-1"><?= $vCount ?> QRs</span>
                                        <?php if ($vStocked): ?>
                                            <span class="badge bg-success ms-1">Stocked</span>
                                        <?php endif; ?>
                                    </button>
                                </div>
                            <?php endif; endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card bg-light border-0 mb-3">
                    <div class="card-body p-2 px-3">
                        <div class="row row-cols-2 row-cols-md-5 g-2 align-items-center">
                            <div class="col">
                                <div class="text-muted" style="font-size: 11px;">Product</div>
                                <div class="fw-bold text-truncate"><?= e($item['item_name']) ?></div>
                            </div>
                            <div class="col">
                                <div class="text-muted" style="font-size: 11px;">Variant</div>
                                <div class="fw-semibold">
                                    <?= e(trim(($item['color'] ?? '') . ' ' . ($item['size'] ?? ''))) ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1"><?= e($itemVarBadge) ?></span>
                                </div>
                            </div>
                            <div class="col">
                                <div class="text-muted" style="font-size: 11px;">Total Qty</div>
                                <div class="fw-bold"><?= number_format((float)$item['quantity'], 3) ?> <?= e($item['unit']) ?></div>
                            </div>
                            <div class="col">
                                <div class="text-muted" style="font-size: 11px;">MRP / Selling Price</div>
                                <div class="fw-bold text-success"><?= formatCurrency((float)((float)$item['mrp'])) ?> / <?= formatCurrency((float)((float)$item['selling_price'])) ?></div>
                            </div>
                            <div class="col">
                                <div class="text-muted" style="font-size: 11px;">Inventory Status</div>
                                <div id="modalStockStatus_<?= (int)$item['qr_generation_id'] ?>">
                                    <?php if (!empty($item['stock_added'])): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Stocked</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Not stocked</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Active QR & Printer Config Bar -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-2 px-3 mb-3 bg-light border rounded-3">
                    <div class="d-flex align-items-center gap-2 small">
                        <i class="bi bi-sliders text-primary"></i>
                        <span class="fw-bold text-dark">QR &amp; Label Config:</span>
                        <span class="badge bg-primary-subtle text-primary border tsc-active-summary">Dual Roll 40mm × 25mm · QR Size 3</span>
                        <span class="badge bg-success-subtle text-success border d-none qr-config-saved-badge">Saved &amp; Applied</span>
                    </div>
                </div>

                <h6 class="fw-bold mb-2 small text-uppercase text-muted"><i class="bi bi-upc-scan me-1 text-primary"></i>Generated Labels (<?= count($batchQrItems) ?>)</h6>
                <div class="row g-3">
                    <?php if (empty($batchQrItems)): ?>
                        <div class="col-12 text-center text-muted py-3">No QR label records found for this batch.</div>
                    <?php else:
                        $catTrail = implode(' / ', array_filter([
                            trim((string)($item['category_name'] ?? '')),
                            trim((string)($item['subcategory_name'] ?? '')),
                            trim((string)($item['sub_subcategory_name'] ?? '')),
                        ]));
                        $sizeVal = trim((string)($item['size'] ?? ''));
                        $colorVal = trim((string)($item['color'] ?? ''));
                        $attrText = trim(implode(' / ', array_filter([$sizeVal, $colorVal])));
                        $designText = trim((string)($item['design_name'] ?? ''));
                        $brandDisplay = strtoupper(trim((string)($item['brand_name'] ?? '')));
                        $mrpNum = (float)($item['mrp'] ?? 0);
                        $spNum = (float)($item['selling_price'] ?? 0);
                        $qtyDisplay = rtrim(rtrim(number_format((float)($item['quantity'] ?? 0), 2), '0'), '.');
                        $unitDisplay = strtolower(trim((string)($item['unit'] ?? 'pcs')));
                        $totalBatchLabels = count($batchQrItems);
                        $isFabricRollLabel = strtoupper((string)($item['item_type'] ?? '')) === 'FABRIC_ROLL';
                        foreach ($batchQrItems as $qIdx => $q):
                            $purSrcDate = !empty($item['purchased_date']) ? (string)$item['purchased_date'] : (!empty($bill['invoice_date']) ? (string)$bill['invoice_date'] : (string)($q['created_at'] ?? 'now'));
                            $rollMonthYear = (function_exists('formatAlphaNumMonthYear') ? formatAlphaNumMonthYear($purSrcDate) : '') ?: (formatMonthYear($purSrcDate) ?: date('m/Y', strtotime($purSrcDate)));
                            $dateCaption = function_exists('formatQrStickerDateLine') ? formatQrStickerDateLine($purSrcDate, null) : '';
                            $cardQrCode = (!$isFabricRollLabel && $itemVarCode !== '') ? $itemVarCode : (string)($q['qr_code'] ?? ''); ?>
                        <div class="col-xl-3 col-lg-4 col-md-6">
                            <div class="card h-100 border border-light-subtle shadow-sm qr-label-card"
                                 style="border-radius: 12px; overflow: hidden; background: #fff;"
                                 data-item-type="<?= e(strtoupper((string)($item['item_type'] ?? ''))) ?>"
                                 data-month-year="<?= e($rollMonthYear) ?>"
                                 data-date-caption="<?= e($dateCaption) ?>"
                                 data-qr-code="<?= e($cardQrCode) ?>"
                                 data-vid="<?= e($itemVarCode !== '' ? $itemVarCode : ('VID: #' . $itemVarId)) ?>"
                                 data-concern="<?= e($billConcernName) ?>"
                                 data-brand="<?= e($brandDisplay) ?>"
                                 data-Product Name="<?= e($item['sub_subcategory_name'] ?? '') ?>"
                                 data-product-name="<?= e($item['item_name']) ?>"
                                 data-category="<?= e($catTrail) ?>"
                                 data-attributes="<?= e($attrText) ?>"
                                 data-design="<?= e($designText) ?>"
                                 data-mrp="<?= e(formatCurrency($mrpNum)) ?>"
                                 data-selling-price="<?= e(formatCurrency($spNum)) ?>"
                                 data-hsn="<?= e($item['hsn_code'] ?? '') ?>">
                                <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                                    <span class="small fw-bold text-secondary">Label #<?= $qIdx + 1 ?> of <?= $totalBatchLabels ?></span>
                                    <?php if (!empty($item['stock_added'])): ?>
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-bold">
                                            <i class="bi bi-check-circle-fill me-1"></i><?= e($qtyDisplay) ?> <?= e($unitDisplay) ?> Available
                                        </span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-bold">
                                            <i class="bi bi-check-circle-fill me-1"></i><?= e($qtyDisplay) ?> <?= e($unitDisplay) ?> Ready
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <?php if ($isFabricRollLabel): ?>
                                        <div>
                                            <div class="text-center fw-bold text-secondary text-uppercase text-truncate mb-2 pb-1 border-bottom qr-lbl-concern" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                                <?= e($billConcernName) ?>
                                            </div>
                                            <div class="d-flex justify-content-start align-items-center gap-3 py-1">
                                                <div class="d-flex flex-column align-items-center flex-shrink-0">
                                                    <div class="panel-qr-canvas p-1 bg-white border rounded" data-code="<?= e($q['qr_code']) ?>" style="width: 84px; height: 84px; display: flex; align-items: center; justify-content: center;"></div>
                                                    <div class="font-monospace fw-bold text-dark mt-1 qr-lbl-code" style="font-size: 11.5px; letter-spacing: 0.4px;"><?= e($itemVarCode !== '' ? $itemVarCode : ('VID: #' . $itemVarId)) ?></div>
                                                </div>
                                                <div class="min-w-0 text-start">
                                                    <?php if ($brandDisplay !== ''): ?>
                                                        <div class="small text-muted text-truncate"><?= e($brandDisplay) ?></div>
                                                    <?php endif; ?>
                                                    <div class="fw-bold text-dark text-truncate" style="font-size: 13px;"><?= e($item['item_name']) ?></div>
                                                    <?php if ($attrText !== ''): ?>
                                                        <div class="small text-dark text-truncate"><?= e($attrText) ?></div>
                                                    <?php endif; ?>
                                                    <?php if ($designText !== ''): ?>
                                                        <div class="small text-muted text-truncate"><?= e($designText) ?></div>
                                                    <?php endif; ?>
                                                    <?php if ($rollMonthYear !== ''): ?>
                                                        <div class="small fw-semibold text-primary font-monospace"><?= e($rollMonthYear) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div>
                                            <div class="text-center fw-bold text-secondary text-uppercase text-truncate mb-2 pb-1 border-bottom qr-lbl-concern" style="font-size: 11.5px; letter-spacing: 0.5px;">
                                                <?= e($billConcernName) ?>
                                            </div>
                                            <div class="d-flex justify-content-center align-items-center gap-3 py-1">
                                                <div class="d-flex flex-column align-items-center flex-shrink-0">
                                                    <div class="panel-qr-canvas p-1 bg-white border rounded" data-code="<?= e($cardQrCode) ?>" style="width: 84px; height: 84px; display: flex; align-items: center; justify-content: center;"></div>
                                                    <?php if ($itemVarCode !== ''): ?>
                                                        <div class="font-monospace fw-bold text-dark mt-1 qr-lbl-code" style="font-size: 11.5px; letter-spacing: 0.4px;"><?= e($itemVarCode) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="min-w-0 text-start">
                                                    <?php if ($brandDisplay !== ''): ?>
                                                        <div class="fw-bolder text-truncate text-uppercase qr-lbl-brand" style="font-size: 13.5px; letter-spacing: 0.3px; color: #881337;">
                                                            <?= e($brandDisplay) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="fw-semibold text-dark text-truncate mb-1 qr-lbl-product" style="font-size: 11.5px;">
                                                        <?= e($item['item_name']) ?>
                                                    </div>
                                                    <?php if ($attrText !== ''): ?>
                                                        <div class="fw-semibold text-dark mb-1 qr-lbl-attrs" style="font-size: 12.5px;">
                                                            <?= e($attrText) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($dateCaption !== ''): ?>
                                                        <div class="fw-semibold text-secondary mb-0.5 qr-lbl-dates" style="font-size: 10.5px;">
                                                            <?= e($dateCaption) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($mrpNum > $spNum && $mrpNum > 0): ?>
                                                        <div class="text-muted text-decoration-line-through mb-0 qr-lbl-mrp" style="font-size: 12px;">
                                                            MRP: <?= formatCurrency($mrpNum) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($spNum > 0): ?>
                                                        <div class="fw-bold qr-lbl-price" style="font-size: 13.5px; color: #15803d;">
                                                            Disc: <?= formatCurrency($spNum) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex align-items-center justify-content-end gap-1 pt-2 mt-2 border-top no-print">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="copyMappingQrCode('<?= e(addslashes($cardQrCode)) ?>', this)" title="Copy QR Code">
                                                <i class="bi bi-clipboard"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="printSingleMappingQr(this)" title="Print Label">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if (!$viewOnly && empty($item['stock_added'])): ?>
                        <div class="input-group input-group-sm" style="max-width: 340px;">
                            <span class="input-group-text bg-light"><i class="bi bi-building me-1"></i>Stock to:</span>
                            <select class="form-select" id="whSelect_<?= (int)$item['qr_generation_id'] ?>">
                                <?php foreach (($concerns ?? []) as $con): ?>
                                    <option value="concern:<?= (int)$con['id'] ?>"><?= e(!empty($con['code']) ? $con['code'] . ' - ' . $con['name'] : $con['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="button" class="btn btn-sm btn-success btn-add-inventory-draft"
                                data-generation-id="<?= (int)$item['qr_generation_id'] ?>"
                                data-mapping-bill-id="<?= $mappingBillId ?>">
                            <i class="bi bi-box-seam me-1"></i>Add Selected to Inventory
                        </button>
                    <?php elseif (!empty($item['stock_added'])): ?>
                        <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Stock already added to warehouse</span>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-primary btn-sm btn-print-tsc-batch" data-generation-id="<?= (int)$item['qr_generation_id'] ?>">
                        <i class="bi bi-printer me-1"></i>Print Labels
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; endforeach; endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. TSC TE244 Printer & Dynamic Label Layout Config + Canvas Rendering
    const TSC_CFG_STORAGE_KEY = 'grm_tsc_label_config_v2';
    let lastActiveQrBatchModal = null;

    function getDefaultTscConfig() {
        return {
            widthMm: 41,
            heightMm: 24,
            columns: 2,
            gapMm: 2,
            col2Shift: 0,
            qrX: 16,
            qrY: 34,
            qrSize: 3,
            subX: 16,
            subY: 128,
            textX: 116,
            fontSize: 2,
            headerY: 14,
            titleY: 34,
            varY: 58,
            dateY: 82,
            mrpY: 100,
            spY: 120
        };
    }

    function getSavedTscConfig() {
        const def = getDefaultTscConfig();
        try {
            const raw = localStorage.getItem(TSC_CFG_STORAGE_KEY);
            if (!raw) return def;
            return Object.assign({}, def, JSON.parse(raw));
        } catch (e) {
            return def;
        }
    }

    function readTscConfigFromInputs() {
        const num = (id, fb) => {
            const v = parseFloat(document.getElementById(id)?.value);
            return Number.isFinite(v) ? v : fb;
        };
        const def = getDefaultTscConfig();
        return {
            widthMm: num('tscWidthMm', def.widthMm),
            heightMm: num('tscHeightMm', def.heightMm),
            columns: parseInt(document.getElementById('tscColumns')?.value || String(def.columns), 10) || 2,
            gapMm: num('tscGapMm', def.gapMm),
            col2Shift: num('tscCol2Shift', def.col2Shift),
            qrX: num('tscQrX', def.qrX),
            qrY: num('tscQrY', def.qrY),
            qrSize: parseInt(document.getElementById('tscQrSize')?.value || String(def.qrSize), 10) || 3,
            subX: num('tscSubX', def.subX),
            subY: num('tscSubY', def.subY),
            textX: num('tscTextX', def.textX),
            fontSize: parseInt(document.getElementById('tscFontSize')?.value || String(def.fontSize), 10) || 2,
            headerY: num('tscHeaderY', def.headerY),
            titleY: num('tscTitleY', def.titleY),
            varY: num('tscVarY', def.varY),
            dateY: num('tscDateY', def.dateY),
            mrpY: num('tscMrpY', def.mrpY),
            spY: num('tscSpY', def.spY)
        };
    }

    function writeTscConfigToInputs(cfg) {
        const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val; };
        setVal('tscWidthMm', cfg.widthMm);
        setVal('tscHeightMm', cfg.heightMm);
        setVal('tscColumns', String(cfg.columns));
        setVal('tscGapMm', cfg.gapMm);
        setVal('tscCol2Shift', cfg.col2Shift);
        setVal('tscQrX', cfg.qrX);
        setVal('tscQrY', cfg.qrY);
        setVal('tscQrSize', String(cfg.qrSize));
        setVal('tscSubX', cfg.subX);
        setVal('tscSubY', cfg.subY);
        setVal('tscTextX', cfg.textX);
        setVal('tscFontSize', String(cfg.fontSize));
        setVal('tscHeaderY', cfg.headerY);
        setVal('tscTitleY', cfg.titleY);
        setVal('tscVarY', cfg.varY);
        setVal('tscDateY', cfg.dateY);
        setVal('tscMrpY', cfg.mrpY);
        setVal('tscSpY', cfg.spY);
    }

    function renderTscStickerHtml(cfg, data, labelBadge = '') {
        const scale = 0.85;
        const widthMm = Math.max(15, Number(cfg.widthMm || 41));
        const heightMm = Math.max(15, Number(cfg.heightMm || 24));
        const colDots = Math.round(widthMm * 8);
        const heightDots = Math.round(heightMm * 8);
        const stickerW = Math.round(colDots * scale);
        const stickerH = Math.round(heightDots * scale);
        const qrDots = Math.max(36, Math.min(130, (parseInt(cfg.qrSize, 10) || 3) * 25));
        const qrPx = Math.round(qrDots * scale);
        const fontNum = parseInt(cfg.fontSize, 10) || 2;
        const fontPx = Math.round(({ 1: 11, 2: 14, 3: 17, 4: 21 }[fontNum] || 14) * scale);
        const smallFontPx = Math.max(8, Math.round(10 * scale));
        const esc = (v) => String(v || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

        const isCol2 = data.colIndex === 2;
        const shiftPx = isCol2 ? Math.round((Number(cfg.col2Shift) || 0) * scale) : 0;
        const qrLeft = Math.round((Number(cfg.qrX) || 0) * scale) + shiftPx;
        const qrTop = Math.round((Number(cfg.qrY) || 0) * scale);
        const subLeft = Math.round((Number(cfg.subX) || 0) * scale) + shiftPx;
        const subTop = Math.round((Number(cfg.subY) || 0) * scale);
        const txtLeft = Math.round((Number(cfg.textX) || 0) * scale) + shiftPx;
        const txtMaxW = Math.max(40, stickerW - txtLeft - 6);
        const headerDotsY = Number.isFinite(Number(cfg.headerY)) ? Number(cfg.headerY) : 14;
        const headerTop = Math.round(headerDotsY * scale);
        const titleTop = Math.round((Number(cfg.titleY) || 0) * scale);
        const varTop = Math.round((Number(cfg.varY) || 0) * scale);
        const dateDotsY = Number.isFinite(Number(cfg.dateY)) ? Number(cfg.dateY) : 82;
        const dateTop = Math.round(dateDotsY * scale);
        const mrpTop = Math.round((Number(cfg.mrpY) || 0) * scale);
        const spTop = Math.round((Number(cfg.spY) || 0) * scale);

        const brandTxt = String(data.brand || '').trim();
        const prodTxt = String(data.productName || data.subSubcategory || 'PRODUCT').trim();
        const titleTxt = esc((brandTxt ? (brandTxt + ' ' + prodTxt) : prodTxt).slice(0, 22));
        const attrs = esc((data.attributes || '').slice(0, 22));
        const dateRaw = String(data.dateCaption || '').trim();
        const purAlphaM = dateRaw.match(/^(?:Pur:\s*)?([A-L]\d{2})$/i);
        const purM = dateRaw.match(/Pur:\s*(\d{2})\/(\d{4})/i);
        const dateCap = esc(purAlphaM ? purAlphaM[1].toUpperCase() : (purM ? `Pur: ${purM[1]}/${purM[2]}` : dateRaw.replace(/\s*\|\s*Exp:\s*.*$/i, '').slice(0, 24)));
        const mrp = esc(data.mrp || '');
        const sp = esc(data.sellingPrice || '');
        const code = esc(data.qrCode || '');
        const shortSub = esc(String(data.vid || data.qrCode || '').replace(/^(?:Pur|Exp):[^-]+\s*-\s*/i, '').trim());
        const concern = esc((data.concern || <?= json_encode($billConcernName) ?>).slice(0, 28));
        const showConcern = Boolean(concern) && headerDotsY >= 0;

        return `
            <div class="border rounded bg-white shadow-sm position-relative overflow-hidden" style="width:${stickerW}px;height:${stickerH}px;flex-shrink:0;">
                ${labelBadge ? `<span class="badge bg-light text-secondary border position-absolute" style="top:2px;right:4px;font-size:8px;z-index:3;opacity:0.85;">${esc(labelBadge)}</span>` : ''}
                ${showConcern ? `<div class="position-absolute fw-bold text-secondary text-uppercase text-truncate" style="left:${qrLeft}px;top:${headerTop}px;max-width:${stickerW - Math.max(0, qrLeft) - 8}px;font-size:${smallFontPx}px;line-height:1.1;">${concern}</div>` : ''}
                <div class="position-absolute border rounded d-flex align-items-center justify-content-center bg-white tsc-qr-target" data-code="${code}" data-qr-px="${qrPx}" style="left:${qrLeft}px;top:${qrTop}px;width:${qrPx}px;height:${qrPx}px;"></div>
                <div class="position-absolute font-monospace fw-bold text-dark text-truncate" style="left:${subLeft}px;top:${subTop}px;max-width:${Math.max(36, txtLeft - subLeft - 4)}px;font-size:${smallFontPx}px;line-height:1.1;">${shortSub || code}</div>
                <div class="position-absolute fw-bold text-uppercase text-truncate" style="left:${txtLeft}px;top:${titleTop}px;max-width:${txtMaxW}px;font-size:${fontPx}px;line-height:1.1;color:#881337;">${titleTxt}</div>
                <div class="position-absolute fw-semibold text-dark text-truncate" style="left:${txtLeft}px;top:${varTop}px;max-width:${txtMaxW}px;font-size:${fontPx}px;line-height:1.1;">${attrs}</div>
                ${dateCap ? `<div class="position-absolute fw-semibold text-secondary text-truncate" style="left:${txtLeft}px;top:${dateTop}px;max-width:${txtMaxW}px;font-size:${smallFontPx}px;line-height:1.1;">${dateCap}</div>` : ''}
                ${mrp ? `<div class="position-absolute text-muted text-decoration-line-through text-truncate" style="left:${txtLeft}px;top:${mrpTop}px;max-width:${txtMaxW}px;font-size:${smallFontPx}px;line-height:1.1;">MRP: ${mrp}</div>` : ''}
                ${sp ? `<div class="position-absolute fw-bold text-truncate" style="left:${txtLeft}px;top:${spTop}px;max-width:${txtMaxW}px;font-size:${fontPx}px;line-height:1.1;color:#15803d;">Disc: ${sp}</div>` : ''}
            </div>
        `;
    }

    function renderTscLivePreview(cfg) {
        const stage = document.getElementById('tscLivePreviewStage');
        const badge = document.getElementById('tscPreviewBadge');
        const caption = document.getElementById('tscPreviewCaption');
        if (!stage) return;

        const isDual = cfg.columns === 2;
        const totalW = isDual ? (cfg.widthMm * 2 + cfg.gapMm) : cfg.widthMm;
        const scale = 0.85;
        stage.style.gap = Math.max(4, Math.round(cfg.gapMm * 8 * scale)) + 'px';
        if (badge) badge.textContent = `${isDual ? 'Dual Roll' : 'Single Roll'} ${cfg.widthMm}×${cfg.heightMm}mm (Total ${totalW}mm)`;
        if (caption) caption.innerHTML = `<i class="bi bi-info-circle me-1"></i>Scale preview (${Math.round(cfg.widthMm * 8)}×${Math.round(cfg.heightMm * 8)} dots) · Col 2 shift: ${cfg.col2Shift} dots.`;

        const sampleContainer = lastActiveQrBatchModal || document.querySelector('[id^="modalQrBatch_"]');
        const sampleCards = sampleContainer ? sampleContainer.querySelectorAll('.qr-label-card') : [];
        const c1 = sampleCards[0]?.dataset || {};
        const c2 = sampleCards[1]?.dataset || c1;

        const nowDt = new Date();
        const defaultAlphaDate = String.fromCharCode(65 + nowDt.getMonth()) + String(nowDt.getFullYear()).slice(-2);

        const d1 = {
            concern: c1.concern || <?= json_encode($billConcernName) ?>,
            brand: c1.brand || '',
            subSubcategory: c1.subSubcategory || '',
            productName: c1.productName || 'GRM WAREHOUSE',
            attributes: c1.attributes || 'S-BLUE',
            dateCaption: c1.dateCaption || defaultAlphaDate,
            mrp: c1.mrp || '₹1,000',
            sellingPrice: c1.sellingPrice || '₹500',
            qrCode: c1.qrCode || 'V0001',
            vid: c1.vid || c1.qrCode || 'V0001',
            colIndex: 1
        };
        const d2 = {
            concern: c2.concern || <?= json_encode($billConcernName) ?>,
            brand: c2.brand || '',
            subSubcategory: c2.subSubcategory || '',
            productName: c2.productName || 'GRM WAREHOUSE',
            attributes: c2.attributes || 'S-BLUE',
            dateCaption: c2.dateCaption || d1.dateCaption || defaultAlphaDate,
            mrp: c2.mrp || '₹1,000',
            sellingPrice: c2.sellingPrice || '₹500',
            qrCode: c2.qrCode || 'V0002',
            vid: c2.vid || c2.qrCode || 'V0002',
            colIndex: 2
        };

        stage.innerHTML = renderTscStickerHtml(cfg, d1, '#1') + (isDual ? renderTscStickerHtml(cfg, d2, '#2') : '');
        stage.querySelectorAll('.tsc-qr-target').forEach(el => {
            const qrPx = parseInt(el.dataset.qrPx || '48', 10);
            el.innerHTML = '';
            new QRCode(el, {
                text: el.dataset.code || 'QR',
                width: Math.max(24, qrPx - 4),
                height: Math.max(24, qrPx - 4),
                correctLevel: QRCode.CorrectLevel.M
            });
        });
    }

    <?php
        $dbPrinterVersions = SettingsService::getPrinterVersions();
        $dbActivePrinterCfg = !empty($dbPrinterVersions) ? SettingsService::getActivePrinterConfig() : null;
    ?>
    (function syncDbPrinterConfigToLocal() {
        const dbVers = <?= json_encode($dbPrinterVersions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        const dbActive = <?= json_encode($dbActivePrinterCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        try {
            if (Array.isArray(dbVers) && dbVers.length) {
                localStorage.setItem('tsc_printer_versions_v1', JSON.stringify(dbVers));
            }
            if (dbActive && typeof dbActive === 'object') {
                localStorage.setItem('tsc_te244_label_config_v1', JSON.stringify(dbActive));
            }
        } catch (e) {}
    })();

    function applyTscConfigToModal(modalEl) {
        if (!modalEl) return;
        let rawCfg = {};
        let activeVerName = '';
        try {
            rawCfg = JSON.parse(localStorage.getItem('tsc_te244_label_config_v1') || '{}');
            const vers = JSON.parse(localStorage.getItem('tsc_printer_versions_v1') || '[]');
            const act = Array.isArray(vers) ? vers.find(v => v.active) : null;
            if (act && act.name) activeVerName = act.name;
        } catch (e) {}
        const cfg = { ...getSavedTscConfig(), ...rawCfg };
        const qrCell = cfg.qrCell || cfg.qrSize || 3;
        const summary = modalEl.querySelector('.tsc-active-summary');
        if (summary) {
            summary.textContent = (activeVerName ? activeVerName + ' · ' : '') + `${cfg.columns === 2 ? 'Dual Roll' : 'Single Roll'} ${cfg.widthMm}mm × ${cfg.heightMm}mm · QR Size ${qrCell}`;
        }

        const dotsW = Math.round((cfg.widthMm || 40) * 8);
        const dotsH = Math.round((cfg.heightMm || 25) * 8);
        const scale = Math.min(1.15, 300 / dotsW);
        const pxW = Math.round(dotsW * scale);
        const pxH = Math.round(dotsH * scale);
        const qrPx = Math.round((qrCell * 25) * scale);
        const ptToPx = (pt) => (pt * 2.822 * scale).toFixed(1);

        const genId = (modalEl.id || '').replace('modalQrBatch_', '');
        const countInput = genId ? document.querySelector('.qr-print-count-input[data-generation-id="' + genId + '"]') : null;
        const rowEl = modalEl.querySelector('.row.g-3');
        if (rowEl && countInput) {
            rowEl.querySelectorAll('.qr-cloned-col').forEach(el => el.remove());
            const baseCols = Array.from(rowEl.children).filter(el => el.querySelector('.qr-label-card'));
            const requestedCount = parseInt(countInput.value, 10);
            const totalToShow = (Number.isFinite(requestedCount) && requestedCount > 0) ? requestedCount : baseCols.length;
            if (baseCols.length > 0 && totalToShow > baseCols.length) {
                for (let i = baseCols.length; i < totalToShow; i++) {
                    const clone = baseCols[i % baseCols.length].cloneNode(true);
                    clone.classList.add('qr-cloned-col');
                    rowEl.appendChild(clone);
                }
            }
            const allCards = Array.from(rowEl.querySelectorAll('.qr-label-card'));
            allCards.forEach((c, idx) => {
                const lbl = c.querySelector('.card-header span.text-secondary');
                if (lbl) lbl.textContent = `Label #${idx + 1} of ${allCards.length}`;
            });
            const genHeading = modalEl.querySelector('h6.text-uppercase.text-muted');
            if (genHeading) {
                genHeading.innerHTML = `<i class="bi bi-upc-scan me-1 text-primary"></i>Generated Labels (${allCards.length})`;
            }
        }

        modalEl.querySelectorAll('.qr-label-card').forEach(card => {
            const body = card.querySelector('.card-body');
            if (!body) return;
            const d = card.dataset || {};
            const code = d.qrCode || '';
            const vid = d.vid || code;
            const title = d.productName || d.subSubcategory || d.brand || '';
            const variant = d.attributes || '';
            const dateCap = d.dateCaption || d.monthYear || '';
            const mrp = d.mrp ? `MRP: ${d.mrp}` : '';
            const disc = d.sellingPrice ? `Disc: ${d.sellingPrice}` : '';

            let stage = body.querySelector('.qr-ver-preview-box');
            if (!stage) {
                const firstChild = body.firstElementChild;
                if (firstChild) firstChild.style.display = 'none';
                stage = document.createElement('div');
                stage.className = 'qr-ver-preview-box d-flex justify-content-center my-2';
                body.insertBefore(stage, body.firstChild);
            }
            stage.innerHTML = `
                <div style="position:relative;width:${pxW}px;height:${pxH}px;background:#fff;overflow:hidden;flex-shrink:0;font-family:Arial,sans-serif;line-height:1.1;">
                    <div class="panel-qr-canvas" data-code="${code}" style="position:absolute;left:${Math.round((cfg.qrX ?? 16) * scale)}px;top:${Math.round((cfg.qrY ?? 34) * scale)}px;width:${qrPx}px;height:${qrPx}px;display:flex;align-items:center;justify-content:center;"></div>
                    ${cfg.showCode !== false && vid ? `<div style="position:absolute;left:${Math.round((cfg.codeX ?? 16) * scale)}px;top:${Math.round((cfg.codeY ?? 128) * scale)}px;font-size:8px;font-family:monospace;white-space:nowrap;">${vid}</div>` : ''}
                    ${cfg.showHeader !== false && cfg.headerText ? `<div style="position:absolute;left:${Math.round((cfg.headerX ?? cfg.textX ?? 116) * scale)}px;top:${Math.round((cfg.headerY ?? 14) * scale)}px;font-size:${ptToPx(cfg.headerFont ?? 6)}px;font-weight:700;color:#475569;white-space:nowrap;">${cfg.headerText}</div>` : ''}
                    ${title ? `<div style="position:absolute;left:${Math.round((cfg.titleX ?? cfg.textX ?? 116) * scale)}px;top:${Math.round((cfg.titleY ?? 34) * scale)}px;font-size:${ptToPx(cfg.titleFont ?? 7)}px;font-weight:700;color:var(--primary);white-space:nowrap;">${title}</div>` : ''}
                    ${variant ? `<div style="position:absolute;left:${Math.round((cfg.variantX ?? cfg.textX ?? 116) * scale)}px;top:${Math.round((cfg.variantY ?? 58) * scale)}px;font-size:${ptToPx(cfg.variantFont ?? 6)}px;white-space:nowrap;">${variant}</div>` : ''}
                    ${cfg.showDate !== false && dateCap ? `<div style="position:absolute;left:${Math.round((cfg.dateX ?? cfg.textX ?? 116) * scale)}px;top:${Math.round((cfg.dateY ?? 84) * scale)}px;font-size:${ptToPx(cfg.dateFont ?? 5.5)}px;color:#64748b;white-space:nowrap;">${dateCap}</div>` : ''}
                    ${cfg.showMrp !== false && mrp ? `<div style="position:absolute;left:${Math.round((cfg.mrpX ?? cfg.textX ?? 116) * scale)}px;top:${Math.round((cfg.mrpY ?? 106) * scale)}px;font-size:${ptToPx(cfg.mrpFont ?? 6)}px;white-space:nowrap;">${mrp}</div>` : ''}
                    ${cfg.showDisc !== false && disc ? `<div style="position:absolute;left:${Math.round((cfg.discX ?? cfg.textX ?? 116) * scale)}px;top:${Math.round((cfg.discY ?? 128) * scale)}px;font-size:${ptToPx(cfg.discFont ?? 6)}px;font-weight:700;color:#16a34a;white-space:nowrap;">${disc}</div>` : ''}
                </div>`;

            const qrEl = stage.querySelector('.panel-qr-canvas');
            if (qrEl && typeof QRCode !== 'undefined') {
                new QRCode(qrEl, {
                    text: code,
                    width: qrPx,
                    height: qrPx,
                    colorDark: '#111827',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                qrEl.querySelectorAll('img').forEach(im => im.style.setProperty('display', 'none', 'important'));
            }
        });
    }

    window.copyMappingQrCode = function (code, btn) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(() => {
                if (btn) {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
                    setTimeout(() => { btn.innerHTML = orig; }, 1200);
                }
            }).catch(() => {});
        }
    };

    function buildMappingTscLabel(card) {
        const d = card?.dataset || {};
        const code = d.qrCode || '';
        const isRollOnly = (d.itemType || '').toUpperCase() === 'FABRIC_ROLL';
        const subtitle = isRollOnly
            ? ((d.monthYear ? d.monthYear + ' - ' : '') + (d.vid || code))
            : (d.vid || code);
        return {
            code,
            subtitle,
            itemType: d.itemType || '',
            concern: d.concern || <?= json_encode($billConcernName) ?>,
            brand: d.brand || '',
            productName: d.productName || d.subSubcategory || '',
            attributes: d.attributes || '',
            dateCaption: d.dateCaption || '',
            mrp: d.mrp || '',
            sellingPrice: d.sellingPrice || ''
        };
    }

    window.printSingleMappingQr = async function (btn) {
        const card = btn?.closest('.qr-label-card');
        if (!card) return;
        const cfg = getSavedTscConfig();
        await window.TscWebUsb.printDirect([buildMappingTscLabel(card)], cfg);
    };

    document.querySelectorAll('[id^="modalQrBatch_"]').forEach(function(modalEl) {
        modalEl.addEventListener('show.bs.modal', function () {
            const mainEl = document.querySelector('.main-content');
            const mainLeft = mainEl ? Math.max(0, Math.round(mainEl.getBoundingClientRect().left)) : 0;
            modalEl.style.paddingLeft = mainLeft > 0 ? (mainLeft + 'px') : '';
            const dlg = modalEl.querySelector('.modal-dialog');
            if (dlg) {
                dlg.style.maxWidth = mainLeft > 0 ? `calc(100vw - ${mainLeft + 32}px)` : 'min(96vw, 1280px)';
            }

            // Respect QR COUNT input when opening View QR modal
            const genId = modalEl.id.replace('modalQrBatch_', '');
            const countInput = document.querySelector('.qr-print-count-input[data-generation-id="' + genId + '"]');
            if (countInput) {
                const desiredCount = Math.max(1, parseInt(countInput.value, 10) || 1);
                const labelCols = modalEl.querySelectorAll('.qr-label-card');
                let visibleCount = 0;
                labelCols.forEach(function (card, idx) {
                    const col = card.closest('[class*="col-"]') || card;
                    if (idx < desiredCount) {
                        col.classList.remove('d-none');
                        visibleCount++;
                    } else {
                        col.classList.add('d-none');
                    }
                });
                const hdr = modalEl.querySelector('.qr-generated-labels-heading');
                if (hdr) {
                    hdr.innerHTML = `<i class="bi bi-qr-code me-1"></i>GENERATED LABELS (${visibleCount})`;
                }
            }
        });
        modalEl.addEventListener('shown.bs.modal', function () {
            lastActiveQrBatchModal = modalEl;
            applyTscConfigToModal(modalEl);
        });
        modalEl.addEventListener('hide.bs.modal', function () {
            if (document.activeElement && modalEl.contains(document.activeElement)) {
                document.activeElement.blur();
            }
        });
    });

    const tscConfigModalEl = document.getElementById('modalTscPrinterConfig');
    if (tscConfigModalEl) {
        tscConfigModalEl.addEventListener('hide.bs.modal', function () {
            if (document.activeElement && tscConfigModalEl.contains(document.activeElement)) {
                document.activeElement.blur();
            }
        });
        tscConfigModalEl.addEventListener('shown.bs.modal', function () {
            const cfg = getSavedTscConfig();
            writeTscConfigToInputs(cfg);
            renderTscLivePreview(cfg);
        });
        tscConfigModalEl.addEventListener('input', function (e) {
            if (e.target.classList.contains('tsc-cfg-input')) {
                renderTscLivePreview(readTscConfigFromInputs());
            }
        });
        tscConfigModalEl.addEventListener('change', function (e) {
            if (e.target.classList.contains('tsc-cfg-input')) {
                renderTscLivePreview(readTscConfigFromInputs());
            }
        });
    }

    document.getElementById('btnSaveTscConfig')?.addEventListener('click', function () {
        const cfg = readTscConfigFromInputs();
        try {
            localStorage.setItem(TSC_CFG_STORAGE_KEY, JSON.stringify(cfg));
        } catch (err) {}
        document.querySelectorAll('[id^="modalQrBatch_"]').forEach(m => applyTscConfigToModal(m));
        if (lastActiveQrBatchModal) {
            const badge = lastActiveQrBatchModal.querySelector('.qr-config-saved-badge');
            if (badge) {
                badge.classList.remove('d-none');
                setTimeout(() => badge.classList.add('d-none'), 3000);
            }
        }
        const cfgInst = bootstrap.Modal.getInstance(tscConfigModalEl);
        if (tscConfigModalEl && lastActiveQrBatchModal) {
            tscConfigModalEl.addEventListener('hidden.bs.modal', function () {
                bootstrap.Modal.getOrCreateInstance(lastActiveQrBatchModal).show();
            }, { once: true });
        }
        cfgInst?.hide();
    });

    document.getElementById('btnTscTestPrint')?.addEventListener('click', async function () {
        const cfg = readTscConfigFromInputs();
        const sampleCard = (lastActiveQrBatchModal || document.querySelector('[id^="modalQrBatch_"]'))?.querySelector('.qr-label-card');
        if (sampleCard) {
            await window.TscWebUsb.printDirect([buildMappingTscLabel(sampleCard)], cfg);
            return;
        }
        const nowTestDt = new Date();
        const testAlphaDate = String.fromCharCode(65 + nowTestDt.getMonth()) + String(nowTestDt.getFullYear()).slice(-2);
        await window.TscWebUsb.printDirect([{
            code: 'WMF92601',
            subtitle: 'WMF92601',
            concern: <?= json_encode($billConcernName) ?>,
            productName: 'GRM WAREHOUSE',
            attributes: 'S-BLUE',
            dateCaption: testAlphaDate,
            mrp: '1000',
            sellingPrice: '500'
        }], cfg);
    });

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('qr-print-count-input')) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        }
    });
    document.addEventListener('blur', function (e) {
        if (e.target.classList.contains('qr-print-count-input')) {
            const v = parseInt(e.target.value, 10);
            if (!v || v < 1) e.target.value = '1';
        }
    }, true);

    document.addEventListener('click', function (e) {
        const printBtn = e.target.closest('.btn-print-tsc-batch');
        if (!printBtn) return;
        const genId = printBtn.getAttribute('data-generation-id');
        const modalEl = document.getElementById('modalQrBatch_' + genId);
        if (!modalEl) return;
        applyTscConfigToModal(modalEl);

        setTimeout(() => {
            const cfg = getSavedTscConfig();
            const cards = Array.from(modalEl.querySelectorAll('.qr-label-card'));
            if (!cards.length) {
                showDraftModernAlert('No QR labels found to print.');
                return;
            }
            const countInput = document.querySelector('.qr-print-count-input[data-generation-id="' + genId + '"]');
            const requestedCount = countInput ? parseInt(countInput.value, 10) : cards.length;
            const totalToPrint = (Number.isFinite(requestedCount) && requestedCount > 0) ? requestedCount : cards.length;
            const printCards = Array.from({ length: totalToPrint }, (_, i) => cards[i % cards.length]);
            const batchLabels = printCards.map(c => buildMappingTscLabel(c));

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            setTimeout(() => { window.print(); }, 250);
        }, 80);
    });

    window.addEventListener('beforeprint', function () {
        const openModal = document.querySelector('[id^="modalQrBatch_"].show');
        if (!openModal) return;
        const cards = Array.from(openModal.querySelectorAll('.qr-label-card'));
        if (!cards.length) return;
        const genId = (openModal.id || '').replace('modalQrBatch_', '');
        const countInput = genId ? document.querySelector('.qr-print-count-input[data-generation-id="' + genId + '"]') : null;
        const requestedCount = countInput ? parseInt(countInput.value, 10) : cards.length;
        const totalToPrint = (Number.isFinite(requestedCount) && requestedCount > 0) ? requestedCount : cards.length;
        const printCards = Array.from({ length: totalToPrint }, (_, i) => cards[i % cards.length]);
        let rawCfg = {};
        try { rawCfg = JSON.parse(localStorage.getItem('tsc_te244_label_config_v1') || '{}'); } catch (e) {}
        const c = { ...getSavedTscConfig(), ...rawCfg };
        const cols = c.columns === 2 ? 2 : 1;
        const totalW = cols === 2 ? (c.widthMm * 2 + c.gapMm) : c.widthMm;
        const mmPerDot = 1 / 8;
        const qrMm = (c.qrCell * 25 * mmPerDot).toFixed(2);

        let stage = document.getElementById('pmPrintStage');
        if (!stage) {
            stage = document.createElement('div');
            stage.id = 'pmPrintStage';
            document.body.appendChild(stage);
        }
        let pageStyle = document.getElementById('pmPrintPageStyle');
        if (!pageStyle) {
            pageStyle = document.createElement('style');
            pageStyle.id = 'pmPrintPageStyle';
            document.head.appendChild(pageStyle);
        }
        pageStyle.textContent = `@page { size: ${totalW}mm ${c.heightMm}mm; margin: 0; }`;

        const mkLabel = (card) => {
            const d = card.dataset || {};
            const qrImg = card.querySelector('img')?.src || '';
            const title = d.productName || d.subSubcategory || d.brand || '';
            const variant = d.attributes || '';
            const code = d.vid || d.qrCode || '';
            const mrp = d.mrp ? `MRP: <span style="text-decoration:line-through;">${d.mrp}</span>` : '';
            const disc = d.sellingPrice ? `Disc: ${d.sellingPrice}` : '';
            return `
                <div style="position:relative;width:${c.widthMm}mm;height:${c.heightMm}mm;overflow:hidden;flex-shrink:0;background:#fff;color:#000;font-family:Arial,sans-serif;line-height:1.1;">
                    ${qrImg ? `<img src="${qrImg}" style="position:absolute;left:${(c.qrX * mmPerDot).toFixed(2)}mm;top:${(c.qrY * mmPerDot).toFixed(2)}mm;width:${qrMm}mm;height:${qrMm}mm;object-fit:contain;">` : ''}
                    ${c.showCode && code ? `<div style="position:absolute;left:${(c.codeX * mmPerDot).toFixed(2)}mm;top:${(c.codeY * mmPerDot).toFixed(2)}mm;font-size:6pt;font-family:monospace;white-space:nowrap;">${code}</div>` : ''}
                    ${c.showHeader && c.headerText ? `<div style="position:absolute;left:${((c.headerX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.headerY * mmPerDot).toFixed(2)}mm;font-size:${c.headerFont ?? 6}pt;font-weight:700;white-space:nowrap;">${c.headerText}</div>` : ''}
                    ${title ? `<div style="position:absolute;left:${((c.titleX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.titleY * mmPerDot).toFixed(2)}mm;font-size:${c.titleFont ?? 7}pt;font-weight:700;white-space:nowrap;">${title}</div>` : ''}
                    ${variant ? `<div style="position:absolute;left:${((c.variantX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.variantY * mmPerDot).toFixed(2)}mm;font-size:${c.variantFont ?? 6}pt;white-space:nowrap;">${variant}</div>` : ''}
                    ${c.showDate && d.dateCaption ? `<div style="position:absolute;left:${((c.dateX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.dateY * mmPerDot).toFixed(2)}mm;font-size:${c.dateFont ?? 5.5}pt;white-space:nowrap;">${d.dateCaption}</div>` : ''}
                    ${c.showMrp && mrp ? `<div style="position:absolute;left:${((c.mrpX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.mrpY * mmPerDot).toFixed(2)}mm;font-size:${c.mrpFont ?? 6}pt;white-space:nowrap;">${mrp}</div>` : ''}
                    ${c.showDisc && disc ? `<div style="position:absolute;left:${((c.discX ?? c.textX) * mmPerDot).toFixed(2)}mm;top:${(c.discY * mmPerDot).toFixed(2)}mm;font-size:${c.discFont ?? 6}pt;font-weight:700;white-space:nowrap;">${disc}</div>` : ''}
                </div>`;
        };

        let rowsHtml = '';
        for (let i = 0; i < printCards.length; i += cols) {
            const rowCards = printCards.slice(i, i + cols).map(mkLabel).join('');
            rowsHtml += `<div style="display:flex;gap:${c.gapMm}mm;width:${totalW}mm;height:${c.heightMm}mm;page-break-after:always;break-after:page;">${rowCards}</div>`;
        }
        stage.innerHTML = rowsHtml;
        document.body.classList.add('pm-printing-qr');
    });

    window.addEventListener('afterprint', function () {
        document.body.classList.remove('pm-printing-qr');
        const stage = document.getElementById('pmPrintStage');
        if (stage) stage.innerHTML = '';
    });

    // 2. Auto-open QR modal if 'open_qr' parameter is present in URL
    const urlParams = new URLSearchParams(window.location.search);
    const openQrId = urlParams.get('open_qr');
    if (openQrId) {
        const modalTarget = document.getElementById('modalQrBatch_' + openQrId);
        if (modalTarget) {
            const modalInstance = new bootstrap.Modal(modalTarget);
            modalInstance.show();
        }
    }

    // 3. In-panel AJAX Add to Inventory (supports single or multiple selected QR batches)
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-add-inventory-draft');
        if (!btn) return;

        const genId = btn.getAttribute('data-generation-id');
        const mappingBillId = btn.getAttribute('data-mapping-bill-id');
        const modalEl = btn.closest('.modal');
        const whSelect = document.getElementById('whSelect_' + genId);
        const stockTarget = whSelect ? whSelect.value : '';
        if (!stockTarget) {
            showDraftModernAlert('Please select a Concern / Warehouse in "Stock to:" first.');
            return;
        }

        const checkedGenIds = modalEl
            ? Array.from(modalEl.querySelectorAll('.qr-stock-select-chk:checked')).map(cb => cb.value).filter(Boolean)
            : [];
        const targetGenIds = checkedGenIds.length ? checkedGenIds : [genId];

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Adding...';

        const formData = new FormData();
        formData.append('generation_id', targetGenIds[0]);
        formData.append('generation_ids', targetGenIds.join(','));
        formData.append('stock_target', stockTarget);
        if (stockTarget.startsWith('wh:')) {
            formData.append('warehouse_id', stockTarget.slice(3));
        }
        formData.append('mapping_bill_id', mappingBillId);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) formData.append('csrf_token', csrfToken);

        fetch('<?= url("api/purchases/mapping/add-to-stock") ?>', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                btn.className = 'btn btn-sm btn-success disabled';
                btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Stock Added';
                targetGenIds.forEach(function(gid) {
                    const statusEl = document.getElementById('modalStockStatus_' + gid);
                    if (statusEl) {
                        statusEl.innerHTML = '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Stocked</span>';
                    }
                    document.querySelectorAll('.qr-status-badge-' + gid).forEach(function(el) {
                        el.innerHTML = '<span class="badge bg-success">Stocked</span>';
                    });
                });
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                }
                showDraftModernAlert('Success: ' + (data.message || 'Stock added to inventory!'));
            } else {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-box-seam me-1"></i>Add Selected to Inventory';
                showDraftModernAlert('Error: ' + (data.message || 'Could not add stock.'));
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-box-seam me-1"></i>Add Selected to Inventory';
            showDraftModernAlert('Server error: ' + err.message);
        });
    });

    // 4. Fabric Roll Rows Dynamic Addition & AJAX Save
    const rollBody = document.getElementById('mappingRollRows');
    const defaultRollHsn = document.getElementById('defaultRollHsn');
    const defaultRollGst = document.getElementById('defaultRollGst');

    if (rollBody) {
        let nextRollIndex = 1;
        const addRolls = function(count) {
            const hsnVal = defaultRollHsn ? defaultRollHsn.value : '';
            const gstVal = defaultRollGst ? defaultRollGst.value : '5';
            const baseHsnSelect = rollBody.querySelector('.roll-hsn-select');
            const hsnOptionsHtml = baseHsnSelect ? baseHsnSelect.innerHTML : '<option value="">Select HSN</option>';

            for (let i = 0; i < count; i++) {
                const tr = document.createElement('tr');
                tr.className = 'mapping-roll-row';
                tr.innerHTML = `
                    <td></td>
                    <td><input class="form-control form-control-sm font-monospace" name="rolls[${nextRollIndex}][roll_code]" placeholder="ROLL-${String(nextRollIndex + 1).padStart(3, '0')}"></td>
                    <td><input class="form-control form-control-sm" name="rolls[${nextRollIndex}][color]" placeholder="Navy Blue" required></td>
                    <td><input class="form-control form-control-sm" name="rolls[${nextRollIndex}][design_name]" placeholder="Solid, Printed..."></td>
                    <td><input class="form-control form-control-sm roll-num-dec roll-weight" type="text" inputmode="decimal" autocomplete="off" name="rolls[${nextRollIndex}][weight_kg]" placeholder="22.50" required></td>
                    <td><input class="form-control form-control-sm roll-num-dec roll-rate" type="text" inputmode="decimal" autocomplete="off" name="rolls[${nextRollIndex}][rate]" placeholder="150.00" required></td>
                    <td><input class="form-control form-control-sm roll-gst-input roll-num-dec" type="text" inputmode="decimal" autocomplete="off" name="rolls[${nextRollIndex}][gst_rate]" value="${gstVal}"></td>
                    <td>
                        <select class="form-select form-select-sm font-monospace roll-hsn-select" name="rolls[${nextRollIndex}][hsn_code]">
                            ${hsnOptionsHtml}
                        </select>
                    </td>
                `;
                const newHsnSelect = tr.querySelector('.roll-hsn-select');
                if (newHsnSelect && hsnVal) {
                    newHsnSelect.value = hsnVal;
                }
                rollBody.appendChild(tr);
                nextRollIndex++;
            }
        };

        // HSN select change inside roll rows auto-updates that roll's GST %
        rollBody.addEventListener('change', function(event) {
            if (event.target.classList.contains('roll-hsn-select')) {
                const opt = event.target.options[event.target.selectedIndex];
                const gst = opt ? opt.getAttribute('data-gst') : null;
                const rRow = event.target.closest('tr');
                if (rRow && gst !== null && gst !== undefined && gst !== '') {
                    const gstInput = rRow.querySelector('.roll-gst-input');
                    if (gstInput) gstInput.value = gst;
                }
            }
        });

        // Default Roll HSN change auto-updates default GST and existing roll rows
        if (defaultRollHsn) {
            defaultRollHsn.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                const gst = opt ? opt.getAttribute('data-gst') : null;
                if (gst !== null && gst !== undefined && gst !== '' && defaultRollGst) {
                    defaultRollGst.value = gst;
                }
                const hVal = this.value;
                rollBody.querySelectorAll('.roll-hsn-select').forEach(function(sel) {
                    sel.value = hVal;
                    const rRow = sel.closest('tr');
                    if (rRow && gst !== null && gst !== undefined && gst !== '') {
                        const rGst = rRow.querySelector('.roll-gst-input');
                        if (rGst) rGst.value = gst;
                    }
                });
            });
        }

        // Live input validation on roll rows: numbers only
        rollBody.addEventListener('input', function(event) {
            if (event.target.classList.contains('roll-num-int')) {
                event.target.value = event.target.value.replace(/[^0-9]/g, '');
            } else if (event.target.classList.contains('roll-num-dec')) {
                event.target.value = event.target.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');
            }
        });

        if (defaultRollGst) {
            defaultRollGst.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');
            });
        }

        // Fabric Rolls: Category / Subcategory cascade & auto-loaded Color chips
        const rollCatSel = document.getElementById('rollCategory');
        const rollSubSel = document.getElementById('rollSubcategory');
        const rollSsSel = document.getElementById('rollSubSubcategory');
        const rollChipsWrap = document.getElementById('rollColorChipsWrap');
        const rollChipsEl = document.getElementById('rollColorChips');

        function renderRollColorChips() {
            if (!rollCatSel || !rollChipsWrap || !rollChipsEl) return;
            const cName = rollCatSel.selectedOptions[0]?.value ? rollCatSel.selectedOptions[0].textContent.trim().toLowerCase() : '';
            const sName = rollSubSel?.selectedOptions[0]?.value ? rollSubSel.selectedOptions[0].textContent.trim().toLowerCase() : '';
            const ssName = rollSsSel?.selectedOptions[0]?.value ? rollSsSel.selectedOptions[0].textContent.trim().toLowerCase() : '';

            if (!cName) {
                rollChipsWrap.classList.add('d-none');
                rollChipsEl.innerHTML = '';
                return;
            }
            rollChipsWrap.classList.remove('d-none');

            let attr = null;
            if (cName && sName && ssName && typeof draftCategoryAttrMap !== 'undefined' && draftCategoryAttrMap[`${cName}|${sName}|${ssName}`]) {
                attr = draftCategoryAttrMap[`${cName}|${sName}|${ssName}`];
            } else if (cName && sName && typeof draftCategoryAttrMap !== 'undefined' && draftCategoryAttrMap[`${cName}|${sName}`]) {
                attr = draftCategoryAttrMap[`${cName}|${sName}`];
            } else if (cName && typeof draftCategoryAttrMap !== 'undefined' && draftCategoryAttrMap[cName]) {
                attr = draftCategoryAttrMap[cName];
            }

            const masterColors = typeof draftMasterColors !== 'undefined' ? draftMasterColors : [];
            const colorList = (attr && attr.colors && attr.colors.length) ? attr.colors : masterColors;
            rollChipsEl.innerHTML = colorList.length
                ? colorList.map(col => `<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 small roll-color-chip" data-val="${String(col).replace(/"/g, '&quot;')}">${col}</button>`).join('')
                : '<span class="small text-muted">No catalog colors for this category yet — type directly in Color / Shade below.</span>';
        }

        rollCatSel?.addEventListener('change', function() {
            const catId = this.value;
            if (rollSubSel) {
                Array.from(rollSubSel.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.hidden = opt.dataset.parent !== catId;
                    if (opt.hidden && opt.selected) opt.selected = false;
                });
                rollSubSel.value = '';
            }
            if (rollSsSel) {
                Array.from(rollSsSel.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.hidden = true;
                    if (opt.selected) opt.selected = false;
                });
                rollSsSel.value = '';
            }
            renderRollColorChips();
        });

        rollSubSel?.addEventListener('change', function() {
            const subId = this.value;
            if (rollSsSel) {
                Array.from(rollSsSel.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.hidden = opt.dataset.parent !== subId;
                    if (opt.hidden && opt.selected) opt.selected = false;
                });
                rollSsSel.value = '';
            }
            renderRollColorChips();
        });

        rollSsSel?.addEventListener('change', renderRollColorChips);

        rollChipsEl?.addEventListener('click', function(e) {
            const chip = e.target.closest('.roll-color-chip');
            if (!chip) return;
            const colorVal = chip.dataset.val || '';
            const emptyColorInp = Array.from(rollBody.querySelectorAll('[name$="[color]"]')).find(inp => !inp.value.trim());
            if (emptyColorInp) {
                emptyColorInp.value = colorVal;
                emptyColorInp.focus();
            } else {
                addRolls(1);
                const lastRow = rollBody.querySelector('tr:last-child [name$="[color]"]');
                if (lastRow) lastRow.value = colorVal;
            }
        });
    }

    const draftRollsForm = document.getElementById('mappingDraftRollsForm');
    if (draftRollsForm) {
        draftRollsForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const fabricNameInput = draftRollsForm.querySelector('[name="fabric_name"]');
            const fabricName = (fabricNameInput?.value || '').trim();
            if (!fabricName) {
                showDraftModernAlert('Validation Error: Please enter Fabric / Material Name.');
                fabricNameInput?.focus();
                return;
            }

            const colorInput = draftRollsForm.querySelector('[name$="[color]"]');
            const weightInput = draftRollsForm.querySelector('[name$="[weight_kg]"]');
            const rateInput = draftRollsForm.querySelector('[name$="[rate]"]');
            const gstInput = draftRollsForm.querySelector('[name$="[gst_rate]"]');

            const colorVal = (colorInput?.value || '').trim();
            const weightVal = parseFloat(weightInput?.value || '0') || 0;
            const rateVal = parseFloat(rateInput?.value || '0') || 0;
            const gstVal = parseFloat(gstInput?.value || '0') || 0;

            if (!colorVal) {
                showDraftModernAlert('Validation Error: Please enter Color / Shade.');
                colorInput?.focus();
                return;
            }
            if (weightVal <= 0) {
                showDraftModernAlert('Validation Error: Please enter a valid Weight (kg).');
                weightInput?.focus();
                return;
            }
            if (rateVal <= 0) {
                showDraftModernAlert('Validation Error: Please enter a valid Purchase Rate.');
                rateInput?.focus();
                return;
            }
            if (gstVal < 0 || gstVal > 100) {
                showDraftModernAlert('Validation Error: GST rate must be between 0 and 100%.');
                gstInput?.focus();
                return;
            }

            const submitBtn = draftRollsForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving Rolls...';
            }
            const resetRollsBtn = () => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-lightning-charge me-1"></i>Generate &amp; Save';
                }
            };
            window.ensureMappingDraftBeforeSubmit(draftRollsForm)
                .then(function(draftInfo) {
                    const activeDraftId = Number(draftInfo.id || window.__currentMappingBillId || 0);
                    if (activeDraftId > 0) {
                        try { sessionStorage.setItem('mapping_draft_active_tab_' + activeDraftId, 'tabFabricRollsBtn'); } catch (e) {}
                    }
                    const formData = new FormData(draftRollsForm);
                    return fetch(draftRollsForm.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    })
                    .then(window.parseJsonResponseSafe)
                    .then(function(data) {
                        if (data.success) {
                            resetRollsBtn();
                            if (Array.isArray(data.items) && typeof window.renderSavedVariantsTable === 'function') {
                                window.renderSavedVariantsTable(data.items);
                            }
                            if (draftInfo.isNew && draftInfo.id > 0) {
                                window.__currentMappingBillId = draftInfo.id;
                                draftRollsForm.action = '<?= url('purchases/mapping/draft/') ?>' + draftInfo.id + '/add-product';
                                if (window.history && typeof window.history.replaceState === 'function') {
                                    window.history.replaceState({}, '', '<?= url('purchases/mapping/draft/') ?>' + draftInfo.id);
                                }
                            }
                            const setField = (sel, val) => {
                                const el = draftRollsForm.querySelector(sel);
                                if (el) el.value = val;
                            };
                            const rollCount = Array.isArray(data.items)
                                ? data.items.filter(it => (it.item_type || '').toUpperCase() === 'FABRIC_ROLL').length
                                : 0;
                            setField('[name="rolls[0][roll_code]"]', 'ROLL-' + String(rollCount + 1).padStart(2, '0'));
                            setField('[name="fabric_name"]', '');
                            setField('[name="brand_name"]', '');
                            setField('[name="rolls[0][color]"]', '');
                            setField('[name="rolls[0][design_name]"]', '');
                            setField('[name="rolls[0][quantity]"]', '1');
                            setField('[name="rolls[0][weight_kg]"]', '');
                            setField('[name="rolls[0][rate]"]', '');
                            setField('[name="rolls[0][hsn_code]"]', '');
                            setField('[name="rolls[0][gst_type]"]', 'BOTH');
                            setField('[name="rolls[0][gst_rate]"]', '5');
                            const excRadio = draftRollsForm.querySelector('#draftRollGstExc');
                            if (excRadio) excRadio.checked = true;
                            draftRollsForm.querySelectorAll('tbody tr').forEach(function (tr, rIdx) {
                                if (rIdx > 0) { tr.remove(); return; }
                                tr.querySelectorAll('input').forEach(function (inp) {
                                    if (!inp.readOnly && inp.type !== 'hidden') inp.value = '';
                                });
                            });
                            const refreshDraftId = (draftInfo && draftInfo.id > 0) ? draftInfo.id : (window.__currentMappingBillId || 0);
                            const refreshUrl = refreshDraftId > 0 ? ('<?= url('purchases/mapping/draft/') ?>' + refreshDraftId) : null;
                            if (refreshDraftId > 0) {
                                try { sessionStorage.setItem('mapping_draft_active_tab_' + refreshDraftId, 'tabFabricRollsBtn'); } catch (e) {}
                            }
                            window.showDraftSuccessAndRefresh('Success: ' + data.message, refreshUrl);
                        } else {
                            resetRollsBtn();
                            showDraftModernAlert('Error: ' + (data.message || 'Failed to save rolls.'));
                        }
                    });
                })
                .catch(function(err) {
                    resetRollsBtn();
                    if (err && err.handled) return;
                    showDraftModernAlert('Server error: ' + (err?.message || 'Unable to save rolls.'));
                });
        });
    }

    // 5. AJAX Move to Purchase Handlers
    document.querySelectorAll('form[action$="/move"]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Moving...';
            }
            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(window.parseJsonResponseSafe)
            .then(function(data) {
                if (data.success) {
                    const alertModalEl = document.getElementById('draftModernAlertModal');
                    if (alertModalEl) {
                        alertModalEl.addEventListener('hidden.bs.modal', function () {
                            window.location.reload();
                        }, { once: true });
                    }
                    showDraftModernAlert('Success: ' + (data.message || 'Moved to Purchases successfully.'), 'Success', 'success');
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="bi bi-box-arrow-in-right me-1"></i>Move to Purchase';
                    }
                    showDraftModernAlert('Error: ' + (data.message || 'Failed to move to purchases.'));
                }
            })
            .catch(function(err) {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-box-arrow-in-right me-1"></i>Move to Purchase';
                }
                showDraftModernAlert('Server error: ' + err.message);
            });
        });
    });

    // 6. AJAX Generate All QRs
    document.querySelectorAll('form[action$="/generate-all-qr"]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Generating...';
            }
            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(window.parseJsonResponseSafe)
            .then(function(data) {
                if (data.success) {
                    window.showDraftSuccessAndRefresh('Success: ' + data.message);
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="bi bi-qr-code me-1"></i>Generate QR';
                    }
                    showDraftModernAlert('Error: ' + (data.message || 'QR generation failed.'));
                }
            })
            .catch(function(err) {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-qr-code me-1"></i>Generate QR';
                }
                showDraftModernAlert('Server error: ' + err.message);
            });
        });
    });
    // Compact Variant Attribute Generator (Category -> Subcategory -> Product Name + Dynamic Attributes + HSN Auto-Suggest + Direct Save)
    const draftCategoryAttrMap = <?= json_encode($categoryAttributesMap ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const draftMasterSizes = <?= json_encode(array_values(array_filter(array_map(static fn($s) => trim((string)($s['name'] ?? '')), $masterSizes ?? []))), JSON_UNESCAPED_UNICODE) ?>;
    const draftMasterColors = <?= json_encode(array_values(array_filter(array_map(static fn($c) => trim((string)($c['name'] ?? '')), $masterColors ?? []))), JSON_UNESCAPED_UNICODE) ?>;
    const draftHsnList = <?= json_encode((static function () use ($hsnList) {
        $seen = [];
        $unique = [];
        foreach (($hsnList ?? []) as $hsnItem) {
            $code = trim((string)($hsnItem['hsn_code'] ?? ''));
            if ($code === '' || isset($seen[$code])) continue;
            $seen[$code] = true;
            $unique[] = $hsnItem;
        }
        return $unique;
    })(), JSON_UNESCAPED_UNICODE) ?>;
    window.draftHsnList = draftHsnList;
    (function() {
        function syncHsnGstAndPreview(hsnInput) {
            if (!hsnInput) return;
            const code = String(hsnInput.value || '').trim();
            const match = draftHsnList.find(it => String(it.hsn_code || '').trim() === code);
            if (!match || match.gst_rate === null || match.gst_rate === undefined || match.gst_rate === '') return;
            const gstVal = parseFloat(match.gst_rate);
            if (isNaN(gstVal)) return;
            const isRoll = hsnInput.id === 'draftRollHsnInput';
            const gstInput = isRoll
                ? document.getElementById('draftRollGstRate')
                : (hsnInput.closest('.tp-product-card, .card, form')?.querySelector('.gen-gst'));
            if (gstInput) {
                gstInput.value = String(Number(gstVal.toFixed(2)));
                gstInput.dispatchEvent(new Event('input', { bubbles: true }));
                gstInput.dispatchEvent(new Event('change', { bubbles: true }));
                if (typeof window.updateDraftGstSplit === 'function') {
                    window.updateDraftGstSplit(gstInput);
                }
            }
        }

        function applyHsnGstValues(hsnInput, gstInput, hsnCode, gstRate) {
            if (hsnInput && hsnCode) {
                hsnInput.value = String(hsnCode).trim();
            }
            if (gstInput && gstRate !== null && gstRate !== undefined && gstRate !== '') {
                const gstVal = parseFloat(gstRate);
                if (!isNaN(gstVal)) {
                    gstInput.value = String(Number(gstVal.toFixed(2)));
                    gstInput.dispatchEvent(new Event('input', { bubbles: true }));
                    gstInput.dispatchEvent(new Event('change', { bubbles: true }));
                    if (typeof window.updateDraftGstSplit === 'function') {
                        window.updateDraftGstSplit(gstInput);
                    }
                }
            }
        }

        function autoFillHsnAndGstForCard(card) {
            if (!card) return;
            const catInput = card.querySelector('.gen-category-input');
            const subcatInput = card.querySelector('.gen-subcategory-input');
            const prodInput = card.querySelector('.gen-product-input');
            const hsnInput = card.querySelector('.gen-hsn');
            const gstInput = card.querySelector('.gen-gst');
            if (!hsnInput && !gstInput) return;

            const catLower = String(catInput?.value || '').trim().toLowerCase();
            const subcatLower = String(subcatInput?.value || '').trim().toLowerCase();
            const prodLower = String(prodInput?.value || '').trim().toLowerCase();

            let matchedHsn = '';
            let matchedGst = '';

            // 1. Product-level match (highest priority)
            if (prodLower) {
                const prodMapEntry = (typeof draftCatalogProductsMap === 'object' && draftCatalogProductsMap)
                    ? draftCatalogProductsMap[prodLower]
                    : null;
                if (prodMapEntry && (prodMapEntry.hsn_code || (prodMapEntry.gst_percentage !== '' && prodMapEntry.gst_percentage !== null && prodMapEntry.gst_percentage !== undefined))) {
                    matchedHsn = prodMapEntry.hsn_code || '';
                    matchedGst = prodMapEntry.gst_percentage ?? '';
                } else {
                    const hsnProdMatch = draftHsnList.find(it => String(it.product_name || '').trim().toLowerCase() === prodLower);
                    if (hsnProdMatch) {
                        matchedHsn = hsnProdMatch.hsn_code || '';
                        matchedGst = hsnProdMatch.gst_rate ?? '';
                    }
                }
            }

            // 2. Subcategory-level match
            if (!matchedHsn && matchedGst === '' && subcatLower) {
                const hsnSubMatch = draftHsnList.find(it => {
                    const s = String(it.subcategory_name || '').trim().toLowerCase();
                    const c = String(it.category_name || '').trim().toLowerCase();
                    return s === subcatLower && (!catLower || !c || c === catLower);
                });
                if (hsnSubMatch) {
                    matchedHsn = hsnSubMatch.hsn_code || '';
                    matchedGst = hsnSubMatch.gst_rate ?? '';
                }
            }

            // 3. Category-level match
            if (!matchedHsn && matchedGst === '' && catLower) {
                const hsnCatMatch = draftHsnList.find(it => String(it.category_name || '').trim().toLowerCase() === catLower);
                if (hsnCatMatch) {
                    matchedHsn = hsnCatMatch.hsn_code || '';
                    matchedGst = hsnCatMatch.gst_rate ?? '';
                } else if (typeof draftCatalogProductsMap === 'object' && draftCatalogProductsMap) {
                    const catProdEntry = Object.values(draftCatalogProductsMap).find(p =>
                        String(p.category_name || '').trim().toLowerCase() === catLower &&
                        (p.hsn_code || (p.gst_percentage !== '' && p.gst_percentage !== null && p.gst_percentage !== undefined))
                    );
                    if (catProdEntry) {
                        matchedHsn = catProdEntry.hsn_code || '';
                        matchedGst = catProdEntry.gst_percentage ?? '';
                    }
                }
            }

            if (matchedHsn || (matchedGst !== '' && matchedGst !== null && matchedGst !== undefined)) {
                applyHsnGstValues(hsnInput, gstInput, matchedHsn, matchedGst);
                if (matchedHsn && (matchedGst === '' || matchedGst === null || matchedGst === undefined)) {
                    syncHsnGstAndPreview(hsnInput);
                }
            }
        }

        function autoFillRollHsnAndGst() {
            const rollProdInput = document.getElementById('draftRollProductInput');
            const rollHsnInput = document.getElementById('draftRollHsnInput');
            const rollGstInput = document.getElementById('draftRollGstRate');
            if (!rollProdInput || (!rollHsnInput && !rollGstInput)) return;

            const prodLower = String(rollProdInput.value || '').trim().toLowerCase();
            if (!prodLower) return;

            const rollEntry = (typeof draftRollProductsMap === 'object' && draftRollProductsMap)
                ? draftRollProductsMap[prodLower]
                : null;
            if (rollEntry && (rollEntry.hsn_code || (rollEntry.gst_percentage !== '' && rollEntry.gst_percentage !== null && rollEntry.gst_percentage !== undefined))) {
                applyHsnGstValues(rollHsnInput, rollGstInput, rollEntry.hsn_code || '', rollEntry.gst_percentage ?? '');
                if (rollEntry.hsn_code && (rollEntry.gst_percentage === '' || rollEntry.gst_percentage === null || rollEntry.gst_percentage === undefined)) {
                    syncHsnGstAndPreview(rollHsnInput);
                }
            }
        }

        document.addEventListener('change', function(e) {
            const t = e.target;
            if (!t || !t.classList) return;
            if (t.classList.contains('gen-category-input') || t.classList.contains('gen-subcategory-input') || t.classList.contains('gen-product-input')) {
                autoFillHsnAndGstForCard(t.closest('.tp-product-card, .card, form'));
            } else if (t.id === 'draftRollProductInput') {
                autoFillRollHsnAndGst();
            }
        });
        document.addEventListener('input', function(e) {
            const t = e.target;
            if (!t || !t.classList) return;
            if (t.classList.contains('gen-category-input') || t.classList.contains('gen-subcategory-input') || t.classList.contains('gen-product-input')) {
                autoFillHsnAndGstForCard(t.closest('.tp-product-card, .card, form'));
            } else if (t.id === 'draftRollProductInput') {
                autoFillRollHsnAndGst();
            }
        });
        document.addEventListener('click', function(e) {
            const sugItem = e.target && e.target.closest ? e.target.closest('.gen-category-suggestions .list-group-item, .gen-subcategory-suggestions .list-group-item, .gen-product-suggestions .list-group-item') : null;
            if (sugItem) {
                const card = sugItem.closest('.tp-product-card, .card, form');
                setTimeout(function() { autoFillHsnAndGstForCard(card); }, 30);
            }
        });
        document.addEventListener('change', function(e) {
            if (e.target && e.target.classList && e.target.classList.contains('gen-hsn')) {
                syncHsnGstAndPreview(e.target);
            }
        });
        document.addEventListener('input', function(e) {
            if (e.target && e.target.classList && e.target.classList.contains('gen-hsn')) {
                syncHsnGstAndPreview(e.target);
            }
        });
        document.addEventListener('click', function(e) {
            if (e.target && e.target.closest && e.target.closest('.hsn-dropdown-menu, .dropdown-menu, [data-hsn-code]')) {
                setTimeout(function() {
                    const rollHsn = document.getElementById('draftRollHsnInput');
                    if (rollHsn && rollHsn.value) {
                        syncHsnGstAndPreview(rollHsn);
                    }
                }, 50);
            }
        });
    })();
    const draftUnifiedHsnRows = <?= json_encode((static function () {
        $rows = [];
        try {
            if (class_exists('Database')) {
                $rows = Database::fetchAll("SELECT hsn_code, gst_percentage, categories, subcategories, product FROM production_hsn_config WHERE is_active = 1") ?: [];
            }
        } catch (\Throwable $e) {}
        return $rows;
    })(), JSON_UNESCAPED_UNICODE) ?>;
    (function() {
        function splitCsvLower(val) {
            return String(val || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
        }
        function normStr(val) {
            return String(val || '').trim().replace(/\s+/g, ' ').toLowerCase();
        }
        function findMatches(field, targetVal) {
            const key = normStr(targetVal);
            if (!key) return [];
            const seen = new Set();
            const out = [];
            for (const r of draftUnifiedHsnRows) {
                const fullVal = normStr(r[field]);
                const isMatch = (fullVal === key) || (field !== 'product' && splitCsvLower(r[field]).includes(key));
                if (isMatch) {
                    const code = String(r.hsn_code || '').trim();
                    if (code && !seen.has(code)) {
                        seen.add(code);
                        out.push({ hsn_code: code, gst_rate: parseFloat(r.gst_percentage ?? 0) });
                    }
                }
            }
            return out;
        }
        function resolveUnifiedHsnForCard(card) {
            if (!card) return;
            const prodInp = card.querySelector('.tp-product-name-input, .tp-product-name, .gen-product-input, .gen-product');
            const subInp = card.querySelector('.gen-subcategory-input, .gen-subcategory');
            const catInp = card.querySelector('.gen-category-input, .gen-category');
            const hsnInp = card.querySelector('.gen-hsn');
            const gstInp = card.querySelector('.gen-gst');
            if (!hsnInp && !gstInp) return;

            let source = 'MANUAL';
            let matches = [];
            if (prodInp && String(prodInp.value || '').trim() !== '') {
                matches = findMatches('product', prodInp.value);
                if (matches.length > 0) source = 'PRODUCT';
            }
            if (matches.length === 0 && subInp && String(subInp.value || '').trim() !== '') {
                matches = findMatches('subcategories', subInp.value);
                if (matches.length > 0) source = 'SUB_CATEGORY';
            }
            if (matches.length === 0 && catInp && String(catInp.value || '').trim() !== '') {
                matches = findMatches('categories', catInp.value);
                if (matches.length > 0) source = 'MAIN_CATEGORY';
            }

            if (matches.length === 1) {
                const cfg = matches[0];
                if (hsnInp) {
                    hsnInp.value = cfg.hsn_code;
                    hsnInp.dataset.hsnAutofilled = '1';
                    hsnInp.dataset.hsnSource = source;
                }
                if (gstInp && !isNaN(cfg.gst_rate)) {
                    gstInp.value = cfg.gst_rate.toFixed(2);
                    gstInp.dataset.hsnAutofilled = '1';
                }
                if (typeof setHsnMatchStatus === 'function') {
                    setHsnMatchStatus(card, `Auto-loaded (${source})`, 'text-success fw-semibold');
                }
            } else if (matches.length > 1) {
                if (typeof setHsnMatchStatus === 'function') {
                    setHsnMatchStatus(card, `Multiple HSNs match (${matches.length}) — please select`, 'text-warning fw-semibold');
                }
            } else {
                if (hsnInp && hsnInp.dataset.hsnAutofilled === '1') {
                    hsnInp.value = '';
                    delete hsnInp.dataset.hsnAutofilled;
                    delete hsnInp.dataset.hsnSource;
                }
                if (gstInp && gstInp.dataset.hsnAutofilled === '1') {
                    gstInp.value = '';
                    delete gstInp.dataset.hsnAutofilled;
                }
            }
        }
        window.resolveUnifiedHsnForCard = resolveUnifiedHsnForCard;
        function handleTrigger(el) {
            if (!el) return;
            const card = el.closest('.tp-product-card, .card, form') || document;
            resolveUnifiedHsnForCard(card);
        }
        const selector = '.tp-product-name-input, .tp-product-name, .gen-product-input, .gen-product, .gen-subcategory-input, .gen-subcategory, .gen-category-input, .gen-category';
        document.addEventListener('change', function(e) {
            if (e.target && e.target.matches && e.target.matches(selector)) handleTrigger(e.target);
        });
        document.addEventListener('input', function(e) {
            if (e.target && e.target.matches && e.target.matches(selector)) handleTrigger(e.target);
        });
        document.addEventListener('click', function(e) {
            if (e.target && e.target.closest && e.target.closest('.dropdown-menu, .autocomplete-items, .list-group, button')) {
                setTimeout(function() {
                    document.querySelectorAll('.tp-product-card').forEach(resolveUnifiedHsnForCard);
                }, 50);
            }
        });
    })();
    const draftCategoryHsnMap = <?= json_encode($categoryHsnMap ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const draftHsnConfigProductsMap = <?= json_encode((static function () use ($hsnList) {
        $map = [];
        foreach (($hsnList ?? []) as $hsnItem) {
            $productName = trim((string)($hsnItem['product_name'] ?? ''));
            $key = mb_strtolower($productName);
            if ($key === '') continue;

            $id = (int)($hsnItem['id'] ?? 0);
            if (isset($map[$key]) && (int)$map[$key]['id'] >= $id) continue;
            $map[$key] = [
                'id' => $id,
                'hsn_code' => (string)($hsnItem['hsn_code'] ?? ''),
                'gst_rate' => $hsnItem['gst_rate'] ?? null,
                'category_name' => (string)($hsnItem['category_name'] ?? ''),
                'subcategory_name' => (string)($hsnItem['subcategory_name'] ?? ''),
                'sub_subcategory_name' => (string)($hsnItem['sub_subcategory_name'] ?? ''),
            ];
        }
        return $map;
    })(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const draftCatalogProductsMap = <?= json_encode((static function () use ($existingProducts) {
        $map = [];
        foreach (($existingProducts ?? []) as $ep) {
            $k = mb_strtolower(trim((string)($ep['name'] ?? '')));
            if ($k === '') continue;
            $map[$k] = [
                'name' => $ep['name'] ?? '',
                'category_name' => $ep['category_name'] ?? '',
                'subcategory_name' => $ep['subcategory_name'] ?? '',
                'sub_subcategory_name' => $ep['sub_subcategory_name'] ?? '',
                'hsn_code' => $ep['hsn_code'] ?? '',
                'gst_percentage' => $ep['gst_percentage'] ?? '',
            ];
        }
        return $map;
    })(), JSON_UNESCAPED_UNICODE) ?>;
    const draftRollProductsMap = <?= json_encode((static function () use ($existingRollProducts) {
        $map = [];
        foreach (($existingRollProducts ?? []) as $rp) {
            $k = mb_strtolower(trim((string)($rp['name'] ?? '')));
            if ($k === '') continue;
            $map[$k] = [
                'name' => $rp['name'] ?? '',
                'hsn_code' => $rp['hsn_code'] ?? '',
                'gst_percentage' => $rp['gst_percentage'] ?? '',
            ];
        }
        return $map;
    })(), JSON_UNESCAPED_UNICODE) ?>;
    const savedExistingVariantKeys = new Set(<?= json_encode(array_values(array_map(static function ($it) {
        return mb_strtolower(
            trim((string)($it['item_name'] ?? '')) . '|' .
            trim((string)($it['size'] ?? '')) . '|' .
            trim((string)($it['color'] ?? '')) . '|' .
            (int)($it['category_id'] ?? 0) . '|' .
            number_format((float)($it['selling_price'] ?? 0), 2, '.', '')
        );
    }, $items ?? [])), JSON_UNESCAPED_UNICODE) ?>);

    const dedupeDraftList = (arr) => {
        const seen = new Set();
        const out = [];
        for (const v of (arr || [])) {
            const s = String(v || '').trim();
            if (!s) continue;
            const k = s.toLowerCase();
            if (seen.has(k)) continue;
            seen.add(k);
            out.push(s);
        }
        return out;
    };

    function renderDraftAttributeChips(card) {
        if (!card) return;
        const catSel = card.querySelector('.gen-category');
        const subSel = card.querySelector('.gen-subcategory');
        const ssSel = card.querySelector('.gen-subsubcategory');
        const sizeWrap = card.querySelector('.gen-size-chips');
        const colorWrap = card.querySelector('.gen-color-chips');
        if (!sizeWrap || !colorWrap) return;

        const cName = (catSel && catSel.selectedOptions[0]?.value ? catSel.selectedOptions[0].textContent.trim().toLowerCase() : '');
        const sName = (subSel && subSel.selectedOptions[0]?.value ? subSel.selectedOptions[0].textContent.trim().toLowerCase() : '');
        const ssName = (ssSel && ssSel.selectedOptions[0]?.value ? ssSel.selectedOptions[0].textContent.trim().toLowerCase() : '');

        const attrCols = card.querySelectorAll('.gen-attributes-col');
        const customWrap = card.querySelector('.gen-custom-attrs-wrap');
        if (!cName) {
            attrCols.forEach(col => col.classList.add('d-none'));
            sizeWrap.innerHTML = '';
            colorWrap.innerHTML = '';
            if (customWrap) {
                customWrap.classList.add('d-none');
                customWrap.innerHTML = '';
            }
            return;
        }
        attrCols.forEach(col => col.classList.remove('d-none'));

        let attr = null;
        if (cName && sName && ssName && draftCategoryAttrMap[`${cName}|${sName}|${ssName}`]) {
            attr = draftCategoryAttrMap[`${cName}|${sName}|${ssName}`];
        } else if (cName && sName && draftCategoryAttrMap[`${cName}|${sName}`]) {
            attr = draftCategoryAttrMap[`${cName}|${sName}`];
        } else if (cName && draftCategoryAttrMap[cName]) {
            attr = draftCategoryAttrMap[cName];
        }

        const sizeList = dedupeDraftList((attr && attr.sizes && attr.sizes.length) ? attr.sizes : draftMasterSizes);
        const colorList = dedupeDraftList((attr && attr.colors && attr.colors.length) ? attr.colors : draftMasterColors);
        const customGroups = (attr && Array.isArray(attr.custom_attributes)) ? attr.custom_attributes : [];

        const activeSizes = new Set((card.querySelector('.gen-sizes-input')?.value || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean));
        const activeColors = new Set((card.querySelector('.gen-colors-input')?.value || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean));

        sizeWrap.innerHTML = sizeList.length
            ? sizeList.map(sz => `<button type="button" class="btn btn-xs ${activeSizes.has(sz.toLowerCase()) ? 'btn-primary' : 'btn-outline-secondary'} py-0 px-2 small gen-size-chip" data-val="${sz.replace(/"/g, '&quot;')}">${sz}</button>`).join('')
            : '<span class="small text-muted">No catalog sizes for this category yet</span>';

        colorWrap.innerHTML = colorList.length
            ? colorList.map(col => `<button type="button" class="btn btn-xs ${activeColors.has(col.toLowerCase()) ? 'btn-primary' : 'btn-outline-secondary'} py-0 px-2 small gen-color-chip" data-val="${col.replace(/"/g, '&quot;')}">${col}</button>`).join('')
            : '<span class="small text-muted">No catalog colors for this category yet</span>';

        if (customWrap) {
            const escAttr = (v) => String(v || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            if (customGroups.length) {
                customWrap.innerHTML = '<div class="row g-2 mt-1">' + customGroups.map(g => {
                    const gName = escAttr(g.name);
                    const chips = (g.values || []).map(val => {
                        const vEsc = escAttr(val);
                        return `<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 small gen-custom-attr-chip" data-attr-name="${gName}" data-val="${vEsc}">${vEsc}</button>`;
                    }).join('');
                    return `
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">${gName} <span class="text-muted fw-normal">(auto-loaded from Category)</span></label>
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                            <?php if (!$viewOnly): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold qr-stock-select-all-btn" onclick="
                                    const container = this.closest('.bg-light');
                                    const chks = container ? Array.from(container.querySelectorAll('.qr-stock-select-chk:not(:disabled)')) : [];
                                    const allChecked = chks.length > 0 && chks.every(c => c.checked);
                                    chks.forEach(c => { c.checked = !allChecked; c.dispatchEvent(new Event('change', { bubbles: true })); });
                                    this.innerHTML = !allChecked ? '<i class=\'bi bi-check2-square me-1\'></i>Deselect All' : '<i class=\'bi bi-check2-all me-1\'></i>Select All';
                                ">
                                    <i class="bi bi-check2-all me-1"></i>Select All
                                </button>
                            <?php endif; ?>${chips}</div>
                        </div>
                    `;
                }).join('') + '</div>';
                customWrap.classList.remove('d-none');
            } else {
                customWrap.innerHTML = '';
                customWrap.classList.add('d-none');
            }
        }
    }

    document.querySelectorAll('.tp-product-card').forEach(renderDraftAttributeChips);

    // HSN Prefix Auto-Suggest for .gen-hsn
    const draftHsnDropdown = document.createElement('div');
    draftHsnDropdown.id = 'draftHsnSuggestDropdown';
    draftHsnDropdown.className = 'list-group shadow-lg border';
    draftHsnDropdown.style.cssText = 'position:fixed;z-index:2050;display:none;max-height:220px;overflow-y:auto;overscroll-behavior:contain;min-width:260px;background:#fff;border-radius:0.5rem;';
    document.body.appendChild(draftHsnDropdown);

    let activeDraftHsnInput = null;
    function hideDraftHsnDropdown() {
        draftHsnDropdown.style.display = 'none';
        draftHsnDropdown.innerHTML = '';
        activeDraftHsnInput = null;
    }

    function applyDraftHsnItem(input, item) {
        if (!input || !item) return;
        input.value = item.hsn_code;
        const card = input.closest('.tp-product-card');
        if (card) {
            const gstInp = card.querySelector('.gen-gst');
            if (gstInp && item.gst_rate !== null && item.gst_rate !== undefined && item.gst_rate !== '') {
                gstInp.value = String(item.gst_rate);
                if (typeof window.updateDraftGstSplit === 'function') {
                    window.updateDraftGstSplit(gstInp);
                }
            }
            const catName = String(item.category_name || '').trim().toLowerCase();
            if (catName) {
                const catSel = card.querySelector('.gen-category');
                const subSel = card.querySelector('.gen-subcategory');
                const ssSel = card.querySelector('.gen-subsubcategory');
                const catOpt = Array.from(catSel?.options || []).find(o => o.value && o.textContent.trim().toLowerCase() === catName);
                if (catOpt && catSel) {
                    catSel.value = catOpt.value;
                    catSel.dispatchEvent(new Event('change', { bubbles: true }));
                    const subName = String(item.subcategory_name || '').trim().toLowerCase();
                    const subOpt = Array.from(subSel?.options || []).find(o => o.value && !o.hidden && o.textContent.trim().toLowerCase() === subName);
                    if (subOpt && subSel) {
                        subSel.value = subOpt.value;
                        subSel.dispatchEvent(new Event('change', { bubbles: true }));
                        const ssName = String(item.sub_subcategory_name || '').trim().toLowerCase();
                        const ssOpt = Array.from(ssSel?.options || []).find(o => o.value && !o.hidden && o.textContent.trim().toLowerCase() === ssName);
                        if (ssOpt && ssSel) ssSel.value = ssOpt.value;
                    }
                }
            }
        }
        hideDraftHsnDropdown();
    }

    function showDraftHsnDropdown(input, forceShowAll = false) {
        if (!input || !draftHsnList.length) {
            hideDraftHsnDropdown();
            return;
        }
        const q = forceShowAll ? '' : input.value.trim().toUpperCase();
        let matches;
        if (!q) {
            matches = draftHsnList.slice(0, 120);
        } else {
            const prefix = [];
            const other = [];
            for (const it of draftHsnList) {
                const c = String(it.hsn_code || '').toUpperCase();
                const d = String(it.description || '').toUpperCase();
                if (c.startsWith(q)) prefix.push(it);
                else if (c.includes(q) || d.includes(q)) other.push(it);
            }
            matches = prefix.concat(other).slice(0, 80);
        }
        if (!matches.length) {
            hideDraftHsnDropdown();
            return;
        }
        activeDraftHsnInput = input;
        const rect = (input.closest('.input-group') || input).getBoundingClientRect();
        draftHsnDropdown.style.top = `${rect.bottom + 2}px`;
        draftHsnDropdown.style.left = `${Math.min(rect.left, window.innerWidth - 310)}px`;
        draftHsnDropdown.style.width = `${Math.max(rect.width, 420)}px`;
        draftHsnDropdown.style.maxHeight = '240px';
        draftHsnDropdown.style.overflowY = 'auto';
        draftHsnDropdown.innerHTML = '';
        const currentHsnVal = input.value.trim();
        matches.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const isActive = currentHsnVal !== '' && String(item.hsn_code) === currentHsnVal;
            btn.className = 'list-group-item list-group-item-action py-1 px-2.5 text-start small' + (isActive ? ' active' : '');
            const gstText = (item.gst_rate !== null && item.gst_rate !== undefined && item.gst_rate !== '') ? `${Number(item.gst_rate)}%` : 'N/A';
            btn.innerHTML = `<div class="d-flex justify-content-between"><span class="font-monospace fw-bold">${item.hsn_code}</span><span class="badge bg-light text-dark border">${gstText}</span></div>`
                + (item.description ? `<div class="text-truncate text-muted" style="font-size:0.75rem;">${String(item.description).slice(0, 48)}</div>` : '');
            btn.addEventListener('mousedown', ev => { ev.preventDefault(); applyDraftHsnItem(input, item); });
            draftHsnDropdown.appendChild(btn);
        });
        draftHsnDropdown.style.display = 'block';
    }

    document.addEventListener('input', function (e) {
        if (!e.target.classList.contains('gen-hsn')) return;
        showDraftHsnDropdown(e.target, false);
    });
    document.addEventListener('focusin', function (e) {
        if (!e.target.classList.contains('gen-hsn')) return;
        showDraftHsnDropdown(e.target, e.target.value.trim() === '');
    });
    document.addEventListener('click', function (e) {
        const toggleBtn = e.target.closest('.btn-hsn-dropdown-toggle');
        if (toggleBtn) {
            const inp = toggleBtn.closest('.input-group')?.querySelector('.gen-hsn');
            if (inp) {
                if (draftHsnDropdown.style.display === 'block' && activeDraftHsnInput === inp) {
                    hideDraftHsnDropdown();
                } else {
                    inp.focus();
                    showDraftHsnDropdown(inp, true);
                }
            }
            return;
        }
        if (e.target !== activeDraftHsnInput && !draftHsnDropdown.contains(e.target)) {
            hideDraftHsnDropdown();
        }
    });
    window.addEventListener('scroll', function (ev) {
        if (ev.target === draftHsnDropdown || (ev.target && draftHsnDropdown.contains(ev.target))) return;
        hideDraftHsnDropdown();
    }, true);

    window.applyDraftHsnConfigToProductCard = applyDraftHsnConfigToProductCard;
    function applyDraftHsnConfigToProductCard(input) {
        const card = input?.closest('.tp-product-card');
        if (!card) return;
        if (typeof window.resolveUnifiedHsnForCard === 'function') {
            window.resolveUnifiedHsnForCard(card);
            return;
        }

        const productName = String(input.value || '').trim().toLowerCase();
        const config = draftHsnConfigProductsMap[productName];
        const preview = card.querySelector('.gen-hsn-config-preview');
        const hsnInput = card.querySelector('.gen-hsn');
        const gstInput = (input && input.id === 'draftRollHsnInput')
            ? document.getElementById('draftRollGstRate')
            : card.querySelector('.gen-gst');

        const clearAutoValue = element => {
            if (!element) return;
            if (element.dataset.hsnConfigAutofilled === '1' && element.value === element.dataset.hsnConfigValue) {
                element.value = '';
            }
            delete element.dataset.hsnConfigAutofilled;
            delete element.dataset.hsnConfigValue;
        };
        const clearAutoSelect = selector => {
            const select = card.querySelector(selector);
            if (!select) return;
            if (select.dataset.hsnConfigValue && select.value === select.dataset.hsnConfigValue) {
                select.value = '';
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            delete select.dataset.hsnConfigValue;
        };

        clearAutoValue(hsnInput);
        clearAutoValue(gstInput);
        clearAutoSelect('.gen-category');
        clearAutoSelect('.gen-subcategory');
        clearAutoSelect('.gen-subsubcategory');

        if (!config) {
            if (preview) {
                preview.textContent = '';
                preview.classList.add('d-none');
            }
            return;
        }

        const setSelectByName = (selector, value) => {
            const select = card.querySelector(selector);
            const target = String(value || '').trim().toLowerCase();
            if (!select || !target) return;
            const option = Array.from(select.options).find(opt =>
                opt.value && opt.textContent.trim().toLowerCase() === target
            );
            if (option) {
                select.value = option.value;
                select.dataset.hsnConfigValue = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        setSelectByName('.gen-category', config.category_name);
        setSelectByName('.gen-subcategory', config.subcategory_name);
        setSelectByName('.gen-subsubcategory', config.sub_subcategory_name);

        if (hsnInput && config.hsn_code) {
            hsnInput.value = config.hsn_code;
            hsnInput.dataset.hsnConfigValue = config.hsn_code;
            hsnInput.dataset.hsnConfigAutofilled = '1';
            hsnInput.dataset.autoFilled = '1';
        }
        if (gstInput && config.gst_rate !== null && config.gst_rate !== undefined && config.gst_rate !== '') {
            gstInput.value = String(config.gst_rate);
            gstInput.dispatchEvent(new Event('input', { bubbles: true }));
            gstInput.dispatchEvent(new Event('change', { bubbles: true }));
            if (typeof window.updateDraftGstSplit === 'function') {
                window.updateDraftGstSplit(gstInput);
            }
            gstInput.dataset.hsnConfigValue = String(config.gst_rate);
            gstInput.dataset.hsnConfigAutofilled = '1';
            gstInput.dataset.autoFilled = '1';
            if (typeof updateDraftGstPreview === 'function') updateDraftGstPreview(card);
        }

        if (preview) {
            const categoryParts = [config.category_name, config.subcategory_name, config.sub_subcategory_name].filter(Boolean);
            const details = [
                'HSN Code: ' + (config.hsn_code || '—'),
                'GST: ' + (config.gst_rate === null || config.gst_rate === '' ? '—' : String(config.gst_rate) + '%')
            ];
            if (categoryParts.length) details.push('Category: ' + categoryParts.join(' / '));
            preview.textContent = 'HSN Config matched — ' + details.join(' · ');
            preview.classList.remove('d-none');
        }
    }

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('tp-product-name-input')) {
            applyDraftHsnConfigToProductCard(e.target);
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('tp-product-name-input')) {
            const card = e.target.closest('.tp-product-card');
            const prod = draftCatalogProductsMap[String(e.target.value || '').trim().toLowerCase()];
            if (card && prod) {
                const catSel = card.querySelector('.gen-category');
                const subSel = card.querySelector('.gen-subcategory');
                const ssSel = card.querySelector('.gen-subsubcategory');
                const catName = String(prod.category_name || '').trim().toLowerCase();
                if (catSel && catName) {
                    const catOpt = Array.from(catSel.options).find(o => o.value && o.textContent.trim().toLowerCase() === catName);
                    if (catOpt) {
                        catSel.value = catOpt.value;
                        catSel.dispatchEvent(new Event('change', { bubbles: true }));
                        const subName = String(prod.subcategory_name || '').trim().toLowerCase();
                        const subOpt = subName ? Array.from(subSel?.options || []).find(o => o.value && !o.hidden && o.textContent.trim().toLowerCase() === subName) : null;
                        if (subOpt && subSel) {
                            subSel.value = subOpt.value;
                            subSel.dispatchEvent(new Event('change', { bubbles: true }));
                            const ssName = String(prod.sub_subcategory_name || '').trim().toLowerCase();
                            const ssOpt = ssName ? Array.from(ssSel?.options || []).find(o => o.value && !o.hidden && o.textContent.trim().toLowerCase() === ssName) : null;
                            if (ssOpt && ssSel) {
                                ssSel.value = ssOpt.value;
                                ssSel.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        }
                    }
                }
                const hsnInp = card.querySelector('.gen-hsn');
                const gstInp = card.querySelector('.gen-gst');
                if (hsnInp && prod.hsn_code) hsnInp.value = String(prod.hsn_code);
                if (gstInp && prod.gst_percentage !== '' && prod.gst_percentage !== null && prod.gst_percentage !== undefined) {
                    gstInp.value = String(parseFloat(prod.gst_percentage) || 0);
                }
            }
            applyDraftHsnConfigToProductCard(e.target);
        } else if (e.target.id === 'fabricNameInput') {
            const roll = draftRollProductsMap[String(e.target.value || '').trim().toLowerCase()];
            if (roll) {
                const row = e.target.closest('tr') || document.querySelector('#mappingRollRows tr.mapping-roll-row');
                const gstInp = row?.querySelector('.roll-gst-input');
                const hsnSel = row?.querySelector('.roll-hsn-select');
                if (hsnSel && roll.hsn_code) {
                    const matchOpt = Array.from(hsnSel.options).find(o => String(o.value).trim() === String(roll.hsn_code).trim());
                    if (matchOpt) hsnSel.value = matchOpt.value;
                }
                if (gstInp && roll.gst_percentage !== '' && roll.gst_percentage !== null && roll.gst_percentage !== undefined) {
                    gstInp.value = String(parseFloat(roll.gst_percentage) || 0);
                }
            }
        } else if (e.target.classList.contains('gen-category')) {
            const card = e.target.closest('.tp-product-card');
            const catId = String(e.target.value || '');
            const subSel = card?.querySelector('.gen-subcategory');
            const ssSel = card?.querySelector('.gen-subsubcategory');
            if (subSel) {
                Array.from(subSel.options).forEach(opt => {
                    if (!opt.value) return;
                    const match = Boolean(catId && String(opt.dataset.parent || '') === catId);
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (!match && opt.selected) opt.selected = false;
                });
                subSel.value = '';
            }
            if (ssSel) {
                Array.from(ssSel.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.hidden = true;
                    opt.disabled = true;
                    if (opt.selected) opt.selected = false;
                });
                ssSel.value = '';
            }
            updateCardComplementaryBadge(card);
            autoFillHsnAndGstForCard(card);
            renderDraftAttributeChips(card);
        } else if (e.target.classList.contains('gen-subcategory')) {
            const card = e.target.closest('.tp-product-card');
            const subId = String(e.target.value || '');
            const ssSel = card?.querySelector('.gen-subsubcategory');
            if (ssSel) {
                Array.from(ssSel.options).forEach(opt => {
                    if (!opt.value) return;
                    const match = Boolean(subId && String(opt.dataset.parent || '') === subId);
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (!match && opt.selected) opt.selected = false;
                });
                ssSel.value = '';
            }
            updateCardComplementaryBadge(card);
            autoFillHsnAndGstForCard(card);
            renderDraftAttributeChips(card);
        } else if (e.target.classList.contains('gen-subsubcategory')) {
            const card = e.target.closest('.tp-product-card');
            updateCardComplementaryBadge(card);
            autoFillHsnAndGstForCard(card);
            renderDraftAttributeChips(card);
        }
    });

    function autoFillHsnAndGstForCard(card) {
        if (!card || typeof draftCategoryHsnMap === 'undefined') return;
        const catSel = card.querySelector('.gen-category');
        const subSel = card.querySelector('.gen-subcategory');
        const ssSel = card.querySelector('.gen-subsubcategory');
        const catOpt = catSel && catSel.selectedIndex >= 0 ? catSel.options[catSel.selectedIndex] : null;
        const subOpt = subSel && subSel.selectedIndex >= 0 ? subSel.options[subSel.selectedIndex] : null;
        const ssOpt = ssSel && ssSel.selectedIndex >= 0 ? ssSel.options[ssSel.selectedIndex] : null;

        const cName = catOpt && catOpt.value ? (catOpt.text || '').trim().toLowerCase() : '';
        if (!cName) return;
        const sName = subOpt && subOpt.value ? (subOpt.text || '').trim().toLowerCase() : '';
        const ssName = ssOpt && ssOpt.value ? (ssOpt.text || '').trim().toLowerCase() : '';

        const match =
            (sName && ssName && draftCategoryHsnMap[`${cName}|${sName}|${ssName}`]) ||
            (sName && draftCategoryHsnMap[`${cName}|${sName}`]) ||
            draftCategoryHsnMap[cName] ||
            null;

        if (!match) return;

        const hsnInp = card.querySelector('.gen-hsn');
        const gstInp = card.querySelector('.gen-gst');
        if (hsnInp && match.hsn_code && (hsnInp.value.trim() === '' || hsnInp.dataset.autoFilled === '1')) {
            hsnInp.value = String(match.hsn_code);
            hsnInp.dataset.autoFilled = '1';
        }
        if (gstInp && match.gst_rate !== null && match.gst_rate !== undefined && (gstInp.value.trim() === '' || gstInp.value.trim() === '0' || gstInp.value.trim() === '5' || gstInp.dataset.autoFilled === '1')) {
            gstInp.value = String(match.gst_rate);
            gstInp.dataset.autoFilled = '1';
            if (typeof updateDraftGstPreview === 'function') {
                updateDraftGstPreview(card);
            }
        }
    }

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('tp-product-name-input')) {
            applyDraftHsnConfigToProductCard(e.target);
        } else if (e.target.classList.contains('gen-hsn') || e.target.classList.contains('gen-gst')) {
            e.target.dataset.autoFilled = '0';
        }
    });

    const complementaryCatalogHierarchies = <?= json_encode(array_values($complementaryCatalogHierarchies ?? [])) ?>;
    function updateCardComplementaryBadge(card) {
        if (!card) return;
        const catSel = card.querySelector('.gen-category');
        const subSel = card.querySelector('.gen-subcategory');
        const ssSel = card.querySelector('.gen-subsubcategory');
        const catOpt = catSel && catSel.selectedIndex >= 0 ? catSel.options[catSel.selectedIndex] : null;
        const subOpt = subSel && subSel.selectedIndex >= 0 ? subSel.options[subSel.selectedIndex] : null;
        const ssOpt = ssSel && ssSel.selectedIndex >= 0 ? ssSel.options[ssSel.selectedIndex] : null;

        const cName = catOpt && catOpt.value ? (catOpt.text || '').trim().toLowerCase() : '';
        const sName = subOpt && subOpt.value ? (subOpt.text || '').trim().toLowerCase() : '';
        const ssName = ssOpt && ssOpt.value ? (ssOpt.text || '').trim().toLowerCase() : '';

        const exactKey = cName ? `${cName}|${sName}|${ssName}` : '';
        const subKey = cName && sName ? `${cName}|${sName}|` : '';
        const catOnlyKey = cName ? `${cName}||` : '';

        const isComp = Boolean(
            (catOpt && (catOpt.dataset.complementary === '1' || cName.includes('complementary'))) ||
            (exactKey && complementaryCatalogHierarchies.includes(exactKey)) ||
            (subKey && complementaryCatalogHierarchies.includes(subKey)) ||
            (catOnlyKey && complementaryCatalogHierarchies.includes(catOnlyKey))
        );

        const compBadge = card.querySelector('.tp-complementary-badge');
        const catCompBadge = card.querySelector('.gen-category-comp-badge');
        if (compBadge) compBadge.classList.toggle('d-none', !isComp);
        if (catCompBadge) catCompBadge.classList.toggle('d-none', !isComp);
    }

    function getSelectedDraftCustomAttributes(card) {
        if (!card) return [];
        const groupsMap = new Map();
        card.querySelectorAll('.gen-custom-attr-chip.btn-primary').forEach(ch => {
            const attrName = (ch.getAttribute('data-attr-name') || '').trim();
            const val = (ch.getAttribute('data-val') || '').trim();
            if (!attrName || !val) return;
            if (!groupsMap.has(attrName)) groupsMap.set(attrName, []);
            const arr = groupsMap.get(attrName);
            if (!arr.some(v => v.toLowerCase() === val.toLowerCase())) arr.push(val);
        });
        const out = [];
        groupsMap.forEach((values, name) => {
            if (values.length) out.push({ name, values });
        });
        return out;
    }

    function renderVariantRateTable(card) {
        if (!card) return;
        const wrap = card.querySelector('.gen-variant-rates-wrap');
        const rateBody = card.querySelector('.gen-variant-rates-body');
        if (!wrap || !rateBody) return;

        const sizes = dedupeDraftList((card.querySelector('.gen-sizes-input')?.value || '').split(','));
        const colors = dedupeDraftList((card.querySelector('.gen-colors-input')?.value || '').split(','));
        const customGroups = getSelectedDraftCustomAttributes(card);
        if (!sizes.length && !colors.length && !customGroups.length) {
            wrap.classList.add('d-none');
            rateBody.innerHTML = '';
            return;
        }

        const existingMap = {};
        rateBody.querySelectorAll('tr.gen-attr-rate-row').forEach(tr => {
            existingMap[tr.dataset.key || ''] = {
                qty: tr.querySelector('.attr-qty')?.value ?? '',
                rate: tr.querySelector('.attr-rate')?.value ?? '',
                mrp: tr.querySelector('.attr-mrp')?.value ?? '',
                sp: tr.querySelector('.attr-sp')?.value ?? ''
            };
        });

        const defQty = '1';
        const defRate = '';
        const defMrp = '';
        const defSp = '';

        const sList = sizes.length ? sizes : [''];
        const cList = colors.length ? colors : [''];
        let combos = [];
        sList.forEach(sz => {
            cList.forEach(col => {
                combos.push({ size: sz, color: col, customVals: [] });
            });
        });
        customGroups.forEach(g => {
            const next = [];
            combos.forEach(base => {
                g.values.forEach(val => {
                    next.push({
                        size: base.size,
                        color: base.color,
                        customVals: [...base.customVals, val]
                    });
                });
            });
            combos = next;
        });

        const rowsHtml = combos.map(combo => {
            const key = [combo.size, combo.color, ...combo.customVals].join('|||');
            const prev = existingMap[key] || { qty: defQty, rate: defRate, mrp: defMrp, sp: defSp };
            const label = [combo.size, combo.color, ...combo.customVals].filter(Boolean).join(' / ') || 'Standard';
            const customLabel = combo.customVals.join(' / ');
            return `
                <tr class="gen-attr-rate-row" data-key="${key.replace(/"/g, '&quot;')}" data-size="${combo.size.replace(/"/g, '&quot;')}" data-color="${combo.color.replace(/"/g, '&quot;')}" data-custom-label="${customLabel.replace(/"/g, '&quot;')}">
                    <td class="fw-semibold text-dark">${label}</td>
                    <td><input type="text" inputmode="decimal" class="form-control form-control-sm attr-qty attr-num-decimal" value="${String(prev.qty || '1').replace(/"/g, '&quot;')}"></td>
                    <td><input type="text" inputmode="decimal" class="form-control form-control-sm attr-rate attr-num-decimal" placeholder="0.00" value="${String(prev.rate || '').replace(/"/g, '&quot;')}"></td>
                    <td><input type="text" inputmode="decimal" class="form-control form-control-sm attr-mrp attr-num-decimal" placeholder="0.00" value="${String(prev.mrp || '').replace(/"/g, '&quot;')}"></td>
                    <td><input type="text" inputmode="decimal" class="form-control form-control-sm attr-sp attr-num-decimal" placeholder="0.00" value="${String(prev.sp || '').replace(/"/g, '&quot;')}"></td>
                </tr>
            `;
        });

        rateBody.innerHTML = rowsHtml.join('');
        wrap.classList.remove('d-none');
    }

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('gen-sizes-input') || e.target.classList.contains('gen-colors-input')) {
            renderVariantRateTable(e.target.closest('.tp-product-card'));
        }
    });

    document.addEventListener('click', function (e) {
        const customChip = e.target.closest('.gen-custom-attr-chip');
        if (customChip) {
            customChip.classList.toggle('btn-primary');
            customChip.classList.toggle('btn-outline-secondary');
            renderVariantRateTable(customChip.closest('.tp-product-card'));
            return;
        }
        const chip = e.target.closest('.gen-size-chip, .gen-color-chip');
        if (chip) {
            const isSize = chip.classList.contains('gen-size-chip');
            const card = chip.closest('.tp-product-card');
            const input = card?.querySelector(isSize ? '.gen-sizes-input' : '.gen-colors-input');
            if (!input) return;
            const val = chip.getAttribute('data-val') || '';
            chip.classList.toggle('btn-primary');
            chip.classList.toggle('btn-outline-secondary');
            const current = dedupeDraftList(input.value.split(','));
            const existsIdx = current.findIndex(s => s.toLowerCase() === val.toLowerCase());
            if (chip.classList.contains('btn-primary')) {
                if (existsIdx === -1) current.push(val);
            } else if (existsIdx !== -1) {
                current.splice(existsIdx, 1);
            }
            input.value = current.join(', ');
            renderVariantRateTable(card);
            return;
        }

        const genBtn = e.target.closest('.btn-generate-variants');
        if (!genBtn) return;
        const card = genBtn.closest('.tp-product-card');
        if (!card) return;

        const pIndex = card.getAttribute('data-product-index') || '0';
        const pName = (card.querySelector('.tp-product-name-input')?.value || '').trim();
        if (!pName) {
            showDraftModernAlert('Please enter Product / Style Name first.');
            card.querySelector('.tp-product-name-input')?.focus();
            return;
        }

        const tbody = card.querySelector('.tp-variant-rows');
        const templateRow = tbody?.querySelector('.mapping-variant-row');
        if (!tbody || !templateRow) return;

        const catVal = card.querySelector('.gen-category')?.value || '';
        const subVal = card.querySelector('.gen-subcategory')?.value || '';
        const ssVal = card.querySelector('.gen-subsubcategory')?.value || '';
        if (!catVal) {
            showDraftModernAlert('Please select a Category first.');
            card.querySelector('.gen-category')?.focus();
            return;
        }

        const hsnVal = (card.querySelector('.gen-hsn')?.value || '').trim();
        const gstVal = card.querySelector('.gen-gst')?.value || '5';
        const purDateVal = (card.querySelector('.gen-purchased-date')?.value || document.getElementById('mappingInvoiceDate')?.value || '').trim();
        const expDateVal = (card.querySelector('.gen-expiry-date')?.value || '').trim();
        if (purDateVal && expDateVal && expDateVal < purDateVal) {
            showDraftModernAlert('Expiry Date cannot be earlier than Purchased Date.');
            card.querySelector('.gen-expiry-date')?.focus();
            return;
        }
        const qtyVal = '1';
        const rateVal = '';
        const mrpVal = '';
        const spVal = '';

        const attrRateRows = Array.from(card.querySelectorAll('.gen-attr-rate-row'));
        if (attrRateRows.length === 0) {
            showDraftModernAlert('Please select or type at least one Size or Color attribute to enter Qty, Purchase Rate, MRP & Selling Price.');
            card.querySelector('.gen-sizes-input')?.focus();
            return;
        }
        const attrRateMap = {};
        for (const rEl of attrRateRows) {
            const rMrpInp = rEl.querySelector('.attr-mrp');
            const rSpInp = rEl.querySelector('.attr-sp');
            const rQty = rEl.querySelector('.attr-qty')?.value || qtyVal;
            const rRate = rEl.querySelector('.attr-rate')?.value ?? rateVal;
            const rMrp = parseFloat(rMrpInp?.value || '0') || 0;
            const rSp = parseFloat(rSpInp?.value || '0') || 0;
            if (rMrp <= 0 || rSp <= 0) {
                showDraftModernAlert('Please enter valid MRP and Selling Price greater than 0 for each selected attribute.');
                (rMrp <= 0 ? rMrpInp : rSpInp)?.focus();
                return;
            }
            if (rSp > rMrp) {
                rMrpInp?.classList.add('is-invalid');
                rSpInp?.classList.add('is-invalid');
                showDraftModernAlert(`Validation Error: Selling Price (${formatCurrency(rSp)}) cannot exceed MRP (${formatCurrency(rMrp)}).`);
                rSpInp?.focus();
                return;
            }
            rMrpInp?.classList.remove('is-invalid');
            rSpInp?.classList.remove('is-invalid');
            attrRateMap[rEl.dataset.key || ''] = {
                qty: rQty,
                rate: rRate,
                mrp: String(rMrp),
                sp: String(rSp)
            };
        }

        const combos = [];
        const batchComboKeys = new Set();
        for (const rEl of attrRateRows) {
            const rawSz = (rEl.dataset.size || '').trim();
            const col = (rEl.dataset.color || '').trim();
            const customLabel = (rEl.dataset.customLabel || '').trim();
            const sz = [rawSz, customLabel].filter(Boolean).join(' / ');
            const rowRates = attrRateMap[rEl.dataset.key || ''] || { qty: qtyVal, rate: rateVal, mrp: mrpVal, sp: spVal };
            const sellingPriceKey = Number(rowRates.sp || 0).toFixed(2);
            const comboKey = `${pName.toLowerCase()}|${sz.toLowerCase()}|${col.toLowerCase()}|${catVal}|${sellingPriceKey}`;
            if (batchComboKeys.has(comboKey)) continue;
            if (savedExistingVariantKeys.has(comboKey)) {
                showDraftModernAlert(`Duplicate Variant: "${pName}" (${sz || 'Std'} / ${col || 'Std'} / ${formatCurrency(Number(sellingPriceKey))}) is already in Saved Product Variants.`);
                return;
            }
            batchComboKeys.add(comboKey);
            combos.push({ size: sz, color: col, ...rowRates });
        }

        const rowCloneBase = templateRow.cloneNode(true);
        tbody.innerHTML = '';

        combos.forEach((combo, vIdx) => {
            const row = rowCloneBase.cloneNode(true);
            row.querySelectorAll('input, select').forEach(el => {
                if (el.name) {
                    el.name = el.name.replace(/products\[\d+\]\[variants\]\[\d+\]/, `products[${pIndex}][variants][${vIdx}]`);
                }
            });
            const szInp = row.querySelector('input[name*="[size]"]');
            const colInp = row.querySelector('input[name*="[color]"]');
            const qtyInp = row.querySelector('.map-qty');
            const rateInp = row.querySelector('.map-rate');
            const mrpInp = row.querySelector('.map-mrp');
            const spInp = row.querySelector('.map-sp');
            const gstInp = row.querySelector('.map-gst');
            const purDateInp = row.querySelector('.map-purchased-date');
            const expDateInp = row.querySelector('.map-expiry-date');
            const hsnSel = row.querySelector('.mapping-hsn-select');
            const catSel = row.querySelector('.mapping-category');
            const subSel = row.querySelector('.mapping-subcategory');
            const ssSel = row.querySelector('.mapping-subsubcategory');

            if (szInp) szInp.value = combo.size;
            if (colInp) colInp.value = combo.color;
            if (qtyInp) qtyInp.value = combo.qty;
            if (rateInp && combo.rate !== '') {
                const gstMode = card.querySelector('.gen-gst-mode:checked')?.value || 'EXCLUDED';
                const rawRate = parseFloat(combo.rate) || 0;
                const gstNum = parseFloat(gstVal) || 0;
                rateInp.value = (gstMode === 'INCLUDED' && gstNum > 0 && rawRate > 0)
                    ? (rawRate / (1 + (gstNum / 100))).toFixed(2)
                    : combo.rate;
            }
            if (mrpInp && combo.mrp !== '') mrpInp.value = combo.mrp;
            if (spInp && combo.sp !== '') spInp.value = combo.sp;
            if (gstInp) gstInp.value = gstVal;
            if (purDateInp) purDateInp.value = purDateVal;
            if (expDateInp) expDateInp.value = expDateVal;
            if (hsnSel && hsnVal) {
                if (!Array.from(hsnSel.options).some(o => o.value === hsnVal)) {
                    const opt = document.createElement('option');
                    opt.value = hsnVal;
                    opt.textContent = hsnVal;
                    hsnSel.appendChild(opt);
                }
                hsnSel.value = hsnVal;
            }

            if (catSel && catVal) {
                catSel.value = catVal;
                catSel.dispatchEvent(new Event('change', { bubbles: true }));
                if (subSel && subVal) {
                    subSel.value = subVal;
                    subSel.dispatchEvent(new Event('change', { bubbles: true }));
                    if (ssSel && ssVal) {
                        ssSel.value = ssVal;
                    }
                }
            }
            tbody.appendChild(row);
        });

        // Directly save into Saved Product Variants
        const form = document.getElementById('mappingDraftProductForm');
        if (form) {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    document.addEventListener('input', function (e) {
        if (!e.target.classList.contains('gen-mrp') && !e.target.classList.contains('gen-sp')) return;
        const card = e.target.closest('.tp-product-card');
        if (!card) return;
        const mrpEl = card.querySelector('.gen-mrp');
        const spEl = card.querySelector('.gen-sp');
        const mrp = parseFloat(mrpEl?.value || '0') || 0;
        const sp = parseFloat(spEl?.value || '0') || 0;
        const invalid = (mrp > 0 && sp > 0 && sp > mrp);
        mrpEl?.classList.toggle('is-invalid', invalid);
        spEl?.classList.toggle('is-invalid', invalid);
    });

    // Sync btn-group tab styling for Third-Party Products & Fabric Rolls
    const tabTpBtn = document.getElementById('tabThirdPartyBtn');
    const tabFrBtn = document.getElementById('tabFabricRollsBtn');
    const syncTpRateCols = (isTp) => {
        document.querySelectorAll('.tp-rate-col').forEach(el => el.classList.toggle('d-none', !isTp));
    };
    const savedActiveTab = sessionStorage.getItem('mapping_draft_active_tab');
    if (savedActiveTab === 'tabFabricRollsBtn' && tabFrBtn && typeof bootstrap !== 'undefined') {
        bootstrap.Tab.getOrCreateInstance(tabFrBtn).show();
    } else if (savedActiveTab === 'tabThirdPartyBtn' && tabTpBtn && typeof bootstrap !== 'undefined') {
        bootstrap.Tab.getOrCreateInstance(tabTpBtn).show();
    }
    if (tabFrBtn?.classList.contains('active')) syncTpRateCols(false);
    [tabTpBtn, tabFrBtn].forEach(btn => {
        btn?.addEventListener('shown.bs.tab', function () {
            const isTp = (this.id === 'tabThirdPartyBtn');
            try { sessionStorage.setItem('mapping_draft_active_tab', this.id); } catch (e) {}
            syncTpRateCols(isTp);
        });
    });

    // Unit "Other" toggle + custom value on submit
    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('tp-product-name-input')) {
            applyDraftHsnConfigToProductCard(e.target);
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('gen-unit-select')) {
            const wrap = e.target.parentElement;
            const customInp = wrap?.querySelector('.gen-custom-unit');
            if (customInp) {
                const isOther = e.target.value === 'Other';
                customInp.classList.toggle('d-none', !isOther);
                if (isOther) customInp.focus();
            }
        }
        if (e.target.classList.contains('gen-gst-type')) {
            const card = e.target.closest('.tp-product-card');
            if (card) updateDraftGstPreview(card);
        }
    });

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('attr-num-decimal')) {
            let v = e.target.value.replace(/[^0-9.]/g, '');
            const parts = v.split('.');
            if (parts.length > 2) {
                v = parts[0] + '.' + parts.slice(1).join('');
            }
            if (e.target.value !== v) e.target.value = v;
        }
        if (e.target.classList.contains('gen-gst')) {
            const card = e.target.closest('.tp-product-card');
            if (card) updateDraftGstPreview(card);
        }
    });

    function updateDraftGstPreview(card) {
        const typeEl = card.querySelector('.gen-gst-type');
        const rateEl = card.querySelector('.gen-gst');
        const prevEl = card.querySelector('.gen-gst-split-preview');
        if (!typeEl || !rateEl || !prevEl) return;
        const type = typeEl.value || 'BOTH';
        if (type === 'EXEMPTED') {
            rateEl.value = '0';
            rateEl.readOnly = true;
            prevEl.textContent = '(0%)';
            return;
        }
        rateEl.readOnly = false;
        const rate = parseFloat(rateEl.value || '0') || 0;
        if (type === 'BOTH') {
            const half = (rate / 2).toFixed(2).replace(/\.00$/, '');
            prevEl.textContent = `(CGST ${half}% + SGST ${half}%)`;
        } else {
            prevEl.textContent = `(${type} ${rate}%)`;
        }
    }

    document.querySelectorAll('.tp-product-card').forEach(updateDraftGstPreview);

    const draftRollGstTypeEl = document.getElementById('draftRollGstType');
    const draftRollGstRateEl = document.getElementById('draftRollGstRate');
    const draftRollGstPrevEl = document.getElementById('draftRollGstSplitPreview');
    function updateDraftRollGstPreview() {
        if (!draftRollGstTypeEl || !draftRollGstRateEl || !draftRollGstPrevEl) return;
        const t = draftRollGstTypeEl.value || 'BOTH';
        if (t === 'EXEMPTED') {
            draftRollGstRateEl.value = '0';
            draftRollGstRateEl.readOnly = true;
            draftRollGstPrevEl.textContent = '(0%)';
            return;
        }
        draftRollGstRateEl.readOnly = false;
        const r = parseFloat(draftRollGstRateEl.value || '0') || 0;
        if (t === 'BOTH') {
            const half = (r / 2).toFixed(2).replace(/\.00$/, '');
            draftRollGstPrevEl.textContent = `(CGST ${half}% + SGST ${half}%)`;
        } else {
            draftRollGstPrevEl.textContent = `(${t} ${r}%)`;
        }
    }
    draftRollGstTypeEl?.addEventListener('change', updateDraftRollGstPreview);
    draftRollGstRateEl?.addEventListener('input', updateDraftRollGstPreview);
    updateDraftRollGstPreview();
});
</script>

<script>
window.parseJsonResponseSafe = function (res) {
    return res.text().then(function (txt) {
        try {
            return JSON.parse(txt);
        } catch (e) {
            throw new Error('Unexpected server response (HTTP ' + res.status + '). Please refresh the page and try again.');
        }
    });
};

window.__currentMappingBillId = <?= (int)$mappingBillId ?>;

window.ensureMappingDraftBeforeSubmit = function (targetForm) {
    if (window.__currentMappingBillId > 0) {
        return Promise.resolve({ id: window.__currentMappingBillId, isNew: false });
    }
    const headerForm = document.getElementById('mappingInvoiceHeaderForm');
    const sellerSel = document.getElementById('mappingSellerSelect');
    const invInput = document.getElementById('mappingInvoiceNumber');
    const dateInput = document.getElementById('mappingInvoiceDate');
    const concernSel = document.getElementById('adminTargetConcernSelect');

    const sellerId = (sellerSel?.value || '').trim();
    if (!sellerId) {
        sellerSel?.classList.add('is-invalid');
        sellerSel?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        sellerSel?.focus();
        if (typeof window.showDraftModernAlert === 'function') {
            window.showDraftModernAlert('Please select a Supplier / Person in Supplier Invoice Details before saving products.');
        }
        return Promise.reject({ handled: true });
    }
    sellerSel?.classList.remove('is-invalid');

    const invoiceDate = (dateInput?.value || '').trim();
    if (!invoiceDate) {
        dateInput?.classList.add('is-invalid');
        dateInput?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        dateInput?.focus();
        if (typeof window.showDraftModernAlert === 'function') {
            window.showDraftModernAlert('Please select a valid Invoice Date in Supplier Invoice Details.');
        }
        return Promise.reject({ handled: true });
    }
    dateInput?.classList.remove('is-invalid');

    if (invInput?.classList.contains('is-invalid')) {
        invInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        invInput.focus();
        if (typeof window.showDraftModernAlert === 'function') {
            window.showDraftModernAlert('This supplier invoice already exists in QR Generation. Open the existing QR invoice or enter a different number.');
        }
        return Promise.reject({ handled: true });
    }

    const payload = new FormData();
    const csrfInput = headerForm?.querySelector('input[name="_token"], input[name="csrf_token"]');
    if (csrfInput) {
        payload.append(csrfInput.name, csrfInput.value);
    }
    payload.append('seller_id', sellerId);
    payload.append('invoice_number', (invInput?.value || '').trim());
    payload.append('invoice_date', invoiceDate);
    payload.append('from_mapping_create', '1');
    if (concernSel && concernSel.value) {
        payload.append('concern_id', concernSel.value);
    }

    return fetch('<?= url('api/purchases/mapping/ensure-draft') ?>', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: payload
    })
    .then(window.parseJsonResponseSafe)
    .then(function (data) {
        if (!data || !data.success || !data.mapping_bill_id) {
            throw new Error((data && data.message) ? data.message : 'Unable to create mapping invoice draft.');
        }
        window.__currentMappingBillId = parseInt(data.mapping_bill_id, 10);
        if (targetForm) {
            targetForm.action = '<?= url('purchases/mapping/draft/') ?>' + window.__currentMappingBillId + '/add-product';
        }
        document.querySelectorAll('form[action*="/purchases/mapping/draft/0/"]').forEach(function (f) {
            f.action = f.action.replace('/purchases/mapping/draft/0/', '/purchases/mapping/draft/' + window.__currentMappingBillId + '/');
        });
        return { id: window.__currentMappingBillId, isNew: true };
    });
};

document.addEventListener('DOMContentLoaded', function () {
    const sellerSel = document.getElementById('mappingSellerSelect');
    const invInput = document.getElementById('mappingInvoiceNumber');
    const errEl = document.getElementById('mappingInvoiceError');
    const btnUse = document.getElementById('btnUseExistingMappingInvoice');
    const btnUseCard = document.getElementById('btnUseExistingMappingInvoiceCard');
    const previewCard = document.getElementById('existingInvoicePreviewCard');
    const previewBody = document.getElementById('existingInvoicePreviewBody');
    const btnSave = document.getElementById('btnSaveNewMappingInvoice');
    const initialDraftId = <?= (int)$mappingBillId ?>;
    const initialSellerId = String(<?= (int)($bill['seller_id'] ?? 0) ?>);
    const initialInvoiceNum = <?= json_encode((string)($bill['invoice_number'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
    let debounceTimer = null;

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function clearExistingState() {
        invInput?.classList.remove('is-invalid');
        invInput?.setCustomValidity('');
        if (errEl) { errEl.classList.add('d-none'); errEl.textContent = ''; }
        btnUse?.classList.add('d-none');
        previewCard?.classList.add('d-none');
        if (previewBody) previewBody.innerHTML = '';
        if (btnSave) btnSave.disabled = false;
    }

    let requestVersion = 0;
    let lookupController;
    let lastLookup = '';
    const invoiceDateInput = document.getElementById('mappingInvoiceDate');
    let previousDate = invoiceDateInput?.value;
    let filledDate = null;
    let autoSeller = false;
    const concernInput = document.getElementById('adminTargetConcernSelect');
    async function checkExistingInvoice() {
        clearTimeout(debounceTimer);
        if (!sellerSel || !invInput?.value.trim()) return;
        const params = new URLSearchParams({header_only: '1', seller_id: sellerSel.value,
            draft_id: String(window.__currentMappingBillId || initialDraftId),
            invoice_number: invInput.value.trim(), concern_id: concernInput?.value || ''});
        if (lastLookup === params.toString()) return;
        lastLookup = params.toString();
        const version = ++requestVersion;
        lookupController?.abort();
        lookupController = new AbortController();
        clearExistingState();
        btnUseCard?.classList.add('d-none');
        try {
            const response = await fetch(<?= json_encode(url('api/purchases/mapping/check-invoice')) ?> + '?' + params, {signal: lookupController.signal});
            const result = await response.json();
            if (version !== requestVersion) return;
            if (result.duplicate) {
                invInput.setCustomValidity(result.message);
                invInput.classList.add('is-invalid');
                errEl.textContent = result.message;
                errEl.classList.remove('d-none');
                errEl.classList.add('d-block');
                return;
            }
            if (!result.success) throw new Error(result.message || 'Invoice lookup failed.');
            if (!result.record) return;
            const record = result.record;
            if (!sellerSel.value && record.supplier) {
                sellerSel.value = String(record.supplier.id);
                autoSeller = Boolean(sellerSel.value);
            }
            if (filledDate === null) previousDate = invoiceDateInput.value;
            invoiceDateInput.value = filledDate = record.date;
            previewBody.textContent = [record.purchase_number, record.date, record.supplier?.company,
                record.supplier?.name, record.supplier?.phone, record.supplier?.email, record.supplier?.address,
                record.supplier?.city, record.supplier?.state, record.supplier?.gst_number].filter(Boolean).join(' · ');
            for (const doc of record.documents || []) {
                const link = document.createElement('a');
                const target = new URL(doc.url, document.baseURI);
                if (!['http:', 'https:'].includes(target.protocol)) continue;
                link.href = target.href;
                link.textContent = doc.name;
                link.className = 'ms-2';
                link.target = '_blank';
                link.rel = 'noopener';
                if (/^(?:image\/)?(?:avif|jpe?g|png|webp|gif)$/i.test(doc.type) || /\.(?:avif|jpe?g|png|webp|gif)$/i.test(target.pathname)) {
                    const thumbnail = document.createElement('img');
                    thumbnail.src = target.href;
                    thumbnail.alt = doc.name;
                    thumbnail.className = 'img-thumbnail d-block my-2';
                    thumbnail.style.maxHeight = '110px';
                    link.prepend(thumbnail);
                }
                previewBody.append(link);
            }
            previewCard.classList.remove('d-none');
            const docsInput = document.getElementById('purchaseDocuments');
            if (sellerSel) {
                sellerSel.style.pointerEvents = 'none';
                sellerSel.style.backgroundColor = '#f8f9fa';
                sellerSel.tabIndex = -1;
            }
            if (invoiceDateInput) {
                invoiceDateInput.readOnly = true;
                invoiceDateInput.style.backgroundColor = '#f8f9fa';
            }
            if (docsInput) docsInput.disabled = true;
        } catch (error) {
            if (version !== requestVersion) return;
            lastLookup = '';
            previewBody.textContent = error.message;
            previewCard.classList.remove('d-none');
            const docsInput = document.getElementById('purchaseDocuments');
            if (sellerSel) {
                sellerSel.style.pointerEvents = 'none';
                sellerSel.style.backgroundColor = '#f8f9fa';
                sellerSel.tabIndex = -1;
            }
            if (invoiceDateInput) {
                invoiceDateInput.readOnly = true;
                invoiceDateInput.style.backgroundColor = '#f8f9fa';
            }
            if (docsInput) docsInput.disabled = true;
        }
    }

    function scheduleCheck() {
        ++requestVersion;
        lastLookup = '';
        lookupController?.abort();
        errEl?.classList.remove('d-block');
        if (filledDate !== null && invoiceDateInput.value === filledDate) invoiceDateInput.value = previousDate;
        filledDate = null;
        if (autoSeller) sellerSel.value = '';
        autoSeller = false;
        const docsInput = document.getElementById('purchaseDocuments');
        if (sellerSel) {
            sellerSel.style.pointerEvents = '';
            sellerSel.style.backgroundColor = '';
            sellerSel.tabIndex = 0;
        }
        if (invoiceDateInput) {
            invoiceDateInput.readOnly = false;
            invoiceDateInput.style.backgroundColor = '';
        }
        if (docsInput) docsInput.disabled = false;
        clearExistingState();
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(checkExistingInvoice, 150);
    }

    sellerSel?.addEventListener('change', function () {
        autoSeller = false;
        sellerSel.classList.remove('is-invalid');
        scheduleCheck();
    });
    concernInput?.addEventListener('change', scheduleCheck);
    invInput?.addEventListener('input', scheduleCheck);
    invInput?.addEventListener('blur', checkExistingInvoice);
    if (invInput?.value.trim()) {
        checkExistingInvoice();
    }
});
</script>

<?php if (!$invoiceLocked && (hasPermission('sellers', 'create') || hasPermission('production_purchase_mapping', 'create') || hasPermission('production_purchase_mapping', 'edit'))): ?>
<div class="modal fade" id="createMappingSupplierModal" tabindex="-1" aria-labelledby="createMappingSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= url('purchases/mapping/create-supplier') ?>" id="createMappingSupplierForm">
                <?= CSRF::field() ?>
                <input type="hidden" name="supplier_profile_only" value="1">
                <input type="hidden" name="return_to" value="purchases/mapping/create">
                <input type="hidden" name="return_draft_id" value="<?= (int)$mappingBillId ?>">
                <input type="hidden" name="return_invoice_number" id="mappingReturnInvoiceNumber" value="<?= e($currentInvoiceNumVal) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="createMappingSupplierModalLabel">
                        <i class="bi bi-person-plus me-2 text-primary"></i>Create Supplier
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Contact Person / Supplier Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control text-uppercase" required minlength="2" maxlength="200" autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Company / Business Name <span class="text-danger">*</span></label>
                            <input type="text" name="company" class="form-control text-uppercase" required minlength="2" maxlength="300" autocomplete="organization">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control" required pattern="[6-9][0-9]{9}" maxlength="10" inputmode="numeric" autocomplete="tel">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control" maxlength="255" autocomplete="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">GSTIN / Tax ID</label>
                            <input type="text" name="gst_number" class="form-control text-uppercase font-monospace" maxlength="15">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">City / District <span class="text-danger">*</span></label>
                            <input type="text" name="city" class="form-control text-uppercase" required maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">State <span class="text-danger">*</span></label>
                            <input type="text" name="state" class="form-control text-uppercase" required maxlength="100" value="TAMIL NADU">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Full Business Address <span class="text-danger">*</span></label>
                            <textarea name="address" class="form-control text-uppercase" required maxlength="500" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Save Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('createMappingSupplierForm')?.addEventListener('submit', function () {
    const retInv = document.getElementById('mappingReturnInvoiceNumber');
    const curInv = document.getElementById('mappingInvoiceNumber');
    if (retInv && curInv) {
        retInv.value = curInv.value;
    }
});
</script>
<?php endif; ?>

<script>
(function () {
    let selectedDocFiles = [];
    const docInput = document.getElementById('purchaseDocuments');
    const multiPreviewContainer = document.getElementById('multiDocumentPreviewContainer');
    const docPreviewCardsRow = document.getElementById('docPreviewCardsRow');
    const selectedDocCountLabel = document.getElementById('selectedDocCountLabel');
    const btnClearAllDocs = document.getElementById('btnClearAllDocs');

    function syncDocInputFiles() {
        if (!docInput) return;
        try {
            const dt = new DataTransfer();
            selectedDocFiles.forEach(file => dt.items.add(file));
            docInput.files = dt.files;
        } catch (e) {
            console.warn('DataTransfer sync not supported:', e);
        }
    }

    function renderDocumentPreviews() {
        if (!docPreviewCardsRow || !multiPreviewContainer) return;
        docPreviewCardsRow.innerHTML = '';

        if (selectedDocFiles.length === 0) {
            multiPreviewContainer.classList.add('d-none');
            if (btnClearAllDocs) btnClearAllDocs.classList.add('d-none');
            return;
        }

        multiPreviewContainer.classList.remove('d-none');
        if (btnClearAllDocs) btnClearAllDocs.classList.remove('d-none');
        if (selectedDocCountLabel) {
            selectedDocCountLabel.innerHTML = `<i class="bi bi-paperclip me-1 text-primary"></i>${selectedDocFiles.length} invoice${selectedDocFiles.length > 1 ? 's' : ''} selected`;
        }

        selectedDocFiles.forEach((file, index) => {
            const ext = file.name.split('.').pop().toLowerCase();
            const isImg = ['jpg', 'jpeg', 'png', 'webp', 'avif'].includes(ext) || file.type.startsWith('image/');
            const isPdf = ext === 'pdf' || file.type === 'application/pdf';
            const sizeStr = file.size > 1024 * 1024
                ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
                : Math.max(1, Math.round(file.size / 1024)) + ' KB';

            const col = document.createElement('div');
            col.className = 'col-sm-6 col-md-4 col-lg-3';

            const card = document.createElement('div');
            card.className = 'card h-100 border shadow-xs bg-white';
            card.style.fontSize = '12px';

            const cardBody = document.createElement('div');
            cardBody.className = 'card-body p-2 d-flex flex-column justify-content-between';

            const thumbBox = document.createElement('div');
            thumbBox.className = 'd-flex align-items-center justify-content-center mb-1 rounded bg-light border';
            thumbBox.style.height = '75px';
            thumbBox.style.overflow = 'hidden';
            thumbBox.style.position = 'relative';

            if (isImg) {
                const img = document.createElement('img');
                img.className = 'img-fluid';
                img.style.maxHeight = '75px';
                img.style.objectFit = 'contain';
                img.src = URL.createObjectURL(file);
                thumbBox.appendChild(img);
            } else if (isPdf) {
                thumbBox.innerHTML = '<i class="bi bi-file-earmark-pdf text-danger fs-2"></i>';
            } else {
                thumbBox.innerHTML = '<i class="bi bi-file-earmark-text text-secondary fs-2"></i>';
            }

            const infoBox = document.createElement('div');
            infoBox.innerHTML = `
                <div class="fw-semibold text-truncate" title="${file.name}">${file.name}</div>
                <div class="d-flex align-items-center justify-content-between text-muted mt-1" style="font-size:10px;">
                    <span>${sizeStr}</span>
                    <span class="badge ${isImg ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle'}" style="font-size:9px;">
                        ${isImg ? 'AVIF Auto' : 'PDF'}
                    </span>
                </div>
            `;

            const actionsBox = document.createElement('div');
            actionsBox.className = 'd-flex justify-content-between align-items-center mt-2 pt-1 border-top';

            const btnView = document.createElement('button');
            btnView.type = 'button';
            btnView.className = 'btn btn-xs btn-outline-primary py-0 px-2';
            btnView.style.fontSize = '11px';
            btnView.innerHTML = '<i class="bi bi-eye me-1"></i>View';
            btnView.onclick = function () {
                window.open(URL.createObjectURL(file), '_blank', 'noopener,noreferrer');
            };

            const btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn-xs btn-outline-danger py-0 px-1';
            btnDel.title = 'Remove invoice';
            btnDel.innerHTML = '<i class="bi bi-trash"></i>';
            btnDel.onclick = function () {
                removeSelectedDocFile(index);
            };

            actionsBox.appendChild(btnView);
            actionsBox.appendChild(btnDel);

            cardBody.appendChild(thumbBox);
            cardBody.appendChild(infoBox);
            cardBody.appendChild(actionsBox);
            card.appendChild(cardBody);
            col.appendChild(card);
            docPreviewCardsRow.appendChild(col);
        });
    }

    if (docInput) {
        docInput.addEventListener('change', function () {
            if (docInput.files && docInput.files.length > 0) {
                Array.from(docInput.files).forEach(f => {
                    const exists = selectedDocFiles.some(existing =>
                        existing.name === f.name && existing.size === f.size && existing.lastModified === f.lastModified
                    );
                    if (!exists) {
                        selectedDocFiles.push(f);
                    }
                });
                syncDocInputFiles();
                renderDocumentPreviews();

                const headerForm = document.getElementById('mappingInvoiceHeaderForm');
                const isDraftMode = <?= (!$isCreateMode && !empty($mappingBillId)) ? 'true' : 'false' ?>;
                if (isDraftMode && headerForm) {
                    const fd = new FormData(headerForm);
                    docInput.disabled = true;
                    fetch(headerForm.action, {
                        method: 'POST',
                        body: fd,
                        credentials: 'same-origin'
                    }).then(function () {
                        window.location.reload();
                    }).catch(function () {
                        docInput.disabled = false;
                    });
                }
            }
        });
    }

    window.removeSelectedDocFile = function (index) {
        if (index >= 0 && index < selectedDocFiles.length) {
            selectedDocFiles.splice(index, 1);
            syncDocInputFiles();
            renderDocumentPreviews();
        }
    };

    const DOCS_STORAGE_KEY = 'purchase_draft_docs_v1';

    function persistSelectedDocFiles() {
        try {
            if (!selectedDocFiles || selectedDocFiles.length === 0) {
                sessionStorage.removeItem(DOCS_STORAGE_KEY);
                return;
            }
            Promise.all(selectedDocFiles.map(file => new Promise(resolve => {
                const reader = new FileReader();
                reader.onload = () => resolve({ name: file.name, type: file.type, dataUrl: reader.result });
                reader.onerror = () => resolve(null);
                reader.readAsDataURL(file);
            }))).then(items => {
                const valid = items.filter(Boolean);
                try {
                    sessionStorage.setItem(DOCS_STORAGE_KEY, JSON.stringify(valid));
                } catch (e) {}
            });
        } catch (e) {}
    }

    if (docInput) {
        docInput.addEventListener('change', function () {
            setTimeout(persistSelectedDocFiles, 50);
        });
        docInput.closest('form')?.addEventListener('submit', function () {
            try { sessionStorage.removeItem(DOCS_STORAGE_KEY); } catch (e) {}
        });
        <?php if (!empty($draft['id'])): ?>
        try {
            const rawSaved = sessionStorage.getItem(DOCS_STORAGE_KEY);
            if (rawSaved) {
                const parsed = JSON.parse(rawSaved);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    Promise.all(parsed.map(item => fetch(item.dataUrl).then(r => r.blob()).then(b => new File([b], item.name, { type: item.type || b.type })))).then(files => {
                        selectedDocFiles = files;
                        const dt = new DataTransfer();
                        files.forEach(f => dt.items.add(f));
                        docInput.files = dt.files;
                        if (typeof renderDocumentPreviews === 'function') renderDocumentPreviews();
                    }).catch(() => {});
                }
            }
        } catch (e) {}
        <?php else: ?>
        try { sessionStorage.removeItem(DOCS_STORAGE_KEY); } catch (e) {}
        <?php endif; ?>
    }

    window.clearAllSelectedDocumentFiles = function () {
        selectedDocFiles = [];
        if (docInput) docInput.value = '';
        try { sessionStorage.removeItem(DOCS_STORAGE_KEY); } catch (e) {}
        renderDocumentPreviews();
    };

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('tp-product-name-input')) {
            applyDraftHsnConfigToProductCard(e.target);
        }
    });

    document.addEventListener('change', function (e) {
        const input = e.target;
        if (!input.classList || !input.classList.contains('js-mapping-item-image-input')) return;
        const file = input.files && input.files[0];
        const uploadUrl = input.getAttribute('data-upload-url');
        if (!file || !uploadUrl) return;

        const cell = input.closest('.js-item-image-cell');
        const fd = new FormData();
        fd.append('item_image', file);
        const csrfInput = document.querySelector('#mappingInvoiceHeaderForm input[name="csrf_token"], input[name="csrf_token"]');
        if (csrfInput) fd.append('csrf_token', csrfInput.value);

        fetch(uploadUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(r => r.json())
            .then(data => {
                if (data && data.success && data.image_url && cell) {
                    let link = cell.querySelector('a');
                    if (!link) {
                        link = document.createElement('a');
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.title = 'View uploaded image';
                        link.innerHTML = '<img alt="Item" style="width:32px;height:32px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;">';
                        cell.insertBefore(link, cell.firstChild);
                    }
                    link.href = data.image_url;
                    const img = link.querySelector('img');
                    if (img) img.src = data.image_url;
                } else {
                    alert((data && data.message) || 'Image upload failed.');
                }
            })
            .catch(() => alert('Image upload failed.'));
    });
})();
</script>
<script>
(function() {
    function formatSplitPreview(rate) {
        const r = parseFloat(rate);
        if (!Number.isFinite(r) || r <= 0) return '(0%)';
        const half = (r / 2).toFixed(2);
        return `(CGST ${half}% + SGST ${half}%)`;
    }

    document.addEventListener('input', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('gen-gst')) {
            const col = e.target.closest('.col-6, div');
            const preview = col ? col.querySelector('.gen-gst-split-preview') : null;
            if (preview) preview.textContent = formatSplitPreview(e.target.value);
        }
    });
    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('gen-gst')) {
            const col = e.target.closest('.col-6, div');
            const preview = col ? col.querySelector('.gen-gst-split-preview') : null;
            if (preview) preview.textContent = formatSplitPreview(e.target.value);
        }
    });

    const rollHsn = document.getElementById('draftRollHsnInput');
    const rollGst = document.getElementById('draftRollGstRate');
    const rollPreview = document.getElementById('draftRollGstSplitPreview');

    function syncRollPreview() {
        if (rollGst && rollPreview) {
            rollPreview.textContent = formatSplitPreview(rollGst.value);
        }
    }

    function applyRollHsnGst() {
        if (!rollHsn || !rollGst || typeof draftHsnList === 'undefined') return;
        const code = String(rollHsn.value || '').trim();
        if (!code) return;
        const match = draftHsnList.find(it => String(it.hsn_code || '').trim() === code);
        if (match && match.gst_rate !== undefined && match.gst_rate !== null) {
            rollGst.value = Number(match.gst_rate).toFixed(2).replace(/\.00$/, '');
            syncRollPreview();
        }
    }

    if (rollGst) {
        rollGst.addEventListener('input', syncRollPreview);
        rollGst.addEventListener('change', syncRollPreview);
    }
    if (rollHsn) {
        rollHsn.addEventListener('change', applyRollHsnGst);
        rollHsn.addEventListener('blur', applyRollHsnGst);
    }
})();

(function () {
    const catItems = <?= json_encode(array_values(array_unique(array_filter(array_map(static fn($c) => trim((string)($c['name'] ?? '')), $categories ?? []))))) ?>;
    const subcatItems = <?= json_encode(array_values(array_unique(array_filter(array_map(static fn($s) => trim((string)($s['name'] ?? '')), $subcategories ?? []))))) ?>;
    const prodItems = <?= json_encode(array_values(array_filter(array_map(static function ($p) {
        $name = trim((string)($p['name'] ?? ''));
        if ($name === '') return null;
        $meta = array_filter([trim((string)($p['category'] ?? '')), trim((string)($p['brand'] ?? ''))]);
        return ['label' => $name, 'sub' => implode(' · ', $meta)];
    }, $existingProducts ?? [])))) ?>;

    const menu = document.createElement('div');
    menu.className = 'dropdown-menu shadow-sm p-0';
    menu.style.cssText = 'position:fixed;z-index:1060;display:none;max-height:240px;overflow-y:auto;';
    document.body.appendChild(menu);

    let activeInput = null;
    let isSelecting = false;
    function hideMenu() {
        menu.classList.remove('show');
        menu.style.display = 'none';
        menu.innerHTML = '';
        activeInput = null;
    }

    function showMenu(input, rawItems) {
        const items = rawItems.map(it => typeof it === 'string' ? { label: it, sub: '' } : it);
        const q = input.value.trim().toLowerCase();
        const filtered = !q
            ? items.slice(0, 100)
            : items.filter(it => it.label.toLowerCase().includes(q) || it.sub.toLowerCase().includes(q)).slice(0, 80);
        if (!filtered.length) {
            hideMenu();
            return;
        }
        activeInput = input;
        const rect = input.getBoundingClientRect();
        menu.style.top = `${rect.bottom + 2}px`;
        menu.style.left = `${Math.min(rect.left, window.innerWidth - 280)}px`;
        menu.style.width = `${Math.max(rect.width, 240)}px`;
        menu.innerHTML = '';
        filtered.forEach(it => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'dropdown-item py-2 px-3 border-bottom text-wrap';
            btn.innerHTML = `<div class="fw-semibold small text-dark">${it.label.replace(/</g, '&lt;')}</div>` +
                (it.sub ? `<div class="text-muted" style="font-size:11px;">${it.sub.replace(/</g, '&lt;')}</div>` : '');
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault();
                isSelecting = true;
                input.value = it.label;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                if (typeof window.autoMatchHsnFromFields === 'function') {
                    window.autoMatchHsnFromFields(input);
                }
                isSelecting = false;
                hideMenu();
            });
            menu.appendChild(btn);
        });
        menu.classList.add('show');
        menu.style.display = 'block';
    }

    function bindDropdown(selector, items) {
        document.addEventListener('focusin', (e) => {
            if (e.target && e.target.matches(selector)) showMenu(e.target, items);
        });
        document.addEventListener('input', (e) => {
            if (!isSelecting && e.target && e.target.matches(selector)) showMenu(e.target, items);
        });
    }

    bindDropdown('.gen-category-input', catItems);
    bindDropdown('.gen-subcategory-input', subcatItems);
    bindDropdown('.tp-product-name-input', prodItems);

    document.addEventListener('click', (e) => {
        if (activeInput && e.target !== activeInput && !menu.contains(e.target)) hideMenu();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') hideMenu();
    });
})();

(function () {
    function updateGstSplit(el) {
        const card = el?.closest('.tp-product-card, .card, form');
        if (!card) return;
        const gstInput = card.querySelector('.gen-gst');
        const typeSelect = card.querySelector('.gen-gst-type');
        const preview = card.querySelector('.gen-gst-split-preview');
        if (!gstInput || !preview) return;
        const rate = parseFloat(gstInput.value || '0') || 0;
        const type = String(typeSelect?.value || 'BOTH').toUpperCase();
        const fmt = (n) => String(Number(n.toFixed(2)));
        if (type === 'EXEMPTED' || rate <= 0) {
            preview.textContent = '(Exempted)';
        } else if (type === 'BOTH') {
            const half = fmt(rate / 2);
            preview.textContent = `(CGST ${half}% + SGST ${half}%)`;
        } else {
            preview.textContent = `(${type} ${fmt(rate)}%)`;
        }
    }
    window.updateDraftGstSplit = updateGstSplit;

    function setHsnMatchStatus(card, text, toneClass) {
        if (!card) return;
        let badge = card.querySelector('.gen-hsn-match-status');
        if (!badge) {
            const hsnWrap = card.querySelector('.gen-hsn')?.closest('.col-6, .col-md, .col-md-3, div[class*="col-"]');
            if (hsnWrap) {
                badge = document.createElement('div');
                badge.className = 'gen-hsn-match-status small mt-1';
                hsnWrap.appendChild(badge);
            }
        }
        if (badge) {
            badge.className = 'gen-hsn-match-status small mt-1 ' + (toneClass || 'text-muted');
            badge.textContent = text || '';
        }
    }

    function autoMatchHsnFromFields(el) {
        const card = el?.closest('.tp-product-card, .card, form');
        const list = window.draftHsnList || [];
        if (!card || !list.length) return;
        const cat = String(card.querySelector('.gen-category-input')?.value || '').trim().toLowerCase();
        const sub = String(card.querySelector('.gen-subcategory-input')?.value || '').trim().toLowerCase();
        const prod = String(card.querySelector('.tp-product-name-input')?.value || '').trim().toLowerCase();
        const hsnInp = card.querySelector('.gen-hsn');
        const gstInp = card.querySelector('.gen-gst');

        if (!cat && !sub && !prod) {
            setHsnMatchStatus(card, '', '');
            return;
        }

        const norm = (v) => String(v || '').trim().toLowerCase();
        const getCat = (it) => norm(it.categories || it.category_name);
        const getSub = (it) => norm(it.subcategories || it.subcategory_name);
        const getProd = (it) => norm(it.sub_subcategories || it.sub_subcategory_name || it.product_name);

        const tiers = [
            () => (prod && sub && cat) ? list.filter(it => getProd(it) === prod && getSub(it) === sub && getCat(it) === cat) : [],
            () => (prod && sub) ? list.filter(it => getProd(it) === prod && getSub(it) === sub) : [],
            () => (prod && cat) ? list.filter(it => getProd(it) === prod && getCat(it) === cat) : [],
            () => prod ? list.filter(it => getProd(it) === prod) : [],
            () => (sub && cat) ? list.filter(it => getSub(it) === sub && getCat(it) === cat) : [],
            () => sub ? list.filter(it => getSub(it) === sub) : [],
            () => cat ? list.filter(it => getCat(it) === cat) : []
        ];

        let matches = [];
        for (const runTier of tiers) {
            matches = runTier();
            if (matches.length > 0) break;
        }

        if (matches.length > 1) {
            if (hsnInp && hsnInp.dataset.hsnAutofilled === '1') {
                hsnInp.value = '';
                delete hsnInp.dataset.hsnAutofilled;
                delete hsnInp.dataset.hsnConfigId;
            }
            if (gstInp && gstInp.dataset.hsnAutofilled === '1') {
                gstInp.value = '';
                delete gstInp.dataset.hsnAutofilled;
                updateGstSplit(gstInp);
            }
            setHsnMatchStatus(card, `Multiple HSNs match (${matches.length}) — please select`, 'text-warning fw-semibold');
            return;
        }

        if (matches.length === 0) {
            if (typeof window.resolveUnifiedHsnForCard === 'function') {
                window.resolveUnifiedHsnForCard(card);
                return;
            }
            if (hsnInp && hsnInp.dataset.hsnAutofilled === '1') {
                hsnInp.value = '';
                delete hsnInp.dataset.hsnAutofilled;
                delete hsnInp.dataset.hsnConfigId;
            }
            if (gstInp && gstInp.dataset.hsnAutofilled === '1') {
                gstInp.value = '';
                delete gstInp.dataset.hsnAutofilled;
                updateGstSplit(gstInp);
            }
            setHsnMatchStatus(card, 'No HSN match — enter manually', 'text-muted');
            return;
        }

        const match = matches[0];
        if (hsnInp && match.hsn_code) {
            hsnInp.value = String(match.hsn_code);
            hsnInp.dataset.hsnAutofilled = '1';
            if (match.id) hsnInp.dataset.hsnConfigId = String(match.id);
        }
        if (gstInp && match.gst_rate !== null && match.gst_rate !== undefined && match.gst_rate !== '') {
            gstInp.value = String(Number(parseFloat(match.gst_rate).toFixed(2)));
            gstInp.dataset.hsnAutofilled = '1';
            updateGstSplit(gstInp);
        }
        setHsnMatchStatus(card, `Auto-matched HSN ${match.hsn_code}`, 'text-success');
    }
    window.autoMatchHsnFromFields = autoMatchHsnFromFields;

    document.addEventListener('change', (e) => {
        if (e.target && e.target.matches('.gen-category-input, .gen-subcategory-input, .tp-product-name-input')) {
            autoMatchHsnFromFields(e.target);
        } else if (e.target && e.target.matches('.gen-hsn')) {
            delete e.target.dataset.hsnAutofilled;
            setHsnMatchStatus(e.target.closest('.tp-product-card, .card, form'), '', '');
        }
    });
    document.addEventListener('input', (e) => {
        if (e.target && e.target.matches('.gen-gst, .gen-gst-type')) updateGstSplit(e.target);
        if (e.target && e.target.matches('.gen-hsn')) setTimeout(() => updateGstSplit(e.target), 0);
    });
    document.addEventListener('change', (e) => {
        if (e.target && e.target.matches('.gen-gst, .gen-gst-type')) updateGstSplit(e.target);
        if (e.target && e.target.matches('.gen-hsn')) setTimeout(() => updateGstSplit(e.target), 0);
    });
})();
</script>
<script><?php readfile((defined('BASE_PATH') ? BASE_PATH : __DIR__ . '/../../..') . '/public/js/tsc-qz-print.js'); ?></script>
