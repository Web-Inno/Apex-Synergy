@props([
    'model' => 'toast',
])

<div
    x-show="{{ $model }}.show"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-2"
    role="status"
    aria-live="polite"
    class="fixed top-20 right-4 sm:right-6 z-[1200] max-w-sm w-[calc(100vw-2rem)]"
>
    <div
        :class="{{ $model }}.type === 'error'
            ? 'bg-[#FFF2F1] border-[#FF665F]/50 text-[#171717]'
            : 'bg-[#171717] border-[#FFD900]/45 text-white'"
        class="rounded-2xl border px-4 py-3.5 shadow-huhu-card flex items-start gap-3"
    >
        <span
            :class="{{ $model }}.type === 'error' ? 'bg-[#FF665F] text-white' : 'bg-[#FFD900] text-[#171717]'"
            class="w-7 h-7 rounded-xl inline-flex items-center justify-center shrink-0 mt-0.5"
            aria-hidden="true"
        >
            <svg x-show="{{ $model }}.type !== 'error'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <svg x-show="{{ $model }}.type === 'error'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
        </span>

        <div class="flex-1 min-w-0">
            <p class="text-xs font-extrabold uppercase tracking-wider opacity-75" x-text="{{ $model }}.type === 'error' ? 'Action Failed' : 'Success'"></p>
            <p class="text-xs sm:text-sm font-semibold leading-snug mt-0.5 break-words" x-text="{{ $model }}.message"></p>
        </div>

        <button
            type="button"
            @click="{{ $model }}.show = false"
            aria-label="Dismiss notification"
            :class="{{ $model }}.type === 'error' ? 'text-[#171717]/60 hover:text-[#171717]' : 'text-white/60 hover:text-white'"
            class="p-1 rounded-lg transition-colors shrink-0"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
</div>
