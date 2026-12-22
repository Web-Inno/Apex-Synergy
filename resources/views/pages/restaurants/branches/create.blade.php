@php
    $indexUrl = Route::has('restaurant.branches.index') ? route('restaurant.branches.index') : url('/restaurant/branches');
@endphp

<x-restaurant-layout title="Add Branch — HuHu Partner" active-nav="branches">
    <div x-data="huhuRestaurantBranchCreate()" class="max-w-3xl mx-auto space-y-6">
        <div>
            <a href="{{ $indexUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Branches</a>
            <h1 class="mt-1 font-display font-bold text-3xl text-[#171717] tracking-tight">Add New Branch</h1>
            <p class="mt-1 text-sm text-[#777777]">Set your branch details and pin its exact kitchen location on the map for delivery radius matching.</p>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        {{-- Floating SweetAlert-style Success Modal (above Leaflet map z-index) --}}
        <div
            x-show="successModalOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Branch submitted"
            class="fixed inset-0 z-[1100] flex items-center justify-center p-4"
        >
            <div
                x-show="successModalOpen"
                x-transition.opacity.duration.150ms
                class="fixed inset-0 bg-[#171717]/60 backdrop-blur-xs"
                aria-hidden="true"
            ></div>

            <div
                x-show="successModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                class="relative z-10 w-full max-w-sm rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 text-center shadow-2xl space-y-4"
            >
                <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 inline-flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>

                <div class="space-y-1.5">
                    <h2 class="font-display font-bold text-xl text-[#171717]">Branch Submitted!</h2>
                    <p class="text-xs sm:text-sm text-[#666666] leading-relaxed">
                        Your new branch has been submitted for admin approval. Redirecting to Branches in
                        <strong class="text-[#171717]" x-text="redirectSeconds + 's'"></strong>...
                    </p>
                </div>

                <div class="pt-1">
                    <button
                        type="button"
                        @click="goToBranches()"
                        class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-xs sm:text-sm py-3 px-5 transition-colors"
                    >
                        Go to Branches Now
                    </button>
                </div>
            </div>
        </div>

        <form @submit.prevent="submit()" class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="branch-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Branch Name *</label>
                    <input id="branch-name" type="text" required maxlength="150" x-model="form.name" placeholder="Golden Bowl — Kamayut" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="branch-phone" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Branch Phone *</label>
                    <input id="branch-phone" type="text" required maxlength="20" x-model="form.phone" placeholder="09xxxxxxxxx" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="branch-email" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Branch Email (Optional)</label>
                    <input id="branch-email" type="email" maxlength="255" x-model="form.email" placeholder="branch@restaurant.com" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="branch-city" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">City</label>
                    <input id="branch-city" type="text" maxlength="100" x-model="form.city" placeholder="Yangon" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="branch-township" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Township</label>
                    <input id="branch-township" type="text" maxlength="100" x-model="form.township" placeholder="Kamayut" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            <div>
                <label for="branch-address" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Street Address *</label>
                <textarea id="branch-address" rows="2" required maxlength="1000" x-model="form.address" placeholder="No. 45, Insein Road, Kamayut" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
            </div>

            <x-map-location-picker lat-model="form.latitude" lng-model="form.longitude" lat-id="branch-lat" lng-id="branch-lng" :required="true" label="Branch Kitchen Location" />

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="branch-radius" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Delivery Radius (km)</label>
                    <input id="branch-radius" type="number" step="0.5" min="0.5" max="50" x-model="form.delivery_radius_km" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm" />
                </div>
                <div>
                    <label for="branch-min-order" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Minimum Order (MMK)</label>
                    <input id="branch-min-order" type="number" step="100" min="0" x-model="form.minimum_order_amount" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm" />
                </div>
                <div>
                    <label for="branch-prep" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Prep Time (mins)</label>
                    <input id="branch-prep" type="number" min="1" max="300" x-model="form.average_preparation_time" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm" />
                </div>
            </div>

            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input type="checkbox" x-model="form.is_main" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                <span class="text-sm font-semibold text-[#171717]">Set as main branch</span>
            </label>

            <div class="pt-2 flex flex-col sm:flex-row gap-3">
                <button type="submit" :disabled="saving" class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-60 text-[#FFD900] font-bold text-sm py-3.5 px-6 shadow-huhu-btn transition-all" x-text="saving ? 'Submitting...' : 'Create Branch'"></button>
                <a href="{{ $indexUrl }}" class="rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-center text-[#171717] font-bold text-sm py-3.5 px-6">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        window.huhuRestaurantBranchCreate = function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const indexUrl = @js($indexUrl);

            return {
                saving: false,
                successModalOpen: false,
                redirectSeconds: 2,
                redirectTimer: null,
                error: '',
                form: {
                    name: '',
                    phone: '',
                    email: '',
                    address: '',
                    city: 'Yangon',
                    township: '',
                    latitude: '',
                    longitude: '',
                    delivery_radius_km: 5,
                    minimum_order_amount: 0,
                    average_preparation_time: 20,
                    is_main: false,
                },

                goToBranches() {
                    if (this.redirectTimer) clearInterval(this.redirectTimer);
                    window.location.href = indexUrl;
                },

                async submit() {
                    this.saving = true;
                    this.error = '';

                    try {
                        const payload = {
                            name: this.form.name.trim(),
                            phone: this.form.phone.trim(),
                            email: this.form.email.trim() || null,
                            address: this.form.address.trim(),
                            city: this.form.city.trim() || null,
                            township: this.form.township.trim() || null,
                            latitude: Number(this.form.latitude),
                            longitude: Number(this.form.longitude),
                            delivery_radius_km: Number(this.form.delivery_radius_km || 5),
                            minimum_order_amount: Number(this.form.minimum_order_amount || 0),
                            average_preparation_time: Number(this.form.average_preparation_time || 20),
                            is_main: Boolean(this.form.is_main),
                        };

                        await window.axios.post(@js(route('restaurant.branches.store')), payload, {
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });

                        this.redirectSeconds = 2;
                        this.successModalOpen = true;
                        this.redirectTimer = setInterval(() => {
                            this.redirectSeconds -= 1;
                            if (this.redirectSeconds <= 0) {
                                this.goToBranches();
                            }
                        }, 1000);
                    } catch (err) {
                        const errors = err?.response?.data?.errors;
                        if (errors) {
                            this.error = Object.values(errors).flat().join(' ');
                        } else {
                            this.error = err?.response?.data?.message || 'Could not create branch.';
                        }
                    } finally {
                        this.saving = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
