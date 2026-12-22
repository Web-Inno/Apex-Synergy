@props([
    'show' => 'lightboxOpen',
    'src' => 'lightboxSrc',
    'title' => 'lightboxTitle',
])

<div
    x-show="{{ $show }}"
    x-cloak
    @keydown.escape.window="{{ $show }} = false"
    role="dialog"
    aria-modal="true"
    aria-label="Image preview"
    class="fixed inset-0 z-[1100] flex items-center justify-center p-4"
>
    {{-- Backdrop --}}
    <div
        x-show="{{ $show }}"
        x-transition.opacity.duration.150ms
        @click="{{ $show }} = false"
        class="fixed inset-0 bg-[#171717]/70 backdrop-blur-xs"
        aria-hidden="true"
    ></div>

    {{-- Medium / Average Lightbox Card --}}
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @click.stop
        class="relative z-10 w-full max-w-lg rounded-[26px] bg-white border border-[#ECE8DE] shadow-2xl overflow-hidden"
    >
        <div class="px-5 py-3.5 border-b border-[#ECE8DE] flex items-center justify-between gap-3">
            <h3 class="font-display font-bold text-base text-[#171717] truncate" x-text="{{ $title }} || 'Dish Photo'"></h3>
            <button
                type="button"
                @click="{{ $show }} = false"
                aria-label="Close image preview"
                class="w-8 h-8 rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] inline-flex items-center justify-center shrink-0 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-4 bg-[#FFFDF8] flex items-center justify-center">
            <img
                :src="{{ $src }}"
                :alt="{{ $title }} || 'Dish photo preview'"
                class="w-full max-h-[60vh] object-contain rounded-2xl border border-[#ECE8DE] bg-white"
            />
        </div>
    </div>
</div>
