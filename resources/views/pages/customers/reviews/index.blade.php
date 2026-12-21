@php
    $reviewCreateUrl = Route::has('customer.reviews.create') ? route('customer.reviews.create') : url('/customer/reviews/create');
    $ordersListUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
@endphp

<x-customer-layout title="My Reviews — HuHu Food Delivery" active-nav="reviews">
    <div x-data="huhuCustomerReviewsIndex()" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Ratings &amp; Feedback
                </span>
                <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">Rate Your Completed Orders</h1>
                <p class="mt-1 text-sm text-[#777777]">Share honest feedback about food quality and delivery speed on completed orders.</p>
            </div>
            <a href="{{ $reviewCreateUrl }}" class="self-start sm:self-auto inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-5 py-3 shadow-huhu-btn transition-all">
                <span>★ Write a Review</span>
            </a>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717]" x-text="error"></div>

        <div x-show="loading" class="space-y-3 animate-pulse">
            <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
        </div>

        <div x-show="!loading && !error && completedOrders.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-12 text-center max-w-lg mx-auto">
            <h2 class="font-display font-bold text-2xl text-[#171717]">No completed orders to review yet</h2>
            <p class="mt-2 text-sm text-[#777777]">Once an order is delivered and completed, it will appear here so you can rate the restaurant and delivery partner.</p>
            <a href="{{ $ordersListUrl }}" class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn">
                View My Orders &rarr;
            </a>
        </div>

        <div x-show="!loading && completedOrders.length > 0" x-cloak class="space-y-4">
            <template x-for="order in completedOrders" :key="order.id">
                <article class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display font-bold text-base text-[#171717]" x-text="order.order_number"></span>
                            <span class="rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold px-2.5 py-0.5">Completed</span>
                        </div>
                        <div class="text-sm font-bold text-[#171717] mt-1" x-text="order.branch?.name || 'Restaurant Branch'"></div>
                        <div class="text-xs text-[#777777] mt-0.5" x-text="(order.items || []).map((i) => i.quantity + '× ' + i.item_name).join(', ')"></div>
                    </div>

                    <a :href="createUrl(order.id)" class="self-start sm:self-auto shrink-0 inline-flex items-center gap-1.5 rounded-xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-xs px-4 py-2.5 transition-colors">
                        <span>★ Rate This Order</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </article>
            </template>
        </div>
    </div>

    <script>
        window.huhuCustomerReviewsIndex = function () {
            const createBase = @js($reviewCreateUrl);

            return {
                loading: true,
                error: '',
                completedOrders: [],

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('orders.index')), { headers: { Accept: 'application/json' } });
                        this.completedOrders = (res.data?.data || []).filter((o) => o.order_status === 'completed');
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load completed orders.';
                    } finally {
                        this.loading = false;
                    }
                },

                createUrl(orderId) {
                    return `${createBase}?order_id=${encodeURIComponent(orderId)}`;
                },
            };
        };
    </script>
</x-customer-layout>
