@props(['autoLoad' => false])

@php
    $adminUser = auth()->user();
    $canManageRules = ($adminUser?->hasPermission('settings.manage') ?? false) && Route::has('admin.tax-rules.index');
    $canViewReports = ($adminUser?->hasPermission('reports.view') ?? false) && Route::has('admin.tax.summary');
    $canManageRemittances = ($adminUser?->hasPermission('settlements.manage') ?? false) && Route::has('admin.tax.remittances.store');
@endphp

<div
    x-data="adminTaxPanel(@js([
        'rulesUrl' => Route::has('admin.tax-rules.index') ? route('admin.tax-rules.index') : '',
        'storeRuleUrl' => Route::has('admin.tax-rules.store') ? route('admin.tax-rules.store') : '',
        'updateRuleUrlTemplate' => Route::has('admin.tax-rules.update') ? route('admin.tax-rules.update', ['taxRule' => '__ID__']) : '',
        'summaryUrl' => Route::has('admin.tax.summary') ? route('admin.tax.summary') : '',
        'remittanceUrl' => Route::has('admin.tax.remittances.store') ? route('admin.tax.remittances.store') : '',
        'canManageRules' => $canManageRules,
        'canViewReports' => $canViewReports,
        'canManageRemittances' => $canManageRemittances,
        'autoLoad' => (bool) $autoLoad,
    ]))"
    @admin-tax-activate.window="ensureLoaded()"
    class="space-y-6"
