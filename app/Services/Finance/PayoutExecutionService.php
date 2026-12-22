<?php

namespace App\Services\Finance;

use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\PayoutAccount;
use App\Models\PayoutExecution;
use App\Models\RestaurantProfile;
use App\Models\Settlement;
use App\Models\User;
use App\Notifications\SettlementStatusNotification;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PayoutExecutionService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly FinancialLedgerService $ledger,
    ) {}

    public function approve(Settlement $settlement, User $actor, Request $request): Settlement
    {
        return DB::transaction(function () use ($settlement, $actor, $request): Settlement {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [Settlement::STATUS_DRAFT, Settlement::STATUS_PENDING_APPROVAL, Settlement::STATUS_PENDING], true)) {
                throw new InvalidArgumentException("Settlement in [{$locked->status}] status cannot be approved.");
            }

            $old = $locked->only(['status', 'approved_by', 'approved_at']);
            $locked->forceFill([
                'status' => Settlement::STATUS_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ])->save();

            $this->audit->record($request, 'settlement.approved', 'settlements', $locked, $old, $locked->only(['status', 'approved_by', 'approved_at']));
            $this->notifyRecipient($locked, 'Settlement Approved', "Settlement {$locked->reference} has been approved for payout.");

            return $locked->refresh();
        });
    }

    public function startProcessing(Settlement $settlement, int $payoutAccountId, User $actor, Request $request): PayoutExecution
    {
        return DB::transaction(function () use ($settlement, $payoutAccountId, $actor, $request): PayoutExecution {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [Settlement::STATUS_APPROVED, Settlement::STATUS_FAILED], true)) {
                throw new InvalidArgumentException("Only approved or failed settlements can start payout processing (current: {$locked->status}).");
            }

            $account = $this->resolveAndValidateAccount($locked, $payoutAccountId);

            $existingProcessing = PayoutExecution::query()
                ->where('settlement_id', $locked->id)
                ->whereIn('status', [PayoutExecution::STATUS_PROCESSING, PayoutExecution::STATUS_PAID])
                ->lockForUpdate()
                ->first();

            if ($existingProcessing !== null) {
                throw new InvalidArgumentException('A payout execution is already in progress or completed for this settlement.');
            }

            $locked->forceFill([
                'status' => Settlement::STATUS_PROCESSING,
                'payout_account_id' => $account->id,
                'payout_account_snapshot' => $account->toSettlementSnapshot(),
                'failure_reason' => null,
            ])->save();

            $execution = PayoutExecution::create([
                'settlement_id' => $locked->id,
                'payout_account_id' => $account->id,
                'payout_reference' => 'PAY-'.Str::upper(Str::random(10)),
                'payout_method' => $account->paymentMethod?->code ?? 'manual',
                'amount' => $locked->net_payable > 0 ? $locked->net_payable : $locked->amount,
                'currency' => $locked->currency ?? 'MMK',
                'status' => PayoutExecution::STATUS_PROCESSING,
                'initiated_by' => $actor->id,
                'idempotency_key' => 'settlement:'.$locked->id.':attempt:'.Str::uuid(),
            ]);

            $this->audit->record($request, 'settlement.payout_started', 'settlements', $locked, null, ['execution_id' => $execution->id]);
            $this->notifyRecipient($locked, 'Payout Processing Started', "Payout processing has started for settlement {$locked->reference}.");

            return $execution;
        });
    }

    public function confirmPaid(
        Settlement $settlement,
        int $payoutAccountId,
        string $externalRef,
        ?UploadedFile $receiptFile,
        User $actor,
        Request $request
    ): Settlement {
        if (blank($externalRef)) {
            throw new InvalidArgumentException('An external transaction reference is required to confirm a payout.');
        }

        $receiptPath = $receiptFile ? $receiptFile->store('settlement-receipts/'.$settlement->id, 'local') : null;

        return DB::transaction(function () use ($settlement, $payoutAccountId, $externalRef, $receiptPath, $actor, $request): Settlement {
            $locked = Settlement::query()->with(['restaurantProfile.user', 'deliveryPartner.user'])->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                throw new InvalidArgumentException('This settlement has already been paid.');
            }

            if (! in_array($locked->status, [Settlement::STATUS_APPROVED, Settlement::STATUS_PROCESSING, Settlement::STATUS_PENDING], true)) {
                throw new InvalidArgumentException("Settlement in [{$locked->status}] status cannot be marked paid.");
            }

            $account = $this->resolveAndValidateAccount($locked, $payoutAccountId);
            $amount = round((float) ($locked->net_payable > 0 ? $locked->net_payable : $locked->amount), 2);
            $now = now();

            $execution = PayoutExecution::query()
                ->where('settlement_id', $locked->id)
                ->where('status', PayoutExecution::STATUS_PROCESSING)
                ->lockForUpdate()
                ->first();

            if ($execution) {
                $execution->forceFill([
                    'payout_account_id' => $account->id,
                    'payout_method' => $account->paymentMethod?->code ?? 'manual',
                    'external_transaction_reference' => trim($externalRef),
                    'status' => PayoutExecution::STATUS_PAID,
                    'processed_by' => $actor->id,
                    'processed_at' => $now,
                    'receipt_path' => $receiptPath ?? $execution->receipt_path,
                ])->save();
            } else {
                PayoutExecution::create([
                    'settlement_id' => $locked->id,
                    'payout_account_id' => $account->id,
                    'payout_reference' => 'PAY-'.Str::upper(Str::random(10)),
                    'payout_method' => $account->paymentMethod?->code ?? 'manual',
                    'amount' => $amount,
                    'currency' => $locked->currency ?? 'MMK',
                    'external_transaction_reference' => trim($externalRef),
                    'status' => PayoutExecution::STATUS_PAID,
                    'initiated_by' => $actor->id,
                    'processed_by' => $actor->id,
                    'processed_at' => $now,
                    'receipt_path' => $receiptPath,
                    'idempotency_key' => 'settlement:'.$locked->id.':paid',
                ]);
            }

            $locked->forceFill([
                'status' => Settlement::STATUS_PAID,
                'payout_account_id' => $account->id,
                'payout_account_snapshot' => $account->toSettlementSnapshot(),
                'external_transaction_reference' => trim($externalRef),
                'transfer_receipt_path' => $receiptPath ?? $locked->transfer_receipt_path,
                'processed_by' => $actor->id,
                'processed_at' => $now,
                'paid_at' => $now,
                'failure_reason' => null,
            ])->save();

            $this->recordPayoutLedger($locked, $amount, $actor->id);
            $this->audit->record($request, 'settlement.paid', 'settlements', $locked, null, ['external_transaction_reference' => trim($externalRef)]);
            $this->notifyRecipient($locked, 'Payout Completed', 'Your payout of '.number_format($amount)." MMK ({$locked->reference}) has been transferred.");

            return $locked->refresh();
        });
    }

    public function markFailed(Settlement $settlement, string $reason, User $actor, Request $request): Settlement
    {
        if (blank($reason)) {
            throw new InvalidArgumentException('A failure reason is required.');
        }

        return DB::transaction(function () use ($settlement, $reason, $actor, $request): Settlement {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPaid() || $locked->status === Settlement::STATUS_CANCELLED) {
                throw new InvalidArgumentException("Settlement in [{$locked->status}] status cannot be marked failed.");
            }

            PayoutExecution::query()
                ->where('settlement_id', $locked->id)
                ->where('status', PayoutExecution::STATUS_PROCESSING)
                ->update([
                    'status' => PayoutExecution::STATUS_FAILED,
                    'failure_reason' => trim($reason),
                    'processed_by' => $actor->id,
                    'processed_at' => now(),
                ]);

            $locked->forceFill([
                'status' => Settlement::STATUS_FAILED,
                'failure_reason' => trim($reason),
            ])->save();

            $this->audit->record($request, 'settlement.failed', 'settlements', $locked, null, ['failure_reason' => trim($reason)]);
            $this->notifyRecipient($locked, 'Payout Failed', "Payout for settlement {$locked->reference} failed: {$reason}");

            return $locked->refresh();
        });
    }

    private function resolveAndValidateAccount(Settlement $settlement, int $payoutAccountId): PayoutAccount
    {
        $account = PayoutAccount::query()->with('paymentMethod')->whereKey($payoutAccountId)->lockForUpdate()->first();
        $expectedType = $settlement->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
            ? RestaurantProfile::class
            : DeliveryPartnerProfile::class;
        $expectedId = $settlement->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
            ? $settlement->restaurant_profile_id
            : $settlement->delivery_partner_id;

        if (! $account || $account->owner_type !== $expectedType || (int) $account->owner_id !== (int) $expectedId) {
            throw new InvalidArgumentException('Selected payout account does not belong to this settlement recipient.');
        }

        if (! $account->isApprovedAndActive()) {
            throw new InvalidArgumentException('Selected payout account must be approved and active before payout execution.');
        }

        return $account;
    }

    private function recordPayoutLedger(Settlement $settlement, float $amount, int $actorId): void
    {
        if ($amount <= 0) {
            return;
        }

        $riderUserId = $settlement->deliveryPartner?->user_id;
        $lines = $settlement->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
            ? [
                ['account_code' => '2100', 'account_name' => 'Restaurant Payable', 'debit' => $amount, 'memo' => 'Restaurant payout '.$settlement->reference],
                ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'credit' => $amount, 'memo' => 'Disbursed '.$settlement->reference],
            ]
            : [
                ['account_code' => '2200', 'account_name' => 'Rider Payable', 'debit' => $amount, 'memo' => 'Rider payout '.$settlement->reference],
                ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'credit' => $amount, 'memo' => 'Disbursed '.$settlement->reference],
            ];

        $this->ledger->record([
            'user_id' => $riderUserId,
            'rider_id' => $riderUserId,
            'restaurant_profile_id' => $settlement->restaurant_profile_id,
            'transaction_type' => FinancialTransaction::TYPE_SETTLEMENT_PAYOUT,
            'amount' => $amount,
            'reference' => 'PAYOUT-'.$settlement->reference,
            'idempotency_key' => 'settlement:'.$settlement->id.':payout',
            'source_type' => Settlement::class,
            'source_id' => $settlement->id,
            'description' => 'Paid settlement '.$settlement->reference,
            'created_by' => $actorId,
        ], $lines);
    }

    private function notifyRecipient(Settlement $settlement, string $title, string $message): void
    {
        $user = $settlement->settlement_type === Settlement::TYPE_RESTAURANT_PAYOUT
            ? $settlement->restaurantProfile?->user
            : $settlement->deliveryPartner?->user;

        if ($user) {
            DB::afterCommit(function () use ($user, $settlement, $title, $message): void {
                $user->notify(new SettlementStatusNotification($settlement, $title, $message));
            });
        }
    }
}
