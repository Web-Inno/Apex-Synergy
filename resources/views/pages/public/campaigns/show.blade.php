<x-public-layout title="{{ $campaign->name }} — {{ $site['site_name'] ?? 'HuHu Food Delivery' }}" active-nav="offers">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <header class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-8 space-y-3">
            <span class="inline-flex rounded-full bg-[#FFD900] text-[#171717] px-3 py-1 text-xs font-extrabold uppercase tracking-wider">{{ $campaign->code }}</span>
            <h1 class="font-display font-bold text-3xl sm:text-4xl">{{ $campaign->name }}</h1>
            @if ($campaign->description)
                <p class="text-sm text-white/80">{{ $campaign->description }}</p>
            @endif
        </header>

        @if ($campaign->vouchers->isNotEmpty())
            <section class="space-y-3">
                <h2 class="font-display font-bold text-xl text-[#171717]">Campaign Vouchers</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($campaign->vouchers as $voucher)
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                            <div class="font-mono font-bold text-base text-[#171717]">{{ $voucher->code }}</div>
                            <div class="text-sm text-[#777777]">{{ $voucher->name }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="space-y-3">
            <h2 class="font-display font-bold text-xl text-[#171717]">Participating Restaurants</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                @foreach ($campaign->participants as $participant)
                    @if ($participant->restaurantProfile)
                        <a href="{{ route('restaurants.show', $participant->restaurantProfile->slug) }}" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm hover:border-[#171717] transition">
                            <div class="font-display font-bold text-base text-[#171717]">{{ $participant->restaurantProfile->name }}</div>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    </div>
</x-public-layout>
