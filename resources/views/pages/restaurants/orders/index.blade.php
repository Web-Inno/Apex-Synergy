<x-restaurant-layout title="Incoming Orders — HuHu Partner" active-nav="orders">
    <div x-data="huhuRestaurantOrders()" class="space-y-6">
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                        <span class="w-2 h-2 rounded-full bg-[#FFD900] animate-pulse"></span>
                        Live Kitchen Queue
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">Restaurant Orders</h1>
                    <p class="mt-1.5 text-sm text-white/75 max-w-xl">Accept incoming orders and update kitchen preparation milestones in real time.</p>
                </div>
                <button type="button" @click="load()" :disabled="loading" class="self-start sm:self-center inline-flex items-center gap-2 rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all disabled:opacity-60">
                    <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Refresh</span>
                </button>
            </div>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#D9382F] shadow-sm" x-text="error"></div>
        <div x-show="loading" class="h-44 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        <div x-show="!loading && items.length === 0" x-cloak>
            <x-restaurant-empty-state
                title="No orders yet"
                description="Incoming customer orders across your active branches will appear here as soon as they are placed."
            />
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="space-y-4">
            <template x-for="order in items" :key="order.id">
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display font-bold text-base sm:text-lg text-[#171717]" x-text="order.order_number"></span>
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-extrabold uppercase text-[#171717]" x-text="String(order.order_status || '').replace(/_/g, ' ')"></span>
                            <span class="text-xs font-semibold text-[#777777]" x-text="order.branch?.name || ''"></span>
                        </div>
                        <span class="font-display font-bold text-base text-[#171717] rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1" x-text="Number(order.total_amount || 0).toLocaleString() + ' MMK'"></span>
                    </div>

                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs text-[#555555] space-y-1.5">
                        <template x-for="item in (order.items || [])" :key="item.id">
                            <div class="font-semibold" x-text="item.quantity + '× ' + item.item_name + (item.variant_name ? ' (' + item.variant_name + ')' : '')"></div>
                        </template>
                    </div>

                    <div class="flex flex-wrap gap-2.5 pt-1">
                        <button type="button" x-show="order.order_status === 'pending'" @click="setStatus(order.id, 'accepted')" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2 text-xs font-extrabold shadow-[0_3px_0_#000] active:translate-y-0.5 transition-all">Accept</button>
                        <button type="button" x-show="order.order_status === 'pending'" @click="setStatus(order.id, 'rejected')" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 hover:bg-[#FF665F] hover:text-white text-[#D9382F] px-4 py-2 text-xs font-extrabold transition-colors">Reject</button>
                        <button type="button" x-show="order.order_status === 'accepted'" @click="setStatus(order.id, 'preparing')" class="rounded-xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] text-[#171717] px-4 py-2 text-xs font-extrabold shadow-[0_3px_0_#C89F00] active:translate-y-0.5 transition-all">Start Preparing</button>
                        <button type="button" x-show="order.order_status === 'preparing'" @click="setStatus(order.id, 'ready_for_pickup')" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-xs font-extrabold shadow-[0_3px_0_#047857] active:translate-y-0.5 transition-all">Ready for Pickup</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        window.huhuRestaurantOrders = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                error: '',
                items: [],
                init() { this.load(); },
                async load() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('restaurant.orders.index')), { headers });
                        this.items = res.data?.data || [];
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load orders.';
                    } finally {
                        this.loading = false;
                    }
                },
                async setStatus(id, status) {
                    this.error = '';
                    try {
                        const res = await window.axios.patch(`/restaurant/orders/${encodeURIComponent(id)}/status`, { status }, { headers });
                        const updatedStatus = res?.data?.data?.order_status || status;
                        window.huhuOrderAlerts?.syncOrderStatus(id, updatedStatus);
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not update order status.';
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
