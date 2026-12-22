{{-- Reusable Alpine-bound restaurant card styled after the HuHu Directory Reference Design --}}
<article
    x-data="{
        coverFailed: false,
        liked: false,
        get foodVisual() {
            const hay = [this.restaurant?.name, this.restaurant?.description, this.restaurant?.slug]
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
            return pool[(Number(this.restaurant?.id || 0)) % pool.length];
        },
        get displayImage() {
            const realCover = this.resolveImageUrl(this.restaurant?.cover_image);
            if (realCover && !this.coverFailed) {
                return realCover;
            }
            return this.foodVisual.image;
        },
        get etaText() {
            const prep = this.restaurant?.nearest_branch?.average_preparation_time;
            if (prep) {
                return `${prep}–${Number(prep) + 10} min`;
            }
            return this.foodVisual.eta;
        },
    }"
    class="group bg-white rounded-[22px] border border-[#ECE8DE] overflow-hidden shadow-sm hover:shadow-huhu-soft hover:-translate-y-1 transition-all duration-300 flex flex-col"
>
    {{-- Signature Food Image Header --}}
    <div class="relative aspect-[16/10] bg-[#FFFBE6] overflow-hidden">
        <a :href="detailUrl(restaurant.slug)" class="block w-full h-full">
            <img
                :src="displayImage"
                :alt="restaurant.name + ' — ' + foodVisual.dish"
                x-on:error="coverFailed = true"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                loading="lazy"
                decoding="async"
            />
        </a>

        {{-- Top-Left Status Pill ("Open Now" / Distance) --}}
        <span class="pointer-events-none absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur-sm px-2.5 py-1 text-[11px] font-bold text-[#171717] shadow-sm">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span x-text="restaurant.nearest_branch?.operating_status === 'offline' ? 'Open Soon' : 'Open Now'"></span>
        </span>

        {{-- Top-Right Heart Favorite Toggle --}}
        <button
            type="button"
            @click.prevent="liked = !liked"
            :aria-pressed="liked.toString()"
            aria-label="Save restaurant"
            :class="liked ? 'bg-[#FF665F] text-white' : 'bg-[#171717]/45 text-white hover:bg-[#171717]/70'"
            class="absolute top-3 right-3 w-8 h-8 rounded-full backdrop-blur-sm inline-flex items-center justify-center transition-all cursor-pointer shadow-sm"
        >
            <svg class="w-4 h-4" :fill="liked ? 'currentColor' : 'none'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
            </svg>
        </button>

        {{-- Bottom-Left Distance Pill (when location filtering is active) --}}
        <template x-if="restaurant.distance_km !== undefined && restaurant.distance_km !== null">
            <span class="pointer-events-none absolute bottom-2.5 left-3 inline-flex items-center gap-1 rounded-full bg-[#171717]/85 text-[#FFD900] px-2.5 py-0.5 text-[10px] font-bold shadow-sm">
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                </svg>
                <span><span x-text="Number(restaurant.distance_km).toFixed(1)"></span> km</span>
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
                    <span class="font-bold" x-text="foodVisual.rating"></span>
                    <span class="text-[#888888] font-medium" x-text="'(' + foodVisual.reviews + ')'"></span>
                </span>

                <span class="inline-flex items-center gap-1 text-[#666666]">
                    <svg class="w-3.5 h-3.5 text-[#171717]/70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span x-text="etaText"></span>
                </span>
            </div>

            {{-- Restaurant Name --}}
            <h3 class="mt-1.5 font-display font-bold text-[17px] text-[#171717] leading-snug truncate group-hover:text-yellow-400 transition-colors">
                <a :href="detailUrl(restaurant.slug)" x-text="restaurant.name"></a>
            </h3>

            {{-- Signature Food / Short Tagline --}}
            <p
                class="mt-1 text-xs text-[#777777] line-clamp-1"
                x-text="restaurant.description || foodVisual.dish"
            ></p>
        </div>

        {{-- Bottom Tag Pills + Circular Arrow Link to View Details --}}
        <div class="mt-3.5 pt-2.5 flex items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                <template x-for="tag in foodVisual.tags" :key="tag">
                    <span
                        class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900]/65 px-2.5 py-0.5 text-[11px] font-bold text-[#7A5B00] truncate"
                        x-text="tag"
                    ></span>
                </template>
            </div>

            <a
                :href="detailUrl(restaurant.slug)"
                aria-label="View restaurant details"
                class="shrink-0 w-8 h-8 rounded-full border border-[#E6DFCE] bg-[#FFFDF8] text-[#171717] group-hover:bg-[#FFD900] group-hover:border-[#FFD900] inline-flex items-center justify-center transition-all shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>
</article>
