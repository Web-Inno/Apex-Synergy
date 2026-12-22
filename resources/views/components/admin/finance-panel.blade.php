@props(['autoLoad' => false])

@php
    $adminUser = auth()->user();
    $canApproveRestaurants = ($adminUser?->hasPermission('restaurants.approve') ?? false)
        && Route::has('admin.restaurants.commission-override');
@endphp

<div
    x-data="adminFinancePanel(@js([
        'summaryUrl' => Route::has('admin.finance.summary') ? route('admin.finance.summary') : '',
        'summaryExportUrl' => Route::has('admin.finance.summary.export') ? route('admin.finance.summary.export') : '',
        'ledgerUrl' => Route::has('admin.finance.ledger') ? route('admin.finance.ledger') : '',
        'ledgerExportUrl' => Route::has('admin.finance.ledger.export') ? route('admin.finance.ledger.export') : '',
        'reconciliationUrl' => Route::has('admin.finance.reconciliation') ? route('admin.finance.reconciliation') : '',
        'restaurantsUrl' => Route::has('admin.restaurants.index') ? route('admin.restaurants.index') : '',
        'commissionOverrideUrlTemplate' => Route::has('admin.restaurants.commission-override') ? route('admin.restaurants.commission-override', ['restaurant' => '__ID__']) : '',
        'canApproveRestaurants' => $canApproveRestaurants,
        'autoLoad' => (bool) $autoLoad,
    ]))"
    @admin-finance-activate.window="ensureLoaded()"
    class="space-y-6"
