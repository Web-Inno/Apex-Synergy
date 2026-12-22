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
            <div class="h-56 rounded-[30px] bg-white border border-[#ECE8DE]"></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="h-32 rounded-2xl bg-white border border-[#ECE8DE]"></div>
                <div class="h-32 rounded-2xl bg-white border border-[#ECE8DE]"></div>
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
            {{-- Storefront Card --}}
            <section class="bg-white rounded-[30px] border border-[#ECE8DE] overflow-hidden shadow-huhu-soft">
                <div class="relative h-44 sm:h-56 bg-gradient-to-br from-[#FFD900] via-[#FFE659] to-[#FFFBE6] overflow-hidden">
                    <template x-if="resolveImg(restaurant?.cover_image) && !coverFailed">
                        <img :src="resolveImg(restaurant.cover_image)" :alt="restaurant.name" x-on:error="coverFailed = true" class="w-full h-full object-cover" />
                    </template>
                    <button
                        type="button"
                        @click="toggleFavourite()"
                        :class="isFavourite ? 'bg-[#FF665F] text-white border-[#FF665F]' : 'bg-white/95 text-[#171717] border-white'"
                        class="absolute top-4 right-4 inline-flex items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-bold shadow-sm transition-all"
                    >
                        <svg class="w-4 h-4" :fill="isFavourite ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                        <span x-text="isFavourite ? 'Saved' : 'Save'"></span>
                    </button>
                </div>

                <div class="p-6 sm:p-8">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <template x-for="cuisine in (restaurant?.cuisines || [])" :key="cuisine.id">
                                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] text-[11px] font-bold px-3 py-0.5" x-text="cuisine.name"></span>
                                </template>
                                <span x-show="reviewsMeta.average_restaurant_rating !== null" x-cloak class="inline-flex items-center gap-1 rounded-full bg-[#171717] text-[#FFD900] text-xs font-bold px-3 py-0.5">
                                    <span>★</span>
                                    <span x-text="reviewsMeta.average_restaurant_rating"></span>
                                    <span class="text-white/70 font-normal" x-text="'(' + reviewsMeta.total + ')'"></span>
                                </span>
                            </div>
                            <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717]" x-text="restaurant?.name"></h1>
                            <p class="mt-2 text-sm sm:text-base text-[#777777] max-w-2xl leading-relaxed" x-text="restaurant?.description || 'Fresh meals crafted by our local kitchen partner.'"></p>
                        </div>

                        <div class="text-xs font-semibold text-[#777777] space-y-1 shrink-0">
                            <div x-show="restaurant?.phone" x-text="'Phone: ' + restaurant.phone"></div>
                            <div x-show="restaurant?.email" x-text="'Email: ' + restaurant.email"></div>
                        </div>
                    </div>

                    {{-- Branch Selector --}}
                    <div class="mt-6 pt-5 border-t border-[#ECE8DE]">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#777777] mb-2.5">Select Online Branch</div>
                        <div x-show="(restaurant?.branches || []).length === 0" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-sm text-[#777777]">
                            This restaurant has no online branches accepting orders right now.
                        </div>
                        <div x-show="(restaurant?.branches || []).length > 0" class="flex flex-wrap gap-2.5">
                            <template x-for="branch in (restaurant?.branches || [])" :key="branch.id">
                                <button
                                    type="button"
                                    @click="selectBranch(branch)"
                                    :class="selectedBranch?.id === branch.id
                                        ? 'bg-[#171717] text-[#FFD900] border-[#171717] shadow-sm'
                                        : 'bg-[#FFFDF8] text-[#171717] border-[#ECE8DE] hover:border-[#FFD900]'"
                                    class="rounded-2xl border px-4 py-2.5 text-left transition-all"
                                >
                                    <div class="text-xs sm:text-sm font-bold" x-text="branch.name"></div>
                                    <div class="text-[11px] opacity-80" x-text="'Min: ' + formatMoney(branch.minimum_order_amount) + (branch.average_preparation_time ? ' • ~' + branch.average_preparation_time + ' min' : '')"></div>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Menu Section --}}
            <section x-show="selectedBranch" class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Menu</h2>
                        <p class="text-xs sm:text-sm text-[#777777]" x-text="'Ordering from ' + (selectedBranch?.name || '')"></p>
                    </div>
                    <div x-show="menuCategories.length > 1" class="flex flex-wrap gap-2">
                        <template x-for="cat in menuCategories" :key="cat.id">
                            <a :href="'#cat-' + cat.id" class="rounded-full bg-white border border-[#ECE8DE] hover:border-[#FFD900] hover:bg-[#FFFBE6] px-3.5 py-1.5 text-xs font-bold text-[#171717] transition-colors" x-text="cat.name"></a>
                        </template>
                    </div>
                </div>

                <div x-show="loadingMenu" class="grid grid-cols-1 md:grid-cols-2 gap-5 animate-pulse">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="h-32 rounded-2xl bg-white border border-[#ECE8DE]"></div>
                    @endfor
                </div>

                <div x-show="!loadingMenu && menuError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-5 text-sm text-[#171717]" x-text="menuError"></div>

                <div x-show="!loadingMenu && !menuError && menuCategories.length === 0" x-cloak class="rounded-[26px] bg-white border border-[#ECE8DE] p-10 text-center">
                    <p class="font-display font-bold text-lg text-[#171717]">No published menu items available</p>
                    <p class="text-sm text-[#777777] mt-1">This branch doesn't have any approved menu items available for ordering right now.</p>
                </div>

                <div x-show="!loadingMenu && menuCategories.length > 0" x-cloak class="space-y-8">
                    <template x-for="category in menuCategories" :key="category.id">
                        <div :id="'cat-' + category.id" class="scroll-mt-24 space-y-4">
                            <div>
                                <h3 class="font-display font-bold text-xl text-[#171717]" x-text="category.name"></h3>
                                <p x-show="category.description" class="text-xs text-[#777777] mt-0.5" x-text="category.description"></p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <template x-for="item in category.items" :key="item.id">
                                    <article
                                        :class="item.is_available ? 'hover:border-[#FFD900] hover:shadow-huhu-soft cursor-pointer' : 'opacity-60'"
                                        @click="item.is_available && openItemModal(item)"
                                        class="bg-white rounded-[24px] border border-[#ECE8DE] p-4 sm:p-5 flex items-center justify-between gap-4 transition-all"
                                    >
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <h4 class="font-display font-bold text-base sm:text-lg text-[#171717]" x-text="item.name"></h4>
                                                <span x-show="item.is_featured" class="rounded-full bg-[#FFD900] text-[#171717] text-[10px] font-extrabold px-2 py-0.5">Featured</span>
                                                <span x-show="!item.is_available" class="rounded-full bg-[#ECE8DE] text-[#777777] text-[10px] font-bold px-2 py-0.5">Unavailable</span>
                                            </div>
                                            <p x-show="item.description" class="mt-1 text-xs text-[#777777] line-clamp-2 leading-relaxed" x-text="item.description"></p>
                                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                                <span class="font-display font-bold text-base text-[#171717]" x-text="formatMoney(item.effective_price)"></span>
                                                <span x-show="Number(item.effective_price) !== Number(item.base_price)" class="text-xs text-[#777777] line-through" x-text="formatMoney(item.base_price)"></span>
                                                <span x-show="item.variants && item.variants.length > 0" class="text-[11px] font-semibold text-[#FF665F]" x-text="item.variants.length + ' options'"></span>
                                            </div>
                                        </div>

                                        <div class="shrink-0 flex flex-col items-end gap-2">
                                            <template x-if="resolveImg(item.image)">
                                                <img :src="resolveImg(item.image)" :alt="item.name" class="w-20 h-20 rounded-2xl object-cover border border-[#ECE8DE]" loading="lazy" />
                                            </template>
                                            <button
                                                type="button"
                                                :disabled="!item.is_available"
                                                @click.stop="openItemModal(item)"
                                                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] disabled:bg-[#CFC9BC] text-[#FFD900] font-bold text-xs px-3.5 py-2 transition-colors"
                                            >
                                                <span x-text="item.is_available ? '+ Add' : 'Sold Out'"></span>
                                            </button>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </div>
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
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-[#171717]/60 backdrop-blur-xs p-0 sm:p-4"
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
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#171717]/65 backdrop-blur-xs p-4"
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
                selectedBranch: null,
                isFavourite: false,

                loadingMenu: false,
                menuError: '',
                menuCategories: [],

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
