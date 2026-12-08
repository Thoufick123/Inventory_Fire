<!-- ========================================================================= -->
<!-- GLOBAL MODERN CONFIRMATION MODAL                                          -->
<!-- Replaces default browser confirm() dialog with an elegant, modern UI      -->
<!-- ========================================================================= -->
<div class="modal fade" id="globalModernConfirmModal" tabindex="-1" aria-labelledby="globalModernConfirmModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-body p-4 text-center">
                <!-- Glowing Icon Indicator -->
                <div class="confirm-icon-pulse mb-3 mx-auto d-flex align-items-center justify-content-center rounded-circle" id="modernConfirmIconWrapper" style="width: 74px; height: 74px; background: #fee2e2; color: #dc2626; border: 4px solid #fecaca; transition: all 0.3s ease;">
                    <i class="bi bi-trash3-fill" id="modernConfirmIcon" style="font-size: 2rem;"></i>
                </div>
                
                <h4 class="fw-bold text-dark mb-2" id="modernConfirmTitle">Confirm Action</h4>
                <p class="text-secondary small mb-0 px-2" id="modernConfirmMessage" style="font-size: 0.925rem; line-height: 1.55;">
                    Are you sure you want to proceed? This action cannot be undone.
                </p>
            </div>
            <div class="modal-footer border-0 bg-light px-4 py-3 d-flex justify-content-center gap-2">
                <button type="button" class="btn btn-outline-secondary px-4 py-2 rounded-pill fw-semibold" data-bs-dismiss="modal" id="modernConfirmCancelBtn">
                    Cancel
                </button>
                <button type="button" class="btn btn-danger px-4 py-2 rounded-pill fw-semibold shadow-sm" id="modernConfirmOkBtn">
                    <i class="bi bi-trash3 me-1.5" id="modernConfirmBtnIcon"></i>
                    <span id="modernConfirmBtnText">Yes, Delete</span>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
#globalModernConfirmModal .modal-content {
    animation: modernModalZoom 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes modernModalZoom {
    0% { transform: scale(0.92); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}
.confirm-icon-pulse {
    box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4);
    animation: confirmPulse 2s infinite;
}
@keyframes confirmPulse {
    0% { transform: scale(0.98); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.35); }
    70% { transform: scale(1); box-shadow: 0 0 0 14px rgba(220, 38, 38, 0); }
    100% { transform: scale(0.98); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
}
.confirm-icon-warning {
    box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.4) !important;
    animation: confirmPulseWarn 2s infinite !important;
}
@keyframes confirmPulseWarn {
    0% { transform: scale(0.98); box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.35); }
    70% { transform: scale(1); box-shadow: 0 0 0 14px rgba(217, 119, 6, 0); }
    100% { transform: scale(0.98); box-shadow: 0 0 0 0 rgba(217, 119, 6, 0); }
}
.confirm-icon-success {
    box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.4) !important;
    animation: confirmPulseSuccess 2s infinite !important;
}
@keyframes confirmPulseSuccess {
    0% { transform: scale(0.98); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.35); }
    70% { transform: scale(1); box-shadow: 0 0 0 14px rgba(22, 163, 74, 0); }
    100% { transform: scale(0.98); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
}
</style>

