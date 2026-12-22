@php
    $adminUser = auth()->user();
    $canAssign = $adminUser?->hasPermission('deliveries.assign') ?? false;
@endphp

<x-admin-layout title="Orders — HuHu Admin">
    <div
        x-data="adminOrders(@js([
            'endpoint' => route('admin.orders.index'),
            'filters' => ['q' => '', 'order_status' => ''],
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Orders</h2>
                <p class="mt-1 text-sm text-[#777777]">Monitor platform orders and automatic delivery dispatch status.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <form @submit.prevent="applyFilters()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label for="order-q" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Search</label>
                <input id="order-q" type="search" x-model="filters.q" placeholder="Order number, customer" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>
            <div>
                <label for="order-status" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Status</label>
                <select id="order-status" x-model="filters.order_status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="accepted">Accepted</option>
                    <option value="preparing">Preparing</option>
                    <option value="ready_for_pickup">Ready for Pickup</option>
                    <option value="on_the_way">On The Way</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="loading" class="rounded-xl bg-[#171717] px-4 py-2.5 text-sm font-bold text-white">Apply</button>
                <button type="button" @click="resetFilters()" :disabled="loading" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717]">Reset</button>
            </div>
        </form>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading orders…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Order</th>
                            <th class="px-4 py-3 font-bold">Branch</th>
                            <th class="px-4 py-3 font-bold">Customer</th>
                            <th class="px-4 py-3 font-bold">Total</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Delivery</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    <div class="font-bold text-[#171717]" x-text="item.order_number"></div>
                                    <div class="text-xs text-[#777777]" x-text="adminFormatDateTime(item.placed_at)"></div>
                                </td>
                                <td class="px-4 py-4 text-xs text-[#171717]" x-text="item.branch?.name || '—'"></td>
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="item.customer?.name || '—'"></td>
                                <td class="px-4 py-4 font-bold text-[#171717]" x-text="adminFormatMoney(item.total_amount)"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.order_status)" x-text="adminLabel(item.order_status)"></span>
                                </td>
                                <td class="px-4 py-4">
                                    <template x-if="item.delivery">
                                        <div class="space-y-1">
                                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="adminStatusClass(item.delivery.status)" x-text="adminLabel(item.delivery.status)"></span>
                                            <div class="text-[11px] font-mono text-[#777777]" x-text="item.delivery.tracking_token || ''"></div>
                                        </div>
                                    </template>
                                    <template x-if="!item.delivery">
                                        <span class="text-xs font-semibold text-[#777777]" x-text="['cancelled','rejected','failed','completed'].includes(item.order_status) ? 'No active delivery' : 'Auto-dispatching'"></span>
                                    </template>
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
