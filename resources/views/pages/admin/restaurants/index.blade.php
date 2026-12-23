@php
    $adminUser = auth()->user();
    $canApprove = $adminUser?->hasPermission('restaurants.approve') ?? false;
@endphp

<x-admin-layout title="Restaurants — HuHu Admin">
    <div
        x-data="adminRestaurants(@js([
            'endpoint' => route('admin.restaurants.index'),
            'detailUrlTemplate' => route('admin.restaurants.show', ['restaurant' => '__ID__']),
            'filters' => ['q' => '', 'approval_status' => ''],
            'perPage' => 15,
            'searchDebounceMs' => 250,
            'actionUrlTemplate' => route('admin.restaurants.approval', ['restaurant' => '__ID__']),
            'bulkEndpoint' => $canApprove ? route('admin.restaurants.bulk') : '',
            'statusField' => 'approval_status',
            'actionLabel' => 'Restaurant',
            'canApprove' => $canApprove,
        ]))"
        @keydown.escape.window="if (reviewOpen) closeReview()"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Restaurants</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-extrabold text-[#FFD900]">
                            <svg class="h-3.5 w-3.5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            Read-only Review
                        </span>
                    </div>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Search, filter, and review restaurant partner profiles in real time. Restaurant details are read-only and cannot be edited here.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-white/80 rounded-2xl bg-white/5 border border-white/10 p-2.5 backdrop-blur-sm shrink-0">
                    <span x-show="searching && loaded" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-2.5 py-1 text-[#171717] font-extrabold">
                        <span class="h-2 w-2 rounded-full bg-[#171717] animate-pulse"></span>
                        Updating…
                    </span>
                    <span class="px-1">Showing <span class="font-extrabold text-[#FFD900]" x-text="meta.total ?? 0"></span> matching</span>
                    <x-admin.view-toggle />
                </div>
            </div>
        </header>

        {{-- Interactive Realtime Filter & Search Panel --}}
        <section class="admin-filter-panel" aria-label="Restaurant filters">
            {{-- Quick Status Filter Pills --}}
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by approval status">
                @php
                    $statusTabs = [
                        ['value' => '', 'label' => 'All', 'countKey' => 'all'],
                        ['value' => 'pending', 'label' => 'Pending', 'countKey' => 'pending'],
                        ['value' => 'approved', 'label' => 'Approved', 'countKey' => 'approved'],
                        ['value' => 'rejected', 'label' => 'Rejected', 'countKey' => 'rejected'],
                        ['value' => 'suspended', 'label' => 'Suspended', 'countKey' => 'suspended'],
                    ];
                @endphp
                @foreach ($statusTabs as $tab)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(filters.approval_status === @js($tab['value'])).toString()"
                        @click="setApprovalFilter(@js($tab['value']))"
                        :class="filters.approval_status === @js($tab['value'])
                            ? 'bg-[#171717] text-white border-[#171717]'
                            : 'bg-[#FFFDF8] text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                        class="admin-tab"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span
                            :class="filters.approval_status === @js($tab['value'])
                                ? 'bg-white/20 text-white'
                                : 'bg-[#ECE8DE]/70 text-[#171717]'"
                            class="admin-tab-count"
                            x-text="statusCounts[@js($tab['countKey'])] ?? 0"
                        ></span>
                    </button>
                @endforeach
            </div>

            <form @submit.prevent="applyFilters()" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 xl:col-span-6">
                    <label for="restaurant-q" class="admin-label">Realtime Search</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#777777]">
                            <svg x-show="!searching" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                            <svg x-show="searching" x-cloak class="h-4 w-4 animate-spin text-[#171717]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                        </span>
                        <input
                            id="restaurant-q"
                            type="search"
                            x-model="filters.q"
                            @input="onSearchInput()"
                            autocomplete="off"
                            placeholder="Search name, slug, phone, email, owner, NRC…"
                            class="admin-input pl-10 pr-10"
                        />
                        <button
                            type="button"
                            x-show="filters.q"
                            x-cloak
                            @click="clearSearch()"
                            aria-label="Clear search"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#777777] hover:text-[#171717]"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="xl:col-span-3">
                    <label for="restaurant-approval" class="admin-label">Approval status</label>
                    <select
                        id="restaurant-approval"
                        x-model="filters.approval_status"
                        @change="setApprovalFilter($event.target.value)"
                        class="admin-select"
                    >
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="restaurant-per-page" class="admin-label">Rows per page</label>
                    <select
                        id="restaurant-per-page"
                        x-model="perPage"
                        @change="changePerPage()"
                        class="admin-select"
                    >
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>

                <div class="xl:col-span-1 flex items-center justify-end">
                    <button
                        type="button"
                        @click="resetFilters()"
                        :disabled="!hasActiveFilters && !searching"
                        class="admin-btn admin-btn-secondary w-full"
                    >
                        Reset
                    </button>
                </div>
            </form>
        </section>

        <x-admin.feedback />

        @if ($canApprove)
            <x-admin.bulk-bar>
                <button type="button" x-show="hasEligibleSelection(['pending'], 'approval_status')" @click="runBulkAction('approve', { label: 'Approve Restaurants' })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-emerald-600 text-white hover:bg-emerald-700">Approve</button>
                <button type="button" x-show="hasEligibleSelection(['pending'], 'approval_status')" @click="runBulkAction('reject', { label: 'Reject Restaurants', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-[#D92D20] text-white hover:bg-[#B42318]">Reject</button>
                <button type="button" x-show="hasEligibleSelection(['approved'], 'approval_status')" @click="runBulkAction('suspend', { label: 'Suspend Restaurants', requireReason: true, danger: true })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-amber-600 text-white hover:bg-amber-700">Suspend</button>
                <button type="button" x-show="hasEligibleSelection(['suspended', 'rejected'], 'approval_status')" @click="runBulkAction('reactivate', { label: 'Reactivate Restaurants' })" :disabled="bulkBusy" class="admin-btn admin-btn-sm bg-[#171717] text-[#FFD900] hover:bg-[#2a2a2a]">Reactivate</button>
            </x-admin.bulk-bar>
        @endif

        {{-- Initial Load Spinner --}}
        <div x-show="loading && !loaded" x-cloak class="admin-loading-state" aria-busy="true">
            Loading restaurants…
        </div>

        {{-- Empty State --}}
        <div x-show="loaded && !loadError && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No restaurants found</p>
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

        {{-- Results Table --}}
        <div
            x-show="loaded && items.length > 0 && viewMode === 'table'"
            x-cloak
            :class="searching ? 'opacity-65' : 'opacity-100'"
            class="admin-table-card transition-opacity duration-150"
        >
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Restaurant partners and approval status</caption>
                    <thead>
                        <tr>
                            @if ($canApprove)
                                <th scope="col" class="w-10">
                                    <input type="checkbox" :checked="allPageSelected()" @change="toggleSelectPage()" aria-label="Select this page" title="Select this page" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                </th>
                            @endif
                            <th scope="col">Restaurant</th>
                            <th scope="col">Owner</th>
                            <th scope="col">Contact</th>
                            <th scope="col">Commission</th>
                            <th scope="col">Approval</th>
                            <th scope="col">Created</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                @if ($canApprove)
                                    <td>
                                        <input type="checkbox" :checked="isSelected(item.id)" @change="toggleRow(item.id, item)" :aria-label="'Select ' + (item.name || 'restaurant')" class="rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                    </td>
                                @endif
                                <td>
                                    <div class="flex items-start gap-3">
                                        <div class="h-10 w-10 shrink-0 rounded-xl border border-[#ECE8DE] bg-[#FFFBE6] overflow-hidden flex items-center justify-center">
                                            <img
                                                x-show="item.logo_url"
                                                :src="item.logo_url"
                                                :alt="item.name || 'Restaurant logo'"
                                                class="h-full w-full object-cover"
                                            />
                                            <span
                                                x-show="!item.logo_url"
                                                class="font-display text-xs font-bold text-[#171717]"
                                                x-text="restaurantInitials(item.name)"
                                            ></span>
                                        </div>
                                        <div class="min-w-0">
                                            <button
                                                type="button"
                                                @click="openReview(item)"
                                                class="text-left font-bold text-[#171717] hover:underline focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded"
                                                x-text="item.name || '—'"
                                            ></button>
                                            <div class="text-xs text-[#777777] mt-0.5" x-text="item.slug || '—'"></div>
                                            <div class="text-xs text-[#777777] mt-1 max-w-xs line-clamp-2" x-show="item.description" x-text="item.description"></div>
                                            <div class="mt-1.5 flex flex-wrap gap-1.5 text-[11px] font-semibold text-[#777777]">
                                                <span class="rounded-md bg-[#FFFDF8] border border-[#ECE8DE] px-1.5 py-0.5">
                                                    <span x-text="item.branches_count ?? 0"></span> branches
                                                </span>
                                                <span class="rounded-md bg-[#FFFDF8] border border-[#ECE8DE] px-1.5 py-0.5">
                                                    <span x-text="item.menu_items_count ?? 0"></span> items
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-semibold text-[#171717]" x-text="item.user?.name || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.user?.email || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.user?.phone || ''"></div>
                                    <span class="admin-badge admin-badge-sm mt-1" :class="adminStatusClass(item.user?.status)" x-text="adminLabel(item.user?.status)"></span>
                                </td>
                                <td>
                                    <div class="text-[#171717]" x-text="item.phone || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.email || '—'"></div>
                                </td>
                                <td>
                                    <div class="font-semibold text-[#171717]" x-text="item.commission_rate !== null && item.commission_rate !== undefined ? `${item.commission_rate}%` : '—'"></div>
                                    <div x-show="item.commission_rate_override !== null && item.commission_rate_override !== undefined" class="text-[11px] font-semibold text-amber-700 mt-0.5">
                                        Override: <span x-text="`${item.commission_rate_override}%`"></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="admin-badge" :class="adminStatusClass(item.approval_status)" x-text="adminLabel(item.approval_status)"></span>
                                    <div class="text-xs text-[#777777] mt-1" x-show="item.approved_at">Approved <span x-text="adminFormatDate(item.approved_at)"></span></div>
                                </td>
                                <td class="text-xs text-[#777777]" x-text="adminFormatDate(item.created_at)"></td>
                                <td class="align-middle">
                                    <div class="grid grid-cols-2 gap-1.5 min-w-[184px] [&_button]:w-full [&_a]:w-full lg:flex lg:flex-nowrap lg:items-center lg:justify-end lg:[&_button]:w-auto lg:[&_a]:w-auto">
                                        <a
                                            :href="detailPageUrl(item)"
                                            class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap"
                                        >
                                            View
                                        </a>
                                        <button
                                            type="button"
                                            @click="openReview(item)"
                                            class="admin-btn admin-btn-sm admin-btn-accent whitespace-nowrap"
                                        >
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Review</span>
                                        </button>
                                        @if ($canApprove)
                                            <x-admin.approval-actions status-field="approval_status" class="contents" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Results Grid --}}
        <div
            x-show="loaded && items.length > 0 && viewMode === 'grid'"
            x-cloak
            :class="searching ? 'opacity-65' : 'opacity-100'"
            class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 transition-opacity duration-150"
        >
            <template x-for="item in items" :key="'grid-' + item.id">
                <article class="admin-card p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                @if ($canApprove)
                                    <input type="checkbox" :checked="isSelected(item.id)" @change="toggleRow(item.id, item)" :aria-label="'Select ' + (item.name || 'restaurant')" class="mt-1 rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                                @endif
                                <div class="h-12 w-12 shrink-0 rounded-2xl border border-[#ECE8DE] bg-[#FFFBE6] overflow-hidden flex items-center justify-center">
                                    <img x-show="item.logo_url" :src="item.logo_url" :alt="item.name || 'Restaurant logo'" class="h-full w-full object-cover" />
                                    <span x-show="!item.logo_url" class="text-xs font-extrabold text-[#171717]" x-text="initials(item.name)"></span>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-sm text-[#171717] truncate" x-text="item.name || '—'"></h3>
                                    <div class="text-xs text-[#777777] truncate" x-text="item.user?.name ? ('Owner: ' + item.user.name) : 'No owner'"></div>
                                </div>
                            </div>
                            <span class="admin-badge shrink-0" :class="adminStatusClass(item.approval_status)" x-text="adminLabel(item.approval_status)"></span>
                        </div>
                        <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3 text-xs space-y-1">
                            <div class="text-[#171717] font-medium truncate" x-text="item.email || item.user?.email || 'No email'"></div>
                            <div class="text-[#777777]" x-text="item.phone || item.user?.phone || 'No phone'"></div>
                            <div class="text-[#777777]" x-text="`Commission: ${item.commission_rate ?? 0}% • Branches: ${item.branches_count ?? 0}`"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 [&_button]:w-full [&_a]:w-full sm:flex sm:flex-wrap sm:items-center sm:justify-end sm:[&_button]:w-auto sm:[&_a]:w-auto pt-3 border-t border-[#ECE8DE]">
                        <a :href="detailPageUrl(item)" class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap">View</a>
                        <button type="button" @click="openReview(item)" class="admin-btn admin-btn-sm admin-btn-accent whitespace-nowrap">Review</button>
                        @if ($canApprove)
                            <x-admin.approval-actions status-field="approval_status" class="contents" />
                        @endif
                    </div>
                </article>
            </template>
        </div>

        <x-admin.pagination label="restaurants" />

        {{-- Read-Only Restaurant Review Slide-Over Drawer --}}
        <div
            x-show="reviewOpen"
            x-cloak
            class="fixed inset-0 z-50 flex justify-end"
            role="dialog"
            aria-modal="true"
            aria-labelledby="restaurant-review-title"
        >
            {{-- Backdrop --}}
            <div
                x-show="reviewOpen"
                x-transition.opacity
                @click="closeReview()"
                class="fixed inset-0 bg-[#171717]/55 backdrop-blur-[1px]"
                aria-hidden="true"
            ></div>

            {{-- Drawer Panel --}}
            <div
                x-show="reviewOpen"
                x-transition:enter="transform transition ease-out duration-200"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="relative z-10 w-full max-w-2xl bg-[#FFFDF8] h-full shadow-2xl border-l border-[#ECE8DE] flex flex-col"
            >
                {{-- Drawer Header --}}
                <div class="shrink-0 bg-white border-b border-[#ECE8DE] px-5 py-4 flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-11 w-11 shrink-0 rounded-xl border border-[#ECE8DE] bg-[#FFFBE6] overflow-hidden flex items-center justify-center">
                            <img
                                x-show="selectedRestaurant?.logo_url"
                                :src="selectedRestaurant?.logo_url"
                                :alt="selectedRestaurant?.name || 'Restaurant logo'"
                                class="h-full w-full object-cover"
                            />
                            <span
                                x-show="!selectedRestaurant?.logo_url"
                                class="font-display text-sm font-bold text-[#171717]"
                                x-text="restaurantInitials(selectedRestaurant?.name)"
                            ></span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 id="restaurant-review-title" class="font-display font-bold text-lg text-[#171717] truncate" x-text="selectedRestaurant?.name || 'Restaurant Review'"></h3>
                                <span
                                    x-show="selectedRestaurant?.approval_status"
                                    class="admin-badge admin-badge-sm"
                                    :class="adminStatusClass(selectedRestaurant?.approval_status)"
                                    x-text="adminLabel(selectedRestaurant?.approval_status)"
                                ></span>
                            </div>
                            <p class="text-xs text-[#777777] truncate" x-text="selectedRestaurant?.slug ? `@${selectedRestaurant.slug} • ID #${selectedRestaurant.id}` : ''"></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            x-show="selectedRestaurant?.id"
                            :href="detailPageUrl(selectedRestaurant)"
                            class="admin-btn admin-btn-sm admin-btn-secondary"
                        >
                            Full Page
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                        <button
                            type="button"
                            @click="closeReview()"
                            aria-label="Close restaurant review"
                            class="admin-btn admin-btn-sm admin-btn-secondary"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Drawer Body (Strictly Read-Only) --}}
                <div class="flex-1 overflow-y-auto p-5 space-y-5">
                    {{-- Read-only Notice --}}
                    <div class="rounded-2xl border border-[#FFD900] bg-[#FFFBE6] px-4 py-3 flex items-start gap-2.5 text-xs text-[#171717]">
                        <svg class="h-4 w-4 shrink-0 mt-0.5 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <div>
                            <span class="font-bold">Read-only Restaurant Information:</span>
                            All restaurant profile details, owner data, documents, branches, and subscriptions below are displayed for administrative review only and cannot be edited from the admin panel.
                        </div>
                    </div>

                    <div x-show="reviewError" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-800" x-text="reviewError"></div>

                    <div x-show="reviewLoading" class="admin-loading-state" aria-busy="true">
                        Loading full restaurant profile…
                    </div>

                    <template x-if="!reviewLoading && selectedRestaurant">
                        <div class="space-y-5">
                            {{-- Cover Image Preview --}}
                            <div x-show="selectedRestaurant.cover_image_url" class="rounded-2xl overflow-hidden border border-[#ECE8DE] bg-white">
                                <img :src="selectedRestaurant.cover_image_url" :alt="`${selectedRestaurant.name} cover`" class="h-40 w-full object-cover" />
                            </div>

                            {{-- Profile Overview --}}
                            <section class="admin-card p-4 space-y-3">
                                <h4 class="font-display font-bold text-sm uppercase tracking-wider text-[#777777]">Restaurant Information</h4>
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <dt class="admin-kv-label">Business Name</dt>
                                        <dd class="mt-0.5 font-semibold text-[#171717]" x-text="selectedRestaurant.name || '—'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">URL Slug</dt>
                                        <dd class="mt-0.5 font-mono text-xs text-[#171717]" x-text="selectedRestaurant.slug || '—'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Contact Phone</dt>
                                        <dd class="mt-0.5 text-[#171717]" x-text="selectedRestaurant.phone || '—'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Contact Email</dt>
                                        <dd class="mt-0.5 text-[#171717] break-all" x-text="selectedRestaurant.email || '—'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Registered On</dt>
                                        <dd class="mt-0.5 text-[#171717]" x-text="adminFormatDateTime(selectedRestaurant.created_at)"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Last Updated</dt>
                                        <dd class="mt-0.5 text-[#171717]" x-text="adminFormatDateTime(selectedRestaurant.updated_at)"></dd>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <dt class="admin-kv-label">Description</dt>
                                        <dd class="mt-0.5 text-[#171717] whitespace-pre-line" x-text="selectedRestaurant.description || 'No description provided.'"></dd>
                                    </div>
                                    <div class="sm:col-span-2" x-show="selectedRestaurant.cuisines && selectedRestaurant.cuisines.length > 0">
                                        <dt class="admin-kv-label mb-1">Cuisine Categories</dt>
                                        <dd class="flex flex-wrap gap-1.5">
                                            <template x-for="cuisine in (selectedRestaurant.cuisines || [])" :key="cuisine.id">
                                                <span class="rounded-full bg-[#FFFDF8] border border-[#DCD6C8] px-2.5 py-0.5 text-xs font-semibold text-[#171717]" x-text="cuisine.name"></span>
                                            </template>
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            {{-- Owner Account --}}
                            <section class="admin-card p-4 space-y-3">
                                <h4 class="font-display font-bold text-sm uppercase tracking-wider text-[#777777]">Owner Account</h4>
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <dt class="admin-kv-label">Owner Name</dt>
                                        <dd class="mt-0.5 font-semibold text-[#171717]" x-text="selectedRestaurant.user?.name || '—'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Account Status</dt>
                                        <dd class="mt-0.5">
                                            <span class="admin-badge" :class="adminStatusClass(selectedRestaurant.user?.status)" x-text="adminLabel(selectedRestaurant.user?.status)"></span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Owner Email</dt>
                                        <dd class="mt-0.5 text-[#171717] break-all">
                                            <span x-text="selectedRestaurant.user?.email || '—'"></span>
                                            <span x-show="selectedRestaurant.user?.email_verified_at" class="ml-1 text-[11px] font-bold text-emerald-700">(Verified)</span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Owner Phone</dt>
                                        <dd class="mt-0.5 text-[#171717]">
                                            <span x-text="selectedRestaurant.user?.phone || '—'"></span>
                                            <span x-show="selectedRestaurant.user?.phone_verified_at" class="ml-1 text-[11px] font-bold text-emerald-700">(Verified)</span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Last Login</dt>
                                        <dd class="mt-0.5 text-xs text-[#171717]" x-text="adminFormatDateTime(selectedRestaurant.user?.last_login_at)"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Account Created</dt>
                                        <dd class="mt-0.5 text-xs text-[#171717]" x-text="adminFormatDateTime(selectedRestaurant.user?.created_at)"></dd>
                                    </div>
                                </dl>
                            </section>

                            {{-- Verification & KYC Documents --}}
                            <section class="admin-card p-4 space-y-3">
                                <h4 class="font-display font-bold text-sm uppercase tracking-wider text-[#777777]">Verification &amp; Documents</h4>
                                <dl class="text-sm">
                                    <div>
                                        <dt class="admin-kv-label">NRC Number</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-semibold text-[#171717]" x-text="selectedRestaurant.nrc_number || 'Not provided'"></dd>
                                    </div>
                                </dl>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                                    <template x-for="doc in [
                                        { key: 'nrc_front', label: 'NRC Front' },
                                        { key: 'nrc_back', label: 'NRC Back' },
                                        { key: 'business_document', label: 'Business Document' },
                                    ]" :key="doc.key">
                                        <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 flex flex-col justify-between gap-2">
                                            <div class="text-xs font-bold text-[#171717]" x-text="doc.label"></div>

                                            <template x-if="selectedRestaurant.documents?.[doc.key]?.url && !selectedRestaurant.documents?.[doc.key]?.is_pdf">
                                                <a :href="selectedRestaurant.documents[doc.key].url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border border-[#ECE8DE] bg-white">
                                                    <img :src="selectedRestaurant.documents[doc.key].url" :alt="doc.label" class="h-24 w-full object-cover hover:opacity-90 transition-opacity" />
                                                </a>
                                            </template>

                                            <template x-if="selectedRestaurant.documents?.[doc.key]?.url && selectedRestaurant.documents?.[doc.key]?.is_pdf">
                                                <a :href="selectedRestaurant.documents[doc.key].url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-[#DCD6C8] px-2.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">
                                                    Open PDF Document ↗
                                                </a>
                                            </template>

                                            <template x-if="!selectedRestaurant.documents?.[doc.key]?.available">
                                                <p class="text-xs text-[#777777]">Not uploaded</p>
                                            </template>

                                            <template x-if="selectedRestaurant.documents?.[doc.key]?.available && !selectedRestaurant.documents?.[doc.key]?.exists">
                                                <p class="text-xs text-amber-700 font-medium">File reference on record (<span x-text="selectedRestaurant.documents[doc.key].filename"></span>)</p>
                                            </template>

                                            <a
                                                x-show="selectedRestaurant.documents?.[doc.key]?.url"
                                                :href="selectedRestaurant.documents?.[doc.key]?.url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-[11px] font-bold text-[#171717] underline underline-offset-2"
                                            >
                                                View full file ↗
                                            </a>
                                        </div>
                                    </template>
                                </div>
                            </section>

                            {{-- Approval, Commission & Marketplace Eligibility --}}
                            <section class="admin-card p-4 space-y-3">
                                <h4 class="font-display font-bold text-sm uppercase tracking-wider text-[#777777]">Approval, Commission &amp; Eligibility</h4>
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <dt class="admin-kv-label">Approval Status</dt>
                                        <dd class="mt-0.5">
                                            <span class="admin-badge" :class="adminStatusClass(selectedRestaurant.approval_status)" x-text="adminLabel(selectedRestaurant.approval_status)"></span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Marketplace Eligible</dt>
                                        <dd class="mt-0.5">
                                            <span
                                                class="admin-badge"
                                                :class="selectedRestaurant.marketplace_eligible ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                                                x-text="selectedRestaurant.marketplace_eligible ? 'Eligible' : 'Not Eligible'"
                                            ></span>
                                            <p x-show="selectedRestaurant.eligibility_failure_reason" class="mt-1 text-xs text-[#777777]" x-text="selectedRestaurant.eligibility_failure_reason"></p>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Standard Commission</dt>
                                        <dd class="mt-0.5 font-semibold text-[#171717]" x-text="selectedRestaurant.commission_rate !== null && selectedRestaurant.commission_rate !== undefined ? `${selectedRestaurant.commission_rate}%` : '—'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Commission Override</dt>
                                        <dd class="mt-0.5 font-semibold text-[#171717]" x-text="selectedRestaurant.commission_rate_override !== null && selectedRestaurant.commission_rate_override !== undefined ? `${selectedRestaurant.commission_rate_override}%` : 'None'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Reviewed / Approved By</dt>
                                        <dd class="mt-0.5 text-xs text-[#171717]" x-text="selectedRestaurant.approver ? `${selectedRestaurant.approver.name} (${selectedRestaurant.approver.email})` : '—'"></dd>
                                    </div>
                                    <div>
                                        <dt class="admin-kv-label">Approved At</dt>
                                        <dd class="mt-0.5 text-xs text-[#171717]" x-text="adminFormatDateTime(selectedRestaurant.approved_at)"></dd>
                                    </div>
                                </dl>
                            </section>

                            {{-- Branches --}}
                            <section class="admin-card p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-display font-bold text-sm uppercase tracking-wider text-[#777777]">Branches (<span x-text="selectedRestaurant.branches_count ?? (selectedRestaurant.branches?.length || 0)"></span>)</h4>
                                    <span class="text-xs text-[#777777]">
                                        <span x-text="selectedRestaurant.menu_categories_count ?? 0"></span> categories •
                                        <span x-text="selectedRestaurant.menu_items_count ?? 0"></span> menu items
                                    </span>
                                </div>

                                <div x-show="!selectedRestaurant.branches || selectedRestaurant.branches.length === 0" class="text-xs text-[#777777]">
                                    No branches registered yet.
                                </div>

                                <div x-show="selectedRestaurant.branches && selectedRestaurant.branches.length > 0" class="space-y-2.5">
                                    <template x-for="branch in (selectedRestaurant.branches || [])" :key="branch.id">
                                        <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 text-xs space-y-1.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2 font-bold text-[#171717]">
                                                    <span x-text="branch.name"></span>
                                                    <span x-show="branch.is_main" class="admin-badge admin-badge-sm border-[#FFD900] bg-[#FFD900] text-[#171717]">Main</span>
                                                </div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <span class="admin-badge admin-badge-sm" :class="adminStatusClass(branch.approval_status)" x-text="adminLabel(branch.approval_status)"></span>
                                                    <span class="admin-badge admin-badge-sm" :class="adminStatusClass(branch.operating_status)" x-text="adminLabel(branch.operating_status)"></span>
                                                </div>
                                            </div>
                                            <div class="text-[#777777]" x-text="[branch.address, branch.township, branch.city].filter(Boolean).join(', ') || 'No address'"></div>
                                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-[#777777]">
                                                <span x-show="branch.phone">Phone: <span class="text-[#171717]" x-text="branch.phone"></span></span>
                                                <span x-show="branch.delivery_radius_km">Radius: <span class="text-[#171717]" x-text="`${branch.delivery_radius_km} km`"></span></span>
                                                <span x-show="branch.minimum_order_amount">Min order: <span class="text-[#171717]" x-text="adminFormatMoney(branch.minimum_order_amount)"></span></span>
                                                <span x-show="branch.average_preparation_time">Prep: <span class="text-[#171717]" x-text="`${branch.average_preparation_time} min`"></span></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </section>

                            {{-- Subscriptions --}}
                            <section class="admin-card p-4 space-y-3">
                                <h4 class="font-display font-bold text-sm uppercase tracking-wider text-[#777777]">Subscription</h4>

                                <div x-show="!selectedRestaurant.subscriptions || selectedRestaurant.subscriptions.length === 0" class="text-xs text-[#777777]">
                                    No subscription records yet.
                                </div>

                                <div x-show="selectedRestaurant.subscriptions && selectedRestaurant.subscriptions.length > 0" class="space-y-2">
                                    <template x-for="sub in (selectedRestaurant.subscriptions || [])" :key="sub.id">
                                        <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 text-xs flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <div class="font-bold text-[#171717]" x-text="sub.plan?.name || `Subscription #${sub.id}`"></div>
                                                <div class="text-[#777777] mt-0.5">
                                                    <span x-text="sub.starts_at ? adminFormatDate(sub.starts_at) : 'Not started'"></span>
                                                    &ndash;
                                                    <span x-text="sub.ends_at ? adminFormatDate(sub.ends_at) : (sub.plan?.is_lifetime ? 'Lifetime' : '—')"></span>
                                                    • Max branches: <span x-text="sub.max_branches_snapshot ?? '—'"></span>
                                                </div>
                                            </div>
                                            <span class="admin-badge admin-badge-sm" :class="adminStatusClass(sub.status)" x-text="adminLabel(sub.status)"></span>
                                        </div>
                                    </template>
                                </div>
                            </section>

                            {{-- Policy Acceptances --}}
                            <section x-show="selectedRestaurant.policy_acceptances && selectedRestaurant.policy_acceptances.length > 0" class="admin-card p-4 space-y-2.5">
                                <h4 class="font-display font-bold text-sm uppercase tracking-wider text-[#777777]">Accepted Policies</h4>
                                <ul class="divide-y divide-[#ECE8DE] text-xs">
                                    <template x-for="policy in (selectedRestaurant.policy_acceptances || [])" :key="policy.id">
                                        <li class="py-2 flex items-center justify-between gap-2">
                                            <div>
                                                <span class="font-semibold text-[#171717]" x-text="policy.page_title || policy.page_slug || 'Merchant Policy'"></span>
                                                <span class="text-[#777777] ml-1" x-show="policy.policy_version" x-text="`v${policy.policy_version}`"></span>
                                            </div>
                                            <span class="text-[#777777]" x-text="adminFormatDateTime(policy.accepted_at)"></span>
                                        </li>
                                    </template>
                                </ul>
                            </section>
                        </div>
                    </template>
                </div>

                {{-- Drawer Footer --}}
                <div class="shrink-0 bg-white border-t border-[#ECE8DE] px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                    @if ($canApprove)
                        <div class="flex flex-wrap items-center gap-2" x-show="selectedRestaurant">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#777777] mr-1">Decision:</span>
                            <button
                                type="button"
                                x-show="selectedRestaurant?.approval_status !== 'approved'"
                                @click="setStatus(selectedRestaurant, 'approved')"
                                :disabled="busyKey === `approval-${selectedRestaurant?.id}`"
                                class="admin-btn admin-btn-sm admin-btn-success"
                            >Approve</button>
                            <button
                                type="button"
                                x-show="selectedRestaurant?.approval_status !== 'rejected'"
                                @click="setStatus(selectedRestaurant, 'rejected')"
                                :disabled="busyKey === `approval-${selectedRestaurant?.id}`"
                                class="admin-btn admin-btn-sm admin-btn-danger"
                            >Reject</button>
                            <button
                                type="button"
                                x-show="selectedRestaurant?.approval_status !== 'suspended'"
                                @click="setStatus(selectedRestaurant, 'suspended')"
                                :disabled="busyKey === `approval-${selectedRestaurant?.id}`"
                                class="admin-btn admin-btn-sm admin-btn-secondary"
                            >Suspend</button>
                        </div>
                    @else
                        <span class="text-xs font-semibold text-[#777777]">Read-only review mode</span>
                    @endif

                    <button
                        type="button"
                        @click="closeReview()"
                        class="admin-btn admin-btn-sm admin-btn-primary"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
