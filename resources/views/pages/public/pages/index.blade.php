<x-public-layout title="Information & Policies — HuHu Food Delivery">
    <section class="relative overflow-hidden bg-[#FFD900]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-10 py-12 sm:py-16">
            <h1 class="font-display font-bold text-3xl sm:text-5xl tracking-tight">Information &amp; Policies</h1>
            <p class="mt-3 text-[#171717]/75">Read our published information and policies.</p>
        </div>
    </section>
    <section class="py-10 sm:py-14">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-10 grid gap-4 sm:grid-cols-2">
            @forelse ($pages as $page)
                <a href="{{ route('pages.show', $page->slug) }}" class="block rounded-2xl bg-white border border-[#ECE8DE] p-6 hover:border-[#FFD900] hover:shadow-sm transition">
                    <h2 class="font-display font-bold text-lg">{{ $page->title }}</h2>
                    @if ($page->meta_description)
                        <p class="mt-2 text-sm text-[#777777]">{{ $page->meta_description }}</p>
                    @endif
                </a>
            @empty
                <p class="text-sm text-[#777777]">No public pages are currently available.</p>
            @endforelse
        </div>
    </section>
</x-public-layout>
