<x-restaurant-layout title="Branches — HuHu Partner" active-nav="branches">
    <div x-data="huhuRestaurantBranches()" class="space-y-6">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">My Branches</h1>
                <p class="mt-1 text-sm text-[#777777]">
                    Manage kitchen locations and operating status.
                    <span class="font-semibold text-[#171717]" x-text="'Branch quota: ' + items.length + ' / ' + (meta.max_branches ?? 0)"></span>
                </p>
            </div>
            <a
                x-show="meta.can_create_branch"
                x-cloak
                href="{{ route('restaurant.branches.create') }}"
                class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold hover:bg-[#2a2a2a]"
            >
                + Add Branch
            </a>
        </header>

        <div x-show="!loading && !meta.can_create_branch" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs text-[#171717]">
            Branch creation is disabled until your restaurant is approved and has an active subscription with remaining branch quota.
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>
        <div x-show="loading" class="h-44 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>

        <div x-show="!loading && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center">
            <p class="font-display font-bold text-lg text-[#171717]">No branches created yet</p>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-for="branch in items" :key="branch.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-display font-bold text-lg text-[#171717]" x-text="branch.name"></h2>
                            <p class="text-xs text-[#777777]" x-text="branch.address"></p>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase bg-[#FFFBE6] border border-[#FFD900] text-[#171717]" x-text="branch.approval_status"></span>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase" :class="branch.operating_status === 'online' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-700'" x-text="branch.operating_status"></span>
                        </div>
                    </div>

                    <div class="text-xs text-[#777777] flex flex-wrap gap-3">
                        <span x-text="'Radius: ' + branch.delivery_radius_km + ' km'"></span>
                        <span x-text="'Min order: ' + Number(branch.minimum_order_amount || 0).toLocaleString() + ' MMK'"></span>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" @click="setStatus(branch.id, 'online')" :disabled="busyId === branch.id || branch.operating_status === 'online'" class="rounded-xl bg-emerald-600 text-white px-3 py-1.5 text-xs font-bold disabled:opacity-40">Go Online</button>
                        <button type="button" @click="setStatus(branch.id, 'busy')" :disabled="busyId === branch.id || branch.operating_status === 'busy'" class="rounded-xl bg-[#FFD900] text-[#171717] px-3 py-1.5 text-xs font-bold disabled:opacity-40">Busy</button>
                        <button type="button" @click="setStatus(branch.id, 'offline')" :disabled="busyId === branch.id || branch.operating_status === 'offline'" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] text-[#171717] px-3 py-1.5 text-xs font-bold disabled:opacity-40">Offline</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        window.huhuRestaurantBranches = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                busyId: null,
                error: '',
                items: [],
                meta: {},
                init() { this.load(); },
                async load() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('restaurant.branches.index')), { headers });
                        this.items = res.data?.data || [];
                        this.meta = res.data?.meta || {};
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load branches.';
                    } finally {
                        this.loading = false;
                    }
                },
                async setStatus(id, status) {
                    this.busyId = id;
                    this.error = '';
                    try {
                        await window.axios.patch(`/restaurant/branches/${encodeURIComponent(id)}/status`, { operating_status: status }, { headers });
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not update branch status.';
                    } finally {
                        this.busyId = null;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
