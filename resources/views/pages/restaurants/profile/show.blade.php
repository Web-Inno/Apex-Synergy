@php
    $editUrl = route('restaurant.pages.profile.edit');
    $branchesUrl = route('restaurant.pages.branches.index');
    $subscriptionsUrl = route('restaurant.pages.subscriptions.index');
@endphp

<x-restaurant-layout title="Store Profile — HuHu Partner" active-nav="profile">
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- Store Profile Header --}}
        <section class="rounded-[28px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="h-28 bg-gradient-to-r from-[#FFE954] via-[#FFD900] to-[#FFC400]"></div>
            <div class="px-6 sm:px-8 pb-7">
                <div class="-mt-12 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="flex items-end gap-4">
                        <div class="w-24 h-24 rounded-3xl bg-[#171717] text-[#FFD900] border-4 border-white shadow-sm font-display font-bold text-3xl flex items-center justify-center uppercase overflow-hidden shrink-0">
                            @if ($profile->logo)
                                <img src="{{ preg_match('/^(https?:\/\/|data:|\/)/i', $profile->logo) ? $profile->logo : '/storage/'.ltrim($profile->logo, '/') }}" alt="{{ $profile->name }}" class="w-full h-full object-cover" />
                            @else
                                {{ substr($profile->name ?? 'R', 0, 1) }}
                            @endif
                        </div>
                        <div class="pb-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">{{ $profile->name }}</h1>
                                <x-restaurant-status-badge :status="$profile->approval_status" />
                            </div>
                            <p class="text-xs sm:text-sm text-[#777777]">Slug: {{ $profile->slug }}</p>
                        </div>
                    </div>

                    <a href="{{ $editUrl }}" class="self-start sm:self-auto inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-3 shadow-huhu-btn transition-all">
                        Owner Account Settings
                    </a>
                </div>

                @if ($profile->description)
                    <p class="mt-5 text-sm text-[#171717]/85 leading-relaxed">{{ $profile->description }}</p>
                @endif

                <div class="mt-5 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                    <strong class="text-[#171717]">Read-Only Store Profile:</strong> Store-level details (restaurant name, description, logo, cover image, commission rate, and verification documents) are currently read-only because no Restaurant Profile update API endpoint exists yet.
                </div>

                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Store Phone</div>
                        <div class="mt-1 font-bold text-[#171717]">{{ $profile->phone ?: 'Not set' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Store Email</div>
                        <div class="mt-1 font-bold text-[#171717] truncate">{{ $profile->email ?: 'Not set' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Commission Rate</div>
                        <div class="mt-1 font-display font-bold text-[#171717]">{{ number_format((float) $profile->commission_rate, 2) }}%</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Verification Docs</div>
                        <div class="mt-1 font-bold text-[#171717]">
                            {{ ($profile->nrc_number || $profile->business_document) ? 'Submitted' : 'None on file' }}
                        </div>
                    </div>
                </div>

                @if ($profile->cuisineCategories->isNotEmpty())
                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Cuisines:</span>
                        @foreach ($profile->cuisineCategories as $cuisine)
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-0.5 text-xs font-bold text-[#171717]">{{ $cuisine->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Owner Account Summary --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Owner Account</h2>
                    <p class="text-xs text-[#777777]">Manage your personal login name, email, verified phone, and password.</p>
                </div>
                <a href="{{ $editUrl }}" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-4 py-2 transition-colors">
                    Edit Account
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Owner Name</div>
                    <div class="mt-1 font-bold text-[#171717]">{{ $user->name }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Login Email</div>
                    <div class="mt-1 font-bold text-[#171717] truncate">{{ $user->email }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Account Phone</div>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="font-bold text-[#171717]">{{ $user->phone ?: 'Not set' }}</span>
                        @if ($user->phone_verified_at)
                            <span class="rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold">Verified</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-[#ECE8DE] flex flex-wrap gap-3">
                <a href="{{ $branchesUrl }}" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2">Manage Branches</a>
                <a href="{{ $subscriptionsUrl }}" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2">Subscriptions &amp; Policy</a>
            </div>
        </section>
    </div>
</x-restaurant-layout>