>
    <div class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
        <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                    Compliance &amp; Tax Rules
                </div>
                <h2 class="font-display font-bold text-2xl sm:text-3xl tracking-tight">Tax Setup &amp; Remittance</h2>
                <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Configure tax rules &amp; transaction scopes, monitor accrued tax liabilities, and record tax remittances.</p>
            </div>

            <div class="flex flex-wrap gap-2.5 rounded-2xl bg-white/5 border border-white/10 p-2 backdrop-blur-sm shrink-0">
                @if ($canViewReports)
                    <button type="button" @click="loadSummary()" :disabled="loadingSummary" class="rounded-xl border border-white/15 bg-white/10 hover:bg-white/20 px-4 py-2.5 text-xs font-bold text-white transition-colors">
                        Refresh Summary
                    </button>
                @endif
                @if ($canManageRules)
                    <button type="button" @click="openCreateRule()" class="rounded-xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] px-4 py-2.5 text-xs font-extrabold text-[#171717] shadow-[0_3px_0_#C89F00] active:translate-y-0.5 transition-all">
                        + Create Tax Rule
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div x-show="feedback" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" x-text="feedback"></div>
    <div x-show="actionError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="actionError"></div>

    {{-- TAX SUMMARY --}}
    @if ($canViewReports)
        <section class="space-y-4">
            <div x-show="summaryError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="summaryError"></div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-[26px] bg-gradient-to-b from-amber-50/70 to-white border border-amber-200 p-5 sm:p-6 shadow-[0_5px_0_rgba(253,230,138,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-amber-800">Accrued Tax Liability</div>
                    <div class="mt-2 font-display font-bold text-3xl text-amber-800" x-text="formatMoney(summary?.accrued_liability ?? 0)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Pending remittance to authority</div>
                </div>
                <div class="rounded-[26px] bg-gradient-to-b from-emerald-50/70 to-white border border-emerald-200 p-5 sm:p-6 shadow-[0_5px_0_rgba(167,243,208,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Total Remitted</div>
                    <div class="mt-2 font-display font-bold text-3xl text-emerald-700" x-text="formatMoney(summary?.remitted_total ?? 0)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Recorded tax remittances</div>
                </div>
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Taxable Transaction Buckets</div>
                    <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="summary?.by_transaction_type?.length ?? 0"></div>
                    <div class="mt-1 text-xs text-[#777777]">Active categories in tax summary</div>
                </div>
            </div>

            <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_28px_rgba(23,23,23,0.06)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#ECE8DE]">
                    <h3 class="font-display font-bold text-base text-[#171717]">Tax Breakdown by Transaction Type</h3>
                </div>
                <div x-show="!summary?.by_transaction_type || summary.by_transaction_type.length === 0" class="p-6 text-center text-xs text-[#777777]">
                    No tax liability transactions recorded yet.
                </div>
                <div x-show="summary?.by_transaction_type && summary.by_transaction_type.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                        <thead class="bg-[#FFFDF8]">
                            <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                <th class="px-4 py-3 font-bold">Transaction Type</th>
                                <th class="px-4 py-3 font-bold text-right">Records</th>
                                <th class="px-4 py-3 font-bold text-right">Taxable Base</th>
                                <th class="px-4 py-3 font-bold text-right">Tax Accrued</th>
                                <th class="px-4 py-3 font-bold text-right">Tax Refunded</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE]">
                            <template x-for="row in (summary?.by_transaction_type || [])" :key="row.transaction_type">
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-[#171717]" x-text="label(row.transaction_type)"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs" x-text="row.count"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs" x-text="formatMoney(row.total_base)"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#171717]" x-text="formatMoney(row.total_tax)"></td>
                                    <td class="px-4 py-3 text-right font-mono text-xs text-red-700" x-text="formatMoney(row.total_refunded)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    {{-- TAX RULES LIST --}}
    @if ($canManageRules)
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-[#ECE8DE] flex items-center justify-between gap-2">
                <div>
                    <h3 class="font-display font-bold text-base text-[#171717]">Configured Tax Rules (<span x-text="rules.length"></span>)</h3>
                    <p class="text-xs text-[#777777]">Manage rates, inclusivity, priority, effective windows, and scoped transaction types.</p>
                </div>
            </div>

            <div x-show="rulesError" x-cloak class="m-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-bold text-red-700" x-text="rulesError"></div>
            <div x-show="loadingRules" x-cloak class="p-6 text-center text-xs font-semibold text-[#777777]">Loading tax rules…</div>
            <div x-show="!loadingRules && rules.length === 0 && !rulesError" x-cloak class="p-6 text-center text-xs text-[#777777]">No tax rules configured yet.</div>

            <div x-show="!loadingRules && rules.length > 0" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Rule</th>
                            <th class="px-4 py-3 font-bold">Type &amp; Rate</th>
                            <th class="px-4 py-3 font-bold">Scopes</th>
                            <th class="px-4 py-3 font-bold">Window</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="rule in rules" :key="rule.id">
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#171717]" x-text="rule.name"></div>
                                    <div class="text-xs text-[#777777]">
                                        <span class="font-mono" x-text="rule.code || `#${rule.id}`"></span>
                                        <span x-show="rule.jurisdiction" x-text="` • ${rule.jurisdiction}`"></span>
                                        <span x-text="` • Priority ${rule.priority ?? 100}`"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-bold text-[#171717]" x-text="`${rule.rate_percent}% (${label(rule.tax_type)})`"></div>
                                    <div class="text-[#777777]" x-text="(rule.is_inclusive ? 'Tax-inclusive' : 'Tax-exclusive') + ' • ' + label(rule.collection_responsibility || 'platform')"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <template x-for="scope in (rule.scopes || [])" :key="scope.id">
                                            <span class="rounded-full bg-[#FFFDF8] border border-[#DCD6C8] px-2 py-0.5 text-[11px] font-semibold text-[#171717]" x-text="`${label(scope.transaction_type)} (${label(scope.taxable_base_mode)})`"></span>
                                        </template>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-[#777777]">
                                    <span x-text="rule.starts_at ? formatDate(rule.starts_at) : 'Immediate'"></span>
                                    &ndash;
                                    <span x-text="rule.ends_at ? formatDate(rule.ends_at) : 'No end'"></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold" :class="rule.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'" x-text="rule.is_active ? 'Active' : 'Inactive'"></span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" @click="openEditRule(rule)" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">Edit</button>
                                        <button
                                            type="button"
                                            @click="toggleRuleActive(rule)"
                                            :disabled="busyKey === `toggle-rule-${rule.id}`"
                                            class="rounded-lg border px-2.5 py-1 text-xs font-bold disabled:opacity-50"
                                            :class="rule.is_active ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                                            x-text="rule.is_active ? 'Disable' : 'Enable'"
                                        ></button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- TAX REMITTANCE FORM --}}
    @if ($canManageRemittances)
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 sm:p-6 shadow-sm space-y-4">
            <div>
                <h3 class="font-display font-bold text-lg text-[#171717]">Record Tax Remittance</h3>
                <p class="mt-1 text-xs text-[#777777]">Submit accrued tax liability IDs to record a tax remittance (`POST /admin/tax/remittances`). Note: individual accrued liability records are not currently exposed via a listing endpoint; enter known liability IDs separated by commas.</p>
            </div>

            <form @submit.prevent="submitRemittance()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div class="sm:col-span-2">
                    <label for="remit-ids" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Tax Liability IDs *</label>
                    <input id="remit-ids" type="text" required x-model="remitForm.liability_ids_text" placeholder="e.g. 12, 13, 14" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
                </div>
                <div>
                    <label for="remit-jurisdiction" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Jurisdiction</label>
                    <input id="remit-jurisdiction" type="text" x-model="remitForm.jurisdiction" placeholder="MM" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
                </div>
                <div>
                    <label for="remit-method" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Payment Method</label>
                    <input id="remit-method" type="text" x-model="remitForm.payment_method" placeholder="bank_transfer" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
                </div>
                <div class="sm:col-span-2">
                    <label for="remit-ref" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Payment Reference</label>
                    <input id="remit-ref" type="text" x-model="remitForm.payment_reference" placeholder="Receipt / bank transfer reference" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
                </div>
                <div>
                    <label for="remit-notes" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Notes</label>
                    <input id="remit-notes" type="text" x-model="remitForm.notes" placeholder="Optional filing notes" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
                </div>
                <div>
                    <button type="submit" :disabled="busyKey === 'submit-remittance'" class="w-full rounded-xl bg-[#171717] px-4 py-2.5 text-xs font-bold text-[#FFD900] hover:bg-[#2a2a2a] disabled:opacity-50">
                        <span x-text="busyKey === 'submit-remittance' ? 'Submitting…' : 'Record Remittance'"></span>
                    </button>
                </div>
            </form>

            <div x-show="lastRemittance" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900 space-y-1">
                <div class="font-bold">Last Remittance Recorded: <span class="font-mono" x-text="lastRemittance?.reference || `#${lastRemittance?.id}`"></span></div>
                <div>Total Amount: <strong x-text="formatMoney(lastRemittance?.total_amount)"></strong> • Jurisdiction: <span x-text="lastRemittance?.jurisdiction || 'MM'"></span></div>
            </div>
        </section>
    @endif

    {{-- CREATE TAX RULE MODAL --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Create Tax Rule">
        <div class="fixed inset-0 bg-[#171717]/50 backdrop-blur-xs" @click="showCreateModal = false"></div>
        <div class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-[28px] bg-white border border-[#ECE8DE] p-6 shadow-huhu-card space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-display font-bold text-xl text-[#171717]">Create Tax Rule</h3>
                <button type="button" @click="showCreateModal = false" class="rounded-lg p-1.5 text-[#777777] hover:bg-[#FFFDF8]">✕</button>
            </div>

            <form @submit.prevent="submitCreateRule()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Rule Name *</label>
                        <input type="text" required x-model="createForm.name" placeholder="Myanmar Commercial Tax 5%" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Rule Code</label>
                        <input type="text" x-model="createForm.code" placeholder="CT-MM-5" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Tax Type *</label>
                        <select x-model="createForm.tax_type" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                            <option value="commercial_tax">Commercial Tax</option>
                            <option value="vat">VAT</option>
                            <option value="service_tax">Service Tax</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Rate Percent (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" required x-model="createForm.rate_percent" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Jurisdiction</label>
                        <input type="text" x-model="createForm.jurisdiction" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Collection Responsibility</label>
                        <select x-model="createForm.collection_responsibility" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                            <option value="platform">Platform</option>
                            <option value="restaurant">Restaurant</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Starts At</label>
                        <input type="date" x-model="createForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Ends At</label>
                        <input type="date" x-model="createForm.ends_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Priority</label>
                        <input type="number" min="1" x-model="createForm.priority" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Registration Number</label>
                        <input type="text" x-model="createForm.registration_number" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="flex flex-wrap gap-5 text-xs font-semibold text-[#171717]">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" x-model="createForm.is_inclusive" class="rounded" /> Tax-inclusive pricing</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" x-model="createForm.is_active" class="rounded" /> Active immediately</label>
                </div>

                <div class="space-y-2 border-t border-[#ECE8DE] pt-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Transaction Scopes *</span>
                        <button type="button" @click="addScopeRow()" class="rounded-lg border border-[#DCD6C8] bg-[#FFFDF8] px-2.5 py-1 text-xs font-bold text-[#171717]">+ Add Scope</button>
                    </div>
                    <template x-for="(scope, idx) in createForm.scopes" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-2.5">
                            <select x-model="scope.transaction_type" class="sm:col-span-5 rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs">
                                <template x-for="t in transactionTypes" :key="t.value">
                                    <option :value="t.value" x-text="t.label"></option>
                                </template>
                            </select>
                            <select x-model="scope.taxable_base_mode" class="sm:col-span-4 rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs">
                                <option value="after_discount">After Discount</option>
                                <option value="before_discount">Before Discount</option>
                            </select>
                            <label class="sm:col-span-2 inline-flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="scope.is_taxable" class="rounded" /> Taxable</label>
                            <button type="button" @click="removeScopeRow(idx)" :disabled="createForm.scopes.length <= 1" class="sm:col-span-1 text-xs font-bold text-red-600 disabled:opacity-30">✕</button>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreateModal = false" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                    <button type="submit" :disabled="busyKey === 'create-tax-rule'" class="rounded-xl bg-[#171717] px-5 py-2 text-xs font-bold text-[#FFD900] disabled:opacity-50">Create Rule</button>
                </div>
            </form>
        </div>
    </div>

    {{-- EDIT TAX RULE MODAL --}}
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Edit Tax Rule">
        <div class="fixed inset-0 bg-[#171717]/50 backdrop-blur-xs" @click="showEditModal = false"></div>
        <div class="relative w-full max-w-lg rounded-[28px] bg-white border border-[#ECE8DE] p-6 shadow-huhu-card space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-display font-bold text-xl text-[#171717]">Edit Tax Rule</h3>
                <button type="button" @click="showEditModal = false" class="rounded-lg p-1.5 text-[#777777]">✕</button>
            </div>

            <form @submit.prevent="submitEditRule()" class="space-y-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Rule Name *</label>
                    <input type="text" required x-model="editForm.name" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Rate Percent (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" required x-model="editForm.rate_percent" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Priority</label>
                        <input type="number" min="1" x-model="editForm.priority" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Starts At</label>
                        <input type="date" x-model="editForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Ends At</label>
                        <input type="date" x-model="editForm.ends_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="flex flex-wrap gap-5 text-xs font-semibold text-[#171717]">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" x-model="editForm.is_inclusive" class="rounded" /> Tax-inclusive</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" x-model="editForm.is_active" class="rounded" /> Active</label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showEditModal = false" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                    <button type="submit" :disabled="busyKey && busyKey.startsWith('edit-tax-rule-')" class="rounded-xl bg-[#171717] px-5 py-2 text-xs font-bold text-[#FFD900] disabled:opacity-50">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
