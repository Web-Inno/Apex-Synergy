<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollaborationAcceptance extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'collaboration_agreement_id',
        'collaboration_agreement_version_id',
        'collaboration_participant_id',
        'accepted_by',
        'accepted_at',
        'ip_address',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(CollaborationAgreement::class, 'collaboration_agreement_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(CollaborationAgreementVersion::class, 'collaboration_agreement_version_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(CollaborationParticipant::class, 'collaboration_participant_id');
    }

    public function acceptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }
}
