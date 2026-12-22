<?php

namespace App\Http\Controllers\GrowthHub;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrowthHub\StoreGrowthProposalRequest;
use App\Http\Requests\GrowthHub\StoreGrowthProposalRevisionRequest;
use App\Models\GrowthProposal;
use App\Services\GrowthHub\ProposalSubmissionService;
use App\Services\GrowthHub\ProposalTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PublicProposalController extends Controller
{
    public function create(): View
    {
        return view('pages.public.growth-proposals.create');
    }

    public function store(
        StoreGrowthProposalRequest $request,
        ProposalSubmissionService $submission
    ): JsonResponse {
        $result = $submission->submit(
            $request->validated(),
            $request->file('document'),
            $request->user()
        );

        $proposal = $result['proposal'];
        $trackingUrl = $result['tracking_token'] !== null
            ? route('growth-proposals.track', ['token' => $result['tracking_token']])
            : null;

        return response()->json([
            'message' => 'Proposal submitted successfully.',
            'data' => $this->formatApplicantProposal($proposal),
            'tracking_url' => $trackingUrl,
        ], 201);
    }

    public function track(
        Request $request,
        string $token,
        ProposalTrackingService $tracking
    ): JsonResponse|View {
        $proposal = $tracking->resolveValidProposal($token);
        abort_if($proposal === null, 404, 'Tracking link is invalid or expired.');

        if (! $request->expectsJson()) {
            return view('pages.public.growth-proposals.track', [
                'token' => $token,
                'proposal' => $this->formatApplicantProposal($proposal),
            ]);
        }

        return response()->json([
            'data' => $this->formatApplicantProposal($proposal),
        ]);
    }

    public function submitRevision(
        StoreGrowthProposalRevisionRequest $request,
        string $token,
        ProposalTrackingService $tracking,
        ProposalSubmissionService $submission
    ): JsonResponse {
        $proposal = $tracking->resolveValidProposal($token);
        abort_if($proposal === null, 404, 'Tracking link is invalid or expired.');

        try {
            $updated = $submission->submitRevision(
                $proposal,
                $request->file('document'),
                $request->validated('revision_remarks'),
                null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Revised proposal document submitted.',
            'data' => $this->formatApplicantProposal($updated),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatApplicantProposal(GrowthProposal $proposal): array
    {
        return [
            'reference_number' => $proposal->reference_number,
            'business_name' => $proposal->business_name,
            'proposal_type' => $proposal->proposal_type,
            'title' => $proposal->title,
            'summary' => $proposal->summary,
            'status' => $proposal->status,
            'submitted_at' => $proposal->submitted_at?->toIso8601String(),
            'updated_at' => $proposal->updated_at?->toIso8601String(),
            'documents' => $proposal->documents->map(fn ($doc): array => [
                'version_number' => $doc->version_number,
                'original_filename' => $doc->original_filename,
                'revision_remarks' => $doc->revision_remarks,
                'uploaded_at' => $doc->created_at?->toIso8601String(),
            ])->values()->all(),
            'timeline' => $proposal->reviews->map(fn ($review): array => [
                'previous_status' => $review->previous_status,
                'new_status' => $review->new_status,
                'applicant_feedback' => $review->applicant_feedback,
                'created_at' => $review->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
