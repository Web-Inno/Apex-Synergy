@props(['label' => 'records'])

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3" x-show="!loading && meta.total > 0">
    <p class="text-xs font-semibold text-[#777777]">
        Showing
        <span x-text="meta.from ?? 0"></span>&ndash;<span x-text="meta.to ?? 0"></span>
        of <span x-text="meta.total"></span> {{ $label }}
    </p>

    <nav aria-label="Pagination" class="flex items-center gap-2">
        <button
            type="button"
            @click="goToPage(page - 1)"
            :disabled="page <= 1 || loading"
            class="inline-flex items-center justify-center rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-45"
        >
            Previous
        </button>

        <span class="text-xs font-bold text-[#171717] px-1.5">
            Page <span x-text="page"></span> of <span x-text="meta.last_page"></span>
        </span>

        <button
            type="button"
            @click="goToPage(page + 1)"
            :disabled="page >= meta.last_page || loading"
            class="inline-flex items-center justify-center rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-45"
        >
            Next
        </button>
    </nav>
</div>
