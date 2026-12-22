<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MmpayCollectionAttempt;
use App\Models\SubscriptionInvoice;
use App\Models\RestaurantSubscription;
use App\Services\AuditLogService;
use App\Services\Export\ExcelExportService;
use App\Services\Finance\SubscriptionBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SubscriptionInvoiceController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = SubscriptionInvoice::query()
            ->with(['restaurantProfile:id,name,slug', 'plan:id,name,slug,price,commission_rate'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.trim($request->string('q')->toString()).'%';
            $query->where(function ($builder) use ($term): void {
                $builder
                    ->where('invoice_number', 'like', $term)
                    ->orWhere('payment_reference', 'like', $term)
                    ->orWhereHas('restaurantProfile', function ($restaurantQuery) use ($term): void {
                        $restaurantQuery->where('name', 'like', $term)
                            ->orWhere('slug', 'like', $term);
                    });
            });
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function export(Request $request, ExcelExportService $excel): BinaryFileResponse
    {
        $query = SubscriptionInvoice::query()
            ->with(['restaurantProfile:id,name,slug', 'plan:id,name,slug,price,commission_rate'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.trim($request->string('q')->toString()).'%';
            $query->where(function ($builder) use ($term): void {
                $builder
                    ->where('invoice_number', 'like', $term)
                    ->orWhere('payment_reference', 'like', $term)
                    ->orWhereHas('restaurantProfile', function ($restaurantQuery) use ($term): void {
                        $restaurantQuery->where('name', 'like', $term)
                            ->orWhere('slug', 'like', $term);
                    });
            });
        }

        $rows = [];
        $query->limit(10000)->get()->each(function (SubscriptionInvoice $inv) use (&$rows): void {
            $rows[] = [
                $inv->invoice_number,
                $inv->restaurantProfile?->name,
                $inv->plan?->name,
                ucfirst((string) $inv->billing_cycle),
                (float) $inv->amount,
                strtoupper((string) ($inv->payment_method ?: 'mmqr')),
                $inv->payment_reference,
                ucfirst((string) $inv->status),
                $inv->issued_at?->format('Y-m-d H:i:s'),
                $inv->due_at?->format('Y-m-d H:i:s'),
                $inv->paid_at?->format('Y-m-d H:i:s'),
            ];
        });

        return $excel->download('subscription-invoices-'.now()->format('Y-m-d').'.xlsx', [
            [
                'name' => 'Subscription Invoices',
                'headers' => [
                    'Invoice Number',
                    'Restaurant',
                    'Plan',
                    'Billing Cycle',
                    'Amount (MMK)',
                    'Payment Method',
                    'Payment Reference',
                    'Status',
                    'Issued At',
                    'Due At',
                    'Paid At',
                ],
                'rows' => $rows,
            ],
        ]);
    }

    public function markPaid(
        Request $request,
        SubscriptionInvoice $invoice,
        SubscriptionBillingService $billing
    ): JsonResponse {
        if ($invoice->status === SubscriptionInvoice::STATUS_PAID) {
            return response()->json([
                'message' => 'This subscription invoice is already paid.',
            ], 422);
        }

        if ((float) $invoice->amount > 0) {
            return response()->json([
                'message' => 'Subscription invoices must be paid via verified MMQR; manual payment marking is disabled.',
            ], 422);
        }

        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:30'],
            'payment_reference' => [
                Rule::requiredIf(fn () => (float) $invoice->amount > 0),
                'nullable',
                'string',
                'max:150',
            ],
        ]);

        if (MmpayCollectionAttempt::hasActivePendingFor(MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE, $invoice->id)) {
            return response()->json([
                'message' => 'An active MMQR payment attempt is pending for this invoice. Wait for it to complete or expire before confirming manually.',
            ], 422);
        }

        $old = $invoice->only(['status', 'paid_at', 'payment_reference']);
        $subscription = RestaurantSubscription::query()->find($invoice->restaurant_subscription_id);
        $oldSubscription = $subscription?->only(['status', 'starts_at', 'ends_at']);
        $paid = $billing->markInvoicePaid(
            $invoice,
            $request->user()->id,
            $validated['payment_method'] ?? null,
            $validated['payment_reference'] ?? null
        );

        $this->audit->record(
            $request,
            'subscription_invoice.paid',
            'subscription_invoices',
            $paid,
            $old,
            $paid->only(['status', 'paid_at', 'payment_reference'])
        );

        $activated = $subscription?->refresh();
        if ($activated !== null && $oldSubscription !== null && $oldSubscription['status'] !== $activated->status) {
            $this->audit->record(
                $request,
                $oldSubscription['starts_at'] !== null ? 'subscription.renewal.queued' : 'subscription.activated',
                'subscriptions',
                $activated,
                $oldSubscription,
                $activated->only(['status', 'starts_at', 'ends_at'])
            );
        }

        return response()->json(['data' => $paid]);
    }
}
