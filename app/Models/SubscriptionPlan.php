<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'commission_rate',
        'billing_cycle',
        'is_lifetime',
        'max_branches',
        'max_menu_items',
        'is_active',
        'analytics_enabled',
        'promotional_tools_enabled',
        'priority_support',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'is_lifetime' => 'boolean',
            'max_branches' => 'integer',
            'max_menu_items' => 'integer',
            'is_active' => 'boolean',
            'analytics_enabled' => 'boolean',
            'promotional_tools_enabled' => 'boolean',
            'priority_support' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(RestaurantSubscription::class);
    }
}
