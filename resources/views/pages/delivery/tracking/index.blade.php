@php
    $profile = auth()->user()?->deliveryPartnerProfile;
    $verificationStatus = $profile?->verification_status ?? 'pending';
    $availabilityStatus = $profile?->availability_status ?? 'offline';
    $isApproved = $verificationStatus === 'approved';
    $pollIntervalSeconds = max(5, (int) config('location.tracking_poll_interval_seconds', 5));
    $maxAccuracyMeters = (float) config('location.max_accuracy_meters', 200.0);
    $maxAgeSeconds = (int) config('location.max_reading_age_seconds', 120);
    $minBreadcrumbMeters = (float) config('location.min_breadcrumb_distance_meters', 25.0);
    $deliveryShowTemplate = route('rider.deliveries.show', ['delivery' => '__ID__']);
@endphp

<x-delivery-layout title="Location Tracking — HuHu Rider" active-nav="tracking">
    <div
        x-data="huhuRiderLocationCockpit()"
        @beforeunload.window="cleanup()"
        @pagehide.window="cleanup()"
        class="space-y-7"
    >
        <style>
            .huhu-tracking-panel {
                box-shadow:
                    0 5px 0 rgba(232, 224, 204, 0.85),
                    0 16px 32px -16px rgba(23, 23, 23, 0.1);
                transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
            }

            .huhu-tracking-panel:hover {
                border-color: #FFD900;
                box-shadow:
                    0 7px 0 rgba(255, 217, 0, 0.45),
                    0 22px 40px -16px rgba(23, 23, 23, 0.14);
            }

            @media (prefers-reduced-motion: reduce) {
                .huhu-tracking-panel {
                    transition: none !important;
                }
            }
        </style>

        <x-delivery-toast model="toast" />

        {{-- Hero Telemetry Command Header --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717] shadow-xs">
                            <span class="w-2 h-2 rounded-full bg-[#171717]"></span>
                            <span>Live GPS Telemetry</span>
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold"
                            :class="gpsBadgeClass"
                        >
                            <span class="w-2 h-2 rounded-full" :class="gpsDotClass" aria-hidden="true"></span>
                            <span x-text="gpsLabel"></span>
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/5 border border-white/10 px-3 py-1 text-[11px] font-semibold text-white/80" x-text="realtimeModeLabel"></span>
                    </div>

                    <h1 class="font-display font-bold text-3xl sm:text-4xl text-white tracking-tight leading-tight">
                        Location Tracking <span class="text-[#FFD900]">Control</span>
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed">
                        Start GPS sharing explicitly when you are online or on an active delivery. Updates are throttled to at most once every {{ $pollIntervalSeconds }} seconds (backend limit: 30/min) and breadcrumbs are recorded every {{ (int) $minBreadcrumbMeters }}m moved.
                    </p>
                </div>

                @if ($isApproved)
                    <div class="rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10 p-3 flex flex-wrap items-center gap-2.5 shrink-0">
                        <button
                            x-show="!isWatching"
                            type="button"
                            @click="requestStartTracking()"
                            :disabled="!canStartTracking"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#FFD900] hover:bg-[#FFE64D] disabled:opacity-45 text-[#171717] font-extrabold text-sm px-5 py-3 shadow-huhu-btn transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                            </svg>
                            <span>Start GPS Tracking</span>
                        </button>

                        <button
                            x-show="isWatching"
                            x-cloak
                            type="button"
                            @click="stopTracking('GPS tracking stopped by rider.', true)"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#FF665F] hover:brightness-95 text-white font-extrabold text-sm px-5 py-3 shadow-md transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            <span>Stop Tracking</span>
                        </button>
                    </div>
                @endif
            </div>
        </section>

        {{-- Unapproved Guard --}}
        @if (! $isApproved)
            <div class="rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] p-5 text-sm text-[#171717] flex items-start gap-3 shadow-xs">
                <span class="w-9 h-9 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                    </svg>
                </span>
                <div>
                    <strong>Verification Required:</strong> Your delivery partner account is currently <strong class="capitalize">{{ $verificationStatus }}</strong>. The backend only permits approved delivery partners to submit GPS updates or go online.
                </div>
            </div>
        @endif

        {{-- Permission / Availability / Error Alerts --}}
        <div x-show="gpsState === 'permission_denied'" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/50 p-4 text-sm text-[#171717] space-y-1">
            <div class="font-bold text-[#D9382F]">Browser Location Permission Denied</div>
            <p class="text-xs text-[#777777]">Enable location access for this site in your browser settings, then click <strong>Start GPS Tracking</strong> again.</p>
        </div>

        <div x-show="gpsState === 'unavailable'" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/50 p-4 text-sm text-[#171717]">
            <strong class="text-[#D9382F]">Geolocation Unavailable:</strong> This browser or device does not support GPS geolocation.
        </div>

        <div x-show="isApproved && !canStartTracking" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs sm:text-sm text-[#171717]">
            <strong>Go Online First:</strong> You are currently <strong>offline</strong> with no active delivery. Switch your availability to <strong>Available</strong> (or accept a delivery) before starting GPS updates.
        </div>

        <div x-show="statusMessage" x-cloak class="rounded-2xl border px-4 py-3 text-xs sm:text-sm font-semibold shadow-xs" :class="gpsState === 'error' || gpsState === 'permission_denied' ? 'bg-[#FFF2F1] border-[#FF665F]/40 text-[#D9382F]' : 'bg-white border-[#ECE4CF] text-[#171717]'" x-text="statusMessage"></div>

        {{-- Main 12-Column Grid: Map + Controls --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left: Leaflet Live Map --}}
            <section class="huhu-tracking-panel lg:col-span-8 rounded-[28px] bg-white border border-[#ECE4CF] p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#F2EFE7]">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="font-display font-bold text-xl text-[#171717]">Live Position &amp; Route Map</h2>
                            <p class="text-xs text-[#777777]">OpenStreetMap via Leaflet showing your last confirmed server position and active delivery breadcrumbs.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="refreshActiveDeliveryAndMap()"
                        :disabled="loadingDeliveries"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-extrabold px-3.5 py-2 disabled:opacity-50 transition-colors cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" :class="loadingDeliveries ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span x-text="loadingDeliveries ? 'Refreshing...' : 'Refresh Map'"></span>
                    </button>
                </div>

                <div
                    x-ref="trackingMap"
                    class="relative z-0 isolate w-full h-[380px] sm:h-[450px] rounded-2xl border-2 border-[#ECE4CF] bg-[#FFFDF8] overflow-hidden shadow-inner"
                    aria-label="Live rider tracking map"
                ></div>

                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-2.5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-bold text-[#666666]">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#FF665F] border border-white shadow-xs" aria-hidden="true"></span> Rider (Live)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#FFD900] border border-[#171717]" aria-hidden="true"></span> Pickup Branch</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-500 border border-white" aria-hidden="true"></span> Customer Dropoff</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-4 h-1 rounded-full bg-[#FFD900]" aria-hidden="true"></span> Rider to pickup</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-4 h-1 rounded-full bg-emerald-500" aria-hidden="true"></span> Rider to dropoff</span>
                </div>
            </section>

            {{-- Right: Availability, Telemetry Stats & Active Delivery Selector --}}
            <aside class="lg:col-span-4 space-y-5">
                {{-- Availability Control --}}
                <section class="huhu-tracking-panel rounded-[26px] bg-gradient-to-br from-white via-[#FFFDF6] to-[#FFF6CC] border border-[#EAE0C5] p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.829a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M13 12a1 1 0 11-2 0 1 1 0 012 0z"/>
                                </svg>
                            </span>
                            <h2 class="font-display font-bold text-base text-[#171717]">Availability Status</h2>
                        </div>
                        <span class="text-xs font-extrabold capitalize px-2.5 py-0.5 rounded-full border shadow-xs" :class="availabilityBadgeClass" x-text="availability"></span>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <template x-for="st in ['available', 'busy', 'offline']" :key="st">
                            <button
                                type="button"
                                :disabled="!isApproved || updatingAvailability"
                                @click="setAvailability(st)"
                                :class="availability === st ? 'bg-[#171717] text-[#FFD900] border-[#171717] shadow-sm' : 'bg-white/90 text-[#171717] border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6]'"
                                class="rounded-xl border py-2.5 text-xs font-extrabold capitalize transition-all disabled:opacity-45 cursor-pointer"
                                x-text="st"
                            ></button>
                        </template>
                    </div>
                </section>

                {{-- Telemetry Status --}}
                <section class="huhu-tracking-panel rounded-[26px] bg-white border border-[#ECE4CF] p-5 space-y-3.5 text-xs sm:text-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                            </svg>
                        </span>
                        <h2 class="font-display font-bold text-base text-[#171717]">GPS Telemetry</h2>
                    </div>

                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] divide-y divide-[#F2EFE7] px-3.5 text-xs">
                        <div class="py-2.5 flex justify-between gap-2">
                            <span class="text-[#777777] font-medium">Permission</span>
                            <span class="font-extrabold capitalize text-[#171717]" x-text="permissionState"></span>
                        </div>
                        <div class="py-2.5 flex justify-between gap-2">
                            <span class="text-[#777777] font-medium">Last Confirmed Update</span>
                            <span class="font-extrabold text-[#171717]" x-text="lastSentAtIso ? new Date(lastSentAtIso).toLocaleTimeString() : 'None yet'"></span>
                        </div>
                        <div class="py-2.5 flex justify-between gap-2">
                            <span class="text-[#777777] font-medium">Coordinates</span>
                            <span class="font-mono text-[11px] font-extrabold text-[#171717]" x-text="lastPosition ? (Number(lastPosition.latitude).toFixed(5) + ', ' + Number(lastPosition.longitude).toFixed(5)) : 'Not reported'"></span>
                        </div>
                        <div class="py-2.5 flex justify-between gap-2">
                            <span class="text-[#777777] font-medium">Accuracy</span>
                            <span class="font-extrabold text-[#171717]" x-text="lastPosition?.accuracy_meters !== null && lastPosition?.accuracy_meters !== undefined ? (Math.round(lastPosition.accuracy_meters) + ' m (max ' + maxAccuracyMeters + ' m)') : 'N/A'"></span>
                        </div>
                        <div class="py-2.5 flex justify-between gap-2">
                            <span class="text-[#777777] font-medium">Last Breadcrumb Saved</span>
                            <span class="font-extrabold text-[#171717]" x-text="lastBreadcrumbRecorded === null ? '—' : (lastBreadcrumbRecorded ? 'Yes' : 'Skipped (<' + minBreadcrumbMeters + 'm)')"></span>
                        </div>
                    </div>
                </section>

                {{-- Active Delivery Context --}}
                <section class="huhu-tracking-panel rounded-[26px] bg-white border border-[#ECE4CF] p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-[#FFF2F1] border border-[#FF665F]/35 text-[#FF665F] inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10"/>
                                </svg>
                            </span>
                            <h2 class="font-display font-bold text-base text-[#171717]">Active Delivery Route</h2>
                        </div>
                        <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-extrabold text-[#171717]" x-text="activeDeliveries.length + ' active'"></span>
                    </div>

                    <div x-show="activeDeliveries.length === 0" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777] leading-relaxed">
                        No active delivery assigned. GPS updates in standby mode keep you eligible for nearby dispatch offers.
                    </div>

                    <div x-show="activeDeliveries.length > 0" x-cloak class="space-y-3">
                        <select x-model="selectedTrackingCode" @change="loadSelectedTracking()" class="w-full rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-xs font-bold text-[#171717] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                            <template x-for="d in activeDeliveries" :key="d.id">
                                <option :value="d.tracking_token" x-text="(d.order?.order_number || ('Delivery #' + d.id)) + ' (' + d.status.replace(/_/g, ' ') + ')'"></option>
                            </template>
                        </select>

                        <template x-if="selectedDelivery">
                            <div class="rounded-2xl bg-gradient-to-br from-[#FFFBE6] to-[#FFF4BE] border border-[#FFD900] p-4 text-xs space-y-2 shadow-xs">
                                <div class="font-display font-bold text-sm text-[#171717]" x-text="selectedDelivery.order?.branch?.name || 'Pickup Branch'"></div>
                                <div class="text-[#555555] font-medium" x-text="'To: ' + (selectedDelivery.order?.delivery_address || 'Destination')"></div>
                                <div class="font-mono text-[11px] font-bold text-[#7A5B00] break-all" x-text="selectedDelivery.tracking_token"></div>
                                <div class="pt-1.5">
                                    <a :href="deliveryDetailUrl(selectedDelivery.id)" class="inline-flex items-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-xs px-4 py-2 shadow-xs transition-colors">
                                        <span>Open Active Trip</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>
            </aside>
        </div>
    </div>

    <script>
        window.huhuRiderLocationCockpit = function () {
            const headers = { Accept: 'application/json' };
            const ACTIVE_STATUSES = ['assigned', 'accepted', 'picked_up', 'on_the_way'];
            const pollIntervalSeconds = @js($pollIntervalSeconds);
            const minSendIntervalMs = Math.max(5000, pollIntervalSeconds * 1000);
            const maxAccuracyMeters = @js($maxAccuracyMeters);
            const maxAgeSeconds = @js($maxAgeSeconds);
            const minBreadcrumbMeters = @js($minBreadcrumbMeters);
            const deliveryShowTemplate = @js($deliveryShowTemplate);
            const initialLat = @js($profile?->current_latitude !== null ? (float) $profile->current_latitude : null);
            const initialLng = @js($profile?->current_longitude !== null ? (float) $profile->current_longitude : null);
            const initialUpdatedAt = @js($profile?->location_updated_at?->toIso8601String());

            return {
                isApproved: @js($isApproved),
                availability: @js($availabilityStatus),
                updatingAvailability: false,
                loadingDeliveries: true,
                deliveries: [],
                selectedTrackingCode: '',
                routePoints: [],

                permissionState: 'prompt',
                gpsState: 'idle',
                statusMessage: '',
                watchId: null,
                sendingLocation: false,
                lastSentAtMs: 0,
                lastSentAtIso: initialUpdatedAt,
                lastPosition: (initialLat !== null && initialLng !== null)
                    ? { latitude: initialLat, longitude: initialLng, accuracy_meters: null }
                    : null,
                lastBreadcrumbRecorded: null,
                staleTimer: null,
                mapController: null,
                maxAccuracyMeters,
                minBreadcrumbMeters,
                toast: { show: false, type: 'success', message: '' },

                async init() {
                    if (typeof window.createOrderTrackingMapController === 'function') {
                        this.mapController = window.createOrderTrackingMapController();
                    }
                    await this.checkBrowserPermission();
                    await this.refreshActiveDeliveryAndMap();
                    if (window.localStorage?.getItem('huhu-rider-gps-enabled') === '1' && this.canStartTracking) {
                        this.requestStartTracking();
                    }

                    this.staleTimer = window.setInterval(() => {
                        if (this.gpsState === 'tracking' && this.lastSentAtIso) {
                            const ageSec = (Date.now() - new Date(this.lastSentAtIso).getTime()) / 1000;
                            if (ageSec > maxAgeSeconds) {
                                this.gpsState = 'stale';
                                this.statusMessage = 'Waiting for a fresh GPS reading...';
                            }
                        }
                    }, 10000);
                },

                get isWatching() { return this.watchId !== null; },
                get activeDeliveries() { return this.deliveries.filter((d) => ACTIVE_STATUSES.includes(d.status)); },
                get selectedDelivery() { return this.activeDeliveries.find((d) => d.tracking_token === this.selectedTrackingCode) || null; },
                get canStartTracking() { return this.isApproved && (this.availability !== 'offline' || this.activeDeliveries.length > 0); },
                get realtimeModeLabel() { return window.Echo ? 'Realtime (Reverb)' : 'Polling / Manual Mode'; },

                get gpsLabel() {
                    return {
                        tracking: 'Tracking Active',
                        stale: 'Low Accuracy / Stale',
                        permission_denied: 'Permission Denied',
                        unavailable: 'GPS Unavailable',
                        error: 'Update Error',
                        idle: 'Tracking Inactive',
                    }[this.gpsState] || 'Tracking Inactive';
                },

                get gpsBadgeClass() {
                    if (this.gpsState === 'tracking') return 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40';
                    if (this.gpsState === 'stale') return 'bg-[#FFD900]/20 text-[#FFD900] border-[#FFD900]/40';
                    if (['permission_denied', 'error', 'unavailable'].includes(this.gpsState)) return 'bg-[#FF665F]/20 text-[#FFD5D2] border-[#FF665F]/50';
                    return 'bg-white/10 text-white/80 border-white/20';
                },

                get gpsDotClass() {
                    if (this.gpsState === 'tracking') return 'bg-emerald-400 animate-pulse';
                    if (this.gpsState === 'stale') return 'bg-[#FFD900]';
                    if (['permission_denied', 'error', 'unavailable'].includes(this.gpsState)) return 'bg-[#FF665F]';
                    return 'bg-white/50';
                },

                get availabilityBadgeClass() {
                    if (this.availability === 'available') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (this.availability === 'busy') return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                    return 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]';
                },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                deliveryDetailUrl(id) {
                    return deliveryShowTemplate.replace('__ID__', encodeURIComponent(id));
                },

                async checkBrowserPermission() {
                    if (typeof navigator === 'undefined' || !navigator.geolocation) {
                        this.permissionState = 'unavailable';
                        this.gpsState = 'unavailable';
                        return;
                    }
                    if (navigator.permissions && typeof navigator.permissions.query === 'function') {
                        try {
                            const status = await navigator.permissions.query({ name: 'geolocation' });
                            this.permissionState = status.state;
                            status.onchange = () => { this.permissionState = status.state; };
                        } catch (e) {}
                    }
                },

                async refreshActiveDeliveryAndMap() {
                    this.loadingDeliveries = true;
                    try {
                        const res = await window.axios.get(@js(route('delivery.deliveries.index')), { headers });
                        this.deliveries = Array.isArray(res.data?.data) ? res.data.data : [];
                        if (this.activeDeliveries.length > 0) {
                            if (!this.activeDeliveries.some((d) => d.tracking_token === this.selectedTrackingCode)) {
                                this.selectedTrackingCode = this.activeDeliveries[0].tracking_token;
                            }
                            await this.loadSelectedTracking();
                        } else {
                            this.selectedTrackingCode = '';
                            this.routePoints = [];
                            if (this.availability === 'offline' && this.isWatching) {
                                this.stopTracking('Tracking stopped because there is no active delivery while offline.');
                            }
                            this.renderMap();
                        }
                    } catch (err) {
                        this.statusMessage = err?.response?.data?.message || 'Unable to load deliveries.';
                    } finally {
                        this.loadingDeliveries = false;
                    }
                },

                async loadSelectedTracking() {
                    const delivery = this.selectedDelivery;
                    if (!delivery?.order?.id) {
                        this.routePoints = [];
                        this.renderMap();
                        return;
                    }
                    try {
                        const res = await window.axios.get(`/orders/${encodeURIComponent(delivery.order.id)}/tracking`, { headers });
                        this.routePoints = Array.isArray(res.data?.route) ? res.data.route : [];
                        if (res.data?.partner?.current_latitude !== null && res.data?.partner?.current_longitude !== null) {
                            this.lastPosition = {
                                latitude: res.data.partner.current_latitude,
                                longitude: res.data.partner.current_longitude,
                                accuracy_meters: this.lastPosition?.accuracy_meters ?? null,
                            };
                            this.lastSentAtIso = res.data.partner.location_updated_at || this.lastSentAtIso;
                        }
                    } catch (e) {
                        this.routePoints = [];
                    }
                    this.renderMap();
                },

                renderMap() {
                    if (!this.mapController || !this.$refs.trackingMap) return;
                    const delivery = this.selectedDelivery;
                    this.mapController.update(this.$refs.trackingMap, {
                        branch: delivery?.order?.branch || null,
                        destination: delivery?.order ? {
                            latitude: delivery.order.delivery_latitude,
                            longitude: delivery.order.delivery_longitude,
                        } : null,
                        tracking: {
                            is_live: this.lastPosition !== null,
                            partner: this.lastPosition ? {
                                current_latitude: this.lastPosition.latitude,
                                current_longitude: this.lastPosition.longitude,
                            } : null,
                            route: this.routePoints,
                        },
                    });
                },

                async setAvailability(nextStatus) {
                    if (!this.isApproved || this.updatingAvailability || this.availability === nextStatus) return;
                    this.updatingAvailability = true;
                    try {
                        const res = await window.axios.patch(@js(route('delivery.availability.update')), {
                            availability_status: nextStatus,
                        }, { headers });
                        this.availability = res.data?.data?.availability_status || nextStatus;
                        if (this.availability === 'offline' && this.activeDeliveries.length === 0) {
                            window.localStorage?.removeItem('huhu-rider-gps-enabled');
                        }
                        this.notify('success', `Availability set to ${this.availability}.`);
                        if (this.availability === 'offline' && this.activeDeliveries.length === 0 && this.isWatching) {
                            this.stopTracking('Tracking stopped because you switched offline with no active delivery.');
                        }
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not update availability.');
                    } finally {
                        this.updatingAvailability = false;
                    }
                },

                requestStartTracking() {
                    if (!this.canStartTracking) {
                        this.notify('error', 'Go online or have an active delivery before starting GPS tracking.');
                        return;
                    }
                    if (this.watchId !== null) return;
                    window.localStorage?.setItem('huhu-rider-gps-enabled', '1');
                    if (typeof navigator === 'undefined' || !navigator.geolocation) {
                        this.gpsState = 'unavailable';
                        this.statusMessage = 'Browser geolocation is not supported on this device.';
                        return;
                    }
                    if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(window.location.hostname)) {
                        this.gpsState = 'error';
                        this.statusMessage = 'GPS requires HTTPS or localhost. Open the secure site and try again.';
                        return;
                    }

                    this.gpsState = 'tracking';
                    this.statusMessage = 'Requesting GPS permission and saving the first location fix...';

                    const gpsOptions = { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 };
                    // Request a one-shot fix directly from the button action so the first
                    // valid position is persisted immediately, without waiting for the
                    // continuous watcher to produce its first callback.
                    navigator.geolocation.getCurrentPosition(
                        (pos) => this.handlePosition(pos),
                        (err) => this.handleGeoError(err),
                        gpsOptions
                    );

                    this.watchId = navigator.geolocation.watchPosition(
                        (pos) => this.handlePosition(pos),
                        (err) => this.handleGeoError(err),
                        { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 }
                    );
                },

                stopTracking(reason = 'GPS tracking paused.', clearPreference = false) {
                    if (clearPreference) {
                        window.localStorage?.removeItem('huhu-rider-gps-enabled');
                    }
                    if (this.watchId !== null && typeof navigator !== 'undefined' && navigator.geolocation) {
                        navigator.geolocation.clearWatch(this.watchId);
                        this.watchId = null;
                    }
                    if (['tracking', 'stale', 'error'].includes(this.gpsState)) {
                        this.gpsState = 'idle';
                    }
                    this.statusMessage = reason;
                },

                handleGeoError(error) {
                    if (error?.code === 1) {
                        this.permissionState = 'denied';
                        this.stopTracking('Location permission denied. Enable browser location access and retry.');
                        this.gpsState = 'permission_denied';
                    } else if (error?.code === 3) {
                        this.gpsState = 'stale';
                        this.statusMessage = 'GPS request timed out. Waiting for next satellite fix...';
                    } else {
                        this.gpsState = 'error';
                        this.statusMessage = 'Unable to acquire device GPS position.';
                    }
                },

                async handlePosition(position) {
                    if (!this.canStartTracking) {
                        this.stopTracking('Tracking paused because you are offline without an active delivery.');
                        return;
                    }
                    if (this.sendingLocation) return;

                    const nowMs = Date.now();
                    if (nowMs - this.lastSentAtMs < minSendIntervalMs) return;

                    const accuracy = Number(position.coords.accuracy);

                    const payload = {
                        latitude: Number(position.coords.latitude.toFixed(7)),
                        longitude: Number(position.coords.longitude.toFixed(7)),
                        accuracy_meters: Number.isFinite(accuracy) ? Number(accuracy.toFixed(1)) : null,
                        recorded_at: new Date(position.timestamp || nowMs).toISOString(),
                    };

                    if (this.selectedTrackingCode) {
                        payload.tracking_code = this.selectedTrackingCode;
                    }

                    this.sendingLocation = true;
                    try {
                        const res = await window.axios.post(@js(route('delivery.location.store')), payload, { headers });
                        this.permissionState = 'granted';
                        this.lastSentAtMs = Date.now();
                        this.lastPosition = res.data?.current_location || payload;
                        this.lastSentAtIso = this.lastPosition.updated_at || payload.recorded_at;
                        this.lastBreadcrumbRecorded = Boolean(res.data?.breadcrumb_recorded);
                        this.gpsState = 'tracking';
                        this.statusMessage = res.data?.dispatch_eligible === false
                            ? `Location saved, but accuracy is ${Math.round(accuracy)} m. A clearer GPS fix (within ${maxAccuracyMeters} m) is needed for dispatch.`
                            : (res.data?.tracking_code
                                ? `Confirmed GPS update for route ${res.data.tracking_code}.`
                                : 'Confirmed standby GPS update.');

                        if (this.lastBreadcrumbRecorded) {
                            this.routePoints = [
                                ...this.routePoints,
                                { latitude: this.lastPosition.latitude, longitude: this.lastPosition.longitude, recorded_at: this.lastSentAtIso },
                            ];
                        }
                        this.renderMap();
                    } catch (err) {
                        const status = err?.response?.status;
                        this.gpsState = 'error';
                        if (status === 429) {
                            this.lastSentAtMs = Date.now() + 5000;
                            this.statusMessage = 'Rate limit reached (30/min). Slowing down next GPS update...';
                        } else if (status === 403 || status === 422) {
                            this.statusMessage = err?.response?.data?.message || 'Backend rejected GPS update.';
                            if (status === 403) this.stopTracking(this.statusMessage);
                        } else {
                            this.statusMessage = err?.response?.data?.message || 'Network error while sending GPS update. Will retry on next fix.';
                        }
                    } finally {
                        this.sendingLocation = false;
                    }
                },

                cleanup() {
                    this.stopTracking('', false);
                    if (this.staleTimer !== null) {
                        window.clearInterval(this.staleTimer);
                        this.staleTimer = null;
                    }
                    if (this.mapController && typeof this.mapController.destroy === 'function') {
                        this.mapController.destroy();
                        this.mapController = null;
                    }
                },
            };
        };
    </script>
</x-delivery-layout>
