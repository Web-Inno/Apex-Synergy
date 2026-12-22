import {
    createEmptyBoundaryState,
    createServiceZoneMapController,
    detectOverlappingZones,
    formatBoundarySummary,
    parseStoredBoundary,
    serializeBoundaryState,
    validateBoundaryState,
} from './service-zone-editor';

const DEFAULT_PER_PAGE = 15;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function normalizeError(error) {
    const status = error?.response?.status;
    const data = error?.response?.data;
    const errors = data?.errors && typeof data.errors === 'object' ? data.errors : {};
    const firstValidationMessage = Object.values(errors)
        .flatMap((messages) => (Array.isArray(messages) ? messages : [messages]))
        .find((message) => typeof message === 'string' && message.length > 0);

    let message = firstValidationMessage || data?.message;

    if (!message && status === 403) {
        message = 'You are not authorized to perform this action.';
    } else if (!message && status === 419) {
        message = 'Your session has expired. Please refresh the page and try again.';
    } else if (!message && status === 404) {
        message = 'The requested record could not be found.';
    } else if (!message && status >= 500) {
        message = 'The server could not complete the request. Please try again.';
    } else if (!message) {
        message = error?.message || 'The request failed. Please try again.';
    }

    return {
        status,
        message,
        errors,
    };
}

async function request(method, url, { params, data, signal } = {}) {
    try {
        const response = await window.axios.request({
            method,
            url,
            params,
            data,
            signal,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });

        return response.data;
    } catch (error) {
        if (error?.code === 'ERR_CANCELED' || error?.name === 'CanceledError' || error?.name === 'AbortError') {
            const canceled = new Error('Request canceled');
            canceled.canceled = true;
            throw canceled;
        }
        throw normalizeError(error);
    }
}

export const adminHttp = {
    request,
    get: (url, config = {}) => request('get', url, config),
    post: (url, data, config = {}) => request('post', url, { ...config, data }),
    put: (url, data, config = {}) => request('put', url, { ...config, data }),
    patch: (url, data, config = {}) => request('patch', url, { ...config, data }),
    delete: (url, config = {}) => request('delete', url, config),
};

export function adminFormatDate(value) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value);

    return date.toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export function adminFormatDateTime(value) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return String(value);

    return date.toLocaleString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

export function adminFormatMoney(value, currency = 'MMK') {
    if (value === null || value === undefined || value === '') return '—';
    const numeric = Number(value);
    if (!Number.isFinite(numeric)) return String(value);

    return `${new Intl.NumberFormat(undefined, {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(numeric)} ${currency}`;
}

export function adminLabel(value) {
    if (value === null || value === undefined || value === '') return '—';

    return String(value)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());
}

export function adminStatusClass(value) {
    const normalized = String(value || '').toLowerCase();

    if ([
        'approved',
        'active',
        'paid',
        'processed',
        'completed',
        'delivered',
        'available',
        'online',
        'resolved',
        'refunded',
    ].includes(normalized)) {
        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }

    if ([
        'pending',
        'unpaid',
        'preparing',
        'accepted',
        'ready_for_pickup',
        'picked_up',
        'on_the_way',
        'assigned',
        'busy',
        'in_progress',
        'open',
        'partially_refunded',
        'expired',
    ].includes(normalized)) {
        return 'bg-amber-50 text-amber-800 border-amber-200';
    }

    if ([
        'rejected',
        'failed',
        'cancelled',
        'suspended',
        'offline',
        'deactivated',
    ].includes(normalized)) {
        return 'bg-red-50 text-red-700 border-red-200';
    }

    return 'bg-neutral-100 text-neutral-700 border-neutral-200';
}

export function adminBoundarySummary(boundary) {
    if (!boundary || typeof boundary !== 'object') return '—';

    if (Array.isArray(boundary)) {
        return `Polygon (${boundary.length} vertices)`;
    }

    if (boundary.min_lat !== undefined || boundary.max_lat !== undefined) {
        return `Bounding box (${boundary.min_lat}, ${boundary.min_lng}) to (${boundary.max_lat}, ${boundary.max_lng})`;
    }

    if (boundary.center_lat !== undefined || boundary.center_lng !== undefined) {
        return `Circle (${boundary.center_lat}, ${boundary.center_lng}) • ${boundary.radius_km} km`;
    }

    if (boundary.type === 'Polygon') {
        const points = boundary.coordinates?.[0]?.length || 0;
        return `GeoJSON Polygon (${points} points)`;
    }

    return 'Custom boundary';
}

export function adminPrettyJson(value) {
    if (value === null || value === undefined) return '';
    if (typeof value === 'string') return value;

    try {
        return JSON.stringify(value, null, 2);
    } catch (error) {
        return String(value);
    }
}

export function registerAdminUi(Alpine) {
    Alpine.store('adminConfirm', {
        open: false,
        title: '',
        message: '',
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        danger: false,
        requireReason: false,
        reasonRequired: false,
        reasonLabel: 'Reason',
        reasonPlaceholder: 'Enter reason...',
        reason: '',
        reasonError: '',
        returnObject: false,
        resolve: null,

        ask(options = {}) {
            this.title = options.title || 'Please confirm';
            this.message = options.message || 'Are you sure you want to continue?';
            this.confirmLabel = options.confirmLabel || 'Confirm';
            this.cancelLabel = options.cancelLabel || 'Cancel';
            this.danger = Boolean(options.danger);
            this.requireReason = Boolean(options.requireReason);
            this.reasonRequired = Boolean(options.reasonRequired);
            this.reasonLabel = options.reasonLabel || (this.reasonRequired ? 'Reason (required)' : 'Reason (optional)');
            this.reasonPlaceholder = options.reasonPlaceholder || 'Provide a clear reason for the audit log...';
            this.reason = options.initialReason || '';
            this.reasonError = '';
            this.returnObject = Boolean(options.returnObject);
            this.open = true;

            return new Promise((resolve) => {
                this.resolve = resolve;
            });
        },

        askWithReason(options = {}) {
            return this.ask({
                ...options,
                requireReason: true,
                returnObject: true,
            });
        },

        accept() {
            const trimmed = String(this.reason || '').trim();
            if (this.requireReason && this.reasonRequired && trimmed.length < 3) {
                this.reasonError = 'Please enter a reason (at least 3 characters).';
                return;
            }
            const resolve = this.resolve;
            const returnObject = this.returnObject;
            this.open = false;
            this.resolve = null;
            if (resolve) {
                resolve(returnObject ? { confirmed: true, reason: trimmed || null } : true);
            }
        },

        cancel() {
            const resolve = this.resolve;
            const returnObject = this.returnObject;
            this.open = false;
            this.resolve = null;
            if (resolve) {
                resolve(returnObject ? { confirmed: false, reason: null } : false);
            }
        },
    });

    window.adminConfirm = (options) => Alpine.store('adminConfirm').ask(options);
    window.adminConfirmWithReason = (options) => Alpine.store('adminConfirm').askWithReason(options);
    window.adminBulkMixin = adminBulkMixin;
}

export function adminBulkMixin(config = {}) {
    return {
        bulkEndpoint: config.bulkEndpoint || '',
        bulkSelection: config.bulkSelection || {},
        selectedIds: [],
        selectedRecords: {},
        crossPageSelected: false,
        selectionLimit: 200,
        selectionNotice: '',
        bulkBusy: false,
        bulkResult: null,

        isSelected(id) {
            return this.selectedIds.includes(Number(id));
        },

        isBulkSelectable(record) {
            const rule = this.bulkSelection || {};
            const statusField = rule.statusField;
            if (statusField && Array.isArray(rule.statuses) && !rule.statuses.includes(record?.[statusField])) return false;
            if (rule.excludeField && Array.isArray(rule.excludeValues) && rule.excludeValues.includes(record?.[rule.excludeField])) return false;
            return true;
        },

        toggleRow(id, record = null) {
            const numericId = Number(id);
            this.crossPageSelected = false;
            if (this.selectedIds.includes(numericId)) {
                this.selectedIds = this.selectedIds.filter((item) => item !== numericId);
                const records = { ...this.selectedRecords };
                delete records[numericId];
                this.selectedRecords = records;
            } else {
                this.selectedIds = [...this.selectedIds, numericId];
                if (record) this.selectedRecords = { ...this.selectedRecords, [numericId]: record };
            }
        },

        allPageSelected() {
            const pageIds = (this.items || []).filter((item) => this.isBulkSelectable(item)).map((item) => Number(item.id));
            return pageIds.length > 0 && pageIds.every((id) => this.selectedIds.includes(id));
        },

        toggleSelectPage() {
            const pageIds = (this.items || []).filter((item) => this.isBulkSelectable(item)).map((item) => Number(item.id));
            this.crossPageSelected = false;
            if (this.allPageSelected()) {
                this.selectedIds = this.selectedIds.filter((id) => !pageIds.includes(id));
                const records = { ...this.selectedRecords };
                pageIds.forEach((id) => delete records[id]);
                this.selectedRecords = records;
            } else {
                this.selectedIds = Array.from(new Set([...this.selectedIds, ...pageIds]));
                this.selectedRecords = {
                    ...this.selectedRecords,
                    ...Object.fromEntries((this.items || []).filter((item) => pageIds.includes(Number(item.id))).map((item) => [Number(item.id), item])),
                };
            }
        },

        clearSelection() {
            this.selectedIds = [];
            this.selectedRecords = {};
            this.crossPageSelected = false;
            this.selectionNotice = '';
        },

        async selectAllMatching() {
            if (!this.endpoint) return;
            this.bulkBusy = true;
            this.actionError = '';
            try {
                const baseParams = typeof this.buildParams === 'function'
                    ? this.buildParams(1)
                    : { ...(this.appliedFilters || this.filters || {}), page: 1, per_page: 100 };
                const rows = [];
                let page = 1;
                let total = 0;
                let lastPage = 1;

                do {
                    const res = await adminHttp.get(this.endpoint, {
                        params: { ...baseParams, page, per_page: 100 },
                    });
                    const pageRows = Array.isArray(res?.data) ? res.data : [];
                    rows.push(...pageRows);
                    total = Number(res?.meta?.total ?? rows.length);
                    lastPage = Number(res?.meta?.last_page ?? 1);
                    page += 1;
                } while (rows.length < this.selectionLimit && page <= lastPage);

                const selected = rows.slice(0, this.selectionLimit);
                this.selectedIds = selected.map((row) => Number(row.id));
                this.selectedRecords = Object.fromEntries(selected.map((row) => [Number(row.id), row]));
                this.crossPageSelected = true;
                this.selectionNotice = total > this.selectionLimit
                    ? `Only the first ${this.selectionLimit} matching records were selected.`
                    : `All ${selected.length} matching records were selected.`;
            } catch (error) {
                this.actionError = error?.message || 'Unable to select matching records across pages.';
            } finally {
                this.bulkBusy = false;
            }
        },

        hasEligibleSelection(allowedStatuses = [], statusField = 'approval_status') {
            if (this.selectedIds.length === 0) return false;
            if (!Array.isArray(allowedStatuses) || allowedStatuses.length === 0) return true;

            const selectedRows = this.selectedIds.map((id) => this.selectedRecords[id]).filter(Boolean);
            // A cross-page selection is actionable only when its active filter proves every
            // matching record is in a compatible state. Otherwise the action remains hidden.
            if (selectedRows.length !== this.selectedIds.length) {
                const filterStatus = this.appliedFilters?.[statusField] ?? this.filters?.[statusField] ?? '';
                return this.crossPageSelected && allowedStatuses.includes(filterStatus);
            }

            return selectedRows.every((item) => allowedStatuses.includes(item[statusField]));
        },

        async runBulkAction(action, options = {}) {
            if (!this.bulkEndpoint || this.selectedIds.length === 0 || this.bulkBusy) return;

            const count = this.selectedIds.length;
            const actionLabel = options.label || adminLabel(action);
            const requireReason = Boolean(options.requireReason);

            const decision = await window.adminConfirmWithReason({
                title: `${actionLabel} (${count} selected)`,
                message: options.message || `Apply "${actionLabel}" to ${count} selected record(s)? Unchanged or ineligible records will be skipped safely.`,
                confirmLabel: `${actionLabel} (${count})`,
                danger: Boolean(options.danger),
                requireReason,
                reasonRequired: requireReason,
                reasonPlaceholder: options.reasonPlaceholder || `Enter reason for ${actionLabel.toLowerCase()}...`,
            });

            if (!decision?.confirmed) return;

            this.bulkBusy = true;
            this.actionError = '';
            this.bulkResult = null;

            try {
                const payload = {
                    action,
                    ids: this.selectedIds,
                    reason: decision.reason || null,
                };
                const res = await adminHttp.post(this.bulkEndpoint, payload);
                this.bulkResult = res;
                this.clearSelection();

                if (typeof this.fetchPage === 'function') {
                    await this.fetchPage(this.meta?.current_page || this.page || 1);
                } else if (typeof this.load === 'function') {
                    await this.load(this.meta?.current_page || 1);
                }
            } catch (error) {
                this.actionError = error?.message || 'Bulk action failed.';
            } finally {
                this.bulkBusy = false;
            }
        },
    };
}

