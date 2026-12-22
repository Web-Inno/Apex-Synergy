<x-delivery-layout title="Rider Reviews — HuHu Rider" active-nav="reviews">
    <div class="space-y-7">
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 space-y-2 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] shadow-xs">
                    <span>Performance Feedback</span>
                </span>
                <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-white">
                    Rider Reviews <span class="text-[#FFD900]">&amp; Ratings</span>
                </h1>
                <p class="text-sm text-white/75 leading-relaxed">
                    Customer delivery feedback and rider performance ratings will appear here once rider review endpoints are enabled in the platform.
                </p>
            </div>
        </section>

        <x-delivery-empty-state
            title="Rider reviews are not yet available"
            description="Customer reviews are currently stored for restaurant orders only. A dedicated delivery-partner rating and review endpoint is not yet provided by the backend."
        >
            <x-slot:icon>
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                </svg>
            </x-slot:icon>
            <x-slot:actions>
                <a href="{{ route('delivery.dashboard') }}" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-5 py-2.5 text-xs font-extrabold shadow-huhu-btn transition-all">
                    Back to Rider Hub
                </a>
                <a href="{{ route('delivery.deliveries.index') }}" class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#FFD900] text-[#171717] px-5 py-2.5 text-xs font-bold transition-all">
                    View Completed Trips
                </a>
            </x-slot:actions>
        </x-delivery-empty-state>
    </div>
</x-delivery-layout>
