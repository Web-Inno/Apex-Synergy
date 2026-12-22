<?php

namespace App\Services\GrowthHub;

use App\Models\GrowthProposal;
use App\Models\GrowthProposalReview;
use App\Models\Role;
use App\Models\User;
use App\Notifications\GrowthProposalNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ProposalSubmissionService
{
    public function __construct(
        private readonly ProposalDocumentService $documents,
        private readonly ProposalTrackingService $tracking,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{proposal: GrowthProposal, tracking_token: ?string}
     */
    public function submit(array $data, UploadedFile $document, ?User $user = null): array
    {
        $result = DB::transaction(function () use ($data, $document, $user): array {
            $now = now();
            $restaurantId = $user?->restaurantProfile?->id;

            $proposal = GrowthProposal::create([
                'reference_number' => 'TEMP-'.Str::uuid()->toString(),
                'restaurant_id' => $restaurantId,
                'submitted_by' => $user?->id,
                'business_name' => $data['business_name'],
                'contact_name' => $data['contact_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'website' => $data['website'] ?? null,
                'proposal_type' => $data['proposal_type'],
                'title' => $data['title'],
                'summary' => $data['summary'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'status' => GrowthProposal::STATUS_SUBMITTED,
                'submitted_at' => $now,
            ]);

            $proposal->forceFill([
                'reference_number' => sprintf('GROW-%s-%06d', $now->format('Y'), $proposal->id),
            ])->save();

            $this->documents->storeDocument($proposal, $document, 1, null, $user?->id);

            GrowthProposalReview::create([
                'proposal_id' => $proposal->id,
                'admin_id' => null,
                'previous_status' => null,
                'new_status' => GrowthProposal::STATUS_SUBMITTED,
                'applicant_feedback' => 'Proposal submitted successfully.',
            ]);

            $plainToken = $restaurantId === null
                ? $this->tracking->issueToken($proposal)
                : null;

            return [
                'proposal' => $proposal->refresh()->load(['documents', 'reviews']),
                'tracking_token' => $plainToken,
            ];
        });

        $this->notifyAdmins($result['proposal'], 'New Growth Proposal Submitted', "Proposal {$result['proposal']->reference_number} ({$result['proposal']->title}) was submitted.");

        if ($result['tracking_token'] !== null) {
            $trackingUrl = route('growth-proposals.track', ['token' => $result['tracking_token']]);
            Notification::route('mail', $result['proposal']->email)->notify(
                new GrowthProposalNotification(
                    $result['proposal'],
                    'Proposal Submitted — '.$result['proposal']->reference_number,
                    'Your proposal has been received. Use your secure tracking link to check status updates.',
                    $trackingUrl
                )
            );
        } elseif ($user !== null) {
            $user->notify(
                new GrowthProposalNotification(
                    $result['proposal'],
                    'Proposal Submitted — '.$result['proposal']->reference_number,
                    'Your growth proposal has been submitted for administrator review.'
                )
            );
        }

        return $result;
    }

    public function submitRevision(
        GrowthProposal $proposal,
        UploadedFile $document,
        ?string $remarks = null,
        ?User $actor = null
    ): GrowthProposal {
        $updated = DB::transaction(function () use ($proposal, $document, $remarks, $actor): GrowthProposal {
            $locked = GrowthProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== GrowthProposal::STATUS_INFORMATION_REQUIRED) {
                throw new InvalidArgumentException('Revisions can only be submitted when additional information is requested.');
            }

            $nextVersion = ((int) $locked->documents()->max('version_number')) + 1;
            $this->documents->storeDocument($locked, $document, $nextVersion, $remarks, $actor?->id);

            $locked->forceFill([
                'status' => GrowthProposal::STATUS_UNDER_REVIEW,
            ])->save();

            GrowthProposalReview::create([
                'proposal_id' => $locked->id,
                'admin_id' => null,
                'previous_status' => GrowthProposal::STATUS_INFORMATION_REQUIRED,
                'new_status' => GrowthProposal::STATUS_UNDER_REVIEW,
                'applicant_feedback' => $remarks ? "Revised document v{$nextVersion} uploaded: {$remarks}" : "Revised document v{$nextVersion} uploaded.",
            ]);

            return $locked->refresh()->load(['documents', 'reviews']);
        });

        $this->notifyAdmins($updated, 'Revised Growth Proposal Uploaded', "Proposal {$updated->reference_number} uploaded a revised document and returned to Under Review.");

        return $updated;
    }

    private function notifyAdmins(GrowthProposal $proposal, string $subject, string $message): void
    {
        $adminRoleId = Role::query()->where('slug', 'admin')->value('id');
        if (! $adminRoleId) {
            return;
        }

        $admins = User::query()->where('role_id', $adminRoleId)->get();
        if ($admins->isEmpty()) {
            return;
        }

        Notification::send($admins, new GrowthProposalNotification($proposal, $subject, $message));
    }
}
