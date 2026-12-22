<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrowthProposal extends Model
{
    public const TYPE_ADVERTISEMENT = 'advertisement';

    public const TYPE_SPONSORSHIP = 'sponsorship';

    public const TYPE_COLLABORATION = 'collaboration';

    public const TYPE_BUSINESS_PARTNERSHIP = 'business_partnership';

    public const TYPES = [
        self::TYPE_ADVERTISEMENT,
        self::TYPE_SPONSORSHIP,
        self::TYPE_COLLABORATION,
        self::TYPE_BUSINESS_PARTNERSHIP,
    ];

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_INFORMATION_REQUIRED = 'information_required';

    public const STATUS_ACCEPTED_FOR_NEGOTIATION = 'accepted_for_negotiation';

    public const STATUS_NEGOTIATING = 'negotiating';

    public const STATUS_AGREEMENT_SUCCESSFUL = 'agreement_successful';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_INFORMATION_REQUIRED,
        self::STATUS_ACCEPTED_FOR_NEGOTIATION,
        self::STATUS_NEGOTIATING,
        self::STATUS_AGREEMENT_SUCCESSFUL,
        self::STATUS_REJECTED,
    ];

    public const ALLOWED_TRANSITIONS = [
        self::STATUS_SUBMITTED => [
            self::STATUS_UNDER_REVIEW,
        ],
        self::STATUS_UNDER_REVIEW => [
            self::STATUS_INFORMATION_REQUIRED,
            self::STATUS_ACCEPTED_FOR_NEGOTIATION,
            self::STATUS_REJECTED,
        ],
        self::STATUS_INFORMATION_REQUIRED => [
            self::STATUS_UNDER_REVIEW,
            self::STATUS_REJECTED,
        ],
        self::STATUS_ACCEPTED_FOR_NEGOTIATION => [
            self::STATUS_NEGOTIATING,
            self::STATUS_REJECTED,
        ],
        self::STATUS_NEGOTIATING => [
            self::STATUS_AGREEMENT_SUCCESSFUL,
            self::STATUS_REJECTED,
        ],
        self::STATUS_AGREEMENT_SUCCESSFUL => [],
        self::STATUS_REJECTED => [],
    ];

    protected $fillable = [
        'reference_number',
        'restaurant_id',
        'submitted_by',
        'business_name',
        'contact_name',
        'email',
        'phone',
        'website',
        'proposal_type',
        'title',
        'summary',
        'remarks',
        'status',
        'reviewed_by',
        'agreement_confirmed_by',
        'agreement_confirmed_at',
        'agreement_reference',
        'agreement_summary',
        'agreed_duration',
        'agreement_document_path',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'agreement_confirmed_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(RestaurantProfile::class, 'restaurant_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function agreementConfirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agreement_confirmed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(GrowthProposalDocument::class, 'proposal_id')->orderByDesc('version_number');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(GrowthProposalReview::class, 'proposal_id')->orderByDesc('id');
    }

    public function trackingTokens(): HasMany
    {
        return $this->hasMany(GrowthProposalTrackingToken::class, 'proposal_id');
    }

    public function publicDisplays(): HasMany
    {
        return $this->hasMany(GrowthPublicDisplay::class, 'proposal_id');
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
    }
}
