@php
    $subscriptionsUrl = route('restaurant.pages.subscriptions.index');
    $effectiveStatus = $subscription->effectiveStatus();
    $isLifetime = (bool) $subscription->plan?->is_lifetime && $subscription->ends_at === null;
    $remainingDays = ($subscription->isActive() && $subscription->ends_at !== null)
        ? max(0, (int) now()->startOfDay()->diffInDays($subscription->ends_at->startOfDay(), false))
        : null;
    $commissionRate = $subscription->commission_rate_snapshot ?? $subscription->plan?->commission_rate;
    $upgradeTypeLabel = match ($subscription->upgrade_type) {
        'immediate_upgrade' => 'Immediate Upgrade',
        'scheduled_downgrade' => 'Scheduled Downgrade',
        default => 'Standard Stacking',
    };
@endphp

<x-restaurant-layout title="Subscription Details — HuHu Partner" active-nav="subscriptions">
    <div class="max-w-3xl mx-auto space-y-6">
        <a href="{{ $subscriptionsUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
            <span>Back to Subscriptions</span>
        </a>

        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Subscription #{{ $subscription->id }}</span>
                        <span class="inline-flex items-center rounded-full bg-[#F5F3EE] border border-[#DFDCD2] px-2.5 py-0.5 text-[11px] font-bold text-[#171717]">{{ $upgradeTypeLabel }}</span>
                        @if ($isLifetime)
                            <span class="inline-flex items-center rounded-full bg-[#171717] px-2.5 py-0.5 text-[11px] font-bold text-[#FFD900]">Lifetime</span>
                        @endif
                        @if ($subscription->is_complimentary)
                            <span class="inline-flex items-center rounded-full bg-[#F5F3EE] border border-[#ECE8DE] px-2.5 py-0.5 text-[11px] font-bold text-[#171717]">Complimentary</span>
                        @endif
                    </div>
                    <h1 class="mt-1 font-display font-bold text-2xl sm:text-3xl text-[#171717]">{{ $subscription->plan?->name ?? 'Subscription Plan' }}</h1>
                    @if ($subscription->upgrade_reference)
                        <p class="mt-1 font-mono text-xs text-[#777777]">Upgrade Reference: {{ $subscription->upgrade_reference }}</p>
                    @endif
                </div>
                <x-restaurant-status-badge :status="$effectiveStatus" />
            </div>

            @if ($effectiveStatus === 'pending')
                <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-sm text-[#171717]">
                    @if ($subscription->upgrade_type === 'immediate_upgrade')
                        This <strong>Immediate Upgrade</strong> request is awaiting administrator payment verification. Your previous plan remains active until payment is confirmed.
                    @elseif ($subscription->upgrade_type === 'scheduled_downgrade')
                        This <strong>Scheduled Downgrade</strong> request is pending administrator activation. Once approved, it will start after your current higher-tier plan expires.
                    @else
                        This subscription request is currently <strong>pending</strong> administrator payment verification and activation.
                    @endif
                </div>
            @elseif ($effectiveStatus === 'scheduled')
                <div class="rounded-2xl bg-indigo-50 border border-indigo-200 p-4 text-sm text-indigo-900">
                    This subscription is <strong>scheduled</strong> and will start automatically on
                    <strong>{{ $subscription->starts_at?->format('M d, Y H:i') }}</strong>.
                </div>
            @elseif ($subscription->superseded_at)
                <div class="rounded-2xl bg-purple-50 border border-purple-200 p-4 text-sm text-purple-900">
                    This subscription was superseded by an Immediate Upgrade on <strong>{{ $subscription->superseded_at->format('M d, Y H:i') }}</strong>.
                </div>
            @elseif ($effectiveStatus === 'suspended' && $subscription->suspension_reason)
                <div class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#D9382F]">
                    <strong>Suspension Reason:</strong> {{ $subscription->suspension_reason }}
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Branch Quota Snapshot</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]">{{ $subscription->max_branches_snapshot }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Menu Item Quota Snapshot</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]">{{ $subscription->max_menu_items_snapshot ?? 'Unlimited' }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Commission Rate</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]">
                        {{ $commissionRate !== null ? rtrim(rtrim(number_format((float) $commissionRate, 2), '0'), '.').'%' : '—' }}
                    </div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Start Date</div>
                    <div class="mt-1 font-bold text-[#171717]">{{ $subscription->starts_at?->format('M d, Y H:i') ?? 'Not started' }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">End Date</div>
                    <div class="mt-1 font-bold text-[#171717]">
                        @if ($subscription->ends_at)
                            {{ $subscription->ends_at->format('M d, Y H:i') }}
                        @elseif ($subscription->plan?->is_lifetime)
                            Lifetime (No Expiry)
                        @else
                            Pending activation
                        @endif
                    </div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Remaining Time</div>
                    <div class="mt-1 font-bold text-[#171717]">
                        @if ($isLifetime && $subscription->isActive())
                            Lifetime Access
                        @elseif ($remainingDays !== null)
                            {{ $remainingDays }} {{ $remainingDays === 1 ? 'day' : 'days' }}
                        @elseif ($effectiveStatus === 'scheduled')
                            Scheduled
                        @else
                            —
                        @endif
                    </div>
                </div>
            </div>

            @if ($subscription->previousPlan)
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs sm:text-sm text-[#555555] flex flex-wrap items-center justify-between gap-2">
                    <span><strong class="text-[#171717]">Previous Plan:</strong> {{ $subscription->previousPlan->name }}</span>
                    @if ((float) ($subscription->proration_credit_amount ?? 0) > 0)
                        <span class="font-bold text-purple-800">Applied Proration Credit: -{{ number_format((float) $subscription->proration_credit_amount, 2) }} MMK</span>
                    @endif
                </div>
            @endif

            @if ($subscription->plan)
                <div class="pt-4 border-t border-[#ECE8DE] text-xs sm:text-sm text-[#777777] space-y-2">
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                        <span><strong class="text-[#171717]">Plan Price:</strong> {{ number_format((float) $subscription->plan->price, 0) }} MMK</span>
                        <span><strong class="text-[#171717]">Billing Cycle:</strong> {{ ucfirst($subscription->plan->is_lifetime ? 'lifetime' : ($subscription->plan->billing_cycle ?? 'monthly')) }}</span>
                    </div>
                    @if ($subscription->plan->description)
                        <p class="leading-relaxed">{{ $subscription->plan->description }}</p>
                    @endif
                </div>
            @endif
        </section>

        @if ($subscription->invoice)
            <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Billing Invoice</span>
                        <h2 class="mt-0.5 font-mono font-bold text-lg text-[#171717]">{{ $subscription->invoice->invoice_number }}</h2>
                    </div>
                    <x-restaurant-status-badge :status="$subscription->invoice->status" />
                </div>

                @if ((float) ($subscription->invoice->proration_credit_amount ?? 0) > 0)
                    <div class="rounded-2xl bg-purple-50 border border-purple-200 p-4 text-xs sm:text-sm text-purple-950 space-y-1.5">
                        <div class="flex justify-between">
                            <span>Original New Plan Price</span>
                            <span class="font-bold">{{ number_format((float) ($subscription->invoice->original_plan_amount ?? $subscription->plan?->price ?? 0), 2) }} MMK</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Remaining Unused Value ({{ $subscription->invoice->previousPlan?->name ?? 'Previous Plan' }})</span>
                            <span class="font-bold">{{ number_format((float) $subscription->invoice->remaining_unused_value, 2) }} MMK</span>
                        </div>
                        <div class="flex justify-between text-purple-800">
                            <span>Applied Proration Credit</span>
                            <span class="font-bold">-{{ number_format((float) $subscription->invoice->proration_credit_amount, 2) }} MMK</span>
                        </div>
                        <div class="pt-1.5 border-t border-purple-200 flex justify-between font-extrabold text-sm">
                            <span>Final Payable Invoice Amount</span>
                            <span>{{ number_format((float) $subscription->invoice->amount, 2) }} MMK</span>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Invoice Amount</div>
                        <div class="mt-1 font-display font-bold text-xl text-[#171717]">{{ number_format((float) $subscription->invoice->amount, 2) }} MMK</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Due Date</div>
                        <div class="mt-1 font-bold text-[#171717]">{{ $subscription->invoice->due_at?->format('M d, Y') ?? '—' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Payment Method</div>
                        <div class="mt-1 font-bold text-[#171717]">{{ $subscription->invoice->payment_method ? ucwords(str_replace('_', ' ', $subscription->invoice->payment_method)) : 'Not specified' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Payment Reference</div>
                        <div class="mt-1 font-mono font-bold text-[#171717] break-all">{{ $subscription->invoice->payment_reference ?? 'Awaiting verification' }}</div>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-restaurant-layout>
