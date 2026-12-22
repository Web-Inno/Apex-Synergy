<x-delivery-layout title="Rider Earnings — HuHu Rider" active-nav="earnings">
    <div x-data="huhuDeliveryEarnings()" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Header --}}
        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-7 shadow-huhu-card">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#FFD900]">Payout & COD Overview</p>
                    <h1 class="mt-1.5 font-display font-bold text-2xl sm:text-3xl tracking-tight text-white">
                        Rider Earnings
                    </h1>
                    <p class="mt-1 text-sm text-white/70 max-w-2xl">
                        Verified totals from your completed deliveries, distance payouts, and Cash on Delivery collections.
                    </p>
                    <x-mmpay-collection-modal />
    </div>

                <button
                    type="button"
                    @click="load(true)"
                    :disabled="loading"
                    class="self-start inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-4 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-60"
                >
                    <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span x-text="loading ? 'Refreshing...' : 'Refresh Summary'"></span>
                </button>
                <x-mmpay-collection-modal />
    </div>
        </section>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        {{-- 4 Official KPI Cards from GET /delivery/earnings --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Lifetime Earnings</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <x-mmpay-collection-modal />
    </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.total_earnings)"></div>
                <p class="mt-1 text-xs text-[#777777]">Earnings from completed deliveries</p>
                <x-mmpay-collection-modal />
    </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">This Week</span>
                    <span class="w-9 h-9 rounded-xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <x-mmpay-collection-modal />
    </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.week_earnings)"></div>
                <p class="mt-1 text-xs text-[#777777]">Asia/Yangon Monday to Sunday</p>
                <x-mmpay-collection-modal />
    </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Unsettled Balance</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </span>
                    <x-mmpay-collection-modal />
    </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.unsettled_balance)"></div>
                <p class="mt-1 text-xs text-[#777777]">Awaiting weekly payout batch</p>
                <x-mmpay-collection-modal />
    </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">COD Cash Collected</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </span>
                    <x-mmpay-collection-modal />
    </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.cash_collected)"></div>
                <p class="mt-1 text-xs text-[#777777]">Collected cash is separate from earnings</p>
                <x-mmpay-collection-modal />
    </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Latest Settled Payout</span>
                <div class="mt-3 font-display font-bold text-2xl text-[#171717]" x-text="loading ? '—' : (summary.latest_payout ? formatCurrency(summary.latest_payout.amount) : 'None yet')"></div>
                <p class="mt-1 truncate text-xs text-[#777777]" x-text="summary.latest_payout?.reference || 'No payout processed' "></p>
                <x-mmpay-collection-modal />
    </div>
        </section>

        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
            <h2 class="font-display font-bold text-lg">Payout schedule</h2>
            <p class="text-sm text-[#555]">Next expected settlement: <strong x-text="summary.next_settlement_at ? new Date(summary.next_settlement_at).toLocaleDateString() : '—'"></strong>. Latest settled payout: <strong x-text="summary.latest_payout ? formatCurrency(summary.latest_payout.amount) + ' · ' + summary.latest_payout.reference : 'No payout yet'"></strong></p>
            <div class="flex gap-2 border-b pb-2"><button @click="activeTab='history'" class="text-xs font-bold">Payout history</button><button @click="activeTab='details'" class="text-xs font-bold">Payout details</button></div>
            <div x-show="activeTab==='details'" class="space-y-2"><select x-model="payoutForm.payout_method" class="rounded-xl border p-2 text-sm"><option value="bank_transfer">Bank transfer</option><option value="mobile_wallet">Mobile wallet</option><option value="cash">Cash</option></select><input x-model="payoutForm.payout_details" type="text" autocomplete="off" placeholder="Account or wallet details" class="block w-full rounded-xl border p-2 text-sm"><button @click="savePayoutDetails()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-white">Save payout details</button></div>
            <div x-show="activeTab==='history'" class="space-y-2"><template x-for="item in payoutHistory" :key="item.id"><div class="flex flex-wrap justify-between gap-2 border rounded-xl p-3 text-xs"><span x-text="`${item.period_start ? new Date(item.period_start).toLocaleDateString() : '—'} – ${item.period_end ? new Date(item.period_end).toLocaleDateString() : '—'} · ${item.reference}`"></span><strong x-text="`${formatCurrency(item.amount)} · ${item.status} · ${item.processed_at ? new Date(item.processed_at).toLocaleDateString() : '—'}`"></strong><a x-show="item.receipt_available" :href="`/delivery/payout-history/${item.id}/receipt`" class="underline">View receipt</a></div></template><p x-show="payoutHistory.length===0" class="text-xs text-[#777]">No payout batches yet.</p></div>
        </section>

        {{-- Rider Payout Formula & Active Service Zones --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Payout Formula &amp; Active Service Zones</h2>
                    <p class="text-xs text-[#777777]">How your rider earnings are calculated and the active delivery fee zones across the platform.</p>
                    <x-mmpay-collection-modal />
    </div>
                <span x-show="compensation" x-cloak class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-extrabold text-[#171717]" x-text="`Base ${formatCurrency(compensation?.base_earning)} + ${formatCurrency(compensation?.per_km_rate)}/km (Min ${formatCurrency(compensation?.minimum_payout)})`"></span>
                <x-mmpay-collection-modal />
    </div>

            <div x-show="zonesLoading" class="h-20 rounded-2xl bg-[#FFFDF8] animate-pulse"></div>

            <div x-show="!zonesLoading && serviceZones.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                No active service zones are configured yet. Standard distance fallback pricing applies.
                <x-mmpay-collection-modal />
    </div>

            <div x-show="!zonesLoading && serviceZones.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <template x-for="zone in serviceZones" :key="zone.id">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-[#171717]" x-text="zone.name"></span>
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" x-text="'Base ' + formatCurrency(zone.base_delivery_fee)"></span>
                            <x-mmpay-collection-modal />
    </div>
                        <div x-show="zone.fee_rules && zone.fee_rules.length > 0" class="space-y-1 pt-1 border-t border-[#ECE8DE]">
                            <template x-for="rule in (zone.fee_rules || [])" :key="rule.id">
                                <div class="flex items-center justify-between text-[#555555]">
                                    <span x-text="`${rule.minimum_distance_km} – ${rule.maximum_distance_km ?? '∞'} km`"></span>
                                    <span class="font-bold text-[#171717]" x-text="formatCurrency(rule.fee)"></span>
                                    <x-mmpay-collection-modal />
    </div>
                            </template>
                            <x-mmpay-collection-modal />
    </div>
                        <x-mmpay-collection-modal />
    </div>
                </template>
                <x-mmpay-collection-modal />
    </div>
        </section>

        {{-- Completed Trips Breakdown (derived strictly from GET /delivery/deliveries) --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Completed Trip Breakdown</h2>
                    <p class="text-xs text-[#777777]">Per-trip earnings, distance, and COD recorded on your delivered assignments.</p>
                    <x-mmpay-collection-modal />
    </div>
                <a href="{{ route('delivery.deliveries.index') }}" class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717]">
                    View All Deliveries
                </a>
                <x-mmpay-collection-modal />
    </div>

            <div x-show="loading" class="h-32 rounded-2xl bg-[#FFFDF8] animate-pulse"></div>

            <div x-show="!loading && completedDeliveries.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-6 text-center text-xs text-[#777777]">
                No completed deliveries recorded yet. Completed trip payouts will appear here automatically.
                <x-mmpay-collection-modal />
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
                <x-mmpay-collection-modal />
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
