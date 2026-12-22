<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-cookie-consent-meta />

        <title>{{ $title ?? 'HuHu Partner — Restaurant Portal' }}</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        @php
            $dashboardUrl = Route::has('restaurant.dashboard') ? route('restaurant.dashboard') : url('/restaurant/dashboard');
            $ordersUrl = Route::has('restaurant.pages.orders.index') ? route('restaurant.pages.orders.index') : url('/partner/orders');
            $menuUrl = Route::has('restaurant.pages.menu.index') ? route('restaurant.pages.menu.index') : url('/partner/menu');
            $branchesUrl = Route::has('restaurant.pages.branches.index') ? route('restaurant.pages.branches.index') : url('/partner/branches');
            $vouchersUrl = Route::has('restaurant.pages.vouchers.index') ? route('restaurant.pages.vouchers.index') : url('/partner/vouchers');
            $earningsUrl = Route::has('restaurant.pages.earnings.index') ? route('restaurant.pages.earnings.index') : url('/partner/earnings');
            $growthUrl = Route::has('restaurant.growth.overview') ? route('restaurant.growth.overview') : url('/restaurant/growth/overview');
            $coverageUrl = Route::has('restaurant.coverage.show') ? route('restaurant.coverage.show') : url('/restaurant/coverage');
            $reviewsUrl = Route::has('restaurant.pages.reviews.index') ? route('restaurant.pages.reviews.index') : url('/partner/reviews');
            $subscriptionsUrl = Route::has('restaurant.pages.subscriptions.index') ? route('restaurant.pages.subscriptions.index') : url('/partner/subscriptions');
            $profileUrl = Route::has('restaurant.pages.profile.show')
                ? route('restaurant.pages.profile.show')
                : (Route::has('profile.edit') ? route('profile.edit') : url('/profile'));

            $approvalStatus = auth()->user()?->restaurantProfile?->approval_status;

            $isDashboard = $activeNav === 'dashboard' || request()->routeIs('restaurant.dashboard', 'restaurant.pages.dashboard');
            $isOrders = $activeNav === 'orders' || request()->routeIs('restaurant.pages.orders.*');
            $isMenu = $activeNav === 'menu' || request()->routeIs('restaurant.pages.menu.*');
            $isBranches = $activeNav === 'branches' || request()->routeIs('restaurant.pages.branches.*');
            $isCoverage = $activeNav === 'coverage' || request()->routeIs('restaurant.coverage.*');
            $isVouchers = $activeNav === 'vouchers' || request()->routeIs('restaurant.pages.vouchers.*');
            $isGrowth = $activeNav === 'growth' || request()->routeIs('restaurant.growth.*');
            $isEarnings = $activeNav === 'earnings' || request()->routeIs('restaurant.pages.earnings.*');
            $isReviews = $activeNav === 'reviews' || request()->routeIs('restaurant.pages.reviews.*');
            $isSubscriptions = $activeNav === 'subscriptions' || request()->routeIs('restaurant.pages.subscriptions.*');
            $isProfile = $activeNav === 'profile' || request()->routeIs('restaurant.pages.profile.*', 'profile.*');
        @endphp

        <div
            x-data="{ sidebarOpen: false }"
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
                class="fixed inset-0 z-40 bg-[#171717]/55 backdrop-blur-xs lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Restaurant Partner Sidebar --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-50 w-64 bg-[#171717] text-white flex flex-col transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen lg:shrink-0"
            >
                {{-- Brand Header --}}
                <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
                    <a href="{{ $dashboardUrl }}" @click="sidebarOpen = false" class="inline-flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FFD900] inline-flex items-center justify-center font-display font-bold text-base text-[#171717]">H</span>
                        <div class="leading-tight">
                            <span class="font-display font-bold text-lg tracking-tight text-white">
                                Hu<span class="text-[#FFD900]">Hu</span>
                            </span>
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-[#FFD900]/80">Kitchen Partner</span>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        aria-label="Close restaurant sidebar"
                        class="lg:hidden p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Restaurant Navigation Links --}}
                <nav aria-label="Restaurant Navigation" class="flex-1 px-3 py-5 space-y-5 overflow-y-auto">
                    <div class="space-y-1">
                        <div class="px-3 text-[10px] font-bold uppercase tracking-widest text-white/40 mb-2">Kitchen Operations</div>

                        <a
                            href="{{ $dashboardUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isDashboard ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>

                        <a
                            href="{{ $ordersUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isOrders ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <span class="inline-flex items-center gap-3">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                <span>Live Orders</span>
                            </span>
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]" aria-hidden="true"></span>
                        </a>

                        <a
                            href="{{ $menuUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isMenu ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16M5 11a7 7 0 0114 0M6 15h12a2 2 0 01-2 2H8a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Menu Items</span>
                        </a>

                        <a
                            href="{{ $branchesUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isBranches ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Branches</span>
                        </a>

                        @if (Route::has('restaurant.coverage.show'))
                            <a
                                href="{{ $coverageUrl }}"
                                @click="sidebarOpen = false"
                                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isCoverage ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                </svg>
                                <span>Delivery Coverage</span>
                            </a>
                        @endif
                    </div>

                    <div class="space-y-1">
                        <div class="px-3 text-[10px] font-bold uppercase tracking-widest text-white/40 mb-2">Business &amp; Store</div>

                        @if (Route::has('restaurant.growth.overview'))
                            <a
                                href="{{ $growthUrl }}"
                                @click="sidebarOpen = false"
                                class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isGrowth ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                </svg>
                                <span>Business Growth</span>
                            </a>
                        @endif

                        <a
                            href="{{ $vouchersUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isVouchers ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5A2.25 2.25 0 016.75 5.25h10.5a2.25 2.25 0 012.25 2.25v1.125a2.25 2.25 0 000 4.5V16.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 16.5v-1.125a2.25 2.25 0 000-4.5V7.5zM9.75 8.25v1.5m0 2.25v1.5m0 2.25v1.5"/>
                            </svg>
                            <span>Branded Vouchers</span>
                        </a>

                        <a
                            href="{{ $earningsUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isEarnings ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Earnings</span>
                        </a>

                        <a
                            href="{{ route('restaurant.payout-accounts.index') }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ request()->routeIs('restaurant.payout-accounts.*') ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            <span>Payout Accounts</span>
                        </a>

                        <a
                            href="{{ $reviewsUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isReviews ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                            </svg>
                            <span>Reviews</span>
                        </a>

                        <a
                            href="{{ $subscriptionsUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isSubscriptions ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            <span>Subscriptions</span>
                        </a>

                        <a
                            href="{{ $profileUrl }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isProfile ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span>Store Profile</span>
                        </a>
                    </div>
                </nav>

                {{-- Signed-in Restaurant Footer --}}
                @auth
                    <div class="p-4 border-t border-white/10 flex items-center justify-between gap-2 shrink-0">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-white/55 truncate">{{ auth()->user()->email }}</div>
                        </div>

                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-[#FF665F] text-white text-xs font-bold transition-colors"
                                >
                                    Logout
                                </button>
                            </form>
                        @endif
                    </div>
                @endauth
            </aside>

            {{-- Main Restaurant Workspace --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-[#ECE8DE] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            aria-label="Open restaurant sidebar"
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
                                {{ $title ?? 'Restaurant Dashboard' }}
                            </h1>
                        @endisset
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <x-order-sound-toggle />
                        @if ($approvalStatus)
                            <div class="hidden sm:inline-flex">
                                <x-restaurant-status-badge :status="$approvalStatus" />
                            </div>
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3 py-1 text-xs font-extrabold text-[#171717]">
                            <span>Kitchen Partner</span>
                        </span>
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                    {{ $slot }}
                </main>
                <footer class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pb-6 pt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#777777]">
                    <span>&copy; {{ date('Y') }} HuHu Partner</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('cookie-policy') }}" class="hover:text-[#171717] underline underline-offset-2">Cookie Policy</a>
                        <button type="button" x-data @click="$store.cookieConsent.openSettings()" class="hover:text-[#171717] underline underline-offset-2 cursor-pointer">Cookie Settings</button>
                    </div>
                </footer>
            </div>
        </div>

        @php
            $restaurantProfileId = auth()->user()?->restaurantProfile?->id;
            $restaurantOrdersEndpoint = Route::has('restaurant.orders.index') ? route('restaurant.orders.index') : url('/restaurant/orders');
        @endphp
        <div
            x-data
            x-init="window.huhuOrderAlerts?.initRestaurant({ profileId: @js($restaurantProfileId), ordersUrl: @js($restaurantOrdersEndpoint) })"
            class="hidden"
            aria-hidden="true"
        ></div>
        <x-cookie-consent />
    </body>
</html>
