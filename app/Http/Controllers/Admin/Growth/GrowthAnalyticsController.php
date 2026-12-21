<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\AdvertisementEvent;
use App\Models\Collaboration;
use App\Models\PromotionalCampaign;
use App\Models\Sponsorship;
use App\Models\SponsorshipContribution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GrowthAnalyticsController extends Controller
{
    public function overview(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.growth.index');
        }

        $impressions = AdvertisementEvent::query()->where('event_type', 'impression')->count();
        $clicks = AdvertisementEvent::query()->where('event_type', 'click')->count();
        $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;

        $committedFunding = (float) SponsorshipContribution::query()->sum('committed_amount');
        $receivedFunding = (float) SponsorshipContribution::query()->sum('received_amount');
        $consumedFunding = (float) SponsorshipContribution::query()->sum('consumed_amount');
        $utilizationPct = $receivedFunding > 0 ? round(($consumedFunding / $receivedFunding) * 100, 2) : 0.0;

        return response()->json([
            'data' => [
                'advertisements' => [
                    'total' => Advertisement::query()->count(),
                    'active' => Advertisement::query()->where('publication_status', Advertisement::PUB_ACTIVE)->count(),
                    'impressions' => $impressions,
                    'clicks' => $clicks,
                    'ctr_pct' => $ctr,
                ],
                'collaborations' => [
                    'total' => Collaboration::query()->count(),
                    'active' => Collaboration::query()->where('status', Collaboration::STATUS_ACTIVE)->count(),
                ],
                'sponsorships' => [
                    'total' => Sponsorship::query()->count(),
                    'active' => Sponsorship::query()->where('status', Sponsorship::STATUS_ACTIVE)->count(),
                    'committed_funding' => round($committedFunding, 2),
                    'received_funding' => round($receivedFunding, 2),
                    'consumed_funding' => round($consumedFunding, 2),
                    'utilization_pct' => $utilizationPct,
                ],
                'campaigns' => [
                    'total' => PromotionalCampaign::query()->count(),
                    'active' => PromotionalCampaign::query()->where('status', PromotionalCampaign::STATUS_ACTIVE)->count(),
                ],
            ],
        ]);
    }
}
