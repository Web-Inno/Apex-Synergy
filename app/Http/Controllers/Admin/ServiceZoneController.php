<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceZoneController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => ServiceZone::query()->with('feeRules')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'boundary' => ['required', 'array'],
            'base_delivery_fee' => ['required', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $zone = ServiceZone::create([
            'name' => $validated['name'],
            'boundary' => $validated['boundary'],
            'base_delivery_fee' => $validated['base_delivery_fee'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json(['data' => $zone], 201);
    }

    public function storeFeeRule(Request $request, ServiceZone $serviceZone): JsonResponse
    {
        $validated = $request->validate([
            'minimum_distance_km' => ['required', 'numeric', 'min:0'],
            'maximum_distance_km' => ['nullable', 'numeric', 'gt:minimum_distance_km'],
            'fee' => ['required', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $rule = $serviceZone->feeRules()->create([
            'minimum_distance_km' => $validated['minimum_distance_km'],
            'maximum_distance_km' => $validated['maximum_distance_km'] ?? null,
            'fee' => $validated['fee'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json(['data' => $rule], 201);
    }
}
