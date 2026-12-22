@php
    $proposalUser = auth()->user();
    $isAdminUser = $proposalUser?->isAdminStaff() ?? false;
    $prefillUser = ($proposalUser && ! $isAdminUser) ? $proposalUser : null;
@endphp

<x-public-layout title="Submit Business Proposal — HuHu Growth Hub">
    <div
        x-data="{
            submitting: false,
            error: '',
            submitted: null,
            trackingUrl: '',
            form: {
                business_name: @js($prefillUser?->restaurantProfile?->name ?? ''),
                contact_name: @js($prefillUser?->name ?? ''),
                email: @js($prefillUser?->email ?? ''),
                phone: @js($prefillUser?->restaurantProfile?->phone ?? $prefillUser?->phone ?? ''),
                website: '',
                proposal_type: 'advertisement',
                title: '',
                summary: '',
                remarks: '',
            },
            async submit() {
                const file = this.$refs.doc?.files?.[0];
                if (!file) {
                    this.error = 'Please attach a PDF or DOCX proposal document (max 10 MB).';
                    return;
                }
                this.submitting = true;
                this.error = '';
                try {
                    const fd = new FormData();
                    Object.entries(this.form).forEach(([k, v]) => {
                        if (v !== null && v !== '') fd.append(k, v);
                    });
                    fd.append('document', file);
                    const res = await window.axios.post(@js(route('growth-proposals.store')), fd, {
                        headers: { Accept: 'application/json' },
                    });
                    this.submitted = res.data?.data || null;
                    this.trackingUrl = res.data?.tracking_url || '';
                } catch (err) {
                    const errs = err?.response?.data?.errors;
                    this.error = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Unable to submit proposal.');
                } finally {
                    this.submitting = false;
                }
            },
        }"
        class="max-w-3xl mx-auto py-10 px-4 space-y-6"
    >
        <div>
            <div class="mb-4">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 rounded-xl border border-[#DCD6C8] bg-white hover:bg-[#FFFBE6] px-4 py-2 text-xs font-bold text-[#171717] transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Back to Home</span>
                </a>
            </div>
            <span class="inline-flex rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-xs font-extrabold text-[#171717]">Growth Hub</span>
            <h1 class="mt-2 font-display font-bold text-3xl text-[#171717]">Submit a Business Proposal</h1>
            <p class="mt-1 text-sm text-[#777777]">Partner with HuHu for advertisements, sponsorships, collaborations, or business partnerships. Upload your proposal document (PDF or DOCX, max 10 MB).</p>
        </div>

        <section x-show="submitted" x-cloak class="rounded-[28px] bg-white border border-emerald-200 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-800" x-text="submitted?.reference_number"></div>
            <h2 class="font-display font-bold text-2xl text-[#171717]">Proposal Submitted Successfully</h2>
            <p class="text-sm text-[#555555]">Your proposal is now in <strong>Submitted</strong> status. Save your reference number and secure tracking link below (also sent to your email).</p>
            <div x-show="trackingUrl" class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2 text-xs">
                <div class="font-bold text-[#171717]">Secure Guest Tracking Link</div>
                <a :href="trackingUrl" class="block font-mono text-blue-700 underline break-all" x-text="trackingUrl"></a>
            </div>
        </section>

        <form x-show="!submitted" @submit.prevent="submit()" class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-4">
            <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-3.5 text-xs font-bold text-red-700" x-text="error"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Business / Company Name *</label>
                    <input type="text" required maxlength="150" x-model="form.business_name" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                </div>
                @if (! $isAdminUser)
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Contact Person Name *</label>
                        <input type="text" required maxlength="150" x-model="form.contact_name" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Email Address *</label>
                        <input type="email" required maxlength="150" x-model="form.email" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Phone Number *</label>
                        <input type="text" required maxlength="40" x-model="form.phone" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Proposal Type *</label>
                    <select x-model="form.proposal_type" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                        <option value="advertisement">Advertisement</option>
                        <option value="sponsorship">Sponsorship</option>
                        <option value="collaboration">Collaboration</option>
                        <option value="business_partnership">Business Partnership</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Company Website (Optional)</label>
                    <input type="url" maxlength="255" x-model="form.website" placeholder="https://example.com" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Proposal Title *</label>
                <input type="text" required maxlength="200" x-model="form.title" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Short Summary (Optional)</label>
                <textarea rows="3" maxlength="2000" x-model="form.summary" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Additional Remarks (Optional)</label>
                <textarea rows="2" maxlength="1000" x-model="form.remarks" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Proposal Document (PDF or DOCX, max 10 MB) *</label>
                <input x-ref="doc" type="file" required accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-xs" />
            </div>

            <div class="pt-2">
                <button type="submit" :disabled="submitting" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-6 py-3 text-sm font-bold disabled:opacity-50">
                    <span x-text="submitting ? 'Submitting…' : 'Submit Proposal'"></span>
                </button>
            </div>
        </form>
    </div>
</x-public-layout>
