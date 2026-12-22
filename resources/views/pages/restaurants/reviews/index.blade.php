@php
    $reviewsEndpoint = route('restaurants.reviews.index', ['restaurant' => $profile->id]);
@endphp

<x-restaurant-layout title="Customer Reviews — HuHu Partner" active-nav="reviews">
    <div x-data="huhuRestaurantReviews()" class="space-y-6">
        {{-- Header --}}
        <div class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                        Customer Feedback
                    </span>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">Published Reviews</h1>
                    <p class="mt-1.5 text-sm text-white/75">Customer ratings and feedback published for {{ $profile->name }}.</p>
                </div>
                <button type="button" @click="loadPage(meta.current_page || 1)" class="self-start sm:self-center rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] text-xs font-extrabold px-5 py-3 shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all">
                    Refresh
                </button>
            </div>
        </div>

        {{-- Summary Banner --}}
        <section class="rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#FFF4B8] to-[#FFD900] border border-white text-[#171717] inline-flex items-center justify-center shrink-0 shadow-[0_4px_0_rgba(216,173,0,0.45)]">
                    <svg class="w-8 h-8 text-[#171717]" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Average Restaurant Rating</div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="font-display font-bold text-3xl text-[#171717]" x-text="meta.average_restaurant_rating !== null ? meta.average_restaurant_rating : 'N/A'"></span>
                        <span class="text-sm font-semibold text-[#777777]" x-show="meta.average_restaurant_rating !== null">/ 5.0</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-5 py-3.5 text-sm shadow-xs">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#7A746B]">Total Published Reviews</div>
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
                <article class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all space-y-3">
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
