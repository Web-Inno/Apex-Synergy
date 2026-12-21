<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchMenuItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_branch_id',
        'menu_item_id',
        'is_available',
        'price_override',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'price_override' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(RestaurantBranch::class, 'restaurant_branch_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
