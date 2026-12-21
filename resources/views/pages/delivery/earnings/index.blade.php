<x-delivery-layout title="Earnings — HuHu Rider" active-nav="earnings">
    <div x-data="huhuDeliveryEarnings()" class="space-y-6">
        <header>
            <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Rider Earnings</h1>
            <p class="mt-1 text-sm text-[#777777]">Summary of completed deliveries, distance payouts, and cash collected.</p>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Completed Trips</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.completed_deliveries ?? 0"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Total Earnings</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="Number(summary.total_earnings || 0).toLocaleString() + ' MMK'"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Distance Covered</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="Number(summary.total_distance_km || 0).toFixed(2) + ' km'"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Cash Collected</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="Number(summary.cash_collected || 0).toLocaleString() + ' MMK'"></div>
            </div>
        </div>
    </div>

    <script>
        window.huhuDeliveryEarnings = function () {
            return {
                summary: {},
                error: '',
                async init() {
                    try {
                        const res = await window.axios.get(@js(route('delivery.earnings')), {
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
</x-delivery-layout>
