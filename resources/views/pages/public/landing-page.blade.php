@php
    $dashboardUrl = url('/dashboard');
    if (auth()->check() && method_exists(auth()->user(), 'dashboardRoute')) {
        $dashboardRouteName = auth()->user()->dashboardRoute();
        if (Route::has($dashboardRouteName)) {
            $dashboardUrl = route($dashboardRouteName);
        }
    }
@endphp

<x-public-layout active-nav="home">
    <div>
        {{-- =========================================================
             2. HERO SECTION (#home) — EXPRESS DELIVERY ROUTE STAGE
        ========================================================== --}}
        <section id="home" class="relative pt-3 pb-6 sm:pt-5 sm:pb-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="relative overflow-hidden rounded-[28px] sm:rounded-[34px] bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC300] border-2 border-white shadow-[0_8px_0_#DFAA00,0_24px_48px_-14px_rgba(23,23,23,0.18)]">
                    {{-- Tactile Map-Dot Grid Overlay --}}
                    <div class="pointer-events-none absolute inset-0 huhu-hero-dots opacity-55"></div>

                    {{-- Sweeping Daylight Horizon Arc on Right --}}
                    <div class="pointer-events-none absolute -right-24 -top-20 w-[420px] h-[420px] sm:w-[520px] sm:h-[520px] rounded-full bg-[radial-gradient(circle,rgba(255,253,248,0.68)_0%,rgba(255,253,248,0.18)_52%,transparent_72%)]"></div>

                    {{-- Animated Dashed Delivery Route SVG Sweeping Across the Hero --}}
                    <svg
                        class="pointer-events-none hidden lg:block absolute inset-x-0 bottom-4 w-full h-36 opacity-85"
                        viewBox="0 0 1200 160"
                        fill="none"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M-20 132 C 180 142, 340 42, 590 88 C 770 122, 920 126, 1220 56"
                            stroke="#FFFFFF"
                            stroke-opacity="0.72"
                            stroke-width="4"
                            stroke-linecap="round"
                            class="huhu-route-dash"
                        />
                    </svg>

                    {{-- Stylized Curved Asphalt Express Road Ribbon under the Rider (Desktop) --}}
                    <svg
                        class="pointer-events-none hidden lg:block absolute right-0 bottom-0 w-[56%] h-24"
                        viewBox="0 0 640 110"
                        fill="none"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path d="M20 110 C 170 68, 410 56, 640 72 L 640 110 Z" fill="#171717"/>
                        <path d="M55 104 C 205 68, 425 60, 635 76" stroke="#FFD900" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="14 14" class="huhu-route-dash"/>
                    </svg>

                    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 items-center gap-6 lg:gap-8 px-5 py-6 sm:px-8 sm:py-7 lg:px-10 lg:py-8">
                        {{-- Hero Copy Column --}}
                        <div class="lg:col-span-7 text-center lg:text-left huhu-card-enter">
                            {{-- Live Pulse Ordering Pill --}}
                            <div class="inline-flex items-center gap-2 rounded-full bg-[#171717] border border-white/15 px-3.5 py-1.5 text-[11px] sm:text-xs font-bold text-white shadow-sm mb-3.5">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-[#FF665F]"></span>
                                </span>
                                <span>HuHu Food Ordering • Fast Ordering, Happy Moments!</span>
                            </div>

                            {{-- Kinetic Editorial Headline with Tilted Sticker Accent --}}
                            <h1 class="font-display font-bold text-3xl sm:text-4xl lg:text-[44px] leading-[1.12] tracking-tight text-[#171717]">
                                Delicious Food,<br class="hidden sm:inline">
                                Delivered to
                                <span class="inline-block -rotate-2 align-baseline rounded-2xl bg-[#171717] text-[#FFD900] px-3.5 py-0.5 ml-1 shadow-[0_4px_0_#FF665F] transition-transform duration-300 hover:rotate-0">
                                    Your Door!
                                </span>
                            </h1>

                            <p class="mt-3 text-sm sm:text-[15px] text-[#171717]/80 max-w-lg mx-auto lg:mx-0 leading-relaxed font-medium">
                                Discover approved local kitchens and enjoy fast, reliable doorstep delivery with HuHu.
                            </p>

                            {{-- Tactile 3D Hero CTA Buttons --}}
                            <div class="mt-5 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3">
                                @auth
                                    <a
                                        href="{{ $dashboardUrl }}"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#262626] hover:-translate-y-0.5 active:translate-y-0.5 text-white font-extrabold text-sm px-6 py-3 shadow-[0_4px_0_#3A3A3A,0_10px_20px_-6px_rgba(23,23,23,0.35)] transition-all"
                                    >
                                        <span>Go to Dashboard</span>
                                        <span class="w-5 h-5 rounded-full bg-[#FFD900] text-[#171717] inline-flex items-center justify-center">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                            </svg>
                                        </span>
                                    </a>
                                @else
                                    <button
                                        type="button"
                                        @click="openRoleSelection()"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#262626] hover:-translate-y-0.5 active:translate-y-0.5 text-white font-extrabold text-sm px-6 py-3 shadow-[0_4px_0_#3A3A3A,0_10px_20px_-6px_rgba(23,23,23,0.35)] transition-all focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-[#FFD900]"
                                    >
                                        <span>Get Started</span>
                                        <span class="w-5 h-5 rounded-full bg-[#FFD900] text-[#171717] inline-flex items-center justify-center">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                            </svg>
                                        </span>
                                    </button>
                                @endauth

                                <a
                                    href="{{ route('restaurants.index') }}"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-white hover:bg-[#FFFDF8] hover:-translate-y-0.5 active:translate-y-0.5 text-[#171717] font-extrabold text-sm px-5 py-3 border-2 border-[#171717]/10 shadow-[0_4px_0_rgba(23,23,23,0.12)] transition-all"
                                >
                                    <span>Explore Restaurants</span>
                                    <svg class="w-4 h-4 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                    </svg>
                                </a>
                            </div>

                            {{-- Mini Visual Delivery Route Indicator (Kitchen -> On The Way -> Doorstep) --}}
                            <div class="mt-5 inline-flex items-center gap-2 sm:gap-2.5 rounded-full bg-white/75 backdrop-blur-sm border border-white px-3.5 py-1.5 text-[11px] font-bold text-[#171717] shadow-sm">
                                <span class="inline-flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                                    <span>Fresh Kitchen</span>
                                </span>
                                <span class="w-6 sm:w-8 border-t-2 border-dashed border-[#171717]/30"></span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-[#FFD900] px-2 py-0.5 text-[10px] font-extrabold">
                                    <span>⚡ Express</span>
                                </span>
                                <span class="w-6 sm:w-8 border-t-2 border-dashed border-[#171717]/30"></span>
                                <span class="inline-flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full bg-[#171717]"></span>
                                    <span>Your Door</span>
                                </span>
                            </div>
                        </div>

                        {{-- Direct Animated Rider Mascot Riding on the Hero (No Card Border/Background) --}}
                        <div class="lg:col-span-5 flex items-center justify-center lg:justify-end">
                            <div class="relative inline-flex items-center justify-center px-8 sm:px-10 pt-2 pb-2">
                                {{-- Floating 3D Mini Dish Bubbles Trailing Behind the Delivery Box --}}
                                <div class="pointer-events-none absolute -left-1 sm:left-0 top-3 z-20 w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-white p-1 border-2 border-white shadow-[0_8px_18px_rgba(23,23,23,0.18)] -rotate-6 huhu-float-slow">
                                    <img
                                        src="{{ asset('images/huhu-food-rice.jpg') }}"
                                        alt=""
                                        aria-hidden="true"
                                        class="w-full h-full rounded-full object-cover"
                                    />
                                </div>
                                <div class="pointer-events-none absolute right-0 sm:right-1 top-1 z-20 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-white p-1 border-2 border-white shadow-[0_8px_18px_rgba(23,23,23,0.18)] rotate-6 huhu-float-delayed">
                                    <img
                                        src="{{ asset('images/huhu-food-noodles.jpg') }}"
                                        alt=""
                                        aria-hidden="true"
                                        class="w-full h-full rounded-full object-cover"
                                    />
                                </div>

                                {{-- Kinetic Motion Speed Lines --}}
                                <svg class="pointer-events-none absolute -left-2 sm:-left-4 top-1/2 -translate-y-1/2 w-16 sm:w-20 h-24 huhu-speed-line" viewBox="0 0 90 100" fill="none" aria-hidden="true">
                                    <line x1="14" y1="26" x2="60" y2="26" stroke="#171717" stroke-opacity="0.24" stroke-width="3.5" stroke-linecap="round"/>
                                    <line x1="4" y1="48" x2="72" y2="48" stroke="#FFFFFF" stroke-opacity="0.92" stroke-width="4.5" stroke-linecap="round"/>
                                    <line x1="20" y1="70" x2="62" y2="70" stroke="#FF665F" stroke-opacity="0.85" stroke-width="3.5" stroke-linecap="round"/>
                                </svg>

                                {{-- Ground Contact Shadow --}}
                                <div class="pointer-events-none absolute bottom-1 left-1/2 -translate-x-1/2 w-[70%] h-4 rounded-full bg-[#171717]/25 blur-md"></div>

                                {{-- Animated Mascot Directly on Hero --}}
                                <img
                                    src="{{ asset('images/huhu-rider-mascot.png') }}"
                                    alt="HuHu food delivery rider on a yellow scooter with HuHu delivery box"
                                    class="relative z-10 h-[185px] sm:h-[210px] lg:h-[235px] w-auto object-contain huhu-rider-enter huhu-rider-float drop-shadow-[0_14px_20px_rgba(23,23,23,0.18)]"
                                    loading="eager"
                                    decoding="async"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div> 
        </section>

        {{-- =========================================================
             3. HOW HUHU WORKS (#how-it-works) — 3-STOP EXPRESS JOURNEY TRACK
        ========================================================== --}}
        <section id="how-it-works" class="py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                {{-- Section Header --}}
                <div class="text-center max-w-2xl mx-auto">
                    <span class="inline-flex items-center gap-1.5 -rotate-2 rounded-xl bg-[#FFD900] border border-[#171717]/15 px-3 py-1 text-[11px] font-extrabold text-[#171717] shadow-[0_3px_0_#171717] mb-3.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                        <span>Simple & Fast</span>
                    </span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight leading-tight">
                        How
                        <span class="inline-block -rotate-1 rounded-2xl bg-[#171717] text-[#FFD900] px-3 py-0.5 mx-1 shadow-[0_4px_0_#FF665F]">
                            HuHu
                        </span>
                        Works
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-[#777777]">
                        From craving to doorstep in three effortless steps.
                    </p>
                </div>

                {{-- 3-Step Connected Express Track --}}
                <div class="relative mt-12 sm:mt-14">
                    {{-- Animated Dashed Route Track Connecting Step 01 -> 02 -> 03 (Desktop) --}}
                    <svg
                        class="pointer-events-none hidden md:block absolute top-1/2 -translate-y-1/2 inset-x-10 w-[calc(100%-5rem)] h-20 z-0"
                        viewBox="0 0 1000 80"
                        fill="none"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M 40 48 C 220 12, 340 12, 500 36 C 660 60, 780 60, 960 32"
                            stroke="#FFD900"
                            stroke-width="5"
                            stroke-linecap="round"
                            class="huhu-route-dash"
                        />
                    </svg>

                    <div class="relative z-10 grid grid-cols-1 md:grid-cols-3 gap-7 md:gap-6 items-stretch">
                        {{-- STEP 01: Browse & Choose (3D Ceramic White Card) --}}
                        <div class="group relative rounded-[28px] bg-white border-2 border-[#ECE8DE] p-6 pt-8 shadow-[0_7px_0_#E6DFCE,0_18px_28px_-12px_rgba(23,23,23,0.10)] hover:border-[#FFD900] hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between">
                            {{-- Floating 3D Step Number Pill --}}
                            <span class="absolute -top-4 left-6 inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] border-2 border-white px-3.5 py-1 font-display font-bold text-xs text-[#171717] shadow-[0_3px_0_#D99F00]">
                                <span>STEP 01</span>
                            </span>

                            <div>
                                <div class="flex items-center justify-between gap-3 mb-5">
                                    {{-- Character Medallion --}}
                                    <div class="w-16 h-16 rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] p-1.5 shadow-xs group-hover:-rotate-6 transition-transform duration-300 flex items-center justify-center shrink-0">
                                        <img
                                            src="{{ asset('images/huhu-role-customer.png') }}"
                                            alt="Customer browsing meals on phone"
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        />
                                    </div>

                                    {{-- Icon Badge --}}
                                    <span class="w-11 h-11 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] inline-flex items-center justify-center group-hover:bg-[#FFD900] group-hover:border-[#FFD900] transition-colors">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-xl text-[#171717]">Browse & Choose</h3>
                                <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                                    Explore approved local restaurants across our public directory and find your next favorite meal.
                                </p>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-[#F4EFE0] flex items-center justify-between text-[11px] font-bold text-[#9A8B63]">
                                <span>Pick Your Craving</span>
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#FFFBE6] text-[#171717]">→</span>
                            </div>
                        </div>

                        {{-- STEP 02: Freshly Prepared (Elevated 3D Glossy Yellow Centerpiece Card) --}}
                        <div class="group relative md:-translate-y-2 rounded-[28px] bg-gradient-to-b from-[#FFEA5C] via-[#FFD900] to-[#F5BC00] border-2 border-white p-6 pt-8 shadow-[0_7px_0_#D99F00,0_22px_34px_-12px_rgba(23,23,23,0.18)] hover:md:-translate-y-3.5 hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between">
                            {{-- Top Glossy 3D Highlight Sheen --}}
                            <div class="pointer-events-none absolute top-1.5 left-6 right-6 h-1.5 rounded-full bg-white/55 blur-[1px]"></div>

                            {{-- Floating 3D Step Number Pill --}}
                            <span class="absolute -top-4 left-6 inline-flex items-center gap-1.5 rounded-full bg-[#171717] border-2 border-white px-3.5 py-1 font-display font-bold text-xs text-[#FFD900] shadow-md">
                                <span>STEP 02</span>
                            </span>

                            <div>
                                <div class="flex items-center justify-between gap-3 mb-5">
                                    {{-- Restaurant Medallion --}}
                                    <div class="w-16 h-16 rounded-2xl bg-white/95 border-2 border-white p-1.5 shadow-sm group-hover:rotate-6 transition-transform duration-300 flex items-center justify-center shrink-0">
                                        <img
                                            src="{{ asset('images/huhu-role-restaurant.png') }}"
                                            alt="Partner kitchen freshly preparing dishes"
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        />
                                    </div>

                                    {{-- Icon Badge --}}
                                    <span class="w-11 h-11 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shadow-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                        </svg>
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-xl text-[#171717]">Freshly Prepared</h3>
                                <p class="mt-2 text-sm text-[#171717]/80 leading-relaxed font-medium">
                                    Partner kitchens prepare and pack every dish carefully so your meal arrives hot and crisp.
                                </p>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-[#171717]/15 flex items-center justify-between text-[11px] font-extrabold text-[#171717]/80">
                                <span>Hot Out of the Kitchen</span>
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-white text-[#171717] shadow-xs">→</span>
                            </div>
                        </div>

                        {{-- STEP 03: Fast HuHu Delivery (3D Deep Charcoal Card with Coral Extrusion Lip) --}}
                        <div class="group relative rounded-[28px] bg-[#171717] text-white border-2 border-[#2A2A2A] p-6 pt-8 shadow-[0_7px_0_#FF665F,0_20px_32px_-12px_rgba(23,23,23,0.28)] hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between overflow-visible">
                            {{-- Floating 3D Step Number Pill --}}
                            <span class="absolute -top-4 left-6 inline-flex items-center gap-1.5 rounded-full bg-[#FF665F] border-2 border-white px-3.5 py-1 font-display font-bold text-xs text-white shadow-md">
                                <span>STEP 03</span>
                            </span>

                            <div>
                                <div class="flex items-center justify-between gap-3 mb-5">
                                    {{-- Rider Medallion --}}
                                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#FFE84D] via-[#FFD900] to-[#FFC400] border-2 border-white p-1.5 shadow-md group-hover:-rotate-6 transition-transform duration-300 flex items-center justify-center shrink-0">
                                        <img
                                            src="{{ asset('images/huhu-rider-mascot.png') }}"
                                            alt="HuHu rider delivering on yellow scooter"
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        />
                                    </div>

                                    {{-- Icon Badge --}}
                                    <span class="w-11 h-11 rounded-2xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shadow-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-xl text-white">Fast HuHu Delivery</h3>
                                <p class="mt-2 text-sm text-white/75 leading-relaxed">
                                    Our friendly yellow-scooter HuHu riders deliver straight to your door right on time.
                                </p>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-white/10 flex items-center justify-between text-[11px] font-bold text-[#FFD900]">
                                <span>Arrives Right on Time</span>
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#FFD900] text-[#171717] font-extrabold">✓</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             4 & 5. 3D FLOATING PLATE CATEGORIES + LIVE FEATURED RESTAURANTS
             Combines 3D dish pedestals & 3D character food cards with live GET /restaurants data
        ========================================================== --}}
        @php
            $defaultLocation = null;
            if (auth()->check() && auth()->user()->hasRole('customer')) {
                $defaultAddress = auth()->user()->customerAddresses()
                    ->where('is_default', true)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->first();

                if ($defaultAddress) {
                    $defaultLocation = [
                        'lat' => (float) $defaultAddress->latitude,
                        'lng' => (float) $defaultAddress->longitude,
                    ];
                }
            }
        @endphp
        <div
            x-data="{
                ...huhuFeaturedRestaurants({
                    endpoint: @js(route('restaurants.index')),
                    detailBaseUrl: @js(url('/restaurants')),
                    limit: 10,
                    fallbackLocation: @js($defaultLocation),
                }),
                activeCategory: 'all',
                categories: [
                    { id: 'all', name: 'All Cravings', count: 'All Partners', image: null, keywords: [], query: '' },
                    { id: 'rice', name: 'Rice Bowls', count: 'Warm & Hearty', image: @js(asset('images/huhu-food-rice.jpg')), keywords: ['rice', 'curry', 'curries', 'wok'], query: 'rice' },
                    { id: 'noodles', name: 'Noodles & Soup', count: 'Freshly Simmered', image: @js(asset('images/huhu-food-noodles.jpg')), keywords: ['noodle', 'soup', 'broth', 'dumpling'], query: 'noodle' },
                    { id: 'local', name: 'Local Favorites', count: 'City Classics', image: @js(asset('images/huhu-food-local.jpg')), keywords: ['grill', 'spice', 'skewers', 'homestyle', 'dumpling', 'pizza'], query: 'grill' },
                    { id: 'healthy', name: 'Healthy Bowls', count: 'Light & Crisp', image: @js(asset('images/huhu-food-healthy.jpg')), keywords: ['salad', 'green', 'grain', 'juice', 'healthy', 'garden'], query: 'salad' },
                    { id: 'bakery', name: 'Bakery & Cafe', count: 'Sweet & Fresh', image: @js(asset('images/huhu-food-bakery.jpg')), keywords: ['bakery', 'pastry', 'pastries', 'croissant', 'coffee', 'loaves', 'dessert'], query: 'bakery' },
                    { id: 'drinks', name: 'Drinks & Tea', count: 'Chilled & Brewed', image: @js(asset('images/huhu-food-drinks.jpg')), keywords: ['tea', 'coffee', 'juice', 'drink', 'milk', 'dessert'], query: 'tea' },
                ],
                get activeCategoryObj() {
                    return this.categories.find((c) => c.id === this.activeCategory) || this.categories[0];
                },
                get visibleRestaurants() {
                    return this.restaurants.slice(0, 6);
                },
                selectCategory(cat) {
                    this.activeCategory = cat.id;
                    this.fetchRestaurants({ q: cat.query || '' });
                },
                directoryCategoryUrl() {
                    const q = this.activeCategoryObj.query;
                    const base = @js(route('restaurants.index'));
                    return q ? `${base}?q=${encodeURIComponent(q)}` : base;
                },
            }"
        >
            {{-- =========================================================
                 4. POPULAR FOOD CATEGORIES (#categories) — 3D FLOATING PLATE PEDESTALS
            ========================================================== --}}
            <section id="categories" class="py-10 sm:py-14">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                    <div class="relative overflow-hidden rounded-[30px] sm:rounded-[34px] bg-white border border-[#ECE8DE] shadow-huhu-soft px-5 py-7 sm:px-8 sm:py-9 lg:px-10">
                        {{-- Subtle Warm Corner Ambient Glows --}}
                        <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-[#FFD900]/20 blur-2xl"></div>
                        <div class="pointer-events-none absolute -bottom-24 -left-24 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

                        {{-- Section Header + Live Active Category Pill --}}
                        <div class="relative z-10 flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6 sm:mb-8">
                            <div>
                                <span class="inline-flex items-center gap-1.5 -rotate-2 rounded-xl bg-[#FFD900] border border-[#171717]/15 px-3 py-1 text-[11px] font-extrabold text-[#171717] shadow-[0_3px_0_#171717] mb-3">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                                    <span>Curated Selection</span>
                                </span>
                                <h2 class="font-display font-bold text-2xl sm:text-3xl lg:text-4xl text-[#171717] tracking-tight">
                                    Popular Food Categories
                                </h2>
                                <p class="mt-1 text-xs sm:text-sm text-[#777777] max-w-md">
                                    Tap a 3D dish plate below to filter our live approved restaurant partners.
                                </p>
                            </div>

                            {{-- Dynamic Active Selection Indicator Pill --}}
                            <div class="inline-flex items-center gap-2.5 self-start md:self-auto rounded-full bg-[#171717] text-white px-4 py-2 text-xs font-bold shadow-sm">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FFD900] opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-[#FFD900]"></span>
                                </span>
                                <span class="text-white/65">Showing:</span>
                                <span class="text-[#FFD900] font-extrabold" x-text="activeCategoryObj.name"></span>
                            </div>
                        </div>

                        {{-- 3D Floating Plate Pedestals Grid --}}
                        <div class="relative z-10 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-x-3 sm:gap-x-3.5 gap-y-10 pt-9 pb-2">
                            <template x-for="cat in categories" :key="cat.id">
                                <button
                                    type="button"
                                    @click="selectCategory(cat)"
                                    :class="[
                                        cat.id === 'all' ? 'col-span-2 sm:col-span-2 lg:col-span-1' : '',
                                        activeCategory === cat.id
                                            ? 'bg-gradient-to-b from-[#FFE852] via-[#FFD900] to-[#F5BC00] border-[#171717] text-[#171717] shadow-[0_6px_0_#171717,0_16px_26px_-8px_rgba(23,23,23,0.24)] -translate-y-1.5'
                                            : 'bg-[#FFFDF8] border-[#ECE8DE] text-[#171717] shadow-[0_5px_0_#E6DFCE,0_10px_18px_-8px_rgba(23,23,23,0.08)] hover:border-[#FFD900] hover:bg-[#FFFBE6] hover:shadow-[0_6px_0_#DFAA00,0_14px_22px_-8px_rgba(23,23,23,0.14)] hover:-translate-y-1'
                                    ]"
                                    class="group relative rounded-[24px] border-2 px-3 pt-10 pb-3.5 text-center transition-all duration-250 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900] cursor-pointer flex flex-col items-center justify-between"
                                >
                                    {{-- Floating 3D Circular Dish Plate Popping Out Above the Pedestal --}}
                                    <div class="absolute -top-8 left-1/2 -translate-x-1/2">
                                        <div
                                            :class="activeCategory === cat.id
                                                ? 'ring-[3px] ring-[#171717] bg-white shadow-[0_10px_18px_-4px_rgba(23,23,23,0.30)] -translate-y-1 scale-105'
                                                : 'ring-[3px] ring-white bg-white shadow-[0_8px_16px_-4px_rgba(23,23,23,0.20)] group-hover:-translate-y-1.5 group-hover:scale-105'"
                                            class="relative w-16 h-16 rounded-full p-1 transition-all duration-300 flex items-center justify-center"
                                        >
                                            <template x-if="cat.image">
                                                <img
                                                    :src="cat.image"
                                                    :alt="cat.name"
                                                    class="w-full h-full rounded-full object-cover transition-transform duration-300 group-hover:rotate-6"
                                                    loading="lazy"
                                                    decoding="async"
                                                />
                                            </template>

                                            <template x-if="!cat.image">
                                                <span
                                                    :class="activeCategory === cat.id ? 'bg-[#171717] text-[#FFD900]' : 'bg-gradient-to-br from-[#FFE84D] via-[#FFD900] to-[#FFC400] text-[#171717]'"
                                                    class="w-full h-full rounded-full inline-flex items-center justify-center transition-all duration-300 group-hover:rotate-12"
                                                >
                                                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                                    </svg>
                                                </span>
                                            </template>

                                            {{-- Active Checkmark Micro-Badge on Plate --}}
                                            <span
                                                x-show="activeCategory === cat.id"
                                                x-cloak
                                                class="absolute -bottom-0.5 -right-0.5 w-5 h-5 rounded-full bg-[#FF665F] text-white border-2 border-white inline-flex items-center justify-center shadow-sm"
                                            >
                                                <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Category Label & Subtitle --}}
                                    <div class="w-full">
                                        <div class="font-display font-bold text-sm leading-tight" x-text="cat.name"></div>
                                        <div
                                            :class="activeCategory === cat.id ? 'text-[#171717]/80' : 'text-[#777777]'"
                                            class="text-[11px] font-semibold mt-1 leading-snug"
                                            x-text="cat.count"
                                        ></div>
                                    </div>

                                    {{-- Bottom Tactile Indicator Bar --}}
                                    <span
                                        :class="activeCategory === cat.id ? 'w-8 bg-[#171717]' : 'w-4 bg-[#FFD900]/70 group-hover:w-7 group-hover:bg-[#FF665F]'"
                                        class="mt-2.5 h-1 rounded-full transition-all duration-250"
                                        aria-hidden="true"
                                    ></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            {{-- =========================================================
                 5. FEATURED RESTAURANTS (#restaurants — LIVE BACKEND DATA + ARRIVAL TUG-OF-WAR 3D WALKING CARDS)
            ========================================================== --}}
            <section
                id="restaurants"
                x-data="huhuFeaturedPull()"
                x-init="initPullObserver()"
                @scroll.window.passive="onViewportChange()"
                @resize.window.passive="onViewportChange()"
                class="py-12 sm:py-16 overflow-x-clip"
            >
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-bold text-[#171717] mb-3">
                                <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                                Approved Partners
                            </span>
                            <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                                Featured Restaurants
                            </h2>
                            <p class="mt-2 text-sm sm:text-base text-[#777777] max-w-xl">
                                Browse verified local kitchens currently available on HuHu.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 self-start md:self-auto">
                            <button
                                type="button"
                                x-show="activeCategory !== 'all'"
                                x-cloak
                                @click="activeCategory = 'all'"
                                class="inline-flex items-center gap-1.5 text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2"
                            >
                                Show All Categories
                            </button>

                            <a
                                :href="directoryCategoryUrl()"
                                class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                            >
                                <span>View All Restaurants</span>
                                <span
                                    x-show="!loading && total > 0"
                                    x-cloak
                                    class="rounded-full bg-[#FFD900] text-[#171717] text-xs font-extrabold px-2 py-0.5"
                                    x-text="total"
                                ></span>
                            </a>
                        </div>
                    </div>

                    {{-- Always-Present Arrival Anchor Wrapper --}}
                    <div x-ref="cardsAnchor" class="relative">
                    {{-- Loading Skeleton State --}}
                    <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" aria-busy="true" aria-label="Loading featured restaurants">
                        @for ($i = 0; $i < 6; $i++)
                            <div class="bg-white rounded-[26px] border border-[#ECE8DE] overflow-hidden animate-pulse">
                                <div class="h-40 bg-[#FFFBE6]"></div>
                                <div class="p-6 space-y-3">
                                    <div class="h-5 bg-[#ECE8DE] rounded-full w-2/3"></div>
                                    <div class="h-3.5 bg-[#F2EFE7] rounded-full w-full"></div>
                                    <div class="h-3.5 bg-[#F2EFE7] rounded-full w-5/6"></div>
                                    <div class="pt-4 border-t border-[#F2EFE7] flex justify-between">
                                        <div class="h-3 bg-[#ECE8DE] rounded-full w-24"></div>
                                        <div class="h-3 bg-[#ECE8DE] rounded-full w-20"></div>
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    {{-- Error State --}}
                    <div
                        x-show="!loading && error"
                        x-cloak
                        role="alert"
                        class="rounded-[26px] bg-white border border-[#FF665F]/40 p-8 text-center max-w-lg mx-auto shadow-sm"
                    >
                        <div class="w-12 h-12 rounded-2xl bg-[#FF665F]/10 text-[#FF665F] inline-flex items-center justify-center mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                            </svg>
                        </div>
                        <h3 class="font-display font-bold text-xl text-[#171717]">Unable to Load Restaurants</h3>
                        <p class="mt-1.5 text-sm text-[#777777]" x-text="error"></p>
                        <button
                            type="button"
                            @click="fetchRestaurants()"
                            class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 transition-all"
                        >
                            <span>Try Again</span>
                        </button>
                    </div>

                    {{-- Empty State (No Approved Restaurants or No Category Match) --}}
                    <div
                        x-show="!loading && !error && visibleRestaurants.length === 0"
                        x-cloak
                        class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto"
                    >
                        <div class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                        </div>
                        <h3 class="font-display font-bold text-xl text-[#171717]" x-text="activeCategory === 'all' ? 'No Approved Restaurants Yet' : 'No Matches in This Featured Set'"></h3>
                        <p class="mt-1.5 text-sm text-[#777777]" x-text="activeCategory === 'all' ? 'Our partner directory is growing. Check back shortly or register your restaurant with HuHu!' : 'Search our full public restaurant directory or view all featured partners.'"></p>
                        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                            <button
                                type="button"
                                x-show="activeCategory !== 'all'"
                                @click="activeCategory = 'all'"
                                class="inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-5 py-2.5 transition-all"
                            >
                                <span>Show All Featured</span>
                            </button>
                            <a
                                :href="directoryCategoryUrl()"
                                class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-5 py-2.5 transition-all"
                            >
                                <span>Search Full Directory</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>

                    {{-- Shared 3D SVG Gradients for Character Food Card Limbs --}}
                    <svg class="absolute w-0 h-0 overflow-hidden pointer-events-none" aria-hidden="true">
                        <defs>
                            <linearGradient id="huhuArmGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#FFF282"/>
                                <stop offset="55%" stop-color="#FFD900"/>
                                <stop offset="100%" stop-color="#DFA500"/>
                            </linearGradient>
                            <radialGradient id="huhuGloveGrad" cx="38%" cy="32%" r="68%">
                                <stop offset="0%" stop-color="#FFFFFF"/>
                                <stop offset="72%" stop-color="#F7F4EC"/>
                                <stop offset="100%" stop-color="#DDD6C5"/>
                            </radialGradient>
                            <linearGradient id="huhuLegGrad" x1="0" y1="0" x2="1" y2="0">
                                <stop offset="0%" stop-color="#FFF07A"/>
                                <stop offset="55%" stop-color="#FFD900"/>
                                <stop offset="100%" stop-color="#D99F00"/>
                            </linearGradient>
                        </defs>
                    </svg>

                    {{-- ARRIVAL-TRIGGERED TUG-OF-WAR STAGE: 3D CHUBBY HUNGRY FOODIE + REAL DYNAMIC CATENARY ROPES + WALKING 3D CARDS --}}
                    <div
                        x-ref="pullStage"
                        x-show="!loading && !error && visibleRestaurants.length > 0"
                        x-cloak
                        class="relative"
                    >
                        {{-- LIVE PIXEL-TRACKED BRAIDED ROPE OVERLAY (Connects Foodie's Exact Hands -> Moving Card Tie-Rings) --}}
                        <svg
                            x-show="showFoodie && ropePaths.length > 0"
                            x-cloak
                            :style="`opacity: ${ropeOpacity};`"
                            class="pointer-events-none select-none absolute inset-0 w-full h-full z-20 overflow-visible"
                            aria-hidden="true"
                        >
                            {{-- Shadow Layer for 3D Depth --}}
                            <g :class="tugTension > 0.65 ? 'huhu-rope-taut' : ''" opacity="0.22">
                                <template x-for="(seg, sIdx) in ropePaths" :key="'sh-' + sIdx">
                                    <path
                                        :d="seg.shadowD"
                                        stroke="#171717"
                                        stroke-width="7"
                                        stroke-linecap="round"
                                        fill="none"
                                    />
                                </template>
                            </g>

                            {{-- Braided Golden-Hemp Rope Strands --}}
                            <g :class="tugTension > 0.65 ? 'huhu-rope-taut' : ''">
                                <template x-for="(seg, sIdx) in ropePaths" :key="'rp-' + sIdx">
                                    <g>
                                        <path
                                            :d="seg.d"
                                            stroke="#7A4C17"
                                            stroke-width="8.5"
                                            stroke-linecap="round"
                                            fill="none"
                                        />
                                        <path
                                            :d="seg.d"
                                            stroke="#D99B43"
                                            stroke-width="5.6"
                                            stroke-linecap="round"
                                            fill="none"
                                        />
                                        <path
                                            :d="seg.d"
                                            stroke="#FFE79B"
                                            stroke-width="2.6"
                                            stroke-linecap="round"
                                            stroke-dasharray="8 8"
                                            fill="none"
                                        />
                                    </g>
                                </template>

                                {{-- Tied Rope Knots at Every Card Attachment Point --}}
                                <template x-for="(knot, kIdx) in ropeKnots" :key="'kn-' + kIdx">
                                    <g>
                                        <circle :cx="knot.x" :cy="knot.y" r="6.5" fill="#C68736" stroke="#7A4C17" stroke-width="2"/>
                                        <circle :cx="knot.x - 1.5" :cy="knot.y - 1.5" r="2" fill="#FFE79B" opacity="0.85"/>
                                    </g>
                                </template>
                            </g>
                        </svg>

                        {{-- 3D CHUBBY HUNGRY FOODIE PULLING FROM LEFT (Disappears cleanly once cards arrive!) --}}
                        <div
                            x-show="showFoodie"
                            x-cloak
                            :style="foodieContainerStyle()"
                            class="pointer-events-none select-none absolute left-0 sm:-left-3 lg:-left-6 top-[138px] sm:top-[152px] lg:top-[160px] z-30 will-change-transform"
                            aria-hidden="true"
                        >
                            {{-- Dynamic Comic Effort Speech Bubble --}}
                            <div
                                :class="tugTension > 0.65 ? 'scale-105 -rotate-6' : 'scale-95 -rotate-2'"
                                class="mb-1 ml-2 inline-flex items-center gap-1.5 rounded-full bg-[#171717] text-[#FFD900] border-2 border-white px-3 py-0.5 text-[10px] sm:text-[11px] font-extrabold shadow-[0_4px_10px_rgba(23,23,23,0.22)] transition-transform duration-150"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                                <span x-text="foodieCallout"></span>
                            </div>

                            <div class="relative w-[118px] sm:w-[152px] lg:w-[180px]">
                                {{-- Comic Exertion Effort Sparks During Peak Heaves --}}
                                <svg
                                    x-show="tugTension > 0.65"
                                    class="pointer-events-none absolute -top-2 -left-2 w-9 h-9 huhu-effort-pop"
                                    viewBox="0 0 40 40"
                                    fill="none"
                                >
                                    <path d="M18 16 L8 7" stroke="#FF665F" stroke-width="3" stroke-linecap="round"/>
                                    <path d="M14 23 L3 21" stroke="#FFD900" stroke-width="3" stroke-linecap="round"/>
                                    <path d="M25 12 L24 3" stroke="#171717" stroke-width="2.6" stroke-linecap="round"/>
                                </svg>

                                {{-- Vanish Cartoon Poof Cloud Right as Foodie Disappears --}}
                                <div
                                    x-show="vanishPoof"
                                    class="pointer-events-none absolute inset-0 flex items-center justify-center z-40"
                                >
                                    <span class="w-24 h-24 rounded-full bg-[#FFFBE6]/90 border-2 border-[#FFD900] blur-[2px] animate-ping"></span>
                                </div>

                                {{-- Ground Bracing Contact Shadow --}}
                                <div class="absolute bottom-0.5 left-1/2 -translate-x-1/2 w-[82%] h-4 rounded-full bg-[#171717]/24 blur-md"></div>

                                {{-- Heel-Skid Dust Puffs While Pulling Hard --}}
                                <div x-show="tugTension > 0.55" class="pointer-events-none absolute bottom-1 right-4 z-20 flex items-center gap-1">
                                    <span class="w-4 h-4 rounded-full bg-[#F2E5C6] border border-[#E6D2A2]/70 blur-[0.5px] huhu-dust-puff"></span>
                                    <span class="w-3 h-3 rounded-full bg-[#FFFDF8] border border-[#E6D2A2]/60 blur-[0.5px] huhu-dust-puff-delayed"></span>
                                </div>

                                {{-- Loose Frayed Rope Tail Trailing Behind Foodie's Back Fist --}}
                                <svg
                                    :style="`opacity: ${ropeOpacity};`"
                                    class="pointer-events-none absolute left-[45%] top-[37%] w-[44%] h-[22%] z-0 overflow-visible"
                                    viewBox="0 0 80 40"
                                    fill="none"
                                >
                                    <path d="M74 10 C 48 16, 26 24, 6 33" stroke="#7A4C17" stroke-width="7" stroke-linecap="round"/>
                                    <path d="M74 10 C 48 16, 26 24, 6 33" stroke="#D99B43" stroke-width="4.5" stroke-linecap="round"/>
                                    <path d="M74 10 C 48 16, 26 24, 6 33" stroke="#FFE79B" stroke-width="2" stroke-linecap="round" stroke-dasharray="6 6"/>
                                </svg>

                                {{-- Exact Hand Anchor Point for Dynamic SVG Rope Origin --}}
                                <span
                                    x-ref="foodieHands"
                                    class="pointer-events-none absolute left-[79%] top-[40%] w-0 h-0"
                                ></span>

                                {{-- 3D Chubby Hungry Foodie Character --}}
                                <img
                                    src="{{ asset('images/huhu-fat-foodie-pull-3d.png') }}"
                                    alt="Chubby hungry 3D foodie pulling restaurant cards with a rope"
                                    :class="tugTension > 0.55 ? 'huhu-fat-foodie-tug' : ''"
                                    class="relative z-10 w-full h-auto object-contain drop-shadow-[0_14px_20px_rgba(23,23,23,0.24)]"
                                    loading="eager"
                                    decoding="async"
                                />
                            </div>
                        </div>

                        {{-- Real Approved Restaurants Rendered in 3D Character Cards --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-2 sm:gap-x-3 lg:gap-x-4 gap-y-4 sm:gap-y-5 lg:gap-y-6">
                            <template x-for="(restaurant, idx) in visibleRestaurants" :key="restaurant.id">
                                <div
                                    x-data="{ coverFailed: false, logoFailed: false }"
                                    :style="cardPullStyle(idx)"
                                    class="group relative w-full max-w-[364px] lg:max-w-[360px] mx-auto pt-[78px] sm:pt-[82px] lg:pt-[86px] px-7 sm:px-8 pb-2 flex flex-col will-change-transform"
                                >
                                    {{-- Inner Relative Stage for Card + Limbs + Top-Right 3D Hungry Character --}}
                                    <div
                                        :class="isWalking ? 'huhu-card-walking' : ''"
                                        class="relative flex-1 flex flex-col transition-transform duration-300 group-hover:-translate-y-1"
                                    >
                                        {{-- Left Brass Rope Hook Anchor (Measured Live for Pixel-Accurate Rope Connection) --}}
                                        <span
                                            data-pull-left
                                            :data-card-idx="idx"
                                            :class="showFoodie && ropeOpacity > 0.05 ? 'opacity-100 scale-100' : 'opacity-0 scale-50'"
                                            class="pointer-events-none select-none absolute -left-2 top-[48%] z-30 w-4 h-4 rounded-full bg-[#FFD900] border-2 border-[#7A4C17] shadow-sm transition-all duration-200"
                                            aria-hidden="true"
                                        ></span>

                                        {{-- Right Brass Rope Hook Anchor (Links Adjacent Cards in Same Row) --}}
                                        <span
                                            data-pull-right
                                            :data-card-idx="idx"
                                            :class="showFoodie && ropeOpacity > 0.05 ? 'opacity-100 scale-100' : 'opacity-0 scale-50'"
                                            class="pointer-events-none select-none absolute -right-2 top-[48%] z-30 w-3.5 h-3.5 rounded-full bg-[#FFD900] border-2 border-[#7A4C17] shadow-sm transition-all duration-200"
                                            aria-hidden="true"
                                        ></span>

                                        {{-- 3D HUNGRY PERSON (Back Layer) --}}
                                        <img
                                            src="{{ asset('images/huhu-hungry-person-3d.png') }}"
                                            alt="Hungry 3D character eagerly holding the restaurant card"
                                            class="pointer-events-none select-none absolute -top-[84px] sm:-top-[87px] lg:-top-[91px] right-2 z-0 w-[96px] sm:w-[100px] lg:w-[104px] h-auto huhu-kid-reveal drop-shadow-[0_9px_14px_rgba(23,23,23,0.18)]"
                                            loading="lazy"
                                            decoding="async"
                                        />

                                        {{-- Urgent Hunger Badge beside the 3D Person --}}
                                        <div class="pointer-events-none select-none absolute -top-[72px] sm:-top-[76px] lg:-top-[80px] right-[100px] sm:right-[104px] lg:right-[108px] z-20 inline-flex items-center gap-1 rounded-full bg-white border-[1.5px] border-[#FFD900] px-2 py-0.5 text-[10px] font-extrabold text-[#171717] shadow-[0_3px_0_#E0A800,0_6px_12px_rgba(23,23,23,0.10)] -rotate-6 huhu-float-slow opacity-0 transition-opacity duration-300 ease-out delay-0 group-hover:opacity-100 group-hover:delay-[850ms]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                                            <span>So Hungry!</span>
                                        </div>

                                        {{-- LEFT 3D CARTOON ARM & WHITE GLOVE (Reaching for rope while walking or visible on hover) --}}
                                        <svg
                                            :class="isWalking ? 'opacity-100 translate-x-0 -rotate-6' : 'opacity-0 -translate-x-2 group-hover:translate-x-0 group-hover:-rotate-12 group-hover:opacity-100'"
                                            class="pointer-events-none select-none absolute -left-[34px] top-[39%] z-0 w-[40px] h-[36px] origin-right transition-all duration-300 ease-out drop-shadow-[0_5px_6px_rgba(23,23,23,0.15)]"
                                            viewBox="0 0 64 58"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <path d="M62 18 L28 30" stroke="#C99100" stroke-width="11" stroke-linecap="round"/>
                                            <path d="M62 17 L28 29" stroke="url(#huhuArmGrad)" stroke-width="8.5" stroke-linecap="round"/>
                                            <path d="M58 15 L31 25" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="2" stroke-linecap="round"/>
                                            <ellipse cx="29" cy="29.5" rx="4.5" ry="7" transform="rotate(-18 29 29.5)" fill="#FFD900" stroke="#FFFFFF" stroke-width="1.8"/>
                                            <path d="M27 25 C21 21 15 22 14 26 C9 25 4 28 5 32 C6 35 10 35 12 35 C7 37 5 41 8 44 C11 46 15 43 17 41 C15 44 16 48 20 48 C24 48 26 43 27 39 C30 37 31 31 27 25 Z" fill="url(#huhuGloveGrad)" stroke="#D4CBB8" stroke-width="1.6" stroke-linejoin="round"/>
                                            <path d="M19 30 L15 33 M22 33 L18 36 M24 36 L21 39" stroke="#C9BEA8" stroke-width="1.4" stroke-linecap="round"/>
                                        </svg>

                                        {{-- RIGHT 3D CARTOON ARM & WHITE GLOVE (Swinging behind while walking or visible on hover) --}}
                                        <svg
                                            :class="isWalking ? 'opacity-100 translate-x-0 rotate-18' : 'opacity-0 translate-x-2 group-hover:translate-x-0 group-hover:rotate-12 group-hover:opacity-100'"
                                            class="pointer-events-none select-none absolute -right-[34px] top-[39%] z-0 w-[40px] h-[36px] origin-left transition-all duration-300 ease-out drop-shadow-[0_5px_6px_rgba(23,23,23,0.15)]"
                                            viewBox="0 0 64 58"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <g transform="translate(64 0) scale(-1 1)">
                                                <path d="M62 18 L28 30" stroke="#C99100" stroke-width="11" stroke-linecap="round"/>
                                                <path d="M62 17 L28 29" stroke="url(#huhuArmGrad)" stroke-width="8.5" stroke-linecap="round"/>
                                                <path d="M58 15 L31 25" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="2" stroke-linecap="round"/>
                                                <ellipse cx="29" cy="29.5" rx="4.5" ry="7" transform="rotate(-18 29 29.5)" fill="#FFD900" stroke="#FFFFFF" stroke-width="1.8"/>
                                                <path d="M27 25 C21 21 15 22 14 26 C9 25 4 28 5 32 C6 35 10 35 12 35 C7 37 5 41 8 44 C11 46 15 43 17 41 C15 44 16 48 20 48 C24 48 26 43 27 39 C30 37 31 31 27 25 Z" fill="url(#huhuGloveGrad)" stroke="#D4CBB8" stroke-width="1.6" stroke-linejoin="round"/>
                                                <path d="M19 30 L15 33 M22 33 L18 36 M24 36 L21 39" stroke="#C9BEA8" stroke-width="1.4" stroke-linecap="round"/>
                                            </g>
                                        </svg>

                                        {{-- MAIN 3D YELLOW & WHITE RESTAURANT CARD BODY --}}
                                        <article class="relative z-10 flex-1 flex flex-col rounded-[26px] bg-gradient-to-b from-[#FFEA5C] via-[#FFD900] to-[#F5BC00] p-2.5 border-[2.5px] border-white huhu-food-card-3d">
                                            {{-- Top Glossy 3D Highlight Sheen --}}
                                            <div class="pointer-events-none absolute top-1 left-4 right-4 h-1.5 rounded-full bg-white/55 blur-[1px]"></div>

                                            {{-- STOREFRONT VISUAL FRAME (Recessed 3D White Frame) --}}
                                            <a :href="detailUrl(restaurant.slug)" class="relative block rounded-[18px] bg-white p-1.5 shadow-[inset_0_2px_6px_rgba(23,23,23,0.10),0_2px_0_rgba(255,255,255,0.65)]">
                                                <div class="relative overflow-hidden rounded-[13px] bg-[#FFFBE6] aspect-[16/10]">
                                                    <template x-if="resolveImageUrl(restaurant.cover_image) && !coverFailed">
                                                        <img
                                                            :src="resolveImageUrl(restaurant.cover_image)"
                                                            :alt="restaurant.name + ' cover image'"
                                                            x-on:error="coverFailed = true"
                                                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                                            loading="lazy"
                                                            decoding="async"
                                                        />
                                                    </template>

                                                    <template x-if="!resolveImageUrl(restaurant.cover_image) || coverFailed">
                                                        <div class="relative w-full h-full bg-gradient-to-br from-[#FFFBE6] via-[#FFF4B8] to-[#FFE45C]/70 flex items-center justify-center overflow-hidden">
                                                            <div class="pointer-events-none absolute -top-8 -right-8 w-24 h-24 rounded-full bg-[#FFD900]/45"></div>
                                                            <div class="pointer-events-none absolute -bottom-8 -left-6 w-20 h-20 rounded-full bg-[#FF665F]/15"></div>
                                                            <div class="relative z-10 w-14 h-14 rounded-2xl bg-white/95 border border-[#FFD900] shadow-sm flex items-center justify-center">
                                                                <template x-if="resolveImageUrl(restaurant.logo) && !logoFailed">
                                                                    <img
                                                                        :src="resolveImageUrl(restaurant.logo)"
                                                                        :alt="restaurant.name + ' logo'"
                                                                        x-on:error="logoFailed = true"
                                                                        class="w-10 h-10 object-contain rounded-lg"
                                                                        loading="lazy"
                                                                    />
                                                                </template>
                                                                <template x-if="!resolveImageUrl(restaurant.logo) || logoFailed">
                                                                    <span class="font-display font-bold text-lg text-[#171717]" x-text="initials(restaurant.name)"></span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    {{-- Top-Left Approved Partner Badge --}}
                                                    <span class="absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-white/95 backdrop-blur-sm px-2.5 py-0.5 text-[10px] font-extrabold text-[#171717] shadow-sm border border-[#FFD900]/70">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                                                        <span>Approved Partner</span>
                                                    </span>
                                                </div>
                                            </a>

                                            {{-- 3D WHITE INNER CONTENT TRAY --}}
                                            <div class="mt-2 flex-1 flex flex-col justify-between rounded-[18px] bg-gradient-to-b from-white to-[#FFFDF4] p-3.5 border border-white shadow-[0_3px_0_rgba(217,159,0,0.30),inset_0_1.5px_0_#FFFFFF]">
                                                <div>
                                                    <h3 class="font-display font-bold text-base sm:text-[17px] leading-snug text-[#171717] truncate group-hover:text-[#FF665F] transition-colors">
                                                        <a :href="detailUrl(restaurant.slug)" x-text="restaurant.name"></a>
                                                    </h3>
                                                    <div class="text-[11px] font-semibold text-[#9A8B63] truncate mt-0.5" x-text="'@' + restaurant.slug"></div>
                                                    <p
                                                        class="mt-1.5 text-xs text-[#777777] leading-snug line-clamp-2"
                                                        x-text="restaurant.description || 'Approved HuHu local restaurant partner serving freshly prepared meals.'"
                                                    ></p>

                                                    <template x-if="restaurant.phone">
                                                        <div class="mt-2 inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#171717]/75">
                                                            <svg class="w-3 h-3 text-[#FF665F] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                                            </svg>
                                                            <span x-text="restaurant.phone"></span>
                                                        </div>
                                                    </template>
                                                </div>

                                                <div class="mt-3 pt-2.5 border-t border-[#F4EFE0] flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#9A8B63]">HuHu Verified</span>
                                                    <a
                                                        :href="detailUrl(restaurant.slug)"
                                                        class="inline-flex items-center gap-1 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-xs px-3 py-1.5 shadow-[0_2px_0_#000000] active:translate-y-0.5 active:shadow-[0_1px_0_#000000] transition-all"
                                                    >
                                                        <span>View Details</span>
                                                        <span aria-hidden="true">&rarr;</span>
                                                    </a>
                                                </div>
                                            </div>
                                        </article>

                                        {{-- 3D HUNGRY PERSON HANDS (Pixel-Smooth Front Layer) --}}
                                        <img
                                            src="{{ asset('images/huhu-hungry-hands-3d.png') }}"
                                            alt=""
                                            aria-hidden="true"
                                            class="pointer-events-none select-none absolute -top-[84px] sm:-top-[87px] lg:-top-[91px] right-2 z-30 w-[96px] sm:w-[100px] lg:w-[104px] h-auto huhu-kid-reveal drop-shadow-[0_3px_4px_rgba(23,23,23,0.30)]"
                                            loading="lazy"
                                            decoding="async"
                                        />

                                        {{-- STANDING / WALKING 3D CARTOON LEGS & YELLOW-WHITE SHOES (Both shoes point LEFT while walking!) --}}
                                        <div
                                            :class="isWalking ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3 group-hover:translate-y-0 group-hover:opacity-100'"
                                            class="pointer-events-none select-none absolute -bottom-[35px] left-1/2 -translate-x-1/2 z-0 flex items-end justify-center gap-9 transition-all duration-300 ease-out"
                                        >
                                            <svg
                                                :class="isWalking ? 'huhu-walk-leg-left' : ''"
                                                class="w-9 h-10 drop-shadow-[0_5px_5px_rgba(23,23,23,0.15)]"
                                                viewBox="0 0 46 50"
                                                fill="none"
                                                aria-hidden="true"
                                            >
                                                <rect x="20" y="0" width="9" height="27" rx="4.5" fill="url(#huhuLegGrad)" stroke="#C99100" stroke-width="1.3"/>
                                                <path d="M23 3 V23" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="1.8" stroke-linecap="round"/>
                                                <path d="M31 26 C31 24 20 24 19 27 C17 31 6 31 5 39 C5 43 9 45 15 45 H31 C35 45 36 42 35 37 L31 26 Z" fill="#FFD900" stroke="#D99F00" stroke-width="1.6" stroke-linejoin="round"/>
                                                <path d="M10 35 C12 33 17 32 21 32" stroke="#FFFFFF" stroke-opacity="0.7" stroke-width="2" stroke-linecap="round"/>
                                                <rect x="4.5" y="40" width="31" height="6" rx="3" fill="#FFFFFF" stroke="#DDD6C5" stroke-width="1.4"/>
                                            </svg>

                                            <svg
                                                :class="isWalking ? 'huhu-walk-leg-right' : '-scale-x-100'"
                                                class="w-9 h-10 drop-shadow-[0_5px_5px_rgba(23,23,23,0.15)]"
                                                viewBox="0 0 46 50"
                                                fill="none"
                                                aria-hidden="true"
                                            >
                                                <rect x="20" y="0" width="9" height="27" rx="4.5" fill="url(#huhuLegGrad)" stroke="#C99100" stroke-width="1.3"/>
                                                <path d="M23 3 V23" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="1.8" stroke-linecap="round"/>
                                                <path d="M31 26 C31 24 20 24 19 27 C17 31 6 31 5 39 C5 43 9 45 15 45 H31 C35 45 36 42 35 37 L31 26 Z" fill="#FFD900" stroke="#D99F00" stroke-width="1.6" stroke-linejoin="round"/>
                                                <path d="M10 35 C12 33 17 32 21 32" stroke="#FFFFFF" stroke-opacity="0.7" stroke-width="2" stroke-linecap="round"/>
                                                <rect x="4.5" y="40" width="31" height="6" rx="3" fill="#FFFFFF" stroke="#DDD6C5" stroke-width="1.4"/>
                                            </svg>

                                            {{-- Tiny Cartoon Walking Dust Puffs Behind Shoes --}}
                                            <div x-show="isWalking" class="pointer-events-none absolute -right-5 bottom-0 flex items-center gap-1">
                                                <span class="w-3.5 h-3.5 rounded-full bg-[#F3E6C8] blur-[0.5px] huhu-dust-puff"></span>
                                                <span class="w-2.5 h-2.5 rounded-full bg-[#FFFDF8] blur-[0.5px] huhu-dust-puff-delayed"></span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Soft Ground Contact Shadow beneath the Standing/Walking Shoes --}}
                                    <div
                                        :class="isWalking ? 'opacity-100 scale-95' : 'opacity-0 group-hover:scale-90 group-hover:opacity-100'"
                                        class="pointer-events-none mx-auto mt-7 w-2/3 h-3 rounded-full bg-[#171717]/10 blur-md transition-all duration-300 ease-out"
                                    ></div>
                                </div>
                            </template>
                        </div>
                    </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- =========================================================
             6. WHY CHOOSE HUHU? & ABOUT US (#about) — TACTILE BENTO PROMISE BOARD
        ========================================================== --}}
        <section id="about" class="py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="relative overflow-hidden rounded-[32px] sm:rounded-[38px] bg-white border border-[#ECE8DE] shadow-huhu-soft px-5 py-8 sm:px-8 sm:py-12 lg:px-12 lg:py-14">
                    {{-- Subtle Ambient Brand Glows & Dot Texture --}}
                    <div class="pointer-events-none absolute inset-0 huhu-hero-dots opacity-20"></div>
                    <div class="pointer-events-none absolute -top-28 -left-24 w-72 h-72 rounded-full bg-[#FFD900]/25 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-28 -right-24 w-80 h-80 rounded-full bg-[#FF665F]/12 blur-3xl"></div>

                    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                        {{-- Left Editorial Story + 3D Charcoal Customer Spotlight --}}
                        <div class="lg:col-span-5">
                            <span class="inline-flex items-center gap-1.5 -rotate-2 rounded-xl bg-[#FFD900] border border-[#171717]/15 px-3 py-1 text-[11px] font-extrabold text-[#171717] shadow-[0_3px_0_#171717] mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                                <span>About Us</span>
                            </span>

                            <h2 class="font-display font-bold text-3xl sm:text-4xl lg:text-[42px] text-[#171717] tracking-tight leading-[1.1]">
                                Why Choose
                                <span class="inline-block rotate-1 rounded-2xl bg-[#171717] text-[#FFD900] px-3 py-0.5 ml-1 shadow-[0_4px_0_#FF665F]">
                                    HuHu?
                                </span>
                            </h2>

                            <p class="mt-4 text-sm sm:text-[15px] text-[#666666] leading-relaxed">
                                HuHu was built to connect hungry customers, passionate local restaurants, and dedicated delivery riders into one friendly, transparent food ordering platform.
                            </p>

                            {{-- Signature 3D Charcoal "Built for Everyday Happiness" Card --}}
                            <div class="relative mt-7 rounded-[26px] bg-[#171717] text-white p-5 border-2 border-[#262626] shadow-[0_7px_0_#FFD900,0_20px_34px_-12px_rgba(23,23,23,0.28)] overflow-hidden">
                                <div class="pointer-events-none absolute -right-10 -bottom-10 w-36 h-36 rounded-full bg-[#FFD900]/15 blur-xl"></div>

                                <div class="relative z-10 flex items-center gap-4">
                                    <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-[#FFE84D] via-[#FFD900] to-[#FFC400] p-2 border-2 border-white shadow-md -rotate-3 shrink-0 flex items-center justify-center">
                                        <img
                                            src="{{ asset('images/huhu-role-customer.png') }}"
                                            alt="Happy HuHu customer using smartphone"
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase tracking-wider text-[#FFD900]">
                                            <span>★</span>
                                            <span>Our Promise</span>
                                        </span>
                                        <div class="font-display font-bold text-lg text-white leading-snug mt-0.5">
                                            Built for Everyday Happiness
                                        </div>
                                        <p class="text-xs text-white/70 mt-1 leading-relaxed">
                                            Clean ordering, clear delivery times, and friendly doorstep service every time.
                                        </p>
                                    </div>
                                </div>

                                {{-- Mini Trust Tags Strip --}}
                                <div class="relative z-10 mt-4 pt-3.5 border-t border-white/10 flex flex-wrap gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-white/90">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900]"></span>
                                        Clean Ordering
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-white/90">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                                        Clear ETAs
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-white/90">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900]"></span>
                                        Doorstep Care
                                    </span>
                                </div>
                            </div>

                            <div class="mt-6">
                                <a
                                    href="{{ route('about') }}"
                                    class="inline-flex items-center gap-2 text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors"
                                >
                                    <span>Learn More About HuHu</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>

                        {{-- Right Staggered 4-Pillar 3D Tactile Bento Grid --}}
                        <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-5 items-start sm:pb-6">
                            {{-- Pillar 01: Sunny 3D Yellow Feature Card --}}
                            <div class="group relative overflow-hidden rounded-[26px] bg-gradient-to-b from-[#FFEA5C] via-[#FFD900] to-[#F5BC00] border-2 border-white p-6 shadow-[0_6px_0_#D99F00,0_18px_28px_-10px_rgba(23,23,23,0.16)] hover:-translate-y-1.5 transition-all duration-300">
                                <span class="pointer-events-none absolute -top-2 right-4 font-display font-bold text-6xl text-[#171717]/[0.08] select-none" aria-hidden="true">01</span>

                                <div class="relative z-10 flex items-center justify-between mb-4">
                                    <span class="w-12 h-12 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shadow-md group-hover:scale-105 group-hover:-rotate-6 transition-transform duration-300">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                    </span>
                                    <span class="inline-flex items-center rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-extrabold text-[#171717] shadow-xs">
                                        Express Dispatch
                                    </span>
                                </div>

                                <h3 class="relative z-10 font-display font-bold text-xl text-[#171717]">Lightning-Fast Delivery</h3>
                                <p class="relative z-10 mt-1.5 text-sm text-[#171717]/80 leading-relaxed font-medium">
                                    Smart rider dispatch gets meals from kitchen to your doorstep hot and fresh.
                                </p>
                            </div>

                            {{-- Pillar 02: Ceramic 3D White Card with Live Coral Beacon (Staggered) --}}
                            <div class="group relative overflow-hidden sm:mt-6 rounded-[26px] bg-[#FFFDF8] border-2 border-[#ECE8DE] p-6 shadow-[0_6px_0_#E6DFCE,0_16px_26px_-10px_rgba(23,23,23,0.10)] hover:border-[#FFD900] hover:-translate-y-1.5 transition-all duration-300">
                                <span class="pointer-events-none absolute -top-2 right-4 font-display font-bold text-6xl text-[#171717]/[0.05] select-none" aria-hidden="true">02</span>

                                <div class="relative z-10 flex items-center justify-between mb-4">
                                    <span class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] text-[#171717] inline-flex items-center justify-center shadow-xs group-hover:scale-105 group-hover:rotate-6 transition-transform duration-300">
                                        <svg class="w-5 h-5 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF2F1] border border-[#FF665F]/30 px-2.5 py-1 text-[10px] font-extrabold text-[#171717]">
                                        <span class="relative flex h-2 w-2">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#FF665F]"></span>
                                        </span>
                                        <span>Live Tracking</span>
                                    </span>
                                </div>

                                <h3 class="relative z-10 font-display font-bold text-xl text-[#171717]">Real-Time Updates</h3>
                                <p class="relative z-10 mt-1.5 text-sm text-[#777777] leading-relaxed">
                                    Follow every milestone clearly from order confirmation to your rider's arrival.
                                </p>
                            </div>

                            {{-- Pillar 03: Ceramic White Card with Warm Yellow 3D Rim --}}
                            <div class="group relative overflow-hidden rounded-[26px] bg-[#FFFDF8] border-2 border-[#FFD900]/80 p-6 shadow-[0_6px_0_#E8C63D,0_16px_26px_-10px_rgba(23,23,23,0.10)] hover:-translate-y-1.5 transition-all duration-300">
                                <span class="pointer-events-none absolute -top-2 right-4 font-display font-bold text-6xl text-[#FFD900]/25 select-none" aria-hidden="true">03</span>

                                <div class="relative z-10 flex items-center justify-between mb-4">
                                    <span class="w-12 h-12 rounded-2xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shadow-xs group-hover:scale-105 group-hover:-rotate-6 transition-transform duration-300">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                    </span>
                                    <span class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-1 text-[10px] font-extrabold text-[#171717]">
                                        Verified Kitchens
                                    </span>
                                </div>

                                <h3 class="relative z-10 font-display font-bold text-xl text-[#171717]">Trusted Local Partners</h3>
                                <p class="relative z-10 mt-1.5 text-sm text-[#777777] leading-relaxed">
                                    Quality-focused kitchens and verified riders committed to care and hygiene.
                                </p>
                            </div>

                            {{-- Pillar 04: 3D Charcoal Card with Coral Extrusion Lip (Staggered) --}}
                            <div class="group relative overflow-hidden sm:mt-6 rounded-[26px] bg-[#171717] text-white border-2 border-[#2A2A2A] p-6 shadow-[0_6px_0_#FF665F,0_18px_30px_-10px_rgba(23,23,23,0.28)] hover:-translate-y-1.5 transition-all duration-300">
                                <span class="pointer-events-none absolute -top-2 right-4 font-display font-bold text-6xl text-white/[0.06] select-none" aria-hidden="true">04</span>

                                <div class="relative z-10 flex items-center justify-between mb-4">
                                    <span class="w-12 h-12 rounded-2xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shadow-md group-hover:scale-105 group-hover:rotate-6 transition-transform duration-300">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </span>
                                    <span class="inline-flex items-center rounded-full bg-white/10 border border-white/15 px-2.5 py-1 text-[10px] font-extrabold text-[#FFD900]">
                                        24/7 Care
                                    </span>
                                </div>

                                <h3 class="relative z-10 font-display font-bold text-xl text-white">Friendly Support</h3>
                                <p class="relative z-10 mt-1.5 text-sm text-white/75 leading-relaxed">
                                    Helpful assistance whenever you need a hand with an order, menu, or delivery.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             7. BECOME A RESTAURANT PARTNER & BECOME A DELIVERY PARTNER
        ========================================================== --}}
        <x-growth-public-displays />
        <section id="partners" class="py-14 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
                    {{-- Become a Restaurant Partner --}}
                    <div class="relative overflow-hidden rounded-[30px] bg-[#FFD900] p-7 sm:p-9 shadow-huhu-soft flex flex-col sm:flex-row items-center gap-6">
                        <div class="pointer-events-none absolute -top-12 -right-12 w-40 h-40 rounded-full bg-[#FFC400]/75"></div>

                        <div class="relative z-10 w-36 h-36 sm:w-40 sm:h-40 rounded-3xl bg-white/90 p-3 shadow-sm shrink-0 flex items-center justify-center">
                            <img
                                src="{{ asset('images/huhu-role-restaurant.png') }}"
                                alt="HuHu restaurant storefront and friendly owner"
                                class="w-full h-full object-contain"
                                loading="lazy"
                            />
                        </div>

                        <div class="relative z-10 text-center sm:text-left">
                            <span class="inline-block rounded-full bg-white px-3 py-1 text-[11px] font-bold text-[#171717] mb-3">
                                For Restaurants
                            </span>
                            <h2 class="font-display font-bold text-2xl sm:text-[26px] leading-tight text-[#171717]">
                                Become a Restaurant Partner
                            </h2>
                            <p class="mt-2 text-sm text-[#171717]/80 leading-relaxed">
                                Reach hungry neighbors, manage menus and orders smoothly, and grow your kitchen with HuHu.
                            </p>
                            <div class="mt-5">
                                @auth
                                    <a href="{{ $dashboardUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all">
                                        <span>Go to Dashboard</span>
                                    </a>
                                @else
                                    <button
                                        type="button"
                                        @click="openRoleWithPreselect('restaurant')"
                                        class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                                    >
                                        <span>Partner With HuHu</span>
                                        <svg class="w-4 h-4 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                        </svg>
                                    </button>
                                @endauth
                            </div>
                        </div>
                    </div>

                    {{-- Become a Delivery Partner --}}
                    <div class="relative overflow-hidden rounded-[30px] bg-[#171717] text-white p-7 sm:p-9 shadow-huhu-soft flex flex-col sm:flex-row items-center gap-6">
                        <div class="pointer-events-none absolute -bottom-14 -right-10 w-44 h-44 rounded-full bg-[#FFD900]/15"></div>

                        <div class="relative z-10 w-36 h-36 sm:w-40 sm:h-40 rounded-3xl bg-[#FFFDF8] p-3 shadow-sm shrink-0 flex items-center justify-center">
                            <img
                                src="{{ asset('images/huhu-rider-mascot.png') }}"
                                alt="HuHu delivery rider wearing yellow uniform and helmet on yellow scooter"
                                class="w-full h-full object-contain"
                                loading="lazy"
                            />
                        </div>

                        <div class="relative z-10 text-center sm:text-left">
                            <span class="inline-block rounded-full bg-[#FFD900] px-3 py-1 text-[11px] font-bold text-[#171717] mb-3">
                                For Delivery Riders
                            </span>
                            <h2 class="font-display font-bold text-2xl sm:text-[26px] leading-tight text-white">
                                Become a Delivery Partner
                            </h2>
                            <p class="mt-2 text-sm text-white/75 leading-relaxed">
                                Ride on your own schedule, earn reliably, and deliver happiness across your city with HuHu.
                            </p>
                            <div class="mt-5">
                                @auth
                                    <a href="{{ $dashboardUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3 transition-all">
                                        <span>Go to Dashboard</span>
                                    </a>
                                @else
                                    <button
                                        type="button"
                                        @click="openRoleWithPreselect('delivery_biker')"
                                        class="inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] active:scale-[0.99] text-[#171717] font-bold text-sm px-6 py-3 transition-all"
                                    >
                                        <span>Ride With HuHu</span>
                                        <svg class="w-4 h-4 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                        </svg>
                                    </button>
                                @endauth
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             8. CONTACT SECTION (#contact)
        ========================================================== --}}
        <section id="contact" class="py-12 sm:py-16 bg-white border-t border-[#ECE8DE]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="rounded-[28px] bg-[#FFFDF8] border border-[#ECE8DE] p-7 sm:p-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
                    <div class="max-w-xl">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-3">
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                            Contact HuHu
                        </span>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                            Have Questions? We're Here to Help!
                        </h2>
                        <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                            Reach out to our customer care, restaurant onboarding, or rider support teams anytime.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3 sm:gap-4 text-sm font-semibold text-[#171717]">
                        <div class="inline-flex items-center gap-2.5 rounded-2xl bg-white border border-[#ECE8DE] px-4 py-3">
                            <svg class="w-4 h-4 text-[#FF665F] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span>support@huhu-delivery.example</span>
                        </div>
                        <a
                            href="{{ route('contact') }}#contact"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold px-5 py-3 shadow-huhu-btn transition-all"
                        >
                            <span>Contact Support</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        window.huhuFeaturedPull = function () {
            const clamp01 = (v) => Math.max(0, Math.min(1, v));
            const easeOutCubic = (x) => 1 - Math.pow(1 - clamp01(x), 3);
            const lerp = (a, b, t) => a + (b - a) * clamp01(t);

            return {
                phase: 'armed', // 'armed' | 'pulling' | 'done'
                reducedMotion: false,
                timelineT: 0,
                pullMaxShift: 290,
                cols: 3,
                rafId: null,
                observer: null,
                startTime: 0,
                durationMs: 2800,

                // Foodie & Rope Live Physics State
                showFoodie: false,
                isWalking: false,
                vanishPoof: false,
                foodieOpacity: 0,
                foodieX: 14,
                foodieLean: -4,
                foodieScale: 1,
                foodieCallout: 'HEAVE!',
                tugTension: 0,
                ropeOpacity: 0,
                ropeSag: 22,
                ropePaths: [],
                ropeKnots: [],

                initPullObserver() {
                    this.reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    this.updateViewportMetrics();

                    if (this.reducedMotion) {
                        this.phase = 'done';
                        this.timelineT = 1;
                        return;
                    }

                    // Re-check immediately once restaurant API finishes loading
                    this.$watch('loading', (isLoading) => {
                        if (!isLoading) {
                            this.$nextTick(() => this.onViewportChange());
                        }
                    });

                    // IntersectionObserver triggers immediately when user arrives at Featured Restaurants
                    if ('IntersectionObserver' in window && this.$refs.cardsAnchor) {
                        this.observer = new IntersectionObserver(
                            () => this.onViewportChange(),
                            { threshold: [0, 0.12, 0.25, 0.5] }
                        );
                        this.observer.observe(this.$refs.cardsAnchor);
                    }

                    this.$nextTick(() => this.onViewportChange());
                },

                updateViewportMetrics() {
                    const vw = window.innerWidth || 1280;
                    if (vw < 640) {
                        this.cols = 1;
                        this.pullMaxShift = 145;
                    } else if (vw < 1024) {
                        this.cols = 2;
                        this.pullMaxShift = 210;
                    } else {
                        this.cols = 3;
                        this.pullMaxShift = 290;
                    }
                },

                onViewportChange() {
                    if (this.reducedMotion || !this.$refs.cardsAnchor || !this.$el) {
                        return;
                    }

                    this.updateViewportMetrics();

                    const vh = window.innerHeight || 800;
                    const secRect = this.$el.getBoundingClientRect();
                    const anchorRect = this.$refs.cardsAnchor.getBoundingClientRect();

                    // Re-arm ONLY after the entire Featured Restaurants section has completely left the screen
                    if (secRect.top >= vh * 1.05 || secRect.bottom <= -50) {
                        if (this.phase === 'done') {
                            this.phase = 'armed';
                            this.timelineT = 0;
                            this.showFoodie = false;
                            this.isWalking = false;
                            this.vanishPoof = false;
                            this.ropePaths = [];
                            this.ropeKnots = [];
                        }
                        return;
                    }

                    // Trigger the realistic tug-of-war RIGHT when the user arrives at the Featured Restaurants cards
                    const arrivedAtCards = anchorRect.top <= vh * 0.78 && anchorRect.bottom >= vh * 0.24;
                    if (this.phase === 'armed' && arrivedAtCards && !this.loading && !this.error && this.visibleRestaurants.length > 0) {
                        this.startPullSequence();
                    } else if (this.phase === 'pulling') {
                        this.computeRopes();
                    }
                },

                startPullSequence() {
                    if (this.rafId) {
                        cancelAnimationFrame(this.rafId);
                        this.rafId = null;
                    }

                    this.phase = 'pulling';
                    this.showFoodie = true;
                    this.timelineT = 0;
                    this.startTime = performance.now();

                    this.applyFrame(0);
                    this.$nextTick(() => this.computeRopes());

                    const step = (now) => {
                        if (this.phase !== 'pulling') {
                            return;
                        }
                        const t = clamp01((now - this.startTime) / this.durationMs);
                        this.applyFrame(t);
                        this.computeRopes();

                        if (t < 1) {
                            this.rafId = requestAnimationFrame(step);
                        } else {
                            this.finishPullSequence();
                        }
                    };

                    this.rafId = requestAnimationFrame(step);
                },

                finishPullSequence() {
                    if (this.rafId) {
                        cancelAnimationFrame(this.rafId);
                        this.rafId = null;
                    }
                    this.phase = 'done';
                    this.timelineT = 1;
                    this.showFoodie = false;
                    this.isWalking = false;
                    this.vanishPoof = false;
                    this.tugTension = 0;
                    this.foodieOpacity = 0;
                    this.ropeOpacity = 0;
                    this.ropePaths = [];
                    this.ropeKnots = [];
                },

                // Piecewise 3-heave physical motion curve (0 = staged right, 1 = arrived at normal 0px position)
                evalCardMove(t) {
                    if (t <= 0.08) return 0;
                    // Heave 1: heavy first yank
                    if (t <= 0.33) return easeOutCubic((t - 0.08) / 0.25) * 0.34;
                    // Quick regrip breath (tiny glide)
                    if (t <= 0.41) return lerp(0.34, 0.36, (t - 0.33) / 0.08);
                    // Heave 2: strong mid-pull
                    if (t <= 0.65) return 0.36 + easeOutCubic((t - 0.41) / 0.24) * 0.39;
                    // Final regrip brace
                    if (t <= 0.71) return lerp(0.75, 0.77, (t - 0.65) / 0.06);
                    // Heave 3: final pull into normal slot with tiny realistic cushion overshoot
                    if (t <= 0.86) return 0.77 + easeOutCubic((t - 0.71) / 0.15) * 0.245;
                    // Soft landing settle back to exact 0px
                    if (t <= 0.92) return lerp(1.015, 1.0, (t - 0.86) / 0.06);
                    return 1.0;
                },

                applyFrame(t) {
                    this.timelineT = t;
                    this.isWalking = t >= 0.08 && t < 0.87;
                    this.vanishPoof = t >= 0.88 && t <= 0.97;

                    // Foodie opacity: quick snap-in on arrival, vanishes cleanly once cards arrive
                    if (t < 0.08) {
                        this.foodieOpacity = lerp(0, 1, t / 0.08);
                    } else if (t > 0.88) {
                        this.foodieOpacity = lerp(1, 0, (t - 0.88) / 0.12);
                    } else {
                        this.foodieOpacity = 1;
                    }

                    // Rope opacity: snaps in immediately, drops slack and disappears right on arrival
                    if (t < 0.07) {
                        this.ropeOpacity = lerp(0, 1, t / 0.07);
                    } else if (t > 0.86) {
                        this.ropeOpacity = lerp(1, 0, (t - 0.86) / 0.09);
                    } else {
                        this.ropeOpacity = 1;
                    }

                    // Foodie horizontal retreat, body lean, tension & realistic catenary rope sag
                    if (t <= 0.08) {
                        const p = t / 0.08;
                        this.foodieX = lerp(24, 14, p);
                        this.foodieLean = lerp(-2, -9, p);
                        this.foodieScale = lerp(0.88, 1, p);
                        this.tugTension = lerp(0.2, 0.85, p);
                        this.ropeSag = lerp(24, 3, p);
                        this.foodieCallout = 'HEAVE!';
                    } else if (t <= 0.33) {
                        const p = easeOutCubic((t - 0.08) / 0.25);
                        this.foodieX = lerp(14, -14, p);
                        this.foodieLean = lerp(-10, -14, Math.sin(p * Math.PI));
                        this.foodieScale = 1;
                        this.tugTension = 1;
                        this.ropeSag = 1.5;
                        this.foodieCallout = 'HEAVE!';
                    } else if (t <= 0.41) {
                        const p = (t - 0.33) / 0.08;
                        this.foodieX = lerp(-14, -8, p);
                        this.foodieLean = lerp(-11, -5, p);
                        this.foodieScale = 1;
                        this.tugTension = 0.25;
                        this.ropeSag = lerp(2, 15, Math.sin(p * Math.PI));
                        this.foodieCallout = 'SO HUNGRY!';
                    } else if (t <= 0.65) {
                        const p = easeOutCubic((t - 0.41) / 0.24);
                        this.foodieX = lerp(-8, -42, p);
                        this.foodieLean = lerp(-11, -15, Math.sin(p * Math.PI));
                        this.foodieScale = 1;
                        this.tugTension = 1;
                        this.ropeSag = 1;
                        this.foodieCallout = 'SO HUNGRY!';
                    } else if (t <= 0.71) {
                        const p = (t - 0.65) / 0.06;
                        this.foodieX = lerp(-42, -36, p);
                        this.foodieLean = lerp(-11, -6, p);
                        this.foodieScale = 1;
                        this.tugTension = 0.3;
                        this.ropeSag = lerp(2, 11, Math.sin(p * Math.PI));
                        this.foodieCallout = "GOT 'EM!";
                    } else if (t <= 0.87) {
                        const p = easeOutCubic((t - 0.71) / 0.16);
                        this.foodieX = lerp(-36, -74, p);
                        this.foodieLean = lerp(-12, -14, Math.sin(p * Math.PI));
                        this.foodieScale = 1;
                        this.tugTension = 0.95;
                        this.ropeSag = 1.5;
                        this.foodieCallout = "GOT 'EM!";
                    } else {
                        const p = easeOutCubic((t - 0.87) / 0.13);
                        this.foodieX = lerp(-74, -148, p);
                        this.foodieLean = lerp(-10, -4, p);
                        this.foodieScale = lerp(1, 0.78, p);
                        this.tugTension = 0;
                        this.ropeSag = lerp(3, 30, p);
                        this.foodieCallout = 'YUM!';
                    }
                },

                foodieContainerStyle() {
                    const op = this.foodieOpacity.toFixed(3);
                    const x = this.foodieX.toFixed(1);
                    const lean = this.foodieLean.toFixed(1);
                    const sc = this.foodieScale.toFixed(3);
                    return `opacity: ${op}; transform: translate3d(${x}px, 0px, 0px) rotate(${lean}deg) scale(${sc}); transform-origin: 48% 92%;`;
                },

                cardPullStyle(idx) {
                    if (this.reducedMotion || this.phase === 'done') {
                        return '';
                    }
                    if (this.phase === 'armed') {
                        const stagger = (idx % this.cols) * 26;
                        return `transform: translate3d(${this.pullMaxShift + stagger}px, 0px, 0px);`;
                    }

                    // Chain-reaction lag across columns so front card tugs the next card smoothly
                    const colIdx = idx % this.cols;
                    const delay = colIdx * 0.028;
                    const tCol = clamp01((this.timelineT - delay) / (1 - delay));
                    const move = this.evalCardMove(tCol);
                    const stagger = colIdx * 24;
                    const shift = (1 - move) * (this.pullMaxShift + stagger);
                    return `transform: translate3d(${shift.toFixed(1)}px, 0px, 0px);`;
                },

                computeRopes() {
                    if (!this.showFoodie || !this.$refs.pullStage || !this.$refs.foodieHands) {
                        this.ropePaths = [];
                        this.ropeKnots = [];
                        return;
                    }

                    const stageRect = this.$refs.pullStage.getBoundingClientRect();
                    if (stageRect.width <= 0 || stageRect.height <= 0) {
                        return;
                    }

                    const handsRect = this.$refs.foodieHands.getBoundingClientRect();
                    if (handsRect.left === 0 && handsRect.top === 0) {
                        return;
                    }
                    const hx = handsRect.left - stageRect.left;
                    const hy = handsRect.top - stageRect.top;

                    const leftHooks = Array.from(this.$refs.pullStage.querySelectorAll('[data-pull-left]'));
                    const rightHooks = Array.from(this.$refs.pullStage.querySelectorAll('[data-pull-right]'));

                    if (!leftHooks.length) {
                        this.ropePaths = [];
                        this.ropeKnots = [];
                        return;
                    }

                    const cards = leftHooks.map((el, i) => {
                        const lr = el.getBoundingClientRect();
                        const rr = rightHooks[i] ? rightHooks[i].getBoundingClientRect() : lr;
                        return {
                            lx: lr.left + lr.width / 2 - stageRect.left,
                            ly: lr.top + lr.height / 2 - stageRect.top,
                            rx: rr.left + rr.width / 2 - stageRect.left,
                            ry: rr.top + rr.height / 2 - stageRect.top,
                        };
                    });

                    // Group hooks into visual grid rows
                    const rows = [];
                    cards.forEach((c) => {
                        const existing = rows.find((r) => Math.abs(r.y - c.ly) < 95);
                        if (existing) {
                            existing.items.push(c);
                        } else {
                            rows.push({ y: c.ly, items: [c] });
                        }
                    });

                    const maxRows = this.cols === 1 ? 1 : 2;
                    const paths = [];
                    const knots = [];

                    const addSegment = (x1, y1, x2, y2, sag) => {
                        const mx = (x1 + x2) / 2;
                        const my = (y1 + y2) / 2 + sag;
                        const d = `M ${x1.toFixed(1)} ${y1.toFixed(1)} Q ${mx.toFixed(1)} ${my.toFixed(1)} ${x2.toFixed(1)} ${y2.toFixed(1)}`;
                        const shadowD = `M ${x1.toFixed(1)} ${(y1 + 5).toFixed(1)} Q ${mx.toFixed(1)} ${(my + 6).toFixed(1)} ${x2.toFixed(1)} ${(y2 + 5).toFixed(1)}`;
                        paths.push({ d, shadowD });
                    };

                    rows.slice(0, maxRows).forEach((row, rIdx) => {
                        row.items.sort((a, b) => a.lx - b.lx);
                        const lead = row.items[0];
                        if (!lead) return;

                        // Main tug rope from Foodie's clenched fists -> Row's lead card hook
                        if (lead.lx > hx - 6) {
                            const rowSag = rIdx === 0 ? this.ropeSag : this.ropeSag + 10;
                            addSegment(hx, hy, lead.lx, lead.ly, rowSag);
                            knots.push({ x: lead.lx, y: lead.ly });
                        }

                        // Inter-card linking ropes pulling the rest of the row like a food caravan
                        for (let j = 1; j < row.items.length; j++) {
                            const prev = row.items[j - 1];
                            const curr = row.items[j];
                            if (curr.lx > prev.rx - 6) {
                                addSegment(prev.rx, prev.ry, curr.lx, curr.ly, this.ropeSag * 0.45);
                                knots.push({ x: prev.rx, y: prev.ry });
                                knots.push({ x: curr.lx, y: curr.ly });
                            }
                        }
                    });

                    this.ropePaths = paths;
                    this.ropeKnots = knots;
                },
            };
        };
    </script>
</x-public-layout>
