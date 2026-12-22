@php
    $user = auth()->user();
    $can = fn (string $permission): bool => $user?->hasPermission($permission) ?? false;

    $pendingQueues = [
        ['label' => 'Restaurant applications', 'count' => 'summary?.pending?.restaurants ?? 0', 'url' => route('admin.restaurants.index', ['approval_status' => 'pending']), 'permission' => 'restaurants.view'],
        ['label' => 'Branch approvals', 'count' => 'summary?.pending?.branches ?? 0', 'url' => route('admin.branches.index', ['approval_status' => 'pending']), 'permission' => 'branches.view'],
        ['label' => 'Delivery partner verifications', 'count' => 'summary?.pending?.delivery_partners ?? 0', 'url' => route('admin.delivery-partners.index', ['verification_status' => 'pending']), 'permission' => 'delivery_partners.view'],
        ['label' => 'Subscription activations', 'count' => 'summary?.pending?.subscriptions ?? 0', 'url' => route('admin.subscriptions.index', ['status' => 'pending']), 'permission' => 'subscriptions.view'],
        ['label' => 'Menu items awaiting moderation', 'count' => 'summary?.pending?.menu_items ?? 0', 'url' => route('admin.menu-items.pending'), 'permission' => 'menu.moderate'],
        ['label' => 'Refunds needing action', 'count' => 'summary?.pending?.refunds ?? 0', 'url' => route('admin.refunds.index', ['status' => 'pending']), 'permission' => 'payments.view'],
        ['label' => 'Pending settlements', 'count' => 'summary?.pending?.settlements ?? 0', 'url' => route('admin.settlements.index', ['status' => 'pending']), 'permission' => 'settlements.view'],
        ['label' => 'Orders without a delivery partner', 'count' => 'summary?.pending?.orders_unassigned ?? 0', 'url' => route('admin.orders.index', ['order_status' => 'pending']), 'permission' => 'orders.view'],
    ];

    $pendingQueues = array_filter(
        $pendingQueues,
        fn (array $queue): bool => Route::has('admin.dashboard') && $can($queue['permission'])
    );

    $requestedTab = request()->query('tab', 'overview');
    $initialTab = in_array($requestedTab, ['overview', 'finance', 'tax'], true) ? $requestedTab : 'overview';
@endphp

