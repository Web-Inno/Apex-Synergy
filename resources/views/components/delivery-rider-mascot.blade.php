@props([
    'variant' => 'hero', // hero | circle | circle-lg | compact
    'alt' => 'HuHu food delivery rider on a yellow scooter with HuHu delivery box',
])

@if ($variant === 'circle' || $variant === 'circle-lg')
    @php
        $frameSize = $variant === 'circle-lg'
            ? 'w-56 h-56 sm:w-64 sm:h-64'
            : 'w-32 h-32 sm:w-36 sm:h-36';
        $imgSize = $variant === 'circle-lg'
            ? 'w-48 h-48 sm:w-56 sm:h-56'
            : 'w-28 h-28 sm:w-32 sm:h-32';
    @endphp
    <div {{ $attributes->merge(['class' => 'relative inline-flex items-center justify-center']) }}>
        {{-- Subtle decorative halo rings --}}
        <span class="absolute -inset-2.5 rounded-full border-2 border-dashed border-white/55 pointer-events-none"></span>
        <span class="absolute -top-1 right-3 w-3.5 h-3.5 rounded-full bg-[#FF665F] shadow-sm huhu-float-slow pointer-events-none"></span>
        <span class="absolute bottom-3 -left-2 w-2.5 h-2.5 rounded-full bg-[#171717] huhu-float-delayed pointer-events-none"></span>

        {{-- Circular Mascot Frame --}}
        <div class="{{ $frameSize }} rounded-full bg-[#FFFDF8] ring-4 ring-white shadow-[0_18px_40px_-10px_rgba(23,23,23,0.18)] flex items-center justify-center overflow-hidden p-3 relative">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_35%,#FFF9D6_0%,#FFFDF8_72%)]"></div>
            <img
                src="{{ asset('images/huhu-rider-mascot.png') }}"
                alt="{{ $alt }}"
                class="relative z-10 {{ $imgSize }} object-contain huhu-rider-enter huhu-rider-float drop-shadow-[0_10px_14px_rgba(23,23,23,0.12)]"
                loading="eager"
                decoding="async"
            />
        </div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'relative inline-flex items-center justify-center']) }}>
        {{-- Soft warm circular spotlight behind rider --}}
        <div class="absolute w-[82%] aspect-square rounded-full bg-[#FFC400]/65 blur-[1px] pointer-events-none"></div>
        <div class="absolute w-[66%] aspect-square rounded-full bg-white/30 pointer-events-none"></div>

        {{-- Motion speed lines behind scooter --}}
        <svg class="absolute -left-6 sm:-left-10 top-1/2 -translate-y-1/2 w-20 sm:w-28 h-28 huhu-speed-line pointer-events-none" viewBox="0 0 110 110" fill="none" aria-hidden="true">
            <line x1="16" y1="28" x2="72" y2="28" stroke="#171717" stroke-opacity="0.22" stroke-width="4" stroke-linecap="round"/>
            <line x1="6" y1="48" x2="88" y2="48" stroke="#FFFFFF" stroke-opacity="0.85" stroke-width="5" stroke-linecap="round"/>
            <line x1="22" y1="68" x2="76" y2="68" stroke="#FF665F" stroke-opacity="0.75" stroke-width="4" stroke-linecap="round"/>
            <line x1="36" y1="86" x2="66" y2="86" stroke="#171717" stroke-opacity="0.16" stroke-width="3.5" stroke-linecap="round"/>
        </svg>

        {{-- Subtle floating coral & white brand accents --}}
        <span class="absolute top-6 right-8 w-4 h-4 rounded-full bg-[#FF665F] shadow-sm huhu-float-slow pointer-events-none"></span>
        <span class="absolute bottom-10 left-4 w-3 h-3 rounded-full bg-white shadow-sm huhu-float-delayed pointer-events-none"></span>
        <span class="absolute top-1/3 right-2 w-2.5 h-2.5 rounded-full bg-[#171717]/80 huhu-float-delayed pointer-events-none"></span>

        {{-- Ground contact shadow oval --}}
        <div class="absolute bottom-2 left-1/2 -translate-x-1/2 w-[68%] h-6 rounded-full bg-[#171717]/15 blur-md pointer-events-none"></div>

        {{-- Main Transparent Mascot Illustration --}}
        <img
            src="{{ asset('images/huhu-rider-mascot.png') }}"
            alt="{{ $alt }}"
            class="relative z-10 w-full max-w-[330px] lg:max-w-[380px] xl:max-w-[420px] h-auto object-contain huhu-rider-enter huhu-rider-float drop-shadow-[0_18px_24px_rgba(23,23,23,0.14)]"
            loading="eager"
            decoding="async"
        />
    </div>
@endif
