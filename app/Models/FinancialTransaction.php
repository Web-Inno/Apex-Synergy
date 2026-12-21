<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialTransaction extends Model
{
    use HasFactory;

    public const TYPE_ORDER_PAYMENT = 'order_payment';

    public const TYPE_COMMISSION = 'commission';

    public const TYPE_RESTAURANT_EARNING = 'restaurant_earning';

    public const TYPE_RIDER_EARNING = 'rider_earning';

    public const TYPE_DELIVERY_FEE = 'delivery_fee';

    public const TYPE_DELIVERY_MARGIN = 'delivery_margin';

    public const TYPE_SUBSCRIPTION_FEE = 'subscription_fee';

    public const TYPE_ADVERTISEMENT_FEE = 'advertisement_fee';

    public const TYPE_SPONSORSHIP_FEE = 'sponsorship_fee';

    public const TYPE_SPONSORSHIP_FUNDING = 'sponsorship_funding';

    public const TYPE_PARTNERSHIP_FEE = 'partnership_fee';

    public const TYPE_PLATFORM_DISCOUNT_EXPENSE = 'platform_discount_expense';

    public const TYPE_SPONSOR_DISCOUNT_SUBSIDY = 'sponsor_discount_subsidy';

    public const TYPE_TAX_COLLECTED = 'tax_collected';

    public const TYPE_TAX_REMITTANCE = 'tax_remittance';

    public const TYPE_TAX_REFUND = 'tax_refund';

    public const TYPE_REFUND = 'refund';

    public const TYPE_SETTLEMENT_PAYOUT = 'settlement_payout';

    public const TYPE_COD_COLLECTION = 'cod_collection';

    public const TYPE_COD_REMITTANCE = 'cod_remittance';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const STATUS_POSTED = 'posted';

    public const STATUS_REVERSED = 'reversed';

    public const STATUS_PENDING = 'pending';

    public const STATUS_VOID = 'void';

    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'user_id',
        'restaurant_profile_id',
        'rider_id',
        'customer_id',
        'transaction_type',
        'amount',
        'currency',
        'status',
        'reversed_transaction_id',
        'reference',
        'idempotency_key',
        'source_type',
        'source_id',
        'description',
        'created_by',
        'posted_at',
        'created_at',
        'updated_at',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $transaction): void {
            if ($transaction->getOriginal('status') !== self::STATUS_POSTED) {
                return;
            }

            $dirty = array_keys($transaction->getDirty());
            $allowed = ['status', 'updated_at'];
            $disallowed = array_diff($dirty, $allowed);

            if ($disallowed !== [] || ($transaction->isDirty('status') && $transaction->status !== self::STATUS_REVERSED)) {
                throw new \LogicException('Posted financial transactions are immutable and may only be reversed via an adjustment entry.');
            }
        });

        static::deleting(function (self $transaction): void {
            if ($transaction->status === self::STATUS_POSTED) {
                throw new \LogicException('Posted financial transactions cannot be deleted.');
            }
        });
    }

    public function journalEntry()
    {
        return $this->hasOne(JournalEntry::class);
    }

    public function reversedTransaction()
    {
        return $this->belongsTo(self::class, 'reversed_transaction_id');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }
}