export function adminCollection(config = {}) {
    const initialFilters = { ...(config.filters || {}) };
    const initialPerPage = Number(config.perPage || DEFAULT_PER_PAGE);
    const viewStorageKey = `huhu_admin_view_${config.viewKey || config.actionLabel || config.endpoint || 'list'}`;
    let initialView = 'table';
    try {
        if (window.localStorage?.getItem(viewStorageKey) === 'grid') {
            initialView = 'grid';
        }
    } catch {
        initialView = 'table';
    }

    return {
        endpoint: config.endpoint,
        viewMode: initialView,

        setViewMode(mode) {
            this.viewMode = mode === 'grid' ? 'grid' : 'table';
            try {
                window.localStorage?.setItem(viewStorageKey, this.viewMode);
            } catch {
                // Ignore storage errors.
            }
        },
        items: [],
        meta: {
            current_page: 1,
            per_page: initialPerPage,
            last_page: 1,
            total: 0,
            from: 0,
            to: 0,
        },
        loading: false,
        loaded: false,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        filters: { ...initialFilters },
        appliedFilters: { ...initialFilters },
        perPage: initialPerPage,
        initialPerPage,
        page: 1,

        get hasActiveFilters() {
            return Object.values(this.filters).some((value) => String(value ?? '').trim() !== '');
        },

        async init() {
            const url = new URL(window.location.href);

            Object.keys(this.filters).forEach((key) => {
                if (url.searchParams.has(key)) {
                    const value = url.searchParams.get(key) || '';
                    this.filters[key] = value;
                    this.appliedFilters[key] = value;
                }
            });

            if (url.searchParams.has('per_page')) {
                const candidate = Number(url.searchParams.get('per_page'));
                if (Number.isFinite(candidate) && candidate >= 1) {
                    this.perPage = candidate;
                    this.meta.per_page = candidate;
                }
            }

            await this.fetchPage(1);

            if (typeof this.afterInit === 'function') {
                await this.afterInit();
            }
        },

        buildParams(page) {
            const params = {};

            Object.entries(this.appliedFilters).forEach(([key, value]) => {
                if (value === null || value === undefined) return;
                if (String(value).trim() === '') return;
                params[key] = value;
            });

            params.page = page;
            params.per_page = this.perPage;

            return params;
        },

        syncUrl() {
            const url = new URL(window.location.href);

            Object.keys(this.appliedFilters).forEach((key) => {
                const value = this.appliedFilters[key];
                if (value === null || value === undefined || String(value).trim() === '') {
                    url.searchParams.delete(key);
                } else {
                    url.searchParams.set(key, value);
                }
            });

            if (this.page > 1) {
                url.searchParams.set('page', this.page);
            } else {
                url.searchParams.delete('page');
            }

            if (this.perPage !== this.initialPerPage) {
                url.searchParams.set('per_page', this.perPage);
            } else {
                url.searchParams.delete('per_page');
            }

            window.history.replaceState({}, '', url);
        },

        async fetchPage(page = 1) {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint, {
                    params: this.buildParams(page),
                });

                this.items = Array.isArray(response?.data) ? response.data : [];

                const rawMeta = response?.meta || {};
                const perPage = Number(rawMeta.per_page || this.perPage || DEFAULT_PER_PAGE);
                const total = Number(rawMeta.total ?? this.items.length);
                const lastPage = Number(
                    rawMeta.last_page || Math.max(1, Math.ceil(total / Math.max(perPage, 1)))
                );
                const currentPage = Number(rawMeta.current_page || page);
                const from = rawMeta.from ?? (total > 0 ? (currentPage - 1) * perPage + 1 : 0);
                const to = rawMeta.to ?? Math.min(total, currentPage * perPage);

                this.meta = {
                    current_page: currentPage,
                    per_page: perPage,
                    last_page: lastPage,
                    total,
                    from,
                    to,
                };
                this.page = currentPage;
                this.syncUrl();
            } catch (error) {
                this.loadError = error.message || 'Unable to load records.';
                this.items = [];
            } finally {
                this.loading = false;
                this.loaded = true;
            }
        },

        applyFilters() {
            if (typeof this.clearSelection === 'function') this.clearSelection();
            this.appliedFilters = { ...this.filters };
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        resetFilters() {
            if (typeof this.clearSelection === 'function') this.clearSelection();
            this.filters = { ...initialFilters };
            this.appliedFilters = { ...initialFilters };
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        changePerPage() {
            if (typeof this.clearSelection === 'function') this.clearSelection();
            return this.fetchPage(1);
        },

        goToPage(page) {
            if (this.loading) return null;
            const lastPage = Math.max(1, Number(this.meta.last_page || 1));
            const target = Math.min(Math.max(1, Number(page) || 1), lastPage);
            if (target === this.page) return null;
            return this.fetchPage(target);
        },

        clearMessages() {
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
        },

        reportLocalError(message) {
            this.feedback = '';
            this.actionError = message;
            this.actionErrors = {};
        },

        async mutate(key, method, url, payload, successMessage, options = {}) {
            if (this.busyKey) return null;

            if (options.confirm) {
                const confirmed = window.adminConfirm
                    ? await window.adminConfirm(options.confirm)
                    : window.confirm(options.confirm.message || 'Are you sure?');
                if (!confirmed) return null;
            }

            this.busyKey = key;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                const response = await adminHttp.request(method, url, { data: payload });
                this.feedback = successMessage || response?.message || 'Action completed.';

                if (typeof options.onSuccess === 'function') {
                    options.onSuccess(response);
                }

                await this.fetchPage(this.page);
                return response;
            } catch (error) {
                this.actionError = error.message || 'The request failed.';
                this.actionErrors = error.errors || {};
                return null;
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminApprovalList(config = {}) {
    return {
        ...adminCollection(config),
        ...adminBulkMixin(config),
        actionUrlTemplate: config.actionUrlTemplate,
        detailUrlTemplate: config.detailUrlTemplate || '',
        statusField: config.statusField || 'approval_status',
        actionLabel: config.actionLabel || 'Record',
        canApprove: Boolean(config.canApprove),

        detailPageUrl(item) {
            if (!item?.id || !this.detailUrlTemplate) return '#';
            return this.detailUrlTemplate.replace('__ID__', item.id);
        },

        setApprovalFilter(status) {
            this.filters[this.statusField] = status || '';
            return this.applyFilters();
        },

        async setStatus(item, status) {
            if (!this.canApprove || !item?.id) return null;

            const displayName = item.name || item.user?.name || `#${item.id}`;
            const fieldLabel = this.statusField === 'verification_status' ? 'verification status' : 'approval status';
            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `${this.actionLabel}: ${displayName}`,
                    message: `Set ${fieldLabel} to "${adminLabel(status)}"? This change is recorded in the audit log.`,
                    confirmLabel: `Set ${adminLabel(status)}`,
                    danger: ['rejected', 'suspended'].includes(status),
                })
                : Promise.resolve(window.confirm(`Set ${fieldLabel} to ${adminLabel(status)}?`)));

            if (!confirmed) return null;

            return this.mutate(
                `approval-${item.id}`,
                'patch',
                this.actionUrlTemplate.replace('__ID__', item.id),
                { [this.statusField]: status },
                `${displayName} updated to ${adminLabel(status).toLowerCase()}.`
            );
        },

        updateStatus(item, status) {
            return this.setStatus(item, status);
        },
    };
}

function restaurantInitials(name) {
    if (!name || typeof name !== 'string') return 'HH';
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'HH';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
}

export function adminRestaurants(config = {}) {
    const base = adminApprovalList(config);
    const initialFilters = { ...(config.filters || {}) };

    return {
        ...base,
        detailUrlTemplate: config.detailUrlTemplate || '',
        searchDebounceMs: Number(config.searchDebounceMs || 250),
        searching: false,
        searchTimer: null,
        _requestSeq: 0,
        _abortController: null,
        statusCounts: {
            all: 0,
            pending: 0,
            approved: 0,
            rejected: 0,
            suspended: 0,
        },
        reviewOpen: false,
        reviewLoading: false,
        reviewError: '',
        selectedRestaurant: null,
        _reviewRequestSeq: 0,

        get hasActiveFilters() {
            return Boolean(
                String(this.filters.q || '').trim() !== '' ||
                String(this.filters.approval_status || '').trim() !== ''
            );
        },

        restaurantInitials,

        detailPageUrl(item) {
            if (!item?.id || !this.detailUrlTemplate) return '#';
            return this.detailUrlTemplate.replace('__ID__', item.id);
        },

        onSearchInput() {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
            }
            this.searchTimer = setTimeout(() => {
                this.searchTimer = null;
                this.appliedFilters = { ...this.filters };
                this.fetchPage(1);
            }, this.searchDebounceMs);
        },

        clearSearch() {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
                this.searchTimer = null;
            }
            this.filters.q = '';
            return this.applyFilters();
        },

        setApprovalFilter(status) {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
                this.searchTimer = null;
            }
            this.filters.approval_status = status || '';
            return this.applyFilters();
        },

        applyFilters() {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
                this.searchTimer = null;
            }
            this.appliedFilters = { ...this.filters };
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        resetFilters() {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
                this.searchTimer = null;
            }
            this.filters = { ...initialFilters };
            this.appliedFilters = { ...initialFilters };
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        async fetchPage(page = 1) {
            const seq = ++this._requestSeq;

            if (this._abortController) {
                this._abortController.abort();
            }

            const controller = new AbortController();
            this._abortController = controller;

            if (!this.loaded) {
                this.loading = true;
            }
            this.searching = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint, {
                    params: this.buildParams(page),
                    signal: controller.signal,
                });

                if (seq !== this._requestSeq) return;

                this.items = Array.isArray(response?.data) ? response.data : [];

                if (response?.counts && typeof response.counts === 'object') {
                    this.statusCounts = {
                        all: Number(response.counts.all ?? 0),
                        pending: Number(response.counts.pending ?? 0),
                        approved: Number(response.counts.approved ?? 0),
                        rejected: Number(response.counts.rejected ?? 0),
                        suspended: Number(response.counts.suspended ?? 0),
                    };
                }

                const rawMeta = response?.meta || {};
                const perPage = Number(rawMeta.per_page || this.perPage || DEFAULT_PER_PAGE);
                const total = Number(rawMeta.total ?? this.items.length);
                const lastPage = Number(
                    rawMeta.last_page || Math.max(1, Math.ceil(total / Math.max(perPage, 1)))
                );
                const currentPage = Number(rawMeta.current_page || page);
                const from = rawMeta.from ?? (total > 0 ? (currentPage - 1) * perPage + 1 : 0);
                const to = rawMeta.to ?? Math.min(total, currentPage * perPage);

                this.meta = {
                    current_page: currentPage,
                    per_page: perPage,
                    last_page: lastPage,
                    total,
                    from,
                    to,
                };
                this.page = currentPage;
                this.syncUrl();
            } catch (error) {
                if (error?.canceled || seq !== this._requestSeq) return;
                this.loadError = error.message || 'Unable to load restaurants.';
                this.items = [];
            } finally {
                if (seq === this._requestSeq) {
                    this.loading = false;
                    this.searching = false;
                    this.loaded = true;
                    this._abortController = null;
                }
            }
        },

        goToPage(page) {
            if (this.searching) return null;
            const lastPage = Math.max(1, Number(this.meta.last_page || 1));
            const target = Math.min(Math.max(1, Number(page) || 1), lastPage);
            if (target === this.page) return null;
            return this.fetchPage(target);
        },

        async openReview(item) {
            if (!item?.id) return;
            this.reviewOpen = true;
            this.reviewError = '';
            this.selectedRestaurant = { ...item, read_only: true };
            document.body.classList.add('overflow-hidden');
            await this.fetchRestaurantDetail(item.id);
        },

        async fetchRestaurantDetail(id) {
            if (!id || !this.detailUrlTemplate) return;
            const seq = ++this._reviewRequestSeq;
            this.reviewLoading = true;
            this.reviewError = '';

            try {
                const response = await adminHttp.get(
                    this.detailUrlTemplate.replace('__ID__', id)
                );
                if (seq !== this._reviewRequestSeq) return;
                this.selectedRestaurant = response?.data || this.selectedRestaurant;
            } catch (error) {
                if (seq !== this._reviewRequestSeq) return;
                this.reviewError = error.message || 'Unable to load full restaurant details.';
            } finally {
                if (seq === this._reviewRequestSeq) {
                    this.reviewLoading = false;
                }
            }
        },

        closeReview() {
            this.reviewOpen = false;
            this.reviewError = '';
            document.body.classList.remove('overflow-hidden');
        },

        async setStatus(item, status) {
            if (!this.canApprove || !item?.id) return;

            const displayName = item.name || item.user?.name || `#${item.id}`;
            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `${this.actionLabel}: ${displayName}`,
                    message: `Set approval status to "${adminLabel(status)}"? This change is recorded in the audit log.`,
                    confirmLabel: `Set ${adminLabel(status)}`,
                    danger: ['rejected', 'suspended'].includes(status),
                })
                : Promise.resolve(window.confirm(`Set status to ${adminLabel(status)}?`)));

            if (!confirmed) return;

            const response = await this.mutate(
                `approval-${item.id}`,
                'patch',
                this.actionUrlTemplate.replace('__ID__', item.id),
                { [this.statusField]: status },
                `${displayName} updated to ${adminLabel(status).toLowerCase()}.`
            );

            if (response && this.reviewOpen && this.selectedRestaurant?.id === item.id) {
                await this.fetchRestaurantDetail(item.id);
            }
        },
    };
}

export function adminRecordReview(config = {}) {
    return {
        endpoint: config.endpoint,
        actionUrl: config.actionUrl,
        statusField: config.statusField || 'approval_status',
        actionLabel: config.actionLabel || 'Record',
        canApprove: Boolean(config.canApprove),
        record: config.initialData || null,
        loading: false,
        busyKey: null,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        zoneIndexUrl: config.zoneIndexUrl || '',
        zoneSyncUrl: config.zoneSyncUrl || '',
        canManageZones: Boolean(config.canManageZones),
        availableZones: [],
        selectedZoneIds: [],

        async init() {
            if (this.canManageZones && this.zoneIndexUrl) {
                const response = await adminHttp.get(this.zoneIndexUrl);
                this.availableZones = (response?.data || []).filter((zone) => zone.is_active);
            }
            this.selectedZoneIds = (this.record?.delivery_zones || []).map((zone) => Number(zone.service_zone_id));
        },

        async refresh() {
            if (!this.endpoint) return;
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.record = response?.data || this.record;
                this.selectedZoneIds = (this.record?.delivery_zones || []).map((zone) => Number(zone.service_zone_id));
            } catch (error) {
                this.loadError = error.message || `Unable to refresh ${this.actionLabel.toLowerCase()} details.`;
            } finally {
                this.loading = false;
            }
        },

        async setStatus(status) {
            if (!this.canApprove || !this.record?.id || this.busyKey) return;

            const displayName = this.record.name || this.record.user?.name || `#${this.record.id}`;
            const fieldLabel = this.statusField === 'verification_status' ? 'verification status' : 'approval status';
            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `${this.actionLabel}: ${displayName}`,
                    message: `Set ${fieldLabel} to "${adminLabel(status)}"? This change is recorded in the audit log.`,
                    confirmLabel: `Set ${adminLabel(status)}`,
                    danger: ['rejected', 'suspended'].includes(status),
                })
                : Promise.resolve(window.confirm(`Set ${fieldLabel} to ${adminLabel(status)}?`)));

            if (!confirmed) return;

            this.busyKey = `approval-${this.record.id}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                await adminHttp.patch(this.actionUrl, { [this.statusField]: status });
                this.feedback = `${displayName} updated to ${adminLabel(status).toLowerCase()}.`;
                await this.refresh();
            } catch (error) {
                this.actionError = error.message || 'Unable to update status.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        updateStatus(item, status) {
            return this.setStatus(status);
        },

        async saveDeliveryZones() {
            if (!this.canManageZones || !this.zoneSyncUrl || this.busyKey) return;
            this.busyKey = `zones-${this.record?.id}`;
            this.actionError = '';
            try {
                await adminHttp.put(this.zoneSyncUrl, { service_zone_ids: this.selectedZoneIds.map(Number) });
                this.feedback = 'Service-zone assignments updated. Zone fee rules remain centrally managed.';
                await this.refresh();
            } catch (error) {
                this.actionError = error.message || 'Unable to update service-zone assignments.';
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminSubscriptionShow(config = {}) {
    return {
        endpoint: config.endpoint,
        statusUrl: config.statusUrl,
        invoicePayUrl: config.invoicePayUrl || '',
        canManage: Boolean(config.canManage),
        canManagePayments: Boolean(config.canManagePayments),
        subscription: config.initialData || null,
        loading: false,
        busyKey: null,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        activateForm: {
            is_complimentary: false,
            activation_reason: '',
        },
        payForm: {
            payment_method: 'bank_transfer',
            payment_reference: '',
        },

        async refresh() {
            if (!this.endpoint) return;
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.subscription = response?.data || this.subscription;
            } catch (error) {
                this.loadError = error.message || 'Unable to refresh subscription details.';
            } finally {
                this.loading = false;
            }
        },

        async setStatus(status) {
            if (!this.canManage || !this.subscription?.id || this.busyKey) return;

            if (status === 'active') {
                return this.activate();
            }

            const name = this.subscription.restaurant?.name || `Subscription #${this.subscription.id}`;
            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `Update subscription for ${name}`,
                    message: `Set subscription status to "${adminLabel(status)}"? This immediately changes access for the restaurant.`,
                    confirmLabel: `Set ${adminLabel(status)}`,
                    danger: true,
                })
                : Promise.resolve(window.confirm(`Set subscription status to ${adminLabel(status)}?`)));

            if (!confirmed) return;

            await this.submitStatus({ status });
        },

        async activate() {
            if (!this.canManage || !this.subscription?.id || this.busyKey) return;

            const form = this.activateForm;
            const requiresPayment = Boolean(this.subscription.activation?.requires_payment);
            const invoicePaid = Boolean(this.subscription.activation?.invoice_paid);

            if (!form.is_complimentary && requiresPayment && !invoicePaid) {
                this.reportLocalError('This subscription invoice must be paid via MMQR before activation.');
                return;
            }

            const name = this.subscription.restaurant?.name || `Subscription #${this.subscription.id}`;
            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `Activate subscription for ${name}`,
                    message: 'Activate this subscription now? Effective dates are calculated by the server.',
                    confirmLabel: 'Activate subscription',
                })
                : Promise.resolve(window.confirm('Activate this subscription now?')));

            if (!confirmed) return;

            const payload = {
                status: 'active',
                is_complimentary: Boolean(form.is_complimentary),
                activation_reason: String(form.activation_reason || '').trim() || null,
            };

            await this.submitStatus(payload, `${name} subscription activated.`);
        },

        async submitStatus(payload, successMessage = null) {
            if (!this.canManage || !this.subscription?.id || this.busyKey) return;

            this.busyKey = `subscription-${this.subscription.id}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                await adminHttp.patch(this.statusUrl, payload);
                this.feedback = successMessage || 'Subscription status updated.';
                await this.refresh();
            } catch (error) {
                this.actionError = error.message || 'Unable to update subscription status.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async markInvoicePaid() {
            if (!this.canManagePayments || !this.subscription?.invoice?.id || !this.invoicePayUrl || this.busyKey) return;

            const reference = String(this.payForm.payment_reference || '').trim();
            if (Number(this.subscription.invoice.amount || 0) > 0 && !reference) {
                this.reportLocalError('Enter a payment reference before marking this invoice paid.');
                return;
            }

            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `Mark invoice ${this.subscription.invoice.invoice_number || '#' + this.subscription.invoice.id} paid`,
                    message: 'Confirm that payment has been verified. This will record subscription revenue in the ledger.',
                    confirmLabel: 'Mark invoice paid',
                })
                : Promise.resolve(window.confirm('Mark this subscription invoice paid?')));

            if (!confirmed) return;

            this.busyKey = `invoice-pay-${this.subscription.invoice.id}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                await adminHttp.patch(this.invoicePayUrl, {
                    payment_method: this.payForm.payment_method || null,
                    payment_reference: reference || null,
                });
                this.feedback = 'Subscription invoice marked paid.';
                this.payForm.payment_reference = '';
                await this.refresh();
            } catch (error) {
                this.actionError = error.message || 'Unable to mark invoice paid.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        reportLocalError(message) {
            this.feedback = '';
            this.actionError = message;
            this.actionErrors = {};
        },
    };
}

