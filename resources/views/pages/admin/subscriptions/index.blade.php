@php
    $adminUser = auth()->user();
    $canManage = $adminUser?->hasPermission('subscriptions.manage') ?? false;
    $canManagePlans = $adminUser?->hasPermission('restaurants.approve') ?? false;
    $canViewInvoices = $adminUser?->hasPermission('payments.view') ?? false;
    $canManagePayments = $adminUser?->hasPermission('payments.manage') ?? false;
@endphp

<x-admin-layout title="Subscriptions — HuHu Admin">
    <div
        x-data="adminSubscriptions(@js([
            'endpoint' => route('admin.subscriptions.index'),
            'filters' => ['q' => '', 'status' => '', 'subscription_plan_id' => ''],
            'perPage' => 15,
            'actionUrlTemplate' => route('admin.subscriptions.status', ['subscription' => '__ID__']),
            'plansEndpoint' => $canManagePlans ? route('admin.subscription-plans.index') : '',
            'planStoreUrl' => $canManagePlans ? route('admin.subscription-plans.store') : '',
            'planUpdateUrlTemplate' => $canManagePlans ? route('admin.subscription-plans.update', ['plan' => '__ID__']) : '',
            'invoicesEndpoint' => $canViewInvoices ? route('admin.subscription-invoices.index') : '',
            'invoicePayUrlTemplate' => $canManagePayments ? route('admin.subscription-invoices.pay', ['invoice' => '__ID__']) : '',
            'canManage' => $canManage,
            'canManagePlans' => $canManagePlans,
            'canViewInvoices' => $canViewInvoices,
            'canManagePayments' => $canManagePayments,
        ]))"
        @keydown.escape.window="if (activateModalOpen) closeActivateModal(); if (planModalOpen) closePlanModal(); if (payModalOpen) closePayModal();"
        class="space-y-6"
    >
        {{-- Header --}}
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Subscriptions, Plans &amp; Billing</h2>
                <p class="mt-1 text-sm text-[#777777]">Manage restaurant subscriptions, plan pricing, commission rates, benefits/offers, and invoice payments.</p>
            </div>
            @if ($canManagePlans)
                <button
                    type="button"
                    x-show="activeTab === 'plans'"
                    x-cloak
                    @click="openCreatePlan()"
                    class="self-start sm:self-auto rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold hover:bg-[#2a2a2a] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                >
                    + New Plan
                </button>
            @endif
        </header>

        {{-- Navigation Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-[#ECE8DE] pb-3" role="tablist" aria-label="Subscription management sections">
            <button
                type="button"
                role="tab"
                :aria-selected="(activeTab === 'subscriptions').toString()"
                @click="switchTab('subscriptions')"
                :class="activeTab === 'subscriptions'
                    ? 'bg-[#171717] text-white border-[#171717]'
                    : 'bg-white text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition-colors"
            >
                <span>Restaurant Subscriptions</span>
                <span
                    :class="activeTab === 'subscriptions' ? 'bg-white/20 text-white' : 'bg-[#ECE8DE]/80 text-[#171717]'"
                    class="rounded-full px-2 py-0.5 text-[11px] font-bold leading-none"
                    x-text="meta.total ?? 0"
                ></span>
            </button>

            @if ($canManagePlans)
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(activeTab === 'plans').toString()"
                    @click="switchTab('plans')"
                    :class="activeTab === 'plans'
                        ? 'bg-[#171717] text-white border-[#171717]'
                        : 'bg-white text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                    class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition-colors"
                >
                    <span>Plans &amp; Benefits</span>
                    <span
                        :class="activeTab === 'plans' ? 'bg-white/20 text-white' : 'bg-[#ECE8DE]/80 text-[#171717]'"
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold leading-none"
                        x-text="plans.length"
                    ></span>
                </button>
            @endif

            @if ($canViewInvoices)
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(activeTab === 'invoices').toString()"
                    @click="switchTab('invoices')"
                    :class="activeTab === 'invoices'
                        ? 'bg-[#171717] text-white border-[#171717]'
                        : 'bg-white text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                    class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-bold transition-colors"
                >
                    <span>Invoices &amp; Payments</span>
                    <span
                        x-show="invoicesLoaded"
                        x-cloak
                        :class="activeTab === 'invoices' ? 'bg-white/20 text-white' : 'bg-[#ECE8DE]/80 text-[#171717]'"
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold leading-none"
                        x-text="invoicesMeta.total ?? 0"
                    ></span>
                </button>
            @endif
        </div>

        <x-admin.feedback />

        {{-- ============================================================== --}}
        {{-- TAB 1: RESTAURANT SUBSCRIPTIONS                                --}}
        {{-- ============================================================== --}}
        <section x-show="activeTab === 'subscriptions'" class="space-y-5">
            <form @submit.prevent="applyFilters()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 xl:col-span-4">
                    <label for="sub-q" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Search Restaurant</label>
                    <input
                        id="sub-q"
                        type="search"
                        x-model="filters.q"
                        @input="onSubSearchInput()"
                        placeholder="Restaurant name or slug…"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    />
                </div>
                <div class="xl:col-span-3">
                    <label for="sub-status" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Status</label>
                    <select
                        id="sub-status"
                        x-model="filters.status"
                        @change="applyFilters()"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    >
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="active">Active</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="suspended">Suspended</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="expired">Expired</option>
                    </select>
                </div>
                @if ($canManagePlans)
                    <div class="xl:col-span-3">
                        <label for="sub-plan" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Plan</label>
                        <select
                            id="sub-plan"
                            x-model="filters.subscription_plan_id"
                            @change="applyFilters()"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        >
                            <option value="">All plans</option>
                            <template x-for="plan in plans" :key="plan.id">
                                <option :value="plan.id" x-text="plan.name"></option>
                            </template>
                        </select>
                    </div>
                @endif
                <div class="{{ $canManagePlans ? 'xl:col-span-2' : 'xl:col-span-5' }} flex flex-wrap gap-2 justify-end">
                    <button type="button" @click="resetFilters()" :disabled="loading" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50">Reset</button>
                </div>
            </form>

            <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading subscriptions…</div>

            <div x-show="!loading && !loadError && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center">
                <p class="font-display font-bold text-lg text-[#171717]">No subscriptions found</p>
                <p class="mt-1 text-sm text-[#777777]">Try adjusting the restaurant search or status filter.</p>
            </div>

            <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                        <thead class="bg-[#FFFDF8]">
                            <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                <th class="px-4 py-3 font-bold">Restaurant</th>
                                <th class="px-4 py-3 font-bold">Plan &amp; Charge</th>
                                <th class="px-4 py-3 font-bold">Limits</th>
                                <th class="px-4 py-3 font-bold">Period &amp; Payment</th>
                                <th class="px-4 py-3 font-bold">Status</th>
                                @if ($canManage)
                                    <th class="px-4 py-3 font-bold">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE]">
                            <template x-for="item in items" :key="item.id">
                                <tr class="align-top">
                                    <td class="px-4 py-4">
                                        <div class="font-bold text-[#171717]" x-text="item.restaurant_profile?.name || '—'"></div>
                                        <div class="text-xs text-[#777777]" x-text="item.restaurant_profile?.slug || ''"></div>
                                    </td>
                                    <td class="px-4 py-4 text-xs space-y-1">
                                        <div class="font-bold text-[#171717] flex flex-wrap items-center gap-1.5">
                                            <span x-text="item.plan?.name || '—'"></span>
                                            <span
                                                x-show="item.upgrade_type && item.upgrade_type !== 'standard_stacking'"
                                                class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                                :class="upgradeTypeClass(item.upgrade_type)"
                                                x-text="upgradeTypeLabel(item.upgrade_type)"
                                            ></span>
                                        </div>
                                        <div class="text-[#777777]">
                                            <span x-text="adminFormatMoney(item.plan?.price)"></span>
                                            / <span class="capitalize" x-text="item.plan?.is_lifetime ? 'lifetime' : (item.plan?.billing_cycle || '—')"></span>
                                        </div>
                                        <div x-show="item.previous_plan" class="text-[11px] text-[#555555]">
                                            From: <span class="font-semibold text-[#171717]" x-text="item.previous_plan?.name"></span>
                                        </div>
                                        <div x-show="Number(item.proration_credit_amount || 0) > 0" class="text-[11px] text-purple-700 font-semibold">
                                            Credit: -<span x-text="adminFormatMoney(item.proration_credit_amount)"></span>
                                            &bull; Payable: <span x-text="adminFormatMoney(item.invoice?.amount ?? 0)"></span>
                                        </div>
                                        <div x-show="item.upgrade_reference" class="font-mono text-[10px] text-[#777777]" x-text="item.upgrade_reference"></div>
                                        <div class="text-[#777777]" x-show="item.commission_rate_snapshot !== null && item.commission_rate_snapshot !== undefined">
                                            Commission: <span class="font-semibold text-[#171717]" x-text="`${item.commission_rate_snapshot}%`"></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-xs text-[#777777]">
                                        <div>Branches: <span class="font-semibold text-[#171717]" x-text="item.max_branches_snapshot ?? 0"></span></div>
                                        <div>Items: <span class="font-semibold text-[#171717]" x-text="item.max_menu_items_snapshot ?? 'Unlimited'"></span></div>
                                    </td>
                                    <td class="px-4 py-4 text-xs text-[#777777] space-y-1">
                                        <div>
                                            <span x-text="item.starts_at ? adminFormatDate(item.starts_at) : 'Not started'"></span>
                                            &ndash;
                                            <span x-text="item.ends_at ? adminFormatDate(item.ends_at) : (item.plan?.is_lifetime ? 'Lifetime' : '—')"></span>
                                        </div>
                                        <div x-show="item.superseded_at" class="text-[11px] text-purple-700 font-semibold">
                                            Superseded <span x-text="adminFormatDate(item.superseded_at)"></span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span x-show="item.is_complimentary" class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2 py-0.5 text-[10px] font-bold text-[#171717]">Complimentary</span>
                                            <span
                                                x-show="item.invoice"
                                                class="rounded-full border px-2 py-0.5 text-[10px] font-bold capitalize"
                                                :class="adminStatusClass(item.invoice?.status)"
                                                x-text="`${item.invoice?.invoice_number || 'Invoice'} (${item.invoice?.status || ''})`"
                                            ></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(effectiveStatus(item))" x-text="adminLabel(effectiveStatus(item))"></span>
                                    </td>
                                    @if ($canManage)
                                        <td class="px-4 py-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" x-show="item.status !== 'active'" @click="openActivateModal(item)" :disabled="busyKey === 'subscription-' + item.id" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Activate</button>
                                                <button type="button" x-show="item.status === 'active'" @click="setStatus(item, 'suspended')" :disabled="busyKey === 'subscription-' + item.id" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50">Suspend</button>
                                                <button type="button" x-show="item.status === 'active' || item.status === 'pending'" @click="setStatus(item, 'cancelled')" :disabled="busyKey === 'subscription-' + item.id" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Cancel</button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <x-admin.pagination label="subscriptions" />
        </section>

        {{-- ============================================================== --}}
        {{-- TAB 2: PLANS, CHARGES & BENEFITS CRUD                          --}}
        {{-- ============================================================== --}}
        @if ($canManagePlans)
            <section x-show="activeTab === 'plans'" x-cloak class="space-y-5">
                <div x-show="plansError" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="plansError"></div>

                <div x-show="plansLoading" class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading subscription plans…</div>

                <div x-show="!plansLoading && plans.length === 0" class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center space-y-3">
                    <p class="font-display font-bold text-lg text-[#171717]">No subscription plans configured</p>
                    <p class="text-sm text-[#777777]">Create your first plan to define pricing, commission rates, branch limits, and benefits.</p>
                    <button type="button" @click="openCreatePlan()" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 text-xs font-bold">+ Create Plan</button>
                </div>

                <div x-show="!plansLoading && plans.length > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    <template x-for="plan in plans" :key="plan.id">
                        <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-4">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="font-display font-bold text-xl text-[#171717]" x-text="plan.name"></h3>
                                        <p class="text-xs font-mono text-[#777777]" x-text="plan.slug"></p>
                                    </div>
                                    <span
                                        class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="plan.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'"
                                        x-text="plan.is_active ? 'Active' : 'Inactive'"
                                    ></span>
                                </div>

                                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 flex items-baseline justify-between gap-2">
                                    <div>
                                        <span class="font-display font-bold text-2xl text-[#171717]" x-text="adminFormatMoney(plan.price)"></span>
                                        <span class="text-xs font-semibold text-[#777777] capitalize" x-text="' / ' + (plan.is_lifetime ? 'lifetime' : plan.billing_cycle)"></span>
                                    </div>
                                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-xs font-bold text-[#171717]" x-text="`${plan.commission_rate}% comm.`"></span>
                                </div>

                                <p class="text-xs text-[#555555]" x-text="plan.description || 'No description set.'"></p>

                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-2">
                                        <div class="text-[11px] font-bold uppercase text-[#777777]">Max Branches</div>
                                        <div class="font-bold text-[#171717] mt-0.5" x-text="plan.max_branches"></div>
                                    </div>
                                    <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-2">
                                        <div class="text-[11px] font-bold uppercase text-[#777777]">Max Menu Items</div>
                                        <div class="font-bold text-[#171717] mt-0.5" x-text="plan.max_menu_items ?? 'Unlimited'"></div>
                                    </div>
                                </div>

                                {{-- Benefits & Offers --}}
                                <div class="space-y-1.5 pt-1 text-xs">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Included Benefits</div>
                                    <div class="flex items-center gap-2" :class="plan.analytics_enabled ? 'text-[#171717] font-semibold' : 'text-[#999999] line-through'">
                                        <span x-text="plan.analytics_enabled ? '✓' : '✕'"></span>
                                        <span>Analytics Dashboard</span>
                                    </div>
                                    <div class="flex items-center gap-2" :class="plan.promotional_tools_enabled ? 'text-[#171717] font-semibold' : 'text-[#999999] line-through'">
                                        <span x-text="plan.promotional_tools_enabled ? '✓' : '✕'"></span>
                                        <span>Promotional Tools &amp; Vouchers</span>
                                    </div>
                                    <div class="flex items-center gap-2" :class="plan.priority_support ? 'text-[#171717] font-semibold' : 'text-[#999999] line-through'">
                                        <span x-text="plan.priority_support ? '✓' : '✕'"></span>
                                        <span>Priority Support</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-[#ECE8DE] flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-[#777777]">
                                    <span x-text="plan.subscriptions_count ?? 0"></span> subscribers
                                </span>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEditPlan(plan)"
                                        :disabled="busyKey !== null"
                                        class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFD900] disabled:opacity-50"
                                    >Edit</button>
                                    <button
                                        type="button"
                                        @click="togglePlanActive(plan)"
                                        :disabled="busyKey !== null"
                                        class="rounded-xl border border-[#DCD6C8] bg-white px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50"
                                        x-text="plan.is_active ? 'Deactivate' : 'Activate'"
                                    ></button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </section>
        @endif

        {{-- ============================================================== --}}
        {{-- TAB 3: INVOICES & PAYMENTS                                     --}}
        {{-- ============================================================== --}}
        @if ($canViewInvoices)
            <section x-show="activeTab === 'invoices'" x-cloak class="space-y-5">
                <form @submit.prevent="loadInvoices(1)" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label for="inv-q" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Search Invoices</label>
                        <input
                            id="inv-q"
                            type="search"
                            x-model="invoiceFilters.q"
                            @input="onInvoiceSearchInput()"
                            placeholder="Invoice #, reference, restaurant…"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        />
                    </div>
                    <div>
                        <label for="inv-status" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Payment Status</label>
                        <select
                            id="inv-status"
                            x-model="invoiceFilters.status"
                            @change="loadInvoices(1)"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        >
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                            <option value="overdue">Overdue</option>
                            <option value="void">Void</option>
                        </select>
                    </div>
                    <div class="flex gap-2 justify-end">
                        <button type="button" @click="resetInvoiceFilters()" :disabled="invoicesLoading" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50">Reset</button>
                    </div>
                </form>

                <div x-show="invoicesError" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="invoicesError"></div>

                <div x-show="invoicesLoading" class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading subscription invoices…</div>

                <div x-show="!invoicesLoading && invoices.length === 0" class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center">
                    <p class="font-display font-bold text-lg text-[#171717]">No subscription invoices found</p>
                    <p class="mt-1 text-sm text-[#777777]">Invoices appear automatically when paid restaurant subscriptions are billed or activated.</p>
                </div>

                <div x-show="!invoicesLoading && invoices.length > 0" class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                            <thead class="bg-[#FFFDF8]">
                                <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                    <th class="px-4 py-3 font-bold">Invoice</th>
                                    <th class="px-4 py-3 font-bold">Restaurant</th>
                                    <th class="px-4 py-3 font-bold">Plan &amp; Amount</th>
                                    <th class="px-4 py-3 font-bold">Payment</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    @if ($canManagePayments)
                                        <th class="px-4 py-3 font-bold">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="inv in invoices" :key="inv.id">
                                    <tr class="align-top">
                                        <td class="px-4 py-4">
                                            <div class="font-mono text-xs font-bold text-[#171717]" x-text="inv.invoice_number || ('#' + inv.id)"></div>
                                            <div class="text-xs text-[#777777] mt-0.5">Issued <span x-text="adminFormatDate(inv.issued_at || inv.created_at)"></span></div>
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="font-bold text-[#171717]" x-text="inv.restaurant_profile?.name || '—'"></div>
                                            <div class="text-xs text-[#777777]" x-text="inv.restaurant_profile?.slug || ''"></div>
                                        </td>
                                        <td class="px-4 py-4 text-xs space-y-0.5">
                                            <div class="font-bold text-[#171717]" x-text="adminFormatMoney(inv.amount)"></div>
                                            <div class="text-[#777777]" x-text="(inv.plan?.name || 'Plan') + (inv.billing_cycle ? ' • ' + inv.billing_cycle : '')"></div>
                                            <div x-show="Number(inv.proration_credit_amount || 0) > 0" class="text-[11px] text-purple-700 font-semibold">
                                                Orig <span x-text="adminFormatMoney(inv.original_plan_amount)"></span> &bull; Credit -<span x-text="adminFormatMoney(inv.proration_credit_amount)"></span>
                                            </div>
                                            <div x-show="inv.upgrade_reference" class="font-mono text-[10px] text-[#777777]" x-text="inv.upgrade_reference"></div>
                                        </td>
                                        <td class="px-4 py-4 text-xs text-[#777777]">
                                            <div class="font-semibold text-[#171717]" x-text="inv.payment_method ? adminLabel(inv.payment_method) : '—'"></div>
                                            <div class="font-mono" x-text="inv.payment_reference || 'No reference'"></div>
                                            <div x-show="inv.paid_at" class="text-emerald-700">Paid <span x-text="adminFormatDateTime(inv.paid_at)"></span></div>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(inv.status)" x-text="adminLabel(inv.status)"></span>
                                        </td>
                                        @if ($canManagePayments)
                                            <td class="px-4 py-4">
                                                <button
                                                    type="button"
                                                    x-show="inv.status !== 'paid' && inv.status !== 'void'"
                                                    @click="openPayModal(inv)"
                                                    :disabled="busyKey === 'invoice-pay-' + inv.id"
                                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                                                >Mark Paid</button>
                                            </td>
                                        @endif
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Invoices Pagination --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3" x-show="!invoicesLoading && invoicesMeta.total > 0">
                    <p class="text-xs font-semibold text-[#777777]">
                        Showing <span x-text="invoicesMeta.from"></span>&ndash;<span x-text="invoicesMeta.to"></span> of <span x-text="invoicesMeta.total"></span> invoices
                    </p>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="loadInvoices(invoicesMeta.current_page - 1)" :disabled="invoicesMeta.current_page <= 1 || invoicesLoading" class="rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] disabled:opacity-45">Previous</button>
                        <span class="text-xs font-bold text-[#171717] px-1.5">Page <span x-text="invoicesMeta.current_page"></span> of <span x-text="invoicesMeta.last_page"></span></span>
                        <button type="button" @click="loadInvoices(invoicesMeta.current_page + 1)" :disabled="invoicesMeta.current_page >= invoicesMeta.last_page || invoicesLoading" class="rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] disabled:opacity-45">Next</button>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============================================================== --}}
        {{-- MODAL 1: ACTIVATE SUBSCRIPTION (Payment / Complimentary)       --}}
        {{-- ============================================================== --}}
        @if ($canManage)
            <div x-show="activateModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Activate Subscription">
                <div class="fixed inset-0 bg-[#171717]/50 backdrop-blur-[1px]" @click="closeActivateModal()" aria-hidden="true"></div>
                <form @submit.prevent="submitActivation()" class="relative z-10 w-full max-w-lg rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-2xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]">Activate Subscription</h3>
                            <p class="text-xs text-[#777777] mt-0.5" x-text="(activatingItem?.restaurant_profile?.name || '') + ' • ' + (activatingItem?.plan?.name || '') + ' (' + adminFormatMoney(activatingItem?.plan?.price) + ')'"></p>
                        </div>
                        <button type="button" @click="closeActivateModal()" class="rounded-xl border border-[#DCD6C8] px-2.5 py-1 text-xs font-bold text-[#171717]">✕</button>
                    </div>

                    <div x-show="activatingItem?.upgrade_type === 'immediate_upgrade'" class="rounded-xl border border-purple-200 bg-purple-50 px-3.5 py-2.5 text-xs text-purple-900 space-y-1">
                        <div class="font-bold">Immediate Upgrade &bull; <span class="font-mono" x-text="activatingItem?.upgrade_reference || ''"></span></div>
                        <div>
                            Original Plan: <strong x-text="adminFormatMoney(activatingItem?.invoice?.original_plan_amount ?? activatingItem?.plan?.price)"></strong>
                            &bull; Applied Credit: <strong>-<span x-text="adminFormatMoney(activatingItem?.proration_credit_amount ?? 0)"></span></strong>
                            &bull; Payable: <strong x-text="adminFormatMoney(activatingItem?.invoice?.amount ?? 0)"></strong>
                        </div>
                        <div class="text-[11px]">Confirming activation immediately closes the previous active plan and switches benefits to the upgraded plan.</div>
                    </div>

                    <div x-show="activatingItem?.invoice?.status === 'paid'" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                        Invoice is already paid. You can activate immediately.
                    </div>

                    <label class="flex items-center gap-2.5 rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] px-3.5 py-2.5 text-xs font-bold text-[#171717] cursor-pointer">
                        <input type="checkbox" x-model="activateForm.is_complimentary" class="rounded border-[#CFC9BC]" />
                        <span>Mark as Complimentary (waive payment requirement)</span>
                    </label>

                    <div x-show="!activateForm.is_complimentary" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Payment Method</label>
                            <select x-model="activateForm.payment_method" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="kbzpay">KBZPay</option>
                                <option value="wavepay">WavePay</option>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="manual">Manual</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Payment Reference *</label>
                            <input type="text" x-model="activateForm.payment_reference" placeholder="e.g. TXN-2026-001" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Start Date (Optional)</label>
                            <input type="date" x-model="activateForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">End Date (Optional)</label>
                            <input type="date" x-model="activateForm.ends_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Activation Note (Optional)</label>
                        <input type="text" x-model="activateForm.activation_reason" placeholder="Verified receipt or promo note" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closeActivateModal()" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Confirm &amp; Activate</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- ============================================================== --}}
        {{-- MODAL 2: CREATE / EDIT SUBSCRIPTION PLAN                       --}}
        {{-- ============================================================== --}}
        @if ($canManagePlans)
            <div x-show="planModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Manage Subscription Plan">
                <div class="fixed inset-0 bg-[#171717]/50 backdrop-blur-[1px]" @click="closePlanModal()" aria-hidden="true"></div>
                <form @submit.prevent="savePlan()" class="relative z-10 w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-2xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]" x-text="editingPlanId ? 'Edit Subscription Plan' : 'Create Subscription Plan'"></h3>
                            <p class="text-xs text-[#777777] mt-0.5">Configure pricing, commission rate, branch/menu limits, and plan benefits.</p>
                        </div>
                        <button type="button" @click="closePlanModal()" class="rounded-xl border border-[#DCD6C8] px-2.5 py-1 text-xs font-bold text-[#171717]">✕</button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Plan Name *</label>
                            <input type="text" required x-model="planForm.name" placeholder="e.g. Growth" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                        <div x-show="!editingPlanId">
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Slug (Auto if blank)</label>
                            <input type="text" x-model="planForm.slug" placeholder="e.g. growth" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm font-mono" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Description / Offer Summary</label>
                        <textarea rows="2" x-model="planForm.description" placeholder="Ideal for expanding brands..." class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Charge (MMK) *</label>
                            <input type="number" step="0.01" min="0" required x-model="planForm.price" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Commission (%) *</label>
                            <input type="number" step="0.01" min="0" max="100" required x-model="planForm.commission_rate" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Billing Cycle *</label>
                            <select x-model="planForm.billing_cycle" @change="onPlanCycleChange()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                                <option value="lifetime">Lifetime</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Max Branches *</label>
                            <input type="number" min="1" required x-model="planForm.max_branches" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Max Menu Items (Blank = Unlimited)</label>
                            <input type="number" min="1" x-model="planForm.max_menu_items" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-2.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Benefits &amp; Availability</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs font-semibold text-[#171717]">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" x-model="planForm.analytics_enabled" class="rounded border-[#CFC9BC]" />
                                <span>Analytics Dashboard</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" x-model="planForm.promotional_tools_enabled" class="rounded border-[#CFC9BC]" />
                                <span>Promotional Tools &amp; Vouchers</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" x-model="planForm.priority_support" class="rounded border-[#CFC9BC]" />
                                <span>Priority Support</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" x-model="planForm.is_active" class="rounded border-[#CFC9BC]" />
                                <span>Active (Visible to Restaurants)</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closePlanModal()" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="rounded-xl bg-[#171717] text-[#FFD900] px-5 py-2 text-xs font-bold hover:bg-[#2a2a2a] disabled:opacity-50" x-text="editingPlanId ? 'Save Changes' : 'Create Plan'"></button>
                    </div>
                </form>
            </div>
        @endif

        {{-- ============================================================== --}}
        {{-- MODAL 3: MARK INVOICE PAID                                     --}}
        {{-- ============================================================== --}}
        @if ($canManagePayments)
            <div x-show="payModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Mark Invoice Paid">
                <div class="fixed inset-0 bg-[#171717]/50 backdrop-blur-[1px]" @click="closePayModal()" aria-hidden="true"></div>
                <form @submit.prevent="submitMarkPaid()" class="relative z-10 w-full max-w-md rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-2xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]">Verify Invoice Payment</h3>
                            <p class="text-xs text-[#777777] mt-0.5" x-text="(payingInvoice?.invoice_number || '') + ' • ' + adminFormatMoney(payingInvoice?.amount)"></p>
                        </div>
                        <button type="button" @click="closePayModal()" class="rounded-xl border border-[#DCD6C8] px-2.5 py-1 text-xs font-bold text-[#171717]">✕</button>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Payment Method</label>
                        <select x-model="payForm.payment_method" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="kbzpay">KBZPay</option>
                            <option value="wavepay">WavePay</option>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Payment Reference</label>
                        <input type="text" x-model="payForm.payment_reference" placeholder="Receipt or bank transaction ID" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closePayModal()" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Confirm Paid</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-admin-layout>
