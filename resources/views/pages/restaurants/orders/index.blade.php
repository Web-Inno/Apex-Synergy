<x-restaurant-layout title="Incoming Orders — HuHu Partner" active-nav="orders">
    <div x-data="huhuRestaurantOrders()" class="space-y-6">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Restaurant Orders</h1>
                <p class="mt-1 text-sm text-[#777777]">Accept incoming orders and update kitchen preparation milestones.</p>
            </div>
            <button type="button" @click="load()" :disabled="loading" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold">Refresh</button>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>
        <div x-show="loading" class="h-44 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        <div x-show="!loading && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">No orders yet.</div>

        <div x-show="!loading && items.length > 0" x-cloak class="space-y-4">
            <template x-for="order in items" :key="order.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-base text-[#171717]" x-text="order.order_number"></span>
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold uppercase text-[#171717]" x-text="String(order.order_status || '').replace(/_/g, ' ')"></span>
                            <span class="text-xs text-[#777777]" x-text="order.branch?.name || ''"></span>
                        </div>
                        <span class="font-bold text-sm text-[#171717]" x-text="Number(order.total_amount || 0).toLocaleString() + ' MMK'"></span>
                    </div>

                    <div class="text-xs text-[#777777] space-y-1">
                        <template x-for="item in (order.items || [])" :key="item.id">
                            <div x-text="item.quantity + '× ' + item.item_name + (item.variant_name ? ' (' + item.variant_name + ')' : '')"></div>
                        </template>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" x-show="order.order_status === 'pending'" @click="setStatus(order.id, 'accepted')" class="rounded-xl bg-[#171717] text-[#FFD900] px-3.5 py-2 text-xs font-bold">Accept</button>
                        <button type="button" x-show="order.order_status === 'pending'" @click="setStatus(order.id, 'rejected')" class="rounded-xl bg-[#FFF2F1] text-[#FF665F] px-3.5 py-2 text-xs font-bold">Reject</button>
                        <button type="button" x-show="order.order_status === 'accepted'" @click="setStatus(order.id, 'preparing')" class="rounded-xl bg-[#FFD900] text-[#171717] px-3.5 py-2 text-xs font-bold">Start Preparing</button>
                        <button type="button" x-show="order.order_status === 'preparing'" @click="setStatus(order.id, 'ready_for_pickup')" class="rounded-xl bg-emerald-600 text-white px-3.5 py-2 text-xs font-bold">Ready for Pickup</button>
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
