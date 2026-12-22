<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\AuditLogService;
use App\Services\Finance\RefundAllocationService;
use App\Services\Finance\RefundLedgerService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class RefundController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.refunds.index');
        }

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(Refund::STATUSES)],
            'payment_id' => ['nullable', 'integer', 'exists:payments,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Refund::query()
            ->with(['payment.order:id,order_number,payment_status', 'processor:id,name'])
            ->when($filters['status'] ?? null, fn ($builder, string $status) => $builder->where('status', $status))
            ->when($filters['payment_id'] ?? null, fn ($builder, int|string $paymentId) => $builder->where('payment_id', $paymentId));

        $paginator = $query->latest('id')->paginate((int) ($filters['per_page'] ?? 15));

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'reason' => ['required', 'string', 'max:1000'],
            'refund_type' => ['nullable', 'string', Rule::in(Refund::TYPES)],
            'order_item_id' => ['nullable', 'integer', 'exists:order_items,id', 'required_if:refund_type,item'],
            'quantity' => ['nullable', 'integer', 'min:1', 'required_if:refund_type,item'],
        ]);

        $result = DB::transaction(function () use ($request, $payment, $validated) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedPayment->status, ['paid', 'partially_refunded'], true)) {
                return [
                    'error' => "Only paid or partially refunded payments can be refunded (current status: {$lockedPayment->status}).",
                    'status' => 422,
                ];
            }

            $committed = (float) Refund::query()
                ->where('payment_id', $lockedPayment->id)
                ->whereIn('status', [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSED])
                ->sum('amount');

            $remaining = round((float) $lockedPayment->amount - $committed, 2);
            $requested = round((float) $validated['amount'], 2);

            if ($requested > $remaining + 0.001) {
                return [
                    'error' => $remaining <= 0
                        ? 'This payment has no remaining refundable amount.'
                        : 'Refund amount cannot exceed the remaining refundable amount.',
                    'status' => 422,
                ];
            }

            $order = Order::query()
                ->whereKey($lockedPayment->order_id)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                return [
                    'error' => 'The payment is not linked to an order and cannot be allocated.',
                    'status' => 422,
                ];
            }

            $refundType = $validated['refund_type'] ?? Refund::TYPE_GENERAL;

            try {
                $allocation = app(RefundAllocationService::class)->allocate(
                    $order,
                    $lockedPayment,
                    $refundType,
                    isset($validated['order_item_id']) ? (int) $validated['order_item_id'] : null,
                    isset($validated['quantity']) ? (int) $validated['quantity'] : null,
                    (float) $validated['amount']
                );
            } catch (InvalidArgumentException $e) {
                return ['error' => $e->getMessage(), 'status' => 422];
            }

            $refund = Refund::create([
                'payment_id' => $lockedPayment->id,
                'order_item_id' => $allocation['allocation_snapshot']['order_item_id'] ?? null,
                'refund_type' => $refundType,
                'quantity' => $allocation['allocation_snapshot']['quantity'] ?? null,
                'amount' => $allocation['amount'],
                'tax_refund_amount' => $allocation['tax_refund_amount'],
                'restaurant_adjustment_amount' => $allocation['restaurant_adjustment_amount'],
                'commission_adjustment_amount' => $allocation['commission_adjustment_amount'],
                'allocation_snapshot' => $allocation['allocation_snapshot'],
                'reason' => $validated['reason'],
                'status' => Refund::STATUS_PENDING,
                'requested_by' => $request->user()->id,
            ]);

            $this->audit->record(
                $request,
                'refund.created',
                'payments',
                $refund,
                null,
                $refund->only([
                    'payment_id',
                    'amount',
                    'reason',
                    'status',
                    'refund_type',
                    'order_item_id',
                    'quantity',
                    'tax_refund_amount',
                    'restaurant_adjustment_amount',
                    'commission_adjustment_amount',
                ])
            );

            return ['data' => $refund];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json($result, 201);
    }

    public function process(Request $request, Refund $refund): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([Refund::STATUS_APPROVED, Refund::STATUS_PROCESSED, Refund::STATUS_REJECTED])],
        ]);

        $paymentId = $refund->payment_id;

        $result = DB::transaction(function () use ($request, $refund, $paymentId, $validated) {
            $payment = Payment::query()
                ->whereKey($paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($payment->order_id)
                ->lockForUpdate()
                ->first();

            $lockedRefund = Refund::query()
                ->whereKey($refund->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newStatus = $validated['status'];

            if (! $lockedRefund->canTransitionTo($newStatus)) {
                return [
                    'error' => $lockedRefund->isTerminal()
                        ? 'This refund has already reached a terminal status.'
                        : "Refund cannot transition from {$lockedRefund->status} to {$newStatus}.",
                    'status' => 422,
                ];
            }

            $oldStatus = $lockedRefund->status;
            $oldPaymentStatus = $payment->status;
            $newPaymentStatus = $payment->status;

            if ($newStatus === Refund::STATUS_PROCESSED) {
                if (! in_array($payment->status, ['paid', 'partially_refunded'], true)) {
                    return [
                        'error' => "Only paid or partially refunded payments can be processed for refund (current status: {$payment->status}).",
                        'status' => 422,
                    ];
                }

                $processedElsewhere = (float) Refund::query()
                    ->where('payment_id', $payment->id)
                    ->where('status', Refund::STATUS_PROCESSED)
                    ->whereKeyNot($lockedRefund->id)
                    ->sum('amount');

                $projectedTotal = round($processedElsewhere + (float) $lockedRefund->amount, 2);

                if ($projectedTotal > round((float) $payment->amount, 2) + 0.001) {
                    return [
                        'error' => 'Processed refunds would exceed the original payment amount.',
                        'status' => 422,
                    ];
                }
            }

            $lockedRefund->forceFill([
                'status' => $newStatus,
                'processed_by' => $request->user()->id,
                'processed_at' => in_array($newStatus, [Refund::STATUS_PROCESSED, Refund::STATUS_REJECTED], true) ? now() : null,
            ])->save();

            if ($newStatus === Refund::STATUS_PROCESSED) {
                $totalRefunded = (float) Refund::query()
                    ->where('payment_id', $payment->id)
                    ->where('status', Refund::STATUS_PROCESSED)
                    ->sum('amount');

                $newPaymentStatus = $totalRefunded >= (float) $payment->amount - 0.001
                    ? 'refunded'
                    : 'partially_refunded';

                $payment->forceFill(['status' => $newPaymentStatus])->save();

                if ($order) {
                    $order->forceFill(['payment_status' => $newPaymentStatus])->save();

                    $statusService = app(OrderStatusService::class);

                    if ($order->order_status === 'delivered') {
                        $statusService->transition(
                            $order,
                            'completed',
                            $request->user(),
                            'Delivered order completed during refund processing.'
                        );
                    } elseif ($newPaymentStatus === 'refunded' && $statusService->canTransition($order->order_status, 'cancelled')) {
                        $statusService->transition(
                            $order,
                            'cancelled',
                            $request->user(),
                            'Order cancelled because the payment was fully refunded.'
                        );
                    }
                }

                app(RefundLedgerService::class)->recordRefundProcessed(
                    $lockedRefund,
                    $payment,
                    $order?->refresh(),
                    $request->user()->id
                );
            }

            $this->audit->record(
                $request,
                'refund.'.$newStatus,
                'payments',
                $lockedRefund,
                [
                    'status' => $oldStatus,
                    'payment_status' => $oldPaymentStatus,
                ],
                [
                    'status' => $newStatus,
                    'payment_status' => $payment->refresh()->status,
                ]
            );

            return ['data' => $lockedRefund->refresh()];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json($result);
    }
}
