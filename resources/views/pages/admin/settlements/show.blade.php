@php
    $canManage = auth()->user()?->hasPermission('settlements.manage') ?? false;
@endphp

<x-admin-layout title="Settlement Detail — HuHu Admin">
    <div
        x-data="adminSettlementShow(@js([
            'endpoint' => route('admin.settlements.show', ['settlement' => $settlementId]),
            'processUrl' => route('admin.settlements.process', ['settlement' => $settlementId]),
            'payoutAccountsUrl' => route('admin.settlements.payout-accounts', ['settlement' => $settlementId]),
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

            {{-- Immutable Payout Snapshot (when processed with a payout account) --}}
            <div x-show="settlement?.payout_account_snapshot" x-cloak class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-1 text-xs">
                <div class="font-bold uppercase tracking-wider text-[#777777]">Payout Account Snapshot</div>
                <div class="font-bold text-[#171717]" x-text="(settlement?.payout_account_snapshot?.provider_name || '') + ' — ' + (settlement?.payout_account_snapshot?.account_holder_name || '')"></div>
                <div class="font-mono text-[#555555]" x-text="settlement?.payout_account_snapshot?.masked_receiving_phone || settlement?.payout_account_snapshot?.masked_bank_account_number || ''"></div>
                <div x-show="settlement?.external_transaction_reference" class="text-[#555555]" x-text="'External Ref: ' + settlement.external_transaction_reference"></div>
            </div>

            @if ($canManage)
                <div x-show="settlement?.status === 'pending'" class="space-y-4 pt-2 border-t border-[#ECE8DE]">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Approved Payout Account</label>
                            <select x-model="payoutAccountId" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs">
                                <option value="">Select approved receiving account…</option>
                                <template x-for="acc in payoutAccounts" :key="acc.id">
                                    <option :value="String(acc.id)" x-text="acc.provider_name + ' — ' + acc.account_holder_name + ' (' + (acc.masked_receiving_number || 'N/A') + ')' + (acc.is_default ? ' [Default]' : '')"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">External Transfer Reference</label>
                            <input type="text" x-model="externalReference" maxlength="150" placeholder="Bank / Wallet Txn Ref" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">
                            Transfer Receipt
                            <span x-text="settlement?.settlement_type === 'biker_payout' ? '(Required for biker payout — JPG/PNG/PDF)' : '(Optional JPG/PNG/PDF)'"></span>
                        </label>
                        <input x-ref="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" @change="receiptFile = $event.target.files[0] || null" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs" />
                    </div>

                    <div class="flex gap-2">
                        <button type="button" @click="process('processed')" :disabled="busyKey !== null" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Confirm Payout &amp; Mark Processed</button>
                        <button type="button" @click="process('cancelled')" :disabled="busyKey !== null" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Cancel Settlement</button>
                    </div>
                </div>
            @endif
            <div x-show="settlement?.period_start" class="text-xs text-[#555]">Period: <span x-text="settlement?.period_start"></span> — <span x-text="settlement?.period_end"></span></div>
            <span x-show="settlement?.receipt_path" x-cloak class="text-xs text-emerald-700">Receipt attached: <span x-text="settlement?.receipt_original_name"></span></span>
        </div>
    </div>
</x-admin-layout>