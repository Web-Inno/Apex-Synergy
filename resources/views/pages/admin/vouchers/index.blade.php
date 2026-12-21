@php
    $canManage = auth()->user()?->hasPermission('vouchers.manage') ?? false;
@endphp

<x-admin-layout title="Vouchers — HuHu Admin">
    <div
        x-data="adminVouchers(@js([
            'endpoint' => route('admin.vouchers.index'),
            'storeUrl' => route('admin.vouchers.store'),
            'updateUrlTemplate' => route('admin.vouchers.update', ['voucher' => '__ID__']),
            'deleteUrlTemplate' => route('admin.vouchers.destroy', ['voucher' => '__ID__']),
            'canManage' => $canManage,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Promotional Vouchers</h2>
                <p class="mt-1 text-sm text-[#777777]">Create and manage discount codes.</p>
            </div>
            @if ($canManage)
                <button type="button" @click="createOpen = !createOpen" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold">
                    + New Voucher
                </button>
            @endif
        </header>

        <x-admin.feedback />

        @if ($canManage)
            <form x-show="createOpen" x-cloak @submit.prevent="createVoucher()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Code *</label>
                    <input type="text" required x-model="createForm.code" placeholder="SAVE20" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm uppercase" />
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Name *</label>
                    <input type="text" required x-model="createForm.name" placeholder="Weekend Promo" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Type</label>
                    <select x-model="createForm.discount_type" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                        <option value="fixed">Fixed (MMK)</option>
                        <option value="percentage">Percentage (%)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Value *</label>
                    <input type="number" step="0.01" min="0.01" required x-model="createForm.discount_value" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                </div>
                <button type="submit" :disabled="busyKey === 'create-voucher'" class="rounded-xl bg-[#FFD900] text-[#171717] px-4 py-2.5 text-xs font-extrabold">Create Voucher</button>
            </form>
        @endif

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading vouchers…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Code</th>
                            <th class="px-4 py-3 font-bold">Name</th>
                            <th class="px-4 py-3 font-bold">Discount</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            @if ($canManage)
                                <th class="px-4 py-3 font-bold">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4 font-mono font-bold text-[#171717]" x-text="item.code"></td>
                                <td class="px-4 py-4 text-[#171717]" x-text="item.name"></td>
                                <td class="px-4 py-4 text-xs font-bold text-[#171717]" x-text="item.discount_type === 'percentage' ? item.discount_value + '%' : adminFormatMoney(item.discount_value)"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold" :class="item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'" x-text="item.is_active ? 'Active' : 'Inactive'"></span>
                                </td>
                                @if ($canManage)
                                    <td class="px-4 py-4">
                                        <button type="button" x-show="item.is_active" @click="deactivateVoucher(item)" class="rounded-lg bg-red-600 px-2.5 py-1 text-xs font-bold text-white">Deactivate</button>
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
