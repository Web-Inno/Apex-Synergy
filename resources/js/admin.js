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

async function request(method, url, { params, data } = {}) {
    try {
        const response = await window.axios.request({
            method,
            url,
            params,
            data,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });

        return response.data;
    } catch (error) {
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
        resolve: null,

        ask(options = {}) {
            this.title = options.title || 'Please confirm';
            this.message = options.message || 'Are you sure you want to continue?';
            this.confirmLabel = options.confirmLabel || 'Confirm';
            this.cancelLabel = options.cancelLabel || 'Cancel';
            this.danger = Boolean(options.danger);
            this.open = true;

            return new Promise((resolve) => {
                this.resolve = resolve;
            });
        },

        accept() {
            const resolve = this.resolve;
            this.open = false;
            this.resolve = null;
            if (resolve) resolve(true);
        },

        cancel() {
            const resolve = this.resolve;
            this.open = false;
            this.resolve = null;
            if (resolve) resolve(false);
        },
    });

    window.adminConfirm = (options) => Alpine.store('adminConfirm').ask(options);
}

export function adminCollection(config = {}) {
    const initialFilters = { ...(config.filters || {}) };
    const initialPerPage = Number(config.perPage || DEFAULT_PER_PAGE);

    return {
        endpoint: config.endpoint,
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
            this.appliedFilters = { ...this.filters };
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        resetFilters() {
            this.filters = { ...initialFilters };
            this.appliedFilters = { ...initialFilters };
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};
            return this.fetchPage(1);
        },

        changePerPage() {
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
        actionUrlTemplate: config.actionUrlTemplate,
        statusField: config.statusField || 'approval_status',
        actionLabel: config.actionLabel || 'Record',
        canApprove: Boolean(config.canApprove),

        async setStatus(item, status) {
            if (!this.canApprove) return;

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

            await this.mutate(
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

export function adminSubscriptions(config = {}) {
    return {
        ...adminCollection(config),
        actionUrlTemplate: config.actionUrlTemplate,
        canManage: Boolean(config.canManage),
        statusForms: {},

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

        async submitStatus(item) {
            if (!this.canManage) return;

            const form = this.statusForms[item.id];
            if (!form) return;

            const payload = { status: form.status };

            if (form.status === 'active') {
                if (form.starts_at) payload.starts_at = form.starts_at;
                if (form.ends_at) payload.ends_at = form.ends_at;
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

        async updateStatus(item, status) {
            if (!this.canManage) return;

            const name = item.restaurant_profile?.name || `Subscription #${item.id}`;
            await this.mutate(
                `subscription-${item.id}`,
                'patch',
                this.actionUrlTemplate.replace('__ID__', item.id),
                { status },
                `${name} subscription set to ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Update subscription for ${name}`,
                        message: `Set subscription status to "${adminLabel(status)}"?`,
                        confirmLabel: `Set ${adminLabel(status)}`,
                        danger: status !== 'active',
                    },
                }
            );
        },
    };
}

export function adminOrders(config = {}) {
    return {
        ...adminCollection(config),
        canDispatch: Boolean(config.canDispatch),
        canManagePayments: Boolean(config.canManagePayments),
        canRefundPayments: Boolean(config.canRefundPayments),
        assignUrlTemplate: config.assignUrlTemplate,
        dispatchUrlTemplate: config.dispatchUrlTemplate,
        offerUrlTemplate: config.offerUrlTemplate,
        paymentStatusUrlTemplate: config.paymentStatusUrlTemplate,
        refundUrlTemplate: config.refundUrlTemplate,
        partnersEndpoint: config.partnersEndpoint,
        partners: [],
        partnersLoading: false,
        partnersError: '',
        expandedOrders: {},
        orderActions: {},

        async afterInit() {
            if (this.canDispatch) {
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

        async dispatchNearby(order) {
            if (!this.canDispatch) return;
            const action = this.orderActions[order.id] || {};
            const payload = {};
            if (action.radius_km) {
                payload.radius_km = Number(action.radius_km);
            }

            await this.mutate(
                `dispatch-${order.id}`,
                'post',
                this.dispatchUrlTemplate.replace('__ID__', order.id),
                payload,
                `Nearby delivery offers dispatched for order ${order.order_number}.`,
                {
                    confirm: {
                        title: `Dispatch nearby for ${order.order_number}`,
                        message: 'Send delivery offers to nearby available and approved partners?',
                        confirmLabel: 'Dispatch nearby',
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
    return {
        ...adminCollection(config),
        setStatusTemplate: config.setStatusTemplate,
        canModerate: Boolean(config.canModerate),
        reasons: {},
        async moderate(item, status) {
            if (!this.canModerate) return;

            const reason = String(this.reasons[item.id] || '').trim();
            if (['rejected', 'suspended'].includes(status) && !reason) {
                this.reportLocalError('A reason is required when rejecting or suspending a menu item.');
                return;
            }

            await this.mutate(
                `moderate-${item.id}`,
                'patch',
                this.setStatusTemplate.replace('__ID__', item.id),
                status === 'approved' ? { status } : { status, reason },
                `Menu item "${item.name}" marked ${adminLabel(status).toLowerCase()}.`,
                {
                    confirm: {
                        title: `Moderate menu item: ${item.name}`,
                        message: `Set moderation status to "${adminLabel(status)}"?`,
                        confirmLabel: `Set ${adminLabel(status)}`,
                        danger: status !== 'approved',
                    },
                    onSuccess: () => {
                        this.reasons = { ...this.reasons, [item.id]: '' };
                    },
                }
            );
        },
    };
}

export function adminRefunds(config = {}) {
    return {
        ...adminCollection(config),
        processUrlTemplate: config.processUrlTemplate,
        canProcess: Boolean(config.canProcess),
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
                        message: `Set refund status to "${adminLabel(status)}"? Processing a refund updates the related payment and order status.`,
                        confirmLabel: `Mark ${adminLabel(status)}`,
                        danger: ['rejected'].includes(status),
                    },
                }
            );
        },
    };
}

export function adminVouchers(config = {}) {
    return {
        endpoint: config.endpoint,
        storeUrl: config.storeUrl,
        updateUrlTemplate: config.updateUrlTemplate,
        deleteUrlTemplate: config.deleteUrlTemplate,
        canManage: Boolean(config.canManage),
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
            code: '',
            name: '',
            discount_type: 'fixed',
            discount_value: '',
            minimum_order_amount: '',
            maximum_discount: '',
            usage_limit: '',
            per_user_limit: '',
            funded_by: 'platform',
            starts_at: '',
            expires_at: '',
            is_active: true,
            restaurant_profile_id: '',
        },
        editForms: {},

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
            const payload = {
                code: String(form.code || '').trim(),
                name: String(form.name || '').trim(),
                discount_type: form.discount_type,
                discount_value: Number(form.discount_value),
                funded_by: form.funded_by,
                is_active: Boolean(form.is_active),
            };

            if (form.minimum_order_amount !== '') {
                payload.minimum_order_amount = Number(form.minimum_order_amount);
            }
            if (form.maximum_discount !== '') {
                payload.maximum_discount = Number(form.maximum_discount);
            }
            if (form.usage_limit !== '') {
                payload.usage_limit = Number(form.usage_limit);
            }
            if (form.per_user_limit !== '') {
                payload.per_user_limit = Number(form.per_user_limit);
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
                this.createForm = {
                    code: '',
                    name: '',
                    discount_type: 'fixed',
                    discount_value: '',
                    minimum_order_amount: '',
                    maximum_discount: '',
                    usage_limit: '',
                    per_user_limit: '',
                    funded_by: 'platform',
                    starts_at: '',
                    expires_at: '',
                    is_active: true,
                    restaurant_profile_id: '',
                };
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
            this.editForms = {
                ...this.editForms,
                [item.id]: {
                    name: item.name || '',
                    is_active: Boolean(item.is_active),
                    usage_limit: item.usage_limit ?? '',
                    expires_at: item.expires_at ? String(item.expires_at).slice(0, 16) : '',
                },
            };
        },

        closeEdit(item) {
            this.editForms = { ...this.editForms, [item.id]: null };
        },

        async updateVoucher(item) {
            if (!this.canManage || this.busyKey) return;
            const form = this.editForms[item.id];
            if (!form) return;

            const payload = {
                name: String(form.name || '').trim(),
                is_active: Boolean(form.is_active),
                usage_limit: form.usage_limit === '' ? null : Number(form.usage_limit),
                expires_at: form.expires_at ? form.expires_at : null,
            };

            this.busyKey = `voucher-${item.id}`;
            this.resetMessages();

            try {
                await adminHttp.patch(this.updateUrlTemplate.replace('__ID__', item.id), payload);
                this.feedback = `Voucher ${item.code} updated.`;
                this.closeEdit(item);
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to update voucher.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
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
        syncUrlTemplate: config.syncUrlTemplate,
        roles: [],
        modules: [],
        selectedRoleId: null,
        selectedPermissionIds: [],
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
    const emptyCreateForm = () => ({
        name: '',
        boundary: '',
        base_delivery_fee: '',
        is_active: true,
    });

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
        zones: [],
        loading: true,
        loaded: false,
        loadError: '',
        feedback: '',
        actionError: '',
        actionErrors: {},
        busyKey: null,
        createOpen: false,
        createForm: emptyCreateForm(),
        editForms: {},
        feeEditForms: {},
        newFeeForms: {},

        async init() {
            await this.load();
        },

        async load() {
            this.loading = true;
            this.loadError = '';

            try {
                const response = await adminHttp.get(this.endpoint);
                this.zones = Array.isArray(response?.data) ? response.data : [];
            } catch (error) {
                this.loadError = error.message || 'Unable to load service zones.';
                this.zones = [];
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

        parseJsonBoundary(raw) {
            if (!String(raw || '').trim()) {
                throw new Error('Boundary JSON is required.');
            }

            try {
                return JSON.parse(raw);
            } catch (error) {
                throw new Error('Boundary must be valid JSON (bounding box, circle, GeoJSON polygon, or vertex list).');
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

        async createZone() {
            if (!this.canManage) return;

            let boundary;
            try {
                boundary = this.parseJsonBoundary(this.createForm.boundary);
            } catch (error) {
                this.resetMessages();
                this.actionError = error.message;
                return;
            }

            const response = await this.run(
                'create-zone',
                'post',
                this.storeUrl,
                {
                    name: String(this.createForm.name || '').trim(),
                    boundary,
                    base_delivery_fee: Number(this.createForm.base_delivery_fee),
                    is_active: Boolean(this.createForm.is_active),
                },
                `Service zone "${this.createForm.name}" created.`
            );

            if (response) {
                this.createForm = emptyCreateForm();
                this.createOpen = false;
            }
        },

        openEdit(zone) {
            this.resetMessages();
            this.editForms = {
                ...this.editForms,
                [zone.id]: {
                    name: zone.name || '',
                    boundary: adminPrettyJson(zone.boundary),
                    base_delivery_fee: zone.base_delivery_fee ?? '',
                    is_active: Boolean(zone.is_active),
                },
            };
        },

        closeEdit(zone) {
            this.editForms = { ...this.editForms, [zone.id]: null };
        },

        async updateZone(zone) {
            if (!this.canManage) return;
            const form = this.editForms[zone.id];
            if (!form) return;

            let boundary;
            try {
                boundary = this.parseJsonBoundary(form.boundary);
            } catch (error) {
                this.resetMessages();
                this.actionError = error.message;
                return;
            }

            const response = await this.run(
                `zone-${zone.id}`,
                'patch',
                this.updateUrlTemplate.replace('__ID__', zone.id),
                {
                    name: String(form.name || '').trim(),
                    boundary,
                    base_delivery_fee: Number(form.base_delivery_fee),
                    is_active: Boolean(form.is_active),
                },
                `Service zone "${form.name}" updated.`
            );

            if (response) {
                this.closeEdit(zone);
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
                this.feeStoreUrlTemplate.replace('__ZONE__', zone.id),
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
        processUrlTemplate: config.processUrlTemplate,
        createOpen: false,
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
        },

        async createSettlement() {
            if (!this.canManage || this.busyKey) return;
            const form = this.createForm;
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
                await this.fetchPage(1);
            } catch (error) {
                this.actionError = error.message || 'Unable to create settlement.';
                this.actionErrors = error.errors || {};
            } finally {
                this.busyKey = null;
            }
        },

        async processSettlement(item, status) {
            if (!this.canManage) return;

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
        loading: true,
        loadError: '',
        settlement: null,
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
                        ? 'Mark this settlement as processed? This is a bookkeeping record and does not execute a payout.'
                        : 'Cancel this settlement and detach linked financial transactions?',
                confirmLabel: status === 'processed' ? 'Mark processed' : 'Cancel settlement',
                danger: status === 'cancelled',
            });

            if (!confirmed) return;

            this.busyKey = `settlement-${status}`;
            this.feedback = '';
            this.actionError = '';
            this.actionErrors = {};

            try {
                await adminHttp.patch(this.processUrl, { status });
                this.feedback = `Settlement marked ${adminLabel(status).toLowerCase()}.`;
                await this.load();
            } catch (error) {
                this.actionError = error.message || 'Unable to process settlement.';
                this.actionErrors = error.errors || {};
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
