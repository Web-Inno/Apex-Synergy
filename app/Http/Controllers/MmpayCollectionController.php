<?php

namespace App\Http\Controllers;

use App\Models\CodRemittance;
use App\Models\MmpayCollectionAttempt;
use App\Models\SubscriptionInvoice;
use App\Services\MmpayCollectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;

class MmpayCollectionController extends Controller
{
    public function __construct(
        private readonly MmpayCollectionService $collections
    ) {}

    public function initiateRestaurantSubscriptionInvoice(Request $request, SubscriptionInvoice $invoice): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile || (int) $invoice->restaurant_profile_id !== (int) $profile->id, 403);

        return $this->initiateFor(
            MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE,
            $invoice->id,
            $request->user()->id
        );
    }

    public function initiateRiderCodRemittance(Request $request, CodRemittance $remittance): JsonResponse
    {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile || (int) $remittance->delivery_partner_id !== (int) $profile->id, 403);

        return $this->initiateFor(
            MmpayCollectionAttempt::TYPE_COD_REMITTANCE,
            $remittance->id,
            $request->user()->id
        );
    }

    public function initiateAdminCollection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payable_type' => ['required', 'string', Rule::in(MmpayCollectionAttempt::PAYABLE_TYPES)],
            'payable_id' => ['required', 'integer', 'min:1'],
        ]);

        $this->authorizeAdminPayable($request, $validated['payable_type']);

        return $this->initiateFor(
            $validated['payable_type'],
            (int) $validated['payable_id'],
            $request->user()->id
        );
    }

    public function status(Request $request, string $gatewayOrderId): JsonResponse
    {
        $attempt = MmpayCollectionAttempt::query()
            ->where('gateway_order_id', $gatewayOrderId)
            ->firstOrFail();

        $this->authorizeAttemptViewer($request, $attempt);

        if ($attempt->status === MmpayCollectionAttempt::STATUS_PENDING && $request->boolean('sync')) {
            $attempt = $this->collections->syncAttempt($attempt);
        }

        return response()->json([
            'data' => $this->formatAttempt($attempt),
        ]);
    }

    private function initiateFor(string $payableType, int $payableId, int $actorId): JsonResponse
    {
        try {
            $attempt = $this->collections->initiate($payableType, $payableId, $actorId);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'data' => $this->formatAttempt($attempt),
        ]);
    }

    private function authorizeAdminPayable(Request $request, string $payableType): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $allowed = match ($payableType) {
            MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE => $user->hasPermission('payments.manage'),
            MmpayCollectionAttempt::TYPE_COD_REMITTANCE => $user->hasPermission('cod.remit') || $user->hasPermission('payments.manage'),
            default => false,
        };

        abort_unless($allowed, 403);
    }

    private function authorizeAttemptViewer(Request $request, MmpayCollectionAttempt $attempt): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($user->role?->slug === 'admin') {
            $this->authorizeAdminPayable($request, $attempt->payable_type);

            return;
        }

        $restaurantId = $user->restaurantProfile?->id;
        $partnerId = $user->deliveryPartnerProfile?->id;

        if ($attempt->payable_type === MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE && $restaurantId !== null) {
            $owns = SubscriptionInvoice::query()
                ->whereKey($attempt->payable_id)
                ->where('restaurant_profile_id', $restaurantId)
                ->exists();
            if ($owns) {
                return;
            }
        }

        if ($attempt->payable_type === MmpayCollectionAttempt::TYPE_COD_REMITTANCE && $partnerId !== null) {
            $owns = CodRemittance::query()
                ->whereKey($attempt->payable_id)
                ->where('delivery_partner_id', $partnerId)
                ->exists();
            if ($owns) {
                return;
            }
        }

        abort(403);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAttempt(MmpayCollectionAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'payable_type' => $attempt->payable_type,
            'payable_id' => $attempt->payable_id,
            'order_id' => $attempt->gateway_order_id,
            'amount_mmk' => (int) $attempt->amount_mmk,
            'currency' => $attempt->currency,
            'status' => $attempt->status,
            'qr' => $attempt->qr_string,
            'vendor_qr_ref_id' => $attempt->vendor_qr_ref_id,
            'reconciliation_note' => $attempt->reconciliation_note,
            'paid_at' => $attempt->paid_at?->toIso8601String(),
            'expires_at' => $attempt->expires_at?->toIso8601String(),
        ];
    }
}
