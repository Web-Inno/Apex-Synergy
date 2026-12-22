@php
    $canModerate = auth()->user()?->hasPermission('menu.moderate') ?? false;
    $initialStatus = $defaultStatus ?? '';
@endphp

<x-admin-layout title="Menu Management & Moderation — HuHu Admin">
    <div
        x-data="adminMenuModeration(@js([
            'endpoint' => route('admin.menu-items.index'),
            'restaurantsEndpoint' => route('admin.menu-items.restaurants'),
            'setStatusTemplate' => route('admin.menu-items.moderate', ['menuItem' => '__ID__']),
            'canModerate' => $canModerate,
            'defaultStatus' => $initialStatus,
            'perPage' => 15,
        ]))"
        @keydown.escape.window="if (reasonModalOpen) closeReasonModal(); else if (detailOpen) closeDetail(); else if (restaurantDropdownOpen) closeRestaurantDropdown();"
        class="space-y-6"
    >
        {{-- Header --}}
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Menu Management &amp; Moderation</h2>
                <p class="mt-1 text-sm text-[#777777]">Browse all restaurant menus, filter by restaurant or status, inspect item details, and moderate listings.</p>
            </div>
            <div class="flex items-center gap-3 text-xs font-semibold text-[#777777]">
                <span x-show="searching && loaded" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-1 text-[#171717] font-bold">
                    <span class="h-2 w-2 rounded-full bg-[#171717] animate-pulse"></span>
                    Updating…
                </span>
                <span>Showing <span class="font-bold text-[#171717]" x-text="meta.total ?? 0"></span> items</span>
            </div>
        </header>

        {{-- Status Tabs with Live Counts --}}
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by moderation status">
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
                    :aria-selected="(filters.moderation_status === @js($tab['value'])).toString()"
                    @click="setStatusFilter(@js($tab['value']))"
                    :class="filters.moderation_status === @js($tab['value'])
                        ? 'bg-[#171717] text-white border-[#171717]'
                        : 'bg-white text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                    class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-1"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span
                        :class="filters.moderation_status === @js($tab['value'])
                            ? 'bg-white/20 text-white'
                            : 'bg-[#ECE8DE]/80 text-[#171717]'"
                        class="rounded-full px-2 py-0.5 text-[11px] font-bold leading-none"
                        x-text="counts[@js($tab['countKey'])] ?? 0"
                    ></span>
                </button>
            @endforeach
        </div>

        {{-- Responsive Filter Panel --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm space-y-4" aria-label="Menu item filters">
            <form @submit.prevent="applyFilters()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                {{-- Searchable Restaurant Autocomplete --}}
                <div class="relative" @click.outside="closeRestaurantDropdown()">
                    <label for="menu-restaurant-search" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Restaurant</label>
                    <div class="relative">
                        <input
                            id="menu-restaurant-search"
                            type="text"
                            x-model="restaurantSearch"
                            @focus="openRestaurantDropdown()"
                            @input="onRestaurantSearchInput()"
                            autocomplete="off"
                            :placeholder="selectedRestaurant ? selectedRestaurant.name : 'All restaurants (type to search)…'"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] pl-3.5 pr-9 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        />
                        <button
                            type="button"
                            x-show="selectedRestaurant || restaurantSearch"
                            x-cloak
                            @click="clearRestaurant()"
                            aria-label="Clear restaurant filter"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#777777] hover:text-[#171717]"
                        >
                            ✕
                        </button>
                    </div>

                    <div
                        x-show="restaurantDropdownOpen"
                        x-cloak
                        class="absolute z-30 mt-1.5 w-full max-h-64 overflow-y-auto rounded-2xl border border-[#DCD6C8] bg-white shadow-lg py-1 text-sm"
                    >
                        <button
                            type="button"
                            @click="clearRestaurant()"
                            class="w-full text-left px-3.5 py-2 text-xs font-bold text-[#777777] hover:bg-[#FFFBE6] flex items-center justify-between"
                        >
                            <span>All restaurants</span>
                            <span x-show="!selectedRestaurant" class="text-[#171717]">✓</span>
                        </button>
                        <div x-show="restaurantLoading" class="px-3.5 py-2.5 text-xs text-[#777777]">Searching restaurants…</div>
                        <div x-show="!restaurantLoading && restaurantOptions.length === 0" class="px-3.5 py-2.5 text-xs text-[#777777]">No restaurants match that search.</div>
                        <template x-for="rest in restaurantOptions" :key="rest.id">
                            <button
                                type="button"
                                @click="selectRestaurant(rest)"
                                class="w-full text-left px-3.5 py-2 hover:bg-[#FFFBE6] flex items-center justify-between gap-2"
                                :class="selectedRestaurant?.id === rest.id ? 'bg-[#FFFBE6]' : ''"
                            >
                                <div class="min-w-0">
                                    <div class="font-bold text-xs text-[#171717] truncate" x-text="rest.name"></div>
                                    <div class="text-[11px] text-[#777777] truncate" x-text="rest.slug"></div>
                                </div>
                                <span class="shrink-0 rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2 py-0.5 text-[10px] font-bold text-[#777777]" x-text="(rest.menu_items_count ?? 0) + ' items'"></span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Text Search --}}
                <div>
                    <label for="menu-q" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Search Menu</label>
                    <input
                        id="menu-q"
                        type="search"
                        x-model="filters.q"
                        @input="onSearchInput()"
                        placeholder="Item name, description, category…"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    />
                </div>

                {{-- Category --}}
                <div>
                    <label for="menu-category" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Category</label>
                    <select
                        id="menu-category"
                        x-model="filters.menu_category_id"
                        @change="applyFilters()"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    >
                        <option value="">All categories</option>
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="cat.id" x-text="cat.name"></option>
                        </template>
                    </select>
                </div>

                {{-- Sort --}}
                <div>
                    <label for="menu-sort" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Sort By</label>
                    <select
                        id="menu-sort"
                        x-model="filters.sort"
                        @change="applyFilters()"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    >
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                        <option value="name_asc">Name (A–Z)</option>
                        <option value="name_desc">Name (Z–A)</option>
                        <option value="restaurant_asc">Restaurant (A–Z)</option>
                        <option value="restaurant_desc">Restaurant (Z–A)</option>
                        <option value="status_asc">Moderation status</option>
                        <option value="price_asc">Price (Low–High)</option>
                        <option value="price_desc">Price (High–Low)</option>
                    </select>
                </div>

                {{-- Availability --}}
                <div>
                    <label for="menu-availability" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Availability</label>
                    <select
                        id="menu-availability"
                        x-model="filters.is_available"
                        @change="applyFilters()"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    >
                        <option value="">All</option>
                        <option value="1">Available</option>
                        <option value="0">Unavailable</option>
                    </select>
                </div>

                {{-- Featured --}}
                <div>
                    <label for="menu-featured" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Featured</label>
                    <select
                        id="menu-featured"
                        x-model="filters.is_featured"
                        @change="applyFilters()"
                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    >
                        <option value="">All</option>
                        <option value="1">Featured only</option>
                        <option value="0">Not featured</option>
                    </select>
                </div>

                {{-- Created Date Range --}}
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="menu-date-from" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Created From</label>
                        <input
                            id="menu-date-from"
                            type="date"
                            x-model="filters.date_from"
                            @change="applyFilters()"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-2.5 py-2.5 text-xs focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        />
                    </div>
                    <div>
                        <label for="menu-date-to" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Created To</label>
                        <input
                            id="menu-date-to"
                            type="date"
                            x-model="filters.date_to"
                            @change="applyFilters()"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-2.5 py-2.5 text-xs focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        />
                    </div>
                </div>

                {{-- Rows Per Page & Reset --}}
                <div class="flex items-end gap-2">
                    <div class="flex-1">
                        <label for="menu-per-page" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Per Page</label>
                        <select
                            id="menu-per-page"
                            x-model="perPage"
                            @change="changePerPage()"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        >
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                    <button
                        type="button"
                        @click="resetFilters()"
                        :disabled="!hasActiveFilters && !searching"
                        class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-45 disabled:cursor-not-allowed"
                    >
                        Reset
                    </button>
                </div>
            </form>

            {{-- Active Filter Summary Chips --}}
            <div x-show="activeFilterChips.length > 0" x-cloak class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#ECE8DE]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Active filters:</span>
                <template x-for="chip in activeFilterChips" :key="chip.key">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-xs font-bold text-[#171717]">
                        <span x-text="chip.label"></span>
                        <button type="button" @click="removeFilterChip(chip.key)" class="text-[#777777] hover:text-[#171717]" aria-label="Remove filter">✕</button>
                    </span>
                </template>
            </div>
        </section>

        <x-admin.feedback />

        {{-- Initial Loading State --}}
        <div x-show="loading && !loaded" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]" aria-busy="true">
            Loading menu catalogue…
        </div>

        {{-- Empty / No-Results States --}}
        <div x-show="loaded && !loadError && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center space-y-2">
            <template x-if="isRestaurantEmpty">
                <div class="space-y-2">
                    <p class="font-display font-bold text-lg text-[#171717]" x-text="`${selectedRestaurant?.name || 'This restaurant'} has no menu items yet`"></p>
                    <p class="text-sm text-[#777777]">No menu items have been created by this restaurant partner.</p>
                    <button type="button" @click="clearRestaurant()" class="mt-2 inline-flex rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-white">Show all restaurants</button>
                </div>
            </template>
            <template x-if="!isRestaurantEmpty && hasActiveFilters">
                <div class="space-y-2">
                    <p class="font-display font-bold text-lg text-[#171717]">No menu items match your filters</p>
                    <p class="text-sm text-[#777777]">Try clearing or broadening your search, status, category, or date filters.</p>
                    <button type="button" @click="resetFilters()" class="mt-2 inline-flex rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-white">Reset all filters</button>
                </div>
            </template>
            <template x-if="!isRestaurantEmpty && !hasActiveFilters">
                <div class="space-y-1">
                    <p class="font-display font-bold text-lg text-[#171717]">No menu items yet</p>
                    <p class="text-sm text-[#777777]">Menu items submitted by restaurants will appear here.</p>
                </div>
            </template>
        </div>

        {{-- Results Table --}}
        <div
            x-show="loaded && items.length > 0"
            x-cloak
            :class="searching ? 'opacity-65' : 'opacity-100'"
            class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden transition-opacity duration-150"
        >
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <caption class="sr-only">Restaurant menu items and moderation statuses</caption>
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th scope="col" class="px-4 py-3 font-bold">Menu Item</th>
                            <th scope="col" class="px-4 py-3 font-bold">Restaurant &amp; Category</th>
                            <th scope="col" class="px-4 py-3 font-bold">Price</th>
                            <th scope="col" class="px-4 py-3 font-bold">Flags</th>
                            <th scope="col" class="px-4 py-3 font-bold">Moderation</th>
                            <th scope="col" class="px-4 py-3 font-bold">Created</th>
                            <th scope="col" class="px-4 py-3 font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top hover:bg-[#FFFDF8]/70 transition-colors">
                                {{-- Item Name, Thumbnail & Reason --}}
                                <td class="px-4 py-4">
                                    <div class="flex items-start gap-3">
                                        <div class="h-11 w-11 shrink-0 rounded-xl border border-[#ECE8DE] bg-[#FFFBE6] overflow-hidden flex items-center justify-center">
                                            <img x-show="item.image_url" :src="item.image_url" :alt="item.name" class="h-full w-full object-cover" />
                                            <span x-show="!item.image_url" class="text-[11px] font-bold text-[#777777]">IMG</span>
                                        </div>
                                        <div class="min-w-0 max-w-xs">
                                            <button
                                                type="button"
                                                @click="openDetail(item)"
                                                class="text-left font-bold text-[#171717] hover:underline focus:outline-none focus:ring-2 focus:ring-[#FFD900] rounded"
                                                x-text="item.name"
                                            ></button>
                                            <p x-show="item.description" class="text-xs text-[#777777] mt-0.5 line-clamp-2" x-text="item.description"></p>
                                            <div x-show="item.moderation_reason && ['rejected', 'suspended'].includes(item.moderation_status)" class="mt-1.5 rounded-lg bg-red-50 border border-red-200 px-2 py-1 text-[11px] text-red-800">
                                                <span class="font-bold">Reason:</span>
                                                <span x-text="item.moderation_reason"></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Restaurant & Category --}}
                                <td class="px-4 py-4 text-xs">
                                    <button
                                        type="button"
                                        x-show="item.restaurant_profile"
                                        @click="selectRestaurant(item.restaurant_profile)"
                                        class="font-bold text-[#171717] hover:underline text-left"
                                        title="Filter by this restaurant"
                                        x-text="item.restaurant_profile?.name || '—'"
                                    ></button>
                                    <div class="text-[#777777] mt-0.5" x-text="item.category?.name || 'Uncategorized'"></div>
                                </td>

                                {{-- Price & Variants --}}
                                <td class="px-4 py-4 text-xs">
                                    <div class="font-bold text-[#171717]" x-text="adminFormatMoney(item.base_price)"></div>
                                    <div x-show="item.variants && item.variants.length > 0" class="text-[#777777] mt-0.5" x-text="item.variants.length + ' variants'"></div>
                                </td>

                                {{-- Availability & Featured --}}
                                <td class="px-4 py-4 text-xs space-y-1">
                                    <div>
                                        <span
                                            class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold"
                                            :class="item.is_available ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'"
                                            x-text="item.is_available ? 'Available' : 'Unavailable'"
                                        ></span>
                                    </div>
                                    <div x-show="item.is_featured">
                                        <span class="inline-flex rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2 py-0.5 text-[11px] font-bold text-[#171717]">Featured</span>
                                    </div>
                                </td>

                                {{-- Moderation Status & Reviewer --}}
                                <td class="px-4 py-4 text-xs space-y-1">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.moderation_status)" x-text="adminLabel(item.moderation_status)"></span>
                                    <div x-show="item.reviewed_at" class="text-[11px] text-[#777777]">
                                        <span x-text="adminFormatDate(item.reviewed_at)"></span>
                                        <span x-show="item.reviewer?.name" x-text="' • ' + item.reviewer.name"></span>
                                    </div>
                                </td>

                                {{-- Created Date --}}
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="adminFormatDate(item.created_at)"></td>

                                {{-- Actions --}}
                                <td class="px-4 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            type="button"
                                            @click="openDetail(item)"
                                            class="rounded-lg bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFD900]"
                                        >Details</button>
                                        @if ($canModerate)
                                            <button
                                                type="button"
                                                x-show="item.moderation_status !== 'approved'"
                                                @click="moderate(item, 'approved')"
                                                :disabled="busyKey === 'moderate-' + item.id"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                                            >Approve</button>
                                            <button
                                                type="button"
                                                x-show="item.moderation_status !== 'rejected'"
                                                @click="openReasonModal(item, 'rejected')"
                                                :disabled="busyKey === 'moderate-' + item.id"
                                                class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50"
                                            >Reject</button>
                                            <button
                                                type="button"
                                                x-show="item.moderation_status !== 'suspended'"
                                                @click="openReasonModal(item, 'suspended')"
                                                :disabled="busyKey === 'moderate-' + item.id"
                                                class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50"
                                            >Suspend</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="menu items" />

        {{-- ============================================================== --}}
        {{-- SLIDE-OVER DETAIL REVIEW DRAWER                                --}}
        {{-- ============================================================== --}}
        <div
            x-show="detailOpen"
            x-cloak
            class="fixed inset-0 z-50 flex justify-end"
            role="dialog"
            aria-modal="true"
            aria-labelledby="menu-item-detail-title"
        >
            <div x-show="detailOpen" x-transition.opacity @click="closeDetail()" class="fixed inset-0 bg-[#171717]/55 backdrop-blur-[1px]" aria-hidden="true"></div>

            <div
                x-show="detailOpen"
                x-transition:enter="transform transition ease-out duration-200"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="relative z-10 w-full max-w-xl bg-[#FFFDF8] h-full shadow-2xl border-l border-[#ECE8DE] flex flex-col"
            >
                <div class="shrink-0 bg-white border-b border-[#ECE8DE] px-5 py-4 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 id="menu-item-detail-title" class="font-display font-bold text-lg text-[#171717] truncate" x-text="selectedItem?.name || 'Menu Item'"></h3>
                            <span
                                x-show="selectedItem?.moderation_status"
                                class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold capitalize"
                                :class="adminStatusClass(selectedItem?.moderation_status)"
                                x-text="adminLabel(selectedItem?.moderation_status)"
                            ></span>
                        </div>
                        <p class="text-xs text-[#777777] mt-0.5" x-text="(selectedItem?.restaurant_profile?.name || 'Restaurant') + (selectedItem?.category?.name ? ' • ' + selectedItem.category.name : '')"></p>
                    </div>
                    <button type="button" @click="closeDetail()" aria-label="Close detail drawer" class="rounded-xl border border-[#DCD6C8] bg-white px-2.5 py-1 text-xs font-bold text-[#171717]">✕</button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5" x-show="selectedItem">
                    <div x-show="selectedItem?.image_url" class="rounded-2xl overflow-hidden border border-[#ECE8DE] bg-white">
                        <img :src="selectedItem?.image_url" :alt="selectedItem?.name" class="h-48 w-full object-cover" />
                    </div>

                    <section class="rounded-2xl bg-white border border-[#ECE8DE] p-4 space-y-3">
                        <h4 class="font-display font-bold text-xs uppercase tracking-wider text-[#777777]">Item Details</h4>
                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs font-bold text-[#777777]">Base Price</dt>
                                <dd class="mt-0.5 font-bold text-[#171717]" x-text="adminFormatMoney(selectedItem?.base_price)"></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold text-[#777777]">Preparation Time</dt>
                                <dd class="mt-0.5 text-[#171717]" x-text="selectedItem?.preparation_time ? selectedItem.preparation_time + ' min' : '—'"></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold text-[#777777]">Availability</dt>
                                <dd class="mt-0.5">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-bold" :class="selectedItem?.is_available ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'" x-text="selectedItem?.is_available ? 'Available' : 'Unavailable'"></span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold text-[#777777]">Featured</dt>
                                <dd class="mt-0.5 text-xs font-semibold text-[#171717]" x-text="selectedItem?.is_featured ? 'Yes (Featured)' : 'No'"></dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-xs font-bold text-[#777777]">Description</dt>
                                <dd class="mt-0.5 text-[#171717] whitespace-pre-line" x-text="selectedItem?.description || 'No description provided.'"></dd>
                            </div>
                        </dl>
                    </section>

                    <section class="rounded-2xl bg-white border border-[#ECE8DE] p-4 space-y-2.5">
                        <h4 class="font-display font-bold text-xs uppercase tracking-wider text-[#777777]">Variants (<span x-text="selectedItem?.variants?.length || 0"></span>)</h4>
                        <div x-show="!selectedItem?.variants || selectedItem.variants.length === 0" class="text-xs text-[#777777]">No variants configured.</div>
                        <ul x-show="selectedItem?.variants && selectedItem.variants.length > 0" class="divide-y divide-[#ECE8DE] text-xs">
                            <template x-for="variant in (selectedItem?.variants || [])" :key="variant.id">
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <span class="font-semibold text-[#171717]" x-text="variant.name"></span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-[#171717]" x-text="adminFormatMoney(variant.price)"></span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="variant.is_available ? 'bg-emerald-50 text-emerald-700' : 'bg-neutral-100 text-neutral-600'" x-text="variant.is_available ? 'Available' : 'Off'"></span>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </section>

                    <section class="rounded-2xl bg-white border border-[#ECE8DE] p-4 space-y-3">
                        <h4 class="font-display font-bold text-xs uppercase tracking-wider text-[#777777]">Moderation History</h4>
                        <dl class="grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <dt class="font-bold text-[#777777]">Created At</dt>
                                <dd class="mt-0.5 text-[#171717]" x-text="adminFormatDateTime(selectedItem?.created_at)"></dd>
                            </div>
                            <div>
                                <dt class="font-bold text-[#777777]">Last Updated</dt>
                                <dd class="mt-0.5 text-[#171717]" x-text="adminFormatDateTime(selectedItem?.updated_at)"></dd>
                            </div>
                            <div>
                                <dt class="font-bold text-[#777777]">Reviewed By</dt>
                                <dd class="mt-0.5 text-[#171717]" x-text="selectedItem?.reviewer ? `${selectedItem.reviewer.name} (${selectedItem.reviewer.email})` : 'Not reviewed yet'"></dd>
                            </div>
                            <div>
                                <dt class="font-bold text-[#777777]">Reviewed At</dt>
                                <dd class="mt-0.5 text-[#171717]" x-text="adminFormatDateTime(selectedItem?.reviewed_at)"></dd>
                            </div>
                            <div class="col-span-2" x-show="selectedItem?.moderation_reason">
                                <dt class="font-bold text-[#777777]">Moderation Reason</dt>
                                <dd class="mt-1 rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-red-800" x-text="selectedItem?.moderation_reason"></dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <div class="shrink-0 bg-white border-t border-[#ECE8DE] px-5 py-3.5 flex flex-wrap items-center justify-between gap-2">
                    @if ($canModerate)
                        <div class="flex flex-wrap gap-2" x-show="selectedItem">
                            <button type="button" x-show="selectedItem?.moderation_status !== 'approved'" @click="moderate(selectedItem, 'approved')" :disabled="busyKey === 'moderate-' + selectedItem?.id" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50">Approve</button>
                            <button type="button" x-show="selectedItem?.moderation_status !== 'rejected'" @click="openReasonModal(selectedItem, 'rejected')" :disabled="busyKey === 'moderate-' + selectedItem?.id" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Reject</button>
                            <button type="button" x-show="selectedItem?.moderation_status !== 'suspended'" @click="openReasonModal(selectedItem, 'suspended')" :disabled="busyKey === 'moderate-' + selectedItem?.id" class="rounded-lg border border-[#DCD6C8] bg-white px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50">Suspend</button>
                        </div>
                    @endif
                    <button type="button" @click="closeDetail()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-white">Close</button>
                </div>
            </div>
        </div>

        {{-- ============================================================== --}}
        {{-- REJECT / SUSPEND REASON MODAL                                  --}}
        {{-- ============================================================== --}}
        @if ($canModerate)
            <div x-show="reasonModalOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Moderation Reason">
                <div class="fixed inset-0 bg-[#171717]/55 backdrop-blur-[1px]" @click="closeReasonModal()" aria-hidden="true"></div>
                <form @submit.prevent="submitReasonModeration()" class="relative z-10 w-full max-w-md rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-2xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]" x-text="adminLabel(reasonTargetStatus) + ' Menu Item'"></h3>
                            <p class="text-xs text-[#777777] mt-0.5" x-text="reasonTargetItem?.name || ''"></p>
                        </div>
                        <button type="button" @click="closeReasonModal()" class="rounded-xl border border-[#DCD6C8] px-2.5 py-1 text-xs font-bold text-[#171717]">✕</button>
                    </div>

                    <div>
                        <label for="moderation-reason-input" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Reason (Required) *</label>
                        <textarea
                            id="moderation-reason-input"
                            rows="3"
                            required
                            maxlength="1000"
                            x-model="reasonText"
                            placeholder="Explain why this menu item is being rejected or suspended…"
                            class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="closeReasonModal()" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                        <button
                            type="submit"
                            :disabled="busyKey !== null"
                            class="rounded-xl bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50"
                            x-text="'Confirm ' + adminLabel(reasonTargetStatus)"
                        ></button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-admin-layout>
