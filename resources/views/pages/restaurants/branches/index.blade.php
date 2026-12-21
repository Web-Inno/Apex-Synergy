@php
    $branchCreateUrl = route('restaurant.pages.branches.create');
    $branchShowTemplate = route('restaurant.pages.branches.show', ['branch' => '__ID__']);
    $branchEditTemplate = route('restaurant.pages.branches.edit', ['branch' => '__ID__']);
    $subscriptionsUrl = route('restaurant.pages.subscriptions.index');
@endphp

<x-restaurant-layout title="Branches & Hours — HuHu Partner" active-nav="branches">
    <div x-data="huhuRestaurantBranchesIndex()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Locations &amp; Operations
                </span>
                <h1 class="font-display font-bold text-3xl text-[#171717] tracking-tight">Restaurant Branches</h1>
                <p class="mt-1 text-sm text-[#777777]">Control branch operating status, weekly hours, and per-branch menu availability.</p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <a
                    href="{{ $branchCreateUrl }}"
                    class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-3 shadow-huhu-btn transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    <span>Add Branch</span>
                </a>
            </div>
        </div>

        {{-- Quota Card --}}
        <section x-show="!loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Subscription Branch Quota</div>
                <div class="text-sm font-bold text-[#171717]">
                    <span x-text="branches.length + ' branch(es) created'"></span>
                    <span class="text-[#777777] font-semibold" x-text="' / Max allowed: ' + maxBranches"></span>
                </div>
                <p x-show="!canCreateBranch" class="text-xs text-[#D9382F] font-semibold">
                    Branch limit reached or no active subscription found.
                </p>
            </div>

            <a x-show="!canCreateBranch" href="{{ $subscriptionsUrl }}" class="shrink-0 rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-4 py-2">
                View Subscription Plans
            </a>
        </section>

        {{-- Load Error --}}
        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717] flex items-center justify-between gap-3">
            <span x-text="loadError"></span>
            <button type="button" @click="loadBranches()" class="text-xs font-bold underline">Retry</button>
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="grid grid-cols-1 md:grid-cols-2 gap-5 animate-pulse">
            <div class="h-52 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
            <div class="h-52 rounded-[26px] bg-white border border-[#ECE8DE]"></div>
        </div>

        {{-- Empty --}}
        <div x-show="!loading && !loadError && branches.length === 0" x-cloak>
            <x-restaurant-empty-state
                title="No branches added yet"
                description="Add your primary kitchen branch with delivery coordinates to start accepting customer orders."
            >
                <x-slot:actions>
                    <a href="{{ $branchCreateUrl }}" class="rounded-2xl bg-[#171717] text-[#FFD900] font-bold text-sm px-5 py-2.5">
                        Create Your First Branch
                    </a>
                </x-slot:actions>
            </x-restaurant-empty-state>
        </div>

        {{-- Branch Grid --}}
        <div x-show="!loading && branches.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <template x-for="branch in branches" :key="branch.id">
                <article class="rounded-[26px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm flex flex-col justify-between gap-5 transition-all">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="badgeClass(branch.approval_status)">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="dotClass(branch.approval_status)" aria-hidden="true"></span>
                                    <span x-text="branch.approval_status"></span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="badgeClass(branch.operating_status)">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="dotClass(branch.operating_status)" aria-hidden="true"></span>
                                    <span x-text="branch.operating_status"></span>
                                </span>
                                <span x-show="branch.is_main" class="rounded-full bg-[#171717] text-[#FFD900] text-[10px] font-bold px-2.5 py-0.5 uppercase">Main</span>
                            </div>
                        </div>

                        <div>
                            <h2 class="font-display font-bold text-xl text-[#171717]" x-text="branch.name"></h2>
                            <p class="text-sm text-[#777777] mt-1 leading-relaxed" x-text="branch.address"></p>
                            <p class="text-xs font-semibold text-[#777777] mt-1" x-text="[branch.township, branch.city, branch.phone].filter(Boolean).join(' / ')"></p>
                        </div>

                        <div class="grid grid-cols-3 gap-2 pt-2 text-xs">
                            <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-2.5">
                                <div class="text-[10px] font-bold uppercase text-[#777777]">Radius</div>
                                <div class="font-bold text-[#171717] mt-0.5" x-text="Number(branch.delivery_radius_km || 0) + ' km'"></div>
                            </div>
                            <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-2.5">
                                <div class="text-[10px] font-bold uppercase text-[#777777]">Min Order</div>
                                <div class="font-bold text-[#171717] mt-0.5" x-text="formatMoney(branch.minimum_order_amount)"></div>
                            </div>
                            <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-2.5">
                                <div class="text-[10px] font-bold uppercase text-[#777777]">Prep Time</div>
                                <div class="font-bold text-[#171717] mt-0.5" x-text="(branch.average_preparation_time || 20) + ' min'"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#ECE8DE] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="openStatusModal(branch)" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-3.5 py-2 transition-colors">
                                Change Status
                            </button>
                            <button type="button" @click="openHoursModal(branch)" class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3.5 py-2 transition-colors">
                                Weekly Hours
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <a :href="showUrl(branch.id)" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3.5 py-2">
                                Details
                            </a>
                            <a :href="editUrl(branch.id)" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] text-xs font-bold px-3.5 py-2">
                                Manage
                            </a>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        {{-- =========================================================
             MODAL: CHANGE OPERATING STATUS
        ========================================================== --}}
        <x-restaurant-modal
            show="statusModalOpen"
            title="Change Branch Operating Status"
            description="Only admin-approved branches can switch to online or busy."
            max-width="md"
        >
            <div class="space-y-4">
                <div x-show="statusError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="statusError"></div>

                <div class="text-sm font-bold text-[#171717]" x-text="selectedBranch?.name"></div>

                <div x-show="selectedBranch && selectedBranch.approval_status !== 'approved'" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3.5 text-xs text-[#171717]">
                    This branch is currently <strong class="capitalize" x-text="selectedBranch?.approval_status"></strong> and must be approved by an admin before going online or busy.
                </div>

                <div class="space-y-2">
                    <template x-for="opt in statusOptions" :key="opt.value">
                        <label
                            :class="selectedStatus === opt.value ? 'border-[#171717] bg-[#FFFBE6]' : 'border-[#ECE8DE] bg-[#FFFDF8] hover:border-[#FFD900]'"
                            class="flex items-start gap-3 rounded-2xl border p-3.5 cursor-pointer transition-all"
                        >
                            <input type="radio" name="operating_status" :value="opt.value" x-model="selectedStatus" class="mt-0.5 text-[#171717] focus:ring-[#FFD900]" />
                            <div>
                                <div class="text-sm font-bold text-[#171717]" x-text="opt.label"></div>
                                <div class="text-xs text-[#777777]" x-text="opt.desc"></div>
                            </div>
                        </label>
                    </template>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="statusModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="savingStatus" @click="saveStatus()" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="savingStatus ? 'Updating...' : 'Save Status'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- =========================================================
             MODAL: EDIT WEEKLY OPERATING HOURS
        ========================================================== --}}
        <x-restaurant-modal
            show="hoursModalOpen"
            title="Edit Weekly Operating Hours"
            description="Configure opening and closing hours (HH:MM) for all 7 days of the week."
            max-width="2xl"
        >
            <div class="space-y-3">
                <div x-show="hoursError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="hoursError"></div>

                <div class="text-sm font-bold text-[#171717]" x-text="selectedBranch?.name"></div>

                <div class="space-y-2">
                    <template x-for="row in hoursForm" :key="row.day_of_week">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center text-xs">
                            <div class="sm:col-span-3 font-bold text-sm text-[#171717]" x-text="dayNames[row.day_of_week]"></div>
                            <div class="sm:col-span-3">
                                <input type="time" x-model="row.opening_time" :disabled="row.is_closed" class="w-full rounded-xl bg-white border border-[#E6E2D8] px-2.5 py-2 text-xs disabled:opacity-40" />
                            </div>
                            <div class="sm:col-span-3">
                                <input type="time" x-model="row.closing_time" :disabled="row.is_closed" class="w-full rounded-xl bg-white border border-[#E6E2D8] px-2.5 py-2 text-xs disabled:opacity-40" />
                            </div>
                            <div class="sm:col-span-3 flex items-center gap-3">
                                <label class="inline-flex items-center gap-1.5 font-semibold text-[#171717]">
                                    <input type="checkbox" x-model="row.is_closed" class="rounded border-[#CFC9BC] text-[#171717]" />
                                    <span>Closed</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 font-semibold text-[#777777]">
                                    <input type="checkbox" x-model="row.ends_next_day" :disabled="row.is_closed" class="rounded border-[#CFC9BC] text-[#171717]" />
                                    <span>+1d</span>
                                </label>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="hoursModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="savingHours" @click="saveHours()" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="savingHours ? 'Saving...' : 'Save Weekly Hours'"></button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantBranchesIndex = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($branchShowTemplate);
            const editTemplate = @js($branchEditTemplate);
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

            return {
                loading: true,
                loadError: '',
                branches: [],
                canCreateBranch: false,
                maxBranches: 0,

                selectedBranch: null,
                statusModalOpen: false,
                selectedStatus: 'offline',
                savingStatus: false,
                statusError: '',
                statusOptions: [
                    { value: 'online', label: 'Online', desc: 'Visible to customers and actively accepting orders.' },
                    { value: 'busy', label: 'Busy', desc: 'Temporarily paused for heavy kitchen load.' },
                    { value: 'offline', label: 'Offline', desc: 'Closed and hidden from live ordering.' },
                ],

                hoursModalOpen: false,
                dayNames,
                hoursForm: [],
                savingHours: false,
                hoursError: '',

                toast: { show: false, type: 'success', message: '' },

                init() { this.loadBranches(); },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                showUrl(id) { return showTemplate.replace('__ID__', encodeURIComponent(id)); },
                editUrl(id) { return editTemplate.replace('__ID__', encodeURIComponent(id)); },

                formatMoney(amount) {
                    return Number(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK';
                },

                badgeClass(status) {
                    if (['approved', 'online'].includes(status)) return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (['pending', 'busy'].includes(status)) return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                    if (['rejected', 'suspended'].includes(status)) return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]';
                },

                dotClass(status) {
                    if (['approved', 'online'].includes(status)) return 'bg-emerald-500';
                    if (['pending', 'busy'].includes(status)) return 'bg-[#FFC400]';
                    if (['rejected', 'suspended'].includes(status)) return 'bg-[#FF665F]';
                    return 'bg-[#888888]';
                },

                async loadBranches() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const res = await window.axios.get(@js(route('restaurant.branches.index')), { headers });
                        this.branches = res.data?.data || [];
                        this.canCreateBranch = Boolean(res.data?.meta?.can_create_branch);
                        this.maxBranches = Number(res.data?.meta?.max_branches || 0);
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load branches.';
                    } finally {
                        this.loading = false;
                    }
                },

                openStatusModal(branch) {
                    this.selectedBranch = branch;
                    this.selectedStatus = branch.operating_status || 'offline';
                    this.statusError = '';
                    this.statusModalOpen = true;
                },

                async saveStatus() {
                    if (!this.selectedBranch) return;
                    this.savingStatus = true;
                    this.statusError = '';
                    try {
                        const res = await window.axios.patch(`/restaurant/branches/${this.selectedBranch.id}/status`, {
                            operating_status: this.selectedStatus,
                        }, { headers });
                        this.selectedBranch.operating_status = res.data?.data?.operating_status || this.selectedStatus;
                        this.statusModalOpen = false;
                        this.notify('success', 'Branch status updated.');
                    } catch (err) {
                        this.statusError = err?.response?.data?.message || 'Could not update branch status.';
                    } finally {
                        this.savingStatus = false;
                    }
                },

                openHoursModal(branch) {
                    this.selectedBranch = branch;
                    this.hoursError = '';
                    this.hoursForm = dayNames.map((_, day) => ({
                        day_of_week: day,
                        opening_time: '09:00',
                        closing_time: '21:00',
                        is_closed: false,
                        ends_next_day: false,
                    }));
                    this.hoursModalOpen = true;
                },

                async saveHours() {
                    if (!this.selectedBranch) return;
                    this.savingHours = true;
                    this.hoursError = '';
                    try {
                        await window.axios.put(`/restaurant/branches/${this.selectedBranch.id}/hours`, {
                            hours: this.hoursForm.map((h) => ({
                                day_of_week: h.day_of_week,
                                opening_time: h.is_closed ? null : (h.opening_time || null),
                                closing_time: h.is_closed ? null : (h.closing_time || null),
                                is_closed: Boolean(h.is_closed),
                                ends_next_day: Boolean(h.ends_next_day),
                            })),
                        }, { headers });
                        this.hoursModalOpen = false;
                        this.notify('success', 'Weekly operating hours saved.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.hoursError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Could not save operating hours.');
                    } finally {
                        this.savingHours = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
