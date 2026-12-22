<x-delivery-layout title="My Deliveries — HuHu Rider" active-nav="deliveries">
    <div x-data="huhuDeliveryOrders()" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Header --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-2 max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] shadow-xs">
                        <span>Trip Execution &amp; History</span>
                    </span>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-white">
                        My <span class="text-[#FFD900]">Deliveries</span>
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed">
                        Manage active pickups, update live trip milestones, and review your completed or failed delivery history.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10 p-2.5 flex flex-wrap items-center gap-2 shrink-0">
                    <a
                        href="{{ route('rider.tracking') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#FFD900] hover:bg-[#FFE64D] text-[#171717] px-4 py-2.5 text-xs font-extrabold shadow-xs transition-all"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                        </svg>
                        <span>Live GPS Cockpit</span>
                    </a>

                    <button
                        type="button"
                        @click="load(true)"
                        :disabled="loading"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white px-4 py-2.5 text-xs font-extrabold transition-all disabled:opacity-60 cursor-pointer"
                    >
                        <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span x-text="loading ? 'Refreshing...' : 'Refresh'"></span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Filter Tabs & Search --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 rounded-2xl bg-white border border-[#EAE0C5] p-1.5 shadow-[0_3px_0_rgba(232,224,204,0.8)]">
                <template x-for="t in tabs" :key="t.key">
                    <button
                        type="button"
                        @click="activeTab = t.key"
                        :class="activeTab === t.key ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717] hover:bg-[#FFFBE6]'"
                        class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-extrabold transition-all cursor-pointer"
                    >
                        <span x-text="t.label"></span>
                        <span
                            class="rounded-full px-2 py-0.5 text-[11px]"
                            :class="activeTab === t.key ? 'bg-[#FFD900] text-[#171717]' : 'bg-[#F5F3EE] text-[#555555]'"
                            x-text="countByTab(t.key)"
                        ></span>
                    </button>
                </template>
            </div>

            <div class="relative w-full md:w-72">
                <svg class="w-4 h-4 text-[#888888] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
                <input
                    type="search"
                    x-model.trim="search"
                    placeholder="Search order #, branch, address..."
                    aria-label="Search deliveries"
                    class="w-full rounded-2xl bg-white border border-[#EAE0C5] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] pl-10 pr-4 py-2.5 text-xs font-semibold text-[#171717] placeholder:text-[#999999] shadow-xs transition-all"
                />
            </div>
        </div>

        {{-- Error Banner --}}
        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        {{-- Loading Skeleton --}}
        <div x-show="loading && items.length === 0" class="space-y-4">
            <div class="h-44 rounded-[26px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            <div class="h-44 rounded-[26px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && filteredItems.length === 0" x-cloak>
            <x-delivery-empty-state
                title="No deliveries match this filter"
                description="Accepted dispatch offers appear here as active trips. Switch tabs or check Available Requests for new orders."
            >
                <x-slot:actions>
                    <a href="{{ route('delivery.requests.index') }}" class="rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold">
                        View Dispatch Requests
                    </a>
                </x-slot:actions>
            </x-delivery-empty-state>
        </div>

        {{-- Delivery Cards --}}
        <div x-show="filteredItems.length > 0" x-cloak class="space-y-4">
            <template x-for="delivery in filteredItems" :key="delivery.id">
                <article class="rounded-[28px] bg-white border border-[#EAE0C5] p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_16px_32px_-16px_rgba(23,23,23,0.1)] hover:-translate-y-0.5 hover:border-[#FFD900] hover:shadow-[0_8px_0_rgba(255,217,0,0.5),0_22px_40px_-16px_rgba(23,23,23,0.16)] transition-all space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-display font-bold text-lg text-[#171717]" x-text="delivery.order?.order_number || ('Delivery #' + delivery.id)"></span>

                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="statusBadgeClass(delivery.status)">
                                <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClass(delivery.status)" aria-hidden="true"></span>
                                <span x-text="String(delivery.status || '').replace(/_/g, ' ')"></span>
                            </span>

                            <code x-show="delivery.tracking_token" class="rounded-lg bg-[#FFFDF8] border border-[#ECE8DE] px-2 py-0.5 text-[11px] font-mono text-[#666666]" x-text="delivery.tracking_token"></code>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 font-extrabold text-[#171717]" x-text="'Earning: ' + formatCurrency(delivery.delivery_earning)"></span>
                            <span x-show="delivery.distance_km !== null && delivery.distance_km !== undefined" class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1 font-bold text-[#555555]" x-text="Number(delivery.distance_km || 0).toFixed(2) + ' km'"></span>
                            <span x-show="Number(delivery.cash_collected || 0) > 0 || delivery.order?.payment_method === 'cod'" class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-1 font-bold text-emerald-800" x-text="'COD: ' + formatCurrency(delivery.cash_collected || delivery.order?.total_amount)"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-1">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Pickup Branch</p>
                            <p class="font-bold text-sm text-[#171717]" x-text="delivery.order?.branch?.name || 'Restaurant Branch'"></p>
                            <p class="text-[#666666]" x-text="delivery.order?.branch?.address || 'Address not provided'"></p>
                        </div>

                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-1">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Customer Dropoff</p>
                            <p class="font-bold text-sm text-[#171717]" x-text="delivery.order?.recipient_name || 'Customer'"></p>
                            <p class="text-[#666666]" x-text="delivery.order?.delivery_address || 'Address not provided'"></p>
                            <p class="text-[#555555] font-semibold" x-show="delivery.order?.recipient_phone">
                                Phone: <a :href="'tel:' + delivery.order.recipient_phone" class="underline text-[#171717]" x-text="delivery.order.recipient_phone"></a>
                            </p>
                        </div>
                    </div>

                    <div x-show="['failed', 'cancelled'].includes(delivery.status) && delivery.failure_reason" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs text-[#D9382F]">
                        <span class="font-extrabold uppercase tracking-wider" x-text="delivery.status === 'cancelled' ? 'Cancellation Reason:' : 'Failure Remarks:'"></span>
                        <span class="ml-1 font-semibold text-[#171717]" x-text="delivery.failure_reason"></span>
                    </div>

                    <div
                        x-show="delivery.status === 'accepted' && !['ready_for_pickup', 'picked_up', 'on_the_way', 'delivered', 'completed', 'cancelled', 'rejected'].includes(delivery.order?.order_status)"
                        x-cloak
                        class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-xs font-semibold text-[#171717]"
                    >
                        <strong>Waiting on Restaurant:</strong> Order status is currently <span class="font-extrabold capitalize" x-text="String(delivery.order?.order_status || 'pending').replace(/_/g, ' ')"></span>. Pickup unlocks once the restaurant marks it <strong>Ready for Pickup</strong>.
                    </div>

                    {{-- Action Controls (strictly valid backend transitions) --}}
                    <div class="pt-1 flex flex-wrap items-center justify-between gap-3 border-t border-[#F2EFE8]">
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            <button
                                type="button"
                                x-show="delivery.status === 'assigned'"
                                @click="updateStatus(delivery, 'accepted')"
                                :disabled="busyId === delivery.id"
                                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="busyId === delivery.id ? 'Updating...' : 'Accept Assignment'"></span>
                            </button>

                            <button
                                type="button"
                                x-show="delivery.status === 'accepted'"
                                @click="updateStatus(delivery, 'picked_up')"
                                :disabled="busyId === delivery.id || delivery.order?.order_status !== 'ready_for_pickup'"
                                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="busyId === delivery.id ? 'Updating...' : (delivery.order?.order_status === 'ready_for_pickup' ? 'Mark Picked Up' : 'Waiting for Ready for Pickup')"></span>
                            </button>

                            <button
                                type="button"
                                x-show="delivery.status === 'picked_up'"
                                @click="updateStatus(delivery, 'on_the_way')"
                                :disabled="busyId === delivery.id"
                                class="rounded-xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-4 py-2 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="busyId === delivery.id ? 'Updating...' : 'Start On The Way'"></span>
                            </button>

                            <button
                                type="button"
                                x-show="delivery.status === 'on_the_way'"
                                @click="openDeliverModal(delivery)"
                                :disabled="busyId === delivery.id"
                                class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                Mark Delivered
                            </button>

                            <button
                                type="button"
                                x-show="isActiveStatus(delivery.status)"
                                @click="openFailModal(delivery)"
                                :disabled="busyId === delivery.id"
                                class="rounded-xl bg-[#FFF2F1] hover:bg-[#FFE3E1] text-[#D9382F] border border-[#FF665F]/40 px-3.5 py-2 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                Mark Failed
                            </button>
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <a
                                :href="`/rider/deliveries/${encodeURIComponent(delivery.id)}`"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] px-3.5 py-2 text-xs font-bold transition-colors"
                            >
                                <span>Trip Details & Map</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        {{-- Mark Delivered Confirmation Modal --}}
        <x-delivery-modal
            show="deliverModal.open"
            title="Confirm Delivery Completion"
            description="Complete this trip only after handing the order to the customer."
            close-action="closeDeliverModal()"
        >
            <div class="space-y-4">
                <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs space-y-1">
                    <p class="font-extrabold text-[#171717]" x-text="deliverModal.delivery?.order?.order_number || ('Delivery #' + (deliverModal.delivery?.id || ''))"></p>
                    <p class="text-[#555555]">Recipient: <strong class="text-[#171717]" x-text="deliverModal.delivery?.order?.recipient_name || 'Customer'"></strong></p>
                    <p class="text-[#555555]" x-show="deliverModal.delivery?.order?.payment_method === 'cash_on_delivery'">
                        Cash on Delivery to collect: <strong class="text-[#171717]" x-text="formatCurrency(deliverModal.delivery?.order?.total_amount)"></strong>
                    </p>
                </div>

                <div x-show="deliverModal.delivery?.order?.payment_method === 'cash_on_delivery'" x-cloak>
                    <label for="deliver-cash-collected" class="block text-xs font-bold text-[#171717] mb-1.5">Cash Collected (MMK) *</label>
                    <input
                        id="deliver-cash-collected"
                        type="number"
                        step="0.01"
                        min="0"
                        x-model="deliverModal.cashCollected"
                        class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm font-bold text-[#171717]"
                    />
                </div>

                <div>
                    <label for="deliver-remarks" class="block text-xs font-bold text-[#171717] mb-1.5">Optional Completion Notes (max 500 chars)</label>
                    <textarea
                        id="deliver-remarks"
                        x-model="deliverModal.remarks"
                        maxlength="500"
                        rows="3"
                        placeholder="e.g., Handed directly to customer at lobby"
                        class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs font-medium text-[#171717]"
                    ></textarea>
                </div>

                <div x-show="deliverModal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3 text-xs font-bold text-[#D9382F]" x-text="deliverModal.error"></div>
            </div>
            <x-slot:footer>
                <button type="button" @click="closeDeliverModal()" :disabled="busyId !== null" class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2.5 text-xs font-bold text-[#171717]">
                    Cancel
                </button>
                <button type="button" @click="confirmDelivered()" :disabled="busyId !== null" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 text-xs font-extrabold disabled:opacity-50">
                    <span x-text="busyId !== null ? 'Completing...' : 'Confirm Delivered'"></span>
                </button>
            </x-slot:footer>
        </x-delivery-modal>

        {{-- Mark Failed Confirmation Modal --}}
        <x-delivery-modal
            show="failModal.open"
            title="Mark Delivery as Failed"
            description="This is a terminal action and cannot be undone. Add clear remarks explaining why delivery failed."
            close-action="closeFailModal()"
        >
            <div class="space-y-4">
                <div class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs">
                    <p class="font-extrabold text-[#D9382F]" x-text="failModal.delivery?.order?.order_number || ('Delivery #' + (failModal.delivery?.id || ''))"></p>
                    <p class="mt-1 text-[#555555]">Marking a delivery failed closes the assignment and returns your availability status to available.</p>
                </div>

                <div>
                    <label for="fail-remarks" class="block text-xs font-bold text-[#171717] mb-1.5">Failure Reason / Remarks (optional, max 500 chars)</label>
                    <textarea
                        id="fail-remarks"
                        x-model="failModal.remarks"
                        maxlength="500"
                        rows="3"
                        placeholder="e.g., Customer unreachable after multiple phone calls"
                        class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs font-medium text-[#171717]"
                    ></textarea>
                </div>

                <div x-show="failModal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3 text-xs font-bold text-[#D9382F]" x-text="failModal.error"></div>
            </div>
            <x-slot:footer>
                <button type="button" @click="closeFailModal()" :disabled="busyId !== null" class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2.5 text-xs font-bold text-[#171717]">
                    Cancel
                </button>
                <button type="button" @click="confirmFailed()" :disabled="busyId !== null" class="rounded-xl bg-[#FF665F] hover:bg-[#e5524b] text-white px-5 py-2.5 text-xs font-extrabold disabled:opacity-50">
                    <span x-text="busyId !== null ? 'Submitting...' : 'Confirm Mark Failed'"></span>
                </button>
            </x-slot:footer>
        </x-delivery-modal>
    </div>

    <script>
        window.huhuDeliveryOrders = function () {
            const headers = { Accept: 'application/json' };
            const activeStatuses = ['assigned', 'accepted', 'picked_up', 'on_the_way'];
            return {
                loading: true,
                busyId: null,
                error: '',
                items: [],
                activeTab: 'active',
                search: '',
                tabs: [
                    { key: 'active', label: 'Active' },
                    { key: 'delivered', label: 'Delivered' },
                    { key: 'failed', label: 'Failed / Cancelled' },
                    { key: 'all', label: 'All Trips' },
                ],
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,
                deliverModal: { open: false, delivery: null, remarks: '', cashCollected: '', error: '' },
                failModal: { open: false, delivery: null, remarks: '', error: '' },

                get filteredItems() {
                    const q = this.search.toLowerCase();
                    return this.items.filter((d) => {
                        if (this.activeTab === 'active' && !activeStatuses.includes(d.status)) return false;
                        if (this.activeTab === 'delivered' && d.status !== 'delivered') return false;
                        if (this.activeTab === 'failed' && !['failed', 'cancelled'].includes(d.status)) return false;
                        if (!q) return true;
                        const haystack = [
                            d.order?.order_number,
                            d.tracking_token,
                            d.order?.branch?.name,
                            d.order?.recipient_name,
                            d.order?.delivery_address,
                        ].filter(Boolean).join(' ').toLowerCase();
                        return haystack.includes(q);
                    });
                },

                init() {
                    this.load(false);
                },

                isActiveStatus(status) {
                    return activeStatuses.includes(status);
                },

                countByTab(key) {
                    if (key === 'active') return this.items.filter((d) => activeStatuses.includes(d.status)).length;
                    if (key === 'delivered') return this.items.filter((d) => d.status === 'delivered').length;
                    if (key === 'failed') return this.items.filter((d) => ['failed', 'cancelled'].includes(d.status)).length;
                    return this.items.length;
                },

                async load(showToast = false) {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('delivery.deliveries.index')), { headers });
                        this.items = Array.isArray(res.data?.data) ? res.data.data : [];
                        if (showToast) this.notify('Deliveries refreshed.', 'success');
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load deliveries.';
                    } finally {
                        this.loading = false;
                    }
                },

                async updateStatus(delivery, status, remarks = '', extraPayload = {}) {
                    if (this.busyId !== null) return false;
                    this.busyId = delivery.id;
                    this.error = '';
                    try {
                        const payload = { status, ...extraPayload };
                        if (remarks && remarks.trim()) {
                            payload.remarks = remarks.trim();
                        }
                        await window.axios.patch(
                            `/delivery/deliveries/${encodeURIComponent(delivery.id)}/status`,
                            payload,
                            { headers }
                        );
                        await this.load(false);
                        this.notify(`Delivery updated to ${status.replace(/_/g, ' ')}.`, 'success');
                        return true;
                    } catch (err) {
                        const msg = err?.response?.data?.message || 'Unable to update delivery status.';
                        this.error = msg;
                        this.notify(msg, 'error');
                        return false;
                    } finally {
                        this.busyId = null;
                    }
                },

                openDeliverModal(delivery) {
                    const isCod = delivery?.order?.payment_method === 'cash_on_delivery';
                    this.deliverModal = {
                        open: true,
                        delivery,
                        remarks: '',
                        cashCollected: isCod ? String(Number(delivery.order?.total_amount || 0)) : '',
                        error: '',
                    };
                },

                closeDeliverModal() {
                    if (this.busyId !== null) return;
                    this.deliverModal.open = false;
                },

                async confirmDelivered() {
                    if (!this.deliverModal.delivery) return;
                    this.deliverModal.error = '';
                    const extra = {};
                    if (this.deliverModal.delivery?.order?.payment_method === 'cash_on_delivery') {
                        extra.cash_collected = Number(this.deliverModal.cashCollected);
                    }
                    const ok = await this.updateStatus(this.deliverModal.delivery, 'delivered', this.deliverModal.remarks, extra);
                    if (ok) {
                        this.deliverModal.open = false;
                    } else {
                        this.deliverModal.error = this.error;
                    }
                },

                openFailModal(delivery) {
                    this.failModal = { open: true, delivery, remarks: '', error: '' };
                },

                closeFailModal() {
                    if (this.busyId !== null) return;
                    this.failModal.open = false;
                },

                async confirmFailed() {
                    if (!this.failModal.delivery) return;
                    this.failModal.error = '';
                    const ok = await this.updateStatus(this.failModal.delivery, 'failed', this.failModal.remarks);
                    if (ok) {
                        this.failModal.open = false;
                    } else {
                        this.failModal.error = this.error;
                    }
                },

                formatCurrency(amount) {
                    return `${Number(amount || 0).toLocaleString()} MMK`;
                },

                statusBadgeClass(status) {
                    const s = String(status || '').toLowerCase();
                    if (s === 'delivered') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (s === 'failed' || s === 'cancelled') return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                },

                statusDotClass(status) {
                    const s = String(status || '').toLowerCase();
                    if (s === 'delivered') return 'bg-emerald-500';
                    if (s === 'failed' || s === 'cancelled') return 'bg-[#FF665F]';
                    return 'bg-[#FFC400]';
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
