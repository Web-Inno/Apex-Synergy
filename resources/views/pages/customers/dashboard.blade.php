@php
    $user = auth()->user();
    $phoneVerified = $user?->phone_verified_at !== null;

    $restaurantsPageUrl = Route::has('customer.restaurants.index') ? route('customer.restaurants.index') : route('restaurants.index');
    $cartPageUrl = Route::has('customer.cart.index') ? route('customer.cart.index') : route('cart.show');
    $ordersPageUrl = Route::has('customer.orders.index') ? route('customer.orders.index') : route('orders.index');
    $addressesPageUrl = Route::has('customer.addresses.index') ? route('customer.addresses.index') : route('addresses.index');
    $favouritesPageUrl = Route::has('customer.favourites.index') ? route('customer.favourites.index') : route('favourites.index');
    $profilePageUrl = Route::has('customer.profile.show') ? route('customer.profile.show') : route('profile.edit');
@endphp

<x-customer-layout title="Customer Dashboard — HuHu" active-nav="dashboard">
    <div x-data="huhuCustomerDashboard()" class="space-y-8">
        {{-- =========================================================
             WELCOME HERO BANNER
        ========================================================== --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400] border-2 border-white shadow-huhu-soft p-6 sm:p-8 lg:p-10">
            <div class="pointer-events-none absolute -top-20 -right-20 w-64 h-64 rounded-full bg-white/30"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-[#171717] text-[#FFD900] px-3.5 py-1 text-xs font-bold shadow-sm mb-3">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        <span>Customer Portal</span>
                    </span>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight leading-tight">
                        Welcome back, {{ $user?->name ?? 'Guest' }}!
                    </h1>
                    <p class="mt-2 text-sm sm:text-base text-[#171717]/80 font-medium leading-relaxed">
                        Explore approved local kitchens, manage your saved addresses, and track live deliveries in real time.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a
                        href="{{ $restaurantsPageUrl }}"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all"
                    >
                        <span>Browse Restaurants</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a
                        href="#support"
                        @click="activeTab = 'support'; loadTickets()"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white hover:bg-[#FFFDF8] text-[#171717] font-bold text-sm px-5 py-3.5 border border-white/80 shadow-sm transition-all"
                    >
                        <span>Support Tickets</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- =========================================================
             ACCOUNT & PHONE VERIFICATION STATUS (FROM MAIN)
        ========================================================== --}}
        <section aria-label="Delivery Contact Phone Status" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Delivery Contact Phone</div>
                @if ($phoneVerified)
                    <div class="flex flex-wrap items-center gap-2 text-sm font-bold text-[#171717]">
                        <span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 text-xs font-bold">Verified</span>
                        <span>{{ $user->phone }}</span>
                    </div>
                @else
                    <div class="flex flex-wrap items-center gap-2 text-sm font-semibold text-[#171717]">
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

        {{-- =========================================================
             LIVE KPI SUMMARY & QUICK ACTIONS
        ========================================================== --}}
        <section aria-label="Account Overview" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ $ordersPageUrl }}" class="group rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm hover:shadow-huhu-soft transition-all">
                <div class="flex items-center justify-between">
                    <span class="w-10 h-10 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
                        </svg>
                    </span>
                    <span class="text-xs font-bold text-[#FF665F]" x-show="activeOrders.length > 0" x-cloak x-text="activeOrders.length + ' active'"></span>
                </div>
                <div class="mt-4 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loadingOverview" class="inline-block w-10 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loadingOverview" x-cloak x-text="orders.length"></span>
                </div>
                <div class="text-xs font-semibold text-[#777777] mt-0.5">My Orders</div>
            </a>

            <a href="{{ $cartPageUrl }}" class="group rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm hover:shadow-huhu-soft transition-all">
                <div class="flex items-center justify-between">
                    <span class="w-10 h-10 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17"/>
                        </svg>
                    </span>
                    <span class="text-xs font-bold text-[#171717]" x-show="cartSummary.subtotal > 0" x-cloak x-text="formatMoney(cartSummary.subtotal)"></span>
                </div>
                <div class="mt-4 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loadingOverview" class="inline-block w-10 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loadingOverview" x-cloak x-text="cartSummary.item_count"></span>
                </div>
                <div class="text-xs font-semibold text-[#777777] mt-0.5">Items in Cart</div>
            </a>

            <a href="{{ $favouritesPageUrl }}" class="group rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm hover:shadow-huhu-soft transition-all">
                <div class="flex items-center justify-between">
                    <span class="w-10 h-10 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#FF665F] inline-flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-4 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loadingOverview" class="inline-block w-10 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loadingOverview" x-cloak x-text="favourites.length"></span>
                </div>
                <div class="text-xs font-semibold text-[#777777] mt-0.5">Favourites</div>
            </a>

            <a href="{{ $addressesPageUrl }}" class="group rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-5 shadow-sm hover:shadow-huhu-soft transition-all">
                <div class="flex items-center justify-between">
                    <span class="w-10 h-10 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-4 font-display font-bold text-2xl sm:text-3xl text-[#171717]">
                    <span x-show="loadingOverview" class="inline-block w-10 h-7 rounded-lg bg-[#FFFBE6] animate-pulse"></span>
                    <span x-show="!loadingOverview" x-cloak x-text="addresses.length"></span>
                </div>
                <div class="text-xs font-semibold text-[#777777] mt-0.5">Saved Addresses</div>
            </a>
        </section>

        {{-- =========================================================
             HUB NAVIGATION TABS (Overview | Notifications | Support)
        ========================================================== --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-[#ECE8DE] pb-3">
            <button
                type="button"
                @click="activeTab = 'overview'"
                :class="activeTab === 'overview' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                class="rounded-full px-4 py-2 text-xs sm:text-sm font-bold transition-all"
            >
                Recent Activity
            </button>
            <button
                id="notifications"
                type="button"
                @click="activeTab = 'notifications'; loadNotifications()"
                :class="activeTab === 'notifications' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs sm:text-sm font-bold transition-all"
            >
                <span>Notifications</span>
                <span
                    x-show="unreadCount > 0"
                    x-cloak
                    class="rounded-full bg-[#FF665F] text-white text-[11px] font-extrabold px-2 py-0.5"
                    x-text="unreadCount"
                ></span>
            </button>
            <button
                id="support"
                type="button"
                @click="activeTab = 'support'; loadTickets()"
                :class="activeTab === 'support' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs sm:text-sm font-bold transition-all"
            >
                <span>Support Tickets</span>
                <span
                    x-show="tickets.length > 0"
                    x-cloak
                    class="rounded-full bg-[#FFD900] text-[#171717] text-[11px] font-extrabold px-2 py-0.5"
                    x-text="tickets.length"
                ></span>
            </button>
        </div>

        {{-- =========================================================
             TAB 1: RECENT ORDERS + QUICK SHORTCUTS
        ========================================================== --}}
        <div x-show="activeTab === 'overview'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm">
                <div class="flex items-center justify-between gap-4 mb-5">
                    <div>
                        <h2 class="font-display font-bold text-xl text-[#171717]">Recent Orders</h2>
                        <p class="text-xs text-[#777777] mt-0.5">Live status of your latest food deliveries.</p>
                    </div>
                    <a href="{{ $ordersPageUrl }}" class="text-xs sm:text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2">
                        View All &rarr;
                    </a>
                </div>

                <div x-show="overviewError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
                    <span x-text="overviewError"></span>
                    <button type="button" @click="loadOverview()" class="text-xs font-bold underline">Retry</button>
                </div>

                <div x-show="loadingOverview" class="space-y-3 animate-pulse">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="h-20 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                    @endfor
                </div>

                <div x-show="!loadingOverview && !overviewError && orders.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-8 text-center">
                    <p class="font-display font-bold text-lg text-[#171717]">No orders placed yet</p>
                    <p class="text-sm text-[#777777] mt-1">Browse approved local kitchens and place your first HuHu order!</p>
                    <a href="{{ $restaurantsPageUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-xs px-5 py-2.5">
                        Browse Restaurants &rarr;
                    </a>
                </div>

                <div x-show="!loadingOverview && !overviewError && orders.length > 0" x-cloak class="space-y-3">
                    <template x-for="order in orders.slice(0, 5)" :key="order.id">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-all">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display font-bold text-sm sm:text-base text-[#171717]" x-text="order.order_number"></span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="statusBadgeClass(order.order_status)" x-text="formatStatus(order.order_status)"></span>
                                </div>
                                <p class="text-xs text-[#777777] mt-1 truncate">
                                    <span class="font-semibold text-[#171717]" x-text="order.branch?.name || 'Restaurant Branch'"></span>
                                    &bull;
                                    <span x-text="(order.items?.length || 0) + ' item(s)'"></span>
                                    &bull;
                                    <span x-text="formatDate(order.placed_at)"></span>
                                </p>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                <span class="font-display font-bold text-base text-[#171717]" x-text="formatMoney(order.total_amount)"></span>
                                <a :href="orderDetailUrl(order.id)" class="inline-flex items-center gap-1 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-3.5 py-2 transition-colors">
                                    <span x-text="isActiveStatus(order.order_status) ? 'Track' : 'Details'"></span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Right Column: Default Address + Quick Links --}}
            <aside class="lg:col-span-4 space-y-5">
                <div class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-display font-bold text-lg text-[#171717]">Default Delivery Address</h3>
                        <a href="{{ $addressesPageUrl }}" class="text-xs font-bold text-[#FF665F] hover:underline">Manage</a>
                    </div>
                    <template x-if="defaultAddress">
                        <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900]/70 p-4 text-sm">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-[#171717] text-[#FFD900] text-[10px] font-bold px-2 py-0.5 uppercase" x-text="defaultAddress.label || 'Default'"></span>
                                <span class="font-bold text-[#171717]" x-text="defaultAddress.recipient_name"></span>
                            </div>
                            <p class="mt-2 text-xs text-[#171717]/80 leading-relaxed" x-text="defaultAddress.address_line"></p>
                            <p class="mt-1 text-xs text-[#777777]" x-text="[defaultAddress.township, defaultAddress.city, defaultAddress.contact_phone].filter(Boolean).join(' • ')"></p>
                        </div>
                    </template>
                    <template x-if="!loadingOverview && !defaultAddress">
                        <p class="text-xs text-[#777777]">No saved address yet. Add one for faster checkout.</p>
                    </template>
                </div>

                <div class="bg-[#171717] text-white rounded-[26px] p-6 space-y-3">
                    <h3 class="font-display font-bold text-lg text-[#FFD900]">Quick Account Shortcuts</h3>
                    <div class="grid grid-cols-1 gap-2 text-sm font-semibold">
                        <a href="{{ $restaurantsPageUrl }}" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 px-4 py-2.5 transition-colors">
                            <span>Browse Restaurants</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ $profilePageUrl }}" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 px-4 py-2.5 transition-colors">
                            <span>Profile &amp; Phone Verification</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ $favouritesPageUrl }}" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 px-4 py-2.5 transition-colors">
                            <span>Favourite Restaurants</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <button type="button" @click="activeTab = 'notifications'; loadNotifications()" class="flex items-center justify-between rounded-xl bg-white/10 hover:bg-white/15 px-4 py-2.5 transition-colors text-left">
                            <span>In-App Notifications</span>
                            <span class="rounded-full bg-[#FFD900] text-[#171717] text-xs font-extrabold px-2 py-0.5" x-text="unreadCount"></span>
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        {{-- =========================================================
             TAB 2: CUSTOMER NOTIFICATIONS (GET /notifications)
        ========================================================== --}}
        <section x-show="activeTab === 'notifications'" x-cloak class="bg-white rounded-[26px] border border-[#ECE8DE] p-6 sm:p-8 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#ECE8DE]">
                <div>
                    <h2 class="font-display font-bold text-2xl text-[#171717]">Notifications</h2>
                    <p class="text-xs sm:text-sm text-[#777777] mt-0.5">Order status updates and important account alerts.</p>
                </div>
                <button
                    type="button"
                    x-show="unreadCount > 0"
                    :disabled="markingAllRead"
                    @click="markAllNotificationsRead()"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] text-[#171717] font-bold text-xs px-4 py-2.5 transition-all disabled:opacity-60 self-start sm:self-auto"
                >
                    <span x-text="markingAllRead ? 'Marking...' : 'Mark All as Read'"></span>
                </button>
            </div>

            <div x-show="notificationsError" x-cloak role="alert" class="mt-5 rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between">
                <span x-text="notificationsError"></span>
                <button type="button" @click="loadNotifications()" class="text-xs font-bold underline">Retry</button>
            </div>

            <div x-show="loadingNotifications" class="mt-5 space-y-3 animate-pulse">
                @for ($i = 0; $i < 4; $i++)
                    <div class="h-16 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                @endfor
            </div>

            <div x-show="!loadingNotifications && !notificationsError && notifications.length === 0" x-cloak class="mt-6 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-10 text-center">
                <p class="font-display font-bold text-lg text-[#171717]">You're all caught up!</p>
                <p class="text-sm text-[#777777] mt-1">Order updates will appear here automatically.</p>
            </div>

            <div x-show="!loadingNotifications && notifications.length > 0" x-cloak class="mt-5 space-y-3">
                <template x-for="item in notifications" :key="item.id">
                    <div
                        :class="!item.read_at ? 'bg-[#FFFBE6]/70 border-[#FFD900]' : 'bg-[#FFFDF8] border-[#ECE8DE]'"
                        class="rounded-2xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-all"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span x-show="!item.read_at" class="w-2 h-2 rounded-full bg-[#FF665F] shrink-0"></span>
                                <h3 class="font-display font-bold text-sm sm:text-base text-[#171717]" x-text="item.data?.title || 'Order Update'"></h3>
                            </div>
                            <p class="text-xs sm:text-sm text-[#777777] mt-1" x-text="item.data?.message || ''"></p>
                            <div class="mt-1.5 text-[11px] font-semibold text-[#777777]" x-text="formatDate(item.created_at)"></div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <template x-if="item.data?.order_id">
                                <a :href="orderDetailUrl(item.data.order_id)" class="rounded-xl bg-[#171717] text-[#FFD900] text-xs font-bold px-3.5 py-2">
                                    View Order
                                </a>
                            </template>
                            <button
                                type="button"
                                x-show="!item.read_at"
                                @click="markNotificationRead(item)"
                                class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3 py-2"
                            >
                                Mark Read
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- =========================================================
             TAB 3: CUSTOMER SUPPORT TICKETS (/support-tickets)
        ========================================================== --}}
        <section x-show="activeTab === 'support'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Create New Ticket Form --}}
            <div class="lg:col-span-5 bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm">
                <h2 class="font-display font-bold text-xl text-[#171717]">Open a Support Ticket</h2>
                <p class="text-xs text-[#777777] mt-1">Need help with an order or delivery? Send a ticket directly to our team.</p>

                <div x-show="ticketSuccess" x-cloak role="status" class="mt-4 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-xs font-bold text-[#171717]" x-text="ticketSuccess"></div>
                <div x-show="ticketFormError" x-cloak role="alert" class="mt-4 rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#FF665F]" x-text="ticketFormError"></div>

                <form @submit.prevent="createTicket()" class="mt-5 space-y-4">
                    <div>
                        <label for="ticket-order" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Related Order (Optional)</label>
                        <select id="ticket-order" x-model="newTicket.order_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                            <option value="">General Inquiry (No specific order)</option>
                            <template x-for="order in orders" :key="order.id">
                                <option :value="order.id" x-text="order.order_number + ' — ' + (order.branch?.name || 'Order')"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label for="ticket-priority" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Priority</label>
                        <select id="ticket-priority" x-model="newTicket.priority" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                            <option value="low">Low</option>
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>

                    <div>
                        <label for="ticket-subject" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Subject</label>
                        <input id="ticket-subject" type="text" required maxlength="255" x-model="newTicket.subject" placeholder="e.g. Missing item in my delivery" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    </div>

                    <div>
                        <label for="ticket-description" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Description</label>
                        <textarea id="ticket-description" rows="4" required maxlength="2000" x-model="newTicket.description" placeholder="Describe the issue with as much detail as possible..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                    </div>

                    <button
                        type="submit"
                        :disabled="submittingTicket"
                        class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-60 text-[#FFD900] font-bold text-sm py-3.5 px-5 shadow-huhu-btn transition-all"
                        x-text="submittingTicket ? 'Submitting...' : 'Submit Ticket'"
                    ></button>
                </form>
            </div>

            {{-- Existing Tickets & Replies --}}
            <div class="lg:col-span-7 bg-white rounded-[26px] border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-xl text-[#171717]">My Support Tickets</h2>
                    <button type="button" @click="loadTickets()" class="text-xs font-bold text-[#777777] hover:text-[#171717]">Refresh</button>
                </div>

                <div x-show="ticketsError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717]" x-text="ticketsError"></div>
                <div x-show="loadingTickets" class="space-y-3 animate-pulse">
                    <div class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                    <div class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE]"></div>
                </div>

                <div x-show="!loadingTickets && !ticketsError && tickets.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-8 text-center">
                    <p class="font-display font-bold text-base text-[#171717]">No support tickets yet</p>
                    <p class="text-xs text-[#777777] mt-1">If you ever need assistance, create a ticket using the form on the left.</p>
                </div>

                <div x-show="!loadingTickets && tickets.length > 0" x-cloak class="space-y-4">
                    <template x-for="ticket in tickets" :key="ticket.id">
                        <article class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-5 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-display font-bold text-base text-[#171717]" x-text="ticket.subject"></h3>
                                    <p class="text-xs text-[#777777] mt-0.5" x-text="'Ticket #' + ticket.id + ' • ' + formatDate(ticket.created_at)"></p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] text-[11px] font-bold px-2.5 py-0.5 uppercase" x-text="ticket.priority"></span>
                                    <span class="rounded-full bg-[#171717] text-[#FFD900] text-[11px] font-bold px-2.5 py-0.5 capitalize" x-text="formatStatus(ticket.status)"></span>
                                </div>
                            </div>

                            <p class="text-sm text-[#171717]/85 leading-relaxed" x-text="ticket.description"></p>

                            {{-- Conversation Thread --}}
                            <div x-show="ticket.messages && ticket.messages.length > 0" class="pt-3 border-t border-[#ECE8DE] space-y-2">
                                <template x-for="msg in ticket.messages" :key="msg.id">
                                    <div class="rounded-xl bg-white border border-[#ECE8DE] px-3.5 py-2.5 text-xs">
                                        <div class="flex items-center justify-between gap-2 font-bold text-[#171717]">
                                            <span x-text="msg.sender?.name || 'Support'"></span>
                                            <span class="font-normal text-[#777777]" x-text="formatDate(msg.created_at)"></span>
                                        </div>
                                        <p class="mt-1 text-[#171717]/80" x-text="msg.message"></p>
                                    </div>
                                </template>
                            </div>

                            {{-- Reply Box --}}
                            <form x-show="ticket.status !== 'closed'" @submit.prevent="replyTicket(ticket)" class="pt-2 flex flex-col sm:flex-row gap-2">
                                <label :for="'reply-' + ticket.id" class="sr-only">Reply to ticket</label>
                                <input
                                    :id="'reply-' + ticket.id"
                                    type="text"
                                    x-model="replyDrafts[ticket.id]"
                                    placeholder="Write a reply..."
                                    maxlength="2000"
                                    class="flex-1 rounded-xl bg-white border border-[#E6E2D8] px-3.5 py-2 text-xs sm:text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                                />
                                <button
                                    type="submit"
                                    :disabled="replyingId === ticket.id || !(replyDrafts[ticket.id] || '').trim()"
                                    class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-xs px-4 py-2 transition-colors"
                                    x-text="replyingId === ticket.id ? 'Sending...' : 'Reply'"
                                ></button>
                            </form>
                        </article>
                    </template>
                </div>
            </div>
        </section>
    </div>

    <script>
        window.huhuCustomerDashboard = function () {
            const headers = { Accept: 'application/json' };
            const orderDetailTemplate = @js(Route::has('customer.orders.show') ? route('customer.orders.show', ['order' => '__ID__']) : route('orders.show', ['order' => '__ID__']));

            return {
                activeTab: window.location.hash === '#notifications'
                    ? 'notifications'
                    : (window.location.hash === '#support' ? 'support' : 'overview'),
                loadingOverview: true,
                overviewError: '',
                orders: [],
                favourites: [],
                addresses: [],
                cartSummary: { item_count: 0, subtotal: 0 },

                loadingNotifications: false,
                notificationsError: '',
                notifications: [],
                unreadCount: 0,
                markingAllRead: false,

                loadingTickets: false,
                ticketsError: '',
                tickets: [],
                newTicket: { order_id: '', priority: 'normal', subject: '', description: '' },
                submittingTicket: false,
                ticketSuccess: '',
                ticketFormError: '',
                replyDrafts: {},
                replyingId: null,

                init() {
                    this.loadOverview();
                    this.loadNotifications();
                    if (this.activeTab === 'support') {
                        this.loadTickets();
                    }
                },

                get activeOrders() {
                    return this.orders.filter((o) => this.isActiveStatus(o.order_status));
                },

                get defaultAddress() {
                    return this.addresses.find((a) => a.is_default) || this.addresses[0] || null;
                },

                isActiveStatus(status) {
                    return ['pending', 'accepted', 'preparing', 'ready_for_pickup', 'picked_up', 'on_the_way', 'delivered'].includes(status);
                },

                orderDetailUrl(id) {
                    return orderDetailTemplate.replace('__ID__', encodeURIComponent(id));
                },

                formatStatus(s) {
                    return String(s || '').replace(/_/g, ' ');
                },

                statusBadgeClass(status) {
                    if (status === 'completed') return 'bg-emerald-100 text-emerald-800';
                    if (['cancelled', 'rejected', 'failed'].includes(status)) return 'bg-[#FFF2F1] text-[#FF665F]';
                    return 'bg-[#FFFBE6] text-[#171717] border border-[#FFD900]';
                },

                formatMoney(amount) {
                    const num = Number(amount || 0);
                    return num.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                formatDate(iso) {
                    if (!iso) return '';
                    try {
                        return new Date(iso).toLocaleString();
                    } catch (e) {
                        return iso;
                    }
                },

                async loadOverview() {
                    this.loadingOverview = true;
                    this.overviewError = '';
                    try {
                        const [ordersRes, cartRes, favRes, addrRes] = await Promise.all([
                            window.axios.get(@js(route('orders.index')), { headers }),
                            window.axios.get(@js(route('cart.show')), { headers }),
                            window.axios.get(@js(route('favourites.index')), { headers }),
                            window.axios.get(@js(route('addresses.index')), { headers }),
                        ]);
                        this.orders = ordersRes.data?.data || [];
                        this.cartSummary = cartRes.data?.summary || { item_count: 0, subtotal: 0 };
                        this.favourites = favRes.data?.data || [];
                        this.addresses = addrRes.data?.data || [];
                    } catch (err) {
                        this.overviewError = err?.response?.data?.message || 'Unable to load your dashboard overview right now.';
                    } finally {
                        this.loadingOverview = false;
                    }
                },

                async loadNotifications() {
                    this.loadingNotifications = true;
                    this.notificationsError = '';
                    try {
                        const res = await window.axios.get(@js(route('notifications.index')), { headers });
                        this.notifications = res.data?.data || [];
                        this.unreadCount = Number(res.data?.meta?.unread_count || 0);
                    } catch (err) {
                        this.notificationsError = err?.response?.data?.message || 'Unable to load notifications.';
                    } finally {
                        this.loadingNotifications = false;
                    }
                },

                async markNotificationRead(item) {
                    try {
                        await window.axios.patch(`/notifications/${encodeURIComponent(item.id)}/read`, {}, { headers });
                        item.read_at = new Date().toISOString();
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                    } catch (err) {}
                },

                async markAllNotificationsRead() {
                    this.markingAllRead = true;
                    try {
                        await window.axios.post(@js(route('notifications.read-all')), {}, { headers });
                        const now = new Date().toISOString();
                        this.notifications = this.notifications.map((n) => ({ ...n, read_at: n.read_at || now }));
                        this.unreadCount = 0;
                    } catch (err) {
                    } finally {
                        this.markingAllRead = false;
                    }
                },

                async loadTickets() {
                    this.loadingTickets = true;
                    this.ticketsError = '';
                    try {
                        const res = await window.axios.get(@js(route('support-tickets.index')), { headers });
                        this.tickets = res.data?.data || [];
                    } catch (err) {
                        this.ticketsError = err?.response?.data?.message || 'Unable to load support tickets.';
                    } finally {
                        this.loadingTickets = false;
                    }
                },

                async createTicket() {
                    this.submittingTicket = true;
                    this.ticketSuccess = '';
                    this.ticketFormError = '';
                    try {
                        const payload = {
                            subject: this.newTicket.subject.trim(),
                            description: this.newTicket.description.trim(),
                            priority: this.newTicket.priority,
                        };
                        if (this.newTicket.order_id) {
                            payload.order_id = Number(this.newTicket.order_id);
                        }
                        await window.axios.post(@js(route('support-tickets.store')), payload, { headers });
                        this.newTicket = { order_id: '', priority: 'normal', subject: '', description: '' };
                        this.ticketSuccess = 'Support ticket submitted successfully.';
                        await this.loadTickets();
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.ticketFormError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Could not submit ticket.');
                    } finally {
                        this.submittingTicket = false;
                    }
                },

                async replyTicket(ticket) {
                    const message = (this.replyDrafts[ticket.id] || '').trim();
                    if (!message) return;
                    this.replyingId = ticket.id;
                    try {
                        const res = await window.axios.post(`/support-tickets/${ticket.id}/reply`, { message }, { headers });
                        if (!Array.isArray(ticket.messages)) ticket.messages = [];
                        ticket.messages.push({
                            ...(res.data?.data || {}),
                            sender: { name: @js($user?->name ?? 'You') },
                        });
                        this.replyDrafts[ticket.id] = '';
                    } catch (err) {
                        this.ticketsError = err?.response?.data?.message || 'Failed to send reply.';
                    } finally {
                        this.replyingId = null;
                    }
                },
            };
        };
    </script>
</x-customer-layout>
