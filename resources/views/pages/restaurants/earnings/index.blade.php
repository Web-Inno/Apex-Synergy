@php
    $subscriptionsUrl = Route::has('restaurant.pages.subscriptions.index')
        ? route('restaurant.pages.subscriptions.index')
        : url('/partner/subscriptions');
@endphp

<x-restaurant-layout title="Earnings & Settlements — HuHu Partner" active-nav="earnings">
    <div
        x-data="huhuRestaurantEarningsHub(@js([
            'earningsUrl' => route('restaurant.earnings'),
            'settlementsUrl' => route('restaurant.settlements.index'),
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                        Revenue &amp; Payouts
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">Restaurant Earnings &amp; Settlements</h1>
                    <p class="mt-1.5 text-sm text-white/75">Completed order sales, platform commission, net payout, and partner settlement history.</p>
                </div>
                <div class="flex flex-wrap gap-2.5 rounded-2xl bg-white/5 border border-white/10 p-2 backdrop-blur-sm shrink-0">
                    <a href="{{ $subscriptionsUrl }}" class="rounded-xl border border-white/15 bg-white/10 hover:bg-white/20 px-4 py-2.5 text-xs font-bold text-white transition-colors">
                        Subscription Invoices &rarr;
                    </a>
                    <button type="button" @click="loadSummary(); loadSettlements(settlementsMeta.current_page || 1)" class="rounded-xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] px-4 py-2.5 text-xs font-extrabold text-[#171717] shadow-[0_3px_0_#C89F00] active:translate-y-0.5 transition-all">
                        Refresh
                    </button>
                </div>
            </div>
        </header>

        {{-- Earnings Summary Cards --}}
        <div x-show="summaryError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#D9382F]" x-text="summaryError"></div>

        <div x-show="loadingSummary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <template x-for="i in 4" :key="i"><div class="h-28 rounded-[26px] bg-white border border-[#ECE8DE] animate-pulse"></div></template>
        </div>

        <div x-show="!loadingSummary" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Completed Orders</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.completed_orders ?? 0"></div>
            </div>
            <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Gross Sales</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="formatMoney(summary.gross_sales ?? 0)"></div>
            </div>
            <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Commission</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="formatMoney(summary.platform_commission ?? 0)"></div>
            </div>
            <div class="rounded-[26px] bg-gradient-to-b from-emerald-50/70 to-white border border-emerald-200 hover:border-emerald-400 p-5 sm:p-6 shadow-[0_5px_0_rgba(167,243,208,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Net Earnings</div>
                <div class="mt-2 font-display font-bold text-3xl text-emerald-700" x-text="formatMoney(summary.net_earnings ?? 0)"></div>
            </div>
        </div>


 
    
        <x-partner-settlement-panel
            :settlements-url="route('restaurant.settlements.index')"
            :preference-url="route('restaurant.settlements.preference')"
            :payout-accounts-url="route('restaurant.payout-accounts.index')"
        />


        {{-- Settlement History Section --}}
        <section class="rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] overflow-hidden">
            <div class="p-5 border-b border-[#ECE8DE] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Settlement &amp; Payout History</h2>
                    <p class="text-xs text-[#777777]">Live payout records from the restaurant settlement ledger (`GET /restaurant/settlements`).</p>
                </div>
                <div class="flex items-center gap-2">
                    <label for="settlement-status-filter" class="sr-only">Filter by status</label>
                    <select id="settlement-status-filter" x-model="statusFilter" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-semibold text-[#171717]">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="processed">Processed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </div>

            <div x-show="settlementsError" x-cloak role="alert" class="m-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-bold text-red-700" x-text="settlementsError"></div>

            <div x-show="loadingSettlements" class="p-8 text-center text-xs font-semibold text-[#777777]">Loading settlement history…</div>

            <div x-show="!loadingSettlements && filteredSettlements.length === 0 && !settlementsError" x-cloak class="p-8 text-center space-y-1">
                <div class="font-bold text-sm text-[#171717]">No settlement records yet</div>
                <p class="text-xs text-[#777777]">Completed payout batches processed by HuHu Finance will appear here with payment references.</p>
            </div>

            {{-- Desktop Table --}}
            <div x-show="!loadingSettlements && filteredSettlements.length > 0" x-cloak class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                    <thead class="bg-[#FFFDF8] text-left uppercase tracking-wider text-[#777777]">
                        <tr>
                            <th class="px-5 py-3 font-bold">Reference</th>
                            <th class="px-5 py-3 font-bold">Period</th>
                            <th class="px-5 py-3 font-bold text-right">Amount</th>
                            <th class="px-5 py-3 font-bold">Status</th>
                            <th class="px-5 py-3 font-bold">Payment Details</th>
                            <th class="px-5 py-3 font-bold">Processed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="st in filteredSettlements" :key="st.id">
                            <tr class="hover:bg-[#FFFDF8]">
                                <td class="px-5 py-3.5 font-mono font-bold text-[#171717]" x-text="st.reference || `#${st.id}`"></td>
                                <td class="px-5 py-3.5 text-[#555555]">
                                    <span x-text="st.period_start ? formatDate(st.period_start) : '—'"></span>
                                    &ndash;
                                    <span x-text="st.period_end ? formatDate(st.period_end) : '—'"></span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-bold text-[#171717]" x-text="formatMoney(st.amount)"></td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold" :class="statusClass(st.status)" x-text="label(st.status)"></span>
                                </td>
                                <td class="px-5 py-3.5 text-[#555555]">
                                    <div x-text="st.payment_method ? label(st.payment_method) : '—'"></div>
                                    <div class="font-mono text-[11px] text-[#777777]" x-show="st.payment_reference" x-text="st.payment_reference"></div>
                                </td>
                                <td class="px-5 py-3.5 text-[#777777]" x-text="st.processed_at ? formatDateTime(st.processed_at) : formatDateTime(st.created_at)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="!loadingSettlements && filteredSettlements.length > 0" x-cloak class="md:hidden divide-y divide-[#ECE8DE]">
                <template x-for="st in filteredSettlements" :key="st.id">
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-[#171717]" x-text="st.reference || `#${st.id}`"></span>
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold" :class="statusClass(st.status)" x-text="label(st.status)"></span>
                        </div>
                        <div class="font-display font-bold text-lg text-[#171717]" x-text="formatMoney(st.amount)"></div>
                        <div class="text-[#777777]">
                            Period: <span x-text="st.period_start ? formatDate(st.period_start) : '—'"></span> &ndash; <span x-text="st.period_end ? formatDate(st.period_end) : '—'"></span>
                        </div>
                        <div class="text-[#777777]" x-show="st.payment_method || st.payment_reference" x-text="[st.payment_method ? label(st.payment_method) : null, st.payment_reference].filter(Boolean).join(' • ')"></div>
                    </div>
                </template>
            </div>

            {{-- Pagination --}}
            <div x-show="!loadingSettlements && settlementsMeta.last_page > 1" x-cloak class="px-5 py-3 border-t border-[#ECE8DE] bg-[#FFFDF8] flex items-center justify-between text-xs text-[#777777]">
                <span>Showing <strong x-text="settlementsMeta.from"></strong>–<strong x-text="settlementsMeta.to"></strong> of <strong x-text="settlementsMeta.total"></strong></span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="loadSettlements(settlementsMeta.current_page - 1)" :disabled="settlementsMeta.current_page <= 1" class="rounded-lg border border-[#DCD6C8] bg-white px-3 py-1 font-bold text-[#171717] disabled:opacity-40">Previous</button>
                    <span>Page <strong x-text="settlementsMeta.current_page"></strong> / <strong x-text="settlementsMeta.last_page"></strong></span>
                    <button type="button" @click="loadSettlements(settlementsMeta.current_page + 1)" :disabled="settlementsMeta.current_page >= settlementsMeta.last_page" class="rounded-lg border border-[#DCD6C8] bg-white px-3 py-1 font-bold text-[#171717] disabled:opacity-40">Next</button>
                </div>
            </div>
        </section>
    </div>
</x-restaurant-layout>
