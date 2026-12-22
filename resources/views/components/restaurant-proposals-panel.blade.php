<div
    x-data="{
        items: [],
        loading: false,
        error: '',
        notice: '',
        submitting: false,
        revisingId: null,
        revisionRemarks: '',
        form: {
            business_name: @js(auth()->user()?->restaurantProfile?->name ?? ''),
            contact_name: @js(auth()->user()?->name ?? ''),
            email: @js(auth()->user()?->email ?? ''),
            phone: @js(auth()->user()?->restaurantProfile?->phone ?? auth()->user()?->phone ?? ''),
            website: '',
            proposal_type: 'advertisement',
            title: '',
            summary: '',
        },
        init() {
            this.load();
        },
        async load() {
            this.loading = true;
            try {
                const res = await window.axios.get(@js(route('restaurant.proposals.index')), { headers: { Accept: 'application/json' } });
                this.items = res.data?.data || [];
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to load proposals.';
            } finally {
                this.loading = false;
            }
        },
        async submitProposal() {
            const file = this.$refs.proposalDoc?.files?.[0];
            if (!file) { this.error = 'Attach a PDF or DOCX proposal document (max 10 MB).'; return; }
            this.submitting = true; this.error = ''; this.notice = '';
            try {
                const fd = new FormData();
                Object.entries(this.form).forEach(([k, v]) => { if (v) fd.append(k, v); });
                fd.append('document', file);
                await window.axios.post(@js(route('restaurant.proposals.store')), fd, { headers: { Accept: 'application/json' } });
                this.form.title = ''; this.form.summary = '';
                if (this.$refs.proposalDoc) this.$refs.proposalDoc.value = '';
                this.notice = 'Proposal submitted successfully!';
                await this.load();
            } catch (e) {
                const errs = e?.response?.data?.errors;
                this.error = errs ? Object.values(errs).flat()[0] : (e?.response?.data?.message || 'Unable to submit proposal.');
            } finally {
                this.submitting = false;
            }
        },
        async submitRevision(proposalId) {
            const input = document.getElementById('rest-rev-doc-' + proposalId);
            const file = input?.files?.[0];
            if (!file) { this.error = 'Choose a PDF or DOCX file to upload.'; return; }
            this.submitting = true; this.error = ''; this.notice = '';
            try {
                const fd = new FormData();
                fd.append('document', file);
                if (this.revisionRemarks) fd.append('revision_remarks', this.revisionRemarks);
                await window.axios.post(`/restaurant/proposals/${proposalId}/revision`, fd, { headers: { Accept: 'application/json' } });
                this.revisingId = null; this.revisionRemarks = '';
                this.notice = 'Revised document uploaded. Proposal returned to Under Review.';
                await this.load();
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to upload revision.';
            } finally {
                this.submitting = false;
            }
        },
    }"
    class="space-y-6"
>
    <div x-show="notice" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-800" x-text="notice"></div>
    <div x-show="error" x-cloak class="rounded-2xl border border-red-200 bg-red-50 p-3 text-xs font-bold text-red-700" x-text="error"></div>

    <form @submit.prevent="submitProposal()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
        <h3 class="font-display font-bold text-lg text-[#171717]">Submit Growth Proposal (Advertisement / Sponsorship / Collaboration)</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Proposal Type *</label>
                <select x-model="form.proposal_type" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs">
                    <option value="advertisement">Advertisement</option>
                    <option value="sponsorship">Sponsorship</option>
                    <option value="collaboration">Collaboration</option>
                    <option value="business_partnership">Business Partnership</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Title *</label>
                <input type="text" required maxlength="200" x-model="form.title" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Summary (Optional)</label>
                <input type="text" maxlength="2000" x-model="form.summary" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Proposal Document (PDF/DOCX, max 10 MB) *</label>
                <input x-ref="proposalDoc" type="file" required accept=".pdf,.docx" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs" />
            </div>
        </div>
        <button type="submit" :disabled="submitting" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 text-xs font-bold">Submit Proposal</button>
    </form>

    <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
        <h3 class="font-display font-bold text-lg text-[#171717]">My Growth Proposals</h3>
        <div x-show="loading" class="text-xs text-[#777777]">Loading proposals…</div>
        <div x-show="!loading && items.length === 0" class="text-xs text-[#777777]">No proposals submitted yet.</div>
        <div class="space-y-3">
            <template x-for="p in items" :key="p.id">
                <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-2 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-[#171717]" x-text="p.reference_number"></span>
                            <span class="ml-2 font-bold text-[#171717]" x-text="p.title"></span>
                        </div>
                        <span class="rounded-full bg-[#171717] text-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold uppercase" x-text="String(p.status || '').replace(/_/g, ' ')"></span>
                    </div>
                    <template x-for="doc in (p.documents || [])" :key="doc.id">
                        <div class="flex items-center justify-between text-[11px] text-[#555555]">
                            <span x-text="'v' + doc.version_number + ': ' + doc.original_filename"></span>
                            <a :href="`/restaurant/proposals/${p.id}/documents/${doc.id}`" class="font-bold text-[#171717] underline">Download</a>
                        </div>
                    </template>
                    <div x-show="p.status === 'information_required'" class="pt-2 border-t border-[#ECE8DE] space-y-2">
                        <input :id="'rest-rev-doc-' + p.id" type="file" accept=".pdf,.docx" class="text-xs" />
                        <input type="text" x-model="revisionRemarks" placeholder="Revision remarks (optional)" class="w-full rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs" />
                        <button type="button" @click="submitRevision(p.id)" class="rounded-lg bg-[#171717] text-[#FFD900] px-3 py-1.5 text-xs font-bold">Upload Revised Document</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
