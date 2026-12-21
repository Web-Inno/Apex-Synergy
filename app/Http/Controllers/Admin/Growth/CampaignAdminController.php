<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\PromotionalCampaign;
use App\Models\Voucher;
use App\Services\AuditLogService;
use App\Services\Campaigns\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class CampaignAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = PromotionalCampaign::query()
            ->withCount(['participants', 'advertisements', 'sponsorships', 'collaborations', 'vouchers'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function show(PromotionalCampaign $campaign): JsonResponse
    {
        return response()->json([
            'data' => $campaign->load([
                'participants.restaurantProfile:id,name,slug',
                'participants.businessPartner:id,name',
                'vouchers',
                'advertisements:id,promotional_campaign_id,title,approval_status,publication_status',
                'sponsorships:id,promotional_campaign_id,title,status,agreed_contribution',
                'collaborations:id,promotional_campaign_id,title,status',
            ]),
        ]);
    }

    public function store(Request $request, CampaignService $service): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:60', 'unique:promotional_campaigns,code'],
            'description' => ['nullable', 'string', 'max:2000'],
            'campaign_type' => ['required', 'string', 'max:50'],
            'banner_image' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'funding_source' => ['nullable', 'string', Rule::in(['platform', 'restaurant', 'sponsor', 'shared'])],
            'eligibility_rules' => ['nullable', 'array'],
        ]);

        try {
            $campaign = $service->create($validated, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'campaign.created', 'promotional_campaigns', $campaign, null, $campaign->only(['id', 'code', 'name', 'budget', 'status']));

        return response()->json(['data' => $campaign], 201);
    }

    public function addParticipant(Request $request, PromotionalCampaign $campaign, CampaignService $service): JsonResponse
    {
        $validated = $request->validate([
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'business_partner_id' => ['nullable', 'integer', 'exists:business_partners,id'],
            'participant_role' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', Rule::in(['invited', 'accepted', 'rejected', 'removed'])],
        ]);

        $participant = $service->addParticipant(
            $campaign,
            $validated['restaurant_profile_id'] ?? null,
            $validated['business_partner_id'] ?? null,
            $validated['participant_role'] ?? 'merchant',
            $validated['status'] ?? 'accepted'
        );

        return response()->json(['data' => $participant], 201);
    }

    public function attachVoucher(Request $request, PromotionalCampaign $campaign, CampaignService $service): JsonResponse
    {
        $validated = $request->validate([
            'voucher_id' => ['required', 'integer', 'exists:vouchers,id'],
            'funding_mode' => ['nullable', 'string', Rule::in(['platform', 'restaurant', 'sponsor', 'shared'])],
            'restaurant_share_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'platform_share_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sponsor_share_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'allocated_budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        $voucher = Voucher::findOrFail($validated['voucher_id']);

        try {
            $service->attachVoucher($campaign, $voucher, $validated);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $campaign->refresh()->load('vouchers')]);
    }

    public function review(Request $request, PromotionalCampaign $campaign, CampaignService $service): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['approve', 'activate', 'pause', 'cancel', 'reject'])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = ['status' => $campaign->status];

        try {
            $updated = $service->review($campaign, $validated['action'], $request->user()->id, $validated['reason'] ?? null);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'campaign.'.$validated['action'], 'promotional_campaigns', $updated, $old, ['status' => $updated->status]);

        return response()->json(['data' => $updated]);
    }
}
