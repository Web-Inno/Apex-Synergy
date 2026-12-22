@php
    $canProcess = auth()->user()?->hasPermission('payments.refund') ?? false;
@endphp

<x-admin-layout title="Refunds — HuHu Admin">
    <div
        x-data="adminRefunds(@js([
            'endpoint' => route('admin.refunds.index'),
            'processUrlTemplate' => route('admin.refunds.process', ['refund' => '__ID__']),
            'canProcess' => $canProcess,
            'filters' => ['status' => ''],
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Payment Operations
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Refunds</h2>
                    <p class="mt-1.5 text-sm text-white/75">Review and process customer payment refund requests.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white/5 border border-white/10 p-2.5 backdrop-blur-sm shrink-0">
                    <a
                        :href="'{{ route('admin.refunds.export') }}' + (filters?.status ? ('?status=' + encodeURIComponent(filters.status)) : '')"
                        class="admin-btn admin-btn-sm border border-emerald-400/40 bg-emerald-500/20 text-emerald-200 hover:bg-emerald-500/30"
                    >
                        Export Excel (.xlsx)
                    </a>
                    <span class="text-xs font-semibold text-white/80 pr-1">Total: <span class="font-extrabold text-[#FFD900]" x-text="meta.total ?? 0"></span></span>
                </div>
            </div>
        </header>

        <section class="admin-filter-panel" aria-label="Refund filters">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by refund status">
                @foreach ([
                    ['value' => '', 'label' => 'All'],
                    ['value' => 'pending', 'label' => 'Pending'],
                    ['value' => 'approved', 'label' => 'Approved'],
                    ['value' => 'processing', 'label' => 'Processing'],
                    ['value' => 'processed', 'label' => 'Completed'],
                    ['value' => 'rejected', 'label' => 'Rejected'],
                    ['value' => 'failed', 'label' => 'Failed'],
                ] as $tab)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(filters.status === @js($tab['value'])).toString()"
                        @click="filters.status = @js($tab['value']); applyFilters()"
                        :class="filters.status === @js($tab['value'])
                            ? 'border-[#171717] bg-[#171717] text-white'
                            : 'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717] hover:bg-[#FFFBE6]'"
                        class="admin-tab"
                    >
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <form @submit.prevent="applyFilters()" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-12">
                <div class="xl:col-span-4">
                    <label for="refund-status" class="admin-label">Status</label>
                    <select id="refund-status" x-model="filters.status" class="admin-select">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="processed">Processed</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label for="refund-per-page" class="admin-label">Rows</label>
                    <select id="refund-per-page" x-model="perPage" @change="changePerPage()" class="admin-select">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
                <div class="flex items-end justify-end gap-2 xl:col-span-6">
                    <button type="submit" :disabled="loading" class="admin-btn admin-btn-primary">Apply</button>
                    <button type="button" @click="resetFilters()" :disabled="loading || !hasActiveFilters" class="admin-btn admin-btn-secondary">Reset</button>
                </div>
            </form>
        </section>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="admin-loading-state" aria-busy="true">Loading refunds…</div>

        <div x-show="!loading && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No refunds found</p>
            <p class="admin-empty-text">Try adjusting the refund status filter.</p>
            <button type="button" x-show="hasActiveFilters" @click="resetFilters()" class="admin-btn admin-btn-sm admin-btn-primary mt-4">Clear all filters</button>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Refund requests and processing status</caption>
                    <thead>
                        <tr>
                            <th scope="col">Refund &amp; Customer</th>
                            <th scope="col">Order &amp; Payment</th>
                            <th scope="col">Destination</th>
                            <th scope="col">Amount &amp; Reason</th>
                            <th scope="col">Status</th>
                            @if ($canProcess)
                                <th scope="col" class="text-right">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                <td>
                                    <div class="font-bold text-[#171717]" x-text="'#' + item.id"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.payment?.order?.customer?.name || '—'"></div>
                                </td>
                                <td>
                                    <div class="text-xs font-bold text-[#171717]" x-text="item.payment?.order?.order_number || ('Payment #' + item.payment_id)"></div>
                                    <div class="text-[11px] uppercase text-[#777777]" x-text="(item.payment?.payment_method || '') + (item.payment?.mmpay_transaction_ref || item.payment?.transaction_reference ? ' • ' + (item.payment?.mmpay_transaction_ref || item.payment?.transaction_reference) : '')"></div>
                                </td>
                                <td>
                                    <template x-if="item.destination_snapshot">
                                        <div class="text-xs space-y-0.5">
                                            <div class="font-semibold text-[#171717]" x-text="(item.destination_snapshot.provider_name || '') + ' — ' + (item.destination_snapshot.account_holder_name || '')"></div>
                                            <div class="font-mono text-[#777777]" x-text="item.destination_snapshot.masked_receiving_phone || item.destination_snapshot.masked_bank_account_number || ''"></div>
                                            <a x-show="item.qr_url" :href="item.qr_url" target="_blank" class="text-[11px] font-bold text-[#FF665F] hover:underline">View Customer QR</a>
                                        </div>
                                    </template>
                                    <template x-if="!item.destination_snapshot">
                                        <span class="text-xs text-[#777777]" x-text="adminLabel(item.refund_method || 'original_payment')"></span>
                                    </template>
                                </td>
                                <td>
                                    <div class="font-bold text-[#171717]" x-text="adminFormatMoney(item.amount)"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.reason || '—'"></div>
                                    <div x-show="item.external_transaction_reference" class="font-mono text-[11px] text-emerald-700" x-text="'Ref: ' + item.external_transaction_reference"></div>
                                </td>
                                <td>
                                    <span class="admin-badge capitalize" :class="adminStatusClass(item.status)" x-text="item.status === 'processed' ? 'Completed' : item.status"></span>
                                </td>
                                @if ($canProcess)
                                    <td>
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <button type="button" x-show="item.status === 'pending'" @click="processRefund(item, 'approved')" :disabled="busyKey === `refund-${item.id}`" class="admin-btn admin-btn-sm admin-btn-secondary">Approve</button>
                                            <button type="button" x-show="['pending', 'approved', 'processing'].includes(item.status)" @click="openExecuteModal(item)" :disabled="busyKey === `refund-${item.id}`" class="admin-btn admin-btn-sm admin-btn-success">Confirm Refund</button>
                                            <button type="button" x-show="['pending', 'approved'].includes(item.status)" @click="rejectRefund(item)" :disabled="busyKey === `refund-${item.id}`" class="admin-btn admin-btn-sm admin-btn-danger">Reject</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="refunds" />

        {{-- Execute & Confirm Refund Modal --}}
        <div x-show="executeModalOpen" x-cloak @click.self="executeModalOpen = false" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
            <form @submit.prevent="submitExecuteRefund()" class="bg-white rounded-[24px] p-6 max-w-md w-full space-y-4">
                <h3 class="font-display font-bold text-lg text-[#171717]" x-text="'Confirm Refund #' + (executeForm.id || '')"></h3>
                <div>
                    <label class="admin-label">Execution Method</label>
                    <select x-model="executeForm.execution_method" class="admin-select">
                        <option value="kbzpay">KBZPay</option>
                        <option value="wavepay">WavePay</option>
                        <option value="ayapay">AYA Pay</option>
                        <option value="cbpay">CB Pay</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Cash</option>
                        <option value="original_payment">Original Payment</option>
                    </select>
                </div>
                <div>
                    <label class="admin-label">External Transaction Reference</label>
                    <input type="text" x-model="executeForm.external_transaction_reference" maxlength="150" placeholder="Wallet / Bank Transfer Ref" class="admin-input" />
                </div>
                <div>
                    <label class="admin-label">Transfer Receipt (Optional JPG/PNG/PDF)</label>
                    <input type="file" accept="image/jpeg,image/png,image/webp,application/pdf" @change="executeForm.transfer_receipt = $event.target.files[0] || null" class="admin-input text-xs" />
                </div>
                <div>
                    <label class="admin-label">Admin Note</label>
                    <input type="text" x-model="executeForm.admin_note" maxlength="500" placeholder="Optional note for customer" class="admin-input" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="executeModalOpen = false" class="admin-btn admin-btn-secondary">Cancel</button>
                    <button type="submit" :disabled="busyKey !== null" class="admin-btn admin-btn-success">Confirm Completed</button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
