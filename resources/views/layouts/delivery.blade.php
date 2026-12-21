<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'HuHu Rider — Delivery Partner Hub' }}</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        @php
            $dashboardUrl = Route::has('delivery.dashboard') ? route('delivery.dashboard') : url('/delivery/dashboard');
            $requestsUrl = Route::has('delivery.requests.index') ? route('delivery.requests.index') : url('/delivery/requests');
            $deliveriesUrl = Route::has('delivery.deliveries.index') ? route('delivery.deliveries.index') : url('/delivery/deliveries');
            $earningsUrl = Route::has('delivery.earnings.index') ? route('delivery.earnings.index') : url('/delivery/earnings');
            $profileUrl = Route::has('delivery.profile.show')
                ? route('delivery.profile.show')
                : (Route::has('profile.edit') ? route('profile.edit') : url('/profile'));

            $isDashboard = $activeNav === 'dashboard' || request()->routeIs('delivery.dashboard');
            $isRequests = $activeNav === 'requests' || request()->routeIs('delivery.requests.*');
            $isDeliveries = $activeNav === 'deliveries' || request()->routeIs('delivery.deliveries.*');
            $isEarnings = $activeNav === 'earnings' || request()->routeIs('delivery.earnings.*');
            $isProfile = $activeNav === 'profile' || request()->routeIs('delivery.profile.*', 'profile.*');

            $verificationStatus = auth()->user()?->deliveryPartnerProfile?->verification_status;
            $statusBadgeClass = match ($verificationStatus) {
                'verified', 'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'rejected' => 'bg-red-50 text-red-700 border-red-200',
                default => 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]',
            };
        @endphp

        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-[#FFFDF8]">
            {{-- Mobile Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-[#171717]/50 backdrop-blur-xs lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Desktop & Drawer Rider Sidebar --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-50 w-64 bg-[#171717] text-white flex flex-col transition-transform duration-200 ease-out lg:static lg:shrink-0"
            >
                {{-- Brand Header --}}
                <div class="h-16 px-5 flex items-center justify-between border-b border-white/10">
                    <a href="{{ $dashboardUrl }}" class="inline-flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FFD900] inline-flex items-center justify-center font-display font-bold text-base text-[#171717]">H</span>
                        <div class="leading-tight">
                            <span class="font-display font-bold text-lg tracking-tight text-white">
                                Hu<span class="text-[#FFD900]">Hu</span>
                            </span>
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-[#FFD900]/80">Rider Hub</span>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        aria-label="Close rider sidebar"
                        class="lg:hidden p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Rider Navigation --}}
                <nav aria-label="Delivery Partner Navigation" class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto">
                    <a
                        href="{{ $dashboardUrl }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isDashboard ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a
                        href="{{ $requestsUrl }}"
                        class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isRequests ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                    >
                        <span class="inline-flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>New Requests</span>
                        </span>
                        <span class="relative flex h-2 w-2" aria-hidden="true">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#FF665F]"></span>
                        </span>
                    </a>

                    <a
                        href="{{ $deliveriesUrl }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isDeliveries ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                        </svg>
                        <span>My Deliveries</span>
                    </a>

                    <a
                        href="{{ $earningsUrl }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isEarnings ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Earnings</span>
                    </a>

                    <a
                        href="{{ $profileUrl }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isProfile ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Rider Profile</span>
                    </a>
                </nav>

                {{-- Signed-in Rider Footer --}}
                @auth
                    <div class="p-4 border-t border-white/10 flex items-center justify-between gap-2">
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

            {{-- Main Rider Content Area --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-[#ECE8DE] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            aria-label="Open rider sidebar"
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
                                {{ $title ?? 'Rider Hub' }}
                            </h1>
                        @endisset
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($verificationStatus)
                            <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold capitalize {{ $statusBadgeClass }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                <span>{{ str_replace('_', ' ', $verificationStatus) }}</span>
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#171717] px-3 py-1 text-xs font-extrabold text-[#FFD900]">
                            <span class="w-2 h-2 rounded-full bg-[#FFD900]"></span>
                            <span>Rider</span>
                        </span>
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8 pb-28 md:pb-8">
                    {{ $slot }}
                </main>
            </div>

            {{-- Mobile Rider Bottom Navigation Bar (one-thumb access on the road) --}}
            <div class="md:hidden fixed bottom-3 inset-x-3 z-40">
                <nav
                    aria-label="Rider Mobile Bottom Navigation"
                    class="max-w-md mx-auto bg-[#171717]/95 backdrop-blur-xl border border-white/15 shadow-[0_12px_32px_-6px_rgba(23,23,23,0.35)] rounded-full px-2 py-1.5 flex items-center justify-between gap-1"
                >
                    <a
                        href="{{ $dashboardUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isDashboard ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Home</span>
                    </a>

                    <a
                        href="{{ $requestsUrl }}"
                        class="relative flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isRequests ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Requests</span>
                        <span class="absolute top-1 right-3 w-1.5 h-1.5 rounded-full bg-[#FF665F]" aria-hidden="true"></span>
                    </a>

                    <a
                        href="{{ $deliveriesUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isDeliveries ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Trips</span>
                    </a>

                    <a
                        href="{{ $earningsUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isEarnings ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 10v-1"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Earnings</span>
                    </a>

                    <a
                        href="{{ $profileUrl }}"
                        class="flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-full transition-all {{ $isProfile ? 'bg-[#FFD900] text-[#171717]' : 'text-white/75 hover:text-white' }}"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-none">Profile</span>
                    </a>
                </nav>
            </div>
        </div>
    </body>
</html>
