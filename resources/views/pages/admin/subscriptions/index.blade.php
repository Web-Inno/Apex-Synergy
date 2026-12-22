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
            'bulkEndpoint' => $canManage ? route('admin.subscriptions.bulk') : '',
            'detailUrlTemplate' => route('admin.subscriptions.show', ['subscription' => '__ID__']),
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
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Plans &amp; Billing
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Subscriptions, Plans &amp; Billing</h2>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Manage restaurant subscriptions, plan pricing, commission rates, benefits/offers, and invoice payments.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                    @if ($canViewInvoices)
                        <a
                            x-show="activeTab === 'invoices'"
                            x-cloak
                            href="{{ route('admin.subscription-invoices.export') }}"
                            class="admin-btn border border-emerald-400/40 bg-emerald-500/20 text-emerald-200 hover:bg-emerald-500/30"
                        >
                            Export Excel (.xlsx)
                        </a>
                    @endif
                    @if ($canManagePlans)
                        <button
                            type="button"
                            x-show="activeTab === 'plans'"
                            x-cloak
                            @click="openCreatePlan()"
                            class="admin-btn admin-btn-accent"
                        >
                            + New Plan
                        </button>
                    @endif
                </div>
            </div>
        </header>

        {{-- Navigation Tabs --}}
        <div class="inline-flex flex-wrap items-center gap-2 rounded-[22px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-2 shadow-[0_4px_0_rgba(232,224,204,0.85),0_10px_20px_rgba(23,23,23,0.05)]" role="tablist" aria-label="Subscription management sections">
            <button
                type="button"
                role="tab"
                :aria-selected="(activeTab === 'subscriptions').toString()"
                @click="switchTab('subscriptions')"
                :class="activeTab === 'subscriptions'
                    ? 'bg-[#171717] text-white border-[#171717]'
                    : 'bg-white text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                class="admin-tab"
            >
                <span>Restaurant Subscriptions</span>
                <span
                    :class="activeTab === 'subscriptions' ? 'bg-white/20 text-white' : 'bg-[#ECE8DE]/80 text-[#171717]'"
                    class="admin-tab-count"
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
                    class="admin-tab"
                >
                    <span>Plans &amp; Benefits</span>
                    <span
                        :class="activeTab === 'plans' ? 'bg-white/20 text-white' : 'bg-[#ECE8DE]/80 text-[#171717]'"
                        class="admin-tab-count"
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
                    class="admin-tab"
                >
                    <span>Invoices &amp; Payments</span>
                    <span
                        x-show="invoicesLoaded"
                        x-cloak
                        :class="activeTab === 'invoices' ? 'bg-white/20 text-white' : 'bg-[#ECE8DE]/80 text-[#171717]'"
                        class="admin-tab-count"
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
            <section class="admin-filter-panel" aria-label="Subscription filters">
                @php
                    $subscriptionStatusTabs = [
                        ['value' => '', 'label' => 'All'],
                        ['value' => 'pending', 'label' => 'Pending'],
                        ['value' => 'active', 'label' => 'Active'],
                        ['value' => 'suspended', 'label' => 'Suspended'],
                        ['value' => 'cancelled', 'label' => 'Cancelled'],
                        ['value' => 'expired', 'label' => 'Expired'],
                    ];
                @endphp
                <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by subscription status">
                    @foreach ($subscriptionStatusTabs as $tab)
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="(filters.status === @js($tab['value'])).toString()"
                            @click="filters.status = @js($tab['value']); applyFilters()"
                            :class="filters.status === @js($tab['value'])
                                ? 'border-[#171717] bg-[#171717] text-white'
                                : 'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717] hover:bg-[#FFFBE6]'"
                            class="admin-tab"
                        >
                            <span>{{ $tab['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <form @submit.prevent="applyFilters()" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-12">
                    <div class="sm:col-span-2 xl:col-span-4">
                        <label for="sub-q" class="admin-label">Search Restaurant</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#777777]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                </svg>
                            </span>
                            <input
                                id="sub-q"
                                type="search"
                                x-model="filters.q"
                                @input="onSubSearchInput()"
                                placeholder="Restaurant name or slug…"
                                class="admin-input pl-10"
                            />
                        </div>
                    </div>
                    <div class="xl:col-span-2">
                        <label for="sub-status" class="admin-label">Status</label>
                        <select id="sub-status" x-model="filters.status" @change="applyFilters()" class="admin-select">
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>
                    @if ($canManagePlans)
                        <div class="xl:col-span-2">
                            <label for="sub-plan" class="admin-label">Plan</label>
                            <select id="sub-plan" x-model="filters.subscription_plan_id" @change="applyFilters()" class="admin-select">
                                <option value="">All plans</option>
                                <template x-for="plan in plans" :key="plan.id">
                                    <option :value="plan.id" x-text="plan.name"></option>
                                </template>
                            </select>
                        </div>
                    @endif
                    <div class="xl:col-span-1">
                        <label for="sub-per-page" class="admin-label">Rows</label>
                        <select id="sub-per-page" x-model="perPage" @change="changePerPage()" class="admin-select">
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <div class="flex items-end justify-end gap-2 {{ $canManagePlans ? 'xl:col-span-3' : 'xl:col-span-5' }}">
                        <button type="submit" :disabled="loading" class="admin-btn admin-btn-primary">Apply</button>
                        <button type="button" @click="resetFilters()" :disabled="loading || !hasActiveFilters" class="admin-btn admin-btn-secondary">Reset</button>
                        <x-admin.view-toggle />
                    </div>
                </form>
            </section>

            <div x-show="loading && !loaded" x-cloak class="admin-loading-state" aria-busy="true">Loading subscriptions…</div>

            <div x-show="loaded && !loadError && items.length === 0" x-cloak class="admin-empty-state">
                <p class="admin-empty-title">No subscriptions found</p>
                <p class="admin-empty-text">Try adjusting the restaurant search, plan, or status filter.</p>
                <button
                    type="button"
                    x-show="hasActiveFilters"
                    @click="resetFilters()"
                    class="admin-btn admin-btn-sm admin-btn-primary mt-4"
                >
                    Clear all filters
                </button>
            </div>

            <div x-show="loaded && items.length > 0" x-cloak class="space-y-4">
                @if ($canManage)
                    <x-admin.bulk-bar>
                        <button type="button" x-show="hasEligibleSelection(['active'], 'status')" @click="runBulkAction('suspend', { label: 'Suspend Subscriptions', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-amber-600 text-white hover:bg-amber-700">Suspend</button>
                        <button type="button" x-show="hasEligibleSelection(['suspended'], 'status')" @click="runBulkAction('resume', { label: 'Resume Subscriptions' })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-emerald-600 text-white hover:bg-emerald-700">Resume</button>
                    </x-admin.bulk-bar>
                @endif
                <div x-show="viewMode === 'table'" class="admin-table-card">
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <caption class="sr-only">Restaurant subscriptions, plans, and payment state</caption>
                        <thead>
                            <tr>
                                @if ($canManage)
                                    <th scope="col" class="w-10">
                                        <input type="checkbox" :checked="allPageSelected()" @change="toggleSelectPage()" aria-label="Select this page" title="Select this page" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                    </th>
                                @endif
                                <th scope="col">Restaurant</th>
                                <th scope="col">Plan &amp; Charge</th>
                                <th scope="col">Limits</th>
                                <th scope="col">Period &amp; Payment</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="item in items" :key="item.id">
                                <tr>
                                    @if ($canManage)
                                        <td>
                                            <input type="checkbox" :checked="isSelected(item.id)" @change="toggleRow(item.id, item)" :aria-label="'Select subscription #' + item.id" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                        </td>
                                    @endif
                                    <td>
                                        <div class="font-bold text-[#171717]" x-text="item.restaurant_profile?.name || '—'"></div>
                                        <div class="mt-0.5 font-mono text-[11px] text-[#777777]" x-text="item.restaurant_profile?.slug ? `@${item.restaurant_profile.slug}` : ''"></div>
                                    </td>
                                    <td>
                                        <div class="text-xs font-bold text-[#171717]" x-text="item.plan?.name || '—'"></div>
                                        <div class="mt-0.5 text-xs text-[#777777]">
                                            <span x-text="adminFormatMoney(item.plan?.price)"></span>
                                            / <span class="capitalize" x-text="item.plan?.billing_cycle || '—'"></span>
                                        </div>
                                        <div class="mt-0.5 text-xs text-[#777777]" x-show="item.commission_rate_snapshot !== null && item.commission_rate_snapshot !== undefined">
                                            Commission: <span class="font-semibold text-[#171717]" x-text="`${item.commission_rate_snapshot}%`"></span>
                                        </div>
                                    </td>
                                    <td class="text-xs text-[#777777]">
                                        <div>Branches: <span class="font-semibold text-[#171717]" x-text="item.max_branches_snapshot ?? 0"></span></div>
                                        <div class="mt-0.5">Items: <span class="font-semibold text-[#171717]" x-text="item.max_menu_items_snapshot ?? 'Unlimited'"></span></div>
                                    </td>
                                    <td class="text-xs text-[#777777]">
                                        <div>
                                            <span x-text="item.starts_at ? adminFormatDate(item.starts_at) : 'Not started'"></span>
                                            &ndash;
                                            <span x-text="item.ends_at ? adminFormatDate(item.ends_at) : (item.plan?.is_lifetime ? 'Lifetime' : '—')"></span>
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span x-show="item.is_complimentary" class="admin-badge admin-badge-sm border-[#FFD900] bg-[#FFFBE6] text-[#171717]">Complimentary</span>
                                            <span
                                                x-show="item.invoice"
                                                class="admin-badge admin-badge-sm"
                                                :class="adminStatusClass(item.invoice?.status)"
                                                x-text="`Invoice ${adminLabel(item.invoice?.status || '')}`"
                                            ></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="admin-badge" :class="adminStatusClass(item.status)" x-text="adminLabel(item.status)"></span>
                                    </td>
                                    <td class="align-middle">
                                        <div class="grid grid-cols-2 gap-1.5 min-w-[184px] [&_button]:w-full [&_a]:w-full lg:flex lg:flex-nowrap lg:items-center lg:justify-end lg:[&_button]:w-auto lg:[&_a]:w-auto">
                                            <a :href="detailPageUrl(item)" class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap">View</a>
                                            @if ($canManage)
                                                <button type="button" x-show="item.status !== 'active'" @click="openActivateModal(item)" :disabled="busyKey === 'subscription-' + item.id" class="admin-btn admin-btn-sm admin-btn-success whitespace-nowrap">Activate</button>
                                                <button type="button" x-show="item.status === 'active'" @click="setStatus(item, 'suspended')" :disabled="busyKey === 'subscription-' + item.id" class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap">Suspend</button>
                                                <button type="button" x-show="item.status === 'active' || item.status === 'pending'" @click="setStatus(item, 'cancelled')" :disabled="busyKey === 'subscription-' + item.id" class="admin-btn admin-btn-sm admin-btn-danger whitespace-nowrap">Cancel</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                </div>

                <div x-show="viewMode === 'grid'" x-cloak class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <template x-for="item in items" :key="'grid-' + item.id">
                        <article class="admin-card p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        @if ($canManage)
                                            <input type="checkbox" :checked="isSelected(item.id)" @change="toggleRow(item.id, item)" :aria-label="'Select ' + (item.restaurant_profile?.name || 'subscription')" class="mt-1 rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                        @endif
                                        <div class="min-w-0">
                                            <h3 class="font-bold text-sm text-[#171717] truncate" x-text="item.restaurant_profile?.name || '—'"></h3>
                                            <div class="text-xs font-semibold text-[#555555]" x-text="`${item.plan?.name || '—'} (${adminFormatMoney(item.plan?.price)})`"></div>
                                        </div>
                                    </div>
                                    <span class="admin-badge shrink-0" :class="adminStatusClass(item.status)" x-text="adminLabel(item.status)"></span>
                                </div>
                                <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3 text-xs space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[#777777]">Invoice</span>
                                        <span class="admin-badge" :class="adminStatusClass(item.invoice?.status || 'pending')" x-text="item.invoice ? adminLabel(item.invoice.status) : 'None'"></span>
                                    </div>
                                    <div class="text-[#555555]" x-text="`Start: ${adminFormatDateTime(item.starts_at || item.activation?.effective_starts_at) || '—'}`"></div>
                                    <div class="text-[#555555]" x-text="`End: ${(item.ends_at || item.activation?.effective_ends_at) ? adminFormatDateTime(item.ends_at || item.activation?.effective_ends_at) : (item.plan?.is_lifetime ? 'Lifetime' : '—')}`"></div>
                                    <div class="font-semibold text-[#171717]" x-text="`Plan Reach: ${item.plan?.max_delivery_radius_km ?? 5} km max radius`"></div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 [&_button]:w-full [&_a]:w-full sm:flex sm:flex-wrap sm:items-center sm:justify-end sm:[&_button]:w-auto sm:[&_a]:w-auto pt-3 border-t border-[#ECE8DE]">
                                <a :href="detailPageUrl(item)" class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap">View</a>
                                @if ($canManage)
                                    <button type="button" x-show="item.status !== 'active'" @click="setStatus(item, 'active')" :disabled="busyKey === 'subscription-' + item.id" class="admin-btn admin-btn-sm admin-btn-success whitespace-nowrap">Activate</button>
                                    <button type="button" x-show="item.status === 'active'" @click="setStatus(item, 'suspended')" :disabled="busyKey === 'subscription-' + item.id" class="admin-btn admin-btn-sm admin-btn-warning whitespace-nowrap">Suspend</button>
                                    <button type="button" x-show="item.status !== 'cancelled'" @click="setStatus(item, 'cancelled')" :disabled="busyKey === 'subscription-' + item.id" class="admin-btn admin-btn-sm admin-btn-danger whitespace-nowrap">Cancel</button>
                                @endif
                            </div>
                        </article>
                    </template>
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

                <div x-show="plansLoading" class="admin-loading-state" aria-busy="true">Loading subscription plans…</div>

                <div x-show="!plansLoading && plans.length === 0" class="admin-empty-state">
                    <p class="admin-empty-title">No subscription plans configured</p>
                    <p class="admin-empty-text">Create your first plan to define pricing, commission rates, branch limits, and benefits.</p>
                    <button type="button" @click="openCreatePlan()" class="admin-btn admin-btn-primary mt-4">+ Create Plan</button>
                </div>

                <div x-show="!plansLoading && plans.length > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    <template x-for="plan in plans" :key="plan.id">
                        <article class="admin-card flex flex-col justify-between gap-4 p-5">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="font-display font-bold text-xl text-[#171717]" x-text="plan.name"></h3>
                                        <p class="text-xs font-mono text-[#777777]" x-text="plan.slug"></p>
                                    </div>
                                    <span
                                        class="admin-badge"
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
                                        class="admin-btn admin-btn-sm admin-btn-accent"
                                    >Edit</button>
                                    <button
                                        type="button"
                                        @click="togglePlanActive(plan)"
                                        :disabled="busyKey !== null"
                                        class="admin-btn admin-btn-sm admin-btn-secondary"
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
                <section class="admin-filter-panel" aria-label="Invoice filters">
                    @php
                        $invoiceStatusTabs = [
                            ['value' => '', 'label' => 'All'],
                            ['value' => 'pending', 'label' => 'Pending'],
                            ['value' => 'paid', 'label' => 'Paid'],
                            ['value' => 'overdue', 'label' => 'Overdue'],
                            ['value' => 'void', 'label' => 'Void'],
                        ];
                    @endphp
                    <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by invoice status">
                        @foreach ($invoiceStatusTabs as $tab)
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="(invoiceFilters.status === @js($tab['value'])).toString()"
                                @click="invoiceFilters.status = @js($tab['value']); loadInvoices(1)"
                                :class="invoiceFilters.status === @js($tab['value'])
                                    ? 'border-[#171717] bg-[#171717] text-white'
                                    : 'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717] hover:bg-[#FFFBE6]'"
                                class="admin-tab"
                            >
                                <span>{{ $tab['label'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <form @submit.prevent="loadInvoices(1)" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-12">
                        <div class="xl:col-span-5">
                            <label for="inv-q" class="admin-label">Search Invoices</label>
                            <input
                                id="inv-q"
                                type="search"
                                x-model="invoiceFilters.q"
                                @input="onInvoiceSearchInput()"
                                placeholder="Invoice #, reference, restaurant…"
                                class="admin-input"
                            />
                        </div>
                        <div class="xl:col-span-3">
                            <label for="inv-status" class="admin-label">Payment Status</label>
                            <select id="inv-status" x-model="invoiceFilters.status" @change="loadInvoices(1)" class="admin-select">
                                <option value="">All statuses</option>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="overdue">Overdue</option>
                                <option value="void">Void</option>
                            </select>
                        </div>
                        <div class="flex items-end justify-end xl:col-span-4">
                            <button type="button" @click="resetInvoiceFilters()" :disabled="invoicesLoading || (!invoiceFilters.q && !invoiceFilters.status)" class="admin-btn admin-btn-secondary">Reset</button>
                        </div>
                    </form>
                </section>

                <div x-show="invoicesError" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="invoicesError"></div>

                <div x-show="invoicesLoading" class="admin-loading-state" aria-busy="true">Loading subscription invoices…</div>

                <div x-show="!invoicesLoading && invoices.length === 0" class="admin-empty-state">
                    <p class="admin-empty-title">No subscription invoices found</p>
                    <p class="admin-empty-text">Invoices appear automatically when paid restaurant subscriptions are billed or activated.</p>
                    <button
                        type="button"
                        x-show="invoiceFilters.q || invoiceFilters.status"
                        @click="resetInvoiceFilters()"
                        class="admin-btn admin-btn-sm admin-btn-primary mt-4"
                    >
                        Clear invoice filters
                    </button>
                </div>

                <div x-show="!invoicesLoading && invoices.length > 0" class="admin-table-card">
                    <div class="overflow-x-auto">
                        <table class="admin-table">
                            <caption class="sr-only">Subscription invoices and payment status</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Invoice</th>
                                    <th scope="col">Restaurant</th>
                                    <th scope="col">Plan &amp; Amount</th>
                                    <th scope="col">Payment</th>
                                    <th scope="col">Status</th>
                                    @if ($canManagePayments)
                                        <th scope="col" class="text-right">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="inv in invoices" :key="inv.id">
                                    <tr>
                                        <td>
                                            <div class="font-mono text-xs font-bold text-[#171717]" x-text="inv.invoice_number || ('#' + inv.id)"></div>
                                            <div class="mt-0.5 text-xs text-[#777777]">Issued <span x-text="adminFormatDate(inv.issued_at || inv.created_at)"></span></div>
                                        </td>
                                        <td>
                                            <div class="font-bold text-[#171717]" x-text="inv.restaurant_profile?.name || '—'"></div>
                                            <div class="mt-0.5 font-mono text-[11px] text-[#777777]" x-text="inv.restaurant_profile?.slug ? `@${inv.restaurant_profile.slug}` : ''"></div>
                                        </td>
                                        <td class="text-xs">
                                            <div class="font-bold text-[#171717]" x-text="adminFormatMoney(inv.amount)"></div>
                                            <div class="mt-0.5 text-[#777777]" x-text="(inv.plan?.name || 'Plan') + (inv.billing_cycle ? ' • ' + inv.billing_cycle : '')"></div>
                                        </td>
                                        <td class="text-xs text-[#777777]">
                                            <div class="font-semibold text-[#171717]" x-text="inv.payment_method ? adminLabel(inv.payment_method) : '—'"></div>
                                            <div class="font-mono" x-text="inv.payment_reference || 'No reference'"></div>
                                            <div x-show="inv.paid_at" class="text-emerald-700">Paid <span x-text="adminFormatDateTime(inv.paid_at)"></span></div>
                                        </td>
                                        <td>
                                            <span class="admin-badge" :class="adminStatusClass(inv.status)" x-text="adminLabel(inv.status)"></span>
                                        </td>
                                        @if ($canManagePayments)
                                            <td>
                                                <div class="flex justify-end">
                                                    <button
                                                        type="button"
                                                        x-show="inv.status !== 'paid' && inv.status !== 'void' && inv.payment_method && inv.payment_method !== 'mmqr'"
                                                        @click="openPayModal(inv)"
                                                        :disabled="busyKey === 'invoice-pay-' + inv.id"
                                                        class="admin-btn admin-btn-sm admin-btn-success"
                                                    >Mark Paid</button>
                                                    <span
                                                        x-show="inv.status !== 'paid' && inv.status !== 'void' && (!inv.payment_method || inv.payment_method === 'mmqr')"
                                                        class="text-xs font-semibold text-[#777777]"
                                                    >MMQR Payment Only</span>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Invoices Pagination --}}
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center" x-show="!invoicesLoading && invoicesMeta.total > 0">
                    <p class="text-xs font-semibold text-[#777777]">
                        Showing <span x-text="invoicesMeta.from"></span>&ndash;<span x-text="invoicesMeta.to"></span> of <span x-text="invoicesMeta.total"></span> invoices
                    </p>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="loadInvoices(invoicesMeta.current_page - 1)" :disabled="invoicesMeta.current_page <= 1 || invoicesLoading" class="admin-btn admin-btn-sm admin-btn-secondary">Previous</button>
                        <span class="px-1.5 text-xs font-bold text-[#171717]">Page <span x-text="invoicesMeta.current_page"></span> of <span x-text="invoicesMeta.last_page"></span></span>
                        <button type="button" @click="loadInvoices(invoicesMeta.current_page + 1)" :disabled="invoicesMeta.current_page >= invoicesMeta.last_page || invoicesLoading" class="admin-btn admin-btn-sm admin-btn-secondary">Next</button>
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
                <form @submit.prevent="submitActivation()" class="admin-card relative z-10 w-full max-w-lg space-y-4 p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]">Activate Subscription</h3>
                            <p class="text-xs text-[#777777] mt-0.5" x-text="(activatingItem?.restaurant_profile?.name || '') + ' • ' + (activatingItem?.plan?.name || '') + ' (' + adminFormatMoney(activatingItem?.plan?.price) + ')'"></p>
                        </div>
                        <button type="button" @click="closeActivateModal()" class="admin-btn admin-btn-xs admin-btn-secondary">✕</button>
                    </div>

                    <div x-show="activatingItem?.invoice?.status === 'paid'" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                        MMQR invoice is paid. Ready for activation.
                    </div>
                    <div x-show="activatingItem?.invoice?.status !== 'paid' && Number(activatingItem?.plan?.price || 0) > 0 && !activateForm.is_complimentary" class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-800">
                        Paid plans require a verified MMQR invoice payment before activation (unless marked complimentary).
                    </div>

                    <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 space-y-2 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Effective Start</div>
                                <div class="mt-0.5 font-bold text-[#171717]" x-text="adminFormatDateTime(activatingItem?.activation?.effective_starts_at) || 'Calculated by server'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Computed End</div>
                                <div class="mt-0.5 font-bold text-[#171717]" x-text="activatingItem?.activation?.effective_ends_at ? adminFormatDateTime(activatingItem.activation.effective_ends_at) : (activatingItem?.plan?.is_lifetime ? 'Lifetime (No Expiry)' : 'Calculated by server')"></div>
                            </div>
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Plan Reach</div>
                                <div class="mt-0.5 font-bold text-[#171717]" x-text="(activatingItem?.plan?.max_delivery_radius_km ?? 5) + ' km max radius'"></div>
                            </div>
                        </div>
                        <p class="text-[11px] text-[#666666]" x-show="activatingItem?.activation?.schedule_message" x-text="activatingItem?.activation?.schedule_message"></p>
                    </div>

                    <label class="flex items-center gap-2.5 rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] px-3.5 py-2.5 text-xs font-bold text-[#171717] cursor-pointer">
                        <input type="checkbox" x-model="activateForm.is_complimentary" class="rounded border-[#CFC9BC]" />
                        <span>Mark as Complimentary (waive payment requirement; audited)</span>
                    </label>

                    <div>
                        <label class="admin-label">Activation Note (Optional)</label>
                        <input type="text" x-model="activateForm.activation_reason" placeholder="Optional activation or complimentary note" class="admin-input" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closeActivateModal()" class="admin-btn admin-btn-sm admin-btn-secondary">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="admin-btn admin-btn-sm admin-btn-success">Confirm &amp; Activate</button>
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
                <form @submit.prevent="savePlan()" class="admin-card relative z-10 max-h-[90vh] w-full max-w-xl space-y-4 overflow-y-auto p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]" x-text="editingPlanId ? 'Edit Subscription Plan' : 'Create Subscription Plan'"></h3>
                            <p class="text-xs text-[#777777] mt-0.5">Configure pricing, commission rate, branch/menu limits, and plan benefits.</p>
                        </div>
                        <button type="button" @click="closePlanModal()" class="admin-btn admin-btn-xs admin-btn-secondary">✕</button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="admin-label">Plan Name *</label>
                            <input type="text" required x-model="planForm.name" placeholder="e.g. Growth" class="admin-input" />
                        </div>
                        <div x-show="!editingPlanId">
                            <label class="admin-label">Slug (Auto if blank)</label>
                            <input type="text" x-model="planForm.slug" placeholder="e.g. growth" class="admin-input font-mono" />
                        </div>
                    </div>

                    <div>
                        <label class="admin-label">Description / Offer Summary</label>
                        <textarea rows="2" x-model="planForm.description" placeholder="Ideal for expanding brands..." class="admin-input"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="admin-label">Charge (MMK) *</label>
                            <input type="number" step="0.01" min="0" required x-model="planForm.price" class="admin-input" />
                        </div>
                        <div>
                            <label class="admin-label">Commission (%) *</label>
                            <input type="number" step="0.01" min="0" max="100" required x-model="planForm.commission_rate" class="admin-input" />
                        </div>
                        <div>
                            <label class="admin-label">Billing Cycle *</label>
                            <select x-model="planForm.billing_cycle" @change="onPlanCycleChange()" class="admin-input">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                                <option value="lifetime">Lifetime</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="admin-label">Max Branches *</label>
                            <input type="number" min="1" required x-model="planForm.max_branches" class="admin-input" />
                        </div>
                        <div>
                            <label class="admin-label">Max Menu Items (Blank = Unlimited)</label>
                            <input type="number" min="1" x-model="planForm.max_menu_items" placeholder="Unlimited" class="admin-input" />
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
                        <button type="button" @click="closePlanModal()" class="admin-btn admin-btn-sm admin-btn-secondary">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="admin-btn admin-btn-sm admin-btn-primary" x-text="editingPlanId ? 'Save Changes' : 'Create Plan'"></button>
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
                <form @submit.prevent="submitMarkPaid()" class="admin-card relative z-10 w-full max-w-md space-y-4 p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]">Verify Invoice Payment</h3>
                            <p class="text-xs text-[#777777] mt-0.5" x-text="(payingInvoice?.invoice_number || '') + ' • ' + adminFormatMoney(payingInvoice?.amount)"></p>
                        </div>
                        <button type="button" @click="closePayModal()" class="admin-btn admin-btn-xs admin-btn-secondary">✕</button>
                    </div>

                    <div>
                        <label class="admin-label">Payment Method</label>
                        <select x-model="payForm.payment_method" class="admin-input">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="kbzpay">KBZPay</option>
                            <option value="wavepay">WavePay</option>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>

                    <div>
                        <label class="admin-label">Payment Reference</label>
                        <input type="text" x-model="payForm.payment_reference" placeholder="Receipt or bank transaction ID" class="admin-input" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closePayModal()" class="admin-btn admin-btn-sm admin-btn-secondary">Cancel</button>
                        <button type="submit" :disabled="busyKey !== null" class="admin-btn admin-btn-sm admin-btn-success">Confirm Paid</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-admin-layout>
