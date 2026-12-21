<x-restaurant-layout title="Delivery Coverage — HuHu Partner" active-nav="coverage">
    <div x-data="{
        loading: true,
        error: null,
        data: null,
        async load() {
            this.loading = true;
            try {
                const res = await fetch('{{ route('restaurant.coverage.show') }}', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Failed to load coverage details.');
                const json = await res.json();
                this.data = json.data;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        }
    }" x-init="load()" class="space-y-6">
        <header>
            <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Delivery Coverage &amp; Location</h1>
            <p class="mt-1 text-sm text-[#777777]">View your verified branch pins, effective delivery radius, and subscription coverage limits.</p>
        </header>

        <div x-show="error" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <div x-show="!loading && data" x-cloak class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Subscription Plan</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="data.subscription_plan?.name || 'Free Tier'"></div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Max Subscription Radius</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="data.subscription_max_radius_km + ' km'"></div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Ranking Boost</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="Math.round((data.ranking_boost || 0) * 100) + '%'"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="branch in data.branches" :key="branch.id">
                    <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-2">
                        <div class="flex items-center justify-between">
                            <h2 class="font-display font-bold text-lg text-[#171717]" x-text="branch.name"></h2>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase bg-[#FFFBE6] border border-[#FFD900]" x-text="branch.location_verification_status"></span>
                        </div>
                        <p class="text-xs text-[#777777]" x-text="branch.address"></p>
                        <p class="text-xs font-semibold text-[#171717]" x-text="'Effective Radius: ' + branch.effective_radius_km + ' km (Requested: ' + branch.requested_radius_km + ' km)'"></p>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-restaurant-layout>
