<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-cookie-consent-meta />

        <title>{{ $title ?? 'HuHu Rider — Delivery Partner Hub' }}</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        @php
            $publicHomeUrl = Route::has('home') ? route('home') : url('/');
            $dashboardUrl = Route::has('delivery.dashboard') ? route('delivery.dashboard') : url('/delivery/dashboard');
            $trackingUrl = Route::has('rider.tracking') ? route('rider.tracking') : url('/rider/tracking');
            $requestsUrl = Route::has('delivery.requests.index') ? route('delivery.requests.index') : url('/delivery/requests');
            $deliveriesUrl = Route::has('delivery.deliveries.index') ? route('delivery.deliveries.index') : url('/delivery/deliveries');
            $earningsUrl = Route::has('delivery.earnings') ? route('delivery.earnings') : url('/delivery/earnings');
            $reviewsUrl = Route::has('rider.reviews.index') ? route('rider.reviews.index') : url('/rider/reviews');
            $profileUrl = Route::has('rider.profile.show') ? route('rider.profile.show') : url('/rider/profile');
            $notificationsUrl = Route::has('rider.notifications.index') ? route('rider.notifications.index') : url('/rider/notifications');
            $supportUrl = Route::has('rider.support.index') ? route('rider.support.index') : url('/rider/support');

            $isDashboard = $activeNav === 'dashboard' || request()->routeIs('delivery.dashboard');
            $isTracking = $activeNav === 'tracking' || request()->routeIs('rider.tracking');
            $isRequests = $activeNav === 'requests' || request()->routeIs('delivery.requests.*', 'rider.requests.*');
            $isDeliveries = $activeNav === 'deliveries' || request()->routeIs('delivery.deliveries.*', 'rider.deliveries.*');
            $isEarnings = $activeNav === 'earnings' || request()->routeIs('delivery.earnings');
            $isReviews = $activeNav === 'reviews' || request()->routeIs('rider.reviews.*');
            $isProfile = $activeNav === 'profile' || request()->routeIs('rider.profile.*', 'profile.*');
            $isNotifications = $activeNav === 'notifications' || request()->routeIs('rider.notifications.*');
            $isSupport = $activeNav === 'support' || request()->routeIs('rider.support.*');

            $partnerProfile = auth()->user()?->deliveryPartnerProfile;
            $payoutIncomplete = $partnerProfile && (! $partnerProfile->payout_method || ! $partnerProfile->payout_details);
            $verificationStatus = $partnerProfile?->verification_status;
            $availabilityStatus = $partnerProfile?->availability_status;
        @endphp

        <div
            x-data="{
                sidebarOpen: false,
                sidebarCollapsed: (() => {
                    try { return localStorage.getItem('huhu_rider_sidebar_collapsed') === '1'; } catch (e) { return false; }
                })(),
                toggleCollapse() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    try { localStorage.setItem('huhu_rider_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0'); } catch (e) {}
                }
            }"
            x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)"
            @keydown.escape.window="sidebarOpen = false"
            class="min-h-screen flex bg-[#FFFDF8]"
        >
            {{-- Mobile Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-[#171717]/60 backdrop-blur-sm lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Desktop Collapsible Icon-Rail & Mobile Drawer Rider Sidebar --}}
            <aside
                :class="[
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    sidebarCollapsed ? 'lg:w-[82px]' : 'lg:w-64'
                ]"
                class="fixed inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-[#1B1B1B] via-[#151515] to-[#101010] text-white border-r border-[#FFD900]/15 shadow-[4px_0_24px_-8px_rgba(0,0,0,0.35)] flex flex-col transition-all duration-300 ease-out lg:sticky lg:top-0 lg:h-screen lg:shrink-0"
            >
                {{-- Brand Header + Desktop Collapse/Expand Toggle --}}
                <div
                    :class="sidebarCollapsed ? 'lg:px-3 lg:justify-center' : 'px-4'"
                    class="relative h-16 px-4 flex items-center justify-between border-b border-white/10 shrink-0 transition-all"
                >
                    <a
                        href="{{ $dashboardUrl }}"
                        @click="sidebarOpen = false"
                        title="HuHu Rider Hub"
                        class="inline-flex items-center gap-2.5 min-w-0"
                    >
                        <span class="w-10 h-10 rounded-2xl bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400] shadow-[0_4px_14px_-2px_rgba(255,217,0,0.45)] inline-flex items-center justify-center font-display font-bold text-lg text-[#171717] shrink-0">H</span>
                        <div
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="leading-tight truncate"
                        >
                            <span class="font-display font-bold text-lg tracking-tight text-white">
                                Hu<span class="text-[#FFD900]">Hu</span>
                            </span>
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-[#FFD900]/80">Rider Hub</span>
                        </div>
                    </a>

                    {{-- Mobile Close Button --}}
                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        aria-label="Close rider sidebar"
                        class="lg:hidden p-1.5 rounded-xl text-white/70 hover:text-white hover:bg-white/10 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    {{-- Desktop Floating Collapse / Reopen Rail Button --}}
                    <button
                        type="button"
                        @click="toggleCollapse()"
                        :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#FFD900] hover:bg-[#FFE64D] text-[#171717] border-2 border-[#171717] shadow-md absolute -right-4 top-1/2 -translate-y-1/2 transition-transform duration-200 cursor-pointer z-20"
                    >
                        <svg
                            :class="sidebarCollapsed ? 'rotate-180' : ''"
                            class="w-4 h-4 transition-transform duration-300"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.8"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>
                </div>

                {{-- Rider Navigation --}}
                <nav
                    aria-label="Delivery Partner Navigation"
                    :class="sidebarCollapsed ? 'lg:px-2.5' : 'px-3'"
                    class="flex-1 px-3 py-5 space-y-5 overflow-y-auto overflow-x-hidden transition-all"
                >
                    <div class="space-y-1.5">
                        <div
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="px-3 text-[10px] font-bold uppercase tracking-widest text-white/40 mb-2"
                        >
                            Active Operations
                        </div>
                        <div
                            x-show="sidebarCollapsed"
                            x-cloak
                            class="hidden lg:block mx-auto w-6 border-t border-white/15 mb-2"
                            aria-hidden="true"
                        ></div>

                        <a
                            href="{{ $publicHomeUrl }}"
                            @click="sidebarOpen = false"
                            title="Home Page"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold text-white/80 hover:bg-white/10 hover:text-white transition-all"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Home Page</span>
                        </a>

                        <a
                            href="{{ $dashboardUrl }}"
                            @click="sidebarOpen = false"
                            title="Dashboard"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isDashboard ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Dashboard</span>
                        </a>

                        <a
                            href="{{ $trackingUrl }}"
                            @click="sidebarOpen = false"
                            title="Location Tracking"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : 'justify-between'"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isTracking ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <span class="inline-flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Location Tracking</span>
                            </span>
                            <span
                                :class="sidebarCollapsed ? 'lg:absolute lg:top-2 lg:right-2.5' : ''"
                                class="w-2 h-2 rounded-full shrink-0 {{ $availabilityStatus === 'available' ? 'bg-emerald-400' : 'bg-white/30' }}"
                                aria-hidden="true"
                            ></span>
                        </a>

                        <a
                            href="{{ $requestsUrl }}"
                            @click="sidebarOpen = false"
                            title="Available Requests"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : 'justify-between'"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isRequests ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <span class="inline-flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Available Requests</span>
                            </span>
                            <span
                                :class="sidebarCollapsed ? 'lg:absolute lg:top-2 lg:right-2.5' : ''"
                                class="relative flex h-2 w-2 shrink-0"
                                aria-hidden="true"
                            >
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-[#FF665F]"></span>
                            </span>
                        </a>

                        <a
                            href="{{ $deliveriesUrl }}"
                            @click="sidebarOpen = false"
                            title="My Deliveries"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isDeliveries ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">My Deliveries</span>
                        </a>
                    </div>

                    <div class="space-y-1.5">
                        <div
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="px-3 text-[10px] font-bold uppercase tracking-widest text-white/40 mb-2"
                        >
                            Account &amp; Performance
                        </div>
                        <div
                            x-show="sidebarCollapsed"
                            x-cloak
                            class="hidden lg:block mx-auto w-6 border-t border-white/15 mb-2"
                            aria-hidden="true"
                        ></div>

                        <a
                            href="{{ $earningsUrl }}"
                            @click="sidebarOpen = false"
                            title="Earnings"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isEarnings ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Earnings</span>
                        </a>

                        <a
                            href="{{ route('delivery.payout-accounts.index') }}"
                            @click="sidebarOpen = false"
                            title="Payout Accounts"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ request()->routeIs('delivery.payout-accounts.*') ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Payout Accounts</span>
                        </a>

                        <a
                            href="{{ $reviewsUrl }}"
                            @click="sidebarOpen = false"
                            title="Reviews"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isReviews ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Reviews</span>
                        </a>

                        <a
                            href="{{ $profileUrl }}"
                            @click="sidebarOpen = false"
                            title="Profile"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : 'justify-between'"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isProfile ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <span class="inline-flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Profile</span>
                            </span>
                            @if ($payoutIncomplete)
                                <span
                                    :class="sidebarCollapsed ? 'lg:absolute lg:top-2 lg:right-2.5' : ''"
                                    class="relative flex h-2.5 w-2.5 shrink-0"
                                    title="Payout information is incomplete"
                                    aria-label="Payout information is incomplete"
                                >
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#FF665F]"></span>
                                </span>
                            @endif
                        </a>

                        <a
                            href="{{ $notificationsUrl }}"
                            @click="sidebarOpen = false"
                            title="Notifications"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isNotifications ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Notifications</span>
                        </a>

                        <a
                            href="{{ $supportUrl }}"
                            @click="sidebarOpen = false"
                            title="Support"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="group relative flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold transition-all {{ $isSupport ? 'bg-[#FFD900] text-[#171717] shadow-[0_6px_18px_-4px_rgba(255,217,0,0.45)]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Support</span>
                        </a>
                    </div>
                </nav>

                {{-- Signed-in Rider Footer --}}
                @auth
                    <div
                        :class="sidebarCollapsed ? 'lg:flex-col lg:px-2.5 lg:py-3.5' : ''"
                        class="p-3.5 border-t border-white/10 bg-black/20 flex items-center justify-between gap-2.5 shrink-0 transition-all"
                    >
                        <div
                            :class="sidebarCollapsed ? 'lg:justify-center' : ''"
                            class="flex items-center gap-2.5 min-w-0"
                            title="{{ auth()->user()->name }} ({{ auth()->user()->email }})"
                        >
                            <span class="w-9 h-9 rounded-xl bg-white/10 border border-[#FFD900]/40 text-[#FFD900] font-display font-bold text-sm inline-flex items-center justify-center shrink-0 uppercase">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                                <div class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-white/55 truncate">{{ auth()->user()->email }}</div>
                            </div>
                        </div>

                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    title="Log Out"
                                    aria-label="Log Out"
                                    :class="sidebarCollapsed ? 'lg:w-9 lg:h-9 lg:px-0 lg:justify-center' : 'px-2.5 py-1.5'"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 hover:bg-[#FF665F] text-white text-xs font-bold transition-colors cursor-pointer"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Logout</span>
                                </button>
                            </form>
                        @endif
                    </div>
                @endauth
            </aside>

            {{-- Main Rider Content Area --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-[#ECE8DE] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            aria-label="Open rider sidebar"
                            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] hover:bg-[#FFFBE6] transition-colors"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        @isset($header)
                            <div class="min-w-0 truncate">
                                {{ $header }}
                            </div>
                        @else
                            <h1 class="font-display font-bold text-lg sm:text-xl text-[#171717] truncate">
                                {{ $title ?? 'Rider Hub' }}
                            </h1>
                        @endisset
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <x-order-sound-toggle />
                        @if ($verificationStatus)
                            <div class="hidden sm:inline-flex">
                                <x-delivery-status-badge :status="$verificationStatus" />
                            </div>
                        @endif
                        @if ($availabilityStatus)
                            <div class="hidden md:inline-flex">
                                <x-delivery-status-badge :status="$availabilityStatus" />
                            </div>
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#171717] px-3 py-1 text-xs font-extrabold text-[#FFD900]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900]" aria-hidden="true"></span>
                            <span>Rider</span>
                        </span>
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8 pb-28 md:pb-8 max-w-7xl w-full mx-auto">
                    {{ $slot }}
                </main>
                <footer class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pb-24 md:pb-6 pt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#777777]">
                    <span>&copy; {{ date('Y') }} HuHu Rider</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('cookie-policy') }}" class="hover:text-[#171717] underline underline-offset-2">Cookie Policy</a>
                        <button type="button" x-data @click="$store.cookieConsent.openSettings()" class="hover:text-[#171717] underline underline-offset-2 cursor-pointer">Cookie Settings</button>
                    </div>
                </footer>
            </div>

            {{-- Mobile Rider Bottom Navigation Bar --}}
            <div class="md:hidden fixed bottom-3 inset-x-3 z-40">
                <nav
                    aria-label="Rider Mobile Bottom Navigation"
                    class="max-w-md mx-auto bg-[#171717]/95 backdrop-blur-xl border border-white/15 shadow-[0_12px_32px_-6px_rgba(23,23,23,0.35)] rounded-full px-2 py-1.5 flex items-center justify-between gap-1"
                >
                    <a
                        href="{{ $dashboardUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isDashboard ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Home</span>
                    </a>

                    <a
                        href="{{ $trackingUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isTracking ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">GPS</span>
                    </a>

                    <a
                        href="{{ $requestsUrl }}"
                        class="relative flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isRequests ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Offers</span>
                        <span class="absolute top-1 right-3 w-1.5 h-1.5 rounded-full bg-[#FF665F]" aria-hidden="true"></span>
                    </a>

                    <a
                        href="{{ $deliveriesUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isDeliveries ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Trips</span>
                    </a>

                    <a
                        href="{{ $earningsUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isEarnings ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 10v-1"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Pay</span>
                    </a>
                </nav>
            </div>
        </div>

        @if ($verificationStatus === 'approved' && ! $isTracking)
            <div
                x-data="huhuRiderTracker({ isApproved: true, initialAvailability: @js($availabilityStatus) })"
                @beforeunload.window="cleanup()"
                @pagehide.window="cleanup()"
                class="hidden"
                aria-hidden="true"
            ></div>
        @endif

        <div
            x-data
            x-init="window.huhuOrderAlerts?.initRider({ partnerProfileId: @js($partnerProfile?->id) })"
            class="hidden"
            aria-hidden="true"
        ></div>
        <x-cookie-consent />
    </body>
</html>
