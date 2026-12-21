<x-delivery-layout title="Dispatch Offer Details — HuHu Rider" active-nav="requests">
    <div x-data="huhuDeliveryRequestDetail({ requestId: @js($deliveryRequestId) })" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Top Breadcrumb Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('delivery.requests.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-white border border-[#ECE8DE] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717] transition-colors"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>Back to Dispatch Requests</span>
            </a>

            <button
                type="button"
                @click="load(true)"
                :disabled="loading"
                class="inline-flex items-center gap-2 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2 text-xs font-extrabold transition-colors disabled:opacity-60"
            >
                <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span x-text="loading ? 'Refreshing...' : 'Refresh Offer'"></span>
            </button>
        </div>

        {{-- Error Banner --}}
        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        {{-- Loading Skeleton --}}
        <div x-show="loading" class="space-y-4">
            <div class="h-44 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            <div class="h-52 rounded-[26px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        {{-- Not Found / Unauthorized Safe State --}}
        <div x-show="!loading && !item" x-cloak>
            <x-delivery-empty-state
                title="Dispatch offer not found"
                description="Offer #{{ $deliveryRequestId }} is not assigned to your rider account, or it is no longer in your recent dispatch queue."
            >
                <x-slot:actions>
                    <a href="{{ route('delivery.requests.index') }}" class="rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold">
                        Return to Dispatch Requests
                    </a>
                    <a href="{{ route('delivery.deliveries.index') }}" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] px-4 py-2.5 text-xs font-bold">
                        Open My Deliveries
                    </a>
                </x-slot:actions>
            </x-delivery-empty-state>
        </div>

        {{-- Offer Content --}}
        <template x-if="!loading && item">
            <div class="space-y-6">
                <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-7 shadow-huhu-card">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-xs font-bold text-[#FFD900]" x-text="'Offer #' + item.id"></span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="statusBadgeClass(item.status)" x-text="String(item.status || '').replace(/_/g, ' ')"></span>
                                <template x-if="item.status === 'pending' && item.expires_at">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] text-[#171717] px-2.5 py-0.5 text-xs font-extrabold" x-text="formatCountdown(item.expires_at)"></span>
                                </template>
                            </div>

                            <h1 class="mt-3 font-display font-bold text-2xl sm:text-3xl text-white" x-text="item.order?.order_number || ('Order #' + (item.order?.id || '—'))"></h1>
                            <p class="mt-1 text-sm text-white/70">
                                Delivery Fee: <strong class="text-[#FFD900]" x-text="formatCurrency(item.order?.delivery_fee)"></strong>
                                <span class="mx-2 text-white/30">•</span>
                                Order Status: <strong class="text-white capitalize" x-text="String(item.order?.order_status || '—').replace(/_/g, ' ')"></strong>
                            </p>
                        </div>

                        <div x-show="item.status === 'pending'" class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                @click="openDecisionModal('accepted')"
                                :disabled="submitting || isExpired(item.expires_at)"
                                class="inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-5 py-3 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Accept Offer</span>
                            </button>

                            <button
                                type="button"
                                @click="openDecisionModal('rejected')"
                                :disabled="submitting || isExpired(item.expires_at)"
                                class="inline-flex items-center gap-2 rounded-2xl bg-[#FF665F] hover:bg-[#e5524b] text-white px-5 py-3 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span>Decline Offer</span>
                            </button>
                        </div>
                    </div>
                </section>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Pickup Branch Card --}}
                    <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display font-bold text-lg text-[#171717]">Pickup Branch</h2>
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold text-[#171717]">Verified Pickup</span>
                        </div>

                        <dl class="space-y-3 text-sm">
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                <dt class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Branch Name</dt>
                                <dd class="mt-1 font-bold text-[#171717]" x-text="item.order?.branch?.name || 'Restaurant Branch'"></dd>
                            </div>
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                <dt class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Address</dt>
                                <dd class="mt-1 text-[#333333]" x-text="formatBranchLocation(item.order?.branch)"></dd>
                            </div>
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <dt class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Branch Coordinates</dt>
                                    <dd class="mt-1 font-mono text-xs text-[#171717]" x-text="formatCoords(item.order?.branch?.latitude, item.order?.branch?.longitude)"></dd>
                                </div>
                                <template x-if="hasCoords(item.order?.branch?.latitude, item.order?.branch?.longitude)">
                                    <a
                                        :href="`https://www.openstreetmap.org/?mlat=${item.order.branch.latitude}&mlon=${item.order.branch.longitude}#map=16/${item.order.branch.latitude}/${item.order.branch.longitude}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#171717] text-[#FFD900] px-3 py-2 text-xs font-bold"
                                    >
                                        <span>Open Map</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </a>
                                </template>
                            </div>
                        </dl>
                    </section>

                    {{-- Privacy & Timeline Card --}}
                    <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                        <h2 class="font-display font-bold text-lg text-[#171717]">Offer Timeline & Privacy</h2>

                        <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs text-[#171717] leading-relaxed">
                            <p class="font-extrabold uppercase tracking-wider">Customer Privacy Protection</p>
                            <p class="mt-1">
                                Customer recipient name, phone number, and dropoff address are intentionally omitted from dispatch offers until you accept the delivery.
                            </p>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Offered At</dt>
                                <dd class="mt-1 font-bold text-[#171717]" x-text="formatDateTime(item.offered_at)"></dd>
                            </div>
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Expires At</dt>
                                <dd class="mt-1 font-bold text-[#171717]" x-text="formatDateTime(item.expires_at)"></dd>
                            </div>
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Responded At</dt>
                                <dd class="mt-1 font-bold text-[#171717]" x-text="formatDateTime(item.responded_at)"></dd>
                            </div>
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                                <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Estimated Fee</dt>
                                <dd class="mt-1 font-bold text-[#171717]" x-text="formatCurrency(item.order?.delivery_fee)"></dd>
                            </div>
                        </dl>

                        <div x-show="acceptedDeliveryId" x-cloak class="pt-2">
                            <a
                                :href="`/rider/deliveries/${encodeURIComponent(acceptedDeliveryId)}`"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-3 text-xs font-extrabold transition-colors"
                            >
                                <span>Open Assigned Delivery</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </section>
                </div>
            </div>
        </template>

        {{-- Confirmation Modal --}}
        <x-delivery-modal
            show="confirmModal.open"
            title="Confirm Offer Response"
            close-action="closeDecisionModal()"
        >
            <div class="space-y-3">
                <p class="text-sm font-semibold text-[#171717]" x-show="confirmModal.action === 'accepted'">
                    Accept this dispatch offer and assign the delivery to your account?
                </p>
                <p class="text-sm font-semibold text-[#171717]" x-show="confirmModal.action === 'rejected'">
                    Decline this dispatch offer so it can be offered to another rider?
                </p>
                <div x-show="confirmModal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3 text-xs font-bold text-[#D9382F]" x-text="confirmModal.error"></div>
            </div>
            <x-slot:footer>
                <button type="button" @click="closeDecisionModal()" :disabled="submitting" class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2.5 text-xs font-bold text-[#171717]">
                    Cancel
                </button>
                <button
                    type="button"
                    @click="submitDecision()"
                    :disabled="submitting"
                    :class="confirmModal.action === 'accepted' ? 'bg-[#171717] text-[#FFD900]' : 'bg-[#FF665F] text-white'"
                    class="rounded-xl px-5 py-2.5 text-xs font-extrabold disabled:opacity-50"
                >
                    <span x-text="submitting ? 'Submitting...' : (confirmModal.action === 'accepted' ? 'Confirm Accept' : 'Confirm Decline')"></span>
                </button>
            </x-slot:footer>
        </x-delivery-modal>
    </div>

    <script>
        window.huhuDeliveryRequestDetail = function (config) {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                submitting: false,
                error: '',
                item: null,
                acceptedDeliveryId: null,
                nowMs: Date.now(),
                clockTimer: null,
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,
                confirmModal: { open: false, action: 'accepted', error: '' },

                init() {
                    this.load(false);
                    this.clockTimer = window.setInterval(() => {
                        this.nowMs = Date.now();
                    }, 1000);
                    window.addEventListener('beforeunload', () => this.cleanup(), { once: true });
                    window.addEventListener('pagehide', () => this.cleanup(), { once: true });
                },

                cleanup() {
                    if (this.clockTimer) window.clearInterval(this.clockTimer);
                    if (this.toastTimer) window.clearTimeout(this.toastTimer);
                },

                async load(showToast = false) {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('delivery.requests.index')), { headers });
                        const list = Array.isArray(res.data?.data) ? res.data.data : [];
                        this.item = list.find((row) => Number(row.id) === Number(config.requestId)) || null;
                        if (showToast) {
                            this.notify(this.item ? 'Offer refreshed.' : 'Offer not found in your queue.', this.item ? 'success' : 'error');
                        }
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load dispatch offer details.';
                    } finally {
                        this.loading = false;
                    }
                },

                openDecisionModal(action) {
                    this.confirmModal = { open: true, action, error: '' };
                },

                closeDecisionModal() {
                    if (this.submitting) return;
                    this.confirmModal.open = false;
                    this.confirmModal.error = '';
                },

                async submitDecision() {
                    if (!this.item || this.submitting) return;
                    this.submitting = true;
                    this.confirmModal.error = '';

                    try {
                        const res = await window.axios.patch(
                            `/delivery/requests/${encodeURIComponent(this.item.id)}/respond`,
                            { action: this.confirmModal.action },
                            { headers }
                        );
                        if (res.data?.delivery?.id) {
                            this.acceptedDeliveryId = res.data.delivery.id;
                        }
                        this.confirmModal.open = false;
                        await this.load(false);
                        this.notify(
                            this.confirmModal.action === 'accepted'
                                ? 'Offer accepted! You can now start this delivery.'
                                : 'Offer declined.',
                            'success'
                        );
                    } catch (err) {
                        this.confirmModal.error = err?.response?.data?.message || 'Unable to respond to this offer.';
                        await this.load(false);
                    } finally {
                        this.submitting = false;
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

                hasCoords(lat, lng) {
                    return lat !== null && lat !== undefined && lng !== null && lng !== undefined && !Number.isNaN(Number(lat)) && !Number.isNaN(Number(lng));
                },

                formatCoords(lat, lng) {
                    return this.hasCoords(lat, lng) ? `${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}` : 'Not provided';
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
                    return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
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
