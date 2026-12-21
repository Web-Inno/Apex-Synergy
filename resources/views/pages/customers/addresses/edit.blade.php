@php
    $resolvedAddressId = isset($address)
        ? (is_object($address) ? $address->id : $address)
        : (request()->route('address') ?? request()->query('address_id', ''));
    $indexUrl = Route::has('customer.addresses.index') ? route('customer.addresses.index') : url('/customer/addresses');
@endphp

<x-customer-layout title="Edit Address — HuHu Food Delivery" active-nav="addresses">
    <div x-data="huhuCustomerAddressEdit(@js($resolvedAddressId))" class="max-w-2xl mx-auto space-y-6">
        <div>
            <a href="{{ $indexUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Saved Addresses</a>
            <h1 class="mt-1 font-display font-bold text-3xl text-[#171717] tracking-tight">Edit Saved Address</h1>
        </div>

        <div x-show="loading" class="h-80 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        <div x-show="!loading && loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-6 text-center text-sm text-[#171717]" x-text="loadError"></div>

        <div x-show="saved" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-sm font-bold text-[#171717]">
            Address updated successfully!
        </div>
        <div x-show="saveError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="saveError"></div>

        <form x-show="!loading && !loadError" x-cloak @submit.prevent="updateAddress()" class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-label" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Label</label>
                    <input id="edit-label" type="text" maxlength="50" x-model="form.label" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="edit-recipient" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Recipient Name *</label>
                    <input id="edit-recipient" type="text" required maxlength="150" x-model="form.recipient_name" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="edit-phone" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Contact Phone *</label>
                    <input id="edit-phone" type="text" required maxlength="20" x-model="form.contact_phone" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="edit-city" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">City *</label>
                    <input id="edit-city" type="text" required maxlength="100" x-model="form.city" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="edit-township" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Township</label>
                    <input id="edit-township" type="text" maxlength="100" x-model="form.township" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            <div>
                <label for="edit-line" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Address Line *</label>
                <textarea id="edit-line" rows="2" required maxlength="1000" x-model="form.address_line" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-lat" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Latitude</label>
                    <input id="edit-lat" type="number" step="any" x-model="form.latitude" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="edit-lng" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Longitude</label>
                    <input id="edit-lng" type="number" step="any" x-model="form.longitude" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-3.5 py-2.5 text-sm" />
                </div>
            </div>

            <div>
                <label for="edit-notes" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Delivery Instructions</label>
                <textarea id="edit-notes" rows="2" maxlength="500" x-model="form.delivery_instructions" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
            </div>

            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input type="checkbox" x-model="form.is_default" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                <span class="text-sm font-semibold text-[#171717]">Default delivery address</span>
            </label>

            <div class="pt-2 flex flex-col sm:flex-row gap-3">
                <button type="submit" :disabled="saving" class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-60 text-[#FFD900] font-bold text-sm py-3.5 px-6 shadow-huhu-btn" x-text="saving ? 'Updating...' : 'Update Address'"></button>
                <a href="{{ $indexUrl }}" class="rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-center text-[#171717] font-bold text-sm py-3.5 px-6">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        window.huhuCustomerAddressEdit = function (addressId) {
            const headers = { Accept: 'application/json' };

            return {
                addressId,
                loading: true,
                loadError: '',
                saving: false,
                saved: false,
                saveError: '',
                form: {
                    label: '',
                    recipient_name: '',
                    contact_phone: '',
                    address_line: '',
                    city: '',
                    township: '',
                    latitude: '',
                    longitude: '',
                    delivery_instructions: '',
                    is_default: false,
                },

                init() {
                    this.loadAddress();
                },

                async loadAddress() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const res = await window.axios.get(@js(route('addresses.index')), { headers });
                        const found = (res.data?.data || []).find((a) => String(a.id) === String(this.addressId));
                        if (!found) {
                            this.loadError = 'Saved address not found.';
                            return;
                        }
                        this.form = {
                            label: found.label || '',
                            recipient_name: found.recipient_name || '',
                            contact_phone: found.contact_phone || '',
                            address_line: found.address_line || '',
                            city: found.city || '',
                            township: found.township || '',
                            latitude: found.latitude ?? '',
                            longitude: found.longitude ?? '',
                            delivery_instructions: found.delivery_instructions || '',
                            is_default: Boolean(found.is_default),
                        };
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load saved address.';
                    } finally {
                        this.loading = false;
                    }
                },

                async updateAddress() {
                    this.saving = true;
                    this.saved = false;
                    this.saveError = '';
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
                        await window.axios.patch(`/addresses/${encodeURIComponent(this.addressId)}`, payload, { headers });
                        this.saved = true;
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.saveError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to update address.');
                    } finally {
                        this.saving = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
