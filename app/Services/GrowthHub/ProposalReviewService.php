<?php

namespace App\Services\GrowthHub;

use App\Models\GrowthProposal;
use App\Models\GrowthProposalReview;
use App\Models\User;
use App\Notifications\GrowthProposalNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class ProposalReviewService
{
    public function __construct(
        private readonly ProposalDocumentService $documents,
    ) {}

    public function transition(
        GrowthProposal $proposal,
        User $admin,
        string $newStatus,
        ?string $internalNote = null,
        ?string $applicantFeedback = null
    ): GrowthProposal {
        $updated = DB::transaction(function () use ($proposal, $admin, $newStatus, $internalNote, $applicantFeedback): GrowthProposal {
            $locked = GrowthProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canTransitionTo($newStatus)) {
                throw new InvalidArgumentException("Invalid status transition from [{$locked->status}] to [{$newStatus}].");
            }

            if ($newStatus === GrowthProposal::STATUS_INFORMATION_REQUIRED && blank($applicantFeedback)) {
                throw new InvalidArgumentException('Applicant-visible feedback is required when requesting additional information.');
            }

            $previousStatus = $locked->status;

            $locked->forceFill([
                'status' => $newStatus,
                'reviewed_by' => $admin->id,
            ])->save();

            GrowthProposalReview::create([
                'proposal_id' => $locked->id,
                'admin_id' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'internal_note' => $internalNote,
                'applicant_feedback' => $applicantFeedback,
            ]);

            return $locked->refresh()->load(['documents', 'reviews', 'reviewer']);
        });

        $this->notifyApplicant($updated, $applicantFeedback);

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function confirmAgreement(
        GrowthProposal $proposal,
        User $admin,
        array $data,
        ?UploadedFile $supportingDocument = null
    ): GrowthProposal {
        $updated = DB::transaction(function () use ($proposal, $admin, $data, $supportingDocument): GrowthProposal {
            $locked = GrowthProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canTransitionTo(GrowthProposal::STATUS_AGREEMENT_SUCCESSFUL)) {
                throw new InvalidArgumentException("Agreement can only be confirmed when proposal is in negotiating status (current: [{$locked->status}]).");
            }

            $docPath = $supportingDocument !== null
                ? $this->documents->storeSupportingAgreementDocument($locked, $supportingDocument)
                : $locked->agreement_document_path;

            $previousStatus = $locked->status;

            $locked->forceFill([
                'status' => GrowthProposal::STATUS_AGREEMENT_SUCCESSFUL,
                'reviewed_by' => $admin->id,
                'agreement_confirmed_by' => $admin->id,
                'agreement_confirmed_at' => $data['agreement_confirmed_at'] ?? now(),
                'agreement_reference' => $data['agreement_reference'] ?? null,
                'agreement_summary' => $data['agreement_summary'],
                'agreed_duration' => $data['agreed_duration'],
                'agreement_document_path' => $docPath,
            ])->save();

            GrowthProposalReview::create([
                'proposal_id' => $locked->id,
                'admin_id' => $admin->id,
                'previous_status' => $previousStatus,
                'new_status' => GrowthProposal::STATUS_AGREEMENT_SUCCESSFUL,
                'internal_note' => $data['internal_remarks'] ?? null,
                'applicant_feedback' => 'Your agreement has been confirmed.',
            ]);

            return $locked->refresh()->load(['documents', 'reviews', 'agreementConfirmer']);
        });

        $this->notifyApplicant($updated, 'Your agreement has been confirmed.');

        return $updated;
    }

    private function notifyApplicant(GrowthProposal $proposal, ?string $applicantFeedback = null): void
    {
        $label = str_replace('_', ' ', ucfirst($proposal->status));
        $subject = "Proposal {$proposal->reference_number} — {$label}";
        $message = $applicantFeedback
            ? "Status updated to {$label}. Feedback: {$applicantFeedback}"
            : "Your proposal status is now {$label}.";

        if ($proposal->submitter !== null) {
            $proposal->submitter->notify(new GrowthProposalNotification($proposal, $subject, $message));
        } else {
            Notification::route('mail', $proposal->email)->notify(
                new GrowthProposalNotification($proposal, $subject, $message)
            );
        }
    }
}
