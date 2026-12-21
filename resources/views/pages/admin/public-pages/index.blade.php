<x-admin-layout title="Public Pages — HuHu Admin">
    <div
        x-data="adminPublicPages(@js([
            'endpoint' => route('admin.public-pages.index'),
            'storeUrl' => route('admin.public-pages.store'),
            'showUrlTemplate' => route('admin.public-pages.show', ['publicPage' => '__ID__']),
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Public Pages &amp; Policies</h2>
                <p class="mt-1 text-sm text-[#777777]">Manage About, Privacy Policy, Terms &amp; Conditions, and Merchant Content Policy.</p>
            </div>
            <button type="button" @click="createOpen = !createOpen" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold">+ New Page</button>
        </header>

        <x-admin.feedback />

        <form x-show="createOpen" x-cloak @submit.prevent="createPage()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" required x-model="createForm.slug" placeholder="Slug (e.g. privacy-policy)" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                <input type="text" required x-model="createForm.title" placeholder="Title" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                <input type="text" required x-model="createForm.version" placeholder="Version (1.0.0)" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
            </div>
            <textarea rows="3" x-model="createForm.content" placeholder="Page content..." class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm"></textarea>
            <button type="submit" class="rounded-xl bg-[#FFD900] text-[#171717] px-4 py-2 text-xs font-extrabold">Create Page</button>
        </form>

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading public pages…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Title</th>
                            <th class="px-4 py-3 font-bold">Slug</th>
                            <th class="px-4 py-3 font-bold">Version</th>
                            <th class="px-4 py-3 font-bold">Published</th>
                            <th class="px-4 py-3 font-bold">Edit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                <td class="px-4 py-4 font-bold text-[#171717]" x-text="item.title"></td>
                                <td class="px-4 py-4 font-mono text-xs text-[#777777]" x-text="item.slug"></td>
                                <td class="px-4 py-4 text-xs text-[#171717]" x-text="item.version || '1.0.0'"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold" :class="item.is_published ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'" x-text="item.is_published ? 'Published' : 'Draft'"></span>
                                </td>
                                <td class="px-4 py-4">
                                    <a :href="showUrl(item)" class="text-xs font-bold underline decoration-[#FFD900] decoration-2">Edit &amp; FAQs</a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
