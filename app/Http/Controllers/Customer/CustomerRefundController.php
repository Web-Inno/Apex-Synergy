<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerRefundDestination;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Services\AuditLogService;
use App\Services\ContactNormalizer;
use App\Services\Finance\PayoutAccountService;
use App\Services\Finance\RefundAllocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerRefundController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ContactNormalizer $normalizer,
        private readonly PayoutAccountService $payoutService,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->payoutService->ensurePaymentMethodsExist();

        if (! $request->expectsJson()) {
            return view('pages.customers.refunds.index', [
                'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(),
            ]);
        }

        $user = $request->user();

        $refunds = Refund::query()
            ->whereHas('payment.order', fn ($q) => $q->where('customer_id', $user->id))
            ->with([
                'payment:id,order_id,payment_method,amount,status',
                'payment.order:id,order_number,total_amount,order_status,payment_status',
                'orderItem:id,item_name,quantity,line_total',
                'destination.paymentMethod',
            ])
            ->latest('id')
            ->get()
            ->map(function (Refund $refund): array {
                $dest = $refund->destination_snapshot;

                return [
                    'id' => $refund->id,
                    'order_number' => $refund->payment?->order?->order_number,
                    'order_id' => $refund->payment?->order_id,
                    'original_payment_method' => $refund->payment?->payment_method,
                    'refund_type' => $refund->refund_type,
                    'refund_method' => $refund->refund_method,
                    'execution_method' => $refund->execution_method,
                    'amount' => (float) $refund->amount,
                    'reason' => $refund->reason,
                    'status' => $refund->status,
                    'rejection_reason' => $refund->rejection_reason,
                    'failed_reason' => $refund->failed_reason,
                    'admin_note' => $refund->admin_note,
                    'external_transaction_reference' => $refund->external_transaction_reference,
                    'destination' => $dest ? [
                        'provider_name' => $dest['provider_name'] ?? null,
                        'account_holder_name' => $dest['account_holder_name'] ?? null,
                        'masked_receiving_phone' => $dest['masked_receiving_phone'] ?? null,
                        'masked_bank_account_number' => $dest['masked_bank_account_number'] ?? null,
                    ] : null,
                    'created_at' => $refund->created_at?->toIso8601String(),
                    'approved_at' => $refund->approved_at?->toIso8601String(),
                    'processed_at' => $refund->processed_at?->toIso8601String(),
                ];
            });

        $destinations = CustomerRefundDestination::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->with('paymentMethod')
            ->orderByDesc('is_default')
            ->latest('id')
            ->get()
            ->map(fn (CustomerRefundDestination $d): array => $this->formatDestination($d));

        $eligibleOrders = Order::query()
            ->where('customer_id', $user->id)
            ->whereIn('payment_status', ['paid', 'partially_refunded'])
            ->with(['items', 'payments' => fn ($q) => $q->whereIn('status', ['paid', 'partially_refunded'])])
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(function (Order $order): ?array {
                $payment = $order->payments->first();
                if (! $payment) {
                    return null;
                }

                $committed = (float) Refund::query()
                    ->where('payment_id', $payment->id)
                    ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSING, Refund::STATUS_PROCESSED])
                    ->sum('amount');

                $remaining = round((float) $payment->amount - $committed, 2);
                if ($remaining <= 0) {
                    return null;
                }

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'payment_id' => $payment->id,
                    'payment_method' => $payment->payment_method,
                    'paid_amount' => (float) $payment->amount,
                    'remaining_refundable' => $remaining,
                    'supports_original_refund' => $payment->payment_method === 'cash_on_delivery',
                    'items' => $order->items->map(fn ($item): array => [
                        'id' => $item->id,
                        'item_name' => $item->item_name,
                        'quantity' => $item->quantity,
                        'refunded_quantity' => (int) $item->refunded_quantity,
                        'remaining_quantity' => max(0, (int) $item->quantity - (int) $item->refunded_quantity),
                        'unit_price' => (float) $item->unit_price,
                        'line_total' => (float) $item->line_total,
                    ])->values(),
                ];
            })
            ->filter()
            ->values();

        return response()->json([
            'data' => [
                'refunds' => $refunds,
                'destinations' => $destinations,
                'eligible_orders' => $eligibleOrders,
                'payment_methods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(),
            ],
        ]);
    }

    public function storeRefund(Request $request, RefundAllocationService $allocator): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'refund_type' => ['nullable', 'string', Rule::in(Refund::TYPES)],
            'order_item_id' => ['nullable', 'integer', 'exists:order_items,id', 'required_if:refund_type,item'],
            'quantity' => ['nullable', 'integer', 'min:1', 'required_if:refund_type,item'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'refund_method' => ['required', 'string', Rule::in([Refund::METHOD_ORIGINAL, Refund::METHOD_MANUAL])],
            'customer_refund_destination_id' => ['nullable', 'integer', 'exists:customer_refund_destinations,id'],
        ]);

        $user = $request->user();
        $order = Order::query()->findOrFail($validated['order_id']);
        abort_unless($order->customer_id === $user->id, 403);

        $result = DB::transaction(function () use ($request, $user, $order, $validated, $allocator): array {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $payment = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->whereIn('status', ['paid', 'partially_refunded'])
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $payment) {
                return ['error' => 'This order does not have a paid or partially refunded payment eligible for refund.', 'status' => 422];
            }

            if ($validated['refund_method'] === Refund::METHOD_ORIGINAL && $payment->payment_method === 'mmqr') {
                return [
                    'error' => 'MMQR payments do not support automatic gateway refunds. Please select manual refund and provide a receiving account.',
                    'status' => 422,
                ];
            }

            $destination = null;
            if ($validated['refund_method'] === Refund::METHOD_MANUAL) {
                if (empty($validated['customer_refund_destination_id'])) {
                    return ['error' => 'Please select a receiving account for manual refund.', 'status' => 422];
                }

                $destination = CustomerRefundDestination::query()
                    ->with('paymentMethod')
                    ->where('user_id', $user->id)
                    ->where('is_active', true)
                    ->find($validated['customer_refund_destination_id']);

                if (! $destination) {
                    return ['error' => 'Selected refund destination was not found.', 'status' => 422];
                }
            }

            $committed = (float) Refund::query()
                ->where('payment_id', $payment->id)
                ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSING, Refund::STATUS_PROCESSED])
                ->sum('amount');

            $remaining = round((float) $payment->amount - $committed, 2);
            $requested = round((float) $validated['amount'], 2);

            if ($requested > $remaining + 0.001) {
                return [
                    'error' => $remaining <= 0
                        ? 'This payment has no remaining refundable amount.'
                        : 'Refund amount cannot exceed the remaining refundable amount.',
                    'status' => 422,
                ];
            }

            $refundType = $validated['refund_type'] ?? Refund::TYPE_GENERAL;

            if ($refundType === Refund::TYPE_ITEM && ! empty($validated['order_item_id'])) {
                $duplicateItemRefund = Refund::query()
                    ->where('payment_id', $payment->id)
                    ->where('order_item_id', (int) $validated['order_item_id'])
                    ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSING])
                    ->exists();

                if ($duplicateItemRefund) {
                    return ['error' => 'A refund request for this item is already pending review.', 'status' => 422];
                }
            }

            try {
                $allocation = $allocator->allocate(
                    $lockedOrder,
                    $payment,
                    $refundType,
                    isset($validated['order_item_id']) ? (int) $validated['order_item_id'] : null,
                    isset($validated['quantity']) ? (int) $validated['quantity'] : null,
                    $requested
                );
            } catch (InvalidArgumentException $e) {
                return ['error' => $e->getMessage(), 'status' => 422];
            }

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'order_item_id' => $allocation['allocation_snapshot']['order_item_id'] ?? null,
                'refund_type' => $refundType,
                'refund_method' => $validated['refund_method'],
                'customer_refund_destination_id' => $destination?->id,
                'destination_snapshot' => $destination?->toSnapshot(),
                'quantity' => $allocation['allocation_snapshot']['quantity'] ?? null,
                'amount' => $allocation['amount'],
                'tax_refund_amount' => $allocation['tax_refund_amount'],
                'restaurant_adjustment_amount' => $allocation['restaurant_adjustment_amount'],
                'commission_adjustment_amount' => $allocation['commission_adjustment_amount'],
                'allocation_snapshot' => $allocation['allocation_snapshot'],
                'reason' => trim($validated['reason']),
                'status' => Refund::STATUS_PENDING,
                'requested_by' => $user->id,
            ]);

            $this->audit->record(
                $request,
                'refund.requested_by_customer',
                'payments',
                $refund,
                null,
                $refund->only(['payment_id', 'amount', 'refund_type', 'refund_method', 'status'])
            );

            return ['data' => $refund->load('destination.paymentMethod')];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json([
            'data' => $result['data'],
            'message' => 'Refund request submitted for review.',
        ], 201);
    }

    public function updateRefundDestination(Request $request, Refund $refund): JsonResponse
    {
        $refund->loadMissing('payment.order');
        abort_unless($refund->payment?->order?->customer_id === $request->user()->id, 403);

        if ($refund->status !== Refund::STATUS_PENDING) {
            return response()->json([
                'message' => 'Refund destination can only be updated while the refund is pending review.',
            ], 422);
        }

        $validated = $request->validate([
            'customer_refund_destination_id' => ['required', 'integer', 'exists:customer_refund_destinations,id'],
        ]);

        $destination = CustomerRefundDestination::query()
            ->with('paymentMethod')
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->findOrFail($validated['customer_refund_destination_id']);

        $refund->forceFill([
            'refund_method' => Refund::METHOD_MANUAL,
            'customer_refund_destination_id' => $destination->id,
            'destination_snapshot' => $destination->toSnapshot(),
        ])->save();

        return response()->json([
            'data' => $refund->refresh(),
            'message' => 'Refund destination updated.',
        ]);
    }

    public function storeDestination(Request $request): JsonResponse
    {
        $this->payoutService->ensurePaymentMethodsExist();

        $validated = $request->validate([
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'account_holder_name' => ['required', 'string', 'max:150'],
            'receiving_phone' => ['nullable', 'string', 'max:30'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'is_default' => ['sometimes', 'boolean'],
            'qr_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $method = PaymentMethod::query()->where('is_active', true)->findOrFail($validated['payment_method_id']);
        $phone = filled($validated['receiving_phone'] ?? null) ? $this->normalizer->normalizePhone((string) $validated['receiving_phone']) : null;
        $bankAcc = filled($validated['bank_account_number'] ?? null) ? preg_replace('/\s+/', '', trim((string) $validated['bank_account_number'])) : null;

        if ($method->requires_phone && blank($phone)) {
            return response()->json(['message' => "{$method->name} requires a receiving phone number."], 422);
        }
        if ($method->requires_account_number && blank($bankAcc)) {
            return response()->json(['message' => "{$method->name} requires a bank account number."], 422);
        }

        $user = $request->user();
        $dupQuery = CustomerRefundDestination::query()
            ->where('user_id', $user->id)
            ->where('payment_method_id', $method->id)
            ->where('is_active', true);
        $phone !== null ? $dupQuery->where('receiving_phone', $phone) : $dupQuery->whereNull('receiving_phone');
        $bankAcc !== null ? $dupQuery->where('bank_account_number', $bankAcc) : $dupQuery->whereNull('bank_account_number');

        if ($dupQuery->exists()) {
            return response()->json(['message' => 'This refund receiving account is already saved for the selected provider.'], 422);
        }

        $qrPath = $request->file('qr_image')
            ? $request->file('qr_image')->store('refund-qrs/'.$user->id, 'local')
            : null;

        $destination = DB::transaction(function () use ($user, $method, $validated, $phone, $bankAcc, $qrPath): CustomerRefundDestination {
            $isDefault = (bool) ($validated['is_default'] ?? false)
                || ! CustomerRefundDestination::query()->where('user_id', $user->id)->where('is_active', true)->exists();

            if ($isDefault) {
                CustomerRefundDestination::query()->where('user_id', $user->id)->update(['is_default' => false]);
            }

            return CustomerRefundDestination::create([
                'user_id' => $user->id,
                'payment_method_id' => $method->id,
                'account_holder_name' => trim($validated['account_holder_name']),
                'receiving_phone' => $phone,
                'bank_account_number' => $bankAcc,
                'qr_image_path' => $qrPath,
                'is_default' => $isDefault,
                'is_active' => true,
            ]);
        });

        return response()->json([
            'data' => $this->formatDestination($destination->load('paymentMethod')),
            'message' => 'Refund receiving account saved.',
        ], 201);
    }

    public function qrImage(Request $request, CustomerRefundDestination $destination): StreamedResponse
    {
        abort_unless($destination->user_id === $request->user()->id, 403);
        abort_if(blank($destination->qr_image_path) || ! Storage::disk('local')->exists($destination->qr_image_path), 404);

        return Storage::disk('local')->response($destination->qr_image_path);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDestination(CustomerRefundDestination $destination): array
    {
        return [
            'id' => $destination->id,
            'payment_method_id' => $destination->payment_method_id,
            'payment_method' => $destination->paymentMethod,
            'account_holder_name' => $destination->account_holder_name,
            'receiving_phone' => $destination->receiving_phone,
            'bank_account_number' => $destination->bank_account_number,
            'has_qr' => filled($destination->qr_image_path),
            'qr_url' => filled($destination->qr_image_path) ? route('customer.refund-destinations.qr', $destination) : null,
            'is_default' => $destination->is_default,
        ];
    }
}
