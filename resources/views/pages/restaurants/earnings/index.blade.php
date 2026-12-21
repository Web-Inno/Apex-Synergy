<x-restaurant-layout title="Earnings — HuHu Partner" active-nav="earnings">
    <div x-data="huhuRestaurantEarnings()" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Revenue Summary
                </span>
                <h1 class="font-display font-bold text-3xl text-[#171717] tracking-tight">Kitchen Earnings</h1>
                <p class="mt-1 text-sm text-[#777777]">Aggregated revenue, platform commission, and net earnings from completed orders.</p>
            </div>

            <button type="button" @click="loadEarnings()" :disabled="loading" class="self-start sm:self-auto inline-flex items-center gap-2 rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                </svg>
                <span>Refresh</span>
            </button>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
            <span x-text="error"></span>
            <button type="button" @click="loadEarnings()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-pulse">
            @for ($i = 0; $i < 4; $i++)
                <div class="h-32 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            @endfor
        </div>

        {{-- KPI Cards --}}
        <div x-show="!loading && !error" x-cloak class="space-y-6">
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Completed Orders</div>
                    <div class="mt-3 font-display font-bold text-3xl text-[#171717]" x-text="data.completed_orders"></div>
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Gross Sales</div>
                    <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="formatMoney(data.gross_sales)"></div>
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Platform Commission</div>
                    <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#D9382F]" x-text="formatMoney(data.platform_commission)"></div>
                </div>

                <div class="rounded-[24px] bg-[#171717] text-white p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#FFD900]">Net Earnings</div>
                    <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-white" x-text="formatMoney(data.net_earnings)"></div>
                </div>
            </section>

            {{-- Empty State when 0 completed orders --}}
            <div x-show="Number(data.completed_orders || 0) === 0">
                <x-restaurant-empty-state
                    title="No completed order earnings yet"
                    description="Earnings are calculated automatically from completed orders across your restaurant branches."
                />
            </div>

            {{-- Visual Revenue Breakdown Bar --}}
            <section x-show="Number(data.gross_sales || 0) > 0" class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Revenue Breakdown</h2>
                    <span class="text-xs font-bold text-[#777777]" x-text="'Net Share: ' + netPercent + '%'"></span>
                </div>

                <div class="w-full h-4 rounded-full bg-[#FFF2F1] overflow-hidden flex">
                    <div class="h-full bg-[#FFD900] transition-all duration-300" :style="'width: ' + netPercent + '%'"></div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 text-xs font-semibold">
                    <span class="inline-flex items-center gap-2 text-[#171717]">
                        <span class="w-3 h-3 rounded-full bg-[#FFD900]" aria-hidden="true"></span>
                        <span x-text="'Net Earnings (' + formatMoney(data.net_earnings) + ')'"></span>
                    </span>
                    <span class="inline-flex items-center gap-2 text-[#777777]">
                        <span class="w-3 h-3 rounded-full bg-[#FF665F]" aria-hidden="true"></span>
                        <span x-text="'Platform Commission (' + formatMoney(data.platform_commission) + ')'"></span>
                    </span>
                </div>
            </section>
        </div>
    </div>

    <script>
        window.huhuRestaurantEarnings = function () {
            return {
                loading: true,
                error: '',
                data: { completed_orders: 0, gross_sales: 0, platform_commission: 0, net_earnings: 0 },

                init() { this.loadEarnings(); },

                get netPercent() {
                    const gross = Number(this.data.gross_sales || 0);
                    if (gross <= 0) return 0;
                    return Math.max(0, Math.min(100, Math.round((Number(this.data.net_earnings || 0) / gross) * 100)));
                },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                async loadEarnings() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('restaurant.earnings')), { headers: { Accept: 'application/json' } });
                        this.data = res.data?.data || this.data;
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load earnings data.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
