<x-public-layout title="Restaurant Details — HuHu Food Delivery" active-nav="restaurants">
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

        $dashboardUrl = url('/dashboard');
        if (auth()->check() && method_exists(auth()->user(), 'dashboardRoute')) {
            $dashboardRouteName = auth()->user()->dashboardRoute();
            if (Route::has($dashboardRouteName)) {
                $dashboardUrl = route($dashboardRouteName);
            }
        }
    @endphp

    <div
        x-data="{
            ...huhuRestaurantDetail({
                endpoint: @js(route('restaurants.index')),
                detailBaseUrl: @js(url('/restaurants')),
                slug: @js($slug),
                fallbackLocation: @js($defaultLocation),
            }),
            branches: [],
            cuisines: [],
            selectedBranchIndex: 0,
            menuCategories: [],
            menuLoading: false,
            activeMenuCategory: 'all',
            featuredImageFailed: false,

            async loadExtraDetails() {
                if (!this.slug) return;
                this.menuLoading = true;
                try {
                    const res = await window.axios.get(@js(url('/restaurants')) + '/' + encodeURIComponent(this.slug), {
                        headers: { Accept: 'application/json' },
                    });
                    const detail = res?.data?.data;
                    if (detail) {
                        this.restaurant = { ...(this.restaurant || {}), ...detail };
                        this.branches = Array.isArray(detail.branches) ? detail.branches : [];
                        this.cuisines = Array.isArray(detail.cuisines) ? detail.cuisines : [];
                        this.selectedBranchIndex = 0;
                        if (this.branches.length > 0 && this.branches[0].slug) {
                            await this.loadBranchMenu(this.branches[0].slug);
                        }
                    }
                } catch (e) {
                    // Gracefully keep base restaurant details if extra fetch fails
                } finally {
                    this.menuLoading = false;
                }
            },

            async loadBranchMenu(branchSlug) {
                if (!branchSlug) return;
                this.menuLoading = true;
                this.activeMenuCategory = 'all';
                try {
                    const res = await window.axios.get(@js(url('/branches')) + '/' + encodeURIComponent(branchSlug) + '/menu', {
                        headers: { Accept: 'application/json' },
                    });
                    this.menuCategories = Array.isArray(res?.data?.categories) ? res.data.categories : [];
                } catch (e) {
                    this.menuCategories = [];
                } finally {
                    this.menuLoading = false;
                }
            },

            async selectBranch(idx) {
                this.selectedBranchIndex = idx;
                const branch = this.branches[idx];
                if (branch?.slug) {
                    await this.loadBranchMenu(branch.slug);
                }
            },

            get activeBranch() {
                if (this.branches.length > 0) {
                    return this.branches[this.selectedBranchIndex] || this.branches[0];
                }
                return this.restaurant?.nearest_branch || null;
            },

            get formattedAddress() {
                const b = this.activeBranch;
                if (!b) return 'Verified HuHu partner kitchen — exact branch address shown at checkout.';
                return [b.address, b.township, b.city].filter(Boolean).join(', ');
            },

            dishImageFor(text, idx = 0) {
                const hay = String(text || '').toLowerCase();
                if (/(kfc|chicken|fried|grill|bbq|wing|burger|spice|skewer|fast|samosa)/.test(hay)) {
                    return @js(asset('images/huhu-food-local.jpg'));
                }
                if (/(noodle|ramen|soup|mohinga|shan|pho|broth|dumpling)/.test(hay)) {
                    return @js(asset('images/huhu-food-noodles.jpg'));
                }
                if (/(tea|boba|drink|juice|coffee|latte|milk|laphet)/.test(hay)) {
                    return @js(asset('images/huhu-food-drinks.jpg'));
                }
                if (/(bakery|cake|sweet|pastry|croissant|bread|dessert|cafe|pizza|sandwich)/.test(hay)) {
                    return @js(asset('images/huhu-food-bakery.jpg'));
                }
                if (/(salad|healthy|green|vegan|bistro|garden|leaf|fresh|avocado)/.test(hay)) {
                    return @js(asset('images/huhu-food-healthy.jpg'));
                }
                if (/(rice|curry|bowl|wok|teriyaki)/.test(hay)) {
                    return @js(asset('images/huhu-food-rice.jpg'));
                }
                const pool = [
                    @js(asset('images/huhu-food-local.jpg')),
                    @js(asset('images/huhu-food-rice.jpg')),
                    @js(asset('images/huhu-food-noodles.jpg')),
                    @js(asset('images/huhu-food-bakery.jpg')),
                    @js(asset('images/huhu-food-drinks.jpg')),
                    @js(asset('images/huhu-food-healthy.jpg')),
                ];
                return pool[idx % pool.length];
            },

            get allMenuItems() {
                const items = [];
                for (const cat of this.menuCategories) {
                    for (const item of (cat.items || [])) {
                        items.push({
                            ...item,
                            category_id: cat.id,
                            category_name: cat.name,
                        });
                    }
                }
                return items;
            },

            get hasLiveMenu() {
                return this.allMenuItems.length > 0;
            },

            get sampleFallbackMenu() {
                const name = this.restaurant?.name || 'Kitchen';
                const hay = [name, this.restaurant?.description, this.restaurant?.slug].filter(Boolean).join(' ').toLowerCase();
                if (/(kfc|chicken|fried|grill|bbq|fast)/.test(hay)) {
                    return [
                        { id: 's1', name: 'Signature Crispy Fried Chicken', description: 'Golden crunchy chicken pieces fried fresh to order with house seasoning.', effective_price: 6500, preparation_time: 15, is_available: true, is_featured: true, category_name: 'Signature', image: @js(asset('images/huhu-food-local.jpg')) },
                        { id: 's2', name: 'Spicy Glazed Chicken Wings', description: 'Juicy wings tossed in smoky savory glaze with dipping sauce.', effective_price: 5500, preparation_time: 15, is_available: true, is_featured: false, category_name: 'Sides', image: @js(asset('images/huhu-food-rice.jpg')) },
                        { id: 's3', name: 'Crunchy Chicken Rice Box', description: 'Crispy chicken fillet served over warm steamed rice and fresh greens.', effective_price: 6000, preparation_time: 18, is_available: true, is_featured: false, category_name: 'Rice Bowls', image: @js(asset('images/huhu-food-healthy.jpg')) },
                        { id: 's4', name: 'Iced Citrus Cooler', description: 'Chilled sparkling citrus tea to pair with your crispy meal.', effective_price: 2500, preparation_time: 10, is_available: true, is_featured: false, category_name: 'Drinks', image: @js(asset('images/huhu-food-drinks.jpg')) },
                    ];
                }
                return [
                    { id: 's1', name: name + ' Signature Plate', description: 'House-favorite freshly prepared signature dish.', effective_price: 5500, preparation_time: 18, is_available: true, is_featured: true, category_name: 'Signature', image: this.dishImageFor(hay, 0) },
                    { id: 's2', name: 'Warm Noodle Special', description: 'Rich savory broth with tender toppings and herbs.', effective_price: 4800, preparation_time: 15, is_available: true, is_featured: false, category_name: 'Mains', image: @js(asset('images/huhu-food-noodles.jpg')) },
                    { id: 's3', name: 'Chef Fresh Harvest Bowl', description: 'Crisp seasonal greens with warm grains and house dressing.', effective_price: 5200, preparation_time: 15, is_available: true, is_featured: false, category_name: 'Bowls', image: @js(asset('images/huhu-food-healthy.jpg')) },
                    { id: 's4', name: 'Chilled House Fruit Tea', description: 'Refreshing iced tea brewed fresh every morning.', effective_price: 2500, preparation_time: 10, is_available: true, is_featured: false, category_name: 'Drinks', image: @js(asset('images/huhu-food-drinks.jpg')) },
                ];
            },

            get displayMenuItems() {
                return this.hasLiveMenu ? this.allMenuItems : this.sampleFallbackMenu;
            },

            get featuredDish() {
                const items = this.displayMenuItems;
                return items.find((i) => i.is_featured) || items[0] || null;
            },

            get otherMenuItems() {
                const items = this.displayMenuItems;
                if (this.activeMenuCategory === 'all') {
                    return items;
                }
                return items.filter((i) => String(i.category_name) === String(this.activeMenuCategory));
            },

            get menuCategoryNames() {
                const names = [...new Set(this.displayMenuItems.map((i) => i.category_name).filter(Boolean))];
                return names;
            },

            get featuredHeroImage() {
                if (!this.featuredImageFailed) {
                    const dishImg = this.resolveImageUrl(this.featuredDish?.image);
                    if (dishImg) return dishImg;
                    const coverImg = this.resolveImageUrl(this.restaurant?.cover_image);
                    if (coverImg) return coverImg;
                }
                return this.dishImageFor(
                    [this.featuredDish?.name, this.restaurant?.name, this.restaurant?.description].filter(Boolean).join(' '),
                    0
                );
            },

            formatPrice(price) {
                const num = Number(price || 0);
                if (!Number.isFinite(num) || num <= 0) return 'Menu Price';
                return num >= 100 ? `${num.toLocaleString()} MMK` : `$${num.toFixed(2)}`;
            },
        }"
        x-init="loadExtraDetails()"
        class="py-6 sm:py-10"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="mb-5 flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#777777]">
                <a href="{{ route('home') }}" class="hover:text-[#171717] transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('restaurants.index') }}" class="hover:text-[#171717] transition-colors">Restaurants</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#171717] truncate" x-text="restaurant ? restaurant.name : slug"></span>
            </nav>

            {{-- Loading Skeleton --}}
            <div x-show="loading" class="animate-pulse space-y-6" aria-busy="true" aria-label="Loading restaurant profile">
                <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 aspect-[4/3] rounded-[22px] bg-[#FFFBE6]"></div>
                    <div class="lg:col-span-7 space-y-4">
                        <div class="h-8 bg-[#ECE8DE] rounded-full w-1/2"></div>
                        <div class="h-4 bg-[#F2EFE7] rounded-full w-3/4"></div>
                        <div class="h-24 bg-[#FFFBE6] rounded-2xl w-full"></div>
                    </div>
                </div>
            </div>

            {{-- Error State --}}
            <div
                x-show="!loading && error"
                x-cloak
                role="alert"
                class="rounded-[28px] bg-white border border-[#FF665F]/40 p-10 text-center max-w-lg mx-auto shadow-sm"
            >
                <div class="w-12 h-12 rounded-2xl bg-[#FF665F]/10 text-[#FF665F] inline-flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <h1 class="font-display font-bold text-2xl text-[#171717]">Unable to Load Restaurant</h1>
                <p class="mt-2 text-sm text-[#777777]" x-text="error"></p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="fetchRestaurant(); loadExtraDetails()"
                        class="inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 transition-all"
                    >
                        <span>Try Again</span>
                    </button>
                    <a
                        href="{{ route('restaurants.index') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] text-[#171717] font-bold text-sm px-6 py-3 transition-all"
                    >
                        <span>Back to Directory</span>
                    </a>
                </div>
            </div>

            {{-- Not Found State --}}
            <div
                x-show="!loading && !error && notFound"
                x-cloak
                class="rounded-[28px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto shadow-sm"
            >
                <div class="w-14 h-14 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4 font-display font-bold text-xl">
                    404
                </div>
                <h1 class="font-display font-bold text-2xl text-[#171717]">Restaurant Not Found</h1>
                <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                    We couldn't find an approved restaurant with slug <code class="font-mono text-xs bg-[#FFFBE6] px-2 py-0.5 rounded-md text-[#171717]" x-text="slug"></code>.
                </p>
                <div class="mt-6">
                    <a
                        href="{{ route('restaurants.index') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 transition-all"
                    >
                        <span aria-hidden="true">&larr;</span>
                        <span>Browse All Approved Restaurants</span>
                    </a>
                </div>
            </div>

            {{-- =========================================================
                 FOUND RESTAURANT: SIGNATURE FOOD + ADDRESS + OTHER FOODS CARDS
            ========================================================== --}}
            <div x-show="!loading && !error && !notFound && restaurant" x-cloak class="space-y-10">

                {{-- 1. TOP FEATURE CARD: SIGNATURE DISH PHOTO + RESTAURANT ADDRESS & INFO --}}
                <article class="bg-white rounded-[28px] border border-[#ECE8DE] shadow-huhu-soft p-5 sm:p-7 lg:p-8">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">
                        {{-- Left: Featured Signature Dish Visual --}}
                        <div class="lg:col-span-5">
                            <div class="relative aspect-[4/3] rounded-[22px] overflow-hidden bg-[#FFFBE6] border border-[#ECE8DE] shadow-sm">
                                <img
                                    :src="featuredHeroImage"
                                    :alt="(featuredDish?.name || restaurant?.name) + ' signature dish'"
                                    x-on:error="featuredImageFailed = true"
                                    class="w-full h-full object-cover"
                                />

                                {{-- Top-Left Open Now Badge --}}
                                <span class="absolute top-3.5 left-3.5 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur-sm px-3 py-1 text-xs font-bold text-[#171717] shadow-sm">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span x-text="activeBranch?.operating_status === 'offline' ? 'Open Soon' : 'Open Now'"></span>
                                </span>

                                {{-- Bottom Overlay showing the Signature Food Name & Price --}}
                                <template x-if="featuredDish">
                                    <div class="absolute inset-x-3 bottom-3 rounded-2xl bg-[#171717]/85 backdrop-blur-md px-4 py-2.5 text-white flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#FFD900]">Signature Dish</div>
                                            <div class="font-display font-bold text-sm sm:text-base truncate" x-text="featuredDish.name"></div>
                                        </div>
                                        <span class="shrink-0 rounded-full bg-[#FFD900] text-[#171717] text-xs font-extrabold px-3 py-1" x-text="formatPrice(featuredDish.effective_price)"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Right: Restaurant Identity, Address, Branch Details & CTA --}}
                        <div class="lg:col-span-7 flex flex-col justify-between space-y-5">
                            <div>
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        {{-- Compact Logo Badge --}}
                                        <div class="w-14 h-14 rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] flex items-center justify-center overflow-hidden shrink-0 shadow-xs">
                                            <template x-if="restaurant && resolveImageUrl(restaurant.logo) && !logoFailed">
                                                <img
                                                    :src="resolveImageUrl(restaurant.logo)"
                                                    :alt="restaurant.name + ' logo'"
                                                    x-on:error="logoFailed = true"
                                                    class="w-full h-full object-contain p-1.5"
                                                />
                                            </template>
                                            <template x-if="!restaurant || !resolveImageUrl(restaurant.logo) || logoFailed">
                                                <span class="font-display font-bold text-xl text-[#171717]" x-text="restaurant ? initials(restaurant.name) : 'HH'"></span>
                                            </template>
                                        </div>

                                        <div class="min-w-0">
                                            <h1 class="font-display font-bold text-2xl sm:text-3xl lg:text-4xl text-[#171717] tracking-tight truncate" x-text="restaurant?.name"></h1>
                                            <div class="mt-1 flex flex-wrap items-center gap-3 text-xs font-semibold text-[#666666]">
                                                <span class="inline-flex items-center gap-1 text-[#171717]">
                                                    <span class="text-[#FFB800] text-sm">★</span>
                                                    <span class="font-bold">4.8</span>
                                                </span>
                                                <template x-if="activeBranch?.average_preparation_time">
                                                    <span class="inline-flex items-center gap-1">
                                                        <svg class="w-3.5 h-3.5 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        <span x-text="activeBranch.average_preparation_time + '–' + (Number(activeBranch.average_preparation_time) + 10) + ' min'"></span>
                                                    </span>
                                                </template>
                                                <template x-for="cuisine in cuisines" :key="cuisine.id">
                                                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900]/70 px-2.5 py-0.5 text-[11px] font-bold text-[#7A5B00]" x-text="cuisine.name"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <a
                                        href="{{ route('restaurants.index') }}"
                                        class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6] text-[#171717] font-bold text-xs px-3.5 py-2 transition-all shrink-0"
                                    >
                                        <span aria-hidden="true">&larr;</span>
                                        <span>All Restaurants</span>
                                    </a>
                                </div>

                                <p
                                    class="mt-3 text-sm text-[#666666] leading-relaxed"
                                    x-text="restaurant?.description || 'Approved HuHu kitchen serving freshly prepared meals straight to your doorstep.'"
                                ></p>
                            </div>

                            {{-- Restaurant Address & Branch Details Panel --}}
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 sm:p-5 space-y-3.5">
                                {{-- Branch Tabs if Multiple Branches Exist --}}
                                <div x-show="branches.length > 1" x-cloak class="flex flex-wrap items-center gap-2 pb-2 border-b border-[#ECE8DE]">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Branches:</span>
                                    <template x-for="(branch, idx) in branches" :key="branch.id">
                                        <button
                                            type="button"
                                            @click="selectBranch(idx)"
                                            :class="selectedBranchIndex === idx ? 'bg-[#FFD900] text-[#171717] border-[#FFD900]' : 'bg-white text-[#666666] border-[#E6E2D8] hover:border-[#FFD900]'"
                                            class="rounded-full border px-3 py-1 text-xs font-bold transition-all"
                                            x-text="branch.name"
                                        ></button>
                                    </template>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
                                    {{-- Address --}}
                                    <div class="flex items-start gap-3 sm:col-span-2">
                                        <span class="w-9 h-9 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">
                                                Restaurant Address
                                                <template x-if="activeBranch?.name">
                                                    <span class="text-[#171717]" x-text="' · ' + activeBranch.name"></span>
                                                </template>
                                            </div>
                                            <div class="font-bold text-[#171717] mt-0.5 leading-snug" x-text="formattedAddress"></div>
                                        </div>
                                    </div>

                                    {{-- Phone --}}
                                    <div class="flex items-center gap-3">
                                        <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 text-[#171717] inline-flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#777777]">Phone</div>
                                            <div class="font-bold text-xs sm:text-sm text-[#171717] truncate" x-text="activeBranch?.phone || restaurant?.phone || 'Not listed'"></div>
                                        </div>
                                    </div>

                                    {{-- Email / Min Order --}}
                                    <div class="flex items-center gap-3">
                                        <span class="w-9 h-9 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 text-[#171717] inline-flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#777777]">Email</div>
                                            <div class="font-bold text-xs sm:text-sm text-[#171717] truncate" x-text="restaurant?.email || 'Not listed'"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Ordering Action Strip --}}
                            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900]/80 px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="text-xs sm:text-sm font-semibold text-[#171717]">
                                    Ready to order from <strong x-text="restaurant?.name"></strong>?
                                </div>
                                @auth
                                    <a
                                        href="{{ $dashboardUrl }}"
                                        class="shrink-0 inline-flex items-center justify-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-2.5 shadow-sm transition-all"
                                    >
                                        <span>Open Dashboard</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                @else
                                    <button
                                        type="button"
                                        @click="openRoleSelection()"
                                        class="shrink-0 inline-flex items-center justify-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-2.5 shadow-sm transition-all"
                                    >
                                        <span>Get Started</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </button>
                                @endauth
                            </div>
                        </div>
                    </div>
                </article>

                {{-- 2. OTHER FOODS OF THIS RESTAURANT (SHOWN USING REFERENCE FOOD CARDS) --}}
                <section>
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-5">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                                    Menu at <span x-text="restaurant?.name"></span>
                                </h2>
                                <span
                                    x-show="!menuLoading && !hasLiveMenu"
                                    x-cloak
                                    class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[10px] font-bold text-[#7A5B00]"
                                >
                                    Sample Preview
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-[#777777]">
                                Explore signature dishes and other freshly prepared foods from this kitchen.
                            </p>
                        </div>

                        {{-- Menu Category Filter Pills --}}
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="activeMenuCategory = 'all'"
                                :class="activeMenuCategory === 'all' ? 'bg-[#FFD900] text-[#171717] border-[#FFD900] shadow-xs' : 'bg-white text-[#171717] border-[#ECE8DE] hover:border-[#FFD900]'"
                                class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all"
                            >
                                All Foods
                            </button>
                            <template x-for="catName in menuCategoryNames" :key="catName">
                                <button
                                    type="button"
                                    @click="activeMenuCategory = catName"
                                    :class="activeMenuCategory === catName ? 'bg-[#FFD900] text-[#171717] border-[#FFD900] shadow-xs' : 'bg-white text-[#171717] border-[#ECE8DE] hover:border-[#FFD900]'"
                                    class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all"
                                    x-text="catName"
                                ></button>
                            </template>
                        </div>
                    </div>

                    {{-- Menu Loading Skeleton --}}
                    <div x-show="menuLoading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 animate-pulse">
                        @for ($i = 0; $i < 4; $i++)
                            <div class="bg-white rounded-[22px] border border-[#ECE8DE] overflow-hidden">
                                <div class="aspect-[16/10] bg-[#FFFBE6]"></div>
                                <div class="p-4 space-y-2.5">
                                    <div class="h-3 bg-[#F2EFE7] rounded-full w-1/2"></div>
                                    <div class="h-5 bg-[#ECE8DE] rounded-full w-3/4"></div>
                                    <div class="h-3 bg-[#F2EFE7] rounded-full w-full"></div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    {{-- 4-Column Reference Food Cards Grid --}}
                    <div
                        x-show="!menuLoading"
                        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5"
                    >
                        <template x-for="(item, idx) in otherMenuItems" :key="item.id">
                            <article
                                x-data="{ imgFailed: false, liked: false }"
                                class="group bg-white rounded-[22px] border border-[#ECE8DE] overflow-hidden shadow-sm hover:shadow-huhu-soft hover:-translate-y-1 transition-all duration-300 flex flex-col"
                            >
                                {{-- Dish Photo --}}
                                <div class="relative aspect-[16/10] bg-[#FFFBE6] overflow-hidden">
                                    <img
                                        :src="(resolveImageUrl(item.image) && !imgFailed) ? resolveImageUrl(item.image) : dishImageFor((item.name || '') + ' ' + (item.category_name || ''), idx)"
                                        :alt="item.name"
                                        x-on:error="imgFailed = true"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                        loading="lazy"
                                    />

                                    {{-- Top-Left Status / Featured Badge --}}
                                    <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur-sm px-2.5 py-1 text-[11px] font-bold text-[#171717] shadow-sm">
                                        <span :class="item.is_available === false ? 'bg-slate-400' : 'bg-emerald-500'" class="w-2 h-2 rounded-full"></span>
                                        <span x-text="item.is_featured ? 'Popular' : (item.is_available === false ? 'Sold Out' : 'Available')"></span>
                                    </span>

                                    {{-- Top-Right Heart Button --}}
                                    <button
                                        type="button"
                                        @click="liked = !liked"
                                        :aria-pressed="liked.toString()"
                                        aria-label="Favorite dish"
                                        :class="liked ? 'bg-[#FF665F] text-white' : 'bg-[#171717]/45 text-white hover:bg-[#171717]/70'"
                                        class="absolute top-3 right-3 w-8 h-8 rounded-full backdrop-blur-sm inline-flex items-center justify-center transition-all cursor-pointer shadow-sm"
                                    >
                                        <svg class="w-4 h-4" :fill="liked ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                        </svg>
                                    </button>
                                </div>

                                {{-- Dish Body --}}
                                <div class="p-4 flex-1 flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                                            <span class="inline-flex items-center gap-1 text-[#666666]">
                                                <svg class="w-3.5 h-3.5 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                <span x-text="(item.preparation_time || activeBranch?.average_preparation_time || 15) + ' min'"></span>
                                            </span>
                                            <span class="font-display font-bold text-sm text-[#171717]" x-text="formatPrice(item.effective_price)"></span>
                                        </div>

                                        <h3 class="mt-1.5 font-display font-bold text-[16px] text-[#171717] leading-snug line-clamp-1" x-text="item.name"></h3>
                                        <p class="mt-1 text-xs text-[#777777] leading-relaxed line-clamp-2" x-text="item.description || 'Freshly prepared to order by our kitchen team.'"></p>
                                    </div>

                                    <div class="mt-3.5 pt-2.5 flex items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <span class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900]/65 px-2.5 py-0.5 text-[11px] font-bold text-[#7A5B00] truncate" x-text="item.category_name || 'Dish'"></span>
                                            <template x-if="item.variants && item.variants.length > 0">
                                                <span class="inline-flex items-center rounded-full bg-[#F5F2EA] px-2 py-0.5 text-[10px] font-bold text-[#555555]" x-text="item.variants.length + ' sizes'"></span>
                                            </template>
                                        </div>

                                        @auth
                                            <a
                                                href="{{ $dashboardUrl }}"
                                                aria-label="Order dish"
                                                class="shrink-0 w-8 h-8 rounded-full border border-[#E6DFCE] bg-[#FFFDF8] text-[#171717] group-hover:bg-[#FFD900] group-hover:border-[#FFD900] inline-flex items-center justify-center transition-all shadow-xs"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        @else
                                            <button
                                                type="button"
                                                @click="openRoleSelection()"
                                                aria-label="Sign up to order dish"
                                                class="shrink-0 w-8 h-8 rounded-full border border-[#E6DFCE] bg-[#FFFDF8] text-[#171717] group-hover:bg-[#FFD900] group-hover:border-[#FFD900] inline-flex items-center justify-center transition-all shadow-xs cursor-pointer"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </button>
                                        @endauth
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>
                </section>

                {{-- 3. MORE APPROVED RESTAURANTS --}}
                <section x-show="relatedRestaurants.length > 0" x-cloak class="pt-4 border-t border-[#ECE8DE]">
                    <div class="flex items-end justify-between gap-4 mb-6">
                        <div>
                            <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">More Approved Restaurants</h2>
                            <p class="mt-1 text-sm text-[#777777]">Explore other local kitchens on HuHu.</p>
                        </div>
                        <a href="{{ route('restaurants.index') }}" class="text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2">
                            View All &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                        <template x-for="restaurant in relatedRestaurants" :key="restaurant.id">
                            <x-public-restaurant-card />
                        </template>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-public-layout>
