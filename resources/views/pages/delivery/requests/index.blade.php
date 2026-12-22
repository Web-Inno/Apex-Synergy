<x-delivery-layout title="Dispatch Requests — HuHu Rider" active-nav="requests">
    @php
        $partnerProfile = auth()->user()?->deliveryPartnerProfile;
        $partnerProfileId = $partnerProfile?->id;
    @endphp

    <div x-data="huhuDeliveryRequests({ partnerProfileId: @js($partnerProfileId) })" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Header --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-2.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-[#FFD900]/30 px-3.5 py-1 text-[11px] font-extrabold text-[#FFD900]">
                        <span class="w-2 h-2 rounded-full" :class="realtimeConnected ? 'bg-emerald-400 animate-pulse' : 'bg-[#FFD900]'" aria-hidden="true"></span>
                        <span x-text="realtimeConnected ? 'Realtime Dispatch Connected' : 'Manual & Polling Dispatch Mode'"></span>
                    </div>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-white">
                        Dispatch <span class="text-[#FFD900]">Requests</span>
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed">
                        Incoming nearby delivery offers assigned to your rider queue. Customer personal details stay hidden until you accept an offer.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10 p-2.5 flex flex-wrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="toggleAutoRefresh()"
                        :class="autoRefresh ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'bg-white/10 text-white border border-white/15 hover:bg-white/15'"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-extrabold transition-all cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                        </svg>
                        <span x-text="autoRefresh ? 'Auto-Poll: On (20s)' : 'Auto-Poll: Off'"></span>
                    </button>

                    <button
                        type="button"
                        @click="load(true)"
                        :disabled="loading"
                        class="inline-flex items-center gap-2 rounded-xl bg-white text-[#171717] hover:bg-[#FFFBE6] px-4 py-2.5 text-xs font-extrabold shadow-xs transition-all disabled:opacity-60 cursor-pointer"
                    >
                        <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span x-text="loading ? 'Refreshing...' : 'Refresh Offers'"></span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Summary & Filter Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="inline-flex items-center gap-1.5 rounded-2xl bg-white border border-[#EAE0C5] p-1.5 self-start shadow-[0_3px_0_rgba(232,224,204,0.8)]">
                <button
                    type="button"
                    @click="tab = 'pending'"
                    :class="tab === 'pending' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717] hover:bg-[#FFFBE6]'"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer"
                >
                    <span>Pending Offers</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px]"
                        :class="tab === 'pending' ? 'bg-[#FFD900] text-[#171717]' : 'bg-[#FFFBE6] text-[#171717]'"
                        x-text="pendingItems.length"
                    ></span>
                </button>
                <button
                    type="button"
                    @click="tab = 'history'"
                    :class="tab === 'history' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717] hover:bg-[#FFFBE6]'"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer"
                >
                    <span>Offer History</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[11px]"
                        :class="tab === 'history' ? 'bg-white/15 text-white' : 'bg-[#F5F3EE] text-[#555555]'"
                        x-text="historyItems.length"
                    ></span>
                </button>
            </div>

            <div class="inline-flex items-center gap-2 rounded-full bg-white border border-[#ECE8DE] px-3.5 py-1.5 text-xs font-semibold text-[#777777] shadow-xs" x-show="lastSyncedAt" x-cloak>
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>Last updated: <strong class="text-[#171717]" x-text="lastSyncedAt"></strong></span>
            </div>
        </div>

        {{-- Error Banner --}}
        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="w-8 h-8 rounded-xl bg-[#FF665F] text-white inline-flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </span>
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-[#D9382F]">Dispatch Error</p>
                    <p class="mt-0.5 text-sm font-semibold text-[#171717]" x-text="error"></p>
                </div>
            </div>
            <button type="button" @click="error = ''" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Dismiss</button>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loading && items.length === 0" class="space-y-4">
            <div class="h-36 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            <div class="h-36 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && filteredItems.length === 0" x-cloak>
            <x-delivery-empty-state
                title="No dispatch offers in this view"
                description="Stay online and share live GPS from Location Tracking so nearby restaurants can dispatch delivery requests to you."
            >
                <x-slot:icon>
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </x-slot:icon>
                <x-slot:actions>
                    <a href="{{ route('rider.tracking') }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold transition-colors">
                        <span>Open Location Tracking</span>
                    </a>
                    <button type="button" @click="load(true)" class="inline-flex items-center gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] px-4 py-2.5 text-xs font-bold transition-colors">
                        <span>Check Again</span>
                    </button>
                </x-slot:actions>
            </x-delivery-empty-state>
        </div>

        {{-- Offer Cards --}}
        <div x-show="filteredItems.length > 0" x-cloak class="space-y-4">
            <template x-for="item in filteredItems" :key="item.id">
                <article class="rounded-[28px] bg-white border border-[#EAE0C5] p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_16px_32px_-16px_rgba(23,23,23,0.1)] hover:-translate-y-0.5 hover:border-[#FFD900] hover:shadow-[0_8px_0_rgba(255,217,0,0.5),0_22px_40px_-16px_rgba(23,23,23,0.16)] transition-all">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-3 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="font-display font-bold text-lg text-[#171717]" x-text="item.order?.order_number || ('Offer #' + item.id)"></span>

                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize"
                                    :class="statusBadgeClass(item.status)"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClass(item.status)" aria-hidden="true"></span>
                                    <span x-text="String(item.status || 'unknown').replace(/_/g, ' ')"></span>
                                </span>

                                <template x-if="item.status === 'pending' && item.expires_at">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-bold border"
                                        :class="isExpired(item.expires_at) ? 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40' : 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]'"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                                        </svg>
                                        <span x-text="formatCountdown(item.expires_at)"></span>
                                    </span>
                                </template>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Pickup Branch</p>
                                    <p class="mt-1 font-bold text-sm text-[#171717] truncate" x-text="item.order?.branch?.name || 'Restaurant Branch'"></p>
                                    <p class="mt-0.5 text-[#666666] line-clamp-2" x-text="formatBranchLocation(item.order?.branch)"></p>
                                </div>

                                <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3.5">
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Est. Rider Earning</p>
                                    <p class="mt-1 font-display font-bold text-lg text-[#171717]" x-text="formatCurrency(item.estimated_earning)"></p>
                                    <p class="mt-0.5 text-[#555555]">
                                        <span x-show="item.estimated_distance_km !== null" x-text="Number(item.estimated_distance_km).toFixed(2) + ' km'"></span>
                                        <span x-show="item.service_zone_name" x-text="(item.estimated_distance_km !== null ? ' • ' : '') + item.service_zone_name"></span>
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-[#777777]">
                                        Customer Fee: <strong class="text-[#171717]" x-text="formatCurrency(item.order?.delivery_fee)"></strong>
                                    </p>
                                </div>

                                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Offer Timing</p>
                                    <p class="mt-1 font-semibold text-[#171717]">
                                        Offered: <span x-text="formatDateTime(item.offered_at)"></span>
                                    </p>
                                    <p class="mt-0.5 text-[#777777]" x-show="item.expires_at">
                                        Expires: <span x-text="formatDateTime(item.expires_at)"></span>
                                    </p>
                                    <p class="mt-0.5 text-[#777777]" x-show="item.responded_at">
                                        Responded: <span x-text="formatDateTime(item.responded_at)"></span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex flex-wrap lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
                            <template x-if="item.status === 'pending'">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openDecisionModal(item, 'accepted')"
                                        :disabled="busyId === item.id || isExpired(item.expires_at)"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>Accept Offer</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="openDecisionModal(item, 'rejected')"
                                        :disabled="busyId === item.id || isExpired(item.expires_at)"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#FFF2F1] hover:bg-[#FFE3E1] text-[#D9382F] border border-[#FF665F]/40 px-4 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        <span>Decline</span>
                                    </button>
                                </div>
                            </template>

                            <a
                                :href="`/rider/requests/${encodeURIComponent(item.id)}`"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] px-3.5 py-2 text-xs font-bold transition-colors"
                            >
                                <span>Offer Details</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        {{-- Accept / Decline Confirmation Modal --}}
        <x-delivery-modal
            show="confirmModal.open"
            title="Confirm Dispatch Response"
            description="Review the pickup branch and delivery fee before sending your response."
            close-action="closeDecisionModal()"
        >
            <div class="space-y-4">
                <div
                    class="rounded-2xl border p-4"
                    :class="confirmModal.action === 'accepted' ? 'bg-[#FFFBE6] border-[#FFD900]' : 'bg-[#FFF2F1] border-[#FF665F]/40'"
                >
                    <p class="text-xs font-extrabold uppercase tracking-wider" :class="confirmModal.action === 'accepted' ? 'text-[#171717]' : 'text-[#D9382F]'" x-text="confirmModal.action === 'accepted' ? 'Accepting Dispatch Offer' : 'Declining Dispatch Offer'"></p>
                    <p class="mt-1 text-sm font-bold text-[#171717]" x-text="confirmModal.item?.order?.order_number || ('Offer #' + (confirmModal.item?.id || ''))"></p>
                    <p class="mt-1 text-xs text-[#555555]">
                        Pickup: <strong class="text-[#171717]" x-text="confirmModal.item?.order?.branch?.name || 'Restaurant Branch'"></strong>
                    </p>
                    <p class="mt-0.5 text-xs text-[#555555]">
                        Delivery Fee: <strong class="text-[#171717]" x-text="formatCurrency(confirmModal.item?.order?.delivery_fee)"></strong>
                    </p>
                </div>

                <p class="text-xs text-[#666666] leading-relaxed" x-show="confirmModal.action === 'accepted'">
                    Once accepted, this order will be assigned to your My Deliveries queue, your availability will switch to busy, and customer dropoff details will become visible.
                </p>
                <p class="text-xs text-[#666666] leading-relaxed" x-show="confirmModal.action === 'rejected'">
                    Declining removes this offer from your pending queue so dispatch can assign another nearby rider.
                </p>

                <div x-show="confirmModal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 px-3.5 py-2.5 text-xs font-bold text-[#D9382F]" x-text="confirmModal.error"></div>
            </div>

            <x-slot:footer>
                <button
                    type="button"
                    @click="closeDecisionModal()"
                    :disabled="busyId !== null"
                    class="rounded-xl bg-white border border-[#ECE8DE] hover:border-[#171717] text-[#171717] px-4 py-2.5 text-xs font-bold transition-colors disabled:opacity-50"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="submitDecision()"
                    :disabled="busyId !== null"
                    :class="confirmModal.action === 'accepted' ? 'bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900]' : 'bg-[#FF665F] hover:bg-[#e5524b] text-white'"
                    class="rounded-xl px-5 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                >
                    <span x-text="busyId !== null ? 'Submitting...' : (confirmModal.action === 'accepted' ? 'Confirm Accept' : 'Confirm Decline')"></span>
                </button>
            </x-slot:footer>
        </x-delivery-modal>
    </div>

    <script>
        window.huhuDeliveryRequests = function (config = {}) {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                busyId: null,
                error: '',
                items: [],
                tab: 'pending',
                nowMs: Date.now(),
                lastSyncedAt: '',
                autoRefresh: false,
                realtimeConnected: false,
                clockTimer: null,
                pollTimer: null,
                realtimeUnsub: null,
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,
                confirmModal: { open: false, item: null, action: 'accepted', error: '' },

                get pendingItems() {
                    return this.items.filter((item) => item.status === 'pending');
                },
                get historyItems() {
                    return this.items.filter((item) => item.status !== 'pending');
                },
                get filteredItems() {
                    return this.tab === 'pending' ? this.pendingItems : this.historyItems;
                },

                init() {
                    this.load(false);
                    this.clockTimer = window.setInterval(() => {
                        this.nowMs = Date.now();
                    }, 1000);

                    if (config.partnerProfileId && window.Echo && window.apexRealtime?.subscribeDeliveryPartner) {
                        this.realtimeConnected = true;
                        this.realtimeUnsub = window.apexRealtime.subscribeDeliveryPartner(config.partnerProfileId, {
                            onDeliveryOfferCreated: () => {
                                this.notify('New dispatch offer received.', 'success');
                                this.load(false);
                            },
                            onDeliveryOfferUpdated: () => {
                                this.load(false);
                            },
                        });
                    }

                    const cleanup = () => this.cleanup();
                    window.addEventListener('beforeunload', cleanup, { once: true });
                    window.addEventListener('pagehide', cleanup, { once: true });
                },

                cleanup() {
                    if (this.clockTimer) window.clearInterval(this.clockTimer);
                    if (this.pollTimer) window.clearInterval(this.pollTimer);
                    if (this.toastTimer) window.clearTimeout(this.toastTimer);
                    if (typeof this.realtimeUnsub === 'function') this.realtimeUnsub();
                },

                toggleAutoRefresh() {
                    this.autoRefresh = !this.autoRefresh;
                    if (this.pollTimer) {
                        window.clearInterval(this.pollTimer);
                        this.pollTimer = null;
                    }
                    if (this.autoRefresh) {
                        this.pollTimer = window.setInterval(() => {
                            if (!document.hidden && !this.loading && this.busyId === null) {
                                this.load(false);
                            }
                        }, 20000);
                        this.notify('Auto-polling enabled every 20 seconds.', 'success');
                    }
                },

                async load(showToast = false) {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('delivery.requests.index')), { headers });
                        this.items = Array.isArray(res.data?.data) ? res.data.data : [];
                        this.lastSyncedAt = new Date().toLocaleTimeString();
                        if (showToast) {
                            this.notify('Dispatch queue refreshed.', 'success');
                        }
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load dispatch requests.';
                    } finally {
                        this.loading = false;
                    }
                },

                openDecisionModal(item, action) {
                    this.confirmModal = { open: true, item, action, error: '' };
                },

                closeDecisionModal() {
                    if (this.busyId !== null) return;
                    this.confirmModal.open = false;
                    this.confirmModal.error = '';
                },

                async submitDecision() {
                    const item = this.confirmModal.item;
                    const action = this.confirmModal.action;
                    if (!item || this.busyId !== null) return;

                    this.busyId = item.id;
                    this.confirmModal.error = '';
                    this.error = '';

                    try {
                        const res = await window.axios.patch(
                            `/delivery/requests/${encodeURIComponent(item.id)}/respond`,
                            { action },
                            { headers }
                        );
                        const deliveryId = res.data?.delivery?.id;
                        this.confirmModal.open = false;
                        await this.load(false);

                        if (action === 'accepted') {
                            this.notify(
                                deliveryId
                                    ? `Offer accepted! Assigned delivery #${deliveryId} is now in My Deliveries.`
                                    : 'Offer accepted! Check My Deliveries to start the trip.',
                                'success'
                            );
                        } else {
                            this.notify('Dispatch offer declined.', 'success');
                        }
                    } catch (err) {
                        const status = err?.response?.status;
                        const msg = err?.response?.data?.message;
                        if (status === 409) {
                            this.confirmModal.error = msg || 'This order was already assigned to another rider.';
                        } else if (status === 422) {
                            this.confirmModal.error = msg || 'This offer is no longer pending or has expired.';
                        } else {
                            this.confirmModal.error = msg || 'Could not submit your response. Please try again.';
                        }
                        await this.load(false);
                    } finally {
                        this.busyId = null;
                    }
                },

                isExpired(expiresAt) {
                    if (!expiresAt) return false;
                    const ts = Date.parse(expiresAt);
                    return Number.isFinite(ts) && ts <= this.nowMs;
                },

                formatCountdown(expiresAt) {
                    const ts = Date.parse(expiresAt);
                    if (!Number.isFinite(ts)) return '';
                    const diffSec = Math.floor((ts - this.nowMs) / 1000);
                    if (diffSec <= 0) return 'Expired';
                    const mins = Math.floor(diffSec / 60);
                    const secs = diffSec % 60;
                    return mins > 0 ? `Expires in ${mins}m ${String(secs).padStart(2, '0')}s` : `Expires in ${secs}s`;
                },

                formatBranchLocation(branch) {
                    if (!branch) return 'Pickup address unavailable';
                    return [branch.address, branch.township, branch.city].filter(Boolean).join(', ') || 'Pickup address unavailable';
                },

                formatCurrency(amount) {
                    return `${Number(amount || 0).toLocaleString()} MMK`;
                },

                formatDateTime(iso) {
                    if (!iso) return '—';
                    const d = new Date(iso);
                    return Number.isNaN(d.getTime()) ? '—' : d.toLocaleString();
                },

                statusBadgeClass(status) {
                    const s = String(status || '').toLowerCase();
                    if (s === 'pending') return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                    if (s === 'accepted') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (s === 'rejected' || s === 'expired' || s === 'cancelled') return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]';
                },

                statusDotClass(status) {
                    const s = String(status || '').toLowerCase();
                    if (s === 'pending') return 'bg-[#FFC400]';
                    if (s === 'accepted') return 'bg-emerald-500';
                    if (s === 'rejected' || s === 'expired' || s === 'cancelled') return 'bg-[#FF665F]';
                    return 'bg-[#888888]';
                },

                notify(message, type = 'success') {
                    this.toast = { show: true, type, message };
                    if (this.toastTimer) window.clearTimeout(this.toastTimer);
                    this.toastTimer = window.setTimeout(() => {
                        this.toast.show = false;
                    }, 4200);
                },
            };
        };
    </script>
</x-delivery-layout>