export function adminRestaurantShow(config = {}) {
    return {
        endpoint: config.endpoint,
        approvalUrl: config.approvalUrl,
        canApprove: Boolean(config.canApprove),
        restaurant: config.initialData || null,
        loading: false,
        busyKey: null,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},

        restaurantInitials,

        async refresh() {
            if (!this.endpoint) return;
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.restaurant = response?.data || this.restaurant;
            } catch (error) {
                this.loadError = error.message || 'Unable to refresh restaurant details.';
            } finally {
                this.loading = false;
            }
        },

        async setStatus(status) {
            if (!this.canApprove || !this.restaurant?.id || this.busyKey) return;

            const displayName = this.restaurant.name || `#${this.restaurant.id}`;
            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `Restaurant: ${displayName}`,
                    message: `Set approval status to "${adminLabel(status)}"? This change is recorded in the audit log.`,
                    confirmLabel: `Set ${adminLabel(status)}`,
                    danger: ['rejected', 'suspended'].includes(status),
                })
                : Promise.resolve(window.confirm(`Set status to ${adminLabel(status)}?`)));

            if (!confirmed) return;

            this.busyKey = `approval-${this.restaurant.id}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                await adminHttp.patch(this.approvalUrl, { approval_status: status });
                this.feedback = `${displayName} updated to ${adminLabel(status).toLowerCase()}.`;
                await this.refresh();
            } catch (error) {
                this.actionError = error.message || 'Unable to update approval status.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        updateStatus(item, status) {
            return this.setStatus(item, status);
        },
    };
}

export function adminSubscriptions(config = {}) {
    const emptyPlanForm = () => ({
        name: '',
        slug: '',
        description: '',
        price: '',
        commission_rate: '15',
        billing_cycle: 'monthly',
        is_lifetime: false,
        max_branches: '1',
        max_menu_items: '',
        is_active: true,
        analytics_enabled: false,
        promotional_tools_enabled: false,
        priority_support: false,
    });

    return {
        ...adminCollection(config),
        ...adminBulkMixin(config),
        actionUrlTemplate: config.actionUrlTemplate,
        detailUrlTemplate: config.detailUrlTemplate || '',
        plansEndpoint: config.plansEndpoint || '',
        planStoreUrl: config.planStoreUrl || '',
        planUpdateUrlTemplate: config.planUpdateUrlTemplate || '',
        invoicesEndpoint: config.invoicesEndpoint || '',
        invoicePayUrlTemplate: config.invoicePayUrlTemplate || '',
        canManage: Boolean(config.canManage),
        canManagePlans: Boolean(config.canManagePlans),
        canViewInvoices: Boolean(config.canViewInvoices),
        canManagePayments: Boolean(config.canManagePayments),
        activeTab: 'subscriptions',
        subSearchTimer: null,
        invoiceSearchTimer: null,
        statusForms: {},

        // Activation modal state
        activateModalOpen: false,
        activatingItem: null,
        activateForm: {
            is_complimentary: false,
            activation_reason: '',
        },

        // Plans tab state
        plans: [],
        plansLoading: false,
        plansLoaded: false,
        plansError: '',
        planModalOpen: false,
        editingPlanId: null,
        planForm: emptyPlanForm(),

        // Invoices tab state
        invoices: [],
        invoicesLoading: false,
        invoicesLoaded: false,
        invoicesError: '',
        invoiceFilters: {
            q: '',
            status: '',
        },
        invoicesMeta: {
            current_page: 1,
            last_page: 1,
            total: 0,
            from: 0,
            to: 0,
        },
        payModalOpen: false,
        payingInvoice: null,
        payForm: {
            payment_method: 'bank_transfer',
            payment_reference: '',
        },

        detailPageUrl(item) {
            if (!item?.id || !this.detailUrlTemplate) return '#';
            return this.detailUrlTemplate.replace('__ID__', item.id);
        },

        async afterInit() {
            const url = new URL(window.location.href);
            const tab = url.searchParams.get('tab');
            if (tab === 'plans' && this.canManagePlans) {
                this.activeTab = 'plans';
            } else if (tab === 'invoices' && this.canViewInvoices) {
                this.activeTab = 'invoices';
            }

            if (this.canManagePlans && this.plansEndpoint) {
                await this.loadPlans();
            }
            if (this.activeTab === 'invoices' && this.canViewInvoices && this.invoicesEndpoint) {
                await this.loadInvoices(1);
            }
        },

        async switchTab(tab) {
            if (tab === 'plans' && !this.canManagePlans) return;
            if (tab === 'invoices' && !this.canViewInvoices) return;

            this.activeTab = tab;
            this.clearMessages();

            const url = new URL(window.location.href);
            if (tab === 'subscriptions') {
                url.searchParams.delete('tab');
            } else {
                url.searchParams.set('tab', tab);
            }
            window.history.replaceState({}, '', url);

            if (tab === 'plans' && !this.plansLoaded && this.plansEndpoint) {
                await this.loadPlans();
            }
            if (tab === 'invoices' && !this.invoicesLoaded && this.invoicesEndpoint) {
                await this.loadInvoices(1);
            }
        },

        onSubSearchInput() {
            if (this.subSearchTimer) clearTimeout(this.subSearchTimer);
            this.subSearchTimer = setTimeout(() => {
                this.subSearchTimer = null;
                this.applyFilters();
            }, 250);
        },

        openStatusForm(item) {
            this.clearMessages();
            this.statusForms = {
                ...this.statusForms,
                [item.id]: {
                    status: item.status === 'pending' ? 'active' : item.status,
                    starts_at: '',
                    ends_at: '',
                },
            };
        },

        closeStatusForm(item) {
            this.statusForms = { ...this.statusForms, [item.id]: null };
        },

        openActivateModal(item) {
            if (!this.canManage || !item?.id) return;
            this.clearMessages();
            this.activatingItem = item;
            const alreadyPaid = item.invoice?.status === 'paid';
            const isFree = Number(item.plan?.price || 0) <= 0;
            this.activateForm = {
                is_complimentary: Boolean(item.is_complimentary) || isFree,
                activation_reason: alreadyPaid ? 'Invoice paid via MMQR' : '',
            };
            this.activateModalOpen = true;
        },

        closeActivateModal() {
            this.activateModalOpen = false;
            this.activatingItem = null;
        },

        async submitActivation() {
            if (!this.canManage || !this.activatingItem?.id) return;
            const item = this.activatingItem;
            const form = this.activateForm;
            const alreadyPaid = item.invoice?.status === 'paid';
            const isPaidPlan = Number(item.plan?.price || 0) > 0;

            if (
                isPaidPlan &&
                !form.is_complimentary &&
                !alreadyPaid
            ) {
                this.reportLocalError(
                    'This subscription invoice must be paid via MMQR before activation.'
                );
                return;
            }

            const payload = {
                status: 'active',
                is_complimentary: Boolean(form.is_complimentary),
            };
            if (String(form.activation_reason || '').trim() !== '') {
                payload.activation_reason = String(form.activation_reason).trim();
            }

            const name = item.restaurant_profile?.name || `Subscription #${item.id}`;
            const response = await this.mutate(
                `subscription-${item.id}`,
                'patch',
                this.actionUrlTemplate.replace('__ID__', item.id),
                payload,
                `${name} subscription activated.`
            );

            if (response) {
                this.closeActivateModal();
                if (this.invoicesLoaded) {
                    await this.loadInvoices(this.invoicesMeta.current_page || 1);
                }
            }
        },

        async setStatus(item, status) {
            if (!this.canManage || !item?.id) return null;

            if (status === 'active') {
                this.openActivateModal(item);
                return null;
            }

            const name = item.restaurant_profile?.name || `Subscription #${item.id}`;

            return this.mutate(
                `subscription-${item.id}`,
                'patch',
                this.actionUrlTemplate.replace('__ID__', item.id),
                { status },
                `${name} subscription set to ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Update subscription for ${name}`,
                        message: `Set subscription status to "${adminLabel(status)}"? This immediately changes access for the restaurant.`,
                        confirmLabel: `Set ${adminLabel(status)}`,
                        danger: true,
                    },
                }
            );
        },

        updateStatus(item, status) {
            return this.setStatus(item, status);
        },

        async submitStatus(item) {
            if (!this.canManage) return;

            const form = this.statusForms[item.id];
            if (!form) return;

            const payload = { status: form.status };

            if (form.status === 'active') {
                if (form.starts_at) payload.starts_at = form.starts_at;
            }

            const name = item.restaurant_profile?.name || `Subscription #${item.id}`;
            const response = await this.mutate(
                `subscription-${item.id}`,
                'patch',
                this.actionUrlTemplate.replace('__ID__', item.id),
                payload,
                `${name} subscription set to ${adminLabel(form.status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Update subscription for ${name}`,
                        message: `Set subscription status to "${adminLabel(form.status)}"?${
                            form.status === 'active'
                                ? ' Activation may extend the subscription end date based on the plan billing cycle.'
                                : ' This immediately changes access for the restaurant.'
                        }`,
                        confirmLabel: `Set ${adminLabel(form.status)}`,
                        danger: form.status !== 'active',
                    },
                }
            );

            if (response) {
                this.closeStatusForm(item);
            }
        },

        // --- Plans & Benefits CRUD ---
        async loadPlans() {
            if (!this.plansEndpoint) return;
            this.plansLoading = true;
            this.plansError = '';

            try {
                const response = await adminHttp.get(this.plansEndpoint);
                this.plans = Array.isArray(response?.data) ? response.data : [];
                this.plansLoaded = true;
            } catch (error) {
                this.plansError = error.message || 'Unable to load subscription plans.';
                this.plans = [];
            } finally {
                this.plansLoading = false;
            }
        },

        openCreatePlan() {
            if (!this.canManagePlans) return;
            this.clearMessages();
            this.editingPlanId = null;
            this.planForm = emptyPlanForm();
            this.planModalOpen = true;
        },

        openEditPlan(plan) {
            if (!this.canManagePlans || !plan?.id) return;
            this.clearMessages();
            this.editingPlanId = plan.id;
            this.planForm = {
                name: plan.name || '',
                slug: plan.slug || '',
                description: plan.description || '',
                price: plan.price ?? '',
                commission_rate: plan.commission_rate ?? '15',
                billing_cycle: plan.billing_cycle || 'monthly',
                is_lifetime: Boolean(plan.is_lifetime),
                max_branches: plan.max_branches ?? '1',
                max_menu_items: plan.max_menu_items ?? '',
                is_active: Boolean(plan.is_active),
                analytics_enabled: Boolean(plan.analytics_enabled),
                promotional_tools_enabled: Boolean(plan.promotional_tools_enabled),
                priority_support: Boolean(plan.priority_support),
            };
            this.planModalOpen = true;
        },

        closePlanModal() {
            this.planModalOpen = false;
            this.editingPlanId = null;
        },

        onPlanCycleChange() {
            this.planForm.is_lifetime = this.planForm.billing_cycle === 'lifetime';
        },

        async savePlan() {
            if (!this.canManagePlans || this.busyKey) return;

            const form = this.planForm;
            const payload = {
                name: String(form.name || '').trim(),
                description: String(form.description || '').trim() || null,
                price: Number(form.price),
                commission_rate: Number(form.commission_rate),
                billing_cycle: form.billing_cycle,
                is_lifetime: form.billing_cycle === 'lifetime' || Boolean(form.is_lifetime),
                max_branches: Number(form.max_branches),
                max_menu_items:
                    form.max_menu_items === '' || form.max_menu_items === null
                        ? null
                        : Number(form.max_menu_items),
                is_active: Boolean(form.is_active),
                analytics_enabled: Boolean(form.analytics_enabled),
                promotional_tools_enabled: Boolean(form.promotional_tools_enabled),
                priority_support: Boolean(form.priority_support),
            };

            if (!this.editingPlanId && String(form.slug || '').trim() !== '') {
                payload.slug = String(form.slug).trim();
            }

            const isEditing = Boolean(this.editingPlanId);
            const url = isEditing
                ? this.planUpdateUrlTemplate.replace('__ID__', this.editingPlanId)
                : this.planStoreUrl;
            const method = isEditing ? 'patch' : 'post';

            this.busyKey = isEditing ? `plan-${this.editingPlanId}` : 'plan-create';
            this.clearMessages();

            try {
                await adminHttp.request(method, url, { data: payload });
                this.feedback = isEditing
                    ? `Plan "${payload.name}" updated.`
                    : `Plan "${payload.name}" created.`;
                this.closePlanModal();
                await this.loadPlans();
            } catch (error) {
                this.actionError = error.message || 'Unable to save subscription plan.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async togglePlanActive(plan) {
            if (!this.canManagePlans || !plan?.id || this.busyKey) return;
            const next = !plan.is_active;

            const confirmed = await (window.adminConfirm
                ? window.adminConfirm({
                    title: `${next ? 'Activate' : 'Deactivate'} plan "${plan.name}"`,
                    message: next
                        ? 'Restaurants will be able to subscribe to this plan.'
                        : 'Deactivating hides this plan from new subscriptions without affecting existing subscribers.',
                    confirmLabel: next ? 'Activate plan' : 'Deactivate plan',
                    danger: !next,
                })
                : Promise.resolve(window.confirm(`${next ? 'Activate' : 'Deactivate'} plan?`)));

            if (!confirmed) return;

            this.busyKey = `plan-toggle-${plan.id}`;
            this.clearMessages();

            try {
                await adminHttp.patch(
                    this.planUpdateUrlTemplate.replace('__ID__', plan.id),
                    { is_active: next }
                );
                this.feedback = `Plan "${plan.name}" ${next ? 'activated' : 'deactivated'}.`;
                await this.loadPlans();
            } catch (error) {
                this.actionError = error.message || 'Unable to update plan status.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        // --- Invoices & Payments ---
        async loadInvoices(page = 1) {
            if (!this.invoicesEndpoint) return;
            this.invoicesLoading = true;
            this.invoicesError = '';

            try {
                const params = { page };
                if (String(this.invoiceFilters.q || '').trim() !== '') {
                    params.q = String(this.invoiceFilters.q).trim();
                }
                if (this.invoiceFilters.status) {
                    params.status = this.invoiceFilters.status;
                }

                const response = await adminHttp.get(this.invoicesEndpoint, { params });
                const paginated = response?.data || {};
                this.invoices = Array.isArray(paginated.data) ? paginated.data : [];
                this.invoicesMeta = {
                    current_page: Number(paginated.current_page || 1),
                    last_page: Number(paginated.last_page || 1),
                    total: Number(paginated.total ?? this.invoices.length),
                    from: Number(paginated.from || 0),
                    to: Number(paginated.to || 0),
                };
                this.invoicesLoaded = true;
            } catch (error) {
                this.invoicesError = error.message || 'Unable to load subscription invoices.';
                this.invoices = [];
            } finally {
                this.invoicesLoading = false;
            }
        },

        onInvoiceSearchInput() {
            if (this.invoiceSearchTimer) clearTimeout(this.invoiceSearchTimer);
            this.invoiceSearchTimer = setTimeout(() => {
                this.invoiceSearchTimer = null;
                this.loadInvoices(1);
            }, 250);
        },

        resetInvoiceFilters() {
            this.invoiceFilters = { q: '', status: '' };
            return this.loadInvoices(1);
        },

        openPayModal(invoice) {
            if (!this.canManagePayments || !invoice?.id) return;
            this.clearMessages();
            this.payingInvoice = invoice;
            this.payForm = {
                payment_method: invoice.payment_method || 'bank_transfer',
                payment_reference: invoice.payment_reference || '',
            };
            this.payModalOpen = true;
        },

        closePayModal() {
            this.payModalOpen = false;
            this.payingInvoice = null;
        },

        async submitMarkPaid() {
            if (!this.canManagePayments || !this.payingInvoice?.id || this.busyKey) return;

            const invoice = this.payingInvoice;
            const payload = {};
            if (this.payForm.payment_method) {
                payload.payment_method = this.payForm.payment_method;
            }
            if (String(this.payForm.payment_reference || '').trim() !== '') {
                payload.payment_reference = String(this.payForm.payment_reference).trim();
            }

            this.busyKey = `invoice-pay-${invoice.id}`;
            this.clearMessages();

            try {
                await adminHttp.patch(
                    this.invoicePayUrlTemplate.replace('__ID__', invoice.id),
                    payload
                );
                this.feedback = `Invoice ${invoice.invoice_number || `#${invoice.id}`} marked as paid.`;
                this.closePayModal();
                await this.loadInvoices(this.invoicesMeta.current_page || 1);
                await this.fetchPage(this.page);
            } catch (error) {
                this.actionError = error.message || 'Unable to mark invoice as paid.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminOrders(config = {}) {
    return {
        ...adminCollection(config),
        ...adminBulkMixin(config),
        detailUrlTemplate: config.detailUrlTemplate || '',
        canDispatch: Boolean(config.canDispatch ?? config.canAssign),
        canManagePayments: Boolean(config.canManagePayments),
        canRefundPayments: Boolean(config.canRefundPayments),
        assignUrlTemplate: config.assignUrlTemplate,
        offerUrlTemplate: config.offerUrlTemplate,
        paymentStatusUrlTemplate: config.paymentStatusUrlTemplate,
        refundUrlTemplate: config.refundUrlTemplate,
        partnersEndpoint: config.partnersEndpoint,
        partners: [],
        partnersLoading: false,
        partnersError: '',
        expandedOrders: {},
        orderActions: {},

        detailPageUrl(item) {
            if (!item?.id || !this.detailUrlTemplate) return '#';
            return this.detailUrlTemplate.replace('__ID__', item.id);
        },

        async afterInit() {
            if (this.canDispatch && this.partnersEndpoint) {
                await this.loadPartners();
            }
        },

        async loadPartners() {
            this.partnersLoading = true;
            this.partnersError = '';

            try {
                const response = await adminHttp.get(this.partnersEndpoint, {
                    params: {
                        verification_status: 'approved',
                        per_page: 100,
                    },
                });
                this.partners = Array.isArray(response?.data) ? response.data : [];
            } catch (error) {
                this.partnersError = error.message || 'Unable to load approved delivery partners.';
            } finally {
                this.partnersLoading = false;
            }
        },

        partnerLabel(partner) {
            const name = partner?.user?.name || `Partner #${partner?.id}`;
            const vehicle = partner?.vehicle_number ? ` • ${partner.vehicle_number}` : '';
            const availability = partner?.availability_status
                ? ` (${adminLabel(partner.availability_status)})`
                : '';
            return `${name}${vehicle}${availability}`;
        },

        toggleDetails(order) {
            const isOpen = !this.expandedOrders[order.id];
            this.expandedOrders = { ...this.expandedOrders, [order.id]: isOpen };

            if (isOpen && !this.orderActions[order.id]) {
                const refunds = {};
                (order.payments || []).forEach((payment) => {
                    refunds[payment.id] = {
                        amount: payment.amount ?? '',
                        reason: '',
                    };
                });

                this.orderActions = {
                    ...this.orderActions,
                    [order.id]: {
                        partner_id: '',
                        radius_km: '',
                        offer_expires_in_seconds: 60,
                        refunds,
                    },
                };
            }
        },

        async assignDelivery(order) {
            if (!this.canDispatch) return;
            const action = this.orderActions[order.id];
            if (!action?.partner_id) {
                this.reportLocalError('Select an approved delivery partner before assigning.');
                return;
            }

            await this.mutate(
                `assign-${order.id}`,
                'post',
                this.assignUrlTemplate.replace('__ID__', order.id),
                { delivery_partner_id: Number(action.partner_id) },
                `Delivery partner assigned to order ${order.order_number}.`,
                {
                    confirm: {
                        title: `Assign delivery for ${order.order_number}`,
                        message: 'The selected partner will be assigned immediately and competing offers cancelled.',
                        confirmLabel: 'Assign partner',
                    },
                }
            );
        },

        async offerDelivery(order) {
            if (!this.canDispatch) return;
            const action = this.orderActions[order.id];
            if (!action?.partner_id) {
                this.reportLocalError('Select an approved delivery partner before sending an offer.');
                return;
            }

            const payload = { delivery_partner_id: Number(action.partner_id) };
            if (action.offer_expires_in_seconds) {
                payload.expires_in_seconds = Number(action.offer_expires_in_seconds);
            }

            await this.mutate(
                `offer-${order.id}`,
                'post',
                this.offerUrlTemplate.replace('__ID__', order.id),
                payload,
                `Delivery offer sent for order ${order.order_number}.`,
                {
                    confirm: {
                        title: `Offer delivery for ${order.order_number}`,
                        message: 'Send a time-limited delivery offer to the selected partner?',
                        confirmLabel: 'Send offer',
                    },
                }
            );
        },

        async updatePaymentStatus(order, payment, status) {
            if (!this.canManagePayments) return;

            await this.mutate(
                `payment-${payment.id}`,
                'patch',
                this.paymentStatusUrlTemplate.replace('__ID__', payment.id),
                { status },
                `Payment #${payment.id} marked ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Update payment #${payment.id}`,
                        message: `Mark this payment as "${adminLabel(status)}" for order ${order.order_number}?`,
                        confirmLabel: `Mark ${adminLabel(status)}`,
                        danger: status === 'failed',
                    },
                }
            );
        },

        async createRefund(order, payment) {
            if (!this.canRefundPayments) return;
            const action = this.orderActions[order.id];
            const form = action?.refunds?.[payment.id];

            if (!form) return;
            if (!form.amount || Number(form.amount) <= 0) {
                this.reportLocalError('Enter a refund amount greater than zero.');
                return;
            }
            if (!String(form.reason || '').trim()) {
                this.reportLocalError('Enter a reason for the refund.');
                return;
            }

            const response = await this.mutate(
                `refund-${payment.id}`,
                'post',
                this.refundUrlTemplate.replace('__ID__', payment.id),
                {
                    amount: Number(form.amount),
                    reason: String(form.reason).trim(),
                },
                `Refund request created for payment #${payment.id}.`,
                {
                    confirm: {
                        title: `Create refund for payment #${payment.id}`,
                        message: `Create a pending refund of ${adminFormatMoney(form.amount)} for order ${order.order_number}?`,
                        confirmLabel: 'Create refund',
                    },
                    onSuccess: () => {
                        if (this.orderActions[order.id]?.refunds?.[payment.id]) {
                            this.orderActions[order.id].refunds[payment.id].reason = '';
                        }
                    },
                }
            );

            return response;
        },
    };
}

export function adminDashboard(config = {}) {
    return {
        endpoint: config.endpoint,
        loading: true,
        error: '',
        summary: null,
        generatedAt: null,

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.error = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.summary = response?.data || null;
                this.generatedAt = response?.meta?.generated_at || null;
            } catch (error) {
                this.error = error.message || 'Unable to load dashboard summary.';
            } finally {
                this.loading = false;
            }
        },

        isEmpty() {
            if (!this.summary) return false;
            const totals = [
                this.summary.users?.total,
                this.summary.restaurants?.total,
                this.summary.branches?.total,
                this.summary.orders?.total,
                this.summary.delivery_partners?.total,
            ].map((value) => Number(value || 0));

            return totals.every((value) => value === 0);
        },
    };
}

