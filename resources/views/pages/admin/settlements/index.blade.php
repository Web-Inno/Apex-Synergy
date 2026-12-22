@php
    $canManage = auth()->user()?->hasPermission('settlements.manage') ?? false;
@endphp

<x-admin-layout title="Settlements — HuHu Admin">
    <div
        x-data="adminSettlements(@js([
            'endpoint' => route('admin.settlements.index'),
            'storeUrl' => route('admin.settlements.store'),
            'processUrlTemplate' => route('admin.settlements.process', ['settlement' => '__ID__']),
            'canManage' => $canManage,
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Settlements</h2>
                <p class="mt-1 text-sm text-[#777777]">Record and reconcile partner payout settlements.</p>
            </div>
            @if ($canManage)
                <button type="button" @click="openCreate()" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold">
                    + New Settlement
                </button>
            @endif
        </header>

        <x-admin.feedback />

        @if ($canManage)
            <form x-show="createOpen" x-cloak @submit.prevent="createSettlement()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Recipient Type</label>
                    <select x-model="createForm.recipient_type" @change="onRecipientTypeChange()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                        <option value="restaurant">Restaurant</option>
                        <option value="delivery_partner">Delivery Partner</option>
                    </select>
                </div>
                <div x-show="createForm.recipient_type === 'delivery_partner'">
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Settlement Type</label>
                    <select x-model="createForm.settlement_type" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                        <option value="biker_payout">Biker Payout</option>
                        <option value="cash_remittance">Cash Remittance</option>
                    </select>
                </div>
                <div x-show="createForm.recipient_type === 'restaurant'">
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Restaurant Profile ID</label>
                    <input type="number" min="1" x-model="createForm.restaurant_profile_id" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                </div>
                <div x-show="createForm.recipient_type === 'delivery_partner'">
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Delivery Partner ID</label>
                    <input type="number" min="1" x-model="createForm.delivery_partner_id" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Amount (MMK)</label>
                    <input type="number" step="0.01" min="0.01" required x-model="createForm.amount" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                </div>
                <button type="submit" :disabled="busyKey === 'create-settlement'" class="rounded-xl bg-[#FFD900] text-[#171717] px-4 py-2.5 text-xs font-extrabold disabled:opacity-50">Create</button>
            </form>
        @endif

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading settlements…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Reference</th>
                            <th class="px-4 py-3 font-bold">Type</th>
                            <th class="px-4 py-3 font-bold">Amount</th>
                            <th class="px-4 py-3 font-bold">Period</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4 font-bold text-[#171717]">
                                    <a :href="`/admin/settlements/${item.id}`" class="underline decoration-[#FFD900] decoration-2" x-text="item.reference || ('#' + item.id)"></a>
                                </td>
                                <td class="px-4 py-4 text-xs capitalize text-[#777777]" x-text="adminLabel(item.settlement_type)"></td>
                                <td class="px-4 py-4 font-bold text-[#171717]" x-text="adminFormatMoney(item.amount)"></td>
                                <td class="px-4 py-4 text-xs text-[#555]" x-text="item.period_start ? `${new Date(item.period_start).toLocaleDateString()} – ${new Date(item.period_end).toLocaleDateString()}` : '—'"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.status)" x-text="item.status"></span>
                                </td>
                                <td class="px-4 py-4">
                                    @if ($canManage)
                                        <div x-show="item.status === 'pending'" class="flex flex-wrap gap-1.5">
                                            <button type="button" @click="processSettlement(item, 'processed')" :disabled="busyKey === `settlement-${item.id}`" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Process</button>
                                            <button type="button" @click="processSettlement(item, 'cancelled')" :disabled="busyKey === `settlement-${item.id}`" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Cancel</button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="settlements" />
    </div>
</x-admin-layout>
