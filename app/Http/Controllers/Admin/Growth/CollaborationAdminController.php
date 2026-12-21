<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Services\AuditLogService;
use App\Services\Collaboration\AgreementService;
use App\Services\Collaboration\CollaborationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class CollaborationAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Collaboration::query()
                ->with(['participants.restaurantProfile:id,name', 'participants.businessPartner:id,name', 'agreement.currentVersion'])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function store(Request $request, CollaborationService $service): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'collaboration_type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'promotional_campaign_id' => ['nullable', 'integer', 'exists:promotional_campaigns,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'commission_rate_override' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_fee' => ['nullable', 'numeric', 'min:0'],
            'revenue_share_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shared_budget' => ['nullable', 'numeric', 'min:0'],
            'participants' => ['nullable', 'array'],
            'participants.*.participant_type' => ['required', 'string', Rule::in(['platform', 'restaurant', 'business_partner'])],
            'participants.*.restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'participants.*.business_partner_id' => ['nullable', 'integer', 'exists:business_partners,id'],
            'participants.*.role' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $collaboration = $service->create($validated, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'collaboration.created', 'collaborations', $collaboration, null, $collaboration->only(['id', 'reference', 'title', 'status']));

        return response()->json(['data' => $collaboration], 201);
    }

    public function publishAgreementVersion(
        Request $request,
        Collaboration $collaboration,
        AgreementService $agreements
    ): JsonResponse {
        $validated = $request->validate([
            'terms_text' => ['required', 'string'],
            'commission_rate_override' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_arrangement' => ['nullable', 'array'],
            'revenue_share_arrangement' => ['nullable', 'array'],
            'financial_responsibilities' => ['nullable', 'array'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
        ]);

        $agreement = $agreements->publishVersion($collaboration, $validated, $request->user()->id);

        $this->audit->record($request, 'collaboration_agreement.version_published', 'collaboration_agreements', $agreement, null, ['current_version_id' => $agreement->current_version_id]);

        return response()->json(['data' => $agreement], 201);
    }

    public function activate(Request $request, Collaboration $collaboration, CollaborationService $service): JsonResponse
    {
        $old = ['status' => $collaboration->status];

        try {
            $active = $service->activate($collaboration, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'collaboration.activated', 'collaborations', $active, $old, ['status' => $active->status]);

        return response()->json(['data' => $active]);
    }

    public function reviewProposal(
        Request $request,
        CollaborationProposal $proposal,
        CollaborationService $service
    ): JsonResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                CollaborationProposal::STATUS_UNDER_REVIEW,
                CollaborationProposal::STATUS_REVISION_REQUESTED,
                CollaborationProposal::STATUS_APPROVED,
                CollaborationProposal::STATUS_REJECTED,
            ])],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = ['status' => $proposal->status];
        $updated = $service->reviewProposal($proposal, $validated['status'], $request->user()->id, $validated['review_notes'] ?? null);

        $this->audit->record($request, 'collaboration_proposal.reviewed', 'collaboration_proposals', $updated, $old, ['status' => $updated->status, 'collaboration_id' => $updated->collaboration_id]);

        return response()->json(['data' => $updated]);
    }
}