<script>
(function() {
    let pendingConfirmCallback = null;

    window.showModernConfirm = function(options) {
        options = options || {};
        const title = options.title || (options.isDelete ? 'Confirm Deletion' : 'Are you sure?');
        const message = options.message || 'Are you sure you want to proceed? This action cannot be undone.';
        const btnText = options.btnText || options.confirmText || (options.isDelete ? 'Yes, Delete' : 'Confirm');
        const btnClass = options.btnClass || '';
        const isDelete = options.isDelete !== false && btnClass !== 'btn-success' && btnClass !== 'btn-primary';
        const isSuccess = btnClass === 'btn-success' || options.isSuccess === true;

        const modalEl = document.getElementById('globalModernConfirmModal');
        if (!modalEl) {
            if (options.onConfirm) options.onConfirm();
            return;
        }

        const titleEl = document.getElementById('modernConfirmTitle');
        const msgEl = document.getElementById('modernConfirmMessage');
        const okBtn = document.getElementById('modernConfirmOkBtn');
        const cancelBtn = document.getElementById('modernConfirmCancelBtn');
        const btnTextEl = document.getElementById('modernConfirmBtnText');
        const btnIconEl = document.getElementById('modernConfirmBtnIcon');
        const iconWrapper = document.getElementById('modernConfirmIconWrapper');
        const iconEl = document.getElementById('modernConfirmIcon');

        if (titleEl) titleEl.textContent = title;
        if (msgEl) msgEl.textContent = message;
        if (btnTextEl) btnTextEl.textContent = btnText;
        if (cancelBtn) cancelBtn.classList.remove('d-none');

        if (isDelete) {
            iconWrapper.className = 'confirm-icon-pulse mb-3 mx-auto d-flex align-items-center justify-content-center rounded-circle';
            iconWrapper.style.background = '#fee2e2';
            iconWrapper.style.color = '#dc2626';
            iconWrapper.style.border = '4px solid #fecaca';
            iconEl.className = 'bi bi-trash3-fill';
            okBtn.className = 'btn btn-danger px-4 py-2 rounded-pill fw-semibold shadow-sm';
            btnIconEl.className = 'bi bi-trash3 me-1.5';
        } else if (isSuccess) {
            iconWrapper.className = 'confirm-icon-pulse confirm-icon-success mb-3 mx-auto d-flex align-items-center justify-content-center rounded-circle';
            iconWrapper.style.background = '#dcfce7';
            iconWrapper.style.color = '#16a34a';
            iconWrapper.style.border = '4px solid #bbf7d0';
            iconEl.className = options.iconClass || 'bi bi-box-arrow-in-right';
            okBtn.className = 'btn btn-success px-4 py-2 rounded-pill fw-semibold shadow-sm';
            btnIconEl.className = (options.btnIconClass || 'bi bi-box-arrow-in-right') + ' me-1.5';
        } else {
            iconWrapper.className = 'mb-3 mx-auto d-flex align-items-center justify-content-center rounded-circle';
            iconWrapper.style.background = '#fef3c7';
            iconWrapper.style.color = '#d97706';
            iconWrapper.style.border = '4px solid #fde68a';
            iconEl.className = options.iconClass || 'bi bi-exclamation-triangle-fill';
            okBtn.className = 'btn btn-primary px-4 py-2 rounded-pill fw-semibold shadow-sm';
            btnIconEl.className = 'bi bi-check2-circle me-1.5';
        }

        pendingConfirmCallback = options.onConfirm || null;
        const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        bsModal.show();
    };

    window.showCatalogModernAlert = function(options) {
        options = options || {};
        const modalEl = document.getElementById('globalModernConfirmModal');
        if (!modalEl) {
            console.error('Modern alert modal is unavailable.');
            return;
        }

        const titleEl = document.getElementById('modernConfirmTitle');
        const msgEl = document.getElementById('modernConfirmMessage');
        const cancelBtn = document.getElementById('modernConfirmCancelBtn');
        const okBtn = document.getElementById('modernConfirmOkBtn');
        const btnTextEl = document.getElementById('modernConfirmBtnText');
        const btnIconEl = document.getElementById('modernConfirmBtnIcon');
        const iconWrapper = document.getElementById('modernConfirmIconWrapper');
        const iconEl = document.getElementById('modernConfirmIcon');

        if (titleEl) titleEl.textContent = options.title || 'Notice';
        if (msgEl) msgEl.textContent = options.message || '';
        if (cancelBtn) cancelBtn.classList.add('d-none');
        if (btnTextEl) btnTextEl.textContent = options.btnText || 'Got it';
        if (iconWrapper) {
            iconWrapper.className = 'confirm-icon-pulse confirm-icon-warning mb-3 mx-auto d-flex align-items-center justify-content-center rounded-circle';
            iconWrapper.style.background = '#dbeafe';
            iconWrapper.style.color = '#2563eb';
            iconWrapper.style.border = '4px solid #bfdbfe';
        }
        if (iconEl) iconEl.className = options.iconClass || 'bi bi-info-circle-fill';
        if (okBtn) okBtn.className = 'btn btn-primary px-4 py-2 rounded-pill fw-semibold shadow-sm';
        if (btnIconEl) btnIconEl.className = 'bi bi-check2-circle me-1.5';

        pendingConfirmCallback = null;
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    };

    document.addEventListener('DOMContentLoaded', function() {
        const okBtn = document.getElementById('modernConfirmOkBtn');
        const modalEl = document.getElementById('globalModernConfirmModal');

        function extractConfirmMsg(attrStr) {
            if (!attrStr || !attrStr.includes('confirm(')) return '';
            const match = attrStr.match(/confirm\(\s*(['"`])([\s\S]*?)\1\s*\)/);
            if (match && match[2]) {
                return match[2].replace(/\\'/g, "'").replace(/\\"/g, '"');
            }
            return '';
        }

        function stripInlineConfirm(el, attrName) {
            if (!el) return;
            const raw = el.getAttribute(attrName) || '';
            if (!raw || !raw.includes('confirm(')) return;
            const msg = extractConfirmMsg(raw);
            if (msg && !el.getAttribute('data-confirm')) {
                el.setAttribute('data-confirm', msg);
            }
            // Replace confirm(...) calls inside inline JS with true, or remove attribute completely if pure confirm
            const cleaned = raw
                .replace(/return\s+confirm\(\s*(['"`])[\s\S]*?\1\s*\)\s*;?/g, '')
                .replace(/confirm\(\s*(['"`])[\s\S]*?\1\s*\)/g, 'true')
                .trim();
            if (cleaned === '') {
                el.removeAttribute(attrName);
                if (attrName === 'onsubmit') el.onsubmit = null;
                if (attrName === 'onclick') el.onclick = null;
            } else {
                el.setAttribute(attrName, cleaned);
            }
        }

        // Convert inline onsubmit/onclick confirm(...) attributes into data-confirm so native browser confirm() never fires twice
        function upgradeInlineConfirms(root) {
            const scope = root && root.querySelectorAll ? root : document;
            scope.querySelectorAll('form[onsubmit*="confirm("]').forEach(f => stripInlineConfirm(f, 'onsubmit'));
            scope.querySelectorAll('a[onclick*="confirm("], button[onclick*="confirm("]').forEach(el => stripInlineConfirm(el, 'onclick'));
        }
        upgradeInlineConfirms(document);

        if (typeof MutationObserver !== 'undefined' && document.body) {
            const observer = new MutationObserver(mutations => {
                mutations.forEach(m => {
                    m.addedNodes.forEach(node => {
                        if (node.nodeType !== 1) return;
                        if (node.matches && node.matches('form[onsubmit*="confirm("]')) stripInlineConfirm(node, 'onsubmit');
                        if (node.matches && node.matches('a[onclick*="confirm("], button[onclick*="confirm("]')) stripInlineConfirm(node, 'onclick');
                        if (node.querySelectorAll) upgradeInlineConfirms(node);
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function() {
                pendingConfirmCallback = null;
            });
        }

        if (okBtn) {
            okBtn.addEventListener('click', function() {
                const cb = pendingConfirmCallback;
                pendingConfirmCallback = null;
                const bsModal = bootstrap.Modal.getInstance(modalEl);
                if (bsModal) bsModal.hide();
                if (typeof cb === 'function') {
                    cb();
                }
            });
        }

        // Global Event Interceptor (Capture Phase) for forms with data-confirm="..." or onsubmit="return confirm(...)"
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (!form || form._modernConfirmed) return;

            const onsubmitAttr = form.getAttribute('onsubmit') || '';
            let message = form.getAttribute('data-confirm') || extractConfirmMsg(onsubmitAttr);

            if (message) {
                e.preventDefault();
                e.stopImmediatePropagation();

                const submitter = e.submitter || null;
                stripInlineConfirm(form, 'onsubmit');
                if (submitter) stripInlineConfirm(submitter, 'onclick');

                const actionUrl = (form.getAttribute('action') || form.action || '').toLowerCase();
                const isDelete = actionUrl.includes('delete') ||
                                 onsubmitAttr.toLowerCase().includes('delete') ||
                                 message.toLowerCase().includes('delete');
                const isReceive = actionUrl.includes('receive') || actionUrl.includes('approve') || actionUrl.includes('verify');

                window.showModernConfirm({
                    title: isDelete ? 'Confirm Deletion' : 'Please Confirm',
                    message: message,
                    isDelete: isDelete,
                    isSuccess: !isDelete && isReceive,
                    btnClass: (!isDelete && isReceive) ? 'btn-success' : '',
                    iconClass: (!isDelete && isReceive) ? 'bi bi-check2-circle' : '',
                    btnIconClass: (!isDelete && isReceive) ? 'bi bi-check2-circle' : '',
                    btnText: isDelete ? 'Yes, Delete' : (isReceive ? 'Confirm Receive' : 'Confirm'),
                    onConfirm: function() {
                        form._modernConfirmed = true;
                        if (typeof form.requestSubmit === 'function') {
                            form.requestSubmit(submitter || undefined);
                        } else {
                            form.submit();
                        }
                    }
                });
            }
        }, true);

        // Global Event Interceptor for links & buttons with data-confirm="..." or onclick="return confirm(...)"
        document.addEventListener('click', function(e) {
            const clickable = e.target.closest('a, button');
            if (!clickable || clickable._modernConfirmed) return;

            const onclickAttr = clickable.getAttribute('onclick') || '';
            let message = clickable.getAttribute('data-confirm') || extractConfirmMsg(onclickAttr);

            if (message) {
                e.preventDefault();
                e.stopImmediatePropagation();

                stripInlineConfirm(clickable, 'onclick');

                const isLink = clickable.tagName.toLowerCase() === 'a';
                const form = clickable.form || clickable.closest('form');
                if (form) stripInlineConfirm(form, 'onsubmit');
                const actionUrl = (isLink ? (clickable.href || '') : (form ? (form.getAttribute('action') || form.action || '') : '')).toLowerCase();
                const isDelete = actionUrl.includes('delete') ||
                                 onclickAttr.toLowerCase().includes('delete') ||
                                 message.toLowerCase().includes('delete');

                window.showModernConfirm({
                    title: isDelete ? 'Confirm Deletion' : 'Please Confirm',
                    message: message,
                    isDelete: isDelete,
                    btnText: isDelete ? 'Yes, Delete' : 'Confirm',
                    onConfirm: function() {
                        clickable._modernConfirmed = true;
                        if (isLink) {
                            window.location.href = clickable.href;
                        } else if (onclickAttr.includes('.submit()')) {
                            // Target specific form submit calls like document.getElementById('deleteSupplierForm').submit();
                            const submitMatch = onclickAttr.match(/document\.getElementById\(['"]([^'"]+)['"]\)\.submit\(\)/);
                            if (submitMatch && submitMatch[1]) {
                                const targetForm = document.getElementById(submitMatch[1]);
                                if (targetForm) {
                                    targetForm._modernConfirmed = true;
                                    targetForm.submit();
                                    return;
                                }
                            }
                            if (form) {
                                form._modernConfirmed = true;
                                form.submit();
                            }
                        } else if (form) {
                            form._modernConfirmed = true;
                            if (typeof form.requestSubmit === 'function') {
                                form.requestSubmit(clickable);
                            } else {
                                form.submit();
                            }
                        } else {
                            clickable.click();
                        }
                    }
                });
            }
        }, true);
    });
})();
</script>
