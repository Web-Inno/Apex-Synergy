@php
    $user = auth()->user();
    $customerProfile = $user?->customerProfile;
    $editUrl = Route::has('customer.profile.edit') ? route('customer.profile.edit') : route('profile.edit');
    $addressesUrl = Route::has('customer.addresses.index') ? route('customer.addresses.index') : url('/customer/addresses');
    $dashboardUrl = Route::has('customer.dashboard') ? route('customer.dashboard') : route('dashboard');
@endphp

<x-customer-layout title="My Profile — HuHu Food Delivery" active-nav="profile">
    <div x-data="huhuCustomerProfileOverview()" class="max-w-4xl mx-auto space-y-6">
        {{-- Profile Header Card --}}
        <section class="rounded-[30px] bg-white border border-[#ECE8DE] shadow-huhu-soft overflow-hidden">
            <div class="h-28 bg-gradient-to-r from-[#FFE954] via-[#FFD900] to-[#FFC400]"></div>
            <div class="px-6 sm:px-8 pb-7">
                <div class="-mt-12 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="flex items-end gap-4">
                        <div class="w-24 h-24 rounded-3xl bg-[#171717] text-[#FFD900] border-4 border-white shadow-sm font-display font-bold text-3xl flex items-center justify-center uppercase overflow-hidden">
                            @if ($user?->avatar)
                                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-full h-full object-cover" />
                            @else
                                {{ substr($user?->name ?? 'C', 0, 1) }}
                            @endif
                        </div>
                        <div class="pb-1">
                            <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">{{ $user?->name ?? 'Customer' }}</h1>
                            <p class="text-xs sm:text-sm text-[#777777]">{{ $user?->email ?? '' }}</p>
                        </div>
                    </div>

                    <a href="{{ $editUrl }}" class="self-start sm:self-auto inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-3 shadow-huhu-btn transition-all">
                        Edit Profile &amp; Security
                    </a>
                </div>

                {{-- Account Attributes --}}
                <div class="mt-6 pt-6 border-t border-[#ECE8DE] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Account Status</div>
                        <div class="mt-1 font-bold capitalize text-emerald-700">{{ $user?->status ?? 'active' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Phone</div>
                        <div class="mt-1 font-bold text-[#171717]">{{ $user?->phone ?: 'Not set' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Date of Birth</div>
                        <div class="mt-1 font-bold text-[#171717]">{{ $customerProfile?->date_of_birth?->format('Y-m-d') ?? 'Not set' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Gender</div>
                        <div class="mt-1 font-bold capitalize text-[#171717]">{{ $customerProfile?->gender ?: 'Not set' }}</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Live Activity Summary --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : counts.orders"></div>
                <div class="text-xs font-semibold text-[#777777] mt-1">Orders Placed</div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : counts.addresses"></div>
                <div class="text-xs font-semibold text-[#777777] mt-1">Saved Addresses</div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="font-display font-bold text-3xl text-[#171717]" x-text="loading ? '—' : counts.favourites"></div>
                <div class="text-xs font-semibold text-[#777777] mt-1">Favourite Restaurants</div>
            </div>
        </section>

        {{-- Account Links --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm flex flex-wrap gap-3">
            <a href="{{ $addressesUrl }}" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] font-bold text-xs px-4 py-2.5 transition-colors">
                Manage Addresses
            </a>
            <a href="{{ $dashboardUrl }}#notifications" class="rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] font-bold text-xs px-4 py-2.5 transition-colors">
                Notifications
            </a>
            <a href="{{ $dashboardUrl }}#support" class="rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] font-bold text-xs px-4 py-2.5 transition-colors">
                Support Tickets
            </a>
        </section>
    </div>

    <script>
        window.huhuCustomerProfileOverview = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                counts: { orders: 0, addresses: 0, favourites: 0 },
                async init() {
                    try {
                        const [o, a, f] = await Promise.all([
                            window.axios.get(@js(route('orders.index')), { headers }),
                            window.axios.get(@js(route('addresses.index')), { headers }),
                            window.axios.get(@js(route('favourites.index')), { headers }),
                        ]);
                        this.counts = {
                            orders: (o.data?.data || []).length,
                            addresses: (a.data?.data || []).length,
                            favourites: (f.data?.data || []).length,
                        };
                    } catch (e) {
                    } finally {
                        this.loading = false;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
