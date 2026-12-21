<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollaborationProposal extends Model
{
    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_REVISION_REQUESTED = 'revision_requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'restaurant_profile_id',
        'promotional_campaign_id',
        'title',
        'collaboration_type',
        'description',
        'business_objective',
        'expected_benefits',
        'proposed_participants',
        'proposed_starts_at',
        'proposed_ends_at',
        'proposed_budget',
        'proposed_discount_pct',
        'proposed_contribution',
        'supporting_document',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'collaboration_id',
    ];

    protected function casts(): array
    {
        return [
            'proposed_participants' => 'array',
            'proposed_starts_at' => 'datetime',
            'proposed_ends_at' => 'datetime',
            'proposed_budget' => 'decimal:2',
            'proposed_discount_pct' => 'decimal:2',
            'proposed_contribution' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PromotionalCampaign::class, 'promotional_campaign_id');
    }

    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
