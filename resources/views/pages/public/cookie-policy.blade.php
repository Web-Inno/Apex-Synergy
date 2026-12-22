@php
    $pageTitle = $data['title'] ?? 'Cookie Policy';
    $pageVersion = $data['version'] ?? ($site['policy_version'] ?? config('cookie_consent.policy_version', '1.0.0'));
    $pageContent = $data['content'] ?? 'Demo cookie policy placeholder. Replace with reviewed legal text before production launch.';
    $faqs = $data['faqs'] ?? [];
@endphp

<x-public-layout :title="$pageTitle . ' — ' . ($site['site_name'] ?? 'HuHu Food Delivery')" active-nav="cookie-policy">
    <section class="relative overflow-hidden bg-[#FFD900]">
        <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-10 pt-12 pb-14">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/90 px-4 py-1.5 text-xs font-bold text-[#171717] shadow-sm mb-4">
                <span>Version {{ $pageVersion }}</span>
            </span>
            <h1 class="font-display font-bold text-3xl sm:text-5xl text-[#171717] tracking-tight">
                {{ $pageTitle }}
            </h1>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-10 space-y-8">
            <article class="rounded-[28px] bg-white border border-[#ECE8DE] p-7 sm:p-10 shadow-sm text-[#171717]/85 leading-relaxed whitespace-pre-line">
                {{ $pageContent }}
            </article>

            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900]/70 p-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-semibold text-[#171717]">
                    You can review, update, or withdraw your optional cookie preferences at any time.
                </p>
                <button
                    type="button"
                    x-data
                    @click="$store.cookieConsent.openSettings()"
                    class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-extrabold text-[#FFD900] hover:bg-[#2A2A2A]"
                >
                    Manage Cookie Settings
                </button>
            </div>

            @if (! empty($faqs))
                <div class="space-y-3">
                    <h2 class="font-display font-bold text-2xl text-[#171717]">Policy FAQs</h2>
                    @foreach ($faqs as $faq)
                        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-5">
                            <div class="font-display font-bold text-base text-[#171717]">{{ $faq['question'] }}</div>
                            <p class="mt-2 text-sm text-[#777777] leading-relaxed">{{ $faq['answer'] }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-public-layout>
