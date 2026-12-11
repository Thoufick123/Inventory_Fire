<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <h3 class="mb-0"><i class="bi bi-images me-2 text-primary"></i>Media Manager</h3>
        <span class="badge bg-primary-subtle text-primary border fw-semibold">
            Showing <?= count($images ?? []) ?> of <?= number_format((int)($totalCount ?? count($images ?? []))) ?> images
        </span>
    </div>
    <?php if ($canUpload): ?>
        <button type="button" class="btn btn-primary btn-sm fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#mediaUploadModal">
            <i class="bi bi-plus-circle me-1"></i>Add
        </button>
    <?php endif; ?>
</div>

<?php if ($canUpload): ?>
<div class="modal fade" id="mediaUploadModal" tabindex="-1" aria-labelledby="mediaUploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0" id="mediaUploadModalLabel"><i class="bi bi-cloud-upload text-primary me-2"></i>Upload Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= url('admin/media/upload') ?>" enctype="multipart/form-data" onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.disabled=true;b.innerHTML='<span class=\'spinner-border spinner-border-sm me-1\'></span>Uploading...';}">
                <?= CSRF::field() ?>
                <div class="modal-body p-4 d-flex flex-column gap-3">
                    <div>
                        <?php include BASE_PATH . '/views/partials/admin_concern_select.php'; ?>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold mb-1">Select Image</label>
                        <input class="form-control" type="file" name="image" aria-label="Image to upload"
                               accept="image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp" required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary btn-sm fw-semibold px-3" type="submit"><i class="bi bi-upload me-1"></i>Upload image</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<section class="card border-0 shadow-sm mb-4" id="cloudinary-usage" data-endpoint="<?= e(url('admin/media/usage')) ?>" aria-labelledby="cloudinary-usage-title">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
            <h4 class="h6 mb-0" id="cloudinary-usage-title"><i class="bi bi-cloud me-2 text-primary"></i>Cloudinary storage</h4>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnExportCloudinaryAll"><i class="bi bi-download me-1"></i>Export</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-usage-refresh>Refresh</button>
            </div>
        </div>
        <div class="small text-muted" data-usage-status role="status">Checking storage usage…</div>
        <div data-usage-values hidden>
            <div class="fw-semibold" data-usage-storage></div>
            <progress class="w-100 mt-2" data-usage-progress max="100" aria-label="Cloudinary storage used" hidden></progress>
            <div class="small text-muted mt-1" data-usage-credits></div>
            <div class="small text-muted" data-usage-checked></div>
        </div>
    </div>
</section>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <form class="d-flex gap-2" method="get" action="<?= url('admin/media') ?>">
        <?php if ($archived): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
        <input class="form-control form-control-sm" type="search" name="q" value="<?= e($query) ?>"
               aria-label="Search image names" placeholder="Search by image name" maxlength="120">
        <button class="btn btn-outline-primary btn-sm" type="submit">Search</button>
    </form>
    <?php if ($canSync): ?>
        <form id="media-library-sync" method="post" action="<?= url('admin/media/sync') ?>" class="d-flex align-items-center gap-2">
            <?= CSRF::field() ?>
            <button type="submit" class="btn btn-outline-primary btn-sm">Sync existing images</button>
            <span class="small text-muted" data-sync-status role="status"></span>
        </form>
    <?php endif; ?>
    <?php if ($canDelete && !empty($images)): ?>
        <div class="d-flex align-items-center gap-2 ms-auto" id="mediaBulkActions">
            <label class="form-check-label small d-flex align-items-center gap-1 mb-0" style="cursor:pointer;">
                <input type="checkbox" class="form-check-input mt-0" id="mediaSelectAll">
                <span>Select All</span>
            </label>
            <button type="button" class="btn btn-danger btn-sm d-none" id="btnMediaDeleteSelected">
                <i class="bi bi-trash me-1"></i>Delete Selected (<span id="mediaSelectedCount">0</span>)
            </button>
        </div>
    <?php endif; ?>
</div>

<?php if ($libraryError !== null): ?>
    <div class="alert alert-warning" role="status"><?= e($libraryError) ?></div>
<?php elseif (!$images): ?>
    <div class="card border-0 shadow-sm p-5 text-center text-muted">
        <?= $query !== '' ? 'No images match your search.' : ($archived ? 'No archived images.' : 'No images have been added to this library yet.') ?>
    </div>
