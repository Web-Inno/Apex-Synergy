@php
    $adminUser = auth()->user();
    $canAssign = $adminUser?->hasPermission('deliveries.assign') ?? false;
    $canCancel = $adminUser?->hasPermission('orders.cancel') ?? false;
    $statusTabs = [
        ['value' => '', 'label' => 'All'],
        ['value' => 'pending', 'label' => 'Pending'],
        ['value' => 'preparing', 'label' => 'Preparing'],
        ['value' => 'on_the_way', 'label' => 'On The Way'],
        ['value' => 'completed', 'label' => 'Completed'],
        ['value' => 'cancelled', 'label' => 'Cancelled'],
    ];
@endphp

<x-admin-layout title="Orders — HuHu Admin">
    <div
        x-data="adminOrders(@js([
            'endpoint' => route('admin.orders.index'),
            'bulkEndpoint' => $canCancel ? route('admin.orders.bulk') : '',
            'bulkSelection' => [
                'statusField' => 'order_status',
                'statuses' => ['pending', 'accepted', 'preparing', 'ready_for_pickup'],
                'excludeField' => 'payment_status',
                'excludeValues' => ['paid', 'partially_refunded'],
            ],
            'detailUrlTemplate' => route('admin.orders.show', ['order' => '__ID__']),
            'filters' => ['q' => '', 'order_status' => '', 'payment_status' => ''],
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Order Dispatch &amp; Payments
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Orders</h2>
                    <p class="mt-1.5 text-sm text-white/75">Monitor platform orders, payment state, and automatic delivery dispatch status.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 text-xs font-semibold text-white/80 rounded-2xl bg-white/5 border border-white/10 p-2.5 backdrop-blur-sm shrink-0">
                    <span x-show="loading && loaded" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-2.5 py-1 font-extrabold text-[#171717]">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-[#171717]"></span>
                        Updating…
                    </span>
                    <span class="px-1">Total: <span class="font-extrabold text-[#FFD900]" x-text="meta.total ?? 0"></span></span>
                    <a
                        :href="'{{ route('admin.orders.export') }}' + '?' + new URLSearchParams(Object.fromEntries(Object.entries(filters || {}).filter(([, v]) => v !== '' && v != null))).toString()"
                        class="admin-btn admin-btn-sm border border-emerald-400/40 bg-emerald-500/20 text-emerald-200 hover:bg-emerald-500/30"
                    >
                        Export Excel (.xlsx)
                    </a>
                </div>
            </div>
        </header>

        <section class="admin-filter-panel" aria-label="Order filters">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by order status">
                @foreach ($statusTabs as $tab)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(filters.order_status === @js($tab['value'])).toString()"
                        @click="filters.order_status = @js($tab['value']); applyFilters()"
                        :class="filters.order_status === @js($tab['value'])
                            ? 'border-[#171717] bg-[#171717] text-white'
                            : 'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717] hover:bg-[#FFFBE6]'"
                        class="admin-tab"
                    >
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <form @submit.prevent="applyFilters()" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-12">
                <div class="sm:col-span-2 xl:col-span-4">
                    <label for="order-q" class="admin-label">Search</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#777777]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                        </span>
                        <input id="order-q" type="search" x-model="filters.q" placeholder="Order number, customer, phone…" class="admin-input pl-10" />
                    </div>
                </div>
                <div class="xl:col-span-3">
                    <label for="order-status" class="admin-label">Order status</label>
                    <select id="order-status" x-model="filters.order_status" class="admin-select">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="accepted">Accepted</option>
                        <option value="preparing">Preparing</option>
                        <option value="ready_for_pickup">Ready for Pickup</option>
                        <option value="picked_up">Picked Up</option>
                        <option value="on_the_way">On The Way</option>
                        <option value="delivered">Delivered</option>
                        <option value="completed">Completed</option>
                        <option value="rejected">Rejected</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label for="order-payment" class="admin-label">Payment</label>
                    <select id="order-payment" x-model="filters.payment_status" class="admin-select">
                        <option value="">All payments</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="failed">Failed</option>
                        <option value="partially_refunded">Partially Refunded</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>
                <div class="xl:col-span-1">
                    <label for="order-per-page" class="admin-label">Rows</label>
                    <select id="order-per-page" x-model="perPage" @change="changePerPage()" class="admin-select">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
                <div class="flex items-end justify-end gap-2 xl:col-span-2">
                    <button type="submit" :disabled="loading" class="admin-btn admin-btn-primary">Apply</button>
                    <button type="button" @click="resetFilters()" :disabled="loading || !hasActiveFilters" class="admin-btn admin-btn-secondary">Reset</button>
                </div>
            </form>
        </section>

        <x-admin.feedback />

        @if ($canCancel)
            <x-admin.bulk-bar>
                <button type="button" x-show="hasEligibleSelection(['pending', 'accepted', 'preparing', 'ready_for_pickup'], 'order_status')" @click="runBulkAction('cancel', { label: 'Cancel Orders', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-[#D92D20] text-white hover:bg-[#B42318]">Cancel Orders</button>
            </x-admin.bulk-bar>
        @endif

        <div x-show="loading && !loaded" x-cloak class="admin-loading-state" aria-busy="true">Loading orders…</div>

        <div x-show="loaded && !loadError && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No orders found</p>
            <p class="admin-empty-text">Try adjusting your search keywords, order status, or payment filter.</p>
            <button
                type="button"
                x-show="hasActiveFilters"
                @click="resetFilters()"
                class="admin-btn admin-btn-sm admin-btn-primary mt-4"
            >
                Clear all filters
            </button>
        </div>

        <div x-show="loaded && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Platform orders and delivery status</caption>
                    <thead>
                        <tr>
                            @if ($canCancel)
                                <th scope="col" class="w-10">
                                    <input type="checkbox" :checked="allPageSelected()" @change="toggleSelectPage()" aria-label="Select this page" title="Select this page" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                </th>
                            @endif
                            <th scope="col">Order</th>
                            <th scope="col">Branch</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Delivery</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                @if ($canCancel)
                                    <td>
                                        <input
                                            type="checkbox"
                                            x-show="isBulkSelectable(item)"
                                            :checked="isSelected(item.id)"
                                            @change="toggleRow(item.id, item)"
                                            :aria-label="'Select order ' + (item.order_number || item.id)"
                                            class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]"
                                        />
                                    </td>
                                @endif
                                <td>
                                    <div class="font-mono text-xs font-bold text-[#171717]" x-text="item.order_number"></div>
                                    <div class="mt-0.5 text-xs text-[#777777]" x-text="adminFormatDateTime(item.placed_at)"></div>
                                </td>
                                <td>
                                    <div class="text-xs font-semibold text-[#171717]" x-text="item.branch?.name || '—'"></div>
                                    <div class="mt-0.5 text-xs text-[#777777]" x-text="item.branch?.restaurant_profile?.name || ''"></div>
                                </td>
                                <td>
                                    <div class="text-xs font-semibold text-[#171717]" x-text="item.customer?.name || '—'"></div>
                                    <div class="mt-0.5 text-xs text-[#777777]" x-text="item.customer?.phone || ''"></div>
                                </td>
                                <td>
                                    <div class="font-bold text-[#171717]" x-text="adminFormatMoney(item.total_amount)"></div>
                                    <div class="mt-0.5 text-[11px] text-[#777777]" x-text="item.payment_status ? adminLabel(item.payment_status) : ''"></div>
                                </td>
                                <td>
                                    <span class="admin-badge" :class="adminStatusClass(item.order_status)" x-text="adminLabel(item.order_status)"></span>
                                </td>
                                <td>
                                    <template x-if="item.delivery">
                                        <div class="space-y-1">
                                            <span class="admin-badge" :class="adminStatusClass(item.delivery.status)" x-text="adminLabel(item.delivery.status)"></span>
                                            <div class="font-mono text-[11px] text-[#777777]" x-text="item.delivery.tracking_token || ''"></div>
                                        </div>
                                    </template>
                                    <template x-if="!item.delivery">
                                        <span class="text-xs font-semibold text-[#777777]" x-text="['cancelled','rejected','failed','completed'].includes(item.order_status) ? 'No active delivery' : 'Auto-dispatching'"></span>
                                    </template>
                                </td>
                                <td>
                                    <div class="flex justify-end">
                                        <a :href="detailPageUrl(item)" class="admin-btn admin-btn-sm admin-btn-secondary">View</a>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="orders" />
    </div>
</x-admin-layout>
