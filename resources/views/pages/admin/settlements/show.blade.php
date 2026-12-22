@php
    $canManage = auth()->user()?->hasPermission('settlements.manage') ?? false;
@endphp

<x-admin-layout title="Settlement Detail — HuHu Admin">
    <div
        x-data="adminSettlementShow(@js([
            'endpoint' => route('admin.settlements.show', ['settlement' => $settlementId]),
            'processUrl' => route('admin.settlements.process', ['settlement' => $settlementId]),
            'receiptUrl' => route('admin.settlements.receipt', ['settlement' => $settlementId]),
        ]))"
        class="space-y-6"
    >
        <div>
            <a href="{{ route('admin.settlements.index') }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Settlements</a>
            <h2 class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="settlement?.reference || 'Settlement Detail'"></h2>
        </div>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading settlement…</div>

        <div x-show="!loading && settlement" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <div class="text-xs uppercase font-bold text-[#777777]">Amount</div>
                    <div class="font-display font-bold text-2xl text-[#171717]" x-text="adminFormatMoney(settlement?.amount)"></div>
                </div>
                <div>
                    <div class="text-xs uppercase font-bold text-[#777777]">Status</div>
                    <span class="mt-1 inline-flex rounded-full px-3 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(settlement?.status)" x-text="settlement?.status"></span>
                </div>
                <div>
                    <div class="text-xs uppercase font-bold text-[#777777]">Type</div>
                    <div class="font-bold text-[#171717] capitalize" x-text="adminLabel(settlement?.settlement_type)"></div>
                </div>
            </div>

            @if ($canManage)
                <template x-if="settlement?.settlement_type === 'biker_payout' && settlement?.status === 'pending'"><div class="pt-3"><label class="block text-xs font-bold text-[#555] mb-1">Payment receipt (PDF or image, required)</label><input x-ref="receipt" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="text-xs" /></div></template>
                <div x-show="settlement?.status === 'pending'" class="flex gap-2 pt-2">
                    <button type="button" @click="process('processed')" :disabled="busyKey !== null" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Mark Processed</button>
                    <button type="button" @click="process('cancelled')" :disabled="busyKey !== null" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Cancel Settlement</button>
                </div>
            @endif
            <div x-show="settlement?.period_start" class="text-xs text-[#555]">Period: <span x-text="settlement?.period_start"></span> — <span x-text="settlement?.period_end"></span></div>
            <span x-show="settlement?.receipt_path" x-cloak class="text-xs text-emerald-700">Receipt attached: <span x-text="settlement?.receipt_original_name"></span></span>
        </div>
    </div>
</x-admin-layout>
