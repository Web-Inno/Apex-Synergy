<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\MerchantPolicyAcceptance;
use App\Services\MenuPublicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentPolicyController extends Controller
{
    public function show(Request $request, MenuPublicationService $publicationService): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $policy = $publicationService->currentContentPolicy();

        if (! $policy) {
            return response()->json([
                'message' => 'Merchant Content Policy is not currently published.',
            ], 404);
        }

        $acceptance = $publicationService->currentPolicyAcceptance($profile);

        return response()->json([
            'policy' => [
                'id' => $policy->id,
                'slug' => $policy->slug,
                'title' => $policy->title,
                'version' => $policy->version,
                'content' => $policy->content,
            ],
            'accepted' => $acceptance !== null,
            'accepted_at' => $acceptance?->accepted_at?->toIso8601String(),
        ]);
    }

    public function accept(Request $request, MenuPublicationService $publicationService): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $policy = $publicationService->currentContentPolicy();

        if (! $policy) {
            return response()->json([
                'message' => 'Merchant Content Policy is not currently published.',
            ], 404);
        }

        $acceptance = MerchantPolicyAcceptance::firstOrCreate(
            [
                'restaurant_profile_id' => $profile->id,
                'public_page_id' => $policy->id,
                'policy_version' => $policy->version,
            ],
            [
                'user_id' => $request->user()->id,
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
            ]
        );

        return response()->json([
            'data' => [
                'policy_version' => $acceptance->policy_version,
                'accepted_at' => $acceptance->accepted_at?->toIso8601String(),
            ],
        ]);
    }
}
