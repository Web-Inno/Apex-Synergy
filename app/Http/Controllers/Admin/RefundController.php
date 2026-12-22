<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Notifications\RefundStatusNotification;
use App\Services\AuditLogService;
use App\Services\Export\ExcelExportService;
use App\Services\Finance\RefundAllocationService;
use App\Services\Finance\RefundLedgerService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            ->with([
                'payment:id,order_id,payment_method,transaction_reference,mmpay_transaction_ref,amount,status',
                'payment.order:id,customer_id,order_number,payment_status',
                'payment.order.customer:id,name,phone',
                'approver:id,name',
                'processor:id,name',
                'destination.paymentMethod',
            ])
            ->when($filters['status'] ?? null, fn ($builder, string $status) => $builder->where('status', $status))
            ->when($filters['payment_id'] ?? null, fn ($builder, int|string $paymentId) => $builder->where('payment_id', $paymentId));

        $paginator = $query->latest('id')->paginate((int) ($filters['per_page'] ?? 15));

        $items = collect($paginator->items())->map(function (Refund $refund): array {
            $arr = $refund->toArray();
            $qrPath = $refund->destination_snapshot['qr_image_path'] ?? $refund->destination?->qr_image_path;
            $arr['qr_url'] = filled($qrPath) ? route('admin.refunds.qr', $refund) : null;
            $arr['receipt_url'] = filled($refund->transfer_receipt_path) ? route('admin.refunds.receipt', $refund) : null;

            return $arr;
        })->all();

        return response()->json([
            'data' => $items,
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

    public function export(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(Refund::STATUSES)],
            'payment_id' => ['nullable', 'integer', 'exists:payments,id'],
        ]);

        $rows = [];
        Refund::query()
            ->with([
                'payment:id,order_id,payment_method,transaction_reference,mmpay_transaction_ref,amount,status',
                'payment.order:id,customer_id,order_number,payment_status',
                'payment.order.customer:id,name,phone',
                'approver:id,name',
                'processor:id,name',
            ])
            ->when($filters['status'] ?? null, fn ($builder, string $status) => $builder->where('status', $status))
            ->when($filters['payment_id'] ?? null, fn ($builder, int|string $paymentId) => $builder->where('payment_id', $paymentId))
            ->latest('id')
            ->limit(10000)
            ->get()
            ->each(function (Refund $refund) use (&$rows): void {
                $rows[] = [
                    $refund->id,
                    $refund->payment?->order?->order_number,
                    $refund->payment?->order?->customer?->name,
                    $refund->payment?->payment_method,
                    (float) $refund->amount,
                    ucfirst((string) $refund->status),
                    $refund->reason,
                    $refund->approver?->name,
                    $refund->processor?->name,
                    $refund->processed_at?->format('Y-m-d H:i:s'),
                    $refund->created_at?->format('Y-m-d H:i:s'),
                ];
            });

        return $excel->download('refunds-'.now()->format('Y-m-d').'.xlsx', [
            [
                'name' => 'Refunds',
                'headers' => [
                    'Refund ID',
                    'Order Number',
                    'Customer',
                    'Payment Method',
                    'Amount (MMK)',
                    'Status',
                    'Reason',
                    'Approved By',
                    'Processed By',
                    'Processed At',
                    'Requested At',
                ],
                'rows' => $rows,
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

    public function destinationQr(Refund $refund): StreamedResponse
    {
        $qrPath = $refund->destination_snapshot['qr_image_path'] ?? $refund->destination?->qr_image_path;
        abort_if(blank($qrPath) || ! Storage::disk('local')->exists($qrPath), 404);

        return Storage::disk('local')->response($qrPath);
    }

    public function transferReceipt(Refund $refund): StreamedResponse
    {
        abort_if(blank($refund->transfer_receipt_path) || ! Storage::disk('local')->exists($refund->transfer_receipt_path), 404);

        return Storage::disk('local')->response($refund->transfer_receipt_path);
    }

    public function process(Request $request, Refund $refund): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                Refund::STATUS_APPROVED,
                Refund::STATUS_PROCESSING,
                Refund::STATUS_PROCESSED,
                Refund::STATUS_REJECTED,
                Refund::STATUS_FAILED,
            ])],
            'reason' => ['nullable', 'string', 'max:1000'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'execution_method' => ['nullable', 'string', Rule::in(['original_payment', 'cash', 'kbzpay', 'wavepay', 'ayapay', 'cbpay', 'bank_transfer'])],
            'external_transaction_reference' => ['nullable', 'string', 'max:150', Rule::unique('refunds', 'external_transaction_reference')->ignore($refund->id)],
            'transfer_receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $paymentId = $refund->payment_id;
        $receiptPath = $request->file('transfer_receipt')
            ? $request->file('transfer_receipt')->store('refund-receipts/'.$refund->id, 'local')
            : null;

        $result = DB::transaction(function () use ($request, $refund, $paymentId, $validated, $receiptPath) {
            $payment = Payment::query()
                ->whereKey($paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->with('customer')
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

            $updates = [
                'status' => $newStatus,
                'admin_note' => $validated['admin_note'] ?? $lockedRefund->admin_note,
                'execution_method' => $validated['execution_method'] ?? $lockedRefund->execution_method,
                'external_transaction_reference' => $validated['external_transaction_reference'] ?? $lockedRefund->external_transaction_reference,
                'transfer_receipt_path' => $receiptPath ?? $lockedRefund->transfer_receipt_path,
            ];

            if ($newStatus === Refund::STATUS_APPROVED && $lockedRefund->approved_at === null) {
                $updates['approved_by'] = $request->user()->id;
                $updates['approved_at'] = now();
            }

            if ($newStatus === Refund::STATUS_REJECTED) {
                $updates['rejection_reason'] = $validated['reason'] ?? $lockedRefund->rejection_reason;
            }

            if ($newStatus === Refund::STATUS_FAILED) {
                $updates['failed_reason'] = $validated['reason'] ?? $lockedRefund->failed_reason;
            }

            if (in_array($newStatus, [Refund::STATUS_PROCESSED, Refund::STATUS_REJECTED, Refund::STATUS_FAILED], true)) {
                $updates['processed_by'] = $request->user()->id;
                $updates['processed_at'] = now();
            }

            $lockedRefund->forceFill($updates)->save();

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
                    'execution_method' => $lockedRefund->execution_method,
                    'external_transaction_reference' => $lockedRefund->external_transaction_reference,
                ]
            );

            $customer = $order?->customer;
            if ($customer && $oldStatus !== $newStatus) {
                DB::afterCommit(function () use ($customer, $lockedRefund, $newStatus): void {
                    $label = match ($newStatus) {
                        Refund::STATUS_APPROVED => 'Refund Approved',
                        Refund::STATUS_PROCESSING => 'Refund Processing',
                        Refund::STATUS_PROCESSED => 'Refund Completed',
                        Refund::STATUS_REJECTED => 'Refund Rejected',
                        Refund::STATUS_FAILED => 'Refund Failed',
                        default => 'Refund Updated',
                    };
                    $msg = "Your refund request #{$lockedRefund->id} (".number_format((float) $lockedRefund->amount)." MMK) is now {$newStatus}.";
                    $customer->notify(new RefundStatusNotification($lockedRefund, $label, $msg));
                });
            }

            return ['data' => $lockedRefund->refresh()];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json($result);
    }
}
