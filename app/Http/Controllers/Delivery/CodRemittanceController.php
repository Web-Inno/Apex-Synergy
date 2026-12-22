<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\CodRemittance;
use App\Models\MmpayCollectionAttempt;
use App\Services\Finance\PaymentLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CodRemittanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        $remittances = CodRemittance::query()
            ->where('delivery_partner_id', $profile->id)
            ->with('order:id,order_number,total_amount,completed_at')
            ->latest('id')
            ->get();

        $summary = [
            'pending_amount' => round((float) $remittances->where('status', CodRemittance::STATUS_PENDING)->sum('amount_collected'), 2),
            'submitted_amount' => round((float) $remittances->where('status', CodRemittance::STATUS_SUBMITTED)->sum('amount_collected'), 2),
            'verified_amount' => round((float) $remittances->where('status', CodRemittance::STATUS_VERIFIED)->sum('amount_remitted'), 2),
            'outstanding_amount' => round((float) $remittances
                ->whereIn('status', [
                    CodRemittance::STATUS_PENDING,
                    CodRemittance::STATUS_SUBMITTED,
                    CodRemittance::STATUS_DISPUTED,
                ])
                ->sum(fn (CodRemittance $remittance) => max(0.0, (float) $remittance->amount_collected - (float) $remittance->amount_remitted)), 2),
        ];

        return response()->json([
            'data' => $remittances,
            'summary' => $summary,
        ]);
    }

    public function submit(
        Request $request,
        CodRemittance $remittance,
        PaymentLedgerService $paymentLedger
    ): JsonResponse {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile || $remittance->delivery_partner_id !== $profile->id, 403);

        if (MmpayCollectionAttempt::hasActivePendingFor(MmpayCollectionAttempt::TYPE_COD_REMITTANCE, $remittance->id)) {
            return response()->json([
                'message' => 'An active MMQR payment attempt is pending for this COD remittance.',
            ], 422);
        }

        $validated = $request->validate([
            'remittance_reference' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $paymentLedger->submitCodRemittance(
                $remittance,
                $validated['remittance_reference'],
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $updated]);
    }
}
