<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-cookie-consent-meta />

        <title>{{ $title ?? 'HuHu Admin — Management Panel' }}</title>

        <!-- Fonts: Plus Jakarta Sans & Fredoka -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#171717] bg-[#FFFDF8] antialiased selection:bg-[#FFD900] selection:text-[#171717]">
        <div
            x-data="{
                sidebarOpen: false,
                sidebarCollapsed: localStorage.getItem('huhu_admin_sidebar_collapsed') === '1',
                openGroups: (() => {
                    try {
                        const saved = JSON.parse(localStorage.getItem('huhu_admin_open_groups') || 'null');
                        if (saved && typeof saved === 'object') return saved;
                    } catch (e) {}
                    return {
                        'Overview': true,
                        'Partners & Onboarding': true,
                        'Operations': true,
                        'Administration': true,
                    };
                })(),
                toggleSidebarCollapse() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    try { localStorage.setItem('huhu_admin_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0'); } catch (e) {}
                },
                toggleGroup(key) {
                    this.openGroups[key] = !this.openGroups[key];
                    try { localStorage.setItem('huhu_admin_open_groups', JSON.stringify(this.openGroups)); } catch (e) {}
                },
                ensureActiveGroup(key) {
                    this.openGroups[key] = true;
                }
            }"
            class="min-h-screen flex bg-[#FFFDF8]"
        >
            {{-- Mobile Sidebar Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-[#171717]/50 backdrop-blur-xs lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Admin Sidebar --}}
            <aside
                :class="[
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    sidebarCollapsed ? 'lg:w-[76px]' : 'lg:w-64'
                ]"
                class="fixed inset-y-0 left-0 z-50 h-screen w-64 bg-[#171717] text-white flex flex-col transition-all duration-200 ease-out lg:sticky lg:top-0 lg:shrink-0"
            >
                <div class="h-16 shrink-0 px-4 flex items-center justify-between border-b border-white/10">
                    <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin/dashboard') }}" class="inline-flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#FFD900] inline-flex items-center justify-center font-display font-bold text-base text-[#171717] shrink-0">H</span>
                        <div class="leading-tight truncate" x-show="!sidebarCollapsed || sidebarOpen" x-cloak>
                            <span class="font-display font-bold text-lg tracking-tight text-white">
                                Hu<span class="text-[#FFD900]">Hu</span>
                            </span>
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-white/55">Admin Panel</span>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="toggleSidebarCollapse()"
                        :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        :aria-label="sidebarCollapsed ? 'Expand admin sidebar' : 'Collapse admin sidebar'"
                        class="hidden lg:inline-flex p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors shrink-0"
                    >
                        <svg x-show="!sidebarCollapsed" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                        <svg x-show="sidebarCollapsed" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        aria-label="Close admin sidebar"
                        class="lg:hidden p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                @php
                    $adminUser = auth()->user();
                    $canAdmin = fn (string $permission): bool => $adminUser?->hasPermission($permission) ?? false;
                    $adminNavGroups = [
                        'Overview' => [
                            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'params' => [], 'tab' => null, 'pattern' => 'admin.dashboard', 'permission' => 'reports.view', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                            ['label' => 'Finance & Reports', 'route' => 'admin.dashboard', 'params' => ['tab' => 'finance'], 'tab' => 'finance', 'pattern' => 'admin.dashboard', 'permission' => 'reports.view', 'icon' => 'M9 17v-6m4 6V7m4 10v-4M4 20h16'],
                            ['label' => 'Tax Management', 'route' => 'admin.dashboard', 'params' => ['tab' => 'tax'], 'tab' => 'tax', 'pattern' => 'admin.dashboard', 'permission' => 'reports.view', 'icon' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z'],
                        ],
                        'Partners & Onboarding' => [
                            ['label' => 'Restaurants', 'route' => 'admin.restaurants.index', 'pattern' => 'admin.restaurants.*', 'permission' => 'restaurants.view', 'icon' => 'M4 11h16M5 11a7 7 0 0114 0M6 15h12a2 2 0 01-2 2H8a2 2 0 01-2-2z'],
                            ['label' => 'Branches', 'route' => 'admin.branches.index', 'pattern' => 'admin.branches.*', 'permission' => 'branches.view', 'icon' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 10h.01M15 10h.01'],
                            ['label' => 'Delivery Partners', 'route' => 'admin.delivery-partners.index', 'pattern' => 'admin.delivery-partners.*', 'permission' => 'delivery_partners.view', 'icon' => 'M3 16h1a2 2 0 104 0h6a2 2 0 104 0h1M5 16V7h9l3 4h2v5M14 7v4h5'],
                            ['label' => 'Subscriptions', 'route' => 'admin.subscriptions.index', 'pattern' => 'admin.subscriptions.*', 'permission' => 'subscriptions.view', 'icon' => 'M4 7h16v10H4zM4 10h16M8 15h4'],
                            ['label' => 'Business Growth', 'route' => 'admin.growth.analytics', 'pattern' => 'admin.growth.*', 'permission' => 'advertisements.view_reports', 'icon' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
                        ],
                        'Operations' => [
                            ['label' => 'Orders', 'route' => 'admin.orders.index', 'pattern' => 'admin.orders.*', 'permission' => 'orders.view', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                            ['label' => 'Live Deliveries', 'route' => 'admin.deliveries.monitor', 'pattern' => 'admin.deliveries.*', 'permission' => 'orders.track', 'icon' => 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 12a2 2 0 100-4 2 2 0 000 4z'],
                            ['label' => 'Menu Management', 'route' => 'admin.menu-items.index', 'pattern' => 'admin.menu-items.*', 'permission' => 'menu.moderate', 'icon' => 'M12 3v18M5 8h14M7 21h10M8 3h8l1 5H7z'],
                            ['label' => 'Refunds', 'route' => 'admin.refunds.index', 'pattern' => 'admin.refunds.*', 'permission' => 'payments.view', 'icon' => 'M3 10h18M7 15h4M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z'],
                            ['label' => 'Settlements', 'route' => 'admin.settlements.index', 'pattern' => 'admin.settlements.*', 'permission' => 'settlements.view', 'icon' => 'M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6'],
                            ['label' => 'Payout Accounts', 'route' => 'admin.payout-accounts.index', 'pattern' => 'admin.payout-accounts.*', 'permission' => 'settlements.view', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
                        ],
                        'Administration' => [
                            ['label' => 'Users', 'route' => 'admin.users.index', 'pattern' => 'admin.users.*', 'permission' => 'users.view', 'icon' => 'M17 20h5v-2a3 3 0 00-5.36-1.86M17 20H7m10 0v-2c0-.66-.13-1.3-.36-1.86M7 20H2v-2a3 3 0 015.36-1.86M7 20v-2c0-.66.13-1.3.36-1.86M15 7a3 3 0 11-6 0 3 3 0 016 0zM21 9a2 2 0 11-4 0 2 2 0 014 0zM7 9a2 2 0 11-4 0 2 2 0 014 0z'],
                            ['label' => 'Service Zones', 'route' => 'admin.service-zones.index', 'pattern' => 'admin.service-zones.*', 'permission' => 'service_zones.view', 'icon' => 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 12a2 2 0 100-4 2 2 0 000 4z'],
                            ['label' => 'Vouchers', 'route' => 'admin.vouchers.index', 'pattern' => 'admin.vouchers.*', 'permission' => 'vouchers.manage', 'icon' => 'M3 8a2 2 0 012-2h14a2 2 0 012 2v2a2 2 0 000 4v2a2 2 0 01-2 2H5a2 2 0 01-2-2v-2a2 2 0 000-4V8zM13 6v12'],
                            ['label' => 'Roles & Permissions', 'route' => 'admin.roles.index', 'pattern' => 'admin.roles.*', 'permission' => 'roles.manage', 'icon' => 'M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4zM9 12l2 2 4-4'],
                            ['label' => 'Audit Logs', 'route' => 'admin.audit-logs.index', 'pattern' => 'admin.audit-logs.*', 'permission' => 'audit_logs.view', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 12h6M9 16h4'],
                            ['label' => 'Site Settings', 'route' => 'admin.settings.index', 'pattern' => 'admin.settings.*', 'permission' => 'settings.manage', 'icon' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09a1.65 1.65 0 00-1-1.51 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09a1.65 1.65 0 001.51-1 1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z'],
                            ['label' => 'Public Pages', 'route' => 'admin.public-pages.index', 'pattern' => 'admin.public-pages.*', 'permission' => 'settings.manage', 'icon' => 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h5'],
                        ],
                    ];
                @endphp

                <nav aria-label="Admin Navigation" class="flex-1 min-h-0 px-3 py-5 space-y-4 overflow-y-auto">
                    @foreach ($adminNavGroups as $groupLabel => $groupItems)
                        @php
                            $visibleItems = collect($groupItems)->filter(
                                fn (array $item): bool => Route::has($item['route']) && $canAdmin($item['permission'])
                            );
                        @endphp

                        @if ($visibleItems->isNotEmpty())
                            @php
                                $groupHasActive = $visibleItems->contains(
                                    fn (array $item): bool => request()->routeIs($item['pattern'])
                                );
                            @endphp
                            <div class="space-y-1" @if ($groupHasActive) x-init="ensureActiveGroup(@js($groupLabel))" @endif>
                                <button
                                    type="button"
                                    x-show="!sidebarCollapsed || sidebarOpen"
                                    x-cloak
                                    @click="toggleGroup(@js($groupLabel))"
                                    :aria-expanded="Boolean(openGroups[@js($groupLabel)]).toString()"
                                    class="w-full flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg text-[10px] font-extrabold uppercase tracking-widest text-white/55 hover:text-white hover:bg-white/5 transition-colors"
                                >
                                    <span class="flex items-center gap-2 truncate">
                                        <span class="inline-flex h-4 w-4 items-center justify-center rounded border border-white/25 bg-white/5 font-mono text-[11px] font-bold leading-none text-[#FFD900]" x-text="openGroups[@js($groupLabel)] ? '−' : '+'"></span>
                                        <span class="truncate">{{ $groupLabel }}</span>
                                    </span>
                                </button>

                                <div x-show="sidebarCollapsed && !sidebarOpen" x-cloak class="mx-2 my-1 border-t border-white/10"></div>

                                <div x-show="sidebarCollapsed || openGroups[@js($groupLabel)]" class="space-y-1">
                                    @foreach ($visibleItems as $item)
                                        @php
                                            $itemTab = $item['tab'] ?? false;
                                            $currentTab = request()->query('tab');
                                            $isActive = request()->routeIs($item['pattern'])
                                                && ($itemTab === false || ($itemTab === null ? !in_array($currentTab, ['finance', 'tax'], true) : $currentTab === $itemTab));
                                        @endphp
                                        <a
                                            href="{{ route($item['route'], $item['params'] ?? []) }}"
                                            title="{{ $item['label'] }}"
                                            @if ($isActive) aria-current="page" @endif
                                            :class="sidebarCollapsed && !sidebarOpen ? 'justify-center px-2' : 'px-3.5'"
                                            class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-bold transition-colors {{ $isActive ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                        >
                                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                            </svg>
                                            <span x-show="!sidebarCollapsed || sidebarOpen" x-cloak class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <div class="pt-3 border-t border-white/10 space-y-1">
                        @if (Route::has('profile.edit'))
                            <a
                                href="{{ route('profile.edit') }}"
                                title="Profile"
                                @if (request()->routeIs('profile.*')) aria-current="page" @endif
                                :class="sidebarCollapsed && !sidebarOpen ? 'justify-center px-2' : 'px-3.5'"
                                class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-bold transition-colors {{ request()->routeIs('profile.*') ? 'bg-[#FFD900] text-[#171717]' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span x-show="!sidebarCollapsed || sidebarOpen" x-cloak>Profile</span>
                            </a>
                        @endif

                        <a
                            href="{{ Route::has('home') ? route('home') : url('/') }}"
                            title="View Public Site"
                            :class="sidebarCollapsed && !sidebarOpen ? 'justify-center px-2' : 'px-3.5'"
                            class="flex items-center gap-3 py-2.5 rounded-xl text-sm font-semibold text-white/70 hover:bg-white/10 hover:text-white transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            <span x-show="!sidebarCollapsed || sidebarOpen" x-cloak>View Public Site</span>
                        </a>
                    </div>
                </nav>

                {{-- Signed-in Admin Footer --}}
                @auth
                    <div class="shrink-0 p-3 border-t border-white/10 flex items-center justify-between gap-2" :class="sidebarCollapsed && !sidebarOpen ? 'justify-center' : ''">
                        <div class="min-w-0" x-show="!sidebarCollapsed || sidebarOpen" x-cloak>
                            <div class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-white/55 truncate">{{ auth()->user()->email }}</div>
                        </div>

                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    title="Logout"
                                    class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-[#FF665F] text-white text-xs font-bold transition-colors"
                                >
                                    <span x-show="!sidebarCollapsed || sidebarOpen" x-cloak>Logout</span>
                                    <svg x-show="sidebarCollapsed && !sidebarOpen" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                </button>
                            </form>
                        @endif
                    </div>
                @endauth
            </aside>

            {{-- Main Admin Area --}}
            <div class="flex-1 flex flex-col min-w-0">
                <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-[#ECE8DE] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            aria-label="Open admin sidebar"
                            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] hover:bg-[#FFFBE6] transition-colors"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        <button
                            type="button"
                            @click="toggleSidebarCollapse()"
                            :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                            :aria-label="sidebarCollapsed ? 'Expand admin sidebar' : 'Collapse admin sidebar'"
                            class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] hover:bg-[#FFFBE6] transition-colors shrink-0"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/>
                            </svg>
                        </button>

                        @isset($header)
                            <div class="min-w-0 truncate">
                                {{ $header }}
                            </div>
                        @else
                            <h1 class="font-display font-bold text-lg sm:text-xl text-[#171717] truncate">
                                {{ $title ?? 'Admin Dashboard' }}
                            </h1>
                        @endisset
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if (auth()->user()?->hasPermission('deliveries.assign') || auth()->user()?->hasPermission('orders.track'))
                            <x-order-sound-toggle />
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] shrink-0">
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                            <span>Admin</span>
                        </span>
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </main>
                <footer class="px-4 sm:px-6 lg:px-8 pb-6 pt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#777777]">
                    <span>&copy; {{ date('Y') }} HuHu Admin</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('cookie-policy') }}" class="hover:text-[#171717] underline underline-offset-2">Cookie Policy</a>
                        <button type="button" x-data @click="$store.cookieConsent.openSettings()" class="hover:text-[#171717] underline underline-offset-2 cursor-pointer">Cookie Settings</button>
                    </div>
                </footer>
            </div>
        </div>

        <div
            x-data
            x-show="$store.adminConfirm.open"
            x-cloak
            class="fixed inset-0 z-[100] flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="$store.adminConfirm.title"
            @keydown.escape.window="$store.adminConfirm.cancel()"
        >
            <div
                class="fixed inset-0 bg-[#171717]/50 backdrop-blur-xs"
                @click="$store.adminConfirm.cancel()"
                aria-hidden="true"
            ></div>

            <div
                x-show="$store.adminConfirm.open"
                x-transition.opacity
                x-effect="if ($store.adminConfirm.open) { $nextTick(() => $refs.confirmButton?.focus()) }"
                class="relative w-full max-w-md rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-huhu-card"
            >
                <h2 class="font-display font-bold text-xl text-[#171717]" x-text="$store.adminConfirm.title"></h2>
                <p class="mt-2 text-sm text-[#555555] leading-relaxed" x-text="$store.adminConfirm.message"></p>

                <div x-show="$store.adminConfirm.requireReason" x-cloak class="mt-4">
                    <label for="admin-confirm-reason" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5" x-text="$store.adminConfirm.reasonLabel"></label>
                    <textarea
                        id="admin-confirm-reason"
                        rows="3"
                        x-model="$store.adminConfirm.reason"
                        :placeholder="$store.adminConfirm.reasonPlaceholder"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm text-[#171717] focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
                    ></textarea>
                    <p x-show="$store.adminConfirm.reasonError" x-cloak class="mt-1 text-xs font-bold text-[#D92D20]" x-text="$store.adminConfirm.reasonError"></p>
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button
                        type="button"
                        @click="$store.adminConfirm.cancel()"
                        class="inline-flex items-center justify-center rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 transition-colors"
                        x-text="$store.adminConfirm.cancelLabel"
                    ></button>
                    <button
                        type="button"
                        x-ref="confirmButton"
                        @click="$store.adminConfirm.accept()"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-bold text-white focus:outline-none focus:ring-2 focus:ring-[#171717] focus:ring-offset-2 transition-colors"
                        :class="$store.adminConfirm.danger ? 'bg-[#D92D20] hover:bg-[#B42318]' : 'bg-[#171717] hover:bg-[#2a2a2a]'"
                        x-text="$store.adminConfirm.confirmLabel"
                    ></button>
                </div>
            </div>
        </div>

        @php
            $adminCanListenDispatch = auth()->user()?->hasPermission('deliveries.assign') || auth()->user()?->hasPermission('orders.track');
        @endphp
        <div
            x-data
            x-init="window.huhuOrderAlerts?.initAdmin({ enabled: @js((bool) $adminCanListenDispatch) })"
            class="hidden"
            aria-hidden="true"
        ></div>
        <x-cookie-consent />
    </body>
</html>