<?php endif; ?>
<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3">
    <?php foreach ($images as $image): ?>
        <?php $imageUrl = uploadUrl($image['storage_url']); ?>
        <div class="col">
            <article class="card h-100 border-0 shadow-sm overflow-hidden position-relative">
                <?php if ($canDelete): ?>
                    <div class="position-absolute top-0 start-0 p-2" style="z-index: 5;">
                        <input type="checkbox" class="form-check-input media-select-chk shadow-sm" value="<?= (int)$image['id'] ?>" style="width: 18px; height: 18px; cursor: pointer;">
                    </div>
                <?php endif; ?>
                <a href="<?= e($imageUrl) ?>" target="_blank" rel="noopener" class="d-block ratio ratio-4x3 bg-light">
                    <img src="<?= e($imageUrl) ?>" alt="<?= e($image['original_name']) ?>" class="object-fit-contain" loading="lazy">
                </a>
                <div class="card-body p-3">
                    <h4 class="h6 text-truncate" title="<?= e($image['original_name']) ?>"><?= e($image['original_name']) ?></h4>
                    <p class="small text-muted mb-2">
                        <?php if ((int)$image['size_bytes'] > 0): ?><?= number_format((int)$image['size_bytes'] / 1024, 1) ?> KB · <?php endif; ?>
                        <?= e(str_replace('_', ' ', basename($image['source_folder']))) ?>
                    </p>
                    <button type="button" class="btn btn-outline-secondary btn-sm js-copy-media" data-url="<?= e($imageUrl) ?>">
                        <i class="bi bi-link-45deg me-1"></i><span>Copy link</span>
                    </button>
                    <?php if ($canDelete): ?>
                        <form class="d-inline-block" method="post" action="<?= url('admin/media/' . (int)$image['id'] . '/delete') ?>"
                              onsubmit="return confirm('Permanently delete this image from the library and its storage provider? This cannot be undone.');">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="archived" value="<?= (int)$archived ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1" aria-hidden="true"></i>Delete</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($canEdit): ?>
                        <details class="mt-2">
                            <summary class="small text-primary">Manage image</summary>
                            <form class="mt-2" method="post" action="<?= url('admin/media/' . (int)$image['id'] . '/update') ?>">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="archived" value="<?= $archived ? '1' : '0' ?>">
                                <input type="text" class="form-control form-control-sm mb-2" name="name" value="<?= e($image['original_name']) ?>" maxlength="255" aria-label="Image name" required>
                                <button class="btn btn-outline-primary btn-sm" name="action" value="rename">Save name</button>
                                <button class="btn btn-outline-secondary btn-sm" name="action" value="<?= $archived ? 'restore' : 'archive' ?>">
                                    <?= $archived ? 'Restore' : 'Archive' ?>
                                </button>
                            </form>
                        </details>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>
<?php if ($next !== null): ?>
    <div class="mt-3 d-flex justify-content-center">
        <a class="btn btn-outline-primary btn-sm px-4 fw-semibold" href="<?= e(url('admin/media?' . http_build_query(['q' => $query, 'archived' => (int)$archived, 'before' => $next]))) ?>">
            Load Older Images <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
<?php endif; ?>
<script>
const librarySync = document.getElementById('media-library-sync');
if (librarySync) {
    const syncButton = librarySync.querySelector('button');
    const syncStatus = librarySync.querySelector('[data-sync-status]');
    async function syncExistingImages(force) {
        if (syncButton.disabled) return;
        syncButton.disabled = true;
        syncStatus.textContent = 'Checking existing images…';
        try {
            let more;
            do {
                const fields = new FormData(librarySync);
                if (force) fields.set('force', '1');
                force = false;
                const response = await fetch(librarySync.action, {
                    method: 'POST', body: fields, headers: { Accept: 'application/json' }
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message);
                more = result.data.more;
                if (result.data.reload) location.reload();
            } while (more);
            syncStatus.textContent = 'Library is up to date.';
        } catch (error) {
            syncStatus.textContent = error.message || 'Unable to sync images.';
        } finally {
            syncButton.disabled = false;
        }
    }
    librarySync.addEventListener('submit', event => {
        event.preventDefault();
        syncExistingImages(true);
    });
    syncExistingImages(false);
}

const usagePanel = document.getElementById('cloudinary-usage');
const refreshUsage = usagePanel.querySelector('[data-usage-refresh]');
const usageStatus = usagePanel.querySelector('[data-usage-status]');
const usageValues = usagePanel.querySelector('[data-usage-values]');
const usageProgress = usagePanel.querySelector('[data-usage-progress]');
const formatUsage = new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 });

function formatStorage(bytes) {
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let unit = 0;
    while (bytes >= 1000 && unit < units.length - 1) {
        bytes /= 1000;
        unit++;
    }
    return formatUsage.format(bytes) + ' ' + units[unit];
}

