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
    class="space-y-7"
>
    <style>
        .huhu-payout-card {
            box-shadow:
                0 5px 0 rgba(232, 224, 204, 0.9),
                0 16px 32px -16px rgba(23, 23, 23, 0.12);
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .huhu-payout-card:hover {
            transform: translateY(-3px);
            border-color: #FFD900;
            box-shadow:
                0 8px 0 rgba(255, 217, 0, 0.55),
                0 22px 40px -16px rgba(23, 23, 23, 0.16);
        }

        @media (prefers-reduced-motion: reduce) {
            .huhu-payout-card {
                transition: none !important;
                transform: none !important;
            }
        }
    </style>

    {{-- Hero Header Banner --}}
    <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
        <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-2 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717] shadow-xs">
                        <span class="w-2 h-2 rounded-full bg-[#171717]"></span>
                        <span>Payout Wallet</span>
                    </span>
                    <span class="inline-flex items-center rounded-full bg-white/10 border border-white/10 px-3 py-1 text-xs font-bold text-white/90">
                        <span x-text="items.length"></span>&nbsp;<span x-text="items.length === 1 ? 'Account' : 'Accounts'"></span>
                    </span>
                </div>
                <h1 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">
                    Payment <span class="text-[#FFD900]">Receiving Accounts</span>
                </h1>
                <p class="text-sm text-white/75 leading-relaxed">{{ $subtitle }}</p>
            </div>
        </div>
    </header>

    <div x-show="notice" x-cloak role="status" class="flex items-center gap-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-xs">
        <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        <span x-text="notice"></span>
    </div>

    <div x-show="error" x-cloak role="alert" class="flex items-center gap-2.5 rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/45 px-4 py-3.5 text-xs font-bold text-[#D9382F] shadow-xs">
        <svg class="w-4 h-4 shrink-0 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span x-text="error"></span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left: 3D Gradient Add / Edit Account Form --}}
        <form @submit.prevent="submit()" class="huhu-payout-card lg:col-span-5 rounded-[28px] bg-gradient-to-br from-white via-[#FFFDF6] to-[#FFF6CC] border border-[#EAE0C5] p-6 space-y-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#ECE4CF]">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]" x-text="editingId ? 'Edit & Resubmit Account' : 'Add Payout Account'"></h2>
                        <p class="text-[11px] font-medium text-[#777777]">KBZPay, WavePay, or Bank Transfer</p>
                    </div>
                </div>
                <button
                    type="button"
                    x-show="editingId"
                    x-cloak
                    @click="resetForm()"
                    class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] px-3 py-1 text-xs font-bold text-[#171717] transition-colors cursor-pointer"
                >
                    Cancel
                </button>
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#666666] mb-1.5">Payment Provider *</label>
                <select required x-model="form.payment_method_id" class="w-full rounded-2xl border border-[#E6DFC8] bg-white/95 px-4 py-3 text-sm font-semibold text-[#171717] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] transition-all">
                    <template x-for="m in methods" :key="m.id">
                        <option :value="String(m.id)" x-text="m.name"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#666666] mb-1.5">Account Holder Name *</label>
                <input type="text" required maxlength="150" x-model="form.account_holder_name" placeholder="e.g. Aung Aung" class="w-full rounded-2xl border border-[#E6DFC8] bg-white/95 px-4 py-3 text-sm font-medium text-[#171717] placeholder-[#999999] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] transition-all" />
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#666666] mb-1.5">
                    Receiving Phone <span x-show="selectedMethod()?.requires_phone" class="text-[#FF665F]">*</span>
                </label>
                <input type="text" :required="Boolean(selectedMethod()?.requires_phone)" maxlength="30" x-model="form.receiving_phone" placeholder="09xxxxxxxxx" class="w-full rounded-2xl border border-[#E6DFC8] bg-white/95 px-4 py-3 text-sm font-medium text-[#171717] placeholder-[#999999] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] transition-all" />
            </div>

            <div x-show="selectedMethod()?.requires_account_number || form.bank_account_number" x-cloak>
                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#666666] mb-1.5">
                    Bank Account Number <span x-show="selectedMethod()?.requires_account_number" class="text-[#FF665F]">*</span>
                </label>
                <input type="text" :required="Boolean(selectedMethod()?.requires_account_number)" maxlength="60" x-model="form.bank_account_number" placeholder="Bank account number" class="w-full rounded-2xl border border-[#E6DFC8] bg-white/95 px-4 py-3 text-sm font-medium text-[#171717] placeholder-[#999999] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] transition-all" />
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#666666] mb-1.5">Receiving QR Image (JPG/PNG/WEBP, max 2MB)</label>
                <input
                    id="payout-qr-input"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    @change="form.qr_image = $event.target.files[0] || null"
                    class="w-full rounded-2xl border border-[#E6DFC8] bg-white/95 px-3 py-2 text-xs text-[#666666] file:mr-3 file:rounded-xl file:border-0 file:bg-[#171717] file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-[#FFD900] hover:file:bg-[#2a2a2a] file:cursor-pointer cursor-pointer"
                />
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#666666] mb-1.5">Description (Optional)</label>
                <input type="text" maxlength="500" x-model="form.description" placeholder="Branch / personal wallet note" class="w-full rounded-2xl border border-[#E6DFC8] bg-white/95 px-4 py-3 text-sm font-medium text-[#171717] placeholder-[#999999] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] transition-all" />
            </div>

            <label x-show="!editingId" class="flex items-center gap-2.5 rounded-2xl bg-white/80 border border-[#ECE4CF] px-4 py-3 text-xs font-bold text-[#171717] cursor-pointer hover:border-[#FFD900] transition-colors">
                <input type="checkbox" x-model="form.is_default" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                <span>Set as default receiving account</span>
            </label>

            <button
                type="submit"
                :disabled="saving"
                class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] py-3.5 text-sm font-extrabold shadow-huhu-btn transition-all cursor-pointer disabled:opacity-60"
            >
                <span x-text="saving ? 'Saving...' : (editingId ? 'Update & Submit for Verification' : 'Save Payout Account')"></span>
            </button>
        </form>

        {{-- Right: Registered Receiving Accounts --}}
        <div class="lg:col-span-7 space-y-4">
            <div x-show="loading" class="space-y-4 animate-pulse">
                <div class="h-36 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
                <div class="h-36 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
            </div>

            <div x-show="!loading && items.length === 0" x-cloak class="huhu-payout-card rounded-[28px] bg-white border border-[#ECE4CF] p-10 text-center space-y-3">
                <div class="w-14 h-14 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mx-auto">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <h3 class="font-display font-bold text-xl text-[#171717]">No payout accounts registered yet</h3>
                <p class="text-sm text-[#777777] max-w-sm mx-auto">Add your first KBZPay, WavePay, or bank receiving account on the left so admin can process your settlements smoothly.</p>
            </div>

            <template x-for="item in items" :key="item.id">
                <div class="huhu-payout-card rounded-[26px] bg-white border border-[#ECE4CF] p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-3.5 min-w-0">
                            <span class="w-11 h-11 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-lg text-[#171717]" x-text="item.payment_method?.name || 'Provider'"></span>
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-extrabold capitalize" :class="statusClass(item.verification_status)" x-text="item.verification_status"></span>
                                    <span x-show="item.is_default" class="rounded-full bg-[#171717] text-[#FFD900] px-2.5 py-0.5 text-[10px] font-extrabold uppercase">Default</span>
                                    <span x-show="!item.is_active" class="rounded-full bg-gray-100 text-gray-600 px-2.5 py-0.5 text-[10px] font-bold uppercase">Inactive</span>
                                </div>
                                <div class="mt-1 text-sm font-bold text-[#171717]" x-text="item.account_holder_name"></div>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                    <span x-show="item.receiving_phone" class="inline-flex items-center rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1 font-mono font-bold text-[#171717]" x-text="'Phone: ' + item.receiving_phone"></span>
                                    <span x-show="item.bank_account_number" class="inline-flex items-center rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1 font-mono font-bold text-[#171717]" x-text="'Account: ' + item.bank_account_number"></span>
                                </div>
                                <p x-show="item.description" class="mt-2 text-xs text-[#777777]" x-text="item.description"></p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" x-show="item.has_qr" @click="qrPreviewUrl = item.qr_url" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] px-3.5 py-2 text-xs font-extrabold text-[#171717] transition-colors cursor-pointer">View QR</button>
                            <button type="button" x-show="!item.is_default && item.is_active && item.verification_status !== 'suspended'" @click="makeDefault(item)" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717] transition-colors cursor-pointer">Set Default</button>
                            <button type="button" x-show="item.verification_status !== 'suspended'" @click="startEdit(item)" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-3.5 py-2 text-xs font-extrabold transition-colors cursor-pointer">Edit</button>
                        </div>
                    </div>

                    <div x-show="item.rejection_reason" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-2.5 text-xs text-[#D9382F]">
                        <strong>Rejection reason:</strong> <span x-text="item.rejection_reason"></span>
                    </div>
                    <div x-show="item.suspension_reason" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-2.5 text-xs text-[#D9382F]">
                        <strong>Suspension reason:</strong> <span x-text="item.suspension_reason"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- QR Preview Modal --}}
    <div x-show="qrPreviewUrl" x-cloak @click.self="qrPreviewUrl = null" class="!mt-0 fixed inset-0 z-[70] bg-[#171717]/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-[28px] border-2 border-[#FFD900]/80 shadow-huhu-card overflow-hidden max-w-sm w-full">
            <div class="bg-gradient-to-r from-[#FFE954] via-[#FFD900] to-[#FFC400] px-5 py-3.5 flex items-center justify-between">
                <span class="font-display font-bold text-base text-[#171717]">Receiving QR Code</span>
                <button type="button" @click="qrPreviewUrl = null" aria-label="Close QR preview" class="w-8 h-8 rounded-full bg-white/90 text-[#171717] inline-flex items-center justify-center font-bold cursor-pointer">✕</button>
            </div>
            <div class="p-5 space-y-4 text-center">
                <img :src="qrPreviewUrl" alt="Receiving QR" class="max-h-80 mx-auto rounded-2xl border border-[#ECE8DE] shadow-xs" />
                <button type="button" @click="qrPreviewUrl = null" class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] py-3 text-xs font-extrabold transition-colors cursor-pointer">Close</button>
            </div>
        </div>
    </div>
</div>
