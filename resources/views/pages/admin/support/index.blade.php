@php
    $canManage = auth()->user()?->hasPermission('support.manage') ?? false;
@endphp

<x-admin-layout title="Customer Support Queue — HuHu Admin">
    <div
        x-data="{
            endpoint: @js(route('admin.support-tickets.index')),
            replyTemplate: @js(route('support-tickets.reply', ['supportTicket' => '__ID__'])),
            statusTemplate: @js(route('support-tickets.status', ['supportTicket' => '__ID__'])),
            canManage: @js($canManage),
            tickets: [],
            counts: { open: 0, in_progress: 0, resolved: 0, closed: 0 },
            meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
            filters: { status: '', priority: '', q: '' },
            loading: true,
            feedback: '',
            error: '',
            selectedTicket: null,
            replyText: '',
            busy: false,
            async init() {
                await this.load(1);
            },
            async load(page = 1) {
                this.loading = true;
                this.error = '';
                try {
                    const params = { page };
                    if (this.filters.status) params.status = this.filters.status;
                    if (this.filters.priority) params.priority = this.filters.priority;
                    if (this.filters.q.trim()) params.q = this.filters.q.trim();
                    const res = await window.adminHttp.get(this.endpoint, { params });
                    this.tickets = Array.isArray(res?.data) ? res.data : [];
                    this.meta = res?.meta || this.meta;
                    this.counts = res?.counts || this.counts;
                    if (this.selectedTicket) {
                        const refreshed = this.tickets.find((t) => t.id === this.selectedTicket.id);
                        if (refreshed) this.selectedTicket = refreshed;
                    }
                } catch (e) {
                    this.error = e.message || 'Unable to load support tickets.';
                } finally {
                    this.loading = false;
                }
            },
            openTicket(ticket) {
                this.selectedTicket = ticket;
                this.replyText = '';
                this.feedback = '';
                this.error = '';
            },
            async sendReply() {
                if (!this.selectedTicket || !this.replyText.trim() || this.busy) return;
                this.busy = true;
                this.error = '';
                this.feedback = '';
                try {
                    const url = this.replyTemplate.replace('__ID__', this.selectedTicket.id);
                    await window.adminHttp.post(url, { message: this.replyText.trim() });
                    this.replyText = '';
                    this.feedback = 'Reply sent to customer.';
                    await this.load(this.meta.current_page || 1);
                } catch (e) {
                    this.error = e.message || 'Unable to send reply.';
                } finally {
                    this.busy = false;
                }
            },
            async updateStatus(ticket, nextStatus) {
                if (!this.canManage || !ticket || this.busy) return;
                this.busy = true;
                this.error = '';
                this.feedback = '';
                try {
                    const url = this.statusTemplate.replace('__ID__', ticket.id);
                    await window.adminHttp.patch(url, { status: nextStatus });
                    this.feedback = `Ticket #${ticket.id} marked as ${window.adminLabel(nextStatus)}.`;
                    await this.load(this.meta.current_page || 1);
                } catch (e) {
                    this.error = e.message || 'Unable to update ticket status.';
                } finally {
                    this.busy = false;
                }
            }
        }"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Helpdesk &amp; Escalations
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Customer Support Queue</h1>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Review customer complaints and AI-escalated support tickets, reply directly, and track resolution status.</p>
                </div>
                <button type="button" @click="load(meta.current_page || 1)" class="self-start sm:self-center rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] px-5 py-3 text-xs font-extrabold text-[#171717] shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all shrink-0">Refresh Queue</button>
            </div>
        </header>

        {{-- Summary Counters --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[26px] bg-gradient-to-b from-amber-50/70 to-white border border-amber-200 p-5 shadow-[0_5px_0_rgba(253,230,138,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-amber-800">Open Tickets</div>
                <div class="mt-1.5 font-display font-bold text-3xl text-amber-800" x-text="counts.open ?? 0"></div>
            </div>
            <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">In Progress</div>
                <div class="mt-1.5 font-display font-bold text-3xl text-[#171717]" x-text="counts.in_progress ?? 0"></div>
            </div>
            <div class="rounded-[26px] bg-gradient-to-b from-emerald-50/70 to-white border border-emerald-200 p-5 shadow-[0_5px_0_rgba(167,243,208,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Resolved</div>
                <div class="mt-1.5 font-display font-bold text-3xl text-emerald-700" x-text="counts.resolved ?? 0"></div>
            </div>
            <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-5 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.05)] hover:-translate-y-0.5 transition-all">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Closed</div>
                <div class="mt-1.5 font-display font-bold text-3xl text-[#777777]" x-text="counts.closed ?? 0"></div>
            </div>
        </div>

        {{-- Filters --}}
        <form @submit.prevent="load(1)" class="admin-filter-panel !space-y-0 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Search</label>
                <input type="search" x-model="filters.q" placeholder="Subject or summary" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Status</label>
                <select x-model="filters.status" @change="load(1)" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs">
                    <option value="">All Statuses</option>
                    <option value="open">Open</option>
                    <option value="in_progress">In Progress</option>
                    <option value="resolved">Resolved</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Priority</label>
                <select x-model="filters.priority" @change="load(1)" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs">
                    <option value="">All Priorities</option>
                    <option value="urgent">Urgent</option>
                    <option value="high">High</option>
                    <option value="normal">Normal</option>
                    <option value="low">Low</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-white">Filter</button>
                <button type="button" @click="filters = { status: '', priority: '', q: '' }; load(1)" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Reset</button>
            </div>
        </form>

        <div x-show="feedback" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" x-text="feedback"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="error"></div>

        <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div x-show="loading" class="p-8 text-center text-xs font-semibold text-[#777777]">Loading support tickets…</div>
            <div x-show="!loading && tickets.length === 0" x-cloak class="p-8 text-center text-xs text-[#777777]">No support tickets match the current filter.</div>
            <div x-show="!loading && tickets.length > 0" x-cloak class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                    <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                        <tr>
                            <th class="px-4 py-3 font-bold">Ticket</th>
                            <th class="px-4 py-3 font-bold">Customer &amp; Order</th>
                            <th class="px-4 py-3 font-bold">Priority</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Created</th>
                            <th class="px-4 py-3 font-bold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="ticket in tickets" :key="ticket.id">
                            <tr class="align-top hover:bg-[#FFFDF8]">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#171717]" x-text="`#${ticket.id} — ${ticket.subject}`"></div>
                                    <div class="text-[#777777] line-clamp-2 max-w-md" x-text="ticket.description"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#171717]" x-text="ticket.user?.name || `User #${ticket.user_id}`"></div>
                                    <div class="text-[#777777]" x-text="ticket.order?.order_number ? `Order ${ticket.order.order_number}` : 'No linked order'"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold uppercase" :class="ticket.priority === 'urgent' || ticket.priority === 'high' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-amber-50 text-amber-800 border-amber-200'" x-text="ticket.priority"></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="window.adminStatusClass(ticket.status)" x-text="window.adminLabel(ticket.status)"></span>
                                </td>
                                <td class="px-4 py-3 text-[#777777]" x-text="window.adminFormatDateTime(ticket.created_at)"></td>
                                <td class="px-4 py-3">
                                    <button type="button" @click="openTicket(ticket)" class="rounded-xl border border-[#171717] bg-[#FFFBE6] px-3 py-1.5 font-bold text-[#171717] hover:bg-[#FFD900]">Inspect &amp; Reply</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Ticket Detail & Reply Modal --}}
        <div x-show="selectedTicket" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/55" @click="selectedTicket = null"></div>
            <div class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-[28px] bg-white border border-[#ECE8DE] p-6 space-y-4 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]" x-text="selectedTicket ? `Ticket #${selectedTicket.id}: ${selectedTicket.subject}` : ''"></h2>
                        <p class="text-[#777777]" x-text="selectedTicket ? `${selectedTicket.user?.name || 'Customer'} • ${selectedTicket.order?.order_number ? 'Order ' + selectedTicket.order.order_number : 'General Support'}` : ''"></p>
                    </div>
                    <button type="button" @click="selectedTicket = null" class="p-1.5 text-[#777777]">✕</button>
                </div>

                <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 whitespace-pre-line text-[#171717]" x-text="selectedTicket?.description"></div>

                <div x-show="canManage" class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-[#777777]">Update Status:</span>
                    <template x-for="st in ['open', 'in_progress', 'resolved', 'closed']" :key="st">
                        <button
                            type="button"
                            @click="updateStatus(selectedTicket, st)"
                            :disabled="busy || selectedTicket?.status === st"
                            :class="selectedTicket?.status === st ? 'bg-[#FFD900] text-[#171717]' : 'bg-white border border-[#DCD6C8] text-[#171717] hover:bg-[#FFFBE6]'"
                            class="rounded-lg px-2.5 py-1 font-bold disabled:opacity-60"
                            x-text="window.adminLabel(st)"
                        ></button>
                    </template>
                </div>

                <div class="space-y-2 border-t border-[#ECE8DE] pt-3">
                    <div class="font-bold text-[#171717]">Conversation History (<span x-text="selectedTicket?.messages?.length ?? 0"></span>)</div>
                    <div class="space-y-2 max-h-48 overflow-y-auto">
                        <template x-for="msg in (selectedTicket?.messages || [])" :key="msg.id">
                            <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3">
                                <div class="flex justify-between text-[11px] text-[#777777]">
                                    <span class="font-bold text-[#171717]" x-text="msg.sender?.name || 'User'"></span>
                                    <span x-text="window.adminFormatDateTime(msg.created_at)"></span>
                                </div>
                                <div class="mt-1 text-[#171717] whitespace-pre-line" x-text="msg.message"></div>
                            </div>
                        </template>
                    </div>
                </div>

                <form x-show="canManage" @submit.prevent="sendReply()" class="space-y-2 border-t border-[#ECE8DE] pt-3">
                    <label class="block font-bold text-[#171717]">Reply to Customer</label>
                    <textarea rows="3" required x-model="replyText" placeholder="Write a helpful response..." class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2"></textarea>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="selectedTicket = null" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Close</button>
                        <button type="submit" :disabled="busy" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Send Reply</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
