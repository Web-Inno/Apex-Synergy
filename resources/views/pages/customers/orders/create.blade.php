@php
    $user = auth()->user();
    $verifiedAccountPhone = ($user?->phone_verified_at && $user?->phone) ? $user->phone : null;
    $cartPageUrl = Route::has('customer.cart.index') ? route('customer.cart.index') : url('/customer/cart');
    $addressesCreateUrl = Route::has('customer.addresses.create') ? route('customer.addresses.create') : url('/customer/addresses/create');
    $orderShowTemplate = Route::has('customer.orders.show')
        ? route('customer.orders.show', ['order' => '__ID__'])
        : url('/customer/orders/__ID__');
    $ordersListUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
    $restaurantsPageUrl = Route::has('customer.restaurants.index') ? route('customer.restaurants.index') : route('restaurants.index');
@endphp

<x-customer-layout title="Checkout — HuHu Food Delivery" active-nav="orders">
    <div x-data="huhuCustomerCheckout({ verifiedAccountPhone: @js($verifiedAccountPhone) })" class="space-y-6">
        {{-- Slim 3-Second Floating Notification Bar --}}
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
                            style="animation: huhuCheckoutPopupShrink 3s linear forwards;"
                        ></div>
                    </template>
                </div>
            </div>
        </div>

        <style>
            @keyframes huhuCheckoutPopupShrink {
                from { transform: scaleX(1); }
                to { transform: scaleX(0); }
            }

            @keyframes huhuGradientFlow {
                0% { background-position: 0% 50%; }
                50% { background-position: 100% 50%; }
                100% { background-position: 0% 50%; }
            }

            .huhu-3d-stage {
                perspective: 1400px;
            }

            .huhu-3d-card {
                --rx: 0deg;
                --ry: 0deg;
                --mx: 50%;
                --my: 50%;
                position: relative;
                overflow: hidden;
                background-size: 260% 260%;
                animation: huhuGradientFlow 9s ease-in-out infinite;
                transform: perspective(1000px) translateY(0px) rotateX(0deg) rotateY(0deg);
                transform-style: preserve-3d;
                will-change: transform, box-shadow;
                transition:
                    transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                    box-shadow 0.32s cubic-bezier(0.22, 1, 0.36, 1),
                    border-color 0.28s ease;
                box-shadow:
                    0 6px 0 rgba(226, 215, 186, 0.95),
                    0 16px 32px -14px rgba(23, 23, 23, 0.14),
                    inset 0 1.5px 0 rgba(255, 255, 255, 0.95);
            }

            /* Cursor-tracking radial 3D spotlight */
            .huhu-3d-card::before {
                content: '';
                position: absolute;
                inset: 0;
                pointer-events: none;
                opacity: 0;
                background: radial-gradient(
                    380px circle at var(--mx) var(--my),
                    rgba(255, 255, 255, 0.72),
                    rgba(255, 217, 0, 0.16) 40%,
                    transparent 70%
                );
                transition: opacity 0.25s ease;
                z-index: 0;
            }

            /* Glossy diagonal light sweep on mouse over */
            .huhu-3d-card::after {
                content: '';
                position: absolute;
                inset: 0;
                pointer-events: none;
                background: linear-gradient(
                    118deg,
                    transparent 22%,
                    rgba(255, 255, 255, 0.6) 46%,
                    rgba(255, 217, 0, 0.2) 55%,
                    transparent 76%
                );
                transform: translateX(-135%);
                transition: transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
                z-index: 0;
            }

            .huhu-3d-card > * {
                position: relative;
                z-index: 1;
            }

            .huhu-3d-card:hover {
                animation-duration: 4.5s;
                transform: perspective(1000px) translateY(-7px) rotateX(var(--rx)) rotateY(var(--ry));
                border-color: #FFD900;
                box-shadow:
                    0 11px 0 rgba(255, 217, 0, 0.65),
                    0 26px 48px -14px rgba(23, 23, 23, 0.2),
                    inset 0 1.5px 0 rgba(255, 255, 255, 1);
            }

            .huhu-3d-card:hover::before {
                opacity: 1;
            }

            .huhu-3d-card:hover::after {
                transform: translateX(135%);
            }

            /* Unique animated gradient palettes per checkout card */
            .huhu-3d-address {
                background-image: linear-gradient(135deg, #FFFFFF 0%, #FFF9DC 32%, #FFEFA8 64%, #FFF5EE 100%);
            }

            .huhu-3d-payment {
                background-image: linear-gradient(135deg, #FFFFFF 0%, #FFF7D6 35%, #FFE89E 68%, #FFFDF4 100%);
                animation-delay: -2s;
            }

            .huhu-3d-voucher {
                background-image: linear-gradient(135deg, #FFFDF5 0%, #FFF3B0 35%, #FFE47A 65%, #FFF0EB 100%);
                animation-delay: -4s;
            }

            .huhu-3d-note {
                background-image: linear-gradient(135deg, #FFFFFF 0%, #FFF5EC 35%, #FFE7DF 68%, #FFF8D6 100%);
                animation-delay: -6s;
            }

            .huhu-3d-summary {
                background-image: linear-gradient(145deg, #FFFFFF 0%, #FFF8D1 32%, #FFE87C 66%, #FFF4BE 100%);
                animation-delay: -1.5s;
                box-shadow:
                    0 7px 0 rgba(255, 217, 0, 0.75),
                    0 18px 36px -14px rgba(23, 23, 23, 0.16),
                    inset 0 1.5px 0 rgba(255, 255, 255, 1);
            }

            .huhu-3d-summary:hover {
                border-color: #171717;
                box-shadow:
                    0 12px 0 rgba(23, 23, 23, 0.9),
                    0 28px 52px -14px rgba(23, 23, 23, 0.24),
                    inset 0 1.5px 0 rgba(255, 255, 255, 1);
            }

            .huhu-3d-tile {
                transition:
                    transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
                    box-shadow 0.22s ease,
                    border-color 0.2s ease,
                    background-color 0.2s ease;
            }

            .huhu-3d-tile:hover {
                transform: translateY(-2.5px);
                box-shadow: 0 7px 16px -6px rgba(23, 23, 23, 0.16);
            }

            @media (prefers-reduced-motion: reduce) {
                .huhu-3d-card,
                .huhu-3d-card::before,
                .huhu-3d-card::after,
                .huhu-3d-summary,
                .huhu-3d-tile {
                    animation: none !important;
                    transition: none !important;
                    transform: none !important;
                }
            }
        </style>
        <script>
            window.huhu3dTilt = function (e) {
                const el = e.currentTarget;
                const rect = el.getBoundingClientRect();
                const px = (e.clientX - rect.left) / rect.width;
                const py = (e.clientY - rect.top) / rect.height;
                const ry = ((px - 0.5) * 4.5).toFixed(2) + 'deg';
                const rx = ((0.5 - py) * 4.5).toFixed(2) + 'deg';
                el.style.setProperty('--rx', rx);
                el.style.setProperty('--ry', ry);
                el.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
                el.style.setProperty('--my', (py * 100).toFixed(1) + '%');
            };
            window.huhu3dReset = function (e) {
                const el = e.currentTarget;
                el.style.setProperty('--rx', '0deg');
                el.style.setProperty('--ry', '0deg');
            };
        </script>

        <div class="flex items-center justify-between gap-4">
            <div>
                <a href="{{ $cartPageUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Cart</a>
                <h1 class="mt-1 font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">Checkout</h1>
            </div>
        </div>

        {{-- Loading State --}}
        <div x-show="loading" class="grid grid-cols-1 lg:grid-cols-12 gap-6 animate-pulse">
            <div class="lg:col-span-7 h-96 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
            <div class="lg:col-span-5 h-72 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
        </div>

        {{-- Order Success Confirmation State --}}
        <section x-show="!loading && placedOrder" x-cloak class="rounded-[30px] bg-white border border-[#ECE8DE] shadow-huhu-card p-8 sm:p-10 max-w-2xl mx-auto text-center space-y-5">
            <div class="w-16 h-16 rounded-full bg-[#FFD900] text-[#171717] inline-flex items-center justify-center mx-auto shadow-sm">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-xs font-bold px-3.5 py-1 text-[#171717]" x-text="placedOrder?.order_number"></span>
                <h2 class="mt-3 font-display font-bold text-3xl text-[#171717]">Order Placed Successfully!</h2>
                <p class="mt-2 text-sm text-[#777777]">The restaurant has been notified and your order is now <strong class="capitalize text-[#171717]" x-text="placedOrder?.order_status"></strong>.</p>
            </div>

            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-5 text-sm space-y-2 text-left max-w-md mx-auto">
                <div class="flex justify-between">
                    <span class="text-[#777777]">Subtotal</span>
                    <span class="font-bold" x-text="formatMoney(placedOrder?.subtotal)"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#777777]">Delivery Fee</span>
                    <span class="font-bold" x-text="formatMoney(placedOrder?.delivery_fee)"></span>
                </div>
                <div x-show="Number(placedOrder?.service_fee || 0) > 0" x-cloak class="flex justify-between">
                    <span class="text-[#777777]">Service Fee</span>
                    <span class="font-bold" x-text="formatMoney(placedOrder?.service_fee)"></span>
                </div>
                <div x-show="Number(placedOrder?.discount_amount || 0) > 0" x-cloak class="flex justify-between text-emerald-700">
                    <span>Discount</span>
                    <span class="font-bold" x-text="'-' + formatMoney(placedOrder?.discount_amount)"></span>
                </div>
                <div x-show="Number(placedOrder?.tax_amount || 0) > 0" x-cloak class="flex justify-between">
                    <span class="text-[#777777]">Tax</span>
                    <span class="font-bold" x-text="formatMoney(placedOrder?.tax_amount)"></span>
                </div>
                <div class="flex justify-between pt-2 border-t border-[#ECE8DE] text-base">
                    <span class="font-bold text-[#171717]">Total Amount</span>
                    <span class="font-display font-bold text-[#171717]" x-text="formatMoney(placedOrder?.total_amount)"></span>
                </div>
                <div class="flex justify-between text-xs pt-1 text-[#777777]">
                    <span>Payment</span>
                    <span class="font-bold uppercase" x-text="formatStatus(placedOrder?.payment_method) + ' (' + placedOrder?.payment_status + ')'"></span>
                </div>
            </div>

            {{-- MMQR (MyanMyanPay) Payment Panel --}}
            <div x-show="placedOrder?.payment_method === 'mmqr' && placedOrder?.payment_status !== 'paid'" x-cloak class="rounded-2xl border border-[#DE3163]/30 bg-[#FFF5F7] p-5 max-w-md mx-auto space-y-3 text-left">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#DE3163] px-3 py-0.5 text-[11px] font-extrabold text-white">
                        MMQR
                    </span>
                    <span class="text-sm font-extrabold text-[#171717]" x-text="Number(Math.round(placedOrder?.total_amount || 0)).toLocaleString() + ' MMK'"></span>
                </div>

                <p class="text-xs text-[#555555]">
                    Complete your instant MMQR payment in <strong>MMK</strong>. Your order payment status updates automatically once confirmed.
                </p>

                <div x-show="mmpay.qrDataUrl" x-cloak class="rounded-2xl bg-white border border-[#DE3163]/20 p-4 flex flex-col items-center gap-2 text-center">
                    <img :src="mmpay.qrDataUrl" alt="MMQR Payment QR Code" class="w-52 h-52 rounded-xl border border-[#ECE8DE]" />
                    <div class="text-[11px] font-mono text-[#555555]" x-text="mmpay.gatewayOrderId ? 'Order Ref: ' + mmpay.gatewayOrderId : ''"></div>
                    <div x-show="mmpay.vendorQrRefId" class="text-[11px] font-mono text-[#777777]" x-text="'QR Ref: ' + mmpay.vendorQrRefId"></div>
                    <p class="text-xs font-semibold text-[#171717]">Scan this MMQR with KBZPay, WavePay, AYA Pay, or any MMQR-enabled app.</p>
                </div>

                <div x-show="mmpay.verifying" x-cloak class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-2.5 text-xs font-bold text-[#171717] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#DE3163] animate-pulse"></span>
                    <span>Waiting for MMQR payment confirmation...</span>
                </div>

                <div x-show="mmpay.error" x-cloak role="alert" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2 text-xs font-bold text-red-700" x-text="mmpay.error"></div>

                <button
                    type="button"
                    x-show="!mmpay.qrDataUrl"
                    @click="payWithMmqr()"
                    :disabled="mmpay.loading || mmpay.verifying"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#DE3163] hover:bg-[#c22553] text-white font-bold text-sm px-5 py-3.5 shadow-sm transition-colors disabled:opacity-60"
                >
                    <span x-text="mmpay.loading ? 'Generating MMQR...' : 'Generate MMQR Code'"></span>
                </button>

                <p class="text-center text-[11px] font-semibold text-[#777777]">
                    Payment powered by myanmyanpay
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <a :href="orderShowUrl(placedOrder?.id)" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn">
                    <span>Track &amp; View Order</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="{{ $ordersListUrl }}" class="w-full sm:w-auto inline-flex items-center justify-center rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-[#171717] font-bold text-sm px-6 py-3.5">
                    All My Orders
                </a>
            </div>
        </section>

        {{-- Empty Cart Guard --}}
        <section x-show="!loading && !placedOrder && items.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto">
            <h2 class="font-display font-bold text-2xl text-[#171717]">Nothing to check out</h2>
            <p class="mt-2 text-sm text-[#777777]">Add items from an approved restaurant before proceeding to checkout.</p>
            <a href="{{ $restaurantsPageUrl }}" class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3">
                Explore Restaurants &rarr;
            </a>
        </section>

        {{-- Checkout Form + Summary --}}
        <form x-show="!loading && !placedOrder && items.length > 0" x-cloak @submit.prevent="placeOrder()" class="huhu-3d-stage grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            <div class="lg:col-span-7 space-y-7">
                {{-- Step 1: Delivery Address --}}
                <section
                    onmousemove="window.huhu3dTilt(event)"
                    onmouseleave="window.huhu3dReset(event)"
                    class="huhu-3d-card huhu-3d-address rounded-[28px] border border-[#EAE0C5] p-6 space-y-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display font-bold text-xl text-[#171717]">1. Delivery Address</h2>
                        <a href="{{ $addressesCreateUrl }}" class="text-xs font-bold text-[#FF665F] hover:underline">+ Add Saved Address</a>
                    </div>

                    <div class="inline-flex rounded-full bg-white/85 backdrop-blur-xs border border-[#ECE8DE] p-1 shadow-xs">
                        <button
                            type="button"
                            @click="addressMode = 'saved'; refreshDeliveryQuote()"
                            :disabled="addresses.length === 0"
                            :class="addressMode === 'saved' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#171717] disabled:opacity-40'"
                            class="rounded-full px-4 py-1.5 text-xs font-bold transition-all"
                        >
                            Saved Address (<span x-text="addresses.length"></span>)
                        </button>
                        <button
                            type="button"
                            @click="addressMode = 'manual'; refreshDeliveryQuote()"
                            :class="addressMode === 'manual' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#171717]'"
                            class="rounded-full px-4 py-1.5 text-xs font-bold transition-all"
                        >
                            Enter Manually
                        </button>
                    </div>

                    {{-- Saved Address Picker --}}
                    <div x-show="addressMode === 'saved'" class="space-y-2.5">
                        <template x-for="addr in addresses" :key="addr.id">
                            <label
                                :class="form.customer_address_id === addr.id ? 'border-[#171717] bg-[#FFFBE6]/95 shadow-sm' : 'border-[#ECE8DE] bg-white/85 hover:border-[#FFD900]'"
                                class="huhu-3d-tile flex items-start gap-3 rounded-2xl border p-4 cursor-pointer"
                            >
                                <input type="radio" name="customer_address_id" :value="addr.id" x-model.number="form.customer_address_id" @change="refreshDeliveryQuote()" class="mt-1 text-[#171717] focus:ring-[#FFD900]" />
                                <div class="min-w-0 flex-1 text-sm">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-[#171717] text-[#FFD900] text-[10px] font-bold px-2 py-0.5 uppercase" x-text="addr.label || 'Address'"></span>
                                        <span class="font-bold text-[#171717]" x-text="addr.recipient_name"></span>
                                        <span x-show="addr.is_default" class="text-[11px] font-bold text-[#FF665F]">Default</span>
                                        <span x-show="addr.phone_verified_at" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Phone Verified</span>
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-[#171717]/80" x-text="addr.address_line"></p>
                                    <p class="mt-0.5 text-xs text-[#777777]" x-text="[addr.township, addr.city, addr.contact_phone].filter(Boolean).join(' • ')"></p>
                                </div>
                            </label>
                        </template>
                    </div>

                    {{-- Manual Address Inputs --}}
                    <div x-show="addressMode === 'manual'" x-cloak class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="co-name" class="block text-xs font-semibold uppercase tracking-wider text-[#777777] mb-1">Recipient Name</label>
                                <input id="co-name" type="text" x-model="form.recipient_name" placeholder="Full name" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            </div>
                            <div>
                                <label for="co-phone" class="block text-xs font-semibold uppercase tracking-wider text-[#777777] mb-1">Phone Number</label>
                                <input id="co-phone" type="text" x-model="form.recipient_phone" placeholder="09xxxxxxxxx" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            </div>
                        </div>
                        <div>
                            <label for="co-addr" class="block text-xs font-semibold uppercase tracking-wider text-[#777777] mb-1">Delivery Address</label>
                            <textarea id="co-addr" rows="2" x-model="form.delivery_address" placeholder="Street, building, floor, township..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                            <div>
                                <label for="co-lat" class="block text-xs font-semibold uppercase tracking-wider text-[#777777] mb-1">Latitude (Optional)</label>
                                <input id="co-lat" type="number" step="any" x-model="form.delivery_latitude" @input="debouncedDeliveryQuote()" placeholder="16.7740" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-sm" />
                            </div>
                            <div>
                                <label for="co-lng" class="block text-xs font-semibold uppercase tracking-wider text-[#777777] mb-1">Longitude (Optional)</label>
                                <input id="co-lng" type="number" step="any" x-model="form.delivery_longitude" @input="debouncedDeliveryQuote()" placeholder="96.1580" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-sm" />
                            </div>
                            <button type="button" @click="fillGps()" class="rounded-2xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] text-[#171717] font-bold text-xs py-3 px-4">
                                Use Current GPS
                            </button>
                        </div>
                    </div>

                    {{-- Delivery Contact Phone SMS OTP Verification Bar --}}
                    <div
                        x-show="activeRecipientPhone"
                        x-cloak
                        :class="isCurrentPhoneVerified ? 'bg-emerald-50/70 border-emerald-200' : 'bg-[#FFFBE6] border-[#FFD900]'"
                        class="rounded-2xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    >
                        <div class="flex items-start gap-3 min-w-0">
                            <span
                                :class="isCurrentPhoneVerified ? 'bg-emerald-600 text-white' : 'bg-[#171717] text-[#FFD900]'"
                                class="w-8 h-8 rounded-xl inline-flex items-center justify-center shrink-0 mt-0.5"
                                aria-hidden="true"
                            >
                                <svg x-show="isCurrentPhoneVerified" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <svg x-show="!isCurrentPhoneVerified" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-extrabold text-[#171717]" x-text="isCurrentPhoneVerified ? 'Delivery Phone Verified' : 'SMS OTP Verification Required'"></span>
                                    <span class="text-xs font-mono font-bold text-[#555555]" x-text="activeRecipientPhone"></span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-[#666666]" x-text="isCurrentPhoneVerified ? 'This delivery contact number is ready to place orders.' : 'Verify this delivery contact phone with a 6-digit SMS OTP code before placing your order.'"></p>
                            </div>
                        </div>

                        <button
                            x-show="!isCurrentPhoneVerified"
                            type="button"
                            @click="openPhoneOtpModal(activeRecipientPhone, false)"
                            class="self-start sm:self-center shrink-0 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-xs px-4 py-2.5 transition-colors"
                        >
                            Verify via SMS OTP
                        </button>
                    </div>
                </section>

                {{-- Step 2: Payment Method --}}
                <section
                    onmousemove="window.huhu3dTilt(event)"
                    onmouseleave="window.huhu3dReset(event)"
                    class="huhu-3d-card huhu-3d-payment rounded-[28px] border border-[#EAE0C5] p-6 space-y-4"
                >
                    <h2 class="font-display font-bold text-xl text-[#171717]">2. Payment Method</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="method in paymentMethods" :key="method.value">
                            <label
                                :class="form.payment_method === method.value ? 'border-[#171717] bg-[#FFFBE6]/95 shadow-sm' : 'border-[#ECE8DE] bg-white/85 hover:border-[#FFD900]'"
                                class="huhu-3d-tile flex items-start gap-3 rounded-2xl border p-3.5 cursor-pointer"
                            >
                                <input type="radio" name="payment_method" :value="method.value" x-model="form.payment_method" @change="refreshDeliveryQuote()" class="mt-0.5 text-[#171717] focus:ring-[#FFD900]" />
                                <div>
                                    <div class="text-sm font-bold text-[#171717]" x-text="method.label"></div>
                                    <div class="text-[11px] text-[#777777]" x-text="method.desc"></div>
                                </div>
                            </label>
                        </template>
                    </div>
                    <div x-show="!['cash_on_delivery', 'mmqr'].includes(form.payment_method)" x-cloak class="rounded-2xl border border-[#FFD900] bg-[#FFFBE6] p-4 sm:p-5">
                        <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                            <div class="shrink-0 rounded-xl border border-[#171717] bg-white p-2 text-center">
                                <svg aria-label="Demo payment QR code" role="img" viewBox="0 0 100 100" class="w-28 h-28">
                                    <rect width="100" height="100" fill="white" />
                                    <path fill="#171717" d="M4 4h30v30H4zm6 6v18h18V10zm3 3h12v12H13zM66 4h30v30H66zm6 6v18h18V10zm3 3h12v12H75zM4 66h30v30H4zm6 6v18h18V72zm3 3h12v12H13zM42 4h8v8h-8zm8 8h8v8h-8zm-8 8h8v8h-8zm8 8h8v8h-8zm-8 8h8v8h-8zm16 0h8v8h-8zm8 8h8v8h-8zm8-8h8v8h-8zm8 8h8v8h-8zm8-8h8v8h-8zM42 50h8v8h-8zm8 8h8v8h-8zm8-8h8v8h-8zm8 8h8v8h-8zm8 8h8v8h-8zm8-8h8v8h-8zM42 74h8v8h-8zm8 8h8v8h-8zm8-8h8v8h-8zm8 16h8v8h-8zm8-8h8v8h-8zm8 8h8v8h-8zm8-16h8v8h-8z" />
                                </svg>
                                <span class="block text-[9px] font-extrabold uppercase tracking-wider text-[#777]">Demo QR</span>
                            </div>
                            <div class="space-y-1 text-xs text-[#555]">
                                <p class="font-extrabold text-[#171717]" x-text="'Simulated ' + (paymentMethods.find((method) => method.value === form.payment_method)?.label || 'QR') + ' payment'"></p>
                                <p>This demo QR is illustrative only. No money is transferred or verified automatically.</p>
                                <p>After your simulated transfer, enter its transaction ID and attach the payment receipt. The order stays pending until an admin reviews it.</p>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="block text-xs font-bold text-[#171717]">Payment transaction ID
                                <input type="text" x-model="form.payment_transaction_id" maxlength="150" autocomplete="off" placeholder="Enter transaction/reference ID" class="mt-1.5 w-full rounded-xl border border-[#D8D1BE] bg-white px-3 py-2.5 text-sm font-normal focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            </label>
                            <label class="block text-xs font-bold text-[#171717]">Payment receipt
                                <input x-ref="paymentReceipt" type="file" accept="image/png,image/jpeg,image/webp,application/pdf" class="mt-1.5 block w-full rounded-xl border border-[#D8D1BE] bg-white px-3 py-2 text-xs font-normal file:mr-2 file:rounded-lg file:border-0 file:bg-[#171717] file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#FFD900]" />
                                <span class="mt-1 block text-[10px] font-normal text-[#777]">PNG, JPG, WebP, or PDF up to 5 MB</span>
                            </label>
                        </div>
                    </div>
                </section>

                {{-- Step 3: Voucher & Order Note --}}
                <section
                    onmousemove="window.huhu3dTilt(event)"
                    onmouseleave="window.huhu3dReset(event)"
                    class="huhu-3d-card huhu-3d-voucher rounded-[28px] border border-[#EAE0C5] p-6 space-y-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <label for="co-voucher" class="block font-display font-bold text-lg text-[#171717]">3. Voucher Code (Optional)</label>
                        <a href="{{ route('customer.vouchers.index') }}" class="text-xs font-bold text-[#FF665F] hover:underline">My Wallet &rarr;</a>
                    </div>
                    <div class="flex gap-2">
                        <input id="co-voucher" type="text" x-model="form.voucher_code" placeholder="Enter or pick a voucher code" class="flex-1 rounded-2xl bg-white/90 border border-[#E6E2D8] px-4 py-2.5 text-sm font-mono uppercase focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                        <button type="button" @click="applyVoucher()" :disabled="voucherLoading || !form.voucher_code.trim()" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-5 py-2.5 text-xs font-extrabold shadow-xs transition-colors cursor-pointer disabled:cursor-not-allowed" x-text="voucherLoading ? 'Checking…' : 'Apply'"></button>
                        <button type="button" x-show="appliedVoucher" x-cloak @click="clearVoucher()" class="rounded-2xl border border-[#DCD6C8] bg-white px-3 py-2.5 text-xs font-bold text-[#171717]">Remove</button>
                    </div>
                    <div x-show="walletAvailable.length > 0" x-cloak class="flex flex-wrap gap-1.5">
                        <template x-for="w in walletAvailable" :key="w.claim_id">
                            <button type="button" @click="form.voucher_code = w.voucher.code; applyVoucher()" class="rounded-full bg-white/90 border border-[#FFD900] px-3 py-1 text-[11px] font-bold text-[#171717] hover:bg-[#FFD900] transition-colors" x-text="w.voucher.code"></button>
                        </template>
                    </div>
                    <p x-show="voucherError" x-cloak class="text-xs font-bold text-[#D9382F]" x-text="voucherError"></p>
                    <p x-show="appliedVoucher" x-cloak class="text-xs font-bold text-emerald-700" x-text="`Applied ${appliedVoucher?.voucher_code}: -${formatMoney(appliedVoucher?.discount_amount)}`"></p>
                </section>

                {{-- Step 4: Order Note --}}
                <section
                    onmousemove="window.huhu3dTilt(event)"
                    onmouseleave="window.huhu3dReset(event)"
                    class="huhu-3d-card huhu-3d-note rounded-[28px] border border-[#EAE0C5] p-6 space-y-3"
                >
                    <label for="co-note" class="block font-display font-bold text-lg text-[#171717]">4. Note for Kitchen / Rider (Optional)</label>
                    <textarea id="co-note" rows="2" maxlength="500" x-model="form.customer_note" placeholder="Gate code, cutlery preference, call upon arrival..." class="w-full rounded-2xl bg-white/90 border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                </section>
            </div>

            {{-- Right Order Summary --}}
            <aside
                onmousemove="window.huhu3dTilt(event)"
                onmouseleave="window.huhu3dReset(event)"
                class="huhu-3d-card huhu-3d-summary lg:col-span-5 rounded-[28px] border border-[#FFD900]/85 p-6 space-y-5 lg:sticky lg:top-24"
            >
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Order Summary</h2>
                    <p class="text-xs text-[#777777] mt-0.5" x-text="(cart?.restaurant?.name || '') + ' — ' + (cart?.branch?.name || '')"></p>
                </div>

                <div class="divide-y divide-[#F2EFE7] max-h-64 overflow-y-auto pr-1">
                    <template x-for="item in items" :key="item.id">
                        <div class="py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
                            <div class="min-w-0">
                                <span class="font-bold text-[#171717]" x-text="item.quantity + '× ' + item.menu_item_name"></span>
                                <div x-show="item.variant_name" class="text-[11px] text-[#777777]" x-text="item.variant_name"></div>
                            </div>
                            <span class="font-bold text-[#171717] shrink-0" x-text="formatMoney(item.line_total)"></span>
                        </div>
                    </template>
                </div>

                <div class="pt-3 border-t border-[#ECE8DE] space-y-2 text-sm">
                    <div class="flex justify-between text-[#777777]">
                        <span>Subtotal</span>
                        <span class="font-bold text-[#171717]" x-text="formatMoney(quote.subtotal ?? summary.subtotal)"></span>
                    </div>
                    <div class="flex justify-between items-start text-[#777777]">
                        <div>
                            <span>Delivery Fee</span>
                            <div x-show="quote.deliverable && (quote.service_zone_name || quote.distance_km !== null)" x-cloak class="text-[11px] text-[#777777]">
                                <span x-show="quote.service_zone_name" x-text="quote.service_zone_name"></span>
                                <span x-show="quote.service_zone_name && quote.distance_km !== null"> &middot; </span>
                                <span x-show="quote.distance_km !== null" x-text="Number(quote.distance_km).toFixed(2) + ' km'"></span>
                            </div>
                        </div>
                        <span x-show="quoteLoading" class="text-xs font-semibold text-[#777777]">Calculating…</span>
                        <span x-show="!quoteLoading && quote.deliverable" x-cloak class="font-bold text-[#171717]" x-text="formatMoney(quote.delivery_fee)"></span>
                        <span x-show="!quoteLoading && quote.deliverable === false" x-cloak class="text-xs font-bold text-[#D9382F]">Unavailable</span>
                        <span x-show="!quoteLoading && quote.deliverable === null" class="text-xs font-semibold">Select address</span>
                    </div>
                    <div x-show="!quoteLoading && quote.deliverable && Number(quote.service_fee || 0) > 0" x-cloak class="flex justify-between text-[#777777]">
                        <span>Service Fee</span>
                        <span class="font-bold text-[#171717]" x-text="formatMoney(quote.service_fee)"></span>
                    </div>
                    <div x-show="Number(quote.discount_amount || appliedVoucher?.discount_amount || 0) > 0" x-cloak class="flex justify-between text-emerald-700 font-semibold">
                        <span>Voucher (<span class="font-mono" x-text="quote.voucher_code || appliedVoucher?.voucher_code"></span>)</span>
                        <span x-text="'-' + formatMoney(quote.discount_amount ?? appliedVoucher?.discount_amount)"></span>
                    </div>
                    <template x-for="(taxRow, tIdx) in (quote.tax_details || [])" :key="tIdx">
                        <div class="flex justify-between text-[#777777]">
                            <span>
                                <span x-text="taxRow.tax_name || 'Tax'"></span>
                                <span class="text-[11px]" x-text="` (${Number(taxRow.rate_percent || 0).toFixed(2).replace(/\.00$/, '')}%${taxRow.is_inclusive ? ' incl.' : ''})`"></span>
                            </span>
                            <span class="font-bold text-[#171717]" x-text="taxRow.is_inclusive ? (formatMoney(taxRow.tax_amount) + ' (incl.)') : formatMoney(taxRow.tax_amount)"></span>
                        </div>
                    </template>
                    <div x-show="!quoteLoading && quote.deliverable" x-cloak class="pt-2 border-t border-[#ECE8DE] flex justify-between text-base font-extrabold text-[#171717]">
                        <span>Total Payable</span>
                        <span x-text="formatMoney(quote.total_amount ?? Math.max(0, Number(summary.subtotal || 0) + Number(quote.delivery_fee || 0) + Number(quote.service_fee || 0) + Number(quote.exclusive_tax_amount || 0) - Number(quote.discount_amount || appliedVoucher?.discount_amount || 0)))"></span>
                    </div>
                </div>

                <div x-show="!quoteLoading && quote.deliverable === false && quote.reason" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3.5 text-xs font-bold text-[#D9382F]" x-text="quote.reason"></div>

                <div x-show="quote.deliverable !== false" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900]/70 p-3.5 text-xs text-[#171717]/80">
                    <span x-show="quote.deliverable && quote.service_zone_name" x-cloak>
                        Covered by <strong x-text="quote.service_zone_name"></strong>. Final delivery fee is confirmed on order placement.
                    </span>
                    <span x-show="!quote.deliverable || !quote.service_zone_name">
                        Delivery fee is calculated from your delivery coordinates, branch radius, and active service zone fee rules.
                    </span>
                </div>

                <div x-show="submitError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3.5 space-y-2.5">
                    <p class="text-xs font-bold text-[#D9382F]" x-text="submitError"></p>
                    <button
                        x-show="needsPhoneOtp"
                        type="button"
                        @click="openPhoneOtpModal(otpModal.phone || activeRecipientPhone, true)"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-extrabold px-3.5 py-2 transition-colors"
                    >
                        <span>Verify Phone Number Now &rarr;</span>
                    </button>
                </div>

                <button
                    type="submit"
                    :disabled="submitting || quoteLoading || !quote.deliverable || quote.total_amount === null"
                    class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-60 text-[#FFD900] font-bold text-sm py-4 px-6 shadow-huhu-btn transition-all"
                    x-text="submitting ? 'Placing Order...' : (quoteLoading ? 'Updating Quote...' : (quote.deliverable === false ? 'Address Outside Coverage' : 'Place Order'))"
                ></button>
            </aside>
        </form>

        {{-- =========================================================
             DELIVERY PHONE SMS OTP VERIFICATION MODAL
        ========================================================== --}}
        <div
            x-show="otpModal.open"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            role="dialog"
            aria-modal="true"
            aria-label="Verify Delivery Contact Phone"
            @keydown.escape.window="closePhoneOtpModal()"
            class="!mt-0 fixed inset-0 z-[70] flex items-end sm:items-center justify-center bg-[#171717]/70 backdrop-blur-sm p-0 sm:p-4"
        >
            <div
                x-show="otpModal.open"
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 translate-y-6 sm:translate-y-3 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
                @click.outside="closePhoneOtpModal()"
                class="w-full sm:max-w-md overflow-hidden rounded-t-[32px] sm:rounded-[30px] border-2 border-[#FFD900]/80 bg-gradient-to-b from-white via-[#FFFDF7] to-[#FFF7D9] shadow-[0_8px_0_rgba(23,23,23,0.9),0_32px_64px_-16px_rgba(23,23,23,0.5)]"
            >
                {{-- Top Golden Gradient Header --}}
                <div class="relative overflow-hidden bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400] px-6 pt-6 pb-5 border-b border-[#171717]/10">
                    <div class="pointer-events-none absolute -top-10 -right-10 w-32 h-32 rounded-full bg-white/30"></div>
                    <div class="pointer-events-none absolute -bottom-12 left-8 w-28 h-28 rounded-full bg-[#FF665F]/15"></div>

                    <div class="relative z-10 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3.5">
                            <span class="w-11 h-11 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0 shadow-md">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <div>
                                <span class="inline-flex items-center gap-1 rounded-full bg-[#171717]/10 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-[#171717]">
                                    SMS Security Check
                                </span>
                                <h2 class="mt-1 font-display font-bold text-2xl text-[#171717] leading-tight">Verify Delivery Phone</h2>
                                <p class="mt-0.5 text-xs font-medium text-[#171717]/75">Confirm your contact number with a 6-digit SMS OTP.</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="closePhoneOtpModal()"
                            aria-label="Close verification modal"
                            class="w-9 h-9 rounded-full bg-white/85 hover:bg-white border border-white text-[#171717] inline-flex items-center justify-center shrink-0 shadow-xs transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Modal Body --}}
                <div class="p-6 space-y-5">
                    <div x-show="otpModal.notice" x-cloak role="status" class="flex items-start gap-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800 shadow-xs">
                        <svg class="w-4 h-4 shrink-0 text-emerald-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-text="otpModal.notice"></span>
                    </div>

                    <div x-show="otpModal.error" x-cloak role="alert" class="flex items-start gap-2.5 rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/45 px-4 py-3 text-xs font-bold text-[#D9382F] shadow-xs">
                        <svg class="w-4 h-4 shrink-0 text-[#FF665F] mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                        <span x-text="otpModal.error"></span>
                    </div>

                    {{-- Step 1: Phone & Send OTP --}}
                    <div class="rounded-2xl bg-white/90 border border-[#ECE4CF] p-4 shadow-xs space-y-2.5">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-[#171717] text-[#FFD900] text-[10px] font-extrabold inline-flex items-center justify-center">1</span>
                            <label for="otp-phone-input" class="block text-xs font-extrabold uppercase tracking-wider text-[#171717]">Delivery Contact Phone</label>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input
                                id="otp-phone-input"
                                type="tel"
                                x-model.trim="otpModal.phone"
                                :readonly="addressMode === 'saved'"
                                placeholder="09xxxxxxxxx"
                                class="flex-1 rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-sm font-bold text-[#171717] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] read-only:bg-[#F5F2EA]"
                            />
                            <button
                                type="button"
                                @click="sendPhoneOtp()"
                                :disabled="otpModal.sending || !otpModal.phone || otpModal.cooldown > 0"
                                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-extrabold text-xs px-4 py-2.5 whitespace-nowrap shadow-xs transition-all cursor-pointer"
                            >
                                <span x-text="otpModal.sending ? 'Sending...' : (otpModal.cooldown > 0 ? ('Resend (' + otpModal.cooldown + 's)') : (otpModal.sent ? 'Resend Code' : 'Send OTP'))"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Step 2: Enter 6-Digit SMS Code --}}
                    <div class="rounded-2xl bg-white/90 border border-[#ECE4CF] p-4 shadow-xs space-y-2.5">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-[#FFD900] text-[#171717] text-[10px] font-extrabold inline-flex items-center justify-center">2</span>
                            <label for="otp-code-input" class="block text-xs font-extrabold uppercase tracking-wider text-[#171717]">6-Digit Verification Code</label>
                        </div>
                        <input
                            id="otp-code-input"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            x-model="otpModal.code"
                            @input="otpModal.code = otpModal.code.replace(/\D/g, '').slice(0, 6)"
                            @keydown.enter.prevent="otpModal.code.length === 6 && verifyPhoneOtp()"
                            placeholder="• • • • • •"
                            class="w-full rounded-xl bg-[#FFFBE6]/65 border-2 border-[#E6DFC8] px-4 py-3 text-center font-mono font-extrabold text-xl tracking-[0.45em] text-[#171717] placeholder-[#B8AE94] focus:border-[#171717] focus:bg-white focus:ring-2 focus:ring-[#FFD900] transition-all"
                        />
                        <p class="text-[11px] leading-relaxed text-[#777777]">
                            Verification remains valid for 30 minutes (and permanently verifies your selected saved address).
                        </p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="closePhoneOtpModal()"
                            :disabled="otpModal.verifying"
                            class="flex-1 rounded-2xl bg-white hover:bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717]/30 text-[#171717] font-bold text-sm py-3 transition-all cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="verifyPhoneOtp()"
                            :disabled="otpModal.verifying || otpModal.code.length !== 6 || !otpModal.phone"
                            class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-45 text-[#FFD900] font-extrabold text-sm py-3 shadow-huhu-btn transition-all cursor-pointer"
                        >
                            <span x-text="otpModal.verifying ? 'Verifying...' : (otpModal.retryOrderAfterVerify ? 'Verify & Place Order' : 'Verify Phone')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.huhuCustomerCheckout = function (config = {}) {
            const headers = { Accept: 'application/json' };
            const orderShowTemplate = @js($orderShowTemplate);

            return {
                loading: true,
                submitting: false,
                submitError: '',
                needsPhoneOtp: false,
                cart: null,
                items: [],
                summary: { item_count: 0, subtotal: 0 },
                addresses: [],
                addressMode: 'saved',
                placedOrder: null,
                quoteLoading: false,
                quoteTimer: null,
                quoteSeq: 0,
                quote: {
                    deliverable: null,
                    reason: '',
                    subtotal: null,
                    delivery_fee: null,
                    service_fee: 0,
                    discount_amount: 0,
                    tax_amount: 0,
                    exclusive_tax_amount: 0,
                    tax_details: [],
                    total_amount: null,
                    voucher_code: null,
                    distance_km: null,
                    service_zone_name: null,
                },
                walletAvailable: [],
                voucherLoading: false,
                voucherError: '',
                appliedVoucher: null,
                verifiedAccountPhone: config.verifiedAccountPhone || null,
                sessionVerifiedPhones: [],
                popup: { open: false, type: 'success', message: '' },
                popupTimer: null,
                cooldownTimer: null,

                otpModal: {
                    open: false,
                    phone: '',
                    code: '',
                    sent: false,
                    sending: false,
                    verifying: false,
                    cooldown: 0,
                    notice: '',
                    error: '',
                    retryOrderAfterVerify: false,
                },

                paymentMethods: [
                    { value: 'cash_on_delivery', label: 'Cash on Delivery', desc: 'Pay cash directly to the HuHu rider.' },
                    { value: 'mmqr', label: 'MMQR (MyanMyanPay)', desc: 'Instant MMQR payment in MMK powered by myanmyanpay.' },
                ],

                mmpay: {
                    loading: false,
                    verifying: false,
                    error: '',
                    gatewayOrderId: null,
                    vendorQrRefId: null,
                    qrDataUrl: null,
                    poller: null,
                },

                form: {
                    customer_address_id: null,
                    recipient_name: @js(auth()->user()?->name ?? ''),
                    recipient_phone: @js(auth()->user()?->phone ?? ''),
                    delivery_address: '',
                    delivery_latitude: '',
                    delivery_longitude: '',
                    payment_method: 'cash_on_delivery',
                    payment_transaction_id: '',
                    voucher_code: new URLSearchParams(window.location.search).get('voucher') || '',
                    customer_note: '',
                },

                get selectedSavedAddress() {
                    if (this.addressMode !== 'saved' || !this.form.customer_address_id) return null;
                    return this.addresses.find((a) => Number(a.id) === Number(this.form.customer_address_id)) || null;
                },

                get activeRecipientPhone() {
                    if (this.addressMode === 'saved') {
                        return (this.selectedSavedAddress?.contact_phone || '').trim();
                    }
                    return (this.form.recipient_phone || '').trim();
                },

                get isCurrentPhoneVerified() {
                    const phone = this.activeRecipientPhone;
                    if (!phone) return false;
                    if (this.addressMode === 'saved' && this.selectedSavedAddress?.phone_verified_at) {
                        return true;
                    }
                    const digits = this.normalizeDigits(phone);
                    if (this.verifiedAccountPhone && this.normalizeDigits(this.verifiedAccountPhone) === digits) {
                        return true;
                    }
                    return this.sessionVerifiedPhones.some((p) => this.normalizeDigits(p) === digits);
                },

                init() {
                    this.loadData();
                },

                normalizeDigits(val) {
                    const d = String(val || '').replace(/\D/g, '');
                    if (d.startsWith('959')) return '0' + d.slice(2);
                    return d;
                },

                orderShowUrl(id) {
                    return orderShowTemplate.replace('__ID__', encodeURIComponent(id || ''));
                },

                formatStatus(s) {
                    return String(s || '').replace(/_/g, ' ');
                },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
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

                async loadData() {
                    this.loading = true;
                    try {
                        const [cartRes, addrRes, walletRes] = await Promise.all([
                            window.axios.get(@js(route('cart.show')), { headers }),
                            window.axios.get(@js(route('addresses.index')), { headers }),
                            window.axios.get(@js(route('customer.vouchers.index')), { headers }).catch(() => null),
                        ]);
                        this.cart = cartRes.data?.data || null;
                        this.items = cartRes.data?.items || [];
                        this.summary = cartRes.data?.summary || { item_count: 0, subtotal: 0 };
                        this.addresses = addrRes.data?.data || [];
                        const walletItems = Array.isArray(walletRes?.data?.data) ? walletRes.data.data : [];
                        this.walletAvailable = walletItems.filter((w) => w.wallet_status === 'available');

                        if (this.addresses.length > 0) {
                            const def = this.addresses.find((a) => a.is_default) || this.addresses[0];
                            this.form.customer_address_id = def.id;
                            this.addressMode = 'saved';
                        } else {
                            this.addressMode = 'manual';
                        }

                        if (this.items.length > 0) {
                            await this.refreshDeliveryQuote();
                            if (this.form.voucher_code.trim()) {
                                await this.applyVoucher();
                            }
                        }
                    } catch (err) {
                        this.submitError = err?.response?.data?.message || 'Unable to load checkout details.';
                    } finally {
                        this.loading = false;
                    }
                },

                debouncedDeliveryQuote() {
                    if (this.quoteTimer) clearTimeout(this.quoteTimer);
                    this.quoteTimer = setTimeout(() => {
                        this.quoteTimer = null;
                        this.refreshDeliveryQuote();
                    }, 300);
                },

                async refreshDeliveryQuote() {
                    if (!this.cart?.branch?.id) return;
                    const reqId = ++this.quoteSeq;
                    this.quoteLoading = true;
                    try {
                        const payload = {
                            restaurant_branch_id: this.cart.branch.id,
                            payment_method: this.form.payment_method,
                            voucher_code: this.appliedVoucher?.voucher_code || (this.form.voucher_code.trim() || null),
                        };
                        if (this.addressMode === 'saved' && this.form.customer_address_id) {
                            payload.customer_address_id = this.form.customer_address_id;
                        } else if (this.form.delivery_latitude !== '' && this.form.delivery_longitude !== '') {
                            payload.delivery_latitude = Number(this.form.delivery_latitude);
                            payload.delivery_longitude = Number(this.form.delivery_longitude);
                        }

                        const res = await window.axios.post(@js(route('orders.quote-preview')), payload, { headers });
                        if (reqId !== this.quoteSeq) return;
                        const data = res.data?.data || {};
                        this.quote = {
                            deliverable: data.deliverable ?? null,
                            reason: data.reason || '',
                            subtotal: data.subtotal ?? this.summary.subtotal,
                            delivery_fee: data.delivery_fee ?? null,
                            service_fee: data.service_fee ?? 0,
                            discount_amount: data.discount_amount ?? 0,
                            tax_amount: data.tax_amount ?? 0,
                            exclusive_tax_amount: data.exclusive_tax_amount ?? 0,
                            tax_details: Array.isArray(data.tax_details) ? data.tax_details : [],
                            total_amount: data.total_amount ?? null,
                            voucher_code: data.voucher_code || null,
                            distance_km: data.distance_km ?? null,
                            service_zone_name: data.service_zone_name || null,
                        };
                    } catch (err) {
                        if (reqId !== this.quoteSeq) return;
                        this.quote = {
                            deliverable: null,
                            reason: '',
                            subtotal: this.summary.subtotal,
                            delivery_fee: null,
                            service_fee: 0,
                            discount_amount: 0,
                            tax_amount: 0,
                            exclusive_tax_amount: 0,
                            tax_details: [],
                            total_amount: null,
                            voucher_code: null,
                            distance_km: null,
                            service_zone_name: null,
                        };
                    } finally {
                        if (reqId === this.quoteSeq) {
                            this.quoteLoading = false;
                        }
                    }
                },

                fillGps() {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition((pos) => {
                        this.form.delivery_latitude = Number(pos.coords.latitude).toFixed(6);
                        this.form.delivery_longitude = Number(pos.coords.longitude).toFixed(6);
                        this.refreshDeliveryQuote();
                    });
                },

                async applyVoucher() {
                    if (!this.form.voucher_code.trim() || !this.cart?.branch?.id) return;
                    this.voucherLoading = true;
                    this.voucherError = '';
                    try {
                        const res = await window.axios.post(
                            @js(route('orders.voucher-preview')),
                            {
                                voucher_code: this.form.voucher_code.trim(),
                                restaurant_branch_id: this.cart.branch.id,
                                subtotal: Number(this.summary.subtotal || 0),
                                delivery_fee: Number(this.quote.delivery_fee || 0),
                                payment_method: this.form.payment_method,
                            },
                            { headers }
                        );
                        this.appliedVoucher = res.data?.data || null;
                        await this.refreshDeliveryQuote();
                    } catch (err) {
                        this.appliedVoucher = null;
                        this.voucherError = err?.response?.data?.message || 'Voucher is not eligible.';
                    } finally {
                        this.voucherLoading = false;
                    }
                },

                async clearVoucher() {
                    this.form.voucher_code = '';
                    this.appliedVoucher = null;
                    this.voucherError = '';
                    await this.refreshDeliveryQuote();
                },

                openPhoneOtpModal(phone, retryAfterVerify = false) {
                    this.otpModal.open = true;
                    this.otpModal.phone = (phone || this.activeRecipientPhone || '').trim();
                    this.otpModal.code = '';
                    this.otpModal.notice = '';
                    this.otpModal.error = '';
                    this.otpModal.retryOrderAfterVerify = Boolean(retryAfterVerify);
                },

                closePhoneOtpModal() {
                    if (this.otpModal.verifying) return;
                    this.otpModal.open = false;
                },

                startCooldown(seconds = 60) {
                    if (this.cooldownTimer) window.clearInterval(this.cooldownTimer);
                    this.otpModal.cooldown = seconds;
                    this.cooldownTimer = window.setInterval(() => {
                        if (this.otpModal.cooldown <= 1) {
                            this.otpModal.cooldown = 0;
                            window.clearInterval(this.cooldownTimer);
                            this.cooldownTimer = null;
                        } else {
                            this.otpModal.cooldown -= 1;
                        }
                    }, 1000);
                },

                async sendPhoneOtp() {
                    if (this.otpModal.sending || !this.otpModal.phone) return;
                    this.otpModal.sending = true;
                    this.otpModal.error = '';
                    this.otpModal.notice = '';
                    try {
                        const res = await window.axios.post(
                            @js(route('orders.phone-otp.send')),
                            { phone: this.otpModal.phone },
                            { headers }
                        );
                        this.otpModal.sent = true;
                        this.otpModal.phone = res.data?.phone || this.otpModal.phone;
                        this.otpModal.notice = res.data?.message || 'A 6-digit SMS verification code has been sent.';
                        this.startCooldown(60);
                        this.showPopup('success', 'SMS verification code sent.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.otpModal.error = errs
                            ? Object.values(errs).flat()[0]
                            : (err?.response?.data?.message || 'Unable to send SMS verification code.');
                    } finally {
                        this.otpModal.sending = false;
                    }
                },

                async verifyPhoneOtp() {
                    if (this.otpModal.verifying || this.otpModal.code.length !== 6 || !this.otpModal.phone) return;
                    this.otpModal.verifying = true;
                    this.otpModal.error = '';
                    this.otpModal.notice = '';

                    try {
                        const payload = {
                            phone: this.otpModal.phone,
                            code: this.otpModal.code,
                        };
                        if (this.addressMode === 'saved' && this.form.customer_address_id) {
                            payload.customer_address_id = Number(this.form.customer_address_id);
                        }

                        const res = await window.axios.post(
                            @js(route('orders.phone-otp.verify')),
                            payload,
                            { headers }
                        );

                        const verifiedPhone = res.data?.phone || this.otpModal.phone;
                        this.sessionVerifiedPhones.push(verifiedPhone);

                        if (this.addressMode === 'saved' && this.selectedSavedAddress) {
                            this.selectedSavedAddress.phone_verified_at = new Date().toISOString();
                        } else if (this.addressMode === 'manual') {
                            this.form.recipient_phone = verifiedPhone;
                        }

                        const shouldRetryOrder = this.otpModal.retryOrderAfterVerify;
                        this.otpModal.open = false;
                        this.otpModal.code = '';
                        this.submitError = '';
                        this.needsPhoneOtp = false;

                        this.showPopup('success', shouldRetryOrder ? 'Phone verified! Placing your order...' : 'Delivery phone verified!');

                        if (shouldRetryOrder) {
                            await this.placeOrder();
                        }
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.otpModal.error = errs
                            ? Object.values(errs).flat()[0]
                            : (err?.response?.data?.message || 'Invalid or expired verification code.');
                    } finally {
                        this.otpModal.verifying = false;
                    }
                },

                async placeOrder() {
                    if (this.quoteLoading || !this.quote.deliverable || this.quote.total_amount === null) {
                        this.submitError = 'Please wait for your delivery, tax, and total quote to finish calculating.';
                        return;
                    }
                    this.submitting = true;
                    this.submitError = '';
                    this.needsPhoneOtp = false;
                    try {
                        const payload = {
                            payment_method: this.form.payment_method,
                            voucher_code: this.appliedVoucher?.voucher_code || (this.form.voucher_code.trim() || null),
                            customer_note: this.form.customer_note.trim() || null,
                        };
                        if (this.quote.total_amount !== null && this.quote.total_amount !== undefined) {
                            payload.expected_total_amount = Number(this.quote.total_amount);
                        }

                        if (this.addressMode === 'saved' && this.form.customer_address_id) {
                            payload.customer_address_id = this.form.customer_address_id;
                        } else {
                            payload.recipient_name = this.form.recipient_name.trim();
                            payload.recipient_phone = this.form.recipient_phone.trim();
                            payload.delivery_address = this.form.delivery_address.trim();
                            if (this.form.delivery_latitude !== '' && this.form.delivery_longitude !== '') {
                                payload.delivery_latitude = Number(this.form.delivery_latitude);
                                payload.delivery_longitude = Number(this.form.delivery_longitude);
                            }
                        }
                        let body = payload;
                        if (!['cash_on_delivery', 'mmqr'].includes(this.form.payment_method)) {
                            const receipt = this.$refs.paymentReceipt?.files?.[0];
                            if (!this.form.payment_transaction_id.trim() || !receipt) {
                                this.submitError = 'Enter the payment transaction ID and attach the receipt to continue.';
                                return;
                            }
                            body = new FormData();
                            Object.entries(payload).forEach(([key, value]) => body.append(key, value ?? ''));
                            body.append('payment_transaction_id', this.form.payment_transaction_id.trim());
                            body.append('payment_receipt', receipt);
                        }

                        const res = await window.axios.post(@js(route('orders.store')), body, { headers });
                        this.placedOrder = res.data?.data || null;
                    } catch (err) {
                        const data = err?.response?.data || {};
                        const errs = data.errors;
                        this.submitError = errs
                            ? Object.values(errs).flat()[0]
                            : (data.message || 'Unable to place order. Please review your details.');

                        if (err?.response?.status === 409 && data.total_changed && data.quote) {
                            this.quote = {
                                ...this.quote,
                                ...data.quote,
                            };
                            this.showPopup('error', data.message || 'Order total updated. Please review before placing.');
                        } else if (err?.response?.status === 422 && data.requires_phone_verification) {
                            this.needsPhoneOtp = true;
                            this.openPhoneOtpModal(data.verification_phone || this.activeRecipientPhone, true);
                        }
                    } finally {
                        this.submitting = false;
                    }
                },

                async payWithMmqr() {
                    if (!this.placedOrder?.id || this.mmpay.loading || this.mmpay.verifying) return;
                    this.mmpay.loading = true;
                    this.mmpay.error = '';

                    try {
                        const res = await window.axios.post(@js(route('mmpay.create')), {
                            order_id: this.placedOrder.id,
                        }, { headers });

                        const data = res.data?.data || {};
                        const gatewayOrderId = data.order_id;
                        const qrString = data.qr;

                        if (!gatewayOrderId) {
                            throw new Error('Unable to obtain MMQR order reference.');
                        }
                        if (!qrString) {
                            throw new Error('MMQR payment service did not return a QR code. Please try again.');
                        }
                        if (typeof window.huhuRenderQr !== 'function') {
                            throw new Error('QR renderer is not available. Please refresh and try again.');
                        }

                        this.mmpay.gatewayOrderId = gatewayOrderId;
                        this.mmpay.vendorQrRefId = data.vendor_qr_ref_id || null;
                        this.mmpay.qrDataUrl = await window.huhuRenderQr(qrString);
                        this.mmpay.loading = false;

                        this.startMmpayVerificationPolling(gatewayOrderId);
                    } catch (err) {
                        this.mmpay.loading = false;
                        this.mmpay.error = err?.response?.data?.message || err?.message || 'MMQR payment service is temporarily unavailable.';
                    }
                },

                startMmpayVerificationPolling(gatewayOrderId) {
                    if (this.mmpay.poller) {
                        window.clearInterval(this.mmpay.poller);
                    }
                    this.mmpay.verifying = true;
                    this.mmpay.error = '';
                    const statusUrl = @js(route('mmpay.status', ['gatewayOrderId' => '__ID__'])).replace('__ID__', encodeURIComponent(gatewayOrderId)) + '?sync=1';
                    let attempts = 0;

                    const checkStatus = async () => {
                        attempts += 1;
                        try {
                            const res = await window.axios.get(statusUrl, { headers });
                            const st = res.data?.data?.status;
                            if (st === 'paid') {
                                window.clearInterval(this.mmpay.poller);
                                window.location.href = this.orderShowUrl(this.placedOrder.id);
                                return;
                            }
                            if (['failed', 'cancelled', 'expired'].includes(st)) {
                                window.clearInterval(this.mmpay.poller);
                                this.mmpay.verifying = false;
                                this.mmpay.qrDataUrl = null;
                                this.mmpay.error = `Payment ${st}. Please generate a new MMQR code or choose another method.`;
                                return;
                            }
                        } catch (e) {}

                        if (attempts >= 60) {
                            window.clearInterval(this.mmpay.poller);
                            this.mmpay.verifying = false;
                            this.showPopup('success', 'Payment is still verifying. Check your order status page.');
                        }
                    };

                    this.mmpay.poller = window.setInterval(checkStatus, 3000);
                },
            };
        };
    </script>
</x-customer-layout>