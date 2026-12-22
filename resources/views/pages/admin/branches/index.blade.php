@php
    $adminUser = auth()->user();
    $canApprove = $adminUser?->hasPermission('branches.approve') ?? false;
    $statusTabs = [
        ['value' => '', 'label' => 'All'],
        ['value' => 'pending', 'label' => 'Pending'],
        ['value' => 'approved', 'label' => 'Approved'],
        ['value' => 'rejected', 'label' => 'Rejected'],
        ['value' => 'suspended', 'label' => 'Suspended'],
    ];
@endphp

<x-admin-layout title="Branches — HuHu Admin">
    <div
        x-data="adminApprovalList(@js([
            'endpoint' => route('admin.branches.index'),
            'filters' => ['q' => '', 'approval_status' => ''],
            'perPage' => 15,
            'actionUrlTemplate' => route('admin.branches.approval', ['branch' => '__ID__']),
            'bulkEndpoint' => $canApprove ? route('admin.branches.bulk') : '',
            'detailUrlTemplate' => route('admin.branches.show', ['branch' => '__ID__']),
            'statusField' => 'approval_status',
            'actionLabel' => 'Branch',
            'canApprove' => $canApprove,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Branches</h2>
                <p class="mt-1 text-sm text-[#777777]">Review restaurant branch registrations, locations, and operating status.</p>
            </div>
            <div class="flex items-center gap-2 text-xs font-semibold text-[#777777]">
                <span x-show="loading && loaded" x-cloak class="inline-flex items-center gap-1.5 rounded-full border border-[#FFD900] bg-[#FFFBE6] px-2.5 py-1 font-bold text-[#171717]">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-[#171717]"></span>
                    Updating…
                </span>
                <span>Total: <span class="font-bold text-[#171717]" x-text="meta.total ?? 0"></span></span>
            </div>
        </header>

        <section class="admin-filter-panel" aria-label="Branch filters">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by approval status">
                @foreach ($statusTabs as $tab)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(filters.approval_status === @js($tab['value'])).toString()"
                        @click="setApprovalFilter(@js($tab['value']))"
                        :class="filters.approval_status === @js($tab['value'])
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
                    <label for="branch-q" class="admin-label">Search</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#777777]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                        </span>
                        <input id="branch-q" type="search" x-model="filters.q" placeholder="Search branch, city, township, phone…" class="admin-input pl-10" />
                    </div>
                </div>
                <div class="xl:col-span-3">
                    <label for="branch-approval" class="admin-label">Approval status</label>
                    <select id="branch-approval" x-model="filters.approval_status" class="admin-select">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <div class="xl:col-span-1">
                    <label for="branch-per-page" class="admin-label">Rows</label>
                    <select id="branch-per-page" x-model="perPage" @change="changePerPage()" class="admin-select">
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

        @if ($canApprove)
            <x-admin.bulk-bar>
                <button type="button" x-show="hasEligibleSelection(['pending'], 'approval_status')" @click="runBulkAction('approve', { label: 'Approve Branches' })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-emerald-600 text-white hover:bg-emerald-700">Approve</button>
                <button type="button" x-show="hasEligibleSelection(['pending'], 'approval_status')" @click="runBulkAction('reject', { label: 'Reject Branches', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-[#D92D20] text-white hover:bg-[#B42318]">Reject</button>
                <button type="button" x-show="hasEligibleSelection(['approved'], 'approval_status')" @click="runBulkAction('suspend', { label: 'Suspend Delivery Coverage', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-amber-600 text-white hover:bg-amber-700">Suspend Coverage</button>
                <button type="button" x-show="hasEligibleSelection(['suspended'], 'approval_status')" @click="runBulkAction('restore', { label: 'Restore Delivery Coverage' })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-[#171717] text-[#FFD900] hover:bg-[#2a2a2a]">Restore Coverage</button>
            </x-admin.bulk-bar>
        @endif

        <div x-show="loading && !loaded" x-cloak class="admin-loading-state" aria-busy="true">Loading branches…</div>

        <div x-show="loaded && !loadError && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No branches found</p>
            <p class="admin-empty-text">Try adjusting your search keywords or approval status filter.</p>
            <button
                type="button"
                x-show="hasActiveFilters"
                @click="resetFilters()"
                class="admin-btn admin-btn-sm admin-btn-primary mt-4"
            >
                Clear all filters
            </button>
        </div>

        <div x-show="loaded && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Restaurant branches and approval status</caption>
                    <thead>
                        <tr>
                            @if ($canApprove)
                                <th scope="col" class="w-10">
                                    <input type="checkbox" :checked="allPageSelected()" @change="toggleSelectPage()" aria-label="Select this page" title="Select this page" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                </th>
                            @endif
                            <th scope="col">Branch</th>
                            <th scope="col">Restaurant</th>
                            <th scope="col">Location</th>
                            <th scope="col">Approval</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                @if ($canApprove)
                                    <td>
                                        <input type="checkbox" :checked="isSelected(item.id)" @change="toggleRow(item.id, item)" :aria-label="'Select ' + (item.name || 'branch')" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                    </td>
                                @endif
                                <td>
                                    <div class="font-bold text-[#171717]" x-text="item.name || '—'"></div>
                                    <div class="mt-0.5 text-xs text-[#777777]" x-text="item.phone || 'No phone'"></div>
                                    <div class="mt-1 font-mono text-[11px] text-[#999999]" x-text="item.slug ? `@${item.slug}` : ''"></div>
                                </td>
                                <td>
                                    <div class="text-xs font-semibold text-[#171717]" x-text="item.restaurant_profile?.name || '—'"></div>
                                    <div class="mt-0.5 text-xs text-[#777777]" x-text="item.is_main ? 'Main branch' : 'Branch'"></div>
                                </td>
                                <td>
                                    <div class="max-w-xs text-xs text-[#555555]" x-text="[item.address, item.township, item.city].filter(Boolean).join(', ') || 'No address'"></div>
                                </td>
                                <td>
                                    <span class="admin-badge" :class="adminStatusClass(item.approval_status)" x-text="adminLabel(item.approval_status)"></span>
                                </td>
                                <td>
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a :href="detailPageUrl(item)" class="admin-btn admin-btn-sm admin-btn-secondary">View</a>
                                        @if ($canApprove)
                                            <x-admin.approval-actions status-field="approval_status" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="branches" />
    </div>
</x-admin-layout>
