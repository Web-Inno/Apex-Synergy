<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Collaboration extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_NEGOTIATION = 'negotiation';

    public const STATUS_AGREEMENT_PENDING = 'agreement_pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REVISION_REQUESTED = 'revision_requested';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_TERMINATED = 'terminated';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'reference',
        'title',
        'collaboration_type',
        'description',
        'promotional_campaign_id',
        'starts_at',
        'ends_at',
        'commission_rate_override',
        'fixed_fee',
        'revenue_share_pct',
        'shared_budget',
        'currency',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'commission_rate_override' => 'decimal:2',
            'fixed_fee' => 'decimal:2',
            'revenue_share_pct' => 'decimal:2',
            'shared_budget' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PromotionalCampaign::class, 'promotional_campaign_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(CollaborationParticipant::class);
    }

    public function agreement(): HasOne
    {
        return $this->hasOne(CollaborationAgreement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
