@php
    $user = auth()->user();
    $profile = $user?->deliveryPartnerProfile;
    $verificationStatus = $profile?->verification_status ?? 'pending';
    $availabilityStatus = $profile?->availability_status ?? 'offline';
    $isApproved = $verificationStatus === 'approved';
    $pollMs = max(3000, (int) config('location.tracking_poll_interval_seconds', 5) * 1000);
    $maxAccuracy = (float) config('location.max_accuracy_meters', 200);
    $staleAfter = (int) config('location.max_reading_age_seconds', 120);
@endphp

<x-delivery-layout title="Rider Dashboard — HuHu" active-nav="dashboard">
    <div
        x-data="huhuRiderTracker({
            isApproved: @js($isApproved),
            initialAvailability: @js($availabilityStatus),
            minIntervalMs: @js($pollMs),
            maxAccuracyMeters: @js($maxAccuracy),
            staleAfterSeconds: @js($staleAfter),
        })"
        @beforeunload.window="cleanup()"
        @pagehide.window="cleanup()"
        class="space-y-8"
    >
        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-8 shadow-huhu-soft">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717]">
                            Rider Hub
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-white capitalize">
                            Verification: {{ $verificationStatus }}
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-[#FFD900] capitalize" x-text="'Availability: ' + availability"></span>
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-white">
                        Ready to Ride, {{ $user?->name ?? 'Partner' }}!
                    </h1>
                    <p class="text-sm text-white/75 max-w-xl">
                        Accept nearby delivery offers, update trip milestones, and share live GPS while online or delivering.
                    </p>
                </div>

                @if ($isApproved)
                    <div class="flex flex-col items-start md:items-end gap-2">
                        <button
                            type="button"
                            @click="toggleAvailability()"
                            :disabled="updatingAvailability"
                            class="rounded-2xl px-5 py-3 text-sm font-extrabold transition-colors disabled:opacity-60"
                            :class="availability === 'available' ? 'bg-[#FF665F] text-white hover:bg-[#e5534c]' : 'bg-[#FFD900] text-[#171717] hover:bg-[#FFC400]'"
                        >
                            <span x-text="updatingAvailability ? 'Updating...' : (availability === 'available' ? 'Go Offline' : 'Go Online')"></span>
                        </button>
                    </div>
                @endif
            </div>
        </section>

        @if (! $isApproved)
            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-5 text-sm text-[#171717]">
                <strong>Verification Pending:</strong> Your rider profile is currently <strong>{{ $verificationStatus }}</strong>. Once approved by an administrator, you can go online and accept delivery requests.
            </div>
        @else
            {{-- Rider GPS Status Card --}}
            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Live GPS Tracking</h2>
                        <p class="text-xs text-[#777777]">Location updates are sent only while you are online or handling an active delivery.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold"
                            :class="{
                                'bg-emerald-50 text-emerald-700 border border-emerald-200': gpsState === 'tracking',
                                'bg-amber-50 text-amber-800 border border-amber-200': gpsState === 'stale',
                                'bg-red-50 text-red-700 border border-red-200': gpsState === 'permission_denied' || gpsState === 'error' || gpsState === 'unavailable',
                                'bg-[#FFFDF8] text-[#777777] border border-[#E6E2D8]': gpsState === 'idle',
                            }"
                        >
                            <span class="h-2 w-2 rounded-full" :class="{
                                'bg-emerald-500 animate-pulse': gpsState === 'tracking',
                                'bg-amber-500': gpsState === 'stale',
                                'bg-red-500': gpsState === 'permission_denied' || gpsState === 'error' || gpsState === 'unavailable',
                                'bg-[#777777]': gpsState === 'idle',
                            }"></span>
                            <span x-text="gpsState === 'tracking' ? 'Tracking Active' : (gpsState === 'permission_denied' ? 'Permission Denied' : (gpsState === 'stale' ? 'Stale Signal' : (gpsState === 'error' ? 'Update Failed' : (gpsState === 'unavailable' ? 'GPS Unavailable' : 'Tracking Paused'))))"></span>
                        </span>

                        <button type="button" @click="loadDeliveries()" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-bold text-[#171717] hover:border-[#171717]">
                            Refresh
                        </button>
                    </div>
                </div>

                <div x-show="statusMessage" x-cloak class="rounded-xl px-3.5 py-2.5 text-xs font-semibold" :class="gpsState === 'error' || gpsState === 'permission_denied' ? 'bg-[#FFF2F1] text-[#FF665F] border border-[#FF665F]/30' : 'bg-[#FFFDF8] text-[#171717] border border-[#ECE8DE]'" x-text="statusMessage"></div>

                <div x-show="lastPosition" x-cloak class="text-xs text-[#777777] flex flex-wrap gap-4">
                    <span>Last sent: <strong class="text-[#171717]" x-text="lastSentAtIso ? new Date(lastSentAtIso).toLocaleTimeString() : '—'"></strong></span>
                    <span x-show="lastPosition?.accuracy_meters !== null">Accuracy: <strong class="text-[#171717]" x-text="Math.round(lastPosition?.accuracy_meters || 0) + ' m'"></strong></span>
                    <span x-show="activeTrackingCode">Active route: <code class="font-mono font-bold text-[#171717]" x-text="activeTrackingCode"></code></span>
                </div>
            </section>

            {{-- Active Deliveries Controls --}}
            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Active Deliveries</h2>
                    <span class="text-xs font-semibold text-[#777777]" x-text="activeDeliveries.length + ' active'"></span>
                </div>

                <div x-show="loadingDeliveries" class="text-xs text-[#777777]">Loading deliveries...</div>

                <div x-show="!loadingDeliveries && activeDeliveries.length === 0" x-cloak class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                    No active deliveries assigned right now. Go online to receive nearby dispatch offers.
                </div>

                <div class="space-y-3">
                    <template x-for="delivery in activeDeliveries" :key="delivery.id">
                        <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-[#171717]" x-text="delivery.order?.order_number || ('Delivery #' + delivery.id)"></span>
                                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold uppercase text-[#171717]" x-text="String(delivery.status || '').replace(/_/g, ' ')"></span>
                                    <code class="text-[11px] font-mono text-[#777777]" x-text="delivery.tracking_token"></code>
                                </div>
                                <p class="text-xs text-[#777777]" x-text="(delivery.order?.branch?.name || 'Branch') + ' → ' + (delivery.order?.delivery_address || 'Customer destination')"></p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" x-show="delivery.status === 'assigned'" @click="updateDeliveryStatus(delivery, 'accepted')" class="rounded-xl bg-[#171717] text-[#FFD900] px-3.5 py-2 text-xs font-bold">Accept</button>
                                <button type="button" x-show="delivery.status === 'accepted'" @click="updateDeliveryStatus(delivery, 'picked_up')" class="rounded-xl bg-[#171717] text-[#FFD900] px-3.5 py-2 text-xs font-bold">Mark Picked Up</button>
                                <button type="button" x-show="delivery.status === 'picked_up'" @click="updateDeliveryStatus(delivery, 'on_the_way')" class="rounded-xl bg-[#FFD900] text-[#171717] px-3.5 py-2 text-xs font-bold">On The Way</button>
                                <button type="button" x-show="delivery.status === 'on_the_way'" @click="updateDeliveryStatus(delivery, 'delivered')" class="rounded-xl bg-emerald-600 text-white px-3.5 py-2 text-xs font-bold">Mark Delivered</button>
                                <button type="button" x-show="['assigned','accepted','picked_up','on_the_way'].includes(delivery.status)" @click="updateDeliveryStatus(delivery, 'failed')" class="rounded-xl bg-[#FFF2F1] text-[#FF665F] border border-[#FF665F]/40 px-3.5 py-2 text-xs font-bold">Mark Failed</button>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        @endif

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <a href="{{ route('delivery.requests.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Dispatch Requests</div>
                <p class="mt-1 text-xs text-[#777777]">View and respond to incoming nearby delivery offers.</p>
            </a>

            <a href="{{ route('delivery.deliveries.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">My Deliveries</div>
                <p class="mt-1 text-xs text-[#777777]">Manage active pickups, en-route updates, and dropoffs.</p>
            </a>

            <a href="{{ route('delivery.earnings') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Earnings</div>
                <p class="mt-1 text-xs text-[#777777]">Track completed trips, distance payouts, and cash collected.</p>
            </a>
        </section>
    </div>
</x-delivery-layout>
