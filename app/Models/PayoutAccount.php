<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PayoutAccount extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'owner_type',
        'owner_id',
        'payment_method_id',
        'account_holder_name',
        'receiving_phone',
        'bank_account_number',
        'qr_image_path',
        'description',
        'verification_status',
        'is_active',
        'is_default',
        'rejection_reason',
        'suspension_reason',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(PayoutAccountVerification::class)->latest('id');
    }

    public function isApprovedAndActive(): bool
    {
        return $this->verification_status === self::STATUS_APPROVED && $this->is_active;
    }

    public static function maskNumber(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $len = mb_strlen($value);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        $prefix = mb_substr($value, 0, min(3, $len - 4));
        $suffix = mb_substr($value, -4);

        return $prefix.str_repeat('*', max(2, $len - mb_strlen($prefix) - 4)).$suffix;
    }

    public function maskedReceivingPhone(): ?string
    {
        return self::maskNumber($this->receiving_phone);
    }

    public function maskedBankAccountNumber(): ?string
    {
        return self::maskNumber($this->bank_account_number);
    }

    /**
     * Build an immutable snapshot for settlement records.
     *
     * @return array<string, mixed>
     */
    public function toSettlementSnapshot(): array
    {
        $this->loadMissing('paymentMethod');

        return [
            'payout_account_id' => $this->id,
            'payment_method_id' => $this->payment_method_id,
            'provider_code' => $this->paymentMethod?->code,
            'provider_name' => $this->paymentMethod?->name,
            'provider_type' => $this->paymentMethod?->type,
            'account_holder_name' => $this->account_holder_name,
            'receiving_phone' => $this->receiving_phone,
            'masked_receiving_phone' => $this->maskedReceivingPhone(),
            'bank_account_number' => $this->bank_account_number,
            'masked_bank_account_number' => $this->maskedBankAccountNumber(),
            'qr_image_path' => $this->qr_image_path,
            'description' => $this->description,
            'captured_at' => now()->toIso8601String(),
        ];
    }
}
