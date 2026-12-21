<x-delivery-layout title="Rider Reviews — HuHu Rider" active-nav="reviews">
    <div class="space-y-6">
        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-7 shadow-huhu-card">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#FFD900]">Performance Feedback</p>
            <h1 class="mt-1.5 font-display font-bold text-2xl sm:text-3xl tracking-tight text-white">
                Rider Reviews & Ratings
            </h1>
            <p class="mt-1 text-sm text-white/70 max-w-2xl">
                Customer delivery feedback and rider performance ratings will appear here once rider review endpoints are enabled in the platform.
            </p>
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
                <a href="{{ route('delivery.dashboard') }}" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold transition-colors">
                    Back to Rider Hub
                </a>
                <a href="{{ route('delivery.deliveries.index') }}" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717] text-[#171717] px-4 py-2.5 text-xs font-bold transition-colors">
                    View Completed Trips
                </a>
            </x-slot:actions>
        </x-delivery-empty-state>
    </div>
</x-delivery-layout>
