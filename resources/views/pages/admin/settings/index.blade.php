<x-admin-layout title="Site Settings — HuHu Admin">
    <div
        x-data="adminSettings(@js([
            'endpoint' => route('admin.settings.index'),
            'upsertUrl' => route('admin.settings.upsert'),
            'logoEndpoint' => route('admin.settings.logo.upload'),
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#FFF066] via-[#FFD900] to-[#F5B800] border-2 border-white/90 text-[#171717] p-6 sm:p-8 shadow-[0_7px_0_#D4A500,0_18px_36px_rgba(23,23,23,0.12)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-white/35 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/20 blur-2xl"></div>
            <div class="relative z-10">
                <div class="inline-flex items-center gap-2 rounded-full bg-[#171717] px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                    Brand Studio &amp; Configuration
                </div>
                <h2 class="font-display font-bold text-2xl sm:text-4xl text-[#171717] tracking-tight">Site Settings</h2>
                <p class="mt-1.5 text-sm font-medium text-[#171717]/80">Manage site identity, contact info, social channels, and platform logo.</p>
            </div>
        </header>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="admin-loading-state">Loading settings…</div>

        <div x-show="!loading" x-cloak class="space-y-5">
            <section class="admin-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display font-bold text-lg text-[#171717]">Brand Logo</h3>
                        <p class="text-xs text-[#777777]">Upload a crisp JPG, PNG, or WEBP mark for the platform header and emails.</p>
                    </div>
                </div>
                <div class="rounded-2xl border-2 border-dashed border-[#DCD6C8] bg-[#FFFDF8] p-4 flex flex-wrap items-center justify-between gap-3">
                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="onLogoChange($event)" class="text-xs font-semibold text-[#555555]" />
                    <button type="button" @click="uploadLogo()" :disabled="logoBusy" class="admin-btn admin-btn-primary">Upload Logo</button>
                </div>
            </section>

            <section class="admin-card p-6 space-y-5">
                <template x-for="item in items" :key="item.key">
                    <div class="border-b border-[#ECE8DE] pb-5 last:border-b-0 last:pb-0 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-extrabold uppercase tracking-wider text-[#171717]" x-text="item.key"></label>
                            <button type="button" @click="saveSetting(item)" :disabled="busyKey === `setting-${item.key}`" class="admin-btn admin-btn-sm admin-btn-accent">Save</button>
                        </div>
                        <template x-if="item.key === 'social_links'">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <input type="url" x-model="drafts[item.key].facebook" placeholder="Facebook URL" class="admin-input text-xs" />
                                <input type="url" x-model="drafts[item.key].instagram" placeholder="Instagram URL" class="admin-input text-xs" />
                                <input type="url" x-model="drafts[item.key].tiktok" placeholder="TikTok URL" class="admin-input text-xs" />
                            </div>
                        </template>
                        <template x-if="item.key !== 'social_links'">
                            <input type="text" x-model="drafts[item.key]" class="admin-input" />
                        </template>
                    </div>
                </template>
            </section>
        </div>
    </div>
</x-admin-layout>
