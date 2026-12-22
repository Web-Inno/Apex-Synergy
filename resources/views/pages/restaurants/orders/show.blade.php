@php
    $ordersIndexUrl = route('restaurant.pages.orders.index');
@endphp

<x-restaurant-layout title="Order {{ $order->order_number }} — HuHu Partner" active-nav="orders">
    <div x-data="huhuRestaurantOrderShow()" @beforeunload.window="cleanupRealtime()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $ordersIndexUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                <span>Back to Live Orders</span>
            </a>

            <button type="button" @click="loadTracking()" class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3.5 py-2">
                Refresh Tracking
            </button>
        </div>

        {{-- Order Header & Allowed Transition Controls --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-0.5 text-xs font-extrabold text-[#171717]">{{ $order->order_number }}</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="badgeClass(orderStatus)">
                            <span class="w-1.5 h-1.5 rounded-full" :class="dotClass(orderStatus)" aria-hidden="true"></span>
                            <span x-text="formatStatus(orderStatus)"></span>
                        </span>
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">{{ $order->branch?->name ?? 'Restaurant Order' }}</h1>
                    <p class="text-xs text-[#777777]">Placed {{ $order->placed_at?->format('Y-m-d H:i') ?? 'N/A' }}</p>
                </div>

                {{-- Allowed Actions --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button x-show="orderStatus === 'pending'" x-cloak type="button" :disabled="busy" @click="transition('accepted')" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] text-xs sm:text-sm font-bold px-5 py-2.5" x-text="busy ? 'Updating...' : 'Accept Order'"></button>
                    <button x-show="orderStatus === 'accepted'" x-cloak type="button" :disabled="busy" @click="transition('preparing')" class="rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] disabled:opacity-50 text-[#171717] text-xs sm:text-sm font-bold px-5 py-2.5" x-text="busy ? 'Updating...' : 'Start Preparing'"></button>
                    <button x-show="orderStatus === 'preparing'" x-cloak type="button" :disabled="busy" @click="transition('ready_for_pickup')" class="rounded-2xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs sm:text-sm font-bold px-5 py-2.5" x-text="busy ? 'Updating...' : 'Mark Ready for Pickup'"></button>
                    <button x-show="orderStatus === 'pending'" x-cloak type="button" :disabled="busy" @click="openReasonModal('rejected')" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 hover:bg-[#FF665F] hover:text-white text-[#D9382F] text-xs sm:text-sm font-bold px-4 py-2.5 transition-colors">Reject</button>
                    <button x-show="['pending', 'accepted', 'preparing'].includes(orderStatus)" x-cloak type="button" :disabled="busy" @click="openReasonModal('cancelled')" class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#FF665F] text-[#777777] hover:text-[#D9382F] text-xs sm:text-sm font-bold px-4 py-2.5 transition-colors">Cancel</button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-[#ECE8DE] text-sm">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Recipient</div>
                    <div class="mt-0.5 font-bold text-[#171717]">{{ $order->recipient_name }}</div>
                    <div class="text-xs text-[#777777]">{{ $order->recipient_phone }}</div>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Delivery Address</div>
                    <div class="mt-0.5 text-xs sm:text-sm text-[#171717]">{{ $order->delivery_address }}</div>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Customer Note</div>
                    <div class="mt-0.5 text-xs sm:text-sm text-[#171717]">{{ $order->customer_note ?: 'None' }}</div>
                </div>
            </div>
        </section>

        {{-- Items, Financials, History & Tracking --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-6">
                {{-- Order Items --}}
                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Ordered Items ({{ $order->items->count() }})</h2>
                    <ul class="divide-y divide-[#ECE8DE]">
                        @foreach ($order->items as $item)
                            <li class="py-3.5 flex items-start justify-between gap-4 text-sm">
                                <div class="min-w-0">
                                    <div class="font-bold text-[#171717]">
                                        {{ $item->quantity }}x {{ $item->item_name }}
                                        @if ($item->variant_name)
                                            <span class="text-xs font-semibold text-[#777777]">({{ $item->variant_name }})</span>
                                        @endif
                                    </div>
                                    @if ($item->special_instructions)
                                        <p class="text-xs text-[#777777] mt-0.5">Note: {{ $item->special_instructions }}</p>
                                    @endif
                                </div>
                                <div class="font-display font-bold text-[#171717] whitespace-nowrap">
                                    {{ number_format((float) $item->line_total, 0) }} MMK
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="pt-4 border-t border-[#ECE8DE] space-y-1.5 text-sm">
                        <div class="flex justify-between text-[#777777]">
                            <span>Subtotal</span>
                            <span class="font-bold text-[#171717]">{{ number_format((float) $order->subtotal, 0) }} MMK</span>
                        </div>
                        <div class="flex justify-between text-[#777777]">
                            <span>Delivery Fee</span>
                            <span class="font-bold text-[#171717]">{{ number_format((float) $order->delivery_fee, 0) }} MMK</span>
                        </div>
                        <div class="flex justify-between text-[#777777]">
                            <span>Platform Commission ({{ number_format((float) $order->commission_rate, 1) }}%)</span>
                            <span class="font-bold text-[#D9382F]">-{{ number_format((float) $order->commission_amount, 0) }} MMK</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-[#ECE8DE] text-base">
                            <span class="font-bold text-[#171717]">Order Total</span>
                            <span class="font-display font-bold text-[#171717]">{{ number_format((float) $order->total_amount, 0) }} MMK</span>
                        </div>
                    </div>
                </section>

                {{-- Status History --}}
                @if ($order->statusHistories->isNotEmpty())
                    <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                        <h2 class="font-display font-bold text-lg text-[#171717]">Status History</h2>
                        <ol class="space-y-3">
                            @foreach ($order->statusHistories as $entry)
                                <li class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs sm:text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold capitalize text-[#171717]">{{ str_replace('_', ' ', $entry->new_status) }}</span>
                                        @if ($entry->remarks)
                                            <p class="text-xs text-[#777777] mt-0.5">{{ $entry->remarks }}</p>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-semibold text-[#777777] shrink-0">{{ $entry->created_at?->format('Y-m-d H:i') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            </div>

            {{-- Right Column: Payments & Delivery Tracking --}}
            <aside class="lg:col-span-5 space-y-6">
                {{-- Payments --}}
                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-3">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Payment Information</h2>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-[#777777]">Method</span>
                        <span class="font-bold uppercase text-[#171717]">{{ str_replace('_', ' ', $order->payment_method) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-[#777777]">Status</span>
                        <x-restaurant-status-badge :status="$order->payment_status" />
                    </div>
                </section>

                {{-- Delivery Tracking (GET /orders/{order}/tracking) --}}
                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-lg text-[#171717]">Delivery Tracking</h2>
                        <span x-show="tracking?.is_live" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
                            <span>Active</span>
                        </span>
                    </div>

                    <div x-show="loadingTracking" class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] animate-pulse"></div>

                    <div x-show="!loadingTracking && trackingMessage" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs sm:text-sm text-[#777777]" x-text="trackingMessage"></div>

                    <div x-show="!loadingTracking && tracking" x-cloak class="space-y-3 text-xs sm:text-sm">
                        <div class="flex justify-between">
                            <span class="text-[#777777]">Tracking Code</span>
                            <span class="font-mono font-bold text-[#171717]" x-text="tracking?.tracking_code"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#777777]">Delivery Status</span>
                            <span class="font-bold capitalize text-[#171717]" x-text="formatStatus(tracking?.delivery_status)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#777777]">Vehicle Type</span>
                            <span class="font-bold capitalize text-[#171717]" x-text="tracking?.partner?.vehicle_type || 'N/A'"></span>
                        </div>
                        <div x-ref="trackingMap" wire:ignore class="relative z-0 isolate h-72 w-full rounded-2xl border border-[#E6E2D8] overflow-hidden" aria-label="Rider route tracking map"></div>
                        <div x-show="tracking?.remaining_distance_km !== null && tracking?.remaining_distance_km !== undefined" class="text-xs text-[#666666]">
                            Estimated to <strong class="capitalize text-[#171717]" x-text="tracking?.active_leg === 'to_dropoff' ? 'dropoff' : 'pickup'"></strong>:
                            <strong class="text-[#171717]" x-text="Number(tracking.remaining_distance_km).toFixed(2) + ' km (straight line)' "></strong>
                        </div>
                        <div x-show="tracking?.partner?.current_latitude !== null && tracking?.partner?.current_longitude !== null" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3 text-xs">
                            <div class="font-bold text-[#171717]">Last Reported Rider Coordinates</div>
                            <div class="font-mono mt-0.5" x-text="tracking?.partner?.current_latitude + ', ' + tracking?.partner?.current_longitude"></div>
                            <div class="text-[11px] text-[#777777] mt-0.5" x-text="'Breadcrumbs recorded: ' + (tracking?.route?.length || 0)"></div>
                        </div>
                    </div>
                </section>
            </aside>
        </div>

        {{-- Reject / Cancel Modal --}}
        <x-restaurant-modal show="reasonModalOpen" title="Confirm Order Update" max-width="md">
            <div class="space-y-4">
                <p class="text-sm text-[#171717]">Mark <strong>{{ $order->order_number }}</strong> as <strong class="uppercase text-[#D9382F]" x-text="reasonStatus"></strong>?</p>
                <div x-show="reasonError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="reasonError"></div>
                <textarea rows="3" maxlength="500" x-model="reasonRemarks" placeholder="Optional remarks..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm"></textarea>
            </div>
            <x-slot:footer>
                <button type="button" @click="reasonModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="busy" @click="submitReason()" class="rounded-2xl bg-[#FF665F] disabled:opacity-50 text-white font-bold text-sm px-5 py-2.5" x-text="busy ? 'Updating...' : 'Confirm'"></button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantOrderShow = function () {
            const headers = { Accept: 'application/json' };
            const orderId = @js($order->id);
            const pickup = @js(['latitude' => $order->branch?->latitude, 'longitude' => $order->branch?->longitude]);
            const destination = @js(['latitude' => $order->delivery_latitude, 'longitude' => $order->delivery_longitude]);

            return {
                orderStatus: @js($order->order_status),
                busy: false,
                loadingTracking: true,
                tracking: null,
                trackingMessage: '',
                reasonModalOpen: false,
                reasonStatus: 'rejected',
                reasonRemarks: '',
                reasonError: '',
                unsubscribe: null,
                mapController: null,
                toast: { show: false, type: 'success', message: '' },

                init() {
                    this.loadTracking();
                    if (window.apexRealtime && typeof window.apexRealtime.subscribeOrder === 'function') {
                        this.unsubscribe = window.apexRealtime.subscribeOrder(orderId, {
                            onOrderStatusUpdated: (e) => {
                                if (e?.new_status) this.orderStatus = e.new_status;
                                this.loadTracking();
                            },
                            onDeliveryLocationUpdated: () => this.loadTracking(),
                            onDeliveryPartnerAssigned: () => this.loadTracking(),
                        }, { pollUrl: `/orders/${orderId}/tracking`, pollIntervalSeconds: 15 });
                    }
                },

                cleanupRealtime() {
                    if (typeof this.unsubscribe === 'function') {
                        this.unsubscribe();
                        this.unsubscribe = null;
                    }
                    if (this.mapController) {
                        this.mapController.destroy();
                        this.mapController = null;
                    }
                },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                formatStatus(s) { return String(s || '').replace(/_/g, ' '); },
                badgeClass(status) {
                    if (['completed', 'delivered'].includes(status)) return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                },
                dotClass(status) {
                    if (['completed', 'delivered'].includes(status)) return 'bg-emerald-500';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FF665F]';
                    return 'bg-[#FFC400]';
                },

                async loadTracking() {
                    this.loadingTracking = true;
                    this.trackingMessage = '';
                    try {
                        const res = await window.axios.get(`/orders/${orderId}/tracking`, { headers });
                        this.tracking = res.data || null;
                    } catch (err) {
                        this.tracking = null;
                        this.trackingMessage = err?.response?.status === 404
                            ? 'No delivery partner has been assigned to this order yet.'
                            : (err?.response?.data?.message || 'Tracking information unavailable.');
                    } finally {
                        this.loadingTracking = false;
                        this.syncMap();
                    }
                },

                syncMap() {
                    if (!this.tracking || !this.$refs.trackingMap || typeof window.createOrderTrackingMapController !== 'function') return;
                    if (!this.mapController) this.mapController = window.createOrderTrackingMapController();
                    this.$nextTick(() => this.mapController?.update(this.$refs.trackingMap, {
                        branch: pickup,
                        destination,
                        tracking: this.tracking,
                    }));
                },

                async transition(status) {
                    this.busy = true;
                    try {
                        const res = await window.axios.patch(`/restaurant/orders/${orderId}/status`, { status }, { headers });
                        this.orderStatus = res.data?.data?.order_status || status;
                        window.huhuOrderAlerts?.syncOrderStatus(orderId, this.orderStatus);
                        this.notify('success', 'Order status updated.');
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not update status.');
                    } finally {
                        this.busy = false;
                    }
                },

                openReasonModal(status) {
                    this.reasonStatus = status;
                    this.reasonRemarks = '';
                    this.reasonError = '';
                    this.reasonModalOpen = true;
                },

                async submitReason() {
                    this.busy = true;
                    this.reasonError = '';
                    try {
                        const payload = { status: this.reasonStatus };
                        if (this.reasonRemarks.trim()) payload.remarks = this.reasonRemarks.trim();
                        const res = await window.axios.patch(`/restaurant/orders/${orderId}/status`, payload, { headers });
                        this.orderStatus = res.data?.data?.order_status || this.reasonStatus;
                        window.huhuOrderAlerts?.syncOrderStatus(orderId, this.orderStatus);
                        this.reasonModalOpen = false;
                        this.notify('success', 'Order status updated.');
                    } catch (err) {
                        this.reasonError = err?.response?.data?.message || 'Could not update order.';
                    } finally {
                        this.busy = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
