<x-admin-layout title="Site Settings — HuHu Admin">
    <div
        x-data="adminSettings(@js([
            'endpoint' => route('admin.settings.index'),
            'upsertUrl' => route('admin.settings.upsert'),
            'logoEndpoint' => route('admin.settings.logo.upload'),
        ]))"
        class="space-y-6"
    >
        <header>
            <h2 class="font-display font-bold text-2xl text-[#171717]">Site Settings</h2>
            <p class="mt-1 text-sm text-[#777777]">Manage site identity, contact info, and logo.</p>
        </header>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading settings…</div>

        <div x-show="!loading" x-cloak class="space-y-5">
            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                <h3 class="font-display font-bold text-base text-[#171717]">Brand Logo</h3>
                <div class="flex flex-wrap items-center gap-3">
                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="onLogoChange($event)" class="text-xs text-[#777777]" />
                    <button type="button" @click="uploadLogo()" :disabled="logoBusy" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 text-xs font-bold">Upload Logo</button>
                </div>
            </section>

            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                <template x-for="item in items" :key="item.key">
                    <div class="border-b border-[#ECE8DE] pb-4 last:border-b-0 last:pb-0 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-bold uppercase tracking-wider text-[#171717]" x-text="item.key"></label>
                            <button type="button" @click="saveSetting(item)" :disabled="busyKey === `setting-${item.key}`" class="rounded-lg bg-[#FFD900] px-3 py-1 text-xs font-extrabold text-[#171717]">Save</button>
                        </div>
                        <template x-if="item.key === 'social_links'">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <input type="url" x-model="drafts[item.key].facebook" placeholder="Facebook URL" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                                <input type="url" x-model="drafts[item.key].instagram" placeholder="Instagram URL" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                                <input type="url" x-model="drafts[item.key].tiktok" placeholder="TikTok URL" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                            </div>
                        </template>
                        <template x-if="item.key !== 'social_links'">
                            <input type="text" x-model="drafts[item.key]" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-sm" />
                        </template>
                    </div>
                </template>
            </section>
        </div>
    </div>
</x-admin-layout>
