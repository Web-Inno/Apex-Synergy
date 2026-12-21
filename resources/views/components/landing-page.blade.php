<div
    x-data="{
        mobileMenuOpen: false,
        activeCategory: 'all',
        categories: [
            { id: 'all', name: 'All Cravings', count: '6 Collections' },
            { id: 'rice', name: 'Rice Bowls', count: 'Warm & Hearty' },
            { id: 'noodles', name: 'Noodles & Soup', count: 'Freshly Simmered' },
            { id: 'local', name: 'Local Favorites', count: 'City Classics' },
            { id: 'healthy', name: 'Healthy Bowls', count: 'Light & Crisp' },
            { id: 'bakery', name: 'Bakery & Cafe', count: 'Sweet & Fresh' },
            { id: 'drinks', name: 'Drinks & Tea', count: 'Chilled & Brewed' },
        ],
        restaurants: [
            {
                name: 'Golden Bowl Kitchen',
                category: 'rice',
                categoryLabel: 'Rice Bowls',
                eta: '15–25 min',
                rating: '4.9',
                badge: 'Popular Pick',
                tagline: 'Signature warm rice bowls, savory glazes, and comforting home-style meals.',
            },
            {
                name: 'Sunny Noodle House',
                category: 'noodles',
                categoryLabel: 'Noodles & Soup',
                eta: '20–30 min',
                rating: '4.8',
                badge: 'Fast Prep',
                tagline: 'Hand-pulled noodles, rich slow-simmered broths, and aromatic stir-fries.',
            },
            {
                name: 'Spice Street Kitchen',
                category: 'local',
                categoryLabel: 'Local Favorites',
                eta: '18–28 min',
                rating: '4.9',
                badge: 'Top Rated',
                tagline: 'Beloved neighborhood recipes cooked fresh to order every day.',
            },
            {
                name: 'Fresh Leaf Bistro',
                category: 'healthy',
                categoryLabel: 'Healthy Bowls',
                eta: '15–20 min',
                rating: '4.8',
                badge: 'Fresh Daily',
                tagline: 'Crisp seasonal greens, warm grains, and vibrant house-made dressings.',
            },
            {
                name: 'Morning Crumb Bakery',
                category: 'bakery',
                categoryLabel: 'Bakery & Cafe',
                eta: '12–22 min',
                rating: '4.9',
                badge: 'Freshly Baked',
                tagline: 'Artisanal pastries, toasted sandwiches, and smooth specialty coffee.',
            },
            {
                name: 'Citrus & Tea Bar',
                category: 'drinks',
                categoryLabel: 'Drinks & Tea',
                eta: '10–18 min',
                rating: '4.7',
                badge: 'Quick Sip',
                tagline: 'Hand-shaken fruit teas, cold brews, and refreshing seasonal coolers.',
            },
        ],
        get filteredRestaurants() {
            if (this.activeCategory === 'all') return this.restaurants;
            return this.restaurants.filter((r) => r.category === this.activeCategory);
        }
    }"
    class="min-h-screen w-full bg-[#FFFDF8] text-[#171717] flex flex-col overflow-x-hidden"
