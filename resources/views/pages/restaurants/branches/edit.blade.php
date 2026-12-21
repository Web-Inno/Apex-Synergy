@php
    $branchShowUrl = route('restaurant.pages.branches.show', $branch);
    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $hoursByDay = $branch->hours->keyBy('day_of_week');
    $initialHours = collect(range(0, 6))->map(function ($day) use ($hoursByDay) {
        $row = $hoursByDay->get($day);
        return [
            'day_of_week' => $day,
            'opening_time' => $row?->opening_time ? substr($row->opening_time, 0, 5) : '09:00',
            'closing_time' => $row?->closing_time ? substr($row->closing_time, 0, 5) : '21:00',
            'is_closed' => (bool) ($row?->is_closed ?? false),
            'ends_next_day' => (bool) ($row?->ends_next_day ?? false),
        ];
    })->values();
    $initialOverrides = $branch->menuOverrides->keyBy('menu_item_id')->map(fn ($o) => [
        'is_available' => (bool) $o->is_available,
        'price_override' => $o->price_override !== null ? (float) $o->price_override : '',
    ]);
@endphp

<x-restaurant-layout title="Manage {{ $branch->name }} — HuHu Partner" active-nav="branches">
    <div x-data="huhuRestaurantBranchEdit()" class="max-w-4xl mx-auto space-y-6">
        <x-restaurant-toast model="toast" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ $branchShowUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    <span>Back to Branch Details</span>
                </a>
                <h1 class="mt-2 font-display font-bold text-3xl text-[#171717] tracking-tight">Manage Branch Operations</h1>
            </div>
            <div class="flex items-center gap-2">
                <x-restaurant-status-badge :status="$branch->approval_status" />
                <x-restaurant-status-badge :status="$branch->operating_status" />
            </div>
        </div>

        {{-- Read-Only Core Branch Info Notice --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="font-display font-bold text-lg text-[#171717]">Core Branch Details (Read-Only)</h2>
                <span class="text-xs font-semibold text-[#777777]">No backend endpoint exists to edit core branch profile details</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs sm:text-sm">
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Branch Name</div>
                    <div class="mt-1 font-bold text-[#171717]">{{ $branch->name }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Contact Phone</div>
                    <div class="mt-1 font-bold text-[#171717]">{{ $branch->phone }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                    <div class="text-[11px] font-bold uppercase text-[#777777]">Coordinates</div>
                    <div class="mt-1 font-mono text-xs text-[#171717]">{{ $branch->latitude }}, {{ $branch->longitude }}</div>
                </div>
            </div>
        </section>

        {{-- 1. Operating Status --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <div>
                <h2 class="font-display font-bold text-lg text-[#171717]">1. Operating Status</h2>
                <p class="text-xs text-[#777777] mt-0.5">Switch between online, busy, or offline. Branches must be admin-approved before going online or busy.</p>
            </div>

            <div x-show="statusError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="statusError"></div>

            <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
                <select x-model="operatingStatus" class="flex-1 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                    <option value="online">Online — Accepting orders</option>
                    <option value="busy">Busy — Temporarily paused</option>
                    <option value="offline">Offline — Closed</option>
                </select>
                <button type="button" :disabled="savingStatus" @click="saveStatus()" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-6 py-3" x-text="savingStatus ? 'Saving...' : 'Update Status'"></button>
            </div>
        </section>

        {{-- 2. Weekly Operating Hours --}}
        <section id="hours" class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <div>
                <h2 class="font-display font-bold text-lg text-[#171717]">2. Weekly Operating Hours</h2>
                <p class="text-xs text-[#777777] mt-0.5">Set daily opening/closing times (24-hour format) or mark closed days.</p>
            </div>

            <div x-show="hoursError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="hoursError"></div>

            <div class="space-y-2.5">
                <template x-for="row in hours" :key="row.day_of_week">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <div class="sm:col-span-3 font-bold text-sm text-[#171717]" x-text="dayNames[row.day_of_week]"></div>
                        <div class="sm:col-span-3">
                            <input type="time" x-model="row.opening_time" :disabled="row.is_closed" class="w-full rounded-xl bg-white border border-[#E6E2D8] px-3 py-2 text-xs disabled:opacity-40" />
                        </div>
                        <div class="sm:col-span-3">
                            <input type="time" x-model="row.closing_time" :disabled="row.is_closed" class="w-full rounded-xl bg-white border border-[#E6E2D8] px-3 py-2 text-xs disabled:opacity-40" />
                        </div>
                        <div class="sm:col-span-3 flex items-center gap-4 text-xs">
                            <label class="inline-flex items-center gap-1.5 font-semibold text-[#171717]">
                                <input type="checkbox" x-model="row.is_closed" class="rounded border-[#CFC9BC] text-[#171717]" />
                                <span>Closed</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 font-semibold text-[#777777]">
                                <input type="checkbox" x-model="row.ends_next_day" :disabled="row.is_closed" class="rounded border-[#CFC9BC] text-[#171717]" />
                                <span>Next Day</span>
                            </label>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex justify-end">
                <button type="button" :disabled="savingHours" @click="saveHours()" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-6 py-3" x-text="savingHours ? 'Saving Hours...' : 'Save Weekly Hours'"></button>
            </div>
        </section>

        {{-- 3. Branch Menu Overrides --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <div>
                <h2 class="font-display font-bold text-lg text-[#171717]">3. Branch Menu Item Overrides</h2>
                <p class="text-xs text-[#777777] mt-0.5">Adjust availability or override price for dishes specifically at this branch.</p>
            </div>

            <div x-show="loadingMenu" class="h-24 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] animate-pulse"></div>

            <div x-show="!loadingMenu && menuItems.length === 0" x-cloak class="text-sm text-[#777777]">No restaurant menu items available yet.</div>

            <div x-show="!loadingMenu && menuItems.length > 0" x-cloak class="space-y-2.5">
                <template x-for="item in menuItems" :key="item.id">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-[#171717]" x-text="item.name"></div>
                            <div class="text-xs text-[#777777]" x-text="'Base: ' + item.base_price + ' MMK / ' + item.moderation_status"></div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <input
                                type="number"
                                min="0"
                                step="any"
                                x-model="overrideDrafts[item.id].price_override"
                                placeholder="Price override"
                                class="w-36 rounded-xl bg-white border border-[#E6E2D8] px-3 py-2 text-xs"
                            />
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#171717]">
                                <input type="checkbox" x-model="overrideDrafts[item.id].is_available" class="rounded border-[#CFC9BC] text-[#171717]" />
                                <span>Available</span>
                            </label>
                            <button
                                type="button"
                                :disabled="savingOverrideId === item.id"
                                @click="saveOverride(item.id)"
                                class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] text-xs font-bold px-3.5 py-2"
                                x-text="savingOverrideId === item.id ? 'Saving...' : 'Save'"
                            ></button>
                        </div>
                    </div>
                </template>
            </div>
        </section>
    </div>

    <script>
        window.huhuRestaurantBranchEdit = function () {
            const headers = { Accept: 'application/json' };
            const branchId = @js($branch->id);
            const existingOverrides = @js($initialOverrides);

            return {
                dayNames: @js($dayNames),
                operatingStatus: @js($branch->operating_status),
                savingStatus: false,
                statusError: '',

                hours: @js($initialHours),
                savingHours: false,
                hoursError: '',

                loadingMenu: true,
                menuItems: [],
                overrideDrafts: {},
                savingOverrideId: null,

                toast: { show: false, type: 'success', message: '' },

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('restaurant.menu-items.index')), { headers });
                        this.menuItems = res.data?.data || [];
                        this.menuItems.forEach((item) => {
                            const existing = existingOverrides[item.id];
                            this.overrideDrafts[item.id] = existing
                                ? { is_available: Boolean(existing.is_available), price_override: existing.price_override }
                                : { is_available: Boolean(item.is_available), price_override: '' };
                        });
                    } catch (e) {
                    } finally {
                        this.loadingMenu = false;
                    }
                },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                async saveStatus() {
                    this.savingStatus = true;
                    this.statusError = '';
                    try {
                        await window.axios.patch(`/restaurant/branches/${branchId}/status`, { operating_status: this.operatingStatus }, { headers });
                        this.notify('success', 'Operating status updated.');
                    } catch (err) {
                        this.statusError = err?.response?.data?.message || 'Could not update status.';
                    } finally {
                        this.savingStatus = false;
                    }
                },

                async saveHours() {
                    this.savingHours = true;
                    this.hoursError = '';
                    try {
                        await window.axios.put(`/restaurant/branches/${branchId}/hours`, {
                            hours: this.hours.map((h) => ({
                                day_of_week: h.day_of_week,
                                opening_time: h.is_closed ? null : (h.opening_time || null),
                                closing_time: h.is_closed ? null : (h.closing_time || null),
                                is_closed: Boolean(h.is_closed),
                                ends_next_day: Boolean(h.ends_next_day),
                            })),
                        }, { headers });
                        this.notify('success', 'Weekly operating hours saved.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.hoursError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Could not save hours.');
                    } finally {
                        this.savingHours = false;
                    }
                },

                async saveOverride(menuItemId) {
                    const draft = this.overrideDrafts[menuItemId];
                    if (!draft) return;
                    this.savingOverrideId = menuItemId;
                    try {
                        await window.axios.put(`/restaurant/branches/${branchId}/menu-items/${menuItemId}`, {
                            is_available: Boolean(draft.is_available),
                            price_override: draft.price_override !== '' ? Number(draft.price_override) : null,
                        }, { headers });
                        this.notify('success', 'Branch menu override saved.');
                    } catch (err) {
                        this.notify('error', err?.response?.data?.message || 'Could not save override.');
                    } finally {
                        this.savingOverrideId = null;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
