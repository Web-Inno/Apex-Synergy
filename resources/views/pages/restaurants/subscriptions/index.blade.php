@php
    $subShowTemplate = route('restaurant.pages.subscriptions.show', ['subscription' => '__ID__']);
@endphp

<x-restaurant-layout title="Subscriptions & Policy — HuHu Partner" active-nav="subscriptions">
    <div x-data="huhuRestaurantSubscriptions()" class="space-y-6">
        <x-restaurant-toast model="toast" />

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-bold text-[#171717] mb-2">
                    Plans, Quotas &amp; Compliance
                </span>
                <h1 class="font-display font-bold text-3xl text-[#171717] tracking-tight">Subscriptions &amp; Content Policy</h1>
                <p class="mt-1 text-sm text-[#777777]">Review active branch and menu quotas, request plans, and maintain Merchant Content Policy compliance.</p>
            </div>
            <button type="button" @click="loadAll()" class="self-start sm:self-auto rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2.5">
                Refresh
            </button>
        </div>

        <div x-show="loadError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm text-[#171717]" x-text="loadError"></div>

        {{-- Active Subscription + Content Policy Cards --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Active Subscription --}}
            <section class="lg:col-span-7 rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-xl text-[#171717]">Current Active Subscription</h2>
                    <span x-show="!loading && activeSubscription" x-cloak class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-0.5 text-xs font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        <span>Active</span>
                    </span>
                </div>

                <div x-show="loading" class="h-28 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] animate-pulse"></div>

                <div x-show="!loading && !activeSubscription" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-sm text-[#171717]">
                    No active subscription is currently in effect. Choose a plan below to submit a subscription request for admin activation.
                </div>

                <div x-show="!loading && activeSubscription" x-cloak class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-display font-bold text-2xl text-[#171717]" x-text="activeSubscription?.plan?.name || 'Active Plan'"></div>
                            <div class="text-xs text-[#777777] mt-0.5" x-text="'Valid: ' + formatDate(activeSubscription?.starts_at) + ' — ' + (activeSubscription?.ends_at ? formatDate(activeSubscription.ends_at) : 'Lifetime')"></div>
                        </div>
                        <a :href="showUrl(activeSubscription?.id)" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3.5 py-2">
                            Snapshot Details
                        </a>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Branch Quota Snapshot</div>
                            <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="activeSubscription?.max_branches_snapshot ?? 0"></div>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Menu Item Quota Snapshot</div>
                            <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="activeSubscription?.max_menu_items_snapshot ?? 0"></div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Merchant Content Policy --}}
            <section class="lg:col-span-5 rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-display font-bold text-xl text-[#171717]">Merchant Content Policy</h2>
                        <span x-show="policyLoaded" x-cloak :class="policyAccepted ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]'" class="rounded-full border px-2.5 py-0.5 text-xs font-bold" x-text="policyAccepted ? 'Accepted' : 'Action Required'"></span>
                    </div>
                    <p class="text-xs sm:text-sm text-[#777777] leading-relaxed">
                        Required before submitting menu items for moderation or publishing dishes to customers.
                    </p>
                    <div x-show="policy?.version" class="text-xs font-semibold text-[#171717]" x-text="'Current Version: ' + policy?.version + (policyAcceptedAt ? ' • Accepted ' + formatDate(policyAcceptedAt) : '')"></div>
                    <div x-show="policyUnavailable" x-cloak class="text-xs font-semibold text-[#777777]">No published Merchant Content Policy is currently available.</div>
                </div>

                <button
                    type="button"
                    :disabled="!policyLoaded"
                    @click="policyModalOpen = true"
                    class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm py-3 px-4 transition-colors"
                    x-text="policyAccepted ? 'View Accepted Policy' : 'Review & Accept Policy'"
                ></button>
            </section>
        </div>

        {{-- Available Plans --}}
        <section class="space-y-4">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Available Subscription Plans</h2>
                <p class="text-xs sm:text-sm text-[#777777]">New subscription requests start with <strong>pending</strong> status until activated by an administrator.</p>
            </div>

            <div x-show="loading" class="grid grid-cols-1 md:grid-cols-3 gap-5 animate-pulse">
                <div class="h-56 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
                <div class="h-56 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
                <div class="h-56 rounded-[24px] bg-white border border-[#ECE8DE]"></div>
            </div>

            <div x-show="!loading && plans.length === 0" x-cloak>
                <x-restaurant-empty-state title="No active subscription plans" description="No subscription plans are currently published by the platform." />
            </div>

            <div x-show="!loading && plans.length > 0" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <template x-for="plan in plans" :key="plan.id">
                    <article class="rounded-[26px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm flex flex-col justify-between gap-5 transition-all">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-display font-bold text-xl text-[#171717]" x-text="plan.name"></h3>
                                <span x-show="plan.is_lifetime" class="rounded-full bg-[#FFD900] text-[#171717] text-[10px] font-extrabold px-2.5 py-0.5 uppercase">Lifetime</span>
                            </div>

                            <div>
                                <span class="font-display font-bold text-3xl text-[#171717]" x-text="formatMoney(plan.price)"></span>
                                <span class="text-xs text-[#777777]" x-text="plan.is_lifetime ? ' / one-time' : (' / ' + (plan.duration_days || 30) + ' days')"></span>
                            </div>

                            <p x-show="plan.description" class="text-xs text-[#777777] leading-relaxed" x-text="plan.description"></p>

                            <ul class="space-y-1.5 text-xs font-semibold text-[#171717] pt-2 border-t border-[#ECE8DE]">
                                <li class="flex justify-between">
                                    <span class="text-[#777777]">Max Branches</span>
                                    <span x-text="plan.max_branches"></span>
                                </li>
                                <li class="flex justify-between">
                                    <span class="text-[#777777]">Max Menu Items</span>
                                    <span x-text="plan.max_menu_items"></span>
                                </li>
                            </ul>
                        </div>

                        <button
                            type="button"
                            @click="openSubscribeModal(plan)"
                            class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm py-3 px-4 transition-colors"
                        >
                            Request Plan
                        </button>
                    </article>
                </template>
            </div>
        </section>

        {{-- Subscription History --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <h2 class="font-display font-bold text-xl text-[#171717]">Subscription History</h2>

            <div x-show="!loading && subscriptions.length === 0" x-cloak class="text-sm text-[#777777]">No subscription records yet.</div>

            <div x-show="!loading && subscriptions.length > 0" x-cloak class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-xs sm:text-sm">
                    <thead>
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-[#777777]">
                            <th class="py-3 pr-4">Plan</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Quotas (Branch / Menu)</th>
                            <th class="py-3 px-4">Validity</th>
                            <th class="py-3 pl-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="sub in subscriptions" :key="sub.id">
                            <tr>
                                <td class="py-3.5 pr-4 font-bold text-[#171717]" x-text="sub.plan?.name || ('Plan #' + sub.subscription_plan_id)"></td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="subBadge(sub.status)">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="subDot(sub.status)" aria-hidden="true"></span>
                                        <span x-text="sub.status"></span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-[#171717]" x-text="sub.max_branches_snapshot + ' / ' + sub.max_menu_items_snapshot"></td>
                                <td class="py-3.5 px-4 text-[#777777]" x-text="sub.starts_at ? (formatDate(sub.starts_at) + ' — ' + (sub.ends_at ? formatDate(sub.ends_at) : 'Lifetime')) : 'Awaiting activation'"></td>
                                <td class="py-3.5 pl-4 text-right">
                                    <a :href="showUrl(sub.id)" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-3 py-1.5">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Confirm Plan Subscription Modal --}}
        <x-restaurant-modal
            show="subscribeModalOpen"
            title="Confirm Subscription Request"
            description="Review plan limits before submitting your subscription request."
            max-width="md"
        >
            <div class="space-y-4">
                <div x-show="subscribeError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="subscribeError"></div>

                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2 text-sm">
                    <div class="font-display font-bold text-lg text-[#171717]" x-text="selectedPlan?.name"></div>
                    <div class="text-xs text-[#777777]" x-text="selectedPlan?.description || ''"></div>
                    <div class="flex justify-between text-xs pt-2 border-t border-[#ECE8DE]">
                        <span class="text-[#777777]">Price</span>
                        <span class="font-bold text-[#171717]" x-text="formatMoney(selectedPlan?.price)"></span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-[#777777]">Max Branches / Menu Items</span>
                        <span class="font-bold text-[#171717]" x-text="(selectedPlan?.max_branches || 0) + ' / ' + (selectedPlan?.max_menu_items || 0)"></span>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3.5 text-xs text-[#171717] leading-relaxed">
                    <strong>Pending Activation:</strong> Submitting this request creates a subscription with <strong>pending</strong> status. Quotas take effect once an administrator activates your subscription.
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="subscribeModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="submittingSub" @click="confirmSubscribe()" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="submittingSub ? 'Submitting...' : 'Submit Request'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        {{-- Content Policy Reader Modal --}}
        <x-restaurant-modal
            show="policyModalOpen"
            title="Merchant Content Policy"
            description="Food-only marketplace guidelines and moderation terms."
            max-width="2xl"
        >
            <div class="space-y-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-[#171717]" x-text="policy?.title || 'Merchant Content Policy'"></span>
                    <span x-show="policy?.version" class="rounded-full bg-[#FFFBE6] border border-[#FFD900] font-bold px-2.5 py-0.5" x-text="'Version ' + policy?.version"></span>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-sm text-[#171717]/85 leading-relaxed whitespace-pre-line max-h-72 overflow-y-auto" x-text="policy?.content || ''"></div>
                <div x-show="policyError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="policyError"></div>
            </div>

            <x-slot:footer>
                <button type="button" @click="policyModalOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Close</button>
                <button type="button" x-show="!policyAccepted" :disabled="acceptingPolicy" @click="acceptPolicy()" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="acceptingPolicy ? 'Accepting...' : 'Accept Policy'"></button>
            </x-slot:footer>
        </x-restaurant-modal>
    </div>

    <script>
        window.huhuRestaurantSubscriptions = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($subShowTemplate);

            return {
                loading: true,
                loadError: '',
                plans: [],
                subscriptions: [],
                activeSubscription: null,

                policyLoaded: false,
                policyUnavailable: false,
                policy: null,
                policyAccepted: false,
                policyAcceptedAt: null,
                policyModalOpen: false,
                acceptingPolicy: false,
                policyError: '',

                subscribeModalOpen: false,
                selectedPlan: null,
                submittingSub: false,
                subscribeError: '',

                toast: { show: false, type: 'success', message: '' },

                init() { this.loadAll(); },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                showUrl(id) { return id ? showTemplate.replace('__ID__', encodeURIComponent(id)) : '#'; },
                formatMoney(a) { return Number(a || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + ' MMK'; },
                formatDate(iso) { if (!iso) return ''; try { return new Date(iso).toLocaleDateString(); } catch (e) { return iso; } },

                subBadge(status) {
                    if (status === 'active') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (status === 'pending') return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                    if (['cancelled', 'rejected'].includes(status)) return 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40';
                    return 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]';
                },
                subDot(status) {
                    if (status === 'active') return 'bg-emerald-500';
                    if (status === 'pending') return 'bg-[#FFC400]';
                    if (['cancelled', 'rejected'].includes(status)) return 'bg-[#FF665F]';
                    return 'bg-[#888888]';
                },

                async loadAll() {
                    this.loading = true;
                    this.loadError = '';
                    try {
                        const [plansRes, subsRes, policyRes] = await Promise.allSettled([
                            window.axios.get(@js(route('restaurant.subscription-plans.index')), { headers }),
                            window.axios.get(@js(route('restaurant.subscriptions.index')), { headers }),
                            window.axios.get(@js(route('restaurant.content-policy.show')), { headers }),
                        ]);

                        if (plansRes.status === 'fulfilled') this.plans = plansRes.value.data?.data || [];
                        if (subsRes.status === 'fulfilled') {
                            this.subscriptions = subsRes.value.data?.data || [];
                            this.activeSubscription = subsRes.value.data?.active_subscription || null;
                        }
                        if (policyRes.status === 'fulfilled') {
                            this.policyLoaded = true;
                            this.policyUnavailable = false;
                            this.policy = policyRes.value.data?.policy || null;
                            this.policyAccepted = Boolean(policyRes.value.data?.accepted);
                            this.policyAcceptedAt = policyRes.value.data?.accepted_at || null;
                        } else {
                            this.policyLoaded = false;
                            this.policyUnavailable = true;
                        }
                    } catch (err) {
                        this.loadError = err?.response?.data?.message || 'Unable to load subscription data.';
                    } finally {
                        this.loading = false;
                    }
                },

                openSubscribeModal(plan) {
                    this.selectedPlan = plan;
                    this.subscribeError = '';
                    this.subscribeModalOpen = true;
                },

                async confirmSubscribe() {
                    if (!this.selectedPlan) return;
                    this.submittingSub = true;
                    this.subscribeError = '';
                    try {
                        await window.axios.post(@js(route('restaurant.subscriptions.store')), {
                            subscription_plan_id: this.selectedPlan.id,
                        }, { headers });
                        this.subscribeModalOpen = false;
                        this.notify('success', 'Subscription request submitted with pending status.');
                        await this.loadAll();
                    } catch (err) {
                        this.subscribeError = err?.response?.data?.message || 'Could not submit subscription request.';
                    } finally {
                        this.submittingSub = false;
                    }
                },

                async acceptPolicy() {
                    this.acceptingPolicy = true;
                    this.policyError = '';
                    try {
                        const res = await window.axios.post(@js(route('restaurant.content-policy.accept')), {}, { headers });
                        this.policyAccepted = true;
                        this.policyAcceptedAt = res.data?.data?.accepted_at || new Date().toISOString();
                        this.policyModalOpen = false;
                        this.notify('success', 'Merchant Content Policy accepted.');
                    } catch (err) {
                        this.policyError = err?.response?.data?.message || 'Could not accept policy.';
                    } finally {
                        this.acceptingPolicy = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
