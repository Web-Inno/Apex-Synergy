@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-[28px] bg-gradient-to-b from-white via-[#FFFDF8] to-[#FFF9E6] border border-[#EAE0C5] p-8 sm:p-10 text-center max-w-xl mx-auto shadow-[0_5px_0_rgba(232,224,204,0.85),0_16px_32px_-16px_rgba(23,23,23,0.12)]']) }}>
    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400] border-2 border-white text-[#171717] inline-flex items-center justify-center mb-4 shadow-[0_6px_16px_-4px_rgba(255,217,0,0.55)]">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
            </svg>
        @endisset
    </div>

    <h3 class="font-display font-bold text-xl text-[#171717]">{{ $title }}</h3>

    @if ($description)
        <p class="mt-2 text-sm text-[#666666] leading-relaxed max-w-md mx-auto">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
