<?php if (hasPermission('media_manager', 'view')): ?>
    <details class="card border-0 shadow-sm mb-4 p-3" data-media-picker
             data-search-url="<?= e(url('admin/media/search')) ?>"
             data-concern="<?= isset($product) ? (int)($product['concern_id'] ?: 1) : '' ?>">
        <summary class="fw-semibold"><i class="bi bi-image me-2 text-primary"></i>Choose a product image from Media Manager</summary>
        <div class="d-flex flex-wrap align-items-start gap-2 mt-3">
            <input type="search" class="form-control form-control-sm w-auto" data-media-query aria-label="Search image names" placeholder="Search images" maxlength="120">
            <button type="button" class="btn btn-outline-primary btn-sm" data-media-search>Search library</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-media-clear hidden>Clear selection</button>
        </div>
        <input type="hidden" name="media_image_id">
        <p class="small text-muted mt-2 mb-0" data-media-status role="status"></p>
        <div class="d-flex gap-2 flex-wrap mt-2" data-media-results></div>
    </details>
    <script src="<?= e(asset('js/catalog-media-picker.js')) ?>" defer></script>
<?php endif; ?>
