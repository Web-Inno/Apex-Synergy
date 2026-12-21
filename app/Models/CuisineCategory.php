<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CuisineCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function restaurants(): BelongsToMany
    {
        return $this->belongsToMany(
            RestaurantProfile::class,
            'cuisine_category_restaurant',
            'cuisine_category_id',
            'restaurant_profile_id'
        );
    }
}
