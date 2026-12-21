<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'HuHu — Delicious Food, Delivered to Your Door!' }}</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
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
    </body>
</html>
