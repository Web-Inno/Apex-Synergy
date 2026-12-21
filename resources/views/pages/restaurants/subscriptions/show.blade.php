@php
    $subscriptionsUrl = route('restaurant.pages.subscriptions.index');
@endphp

<x-restaurant-layout title="Subscription Details — HuHu Partner" active-nav="subscriptions">
    <div class="max-w-3xl mx-auto space-y-6">
        <a href="{{ $subscriptionsUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
            <span>Back to Subscriptions</span>
        </a>

        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Subscription #{{ $subscription->id }}</span>
                    <h1 class="mt-1 font-display font-bold text-2xl sm:text-3xl text-[#171717]">{{ $subscription->plan?->name ?? 'Subscription Plan' }}</h1>
                </div>
                <x-restaurant-status-badge :status="$subscription->status" />
            </div>

            @if ($subscription->status === 'pending')
                <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-sm text-[#171717]">
                    This subscription request is currently <strong>pending</strong> administrator activation.
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Branch Quota Snapshot</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]">{{ $subscription->max_branches_snapshot }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Menu Item Quota Snapshot</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]">{{ $subscription->max_menu_items_snapshot }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Start Date</div>
                    <div class="mt-1 font-bold text-[#171717]">{{ $subscription->starts_at?->format('Y-m-d H:i') ?? 'Not started' }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">End Date</div>
                    <div class="mt-1 font-bold text-[#171717]">
                        @if ($subscription->ends_at)
                            {{ $subscription->ends_at->format('Y-m-d H:i') }}
                        @elseif ($subscription->plan?->is_lifetime)
                            Lifetime
                        @else
                            Pending activation
                        @endif
                    </div>
                </div>
            </div>

            @if ($subscription->plan)
                <div class="pt-4 border-t border-[#ECE8DE] text-xs sm:text-sm text-[#777777] space-y-1">
                    <div><strong class="text-[#171717]">Plan Price:</strong> {{ number_format((float) $subscription->plan->price, 0) }} MMK</div>
                    @if ($subscription->plan->description)
                        <p class="leading-relaxed">{{ $subscription->plan->description }}</p>
                    @endif
                </div>
            @endif
        </section>
    </div>
</x-restaurant-layout>
