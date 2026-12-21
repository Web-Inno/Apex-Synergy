@php
    $reviewsEndpoint = route('restaurants.reviews.index', ['restaurant' => $profile->id]);
@endphp

<x-restaurant-layout title="Customer Reviews — HuHu Partner" active-nav="reviews">
    <div x-data="huhuRestaurantReviews()" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Customer Feedback
                </span>
                <h1 class="font-display font-bold text-3xl text-[#171717] tracking-tight">Published Reviews</h1>
                <p class="mt-1 text-sm text-[#777777]">Customer ratings and feedback published for {{ $profile->name }}.</p>
            </div>
            <button type="button" @click="loadPage(meta.current_page || 1)" class="self-start sm:self-auto rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2.5">
                Refresh
            </button>
        </div>

        {{-- Summary Banner --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                    <svg class="w-8 h-8 text-[#FFC400]" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Average Restaurant Rating</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="font-display font-bold text-3xl text-[#171717]" x-text="meta.average_restaurant_rating !== null ? meta.average_restaurant_rating : 'N/A'"></span>
                        <span class="text-sm font-semibold text-[#777777]" x-show="meta.average_restaurant_rating !== null">/ 5.0</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-5 py-3 text-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Total Published Reviews</div>
                <div class="font-display font-bold text-2xl text-[#171717]" x-text="meta.total"></div>
            </div>
        </section>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717]" x-text="error"></div>

        <div x-show="loading" class="space-y-3 animate-pulse">
            <div class="h-28 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            <div class="h-28 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
        </div>

        <div x-show="!loading && !error && reviews.length === 0" x-cloak>
            <x-restaurant-empty-state
                title="No published reviews yet"
                description="Once customers complete orders and submit ratings for your restaurant, their reviews will appear here."
            />
        </div>

        {{-- Review Cards --}}
        <div x-show="!loading && reviews.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-for="rev in reviews" :key="rev.id">
                <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display font-bold text-base text-[#171717]" x-text="rev.customer?.name || 'HuHu Customer'"></h2>
                            <div class="text-xs text-[#777777]" x-text="formatDate(rev.created_at)"></div>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#171717] text-[#FFD900] text-xs font-bold px-3 py-1">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                            </svg>
                            <span x-text="rev.restaurant_rating + ' / 5'"></span>
                        </span>
                    </div>

                    <p class="text-sm text-[#171717]/85 leading-relaxed" x-text="rev.comment || 'No written comment provided.'"></p>

                    <div x-show="rev.delivery_rating" class="text-xs font-semibold text-[#777777]" x-text="'Delivery rating: ' + rev.delivery_rating + ' / 5'"></div>
                </article>
            </template>
        </div>

        {{-- Pagination --}}
        <div x-show="!loading && totalPages > 1" x-cloak class="flex items-center justify-between pt-2">
            <button
                type="button"
                :disabled="meta.current_page <= 1"
                @click="loadPage(meta.current_page - 1)"
                class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] disabled:opacity-40 text-[#171717] text-xs font-bold px-4 py-2.5"
            >
                Previous
            </button>
            <span class="text-xs font-bold text-[#777777]" x-text="'Page ' + meta.current_page + ' of ' + totalPages"></span>
            <button
                type="button"
                :disabled="meta.current_page >= totalPages"
                @click="loadPage(meta.current_page + 1)"
                class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] disabled:opacity-40 text-[#171717] text-xs font-bold px-4 py-2.5"
            >
                Next
            </button>
        </div>
    </div>

    <script>
        window.huhuRestaurantReviews = function () {
            const endpoint = @js($reviewsEndpoint);

            return {
                loading: true,
                error: '',
                reviews: [],
                meta: { average_restaurant_rating: null, total: 0, current_page: 1 },

                init() { this.loadPage(1); },

                get totalPages() {
                    return Math.max(1, Math.ceil(Number(this.meta.total || 0) / 10));
                },

                formatDate(iso) { if (!iso) return ''; try { return new Date(iso).toLocaleString(); } catch (e) { return iso; } },

                async loadPage(page) {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(endpoint, {
                            params: { page },
                            headers: { Accept: 'application/json' },
                        });
                        this.reviews = res.data?.data || [];
                        this.meta = res.data?.meta || this.meta;
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load customer reviews.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
