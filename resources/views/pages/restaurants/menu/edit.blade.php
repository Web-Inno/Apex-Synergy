@php
    $menuIndexUrl = route('restaurant.pages.menu.index');
    $menuShowUrl = route('restaurant.pages.menu.show', $menuItem);
    $itemUpdateUrl = route('restaurant.menu-items.update', $menuItem);
    $initialVariants = $menuItem->variants->map(fn ($v) => [
        'name' => $v->name,
        'price' => (float) $v->price,
        'is_available' => (bool) $v->is_available,
    ])->values();
    $currentImageUrl = $menuItem->image_url;
@endphp

<x-restaurant-layout title="Edit {{ $menuItem->name }} — HuHu Partner" active-nav="menu">
    <div x-data="huhuRestaurantMenuEdit()" class="max-w-3xl mx-auto space-y-6">
        <x-restaurant-toast model="toast" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ $menuShowUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    <span>Back to Dish Details</span>
                </a>
                <h1 class="mt-2 font-display font-bold text-3xl text-[#171717] tracking-tight">Edit Menu Item</h1>
            </div>
            <x-restaurant-status-badge :status="$menuItem->moderation_status" />
        </div>

        {{-- Moderation Re-Review Notice for Approved Dishes --}}
        @if ($menuItem->moderation_status === 'approved')
            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs sm:text-sm text-[#171717]">
                <strong class="font-bold">Moderation Policy Notice:</strong> Updating availability, featured status, or preparation time keeps this dish approved. Editing customer-visible fields (category, name, description, dish photo, base price, or variants) will reset moderation status back to <strong>pending</strong> for admin re-review.
            </div>
        @endif

        <div x-show="submitError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm font-semibold text-[#D9382F]" x-text="submitError"></div>

        <form @submit.prevent="handleSubmit()" class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-mi-cat" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Menu Category *</label>
                    <select id="edit-mi-cat" required x-model="form.menu_category_id" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="String(cat.id)" x-text="cat.name"></option>
                        </template>
                    </select>
                    <p x-show="fieldErrors.menu_category_id" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.menu_category_id"></p>
                </div>

                <div>
                    <label for="edit-mi-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Dish Name *</label>
                    <input id="edit-mi-name" type="text" required maxlength="150" x-model="form.name" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.name" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.name"></p>
                </div>
            </div>

            <div>
                <label for="edit-mi-desc" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Description</label>
                <textarea id="edit-mi-desc" rows="3" maxlength="1000" x-model="form.description" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit-mi-price" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Base Price (MMK) *</label>
                    <input id="edit-mi-price" type="number" required min="0" step="any" x-model.number="form.base_price" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.base_price" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.base_price"></p>
                </div>

                <div>
                    <label for="edit-mi-prep" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Preparation Time (Minutes)</label>
                    <input id="edit-mi-prep" type="number" min="1" max="300" x-model="form.preparation_time" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            {{-- Real Dish Photo Manager (Preview, Replace, Remove) --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <label for="edit-mi-image-file" class="block text-xs font-bold uppercase tracking-wider text-[#777777]">Dish Photo</label>
                    <span class="text-[11px] font-semibold text-[#777777]">JPG, JPEG, PNG, WEBP &bull; Max 2MB</span>
                </div>

                <div class="rounded-2xl bg-[#FFFDF8] border-2 border-dashed border-[#DFD9CC] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center gap-4">
                    <template x-if="displayedImageUrl">
                        <button
                            type="button"
                            @click="openLightbox(displayedImageUrl, form.name || 'Dish Photo')"
                            class="group relative w-24 h-24 rounded-2xl overflow-hidden border border-[#ECE8DE] shrink-0 cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
                            title="Click to view photo"
                        >
                            <img :src="displayedImageUrl" alt="Dish photo preview" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-150" />
                        </button>
                    </template>
                    <template x-if="!displayedImageUrl">
                        <div class="w-24 h-24 rounded-2xl bg-white border border-[#ECE8DE] flex flex-col items-center justify-center text-[#999999] shrink-0">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/>
                            </svg>
                            <span class="text-[10px] font-bold mt-1">No Photo</span>
                        </div>
                    </template>

                    <div class="flex-1 min-w-0 space-y-2">
                        <div class="text-sm font-bold text-[#171717] truncate">
                            <template x-if="newImageFile">
                                <span x-text="'New photo: ' + newImageFile.name"></span>
                            </template>
                            <template x-if="!newImageFile && removeImage">
                                <span class="text-[#D9382F]">Photo will be removed when saved</span>
                            </template>
                            <template x-if="!newImageFile && !removeImage && originalImageUrl">
                                <span>Current dish photo</span>
                            </template>
                            <template x-if="!newImageFile && !removeImage && !originalImageUrl">
                                <span>No dish photo uploaded yet</span>
                            </template>
                        </div>

                        <p class="text-xs text-[#777777]">
                            <template x-if="newImageFile">
                                <span x-text="formatFileSize(newImageFile.size) + ' • Replaces existing photo on save'"></span>
                            </template>
                            <template x-if="!newImageFile && removeImage">
                                <span>Click "Undo Remove" if you want to keep the existing photo.</span>
                            </template>
                            <template x-if="!newImageFile && !removeImage">
                                <span>Upload a new image to replace the dish photo, or remove the current photo.</span>
                            </template>
                        </p>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <label for="edit-mi-image-file" class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2 text-xs font-extrabold transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                                </svg>
                                <span x-text="displayedImageUrl ? 'Replace Photo' : 'Upload Photo'"></span>
                            </label>
                            <input
                                id="edit-mi-image-file"
                                x-ref="editImageInput"
                                type="file"
                                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                @change="onNewImageSelected($event)"
                                class="sr-only"
                            />

                            <button
                                x-show="newImageFile"
                                x-cloak
                                type="button"
                                @click="clearNewImage()"
                                class="rounded-xl bg-white border border-[#E6E2D8] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717]"
                            >
                                Cancel New Photo
                            </button>

                            <button
                                x-show="!newImageFile && originalImageUrl && !removeImage"
                                x-cloak
                                type="button"
                                @click="markRemoveImage()"
                                class="rounded-xl bg-[#FFF2F1] text-[#D9382F] hover:bg-[#FF665F] hover:text-white px-3.5 py-2 text-xs font-bold transition-colors"
                            >
                                Remove Photo
                            </button>

                            <button
                                x-show="!newImageFile && removeImage"
                                x-cloak
                                type="button"
                                @click="removeImage = false"
                                class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] px-3.5 py-2 text-xs font-bold"
                            >
                                Undo Remove
                            </button>
                        </div>
                    </div>
                </div>

                <p x-show="fieldErrors.image" x-cloak class="text-xs font-bold text-[#D9382F]" x-text="fieldErrors.image"></p>
            </div>

            <div class="flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="form.is_available" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                    <span class="text-sm font-semibold text-[#171717]">Available</span>
                </label>

                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="form.is_featured" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                    <span class="text-sm font-semibold text-[#171717]">Featured</span>
                </label>
            </div>

            {{-- Variants Editor --}}
            <div class="pt-4 border-t border-[#ECE8DE] space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-base text-[#171717]">Variants</h2>
                    <button type="button" @click="form.variants.push({ name: '', price: form.base_price || 0, is_available: true })" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-3.5 py-2">
                        Add Variant
                    </button>
                </div>

                <div x-show="form.variants.length > 0" class="space-y-2.5">
                    <template x-for="(variant, index) in form.variants" :key="index">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <input type="text" required maxlength="100" x-model="variant.name" placeholder="Variant name" class="sm:col-span-5 rounded-xl bg-white border border-[#E6E2D8] px-3 py-2 text-sm" />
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
                <a href="{{ $menuShowUrl }}" class="rounded-2xl bg-white border border-[#E6E2D8] text-center text-[#171717] font-bold text-sm px-6 py-3">
                    Cancel
                </a>
                <button type="submit" :disabled="saving" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn" x-text="saving ? 'Saving...' : 'Save Changes'"></button>
            </div>
        </form>

        {{-- Moderation Re-Review Confirmation Modal --}}
        <x-restaurant-modal
            show="confirmModerationOpen"
            title="Confirm Moderation Re-Review"
            description="You modified customer-visible fields on an approved menu item."
            max-width="md"
        >
            <p class="text-sm text-[#171717] leading-relaxed">
                Saving these changes will reset this dish's moderation status to <strong>pending</strong> until an administrator approves the updated details. Do you want to continue?
            </p>
            <x-slot:footer>
                <button type="button" @click="confirmModerationOpen = false" class="rounded-2xl bg-white border border-[#E6E2D8] text-[#171717] font-bold text-sm px-5 py-2.5">Cancel</button>
                <button type="button" :disabled="saving" @click="confirmModerationOpen = false; saveNow()" class="rounded-2xl bg-[#171717] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-5 py-2.5" x-text="saving ? 'Saving...' : 'Confirm & Save'"></button>
            </x-slot:footer>
        </x-restaurant-modal>

        <x-restaurant-image-lightbox show="lightboxOpen" src="lightboxSrc" title="lightboxTitle" />
    </div>

    <script>
        window.huhuRestaurantMenuEdit = function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken };
            const updateUrl = @js($itemUpdateUrl);
            const initialStatus = @js($menuItem->moderation_status);
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const maxFileSizeBytes = 2 * 1024 * 1024;
            const original = {
                menu_category_id: String(@js($menuItem->menu_category_id)),
                name: @js($menuItem->name),
                description: @js($menuItem->description ?? ''),
                base_price: Number(@js((float) $menuItem->base_price)),
                image: @js($menuItem->image ?? ''),
                variantsJson: JSON.stringify(@js($initialVariants)),
            };

            return {
                categories: [],
                originalImageUrl: @js($currentImageUrl),
                newImageFile: null,
                newImagePreview: null,
                removeImage: false,
                form: {
                    menu_category_id: original.menu_category_id,
                    name: original.name,
                    description: original.description,
                    base_price: original.base_price,
                    preparation_time: @js($menuItem->preparation_time ?? ''),
                    is_available: Boolean(@js($menuItem->is_available)),
                    is_featured: Boolean(@js($menuItem->is_featured)),
                    variants: JSON.parse(original.variantsJson),
                },
                saving: false,
                submitError: '',
                fieldErrors: {},
                confirmModerationOpen: false,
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

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('restaurant.menu-categories.index')), { headers });
                        this.categories = res.data?.data || [];
                    } catch (e) {}
                },

                get displayedImageUrl() {
                    if (this.newImagePreview) return this.newImagePreview;
                    if (this.removeImage) return null;
                    return this.originalImageUrl || null;
                },

                onNewImageSelected(event) {
                    this.fieldErrors.image = '';
                    const file = event.target.files?.[0];
                    if (!file) {
                        this.clearNewImage();
                        return;
                    }

                    if (!allowedTypes.includes(file.type)) {
                        this.fieldErrors.image = 'The menu item photo must be a JPG, JPEG, PNG, or WEBP file.';
                        this.clearNewImage(false);
                        return;
                    }

                    if (file.size > maxFileSizeBytes) {
                        this.fieldErrors.image = 'The menu item photo must not exceed 2MB.';
                        this.clearNewImage(false);
                        return;
                    }

                    if (this.newImagePreview) {
                        URL.revokeObjectURL(this.newImagePreview);
                    }
                    this.newImageFile = file;
                    this.newImagePreview = URL.createObjectURL(file);
                    this.removeImage = false;
                },

                clearNewImage(clearError = true) {
                    if (this.newImagePreview) {
                        URL.revokeObjectURL(this.newImagePreview);
                    }
                    this.newImageFile = null;
                    this.newImagePreview = null;
                    if (clearError) this.fieldErrors.image = '';
                    if (this.$refs.editImageInput) {
                        this.$refs.editImageInput.value = '';
                    }
                },

                markRemoveImage() {
                    this.clearNewImage();
                    this.removeImage = true;
                },

                formatFileSize(bytes) {
                    if (!bytes) return '0 KB';
                    if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
                    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
                },

                hasImageChanges() {
                    return Boolean(this.newImageFile) || (this.removeImage && original.image !== '');
                },

                hasCustomerVisibleChanges() {
                    const normalizedVariants = this.form.variants.map((v) => ({
                        name: String(v.name || '').trim(),
                        price: Number(v.price || 0),
                        is_available: Boolean(v.is_available),
                    }));
                    return String(this.form.menu_category_id) !== original.menu_category_id
                        || this.form.name.trim() !== original.name
                        || this.form.description.trim() !== original.description
                        || Number(this.form.base_price) !== original.base_price
                        || this.hasImageChanges()
                        || JSON.stringify(normalizedVariants) !== original.variantsJson;
                },

                handleSubmit() {
                    if (initialStatus === 'approved' && this.hasCustomerVisibleChanges()) {
                        this.confirmModerationOpen = true;
                        return;
                    }
                    this.saveNow();
                },

                async saveNow() {
                    this.saving = true;
                    this.submitError = '';
                    this.fieldErrors = {};

                    try {
                        if (this.newImageFile) {
                            const fd = new FormData();
                            fd.append('_method', 'PATCH');
                            if (this.form.preparation_time !== '' && this.form.preparation_time !== null) {
                                fd.append('preparation_time', String(Number(this.form.preparation_time)));
                            }
                            fd.append('is_available', this.form.is_available ? '1' : '0');
                            fd.append('is_featured', this.form.is_featured ? '1' : '0');
                            fd.append('menu_category_id', String(Number(this.form.menu_category_id)));
                            fd.append('name', this.form.name.trim());
                            fd.append('description', this.form.description.trim());
                            fd.append('base_price', String(Number(this.form.base_price)));
                            fd.append('image', this.newImageFile);

                            this.form.variants.forEach((v, idx) => {
                                fd.append(`variants[${idx}][name]`, String(v.name || '').trim());
                                fd.append(`variants[${idx}][price]`, String(Number(v.price || 0)));
                                fd.append(`variants[${idx}][is_available]`, v.is_available ? '1' : '0');
                            });

                            await window.axios.post(updateUrl, fd, { headers });
                        } else {
                            const payload = {
                                preparation_time: this.form.preparation_time !== '' ? Number(this.form.preparation_time) : null,
                                is_available: Boolean(this.form.is_available),
                                is_featured: Boolean(this.form.is_featured),
                            };

                            if (this.hasCustomerVisibleChanges()) {
                                payload.menu_category_id = Number(this.form.menu_category_id);
                                payload.name = this.form.name.trim();
                                payload.description = this.form.description.trim() || null;
                                payload.base_price = Number(this.form.base_price);
                                if (this.removeImage) {
                                    payload.remove_image = true;
                                }
                                payload.variants = this.form.variants.map((v) => ({
                                    name: String(v.name || '').trim(),
                                    price: Number(v.price || 0),
                                    is_available: Boolean(v.is_available),
                                }));
                            }

                            await window.axios.patch(updateUrl, payload, { headers });
                        }

                        window.location.href = @js($menuShowUrl);
                    } catch (err) {
                        const errs = err?.response?.data?.errors || {};
                        Object.keys(errs).forEach((k) => { this.fieldErrors[k] = errs[k][0]; });
                        this.submitError = err?.response?.data?.message || 'Could not update menu item.';
                    } finally {
                        this.saving = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
