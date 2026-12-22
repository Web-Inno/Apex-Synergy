@php
    $canManage = auth()->user()?->hasPermission('settlements.manage') ?? false;
@endphp

<x-admin-layout title="Payout Accounts — HuHu Admin">
    <div
        x-data="{
            items: [],
            loading: true,
            error: '',
            notice: '',
            qrPreviewUrl: null,
            historyItem: null,
            filters: {
                payment_method_id: '',
                verification_status: '',
                owner_type: '',
            },
            init() {
                this.load();
            },
            async load() {
                this.loading = true;
                this.error = '';
                try {
                    const params = {};
                    if (this.filters.payment_method_id) params.payment_method_id = this.filters.payment_method_id;
                    if (this.filters.verification_status) params.verification_status = this.filters.verification_status;
                    if (this.filters.owner_type) params.owner_type = this.filters.owner_type;

                    const res = await window.axios.get(@js(route('admin.payout-accounts.index')), {
                        params,
                        headers: { Accept: 'application/json' },
                    });
                    this.items = res.data?.data || [];
                } catch (e) {
                    this.error = e?.response?.data?.message || 'Unable to load payout accounts.';
                } finally {
                    this.loading = false;
                }
            },
            async verifyAccount(item, status) {
                const requireReason = ['rejected', 'suspended'].includes(status);
                const decision = await window.adminConfirmWithReason({
                    title: `${status === 'approved' ? 'Approve' : (status === 'rejected' ? 'Reject' : 'Suspend')} ${item.account_holder_name}`,
                    message: `Set this ${item.payment_method?.name || ''} payout account to "${status}"?`,
                    confirmLabel: status === 'approved' ? 'Approve Account' : (status === 'rejected' ? 'Reject Account' : 'Suspend Account'),
                    danger: requireReason,
                    requireReason,
                    reasonRequired: requireReason,
                });

                if (!decision?.confirmed) return;

                this.error = '';
                this.notice = '';
                try {
                    const url = @js(route('admin.payout-accounts.verify', ['payoutAccount' => '__ID__'])).replace('__ID__', item.id);
                    const res = await window.axios.patch(url, {
                        verification_status: status,
                        reason: decision.reason || null,
                    }, { headers: { Accept: 'application/json' } });
                    this.notice = res.data?.message || 'Payout account updated.';
                    await this.load();
                } catch (e) {
                    this.error = e?.response?.data?.message || 'Unable to update payout account.';
                }
            },
        }"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                    Receiving Wallets &amp; KYC
                </div>
                <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Payout Account Verification</h2>
                <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Review restaurant and delivery rider receiving accounts before enabling payouts. Sensitive numbers are masked.</p>
            </div>
        </header>

        <section class="admin-filter-panel">
            <form @submit.prevent="load()" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="admin-label">Provider</label>
                    <select x-model="filters.payment_method_id" @change="load()" class="admin-select">
                        <option value="">All providers</option>
                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method->id }}">{{ $method->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="admin-label">Status</label>
                    <select x-model="filters.verification_status" @change="load()" class="admin-select">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <div>
                    <label class="admin-label">Owner Type</label>
                    <select x-model="filters.owner_type" @change="load()" class="admin-select">
                        <option value="">All owners</option>
                        <option value="restaurant">Restaurant</option>
                        <option value="delivery_partner">Delivery Rider</option>
                    </select>
                </div>
                <div>
                    <button type="button" @click="filters = { payment_method_id: '', verification_status: '', owner_type: '' }; load();" class="admin-btn admin-btn-secondary w-full">Reset</button>
                </div>
            </form>
        </section>

        <div x-show="notice" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs font-bold text-[#171717]" x-text="notice"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-xs font-bold text-red-700" x-text="error"></div>

        <div x-show="loading" class="admin-loading-state">Loading payout accounts…</div>
        <div x-show="!loading && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No payout accounts found</p>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Owner</th>
                            <th>Provider</th>
                            <th>Holder &amp; Masked Account</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                <td>
                                    <div class="font-bold text-[#171717]" x-text="item.owner_name"></div>
                                    <div class="text-xs uppercase text-[#777777]" x-text="item.owner_type.replace('_', ' ')"></div>
                                </td>
                                <td class="font-semibold text-[#171717]" x-text="item.payment_method?.name || '—'"></td>
                                <td>
                                    <div class="font-semibold text-[#171717]" x-text="item.account_holder_name"></div>
                                    <div class="font-mono text-xs text-[#777777]" x-text="item.masked_receiving_phone || item.masked_bank_account_number || '—'"></div>
                                </td>
                                <td>
                                    <span class="admin-badge" :class="adminStatusClass(item.verification_status)" x-text="adminLabel(item.verification_status)"></span>
                                </td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button type="button" x-show="item.has_qr" @click="qrPreviewUrl = item.qr_url" class="admin-btn admin-btn-sm admin-btn-secondary">QR</button>
                                        <button type="button" @click="historyItem = item" class="admin-btn admin-btn-sm admin-btn-secondary">History</button>
                                        @if ($canManage)
                                            <button type="button" x-show="item.verification_status !== 'approved'" @click="verifyAccount(item, 'approved')" class="admin-btn admin-btn-sm bg-emerald-600 text-white hover:bg-emerald-700">Approve</button>
                                            <button type="button" x-show="item.verification_status === 'pending'" @click="verifyAccount(item, 'rejected')" class="admin-btn admin-btn-sm bg-[#D92D20] text-white hover:bg-[#B42318]">Reject</button>
                                            <button type="button" x-show="item.verification_status === 'approved'" @click="verifyAccount(item, 'suspended')" class="admin-btn admin-btn-sm bg-amber-600 text-white hover:bg-amber-700">Suspend</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="qrPreviewUrl" x-cloak @click.self="qrPreviewUrl = null" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-[24px] p-5 max-w-sm w-full space-y-3 text-center">
                <img :src="qrPreviewUrl" alt="Payout QR" class="max-h-80 mx-auto rounded-xl border border-[#ECE8DE]" />
                <button type="button" @click="qrPreviewUrl = null" class="admin-btn admin-btn-primary w-full">Close</button>
            </div>
        </div>

        <div x-show="historyItem" x-cloak @click.self="historyItem = null" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-[24px] p-6 max-w-md w-full space-y-3">
                <h3 class="font-display font-bold text-lg text-[#171717]">Verification History</h3>
                <div class="space-y-2 max-h-72 overflow-y-auto text-xs">
                    <template x-for="h in (historyItem?.verifications || [])" :key="h.id">
                        <div class="rounded-xl border border-[#ECE8DE] p-2.5">
                            <div class="font-bold capitalize text-[#171717]" x-text="h.action + (h.to_status ? ' → ' + h.to_status : '')"></div>
                            <div class="text-[#777777]" x-text="(h.actor?.name || 'System') + ' • ' + adminFormatDateTime(h.created_at)"></div>
                            <div x-show="h.reason" class="mt-1 text-red-700" x-text="h.reason"></div>
                        </div>
                    </template>
                </div>
                <button type="button" @click="historyItem = null" class="admin-btn admin-btn-primary w-full">Close</button>
            </div>
        </div>
    </div>
</x-admin-layout>
