@php
    $canManage = auth()->user()?->hasPermission('ai_assistant.manage') ?? false;
@endphp

<x-admin-layout title="AI Security & Operations Center — HuHu Admin">
    <div
        x-data="{
            endpoint: @js(route('admin.ai-alerts.index')),
            reviewTemplate: @js(route('admin.ai-alerts.review', ['event' => '__ID__'])),
            canManage: @js($canManage),
            events: [],
            health: null,
            meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
            filters: { severity: '', review_status: '' },
            loading: true,
            feedback: '',
            error: '',
            selectedEvent: null,
            reviewForm: { review_status: 'investigating', admin_notes: '' },
            busy: false,
            async init() {
                await this.load(1);
            },
            async load(page = 1) {
                this.loading = true;
                this.error = '';
                try {
                    const params = { page };
                    if (this.filters.severity) params.severity = this.filters.severity;
                    if (this.filters.review_status) params.review_status = this.filters.review_status;
                    const res = await window.adminHttp.get(this.endpoint, { params });
                    this.events = Array.isArray(res?.data) ? res.data : [];
                    this.meta = res?.meta || this.meta;
                    this.health = res?.health || null;
                } catch (e) {
                    this.error = e.message || 'Unable to load AI security events.';
                } finally {
                    this.loading = false;
                }
            },
            openReview(ev) {
                this.selectedEvent = ev;
                this.reviewForm = {
                    review_status: ev.review_status || 'investigating',
                    admin_notes: ev.admin_notes || '',
                };
                this.feedback = '';
                this.error = '';
            },
            async saveReview() {
                if (!this.canManage || !this.selectedEvent || this.busy) return;
                this.busy = true;
                this.error = '';
                this.feedback = '';
                try {
                    const url = this.reviewTemplate.replace('__ID__', this.selectedEvent.id);
                    await window.adminHttp.patch(url, this.reviewForm);
                    this.feedback = `Event ${this.selectedEvent.reference} updated.`;
                    this.selectedEvent = null;
                    await this.load(this.meta.current_page || 1);
                } catch (e) {
                    this.error = e.message || 'Unable to update security event.';
                } finally {
                    this.busy = false;
                }
            },
            severityClass(sev) {
                if (sev === 'critical') return 'bg-red-600 text-white border-red-700';
                if (sev === 'high') return 'bg-red-50 text-red-700 border-red-200';
                if (sev === 'medium') return 'bg-amber-50 text-amber-800 border-amber-200';
                return 'bg-neutral-100 text-neutral-700 border-neutral-200';
            }
        }"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#0E1117] via-[#131D26] to-[#0E1117] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(16,185,129,0.28),0_18px_36px_rgba(14,17,23,0.24)] border border-emerald-500/20">
            <div class="pointer-events-none absolute -top-20 -right-16 w-72 h-72 rounded-full bg-emerald-400/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-cyan-400/15 blur-3xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-500/15 border border-emerald-400/30 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-emerald-300 mb-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        AI Telemetry &amp; Guardrails
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">AI Security &amp; Operational Health</h1>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Monitor Groq provider availability, daily token budgets, and security/abuse escalations. API keys and raw secrets are never displayed here.</p>
                </div>
                <div class="flex flex-wrap gap-2.5 rounded-2xl bg-white/5 border border-white/10 p-2 backdrop-blur-sm shrink-0">
                    @if (Route::has('admin.support-tickets.index'))
                        <a href="{{ route('admin.support-tickets.index') }}" class="rounded-xl border border-white/15 bg-white/10 hover:bg-white/20 px-4 py-2.5 text-xs font-bold text-white transition-colors">Support Queue &rarr;</a>
                    @endif
                    <button type="button" @click="load(meta.current_page || 1)" class="rounded-xl bg-gradient-to-b from-emerald-400 to-emerald-500 hover:from-emerald-300 hover:to-emerald-400 px-4 py-2.5 text-xs font-extrabold text-[#0E1117] shadow-[0_3px_0_#047857] active:translate-y-0.5 transition-all">Refresh</button>
                </div>
            </div>
        </header>

        {{-- Operational Health Cards --}}
        <section x-show="health" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[26px] bg-gradient-to-b from-emerald-50/70 to-white border border-emerald-200 p-5 shadow-[0_5px_0_rgba(167,243,208,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-1 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-emerald-800">Assistant Status</div>
                <div class="mt-2 flex items-center gap-2">
                    <span class="rounded-full border px-2.5 py-0.5 text-xs font-extrabold" :class="health?.ai_enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'" x-text="health?.ai_enabled ? 'Enabled' : 'Disabled (Kill Switch)'"></span>
                </div>
                <div class="mt-2 text-xs text-[#666666]">
                    Model: <span class="font-mono font-bold text-[#171717]" x-text="health?.configured_model || '—'"></span>
                </div>
                <div class="text-[11px] text-[#777777]" x-text="(health?.api_key_configured ? 'API Key: Configured' : 'API Key: Missing') + ' • ' + (health?.escalation_email_configured ? 'Alert Email: Set' : 'Alert Email: Blank')"></div>
            </div>

            <div class="rounded-[26px] bg-gradient-to-b from-sky-50/70 to-white border border-sky-200 p-5 shadow-[0_5px_0_rgba(186,230,253,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-1 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-sky-800">Daily Token Usage</div>
                <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="Number(health?.tokens_today || 0).toLocaleString()"></div>
                <div class="mt-1 text-xs text-[#666666]" x-text="`of ${Number(health?.daily_token_budget || 0).toLocaleString()} budget (${health?.budget_utilization_pct ?? 0}%)`"></div>
                <div class="mt-1 text-[11px] text-[#777777]" x-text="`${health?.requests_today ?? 0} requests today`"></div>
            </div>

            <div class="rounded-[26px] bg-gradient-to-b from-rose-50/60 to-white border border-rose-200 p-5 shadow-[0_5px_0_rgba(254,205,211,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-1 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-rose-800">24h Provider Health</div>
                <div class="mt-2 font-display font-bold text-3xl" :class="(health?.failed_requests_24h || 0) > 0 ? 'text-red-700' : 'text-emerald-700'" x-text="`${health?.failed_requests_24h ?? 0} failed`"></div>
                <div class="mt-1 text-xs text-[#666666]" x-text="`${health?.rate_limited_24h ?? 0} rate-limited`"></div>
                <div class="text-[11px] text-[#777777]" x-text="health?.last_success_at ? 'Last OK: ' + window.adminFormatDateTime(health.last_success_at) : 'No successful calls yet'"></div>
            </div>

            <div class="rounded-[26px] bg-gradient-to-b from-amber-50/70 to-white border border-amber-200 p-5 shadow-[0_5px_0_rgba(253,230,138,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-1 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-amber-800">Open Security Alerts</div>
                <div class="mt-2 font-display font-bold text-3xl" :class="(health?.open_security_events || 0) > 0 ? 'text-red-700' : 'text-[#171717]'" x-text="health?.open_security_events ?? 0"></div>
                <div class="mt-1 text-xs text-[#666666]">New or investigating events</div>
            </div>
        </section>

        {{-- Filters --}}
        <form @submit.prevent="load(1)" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 shadow-sm flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Severity</label>
                <select x-model="filters.severity" @change="load(1)" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs">
                    <option value="">All Severities</option>
                    <option value="critical">Critical</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                    <option value="info">Info</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Review Status</label>
                <select x-model="filters.review_status" @change="load(1)" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs">
                    <option value="">All Review States</option>
                    <option value="new">New</option>
                    <option value="investigating">Investigating</option>
                    <option value="resolved">Resolved</option>
                    <option value="dismissed">Dismissed</option>
                </select>
            </div>
            <button type="button" @click="filters = { severity: '', review_status: '' }; load(1)" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Reset</button>
        </form>

        <div x-show="feedback" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" x-text="feedback"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="error"></div>

        <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div x-show="loading" class="p-8 text-center text-xs font-semibold text-[#777777]">Loading AI security events…</div>
            <div x-show="!loading && events.length === 0" x-cloak class="p-8 text-center text-xs text-[#777777]">No AI security events recorded.</div>
            <div x-show="!loading && events.length > 0" x-cloak class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                    <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                        <tr>
                            <th class="px-4 py-3 font-bold">Reference &amp; Time</th>
                            <th class="px-4 py-3 font-bold">Severity &amp; Category</th>
                            <th class="px-4 py-3 font-bold">Actor</th>
                            <th class="px-4 py-3 font-bold">Redacted Summary &amp; Action</th>
                            <th class="px-4 py-3 font-bold">Review</th>
                            @if ($canManage)
                                <th class="px-4 py-3 font-bold">Manage</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="ev in events" :key="ev.id">
                            <tr class="align-top hover:bg-[#FFFDF8]">
                                <td class="px-4 py-3">
                                    <div class="font-mono font-bold text-[#171717]" x-text="ev.reference"></div>
                                    <div class="text-[#777777]" x-text="window.adminFormatDateTime(ev.created_at)"></div>
                                </td>
                                <td class="px-4 py-3 space-y-1">
                                    <div><span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold uppercase" :class="severityClass(ev.severity)" x-text="ev.severity"></span></div>
                                    <div class="font-semibold text-[#171717]" x-text="window.adminLabel(ev.category)"></div>
                                </td>
                                <td class="px-4 py-3 text-[#777777]">
                                    <div class="font-semibold text-[#171717]" x-text="ev.user ? `${ev.user.name} (#${ev.user_id})` : 'Guest'"></div>
                                    <div x-show="ev.order?.order_number" x-text="`Order ${ev.order.order_number}`"></div>
                                    <div x-show="ev.email_sent_at" class="text-[11px] text-emerald-700 font-semibold">Alert email sent</div>
                                </td>
                                <td class="px-4 py-3 max-w-md">
                                    <div class="text-[#171717]" x-text="ev.redacted_summary"></div>
                                    <div class="mt-1 text-[11px] text-[#777777]" x-text="`Action: ${window.adminLabel(ev.action_taken)}`"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="window.adminStatusClass(ev.review_status)" x-text="window.adminLabel(ev.review_status)"></span>
                                    <div x-show="ev.admin_notes" class="mt-1 text-[11px] text-[#777777]" x-text="ev.admin_notes"></div>
                                </td>
                                @if ($canManage)
                                    <td class="px-4 py-3">
                                        <button type="button" @click="openReview(ev)" class="rounded-xl border border-[#171717] bg-[#FFFBE6] px-3 py-1.5 font-bold text-[#171717] hover:bg-[#FFD900]">Review</button>
                                    </td>
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Review Modal --}}
        @if ($canManage)
            <div x-show="selectedEvent" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-[#171717]/55" @click="selectedEvent = null"></div>
                <div class="relative w-full max-w-lg rounded-[28px] bg-white border border-[#ECE8DE] p-6 space-y-4 text-xs">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-lg text-[#171717]" x-text="selectedEvent ? `Review ${selectedEvent.reference}` : ''"></h2>
                        <button type="button" @click="selectedEvent = null">✕</button>
                    </div>
                    <form @submit.prevent="saveReview()" class="space-y-3">
                        <div>
                            <label class="block font-bold mb-1">Review Status</label>
                            <select x-model="reviewForm.review_status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2">
                                <option value="new">New</option>
                                <option value="investigating">Investigating</option>
                                <option value="resolved">Resolved</option>
                                <option value="dismissed">Dismissed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Investigation Notes</label>
                            <textarea rows="3" x-model="reviewForm.admin_notes" placeholder="Document findings or resolution steps..." class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2"></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="selectedEvent = null" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button>
                            <button type="submit" :disabled="busy" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Save Review</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