<x-admin-layout title="Admin Dashboard — HuHu">
    <div
        x-data="{
            activeTab: @js($initialTab),
            selectTab(tab) {
                this.activeTab = tab;
                const url = new URL(window.location.href);
                if (tab === 'overview') url.searchParams.delete('tab');
                else url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url);
                if (tab === 'finance') window.dispatchEvent(new CustomEvent('admin-finance-activate'));
                if (tab === 'tax') window.dispatchEvent(new CustomEvent('admin-tax-activate'));
            }
        }"
        class="space-y-6"
    >
        {{-- Top Workspace Tab Switcher --}}
        <nav aria-label="Admin Dashboard Sections" class="inline-flex flex-wrap items-center gap-2 rounded-[22px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-2 shadow-[0_4px_0_rgba(232,224,204,0.85),0_10px_20px_rgba(23,23,23,0.05)]">
            <button
                type="button"
                @click="selectTab('overview')"
                :class="activeTab === 'overview' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'"
                class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all"
            >
                Overview
            </button>
            <button
                type="button"
                @click="selectTab('finance')"
                :class="activeTab === 'finance' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'"
                class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all"
            >
                Finance &amp; Reconciliation
            </button>
            <button
                type="button"
                @click="selectTab('tax')"
                :class="activeTab === 'tax' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'"
                class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all"
            >
                Tax Management
            </button>
        </nav>

    <div x-show="activeTab === 'overview'" x-data="adminDashboard(@js(['endpoint' => route('admin.dashboard')]))" class="space-y-8">
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900] animate-pulse"></span>
                        Platform Administration
                    </span>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">
                        Welcome, {{ $user?->name ?? 'Admin' }}
                    </h1>
                    <p class="text-sm text-white/75 max-w-xl">
                        Review partner onboarding, moderate menu items, manage service zones, and configure platform policies.
                    </p>
                    <p class="text-xs text-white/55" x-show="generatedAt" x-cloak>
                        Last updated: <span x-text="adminFormatDateTime(generatedAt)"></span>
                    </p>
                </div>

                <button
                    type="button"
                    @click="load()"
                    :disabled="loading"
                    class="inline-flex items-center justify-center gap-2 self-start md:self-center rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] px-5 py-3 text-sm font-extrabold text-[#171717] shadow-[0_4px_0_#C89F00] active:translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-[#171717] disabled:opacity-60 transition-all"
                >
                    <span x-text="loading ? 'Refreshing…' : 'Refresh summary'"></span>
                </button>
            </div>
        </section>

        <div
            x-show="error"
            x-cloak
            class="rounded-2xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            role="alert"
        >
            <p class="font-bold" x-text="error"></p>
            <button
                type="button"
                @click="load()"
                class="inline-flex items-center justify-center rounded-xl border border-red-300 bg-white px-3.5 py-2 text-xs font-bold text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2"
            >
                Retry
            </button>
        </div>

        <div x-show="loading" x-cloak class="space-y-4" aria-busy="true" aria-label="Loading dashboard summary">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <template x-for="index in 4" :key="index">
                    <div class="h-28 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
                </template>
            </div>
            <div class="h-64 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        <div x-show="!loading && !error && summary && isEmpty()" x-cloak class="rounded-2xl border border-[#FFD900] bg-[#FFFBE6] px-4 py-4 text-sm text-[#171717]">
            <p class="font-bold">No platform records yet</p>
            <p class="mt-1 text-xs text-[#555555]">Summary cards will update as users, restaurants, branches, and orders are created.</p>
        </div>

        <div x-show="!loading && !error && summary" x-cloak class="space-y-8">
            <section aria-labelledby="summary-heading" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="summary-heading" class="font-display font-bold text-xl text-[#171717]">Platform summary</h2>
                    <span class="text-xs font-semibold text-[#777777]">Live totals from the admin summary endpoint</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    @if ($can('users.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Users</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.users?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.users?.by_status?.active ?? 0"></span> active &middot;
                                <span x-text="summary.users?.by_status?.suspended ?? 0"></span> suspended
                            </div>
                            <a href="{{ route('admin.users.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Manage users</a>
                        </div>
                    @endif

                    @if ($can('restaurants.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Restaurants</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.restaurants?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.restaurants?.pending ?? 0"></span> pending &middot;
                                <span x-text="summary.restaurants?.approved ?? 0"></span> approved
                            </div>
                            <a href="{{ route('admin.restaurants.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Review restaurants</a>
                        </div>
                    @endif

                    @if ($can('branches.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Branches</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.branches?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.branches?.pending ?? 0"></span> pending &middot;
                                <span x-text="summary.branches?.online ?? 0"></span> online
                            </div>
                            <a href="{{ route('admin.branches.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Review branches</a>
                        </div>
                    @endif

                    @if ($can('delivery_partners.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Delivery partners</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.delivery_partners?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.delivery_partners?.pending ?? 0"></span> pending &middot;
                                <span x-text="summary.delivery_partners?.available ?? 0"></span> available
                            </div>
                            <a href="{{ route('admin.delivery-partners.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Review partners</a>
                        </div>
                    @endif

                    @if ($can('subscriptions.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Subscriptions</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.subscriptions?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.subscriptions?.active ?? 0"></span> active &middot;
                                <span x-text="summary.subscriptions?.pending ?? 0"></span> pending
                            </div>
                            <a href="{{ route('admin.subscriptions.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Manage subscriptions</a>
                        </div>
                    @endif

                    @if ($can('orders.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Orders</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.orders?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.orders?.by_status?.delivered ?? 0"></span> delivered &middot;
                                <span x-text="summary.orders?.by_status?.cancelled ?? 0"></span> cancelled
                            </div>
                            <a href="{{ route('admin.orders.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">View orders</a>
                        </div>
                    @endif

                    @if ($can('menu.moderate'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Menu items</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.menu_items?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.menu_items?.pending_moderation ?? 0"></span> pending moderation
                            </div>
                            <a href="{{ route('admin.menu-items.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Manage menu items</a>
                        </div>
                    @endif

                    @if ($can('settlements.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Settlements</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.settlements?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.settlements?.pending ?? 0"></span> pending &middot;
                                <span x-text="summary.settlements?.processed ?? 0"></span> processed
                            </div>
                            <a href="{{ route('admin.settlements.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Review settlements</a>
                        </div>
                    @endif

                    @if ($can('service_zones.view'))
                        <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Service zones</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.service_zones?.total ?? 0"></div>
                            <div class="mt-2 text-xs text-[#777777]">
                                <span x-text="summary.service_zones?.active ?? 0"></span> active zones &middot;
                                <span x-text="summary.service_zones?.active_fee_rules ?? 0"></span> active fee rules
                            </div>
                            <a href="{{ route('admin.service-zones.index') }}" class="mt-3 inline-flex text-xs font-bold text-[#171717] underline underline-offset-2 hover:text-[#B45309] focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded">Configure zones</a>
                        </div>
                    @endif
                </div>
            </section>

            <section aria-labelledby="pending-heading" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="pending-heading" class="font-display font-bold text-xl text-[#171717]">Pending work</h2>
                    <span class="text-xs font-semibold text-[#777777]">Jump straight to the relevant queue</span>
                </div>

                @if (count($pendingQueues) === 0)
                    <p class="rounded-2xl border border-[#ECE8DE] bg-white px-4 py-4 text-sm text-[#777777]">
                        Your admin role does not grant access to any pending queues.
                    </p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                        @foreach ($pendingQueues as $queue)
                            <a
                                href="{{ $queue['url'] }}"
                                class="group rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                            >
                                <div class="font-display font-bold text-3xl text-[#171717]" x-text="{{ $queue['count'] }}"></div>
                                <div class="mt-1 text-sm font-bold text-[#171717]">{{ $queue['label'] }}</div>
                                <div class="mt-2 text-xs font-bold text-[#777777] group-hover:text-[#171717]">Open queue &rarr;</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="shortcuts-heading" class="space-y-4">
                <h2 id="shortcuts-heading" class="font-display font-bold text-xl text-[#171717]">Management shortcuts</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @if ($can('menu.moderate'))
                        <a href="{{ route('admin.menu-items.index') }}" class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Menu management &amp; moderation</div>
                            <p class="mt-1 text-xs text-[#777777]">Browse all restaurant menus and approve, reject, or suspend items.</p>
                        </a>
                    @endif
                    @if ($can('service_zones.view'))
                        <a href="{{ route('admin.service-zones.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Service zones &amp; fee rules</div>
                            <p class="mt-1 text-xs text-[#777777]">Configure delivery boundaries and distance-based fee tiers.</p>
                        </a>
                    @endif
                    @if ($can('settings.manage'))
                        <a href="{{ route('admin.settings.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Site settings &amp; policies</div>
                            <p class="mt-1 text-xs text-[#777777]">Update site branding, contact details, and policy configuration.</p>
                        </a>
                    @endif
                    @if ($can('settings.manage'))
                        <a href="{{ route('admin.public-pages.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Public pages &amp; FAQs</div>
                            <p class="mt-1 text-xs text-[#777777]">Publish policy/CMS pages and manage their FAQs.</p>
                        </a>
                    @endif
                    @if ($can('roles.manage'))
                        <a href="{{ route('admin.roles.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Roles &amp; permissions</div>
                            <p class="mt-1 text-xs text-[#777777]">Manage RBAC permissions across platform modules.</p>
                        </a>
                    @endif
                    @if ($can('settlements.view'))
                        <a href="{{ route('admin.settlements.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Partner settlements</div>
                            <p class="mt-1 text-xs text-[#777777]">Process or cancel payout records for restaurants and delivery partners.</p>
                        </a>
                    @endif
                    @if ($can('audit_logs.view'))
                        <a href="{{ route('admin.audit-logs.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Audit logs</div>
                            <p class="mt-1 text-xs text-[#777777]">Inspect moderation decisions and administrative changes.</p>
                        </a>
                    @endif
                    @if ($can('vouchers.manage'))
                        <a href="{{ route('admin.vouchers.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">
                            <div class="font-display font-bold text-base text-[#171717]">Promotional vouchers</div>
                            <p class="mt-1 text-xs text-[#777777]">Create, edit, and deactivate promotional voucher codes.</p>
                        </a>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div x-show="activeTab === 'finance'" x-cloak>
        <x-admin.finance-panel :auto-load="$initialTab === 'finance'" />
    </div>

    <div x-show="activeTab === 'tax'" x-cloak>
        <x-admin.tax-panel :auto-load="$initialTab === 'tax'" />
    </div>
    </div>
</x-admin-layout>
