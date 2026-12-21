<?php

namespace App\Http\Controllers\Restaurant\Growth;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\AdvertisementInvoice;
use App\Models\AdvertisingPackage;
use App\Models\AdvertisingPlacement;
use App\Models\CampaignParticipant;
use App\Models\CollaborationAgreement;
use App\Models\CollaborationParticipant;
use App\Models\CollaborationProposal;
use App\Models\PromotionalCampaign;
use App\Models\RestaurantProfile;
use App\Models\Sponsorship;
use App\Models\SponsorshipPackage;
use App\Services\Advertising\AdvertisementService;
use App\Services\Collaboration\AgreementService;
use App\Services\Sponsorship\SponsorshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class RestaurantGrowthController extends Controller
{
    public function overview(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.restaurants.growth.index');
        }

        $restaurant = $this->resolveProfile($request);

        return response()->json([
            'data' => [
                'advertising_packages' => AdvertisingPackage::query()->where('is_active', true)->orderBy('price')->get(),
                'advertising_placements' => AdvertisingPlacement::query()->where('is_active', true)->orderBy('display_order')->get(),
                'advertisements' => Advertisement::query()
                    ->where('restaurant_profile_id', $restaurant->id)
                    ->with(['placement:id,name,code', 'package:id,name,price', 'invoice'])
                    ->latest('id')
                    ->get(),
                'ad_invoices' => AdvertisementInvoice::query()
                    ->where('restaurant_profile_id', $restaurant->id)
                    ->latest('id')
                    ->get(),
                'collaboration_proposals' => CollaborationProposal::query()
                    ->where('restaurant_profile_id', $restaurant->id)
                    ->latest('id')
                    ->get(),
                'collaboration_invitations' => CollaborationParticipant::query()
                    ->where('restaurant_profile_id', $restaurant->id)
                    ->with(['collaboration.agreement.currentVersion'])
                    ->latest('id')
                    ->get(),
                'sponsorship_packages' => SponsorshipPackage::query()->where('is_active', true)->orderBy('default_contribution')->get(),
                'sponsorships' => Sponsorship::query()
                    ->where('restaurant_profile_id', $restaurant->id)
                    ->with(['package:id,name', 'invoice'])
                    ->latest('id')
                    ->get(),
                'campaign_invitations' => CampaignParticipant::query()
                    ->where('restaurant_profile_id', $restaurant->id)
                    ->with('campaign:id,name,code,campaign_type,status,starts_at,ends_at')
                    ->latest('id')
                    ->get(),
            ],
        ]);
    }

    public function storeAdvertisement(Request $request, AdvertisementService $service): JsonResponse
    {
        $restaurant = $this->resolveProfile($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'advertising_package_id' => ['required', 'integer', 'exists:advertising_packages,id'],
            'advertising_placement_id' => ['required', 'integer', 'exists:advertising_placements,id'],
            'promotional_campaign_id' => ['nullable', 'integer', 'exists:promotional_campaigns,id'],
            'ad_type' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'desktop_image' => ['nullable', 'string', 'max:255'],
            'mobile_image' => ['nullable', 'string', 'max:255'],
            'destination_url' => ['nullable', 'url:http,https', 'max:500'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        $validated['advertiser_type'] = 'restaurant';
        $validated['restaurant_profile_id'] = $restaurant->id;
        $validated['target_restaurant_id'] = $restaurant->id;
        $validated['is_house_ad'] = false;

        try {
            $ad = $service->create($validated, $request->user()->id, true);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $ad], 201);
    }

    public function submitProposal(Request $request): JsonResponse
    {
        $restaurant = $this->resolveProfile($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'collaboration_type' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:2000'],
            'business_objective' => ['nullable', 'string', 'max:1000'],
            'expected_benefits' => ['nullable', 'string', 'max:1000'],
            'proposed_starts_at' => ['nullable', 'date'],
            'proposed_ends_at' => ['nullable', 'date', 'after:proposed_starts_at'],
            'proposed_budget' => ['nullable', 'numeric', 'min:0'],
            'proposed_discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'proposed_contribution' => ['nullable', 'numeric', 'min:0'],
        ]);

        $proposal = CollaborationProposal::create([
            ...$validated,
            'restaurant_profile_id' => $restaurant->id,
            'status' => CollaborationProposal::STATUS_SUBMITTED,
        ]);

        return response()->json(['data' => $proposal], 201);
    }

    public function respondInvitation(Request $request, CollaborationParticipant $participant): JsonResponse
    {
        $restaurant = $this->resolveProfile($request);
        abort_unless($participant->restaurant_profile_id === $restaurant->id, 403);

        $validated = $request->validate([
            'invitation_status' => ['required', 'string', Rule::in([
                CollaborationParticipant::INVITATION_ACCEPTED,
                CollaborationParticipant::INVITATION_REJECTED,
                CollaborationParticipant::INVITATION_REVISION_REQUESTED,
            ])],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $participant->forceFill([
            'invitation_status' => $validated['invitation_status'],
            'feedback' => $validated['feedback'] ?? $participant->feedback,
            'responded_at' => now(),
        ])->save();

        return response()->json(['data' => $participant->refresh()]);
    }

    public function acceptAgreement(
        Request $request,
        CollaborationAgreement $agreement,
        AgreementService $agreements
    ): JsonResponse {
        $restaurant = $this->resolveProfile($request);

        $participant = CollaborationParticipant::query()
            ->where('collaboration_id', $agreement->collaboration_id)
            ->where('restaurant_profile_id', $restaurant->id)
            ->firstOrFail();

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $acceptance = $agreements->acceptCurrentVersion(
                $agreement,
                $participant,
                $request->user()->id,
                $request->ip(),
                $validated['notes'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $acceptance], 201);
    }

    public function storeSponsorship(Request $request, SponsorshipService $service): JsonResponse
    {
        $restaurant = $this->resolveProfile($request);

        $validated = $request->validate([
            'sponsorship_package_id' => ['nullable', 'integer', 'exists:sponsorship_packages,id'],
            'promotional_campaign_id' => ['nullable', 'integer', 'exists:promotional_campaigns,id'],
            'title' => ['required', 'string', 'max:180'],
            'sponsorship_type' => ['required', 'string', 'max:50'],
            'agreed_contribution' => ['required', 'numeric', 'min:0'],
            'funding_purpose' => ['nullable', 'string', Rule::in(['customer_discounts', 'free_delivery', 'campaign_advertising', 'operating_costs', 'promotional_rewards'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        $validated['sponsor_type'] = 'restaurant';
        $validated['restaurant_profile_id'] = $restaurant->id;
        $validated['service_fee_amount'] = 0;
        $validated['restricted_funding_amount'] = $validated['agreed_contribution'];

        try {
            $sponsorship = $service->create($validated, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $sponsorship], 201);
    }

    public function respondCampaign(Request $request, PromotionalCampaign $campaign): JsonResponse
    {
        $restaurant = $this->resolveProfile($request);

        $participant = CampaignParticipant::query()
            ->where('promotional_campaign_id', $campaign->id)
            ->where('restaurant_profile_id', $restaurant->id)
            ->firstOrFail();

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['accepted', 'rejected'])],
        ]);

        $participant->forceFill([
            'status' => $validated['status'],
            'responded_at' => now(),
        ])->save();

        return response()->json(['data' => $participant->refresh()]);
    }

    private function resolveProfile(Request $request): RestaurantProfile
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        return $profile;
    }
}
