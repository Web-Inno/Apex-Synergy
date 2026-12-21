@php
    $user = auth()->user();
    $phoneVerified = $user?->phone_verified_at !== null;
@endphp

<x-customer-layout title="Customer Dashboard — HuHu" active-nav="restaurants">
    <div class="space-y-8">
        {{-- Welcome Banner --}}
        <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC300] border-2 border-white shadow-huhu-soft p-6 sm:p-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-[#171717] px-3.5 py-1 text-xs font-bold text-[#FFD900]">
                        Customer Portal
                    </span>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-[#171717]">
                        Welcome back, {{ $user?->name ?? 'Guest' }}!
                    </h1>
                    <p class="text-sm sm:text-base text-[#171717]/80 max-w-xl font-medium">
                        Explore approved local kitchens, manage your saved addresses, and track live deliveries in real time.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('restaurants.index') }}"
                        class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                    >
                        <span>Browse Restaurants</span>
                        <span class="text-[#FFD900]" aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Account & Phone Verification Status --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Delivery Contact Phone</div>
                @if ($phoneVerified)
                    <div class="flex items-center gap-2 text-sm font-bold text-[#171717]">
                        <span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 text-xs font-bold">Verified</span>
                        <span>{{ $user->phone }}</span>
                    </div>
                @else
                    <div class="flex items-center gap-2 text-sm font-semibold text-[#171717]">
                        <span class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-xs font-bold">Action Needed</span>
                        <span>Verify a phone number before placing an order.</span>
                    </div>
                @endif
            </div>

            <a
                href="{{ route('profile.edit') }}"
                class="shrink-0 inline-flex items-center justify-center rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] px-4 py-2 text-xs font-bold text-[#171717] transition-colors"
            >
                Manage Account &amp; Phone
            </a>
        </section>

        {{-- Quick Actions --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <a href="{{ route('restaurants.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Restaurants</div>
                <p class="mt-1 text-xs text-[#777777]">Browse approved kitchens and available menus.</p>
            </a>

            <a href="{{ route('orders.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">My Orders</div>
                <p class="mt-1 text-xs text-[#777777]">View order history and track live deliveries.</p>
            </a>

            <a href="{{ route('addresses.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Saved Addresses</div>
                <p class="mt-1 text-xs text-[#777777]">Manage delivery pins and recipient contacts.</p>
            </a>

            <a href="{{ route('favourites.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Favourites</div>
                <p class="mt-1 text-xs text-[#777777]">Quickly reorder from your saved restaurants.</p>
            </a>
        </section>
    </div>
</x-customer-layout>
