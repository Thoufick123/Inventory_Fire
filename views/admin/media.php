<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h3 class="mb-0"><i class="bi bi-images me-2 text-primary"></i>Media Manager</h3>
    <?php if ($canUpload): ?>
        <form class="d-flex flex-wrap gap-2" method="post" action="<?= url('admin/media/upload') ?>" enctype="multipart/form-data">
            <?= CSRF::field() ?>
            <?php include BASE_PATH . '/views/partials/admin_concern_select.php'; ?>
            <input class="form-control form-control-sm w-auto" type="file" name="image" aria-label="Image to upload"
                   accept="image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp" required>
            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-upload me-1"></i>Upload image</button>
        </form>
    <?php endif; ?>
</div>

<section class="card border-0 shadow-sm mb-4" id="cloudinary-usage" data-endpoint="<?= e(url('admin/media/usage')) ?>" aria-labelledby="cloudinary-usage-title">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
            <h4 class="h6 mb-0" id="cloudinary-usage-title"><i class="bi bi-cloud me-2 text-primary"></i>Cloudinary storage</h4>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-usage-refresh>Refresh</button>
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
    <div class="btn-group btn-group-sm" aria-label="Library view">
        <a class="btn <?= !$archived ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= url('admin/media') ?>">Library</a>
        <a class="btn <?= $archived ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= url('admin/media?archived=1') ?>">Archived</a>
    </div>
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
            <article class="card h-100 border-0 shadow-sm overflow-hidden">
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
    <a class="btn btn-outline-primary btn-sm mt-3" href="<?= e(url('admin/media?' . http_build_query(['q' => $query, 'archived' => (int)$archived, 'before' => $next]))) ?>">Next page</a>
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

async function loadCloudinaryUsage() {
    if (refreshUsage.disabled) return;
    refreshUsage.disabled = true;
    usageStatus.textContent = 'Checking storage usage…';
    try {
        const response = await fetch(usagePanel.dataset.endpoint, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const report = await response.json();
        if (!response.ok || !report.success) throw new Error(report.message);
        const usage = report.data;
        let storage = formatStorage(usage.storage_bytes) + ' used';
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
        usagePanel.querySelector('[data-usage-checked]').textContent =
            'Product environment total · Checked ' + new Date(usage.checked_at).toLocaleString();
        usageValues.hidden = false;
        usageStatus.textContent = '';
    } catch (error) {
        usageStatus.textContent = error instanceof SyntaxError ? 'Cloudinary usage is temporarily unavailable.' : error.message;
    } finally {
        refreshUsage.disabled = false;
    }
}
refreshUsage.addEventListener('click', loadCloudinaryUsage);
loadCloudinaryUsage();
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
