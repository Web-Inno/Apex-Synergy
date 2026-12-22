@props([
    'indexUrl',
    'storeUrl',
    'updateUrlTemplate',
    'defaultUrlTemplate',
    'subtitle' => 'Register and manage receiving accounts for payouts.',
])

<div
    x-data="{
        items: [],
        methods: [],
        loading: true,
        saving: false,
        error: '',
        notice: '',
        editingId: null,
        qrPreviewUrl: null,
        form: {
            payment_method_id: '',
            account_holder_name: '',
            receiving_phone: '',
            bank_account_number: '',
            description: '',
            is_default: false,
            qr_image: null,
        },
        init() {
            this.load();
        },
        async load() {
            this.loading = true;
            this.error = '';
            try {
                const res = await window.axios.get(@js($indexUrl), { headers: { Accept: 'application/json' } });
                this.items = res.data?.data || [];
                this.methods = res.data?.payment_methods || [];
                if (!this.form.payment_method_id && this.methods.length > 0) {
                    this.form.payment_method_id = String(this.methods[0].id);
                }
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to load payout accounts.';
            } finally {
                this.loading = false;
            }
        },
        selectedMethod() {
            return this.methods.find((m) => String(m.id) === String(this.form.payment_method_id)) || null;
        },
        resetForm() {
            this.editingId = null;
            this.form = {
                payment_method_id: this.methods[0] ? String(this.methods[0].id) : '',
                account_holder_name: '',
                receiving_phone: '',
                bank_account_number: '',
                description: '',
                is_default: false,
                qr_image: null,
            };
            const fileInput = document.getElementById('payout-qr-input');
            if (fileInput) fileInput.value = '';
        },
        startEdit(item) {
            this.editingId = item.id;
            this.form = {
                payment_method_id: String(item.payment_method_id),
                account_holder_name: item.account_holder_name || '',
                receiving_phone: item.receiving_phone || '',
                bank_account_number: item.bank_account_number || '',
                description: item.description || '',
                is_default: Boolean(item.is_default),
                qr_image: null,
            };
            this.error = '';
            this.notice = '';
        },
        async submit() {
            this.saving = true;
            this.error = '';
            this.notice = '';

            try {
                const fd = new FormData();
                fd.append('payment_method_id', this.form.payment_method_id);
                fd.append('account_holder_name', this.form.account_holder_name);
                if (this.form.receiving_phone) fd.append('receiving_phone', this.form.receiving_phone);
                if (this.form.bank_account_number) fd.append('bank_account_number', this.form.bank_account_number);
                if (this.form.description) fd.append('description', this.form.description);
                if (!this.editingId && this.form.is_default) fd.append('is_default', '1');
                if (this.form.qr_image) fd.append('qr_image', this.form.qr_image);

                let res;
                if (this.editingId) {
                    fd.append('_method', 'PATCH');
                    const url = @js($updateUrlTemplate).replace('__ID__', this.editingId);
                    res = await window.axios.post(url, fd, { headers: { Accept: 'application/json' } });
                } else {
                    res = await window.axios.post(@js($storeUrl), fd, { headers: { Accept: 'application/json' } });
                }

                this.notice = res.data?.message || 'Saved payout account.';
                this.resetForm();
                await this.load();
            } catch (e) {
                const errs = e?.response?.data?.errors;
                this.error = errs ? Object.values(errs).flat()[0] : (e?.response?.data?.message || 'Unable to save payout account.');
            } finally {
                this.saving = false;
            }
        },
        async makeDefault(item) {
            this.error = '';
            this.notice = '';
            try {
                const url = @js($defaultUrlTemplate).replace('__ID__', item.id);
                const res = await window.axios.patch(url, {}, { headers: { Accept: 'application/json' } });
                this.notice = res.data?.message || 'Default payout account updated.';
                await this.load();
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to set default account.';
            }
        },
        statusClass(status) {
            if (status === 'approved') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
            if (status === 'rejected' || status === 'suspended') return 'bg-red-50 text-red-700 border-red-200';
            return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
        },
    }"
    class="space-y-6"
