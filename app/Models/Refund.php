<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_FAILED = 'failed';

    public const METHOD_ORIGINAL = 'original_payment';

    public const METHOD_MANUAL = 'manual_transfer';

    public const TYPE_GENERAL = 'general';

    public const TYPE_ITEM = 'item';

    public const TYPE_DELIVERY_FEE = 'delivery_fee';

    public const TYPE_SERVICE_FEE = 'service_fee';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_PROCESSING,
        self::STATUS_PROCESSED,
        self::STATUS_REJECTED,
        self::STATUS_FAILED,
    ];

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_GENERAL,
        self::TYPE_ITEM,
        self::TYPE_DELIVERY_FEE,
        self::TYPE_SERVICE_FEE,
    ];

    protected $fillable = [
        'payment_id',
        'order_item_id',
        'refund_type',
        'refund_method',
        'customer_refund_destination_id',
        'destination_snapshot',
        'execution_method',
        'external_transaction_reference',
        'transfer_receipt_path',
        'quantity',
        'amount',
        'tax_refund_amount',
        'restaurant_adjustment_amount',
        'commission_adjustment_amount',
        'allocation_snapshot',
        'reason',
        'admin_note',
        'rejection_reason',
        'failed_reason',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'tax_refund_amount' => 'decimal:2',
            'restaurant_adjustment_amount' => 'decimal:2',
            'commission_adjustment_amount' => 'decimal:2',
            'allocation_snapshot' => 'array',
            'destination_snapshot' => 'array',
            'quantity' => 'integer',
            'approved_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(CustomerRefundDestination::class, 'customer_refund_destination_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function canTransitionTo(string $status): bool
    {
        $allowed = match ($this->status) {
            self::STATUS_PENDING => [self::STATUS_APPROVED, self::STATUS_PROCESSING, self::STATUS_PROCESSED, self::STATUS_REJECTED],
            self::STATUS_APPROVED => [self::STATUS_PROCESSING, self::STATUS_PROCESSED, self::STATUS_REJECTED, self::STATUS_FAILED],
            self::STATUS_PROCESSING => [self::STATUS_PROCESSED, self::STATUS_FAILED, self::STATUS_REJECTED],
            default => [],
        };

        return in_array($status, $allowed, true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_PROCESSED, self::STATUS_REJECTED, self::STATUS_FAILED], true);
    }
}
