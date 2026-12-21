<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryAvailabilityController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        $validated = $request->validate([
            'availability_status' => ['required', 'string', Rule::in(['offline', 'available', 'busy'])],
        ]);

        if ($validated['availability_status'] !== 'offline' && ! $profile->isApproved()) {
            return response()->json([
                'message' => 'Your delivery partner profile must be approved before going online.',
            ], 422);
        }

        $profile->forceFill([
            'availability_status' => $validated['availability_status'],
        ])->save();

        return response()->json(['data' => $profile->refresh()]);
    }
}
