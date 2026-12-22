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
    <div x-data="huhuRiderDashboard()" @beforeunload.window="cleanupRealtime()" class="space-y-7">
        <style>
            @keyframes huhuRiderGradient {
                0% { background-position: 0% 50%; }
                50% { background-position: 100% 50%; }
                100% { background-position: 0% 50%; }
            }

            .huhu-rider-kpi {
                background-size: 220% 220%;
                animation: huhuRiderGradient 10s ease-in-out infinite;
                box-shadow:
                    0 5px 0 rgba(226, 215, 186, 0.9),
                    0 14px 28px -14px rgba(23, 23, 23, 0.12),
                    inset 0 1px 0 rgba(255, 255, 255, 0.95);
                transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
            }

            .huhu-rider-kpi:hover {
                transform: translateY(-5px);
                border-color: #FFD900;
                box-shadow:
                    0 9px 0 rgba(255, 217, 0, 0.65),
                    0 22px 38px -14px rgba(23, 23, 23, 0.18),
                    inset 0 1px 0 rgba(255, 255, 255, 1);
            }

            .huhu-rider-panel {
                box-shadow:
                    0 5px 0 rgba(232, 224, 204, 0.85),
                    0 16px 32px -16px rgba(23, 23, 23, 0.1);
                transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
            }

            .huhu-rider-panel:hover {
                border-color: #FFD900;
                box-shadow:
                    0 7px 0 rgba(255, 217, 0, 0.45),
                    0 22px 40px -16px rgba(23, 23, 23, 0.14);
            }

            @media (prefers-reduced-motion: reduce) {
                .huhu-rider-kpi,
                .huhu-rider-panel {
                    animation: none !important;
                    transition: none !important;
                    transform: none !important;
                }
            }
        </style>

        <x-delivery-toast model="toast" />

        {{-- Hero Command Banner (Preserves exact "Rider Hub" text for existing Pest test) --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717] shadow-xs">
                            <span class="w-2 h-2 rounded-full bg-[#171717]"></span>
                            <span>Rider Hub</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-white/10 px-3 py-1 text-xs font-bold text-white capitalize">
                            <span class="w-1.5 h-1.5 rounded-full {{ $isApproved ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                            <span>Verification: {{ $verificationStatus }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-[#FFD900]/30 px-3 py-1 text-xs font-bold text-[#FFD900] capitalize">
                            <span
                                :class="availability === 'available' ? 'bg-emerald-400' : (availability === 'busy' ? 'bg-amber-400' : 'bg-white/40')"
                                class="w-1.5 h-1.5 rounded-full"
                            ></span>
                            <span x-text="'Availability: ' + availability"></span>
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/5 border border-white/10 px-3 py-1 text-[11px] font-semibold text-white/75" x-text="realtimeLabel"></span>
                    </div>

                    <h1 class="font-display font-bold text-3xl sm:text-4xl text-white tracking-tight leading-tight">
                        Ready to Ride, <span class="text-[#FFD900]">{{ $user?->name ?? 'Partner' }}</span>!
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed max-w-xl">
                        Control your shift availability, accept nearby dispatch offers, share live GPS updates, and track distance-based earnings.
                    </p>
                </div>

                @if ($isApproved)
                    <div class="rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10 p-4 flex flex-col items-start lg:items-end gap-3 shrink-0">
                        <div class="text-[11px] font-extrabold uppercase tracking-widest text-white/60">Shift Availability</div>
                        <div class="inline-flex rounded-2xl bg-black/40 border border-white/10 p-1 gap-1">
                            <template x-for="st in ['available', 'busy', 'offline']" :key="st">
                                <button
                                    type="button"
                                    :disabled="updatingAvailability"
                                    @click="setAvailability(st)"
                                    :class="availability === st
                                        ? 'bg-[#FFD900] text-[#171717] shadow-sm'
                                        : 'text-white/75 hover:text-white hover:bg-white/5'"
                                    class="rounded-xl px-4 py-2 text-xs font-extrabold capitalize transition-all disabled:opacity-50 cursor-pointer"
                                    x-text="st"
                                ></button>
                            </template>
                        </div>
                        <a href="{{ $trackingUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#FFD900] hover:text-[#FFE954] transition-colors">
                            <span>Open Live GPS Control</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        @if (! $isApproved)
            <div class="rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] p-5 text-sm text-[#171717] flex items-start gap-3 shadow-xs">
                <span class="w-9 h-9 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                    </svg>
                </span>
                <div>
                    <strong>Verification Pending:</strong> Your rider profile is currently <strong class="capitalize">{{ $verificationStatus }}</strong>. Once approved by an administrator, you can go online, share GPS, and accept delivery requests.
                </div>
            </div>
        @endif

        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
            <span x-text="loadError"></span>
            <button type="button" @click="loadAll()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- 4 Live 3D KPI Cards --}}
        <section aria-label="Rider Performance Metrics" class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <a
                href="{{ $deliveriesUrl }}"
                style="background-image: linear-gradient(145deg, #FFFFFF 0%, #FFFDF5 55%, #FFF5C8 100%);"
                class="huhu-rider-kpi rounded-[26px] border border-[#EAE0C5] p-5 flex flex-col justify-between"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">Completed Trips</span>
                    <span class="w-9 h-9 rounded-xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-4">
                    <div class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                        <span x-show="loading" class="inline-block w-12 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                        <span x-show="!loading" x-cloak x-text="earnings.completed_deliveries ?? 0"></span>
                    </div>
                    <div class="mt-1 inline-flex items-center gap-1.5 text-xs font-bold text-[#7A5B00]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                        <span x-text="activeDeliveries.length + ' active now'"></span>
                    </div>
                </div>
            </a>

            <a
                href="{{ $earningsUrl }}"
                style="background-image: linear-gradient(145deg, #FFFFFF 0%, #FFFBE6 50%, #FFECA0 100%);"
                class="huhu-rider-kpi rounded-[26px] border border-[#EAE0C5] p-5 flex flex-col justify-between"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">Total Earnings</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-4">
                    <div class="font-display font-bold text-xl sm:text-2xl text-[#171717] truncate">
                        <span x-show="loading" class="inline-block w-24 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                        <span x-show="!loading" x-cloak x-text="formatMoney(earnings.total_earnings)"></span>
                    </div>
                    <div class="text-xs font-bold text-emerald-700 mt-1">Distance-based payouts</div>
                </div>
            </a>

            <a
                href="{{ $earningsUrl }}"
                style="background-image: linear-gradient(145deg, #FFFFFF 0%, #FFFDF8 55%, #FFF2D2 100%);"
                class="huhu-rider-kpi rounded-[26px] border border-[#EAE0C5] p-5 flex flex-col justify-between"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">Total Distance</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-4">
                    <div class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                        <span x-show="loading" class="inline-block w-16 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                        <span x-show="!loading" x-cloak x-text="Number(earnings.total_distance_km || 0).toFixed(2) + ' km'"></span>
                    </div>
                    <div class="text-xs font-semibold text-[#777777] mt-1">Recorded completed trips</div>
                </div>
            </a>

            <a
                href="{{ $earningsUrl }}"
                style="background-image: linear-gradient(145deg, #FFFFFF 0%, #FFF9F5 55%, #FFEBE4 100%);"
                class="huhu-rider-kpi rounded-[26px] border border-[#EAE0C5] p-5 flex flex-col justify-between"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#666666]">Cash Collected</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FFF2F1] border border-[#FF665F]/35 text-[#FF665F] inline-flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-4">
                    <div class="font-display font-bold text-xl sm:text-2xl text-[#171717] truncate">
                        <span x-show="loading" class="inline-block w-24 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                        <span x-show="!loading" x-cloak x-text="formatMoney(earnings.cash_collected)"></span>
                    </div>
                    <div class="text-xs font-semibold text-[#777777] mt-1">COD collections</div>
                </div>
            </a>
        </section>

        {{-- Main 12-Column Grid: Active Delivery Priority + Offers & GPS Status --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Active Delivery Priority Panel --}}
            <section class="huhu-rider-panel lg:col-span-8 rounded-[28px] bg-white border border-[#ECE4CF] p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#F2EFE7]">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-display font-bold text-xl text-[#171717]">Active Deliveries</h2>
                                <span
                                    x-show="!loading && activeDeliveries.length > 0"
                                    x-cloak
                                    class="rounded-full bg-[#171717] text-[#FFD900] text-[11px] font-extrabold px-2.5 py-0.5"
                                    x-text="activeDeliveries.length"
                                ></span>
                            </div>
                            <p class="text-xs text-[#777777]">Current assigned or in-progress trips requiring action.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="loadAll()"
                            class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] px-3 py-1.5 text-xs font-bold text-[#171717] transition-colors cursor-pointer"
                        >
                            Refresh
                        </button>
                        <a
                            href="{{ $deliveriesUrl }}"
                            class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] px-3.5 py-1.5 text-xs font-extrabold text-[#171717] transition-colors"
                        >
                            All Trips &rarr;
                        </a>
                    </div>
                </div>

                <div x-show="loading" class="space-y-3 animate-pulse">
                    <div class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                    <div class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                </div>

                <div x-show="!loading && activeDeliveries.length === 0" x-cloak>
                    <x-delivery-empty-state
                        title="No active deliveries right now"
                        description="Switch your availability to Available and start GPS tracking so nearby dispatch offers can reach you."
                    >
                        <x-slot:actions>
                            <a href="{{ $trackingUrl }}" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-xs px-5 py-2.5 shadow-huhu-btn transition-all">Open GPS Control</a>
                            <a href="{{ $requestsUrl }}" class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#FFD900] text-[#171717] font-bold text-xs px-5 py-2.5 transition-all">Check Requests</a>
                        </x-slot:actions>
                    </x-delivery-empty-state>
                </div>

                <div x-show="!loading && activeDeliveries.length > 0" x-cloak class="space-y-3.5">
                    <template x-for="delivery in activeDeliveries" :key="delivery.id">
                        <article class="rounded-2xl bg-gradient-to-r from-[#FFFDF8] to-[#FFFBE8] border border-[#ECE4CF] hover:border-[#FFD900] p-4 sm:p-5 space-y-3.5 shadow-xs hover:shadow-md transition-all">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-base sm:text-lg text-[#171717]" x-text="delivery.order?.order_number || ('Delivery #' + delivery.id)"></span>
                                    <span class="rounded-full bg-[#FFD900] text-[#171717] px-2.5 py-0.5 text-[11px] font-extrabold uppercase" x-text="formatStatus(delivery.status)"></span>
                                </div>
                                <a :href="deliveryDetailUrl(delivery.id)" class="inline-flex items-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-extrabold px-4 py-2 shadow-xs transition-colors">
                                    <span>Open Trip</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                <div class="rounded-xl bg-white/90 border border-[#ECE8DE] px-3.5 py-2.5 flex items-start gap-2.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#FFD900] border border-[#171717] mt-1 shrink-0"></span>
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Pickup</div>
                                        <div class="font-bold text-[#171717] truncate" x-text="delivery.order?.branch?.name || 'Branch'"></div>
                                    </div>
                                </div>
                                <div class="rounded-xl bg-white/90 border border-[#ECE8DE] px-3.5 py-2.5 flex items-start gap-2.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#FF665F] mt-1 shrink-0"></span>
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Dropoff</div>
                                        <div class="font-bold text-[#171717] truncate" x-text="delivery.order?.delivery_address || 'Destination'"></div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </section>

            {{-- Right Column: Pending Requests & Last GPS Snapshot --}}
            <aside class="lg:col-span-4 space-y-5">
                <section class="huhu-rider-panel rounded-[26px] bg-white border border-[#ECE4CF] p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-[#FFF2F1] border border-[#FF665F]/35 text-[#FF665F] inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </span>
                            <h2 class="font-display font-bold text-lg text-[#171717]">Pending Offers</h2>
                        </div>
                        <span class="rounded-full bg-[#FF665F] text-white text-xs font-extrabold px-2.5 py-0.5 shadow-xs" x-text="pendingRequests.length"></span>
                    </div>

                    <div x-show="!loading && pendingRequests.length === 0" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777] text-center">
                        No pending dispatch offers right now.
                    </div>

                    <div x-show="!loading && pendingRequests.length > 0" x-cloak class="space-y-2.5">
                        <template x-for="req in pendingRequests.slice(0, 3)" :key="req.id">
                            <div class="rounded-2xl bg-gradient-to-br from-[#FFFBE6] to-[#FFF2B2] border border-[#FFD900] p-3.5 text-xs space-y-1.5 shadow-xs">
                                <div class="flex items-center justify-between gap-2 font-extrabold text-[#171717]">
                                    <span x-text="req.order?.order_number || ('Offer #' + req.id)"></span>
                                    <span class="rounded-full bg-[#171717] text-[#FFD900] px-2 py-0.5 text-[11px]" x-text="'Est. ' + formatMoney(req.estimated_earning ?? req.order?.delivery_fee)"></span>
                                </div>
                                <div class="text-[#555555] font-semibold truncate" x-text="(req.order?.branch?.name || 'Restaurant') + (req.estimated_distance_km !== null && req.estimated_distance_km !== undefined ? ' • ' + Number(req.estimated_distance_km).toFixed(1) + ' km' : '')"></div>
                                <div x-show="req.service_zone_name" class="text-[11px] font-bold text-[#7A5B00]" x-text="'Zone: ' + req.service_zone_name"></div>
                            </div>
                        </template>
                    </div>

                    <a href="{{ $requestsUrl }}" class="block w-full text-center rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-extrabold py-3 shadow-huhu-btn transition-all">
                        View Dispatch Requests &rarr;
                    </a>
                </section>

                <section class="huhu-rider-panel rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF4] border border-[#ECE4CF] p-5 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                            </svg>
                        </span>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Last Server GPS Snapshot</h2>
                    </div>

                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs text-[#777777] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span>Coordinates</span>
                            <span class="font-mono font-bold text-[#171717]">
                                @if ($profile?->current_latitude !== null && $profile?->current_longitude !== null)
                                    {{ number_format((float) $profile->current_latitude, 5) }}, {{ number_format((float) $profile->current_longitude, 5) }}
                                @else
                                    Not recorded
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#F2EFE7]">
                            <span>Updated At</span>
                            <span class="font-bold text-[#171717]">{{ $profile?->location_updated_at?->diffForHumans() ?? 'Never' }}</span>
                        </div>
                    </div>

                    <a href="{{ $trackingUrl }}" class="block w-full text-center rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] text-xs font-extrabold py-3 shadow-xs transition-all">
                        Manage Live Location Tracking &rarr;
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
