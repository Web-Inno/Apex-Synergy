<?php

namespace App\Models;

use App\Services\MenuItemImageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasFactory;

    public const MODERATION_PENDING = 'pending';

    public const MODERATION_APPROVED = 'approved';

    public const MODERATION_REJECTED = 'rejected';

    public const MODERATION_SUSPENDED = 'suspended';

    protected $fillable = [
        'restaurant_profile_id',
        'menu_category_id',
        'name',
        'description',
        'image',
        'base_price',
        'preparation_time',
        'is_available',
        'is_featured',
    ];

    protected $appends = [
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'preparation_time' => 'integer',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        return app(MenuItemImageService::class)->publicUrl($this->image);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MenuItemVariant::class);
    }

    public function branchOverrides(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class);
    }

    public function addonGroups(): BelongsToMany
    {
        return $this->belongsToMany(AddonGroup::class, 'menu_item_addon_group');
    }
}
