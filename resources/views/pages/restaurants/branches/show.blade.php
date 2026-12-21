@php
    $branchesIndexUrl = route('restaurant.pages.branches.index');
    $branchEditUrl = route('restaurant.pages.branches.edit', $branch);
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
@endphp

<x-restaurant-layout title="{{ $branch->name }} — Branch Details" active-nav="branches">
    <div x-data="huhuRestaurantBranchShow()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $branchesIndexUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                <span>Back to Branches</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="statusModalOpen = true" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] font-bold text-xs px-4 py-2.5">
                    Change Status
                </button>
                <a href="{{ $branchEditUrl }}" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs px-4 py-2.5">
                    Manage Hours &amp; Menu
                </a>
            </div>
        </div>

        {{-- Branch Overview Card --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center gap-2">
                <x-restaurant-status-badge :status="$branch->approval_status" />
                <x-restaurant-status-badge :status="$branch->operating_status" />
                @if ($branch->is_main)
                    <span class="rounded-full bg-[#171717] text-[#FFD900] text-[10px] font-bold px-2.5 py-0.5 uppercase">Main Branch</span>
                @endif
            </div>

            <div>
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">{{ $branch->name }}</h1>
                <p class="mt-1 text-sm text-[#777777]">{{ $branch->address }}</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-3 border-t border-[#ECE8DE] text-sm">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Phone</div>
                    <div class="mt-0.5 font-bold text-[#171717]">{{ $branch->phone }}</div>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">City / Township</div>
                    <div class="mt-0.5 font-bold text-[#171717]">{{ collect([$branch->township, $branch->city])->filter()->join(', ') ?: 'Not set' }}</div>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Delivery Radius</div>
                    <div class="mt-0.5 font-bold text-[#171717]">{{ number_format((float) $branch->delivery_radius_km, 2) }} km</div>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Min Order / Prep</div>
                    <div class="mt-0.5 font-bold text-[#171717]">{{ number_format((float) $branch->minimum_order_amount, 0) }} MMK / {{ $branch->average_preparation_time }} min</div>
                </div>
            </div>
        </section>

        {{-- Weekly Hours & Menu Overrides --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <section class="lg:col-span-5 rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Weekly Opening Hours</h2>
                    <a href="{{ $branchEditUrl }}#hours" class="text-xs font-bold text-[#171717] underline decoration-[#FFD900] decoration-2">Edit</a>
                </div>

                @if ($branch->hours->isEmpty())
                    <p class="text-sm text-[#777777]">No operating hours configured yet.</p>
                @else
                    <ul class="space-y-2 text-xs sm:text-sm">
                        @foreach ($dayNames as $idx => $dayName)
                            @php $row = $hoursByDay->get($idx); @endphp
                            <li class="flex items-center justify-between rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5">
                                <span class="font-bold text-[#171717]">{{ $dayName }}</span>
                                @if (! $row)
                                    <span class="text-[#777777]">Not set</span>
                                @elseif ($row->is_closed)
                                    <span class="font-semibold text-[#D9382F]">Closed</span>
                                @else
                                    <span class="font-semibold text-[#171717]">
                                        {{ substr((string) $row->opening_time, 0, 5) }} - {{ substr((string) $row->closing_time, 0, 5) }}
                                        @if ($row->ends_next_day) <span class="text-[11px] text-[#777777]">(+1 day)</span> @endif
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="lg:col-span-7 rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Branch Menu Overrides</h2>
                        <p class="text-xs text-[#777777]">Override availability or price for specific dishes at this branch.</p>
                    </div>
                    <button type="button" @click="openOverrideModal()" class="rounded-xl bg-[#171717] text-[#FFD900] text-xs font-bold px-3.5 py-2">
                        Set Override
                    </button>
                </div>

                @if ($branch->menuOverrides->isEmpty())
                    <p class="text-sm text-[#777777]">No branch-specific menu overrides set. All approved dishes use their default availability and base price.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs sm:text-sm">
                            <thead>
                                <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-[#777777]">
                                    <th class="py-2.5 pr-3">Dish</th>
                                    <th class="py-2.5 px-3">Branch Status</th>
                                    <th class="py-2.5 pl-3 text-right">Price Override</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                @foreach ($branch->menuOverrides as $ov)
                                    <tr>
                                        <td class="py-3 pr-3 font-bold text-[#171717]">{{ $ov->menuItem?->name ?? 'Menu Item #'.$ov->menu_item_id }}</td>
                                        <td class="py-3 px-3">
                                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $ov->is_available ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]' }}">
                                                {{ $ov->is_available ? 'Available' : 'Unavailable' }}
                                            </span>
                                        </td>
                                        <td class="py-3 pl-3 text-right font-display font-bold text-[#171717]">
                                            {{ $ov->price_override !== null ? number_format((float) $ov->price_override, 0).' MMK' : 'Default' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- Status Modal --}}
        <x-restaurant-modal show="statusModalOpen" title="Change Operating Status" max-width="md">
            <div class="space-y-3">
                <div x-show="statusError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="statusError"></div>
                <select x-model="operatingStatus" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm">
                    <option value="online">Online</option>
                    <option value="busy">Busy</option>
                    <option value="offline">Offline</option>
                </select>
            </div>
            <x-slot:footer>
                <button type="button" @click="statusModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="savingStatus" @click="saveStatus()" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="savingStatus ? 'Saving...' : 'Update Status'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- Menu Override Modal --}}
        <x-restaurant-modal show="overrideModalOpen" title="Branch Menu Item Override" description="Control dish availability or custom pricing for this branch only." max-width="md">
            <form id="show-override-form" @submit.prevent="saveOverride()" class="space-y-4">
                <div x-show="overrideError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="overrideError"></div>
                <div>
                    <label for="ov-item" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Menu Item *</label>
                    <select id="ov-item" required x-model="overrideForm.menu_item_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm">
                        <option value="">Choose menu item...</option>
                        <template x-for="item in menuItems" :key="item.id">
                            <option :value="item.id" x-text="item.name + ' (Base: ' + item.base_price + ' MMK)'"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label for="ov-price" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Price Override (MMK, Optional)</label>
                    <input id="ov-price" type="number" min="0" step="any" x-model="overrideForm.price_override" placeholder="Leave blank for default base price" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm" />
                </div>
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="overrideForm.is_available" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717]" />
                    <span class="text-sm font-semibold text-[#171717]">Available at this branch</span>
                </label>
            </form>
            <x-slot:footer>
                <button type="button" @click="overrideModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="submit" form="show-override-form" :disabled="savingOverride" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="savingOverride ? 'Saving...' : 'Save Override'"></button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantBranchShow = function () {
            const headers = { Accept: 'application/json' };
            const branchId = @js($branch->id);

            return {
                statusModalOpen: false,
                operatingStatus: @js($branch->operating_status),
                savingStatus: false,
                statusError: '',

                overrideModalOpen: false,
                menuItems: [],
                overrideForm: { menu_item_id: '', is_available: true, price_override: '' },
                savingOverride: false,
                overrideError: '',

                toast: { show: false, type: 'success', message: '' },

                async saveStatus() {
                    this.savingStatus = true;
                    this.statusError = '';
                    try {
                        await window.axios.patch(`/restaurant/branches/${branchId}/status`, { operating_status: this.operatingStatus }, { headers });
                        window.location.reload();
                    } catch (err) {
                        this.statusError = err?.response?.data?.message || 'Could not update branch status.';
                    } finally {
                        this.savingStatus = false;
                    }
                },

                async openOverrideModal() {
                    this.overrideError = '';
                    this.overrideModalOpen = true;
                    if (this.menuItems.length === 0) {
                        try {
                            const res = await window.axios.get(@js(route('restaurant.menu-items.index')), { headers });
                            this.menuItems = res.data?.data || [];
                        } catch (e) {}
                    }
                },

                async saveOverride() {
                    if (!this.overrideForm.menu_item_id) return;
                    this.savingOverride = true;
                    this.overrideError = '';
                    try {
                        await window.axios.put(`/restaurant/branches/${branchId}/menu-items/${this.overrideForm.menu_item_id}`, {
                            is_available: Boolean(this.overrideForm.is_available),
                            price_override: this.overrideForm.price_override !== '' ? Number(this.overrideForm.price_override) : null,
                        }, { headers });
                        window.location.reload();
                    } catch (err) {
                        this.overrideError = err?.response?.data?.message || 'Could not save override.';
                    } finally {
                        this.savingOverride = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
