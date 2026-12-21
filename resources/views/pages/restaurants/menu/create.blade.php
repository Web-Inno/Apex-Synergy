@php
    $menuIndexUrl = route('restaurant.pages.menu.index');
    $menuShowTemplate = route('restaurant.pages.menu.show', ['menuItem' => '__ID__']);
@endphp

<x-restaurant-layout title="Add Menu Item — HuHu Partner" active-nav="menu">
    <div x-data="huhuRestaurantMenuCreate()" class="max-w-3xl mx-auto space-y-6">
        <x-restaurant-toast model="toast" />

        <div>
            <a href="{{ $menuIndexUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                <span>Back to Menu Management</span>
            </a>
            <h1 class="mt-2 font-display font-bold text-3xl text-[#171717] tracking-tight">Add New Menu Item</h1>
            <p class="mt-1 text-sm text-[#777777]">New dishes are submitted with pending moderation status until approved by an administrator.</p>
        </div>

        <div x-show="submitError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm font-semibold text-[#D9382F]" x-text="submitError"></div>

        <div x-show="!loadingCategories && categories.length === 0" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-sm text-[#171717] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span>You need at least one menu category before creating a menu item.</span>
            <a href="{{ $menuIndexUrl }}" class="rounded-xl bg-[#171717] text-[#FFD900] text-xs font-bold px-4 py-2 shrink-0">Create Category</a>
        </div>

        <form @submit.prevent="submit()" class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="mi-cat" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Menu Category *</label>
                    <select id="mi-cat" required x-model="form.menu_category_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                        <option value="">Select category...</option>
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="cat.id" x-text="cat.name"></option>
                        </template>
                    </select>
                    <p x-show="fieldErrors.menu_category_id" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.menu_category_id"></p>
                </div>

                <div>
                    <label for="mi-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Dish Name *</label>
                    <input id="mi-name" type="text" required maxlength="150" x-model="form.name" placeholder="e.g. Shan Noodles" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.name" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.name"></p>
                </div>
            </div>

            <div>
                <label for="mi-desc" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Description</label>
                <textarea id="mi-desc" rows="3" maxlength="1000" x-model="form.description" placeholder="Ingredients, spice level, portion notes..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                <p x-show="fieldErrors.description" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.description"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="mi-price" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Base Price (MMK) *</label>
                    <input id="mi-price" type="number" required min="0" step="any" x-model.number="form.base_price" placeholder="4500" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.base_price" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.base_price"></p>
                </div>

                <div>
                    <label for="mi-prep" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Preparation Time (Minutes)</label>
                    <input id="mi-prep" type="number" min="1" max="300" x-model="form.preparation_time" placeholder="20" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.preparation_time" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.preparation_time"></p>
                </div>
            </div>

            <div>
                <label for="mi-image" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Image URL or Storage Path (Optional)</label>
                <input id="mi-image" type="text" maxlength="255" x-model="form.image" placeholder="https://example.com/dish.jpg or menu/dish.jpg" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                <p class="mt-1 text-xs text-[#777777]">Provide an image URL or path string supported by the existing menu API.</p>
                <p x-show="fieldErrors.image" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.image"></p>
            </div>

            <div class="flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="form.is_available" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                    <span class="text-sm font-semibold text-[#171717]">Available for ordering</span>
                </label>

                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="form.is_featured" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                    <span class="text-sm font-semibold text-[#171717]">Mark as Featured</span>
                </label>
            </div>

            {{-- Dynamic Variants --}}
            <div class="pt-4 border-t border-[#ECE8DE] space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-display font-bold text-base text-[#171717]">Variants (Optional)</h2>
                        <p class="text-xs text-[#777777]">Add sizes or portions such as Regular and Large.</p>
                    </div>
                    <button type="button" @click="form.variants.push({ name: '', price: form.base_price || 0, is_available: true })" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-3.5 py-2 transition-colors">
                        Add Variant
                    </button>
                </div>

                <div x-show="form.variants.length > 0" class="space-y-2.5">
                    <template x-for="(variant, index) in form.variants" :key="index">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <input type="text" required maxlength="100" x-model="variant.name" placeholder="Variant name (e.g. Large)" class="sm:col-span-5 rounded-xl bg-white border border-[#E6E2D8] px-3 py-2 text-sm" />
                            <input type="number" required min="0" step="any" x-model.number="variant.price" placeholder="Price" class="sm:col-span-3 rounded-xl bg-white border border-[#E6E2D8] px-3 py-2 text-sm" />
                            <label class="sm:col-span-2 inline-flex items-center gap-1.5 text-xs font-semibold text-[#171717]">
                                <input type="checkbox" x-model="variant.is_available" class="rounded border-[#CFC9BC] text-[#171717]" />
                                <span>Avail.</span>
                            </label>
                            <button type="button" @click="form.variants.splice(index, 1)" class="sm:col-span-2 rounded-xl bg-[#FFF2F1] text-[#D9382F] text-xs font-bold py-2">
                                Remove
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="pt-4 border-t border-[#ECE8DE] flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <a href="{{ $menuIndexUrl }}" class="rounded-2xl bg-white border border-[#E6E2D8] text-center text-[#171717] font-bold text-sm px-6 py-3">
                    Cancel
                </a>
                <button type="submit" :disabled="submitting || categories.length === 0" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all" x-text="submitting ? 'Submitting...' : 'Submit Menu Item'"></button>
            </div>
        </form>
    </div>

    <script>
        window.huhuRestaurantMenuCreate = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($menuShowTemplate);

            return {
                loadingCategories: true,
                categories: [],
                form: {
                    menu_category_id: '',
                    name: '',
                    description: '',
                    base_price: '',
                    preparation_time: '',
                    image: '',
                    is_available: true,
                    is_featured: false,
                    variants: [],
                },
                submitting: false,
                submitError: '',
                fieldErrors: {},
                toast: { show: false, type: 'success', message: '' },

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('restaurant.menu-categories.index')), { headers });
                        this.categories = res.data?.data || [];
                        if (this.categories.length > 0) {
                            this.form.menu_category_id = String(this.categories[0].id);
                        }
                    } catch (err) {
                        this.submitError = err?.response?.data?.message || 'Unable to load menu categories.';
                    } finally {
                        this.loadingCategories = false;
                    }
                },

                async submit() {
                    this.submitting = true;
                    this.submitError = '';
                    this.fieldErrors = {};
                    const payload = {
                        menu_category_id: Number(this.form.menu_category_id),
                        name: this.form.name.trim(),
                        description: this.form.description.trim() || null,
                        base_price: Number(this.form.base_price),
                        image: this.form.image.trim() || null,
                        preparation_time: this.form.preparation_time !== '' ? Number(this.form.preparation_time) : null,
                        is_available: Boolean(this.form.is_available),
                        is_featured: Boolean(this.form.is_featured),
                        variants: this.form.variants.map((v) => ({
                            name: v.name.trim(),
                            price: Number(v.price),
                            is_available: Boolean(v.is_available),
                        })),
                    };

                    try {
                        const res = await window.axios.post(@js(route('restaurant.menu-items.store')), payload, { headers });
                        const createdId = res.data?.data?.id;
                        this.toast = { show: true, type: 'success', message: 'Menu item submitted for moderation.' };
                        if (createdId) {
                            window.location.href = showTemplate.replace('__ID__', encodeURIComponent(createdId));
                        }
                    } catch (err) {
                        const errs = err?.response?.data?.errors || {};
                        Object.keys(errs).forEach((k) => { this.fieldErrors[k] = errs[k][0]; });
                        this.submitError = err?.response?.data?.message || 'Could not create menu item.';
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
