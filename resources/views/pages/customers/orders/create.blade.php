@php
    $cartPageUrl = Route::has('customer.cart.index') ? route('customer.cart.index') : url('/customer/cart');
    $addressesCreateUrl = Route::has('customer.addresses.create') ? route('customer.addresses.create') : url('/customer/addresses/create');
    $orderShowTemplate = Route::has('customer.orders.show')
        ? route('customer.orders.show', ['order' => '__ID__'])
        : url('/customer/orders/__ID__');
    $ordersListUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
    $restaurantsPageUrl = Route::has('customer.restaurants.index') ? route('customer.restaurants.index') : route('restaurants.index');
@endphp

<x-customer-layout title="Checkout — HuHu Food Delivery" active-nav="orders">
    <div x-data="huhuCustomerCheckout()" class="space-y-6">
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
                <div class="flex justify-between pt-2 border-t border-[#ECE8DE] text-base">
                    <span class="font-bold text-[#171717]">Total Amount</span>
                    <span class="font-display font-bold text-[#171717]" x-text="formatMoney(placedOrder?.total_amount)"></span>
                </div>
                <div class="flex justify-between text-xs pt-1 text-[#777777]">
                    <span>Payment</span>
                    <span class="font-bold uppercase" x-text="formatStatus(placedOrder?.payment_method) + ' (' + placedOrder?.payment_status + ')'"></span>
                </div>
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
        <form x-show="!loading && !placedOrder && items.length > 0" x-cloak @submit.prevent="placeOrder()" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-6">
                {{-- Step 1: Delivery Address --}}
                <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display font-bold text-xl text-[#171717]">1. Delivery Address</h2>
                        <a href="{{ $addressesCreateUrl }}" class="text-xs font-bold text-[#FF665F] hover:underline">+ Add Saved Address</a>
                    </div>

                    <div class="inline-flex rounded-full bg-[#FFFDF8] border border-[#ECE8DE] p-1">
                        <button
                            type="button"
                            @click="addressMode = 'saved'; refreshDeliveryQuote()"
                            :disabled="addresses.length === 0"
                            :class="addressMode === 'saved' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#171717] disabled:opacity-40'"
                            class="rounded-full px-4 py-1.5 text-xs font-bold transition-all"
                        >
                            Saved Address (<span x-text="addresses.length"></span>)
                        </button>
                        <button
                            type="button"
                            @click="addressMode = 'manual'; refreshDeliveryQuote()"
                            :class="addressMode === 'manual' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#171717]'"
                            class="rounded-full px-4 py-1.5 text-xs font-bold transition-all"
                        >
                            Enter Manually
                        </button>
                    </div>

                    {{-- Saved Address Picker --}}
                    <div x-show="addressMode === 'saved'" class="space-y-2.5">
                        <template x-for="addr in addresses" :key="addr.id">
                            <label
                                :class="form.customer_address_id === addr.id ? 'border-[#171717] bg-[#FFFBE6]' : 'border-[#ECE8DE] bg-[#FFFDF8] hover:border-[#FFD900]'"
                                class="flex items-start gap-3 rounded-2xl border p-4 cursor-pointer transition-all"
                            >
                                <input type="radio" name="customer_address_id" :value="addr.id" x-model.number="form.customer_address_id" @change="refreshDeliveryQuote()" class="mt-1 text-[#171717] focus:ring-[#FFD900]" />
                                <div class="min-w-0 flex-1 text-sm">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-[#171717] text-[#FFD900] text-[10px] font-bold px-2 py-0.5 uppercase" x-text="addr.label || 'Address'"></span>
                                        <span class="font-bold text-[#171717]" x-text="addr.recipient_name"></span>
                                        <span x-show="addr.is_default" class="text-[11px] font-bold text-[#FF665F]">Default</span>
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
                </section>

                {{-- Step 2: Payment Method --}}
                <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                    <h2 class="font-display font-bold text-xl text-[#171717]">2. Payment Method</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="method in paymentMethods" :key="method.value">
                            <label
                                :class="form.payment_method === method.value ? 'border-[#171717] bg-[#FFFBE6]' : 'border-[#ECE8DE] bg-[#FFFDF8] hover:border-[#FFD900]'"
                                class="flex items-start gap-3 rounded-2xl border p-3.5 cursor-pointer transition-all"
                            >
                                <input type="radio" name="payment_method" :value="method.value" x-model="form.payment_method" class="mt-0.5 text-[#171717] focus:ring-[#FFD900]" />
                                <div>
                                    <div class="text-sm font-bold text-[#171717]" x-text="method.label"></div>
                                    <div class="text-[11px] text-[#777777]" x-text="method.desc"></div>
                                </div>
                            </label>
                        </template>
                    </div>
                </section>

                {{-- Step 3: Voucher & Order Note --}}
                <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <label for="co-voucher" class="block font-display font-bold text-lg text-[#171717]">3. Voucher Code (Optional)</label>
                        <a href="{{ route('customer.vouchers.index') }}" class="text-xs font-bold text-[#FF665F] hover:underline">My Wallet &rarr;</a>
                    </div>
                    <div class="flex gap-2">
                        <input id="co-voucher" type="text" x-model="form.voucher_code" placeholder="Enter or pick a voucher code" class="flex-1 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-2.5 text-sm font-mono uppercase focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                        <button type="button" @click="applyVoucher()" :disabled="voucherLoading || !form.voucher_code.trim()" class="rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold disabled:opacity-50" x-text="voucherLoading ? 'Checking…' : 'Apply'"></button>
                        <button type="button" x-show="appliedVoucher" x-cloak @click="clearVoucher()" class="rounded-2xl border border-[#DCD6C8] bg-white px-3 py-2.5 text-xs font-bold text-[#171717]">Remove</button>
                    </div>
                    <div x-show="walletAvailable.length > 0" x-cloak class="flex flex-wrap gap-1.5">
                        <template x-for="w in walletAvailable" :key="w.claim_id">
                            <button type="button" @click="form.voucher_code = w.voucher.code; applyVoucher()" class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-[11px] font-bold text-[#171717] hover:bg-[#FFD900]" x-text="w.voucher.code"></button>
                        </template>
                    </div>
                    <p x-show="voucherError" x-cloak class="text-xs font-bold text-[#D9382F]" x-text="voucherError"></p>
                    <p x-show="appliedVoucher" x-cloak class="text-xs font-bold text-emerald-700" x-text="`Applied ${appliedVoucher?.voucher_code}: -${formatMoney(appliedVoucher?.discount_amount)}`"></p>
                </section>

                {{-- Step 4: Order Note --}}
                <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-3">
                    <label for="co-note" class="block font-display font-bold text-lg text-[#171717]">4. Note for Kitchen / Rider (Optional)</label>
                    <textarea id="co-note" rows="2" maxlength="500" x-model="form.customer_note" placeholder="Gate code, cutlery preference, call upon arrival..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                </section>
            </div>

            {{-- Right Order Summary --}}
            <aside class="lg:col-span-5 bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-huhu-soft space-y-5 lg:sticky lg:top-24">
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
                        <span class="font-bold text-[#171717]" x-text="formatMoney(summary.subtotal)"></span>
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
                    <div x-show="appliedVoucher" x-cloak class="flex justify-between text-emerald-700 font-semibold">
                        <span>Voucher (<span class="font-mono" x-text="appliedVoucher?.voucher_code"></span>)</span>
                        <span x-text="'-' + formatMoney(appliedVoucher?.discount_amount)"></span>
                    </div>
                    <div x-show="!quoteLoading && quote.deliverable" x-cloak class="pt-2 border-t border-[#ECE8DE] flex justify-between text-base font-extrabold text-[#171717]">
                        <span>Estimated Total</span>
                        <span x-text="formatMoney(Math.max(0, Number(summary.subtotal || 0) + Number(quote.delivery_fee || 0) - Number(appliedVoucher?.discount_amount || 0)))"></span>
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

                <div x-show="submitError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3.5 text-xs font-bold text-[#FF665F]" x-text="submitError"></div>

                <button
                    type="submit"
                    :disabled="submitting || quoteLoading || quote.deliverable === false"
                    class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-60 text-[#FFD900] font-bold text-sm py-4 px-6 shadow-huhu-btn transition-all"
                    x-text="submitting ? 'Placing Order...' : (quote.deliverable === false ? 'Address Outside Coverage' : 'Place Order')"
                ></button>
            </aside>
        </form>
    </div>

    <script>
        window.huhuCustomerCheckout = function () {
            const headers = { Accept: 'application/json' };
            const orderShowTemplate = @js($orderShowTemplate);

            return {
                loading: true,
                submitting: false,
                submitError: '',
                cart: null,
                items: [],
                summary: { item_count: 0, subtotal: 0 },
                addresses: [],
                addressMode: 'saved',
                placedOrder: null,
                quoteLoading: false,
                quoteTimer: null,
                quote: {
                    deliverable: null,
                    reason: '',
                    delivery_fee: null,
                    distance_km: null,
                    service_zone_name: null,
                },
                walletAvailable: [],
                voucherLoading: false,
                voucherError: '',
                appliedVoucher: null,

                paymentMethods: [
                    { value: 'cash_on_delivery', label: 'Cash on Delivery', desc: 'Pay cash directly to the HuHu rider.' },
                    { value: 'kbzpay', label: 'KBZPay', desc: 'Digital transfer verified by admin.' },
                    { value: 'wavepay', label: 'WavePay', desc: 'Digital transfer verified by admin.' },
                    { value: 'ayapay', label: 'AYA Pay', desc: 'Digital transfer verified by admin.' },
                    { value: 'bank_transfer', label: 'Bank Transfer', desc: 'Direct bank transfer verified by admin.' },
                ],

                form: {
                    customer_address_id: null,
                    recipient_name: @js(auth()->user()?->name ?? ''),
                    recipient_phone: @js(auth()->user()?->phone ?? ''),
                    delivery_address: '',
                    delivery_latitude: '',
                    delivery_longitude: '',
                    payment_method: 'cash_on_delivery',
                    voucher_code: new URLSearchParams(window.location.search).get('voucher') || '',
                    customer_note: '',
                },

                init() {
                    this.loadData();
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
                    this.quoteLoading = true;
                    try {
                        const payload = {
                            restaurant_branch_id: this.cart.branch.id,
                        };
                        if (this.addressMode === 'saved' && this.form.customer_address_id) {
                            payload.customer_address_id = this.form.customer_address_id;
                        } else if (this.form.delivery_latitude !== '' && this.form.delivery_longitude !== '') {
                            payload.delivery_latitude = Number(this.form.delivery_latitude);
                            payload.delivery_longitude = Number(this.form.delivery_longitude);
                        }

                        const res = await window.axios.post(@js(route('orders.delivery-fee-preview')), payload, { headers });
                        const data = res.data?.data || {};
                        this.quote = {
                            deliverable: data.deliverable ?? null,
                            reason: data.reason || '',
                            delivery_fee: data.delivery_fee ?? null,
                            distance_km: data.distance_km ?? null,
                            service_zone_name: data.service_zone_name || null,
                        };
                    } catch (err) {
                        this.quote = {
                            deliverable: null,
                            reason: '',
                            delivery_fee: null,
                            distance_km: null,
                            service_zone_name: null,
                        };
                    } finally {
                        this.quoteLoading = false;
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
                    } catch (err) {
                        this.appliedVoucher = null;
                        this.voucherError = err?.response?.data?.message || 'Voucher is not eligible.';
                    } finally {
                        this.voucherLoading = false;
                    }
                },

                clearVoucher() {
                    this.form.voucher_code = '';
                    this.appliedVoucher = null;
                    this.voucherError = '';
                },

                async placeOrder() {
                    this.submitting = true;
                    this.submitError = '';
                    try {
                        const payload = {
                            payment_method: this.form.payment_method,
                            voucher_code: this.appliedVoucher?.voucher_code || (this.form.voucher_code.trim() || null),
                            customer_note: this.form.customer_note.trim() || null,
                        };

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

                        const res = await window.axios.post(@js(route('orders.store')), payload, { headers });
                        this.placedOrder = res.data?.data || null;
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.submitError = errs
                            ? Object.values(errs).flat()[0]
                            : (err?.response?.data?.message || 'Unable to place order. Please review your details.');
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
