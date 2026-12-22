<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RestaurantProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'logo',
        'cover_image',
        'phone',
        'email',
        'nrc_number',
        'nrc_front_image',
        'nrc_back_image',
        'business_document',
        'commission_rate',
        'commission_rate_override',
        'commission_override_approved_by',
        'commission_override_approved_at',
        'approval_status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'decimal:2',
            'commission_rate_override' => 'decimal:2',
            'commission_override_approved_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(RestaurantBranch::class);
    }

    public function cuisineCategories(): BelongsToMany
    {
        return $this->belongsToMany(
            CuisineCategory::class,
            'cuisine_category_restaurant',
            'restaurant_profile_id',
            'cuisine_category_id'
        );
    }

    public function menuCategories(): HasMany
    {
        return $this->hasMany(MenuCategory::class);
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function policyAcceptances(): HasMany
    {
        return $this->hasMany(MerchantPolicyAcceptance::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(RestaurantSubscription::class);
    }

    public function activeSubscription(): HasOne
    {
        $now = now();

        return $this->hasOne(RestaurantSubscription::class)
            ->where('status', 'active')
            ->whereNotNull('starts_at')
            ->where('starts_at', '<=', $now)
            ->where(function ($query) use ($now) {
                $query->where('ends_at', '>', $now)
                    ->orWhere(function ($lifetimeQuery) {
                        $lifetimeQuery->whereNull('ends_at')
                            ->whereHas('plan', fn ($planQuery) => $planQuery->where('is_lifetime', true));
                    });
            })
            ->latestOfMany('starts_at');
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function logoUrl(): ?string
    {
        return $this->resolvePublicMediaUrl($this->logo);
    }

    public function coverImageUrl(): ?string
    {
        return $this->resolvePublicMediaUrl($this->cover_image);
    }

    private function resolvePublicMediaUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);
        if (preg_match('/^(https?:\/\/|data:|\/)/i', $trimmed) === 1) {
            return $trimmed;
        }

        return '/storage/'.ltrim($trimmed, '/');
    }

    public function canCreateBranch(): bool
    {
        $subscription = $this->activeSubscription;

        if (! $subscription) {
            return false;
        }

        $usedBranches = $this->branches()
            ->whereIn('approval_status', ['pending', 'approved'])
            ->count();

        return $usedBranches < $subscription->max_branches_snapshot;
    }
}
