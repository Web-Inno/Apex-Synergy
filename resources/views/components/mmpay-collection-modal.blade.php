<div
    x-data
    x-show="$store.mmpayCollection.openModal"
    x-cloak
    @keydown.escape.window="$store.mmpayCollection.close()"
    class="fixed inset-0 z-[80] flex items-center justify-center bg-black/60 p-4"
    role="dialog"
    aria-modal="true"
    aria-label="MMQR Collection"
>
    <div @click.outside="$store.mmpayCollection.close()" class="w-full max-w-md rounded-[28px] bg-white border border-[#ECE8DE] p-6 shadow-2xl space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="inline-flex items-center rounded-full bg-[#DE3163] px-3 py-0.5 text-[11px] font-extrabold text-white">MMQR</span>
                <h3 class="mt-2 font-display font-bold text-xl text-[#171717]" x-text="$store.mmpayCollection.title"></h3>
                <p x-show="$store.mmpayCollection.subtitle" class="text-xs text-[#777777]" x-text="$store.mmpayCollection.subtitle"></p>
            </div>
            <button type="button" @click="$store.mmpayCollection.close()" class="rounded-xl p-1.5 text-[#777777] hover:bg-[#FFFDF8]" aria-label="Close">✕</button>
        </div>

        <div x-show="$store.mmpayCollection.amountMmk > 0" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-3 flex items-center justify-between text-sm">
            <span class="text-[#777777] font-semibold">Amount Due</span>
            <span class="font-display font-bold text-lg text-[#171717]" x-text="Number($store.mmpayCollection.amountMmk || 0).toLocaleString() + ' MMK'"></span>
        </div>

        <div x-show="$store.mmpayCollection.loading" class="py-10 text-center text-xs font-semibold text-[#777777]">
            Generating MMQR code…
        </div>

        <div x-show="!$store.mmpayCollection.loading && $store.mmpayCollection.error" x-cloak role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-bold text-red-700" x-text="$store.mmpayCollection.error"></div>

        <div x-show="!$store.mmpayCollection.loading && $store.mmpayCollection.qrDataUrl && $store.mmpayCollection.status !== 'paid'" x-cloak class="rounded-2xl border border-[#DE3163]/20 bg-[#FFF5F7] p-4 flex flex-col items-center gap-2 text-center">
            <img :src="$store.mmpayCollection.qrDataUrl" alt="MMQR Payment Code" class="w-52 h-52 rounded-xl border border-[#ECE8DE] bg-white" />
            <div class="text-[11px] font-mono text-[#555555]" x-text="$store.mmpayCollection.orderId ? 'Ref: ' + $store.mmpayCollection.orderId : ''"></div>
            <div x-show="$store.mmpayCollection.vendorQrRefId" class="text-[11px] font-mono text-[#777777]" x-text="'QR Ref: ' + $store.mmpayCollection.vendorQrRefId"></div>
            <p class="text-[11px] text-[#555555]">Scan with any MMQR-enabled app or confirm in sandbox.</p>
        </div>

        <div x-show="$store.mmpayCollection.verifying" x-cloak class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-2.5 text-xs font-bold text-[#171717] flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#DE3163] animate-pulse"></span>
            <span>Waiting for MMQR payment confirmation…</span>
        </div>

        <div x-show="$store.mmpayCollection.status === 'paid'" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800">
            Payment confirmed and recorded!
        </div>

        <div x-show="$store.mmpayCollection.status === 'reconciliation_required'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-bold text-amber-800" x-text="$store.mmpayCollection.reconciliationNote || 'Payment flagged for reconciliation.'"></div>

        <div x-show="['failed', 'cancelled', 'expired'].includes($store.mmpayCollection.status)" x-cloak class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="'Payment ' + $store.mmpayCollection.status + '.'"></div>

        <div class="flex justify-end">
            <button type="button" @click="$store.mmpayCollection.close()" class="rounded-xl bg-[#171717] px-5 py-2.5 text-xs font-bold text-[#FFD900]">Close</button>
        </div>
    </div>
</div>

