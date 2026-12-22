function emptyVoucherForm() {
    return {
        code: '',
        name: '',
        discount_type: 'percentage',
        discount_value: '',
        minimum_order_amount: '',
        maximum_discount: '',
        usage_limit: '',
        per_user_limit: 1,
        starts_at: '',
        expires_at: '',
        is_active: true,
    };
}

function toApiDate(value) {
    if (!value) {
        return null;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? null : date.toISOString();
}

function toDateTimeInput(value) {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const pad = (part) => String(part).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function toNumberOrNull(value) {
    if (value === '' || value === null || value === undefined) {
        return null;
    }

    const number = Number(value);

    return Number.isFinite(number) ? number : null;
}

export function huhuRestaurantVouchers(config = {}) {
    return {
        loading: true,
        saving: false,
        updating: false,
        busyId: null,
        error: '',
        notice: '',
        vouchers: [],
        form: emptyVoucherForm(),
        fieldErrors: {},
        editing: null,
        editForm: {
            name: '',
            usage_limit: '',
            per_user_limit: 1,
            starts_at: '',
            expires_at: '',
            is_active: true,
        },
        editErrors: {},
        editError: '',
        profileName: config.profileName || 'Your restaurant',
        printCopies: 1,
        toast: {
            show: false,
            type: 'success',
            message: '',
        },
        toastTimer: null,

        init() {
            this.load();
        },

        headers() {
            return {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            };
        },

        notify(type, message) {
            this.toast = { show: true, type, message };
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => {
                this.toast.show = false;
            }, 4500);
        },

        async load() {
            this.loading = true;
            this.error = '';
            try {
                const response = await window.axios.get(config.listUrl, { headers: this.headers() });
                this.vouchers = response.data?.data || [];
            } catch (error) {
                this.error = error?.response?.data?.message || 'Unable to load your vouchers.';
            } finally {
                this.loading = false;
            }
        },

        resetForm() {
            this.form = emptyVoucherForm();
            this.fieldErrors = {};
        },

        generateCode() {
            const prefix = (this.profileName || 'HUHU')
                .replace(/[^A-Za-z0-9]/g, '')
                .slice(0, 6)
                .toUpperCase() || 'HUHU';
            const suffix = Math.random().toString(36).slice(2, 8).toUpperCase();
            this.form.code = `${prefix}-${suffix}`;
            delete this.fieldErrors.code;
        },

        buildPayload() {
            const payload = {
                name: this.form.name.trim(),
                discount_type: this.form.discount_type,
                discount_value: toNumberOrNull(this.form.discount_value),
                minimum_order_amount: toNumberOrNull(this.form.minimum_order_amount),
                maximum_discount: toNumberOrNull(this.form.maximum_discount),
                usage_limit: toNumberOrNull(this.form.usage_limit),
                per_user_limit: toNumberOrNull(this.form.per_user_limit) ?? 1,
                starts_at: toApiDate(this.form.starts_at),
                expires_at: toApiDate(this.form.expires_at),
                is_active: Boolean(this.form.is_active),
            };

            const code = this.form.code.trim().toUpperCase();

            if (code) {
                payload.code = code;
            }

            return payload;
        },

        applyCreateErrors(error) {
            this.fieldErrors = {};
            const data = error?.response?.data;

            if (data?.errors) {
                Object.entries(data.errors).forEach(([field, messages]) => {
                    this.fieldErrors[field] = Array.isArray(messages) ? messages[0] : String(messages);
                });
            }

            this.error = data?.message || 'Unable to create the voucher. Please review the form.';
        },

        async createVoucher() {
            if (this.saving) {
                return;
            }

            this.saving = true;
            this.error = '';
            this.notice = '';
            this.fieldErrors = {};

            try {
                await window.axios.post(config.storeUrl, this.buildPayload(), { headers: this.headers() });
                this.resetForm();
                this.notice = 'Voucher created. Print it to share branded coupons with your customers.';
                this.notify('success', 'Voucher created successfully.');
                await this.load();
            } catch (error) {
                this.applyCreateErrors(error);
            } finally {
                this.saving = false;
            }
        },

        openEdit(voucher) {
            this.editing = voucher;
            this.editErrors = {};
            this.editError = '';
            this.editForm = {
                name: voucher.name || '',
                usage_limit: voucher.usage_limit ?? '',
                per_user_limit: voucher.per_user_limit ?? 1,
                starts_at: toDateTimeInput(voucher.starts_at),
                expires_at: toDateTimeInput(voucher.expires_at),
                is_active: Boolean(voucher.is_active),
            };
        },

        closeEdit() {
            this.editing = null;
            this.editErrors = {};
            this.editError = '';
        },

        async updateVoucher() {
            if (!this.editing || this.updating) {
                return;
            }

            this.updating = true;
            this.editError = '';
            this.editErrors = {};

            const payload = {
                name: this.editForm.name.trim(),
                usage_limit: toNumberOrNull(this.editForm.usage_limit),
                per_user_limit: toNumberOrNull(this.editForm.per_user_limit) ?? 1,
                starts_at: toApiDate(this.editForm.starts_at),
                expires_at: toApiDate(this.editForm.expires_at),
                is_active: Boolean(this.editForm.is_active),
            };

            try {
                await window.axios.patch(
                    config.updateUrlTemplate.replace('__ID__', encodeURIComponent(this.editing.id)),
                    payload,
                    { headers: this.headers() }
                );
                this.closeEdit();
                this.notify('success', 'Voucher updated.');
                await this.load();
            } catch (error) {
                const data = error?.response?.data;
                this.editErrors = {};
                if (data?.errors) {
                    Object.entries(data.errors).forEach(([field, messages]) => {
                        this.editErrors[field] = Array.isArray(messages) ? messages[0] : String(messages);
                    });
                }
                this.editError = data?.message || 'Unable to update this voucher.';
            } finally {
                this.updating = false;
            }
        },

        async toggleActive(voucher) {
            if (this.busyId) {
                return;
            }

            this.busyId = `toggle-${voucher.id}`;
            this.error = '';
            try {
                await window.axios.patch(
                    config.updateUrlTemplate.replace('__ID__', encodeURIComponent(voucher.id)),
                    { is_active: !voucher.is_active },
                    { headers: this.headers() }
                );
                this.notify('success', voucher.is_active ? 'Voucher deactivated.' : 'Voucher activated.');
                await this.load();
            } catch (error) {
                this.error = error?.response?.data?.message || 'Unable to update voucher status.';
            } finally {
                this.busyId = null;
            }
        },

        async deactivate(voucher) {
            if (this.busyId) {
                return;
            }

            if (!window.confirm(`Deactivate voucher ${voucher.code}? Customers will no longer be able to redeem it.`)) {
                return;
            }

            this.busyId = `delete-${voucher.id}`;
            this.error = '';
            try {
                await window.axios.delete(
                    config.destroyUrlTemplate.replace('__ID__', encodeURIComponent(voucher.id)),
                    { headers: this.headers() }
                );
                this.notify('success', 'Voucher deactivated.');
                await this.load();
            } catch (error) {
                this.error = error?.response?.data?.message || 'Unable to deactivate this voucher.';
            } finally {
                this.busyId = null;
            }
        },

        async copyCode(code) {
            try {
                await navigator.clipboard.writeText(code);
                this.notify('success', `Code ${code} copied.`);
            } catch {
                this.notify('error', 'Could not copy the code. Select it manually instead.');
            }
        },

        printUrl(voucher) {
            const url = config.printUrlTemplate.replace('__ID__', encodeURIComponent(voucher.id));
            return `${url}?copies=${encodeURIComponent(this.printCopies || 1)}`;
        },

        discountLabel(voucher) {
            if (voucher.free_delivery) {
                return 'Free delivery';
            }

            const value = Number(voucher.discount_value || 0);
            const formatted = value.toLocaleString(undefined, { maximumFractionDigits: 2 });

            return voucher.discount_type === 'percentage'
                ? `${formatted}% off`
                : `${formatted} MMK off`;
        },

        status(voucher) {
            if (!voucher.is_active) {
                return 'inactive';
            }

            const now = Date.now();
            if (voucher.expires_at && new Date(voucher.expires_at).getTime() < now) {
                return 'expired';
            }
            if (voucher.starts_at && new Date(voucher.starts_at).getTime() > now) {
                return 'scheduled';
            }

            return 'active';
        },

        statusLabel(voucher) {
            const status = this.status(voucher);
            return status.charAt(0).toUpperCase() + status.slice(1);
        },

        statusClass(voucher) {
            return {
                active: 'bg-emerald-50 text-emerald-800 border-emerald-200',
                scheduled: 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]',
                expired: 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40',
                inactive: 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]',
            }[this.status(voucher)];
        },

        formatDate(value) {
            if (!value) {
                return 'No expiry';
            }

            const date = new Date(value);
            return Number.isNaN(date.getTime())
                ? '—'
                : date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
        },

        formatDateTime(value) {
            if (!value) {
                return '—';
            }

            const date = new Date(value);
            return Number.isNaN(date.getTime())
                ? '—'
                : date.toLocaleString(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        },

        usageLabel(voucher) {
            const used = Number(voucher.used_count || 0);
            return voucher.usage_limit
                ? `${used} / ${voucher.usage_limit} used`
                : `${used} used`;
        },
    };
}
