<x-customer-layout title="My Voucher Wallet — HuHu" active-nav="vouchers">
    <div x-data="huhuCustomerVoucherWallet()" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
        {{-- Header --}}
        <header class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-7 shadow-huhu-card flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center rounded-full bg-[#FFD900] px-3 py-0.5 text-xs font-extrabold text-[#171717]">
                    Voucher Wallet
                </span>
                <h1 class="mt-2 font-display font-bold text-2xl sm:text-3xl">My Claimed Vouchers</h1>
                <p class="mt-1 text-xs sm:text-sm text-white/75">
                    Claim voucher codes into your wallet and apply them at checkout. Claimed vouchers stay Available until redeemed on an order.
                </p>
            </div>
            <a href="{{ route('customer.orders.create') }}" class="self-start md:self-center rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-extrabold text-xs px-5 py-3">
                Go to Checkout &rarr;
            </a>
        </header>

        {{-- Claim Voucher Form --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
            <h2 class="font-display font-bold text-lg text-[#171717]">Claim a Voucher Code</h2>
            <form @submit.prevent="claimVoucher()" class="flex flex-col sm:flex-row gap-3">
                <input
                    type="text"
                    required
                    x-model="claimCode"
                    placeholder="Enter voucher code (e.g. WELCOME20)"
                    class="flex-1 rounded-2xl border border-[#DCD6C8] bg-[#FFFDF8] px-4 py-3 text-sm font-mono uppercase focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                />
                <button
                    type="submit"
                    :disabled="claiming || !claimCode.trim()"
                    class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-extrabold text-sm px-6 py-3"
                    x-text="claiming ? 'Claiming…' : 'Claim Voucher'"
                ></button>
            </form>
            <div x-show="claimSuccess" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-800" x-text="claimSuccess"></div>
            <div x-show="claimError" x-cloak class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-700" x-text="claimError"></div>
        </section>

        {{-- Wallet Status Filter Tabs --}}
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter wallet by status">
            <template x-for="tab in statusTabs" :key="tab.value">
                <button
                    type="button"
                    role="tab"
                    @click="activeStatus = tab.value"
                    :class="activeStatus === tab.value ? 'bg-[#171717] text-white border-[#171717]' : 'bg-white text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                    class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors"
                >
                    <span x-text="tab.label"></span>
                    <span
                        :class="activeStatus === tab.value ? 'bg-white/20 text-white' : 'bg-[#ECE8DE] text-[#171717]'"
                        class="rounded-full px-2 py-0.5 text-[11px]"
                        x-text="summary[tab.countKey] ?? 0"
                    ></span>
                </button>
            </template>
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading your voucher wallet…</div>

        {{-- Empty --}}
        <div x-show="!loading && filteredItems.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center space-y-2">
            <p class="font-display font-bold text-lg text-[#171717]">No vouchers in this category</p>
            <p class="text-xs text-[#777777]">Claim a promotional code above to save it in your wallet.</p>
        </div>

        {{-- Wallet Cards --}}
        <div x-show="!loading && filteredItems.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-for="item in filteredItems" :key="item.claim_id">
                <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-mono font-extrabold text-lg text-[#171717]" x-text="item.voucher?.code"></div>
                                <div class="text-xs font-semibold text-[#555555]" x-text="item.voucher?.name"></div>
                            </div>
                            <span
                                class="rounded-full border px-2.5 py-0.5 text-[11px] font-extrabold capitalize"
                                :class="statusBadgeClass(item.wallet_status)"
                                x-text="statusLabel(item.wallet_status)"
                            ></span>
                        </div>

                        <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5 flex items-center justify-between text-xs">
                            <span class="font-extrabold text-base text-[#171717]" x-text="formatOffer(item.voucher)"></span>
                            <span class="text-[#777777]" x-text="item.voucher?.minimum_order_amount > 0 ? 'Min ' + formatMoney(item.voucher.minimum_order_amount) : 'No min order'"></span>
                        </div>

                        <div class="text-xs text-[#777777] space-y-1">
                            <div x-show="item.voucher?.restaurant_profile">
                                Valid at: <strong class="text-[#171717]" x-text="item.voucher?.restaurant_profile?.name"></strong>
                            </div>
                            <div x-show="item.voucher?.expires_at">
                                Expires: <span class="text-[#171717]" x-text="formatDate(item.voucher?.expires_at)"></span>
                            </div>
                            <div>
                                Claimed: <span x-text="formatDate(item.claimed_at)"></span>
                                <span x-show="item.remaining_customer_redemptions !== null">
                                    &middot; Remaining uses: <strong class="text-[#171717]" x-text="item.remaining_customer_redemptions"></strong>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#ECE8DE] flex items-center justify-between text-xs">
                        <span class="text-[#777777]" x-text="`${item.redeemed_count} used • ${item.reserved_count} reserved`"></span>
                        <a
                            x-show="item.wallet_status === 'available'"
                            :href="`{{ route('customer.orders.create') }}?voucher=${encodeURIComponent(item.voucher?.code || '')}`"
                            class="rounded-xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-extrabold px-3.5 py-1.5"
                        >
                            Use at Checkout
                        </a>
                    </div>
                </article>
            </template>
        </div>
    </div>

    <script>
        window.huhuCustomerVoucherWallet = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                claiming: false,
                claimCode: '',
                claimSuccess: '',
                claimError: '',
                items: [],
                summary: { total: 0, available: 0, reserved: 0, used: 0, expired: 0, unavailable: 0 },
                activeStatus: 'all',
                statusTabs: [
                    { value: 'all', label: 'All', countKey: 'total' },
                    { value: 'available', label: 'Available', countKey: 'available' },
                    { value: 'reserved', label: 'Reserved', countKey: 'reserved' },
                    { value: 'used', label: 'Used', countKey: 'used' },
                    { value: 'expired', label: 'Expired', countKey: 'expired' },
                    { value: 'unavailable', label: 'Unavailable', countKey: 'unavailable' },
                ],

                get filteredItems() {
                    if (this.activeStatus === 'all') return this.items;
                    return this.items.filter((i) => i.wallet_status === this.activeStatus);
                },

                init() {
                    this.load();
                },

                async load() {
                    this.loading = true;
                    try {
                        const res = await window.axios.get(@js(route('customer.vouchers.index')), { headers });
                        this.items = Array.isArray(res.data?.data) ? res.data.data : [];
                        this.summary = res.data?.summary || this.summary;
                    } catch (err) {
                        this.claimError = err?.response?.data?.message || 'Unable to load voucher wallet.';
                    } finally {
                        this.loading = false;
                    }
                },

                async claimVoucher() {
                    if (!this.claimCode.trim()) return;
                    this.claiming = true;
                    this.claimSuccess = '';
                    this.claimError = '';
                    try {
                        const res = await window.axios.post(
                            @js(route('customer.vouchers.claim')),
                            { code: this.claimCode.trim() },
                            { headers }
                        );
                        this.claimSuccess = res.data?.message || 'Voucher claimed!';
                        this.claimCode = '';
                        await this.load();
                    } catch (err) {
                        this.claimError = err?.response?.data?.message || 'Unable to claim voucher.';
                    } finally {
                        this.claiming = false;
                    }
                },

                statusLabel(status) {
                    return {
                        available: 'Available',
                        reserved: 'Reserved',
                        used: 'Used',
                        expired: 'Expired',
                        unavailable: 'Unavailable',
                    }[status] || status;
                },

                statusBadgeClass(status) {
                    if (status === 'available') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    if (status === 'reserved') return 'bg-amber-50 text-amber-800 border-amber-200';
                    if (status === 'used') return 'bg-blue-50 text-blue-700 border-blue-200';
                    if (status === 'expired') return 'bg-neutral-100 text-neutral-600 border-neutral-200';
                    return 'bg-red-50 text-red-700 border-red-200';
                },

                formatMoney(val) {
                    return Number(val || 0).toLocaleString() + ' MMK';
                },

                formatOffer(v) {
                    if (!v) return '—';
                    if (v.free_delivery) return 'Free Delivery';
                    return v.discount_type === 'percentage' ? `${v.discount_value}% OFF` : `${this.formatMoney(v.discount_value)} OFF`;
                },

                formatDate(val) {
                    if (!val) return '—';
                    return new Date(val).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
                },
            };
        };
    </script>
</x-customer-layout>
