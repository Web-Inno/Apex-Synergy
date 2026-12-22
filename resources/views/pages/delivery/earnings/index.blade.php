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
            </div>
        </section>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        {{-- 4 Official KPI Cards from GET /delivery/earnings --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Completed Trips</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : Number(summary.completed_deliveries || 0).toLocaleString()"></div>
                <p class="mt-1 text-xs text-[#777777]">Delivered assignments</p>
            </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Total Earnings</span>
                    <span class="w-9 h-9 rounded-xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.total_earnings)"></div>
                <p class="mt-1 text-xs text-[#777777]">Accumulated delivery payouts</p>
            </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Distance Covered</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : (Number(summary.total_distance_km || 0).toFixed(2) + ' km')"></div>
                <p class="mt-1 text-xs text-[#777777]">Total billed trip distance</p>
            </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Cash Collected (COD)</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 inline-flex items-center justify-center" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : formatCurrency(summary.cash_collected)"></div>
                <p class="mt-1 text-xs text-[#777777]">Cash collected on delivery</p>
            </div>
        </section>

        {{-- Settlement History Limitation Notice --}}
        <section class="rounded-[24px] bg-[#FFFBE6] border border-[#FFD900] p-4 sm:p-5 flex items-start gap-3">
            <span class="w-9 h-9 rounded-xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </span>
            <div class="text-xs sm:text-sm text-[#171717]">
                <p class="font-extrabold">Settlement & Withdrawal History</p>
                <p class="mt-0.5 text-[#555555] leading-relaxed">
                    Settlement batches are processed by operations administrators. A self-service rider payout or bank withdrawal history endpoint is not currently available; for settlement inquiries, contact Support.
                </p>
            </div>
        </section>

        {{-- Rider Payout Formula & Active Service Zones --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Payout Formula &amp; Active Service Zones</h2>
                    <p class="text-xs text-[#777777]">How your rider earnings are calculated and the active delivery fee zones across the platform.</p>
                </div>
                <span x-show="compensation" x-cloak class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-extrabold text-[#171717]" x-text="`Base ${formatCurrency(compensation?.base_earning)} + ${formatCurrency(compensation?.per_km_rate)}/km (Min ${formatCurrency(compensation?.minimum_payout)})`"></span>
            </div>

            <div x-show="zonesLoading" class="h-20 rounded-2xl bg-[#FFFDF8] animate-pulse"></div>

            <div x-show="!zonesLoading && serviceZones.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                No active service zones are configured yet. Standard distance fallback pricing applies.
            </div>

            <div x-show="!zonesLoading && serviceZones.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <template x-for="zone in serviceZones" :key="zone.id">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-[#171717]" x-text="zone.name"></span>
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" x-text="'Base ' + formatCurrency(zone.base_delivery_fee)"></span>
                        </div>
                        <div x-show="zone.fee_rules && zone.fee_rules.length > 0" class="space-y-1 pt-1 border-t border-[#ECE8DE]">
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
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Completed Trip Breakdown</h2>
                    <p class="text-xs text-[#777777]">Per-trip earnings, distance, and COD recorded on your delivered assignments.</p>
                </div>
                <a href="{{ route('delivery.deliveries.index') }}" class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717]">
                    View All Deliveries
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

        <x-partner-settlement-panel
            :settlements-url="route('delivery.settlements.index')"
            :preference-url="route('delivery.settlements.preference')"
            :payout-accounts-url="route('delivery.payout-accounts.index')"
            :is-biker="true"
        />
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
                        const [earningsRes, deliveriesRes, zonesRes] = await Promise.all([
                            window.axios.get(@js(route('delivery.earnings')), { headers }),
                            window.axios.get(@js(route('delivery.deliveries.index')), { headers }),
                            window.axios.get(@js(route('delivery.service-zones.index')), { headers }).catch(() => null),
                        ]);
                        this.summary = earningsRes.data?.data || {};
                        const all = Array.isArray(deliveriesRes.data?.data) ? deliveriesRes.data.data : [];
                        this.completedDeliveries = all.filter((d) => d.status === 'delivered');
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
