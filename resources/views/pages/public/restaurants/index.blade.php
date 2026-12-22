@php
    $cuisineList = $cuisines ?? collect();
    $quickKeywords = [
        ['label' => 'All', 'value' => '', 'icon' => 'grid'],
        ['label' => 'Chicken & Grill', 'value' => 'grill', 'icon' => 'flame'],
        ['label' => 'Noodle', 'value' => 'noodle', 'icon' => 'bowl'],
        ['label' => 'Rice', 'value' => 'rice', 'icon' => 'sparkle'],
        ['label' => 'Bakery', 'value' => 'bakery', 'icon' => 'cake'],
        ['label' => 'Tea & Drinks', 'value' => 'tea', 'icon' => 'cup'],
        ['label' => 'Healthy', 'value' => 'salad', 'icon' => 'leaf'],
        ['label' => 'Pizza', 'value' => 'pizza', 'icon' => 'slice'],
    ];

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

<x-public-layout title="Browse Restaurants — HuHu Food Delivery" active-nav="restaurants">
    <div
        x-data="huhuRestaurantDirectory({
            endpoint: @js(route('restaurants.index')),
            detailBaseUrl: @js(url('/restaurants')),
            fallbackLocation: @js($defaultLocation),
        })"
        class="py-6 sm:py-9"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            {{-- =========================================================
                 TOP SOFT YELLOW BANNER (Matching Reference Design)
            ========================================================== --}}
            <div class="mb-7 rounded-[26px] bg-gradient-to-r from-[#FFFBE6] via-[#FFF6C8] to-[#FFFBE6] border border-[#FFD900]/70 px-5 py-4 sm:px-7 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-[#FFD900] border-2 border-white shadow-sm flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 15h16M5 15a7 7 0 0114 0M12 6v2M3 18h18"/>
                        </svg>
                    </div>
                    <div>
                        <div class="font-display font-bold text-base sm:text-lg text-[#171717] leading-snug">
                            Ready to order from your favorite local kitchen?
                        </div>
                        <p class="text-xs sm:text-sm text-[#171717]/75 mt-0.5" x-text="locationSummary"></p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    @auth
                        <a
                            href="{{ $dashboardUrl }}"
                            class="inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-2.5 shadow-sm transition-all"
                        >
                            <span>Open Dashboard</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        <button
                            type="button"
                            @click="openRoleSelection()"
                            class="inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-2.5 shadow-sm transition-all"
                        >
                            <span>Get Started</span>
                            <span aria-hidden="true">&rarr;</span>
                        </button>
                    @endauth
                </div>
            </div>

            {{-- =========================================================
                 HEADING + SINGLE-LINE SEARCH BAR, CATEGORY DROPDOWN & NEAR ME
            ========================================================== --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-7">
                <div class="shrink-0">
                    <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-[#171717]">
                        Restaurants
                    </h1>
                    <p class="mt-1 text-sm text-[#777777]">
                        Discover great food from your favorite restaurants.
                    </p>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2.5 w-full lg:w-auto">
                    {{-- Pill Search Input --}}
                    <div class="relative flex items-center flex-1 min-w-0 sm:w-64 lg:w-72 xl:w-80">
                        <label for="restaurant-search" class="sr-only">Search approved restaurants</label>
                        <span class="pointer-events-none absolute left-3.5 sm:left-4 text-[#888888]">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            id="restaurant-search"
                            type="search"
                            x-model="searchQuery"
                            @input="onSearchInput()"
                            placeholder="Search restaurants or dishes..."
                            class="w-full pl-9 sm:pl-11 pr-14 sm:pr-16 py-2.5 rounded-full bg-white border border-[#E6E2D8] focus:border-[#FFD900] focus:ring-2 focus:ring-[#FFD900]/40 text-xs sm:text-sm font-medium text-[#171717] placeholder-[#999999] shadow-xs transition-all"
                        />
                        <button
                            type="button"
                            x-show="isSearching"
                            x-cloak
                            @click="clearSearch()"
                            class="absolute right-2 sm:right-2.5 inline-flex items-center rounded-full bg-[#FFFBE6] hover:bg-[#FFD900] text-[#171717] font-bold text-[11px] px-2 sm:px-2.5 py-1 transition-colors"
                        >
                            Clear
                        </button>
                    </div>

                    {{-- Combined Food Categories Dropdown Button --}}
                    <div
                        x-data="{
                            categoryOpen: false,
                            quickCategories: @js($quickKeywords),
                            get activeCategoryLabel() {
                                const q = (this.searchQuery || '').trim().toLowerCase();
                                const found = this.quickCategories.find(c => c.value !== '' && c.value === q);
                                return found ? found.label : 'Categories';
                            },
                            get hasActiveCategory() {
                                const q = (this.searchQuery || '').trim().toLowerCase();
                                return this.quickCategories.some(c => c.value !== '' && c.value === q);
                            },
                        }"
                        @click.outside="categoryOpen = false"
                        @keydown.escape.window="categoryOpen = false"
                        class="relative shrink-0"
                    >
                        <button
                            type="button"
                            @click="categoryOpen = !categoryOpen"
                            :aria-expanded="categoryOpen"
                            aria-haspopup="listbox"
                            :class="hasActiveCategory
                                ? 'bg-[#FFD900] text-[#171717] border-[#FFD900] shadow-sm'
                                : 'bg-white hover:bg-[#FFFBE6] text-[#171717] border-[#E6E2D8] hover:border-[#FFD900] shadow-xs'"
                            class="inline-flex items-center justify-center gap-1.5 sm:gap-2 rounded-full border font-bold text-xs sm:text-sm px-3 sm:px-4 py-2.5 whitespace-nowrap transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                            <span class="max-w-[92px] sm:max-w-[140px] truncate" x-text="activeCategoryLabel"></span>
                            <svg
                                :class="categoryOpen ? 'rotate-180' : ''"
                                class="w-3.5 h-3.5 shrink-0 transition-transform duration-200"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2.5"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        {{-- Dropdown Options Panel --}}
                        <div
                            x-show="categoryOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1.5 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-120"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                            role="listbox"
                            aria-label="Food categories"
                            class="absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-[#ECE8DE] shadow-[0_14px_34px_-10px_rgba(23,23,23,0.18)] p-1.5 z-40"
                        >
                            @foreach ($quickKeywords as $chip)
                                <button
                                    type="button"
                                    role="option"
                                    @click="{{ $chip['value'] === '' ? 'clearSearch()' : 'setQuickFilter(' . \Illuminate\Support\Js::from($chip['value']) . ')' }}; categoryOpen = false"
                                    :aria-selected="searchQuery.trim().toLowerCase() === @js($chip['value'])"
                                    :class="(searchQuery.trim().toLowerCase() === @js($chip['value']))
                                        ? 'bg-[#FFFBE6] text-[#171717] ring-1 ring-[#FFD900]/80'
                                        : 'text-[#171717] hover:bg-[#FFFDF4]'"
                                    class="w-full flex items-center justify-between gap-2.5 rounded-xl px-3 py-2 text-left text-xs sm:text-sm font-bold transition-colors cursor-pointer"
                                >
                                    <span class="inline-flex items-center gap-2.5 min-w-0">
                                        @if ($chip['icon'] === 'grid')
                                            <svg class="w-4 h-4 shrink-0 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                        @elseif ($chip['icon'] === 'flame')
                                            <svg class="w-4 h-4 shrink-0 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                                        @elseif ($chip['icon'] === 'bowl')
                                            <svg class="w-4 h-4 shrink-0 text-[#D99F00]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16M5 11a7 7 0 0014 0M9 19h6"/></svg>
                                        @elseif ($chip['icon'] === 'cup')
                                            <svg class="w-4 h-4 shrink-0 text-[#D99F00]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8l-1 12H9L8 7zm4-4v4"/></svg>
                                        @elseif ($chip['icon'] === 'leaf')
                                            <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 21c.5-4.5 2.5-8 7-10 4.5-2 7-5 7-8-3 0-6 .5-9 2.5S5 11 5 21z"/></svg>
                                        @else
                                            <svg class="w-4 h-4 shrink-0 text-[#D99F00]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                                        @endif
                                        <span class="truncate">{{ $chip['label'] }}</span>
                                    </span>

                                    <svg
                                        x-show="searchQuery.trim().toLowerCase() === @js($chip['value'])"
                                        x-cloak
                                        class="w-4 h-4 shrink-0 text-[#FF665F]"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2.6"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Location Filter Pill Button --}}
                    <button
                        type="button"
                        @click="useMyLocation()"
                        :disabled="locationStatus === 'requesting' || loading"
                        class="inline-flex items-center justify-center gap-1.5 sm:gap-2 rounded-full bg-white hover:bg-[#FFFBE6] border border-[#E6E2D8] hover:border-[#FFD900] disabled:opacity-50 text-[#171717] font-bold text-xs sm:text-sm px-3 sm:px-4 py-2.5 shadow-xs transition-all shrink-0 whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 text-[#FF665F] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Near Me</span>
                    </button>
                </div>
            </div>

            {{-- Status / Count Strip --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5 text-xs sm:text-sm font-semibold text-[#777777]">
                <div>
                    <template x-if="loading">
                        <span>Loading approved restaurants...</span>
                    </template>
                    <template x-if="!loading && !error && !isSearching && meta.total > 0">
                        <span>
                            Showing <strong class="text-[#171717]" x-text="meta.from"></strong>&ndash;<strong class="text-[#171717]" x-text="meta.to"></strong>
                            of <strong class="text-[#171717]" x-text="meta.total"></strong> approved restaurants
                        </span>
                    </template>
                    <template x-if="!loading && !error && !isSearching && meta.total === 0">
                        <span>0 nearby approved restaurants found</span>
                    </template>
                    <template x-if="!loading && !error && isSearching">
                        <span>
                            Found <strong class="text-[#171717]" x-text="filteredRestaurants.length"></strong>
                            <span x-text="filteredRestaurants.length === 1 ? 'restaurant' : 'restaurants'"></span>
                            matching &ldquo;<span class="text-[#FF665F]" x-text="searchQuery.trim()"></span>&rdquo;
                        </span>
                    </template>
                </div>

                <div x-show="!loading && !error && !isSearching && meta.last_page > 1" x-cloak class="text-xs font-semibold">
                    Page <span class="text-[#171717]" x-text="meta.current_page"></span> of <span class="text-[#171717]" x-text="meta.last_page"></span>
                </div>
            </div>

            {{-- Loading Skeleton Grid (4-Column Reference Layout) --}}
            <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5" aria-busy="true" aria-label="Loading restaurant directory">
                @for ($i = 0; $i < 8; $i++)
                    <div class="bg-white rounded-[22px] border border-[#ECE8DE] overflow-hidden animate-pulse">
                        <div class="aspect-[16/10] bg-[#FFFBE6]"></div>
                        <div class="p-4 space-y-2.5">
                            <div class="h-3 bg-[#F2EFE7] rounded-full w-1/2"></div>
                            <div class="h-5 bg-[#ECE8DE] rounded-full w-3/4"></div>
                            <div class="flex items-center justify-between pt-2">
                                <div class="flex gap-1.5">
                                    <div class="h-5 bg-[#FFFBE6] rounded-full w-14"></div>
                                    <div class="h-5 bg-[#FFFBE6] rounded-full w-14"></div>
                                </div>
                                <div class="w-8 h-8 rounded-full bg-[#ECE8DE]"></div>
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
                class="rounded-[26px] bg-white border border-[#FF665F]/40 p-10 text-center max-w-lg mx-auto shadow-sm"
            >
                <div class="w-12 h-12 rounded-2xl bg-[#FF665F]/10 text-[#FF665F] inline-flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <h2 class="font-display font-bold text-xl text-[#171717]">Could Not Load Directory</h2>
                <p class="mt-2 text-sm text-[#777777]" x-text="error"></p>
                <button
                    type="button"
                    @click="retry()"
                    class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-sm transition-all"
                >
                    <span>Retry Loading</span>
                </button>
            </div>

            {{-- Empty State: No Search Matches --}}
            <div
                x-show="!loading && !error && isSearching && filteredRestaurants.length === 0"
                x-cloak
                class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto"
            >
                <div class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <h2 class="font-display font-bold text-xl text-[#171717]">No Matching Restaurants</h2>
                <p class="mt-2 text-sm text-[#777777]">
                    We couldn't find any approved restaurants matching &ldquo;<span class="font-semibold text-[#171717]" x-text="searchQuery.trim()"></span>&rdquo;.
                </p>
                <button
                    type="button"
                    @click="clearSearch()"
                    class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3 transition-all"
                >
                    <span>Show All Restaurants</span>
                </button>
            </div>

            {{-- Empty State: Zero Approved Restaurants --}}
            <div
                x-show="!loading && !error && !isSearching && filteredRestaurants.length === 0"
                x-cloak
                class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto"
            >
                <div class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                    </svg>
                </div>
                <h2 class="font-display font-bold text-xl text-[#171717]">No Approved Restaurants Yet</h2>
                <p class="mt-2 text-sm text-[#777777]">
                    We couldn't find any approved restaurant partners delivering near your selected location.
                </p>
                <a
                    href="{{ route('home') }}#choose-role"
                    class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 transition-all"
                >
                    <span>Become a Restaurant Partner</span>
                </a>
            </div>

            {{-- 4-Column Reference Restaurants Grid --}}
            <div
                x-show="!loading && !error && filteredRestaurants.length > 0"
                x-cloak
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5"
            >
                <template x-for="restaurant in filteredRestaurants" :key="restaurant.id">
                    <x-public-restaurant-card />
                </template>
            </div>

            {{-- Centered Circular Reference Pagination --}}
            <nav
                x-show="!loading && !error && meta.last_page > 1"
                x-cloak
                aria-label="Restaurant directory pagination"
                class="mt-10 flex items-center justify-center gap-2"
            >
                <button
                    type="button"
                    @click="prevPage()"
                    :disabled="currentPage <= 1"
                    aria-label="Previous page"
                    class="w-9 h-9 rounded-full bg-white border border-[#E6E2D8] hover:border-[#171717] disabled:opacity-40 disabled:cursor-not-allowed inline-flex items-center justify-center text-[#171717] transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                <template x-for="page in pageNumbers" :key="page">
                    <button
                        type="button"
                        @click="goToPage(page)"
                        :aria-current="page === currentPage ? 'page' : null"
                        :class="page === currentPage
                            ? 'bg-[#171717] text-[#FFD900] border-[#171717] shadow-sm'
                            : 'bg-white text-[#171717] border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6]'"
                        class="w-9 h-9 rounded-full border text-sm font-bold transition-all"
                        x-text="page"
                    ></button>
                </template>

                <button
                    type="button"
                    @click="nextPage()"
                    :disabled="currentPage >= meta.last_page"
                    aria-label="Next page"
                    class="w-9 h-9 rounded-full bg-white border border-[#E6E2D8] hover:border-[#171717] disabled:opacity-40 disabled:cursor-not-allowed inline-flex items-center justify-center text-[#171717] transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </nav>
        </div>
    </div>
</x-public-layout>
