@props([
    'active' => '',
    'inAuthFlow' => false,
])

@php
    $dashboardUrl = url('/dashboard');
    if (auth()->check() && method_exists(auth()->user(), 'dashboardRoute')) {
        $dashboardRouteName = auth()->user()->dashboardRoute();
        if (Route::has($dashboardRouteName)) {
            $dashboardUrl = route($dashboardRouteName);
        }
    }

    $navItems = [
        ['key' => 'home', 'label' => 'Home', 'href' => route('home')],
        ['key' => 'restaurants', 'label' => 'Restaurants', 'href' => route('restaurants.index')],
        ['key' => 'about', 'label' => 'About Us', 'href' => route('about')],
        ['key' => 'contact', 'label' => 'Contact', 'href' => route('contact') . '#contact'],
    ];
@endphp

<header
    x-data="{ mobileMenuOpen: false }"
    class="sticky top-0 z-40 w-full bg-[#FFFDF8]/95 backdrop-blur-md border-b border-[#171717]/[0.06]"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 h-16 sm:h-20 flex items-center justify-between gap-4">
        {{-- HuHu Logo --}}
        <a
            href="{{ route('home') }}"
            class="inline-flex shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900] rounded-2xl"
        >
            <x-huhu-logo size="sm" :show-tag="true" surface="white" />
        </a>

        {{-- Desktop Navigation Links --}}
        <nav aria-label="Primary Navigation" class="hidden lg:flex items-center gap-7 text-sm font-semibold">
            @foreach ($navItems as $item)
                @php $isActive = $active === $item['key']; @endphp
                <a
                    href="{{ $item['href'] }}"
                    @if ($isActive) aria-current="page" @endif
                    class="{{ $isActive
                        ? 'text-[#171717] relative after:content-[\'\'] after:absolute after:-bottom-1.5 after:left-0 after:right-0 after:h-0.5 after:rounded-full after:bg-[#FF665F]'
                        : 'text-[#171717]/75 hover:text-[#171717]' }} transition-colors"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Desktop Auth Buttons --}}
        <div class="hidden lg:flex items-center gap-3 shrink-0">
            @auth
                <a
                    href="{{ $dashboardUrl }}"
                    class="inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-2.5 shadow-huhu-btn transition-all"
                >
                    <span>Dashboard</span>
                </a>
            @else
                @if (Route::has('login'))
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center rounded-full bg-white hover:bg-[#FFFBE6] text-[#171717] font-bold text-sm px-5 py-2.5 border border-[#E6E2D8] hover:border-[#FFD900] transition-all"
                    >
                        Login
                    </a>
                @endif
                @if ($inAuthFlow)
                    <button
                        type="button"
                        @click="openRoleSelection()"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] hover:bg-[#FFC400] active:scale-[0.99] text-[#171717] font-bold text-sm px-6 py-2.5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#171717]"
                    >
                        <span>Sign Up</span>
                    </button>
                @else
                    <a
                        href="{{ route('home') }}#choose-role"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] hover:bg-[#FFC400] active:scale-[0.99] text-[#171717] font-bold text-sm px-6 py-2.5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#171717]"
                    >
                        <span>Sign Up</span>
                    </a>
                @endif
            @endauth
        </div>

        {{-- Mobile Menu Toggle --}}
        <div class="flex lg:hidden items-center gap-2">
            @guest
                @if (Route::has('login'))
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center rounded-full bg-white text-[#171717] font-bold text-xs px-3.5 py-2 border border-[#E6E2D8]"
                    >
                        Login
                    </a>
                @endif
            @endguest
            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen.toString()"
                aria-label="Toggle navigation menu"
                class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white border border-[#E6E2D8] text-[#171717] hover:bg-[#FFFBE6] transition-colors focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
            >
                <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile Dropdown Menu --}}
    <div
        x-show="mobileMenuOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-cloak
        class="lg:hidden bg-white border-t border-[#ECE8DE] shadow-lg px-5 py-5 space-y-4"
    >
        <nav aria-label="Mobile Navigation" class="flex flex-col space-y-2 text-sm font-bold text-[#171717]">
            @foreach ($navItems as $item)
                @php $isActive = $active === $item['key']; @endphp
                <a
                    href="{{ $item['href'] }}"
                    @click="mobileMenuOpen = false"
                    @if ($isActive) aria-current="page" @endif
                    class="py-2 px-3 rounded-xl {{ $isActive ? 'bg-[#FFFBE6] text-[#171717] border border-[#FFD900]' : 'hover:text-[#FF665F]' }} transition-colors"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="pt-3 border-t border-[#ECE8DE] flex flex-col sm:flex-row gap-2.5">
            @auth
                <a
                    href="{{ $dashboardUrl }}"
                    class="w-full inline-flex items-center justify-center rounded-2xl bg-[#171717] text-white font-bold text-sm py-3 px-5"
                >
                    Go to Dashboard
                </a>
            @else
                @if (Route::has('login'))
                    <a
                        href="{{ route('login') }}"
                        class="w-full inline-flex items-center justify-center rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-[#171717] font-bold text-sm py-3 px-5"
                    >
                        Login
                    </a>
                @endif
                @if ($inAuthFlow)
                    <button
                        type="button"
                        @click="mobileMenuOpen = false; openRoleSelection()"
                        class="w-full inline-flex items-center justify-center rounded-2xl bg-[#171717] text-white font-bold text-sm py-3 px-5 shadow-huhu-btn"
                    >
                        Sign Up
                    </button>
                @else
                    <a
                        href="{{ route('home') }}#choose-role"
                        class="w-full inline-flex items-center justify-center rounded-2xl bg-[#171717] text-white font-bold text-sm py-3 px-5 shadow-huhu-btn"
                    >
                        Sign Up
                    </a>
                @endif
            @endauth
        </div>
    </div>
</header>
