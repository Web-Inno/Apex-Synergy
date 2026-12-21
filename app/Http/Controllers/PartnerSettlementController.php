<?php

namespace App\Http\Controllers;

use App\Models\Settlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerSettlementController extends Controller
{
    public function restaurant(Request $request): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $settlements = Settlement::query()
            ->where('restaurant_profile_id', $profile->id)
            ->where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)
            ->latest('id')
            ->paginate(20);

        return response()->json(['data' => $settlements]);
    }

    public function deliveryPartner(Request $request): JsonResponse
    {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        $settlements = Settlement::query()
            ->where('delivery_partner_id', $profile->id)
            ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)
            ->latest('id')
            ->paginate(20);

        return response()->json(['data' => $settlements]);
    }
}
