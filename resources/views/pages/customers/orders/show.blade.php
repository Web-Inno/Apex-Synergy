@php
    $resolvedOrderId = isset($order)
        ? (is_object($order) ? $order->id : $order)
        : (request()->route('order') ?? request()->query('order_id', ''));
    $ordersListUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
    $reviewCreateUrl = Route::has('customer.reviews.create') ? route('customer.reviews.create') : url('/customer/reviews/create');
    $supportUrl = (Route::has('dashboard') ? route('dashboard') : url('/dashboard')).'#support';
    $existingOrderReview = is_numeric($resolvedOrderId)
        ? \App\Models\Review::query()
            ->where('order_id', (int) $resolvedOrderId)
            ->where('customer_id', auth()->id())
            ->first(['id', 'restaurant_rating', 'delivery_rating', 'comment', 'created_at'])
        : null;
@endphp

<x-customer-layout title="Order Details & Tracking — HuHu Food Delivery" active-nav="orders">
    <div x-data="huhuCustomerOrderDetail(@js($resolvedOrderId))" @beforeunload.window="cleanupRealtime()" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $ordersListUrl }}" class="text-xs sm:text-sm font-bold text-[#777777] hover:text-[#171717]">&larr; Back to My Orders</a>
            <button type="button" @click="refreshAll()" class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717]">
                Refresh Status
            </button>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loading" class="animate-pulse space-y-5">
            <div class="h-44 rounded-[28px] bg-white border border-[#ECE8DE]"></div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 h-72 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
                <div class="lg:col-span-5 h-72 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
            </div>
        </div>

        {{-- Error State --}}
        <div x-show="!loading && error" x-cloak role="alert" class="rounded-[26px] bg-white border border-[#FF665F]/40 p-10 text-center max-w-lg mx-auto">
            <h1 class="font-display font-bold text-2xl text-[#171717]">Order Not Accessible</h1>
            <p class="mt-2 text-sm text-[#777777]" x-text="error"></p>
            <a href="{{ $ordersListUrl }}" class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3">
                Back to Orders
            </a>
        </div>

        {{-- Order Detail Content --}}
        <div x-show="!loading && order" x-cloak class="space-y-6">
            {{-- Header & Status Progress --}}
            <section class="rounded-[30px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-0.5 text-xs font-extrabold text-[#171717]" x-text="order?.order_number"></span>
                            <span class="rounded-full px-3 py-0.5 text-xs font-bold capitalize" :class="statusBadge(order?.order_status)" x-text="formatStatus(order?.order_status)"></span>
                            <span x-show="realtimeActive" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold px-2.5 py-0.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Live Updates Active
                            </span>
                        </div>
                        <h1 class="mt-2 font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="order?.branch?.name || 'Restaurant Order'"></h1>
                        <p class="text-xs text-[#777777] mt-1" x-text="'Placed on ' + formatDate(order?.placed_at)"></p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($existingOrderReview)
                            <span class="inline-flex items-center gap-1.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold text-xs sm:text-sm px-4 py-2.5">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span>Reviewed ({{ $existingOrderReview->restaurant_rating }}/5)</span>
                            </span>
                        @else
                            <a
                                x-show="order?.order_status === 'completed'"
                                :href="reviewCreateUrl()"
                                class="inline-flex items-center gap-1.5 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-xs sm:text-sm px-5 py-3 transition-all"
                            >
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span>Rate &amp; Leave Feedback</span>
                            </a>
                        @endif
                        <button
                            type="button"
                            x-show="canCancel"
                            @click="showCancelModal = true"
                            class="inline-flex items-center gap-1.5 rounded-2xl bg-[#FFF2F1] hover:bg-[#FF665F] text-[#FF665F] hover:text-white border border-[#FF665F]/40 font-bold text-xs sm:text-sm px-5 py-3 transition-all"
                        >
                            Cancel Order
                        </button>
                    </div>
                </div>

                {{-- Progress Bar (hidden on cancelled/rejected/failed) --}}
                <div x-show="!['cancelled', 'rejected', 'failed'].includes(order?.order_status)" class="grid grid-cols-3 sm:grid-cols-6 gap-2 pt-2">
                    <template x-for="(step, idx) in progressSteps" :key="step.key">
                        <div class="text-center">
                            <div
                                :class="currentStepIndex >= idx ? 'bg-[#FFD900] border-[#171717] text-[#171717]' : 'bg-[#FFFDF8] border-[#ECE8DE] text-[#777777]'"
                                class="h-2.5 rounded-full border mb-2 transition-all"
                            ></div>
                            <span
                                :class="currentStepIndex >= idx ? 'text-[#171717] font-bold' : 'text-[#777777] font-medium'"
                                class="text-[11px] block leading-tight"
                                x-text="step.label"
                            ></span>
                        </div>
                    </template>
                </div>

                <div x-show="isRestaurantConfirmed" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs text-[#555555] flex flex-wrap items-center justify-between gap-2">
                    <span>
                        Your restaurant has confirmed this order. Self-cancellation is no longer available.
                        <a href="{{ $supportUrl }}" class="font-bold text-[#171717] underline hover:text-[#FF665F]">Contact Support</a> if you need help.
                    </span>
                </div>

                <div x-show="order?.cancellation_reason" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm text-[#171717]">
                    <strong>Cancellation Reason:</strong> <span x-text="order.cancellation_reason"></span>
                </div>
            </section>

            {{-- Live Delivery Tracking + Order Breakdown --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left Column: Items & Timeline --}}
                <div class="lg:col-span-7 space-y-6">
                    {{-- Order Items --}}
                    <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                        <h2 class="font-display font-bold text-xl text-[#171717]">Ordered Items</h2>
                        <div class="divide-y divide-[#F2EFE7]">
                            <template x-for="item in (order?.items || [])" :key="item.id">
                                <div class="py-3 flex items-start justify-between gap-4 text-sm">
                                    <div>
                                        <div class="font-bold text-[#171717]" x-text="item.quantity + '× ' + item.item_name"></div>
                                        <div x-show="item.variant_name" class="text-xs text-[#FF665F] font-semibold" x-text="'Variant: ' + item.variant_name"></div>
                                        <div x-show="item.special_instructions" class="text-xs text-[#777777] italic mt-0.5" x-text="'Note: ' + item.special_instructions"></div>
                                    </div>
                                    <div class="font-bold text-[#171717] shrink-0" x-text="formatMoney(item.line_total)"></div>
                                </div>
                            </template>
                        </div>

                        <div class="pt-4 border-t border-[#ECE8DE] space-y-2 text-sm">
                            <div class="flex justify-between text-[#777777]">
                                <span>Subtotal</span>
                                <span class="font-semibold text-[#171717]" x-text="formatMoney(order?.subtotal)"></span>
                            </div>
                            <div class="flex justify-between text-[#777777]">
                                <span>Delivery Fee</span>
                                <span class="font-semibold text-[#171717]" x-text="formatMoney(order?.delivery_fee)"></span>
                            </div>
                            <div x-show="Number(order?.discount_amount || 0) > 0" class="flex justify-between text-emerald-700">
                                <span>Discount</span>
                                <span class="font-semibold" x-text="'-' + formatMoney(order?.discount_amount)"></span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-[#ECE8DE] text-base">
                                <span class="font-bold text-[#171717]">Total Paid / Due</span>
                                <span class="font-display font-bold text-xl text-[#171717]" x-text="formatMoney(order?.total_amount)"></span>
                            </div>
                        </div>
                    </section>

                    {{-- Published Review Card (when already reviewed) --}}
                    @if ($existingOrderReview)
                        <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display font-bold text-xl text-[#171717]">Your Published Review</h2>
                                <span class="text-xs font-semibold text-[#777777]">{{ $existingOrderReview->created_at?->format('M j, Y') }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="inline-flex items-center gap-1 rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 font-extrabold text-[#171717]">
                                    Food Rating: {{ $existingOrderReview->restaurant_rating }} / 5
                                </span>
                                @if ($existingOrderReview->delivery_rating)
                                    <span class="inline-flex items-center gap-1 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1.5 font-extrabold text-[#171717]">
                                        Delivery Rating: {{ $existingOrderReview->delivery_rating }} / 5
                                    </span>
                                @endif
                            </div>
                            @if ($existingOrderReview->comment)
                                <p class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-sm text-[#444444] leading-relaxed">{{ $existingOrderReview->comment }}</p>
                            @endif
                        </section>
                    @endif

                    {{-- Order Status Timeline --}}
                    <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                        <h2 class="font-display font-bold text-xl text-[#171717]">Status History</h2>
                        <ol class="space-y-3">
                            <template x-for="entry in (order?.status_histories || [])" :key="entry.id">
                                <li class="flex items-start gap-3 text-sm">
                                    <span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-[#FFD900] border border-[#171717] shrink-0"></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-bold capitalize text-[#171717]" x-text="formatStatus(entry.new_status)"></span>
                                            <span class="text-xs text-[#777777]" x-text="formatDate(entry.created_at)"></span>
                                        </div>
                                        <p x-show="entry.remarks" class="text-xs text-[#777777] mt-0.5" x-text="entry.remarks"></p>
                                    </div>
                                </li>
                            </template>
                        </ol>
                    </section>
                </div>

                {{-- Right Column: Live Tracking + Delivery Address + Payment --}}
                <aside class="lg:col-span-5 space-y-6">
                    {{-- Live Delivery Tracking Card --}}
                    <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-huhu-soft space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display font-bold text-xl text-[#171717]">Delivery Tracking</h2>
                            <span x-show="tracking?.is_live" x-cloak class="rounded-full bg-[#FF665F] text-white text-[10px] font-extrabold px-2.5 py-0.5 uppercase">Live GPS</span>
                        </div>

                        <div x-show="!tracking && !loadingTracking" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-2 h-2 rounded-full shrink-0"
                                    :class="dispatchState?.status === 'cancelled' ? 'bg-[#FF665F]' : (dispatchState?.status === 'offered' ? 'bg-[#FFC400] animate-pulse' : 'bg-[#171717] animate-pulse')"
                                    aria-hidden="true"
                                ></span>
                                <span class="text-xs font-extrabold text-[#171717]" x-text="dispatchStateLabel"></span>
                            </div>
                            <p class="text-xs text-[#777777] leading-relaxed" x-text="dispatchStateDescription"></p>
                        </div>

                        <div x-show="tracking" x-cloak class="space-y-3 text-sm">
                            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-[#777777]">Tracking Code</span>
                                    <code class="font-mono font-bold text-[#171717]" x-text="tracking?.tracking_code"></code>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-[#777777]">Delivery Status</span>
                                    <span class="font-extrabold capitalize text-[#171717]" x-text="formatStatus(tracking?.delivery_status)"></span>
                                </div>
                                <div class="flex items-center justify-between text-xs" x-show="tracking?.partner?.name">
                                    <span class="font-bold text-[#777777]">Assigned Rider</span>
                                    <span class="font-bold text-[#171717]" x-text="tracking?.partner?.name"></span>
                                </div>
                                <div class="flex items-center justify-between text-xs" x-show="tracking?.partner?.vehicle_type">
                                    <span class="font-bold text-[#777777]">Rider Vehicle</span>
                                    <span class="font-bold capitalize text-[#171717]" x-text="[tracking?.partner?.vehicle_type, tracking?.partner?.vehicle_number].filter(Boolean).join(' • ')"></span>
                                </div>
                            </div>

                            {{-- Active Delivery Rider Contact Actions (Hidden Once Completed/Cancelled/Failed) --}}
                            <div x-show="tracking?.is_live && tracking?.partner?.phone" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Contact Your Rider</div>
                                        <div class="text-xs font-bold text-[#171717] mt-0.5" x-text="(tracking?.partner?.name || 'Delivery Partner') + ' • ' + tracking?.partner?.phone"></div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <a
                                        :href="'tel:' + tracking.partner.phone"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-extrabold px-3.5 py-2.5 transition-colors"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                        </svg>
                                        <span>Call Rider</span>
                                    </a>
                                    <a
                                        :href="'sms:' + tracking.partner.phone"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] text-[#171717] text-xs font-extrabold px-3.5 py-2.5 transition-colors"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                        </svg>
                                        <span>SMS Rider</span>
                                    </a>
                                </div>
                            </div>

                            <div
                                x-ref="trackingMap"
                                wire:ignore
                                class="relative z-0 isolate h-64 w-full rounded-2xl border border-[#E6E2D8] overflow-hidden"
                                aria-label="Delivery tracking map"
                            ></div>

                            <div x-show="tracking?.remaining_distance_km !== null && tracking?.remaining_distance_km !== undefined" class="text-xs text-[#666666]">
                                Estimated to <strong class="capitalize text-[#171717]" x-text="tracking?.active_leg === 'to_dropoff' ? 'dropoff' : 'pickup'"></strong>:
                                <strong class="text-[#171717]" x-text="Number(tracking.remaining_distance_km).toFixed(2) + ' km (straight line)' "></strong>
                            </div>
                            <div x-show="tracking?.estimated_arrival_minutes !== null && tracking?.estimated_arrival_minutes !== undefined || order?.estimated_delivery_minutes !== null && order?.estimated_delivery_minutes !== undefined" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-2.5 text-xs text-[#555555]">
                                Estimated delivery time:
                                <strong class="text-[#171717]" x-text="tracking?.estimated_arrival_minutes !== null && tracking?.estimated_arrival_minutes !== undefined ? ('About ' + tracking.estimated_arrival_minutes + ' min remaining') : ('About ' + order.estimated_delivery_minutes + ' min')"></strong>
                            </div>

                            <div x-show="tracking?.is_live && tracking?.partner?.current_latitude !== null" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#171717]">Rider Location</span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="isLocationStale ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                                        x-text="isLocationStale ? 'Stale' : 'Live'"
                                    ></span>
                                </div>
                                <div class="text-[11px] text-[#777777]" x-show="tracking?.partner?.location_updated_at" x-text="'Last updated: ' + formatDate(tracking.partner.location_updated_at)"></div>
                            </div>

                            <div x-show="tracking?.is_live && tracking?.partner?.current_latitude === null" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs text-[#777777]">
                                Waiting for rider's first live GPS update...
                            </div>

                            <div x-show="tracking && !tracking?.is_live" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs text-[#777777]">
                                Live rider tracking ended when this delivery finished.
                            </div>
                        </div>
                    </section>

                    {{-- Delivery Destination & Payment --}}
                    <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-4 text-sm">
                        <div>
                            <h3 class="font-display font-bold text-base text-[#171717]">Delivery Details</h3>
                            <p class="mt-1 font-bold text-[#171717]" x-text="order?.recipient_name + ' • ' + order?.recipient_phone"></p>
                            <p class="mt-1 text-xs text-[#777777] leading-relaxed" x-text="order?.delivery_address"></p>
                            <p x-show="order?.customer_note" class="mt-2 text-xs italic text-[#777777]" x-text="'Note: ' + order.customer_note"></p>
                        </div>

                        <div class="pt-4 border-t border-[#ECE8DE]">
                            <h3 class="font-display font-bold text-base text-[#171717]">Payment</h3>
                            <div class="mt-2 flex items-center justify-between text-xs">
                                <span class="font-semibold text-[#777777] uppercase" x-text="formatStatus(order?.payment_method)"></span>
                                <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 font-bold uppercase text-[#171717]" x-text="order?.payment_status"></span>
                            </div>
                        </div>
                    </section>
                </aside>
            </div>
        </div>

        {{-- Cancel Order Modal --}}
        <div x-show="showCancelModal" x-cloak role="dialog" aria-modal="true" class="!mt-0 fixed inset-0 z-[1100] flex items-center justify-center bg-[#171717]/60 backdrop-blur-sm p-4">
            <div @click.outside="showCancelModal = false" class="w-full max-w-md bg-white rounded-[28px] border border-[#ECE8DE] shadow-huhu-card p-6 space-y-4">
                <h3 class="font-display font-bold text-2xl text-[#171717]">Cancel this order?</h3>
                <p class="text-xs sm:text-sm text-[#777777]">Orders can only be cancelled before the restaurant accepts your order.</p>
                <div>
                    <label for="cancel-reason" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Reason (Optional)</label>
                    <textarea id="cancel-reason" rows="2" maxlength="500" x-model="cancelReason" placeholder="Changed my mind, ordered wrong item..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm"></textarea>
                </div>
                <div x-show="cancelError" x-cloak role="alert" class="text-xs font-bold text-[#FF665F]" x-text="cancelError"></div>
                <div class="flex gap-2.5 pt-2">
                    <button type="button" @click="showCancelModal = false" class="flex-1 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] font-bold text-sm py-3">Keep Order</button>
                    <button type="button" :disabled="cancelling" @click="confirmCancel()" class="flex-1 rounded-2xl bg-[#FF665F] text-white font-bold text-sm py-3 disabled:opacity-60" x-text="cancelling ? 'Cancelling...' : 'Confirm Cancel'"></button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.huhuCustomerOrderDetail = function (orderId) {
            const headers = { Accept: 'application/json' };
            const reviewBase = @js($reviewCreateUrl);

            return {
                orderId,
                loading: true,
                error: '',
                order: null,
                dispatchState: null,
                loadingTracking: false,
                tracking: null,
                mapController: null,
                realtimeActive: false,
                unsubscribeFn: null,

                showCancelModal: false,
                cancelReason: '',
                cancelling: false,
                cancelError: '',

                progressSteps: [
                    { key: 'pending', label: 'Placed' },
                    { key: 'accepted', label: 'Accepted' },
                    { key: 'preparing', label: 'Preparing' },
                    { key: 'ready_for_pickup', label: 'Ready' },
                    { key: 'on_the_way', label: 'On The Way' },
                    { key: 'completed', label: 'Completed' },
                ],

                init() {
                    if (!this.orderId) {
                        this.loading = false;
                        this.error = 'No order ID specified.';
                        return;
                    }
                    this.refreshAll();
                    this.setupRealtime();
                },

                get canCancel() {
                    return this.order?.order_status === 'pending';
                },

                get isRestaurantConfirmed() {
                    return ['accepted', 'preparing', 'ready_for_pickup', 'picked_up', 'on_the_way'].includes(this.order?.order_status);
                },

                get dispatchStateLabel() {
                    const s = this.dispatchState?.status;
                    if (s === 'offered') return 'Offer sent to nearby rider';
                    if (s === 'no_riders_available') {
                        return this.dispatchState?.retrying
                            ? 'No riders available right now — retrying automatically'
                            : 'No nearby riders available right now';
                    }
                    if (s === 'cancelled') return 'Delivery cancelled';
                    if (s === 'assigned') return 'Delivery partner assigned';
                    return 'Searching for nearby riders...';
                },

                get dispatchStateDescription() {
                    const s = this.dispatchState?.status;
                    if (s === 'offered') return 'A nearby delivery partner has been offered your order and has 60 seconds to accept.';
                    if (s === 'no_riders_available') return 'Your order is safely saved. We will automatically offer it as soon as a nearby rider becomes available.';
                    if (s === 'cancelled') return 'Delivery dispatch was stopped because this order is no longer active.';
                    return 'We are automatically matching your order with the nearest available delivery partner.';
                },

                get isLocationStale() {
                    const updatedAt = this.tracking?.partner?.location_updated_at;
                    if (!updatedAt) return true;
                    const maxAgeSec = @js((int) config('location.partner_location_max_age_seconds', 300));
                    return (Date.now() - new Date(updatedAt).getTime()) / 1000 > maxAgeSec;
                },

                get currentStepIndex() {
                    const map = {
                        pending: 0,
                        accepted: 1,
                        preparing: 2,
                        ready_for_pickup: 3,
                        picked_up: 4,
                        on_the_way: 4,
                        delivered: 5,
                        completed: 5,
                    };
                    return map[this.order?.order_status] ?? 0;
                },

                reviewCreateUrl() {
                    return `${reviewBase}?order_id=${encodeURIComponent(this.order?.id || this.orderId)}`;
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

                async refreshAll() {
                    await this.loadOrder();
                    if (this.order) {
                        await this.loadTracking();
                    }
                    this.syncMap();
                },

                syncMap() {
                    if (!this.tracking || !this.$refs.trackingMap || typeof window.createOrderTrackingMapController !== 'function') {
                        return;
                    }
                    if (!this.mapController) {
                        this.mapController = window.createOrderTrackingMapController();
                    }
                    this.$nextTick(() => {
                        this.mapController.update(this.$refs.trackingMap, {
                            branch: this.order?.branch || null,
                            destination: {
                                latitude: this.order?.delivery_latitude,
                                longitude: this.order?.delivery_longitude,
                            },
                            tracking: this.tracking,
                        });
                    });
                },

                async loadOrder() {
                    this.loading = !this.order;
                    this.error = '';
                    try {
                        const res = await window.axios.get(`/orders/${encodeURIComponent(this.orderId)}`, { headers });
                        this.order = res.data?.data || null;
                        this.dispatchState = res.data?.dispatch || null;
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load order details.';
                    } finally {
                        this.loading = false;
                    }
                },

                async loadTracking() {
                    this.loadingTracking = true;
                    try {
                        const res = await window.axios.get(`/orders/${encodeURIComponent(this.orderId)}/tracking`, { headers });
                        this.tracking = res.data || null;
                    } catch (err) {
                        if (err?.response?.status === 404) {
                            this.tracking = null;
                        }
                    } finally {
                        this.loadingTracking = false;
                    }
                },

                setupRealtime() {
                    if (!window.apexRealtime || typeof window.apexRealtime.subscribeOrder !== 'function') {
                        return;
                    }
                    this.realtimeActive = true;
                    this.unsubscribeFn = window.apexRealtime.subscribeOrder(
                        this.orderId,
                        {
                            onOrderStatusUpdated: () => {
                                this.loadOrder();
                                this.loadTracking().then(() => this.syncMap());
                            },
                            onPaymentStatusUpdated: () => this.loadOrder(),
                            onDeliveryPartnerAssigned: () => this.refreshAll(),
                            onDeliveryLocationUpdated: (event) => {
                                if (this.tracking && this.tracking.partner) {
                                    this.tracking.delivery_status = event.delivery_status || this.tracking.delivery_status;
                                    this.tracking.partner.current_latitude = event.latitude;
                                    this.tracking.partner.current_longitude = event.longitude;
                                    this.tracking.partner.location_updated_at = event.recorded_at;
                                    if (Array.isArray(this.tracking.route)) {
                                        this.tracking.route.push({
                                            latitude: event.latitude,
                                            longitude: event.longitude,
                                            recorded_at: event.recorded_at,
                                        });
                                    }
                                    this.syncMap();
                                } else {
                                    this.loadTracking().then(() => this.syncMap());
                                }
                            },
                            onTrackingPoll: (payload) => {
                                this.tracking = payload;
                                this.syncMap();
                            },
                        },
                        {
                            pollUrl: `/orders/${encodeURIComponent(this.orderId)}/tracking`,
                            pollIntervalSeconds: 5,
                        }
                    );
                },

                cleanupRealtime() {
                    if (typeof this.unsubscribeFn === 'function') {
                        this.unsubscribeFn();
                        this.unsubscribeFn = null;
                    }
                    if (this.mapController) {
                        this.mapController.destroy();
                        this.mapController = null;
                    }
                },

                async confirmCancel() {
                    this.cancelling = true;
                    this.cancelError = '';
                    try {
                        await window.axios.post(`/orders/${encodeURIComponent(this.orderId)}/cancel`, {
                            reason: this.cancelReason.trim() || null,
                        }, { headers });
                        this.showCancelModal = false;
                        await this.loadOrder();
                    } catch (err) {
                        this.cancelError = err?.response?.data?.message || 'Unable to cancel this order.';
                    } finally {
                        this.cancelling = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
