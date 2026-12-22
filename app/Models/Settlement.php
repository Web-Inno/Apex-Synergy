<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_RESTAURANT_PAYOUT = 'restaurant_payout';

    public const TYPE_BIKER_PAYOUT = 'biker_payout';

    public const TYPE_CASH_REMITTANCE = 'cash_remittance';

    protected $fillable = [
        'restaurant_profile_id',
        'delivery_partner_id',
        'payout_account_id',
        'payout_account_snapshot',
        'settlement_type',
        'frequency',
        'cycle_key',
        'amount',
        'gross_amount',
        'deductions_amount',
        'adjustments_amount',
        'net_payable',
        'currency',
        'transaction_count',
        'status',
        'reference',
        'external_transaction_reference',
        'transfer_receipt_path',
        'period_start',
        'period_end',
        'processed_by',
        'processed_at',
        'generated_by',
        'generated_at',
        'approved_by',
        'approved_at',
        'paid_at',
        'notes',
        'failure_reason',
        'cancellation_reason',
        'receipt_path',
        'receipt_original_name',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'deductions_amount' => 'decimal:2',
            'adjustments_amount' => 'decimal:2',
            'net_payable' => 'decimal:2',
            'transaction_count' => 'integer',
            'payout_account_snapshot' => 'array',
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'processed_at' => 'datetime',
            'generated_at' => 'datetime',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function payoutAccount(): BelongsTo
    {
        return $this->belongsTo(PayoutAccount::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function payoutExecutions(): HasMany
    {
        return $this->hasMany(PayoutExecution::class)->latest('id');
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function deliveryPartner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartnerProfile::class, 'delivery_partner_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(FinancialTransaction::class, 'settlement_transactions');
    }

    public function isPending(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_PENDING_APPROVAL,
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_PROCESSING,
            self::STATUS_FAILED,
        ], true);
    }

    public function isPaid(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_PROCESSED], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_PROCESSED, self::STATUS_CANCELLED], true);
    }
}
