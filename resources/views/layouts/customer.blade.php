<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-cookie-consent-meta />

        <title>{{ $title ?? 'HuHu — Order Your Favorite Meals' }}</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        @php
            $restaurantsUrl = Route::has('customer.restaurants.index')
                ? route('customer.restaurants.index')
                : (Route::has('restaurants.index') ? route('restaurants.index') : url('/restaurants'));
            $ordersUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
            $vouchersUrl = Route::has('customer.vouchers.index') ? route('customer.vouchers.index') : url('/customer/vouchers');
            $favouritesUrl = Route::has('customer.favourites.index') ? route('customer.favourites.index') : url('/customer/favourites');
            $cartUrl = Route::has('customer.cart.index') ? route('customer.cart.index') : url('/customer/cart');
            $addressesUrl = Route::has('customer.addresses.index') ? route('customer.addresses.index') : url('/customer/addresses');
            $reviewsUrl = Route::has('customer.reviews.index') ? route('customer.reviews.index') : url('/customer/reviews');
            $profileUrl = Route::has('customer.profile.show')
                ? route('customer.profile.show')
                : (Route::has('profile.edit') ? route('profile.edit') : url('/profile'));
            $dashboardUrl = Route::has('dashboard') ? route('dashboard') : url('/dashboard');
            $publicHomeUrl = Route::has('home') ? route('home') : url('/');
            $homeUrl = Route::has('customer.dashboard')
                ? route('customer.dashboard')
                : $dashboardUrl;

            $isRestaurants = $activeNav === 'restaurants' || request()->routeIs('customer.restaurants.*', 'restaurants.*');
            $isOrders = $activeNav === 'orders' || request()->routeIs('customer.orders.*');
            $isVouchers = $activeNav === 'vouchers' || request()->routeIs('customer.vouchers.*');
            $isFavourites = $activeNav === 'favourites' || request()->routeIs('customer.favourites.*');
            $isCart = $activeNav === 'cart' || request()->routeIs('customer.cart.*');
            $isAddresses = $activeNav === 'addresses' || request()->routeIs('customer.addresses.*', 'addresses.*');
            $isReviews = $activeNav === 'reviews' || request()->routeIs('customer.reviews.*', 'reviews.*');
            $isProfile = $activeNav === 'profile' || request()->routeIs('customer.profile.*', 'profile.*');
            $isDashboard = $activeNav === 'dashboard' || request()->routeIs('customer.dashboard', 'dashboard');
            $isAccount = $isAddresses || $isReviews || $isProfile || $isDashboard;

            $activeDropdownLabel = match (true) {
                $isAddresses => 'Saved Addresses',
                $isReviews => 'My Reviews',
                $isProfile => 'Account Profile',
                $isDashboard => 'Dashboard',
                default => null,
            };
        @endphp

        <div
            x-data="{ accountMenuOpen: false, mobileDrawerOpen: false }"
            class="min-h-screen w-full bg-[#FFFDF8] text-[#171717] flex flex-col overflow-x-clip"
        >
            {{-- =========================================================
                 DESKTOP FLOATING TOP PILL NAVIGATION (HIDDEN ON MOBILE)
            ========================================================== --}}
            <header class="hidden md:block sticky top-3 z-50 px-4 sm:px-6 lg:px-10 mt-3">
                <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
                    {{-- Separate Brand Pill --}}
                    <a
                        href="{{ $homeUrl }}"
                        class="inline-flex items-center gap-2.5 bg-white/80 backdrop-blur-md border border-[#FFD900]/55 shadow-huhu-soft rounded-full px-4 py-1.5 shrink-0 hover:bg-white transition-colors"
                    >
                        <x-huhu-logo size="sm" :show-tag="false" surface="white" />
                    </a>

                    {{-- Separate Customer Navigation Pill --}}
                    <nav
                        aria-label="Customer Navigation"
                        class="relative bg-white/80 backdrop-blur-md border border-[#FFD900]/50 shadow-huhu-soft rounded-full px-3 lg:px-4 py-1.5"
                    >
                        <div class="flex items-center gap-1.5 lg:gap-2">
                            <a
                                href="{{ $restaurantsUrl }}"
                                class="px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors {{ $isRestaurants ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                            >
                                Restaurants
                            </a>

                            <a
                                href="{{ $ordersUrl }}"
                                class="px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors {{ $isOrders ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                            >
                                Orders
                            </a>

                            <a
                                href="{{ $vouchersUrl }}"
                                class="px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors {{ $isVouchers ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                            >
                                Vouchers
                            </a>

                            <a
                                href="{{ $favouritesUrl }}"
                                class="hidden lg:inline-flex px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors {{ $isFavourites ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                            >
                                Favourites
                            </a>

                            <a
                                href="{{ route('customer.refunds.index') }}"
                                class="hidden lg:inline-flex px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors {{ request()->routeIs('customer.refunds.*') ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                            >
                                Refunds
                            </a>

                            {{-- Cart Action Pill --}}
                            <a
                                href="{{ $cartUrl }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-sm font-extrabold transition-all {{ $isCart ? 'bg-[#171717] text-[#FFD900] shadow-sm' : 'bg-[#FFFBE6] text-[#171717] border border-[#FFD900]/70 hover:bg-[#FFD900]' }}"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                <span>Cart</span>
                                @if (!is_null($cartCount) && $cartCount > 0)
                                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-[#FF665F] text-white text-[11px] font-extrabold">
                                        {{ $cartCount }}
                                    </span>
                                @endif
                            </a>

                            <span class="h-5 w-px bg-[#171717]/10 mx-0.5" aria-hidden="true"></span>

                            {{-- Account Dropdown --}}
                            <div class="relative" @click.outside="accountMenuOpen = false">
                                <button
                                    type="button"
                                    @click="accountMenuOpen = !accountMenuOpen"
                                    :aria-expanded="accountMenuOpen.toString()"
                                    aria-haspopup="true"
                                    class="inline-flex items-center gap-2 rounded-full text-sm font-bold pl-2 pr-3.5 py-1 shadow-sm transition-colors cursor-pointer {{ $isAccount ? 'bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] ring-1 ring-[#171717]/15' : 'bg-[#171717] hover:bg-[#2a2a2a] text-white' }}"
                                >
                                    <span class="w-7 h-7 rounded-full font-display font-bold text-xs inline-flex items-center justify-center uppercase {{ $isAccount ? 'bg-[#171717] text-[#FFD900]' : 'bg-[#FFD900] text-[#171717]' }}">
                                        {{ auth()->check() ? substr(auth()->user()->name, 0, 1) : 'C' }}
                                    </span>
                                    <span class="max-w-[130px] truncate">
                                        {{ $activeDropdownLabel ?? (auth()->check() ? auth()->user()->name : 'Account') }}
                                    </span>
                                    <svg :class="accountMenuOpen ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform duration-200 {{ $isAccount ? 'text-[#171717]' : 'text-[#FFD900]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                                    </svg>
                                </button>

                                <div
                                    x-show="accountMenuOpen"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                                    x-cloak
                                    role="menu"
                                    class="absolute right-0 mt-3 w-60 bg-white/95 backdrop-blur-md rounded-2xl shadow-huhu-card p-2 border border-[#FFD900]/50 space-y-0.5"
                                >
                                    @auth
                                        <div class="px-3 py-2 border-b border-[#ECE8DE] mb-1">
                                            <div class="text-xs font-extrabold text-[#171717] truncate">{{ auth()->user()->name }}</div>
                                            <div class="text-[11px] text-[#777777] truncate">{{ auth()->user()->email }}</div>
                                        </div>
                                    @endauth

                                    <a
                                        href="{{ $publicHomeUrl }}"
                                        role="menuitem"
                                        class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors"
                                    >
                                        <span>Home Page</span>
                                    </a>
                                    <a
                                        href="{{ $favouritesUrl }}"
                                        role="menuitem"
                                        @if ($isFavourites) aria-current="page" @endif
                                        class="lg:hidden flex items-center justify-between px-3 py-2 rounded-xl text-sm transition-colors {{ $isFavourites ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                                    >
                                        <span>Favourites</span>
                                        @if ($isFavourites)
                                            <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                    <a
                                        href="{{ $addressesUrl }}"
                                        role="menuitem"
                                        @if ($isAddresses) aria-current="page" @endif
                                        class="flex items-center justify-between px-3 py-2 rounded-xl text-sm transition-colors {{ $isAddresses ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                                    >
                                        <span>Saved Addresses</span>
                                        @if ($isAddresses)
                                            <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                    <a
                                        href="{{ $reviewsUrl }}"
                                        role="menuitem"
                                        @if ($isReviews) aria-current="page" @endif
                                        class="flex items-center justify-between px-3 py-2 rounded-xl text-sm transition-colors {{ $isReviews ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                                    >
                                        <span>My Reviews</span>
                                        @if ($isReviews)
                                            <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                    <a
                                        href="{{ $profileUrl }}"
                                        role="menuitem"
                                        @if ($isProfile) aria-current="page" @endif
                                        class="flex items-center justify-between px-3 py-2 rounded-xl text-sm transition-colors {{ $isProfile ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                                    >
                                        <span>Account Profile</span>
                                        @if ($isProfile)
                                            <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                    <a
                                        href="{{ $dashboardUrl }}"
                                        role="menuitem"
                                        @if ($isDashboard) aria-current="page" @endif
                                        class="flex items-center justify-between px-3 py-2 rounded-xl text-sm transition-colors {{ $isDashboard ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717]' }}"
                                    >
                                        <span>Customer Dashboard</span>
                                        @if ($isDashboard)
                                            <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                                        @endif
                                    </a>

                                    @auth
                                        @if (Route::has('logout'))
                                            <div class="my-1.5 border-t border-[#ECE8DE]"></div>
                                            <form method="POST" action="{{ route('logout') }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="w-full text-left px-3 py-2 rounded-xl text-sm font-bold text-[#FF665F] hover:bg-[#FFF2F1] transition-colors"
                                                >
                                                    Log Out
                                                </button>
                                            </form>
                                        @endif
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </nav>
                </div>
            </header>

            {{-- Optional Page Header Slot --}}
            @isset($header)
                <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-10 pt-5 sm:pt-7">
                    {{ $header }}
                </div>
            @endisset

            {{-- Main Customer Page Content --}}
            <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-10 py-6 sm:py-8">
                {{ $slot }}
            </main>

            {{-- Footer with bottom clearance for mobile bottom nav --}}
            <x-footer />

            {{-- =========================================================
                 MOBILE BOTTOM FLOATING PILL NAVIGATION (MOBILE ONLY)
            ========================================================== --}}
            <div class="md:hidden fixed bottom-3 inset-x-3 z-50" @click.outside="mobileDrawerOpen = false">
                <div class="relative max-w-md mx-auto">
                    {{-- Upward Account Drawer --}}
                    <div
                        x-show="mobileDrawerOpen"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                        x-cloak
                        class="absolute right-0 bottom-full mb-3 w-64 bg-white/95 backdrop-blur-xl border border-[#FFD900]/60 shadow-huhu-card rounded-3xl p-3 flex flex-col gap-1"
                    >
                        @auth
                            <div class="px-3 py-2 border-b border-[#ECE8DE] mb-1">
                                <div class="text-xs font-extrabold text-[#171717] truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-[#777777] truncate">{{ auth()->user()->email }}</div>
                            </div>
                        @endauth

                        <a
                            href="{{ $publicHomeUrl }}"
                            @click="mobileDrawerOpen = false"
                            class="flex items-center justify-between px-3.5 py-2 rounded-2xl text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] transition-colors"
                        >
                            <span>Home Page</span>
                        </a>
                        <a
                            href="{{ $addressesUrl }}"
                            @click="mobileDrawerOpen = false"
                            @if ($isAddresses) aria-current="page" @endif
                            class="flex items-center justify-between px-3.5 py-2 rounded-2xl text-sm transition-colors {{ $isAddresses ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6]' }}"
                        >
                            <span>Saved Addresses</span>
                            @if ($isAddresses)
                                <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                            @endif
                        </a>
                        <a
                            href="{{ $reviewsUrl }}"
                            @click="mobileDrawerOpen = false"
                            @if ($isReviews) aria-current="page" @endif
                            class="flex items-center justify-between px-3.5 py-2 rounded-2xl text-sm transition-colors {{ $isReviews ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6]' }}"
                        >
                            <span>My Reviews</span>
                            @if ($isReviews)
                                <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                            @endif
                        </a>
                        <a
                            href="{{ $profileUrl }}"
                            @click="mobileDrawerOpen = false"
                            @if ($isProfile) aria-current="page" @endif
                            class="flex items-center justify-between px-3.5 py-2 rounded-2xl text-sm transition-colors {{ $isProfile ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6]' }}"
                        >
                            <span>Profile Settings</span>
                            @if ($isProfile)
                                <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                            @endif
                        </a>
                        <a
                            href="{{ $dashboardUrl }}"
                            @click="mobileDrawerOpen = false"
                            @if ($isDashboard) aria-current="page" @endif
                            class="flex items-center justify-between px-3.5 py-2 rounded-2xl text-sm transition-colors {{ $isDashboard ? 'bg-[#FFD900] text-[#171717] font-bold shadow-sm' : 'font-semibold text-[#171717]/85 hover:bg-[#FFFBE6]' }}"
                        >
                            <span>Customer Dashboard</span>
                            @if ($isDashboard)
                                <span class="w-2 h-2 rounded-full bg-[#171717]" aria-hidden="true"></span>
                            @endif
                        </a>

                        @auth
                            @if (Route::has('logout'))
                                <div class="my-1 border-t border-[#ECE8DE]"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3.5 py-2 rounded-2xl text-sm font-bold text-[#FF665F] hover:bg-[#FFF2F1]">
                                        Log Out
                                    </button>
                                </form>
                            @endif
                        @endauth
                    </div>

                    {{-- Floating Bottom Tab Bar --}}
                    <nav
                        aria-label="Customer Mobile Navigation"
                        class="bg-white/90 backdrop-blur-xl border border-[#FFD900]/65 shadow-[0_12px_32px_-6px_rgba(23,23,23,0.22)] rounded-full px-2 py-1.5 flex items-center justify-between gap-1"
                    >
                        <a
                            href="{{ $restaurantsUrl }}"
                            class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isRestaurants ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]' }}"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16M5 11a7 7 0 0114 0M6 15h12a2 2 0 01-2 2H8a2 2 0 01-2-2z"/>
                            </svg>
                            <span class="text-[10px] font-bold leading-none">Explore</span>
                        </a>

                        <a
                            href="{{ $ordersUrl }}"
                            class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isOrders ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]' }}"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span class="text-[10px] font-bold leading-none">Orders</span>
                        </a>

                        <a
                            href="{{ $cartUrl }}"
                            class="relative flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isCart ? 'bg-[#171717] text-[#FFD900] shadow-sm' : 'bg-gradient-to-r from-[#FFE44D] via-[#FFD900] to-[#FFC400] text-[#171717] border border-[#171717]/10 shadow-sm' }}"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span class="text-[10px] font-extrabold leading-none">Cart</span>
                            @if (!is_null($cartCount) && $cartCount > 0)
                                <span class="absolute -top-1 right-2 min-w-[16px] h-4 px-1 rounded-full bg-[#FF665F] text-white text-[9px] font-extrabold inline-flex items-center justify-center border border-white">
                                    {{ $cartCount }}
                                </span>
                            @endif
                        </a>

                        <a
                            href="{{ $favouritesUrl }}"
                            class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isFavourites ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]' }}"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                            <span class="text-[10px] font-bold leading-none">Saved</span>
                        </a>

                        <button
                            type="button"
                            @click="mobileDrawerOpen = !mobileDrawerOpen"
                            :aria-expanded="mobileDrawerOpen.toString()"
                            aria-label="Open customer account menu"
                            class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isAccount ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]' }}"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span class="text-[10px] font-bold leading-none">Account</span>
                        </button>
                    </nav>
                </div>
            </div>
        </div>
        <footer class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-10 pb-24 md:pb-6 pt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#777777]">
            <span>&copy; {{ date('Y') }} HuHu</span>
            <div class="flex items-center gap-3">
                <a href="{{ route('cookie-policy') }}" class="hover:text-[#171717] underline underline-offset-2">Cookie Policy</a>
                <button type="button" x-data @click="$store.cookieConsent.openSettings()" class="hover:text-[#171717] underline underline-offset-2 cursor-pointer">Cookie Settings</button>
            </div>
        </footer>
        <x-cookie-consent />

        {{-- HuHu AI Customer Assistant Drawer --}}
        <x-ai-assistant-widget />
    </body>
</html>
