<?php

namespace App\Services\Finance;

use App\Models\DeliveryPartnerProfile;
use App\Models\PaymentMethod;
use App\Models\PayoutAccount;
use App\Models\PayoutAccountVerification;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ContactNormalizer;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class PayoutAccountService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ContactNormalizer $normalizer,
    ) {}

    public function ensurePaymentMethodsExist(): void
    {
        if (PaymentMethod::query()->count() === 0) {
            (new PaymentMethodSeeder)->run();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForOwner(
        RestaurantProfile|DeliveryPartnerProfile $owner,
        array $data,
        ?UploadedFile $qrFile,
        User $actor,
        Request $request
    ): PayoutAccount {
        $this->ensurePaymentMethodsExist();

        $method = PaymentMethod::query()
            ->where('is_active', true)
            ->findOrFail((int) $data['payment_method_id']);

        $phone = $this->normalizePhone($data['receiving_phone'] ?? null);
        $bankAccount = $this->normalizeAccountNumber($data['bank_account_number'] ?? null);

        $this->assertMethodFields($method, $phone, $bankAccount);
        $this->assertNoDuplicate($owner, $method->id, $phone, $bankAccount);

        $qrPath = $qrFile ? $qrFile->store('payout-qrs/'.class_basename($owner).'/'.$owner->id, 'local') : null;

        return DB::transaction(function () use ($owner, $method, $data, $phone, $bankAccount, $qrPath, $actor, $request): PayoutAccount {
            $isDefault = (bool) ($data['is_default'] ?? false);
            $hasAny = PayoutAccount::query()
                ->where('owner_type', $owner::class)
                ->where('owner_id', $owner->id)
                ->exists();

            if (! $hasAny) {
                $isDefault = true;
            }

            if ($isDefault) {
                PayoutAccount::query()
                    ->where('owner_type', $owner::class)
                    ->where('owner_id', $owner->id)
                    ->update(['is_default' => false]);
            }

            $account = PayoutAccount::create([
                'owner_type' => $owner::class,
                'owner_id' => $owner->id,
                'payment_method_id' => $method->id,
                'account_holder_name' => trim((string) $data['account_holder_name']),
                'receiving_phone' => $phone,
                'bank_account_number' => $bankAccount,
                'qr_image_path' => $qrPath,
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'verification_status' => PayoutAccount::STATUS_PENDING,
                'is_active' => true,
                'is_default' => $isDefault,
                'created_by' => $actor->id,
            ]);

            PayoutAccountVerification::create([
                'payout_account_id' => $account->id,
                'actor_id' => $actor->id,
                'action' => 'submitted',
                'from_status' => null,
                'to_status' => PayoutAccount::STATUS_PENDING,
                'metadata' => ['provider_code' => $method->code],
                'created_at' => now(),
            ]);

            $this->audit->record(
                $request,
                'payout_account.created',
                'settlements',
                $account,
                null,
                [
                    'owner_type' => class_basename($owner),
                    'owner_id' => $owner->id,
                    'provider' => $method->code,
                    'verification_status' => $account->verification_status,
                    'is_default' => $account->is_default,
                ]
            );

            return $account->load('paymentMethod');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForOwner(
        PayoutAccount $account,
        array $data,
        ?UploadedFile $qrFile,
        User $actor,
        Request $request
    ): PayoutAccount {
        $this->ensurePaymentMethodsExist();

        $methodId = isset($data['payment_method_id']) ? (int) $data['payment_method_id'] : $account->payment_method_id;
        $method = PaymentMethod::query()->where('is_active', true)->findOrFail($methodId);

        $phone = array_key_exists('receiving_phone', $data)
            ? $this->normalizePhone($data['receiving_phone'])
            : $account->receiving_phone;
        $bankAccount = array_key_exists('bank_account_number', $data)
            ? $this->normalizeAccountNumber($data['bank_account_number'])
            : $account->bank_account_number;
        $holderName = array_key_exists('account_holder_name', $data)
            ? trim((string) $data['account_holder_name'])
            : $account->account_holder_name;

        $this->assertMethodFields($method, $phone, $bankAccount);
        $this->assertNoDuplicate($account->owner, $method->id, $phone, $bankAccount, $account->id);

        $sensitiveChanged = $method->id !== $account->payment_method_id
            || $holderName !== $account->account_holder_name
            || $phone !== $account->receiving_phone
            || $bankAccount !== $account->bank_account_number
            || $qrFile !== null;

        $oldQrPath = $account->qr_image_path;
        $newQrPath = $qrFile
            ? $qrFile->store('payout-qrs/'.class_basename($account->owner_type).'/'.$account->owner_id, 'local')
            : $oldQrPath;

        return DB::transaction(function () use ($account, $method, $holderName, $phone, $bankAccount, $newQrPath, $oldQrPath, $qrFile, $data, $sensitiveChanged, $actor, $request): PayoutAccount {
            $locked = PayoutAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();

            if ($locked->verification_status === PayoutAccount::STATUS_SUSPENDED) {
                throw new InvalidArgumentException('Suspended payout accounts cannot be modified. Please contact an administrator.');
            }

            $oldStatus = $locked->verification_status;
            $requiresReverification = $sensitiveChanged && in_array($oldStatus, [PayoutAccount::STATUS_APPROVED, PayoutAccount::STATUS_REJECTED], true);

            $updates = [
                'payment_method_id' => $method->id,
                'account_holder_name' => $holderName,
                'receiving_phone' => $phone,
                'bank_account_number' => $bankAccount,
                'qr_image_path' => $newQrPath,
                'description' => array_key_exists('description', $data)
                    ? (filled($data['description']) ? trim((string) $data['description']) : null)
                    : $locked->description,
            ];

            if ($requiresReverification || $oldStatus === PayoutAccount::STATUS_REJECTED) {
                $updates['verification_status'] = PayoutAccount::STATUS_PENDING;
                $updates['rejection_reason'] = null;
                $updates['verified_by'] = null;
                $updates['verified_at'] = null;
            }

            $locked->forceFill($updates)->save();

            if ($qrFile && $oldQrPath && $oldQrPath !== $newQrPath) {
                Storage::disk('local')->delete($oldQrPath);
            }

            if ($requiresReverification || $oldStatus === PayoutAccount::STATUS_REJECTED) {
                PayoutAccountVerification::create([
                    'payout_account_id' => $locked->id,
                    'actor_id' => $actor->id,
                    'action' => 'resubmitted',
                    'from_status' => $oldStatus,
                    'to_status' => PayoutAccount::STATUS_PENDING,
                    'reason' => 'Sensitive account details updated; re-verification required.',
                    'created_at' => now(),
                ]);
            }

            $this->audit->record(
                $request,
                'payout_account.updated',
                'settlements',
                $locked,
                ['verification_status' => $oldStatus],
                [
                    'verification_status' => $locked->verification_status,
                    'reverification_triggered' => $requiresReverification,
                ]
            );

            return $locked->refresh()->load('paymentMethod');
        });
    }

    public function setDefaultForOwner(PayoutAccount $account, User $actor, Request $request): PayoutAccount
    {
        return DB::transaction(function () use ($account, $actor, $request): PayoutAccount {
            $locked = PayoutAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();

            if (! $locked->is_active || $locked->verification_status === PayoutAccount::STATUS_SUSPENDED) {
                throw new InvalidArgumentException('Inactive or suspended accounts cannot be set as default.');
            }

            PayoutAccount::query()
                ->where('owner_type', $locked->owner_type)
                ->where('owner_id', $locked->owner_id)
                ->update(['is_default' => false]);

            $locked->forceFill(['is_default' => true])->save();

            PayoutAccountVerification::create([
                'payout_account_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => 'set_default',
                'from_status' => $locked->verification_status,
                'to_status' => $locked->verification_status,
                'created_at' => now(),
            ]);

            $this->audit->record(
                $request,
                'payout_account.default_set',
                'settlements',
                $locked,
                null,
                ['payout_account_id' => $locked->id, 'is_default' => true]
            );

            return $locked->refresh()->load('paymentMethod');
        });
    }

    public function verify(
        PayoutAccount $account,
        string $status,
        ?string $reason,
        User $actor,
        Request $request
    ): PayoutAccount {
        if (in_array($status, [PayoutAccount::STATUS_REJECTED, PayoutAccount::STATUS_SUSPENDED], true) && blank($reason)) {
            throw new InvalidArgumentException("A reason is required when marking a payout account as {$status}.");
        }

        return DB::transaction(function () use ($account, $status, $reason, $actor, $request): PayoutAccount {
            $locked = PayoutAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->verification_status;

            $updates = [
                'verification_status' => $status,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ];

            if ($status === PayoutAccount::STATUS_APPROVED) {
                $updates['rejection_reason'] = null;
                $updates['suspension_reason'] = null;
                $updates['is_active'] = true;
            } elseif ($status === PayoutAccount::STATUS_REJECTED) {
                $updates['rejection_reason'] = trim((string) $reason);
            } elseif ($status === PayoutAccount::STATUS_SUSPENDED) {
                $updates['suspension_reason'] = trim((string) $reason);
                $updates['is_active'] = false;
                $updates['is_default'] = false;
            }

            $locked->forceFill($updates)->save();

            PayoutAccountVerification::create([
                'payout_account_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => $status,
                'from_status' => $oldStatus,
                'to_status' => $status,
                'reason' => $reason ? trim($reason) : null,
                'created_at' => now(),
            ]);

            $this->audit->record(
                $request,
                "payout_account.{$status}",
                'settlements',
                $locked,
                ['verification_status' => $oldStatus],
                ['verification_status' => $status, 'reason' => $reason]
            );

            return $locked->refresh()->load(['paymentMethod', 'verifications.actor:id,name']);
        });
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        return $this->normalizer->normalizePhone((string) $phone);
    }

    private function normalizeAccountNumber(?string $number): ?string
    {
        if (blank($number)) {
            return null;
        }

        return preg_replace('/\s+/', '', trim((string) $number));
    }

    private function assertMethodFields(PaymentMethod $method, ?string $phone, ?string $bankAccount): void
    {
        if ($method->requires_phone && blank($phone)) {
            throw new InvalidArgumentException("{$method->name} requires a receiving phone number.");
        }

        if ($method->requires_account_number && blank($bankAccount)) {
            throw new InvalidArgumentException("{$method->name} requires a bank account number.");
        }
    }

    private function assertNoDuplicate(
        RestaurantProfile|DeliveryPartnerProfile $owner,
        int $methodId,
        ?string $phone,
        ?string $bankAccount,
        ?int $ignoreId = null
    ): void {
        $query = PayoutAccount::query()
            ->where('owner_type', $owner::class)
            ->where('owner_id', $owner->id)
            ->where('payment_method_id', $methodId);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($phone !== null) {
            $query->where('receiving_phone', $phone);
        } else {
            $query->whereNull('receiving_phone');
        }

        if ($bankAccount !== null) {
            $query->where('bank_account_number', $bankAccount);
        } else {
            $query->whereNull('bank_account_number');
        }

        if ($query->exists()) {
            throw new InvalidArgumentException('You have already registered this payout account for the selected provider.');
        }
    }
}
