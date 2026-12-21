@php
    $indexUrl = Route::has('customer.addresses.index') ? route('customer.addresses.index') : url('/customer/addresses');
@endphp

<x-customer-layout title="Add Address — HuHu Food Delivery" active-nav="addresses">
    <div x-data="huhuCustomerAddressCreate()" class="max-w-2xl mx-auto space-y-6">
        <div>
            <a href="{{ $indexUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Saved Addresses</a>
            <h1 class="mt-1 font-display font-bold text-3xl text-[#171717] tracking-tight">Add New Delivery Address</h1>
        </div>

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

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label for="addr-lat" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Latitude (Optional)</label>
                    <input id="addr-lat" type="number" step="any" x-model="form.latitude" placeholder="16.7740" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="addr-lng" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Longitude (Optional)</label>
                    <input id="addr-lng" type="number" step="any" x-model="form.longitude" placeholder="96.1580" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-sm" />
                </div>
                <button type="button" @click="useGps()" class="rounded-2xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] text-[#171717] font-bold text-xs py-3 px-4">
                    Fill From GPS
                </button>
            </div>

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
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.error = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to save address.');
                    } finally {
                        this.saving = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
