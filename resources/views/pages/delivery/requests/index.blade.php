<x-delivery-layout title="Dispatch Requests — HuHu Rider" active-nav="requests">
    <div x-data="huhuDeliveryRequests()" class="space-y-6">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Dispatch Requests</h1>
                <p class="mt-1 text-sm text-[#777777]">Nearby delivery offers sent to you. Accept before the offer expires.</p>
            </div>
            <button type="button" @click="load()" :disabled="loading" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold disabled:opacity-60">
                <span x-text="loading ? 'Refreshing...' : 'Refresh Offers'"></span>
            </button>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>
        <div x-show="notice" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs font-bold text-[#171717]" x-text="notice"></div>

        <div x-show="loading" class="h-40 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>

        <div x-show="!loading && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center">
            <p class="font-display font-bold text-lg text-[#171717]">No dispatch requests yet</p>
            <p class="mt-1 text-xs text-[#777777]">Go online from your Rider Hub to receive nearby delivery offers.</p>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="space-y-4">
            <template x-for="item in items" :key="item.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-base text-[#171717]" x-text="item.order?.order_number || ('Offer #' + item.id)"></span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase" :class="item.status === 'pending' ? 'bg-[#FFFBE6] border border-[#FFD900] text-[#171717]' : 'bg-gray-100 text-gray-700'" x-text="item.status"></span>
                        </div>
                        <p class="text-xs text-[#777777]">
                            Pickup: <strong class="text-[#171717]" x-text="item.order?.branch?.name || 'Restaurant Branch'"></strong>
                            <span x-show="item.order?.branch?.address" x-text="' — ' + item.order.branch.address"></span>
                        </p>
                        <p class="text-xs text-[#777777]">
                            Delivery Fee: <strong class="text-[#171717]" x-text="Number(item.order?.delivery_fee || 0).toLocaleString() + ' MMK'"></strong>
                            <span x-show="item.expires_at" x-text="' • Expires: ' + new Date(item.expires_at).toLocaleTimeString()"></span>
                        </p>
                    </div>

                    <div x-show="item.status === 'pending'" class="flex items-center gap-2.5">
                        <button type="button" @click="respond(item.id, 'accepted')" :disabled="busyId === item.id" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-bold disabled:opacity-50">
                            Accept
                        </button>
                        <button type="button" @click="respond(item.id, 'rejected')" :disabled="busyId === item.id" class="rounded-xl bg-[#FFF2F1] text-[#FF665F] border border-[#FF665F]/40 px-4 py-2.5 text-xs font-bold disabled:opacity-50">
                            Decline
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        window.huhuDeliveryRequests = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                busyId: null,
                error: '',
                notice: '',
                items: [],
                init() { this.load(); },
                async load() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('delivery.requests.index')), { headers });
                        this.items = res.data?.data || [];
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load dispatch requests.';
                    } finally {
                        this.loading = false;
                    }
                },
                async respond(id, action) {
                    this.busyId = id;
                    this.error = '';
                    this.notice = '';
                    try {
                        await window.axios.patch(`/delivery/requests/${encodeURIComponent(id)}/respond`, { action }, { headers });
                        this.notice = action === 'accepted' ? 'Offer accepted! Check My Deliveries to start the trip.' : 'Offer declined.';
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not respond to offer.';
                    } finally {
                        this.busyId = null;
                    }
                },
            };
        };
    </script>
</x-delivery-layout>
