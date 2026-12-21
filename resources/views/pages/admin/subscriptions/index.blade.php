@php
    $adminUser = auth()->user();
    $canManage = $adminUser?->hasPermission('subscriptions.manage') ?? false;
@endphp

<x-admin-layout title="Subscriptions — HuHu Admin">
    <div
        x-data="adminSubscriptions(@js([
            'endpoint' => route('admin.subscriptions.index'),
            'actionUrlTemplate' => route('admin.subscriptions.status', ['subscription' => '__ID__']),
            'canManage' => $canManage,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Subscriptions</h2>
                <p class="mt-1 text-sm text-[#777777]">Activate or cancel restaurant subscription plans.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading subscriptions…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Restaurant</th>
                            <th class="px-4 py-3 font-bold">Plan</th>
                            <th class="px-4 py-3 font-bold">Limits</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            @if ($canManage)
                                <th class="px-4 py-3 font-bold">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4 font-bold text-[#171717]" x-text="item.restaurant_profile?.name || '—'"></td>
                                <td class="px-4 py-4 text-xs text-[#171717]" x-text="item.plan?.name || '—'"></td>
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="'Branches: ' + (item.max_branches_snapshot ?? 0) + ' • Items: ' + (item.max_menu_items_snapshot ?? 'Unlimited')"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.status)" x-text="item.status"></span>
                                </td>
                                @if ($canManage)
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" x-show="item.status !== 'active'" @click="updateStatus(item, 'active')" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white">Activate</button>
                                            <button type="button" x-show="item.status === 'active'" @click="updateStatus(item, 'cancelled')" class="rounded-lg bg-red-600 px-2.5 py-1 text-xs font-bold text-white">Cancel</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
