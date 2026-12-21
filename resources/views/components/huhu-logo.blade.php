@props([
    'size' => 'md', // sm | md | lg
    'showTag' => false,
    'surface' => 'yellow', // yellow | white
])

@php
    $sizes = [
        'sm' => [
            'badge' => 'w-10 h-10 rounded-xl',
            'icon' => 'w-7 h-7',
            'word' => 'text-2xl',
            'tag' => 'text-[10px]',
            'gap' => 'gap-2.5',
        ],
        'md' => [
            'badge' => 'w-12 h-12 rounded-2xl',
            'icon' => 'w-8 h-8',
            'word' => 'text-3xl',
            'tag' => 'text-[11px]',
            'gap' => 'gap-3',
        ],
        'lg' => [
            'badge' => 'w-14 h-14 rounded-2xl',
            'icon' => 'w-10 h-10',
            'word' => 'text-4xl',
            'tag' => 'text-xs',
            'gap' => 'gap-3.5',
        ],
    ];
    $s = $sizes[$size] ?? $sizes['md'];
    $badgeBg = $surface === 'white'
        ? 'bg-[#FFD900] ring-2 ring-[#171717]/10'
        : 'bg-[#171717] ring-2 ring-white/50';
    $siteName = $siteSettings['site_name'] ?? 'Apex Synergy';
    $siteLogoUrl = $siteSettings['site_logo_url'] ?? null;
    $siteTagline = $siteSettings['site_tagline'] ?? 'Food Delivery';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center select-none ' . $s['gap']]) }}>
    {{-- Custom Site Logo or Fallback Delivery Emblem --}}
    <span class="relative inline-flex items-center justify-center {{ $s['badge'] }} {{ $badgeBg }} shadow-md shrink-0 overflow-hidden">
        @if ($siteLogoUrl)
            <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }} logo" class="w-full h-full object-cover" />
        @else
            <svg class="{{ $s['icon'] }}" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            {{-- Speed lines --}}
            <path d="M5 24H12" stroke="#FF665F" stroke-width="2.6" stroke-linecap="round"/>
            <path d="M7 31H13" stroke="{{ $surface === 'white' ? '#171717' : '#FFD900' }}" stroke-width="2.4" stroke-linecap="round"/>
            {{-- Delivery Box --}}
            <rect x="13" y="21" width="16" height="14" rx="3" fill="#FFD900" stroke="{{ $surface === 'white' ? '#171717' : '#FFFFFF' }}" stroke-width="2.4"/>
            <path d="M13 26H29" stroke="#FF665F" stroke-width="2.4"/>
            {{-- Rider Helmet --}}
            <circle cx="38" cy="17" r="7" fill="#FFD900" stroke="{{ $surface === 'white' ? '#171717' : '#FFFFFF' }}" stroke-width="2.4"/>
            <path d="M40.5 14.5C42.5 15 44 16.5 44.3 18.5" stroke="#171717" stroke-width="2" stroke-linecap="round"/>
            {{-- Rider Torso & Arm --}}
            <path d="M35 25L33 35H43L46 28.5" stroke="{{ $surface === 'white' ? '#171717' : '#FFFFFF' }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            {{-- Scooter Body --}}
            <path d="M18 39H39L45 27H51" stroke="{{ $surface === 'white' ? '#171717' : '#FFFFFF' }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M21 43H43C46 43 49 39 52 39" stroke="#FFD900" stroke-width="3.2" stroke-linecap="round"/>
            {{-- Wheels --}}
            <circle cx="22" cy="47" r="6" fill="{{ $surface === 'white' ? '#FFFFFF' : '#171717' }}" stroke="{{ $surface === 'white' ? '#171717' : '#FFD900' }}" stroke-width="3"/>
            <circle cx="22" cy="47" r="1.8" fill="#FF665F"/>
            <circle cx="48" cy="47" r="6" fill="{{ $surface === 'white' ? '#FFFFFF' : '#171717' }}" stroke="{{ $surface === 'white' ? '#171717' : '#FFD900' }}" stroke-width="3"/>
            <circle cx="48" cy="47" r="1.8" fill="#FF665F"/>
        </svg>
        <span class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-[#FF665F] border-2 border-white"></span>
        @endif
    </span>

    {{-- Site Wordmark --}}
    <div class="flex flex-col leading-none">
        <span class="font-display font-bold tracking-tight text-[#171717] {{ $s['word'] }}">
            {{ $siteName }}
        </span>
        @if ($showTag)
            <span class="{{ $s['tag'] }} font-semibold uppercase tracking-[0.18em] text-[#171717]/70 mt-1">
                {{ $siteTagline }}
            </span>
        @endif
    </div>
</div>
