{{-- Reusable Alpine-bound restaurant card for public restaurant directory & featured listings --}}
<article
    x-data="{ coverFailed: false, logoFailed: false }"
    class="group bg-white rounded-[26px] border border-[#ECE8DE] overflow-hidden shadow-sm hover:shadow-huhu-soft hover:-translate-y-0.5 transition-all flex flex-col"
>
    {{-- Storefront Visual Header (uses real cover_image/logo if provided, otherwise branded HuHu header) --}}
    <a :href="detailUrl(restaurant.slug)" class="relative block h-36 bg-[#FFFBE6] border-b border-[#FFD900]/40 overflow-hidden">
        <template x-if="resolveImageUrl(restaurant.cover_image) && !coverFailed">
            <img
                :src="resolveImageUrl(restaurant.cover_image)"
                :alt="restaurant.name + ' storefront cover'"
                x-on:error="coverFailed = true"
                class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                loading="lazy"
            />
        </template>

        <template x-if="!resolveImageUrl(restaurant.cover_image) || coverFailed">
            <div class="relative w-full h-full bg-gradient-to-br from-[#FFFBE6] via-[#FFF6C2] to-[#FFE773]/60 flex items-center justify-center overflow-hidden">
                <div class="pointer-events-none absolute -top-10 -right-10 w-32 h-32 rounded-full bg-[#FFD900]/45"></div>
                <div class="pointer-events-none absolute -bottom-10 -left-8 w-28 h-28 rounded-full bg-[#FF665F]/15"></div>
                <div class="relative z-10 w-16 h-16 rounded-2xl bg-white/95 border border-[#FFD900] shadow-sm flex items-center justify-center">
                    <template x-if="resolveImageUrl(restaurant.logo) && !logoFailed">
                        <img
                            :src="resolveImageUrl(restaurant.logo)"
                            :alt="restaurant.name + ' logo'"
                            x-on:error="logoFailed = true"
                            class="w-12 h-12 object-contain rounded-xl"
                            loading="lazy"
                        />
                    </template>
                    <template x-if="!resolveImageUrl(restaurant.logo) || logoFailed">
                        <span class="font-display font-bold text-xl text-[#171717]" x-text="initials(restaurant.name)"></span>
                    </template>
                </div>
            </div>
        </template>

        {{-- Verified Approved Badge --}}
        <span class="absolute top-3.5 left-3.5 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur-sm px-3 py-1 text-[11px] font-bold text-[#171717] shadow-sm border border-[#171717]/[0.06]">
            <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
            <span>Approved Partner</span>
        </span>
    </a>

    {{-- Card Body --}}
    <div class="p-6 flex-1 flex flex-col justify-between">
        <div>
            <div class="flex items-start justify-between gap-3">
                <h3 class="font-display font-bold text-xl text-[#171717] leading-snug group-hover:text-[#FF665F] transition-colors">
                    <a :href="detailUrl(restaurant.slug)" x-text="restaurant.name"></a>
                </h3>
            </div>

            <p
                class="mt-2 text-sm text-[#777777] leading-relaxed line-clamp-3"
                x-text="restaurant.description || 'Approved HuHu local restaurant partner serving freshly prepared meals.'"
            ></p>

            <template x-if="restaurant.distance_km !== undefined && restaurant.distance_km !== null">
                <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-[11px] font-bold text-[#171717]">
                    <svg class="w-3.5 h-3.5 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>
                        <span x-text="Number(restaurant.distance_km).toFixed(1)"></span> km away
                        <template x-if="restaurant.nearest_branch && restaurant.nearest_branch.name">
                            <span class="font-semibold text-[#777777]"> &middot; <span x-text="restaurant.nearest_branch.name"></span></span>
                        </template>
                    </span>
                </span>
            </template>

            {{-- Public Contact Info (only rendered when present in API payload) --}}
            <div class="mt-4 space-y-1.5 text-xs font-medium text-[#171717]/80">
                <template x-if="restaurant.phone">
                    <div class="flex items-center gap-2">
                        <svg class="w-3.5 h-3.5 text-[#FF665F] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <span x-text="restaurant.phone"></span>
                    </div>
                </template>
                <template x-if="restaurant.email">
                    <div class="flex items-center gap-2 min-w-0">
                        <svg class="w-3.5 h-3.5 text-[#171717]/60 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span class="truncate" x-text="restaurant.email"></span>
                    </div>
                </template>
            </div>
        </div>

        <div class="mt-5 pt-4 border-t border-[#F2EFE7] flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-[#777777] truncate" x-text="'@' + restaurant.slug"></span>
            <a
                :href="detailUrl(restaurant.slug)"
                class="shrink-0 text-xs font-bold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1 transition-colors"
            >
                <span>View Details</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</article>
