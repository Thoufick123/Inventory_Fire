<!-- Shared Inward/Outward Image Uploader & Audit Modal -->
<div class="modal fade" id="ioImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-images me-2 text-primary"></i>Images &amp; Audit — <span id="ioImgRecordLabel" class="text-primary"></span></h5>
                    <small class="text-muted" id="ioImgSubLabel"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="ioImgUploadForm" class="border rounded p-3 bg-light mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Upload Image(s)</label>
                            <input type="file" id="ioImgFiles" name="images[]" class="form-control form-control-sm" accept="image/*" multiple required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Audit Note (Optional)</label>
                            <input type="text" id="ioImgNote" class="form-control form-control-sm" placeholder="e.g. Dispatch proof / damage photo">
                        </div>
                        <div class="col-12 col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold" style="height: 36px;"><i class="bi bi-upload me-1"></i>Upload</button>
                        </div>
                    </div>
                </form>

                <ul class="nav nav-tabs nav-tabs-sm mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#ioImgTabGallery" type="button" role="tab">
                            <i class="bi bi-grid me-1"></i>Images (<span id="ioImgCount">0</span>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#ioImgTabAudit" type="button" role="tab">
                            <i class="bi bi-clock-history me-1"></i>Record Audit (<span id="ioImgAuditCount">0</span>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="ioImgTabGallery" role="tabpanel">
                        <div id="ioImgGalleryBody" class="row g-3"></div>
                    </div>
                    <div class="tab-pane fade" id="ioImgTabAudit" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Action</th>
                                        <th>User</th>
                                        <th>Old Image</th>
                                        <th>New Image</th>
                                        <th>Note</th>
                                        <th>When</th>
                                    </tr>
                                </thead>
                                <tbody id="ioImgRecordAuditBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Global Image Audit & Analysis Modal -->
<div class="modal fade" id="ioImageAuditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-shield-check me-2 text-primary"></i>Image Audit Log &amp; Analysis</h5>
                    <small class="text-muted">Tracks every upload, replacement, and deletion across records</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-light">
                            <div class="text-muted small">Total Events</div>
                            <div class="fs-5 fw-bold" id="ioAuditTotal">0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-success-subtle">
                            <div class="text-success small fw-semibold">Uploads</div>
                            <div class="fs-5 fw-bold text-success" id="ioAuditUploads">0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-warning-subtle">
                            <div class="text-warning-emphasis small fw-semibold">Replacements</div>
                            <div class="fs-5 fw-bold text-warning-emphasis" id="ioAuditReplaces">0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-danger-subtle">
                            <div class="text-danger small fw-semibold">Deletions</div>
                            <div class="fs-5 fw-bold text-danger" id="ioAuditDeletes">0</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex flex-wrap gap-2">
                        <select id="ioAuditFilterAction" class="form-select form-select-sm" style="width: 140px;" onchange="loadIoGlobalAudit()">
                            <option value="">All Actions</option>
                            <option value="UPLOAD">UPLOAD</option>
                            <option value="REPLACE">REPLACE</option>
                            <option value="DELETE">DELETE</option>
                        </select>
                        <input type="text" id="ioAuditFilterSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Search record, user, file..." oninput="loadIoGlobalAudit()">
                    </div>
                    <div id="ioAuditTopActors" class="small text-muted"></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                        <thead class="table-light">
                            <tr>
                                <th>When</th>
                                <th>Module / Tab</th>
                                <th>Record</th>
                                <th>Action</th>
                                <th>User</th>
                                <th>Old Image</th>
                                <th>New Image</th>
                                <th>Note</th>
                            </tr>
                        </thead>
                        <tbody id="ioAuditGlobalBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const state = { moduleType: '', tabType: '', recordId: 0, recordLabel: '', auditModule: '' };
    const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const getCsrf = () => document.querySelector('input[name="csrf_token"], meta[name="csrf-token"]')?.value || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function actionBadge(act) {
        if (act === 'UPLOAD') return '<span class="badge bg-success">UPLOAD</span>';
        if (act === 'REPLACE') return '<span class="badge bg-warning text-dark">REPLACE</span>';
        if (act === 'DELETE') return '<span class="badge bg-danger">DELETE</span>';
        return `<span class="badge bg-secondary">${esc(act)}</span>`;
    }

    async function refreshRecordModal() {
        const q = new URLSearchParams({
            module_type: state.moduleType,
            tab_type: state.tabType,
            record_id: state.recordId
        });
        const res = await fetch('<?= url("api/allmodules/io-images/list") ?>?' + q.toString());
        const data = await res.json();
        const imgs = data.images || [];
        const audit = data.audit || [];

        document.getElementById('ioImgCount').textContent = imgs.length;
        document.getElementById('ioImgAuditCount').textContent = audit.length;

        const gal = document.getElementById('ioImgGalleryBody');
        if (!imgs.length) {
            gal.innerHTML = '<div class="col-12 text-center text-muted py-4">No images uploaded yet.</div>';
        } else {
            gal.innerHTML = imgs.map(img => `
                <div class="col-6 col-md-4">
                    <div class="card h-100 border shadow-xs">
                        <a href="${esc(img.url)}" target="_blank" rel="noopener">
                            <img src="${esc(img.url)}" class="card-img-top" style="height: 130px; object-fit: cover;" alt="${esc(img.original_name)}">
                        </a>
                        <div class="card-body p-2">
                            <div class="small fw-semibold text-truncate" title="${esc(img.original_name)}">${esc(img.original_name)}</div>
                            <div class="text-muted" style="font-size: 11px;">By ${esc(img.uploaded_by_name)}</div>
                            <div class="d-flex gap-1 mt-2">
                                <label class="btn btn-primary btn-sm fw-semibold py-1 px-2 mb-0 flex-fill text-center" style="font-size: 11px; cursor: pointer;">
                                    <i class="bi bi-arrow-repeat me-1"></i>Replace
                                    <input type="file" accept="image/*" class="d-none" onchange="replaceIoImage(${Number(img.id)}, this)">
                                </label>
                                <button type="button" class="btn btn-outline-danger btn-xs py-0 px-2" style="font-size: 11px;" onclick="deleteIoImage(${Number(img.id)})">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        const audBody = document.getElementById('ioImgRecordAuditBody');
        audBody.innerHTML = !audit.length
            ? '<tr><td colspan="6" class="text-center text-muted py-3">No audit history yet.</td></tr>'
            : audit.map(a => `
                <tr>
                    <td>${actionBadge(a.action)}</td>
                    <td>${esc(a.acted_by_name)}</td>
                    <td>${a.old_url ? `<a href="${esc(a.old_url)}" target="_blank">${esc(a.old_name || 'View')}</a>` : '—'}</td>
                    <td>${a.new_url ? `<a href="${esc(a.new_url)}" target="_blank">${esc(a.new_name || 'View')}</a>` : '—'}</td>
                    <td>${esc(a.notes || '—')}</td>
                    <td class="text-nowrap">${esc(a.created_at)}</td>
                </tr>
            `).join('');
    }

    window.openIoImageModal = function (moduleType, tabType, recordId, recordLabel) {
        state.moduleType = moduleType;
        state.tabType = tabType;
        state.recordId = recordId;
        state.recordLabel = recordLabel || ('#' + recordId);
        document.getElementById('ioImgRecordLabel').textContent = state.recordLabel;
        document.getElementById('ioImgSubLabel').textContent = `${moduleType.toUpperCase()} · ${tabType.replace('_', ' ').toUpperCase()}`;
        document.getElementById('ioImgUploadForm').reset();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ioImageModal')).show();
        refreshRecordModal();
    };

    document.getElementById('ioImgUploadForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const files = document.getElementById('ioImgFiles')?.files;
        if (!files || !files.length) return;
        const fd = new FormData();
        fd.append('csrf_token', getCsrf());
        fd.append('module_type', state.moduleType);
        fd.append('tab_type', state.tabType);
        fd.append('record_id', state.recordId);
        fd.append('record_label', state.recordLabel);
        fd.append('notes', document.getElementById('ioImgNote')?.value || '');
        Array.from(files).forEach(f => fd.append('images[]', f));
        const res = await fetch('<?= url("api/allmodules/io-images/upload") ?>', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) {
            alert(data.message || 'Upload failed.');
            return;
        }
        document.getElementById('ioImgUploadForm').reset();
        refreshRecordModal();
    });

    window.replaceIoImage = async function (imageId, input) {
        const file = input?.files?.[0];
        if (!file) return;
        const note = prompt('Optional reason for replacing this image:', 'Updated image') ?? '';
        const fd = new FormData();
        fd.append('csrf_token', getCsrf());
        fd.append('image_id', imageId);
        fd.append('notes', note);
        fd.append('image', file);
        const res = await fetch('<?= url("api/allmodules/io-images/replace") ?>', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) alert(data.message || 'Replace failed.');
        refreshRecordModal();
    };

    window.deleteIoImage = async function (imageId) {
        const note = prompt('Optional reason for deleting this image:', 'Removed image');
        if (note === null) return;
        const fd = new FormData();
        fd.append('csrf_token', getCsrf());
        fd.append('image_id', imageId);
        fd.append('notes', note);
        const res = await fetch('<?= url("api/allmodules/io-images/delete") ?>', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) alert(data.message || 'Delete failed.');
        refreshRecordModal();
    };

    window.loadIoGlobalAudit = async function () {
        const q = new URLSearchParams({
            module_type: state.auditModule,
            action: document.getElementById('ioAuditFilterAction')?.value || '',
            search: document.getElementById('ioAuditFilterSearch')?.value || ''
        });
        const res = await fetch('<?= url("api/allmodules/io-images/audit") ?>?' + q.toString());
        const data = await res.json();
        const s = data.summary || {};
        document.getElementById('ioAuditTotal').textContent = s.total_events || 0;
        document.getElementById('ioAuditUploads').textContent = s.total_uploads || 0;
        document.getElementById('ioAuditReplaces').textContent = s.total_replaces || 0;
        document.getElementById('ioAuditDeletes').textContent = s.total_deletes || 0;

        const actors = (data.top_actors || []).map(a => `${esc(a.acted_by_name)} (${a.cnt})`).join(' · ');
        document.getElementById('ioAuditTopActors').innerHTML = actors ? `<strong>Top Users:</strong> ${actors}` : '';

        const tbody = document.getElementById('ioAuditGlobalBody');
        const logs = data.logs || [];
        tbody.innerHTML = !logs.length
            ? '<tr><td colspan="8" class="text-center text-muted py-4">No image audit logs found.</td></tr>'
            : logs.map(l => `
                <tr>
                    <td class="text-nowrap">${esc(l.created_at)}</td>
                    <td><span class="badge bg-light text-dark border">${esc(l.module_type)} / ${esc(l.tab_type)}</span></td>
                    <td class="fw-semibold">${esc(l.record_label || ('#' + l.record_id))}</td>
                    <td>${actionBadge(l.action)}</td>
                    <td>${esc(l.acted_by_name)}</td>
                    <td>${l.old_url ? `<a href="${esc(l.old_url)}" target="_blank">${esc(l.old_name || 'View')}</a>` : '—'}</td>
                    <td>${l.new_url ? `<a href="${esc(l.new_url)}" target="_blank">${esc(l.new_name || 'View')}</a>` : '—'}</td>
                    <td>${esc(l.notes || '—')}</td>
                </tr>
            `).join('');
    };

    window.openIoImageAuditModal = function (moduleType) {
        state.auditModule = moduleType || '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ioImageAuditModal')).show();
        loadIoGlobalAudit();
    };
})();
</script>
