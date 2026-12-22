<x-delivery-layout title="Delivery Trip Details — HuHu Rider" active-nav="deliveries">
    <div x-data="huhuDeliveryDetail({ deliveryId: @js($deliveryId) })" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Top Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('delivery.deliveries.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-white border border-[#ECE8DE] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717] transition-colors"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>Back to My Deliveries</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('rider.tracking') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-4 py-2 text-xs font-extrabold transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                    </svg>
                    <span>Broadcast GPS</span>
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
                    <span x-text="loading ? 'Refreshing...' : 'Refresh Trip'"></span>
                </button>
            </div>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        <div x-show="loading" class="space-y-4">
            <div class="h-44 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            <div class="h-80 rounded-[26px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        {{-- Safe Not Found / Non-Owned State --}}
        <div x-show="!loading && !delivery" x-cloak>
            <x-delivery-empty-state
                title="Delivery trip not found"
                description="Delivery #{{ $deliveryId }} is not assigned to your rider account or could not be found in your deliveries list."
            >
                <x-slot:actions>
                    <a href="{{ route('delivery.deliveries.index') }}" class="rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold">
                        Return to My Deliveries
                    </a>
                </x-slot:actions>
            </x-delivery-empty-state>
        </div>

        <template x-if="!loading && delivery">
            <div class="space-y-6">
                {{-- Hero Card + Milestone Stepper --}}
                <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-7 shadow-huhu-card space-y-5">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-xs font-bold text-[#FFD900]" x-text="'Delivery #' + delivery.id"></span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="statusBadgeClass(delivery.status)" x-text="String(delivery.status || '').replace(/_/g, ' ')"></span>
                                <code x-show="delivery.tracking_token" class="rounded-lg bg-white/10 px-2.5 py-0.5 text-xs font-mono text-white/85" x-text="delivery.tracking_token"></code>
                            </div>
                            <h1 class="mt-3 font-display font-bold text-2xl sm:text-3xl text-white" x-text="delivery.order?.order_number || ('Order #' + (delivery.order?.id || '—'))"></h1>
                            <p class="mt-1 text-sm text-white/70">
                                Payment: <strong class="text-white uppercase" x-text="delivery.order?.payment_method || '—'"></strong>
                                <span class="mx-2 text-white/30">•</span>
                                Order Total: <strong class="text-[#FFD900]" x-text="formatCurrency(delivery.order?.total_amount)"></strong>
                            </p>
                        </div>

                        {{-- Next Action Buttons --}}
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                x-show="delivery.status === 'assigned'"
                                @click="updateStatus('accepted')"
                                :disabled="submitting"
                                class="rounded-2xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-5 py-3 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="submitting ? 'Updating...' : 'Accept Assignment'"></span>
                            </button>

                            <button
                                type="button"
                                x-show="delivery.status === 'accepted'"
                                @click="updateStatus('picked_up')"
                                :disabled="submitting || delivery.order?.order_status !== 'ready_for_pickup'"
                                class="rounded-2xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-5 py-3 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="submitting ? 'Updating...' : (delivery.order?.order_status === 'ready_for_pickup' ? 'Mark Picked Up' : 'Waiting for Ready for Pickup')"></span>
                            </button>

                            <button
                                type="button"
                                x-show="delivery.status === 'picked_up'"
                                @click="updateStatus('on_the_way')"
                                :disabled="submitting"
                                class="rounded-2xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-5 py-3 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="submitting ? 'Updating...' : 'Start On The Way'"></span>
                            </button>

                            <button
                                type="button"
                                x-show="delivery.status === 'on_the_way'"
                                @click="openDeliverModal()"
                                :disabled="submitting"
                                class="rounded-2xl bg-emerald-500 hover:bg-emerald-600 text-white px-5 py-3 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                Mark Delivered
                            </button>

                            <button
                                type="button"
                                x-show="isActiveStatus(delivery.status)"
                                @click="failModal.open = true; failModal.error = ''"
                                :disabled="submitting"
                                class="rounded-2xl bg-[#FF665F] hover:bg-[#e5524b] text-white px-4 py-3 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                Mark Failed
                            </button>
                        </div>
                    </div>

                    {{-- Lifecycle Progress Stepper --}}
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-2 border-t border-white/10">
                        <template x-for="(step, idx) in steps" :key="step.key">
                            <div
                                class="rounded-2xl border px-3 py-2.5 text-xs transition-colors"
                                :class="stepClass(step.key, idx)"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-extrabold" x-text="step.label"></span>
                                    <span class="text-[10px] font-bold opacity-80" x-text="(idx + 1) + '/5'"></span>
                                </div>
                                <p class="mt-1 text-[10px] opacity-75 truncate" x-text="formatTimestamp(delivery[step.timestampField])"></p>
                            </div>
                        </template>
                    </div>
                </section>

                <div x-show="['failed', 'cancelled'].includes(delivery.status)" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm">
                    <p class="font-extrabold uppercase tracking-wider text-[#D9382F]" x-text="delivery.status === 'cancelled' ? 'Delivery Cancelled' : 'Failure Remarks'"></p>
                    <p class="mt-1 font-semibold text-[#171717]" x-text="delivery.failure_reason || 'This delivery was cancelled and cannot proceed.'"></p>
                </div>

                <div
                    x-show="delivery.status === 'accepted' && !['ready_for_pickup', 'picked_up', 'on_the_way', 'delivered', 'completed', 'cancelled', 'rejected'].includes(delivery.order?.order_status)"
                    x-cloak
                    class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs sm:text-sm text-[#171717]"
                >
                    <strong>Waiting for Restaurant:</strong> This order is currently <strong class="capitalize" x-text="String(delivery.order?.order_status || 'pending').replace(/_/g, ' ')"></strong>. You can mark it <strong>Picked Up</strong> once the restaurant accepts and marks it <strong>Ready for Pickup</strong>.
                </div>

                {{-- Map + Stops Grid --}}
                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                    {{-- Live Route & Tracking Map --}}
                    <section class="xl:col-span-2 rounded-[26px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="font-display font-bold text-lg text-[#171717]">Trip Route & Live Tracking</h2>
                                <p class="text-xs text-[#777777]">
                                    <span x-text="tracking ? (tracking.is_live ? 'Live GPS stream active' : 'Last recorded GPS snapshot') : 'Pickup and dropoff map markers'"></span>
                                    <span x-show="tracking?.partner?.location_updated_at" x-text="' • Updated ' + formatTimestamp(tracking.partner.location_updated_at)"></span>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1 text-[11px] font-bold text-[#555555]">
                                    <span class="w-2 h-2 rounded-full" :class="realtimeConnected ? 'bg-emerald-500' : 'bg-[#FFC400]'" aria-hidden="true"></span>
                                    <span x-text="realtimeConnected ? 'WebSocket Active' : 'Manual / Polling'"></span>
                                </span>
                                <button type="button" @click="loadTracking()" class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] px-3 py-1.5 text-xs font-bold text-[#171717]">
                                    Refresh Map
                                </button>
                            </div>
                        </div>

                        <div x-ref="tripMap" class="relative z-0 isolate w-full h-80 sm:h-96 rounded-2xl border border-[#ECE8DE] overflow-hidden bg-[#F7F4EC]"></div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#777777]">
                            <div class="flex flex-wrap items-center gap-3">
                                <span x-show="tracking?.route?.length">Recorded breadcrumbs: <strong class="text-[#171717]" x-text="tracking.route.length"></strong></span>
                                <span x-show="tracking?.remaining_distance_km !== null && tracking?.remaining_distance_km !== undefined">
                                    Estimated to <strong class="text-[#171717]" x-text="tracking?.active_leg === 'to_dropoff' ? 'dropoff' : 'pickup'"></strong>:
                                    <strong class="text-[#171717]" x-text="Number(tracking.remaining_distance_km).toFixed(2) + ' km (straight line)' "></strong>
                                </span>
                                <span x-show="tracking?.partner?.current_latitude">
                                    Last Rider GPS: <code class="font-mono text-[#171717]" x-text="formatCoords(tracking.partner.current_latitude, tracking.partner.current_longitude)"></code>
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <template x-if="hasCoords(delivery.order?.branch?.latitude, delivery.order?.branch?.longitude)">
                                    <a
                                        :href="`https://www.google.com/maps/dir/?api=1&destination=${delivery.order.branch.latitude},${delivery.order.branch.longitude}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] px-3 py-1.5 font-bold text-[#171717]"
                                    >
                                        Navigate to Pickup
                                    </a>
                                </template>
                                <template x-if="hasCoords(delivery.order?.delivery_latitude, delivery.order?.delivery_longitude)">
                                    <a
                                        :href="`https://www.google.com/maps/dir/?api=1&destination=${delivery.order.delivery_latitude},${delivery.order.delivery_longitude}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="rounded-xl bg-[#171717] text-[#FFD900] px-3 py-1.5 font-bold"
                                    >
                                        Navigate to Dropoff
                                    </a>
                                </template>
                            </div>
                        </div>
                    </section>

                    {{-- Pickup, Dropoff, Payout Sidebar --}}
                    <div class="space-y-4">
                        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                            <h2 class="font-display font-bold text-base text-[#171717]">1. Pickup Branch</h2>
                            <p class="text-sm font-bold text-[#171717]" x-text="delivery.order?.branch?.name || 'Restaurant Branch'"></p>
                            <p class="text-xs text-[#666666]" x-text="delivery.order?.branch?.address || 'Address not provided'"></p>
                            <p class="text-[11px] font-mono text-[#777777]" x-text="formatCoords(delivery.order?.branch?.latitude, delivery.order?.branch?.longitude)"></p>
                        </section>

                        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                            <h2 class="font-display font-bold text-base text-[#171717]">2. Customer Dropoff</h2>
                            <p class="text-sm font-bold text-[#171717]" x-text="delivery.order?.recipient_name || 'Customer'"></p>
                            <p class="text-xs text-[#666666]" x-text="delivery.order?.delivery_address || 'Address not provided'"></p>
                            <p class="text-xs font-bold text-[#171717]" x-show="delivery.order?.recipient_phone">
                                <a :href="'tel:' + delivery.order.recipient_phone" class="inline-flex items-center gap-1.5 rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 text-xs font-extrabold text-[#171717]">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                    <span x-text="delivery.order.recipient_phone"></span>
                                </a>
                            </p>
                            <p class="text-[11px] font-mono text-[#777777]" x-text="formatCoords(delivery.order?.delivery_latitude, delivery.order?.delivery_longitude)"></p>
                        </section>

                        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                            <h2 class="font-display font-bold text-base text-[#171717]">Trip Payout & Distance</h2>
                            <dl class="space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <dt class="text-[#777777]">Rider Earning</dt>
                                    <dd class="font-extrabold text-[#171717]" x-text="formatCurrency(delivery.delivery_earning)"></dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-[#777777]">Distance</dt>
                                    <dd class="font-bold text-[#171717]" x-text="delivery.distance_km !== null && delivery.distance_km !== undefined ? Number(delivery.distance_km).toFixed(2) + ' km' : 'Pending calculation'"></dd>
                                </div>
                                <div class="flex items-center justify-between" x-show="delivery.distance_source">
                                    <dt class="text-[#777777]">Distance Source</dt>
                                    <dd class="font-bold text-[#171717] capitalize" x-text="String(delivery.distance_source || '').replace(/_/g, ' ')"></dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-[#777777]">Cash Collected</dt>
                                    <dd class="font-bold text-[#171717]" x-text="formatCurrency(delivery.cash_collected)"></dd>
                                </div>
                            </dl>
                        </section>
                    </div>
                </div>
            </div>
        </template>

        {{-- Mark Delivered Modal --}}
        <x-delivery-modal show="deliverModal.open" title="Confirm Delivery Completion" close-action="deliverModal.open = false">
            <div class="space-y-3">
                <p class="text-xs text-[#555555]">Confirm that the customer has received the order. This marks the trip as delivered and updates your earnings summary.</p>
                <div x-show="delivery?.order?.payment_method === 'cash_on_delivery'" x-cloak>
                    <label for="detail-deliver-cash" class="block text-xs font-bold text-[#171717] mb-1.5">Cash Collected (MMK) *</label>
                    <input id="detail-deliver-cash" type="number" step="0.01" min="0" x-model="deliverModal.cashCollected" class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm font-bold text-[#171717]" />
                </div>
                <div>
                    <label for="detail-deliver-remarks" class="block text-xs font-bold text-[#171717] mb-1.5">Optional Remarks (max 500 chars)</label>
                    <textarea id="detail-deliver-remarks" x-model="deliverModal.remarks" maxlength="500" rows="3" class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs"></textarea>
                </div>
                <div x-show="deliverModal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3 text-xs font-bold text-[#D9382F]" x-text="deliverModal.error"></div>
            </div>
            <x-slot:footer>
                <button type="button" @click="deliverModal.open = false" :disabled="submitting" class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2.5 text-xs font-bold text-[#171717]">Cancel</button>
                <button type="button" @click="confirmDelivered()" :disabled="submitting" class="rounded-xl bg-emerald-600 text-white px-5 py-2.5 text-xs font-extrabold disabled:opacity-50">
                    <span x-text="submitting ? 'Completing...' : 'Confirm Delivered'"></span>
                </button>
            </x-slot:footer>
        </x-delivery-modal>

        {{-- Mark Failed Modal --}}
        <x-delivery-modal show="failModal.open" title="Mark Delivery as Failed" close-action="failModal.open = false">
            <div class="space-y-3">
                <p class="text-xs text-[#555555]">Marking a delivery failed is permanent. Provide clear remarks for operations and support.</p>
                <div>
                    <label for="detail-fail-remarks" class="block text-xs font-bold text-[#171717] mb-1.5">Failure Reason / Remarks (max 500 chars)</label>
                    <textarea id="detail-fail-remarks" x-model="failModal.remarks" maxlength="500" rows="3" class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs"></textarea>
                </div>
                <div x-show="failModal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3 text-xs font-bold text-[#D9382F]" x-text="failModal.error"></div>
            </div>
            <x-slot:footer>
                <button type="button" @click="failModal.open = false" :disabled="submitting" class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2.5 text-xs font-bold text-[#171717]">Cancel</button>
                <button type="button" @click="confirmFailed()" :disabled="submitting" class="rounded-xl bg-[#FF665F] text-white px-5 py-2.5 text-xs font-extrabold disabled:opacity-50">
                    <span x-text="submitting ? 'Submitting...' : 'Confirm Mark Failed'"></span>
                </button>
            </x-slot:footer>
        </x-delivery-modal>
    </div>

    <script>
        window.huhuDeliveryDetail = function (config) {
            const headers = { Accept: 'application/json' };
            const activeStatuses = ['assigned', 'accepted', 'picked_up', 'on_the_way'];
            const orderMap = ['assigned', 'accepted', 'picked_up', 'on_the_way', 'delivered'];
            return {
                loading: true,
                submitting: false,
                error: '',
                delivery: null,
                tracking: null,
                mapCtrl: null,
                realtimeConnected: false,
                realtimeUnsub: null,
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,
                deliverModal: { open: false, remarks: '', cashCollected: '', error: '' },
                failModal: { open: false, remarks: '', error: '' },
                steps: [
                    { key: 'assigned', label: 'Assigned', timestampField: 'assigned_at' },
                    { key: 'accepted', label: 'Accepted', timestampField: 'accepted_at' },
                    { key: 'picked_up', label: 'Picked Up', timestampField: 'picked_up_at' },
                    { key: 'on_the_way', label: 'On The Way', timestampField: 'on_the_way_at' },
                    { key: 'delivered', label: 'Delivered', timestampField: 'delivered_at' },
                ],

                init() {
                    this.load(false);
                    const cleanup = () => this.cleanup();
                    window.addEventListener('beforeunload', cleanup, { once: true });
                    window.addEventListener('pagehide', cleanup, { once: true });
                },

                cleanup() {
                    if (this.toastTimer) window.clearTimeout(this.toastTimer);
                    if (typeof this.realtimeUnsub === 'function') this.realtimeUnsub();
                    if (this.mapCtrl && typeof this.mapCtrl.destroy === 'function') {
                        this.mapCtrl.destroy();
                        this.mapCtrl = null;
                    }
                },

                isActiveStatus(status) {
                    return activeStatuses.includes(status);
                },

                stepClass(stepKey, idx) {
                    const current = this.delivery?.status;
                    if (current === 'failed' || current === 'cancelled') {
                        return 'bg-white/5 border-white/10 text-white/50';
                    }
                    const currentIdx = orderMap.indexOf(current);
                    if (idx < currentIdx) return 'bg-emerald-500/20 border-emerald-400/40 text-emerald-200';
                    if (idx === currentIdx) return 'bg-[#FFD900] border-[#FFD900] text-[#171717]';
                    return 'bg-white/5 border-white/10 text-white/60';
                },

                async load(showToast = false) {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('delivery.deliveries.index')), { headers });
                        const list = Array.isArray(res.data?.data) ? res.data.data : [];
                        this.delivery = list.find((row) => Number(row.id) === Number(config.deliveryId)) || null;

                        if (this.delivery) {
                            this.subscribeRealtime();
                            await this.loadTracking();
                            this.$nextTick(() => this.renderMap());
                            if (showToast) this.notify('Delivery details refreshed.', 'success');
                        }
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load delivery details.';
                    } finally {
                        this.loading = false;
                        if (this.delivery) {
                            this.$nextTick(() => this.renderMap());
                        }
                    }
                },

                subscribeRealtime() {
                    if (this.realtimeUnsub || !this.delivery?.order?.id) return;
                    if (window.Echo && window.apexRealtime?.subscribeOrder) {
                        this.realtimeConnected = true;
                        this.realtimeUnsub = window.apexRealtime.subscribeOrder(this.delivery.order.id, {
                            onLocationUpdated: () => this.loadTracking(),
                            onDeliveryStatusUpdated: () => this.load(false),
                        });
                    }
                },

                async loadTracking() {
                    if (!this.delivery?.order?.id) return;
                    try {
                        const res = await window.axios.get(
                            `/orders/${encodeURIComponent(this.delivery.order.id)}/tracking`,
                            { headers }
                        );
                        this.tracking = res.data || null;
                        this.$nextTick(() => this.renderMap());
                    } catch (_) {
                        // Tracking snapshot may be unavailable before first GPS update or on terminal trips
                        this.$nextTick(() => this.renderMap());
                    }
                },

                renderMap() {
                    if (!this.$refs.tripMap || !this.delivery || typeof window.createOrderTrackingMapController !== 'function') return;
                    if (!this.mapCtrl) {
                        this.mapCtrl = window.createOrderTrackingMapController();
                    }
                    this.mapCtrl.update(this.$refs.tripMap, {
                        branch: this.delivery.order?.branch || null,
                        destination: {
                            latitude: this.delivery.order?.delivery_latitude,
                            longitude: this.delivery.order?.delivery_longitude,
                            address: this.delivery.order?.delivery_address,
                        },
                        tracking: this.tracking || null,
                    });
                },

                async updateStatus(status, remarks = '', extraPayload = {}) {
                    if (!this.delivery || this.submitting) return false;
                    this.submitting = true;
                    this.error = '';
                    try {
                        const payload = { status, ...extraPayload };
                        if (remarks && remarks.trim()) payload.remarks = remarks.trim();
                        await window.axios.patch(
                            `/delivery/deliveries/${encodeURIComponent(this.delivery.id)}/status`,
                            payload,
                            { headers }
                        );
                        await this.load(false);
                        this.notify(`Trip updated to ${status.replace(/_/g, ' ')}.`, 'success');
                        return true;
                    } catch (err) {
                        const msg = err?.response?.data?.message || 'Unable to update delivery status.';
                        this.error = msg;
                        this.notify(msg, 'error');
                        return false;
                    } finally {
                        this.submitting = false;
                    }
                },

                openDeliverModal() {
                    const isCod = this.delivery?.order?.payment_method === 'cash_on_delivery';
                    this.deliverModal = {
                        open: true,
                        remarks: '',
                        cashCollected: isCod ? String(Number(this.delivery?.order?.total_amount || 0)) : '',
                        error: '',
                    };
                },

                async confirmDelivered() {
                    this.deliverModal.error = '';
                    const extra = {};
                    if (this.delivery?.order?.payment_method === 'cash_on_delivery') {
                        extra.cash_collected = Number(this.deliverModal.cashCollected);
                    }
                    const ok = await this.updateStatus('delivered', this.deliverModal.remarks, extra);
                    if (ok) {
                        this.deliverModal.open = false;
                        this.deliverModal.remarks = '';
                    } else {
                        this.deliverModal.error = this.error;
                    }
                },

                async confirmFailed() {
                    this.failModal.error = '';
                    const ok = await this.updateStatus('failed', this.failModal.remarks);
                    if (ok) {
                        this.failModal.open = false;
                        this.failModal.remarks = '';
                    } else {
                        this.failModal.error = this.error;
                    }
                },

                hasCoords(lat, lng) {
                    return lat !== null && lat !== undefined && lng !== null && lng !== undefined && !Number.isNaN(Number(lat)) && !Number.isNaN(Number(lng));
                },

                formatCoords(lat, lng) {
                    return this.hasCoords(lat, lng) ? `${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}` : 'Not provided';
                },

                formatCurrency(amount) {
                    return `${Number(amount || 0).toLocaleString()} MMK`;
                },

                formatTimestamp(iso) {
                    if (!iso) return 'Pending';
                    const d = new Date(iso);
                    return Number.isNaN(d.getTime()) ? 'Pending' : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                },

                statusBadgeClass(status) {
                    const s = String(status || '').toLowerCase();
                    if (s === 'delivered') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (s === 'failed' || s === 'cancelled') return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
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
