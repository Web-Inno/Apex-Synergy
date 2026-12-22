<x-customer-layout title="Refunds & Receiving Accounts — HuHu" active-nav="orders">
    <div
        x-data="{
            refunds: [],
            destinations: [],
            eligibleOrders: [],
            methods: [],
            loading: true,
            submitting: false,
            savingDest: false,
            error: '',
            notice: '',
            form: {
                order_id: '',
                refund_type: 'general',
                order_item_id: '',
                quantity: 1,
                amount: '',
                reason: 'Wrong or missing item',
                refund_method: 'manual_transfer',
                customer_refund_destination_id: '',
            },
            destForm: {
                payment_method_id: '',
                account_holder_name: '',
                receiving_phone: '',
                bank_account_number: '',
                is_default: false,
                qr_image: null,
            },
            init() {
                this.load();
            },
            async load() {
                this.loading = true;
                this.error = '';
                try {
                    const res = await window.axios.get(@js(route('customer.refunds.index')), { headers: { Accept: 'application/json' } });
                    const data = res.data?.data || {};
                    this.refunds = data.refunds || [];
                    this.destinations = data.destinations || [];
                    this.eligibleOrders = data.eligible_orders || [];
                    this.methods = data.payment_methods || [];
                    if (!this.destForm.payment_method_id && this.methods[0]) {
                        this.destForm.payment_method_id = String(this.methods[0].id);
                    }
                    if (!this.form.customer_refund_destination_id && this.destinations[0]) {
                        this.form.customer_refund_destination_id = String(this.destinations[0].id);
                    }
                } catch (e) {
                    this.error = e?.response?.data?.message || 'Unable to load refund data.';
                } finally {
                    this.loading = false;
                }
            },
            selectedOrder() {
                return this.eligibleOrders.find((o) => String(o.id) === String(this.form.order_id)) || null;
            },
            selectedItem() {
                const order = this.selectedOrder();
                if (!order) return null;
                return (order.items || []).find((i) => String(i.id) === String(this.form.order_item_id)) || null;
            },
            onOrderChange() {
                const order = this.selectedOrder();
                if (!order) return;
                this.form.order_item_id = '';
                this.form.quantity = 1;
                this.form.amount = String(order.remaining_refundable);
                this.form.refund_method = order.supports_original_refund ? 'original_payment' : 'manual_transfer';
            },
            onItemChange() {
                const item = this.selectedItem();
                if (!item) return;
                const qty = Math.min(Number(this.form.quantity || 1), item.remaining_quantity || 1);
                this.form.quantity = qty;
                const order = this.selectedOrder();
                const computed = Math.min(item.unit_price * qty, order ? order.remaining_refundable : item.unit_price * qty);
                this.form.amount = String(Math.round(computed * 100) / 100);
            },
            async submitRefund() {
                this.submitting = true;
                this.error = '';
                this.notice = '';
                try {
                    const payload = {
                        order_id: Number(this.form.order_id),
                        refund_type: this.form.refund_type,
                        amount: Number(this.form.amount),
                        reason: this.form.reason,
                        refund_method: this.form.refund_method,
                    };
                    if (this.form.refund_type === 'item') {
                        payload.order_item_id = Number(this.form.order_item_id);
                        payload.quantity = Number(this.form.quantity);
                    }
                    if (this.form.refund_method === 'manual_transfer') {
                        payload.customer_refund_destination_id = Number(this.form.customer_refund_destination_id);
                    }
                    const res = await window.axios.post(@js(route('customer.refunds.store')), payload, { headers: { Accept: 'application/json' } });
                    this.notice = res.data?.message || 'Refund request submitted.';
                    this.form.order_id = '';
                    this.form.amount = '';
                    await this.load();
                } catch (e) {
                    const errs = e?.response?.data?.errors;
                    this.error = errs ? Object.values(errs).flat()[0] : (e?.response?.data?.message || 'Unable to submit refund request.');
                } finally {
                    this.submitting = false;
                }
            },
            async saveDestination() {
                this.savingDest = true;
                this.error = '';
                this.notice = '';
                try {
                    const fd = new FormData();
                    fd.append('payment_method_id', this.destForm.payment_method_id);
                    fd.append('account_holder_name', this.destForm.account_holder_name);
                    if (this.destForm.receiving_phone) fd.append('receiving_phone', this.destForm.receiving_phone);
                    if (this.destForm.bank_account_number) fd.append('bank_account_number', this.destForm.bank_account_number);
                    if (this.destForm.is_default) fd.append('is_default', '1');
                    if (this.destForm.qr_image) fd.append('qr_image', this.destForm.qr_image);

                    const res = await window.axios.post(@js(route('customer.refund-destinations.store')), fd, { headers: { Accept: 'application/json' } });
                    this.notice = res.data?.message || 'Receiving account saved.';
                    this.destForm.account_holder_name = '';
                    this.destForm.receiving_phone = '';
                    this.destForm.bank_account_number = '';
                    this.destForm.qr_image = null;
                    await this.load();
                    if (res.data?.data?.id) {
                        this.form.customer_refund_destination_id = String(res.data.data.id);
                    }
                } catch (e) {
                    const errs = e?.response?.data?.errors;
                    this.error = errs ? Object.values(errs).flat()[0] : (e?.response?.data?.message || 'Unable to save receiving account.');
                } finally {
                    this.savingDest = false;
                }
            },
            statusLabel(status) {
                if (status === 'pending') return 'Pending Review';
                if (status === 'processed') return 'Completed';
                return String(status || '').replace(/_/g, ' ');
            },
            statusClass(status) {
                if (status === 'processed') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
                if (status === 'rejected' || status === 'failed') return 'bg-red-50 text-red-700 border-red-200';
                if (status === 'approved' || status === 'processing') return 'bg-blue-50 text-blue-700 border-blue-200';
                return 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]';
            },
        }"
        class="space-y-6"
    >
        <header>
            <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Refunds &amp; Receiving Accounts</h1>
            <p class="mt-1 text-sm text-[#777777]">Request a refund for eligible paid orders, manage your receiving wallet/bank accounts, and track refund status.</p>
        </header>

        <div x-show="notice" x-cloak role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs font-bold text-[#171717]" x-text="notice"></div>
        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Request Refund --}}
            <form @submit.prevent="submitRefund()" class="lg:col-span-6 rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-[#171717]">Request a Refund</h2>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Eligible Order *</label>
                    <select required x-model="form.order_id" @change="onOrderChange()" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                        <option value="">Select paid order…</option>
                        <template x-for="o in eligibleOrders" :key="o.id">
                            <option :value="String(o.id)" x-text="o.order_number + ' (' + o.payment_method.toUpperCase() + ' • Max ' + Number(o.remaining_refundable).toLocaleString() + ' MMK)'"></option>
                        </template>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Refund Scope</label>
                        <select x-model="form.refund_type" @change="onItemChange()" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                            <option value="general">General / Full Remaining</option>
                            <option value="item">Specific Item</option>
                            <option value="delivery_fee">Delivery Fee</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Refund Amount (MMK) *</label>
                        <input type="number" step="0.01" min="1" required x-model="form.amount" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <div x-show="form.refund_type === 'item' && selectedOrder()" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Affected Item *</label>
                        <select :required="form.refund_type === 'item'" x-model="form.order_item_id" @change="onItemChange()" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                            <option value="">Select item…</option>
                            <template x-for="it in (selectedOrder()?.items || [])" :key="it.id">
                                <option :value="String(it.id)" x-text="it.item_name + ' (rem: ' + it.remaining_quantity + ')'"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Quantity *</label>
                        <input type="number" min="1" :max="selectedItem()?.remaining_quantity || 1" x-model="form.quantity" @input="onItemChange()" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Reason *</label>
                    <select required x-model="form.reason" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                        <option value="Wrong or missing item">Wrong or missing item</option>
                        <option value="Order cancelled or undelivered">Order cancelled or undelivered</option>
                        <option value="Food quality issue">Food quality issue</option>
                        <option value="Overcharged / fee issue">Overcharged / fee issue</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Refund Method *</label>
                    <select required x-model="form.refund_method" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                        <option value="manual_transfer">Manual Wallet / Bank Transfer</option>
                        <option value="original_payment" x-show="selectedOrder()?.supports_original_refund">Original Payment Method (Cash)</option>
                    </select>
                    <p x-show="selectedOrder()?.payment_method === 'mmqr'" x-cloak class="mt-1 text-[11px] text-[#777777]">
                        MMQR payments are refunded via manual transfer to your selected KBZPay, WavePay, AYA Pay, CB Pay, or bank account.
                    </p>
                </div>

                <div x-show="form.refund_method === 'manual_transfer'" x-cloak>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Receiving Account *</label>
                    <select :required="form.refund_method === 'manual_transfer'" x-model="form.customer_refund_destination_id" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                        <option value="">Select saved receiving account…</option>
                        <template x-for="d in destinations" :key="d.id">
                            <option :value="String(d.id)" x-text="(d.payment_method?.name || '') + ' — ' + d.account_holder_name + ' (' + (d.receiving_phone || d.bank_account_number || '') + ')'"></option>
                        </template>
                    </select>
                </div>

                <button type="submit" :disabled="submitting || !form.order_id" class="w-full rounded-xl bg-[#171717] text-[#FFD900] py-3 text-xs font-bold disabled:opacity-50">
                    <span x-text="submitting ? 'Submitting...' : 'Submit Refund Request'"></span>
                </button>
            </form>

            {{-- Add Refund Destination --}}
            <form @submit.prevent="saveDestination()" class="lg:col-span-6 rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <h2 class="font-display font-bold text-lg text-[#171717]">Add Refund Receiving Account</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Provider *</label>
                        <select required x-model="destForm.payment_method_id" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                            <template x-for="m in methods" :key="m.id">
                                <option :value="String(m.id)" x-text="m.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Holder Name *</label>
                        <input type="text" required maxlength="150" x-model="destForm.account_holder_name" placeholder="Account holder name" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Receiving Phone</label>
                        <input type="text" maxlength="30" x-model="destForm.receiving_phone" placeholder="09xxxxxxxxx" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Bank Account (If Bank)</label>
                        <input type="text" maxlength="60" x-model="destForm.bank_account_number" placeholder="Optional bank account" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Receiving QR Image (Optional, JPG/PNG/WEBP)</label>
                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="destForm.qr_image = $event.target.files[0] || null" class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                </div>
                <button type="submit" :disabled="savingDest" class="w-full rounded-xl border border-[#171717] bg-[#FFFDF8] text-[#171717] py-2.5 text-xs font-bold hover:bg-[#FFFBE6] disabled:opacity-50">
                    <span x-text="savingDest ? 'Saving...' : 'Save Receiving Account'"></span>
                </button>
            </form>
        </div>

        {{-- Refund History --}}
        <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
            <h2 class="font-display font-bold text-lg text-[#171717]">Refund History</h2>
            <div x-show="!loading && refunds.length === 0" x-cloak class="text-xs text-[#777777]">No refund requests submitted yet.</div>
            <div class="space-y-3">
                <template x-for="r in refunds" :key="r.id">
                    <div class="rounded-2xl border border-[#ECE8DE] p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-sm text-[#171717]" x-text="'Refund #' + r.id + ' • ' + (r.order_number || '')"></span>
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="statusClass(r.status)" x-text="statusLabel(r.status)"></span>
                            </div>
                            <span class="font-display font-bold text-base text-[#171717]" x-text="Number(r.amount || 0).toLocaleString() + ' MMK'"></span>
                        </div>
                        <div class="text-xs text-[#777777]" x-text="'Reason: ' + r.reason"></div>
                        <div x-show="r.destination" class="text-xs text-[#555555]" x-text="'Destination: ' + (r.destination?.provider_name || '') + ' — ' + (r.destination?.account_holder_name || '') + ' (' + (r.destination?.masked_receiving_phone || r.destination?.masked_bank_account_number || '') + ')'"></div>
                        <div x-show="r.external_transaction_reference" class="text-xs font-mono text-emerald-700" x-text="'Transfer Ref: ' + r.external_transaction_reference"></div>
                        <div x-show="r.rejection_reason || r.failed_reason || r.admin_note" class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] px-3 py-2 text-xs text-[#171717]" x-text="r.rejection_reason || r.failed_reason || r.admin_note"></div>
                    </div>
                </template>
            </div>
        </section>
    </div>
</x-customer-layout>
