@php
    $preselectedOrderId = isset($order)
        ? (is_object($order) ? $order->id : $order)
        : (request()->query('order_id', ''));
    $reviewsIndexUrl = Route::has('customer.reviews.index') ? route('customer.reviews.index') : url('/customer/reviews');
    $ordersIndexUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');

    $existingReviewsByOrder = \App\Models\Review::query()
        ->where('customer_id', auth()->id())
        ->get(['id', 'order_id', 'restaurant_rating', 'delivery_rating', 'comment', 'created_at'])
        ->keyBy('order_id')
        ->map(fn ($r) => [
            'id' => $r->id,
            'order_id' => $r->order_id,
            'restaurant_rating' => (int) $r->restaurant_rating,
            'delivery_rating' => $r->delivery_rating !== null ? (int) $r->delivery_rating : null,
            'comment' => $r->comment,
            'created_at' => $r->created_at?->toIso8601String(),
        ]);
@endphp

<x-customer-layout title="Write a Review — HuHu Food Delivery" active-nav="reviews">
    <div x-data="huhuCustomerReviewCreate({ preselectedOrderId: @js($preselectedOrderId), existingReviews: @js($existingReviewsByOrder) })" class="max-w-2xl mx-auto space-y-6">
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
                            style="animation: huhuReviewCreateShrink 3s linear forwards;"
                        ></div>
                    </template>
                </div>
            </div>
        </div>

        <style>
            @keyframes huhuReviewCreateShrink {
                from { transform: scaleX(1); }
                to { transform: scaleX(0); }
            }
        </style>

        <div>
            <a href="{{ $reviewsIndexUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Ratings &amp; Reviews</a>
            <h1 class="mt-1 font-display font-bold text-3xl text-[#171717] tracking-tight">Rate &amp; Leave Feedback</h1>
            <p class="mt-1 text-sm text-[#777777]">Rate your completed meal and delivery experience (one published review per completed order).</p>
        </div>

        {{-- Submitted Success State --}}
        <div x-show="submitted" x-cloak role="status" class="rounded-[28px] bg-white border border-[#ECE8DE] shadow-huhu-card p-8 text-center space-y-4">
            <div class="w-14 h-14 rounded-2xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center mx-auto">
                <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
            </div>
            <h2 class="font-display font-bold text-2xl text-[#171717]">Thank You for Your Feedback!</h2>
            <p class="text-sm text-[#777777]">Your rating and review have been published to help other HuHu customers.</p>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                <a href="{{ $reviewsIndexUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn">
                    View My Reviews
                </a>
                <a href="{{ $ordersIndexUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] font-bold text-sm px-5 py-3">
                    Back to My Orders
                </a>
            </div>
        </div>

        {{-- Already Reviewed State (when navigating directly with ?order_id=X of an already-reviewed order) --}}
        <div x-show="!submitted && !loading && preselectedAlreadyReviewed" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] shadow-huhu-soft p-6 sm:p-8 space-y-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 inline-flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">You Already Reviewed This Order</h2>
                    <p class="text-xs text-[#777777]">Each completed order accepts one published review.</p>
                </div>
            </div>

            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2 text-sm">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-bold text-[#171717]" x-text="'Food Rating: ' + preselectedAlreadyReviewed?.restaurant_rating + ' / 5'"></span>
                    <span x-show="preselectedAlreadyReviewed?.delivery_rating" class="font-bold text-[#555555]" x-text="'• Delivery: ' + preselectedAlreadyReviewed?.delivery_rating + ' / 5'"></span>
                </div>
                <p x-show="preselectedAlreadyReviewed?.comment" class="text-xs sm:text-sm text-[#555555]" x-text="preselectedAlreadyReviewed?.comment"></p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <a href="{{ $reviewsIndexUrl }}" class="rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-2.5">View All Reviews</a>
                <button x-show="eligibleOrders.length > 0" type="button" @click="chooseAnotherOrder()" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] font-bold text-xs sm:text-sm px-5 py-2.5">
                    Rate Another Order
                </button>
            </div>
        </div>

        <div x-show="!submitted && loading" class="h-72 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>

        {{-- Review Form --}}
        <form x-show="!submitted && !loading && !preselectedAlreadyReviewed" x-cloak @submit.prevent="submitReview()" class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-6">
            <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#D9382F]" x-text="error"></div>

            <div>
                <label for="rev-order" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Select Completed Order *</label>
                <select id="rev-order" required x-model="form.order_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm font-semibold focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                    <option value="">Choose an unreviewed completed order...</option>
                    <template x-for="order in eligibleOrders" :key="order.id">
                        <option :value="order.id" x-text="order.order_number + ' — ' + (order.branch?.name || 'Order')"></option>
                    </template>
                </select>
                <p x-show="eligibleOrders.length === 0" class="mt-2 text-xs text-[#777777]">
                    No unreviewed completed orders available right now. Only completed orders that have not yet been reviewed can be rated.
                </p>
            </div>

            {{-- Selected Order Preview --}}
            <div x-show="selectedOrder" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-[#171717]" x-text="selectedOrder?.branch?.name || 'Restaurant Branch'"></span>
                    <span class="text-xs font-bold text-[#777777]" x-text="selectedOrder?.order_number"></span>
                </div>
                <p class="text-xs text-[#777777]" x-text="(selectedOrder?.items || []).map((i) => i.quantity + '× ' + i.item_name).join(', ')"></p>
            </div>

            {{-- Restaurant Star Rating --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Restaurant &amp; Food Rating *</span>
                    <span class="text-xs font-extrabold text-[#171717]" x-text="ratingLabel(hoverFood || form.restaurant_rating)"></span>
                </div>
                <div class="flex items-center gap-2" role="radiogroup" aria-label="Restaurant Rating" @mouseleave="hoverFood = 0">
                    <template x-for="star in [1, 2, 3, 4, 5]" :key="'r-' + star">
                        <button
                            type="button"
                            @mouseenter="hoverFood = star"
                            @click="form.restaurant_rating = star"
                            :aria-label="star + ' stars'"
                            :class="(hoverFood || form.restaurant_rating) >= star ? 'bg-[#FFD900] border-[#171717] text-[#171717] scale-[1.03]' : 'bg-[#FFFDF8] border-[#E6E2D8] text-[#B8B3A6]'"
                            class="w-12 h-12 rounded-2xl border-2 inline-flex items-center justify-center transition-all"
                        >
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Delivery Star Rating (Optional) --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Delivery Partner Rating (Optional)</span>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-[#777777]" x-text="(hoverDelivery || form.delivery_rating) ? ratingLabel(hoverDelivery || form.delivery_rating) : 'Optional'"></span>
                        <button type="button" x-show="form.delivery_rating" @click="form.delivery_rating = null" class="text-xs font-bold text-[#FF665F] hover:underline">Clear</button>
                    </div>
                </div>
                <div class="flex items-center gap-2" role="radiogroup" aria-label="Delivery Rating" @mouseleave="hoverDelivery = 0">
                    <template x-for="star in [1, 2, 3, 4, 5]" :key="'d-' + star">
                        <button
                            type="button"
                            @mouseenter="hoverDelivery = star"
                            @click="form.delivery_rating = star"
                            :aria-label="star + ' delivery stars'"
                            :class="(hoverDelivery || form.delivery_rating || 0) >= star ? 'bg-[#171717] border-[#171717] text-[#FFD900] scale-[1.03]' : 'bg-[#FFFDF8] border-[#E6E2D8] text-[#B8B3A6]'"
                            class="w-11 h-11 rounded-2xl border-2 inline-flex items-center justify-center transition-all"
                        >
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Quick Feedback Chips --}}
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777] mb-2">Quick Feedback Highlights</div>
                <div class="flex flex-wrap gap-2">
                    <template x-for="tag in quickTags" :key="tag">
                        <button
                            type="button"
                            @click="appendTag(tag)"
                            class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] hover:bg-[#FFFBE6] px-3 py-1.5 text-xs font-bold text-[#171717] transition-colors"
                            x-text="'+ ' + tag"
                        ></button>
                    </template>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="rev-comment" class="block text-xs font-bold uppercase tracking-wider text-[#777777]">Comment (Optional)</label>
                    <span class="text-[11px] font-semibold text-[#777777]" x-text="form.comment.length + ' / 1000'"></span>
                </div>
                <textarea id="rev-comment" rows="4" maxlength="1000" x-model="form.comment" placeholder="How was the taste, packaging, and delivery speed?" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
            </div>

            <button
                type="submit"
                :disabled="submitting || !form.order_id"
                class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm py-4 px-6 shadow-huhu-btn transition-all"
                x-text="submitting ? 'Publishing Review...' : 'Submit Review'"
            ></button>
        </form>
    </div>

    <script>
        window.huhuCustomerReviewCreate = function (config = {}) {
            const headers = { Accept: 'application/json' };
            const existingReviews = config.existingReviews || {};
            const preselectedId = config.preselectedOrderId ? String(config.preselectedOrderId) : '';
            const labels = { 1: 'Poor (1/5)', 2: 'Fair (2/5)', 3: 'Good (3/5)', 4: 'Great (4/5)', 5: 'Excellent (5/5)' };

            return {
                loading: true,
                submitting: false,
                submitted: false,
                error: '',
                completedOrders: [],
                hoverFood: 0,
                hoverDelivery: 0,
                ignorePreselectedReview: false,
                quickTags: ['Fresh & Hot', 'Great Taste', 'Generous Portion', 'Nice Packaging', 'Fast Delivery', 'Friendly Rider'],
                popup: { open: false, type: 'success', message: '' },
                popupTimer: null,
                form: {
                    order_id: preselectedId,
                    restaurant_rating: 5,
                    delivery_rating: null,
                    comment: '',
                },

                get preselectedAlreadyReviewed() {
                    if (this.ignorePreselectedReview || !preselectedId) return null;
                    return existingReviews[preselectedId] || null;
                },

                get eligibleOrders() {
                    return this.completedOrders.filter((o) => !existingReviews[String(o.id)]);
                },

                get selectedOrder() {
                    if (!this.form.order_id) return null;
                    return this.eligibleOrders.find((o) => String(o.id) === String(this.form.order_id)) || null;
                },

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('orders.index')), { headers });
                        this.completedOrders = (res.data?.data || []).filter((o) => o.order_status === 'completed');
                        if (!this.form.order_id && this.eligibleOrders.length === 1) {
                            this.form.order_id = String(this.eligibleOrders[0].id);
                        }
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load completed orders.';
                    } finally {
                        this.loading = false;
                    }
                },

                chooseAnotherOrder() {
                    this.ignorePreselectedReview = true;
                    this.form.order_id = this.eligibleOrders[0] ? String(this.eligibleOrders[0].id) : '';
                },

                ratingLabel(val) {
                    return labels[val] || '';
                },

                appendTag(tag) {
                    const current = this.form.comment.trim();
                    if (current.toLowerCase().includes(tag.toLowerCase())) return;
                    const next = current ? `${current}. ${tag}` : tag;
                    this.form.comment = next.slice(0, 1000);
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

                async submitReview() {
                    if (!this.form.order_id) return;
                    this.submitting = true;
                    this.error = '';
                    try {
                        const payload = {
                            restaurant_rating: Number(this.form.restaurant_rating),
                            comment: this.form.comment.trim() || null,
                        };
                        if (this.form.delivery_rating) {
                            payload.delivery_rating = Number(this.form.delivery_rating);
                        }
                        await window.axios.post(`/orders/${encodeURIComponent(this.form.order_id)}/review`, payload, { headers });
                        this.submitted = true;
                        this.showPopup('success', 'Review published successfully!');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.error = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to submit review.');
                        this.showPopup('error', this.error);
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
