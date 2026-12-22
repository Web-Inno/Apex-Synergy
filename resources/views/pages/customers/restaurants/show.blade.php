@php
    $resolvedSlug = $slug ?? request()->route('slug') ?? '';
    $restaurantsListUrl = Route::has('customer.restaurants.index') ? route('customer.restaurants.index') : route('restaurants.index');
    $cartPageUrl = Route::has('customer.cart.index') ? route('customer.cart.index') : url('/customer/cart');
@endphp

<x-customer-layout title="Restaurant Menu — HuHu Food Delivery" active-nav="restaurants">
    <div x-data="huhuCustomerRestaurantMenu(@js($resolvedSlug))" class="space-y-8 pb-20">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#777777]">
            <a href="{{ $restaurantsListUrl }}" class="hover:text-[#171717] transition-colors">Restaurants</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#171717] truncate" x-text="restaurant?.name || slug"></span>
        </nav>

        {{-- Toast Banner --}}
        <div
            x-show="toastMessage"
            x-cloak
            role="status"
            class="fixed top-20 right-4 z-50 max-w-sm rounded-2xl bg-[#171717] text-white px-5 py-3.5 shadow-huhu-card border border-[#FFD900]/40 flex items-center gap-3 text-sm font-semibold"
        >
            <span class="w-2.5 h-2.5 rounded-full bg-[#FFD900] shrink-0"></span>
            <span x-text="toastMessage"></span>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loadingRestaurant" class="animate-pulse space-y-6">
            <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 aspect-[4/3] rounded-[22px] bg-[#FFFBE6]"></div>
                <div class="lg:col-span-7 space-y-4">
                    <div class="h-8 bg-[#ECE8DE] rounded-full w-1/2"></div>
                    <div class="h-4 bg-[#F2EFE7] rounded-full w-3/4"></div>
                    <div class="h-24 bg-[#FFFBE6] rounded-2xl w-full"></div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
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
        </div>

        {{-- Error State --}}
        <div x-show="!loadingRestaurant && restaurantError" x-cloak role="alert" class="rounded-[28px] bg-white border border-[#FF665F]/40 p-10 text-center max-w-lg mx-auto">
            <h1 class="font-display font-bold text-2xl text-[#171717]">Restaurant Unavailable</h1>
            <p class="mt-2 text-sm text-[#777777]" x-text="restaurantError"></p>
            <a href="{{ $restaurantsListUrl }}" class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3">
                &larr; Back to Restaurants
            </a>
        </div>

        {{-- Restaurant Header + Branch Selector + Menu + Reviews --}}
        <div x-show="!loadingRestaurant && restaurant" x-cloak class="space-y-8">
            {{-- Storefront Hero Card (Unique Editorial Split Layout) --}}
            <article class="bg-white rounded-[30px] border border-[#ECE8DE] shadow-huhu-soft overflow-hidden">
                <div class="grid grid-cols-1 lg:grid-cols-12">
                    {{-- Left: Full-Bleed Signature Dish Showcase with Quick Add --}}
                    <div class="lg:col-span-5 relative min-h-[280px] sm:min-h-[340px] lg:min-h-full bg-[#FFFBE6] overflow-hidden">
                        <img
                            :src="featuredHeroImage"
                            :alt="(featuredDish?.name || restaurant?.name) + ' signature dish'"
                            x-on:error="coverFailed = true"
                            class="absolute inset-0 w-full h-full object-cover"
                        />

                        {{-- Subtle dark scrim for crisp readability --}}
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#171717]/90 via-[#171717]/20 to-transparent"></div>

                        {{-- Top-Left Open Status Pill --}}
                        <span class="absolute top-4 left-4 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur-sm px-3 py-1 text-xs font-bold text-[#171717] shadow-sm">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span x-text="selectedBranch?.operating_status === 'offline' ? 'Open Soon' : 'Open Now'"></span>
                        </span>

                        {{-- Bottom Signature Dish Spotlight + Direct "+ Add" Button --}}
                        <template x-if="featuredDish">
                            <div class="absolute inset-x-4 bottom-4 rounded-2xl bg-[#171717]/80 backdrop-blur-md border border-white/15 p-3.5 sm:p-4 text-white flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-[#FFD900]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900]"></span>
                                        <span>Signature Dish</span>
                                    </div>
                                    <div class="mt-0.5 font-display font-bold text-base sm:text-lg leading-snug truncate" x-text="featuredDish.name"></div>
                                    <div class="text-xs font-bold text-[#FFD900]" x-text="formatMoney(featuredDish.effective_price)"></div>
                                </div>

                                <button
                                    type="button"
                                    :disabled="!featuredDish.is_available"
                                    @click="featuredDish.is_available && openItemModal(featuredDish)"
                                    class="shrink-0 inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] hover:bg-[#FFE64D] disabled:bg-white/25 disabled:text-white/60 text-[#171717] font-extrabold text-xs sm:text-sm px-4 py-2.5 shadow-sm transition-all cursor-pointer"
                                >
                                    <span x-text="featuredDish.is_available ? '+ Add' : 'Sold Out'"></span>
                                </button>
                            </div>
                        </template>
                    </div>

                    {{-- Right: Clean Restaurant Identity, Branches, Stats & Contact --}}
                    <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between gap-6">
                        {{-- Top Identity Row --}}
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-start gap-3.5 min-w-0">
                                    {{-- Logo Badge --}}
                                    <div class="w-14 h-14 rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] flex items-center justify-center overflow-hidden shrink-0 shadow-xs">
                                        <template x-if="restaurant && resolveImg(restaurant.logo) && !logoFailed">
                                            <img
                                                :src="resolveImg(restaurant.logo)"
                                                :alt="restaurant.name + ' logo'"
                                                x-on:error="logoFailed = true"
                                                class="w-full h-full object-contain p-1.5"
                                            />
                                        </template>
                                        <template x-if="!restaurant || !resolveImg(restaurant.logo) || logoFailed">
                                            <span class="font-display font-bold text-xl text-[#171717]" x-text="initials(restaurant?.name)"></span>
                                        </template>
                                    </div>

                                    <div class="min-w-0">
                                        <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717] tracking-tight leading-tight" x-text="restaurant?.name"></h1>
                                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs font-semibold text-[#666666]">
                                            <span class="inline-flex items-center gap-1 rounded-full bg-[#171717] text-[#FFD900] px-2.5 py-0.5 font-bold">
                                                <span>★</span>
                                                <span x-text="reviewsMeta.average_restaurant_rating !== null ? reviewsMeta.average_restaurant_rating : '4.8'"></span>
                                                <span x-show="reviewsMeta.total > 0" class="text-white/75 font-medium" x-text="'(' + reviewsMeta.total + ')'"></span>
                                            </span>
                                            <template x-if="selectedBranch?.average_preparation_time">
                                                <span class="inline-flex items-center gap-1 rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-0.5 text-[#171717]">
                                                    <svg class="w-3.5 h-3.5 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <span x-text="selectedBranch.average_preparation_time + '–' + (Number(selectedBranch.average_preparation_time) + 10) + ' min'"></span>
                                                </span>
                                            </template>
                                            <template x-for="cuisine in (restaurant?.cuisines || [])" :key="cuisine.id">
                                                <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900]/75 px-2.5 py-0.5 text-[11px] font-bold text-[#7A5B00]" x-text="cuisine.name"></span>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                {{-- Save / Favourite Button --}}
                                <button
                                    type="button"
                                    @click="toggleFavourite()"
                                    :aria-pressed="isFavourite.toString()"
                                    :class="isFavourite ? 'bg-[#FF665F] text-white border-[#FF665F]' : 'bg-[#FFFDF8] text-[#171717] border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6]'"
                                    class="shrink-0 inline-flex items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition-all cursor-pointer"
                                >
                                    <svg class="w-4 h-4" :fill="isFavourite ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                    <span x-text="isFavourite ? 'Saved' : 'Save'"></span>
                                </button>
                            </div>

                            <p
                                class="text-sm text-[#666666] leading-relaxed"
                                x-text="restaurant?.description || 'Fresh meals crafted by our local kitchen partner.'"
                            ></p>
                        </div>

                        {{-- Branch Switcher + 3-Stat Delivery Strip --}}
                        <div class="space-y-4">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#888888] mb-2">Online Branch</div>
                                <div x-show="(restaurant?.branches || []).length === 0" class="text-xs font-medium text-[#777777]">
                                    No online branches accepting orders right now.
                                </div>
                                <div x-show="(restaurant?.branches || []).length > 0" class="flex flex-wrap items-center gap-2">
                                    <template x-for="branch in (restaurant?.branches || [])" :key="branch.id">
                                        <button
                                            type="button"
                                            @click="selectBranch(branch)"
                                            :class="selectedBranch?.id === branch.id
                                                ? 'bg-[#171717] text-[#FFD900] border-[#171717] shadow-xs'
                                                : 'bg-[#FFFDF8] text-[#171717] border-[#E6E2D8] hover:border-[#FFD900]'"
                                            class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all cursor-pointer"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span x-text="branch.name"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            {{-- 3 Crisp Delivery Stat Tiles --}}
                            <div x-show="selectedBranch" x-cloak class="grid grid-cols-3 gap-2.5">
                                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#888888]">Prep Time</div>
                                    <div class="mt-0.5 font-display font-bold text-sm sm:text-base text-[#171717]" x-text="(selectedBranch?.average_preparation_time || 20) + ' min'"></div>
                                </div>
                                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#888888]">Delivery Area</div>
                                    <div class="mt-0.5 font-display font-bold text-sm sm:text-base text-[#171717]" x-text="(selectedBranch?.delivery_radius_km || 5) + ' km'"></div>
                                </div>
                                <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900]/80 px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#7A5B00]">Min Order</div>
                                    <div class="mt-0.5 font-display font-bold text-sm sm:text-base text-[#171717]" x-text="Number(selectedBranch?.minimum_order_amount || 0) > 0 ? formatMoney(selectedBranch.minimum_order_amount) : 'No min'"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Clean Contact & Address Footer Strip --}}
                        <div class="pt-4 border-t border-[#ECE8DE] space-y-2.5 text-xs sm:text-sm">
                            <div class="flex items-start gap-2.5 text-[#171717]">
                                <span class="w-7 h-7 rounded-lg bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </span>
                                <span class="font-semibold leading-snug" x-text="formattedAddress"></span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-semibold text-[#555555]">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[#FF665F] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                    <span x-text="selectedBranch?.phone || restaurant?.phone || 'Not listed'"></span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 break-all">
                                    <svg class="w-3.5 h-3.5 text-[#171717] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <span x-text="restaurant?.email || 'Not listed'"></span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </article>

            {{-- Menu Section (Matching Public Reference Food Cards) --}}
            <section x-show="selectedBranch" class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-0.5 text-[11px] font-bold text-[#171717]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                            <span>Available Menu</span>
                        </span>
                        <h2 class="mt-2 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                            Menu at <span x-text="restaurant?.name"></span>
                        </h2>
                        <p class="text-xs sm:text-sm text-[#777777] mt-0.5" x-text="'Ordering from ' + (selectedBranch?.name || '')"></p>
                    </div>

                    <div x-show="menuCategories.length > 0" class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="activeCategoryId = 'all'"
                            :class="activeCategoryId === 'all' ? 'bg-[#FFD900] text-[#171717] border-[#FFD900] shadow-xs' : 'bg-white text-[#171717] border-[#ECE8DE] hover:border-[#FFD900]'"
                            class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all cursor-pointer"
                        >
                            All Foods
                        </button>
                        <template x-for="cat in menuCategories" :key="cat.id">
                            <button
                                type="button"
                                @click="activeCategoryId = cat.id"
                                :class="activeCategoryId === cat.id ? 'bg-[#FFD900] text-[#171717] border-[#FFD900] shadow-xs' : 'bg-white text-[#171717] border-[#ECE8DE] hover:border-[#FFD900]'"
                                class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-all cursor-pointer"
                                x-text="cat.name"
                            ></button>
                        </template>
                    </div>
                </div>

                <div x-show="loadingMenu" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 animate-pulse">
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

                <div x-show="!loadingMenu && menuError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-5 text-sm text-[#171717]" x-text="menuError"></div>

                <div x-show="!loadingMenu && !menuError && menuCategories.length === 0" x-cloak class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center">
                    <p class="font-display font-bold text-lg text-[#171717]">No published menu items available</p>
                    <p class="text-sm text-[#777777] mt-1">This branch doesn't have any approved menu items available for ordering right now.</p>
                </div>

                <div x-show="!loadingMenu && visibleMenuItems.length > 0" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                    <template x-for="(item, idx) in visibleMenuItems" :key="item.id">
                        <article
                            x-data="{ imgFailed: false }"
                            :class="item.is_available ? 'hover:shadow-huhu-soft hover:-translate-y-1 cursor-pointer' : 'opacity-65'"
                            @click="item.is_available && openItemModal(item)"
                            class="group bg-white rounded-[22px] border border-[#ECE8DE] overflow-hidden shadow-sm transition-all duration-300 flex flex-col"
                        >
                            {{-- Dish Photo --}}
                            <div class="relative aspect-[16/10] bg-[#FFFBE6] overflow-hidden">
                                <img
                                    :src="(resolveImg(item.image) && !imgFailed) ? resolveImg(item.image) : dishImageFor((item.name || '') + ' ' + (item.category_name || ''), idx)"
                                    :alt="item.name"
                                    x-on:error="imgFailed = true"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                    loading="lazy"
                                />

                                {{-- Top-Left Status / Featured Badge --}}
                                <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur-sm px-2.5 py-1 text-[11px] font-bold text-[#171717] shadow-sm">
                                    <span :class="item.is_available ? 'bg-emerald-500' : 'bg-slate-400'" class="w-2 h-2 rounded-full"></span>
                                    <span x-text="!item.is_available ? 'Sold Out' : (item.is_featured ? 'Popular' : 'Available')"></span>
                                </span>
                            </div>

                            {{-- Dish Body --}}
                            <div class="p-4 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                                        <span class="inline-flex items-center gap-1 text-[#666666]">
                                            <svg class="w-3.5 h-3.5 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span x-text="(item.preparation_time || selectedBranch?.average_preparation_time || 15) + ' min'"></span>
                                        </span>
                                        <div class="flex items-center gap-1.5">
                                            <span x-show="Number(item.effective_price) !== Number(item.base_price)" class="text-[11px] text-[#888888] line-through" x-text="formatMoney(item.base_price)"></span>
                                            <span class="font-display font-bold text-sm text-[#171717]" x-text="formatMoney(item.effective_price)"></span>
                                        </div>
                                    </div>

                                    <h3 class="mt-1.5 font-display font-bold text-[16px] text-[#171717] leading-snug line-clamp-1" x-text="item.name"></h3>
                                    <p class="mt-1 text-xs text-[#777777] leading-relaxed line-clamp-2" x-text="item.description || 'Freshly prepared to order by our kitchen team.'"></p>

                                    {{-- Dish Variants Preview --}}
                                    <div x-show="item.variants && item.variants.length > 0" class="mt-2.5 flex flex-wrap gap-1.5">
                                        <template x-for="variant in (item.variants || []).slice(0, 3)" :key="variant.id">
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-[#FFFDF8] border border-[#ECE8DE] px-2 py-0.5 text-[10px] font-semibold text-[#171717]">
                                                <span x-text="variant.name"></span>
                                                <span class="text-[#777777]" x-text="'· ' + formatMoney(variant.price)"></span>
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                <div class="mt-3.5 pt-2.5 flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900]/65 px-2.5 py-0.5 text-[11px] font-bold text-[#7A5B00] truncate" x-text="item.category_name || 'Dish'"></span>

                                    <button
                                        type="button"
                                        :disabled="!item.is_available"
                                        @click.stop="openItemModal(item)"
                                        class="shrink-0 rounded-full bg-[#171717] hover:bg-[#FFD900] hover:text-[#171717] disabled:bg-[#CFC9BC] disabled:text-white text-[#FFD900] font-bold text-xs px-3.5 py-1.5 transition-colors cursor-pointer"
                                    >
                                        <span x-text="item.is_available ? '+ Add' : 'Sold Out'"></span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </section>

            {{-- Customer Reviews Section --}}
            <section class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 sm:p-8 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-bold text-2xl text-[#171717]">Ratings &amp; Customer Feedback</h2>
                        <p class="text-xs text-[#777777] mt-0.5" x-text="reviewsMeta.total + ' published review(s)'"></p>
                    </div>
                    <div x-show="reviewsMeta.average_restaurant_rating !== null" x-cloak class="inline-flex items-center gap-2 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-2">
                        <svg class="w-5 h-5 text-[#FFC400]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        <span class="font-display font-bold text-xl text-[#171717]" x-text="reviewsMeta.average_restaurant_rating"></span>
                        <span class="text-xs font-semibold text-[#777777]">/ 5</span>
                    </div>
                </div>

                <div x-show="loadingReviews" class="grid grid-cols-1 md:grid-cols-2 gap-4 animate-pulse">
                    <div class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                    <div class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                </div>

                <div x-show="!loadingReviews && reviews.length === 0" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-6 text-center text-sm text-[#777777]">
                    No reviews published for this restaurant yet. Complete an order to be the first to share feedback!
                </div>

                <div x-show="!loadingReviews && reviews.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <template x-for="rev in reviews" :key="rev.id">
                        <article class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 sm:p-5 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-[#171717] truncate" x-text="rev.customer?.name || 'HuHu Customer'"></div>
                                    <div class="text-[11px] font-semibold text-[#777777]" x-show="rev.created_at" x-text="formatReviewDate(rev.created_at)"></div>
                                </div>
                                <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#171717] text-[#FFD900] text-xs font-bold px-2.5 py-0.5">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                        <span x-text="rev.restaurant_rating + '/5'"></span>
                                    </span>
                                    <span x-show="rev.delivery_rating" class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] text-[11px] font-bold px-2 py-0.5" x-text="'Delivery ' + rev.delivery_rating + '/5'"></span>
                                </div>
                            </div>
                            <p x-show="rev.comment" class="text-xs sm:text-sm text-[#555555] leading-relaxed" x-text="rev.comment"></p>
                            <p x-show="!rev.comment" class="text-xs italic text-[#999999]">Rated without written comment.</p>
                        </article>
                    </template>
                </div>

                {{-- Reviews Pagination --}}
                <div x-show="!loadingReviews && reviewsMeta.total > 10" x-cloak class="flex items-center justify-between pt-2 border-t border-[#F2EFE7]">
                    <button
                        type="button"
                        @click="loadReviews((reviewsMeta.current_page || 1) - 1)"
                        :disabled="(reviewsMeta.current_page || 1) <= 1"
                        class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] disabled:opacity-40 px-4 py-2 text-xs font-bold text-[#171717]"
                    >
                        &larr; Previous
                    </button>
                    <span class="text-xs font-bold text-[#777777]" x-text="'Page ' + (reviewsMeta.current_page || 1) + ' of ' + Math.ceil((reviewsMeta.total || 1) / 10)"></span>
                    <button
                        type="button"
                        @click="loadReviews((reviewsMeta.current_page || 1) + 1)"
                        :disabled="(reviewsMeta.current_page || 1) * 10 >= (reviewsMeta.total || 0)"
                        class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] disabled:opacity-40 px-4 py-2 text-xs font-bold text-[#171717]"
                    >
                        Next &rarr;
                    </button>
                </div>
            </section>
        </div>

        {{-- =========================================================
             FLOATING CART SUMMARY BAR (LIVE FROM GET /cart)
        ========================================================== --}}
        <div x-show="cartSummary.item_count > 0" x-cloak class="fixed bottom-20 md:bottom-5 inset-x-4 z-40 pointer-events-none">
            <div class="max-w-xl mx-auto pointer-events-auto">
                <a
                    href="{{ $cartPageUrl }}"
                    class="flex items-center justify-between gap-4 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white px-5 py-3.5 shadow-huhu-card border border-[#FFD900]/40 transition-all"
                >
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-[#FFD900] text-[#171717] font-display font-bold text-sm inline-flex items-center justify-center" x-text="cartSummary.item_count"></span>
                        <div>
                            <div class="text-xs font-bold text-[#FFD900]">View Your Cart</div>
                            <div class="text-xs text-white/75" x-text="cartBranchName || 'Ready for checkout'"></div>
                        </div>
                    </div>
                    <div class="font-display font-bold text-base text-white" x-text="formatMoney(cartSummary.subtotal)"></div>
                </a>
            </div>
        </div>

        {{-- =========================================================
             ITEM DETAIL & VARIANT SELECTION MODAL
        ========================================================== --}}
        <div
            x-show="activeItem"
            x-cloak
            role="dialog"
            aria-modal="true"
            class="!mt-0 fixed inset-0 z-[70] flex items-end sm:items-center justify-center bg-[#171717]/60 backdrop-blur-sm p-0 sm:p-4"
            @keydown.escape.window="closeItemModal()"
        >
            <div @click.outside="closeItemModal()" class="w-full sm:max-w-lg bg-white rounded-t-[30px] sm:rounded-[30px] border border-[#ECE8DE] shadow-huhu-card p-6 sm:p-7 max-h-[90vh] overflow-y-auto space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="font-display font-bold text-2xl text-[#171717]" x-text="activeItem?.name"></h3>
                        <p x-show="activeItem?.description" class="mt-1 text-sm text-[#777777]" x-text="activeItem?.description"></p>
                    </div>
                    <button type="button" @click="closeItemModal()" aria-label="Close" class="w-9 h-9 rounded-full bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] inline-flex items-center justify-center font-bold">✕</button>
                </div>

                {{-- Variant Selector --}}
                <div x-show="activeItem?.variants && activeItem.variants.length > 0" class="space-y-2.5">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Choose Variant</div>
                    <div class="space-y-2">
                        <template x-for="variant in (activeItem?.variants || [])" :key="variant.id">
                            <label
                                :class="!variant.is_available ? 'opacity-50 cursor-not-allowed' : (itemForm.variantId === variant.id ? 'border-[#171717] bg-[#FFFBE6]' : 'border-[#ECE8DE] bg-[#FFFDF8] hover:border-[#FFD900] cursor-pointer')"
                                class="flex items-center justify-between gap-3 rounded-2xl border p-3.5 transition-all"
                            >
                                <div class="flex items-center gap-3">
                                    <input type="radio" name="item_variant" :value="variant.id" :disabled="!variant.is_available" x-model.number="itemForm.variantId" class="text-[#171717] focus:ring-[#FFD900]" />
                                    <span class="text-sm font-bold text-[#171717]" x-text="variant.name + (variant.is_available ? '' : ' (Unavailable)')"></span>
                                </div>
                                <span class="font-display font-bold text-sm text-[#171717]" x-text="formatMoney(variant.price)"></span>
                            </label>
                        </template>
                    </div>
                </div>

                {{-- Special Instructions --}}
                <div>
                    <label for="item-instructions" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Special Instructions (Optional)</label>
                    <textarea id="item-instructions" rows="2" maxlength="500" x-model="itemForm.specialInstructions" placeholder="e.g. Less spicy, no onions..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                </div>

                <div x-show="itemFormError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#FF665F]" x-text="itemFormError"></div>

                {{-- Quantity & Add Button --}}
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
                    <div class="inline-flex items-center justify-center rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-2 py-1.5">
                        <button type="button" @click="itemForm.quantity = Math.max(1, itemForm.quantity - 1)" class="w-9 h-9 rounded-xl font-bold text-lg hover:bg-[#FFFBE6]">−</button>
                        <span class="w-10 text-center font-display font-bold text-base" x-text="itemForm.quantity"></span>
                        <button type="button" @click="itemForm.quantity = Math.min(99, itemForm.quantity + 1)" class="w-9 h-9 rounded-xl font-bold text-lg hover:bg-[#FFFBE6]">+</button>
                    </div>
                    <button
                        type="button"
                        :disabled="addingToCart"
                        @click="submitAddToCart(false)"
                        class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-60 text-[#FFD900] font-bold text-sm py-3.5 px-5 shadow-huhu-btn transition-all"
                    >
                        <span x-text="addingToCart ? 'Adding...' : 'Add to Cart • ' + formatMoney(selectedUnitPrice * itemForm.quantity)"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- =========================================================
             409 SINGLE-BRANCH CART REPLACEMENT CONFIRMATION MODAL
        ========================================================== --}}
        <div
            x-show="showReplaceConfirm"
            x-cloak
            role="dialog"
            aria-modal="true"
            class="!mt-0 fixed inset-0 z-[70] flex items-center justify-center bg-[#171717]/65 backdrop-blur-sm p-4"
        >
            <div class="w-full max-w-md bg-white rounded-[28px] border border-[#ECE8DE] shadow-huhu-card p-6 sm:p-7 space-y-4">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF2F1] text-[#FF665F] text-xs font-bold px-3 py-1">Switch Restaurant Branch?</span>
                <h3 class="font-display font-bold text-2xl text-[#171717]">Replace your existing cart?</h3>
                <p class="text-sm text-[#777777] leading-relaxed" x-text="replaceConfirmMessage"></p>
                <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                    <button type="button" @click="showReplaceConfirm = false" class="flex-1 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-[#171717] font-bold text-sm py-3">
                        Keep Current Cart
                    </button>
                    <button type="button" :disabled="addingToCart" @click="submitAddToCart(true)" class="flex-1 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm py-3 shadow-huhu-btn">
                        Replace &amp; Add Item
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.huhuCustomerRestaurantMenu = function (slug) {
            const headers = { Accept: 'application/json' };

            return {
                slug,
                loadingRestaurant: true,
                restaurantError: '',
                restaurant: null,
                coverFailed: false,
                logoFailed: false,
                selectedBranch: null,
                isFavourite: false,

                loadingMenu: false,
                menuError: '',
                menuCategories: [],
                activeCategoryId: 'all',

                loadingReviews: false,
                reviews: [],
                reviewsMeta: { average_restaurant_rating: null, total: 0, current_page: 1 },

                cartSummary: { item_count: 0, subtotal: 0 },
                cartBranchName: '',

                activeItem: null,
                itemForm: { variantId: null, quantity: 1, specialInstructions: '' },
                itemFormError: '',
                addingToCart: false,

                showReplaceConfirm: false,
                replaceConfirmMessage: '',
                toastMessage: '',

                init() {
                    this.loadRestaurant();
                    this.loadCart();
                },

                get selectedUnitPrice() {
                    if (!this.activeItem) return 0;
                    if (this.itemForm.variantId && Array.isArray(this.activeItem.variants)) {
                        const v = this.activeItem.variants.find((x) => x.id === this.itemForm.variantId);
                        if (v) return Number(v.price || 0);
                    }
                    return Number(this.activeItem.effective_price || this.activeItem.base_price || 0);
                },

                get formattedAddress() {
                    const b = this.selectedBranch;
                    if (!b) return 'Verified HuHu partner kitchen — exact branch address shown at checkout.';
                    return [b.address, b.township, b.city].filter(Boolean).join(', ') || 'Verified HuHu partner kitchen.';
                },

                get allMenuItems() {
                    const items = [];
                    for (const cat of (this.menuCategories || [])) {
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

                get visibleMenuItems() {
                    if (this.activeCategoryId === 'all') return this.allMenuItems;
                    return this.allMenuItems.filter((i) => String(i.category_id) === String(this.activeCategoryId));
                },

                get featuredDish() {
                    const items = this.allMenuItems;
                    return items.find((i) => i.is_featured) || items[0] || null;
                },

                get featuredHeroImage() {
                    if (!this.coverFailed) {
                        const dishImg = this.resolveImg(this.featuredDish?.image);
                        if (dishImg) return dishImg;
                        const coverImg = this.resolveImg(this.restaurant?.cover_image);
                        if (coverImg) return coverImg;
                    }
                    return this.dishImageFor(
                        [this.featuredDish?.name, this.restaurant?.name, this.restaurant?.description].filter(Boolean).join(' '),
                        0
                    );
                },

                initials(name) {
                    const words = String(name || 'HH').trim().split(/\s+/);
                    return (words.length > 1 ? words[0][0] + words[1][0] : words[0].slice(0, 2)).toUpperCase();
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

                resolveImg(path) {
                    if (!path) return null;
                    return /^(https?:\/\/|data:|\/)/i.test(path) ? path : '/storage/' + path.replace(/^\/+/, '');
                },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                flashToast(msg) {
                    this.toastMessage = msg;
                    setTimeout(() => {
                        if (this.toastMessage === msg) this.toastMessage = '';
                    }, 3000);
                },

                async loadRestaurant() {
                    this.loadingRestaurant = true;
                    this.restaurantError = '';
                    try {
                        const res = await window.axios.get(`/restaurants/${encodeURIComponent(this.slug)}`, { headers });
                        this.restaurant = res.data?.data || null;
                        if (!this.restaurant) {
                            this.restaurantError = 'Restaurant not found.';
                            return;
                        }
                        if (this.restaurant.branches && this.restaurant.branches.length > 0) {
                            this.selectBranch(this.restaurant.branches[0]);
                        }
                        this.loadReviews();
                        this.checkFavourite();
                    } catch (err) {
                        this.restaurantError = err?.response?.status === 404
                            ? 'This restaurant could not be found or is not approved.'
                            : (err?.response?.data?.message || 'Unable to load restaurant details.');
                    } finally {
                        this.loadingRestaurant = false;
                    }
                },

                async selectBranch(branch) {
                    this.selectedBranch = branch;
                    this.activeCategoryId = 'all';
                    this.loadingMenu = true;
                    this.menuError = '';
                    this.menuCategories = [];
                    try {
                        const res = await window.axios.get(`/branches/${encodeURIComponent(branch.slug)}/menu`, { headers });
                        this.menuCategories = res.data?.categories || [];
                    } catch (err) {
                        this.menuError = err?.response?.data?.message || 'Unable to load branch menu.';
                    } finally {
                        this.loadingMenu = false;
                    }
                },

                formatReviewDate(iso) {
                    if (!iso) return '';
                    try {
                        return new Date(iso).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
                    } catch (e) {
                        return '';
                    }
                },

                async loadReviews(page = 1) {
                    if (!this.restaurant?.id) return;
                    this.loadingReviews = true;
                    try {
                        const res = await window.axios.get(`/restaurants/${this.restaurant.id}/reviews`, {
                            params: { page: Math.max(1, page) },
                            headers,
                        });
                        this.reviews = res.data?.data || [];
                        this.reviewsMeta = res.data?.meta || this.reviewsMeta;
                    } catch (e) {
                    } finally {
                        this.loadingReviews = false;
                    }
                },

                async checkFavourite() {
                    if (!this.restaurant?.id) return;
                    try {
                        const res = await window.axios.get(@js(route('favourites.index')), { headers });
                        this.isFavourite = (res.data?.data || []).some((f) => f.restaurant_profile_id === this.restaurant.id);
                    } catch (e) {}
                },

                async toggleFavourite() {
                    if (!this.restaurant?.id) return;
                    try {
                        const res = await window.axios.post(`/favourites/${this.restaurant.id}/toggle`, {}, { headers });
                        this.isFavourite = Boolean(res.data?.favourited);
                        this.flashToast(this.isFavourite ? 'Saved to favourites!' : 'Removed from favourites.');
                    } catch (e) {}
                },

                async loadCart() {
                    try {
                        const res = await window.axios.get(@js(route('cart.show')), { headers });
                        this.cartSummary = res.data?.summary || { item_count: 0, subtotal: 0 };
                        this.cartBranchName = res.data?.data?.branch?.name || '';
                    } catch (e) {}
                },

                openItemModal(item) {
                    this.activeItem = item;
                    const firstAvailVariant = (item.variants || []).find((v) => v.is_available);
                    this.itemForm = {
                        variantId: firstAvailVariant ? firstAvailVariant.id : null,
                        quantity: 1,
                        specialInstructions: '',
                    };
                    this.itemFormError = '';
                },

                closeItemModal() {
                    this.activeItem = null;
                    this.itemFormError = '';
                },

                async submitAddToCart(replaceCart) {
                    if (!this.selectedBranch || !this.activeItem) return;
                    this.addingToCart = true;
                    this.itemFormError = '';
                    try {
                        const payload = {
                            restaurant_branch_id: this.selectedBranch.id,
                            menu_item_id: this.activeItem.id,
                            quantity: this.itemForm.quantity,
                            special_instructions: this.itemForm.specialInstructions.trim() || null,
                            replace_cart: Boolean(replaceCart),
                        };
                        if (this.itemForm.variantId) {
                            payload.menu_item_variant_id = this.itemForm.variantId;
                        }
                        const res = await window.axios.post(@js(route('cart.items.store')), payload, { headers });
                        this.cartSummary = res.data?.summary || this.cartSummary;
                        this.cartBranchName = res.data?.data?.branch?.name || this.selectedBranch.name;
                        this.showReplaceConfirm = false;
                        this.closeItemModal();
                        this.flashToast('Added to cart!');
                    } catch (err) {
                        if (err?.response?.status === 409 && err?.response?.data?.requires_confirmation) {
                            this.replaceConfirmMessage = err.response.data.message;
                            this.showReplaceConfirm = true;
                        } else {
                            const errs = err?.response?.data?.errors;
                            this.itemFormError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Could not add item to cart.');
                        }
                    } finally {
                        this.addingToCart = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
