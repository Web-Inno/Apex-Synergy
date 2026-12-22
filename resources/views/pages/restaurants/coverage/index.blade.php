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
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                    Service Radius &amp; Pins
                </div>
                <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">Delivery Coverage &amp; Location</h1>
                <p class="mt-1.5 text-sm text-white/75 max-w-2xl">View your verified branch pins, effective delivery radius, and subscription coverage limits.</p>
            </div>
        </header>

        <div x-show="error" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#D9382F]" x-text="error"></div>

        <div x-show="!loading && data" x-cloak class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Subscription Plan</div>
                    <div class="mt-2 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="data.subscription_plan?.name || 'Free Tier'"></div>
                </div>
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Max Subscription Radius</div>
                    <div class="mt-2 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="data.subscription_max_radius_km + ' km'"></div>
                </div>
                <div class="rounded-[26px] bg-gradient-to-b from-[#FFFDF2] to-[#FFF8D6] border border-[#FFD900]/70 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,208,110,0.65),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Ranking Boost</div>
                    <div class="mt-2 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="Math.round((data.ranking_boost || 0) * 100) + '%'"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="branch in data.branches" :key="branch.id">
                    <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display font-bold text-lg text-[#171717]" x-text="branch.name"></h2>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase bg-[#FFFBE6] border border-[#FFD900] text-[#171717]" x-text="branch.location_verification_status"></span>
                        </div>
                        <p class="text-xs text-[#777777]" x-text="branch.address"></p>
                        <p class="inline-flex items-center rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1.5 text-xs font-bold text-[#171717]" x-text="'Effective Radius: ' + branch.effective_radius_km + ' km (Requested: ' + branch.requested_radius_km + ' km)'"></p>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-restaurant-layout>
