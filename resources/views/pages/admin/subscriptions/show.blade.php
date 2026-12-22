@php
    $adminUser = auth()->user();
    $canManage = $adminUser?->hasPermission('subscriptions.manage') ?? false;
    $canManagePayments = $adminUser?->hasPermission('payments.manage') ?? false;
    $invoiceId = $subscriptionData['invoice']['id'] ?? null;
@endphp

<x-admin-layout title="Subscription Details - HuHu Admin">
    <div
        x-data="adminSubscriptionShow(@js([
            'endpoint' => route('admin.subscriptions.show', ['subscription' => $subscriptionId]),
            'statusUrl' => route('admin.subscriptions.status', ['subscription' => $subscriptionId]),
            'invoicePayUrl' => $invoiceId && $canManagePayments ? route('admin.subscription-invoices.pay', ['invoice' => $invoiceId]) : '',
            'canManage' => $canManage,
            'canManagePayments' => $canManagePayments,
            'initialData' => $subscriptionData,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('admin.subscriptions.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#777777] hover:text-[#171717]">
                    &larr; Back to Subscriptions
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="font-display font-bold text-2xl text-[#171717]" x-text="subscription?.restaurant?.name || 'Subscription Details'"></h2>
                    <span class="admin-badge" :class="adminStatusClass(subscription?.status)" x-text="adminLabel(subscription?.status)"></span>
                    <span x-show="subscription?.is_complimentary" class="admin-badge admin-badge-sm border-[#FFD900] bg-[#FFFBE6] text-[#171717]">Complimentary</span>
                    <span class="admin-badge admin-badge-sm border-[#ECE8DE] bg-white text-[#777777]">Read-only</span>
                </div>
                <p class="text-xs text-[#777777]" x-text="subscription?.id ? `Subscription ID #${subscription.id}` : ''"></p>
            </div>

            @if ($canManage)
                <div class="flex flex-wrap items-center gap-2" x-show="subscription">
                    <button type="button" x-show="subscription?.status !== 'active'" @click="setStatus('active')" :disabled="busyKey === `subscription-${subscription?.id}`" class="admin-btn admin-btn-sm admin-btn-success">Activate</button>
                    <button type="button" x-show="subscription?.status === 'active'" @click="setStatus('suspended')" :disabled="busyKey === `subscription-${subscription?.id}`" class="admin-btn admin-btn-sm admin-btn-secondary">Suspend</button>
                    <button type="button" x-show="subscription?.status === 'active' || subscription?.status === 'pending'" @click="setStatus('cancelled')" :disabled="busyKey === `subscription-${subscription?.id}`" class="admin-btn admin-btn-sm admin-btn-danger">Cancel</button>
                </div>
            @endif
        </header>

        <x-admin.feedback />

        <div x-show="loading" class="admin-loading-state" aria-busy="true">Loading subscription details…</div>
        <div x-show="loadError" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="loadError"></div>

        <div x-show="subscription" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Subscription</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="admin-kv-label">Status</dt>
                        <dd class="mt-1"><span class="admin-badge" :class="adminStatusClass(subscription?.status)" x-text="adminLabel(subscription?.status)"></span></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Complimentary</dt>
                        <dd class="admin-kv-value" x-text="subscription?.is_complimentary ? 'Yes' : 'No'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Starts At</dt>
                        <dd class="admin-kv-value" x-text="adminFormatDateTime(subscription?.starts_at)"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Ends At</dt>
                        <dd class="admin-kv-value" x-text="subscription?.ends_at ? adminFormatDateTime(subscription.ends_at) : (subscription?.plan?.is_lifetime ? 'Lifetime' : '-')"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Max Branches Snapshot</dt>
                        <dd class="admin-kv-value" x-text="subscription?.max_branches_snapshot ?? '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Max Menu Items Snapshot</dt>
                        <dd class="admin-kv-value" x-text="subscription?.max_menu_items_snapshot ?? 'Unlimited'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Commission Snapshot</dt>
                        <dd class="admin-kv-value" x-text="subscription?.commission_rate_snapshot !== null && subscription?.commission_rate_snapshot !== undefined ? `${subscription.commission_rate_snapshot}%` : '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Suspension Reason</dt>
                        <dd class="admin-kv-value" x-text="subscription?.suspension_reason || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Created</dt>
                        <dd class="admin-kv-value" x-text="adminFormatDateTime(subscription?.created_at)"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Updated</dt>
                        <dd class="admin-kv-value" x-text="adminFormatDateTime(subscription?.updated_at)"></dd>
                    </div>
                </dl>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Restaurant & Plan</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="sm:col-span-2">
                        <dt class="admin-kv-label">Restaurant</dt>
                        <dd class="admin-kv-value font-semibold" x-text="subscription?.restaurant?.name || '-'"></dd>
                        <dd class="mt-0.5 font-mono text-xs text-[#777777]" x-text="subscription?.restaurant?.slug ? `@${subscription.restaurant.slug}` : ''"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Owner</dt>
                        <dd class="admin-kv-value" x-text="subscription?.restaurant?.owner?.name || '-'"></dd>
                        <dd class="mt-0.5 text-xs text-[#777777]" x-text="subscription?.restaurant?.owner?.email || ''"></dd>
                        <dd class="mt-0.5 text-xs text-[#777777]" x-text="subscription?.restaurant?.owner?.phone || ''"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Restaurant Approval</dt>
                        <dd class="mt-1"><span class="admin-badge" :class="adminStatusClass(subscription?.restaurant?.approval_status)" x-text="adminLabel(subscription?.restaurant?.approval_status)"></span></dd>
                    </div>
                    <div class="sm:col-span-2 pt-1 border-t border-[#ECE8DE]">
                        <dt class="admin-kv-label">Plan</dt>
                        <dd class="admin-kv-value font-semibold" x-text="subscription?.plan?.name || '-'"></dd>
                        <dd class="mt-0.5 font-mono text-xs text-[#777777]" x-text="subscription?.plan?.slug || ''"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Price</dt>
                        <dd class="admin-kv-value" x-text="subscription?.plan ? adminFormatMoney(subscription.plan.price) : '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Billing Cycle</dt>
                        <dd class="admin-kv-value capitalize" x-text="subscription?.plan ? (subscription.plan.is_lifetime ? 'lifetime' : subscription.plan.billing_cycle) : '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Commission Rate</dt>
                        <dd class="admin-kv-value" x-text="subscription?.plan?.commission_rate !== null && subscription?.plan?.commission_rate !== undefined ? `${subscription.plan.commission_rate}%` : '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Plan Limits</dt>
                        <dd class="admin-kv-value text-xs">
                            <span x-text="`${subscription?.plan?.max_branches ?? '-'} branches`"></span>,
                            <span x-text="subscription?.plan?.max_menu_items ?? 'Unlimited'"></span> menu items
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Invoice & Payment</h3>
                <p x-show="!subscription?.invoice" class="text-xs text-[#777777]">No invoice generated yet.</p>
                <div x-show="subscription?.invoice" class="space-y-3">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="admin-kv-label">Invoice Number</dt>
                            <dd class="admin-kv-value font-mono text-xs font-bold" x-text="subscription?.invoice?.invoice_number || `#${subscription?.invoice?.id}`"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Status</dt>
                            <dd class="mt-1"><span class="admin-badge" :class="adminStatusClass(subscription?.invoice?.status)" x-text="adminLabel(subscription?.invoice?.status)"></span></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Amount</dt>
                            <dd class="admin-kv-value font-semibold" x-text="adminFormatMoney(subscription?.invoice?.amount)"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Billing Cycle</dt>
                            <dd class="admin-kv-value capitalize" x-text="subscription?.invoice?.billing_cycle || '-'"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Payment Method</dt>
                            <dd class="admin-kv-value" x-text="subscription?.invoice?.payment_method ? adminLabel(subscription.invoice.payment_method) : '-'"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Payment Reference</dt>
                            <dd class="admin-kv-value font-mono text-xs" x-text="subscription?.invoice?.payment_reference || 'No reference'"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Issued At</dt>
                            <dd class="admin-kv-value" x-text="adminFormatDateTime(subscription?.invoice?.issued_at)"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Due At</dt>
                            <dd class="admin-kv-value" x-text="adminFormatDateTime(subscription?.invoice?.due_at)"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Paid At</dt>
                            <dd class="admin-kv-value" x-text="adminFormatDateTime(subscription?.invoice?.paid_at)"></dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Verified By</dt>
                            <dd class="admin-kv-value" x-text="subscription?.invoice?.verifier?.name || '-'"></dd>
                            <dd class="mt-0.5 text-xs text-[#777777]" x-text="subscription?.invoice?.verifier?.email || ''"></dd>
                        </div>
                    </dl>

                    @if ($canManagePayments)
                        <div x-show="subscription?.invoice && subscription.invoice.status !== 'paid' && subscription.invoice.status !== 'void'" class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3">
                            <div class="admin-kv-label">Mark Invoice Paid</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="sub-pay-method" class="admin-label">Payment Method</label>
                                    <select id="sub-pay-method" x-model="payForm.payment_method" class="admin-select">
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="kbzpay">KBZPay</option>
                                        <option value="wavepay">WavePay</option>
                                        <option value="cash">Cash</option>
                                        <option value="card">Card</option>
                                        <option value="manual">Manual</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="sub-pay-reference" class="admin-label">Payment Reference *</label>
                                    <input id="sub-pay-reference" type="text" x-model="payForm.payment_reference" placeholder="Receipt or transaction ID" class="admin-input" />
                                </div>
                            </div>
                            <button type="button" @click="markInvoicePaid()" :disabled="busyKey === `invoice-pay-${subscription?.invoice?.id}`" class="admin-btn admin-btn-sm admin-btn-success">Mark Invoice Paid</button>
                        </div>
                    @endif
                </div>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Activation Status</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="admin-kv-label">Requires Payment</dt>
                        <dd class="admin-kv-value" x-text="subscription?.activation?.requires_payment ? 'Yes' : 'No'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Invoice Paid</dt>
                        <dd class="admin-kv-value" x-text="subscription?.activation?.invoice_paid ? 'Yes' : 'No'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Payment Reference Present</dt>
                        <dd class="admin-kv-value" x-text="subscription?.activation?.payment_reference_present ? 'Yes' : 'No'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Can Activate</dt>
                        <dd class="mt-1">
                            <span class="admin-badge :class="subscription?.activation?.can_activate ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'" x-text="subscription?.activation?.can_activate ? 'Ready' : 'Blocked'"></span>
                        </dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Effective Start</dt>
                        <dd class="admin-kv-value" x-text="adminFormatDateTime(subscription?.activation?.effective_starts_at)"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Computed End</dt>
                        <dd class="admin-kv-value" x-text="subscription?.activation?.effective_ends_at ? adminFormatDateTime(subscription.activation.effective_ends_at) : (subscription?.plan?.is_lifetime ? 'Lifetime' : '-')"></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] px-3.5 py-2.5 text-xs font-semibold text-[#555555]" x-text="subscription?.activation?.schedule_message"></p>
                    </div>
                    <div class="sm:col-span-2" x-show="subscription?.activation?.block_reason">
                        <p class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-800" x-text="subscription?.activation?.block_reason"></p>
                    </div>
                </dl>

                @if ($canManage)
                    <div x-show="subscription?.status !== 'active'" class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3">
                        <div class="admin-kv-label">Activate Subscription</div>
                        <label class="flex items-center gap-2.5 text-xs font-bold text-[#171717] cursor-pointer">
                            <input type="checkbox" x-model="activateForm.is_complimentary" class="rounded border-[#CFC9BC]" />
                            <span>Mark as Complimentary (waive payment requirement)</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="!activateForm.is_complimentary">
                            <div>
                                <label for="sub-activate-method" class="admin-label">Payment Method</label>
                                <select id="sub-activate-method" x-model="activateForm.payment_method" class="admin-select">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="kbzpay">KBZPay</option>
                                    <option value="wavepay">WavePay</option>
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="manual">Manual</option>
                                </select>
                            </div>
                            <div>
                                <label for="sub-activate-reference" class="admin-label">Payment Reference *</label>
                                <input id="sub-activate-reference" type="text" x-model="activateForm.payment_reference" placeholder="e.g. TXN-2026-001" class="admin-input" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="sub-activate-start" class="admin-label">Start Date (Optional)</label>
                                <input id="sub-activate-start" type="date" x-model="activateForm.starts_at" class="admin-input" />
                            </div>
                            <div>
                                <label for="sub-activate-end" class="admin-label">End Date (Optional)</label>
                                <input id="sub-activate-end" type="date" x-model="activateForm.ends_at" class="admin-input" />
                            </div>
                        </div>
                        <div>
                            <label for="sub-activate-note" class="admin-label">Activation Note (Optional)</label>
                            <input id="sub-activate-note" type="text" x-model="activateForm.activation_reason" placeholder="Verified receipt or promo note" class="admin-input" />
                        </div>
                        <button type="button" @click="activate()" :disabled="busyKey === `subscription-${subscription?.id}`" class="admin-btn admin-btn-sm admin-btn-success">Confirm &amp; Activate</button>
                    </div>
                @endif
            </section>

            <section class="admin-card space-y-4 p-5 lg:col-span-2">
                <h3 class="admin-section-title">Subscription History</h3>
                <p x-show="!subscription?.approval_history?.length" class="text-xs text-[#777777]">No subscription history recorded.</p>
                <ul class="divide-y divide-[#ECE8DE] text-xs">
                    <template x-for="entry in (subscription?.approval_history || [])" :key="entry.id">
                        <li class="py-2.5 flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-[#171717]" x-text="adminLabel(entry.action)"></div>
                                <div class="text-[#777777] mt-0.5" x-text="entry.user ? `${entry.user.name} (${entry.user.email || 'no email'})` : 'System'"></div>
                                <div class="text-[#777777] mt-0.5" x-show="entry.new_values?.status">New status: <span class="font-semibold text-[#171717]" x-text="adminLabel(entry.new_values?.status)"></span></div>
                            </div>
                            <span class="text-[#777777]" x-text="adminFormatDateTime(entry.created_at)"></span>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </div>
</x-admin-layout>
