{{-- Reusable Bulk Selection Toolbar & Result Summary --}}
<div class="space-y-3">
    <div
        x-show="selectedIds.length > 0"
        x-cloak
        role="region"
        aria-label="Bulk actions"
        class="rounded-2xl border border-[#FFD900] bg-[#FFFBE6] px-4 py-3 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3"
    >
        <div class="flex flex-wrap items-center gap-2.5 text-xs font-bold text-[#171717]">
            <span class="inline-flex items-center rounded-full bg-[#171717] px-2.5 py-1 text-[#FFD900]" x-text="selectedIds.length + ' selected'"></span>
            <span class="text-[#555555]" x-text="crossPageSelected ? '(across matching pages; capped at 200)' : '(this page)'"></span>
            <button
                type="button"
                x-show="!crossPageSelected && (meta?.total ?? 0) > items.length"
                x-cloak
                @click="selectAllMatching()"
                :disabled="bulkBusy"
                class="underline decoration-[#171717]/40 underline-offset-2 hover:text-[#171717] disabled:opacity-50"
                x-text="'Select all ' + Math.min(200, meta?.total ?? 0) + ' matching across pages'"
            ></button>
            <button
                type="button"
                @click="clearSelection()"
                :disabled="bulkBusy"
                class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717] hover:bg-[#FFFDF8]"
            >
                Clear
            </button>
            <span x-show="selectionNotice" x-cloak class="w-full text-[#555555]" x-text="selectionNotice"></span>
            <span x-show="bulkBusy" x-cloak class="text-[#555555]">Processing…</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{ $slot }}
        </div>
    </div>

    <div
        x-show="bulkResult"
        x-cloak
        role="status"
        class="rounded-2xl border border-[#ECE8DE] bg-white p-4 shadow-sm space-y-2.5 text-xs"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 font-bold">
                <span class="text-[#171717]">Bulk result:</span>
                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-emerald-700" x-text="(bulkResult?.summary?.succeeded ?? 0) + ' succeeded'"></span>
                <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-amber-800" x-text="(bulkResult?.summary?.skipped ?? 0) + ' skipped'"></span>
                <span class="rounded-full bg-red-50 border border-red-200 px-2.5 py-0.5 text-red-700" x-text="(bulkResult?.summary?.failed ?? 0) + ' failed'"></span>
            </div>
            <button type="button" @click="bulkResult = null" class="text-[#777777] hover:text-[#171717] font-bold">Dismiss</button>
        </div>

        <template x-if="(bulkResult?.results?.skipped?.length ?? 0) > 0">
            <div class="rounded-xl bg-amber-50/60 border border-amber-200/70 p-2.5 space-y-1 text-amber-900">
                <div class="font-bold">Skipped</div>
                <template x-for="row in bulkResult.results.skipped" :key="'skip-' + row.id">
                    <div x-text="row.label + ' — ' + row.reason"></div>
                </template>
            </div>
        </template>

        <template x-if="(bulkResult?.results?.failed?.length ?? 0) > 0">
            <div class="rounded-xl bg-red-50/60 border border-red-200/70 p-2.5 space-y-1 text-red-900">
                <div class="font-bold">Failed</div>
                <template x-for="row in bulkResult.results.failed" :key="'fail-' + row.id">
                    <div x-text="row.label + ' — ' + row.reason"></div>
                </template>
            </div>
        </template>
    </div>
</div>
