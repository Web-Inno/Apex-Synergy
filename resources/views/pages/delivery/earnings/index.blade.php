<x-delivery-layout title="Rider Earnings — HuHu Rider" active-nav="earnings">
    <div x-data="huhuDeliveryEarnings()" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Header --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="space-y-2 max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] shadow-xs">
                        <span>Payout &amp; COD Overview</span>
                    </span>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-white">
                        Rider <span class="text-[#FFD900]">Earnings</span>
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed">
                        Verified totals from your completed deliveries, distance payouts, and Cash on Delivery collections.
                    </p>
                </div>

                <button
                    type="button"
                    @click="load(true)"
                    :disabled="loading"
                    class="self-start sm:self-center shrink-0 inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFE64D] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-huhu-btn transition-all disabled:opacity-60 cursor-pointer"
                >
                    <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span x-text="loading ? 'Refreshing...' : 'Refresh Summary'"></span>
                </button>
            </div>
        </section>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        {{-- 5 Official KPI Cards from GET /delivery/earnings --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
            <div class="rounded-[26px] bg-gradient-to-br from-white via-[#FFFBE6] to-[#FFECA0] border border-[#EAE0C5] p-5 shadow-[0_5px_0_rgba(232,224,204,0.9),0_14px_28px_-14px_rgba(23,23,23,0.12)] hover:-translate-y-1 hover:border-[#FFD900] transition-all">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">Lifetime Earnings</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shadow-xs" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.total_earnings)"></div>
                <p class="mt-1 text-xs font-medium text-[#666666]">Earnings from completed deliveries</p>
            </div>

            <div class="rounded-[26px] bg-gradient-to-br from-white via-[#FFFDF6] to-[#FFF5C8] border border-[#EAE0C5] p-5 shadow-[0_5px_0_rgba(232,224,204,0.9),0_14px_28px_-14px_rgba(23,23,23,0.12)] hover:-translate-y-1 hover:border-[#FFD900] transition-all">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">This Week</span>
                    <span class="w-9 h-9 rounded-xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shadow-xs" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.week_earnings)"></div>
                <p class="mt-1 text-xs font-medium text-[#666666]">Asia/Yangon Monday to Sunday</p>
            </div>

            <div class="rounded-[26px] bg-gradient-to-br from-white via-[#FFFDF8] to-[#FFF2D2] border border-[#EAE0C5] p-5 shadow-[0_5px_0_rgba(232,224,204,0.9),0_14px_28px_-14px_rgba(23,23,23,0.12)] hover:-translate-y-1 hover:border-[#FFD900] transition-all">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">Unsettled Balance</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.unsettled_balance)"></div>
                <p class="mt-1 text-xs font-medium text-[#666666]">Awaiting weekly payout batch</p>
            </div>

            <div class="rounded-[26px] bg-gradient-to-br from-white via-[#FFF9F5] to-[#FFEBE4] border border-[#EAE0C5] p-5 shadow-[0_5px_0_rgba(232,224,204,0.9),0_14px_28px_-14px_rgba(23,23,23,0.12)] hover:-translate-y-1 hover:border-[#FFD900] transition-all">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">COD Cash Collected</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.cash_collected)"></div>
                <p class="mt-1 text-xs font-medium text-[#666666]">Collected cash is separate from earnings</p>
            </div>

            <div class="rounded-[26px] bg-white border border-[#EAE0C5] p-5 shadow-[0_5px_0_rgba(232,224,204,0.9),0_14px_28px_-14px_rgba(23,23,23,0.12)] hover:-translate-y-1 hover:border-[#FFD900] transition-all">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">Latest Settled Payout</span>
                <div class="mt-3 font-display font-bold text-2xl text-[#171717]" x-text="loading ? '—' : (summary.latest_payout ? formatCurrency(summary.latest_payout.amount) : 'None yet')"></div>
                <p class="mt-1 truncate text-xs font-medium text-[#777777]" x-text="summary.latest_payout?.reference || 'No payout processed' "></p>
            </div>
        </section>

        <section class="rounded-[28px] bg-white border border-[#EAE0C5] p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_16px_32px_-16px_rgba(23,23,23,0.1)] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Payout Schedule</h2>
                    <p class="mt-1 text-xs sm:text-sm text-[#666666]">
                        Next expected settlement: <strong class="text-[#171717]" x-text="summary.next_settlement_at ? new Date(summary.next_settlement_at).toLocaleDateString() : '—'"></strong>.
                        Latest settled payout: <strong class="text-[#171717]" x-text="summary.latest_payout ? formatCurrency(summary.latest_payout.amount) + ' · ' + summary.latest_payout.reference : 'No payout yet'"></strong>
                    </p>
                </div>
                <div class="inline-flex items-center gap-1 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-1">
                    <button
                        type="button"
                        @click="activeTab='history'"
                        :class="activeTab==='history' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717]'"
                        class="rounded-xl px-3.5 py-1.5 text-xs font-extrabold transition-all cursor-pointer"
                    >
                        Payout History
                    </button>
                    <button
                        type="button"
                        @click="activeTab='details'"
                        :class="activeTab==='details' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717]'"
                        class="rounded-xl px-3.5 py-1.5 text-xs font-extrabold transition-all cursor-pointer"
                    >
                        Payout Details
                    </button>
                </div>
            </div>

            <div x-show="activeTab==='details'" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-3 max-w-lg">
                <select x-model="payoutForm.payout_method" class="w-full rounded-xl border border-[#E6E2D8] bg-white px-3.5 py-2.5 text-sm font-semibold text-[#171717] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                    <option value="bank_transfer">Bank transfer</option>
                    <option value="mobile_wallet">Mobile wallet</option>
                    <option value="cash">Cash</option>
                </select>
                <input x-model="payoutForm.payout_details" type="text" autocomplete="off" placeholder="Account or wallet details" class="block w-full rounded-xl border border-[#E6E2D8] bg-white px-3.5 py-2.5 text-sm text-[#171717] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                <button type="button" @click="savePayoutDetails()" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] px-5 py-2.5 text-xs font-extrabold text-[#FFD900] shadow-xs transition-colors cursor-pointer">Save Payout Details</button>
            </div>

            <div x-show="activeTab==='history'" class="space-y-2.5">
                <template x-for="item in payoutHistory" :key="item.id">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-3 text-xs">
                        <span class="font-semibold text-[#555555]" x-text="`${item.period_start ? new Date(item.period_start).toLocaleDateString() : '—'} – ${item.period_end ? new Date(item.period_end).toLocaleDateString() : '—'} · ${item.reference}`"></span>
                        <strong class="text-[#171717]" x-text="`${formatCurrency(item.amount)} · ${item.status} · ${item.processed_at ? new Date(item.processed_at).toLocaleDateString() : '—'}`"></strong>
                        <a x-show="item.receipt_available" :href="`/delivery/payout-history/${item.id}/receipt`" class="rounded-lg bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-1 font-extrabold text-[#171717] hover:bg-[#FFD900] transition-colors">View Receipt</a>
                    </div>
                </template>
                <p x-show="payoutHistory.length===0" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-center text-xs text-[#777777]">No payout batches yet.</p>
            </div>
        </section>

        {{-- Rider Payout Formula & Active Service Zones --}}
        <section class="rounded-[28px] bg-white border border-[#EAE0C5] p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_16px_32px_-16px_rgba(23,23,23,0.1)] space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Payout Formula &amp; Active Service Zones</h2>
                    <p class="text-xs text-[#777777]">How your rider earnings are calculated and the active delivery fee zones across the platform.</p>
                </div>
                <span x-show="compensation" x-cloak class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717]" x-text="`Base ${formatCurrency(compensation?.base_earning)} + ${formatCurrency(compensation?.per_km_rate)}/km (Min ${formatCurrency(compensation?.minimum_payout)})`"></span>
            </div>

            <div x-show="zonesLoading" class="h-20 rounded-2xl bg-[#FFFDF8] animate-pulse"></div>

            <div x-show="!zonesLoading && serviceZones.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                No active service zones are configured yet. Standard distance fallback pricing applies.
            </div>

            <div x-show="!zonesLoading && serviceZones.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <template x-for="zone in serviceZones" :key="zone.id">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-4 space-y-2 text-xs transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-display font-bold text-sm text-[#171717]" x-text="zone.name"></span>
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" x-text="'Base ' + formatCurrency(zone.base_delivery_fee)"></span>
                        </div>
                        <div x-show="zone.fee_rules && zone.fee_rules.length > 0" class="space-y-1 pt-1.5 border-t border-[#ECE8DE]">
                            <template x-for="rule in (zone.fee_rules || [])" :key="rule.id">
                                <div class="flex items-center justify-between text-[#555555]">
                                    <span x-text="`${rule.minimum_distance_km} – ${rule.maximum_distance_km ?? '∞'} km`"></span>
                                    <span class="font-bold text-[#171717]" x-text="formatCurrency(rule.fee)"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Completed Trips Breakdown (derived strictly from GET /delivery/deliveries) --}}
        <section class="rounded-[28px] bg-white border border-[#EAE0C5] p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_16px_32px_-16px_rgba(23,23,23,0.1)] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Completed Trip Breakdown</h2>
                    <p class="text-xs text-[#777777]">Per-trip earnings, distance, and COD recorded on your delivered assignments.</p>
                </div>
                <a href="{{ route('delivery.deliveries.index') }}" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] px-4 py-2 text-xs font-extrabold text-[#171717] transition-colors">
                    View All Deliveries &rarr;
                </a>
            </div>

            <div x-show="loading" class="h-32 rounded-2xl bg-[#FFFDF8] animate-pulse"></div>

            <div x-show="!loading && completedDeliveries.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-6 text-center text-xs text-[#777777]">
                No completed deliveries recorded yet. Completed trip payouts will appear here automatically.
            </div>

            <div x-show="!loading && completedDeliveries.length > 0" x-cloak class="overflow-x-auto">
                <table class="min-w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#ECE8DE] text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">
                            <th class="py-3 pr-4">Order</th>
                            <th class="py-3 pr-4">Date</th>
                            <th class="py-3 pr-4">Pickup Branch</th>
                            <th class="py-3 pr-4">Distance</th>
                            <th class="py-3 pr-4">Earning</th>
                            <th class="py-3 pr-4">COD Collected</th>
                            <th class="py-3 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F2EFE8]">
                        <template x-for="trip in completedDeliveries" :key="trip.id">
                            <tr class="hover:bg-[#FFFDF8]">
                                <td class="py-3.5 pr-4 font-bold text-[#171717]" x-text="trip.order?.order_number || ('Delivery #' + trip.id)"></td>
                                <td class="py-3.5 pr-4 text-[#555555]" x-text="trip.updated_at ? new Date(trip.updated_at).toLocaleDateString() : '—'"></td>
                                <td class="py-3.5 pr-4 text-[#555555]" x-text="trip.order?.branch?.name || '—'"></td>
                                <td class="py-3.5 pr-4 text-[#555555]">
                                    <span x-text="trip.distance_km !== null && trip.distance_km !== undefined ? Number(trip.distance_km).toFixed(2) + ' km' : '—'"></span>
                                    <span x-show="trip.distance_source" class="ml-1 text-[10px] text-[#888888]" x-text="'(' + String(trip.distance_source).replace(/_/g, ' ') + ')'"></span>
                                </td>
                                <td class="py-3.5 pr-4 font-extrabold text-[#171717]" x-text="formatCurrency(trip.delivery_earning)"></td>
                                <td class="py-3.5 pr-4 font-semibold text-[#555555]" x-text="formatCurrency(trip.cash_collected)"></td>
                                <td class="py-3.5 text-right">
                                    <a :href="`/rider/deliveries/${encodeURIComponent(trip.id)}`" class="font-bold text-[#171717] underline hover:text-[#777777]">Open</a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- COD Cash Remittances --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">COD Cash Remittances</h2>
                    <p class="text-xs text-[#777777]">
                        Outstanding COD cash owed to platform:
                        <strong class="text-[#171717]" x-text="formatCurrency(codSummary.outstanding_amount || 0)"></strong>
                    </p>
                </div>
            </div>

            <div x-show="codRemittances.length === 0" class="text-xs text-[#777777]">No COD remittances recorded yet.</div>

            <div x-show="codRemittances.length > 0" class="space-y-2">
                <template x-for="rem in codRemittances" :key="rem.id">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 text-xs">
                        <div>
                            <div class="font-bold text-[#171717]" x-text="(rem.order?.order_number || ('Remittance #' + rem.id)) + ' · ' + formatCurrency(rem.amount_collected)"></div>
                            <div class="text-[#777777]" x-text="'Status: ' + String(rem.status || '').toUpperCase() + (rem.remittance_reference ? ' · Ref: ' + rem.remittance_reference : '')"></div>
                        </div>
                        <button
                            type="button"
                            x-show="rem.status === 'pending' && Number(rem.amount_collected - rem.amount_remitted) >= 1000"
                            @click="$store.mmpayCollection.open({
                                title: 'Remit COD via MMQR',
                                subtitle: rem.order?.order_number || ('Remittance #' + rem.id),
                                initiateUrl: `/delivery/cod-remittances/${rem.id}/mmqr`,
                                onPaid: () => load(true),
                            })"
                            class="rounded-xl bg-[#DE3163] hover:bg-[#c22553] px-3.5 py-2 text-xs font-bold text-white"
                        >
                            Pay with MMQR
                        </button>
                    </div>
                </template>
            </div>
        </section>

        <x-partner-settlement-panel
            :settlements-url="route('delivery.settlements.index')"
            :preference-url="route('delivery.settlements.preference')"
            :payout-accounts-url="route('delivery.payout-accounts.index')"
            :is-biker="true"
        />
        <x-mmpay-collection-modal />
    </div>

    <script>
        window.huhuDeliveryEarnings = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                zonesLoading: true,
                error: '',
                summary: {},
                completedDeliveries: [],
                activeTab: 'history',
                payoutHistory: [],
                codRemittances: [],
                codSummary: {},
                payoutForm: { payout_method: 'bank_transfer', payout_details: '' },
                serviceZones: [],
                compensation: null,
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,

                init() {
                    this.load(false);
                },

                async load(showToast = false) {
                    this.loading = true;
                    this.zonesLoading = true;
                    this.error = '';
                    try {
                        const [earningsRes, deliveriesRes, zonesRes, historyRes, detailsRes, codRes] = await Promise.all([
                            window.axios.get(@js(route('delivery.earnings')), { headers }),
                            window.axios.get(@js(route('delivery.deliveries.index')), { headers }),
                            window.axios.get(@js(route('delivery.service-zones.index')), { headers }).catch(() => null),
                            window.axios.get(@js(route('delivery.payout-history.index')), { headers }).catch(() => null),
                            window.axios.get(@js(route('delivery.payout-details.show')), { headers }).catch(() => null),
                            window.axios.get(@js(route('delivery.cod-remittances.index')), { headers }).catch(() => null),
                        ]);
                        this.summary = earningsRes.data?.data || {};
                        const all = Array.isArray(deliveriesRes.data?.data) ? deliveriesRes.data.data : [];
                        this.completedDeliveries = all.filter((d) => d.status === 'delivered');
                        this.payoutHistory = historyRes?.data?.data?.data || [];
                        this.codRemittances = codRes?.data?.data || [];
                        this.codSummary = codRes?.data?.summary || {};
                        if (detailsRes?.data?.data) this.payoutForm = { ...this.payoutForm, ...detailsRes.data.data, payout_details: detailsRes.data.data.payout_details || '' };
                        if (zonesRes?.data?.data) {
                            this.serviceZones = zonesRes.data.data.zones || [];
                            this.compensation = zonesRes.data.data.compensation || null;
                        }
                        if (showToast) this.notify('Earnings summary refreshed.', 'success');
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load earnings summary.';
                    } finally {
                        this.loading = false;
                        this.zonesLoading = false;
                    }
                },

                async savePayoutDetails() {
                    try { await window.axios.put(@js(route('delivery.payout-details.update')), this.payoutForm, { headers }); this.notify('Payout details saved.', 'success'); }
                    catch (err) { this.notify(err?.response?.data?.message || 'Unable to save payout details.', 'error'); }
                },

                formatCurrency(amount) {
                    return `${Number(amount || 0).toLocaleString()} MMK`;
                },

                notify(message, type = 'success') {
                    this.toast = { show: true, type, message };
                    if (this.toastTimer) window.clearTimeout(this.toastTimer);
                    this.toastTimer = window.setTimeout(() => {
                        this.toast.show = false;
                    }, 4000);
                },
            };
        };
    </script>
</x-delivery-layout>