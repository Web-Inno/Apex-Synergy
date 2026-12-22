@php
    $canProcess = auth()->user()?->hasPermission('payments.refund') ?? false;
@endphp

<x-admin-layout title="Refunds — HuHu Admin">
    <div
        x-data="adminRefunds(@js([
            'endpoint' => route('admin.refunds.index'),
            'processUrlTemplate' => route('admin.refunds.process', ['refund' => '__ID__']),
            'canProcess' => $canProcess,
            'filters' => ['status' => ''],
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Refunds</h2>
                <p class="mt-1 text-sm text-[#777777]">Review and process customer payment refund requests.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <form @submit.prevent="applyFilters()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 shadow-sm flex flex-wrap gap-3 items-end">
            <div>
                <label for="refund-status" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Status</label>
                <select id="refund-status" x-model="filters.status" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="processed">Processed</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <button type="submit" :disabled="loading" class="rounded-xl bg-[#171717] px-4 py-2.5 text-sm font-bold text-white">Apply</button>
            <button type="button" @click="resetFilters()" :disabled="loading" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717]">Reset</button>
        </form>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading refunds…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Refund</th>
                            <th class="px-4 py-3 font-bold">Order</th>
                            <th class="px-4 py-3 font-bold">Amount</th>
                            <th class="px-4 py-3 font-bold">Reason</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            @if ($canProcess)
                                <th class="px-4 py-3 font-bold">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4 font-bold text-[#171717]" x-text="'#' + item.id"></td>
                                <td class="px-4 py-4 text-xs text-[#171717]" x-text="item.payment?.order?.order_number || ('Payment #' + item.payment_id)"></td>
                                <td class="px-4 py-4 font-bold text-[#171717]" x-text="adminFormatMoney(item.amount)"></td>
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="item.reason || '—'"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.status)" x-text="item.status"></span>
                                </td>
                                @if ($canProcess)
                                    <td class="px-4 py-4">
                                        <div x-show="item.status === 'pending'" class="flex flex-wrap gap-1.5">
                                            <button type="button" @click="processRefund(item, 'processed')" :disabled="busyKey === `refund-${item.id}`" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Process</button>
                                            <button type="button" @click="processRefund(item, 'rejected')" :disabled="busyKey === `refund-${item.id}`" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Reject</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="refunds" />
    </div>
</x-admin-layout>
