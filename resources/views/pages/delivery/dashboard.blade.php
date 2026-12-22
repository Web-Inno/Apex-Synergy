@php
    $user = auth()->user();
    $profile = $user?->deliveryPartnerProfile;
    $verificationStatus = $profile?->verification_status ?? 'pending';
    $availabilityStatus = $profile?->availability_status ?? 'offline';
    $isApproved = $verificationStatus === 'approved';
    $profileId = $profile?->id;

    $trackingUrl = route('rider.tracking');
    $requestsUrl = route('delivery.requests.index');
    $deliveriesUrl = route('delivery.deliveries.index');
    $earningsUrl = route('delivery.earnings');
    $deliveryShowTemplate = route('rider.deliveries.show', ['delivery' => '__ID__']);
@endphp

<x-delivery-layout title="Rider Dashboard — HuHu" active-nav="dashboard">
    <div x-data="huhuRiderDashboard()" @beforeunload.window="cleanupRealtime()" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Hero Banner (Preserves exact "Rider Hub" text for existing Pest test) --}}
        <section class="relative overflow-hidden rounded-[28px] bg-[#171717] text-white p-6 sm:p-8 shadow-huhu-soft">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/10"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717]">
                            <span>Rider Hub</span>
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-white capitalize">
                            Verification: {{ $verificationStatus }}
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-[#FFD900] capitalize" x-text="'Availability: ' + availability"></span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold text-white/80" x-text="realtimeLabel"></span>
                    </div>

                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">
                        Ready to Ride, {{ $user?->name ?? 'Partner' }}!
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed">
                        Control your shift availability, accept nearby dispatch offers, share live GPS updates, and track distance-based earnings.
                    </p>
                </div>

                @if ($isApproved)
                    <div class="flex flex-col items-start lg:items-end gap-2.5 shrink-0">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-white/60">Shift Availability</div>
                        <div class="inline-flex rounded-2xl bg-white/10 p-1 gap-1">
                            <template x-for="st in ['available', 'busy', 'offline']" :key="st">
                                <button
                                    type="button"
                                    :disabled="updatingAvailability"
                                    @click="setAvailability(st)"
                                    :class="availability === st ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:text-white'"
                                    class="rounded-xl px-3.5 py-2 text-xs font-extrabold capitalize transition-colors disabled:opacity-50"
                                    x-text="st"
                                ></button>
                            </template>
                        </div>
                        <a href="{{ $trackingUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#FFD900] hover:underline">
                            <span>Open Live GPS Control</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        @if (! $isApproved)
            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-5 text-sm text-[#171717]">
                <strong>Verification Pending:</strong> Your rider profile is currently <strong class="capitalize">{{ $verificationStatus }}</strong>. Once approved by an administrator, you can go online, share GPS, and accept delivery requests.
            </div>
        @endif

        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
            <span x-text="loadError"></span>
            <button type="button" @click="loadAll()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- 4 Live KPI Cards --}}
        <section aria-label="Rider Performance Metrics" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ $deliveriesUrl }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Completed Trips</div>
                <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loading" class="inline-block w-12 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="earnings.completed_deliveries ?? 0"></span>
                </div>
                <div class="text-xs font-semibold text-[#777777] mt-0.5" x-text="activeDeliveries.length + ' active now'"></div>
            </a>

            <a href="{{ $earningsUrl }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Total Earnings</div>
                <div class="mt-3 font-display font-bold text-xl sm:text-2xl text-[#171717] truncate">
                    <span x-show="loading" class="inline-block w-24 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="formatMoney(earnings.total_earnings)"></span>
                </div>
                <div class="text-xs font-semibold text-emerald-700 mt-0.5">Distance-based payouts</div>
            </a>

            <a href="{{ $earningsUrl }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Total Distance</div>
                <div class="mt-3 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loading" class="inline-block w-16 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="Number(earnings.total_distance_km || 0).toFixed(2) + ' km'"></span>
                </div>
                <div class="text-xs font-semibold text-[#777777] mt-0.5">Recorded completed trips</div>
            </a>

            <a href="{{ $earningsUrl }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Cash Collected</div>
                <div class="mt-3 font-display font-bold text-xl sm:text-2xl text-[#171717] truncate">
                    <span x-show="loading" class="inline-block w-24 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="formatMoney(earnings.cash_collected)"></span>
                </div>
                <div class="text-xs font-semibold text-[#777777] mt-0.5">COD collections</div>
            </a>
        </section>

        {{-- Main 12-Column Grid: Active Delivery Priority + Offers & GPS Status --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Active Delivery Priority Panel --}}
            <section class="lg:col-span-8 rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-bold text-xl text-[#171717]">Active Deliveries</h2>
                        <p class="text-xs text-[#777777]">Current assigned or in-progress trips requiring action.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="loadAll()" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Refresh</button>
                        <a href="{{ $deliveriesUrl }}" class="text-xs sm:text-sm font-bold text-[#171717] underline decoration-[#FFD900] decoration-2">All Trips</a>
                    </div>
                </div>

                <div x-show="loading" class="space-y-3 animate-pulse">
                    <div class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                </div>

                <div x-show="!loading && activeDeliveries.length === 0" x-cloak>
                    <x-delivery-empty-state
                        title="No active deliveries right now"
                        description="Switch your availability to Available and start GPS tracking so nearby dispatch offers can reach you."
                    >
                        <x-slot:actions>
                            <a href="{{ $trackingUrl }}" class="rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-xs px-5 py-2.5">Open GPS Control</a>
                            <a href="{{ $requestsUrl }}" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-xs px-5 py-2.5">Check Requests</a>
                        </x-slot:actions>
                    </x-delivery-empty-state>
                </div>

                <div x-show="!loading && activeDeliveries.length > 0" x-cloak class="space-y-3">
                    <template x-for="delivery in activeDeliveries" :key="delivery.id">
                        <article class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-4 space-y-3 transition-all">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-base text-[#171717]" x-text="delivery.order?.order_number || ('Delivery #' + delivery.id)"></span>
                                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold uppercase text-[#171717]" x-text="formatStatus(delivery.status)"></span>
                                </div>
                                <a :href="deliveryDetailUrl(delivery.id)" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-3.5 py-2">
                                    Open Trip
                                </a>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-[#777777]">
                                <div><strong class="text-[#171717]">Pickup:</strong> <span x-text="delivery.order?.branch?.name || 'Branch'"></span></div>
                                <div><strong class="text-[#171717]">Dropoff:</strong> <span x-text="delivery.order?.delivery_address || 'Destination'"></span></div>
                            </div>
                        </article>
                    </template>
                </div>
            </section>

            {{-- Right Column: Pending Requests & Last GPS Snapshot --}}
            <aside class="lg:col-span-4 space-y-5">
                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-lg text-[#171717]">Pending Offers</h2>
                        <span class="rounded-full bg-[#FFF2F1] text-[#D9382F] text-xs font-extrabold px-2.5 py-0.5" x-text="pendingRequests.length"></span>
                    </div>

                    <div x-show="!loading && pendingRequests.length === 0" class="text-xs text-[#777777]">No pending dispatch offers right now.</div>

                    <div x-show="!loading && pendingRequests.length > 0" x-cloak class="space-y-2">
                        <template x-for="req in pendingRequests.slice(0, 3)" :key="req.id">
                            <div class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between font-bold text-[#171717]">
                                    <span x-text="req.order?.order_number || ('Offer #' + req.id)"></span>
                                    <span x-text="'Est. ' + formatMoney(req.estimated_earning ?? req.order?.delivery_fee)"></span>
                                </div>
                                <div class="text-[#777777] truncate" x-text="(req.order?.branch?.name || 'Restaurant') + (req.estimated_distance_km !== null && req.estimated_distance_km !== undefined ? ' • ' + Number(req.estimated_distance_km).toFixed(1) + ' km' : '')"></div>
                                <div x-show="req.service_zone_name" class="text-[11px] font-semibold text-[#555555]" x-text="'Zone: ' + req.service_zone_name"></div>
                            </div>
                        </template>
                    </div>

                    <a href="{{ $requestsUrl }}" class="block w-full text-center rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold py-2.5 transition-colors">
                        View Dispatch Requests
                    </a>
                </section>

                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Last Server GPS Snapshot</h2>
                    <div class="text-xs text-[#777777] space-y-1.5">
                        <div class="flex justify-between">
                            <span>Coordinates</span>
                            <span class="font-mono font-bold text-[#171717]">
                                @if ($profile?->current_latitude !== null && $profile?->current_longitude !== null)
                                    {{ number_format((float) $profile->current_latitude, 5) }}, {{ number_format((float) $profile->current_longitude, 5) }}
                                @else
                                    Not recorded
                                @endif
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span>Updated At</span>
                            <span class="font-bold text-[#171717]">{{ $profile?->location_updated_at?->diffForHumans() ?? 'Never' }}</span>
                        </div>
                    </div>
                    <a href="{{ $trackingUrl }}" class="block w-full text-center rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold py-2.5 transition-colors">
                        Manage Live Location Tracking
                    </a>
                </section>
            </aside>
        </div>
    </div>

    <script>
        window.huhuRiderDashboard = function () {
            const headers = { Accept: 'application/json' };
            const ACTIVE_STATUSES = ['assigned', 'accepted', 'picked_up', 'on_the_way'];
            const profileId = @js($profileId);
            const deliveryShowTemplate = @js($deliveryShowTemplate);

            return {
                loading: true,
                loadError: '',
                isApproved: @js($isApproved),
                availability: @js($availabilityStatus),
                updatingAvailability: false,
                deliveries: [],
                requests: [],
                earnings: { completed_deliveries: 0, total_earnings: 0, total_distance_km: 0, cash_collected: 0 },
                unsubscribe: null,
                toast: { show: false, type: 'success', message: '' },

                init() {
                    this.loadAll();
                    if (profileId && window.apexRealtime && typeof window.apexRealtime.subscribeDeliveryPartner === 'function') {
                        this.unsubscribe = window.apexRealtime.subscribeDeliveryPartner(profileId, {
                            onDeliveryOfferCreated: () => {
                                this.loadAll();
                                this.notify('success', 'New delivery dispatch offer received.');
                            },
                            onDeliveryOfferUpdated: () => this.loadAll(),
                            onDeliveryPartnerAssigned: () => this.loadAll(),
                        });
                    }
                },

                cleanupRealtime() {
                    if (typeof this.unsubscribe === 'function') {
                        this.unsubscribe();
                        this.unsubscribe = null;
                    }
                },

                get realtimeLabel() { return window.Echo ? 'Live Updates Ready' : 'Manual / Polling Mode'; },
                get activeDeliveries() { return this.deliveries.filter((d) => ACTIVE_STATUSES.includes(d.status)); },
                get pendingRequests() { return this.requests.filter((r) => r.status === 'pending'); },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                deliveryDetailUrl(id) { return deliveryShowTemplate.replace('__ID__', encodeURIComponent(id)); },
                formatStatus(s) { return String(s || '').replace(/_/g, ' '); },
                formatMoney(a) { return Number(a || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK'; },

                async loadAll() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const [delRes, reqRes, earnRes] = await Promise.allSettled([
                            window.axios.get(@js(route('delivery.deliveries.index')), { headers }),
                            window.axios.get(@js(route('delivery.requests.index')), { headers }),
                            window.axios.get(@js(route('delivery.earnings')), { headers }),
                        ]);
                        if (delRes.status === 'fulfilled') this.deliveries = delRes.value.data?.data || [];
                        if (reqRes.status === 'fulfilled') this.requests = reqRes.value.data?.data || [];
                        if (earnRes.status === 'fulfilled') this.earnings = earnRes.value.data?.data || this.earnings;
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load dashboard data.';
                    } finally {
                        this.loading = false;
                    }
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
                        this.notify('success', `Availability updated to ${this.availability}.`);
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not update availability.');
                    } finally {
                        this.updatingAvailability = false;
                    }
                },
            };
        };
    </script>
</x-delivery-layout>
