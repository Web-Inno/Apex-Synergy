@php
    $cuisineList = $cuisines ?? collect();
    $quickKeywords = [
        ['label' => 'All', 'value' => ''],
        ['label' => 'Noodle', 'value' => 'noodle'],
        ['label' => 'Bakery', 'value' => 'bakery'],
        ['label' => 'Tea', 'value' => 'tea'],
        ['label' => 'Grill', 'value' => 'grill'],
        ['label' => 'Soup', 'value' => 'soup'],
        ['label' => 'Pizza', 'value' => 'pizza'],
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
@endphp

<x-public-layout title="Browse Restaurants — HuHu Food Delivery" active-nav="restaurants">
    <div
        x-data="huhuRestaurantDirectory({
            endpoint: @js(route('restaurants.index')),
            detailBaseUrl: @js(url('/restaurants')),
            fallbackLocation: @js($defaultLocation),
        })"
    >
        {{-- =========================================================
             PAGE HERO & SEARCH HEADER
        ========================================================== --}}
        <section class="relative overflow-hidden bg-[#FFD900]">
            <div class="pointer-events-none absolute -top-20 -right-20 w-72 h-72 rounded-full bg-[#FFC400]/75"></div>
            <div class="pointer-events-none absolute -bottom-24 left-6 w-64 h-64 rounded-full bg-[#FFC400]/70"></div>
            <span class="pointer-events-none absolute top-12 left-12 w-3.5 h-3.5 rounded-full bg-[#FF665F] huhu-float-slow"></span>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-10 pb-14 sm:pt-14 sm:pb-16">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/90 px-4 py-1.5 text-xs font-bold text-[#171717] shadow-sm mb-4">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        <span>Public Restaurant Directory</span>
                    </span>

                    <h1 class="font-display font-bold text-3xl sm:text-5xl leading-tight tracking-tight text-[#171717]">
                        Explore Approved Local Restaurants
                    </h1>

                    <p class="mt-3 text-sm sm:text-base text-[#171717]/80 max-w-xl leading-relaxed font-medium">
                        Discover every approved partner kitchen on HuHu — verified for quality and ready to serve your neighborhood.
                    </p>

                    {{-- Search Bar --}}
                    <div class="mt-6 max-w-xl">
                        <label for="restaurant-search" class="sr-only">Search approved restaurants</label>
                        <div class="relative flex items-center">
                            <span class="pointer-events-none absolute left-4 text-[#777777]">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input
                                id="restaurant-search"
                                type="search"
                                x-model="searchQuery"
                                @input="onSearchInput()"
                                placeholder="Search by restaurant name, dish style, or keyword..."
                                class="w-full pl-12 pr-24 py-4 rounded-2xl bg-white border-2 border-transparent focus:border-[#171717] focus:ring-0 text-sm sm:text-base font-medium text-[#171717] placeholder-[#777777] shadow-huhu-soft transition-all"
                            />
                            <button
                                type="button"
                                x-show="isSearching"
                                x-cloak
                                @click="clearSearch()"
                                class="absolute right-3 inline-flex items-center rounded-xl bg-[#FFFBE6] hover:bg-[#FFD900] text-[#171717] font-bold text-xs px-3 py-1.5 transition-colors"
                            >
                                Clear
                            </button>
                        </div>

                        {{-- Cuisine / Quick Filter Chips --}}
                        <div class="mt-3.5 flex flex-wrap items-center gap-2">
                            @if ($cuisineList->isNotEmpty())
                                <button
                                    type="button"
                                    @click="setCuisine('')"
                                    :class="activeCuisine === ''
                                        ? 'bg-[#171717] text-[#FFD900] border-[#171717]'
                                        : 'bg-white/90 hover:bg-white text-[#171717] border-white/80'"
                                    class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all"
                                >
                                    All Cuisines
                                </button>
                                @foreach ($cuisineList as $cuisine)
                                    <button
                                        type="button"
                                        @click="setCuisine(@js($cuisine->slug))"
                                        :class="activeCuisine === @js($cuisine->slug)
                                            ? 'bg-[#171717] text-[#FFD900] border-[#171717]'
                                            : 'bg-white/90 hover:bg-white text-[#171717] border-white/80'"
                                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all"
                                    >
                                        {{ $cuisine->name }}
                                    </button>
                                @endforeach
                            @else
                                @foreach ($quickKeywords as $chip)
                                    <button
                                        type="button"
                                        @click="{{ $chip['value'] === '' ? 'clearSearch()' : 'setQuickFilter(' . \Illuminate\Support\Js::from($chip['value']) . ')' }}"
                                        :class="(searchQuery.trim().toLowerCase() === @js($chip['value']))
                                            ? 'bg-[#171717] text-[#FFD900] border-[#171717]'
                                            : 'bg-white/90 hover:bg-white text-[#171717] border-white/80'"
                                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all"
                                    >
                                        {{ $chip['label'] }}
                                    </button>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Curved Bottom Edge --}}
            <div class="w-full overflow-hidden leading-none" aria-hidden="true">
                <svg class="relative block w-full h-8 sm:h-10 text-[#FFFDF8]" viewBox="0 0 1440 60" preserveAspectRatio="none" fill="currentColor">
                    <path d="M0,45 C360,0 1080,0 1440,45 L1440,60 L0,60 Z"/>
                </svg>
            </div>
        </section>

        {{-- =========================================================
             RESTAURANT LISTING & PAGINATION
        ========================================================== --}}
        <section class="py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                {{-- Nearby Location Banner --}}
                <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 sm:px-5 py-3.5">
                    <div class="flex items-start sm:items-center gap-2.5 text-xs sm:text-sm font-semibold text-[#171717]">
                        <span class="mt-0.5 sm:mt-0 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white border border-[#FFD900] text-[#171717]">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                        <span x-text="locationSummary"></span>
                    </div>
                    <button
                        type="button"
                        @click="useMyLocation()"
                        :disabled="locationStatus === 'requesting' || loading"
                        class="shrink-0 inline-flex items-center justify-center gap-2 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-white font-bold text-xs sm:text-sm px-4 py-2.5 transition-all"
                    >
                        <span>Use My Location</span>
                    </button>
                </div>

                {{-- Status / Summary Bar --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-7 pb-5 border-b border-[#ECE8DE]">
                    <div class="text-sm font-semibold text-[#171717]">
                        <template x-if="loading">
                            <span class="text-[#777777]">Loading nearby approved restaurants...</span>
                        </template>
                        <template x-if="!loading && !error && !isSearching && meta.total > 0">
                            <span>
                                Showing <strong x-text="meta.from"></strong>&ndash;<strong x-text="meta.to"></strong>
                                of <strong x-text="meta.total"></strong> approved restaurants
                            </span>
                        </template>
                        <template x-if="!loading && !error && !isSearching && meta.total === 0">
                            <span class="text-[#777777]">0 nearby approved restaurants found</span>
                        </template>
                        <template x-if="!loading && !error && isSearching">
                            <span>
                                Found <strong x-text="filteredRestaurants.length"></strong>
                                <span x-text="filteredRestaurants.length === 1 ? 'restaurant' : 'restaurants'"></span>
                                matching &ldquo;<span class="text-[#FF665F]" x-text="searchQuery.trim()"></span>&rdquo;
                            </span>
                        </template>
                    </div>

                    <div x-show="!loading && !error && !isSearching && meta.last_page > 1" x-cloak class="text-xs font-semibold text-[#777777]">
                        Page <span class="text-[#171717]" x-text="meta.current_page"></span> of <span class="text-[#171717]" x-text="meta.last_page"></span>
                    </div>
                </div>

                {{-- Loading Skeleton Grid --}}
                <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" aria-busy="true" aria-label="Loading restaurant directory">
                    @for ($i = 0; $i < 6; $i++)
                        <div class="bg-white rounded-[26px] border border-[#ECE8DE] overflow-hidden animate-pulse">
                            <div class="h-36 bg-[#FFFBE6]"></div>
                            <div class="p-6 space-y-3">
                                <div class="h-5 bg-[#ECE8DE] rounded-full w-2/3"></div>
                                <div class="h-3.5 bg-[#F2EFE7] rounded-full w-full"></div>
                                <div class="h-3.5 bg-[#F2EFE7] rounded-full w-5/6"></div>
                                <div class="h-3 bg-[#F2EFE7] rounded-full w-1/2 mt-3"></div>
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
                        class="mt-6 inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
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
                        class="mt-6 inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3 transition-all"
                    >
                        <span>Show All Restaurants</span>
                    </button>
                </div>

                {{-- Empty State: Zero Approved Restaurants in Backend --}}
                <div
                    x-show="!loading && !error && !isSearching && filteredRestaurants.length === 0"
                    x-cloak
                    class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center max-w-lg mx-auto"
                >
                    <div class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">No Approved Restaurants Yet</h2>
                    <p class="mt-2 text-sm text-[#777777]">
                        We couldn't find any approved restaurant partners delivering near your selected location. Try turning on location or check back soon.
                    </p>
                    <a
                        href="{{ route('home') }}#choose-role"
                        class="mt-6 inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                    >
                        <span>Become a Restaurant Partner</span>
                    </a>
                </div>

                {{-- Restaurants Grid --}}
                <div
                    x-show="!loading && !error && filteredRestaurants.length > 0"
                    x-cloak
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6"
                >
                    <template x-for="restaurant in filteredRestaurants" :key="restaurant.id">
                        <x-public-restaurant-card />
                    </template>
                </div>

                {{-- Backend Pagination Controls --}}
                <nav
                    x-show="!loading && !error && meta.last_page > 1"
                    x-cloak
                    aria-label="Restaurant directory pagination"
                    class="mt-12 flex flex-wrap items-center justify-center gap-2"
                >
                    <button
                        type="button"
                        @click="prevPage()"
                        :disabled="currentPage <= 1"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] disabled:opacity-40 disabled:cursor-not-allowed px-4 py-2.5 text-sm font-bold text-[#171717] transition-all"
                    >
                        <span aria-hidden="true">&larr;</span>
                        <span>Previous</span>
                    </button>

                    <template x-for="page in pageNumbers" :key="page">
                        <button
                            type="button"
                            @click="goToPage(page)"
                            :aria-current="page === currentPage ? 'page' : null"
                            :class="page === currentPage
                                ? 'bg-[#171717] text-[#FFD900] border-[#171717] shadow-sm'
                                : 'bg-white text-[#171717] border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6]'"
                            class="min-w-[42px] h-[42px] rounded-xl border text-sm font-bold transition-all"
                            x-text="page"
                        ></button>
                    </template>

                    <button
                        type="button"
                        @click="nextPage()"
                        :disabled="currentPage >= meta.last_page"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] disabled:opacity-40 disabled:cursor-not-allowed px-4 py-2.5 text-sm font-bold text-[#171717] transition-all"
                    >
                        <span>Next</span>
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </nav>
            </div>
        </section>
    </div>
</x-public-layout>
