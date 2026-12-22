<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrowthProposalReview extends Model
{
    protected $fillable = [
        'proposal_id',
        'admin_id',
        'previous_status',
        'new_status',
        'internal_note',
        'applicant_feedback',
    ];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(GrowthProposal::class, 'proposal_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
