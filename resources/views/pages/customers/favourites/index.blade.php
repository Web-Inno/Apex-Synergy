@php
    $restaurantsListUrl = Route::has('customer.restaurants.index') ? route('customer.restaurants.index') : route('restaurants.index');
    $restaurantShowTemplate = Route::has('customer.restaurants.show')
        ? route('customer.restaurants.show', ['slug' => '__SLUG__'])
        : route('restaurants.show', ['slug' => '__SLUG__']);
@endphp

<x-customer-layout title="Favourite Restaurants — HuHu Food Delivery" active-nav="favourites">
    <div x-data="huhuCustomerFavourites()" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Saved Kitchens
                </span>
                <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">Favourite Restaurants</h1>
            </div>
            <a href="{{ $restaurantsListUrl }}" class="self-start sm:self-auto text-xs sm:text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2">
                Explore More Kitchens &rarr;
            </a>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between">
            <span x-text="error"></span>
            <button type="button" @click="loadFavourites()" class="text-xs font-bold underline">Retry</button>
        </div>

        <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 animate-pulse">
            @for ($i = 0; $i < 3; $i++)
                <div class="h-56 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
            @endfor
        </div>

        <div x-show="!loading && !error && favourites.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-12 text-center max-w-lg mx-auto">
            <h2 class="font-display font-bold text-2xl text-[#171717]">No favourite restaurants yet</h2>
            <p class="mt-2 text-sm text-[#777777]">Tap the heart icon on any restaurant to save it here for quick reordering.</p>
            <a href="{{ $restaurantsListUrl }}" class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn">
                Discover Restaurants &rarr;
            </a>
        </div>

        <div x-show="!loading && favourites.length > 0" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <template x-for="fav in favourites" :key="fav.id">
                <article x-data="{ coverErr: false }" class="bg-white rounded-[26px] border border-[#ECE8DE] hover:border-[#FFD900] overflow-hidden shadow-sm hover:shadow-huhu-soft transition-all flex flex-col">
                    <div class="relative h-32 bg-gradient-to-br from-[#FFFBE6] via-[#FFF4B8] to-[#FFE45C]/60 overflow-hidden">
                        <template x-if="resolveImg(fav.restaurant_profile?.cover_image) && !coverErr">
                            <img :src="resolveImg(fav.restaurant_profile.cover_image)" :alt="fav.restaurant_profile?.name" x-on:error="coverErr = true" class="w-full h-full object-cover" loading="lazy" />
                        </template>
                        <button
                            type="button"
                            :disabled="removingId === fav.restaurant_profile_id"
                            @click="removeFavourite(fav)"
                            aria-label="Remove from favourites"
                            class="absolute top-3 right-3 w-9 h-9 rounded-full bg-[#FF665F] text-white shadow-sm inline-flex items-center justify-center hover:brightness-95 transition-all"
                        >
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                        <div>
                            <h2 class="font-display font-bold text-lg text-[#171717]" x-text="fav.restaurant_profile?.name || 'Saved Restaurant'"></h2>
                            <p class="mt-1 text-xs sm:text-sm text-[#777777] line-clamp-2" x-text="fav.restaurant_profile?.description || 'Saved HuHu partner kitchen.'"></p>
                        </div>

                        <div class="pt-3 border-t border-[#F2EFE7] flex items-center justify-between gap-2">
                            <button type="button" @click="removeFavourite(fav)" class="text-xs font-bold text-[#FF665F] hover:underline">
                                Remove
                            </button>
                            <a
                                x-show="fav.restaurant_profile?.slug"
                                :href="restaurantUrl(fav.restaurant_profile?.slug)"
                                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-4 py-2 transition-colors"
                            >
                                Order Now &rarr;
                            </a>
                        </div>
                    </div>
                </article>
            </template>
        </div>
    </div>

    <script>
        window.huhuCustomerFavourites = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($restaurantShowTemplate);

            return {
                loading: true,
                error: '',
                removingId: null,
                favourites: [],

                init() {
                    this.loadFavourites();
                },

                restaurantUrl(slug) {
                    return showTemplate.replace('__SLUG__', encodeURIComponent(slug || ''));
                },

                resolveImg(path) {
                    if (!path) return null;
                    return /^(https?:\/\/|data:|\/)/i.test(path) ? path : '/storage/' + path.replace(/^\/+/, '');
                },

                async loadFavourites() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('favourites.index')), { headers });
                        this.favourites = res.data?.data || [];
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load favourite restaurants.';
                    } finally {
                        this.loading = false;
                    }
                },

                async removeFavourite(fav) {
                    this.removingId = fav.restaurant_profile_id;
                    try {
                        await window.axios.post(`/favourites/${fav.restaurant_profile_id}/toggle`, {}, { headers });
                        this.favourites = this.favourites.filter((f) => f.id !== fav.id);
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Failed to update favourite.';
                    } finally {
                        this.removingId = null;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
