<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\PromotionalCampaign;
use App\Models\Voucher;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicGrowthController extends Controller
{
    public function offers(Request $request): JsonResponse|View
    {
        $now = now();

        $campaigns = PromotionalCampaign::query()
            ->where('status', PromotionalCampaign::STATUS_ACTIVE)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->with(['vouchers' => fn ($q) => $q->where('is_active', true)])
            ->latest('id')
            ->get();

        $eligibility = app(RestaurantMarketplaceEligibilityService::class);
        $ads = Advertisement::query()
            ->with(['placement:id,name,code', 'targetRestaurant:id,name,slug', 'restaurantProfile'])
            ->where('approval_status', Advertisement::APPROVAL_APPROVED)
            ->whereIn('publication_status', [Advertisement::PUB_ACTIVE, Advertisement::PUB_SCHEDULED])
            ->where(fn ($q) => $q->where('is_house_ad', true)->orWhereIn('payment_status', [Advertisement::PAYMENT_PAID, Advertisement::PAYMENT_WAIVED]))
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->latest('id')
            ->get()
            ->filter(function (Advertisement $ad) use ($eligibility) {
                if ($ad->is_house_ad || $ad->restaurantProfile === null) {
                    return true;
                }

                return $eligibility->canAppearInMarketplace($ad->restaurantProfile);
            })
            ->values();

        $vouchers = Voucher::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
            ->latest('id')
            ->get(['id', 'code', 'name', 'discount_type', 'discount_value', 'free_delivery', 'minimum_order_amount', 'maximum_discount', 'expires_at']);

        if (! $request->expectsJson()) {
            return view('pages.public.offers', compact('campaigns', 'ads', 'vouchers'));
        }

        return response()->json([
            'data' => [
                'campaigns' => $campaigns,
                'advertisements' => $ads,
                'vouchers' => $vouchers,
            ],
        ]);
    }

    public function campaignShow(Request $request, string $code): JsonResponse|View
    {
        $now = now();
        $campaign = PromotionalCampaign::query()
            ->where('code', strtoupper($code))
            ->where('status', PromotionalCampaign::STATUS_ACTIVE)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->with([
                'participants' => fn ($q) => $q->where('status', 'accepted')->with('restaurantProfile:id,name,slug,logo'),
                'vouchers' => fn ($q) => $q->where('is_active', true),
                'sponsorships' => fn ($q) => $q->where('status', 'active')->with('businessPartner:id,name,logo_path'),
            ])
            ->firstOrFail();

        if (! $request->expectsJson()) {
            return view('pages.public.campaigns.show', compact('campaign'));
        }

        return response()->json(['data' => $campaign]);
    }
}