async function loadCloudinaryUsage(force = false) {
    if (refreshUsage.disabled) return;
    refreshUsage.disabled = true;
    usageStatus.textContent = 'Checking storage usage…';
    try {
        const endpoint = usagePanel.dataset.endpoint + (force ? (usagePanel.dataset.endpoint.includes('?') ? '&' : '?') + 'force=1' : '');
        const response = await fetch(endpoint, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const report = await response.json();
        if (!response.ok || !report.success) throw new Error(report.message);
        const usage = report.data;
        const libCount = Number(usage.library_count || 0);
        const libBytes = Number(usage.library_bytes || 0);
        let storage = `Live Library: ${formatStorage(libBytes)} (${libCount} image${libCount === 1 ? '' : 's'}) · Cloudinary Account Snapshot: ${formatStorage(usage.storage_bytes)} used`;
        usageProgress.hidden = usage.storage_limit_bytes === null;
        if (!usageProgress.hidden) {
            const percent = usage.storage_bytes / usage.storage_limit_bytes * 100;
            usageProgress.value = Math.min(100, percent);
            storage += ' of ' + formatStorage(usage.storage_limit_bytes) + ' (' + formatUsage.format(percent) + '%)';
        }
        usagePanel.querySelector('[data-usage-storage]').textContent = storage;
        usagePanel.querySelector('[data-usage-credits]').textContent = usage.credits_used === null ? ''
            : 'Cloudinary credits used: ' + formatUsage.format(usage.credits_used)
                + (usage.credits_limit === null ? '' : ' of ' + formatUsage.format(usage.credits_limit));
        const dailyNote = usage.last_updated
            ? `Cloudinary daily report as of ${usage.last_updated} (deletes take up to 24h to reflect in Cloudinary's snapshot)`
            : 'Product environment total';
        usagePanel.querySelector('[data-usage-checked]').textContent =
            `${dailyNote} · Checked ${new Date(usage.checked_at).toLocaleString()}`;
        usageValues.hidden = false;
        usageStatus.textContent = '';
    } catch (error) {
        usageStatus.textContent = error instanceof SyntaxError ? 'Cloudinary usage is temporarily unavailable.' : error.message;
    } finally {
        refreshUsage.disabled = false;
    }
}
refreshUsage.addEventListener('click', () => loadCloudinaryUsage(true));
loadCloudinaryUsage(false);
setInterval(() => {
    if (!document.hidden) loadCloudinaryUsage();
}, 120000);

document.querySelectorAll('.js-copy-media').forEach(button => {
    button.addEventListener('click', async () => {
        const link = new URL(button.dataset.url, location.href).href;
        try {
            await navigator.clipboard.writeText(link);
            button.querySelector('span').textContent = 'Copied';
        } catch {
            window.prompt('Copy image link', link);
        }
    });
});
</script>
<?php if ($canDelete && !empty($images)): ?>
<script>
(function () {
    const selectAll = document.getElementById('mediaSelectAll');
    const bulkBtn = document.getElementById('btnMediaDeleteSelected');
    const countEl = document.getElementById('mediaSelectedCount');
    const chks = () => Array.from(document.querySelectorAll('.media-select-chk'));

    function syncBulkUi() {
        const checked = chks().filter(c => c.checked);
        if (countEl) countEl.textContent = checked.length;
        if (bulkBtn) bulkBtn.classList.toggle('d-none', checked.length === 0);
        if (selectAll) {
            const all = chks();
            selectAll.checked = all.length > 0 && checked.length === all.length;
        }
    }

    selectAll?.addEventListener('change', () => {
        chks().forEach(c => { c.checked = selectAll.checked; });
        syncBulkUi();
    });

    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('media-select-chk')) syncBulkUi();
    });

    bulkBtn?.addEventListener('click', async () => {
        const checked = chks().filter(c => c.checked);
        if (!checked.length) return;
        if (!confirm(`Permanently delete ${checked.length} selected image(s) from the library and Cloudinary? This cannot be undone.`)) return;

        bulkBtn.disabled = true;
        let done = 0;
        const total = checked.length;
        bulkBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Deleting 0/${total}...`;
        const csrfInput = document.querySelector('form[action*="/delete"] input[type="hidden"], #media-library-sync input[type="hidden"], form input[type="hidden"]');
        const csrfName = csrfInput ? csrfInput.name : 'csrf_token';
        const csrfVal = csrfInput ? csrfInput.value : '';
        const baseDeleteUrl = <?= json_encode(url('admin/media/')) ?>;

        await Promise.all(checked.map(chk => {
            const fd = new FormData();
            if (csrfVal) fd.append(csrfName, csrfVal);
            return fetch(`${baseDeleteUrl}${encodeURIComponent(chk.value)}/delete`, { method: 'POST', body: fd })
                .catch(() => {})
                .finally(() => {
                    done++;
                    bulkBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Deleting ${done}/${total}...`;
                });
        }));
        window.location.reload();
    });
})();
</script>
<?php endif; ?>
<script>
document.getElementById('btnExportCloudinaryAll')?.addEventListener('click', async function () {
    const btn = this;
    const links = Array.from(document.querySelectorAll('.js-copy-media')).map(b => ({
        url: new URL(b.dataset.url, location.href).href,
        name: b.closest('.card-body')?.querySelector('.fw-semibold')?.textContent?.trim() || 'image'
    }));
    if (!links.length) {
        alert('No images available to export.');
        return;
    }
    btn.disabled = true;
    const origHtml = btn.innerHTML;
    let done = 0;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Exporting 0/${links.length}...`;
    for (const item of links) {
        try {
            const resp = await fetch(item.url);
            const blob = await resp.blob();
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = item.name;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
        } catch (e) {}
        done++;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Exporting ${done}/${links.length}...`;
    }
    btn.disabled = false;
    btn.innerHTML = origHtml;
});
</script>
