@php
    $dashboardUrl = url('/dashboard');
    if (auth()->check() && method_exists(auth()->user(), 'dashboardRoute')) {
        $dashboardRouteName = auth()->user()->dashboardRoute();
        if (Route::has($dashboardRouteName)) {
            $dashboardUrl = route($dashboardRouteName);
        }
    }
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
                            <a href="{{ route('home') }}#how-it-works" @click="moreMenuOpen = false" role="menuitem" class="block px-4 py-2 text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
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
                        <a
                            href="{{ $dashboardUrl }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-4 py-1.5 shadow-sm transition-all"
                        >
                            <span>Dashboard</span>
                        </a>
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