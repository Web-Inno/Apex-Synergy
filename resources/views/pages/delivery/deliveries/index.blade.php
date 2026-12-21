<x-delivery-layout title="My Deliveries — HuHu Rider" active-nav="deliveries">
    <div x-data="huhuDeliveryOrders()" class="space-y-6">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">My Deliveries</h1>
                <p class="mt-1 text-sm text-[#777777]">Update trip progress from acceptance to dropoff.</p>
            </div>
            <button type="button" @click="load()" :disabled="loading" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold disabled:opacity-60">
                <span x-text="loading ? 'Refreshing...' : 'Refresh'"></span>
            </button>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <div x-show="loading" class="h-44 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>

        <div x-show="!loading && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center">
            <p class="font-display font-bold text-lg text-[#171717]">No deliveries assigned yet</p>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="space-y-4">
            <template x-for="delivery in items" :key="delivery.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-base text-[#171717]" x-text="delivery.order?.order_number || ('Delivery #' + delivery.id)"></span>
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold uppercase text-[#171717]" x-text="String(delivery.status || '').replace(/_/g, ' ')"></span>
                            <code class="text-xs font-mono text-[#777777]" x-text="delivery.tracking_token"></code>
                        </div>
                        <span class="text-xs font-bold text-[#171717]" x-text="'Earning: ' + Number(delivery.delivery_earning || 0).toLocaleString() + ' MMK'"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-[#777777]">
                        <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3">
                            <div class="font-bold text-[#171717]">Pickup Branch</div>
                            <div x-text="delivery.order?.branch?.name || '—'"></div>
                            <div x-text="delivery.order?.branch?.address || ''"></div>
                        </div>
                        <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3">
                            <div class="font-bold text-[#171717]">Customer Dropoff</div>
                            <div x-text="(delivery.order?.recipient_name || '') + ' • ' + (delivery.order?.recipient_phone || '')"></div>
                            <div x-text="delivery.order?.delivery_address || '—'"></div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" x-show="delivery.status === 'assigned'" @click="updateStatus(delivery.id, 'accepted')" :disabled="busyId === delivery.id" class="rounded-xl bg-[#171717] text-[#FFD900] px-3.5 py-2 text-xs font-bold">Accept</button>
                        <button type="button" x-show="delivery.status === 'accepted'" @click="updateStatus(delivery.id, 'picked_up')" :disabled="busyId === delivery.id" class="rounded-xl bg-[#171717] text-[#FFD900] px-3.5 py-2 text-xs font-bold">Mark Picked Up</button>
                        <button type="button" x-show="delivery.status === 'picked_up'" @click="updateStatus(delivery.id, 'on_the_way')" :disabled="busyId === delivery.id" class="rounded-xl bg-[#FFD900] text-[#171717] px-3.5 py-2 text-xs font-bold">On The Way</button>
                        <button type="button" x-show="delivery.status === 'on_the_way'" @click="updateStatus(delivery.id, 'delivered')" :disabled="busyId === delivery.id" class="rounded-xl bg-emerald-600 text-white px-3.5 py-2 text-xs font-bold">Mark Delivered</button>
                        <button type="button" x-show="['assigned','accepted','picked_up','on_the_way'].includes(delivery.status)" @click="updateStatus(delivery.id, 'failed')" :disabled="busyId === delivery.id" class="rounded-xl bg-[#FFF2F1] text-[#FF665F] border border-[#FF665F]/40 px-3.5 py-2 text-xs font-bold">Mark Failed</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        window.huhuDeliveryOrders = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                busyId: null,
                error: '',
                items: [],
                init() { this.load(); },
                async load() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('delivery.deliveries.index')), { headers });
                        this.items = res.data?.data || [];
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load deliveries.';
                    } finally {
                        this.loading = false;
                    }
                },
                async updateStatus(id, status) {
                    this.busyId = id;
                    this.error = '';
                    try {
                        await window.axios.patch(`/delivery/deliveries/${encodeURIComponent(id)}/status`, { status }, { headers });
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to update delivery status.';
                    } finally {
                        this.busyId = null;
                    }
                },
            };
        };
    </script>
</x-delivery-layout>
