@php
    $branchesIndexUrl = route('restaurant.pages.branches.index');
    $branchShowTemplate = route('restaurant.pages.branches.show', ['branch' => '__ID__']);
    $subscriptionsUrl = route('restaurant.pages.subscriptions.index');
@endphp

<x-restaurant-layout title="Create Branch — HuHu Partner" active-nav="branches">
    <div x-data="huhuRestaurantBranchCreate()" class="max-w-3xl mx-auto space-y-6">
        <x-restaurant-toast model="toast" />

        <div>
            <a href="{{ $branchesIndexUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                <span>Back to Branches</span>
            </a>
            <h1 class="mt-2 font-display font-bold text-3xl text-[#171717] tracking-tight">Add New Branch</h1>
            <p class="mt-1 text-sm text-[#777777]">New branches start with pending approval and offline status until verified by an administrator.</p>
        </div>

        <div x-show="quotaChecked && !canCreateBranch" x-cloak class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-sm text-[#171717] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <strong class="font-bold">Branch Quota Limit:</strong> Your account currently cannot create additional branches (limit reached or no active subscription).
            </div>
            <a href="{{ $subscriptionsUrl }}" class="rounded-xl bg-[#171717] text-[#FFD900] text-xs font-bold px-4 py-2 shrink-0">View Plans</a>
        </div>

        <div x-show="submitError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-sm font-semibold text-[#D9382F]" x-text="submitError"></div>

        <form @submit.prevent="submit()" class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="br-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Branch Name *</label>
                    <input id="br-name" type="text" required maxlength="150" x-model="form.name" placeholder="e.g. Golden Bowl Kamayut" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.name" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.name"></p>
                </div>

                <div>
                    <label for="br-phone" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Branch Phone *</label>
                    <input id="br-phone" type="text" required maxlength="20" x-model="form.phone" placeholder="09xxxxxxxxx" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.phone" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.phone"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="br-email" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Branch Email</label>
                    <input id="br-email" type="email" maxlength="255" x-model="form.email" placeholder="branch@kitchen.com" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.email" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.email"></p>
                </div>
                <div>
                    <label for="br-city" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">City</label>
                    <input id="br-city" type="text" maxlength="100" x-model="form.city" placeholder="Yangon" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
                <div>
                    <label for="br-township" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Township</label>
                    <input id="br-township" type="text" maxlength="100" x-model="form.township" placeholder="Kamayut" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                </div>
            </div>

            <div>
                <label for="br-address" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Full Street Address *</label>
                <textarea id="br-address" rows="2" required maxlength="1000" x-model="form.address" placeholder="No. 45, Insein Road, Kamayut..." class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"></textarea>
                <p x-show="fieldErrors.address" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.address"></p>
            </div>

            {{-- Coordinates --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label for="br-lat" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Latitude *</label>
                    <input id="br-lat" type="number" required step="any" min="-90" max="90" x-model="form.latitude" placeholder="16.8205" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.latitude" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.latitude"></p>
                </div>
                <div>
                    <label for="br-lng" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Longitude *</label>
                    <input id="br-lng" type="number" required step="any" min="-180" max="180" x-model="form.longitude" placeholder="96.1350" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <p x-show="fieldErrors.longitude" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.longitude"></p>
                </div>
                <button type="button" @click="useBrowserLocation()" class="rounded-2xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] text-[#171717] font-bold text-xs py-3.5 px-4 transition-colors">
                    Use Current GPS
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="br-radius" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Delivery Radius (km)</label>
                    <input id="br-radius" type="number" step="0.1" min="0.5" max="50" x-model="form.delivery_radius_km" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm" />
                    <p x-show="fieldErrors.delivery_radius_km" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.delivery_radius_km"></p>
                </div>
                <div>
                    <label for="br-min" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Minimum Order (MMK)</label>
                    <input id="br-min" type="number" min="0" step="any" x-model="form.minimum_order_amount" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm" />
                </div>
                <div>
                    <label for="br-prep" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Avg Prep Time (min)</label>
                    <input id="br-prep" type="number" min="1" max="300" x-model="form.average_preparation_time" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm" />
                </div>
            </div>

            <div>
                <label for="br-doc" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Branch Business Document (Optional)</label>
                <input id="br-doc" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" @change="documentFile = $event.target.files[0] || null" class="block w-full text-xs text-[#777777] file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:bg-[#FFFBE6] file:text-[#171717] file:font-bold hover:file:bg-[#FFD900]" />
                <p class="mt-1 text-xs text-[#777777]">Accepted: JPG, JPEG, PNG, WEBP, or PDF (max 4 MB).</p>
                <p x-show="fieldErrors.business_document" class="mt-1 text-xs font-bold text-[#D9382F]" x-text="fieldErrors.business_document"></p>
            </div>

            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input type="checkbox" x-model="form.is_main" class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                <span class="text-sm font-semibold text-[#171717]">Set as main branch</span>
            </label>

            <div class="pt-4 border-t border-[#ECE8DE] flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <a href="{{ $branchesIndexUrl }}" class="rounded-2xl bg-white border border-[#E6E2D8] text-center text-[#171717] font-bold text-sm px-6 py-3">
                    Cancel
                </a>
                <button type="submit" :disabled="submitting" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn" x-text="submitting ? 'Creating Branch...' : 'Create Branch'"></button>
            </div>
        </form>
    </div>

    <script>
        window.huhuRestaurantBranchCreate = function () {
            const headers = { Accept: 'application/json' };
            const showTemplate = @js($branchShowTemplate);

            return {
                quotaChecked: false,
                canCreateBranch: true,
                form: {
                    name: '',
                    phone: '',
                    email: '',
                    address: '',
                    city: '',
                    township: '',
                    latitude: '',
                    longitude: '',
                    delivery_radius_km: '5',
                    minimum_order_amount: '0',
                    average_preparation_time: '20',
                    is_main: false,
                },
                documentFile: null,
                submitting: false,
                submitError: '',
                fieldErrors: {},
                toast: { show: false, type: 'success', message: '' },

                async init() {
                    try {
                        const res = await window.axios.get(@js(route('restaurant.branches.index')), { headers });
                        this.canCreateBranch = Boolean(res.data?.meta?.can_create_branch);
                        this.quotaChecked = true;
                    } catch (e) {}
                },

                useBrowserLocation() {
                    if (!navigator.geolocation) {
                        this.toast = { show: true, type: 'error', message: 'Geolocation is not supported by your browser.' };
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.form.latitude = pos.coords.latitude.toFixed(6);
                            this.form.longitude = pos.coords.longitude.toFixed(6);
                            this.toast = { show: true, type: 'success', message: 'GPS coordinates filled.' };
                        },
                        () => {
                            this.toast = { show: true, type: 'error', message: 'Location permission denied or unavailable.' };
                        }
                    );
                },

                async submit() {
                    this.submitting = true;
                    this.submitError = '';
                    this.fieldErrors = {};

                    const fd = new FormData();
                    fd.append('name', this.form.name.trim());
                    fd.append('phone', this.form.phone.trim());
                    if (this.form.email.trim()) fd.append('email', this.form.email.trim());
                    fd.append('address', this.form.address.trim());
                    if (this.form.city.trim()) fd.append('city', this.form.city.trim());
                    if (this.form.township.trim()) fd.append('township', this.form.township.trim());
                    fd.append('latitude', String(this.form.latitude));
                    fd.append('longitude', String(this.form.longitude));
                    if (this.form.delivery_radius_km !== '') fd.append('delivery_radius_km', String(this.form.delivery_radius_km));
                    if (this.form.minimum_order_amount !== '') fd.append('minimum_order_amount', String(this.form.minimum_order_amount));
                    if (this.form.average_preparation_time !== '') fd.append('average_preparation_time', String(this.form.average_preparation_time));
                    fd.append('is_main', this.form.is_main ? '1' : '0');
                    if (this.documentFile) fd.append('business_document', this.documentFile);

                    try {
                        const res = await window.axios.post(@js(route('restaurant.branches.store')), fd, {
                            headers: { Accept: 'application/json', 'Content-Type': 'multipart/form-data' },
                        });
                        const id = res.data?.data?.id;
                        window.location.href = id ? showTemplate.replace('__ID__', encodeURIComponent(id)) : @js($branchesIndexUrl);
                    } catch (err) {
                        const errs = err?.response?.data?.errors || {};
                        Object.keys(errs).forEach((k) => { this.fieldErrors[k] = errs[k][0]; });
                        this.submitError = err?.response?.data?.message || 'Could not create branch.';
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
