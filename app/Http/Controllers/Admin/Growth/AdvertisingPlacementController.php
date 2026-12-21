<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingPlacement;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdvertisingPlacementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => AdvertisingPlacement::query()->orderBy('display_order')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:80', 'unique:advertising_placements,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'max_concurrent_ads' => ['required', 'integer', 'min:1', 'max:100'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'supported_dimensions' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $placement = AdvertisingPlacement::create($validated);

        $this->audit->record($request, 'advertising_placement.created', 'advertising_placements', $placement, null, $placement->toArray());

        return response()->json(['data' => $placement], 201);
    }

    public function update(Request $request, AdvertisingPlacement $placement): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'code' => ['sometimes', 'string', 'max:80', Rule::unique('advertising_placements', 'code')->ignore($placement->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'max_concurrent_ads' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'display_order' => ['sometimes', 'integer', 'min:0'],
            'supported_dimensions' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $placement->toArray();
        $placement->update($validated);

        $this->audit->record($request, 'advertising_placement.updated', 'advertising_placements', $placement, $old, $placement->refresh()->toArray());

        return response()->json(['data' => $placement]);
    }
}
