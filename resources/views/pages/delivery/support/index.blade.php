<x-delivery-layout title="Rider Support — HuHu Rider" active-nav="support">
    <div x-data="huhuRiderSupport()" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Header --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="space-y-2 max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] shadow-xs">
                        <span>Operations Helpdesk</span>
                    </span>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-white">
                        Rider <span class="text-[#FFD900]">Support Tickets</span>
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed">
                        Report trip issues, request vehicle or document updates, or follow up with operations support.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10 p-2.5 flex flex-wrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="openCreateModal()"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#FFD900] hover:bg-[#FFE64D] text-[#171717] px-4 py-2.5 text-xs font-extrabold shadow-xs transition-all cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>New Support Ticket</span>
                    </button>

                    <button
                        type="button"
                        @click="load(true)"
                        :disabled="loading"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white px-4 py-2.5 text-xs font-extrabold transition-all disabled:opacity-60 cursor-pointer"
                    >
                        <span x-text="loading ? 'Refreshing...' : 'Refresh'"></span>
                    </button>
                </div>
            </div>
        </section>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        <div x-show="loading && tickets.length === 0" class="space-y-4">
            <div class="h-36 rounded-[26px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        <div x-show="!loading && tickets.length === 0" x-cloak>
            <x-delivery-empty-state
                title="No support tickets yet"
                description="Need help with an order, COD payout, or rider profile update? Open a support ticket and our team will reply here."
            >
                <x-slot:actions>
                    <button type="button" @click="openCreateModal()" class="rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold">
                        Create Support Ticket
                    </button>
                </x-slot:actions>
            </x-delivery-empty-state>
        </div>

        {{-- Ticket List & Threads --}}
        <div x-show="tickets.length > 0" x-cloak class="space-y-4">
            <template x-for="ticket in tickets" :key="ticket.id">
                <article class="rounded-[28px] bg-white border border-[#EAE0C5] p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_16px_32px_-16px_rgba(23,23,23,0.1)] hover:-translate-y-0.5 hover:border-[#FFD900] transition-all space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display font-bold text-lg text-[#171717]" x-text="ticket.subject"></span>
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="statusBadgeClass(ticket.status)" x-text="String(ticket.status || 'open').replace(/_/g, ' ')"></span>
                                <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-0.5 text-[11px] font-bold uppercase text-[#555555]" x-text="ticket.priority || 'normal'"></span>
                                <span x-show="ticket.order_id" class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold text-[#171717]" x-text="'Order #' + ticket.order_id"></span>
                            </div>
                            <p class="text-xs text-[#777777]" x-text="'Ticket #' + ticket.id + ' • Opened ' + formatDateTime(ticket.created_at)"></p>
                        </div>
                    </div>

                    <p class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs sm:text-sm text-[#333333] leading-relaxed whitespace-pre-line" x-text="ticket.description"></p>

                    {{-- Conversation Messages --}}
                    <div x-show="Array.isArray(ticket.messages) && ticket.messages.length > 0" class="space-y-2.5 pl-3 border-l-2 border-[#FFD900]">
                        <template x-for="msg in ticket.messages" :key="msg.id">
                            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-extrabold text-[#171717]" x-text="msg.sender?.name || 'Support'"></span>
                                    <span class="text-[11px] text-[#777777]" x-text="formatDateTime(msg.created_at)"></span>
                                </div>
                                <p class="text-[#333333] whitespace-pre-line" x-text="msg.message"></p>
                            </div>
                        </template>
                    </div>

                    {{-- Reply Form --}}
                    <form
                        x-show="ticket.status !== 'closed'"
                        @submit.prevent="sendReply(ticket)"
                        class="flex flex-col sm:flex-row gap-2.5 pt-2 border-t border-[#F2EFE8]"
                    >
                        <input
                            type="text"
                            x-model.trim="replyDrafts[ticket.id]"
                            maxlength="2000"
                            placeholder="Write a reply to support..."
                            aria-label="Reply to ticket"
                            class="flex-1 rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs font-medium text-[#171717]"
                        />
                        <button
                            type="submit"
                            :disabled="replyingId === ticket.id || !(replyDrafts[ticket.id] || '').trim()"
                            class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                        >
                            <span x-text="replyingId === ticket.id ? 'Sending...' : 'Send Reply'"></span>
                        </button>
                    </form>
                </article>
            </template>
        </div>

        {{-- New Support Ticket Modal --}}
        <x-delivery-modal
            show="createModal.open"
            title="New Rider Support Ticket"
            description="Submit an issue to HuHu Operations. Optionally attach one of your assigned orders."
            close-action="closeCreateModal()"
        >
            <div class="space-y-4">
                <div>
                    <label for="ticket-subject" class="block text-xs font-bold text-[#171717] mb-1.5">Subject</label>
                    <input
                        id="ticket-subject"
                        type="text"
                        maxlength="255"
                        x-model.trim="createModal.subject"
                        placeholder="e.g., Customer address unreachable or vehicle update"
                        class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm text-[#171717]"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="ticket-priority" class="block text-xs font-bold text-[#171717] mb-1.5">Priority</label>
                        <select
                            id="ticket-priority"
                            x-model="createModal.priority"
                            class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs font-bold text-[#171717]"
                        >
                            <option value="low">Low</option>
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>

                    <div>
                        <label for="ticket-order" class="block text-xs font-bold text-[#171717] mb-1.5">Related Order (Optional)</label>
                        <select
                            id="ticket-order"
                            x-model="createModal.order_id"
                            class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs font-semibold text-[#171717]"
                        >
                            <option value="">None (General Inquiry)</option>
                            <template x-for="d in deliveries" :key="d.id">
                                <option :value="d.order?.id || ''" x-text="(d.order?.order_number || ('Order #' + d.order?.id)) + ' — ' + (d.order?.branch?.name || '')"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="ticket-description" class="block text-xs font-bold text-[#171717] mb-1.5">Description</label>
                    <textarea
                        id="ticket-description"
                        rows="4"
                        maxlength="2000"
                        x-model.trim="createModal.description"
                        placeholder="Describe what happened and how operations can help..."
                        class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-xs text-[#171717]"
                    ></textarea>
                </div>

                <div x-show="createModal.error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3 text-xs font-bold text-[#D9382F]" x-text="createModal.error"></div>
            </div>

            <x-slot:footer>
                <button type="button" @click="closeCreateModal()" :disabled="creating" class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2.5 text-xs font-bold text-[#171717]">
                    Cancel
                </button>
                <button
                    type="button"
                    @click="submitTicket()"
                    :disabled="creating || !createModal.subject || !createModal.description"
                    class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-5 py-2.5 text-xs font-extrabold disabled:opacity-50"
                >
                    <span x-text="creating ? 'Submitting...' : 'Submit Ticket'"></span>
                </button>
            </x-slot:footer>
        </x-delivery-modal>
    </div>

    <script>
        window.huhuRiderSupport = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                creating: false,
                replyingId: null,
                error: '',
                tickets: [],
                deliveries: [],
                replyDrafts: {},
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,
                createModal: {
                    open: false,
                    subject: '',
                    description: '',
                    priority: 'normal',
                    order_id: '',
                    error: '',
                },

                init() {
                    this.load(false);
                },

                async load(showToast = false) {
                    this.loading = true;
                    this.error = '';
                    try {
                        const [ticketsRes, deliveriesRes] = await Promise.all([
                            window.axios.get(@js(route('support-tickets.index')), { headers }),
                            window.axios.get(@js(route('delivery.deliveries.index')), { headers }),
                        ]);
                        this.tickets = Array.isArray(ticketsRes.data?.data) ? ticketsRes.data.data : [];
                        this.deliveries = Array.isArray(deliveriesRes.data?.data) ? deliveriesRes.data.data : [];
                        if (showToast) this.notify('Support tickets refreshed.', 'success');
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load support tickets.';
                    } finally {
                        this.loading = false;
                    }
                },

                openCreateModal() {
                    this.createModal = {
                        open: true,
                        subject: '',
                        description: '',
                        priority: 'normal',
                        order_id: '',
                        error: '',
                    };
                },

                closeCreateModal() {
                    if (this.creating) return;
                    this.createModal.open = false;
                },

                async submitTicket() {
                    if (this.creating) return;
                    this.creating = true;
                    this.createModal.error = '';
                    try {
                        const payload = {
                            subject: this.createModal.subject,
                            description: this.createModal.description,
                            priority: this.createModal.priority || 'normal',
                        };
                        if (this.createModal.order_id) {
                            payload.order_id = Number(this.createModal.order_id);
                        }
                        await window.axios.post(@js(route('support-tickets.store')), payload, { headers });
                        this.createModal.open = false;
                        await this.load(false);
                        this.notify('Support ticket submitted.', 'success');
                    } catch (err) {
                        this.createModal.error = err?.response?.data?.message || 'Unable to create support ticket.';
                    } finally {
                        this.creating = false;
                    }
                },

                async sendReply(ticket) {
                    const message = (this.replyDrafts[ticket.id] || '').trim();
                    if (!message || this.replyingId) return;
                    this.replyingId = ticket.id;
                    try {
                        await window.axios.post(
                            `/support-tickets/${encodeURIComponent(ticket.id)}/reply`,
                            { message },
                            { headers }
                        );
                        this.replyDrafts[ticket.id] = '';
                        await this.load(false);
                        this.notify('Reply sent.', 'success');
                    } catch (err) {
                        this.notify(err?.response?.data?.message || 'Unable to send reply.', 'error');
                    } finally {
                        this.replyingId = null;
                    }
                },

                formatDateTime(iso) {
                    if (!iso) return '';
                    const d = new Date(iso);
                    return Number.isNaN(d.getTime()) ? '' : d.toLocaleString();
                },

                statusBadgeClass(status) {
                    const s = String(status || '').toLowerCase();
                    if (s === 'open') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
                    if (s === 'in_progress') return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
                    return 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]';
                },

                notify(message, type = 'success') {
                    this.toast = { show: true, type, message };
                    if (this.toastTimer) window.clearTimeout(this.toastTimer);
                    this.toastTimer = window.setTimeout(() => {
                        this.toast.show = false;
                    }, 4000);
                },
            };
        };
    </script>
</x-delivery-layout>
