<?php

namespace App\Http\Controllers\GrowthHub;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrowthHub\ConfirmGrowthAgreementRequest;
use App\Http\Requests\GrowthHub\ReviewGrowthProposalRequest;
use App\Models\GrowthProposal;
use App\Models\GrowthProposalDocument;
use App\Models\GrowthPublicDisplay;
use App\Services\AuditLogService;
use App\Services\GrowthHub\ProposalDocumentService;
use App\Services\GrowthHub\ProposalReviewService;
use App\Services\GrowthHub\ProposalTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminProposalController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        $query = GrowthProposal::query()
            ->with(['restaurant:id,name,slug', 'reviewer:id,name', 'documents', 'publicDisplays'])
            ->latest('id');

        if ($request->filled('q')) {
            $term = '%'.trim($request->string('q')->toString()).'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('reference_number', 'like', $term)
                    ->orWhere('business_name', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($request->filled('proposal_type')) {
            $query->where('proposal_type', $request->string('proposal_type')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('origin')) {
            if ($request->string('origin')->toString() === 'restaurant') {
                $query->whereNotNull('restaurant_id');
            } elseif ($request->string('origin')->toString() === 'guest') {
                $query->whereNull('restaurant_id');
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('submitted_at', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('submitted_at', '<=', $request->string('date_to')->toString());
        }

        $now = now();
        $summary = [
            'total_proposals' => GrowthProposal::query()->count(),
            'pending_review' => GrowthProposal::query()->whereIn('status', [
                GrowthProposal::STATUS_SUBMITTED,
                GrowthProposal::STATUS_UNDER_REVIEW,
            ])->count(),
            'information_required' => GrowthProposal::query()->where('status', GrowthProposal::STATUS_INFORMATION_REQUIRED)->count(),
            'negotiating' => GrowthProposal::query()->whereIn('status', [
                GrowthProposal::STATUS_ACCEPTED_FOR_NEGOTIATION,
                GrowthProposal::STATUS_NEGOTIATING,
            ])->count(),
            'successful_agreements' => GrowthProposal::query()->where('status', GrowthProposal::STATUS_AGREEMENT_SUCCESSFUL)->count(),
            'active_public_displays' => GrowthPublicDisplay::query()->eligibleForPublic($now)->count(),
            'expired_public_displays' => GrowthPublicDisplay::query()->where('ends_at', '<=', $now)->count(),
        ];

        return response()->json([
            'data' => $query->paginate(15),
            'summary' => $summary,
        ]);
    }

    public function show(GrowthProposal $proposal): JsonResponse
    {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        return response()->json([
            'data' => $proposal->load([
                'restaurant:id,name,slug',
                'reviewer:id,name',
                'agreementConfirmer:id,name',
                'documents.uploader:id,name',
                'reviews.admin:id,name',
                'publicDisplays',
            ]),
        ]);
    }

    public function review(
        ReviewGrowthProposalRequest $request,
        GrowthProposal $proposal,
        ProposalReviewService $reviews
    ): JsonResponse {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        $old = ['status' => $proposal->status];

        try {
            $updated = $reviews->transition(
                $proposal,
                $request->user(),
                $request->validated('status'),
                $request->validated('internal_note'),
                $request->validated('applicant_feedback')
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record(
            $request,
            'growth_proposal.status.updated',
            'growth_proposals',
            $updated,
            $old,
            ['status' => $updated->status]
        );

        return response()->json(['data' => $updated]);
    }

    public function confirmAgreement(
        ConfirmGrowthAgreementRequest $request,
        GrowthProposal $proposal,
        ProposalReviewService $reviews
    ): JsonResponse {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        $old = ['status' => $proposal->status];

        try {
            $updated = $reviews->confirmAgreement(
                $proposal,
                $request->user(),
                $request->validated(),
                $request->file('supporting_document')
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record(
            $request,
            'growth_proposal.agreement.confirmed',
            'growth_proposals',
            $updated,
            $old,
            [
                'status' => $updated->status,
                'agreement_reference' => $updated->agreement_reference,
                'agreement_confirmed_at' => $updated->agreement_confirmed_at?->toIso8601String(),
            ]
        );

        return response()->json(['data' => $updated]);
    }

    public function downloadDocument(
        GrowthProposal $proposal,
        GrowthProposalDocument $document,
        ProposalDocumentService $documents
    ): StreamedResponse {
        Gate::authorize('manageAdmin', GrowthProposal::class);
        abort_unless((int) $document->proposal_id === (int) $proposal->id, 404);

        return $documents->downloadDocument($document);
    }

    public function reissueTrackingToken(
        Request $request,
        GrowthProposal $proposal,
        ProposalTrackingService $tracking
    ): JsonResponse {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        $token = $tracking->issueToken($proposal, true);

        $this->audit->record(
            $request,
            'growth_proposal.tracking_token.reissued',
            'growth_proposals',
            $proposal,
            null,
            ['proposal_id' => $proposal->id]
        );

        return response()->json([
            'tracking_url' => route('growth-proposals.track', ['token' => $token]),
        ]);
    }
}
