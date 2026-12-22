@php
    $user = auth()->user();
    $profile = $user?->restaurantProfile;
    $approvalStatus = $profile?->approval_status ?? 'pending';
    $profileId = $profile?->id;

    $ordersPageUrl = route('restaurant.pages.orders.index');
    $orderShowTemplate = route('restaurant.pages.orders.show', ['order' => '__ID__']);
    $menuPageUrl = route('restaurant.pages.menu.index');
    $menuCreateUrl = route('restaurant.pages.menu.create');
    $branchesPageUrl = route('restaurant.pages.branches.index');
    $subscriptionsPageUrl = route('restaurant.pages.subscriptions.index');
    $earningsPageUrl = route('restaurant.pages.earnings.index');
@endphp

<x-restaurant-layout title="Kitchen Dashboard — HuHu Partner" active-nav="dashboard">
    <div
        x-data="huhuRestaurantDashboard()"
        @beforeunload.window="cleanupRealtime()"
        class="space-y-6"
    >
        <x-restaurant-toast model="toast" />

        {{-- =========================================================
             HERO SECTION
        ========================================================== --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#FFF066] via-[#FFD900] to-[#F5B800] border-2 border-white/90 shadow-[0_7px_0_#D4A500,0_20px_40px_rgba(23,23,23,0.14)] p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-white/35 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-8 w-64 h-64 rounded-full bg-[#FF665F]/20 blur-2xl"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2.5 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full bg-[#171717] px-3.5 py-1 text-xs font-extrabold text-[#FFD900] shadow-sm">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F] animate-pulse" aria-hidden="true"></span>
                            <span>Restaurant Partner</span>
                        </span>
                        <x-restaurant-status-badge :status="$approvalStatus" :label="'Status: '.ucfirst($approvalStatus)" />
                    </div>

                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-[#171717] tracking-tight">
                        {{ $profile?->name ?? $user?->name ?? 'Kitchen Portal' }}
                    </h1>
                    <p class="text-sm sm:text-base text-[#171717]/80 font-medium leading-relaxed">
                        Manage incoming orders in real time, publish approved dishes, control branch availability, and monitor net earnings.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0 rounded-2xl bg-white/30 backdrop-blur-sm border border-white/50 p-2">
                    <a
                        href="{{ $ordersPageUrl }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-sm px-5 py-3 shadow-[0_4px_0_#000] active:translate-y-0.5 transition-all"
                    >
                        <span>Live Orders</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                        </svg>
                    </a>
                    <a
                        href="{{ $menuCreateUrl }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-white hover:bg-[#FFFDF8] text-[#171717] font-extrabold text-sm px-5 py-3 border border-white/90 shadow-[0_4px_0_rgba(23,23,23,0.12)] active:translate-y-0.5 transition-all"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        <span>Add Menu Item</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- =========================================================
             CONDITIONAL ALERTS
        ========================================================== --}}
        <div class="space-y-3">
            @if ($approvalStatus === 'pending')
                <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 sm:p-5 text-sm text-[#171717] flex items-start gap-3">
                    <svg class="w-5 h-5 shrink-0 text-[#171717] mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        <strong class="font-bold">Account Review Pending:</strong> Your restaurant profile is awaiting admin verification. You can prepare your subscription, accept the Content Policy, and set up menu items while approval is in progress.
                    </div>
                </div>
            @elseif ($approvalStatus === 'rejected')
                <div class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/50 p-4 sm:p-5 text-sm text-[#171717] flex items-start gap-3">
                    <svg class="w-5 h-5 shrink-0 text-[#FF665F] mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                    </svg>
                    <div>
                        <strong class="font-bold text-[#D9382F]">Profile Rejected:</strong> Your restaurant profile was rejected during review. Contact platform support for re-verification requirements.
                    </div>
                </div>
            @endif

            <div x-show="!loading && policyLoaded && !policyAccepted" x-cloak class="rounded-[24px] bg-gradient-to-r from-white to-[#FFFDF4] border border-[#FFD900] p-4 sm:p-5 shadow-[0_4px_0_rgba(255,217,0,0.35),0_10px_22px_rgba(23,23,23,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#FFF4B8] to-[#FFD900] border border-white text-[#171717] inline-flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div>
                        <div class="text-sm font-bold text-[#171717]">Merchant Content Policy Acceptance Required</div>
                        <p class="text-xs text-[#6B665D] mt-0.5">Accept the current marketplace food-only policy before submitting or publishing menu items.</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="policyModalOpen = true"
                    class="shrink-0 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-extrabold px-4 py-2.5 shadow-[0_3px_0_#000] active:translate-y-0.5 transition-all"
                >
                    Review &amp; Accept Policy
                </button>
            </div>

            <div x-show="!loading && !activeSubscription" x-cloak class="rounded-[24px] bg-gradient-to-r from-[#FFFBE6] to-[#FFFDF4] border border-[#FFD900] p-4 sm:p-5 text-sm text-[#171717] shadow-[0_4px_0_rgba(255,217,0,0.3),0_10px_22px_rgba(23,23,23,0.04)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <strong class="font-bold">No Active Subscription:</strong> Request and activate a plan to unlock branch creation and menu publishing quotas.
                </div>
                <a href="{{ $subscriptionsPageUrl }}" class="shrink-0 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-extrabold px-4 py-2.5 shadow-[0_3px_0_#000] active:translate-y-0.5 transition-all">
                    View Plans
                </a>
            </div>

            <div x-show="!loading && activeSubscription && menuQuotaReached" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm text-[#171717] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <strong class="font-bold text-[#D9382F]">Menu Quota Reached:</strong> You have used <span class="font-bold" x-text="countedMenuItems + ' / ' + maxMenuItems"></span> menu item slots allowed by your active subscription.
                </div>
                <a href="{{ $subscriptionsPageUrl }}" class="shrink-0 text-xs font-bold text-[#171717] underline">Manage Plan</a>
            </div>

            <div x-show="!loading && activeSubscription && !canCreateBranch" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs sm:text-sm text-[#171717] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <strong class="font-bold">Branch Quota Reached:</strong> Your active plan allows up to <span class="font-bold" x-text="maxBranches"></span> branch(es).
                </div>
                <a href="{{ $subscriptionsPageUrl }}" class="shrink-0 text-xs font-bold text-[#171717] underline">Upgrade Plan</a>
            </div>
        </div>

        {{-- Load Error --}}
        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
            <span x-text="loadError"></span>
            <button type="button" @click="loadAll()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- =========================================================
             4 LIVE KPI CARDS
        ========================================================== --}}
        <section aria-label="Kitchen Overview Metrics" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ $ordersPageUrl }}" class="group rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#FFF4B8] to-[#FFD900] border border-white text-[#171717] inline-flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
                        </svg>
                    </span>
                    <span x-show="!loading && activeOrdersCount > 0" x-cloak class="rounded-full bg-[#FFF2F1] border border-[#FF665F]/30 text-[#D9382F] text-[11px] font-extrabold px-2.5 py-0.5" x-text="activeOrdersCount + ' active'"></span>
                </div>
                <div class="mt-4 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loading" class="inline-block w-12 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="orders.length"></span>
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#7A746B] mt-1">Total Orders</div>
            </a>

            <a href="{{ $menuPageUrl }}" class="group rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#FFF4B8] to-[#FFD900] border border-white text-[#171717] inline-flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16M5 11a7 7 0 0114 0M6 15h12a2 2 0 01-2 2H8a2 2 0 01-2-2z"/>
                        </svg>
                    </span>
                    <span x-show="!loading" x-cloak class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" x-text="approvedMenuCount + ' approved'"></span>
                </div>
                <div class="mt-4 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loading" class="inline-block w-12 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="menuItems.length"></span>
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#7A746B] mt-1">Menu Items</div>
            </a>

            <a href="{{ $branchesPageUrl }}" class="group rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#FFF4B8] to-[#FFD900] border border-white text-[#171717] inline-flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span x-show="!loading" x-cloak class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" x-text="onlineBranchesCount + ' online'"></span>
                </div>
                <div class="mt-4 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loading" class="inline-block w-12 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="branches.length"></span>
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#7A746B] mt-1">Branches</div>
            </a>

            <a href="{{ $earningsPageUrl }}" class="group rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#171717] to-[#2B2925] text-[#FFD900] inline-flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span x-show="!loading" x-cloak class="text-[11px] font-semibold text-[#777777]" x-text="earnings.completed_orders + ' completed'"></span>
                </div>
                <div class="mt-4 font-display font-bold text-xl sm:text-2xl text-[#171717] truncate">
                    <span x-show="loading" class="inline-block w-24 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loading" x-cloak x-text="formatMoney(earnings.net_earnings)"></span>
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#7A746B] mt-1">Net Earnings</div>
            </a>
        </section>

        {{-- =========================================================
             MAIN 12-COLUMN GRID: RECENT ORDERS + READINESS CHECKLIST
        ========================================================== --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Recent Orders --}}
            <section class="lg:col-span-8 rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] space-y-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-display font-bold text-xl text-[#171717]">Recent Orders</h2>
                            <span x-show="realtimeActive" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
                                <span>Live</span>
                            </span>
                        </div>
                        <p class="text-xs text-[#777777] mt-0.5">Latest orders received across your restaurant branches.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="loadAll()" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Refresh</button>
                        <a href="{{ $ordersPageUrl }}" class="text-xs sm:text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2">
                            View All
                        </a>
                    </div>
                </div>

                <div x-show="loading" class="space-y-3 animate-pulse">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="h-16 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                    @endfor
                </div>

                <div x-show="!loading && orders.length === 0" x-cloak>
                    <x-restaurant-empty-state
                        title="No orders received yet"
                        description="Once your branches are approved and online with published menu items, incoming customer orders will appear here."
                    />
                </div>

                <div x-show="!loading && orders.length > 0" x-cloak class="space-y-3">
                    <template x-for="order in orders.slice(0, 6)" :key="order.id">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-all">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-sm sm:text-base text-[#171717]" x-text="order.order_number"></span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="statusPillClass(order.order_status)">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClass(order.order_status)" aria-hidden="true"></span>
                                        <span x-text="formatStatus(order.order_status)"></span>
                                    </span>
                                </div>
                                <p class="text-xs text-[#777777] mt-1 truncate">
                                    <span class="font-semibold text-[#171717]" x-text="order.recipient_name || 'Customer'"></span>
                                    <span class="mx-1">/</span>
                                    <span x-text="order.branch?.name || 'Branch'"></span>
                                    <span class="mx-1">/</span>
                                    <span x-text="(order.items?.length || 0) + ' item(s)'"></span>
                                    <span class="mx-1">/</span>
                                    <span x-text="formatDate(order.placed_at)"></span>
                                </p>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                <span class="font-display font-bold text-base text-[#171717]" x-text="formatMoney(order.total_amount)"></span>
                                <a :href="orderDetailUrl(order.id)" class="inline-flex items-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-3.5 py-2 transition-colors">
                                    <span>View Details</span>
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Right Column: Kitchen Readiness + Quick Actions --}}
            <aside class="lg:col-span-4 space-y-5">
                <section class="rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] space-y-4">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Kitchen Readiness</h2>
                        <p class="text-xs text-[#777777] mt-0.5">Requirements to publish menus and accept live orders.</p>
                    </div>

                    <ul class="space-y-2.5 text-sm">
                        <li class="flex items-center justify-between gap-3 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5">
                            <span class="font-semibold text-[#171717]">Restaurant Approved</span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold" :class="restaurantApproved ? 'text-emerald-700' : 'text-[#777777]'">
                                <svg x-show="restaurantApproved" class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <svg x-show="!restaurantApproved" class="w-4 h-4 text-[#FFC400]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="restaurantApproved ? 'Done' : 'Pending'"></span>
                            </span>
                        </li>

                        <li class="flex items-center justify-between gap-3 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5">
                            <span class="font-semibold text-[#171717]">Active Subscription</span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold" :class="activeSubscription ? 'text-emerald-700' : 'text-[#777777]'">
                                <svg x-show="activeSubscription" x-cloak class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <svg x-show="!activeSubscription" class="w-4 h-4 text-[#FFC400]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="activeSubscription ? 'Active' : 'Needed'"></span>
                            </span>
                        </li>

                        <li class="flex items-center justify-between gap-3 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5">
                            <span class="font-semibold text-[#171717]">Content Policy Accepted</span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold" :class="policyAccepted ? 'text-emerald-700' : 'text-[#777777]'">
                                <svg x-show="policyAccepted" x-cloak class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <svg x-show="!policyAccepted" class="w-4 h-4 text-[#FFC400]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="policyAccepted ? 'Accepted' : 'Required'"></span>
                            </span>
                        </li>

                        <li class="flex items-center justify-between gap-3 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5">
                            <span class="font-semibold text-[#171717]">Branch Online</span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold" :class="onlineBranchesCount > 0 ? 'text-emerald-700' : 'text-[#777777]'">
                                <svg x-show="onlineBranchesCount > 0" x-cloak class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <svg x-show="onlineBranchesCount === 0" class="w-4 h-4 text-[#FFC400]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="onlineBranchesCount > 0 ? (onlineBranchesCount + ' Online') : 'Offline'"></span>
                            </span>
                        </li>
                    </ul>
                </section>

                <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 space-y-3 shadow-[0_6px_0_rgba(255,217,0,0.22),0_16px_32px_rgba(23,23,23,0.16)]">
                    <div class="pointer-events-none absolute -top-12 -right-12 w-36 h-36 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
                    <h2 class="relative z-10 font-display font-bold text-lg text-[#FFD900]">Quick Actions</h2>
                    <div class="relative z-10 grid grid-cols-1 gap-2.5 text-sm font-semibold">
                        <a href="{{ $ordersPageUrl }}" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 border border-white/10 px-4 py-3 transition-all hover:translate-x-0.5">
                            <span>Manage Orders</span>
                            <svg class="w-4 h-4 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                        </a>
                        <a href="{{ $menuPageUrl }}" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 border border-white/10 px-4 py-3 transition-all hover:translate-x-0.5">
                            <span>Manage Menu</span>
                            <svg class="w-4 h-4 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                        </a>
                        <a href="{{ $branchesPageUrl }}" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 border border-white/10 px-4 py-3 transition-all hover:translate-x-0.5">
                            <span>Manage Branches</span>
                            <svg class="w-4 h-4 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                        </a>
                        <a href="{{ $earningsPageUrl }}" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 border border-white/10 px-4 py-3 transition-all hover:translate-x-0.5">
                            <span>View Earnings</span>
                            <svg class="w-4 h-4 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                        </a>
                    </div>
                </section>
            </aside>
        </div>

        {{-- =========================================================
             MERCHANT CONTENT POLICY READER MODAL
        ========================================================== --}}
        <x-restaurant-modal
            show="policyModalOpen"
            title="Merchant Content Policy"
            description="Review and accept the current marketplace policy to submit and publish menu items."
            max-width="2xl"
        >
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2 text-xs text-[#777777]">
                    <span class="font-bold text-[#171717]" x-text="policy?.title || 'Merchant Content Policy'"></span>
                    <span x-show="policy?.version" class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] font-bold px-2.5 py-0.5" x-text="'Version ' + policy?.version"></span>
                </div>

                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-sm text-[#171717]/85 leading-relaxed whitespace-pre-line max-h-72 overflow-y-auto" x-text="policy?.content || 'Policy details unavailable.'"></div>

                <div x-show="policyError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="policyError"></div>
            </div>

            <x-slot:footer>
                <button
                    type="button"
                    @click="policyModalOpen = false"
                    class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] font-bold text-sm px-5 py-2.5 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="acceptingPolicy || policyAccepted"
                    @click="acceptPolicy()"
                    class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5 transition-colors"
                    x-text="acceptingPolicy ? 'Accepting...' : (policyAccepted ? 'Already Accepted' : 'Accept Policy')"
                ></button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantDashboard = function () {
            const headers = { Accept: 'application/json' };
            const orderDetailTemplate = @js($orderShowTemplate);
            const profileId = @js($profileId);

            return {
                loading: true,
                loadError: '',
                restaurantApproved: @js($approvalStatus === 'approved'),

                orders: [],
                menuItems: [],
                branches: [],
                canCreateBranch: true,
                maxBranches: 0,
                activeSubscription: null,
                earnings: { completed_orders: 0, gross_sales: 0, platform_commission: 0, net_earnings: 0 },

                policyLoaded: false,
                policy: null,
                policyAccepted: false,
                policyModalOpen: false,
                acceptingPolicy: false,
                policyError: '',

                realtimeActive: false,
                unsubscribeRealtime: null,
                toast: { show: false, type: 'success', message: '' },

                init() {
                    this.loadAll();
                    this.setupRealtime();
                },

                setupRealtime() {
                    if (profileId && window.apexRealtime && typeof window.apexRealtime.subscribeRestaurant === 'function') {
                        this.unsubscribeRealtime = window.apexRealtime.subscribeRestaurant(profileId, {
                            onOrderPlaced: () => {
                                this.loadOrdersOnly();
                                this.notify('success', 'A new order was received.');
                            },
                            onOrderStatusUpdated: () => this.loadOrdersOnly(),
                            onDeliveryPartnerAssigned: () => this.loadOrdersOnly(),
                        });
                        this.realtimeActive = Boolean(window.Echo);
                    }
                },

                cleanupRealtime() {
                    if (typeof this.unsubscribeRealtime === 'function') {
                        this.unsubscribeRealtime();
                        this.unsubscribeRealtime = null;
                    }
                },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => {
                        if (this.toast.message === message) this.toast.show = false;
                    }, 4000);
                },

                get activeOrdersCount() {
                    return this.orders.filter((o) => ['pending', 'accepted', 'preparing', 'ready_for_pickup', 'picked_up', 'on_the_way'].includes(o.order_status)).length;
                },

                get approvedMenuCount() {
                    return this.menuItems.filter((i) => i.moderation_status === 'approved').length;
                },

                get countedMenuItems() {
                    return this.menuItems.filter((i) => ['pending', 'approved'].includes(i.moderation_status)).length;
                },

                get maxMenuItems() {
                    return Number(this.activeSubscription?.max_menu_items_snapshot || 0);
                },

                get menuQuotaReached() {
                    return this.maxMenuItems > 0 && this.countedMenuItems >= this.maxMenuItems;
                },

                get onlineBranchesCount() {
                    return this.branches.filter((b) => b.approval_status === 'approved' && b.operating_status === 'online').length;
                },

                orderDetailUrl(id) {
                    return orderDetailTemplate.replace('__ID__', encodeURIComponent(id));
                },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                formatStatus(s) {
                    return String(s || '').replace(/_/g, ' ');
                },

                formatDate(iso) {
                    if (!iso) return '';
                    try { return new Date(iso).toLocaleString(); } catch (e) { return iso; }
                },

                statusPillClass(status) {
                    if (['completed', 'delivered'].includes(status)) return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                },

                statusDotClass(status) {
                    if (['completed', 'delivered'].includes(status)) return 'bg-emerald-500';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FF665F]';
                    return 'bg-[#FFC400]';
                },

                async loadOrdersOnly() {
                    try {
                        const res = await window.axios.get(@js(route('restaurant.orders.index')), { headers });
                        this.orders = res.data?.data || [];
                    } catch (e) {}
                },

                async loadAll() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const [ordersRes, menuRes, branchesRes, earningsRes, subsRes, policyRes] = await Promise.allSettled([
                            window.axios.get(@js(route('restaurant.orders.index')), { headers }),
                            window.axios.get(@js(route('restaurant.menu-items.index')), { headers }),
                            window.axios.get(@js(route('restaurant.branches.index')), { headers }),
                            window.axios.get(@js(route('restaurant.earnings')), { headers }),
                            window.axios.get(@js(route('restaurant.subscriptions.index')), { headers }),
                            window.axios.get(@js(route('restaurant.content-policy.show')), { headers }),
                        ]);

                        if (ordersRes.status === 'fulfilled') this.orders = ordersRes.value.data?.data || [];
                        if (menuRes.status === 'fulfilled') this.menuItems = menuRes.value.data?.data || [];
                        if (branchesRes.status === 'fulfilled') {
                            this.branches = branchesRes.value.data?.data || [];
                            this.canCreateBranch = Boolean(branchesRes.value.data?.meta?.can_create_branch);
                            this.maxBranches = Number(branchesRes.value.data?.meta?.max_branches || 0);
                        }
                        if (earningsRes.status === 'fulfilled') {
                            this.earnings = earningsRes.value.data?.data || this.earnings;
                        }
                        if (subsRes.status === 'fulfilled') {
                            this.activeSubscription = subsRes.value.data?.active_subscription || null;
                        }
                        if (policyRes.status === 'fulfilled') {
                            this.policyLoaded = true;
                            this.policy = policyRes.value.data?.policy || null;
                            this.policyAccepted = Boolean(policyRes.value.data?.accepted);
                        } else {
                            this.policyLoaded = false;
                        }
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load dashboard metrics right now.';
                    } finally {
                        this.loading = false;
                    }
                },

                async acceptPolicy() {
                    this.acceptingPolicy = true;
                    this.policyError = '';
                    try {
                        await window.axios.post(@js(route('restaurant.content-policy.accept')), {}, { headers });
                        this.policyAccepted = true;
                        this.policyModalOpen = false;
                        this.notify('success', 'Merchant Content Policy accepted.');
                    } catch (err) {
                        this.policyError = err?.response?.data?.message || 'Could not accept policy.';
                    } finally {
                        this.acceptingPolicy = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
