<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\AdvertisementEvent;
use App\Models\CampaignDailyStatistic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdvertisementTrackingController extends Controller
{
    public function track(Request $request, Advertisement $advertisement): JsonResponse
    {
        if ($request->user()?->hasRole('admin')) {
            return response()->json(['recorded' => false, 'reason' => 'admin_preview_excluded']);
        }

        if (! $advertisement->isEligibleToDisplay()) {
            return response()->json(['recorded' => false, 'reason' => 'ad_not_active'], 422);
        }

        $validated = $request->validate([
            'event_type' => ['required', 'string', Rule::in(['impression', 'click'])],
        ]);

        $sessionId = $request->hasSession() ? $request->session()->getId() : ($request->ip() ?? 'anon');
        $sessionHash = hash('sha256', $sessionId);
        $ipHash = hash('sha256', (string) $request->ip());

        $duplicate = AdvertisementEvent::query()
            ->where('advertisement_id', $advertisement->id)
            ->where('event_type', $validated['event_type'])
            ->where('session_hash', $sessionHash)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($duplicate) {
            return response()->json(['recorded' => false, 'reason' => 'deduplicated']);
        }

        AdvertisementEvent::create([
            'advertisement_id' => $advertisement->id,
            'advertising_placement_id' => $advertisement->advertising_placement_id,
            'event_type' => $validated['event_type'],
            'session_hash' => $sessionHash,
            'ip_hash' => $ipHash,
            'user_id' => $request->user()?->id,
            'created_at' => now(),
        ]);

        $stat = CampaignDailyStatistic::query()->firstOrCreate(
            [
                'promotional_campaign_id' => $advertisement->promotional_campaign_id,
                'advertisement_id' => $advertisement->id,
                'stat_date' => now()->toDateString(),
            ],
            [
                'impressions' => 0,
                'clicks' => 0,
            ]
        );

        $stat->increment($validated['event_type'] === 'click' ? 'clicks' : 'impressions');

        return response()->json(['recorded' => true]);
    }
}
