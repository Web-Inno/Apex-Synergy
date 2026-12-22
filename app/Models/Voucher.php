<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_profile_id',
        'promotional_campaign_id',
        'sponsorship_contribution_id',
        'code',
        'name',
        'discount_type',
        'discount_value',
        'free_delivery',
        'minimum_order_amount',
        'maximum_discount',
        'usage_limit',
        'per_user_limit',
        'claim_limit',
        'per_customer_claim_limit',
        'allow_multiple_customers',
        'requires_claim',
        'funded_by',
        'restaurant_share_pct',
        'platform_share_pct',
        'sponsor_share_pct',
        'commission_base_mode',
        'is_stackable',
        'starts_at',
        'expires_at',
        'is_active',
        'is_revoked',
        'allowed_payment_methods',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'free_delivery' => 'boolean',
            'minimum_order_amount' => 'decimal:2',
            'maximum_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'claim_limit' => 'integer',
            'per_customer_claim_limit' => 'integer',
            'allow_multiple_customers' => 'boolean',
            'requires_claim' => 'boolean',
            'restaurant_share_pct' => 'decimal:2',
            'platform_share_pct' => 'decimal:2',
            'sponsor_share_pct' => 'decimal:2',
            'is_stackable' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'is_revoked' => 'boolean',
            'allowed_payment_methods' => 'array',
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

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(VoucherClaim::class);
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal < (float) $this->minimum_order_amount) {
            return 0.0;
        }

        $discount = $this->discount_type === 'percentage'
            ? $subtotal * ((float) $this->discount_value / 100)
            : (float) $this->discount_value;

        if ($this->maximum_discount !== null) {
            $discount = min($discount, (float) $this->maximum_discount);
        }

        return round(min($discount, $subtotal), 2);
    }
}
