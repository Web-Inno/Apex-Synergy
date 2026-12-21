@php
    $menuCreateUrl = route('restaurant.pages.menu.create');
    $menuShowTemplate = route('restaurant.pages.menu.show', ['menuItem' => '__ID__']);
    $menuEditTemplate = route('restaurant.pages.menu.edit', ['menuItem' => '__ID__']);
    $subscriptionsUrl = route('restaurant.pages.subscriptions.index');
@endphp

<x-restaurant-layout title="Menu Management — HuHu Partner" active-nav="menu">
    <div x-data="huhuRestaurantMenuIndex()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Catalog &amp; Moderation
                </span>
                <h1 class="font-display font-bold text-3xl text-[#171717] tracking-tight">Menu Management</h1>
                <p class="mt-1 text-sm text-[#777777]">Manage dishes, categories, add-on groups, availability, and admin moderation status.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="openCategoryModal(null)"
                    class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] font-bold text-xs sm:text-sm px-4 py-2.5 transition-colors"
                >
                    New Category
                </button>
                <a
                    href="{{ $menuCreateUrl }}"
                    class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-2.5 shadow-huhu-btn transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    <span>Add Menu Item</span>
                </a>
            </div>
        </div>

        {{-- Publication Quota / Policy Banner --}}
        <div x-show="!loading && (!policyAccepted || !activeSubscription)" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs sm:text-sm text-[#171717] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <strong class="font-bold">Publishing Requirement:</strong>
                <span x-show="!policyAccepted && !activeSubscription">An active subscription and Merchant Content Policy acceptance are required before submitting menu items.</span>
                <span x-show="policyAccepted && !activeSubscription">An active subscription is required to submit or publish menu items.</span>
                <span x-show="!policyAccepted && activeSubscription">Accept the current Merchant Content Policy before submitting menu items.</span>
            </div>
            <a href="{{ $subscriptionsUrl }}" class="shrink-0 rounded-xl bg-[#171717] text-[#FFD900] font-bold text-xs px-4 py-2">
                Open Subscriptions &amp; Policy
            </a>
        </div>

        {{-- Section Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#ECE8DE] pb-3">
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="activeTab = 'items'"
                    :class="activeTab === 'items' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                    class="rounded-full px-4 py-2 text-xs sm:text-sm font-bold transition-all"
                    x-text="'Menu Items (' + items.length + ')'"
                ></button>
                <button
                    type="button"
                    @click="activeTab = 'categories'"
                    :class="activeTab === 'categories' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                    class="rounded-full px-4 py-2 text-xs sm:text-sm font-bold transition-all"
                    x-text="'Categories (' + categories.length + ')'"
                ></button>
                <button
                    type="button"
                    @click="activeTab = 'addons'"
                    :class="activeTab === 'addons' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white text-[#171717] border border-[#ECE8DE] hover:border-[#FFD900]'"
                    class="rounded-full px-4 py-2 text-xs sm:text-sm font-bold transition-all"
                    x-text="'Add-on Groups (' + addonGroups.length + ')'"
                ></button>
            </div>

            <div x-show="activeSubscription" x-cloak class="text-xs font-semibold text-[#777777]">
                Menu Quota:
                <span class="font-bold text-[#171717]" x-text="countedItems + ' / ' + (activeSubscription?.max_menu_items_snapshot || 0)"></span>
                <span class="ml-1">(pending + approved)</span>
            </div>
        </div>

        {{-- Error Banner --}}
        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
            <span x-text="loadError"></span>
            <button type="button" @click="loadAll()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- =========================================================
             TAB 1: MENU ITEMS
        ========================================================== --}}
        <section x-show="activeTab === 'items'" class="space-y-5">
            {{-- Filter Bar --}}
            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-5">
                    <label for="menu-search" class="sr-only">Search menu items</label>
                    <input
                        id="menu-search"
                        type="search"
                        x-model="search"
                        placeholder="Search dish name or description..."
                        class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    />
                </div>
                <div class="md:col-span-4">
                    <label for="menu-cat-filter" class="sr-only">Filter by category</label>
                    <select id="menu-cat-filter" x-model="categoryFilter" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                        <option value="">All Categories</option>
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="String(cat.id)" x-text="cat.name"></option>
                        </template>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label for="menu-mod-filter" class="sr-only">Filter by moderation status</label>
                    <select id="menu-mod-filter" x-model="moderationFilter" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                        <option value="">All Moderation States</option>
                        <option value="approved">Approved</option>
                        <option value="pending">Pending</option>
                        <option value="rejected">Rejected</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>

            {{-- Loading --}}
            <div x-show="loading" class="space-y-3 animate-pulse">
                @for ($i = 0; $i < 4; $i++)
                    <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
                @endfor
            </div>

            {{-- Empty --}}
            <div x-show="!loading && filteredItems.length === 0" x-cloak>
                <x-restaurant-empty-state
                    title="No menu items found"
                    description="Create a menu category first if needed, then add your dishes for moderation and publishing."
                >
                    <x-slot:actions>
                        <a href="{{ $menuCreateUrl }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-5 py-2.5">
                            Add Menu Item
                        </a>
                    </x-slot:actions>
                </x-restaurant-empty-state>
            </div>

            {{-- Items Table / Cards --}}
            <div x-show="!loading && filteredItems.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                        <thead class="bg-[#FFFDF8]">
                            <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-[#777777]">
                                <th class="px-5 py-3.5">Dish</th>
                                <th class="px-4 py-3.5">Category</th>
                                <th class="px-4 py-3.5">Price</th>
                                <th class="px-4 py-3.5">Moderation</th>
                                <th class="px-4 py-3.5">Controls</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#ECE8DE]">
                            <template x-for="item in filteredItems" :key="item.id">
                                <tr class="hover:bg-[#FFFDF8]/80 transition-colors">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3 min-w-[200px]">
                                            <template x-if="resolveImg(item.image)">
                                                <img :src="resolveImg(item.image)" :alt="item.name" class="w-11 h-11 rounded-xl object-cover border border-[#ECE8DE] shrink-0" />
                                            </template>
                                            <template x-if="!resolveImg(item.image)">
                                                <div class="w-11 h-11 rounded-xl bg-[#FFFBE6] border border-[#FFD900]/60 text-[#171717] inline-flex items-center justify-center shrink-0">
                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 11h16M5 11a7 7 0 0114 0M6 15h12a2 2 0 01-2 2H8a2 2 0 01-2-2z"/>
                                                    </svg>
                                                </div>
                                            </template>
                                            <div class="min-w-0">
                                                <a :href="showUrl(item.id)" class="font-display font-bold text-base text-[#171717] hover:underline block truncate" x-text="item.name"></a>
                                                <div class="text-xs text-[#777777]" x-text="(item.variants?.length || 0) > 0 ? (item.variants.length + ' variant(s)') : 'Standard item'"></div>
                                                <p x-show="item.moderation_reason" class="text-[11px] font-semibold text-[#D9382F] mt-0.5 line-clamp-1" x-text="'Reason: ' + item.moderation_reason"></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-xs font-semibold text-[#171717]" x-text="item.category?.name || 'Uncategorized'"></td>
                                    <td class="px-4 py-4 font-display font-bold text-[#171717] whitespace-nowrap" x-text="formatMoney(item.base_price)"></td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="modPillClass(item.moderation_status)">
                                            <span class="w-1.5 h-1.5 rounded-full" :class="modDotClass(item.moderation_status)" aria-hidden="true"></span>
                                            <span x-text="item.moderation_status"></span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button
                                                type="button"
                                                :disabled="busyItemId === item.id"
                                                @click="toggleFlag(item, 'is_available')"
                                                :class="item.is_available ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]'"
                                                class="rounded-xl border px-2.5 py-1 text-[11px] font-bold transition-colors disabled:opacity-50"
                                                x-text="item.is_available ? 'Available' : 'Unavailable'"
                                            ></button>
                                            <button
                                                type="button"
                                                :disabled="busyItemId === item.id"
                                                @click="toggleFlag(item, 'is_featured')"
                                                :class="item.is_featured ? 'bg-[#FFD900] text-[#171717] border-[#FFC400]' : 'bg-white text-[#777777] border-[#E6E2D8]'"
                                                class="rounded-xl border px-2.5 py-1 text-[11px] font-bold transition-colors disabled:opacity-50"
                                                x-text="item.is_featured ? 'Featured' : 'Standard'"
                                            ></button>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                x-show="['rejected', 'suspended'].includes(item.moderation_status)"
                                                type="button"
                                                :disabled="busyItemId === item.id"
                                                @click="resubmitItem(item)"
                                                class="rounded-xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] text-xs font-bold px-3 py-1.5 transition-colors disabled:opacity-50"
                                            >
                                                Resubmit
                                            </button>
                                            <a :href="showUrl(item.id)" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3 py-1.5">
                                                View
                                            </a>
                                            <a :href="editUrl(item.id)" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-3 py-1.5">
                                                Edit
                                            </a>
                                            <button
                                                type="button"
                                                @click="confirmDeleteItem(item)"
                                                class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 hover:bg-[#FF665F] hover:text-white text-[#D9382F] text-xs font-bold px-3 py-1.5 transition-colors"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- =========================================================
             TAB 2: CATEGORIES
        ========================================================== --}}
        <section x-show="activeTab === 'categories'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-[#777777]">Organize your menu into display categories ordered by sort priority.</p>
                <button
                    type="button"
                    @click="openCategoryModal(null)"
                    class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs px-4 py-2.5"
                >
                    Create Category
                </button>
            </div>

            <div x-show="!loading && categories.length === 0">
                <x-restaurant-empty-state
                    title="No menu categories yet"
                    description="Create at least one category (for example Noodles, Rice, or Drinks) before adding menu items."
                >
                    <x-slot:actions>
                        <button type="button" @click="openCategoryModal(null)" class="rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-5 py-2.5">
                            Create First Category
                        </button>
                    </x-slot:actions>
                </x-restaurant-empty-state>
            </div>

            <div x-show="!loading && categories.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <template x-for="cat in categories" :key="cat.id">
                    <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-display font-bold text-lg text-[#171717]" x-text="cat.name"></h3>
                                <span
                                    :class="cat.is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]'"
                                    class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                    x-text="cat.is_active ? 'Active' : 'Inactive'"
                                ></span>
                            </div>
                            <p class="text-xs text-[#777777] leading-relaxed" x-text="cat.description || 'No description provided.'"></p>
                            <div class="text-[11px] font-semibold text-[#777777]" x-text="'Sort Order: ' + (cat.sort_order ?? 0)"></div>
                        </div>

                        <div class="pt-3 border-t border-[#ECE8DE] flex items-center justify-end gap-2">
                            <button type="button" @click="openCategoryModal(cat)" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3.5 py-1.5">
                                Edit
                            </button>
                            <button type="button" @click="confirmDeleteCategory(cat)" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 hover:bg-[#FF665F] hover:text-white text-[#D9382F] text-xs font-bold px-3.5 py-1.5 transition-colors">
                                Delete
                            </button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- =========================================================
             TAB 3: ADD-ON GROUPS
        ========================================================== --}}
        <section x-show="activeTab === 'addons'" x-cloak class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-[#777777]">Create optional or required add-on groups and attach them to your menu items.</p>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="openAttachAddonModal(null)"
                        :disabled="addonGroups.length === 0 || items.length === 0"
                        class="rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] disabled:opacity-50 text-[#171717] font-bold text-xs px-4 py-2.5"
                    >
                        Attach to Menu Item
                    </button>
                    <button
                        type="button"
                        @click="openCreateAddonModal()"
                        class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs px-4 py-2.5"
                    >
                        Create Add-on Group
                    </button>
                </div>
            </div>

            <div x-show="!loading && addonGroups.length === 0">
                <x-restaurant-empty-state
                    title="No add-on groups yet"
                    description="Create reusable add-on groups like Extra Toppings or Spice Level, then attach them to dishes."
                >
                    <x-slot:actions>
                        <button type="button" @click="openCreateAddonModal()" class="rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-5 py-2.5">
                            Create Add-on Group
                        </button>
                    </x-slot:actions>
                </x-restaurant-empty-state>
            </div>

            <div x-show="!loading && addonGroups.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="group in addonGroups" :key="group.id">
                    <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-display font-bold text-lg text-[#171717]" x-text="group.name"></h3>
                                <p class="text-xs text-[#777777] mt-0.5" x-text="'Selections: min ' + group.min_selections + ' / max ' + group.max_selections"></p>
                            </div>
                            <button
                                type="button"
                                :disabled="items.length === 0"
                                @click="openAttachAddonModal(group.id)"
                                class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] disabled:opacity-50 text-[#171717] text-xs font-bold px-3.5 py-1.5 transition-colors"
                            >
                                Attach to Item
                            </button>
                        </div>

                        <div x-show="(group.addons || []).length === 0" class="text-xs text-[#777777]">No individual add-on options inside this group.</div>

                        <ul x-show="(group.addons || []).length > 0" class="space-y-1.5">
                            <template x-for="addon in (group.addons || [])" :key="addon.id">
                                <li class="flex items-center justify-between text-xs rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-2">
                                    <span class="font-semibold text-[#171717]" x-text="addon.name"></span>
                                    <span class="font-display font-bold text-[#171717]" x-text="formatMoney(addon.price)"></span>
                                </li>
                            </template>
                        </ul>
                    </article>
                </template>
            </div>
        </section>

        {{-- =========================================================
             MODAL: CREATE / EDIT CATEGORY
        ========================================================== --}}
        <x-restaurant-modal
            show="categoryModalOpen"
            title="Menu Category"
            description="Categories group dishes on your customer storefront menu."
        >
            <form id="category-form" @submit.prevent="saveCategory()" class="space-y-4">
                <div x-show="categoryError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="categoryError"></div>

                <div>
                    <label for="cat-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Category Name *</label>
                    <input id="cat-name" type="text" required maxlength="100" x-model="categoryForm.name" placeholder="e.g. Noodles, Beverages" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="categoryFieldErrors.name" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="categoryFieldErrors.name"></p>
                </div>

                <div>
                    <label for="cat-desc" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Description</label>
                    <textarea id="cat-desc" rows="2" maxlength="1000" x-model="categoryForm.description" placeholder="Optional category note..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4 items-center">
                    <div>
                        <label for="cat-sort" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Sort Order</label>
                        <input id="cat-sort" type="number" min="0" x-model.number="categoryForm.sort_order" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    </div>
                    <label class="inline-flex items-center gap-2.5 pt-5 cursor-pointer select-none">
                        <input type="checkbox" x-model="categoryForm.is_active" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                        <span class="text-sm font-semibold text-[#171717]">Active</span>
                    </label>
                </div>
            </form>

            <x-slot:footer>
                <button type="button" @click="categoryModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="submit" form="category-form" :disabled="savingCategory" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="savingCategory ? 'Saving...' : (categoryForm.id ? 'Update Category' : 'Create Category')"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- =========================================================
             MODAL: DELETE CATEGORY CONFIRMATION
        ========================================================== --}}
        <x-restaurant-modal
            show="deleteCategoryModalOpen"
            title="Delete Category"
            description="This action permanently removes the selected menu category."
            max-width="md"
        >
            <p class="text-sm text-[#171717]">
                Are you sure you want to delete <strong x-text="categoryToDelete?.name"></strong>?
            </p>
            <x-slot:footer>
                <button type="button" @click="deleteCategoryModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="deletingCategory" @click="deleteCategory()" class="rounded-2xl bg-[#FF665F] hover:brightness-95 disabled:opacity-50 text-white font-bold text-sm px-5 py-2.5" x-text="deletingCategory ? 'Deleting...' : 'Delete Category'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- =========================================================
             MODAL: DELETE MENU ITEM CONFIRMATION
        ========================================================== --}}
        <x-restaurant-modal
            show="deleteItemModalOpen"
            title="Delete Menu Item"
            description="Removing a menu item frees its quota slot and removes it from customer menus."
            max-width="md"
        >
            <p class="text-sm text-[#171717]">
                Are you sure you want to delete <strong x-text="itemToDelete?.name"></strong>?
            </p>
            <x-slot:footer>
                <button type="button" @click="deleteItemModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="deletingItem" @click="deleteItem()" class="rounded-2xl bg-[#FF665F] hover:brightness-95 disabled:opacity-50 text-white font-bold text-sm px-5 py-2.5" x-text="deletingItem ? 'Deleting...' : 'Delete Item'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- =========================================================
             MODAL: CREATE ADD-ON GROUP
        ========================================================== --}}
        <x-restaurant-modal
            show="createAddonModalOpen"
            title="Create Add-on Group"
            description="Define selection limits and add-on options for customer customization."
            max-width="xl"
        >
            <form id="addon-group-form" @submit.prevent="createAddonGroup()" class="space-y-4">
                <div x-show="addonError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="addonError"></div>

                <div>
                    <label for="addon-group-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Group Name *</label>
                    <input id="addon-group-name" type="text" required maxlength="100" x-model="addonForm.name" placeholder="e.g. Extra Toppings" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="addon-min" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Min Selections</label>
                        <input id="addon-min" type="number" min="0" x-model.number="addonForm.min_selections" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="addon-max" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Max Selections</label>
                        <input id="addon-max" type="number" min="1" x-model.number="addonForm.max_selections" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-2.5 text-sm" />
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Add-on Options</span>
                        <button type="button" @click="addonForm.addons.push({ name: '', price: 0 })" class="text-xs font-bold text-[#171717] hover:underline">
                            Add Option Row
                        </button>
                    </div>

                    <template x-for="(row, idx) in addonForm.addons" :key="idx">
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <input type="text" required maxlength="100" x-model="row.name" placeholder="Option name" class="col-span-6 rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] px-3 py-2 text-sm" />
                            <input type="number" required min="0" step="any" x-model.number="row.price" placeholder="Price" class="col-span-4 rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] px-3 py-2 text-sm" />
                            <button type="button" @click="addonForm.addons.splice(idx, 1)" class="col-span-2 rounded-xl bg-[#FFF2F1] text-[#D9382F] text-xs font-bold py-2">
                                Remove
                            </button>
                        </div>
                    </template>
                </div>
            </form>

            <x-slot:footer>
                <button type="button" @click="createAddonModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="submit" form="addon-group-form" :disabled="savingAddon" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="savingAddon ? 'Creating...' : 'Create Group'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- =========================================================
             MODAL: ATTACH ADD-ON GROUP TO MENU ITEM
        ========================================================== --}}
        <x-restaurant-modal
            show="attachAddonModalOpen"
            title="Attach Add-on Group to Menu Item"
            description="Note: Attaching an add-on group to an approved dish resets its moderation status to pending for admin review."
            max-width="md"
        >
            <form id="attach-addon-form" @submit.prevent="attachAddonGroup()" class="space-y-4">
                <div x-show="attachError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="attachError"></div>

                <div>
                    <label for="attach-group" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Add-on Group *</label>
                    <select id="attach-group" required x-model="attachForm.addon_group_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm">
                        <option value="">Choose add-on group...</option>
                        <template x-for="g in addonGroups" :key="g.id">
                            <option :value="g.id" x-text="g.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="attach-item" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Menu Item *</label>
                    <select id="attach-item" required x-model="attachForm.menu_item_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm">
                        <option value="">Choose menu item...</option>
                        <template x-for="i in items" :key="i.id">
                            <option :value="i.id" x-text="i.name + ' (' + i.moderation_status + ')'"></option>
                        </template>
                    </select>
                </div>
            </form>

            <x-slot:footer>
                <button type="button" @click="attachAddonModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="submit" form="attach-addon-form" :disabled="attachingAddon" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="attachingAddon ? 'Attaching...' : 'Attach Group'"></button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantMenuIndex = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($menuShowTemplate);
            const editTemplate = @js($menuEditTemplate);

            return {
                activeTab: 'items',
                loading: true,
                loadError: '',
                items: [],
                categories: [],
                addonGroups: [],
                activeSubscription: null,
                policyAccepted: true,

                search: '',
                categoryFilter: '',
                moderationFilter: '',
                busyItemId: null,

                categoryModalOpen: false,
                categoryForm: { id: null, name: '', description: '', sort_order: 0, is_active: true },
                savingCategory: false,
                categoryError: '',
                categoryFieldErrors: {},

                deleteCategoryModalOpen: false,
                categoryToDelete: null,
                deletingCategory: false,

                deleteItemModalOpen: false,
                itemToDelete: null,
                deletingItem: false,

                createAddonModalOpen: false,
                addonForm: { name: '', min_selections: 0, max_selections: 1, addons: [{ name: '', price: 0 }] },
                savingAddon: false,
                addonError: '',

                attachAddonModalOpen: false,
                attachForm: { addon_group_id: '', menu_item_id: '' },
                attachingAddon: false,
                attachError: '',

                toast: { show: false, type: 'success', message: '' },

                init() {
                    this.loadAll();
                },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                get countedItems() {
                    return this.items.filter((i) => ['pending', 'approved'].includes(i.moderation_status)).length;
                },

                get filteredItems() {
                    const q = this.search.trim().toLowerCase();
                    return this.items.filter((i) => {
                        if (q && !(String(i.name || '').toLowerCase().includes(q) || String(i.description || '').toLowerCase().includes(q))) return false;
                        if (this.categoryFilter && String(i.menu_category_id) !== String(this.categoryFilter)) return false;
                        if (this.moderationFilter && i.moderation_status !== this.moderationFilter) return false;
                        return true;
                    });
                },

                showUrl(id) { return showTemplate.replace('__ID__', encodeURIComponent(id)); },
                editUrl(id) { return editTemplate.replace('__ID__', encodeURIComponent(id)); },

                resolveImg(path) {
                    if (!path) return null;
                    return /^(https?:\/\/|data:|\/)/i.test(path) ? path : '/storage/' + path.replace(/^\/+/, '');
                },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                modPillClass(status) {
                    if (status === 'approved') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (['rejected', 'suspended'].includes(status)) return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                },

                modDotClass(status) {
                    if (status === 'approved') return 'bg-emerald-500';
                    if (['rejected', 'suspended'].includes(status)) return 'bg-[#FF665F]';
                    return 'bg-[#FFC400]';
                },

                async loadAll() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const [itemsRes, catsRes, addonsRes, subsRes, policyRes] = await Promise.allSettled([
                            window.axios.get(@js(route('restaurant.menu-items.index')), { headers }),
                            window.axios.get(@js(route('restaurant.menu-categories.index')), { headers }),
                            window.axios.get(@js(route('restaurant.addon-groups.index')), { headers }),
                            window.axios.get(@js(route('restaurant.subscriptions.index')), { headers }),
                            window.axios.get(@js(route('restaurant.content-policy.show')), { headers }),
                        ]);

                        if (itemsRes.status === 'fulfilled') this.items = itemsRes.value.data?.data || [];
                        if (catsRes.status === 'fulfilled') this.categories = catsRes.value.data?.data || [];
                        if (addonsRes.status === 'fulfilled') this.addonGroups = addonsRes.value.data?.data || [];
                        if (subsRes.status === 'fulfilled') this.activeSubscription = subsRes.value.data?.active_subscription || null;
                        if (policyRes.status === 'fulfilled') this.policyAccepted = Boolean(policyRes.value.data?.accepted);
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load menu catalog.';
                    } finally {
                        this.loading = false;
                    }
                },

                async toggleFlag(item, field) {
                    this.busyItemId = item.id;
                    try {
                        const res = await window.axios.patch(`/restaurant/menu-items/${item.id}`, { [field]: !item[field] }, { headers });
                        const updated = res.data?.data;
                        if (updated) {
                            item.is_available = updated.is_available;
                            item.is_featured = updated.is_featured;
                        }
                        this.notify('success', 'Menu item updated.');
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not update item.');
                    } finally {
                        this.busyItemId = null;
                    }
                },

                async resubmitItem(item) {
                    this.busyItemId = item.id;
                    try {
                        const res = await window.axios.post(`/restaurant/menu-items/${item.id}/resubmit`, {}, { headers });
                        const updated = res.data?.data;
                        if (updated) {
                            item.moderation_status = updated.moderation_status;
                            item.moderation_reason = updated.moderation_reason;
                        }
                        this.notify('success', 'Menu item resubmitted for moderation.');
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not resubmit item.');
                    } finally {
                        this.busyItemId = null;
                    }
                },

                confirmDeleteItem(item) {
                    this.itemToDelete = item;
                    this.deleteItemModalOpen = true;
                },

                async deleteItem() {
                    if (!this.itemToDelete) return;
                    this.deletingItem = true;
                    try {
                        await window.axios.delete(`/restaurant/menu-items/${this.itemToDelete.id}`, { headers });
                        this.items = this.items.filter((i) => i.id !== this.itemToDelete.id);
                        this.deleteItemModalOpen = false;
                        this.notify('success', 'Menu item deleted.');
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not delete menu item.');
                    } finally {
                        this.deletingItem = false;
                    }
                },

                openCategoryModal(cat) {
                    this.categoryError = '';
                    this.categoryFieldErrors = {};
                    this.categoryForm = cat
                        ? { id: cat.id, name: cat.name || '', description: cat.description || '', sort_order: Number(cat.sort_order || 0), is_active: Boolean(cat.is_active) }
                        : { id: null, name: '', description: '', sort_order: 0, is_active: true };
                    this.categoryModalOpen = true;
                },

                async saveCategory() {
                    this.savingCategory = true;
                    this.categoryError = '';
                    this.categoryFieldErrors = {};
                    const payload = {
                        name: this.categoryForm.name.trim(),
                        description: this.categoryForm.description.trim() || null,
                        sort_order: Number(this.categoryForm.sort_order || 0),
                        is_active: Boolean(this.categoryForm.is_active),
                    };
                    try {
                        if (this.categoryForm.id) {
                            await window.axios.patch(`/restaurant/menu-categories/${this.categoryForm.id}`, payload, { headers });
                            this.notify('success', 'Category updated.');
                        } else {
                            await window.axios.post(@js(route('restaurant.menu-categories.store')), payload, { headers });
                            this.notify('success', 'Category created.');
                        }
                        this.categoryModalOpen = false;
                        await this.loadAll();
                    } catch (err) {
                        const errs = err?.response?.data?.errors || {};
                        Object.keys(errs).forEach((k) => { this.categoryFieldErrors[k] = errs[k][0]; });
                        this.categoryError = err?.response?.data?.message || 'Failed to save category.';
                    } finally {
                        this.savingCategory = false;
                    }
                },

                confirmDeleteCategory(cat) {
                    this.categoryToDelete = cat;
                    this.deleteCategoryModalOpen = true;
                },

                async deleteCategory() {
                    if (!this.categoryToDelete) return;
                    this.deletingCategory = true;
                    try {
                        await window.axios.delete(`/restaurant/menu-categories/${this.categoryToDelete.id}`, { headers });
                        this.categories = this.categories.filter((c) => c.id !== this.categoryToDelete.id);
                        this.deleteCategoryModalOpen = false;
                        this.notify('success', 'Category deleted.');
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not delete category.');
                    } finally {
                        this.deletingCategory = false;
                    }
                },

                openCreateAddonModal() {
                    this.addonError = '';
                    this.addonForm = { name: '', min_selections: 0, max_selections: 1, addons: [{ name: '', price: 0 }] };
                    this.createAddonModalOpen = true;
                },

                async createAddonGroup() {
                    this.savingAddon = true;
                    this.addonError = '';
                    try {
                        const payload = {
                            name: this.addonForm.name.trim(),
                            min_selections: Number(this.addonForm.min_selections || 0),
                            max_selections: Number(this.addonForm.max_selections || 1),
                            addons: this.addonForm.addons
                                .filter((a) => String(a.name || '').trim() !== '')
                                .map((a) => ({ name: a.name.trim(), price: Number(a.price || 0) })),
                        };
                        await window.axios.post(@js(route('restaurant.addon-groups.store')), payload, { headers });
                        this.createAddonModalOpen = false;
                        this.notify('success', 'Add-on group created.');
                        await this.loadAll();
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.addonError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Could not create add-on group.');
                    } finally {
                        this.savingAddon = false;
                    }
                },

                openAttachAddonModal(groupId) {
                    this.attachError = '';
                    this.attachForm = { addon_group_id: groupId ? String(groupId) : '', menu_item_id: '' };
                    this.attachAddonModalOpen = true;
                },

                async attachAddonGroup() {
                    if (!this.attachForm.addon_group_id || !this.attachForm.menu_item_id) return;
                    this.attachingAddon = true;
                    this.attachError = '';
                    try {
                        await window.axios.post(`/restaurant/menu-items/${this.attachForm.menu_item_id}/addon-groups/${this.attachForm.addon_group_id}`, {}, { headers });
                        this.attachAddonModalOpen = false;
                        this.notify('success', 'Add-on group attached to menu item.');
                        await this.loadAll();
                    } catch (err) {
                        this.attachError = err?.response?.data?.message || 'Could not attach add-on group.';
                    } finally {
                        this.attachingAddon = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
