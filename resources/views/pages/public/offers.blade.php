<x-public-layout title="Offers &amp; Campaigns — {{ $site['site_name'] ?? 'HuHu Food Delivery' }}" active-nav="offers">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 space-y-10">
        <header class="space-y-2">
            <span class="inline-flex rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717]">Promotions &amp; Sponsored Deals</span>
            <h1 class="font-display font-bold text-3xl sm:text-4xl text-[#171717]">Active Campaigns &amp; Vouchers</h1>
            <p class="text-sm text-[#777777]">Discover verified platform offers, sponsored discounts, and seasonal food festivals.</p>
        </header>

        @if ($ads->isNotEmpty())
            <section class="space-y-4">
                <h2 class="font-display font-bold text-xl text-[#171717]">Sponsored Highlights</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($ads as $ad)
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-2">
                            <span class="inline-flex rounded-full bg-[#171717] text-[#FFD900] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider">Sponsored</span>
                            <h3 class="font-display font-bold text-lg text-[#171717]">{{ $ad->title }}</h3>
                            @if ($ad->description)
                                <p class="text-sm text-[#777777]">{{ $ad->description }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="space-y-4">
            <h2 class="font-display font-bold text-xl text-[#171717]">Active Campaigns</h2>
            @if ($campaigns->isEmpty())
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 text-sm text-[#777777]">No active campaigns right now.</div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($campaigns as $campaign)
                        <a href="{{ route('campaigns.show', $campaign->code) }}" class="block rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm hover:border-[#171717] transition space-y-2">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">{{ str_replace('_', ' ', $campaign->campaign_type) }}</div>
                            <h3 class="font-display font-bold text-lg text-[#171717]">{{ $campaign->name }}</h3>
                            <p class="text-xs text-[#777777]">{{ $campaign->description }}</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="space-y-4">
            <h2 class="font-display font-bold text-xl text-[#171717]">Available Vouchers</h2>
            @if ($vouchers->isEmpty())
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 text-sm text-[#777777]">No public vouchers available right now.</div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($vouchers as $voucher)
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-1.5">
                            <div class="font-mono text-sm font-bold text-[#171717]">{{ $voucher->code }}</div>
                            <div class="text-sm font-semibold text-[#171717]">{{ $voucher->name }}</div>
                            <div class="text-xs text-[#777777]">
                                {{ $voucher->free_delivery ? 'Free Delivery' : ($voucher->discount_type === 'percentage' ? $voucher->discount_value.'% off' : number_format((float) $voucher->discount_value).' MMK off') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-public-layout>
