<x-admin-layout title="Business Growth — Admin" active-nav="growth">
    <div x-data="{
        loading: true,
        error: null,
        summary: null,
        async load() {
            this.loading = true;
            try {
                const res = await fetch('{{ route('admin.growth.analytics') }}', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Failed to load Business Growth analytics.');
                const json = await res.json();
                this.summary = json.data;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        }
    }" x-init="load()" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Business Growth Management</h1>
                <p class="mt-1 text-sm text-[#777777]">Advertisements, Collaborations, Sponsorships, Promotional Campaigns &amp; Live Performance.</p>
            </div>
            <button type="button" @click="load()" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold">Refresh</button>
        </div>

        <div x-show="error" x-cloak class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <div x-show="!loading && summary" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Active Ads</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.advertisements.active + ' / ' + summary.advertisements.total"></div>
                <div class="mt-1 text-xs text-[#777777]" x-text="'Impressions: ' + summary.advertisements.impressions + ' • CTR: ' + summary.advertisements.ctr_pct + '%'"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Collaborations</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.collaborations.active + ' / ' + summary.collaborations.total"></div>
                <div class="mt-1 text-xs text-[#777777]">Active commercial partnerships</div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Sponsorship Funding</div>
                <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="Number(summary.sponsorships.received_funding || 0).toLocaleString() + ' MMK'"></div>
                <div class="mt-1 text-xs text-[#777777]" x-text="'Consumed: ' + Number(summary.sponsorships.consumed_funding || 0).toLocaleString() + ' MMK (' + summary.sponsorships.utilization_pct + '%)'"></div>
            </div>
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Promotional Campaigns</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary.campaigns.active + ' / ' + summary.campaigns.total"></div>
                <div class="mt-1 text-xs text-[#777777]">Active vs total campaigns</div>
            </div>
        </div>
    </div>
</x-admin-layout>