export function adminMenuModeration(config = {}) {
    const defaultStatus = config.defaultStatus || '';
    const initialFilters = {
        q: '',
        restaurant_profile_id: '',
        moderation_status: defaultStatus,
        menu_category_id: '',
        is_available: '',
        is_featured: '',
        date_from: '',
        date_to: '',
        sort: 'newest',
        ...(config.filters || {}),
    };

    return {
        ...adminCollection({ ...config, filters: initialFilters }),
        setStatusTemplate: config.setStatusTemplate,
        restaurantsEndpoint: config.restaurantsEndpoint || '',
        canModerate: Boolean(config.canModerate),
        defaultStatus,
        searching: false,
        searchTimer: null,
        restaurantSearchTimer: null,
        _requestSeq: 0,
        _abortController: null,
        counts: {
            all: 0,
            pending: 0,
            approved: 0,
            rejected: 0,
            suspended: 0,
        },
        categories: [],
        selectedRestaurant: null,
        restaurantSearch: '',
        restaurantDropdownOpen: false,
        restaurantOptions: [],
        restaurantLoading: false,
        reasons: {},

        // Detail drawer state
        detailOpen: false,
        selectedItem: null,

        // Reject / Suspend reason modal state
        reasonModalOpen: false,
        reasonTargetItem: null,
        reasonTargetStatus: 'rejected',
        reasonText: '',

        get hasActiveFilters() {
            return Boolean(
                String(this.filters.q || '').trim() !== '' ||
                String(this.filters.restaurant_profile_id || '').trim() !== '' ||
                String(this.filters.moderation_status || '').trim() !== '' ||
                String(this.filters.menu_category_id || '').trim() !== '' ||
                String(this.filters.is_available || '').trim() !== '' ||
                String(this.filters.is_featured || '').trim() !== '' ||
                String(this.filters.date_from || '').trim() !== '' ||
                String(this.filters.date_to || '').trim() !== '' ||
                (this.filters.sort && this.filters.sort !== 'newest')
            );
        },

        get isRestaurantEmpty() {
            return Boolean(
                this.selectedRestaurant &&
                Number(this.selectedRestaurant.menu_items_count ?? 0) === 0
            );
        },

        get activeFilterChips() {
            const chips = [];
            if (this.selectedRestaurant) {
                chips.push({ key: 'restaurant_profile_id', label: `Restaurant: ${this.selectedRestaurant.name}` });
            }
            if (this.filters.moderation_status) {
                chips.push({ key: 'moderation_status', label: `Status: ${adminLabel(this.filters.moderation_status)}` });
            }
            if (String(this.filters.q || '').trim() !== '') {
                chips.push({ key: 'q', label: `Search: "${String(this.filters.q).trim()}"` });
            }
            if (this.filters.menu_category_id) {
                const cat = this.categories.find((c) => String(c.id) === String(this.filters.menu_category_id));
                chips.push({ key: 'menu_category_id', label: `Category: ${cat?.name || '#' + this.filters.menu_category_id}` });
            }
            if (this.filters.is_available !== '') {
                chips.push({
                    key: 'is_available',
                    label: this.filters.is_available === '1' ? 'Available only' : 'Unavailable only',
                });
            }
            if (this.filters.is_featured !== '') {
                chips.push({
                    key: 'is_featured',
                    label: this.filters.is_featured === '1' ? 'Featured only' : 'Not featured',
                });
            }
            if (this.filters.date_from) {
                chips.push({ key: 'date_from', label: `From: ${this.filters.date_from}` });
            }
            if (this.filters.date_to) {
                chips.push({ key: 'date_to', label: `To: ${this.filters.date_to}` });
            }
            return chips;
        },

        removeFilterChip(key) {
            if (key === 'restaurant_profile_id') {
                return this.clearRestaurant();
            }
            this.filters[key] = '';
            return this.applyFilters();
        },

        onSearchInput() {
            if (this.searchTimer) clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => {
                this.searchTimer = null;
                this.applyFilters();
            }, 250);
        },

        setStatusFilter(status) {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
                this.searchTimer = null;
            }
            this.filters.moderation_status = status || '';
            return this.applyFilters();
        },

        applyFilters() {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
                this.searchTimer = null;
            }
            this.appliedFilters = { ...this.filters };
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        resetFilters() {
            if (this.searchTimer) {
                clearTimeout(this.searchTimer);
                this.searchTimer = null;
            }
            this.filters = {
                q: '',
                restaurant_profile_id: '',
                moderation_status: '',
                menu_category_id: '',
                is_available: '',
                is_featured: '',
                date_from: '',
                date_to: '',
                sort: 'newest',
            };
            this.appliedFilters = { ...this.filters };
            this.selectedRestaurant = null;
            this.restaurantSearch = '';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        async fetchPage(page = 1) {
            const seq = ++this._requestSeq;
            if (this._abortController) {
                this._abortController.abort();
            }
            const controller = new AbortController();
            this._abortController = controller;

            if (!this.loaded) {
                this.loading = true;
            }
            this.searching = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint, {
                    params: this.buildParams(page),
                    signal: controller.signal,
                });

                if (seq !== this._requestSeq) return;

                this.items = Array.isArray(response?.data) ? response.data : [];

                if (response?.counts && typeof response.counts === 'object') {
                    this.counts = {
                        all: Number(response.counts.all ?? 0),
                        pending: Number(response.counts.pending ?? 0),
                        approved: Number(response.counts.approved ?? 0),
                        rejected: Number(response.counts.rejected ?? 0),
                        suspended: Number(response.counts.suspended ?? 0),
                    };
                }

                if (Array.isArray(response?.categories)) {
                    this.categories = response.categories;
                }

                if (response?.selected_restaurant) {
                    this.selectedRestaurant = response.selected_restaurant;
                } else if (!this.appliedFilters.restaurant_profile_id) {
                    this.selectedRestaurant = null;
                }

                const rawMeta = response?.meta || {};
                const perPage = Number(rawMeta.per_page || this.perPage || DEFAULT_PER_PAGE);
                const total = Number(rawMeta.total ?? this.items.length);
                const lastPage = Number(
                    rawMeta.last_page || Math.max(1, Math.ceil(total / Math.max(perPage, 1)))
                );
                const currentPage = Number(rawMeta.current_page || page);
                const from = rawMeta.from ?? (total > 0 ? (currentPage - 1) * perPage + 1 : 0);
                const to = rawMeta.to ?? Math.min(total, currentPage * perPage);

                this.meta = {
                    current_page: currentPage,
                    per_page: perPage,
                    last_page: lastPage,
                    total,
                    from,
                    to,
                };
                this.page = currentPage;
                this.syncUrl();

                if (this.detailOpen && this.selectedItem?.id) {
                    const refreshed = this.items.find((i) => i.id === this.selectedItem.id);
                    if (refreshed) {
                        this.selectedItem = refreshed;
                    }
                }
            } catch (error) {
                if (error?.canceled || seq !== this._requestSeq) return;
                this.loadError = error.message || 'Unable to load menu items.';
                this.items = [];
            } finally {
                if (seq === this._requestSeq) {
                    this.loading = false;
                    this.searching = false;
                    this.loaded = true;
                    this._abortController = null;
                }
            }
        },

        goToPage(page) {
            if (this.searching) return null;
            const lastPage = Math.max(1, Number(this.meta.last_page || 1));
            const target = Math.min(Math.max(1, Number(page) || 1), lastPage);
            if (target === this.page) return null;
            return this.fetchPage(target);
        },

        // --- Searchable Restaurant Picker ---
        async openRestaurantDropdown() {
            this.restaurantDropdownOpen = true;
            if (this.restaurantOptions.length === 0) {
                await this.fetchRestaurantOptions();
            }
        },

        closeRestaurantDropdown() {
            this.restaurantDropdownOpen = false;
        },

        onRestaurantSearchInput() {
            this.restaurantDropdownOpen = true;
            if (this.restaurantSearchTimer) clearTimeout(this.restaurantSearchTimer);
            this.restaurantSearchTimer = setTimeout(() => {
                this.restaurantSearchTimer = null;
                this.fetchRestaurantOptions();
            }, 200);
        },

        async fetchRestaurantOptions() {
            if (!this.restaurantsEndpoint) return;
            this.restaurantLoading = true;
            try {
                const params = { limit: 25 };
                if (String(this.restaurantSearch || '').trim() !== '') {
                    params.q = String(this.restaurantSearch).trim();
                }
                const response = await adminHttp.get(this.restaurantsEndpoint, { params });
                this.restaurantOptions = Array.isArray(response?.data) ? response.data : [];
            } catch (error) {
                this.restaurantOptions = [];
            } finally {
                this.restaurantLoading = false;
            }
        },

        selectRestaurant(restaurant) {
            if (!restaurant?.id) return;
            this.selectedRestaurant = restaurant;
            this.filters.restaurant_profile_id = String(restaurant.id);
            this.filters.menu_category_id = '';
            this.restaurantSearch = restaurant.name || '';
            this.restaurantDropdownOpen = false;
            return this.applyFilters();
        },

        clearRestaurant() {
            this.selectedRestaurant = null;
            this.filters.restaurant_profile_id = '';
            this.filters.menu_category_id = '';
            this.restaurantSearch = '';
            this.restaurantDropdownOpen = false;
            return this.applyFilters();
        },

        // --- Detail Review Drawer ---
        openDetail(item) {
            if (!item) return;
            this.selectedItem = item;
            this.detailOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeDetail() {
            this.detailOpen = false;
            document.body.classList.remove('overflow-hidden');
        },

        // --- Moderation Actions ---
        openReasonModal(item, status) {
            if (!this.canModerate || !item?.id) return;
            this.clearMessages();
            this.reasonTargetItem = item;
            this.reasonTargetStatus = status;
            this.reasonText = item.moderation_reason || this.reasons[item.id] || '';
            this.reasonModalOpen = true;
        },

        closeReasonModal() {
            this.reasonModalOpen = false;
            this.reasonTargetItem = null;
            this.reasonText = '';
        },

        async submitReasonModeration() {
            if (!this.canModerate || !this.reasonTargetItem?.id) return;
            const reason = String(this.reasonText || '').trim();
            if (!reason) {
                this.reportLocalError('A moderation reason is required when rejecting or suspending a menu item.');
                return;
            }

            const item = this.reasonTargetItem;
            const status = this.reasonTargetStatus;
            const response = await this.mutate(
                `moderate-${item.id}`,
                'patch',
                this.setStatusTemplate.replace('__ID__', item.id),
                { status, reason },
                `Menu item "${item.name}" marked ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `${adminLabel(status)} "${item.name}"`,
                        message: `Set moderation status to "${adminLabel(status)}"? Customers will not be able to order this item.`,
                        confirmLabel: `Confirm ${adminLabel(status)}`,
                        danger: true,
                    },
                }
            );

            if (response) {
                if (this.selectedItem?.id === item.id && response.data) {
                    this.selectedItem = response.data;
                }
                this.closeReasonModal();
            }
        },

        async moderate(item, status) {
            if (!this.canModerate || !item?.id) return;

            if (['rejected', 'suspended'].includes(status)) {
                const inlineReason = String(this.reasons[item.id] || '').trim();
                if (!inlineReason) {
                    this.openReasonModal(item, status);
                    return;
                }
            }

            const reason = String(this.reasons[item.id] || '').trim();

            const response = await this.mutate(
                `moderate-${item.id}`,
                'patch',
                this.setStatusTemplate.replace('__ID__', item.id),
                status === 'approved' ? { status } : { status, reason },
                `Menu item "${item.name}" marked ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Moderate menu item: ${item.name}`,
                        message:
                            status === 'approved'
                                ? 'Approve this menu item so it can appear on the restaurant menu (and clear any prior moderation reason)?'
                                : `Set moderation status to "${adminLabel(status)}"?`,
                        confirmLabel: `Set ${adminLabel(status)}`,
                        danger: status !== 'approved',
                    },
                    onSuccess: () => {
                        this.reasons = { ...this.reasons, [item.id]: '' };
                    },
                }
            );

            if (response && this.selectedItem?.id === item.id && response.data) {
                this.selectedItem = response.data;
            }
        },
    };
}

export function adminRefunds(config = {}) {
    return {
        ...adminCollection(config),
        processUrlTemplate: config.processUrlTemplate,
        canProcess: Boolean(config.canProcess),
        executeModalOpen: false,
        executeForm: {
            id: null,
            execution_method: 'kbzpay',
            external_transaction_reference: '',
            admin_note: '',
            transfer_receipt: null,
        },
        openExecuteModal(item) {
            this.executeForm = {
                id: item.id,
                execution_method: item.destination_snapshot?.provider_code || (item.payment?.payment_method === 'cash_on_delivery' ? 'cash' : 'kbzpay'),
                external_transaction_reference: '',
                admin_note: '',
                transfer_receipt: null,
            };
            this.executeModalOpen = true;
        },
        async rejectRefund(item) {
            if (!this.canProcess) return;
            const decision = await window.adminConfirmWithReason({
                title: `Reject refund #${item.id}`,
                message: 'Provide a clear reason for rejecting this refund request.',
                confirmLabel: 'Reject Refund',
                danger: true,
                requireReason: true,
                reasonRequired: true,
            });
            if (!decision?.confirmed) return;

            await this.mutate(
                `refund-${item.id}`,
                'patch',
                this.processUrlTemplate.replace('__ID__', item.id),
                { status: 'rejected', reason: decision.reason },
                `Refund #${item.id} rejected.`
            );
        },
        async submitExecuteRefund() {
            if (!this.canProcess || !this.executeForm.id) return;
            const id = this.executeForm.id;
            this.busyKey = `refund-${id}`;
            this.feedback = '';
            this.error = '';

            try {
                const fd = new FormData();
                fd.append('_method', 'PATCH');
                fd.append('status', 'processed');
                if (this.executeForm.execution_method) fd.append('execution_method', this.executeForm.execution_method);
                if (this.executeForm.external_transaction_reference) fd.append('external_transaction_reference', this.executeForm.external_transaction_reference);
                if (this.executeForm.admin_note) fd.append('admin_note', this.executeForm.admin_note);
                if (this.executeForm.transfer_receipt) fd.append('transfer_receipt', this.executeForm.transfer_receipt);

                await window.axios.post(this.processUrlTemplate.replace('__ID__', id), fd, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                });

                this.executeModalOpen = false;
                this.feedback = `Refund #${id} confirmed as completed.`;
                await this.load(this.meta?.current_page || 1);
            } catch (error) {
                this.error = error?.response?.data?.message || 'Unable to complete refund.';
            } finally {
                this.busyKey = null;
            }
        },
        async processRefund(item, status) {
            if (!this.canProcess) return;

            await this.mutate(
                `refund-${item.id}`,
                'patch',
                this.processUrlTemplate.replace('__ID__', item.id),
                { status },
                `Refund #${item.id} marked ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Update refund #${item.id}`,
                        message: `Set refund status to "${adminLabel(status)}"?`,
                        confirmLabel: `Mark ${adminLabel(status)}`,
                        danger: ['rejected'].includes(status),
                    },
                }
            );
        },
    };
}

