@php
    $reviewCreateUrl = Route::has('customer.reviews.create') ? route('customer.reviews.create') : url('/customer/reviews/create');
    $ordersListUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
    $restaurantShowTemplate = Route::has('customer.restaurants.show')
        ? route('customer.restaurants.show', ['slug' => '__SLUG__'])
        : url('/customer/restaurants/__SLUG__');

    $submittedReviews = \App\Models\Review::query()
        ->where('customer_id', auth()->id())
        ->with([
            'order:id,order_number,placed_at',
            'restaurantProfile:id,name,slug',
        ])
        ->latest()
        ->get()
        ->map(fn ($rev) => [
            'id' => $rev->id,
            'order_id' => $rev->order_id,
            'order_number' => $rev->order?->order_number ?? ('Order #'.$rev->order_id),
            'restaurant_name' => $rev->restaurantProfile?->name ?? 'Restaurant',
            'restaurant_slug' => $rev->restaurantProfile?->slug,
            'restaurant_rating' => (int) $rev->restaurant_rating,
            'delivery_rating' => $rev->delivery_rating !== null ? (int) $rev->delivery_rating : null,
            'comment' => $rev->comment,
            'status' => $rev->status,
            'created_at' => $rev->created_at?->toIso8601String(),
        ])
        ->values();
@endphp

