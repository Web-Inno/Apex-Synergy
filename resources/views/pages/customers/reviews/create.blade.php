@php
    $preselectedOrderId = isset($order)
        ? (is_object($order) ? $order->id : $order)
        : (request()->query('order_id', ''));
    $reviewsIndexUrl = Route::has('customer.reviews.index') ? route('customer.reviews.index') : url('/customer/reviews');
    $ordersIndexUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
@endphp

<x-customer-layout title="Write a Review — HuHu Food Delivery" active-nav="reviews">
    <div x-data="huhuCustomerReviewCreate(@js($preselectedOrderId))" class="max-w-2xl mx-auto space-y-6">
        <div>
            <a href="{{ $reviewsIndexUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Reviews</a>
            <h1 class="mt-1 font-display font-bold text-3xl text-[#171717] tracking-tight">Leave a Review</h1>
            <p class="mt-1 text-sm text-[#777777]">Rate your completed meal and delivery experience (one review per completed order).</p>
        </div>

        <div x-show="submitted" x-cloak role="status" class="rounded-[28px] bg-white border border-[#ECE8DE] shadow-huhu-card p-8 text-center space-y-4">
            <div class="w-14 h-14 rounded-full bg-[#FFD900] text-[#171717] inline-flex items-center justify-center mx-auto font-display font-bold text-2xl">★</div>
            <h2 class="font-display font-bold text-2xl text-[#171717]">Thank You for Your Review!</h2>
            <p class="text-sm text-[#777777]">Your feedback has been published and helps other customers discover great food.</p>
            <a href="{{ $ordersIndexUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn">
                Back to My Orders
            </a>
        </div>

        <div x-show="!submitted && loading" class="h-72 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>

        <form x-show="!submitted && !loading" x-cloak @submit.prevent="submitReview()" class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-6">
            <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

            <div>
                <label for="rev-order" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Select Completed Order *</label>
                <select id="rev-order" required x-model="form.order_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                    <option value="">Choose an order...</option>
                    <template x-for="order in completedOrders" :key="order.id">
                        <option :value="order.id" x-text="order.order_number + ' — ' + (order.branch?.name || 'Order')"></option>
                    </template>
                </select>
                <p x-show="completedOrders.length === 0" class="mt-1.5 text-xs text-[#777777]">Only completed orders are eligible for reviews.</p>
            </div>

            {{-- Restaurant Star Rating --}}
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777] mb-2">Restaurant &amp; Food Rating *</div>
                <div class="flex items-center gap-2" role="radiogroup" aria-label="Restaurant Rating">
                    <template x-for="star in [1, 2, 3, 4, 5]" :key="'r-' + star">
                        <button
                            type="button"
                            @click="form.restaurant_rating = star"
                            :aria-label="star + ' stars'"
                            :class="form.restaurant_rating >= star ? 'bg-[#FFD900] border-[#171717] text-[#171717]' : 'bg-[#FFFDF8] border-[#E6E2D8] text-[#777777]'"
                            class="w-11 h-11 rounded-2xl border-2 font-display font-bold text-lg transition-all"
                        >★</button>
                    </template>
                    <span class="ml-2 text-sm font-bold text-[#171717]" x-text="form.restaurant_rating + ' / 5'"></span>
                </div>
            </div>

            {{-- Delivery Star Rating (Optional) --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Delivery Partner Rating (Optional)</span>
                    <button type="button" x-show="form.delivery_rating" @click="form.delivery_rating = null" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Clear</button>
                </div>
                <div class="flex items-center gap-2" role="radiogroup" aria-label="Delivery Rating">
                    <template x-for="star in [1, 2, 3, 4, 5]" :key="'d-' + star">
                        <button
                            type="button"
                            @click="form.delivery_rating = star"
                            :aria-label="star + ' delivery stars'"
                            :class="(form.delivery_rating || 0) >= star ? 'bg-[#171717] border-[#171717] text-[#FFD900]' : 'bg-[#FFFDF8] border-[#E6E2D8] text-[#777777]'"
                            class="w-11 h-11 rounded-2xl border-2 font-display font-bold text-lg transition-all"
                        >★</button>
                    </template>
                    <span class="ml-2 text-xs font-bold text-[#777777]" x-text="form.delivery_rating ? (form.delivery_rating + ' / 5') : 'Optional'"></span>
                </div>
            </div>

            <div>
                <label for="rev-comment" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Comment (Optional)</label>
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
        window.huhuCustomerReviewCreate = function (preselectedOrderId) {
            const headers = { Accept: 'application/json' };

            return {
                loading: true,
                submitting: false,
                submitted: false,
                error: '',
                completedOrders: [],
                form: {
                    order_id: preselectedOrderId ? String(preselectedOrderId) : '',
                    restaurant_rating: 5,
                    delivery_rating: null,
                    comment: '',
                },

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('orders.index')), { headers });
                        this.completedOrders = (res.data?.data || []).filter((o) => o.order_status === 'completed');
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load completed orders.';
                    } finally {
                        this.loading = false;
                    }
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
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.error = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to submit review.');
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
