@php
    $canModerate = auth()->user()?->hasPermission('menu.moderate') ?? false;
@endphp

<x-admin-layout title="Menu Moderation — HuHu Admin">
    <div
        x-data="adminMenuModeration(@js([
            'endpoint' => route('admin.menu-items.pending'),
            'setStatusTemplate' => route('admin.menu-items.moderate', ['menuItem' => '__ID__']),
            'canModerate' => $canModerate,
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Menu Moderation</h2>
                <p class="mt-1 text-sm text-[#777777]">Review pending menu items before they become visible to customers.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading pending menu items…</div>

        <div x-show="!loading && !loadError && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center">
            <p class="font-display font-bold text-lg text-[#171717]">No pending menu items</p>
            <p class="mt-1 text-sm text-[#777777]">All submitted menu items have been reviewed.</p>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="space-y-4">
            <template x-for="item in items" :key="item.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-base text-[#171717]" x-text="item.name"></span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.moderation_status)" x-text="item.moderation_status"></span>
                            <span class="text-xs font-bold text-[#171717]" x-text="adminFormatMoney(item.base_price)"></span>
                        </div>
                        <div class="text-xs text-[#777777]" x-text="(item.restaurant?.name || 'Restaurant') + (item.category?.name ? ' • ' + item.category.name : '')"></div>
                        <p x-show="item.description" class="text-xs text-[#555555]" x-text="item.description"></p>
                    </div>

                    @if ($canModerate)
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <input type="text" x-model="reasons[item.id]" placeholder="Reason (required for reject/suspend)" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs min-w-[220px]" />
                            <button type="button" @click="moderate(item, 'approved')" :disabled="busyKey === `moderate-${item.id}`" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white">Approve</button>
                            <button type="button" @click="moderate(item, 'rejected')" :disabled="busyKey === `moderate-${item.id}`" class="rounded-xl bg-red-600 px-3.5 py-2 text-xs font-bold text-white">Reject</button>
                            <button type="button" @click="moderate(item, 'suspended')" :disabled="busyKey === `moderate-${item.id}`" class="rounded-xl bg-[#171717] px-3.5 py-2 text-xs font-bold text-white">Suspend</button>
                        </div>
                    @endif
                </div>
            </template>
        </div>
    </div>
</x-admin-layout>
