@php
    $resolvedAddressId = isset($address)
        ? (is_object($address) ? $address->id : $address)
        : (request()->route('address') ?? request()->query('address_id', ''));
    $indexUrl = Route::has('customer.addresses.index') ? route('customer.addresses.index') : url('/customer/addresses');
    $editUrl = Route::has('customer.addresses.edit')
        ? route('customer.addresses.edit', ['address' => $resolvedAddressId ?: 0])
        : url('/customer/addresses/' . ($resolvedAddressId ?: '0') . '/edit');
@endphp

<x-customer-layout title="Address Details — HuHu Food Delivery" active-nav="addresses">
    <div x-data="huhuCustomerAddressShow(@js($resolvedAddressId))" class="max-w-2xl mx-auto space-y-6">
        <a href="{{ $indexUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Saved Addresses</a>

        <div x-show="loading" class="h-64 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        <div x-show="!loading && error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-6 text-center text-sm text-[#171717]" x-text="error"></div>

        <article x-show="!loading && address" x-cloak class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-[#171717] text-[#FFD900] text-xs font-bold px-3.5 py-1 uppercase" x-text="address?.label || 'Address'"></span>
                    <span x-show="address?.is_default" class="rounded-full bg-[#FF665F] text-white text-xs font-bold px-3 py-1">Default</span>
                </div>
                <a href="{{ $editUrl }}" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-4 py-2">
                    Edit Address
                </a>
            </div>

            <div class="space-y-2">
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]" x-text="address?.recipient_name"></h1>
                <p class="text-base text-[#171717]/85 leading-relaxed" x-text="address?.address_line"></p>
                <p class="text-sm font-semibold text-[#777777]" x-text="[address?.township, address?.city].filter(Boolean).join(', ')"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-[#ECE8DE] text-sm">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Contact Phone</div>
                    <div class="mt-1 font-bold text-[#171717]" x-text="address?.contact_phone"></div>
                </div>
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">GPS Coordinates</div>
                    <div class="mt-1 font-mono text-xs text-[#171717]" x-text="(address?.latitude && address?.longitude) ? (address.latitude + ', ' + address.longitude) : 'Not set'"></div>
                </div>
            </div>

            <div x-show="address?.delivery_instructions" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Delivery Instructions</div>
                <p class="text-[#171717]/85" x-text="address?.delivery_instructions"></p>
            </div>
        </article>
    </div>

    <script>
        window.huhuCustomerAddressShow = function (addressId) {
            return {
                addressId,
                loading: true,
                error: '',
                address: null,

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('addresses.index')), { headers: { Accept: 'application/json' } });
                        const found = (res.data?.data || []).find((a) => String(a.id) === String(this.addressId));
                        if (!found) {
                            this.error = 'Saved address not found.';
                            return;
                        }
                        this.address = found;
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load address details.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
