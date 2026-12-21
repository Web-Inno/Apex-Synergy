<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\Sponsorship;
use App\Services\AuditLogService;
use App\Services\Sponsorship\SponsorshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class SponsorshipAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Sponsorship::query()
                ->with(['package:id,name', 'businessPartner:id,name', 'restaurantProfile:id,name', 'contributions', 'invoice'])
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function store(Request $request, SponsorshipService $service): JsonResponse
    {
        $validated = $request->validate([
            'sponsor_type' => ['required', 'string', Rule::in(['restaurant', 'business_partner'])],
            'restaurant_profile_id' => ['nullable', 'integer', 'exists:restaurant_profiles,id'],
            'business_partner_id' => ['nullable', 'integer', 'exists:business_partners,id'],
            'promotional_campaign_id' => ['nullable', 'integer', 'exists:promotional_campaigns,id'],
            'sponsorship_package_id' => ['nullable', 'integer', 'exists:sponsorship_packages,id'],
            'title' => ['required', 'string', 'max:180'],
            'sponsorship_type' => ['required', 'string', 'max:50'],
            'agreed_contribution' => ['required', 'numeric', 'min:0'],
            'service_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'restricted_funding_amount' => ['nullable', 'numeric', 'min:0'],
            'funding_purpose' => ['nullable', 'string', Rule::in(['customer_discounts', 'free_delivery', 'campaign_advertising', 'operating_costs', 'promotional_rewards'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'deliverables' => ['nullable', 'array'],
            'agreement_reference' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $sponsorship = $service->create($validated, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'sponsorship.created', 'sponsorships', $sponsorship, null, $sponsorship->only(['id', 'reference', 'agreed_contribution', 'status']));

        return response()->json(['data' => $sponsorship], 201);
    }

    public function review(Request $request, Sponsorship $sponsorship, SponsorshipService $service): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['approve', 'reject', 'suspend', 'cancel'])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $sponsorship->only(['approval_status', 'status', 'payment_status']);

        try {
            $updated = $service->review($sponsorship, $validated['action'], $request->user()->id, $validated['reason'] ?? null);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record($request, 'sponsorship.'.$validated['action'], 'sponsorships', $updated, $old, $updated->only(['approval_status', 'status', 'payment_status']));

        return response()->json(['data' => $updated]);
    }
}
