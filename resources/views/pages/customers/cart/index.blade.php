@php
    $restaurantsPageUrl = Route::has('customer.restaurants.index') ? route('customer.restaurants.index') : route('restaurants.index');
    $restaurantShowTemplate = Route::has('customer.restaurants.show')
        ? route('customer.restaurants.show', ['slug' => '__SLUG__'])
        : route('restaurants.show', ['slug' => '__SLUG__']);
    $checkoutPageUrl = Route::has('customer.orders.create') ? route('customer.orders.create') : url('/customer/orders/create');
@endphp

<x-customer-layout title="Shopping Cart — HuHu Food Delivery" active-nav="cart">
    <div x-data="huhuCustomerCart()" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Single-Branch Cart
                </span>
                <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">Your Shopping Cart</h1>
            </div>
            <button
                type="button"
                x-show="!loading && items.length > 0"
                x-cloak
                :disabled="busy"
                @click="clearCart()"
                class="self-start sm:self-auto text-xs font-bold text-[#FF665F] hover:underline disabled:opacity-50"
            >
                Clear Entire Cart
            </button>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm font-medium text-[#171717] flex items-center justify-between gap-3">
            <span x-text="error"></span>
            <button type="button" @click="loadCart()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loading" class="grid grid-cols-1 lg:grid-cols-12 gap-6 animate-pulse">
            <div class="lg:col-span-8 space-y-3">
                <div class="h-28 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
                <div class="h-28 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            </div>
            <div class="lg:col-span-4 h-64 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && items.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-12 text-center max-w-lg mx-auto shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <h2 class="font-display font-bold text-2xl text-[#171717]">Your cart is empty</h2>
            <p class="mt-2 text-sm text-[#777777]">Discover approved local restaurants and add your favourite dishes to get started.</p>
            <a href="{{ $restaurantsPageUrl }}" class="mt-6 inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all">
                <span>Browse Restaurants</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        {{-- Active Cart --}}
        <div x-show="!loading && items.length > 0" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Items Column --}}
            <div class="lg:col-span-8 space-y-4">
                {{-- Restaurant & Branch Header --}}
                <div class="rounded-[24px] bg-[#FFFBE6] border border-[#FFD900] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Ordering From</div>
                        <div class="font-display font-bold text-xl text-[#171717]" x-text="cart?.restaurant?.name || 'Restaurant'"></div>
                        <div class="text-xs font-semibold text-[#171717]/75" x-text="cart?.branch?.name || ''"></div>
                    </div>
                    <a
                        x-show="cart?.restaurant?.slug"
                        :href="restaurantShowUrl(cart?.restaurant?.slug)"
                        class="self-start sm:self-auto rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2 transition-colors"
                    >
                        + Add More Items
                    </a>
                </div>

                {{-- Cart Item Rows --}}
                <div class="space-y-3">
                    <template x-for="item in items" :key="item.id">
                        <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-4 min-w-0 flex-1">
                                <template x-if="resolveImg(item.menu_item_image)">
                                    <img :src="resolveImg(item.menu_item_image)" :alt="item.menu_item_name" class="w-16 h-16 rounded-2xl object-cover border border-[#ECE8DE] shrink-0" />
                                </template>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-display font-bold text-base sm:text-lg text-[#171717]" x-text="item.menu_item_name"></h3>
                                    <div x-show="item.variant_name" class="text-xs font-semibold text-[#FF665F]" x-text="'Variant: ' + item.variant_name"></div>
                                    <div class="text-xs text-[#777777] mt-0.5" x-text="formatMoney(item.unit_price) + ' each'"></div>
                                    <p x-show="item.special_instructions" class="mt-1.5 text-xs italic text-[#777777] bg-[#FFFDF8] rounded-lg px-2.5 py-1 border border-[#ECE8DE]" x-text="'Note: ' + item.special_instructions"></p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                                <div class="inline-flex items-center rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] px-1 py-1">
                                    <button
                                        type="button"
                                        :disabled="updatingId === item.id"
                                        @click="item.quantity > 1 ? updateQuantity(item, item.quantity - 1) : removeItem(item)"
                                        class="w-8 h-8 rounded-lg font-bold text-base hover:bg-[#FFFBE6] disabled:opacity-50"
                                        aria-label="Decrease quantity"
                                    >−</button>
                                    <span class="w-8 text-center font-display font-bold text-sm" x-text="item.quantity"></span>
                                    <button
                                        type="button"
                                        :disabled="updatingId === item.id || item.quantity >= 99"
                                        @click="updateQuantity(item, item.quantity + 1)"
                                        class="w-8 h-8 rounded-lg font-bold text-base hover:bg-[#FFFBE6] disabled:opacity-50"
                                        aria-label="Increase quantity"
                                    >+</button>
                                </div>

                                <div class="text-right min-w-[90px]">
                                    <div class="font-display font-bold text-base text-[#171717]" x-text="formatMoney(item.line_total)"></div>
                                    <button type="button" :disabled="updatingId === item.id" @click="removeItem(item)" class="text-[11px] font-bold text-[#FF665F] hover:underline mt-0.5">
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </div>

            {{-- Summary Sidebar --}}
            <aside class="lg:col-span-4 rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-huhu-soft space-y-5 lg:sticky lg:top-24">
                <h2 class="font-display font-bold text-xl text-[#171717]">Order Summary</h2>

                <div class="space-y-2.5 text-sm">
                    <div class="flex items-center justify-between text-[#777777]">
                        <span x-text="'Items (' + summary.item_count + ')'"></span>
                        <span class="font-bold text-[#171717]" x-text="formatMoney(summary.subtotal)"></span>
                    </div>
                    <div class="flex items-center justify-between text-[#777777]">
                        <span>Delivery Fee</span>
                        <span class="text-xs font-semibold">Calculated at checkout</span>
                    </div>
                </div>

                {{-- Minimum Order Indicator --}}
                <div x-show="minOrderAmount > 0" class="rounded-2xl p-3.5 text-xs" :class="meetsMinimumOrder ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-[#FFF2F1] border border-[#FF665F]/40 text-[#171717]'">
                    <template x-if="meetsMinimumOrder">
                        <span class="font-bold">Minimum order requirement met (<span x-text="formatMoney(minOrderAmount)"></span>).</span>
                    </template>
                    <template x-if="!meetsMinimumOrder">
                        <span>Add <strong x-text="formatMoney(minOrderAmount - summary.subtotal)"></strong> more to reach this branch's minimum order of <strong x-text="formatMoney(minOrderAmount)"></strong>.</span>
                    </template>
                </div>

                <div class="pt-4 border-t border-[#ECE8DE] flex items-center justify-between">
                    <span class="font-bold text-sm text-[#171717]">Estimated Subtotal</span>
                    <span class="font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(summary.subtotal)"></span>
                </div>

                <a
                    href="{{ $checkoutPageUrl }}"
                    :class="!meetsMinimumOrder ? 'pointer-events-none opacity-50' : ''"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm py-4 px-6 shadow-huhu-btn transition-all"
                >
                    <span>Proceed to Checkout</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </aside>
        </div>
    </div>

    <script>
        window.huhuCustomerCart = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($restaurantShowTemplate);

            return {
                loading: true,
                busy: false,
                updatingId: null,
                error: '',
                cart: null,
                items: [],
                summary: { item_count: 0, subtotal: 0 },

                init() {
                    this.loadCart();
                },

                get minOrderAmount() {
                    return Number(this.cart?.branch?.minimum_order_amount || 0);
                },

                get meetsMinimumOrder() {
                    return this.minOrderAmount <= 0 || Number(this.summary.subtotal || 0) >= this.minOrderAmount;
                },

                restaurantShowUrl(slug) {
                    return showTemplate.replace('__SLUG__', encodeURIComponent(slug || ''));
                },

                resolveImg(path) {
                    if (!path) return null;
                    return /^(https?:\/\/|data:|\/)/i.test(path) ? path : '/storage/' + path.replace(/^\/+/, '');
                },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                applyPayload(payload) {
                    this.cart = payload?.data || null;
                    this.items = payload?.items || [];
                    this.summary = payload?.summary || { item_count: 0, subtotal: 0 };
                },

                async loadCart() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('cart.show')), { headers });
                        this.applyPayload(res.data);
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load your cart.';
                    } finally {
                        this.loading = false;
                    }
                },

                async updateQuantity(item, newQty) {
                    this.updatingId = item.id;
                    this.error = '';
                    try {
                        const res = await window.axios.patch(`/cart/items/${item.id}`, { quantity: newQty }, { headers });
                        this.applyPayload(res.data);
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Failed to update item quantity.';
                    } finally {
                        this.updatingId = null;
                    }
                },

                async removeItem(item) {
                    this.updatingId = item.id;
                    this.error = '';
                    try {
                        const res = await window.axios.delete(`/cart/items/${item.id}`, { headers });
                        this.applyPayload(res.data);
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Failed to remove item.';
                    } finally {
                        this.updatingId = null;
                    }
                },

                async clearCart() {
                    this.busy = true;
                    this.error = '';
                    try {
                        const res = await window.axios.delete(@js(route('cart.clear')), { headers });
                        this.applyPayload(res.data);
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Failed to clear cart.';
                    } finally {
                        this.busy = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
