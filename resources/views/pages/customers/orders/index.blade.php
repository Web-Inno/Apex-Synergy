@php
    $restaurantsPageUrl = Route::has('customer.restaurants.index') ? route('customer.restaurants.index') : route('restaurants.index');
    $orderShowTemplate = Route::has('customer.orders.show')
        ? route('customer.orders.show', ['order' => '__ID__'])
        : url('/customer/orders/__ID__');
    $reviewCreateUrl = Route::has('customer.reviews.create') ? route('customer.reviews.create') : url('/customer/reviews/create');
    $reviewedOrderIds = \App\Models\Review::query()
        ->where('customer_id', auth()->id())
        ->pluck('order_id')
        ->map(fn ($id) => (int) $id)
        ->values();
@endphp

<x-customer-layout title="My Orders — HuHu Food Delivery" active-nav="orders">
    <div x-data="huhuCustomerOrders()" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Order History &amp; Live Tracking
                </span>
                <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">My Orders</h1>
            </div>
            <button type="button" @click="loadOrders()" class="self-start sm:self-auto rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] px-4 py-2.5 text-xs font-bold text-[#171717]">
                Refresh List
            </button>
        </div>

        {{-- Filter Tabs --}}
        <div class="flex flex-wrap gap-2">
            <template x-for="tab in tabs" :key="tab.id">
                <button
                    type="button"
                    @click="activeFilter = tab.id"
                    :class="activeFilter === tab.id ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                    class="rounded-full px-4 py-2 text-xs font-bold transition-all"
                    x-text="tab.label + ' (' + countFor(tab.id) + ')'"
                ></button>
            </template>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-5 text-sm text-[#171717] flex items-center justify-between">
            <span x-text="error"></span>
            <button type="button" @click="loadOrders()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loading" class="space-y-4 animate-pulse">
            @for ($i = 0; $i < 4; $i++)
                <div class="h-32 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
            @endfor
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && !error && filteredOrders.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-12 text-center max-w-lg mx-auto">
            <h2 class="font-display font-bold text-2xl text-[#171717]" x-text="orders.length === 0 ? 'No orders yet' : 'No orders in this category'"></h2>
            <p class="mt-2 text-sm text-[#777777]" x-text="orders.length === 0 ? 'Explore local kitchens on HuHu and enjoy fast doorstep delivery!' : 'Switch filter tabs above to view your other orders.'"></p>
            <a x-show="orders.length === 0" href="{{ $restaurantsPageUrl }}" class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn">
                Browse Restaurants &rarr;
            </a>
        </div>

        {{-- Order Cards --}}
        <div x-show="!loading && !error && filteredOrders.length > 0" x-cloak class="space-y-4">
            <template x-for="order in filteredOrders" :key="order.id">
                <article class="rounded-[26px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 sm:p-6 shadow-sm hover:shadow-huhu-soft transition-all">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display font-bold text-lg text-[#171717]" x-text="order.order_number"></span>
                                <span class="rounded-full px-3 py-0.5 text-xs font-bold capitalize" :class="statusBadge(order.order_status)" x-text="formatStatus(order.order_status)"></span>
                                <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-0.5 text-[11px] font-bold text-[#777777] uppercase" x-text="formatStatus(order.payment_method) + ' • ' + order.payment_status"></span>
                            </div>

                            <div class="text-sm font-bold text-[#171717]" x-text="order.branch?.name || 'Restaurant Branch'"></div>
                            <div class="text-xs text-[#777777]">
                                <span x-text="(order.items || []).map((i) => i.quantity + '× ' + i.item_name).join(', ') || 'Order items'"></span>
                            </div>
                            <div class="text-[11px] font-semibold text-[#777777]" x-text="'Placed: ' + formatDate(order.placed_at)"></div>
                        </div>

                        <div class="flex flex-wrap sm:flex-nowrap items-center justify-between md:justify-end gap-3 shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-[#F2EFE7]">
                            <div class="text-left md:text-right">
                                <div class="text-[11px] font-semibold text-[#777777]">Total</div>
                                <div class="font-display font-bold text-xl text-[#171717]" x-text="formatMoney(order.total_amount)"></div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span
                                    x-show="order.order_status === 'completed' && isReviewed(order.id)"
                                    class="inline-flex items-center gap-1 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold px-3 py-2"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>Reviewed</span>
                                </span>
                                <a
                                    x-show="order.order_status === 'completed' && !isReviewed(order.id)"
                                    :href="reviewUrl(order.id)"
                                    class="inline-flex items-center gap-1 rounded-xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] text-[#171717] text-xs font-bold px-3.5 py-2.5 transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                    <span>Rate Order</span>
                                </a>
                                <a
                                    :href="orderShowUrl(order.id)"
                                    class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-4 py-2.5 transition-colors"
                                >
                                    <span x-text="isActive(order.order_status) ? 'Track Order' : 'View Details'"></span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            </template>
        </div>
    </div>

    <script>
        window.huhuCustomerOrders = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($orderShowTemplate);
            const reviewCreateBase = @js($reviewCreateUrl);
            const reviewedIds = new Set(@js($reviewedOrderIds).map(Number));

            return {
                loading: true,
                error: '',
                orders: [],
                activeFilter: 'all',
                tabs: [
                    { id: 'all', label: 'All' },
                    { id: 'active', label: 'Active' },
                    { id: 'completed', label: 'Completed' },
                    { id: 'ended', label: 'Cancelled / Failed' },
                ],

                init() {
                    this.loadOrders();
                },

                isActive(status) {
                    return ['pending', 'accepted', 'preparing', 'ready_for_pickup', 'picked_up', 'on_the_way', 'delivered'].includes(status);
                },

                get filteredOrders() {
                    if (this.activeFilter === 'all') return this.orders;
                    if (this.activeFilter === 'active') return this.orders.filter((o) => this.isActive(o.order_status));
                    if (this.activeFilter === 'completed') return this.orders.filter((o) => o.order_status === 'completed');
                    return this.orders.filter((o) => ['cancelled', 'rejected', 'failed'].includes(o.order_status));
                },

                countFor(tabId) {
                    if (tabId === 'all') return this.orders.length;
                    if (tabId === 'active') return this.orders.filter((o) => this.isActive(o.order_status)).length;
                    if (tabId === 'completed') return this.orders.filter((o) => o.order_status === 'completed').length;
                    return this.orders.filter((o) => ['cancelled', 'rejected', 'failed'].includes(o.order_status)).length;
                },

                orderShowUrl(id) {
                    return showTemplate.replace('__ID__', encodeURIComponent(id));
                },

                reviewUrl(orderId) {
                    return `${reviewCreateBase}?order_id=${encodeURIComponent(orderId)}`;
                },

                isReviewed(orderId) {
                    return reviewedIds.has(Number(orderId));
                },

                formatStatus(s) {
                    return String(s || '').replace(/_/g, ' ');
                },

                statusBadge(status) {
                    if (status === 'completed') return 'bg-emerald-100 text-emerald-800';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FFF2F1] text-[#FF665F]';
                    return 'bg-[#FFFBE6] text-[#171717] border border-[#FFD900]';
                },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                formatDate(iso) {
                    if (!iso) return '';
                    try {
                        return new Date(iso).toLocaleString();
                    } catch (e) {
                        return iso;
                    }
                },

                async loadOrders() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('orders.index')), { headers });
                        this.orders = res.data?.data || [];
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load your order history.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
