@php
    $dashboardUrl = url('/dashboard');
    if (auth()->check() && method_exists(auth()->user(), 'dashboardRoute')) {
        $dashboardRouteName = auth()->user()->dashboardRoute();
        if (Route::has($dashboardRouteName)) {
            $dashboardUrl = route($dashboardRouteName);
        }
    }
@endphp

<div
        class="md:hidden fixed bottom-3 inset-x-3 z-50"
        @click.outside="mobileMenuOpen = false"
    >
        <div class="relative max-w-md mx-auto">
            {{-- Upward-Opening Frosted Glass Drawer for Extra Links & Auth --}}
            <div
                x-show="mobileMenuOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                x-cloak
                class="absolute right-0 bottom-full mb-3 w-64 bg-white/95 backdrop-blur-xl border border-[#FFD900]/60 shadow-huhu-card rounded-3xl p-3 flex flex-col gap-1"
            >
                <div class="px-3 py-2 flex items-center justify-between border-b border-[#ECE8DE] mb-1">
                    <a href="{{ route('home') }}" @click="mobileMenuOpen = false">
                        <x-huhu-logo size="sm" :show-tag="false" surface="white" />
                    </a>
                </div>

                <a href="{{ route('about') }}#how-it-works" @click="mobileMenuOpen = false; activeNav = 'about'" class="px-3.5 py-2 rounded-2xl text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                    How HuHu Works
                </a>
                <a href="{{ route('home') }}#categories" @click="mobileMenuOpen = false" class="px-3.5 py-2 rounded-2xl text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                    Food Categories
                </a>
                <a href="{{ route('home') }}#partners" @click="mobileMenuOpen = false" class="px-3.5 py-2 rounded-2xl text-sm font-semibold text-[#171717]/85 hover:bg-[#FFFBE6] hover:text-[#171717] transition-colors">
                    Become a Partner
                </a>

                <div class="my-1.5 border-t border-[#ECE8DE]"></div>

                <div class="flex items-center gap-2 pt-0.5">
                    @auth
                        <a
                            href="{{ $dashboardUrl }}"
                            @click="mobileMenuOpen = false"
                            class="w-full inline-flex items-center justify-center rounded-full bg-[#171717] text-[#FFD900] font-bold text-xs py-2.5 px-4 shadow-sm"
                        >
                            Go to Dashboard
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a
                                href="{{ route('login') }}"
                                @click="mobileMenuOpen = false"
                                class="flex-1 inline-flex items-center justify-center rounded-full bg-[#FFFDF8] border border-[#E6E2D8] text-[#171717] font-bold text-xs py-2.5 px-3"
                            >
                                Login
                            </a>
                        @endif
                        <button
                            type="button"
                            @click="mobileMenuOpen = false; openRoleSelection()"
                            class="flex-1 inline-flex items-center justify-center rounded-full bg-gradient-to-r from-[#FFE44D] via-[#FFD900] to-[#FFC400] text-[#171717] font-extrabold text-xs py-2.5 px-3 border border-[#171717]/10 shadow-sm"
                        >
                            Sign Up
                        </button>
                    @endauth
                </div>
            </div>

            {{-- Floating Rounded Glass Bottom Navigation Pill --}}
            <nav
                aria-label="Mobile Bottom Navigation"
                class="bg-white/85 backdrop-blur-xl border border-[#FFD900]/65 shadow-[0_12px_32px_-6px_rgba(23,23,23,0.22)] rounded-full px-2 py-1.5 flex items-center justify-between gap-1"
            >
                <a
                    href="{{ route('home') }}"
                    @click="activeNav = 'home'; mobileMenuOpen = false"
                    :class="activeNav === 'home' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]'"
                    class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z"/>
                    </svg>
                    <span class="text-[10px] font-bold leading-none">Home</span>
                </a>

                <a
                    href="{{ route('restaurants.index') }}"
                    @click="activeNav = 'restaurants'; mobileMenuOpen = false"
                    :class="activeNav === 'restaurants' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]'"
                    class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16M5 11a7 7 0 0114 0M6 15h12a2 2 0 01-2 2H8a2 2 0 01-2-2z"/>
                    </svg>
                    <span class="text-[10px] font-bold leading-none">Restaurants</span>
                </a>

                <a
                    href="{{ route('about') }}"
                    @click="activeNav = 'about'; mobileMenuOpen = false"
                    :class="activeNav === 'about' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]'"
                    class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-[10px] font-bold leading-none">About</span>
                </a>

                <a
                    href="{{ route('contact') }}#contact"
                    @click="activeNav = 'contact'; mobileMenuOpen = false"
                    :class="activeNav === 'contact' ? 'bg-[#FFD900] text-[#171717] shadow-sm' : 'text-[#171717]/75 hover:bg-[#FFFBE6]'"
                    class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    <span class="text-[10px] font-bold leading-none">Contact</span>
                </a>

                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-label="Open more navigation options"
                    class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full bg-gradient-to-r from-[#FFE44D] via-[#FFD900] to-[#FFC400] text-[#171717] border border-[#171717]/10 shadow-sm transition-all"
                >
                    <svg x-show="!mobileMenuOpen" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <span class="text-[10px] font-extrabold leading-none">More</span>
                </button>
            </nav>
        </div>
</div>
