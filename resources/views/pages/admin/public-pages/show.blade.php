<x-admin-layout title="Edit Public Page — HuHu Admin">
    <div
        x-data="adminPublicPageEdit(@js([
            'endpoint' => route('admin.public-pages.show', ['publicPage' => $publicPageId]),
            'updateUrl' => route('admin.public-pages.update', ['publicPage' => $publicPageId]),
            'deleteUrl' => route('admin.public-pages.destroy', ['publicPage' => $publicPageId]),
            'faqStoreUrl' => route('admin.public-pages.faqs.store', ['publicPage' => $publicPageId]),
            'faqUpdateUrlTemplate' => route('admin.faqs.update', ['faq' => '__ID__']),
            'faqDeleteUrlTemplate' => route('admin.faqs.destroy', ['faq' => '__ID__']),
            'indexUrl' => route('admin.public-pages.index'),
        ]))"
        class="space-y-6"
    >
        <div>
            <a href="{{ route('admin.public-pages.index') }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Public Pages</a>
            <h2 class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="page?.title || 'Edit Public Page'"></h2>
        </div>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading page…</div>

        <div x-show="!loading && page" x-cloak class="space-y-6">
            <form @submit.prevent="updatePage()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Title *</label>
                        <input type="text" required x-model="pageForm.title" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Slug *</label>
                        <input type="text" required x-model="pageForm.slug" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Version *</label>
                        <input type="text" required x-model="pageForm.version" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Content</label>
                    <textarea rows="6" x-model="pageForm.content" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" x-model="pageForm.is_published" class="rounded border-[#CFC9BC]" />
                    <span>Published</span>
                </label>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <button type="submit" :disabled="busyKey !== null" class="rounded-xl bg-[#171717] text-[#FFD900] px-5 py-2.5 text-xs font-bold disabled:opacity-50">Save Page</button>
                    <button type="button" @click="deletePage()" :disabled="busyKey !== null" class="rounded-xl bg-red-600 text-white px-4 py-2.5 text-xs font-bold hover:bg-red-700 disabled:opacity-50">Delete Page</button>
                </div>
            </form>

            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <h3 class="font-display font-bold text-lg text-[#171717]">FAQs</h3>
                <template x-for="faq in (page?.faqs || [])" :key="faq.id">
                    <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="font-bold text-sm text-[#171717]" x-text="faq.question"></div>
                            <div class="text-xs text-[#777777]" x-text="faq.answer"></div>
                        </div>
                        <button type="button" @click="deleteFaq(faq)" :disabled="busyKey !== null" class="shrink-0 rounded-lg bg-red-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50">Delete</button>
                    </div>
                </template>
                <form @submit.prevent="createFaq()" class="space-y-2 pt-2">
                    <input type="text" required x-model="newFaq.question" placeholder="FAQ Question" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    <textarea rows="2" required x-model="newFaq.answer" placeholder="FAQ Answer" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm"></textarea>
                    <button type="submit" :disabled="busyKey === 'create-faq'" class="rounded-xl bg-[#FFD900] text-[#171717] px-4 py-2 text-xs font-extrabold disabled:opacity-50">Add FAQ</button>
                </form>
            </section>
        </div>
    </div>
</x-admin-layout>
