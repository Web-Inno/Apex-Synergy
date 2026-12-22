<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Services\AuditLogService;
use App\Services\Finance\SubscriptionBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionInvoiceController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = SubscriptionInvoice::query()
            ->with([
                'restaurantProfile:id,name,slug',
                'plan:id,name,slug,price,commission_rate',
                'previousPlan:id,name,slug,price',
            ])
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

    public function markPaid(
        Request $request,
        SubscriptionInvoice $invoice,
        SubscriptionBillingService $billing
    ): JsonResponse {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:30'],
            'payment_reference' => ['nullable', 'string', 'max:150'],
        ]);

        $old = $invoice->only(['status', 'paid_at', 'payment_reference']);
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

        return response()->json(['data' => $paid]);
    }
}
