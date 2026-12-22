<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Settlement extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_RESTAURANT_PAYOUT = 'restaurant_payout';

    public const TYPE_BIKER_PAYOUT = 'biker_payout';

    public const TYPE_CASH_REMITTANCE = 'cash_remittance';

    protected $fillable = [
        'restaurant_profile_id',
        'delivery_partner_id',
        'settlement_type',
        'amount',
        'status',
        'reference',
        'period_start',
        'period_end',
        'processed_by',
        'processed_at',
        'notes',
        'receipt_path',
        'receipt_original_name',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'processed_at' => 'datetime',
        ];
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
        return $this->status === self::STATUS_PENDING;
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_PROCESSED, self::STATUS_CANCELLED], true);
    }
}
