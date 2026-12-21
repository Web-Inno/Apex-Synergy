<x-restaurant-layout title="Menu Management — HuHu Partner" active-nav="menu">
    <div x-data="huhuRestaurantMenu()" class="space-y-6">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Menu Items</h1>
                <p class="mt-1 text-sm text-[#777777]">Create menu categories and items. Items require admin moderation approval before going public.</p>
            </div>
        </header>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>
        <div x-show="notice" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs font-bold text-[#171717]" x-text="notice"></div>

        {{-- Quick Add Category + Item Forms --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <form @submit.prevent="createCategory()" class="lg:col-span-4 rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                <h2 class="font-display font-bold text-base text-[#171717]">Add Category</h2>
                <input type="text" required maxlength="100" x-model="categoryName" placeholder="e.g. Noodles, Drinks" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                <button type="submit" :disabled="savingCategory" class="w-full rounded-xl bg-[#171717] text-[#FFD900] py-2.5 text-xs font-bold">Add Category</button>
            </form>

            <form @submit.prevent="createItem()" class="lg:col-span-8 rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                <h2 class="font-display font-bold text-base text-[#171717]">Add Menu Item</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select required x-model="itemForm.menu_category_id" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-2.5 text-sm">
                        <option value="">Select category *</option>
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="cat.id" x-text="cat.name"></option>
                        </template>
                    </select>
                    <input type="text" required maxlength="150" x-model="itemForm.name" placeholder="Item name *" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    <input type="number" required min="0" step="100" x-model="itemForm.base_price" placeholder="Price (MMK) *" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                </div>
                <input type="text" maxlength="500" x-model="itemForm.description" placeholder="Short description (optional)" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                <button type="submit" :disabled="savingItem" class="rounded-xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] px-5 py-2.5 text-xs font-extrabold">Create Item</button>
            </form>
        </div>

        {{-- Items List --}}
        <div x-show="loading" class="h-44 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>

        <div x-show="!loading && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">
            No menu items yet.
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="space-y-3">
            <template x-for="item in items" :key="item.id">
                <div class="rounded-[22px] bg-white border border-[#ECE8DE] p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-sm text-[#171717]" x-text="item.name"></span>
                            <span class="text-xs text-[#777777]" x-text="item.category?.name || ''"></span>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase bg-[#FFFBE6] border border-[#FFD900] text-[#171717]" x-text="item.moderation_status"></span>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase" :class="item.is_available ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'" x-text="item.is_available ? 'Available' : 'Unavailable'"></span>
                        </div>
                        <p class="mt-1 text-xs text-[#777777]" x-text="Number(item.base_price || 0).toLocaleString() + ' MMK' + (item.description ? ' — ' + item.description : '')"></p>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="toggleAvailability(item)" class="rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-bold text-[#171717]" x-text="item.is_available ? 'Mark Unavailable' : 'Mark Available'"></button>
                        <button type="button" @click="deleteItem(item.id)" class="rounded-xl bg-[#FFF2F1] text-[#FF665F] px-3 py-1.5 text-xs font-bold">Delete</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <script>
        window.huhuRestaurantMenu = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                savingCategory: false,
                savingItem: false,
                error: '',
                notice: '',
                categories: [],
                items: [],
                categoryName: '',
                itemForm: { menu_category_id: '', name: '', base_price: '', description: '' },
                init() { this.load(); },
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
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load menu.';
                    } finally {
                        this.loading = false;
                    }
                },
                async createCategory() {
                    this.savingCategory = true;
                    this.error = '';
                    try {
                        await window.axios.post(@js(route('restaurant.menu-categories.store')), { name: this.categoryName.trim() }, { headers });
                        this.categoryName = '';
                        this.notice = 'Category created.';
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
                    try {
                        await window.axios.post(@js(route('restaurant.menu-items.store')), {
                            menu_category_id: Number(this.itemForm.menu_category_id),
                            name: this.itemForm.name.trim(),
                            base_price: Number(this.itemForm.base_price),
                            description: this.itemForm.description.trim() || null,
                        }, { headers });
                        this.itemForm = { menu_category_id: '', name: '', base_price: '', description: '' };
                        this.notice = 'Menu item submitted for moderation.';
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not create menu item.';
                    } finally {
                        this.savingItem = false;
                    }
                },
                async toggleAvailability(item) {
                    try {
                        await window.axios.patch(`/restaurant/menu-items/${encodeURIComponent(item.id)}`, { is_available: !item.is_available }, { headers });
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not update availability.';
                    }
                },
                async deleteItem(id) {
                    try {
                        await window.axios.delete(`/restaurant/menu-items/${encodeURIComponent(id)}`, { headers });
                        await this.load();
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Could not delete item.';
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
