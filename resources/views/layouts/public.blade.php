<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'HuHu — Delicious Food, Delivered to Your Door!' }}</title>

        <!-- Favicon: HuHu Scooter Logo -->
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/huhu-favicon.svg') }}">

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
<<<<<<< HEAD
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased overflow-x-clip selection:bg-[#FFD900] selection:text-[#171717]">
        <div
            x-data="huhuAuthFlow({
                loginUrl: @js(Route::has('login') ? route('login') : '/login'),
                registerUrl: @js(Route::has('register') ? route('register') : '/register'),
                hasRegisterErrors: @js($errors->any()),
            })"
            @hashchange.window="syncStepFromHash()"
=======
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        @php
            $resolvedActiveNav = $activeNav ?? 'home';
            if ($resolvedActiveNav === 'home') {
                if (request()->routeIs('restaurants.*')) {
                    $resolvedActiveNav = 'restaurants';
                } elseif (request()->routeIs('about')) {
                    $resolvedActiveNav = 'about';
                } elseif (request()->routeIs('contact')) {
                    $resolvedActiveNav = 'contact';
                }
            }
        @endphp
        <div
            x-data="{
                mobileMenuOpen: false,
                moreMenuOpen: false,
                activeNav: @js($resolvedActiveNav),
                openRoleSelection() {
                    window.location.href = @js(Route::has('home') ? route('home') . '#choose-role' : '/#choose-role');
                },
            }"
            class="min-h-screen w-full bg-[#FFFDF8] text-[#171717] flex flex-col overflow-x-clip"
>>>>>>> 04ff9efe75feb20377ee063d686ba35dbd14f1f2
        >
            {{-- =========================================================
                 PUBLIC PAGE SHELL (Navbar + Page Slot + Footer + Mobile Navbar)
            ========================================================== --}}
            <div
                x-show="step === 'welcome'"
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-data="{
                    mobileMenuOpen: false,
                    moreMenuOpen: false,
                    activeNav: @js($activeNav ?? 'home'),
                }"
                class="min-h-screen w-full bg-[#FFFDF8] text-[#171717] flex flex-col overflow-x-clip"
            >
                {{-- Desktop Floating Top Pill Navigation --}}
                <x-navbar />

                {{-- Page Content --}}
                <main class="flex-1">
                    {{ $slot }}
                </main>

                {{-- Public Site Footer --}}
                <x-footer />

                {{-- Mobile Floating Bottom Pill Navigation --}}
                <x-mobile-navbar />
            </div>

            @guest
                {{-- STEP 1: CHOOSE YOUR ROLE (#choose-role) --}}
                <div
                    x-show="step === 'role'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                >
                    <x-role-selection-screen
                        :login-url="Route::has('login') ? route('login') : '#'"
                    />
                </div>

                {{-- STEP 2: PHONE NUMBER VERIFICATION (#phone-verification) --}}
                <div
                    x-show="step === 'phone'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                >
                    <x-phone-verification-screen />
                </div>

                {{-- STEP 3: OTP VERIFICATION (#otp-verification) --}}
                <div
                    x-show="step === 'otp'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                >
                    <x-otp-verification-screen />
                </div>

                {{-- STEP 4: CREATE ACCOUNT (#create-account) --}}
                <div
                    x-show="step === 'create-account'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                >
                    <x-create-account-screen />
                </div>
            @endguest
        </div>
    </body>
</html>
