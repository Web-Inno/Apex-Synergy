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
            class="admin-btn admin-btn-sm admin-btn-secondary"
        >
            Previous
        </button>

        <span class="px-1.5 text-xs font-bold text-[#171717]">
            Page <span x-text="page"></span> of <span x-text="meta.last_page"></span>
        </span>

        <button
            type="button"
            @click="goToPage(page + 1)"
            :disabled="page >= meta.last_page || loading"
            class="admin-btn admin-btn-sm admin-btn-secondary"
        >
            Next
        </button>
    </nav>
</div>
