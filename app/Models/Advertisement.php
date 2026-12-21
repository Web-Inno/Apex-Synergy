<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Advertisement extends Model
{
    use SoftDeletes;

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_WAIVED = 'waived';

    public const APPROVAL_DRAFT = 'draft';

    public const APPROVAL_SUBMITTED = 'submitted';

    public const APPROVAL_UNDER_REVIEW = 'under_review';

    public const APPROVAL_REVISION_REQUESTED = 'revision_requested';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const PUB_DRAFT = 'draft';

    public const PUB_AWAITING_PAYMENT = 'awaiting_payment';

    public const PUB_SCHEDULED = 'scheduled';

    public const PUB_ACTIVE = 'active';

    public const PUB_PAUSED = 'paused';

    public const PUB_COMPLETED = 'completed';

    public const PUB_CANCELLED = 'cancelled';

    protected $fillable = [
        'name',
        'advertiser_type',
        'restaurant_profile_id',
        'business_partner_id',
        'promotional_campaign_id',
        'advertising_package_id',
        'advertising_placement_id',
        'ad_type',
        'is_house_ad',
        'title',
        'description',
        'desktop_image',
        'mobile_image',
        'destination_url',
        'target_restaurant_id',
        'target_menu_item_id',
        'starts_at',
        'ends_at',
        'price_snapshot',
        'currency',
        'payment_status',
        'approval_status',
        'publication_status',
        'created_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_house_ad' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price_snapshot' => 'decimal:2',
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
        return $this->belongsTo(AdvertisingPackage::class, 'advertising_package_id');
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(AdvertisingPlacement::class, 'advertising_placement_id');
    }

    public function targetRestaurant(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class, 'target_restaurant_id');
    }

    public function targetMenuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'target_menu_item_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(AdvertisementInvoice::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AdvertisementEvent::class);
    }

    public function isEligibleToDisplay(): bool
    {
        if ($this->approval_status !== self::APPROVAL_APPROVED) {
            return false;
        }

        if (! $this->is_house_ad && ! in_array($this->payment_status, [self::PAYMENT_PAID, self::PAYMENT_WAIVED], true)) {
            return false;
        }

        if (! in_array($this->publication_status, [self::PUB_ACTIVE, self::PUB_SCHEDULED], true)) {
            return false;
        }

        $now = now();

        if ($this->starts_at !== null && $this->starts_at->gt($now)) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->lt($now)) {
            return false;
        }

        return true;
    }
}
