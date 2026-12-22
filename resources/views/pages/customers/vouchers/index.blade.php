<x-customer-layout title="My Voucher Wallet — HuHu" active-nav="vouchers">
    <div x-data="huhuCustomerVoucherWallet()" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-7">
        <style>
            @keyframes huhuVoucherGradient {
                0% { background-position: 0% 50%; }
                50% { background-position: 100% 50%; }
                100% { background-position: 0% 50%; }
            }

            .huhu-voucher-stage {
                perspective: 1400px;
            }

            .huhu-ticket-card {
                --rx: 0deg;
                --ry: 0deg;
                --mx: 50%;
                --my: 50%;
                position: relative;
                overflow: hidden;
                background-image: linear-gradient(135deg, #FFFFFF 0%, #FFFDF5 38%, #FFF5CA 72%, #FFF9EC 100%);
                background-size: 240% 240%;
                animation: huhuVoucherGradient 10s ease-in-out infinite;
                transform: perspective(1000px) translateY(0) rotateX(0deg) rotateY(0deg);
                transform-style: preserve-3d;
                transition:
                    transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                    box-shadow 0.32s cubic-bezier(0.22, 1, 0.36, 1),
                    border-color 0.25s ease;
                box-shadow:
                    0 5px 0 rgba(226, 215, 186, 0.95),
                    0 14px 28px -12px rgba(23, 23, 23, 0.12),
                    inset 0 1.5px 0 rgba(255, 255, 255, 0.95);
            }

            .huhu-ticket-card::before {
                content: '';
                position: absolute;
                inset: 0;
                pointer-events: none;
                opacity: 0;
                background: radial-gradient(
                    320px circle at var(--mx) var(--my),
                    rgba(255, 255, 255, 0.72),
                    rgba(255, 217, 0, 0.16) 42%,
                    transparent 72%
                );
                transition: opacity 0.25s ease;
                z-index: 0;
            }

            .huhu-ticket-card > * {
                position: relative;
                z-index: 1;
            }

            .huhu-ticket-card:hover {
                animation-duration: 5s;
                transform: perspective(1000px) translateY(-6px) rotateX(var(--rx)) rotateY(var(--ry));
                border-color: #FFD900;
                box-shadow:
                    0 10px 0 rgba(255, 217, 0, 0.65),
                    0 24px 44px -14px rgba(23, 23, 23, 0.18),
                    inset 0 1.5px 0 rgba(255, 255, 255, 1);
            }

            .huhu-ticket-card:hover::before {
                opacity: 1;
            }

            .huhu-ticket-muted {
                background-image: linear-gradient(135deg, #FFFFFF 0%, #FAF8F3 50%, #F2EFE7 100%);
                animation: none;
            }

            .huhu-ticket-muted:hover {
                border-color: #D8D2C5;
                box-shadow:
                    0 8px 0 rgba(210, 204, 190, 0.7),
                    0 20px 36px -14px rgba(23, 23, 23, 0.14);
            }

            .huhu-claim-card {
                background-image: linear-gradient(135deg, #FFFFFF 0%, #FFFDF4 45%, #FFF4BE 100%);
                background-size: 220% 220%;
                animation: huhuVoucherGradient 9s ease-in-out infinite;
                box-shadow:
                    0 5px 0 rgba(226, 215, 186, 0.9),
                    0 14px 28px -12px rgba(23, 23, 23, 0.1),
                    inset 0 1.5px 0 rgba(255, 255, 255, 0.95);
                transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease, border-color 0.25s ease;
            }

            .huhu-claim-card:hover {
                transform: translateY(-3px);
                border-color: #FFD900;
                box-shadow:
                    0 8px 0 rgba(255, 217, 0, 0.55),
                    0 20px 38px -14px rgba(23, 23, 23, 0.15);
            }

            @media (prefers-reduced-motion: reduce) {
                .huhu-ticket-card,
                .huhu-claim-card {
                    animation: none !important;
                    transition: none !important;
                    transform: none !important;
                }
            }
        </style>
        <script>
            window.huhuVoucherTilt = function (e) {
                const el = e.currentTarget;
                const rect = el.getBoundingClientRect();
                const px = (e.clientX - rect.left) / rect.width;
                const py = (e.clientY - rect.top) / rect.height;
                el.style.setProperty('--rx', ((0.5 - py) * 5).toFixed(2) + 'deg');
                el.style.setProperty('--ry', ((px - 0.5) * 5).toFixed(2) + 'deg');
                el.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
                el.style.setProperty('--my', (py * 100).toFixed(1) + '%');
            };
            window.huhuVoucherReset = function (e) {
                const el = e.currentTarget;
                el.style.setProperty('--rx', '0deg');
                el.style.setProperty('--ry', '0deg');
            };
        </script>

        {{-- Hero Header --}}
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400] border-2 border-white shadow-huhu-soft p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-white/30"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-[#171717] text-[#FFD900] px-3.5 py-1 text-xs font-bold shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        <span>Voucher Wallet</span>
                    </span>
                    <h1 class="mt-3 font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight leading-tight">
                        My Claimed Vouchers
                    </h1>
                    <p class="mt-1.5 text-sm text-[#171717]/80 font-medium leading-relaxed">
                        Claim promotional codes into your wallet and apply them at checkout. Claimed vouchers stay Available until redeemed on an order.
                    </p>

                    {{-- Quick Wallet Counters --}}
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-bold text-[#171717] shadow-xs">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Available:</span>
                            <strong x-text="summary.available ?? 0"></strong>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-bold text-[#171717] shadow-xs">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>Reserved:</span>
                            <strong x-text="summary.reserved ?? 0"></strong>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1 text-xs font-bold text-[#171717] shadow-xs">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            <span>Used:</span>
                            <strong x-text="summary.used ?? 0"></strong>
                        </span>
                    </div>
                </div>

                <a
                    href="{{ route('customer.orders.create') }}"
                    class="self-start lg:self-center shrink-0 inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-sm px-6 py-3.5 shadow-huhu-btn transition-all"
                >
                    <span>Go to Checkout</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </header>

        {{-- Claim Voucher Form --}}
        <section class="huhu-claim-card rounded-[28px] border border-[#EAE0C5] p-6 space-y-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="font-display font-bold text-lg sm:text-xl text-[#171717]">Claim a Voucher Code</h2>
                    <p class="text-xs bg-white">Enter a campaign or partner promo code to save it directly to your wallet.</p>
                </div>
            </div>

            <form @submit.prevent="claimVoucher()" class="flex flex-col sm:flex-row gap-3">
                <input
                    type="text"
                    required
                    x-model="claimCode"
                    placeholder="Enter voucher code (e.g. WELCOME20)"
                    class="flex-1 rounded-2xl border-2 border-[#E6DFC8] bg-white/95 px-4 py-3 text-sm font-mono font-bold uppercase tracking-wider text-[#171717] placeholder-[#999999] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] transition-all"
                />
                <button
                    type="submit"
                    :disabled="claiming || !claimCode.trim()"
                    class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-sm px-6 py-3 shadow-huhu-btn transition-all cursor-pointer disabled:cursor-not-allowed"
                    x-text="claiming ? 'Claiming…' : 'Claim Voucher'"
                ></button>
            </form>

            <div x-show="claimSuccess" x-cloak class="flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800">
                <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span x-text="claimSuccess"></span>
            </div>
            <div x-show="claimError" x-cloak class="flex items-center gap-2 rounded-2xl border border-[#FF665F]/40 bg-[#FFF2F1] px-4 py-3 text-xs font-bold text-[#D9382F]">
                <svg class="w-4 h-4 shrink-0 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <span x-text="claimError"></span>
            </div>
        </section>

        {{-- Wallet Status Filter Tabs --}}
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter wallet by status">
            <template x-for="tab in statusTabs" :key="tab.value">
                <button
                    type="button"
                    role="tab"
                    @click="activeStatus = tab.value"
                    :class="activeStatus === tab.value
                        ? 'bg-[#171717] text-[#FFD900] border-[#171717] shadow-sm'
                        : 'bg-white text-[#171717] border-[#E6DFC8] hover:border-[#FFD900] hover:bg-[#FFFBE6]'"
                    class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition-all cursor-pointer"
                >
                    <span x-text="tab.label"></span>
                    <span
                        :class="activeStatus === tab.value ? 'bg-[#FFD900] text-[#171717]' : 'bg-[#F2EFE7] text-[#171717]'"
                        class="rounded-full px-2 py-0.5 text-[11px] font-extrabold"
                        x-text="summary[tab.countKey] ?? 0"
                    ></span>
                </button>
            </template>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loading" class="grid grid-cols-1 md:grid-cols-2 gap-5 animate-pulse">
            @for ($i = 0; $i < 4; $i++)
                <div class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="h-7 w-28 rounded-xl bg-[#FFFBE6]"></div>
                        <div class="h-5 w-20 rounded-full bg-[#ECE8DE]"></div>
                    </div>
                    <div class="h-5 w-2/3 rounded-full bg-[#ECE8DE]"></div>
                    <div class="h-3.5 w-1/2 rounded-full bg-[#F2EFE7]"></div>
                    <div class="pt-3 border-t border-dashed border-[#E6DFC8] flex justify-between">
                        <div class="h-4 w-24 rounded-full bg-[#F2EFE7]"></div>
                        <div class="h-8 w-28 rounded-xl bg-[#FFFBE6]"></div>
                    </div>
                </div>
            @endfor
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && filteredItems.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-10 text-center space-y-3 shadow-xs">
            <div class="w-14 h-14 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mx-auto">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                </svg>
            </div>
            <p class="font-display font-bold text-xl text-[#171717]">No vouchers in this category</p>
            <p class="text-sm text-[#777777] max-w-sm mx-auto">Claim a promotional code above to save it in your wallet and unlock savings on your next order.</p>
        </div>

        {{-- 3D Coupon Ticket Cards --}}
        <div x-show="!loading && filteredItems.length > 0" x-cloak class="huhu-voucher-stage grid grid-cols-1 md:grid-cols-2 gap-6">
            <template x-for="item in filteredItems" :key="item.claim_id">
                <article
                    onmousemove="window.huhuVoucherTilt(event)"
                    onmouseleave="window.huhuVoucherReset(event)"
                    :class="item.wallet_status === 'available' ? 'huhu-ticket-card border-[#EAE0C5]' : 'huhu-ticket-card huhu-ticket-muted border-[#E6E2D8] opacity-90'"
                    class="rounded-[26px] border flex flex-col justify-between"
                >
                    {{-- Top Offer Banner Stub --}}
                    <div class="p-5 pb-4 space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="inline-flex items-center gap-2 rounded-xl bg-[#171717] text-[#FFD900] px-3 py-1 font-mono font-extrabold text-sm tracking-wider shadow-xs">
                                    <span x-text="item.voucher?.code"></span>
                                </div>
                                <h3 class="mt-2 font-display font-bold text-base sm:text-lg text-[#171717] leading-snug" x-text="item.voucher?.name"></h3>
                            </div>

                            <span
                                class="shrink-0 rounded-full border px-2.5 py-1 text-[11px] font-extrabold capitalize shadow-xs"
                                :class="statusBadgeClass(item.wallet_status)"
                                x-text="statusLabel(item.wallet_status)"
                            ></span>
                        </div>

                        {{-- Big Offer Highlight Pill --}}
                        <div class="rounded-2xl bg-white/90 border border-[#FFD900]/70 px-4 py-3 flex items-center justify-between gap-3 shadow-xs">
                            <span class="font-display font-extrabold text-xl text-[#171717]" x-text="formatOffer(item.voucher)"></span>
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900]/70 px-2.5 py-0.5 text-[11px] font-bold text-[#7A5B00]" x-text="item.voucher?.minimum_order_amount > 0 ? 'Min ' + formatMoney(item.voucher.minimum_order_amount) : 'No min order'"></span>
                        </div>

                        {{-- Voucher Details --}}
                        <div class="text-xs text-[#666666] space-y-1.5">
                            <div x-show="item.voucher?.restaurant_profile" class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F] shrink-0"></span>
                                <span>Valid at: <strong class="text-[#171717]" x-text="item.voucher?.restaurant_profile?.name"></strong></span>
                            </div>
                            <div x-show="item.voucher?.expires_at" class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900] shrink-0"></span>
                                <span>Expires: <strong class="text-[#171717]" x-text="formatDate(item.voucher?.expires_at)"></strong></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-[#777777]">
                                <span>Claimed <span x-text="formatDate(item.claimed_at)"></span></span>
                                <span x-show="item.remaining_customer_redemptions !== null">
                                    &middot; Remaining uses: <strong class="text-[#171717]" x-text="item.remaining_customer_redemptions"></strong>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Perforated Ticket Tear-Line with Side Notches --}}
                    <div class="relative flex items-center">
                        <span class="-ml-3 w-6 h-6 rounded-full bg-[#FFFDF8] border-r border-[#E6DFC8] shrink-0" aria-hidden="true"></span>
                        <div class="flex-1 border-t-2 border-dashed border-[#E2DAC4]"></div>
                        <span class="-mr-3 w-6 h-6 rounded-full bg-[#FFFDF8] border-l border-[#E6DFC8] shrink-0" aria-hidden="true"></span>
                    </div>

                    {{-- Bottom Action Footer --}}
                    <div class="px-5 py-4 flex items-center justify-between gap-3 text-xs">
                        <span class="font-semibold text-[#777777]" x-text="`${item.redeemed_count} used • ${item.reserved_count} reserved`"></span>
                        <a
                            x-show="item.wallet_status === 'available'"
                            :href="`{{ route('customer.orders.create') }}?voucher=${encodeURIComponent(item.voucher?.code || '')}`"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#FFD900] hover:text-[#171717] text-[#FFD900] font-extrabold px-4 py-2 shadow-xs transition-all"
                        >
                            <span>Use at Checkout</span>
                            <span aria-hidden="true">&rarr;</span>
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
