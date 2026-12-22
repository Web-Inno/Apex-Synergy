@php
    $dashboardUrl = url('/dashboard');
    if (auth()->check() && method_exists(auth()->user(), 'dashboardRoute')) {
        $dashboardRouteName = auth()->user()->dashboardRoute();
        if (Route::has($dashboardRouteName)) {
            $dashboardUrl = route($dashboardRouteName);
        }
    }
    $isCustomer = auth()->check() && auth()->user()->hasRole('customer');
    $isRider = auth()->check() && auth()->user()->hasRole('delivery_partner');
    $ordersUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : url('/customer/orders');
    $cartUrl = Route::has('customer.cart.index') ? route('customer.cart.index') : url('/customer/cart');
    $riderRequestsUrl = Route::has('delivery.requests.index') ? route('delivery.requests.index') : url('/delivery/requests');
    $riderDeliveriesUrl = Route::has('delivery.deliveries.index') ? route('delivery.deliveries.index') : url('/delivery/deliveries');
    $riderEarningsUrl = Route::has('delivery.earnings') ? route('delivery.earnings') : url('/delivery/earnings');
@endphp

<header class="hidden md:block sticky top-3 z-50 px-4 sm:px-6 lg:px-10 mt-3">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            {{-- Separate Rounded Brand / Logo Pill --}}
            <a
                href="{{ route('home') }}"
                @click="activeNav = 'home'"
                class="inline-flex items-center gap-2.5 bg-white/75 backdrop-blur-md border border-[#FFD900]/55 shadow-huhu-soft rounded-full px-4 py-1.5 shrink-0 hover:bg-white/95 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
            >
                <x-huhu-logo size="sm" :show-tag="false" surface="white" />
            </a>

            {{-- Separate Rounded Navigation Bar Pill --}}
            <nav
                aria-label="Primary Navigation"
                class="relative bg-white/75 backdrop-blur-md border border-[#FFD900]/50 shadow-huhu-soft rounded-full px-3 lg:px-4 py-1.5"
            >
                <div class="flex items-center justify-end gap-1.5 lg:gap-2">
                    <a
                        href="{{ route('home') }}"
                        @click="activeNav = 'home'"
                        :class="activeNav === 'home' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]'"
                        class="px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors"
                    >
                        Home
                    </a>
                    <a
                        href="{{ route('restaurants.index') }}"
                        @click="activeNav = 'restaurants'"
                        :class="activeNav === 'restaurants' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]'"
                        class="px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors"
                    >
                        Restaurants
                    </a>
                    <a
                        href="{{ route('about') }}"
                        @click="activeNav = 'about'"
                        :class="activeNav === 'about' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]'"
                        class="hidden lg:inline-flex px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors"
                    >
                        About Us
                    </a>
                    <a
                        href="{{ route('contact') }}#contact"
                        @click="activeNav = 'contact'"
                        :class="activeNav === 'contact' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/80 hover:bg-[#FFFBE6] hover:text-[#171717]'"
                        class="hidden lg:inline-flex px-3.5 py-1.5 rounded-full text-sm font-bold transition-colors"
                    >
                        Contact
                    </a>

                    {{-- Theme-Matched "More" Dropdown Pill --}}
                    <div class="relative" @click.outside="moreMenuOpen = false">
                        <button
                            type="button"
                            @click="moreMenuOpen = !moreMenuOpen"
                            :aria-expanded="moreMenuOpen.toString()"
                            aria-haspopup="true"
                            class="flex items-center justify-center bg-gradient-to-r from-[#FFE44D] via-[#FFD900] to-[#FFC400] hover:brightness-95 text-[#171717] text-sm font-extrabold px-4 py-1.5 rounded-full gap-1.5 shadow-sm border border-[#171717]/10 cursor-pointer transition-all"
                        >
                            <span>More</span>
                            <svg
                                :class="moreMenuOpen ? 'rotate-180' : ''"
                                class="w-4 h-4 transition-transform duration-200"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2.5"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div
                            x-show="moreMenuOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                            x-cloak
                            role="menu"
                            class="absolute right-0 mt-3 w-52 bg-white/95 backdrop-blur-md rounded-2xl shadow-huhu-card py-2 border border-[#FFD900]/50"
                        >
                            <a href="{{ route('about') }}#how-it-works" @click="moreMenuOpen = false; activeNav = 'about'" role="menuitem" class="block px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                                How HuHu Works
                            </a>
                            <a href="{{ route('home') }}#categories" @click="moreMenuOpen = false" role="menuitem" class="block px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                                Food Categories
                            </a>
                            <a href="{{ route('home') }}#partners" @click="moreMenuOpen = false" role="menuitem" class="block px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                                Become a Partner
                            </a>
                            <a href="{{ route('about') }}" @click="moreMenuOpen = false; activeNav = 'about'" role="menuitem" class="lg:hidden block px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                                About Us
                            </a>
                            <a href="{{ route('contact') }}#contact" @click="moreMenuOpen = false; activeNav = 'contact'" role="menuitem" class="lg:hidden block px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                                Contact
                            </a>
                        </div>
                    </div>

                    <span class="h-5 w-px bg-[#171717]/10 mx-0.5" aria-hidden="true"></span>

                    {{-- Auth Actions --}}
                    @auth
                        <div class="relative" x-data="{ profileMenuOpen: false }" @click.outside="profileMenuOpen = false">
                            <button
                                type="button"
                                @click="profileMenuOpen = !profileMenuOpen"
                                :aria-expanded="profileMenuOpen.toString()"
                                aria-haspopup="true"
                                aria-label="Open profile menu"
                                class="relative inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] border-2 border-[#FFD900]/70 shadow-sm cursor-pointer transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-[#FF665F] border-2 border-white"></span>
                            </button>

                            <div
                                x-show="profileMenuOpen"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                                x-cloak
                                role="menu"
                                class="absolute right-0 mt-3 w-56 bg-white/95 backdrop-blur-md rounded-2xl shadow-huhu-card py-2 border border-[#FFD900]/55"
                            >
                                <div class="px-4 py-2 border-b border-[#ECE8DE] mb-1">
                                    <div class="text-xs font-extrabold text-[#171717] truncate">{{ auth()->user()->name }}</div>
                                    <div class="text-[11px] font-medium text-[#777777] truncate">{{ auth()->user()->email }}</div>
                                </div>

                                <a
                                    href="{{ $dashboardUrl }}"
                                    @click="profileMenuOpen = false"
                                    role="menuitem"
                                    class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors"
                                >
                                    <span class="w-7 h-7 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 inline-flex items-center justify-center text-[#171717] shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                        </svg>
                                    </span>
                                    <span>Dashboard</span>
                                </a>

                                @if ($isCustomer)
                                    <a
                                        href="{{ $ordersUrl }}"
                                        @click="profileMenuOpen = false"
                                        role="menuitem"
                                        class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors"
                                    >
                                        <span class="w-7 h-7 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 inline-flex items-center justify-center text-[#171717] shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                            </svg>
                                        </span>
                                        <span>Order History</span>
                                    </a>

                                    <a
                                        href="{{ $cartUrl }}"
                                        @click="profileMenuOpen = false"
                                        role="menuitem"
                                        class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors"
                                    >
                                        <span class="w-7 h-7 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 inline-flex items-center justify-center text-[#171717] shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                            </svg>
                                        </span>
                                        <span>Carts</span>
                                    </a>
                                @elseif ($isRider)
                                    <a
                                        href="{{ $riderRequestsUrl }}"
                                        @click="profileMenuOpen = false"
                                        role="menuitem"
                                        class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors"
                                    >
                                        <span class="w-7 h-7 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 inline-flex items-center justify-center text-[#171717] shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                            </svg>
                                        </span>
                                        <span>Delivery Requests</span>
                                    </a>

                                    <a
                                        href="{{ $riderDeliveriesUrl }}"
                                        @click="profileMenuOpen = false"
                                        role="menuitem"
                                        class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors"
                                    >
                                        <span class="w-7 h-7 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 inline-flex items-center justify-center text-[#171717] shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                                            </svg>
                                        </span>
                                        <span>My Deliveries</span>
                                    </a>

                                    <a
                                        href="{{ $riderEarningsUrl }}"
                                        @click="profileMenuOpen = false"
                                        role="menuitem"
                                        class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors"
                                    >
                                        <span class="w-7 h-7 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 inline-flex items-center justify-center text-[#171717] shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </span>
                                        <span>Earnings</span>
                                    </a>
                                @endif

                                @if (Route::has('logout'))
                                    <div class="my-1.5 border-t border-[#ECE8DE]"></div>
                                    <form method="POST" action="{{ route('logout') }}" class="px-2">
                                        @csrf
                                        <button
                                            type="submit"
                                            role="menuitem"
                                            class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-sm font-bold text-[#FF665F] hover:bg-[#FFF2F1] transition-colors cursor-pointer"
                                        >
                                            <span class="w-7 h-7 rounded-xl bg-[#FFF2F1] border border-[#FF665F]/30 inline-flex items-center justify-center text-[#FF665F] shrink-0">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                                </svg>
                                            </span>
                                            <span>Log Out</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @else
                        @if (Route::has('login'))
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center rounded-full bg-[#FFFDF8] hover:bg-[#FFFBE6] text-[#171717] font-bold text-sm px-4 py-1.5 border border-[#E6E2D8] hover:border-[#FFD900] transition-all"
                            >
                                Login
                            </a>
                        @endif
                        <button
                            type="button"
                            @click="openRoleSelection()"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-[#FFD900] font-bold text-sm px-4 py-1.5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
                        >
                            <span>Sign Up</span>
                        </button>
                    @endauth
                </div>
            </nav>
        </div>
    </header>