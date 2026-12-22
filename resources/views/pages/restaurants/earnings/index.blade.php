<x-restaurant-layout title="Earnings — HuHu Partner" active-nav="earnings">
    <div x-data="huhuRestaurantEarnings()" class="space-y-6">
        <header>
            <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Restaurant Earnings</h1>
            <p class="mt-1 text-sm text-[#777777]">Completed order sales, platform commission, and net payout.</p>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Completed Orders</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.completed_orders ?? 0"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Gross Sales</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="Number(summary.gross_sales || 0).toLocaleString() + ' MMK'"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Commission</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="Number(summary.platform_commission || 0).toLocaleString() + ' MMK'"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Net Earnings</div>
                <div class="mt-2 font-display font-bold text-3xl text-emerald-700" x-text="Number(summary.net_earnings || 0).toLocaleString() + ' MMK'"></div>
            </div>
        </div>

        <x-partner-settlement-panel
            :settlements-url="route('restaurant.settlements.index')"
            :preference-url="route('restaurant.settlements.preference')"
            :payout-accounts-url="route('restaurant.payout-accounts.index')"
        />
    </div>

    <script>
        window.huhuRestaurantEarnings = function () {
            return {
                summary: {},
                error: '',
                async init() {
                    try {
                        const res = await window.axios.get(@js(route('restaurant.earnings')), {
                            headers: { Accept: 'application/json' },
                        });
                        this.summary = res.data?.data || {};
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load earnings.';
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
