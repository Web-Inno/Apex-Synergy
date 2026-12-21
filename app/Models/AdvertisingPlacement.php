<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvertisingPlacement extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'max_concurrent_ads',
        'display_order',
        'supported_dimensions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_concurrent_ads' => 'integer',
            'display_order' => 'integer',
            'supported_dimensions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function advertisements(): HasMany
    {
        return $this->hasMany(Advertisement::class);
    }
}
