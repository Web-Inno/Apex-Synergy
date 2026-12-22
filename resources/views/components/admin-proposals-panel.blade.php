<div
    x-data="{
        proposals: [],
        displays: [],
        summary: {},
        filters: { q: '', status: '', proposal_type: '', origin: '' },
        loading: false,
        notice: '',
        error: '',
        selected: null,
        reviewForm: { status: 'under_review', internal_note: '', applicant_feedback: '' },
        agreementForm: { agreement_reference: '', agreement_summary: '', agreed_duration: '', internal_remarks: '' },
        displayForm: { proposal_id: '', display_type: 'advertisement', title: '', description: '', business_name: '', destination_url: '', placement: 'homepage_banner', priority: 10, starts_at: '', ends_at: '', is_enabled: true },
        init() {
            this.load();
        },
        async load() {
            this.loading = true;
            try {
                const [pRes, dRes] = await Promise.all([
                    window.axios.get(@js(route('admin.growth.proposals.index')), { params: this.filters, headers: { Accept: 'application/json' } }),
                    window.axios.get(@js(route('admin.growth.displays.index')), { headers: { Accept: 'application/json' } }),
                ]);
                this.proposals = pRes.data?.data?.data || [];
                this.summary = pRes.data?.summary || {};
                this.displays = dRes.data?.data?.data || [];
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to load proposals.';
            } finally {
                this.loading = false;
            }
        },
        async openDetail(p) {
            const res = await window.axios.get(`/admin/growth/proposals/${p.id}`, { headers: { Accept: 'application/json' } });
            this.selected = res.data?.data || p;
            this.reviewForm = { status: this.selected.status === 'submitted' ? 'under_review' : this.selected.status, internal_note: '', applicant_feedback: '' };
            this.displayForm.proposal_id = this.selected.id;
            this.displayForm.business_name = this.selected.business_name;
            this.displayForm.title = this.selected.title;
        },
        async submitReview() {
            if (!this.selected) return;
            this.error = ''; this.notice = '';
            try {
                await window.axios.patch(`/admin/growth/proposals/${this.selected.id}/review`, this.reviewForm, { headers: { Accept: 'application/json' } });
                this.notice = 'Proposal review updated.';
                await this.openDetail(this.selected);
                await this.load();
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to update review.';
            }
        },
        async confirmAgreement() {
            if (!this.selected) return;
            this.error = ''; this.notice = '';
            try {
                const fd = new FormData();
                Object.entries(this.agreementForm).forEach(([k, v]) => { if (v) fd.append(k, v); });
                const doc = this.$refs.agreementDoc?.files?.[0];
                if (doc) fd.append('supporting_document', doc);
                await window.axios.post(`/admin/growth/proposals/${this.selected.id}/confirm-agreement`, fd, { headers: { Accept: 'application/json' } });
                this.notice = 'Agreement confirmed manually.';
                await this.openDetail(this.selected);
                await this.load();
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to confirm agreement.';
            }
        },
        async createDisplay() {
            const img = this.$refs.displayImg?.files?.[0];
            if (!img) { this.error = 'Attach a display image (JPG/PNG/WebP).'; return; }
            this.error = ''; this.notice = '';
            try {
                const fd = new FormData();
                Object.entries(this.displayForm).forEach(([k, v]) => {
                    if (k === 'is_enabled') fd.append(k, v ? '1' : '0');
                    else if (v !== null && v !== '') fd.append(k, v);
                });
                fd.append('image', img);
                await window.axios.post(@js(route('admin.growth.displays.store')), fd, { headers: { Accept: 'application/json' } });
                this.notice = 'Public display created.';
                await this.load();
            } catch (e) {
                this.error = e?.response?.data?.message || 'Unable to create public display.';
            }
        },
        async toggleDisplay(d) {
            await window.axios.patch(`/admin/growth/displays/${d.id}/toggle`, { is_enabled: !d.is_enabled }, { headers: { Accept: 'application/json' } });
            await this.load();
        },
    }"
    class="space-y-6"
