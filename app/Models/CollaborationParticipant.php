<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollaborationParticipant extends Model
{
    public const INVITATION_INVITED = 'invited';

    public const INVITATION_ACCEPTED = 'accepted';

    public const INVITATION_REJECTED = 'rejected';

    public const INVITATION_REVISION_REQUESTED = 'revision_requested';

    protected $fillable = [
        'collaboration_id',
        'participant_type',
        'restaurant_profile_id',
        'business_partner_id',
        'role',
        'invitation_status',
        'invited_at',
        'responded_at',
        'feedback',
    ];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class);
    }

    public function restaurantProfile(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class);
    }

    public function businessPartner(): BelongsTo
    {
        return $this->belongsTo(BusinessPartner::class);
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(CollaborationAcceptance::class);
    }
}
