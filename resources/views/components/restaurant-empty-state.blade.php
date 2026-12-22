@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-8 sm:p-11 text-center max-w-xl mx-auto shadow-[0_6px_0_rgba(232,224,204,0.85),0_16px_32px_rgba(23,23,23,0.06)]']) }}>
    <div class="pointer-events-none absolute -top-12 left-1/2 -translate-x-1/2 w-56 h-24 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
    <div class="relative z-10 w-16 h-16 rounded-2xl bg-gradient-to-br from-[#FFF4B8] via-[#FFE55C] to-[#FFD900] border border-white/80 text-[#171717] inline-flex items-center justify-center mb-4 shadow-[0_4px_0_rgba(216,173,0,0.45),0_10px_20px_rgba(255,217,0,0.22)]">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
            </svg>
        @endisset
    </div>

    <h3 class="relative z-10 font-display font-bold text-xl text-[#171717] tracking-tight">{{ $title }}</h3>

    @if ($description)
        <p class="relative z-10 mt-2 text-sm text-[#6B665D] leading-relaxed">{{ $description }}</p>
    @endif

    @isset($actions)
        <div class="relative z-10 mt-6 flex flex-wrap items-center justify-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
