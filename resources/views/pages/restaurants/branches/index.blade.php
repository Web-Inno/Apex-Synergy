<x-restaurant-layout title="Branches — HuHu Partner" active-nav="branches">
    <div x-data="huhuRestaurantBranches()" @keydown.escape.window="closeAlertModal()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                        Kitchen Locations
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">My Branches</h1>
                    <p class="mt-1.5 text-sm text-white/75">
                        Manage kitchen locations and operating status.
                        <span class="ml-1 inline-flex items-center rounded-full bg-[#FFD900]/15 border border-[#FFD900]/30 px-2.5 py-0.5 text-xs font-bold text-[#FFD900]" x-text="'Branch quota: ' + items.length + ' / ' + (meta.max_branches ?? 0)"></span>
                    </p>
                </div>
                <a
                    x-show="meta.can_create_branch"
                    x-cloak
                    href="{{ route('restaurant.branches.create') }}"
                    class="self-start sm:self-center inline-flex items-center gap-2 rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all"
                >
                    + Add Branch
                </a>
            </div>
        </header>

        <div x-show="!loading && !meta.can_create_branch" x-cloak class="rounded-[24px] bg-gradient-to-r from-[#FFFBE6] to-[#FFFDF4] border border-[#FFD900] p-4 sm:p-5 text-xs sm:text-sm font-medium text-[#171717] shadow-[0_4px_0_rgba(255,217,0,0.28),0_10px_22px_rgba(23,23,23,0.04)]">
            Branch creation is disabled until your restaurant is approved and has an active subscription with remaining branch quota.
        </div>

        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#D9382F]" x-text="loadError"></div>
        <div x-show="loading" class="h-44 rounded-[28px] bg-white border border-[#ECE8DE] animate-pulse"></div>

        <div x-show="!loading && items.length === 0" x-cloak>
            <x-restaurant-empty-state
                title="No branches created yet"
                description="Once your store has an active subscription with branch quota, you can add your kitchen locations here."
            />
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-for="branch in items" :key="branch.id">
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-0.5 transition-all space-y-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-display font-bold text-lg text-[#171717]" x-text="branch.name"></h2>
                            <p class="text-xs text-[#777777]" x-text="branch.address"></p>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase border"
                                :class="branch.approval_status === 'approved'
                                    ? 'bg-[#FFFBE6] border-[#FFD900] text-[#171717]'
                                    : (branch.approval_status === 'rejected' || branch.approval_status === 'suspended'
                                        ? 'bg-[#FFF2F1] border-[#FF665F]/40 text-[#D9382F]'
                                        : 'bg-[#F5F3EE] border-[#DFDCD2] text-[#666666]')"
                                x-text="branch.approval_status"
                            ></span>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase"
                                :class="branch.operating_status === 'online'
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : (branch.operating_status === 'busy' ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-gray-700')"
                                x-text="branch.operating_status"
                            ></span>
                        </div>
                    </div>

                    <div class="text-xs text-[#777777] flex flex-wrap gap-3">
                        <span x-text="'Radius: ' + branch.delivery_radius_km + ' km'"></span>
                        <span x-text="'Min order: ' + Number(branch.minimum_order_amount || 0).toLocaleString() + ' MMK'"></span>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" @click="setStatus(branch, 'online')" :disabled="busyId === branch.id || branch.operating_status === 'online'" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 text-xs font-bold transition-colors disabled:opacity-40">Go Online</button>
                        <button type="button" @click="setStatus(branch, 'busy')" :disabled="busyId === branch.id || branch.operating_status === 'busy'" class="rounded-xl bg-[#FFD900] hover:bg-[#F5CE00] text-[#171717] px-3 py-1.5 text-xs font-bold transition-colors disabled:opacity-40">Busy</button>
                        <button type="button" @click="setStatus(branch, 'offline')" :disabled="busyId === branch.id || branch.operating_status === 'offline'" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] px-3 py-1.5 text-xs font-bold transition-colors disabled:opacity-40">Offline</button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Floating Pop-up Alert Modal (e.g. "This branch must be approved before going online.") --}}
        <div
            x-show="alertModal.open"
            x-cloak
            role="alertdialog"
            aria-modal="true"
            aria-label="Branch status notice"
            class="fixed inset-0 !mt-0 z-[1100] flex items-center justify-center p-4"
        >
            <div
                x-show="alertModal.open"
                x-transition.opacity.duration.150ms
                @click="closeAlertModal()"
                class="fixed inset-0 bg-[#171717]/70 backdrop-blur-sm"
                aria-hidden="true"
            ></div>

            <div
                x-show="alertModal.open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                @click.stop
                class="relative z-10 w-full max-w-sm rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 text-center shadow-2xl space-y-4"
            >
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 text-[#D9382F] inline-flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>

                <div class="space-y-1.5">
                    <h2 class="font-display font-bold text-xl text-[#171717]" x-text="alertModal.title"></h2>
                    <p class="text-xs sm:text-sm text-[#555555] leading-relaxed" x-text="alertModal.message"></p>
                </div>

                <div class="pt-1">
                    <button
                        type="button"
                        @click="closeAlertModal()"
                        class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-xs sm:text-sm py-3 px-5 transition-colors"
                    >
                        OK, Got It
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.huhuRestaurantBranches = function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken };

            return {
                loading: true,
                busyId: null,
                loadError: '',
                items: [],
                meta: {},
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,
                alertModal: {
                    open: false,
                    title: 'Action Not Allowed',
                    message: '',
                },

                init() { this.load(); },

                openAlertModal(title, message) {
                    this.alertModal = {
                        open: true,
                        title: title || 'Action Not Allowed',
                        message: message || 'Unable to update branch status.',
                    };
                },

                closeAlertModal() {
                    this.alertModal.open = false;
                },

                notify(type, message) {
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toast = { show: true, type, message };
                    this.toastTimer = setTimeout(() => {
                        this.toast.show = false;
                    }, 3500);
                },

                async load() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const res = await window.axios.get(@js(route('restaurant.branches.index')), { headers });
                        this.items = res.data?.data || [];
                        this.meta = res.data?.meta || {};
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load branches.';
                    } finally {
                        this.loading = false;
                    }
                },

                async setStatus(branch, status) {
                    this.busyId = branch.id;
                    try {
                        await window.axios.patch(
                            `/restaurant/branches/${encodeURIComponent(branch.id)}/status`,
                            { operating_status: status },
                            { headers }
                        );
                        this.notify('success', `${branch.name} is now ${status}.`);
                        await this.load();
                    } catch (err) {
                        const message = err?.response?.data?.message || 'Could not update branch status.';
                        this.openAlertModal('Cannot Update Branch Status', message);
                    } finally {
                        this.busyId = null;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
