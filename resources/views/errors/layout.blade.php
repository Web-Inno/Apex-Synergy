<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>@yield('code') — @yield('title') | HuHu</title>

        @if (file_exists(public_path('images/huhu-favicon.svg')))
            <link rel="icon" type="image/svg+xml" href="{{ asset('images/huhu-favicon.svg') }}">
        @endif

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif

        {{-- Self-contained fallback styles so error pages stay crisp even if Vite assets are unavailable --}}
        <style>
            :root {
                --huhu-yellow: #FFD900;
                --huhu-yellow-deep: #FFC400;
                --huhu-coral: #FF665F;
                --huhu-dark: #171717;
                --huhu-muted: #777777;
                --huhu-cream: #FFFDF8;
                --huhu-border: #ECE8DE;
            }
            body {
                margin: 0;
                font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
                color: var(--huhu-dark);
                background-color: var(--huhu-cream);
            }
            .huhu-err-display {
                font-family: 'Fredoka', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            }
            .huhu-err-dots {
                background-image: radial-gradient(rgba(23, 23, 23, 0.08) 1.25px, transparent 1.25px);
                background-size: 20px 20px;
            }
        </style>
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased min-h-screen flex flex-col overflow-x-clip selection:bg-[#FFD900] selection:text-[#171717]">
        @php
            $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
            $contactUrl = \Illuminate\Support\Facades\Route::has('contact') ? route('contact') . '#contact' : url('/contact-us');
            $restaurantsUrl = \Illuminate\Support\Facades\Route::has('restaurants.index') ? route('restaurants.index') : url('/restaurants');
            $accentTone = trim($__env->yieldContent('accent', 'yellow'));
        @endphp

        {{-- Minimal Top Brand Bar (Zero DB / Session / Auth Queries for 500/503 Safety) --}}
        <header class="w-full px-4 sm:px-6 lg:px-10 pt-5 pb-2 relative z-20">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-4">
                <a
                    href="{{ $homeUrl }}"
                    class="inline-flex items-center rounded-full bg-white/90 border border-[#ECE8DE] px-4 py-2 shadow-sm hover:border-[#FFD900] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
                    aria-label="HuHu Home"
                >
                    <x-huhu-logo size="sm" :show-tag="false" surface="white" />
                </a>

                <a
                    href="{{ $contactUrl }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-white border border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6] text-[#171717] text-xs sm:text-sm font-bold px-4 py-2 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
                >
                    <svg class="w-4 h-4 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    <span>Need Help?</span>
                </a>
            </div>
        </header>

        {{-- Centered Error Card Stage --}}
        <main class="flex-1 flex items-center justify-center px-4 sm:px-6 lg:px-10 py-8 sm:py-12 relative overflow-hidden">
            {{-- Soft Decorative Background Accents --}}
            <div class="pointer-events-none absolute inset-0 huhu-err-dots opacity-60" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[#FFD900]/25 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-24 w-80 h-80 rounded-full bg-[#FF665F]/15 blur-2xl" aria-hidden="true"></div>

            <section
                role="alert"
                aria-labelledby="error-heading"
                class="relative z-10 w-full max-w-2xl bg-white rounded-[30px] border border-[#ECE8DE] shadow-huhu-card overflow-hidden huhu-card-enter"
            >
                {{-- Top Branded Visual Header --}}
                <div class="relative px-6 sm:px-10 pt-8 pb-7 {{ $accentTone === 'coral' ? 'bg-gradient-to-br from-[#FFF1F0] via-[#FFF6E5] to-[#FFE8A3]' : ($accentTone === 'dark' ? 'bg-gradient-to-br from-[#171717] via-[#262626] to-[#171717] text-white' : 'bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400]') }} border-b border-[#ECE8DE]">
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-6">
                        <div class="text-center sm:text-left">
                            <span class="inline-flex items-center gap-2 rounded-full {{ $accentTone === 'dark' ? 'bg-white/10 border border-white/15 text-[#FFD900]' : 'bg-white/95 border border-[#171717]/10 text-[#171717]' }} px-3.5 py-1 text-xs font-extrabold uppercase tracking-wider shadow-sm">
                                <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                                <span>HTTP @yield('code') &bull; @yield('badge', 'Error')</span>
                            </span>

                            <div class="mt-3 huhu-err-display font-display font-bold text-6xl sm:text-7xl leading-none tracking-tight {{ $accentTone === 'dark' ? 'text-[#FFD900]' : 'text-[#171717]' }}">
                                @yield('code')
                            </div>
                        </div>

                        {{-- Contextual Illustration or Icon --}}
                        <div class="shrink-0 flex items-center justify-center">
                            @yield('illustration')
                        </div>
                    </div>
                </div>

                {{-- Body Copy & Actions --}}
                <div class="px-6 sm:px-10 py-8 sm:py-9 text-center sm:text-left">
                    <h1 id="error-heading" class="huhu-err-display font-display font-bold text-2xl sm:text-3xl text-[#171717] tracking-tight">
                        @yield('heading')
                    </h1>

                    <p class="mt-3 text-sm sm:text-base text-[#777777] leading-relaxed">
                        @yield('message')
                    </p>

                    @hasSection('hint')
                        <div class="mt-5 rounded-2xl bg-[#FFFBE6] border border-[#FFD900]/70 px-4 py-3.5 text-xs sm:text-sm text-[#171717]/85 flex items-start gap-2.5 text-left">
                            <svg class="w-5 h-5 text-[#FF665F] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>@yield('hint')</div>
                        </div>
                    @endif

                    {{-- Action Buttons --}}
                    <div class="mt-7 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
                        @yield('actions')
                    </div>
                </div>
            </section>
        </main>

        {{-- Minimal Footer --}}
        <footer class="w-full px-4 sm:px-6 lg:px-10 py-5 text-center text-xs text-[#777777] relative z-20">
            <p>&copy; {{ date('Y') }} HuHu Food Delivery &bull; Fast Delivery, Happy Moments!</p>
        </footer>
    </body>
</html>