>
    {{-- =========================================================
         1. STICKY HEADER / NAVIGATION
    ========================================================== --}}
    <header class="sticky top-0 z-40 w-full bg-[#FFFDF8]/95 backdrop-blur-md border-b border-[#171717]/[0.06]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 h-16 sm:h-20 flex items-center justify-between gap-4">
            {{-- HuHu Logo --}}
            <a href="#home" class="inline-flex shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900] rounded-2xl">
                <x-huhu-logo size="sm" :show-tag="true" surface="white" />
            </a>

            {{-- Desktop Navigation Links --}}
            <nav aria-label="Primary Navigation" class="hidden lg:flex items-center gap-7 text-sm font-semibold text-[#171717]/80">
                <a href="#home" class="hover:text-[#171717] transition-colors">Home</a>
                <a href="#restaurants" class="hover:text-[#171717] transition-colors">Restaurants</a>
                <a href="#about" class="hover:text-[#171717] transition-colors">About Us</a>
                <a href="#contact" class="hover:text-[#171717] transition-colors">Contact</a>
            </nav>

            {{-- Desktop Auth Buttons --}}
            <div class="hidden lg:flex items-center gap-3 shrink-0">
                @auth
                    <a
                        href="{{ url('/dashboard') }}"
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
                    <button
                        type="button"
                        @click="openRoleSelection()"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] hover:bg-[#FFC400] active:scale-[0.99] text-[#171717] font-bold text-sm px-6 py-2.5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#171717]"
                    >
                        <span>Sign Up</span>
                    </button>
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
            <nav aria-label="Mobile Navigation" class="flex flex-col space-y-2.5 text-sm font-bold text-[#171717]">
                <a href="#home" @click="mobileMenuOpen = false" class="py-1.5 hover:text-[#FF665F] transition-colors">Home</a>
                <a href="#restaurants" @click="mobileMenuOpen = false" class="py-1.5 hover:text-[#FF665F] transition-colors">Restaurants</a>
                <a href="#about" @click="mobileMenuOpen = false" class="py-1.5 hover:text-[#FF665F] transition-colors">About Us</a>
                <a href="#contact" @click="mobileMenuOpen = false" class="py-1.5 hover:text-[#FF665F] transition-colors">Contact</a>
            </nav>

            <div class="pt-3 border-t border-[#ECE8DE] flex flex-col sm:flex-row gap-2.5">
                @auth
                    <a
                        href="{{ url('/dashboard') }}"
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
                    <button
                        type="button"
                        @click="mobileMenuOpen = false; openRoleSelection()"
                        class="w-full inline-flex items-center justify-center rounded-2xl bg-[#171717] text-white font-bold text-sm py-3 px-5 shadow-huhu-btn"
                    >
                        Sign Up
                    </button>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        {{-- =========================================================
             2. HERO SECTION (#home)
        ========================================================== --}}
        <section id="home" class="relative overflow-hidden bg-[#FFD900]">
            {{-- Organic Yellow Shapes & Coral Brand Accents --}}
            <div class="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[#FFC400]/75"></div>
            <div class="pointer-events-none absolute -bottom-28 right-10 w-96 h-96 rounded-full bg-[#FFC400]/80"></div>
            <span class="pointer-events-none absolute top-16 right-12 w-4 h-4 rounded-full bg-[#FF665F] huhu-float-slow"></span>
            <span class="pointer-events-none absolute bottom-20 left-10 w-3 h-3 rounded-full bg-white huhu-float-delayed"></span>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-10 pb-16 sm:pt-14 sm:pb-20 lg:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-10 lg:gap-12">
                    {{-- Hero Copy Column --}}
                    <div class="lg:col-span-7 text-center lg:text-left huhu-card-enter">
                        <div class="inline-flex items-center gap-2 rounded-full bg-white/90 px-4 py-1.5 text-xs font-bold text-[#171717] shadow-sm mb-5">
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                            <span>HuHu Food Delivery • Fast Delivery, Happy Moments!</span>
                        </div>

                        <h1 class="font-display font-bold text-4xl sm:text-5xl xl:text-[58px] leading-[1.08] tracking-tight text-[#171717]">
                            Delicious Food, Delivered to Your Door!
                        </h1>

                        <p class="mt-4 sm:mt-5 text-base sm:text-lg text-[#171717]/80 max-w-xl mx-auto lg:mx-0 leading-relaxed font-medium">
                            Discover your favorite meals and enjoy fast, reliable delivery with HuHu.
                        </p>

                        {{-- Hero CTA Buttons --}}
                        <div class="mt-7 sm:mt-8 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5">
                            @auth
                                <a
                                    href="{{ url('/dashboard') }}"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-base px-8 py-4 shadow-huhu-btn transition-all"
                                >
                                    <span>Go to Dashboard</span>
                                    <svg class="w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                    </svg>
                                </a>
                            @else
                                <button
                                    type="button"
                                    @click="openRoleSelection()"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-base px-8 py-4 shadow-huhu-btn transition-all focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-[#FFD900]"
                                >
                                    <span>Get Started</span>
                                    <svg class="w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                    </svg>
                                </button>
                            @endauth

                            <a
                                href="#restaurants"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-white hover:bg-[#FFFDF8] text-[#171717] font-bold text-base px-7 py-4 shadow-sm border border-white/80 transition-all"
                            >
                                <span>Explore Restaurants</span>
                                <svg class="w-4 h-4 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </a>
                        </div>

                        {{-- Key Platform Stats --}}
                        <div class="mt-9 pt-7 border-t border-[#171717]/15 grid grid-cols-3 gap-4 max-w-md mx-auto lg:mx-0">
                            <div>
                                <div class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">20 min</div>
                                <div class="text-xs font-semibold text-[#171717]/70 mt-0.5">Avg. Delivery</div>
                            </div>
                            <div>
                                <div class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">24/7</div>
                                <div class="text-xs font-semibold text-[#171717]/70 mt-0.5">Active Riders</div>
                            </div>
                            <div>
                                <div class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">4.9<span class="text-[#FF665F]">★</span></div>
                                <div class="text-xs font-semibold text-[#171717]/70 mt-0.5">Customer Love</div>
                            </div>
                        </div>
                    </div>

                    {{-- Hero Delivery Rider Mascot Column (No Burger/Pizza Photos) --}}
                    <div class="lg:col-span-5 flex items-center justify-center">
                        <x-delivery-rider-mascot variant="hero" />
                    </div>
                </div>
            </div>

            {{-- Curved Bottom Edge into Cream Background --}}
            <div class="w-full overflow-hidden leading-none" aria-hidden="true">
                <svg class="relative block w-full h-8 sm:h-12 text-[#FFFDF8]" viewBox="0 0 1440 60" preserveAspectRatio="none" fill="currentColor">
                    <path d="M0,45 C360,0 1080,0 1440,45 L1440,60 L0,60 Z"/>
                </svg>
            </div>
        </section>

        {{-- =========================================================
             3. HOW HUHU WORKS (#how-it-works)
        ========================================================== --}}
        <section id="how-it-works" class="py-14 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="text-center max-w-2xl mx-auto">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-bold text-[#171717] mb-3">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        Simple & Fast
                    </span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                        How HuHu Works
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-[#777777]">
                        From craving to doorstep in three effortless steps.
                    </p>
                </div>

                <div class="mt-10 sm:mt-12 grid grid-cols-1 md:grid-cols-3 gap-6">
                    {{-- Step 1 --}}
                    <div class="bg-white rounded-[26px] border border-[#ECE8DE] p-7 shadow-sm hover:shadow-huhu-soft hover:-translate-y-0.5 transition-all">
                        <div class="flex items-center justify-between mb-5">
                            <span class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] flex items-center justify-center text-[#171717]">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <span class="font-display font-bold text-3xl text-[#FFD900]">01</span>
                        </div>
                        <h3 class="font-display font-bold text-xl text-[#171717]">Browse & Choose</h3>
                        <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                            Explore popular categories and discover local kitchens offering your favorite freshly made meals.
                        </p>
                    </div>

                    {{-- Step 2 --}}
                    <div class="bg-white rounded-[26px] border border-[#ECE8DE] p-7 shadow-sm hover:shadow-huhu-soft hover:-translate-y-0.5 transition-all">
                        <div class="flex items-center justify-between mb-5">
                            <span class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] flex items-center justify-center text-[#171717]">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                            </span>
                            <span class="font-display font-bold text-3xl text-[#FFD900]">02</span>
                        </div>
                        <h3 class="font-display font-bold text-xl text-[#171717]">Freshly Prepared</h3>
                        <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                            Partner restaurants prepare and pack your order carefully so every dish stays hot and crisp.
                        </p>
                    </div>

                    {{-- Step 3 --}}
                    <div class="bg-white rounded-[26px] border border-[#ECE8DE] p-7 shadow-sm hover:shadow-huhu-soft hover:-translate-y-0.5 transition-all">
                        <div class="flex items-center justify-between mb-5">
                            <span class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] flex items-center justify-center text-[#171717]">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </span>
                            <span class="font-display font-bold text-3xl text-[#FFD900]">03</span>
                        </div>
                        <h3 class="font-display font-bold text-xl text-[#171717]">Fast HuHu Delivery</h3>
                        <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                            Our friendly yellow-scooter HuHu riders deliver straight to your door right on time.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             4. POPULAR FOOD CATEGORIES (#categories)
        ========================================================== --}}
        <section id="categories" class="py-14 sm:py-18 bg-white border-y border-[#ECE8DE]/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-bold text-[#171717] mb-3">
                            Curated Selection
                        </span>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                            Popular Food Categories
                        </h2>
                    </div>
                    <p class="text-sm text-[#777777] max-w-sm">
                        Select a category below to filter our featured partner previews.
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3">
                    <template x-for="cat in categories" :key="cat.id">
                        <button
                            type="button"
                            @click="activeCategory = cat.id"
                            :class="activeCategory === cat.id
                                ? 'bg-[#FFD900] border-[#171717] text-[#171717] shadow-sm -translate-y-0.5'
                                : 'bg-[#FFFDF8] border-[#ECE8DE] text-[#171717] hover:border-[#FFD900] hover:bg-[#FFFBE6]'"
                            class="rounded-2xl border-2 p-4 text-left transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
                        >
                            <span
                                :class="activeCategory === cat.id ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE]'"
                                class="w-9 h-9 rounded-xl inline-flex items-center justify-center mb-3 transition-colors"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                                </svg>
                            </span>
                            <div class="font-display font-bold text-sm leading-snug" x-text="cat.name"></div>
                            <div
                                :class="activeCategory === cat.id ? 'text-[#171717]/75' : 'text-[#777777]'"
                                class="text-[11px] font-medium mt-0.5"
                                x-text="cat.count"
                            ></div>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        {{-- =========================================================
             5. FEATURED RESTAURANTS (#restaurants)
        ========================================================== --}}
        <section id="restaurants" class="py-14 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-bold text-[#171717] mb-3">
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                            Partner Showcase
                        </span>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                            Featured Restaurants
                        </h2>
                        <p class="mt-2 text-sm sm:text-base text-[#777777] max-w-xl">
                            Explore sample partner storefronts on HuHu. Live local restaurant catalogs will populate automatically once connected to the restaurant API.
                        </p>
                    </div>

                    <button
                        type="button"
                        x-show="activeCategory !== 'all'"
                        x-cloak
                        @click="activeCategory = 'all'"
                        class="inline-flex items-center gap-1.5 text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 self-start md:self-auto"
                    >
                        Show All Categories
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <template x-for="place in filteredRestaurants" :key="place.name">
                        <article class="bg-white rounded-[26px] border border-[#ECE8DE] overflow-hidden shadow-sm hover:shadow-huhu-soft hover:-translate-y-0.5 transition-all flex flex-col">
                            {{-- Clean Branded Storefront Visual Header (No Stock Food Photos) --}}
                            <div class="relative bg-[#FFFBE6] px-6 pt-6 pb-5 border-b border-[#FFD900]/40 flex items-center justify-between">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[11px] font-bold text-[#171717] shadow-sm">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                                    <span x-text="place.badge"></span>
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-[#171717] text-[#FFD900] px-2.5 py-1 text-xs font-bold">
                                    <span>★</span>
                                    <span x-text="place.rating"></span>
                                </span>
                            </div>

                            <div class="p-6 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2 text-xs font-semibold text-[#777777] mb-2">
                                        <span x-text="place.categoryLabel"></span>
                                        <span class="inline-flex items-center gap-1 text-[#171717]">
                                            <svg class="w-3.5 h-3.5 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span x-text="place.eta"></span>
                                        </span>
                                    </div>

                                    <h3 class="font-display font-bold text-xl text-[#171717]" x-text="place.name"></h3>
                                    <p class="mt-2 text-sm text-[#777777] leading-relaxed" x-text="place.tagline"></p>
                                </div>

                                <div class="mt-5 pt-4 border-t border-[#F2EFE7] flex items-center justify-between">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#777777]">Sample Preview</span>
                                    @auth
                                        <a href="{{ url('/dashboard') }}" class="text-xs font-bold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1 transition-colors">
                                            <span>Open Dashboard</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    @else
                                        <button
                                            type="button"
                                            @click="openRoleSelection()"
                                            class="text-xs font-bold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1 transition-colors"
                                        >
                                            <span>Get Started</span>
                                            <span aria-hidden="true">→</span>
                                        </button>
                                    @endauth
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </div>
        </section>

        {{-- =========================================================
             6. WHY CHOOSE HUHU? & ABOUT US (#about)
        ========================================================== --}}
        <section id="about" class="py-14 sm:py-20 bg-white border-y border-[#ECE8DE]/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                    {{-- Left About Summary --}}
                    <div class="lg:col-span-5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-bold text-[#171717] mb-3">
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                            About Us
                        </span>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight leading-tight">
                            Why Choose HuHu?
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-[#777777] leading-relaxed">
                            HuHu was built to connect hungry customers, passionate local restaurants, and dedicated delivery riders into one friendly, transparent food delivery platform.
                        </p>

                        <div class="mt-6 flex items-center gap-4 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                            <div class="w-16 h-16 rounded-2xl bg-[#FFD900]/30 p-2 shrink-0 flex items-center justify-center">
                                <img
                                    src="{{ asset('images/huhu-role-customer.png') }}"
                                    alt="Happy HuHu customer using smartphone"
                                    class="w-full h-full object-contain"
                                    loading="lazy"
                                />
                            </div>
                            <div>
                                <div class="font-display font-bold text-base text-[#171717]">Built for Everyday Happiness</div>
                                <p class="text-xs text-[#777777] mt-0.5 leading-relaxed">
                                    Clean ordering, clear delivery times, and friendly doorstep service every time.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Right 4 Value Pillars --}}
                    <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                        <div class="rounded-[24px] bg-[#FFFDF8] border border-[#ECE8DE] p-6">
                            <span class="w-11 h-11 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </span>
                            <h3 class="font-display font-bold text-lg text-[#171717]">Lightning-Fast Delivery</h3>
                            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                                Smart rider dispatch gets meals from kitchen to your doorstep hot and fresh.
                            </p>
                        </div>

                        <div class="rounded-[24px] bg-[#FFFDF8] border border-[#ECE8DE] p-6">
                            <span class="w-11 h-11 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </span>
                            <h3 class="font-display font-bold text-lg text-[#171717]">Real-Time Updates</h3>
                            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                                Follow every milestone clearly from order confirmation to your rider's arrival.
                            </p>
                        </div>

                        <div class="rounded-[24px] bg-[#FFFDF8] border border-[#ECE8DE] p-6">
                            <span class="w-11 h-11 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </span>
                            <h3 class="font-display font-bold text-lg text-[#171717]">Trusted Local Partners</h3>
                            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                                Quality-focused kitchens and verified riders committed to care and hygiene.
                            </p>
                        </div>

                        <div class="rounded-[24px] bg-[#FFFDF8] border border-[#ECE8DE] p-6">
                            <span class="w-11 h-11 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <h3 class="font-display font-bold text-lg text-[#171717]">Friendly Support</h3>
                            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                                Helpful assistance whenever you need a hand with an order, menu, or delivery.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             7. BECOME A RESTAURANT PARTNER & BECOME A DELIVERY PARTNER
        ========================================================== --}}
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
                                    <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all">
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
                                    <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3 transition-all">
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

                    <div class="flex flex-col sm:flex-row flex-wrap gap-3 sm:gap-4 text-sm font-semibold text-[#171717]">
                        <div class="inline-flex items-center gap-2.5 rounded-2xl bg-white border border-[#ECE8DE] px-4 py-3">
                            <svg class="w-4 h-4 text-[#FF665F] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span>support@huhu-delivery.example</span>
                        </div>
                        <div class="inline-flex items-center gap-2.5 rounded-2xl bg-white border border-[#ECE8DE] px-4 py-3">
                            <svg class="w-4 h-4 text-[#171717] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Daily Support • 24/7</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- =========================================================
         9. FOOTER
    ========================================================== --}}
    <footer class="bg-[#171717] text-white pt-12 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-white/10">
                {{-- Brand Column --}}
                <div class="sm:col-span-2 lg:col-span-1">
                    <div class="inline-flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl bg-[#FFD900] inline-flex items-center justify-center font-display font-bold text-lg text-[#171717]">H</span>
                        <span class="font-display font-bold text-2xl tracking-tight text-white">
                            Hu<span class="text-[#FFD900]">Hu</span>
                        </span>
                    </div>
                    <p class="mt-3 text-sm text-white/65 leading-relaxed max-w-xs">
                        Fast Delivery, Happy Moments! Your favorite local meals delivered right to your door.
                    </p>
                </div>

                {{-- Explore --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Explore</h3>
                    <ul class="space-y-2.5 text-sm text-white/75">
                        <li><a href="#home" class="hover:text-white transition-colors">Home</a></li>
                        <li><a href="#how-it-works" class="hover:text-white transition-colors">How HuHu Works</a></li>
                        <li><a href="#categories" class="hover:text-white transition-colors">Food Categories</a></li>
                        <li><a href="#restaurants" class="hover:text-white transition-colors">Featured Restaurants</a></li>
                    </ul>
                </div>

                {{-- Company & Partners --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Company</h3>
                    <ul class="space-y-2.5 text-sm text-white/75">
                        <li><a href="#about" class="hover:text-white transition-colors">About Us</a></li>
                        <li><a href="#partners" class="hover:text-white transition-colors">Restaurant Partners</a></li>
                        <li><a href="#partners" class="hover:text-white transition-colors">Delivery Partners</a></li>
                        <li><a href="#contact" class="hover:text-white transition-colors">Contact</a></li>
                    </ul>
                </div>

                {{-- Account --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Account</h3>
                    <ul class="space-y-2.5 text-sm text-white/75">
                        @auth
                            <li><a href="{{ url('/dashboard') }}" class="hover:text-white transition-colors">Dashboard</a></li>
                        @else
                            @if (Route::has('login'))
                                <li><a href="{{ route('login') }}" class="hover:text-white transition-colors">Login</a></li>
                            @endif
                            <li>
                                <button type="button" @click="openRoleSelection()" class="hover:text-white transition-colors">
                                    Sign Up
                                </button>
                            </li>
                            @if (Route::has('password.request'))
                                <li><a href="{{ route('password.request') }}" class="hover:text-white transition-colors">Forgot Password</a></li>
                            @endif
                        @endauth
                    </ul>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-white/55">
                <p>&copy; {{ date('Y') }} HuHu Food Delivery. All rights reserved.</p>
                <p class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#FFD900]"></span>
                    <span>Fast Delivery, Happy Moments!</span>
                </p>
            </div>
        </div>
    </footer>
</div>