>
    <header>
        <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Payment Receiving Accounts</h1>
        <p class="mt-1 text-sm text-[#777777]">{{ $subtitle }}</p>
    </header>

    <div x-show="notice" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs font-bold text-[#171717]" x-text="notice"></div>
    <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form @submit.prevent="submit()" class="lg:col-span-5 rounded-[24px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-bold text-lg text-[#171717]" x-text="editingId ? 'Edit & Resubmit Account' : 'Add Payout Account'"></h2>
                <button type="button" x-show="editingId" x-cloak @click="resetForm()" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Cancel Edit</button>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Payment Provider *</label>
                <select required x-model="form.payment_method_id" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                    <template x-for="m in methods" :key="m.id">
                        <option :value="String(m.id)" x-text="m.name"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Account Holder Name *</label>
                <input type="text" required maxlength="150" x-model="form.account_holder_name" placeholder="e.g. Aung Aung" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">
                    Receiving Phone <span x-show="selectedMethod()?.requires_phone">*</span>
                </label>
                <input type="text" :required="Boolean(selectedMethod()?.requires_phone)" maxlength="30" x-model="form.receiving_phone" placeholder="09xxxxxxxxx" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>

            <div x-show="selectedMethod()?.requires_account_number || form.bank_account_number" x-cloak>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">
                    Bank Account Number <span x-show="selectedMethod()?.requires_account_number">*</span>
                </label>
                <input type="text" :required="Boolean(selectedMethod()?.requires_account_number)" maxlength="60" x-model="form.bank_account_number" placeholder="Bank account number" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Receiving QR Image (JPG/PNG/WEBP, max 2MB)</label>
                <input id="payout-qr-input" type="file" accept="image/jpeg,image/png,image/webp" @change="form.qr_image = $event.target.files[0] || null" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-2 text-xs" />
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Description (Optional)</label>
                <input type="text" maxlength="500" x-model="form.description" placeholder="Branch / personal wallet note" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>

            <label x-show="!editingId" class="flex items-center gap-2 text-xs font-semibold text-[#171717]">
                <input type="checkbox" x-model="form.is_default" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                <span>Set as default receiving account</span>
            </label>

            <button type="submit" :disabled="saving" class="w-full rounded-xl bg-[#171717] text-[#FFD900] py-3 text-xs font-bold hover:bg-[#2a2a2a] disabled:opacity-60">
                <span x-text="saving ? 'Saving...' : (editingId ? 'Update & Submit for Verification' : 'Save Payout Account')"></span>
            </button>
        </form>

        <div class="lg:col-span-7 space-y-4">
            <div x-show="loading" class="h-40 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            <div x-show="!loading && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">
                No payout accounts registered yet. Add your first receiving account on the left.
            </div>

            <template x-for="item in items" :key="item.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display font-bold text-base text-[#171717]" x-text="item.payment_method?.name || 'Provider'"></span>
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="statusClass(item.verification_status)" x-text="item.verification_status"></span>
                                <span x-show="item.is_default" class="rounded-full bg-[#171717] text-[#FFD900] px-2.5 py-0.5 text-[10px] font-bold uppercase">Default</span>
                                <span x-show="!item.is_active" class="rounded-full bg-gray-100 text-gray-600 px-2.5 py-0.5 text-[10px] font-bold uppercase">Inactive</span>
                            </div>
                            <div class="mt-1 text-sm font-semibold text-[#171717]" x-text="item.account_holder_name"></div>
                            <div class="text-xs text-[#777777] space-x-2">
                                <span x-show="item.receiving_phone" x-text="'Phone: ' + item.receiving_phone"></span>
                                <span x-show="item.bank_account_number" x-text="'Account: ' + item.bank_account_number"></span>
                            </div>
                            <p x-show="item.description" class="mt-1 text-xs text-[#777777]" x-text="item.description"></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" x-show="item.has_qr" @click="qrPreviewUrl = item.qr_url" class="rounded-xl border border-[#E6E2D8] px-3 py-1.5 text-xs font-bold text-[#171717]">View QR</button>
                            <button type="button" x-show="!item.is_default && item.is_active && item.verification_status !== 'suspended'" @click="makeDefault(item)" class="rounded-xl border border-[#E6E2D8] px-3 py-1.5 text-xs font-bold text-[#171717]">Set Default</button>
                            <button type="button" x-show="item.verification_status !== 'suspended'" @click="startEdit(item)" class="rounded-xl bg-[#171717] text-[#FFD900] px-3 py-1.5 text-xs font-bold">Edit</button>
                        </div>
                    </div>

                    <div x-show="item.rejection_reason" x-cloak class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-800">
                        <strong>Rejection reason:</strong> <span x-text="item.rejection_reason"></span>
                    </div>
                    <div x-show="item.suspension_reason" x-cloak class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-800">
                        <strong>Suspension reason:</strong> <span x-text="item.suspension_reason"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div x-show="qrPreviewUrl" x-cloak @click.self="qrPreviewUrl = null" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-[24px] p-5 max-w-sm w-full space-y-3 text-center">
            <img :src="qrPreviewUrl" alt="Receiving QR" class="max-h-80 mx-auto rounded-xl border border-[#ECE8DE]" />
            <button type="button" @click="qrPreviewUrl = null" class="w-full rounded-xl bg-[#171717] text-white py-2.5 text-xs font-bold">Close</button>
        </div>
    </div>
</div>
