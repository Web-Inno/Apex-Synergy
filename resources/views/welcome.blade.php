<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>HuHu — Fast Delivery, Happy Moments!</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased overflow-x-hidden selection:bg-[#FFD900] selection:text-[#171717]">
        <div
            x-data="{
                step: 'welcome',
                selectedRole: null,
                showRoleHint: false,
                validRoles: ['customer', 'restaurant', 'delivery_biker'],
                init() {
                    try {
                        const saved = sessionStorage.getItem('huhu_selected_role');
                        if (saved && this.validRoles.includes(saved)) {
                            this.selectedRole = saved;
                        }
                    } catch (e) {}
                    this.syncStepFromHash();
                },
                syncStepFromHash() {
                    this.step = window.location.hash === '#choose-role' ? 'role' : 'welcome';
                },
                openRoleSelection() {
                    this.step = 'role';
                    this.showRoleHint = false;
                    if (window.location.hash !== '#choose-role') {
                        window.location.hash = 'choose-role';
                    }
                    window.scrollTo({ top: 0, behavior: 'instant' });
                },
                showWelcome() {
                    this.step = 'welcome';
                    this.showRoleHint = false;
                    if (window.location.hash === '#choose-role') {
                        history.pushState(null, '', window.location.pathname + window.location.search);
                    }
                    window.scrollTo({ top: 0, behavior: 'instant' });
                },
                selectRole(role) {
                    this.selectedRole = role;
                    this.showRoleHint = false;
                    try { sessionStorage.setItem('huhu_selected_role', role); } catch (e) {}
                },
                continueWithRole(targetUrl) {
                    if (!this.selectedRole) {
                        this.showRoleHint = true;
                        return;
                    }
                    try { sessionStorage.setItem('huhu_selected_role', this.selectedRole); } catch (e) {}
                    const url = new URL(targetUrl, window.location.origin);
                    url.searchParams.set('role', this.selectedRole);
                    window.location.href = url.toString();
                },
                skipRoleSelection(targetUrl) {
                    this.selectedRole = null;
                    try { sessionStorage.removeItem('huhu_selected_role'); } catch (e) {}
                    window.location.href = targetUrl;
                },
                goToSignUp(targetUrl) {
                    const url = new URL(targetUrl, window.location.origin);
                    if (this.selectedRole) {
                        try { sessionStorage.setItem('huhu_selected_role', this.selectedRole); } catch (e) {}
                        url.searchParams.set('role', this.selectedRole);
                    }
                    window.location.href = url.toString();
                }
            }"
            @hashchange.window="syncStepFromHash()"
        >
            {{-- =========================================================
                 STEP 1: WELCOME SCREEN (Mobile Ref 2 Left + Desktop Hero)
            ========================================================== --}}
            <div x-show="step === 'welcome'" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                {{-- MOBILE WELCOME / ONBOARDING SCREEN (< lg) --}}
                <div class="lg:hidden min-h-screen w-full flex flex-col bg-[#FFD900] relative overflow-hidden">
                    {{-- Subtle Yellow Curved Background Shapes & Coral Accents --}}
                    <div class="pointer-events-none absolute -top-16 -left-16 w-52 h-52 rounded-full bg-[#FFC400]/75"></div>
                    <div class="pointer-events-none absolute top-28 -right-14 w-44 h-44 rounded-full bg-[#FFC400]/70"></div>
                    <span class="pointer-events-none absolute top-14 right-9 w-3.5 h-3.5 rounded-full bg-[#FF665F] huhu-float-slow"></span>
                    <span class="pointer-events-none absolute top-36 left-7 w-2.5 h-2.5 rounded-full bg-white huhu-float-delayed"></span>

                    {{-- Upper Yellow Section: Logo + Large Circular Delivery Rider Mascot --}}
                    <header class="relative z-10 flex-1 flex flex-col items-center justify-center px-6 pt-10 pb-8 text-center">
                        <a href="{{ url('/') }}" class="inline-flex mb-7 focus:outline-none">
                            <x-huhu-logo size="md" surface="yellow" />
                        </a>

                        {{-- Large Circular Delivery Rider Mascot Illustration --}}
                        <x-delivery-rider-mascot variant="circle-lg" />
                    </header>

                    {{-- White Curved Lower Section --}}
                    <section class="relative z-10 bg-white rounded-t-[40px] shadow-[0_-18px_45px_-12px_rgba(23,23,23,0.12)] px-6 pt-9 pb-10 sm:px-10 sm:pt-11 sm:pb-12 text-center huhu-card-enter">
                        <div class="flex items-center justify-center gap-1.5 mb-6" aria-hidden="true">
                            <span class="h-1.5 w-10 rounded-full bg-[#FFD900]"></span>
                            <span class="h-1.5 w-3 rounded-full bg-[#FF665F]"></span>
                        </div>

                        <h1 class="font-display font-bold text-[28px] sm:text-3xl tracking-tight text-[#171717] uppercase leading-tight">
                            WELCOME TO HUHU
                        </h1>

                        <p class="mt-3 text-sm sm:text-base text-[#777777] max-w-xs mx-auto leading-relaxed">
                            Your favorite food, delivered to your door.
                        </p>

                        <div class="mt-8 max-w-xs mx-auto space-y-3">
                            @auth
                                <a
                                    href="{{ url('/dashboard') }}"
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-base py-4 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                                >
                                    <span>Go to Dashboard</span>
                                    <svg class="w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                    </svg>
                                </a>
                            @else
                                @if (Route::has('login'))
                                    <button
                                        type="button"
                                        @click="openRoleSelection()"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-base py-4 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                                    >
                                        <span>Get Started</span>
                                        <svg class="w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                        </svg>
                                    </button>
                                @endif

                                @if (Route::has('register'))
                                    <p class="text-xs sm:text-sm text-[#777777] pt-1">
                                        Already have an account?
                                        <a href="{{ route('login') }}" class="font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors">
                                            Log In
                                        </a>
                                    </p>
                                @endif
                            @endauth
                        </div>
                    </section>
                </div>

                {{-- DESKTOP WELCOME EXPERIENCE (>= lg) --}}
                <div class="hidden lg:flex min-h-screen w-full flex-col bg-[#FFFDF8] relative overflow-hidden">
                    {{-- Background Decorative Right Yellow Curve --}}
                    <div class="pointer-events-none absolute top-0 right-0 w-[48%] h-full bg-[#FFD900] rounded-bl-[120px]"></div>
                    <div class="pointer-events-none absolute -bottom-24 right-24 w-80 h-80 rounded-full bg-[#FFC400]/80"></div>
                    <div class="pointer-events-none absolute top-24 right-16 w-4 h-4 rounded-full bg-[#FF665F] huhu-float-slow"></div>
                    <div class="pointer-events-none absolute bottom-24 left-16 w-3 h-3 rounded-full bg-[#FFD900] huhu-float-delayed"></div>

                    {{-- Top Navigation Bar --}}
                    <header class="relative z-10 w-full max-w-7xl mx-auto px-10 pt-7 pb-4 flex items-center justify-between">
                        <a href="{{ url('/') }}" class="inline-flex focus:outline-none">
                            <x-huhu-logo size="md" :show-tag="true" surface="white" />
                        </a>

                        @if (Route::has('login'))
                            <nav class="flex items-center gap-3">
                                @auth
                                    <a
                                        href="{{ url('/dashboard') }}"
                                        class="inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-white font-semibold text-sm px-6 py-2.5 shadow-huhu-btn transition-all"
                                    >
                                        Dashboard
                                    </a>
                                @else
                                    <a
                                        href="{{ route('login') }}"
                                        class="inline-flex items-center rounded-full bg-white/90 hover:bg-white text-[#171717] font-bold text-sm px-6 py-2.5 shadow-sm border border-[#171717]/10 transition-all"
                                    >
                                        Log In
                                    </a>
                                    @if (Route::has('register'))
                                        <a
                                            href="{{ route('register') }}"
                                            class="inline-flex items-center rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-2.5 shadow-huhu-btn transition-all"
                                        >
                                            Sign Up
                                        </a>
                                    @endif
                                @endauth
                            </nav>
                        @endif
                    </header>

                    {{-- Main Hero Composition --}}
                    <main class="relative z-10 flex-1 w-full max-w-7xl mx-auto px-10 py-8 flex items-center justify-between gap-12">
                        <div class="w-[50%] max-w-xl huhu-card-enter">
                            <div class="inline-flex items-center gap-2 rounded-full bg-[#FFD900]/30 border border-[#FFD900] px-4 py-1.5 text-xs font-bold text-[#171717] mb-6">
                                <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                                <span>Fast Delivery, Happy Moments!</span>
                            </div>

                            <h1 class="font-display font-bold text-5xl xl:text-6xl leading-[1.08] tracking-tight text-[#171717]">
                                WELCOME TO <span class="relative inline-block">HUHU<span class="absolute left-0 right-0 bottom-1 h-3 bg-[#FFD900] -z-10 rounded-full"></span></span>
                            </h1>

                            <p class="mt-5 text-lg text-[#777777] leading-relaxed max-w-md">
                                Your favorite food, delivered to your door. Hot, fresh, and brought right to you by our friendly HuHu riders.
                            </p>

                            <div class="mt-8 flex items-center gap-4">
                                @auth
                                    <a
                                        href="{{ url('/dashboard') }}"
                                        class="inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-base px-8 py-4 shadow-huhu-btn transition-all"
                                    >
                                        <span>Go to Dashboard</span>
                                        <svg class="w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                        </svg>
                                    </a>
                                @else
                                    @if (Route::has('login'))
                                        <button
                                            type="button"
                                            @click="openRoleSelection()"
                                            class="inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-base px-8 py-4 shadow-huhu-btn transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                                        >
                                            <span>Get Started</span>
                                            <svg class="w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                            </svg>
                                        </button>
                                    @endif

                                    @if (Route::has('register'))
                                        <a
                                            href="{{ route('register') }}"
                                            class="inline-flex items-center justify-center rounded-2xl bg-white hover:bg-[#FFFDF8] border-2 border-[#171717]/15 hover:border-[#171717] text-[#171717] font-bold text-base px-7 py-4 transition-all"
                                        >
                                            Create Account
                                        </a>
                                    @endif
                                @endauth
                            </div>

                            <div class="mt-10 pt-8 border-t border-[#171717]/10 grid grid-cols-3 gap-6 max-w-md">
                                <div>
                                    <div class="font-display font-bold text-2xl text-[#171717]">20 min</div>
                                    <div class="text-xs font-medium text-[#777777] mt-0.5">Avg. Delivery</div>
                                </div>
                                <div>
                                    <div class="font-display font-bold text-2xl text-[#171717]">24/7</div>
                                    <div class="text-xs font-medium text-[#777777] mt-0.5">Active Riders</div>
                                </div>
                                <div>
                                    <div class="font-display font-bold text-2xl text-[#171717]">4.9<span class="text-[#FF665F]">★</span></div>
                                    <div class="text-xs font-medium text-[#777777] mt-0.5">Happy Rating</div>
                                </div>
                            </div>
                        </div>

                        <div class="w-[46%] flex items-center justify-center">
                            <x-delivery-rider-mascot variant="hero" />
                        </div>
                    </main>
                </div>
            </div>

            {{-- =========================================================
                 STEP 2: CHOOSE YOUR ROLE SCREEN
                 Welcome -> Get Started -> Choose Your Role -> Continue / Skip -> Login / Sign Up
            ========================================================== --}}
            @guest
                <div
                    x-show="step === 'role'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                >
                    <x-role-selection-screen
                        :login-url="Route::has('login') ? route('login') : '#'"
                        :register-url="Route::has('register') ? route('register') : '#'"
                    />
                </div>
            @endguest
        </div>
    </body>
</html>
