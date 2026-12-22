@php
    $canManage = auth()->user()?->hasPermission('vouchers.manage') ?? false;
@endphp

<x-admin-layout title="Vouchers — HuHu Admin">
    <div
        x-data="adminVouchers(@js([
            'endpoint' => route('admin.vouchers.index'),
            'storeUrl' => route('admin.vouchers.store'),
            'updateUrlTemplate' => route('admin.vouchers.update', ['voucher' => '__ID__']),
            'deleteUrlTemplate' => route('admin.vouchers.destroy', ['voucher' => '__ID__']),
            'claimsUrlTemplate' => route('admin.vouchers.claims', ['voucher' => '__ID__']),
            'canManage' => $canManage,
        ]))"
        @keydown.escape.window="if (reportModalOpen) closeReport(); else if (editModalOpen) closeEdit();"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#272012] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.3),0_18px_36px_rgba(23,23,23,0.18)] border border-[#FFD900]/20">
            <div class="pointer-events-none absolute top-1/2 -left-4 -translate-y-1/2 w-8 h-8 rounded-full bg-[#FFFDF8]"></div>
            <div class="pointer-events-none absolute top-1/2 -right-4 -translate-y-1/2 w-8 h-8 rounded-full bg-[#FFFDF8]"></div>
            <div class="pointer-events-none absolute inset-3 rounded-[22px] border border-dashed border-[#FFD900]/25"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4 px-2">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-[#FFD900]/15 border border-[#FFD900]/35 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Coupon Vault &amp; Campaigns
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Promotional Vouchers</h2>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Configure multi-customer claim limits, redemption limits, and monitor claim vs. redemption performance.</p>
                </div>
                @if ($canManage)
                    <button type="button" @click="createOpen = !createOpen" class="self-start sm:self-center rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all shrink-0">
                        <span x-text="createOpen ? 'Close Form' : '+ New Voucher'"></span>
                    </button>
                @endif
            </div>
        </header>

        {{-- Summary Analytics Cards --}}
        <div x-show="analytics" x-cloak class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
            <div class="rounded-[24px] bg-gradient-to-b from-[#FFFDF2] to-[#FFF7CC] border border-[#FFD900]/70 p-4 sm:p-5 shadow-[0_5px_0_rgba(232,208,110,0.65),0_10px_20px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#7A6400]">Active Vouchers</div>
                <div class="mt-1.5 font-display font-bold text-2xl text-[#171717]" x-text="`${analytics?.active_vouchers ?? 0} / ${analytics?.total_vouchers ?? 0}`"></div>
            </div>
            <div class="rounded-[24px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-4 sm:p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_10px_20px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#7A746B]">Total Claims</div>
                <div class="mt-1.5 font-display font-bold text-2xl text-[#171717]" x-text="analytics?.total_claims ?? 0"></div>
            </div>
            <div class="rounded-[24px] bg-gradient-to-b from-amber-50/70 to-white border border-amber-200 p-4 sm:p-5 shadow-[0_5px_0_rgba(253,230,138,0.85),0_10px_20px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-800">Reserved Usages</div>
                <div class="mt-1.5 font-display font-bold text-2xl text-amber-700" x-text="analytics?.reserved_usages ?? 0"></div>
            </div>
            <div class="rounded-[24px] bg-gradient-to-b from-emerald-50/70 to-white border border-emerald-200 p-4 sm:p-5 shadow-[0_5px_0_rgba(167,243,208,0.85),0_10px_20px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Redeemed Usages</div>
                <div class="mt-1.5 font-display font-bold text-2xl text-emerald-700" x-text="analytics?.redeemed_usages ?? 0"></div>
            </div>
            <div class="rounded-[24px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-4 sm:p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_10px_20px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#7A746B]">Released Usages</div>
                <div class="mt-1.5 font-display font-bold text-2xl text-[#777777]" x-text="analytics?.released_usages ?? 0"></div>
            </div>
        </div>

        <x-admin.feedback />

        {{-- Create Voucher Form --}}
        @if ($canManage)
            <form x-show="createOpen" x-cloak @submit.prevent="createVoucher()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Code *</label>
                        <input type="text" required x-model="createForm.code" placeholder="WELCOME20" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm uppercase font-mono" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Name *</label>
                        <input type="text" required x-model="createForm.name" placeholder="Welcome 20% Off" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Discount Type</label>
                        <select x-model="createForm.discount_type" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                            <option value="fixed">Fixed (MMK)</option>
                            <option value="percentage">Percentage (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Discount Value *</label>
                        <input type="number" step="0.01" min="0.01" required x-model="createForm.discount_value" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Min Order (MMK)</label>
                        <input type="number" step="1" min="0" x-model="createForm.minimum_order_amount" placeholder="0" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Max Discount (MMK)</label>
                        <input type="number" step="1" min="0" x-model="createForm.maximum_discount" placeholder="No cap" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Starts At</label>
                        <input type="datetime-local" x-model="createForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Expires At</label>
                        <input type="datetime-local" x-model="createForm.expires_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                    </div>
                </div>

                {{-- Claim Settings & Redemption Settings --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3">
                        <h3 class="font-display font-bold text-sm text-[#171717]">Claim Settings</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Total Claim Limit (Blank = Unlimited)</label>
                                <input type="number" min="1" x-model="createForm.claim_limit" :disabled="!createForm.allow_multiple_customers" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-sm disabled:opacity-50" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Claims Per Customer</label>
                                <input type="number" min="1" x-model="createForm.per_customer_claim_limit" placeholder="1" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-4 pt-1 text-xs font-semibold text-[#171717]">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" x-model="createForm.allow_multiple_customers" class="rounded border-[#CFC9BC]" />
                                <span>Allow multiple customers to claim</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" x-model="createForm.requires_claim" class="rounded border-[#CFC9BC]" />
                                <span>Require claim before checkout</span>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3">
                        <h3 class="font-display font-bold text-sm text-[#171717]">Redemption Settings</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Total Redemption Limit (Blank = Unlimited)</label>
                                <input type="number" min="1" x-model="createForm.usage_limit" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Redemptions Per Customer (Blank = Unlimited)</label>
                                <input type="number" min="1" x-model="createForm.per_user_limit" placeholder="1" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <p class="text-[11px] text-[#777777]">Claiming a voucher into a wallet does not consume a redemption slot until an order is placed.</p>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="createOpen = false" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                    <button type="submit" :disabled="busyKey === 'create-voucher'" class="rounded-xl bg-[#FFD900] text-[#171717] px-5 py-2.5 text-xs font-extrabold disabled:opacity-50">Create Voucher</button>
                </div>
            </form>
        @endif

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading vouchers…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Voucher</th>
                            <th class="px-4 py-3 font-bold">Discount &amp; Rules</th>
                            <th class="px-4 py-3 font-bold">Claims</th>
                            <th class="px-4 py-3 font-bold">Redemptions</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    <div class="font-mono font-bold text-[#171717]" x-text="item.code"></div>
                                    <div class="text-xs text-[#555555]" x-text="item.name"></div>
                                    <div class="mt-1 flex flex-wrap gap-1 text-[10px] font-bold">
                                        <span class="rounded-full px-2 py-0.5 border" :class="item.allow_multiple_customers ? 'bg-[#FFFDF8] border-[#DCD6C8] text-[#171717]' : 'bg-amber-50 border-amber-200 text-amber-800'" x-text="item.allow_multiple_customers ? 'Multi-customer' : 'Single-customer'"></span>
                                        <span x-show="item.requires_claim" class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2 py-0.5 text-[#171717]">Claim Required</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-xs">
                                    <div class="font-bold text-[#171717]" x-text="item.discount_type === 'percentage' ? item.discount_value + '%' : adminFormatMoney(item.discount_value)"></div>
                                    <div class="text-[#777777]" x-show="item.per_user_limit !== null">Max <span x-text="item.per_user_limit"></span>/customer</div>
                                    <div class="text-[#777777]" x-show="item.per_user_limit === null">Unlimited/customer</div>
                                </td>
                                <td class="px-4 py-4 text-xs">
                                    <div class="font-bold text-[#171717]">
                                        <span x-text="item.claims_count ?? 0"></span>
                                        / <span x-text="item.claim_limit ?? '∞'"></span>
                                    </div>
                                    <div class="text-[#777777]" x-text="item.remaining_claim_slots !== null && item.remaining_claim_slots !== undefined ? item.remaining_claim_slots + ' slots left' : 'Unlimited slots'"></div>
                                </td>
                                <td class="px-4 py-4 text-xs space-y-0.5">
                                    <div class="font-bold text-[#171717]">
                                        <span x-text="item.redeemed_count ?? 0"></span> redeemed
                                        / <span x-text="item.usage_limit ?? '∞'"></span>
                                    </div>
                                    <div class="text-[#777777]">
                                        <span x-text="item.reserved_count ?? 0"></span> reserved &middot;
                                        <span x-text="item.released_count ?? 0"></span> released
                                    </div>
                                    <div class="text-emerald-700 font-semibold" x-text="item.remaining_redemption_slots !== null && item.remaining_redemption_slots !== undefined ? item.remaining_redemption_slots + ' available' : 'Unlimited'"></div>
                                </td>
                                <td class="px-4 py-4">
                                    <span x-show="item.is_revoked" class="rounded-full bg-red-50 border border-red-200 px-2.5 py-0.5 text-xs font-bold text-red-700">Revoked</span>
                                    <span x-show="!item.is_revoked" class="rounded-full px-2.5 py-0.5 text-xs font-bold" :class="item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'" x-text="item.is_active ? 'Active' : 'Inactive'"></span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" @click="openReport(item)" class="rounded-lg bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFD900]">Claims &amp; Usage</button>
                                        @if ($canManage)
                                            <button type="button" @click="openEdit(item)" :disabled="busyKey !== null" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50">Edit</button>
                                            <button type="button" x-show="item.is_active" @click="deactivateVoucher(item)" :disabled="busyKey === 'voucher-' + item.id" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Deactivate</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Edit Voucher Modal --}}
        @if ($canManage)
            <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Edit Voucher">
                <div class="fixed inset-0 bg-[#171717]/55" @click="closeEdit()" aria-hidden="true"></div>
                <form x-show="editForm" @submit.prevent="saveEdit()" class="relative z-10 w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-2xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]" x-text="'Edit ' + (editingItem?.code || 'Voucher')"></h3>
                            <p class="text-xs text-[#777777]">Updating limits preserves all existing historical claims and redemptions.</p>
                        </div>
                        <button type="button" @click="closeEdit()" class="rounded-xl border border-[#DCD6C8] px-2.5 py-1 text-xs font-bold">✕</button>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Name *</label>
                        <input type="text" required x-model="editForm.name" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Total Claim Limit</label>
                            <input type="number" min="1" x-model="editForm.claim_limit" :disabled="!editForm.allow_multiple_customers" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm disabled:opacity-50" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Claims Per Customer</label>
                            <input type="number" min="1" x-model="editForm.per_customer_claim_limit" placeholder="1" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Total Redemption Limit</label>
                            <input type="number" min="1" x-model="editForm.usage_limit" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Redemptions Per Customer</label>
                            <input type="number" min="1" x-model="editForm.per_user_limit" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Expires At</label>
                        <input type="datetime-local" x-model="editForm.expires_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs font-semibold text-[#171717]">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="editForm.allow_multiple_customers" class="rounded border-[#CFC9BC]" />
                            <span>Allow multiple customers</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="editForm.requires_claim" class="rounded border-[#CFC9BC]" />
                            <span>Require claim before checkout</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="editForm.is_active" class="rounded border-[#CFC9BC]" />
                            <span>Active</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer text-red-700">
                            <input type="checkbox" x-model="editForm.is_revoked" class="rounded border-[#CFC9BC]" />
                            <span>Revoked</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closeEdit()" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="rounded-xl bg-[#171717] text-[#FFD900] px-5 py-2 text-xs font-bold disabled:opacity-50">Save Changes</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Claims & Usage Reporting Modal --}}
        <div x-show="reportModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Voucher Claims and Usage Report">
            <div class="fixed inset-0 bg-[#171717]/55" @click="closeReport()" aria-hidden="true"></div>
            <div class="relative z-10 w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-[24px] bg-[#FFFDF8] border border-[#ECE8DE] p-6 shadow-2xl space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-display font-bold text-xl text-[#171717]" x-text="reportData?.voucher ? `${reportData.voucher.code} — Claims & Usage Report` : 'Voucher Report'"></h3>
                        <p class="text-xs text-[#777777]" x-text="reportData?.voucher?.name || ''"></p>
                    </div>
                    <button type="button" @click="closeReport()" class="rounded-xl border border-[#DCD6C8] bg-white px-2.5 py-1 text-xs font-bold">✕</button>
                </div>

                <div x-show="reportLoading" class="p-6 text-center text-sm text-[#777777]">Loading report…</div>
                <div x-show="reportError" class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-700" x-text="reportError"></div>

                <template x-if="!reportLoading && reportData">
                    <div class="space-y-5">
                        {{-- Separate Claim & Redemption Stats --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Total Claim Limit</div>
                                <div class="mt-1 font-display font-bold text-lg text-[#171717]" x-text="reportData.stats.total_claim_limit ?? 'Unlimited'"></div>
                            </div>
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Successful Claims</div>
                                <div class="mt-1 font-display font-bold text-lg text-[#171717]" x-text="reportData.stats.total_successful_claims"></div>
                            </div>
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Remaining Claims</div>
                                <div class="mt-1 font-display font-bold text-lg text-emerald-700" x-text="reportData.stats.remaining_claim_slots ?? 'Unlimited'"></div>
                            </div>
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Redemption Limit</div>
                                <div class="mt-1 font-display font-bold text-lg text-[#171717]" x-text="reportData.stats.total_redemption_limit ?? 'Unlimited'"></div>
                            </div>
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Reserved Usages</div>
                                <div class="mt-1 font-display font-bold text-lg text-amber-700" x-text="reportData.stats.total_reserved_usages"></div>
                            </div>
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Redeemed Usages</div>
                                <div class="mt-1 font-display font-bold text-lg text-emerald-700" x-text="reportData.stats.total_redeemed_usages"></div>
                            </div>
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Released Usages</div>
                                <div class="mt-1 font-display font-bold text-lg text-[#777777]" x-text="reportData.stats.total_released_usages"></div>
                            </div>
                            <div class="rounded-xl bg-white border border-[#ECE8DE] p-3">
                                <div class="font-bold uppercase text-[#777777]">Remaining Redemptions</div>
                                <div class="mt-1 font-display font-bold text-lg text-emerald-700" x-text="reportData.stats.remaining_redemption_slots ?? 'Unlimited'"></div>
                            </div>
                        </div>

                        {{-- Claimed Customers Table --}}
                        <div class="rounded-2xl bg-white border border-[#ECE8DE] overflow-hidden">
                            <div class="px-4 py-3 border-b border-[#ECE8DE] text-xs font-bold uppercase tracking-wider text-[#777777]">
                                Customers Who Claimed (<span x-text="reportData.claims.length"></span>)
                            </div>
                            <div x-show="reportData.claims.length === 0" class="p-5 text-center text-xs text-[#777777]">No customers have claimed this voucher yet.</div>
                            <div x-show="reportData.claims.length > 0" class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                                    <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                        <tr>
                                            <th class="px-4 py-2.5 font-bold">Customer</th>
                                            <th class="px-4 py-2.5 font-bold">Claimed At</th>
                                            <th class="px-4 py-2.5 font-bold">Redeemed?</th>
                                            <th class="px-4 py-2.5 font-bold">Usage Breakdown</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#ECE8DE]">
                                        <template x-for="claim in reportData.claims" :key="claim.id">
                                            <tr>
                                                <td class="px-4 py-3">
                                                    <div class="font-bold text-[#171717]" x-text="claim.customer?.name || ('Customer #' + claim.customer_id)"></div>
                                                    <div class="text-[#777777]" x-text="claim.customer?.email || ''"></div>
                                                </td>
                                                <td class="px-4 py-3 text-[#777777]" x-text="adminFormatDateTime(claim.claimed_at)"></td>
                                                <td class="px-4 py-3">
                                                    <span class="rounded-full border px-2 py-0.5 font-bold" :class="claim.has_redeemed ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (claim.reserved_count > 0 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-neutral-100 text-neutral-700 border-neutral-200')" x-text="claim.has_redeemed ? 'Redeemed' : (claim.reserved_count > 0 ? 'Reserved' : 'Not yet redeemed')"></span>
                                                </td>
                                                <td class="px-4 py-3 text-[#777777]" x-text="`${claim.redeemed_count} redeemed • ${claim.reserved_count} reserved • ${claim.released_count} released`"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-admin-layout>