<x-customer-layout title="Ratings & Feedback — HuHu Food Delivery" active-nav="reviews">
    <div x-data="huhuCustomerReviewsIndex({ initialReviews: @js($submittedReviews) })" class="space-y-6">
        {{-- Floating 3-Second Slim Notification Bar --}}
        <div
            x-show="popup.open"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
            role="status"
            aria-live="assertive"
            class="fixed top-4 inset-x-3 sm:inset-x-auto sm:right-6 z-[60] sm:w-full sm:max-w-md pointer-events-auto"
        >
            <div
                :class="popup.type === 'error'
                    ? 'bg-white border-[#FF665F]/55 text-[#171717]'
                    : 'bg-[#171717] border-[#FFD900]/70 text-white'"
                class="relative overflow-hidden rounded-2xl border shadow-huhu-card px-3.5 py-2.5"
            >
                <div class="flex items-center gap-2.5">
                    <span
                        :class="popup.type === 'error'
                            ? 'bg-[#FFF2F1] text-[#FF665F] border border-[#FF665F]/35'
                            : 'bg-[#FFD900] text-[#171717]'"
                        class="w-6 h-6 rounded-lg inline-flex items-center justify-center shrink-0"
                        aria-hidden="true"
                    >
                        <svg x-show="popup.type === 'success'" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <svg x-show="popup.type === 'error'" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                    </span>
                    <p
                        class="min-w-0 flex-1 text-xs sm:text-sm font-bold leading-tight truncate"
                        :class="popup.type === 'error' ? 'text-[#D9382F]' : 'text-white'"
                        x-text="popup.message"
                    ></p>
                    <button
                        type="button"
                        @click="closePopup()"
                        aria-label="Close notification"
                        :class="popup.type === 'error' ? 'text-[#777777] hover:text-[#171717]' : 'text-white/60 hover:text-white'"
                        class="shrink-0 p-1 rounded-lg transition-colors"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="absolute bottom-0 inset-x-0 h-0.5 bg-black/10 overflow-hidden" aria-hidden="true">
                    <template x-if="popup.open">
                        <div
                            :class="popup.type === 'error' ? 'bg-[#FF665F]' : 'bg-[#FFD900]'"
                            class="h-full origin-left"
                            style="animation: huhuReviewPopupShrink 3s linear forwards;"
                        ></div>
                    </template>
                </div>
            </div>
        </div>

        <style>
            @keyframes huhuReviewPopupShrink {
                from { transform: scaleX(1); }
                to { transform: scaleX(0); }
            }
        </style>

        {{-- Hero Header --}}
        <section class="rounded-[30px] bg-gradient-to-br from-[#171717] via-[#1F1F1F] to-[#262626] text-white p-6 sm:p-8 shadow-huhu-soft">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="max-w-xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900]/15 border border-[#FFD900]/40 px-3 py-1 text-xs font-bold text-[#FFD900] mb-3">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        <span>Ratings &amp; Feedback</span>
                    </span>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl text-white tracking-tight">My Ratings &amp; Reviews</h1>
                    <p class="mt-2 text-sm text-white/70 leading-relaxed">
                        Rate food quality and delivery service on completed orders, and review all feedback you have published.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a
                        href="{{ $reviewCreateUrl }}"
                        class="inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-extrabold text-sm px-5 py-3 shadow-huhu-btn transition-all"
                    >
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        <span>Write a Review</span>
                    </a>
                    <a
                        href="{{ $ordersListUrl }}"
                        class="inline-flex items-center gap-2 rounded-2xl bg-white/10 hover:bg-white/15 border border-white/15 text-white font-bold text-sm px-4 py-3 transition-all"
                    >
                        <span>My Orders</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Summary KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Waiting to Rate</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : pendingOrders.length"></div>
                <div class="text-xs text-[#777777] mt-0.5">Completed orders unreviewed</div>
            </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Published Reviews</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="reviews.length"></div>
                <div class="text-xs text-[#777777] mt-0.5">Total feedback submitted</div>
            </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Avg Food Rating</div>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="font-display font-bold text-3xl text-[#171717]" x-text="averageFoodRating"></span>
                    <span class="text-xs font-bold text-[#777777]" x-show="reviews.length > 0">/ 5</span>
                </div>
                <div class="text-xs text-[#777777] mt-0.5">Across your rated meals</div>
            </div>

            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Avg Delivery Rating</div>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="font-display font-bold text-3xl text-[#171717]" x-text="averageDeliveryRating"></span>
                    <span class="text-xs font-bold text-[#777777]" x-show="ratedDeliveriesCount > 0">/ 5</span>
                </div>
                <div class="text-xs text-[#777777] mt-0.5" x-text="ratedDeliveriesCount + ' delivery rating(s)'"></div>
            </div>
        </section>

        {{-- Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center gap-1.5 rounded-2xl bg-white border border-[#ECE8DE] p-1.5 shadow-xs">
                <button
                    type="button"
                    @click="activeTab = 'pending'"
                    :class="activeTab === 'pending' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#555555] hover:text-[#171717]'"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-colors"
                >
                    <span>Pending to Review</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px]"
                        :class="activeTab === 'pending' ? 'bg-[#FFD900] text-[#171717]' : 'bg-[#FFFBE6] text-[#171717]'"
                        x-text="pendingOrders.length"
                    ></span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'submitted'"
                    :class="activeTab === 'submitted' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#555555] hover:text-[#171717]'"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-colors"
                >
                    <span>My Submitted Reviews</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px]"
                        :class="activeTab === 'submitted' ? 'bg-white/15 text-white' : 'bg-[#F5F3EE] text-[#555555]'"
                        x-text="reviews.length"
                    ></span>
                </button>
            </div>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm font-bold text-[#D9382F]" x-text="error"></div>

        {{-- TAB 1: PENDING COMPLETED ORDERS TO REVIEW --}}
        <div x-show="activeTab === 'pending'" class="space-y-4">
            <div x-show="loading" class="space-y-3 animate-pulse">
                <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
                <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            </div>

            <div x-show="!loading && !error && pendingOrders.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto shadow-sm">
                <div class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <h2 class="font-display font-bold text-2xl text-[#171717]" x-text="reviews.length > 0 ? 'All completed orders reviewed!' : 'No completed orders to review yet'"></h2>
                <p class="mt-2 text-sm text-[#777777]">
                    Once an order is delivered and marked completed, it will appear here so you can rate the restaurant and delivery partner.
                </p>
                <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                    <a href="{{ $ordersListUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-5 py-3 shadow-huhu-btn">
                        View My Orders &rarr;
                    </a>
                    <button x-show="reviews.length > 0" type="button" @click="activeTab = 'submitted'" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] font-bold text-sm px-5 py-3">
                        See Published Reviews
                    </button>
                </div>
            </div>

            <div x-show="!loading && pendingOrders.length > 0" x-cloak class="space-y-4">
                <template x-for="order in pendingOrders" :key="order.id">
                    <article class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display font-bold text-base text-[#171717]" x-text="order.order_number"></span>
                                <span class="rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold px-2.5 py-0.5">Completed</span>
                                <span class="text-[11px] font-semibold text-[#777777]" x-text="formatDate(order.placed_at)"></span>
                            </div>
                            <div class="text-sm font-bold text-[#171717]" x-text="order.branch?.name || 'Restaurant Branch'"></div>
                            <div class="text-xs text-[#777777] line-clamp-1" x-text="(order.items || []).map((i) => i.quantity + '× ' + i.item_name).join(', ')"></div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="openQuickModal(order)"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-extrabold text-xs px-4 py-2.5 transition-colors"
                            >
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span>Quick Rate</span>
                            </button>
                            <a
                                :href="createUrl(order.id)"
                                class="inline-flex items-center gap-1 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] font-bold text-xs px-3.5 py-2.5 transition-colors"
                            >
                                <span>Full Form &rarr;</span>
                            </a>
                        </div>
                    </article>
                </template>
            </div>
        </div>

        {{-- TAB 2: MY SUBMITTED REVIEWS --}}
        <div x-show="activeTab === 'submitted'" x-cloak class="space-y-4">
            <div x-show="reviews.length === 0" class="rounded-[28px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto shadow-sm">
                <h2 class="font-display font-bold text-2xl text-[#171717]">No reviews submitted yet</h2>
                <p class="mt-2 text-sm text-[#777777]">Your published restaurant and delivery feedback will appear here after you rate a completed order.</p>
            </div>

            <div x-show="reviews.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="rev in reviews" :key="rev.id">
                    <article class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-3.5 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-extrabold text-[#171717]" x-text="rev.order_number"></span>
                                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 capitalize" x-text="rev.status || 'published'"></span>
                                    </div>
                                    <h3 class="mt-2 font-display font-bold text-lg text-[#171717] truncate" x-text="rev.restaurant_name"></h3>
                                </div>
                                <span class="text-[11px] font-semibold text-[#777777] shrink-0" x-text="formatDate(rev.created_at)"></span>
                            </div>

                            {{-- Star Rows --}}
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="inline-flex items-center gap-1.5 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1.5">
                                    <span class="text-[11px] font-bold text-[#777777]">Food:</span>
                                    <div class="inline-flex items-center gap-0.5" aria-hidden="true">
                                        <template x-for="s in [1,2,3,4,5]" :key="'rf-' + rev.id + '-' + s">
                                            <svg class="w-3.5 h-3.5" :class="s <= rev.restaurant_rating ? 'text-[#FFC400]' : 'text-[#DFDCD2]'" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                        </template>
                                    </div>
                                    <span class="text-xs font-extrabold text-[#171717]" x-text="rev.restaurant_rating + '/5'"></span>
                                </div>

                                <template x-if="rev.delivery_rating">
                                    <div class="inline-flex items-center gap-1.5 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1.5">
                                        <span class="text-[11px] font-bold text-[#777777]">Delivery:</span>
                                        <span class="text-xs font-extrabold text-[#171717]" x-text="rev.delivery_rating + '/5'"></span>
                                    </div>
                                </template>
                            </div>

                            <p x-show="rev.comment" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs sm:text-sm text-[#333333] leading-relaxed" x-text="rev.comment"></p>
                            <p x-show="!rev.comment" class="text-xs italic text-[#999999]">No written comment provided.</p>
                        </div>

                        <div x-show="rev.restaurant_slug" class="pt-2 border-t border-[#F2EFE7] flex justify-end">
                            <a :href="restaurantUrl(rev.restaurant_slug)" class="text-xs font-bold text-[#171717] hover:underline">
                                View Restaurant &rarr;
                            </a>
                        </div>
                    </article>
                </template>
            </div>
        </div>

        {{-- Quick Rate Modal --}}
        <div
            x-show="modal.open"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Quick Rate Order"
            @keydown.escape.window="closeQuickModal()"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-[#171717]/60 backdrop-blur-xs p-0 sm:p-4"
        >
            <div @click.outside="closeQuickModal()" class="w-full sm:max-w-lg bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#ECE8DE] shadow-huhu-card p-6 space-y-5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-extrabold text-[#171717]" x-text="modal.order?.order_number"></span>
                        <h2 class="mt-1.5 font-display font-bold text-xl text-[#171717]" x-text="'Rate ' + (modal.order?.branch?.name || 'Your Order')"></h2>
                    </div>
                    <button type="button" @click="closeQuickModal()" aria-label="Close modal" class="w-9 h-9 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] inline-flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Food Rating --}}
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Restaurant &amp; Food *</span>
                        <span class="text-xs font-extrabold text-[#171717]" x-text="ratingLabel(modal.restaurant_rating)"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <template x-for="star in [1,2,3,4,5]" :key="'qm-r-' + star">
                            <button
                                type="button"
                                @click="modal.restaurant_rating = star"
                                :aria-label="star + ' stars'"
                                :class="modal.restaurant_rating >= star ? 'bg-[#FFD900] border-[#171717] text-[#171717]' : 'bg-[#FFFDF8] border-[#E6E2D8] text-[#B8B3A6]'"
                                class="w-11 h-11 rounded-2xl border-2 inline-flex items-center justify-center transition-all"
                            >
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Delivery Rating --}}
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Delivery Partner (Optional)</span>
                        <button type="button" x-show="modal.delivery_rating" @click="modal.delivery_rating = null" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Clear</button>
                    </div>
                    <div class="flex items-center gap-2">
                        <template x-for="star in [1,2,3,4,5]" :key="'qm-d-' + star">
                            <button
                                type="button"
                                @click="modal.delivery_rating = star"
                                :aria-label="star + ' delivery stars'"
                                :class="(modal.delivery_rating || 0) >= star ? 'bg-[#171717] border-[#171717] text-[#FFD900]' : 'bg-[#FFFDF8] border-[#E6E2D8] text-[#B8B3A6]'"
                                class="w-10 h-10 rounded-xl border-2 inline-flex items-center justify-center transition-all"
                            >
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Quick Feedback Tags --}}
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777] mb-2">Quick Tags</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="tag in quickTags" :key="tag">
                            <button
                                type="button"
                                @click="appendTag(tag)"
                                class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] hover:bg-[#FFFBE6] px-3 py-1 text-xs font-bold text-[#171717] transition-colors"
                                x-text="'+ ' + tag"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- Comment --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="quick-review-comment" class="text-xs font-bold uppercase tracking-wider text-[#777777]">Comment (Optional)</label>
                        <span class="text-[11px] font-semibold text-[#777777]" x-text="modal.comment.length + ' / 1000'"></span>
                    </div>
                    <textarea
                        id="quick-review-comment"
                        rows="3"
                        maxlength="1000"
                        x-model="modal.comment"
                        placeholder="Share taste, packaging, or delivery feedback..."
                        class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    ></textarea>
                </div>

                <div x-show="modal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 px-3.5 py-2.5 text-xs font-bold text-[#D9382F]" x-text="modal.error"></div>

                <div class="flex flex-col-reverse sm:flex-row gap-2.5 pt-1">
                    <button type="button" @click="closeQuickModal()" :disabled="modal.submitting" class="flex-1 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-[#171717] font-bold text-sm py-3">Cancel</button>
                    <button type="button" @click="submitQuickReview()" :disabled="modal.submitting" class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-extrabold text-sm py-3 shadow-huhu-btn" x-text="modal.submitting ? 'Publishing...' : 'Publish Review'"></button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.huhuCustomerReviewsIndex = function (config = {}) {
            const headers = { Accept: 'application/json' };
            const createBase = @js($reviewCreateUrl);
            const restTemplate = @js($restaurantShowTemplate);
            const labels = { 1: 'Poor (1/5)', 2: 'Fair (2/5)', 3: 'Good (3/5)', 4: 'Great (4/5)', 5: 'Excellent (5/5)' };

            return {
                loading: true,
                error: '',
                activeTab: 'pending',
                completedOrders: [],
                reviews: Array.isArray(config.initialReviews) ? config.initialReviews : [],
                quickTags: ['Fresh & Hot', 'Great Taste', 'Nice Packaging', 'Fast Delivery', 'Friendly Rider'],
                popup: { open: false, type: 'success', message: '' },
                popupTimer: null,
                modal: {
                    open: false,
                    order: null,
                    restaurant_rating: 5,
                    delivery_rating: null,
                    comment: '',
                    submitting: false,
                    error: '',
                },

                get reviewedOrderIds() {
                    return new Set(this.reviews.map((r) => Number(r.order_id)));
                },

                get pendingOrders() {
                    const reviewed = this.reviewedOrderIds;
                    return this.completedOrders.filter((o) => !reviewed.has(Number(o.id)));
                },

                get averageFoodRating() {
                    if (this.reviews.length === 0) return '—';
                    const sum = this.reviews.reduce((acc, r) => acc + Number(r.restaurant_rating || 0), 0);
                    return (sum / this.reviews.length).toFixed(1);
                },

                get ratedDeliveriesCount() {
                    return this.reviews.filter((r) => r.delivery_rating !== null && r.delivery_rating !== undefined).length;
                },

                get averageDeliveryRating() {
                    const rated = this.reviews.filter((r) => r.delivery_rating !== null && r.delivery_rating !== undefined);
                    if (rated.length === 0) return '—';
                    const sum = rated.reduce((acc, r) => acc + Number(r.delivery_rating || 0), 0);
                    return (sum / rated.length).toFixed(1);
                },

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('orders.index')), { headers });
                        this.completedOrders = (res.data?.data || []).filter((o) => o.order_status === 'completed');
                        if (this.pendingOrders.length === 0 && this.reviews.length > 0) {
                            this.activeTab = 'submitted';
                        }
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load completed orders.';
                    } finally {
                        this.loading = false;
                    }
                },

                createUrl(orderId) {
                    return `${createBase}?order_id=${encodeURIComponent(orderId)}`;
                },

                restaurantUrl(slug) {
                    return restTemplate.replace('__SLUG__', encodeURIComponent(slug));
                },

                ratingLabel(val) {
                    return labels[val] || '';
                },

                formatDate(iso) {
                    if (!iso) return '';
                    try {
                        return new Date(iso).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
                    } catch (e) {
                        return '';
                    }
                },

                showPopup(type, message) {
                    if (this.popupTimer) window.clearTimeout(this.popupTimer);
                    this.popup.open = false;
                    this.$nextTick(() => {
                        this.popup = { open: true, type, message };
                        this.popupTimer = window.setTimeout(() => {
                            this.popup.open = false;
                            this.popupTimer = null;
                        }, 3000);
                    });
                },

                closePopup() {
                    if (this.popupTimer) window.clearTimeout(this.popupTimer);
                    this.popup.open = false;
                },

                openQuickModal(order) {
                    this.modal = {
                        open: true,
                        order,
                        restaurant_rating: 5,
                        delivery_rating: null,
                        comment: '',
                        submitting: false,
                        error: '',
                    };
                },

                closeQuickModal() {
                    if (this.modal.submitting) return;
                    this.modal.open = false;
                },

                appendTag(tag) {
                    const current = this.modal.comment.trim();
                    if (current.toLowerCase().includes(tag.toLowerCase())) return;
                    const next = current ? `${current}. ${tag}` : tag;
                    this.modal.comment = next.slice(0, 1000);
                },

                async submitQuickReview() {
                    if (!this.modal.order || this.modal.submitting) return;
                    this.modal.submitting = true;
                    this.modal.error = '';

                    try {
                        const payload = {
                            restaurant_rating: Number(this.modal.restaurant_rating),
                            comment: this.modal.comment.trim() || null,
                        };
                        if (this.modal.delivery_rating) {
                            payload.delivery_rating = Number(this.modal.delivery_rating);
                        }

                        const res = await window.axios.post(
                            `/orders/${encodeURIComponent(this.modal.order.id)}/review`,
                            payload,
                            { headers }
                        );

                        const created = res.data?.data || {};
                        this.reviews.unshift({
                            id: created.id || Date.now(),
                            order_id: this.modal.order.id,
                            order_number: this.modal.order.order_number,
                            restaurant_name: this.modal.order.branch?.name || 'Restaurant',
                            restaurant_slug: null,
                            restaurant_rating: Number(created.restaurant_rating ?? payload.restaurant_rating),
                            delivery_rating: created.delivery_rating ?? payload.delivery_rating ?? null,
                            comment: created.comment ?? payload.comment,
                            status: created.status || 'published',
                            created_at: created.created_at || new Date().toISOString(),
                        });

                        this.modal.open = false;
                        this.showPopup('success', 'Review published! Thank you for your feedback.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.modal.error = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to submit review.');
                        this.showPopup('error', this.modal.error);
                    } finally {
                        this.modal.submitting = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
