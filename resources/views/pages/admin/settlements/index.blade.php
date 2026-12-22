@php
    $canManage = auth()->user()?->hasPermission('settlements.manage') ?? false;
@endphp

<x-admin-layout title="Settlements — HuHu Admin">
    <div
        x-data="adminSettlements(@js([
            'endpoint' => route('admin.settlements.index'),
            'storeUrl' => route('admin.settlements.store'),
            'previewUrl' => route('admin.settlements.preview'),
            'recipientsUrl' => route('admin.settlements.recipients.search'),
            'payoutAccountsUrlTemplate' => route('admin.settlements.payout-accounts', ['settlement' => '__ID__']),
            'processUrlTemplate' => route('admin.settlements.process', ['settlement' => '__ID__']),
            'canManage' => $canManage,
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Partner Payouts
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Settlements</h2>
                    <p class="mt-1.5 text-sm text-white/75">Record and reconcile partner payout settlements.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-center rounded-2xl bg-white/5 border border-white/10 p-2 backdrop-blur-sm shrink-0">
                    <a
                        href="{{ route('admin.settlements.export') }}"
                        class="admin-btn border border-emerald-400/40 bg-emerald-500/20 text-emerald-200 hover:bg-emerald-500/30"
                    >
                        Export Excel (.xlsx)
                    </a>
                    @if ($canManage)
                        <button type="button" @click="openCreate()" class="admin-btn admin-btn-accent">
                            + New Settlement
                        </button>
                    @endif
                </div>
            </div>
        </header>

        <x-admin.feedback />

        @if ($canManage)
            <form x-show="createOpen" x-cloak @submit.prevent="createSettlement()" class="admin-card grid grid-cols-1 items-end gap-3 p-5 sm:grid-cols-4">
                <div>
                    <label class="admin-label">Recipient Type</label>
                    <select x-model="createForm.recipient_type" @change="onRecipientTypeChange()" class="admin-select">
                        <option value="restaurant">Restaurant</option>
                        <option value="delivery_partner">Delivery Partner</option>
                    </select>
                </div>
                <div x-show="createForm.recipient_type === 'delivery_partner'">
                    <label class="admin-label">Settlement Type</label>
                    <select x-model="createForm.settlement_type" class="admin-select">
                        <option value="biker_payout">Biker Payout</option>
                        <option value="cash_remittance">Cash Remittance</option>
                    </select>
                </div>
                <div class="relative sm:col-span-2">
                    <label class="admin-label" for="settlement-recipient">Recipient</label>
                    <input id="settlement-recipient" type="search" x-model="recipientQuery" @input.debounce.250ms="onRecipientQueryChanged()" @focus="searchRecipients()" :placeholder="createForm.recipient_type === 'restaurant' ? 'Search restaurant, owner, or slug…' : 'Search rider name, email, or phone…'" class="admin-input" autocomplete="off" />
                    <div x-show="recipientSearching" x-cloak class="mt-1 text-xs text-[#777777]">Searching…</div>
                    <div x-show="recipientResults.length" x-cloak class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-[#DCD6C8] bg-white shadow-lg">
                        <template x-for="recipient in recipientResults" :key="recipient.id">
                            <button type="button" @click="selectRecipient(recipient)" class="block w-full border-b border-[#F1EDE3] px-3 py-2 text-left hover:bg-[#FFFBE6] last:border-0"><span class="block text-sm font-bold text-[#171717]" x-text="recipient.label"></span><span class="block text-xs text-[#777777]" x-text="recipient.detail"></span></button>
                        </template>
                    </div>
                    <p x-show="selectedRecipient" x-cloak class="mt-1 text-xs font-semibold text-emerald-700">Selected: <span x-text="selectedRecipient?.label"></span></p>
                    <p x-show="previewLoading" x-cloak class="mt-1 text-xs text-[#777777]">Calculating ledger balance…</p>
                    <p x-show="previewData && !previewLoading" x-cloak class="mt-1 text-xs text-[#555555]" x-text="'Ledger: Gross ' + adminFormatMoney(previewData?.gross_amount) + ' • Deductions ' + adminFormatMoney(previewData?.deductions_amount) + ' • Net ' + adminFormatMoney(previewData?.net_payable) + ' (' + (previewData?.transaction_count ?? 0) + ' txns)'"></p>
                </div>
                <div>
                    <label class="admin-label">Amount (MMK)</label>
                    <input type="number" step="0.01" min="0.01" required x-model="createForm.amount" :readonly="previewData && previewData.net_payable > 0" class="admin-input" />
                </div>
                <button type="submit" :disabled="busyKey === 'create-settlement'" class="admin-btn admin-btn-accent">Create</button>
            </form>
        @endif

        <div x-show="loading" x-cloak class="admin-loading-state" aria-busy="true">Loading settlements…</div>

        <div x-show="!loading && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No settlements recorded</p>
            <p class="admin-empty-text">Partner payouts and remittances will appear here once recorded.</p>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Partner settlements and processing status</caption>
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Type</th>
                            <th scope="col">Recipient</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Period</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                <td class="font-bold text-[#171717]">
                                    <a :href="`/admin/settlements/${item.id}`" class="underline decoration-[#FFD900] decoration-2" x-text="item.reference || ('#' + item.id)"></a>
                                </td>
                                <td class="text-xs capitalize text-[#777777]" x-text="adminLabel(item.settlement_type)"></td>
                                <td class="text-xs">
                                    <div class="font-semibold text-[#171717]" x-text="item.restaurant_profile?.name || item.delivery_partner?.user?.name || '—'"></div>
                                    <div class="text-[#777777]" x-text="item.restaurant_profile ? 'Restaurant' : 'Delivery partner'"></div>
                                </td>
                                <td class="font-bold text-[#171717]" x-text="adminFormatMoney(item.amount)"></td>
                                <td class="text-xs text-[#555555]" x-text="item.period_start ? `${new Date(item.period_start).toLocaleDateString()} – ${new Date(item.period_end).toLocaleDateString()}` : '—'"></td>
                                <td>
                                    <span class="admin-badge capitalize" :class="adminStatusClass(item.status)" x-text="item.status"></span>
                                </td>
                                <td>
                                    @if ($canManage)
                                        <div x-show="['pending', 'pending_approval', 'approved', 'processing'].includes(item.status)" class="flex flex-wrap justify-end gap-1.5">
                                            <button type="button" @click="openPayoutModal(item)" :disabled="busyKey === `settlement-${item.id}`" class="admin-btn admin-btn-sm admin-btn-success">Process</button>
                                            <button type="button" @click="processSettlement(item, 'cancelled')" :disabled="busyKey === `settlement-${item.id}`" class="admin-btn admin-btn-sm admin-btn-danger">Cancel</button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="settlements" />

        @if ($canManage)
            <div x-show="payoutModalOpen" x-cloak @click.self="payoutModalOpen = false" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
                <form @submit.prevent="submitPayoutModal()" class="bg-white rounded-[24px] p-6 max-w-md w-full space-y-4">
                    <div>
                        <h3 class="font-display font-bold text-lg text-[#171717]" x-text="'Confirm External Payout — ' + (payoutForm.reference || ('#' + payoutForm.id))"></h3>
                        <p class="mt-1 text-xs text-[#777777]" x-text="'Payable: ' + adminFormatMoney(payoutForm.amount)"></p>
                    </div>

                    <div>
                        <label class="admin-label">Approved Receiving Account</label>
                        <select x-model="payoutForm.payout_account_id" class="admin-select">
                            <option value="">Select approved payout account…</option>
                            <template x-for="acc in payoutAccounts" :key="acc.id">
                                <option :value="String(acc.id)" x-text="acc.provider_name + ' — ' + acc.account_holder_name + ' (' + (acc.masked_receiving_number || 'N/A') + ')' + (acc.is_default ? ' [Default]' : '')"></option>
                            </template>
                        </select>
                        <p x-show="!payoutAccountsLoading && payoutAccounts.length === 0" x-cloak class="mt-1 text-[11px] text-amber-700">No approved payout accounts found for this recipient.</p>
                    </div>

                    <div>
                        <label class="admin-label">External Transaction Reference *</label>
                        <input type="text" required maxlength="150" x-model="payoutForm.external_transaction_reference" placeholder="KBZPay / WavePay / Bank Txn Ref" class="admin-input" />
                    </div>

                    <div>
                        <label class="admin-label">Transfer Receipt (Optional JPG/PNG/PDF)</label>
                        <input type="file" accept="image/jpeg,image/png,image/webp,application/pdf" @change="payoutForm.transfer_receipt = $event.target.files[0] || null" class="admin-input text-xs" />
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="payoutModalOpen = false" class="admin-btn admin-btn-secondary">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="admin-btn admin-btn-success">Confirm Paid &amp; Mark Processed</button>
                    </div>
                </form>
            </div>
        @endif

        @if ($canManage)
            <section
                x-data="{
                    settings: [],
                    recon: null,
                    genType: 'restaurant',
                    genFreq: 'weekly',
                    msg: '',
                    err: '',
                    init() {
                        this.loadMeta();
                    },
                    async loadMeta() {
                        try {
                            const [sRes, rRes] = await Promise.all([
                                window.axios.get(@js(route('admin.settlement-settings.index')), { headers: { Accept: 'application/json' } }),
                                window.axios.get(@js(route('admin.settlements.reconciliation')), { headers: { Accept: 'application/json' } }),
                            ]);
                            this.settings = sRes.data?.data || [];
                            this.recon = rRes.data?.data || null;
                        } catch (e) {}
                    },
                    async saveSetting(s) {
                        this.msg = '';
                        this.err = '';
                        try {
                            const url = @js(route('admin.settlement-settings.update', ['setting' => '__ID__'])).replace('__ID__', s.id);
                            await window.axios.patch(url, {
                                minimum_amount: Number(s.minimum_amount),
                                is_enabled: Boolean(s.is_enabled),
                                requires_approval: Boolean(s.requires_approval),
                            }, { headers: { Accept: 'application/json' } });
                            this.msg = 'Settlement setting saved.';
                        } catch (e) {
                            this.err = e?.response?.data?.message || 'Unable to save setting.';
                        }
                    },
                    async runCycle() {
                        this.msg = '';
                        this.err = '';
                        try {
                            const res = await window.axios.post(@js(route('admin.settlements.generate-cycle')), {
                                recipient_type: this.genType,
                                frequency: this.genFreq,
                            }, { headers: { Accept: 'application/json' } });
                            this.msg = `Generated ${res.data?.count ?? 0} settlement(s) for ${this.genType} (${this.genFreq}).`;
                            await this.loadMeta();
                        } catch (e) {
                            this.err = e?.response?.data?.message || 'Unable to generate settlement cycle.';
                        }
                    },
                }"
                class="space-y-6 pt-4"
            >
                <div x-show="msg" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3 text-xs font-bold text-[#171717]" x-text="msg"></div>
                <div x-show="err" x-cloak class="rounded-2xl bg-red-50 border border-red-200 p-3 text-xs font-bold text-red-700" x-text="err"></div>

                <div class="admin-card p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-lg text-[#171717]">Settlement Cycle Generator &amp; Reconciliation</h3>
                            <p class="text-xs text-[#777777]" x-show="recon" x-text="'Balanced: ' + (recon?.is_balanced ? 'Yes' : 'Discrepancies found') + ' • Unsettled Restaurant: ' + Number(recon?.unsettled_restaurant_balance || 0).toLocaleString() + ' MMK • Unsettled Biker: ' + Number(recon?.unsettled_biker_balance || 0).toLocaleString() + ' MMK'"></p>
                        </div>
                        <form @submit.prevent="runCycle()" class="flex flex-wrap items-center gap-2">
                            <select x-model="genType" @change="if (genType === 'delivery_partner' && genFreq === 'daily') genFreq = 'weekly'" class="admin-select text-xs">
                                <option value="restaurant">Restaurant</option>
                                <option value="delivery_partner">Delivery Partner (Biker)</option>
                            </select>
                            <select x-model="genFreq" class="admin-select text-xs">
                                <option value="daily" x-show="genType === 'restaurant'">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                            <button type="submit" class="admin-btn admin-btn-sm admin-btn-primary">Generate Cycle</button>
                        </form>
                    </div>
                </div>

                <div class="admin-table-card p-5 space-y-3">
                    <h3 class="font-display font-bold text-lg text-[#171717]">Settlement Policy Settings</h3>
                    <div class="overflow-x-auto">
                        <table class="admin-table text-xs">
                            <thead>
                                <tr>
                                    <th>Recipient</th>
                                    <th>Frequency</th>
                                    <th>Min Amount (MMK)</th>
                                    <th>Enabled</th>
                                    <th>Requires Approval</th>
                                    <th class="text-right">Save</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="s in settings" :key="s.id">
                                    <tr>
                                        <td class="font-bold capitalize" x-text="s.recipient_type.replace('_', ' ')"></td>
                                        <td class="uppercase font-bold" x-text="s.frequency"></td>
                                        <td><input type="number" step="0.01" min="0" x-model="s.minimum_amount" class="admin-input py-1 text-xs w-32" /></td>
                                        <td><input type="checkbox" x-model="s.is_enabled" class="rounded border-[#DCD6C8]" /></td>
                                        <td><input type="checkbox" x-model="s.requires_approval" class="rounded border-[#DCD6C8]" /></td>
                                        <td class="text-right"><button type="button" @click="saveSetting(s)" class="admin-btn admin-btn-sm admin-btn-secondary">Save</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-admin-layout>