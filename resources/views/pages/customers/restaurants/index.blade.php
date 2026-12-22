@php
    $restaurantShowTemplate = Route::has('customer.restaurants.show')
        ? route('customer.restaurants.show', ['slug' => '__SLUG__'])
        : route('restaurants.show', ['slug' => '__SLUG__']);
@endphp

<x-customer-layout title="Explore Restaurants — HuHu Food Delivery" active-nav="restaurants">
    <div x-data="huhuCustomerRestaurants()" class="space-y-7">
        {{-- =========================================================
             SEARCH & DISCOVERY HEADER
        ========================================================== --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400] border-2 border-white shadow-huhu-soft p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-white/30"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl w-full">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/90 px-3.5 py-1 text-xs font-bold text-[#171717] shadow-sm mb-3">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        <span>Order Fresh Food</span>
                    </span>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                        Discover Local Restaurants
                    </h1>
                    <p class="mt-1.5 text-sm sm:text-base text-[#171717]/80 font-medium">
                        Search approved kitchens or find online branches delivering right to your location.
                    </p>

                    {{-- Mode Switcher --}}
                    <div class="mt-5 inline-flex rounded-full bg-white/85 p-1 border border-white shadow-sm">
                        <button
                            type="button"
                            @click="mode = 'directory'"
                            :class="mode === 'directory' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#171717] hover:bg-[#FFFBE6]'"
                            class="rounded-full px-4 py-1.5 text-xs sm:text-sm font-bold transition-all"
                        >
                            All Restaurants
                        </button>
                        <button
                            type="button"
                            @click="mode = 'nearby'"
                            :class="mode === 'nearby' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#171717] hover:bg-[#FFFBE6]'"
                            class="rounded-full px-4 py-1.5 text-xs sm:text-sm font-bold transition-all"
                        >
                            Nearby Branches
                        </button>
                    </div>

                    {{-- Directory Search Form --}}
                    <form x-show="mode === 'directory'" @submit.prevent="loadDirectory(1)" class="mt-4 flex flex-col sm:flex-row gap-2.5">
                        <div class="relative flex-1">
                            <label for="cust-rest-search" class="sr-only">Search restaurants</label>
                            <input
                                id="cust-rest-search"
                                type="search"
                                x-model="query"
                                @input.debounce.350ms="loadDirectory(1)"
                                placeholder="Search by restaurant name or dish..."
                                class="w-full rounded-2xl bg-white border-2 border-transparent focus:border-[#171717] focus:ring-0 px-4 py-3.5 text-sm font-medium text-[#171717] shadow-sm"
                            />
                        </div>
                        <button
                            type="submit"
                            class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all shrink-0"
                        >
                            Search
                        </button>
                    </form>

                    {{-- Nearby Branches Search Form --}}
                    <form x-show="mode === 'nearby'" x-cloak @submit.prevent="loadNearby()" class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <div class="sm:col-span-3">
                            <label for="nearby-lat" class="sr-only">Latitude</label>
                            <input id="nearby-lat" type="number" step="any" x-model="nearby.lat" placeholder="Latitude (e.g. 16.77)" class="w-full rounded-2xl bg-white border border-white px-3.5 py-3 text-sm font-medium focus:border-[#171717] focus:ring-0" />
                        </div>
                        <div class="sm:col-span-3">
                            <label for="nearby-lng" class="sr-only">Longitude</label>
                            <input id="nearby-lng" type="number" step="any" x-model="nearby.lng" placeholder="Longitude (e.g. 96.15)" class="w-full rounded-2xl bg-white border border-white px-3.5 py-3 text-sm font-medium focus:border-[#171717] focus:ring-0" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="nearby-radius" class="sr-only">Radius (km)</label>
                            <select id="nearby-radius" x-model="nearby.radius_km" class="w-full rounded-2xl bg-white border border-white px-3 py-3 text-sm font-bold focus:border-[#171717] focus:ring-0">
                                <option value="2">2 km</option>
                                <option value="5">5 km</option>
                                <option value="10">10 km</option>
                                <option value="20">20 km</option>
                            </select>
                        </div>
                        <div class="sm:col-span-4 flex gap-2">
                            <button type="button" @click="useMyLocation()" class="flex-1 rounded-2xl bg-white hover:bg-[#FFFDF8] text-[#171717] font-bold text-xs px-3 py-3 shadow-sm transition-all">
                                Use GPS
                            </button>
                            <button type="submit" class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs px-4 py-3 shadow-huhu-btn transition-all">
                                Find Nearby
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        {{-- =========================================================
             MODE 1: ALL APPROVED RESTAURANTS (GET /restaurants)
        ========================================================== --}}
        <section x-show="mode === 'directory'" class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <div class="font-semibold text-[#171717]">
                    <span x-show="loadingDirectory" class="text-[#777777]">Loading restaurants...</span>
                    <span x-show="!loadingDirectory && !directoryError" x-cloak>
                        Showing <strong x-text="meta.from || 0"></strong>&ndash;<strong x-text="meta.to || 0"></strong> of <strong x-text="meta.total || 0"></strong> approved restaurants
                    </span>
                </div>
                <button type="button" x-show="query.trim()" x-cloak @click="query = ''; loadDirectory(1)" class="text-xs font-bold text-[#FF665F] hover:underline">
                    Clear search
                </button>
            </div>

            <div x-show="directoryError" x-cloak role="alert" class="rounded-2xl bg-white border border-[#FF665F]/40 p-8 text-center">
                <p class="font-display font-bold text-lg text-[#171717]">Could not load restaurants</p>
                <p class="text-sm text-[#777777] mt-1" x-text="directoryError"></p>
                <button type="button" @click="loadDirectory(meta.current_page || 1)" class="mt-4 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-xs px-5 py-2.5">Retry</button>
            </div>

            <div x-show="loadingDirectory" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 animate-pulse">
                @for ($i = 0; $i < 6; $i++)
                    <div class="rounded-[22px] bg-white border border-[#ECE8DE] overflow-hidden">
                        <div class="aspect-[16/10] bg-[#FFFBE6]"></div>
                        <div class="p-4 space-y-2.5">
                            <div class="h-3 bg-[#F2EFE7] rounded-full w-1/2"></div>
                            <div class="h-5 bg-[#ECE8DE] rounded-full w-3/4"></div>
                            <div class="h-3 bg-[#F2EFE7] rounded-full w-full"></div>
                            <div class="flex items-center justify-between pt-2">
                                <div class="flex gap-1.5">
                                    <div class="h-5 bg-[#FFFBE6] rounded-full w-16"></div>
                                    <div class="h-5 bg-[#FFFBE6] rounded-full w-14"></div>
                                </div>
                                <div class="w-8 h-8 rounded-full bg-[#ECE8DE]"></div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>

            <div x-show="!loadingDirectory && !directoryError && restaurants.length === 0" x-cloak class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center">
                <p class="font-display font-bold text-xl text-[#171717]">No restaurants found</p>
                <p class="text-sm text-[#777777] mt-1">Try adjusting your search keywords to see more local kitchens.</p>
            </div>

            <div x-show="!loadingDirectory && !directoryError && restaurants.length > 0" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <template x-for="rest in restaurants" :key="rest.id">
                    <article
                        x-data="{ coverErr: false }"
                        class="group bg-white rounded-[22px] border border-[#ECE8DE] overflow-hidden shadow-sm hover:shadow-huhu-soft hover:-translate-y-1 transition-all duration-300 flex flex-col"
                    >
                        {{-- Signature Food Image Header --}}
                        <div class="relative aspect-[16/10] bg-[#FFFBE6] overflow-hidden">
                            <a :href="restaurantUrl(rest.slug)" class="block w-full h-full">
                                <img
                                    :src="(resolveImg(rest.cover_image) && !coverErr) ? resolveImg(rest.cover_image) : foodVisual(rest).image"
                                    :alt="rest.name + ' — ' + foodVisual(rest).dish"
                                    x-on:error="coverErr = true"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </a>

                            {{-- Top-Left Status Pill ("Open Now") --}}
                            <span class="pointer-events-none absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur-sm px-2.5 py-1 text-[11px] font-bold text-[#171717] shadow-sm">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span x-text="rest.nearest_branch?.operating_status === 'offline' ? 'Open Soon' : 'Open Now'"></span>
                            </span>

                            {{-- Top-Right Favourite Toggle Button --}}
                            <button
                                type="button"
                                @click.prevent="toggleFavourite(rest.id)"
                                :aria-pressed="isFavourite(rest.id).toString()"
                                :aria-label="isFavourite(rest.id) ? 'Remove from favourites' : 'Save to favourites'"
                                :class="isFavourite(rest.id) ? 'bg-[#FF665F] text-white' : 'bg-[#171717]/45 text-white hover:bg-[#171717]/70'"
                                class="absolute top-3 right-3 w-8 h-8 rounded-full backdrop-blur-sm inline-flex items-center justify-center transition-all cursor-pointer shadow-sm"
                            >
                                <svg class="w-4 h-4" :fill="isFavourite(rest.id) ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                            </button>

                            {{-- Bottom-Left Distance Pill (when available) --}}
                            <template x-if="rest.distance_km !== undefined && rest.distance_km !== null">
                                <span class="pointer-events-none absolute bottom-2.5 left-3 inline-flex items-center gap-1 rounded-full bg-[#171717]/85 text-[#FFD900] px-2.5 py-0.5 text-[10px] font-bold shadow-sm">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    </svg>
                                    <span><span x-text="Number(rest.distance_km).toFixed(1)"></span> km</span>
                                </span>
                            </template>
                        </div>

                        {{-- Card Body --}}
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                {{-- Rating + Delivery Time Meta Row --}}
                                <div class="flex items-center gap-3 text-xs font-semibold text-[#555555]">
                                    <span class="inline-flex items-center gap-1 text-[#171717]">
                                        <span class="text-[#FFB800] text-sm leading-none">★</span>
                                        <span class="font-bold" x-text="foodVisual(rest).rating"></span>
                                        <span class="text-[#888888] font-medium" x-text="'(' + foodVisual(rest).reviews + ')'"></span>
                                    </span>

                                    <span class="inline-flex items-center gap-1 text-[#666666]">
                                        <svg class="w-3.5 h-3.5 text-[#171717]/70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span x-text="etaText(rest)"></span>
                                    </span>
                                </div>

                                {{-- Restaurant Name --}}
                                <h2 class="mt-1.5 font-display font-bold text-[17px] text-[#171717] leading-snug truncate group-hover:text-yellow-500 transition-colors">
                                    <a :href="restaurantUrl(rest.slug)" x-text="rest.name"></a>
                                </h2>

                                {{-- Short 1-Line Tagline --}}
                                <p class="mt-1 text-xs text-[#777777] line-clamp-1" x-text="rest.description || foodVisual(rest).dish"></p>
                            </div>

                            {{-- Bottom Tag Pills + Circular Arrow Link --}}
                            <div class="mt-3.5 pt-2.5 flex items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    <template x-for="tag in foodVisual(rest).tags" :key="tag">
                                        <span
                                            class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900]/65 px-2.5 py-0.5 text-[11px] font-bold text-[#7A5B00] truncate"
                                            x-text="tag"
                                        ></span>
                                    </template>
                                </div>

                                <a
                                    :href="restaurantUrl(rest.slug)"
                                    aria-label="View restaurant menu"
                                    class="shrink-0 w-8 h-8 rounded-full border border-[#E6DFCE] bg-[#FFFDF8] text-[#171717] group-hover:bg-[#FFD900] group-hover:border-[#FFD900] inline-flex items-center justify-center transition-all shadow-xs"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </article>
                </template>
            </div>

            {{-- Pagination --}}
            <nav x-show="!loadingDirectory && meta.last_page > 1" x-cloak aria-label="Pagination" class="flex items-center justify-center gap-2 pt-4">
                <button type="button" :disabled="meta.current_page <= 1" @click="loadDirectory(meta.current_page - 1)" class="rounded-xl bg-white border border-[#E6E2D8] disabled:opacity-40 px-4 py-2 text-xs font-bold text-[#171717]">
                    &larr; Previous
                </button>
                <span class="text-xs font-bold text-[#777777] px-3" x-text="'Page ' + meta.current_page + ' of ' + meta.last_page"></span>
                <button type="button" :disabled="meta.current_page >= meta.last_page" @click="loadDirectory(meta.current_page + 1)" class="rounded-xl bg-white border border-[#E6E2D8] disabled:opacity-40 px-4 py-2 text-xs font-bold text-[#171717]">
                    Next &rarr;
                </button>
            </nav>
        </section>

        {{-- =========================================================
             MODE 2: NEARBY BRANCHES (GET /restaurants/nearby)
        ========================================================== --}}
        <section x-show="mode === 'nearby'" x-cloak class="space-y-5">
            <div x-show="nearbyError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm font-medium text-[#171717]" x-text="nearbyError"></div>

            <div x-show="loadingNearby" class="grid grid-cols-1 md:grid-cols-2 gap-5 animate-pulse">
                <div class="h-36 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
                <div class="h-36 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            </div>

            <div x-show="!loadingNearby && !nearbySearched" class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center">
                <p class="font-display font-bold text-lg text-[#171717]">Find Online Branches Near You</p>
                <p class="text-sm text-[#777777] mt-1">Click <strong>Use GPS</strong> or enter coordinates above to discover branches within delivery range.</p>
            </div>

            <div x-show="!loadingNearby && nearbySearched && !nearbyError && nearbyBranches.length === 0" x-cloak class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center">
                <p class="font-display font-bold text-lg text-[#171717]">No branches within range</p>
                <p class="text-sm text-[#777777] mt-1">Try increasing the search radius or switching to All Restaurants.</p>
            </div>

            <div x-show="!loadingNearby && nearbyBranches.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <template x-for="branch in nearbyBranches" :key="branch.id">
                    <article class="bg-white rounded-[24px] border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm flex flex-col justify-between gap-4 transition-all">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold px-2.5 py-0.5 mb-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Online
                                    </span>
                                    <h3 class="font-display font-bold text-lg text-[#171717]" x-text="branch.restaurant?.name || branch.name"></h3>
                                    <p class="text-xs font-semibold text-[#777777]" x-text="branch.name"></p>
                                </div>
                                <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] text-xs font-extrabold px-3 py-1 shrink-0" x-text="branch.distance_km + ' km'"></span>
                            </div>
                            <p class="mt-2 text-xs text-[#777777]" x-text="[branch.address, branch.township, branch.city].filter(Boolean).join(', ')"></p>
                            <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-semibold text-[#171717]/80">
                                <span class="rounded-lg bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1" x-text="'Min order: ' + Number(branch.minimum_order_amount || 0).toLocaleString() + ' MMK'"></span>
                                <span class="rounded-lg bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1" x-show="branch.average_preparation_time" x-text="'~' + branch.average_preparation_time + ' min prep'"></span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#F2EFE7] flex items-center justify-between">
                            <span class="text-xs text-[#777777]" x-text="'Delivers up to ' + branch.delivery_radius_km + ' km'"></span>
                            <a :href="restaurantUrl(branch.restaurant?.slug || branch.slug)" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-4 py-2">
                                Open Menu &rarr;
                            </a>
                        </div>
                    </article>
                </template>
            </div>
        </section>
    </div>

    <script>
        window.huhuCustomerRestaurants = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($restaurantShowTemplate);

            return {
                mode: 'directory',
                query: '',
                loadingDirectory: true,
                directoryError: '',
                restaurants: [],
                meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
                favouriteIds: [],

                nearby: { lat: '', lng: '', radius_km: '5' },
                loadingNearby: false,
                nearbySearched: false,
                nearbyError: '',
                nearbyBranches: [],

                init() {
                    this.loadDirectory(1);
                    this.loadFavourites();
                },

                restaurantUrl(slug) {
                    return showTemplate.replace('__SLUG__', encodeURIComponent(slug || ''));
                },

                resolveImg(path) {
                    if (!path) return null;
                    return /^(https?:\/\/|data:|\/)/i.test(path) ? path : '/storage/' + path.replace(/^\/+/, '');
                },

                initials(name) {
                    const words = String(name || 'HH').trim().split(/\s+/);
                    return (words.length > 1 ? words[0][0] + words[1][0] : words[0].slice(0, 2)).toUpperCase();
                },

                foodVisual(rest) {
                    const hay = [rest?.name, rest?.description, rest?.slug]
                        .filter(Boolean)
                        .join(' ')
                        .toLowerCase();

                    if (/(kfc|chicken|fried|grill|bbq|wing|burger|spice|skewer|fast)/.test(hay)) {
                        return {
                            image: @js(asset('images/huhu-food-local.jpg')),
                            dish: 'Crispy Fried Chicken & Grill',
                            tags: ['Fried Chicken', 'Fast Food'],
                            eta: '15–25 min',
                            rating: '4.8',
                            reviews: '2.1k+',
                        };
                    }
                    if (/(noodle|ramen|soup|mohinga|shan|pho|broth|dumpling)/.test(hay)) {
                        return {
                            image: @js(asset('images/huhu-food-noodles.jpg')),
                            dish: 'Signature Noodle Bowl',
                            tags: ['Noodles', 'Asian'],
                            eta: '20–30 min',
                            rating: '4.8',
                            reviews: '1.9k+',
                        };
                    }
                    if (/(tea|boba|drink|juice|coffee|latte|milk)/.test(hay)) {
                        return {
                            image: @js(asset('images/huhu-food-drinks.jpg')),
                            dish: 'Hand-Shaken Brewed Tea',
                            tags: ['Drinks', 'Tea Bar'],
                            eta: '10–20 min',
                            rating: '4.7',
                            reviews: '1.6k+',
                        };
                    }
                    if (/(bakery|cake|sweet|pastry|croissant|bread|dessert|cafe|pizza)/.test(hay)) {
                        return {
                            image: @js(asset('images/huhu-food-bakery.jpg')),
                            dish: 'Freshly Baked Specialties',
                            tags: ['Bakery', 'Cafe'],
                            eta: '15–25 min',
                            rating: '4.9',
                            reviews: '1.4k+',
                        };
                    }
                    if (/(salad|healthy|green|vegan|bistro|garden|leaf|fresh)/.test(hay)) {
                        return {
                            image: @js(asset('images/huhu-food-healthy.jpg')),
                            dish: 'Fresh Harvest Bowl',
                            tags: ['Healthy', 'Salad'],
                            eta: '15–25 min',
                            rating: '4.7',
                            reviews: '1.2k+',
                        };
                    }
                    if (/(rice|curry|bowl|wok|kitchen|house)/.test(hay)) {
                        return {
                            image: @js(asset('images/huhu-food-rice.jpg')),
                            dish: 'Signature Rice Bowl',
                            tags: ['Rice Bowls', 'Local'],
                            eta: '20–30 min',
                            rating: '4.8',
                            reviews: '2.4k+',
                        };
                    }

                    const pool = [
                        { image: @js(asset('images/huhu-food-rice.jpg')), dish: 'Signature Rice Bowl', tags: ['Rice Bowls', 'Popular'], eta: '20–30 min', rating: '4.8', reviews: '1.8k+' },
                        { image: @js(asset('images/huhu-food-local.jpg')), dish: 'Crispy Grill Platter', tags: ['Grill', 'Local'], eta: '18–28 min', rating: '4.7', reviews: '1.5k+' },
                        { image: @js(asset('images/huhu-food-noodles.jpg')), dish: 'Warm Noodle Soup', tags: ['Noodles', 'Asian'], eta: '20–30 min', rating: '4.8', reviews: '2.0k+' },
                        { image: @js(asset('images/huhu-food-bakery.jpg')), dish: 'Artisan Cafe Set', tags: ['Bakery', 'Cafe'], eta: '15–25 min', rating: '4.9', reviews: '1.1k+' },
                    ];
                    return pool[(Number(rest?.id || 0)) % pool.length];
                },

                etaText(rest) {
                    const prep = rest?.nearest_branch?.average_preparation_time;
                    if (prep) {
                        return `${prep}–${Number(prep) + 10} min`;
                    }
                    return this.foodVisual(rest).eta;
                },

                isFavourite(id) {
                    return this.favouriteIds.includes(id);
                },

                async loadFavourites() {
                    try {
                        const res = await window.axios.get(@js(route('favourites.index')), { headers });
                        this.favouriteIds = (res.data?.data || []).map((f) => f.restaurant_profile_id);
                    } catch (e) {}
                },

                async toggleFavourite(restaurantId) {
                    try {
                        const res = await window.axios.post(`/favourites/${restaurantId}/toggle`, {}, { headers });
                        if (res.data?.favourited) {
                            if (!this.favouriteIds.includes(restaurantId)) this.favouriteIds.push(restaurantId);
                        } else {
                            this.favouriteIds = this.favouriteIds.filter((id) => id !== restaurantId);
                        }
                    } catch (e) {}
                },

                async loadDirectory(page = 1) {
                    this.loadingDirectory = true;
                    this.directoryError = '';
                    try {
                        const params = { page };
                        if (this.query.trim()) params.q = this.query.trim();
                        const res = await window.axios.get(@js(route('restaurants.index')), { params, headers });
                        this.restaurants = res.data?.data || [];
                        this.meta = res.data?.meta || this.meta;
                    } catch (err) {
                        this.directoryError = err?.response?.data?.message || 'Unable to fetch restaurant directory.';
                    } finally {
                        this.loadingDirectory = false;
                    }
                },

                useMyLocation() {
                    this.nearbyError = '';
                    if (!navigator.geolocation) {
                        this.nearbyError = 'Geolocation is not supported by your browser. Please enter coordinates manually.';
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.nearby.lat = Number(pos.coords.latitude).toFixed(6);
                            this.nearby.lng = Number(pos.coords.longitude).toFixed(6);
                            this.loadNearby();
                        },
                        () => {
                            this.nearbyError = 'Location access was denied. Enter coordinates manually to search nearby branches.';
                        }
                    );
                },

                async loadNearby() {
                    if (this.nearby.lat === '' || this.nearby.lng === '') {
                        this.nearbyError = 'Please enter both latitude and longitude (or click Use GPS).';
                        return;
                    }
                    this.loadingNearby = true;
                    this.nearbySearched = true;
                    this.nearbyError = '';
                    try {
                        const res = await window.axios.get(@js(route('restaurants.nearby')), {
                            params: {
                                lat: this.nearby.lat,
                                lng: this.nearby.lng,
                                radius_km: this.nearby.radius_km,
                            },
                            headers,
                        });
                        this.nearbyBranches = res.data?.data || [];
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.nearbyError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to find nearby branches.');
                    } finally {
                        this.loadingNearby = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
