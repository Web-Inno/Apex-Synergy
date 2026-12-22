<?php

namespace App\Services\GrowthHub;

use App\Models\GrowthProposal;
use App\Models\GrowthProposalTrackingToken;
use Illuminate\Support\Str;

class ProposalTrackingService
{
    public const TOKEN_TTL_DAYS = 30;

    public function issueToken(GrowthProposal $proposal, bool $revokeExisting = false): string
    {
        if ($revokeExisting) {
            GrowthProposalTrackingToken::query()
                ->where('proposal_id', $proposal->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        $plainToken = Str::random(48);

        GrowthProposalTrackingToken::create([
            'proposal_id' => $proposal->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(self::TOKEN_TTL_DAYS),
        ]);

        return $plainToken;
    }

    public function resolveValidProposal(string $plainToken): ?GrowthProposal
    {
        $trimmed = trim($plainToken);
        if ($trimmed === '') {
            return null;
        }

        $token = GrowthProposalTrackingToken::query()
            ->where('token_hash', hash('sha256', $trimmed))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->with(['proposal.documents', 'proposal.reviews'])
            ->first();

        return $token?->proposal;
    }
}
