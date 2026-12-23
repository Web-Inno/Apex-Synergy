@props([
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
@endphp

<footer class="bg-[#171717] text-white pt-12 pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-white/10">
            {{-- Brand Column --}}
            <div class="sm:col-span-2 lg:col-span-1">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 focus:outline-none">
                    <span class="w-10 h-10 rounded-xl bg-[#FFD900] inline-flex items-center justify-center font-display font-bold text-lg text-[#171717]">H</span>
                    <span class="font-display font-bold text-2xl tracking-tight text-white">
                        Hu<span class="text-[#FFD900]">Hu</span>
                    </span>
                </a>
                <p class="mt-3 text-sm text-white/65 leading-relaxed max-w-xs">
                    Fast Delivery, Happy Moments! Your favorite local meals delivered right to your door.
                </p>
            </div>

            {{-- Explore --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Explore</h3>
                <ul class="space-y-2.5 text-sm text-white/75">
                    <li><a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a></li>
                    <li><a href="{{ route('restaurants.index') }}" class="hover:text-white transition-colors">Browse Restaurants</a></li>
                    <li><a href="{{ route('about') }}#how-it-works" class="hover:text-white transition-colors">How HuHu Works</a></li>
                    <li><a href="{{ route('home') }}#categories" class="hover:text-white transition-colors">Food Categories</a></li>
                </ul>
            </div>

            {{-- Company & Partners --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Company</h3>
                <ul class="space-y-2.5 text-sm text-white/75">
                    <li><a href="{{ route('about') }}" class="hover:text-white transition-colors">About Us</a></li>
                    <li><a href="{{ route('contact') }}#contact" class="hover:text-white transition-colors">Contact Us</a></li>
                    <li><a href="{{ route('home') }}#partners" class="hover:text-white transition-colors">Restaurant Partners</a></li>
                    <li><a href="{{ route('home') }}#partners" class="hover:text-white transition-colors">Delivery Partners</a></li>
                    <li><a href="{{ route('pages.index') }}" class="hover:text-white transition-colors">All Information &amp; Policies</a></li>
                </ul>
            </div>

            {{-- Account --}}
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Account</h3>
                <ul class="space-y-2.5 text-sm text-white/75">
                    @auth
                        <li><a href="{{ $dashboardUrl }}" class="hover:text-white transition-colors">Dashboard</a></li>
                        @if (Route::has('profile.edit'))
                            <li><a href="{{ route('profile.edit') }}" class="hover:text-white transition-colors">Profile Settings</a></li>
                        @endif
                    @else
                        @if (Route::has('login'))
                            <li><a href="{{ route('login') }}" class="hover:text-white transition-colors">Login</a></li>
                        @endif
                        <li>
                            @if ($inAuthFlow)
                                <button type="button" @click="openRoleSelection()" class="hover:text-white transition-colors">
                                    Sign Up
                                </button>
                            @else
                                <a href="{{ route('home') }}#choose-role" class="hover:text-white transition-colors">
                                    Sign Up
                                </a>
                            @endif
                        </li>
                        @if (Route::has('password.request'))
                            <li><a href="{{ route('password.request') }}" class="hover:text-white transition-colors">Forgot Password</a></li>
                        @endif
                    @endauth
                </ul>
            </div>
        </div>

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-white/55">
            <div class="flex flex-wrap items-center gap-3">
                <p>&copy; {{ date('Y') }} HuHu Food Delivery. All rights reserved.</p>
                <a href="{{ route('cookie-policy') }}" class="hover:text-white underline underline-offset-2">Cookie Policy</a>
                <button type="button" x-data @click="$store.cookieConsent.openSettings()" class="hover:text-white underline underline-offset-2 cursor-pointer">
                    Cookie Settings
                </button>
            </div>
            <p class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-[#FFD900]"></span>
                <span>Fast Delivery, Happy Moments!</span>
            </p>
        </div>
    </div>
</footer>
