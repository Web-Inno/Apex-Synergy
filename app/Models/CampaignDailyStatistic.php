<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignDailyStatistic extends Model
{
    protected $fillable = [
        'promotional_campaign_id',
        'advertisement_id',
        'stat_date',
        'impressions',
        'clicks',
        'eligible_orders',
        'completed_orders',
        'gmv',
        'discount_spent',
    ];

    protected function casts(): array
    {
        return [
            'stat_date' => 'date',
            'impressions' => 'integer',
            'clicks' => 'integer',
            'eligible_orders' => 'integer',
            'completed_orders' => 'integer',
            'gmv' => 'decimal:2',
            'discount_spent' => 'decimal:2',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PromotionalCampaign::class, 'promotional_campaign_id');
    }

    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }
}