>
    {{-- Header & Sub-Navigation --}}
    <div class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
        <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                    Ledger &amp; Accounting
                </div>
                <h2 class="font-display font-bold text-2xl sm:text-3xl tracking-tight">Finance Reporting &amp; Reconciliation</h2>
                <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Live platform revenue summary, trial balance, double-entry ledger, reconciliation checks, and restaurant commission overrides.</p>
            </div>

            <div class="flex flex-wrap gap-2 rounded-2xl bg-white/5 border border-white/10 p-2 backdrop-blur-sm" role="tablist" aria-label="Finance Sections">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="section === 'summary'"
                    @click="switchSection('summary')"
                    :class="section === 'summary' ? 'bg-gradient-to-b from-[#FFE347] to-[#FFD900] text-[#171717] shadow-[0_3px_0_#C89F00]' : 'bg-white/10 text-white/85 hover:bg-white/20'"
                    class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all"
                >
                    Platform Summary &amp; Trial Balance
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="section === 'ledger'"
                    @click="switchSection('ledger')"
                    :class="section === 'ledger' ? 'bg-gradient-to-b from-[#FFE347] to-[#FFD900] text-[#171717] shadow-[0_3px_0_#C89F00]' : 'bg-white/10 text-white/85 hover:bg-white/20'"
                    class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all"
                >
                    Financial Ledger
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="section === 'reconciliation'"
                    @click="switchSection('reconciliation')"
                    :class="section === 'reconciliation' ? 'bg-gradient-to-b from-[#FFE347] to-[#FFD900] text-[#171717] shadow-[0_3px_0_#C89F00]' : 'bg-white/10 text-white/85 hover:bg-white/20'"
                    class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all"
                >
                    Reconciliation
                </button>
                @if ($canApproveRestaurants)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="section === 'commissions'"
                        @click="switchSection('commissions')"
                        :class="section === 'commissions' ? 'bg-gradient-to-b from-[#FFE347] to-[#FFD900] text-[#171717] shadow-[0_3px_0_#C89F00]' : 'bg-white/10 text-white/85 hover:bg-white/20'"
                        class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all"
                    >
                        Commission Overrides
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Date Filter Bar for Summary & Reconciliation --}}
    <div x-show="section === 'summary' || section === 'reconciliation'" class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-4 sm:p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] flex flex-wrap items-end gap-3">
        <div>
            <label for="finance-from" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">From date</label>
            <input id="finance-from" type="date" x-model="filters.from" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
        </div>
        <div>
            <label for="finance-to" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">To date</label>
            <input id="finance-to" type="date" x-model="filters.to" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
        </div>
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                @click="section === 'summary' ? loadSummary() : loadReconciliation()"
                :disabled="loadingSummary || loadingReconciliation"
                class="rounded-xl bg-[#171717] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#2a2a2a] disabled:opacity-50"
            >
                <span x-text="section === 'reconciliation' ? (loadingReconciliation ? 'Running…' : 'Run Reconciliation') : (loadingSummary ? 'Loading…' : 'Apply Range')"></span>
            </button>
            <button
                type="button"
                @click="filters.from = ''; filters.to = ''; section === 'summary' ? loadSummary() : loadReconciliation()"
                class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8]"
            >
                All Time
            </button>
            <a
                x-show="section === 'summary' && summaryExportUrl"
                :href="buildExportUrl(summaryExportUrl, filters)"
                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100"
            >
                Export Excel (.xlsx)
            </a>
        </div>
    </div>

    {{-- SECTION 1: PLATFORM SUMMARY & TRIAL BALANCE --}}
    <section x-show="section === 'summary'" class="space-y-6">
        <div x-show="summaryError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700 flex items-center justify-between gap-3">
            <span x-text="summaryError"></span>
            <button type="button" @click="loadSummary()" class="rounded-lg border border-red-300 bg-white px-3 py-1 text-xs font-bold text-red-700">Retry</button>
        </div>

        <div x-show="loadingSummary" x-cloak class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <template x-for="i in 8" :key="i">
                <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            </template>
        </div>

        <div x-show="!loadingSummary && summary" x-cloak class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Gross Order Value</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(summary?.gross_order_value)"></div>
                    <div class="mt-1 text-xs text-[#777777]"><span x-text="summary?.completed_orders_count ?? 0"></span> completed orders</div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Commission Revenue</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(summary?.commission_revenue)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Platform order commissions</div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Subscription Revenue</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(summary?.subscription_revenue)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Paid restaurant plans</div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Net Platform Revenue</div>
                    <div class="mt-2 font-display font-bold text-2xl text-emerald-700" x-text="formatMoney(summary?.net_platform_revenue)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Delivery net: <span x-text="formatMoney(summary?.delivery_margin_net)"></span></div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Total Refunds</div>
                    <div class="mt-2 font-display font-bold text-2xl text-red-700" x-text="formatMoney(summary?.total_refunds)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Processed customer refunds</div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Payouts Processed</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(summary?.payouts_processed)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Completed partner settlements</div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Pending Payables</div>
                    <div class="mt-2 font-display font-bold text-lg text-[#171717]">
                        Rest: <span x-text="formatMoney(summary?.restaurant_payables_pending)"></span>
                    </div>
                    <div class="mt-1 text-xs text-[#777777]">Rider: <span x-text="formatMoney(summary?.rider_payables_pending)"></span></div>
                </div>
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">COD Cash Held Pending</div>
                    <div class="mt-2 font-display font-bold text-2xl text-amber-800" x-text="formatMoney(summary?.cod_cash_held_pending)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Awaiting rider remittance</div>
                </div>
            </div>

            {{-- Categorized Income & Financial Breakdown --}}
            <div x-show="summary?.income_breakdown?.categories?.length" class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                <div class="p-5 border-b border-[#ECE8DE] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display font-bold text-lg text-[#171717]">Categorized Financial Breakdown</h3>
                        <p class="text-xs text-[#777777]">Platform income streams separated from gross order cashflow and pass-through tax liabilities.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 font-bold text-emerald-800">
                            Gross Revenue: <span x-text="formatMoney(summary?.gross_platform_revenue)"></span>
                        </span>
                        <span class="rounded-full bg-amber-50 border border-amber-200 px-3 py-1 font-bold text-amber-800">
                            Net Tax Payable: <span x-text="formatMoney(summary?.net_tax_payable)"></span>
                        </span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                        <thead class="bg-[#FFFDF8]">
                            <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                <th class="px-4 py-3 font-bold">Category</th>
                                <th class="px-4 py-3 font-bold">Classification</th>
                                <th class="px-4 py-3 font-bold">Description</th>
                                <th class="px-4 py-3 font-bold text-right">Amount</th>
                                <th class="px-4 py-3 font-bold text-right">Ledger</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE]">
                            <template x-for="cat in (summary?.income_breakdown?.categories || [])" :key="cat.key">
                                <tr class="hover:bg-[#FFFDF8]">
                                    <td class="px-4 py-3 font-bold text-[#171717]" x-text="cat.label"></td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold" :class="natureBadgeClass(cat.nature)" x-text="natureLabel(cat.nature)"></span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-[#666666]" x-text="cat.description"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#171717]" x-text="formatMoney(cat.amount)"></td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" @click="openLedgerCategory(cat.key)" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717] hover:bg-[#FFFBE6]">
                                            View Entries &rarr;
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Trial Balance Table --}}
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                <div class="p-5 border-b border-[#ECE8DE] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display font-bold text-lg text-[#171717]">General Ledger Trial Balance</h3>
                        <p class="text-xs text-[#777777]">Double-entry debit and credit totals directly from the accounting service.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span
                            class="inline-flex rounded-full border px-3 py-1 font-bold"
                            :class="trialBalance?.is_balanced ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'"
                            x-text="trialBalance?.is_balanced ? 'Balanced' : 'Out of Balance'"
                        ></span>
                        <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1 font-semibold text-[#171717]">
                            Debits: <span x-text="formatMoney(trialBalance?.total_debits)"></span>
                        </span>
                        <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-1 font-semibold text-[#171717]">
                            Credits: <span x-text="formatMoney(trialBalance?.total_credits)"></span>
                        </span>
                    </div>
                </div>

                <div x-show="!trialBalance?.accounts || trialBalance.accounts.length === 0" class="p-6 text-center text-sm text-[#777777]">
                    No posted journal accounts for the selected period.
                </div>

                <div x-show="trialBalance?.accounts && trialBalance.accounts.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                        <thead class="bg-[#FFFDF8]">
                            <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                <th class="px-4 py-3 font-bold">Account Code</th>
                                <th class="px-4 py-3 font-bold">Account Name</th>
                                <th class="px-4 py-3 font-bold text-right">Debit</th>
                                <th class="px-4 py-3 font-bold text-right">Credit</th>
                                <th class="px-4 py-3 font-bold text-right">Net Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE]">
                            <template x-for="acct in (trialBalance?.accounts || [])" :key="acct.account_code">
                                <tr class="hover:bg-[#FFFDF8]">
                                    <td class="px-4 py-3 font-mono text-xs font-bold text-[#171717]" x-text="acct.account_code"></td>
                                    <td class="px-4 py-3 text-sm font-medium text-[#171717]" x-text="acct.account_name"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs text-[#171717]" x-text="formatMoney(acct.debit)"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs text-[#171717]" x-text="formatMoney(acct.credit)"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#171717]" x-text="formatMoney(acct.net_balance)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: FINANCIAL LEDGER --}}
    <section x-show="section === 'ledger'" x-cloak class="space-y-4">
        <form @submit.prevent="loadLedger(1)" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label for="ledger-category" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Category</label>
                <select id="ledger-category" x-model="ledgerFilters.category" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm">
                    <option value="">All Categories</option>
                    <option value="order">Order Cashflow</option>
                    <option value="commission">Commission</option>
                    <option value="subscription">Subscription</option>
                    <option value="delivery">Delivery Margin</option>
                    <option value="growth">Growth &amp; Ads</option>
                    <option value="tax">Tax</option>
                    <option value="payout">Partner Payables &amp; Payouts</option>
                    <option value="contra_revenue">Refunds &amp; Subsidies</option>
                </select>
            </div>
            <div>
                <label for="ledger-type" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Transaction Type</label>
                <input id="ledger-type" type="text" x-model="ledgerFilters.transaction_type" placeholder="e.g. commission, refund" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
            </div>
            <div>
                <label for="ledger-from" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">From</label>
                <input id="ledger-from" type="date" x-model="ledgerFilters.from" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
            </div>
            <div>
                <label for="ledger-to" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">To</label>
                <input id="ledger-to" type="date" x-model="ledgerFilters.to" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
            </div>
            <div>
                <label for="ledger-restaurant" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Restaurant ID</label>
                <input id="ledger-restaurant" type="number" min="1" x-model="ledgerFilters.restaurant_profile_id" placeholder="Optional ID" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="loadingLedger" class="rounded-xl bg-[#171717] px-4 py-2.5 text-xs font-bold text-white">Filter</button>
                <button type="button" @click="resetLedgerFilters()" class="rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2.5 text-xs font-bold text-[#171717]">Reset</button>
                <a
                    x-show="ledgerExportUrl"
                    :href="buildExportUrl(ledgerExportUrl, ledgerFilters)"
                    class="inline-flex items-center rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100"
                >
                    Export Excel
                </a>
            </div>
        </form>

        <div x-show="ledgerError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" x-text="ledgerError"></div>

        <div x-show="loadingLedger" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading financial ledger…</div>

        <div x-show="!loadingLedger && ledgerItems.length === 0 && !ledgerError" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">
            No financial transactions match the current filter.
        </div>

        <div x-show="!loadingLedger && ledgerItems.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Reference</th>
                            <th class="px-4 py-3 font-bold">Category</th>
                            <th class="px-4 py-3 font-bold">Type</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold text-right">Amount</th>
                            <th class="px-4 py-3 font-bold">Entities</th>
                            <th class="px-4 py-3 font-bold">Occurred</th>
                            <th class="px-4 py-3 font-bold">Journal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="tx in ledgerItems" :key="tx.id">
                            <tr class="align-top hover:bg-[#FFFDF8]">
                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs font-bold text-[#171717]" x-text="tx.reference || `#${tx.id}`"></div>
                                    <div class="text-[11px] text-[#777777]" x-show="tx.order_id" x-text="`Order #${tx.order_id}`"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border border-[#DCD6C8] bg-[#FFFDF8] px-2.5 py-0.5 text-[11px] font-bold text-[#171717]" x-text="tx.category_label || label(tx.category || 'other')"></span>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#171717]" x-text="label(tx.transaction_type)"></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold" :class="statusClass(tx.status)" x-text="label(tx.status)"></span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#171717]" x-text="formatMoney(tx.amount, tx.currency || 'MMK')"></td>
                                <td class="px-4 py-3 text-xs text-[#777777]">
                                    <div x-show="tx.restaurant_profile_id" x-text="`Restaurant #${tx.restaurant_profile_id}`"></div>
                                    <div x-show="tx.rider_id" x-text="`Rider #${tx.rider_id}`"></div>
                                    <div x-show="!tx.restaurant_profile_id && !tx.rider_id">—</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-[#777777]" x-text="formatDateTime(tx.occurred_at || tx.created_at)"></td>
                                <td class="px-4 py-3">
                                    <button
                                        type="button"
                                        x-show="tx.journal_entry?.lines?.length"
                                        @click="expandedTxId = expandedTxId === tx.id ? null : tx.id"
                                        class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717] hover:bg-[#FFFBE6]"
                                        x-text="expandedTxId === tx.id ? 'Hide lines' : `Lines (${tx.journal_entry?.lines?.length || 0})`"
                                    ></button>
                                    <span x-show="!tx.journal_entry?.lines?.length" class="text-xs text-[#999999]">—</span>
                                    <div x-show="expandedTxId === tx.id" x-cloak class="mt-2 rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-2.5 space-y-1 text-[11px]">
                                        <template x-for="line in (tx.journal_entry?.lines || [])" :key="line.id">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="font-mono text-[#171717]" x-text="`${line.account_code} ${line.account_name || ''}`"></span>
                                                <span class="font-mono font-bold text-[#171717]" x-text="Number(line.debit) > 0 ? `DR ${formatMoney(line.debit)}` : `CR ${formatMoney(line.credit)}`"></span>
                                            </div>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-[#ECE8DE] bg-[#FFFDF8] flex flex-wrap items-center justify-between gap-2 text-xs text-[#777777]">
                <span>Showing <strong x-text="ledgerMeta.from"></strong>–<strong x-text="ledgerMeta.to"></strong> of <strong x-text="ledgerMeta.total"></strong> transactions</span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="loadLedger(ledgerMeta.current_page - 1)" :disabled="ledgerMeta.current_page <= 1 || loadingLedger" class="rounded-lg border border-[#DCD6C8] bg-white px-3 py-1.5 font-bold text-[#171717] disabled:opacity-40">Previous</button>
                    <span>Page <strong x-text="ledgerMeta.current_page"></strong> / <strong x-text="ledgerMeta.last_page"></strong></span>
                    <button type="button" @click="loadLedger(ledgerMeta.current_page + 1)" :disabled="ledgerMeta.current_page >= ledgerMeta.last_page || loadingLedger" class="rounded-lg border border-[#DCD6C8] bg-white px-3 py-1.5 font-bold text-[#171717] disabled:opacity-40">Next</button>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 3: RECONCILIATION --}}
    <section x-show="section === 'reconciliation'" x-cloak class="space-y-5">
        <div x-show="reconciliationError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" x-text="reconciliationError"></div>

        <div x-show="loadingReconciliation" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Running reconciliation checks…</div>

        <div x-show="!loadingReconciliation && reconciliation" x-cloak class="space-y-5">
            <div
                class="rounded-[24px] border p-5 flex flex-wrap items-center justify-between gap-4"
                :class="reconciliation?.is_clean ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900'"
            >
                <div>
                    <div class="font-display font-bold text-lg" x-text="reconciliation?.is_clean ? 'Reconciliation Clean — No Discrepancies Found' : 'Attention Required — Discrepancies Detected'"></div>
                    <div class="text-xs opacity-80 mt-0.5">
                        Generated: <span x-text="formatDateTime(reconciliation?.generated_at)"></span>
                    </div>
                </div>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-extrabold border border-current/20" x-text="`${reconciliation?.summary?.discrepancy_count ?? 0} discrepancy(ies)`"></span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Orders Checked</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="reconciliation?.summary?.completed_orders_checked ?? 0"></div>
                </div>
                <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">COD Remittances</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="reconciliation?.summary?.cod_remittances_checked ?? 0"></div>
                </div>
                <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Refunds Checked</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="reconciliation?.summary?.processed_refunds_checked ?? 0"></div>
                </div>
                <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Settlements</div>
                    <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="reconciliation?.summary?.settlements_checked ?? 0"></div>
                </div>
                <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Discrepancies</div>
                    <div class="mt-1 font-display font-bold text-2xl text-red-700" x-text="reconciliation?.summary?.discrepancy_count ?? 0"></div>
                </div>
                <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Unresolved Cash</div>
                    <div class="mt-1 font-display font-bold text-2xl text-amber-800" x-text="reconciliation?.summary?.unresolved_cash_liability_count ?? 0"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <h3 class="font-display font-bold text-base text-[#171717]">Discrepancies (<span x-text="reconciliation?.discrepancies?.length ?? 0"></span>)</h3>
                    <div x-show="!reconciliation?.discrepancies || reconciliation.discrepancies.length === 0" class="text-xs text-[#777777]">No accounting discrepancies found.</div>
                    <div class="space-y-2 max-h-80 overflow-y-auto">
                        <template x-for="(item, idx) in (reconciliation?.discrepancies || [])" :key="idx">
                            <div class="rounded-xl border border-red-200 bg-red-50/70 p-3 text-xs space-y-1">
                                <div class="font-bold text-red-800" x-text="label(item.type || item.code || 'Discrepancy')"></div>
                                <div class="text-red-700" x-text="item.message || JSON.stringify(item)"></div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <h3 class="font-display font-bold text-base text-[#171717]">Unresolved Cash Liabilities (<span x-text="reconciliation?.unresolved_cash_liabilities?.length ?? 0"></span>)</h3>
                    <div x-show="!reconciliation?.unresolved_cash_liabilities || reconciliation.unresolved_cash_liabilities.length === 0" class="text-xs text-[#777777]">No unresolved COD rider liabilities.</div>
                    <div class="space-y-2 max-h-80 overflow-y-auto">
                        <template x-for="(item, idx) in (reconciliation?.unresolved_cash_liabilities || [])" :key="idx">
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-xs flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-[#171717]" x-text="item.reference || `Order #${item.order_id || idx + 1}`"></div>
                                    <div class="text-[#777777]" x-text="item.rider_id ? `Rider #${item.rider_id}` : (item.status || '')"></div>
                                </div>
                                <span class="font-mono font-bold text-amber-900" x-text="formatMoney(item.amount ?? item.expected_amount)"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 4: RESTAURANT COMMISSION OVERRIDE --}}
    @if ($canApproveRestaurants)
        <section x-show="section === 'commissions'" x-cloak class="space-y-4">
            <form @submit.prevent="loadRestaurants()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[220px]">
                    <label for="comm-search" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Find Restaurant</label>
                    <input id="comm-search" type="search" x-model="restaurantSearch" placeholder="Search by restaurant name or slug" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
                </div>
                <button type="submit" :disabled="loadingRestaurants" class="rounded-xl bg-[#171717] px-4 py-2.5 text-xs font-bold text-white">Search</button>
            </form>

            <div x-show="commissionFeedback" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" x-text="commissionFeedback"></div>
            <div x-show="commissionError || restaurantError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="commissionError || restaurantError"></div>

            <div x-show="loadingRestaurants" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading restaurants…</div>

            <div x-show="!loadingRestaurants && restaurants.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                        <thead class="bg-[#FFFDF8]">
                            <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                <th class="px-4 py-3 font-bold">Restaurant</th>
                                <th class="px-4 py-3 font-bold">Base Rate</th>
                                <th class="px-4 py-3 font-bold">Current Override</th>
                                <th class="px-4 py-3 font-bold">Set Override (%)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE]">
                            <template x-for="rest in restaurants" :key="rest.id">
                                <tr class="align-middle">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#171717]" x-text="rest.name"></div>
                                        <div class="text-xs text-[#777777]" x-text="`ID #${rest.id} • ${rest.approval_status}`"></div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-[#171717]" x-text="rest.commission_rate !== null && rest.commission_rate !== undefined ? `${rest.commission_rate}%` : 'Plan default'"></td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                            :class="rest.commission_rate_override !== null && rest.commission_rate_override !== undefined ? 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]' : 'bg-neutral-100 text-neutral-600 border-neutral-200'"
                                            x-text="rest.commission_rate_override !== null && rest.commission_rate_override !== undefined ? `${rest.commission_rate_override}%` : 'None'"
                                        ></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input
                                                type="number"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                x-model="commissionDrafts[rest.id]"
                                                placeholder="0 - 100"
                                                class="w-28 rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs"
                                            />
                                            <button
                                                type="button"
                                                @click="saveCommissionOverride(rest, false)"
                                                :disabled="busyKey === `commission-${rest.id}`"
                                                class="rounded-xl bg-[#171717] px-3 py-1.5 text-xs font-bold text-[#FFD900] disabled:opacity-50"
                                            >Save</button>
                                            <button
                                                type="button"
                                                x-show="rest.commission_rate_override !== null && rest.commission_rate_override !== undefined"
                                                @click="saveCommissionOverride(rest, true)"
                                                :disabled="busyKey === `commission-${rest.id}`"
                                                class="rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 disabled:opacity-50"
                                            >Clear</button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
