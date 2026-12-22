@php
    $order = $orderData;
    $fmt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('M d, Y H:i') : '-';
    $money = fn ($value) => number_format((float) ($value ?? 0), 0).' MMK';
@endphp

<x-admin-layout title="Order Details - HuHu Admin">
    <div class="space-y-6">
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#777777] hover:text-[#171717]">
                    &larr; Back to Orders
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="font-display font-bold text-2xl text-[#171717]">{{ $order['order_number'] ?? 'Order Details' }}</h2>
                    <span class="admin-badge capitalize {{ $order['order_status'] === 'completed' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ($order['order_status'] === 'cancelled' ? 'border-red-200 bg-red-50 text-red-700' : 'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717]') }}">
                        {{ str_replace('_', ' ', $order['order_status'] ?? '-') }}
                    </span>
                    <span class="admin-badge capitalize {{ $order['payment_status'] === 'paid' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                        Payment: {{ str_replace('_', ' ', $order['payment_status'] ?? '-') }}
                    </span>
                    <span class="admin-badge admin-badge-sm border-[#ECE8DE] bg-white text-[#777777]">Read-only</span>
                </div>
                <p class="text-xs text-[#777777]">Order ID #{{ $order['id'] ?? '-' }} &middot; Placed {{ $fmt($order['placed_at'] ?? null) }}</p>
            </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Customer & Delivery Address</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="admin-kv-label">Customer</dt>
                        <dd class="admin-kv-value font-semibold">{{ $order['customer']['name'] ?? '-' }}</dd>
                        <dd class="mt-0.5 text-xs text-[#777777]">{{ $order['customer']['email'] ?? '' }}</dd>
                        <dd class="mt-0.5 text-xs text-[#777777]">{{ $order['customer']['phone'] ?? '' }}</dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Recipient</dt>
                        <dd class="admin-kv-value">{{ $order['recipient_name'] ?? '-' }}</dd>
                        <dd class="mt-0.5 text-xs text-[#777777]">{{ $order['recipient_phone'] ?? '' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="admin-kv-label">Delivery Address</dt>
                        <dd class="admin-kv-value">{{ $order['delivery_address'] ?? '-' }}</dd>
                        @if (! empty($order['delivery_latitude']) && ! empty($order['delivery_longitude']))
                            <dd class="mt-1 text-xs text-[#777777]">Coordinates: {{ $order['delivery_latitude'] }}, {{ $order['delivery_longitude'] }}</dd>
                        @endif
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="admin-kv-label">Customer Note</dt>
                        <dd class="admin-kv-value whitespace-pre-line">{{ $order['customer_note'] ?: 'No note provided.' }}</dd>
                    </div>
                    @if (! empty($order['cancellation_reason']))
                        <div class="sm:col-span-2">
                            <dt class="admin-kv-label">Cancellation Reason</dt>
                            <dd class="admin-kv-value text-red-700">{{ $order['cancellation_reason'] }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Restaurant & Branch</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="sm:col-span-2">
                        <dt class="admin-kv-label">Restaurant</dt>
                        <dd class="admin-kv-value font-semibold">{{ $order['restaurant']['restaurant_name'] ?? '-' }}</dd>
                        <dd class="mt-0.5 font-mono text-xs text-[#777777]">{{ ! empty($order['restaurant']['restaurant_slug']) ? '@'.$order['restaurant']['restaurant_slug'] : '' }}</dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Branch</dt>
                        <dd class="admin-kv-value">{{ $order['restaurant']['branch_name'] ?? '-' }}</dd>
                        <dd class="mt-0.5 font-mono text-xs text-[#777777]">{{ ! empty($order['restaurant']['branch_slug']) ? '@'.$order['restaurant']['branch_slug'] : '' }}</dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Branch Phone</dt>
                        <dd class="admin-kv-value">{{ $order['restaurant']['branch_phone'] ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="admin-kv-label">Branch Address</dt>
                        <dd class="admin-kv-value">{{ collect([$order['restaurant']['branch_address'] ?? null, $order['restaurant']['township'] ?? null, $order['restaurant']['city'] ?? null])->filter()->implode(', ') ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Restaurant Phone</dt>
                        <dd class="admin-kv-value">{{ $order['restaurant']['restaurant_phone'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Restaurant Email</dt>
                        <dd class="admin-kv-value break-all">{{ $order['restaurant']['restaurant_email'] ?? '-' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Financial Summary</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="admin-finance-row"><dt>Subtotal</dt><dd>{{ $money($order['subtotal'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Delivery Fee</dt><dd>{{ $money($order['delivery_fee'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Service Fee</dt><dd>{{ $money($order['service_fee'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Discount</dt><dd>{{ $money($order['discount_amount'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Tax</dt><dd>{{ $money($order['tax_amount'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row admin-finance-row-total"><dt>Total</dt><dd>{{ $money($order['total_amount'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Payment Method</dt><dd>{{ $order['payment_method'] ?? '-' }}</dd></div>
                    <div class="admin-finance-row"><dt>Commission Rate</dt><dd>{{ $order['commission_rate'] !== null ? $order['commission_rate'].'%' : '-' }}</dd></div>
                    <div class="admin-finance-row"><dt>Commission Amount</dt><dd>{{ $money($order['commission_amount'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Restaurant Earning</dt><dd>{{ $money($order['restaurant_earning'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Rider Earning</dt><dd>{{ $money($order['rider_earning'] ?? 0) }}</dd></div>
                    <div class="admin-finance-row"><dt>Delivery Margin</dt><dd>{{ $money($order['delivery_margin'] ?? 0) }}</dd></div>
                </dl>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Delivery</h3>
                @if (! empty($order['delivery']))
                    @php $delivery = $order['delivery']; @endphp
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="admin-kv-label">Status</dt>
                            <dd class="admin-kv-value font-semibold capitalize">{{ str_replace('_', ' ', $delivery['status'] ?? '-') }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Tracking Token</dt>
                            <dd class="admin-kv-value font-mono text-xs">{{ $delivery['tracking_token'] ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Rider</dt>
                            <dd class="admin-kv-value font-semibold">{{ $delivery['partner']['name'] ?? 'Unassigned' }}</dd>
                            <dd class="mt-0.5 text-xs text-[#777777]">{{ $delivery['partner']['email'] ?? '' }}</dd>
                            <dd class="mt-0.5 text-xs text-[#777777]">{{ $delivery['partner']['phone'] ?? '' }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Vehicle</dt>
                            <dd class="admin-kv-value capitalize">{{ $delivery['partner']['vehicle_type'] ?? '-' }}{{ ! empty($delivery['partner']['vehicle_number']) ? ' ('.$delivery['partner']['vehicle_number'].')' : '' }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Delivery Earning</dt>
                            <dd class="admin-kv-value">{{ $money($delivery['delivery_earning'] ?? 0) }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">COD Cash Collected</dt>
                            <dd class="admin-kv-value">{{ $money($delivery['cash_collected'] ?? 0) }}</dd>
                            <dd class="mt-0.5 text-xs text-[#777777]">{{ $fmt($delivery['cash_collected_recorded_at'] ?? null) }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Distance</dt>
                            <dd class="admin-kv-value">{{ $delivery['distance_km'] ? $delivery['distance_km'].' km' : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Assigned</dt>
                            <dd class="admin-kv-value">{{ $fmt($delivery['assigned_at'] ?? null) }}</dd>
                        </div>
                        <div>
                            <dt class="admin-kv-label">Delivered</dt>
                            <dd class="admin-kv-value">{{ $fmt($delivery['delivered_at'] ?? null) }}</dd>
                        </div>
                        @if (! empty($delivery['failure_reason']))
                            <div class="sm:col-span-2">
                                <dt class="admin-kv-label">Failure Reason</dt>
                                <dd class="admin-kv-value text-red-700">{{ $delivery['failure_reason'] }}</dd>
                            </div>
                        @endif
                    </dl>
                @else
                    <p class="text-xs text-[#777777]">No delivery record for this order.</p>
                @endif
            </section>

            <section class="admin-card space-y-4 p-5 lg:col-span-2">
                <h3 class="admin-section-title">Order Items</h3>
                <div class="overflow-x-auto">
                    <table class="admin-table admin-table-sm">
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Unit Price</th>
                                <th scope="col">Qty</th>
                                <th scope="col">Refunded</th>
                                <th scope="col">Add-ons</th>
                                <th scope="col">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (($order['items'] ?? []) as $item)
                                <tr>
                                    <td>
                                        <div class="font-bold text-[#171717]">{{ $item['item_name'] ?? '-' }}</div>
                                        @if (! empty($item['variant_name']))
                                            <div class="text-xs text-[#777777]">{{ $item['variant_name'] }}</div>
                                        @endif
                                        @if (! empty($item['special_instructions']))
                                            <div class="mt-1 text-xs text-[#777777]">Note: {{ $item['special_instructions'] }}</div>
                                        @endif
                                    </td>
                                    <td class="text-xs text-[#171717]">{{ $money($item['unit_price'] ?? 0) }}</td>
                                    <td class="text-xs text-[#171717]">{{ $item['quantity'] ?? 0 }}</td>
                                    <td class="text-xs text-[#171717]">{{ $item['refunded_quantity'] ?? 0 }}</td>
                                    <td class="text-xs text-[#777777]">
                                        @forelse (($item['addons'] ?? []) as $addon)
                                            <div>{{ $addon['addon_name'] ?? 'Add-on' }} &times; {{ $addon['quantity'] ?? 1 }} ({{ $money($addon['unit_price'] ?? 0) }})</div>
                                        @empty
                                            -
                                        @endforelse
                                    </td>
                                    <td class="text-xs font-bold text-[#171717]">{{ $money($item['line_total'] ?? 0) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-xs text-[#777777]">No items recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if (! empty($order['tax_details']))
                <section class="admin-card space-y-4 p-5">
                    <h3 class="admin-section-title">Tax Details</h3>
                    <div class="overflow-x-auto">
                        <table class="admin-table admin-table-sm">
                            <thead>
                                <tr>
                                    <th scope="col">Type</th>
                                    <th scope="col">Rate</th>
                                    <th scope="col">Taxable Base</th>
                                    <th scope="col">Tax Amount</th>
                                    <th scope="col">Refunded Tax</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order['tax_details'] as $tax)
                                    <tr>
                                        <td class="text-xs capitalize text-[#171717]">{{ str_replace('_', ' ', $tax['transaction_type'] ?? '-') }}</td>
                                        <td class="text-xs text-[#171717]">{{ $tax['rate_percent_snapshot'] ?? 0 }}%</td>
                                        <td class="text-xs text-[#171717]">{{ $money($tax['taxable_base'] ?? 0) }}</td>
                                        <td class="text-xs font-semibold text-[#171717]">{{ $money($tax['tax_amount'] ?? 0) }}</td>
                                        <td class="text-xs text-[#171717]">{{ $money($tax['refunded_tax_amount'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <section class="admin-card space-y-4 p-5 lg:col-span-2">
                <h3 class="admin-section-title">Payments & Refunds</h3>
                @forelse (($order['payments'] ?? []) as $payment)
                    <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-[#171717]">{{ $payment['payment_method'] ?? '-' }} &middot; {{ $money($payment['amount'] ?? 0) }}</div>
                                <div class="text-xs text-[#777777]">Reference: <span class="font-mono">{{ $payment['transaction_reference'] ?? 'None' }}</span></div>
                                <div class="text-xs text-[#777777]">Paid at: {{ $fmt($payment['paid_at'] ?? null) }} &middot; Created: {{ $fmt($payment['created_at'] ?? null) }}</div>
                                @if (! empty($payment['verifier']['name']))
                                    <div class="text-xs text-[#777777]">Verified by: {{ $payment['verifier']['name'] }}</div>
                                @endif
                            </div>
                            <span class="admin-badge capitalize {{ $payment['status'] === 'paid' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">{{ $payment['status'] ?? '-' }}</span>
                        </div>

                        @if (! empty($payment['refunds']))
                            <div class="overflow-x-auto">
                                <table class="admin-table admin-table-compact">
                                    <thead>
                                        <tr>
                                            <th scope="col">Refund</th>
                                            <th scope="col">Type</th>
                                            <th scope="col">Amount</th>
                                            <th scope="col">Item</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Processed</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($payment['refunds'] as $refund)
                                            <tr>
                                                <td>
                                                    <div class="font-bold text-[#171717]">#{{ $refund['id'] }}</div>
                                                    <div class="text-[#777777]">{{ $refund['reason'] ?? '' }}</div>
                                                    <div class="text-[#777777]">By {{ $refund['requester']['name'] ?? '-' }}</div>
                                                </td>
                                                <td class="capitalize text-[#171717]">{{ str_replace('_', ' ', $refund['refund_type'] ?? '-') }}</td>
                                                <td class="font-semibold text-[#171717]">{{ $money($refund['amount'] ?? 0) }}</td>
                                                <td class="text-[#171717]">{{ $refund['order_item']['item_name'] ?? '-' }}{{ ! empty($refund['quantity']) ? ' x'.$refund['quantity'] : '' }}</td>
                                                <td class="capitalize text-[#171717]">{{ $refund['status'] ?? '-' }}</td>
                                                <td class="text-[#777777]">{{ $fmt($refund['processed_at'] ?? null) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-[#777777]">No payments recorded.</p>
                @endforelse
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Order Status History</h3>
                <ul class="divide-y divide-[#ECE8DE] text-xs">
                    @forelse (($order['order_status_history'] ?? []) as $history)
                        <li class="py-2.5">
                            <div class="font-bold text-[#171717] capitalize">{{ str_replace('_', ' ', $history['new_status'] ?? '-') }} @if (! empty($history['previous_status'])) <span class="font-normal text-[#777777]">from {{ str_replace('_', ' ', $history['previous_status']) }}</span> @endif</div>
                            @if (! empty($history['remarks']))
                                <div class="mt-0.5 text-[#777777]">{{ $history['remarks'] }}</div>
                            @endif
                            <div class="mt-0.5 text-[#777777]">{{ $history['changed_by']['name'] ?? 'System' }} &middot; {{ $fmt($history['created_at'] ?? null) }}</div>
                        </li>
                    @empty
                        <li class="py-2.5 text-[#777777]">No status history recorded.</li>
                    @endforelse
                </ul>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Delivery Status History</h3>
                <ul class="divide-y divide-[#ECE8DE] text-xs">
                    @forelse (($order['delivery_status_history'] ?? []) as $history)
                        <li class="py-2.5">
                            <div class="font-bold text-[#171717] capitalize">{{ str_replace('_', ' ', $history['new_status'] ?? '-') }} @if (! empty($history['previous_status'])) <span class="font-normal text-[#777777]">from {{ str_replace('_', ' ', $history['previous_status']) }}</span> @endif</div>
                            @if (! empty($history['remarks']))
                                <div class="mt-0.5 text-[#777777]">{{ $history['remarks'] }}</div>
                            @endif
                            <div class="mt-0.5 text-[#777777]">{{ $history['changed_by']['name'] ?? 'System' }} &middot; {{ $fmt($history['created_at'] ?? null) }}</div>
                        </li>
                    @empty
                        <li class="py-2.5 text-[#777777]">No delivery status history recorded.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-admin-layout>
