<x-public-layout :title="$data['title'] . ' — HuHu Food Delivery'">
    <section class="relative overflow-hidden bg-[#FFD900]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-10 py-12 sm:py-16">
            <span class="inline-flex rounded-full bg-white/90 px-4 py-1.5 text-xs font-bold shadow-sm mb-4">
                Version {{ $data['version'] }}
            </span>
            <h1 class="font-display font-bold text-3xl sm:text-5xl tracking-tight">{{ $data['title'] }}</h1>
            @if (! empty($data['meta_description']))
                <p class="mt-3 max-w-2xl text-[#171717]/75">{{ $data['meta_description'] }}</p>
            @endif
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-10 space-y-8">
            <article class="rounded-[28px] bg-white border border-[#ECE8DE] p-7 sm:p-10 shadow-sm text-[#171717]/85 leading-relaxed whitespace-pre-line">{{ $data['content'] }}</article>
            @if ($data['faqs']->isNotEmpty())
                <section class="space-y-3" aria-labelledby="page-faqs">
                    <h2 id="page-faqs" class="font-display font-bold text-2xl">Frequently Asked Questions</h2>
                    @foreach ($data['faqs'] as $faq)
                        <article class="rounded-2xl bg-white border border-[#ECE8DE] p-5">
                            <h3 class="font-display font-bold">{{ $faq->question }}</h3>
                            <p class="mt-2 text-sm text-[#777777] leading-relaxed whitespace-pre-line">{{ $faq->answer }}</p>
                        </article>
                    @endforeach
                </section>
            @endif
        </div>
    </section>
</x-public-layout>
