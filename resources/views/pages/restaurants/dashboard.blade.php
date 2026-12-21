@php
    $user = auth()->user();
    $profile = $user?->restaurantProfile;
    $approvalStatus = $profile?->approval_status ?? 'pending';
@endphp

<x-restaurant-layout title="Kitchen Dashboard — HuHu" active-nav="dashboard">
    <div class="space-y-8">
        <section class="rounded-[28px] bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC300] border-2 border-white shadow-huhu-soft p-6 sm:p-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#171717] px-3.5 py-1 text-xs font-bold text-[#FFD900]">
                            Restaurant Partner
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/90 px-3 py-1 text-xs font-bold text-[#171717] capitalize">
                            Status: {{ $approvalStatus }}
                        </span>
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                        {{ $profile?->name ?? $user?->name ?? 'Kitchen Portal' }}
                    </h1>
                    <p class="text-sm text-[#171717]/80 max-w-xl font-medium">
                        Manage your branches, accept the Merchant Content Policy, submit menu items for review, and process live orders.
                    </p>
                </div>
            </div>
        </section>

        @if ($approvalStatus !== 'approved')
            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-5 text-sm text-[#171717]">
                <strong>Account Review:</strong> Your restaurant profile is currently <strong>{{ $approvalStatus }}</strong>. You can prepare your subscription, content policy acceptance, and menu while an administrator completes verification.
            </div>
        @endif

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <a href="{{ route('restaurant.orders.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Live Orders</div>
                <p class="mt-1 text-xs text-[#777777]">Accept, prepare, and mark orders ready for pickup.</p>
            </a>

            <a href="{{ route('restaurant.menu-items.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Menu Items</div>
                <p class="mt-1 text-xs text-[#777777]">Create dishes, manage availability, and track moderation status.</p>
            </a>

            <a href="{{ route('restaurant.branches.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Branches &amp; Hours</div>
                <p class="mt-1 text-xs text-[#777777]">Set online status, opening hours, and delivery coverage.</p>
            </a>

            <a href="{{ route('restaurant.subscriptions.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Subscriptions</div>
                <p class="mt-1 text-xs text-[#777777]">Check active plan validity, branch limits, and menu quotas.</p>
            </a>

            <a href="{{ route('restaurant.content-policy.show') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Merchant Content Policy</div>
                <p class="mt-1 text-xs text-[#777777]">Review and accept the current food-only marketplace policy.</p>
            </a>

            <a href="{{ route('restaurant.earnings') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Earnings</div>
                <p class="mt-1 text-xs text-[#777777]">Review gross sales, commissions, and net earnings.</p>
            </a>
        </section>
    </div>
</x-restaurant-layout>
