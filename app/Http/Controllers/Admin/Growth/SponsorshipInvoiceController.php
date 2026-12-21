<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\SponsorshipInvoice;
use App\Services\AuditLogService;
use App\Services\Sponsorship\SponsorshipBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SponsorshipInvoiceController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SponsorshipInvoice::query()
                ->with(['sponsorship:id,reference,title,status', 'businessPartner:id,name', 'restaurantProfile:id,name'])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function markPaid(
        Request $request,
        SponsorshipInvoice $invoice,
        SponsorshipBillingService $billing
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

        $this->audit->record($request, 'sponsorship_invoice.paid', 'sponsorship_invoices', $paid, $old, $paid->only(['status', 'paid_at', 'payment_reference']));

        return response()->json(['data' => $paid]);
    }
}
