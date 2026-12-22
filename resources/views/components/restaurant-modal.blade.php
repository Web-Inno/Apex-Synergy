@props([
    'show',
    'title',
    'description' => null,
    'maxWidth' => 'lg',
    'closeAction' => null,
])

@php
    $widthClass = match ($maxWidth) {
        'md' => 'sm:max-w-md',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        default => 'sm:max-w-lg',
    };

    $closeExpr = $closeAction ?: ($show.' = false');
@endphp

<div
    x-show="{{ $show }}"
    x-cloak
    x-effect="if ({{ $show }}) { $nextTick(() => $refs.modalDialog?.focus()); }"
    role="dialog"
    aria-modal="true"
    aria-label="{{ $title }}"
    tabindex="-1"
    x-ref="modalDialog"
    @keydown.escape.window="if ({{ $show }}) { {{ $closeExpr }} }"
    class="fixed inset-0 !mt-0 z-[1100] flex items-end sm:items-center justify-center p-0 sm:p-4"
>
    {{-- Backdrop --}}
    <div
        x-show="{{ $show }}"
        x-transition.opacity.duration.150ms
        @click="{{ $closeExpr }}"
        class="fixed inset-0 bg-[#171717]/70 backdrop-blur-sm"
        aria-hidden="true"
    ></div>

    {{-- Dialog Panel --}}
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        @click.stop
        class="relative z-10 w-full {{ $widthClass }} bg-white rounded-t-[28px] sm:rounded-[28px] border border-[#ECE8DE] shadow-[0_6px_0_rgba(232,224,204,0.9),0_26px_54px_rgba(0,0,0,0.32)] flex flex-col max-h-[90vh] overflow-hidden"
    >
        {{-- Header --}}
        <div class="px-6 py-5 bg-gradient-to-r from-[#FFFBE6] via-[#FFF9D6] to-[#FFFDF8] border-b border-[#ECE8DE] flex items-start justify-between gap-4 shrink-0">
            <div class="min-w-0">
                <h2 class="font-display font-bold text-xl text-[#171717] leading-snug">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-1 text-xs sm:text-sm text-[#6B665D] leading-relaxed">{{ $description }}</p>
                @endif
            </div>

            <button
                type="button"
                @click="{{ $closeExpr }}"
                aria-label="Close modal"
                class="shrink-0 w-9 h-9 rounded-full bg-white border border-[#E6E2D8] hover:border-[#171717] hover:bg-[#171717] hover:text-[#FFD900] text-[#171717] inline-flex items-center justify-center shadow-xs transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Scrollable Body --}}
        <div class="px-6 py-5 overflow-y-auto flex-1">
            {{ $slot }}
        </div>

        {{-- Optional Sticky Footer --}}
        @isset($footer)
            <div class="px-6 py-4 bg-[#FFFDF8] border-t border-[#ECE8DE] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 shrink-0">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
