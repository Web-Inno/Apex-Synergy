@php
    $user = auth()->user();
    $dashboardRouteName = method_exists($user, 'dashboardRoute') ? $user->dashboardRoute() : 'dashboard';
    $dashboardUrl = Route::has($dashboardRouteName) ? route($dashboardRouteName) : url('/');
    $roleLabel = $user?->role?->name ?? 'Account';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-cookie-consent-meta />

        <title>Account Settings — HuHu</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('images/huhu-favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        <div class="min-h-screen flex flex-col">
            {{-- Top Navigation --}}
            <header class="sticky top-0 z-30 border-b border-[#ECE8DE] bg-[#FFFDF8]/95 backdrop-blur-md">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
                            <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#FFD900] font-display font-bold text-lg text-[#171717] shadow-sm">
                                H
                            </span>
                            <span class="font-display font-bold text-xl tracking-tight text-[#171717]">HuHu</span>
                        </a>
                        <span class="hidden sm:inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900]/70 px-3 py-0.5 text-[11px] font-extrabold text-[#171717]">
                            {{ $roleLabel }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <a
                            href="{{ $dashboardUrl }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-[#DCD6C8] bg-white hover:bg-[#FFFBE6] px-3.5 py-2 text-xs font-bold text-[#171717] transition-colors"
                        >
                            <span>&larr; Back to Dashboard</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center rounded-xl bg-[#171717] hover:bg-[#2a2a2a] px-3.5 py-2 text-xs font-bold text-[#FFD900] transition-colors"
                            >
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- Main Content --}}
            <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-6">
                {{-- Hero Summary Card --}}
                <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#1D1D1D] via-[#171717] to-[#111111] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.85),0_20px_40px_-16px_rgba(23,23,23,0.35)]">
                    <div class="pointer-events-none absolute -top-20 -right-12 w-60 h-60 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
                    <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="h-14 w-14 rounded-2xl bg-[#FFD900] text-[#171717] font-display font-bold text-2xl flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-0.5 text-[11px] font-bold text-[#FFD900] mb-1">
                                    Account &amp; Security
                                </div>
                                <h1 class="font-display font-bold text-2xl sm:text-3xl text-white">{{ $user->name }}</h1>
                                <p class="text-xs sm:text-sm text-white/75">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 border border-white/15 px-3 py-1.5 font-semibold text-white">
                                <span class="h-2 w-2 rounded-full {{ $user->phone_verified_at ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                                {{ $user->phone_verified_at ? 'Phone Verified' : 'Phone Unverified' }}
                            </span>
                        </div>
                    </div>
                </section>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                    <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 shadow-sm">
                        @include('profile.partials.update-profile-information-form')
                    </div>

                    <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 shadow-sm">
                        @include('profile.partials.verify-phone-form')
                    </div>

                    <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 shadow-sm">
                        @include('profile.partials.update-password-form')
                    </div>

                    <div class="rounded-[28px] bg-[#FFF8F7] border border-[#FF665F]/35 p-6 sm:p-7 shadow-sm">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </main>

            <footer class="border-t border-[#ECE8DE] bg-white/70 py-5 text-center text-xs text-[#777777]">
                <div class="max-w-5xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <span>&copy; {{ date('Y') }} HuHu Food Delivery</span>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('cookie-policy') }}" class="hover:text-[#171717] underline">Cookie Policy</a>
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-cookie-settings'))" class="hover:text-[#171717] underline">Cookie Settings</button>
                    </div>
                </div>
            </footer>
        </div>

        <x-cookie-consent />
    </body>
</html>
