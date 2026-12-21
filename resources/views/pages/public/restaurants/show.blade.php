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
    @endphp
    <div
        x-data="huhuRestaurantDetail({
            endpoint: @js(route('restaurants.index')),
            detailBaseUrl: @js(url('/restaurants')),
            slug: @js($slug),
            fallbackLocation: @js($defaultLocation),
        })"
        class="py-8 sm:py-12"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#777777]">
                <a href="{{ route('home') }}" class="hover:text-[#171717] transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('restaurants.index') }}" class="hover:text-[#171717] transition-colors">Restaurants</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#171717] truncate" x-text="restaurant ? restaurant.name : slug"></span>
            </nav>

            {{-- Loading Skeleton --}}
            <div x-show="loading" class="animate-pulse space-y-6" aria-busy="true" aria-label="Loading restaurant profile">
                <div class="rounded-[30px] bg-white border border-[#ECE8DE] overflow-hidden">
                    <div class="h-56 sm:h-64 bg-[#FFFBE6]"></div>
                    <div class="p-6 sm:p-10 space-y-4">
                        <div class="h-8 bg-[#ECE8DE] rounded-full w-1/2"></div>
                        <div class="h-4 bg-[#F2EFE7] rounded-full w-3/4"></div>
                        <div class="h-4 bg-[#F2EFE7] rounded-full w-2/3"></div>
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
                        @click="fetchRestaurant()"
                        class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                    >
                        <span>Try Again</span>
                    </button>
                    <a
                        href="{{ route('restaurants.index') }}"
                        class="inline-flex items-center gap-2 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] text-[#171717] font-bold text-sm px-6 py-3 transition-all"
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
                    <template x-if="locationFiltered">
                        <span>We couldn't find an approved restaurant with slug <code class="font-mono text-xs bg-[#FFFBE6] px-2 py-0.5 rounded-md text-[#171717]" x-text="slug"></code> delivering near you. It may be outside your delivery area or no longer listed.</span>
                    </template>
                    <template x-if="!locationFiltered">
                        <span>We couldn't find an approved restaurant with slug <code class="font-mono text-xs bg-[#FFFBE6] px-2 py-0.5 rounded-md text-[#171717]" x-text="slug"></code>. It may no longer be listed or hasn't been approved yet.</span>
                    </template>
                </p>
                <div class="mt-6">
                    <a
                        href="{{ route('restaurants.index') }}"
                        class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                    >
                        <span aria-hidden="true">&larr;</span>
                        <span>Browse All Approved Restaurants</span>
                    </a>
                </div>
            </div>

            {{-- Found Restaurant Profile --}}
            <div x-show="!loading && !error && !notFound && restaurant" x-cloak class="space-y-12">
                <article class="bg-white rounded-[30px] border border-[#ECE8DE] overflow-hidden shadow-huhu-soft">
                    {{-- Cover Banner --}}
                    <div class="relative h-52 sm:h-64 bg-[#FFD900] overflow-hidden">
                        <template x-if="restaurant && resolveImageUrl(restaurant.cover_image) && !coverFailed">
                            <img
                                :src="resolveImageUrl(restaurant.cover_image)"
                                :alt="restaurant.name + ' cover image'"
                                x-on:error="coverFailed = true"
                                class="w-full h-full object-cover"
                            />
                        </template>

                        <template x-if="!restaurant || !resolveImageUrl(restaurant.cover_image) || coverFailed">
                            <div class="relative w-full h-full bg-gradient-to-br from-[#FFD900] via-[#FFE659] to-[#FFFBE6]">
                                <div class="pointer-events-none absolute -top-16 -right-16 w-64 h-64 rounded-full bg-[#FFC400]/75"></div>
                                <div class="pointer-events-none absolute -bottom-20 left-10 w-56 h-56 rounded-full bg-[#FF665F]/15"></div>
                                <span class="pointer-events-none absolute top-10 left-12 w-4 h-4 rounded-full bg-white/80"></span>
                            </div>
                        </template>

                        <div class="absolute top-5 left-5 sm:top-6 sm:left-8">
                            <span class="inline-flex items-center gap-2 rounded-full bg-white/95 backdrop-blur-sm px-4 py-1.5 text-xs font-bold text-[#171717] shadow-sm">
                                <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                                <span>Approved HuHu Restaurant Partner</span>
                            </span>
                        </div>
                    </div>

                    {{-- Main Profile Content --}}
                    <div class="relative px-6 sm:px-10 pb-8 sm:pb-10">
                        {{-- Logo Avatar overlapping banner --}}
                        <div class="-mt-12 mb-5 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                            <div class="w-24 h-24 rounded-3xl bg-white border-4 border-white shadow-huhu-soft flex items-center justify-center overflow-hidden">
                                <template x-if="restaurant && resolveImageUrl(restaurant.logo) && !logoFailed">
                                    <img
                                        :src="resolveImageUrl(restaurant.logo)"
                                        :alt="restaurant.name + ' logo'"
                                        x-on:error="logoFailed = true"
                                        class="w-full h-full object-contain p-2"
                                    />
                                </template>
                                <template x-if="!restaurant || !resolveImageUrl(restaurant.logo) || logoFailed">
                                    <div class="w-full h-full bg-[#FFFBE6] flex items-center justify-center">
                                        <span class="font-display font-bold text-3xl text-[#171717]" x-text="restaurant ? initials(restaurant.name) : 'HH'"></span>
                                    </div>
                                </template>
                            </div>

                            <a
                                href="{{ route('restaurants.index') }}"
                                class="inline-flex items-center gap-2 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6] text-[#171717] font-bold text-xs sm:text-sm px-4 py-2.5 transition-all self-start sm:self-auto"
                            >
                                <span aria-hidden="true">&larr;</span>
                                <span>All Restaurants</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                            {{-- Left Description --}}
                            <div class="lg:col-span-8">
                                <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight" x-text="restaurant?.name"></h1>
                                <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-[#777777]" x-text="restaurant ? '@' + restaurant.slug : ''"></p>

                                <div class="mt-5">
                                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#777777] mb-2">About This Kitchen</h2>
                                    <p
                                        class="text-base text-[#171717]/85 leading-relaxed"
                                        x-text="restaurant?.description || 'This approved HuHu partner serves freshly prepared meals to customers across our delivery network.'"
                                    ></p>
                                </div>

                                {{-- Ordering CTA Box --}}
                                <div class="mt-8 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div>
                                        <div class="font-display font-bold text-lg text-[#171717]">Ready to order from <span x-text="restaurant?.name"></span>?</div>
                                        <p class="text-xs sm:text-sm text-[#171717]/75 mt-1">
                                            Sign in or create a free HuHu customer account to place orders and track deliveries.
                                        </p>
                                    </div>
                                    @auth
                                        <a
                                            href="{{ route(auth()->user()->dashboardRoute()) }}"
                                            class="shrink-0 inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                                        >
                                            <span>Open Dashboard</span>
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('home') }}#choose-role"
                                            class="shrink-0 inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                                        >
                                            <span>Get Started</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    @endauth
                                </div>
                            </div>

                            {{-- Right Contact Card --}}
                            <aside class="lg:col-span-4 rounded-[24px] bg-[#FFFDF8] border border-[#ECE8DE] p-6 space-y-4">
                                <h2 class="font-display font-bold text-lg text-[#171717]">Restaurant Contact</h2>

                                <div class="space-y-3 text-sm">
                                    <div class="flex items-start gap-3">
                                        <span class="w-9 h-9 rounded-xl bg-[#FFD900]/40 text-[#171717] inline-flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold uppercase tracking-wider text-[#777777]">Phone</div>
                                            <template x-if="restaurant?.phone">
                                                <a :href="'tel:' + restaurant.phone" class="font-bold text-[#171717] hover:text-[#FF665F] transition-colors" x-text="restaurant.phone"></a>
                                            </template>
                                            <template x-if="!restaurant?.phone">
                                                <span class="text-[#777777]">Not listed</span>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="flex items-start gap-3">
                                        <span class="w-9 h-9 rounded-xl bg-[#FFD900]/40 text-[#171717] inline-flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold uppercase tracking-wider text-[#777777]">Email</div>
                                            <template x-if="restaurant?.email">
                                                <a :href="'mailto:' + restaurant.email" class="font-bold text-[#171717] hover:text-[#FF665F] transition-colors break-all" x-text="restaurant.email"></a>
                                            </template>
                                            <template x-if="!restaurant?.email">
                                                <span class="text-[#777777]">Not listed</span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </div>
                </article>

                {{-- More Approved Restaurants --}}
                <section x-show="relatedRestaurants.length > 0" x-cloak>
                    <div class="flex items-end justify-between gap-4 mb-6">
                        <div>
                            <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">More Approved Restaurants</h2>
                            <p class="mt-1 text-sm text-[#777777]">Explore other local kitchens on HuHu.</p>
                        </div>
                        <a href="{{ route('restaurants.index') }}" class="text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2">
                            View All &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        <template x-for="restaurant in relatedRestaurants" :key="restaurant.id">
                            <x-public-restaurant-card />
                        </template>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-public-layout>
