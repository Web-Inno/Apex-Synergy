<?php

namespace App\Services;

use App\Models\CodRemittance;
use App\Models\MmpayCollectionAttempt;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Services\Finance\PaymentLedgerService;
use App\Services\Finance\SubscriptionBillingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class MmpayCollectionService
{
    public const ATTEMPT_TTL_MINUTES = 15;

    public function __construct(
        private readonly MmpayService $mmpay,
        private readonly SubscriptionBillingService $subscriptionBilling,
        private readonly PaymentLedgerService $paymentLedger,
    ) {}

    public function initiate(string $payableType, int $payableId, int $actorId): MmpayCollectionAttempt
    {
        if (! in_array($payableType, MmpayCollectionAttempt::PAYABLE_TYPES, true)) {
            throw new InvalidArgumentException('Unsupported MMQR payable type.');
        }

        $lock = Cache::lock("mmpay_collect:{$payableType}:{$payableId}", 15);
        if (! $lock->get()) {
            throw new RuntimeException('An MMQR payment request is already in progress. Please try again shortly.');
        }

        try {
            $prep = DB::transaction(function () use ($payableType, $payableId): array {
                $payable = $this->resolvePayable($payableType, $payableId, true);
                $spec = $this->validatePayableAndExtractSpec($payable);

                $active = MmpayCollectionAttempt::query()
                    ->where('payable_type', $payableType)
                    ->where('payable_id', $payableId)
                    ->where('status', MmpayCollectionAttempt::STATUS_PENDING)
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                if ($active !== null && ($active->expires_at === null || $active->expires_at->isFuture())) {
                    return ['reuse' => $active];
                }

                return [
                    'expired_pending_id' => $active?->id,
                    'spec' => $spec,
                ];
            });

            if (isset($prep['reuse'])) {
                return $prep['reuse'];
            }

            if (! empty($prep['expired_pending_id'])) {
                $expiredPending = MmpayCollectionAttempt::query()->find($prep['expired_pending_id']);
                if ($expiredPending !== null) {
                    $synced = $this->syncAttempt($expiredPending);
                    if ($synced->status === MmpayCollectionAttempt::STATUS_PAID
                        || $synced->status === MmpayCollectionAttempt::STATUS_RECONCILIATION_REQUIRED) {
                        return $synced;
                    }
                    if ($synced->status === MmpayCollectionAttempt::STATUS_PENDING) {
                        $synced->forceFill(['status' => MmpayCollectionAttempt::STATUS_EXPIRED])->save();
                    }
                }
            }

            $spec = $prep['spec'];
            $gatewayOrderId = $this->buildGatewayOrderId($payableType, $payableId);

            // Provider network call runs outside DB transaction.
            $gatewayResponse = $this->mmpay->createOrder(
                $gatewayOrderId,
                $spec['amount_mmk'],
                [[
                    'name' => $spec['label'],
                    'amount' => $spec['amount_mmk'],
                    'quantity' => 1,
                ]],
                null,
                $spec['custom_message']
            );

            $vendorQrRefId = $gatewayResponse['vendorQrRefId']
                ?? $gatewayResponse['transactionRefId']
                ?? $gatewayResponse['transactionRef']
                ?? null;
            $qrString = is_string($gatewayResponse['qr'] ?? null) ? $gatewayResponse['qr'] : null;

            return DB::transaction(function () use (
                $payableType,
                $payableId,
                $gatewayOrderId,
                $spec,
                $vendorQrRefId,
                $qrString,
                $actorId
            ): MmpayCollectionAttempt {
                $existingActive = MmpayCollectionAttempt::query()
                    ->where('payable_type', $payableType)
                    ->where('payable_id', $payableId)
                    ->where('status', MmpayCollectionAttempt::STATUS_PENDING)
                    ->where(function ($query): void {
                        $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->lockForUpdate()
                    ->first();

                if ($existingActive !== null) {
                    return $existingActive;
                }

                return MmpayCollectionAttempt::create([
                    'payable_type' => $payableType,
                    'payable_id' => $payableId,
                    'gateway_order_id' => $gatewayOrderId,
                    'amount_mmk' => $spec['amount_mmk'],
                    'currency' => 'MMK',
                    'status' => MmpayCollectionAttempt::STATUS_PENDING,
                    'vendor_qr_ref_id' => $vendorQrRefId,
                    'qr_string' => $qrString,
                    'initiated_by' => $actorId,
                    'provider_status' => 'PENDING',
                    'expires_at' => now()->addMinutes(self::ATTEMPT_TTL_MINUTES),
                ]);
            });
        } finally {
            optional($lock)->release();
        }
    }

    public function syncAttempt(MmpayCollectionAttempt $attempt): MmpayCollectionAttempt
    {
        if ($attempt->isTerminal()) {
            return $attempt;
        }

        try {
            $remote = $this->mmpay->getTransaction($attempt->gateway_order_id);
        } catch (Throwable) {
            return $attempt->refresh();
        }

        $remoteStatus = strtoupper((string) ($remote['status'] ?? ''));
        if ($remoteStatus === '' || $remoteStatus === 'PENDING') {
            return $attempt->refresh();
        }

        $this->handleGatewayOutcome($attempt->gateway_order_id, $remoteStatus, $remote);

        return $attempt->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{found: bool, status?: string, idempotent?: bool}
     */
    public function handleGatewayOutcome(string $gatewayOrderId, string $incomingStatus, array $payload): array
    {
        $attempt = MmpayCollectionAttempt::query()
            ->where('gateway_order_id', $gatewayOrderId)
            ->first();

        if ($attempt === null) {
            return ['found' => false];
        }

        $normalizedStatus = strtoupper(trim($incomingStatus));
        $transactionRef = $payload['vendorQrRefId']
            ?? $payload['transactionRefId']
            ?? $payload['transactionRef']
            ?? $payload['transaction_ref']
            ?? $payload['mmpay_transaction_ref']
            ?? null;

        if ($normalizedStatus === 'SUCCESS') {
            $verifiedPayload = $this->ensureAuthoritativeAmountAndCurrency($attempt, $payload);

            return $this->finalizeSuccess($attempt->id, $transactionRef, $verifiedPayload);
        }

        $mappedStatus = match ($normalizedStatus) {
            'FAILED' => MmpayCollectionAttempt::STATUS_FAILED,
            'CANCELLED' => MmpayCollectionAttempt::STATUS_CANCELLED,
            'EXPIRED' => MmpayCollectionAttempt::STATUS_EXPIRED,
            default => null,
        };

        if ($mappedStatus === null) {
            return ['found' => true, 'status' => $attempt->status, 'idempotent' => true];
        }

        return DB::transaction(function () use ($attempt, $mappedStatus, $normalizedStatus, $transactionRef): array {
            $locked = MmpayCollectionAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === MmpayCollectionAttempt::STATUS_PAID
                || $locked->status === MmpayCollectionAttempt::STATUS_RECONCILIATION_REQUIRED) {
                return ['found' => true, 'status' => $locked->status, 'idempotent' => true];
            }

            $locked->forceFill([
                'status' => $mappedStatus,
                'provider_status' => $normalizedStatus,
                'vendor_qr_ref_id' => $transactionRef ?? $locked->vendor_qr_ref_id,
            ])->save();

            return ['found' => true, 'status' => $mappedStatus, 'idempotent' => false];
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{amount: ?int, currency: ?string, vendor_qr_ref_id: ?string, lookup_failed: bool}
     */
    private function ensureAuthoritativeAmountAndCurrency(MmpayCollectionAttempt $attempt, array $payload): array
    {
        $amount = array_key_exists('amount', $payload) && is_numeric($payload['amount'])
            ? (int) $payload['amount']
            : null;
        $currency = isset($payload['currency']) ? strtoupper(trim((string) $payload['currency'])) : null;
        $ref = $payload['vendorQrRefId']
            ?? $payload['transactionRefId']
            ?? $payload['transactionRef']
            ?? null;
        $lookupFailed = false;

        if ($amount === null || $currency === null || $currency === '') {
            try {
                $remote = $this->mmpay->getTransaction($attempt->gateway_order_id);
                if ($amount === null && isset($remote['amount']) && is_numeric($remote['amount'])) {
                    $amount = (int) $remote['amount'];
                }
                if (($currency === null || $currency === '') && isset($remote['currency'])) {
                    $currency = strtoupper(trim((string) $remote['currency']));
                }
                $ref = $ref ?? ($remote['vendorQrRefId'] ?? $remote['transactionRefId'] ?? null);
            } catch (Throwable) {
                $lookupFailed = true;
            }
        }

        return [
            'amount' => $amount,
            'currency' => $currency,
            'vendor_qr_ref_id' => is_string($ref) ? $ref : null,
            'lookup_failed' => $lookupFailed,
        ];
    }

    /**
     * @param  array{amount: ?int, currency: ?string, vendor_qr_ref_id: ?string, lookup_failed: bool}  $verified
     * @return array{found: bool, status: string, idempotent: bool}
     */
    private function finalizeSuccess(int $attemptId, ?string $transactionRef, array $verified): array
    {
        return DB::transaction(function () use ($attemptId, $transactionRef, $verified): array {
            $locked = MmpayCollectionAttempt::query()
                ->whereKey($attemptId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === MmpayCollectionAttempt::STATUS_PAID
                || $locked->status === MmpayCollectionAttempt::STATUS_RECONCILIATION_REQUIRED) {
                return ['found' => true, 'status' => $locked->status, 'idempotent' => true];
            }

            $finalRef = $verified['vendor_qr_ref_id'] ?? $transactionRef ?? $locked->vendor_qr_ref_id;
            $providerAmount = $verified['amount'];
            $providerCurrency = $verified['currency'];

            if ($providerAmount === null || $providerCurrency === null || $providerCurrency === '') {
                $locked->forceFill([
                    'status' => MmpayCollectionAttempt::STATUS_RECONCILIATION_REQUIRED,
                    'provider_status' => 'SUCCESS',
                    'provider_amount' => $providerAmount,
                    'provider_currency' => $providerCurrency,
                    'vendor_qr_ref_id' => $finalRef,
                    'paid_at' => now(),
                    'reconciliation_note' => $verified['lookup_failed']
                        ? 'Webhook lacked authoritative amount/currency and provider lookup failed.'
                        : 'Provider outcome lacked authoritative amount or currency.',
                ])->save();

                return ['found' => true, 'status' => $locked->status, 'idempotent' => false];
            }

            if ($providerAmount !== (int) $locked->amount_mmk || $providerCurrency !== strtoupper($locked->currency)) {
                $locked->forceFill([
                    'status' => MmpayCollectionAttempt::STATUS_RECONCILIATION_REQUIRED,
                    'provider_status' => 'SUCCESS',
                    'provider_amount' => $providerAmount,
                    'provider_currency' => $providerCurrency,
                    'vendor_qr_ref_id' => $finalRef,
                    'paid_at' => now(),
                    'reconciliation_note' => "Provider amount/currency mismatch: expected {$locked->amount_mmk} {$locked->currency}, got {$providerAmount} {$providerCurrency}.",
                ])->save();

                return ['found' => true, 'status' => $locked->status, 'idempotent' => false];
            }

            $payable = $this->resolvePayable($locked->payable_type, (int) $locked->payable_id, true);

            $conflictReason = $this->checkPayableAlreadySettledOrClosed($payable);
            if ($conflictReason !== null) {
                $locked->forceFill([
                    'status' => MmpayCollectionAttempt::STATUS_RECONCILIATION_REQUIRED,
                    'provider_status' => 'SUCCESS',
                    'provider_amount' => $providerAmount,
                    'provider_currency' => $providerCurrency,
                    'vendor_qr_ref_id' => $finalRef,
                    'paid_at' => now(),
                    'reconciliation_note' => $conflictReason,
                ])->save();

                return ['found' => true, 'status' => $locked->status, 'idempotent' => false];
            }

            $actorId = (int) ($locked->initiated_by ?: 0);
            $refString = $finalRef ?: $locked->gateway_order_id;

            $this->settlePayable($payable, $actorId, $refString);

            $locked->forceFill([
                'status' => MmpayCollectionAttempt::STATUS_PAID,
                'provider_status' => 'SUCCESS',
                'provider_amount' => $providerAmount,
                'provider_currency' => $providerCurrency,
                'vendor_qr_ref_id' => $finalRef,
                'paid_at' => now(),
            ])->save();

            return ['found' => true, 'status' => MmpayCollectionAttempt::STATUS_PAID, 'idempotent' => false];
        });
    }

    public function resolvePayable(string $payableType, int $payableId, bool $forUpdate = false): Model
    {
        $query = match ($payableType) {
            MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE => SubscriptionInvoice::query(),
            MmpayCollectionAttempt::TYPE_COD_REMITTANCE => CodRemittance::query(),
            default => throw new InvalidArgumentException('Unsupported MMQR payable type.'),
        };

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->whereKey($payableId)->firstOrFail();
    }

    /**
     * @return array{amount_mmk: int, label: string, custom_message: string}
     */
    private function validatePayableAndExtractSpec(Model $payable): array
    {
        $conflict = $this->checkPayableAlreadySettledOrClosed($payable);
        if ($conflict !== null) {
            throw new InvalidArgumentException($conflict);
        }

        $rawAmount = 0.0;
        $label = 'Platform Payment';
        $customMessage = 'HuHu Platform Payment';

        if ($payable instanceof SubscriptionInvoice) {
            $rawAmount = (float) $payable->amount;
            $label = 'Subscription Invoice '.$payable->invoice_number;
            $customMessage = 'HuHu Subscription '.$payable->invoice_number;
        } elseif ($payable instanceof CodRemittance) {
            $rawAmount = (float) $payable->amount_collected - (float) $payable->amount_remitted;
            $label = 'COD Remittance #'.$payable->id;
            $customMessage = 'HuHu COD Remittance #'.$payable->id;
        }

        if ($rawAmount <= 0) {
            throw new InvalidArgumentException('Payable amount must be greater than 0 MMK.');
        }

        if (abs($rawAmount - floor($rawAmount)) > 0.00001) {
            throw new InvalidArgumentException('MMQR only supports whole MMK amounts without decimals.');
        }

        $amountMmk = (int) round($rawAmount);
        if ($amountMmk < 1000) {
            throw new InvalidArgumentException('MMQR requires a minimum payable amount of 1,000 MMK.');
        }

        return [
            'amount_mmk' => $amountMmk,
            'label' => $label,
            'custom_message' => $customMessage,
        ];
    }

    private function checkPayableAlreadySettledOrClosed(Model $payable): ?string
    {
        if ($payable instanceof SubscriptionInvoice) {
            if ($payable->status === SubscriptionInvoice::STATUS_PAID) {
                return 'Subscription invoice is already paid.';
            }
            if ($payable->status === SubscriptionInvoice::STATUS_VOID) {
                return 'Voided subscription invoices cannot be paid.';
            }

            return null;
        }

        if ($payable instanceof CodRemittance) {
            if ($payable->status === CodRemittance::STATUS_VERIFIED) {
                return 'COD remittance has already been verified.';
            }
            if ($payable->status === CodRemittance::STATUS_SUBMITTED) {
                return 'COD remittance already has a submitted cash reference awaiting admin verification.';
            }
            if ($payable->status !== CodRemittance::STATUS_PENDING) {
                return "COD remittance cannot be paid digitally from status [{$payable->status}].";
            }

            return null;
        }

        return 'Unsupported payable.';
    }

    private function settlePayable(Model $payable, int $actorId, string $reference): void
    {
        if ($payable instanceof SubscriptionInvoice) {
            $paidInvoice = $this->subscriptionBilling->markInvoicePaid($payable, $actorId ?: null, 'mmqr', $reference);
            if ($paidInvoice->restaurant_subscription_id !== null) {
                $subscription = RestaurantSubscription::query()->find($paidInvoice->restaurant_subscription_id);
                if ($subscription !== null && $subscription->status === 'pending') {
                    $this->subscriptionBilling->activateSubscription($subscription);
                }
            }

            return;
        }

        if ($payable instanceof CodRemittance) {
            $payable->forceFill(['remittance_reference' => $reference])->save();
            $this->paymentLedger->verifyCodRemittance($payable, $actorId, "MMQR remittance ({$reference})");
        }
    }

    private function buildGatewayOrderId(string $payableType, int $payableId): string
    {
        $prefix = match ($payableType) {
            MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE => 'SUB',
            MmpayCollectionAttempt::TYPE_COD_REMITTANCE => 'COD',
            default => 'PAY',
        };

        return "COL-{$prefix}-{$payableId}-".now()->timestamp.'-'.Str::upper(Str::random(4));
    }
}
