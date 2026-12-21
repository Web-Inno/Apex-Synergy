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

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_PROCESSED,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'payment_id',
        'amount',
        'reason',
        'status',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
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

    public function canTransitionTo(string $status): bool
    {
        $allowed = match ($this->status) {
            self::STATUS_PENDING => [self::STATUS_APPROVED, self::STATUS_PROCESSED, self::STATUS_REJECTED],
            self::STATUS_APPROVED => [self::STATUS_PROCESSED, self::STATUS_REJECTED],
            default => [],
        };

        return in_array($status, $allowed, true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_PROCESSED, self::STATUS_REJECTED], true);
    }
}
