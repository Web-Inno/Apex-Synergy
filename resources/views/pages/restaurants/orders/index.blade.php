@php
    $orderShowTemplate = route('restaurant.pages.orders.show', ['order' => '__ID__']);
    $profileId = $profile?->id;
@endphp

<x-restaurant-layout title="Live Orders — HuHu Partner" active-nav="orders">
    <div x-data="huhuRestaurantOrdersIndex()" @beforeunload.window="cleanupRealtime()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717]">
                        Kitchen Order Queue
                    </span>
                    <span x-show="realtimeActive" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
                        <span>Live Connected</span>
                    </span>
                </div>
                <h1 class="font-display font-bold text-3xl text-[#171717] tracking-tight">Live Orders</h1>
                <p class="mt-1 text-sm text-[#777777]">Accept incoming orders, update kitchen preparation progress, and prepare pickups.</p>
            </div>

            <button type="button" @click="loadOrders()" :disabled="loading" class="self-start sm:self-auto inline-flex items-center gap-2 rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] px-4 py-2.5 text-xs font-bold text-[#171717] transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                </svg>
                <span>Refresh Queue</span>
            </button>
        </div>

        {{-- Search & Status Filter Bar --}}
        <div class="space-y-3">
            <div class="flex flex-wrap gap-2">
                <template x-for="tab in tabs" :key="tab.id">
                    <button
                        type="button"
                        @click="statusFilter = tab.id"
                        :class="statusFilter === tab.id ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                        class="rounded-full px-3.5 py-2 text-xs font-bold transition-all"
                        x-text="tab.label + ' (' + countFor(tab.id) + ')'"
                    ></button>
                </template>
            </div>

            <div class="max-w-md">
                <label for="order-search" class="sr-only">Search orders</label>
                <input
                    id="order-search"
                    type="search"
                    x-model="search"
                    placeholder="Search by order number, customer, or branch..."
                    class="w-full rounded-2xl bg-white border border-[#E6E2D8] px-4 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                />
            </div>
        </div>

        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
            <span x-text="loadError"></span>
            <button type="button" @click="loadOrders()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="space-y-4 animate-pulse">
            @for ($i = 0; $i < 4; $i++)
                <div class="h-36 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            @endfor
        </div>

        {{-- Empty --}}
        <div x-show="!loading && !loadError && filteredOrders.length === 0" x-cloak>
            <x-restaurant-empty-state
                title="No matching orders"
                description="Orders placed by customers for your branches will appear in this queue."
            />
        </div>

        {{-- Orders List --}}
        <div x-show="!loading && filteredOrders.length > 0" x-cloak class="space-y-4">
            <template x-for="order in filteredOrders" :key="order.id">
                <article class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 sm:p-6 shadow-sm transition-all space-y-4">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display font-bold text-lg text-[#171717]" x-text="order.order_number"></span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="badgeClass(order.order_status)">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="dotClass(order.order_status)" aria-hidden="true"></span>
                                    <span x-text="formatStatus(order.order_status)"></span>
                                </span>
                                <span x-show="order.delivery?.status" class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-0.5 text-[11px] font-semibold text-[#777777] capitalize" x-text="'Delivery: ' + formatStatus(order.delivery?.status)"></span>
                            </div>

                            <p class="text-xs sm:text-sm text-[#777777]">
                                <span class="font-bold text-[#171717]" x-text="order.recipient_name || 'Customer'"></span>
                                <span class="mx-1">/</span>
                                <span x-text="order.branch?.name || 'Branch'"></span>
                                <span class="mx-1">/</span>
                                <span x-text="formatDate(order.placed_at)"></span>
                            </p>

                            <div class="flex flex-wrap gap-1.5 pt-1">
                                <template x-for="item in (order.items || [])" :key="item.id">
                                    <span class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1 text-xs font-semibold text-[#171717]" x-text="item.quantity + 'x ' + item.item_name + (item.variant_name ? ' (' + item.variant_name + ')' : '')"></span>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-col sm:items-end justify-between gap-2 shrink-0">
                            <div class="font-display font-bold text-xl text-[#171717]" x-text="formatMoney(order.total_amount)"></div>
                            <div class="text-xs text-[#777777] uppercase font-semibold" x-text="formatStatus(order.payment_method) + ' / ' + order.payment_status"></div>
                        </div>
                    </div>

                    {{-- Action Controls (Strictly Valid State-Machine Transitions Only) --}}
                    <div class="pt-4 border-t border-[#ECE8DE] flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                x-show="order.order_status === 'pending'"
                                type="button"
                                :disabled="busyOrderId === order.id"
                                @click="transitionOrder(order, 'accepted')"
                                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] text-xs font-bold px-4 py-2 transition-colors"
                                x-text="busyOrderId === order.id ? 'Updating...' : 'Accept Order'"
                            ></button>

                            <button
                                x-show="order.order_status === 'accepted'"
                                type="button"
                                :disabled="busyOrderId === order.id"
                                @click="transitionOrder(order, 'preparing')"
                                class="rounded-xl bg-[#FFD900] hover:bg-[#FFC400] disabled:opacity-50 text-[#171717] text-xs font-bold px-4 py-2 transition-colors"
                                x-text="busyOrderId === order.id ? 'Updating...' : 'Start Preparing'"
                            ></button>

                            <button
                                x-show="order.order_status === 'preparing'"
                                type="button"
                                :disabled="busyOrderId === order.id"
                                @click="transitionOrder(order, 'ready_for_pickup')"
                                class="rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold px-4 py-2 transition-colors"
                                x-text="busyOrderId === order.id ? 'Updating...' : 'Mark Ready for Pickup'"
                            ></button>

                            <button
                                x-show="order.order_status === 'pending'"
                                type="button"
                                :disabled="busyOrderId === order.id"
                                @click="openReasonModal(order, 'rejected')"
                                class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 hover:bg-[#FF665F] hover:text-white disabled:opacity-50 text-[#D9382F] text-xs font-bold px-3.5 py-2 transition-colors"
                            >
                                Reject
                            </button>

                            <button
                                x-show="['pending', 'accepted', 'preparing'].includes(order.order_status)"
                                type="button"
                                :disabled="busyOrderId === order.id"
                                @click="openReasonModal(order, 'cancelled')"
                                class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#FF665F] hover:text-[#D9382F] disabled:opacity-50 text-[#777777] text-xs font-bold px-3.5 py-2 transition-colors"
                            >
                                Cancel Order
                            </button>
                        </div>

                        <a :href="showUrl(order.id)" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2">
                            View Details
                        </a>
                    </div>
                </article>
            </template>
        </div>

        {{-- =========================================================
             MODAL: REJECT / CANCEL ORDER WITH REMARKS
        ========================================================== --}}
        <x-restaurant-modal
            show="reasonModalOpen"
            title="Confirm Order Status Change"
            description="Provide optional remarks for the customer and order history."
            max-width="md"
        >
            <div class="space-y-4">
                <div class="text-sm text-[#171717]">
                    You are about to mark order <strong x-text="reasonTarget?.order_number"></strong> as
                    <strong class="uppercase text-[#D9382F]" x-text="reasonStatus"></strong>.
                </div>

                <div x-show="reasonError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="reasonError"></div>

                <div>
                    <label for="order-remarks" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Remarks (Optional)</label>
                    <textarea id="order-remarks" rows="3" maxlength="500" x-model="reasonRemarks" placeholder="e.g. Out of key ingredients or kitchen closed early..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="reasonModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Keep Order</button>
                <button type="button" :disabled="submittingReason" @click="submitReasonTransition()" class="rounded-2xl bg-[#FF665F] hover:brightness-95 disabled:opacity-50 text-white font-bold text-sm px-5 py-2.5" x-text="submittingReason ? 'Updating...' : (reasonStatus === 'rejected' ? 'Confirm Reject' : 'Confirm Cancel')"></button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantOrdersIndex = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($orderShowTemplate);
            const profileId = @js($profileId);

            return {
                loading: true,
                loadError: '',
                orders: [],
                statusFilter: 'all',
                search: '',
                busyOrderId: null,
                tabs: [
                    { id: 'all', label: 'All Orders' },
                    { id: 'pending', label: 'Pending' },
                    { id: 'accepted', label: 'Accepted' },
                    { id: 'preparing', label: 'Preparing' },
                    { id: 'ready_for_pickup', label: 'Ready for Pickup' },
                    { id: 'completed', label: 'Completed' },
                    { id: 'cancelled', label: 'Cancelled' },
                    { id: 'rejected', label: 'Rejected' },
                ],

                reasonModalOpen: false,
                reasonTarget: null,
                reasonStatus: 'rejected',
                reasonRemarks: '',
                submittingReason: false,
                reasonError: '',

                realtimeActive: false,
                unsubscribeRealtime: null,
                toast: { show: false, type: 'success', message: '' },

                init() {
                    this.loadOrders();
                    if (profileId && window.apexRealtime && typeof window.apexRealtime.subscribeRestaurant === 'function') {
                        this.unsubscribeRealtime = window.apexRealtime.subscribeRestaurant(profileId, {
                            onOrderPlaced: () => {
                                this.loadOrders();
                                this.notify('success', 'New incoming order received.');
                            },
                            onOrderStatusUpdated: () => this.loadOrders(),
                            onDeliveryPartnerAssigned: () => this.loadOrders(),
                        });
                        this.realtimeActive = Boolean(window.Echo);
                    }
                },

                cleanupRealtime() {
                    if (typeof this.unsubscribeRealtime === 'function') {
                        this.unsubscribeRealtime();
                        this.unsubscribeRealtime = null;
                    }
                },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                countFor(id) {
                    if (id === 'all') return this.orders.length;
                    return this.orders.filter((o) => o.order_status === id).length;
                },

                get filteredOrders() {
                    const q = this.search.trim().toLowerCase();
                    return this.orders.filter((o) => {
                        if (this.statusFilter !== 'all' && o.order_status !== this.statusFilter) return false;
                        if (q) {
                            const hay = [o.order_number, o.recipient_name, o.branch?.name].filter(Boolean).join(' ').toLowerCase();
                            if (!hay.includes(q)) return false;
                        }
                        return true;
                    });
                },

                showUrl(id) { return showTemplate.replace('__ID__', encodeURIComponent(id)); },
                formatStatus(s) { return String(s || '').replace(/_/g, ' '); },
                formatMoney(a) { return Number(a || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK'; },
                formatDate(iso) { if (!iso) return ''; try { return new Date(iso).toLocaleString(); } catch (e) { return iso; } },

                badgeClass(status) {
                    if (['completed', 'delivered'].includes(status)) return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                },

                dotClass(status) {
                    if (['completed', 'delivered'].includes(status)) return 'bg-emerald-500';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FF665F]';
                    return 'bg-[#FFC400]';
                },

                async loadOrders() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const res = await window.axios.get(@js(route('restaurant.orders.index')), { headers });
                        this.orders = res.data?.data || [];
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load orders.';
                    } finally {
                        this.loading = false;
                    }
                },

                async transitionOrder(order, nextStatus) {
                    this.busyOrderId = order.id;
                    try {
                        const res = await window.axios.patch(`/restaurant/orders/${order.id}/status`, { status: nextStatus }, { headers });
                        order.order_status = res.data?.data?.order_status || nextStatus;
                        this.notify('success', `Order ${order.order_number} marked as ${this.formatStatus(order.order_status)}.`);
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not update order status.');
                    } finally {
                        this.busyOrderId = null;
                    }
                },

                openReasonModal(order, status) {
                    this.reasonTarget = order;
                    this.reasonStatus = status;
                    this.reasonRemarks = '';
                    this.reasonError = '';
                    this.reasonModalOpen = true;
                },

                async submitReasonTransition() {
                    if (!this.reasonTarget) return;
                    this.submittingReason = true;
                    this.reasonError = '';
                    try {
                        const payload = { status: this.reasonStatus };
                        if (this.reasonRemarks.trim()) payload.remarks = this.reasonRemarks.trim();
                        const res = await window.axios.patch(`/restaurant/orders/${this.reasonTarget.id}/status`, payload, { headers });
                        this.reasonTarget.order_status = res.data?.data?.order_status || this.reasonStatus;
                        this.reasonModalOpen = false;
                        this.notify('success', `Order ${this.reasonTarget.order_number} updated.`);
                    } catch (err) {
                        this.reasonError = err?.response?.data?.message || 'Could not update order status.';
                    } finally {
                        this.submittingReason = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
