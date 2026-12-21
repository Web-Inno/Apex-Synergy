<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantPolicyAcceptance extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_profile_id',
        'user_id',
        'public_page_id',
        'policy_version',
        'accepted_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function publicPage(): BelongsTo
    {
        return $this->belongsTo(PublicPage::class);
    }
}
