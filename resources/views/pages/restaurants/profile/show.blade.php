@php
    $editUrl = route('restaurant.pages.profile.edit');
    $branchesUrl = route('restaurant.pages.branches.index');
    $subscriptionsUrl = route('restaurant.pages.subscriptions.index');
    $mediaUploadUrl = route('restaurant.profile.media.update');
    $initialLogoUrl = $profile->logoUrl();
    $initialCoverUrl = $profile->coverImageUrl();
@endphp

<x-restaurant-layout title="Store Profile — HuHu Partner" active-nav="profile">
    <div x-data="huhuRestaurantStoreProfile()" class="max-w-4xl mx-auto space-y-6">
        <x-restaurant-toast model="toast" />

        {{-- Store Profile Header --}}
        <section class="rounded-[30px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] shadow-[0_6px_0_rgba(232,224,204,0.85),0_18px_36px_rgba(23,23,23,0.07)] overflow-hidden">
            {{-- Cover Banner with Upload / Replace / Remove Controls --}}
            <div class="relative h-40 sm:h-48 bg-gradient-to-br from-[#FFF066] via-[#FFD900] to-[#F5B800] overflow-hidden">
                <div class="pointer-events-none absolute -top-16 -left-10 w-56 h-56 rounded-full bg-white/30 blur-2xl"></div>
                <div class="pointer-events-none absolute -bottom-16 right-16 w-56 h-56 rounded-full bg-[#FF665F]/20 blur-2xl"></div>
                <template x-if="coverUrl">
                    <button
                        type="button"
                        @click="openLightbox(coverUrl, @js($profile->name).' — Cover Banner')"
                        class="block w-full h-full cursor-zoom-in focus:outline-none"
                        title="Click to view cover banner"
                    >
                        <img :src="coverUrl" alt="{{ $profile->name }} cover" class="w-full h-full object-cover" />
                    </button>
                </template>

                {{-- Cover Action Controls --}}
                <div class="absolute top-3 right-3 flex flex-wrap items-center gap-2 z-10">
                    <label
                        class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-[#171717]/85 hover:bg-[#171717] text-[#FFD900] backdrop-blur-xs px-3 py-1.5 text-xs font-bold shadow-sm transition-colors"
                        :class="uploadingCover ? 'opacity-60 pointer-events-none' : ''"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                        </svg>
                        <span x-text="uploadingCover ? 'Uploading...' : (coverUrl ? 'Change Cover' : 'Upload Cover')"></span>
                        <input
                            x-ref="coverInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                            @change="uploadMedia('cover_image', $event)"
                            class="sr-only"
                        />
                    </label>
                    <button
                        x-show="coverUrl"
                        x-cloak
                        type="button"
                        @click="removeMedia('remove_cover_image')"
                        :disabled="uploadingCover"
                        class="rounded-xl bg-white/90 hover:bg-[#FF665F] hover:text-white text-[#D9382F] px-3 py-1.5 text-xs font-bold shadow-sm transition-colors disabled:opacity-50"
                    >
                        Remove Cover
                    </button>
                </div>
            </div>

            <div class="px-6 sm:px-8 pb-7">
                <div class="pt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4 min-w-0">
                        {{-- Store Logo Avatar with Click-to-View & Upload Trigger --}}
                        <div class="relative shrink-0 -mt-14 sm:-mt-16 z-10 self-start">
                            <div class="w-24 h-24 rounded-3xl bg-[#171717] text-[#FFD900] border-4 border-white shadow-sm font-display font-bold text-3xl flex items-center justify-center uppercase overflow-hidden">
                                <template x-if="logoUrl">
                                    <button
                                        type="button"
                                        @click="openLightbox(logoUrl, @js($profile->name).' — Store Logo')"
                                        class="w-full h-full block cursor-zoom-in focus:outline-none"
                                        title="Click to view store logo"
                                    >
                                        <img :src="logoUrl" alt="{{ $profile->name }}" class="w-full h-full object-cover" />
                                    </button>
                                </template>
                                <template x-if="!logoUrl">
                                    <span>{{ substr($profile->name ?? 'R', 0, 1) }}</span>
                                </template>
                            </div>

                            {{-- Camera Overlay Button on Logo --}}
                            <label
                                class="cursor-pointer absolute -bottom-1.5 -right-1.5 w-8 h-8 rounded-xl bg-[#FFD900] hover:bg-[#F5CE00] border-2 border-white text-[#171717] inline-flex items-center justify-center shadow-sm transition-colors"
                                :class="uploadingLogo ? 'opacity-60 pointer-events-none' : ''"
                                title="Upload or change store logo"
                                aria-label="Upload store logo"
                            >
                                <svg x-show="!uploadingLogo" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                                </svg>
                                <svg x-show="uploadingLogo" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                                <input
                                    x-ref="logoInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                    @change="uploadMedia('logo', $event)"
                                    class="sr-only"
                                />
                            </label>
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717] leading-tight">{{ $profile->name }}</h1>
                                <x-restaurant-status-badge :status="$profile->approval_status" />
                            </div>
                            <p class="mt-0.5 text-xs sm:text-sm text-[#777777]">Slug: {{ $profile->slug }}</p>
                        </div>
                    </div>

                    <a href="{{ $editUrl }}" class="self-start sm:self-center shrink-0 inline-flex items-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-extrabold text-xs sm:text-sm px-5 py-3 shadow-[0_4px_0_#000] active:translate-y-0.5 transition-all">
                        Owner Account Settings
                    </a>
                </div>

                {{-- Logo Upload Quick Actions + Error Banner --}}
                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    <label
                        class="cursor-pointer inline-flex items-center gap-1.5 rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] px-3.5 py-1.5 text-xs font-bold text-[#171717] transition-colors"
                        :class="uploadingLogo ? 'opacity-60 pointer-events-none' : ''"
                    >
                        <span x-text="uploadingLogo ? 'Uploading Logo...' : (logoUrl ? 'Change Store Logo' : 'Upload Store Logo')"></span>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                            @change="uploadMedia('logo', $event)"
                            class="sr-only"
                        />
                    </label>
                    <button
                        x-show="logoUrl"
                        x-cloak
                        type="button"
                        @click="removeMedia('remove_logo')"
                        :disabled="uploadingLogo"
                        class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/30 hover:bg-[#FF665F] hover:text-white px-3.5 py-1.5 text-xs font-bold text-[#D9382F] transition-colors disabled:opacity-50"
                    >
                        Remove Logo
                    </button>
                    <span class="text-[11px] text-[#777777]">JPG, JPEG, PNG, or WEBP &bull; Max 2MB</span>
                </div>

                <div
                    x-show="mediaError"
                    x-cloak
                    role="alert"
                    class="mt-3 rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]"
                    x-text="mediaError"
                ></div>

                @if ($profile->description)
                    <p class="mt-5 text-sm text-[#171717]/85 leading-relaxed">{{ $profile->description }}</p>
                @endif

                <div class="mt-5 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                    <strong class="text-[#171717]">Store Branding &amp; Verification:</strong> You can upload or replace your Store Logo and Cover Banner directly above. Verified business details (restaurant name, commission rate, and KYC documents) remain managed by platform administrators.
                </div>

                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Store Phone</div>
                        <div class="mt-1 font-bold text-[#171717]">{{ $profile->phone ?: 'Not set' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Store Email</div>
                        <div class="mt-1 font-bold text-[#171717] truncate">{{ $profile->email ?: 'Not set' }}</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Commission Rate</div>
                        <div class="mt-1 font-display font-bold text-[#171717]">{{ number_format((float) $profile->commission_rate, 2) }}%</div>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Verification Docs</div>
                        <div class="mt-1 font-bold text-[#171717]">
                            {{ ($profile->nrc_number || $profile->business_document) ? 'Submitted' : 'None on file' }}
                        </div>
                    </div>
                </div>

                @if ($profile->cuisineCategories->isNotEmpty())
                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#777777]">Cuisines:</span>
                        @foreach ($profile->cuisineCategories as $cuisine)
                            <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-0.5 text-xs font-bold text-[#171717]">{{ $cuisine->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Owner Account Summary --}}
        <section class="rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-6 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Owner Account</h2>
                    <p class="text-xs text-[#777777]">Manage your personal login name, email, verified phone, and password.</p>
                </div>
                <a href="{{ $editUrl }}" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] text-[#171717] text-xs font-bold px-4 py-2 transition-colors">
                    Edit Account
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Owner Name</div>
                    <div class="mt-1 font-bold text-[#171717]">{{ $user->name }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Login Email</div>
                    <div class="mt-1 font-bold text-[#171717] truncate">{{ $user->email }}</div>
                </div>
                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Account Phone</div>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="font-bold text-[#171717]">{{ $user->phone ?: 'Not set' }}</span>
                        @if ($user->phone_verified_at)
                            <span class="rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold">Verified</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-[#ECE8DE] flex flex-wrap gap-3">
                <a href="{{ $branchesUrl }}" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2">Manage Branches</a>
                <a href="{{ $subscriptionsUrl }}" class="rounded-xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717] text-[#171717] text-xs font-bold px-4 py-2">Subscriptions &amp; Policy</a>
            </div>
        </section>

        <x-restaurant-image-lightbox show="lightboxOpen" src="lightboxSrc" title="lightboxTitle" />
    </div>

    <script>
        window.huhuRestaurantStoreProfile = function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken };
            const uploadUrl = @js($mediaUploadUrl);
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const maxFileSizeBytes = 2 * 1024 * 1024;

            return {
                logoUrl: @js($initialLogoUrl),
                coverUrl: @js($initialCoverUrl),
                uploadingLogo: false,
                uploadingCover: false,
                mediaError: '',
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,
                lightboxOpen: false,
                lightboxSrc: '',
                lightboxTitle: '',

                openLightbox(src, title) {
                    if (!src) return;
                    this.lightboxSrc = src;
                    this.lightboxTitle = title || 'Store Photo';
                    this.lightboxOpen = true;
                },

                notify(type, message) {
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toast = { show: true, type, message };
                    this.toastTimer = setTimeout(() => {
                        this.toast.show = false;
                    }, 4000);
                },

                async uploadMedia(field, event) {
                    const file = event.target.files?.[0];
                    event.target.value = '';
                    if (!file) return;

                    this.mediaError = '';

                    if (!allowedTypes.includes(file.type)) {
                        this.mediaError = 'Photo must be a JPG, JPEG, PNG, or WEBP file.';
                        return;
                    }

                    if (file.size > maxFileSizeBytes) {
                        this.mediaError = 'Photo must not exceed 2MB.';
                        return;
                    }

                    const isLogo = field === 'logo';
                    if (isLogo) this.uploadingLogo = true;
                    else this.uploadingCover = true;

                    try {
                        const fd = new FormData();
                        fd.append(field, file);

                        const res = await window.axios.post(uploadUrl, fd, { headers });
                        const data = res.data?.data || {};
                        if ('logo_url' in data) this.logoUrl = data.logo_url;
                        if ('cover_image_url' in data) this.coverUrl = data.cover_image_url;

                        this.notify('success', isLogo ? 'Store logo updated successfully.' : 'Cover banner updated successfully.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.mediaError = errs
                            ? Object.values(errs).flat()[0]
                            : (err?.response?.data?.message || 'Unable to upload image.');
                    } finally {
                        if (isLogo) this.uploadingLogo = false;
                        else this.uploadingCover = false;
                    }
                },

                async removeMedia(flag) {
                    this.mediaError = '';
                    const isLogo = flag === 'remove_logo';
                    if (isLogo) this.uploadingLogo = true;
                    else this.uploadingCover = true;

                    try {
                        const res = await window.axios.post(uploadUrl, { [flag]: true }, { headers });
                        const data = res.data?.data || {};
                        if ('logo_url' in data) this.logoUrl = data.logo_url;
                        if ('cover_image_url' in data) this.coverUrl = data.cover_image_url;

                        this.notify('success', isLogo ? 'Store logo removed.' : 'Cover banner removed.');
                    } catch (err) {
                        this.mediaError = err?.response?.data?.message || 'Unable to remove image.';
                    } finally {
                        if (isLogo) this.uploadingLogo = false;
                        else this.uploadingCover = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
