<?php

namespace App\Http\Controllers\GrowthHub;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrowthHub\StoreGrowthProposalRequest;
use App\Http\Requests\GrowthHub\StoreGrowthProposalRevisionRequest;
use App\Models\GrowthProposal;
use App\Models\GrowthProposalDocument;
use App\Services\GrowthHub\ProposalDocumentService;
use App\Services\GrowthHub\ProposalSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RestaurantProposalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $proposals = GrowthProposal::query()
            ->where('restaurant_id', $profile->id)
            ->with(['documents', 'reviews'])
            ->latest('id')
            ->get()
            ->map(fn (GrowthProposal $proposal): array => $this->formatRestaurantProposal($proposal));

        return response()->json(['data' => $proposals]);
    }

    public function store(
        StoreGrowthProposalRequest $request,
        ProposalSubmissionService $submission
    ): JsonResponse {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $result = $submission->submit(
            $request->validated(),
            $request->file('document'),
            $request->user()
        );

        return response()->json([
            'message' => 'Proposal submitted successfully.',
            'data' => $this->formatRestaurantProposal($result['proposal']),
        ], 201);
    }

    public function show(Request $request, GrowthProposal $proposal): JsonResponse
    {
        Gate::authorize('view', $proposal);

        return response()->json([
            'data' => $this->formatRestaurantProposal($proposal->load(['documents', 'reviews'])),
        ]);
    }

    public function submitRevision(
        StoreGrowthProposalRevisionRequest $request,
        GrowthProposal $proposal,
        ProposalSubmissionService $submission
    ): JsonResponse {
        Gate::authorize('submitRevision', $proposal);

        try {
            $updated = $submission->submitRevision(
                $proposal,
                $request->file('document'),
                $request->validated('revision_remarks'),
                $request->user()
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Revised proposal document uploaded.',
            'data' => $this->formatRestaurantProposal($updated),
        ]);
    }

    public function downloadDocument(
        GrowthProposal $proposal,
        GrowthProposalDocument $document,
        ProposalDocumentService $documents
    ): StreamedResponse {
        Gate::authorize('view', $proposal);
        abort_unless((int) $document->proposal_id === (int) $proposal->id, 404);

        return $documents->downloadDocument($document);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRestaurantProposal(GrowthProposal $proposal): array
    {
        return [
            'id' => $proposal->id,
            'reference_number' => $proposal->reference_number,
            'business_name' => $proposal->business_name,
            'contact_name' => $proposal->contact_name,
            'email' => $proposal->email,
            'phone' => $proposal->phone,
            'website' => $proposal->website,
            'proposal_type' => $proposal->proposal_type,
            'title' => $proposal->title,
            'summary' => $proposal->summary,
            'status' => $proposal->status,
            'submitted_at' => $proposal->submitted_at?->toIso8601String(),
            'updated_at' => $proposal->updated_at?->toIso8601String(),
            'documents' => $proposal->documents->map(fn ($doc): array => [
                'id' => $doc->id,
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
