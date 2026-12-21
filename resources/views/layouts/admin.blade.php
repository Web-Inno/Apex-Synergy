<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'HuHu Admin — Management Panel' }}</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-[#FFFDF8]">
            {{-- Mobile Sidebar Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-[#171717]/50 backdrop-blur-xs lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Admin Sidebar --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-50 w-64 bg-[#171717] text-white flex flex-col transition-transform duration-200 ease-out lg:static lg:shrink-0"
            >
                <div class="h-16 px-5 flex items-center justify-between border-b border-white/10">
                    <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin/dashboard') }}" class="inline-flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FFD900] inline-flex items-center justify-center font-display font-bold text-base text-[#171717]">H</span>
                        <div class="leading-tight">
                            <span class="font-display font-bold text-lg tracking-tight text-white">
                                Hu<span class="text-[#FFD900]">Hu</span>
                            </span>
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-white/55">Admin Panel</span>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        aria-label="Close admin sidebar"
                        class="lg:hidden p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <nav aria-label="Admin Navigation" class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto">
                    @if (Route::has('admin.dashboard'))
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    @endif

                    @if (Route::has('restaurants.index'))
                        <a
                            href="{{ route('restaurants.index') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ request()->routeIs('restaurants.*') ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16M5 11a7 7 0 0114 0M6 15h12a2 2 0 01-2 2H8a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Restaurants</span>
                        </a>
                    @endif

                    @if (Route::has('profile.edit'))
                        <a
                            href="{{ route('profile.edit') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition-colors {{ request()->routeIs('profile.*') ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span>Profile</span>
                        </a>
                    @endif

                    <div class="pt-3 mt-3 border-t border-white/10">
                        <a
                            href="{{ Route::has('home') ? route('home') : url('/') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-white/70 hover:bg-white/10 hover:text-white transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            <span>View Public Site</span>
                        </a>
                    </div>
                </nav>

                {{-- Signed-in Admin Footer --}}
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

            {{-- Main Admin Area --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-[#ECE8DE] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            aria-label="Open admin sidebar"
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
                                {{ $title ?? 'Admin Dashboard' }}
                            </h1>
                        @endisset
                    </div>

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] shrink-0">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        <span>Admin</span>
                    </span>
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
