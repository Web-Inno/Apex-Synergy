<x-admin-layout title="Public Pages — HuHu Admin">
    <div
        x-data="adminPublicPages(@js([
            'endpoint' => route('admin.public-pages.index'),
            'storeUrl' => route('admin.public-pages.store'),
            'showUrlTemplate' => route('admin.public-pages.show', ['publicPage' => '__ID__']),
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#161926] via-[#212538] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(129,140,248,0.28),0_18px_36px_rgba(22,25,38,0.22)] border border-indigo-400/20">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-indigo-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-indigo-400/15 border border-indigo-300/30 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-indigo-200 mb-2">
                        CMS &amp; Legal Publishing
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Public Pages &amp; Policies</h2>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Manage About, Privacy Policy, Terms &amp; Conditions, and Merchant Content Policy.</p>
                </div>
                <button type="button" @click="createOpen = !createOpen" class="self-start sm:self-center rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all shrink-0">+ New Page</button>
            </div>
        </header>

        <x-admin.feedback />

        <form x-show="createOpen" x-cloak @submit.prevent="createPage()" class="admin-card p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" required x-model="createForm.slug" placeholder="Slug (e.g. privacy-policy)" class="admin-input" />
                <input type="text" required x-model="createForm.title" placeholder="Title" class="admin-input" />
                <input type="text" required x-model="createForm.version" placeholder="Version (1.0.0)" class="admin-input" />
            </div>
            <textarea rows="3" x-model="createForm.content" placeholder="Page content..." class="admin-textarea"></textarea>
            <button type="submit" class="admin-btn admin-btn-accent">Create Page</button>
        </form>

        <div x-show="loading" x-cloak class="admin-loading-state">Loading public pages…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Version</th>
                            <th>Published</th>
                            <th>Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                <td class="font-bold text-[#171717]" x-text="item.title"></td>
                                <td class="font-mono text-xs text-[#777777]" x-text="item.slug"></td>
                                <td class="text-xs font-semibold text-[#171717]" x-text="item.version || '1.0.0'"></td>
                                <td>
                                    <span class="admin-badge" :class="item.is_published ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'" x-text="item.is_published ? 'Published' : 'Draft'"></span>
                                </td>
                                <td>
                                    <a :href="showUrl(item)" class="admin-btn admin-btn-xs admin-btn-soft">Edit &amp; FAQs</a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
