@props([
    'tagline' => 'Fast Delivery, Happy Moments!',
    'subtitle' => 'Fresh meals delivered right to your doorstep by HuHu riders.',
])

<div class="min-h-screen w-full flex flex-col md:flex-row bg-[#FFD900] md:bg-[#FFFDF8] relative overflow-x-hidden">
    {{-- =========================================================
         MOBILE TOP SECTION (< md): Full Yellow + Logo + Circle Mascot
         Reference Image 2 (Right Screen)
    ========================================================== --}}
    <div class="md:hidden relative w-full pt-6 pb-5 px-5 flex flex-col items-center text-center overflow-hidden shrink-0">
        {{-- Subtle decorative yellow circles & coral accents --}}
        <div class="pointer-events-none absolute -top-12 -right-12 w-40 h-40 rounded-full bg-[#FFC400]/75"></div>
        <div class="pointer-events-none absolute top-24 -left-10 w-28 h-28 rounded-full bg-[#FFC400]/60"></div>
        <span class="pointer-events-none absolute top-10 left-8 w-2.5 h-2.5 rounded-full bg-[#FF665F] huhu-float-slow"></span>
        <span class="pointer-events-none absolute top-16 right-10 w-2 h-2 rounded-full bg-white huhu-float-delayed"></span>

        {{-- Small HuHu Logo at Top --}}
        <a href="{{ url('/') }}" class="relative z-10 inline-flex focus:outline-none focus-visible:ring-2 focus-visible:ring-[#171717] rounded-2xl transition-transform hover:scale-[1.02]">
            <x-huhu-logo size="sm" surface="yellow" />
        </a>

        {{-- Delivery Rider Mascot Inside Circular Frame --}}
        <div class="relative z-10 mt-4">
            <x-delivery-rider-mascot variant="circle" />
        </div>
    </div>

    {{-- =========================================================
         DESKTOP / TABLET LEFT SECTION (>= md): ~55% Branding & Mascot
         Reference Image 1 (Left Column)
    ========================================================== --}}
    <aside class="hidden md:flex md:w-[52%] lg:w-[55%] relative bg-[#FFD900] flex-col justify-between p-8 lg:p-12 xl:p-14 overflow-hidden shrink-0">
        {{-- Curved Decorative Shapes --}}
        <div class="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[#FFC400]/75"></div>
        <div class="pointer-events-none absolute -bottom-28 right-6 w-96 h-96 rounded-full bg-[#FFC400]/80"></div>
        <div class="pointer-events-none absolute top-1/2 -translate-y-1/2 -right-16 w-44 h-44 rounded-full bg-white/20"></div>

        {{-- Floating Minimal Brand Accents --}}
        <span class="pointer-events-none absolute top-24 right-16 w-4 h-4 rounded-full bg-[#FF665F] huhu-float-slow"></span>
        <span class="pointer-events-none absolute bottom-32 left-12 w-3.5 h-3.5 rounded-full bg-white huhu-float-delayed"></span>
        <span class="pointer-events-none absolute top-1/3 left-10 w-2.5 h-2.5 rounded-full bg-[#171717]/20"></span>

        {{-- Subtle Organic Curved Divider Edge on Right --}}
        <svg class="pointer-events-none hidden lg:block absolute top-0 right-0 h-full w-16 text-[#FFFDF8]" viewBox="0 0 64 900" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
            <path d="M64 0H36C6 170 62 320 26 490C-2 622 48 765 24 900H64V0Z"/>
        </svg>

        {{-- Upper-Left Large HuHu Logo --}}
        <div class="relative z-10 flex items-center justify-between">
            <a href="{{ url('/') }}" class="inline-flex focus:outline-none focus-visible:ring-2 focus-visible:ring-[#171717] rounded-2xl transition-transform hover:scale-[1.02]">
                <x-huhu-logo size="lg" :show-tag="true" surface="yellow" />
            </a>

            {{-- Minimal Speed Pill Badge --}}
            <div class="hidden xl:inline-flex items-center gap-2 rounded-full bg-white/85 backdrop-blur-sm px-4 py-2 text-xs font-bold text-[#171717] shadow-sm border border-white">
                <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                <span>Express Doorstep Delivery</span>
            </div>
        </div>

        {{-- Center Delivery Rider Mascot Illustration --}}
        <div class="relative z-10 flex-1 flex items-center justify-center my-4 lg:my-6 pr-0 lg:pr-8">
            <x-delivery-rider-mascot variant="hero" />
        </div>

        {{-- Bottom Tagline & Minimal Delivery Indicators --}}
        <div class="relative z-10 max-w-lg pr-0 lg:pr-10">
            <div class="inline-flex items-center gap-2 mb-3">
                <span class="h-1.5 w-8 rounded-full bg-[#171717]"></span>
                <span class="h-1.5 w-3 rounded-full bg-[#FF665F]"></span>
                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
            </div>
            <h1 class="font-display font-bold text-3xl lg:text-4xl xl:text-[42px] leading-[1.12] tracking-tight text-[#171717]">
                {{ $tagline }}
            </h1>
            <p class="mt-2.5 text-sm lg:text-base font-medium text-[#171717]/75 leading-relaxed">
                {{ $subtitle }}
            </p>

            {{-- Minimal Delivery-Related Icon Strip (No Food Photos) --}}
            <div class="mt-5 flex flex-wrap items-center gap-3 text-xs font-semibold text-[#171717]">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/75 px-3.5 py-1.5 shadow-sm">
                    <svg class="w-4 h-4 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Lightning Fast
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/75 px-3.5 py-1.5 shadow-sm">
                    <svg class="w-4 h-4 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Live Rider Tracking
                </span>
            </div>
        </div>
    </aside>

    {{-- =========================================================
         RIGHT SECTION (Desktop >= md) / CARD AREA (Mobile < md)
    ========================================================== --}}
    <main class="w-full md:w-[48%] lg:w-[45%] flex-1 relative flex items-start md:items-center justify-center px-4 pb-8 pt-1 md:p-8 lg:p-12">
        {{-- Desktop-Only Subtle Decorative Accents on Cream Background --}}
        <div class="pointer-events-none hidden md:block absolute top-10 right-10 w-24 h-24 rounded-full bg-[#FFD900]/25 blur-xl"></div>
        <div class="pointer-events-none hidden md:block absolute bottom-12 left-8 w-20 h-20 rounded-full bg-[#FF665F]/15 blur-xl"></div>
        <span class="pointer-events-none hidden md:block absolute top-14 right-14 w-3 h-3 rounded-full bg-[#FFD900]"></span>
        <span class="pointer-events-none hidden md:block absolute top-20 right-10 w-2 h-2 rounded-full bg-[#FF665F]"></span>

        {{-- Crisp White Auth Card --}}
        <div class="w-full max-w-[420px] lg:max-w-[440px] bg-white rounded-[28px] shadow-huhu-card border border-[#171717]/[0.06] px-6 py-7 sm:px-8 sm:py-8 lg:px-9 lg:py-9 relative z-10 huhu-card-enter">
            {{-- Signature Yellow & Coral Top Accent Strip --}}
            <div class="flex items-center justify-center md:justify-start gap-1.5 mb-5" aria-hidden="true">
                <span class="h-1.5 w-10 rounded-full bg-[#FFD900]"></span>
                <span class="h-1.5 w-3.5 rounded-full bg-[#FF665F]"></span>
                <span class="h-1.5 w-1.5 rounded-full bg-[#171717]/20"></span>
            </div>

            {{ $slot }}
        </div>
    </main>
</div>