export function adminVouchers(config = {}) {
    const emptyCreateForm = () => ({
        code: '',
        name: '',
        discount_type: 'fixed',
        discount_value: '',
        minimum_order_amount: '',
        maximum_discount: '',
        usage_limit: '',
        per_user_limit: '1',
        claim_limit: '',
        per_customer_claim_limit: '1',
        allow_multiple_customers: true,
        requires_claim: false,
        funded_by: 'platform',
        starts_at: '',
        expires_at: '',
        is_active: true,
        restaurant_profile_id: '',
    });

    return {
        endpoint: config.endpoint,
        storeUrl: config.storeUrl,
        updateUrlTemplate: config.updateUrlTemplate,
        deleteUrlTemplate: config.deleteUrlTemplate,
        claimsUrlTemplate: config.claimsUrlTemplate || '',
        canManage: Boolean(config.canManage),
        items: [],
        analytics: null,
        loading: true,
        loaded: false,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        createOpen: false,
        createForm: emptyCreateForm(),
        editModalOpen: false,
        editingItem: null,
        editForm: null,

        // Claims & Usage report modal
        reportModalOpen: false,
        reportLoading: false,
        reportError: '',
        reportData: null,

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.items = Array.isArray(response?.data) ? response.data : [];
                this.analytics = response?.analytics || null;
            } catch (error) {
                this.loadError = error.message || 'Unable to load vouchers.';
                this.items = [];
            } finally {
                this.loading = false;
                this.loaded = true;
            }
        },

        resetMessages() {
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
        },

        buildCreatePayload() {
            const form = this.createForm;
            const allowMultiple = Boolean(form.allow_multiple_customers);
            const payload = {
                code: String(form.code || '').trim(),
                name: String(form.name || '').trim(),
                discount_type: form.discount_type,
                discount_value: Number(form.discount_value),
                funded_by: form.funded_by,
                is_active: Boolean(form.is_active),
                allow_multiple_customers: allowMultiple,
                requires_claim: Boolean(form.requires_claim),
                usage_limit: form.usage_limit === '' ? null : Number(form.usage_limit),
                per_user_limit: form.per_user_limit === '' ? null : Number(form.per_user_limit),
                claim_limit: !allowMultiple ? 1 : (form.claim_limit === '' ? null : Number(form.claim_limit)),
                per_customer_claim_limit: form.per_customer_claim_limit === '' ? null : Number(form.per_customer_claim_limit),
            };

            if (form.minimum_order_amount !== '') {
                payload.minimum_order_amount = Number(form.minimum_order_amount);
            }
            if (form.maximum_discount !== '') {
                payload.maximum_discount = Number(form.maximum_discount);
            }
            if (form.starts_at) payload.starts_at = form.starts_at;
            if (form.expires_at) payload.expires_at = form.expires_at;
            if (form.restaurant_profile_id !== '') {
                payload.restaurant_profile_id = Number(form.restaurant_profile_id);
            }

            return payload;
        },

        async createVoucher() {
            if (this.busyKey) return;

            this.busyKey = 'create-voucher';
            this.resetMessages();

            try {
                const response = await adminHttp.post(this.storeUrl, this.buildCreatePayload());
                this.feedback = `Voucher ${response?.data?.code || ''} created.`;
                this.createForm = emptyCreateForm();
                this.createOpen = false;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to create voucher.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        openEdit(item) {
            this.resetMessages();
            this.editingItem = item;
            this.editForm = {
                name: item.name || '',
                is_active: Boolean(item.is_active),
                is_revoked: Boolean(item.is_revoked),
                usage_limit: item.usage_limit ?? '',
                per_user_limit: item.per_user_limit ?? '',
                claim_limit: item.claim_limit ?? '',
                per_customer_claim_limit: item.per_customer_claim_limit ?? '',
                allow_multiple_customers: Boolean(item.allow_multiple_customers),
                requires_claim: Boolean(item.requires_claim),
                expires_at: item.expires_at ? String(item.expires_at).slice(0, 16) : '',
            };
            this.editModalOpen = true;
        },

        closeEdit() {
            this.editModalOpen = false;
            this.editingItem = null;
            this.editForm = null;
        },

        async saveEdit() {
            if (!this.canManage || this.busyKey || !this.editingItem || !this.editForm) return;
            const item = this.editingItem;
            const form = this.editForm;
            const allowMultiple = Boolean(form.allow_multiple_customers);

            const payload = {
                name: String(form.name || '').trim(),
                is_active: Boolean(form.is_active),
                is_revoked: Boolean(form.is_revoked),
                usage_limit: form.usage_limit === '' ? null : Number(form.usage_limit),
                per_user_limit: form.per_user_limit === '' ? null : Number(form.per_user_limit),
                claim_limit: !allowMultiple ? 1 : (form.claim_limit === '' ? null : Number(form.claim_limit)),
                per_customer_claim_limit: form.per_customer_claim_limit === '' ? null : Number(form.per_customer_claim_limit),
                allow_multiple_customers: allowMultiple,
                requires_claim: Boolean(form.requires_claim),
                expires_at: form.expires_at ? form.expires_at : null,
            };

            this.busyKey = `voucher-${item.id}`;
            this.resetMessages();

            try {
                await adminHttp.patch(this.updateUrlTemplate.replace('__ID__', item.id), payload);
                this.feedback = `Voucher ${item.code} updated.`;
                this.closeEdit();
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to update voucher.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async openReport(item) {
            if (!item?.id || !this.claimsUrlTemplate) return;
            this.reportModalOpen = true;
            this.reportLoading = true;
            this.reportError = '';
            this.reportData = null;

            try {
                const res = await adminHttp.get(this.claimsUrlTemplate.replace('__ID__', item.id));
                this.reportData = res?.data || null;
            } catch (error) {
                this.reportError = error.message || 'Unable to load voucher claim & usage report.';
            } finally {
                this.reportLoading = false;
            }
        },

        closeReport() {
            this.reportModalOpen = false;
            this.reportData = null;
            this.reportError = '';
        },

        async deactivateVoucher(item) {
            if (!this.canManage || this.busyKey) return;

            const confirmed = await window.adminConfirm({
                title: `Deactivate voucher ${item.code}`,
                message: 'The voucher will stop being usable. This cannot be undone from this screen.',
                confirmLabel: 'Deactivate voucher',
                danger: true,
            });

            if (!confirmed) return;

            this.busyKey = `voucher-${item.id}`;
            this.resetMessages();

            try {
                await adminHttp.delete(this.deleteUrlTemplate.replace('__ID__', item.id));
                this.feedback = `Voucher ${item.code} deactivated.`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to deactivate voucher.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminRoles(config = {}) {
    return {
        endpoint: config.endpoint,
        storeUrl: config.storeUrl || '',
        syncUrlTemplate: config.syncUrlTemplate,
        roles: [],
        modules: [],
        selectedRoleId: null,
        selectedPermissionIds: [],
        createOpen: false,
        newRole: { name: '', description: '', grant_admin_access: true },
        loading: true,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.roles = Array.isArray(response?.roles) ? response.roles : [];
                this.modules = Array.isArray(response?.modules) ? response.modules : [];

                if (this.selectedRoleId) {
                    const role = this.roles.find((item) => item.id === this.selectedRoleId);
                    this.selectedPermissionIds = role
                        ? (role.permissions || []).map((permission) => permission.id)
                        : [];
                } else if (this.roles.length > 0) {
                    this.selectRole(this.roles[0].id);
                }
            } catch (error) {
                this.loadError = error.message || 'Unable to load roles and permissions.';
            } finally {
                this.loading = false;
            }
        },

        selectedRole() {
            return this.roles.find((role) => role.id === this.selectedRoleId) || null;
        },

        selectRole(roleId) {
            const role = this.roles.find((item) => item.id === roleId);
            this.selectedRoleId = roleId;
            this.selectedPermissionIds = role
                ? (role.permissions || []).map((permission) => permission.id)
                : [];
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
        },

        isPermissionSelected(permissionId) {
            return this.selectedPermissionIds.includes(permissionId);
        },

        togglePermission(permissionId, checked) {
            if (checked) {
                if (!this.isPermissionSelected(permissionId)) {
                    this.selectedPermissionIds = [...this.selectedPermissionIds, permissionId];
                }
            } else {
                this.selectedPermissionIds = this.selectedPermissionIds.filter(
                    (id) => id !== permissionId
                );
            }
        },

        async createRole() {
            if (!this.storeUrl || this.busyKey) return;
            this.busyKey = 'create-role';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                const response = await adminHttp.post(this.storeUrl, this.newRole);
                const created = response?.data;
                this.newRole = { name: '', description: '', grant_admin_access: true };
                this.createOpen = false;
                await this.load();
                if (created?.id) {
                    this.selectRole(created.id);
                }
                this.feedback = 'Staff role created. Select its module permissions and save.';
            } catch (error) {
                this.actionError = error.message || 'Unable to create role.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async savePermissions() {
            if (!this.selectedRoleId || this.busyKey) return;

            const role = this.selectedRole();
            const confirmed = await window.adminConfirm({
                title: `Update permissions for ${role?.name || 'role'}`,
                message: 'This replaces the role permission set immediately. Users with this role are affected right away.',
                confirmLabel: 'Save permissions',
                danger: true,
            });

            if (!confirmed) return;

            this.busyKey = `role-${this.selectedRoleId}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                await adminHttp.put(
                    this.syncUrlTemplate.replace('__ID__', this.selectedRoleId),
                    { permission_ids: this.selectedPermissionIds }
                );
                this.feedback = `Permissions updated for ${role?.name || 'role'}.`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to update role permissions.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminSettings(config = {}) {
    return {
        endpoint: config.endpoint,
        logoEndpoint: config.logoEndpoint,
        items: [],
        drafts: {},
        loading: true,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        logoFile: null,
        logoBusy: false,

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.items = Array.isArray(response?.data) ? response.data : [];

                const drafts = {};
                this.items.forEach((item) => {
                    if (item.type === 'json') {
                        const value = item.value && typeof item.value === 'object'
                            ? item.value
                            : {};
                        drafts[item.key] = {
                            facebook: value.facebook || '',
                            instagram: value.instagram || '',
                            tiktok: value.tiktok || '',
                        };
                    } else if (item.key === 'social_links') {
                        drafts[item.key] = { facebook: '', instagram: '', tiktok: '' };
                    } else {
                        drafts[item.key] = item.value ?? '';
                    }
                });
                this.drafts = drafts;
            } catch (error) {
                this.loadError = error.message || 'Unable to load site settings.';
            } finally {
                this.loading = false;
            }
        },

        resetMessages() {
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
        },

        async saveSetting(item) {
            if (this.busyKey) return;

            let value = this.drafts[item.key];

            if (item.key === 'social_links') {
                const draft = value || {};
                value = {
                    facebook: draft.facebook || null,
                    instagram: draft.instagram || null,
                    tiktok: draft.tiktok || null,
                };
            }

            this.busyKey = `setting-${item.key}`;
            this.resetMessages();

            try {
                await adminHttp.put(config.upsertUrl, { key: item.key, value });
                this.feedback = `Saved "${item.key}".`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || `Unable to save "${item.key}".`;
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        onLogoChange(event) {
            this.logoFile = event.target.files?.[0] || null;
        },

        async uploadLogo() {
            if (this.logoBusy) return;
            if (!this.logoFile) {
                this.resetMessages();
                this.actionError = 'Choose a logo image file before uploading.';
                return;
            }

            this.logoBusy = true;
            this.resetMessages();

            try {
                const formData = new FormData();
                formData.append('logo', this.logoFile);

                await adminHttp.post(this.logoEndpoint, formData);
                this.feedback = 'Site logo uploaded.';
                this.logoFile = null;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to upload site logo.';
                this.actionErrors = error.errors || {};
            } finally {
                this.logoBusy = false;
            }
        },
    };
}

export function adminAuditLogs(config = {}) {
    return {
        ...adminCollection(config),
        prettyJson: adminPrettyJson,
    };
}

export function adminServiceZones(config = {}) {
    const mapCfg = config.mapConfig || {};
    const defaultCenter = [
        Number(mapCfg.defaultLat ?? 16.805),
        Number(mapCfg.defaultLng ?? 96.15),
    ];
    const defaultZoom = Number(mapCfg.defaultZoom ?? 13);

    const emptyZoneForm = () => ({
        name: '',
        base_delivery_fee: '',
        is_active: true,
    });

    const cloneState = (state) => JSON.parse(JSON.stringify(state));

    return {
        endpoint: config.endpoint,
        storeUrl: config.storeUrl,
        updateUrlTemplate: config.updateUrlTemplate,
        statusUrlTemplate: config.statusUrlTemplate,
        deleteUrlTemplate: config.deleteUrlTemplate,
        feeStoreUrlTemplate: config.feeStoreUrlTemplate,
        feeUpdateUrlTemplate: config.feeUpdateUrlTemplate,
        feeStatusUrlTemplate: config.feeStatusUrlTemplate,
        feeDeleteUrlTemplate: config.feeDeleteUrlTemplate,
        canManage: Boolean(config.canManage),
        mapConfig: {
            defaultCenter,
            defaultZoom,
            tileUrl: mapCfg.tileUrl || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            tileAttribution: mapCfg.tileAttribution || '&copy; OpenStreetMap contributors',
            geocodeUrl: mapCfg.geocodeUrl || '/location/geocode/search',
        },
        zones: [],
        zoneSearch: '',
        zoneMeta: { current_page: 1, last_page: 1, total: 0 },
        loading: true,
        loaded: false,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,

        // Unified visual Create / Edit Zone Modal state
        editorOpen: false,
        editingZoneId: null,
        zoneForm: emptyZoneForm(),
        boundaryState: createEmptyBoundaryState(defaultCenter),
        boundaryHistory: [],
        rectFirstCorner: null,
        boundaryError: '',
        tileWarning: '',
        advancedOpen: false,
        importJsonText: '',
        importJsonError: '',
        copyFeedback: '',

        // Location search state inside editor
        locationQuery: '',
        locationResults: [],
        locationSearching: false,
        locationSearchTimer: null,

        // Internal Leaflet controller (non-reactive ref)
        _mapCtrl: null,

        // Fee rule forms
        feeEditForms: {},
        newFeeForms: {},

        async init() {
            await this.load();
        },

        async load(page = 1) {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint, { params: { q: this.zoneSearch || undefined, page, per_page: 20 } });
                this.zones = Array.isArray(response?.data) ? response.data : [];
                this.zoneMeta = response?.meta || { current_page: 1, last_page: 1, total: this.zones.length };
                if (this._mapCtrl && this.editorOpen) {
                    this._mapCtrl.renderExistingZones(this.zones, this.editingZoneId);
                }
            } catch (error) {
                this.loadError = error.message || 'Unable to load service zones.';
                this.zones = [];
            } finally {
                this.loading = false;
                this.loaded = true;
            }
        },

        searchZones() { return this.load(1); },

        resetMessages() {
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            this.boundaryError = '';
            this.importJsonError = '';
        },

        get boundarySummary() {
            return formatBoundarySummary(this.boundaryState);
        },

        get boundaryValidation() {
            return validateBoundaryState(this.boundaryState);
        },

        get overlappingZones() {
            return detectOverlappingZones(this.boundaryState, this.zones, this.editingZoneId);
        },

        get advancedJsonPreview() {
            const serialized = serializeBoundaryState(this.boundaryState);
            if (!serialized.ok) {
                return '// Boundary incomplete: ' + serialized.error;
            }
            return JSON.stringify(serialized.payload, null, 2);
        },

        zoneSummary(zone) {
            if (!zone?.boundary) return '—';
            const parsed = parseStoredBoundary(zone.boundary, defaultCenter);
            return formatBoundarySummary(parsed);
        },

        pushHistory() {
            this.boundaryHistory = [
                ...this.boundaryHistory.slice(-24),
                cloneState(this.boundaryState),
            ];
        },

        undoBoundary() {
            if (this.boundaryHistory.length === 0) return;
            const prev = this.boundaryHistory[this.boundaryHistory.length - 1];
            this.boundaryHistory = this.boundaryHistory.slice(0, -1);
            this.boundaryState = prev;
            this.rectFirstCorner = null;
            this.boundaryError = '';
            this.syncMapShape();
        },

        clearBoundary() {
            this.pushHistory();
            const currentType = this.boundaryState.type;
            this.boundaryState = {
                ...createEmptyBoundaryState(defaultCenter),
                type: currentType,
            };
            if (currentType === 'circle') {
                this.boundaryState.circle = { lat: '', lng: '', radiusKm: 5 };
            }
            this.rectFirstCorner = null;
            this.boundaryError = '';
            this.syncMapShape();
        },

        setBoundaryType(type) {
            if (!['polygon', 'circle', 'rectangle'].includes(type)) return;
            if (this.boundaryState.type === type) return;
            this.pushHistory();
            this.boundaryState.type = type;
            this.rectFirstCorner = null;
            this.boundaryError = '';

            if (type === 'circle' && (this.boundaryState.circle.lat === '' || this.boundaryState.circle.lng === '')) {
                const c = this._mapCtrl?.map?.getCenter();
                this.boundaryState.circle = {
                    lat: c ? Number(c.lat.toFixed(6)) : defaultCenter[0],
                    lng: c ? Number(c.lng.toFixed(6)) : defaultCenter[1],
                    radiusKm: Number(this.boundaryState.circle.radiusKm) > 0 ? Number(this.boundaryState.circle.radiusKm) : 5,
                };
            }

            this.syncMapShape();
        },

        useCurrentMapBoundsForRect() {
            if (!this._mapCtrl) return;
            this.pushHistory();
            const bounds = this._mapCtrl.getCurrentBounds();
            const latPad = (bounds.maxLat - bounds.minLat) * 0.15;
            const lngPad = (bounds.maxLng - bounds.minLng) * 0.15;
            this.boundaryState.type = 'rectangle';
            this.boundaryState.rect = {
                minLat: Number((bounds.minLat + latPad).toFixed(6)),
                maxLat: Number((bounds.maxLat - latPad).toFixed(6)),
                minLng: Number((bounds.minLng + lngPad).toFixed(6)),
                maxLng: Number((bounds.maxLng - lngPad).toFixed(6)),
            };
            this.rectFirstCorner = null;
            this.boundaryError = '';
            this.syncMapShape();
        },

        removePolygonVertex(index) {
            if (!Array.isArray(this.boundaryState.vertices)) return;
            this.pushHistory();
            this.boundaryState.vertices = this.boundaryState.vertices.filter((_, idx) => idx !== index);
            this.boundaryError = '';
            this.syncMapShape();
        },

        onBoundaryFieldInput() {
            this.boundaryError = '';
            this.syncMapShape();
        },

        syncMapShape() {
            if (!this._mapCtrl) return;
            this._mapCtrl.renderActiveShape(this.boundaryState, {
                rectFirstCorner: this.rectFirstCorner,
                onMoveVertex: (idx, lat, lng) => {
                    this.pushHistory();
                    const next = [...this.boundaryState.vertices];
                    next[idx] = [lat, lng];
                    this.boundaryState.vertices = next;
                    this.boundaryError = '';
                    this.syncMapShape();
                },
                onRemoveVertex: (idx) => {
                    this.removePolygonVertex(idx);
                },
                onMoveCircleCenter: (lat, lng) => {
                    this.pushHistory();
                    this.boundaryState.circle = {
                        ...this.boundaryState.circle,
                        lat,
                        lng,
                    };
                    this.boundaryError = '';
                    this.syncMapShape();
                },
                onDragRectCorner: (corner, lat, lng) => {
                    this.pushHistory();
                    const r = this.boundaryState.rect;
                    const otherLat = corner === 'sw' ? Number(r.maxLat) : Number(r.minLat);
                    const otherLng = corner === 'sw' ? Number(r.maxLng) : Number(r.minLng);
                    this.boundaryState.rect = {
                        minLat: Math.min(lat, otherLat),
                        maxLat: Math.max(lat, otherLat),
                        minLng: Math.min(lng, otherLng),
                        maxLng: Math.max(lng, otherLng),
                    };
                    this.boundaryError = '';
                    this.syncMapShape();
                },
            });
        },

        handleMapClick(lat, lng) {
            this.boundaryError = '';

            if (this.boundaryState.type === 'polygon') {
                this.pushHistory();
                this.boundaryState.vertices = [...(this.boundaryState.vertices || []), [lat, lng]];
                this.syncMapShape();
                return;
            }

            if (this.boundaryState.type === 'circle') {
                this.pushHistory();
                this.boundaryState.circle = {
                    ...this.boundaryState.circle,
                    lat,
                    lng,
                    radiusKm: Number(this.boundaryState.circle.radiusKm) > 0 ? Number(this.boundaryState.circle.radiusKm) : 5,
                };
                this.syncMapShape();
                return;
            }

            if (this.boundaryState.type === 'rectangle') {
                if (!this.rectFirstCorner) {
                    this.rectFirstCorner = [lat, lng];
                    this.syncMapShape();
                } else {
                    this.pushHistory();
                    const [lat1, lng1] = this.rectFirstCorner;
                    this.boundaryState.rect = {
                        minLat: Math.min(lat1, lat),
                        maxLat: Math.max(lat1, lat),
                        minLng: Math.min(lng1, lng),
                        maxLng: Math.max(lng1, lng),
                    };
                    this.rectFirstCorner = null;
                    this.syncMapShape();
                }
            }
        },

        mountMap(containerEl) {
            if (!containerEl) return;
            if (this._mapCtrl) {
                this._mapCtrl.destroy();
                this._mapCtrl = null;
            }

            this.tileWarning = '';
            this._mapCtrl = createServiceZoneMapController({
                container: containerEl,
                tileUrl: this.mapConfig.tileUrl,
                tileAttribution: this.mapConfig.tileAttribution,
                defaultCenter: this.mapConfig.defaultCenter,
                defaultZoom: this.mapConfig.defaultZoom,
                onMapClick: (lat, lng) => this.handleMapClick(lat, lng),
                onTileError: (message) => {
                    this.tileWarning = message;
                },
            });

            this._mapCtrl.renderExistingZones(this.zones, this.editingZoneId);
            this.syncMapShape();
            this._mapCtrl.fitToState(this.boundaryState);
            this._mapCtrl.invalidateSize();
        },

        openCreate() {
            if (!this.canManage) return;
            this.resetMessages();
            this.editingZoneId = null;
            this.zoneForm = emptyZoneForm();
            this.boundaryState = createEmptyBoundaryState(defaultCenter);
            this.boundaryHistory = [];
            this.rectFirstCorner = null;
            this.advancedOpen = false;
            this.importJsonText = '';
            this.locationQuery = '';
            this.locationResults = [];
            this.editorOpen = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.mountMap(this.$refs.zoneBoundaryMap));
        },

        openEdit(zone) {
            if (!this.canManage || !zone?.id) return;
            this.resetMessages();
            this.editingZoneId = zone.id;
            this.zoneForm = {
                name: zone.name || '',
                base_delivery_fee: zone.base_delivery_fee ?? '',
                is_active: Boolean(zone.is_active),
            };
            this.boundaryState = parseStoredBoundary(zone.boundary, defaultCenter);
            this.boundaryHistory = [];
            this.rectFirstCorner = null;
            this.advancedOpen = false;
            this.importJsonText = '';
            this.locationQuery = '';
            this.locationResults = [];
            this.editorOpen = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.mountMap(this.$refs.zoneBoundaryMap));
        },

        closeEditor() {
            this.editorOpen = false;
            this.editingZoneId = null;
            this.rectFirstCorner = null;
            this.locationResults = [];
            document.body.classList.remove('overflow-hidden');
            if (this._mapCtrl) {
                this._mapCtrl.destroy();
                this._mapCtrl = null;
            }
        },

        onLocationSearchInput() {
            if (this.locationSearchTimer) clearTimeout(this.locationSearchTimer);
            const q = String(this.locationQuery || '').trim();
            if (q.length < 2) {
                this.locationResults = [];
                return;
            }
            this.locationSearchTimer = setTimeout(async () => {
                this.locationSearching = true;
                try {
                    const res = await adminHttp.get(this.mapConfig.geocodeUrl, { params: { q } });
                    this.locationResults = Array.isArray(res?.data) ? res.data : [];
                } catch (error) {
                    this.locationResults = [];
                } finally {
                    this.locationSearching = false;
                }
            }, 350);
        },

        selectLocationResult(item) {
            if (!item || !this._mapCtrl) return;
            this._mapCtrl.panTo(item.latitude, item.longitude, 14);
            this.locationQuery = item.display_name || item.name || this.locationQuery;
            this.locationResults = [];
        },

        importAdvancedJson() {
            this.importJsonError = '';
            const raw = String(this.importJsonText || '').trim();
            if (!raw) {
                this.importJsonError = 'Paste valid boundary JSON before importing.';
                return;
            }
            try {
                const parsedJson = JSON.parse(raw);
                const nextState = parseStoredBoundary(parsedJson, defaultCenter);
                const check = validateBoundaryState(nextState);
                if (!check.valid) {
                    this.importJsonError = check.error;
                    return;
                }
                this.pushHistory();
                this.boundaryState = nextState;
                this.rectFirstCorner = null;
                this.boundaryError = '';
                this.importJsonText = '';
                this.syncMapShape();
                this._mapCtrl?.fitToState(this.boundaryState);
            } catch (error) {
                this.importJsonError = 'Invalid JSON syntax. Please check the JSON format.';
            }
        },

        async copyAdvancedJson() {
            const text = this.advancedJsonPreview;
            try {
                await navigator.clipboard.writeText(text);
                this.copyFeedback = 'Copied!';
                setTimeout(() => { this.copyFeedback = ''; }, 2000);
            } catch (error) {
                this.copyFeedback = 'Copy failed';
                setTimeout(() => { this.copyFeedback = ''; }, 2000);
            }
        },

        async run(key, method, url, payload, successMessage) {
            if (this.busyKey) return null;

            this.busyKey = key;
            this.resetMessages();

            try {
                const response = await adminHttp.request(method, url, { data: payload });
                this.feedback = successMessage || response?.message || 'Saved.';
                await this.load();
                return response;
            } catch (error) {
                this.actionError = error.message || 'The request failed.';
                this.actionErrors = error.errors || {};
                return null;
            } finally {
                this.busyKey = null;
            }
        },

        async saveZone() {
            if (!this.canManage) return;

            const serialized = serializeBoundaryState(this.boundaryState);
            if (!serialized.ok) {
                this.boundaryError = serialized.error;
                return;
            }

            const isEditing = Boolean(this.editingZoneId);
            const name = String(this.zoneForm.name || '').trim();
            const payload = {
                name,
                boundary: serialized.payload,
                base_delivery_fee: Number(this.zoneForm.base_delivery_fee),
                is_active: Boolean(this.zoneForm.is_active),
            };

            const url = isEditing
                ? this.updateUrlTemplate.replace('__ID__', this.editingZoneId)
                : this.storeUrl;
            const method = isEditing ? 'patch' : 'post';

            const response = await this.run(
                isEditing ? `zone-${this.editingZoneId}` : 'create-zone',
                method,
                url,
                payload,
                isEditing ? `Service zone "${name}" updated.` : `Service zone "${name}" created.`
            );

            if (response) {
                this.closeEditor();
            }
        },

        async toggleZone(zone) {
            if (!this.canManage) return;
            const next = !zone.is_active;

            const confirmed = await window.adminConfirm({
                title: `${next ? 'Activate' : 'Deactivate'} service zone "${zone.name}"`,
                message: next
                    ? 'Activating this zone makes it available for delivery fee calculations.'
                    : 'Deactivating this zone removes it from active delivery coverage.',
                confirmLabel: next ? 'Activate zone' : 'Deactivate zone',
                danger: !next,
            });

            if (!confirmed) return;

            await this.run(
                `zone-status-${zone.id}`,
                'patch',
                this.statusUrlTemplate.replace('__ID__', zone.id),
                { is_active: next },
                `Service zone "${zone.name}" ${next ? 'activated' : 'deactivated'}.`
            );
        },

        async deleteZone(zone) {
            if (!this.canManage) return;

            const confirmed = await window.adminConfirm({
                title: `Delete service zone "${zone.name}"`,
                message: 'Zones with delivery fee rules must have those rules removed before deletion.',
                confirmLabel: 'Delete zone',
                danger: true,
            });

            if (!confirmed) return;

            await this.run(
                `zone-delete-${zone.id}`,
                'delete',
                this.deleteUrlTemplate.replace('__ID__', zone.id),
                undefined,
                `Service zone "${zone.name}" deleted.`
            );
        },

        ensureNewFeeForm(zoneId) {
            if (!this.newFeeForms[zoneId]) {
                this.newFeeForms = {
                    ...this.newFeeForms,
                    [zoneId]: {
                        minimum_distance_km: '',
                        maximum_distance_km: '',
                        fee: '',
                        is_active: true,
                    },
                };
            }
            return this.newFeeForms[zoneId];
        },

        openFeeEdit(rule) {
            this.resetMessages();
            this.feeEditForms = {
                ...this.feeEditForms,
                [rule.id]: {
                    minimum_distance_km: rule.minimum_distance_km ?? '',
                    maximum_distance_km: rule.maximum_distance_km ?? '',
                    fee: rule.fee ?? '',
                    is_active: Boolean(rule.is_active),
                },
            };
        },

        closeFeeEdit(rule) {
            this.feeEditForms = { ...this.feeEditForms, [rule.id]: null };
        },

        async createFeeRule(zone) {
            if (!this.canManage) return;
            const form = this.ensureNewFeeForm(zone.id);

            const payload = {
                minimum_distance_km: Number(form.minimum_distance_km),
                fee: Number(form.fee),
                is_active: Boolean(form.is_active),
            };
            if (form.maximum_distance_km !== '') {
                payload.maximum_distance_km = Number(form.maximum_distance_km);
            }

            const response = await this.run(
                `fee-create-${zone.id}`,
                'post',
                this.feeStoreUrlTemplate
                    .replace('__ZONE__', zone.id)
                    .replace('__ID__', zone.id),
                payload,
                `Delivery fee rule added to "${zone.name}".`
            );

            if (response) {
                this.newFeeForms = {
                    ...this.newFeeForms,
                    [zone.id]: {
                        minimum_distance_km: '',
                        maximum_distance_km: '',
                        fee: '',
                        is_active: true,
                    },
                };
            }
        },

        async updateFeeRule(zone, rule) {
            if (!this.canManage) return;
            const form = this.feeEditForms[rule.id];
            if (!form) return;

            const payload = {
                minimum_distance_km: Number(form.minimum_distance_km),
                maximum_distance_km:
                    form.maximum_distance_km === '' ? null : Number(form.maximum_distance_km),
                fee: Number(form.fee),
                is_active: Boolean(form.is_active),
            };

            const response = await this.run(
                `fee-${rule.id}`,
                'patch',
                this.feeUpdateUrlTemplate
                    .replace('__ZONE__', zone.id)
                    .replace('__RULE__', rule.id),
                payload,
                'Delivery fee rule updated.'
            );

            if (response) {
                this.closeFeeEdit(rule);
            }
        },

        async toggleFeeRule(zone, rule) {
            if (!this.canManage) return;
            const next = !rule.is_active;

            const confirmed = await window.adminConfirm({
                title: `${next ? 'Activate' : 'Deactivate'} fee rule`,
                message: `Set this fee rule for "${zone.name}" to ${next ? 'active' : 'inactive'}?`,
                confirmLabel: next ? 'Activate rule' : 'Deactivate rule',
                danger: !next,
            });

            if (!confirmed) return;

            await this.run(
                `fee-status-${rule.id}`,
                'patch',
                this.feeStatusUrlTemplate
                    .replace('__ZONE__', zone.id)
                    .replace('__RULE__', rule.id),
                { is_active: next },
                `Fee rule ${next ? 'activated' : 'deactivated'}.`
            );
        },

        async deleteFeeRule(zone, rule) {
            if (!this.canManage) return;

            const confirmed = await window.adminConfirm({
                title: 'Delete delivery fee rule',
                message: `Remove this fee rule from "${zone.name}"?`,
                confirmLabel: 'Delete rule',
                danger: true,
            });

            if (!confirmed) return;

            await this.run(
                `fee-delete-${rule.id}`,
                'delete',
                this.feeDeleteUrlTemplate
                    .replace('__ZONE__', zone.id)
                    .replace('__RULE__', rule.id),
                undefined,
                'Delivery fee rule deleted.'
            );
        },
    };
}

export function adminSettlements(config = {}) {
    return {
        ...adminCollection(config),
        canManage: Boolean(config.canManage),
        storeUrl: config.storeUrl,
        previewUrl: config.previewUrl || '',
        recipientsUrl: config.recipientsUrl || '',
        payoutAccountsUrlTemplate: config.payoutAccountsUrlTemplate || '',
        processUrlTemplate: config.processUrlTemplate,
        createOpen: false,
        payoutModalOpen: false,
        payoutAccounts: [],
        payoutAccountsLoading: false,
        payoutForm: {
            id: null,
            reference: '',
            amount: 0,
            payout_account_id: '',
            external_transaction_reference: '',
            transfer_receipt: null,
        },
        recipientQuery: '',
        recipientResults: [],
        recipientSearching: false,
        selectedRecipient: null,
        previewLoading: false,
        previewData: null,
        createForm: {
            recipient_type: 'restaurant',
            restaurant_profile_id: '',
            delivery_partner_id: '',
            settlement_type: 'restaurant_payout',
            amount: '',
            financial_transaction_ids: '',
        },

        openCreate() {
            this.clearMessages();
            this.createOpen = !this.createOpen;
            if (!this.createOpen) this.resetRecipient();
        },

        onRecipientTypeChange() {
            if (this.createForm.recipient_type === 'restaurant') {
                this.createForm.settlement_type = 'restaurant_payout';
                this.createForm.delivery_partner_id = '';
            } else {
                if (this.createForm.settlement_type === 'restaurant_payout') {
                    this.createForm.settlement_type = 'biker_payout';
                }
                this.createForm.restaurant_profile_id = '';
            }
            this.resetRecipient();
        },

        resetRecipient() {
            this.recipientQuery = '';
            this.recipientResults = [];
            this.selectedRecipient = null;
            this.previewData = null;
            this.createForm.amount = '';
        },

        onRecipientQueryChanged() {
            this.selectedRecipient = null;
            this.previewData = null;
            this.createForm.restaurant_profile_id = '';
            this.createForm.delivery_partner_id = '';
            this.searchRecipients();
        },

        async searchRecipients() {
            if (!this.recipientsUrl) return;
            this.recipientSearching = true;
            try {
                const response = await adminHttp.get(this.recipientsUrl, { params: { type: this.createForm.recipient_type, q: this.recipientQuery } });
                this.recipientResults = response?.data || [];
            } catch (error) {
                this.actionError = error.message || 'Unable to find recipients.';
            } finally {
                this.recipientSearching = false;
            }
        },

        async selectRecipient(recipient) {
            this.selectedRecipient = recipient;
            this.recipientQuery = recipient.label;
            this.recipientResults = [];
            if (this.createForm.recipient_type === 'restaurant') this.createForm.restaurant_profile_id = recipient.id;
            else this.createForm.delivery_partner_id = recipient.id;

            if (!this.previewUrl) return;
            this.previewLoading = true;
            this.previewData = null;
            try {
                const res = await adminHttp.get(this.previewUrl, {
                    params: {
                        recipient_type: this.createForm.recipient_type,
                        recipient_id: recipient.id,
                    },
                });
                this.previewData = res?.data || null;
                if (this.previewData && Number(this.previewData.net_payable) > 0) {
                    this.createForm.amount = String(this.previewData.net_payable);
                } else {
                    this.createForm.amount = '';
                }
            } catch (error) {
                this.actionError = error.message || 'Unable to calculate settlement preview.';
            } finally {
                this.previewLoading = false;
            }
        },

        async createSettlement() {
            if (!this.canManage || this.busyKey) return;
            const form = this.createForm;
            if (!this.selectedRecipient) {
                this.reportLocalError('Search for and select a settlement recipient.');
                return;
            }
            const payload = {
                settlement_type: form.settlement_type,
                amount: Number(form.amount),
            };

            if (form.recipient_type === 'restaurant') {
                payload.restaurant_profile_id = Number(form.restaurant_profile_id);
            } else {
                payload.delivery_partner_id = Number(form.delivery_partner_id);
            }

            if (String(form.financial_transaction_ids || '').trim() !== '') {
                payload.financial_transaction_ids = String(form.financial_transaction_ids)
                    .split(',')
                    .map((value) => Number(value.trim()))
                    .filter((value) => Number.isFinite(value) && value > 0);
            }

            this.busyKey = 'create-settlement';
            this.clearMessages();

            try {
                await adminHttp.post(this.storeUrl, payload);
                this.feedback = 'Settlement created.';
                this.createForm = {
                    recipient_type: 'restaurant',
                    restaurant_profile_id: '',
                    delivery_partner_id: '',
                    settlement_type: 'restaurant_payout',
                    amount: '',
                    financial_transaction_ids: '',
                };
                this.createOpen = false;
                this.resetRecipient();
                await this.fetchPage(1);
            } catch (error) {
                this.actionError = error.message || 'Unable to create settlement.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async openPayoutModal(item) {
            if (!this.canManage) return;
            this.clearMessages();
            this.payoutAccounts = [];
            this.payoutForm = {
                id: item.id,
                reference: item.reference || `#${item.id}`,
                amount: item.net_payable > 0 ? item.net_payable : item.amount,
                payout_account_id: '',
                external_transaction_reference: '',
                transfer_receipt: null,
            };
            this.payoutModalOpen = true;

            if (!this.payoutAccountsUrlTemplate) return;
            this.payoutAccountsLoading = true;
            try {
                const res = await adminHttp.get(this.payoutAccountsUrlTemplate.replace('__ID__', item.id));
                this.payoutAccounts = res?.data || [];
                const def = this.payoutAccounts.find((a) => a.is_default) || this.payoutAccounts[0];
                if (def) {
                    this.payoutForm.payout_account_id = String(def.id);
                }
            } catch (error) {
                this.actionError = error.message || 'Unable to load approved payout accounts.';
            } finally {
                this.payoutAccountsLoading = false;
            }
        },

        async submitPayoutModal() {
            if (!this.canManage || !this.payoutForm.id || this.busyKey) return;
            const id = this.payoutForm.id;
            this.busyKey = `settlement-${id}`;
            this.clearMessages();

            try {
                const fd = new FormData();
                fd.append('_method', 'PATCH');
                fd.append('status', 'processed');
                if (this.payoutForm.payout_account_id) fd.append('payout_account_id', this.payoutForm.payout_account_id);
                if (this.payoutForm.external_transaction_reference) fd.append('external_transaction_reference', this.payoutForm.external_transaction_reference);
                if (this.payoutForm.transfer_receipt) fd.append('transfer_receipt', this.payoutForm.transfer_receipt);

                await window.axios.post(this.processUrlTemplate.replace('__ID__', id), fd, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                });

                this.payoutModalOpen = false;
                this.feedback = `Settlement ${this.payoutForm.reference} marked processed with external reference.`;
                await this.fetchPage(this.meta?.current_page || 1);
            } catch (error) {
                this.actionError = error?.response?.data?.message || error.message || 'Unable to process settlement.';
                this.actionErrors = error?.response?.data?.errors || error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async processSettlement(item, status) {
            if (!this.canManage) return;
            if (status === 'processed' && item.settlement_type === 'biker_payout') {
                window.location.href = `/admin/settlements/${item.id}`;
                return;
            }

            await this.mutate(
                `settlement-${item.id}`,
                'patch',
                this.processUrlTemplate.replace('__ID__', item.id),
                { status },
                `Settlement ${item.reference || `#${item.id}`} marked ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Update settlement ${item.reference || `#${item.id}`}`,
                        message:
                            status === 'processed'
                                ? 'Mark this settlement as processed? This does not execute an external payout; reconcile the recorded reference separately.'
                                : 'Cancel this settlement? Linked financial transactions will be detached.',
                        confirmLabel: status === 'processed' ? 'Mark processed' : 'Cancel settlement',
                        danger: status === 'cancelled',
                    },
                }
            );
        },

        transactionIds(item) {
            return (item.transactions || []).map((transaction) => transaction.id).join(', ') || '—';
        },
    };
}

export function adminSettlementShow(config = {}) {
    return {
        endpoint: config.endpoint,
        processUrl: config.processUrl,
        payoutAccountsUrl: config.payoutAccountsUrl || '',
        receiptUrl: config.receiptUrl,
        loading: true,
        loadError: '',
        settlement: null,
        payoutAccounts: [],
        payoutAccountId: '',
        externalReference: '',
        receiptFile: null,
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.settlement = response?.data || null;

                if (this.payoutAccountsUrl && this.settlement?.status === 'pending') {
                    const accRes = await adminHttp.get(this.payoutAccountsUrl);
                    this.payoutAccounts = accRes?.data || [];
                    const def = this.payoutAccounts.find((a) => a.is_default) || this.payoutAccounts[0];
                    if (def && !this.payoutAccountId) {
                        this.payoutAccountId = String(def.id);
                    }
                }
            } catch (error) {
                this.loadError = error.message || 'Unable to load settlement.';
            } finally {
                this.loading = false;
            }
        },

        async process(status) {
            if (this.busyKey || !this.settlement) return;

            const confirmed = await window.adminConfirm({
                title: `Update settlement ${this.settlement.reference || `#${this.settlement.id}`}`,
                message:
                    status === 'processed'
                        ? 'Confirm external transfer and mark this settlement as processed?'
                        : 'Cancel this settlement and detach linked financial transactions?',
                confirmLabel: status === 'processed' ? 'Confirm & Mark Processed' : 'Cancel Settlement',
                danger: status === 'cancelled',
            });

            if (!confirmed) return;

            this.busyKey = `settlement-${status}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {

                               if (status === 'processed') {
                    const bikerReceiptFile = this.$refs.receipt?.files?.[0] || null;

                    if (this.settlement?.settlement_type === 'biker_payout' && !bikerReceiptFile && !this.receiptFile) {
                        throw new Error('Attach the payment receipt before marking this rider payout processed.');
                    }

                    if (this.payoutAccountId || this.externalReference || this.receiptFile || bikerReceiptFile) {
                        const fd = new FormData();
                        fd.append('_method', 'PATCH');
                        fd.append('status', status);
                        if (this.payoutAccountId) fd.append('payout_account_id', this.payoutAccountId);
                        if (this.externalReference) fd.append('external_transaction_reference', this.externalReference);
                        if (this.receiptFile) fd.append('transfer_receipt', this.receiptFile);
                        if (bikerReceiptFile) fd.append('receipt', bikerReceiptFile);

                        await window.axios.post(this.processUrl, fd, {
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken(),
                            },
                        });
                    } else {
                        await adminHttp.patch(this.processUrl, { status });
                    }
                } else {
                    await adminHttp.patch(this.processUrl, { status });
                }

                this.feedback = `Settlement marked ${adminLabel(status).toLowerCase()}.`;
                await this.load();
            } catch (error) {
                this.actionError = error?.response?.data?.message || error.message || 'Unable to process settlement.';
                this.actionErrors = error?.response?.data?.errors || error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminPublicPages(config = {}) {
    return {
        endpoint: config.endpoint,
        storeUrl: config.storeUrl,
        showUrlTemplate: config.showUrlTemplate,
        items: [],
        loading: true,
        loaded: false,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        createOpen: false,
        createForm: {
            slug: '',
            version: '1.0.0',
            title: '',
            content: '',
            meta_description: '',
            sort_order: 0,
            is_published: false,
        },

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.items = Array.isArray(response?.data) ? response.data : [];
            } catch (error) {
                this.loadError = error.message || 'Unable to load public pages.';
                this.items = [];
            } finally {
                this.loading = false;
                this.loaded = true;
            }
        },

        resetMessages() {
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
        },

        showUrl(item) {
            return this.showUrlTemplate.replace('__ID__', item.id);
        },

        async createPage() {
            if (this.busyKey) return;

            const payload = {
                slug: String(this.createForm.slug || '').trim(),
                version: String(this.createForm.version || '').trim() || '1.0.0',
                title: String(this.createForm.title || '').trim(),
                content: this.createForm.content || null,
                meta_description: this.createForm.meta_description || null,
                sort_order: Number(this.createForm.sort_order || 0),
                is_published: Boolean(this.createForm.is_published),
            };

            this.busyKey = 'create-page';
            this.resetMessages();

            try {
                await adminHttp.post(this.storeUrl, payload);
                this.feedback = `Public page "${payload.title}" created.`;
                this.createForm = {
                    slug: '',
                    version: '1.0.0',
                    title: '',
                    content: '',
                    meta_description: '',
                    sort_order: 0,
                    is_published: false,
                };
                this.createOpen = false;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to create public page.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminPublicPageEdit(config = {}) {
    return {
        endpoint: config.endpoint,
        updateUrl: config.updateUrl,
        deleteUrl: config.deleteUrl,
        faqStoreUrl: config.faqStoreUrl,
        faqUpdateUrlTemplate: config.faqUpdateUrlTemplate,
        faqDeleteUrlTemplate: config.faqDeleteUrlTemplate,
        indexUrl: config.indexUrl,
        page: null,
        loading: true,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        pageForm: {
            slug: '',
            version: '',
            title: '',
            content: '',
            meta_description: '',
            sort_order: 0,
            is_published: false,
        },
        faqForms: {},
        newFaq: {
            question: '',
            answer: '',
            sort_order: 0,
            is_published: true,
        },

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.page = response?.data || null;

                if (this.page) {
                    this.pageForm = {
                        slug: this.page.slug || '',
                        version: this.page.version || '',
                        title: this.page.title || '',
                        content: this.page.content || '',
                        meta_description: this.page.meta_description || '',
                        sort_order: this.page.sort_order ?? 0,
                        is_published: Boolean(this.page.is_published),
                    };

                    const forms = {};
                    (this.page.faqs || []).forEach((faq) => {
                        forms[faq.id] = {
                            question: faq.question || '',
                            answer: faq.answer || '',
                            sort_order: faq.sort_order ?? 0,
                            is_published: Boolean(faq.is_published),
                        };
                    });
                    this.faqForms = forms;
                }
            } catch (error) {
                this.loadError = error.message || 'Unable to load public page.';
            } finally {
                this.loading = false;
            }
        },

        resetMessages() {
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
        },

        async updatePage() {
            if (this.busyKey || !this.page) return;

            const payload = {
                slug: String(this.pageForm.slug || '').trim(),
                version: String(this.pageForm.version || '').trim(),
                title: String(this.pageForm.title || '').trim(),
                content: this.pageForm.content || null,
                meta_description: this.pageForm.meta_description || null,
                sort_order: Number(this.pageForm.sort_order || 0),
                is_published: Boolean(this.pageForm.is_published),
            };

            this.busyKey = 'update-page';
            this.resetMessages();

            try {
                await adminHttp.patch(this.updateUrl, payload);
                this.feedback = 'Public page updated.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to update public page.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        savePage() {
            return this.updatePage();
        },

        async deletePage() {
            if (this.busyKey || !this.page) return;

            const confirmed = await window.adminConfirm({
                title: `Delete public page "${this.page.title}"`,
                message: 'This permanently deletes the page and its FAQs. This action cannot be undone.',
                confirmLabel: 'Delete page',
                danger: true,
            });

            if (!confirmed) return;

            this.busyKey = 'delete-page';
            this.resetMessages();

            try {
                await adminHttp.delete(this.deleteUrl);
                window.location.href = this.indexUrl;
            } catch (error) {
                this.actionError = error.message || 'Unable to delete public page.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async createFaq() {
            if (this.busyKey || !this.page) return;

            const payload = {
                question: String(this.newFaq.question || '').trim(),
                answer: String(this.newFaq.answer || '').trim(),
                sort_order: Number(this.newFaq.sort_order || 0),
                is_published: Boolean(this.newFaq.is_published),
            };

            this.busyKey = 'create-faq';
            this.resetMessages();

            try {
                await adminHttp.post(this.faqStoreUrl, payload);
                this.feedback = 'FAQ added.';
                this.newFaq = {
                    question: '',
                    answer: '',
                    sort_order: 0,
                    is_published: true,
                };
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to add FAQ.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        addFaq() {
            return this.createFaq();
        },

        async updateFaq(faq) {
            if (this.busyKey || !this.page) return;
            const form = this.faqForms[faq.id];
            if (!form) return;

            const payload = {
                question: String(form.question || '').trim(),
                answer: String(form.answer || '').trim(),
                sort_order: Number(form.sort_order || 0),
                is_published: Boolean(form.is_published),
            };

            this.busyKey = `faq-${faq.id}`;
            this.resetMessages();

            try {
                await adminHttp.patch(
                    this.faqUpdateUrlTemplate.replace('__ID__', faq.id),
                    payload
                );
                this.feedback = 'FAQ updated.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to update FAQ.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async deleteFaq(faq) {
            if (this.busyKey) return;

            const confirmed = await window.adminConfirm({
                title: 'Delete FAQ',
                message: `Delete the FAQ "${faq.question}"?`,
                confirmLabel: 'Delete FAQ',
                danger: true,
            });

            if (!confirmed) return;

            this.busyKey = `faq-${faq.id}`;
            this.resetMessages();

            try {
                await adminHttp.delete(this.faqDeleteUrlTemplate.replace('__ID__', faq.id));
                this.feedback = 'FAQ deleted.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to delete FAQ.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },
    };
}

export function adminStaff(config = {}) {
    return {
        endpoint: config.endpoint,
        storeUrl: config.storeUrl,
        roleUrlTemplate: config.roleUrlTemplate,
        statusUrlTemplate: config.statusUrlTemplate,
        currentUserId: config.currentUserId,
        staff: [],
        staffRoles: [],
        createOpen: false,
        form: {
            name: '',
            email: '',
            phone: '',
            password: '',
            role_id: '',
        },
        loading: true,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.staff = Array.isArray(response?.staff) ? response.staff : [];
                this.staffRoles = Array.isArray(response?.staff_roles) ? response.staff_roles : [];
            } catch (error) {
                this.loadError = error.message || 'Unable to load admin staff.';
            } finally {
                this.loading = false;
            }
        },

        async createStaff() {
            if (this.busyKey) return;
            this.busyKey = 'create-staff';
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                await adminHttp.post(this.storeUrl, this.form);
                this.form = { name: '', email: '', phone: '', password: '', role_id: '' };
                this.createOpen = false;
                this.feedback = 'Admin staff account created.';
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to create admin staff account.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async updateStaffRole(member, newRoleId) {
            if (this.busyKey || !newRoleId) return;
            this.busyKey = `role-${member.id}`;
            this.feedback = '';
            this.actionError = '';

            try {
                await adminHttp.patch(
                    this.roleUrlTemplate.replace('__ID__', member.id),
                    { role_id: Number(newRoleId) }
                );
                this.feedback = `Updated role for ${member.name}.`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to update staff role.';
                await this.load();
            } finally {
                this.busyKey = null;
            }
        },

        async toggleStatus(member) {
            if (this.busyKey) return;
            const nextStatus = member.status === 'active' ? 'suspended' : 'active';
            const confirmed = await window.adminConfirm({
                title: `${nextStatus === 'suspended' ? 'Suspend' : 'Activate'} ${member.name}`,
                message: `Set ${member.email} status to ${nextStatus}?`,
                confirmLabel: nextStatus === 'suspended' ? 'Suspend' : 'Activate',
                danger: nextStatus === 'suspended',
            });

            if (!confirmed) return;

            this.busyKey = `status-${member.id}`;
            this.feedback = '';
            this.actionError = '';

            try {
                await adminHttp.patch(
                    this.statusUrlTemplate.replace('__ID__', member.id),
                    { status: nextStatus }
                );
                this.feedback = `${member.name} is now ${nextStatus}.`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to update staff status.';
            } finally {
                this.busyKey = null;
            }
        },
    };
}
