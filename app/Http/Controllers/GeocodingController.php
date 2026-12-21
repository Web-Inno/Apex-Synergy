<?php

namespace App\Http\Controllers;

use App\Services\Location\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeocodingController extends Controller
{
    public function search(Request $request, GeocodingService $geocoding): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $results = $geocoding->search($validated['q'], (int) ($validated['limit'] ?? 5));

        return response()->json([
            'data' => $results,
            'fallback_available' => true,
        ]);
    }

    public function reverse(Request $request, GeocodingService $geocoding): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $geocoding->reverse((float) $validated['lat'], (float) $validated['lng']);

        return response()->json([
            'data' => $result,
            'fallback_available' => true,
        ]);
    }
}
