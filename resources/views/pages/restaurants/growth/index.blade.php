<x-restaurant-layout title="Business Growth — HuHu Partner" active-nav="growth">
    <div x-data="{
        loading: true,
        error: null,
        data: null,
        async load() {
            this.loading = true;
            try {
                const res = await fetch('{{ route('restaurant.growth.overview') }}', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Failed to load Business Growth data.');
                const json = await res.json();
                this.data = json.data;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        }
    }" x-init="load()" class="space-y-6">
        <header>
            <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Business Growth</h1>
            <p class="mt-1 text-sm text-[#777777]">Promote your restaurant with ads, join commercial collaborations, sponsor campaigns, and manage offers.</p>
        </header>

        <div x-show="error" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <div x-show="!loading && data" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">My Advertisements</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="data.advertisements.length"></div>
                <p class="mt-1 text-xs text-[#777777]" x-text="data.advertising_packages.length + ' packages available'"></p>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Collaborations &amp; Proposals</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="data.collaboration_invitations.length + ' / ' + data.collaboration_proposals.length"></div>
                <p class="mt-1 text-xs text-[#777777]">Invitations / Submitted proposals</p>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Sponsorships &amp; Campaigns</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="data.sponsorships.length + ' / ' + data.campaign_invitations.length"></div>
                <p class="mt-1 text-xs text-[#777777]">Sponsorships / Campaign invites</p>
            </div>
        </div>
    </div>
</x-restaurant-layout>
