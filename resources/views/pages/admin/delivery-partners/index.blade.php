@php
    $adminUser = auth()->user();
    $canVerify = $adminUser?->hasPermission('delivery_partners.verify') ?? false;
    $statusTabs = [
        ['value' => '', 'label' => 'All'],
        ['value' => 'pending', 'label' => 'Pending'],
        ['value' => 'approved', 'label' => 'Approved'],
        ['value' => 'rejected', 'label' => 'Rejected'],
        ['value' => 'suspended', 'label' => 'Suspended'],
    ];
@endphp

<x-admin-layout title="Delivery Partners — HuHu Admin">
    <div
        x-data="adminApprovalList(@js([
            'endpoint' => route('admin.delivery-partners.index'),
            'filters' => ['q' => '', 'verification_status' => ''],
            'perPage' => 15,
            'actionUrlTemplate' => route('admin.delivery-partners.verification', ['deliveryPartner' => '__ID__']),
            'bulkEndpoint' => $canVerify ? route('admin.delivery-partners.bulk') : '',
            'detailUrlTemplate' => route('admin.delivery-partners.show', ['deliveryPartner' => '__ID__']),
            'statusField' => 'verification_status',
            'actionLabel' => 'Delivery Partner',
            'canApprove' => $canVerify,
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Rider Verification
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Delivery Partners</h2>
                    <p class="mt-1.5 text-sm text-white/75">Review rider verification, NRC documents, vehicle details, and availability.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 text-xs font-semibold text-white/80 rounded-2xl bg-white/5 border border-white/10 p-2.5 backdrop-blur-sm shrink-0">
                    <span x-show="loading && loaded" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-2.5 py-1 font-extrabold text-[#171717]">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-[#171717]"></span>
                        Updating…
                    </span>
                    <span class="px-1">Total: <span class="font-extrabold text-[#FFD900]" x-text="meta.total ?? 0"></span></span>
                    <x-admin.view-toggle />
                </div>
            </div>
        </header>

        <section class="admin-filter-panel" aria-label="Delivery partner filters">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by verification status">
                @foreach ($statusTabs as $tab)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(filters.verification_status === @js($tab['value'])).toString()"
                        @click="setApprovalFilter(@js($tab['value']))"
                        :class="filters.verification_status === @js($tab['value'])
                            ? 'border-[#171717] bg-[#171717] text-white'
                            : 'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717] hover:bg-[#FFFBE6]'"
                        class="admin-tab"
                    >
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <form @submit.prevent="applyFilters()" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-12">
                <div class="sm:col-span-2 xl:col-span-6">
                    <label for="rider-q" class="admin-label">Search</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#777777]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                        </span>
                        <input id="rider-q" type="search" x-model="filters.q" placeholder="Search name, phone, email, vehicle…" class="admin-input pl-10" />
                    </div>
                </div>
                <div class="xl:col-span-3">
                    <label for="rider-status" class="admin-label">Verification</label>
                    <select id="rider-status" x-model="filters.verification_status" class="admin-select">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <div class="xl:col-span-1">
                    <label for="rider-per-page" class="admin-label">Rows</label>
                    <select id="rider-per-page" x-model="perPage" @change="changePerPage()" class="admin-select">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
                <div class="flex items-end justify-end gap-2 xl:col-span-2">
                    <button type="submit" :disabled="loading" class="admin-btn admin-btn-primary">Apply</button>
                    <button type="button" @click="resetFilters()" :disabled="loading || !hasActiveFilters" class="admin-btn admin-btn-secondary">Reset</button>
                </div>
            </form>
        </section>

        <x-admin.feedback />

        @if ($canVerify)
            <x-admin.bulk-bar>
                <button type="button" x-show="hasEligibleSelection(['pending'], 'verification_status')" @click="runBulkAction('verify', { label: 'Verify Delivery Partners' })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-emerald-600 text-white hover:bg-emerald-700">Verify</button>
                <button type="button" x-show="hasEligibleSelection(['pending'], 'verification_status')" @click="runBulkAction('reject', { label: 'Reject Delivery Partners', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-[#D92D20] text-white hover:bg-[#B42318]">Reject</button>
                <button type="button" x-show="hasEligibleSelection(['approved'], 'verification_status')" @click="runBulkAction('suspend', { label: 'Suspend Delivery Partners', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-amber-600 text-white hover:bg-amber-700">Suspend</button>
                <button type="button" x-show="hasEligibleSelection(['suspended', 'rejected'], 'verification_status')" @click="runBulkAction('reactivate', { label: 'Reactivate Delivery Partners' })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-[#171717] text-[#FFD900] hover:bg-[#2a2a2a]">Reactivate</button>
            </x-admin.bulk-bar>
        @endif

        <div x-show="loading && !loaded" x-cloak class="admin-loading-state" aria-busy="true">Loading delivery partners…</div>

        <div x-show="loaded && !loadError && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No delivery partners found</p>
            <p class="admin-empty-text">Try adjusting your search keywords or verification status filter.</p>
            <button
                type="button"
                x-show="hasActiveFilters"
                @click="resetFilters()"
                class="admin-btn admin-btn-sm admin-btn-primary mt-4"
            >
                Clear all filters
            </button>
        </div>

        <div x-show="loaded && items.length > 0 && viewMode === 'table'" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Delivery partners and verification status</caption>
                    <thead>
                        <tr>
                            @if ($canVerify)
                                <th scope="col" class="w-10">
                                    <input type="checkbox" :checked="allPageSelected()" @change="toggleSelectPage()" aria-label="Select this page" title="Select this page" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                </th>
                            @endif
                            <th scope="col">Rider</th>
                            <th scope="col">Vehicle</th>
                            <th scope="col">Verification</th>
                            <th scope="col">Availability</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                @if ($canVerify)
                                    <td>
                                        <input type="checkbox" :checked="isSelected(item.id)" @change="toggleRow(item.id, item)" :aria-label="'Select ' + (item.user?.name || 'rider')" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                    </td>
                                @endif
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 shrink-0 rounded-xl border border-[#ECE8DE] bg-[#FFFBE6] overflow-hidden flex items-center justify-center">
                                            <img x-show="item.avatar_url" :src="item.avatar_url" :alt="item.user?.name || 'Rider profile'" class="h-full w-full object-cover" />
                                            <span x-show="!item.avatar_url" class="text-[11px] font-extrabold text-[#171717]" x-text="(item.user?.name || 'RD').slice(0, 2).toUpperCase()"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#171717]" x-text="item.user?.name || '—'"></div>
                                            <div class="mt-0.5 text-xs text-[#777777]" x-text="item.user?.email || 'No email'"></div>
                                            <div class="mt-0.5 text-xs text-[#777777]" x-text="item.user?.phone || 'No phone'"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-xs font-semibold capitalize text-[#171717]" x-text="item.vehicle_type || '—'"></div>
                                    <div class="mt-0.5 font-mono text-[11px] text-[#777777]" x-text="item.vehicle_number || 'No plate number'"></div>
                                </td>
                                <td>
                                    <span class="admin-badge" :class="adminStatusClass(item.verification_status)" x-text="adminLabel(item.verification_status)"></span>
                                </td>
                                <td>
                                    <span class="admin-badge" :class="adminStatusClass(item.availability_status || 'offline')" x-text="adminLabel(item.availability_status || 'offline')"></span>
                                </td>
                                <td class="align-middle">
                                    <div class="grid grid-cols-2 gap-1.5 min-w-[184px] [&_button]:w-full [&_a]:w-full lg:flex lg:flex-nowrap lg:items-center lg:justify-end lg:[&_button]:w-auto lg:[&_a]:w-auto">
                                        <a :href="detailPageUrl(item)" class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap">View</a>
                                        @if ($canVerify)
                                            <x-admin.approval-actions status-field="verification_status" class="contents" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="loaded && items.length > 0 && viewMode === 'grid'" x-cloak class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="item in items" :key="'grid-' + item.id">
                <article class="admin-card p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-3 min-w-0">
                                @if ($canVerify)
                                    <input type="checkbox" :checked="isSelected(item.id)" @change="toggleRow(item.id, item)" :aria-label="'Select ' + (item.user?.name || 'rider')" class="mt-1 rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                @endif
                                <div class="h-11 w-11 shrink-0 rounded-2xl border border-[#ECE8DE] bg-[#FFFBE6] overflow-hidden flex items-center justify-center">
                                    <img x-show="item.avatar_url" :src="item.avatar_url" :alt="item.user?.name || 'Rider profile'" class="h-full w-full object-cover" />
                                    <span x-show="!item.avatar_url" class="text-xs font-extrabold text-[#171717]" x-text="(item.user?.name || 'RD').slice(0, 2).toUpperCase()"></span>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-sm text-[#171717] truncate" x-text="item.user?.name || '—'"></h3>
                                    <div class="text-xs text-[#777777] capitalize" x-text="item.vehicle_type || 'No vehicle'"></div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <span class="admin-badge" :class="adminStatusClass(item.verification_status)" x-text="adminLabel(item.verification_status)"></span>
                                <span class="admin-badge" :class="adminStatusClass(item.availability_status || 'offline')" x-text="adminLabel(item.availability_status || 'offline')"></span>
                            </div>
                        </div>
                        <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3 text-xs space-y-1">
                            <div class="text-[#171717] font-medium truncate" x-text="item.user?.email || 'No email'"></div>
                            <div class="text-[#777777]" x-text="item.user?.phone || 'No phone'"></div>
                            <div class="font-mono text-[11px] text-[#777777]" x-text="item.vehicle_number ? ('Plate: ' + item.vehicle_number) : 'No plate number'"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 [&_button]:w-full [&_a]:w-full sm:flex sm:flex-wrap sm:items-center sm:justify-end sm:[&_button]:w-auto sm:[&_a]:w-auto pt-3 border-t border-[#ECE8DE]">
                        <a :href="detailPageUrl(item)" class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap">View</a>
                        @if ($canVerify)
                            <x-admin.approval-actions status-field="verification_status" class="contents" />
                        @endif
                    </div>
                </article>
            </template>
        </div>

        <x-admin.pagination label="delivery partners" />
    </div>
</x-admin-layout>
