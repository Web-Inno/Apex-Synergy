@php
    $indexUrl = Route::has('customer.addresses.index') ? route('customer.addresses.index') : url('/customer/addresses');
@endphp

<x-customer-layout title="Add Address — HuHu Food Delivery" active-nav="addresses">
    <div x-data="huhuCustomerAddressCreate()" class="max-w-2xl mx-auto space-y-6">
        <div>
            <a href="{{ $indexUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Saved Addresses</a>
            <h1 class="mt-1 font-display font-bold text-3xl text-[#171717] tracking-tight">Add New Delivery Address</h1>
        </div>

        {{-- Floating 3-Second Slim Notification Bar (Success & Error, Pure JS/Alpine) --}}
        <div
            x-show="popup.open"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
            role="status"
            aria-live="assertive"
            class="fixed top-4 inset-x-3 sm:inset-x-auto sm:right-6 z-[60] sm:w-full sm:max-w-md pointer-events-auto"
        >
            <div
                :class="popup.type === 'error'
                    ? 'bg-white border-[#FF665F]/55 text-[#171717]'
                    : 'bg-[#171717] border-[#FFD900]/70 text-white'"
                class="relative overflow-hidden rounded-2xl border shadow-huhu-card px-3.5 py-2.5"
            >
                <div class="flex items-center gap-2.5">
                    <span
                        :class="popup.type === 'error'
                            ? 'bg-[#FFF2F1] text-[#FF665F] border border-[#FF665F]/35'
                            : 'bg-[#FFD900] text-[#171717]'"
                        class="w-6 h-6 rounded-lg inline-flex items-center justify-center shrink-0"
                        aria-hidden="true"
                    >
                        <svg x-show="popup.type === 'success'" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <svg x-show="popup.type === 'error'" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                    </span>

                    <p
                        class="min-w-0 flex-1 text-xs sm:text-sm font-bold leading-tight truncate"
                        :class="popup.type === 'error' ? 'text-[#D9382F]' : 'text-white'"
                        x-text="popup.message"
                    ></p>

                    <a
                        x-show="popup.type === 'success'"
                        href="{{ $indexUrl }}"
                        class="shrink-0 text-xs font-extrabold text-[#FFD900] underline hover:text-white transition-colors whitespace-nowrap"
                    >
                        View All &rarr;
                    </a>

                    <button
                        type="button"
                        @click="closePopup()"
                        aria-label="Close notification"
                        :class="popup.type === 'error' ? 'text-[#777777] hover:text-[#171717]' : 'text-white/60 hover:text-white'"
                        class="shrink-0 p-1 rounded-lg transition-colors"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- 3-Second Slim Progress Bar --}}
                <div class="absolute bottom-0 inset-x-0 h-0.5 bg-black/10 overflow-hidden" aria-hidden="true">
                    <template x-if="popup.open">
                        <div
                            :class="popup.type === 'error' ? 'bg-[#FF665F]' : 'bg-[#FFD900]'"
                            class="h-full origin-left"
                            style="animation: huhuPopupShrink 3s linear forwards;"
                        ></div>
                    </template>
                </div>
            </div>
        </div>

        <style>
            @keyframes huhuPopupShrink {
                from { transform: scaleX(1); }
                to { transform: scaleX(0); }
            }
        </style>

        <div x-show="success" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-sm font-bold text-[#171717] flex items-center justify-between">
            <span>Address saved successfully!</span>
            <a href="{{ $indexUrl }}" class="underline">View All &rarr;</a>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <form @submit.prevent="submit()" class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="addr-label" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Label</label>
                    <input id="addr-label" type="text" maxlength="50" x-model="form.label" placeholder="Home, Office, Condo..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="addr-recipient" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Recipient Name *</label>
                    <input id="addr-recipient" type="text" required maxlength="150" x-model="form.recipient_name" placeholder="Full name" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="addr-phone" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Contact Phone *</label>
                    <input id="addr-phone" type="text" required maxlength="20" x-model="form.contact_phone" placeholder="09xxxxxxxxx" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="addr-city" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">City *</label>
                    <input id="addr-city" type="text" required maxlength="100" x-model="form.city" placeholder="Yangon" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="addr-township" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Township</label>
                    <input id="addr-township" type="text" maxlength="100" x-model="form.township" placeholder="Kamayut" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            <div>
                <label for="addr-line" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Full Street Address *</label>
                <textarea id="addr-line" rows="2" required maxlength="1000" x-model="form.address_line" placeholder="House/Apt No., Street, Ward..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
            </div>

            <x-map-location-picker lat-model="form.latitude" lng-model="form.longitude" lat-id="addr-lat" lng-id="addr-lng" label="Delivery Pin Location" />

            <div>
                <label for="addr-notes" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Delivery Instructions (Optional)</label>
                <textarea id="addr-notes" rows="2" maxlength="500" x-model="form.delivery_instructions" placeholder="Landmark, gate instructions, leave at lobby..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
            </div>

            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input type="checkbox" x-model="form.is_default" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                <span class="text-sm font-semibold text-[#171717]">Set as my default delivery address</span>
            </label>

            <div class="pt-2 flex flex-col sm:flex-row gap-3">
                <button type="submit" :disabled="saving" class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-60 text-[#FFD900] font-bold text-sm py-3.5 px-6 shadow-huhu-btn transition-all" x-text="saving ? 'Saving...' : 'Save Address'"></button>
                <a href="{{ $indexUrl }}" class="rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-center text-[#171717] font-bold text-sm py-3.5 px-6">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        window.huhuCustomerAddressCreate = function () {
            const headers = { Accept: 'application/json' };

            return {
                saving: false,
                success: false,
                error: '',
                popup: {
                    id: 0,
                    open: false,
                    type: 'success',
                    title: '',
                    message: '',
                },
                popupTimer: null,
                form: {
                    label: 'Home',
                    recipient_name: @js(auth()->user()?->name ?? ''),
                    contact_phone: @js(auth()->user()?->phone ?? ''),
                    address_line: '',
                    city: '',
                    township: '',
                    latitude: '',
                    longitude: '',
                    delivery_instructions: '',
                    is_default: true,
                },

                showPopup(type, title, message) {
                    if (this.popupTimer) {
                        window.clearTimeout(this.popupTimer);
                        this.popupTimer = null;
                    }
                    this.popup.open = false;
                    this.$nextTick(() => {
                        this.popup = {
                            id: Date.now(),
                            open: true,
                            type,
                            title,
                            message,
                        };
                        this.popupTimer = window.setTimeout(() => {
                            this.popup.open = false;
                            this.popupTimer = null;
                        }, 3000);
                    });
                },

                closePopup() {
                    if (this.popupTimer) {
                        window.clearTimeout(this.popupTimer);
                        this.popupTimer = null;
                    }
                    this.popup.open = false;
                },

                useGps() {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition((pos) => {
                        this.form.latitude = Number(pos.coords.latitude).toFixed(6);
                        this.form.longitude = Number(pos.coords.longitude).toFixed(6);
                    });
                },

                async submit() {
                    this.saving = true;
                    this.error = '';
                    this.success = false;
                    try {
                        const payload = {
                            label: this.form.label.trim() || 'Home',
                            recipient_name: this.form.recipient_name.trim(),
                            contact_phone: this.form.contact_phone.trim(),
                            address_line: this.form.address_line.trim(),
                            city: this.form.city.trim(),
                            township: this.form.township.trim() || null,
                            delivery_instructions: this.form.delivery_instructions.trim() || null,
                            is_default: Boolean(this.form.is_default),
                        };
                        if (this.form.latitude !== '' && this.form.longitude !== '') {
                            payload.latitude = Number(this.form.latitude);
                            payload.longitude = Number(this.form.longitude);
                        }
                        await window.axios.post(@js(route('addresses.store')), payload, { headers });
                        this.success = true;
                        this.form.address_line = '';
                        this.form.delivery_instructions = '';
                        this.showPopup('success', 'Address Saved', 'Address saved successfully.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.error = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to save address.');
                        this.showPopup('error', 'Could Not Save Address', this.error);
                    } finally {
                        this.saving = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
