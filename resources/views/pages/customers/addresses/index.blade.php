@php
    $createUrl = Route::has('customer.addresses.create') ? route('customer.addresses.create') : url('/customer/addresses/create');
    $editTemplate = Route::has('customer.addresses.edit') ? route('customer.addresses.edit', ['address' => '__ID__']) : url('/customer/addresses/__ID__/edit');
    $showTemplate = Route::has('customer.addresses.show') ? route('customer.addresses.show', ['address' => '__ID__']) : url('/customer/addresses/__ID__');
@endphp

<x-customer-layout title="Saved Addresses — HuHu Food Delivery" active-nav="addresses">
    <div x-data="huhuCustomerAddresses()" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Delivery Book
                </span>
                <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">Saved Addresses</h1>
            </div>
            <a href="{{ $createUrl }}" class="self-start sm:self-auto inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-5 py-3 shadow-huhu-btn transition-all">
                <span>+ Add New Address</span>
            </a>
        </div>

        <div x-show="statusMessage" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-xs font-bold text-[#171717]" x-text="statusMessage"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between">
            <span x-text="error"></span>
            <button type="button" @click="loadAddresses()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loading" class="grid grid-cols-1 md:grid-cols-2 gap-5 animate-pulse">
            <div class="h-44 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
            <div class="h-44 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && !error && addresses.length === 0" x-cloak class="rounded-[28px] bg-white border border-[#ECE8DE] p-12 text-center max-w-lg mx-auto">
            <h2 class="font-display font-bold text-2xl text-[#171717]">No saved addresses yet</h2>
            <p class="mt-2 text-sm text-[#777777]">Save your home or office delivery locations for one-tap checkout.</p>
            <a href="{{ $createUrl }}" class="mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn">
                + Add Your First Address
            </a>
        </div>

        {{-- Addresses Grid --}}
        <div x-show="!loading && addresses.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <template x-for="addr in addresses" :key="addr.id">
                <article :class="addr.is_default ? 'border-[#FFD900] bg-[#FFFBE6]/40' : 'border-[#ECE8DE] bg-white'" class="rounded-[26px] border p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-[#171717] text-[#FFD900] text-[11px] font-bold px-3 py-0.5 uppercase" x-text="addr.label || 'Address'"></span>
                                <span x-show="addr.is_default" class="rounded-full bg-[#FF665F] text-white text-[10px] font-extrabold px-2.5 py-0.5 uppercase">Default</span>
                            </div>
                            <a :href="showUrl(addr.id)" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Details</a>
                        </div>

                        <h2 class="font-display font-bold text-lg text-[#171717]" x-text="addr.recipient_name"></h2>
                        <p class="text-sm text-[#171717]/80 leading-relaxed" x-text="addr.address_line"></p>
                        <p class="text-xs font-semibold text-[#777777]" x-text="[addr.township, addr.city, addr.contact_phone].filter(Boolean).join(' • ')"></p>
                        <p x-show="addr.delivery_instructions" class="text-xs italic text-[#777777]" x-text="'Instructions: ' + addr.delivery_instructions"></p>
                    </div>

                    <div class="pt-3.5 border-t border-[#ECE8DE] flex flex-wrap items-center justify-between gap-2">
                        <button
                            type="button"
                            x-show="!addr.is_default"
                            :disabled="busyId === addr.id"
                            @click="setDefault(addr)"
                            class="rounded-xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] text-[#171717] text-xs font-bold px-3.5 py-2 transition-colors"
                        >
                            Set as Default
                        </button>
                        <span x-show="addr.is_default" class="text-xs font-bold text-emerald-700">Primary Delivery Address</span>

                        <div class="flex items-center gap-2">
                            <a :href="editUrl(addr.id)" class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3.5 py-2">
                                Edit
                            </a>
                            <button
                                type="button"
                                :disabled="busyId === addr.id"
                                @click="deleteAddress(addr)"
                                class="rounded-xl bg-[#FFF2F1] hover:bg-[#FF665F] text-[#FF665F] hover:text-white text-xs font-bold px-3.5 py-2 transition-colors"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </article>
            </template>
        </div>
    </div>

    <script>
        window.huhuCustomerAddresses = function () {
            const headers = { Accept: 'application/json' };
            const editTemplate = @js($editTemplate);
            const showTemplate = @js($showTemplate);

            return {
                loading: true,
                error: '',
                statusMessage: '',
                busyId: null,
                addresses: [],

                init() {
                    this.loadAddresses();
                },

                editUrl(id) {
                    return editTemplate.replace('__ID__', encodeURIComponent(id));
                },

                showUrl(id) {
                    return showTemplate.replace('__ID__', encodeURIComponent(id));
                },

                async loadAddresses() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await window.axios.get(@js(route('addresses.index')), { headers });
                        this.addresses = res.data?.data || [];
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load saved addresses.';
                    } finally {
                        this.loading = false;
                    }
                },

                async setDefault(addr) {
                    this.busyId = addr.id;
                    this.error = '';
                    try {
                        await window.axios.patch(`/addresses/${addr.id}/default`, {}, { headers });
                        this.statusMessage = `"${addr.label || 'Address'}" is now your default delivery address.`;
                        await this.loadAddresses();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to update default address.';
                    } finally {
                        this.busyId = null;
                    }
                },

                async deleteAddress(addr) {
                    if (!window.confirm('Delete this saved address?')) return;
                    this.busyId = addr.id;
                    this.error = '';
                    try {
                        await window.axios.delete(`/addresses/${addr.id}`, { headers });
                        this.addresses = this.addresses.filter((a) => a.id !== addr.id);
                        this.statusMessage = 'Address deleted.';
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to delete address.';
                    } finally {
                        this.busyId = null;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