>
    <div x-show="notice" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-800" x-text="notice"></div>
    <div x-show="error" x-cloak class="rounded-2xl border border-red-200 bg-red-50 p-3 text-xs font-bold text-red-700" x-text="error"></div>

    {{-- Summary Counts --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 text-xs">
        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3.5"><div class="text-[#777777]">Total</div><div class="mt-1 font-display font-bold text-xl" x-text="summary.total_proposals ?? 0"></div></div>
        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3.5"><div class="text-[#777777]">Pending Review</div><div class="mt-1 font-display font-bold text-xl" x-text="summary.pending_review ?? 0"></div></div>
        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3.5"><div class="text-[#777777]">Info Required</div><div class="mt-1 font-display font-bold text-xl" x-text="summary.information_required ?? 0"></div></div>
        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3.5"><div class="text-[#777777]">Negotiating</div><div class="mt-1 font-display font-bold text-xl" x-text="summary.negotiating ?? 0"></div></div>
        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3.5"><div class="text-[#777777]">Agreements</div><div class="mt-1 font-display font-bold text-xl text-emerald-700" x-text="summary.successful_agreements ?? 0"></div></div>
        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3.5"><div class="text-[#777777]">Active Displays</div><div class="mt-1 font-display font-bold text-xl" x-text="summary.active_public_displays ?? 0"></div></div>
        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3.5"><div class="text-[#777777]">Expired Displays</div><div class="mt-1 font-display font-bold text-xl" x-text="summary.expired_public_displays ?? 0"></div></div>
    </div>

    {{-- Proposals Table --}}
    <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <input type="search" x-model="filters.q" placeholder="Search ref, business, title…" class="rounded-xl border border-[#DCD6C8] px-3 py-1.5 text-xs" />
            <select x-model="filters.status" class="rounded-xl border border-[#DCD6C8] px-3 py-1.5 text-xs">
                <option value="">All Statuses</option>
                <option value="submitted">Submitted</option>
                <option value="under_review">Under Review</option>
                <option value="information_required">Information Required</option>
                <option value="accepted_for_negotiation">Accepted for Negotiation</option>
                <option value="negotiating">Negotiating</option>
                <option value="agreement_successful">Agreement Successful</option>
                <option value="rejected">Rejected</option>
            </select>
            <button type="button" @click="load()" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-1.5 text-xs font-bold">Filter</button>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                    <tr>
                        <th class="px-3 py-2.5">Reference</th>
                        <th class="px-3 py-2.5">Business</th>
                        <th class="px-3 py-2.5">Title</th>
                        <th class="px-3 py-2.5">Type</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ECE8DE]">
                    <template x-for="p in proposals" :key="p.id">
                        <tr>
                            <td class="px-3 py-2.5 font-mono font-bold" x-text="p.reference_number"></td>
                            <td class="px-3 py-2.5" x-text="p.business_name"></td>
                            <td class="px-3 py-2.5 font-semibold" x-text="p.title"></td>
                            <td class="px-3 py-2.5 capitalize" x-text="String(p.proposal_type || '').replace(/_/g, ' ')"></td>
                            <td class="px-3 py-2.5"><span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2 py-0.5 font-bold uppercase" x-text="String(p.status || '').replace(/_/g, ' ')"></span></td>
                            <td class="px-3 py-2.5 text-right"><button type="button" @click="openDetail(p)" class="rounded-lg bg-[#171717] text-[#FFD900] px-3 py-1 font-bold">Review</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Selected Proposal Review, Agreement & Display Creator --}}
    <div x-show="selected" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-5">
        <div class="flex items-start justify-between">
            <div>
                <div class="font-mono text-xs font-bold text-[#777777]" x-text="selected?.reference_number"></div>
                <h3 class="font-display font-bold text-xl text-[#171717]" x-text="selected?.title"></h3>
                <p class="text-xs text-[#555555]" x-text="selected?.business_name + ' • ' + selected?.contact_name + ' (' + selected?.email + ')'"></p>
            </div>
            <button type="button" @click="selected = null" class="text-xs font-bold text-[#777777]">Close ✕</button>
        </div>

        <div class="space-y-1 text-xs">
            <div class="font-bold uppercase text-[#777777]">Documents (Private Storage)</div>
            <template x-for="doc in (selected?.documents || [])" :key="doc.id">
                <div class="flex items-center justify-between rounded-lg bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-2">
                    <span x-text="'v' + doc.version_number + ' — ' + doc.original_filename"></span>
                    <a :href="`/admin/growth/proposals/${selected.id}/documents/${doc.id}`" class="font-bold underline">Download</a>
                </div>
            </template>
        </div>

        <form @submit.prevent="submitReview()" class="grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-[#ECE8DE] pt-4 text-xs">
            <div>
                <label class="block font-bold uppercase text-[#777777] mb-1">Transition To Status</label>
                <select x-model="reviewForm.status" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                    <option value="under_review">Under Review</option>
                    <option value="information_required">Information Required</option>
                    <option value="accepted_for_negotiation">Accepted for Negotiation</option>
                    <option value="negotiating">Negotiating</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div>
                <label class="block font-bold uppercase text-[#777777] mb-1">Internal Note (Admin Only)</label>
                <input type="text" x-model="reviewForm.internal_note" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" />
            </div>
            <div class="sm:col-span-2">
                <label class="block font-bold uppercase text-[#777777] mb-1">Applicant-Visible Feedback</label>
                <input type="text" x-model="reviewForm.applicant_feedback" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" />
            </div>
            <div><button type="submit" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 font-bold">Save Review Transition</button></div>
        </form>

        <form x-show="selected?.status === 'negotiating'" @submit.prevent="confirmAgreement()" class="grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-[#ECE8DE] pt-4 text-xs">
            <h4 class="sm:col-span-2 font-display font-bold text-base text-[#171717]">Manual Agreement Confirmation (Outside System)</h4>
            <input type="text" x-model="agreementForm.agreement_reference" placeholder="Agreement Reference (Optional)" class="rounded-xl border border-[#DCD6C8] px-3 py-2" />
            <input type="text" required x-model="agreementForm.agreed_duration" placeholder="Agreed Display Duration (e.g. 30 days)" class="rounded-xl border border-[#DCD6C8] px-3 py-2" />
            <textarea required rows="2" x-model="agreementForm.agreement_summary" placeholder="Agreement Summary *" class="sm:col-span-2 rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea>
            <input x-ref="agreementDoc" type="file" accept=".pdf,.docx" class="sm:col-span-2 text-xs" />
            <div><button type="submit" class="rounded-xl bg-emerald-600 text-white px-4 py-2 font-bold">Confirm Successful Agreement</button></div>
        </form>

        <form x-show="selected?.status === 'agreement_successful'" @submit.prevent="createDisplay()" class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-t border-[#ECE8DE] pt-4 text-xs">
            <h4 class="sm:col-span-3 font-display font-bold text-base text-[#171717]">Configure Public Display</h4>
            <select x-model="displayForm.display_type" class="rounded-xl border border-[#DCD6C8] px-3 py-2">
                <option value="advertisement">Advertisement</option>
                <option value="sponsor">Sponsor</option>
                <option value="collaboration">Collaboration</option>
                <option value="business_partner">Business Partner</option>
            </select>
            <select x-model="displayForm.placement" class="rounded-xl border border-[#DCD6C8] px-3 py-2">
                <option value="homepage_banner">Homepage Banner</option>
                <option value="homepage_sponsor">Homepage Sponsor</option>
                <option value="homepage_collaboration">Homepage Collaboration</option>
                <option value="public_promotional">Public Promotional</option>
            </select>
            <input type="number" min="0" x-model="displayForm.priority" placeholder="Priority" class="rounded-xl border border-[#DCD6C8] px-3 py-2" />
            <input type="text" required x-model="displayForm.title" placeholder="Display Title *" class="rounded-xl border border-[#DCD6C8] px-3 py-2" />
            <input type="datetime-local" required x-model="displayForm.starts_at" class="rounded-xl border border-[#DCD6C8] px-3 py-2" />
            <input type="datetime-local" required x-model="displayForm.ends_at" class="rounded-xl border border-[#DCD6C8] px-3 py-2" />
            <input type="url" x-model="displayForm.destination_url" placeholder="Destination URL (Optional)" class="rounded-xl border border-[#DCD6C8] px-3 py-2" />
            <input x-ref="displayImg" type="file" required accept=".jpg,.jpeg,.png,.webp" class="sm:col-span-2 text-xs" />
            <div><button type="submit" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 font-bold">Publish Display</button></div>
        </form>
    </div>

    {{-- Public Displays List & ON/OFF Toggle --}}
    <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
        <h3 class="font-display font-bold text-lg text-[#171717]">Scheduled Public Displays</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                    <tr>
                        <th class="px-3 py-2.5">Title</th>
                        <th class="px-3 py-2.5">Placement</th>
                        <th class="px-3 py-2.5">Schedule</th>
                        <th class="px-3 py-2.5">Effective Status</th>
                        <th class="px-3 py-2.5 text-right">ON/OFF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ECE8DE]">
                    <template x-for="d in displays" :key="d.id">
                        <tr>
                            <td class="px-3 py-2.5 font-bold" x-text="d.title"></td>
                            <td class="px-3 py-2.5" x-text="d.placement"></td>
                            <td class="px-3 py-2.5" x-text="(d.starts_at ? new Date(d.starts_at).toLocaleDateString() : '') + ' – ' + (d.ends_at ? new Date(d.ends_at).toLocaleDateString() : '')"></td>
                            <td class="px-3 py-2.5 uppercase font-bold" x-text="d.effective_status"></td>
                            <td class="px-3 py-2.5 text-right">
                                <button type="button" @click="toggleDisplay(d)" :class="d.is_enabled ? 'bg-emerald-600 text-white' : 'bg-neutral-200 text-[#171717]'" class="rounded-lg px-3 py-1 font-bold" x-text="d.is_enabled ? 'ON' : 'OFF'"></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
