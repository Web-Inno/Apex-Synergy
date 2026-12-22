@php
    $displays = \App\Models\GrowthPublicDisplay::query()
        ->eligibleForPublic()
        ->orderByDesc('priority')
        ->orderByDesc('id')
        ->get();

    $banners = $displays->where('placement', \App\Models\GrowthPublicDisplay::PLACEMENT_HOMEPAGE_BANNER);
    $sponsors = $displays->where('placement', \App\Models\GrowthPublicDisplay::PLACEMENT_HOMEPAGE_SPONSOR);
    $collabs = $displays->where('placement', \App\Models\GrowthPublicDisplay::PLACEMENT_HOMEPAGE_COLLABORATION);
    $promos = $displays->where('placement', \App\Models\GrowthPublicDisplay::PLACEMENT_PUBLIC_PROMOTIONAL);
@endphp

@if ($displays->isNotEmpty())
    <section id="growth-featured" class="py-10 sm:py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        @if ($banners->isNotEmpty())
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717]">Sponsored Promotions</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach ($banners as $item)
                        <div class="rounded-[24px] overflow-hidden bg-white border border-[#ECE8DE] shadow-sm flex flex-col">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" class="w-full h-44 object-cover" />
                            <div class="p-5 space-y-2 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="text-[11px] font-bold uppercase text-[#777777]">{{ $item->business_name }} · {{ str_replace('_', ' ', $item->display_type) }}</div>
                                    <h3 class="font-display font-bold text-lg text-[#171717]">{{ $item->title }}</h3>
                                    @if ($item->description)
                                        <p class="mt-1 text-xs text-[#555555]">{{ $item->description }}</p>
                                    @endif
                                </div>
                                @if ($item->destination_url)
                                    <a href="{{ $item->destination_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center text-xs font-extrabold text-[#171717] underline">Visit Partner &rarr;</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($sponsors->isNotEmpty())
            <div class="space-y-4">
                <h2 class="font-display font-bold text-2xl text-[#171717]">Official Sponsors</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($sponsors as $item)
                        <div class="rounded-[22px] bg-white border border-[#ECE8DE] p-4 shadow-sm space-y-2">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->business_name }}" class="w-full h-28 object-contain rounded-xl bg-[#FFFDF8] p-2" />
                            <div class="font-bold text-sm text-[#171717]">{{ $item->business_name }}</div>
                            <div class="text-xs text-[#555555]">{{ $item->title }}</div>
                            @if ($item->destination_url)
                                <a href="{{ $item->destination_url }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs font-bold text-[#171717] underline">Learn more &rarr;</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($collabs->isNotEmpty() || $promos->isNotEmpty())
            <div class="space-y-4">
                <h2 class="font-display font-bold text-2xl text-[#171717]">Partner Collaborations</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($collabs->merge($promos) as $item)
                        <div class="rounded-[22px] bg-white border border-[#ECE8DE] p-4 shadow-sm space-y-2">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->title }}" class="w-full h-32 object-cover rounded-xl" />
                            <div class="text-[11px] font-bold uppercase text-[#777777]">{{ $item->business_name }}</div>
                            <div class="font-bold text-base text-[#171717]">{{ $item->title }}</div>
                            @if ($item->description)
                                <p class="text-xs text-[#555555]">{{ $item->description }}</p>
                            @endif
                            @if ($item->destination_url)
                                <a href="{{ $item->destination_url }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs font-bold text-[#171717] underline">Explore &rarr;</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endif
