@props([
    'model' => 'viewMode',
    'setter' => 'setViewMode',
])

<div class="inline-flex items-center rounded-xl border border-[#DCD6C8] bg-white p-0.5 shadow-xs" role="group" aria-label="View mode">
    <button
        type="button"
        @click="{{ $setter }}('table')"
        :aria-pressed="({{ $model }} === 'table').toString()"
        :class="{{ $model }} === 'table' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717]'"
        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold transition-colors cursor-pointer"
        title="Table view"
    >
        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18M3 6h18M3 18h18" />
        </svg>
        <span>Table</span>
    </button>
    <button
        type="button"
        @click="{{ $setter }}('grid')"
        :aria-pressed="({{ $model }} === 'grid').toString()"
        :class="{{ $model }} === 'grid' ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717]'"
        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold transition-colors cursor-pointer"
        title="Grid view"
    >
        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
        </svg>
        <span>Grid</span>
    </button>
</div>
