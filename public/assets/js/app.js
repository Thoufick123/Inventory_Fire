/**
 * GRM Inventory — Core JavaScript
 * Sidebar toggle, AJAX helpers, flash messages, and utilities.
 */

document.addEventListener('DOMContentLoaded', function() {
    // ============================================
    // SIDEBAR TOGGLE
    // ============================================
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarEdgeToggle = document.getElementById('sidebarEdgeToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    // Add tooltips on nav links so collapsed icon-rail remains clear on hover
    if (sidebar) {
        sidebar.querySelectorAll('.nav-link').forEach(link => {
            if (!link.getAttribute('title')) {
                const labelEl = link.querySelector('span');
                const txt = labelEl ? labelEl.textContent.trim() : link.textContent.trim();
                if (txt) link.setAttribute('title', txt);
            }
        });
    }

    function toggleDesktopOrMobileSidebar() {
        if (window.innerWidth >= 992) {
            const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('grm_sidebar_collapsed', isCollapsed ? '1' : '0');
            } catch (e) {}
        } else if (sidebar) {
            sidebar.classList.toggle('active');
            if (sidebarOverlay) sidebarOverlay.classList.toggle('active');
        }
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleDesktopOrMobileSidebar);
    }

    if (sidebarEdgeToggle) {
        sidebarEdgeToggle.addEventListener('click', toggleDesktopOrMobileSidebar);
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', () => {
            sidebar.classList.remove('active');
            if (sidebarOverlay) sidebarOverlay.classList.remove('active');
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });
    }

    // ============================================
    // SUBMENU TOGGLE
    // ============================================
    document.querySelectorAll('.has-submenu > .nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            if (window.innerWidth >= 992 && document.body.classList.contains('sidebar-collapsed')) {
                document.body.classList.remove('sidebar-collapsed');
                try { localStorage.setItem('grm_sidebar_collapsed', '0'); } catch (err) {}
            }
            const submenu = this.nextElementSibling;
            const parentItem = this.parentElement;
            if (submenu) {
                const isExpanded = submenu.classList.toggle('show');
                this.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
            }
            document.querySelectorAll('.has-submenu > .nav-link').forEach(otherLink => {
                const otherItem = otherLink.parentElement;
                if (otherLink !== this && otherItem.parentElement === parentItem.parentElement) {
                    const otherSubmenu = otherLink.nextElementSibling;
                    if (otherSubmenu) {
                        otherSubmenu.classList.remove('show');
                        otherLink.setAttribute('aria-expanded', 'false');
                    }
                }
            });
        });
    });

    // ============================================
    // FLASH MESSAGE AUTO DISMISS
    // ============================================
    document.querySelectorAll('.flash-alert').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 8000);
    });

    // ============================================
    // UNIVERSAL REAL-TIME LIVE SEARCH ON TYPING
    // (Filters table immediately without clicking Filter button)
    // ============================================
    function initGlobalLiveTableSearch() {
        const searchSelectors = [
            'input[name="search"]',
            'input[type="search"]',
            '[id$="SearchInput"]',
            '#supplierSearch',
            '.table-search-input'
        ];

        document.querySelectorAll(searchSelectors.join(', ')).forEach(input => {
            if (input.dataset.liveFilterBound) return;
            input.dataset.liveFilterBound = 'true';

            // Find closest container that has a table
            const container = input.closest('.tab-pane, .card, .container-fluid, .page-content, main') || document;
            const table = container.querySelector('table') || document.querySelector('table');
            if (!table) return;

            const tbody = table.querySelector('tbody');
            if (!tbody) return;

            const executeLiveFilter = function() {
                const query = input.value.toLowerCase().trim();
                const rows = tbody.querySelectorAll('tr:not(.no-filter):not(.live-no-match-row)');
                let visibleCount = 0;
                let dataRowCount = 0;

                rows.forEach(row => {
                    // Skip initial static empty state if present
                    if (row.cells && row.cells.length === 1 && row.cells[0].getAttribute('colspan')) {
                        return;
                    }
                    dataRowCount++;
                    const rowSearchData = row.getAttribute('data-search') || '';
                    const rowText = (rowSearchData + ' ' + (row.textContent || '')).toLowerCase();
                    const match = (!query || rowText.includes(query));

                    row.dataset.liveSearchHidden = match ? '0' : '1';
                    row.style.display = match ? '' : 'none';
                    if (match) visibleCount++;
                });

                let noMatchRow = tbody.querySelector('.live-no-match-row');
                if (dataRowCount > 0 && visibleCount === 0 && query !== '') {
                    if (!noMatchRow) {
                        noMatchRow = document.createElement('tr');
                        noMatchRow.className = 'live-no-match-row';
                        const colCount = table.querySelectorAll('thead th').length || 8;
                        noMatchRow.innerHTML = `<td colspan="${colCount}" class="text-center py-5 text-muted">
                            <i class="bi bi-search fs-2 d-block mb-2 text-secondary opacity-75"></i>
                            <h6 class="fw-bold text-secondary mb-1">No matching records found</h6>
                            <small class="text-muted">No entries match your search query "<strong></strong>". Clear the search or try another keyword.</small>
                        </td>`;
                        tbody.appendChild(noMatchRow);
                    }
                    noMatchRow.style.display = '';
                    const strong = noMatchRow.querySelector('strong');
                    if (strong) strong.textContent = query;
                } else if (noMatchRow) {
                    noMatchRow.style.display = 'none';
                }
            };

            input.addEventListener('input', executeLiveFilter);
            input.addEventListener('search', executeLiveFilter);
        });
    }

    initGlobalLiveTableSearch();

    // ============================================
    // CONFIRM DIALOGS (Fallback only when modern confirm modal is absent)
    // ============================================
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (typeof window.showModernConfirm === 'function') return;
            const message = this.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });

    // ============================================
    // CSRF TOKEN FOR AJAX
    // ============================================
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // ============================================
    // AJAX HELPER
    // ============================================
    window.grm = {
        csrfToken: csrfToken,

        /**
         * Make an AJAX request.
         */
        ajax: async function(url, options = {}) {
            const defaults = {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
            };

            if (options.method === 'POST' && options.body && !(options.body instanceof FormData)) {
                defaults.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(options.body);
            }

            const config = { ...defaults, ...options, headers: { ...defaults.headers, ...options.headers } };

            try {
                const response = await fetch(url, config);
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Request failed');
                }

                return data;
            } catch (error) {
                console.error('AJAX Error:', error);
                throw error;
            }
        },

        /**
         * Show a toast notification.
         */
        toast: function(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `alert alert-${type === 'error' ? 'danger' : type} flash-alert position-fixed`;
            toast.style.cssText = 'top: 1rem; right: 1rem; z-index: 9999; min-width: 300px;';
            toast.innerHTML = `
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(toast);
            setTimeout(() => {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(toast);
                bsAlert.close();
            }, 4000);
        },

        /**
         * Format currency (INR).
         */
        formatCurrency: function(amount) {
            return '₹' + parseFloat(amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        /**
         * Debounce function for search inputs.
         */
        debounce: function(func, wait = 300) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }
    };

    // ============================================
    // BOOTSTRAP FORM VALIDATION
    // ============================================
    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            this.classList.add('was-validated');
        });
    });

    // ============================================
    // NOTIFICATION POLLING (every 60 seconds)
    // ============================================
    function checkNotifications() {
        const badge = document.getElementById('notifBadge');
        if (!badge) return;

        grm.ajax(window.location.origin + '/grm-inventory/api/notifications/unread')
            .then(data => {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline';
                } else {
                    badge.style.display = 'none';
                }
            })
            .catch(() => {}); // Silently fail
    }

    // Check notifications every 60 seconds
    setInterval(checkNotifications, 60000);
    // Initial check after page load
    setTimeout(checkNotifications, 2000);

    // ============================================
    // REAL-TIME SESSION & ACTIVE STATUS HEARTBEAT
    // ============================================
    const authCheckMeta = document.querySelector('meta[name="auth-check-url"]');
    const loginMeta = document.querySelector('meta[name="login-url"]');
    const authCheckUrl = authCheckMeta ? authCheckMeta.getAttribute('content') : null;
    const loginUrl = loginMeta ? loginMeta.getAttribute('content') : '/login';

    if (authCheckUrl) {
        let isCheckingAuth = false;
        async function verifyUserStatus() {
            if (isCheckingAuth) return;
            isCheckingAuth = true;
            try {
                const res = await fetch(authCheckUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.status === 401 || res.status === 403) {
                    window.location.href = loginUrl;
                    return;
                }
                const data = await res.json();
                if (data && data.active === false) {
                    window.location.href = data.redirect || loginUrl;
                }
            } catch (err) {
                // Ignore transient network errors
            } finally {
                isCheckingAuth = false;
            }
        }

        // Real-time heartbeat check every 5 seconds
        setInterval(verifyUserStatus, 5000);
    }
});

// ============================================
// GENERIC CLIENT-SIDE PAGINATION UTILITY
// ============================================
window.initClientPagination = function(options) {
    const config = Object.assign({
        container: null,
        itemSelector: '',
        footer: null,
        infoEl: null,
        paginationList: null,
        pageSizeSelect: null,
        emptyStateEl: null,
        pageSize: 10,
        itemName: 'entries',
        scrollToContainer: false,
        onPageChange: null
    }, options);

    const container = typeof config.container === 'string' ? document.querySelector(config.container) : config.container;
    const footer = typeof config.footer === 'string' ? document.querySelector(config.footer) : config.footer;

    if (!container) {
        return null;
    }

    let allItems = Array.from(container.querySelectorAll(config.itemSelector));
    let matchingItems = [...allItems];
    let currentPage = 1;
    let pageSize = (config.pageSize === 'all') ? 'all' : (parseInt(config.pageSize, 10) || 10);
    let isFiltered = false;

    // Resolve footer sub-elements
    const infoEl = config.infoEl ? (typeof config.infoEl === 'string' ? document.querySelector(config.infoEl) : config.infoEl)
        : (footer ? footer.querySelector('.pagination-info, [id$="PageInfo"], [id$="pageInfo"]') : null);

    const paginationList = config.paginationList ? (typeof config.paginationList === 'string' ? document.querySelector(config.paginationList) : config.paginationList)
        : (footer ? footer.querySelector('.pagination, [id$="PaginationList"], [id$="paginationList"]') : null);

    const pageSizeSelect = config.pageSizeSelect ? (typeof config.pageSizeSelect === 'string' ? document.querySelector(config.pageSizeSelect) : config.pageSizeSelect)
        : (footer ? footer.querySelector('select, [id$="PageSizeSelect"], [id$="pageSizeSelect"]') : null);

    const emptyStateEl = config.emptyStateEl ? (typeof config.emptyStateEl === 'string' ? document.querySelector(config.emptyStateEl) : config.emptyStateEl) : null;

    function render() {
        allItems = Array.from(container.querySelectorAll(config.itemSelector));
        const totalMatching = matchingItems.length;
        const totalAll = allItems.length;

        if (totalAll === 0) {
            if (footer) {
                footer.style.setProperty('display', 'none', 'important');
                footer.classList.add('d-none');
            }
            if (emptyStateEl) emptyStateEl.style.display = '';
            return;
        }

        if (totalMatching === 0) {
            allItems.forEach(el => el.style.display = 'none');
            if (emptyStateEl) emptyStateEl.style.display = '';
            if (footer) {
                footer.style.setProperty('display', 'none', 'important');
                footer.classList.add('d-none');
            }
            return;
        }

        if (emptyStateEl) emptyStateEl.style.display = 'none';
        if (footer) {
            footer.style.removeProperty('display');
            footer.classList.remove('d-none');
        }

        const isAll = (pageSize === 'all');
        const effectiveSize = isAll ? Math.max(1, totalMatching) : pageSize;
        const totalPages = isAll ? 1 : Math.ceil(totalMatching / effectiveSize) || 1;

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = isAll ? 0 : (currentPage - 1) * effectiveSize;
        const endIdx = isAll ? totalMatching : Math.min(startIdx + effectiveSize, totalMatching);

        // Hide all rows, display matching slice and tag filter vs pagination state
        const matchingSet = new Set(matchingItems);
        allItems.forEach(el => {
            el.dataset.tpFilteredOut = matchingSet.has(el) ? '0' : '1';
            el.dataset.tpPageHidden = matchingSet.has(el) ? '1' : '0';
            el.style.display = 'none';
        });
        for (let i = startIdx; i < endIdx; i++) {
            if (matchingItems[i]) {
                matchingItems[i].dataset.tpPageHidden = '0';
                matchingItems[i].style.display = '';
            }
        }

        // Update Info text
        if (infoEl) {
            const startDisplay = startIdx + 1;
            const endDisplay = endIdx;
            if (isFiltered && totalMatching !== totalAll) {
                infoEl.innerHTML = `Showing <strong>${startDisplay}</strong> to <strong>${endDisplay}</strong> of <strong>${totalMatching}</strong> filtered ${config.itemName} <span class="text-muted">(${totalAll} total)</span>`;
            } else {
                infoEl.innerHTML = `Showing <strong>${startDisplay}</strong> to <strong>${endDisplay}</strong> of <strong>${totalAll}</strong> ${config.itemName}`;
            }
        }

        // Render Numbered Pagination Buttons: 1, 2, 3..
        if (paginationList) {
            paginationList.className = 'pagination pagination-modern mb-0';
            let html = '';

            // Prev button
            const prevDisabled = (currentPage <= 1);
            html += `<li class="page-item ${prevDisabled ? 'disabled' : ''}">
                <button type="button" class="page-link" data-page="${currentPage - 1}" ${prevDisabled ? 'disabled tabindex="-1"' : ''} title="Previous Page">
                    <i class="bi bi-chevron-left me-1"></i> Prev
                </button>
            </li>`;

            if (totalPages <= 7) {
                // Show all numbered buttons 1, 2, 3, 4, 5, 6, 7
                for (let p = 1; p <= totalPages; p++) {
                    const isActive = (p === currentPage);
                    html += `<li class="page-item ${isActive ? 'active' : ''}">
                        <button type="button" class="page-link" data-page="${p}" ${isActive ? 'aria-current="page"' : ''}>
                            ${p}
                        </button>
                    </li>`;
                }
            } else {
                // Smart ellipsis algorithm for large number of pages
                let pages = [];
                if (currentPage <= 4) {
                    pages = [1, 2, 3, 4, 5, 'more-next', totalPages];
                } else if (currentPage >= totalPages - 3) {
                    pages = [1, 'more-prev', totalPages - 4, totalPages - 3, totalPages - 2, totalPages - 1, totalPages];
                } else {
                    pages = [1, 'more-prev', currentPage - 1, currentPage, currentPage + 1, 'more-next', totalPages];
                }

                pages.forEach(p => {
                    if (p === 'more-prev') {
                        const jumpPage = Math.max(1, currentPage - 5);
                        html += `<li class="page-item">
                            <button type="button" class="page-link page-more" data-page="${jumpPage}" title="Jump backward 5 pages">
                                …
                            </button>
                        </li>`;
                    } else if (p === 'more-next') {
                        const jumpPage = Math.min(totalPages, currentPage + 5);
                        html += `<li class="page-item">
                            <button type="button" class="page-link page-more" data-page="${jumpPage}" title="Jump forward 5 pages">
                                …
                            </button>
                        </li>`;
                    } else {
                        const isActive = (p === currentPage);
                        html += `<li class="page-item ${isActive ? 'active' : ''}">
                            <button type="button" class="page-link" data-page="${p}" ${isActive ? 'aria-current="page"' : ''}>
                                ${p}
                            </button>
                        </li>`;
                    }
                });
            }

            // Next button
            const nextDisabled = (currentPage >= totalPages);
            html += `<li class="page-item ${nextDisabled ? 'disabled' : ''}">
                <button type="button" class="page-link" data-page="${currentPage + 1}" ${nextDisabled ? 'disabled tabindex="-1"' : ''} title="Next Page">
                    Next <i class="bi bi-chevron-right ms-1"></i>
                </button>
            </li>`;

            paginationList.innerHTML = html;

            // Event listener on button clicks
            paginationList.querySelectorAll('button.page-link[data-page]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (this.disabled) return;
                    const targetPage = parseInt(this.getAttribute('data-page'), 10);
                    if (!isNaN(targetPage) && targetPage >= 1 && targetPage <= totalPages && targetPage !== currentPage) {
                        goToPage(targetPage);
                    }
                });
            });
        }

        if (pageSizeSelect && pageSizeSelect.value !== String(pageSize)) {
            pageSizeSelect.value = String(pageSize);
        }
    }

    function goToPage(p) {
        currentPage = p;
        render();
        if (config.scrollToContainer && container) {
            container.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        if (typeof config.onPageChange === 'function') {
            config.onPageChange(currentPage);
        }
    }

    function changePageSize(newSize) {
        pageSize = (newSize === 'all') ? 'all' : (parseInt(newSize, 10) || 10);
        currentPage = 1;
        render();
    }

    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', function() {
            changePageSize(this.value);
        });
    }

    const controller = {
        getPage: () => currentPage,
        setPage: (p) => goToPage(p),
        getPageSize: () => pageSize,
        setPageSize: (s) => changePageSize(s),
        filter: function(predicate) {
            allItems = Array.from(container.querySelectorAll(config.itemSelector));
            if (typeof predicate === 'function') {
                matchingItems = allItems.filter(predicate);
                isFiltered = true;
            } else {
                matchingItems = [...allItems];
                isFiltered = false;
            }
            currentPage = 1;
            render();
            return matchingItems.length;
        },
        refresh: function() {
            allItems = Array.from(container.querySelectorAll(config.itemSelector));
            matchingItems = [...allItems];
            isFiltered = false;
            render();
        },
        getMatchingItems: () => [...matchingItems],
        getMatchingCount: () => matchingItems.length,
        getTotalCount: () => allItems.length
    };

    // Run initial render
    render();

    return controller;
};

// =========================================================================
// HIGH-SPEED CLIENT-SIDE IMAGE OPTIMIZER
// Automatically downscales large camera photos (>1MB, 4000px+) to ~150KB
// in ~30ms before upload, eliminating server upload wait times.
// =========================================================================
(function() {
    if (typeof window === 'undefined' || !window.FileReader || !window.DataTransfer) return;

    document.addEventListener('change', function(e) {
        const input = e.target;
        if (!input || input.type !== 'file' || !input.files || input.files.length === 0) return;

        // Skip non-image inputs or inputs explicitly opting out
        if (input.dataset.noAutoCompress) return;

        const files = Array.from(input.files);
        let hasLargeImage = false;

        files.forEach(file => {
            if (file && file.type && file.type.startsWith('image/') && file.size > 1048576) { // > 1MB
                hasLargeImage = true;
            }
        });

        if (!hasLargeImage) return;

        const compressPromises = files.map(file => {
            if (!file.type.startsWith('image/') || file.size <= 1048576) {
                return Promise.resolve(file);
            }

            return new Promise(resolve => {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    const img = new Image();
                    img.onload = function() {
                        const maxDim = 1600;
                        let width = img.width;
                        let height = img.height;

                        if (width > maxDim || height > maxDim) {
                            if (width > height) {
                                height = Math.round((height * maxDim) / width);
                                width = maxDim;
                            } else {
                                width = Math.round((width * maxDim) / height);
                                height = maxDim;
                            }
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob(blob => {
                            if (blob && blob.size < file.size) {
                                const newFile = new File([blob], file.name.replace(/\.[^/.]+$/, "") + ".jpg", {
                                    type: 'image/jpeg',
                                    lastModified: Date.now()
                                });
                                resolve(newFile);
                            } else {
                                resolve(file);
                            }
                        }, 'image/jpeg', 0.82);
                    };
                    img.onerror = () => resolve(file);
                    img.src = evt.target.result;
                };
                reader.onerror = () => resolve(file);
                reader.readAsDataURL(file);
            });
        });

        Promise.all(compressPromises).then(processedFiles => {
            try {
                const dt = new DataTransfer();
                processedFiles.forEach(f => dt.items.add(f));
                input.files = dt.files;
            } catch (err) {
                // If DataTransfer manipulation is restricted by browser security, proceed with original files
            }
        });
    }, true);
})();

// =========================================================================
// GLOBAL FETCH CSRF TOKEN INJECTOR (SAME-ORIGIN STATE-CHANGING REQUESTS)
// =========================================================================
(function() {
    if (typeof window === 'undefined' || typeof window.fetch !== 'function') return;
    const originalFetch = window.fetch.bind(window);
    window.fetch = function(input, init) {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfMeta ? csrfMeta.getAttribute('content') : '';
        if (!token) return originalFetch(input, init);

        const reqMethod = ((init && init.method) || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        if (reqMethod === 'GET' || reqMethod === 'HEAD' || reqMethod === 'OPTIONS') {
            return originalFetch(input, init);
        }

        const targetUrl = typeof input === 'string' ? input : (input instanceof Request ? input.url : '');
        try {
            const parsed = new URL(targetUrl, window.location.origin);
            if (parsed.origin !== window.location.origin) {
                return originalFetch(input, init);
            }
        } catch (e) {
            return originalFetch(input, init);
        }

        const nextInit = Object.assign({}, init || {});
        const headers = new Headers(nextInit.headers || (input instanceof Request ? input.headers : undefined));
        if (!headers.has('X-CSRF-TOKEN')) {
            headers.set('X-CSRF-TOKEN', token);
        }
        nextInit.headers = headers;
        return originalFetch(input, nextInit);
    };
})();

/**
 * Auto-adjust POS thermal popup modal width to match configured paper width & typography.
 */
window.applyPosPopupConfig = function(modalEl) {
    if (!modalEl) return;
    const contentEl = modalEl.querySelector('#posThermalReceiptContent');
    const dialogEl = modalEl.querySelector('.modal-dialog');
    if (!contentEl || !dialogEl) return;
    const modalW = parseInt(contentEl.dataset.posModalWidth || '0', 10);
    if (modalW > 0) {
        dialogEl.style.maxWidth = modalW + 'px';
    }
};

/**
 * Shared POS Thermal Receipt Print Helper
 * Reads dynamic thermal print configuration saved in System Settings.
 */
window.printPosThermalReceipt = function(contentEl, billNo) {
    if (!contentEl) return;
    const ds = contentEl.dataset || {};
    const paperWidth = ds.posPaperWidth || '80mm';
    const contentWidth = ds.posContentWidth || (paperWidth === '58mm' ? '54mm' : '76mm');
    const fontFamily = ds.posFontFamily || 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace';
    const fontSize = ds.posFontSize || '12.5';
    const fontWeight = ds.posFontWeight || '500';
    const lineHeight = ds.posLineHeight || '1.35';
    const marginLeft = parseFloat(ds.posMarginLeft || '2') || 0;
    const marginRight = parseFloat(ds.posMarginRight || '2') || 0;
    const padLeft = Math.max(0, marginLeft);
    const padRight = Math.max(0, marginRight);
    const negLeft = marginLeft < 0 ? marginLeft : 0;
    const negRight = marginRight < 0 ? marginRight : 0;
    const forceBold = ds.posForceBold === '1' || ds.posForceBold === 'true';
    const inkColor = ds.posInkColor || (forceBold ? '#000000' : '#111827');
    const mutedColor = ds.posMutedColor || (forceBold ? '#000000' : '#374151');
    const borderColor = ds.posBorderColor || '#94a3b8';
    const textStroke = ds.posTextStroke && ds.posTextStroke !== '0px' ? ('-webkit-text-stroke: ' + ds.posTextStroke + ' ' + inkColor + ';') : '';
    const couponFontSize = ds.posCouponFontSize || '11';
    const exchangeFontSize = ds.posExchangeFontSize || '11';
    const remainingFontSize = ds.posRemainingFontSize || '11';

    const win = window.open('', '_blank', 'width=440,height=700');
    if (!win) return;

    const boldCss = forceBold
        ? 'body, body * { color: ' + inkColor + ' !important; font-weight: ' + fontWeight + ' !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; ' + textStroke + ' } .fw-bold, strong, th { font-weight: 800 !important; }'
        : 'body, body * { color: ' + inkColor + '; font-weight: ' + fontWeight + '; -webkit-print-color-adjust: exact; print-color-adjust: exact; ' + textStroke + ' } .text-muted { color: ' + mutedColor + ' !important; } .fw-bold, strong, th { font-weight: ' + Math.max(700, parseInt(fontWeight, 10) || 500) + ' !important; }';

    const dynamicFieldCss =
        '.pos-coupon-text, .pos-coupon-text *, .pos-preview-coupon-text, .pos-preview-coupon-text * { font-size: ' + couponFontSize + 'px !important; }' +
        '.pos-exchange-text, .pos-exchange-text *, .pos-preview-exchange-text, .pos-preview-exchange-text * { font-size: ' + exchangeFontSize + 'px !important; }' +
        '.pos-remaining-text, .pos-remaining-text *, .pos-preview-remaining-text, .pos-preview-remaining-text * { font-size: ' + remainingFontSize + 'px !important; }' +
        '.pos-net-amount-highlight { font-size: 1.22em !important; font-weight: 800 !important; background-color: #f1f5f9 !important; border-top: 2px solid ' + inkColor + ' !important; border-bottom: 2px solid ' + inkColor + ' !important; padding: 6px 6px !important; margin: 4px 0 !important; color: ' + inkColor + ' !important; border-radius: 3px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }';

    const safeTitle = String(billNo || 'Receipt').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    win.document.write(
        '<!DOCTYPE html><html><head><meta charset="utf-8"><title>POS Receipt - ' + safeTitle + '</title>' +
        '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">' +
        '<style>' +
            '@page { size: ' + paperWidth + ' auto; margin: 2mm 0mm; }' +
            'html, body { margin: 0; padding: 0; background: #fff; }' +
            'body { width: ' + contentWidth + '; margin: 0 auto; padding-top: 4px; padding-bottom: 6px; padding-left: ' + padLeft + 'mm; padding-right: ' + padRight + 'mm; margin-left: ' + negLeft + 'mm; margin-right: ' + negRight + 'mm; font-family: ' + fontFamily + '; font-size: ' + fontSize + 'px; line-height: ' + lineHeight + '; color: ' + inkColor + '; box-sizing: border-box; }' +
            '#posThermalReceiptContent, .pos-receipt-inner { font-family: ' + fontFamily + ' !important; font-size: ' + fontSize + 'px !important; font-weight: ' + fontWeight + ' !important; line-height: ' + lineHeight + ' !important; max-width: 100% !important; color: ' + inkColor + ' !important; padding: 0 !important; margin: 0 !important; }' +
            'table, table.pos-items-table { width: 100%; table-layout: fixed; font-size: 0.94em; color: inherit !important; }' +
            'td, th { color: inherit !important; word-break: break-word; overflow-wrap: anywhere; padding: 3px 2px !important; }' +
            'table.pos-items-table th.pos-num-col, table.pos-items-table td.pos-num-col { white-space: nowrap !important; }' +
            '[style*="dashed"] { border-color: ' + borderColor + ' !important; }' +
            boldCss +
            dynamicFieldCss +
        '</style>' +
        '</head><body>' + contentEl.innerHTML +
        '<script>window.onload = function(){ setTimeout(function(){ window.print(); }, 250); };<\/script></body></html>'
    );
    win.document.close();
};


