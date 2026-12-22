@php
    $menuCreateUrl = route('restaurant.pages.menu.create');
    $menuShowTemplate = route('restaurant.pages.menu.show', ['menuItem' => '__ID__']);
    $menuEditTemplate = route('restaurant.pages.menu.edit', ['menuItem' => '__ID__']);
    $itemUpdateTemplate = route('restaurant.menu-items.update', ['menuItem' => '__ID__']);
    $itemResubmitTemplate = route('restaurant.menu-items.resubmit', ['menuItem' => '__ID__']);
    $itemDeleteTemplate = route('restaurant.menu-items.destroy', ['menuItem' => '__ID__']);
@endphp

<x-restaurant-layout title="Menu Management — HuHu Partner" active-nav="menu">
    <div x-data="huhuRestaurantMenu()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        {{-- Header --}}
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                        Kitchen Catalogue
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">Menu Items</h1>
                    <p class="mt-1.5 text-sm text-white/75">Manage menu categories, dish photos, pricing, and availability. Customer-visible changes require admin moderation approval before going public.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 shrink-0 rounded-2xl bg-white/5 border border-white/10 p-2 backdrop-blur-sm">
                    <a
                        href="{{ $menuCreateUrl }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-4 py-2.5 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        <span>Add Dish (Full Form)</span>
                    </a>
                    <button
                        type="button"
                        @click="load()"
                        :disabled="loading"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 px-3.5 py-2.5 text-xs font-bold text-white transition-colors disabled:opacity-50"
                    >
                        <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Refresh</span>
                    </button>
                </div>
            </div>
        </header>

        {{-- Content Policy Banner (only shown if current policy is not yet accepted) --}}
        <div
            x-show="policyLoaded && policy && !policyAccepted"
            x-cloak
            class="rounded-[24px] bg-gradient-to-r from-[#FFFBE6] to-[#FFFDF4] border border-[#FFD900] p-5 shadow-[0_4px_0_rgba(255,217,0,0.3),0_10px_22px_rgba(23,23,23,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4"
        >
            <div class="space-y-1">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#171717]">Action Required &bull; Merchant Content Policy</div>
                <p class="text-xs sm:text-sm text-[#171717]">
                    Please accept the current Merchant Content Policy (<span class="font-bold" x-text="'v' + (policy?.version || '1.0')"></span>) before submitting new menu items.
                </p>
            </div>
            <button
                type="button"
                @click="acceptPolicy()"
                :disabled="acceptingPolicy"
                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold shrink-0 shadow-[0_3px_0_#000] active:translate-y-0.5 transition-all disabled:opacity-50"
                x-text="acceptingPolicy ? 'Accepting...' : 'Accept Content Policy'"
            ></button>
        </div>

        {{-- Error Alert --}}
        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        {{-- Quick Add Category + Quick Add Menu Item (with Real Photo Upload) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Add Category --}}
            <form @submit.prevent="createCategory()" class="lg:col-span-4 rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-5 sm:p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_28px_rgba(23,23,23,0.06)] flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-display font-bold text-base text-[#171717]">Add Category</h2>
                        <span class="text-[11px] font-bold text-[#777777]" x-text="categories.length + ' total'"></span>
                    </div>
                    <input
                        type="text"
                        required
                        maxlength="100"
                        x-model="categoryName"
                        placeholder="e.g. Noodles, Drinks, Desserts"
                        class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    />
                    <div x-show="categories.length > 0" class="flex flex-wrap gap-1.5 pt-1">
                        <template x-for="cat in categories" :key="cat.id">
                            <span class="inline-flex items-center rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-0.5 text-[11px] font-semibold text-[#555555]" x-text="cat.name"></span>
                        </template>
                    </div>
                </div>
                <button
                    type="submit"
                    :disabled="savingCategory"
                    class="w-full rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                    x-text="savingCategory ? 'Adding...' : 'Add Category'"
                ></button>
            </form>

            {{-- Quick Add Menu Item with Photo Upload --}}
            <form @submit.prevent="createItem()" class="lg:col-span-8 rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-5 sm:p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_28px_rgba(23,23,23,0.06)] space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-base text-[#171717]">Quick Add Menu Item</h2>
                    <a href="{{ $menuCreateUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717] underline">Need variants or prep time? Open full form</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select required x-model="itemForm.menu_category_id" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                        <option value="">Select category *</option>
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="String(cat.id)" x-text="cat.name"></option>
                        </template>
                    </select>
                    <input type="text" required maxlength="150" x-model="itemForm.name" placeholder="Item name *" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <input type="number" required min="0" step="any" x-model="itemForm.base_price" placeholder="Price (MMK) *" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>

                <input type="text" maxlength="500" x-model="itemForm.description" placeholder="Short description (optional)" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />

                {{-- Real Photo Upload Picker --}}
                <div class="rounded-2xl bg-[#FFFDF8] border border-dashed border-[#D8D2C5] p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <template x-if="quickImagePreview">
                            <button
                                type="button"
                                @click="openLightbox(quickImagePreview, quickImageFile?.name || 'Dish Preview')"
                                class="shrink-0 group relative rounded-xl overflow-hidden cursor-zoom-in"
                                title="Click to view larger"
                            >
                                <img :src="quickImagePreview" alt="Selected dish preview" class="w-14 h-14 rounded-xl object-cover border border-[#ECE8DE]" />
                            </button>
                        </template>
                        <template x-if="!quickImagePreview">
                            <div class="w-14 h-14 rounded-xl bg-white border border-[#ECE8DE] inline-flex items-center justify-center text-[#999999] shrink-0">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/>
                                </svg>
                            </div>
                        </template>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-[#171717] truncate" x-text="quickImageFile ? quickImageFile.name : 'Dish Photo (Optional)'"></div>
                            <div class="text-[11px] text-[#777777]" x-text="quickImageFile ? formatFileSize(quickImageFile.size) : 'JPG, JPEG, PNG, or WEBP • Max 2MB'"></div>
                            <p x-show="quickImageError" x-cloak class="mt-0.5 text-[11px] font-bold text-[#D9382F]" x-text="quickImageError"></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <label class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] px-3 py-2 text-xs font-bold text-[#171717] transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                            </svg>
                            <span x-text="quickImageFile ? 'Change Photo' : 'Upload Photo'"></span>
                            <input
                                x-ref="quickImageInput"
                                type="file"
                                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                @change="onQuickImageChange($event)"
                                class="sr-only"
                            />
                        </label>
                        <button
                            x-show="quickImageFile"
                            x-cloak
                            type="button"
                            @click="clearQuickImage()"
                            class="rounded-xl bg-[#FFF2F1] text-[#D9382F] px-3 py-2 text-xs font-bold hover:bg-[#FF665F] hover:text-white transition-colors"
                        >
                            Clear
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[11px] text-[#777777]">New items enter <strong>pending</strong> review until approved by an admin.</p>
                    <button
                        type="submit"
                        :disabled="savingItem || categories.length === 0"
                        class="rounded-xl bg-[#FFD900] hover:bg-[#F5CE00] text-[#171717] px-5 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                        x-text="savingItem ? 'Creating...' : 'Create Item'"
                    ></button>
                </div>
            </form>
        </div>

        {{-- Search & Filter Controls --}}
        <section x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-4 shadow-[0_4px_0_rgba(232,224,204,0.8),0_10px_22px_rgba(23,23,23,0.05)] flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
                <input
                    type="search"
                    x-model="searchQuery"
                    placeholder="Search dishes by name or description..."
                    class="w-full sm:max-w-xs rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2 text-xs sm:text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                />
                <select
                    x-model="categoryFilter"
                    class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-2 text-xs sm:text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                >
                    <option value="all">All Categories</option>
                    <template x-for="cat in categories" :key="cat.id">
                        <option :value="String(cat.id)" x-text="cat.name"></option>
                    </template>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <template x-for="tab in statusTabs" :key="tab.value">
                    <button
                        type="button"
                        @click="statusFilter = tab.value"
                        :class="statusFilter === tab.value
                            ? 'bg-[#171717] text-[#FFD900] border-[#171717]'
                            : 'bg-white text-[#666666] border-[#ECE8DE] hover:border-[#171717]/40'"
                        class="rounded-full border px-3 py-1 text-[11px] font-bold transition-colors"
                        x-text="tab.label + ' (' + tab.count + ')'"
                    ></button>
                </template>
            </div>
        </section>

        {{-- Loading Skeleton --}}
        <div x-show="loading" class="space-y-3" aria-busy="true">
            <div class="h-24 rounded-[22px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            <div class="h-24 rounded-[22px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && items.length === 0" x-cloak>
            <x-restaurant-empty-state
                title="No menu items yet"
                description="Create a category and add your first dish with a photo to start building your kitchen menu."
            >
                <x-slot:actions>
                    <a href="{{ $menuCreateUrl }}" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold">Add First Dish</a>
                </x-slot:actions>
            </x-restaurant-empty-state>
        </div>

        <div x-show="!loading && items.length > 0 && filteredItems.length === 0" x-cloak>
            <x-restaurant-empty-state
                title="No dishes match your filters"
                description="Try clearing your search term or switching category and status filters."
            >
                <x-slot:actions>
                    <button
                        type="button"
                        @click="searchQuery = ''; categoryFilter = 'all'; statusFilter = 'all';"
                        class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 text-xs font-bold"
                    >
                        Reset Filters
                    </button>
                </x-slot:actions>
            </x-restaurant-empty-state>
        </div>

        {{-- Menu Items List --}}
        <div x-show="!loading && filteredItems.length > 0" x-cloak class="space-y-3.5">
            <template x-for="item in filteredItems" :key="item.id">
                <article class="rounded-[24px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-4 sm:p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 transition-all">
                    <div class="flex items-start gap-4 min-w-0 flex-1">
                        {{-- Thumbnail (Click to enlarge photo) --}}
                        <div class="shrink-0">
                            <template x-if="resolveImageUrl(item)">
                                <button
                                    type="button"
                                    @click="openLightbox(resolveImageUrl(item), item.name)"
                                    class="group relative block rounded-2xl overflow-hidden cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
                                    :aria-label="'View photo of ' + item.name"
                                    title="Click to view photo"
                                >
                                    <img
                                        :src="resolveImageUrl(item)"
                                        :alt="item.name"
                                        class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border border-[#ECE8DE] bg-[#FFFDF8] group-hover:scale-105 transition-transform duration-150"
                                    />
                                    <span class="pointer-events-none absolute inset-0 bg-[#171717]/0 group-hover:bg-[#171717]/25 flex items-center justify-center transition-colors">
                                        <svg class="w-5 h-5 text-white opacity-0 group-hover:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14zm0-10v6m-3-3h6"/>
                                        </svg>
                                    </span>
                                </button>
                            </template>
                            <template x-if="!resolveImageUrl(item)">
                                <a :href="editUrl(item.id)" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#171717]/40 flex flex-col items-center justify-center text-[#999999] transition-colors" title="Upload dish photo">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/>
                                    </svg>
                                    <span class="text-[9px] font-bold mt-0.5">No Photo</span>
                                </a>
                            </template>
                        </div>

                        {{-- Dish Info --}}
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a :href="showUrl(item.id)" class="font-display font-bold text-base text-[#171717] hover:underline truncate" x-text="item.name"></a>
                                <span class="text-xs font-semibold text-[#777777]" x-text="item.category?.name || 'Uncategorized'"></span>
                                <span
                                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase"
                                    :class="moderationBadgeClasses(item.moderation_status)"
                                    x-text="item.moderation_status"
                                ></span>
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase"
                                    :class="item.is_available ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#F5F3EE] text-[#666666] border border-[#DFDCD2]'"
                                    x-text="item.is_available ? 'Available' : 'Unavailable'"
                                ></span>
                                <template x-if="item.is_featured">
                                    <span class="inline-flex items-center rounded-full bg-[#FFD900] px-2 py-0.5 text-[10px] font-extrabold text-[#171717]">Featured</span>
                                </template>
                            </div>

                            <p class="text-xs sm:text-sm text-[#555555]">
                                <strong class="font-display font-bold text-[#171717]" x-text="Number(item.base_price || 0).toLocaleString() + ' MMK'"></strong>
                                <template x-if="item.variants && item.variants.length > 0">
                                    <span class="text-xs text-[#777777]" x-text="' • ' + item.variants.length + (item.variants.length === 1 ? ' variant' : ' variants')"></span>
                                </template>
                                <template x-if="item.description">
                                    <span class="text-xs text-[#777777]" x-text="' — ' + item.description"></span>
                                </template>
                            </p>

                            <template x-if="item.moderation_reason">
                                <p class="text-xs font-semibold text-[#D9382F]" x-text="'Moderation note: ' + item.moderation_reason"></p>
                            </template>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a
                            :href="showUrl(item.id)"
                            class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] hover:border-[#171717] px-3 py-1.5 text-xs font-bold text-[#171717] transition-colors"
                        >
                            View
                        </a>
                        <a
                            :href="editUrl(item.id)"
                            class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-3.5 py-1.5 text-xs font-bold transition-colors"
                        >
                            Edit
                        </a>
                        <button
                            x-show="['rejected', 'suspended'].includes(item.moderation_status)"
                            x-cloak
                            type="button"
                            @click="resubmitItem(item)"
                            :disabled="busyId === item.id"
                            class="rounded-xl bg-[#FFD900] hover:bg-[#F5CE00] text-[#171717] px-3 py-1.5 text-xs font-extrabold disabled:opacity-50"
                        >
                            Resubmit
                        </button>
                        <button
                            type="button"
                            @click="toggleAvailability(item)"
                            :disabled="busyId === item.id"
                            class="rounded-xl border border-[#E6E2D8] bg-white hover:border-[#171717] px-3 py-1.5 text-xs font-bold text-[#171717] transition-colors disabled:opacity-50"
                            x-text="item.is_available ? 'Mark Unavailable' : 'Mark Available'"
                        ></button>
                        <button
                            type="button"
                            @click="openDeleteModal(item)"
                            class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/30 hover:bg-[#FF665F] hover:text-white text-[#D9382F] px-3 py-1.5 text-xs font-bold transition-colors"
                        >
                            Delete
                        </button>
                    </div>
                </article>
            </template>
        </div>

        {{-- Delete Confirmation Modal --}}
        <x-restaurant-modal
            show="deleteModalOpen"
            title="Delete Menu Item"
            description="Deleting this dish removes it from your menu and deletes any uploaded dish photo."
            max-width="md"
            close-action="closeDeleteModal()"
        >
            <p class="text-sm text-[#171717]">
                Are you sure you want to permanently delete <strong x-text="itemToDelete?.name || 'this item'"></strong>?
            </p>
            <x-slot:footer>
                <button
                    type="button"
                    @click="closeDeleteModal()"
                    :disabled="deleting"
                    class="w-full sm:w-auto rounded-xl bg-white border border-[#ECE8DE] px-4 py-2 text-xs font-bold text-[#171717]"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="confirmDelete()"
                    :disabled="deleting"
                    class="w-full sm:w-auto rounded-xl bg-[#FF665F] hover:bg-[#E54D46] text-white px-5 py-2 text-xs font-extrabold disabled:opacity-50"
                    x-text="deleting ? 'Deleting...' : 'Delete Item'"
                ></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- Photo Preview Lightbox --}}
        <x-restaurant-image-lightbox show="lightboxOpen" src="lightboxSrc" title="lightboxTitle" />
    </div>

    <script>
        window.huhuRestaurantMenu = function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken };
            const showTemplate = @js($menuShowTemplate);
            const editTemplate = @js($menuEditTemplate);
            const updateTemplate = @js($itemUpdateTemplate);
            const resubmitTemplate = @js($itemResubmitTemplate);
            const deleteTemplate = @js($itemDeleteTemplate);
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const maxFileSizeBytes = 2 * 1024 * 1024;

            return {
                loading: true,
                savingCategory: false,
                savingItem: false,
                busyId: null,
                error: '',
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,

                policyLoaded: false,
                policy: null,
                policyAccepted: true,
                acceptingPolicy: false,

                categories: [],
                items: [],
                categoryName: '',
                itemForm: { menu_category_id: '', name: '', base_price: '', description: '' },
                quickImageFile: null,
                quickImagePreview: null,
                quickImageError: '',

                searchQuery: '',
                categoryFilter: 'all',
                statusFilter: 'all',

                deleteModalOpen: false,
                itemToDelete: null,
                deleting: false,

                lightboxOpen: false,
                lightboxSrc: '',
                lightboxTitle: '',

                openLightbox(src, title) {
                    if (!src) return;
                    this.lightboxSrc = src;
                    this.lightboxTitle = title || 'Dish Photo';
                    this.lightboxOpen = true;
                },

                init() {
                    this.load();
                    this.loadPolicy();
                },

                async load() {
                    this.loading = true;
                    this.error = '';
                    try {
                        const [catRes, itemRes] = await Promise.all([
                            window.axios.get(@js(route('restaurant.menu-categories.index')), { headers }),
                            window.axios.get(@js(route('restaurant.menu-items.index')), { headers }),
                        ]);
                        this.categories = catRes.data?.data || [];
                        this.items = itemRes.data?.data || [];
                        if (!this.itemForm.menu_category_id && this.categories.length > 0) {
                            this.itemForm.menu_category_id = String(this.categories[0].id);
                        }
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load menu.';
                    } finally {
                        this.loading = false;
                    }
                },

                async loadPolicy() {
                    try {
                        const res = await window.axios.get(@js(route('restaurant.content-policy.show')), { headers });
                        this.policy = res.data?.policy || null;
                        this.policyAccepted = Boolean(res.data?.accepted);
                    } catch (e) {
                        this.policyAccepted = true;
                    } finally {
                        this.policyLoaded = true;
                    }
                },

                async acceptPolicy() {
                    this.acceptingPolicy = true;
                    this.error = '';
                    try {
                        await window.axios.post(@js(route('restaurant.content-policy.accept')), {}, { headers });
                        this.policyAccepted = true;
                        this.notify('success', 'Merchant Content Policy accepted.');
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not accept content policy.';
                    } finally {
                        this.acceptingPolicy = false;
                    }
                },

                onQuickImageChange(event) {
                    this.quickImageError = '';
                    const file = event.target.files?.[0];
                    if (!file) {
                        this.clearQuickImage();
                        return;
                    }

                    if (!allowedTypes.includes(file.type)) {
                        this.quickImageError = 'Photo must be JPG, JPEG, PNG, or WEBP.';
                        this.clearQuickImage(false);
                        return;
                    }

                    if (file.size > maxFileSizeBytes) {
                        this.quickImageError = 'Photo must not exceed 2MB.';
                        this.clearQuickImage(false);
                        return;
                    }

                    if (this.quickImagePreview) {
                        URL.revokeObjectURL(this.quickImagePreview);
                    }
                    this.quickImageFile = file;
                    this.quickImagePreview = URL.createObjectURL(file);
                },

                clearQuickImage(clearError = true) {
                    if (this.quickImagePreview) {
                        URL.revokeObjectURL(this.quickImagePreview);
                    }
                    this.quickImageFile = null;
                    this.quickImagePreview = null;
                    if (clearError) this.quickImageError = '';
                    if (this.$refs.quickImageInput) {
                        this.$refs.quickImageInput.value = '';
                    }
                },

                async createCategory() {
                    this.savingCategory = true;
                    this.error = '';
                    try {
                        await window.axios.post(@js(route('restaurant.menu-categories.store')), { name: this.categoryName.trim() }, { headers });
                        this.categoryName = '';
                        this.notify('success', 'Category created.');
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not create category.';
                    } finally {
                        this.savingCategory = false;
                    }
                },

                async createItem() {
                    this.savingItem = true;
                    this.error = '';
                    this.quickImageError = '';

                    try {
                        const fd = new FormData();
                        fd.append('menu_category_id', String(Number(this.itemForm.menu_category_id)));
                        fd.append('name', this.itemForm.name.trim());
                        fd.append('base_price', String(Number(this.itemForm.base_price)));
                        if (this.itemForm.description.trim() !== '') {
                            fd.append('description', this.itemForm.description.trim());
                        }
                        if (this.quickImageFile) {
                            fd.append('image', this.quickImageFile);
                        }

                        await window.axios.post(@js(route('restaurant.menu-items.store')), fd, { headers });
                        this.itemForm = {
                            menu_category_id: this.categories.length > 0 ? String(this.categories[0].id) : '',
                            name: '',
                            base_price: '',
                            description: '',
                        };
                        this.clearQuickImage();
                        this.notify('success', 'Menu item submitted for admin moderation.');
                        await this.load();
                    } catch (err) {
                        const fieldErrors = err?.response?.data?.errors || {};
                        if (fieldErrors.image?.[0]) {
                            this.quickImageError = fieldErrors.image[0];
                        }
                        this.error = err?.response?.data?.message || 'Could not create menu item.';
                    } finally {
                        this.savingItem = false;
                    }
                },

                async toggleAvailability(item) {
                    this.busyId = item.id;
                    this.error = '';
                    try {
                        const url = updateTemplate.replace('__ID__', encodeURIComponent(item.id));
                        await window.axios.patch(url, { is_available: !item.is_available }, { headers });
                        this.notify('success', item.is_available ? 'Marked item unavailable.' : 'Marked item available.');
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not update availability.';
                    } finally {
                        this.busyId = null;
                    }
                },

                async resubmitItem(item) {
                    this.busyId = item.id;
                    this.error = '';
                    try {
                        const url = resubmitTemplate.replace('__ID__', encodeURIComponent(item.id));
                        await window.axios.post(url, {}, { headers });
                        this.notify('success', 'Menu item resubmitted for moderation.');
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not resubmit item.';
                    } finally {
                        this.busyId = null;
                    }
                },

                openDeleteModal(item) {
                    this.itemToDelete = item;
                    this.deleteModalOpen = true;
                },

                closeDeleteModal() {
                    if (this.deleting) return;
                    this.deleteModalOpen = false;
                    this.itemToDelete = null;
                },

                async confirmDelete() {
                    if (!this.itemToDelete) return;
                    this.deleting = true;
                    this.error = '';
                    try {
                        const url = deleteTemplate.replace('__ID__', encodeURIComponent(this.itemToDelete.id));
                        await window.axios.delete(url, { headers });
                        this.deleteModalOpen = false;
                        this.itemToDelete = null;
                        this.notify('success', 'Menu item deleted.');
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not delete item.';
                    } finally {
                        this.deleting = false;
                    }
                },

                get statusTabs() {
                    const counts = { all: this.items.length, approved: 0, pending: 0, rejected: 0, suspended: 0 };
                    for (const item of this.items) {
                        const st = (item.moderation_status || '').toLowerCase();
                        if (st in counts) counts[st]++;
                    }
                    return [
                        { value: 'all', label: 'All', count: counts.all },
                        { value: 'approved', label: 'Approved', count: counts.approved },
                        { value: 'pending', label: 'Pending', count: counts.pending },
                        ...(counts.rejected > 0 ? [{ value: 'rejected', label: 'Rejected', count: counts.rejected }] : []),
                        ...(counts.suspended > 0 ? [{ value: 'suspended', label: 'Suspended', count: counts.suspended }] : []),
                    ];
                },

                get filteredItems() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.items.filter((item) => {
                        if (this.categoryFilter !== 'all' && String(item.menu_category_id) !== String(this.categoryFilter)) {
                            return false;
                        }
                        if (this.statusFilter !== 'all' && String(item.moderation_status).toLowerCase() !== this.statusFilter) {
                            return false;
                        }
                        if (q !== '') {
                            const hay = `${item.name || ''} ${item.description || ''} ${item.category?.name || ''}`.toLowerCase();
                            return hay.includes(q);
                        }
                        return true;
                    });
                },

                resolveImageUrl(item) {
                    if (item?.image_url) return item.image_url;
                    if (!item?.image) return null;
                    const trimmed = String(item.image).trim();
                    if (!trimmed) return null;
                    if (/^(https?:\/\/|data:|\/)/i.test(trimmed)) return trimmed;
                    return '/storage/' + trimmed.replace(/^\/+/, '');
                },

                showUrl(id) {
                    return showTemplate.replace('__ID__', encodeURIComponent(id));
                },

                editUrl(id) {
                    return editTemplate.replace('__ID__', encodeURIComponent(id));
                },

                moderationBadgeClasses(status) {
                    const s = String(status || '').toLowerCase();
                    if (s === 'approved') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (s === 'pending') return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                    if (s === 'rejected' || s === 'suspended') return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]';
                },

                formatFileSize(bytes) {
                    if (!bytes) return '0 KB';
                    if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
                    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
                },

                notify(type, message) {
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toast = { show: true, type, message };
                    this.toastTimer = setTimeout(() => {
                        this.toast.show = false;
                    }, 4500);
                },
            };
        };
    </script>
</x-restaurant-layout>
