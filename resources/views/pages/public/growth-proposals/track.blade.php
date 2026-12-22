<x-public-layout title="Track Proposal — HuHu Growth Hub">
    <div
        x-data="{
            proposal: @js($proposal),
            submitting: false,
            error: '',
            notice: '',
            remarks: '',
            async uploadRevision() {
                const file = this.$refs.revDoc?.files?.[0];
                if (!file) {
                    this.error = 'Choose a PDF or DOCX file to upload.';
                    return;
                }
                this.submitting = true;
                this.error = '';
                this.notice = '';
                try {
                    const fd = new FormData();
                    fd.append('document', file);
                    if (this.remarks) fd.append('revision_remarks', this.remarks);
                    const res = await window.axios.post(@js(route('growth-proposals.track.revision', ['token' => $token])), fd, {
                        headers: { Accept: 'application/json' },
                    });
                    this.proposal = res.data?.data || this.proposal;
                    this.remarks = '';
                    if (this.$refs.revDoc) this.$refs.revDoc.value = '';
                    this.notice = 'Revised proposal document submitted. Status returned to Under Review.';
                } catch (err) {
                    const errs = err?.response?.data?.errors;
                    this.error = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to upload revision.');
                } finally {
                    this.submitting = false;
                }
            },
        }"
        class="max-w-3xl mx-auto py-10 px-4 space-y-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="inline-flex rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-mono font-bold text-[#171717]" x-text="proposal.reference_number"></span>
                <h1 class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="proposal.title"></h1>
                <p class="mt-1 text-sm text-[#777777]" x-text="proposal.business_name + ' • ' + String(proposal.proposal_type || '').replace(/_/g, ' ')"></p>
            </div>
            <span class="rounded-full bg-[#171717] text-[#FFD900] px-4 py-1.5 text-xs font-extrabold uppercase" x-text="String(proposal.status || '').replace(/_/g, ' ')"></span>
        </div>

        <div x-show="notice" x-cloak class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs font-bold text-emerald-800" x-text="notice"></div>
        <div x-show="error" x-cloak class="rounded-2xl bg-red-50 border border-red-200 p-4 text-xs font-bold text-red-700" x-text="error"></div>

        <section x-show="proposal.status === 'information_required'" x-cloak class="rounded-[24px] bg-[#FFFBE6] border border-[#FFD900] p-6 space-y-4">
            <h2 class="font-display font-bold text-lg text-[#171717]">Additional Information / Revision Requested</h2>
            <form @submit.prevent="uploadRevision()" class="space-y-3">
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Revision Remarks (Optional)</label>
                    <textarea rows="2" x-model="remarks" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Revised Document (PDF or DOCX, max 10 MB) *</label>
                    <input x-ref="revDoc" type="file" required accept=".pdf,.docx" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-xs" />
                </div>
                <button type="submit" :disabled="submitting" class="rounded-xl bg-[#171717] text-[#FFD900] px-5 py-2.5 text-xs font-bold">
                    <span x-text="submitting ? 'Uploading…' : 'Submit Revised Document'"></span>
                </button>
            </form>
        </section>

        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 space-y-4">
            <h2 class="font-display font-bold text-lg text-[#171717]">Status Timeline &amp; Feedback</h2>
            <div class="space-y-3">
                <template x-for="(item, idx) in (proposal.timeline || [])" :key="idx">
                    <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold uppercase text-[#171717]" x-text="String(item.new_status || '').replace(/_/g, ' ')"></span>
                            <span class="text-[#777777]" x-text="item.created_at ? new Date(item.created_at).toLocaleString() : ''"></span>
                        </div>
                        <p x-show="item.applicant_feedback" class="text-[#555555]" x-text="item.applicant_feedback"></p>
                    </div>
                </template>
            </div>
        </section>

        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 space-y-3">
            <h2 class="font-display font-bold text-lg text-[#171717]">Submitted Document Versions</h2>
            <div class="space-y-2">
                <template x-for="doc in (proposal.documents || [])" :key="doc.version_number">
                    <div class="flex items-center justify-between rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] px-4 py-2.5 text-xs">
                        <div>
                            <span class="font-bold text-[#171717]" x-text="'v' + doc.version_number + ' — ' + doc.original_filename"></span>
                            <span x-show="doc.revision_remarks" class="block text-[#777777]" x-text="doc.revision_remarks"></span>
                        </div>
                        <span class="text-[#777777]" x-text="doc.uploaded_at ? new Date(doc.uploaded_at).toLocaleDateString() : ''"></span>
                    </div>
                </template>
            </div>
        </section>
    </div>
</x-public-layout>
