<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MmpayCollectionAttempt extends Model
{
    public const TYPE_SUBSCRIPTION_INVOICE = 'subscription_invoice';

    public const TYPE_COD_REMITTANCE = 'cod_remittance';

    public const PAYABLE_TYPES = [
        self::TYPE_SUBSCRIPTION_INVOICE,
        self::TYPE_COD_REMITTANCE,
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_RECONCILIATION_REQUIRED = 'reconciliation_required';

    protected $fillable = [
        'payable_type',
        'payable_id',
        'gateway_order_id',
        'amount_mmk',
        'currency',
        'status',
        'vendor_qr_ref_id',
        'qr_string',
        'initiated_by',
        'provider_status',
        'provider_amount',
        'provider_currency',
        'reconciliation_note',
        'paid_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_mmk' => 'integer',
            'provider_amount' => 'integer',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::STATUS_PAID,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
            self::STATUS_EXPIRED,
            self::STATUS_RECONCILIATION_REQUIRED,
        ], true);
    }

    public static function hasActivePendingFor(string $payableType, int $payableId): bool
    {
        return self::query()
            ->where('payable_type', $payableType)
            ->where('payable_id', $payableId)
            ->where('status', self::STATUS_PENDING)
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->exists();
    }
}
