@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-[26px] bg-white border border-[#ECE8DE] p-8 sm:p-10 text-center max-w-xl mx-auto shadow-sm']) }}>
    <div class="w-14 h-14 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
            </svg>
        @endisset
    </div>

    <h3 class="font-display font-bold text-xl text-[#171717]">{{ $title }}</h3>

    @if ($description)
        <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
