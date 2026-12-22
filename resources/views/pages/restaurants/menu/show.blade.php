@php
    $menuIndexUrl = route('restaurant.pages.menu.index');
    $menuEditUrl = route('restaurant.pages.menu.edit', $menuItem);
    $imageUrl = $menuItem->image_url;
@endphp

<x-restaurant-layout title="{{ $menuItem->name }} — Menu Item" active-nav="menu">
    <div x-data="huhuRestaurantMenuShow()" class="max-w-4xl mx-auto space-y-6">
        <x-restaurant-toast model="toast" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $menuIndexUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                <span>Back to Menu Management</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    x-show="['rejected', 'suspended'].includes(moderationStatus)"
                    x-cloak
                    type="button"
                    :disabled="busy"
                    @click="resubmit()"
                    class="rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] disabled:opacity-50 text-[#171717] font-bold text-xs px-4 py-2.5"
                    x-text="busy ? 'Resubmitting...' : 'Resubmit for Approval'"
                ></button>
                <a href="{{ $menuEditUrl }}" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs px-4 py-2.5">
                    Edit Item
                </a>
                <button type="button" @click="deleteOpen = true" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 hover:bg-[#FF665F] hover:text-white text-[#D9382F] font-bold text-xs px-4 py-2.5 transition-colors">
                    Delete
                </button>
            </div>
        </div>

        {{-- Main Dish Summary Card --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row gap-6">
                @if ($imageUrl)
                    <button
                        type="button"
                        @click="openLightbox(@js($imageUrl), @js($menuItem->name))"
                        class="group relative w-full sm:w-44 h-44 rounded-2xl overflow-hidden border border-[#ECE8DE] shrink-0 bg-[#FFFDF8] cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
                        aria-label="View full dish photo"
                        title="Click to view photo"
                    >
                        <img src="{{ $imageUrl }}" alt="{{ $menuItem->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-150" />
                        <span class="pointer-events-none absolute inset-0 bg-[#171717]/0 group-hover:bg-[#171717]/25 flex items-center justify-center transition-colors">
                            <span class="rounded-full bg-[#171717]/80 text-white text-[11px] font-bold px-3 py-1 opacity-0 group-hover:opacity-100 transition-opacity">View Photo</span>
                        </span>
                    </button>
                @else
                    <div class="w-full sm:w-44 h-44 rounded-2xl bg-[#FFFDF8] border border-dashed border-[#DFD9CC] flex flex-col items-center justify-center text-center p-4 shrink-0">
                        <svg class="w-8 h-8 text-[#999999]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/>
                        </svg>
                        <span class="mt-2 text-xs font-bold text-[#777777]">No Dish Photo</span>
                        <a href="{{ $menuEditUrl }}" class="mt-1 text-[11px] font-extrabold text-[#171717] underline">Upload Photo</a>
                    </div>
                @endif

                <div class="flex-1 min-w-0 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-restaurant-status-badge :status="$menuItem->moderation_status" />
                        <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-0.5 text-xs font-bold text-[#171717]">
                            {{ $menuItem->category?->name ?? 'Uncategorized' }}
                        </span>
                        <span class="rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $menuItem->is_available ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]' }}">
                            {{ $menuItem->is_available ? 'Available' : 'Unavailable' }}
                        </span>
                        @if ($menuItem->is_featured)
                            <span class="rounded-full bg-[#FFD900] text-[#171717] px-2.5 py-0.5 text-xs font-extrabold">Featured</span>
                        @endif
                    </div>

                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">{{ $menuItem->name }}</h1>
                    <p class="text-sm text-[#777777] leading-relaxed">{{ $menuItem->description ?: 'No description provided.' }}</p>

                    <div class="flex flex-wrap items-center gap-6 pt-2 text-sm">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Base Price</div>
                            <div class="font-display font-bold text-xl text-[#171717]">{{ number_format((float) $menuItem->base_price, 0) }} MMK</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Prep Time</div>
                            <div class="font-bold text-[#171717]">{{ $menuItem->preparation_time ? $menuItem->preparation_time.' min' : 'Default branch time' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($menuItem->moderation_reason)
                <div class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717]">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#D9382F]">Moderation Note</div>
                    <p class="mt-1">{{ $menuItem->moderation_reason }}</p>
                </div>
            @endif
        </section>

        {{-- Variants & Add-on Groups --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-[#171717]">Variants ({{ $menuItem->variants->count() }})</h2>
                @if ($menuItem->variants->isEmpty())
                    <p class="text-sm text-[#777777]">No variants configured. Customers order using the base price.</p>
                @else
                    <ul class="space-y-2">
                        @foreach ($menuItem->variants as $variant)
                            <li class="flex items-center justify-between rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-3 text-sm">
                                <div>
                                    <span class="font-bold text-[#171717]">{{ $variant->name }}</span>
                                    <span class="ml-2 text-xs font-semibold {{ $variant->is_available ? 'text-emerald-700' : 'text-[#777777]' }}">
                                        {{ $variant->is_available ? 'Available' : 'Unavailable' }}
                                    </span>
                                </div>
                                <span class="font-display font-bold text-[#171717]">{{ number_format((float) $variant->price, 0) }} MMK</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Attached Add-on Groups ({{ $addonGroups->count() }})</h2>
                    <button type="button" @click="openAttachModal()" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-3 py-1.5">
                        Attach Group
                    </button>
                </div>

                @if ($addonGroups->isEmpty())
                    <p class="text-sm text-[#777777]">No add-on groups attached to this dish.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($addonGroups as $group)
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-sm text-[#171717]">{{ $group->name }}</span>
                                    <span class="text-[11px] font-semibold text-[#777777]">Min {{ $group->min_selections }} / Max {{ $group->max_selections }}</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($group->addons as $addon)
                                        <span class="rounded-full bg-white border border-[#ECE8DE] px-2.5 py-0.5 text-[11px] font-semibold text-[#171717]">
                                            {{ $addon->name }} (+{{ number_format((float) $addon->price, 0) }} MMK)
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Attach Add-on Group Modal --}}
        <x-restaurant-modal
            show="attachOpen"
            title="Attach Add-on Group"
            description="Attaching an add-on group to an approved dish resets its moderation status to pending."
            max-width="md"
        >
            <div class="space-y-4">
                <div x-show="attachError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="attachError"></div>
                <div>
                    <label for="show-attach-group" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Select Add-on Group</label>
                    <select id="show-attach-group" x-model="selectedGroupId" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm">
                        <option value="">Choose add-on group...</option>
                        <template x-for="g in availableGroups" :key="g.id">
                            <option :value="g.id" x-text="g.name"></option>
                        </template>
                    </select>
                </div>
            </div>
            <x-slot:footer>
                <button type="button" @click="attachOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="attaching || !selectedGroupId" @click="attachGroup()" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="attaching ? 'Attaching...' : 'Attach'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- Delete Modal --}}
        <x-restaurant-modal show="deleteOpen" title="Delete Menu Item" description="This cannot be undone." max-width="md">
            <p class="text-sm text-[#171717]">Permanently delete <strong>{{ $menuItem->name }}</strong>?</p>
            <x-slot:footer>
                <button type="button" @click="deleteOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="deleting" @click="deleteItem()" class="rounded-2xl bg-[#FF665F] disabled:opacity-50 text-white font-bold text-sm px-5 py-2.5" x-text="deleting ? 'Deleting...' : 'Delete Item'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- Photo Preview Lightbox --}}
        <x-restaurant-image-lightbox show="lightboxOpen" src="lightboxSrc" title="lightboxTitle" />
    </div>

    <script>
        window.huhuRestaurantMenuShow = function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken };
            const itemId = @js($menuItem->id);

            return {
                moderationStatus: @js($menuItem->moderation_status),
                busy: false,
                deleteOpen: false,
                deleting: false,
                attachOpen: false,
                availableGroups: [],
                selectedGroupId: '',
                attaching: false,
                attachError: '',
                toast: { show: false, type: 'success', message: '' },

                lightboxOpen: false,
                lightboxSrc: '',
                lightboxTitle: '',

                openLightbox(src, title) {
                    if (!src) return;
                    this.lightboxSrc = src;
                    this.lightboxTitle = title || 'Dish Photo';
                    this.lightboxOpen = true;
                },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                async resubmit() {
                    this.busy = true;
                    try {
                        await window.axios.post(`/restaurant/menu-items/${itemId}/resubmit`, {}, { headers });
                        window.location.reload();
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not resubmit item.');
                    } finally {
                        this.busy = false;
                    }
                },

                async openAttachModal() {
                    this.attachError = '';
                    this.attachOpen = true;
                    try {
                        const res = await window.axios.get(@js(route('restaurant.addon-groups.index')), { headers });
                        this.availableGroups = res.data?.data || [];
                    } catch (err) {
                        this.attachError = err?.response?.data?.message || 'Unable to load add-on groups.';
                    }
                },

                async attachGroup() {
                    this.attaching = true;
                    this.attachError = '';
                    try {
                        await window.axios.post(`/restaurant/menu-items/${itemId}/addon-groups/${this.selectedGroupId}`, {}, { headers });
                        window.location.reload();
                    } catch (err) {
                        this.attachError = err?.response?.data?.message || 'Could not attach add-on group.';
                    } finally {
                        this.attaching = false;
                    }
                },

                async deleteItem() {
                    this.deleting = true;
                    try {
                        await window.axios.delete(`/restaurant/menu-items/${itemId}`, { headers });
                        window.location.href = @js($menuIndexUrl);
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not delete item.');
                        this.deleting = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
