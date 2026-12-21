<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sponsorship extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PROPOSED = 'proposed';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_AGREEMENT_PENDING = 'agreement_pending';

    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'reference',
        'sponsor_type',
        'restaurant_profile_id',
        'business_partner_id',
        'promotional_campaign_id',
        'sponsorship_package_id',
        'title',
        'sponsorship_type',
        'agreed_contribution',
        'service_fee_amount',
        'restricted_funding_amount',
        'currency',
        'starts_at',
        'ends_at',
        'deliverables',
        'payment_status',
        'approval_status',
        'status',
        'agreement_reference',
        'created_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'agreed_contribution' => 'decimal:2',
            'service_fee_amount' => 'decimal:2',
            'restricted_funding_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'deliverables' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function businessPartner(): BelongsTo
    {
        return $this->belongsTo(BusinessPartner::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PromotionalCampaign::class, 'promotional_campaign_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(SponsorshipPackage::class, 'sponsorship_package_id');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(SponsorshipContribution::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(SponsorshipInvoice::class);
    }
}
