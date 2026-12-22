@props([
    'settlementsUrl',
    'preferenceUrl',
    'payoutAccountsUrl',
    'isBiker' => false,
])

<section
    x-data="{
        loading: true,
        savingFreq: false,
        overview: null,
        settlements: [],
        selectedFreq: '',
        msg: '',
        err: '',
        init() {
            this.load();
        },
        async load() {
            this.loading = true;
            this.err = '';
            try {
                const res = await window.axios.get(@js($settlementsUrl), { headers: { Accept: 'application/json' } });
                this.overview = res.data?.overview || null;
                this.settlements = res.data?.data?.data || [];
                this.selectedFreq = this.overview?.pending_frequency || this.overview?.current_frequency || '';
            } catch (e) {
                this.err = e?.response?.data?.message || 'Unable to load settlement overview.';
            } finally {
                this.loading = false;
            }
        },
        async saveFrequency() {
            if (!this.selectedFreq || this.savingFreq) return;
            this.savingFreq = true;
            this.msg = '';
            this.err = '';
            try {
                await window.axios.patch(@js($preferenceUrl), { frequency: this.selectedFreq }, { headers: { Accept: 'application/json' } });
                this.msg = 'Settlement frequency preference updated for next cycle.';
                await this.load();
            } catch (e) {
                this.err = e?.response?.data?.message || 'Unable to update settlement frequency.';
            } finally {
                this.savingFreq = false;
            }
        },
        money(val) {
            return Number(val || 0).toLocaleString() + ' MMK';
        },
    }"
    class="rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] space-y-5"
>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-xl text-[#171717]">Settlement &amp; Payout Overview</h2>
            <p class="text-xs text-[#777777]">Available unsettled balance, payout threshold, preferred receiving account, and settlement cycles.</p>
        </div>
        <a href="{{ $payoutAccountsUrl }}" class="self-start rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">
            Manage Payout Accounts &rarr;
        </a>
    </div>

    <div x-show="msg" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3 text-xs font-bold text-[#171717]" x-text="msg"></div>
    <div x-show="err" x-cloak role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-3 text-xs font-bold text-red-700" x-text="err"></div>

    <div x-show="!loading && overview" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Available Balance</div>
            <div class="mt-1 font-display font-bold text-xl text-[#171717]" x-text="money(overview.available_balance)"></div>
            <div x-show="overview.below_minimum" class="mt-1 text-[11px] text-amber-700 font-semibold" x-text="'Below min threshold (' + money(overview.minimum_payout_amount) + ') — carried forward'"></div>
        </div>
        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Pending Settlements</div>
            <div class="mt-1 font-display font-bold text-xl text-[#171717]" x-text="money(overview.pending_settlement_amount)"></div>
        </div>
        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Total Paid</div>
            <div class="mt-1 font-display font-bold text-xl text-emerald-700" x-text="money(overview.total_paid_amount)"></div>
        </div>
        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Preferred Account</div>
            <div class="mt-1 text-xs font-bold text-[#171717]" x-text="overview.preferred_account ? (overview.preferred_account.provider_name + ' • ' + overview.preferred_account.masked_number) : 'No approved default account'"></div>
        </div>
    </div>

    @if ($isBiker)
        <div x-show="overview?.cod_blocked" x-cloak class="rounded-2xl bg-amber-50 border border-amber-200 p-3 text-xs font-bold text-amber-900" x-text="'COD remittance required (' + money(overview?.unremitted_cod_amount) + ' outstanding) before payout generation.'"></div>
    @endif

    <div x-show="!loading && overview" x-cloak class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div class="space-y-1">
            <div class="text-xs font-bold text-[#171717]">
                Settlement Frequency:
                <span class="uppercase text-emerald-700" x-text="overview.current_frequency"></span>
                <span x-show="overview.pending_frequency" class="text-amber-700" x-text="' (Changing to ' + overview.pending_frequency.toUpperCase() + ' next cycle)'"></span>
            </div>
            <div class="text-[11px] text-[#777777]" x-text="'Next cycle starts: ' + (overview.next_cycle_start ? new Date(overview.next_cycle_start).toLocaleDateString() : '—') + ' • Min payout: ' + money(overview.minimum_payout_amount)"></div>
        </div>

        <form @submit.prevent="saveFrequency()" class="flex items-center gap-2">
            <select x-model="selectedFreq" class="rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-xs font-bold">
                <template x-for="f in (overview.allowed_frequencies || [])" :key="f">
                    <option :value="f" x-text="f.toUpperCase()"></option>
                </template>
            </select>
            <button type="submit" :disabled="savingFreq" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 text-xs font-bold disabled:opacity-50">
                Save Preference
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
            <thead>
                <tr class="text-left text-[11px] uppercase tracking-wider text-[#777777]">
                    <th class="py-2.5 pr-4">Reference</th>
                    <th class="py-2.5 pr-4">Cycle</th>
                    <th class="py-2.5 pr-4">Gross</th>
                    <th class="py-2.5 pr-4">Net Payable</th>
                    <th class="py-2.5 pr-4">Status</th>
                    <th class="py-2.5">Paid Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#ECE8DE]">
                <template x-if="!loading && settlements.length === 0">
                    <tr><td colspan="6" class="py-4 text-center text-[#777777]">No settlements generated yet.</td></tr>
                </template>
                <template x-for="s in settlements" :key="s.id">
                    <tr>
                        <td class="py-2.5 pr-4 font-mono font-bold text-[#171717]" x-text="s.reference"></td>
                        <td class="py-2.5 pr-4 capitalize text-[#555555]" x-text="s.frequency || 'manual'"></td>
                        <td class="py-2.5 pr-4 text-[#555555]" x-text="money(s.gross_amount > 0 ? s.gross_amount : s.amount)"></td>
                        <td class="py-2.5 pr-4 font-bold text-[#171717]" x-text="money(s.net_payable > 0 ? s.net_payable : s.amount)"></td>
                        <td class="py-2.5 pr-4 capitalize font-bold text-[#171717]" x-text="String(s.status || '').replace(/_/g, ' ')"></td>
                        <td class="py-2.5 text-[#777777]" x-text="s.paid_at ? new Date(s.paid_at).toLocaleDateString() : '—'"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</section>
