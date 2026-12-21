<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\AdvertisementInvoice;
use App\Services\Advertising\AdvertisingBillingService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdvertisementInvoiceController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = AdvertisementInvoice::query()
            ->with(['advertisement:id,name,title,approval_status,publication_status', 'restaurantProfile:id,name'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function markPaid(
        Request $request,
        AdvertisementInvoice $invoice,
        AdvertisingBillingService $billing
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

        $this->audit->record($request, 'advertisement_invoice.paid', 'advertisement_invoices', $paid, $old, $paid->only(['status', 'paid_at', 'payment_reference']));

        return response()->json(['data' => $paid]);
    }
}
