<x-restaurant-layout title="Subscriptions — HuHu Partner" active-nav="subscriptions">
    <div x-data="huhuRestaurantSubscriptions()" class="space-y-6">
        <header>
            <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Subscriptions &amp; Plans</h1>
            <p class="mt-1 text-sm text-[#777777]">Subscribe to a plan to unlock branch creation and menu publication.</p>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>
        <div x-show="notice" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs font-bold text-[#171717]" x-text="notice"></div>

        <section x-show="active" x-cloak class="rounded-[24px] bg-[#171717] text-white p-6 space-y-2">
            <span class="inline-flex rounded-full bg-[#FFD900] px-3 py-0.5 text-[11px] font-extrabold text-[#171717]">Active Plan</span>
            <div class="font-display font-bold text-xl" x-text="active?.plan?.name || 'Subscription'"></div>
            <p class="text-xs text-white/75" x-text="'Max Branches: ' + (active?.max_branches_snapshot ?? 0) + ' • Max Menu Items: ' + (active?.max_menu_items_snapshot ?? 'Unlimited')"></p>
        </section>

        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <template x-for="plan in plans" :key="plan.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between space-y-4">
                    <div class="space-y-1.5">
                        <h2 class="font-display font-bold text-lg text-[#171717]" x-text="plan.name"></h2>
                        <div class="font-display font-bold text-2xl text-[#171717]" x-text="Number(plan.price || 0).toLocaleString() + ' MMK'"></div>
                        <p class="text-xs text-[#777777]" x-text="'Max Branches: ' + plan.max_branches + ' • Max Menu Items: ' + (plan.max_menu_items ?? 'Unlimited')"></p>
                    </div>
                    <button type="button" @click="subscribe(plan.id)" :disabled="busyId === plan.id" class="w-full rounded-xl bg-[#171717] text-[#FFD900] py-2.5 text-xs font-bold disabled:opacity-50">
                        Request Subscription
                    </button>
                </div>
            </template>
        </section>
    </div>

    <script>
        window.huhuRestaurantSubscriptions = function () {
            const headers = { Accept: 'application/json' };
            return {
                busyId: null,
                error: '',
                notice: '',
                active: null,
                plans: [],
                init() { this.load(); },
                async load() {
                    this.error = '';
                    try {
                        const [subRes, planRes] = await Promise.all([
                            window.axios.get(@js(route('restaurant.subscriptions.index')), { headers }),
                            window.axios.get(@js(route('restaurant.subscription-plans.index')), { headers }),
                        ]);
                        this.active = subRes.data?.active_subscription || null;
                        this.plans = planRes.data?.data || [];
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load subscriptions.';
                    }
                },
                async subscribe(planId) {
                    this.busyId = planId;
                    this.error = '';
                    this.notice = '';
                    try {
                        await window.axios.post(@js(route('restaurant.subscriptions.store')), { subscription_plan_id: planId }, { headers });
                        this.notice = 'Subscription request submitted for admin activation.';
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not request subscription.';
                    } finally {
                        this.busyId = null;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
