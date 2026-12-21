<?php

namespace App\Services\Collaboration;

use App\Models\Collaboration;
use App\Models\CollaborationAcceptance;
use App\Models\CollaborationAgreement;
use App\Models\CollaborationAgreementVersion;
use App\Models\CollaborationParticipant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AgreementService
{
    /**
     * Create a new immutable agreement version. Material updates supersede prior acceptances.
     *
     * @param  array<string, mixed>  $data
     */
    public function publishVersion(Collaboration $collaboration, array $data, int $actorId): CollaborationAgreement
    {
        return DB::transaction(function () use ($collaboration, $data, $actorId): CollaborationAgreement {
            $agreement = CollaborationAgreement::query()->firstOrCreate(
                ['collaboration_id' => $collaboration->id],
                [
                    'agreement_reference' => 'AGR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                    'status' => CollaborationAgreement::STATUS_PENDING_ACCEPTANCE,
                    'effective_from' => $data['effective_from'] ?? $collaboration->starts_at,
                    'effective_to' => $data['effective_to'] ?? $collaboration->ends_at,
                    'created_by' => $actorId,
                ]
            );

            $nextVersion = ((int) $agreement->versions()->max('version_number')) + 1;

            $version = CollaborationAgreementVersion::create([
                'collaboration_agreement_id' => $agreement->id,
                'version_number' => $nextVersion,
                'terms_text' => $data['terms_text'],
                'commission_rate_override' => $data['commission_rate_override'] ?? $collaboration->commission_rate_override,
                'discount_arrangement' => $data['discount_arrangement'] ?? null,
                'revenue_share_arrangement' => $data['revenue_share_arrangement'] ?? null,
                'financial_responsibilities' => $data['financial_responsibilities'] ?? null,
                'supporting_document' => $data['supporting_document'] ?? null,
                'created_by' => $actorId,
                'created_at' => now(),
            ]);

            $agreement->forceFill([
                'current_version_id' => $version->id,
                'status' => CollaborationAgreement::STATUS_PENDING_ACCEPTANCE,
                'effective_from' => $data['effective_from'] ?? $agreement->effective_from,
                'effective_to' => $data['effective_to'] ?? $agreement->effective_to,
            ])->save();

            if ($collaboration->status === Collaboration::STATUS_ACTIVE && $nextVersion > 1) {
                $collaboration->forceFill(['status' => Collaboration::STATUS_AGREEMENT_PENDING])->save();
            }

            return $agreement->refresh()->load(['currentVersion', 'versions']);
        });
    }

    public function acceptCurrentVersion(
        CollaborationAgreement $agreement,
        CollaborationParticipant $participant,
        int $actorUserId,
        ?string $ipAddress = null,
        ?string $notes = null
    ): CollaborationAcceptance {
        return DB::transaction(function () use ($agreement, $participant, $actorUserId, $ipAddress, $notes): CollaborationAcceptance {
            $lockedAgreement = CollaborationAgreement::query()
                ->whereKey($agreement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAgreement->current_version_id === null) {
                throw new InvalidArgumentException('Agreement has no published version to accept.');
            }

            if ($participant->collaboration_id !== $lockedAgreement->collaboration_id) {
                throw new InvalidArgumentException('Participant does not belong to this collaboration.');
            }

            $acceptance = CollaborationAcceptance::query()->firstOrCreate(
                [
                    'collaboration_agreement_version_id' => $lockedAgreement->current_version_id,
                    'collaboration_participant_id' => $participant->id,
                ],
                [
                    'collaboration_agreement_id' => $lockedAgreement->id,
                    'accepted_by' => $actorUserId,
                    'accepted_at' => now(),
                    'ip_address' => $ipAddress,
                    'notes' => $notes,
                ]
            );

            if ($participant->invitation_status !== CollaborationParticipant::INVITATION_ACCEPTED) {
                $participant->forceFill([
                    'invitation_status' => CollaborationParticipant::INVITATION_ACCEPTED,
                    'responded_at' => now(),
                ])->save();
            }

            if ($this->hasAllRequiredAcceptances($lockedAgreement->collaboration)) {
                $lockedAgreement->forceFill(['status' => CollaborationAgreement::STATUS_ACTIVE])->save();
            }

            return $acceptance;
        });
    }

    public function hasAllRequiredAcceptances(Collaboration $collaboration): bool
    {
        $agreement = $collaboration->agreement;
        if ($agreement === null || $agreement->current_version_id === null) {
            return false;
        }

        $requiredParticipants = $collaboration->participants()
            ->where('participant_type', 'restaurant')
            ->get();

        if ($requiredParticipants->isEmpty()) {
            return true;
        }

        $acceptedParticipantIds = CollaborationAcceptance::query()
            ->where('collaboration_agreement_version_id', $agreement->current_version_id)
            ->pluck('collaboration_participant_id')
            ->all();

        foreach ($requiredParticipants as $participant) {
            if (! in_array($participant->id, $acceptedParticipantIds, true)) {
                return false;
            }
        }

        return true;
    }
}
