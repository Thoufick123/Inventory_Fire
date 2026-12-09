<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-6">
                <code><?= e($product['code']) ?></code>
            </span>
            <span class="badge bg-success-subtle text-success border border-success-subtle">Own Production Style</span>
            <?php if (!empty($product['is_complementary'])): ?>
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-gift-fill me-1"></i>Complementary</span>
            <?php endif; ?>
        </div>
        <h2 class="mb-1 fw-bold"><?= e($product['name']) ?></h2>
        <div class="text-muted small d-flex align-items-center gap-2 flex-wrap">
            <span><i class="bi bi-folder2 me-1"></i><?= e($product['category_name'] ?? 'General') ?></span>
            <?php if (!empty($product['subcategory_name'])): ?>
                <i class="bi bi-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                <span><?= e($product['subcategory_name']) ?></span>
            <?php endif; ?>
            <?php if (!empty($product['sub_subcategory_name'])): ?>
                <i class="bi bi-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                <span><?= e($product['sub_subcategory_name']) ?></span>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('production/catalog') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Catalog
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Image & Core Info -->
    <div class="col-lg-4">
        <?php if (!empty($product['image_url'])): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body text-center p-3">
                    <img src="<?= e($product['image_url']) ?>" class="img-fluid rounded border shadow-sm w-100" style="max-height: 320px; object-fit: contain;" alt="<?= e($product['name']) ?>">
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-info-circle me-2 text-primary"></i>Style Details</h6>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Style Code:</span>
                        <span class="fw-semibold font-monospace text-primary"><?= e($product['code']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Brand / Label:</span>
                        <span class="fw-semibold"><?= e($product['brand_name'] ?? 'In-House') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Main Category:</span>
                        <span class="fw-semibold"><?= e($product['category_name'] ?? 'General') ?></span>
                    </li>
                    <?php if (!empty($product['subcategory_name'])): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Sub Category:</span>
                        <span class="fw-semibold"><?= e($product['subcategory_name']) ?></span>
                    </li>
                    <?php endif; ?>
                    <?php if (!empty($product['sub_subcategory_name'])): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Sub Sub Category:</span>
                        <span class="fw-semibold"><?= e($product['sub_subcategory_name']) ?></span>
                    </li>
                    <?php endif; ?>
                    <?php if (!empty($product['qr_code_prefix'])): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Whole Code for QR:</span>
                        <span class="fw-semibold font-monospace text-primary"><?= e($product['qr_code_prefix']) ?></span>
                    </li>
                    <?php endif; ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">HSN Code:</span>
                        <span class="fw-semibold font-monospace"><?= e($product['hsn_code'] ?: '—') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Default GST Rate:</span>
                        <span class="fw-semibold"><?= number_format((float)($product['gst_percentage'] ?? 0), 2) ?>%</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="text-muted small">Complementary:</span>
                        <span class="fw-semibold"><?= !empty($product['is_complementary']) ? 'Yes' : 'No' ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <?php if (!empty($product['description'])): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="card-title mb-0 fw-bold"><i class="bi bi-card-text me-2 text-primary"></i>Description</h6>
                </div>
                <div class="card-body text-muted small">
                    <?= nl2br(e($product['description'])) ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Product Attributes -->
    <div class="col-lg-8">
        <?php
        $decodedAttrs = [];
        if (!empty($product['attributes'])) {
            $tmpAttrs = is_array($product['attributes']) ? $product['attributes'] : json_decode((string)$product['attributes'], true);
            if (is_array($tmpAttrs)) {
                $decodedAttrs = $tmpAttrs;
            }
        }
        $pvo = is_array($decodedAttrs['production_variant_options'] ?? null) ? $decodedAttrs['production_variant_options'] : [];
        $rawSizes = $decodedAttrs['sizes'] ?? ($pvo['sizes'] ?? []);
        $rawColors = $decodedAttrs['colors'] ?? ($pvo['colors'] ?? []);
        $sizesList = is_array($rawSizes) ? array_filter($rawSizes, fn($v) => !is_array($v) && trim((string)$v) !== '') : [];
        $colorsList = is_array($rawColors) ? array_filter($rawColors, fn($v) => !is_array($v) && trim((string)$v) !== '') : [];
        $customAttrs = is_array($decodedAttrs['custom_attributes'] ?? null)
            ? $decodedAttrs['custom_attributes']
            : (is_array($pvo['custom_attributes'] ?? null) ? $pvo['custom_attributes'] : []);
        ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-palette2 me-2 text-primary"></i>Product Attributes
                </h5>
            </div>
            <div class="card-body p-4">
                <?php if (empty($sizesList) && empty($colorsList) && empty($customAttrs)): ?>
                    <p class="text-muted mb-0 small">No product attributes configured.</p>
                <?php else: ?>
                    <?php foreach ($customAttrs as $grp):
                        $gName = trim((string)($grp['name'] ?? ''));
                        $gVals = is_array($grp['values'] ?? null) ? array_filter($grp['values'], fn($v) => trim((string)$v) !== '') : [];
                        if ($gName === '' || empty($gVals)) continue;
                    ?>
                        <div class="mb-3">
                            <div class="text-muted small fw-semibold mb-2"><?= e($gName) ?>:</div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($gVals as $gv): ?>
                                    <span class="badge bg-light text-dark border px-3 py-2"><?= e((string)$gv) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!empty($sizesList)): ?>
                        <div class="mb-3">
                            <div class="text-muted small fw-semibold mb-2">Sizes:</div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($sizesList as $sz): ?>
                                    <span class="badge bg-light text-dark border px-3 py-2"><?= e((string)$sz) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($colorsList)): ?>
                        <div class="mb-3">
                            <div class="text-muted small fw-semibold mb-2">Colors:</div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($colorsList as $cl): ?>
                                    <span class="badge bg-light text-dark border px-3 py-2"><?= e((string)$cl) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php if (false): ?>
        <!-- Variant Items Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-boxes me-2 text-primary"></i> Garment Variants (<?= count($variants) ?> Items)
                </h5>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Active Variants</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Size</th>
                                <th>Color</th>
                                <th>Variant ID</th>
                                <th class="text-end">Prod. Cost</th>
                                <th class="text-end">MRP</th>
                                <th class="text-end">Selling Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($variants)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No variants configured for this style.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($variants as $v): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-dark-subtle text-dark border px-2 py-1">
                                                <?= e($v['size_code'] ?? ($v['size_name'] ?? 'Free Size')) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (!empty($v['color_hex'])): ?>
                                                    <span style="display:inline-block; width:14px; height:14px; border-radius:50%; background-color:<?= e($v['color_hex']) ?>; border:1px solid #ccc;"></span>
                                                <?php endif; ?>
                                                <span class="fw-semibold small"><?= e($v['color_name'] ?? 'Standard') ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <code><?= e($v['variant_code'] ?: ('V' . str_pad((string)$v['id'], 4, '0', STR_PAD_LEFT))) ?></code>
                                        </td>
                                        <td class="text-end fw-semibold text-primary">
                                            <?= formatCurrency((float)$v['production_cost']) ?>
                                        </td>
                                        <td class="text-end text-muted">
                                            <?= formatCurrency((float)$v['mrp']) ?>
                                        </td>
                                        <td class="text-end fw-bold text-success">
                                            <?= formatCurrency((float)$v['selling_price']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Production Programs Card -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <h5 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-kanban me-2 text-primary"></i> Linked Production Programs
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Program Code</th>
                                <th>Unit</th>
                                <th>Target Qty</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($programs)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No production programs initiated for this style yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($programs as $prg): ?>
                                    <tr>
                                        <td><code><?= e($prg['program_number'] ?? $prg['code'] ?? ('PRG-' . $prg['id'])) ?></code></td>
                                        <td><?= e($prg['unit_name'] ?? '—') ?></td>
                                        <td class="fw-semibold"><?= (int)($prg['planned_quantity'] ?? $prg['target_pieces'] ?? 0) ?> pcs</td>
                                        <td>
                                            <span class="badge bg-secondary"><?= e($prg['status']) ?></span>
                                        </td>
                                        <td class="small text-muted"><?= formatDate($prg['created_at']) ?></td>
                                        <td class="text-end">
                                            <div class="action-btns-group justify-content-end">
                                                <a href="<?= url('production/programs/view/' . $prg['id']) ?>" class="btn btn-outline-info btn-action-icon" title="View Program">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
