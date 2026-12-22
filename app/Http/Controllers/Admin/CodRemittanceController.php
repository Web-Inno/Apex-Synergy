<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CodRemittance;
use App\Models\MmpayCollectionAttempt;
use App\Services\AuditLogService;
use App\Services\Finance\PaymentLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CodRemittanceController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = CodRemittance::query()
            ->with([
                'order:id,order_number,total_amount,completed_at',
                'rider:id,name,email,phone',
                'deliveryPartner:id,user_id,vehicle_type,vehicle_number',
            ])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('rider_id')) {
            $query->where('rider_id', (int) $request->input('rider_id'));
        }

        return response()->json([
            'data' => $query->paginate(20),
        ]);
    }

    public function verify(
        Request $request,
        CodRemittance $remittance,
        PaymentLedgerService $paymentLedger
    ): JsonResponse {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (MmpayCollectionAttempt::hasActivePendingFor(MmpayCollectionAttempt::TYPE_COD_REMITTANCE, $remittance->id)) {
            return response()->json([
                'message' => 'An active MMQR remittance attempt is pending for this record. Wait for it to complete or expire before verifying manually.',
            ], 422);
        }

        $oldValues = [
            'status' => $remittance->status,
            'amount_remitted' => $remittance->amount_remitted,
        ];

        try {
            $verified = $paymentLedger->verifyCodRemittance(
                $remittance,
                $request->user()->id,
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record(
            $request,
            'cod_remittance.verified',
            'cod_remittances',
            $verified,
            $oldValues,
            [
                'status' => $verified->status,
                'amount_remitted' => $verified->amount_remitted,
                'verified_by' => $verified->verified_by,
            ]
        );

        return response()->json(['data' => $verified]);
    }
}
