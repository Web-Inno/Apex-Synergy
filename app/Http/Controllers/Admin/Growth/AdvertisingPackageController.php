<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingPackage;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdvertisingPackageController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => AdvertisingPackage::query()->orderBy('price')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:advertising_packages,name'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:advertising_packages,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'placement_eligibility' => ['nullable', 'array'],
            'placement_eligibility.*' => ['string', 'max:80'],
            'max_creatives' => ['nullable', 'integer', 'min:1', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $package = AdvertisingPackage::create($validated);

        $this->audit->record($request, 'advertising_package.created', 'advertising_packages', $package, null, $package->toArray());

        return response()->json(['data' => $package], 201);
    }

    public function update(Request $request, AdvertisingPackage $package): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120', Rule::unique('advertising_packages', 'name')->ignore($package->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'placement_eligibility' => ['nullable', 'array'],
            'placement_eligibility.*' => ['string', 'max:80'],
            'max_creatives' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $package->toArray();
        $package->update($validated);

        $this->audit->record($request, 'advertising_package.updated', 'advertising_packages', $package, $old, $package->refresh()->toArray());

        return response()->json(['data' => $package]);
    }
}
