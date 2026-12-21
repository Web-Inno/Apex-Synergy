<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorshipContribution extends Model
{
    public const STATUS_COMMITTED = 'committed';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_EXHAUSTED = 'exhausted';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'sponsorship_id',
        'promotional_campaign_id',
        'purpose',
        'committed_amount',
        'received_amount',
        'reserved_amount',
        'consumed_amount',
        'refunded_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'committed_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'reserved_amount' => 'decimal:2',
            'consumed_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
        ];
    }

    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(Sponsorship::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PromotionalCampaign::class, 'promotional_campaign_id');
    }

    public function availableAmount(): float
    {
        return max(
            0.0,
            round(
                (float) $this->received_amount
                - (float) $this->reserved_amount
                - (float) $this->consumed_amount
                - (float) $this->refunded_amount,
                2
            )
        );
    }
}
