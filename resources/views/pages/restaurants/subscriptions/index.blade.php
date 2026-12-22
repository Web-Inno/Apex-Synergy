<x-restaurant-layout title="Subscriptions — HuHu Partner" active-nav="subscriptions">
    <div x-data="huhuRestaurantSubscriptions()" class="space-y-8">
        <x-restaurant-toast model="toast" />

        {{-- Page Header --}}
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                        Membership &amp; Billing
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">Subscriptions &amp; Plans</h1>
                    <p class="mt-1.5 text-sm text-white/75">Manage your active plan, queued renewals, marketplace eligibility, and billing invoices.</p>
                </div>
                <div class="flex items-center gap-2.5 rounded-2xl bg-white/5 border border-white/10 p-2 backdrop-blur-sm shrink-0">
                    <a
                        href="#available-plans"
                        class="inline-flex items-center justify-center rounded-xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] px-4 py-2.5 text-xs font-extrabold text-[#171717] shadow-[0_3px_0_#C89F00] active:translate-y-0.5 transition-all"
                    >
                        Browse Plans
                    </a>
                    <button
                        type="button"
                        @click="load()"
                        :disabled="loading"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 px-3.5 py-2.5 text-xs font-bold text-white transition-colors disabled:opacity-50"
                    >
                        <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span x-text="loading ? 'Refreshing...' : 'Refresh'"></span>
                    </button>
                </div>
            </div>
        </header>

        {{-- Load Error Alert --}}
        <div
            x-show="error"
            x-cloak
            role="alert"
            class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
        >
            <div class="text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>
            <button
                type="button"
                @click="load()"
                class="self-start sm:self-auto rounded-xl bg-white border border-[#FF665F]/40 px-3 py-1.5 text-xs font-bold text-[#D9382F] hover:bg-[#FFFDF8]"
            >
                Try Again
            </button>
        </div>

        {{-- Loading Skeleton --}}
        <div x-show="loading && !loadedOnce" class="grid grid-cols-1 lg:grid-cols-12 gap-5" aria-busy="true">
            <div class="lg:col-span-7 rounded-[26px] bg-white border border-[#ECE8DE] p-6 space-y-4 animate-pulse">
                <div class="h-5 w-28 rounded-full bg-[#ECE8DE]"></div>
                <div class="h-8 w-52 rounded-xl bg-[#ECE8DE]"></div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                    <div class="h-16 rounded-2xl bg-[#F5F3EE]"></div>
                    <div class="h-16 rounded-2xl bg-[#F5F3EE]"></div>
                    <div class="h-16 rounded-2xl bg-[#F5F3EE]"></div>
                    <div class="h-16 rounded-2xl bg-[#F5F3EE]"></div>
                </div>
            </div>
            <div class="lg:col-span-5 rounded-[26px] bg-white border border-[#ECE8DE] p-6 space-y-4 animate-pulse">
                <div class="h-5 w-40 rounded-full bg-[#ECE8DE]"></div>
                <div class="h-12 rounded-2xl bg-[#F5F3EE]"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="h-16 rounded-2xl bg-[#F5F3EE]"></div>
                    <div class="h-16 rounded-2xl bg-[#F5F3EE]"></div>
                </div>
            </div>
        </div>

        {{-- Section 1: Subscription Dashboard (Active Plan + Marketplace Eligibility & Benefits) --}}
        <section x-show="loadedOnce" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Active Plan Summary --}}
            <div class="lg:col-span-7 rounded-[28px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-7 shadow-[0_6px_0_rgba(255,217,0,0.22),0_16px_32px_rgba(23,23,23,0.16)] flex flex-col justify-between gap-6">
                <template x-if="active">
                    <div class="space-y-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3 py-0.5 text-[11px] font-extrabold text-[#171717]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#171717]" aria-hidden="true"></span>
                                        Active Plan
                                    </span>
                                    <template x-if="isLifetime(active)">
                                        <span class="inline-flex items-center rounded-full bg-emerald-400/20 border border-emerald-400/40 px-2.5 py-0.5 text-[11px] font-bold text-emerald-200">
                                            Lifetime Access
                                        </span>
                                    </template>
                                    <template x-if="active.is_complimentary">
                                        <span class="inline-flex items-center rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold text-white/90">
                                            Complimentary
                                        </span>
                                    </template>
                                </div>
                                <h2 class="font-display font-bold text-2xl sm:text-3xl text-white leading-tight" x-text="active.plan?.name || 'Active Subscription'"></h2>
                                <p class="text-xs sm:text-sm text-white/70">
                                    <span class="font-bold text-white" x-text="formatMoney(active.plan?.price)"></span>
                                    <span class="mx-1.5 text-white/40">&bull;</span>
                                    <span x-text="formatCycle(active.plan?.billing_cycle, active.plan?.is_lifetime)"></span>
                                    <span class="mx-1.5 text-white/40">&bull;</span>
                                    <span x-text="formatCommission(active.commission_rate_snapshot ?? active.plan?.commission_rate) + ' commission'"></span>
                                </p>
                            </div>

                            <div class="rounded-2xl bg-white/10 border border-white/10 px-4 py-3 text-left sm:text-right shrink-0">
                                <div class="text-[10px] font-bold uppercase tracking-widest text-white/60">Remaining</div>
                                <template x-if="isLifetime(active)">
                                    <div class="mt-0.5 font-display font-bold text-xl text-[#FFD900]">Lifetime</div>
                                </template>
                                <template x-if="!isLifetime(active)">
                                    <div
                                        class="mt-0.5 font-display font-bold text-xl"
                                        :class="(eligibility.remaining_days !== null && eligibility.remaining_days <= 7 && scheduledSubscriptions.length === 0) ? 'text-[#FF665F]' : 'text-[#FFD900]'"
                                        x-text="eligibility.remaining_days !== null ? (eligibility.remaining_days + (eligibility.remaining_days === 1 ? ' day' : ' days')) : 'Active'"
                                    ></div>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-2xl bg-white/5 border border-white/10 p-3.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-white/55">Start Date</div>
                                <div class="mt-1 text-xs sm:text-sm font-bold text-white" x-text="formatDate(active.starts_at)"></div>
                            </div>
                            <div class="rounded-2xl bg-white/5 border border-white/10 p-3.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-white/55">End Date</div>
                                <div class="mt-1 text-xs sm:text-sm font-bold text-white" x-text="isLifetime(active) ? 'Never Expires' : formatDate(active.ends_at)"></div>
                            </div>
                            <div class="rounded-2xl bg-white/5 border border-white/10 p-3.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-white/55">Branch Quota</div>
                                <div class="mt-1 font-display font-bold text-base sm:text-lg text-white" x-text="active.max_branches_snapshot ?? active.plan?.max_branches ?? 0"></div>
                            </div>
                            <div class="rounded-2xl bg-white/5 border border-white/10 p-3.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-white/55">Menu Quota</div>
                                <div class="mt-1 font-display font-bold text-base sm:text-lg text-white" x-text="(active.max_menu_items_snapshot ?? active.plan?.max_menu_items) ?? 'Unlimited'"></div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1 border-t border-white/10">
                            <p class="text-xs text-white/70">
                                <template x-if="hasLifetimePlan">
                                    <span>Lifetime coverage is active on your store. No renewals are required.</span>
                                </template>
                                <template x-if="!hasLifetimePlan && scheduledSubscriptions.length > 0">
                                    <span>Your next renewal is queued and will activate automatically when this period ends.</span>
                                </template>
                                <template x-if="!hasLifetimePlan && scheduledSubscriptions.length === 0">
                                    <span>Renew early to stack your next billing period seamlessly without losing remaining days.</span>
                                </template>
                            </p>
                            <a
                                :href="subscriptionDetailUrl(active.id)"
                                class="inline-flex items-center gap-1 text-xs font-bold text-[#FFD900] hover:underline shrink-0"
                            >
                                <span>View Details</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </template>

                <template x-if="!active">
                    <div class="space-y-4 py-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-0.5 text-[11px] font-bold text-[#FFD900]">
                            No Active Subscription
                        </span>
                        <div>
                            <h2 class="font-display font-bold text-2xl text-white">Your store needs an active plan</h2>
                            <p class="mt-1.5 text-xs sm:text-sm text-white/70 leading-relaxed">
                                <template x-if="scheduledSubscription">
                                    <span>
                                        Your <strong class="text-white" x-text="scheduledSubscription.plan?.name || 'scheduled plan'"></strong> is scheduled to start on
                                        <strong class="text-[#FFD900]" x-text="formatDateTime(scheduledSubscription.starts_at)"></strong>.
                                    </span>
                                </template>
                                <template x-if="!scheduledSubscription && pendingCount > 0">
                                    <span>
                                        You have <strong class="text-[#FFD900]" x-text="pendingCount"></strong> pending subscription request(s) awaiting administrator payment verification and activation.
                                    </span>
                                </template>
                                <template x-if="!scheduledSubscription && pendingCount === 0">
                                    <span>Select a subscription plan below to unlock branch creation, menu publication, and marketplace visibility.</span>
                                </template>
                            </p>
                        </div>
                        <div class="pt-2">
                            <a
                                href="#available-plans"
                                class="inline-flex items-center justify-center rounded-xl bg-[#FFD900] hover:bg-[#F5CE00] px-4 py-2.5 text-xs font-extrabold text-[#171717] transition-colors"
                            >
                                Choose a Plan
                            </a>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Marketplace Eligibility & Benefits --}}
            <div class="lg:col-span-5 rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] flex flex-col justify-between gap-5">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-display font-bold text-lg text-[#171717]">Marketplace Eligibility</h2>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
                            :class="eligibility.marketplace_eligible
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                : 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40'"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full"
                                :class="eligibility.marketplace_eligible ? 'bg-emerald-500' : 'bg-[#FF665F]'"
                                aria-hidden="true"
                            ></span>
                            <span x-text="eligibility.marketplace_eligible ? 'Eligible' : 'Not Eligible'"></span>
                        </span>
                    </div>

                    <template x-if="eligibility.marketplace_eligible">
                        <div class="rounded-2xl bg-emerald-50/70 border border-emerald-200/80 px-4 py-3 text-xs text-emerald-900 font-medium leading-relaxed">
                            Your restaurant is visible in the marketplace and eligible to receive customer orders.
                        </div>
                    </template>

                    <template x-if="!eligibility.marketplace_eligible">
                        <div class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs text-[#D9382F] font-semibold leading-relaxed" x-text="eligibility.failure_reason || 'Subscription or store approval requirements are not met yet.'"></div>
                    </template>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#777777]">Delivery Radius</div>
                            <div class="mt-1 font-display font-bold text-lg text-[#171717]" x-text="(eligibility.delivery_radius_km ?? 0) + ' km'"></div>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#777777]">Priority Support</div>
                            <div
                                class="mt-1 text-xs sm:text-sm font-bold"
                                :class="active?.plan?.priority_support ? 'text-emerald-700' : 'text-[#777777]'"
                                x-text="active?.plan?.priority_support ? 'Included' : 'Standard'"
                            ></div>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#777777]">Promotions</div>
                            <div
                                class="mt-1 text-xs sm:text-sm font-bold"
                                :class="eligibility.can_create_promotions ? 'text-emerald-700' : 'text-[#777777]'"
                                x-text="eligibility.can_create_promotions ? 'Enabled' : 'Upgrade Required'"
                            ></div>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#777777]">Advanced Reports</div>
                            <div
                                class="mt-1 text-xs sm:text-sm font-bold"
                                :class="eligibility.can_view_advanced_reports ? 'text-emerald-700' : 'text-[#777777]'"
                                x-text="eligibility.can_view_advanced_reports ? 'Enabled' : 'Upgrade Required'"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 2: Scheduled / Queued Subscriptions Queue (Chronological Order) --}}
        <section x-show="loadedOnce && scheduledSubscriptions.length > 0" x-cloak class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-[11px] font-bold text-indigo-800">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500" aria-hidden="true"></span>
                            Queued Renewals
                        </span>
                        <span class="text-xs font-bold text-[#777777]" x-text="scheduledSubscriptions.length + (scheduledSubscriptions.length === 1 ? ' scheduled plan' : ' scheduled plans')"></span>
                    </div>
                    <h2 class="mt-1 font-display font-bold text-xl text-[#171717]">Upcoming Stacked Subscriptions</h2>
                    <p class="text-xs text-[#777777]">Queued plans activate automatically in chronological order with zero downtime.</p>
                </div>
            </div>

            <div class="space-y-3">
                <template x-for="(sub, idx) in scheduledSubscriptions" :key="sub.id">
                    <div
                        class="rounded-2xl border p-4 sm:p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4 transition-colors"
                        :class="idx === 0 ? 'bg-[#FFFBE6]/70 border-[#FFD900]' : 'bg-[#FFFDF8] border-[#ECE8DE]'"
                    >
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-extrabold"
                                    :class="idx === 0 ? 'bg-[#171717] text-[#FFD900]' : 'bg-[#ECE8DE] text-[#171717]'"
                                    x-text="idx === 0 ? 'Next Up (#1)' : ('Queued #' + (idx + 1))"
                                ></span>
                                <span class="font-display font-bold text-base text-[#171717]" x-text="sub.plan?.name || ('Plan #' + sub.subscription_plan_id)"></span>
                                <template x-if="isLifetime(sub)">
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-bold text-emerald-800">Lifetime</span>
                                </template>
                                <span class="text-xs font-semibold text-[#777777]" x-text="formatMoney(sub.plan?.price) + ' • ' + formatCycle(sub.plan?.billing_cycle, sub.plan?.is_lifetime)"></span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#555555]">
                                <span>
                                    <strong class="text-[#171717]">Starts:</strong>
                                    <span x-text="formatDateTime(sub.starts_at)"></span>
                                </span>
                                <span>
                                    <strong class="text-[#171717]">Ends:</strong>
                                    <span x-text="isLifetime(sub) ? 'Lifetime (No Expiry)' : formatDateTime(sub.ends_at)"></span>
                                </span>
                                <span>
                                    <strong class="text-[#171717]">Commission:</strong>
                                    <span x-text="formatCommission(sub.commission_rate_snapshot ?? sub.plan?.commission_rate)"></span>
                                </span>
                                <span>
                                    <strong class="text-[#171717]">Quotas:</strong>
                                    <span x-text="(sub.max_branches_snapshot ?? sub.plan?.max_branches ?? 0) + ' branches • ' + ((sub.max_menu_items_snapshot ?? sub.plan?.max_menu_items) ?? 'Unlimited') + ' items'"></span>
                                </span>
                            </div>
                        </div>

                        <a
                            :href="subscriptionDetailUrl(sub.id)"
                            class="inline-flex items-center justify-center rounded-xl bg-white border border-[#ECE8DE] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717] transition-colors shrink-0"
                        >
                            Details
                        </a>
                    </div>
                </template>
            </div>
        </section>

        {{-- Section 3: Available Subscription Plans --}}
        <section id="available-plans" x-show="loadedOnce" x-cloak class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-xl sm:text-2xl text-[#171717]">Available Subscription Plans</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-[#777777]">
                        <template x-if="hasLifetimePlan">
                            <span>Your store already has Lifetime coverage. Plan requests are disabled to prevent duplicate subscriptions.</span>
                        </template>
                        <template x-if="!hasLifetimePlan && active">
                            <span>New requests will stack automatically after <strong class="text-[#171717]" x-text="formatDate(latestStackEndDate)"></strong> once approved.</span>
                        </template>
                        <template x-if="!hasLifetimePlan && !active">
                            <span>Choose a plan that matches your branch count, menu catalog, and growth tools.</span>
                        </template>
                    </p>
                </div>

                {{-- Dynamic Cycle Filters --}}
                <div x-show="availableCycleFilters.length > 1" class="inline-flex flex-wrap items-center gap-1.5 rounded-2xl bg-white border border-[#ECE8DE] p-1">
                    <template x-for="filter in availableCycleFilters" :key="filter.value">
                        <button
                            type="button"
                            @click="planCycleFilter = filter.value"
                            :class="planCycleFilter === filter.value
                                ? 'bg-[#171717] text-[#FFD900]'
                                : 'text-[#555555] hover:text-[#171717]'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors"
                            x-text="filter.label + ' (' + filter.count + ')'"
                        ></button>
                    </template>
                </div>
            </div>

            <template x-if="filteredPlans.length === 0">
                <x-restaurant-empty-state
                    title="No subscription plans available"
                    description="There are currently no active subscription plans matching this filter."
                />
            </template>

            <div x-show="filteredPlans.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <template x-for="plan in filteredPlans" :key="plan.id">
                    <article
                        class="rounded-[26px] bg-white border p-6 shadow-sm flex flex-col justify-between gap-6 transition-all"
                        :class="isCurrentPlan(plan.id)
                            ? 'border-[#171717] ring-2 ring-[#FFD900]'
                            : (plan.is_lifetime ? 'border-[#FFD900] bg-gradient-to-b from-[#FFFBE6]/40 to-white' : 'border-[#ECE8DE] hover:border-[#171717]/30')"
                    >
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wider"
                                        :class="plan.is_lifetime
                                            ? 'bg-[#171717] text-[#FFD900]'
                                            : (plan.billing_cycle === 'yearly' ? 'bg-indigo-50 text-indigo-800 border border-indigo-200' : 'bg-[#FFFBE6] text-[#171717] border border-[#FFD900]')"
                                        x-text="plan.is_lifetime ? 'Lifetime' : formatCycleBadge(plan.billing_cycle)"
                                    ></span>
                                    <template x-if="isCurrentPlan(plan.id)">
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                            Current Plan
                                        </span>
                                    </template>
                                    <template x-if="isQueuedPlan(plan.id)">
                                        <span class="inline-flex items-center rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-[11px] font-bold text-indigo-800">
                                            Queued
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <h3 class="font-display font-bold text-xl text-[#171717]" x-text="plan.name"></h3>
                                <p x-show="plan.description" class="mt-1 text-xs text-[#777777] leading-relaxed" x-text="plan.description"></p>
                            </div>

                            <div class="pb-4 border-b border-[#ECE8DE]">
                                <div class="flex items-baseline gap-1.5 flex-wrap">
                                    <span class="font-display font-bold text-3xl text-[#171717]" x-text="formatMoney(plan.price)"></span>
                                    <span class="text-xs font-semibold text-[#777777]" x-text="formatCycleSuffix(plan.billing_cycle, plan.is_lifetime)"></span>
                                </div>
                                <div class="mt-1 text-xs font-semibold text-[#555555]">
                                    Platform Commission:
                                    <span class="font-extrabold text-[#171717]" x-text="formatCommission(plan.commission_rate)"></span>
                                </div>
                            </div>

                            <ul class="space-y-2.5 text-xs sm:text-sm text-[#171717]">
                                <li class="flex items-center justify-between gap-2">
                                    <span class="text-[#666666]">Max Branches</span>
                                    <span class="font-bold text-[#171717]" x-text="plan.max_branches ?? 0"></span>
                                </li>
                                <li class="flex items-center justify-between gap-2">
                                    <span class="text-[#666666]">Max Menu Items</span>
                                    <span class="font-bold text-[#171717]" x-text="plan.max_menu_items ?? 'Unlimited'"></span>
                                </li>
                                <li class="flex items-center justify-between gap-2">
                                    <span class="text-[#666666]">Analytics &amp; Reports</span>
                                    <span
                                        class="inline-flex items-center gap-1 font-bold text-xs"
                                        :class="plan.analytics_enabled ? 'text-emerald-700' : 'text-[#999999]'"
                                    >
                                        <span x-text="plan.analytics_enabled ? 'Included' : 'Not Included'"></span>
                                    </span>
                                </li>
                                <li class="flex items-center justify-between gap-2">
                                    <span class="text-[#666666]">Promotional Tools</span>
                                    <span
                                        class="inline-flex items-center gap-1 font-bold text-xs"
                                        :class="plan.promotional_tools_enabled ? 'text-emerald-700' : 'text-[#999999]'"
                                    >
                                        <span x-text="plan.promotional_tools_enabled ? 'Included' : 'Not Included'"></span>
                                    </span>
                                </li>
                                <li class="flex items-center justify-between gap-2">
                                    <span class="text-[#666666]">Priority Support</span>
                                    <span
                                        class="inline-flex items-center gap-1 font-bold text-xs"
                                        :class="plan.priority_support ? 'text-emerald-700' : 'text-[#999999]'"
                                    >
                                        <span x-text="plan.priority_support ? 'Included' : 'Standard'"></span>
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <div class="space-y-2">
                            <button
                                type="button"
                                @click="openSubscribeModal(plan)"
                                :disabled="hasLifetimePlan"
                                class="w-full rounded-xl py-3 px-4 text-xs sm:text-sm font-extrabold transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="plan.is_lifetime
                                    ? 'bg-[#FFD900] hover:bg-[#F5CE00] text-[#171717]'
                                    : 'bg-[#171717] hover:bg-[#2A2A2A] text-[#FFD900]'"
                                x-text="hasLifetimePlan
                                    ? 'Lifetime Plan Active'
                                    : (active ? (isCurrentPlan(plan.id) ? 'Renew & Stack Plan' : 'Queue Plan Upgrade') : 'Request Subscription')"
                            ></button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- Section 4: Subscription History & Invoices --}}
        <section x-show="loadedOnce" x-cloak class="rounded-[26px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            {{-- Section Tabs --}}
            <div class="px-5 sm:px-6 pt-5 pb-4 border-b border-[#ECE8DE] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="inline-flex items-center gap-1.5 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-1 self-start" role="tablist" aria-label="Subscription records">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="recordsTab === 'history'"
                        @click="recordsTab = 'history'"
                        :class="recordsTab === 'history' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#555555] hover:text-[#171717]'"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition-colors"
                    >
                        <span>Subscription History</span>
                        <span class="ml-1 opacity-75" x-text="'(' + subscriptions.length + ')'"></span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="recordsTab === 'invoices'"
                        @click="recordsTab = 'invoices'"
                        :class="recordsTab === 'invoices' ? 'bg-[#171717] text-[#FFD900]' : 'text-[#555555] hover:text-[#171717]'"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition-colors"
                    >
                        <span>Invoices</span>
                        <span class="ml-1 opacity-75" x-text="'(' + invoices.length + ')'"></span>
                    </button>
                </div>

                {{-- Status Filter Pills --}}
                <div x-show="recordsTab === 'history'" class="flex flex-wrap items-center gap-1.5">
                    <template x-for="f in historyFilters" :key="f.value">
                        <button
                            type="button"
                            @click="historyFilter = f.value"
                            :class="historyFilter === f.value
                                ? 'bg-[#FFD900] text-[#171717] border-[#FFD900]'
                                : 'bg-white text-[#666666] border-[#ECE8DE] hover:border-[#171717]/40'"
                            class="rounded-full border px-3 py-1 text-[11px] font-bold transition-colors"
                            x-text="f.label + ' (' + f.count + ')'"
                        ></button>
                    </template>
                </div>

                <div x-show="recordsTab === 'invoices'" class="flex flex-wrap items-center gap-1.5">
                    <template x-for="f in invoiceFilters" :key="f.value">
                        <button
                            type="button"
                            @click="invoiceFilter = f.value"
                            :class="invoiceFilter === f.value
                                ? 'bg-[#FFD900] text-[#171717] border-[#FFD900]'
                                : 'bg-white text-[#666666] border-[#ECE8DE] hover:border-[#171717]/40'"
                            class="rounded-full border px-3 py-1 text-[11px] font-bold transition-colors"
                            x-text="f.label + ' (' + f.count + ')'"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Tab Panel: Subscription History --}}
            <div x-show="recordsTab === 'history'" role="tabpanel" class="p-5 sm:p-6">
                <template x-if="filteredHistory.length === 0">
                    <div class="py-6">
                        <x-restaurant-empty-state
                            title="No subscription records found"
                            description="Subscription requests, active plans, queued renewals, and expired history will appear here."
                        />
                    </div>
                </template>

                {{-- Desktop Table --}}
                <div x-show="filteredHistory.length > 0" class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#ECE8DE] text-[11px] font-bold uppercase tracking-wider text-[#777777]">
                                <th class="pb-3 pr-4">Plan</th>
                                <th class="pb-3 pr-4">Status</th>
                                <th class="pb-3 pr-4">Active Window</th>
                                <th class="pb-3 pr-4">Quotas &amp; Commission</th>
                                <th class="pb-3 pr-4">Invoice</th>
                                <th class="pb-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE] text-xs sm:text-sm">
                            <template x-for="sub in filteredHistory" :key="sub.id">
                                <tr class="hover:bg-[#FFFDF8] transition-colors">
                                    <td class="py-4 pr-4">
                                        <div class="font-bold text-[#171717] flex items-center gap-2 flex-wrap">
                                            <span x-text="sub.plan?.name || ('Plan #' + sub.subscription_plan_id)"></span>
                                            <template x-if="isLifetime(sub)">
                                                <span class="inline-flex rounded-full bg-[#171717] px-2 py-0.5 text-[10px] font-bold text-[#FFD900]">Lifetime</span>
                                            </template>
                                        </div>
                                        <div class="text-xs text-[#777777] mt-0.5" x-text="'#' + sub.id + ' • ' + formatMoney(sub.plan?.price) + ' • ' + formatCycle(sub.plan?.billing_cycle, sub.plan?.is_lifetime)"></div>
                                    </td>
                                    <td class="py-4 pr-4">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
                                            :class="statusBadgeClasses(effectiveStatus(sub))"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClasses(effectiveStatus(sub))" aria-hidden="true"></span>
                                            <span x-text="formatStatusLabel(effectiveStatus(sub))"></span>
                                        </span>
                                    </td>
                                    <td class="py-4 pr-4 text-xs text-[#555555]">
                                        <template x-if="sub.starts_at">
                                            <div>
                                                <div class="font-semibold text-[#171717]" x-text="formatDate(sub.starts_at)"></div>
                                                <div class="text-[#777777]" x-text="'to ' + (isLifetime(sub) ? 'Lifetime' : formatDate(sub.ends_at))"></div>
                                            </div>
                                        </template>
                                        <template x-if="!sub.starts_at">
                                            <span class="text-[#777777]">Awaiting activation</span>
                                        </template>
                                    </td>
                                    <td class="py-4 pr-4 text-xs text-[#555555]">
                                        <div class="font-semibold text-[#171717]" x-text="(sub.max_branches_snapshot ?? 0) + ' branches • ' + (sub.max_menu_items_snapshot ?? 'Unlimited') + ' items'"></div>
                                        <div class="text-[#777777]" x-text="formatCommission(sub.commission_rate_snapshot ?? sub.plan?.commission_rate) + ' commission'"></div>
                                    </td>
                                    <td class="py-4 pr-4 text-xs">
                                        <template x-if="sub.invoice">
                                            <div>
                                                <div class="font-mono font-semibold text-[#171717]" x-text="sub.invoice.invoice_number"></div>
                                                <div class="mt-0.5 flex items-center gap-1.5">
                                                    <span class="font-bold uppercase text-[10px]" :class="sub.invoice.status === 'paid' ? 'text-emerald-700' : 'text-[#777777]'" x-text="sub.invoice.status"></span>
                                                    <template x-if="sub.invoice.payment_reference">
                                                        <span class="text-[#777777] truncate max-w-[120px]" x-text="'• ' + sub.invoice.payment_reference"></span>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!sub.invoice">
                                            <span class="text-[#999999]">—</span>
                                        </template>
                                    </td>
                                    <td class="py-4 text-right">
                                        <a
                                            :href="subscriptionDetailUrl(sub.id)"
                                            class="inline-flex items-center rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] px-3 py-1.5 text-xs font-bold text-[#171717] transition-colors"
                                        >
                                            View
                                        </a>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div x-show="filteredHistory.length > 0" class="md:hidden space-y-3">
                    <template x-for="sub in filteredHistory" :key="sub.id">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-display font-bold text-base text-[#171717]" x-text="sub.plan?.name || ('Plan #' + sub.subscription_plan_id)"></div>
                                    <div class="text-xs text-[#777777]" x-text="'#' + sub.id + ' • ' + formatMoney(sub.plan?.price)"></div>
                                </div>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold whitespace-nowrap"
                                    :class="statusBadgeClasses(effectiveStatus(sub))"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClasses(effectiveStatus(sub))" aria-hidden="true"></span>
                                    <span x-text="formatStatusLabel(effectiveStatus(sub))"></span>
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#777777]">Period</span>
                                    <span class="font-semibold text-[#171717]" x-text="sub.starts_at ? (formatDate(sub.starts_at) + ' → ' + (isLifetime(sub) ? 'Lifetime' : formatDate(sub.ends_at))) : 'Pending activation'"></span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#777777]">Commission</span>
                                    <span class="font-semibold text-[#171717]" x-text="formatCommission(sub.commission_rate_snapshot ?? sub.plan?.commission_rate)"></span>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-[#ECE8DE] flex items-center justify-between gap-2">
                                <span class="text-[11px] font-mono text-[#555555] truncate" x-text="sub.invoice?.invoice_number || 'No invoice'"></span>
                                <a
                                    :href="subscriptionDetailUrl(sub.id)"
                                    class="inline-flex items-center rounded-lg bg-white border border-[#ECE8DE] px-3 py-1 text-xs font-bold text-[#171717]"
                                >
                                    View Details
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Tab Panel: Subscription Invoices --}}
            <div x-show="recordsTab === 'invoices'" role="tabpanel" class="p-5 sm:p-6">
                <template x-if="filteredInvoices.length === 0">
                    <div class="py-6">
                        <x-restaurant-empty-state
                            title="No subscription invoices yet"
                            description="Invoices generated for your subscription requests and renewals will appear here."
                        />
                    </div>
                </template>

                {{-- Desktop Table --}}
                <div x-show="filteredInvoices.length > 0" class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#ECE8DE] text-[11px] font-bold uppercase tracking-wider text-[#777777]">
                                <th class="pb-3 pr-4">Invoice Number</th>
                                <th class="pb-3 pr-4">Plan &amp; Cycle</th>
                                <th class="pb-3 pr-4">Amount</th>
                                <th class="pb-3 pr-4">Due Date</th>
                                <th class="pb-3 pr-4">Payment Status</th>
                                <th class="pb-3">Method &amp; Reference</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE] text-xs sm:text-sm">
                            <template x-for="inv in filteredInvoices" :key="inv.id">
                                <tr class="hover:bg-[#FFFDF8] transition-colors">
                                    <td class="py-4 pr-4">
                                        <div class="font-mono font-bold text-[#171717]" x-text="inv.invoice_number"></div>
                                        <div class="text-[11px] text-[#777777]" x-text="inv.issued_at ? ('Issued ' + formatDate(inv.issued_at)) : ''"></div>
                                    </td>
                                    <td class="py-4 pr-4">
                                        <div class="font-bold text-[#171717]" x-text="inv.plan?.name || ('Plan #' + inv.subscription_plan_id)"></div>
                                        <div class="text-xs text-[#777777]" x-text="formatCycle(inv.billing_cycle, inv.billing_cycle === 'lifetime')"></div>
                                    </td>
                                    <td class="py-4 pr-4 font-display font-bold text-[#171717]" x-text="formatMoney(inv.amount)"></td>
                                    <td class="py-4 pr-4 text-xs">
                                        <div class="font-semibold text-[#171717]" x-text="formatDate(inv.due_at)"></div>
                                        <template x-if="inv.paid_at">
                                            <div class="text-emerald-700 text-[11px]" x-text="'Paid ' + formatDate(inv.paid_at)"></div>
                                        </template>
                                    </td>
                                    <td class="py-4 pr-4">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap"
                                            :class="statusBadgeClasses(inv.status)"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClasses(inv.status)" aria-hidden="true"></span>
                                            <span x-text="formatStatusLabel(inv.status)"></span>
                                        </span>
                                    </td>
                                    <td class="py-4 text-xs">
                                        <div class="font-semibold text-[#171717]" x-text="formatPaymentMethod(inv.payment_method)"></div>
                                        <div class="font-mono text-[#777777] mt-0.5" x-text="inv.payment_reference || 'Pending MMQR'"></div>
                                        <button
                                            type="button"
                                            x-show="['pending', 'overdue'].includes(inv.status) && Number(inv.amount || 0) >= 1000"
                                            @click="$store.mmpayCollection.open({
                                                title: 'Pay Subscription Invoice',
                                                subtitle: inv.invoice_number,
                                                initiateUrl: `/restaurant/subscription-invoices/${inv.id}/mmqr`,
                                                onPaid: () => load(),
                                            })"
                                            class="mt-2 inline-flex items-center rounded-xl bg-[#DE3163] hover:bg-[#c22553] px-3 py-1.5 text-[11px] font-bold text-white transition-colors"
                                        >
                                            Pay with MMQR
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div x-show="filteredInvoices.length > 0" class="md:hidden space-y-3">
                    <template x-for="inv in filteredInvoices" :key="inv.id">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-mono font-bold text-xs text-[#171717]" x-text="inv.invoice_number"></div>
                                    <div class="text-sm font-bold text-[#171717] mt-0.5" x-text="inv.plan?.name || ('Plan #' + inv.subscription_plan_id)"></div>
                                </div>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold whitespace-nowrap"
                                    :class="statusBadgeClasses(inv.status)"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClasses(inv.status)" aria-hidden="true"></span>
                                    <span x-text="formatStatusLabel(inv.status)"></span>
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#777777]">Amount</span>
                                    <span class="font-display font-bold text-sm text-[#171717]" x-text="formatMoney(inv.amount)"></span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#777777]">Due Date</span>
                                    <span class="font-semibold text-[#171717]" x-text="formatDate(inv.due_at)"></span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#777777]">Method</span>
                                    <span class="font-semibold text-[#171717]" x-text="formatPaymentMethod(inv.payment_method)"></span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase text-[#777777]">Reference</span>
                                    <span class="font-mono text-[#555555] break-all" x-text="inv.payment_reference || 'Pending'"></span>
                                </div>
                            </div>

                            <button
                                type="button"
                                x-show="['pending', 'overdue'].includes(inv.status) && Number(inv.amount || 0) >= 1000"
                                @click="$store.mmpayCollection.open({
                                    title: 'Pay Subscription Invoice',
                                    subtitle: inv.invoice_number,
                                    initiateUrl: `/restaurant/subscription-invoices/${inv.id}/mmqr`,
                                    onPaid: () => load(),
                                })"
                                class="w-full rounded-xl bg-[#DE3163] hover:bg-[#c22553] px-3 py-2 text-xs font-bold text-white transition-colors"
                            >
                                Pay with MMQR
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        {{-- Confirmation Modal for Subscription Request --}}
        <x-restaurant-modal
            show="confirmModalOpen"
            title="Confirm Subscription & Pay with MMQR"
            description="Review your plan terms and continue to instant MMQR payment."
            max-width="lg"
            close-action="closeSubscribeModal()"
        >
            <div x-show="selectedPlan" class="space-y-5">
                {{-- Selected Plan Summary --}}
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-display font-bold text-lg text-[#171717]" x-text="selectedPlan?.name"></h3>
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase"
                                    :class="selectedPlan?.is_lifetime ? 'bg-[#171717] text-[#FFD900]' : 'bg-[#FFFBE6] text-[#171717] border border-[#FFD900]'"
                                    x-text="selectedPlan?.is_lifetime ? 'Lifetime' : formatCycleBadge(selectedPlan?.billing_cycle)"
                                ></span>
                            </div>
                            <p class="text-xs text-[#777777] mt-0.5" x-text="formatCommission(selectedPlan?.commission_rate) + ' commission • ' + (selectedPlan?.max_branches ?? 0) + ' branches • ' + (selectedPlan?.max_menu_items ?? 'Unlimited') + ' menu items'"></p>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-display font-bold text-xl text-[#171717]" x-text="formatMoney(selectedPlan?.price)"></div>
                            <div class="text-[11px] text-[#777777]" x-text="formatCycleSuffix(selectedPlan?.billing_cycle, selectedPlan?.is_lifetime)"></div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-[#FFFBE6] border border-[#FFD900]/70 px-3.5 py-2.5 text-xs text-[#171717] leading-relaxed">
                        <template x-if="active && !hasLifetimePlan">
                            <span>
                                <strong>Automatic Stacking:</strong> Once your MMQR payment is confirmed, this plan will automatically start on
                                <strong x-text="formatDateTime(latestStackEndDate)"></strong> right after your current coverage ends.
                            </span>
                        </template>
                        <template x-if="!active">
                            <span>
                                An invoice will be issued immediately and an MMQR code will open for instant payment. Your plan activates automatically once payment is confirmed.
                            </span>
                        </template>
                    </div>
                </div>

                {{-- MMQR-Only Payment Notice --}}
                <div class="space-y-2">
                    <div class="rounded-2xl border border-[#DE3163]/30 bg-[#FFF5F7] px-4 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#DE3163]">Payment Method</div>
                            <div class="text-sm font-bold text-[#171717] mt-0.5">MMQR (MyanMyanPay)</div>
                            <div class="text-[11px] text-[#555555] mt-0.5">Instant QR payment in MMK. No manual admin verification required.</div>
                        </div>
                        <span class="rounded-full bg-[#DE3163] px-2.5 py-1 text-[11px] font-bold text-white shrink-0">MMQR Only</span>
                    </div>
                    <p x-show="modalFieldErrors.payment_method" x-cloak class="text-xs font-bold text-[#D9382F]" x-text="modalFieldErrors.payment_method"></p>
                    <p x-show="modalFieldErrors.subscription_plan_id" x-cloak class="text-xs font-bold text-[#D9382F]" x-text="modalFieldErrors.subscription_plan_id"></p>
                </div>

                {{-- Modal Error Alert --}}
                <div
                    x-show="modalError"
                    x-cloak
                    role="alert"
                    class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]"
                    x-text="modalError"
                ></div>
            </div>

            <x-slot:footer>
                <button
                    type="button"
                    @click="closeSubscribeModal()"
                    :disabled="submitting"
                    class="w-full sm:w-auto rounded-xl bg-white border border-[#ECE8DE] hover:border-[#171717] px-4 py-2.5 text-xs font-bold text-[#171717] transition-colors disabled:opacity-50"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="submitSubscriptionRequest()"
                    :disabled="submitting || !selectedPlan"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-[#171717] hover:bg-[#2A2A2A] px-5 py-2.5 text-xs font-extrabold text-[#FFD900] transition-colors disabled:opacity-50"
                >
                    <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Preparing MMQR...' : 'Confirm & Pay with MMQR'"></span>
                </button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantSubscriptions = function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            };
            const detailUrlTemplate = @js(route('restaurant.pages.subscriptions.show', ['subscription' => '__ID__']));

            return {
                loading: false,
                loadedOnce: false,
                error: '',
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,

                active: null,
                scheduledSubscription: null,
                scheduledSubscriptions: [],
                eligibility: {
                    marketplace_eligible: false,
                    failure_reason: null,
                    remaining_days: null,
                    delivery_radius_km: 0,
                    can_create_promotions: false,
                    can_view_advanced_reports: false,
                },
                subscriptions: [],
                plans: [],
                invoices: [],

                planCycleFilter: 'all',
                recordsTab: 'history',
                historyFilter: 'all',
                invoiceFilter: 'all',

                confirmModalOpen: false,
                selectedPlan: null,
                paymentMethod: 'mmqr',
                submitting: false,
                modalError: '',
                modalFieldErrors: {},

                init() {
                    this.load();
                },

                async load() {
                    this.loading = true;
                    this.error = '';

                    try {
                        const [subRes, planRes, invRes] = await Promise.all([
                            window.axios.get(@js(route('restaurant.subscriptions.index')), { headers }),
                            window.axios.get(@js(route('restaurant.subscription-plans.index')), { headers }),
                            window.axios.get(@js(route('restaurant.subscription-invoices.index')), { headers }),
                        ]);

                        this.subscriptions = subRes.data?.data || [];
                        this.active = subRes.data?.active_subscription || null;
                        this.scheduledSubscription = subRes.data?.scheduled_subscription || null;
                        this.scheduledSubscriptions = subRes.data?.scheduled_subscriptions || [];
                        this.eligibility = {
                            marketplace_eligible: Boolean(subRes.data?.eligibility?.marketplace_eligible),
                            failure_reason: subRes.data?.eligibility?.failure_reason ?? null,
                            remaining_days: subRes.data?.eligibility?.remaining_days ?? null,
                            delivery_radius_km: subRes.data?.eligibility?.delivery_radius_km ?? 0,
                            can_create_promotions: Boolean(subRes.data?.eligibility?.can_create_promotions),
                            can_view_advanced_reports: Boolean(subRes.data?.eligibility?.can_view_advanced_reports),
                        };
                        this.plans = planRes.data?.data || [];
                        this.invoices = invRes.data?.data || [];
                        this.loadedOnce = true;
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load subscription data. Please try again.';
                    } finally {
                        this.loading = false;
                    }
                },

                get scheduledIds() {
                    return new Set((this.scheduledSubscriptions || []).map((s) => s.id));
                },

                get pendingCount() {
                    return this.subscriptions.filter((s) => s.status === 'pending').length;
                },

                get hasLifetimePlan() {
                    if (this.active && this.isLifetime(this.active)) {
                        return true;
                    }
                    return this.scheduledSubscriptions.some((s) => this.isLifetime(s));
                },

                get latestStackEndDate() {
                    const candidates = [];
                    if (this.active?.ends_at) {
                        candidates.push(this.active.ends_at);
                    }
                    for (const sub of this.scheduledSubscriptions) {
                        if (sub?.ends_at) {
                            candidates.push(sub.ends_at);
                        }
                    }
                    if (candidates.length === 0) {
                        return null;
                    }
                    return candidates.sort((a, b) => new Date(b) - new Date(a))[0];
                },

                get availableCycleFilters() {
                    const monthly = this.plans.filter((p) => !p.is_lifetime && p.billing_cycle === 'monthly').length;
                    const yearly = this.plans.filter((p) => !p.is_lifetime && p.billing_cycle === 'yearly').length;
                    const lifetime = this.plans.filter((p) => Boolean(p.is_lifetime)).length;

                    const filters = [{ value: 'all', label: 'All Plans', count: this.plans.length }];
                    if (monthly > 0) filters.push({ value: 'monthly', label: 'Monthly', count: monthly });
                    if (yearly > 0) filters.push({ value: 'yearly', label: 'Yearly', count: yearly });
                    if (lifetime > 0) filters.push({ value: 'lifetime', label: 'Lifetime', count: lifetime });
                    return filters;
                },

                get filteredPlans() {
                    if (this.planCycleFilter === 'all') {
                        return this.plans;
                    }
                    if (this.planCycleFilter === 'lifetime') {
                        return this.plans.filter((p) => Boolean(p.is_lifetime));
                    }
                    return this.plans.filter((p) => !p.is_lifetime && p.billing_cycle === this.planCycleFilter);
                },

                get historyFilters() {
                    const counts = { all: this.subscriptions.length, active: 0, scheduled: 0, pending: 0, expired: 0, other: 0 };
                    for (const sub of this.subscriptions) {
                        const st = this.effectiveStatus(sub);
                        if (st in counts) {
                            counts[st]++;
                        } else {
                            counts.other++;
                        }
                    }
                    return [
                        { value: 'all', label: 'All', count: counts.all },
                        { value: 'active', label: 'Active', count: counts.active },
                        { value: 'scheduled', label: 'Scheduled', count: counts.scheduled },
                        { value: 'pending', label: 'Pending', count: counts.pending },
                        { value: 'expired', label: 'Expired', count: counts.expired },
                        ...(counts.other > 0 ? [{ value: 'other', label: 'Cancelled / Suspended', count: counts.other }] : []),
                    ];
                },

                get filteredHistory() {
                    if (this.historyFilter === 'all') {
                        return this.subscriptions;
                    }
                    if (this.historyFilter === 'other') {
                        return this.subscriptions.filter((s) => !['active', 'scheduled', 'pending', 'expired'].includes(this.effectiveStatus(s)));
                    }
                    return this.subscriptions.filter((s) => this.effectiveStatus(s) === this.historyFilter);
                },

                get invoiceFilters() {
                    const counts = { all: this.invoices.length, pending: 0, paid: 0, overdue: 0, void: 0 };
                    for (const inv of this.invoices) {
                        const st = (inv.status || '').toLowerCase();
                        if (st in counts) counts[st]++;
                    }
                    return [
                        { value: 'all', label: 'All', count: counts.all },
                        { value: 'pending', label: 'Pending', count: counts.pending },
                        { value: 'paid', label: 'Paid', count: counts.paid },
                        ...(counts.overdue > 0 ? [{ value: 'overdue', label: 'Overdue', count: counts.overdue }] : []),
                        ...(counts.void > 0 ? [{ value: 'void', label: 'Void', count: counts.void }] : []),
                    ];
                },

                get filteredInvoices() {
                    if (this.invoiceFilter === 'all') {
                        return this.invoices;
                    }
                    return this.invoices.filter((inv) => (inv.status || '').toLowerCase() === this.invoiceFilter);
                },

                isLifetime(sub) {
                    return Boolean(sub?.plan?.is_lifetime) && (sub?.ends_at === null || sub?.ends_at === undefined);
                },

                isCurrentPlan(planId) {
                    return this.active !== null && Number(this.active.subscription_plan_id) === Number(planId);
                },

                isQueuedPlan(planId) {
                    return this.scheduledSubscriptions.some((s) => Number(s.subscription_plan_id) === Number(planId));
                },

                effectiveStatus(sub) {
                    if (!sub) return 'unknown';
                    if (this.scheduledIds.has(sub.id)) {
                        return 'scheduled';
                    }
                    if (sub.status === 'active' && sub.starts_at && new Date(sub.starts_at) > new Date()) {
                        return 'scheduled';
                    }
                    if (sub.status === 'active' && sub.ends_at && new Date(sub.ends_at) <= new Date()) {
                        return 'expired';
                    }
                    return sub.status || 'pending';
                },

                openSubscribeModal(plan) {
                    this.selectedPlan = plan;
                    this.modalError = '';
                    this.modalFieldErrors = {};
                    this.paymentMethod = 'mmqr';
                    this.confirmModalOpen = true;
                },

                closeSubscribeModal() {
                    if (this.submitting) return;
                    this.confirmModalOpen = false;
                    this.modalError = '';
                    this.modalFieldErrors = {};
                },

                async submitSubscriptionRequest() {
                    if (!this.selectedPlan || this.submitting) return;

                    this.submitting = true;
                    this.modalError = '';
                    this.modalFieldErrors = {};

                    try {
                        const res = await window.axios.post(
                            @js(route('restaurant.subscriptions.store')),
                            {
                                subscription_plan_id: this.selectedPlan.id,
                                payment_method: 'mmqr',
                            },
                            { headers }
                        );

                        const invoice = res.data?.invoice || null;
                        const invoiceNumber = invoice?.invoice_number;
                        const planName = this.selectedPlan.name;

                        this.confirmModalOpen = false;
                        this.selectedPlan = null;
                        this.recordsTab = 'invoices';

                        await this.load();

                        if (invoice?.id && Number(invoice.amount || 0) >= 1000 && window.Alpine?.store('mmpayCollection')) {
                            window.Alpine.store('mmpayCollection').open({
                                title: 'Pay Subscription Invoice',
                                subtitle: invoiceNumber || `Invoice #${invoice.id}`,
                                initiateUrl: `/restaurant/subscription-invoices/${invoice.id}/mmqr`,
                                onPaid: () => this.load(),
                            });
                        } else {
                            this.showToast(
                                'success',
                                invoiceNumber
                                    ? `Subscription request for ${planName} submitted (${invoiceNumber}).`
                                    : `Subscription request for ${planName} submitted.`
                            );
                        }
                    } catch (err) {
                        const data = err?.response?.data;
                        const fieldErrors = data?.errors || {};
                        this.modalFieldErrors = {
                            subscription_plan_id: fieldErrors.subscription_plan_id?.[0] || '',
                            payment_method: fieldErrors.payment_method?.[0] || '',
                        };
                        this.modalError = data?.message || 'Could not submit subscription request. Please check your selection and try again.';
                    } finally {
                        this.submitting = false;
                    }
                },

                showToast(type, message) {
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toast = { show: true, type, message };
                    this.toastTimer = setTimeout(() => {
                        this.toast.show = false;
                    }, 5000);
                },

                subscriptionDetailUrl(id) {
                    return detailUrlTemplate.replace('__ID__', encodeURIComponent(id));
                },

                formatMoney(amount) {
                    const num = Number(amount || 0);
                    return num.toLocaleString() + ' MMK';
                },

                formatCommission(rate) {
                    if (rate === null || rate === undefined || rate === '') return '—';
                    return Number(rate).toFixed(2).replace(/\.00$/, '') + '%';
                },

                formatCycle(cycle, isLifetime) {
                    if (isLifetime || cycle === 'lifetime') return 'Lifetime';
                    if (cycle === 'yearly') return 'Yearly';
                    return 'Monthly';
                },

                formatCycleBadge(cycle) {
                    if (cycle === 'yearly') return 'Yearly';
                    if (cycle === 'lifetime') return 'Lifetime';
                    return 'Monthly';
                },

                formatCycleSuffix(cycle, isLifetime) {
                    if (isLifetime || cycle === 'lifetime') return 'one-time';
                    if (cycle === 'yearly') return '/ year';
                    return '/ month';
                },

                formatPaymentMethod(method) {
                    if (!method) return 'Not specified';
                    const map = {
                        mmqr: 'MMQR (MyanMyanPay)',
                        kbzpay: 'KBZPay',
                        wavepay: 'WavePay',
                        ayapay: 'AYA Pay',
                        bank_transfer: 'Bank Transfer',
                    };
                    return map[String(method).toLowerCase()] || String(method).replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
                },

                formatDate(value) {
                    if (!value) return '—';
                    const d = new Date(value);
                    if (Number.isNaN(d.getTime())) return String(value);
                    return d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
                },

                formatDateTime(value) {
                    if (!value) return '—';
                    const d = new Date(value);
                    if (Number.isNaN(d.getTime())) return String(value);
                    return d.toLocaleString(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
                },

                formatStatusLabel(status) {
                    const s = String(status || 'unknown').replace(/_/g, ' ');
                    return s.charAt(0).toUpperCase() + s.slice(1);
                },

                statusBadgeClasses(status) {
                    const s = String(status || '').toLowerCase();
                    if (['active', 'paid', 'approved'].includes(s)) return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (s === 'scheduled') return 'bg-indigo-50 text-indigo-800 border-indigo-200';
                    if (s === 'pending') return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                    if (['suspended', 'cancelled', 'rejected', 'overdue'].includes(s)) return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]';
                },

                statusDotClasses(status) {
                    const s = String(status || '').toLowerCase();
                    if (['active', 'paid', 'approved'].includes(s)) return 'bg-emerald-500';
                    if (s === 'scheduled') return 'bg-indigo-500';
                    if (s === 'pending') return 'bg-[#FFC400]';
                    if (['suspended', 'cancelled', 'rejected', 'overdue'].includes(s)) return 'bg-[#FF665F]';
                    return 'bg-[#888888]';
                },
            };
        };
    </script>
    <x-mmpay-collection-modal />
</x-restaurant-layout>
